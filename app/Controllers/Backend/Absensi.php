<?php namespace App\Controllers\Backend;

use App\Controllers\BaseController;
use App\Models\SantriBaruModel;
use App\Models\KelasModel;
use App\Models\AbsensiModel;
use App\Models\HelpFunctionModel;
use App\Models\Frontend\Absensi\AbsensiSantriLinkModel;
use App\Models\TpqModel;

class Absensi extends BaseController
{
    protected $helpFunction;

    public function __construct()
    {
        $this->helpFunction = new HelpFunctionModel();
    }

    public function index()
    {
        $santriModel = new SantriBaruModel();
        $kelasModel = new KelasModel();
        $absensiModel = new AbsensiModel();

        // Ambil data session
        $IdTpq = session()->get('IdTpq');
        $IdGuru = session()->get('IdGuru');
        $IdKelas = session()->get('IdKelas');
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        // Ambil tanggal dari parameter atau gunakan tanggal hari ini
        $tanggalDipilih = $this->request->getGet('tanggal');
        $tanggalHariIni = date('Y-m-d');
        $tanggal = $tanggalDipilih ? $tanggalDipilih : $tanggalHariIni;

        // Ambil data santri berdasarkan kelas
        $santriList = $santriModel->GetDataSantriPerKelas($IdTpq, $IdTahunAjaran, $IdKelas, $IdGuru);

        // Auto-sync Just-In-Time status Pra-Masuk untuk santri yang masuk di tengah periode
        if (!empty($IdTpq)) {
            try {
                $absensiModel->syncPraMasukSantriKelas($IdTpq, $IdKelas, $IdTahunAjaran);
            } catch (\Exception $eSync) {
                log_message('error', 'Auto-sync Pra-Masuk backend index: ' . $eSync->getMessage());
            }
        }

        // Ambil daftar kelas lengkap untuk memastikan semua kelas terdata (meskipun ada kelas dengan 0 santri)
        $isOperator = session()->get('role') === 'Operator' || session()->get('role') === 'Admin';
        $daftarKelasLengkap = $this->helpFunction->getListKelas($IdTpq, $IdTahunAjaran, $IdKelas, $IdGuru, $isOperator);

        // Buat daftar kelas dan hitung total santri per kelas dari semua santri (sebelum filter absensi)
        $kelasListAll = [];
        if (!empty($daftarKelasLengkap)) {
            foreach ($daftarKelasLengkap as $kObj) {
                $idK = is_object($kObj) ? $kObj->IdKelas : $kObj['IdKelas'];
                $namaK = is_object($kObj) ? $kObj->NamaKelas : $kObj['NamaKelas'];
                $idTa = is_object($kObj) ? ($kObj->IdTahunAjaran ?? $IdTahunAjaran) : ($kObj['IdTahunAjaran'] ?? $IdTahunAjaran);

                // Abaikan kelas Alumni
                if ($idK == 10 || stripos($namaK ?? '', 'alumni') !== false) {
                    continue;
                }

                $namaKelasOriginal = $namaK ?? '';
                $mdaCheckResult = $this->helpFunction->checkMdaKelasMapping($IdTpq, $namaKelasOriginal);
                $namaKelasMapped = $this->helpFunction->convertKelasToMda(
                    $namaKelasOriginal,
                    $mdaCheckResult['mappedMdaKelas']
                );

                $kelasListAll[$idK] = [
                    'IdKelas' => $idK,
                    'NamaKelas' => $namaKelasMapped,
                    'IdTahunAjaran' => $idTa,
                    'total_santri' => 0,
                    'total_laki' => 0,
                    'total_perempuan' => 0
                ];
            }
        }

        $totalSantriSemua = 0;
        $totalLakiSemua = 0;
        $totalPerempuanSemua = 0;

        foreach ($santriList as $santriObj) {
            $idKelasSantri = $santriObj->IdKelas;
            $namaKelasOriginal = $santriObj->NamaKelas ?? '';

            // Abaikan santri kelas Alumni
            if ($idKelasSantri == 10 || stripos($namaKelasOriginal, 'alumni') !== false) {
                continue;
            }

            if (!isset($kelasListAll[$idKelasSantri])) {
                // Konversi nama kelas menjadi MDA jika sesuai dengan mapping
                $mdaCheckResult = $this->helpFunction->checkMdaKelasMapping($IdTpq, $namaKelasOriginal);
                $namaKelasMapped = $this->helpFunction->convertKelasToMda(
                    $namaKelasOriginal,
                    $mdaCheckResult['mappedMdaKelas']
                );

                $kelasListAll[$idKelasSantri] = [
                    'IdKelas' => $idKelasSantri,
                    'NamaKelas' => $namaKelasMapped,
                    'IdTahunAjaran' => $santriObj->IdTahunAjaran,
                    'total_santri' => 0,
                    'total_laki' => 0,
                    'total_perempuan' => 0
                ];
            }

            $kelasListAll[$idKelasSantri]['total_santri']++;
            $totalSantriSemua++;

            $jk = strtolower(trim($santriObj->JenisKelamin ?? ''));
            if ($jk === 'l' || stripos($jk, 'laki') !== false) {
                $kelasListAll[$idKelasSantri]['total_laki']++;
                $totalLakiSemua++;
            } elseif ($jk === 'p' || stripos($jk, 'perempuan') !== false) {
                $kelasListAll[$idKelasSantri]['total_perempuan']++;
                $totalPerempuanSemua++;
            }
        }

        // Ambil semua data absensi santri pada tanggal yang dipilih sekaligus (efisien & cepat)
        $builderAbsensiHariIni = $absensiModel->where('Tanggal', $tanggal);
        if (!empty($IdTpq)) {
            $builderAbsensiHariIni->where('IdTpq', $IdTpq);
        }
        $listAbsensiHariIni = $builderAbsensiHariIni->findAll();
        $mapAbsensiSantri = [];
        foreach ($listAbsensiHariIni as $ab) {
            $idS = is_array($ab) ? ($ab['IdSantri'] ?? null) : ($ab->IdSantri ?? null);
            if ($idS) {
                $mapAbsensiSantri[$idS] = $ab;
            }
        }

        // Siapkan daftar santri (semua santri non-alumni tetap disertakan, baik sudah absen maupun belum)
        $santri = [];
        foreach ($santriList as $santriObj) {
            $idKelasSantri = $santriObj->IdKelas;
            $namaKelasOriginal = $santriObj->NamaKelas ?? '';

            // Abaikan santri kelas Alumni
            if ($idKelasSantri == 10 || stripos($namaKelasOriginal, 'alumni') !== false) {
                continue;
            }

            // Ambil data absensi jika santri sudah tercatat pada tanggal yang dipilih
            $cekAbsensi = $mapAbsensiSantri[$santriObj->IdSantri] ?? null;
            $santriObj->SudahDiabsen = !empty($cekAbsensi);
            $santriObj->Kehadiran = $cekAbsensi ? (is_array($cekAbsensi) ? ($cekAbsensi['Kehadiran'] ?? 'Hadir') : ($cekAbsensi->Kehadiran ?? 'Hadir')) : 'Hadir';
            $santriObj->Keterangan = $cekAbsensi ? (is_array($cekAbsensi) ? ($cekAbsensi['Keterangan'] ?? '') : ($cekAbsensi->Keterangan ?? '')) : '';

            // Konversi nama kelas menjadi MDA jika sesuai dengan mapping
            $mdaCheckResult = $this->helpFunction->checkMdaKelasMapping($IdTpq, $namaKelasOriginal);
            $santriObj->NamaKelas = $this->helpFunction->convertKelasToMda(
                $namaKelasOriginal,
                $mdaCheckResult['mappedMdaKelas']
            );

            $santri[] = $santriObj;
        }

        // Ambil semua data kelas untuk dropdown filter (Kecualikan Alumni)
        $kelas = array_values(array_filter($kelasModel->findAll(), function($k) {
            $id = is_array($k) ? $k['IdKelas'] : $k->IdKelas;
            $nama = is_array($k) ? ($k['NamaKelas'] ?? '') : ($k->NamaKelas ?? '');
            return $id != 10 && stripos($nama, 'alumni') === false;
        }));

        // Ambil data guru yang mengabsen untuk setiap kelas pada tanggal tertentu
        $guruAbsensi = [];
        foreach ($kelasListAll as $kelasItem) {
            // Ambil satu record absensi untuk kelas ini pada tanggal tertentu untuk mendapatkan IdGuru
            $absensiRecord = $absensiModel
                ->where('IdKelas', $kelasItem['IdKelas'])
                ->where('Tanggal', $tanggal)
                ->where('IdTpq', $IdTpq)
                ->first();

            if ($absensiRecord) {
                // Ambil IdGuru dari record (bisa array atau object)
                $idGuruAbsensi = is_array($absensiRecord) ? ($absensiRecord['IdGuru'] ?? null) : ($absensiRecord->IdGuru ?? null);

                if ($idGuruAbsensi) {
                    // Ambil nama guru dari tabel guru
                    $guruModel = new \App\Models\GuruModel();
                    $guruData = $guruModel->find($idGuruAbsensi);
                    if ($guruData) {
                        $namaGuru = is_array($guruData) ? ($guruData['Nama'] ?? 'Tidak diketahui') : ($guruData->Nama ?? 'Tidak diketahui');
                        $jenisKelamin = is_array($guruData) ? ($guruData['JenisKelamin'] ?? null) : ($guruData->JenisKelamin ?? null);

                        // Format nama: capitalize first letter
                        $namaGuru = ucwords(strtolower($namaGuru));

                        // Tambahkan prefix berdasarkan jenis kelamin (case-insensitive)
                        $jenisKelaminLower = strtolower($jenisKelamin ?? '');
                        if (stripos($jenisKelaminLower, 'l') === 0 || stripos($jenisKelaminLower, 'laki') !== false) {
                            $namaGuru = 'Ustadz ' . $namaGuru;
                        } elseif (stripos($jenisKelaminLower, 'p') === 0 || stripos($jenisKelaminLower, 'perempuan') !== false) {
                            $namaGuru = 'Ustadzah ' . $namaGuru;
                        }

                        $guruAbsensi[$kelasItem['IdKelas']] = $namaGuru;
                    }
                }
            }
        }

        // Ambil rekap kehadiran per kelas pada tanggal yang dipilih untuk info card di atas
        $builderRekapTgl = $absensiModel->db->table('tbl_absensi_santri a')
            ->select("
                a.IdKelas,
                COUNT(*) as total_absen,
                SUM(CASE WHEN a.Kehadiran = 'Hadir' THEN 1 ELSE 0 END) as hadir,
                SUM(CASE WHEN a.Kehadiran = 'Sakit' THEN 1 ELSE 0 END) as sakit,
                SUM(CASE WHEN a.Kehadiran = 'Izin' THEN 1 ELSE 0 END) as izin,
                SUM(CASE WHEN a.Kehadiran IN ('Alfa', 'Alpa') THEN 1 ELSE 0 END) as alfa
            ")
            ->where('a.Tanggal', $tanggal)
            ->where('a.IdKelas !=', 10);

        if (!empty($IdTpq)) {
            $builderRekapTgl->where('a.IdTpq', $IdTpq);
        }
        if (!empty($IdTahunAjaran)) {
            $builderRekapTgl->where('a.IdTahunAjaran', $IdTahunAjaran);
        }
        $rekapRows = $builderRekapTgl->groupBy('a.IdKelas')->get()->getResultArray();
        $statusAbsensiKelasMap = [];
        foreach ($rekapRows as $r) {
            $statusAbsensiKelasMap[$r['IdKelas']] = [
                'total_absen' => (int)$r['total_absen'],
                'hadir' => (int)$r['hadir'],
                'sakit' => (int)$r['sakit'],
                'izin' => (int)$r['izin'],
                'alfa' => (int)$r['alfa'],
            ];
        }

        // Ambil info tanggal aktif TPQ yang belum diabsen per kelas berdasarkan periode (Konsep Opsi B)
        $periodeDipilih = $this->request->getGet('periode') ?: 'semester';
        $tanggalBelumAbsenInfo = $absensiModel->getTanggalBelumAbsenPerKelasPeriode($IdTpq, $periodeDipilih, $tanggal, $IdTahunAjaran);

        // Data yang akan dikirim ke view
        $data = [
            'page_title' => 'Absensi Santri',
            'santri' => $santri,
            'kelas' => $kelas,
            'selected_kelas' => $IdKelas,
            'tanggal_dipilih' => $tanggal,
            'tanggal_hari_ini' => $tanggalHariIni,
            'kelas_list_all' => $kelasListAll, // Kirim semua kelas untuk menampilkan tab
            'guru_absensi' => $guruAbsensi, // Kirim data guru yang mengabsen
            'status_absensi_kelas' => $statusAbsensiKelasMap, // Rekap status absensi per kelas pada tanggal dipilih
            'tanggal_belum_absen_info' => $tanggalBelumAbsenInfo, // Info tanggal belum absen (Opsi B)
            'total_santri_semua' => $totalSantriSemua,
            'total_laki_semua' => $totalLakiSemua,
            'total_perempuan_semua' => $totalPerempuanSemua
        ];

        // Menggunakan view 'backend/absensi/absensiSantri'
        return view('backend/absensi/absensiSantri', $data);
    }


    public function simpanAbsensi()
    {
        $absensiModel = new \App\Models\AbsensiModel();

        // Ambil data dari form
        $tanggal = $this->request->getPost('tanggal');
        $IdKelas = $this->request->getPost('IdKelas');
        $IdGuru = $this->request->getPost('IdGuru');
        $IdTahunAjaran = $this->request->getPost('IdTahunAjaran');
        $kehadiran = $this->request->getPost('kehadiran');
        $keterangan = $this->request->getPost('keterangan');
        $IdTpq = session()->get('IdTpq');

        // Cek apakah request adalah AJAX
        $isAjax = $this->request->isAJAX();

        try {
            // Loop through the kehadiran to save attendance for each student
            foreach ($kehadiran as $IdSantri => $statusKehadiran) {
                // Cek apakah sudah ada data absensi untuk santri ini pada tanggal ini
                $cekAbsensi = $absensiModel
                    ->where('IdSantri', $IdSantri)
                    ->where('Tanggal', $tanggal)
                    ->first();

                $data = [
                    'IdSantri' => $IdSantri,
                    'Tanggal' => $tanggal,
                    'Kehadiran' => $statusKehadiran,
                    'Keterangan' => isset($keterangan[$IdSantri]) ? $keterangan[$IdSantri] : '', // Jika ada keterangan
                    'IdKelas' => $IdKelas,
                    'IdGuru' => $IdGuru,
                    'IdTahunAjaran' => $IdTahunAjaran,
                    'IdTpq' => $IdTpq,
                ];

                // Jika sudah ada, update; jika belum, insert
                if ($cekAbsensi) {
                    $absensiModel->update($cekAbsensi->Id, $data);
                } else {
                    $absensiModel->insert($data);
                }
            }

            // Jika request adalah AJAX, return JSON
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data absensi berhasil disimpan!',
                    'tanggal' => $tanggal
                ]);
            }

            // Set flash message
            session()->setFlashdata('success', 'Data absensi berhasil disimpan!');

            // Redirect kembali setelah absensi tersimpan dengan parameter tanggal
            return redirect()->to(base_url('backend/absensi?tanggal=' . $tanggal));
        } catch (\Exception $e) {
            // Jika request adalah AJAX, return JSON error
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan data absensi: ' . $e->getMessage()
                ]);
            }

            // Redirect dengan error message
            return redirect()->to(base_url('backend/absensi?tanggal=' . $tanggal))->with('error', 'Gagal menyimpan data absensi');
        }
    }

    public function statistikKehadiran()
    {
        return redirect()->to(base_url('backend/santri/statistikAbsensi'));
    }

    /**
     * Endpoint AJAX untuk mengambil data statistik kehadiran
     */
    public function getStatistikData()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $absensiModel = new AbsensiModel();

        // Ambil data dari request
        $IdKelas = $this->request->getGet('IdKelas');
        $startDate = $this->request->getGet('startDate');
        $endDate = $this->request->getGet('endDate');

        // Ambil data session
        $IdTpq = session()->get('IdTpq');
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        if (empty($IdKelas) || empty($startDate) || empty($endDate)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Parameter tidak lengkap'
            ]);
        }

        // Get statistik per kelas
        $statistikPerKelas = $absensiModel->getStatistikPerKelas($IdTpq, $IdKelas, $startDate, $endDate, $IdTahunAjaran);

        log_message('debug', '[STATISTIK] Statistik per kelas raw: ' . json_encode($statistikPerKelas));

        // Get statistik per hari
        $statistikPerHari = $absensiModel->getStatistikPerHari($IdTpq, $IdKelas, $startDate, $endDate, $IdTahunAjaran);

        log_message('debug', '[STATISTIK] Statistik per hari raw: ' . json_encode($statistikPerHari));

        // Format data untuk response
        $kehadiranData = [
            'hadir' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alfa' => 0
        ];

        foreach ($statistikPerKelas as $row) {
            $kehadiran = strtolower(is_array($row) ? ($row['Kehadiran'] ?? '') : ($row->Kehadiran ?? ''));
            $count = is_array($row) ? ((int)($row['count'] ?? 0)) : ((int)($row->count ?? 0));
            if (isset($kehadiranData[$kehadiran])) {
                $kehadiranData[$kehadiran] = $count;
            }
        }

        log_message('debug', '[STATISTIK] Kehadiran data: ' . json_encode($kehadiranData));
        log_message('debug', '[STATISTIK] Statistik per kelas count: ' . count($statistikPerKelas));
        log_message('debug', '[STATISTIK] Statistik per hari count: ' . count($statistikPerHari));

        // Format data per hari (7 hari dalam seminggu)
        $hariData = [];
        $hariLabels = [];
        $hariDataArray = []; // Array untuk response JSON
        $currentDate = strtotime($startDate);
        $endDateTimestamp = strtotime($endDate);

        while ($currentDate <= $endDateTimestamp) {
            $dateStr = date('Y-m-d', $currentDate);
            $hariLabels[] = date('d/m', $currentDate) . ' (' . $this->getNamaHari(date('w', $currentDate)) . ')';

            $hariData[$dateStr] = [
                'hadir' => 0,
                'izin' => 0,
                'sakit' => 0,
                'alfa' => 0
            ];

            $currentDate = strtotime('+1 day', $currentDate);
        }

        // Isi data per hari
        foreach ($statistikPerHari as $row) {
            $tanggal = is_array($row) ? ($row['Tanggal'] ?? '') : ($row->Tanggal ?? '');
            $kehadiran = strtolower(is_array($row) ? ($row['Kehadiran'] ?? '') : ($row->Kehadiran ?? ''));
            $count = is_array($row) ? ((int)($row['count'] ?? 0)) : ((int)($row->count ?? 0));

            if (isset($hariData[$tanggal]) && isset($hariData[$tanggal][$kehadiran])) {
                $hariData[$tanggal][$kehadiran] = $count;
            }
        }

        // Convert ke array untuk response JSON (urut sesuai tanggal)
        $currentDate = strtotime($startDate);
        while ($currentDate <= $endDateTimestamp) {
            $dateStr = date('Y-m-d', $currentDate);
            $hariDataArray[] = $hariData[$dateStr] ?? [
                'hadir' => 0,
                'izin' => 0,
                'sakit' => 0,
                'alfa' => 0
            ];
            $currentDate = strtotime('+1 day', $currentDate);
        }

        return $this->response->setJSON([
            'success' => true,
            'kehadiran' => $kehadiranData,
            'hari_labels' => $hariLabels,
            'hari_data' => $hariDataArray
        ]);
    }

    /**
     * Helper function untuk mendapatkan nama hari
     */
    private function getNamaHari($dayOfWeek)
    {
        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        return $hari[$dayOfWeek] ?? '';
    }

    /**
     * Endpoint AJAX untuk mengambil data santri berdasarkan kelas dan tanggal
     */
    public function getSantriByKelasDanTanggal()
    {
        // Log debug
        log_message('debug', '[ABSENSI AJAX] Request received');
        log_message('debug', '[ABSENSI AJAX] Request method: ' . $this->request->getMethod());
        log_message('debug', '[ABSENSI AJAX] Is AJAX: ' . ($this->request->isAJAX() ? 'Yes' : 'No'));
        log_message('debug', '[ABSENSI AJAX] All GET params: ' . json_encode($this->request->getGet()));

        // Cek apakah request adalah AJAX
        if (!$this->request->isAJAX()) {
            log_message('error', '[ABSENSI AJAX] Invalid request - not AJAX');
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request - must be AJAX'
            ]);
        }

        $santriModel = new SantriBaruModel();
        $absensiModel = new AbsensiModel();

        // Ambil data dari request
        $IdKelas = $this->request->getGet('IdKelas');
        $tanggal = $this->request->getGet('tanggal');

        log_message('debug', '[ABSENSI AJAX] IdKelas: ' . $IdKelas);
        log_message('debug', '[ABSENSI AJAX] Tanggal: ' . $tanggal);

        // Ambil data session
        $IdTpq = session()->get('IdTpq');
        $IdGuru = session()->get('IdGuru');
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        log_message('debug', '[ABSENSI AJAX] Session - IdTpq: ' . $IdTpq);
        log_message('debug', '[ABSENSI AJAX] Session - IdGuru: ' . $IdGuru);
        log_message('debug', '[ABSENSI AJAX] Session - IdTahunAjaran: ' . $IdTahunAjaran);

        if (empty($IdKelas) || empty($tanggal) || $IdKelas == 10) {
            log_message('error', '[ABSENSI AJAX] Missing parameters or Alumni class - IdKelas: ' . $IdKelas . ', Tanggal: ' . $tanggal);
            return $this->response->setJSON([
                'success' => false,
                'message' => 'IdKelas tidak valid atau merupakan kelas alumni'
            ]);
        }

        // Ambil data santri berdasarkan kelas
        $santriList = $santriModel->GetDataSantriPerKelas($IdTpq, $IdTahunAjaran, $IdKelas, $IdGuru);

        // Auto-sync Just-In-Time status Pra-Masuk untuk santri yang masuk di tengah periode
        if (!empty($IdTpq)) {
            try {
                $absensiModel->syncPraMasukSantriKelas($IdTpq, $IdKelas, $IdTahunAjaran);
            } catch (\Exception $eSync) {
                log_message('error', 'Auto-sync Pra-Masuk backend index: ' . $eSync->getMessage());
            }
        }

        // Ambil data absensi pada tanggal dan kelas ini sekaligus (1 query)
        $builderAbsensi = $absensiModel
            ->where('IdKelas', $IdKelas)
            ->where('Tanggal', $tanggal);
        if (!empty($IdTpq)) {
            $builderAbsensi->where('IdTpq', $IdTpq);
        }
        $listAbsensi = $builderAbsensi->findAll();
        $mapAbsensi = [];
        foreach ($listAbsensi as $ab) {
            $idS = is_array($ab) ? ($ab['IdSantri'] ?? null) : ($ab->IdSantri ?? null);
            if ($idS) {
                $mapAbsensi[$idS] = $ab;
            }
        }

        // Ambil data guru yang mengabsen untuk kelas ini pada tanggal tertentu
        $namaGuru = null;
        $absensiRecord = !empty($listAbsensi) ? $listAbsensi[0] : null;

        if ($absensiRecord) {
            // Ambil IdGuru dari record (bisa array atau object)
            $idGuruAbsensi = is_array($absensiRecord) ? ($absensiRecord['IdGuru'] ?? null) : ($absensiRecord->IdGuru ?? null);

            if ($idGuruAbsensi) {
                $guruModel = new \App\Models\GuruModel();
                $guruData = $guruModel->find($idGuruAbsensi);
                if ($guruData) {
                    $namaGuru = is_array($guruData) ? ($guruData['Nama'] ?? null) : ($guruData->Nama ?? null);
                    $jenisKelamin = is_array($guruData) ? ($guruData['JenisKelamin'] ?? null) : ($guruData->JenisKelamin ?? null);

                    if ($namaGuru) {
                        // Format nama: capitalize first letter
                        $namaGuru = ucwords(strtolower($namaGuru));

                        // Tambahkan prefix berdasarkan jenis kelamin (case-insensitive)
                        $jenisKelaminLower = strtolower($jenisKelamin ?? '');
                        if (stripos($jenisKelaminLower, 'l') === 0 || stripos($jenisKelaminLower, 'laki') !== false) {
                            $namaGuru = 'Ustadz ' . $namaGuru;
                        } elseif (stripos($jenisKelaminLower, 'p') === 0 || stripos($jenisKelaminLower, 'perempuan') !== false) {
                            $namaGuru = 'Ustadzah ' . $namaGuru;
                        }
                    }
                }
            }
        }

        // Format data untuk response (sertakan SEMUA santri kelas, lengkap dengan status kehadiran tersimpan)
        $santriData = [];
        $totalSudahAbsen = 0;
        foreach ($santriList as $santriObj) {
            $idKelasSantri = $santriObj->IdKelas;
            $namaKelasOriginal = $santriObj->NamaKelas ?? '';

            // Abaikan santri kelas Alumni
            if ($idKelasSantri == 10 || stripos($namaKelasOriginal, 'alumni') !== false) {
                continue;
            }

            $cekAbsensi = $mapAbsensi[$santriObj->IdSantri] ?? null;
            $sudahDiabsen = !empty($cekAbsensi);
            if ($sudahDiabsen) {
                $totalSudahAbsen++;
            }
            $kehadiran = $cekAbsensi ? (is_array($cekAbsensi) ? ($cekAbsensi['Kehadiran'] ?? 'Hadir') : ($cekAbsensi->Kehadiran ?? 'Hadir')) : 'Hadir';
            $keterangan = $cekAbsensi ? (is_array($cekAbsensi) ? ($cekAbsensi['Keterangan'] ?? '') : ($cekAbsensi->Keterangan ?? '')) : '';

            // Konversi nama kelas menjadi MDA jika sesuai dengan mapping
            $mdaCheckResult = $this->helpFunction->checkMdaKelasMapping($IdTpq, $namaKelasOriginal);
            $namaKelasMapped = $this->helpFunction->convertKelasToMda(
                $namaKelasOriginal,
                $mdaCheckResult['mappedMdaKelas']
            );

            $santriData[] = [
                'IdSantri' => $santriObj->IdSantri,
                'NamaSantri' => $santriObj->NamaSantri,
                'PhotoProfil' => $santriObj->PhotoProfil ?? '',
                'JenisKelamin' => $santriObj->JenisKelamin ?? '',
                'NamaKelas' => $namaKelasMapped,
                'Kehadiran' => $kehadiran,
                'Keterangan' => $keterangan,
                'SudahDiabsen' => $sudahDiabsen
            ];
        }

        $totalSantriKelas = count($santriData);
        $totalBelumAbsen = $totalSantriKelas - $totalSudahAbsen;

        $response = [
            'success' => true,
            'santri' => $santriData,
            'count' => count($santriData),
            'total_santri' => $totalSantriKelas,
            'belum_absen' => $totalBelumAbsen,
            'sudah_absen' => $totalSudahAbsen,
            'is_semua_absen' => ($totalSantriKelas > 0 && $totalSudahAbsen >= $totalSantriKelas),
            'tanggal' => $tanggal,
            'IdKelas' => $IdKelas,
            'nama_guru' => $namaGuru
        ];

        log_message('debug', '[ABSENSI AJAX] Response count: ' . count($santriData));
        log_message('debug', '[ABSENSI AJAX] Nama guru: ' . ($namaGuru ?? 'Tidak ada'));
        log_message('debug', '[ABSENSI AJAX] Sending response');

        return $this->response->setJSON($response);
    }

    /**
     * Endpoint AJAX untuk mengambil data statistik per semester
     */
    public function getStatistikPerSemester()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $absensiModel = new AbsensiModel();

        // Ambil data dari request
        $IdKelas = $this->request->getGet('IdKelas');

        // Ambil data session
        $IdTpq = session()->get('IdTpq');
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        if (empty($IdKelas) || empty($IdTahunAjaran)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Parameter tidak lengkap'
            ]);
        }

        // Get statistik untuk semester Ganjil dan Genap
        // Gunakan IdTahunAjaran langsung tanpa konversi karena database menggunakan format number (20252026)
        $statistikGanjil = $absensiModel->getStatistikPerSemester($IdTpq, $IdKelas, $IdTahunAjaran, 'Ganjil');
        $statistikGenap = $absensiModel->getStatistikPerSemester($IdTpq, $IdKelas, $IdTahunAjaran, 'Genap');

        // Format data untuk response
        $kehadiranGanjil = [
            'hadir' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alfa' => 0
        ];

        $kehadiranGenap = [
            'hadir' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alfa' => 0
        ];

        foreach ($statistikGanjil as $row) {
            $kehadiran = strtolower(is_array($row) ? ($row['Kehadiran'] ?? '') : ($row->Kehadiran ?? ''));
            $count = is_array($row) ? ((int)($row['count'] ?? 0)) : ((int)($row->count ?? 0));
            if (isset($kehadiranGanjil[$kehadiran])) {
                $kehadiranGanjil[$kehadiran] = $count;
            }
        }

        foreach ($statistikGenap as $row) {
            $kehadiran = strtolower(is_array($row) ? ($row['Kehadiran'] ?? '') : ($row->Kehadiran ?? ''));
            $count = is_array($row) ? ((int)($row['count'] ?? 0)) : ((int)($row->count ?? 0));
            if (isset($kehadiranGenap[$kehadiran])) {
                $kehadiranGenap[$kehadiran] = $count;
            }
        }

        return $this->response->setJSON([
            'success' => true,
            'ganjil' => $kehadiranGanjil,
            'genap' => $kehadiranGenap
        ]);
    }

    /**
     * Endpoint AJAX untuk mengambil list santri dengan statistik kehadiran
     */
    public function getListSantriStatistik()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $absensiModel = new AbsensiModel();

        // Ambil data dari request
        $IdKelas = $this->request->getGet('IdKelas');
        $semester = $this->request->getGet('semester'); // Ganjil atau Genap

        // Ambil data session
        $IdTpq = session()->get('IdTpq');
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        if (empty($IdKelas) || empty($IdTahunAjaran) || empty($semester)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Parameter tidak lengkap'
            ]);
        }

        // Validasi semester
        if (!in_array($semester, ['Ganjil', 'Genap'])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Semester harus Ganjil atau Genap'
            ]);
        }

        try {
            // Get list santri dengan statistik
            $listSantri = $absensiModel->getListSantriDenganStatistik($IdTpq, $IdKelas, $IdTahunAjaran, $semester);

            log_message('debug', '[STATISTIK LIST SANTRI] Total santri found: ' . count($listSantri));

            // Hitung persentase untuk setiap santri
            foreach ($listSantri as &$santri) {
                $total = (int)($santri['TotalAbsensi'] ?? 0);
                if ($total > 0) {
                    $santri['PersenHadir'] = round((((int)($santri['Hadir'] ?? 0) / $total) * 100), 1);
                    $santri['PersenIzin'] = round((((int)($santri['Izin'] ?? 0) / $total) * 100), 1);
                    $santri['PersenSakit'] = round((((int)($santri['Sakit'] ?? 0) / $total) * 100), 1);
                    $santri['PersenAlfa'] = round((((int)($santri['Alfa'] ?? 0) / $total) * 100), 1);
                } else {
                    $santri['PersenHadir'] = 0;
                    $santri['PersenIzin'] = 0;
                    $santri['PersenSakit'] = 0;
                    $santri['PersenAlfa'] = 0;
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'data' => $listSantri
            ]);
        } catch (\Exception $e) {
            log_message('error', '[STATISTIK LIST SANTRI] Error: ' . $e->getMessage());
            log_message('error', '[STATISTIK LIST SANTRI] Trace: ' . $e->getTraceAsString());

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Endpoint AJAX untuk mengambil data kehadiran per kelas per hari untuk periode 2 minggu
     * Digunakan untuk Multi-Line Chart di dashboard kepala sekolah
     */
    public function getKehadiranPerKelasPerHari()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $absensiModel = new AbsensiModel();
        $kelasModel = new KelasModel();
        $helpFunction = new HelpFunctionModel();

        // Ambil data dari request
        $startDate = $this->request->getGet('startDate');
        $endDate = $this->request->getGet('endDate');

        // Ambil data session
        $IdTpq = session()->get('IdTpq');
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        if (empty($startDate) || empty($endDate) || empty($IdTpq) || empty($IdTahunAjaran)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Parameter tidak lengkap'
            ]);
        }

        try {
            // Ambil data kehadiran per kelas per hari
            $kehadiranData = $absensiModel->getKehadiranPerKelasPerHari($IdTpq, $startDate, $endDate, $IdTahunAjaran);

            // Ambil daftar IdKelas yang unik dari data kehadiran
            $kelasIds = [];
            foreach ($kehadiranData as $tanggal => $kelasData) {
                if (is_array($kelasData)) {
                    foreach ($kelasData as $idKelas => $count) {
                        if (!in_array($idKelas, $kelasIds)) {
                            $kelasIds[] = $idKelas;
                        }
                    }
                }
            }

            // Jika tidak ada data kehadiran, ambil semua kelas dari TPQ
            if (empty($kelasIds)) {
                $kelasList = $helpFunction->getListKelas($IdTpq, $IdTahunAjaran, null, null, true);
                foreach ($kelasList as $kelas) {
                    $idKelas = is_array($kelas) ? ($kelas['IdKelas'] ?? 0) : ($kelas->IdKelas ?? 0);
                    if ($idKelas && !in_array($idKelas, $kelasIds)) {
                        $kelasIds[] = $idKelas;
                    }
                }
            }

            // Ambil nama kelas dari database
            $kelasMap = [];
            if (!empty($kelasIds)) {
                $db = db_connect();
                $builder = $db->table('tbl_kelas');
                $builder->select('IdKelas, NamaKelas');
                $builder->whereIn('IdKelas', $kelasIds);
                $kelasList = $builder->get()->getResultArray();

                foreach ($kelasList as $kelas) {
                    $idKelas = $kelas['IdKelas'] ?? 0;
                    $namaKelas = $kelas['NamaKelas'] ?? '';

                    // Konversi nama kelas ke MDA jika perlu
                    $mdaCheckResult = $helpFunction->checkMdaKelasMapping($IdTpq, $namaKelas);
                    $namaKelasDisplay = $helpFunction->convertKelasToMda($namaKelas, $mdaCheckResult['mappedMdaKelas']);

                    $kelasMap[$idKelas] = $namaKelasDisplay;
                }
            }

            // Generate semua tanggal dalam periode
            $tanggalList = [];
            $currentDate = new \DateTime($startDate);
            $endDateTime = new \DateTime($endDate);

            while ($currentDate <= $endDateTime) {
                $tanggalStr = $currentDate->format('Y-m-d');
                $tanggalList[] = $tanggalStr;
                $currentDate->modify('+1 day');
            }

            // Format data untuk chart: setiap kelas menjadi satu dataset
            $datasets = [];
            foreach ($kelasMap as $idKelas => $namaKelas) {
                $data = [];
                foreach ($tanggalList as $tanggal) {
                    // Ambil count untuk tanggal dan kelas ini
                    $count = isset($kehadiranData[$tanggal][$idKelas]) ? (int)$kehadiranData[$tanggal][$idKelas] : 0;
                    $data[] = $count;
                }

                $datasets[] = [
                    'label' => $namaKelas,
                    'data' => $data,
                    'IdKelas' => $idKelas
                ];
            }

            // Format label tanggal (format: d M atau d/m)
            $labels = [];
            foreach ($tanggalList as $tanggal) {
                $dateObj = new \DateTime($tanggal);
                $labels[] = $dateObj->format('d/m'); // Format: 25/11
            }

            return $this->response->setJSON([
                'success' => true,
                'labels' => $labels,
                'datasets' => $datasets,
                'tanggal_list' => $tanggalList
            ]);
        } catch (\Exception $e) {
            log_message('error', '[KEHADIRAN PER KELAS] Error: ' . $e->getMessage());
            log_message('error', '[KEHADIRAN PER KELAS] Trace: ' . $e->getTraceAsString());

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Helper privat untuk mengecek apakah user saat ini bertindak sebagai Admin atau Operator
     * Memastikan guru tidak pernah dianggap sebagai operator.
     */
    private function checkIsOperatorOrAdmin()
    {
        $activeRole = session()->get('active_role');
        
        // 1. Jika active_role secara eksplisit adalah guru / wali_kelas, maka PASTI GURU (bukan operator)
        if (in_array($activeRole, ['guru', 'wali_kelas'])) {
            return false;
        }

        // 2. Jika active_role secara eksplisit adalah admin atau operator
        if ($activeRole === 'admin' && in_groups('Admin')) {
            return true;
        }
        if ($activeRole === 'operator' && in_groups('Operator')) {
            return true;
        }

        // 3. Jika active_role kosong (fallback)
        if (empty($activeRole)) {
            // Prioritas: Jika punya group Guru dan bukan murni Admin, anggap Guru
            if (in_groups('Guru') && !in_groups('Admin')) {
                return false;
            }
            if (in_groups('Admin')) {
                return true;
            }
            if (in_groups('Operator')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Halaman untuk mengubah absensi santri
     */
    public function ubahAbsensi()
    {
        $isOperator = $this->checkIsOperatorOrAdmin();
        $IdTpq = session()->get('IdTpq');
        $IdGuru = session()->get('IdGuru');
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        $helpFunction = new HelpFunctionModel();
        $rawKelasList = $helpFunction->getListKelas($IdTpq, $IdTahunAjaran, null, $IdGuru, $isOperator);
        $kelasList = [];
        foreach ($rawKelasList as $kelas) {
            $idK = is_array($kelas) ? ($kelas['IdKelas'] ?? null) : ($kelas->IdKelas ?? null);
            $namaK = is_array($kelas) ? ($kelas['NamaKelas'] ?? null) : ($kelas->NamaKelas ?? null);
            if ($idK && $namaK && (int)$idK !== 10 && stripos($namaK, 'alumni') === false) {
                $kelasList[] = [
                    'IdKelas' => (int)$idK,
                    'NamaKelas' => $namaK,
                ];
            }
        }

        $data = [
            'page_title' => 'Ubah Absensi Santri',
            'isOperator' => $isOperator,
            'kelasList' => $kelasList,
        ];

        return view('backend/absensi/ubahAbsensi', $data);
    }

    /**
     * AJAX endpoint untuk mendapatkan status absensi per kelas pada tanggal tertentu
     */
    public function getStatusAbsensiPerKelas()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $tanggal = $this->request->getGet('tanggal');
        $IdTpq = session()->get('IdTpq');
        $IdGuru = session()->get('IdGuru');
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        if (empty($tanggal)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tanggal harus diisi'
            ]);
        }

        try {
            $santriModel = new SantriBaruModel();
            $absensiModel = new AbsensiModel();
            $helpFunction = new HelpFunctionModel();
            $db = db_connect();

            // Ambil daftar kelas yang diajar oleh guru ini (atau semua kelas jika operator/admin)
            $isOperator = $this->checkIsOperatorOrAdmin();
            $kelasList = $helpFunction->getListKelas($IdTpq, $IdTahunAjaran, null, $IdGuru, $isOperator);
            
            $statusKelas = [];
            
            foreach ($kelasList as $kelas) {
                $IdKelas = is_array($kelas) ? ($kelas['IdKelas'] ?? null) : ($kelas->IdKelas ?? null);
                $NamaKelas = is_array($kelas) ? ($kelas['NamaKelas'] ?? null) : ($kelas->NamaKelas ?? null);
                
                if (!$IdKelas || !$NamaKelas || $IdKelas == 10 || stripos($NamaKelas, 'alumni') !== false) {
                    continue;
                }

                // Hitung total santri di kelas ini
                $santriList = $santriModel->GetDataSantriPerKelas($IdTpq, $IdTahunAjaran, $IdKelas, $IdGuru);
                $totalSantri = count($santriList);

                // Hitung jumlah santri yang sudah diabsen pada tanggal ini
                $builder = $db->table('tbl_absensi_santri');
                $builder->select('COUNT(DISTINCT IdSantri) as total_absen');
                $builder->where('IdKelas', $IdKelas);
                $builder->where('Tanggal', $tanggal);
                $builder->where('IdTpq', $IdTpq);
                $builder->where('IdTahunAjaran', $IdTahunAjaran);
                $result = $builder->get()->getRowArray();
                $totalAbsen = (int)($result['total_absen'] ?? 0);

                // Hitung jumlah per kategori kehadiran
                $builder3 = $db->table('tbl_absensi_santri');
                $builder3->select('Kehadiran, COUNT(*) as jumlah');
                $builder3->where('IdKelas', $IdKelas);
                $builder3->where('Tanggal', $tanggal);
                $builder3->where('IdTpq', $IdTpq);
                $builder3->where('IdTahunAjaran', $IdTahunAjaran);
                $builder3->groupBy('Kehadiran');
                $kategoriResult = $builder3->get()->getResultArray();

                // Inisialisasi jumlah per kategori
                $jumlahHadir = 0;
                $jumlahIzin = 0;
                $jumlahSakit = 0;
                $jumlahAlfa = 0;

                foreach ($kategoriResult as $row) {
                    $kehadiran = strtolower($row['Kehadiran'] ?? '');
                    $jumlah = (int)($row['jumlah'] ?? 0);
                    
                    switch ($kehadiran) {
                        case 'hadir':
                            $jumlahHadir = $jumlah;
                            break;
                        case 'izin':
                            $jumlahIzin = $jumlah;
                            break;
                        case 'sakit':
                            $jumlahSakit = $jumlah;
                            break;
                        case 'alfa':
                        case 'alpa':
                            $jumlahAlfa += $jumlah;
                            break;
                    }
                }

                // Ambil nama guru yang mengabsen (jika ada)
                $builder2 = $db->table('tbl_absensi_santri a');
                $builder2->select('g.Nama, g.JenisKelamin');
                $builder2->join('tbl_guru g', 'g.IdGuru = a.IdGuru', 'left');
                $builder2->where('a.IdKelas', $IdKelas);
                $builder2->where('a.Tanggal', $tanggal);
                $builder2->where('a.IdTpq', $IdTpq);
                $builder2->where('a.IdTahunAjaran', $IdTahunAjaran);
                $builder2->limit(1);
                $guruData = $builder2->get()->getRowArray();

                $namaGuru = null;
                if ($guruData && !empty($guruData['Nama'])) {
                    $namaGuru = ucwords(strtolower($guruData['Nama']));
                    $jenisKelamin = strtolower($guruData['JenisKelamin'] ?? '');
                    if (stripos($jenisKelamin, 'l') === 0 || stripos($jenisKelamin, 'laki') !== false) {
                        $namaGuru = 'Ustadz ' . $namaGuru;
                    } elseif (stripos($jenisKelamin, 'p') === 0 || stripos($jenisKelamin, 'perempuan') !== false) {
                        $namaGuru = 'Ustadzah ' . $namaGuru;
                    }
                }

                // Tentukan status
                $status = 'belum_absen';
                if ($totalSantri > 0 && $totalAbsen > 0) {
                    if ($totalAbsen >= $totalSantri) {
                        $status = 'sudah_absen_semua';
                    } else {
                        $status = 'sebagian_absen';
                    }
                }

                $statusKelas[] = [
                    'IdKelas' => $IdKelas,
                    'NamaKelas' => $NamaKelas,
                    'totalSantri' => $totalSantri,
                    'totalAbsen' => $totalAbsen,
                    'status' => $status,
                    'namaGuru' => $namaGuru,
                    'jumlahHadir' => $jumlahHadir,
                    'jumlahIzin' => $jumlahIzin,
                    'jumlahSakit' => $jumlahSakit,
                    'jumlahAlfa' => $jumlahAlfa
                ];
            }

            return $this->response->setJSON([
                'success' => true,
                'data' => $statusKelas,
                'tanggal' => $tanggal,
                'isOperator' => $isOperator
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengambil status absensi: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * AJAX endpoint untuk membatalkan / menghapus absensi pada tanggal tertentu
     * Khusus Admin atau Operator.
     * Dapat membatalkan absensi seluruh kelas di TPQ pada tanggal tersebut (misal hari libur)
     * atau spesifik per kelas.
     */
    public function batalkanAbsensiTanggal()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Akses ditolak.'
            ]);
        }

        // Validasi Otorisasi: Hanya Admin atau Operator
        $isOperator = $this->checkIsOperatorOrAdmin();
        if (!$isOperator) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Hanya Admin atau Operator Lembaga yang memiliki wewenang untuk membatalkan absensi tanggal.'
            ]);
        }

        $tanggal = $this->request->getPost('tanggal');
        $idKelas = $this->request->getPost('IdKelas'); // opsional: jika null/empty/'all', batalkan semua kelas pada tanggal tsb
        $IdTpq = session()->get('IdTpq');
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        if (empty($tanggal)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tanggal absensi yang akan dibatalkan wajib diisi.'
            ]);
        }

        try {
            $db = db_connect();
            $builder = $db->table('tbl_absensi_santri');
            $builder->where('Tanggal', $tanggal);

            if (!empty($IdTpq) && $IdTpq != 0) {
                $builder->where('IdTpq', $IdTpq);
            }
            if (!empty($IdTahunAjaran)) {
                $builder->where('IdTahunAjaran', $IdTahunAjaran);
            }

            // Jika spesifik per kelas
            if (!empty($idKelas) && $idKelas !== 'all') {
                $builder->where('IdKelas', $idKelas);
            }

            // Hitung dulu data yang akan dihapus
            $totalDeleted = $builder->countAllResults(false);

            if ($totalDeleted === 0) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tidak ditemukan data absensi pada tanggal tersebut untuk dibatalkan.'
                ]);
            }

            // Lakukan penghapusan
            $builder->delete();

            $scopeMsg = (!empty($idKelas) && $idKelas !== 'all') 
                ? "pada kelas yang dipilih" 
                : "pada seluruh kelas di TPQ";

            return $this->response->setJSON([
                'success' => true,
                'total_deleted' => $totalDeleted,
                'message' => "Berhasil membatalkan {$totalDeleted} rekaman absensi {$scopeMsg} pada tanggal " . date('d/m/Y', strtotime($tanggal)) . ". Tanggal ini tidak lagi terhitung sebagai hari aktif yang menuntut absensi."
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan saat membatalkan absensi: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * AJAX endpoint untuk mendeteksi tanggal-tanggal yang terlanjur terabsen pada hari libur
     * Mendukung rentang: 'bulan' (bulan ini / bulan terpilih) atau 'semester' (semester ganjil/genap)
     * Filter hari libur bisa dikonfigurasi: misal [0, 6] (Minggu & Sabtu) atau hari lainnya sesuai kebijakan TPQ.
     */
    public function deteksiAbsensiHariLibur()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Akses ditolak.'
            ]);
        }

        $IdTpq = session()->get('IdTpq');
        $IdTahunAjaran = session()->get('IdTahunAjaran');
        $periode = $this->request->getGet('periode') ?: 'semester';
        $tanggalRef = $this->request->getGet('tanggal') ?: date('Y-m-d');
        $hariLiburParam = $this->request->getGet('hari_libur'); // array angka hari: 0 (Minggu) s/d 6 (Sabtu)

        // Default hari libur: Sabtu (6) dan Minggu (0)
        $hariLiburDipilih = [0, 6];
        if (!empty($hariLiburParam)) {
            if (is_array($hariLiburParam)) {
                $hariLiburDipilih = array_map('intval', $hariLiburParam);
            } else {
                $hariLiburDipilih = array_map('intval', explode(',', $hariLiburParam));
            }
        }

        $tsRef = strtotime($tanggalRef);
        $mRef = date('m', $tsRef);
        $yRef = date('Y', $tsRef);

        if ($periode === 'semester') {
            $mInt = (int)$mRef;
            if ($mInt >= 7) {
                $startDate = $yRef . '-07-01';
                $endDate = $yRef . '-12-31';
                $periodeLabel = 'Semester Ganjil ' . $yRef . ' (Juli - Des ' . $yRef . ')';
            } else {
                $startDate = $yRef . '-01-01';
                $endDate = $yRef . '-06-30';
                $periodeLabel = 'Semester Genap ' . $yRef . ' (Jan - Jun ' . $yRef . ')';
            }
        } else {
            // Periode bulan
            $startDate = date('Y-m-01', $tsRef);
            $endDate = date('Y-m-t', $tsRef);
            $bulanIndo = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
            ];
            $periodeLabel = 'Bulan ' . ($bulanIndo[$mRef] ?? '') . ' ' . $yRef;
        }

        try {
            $db = db_connect();
            $builder = $db->table('tbl_absensi_santri a')
                ->select("
                    a.Tanggal,
                    a.IdKelas,
                    k.NamaKelas,
                    COUNT(*) as total_santri_tercatat,
                    SUM(CASE WHEN a.Kehadiran = 'Hadir' THEN 1 ELSE 0 END) as hadir,
                    SUM(CASE WHEN a.Kehadiran = 'Izin' THEN 1 ELSE 0 END) as izin,
                    SUM(CASE WHEN a.Kehadiran = 'Sakit' THEN 1 ELSE 0 END) as sakit,
                    SUM(CASE WHEN a.Kehadiran IN ('Alfa', 'Alpa') THEN 1 ELSE 0 END) as alfa
                ")
                ->join('tbl_kelas k', 'a.IdKelas = k.IdKelas', 'left')
                ->where('a.IdKelas !=', 10)
                ->where('a.Tanggal >=', $startDate)
                ->where('a.Tanggal <=', $endDate);

            if (!empty($IdTpq) && $IdTpq != 0) {
                $builder->where('a.IdTpq', $IdTpq);
            }
            if (!empty($IdTahunAjaran)) {
                $builder->where('a.IdTahunAjaran', $IdTahunAjaran);
            }

            $rows = $builder->groupBy('a.Tanggal, a.IdKelas')
                ->orderBy('a.Tanggal', 'ASC')
                ->orderBy('k.NamaKelas', 'ASC')
                ->get()->getResultArray();

            $hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $temuanLibur = [];

            foreach ($rows as $r) {
                $tgl = $r['Tanggal'];
                $ts = strtotime($tgl);
                $dayOfWeek = (int)date('w', $ts); // 0 (Minggu) - 6 (Sabtu)

                // Cek apakah hari ini termasuk hari libur yang dipilih
                if (in_array($dayOfWeek, $hariLiburDipilih)) {
                    if (!isset($temuanLibur[$tgl])) {
                        $temuanLibur[$tgl] = [
                            'tanggal' => $tgl,
                            'tanggal_formatted' => date('d/m/Y', $ts),
                            'hari' => $hariIndo[$dayOfWeek],
                            'day_of_week' => $dayOfWeek,
                            'total_rekaman' => 0,
                            'kelas_terkena' => []
                        ];
                    }

                    $tot = (int)$r['total_santri_tercatat'];
                    $temuanLibur[$tgl]['total_rekaman'] += $tot;
                    $temuanLibur[$tgl]['kelas_terkena'][] = [
                        'IdKelas' => (int)$r['IdKelas'],
                        'NamaKelas' => $r['NamaKelas'],
                        'total_santri' => $tot,
                        'hadir' => (int)$r['hadir'],
                        'izin' => (int)$r['izin'],
                        'sakit' => (int)$r['sakit'],
                        'alfa' => (int)$r['alfa'],
                    ];
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'periode' => $periode,
                'periode_label' => $periodeLabel,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'hari_libur_dipilih' => $hariLiburDipilih,
                'total_tanggal_ditemukan' => count($temuanLibur),
                'data' => array_values($temuanLibur)
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mendeteksi absensi hari libur: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Hitung rentang tanggal dan label periode (bulan / semester) berdasarkan tanggal referensi.
     */
    private function resolvePeriodeRange(string $periode, string $tanggalRef): array
    {
        $tsRef = strtotime($tanggalRef);
        $mRef = date('m', $tsRef);
        $yRef = date('Y', $tsRef);

        if ($periode === 'semester') {
            if ((int)$mRef >= 7) {
                return [
                    'startDate' => $yRef . '-07-01',
                    'endDate' => $yRef . '-12-31',
                    'periodeLabel' => 'Semester Ganjil ' . $yRef . ' (Juli - Des ' . $yRef . ')',
                ];
            }
            return [
                'startDate' => $yRef . '-01-01',
                'endDate' => $yRef . '-06-30',
                'periodeLabel' => 'Semester Genap ' . $yRef . ' (Jan - Jun ' . $yRef . ')',
            ];
        }

        $bulanIndo = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April', '05' => 'Mei', '06' => 'Juni',
            '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];

        return [
            'startDate' => date('Y-m-01', $tsRef),
            'endDate' => date('Y-m-t', $tsRef),
            'periodeLabel' => 'Bulan ' . ($bulanIndo[$mRef] ?? '') . ' ' . $yRef,
        ];
    }

    /**
     * Ambil daftar IdKelas yang diizinkan untuk user saat ini (null = semua kelas untuk Admin/Operator).
     */
    private function getAllowedKelasIdsForCurrentUser(): ?array
    {
        if ($this->checkIsOperatorOrAdmin()) {
            return null;
        }

        $IdTpq = session()->get('IdTpq');
        $IdGuru = session()->get('IdGuru');
        $IdTahunAjaran = session()->get('IdTahunAjaran');
        $helpFunction = new HelpFunctionModel();
        $rawKelas = $helpFunction->getListKelas($IdTpq, $IdTahunAjaran, null, $IdGuru, false);

        $allowed = [];
        foreach ($rawKelas as $kelas) {
            $idK = is_array($kelas) ? ($kelas['IdKelas'] ?? null) : ($kelas->IdKelas ?? null);
            if ($idK && (int)$idK !== 10) {
                $allowed[] = (int)$idK;
            }
        }

        return array_values(array_unique($allowed));
    }

    /**
     * AJAX endpoint untuk mendeteksi santri yang tidak terabsen pada hari aktif kelasnya.
     * Dapat diakses oleh Admin, Operator, dan Wali Kelas (terbatas pada kelas ampuannya).
     */
    public function deteksiAbsensiSantriKosong()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Akses ditolak.'
            ]);
        }

        $IdTpq = session()->get('IdTpq');
        $IdTahunAjaran = session()->get('IdTahunAjaran');
        $periode = $this->request->getGet('periode') ?: 'bulan';
        $tanggalRef = $this->request->getGet('tanggal') ?: date('Y-m-d');
        $filterIdKelas = $this->request->getGet('id_kelas') ?: null;

        $range = $this->resolvePeriodeRange($periode, $tanggalRef);
        $allowedKelasIds = $this->getAllowedKelasIdsForCurrentUser();

        try {
            $absensiModel = new AbsensiModel();
            $hasil = $absensiModel->getDeteksiAbsensiKosongPerKelas(
                $IdTpq,
                $allowedKelasIds,
                $range['startDate'],
                $range['endDate'],
                $IdTahunAjaran,
                $filterIdKelas
            );

            return $this->response->setJSON([
                'success' => true,
                'periode' => $periode,
                'periode_label' => $range['periodeLabel'],
                'start_date' => $range['startDate'],
                'end_date' => $range['endDate'],
                'summary' => $hasil['summary'],
                'data' => $hasil['data'],
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mendeteksi absensi santri kosong: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * AJAX endpoint untuk menyimpan perbaikan absensi kosong (Pra-Masuk / input susulan).
     */
    public function perbaikiAbsensiKosong()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Akses ditolak.'
            ]);
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }

        $items = $payload['items'] ?? [];
        if (empty($items) || !is_array($items)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak ada data absensi yang dikirim untuk diperbaiki.'
            ]);
        }

        $allowedKelasIds = $this->getAllowedKelasIdsForCurrentUser();
        if ($allowedKelasIds !== null) {
            foreach ($items as $item) {
                $kId = isset($item['IdKelas']) ? (int)$item['IdKelas'] : 0;
                if (!in_array($kId, $allowedKelasIds, true)) {
                    return $this->response->setStatusCode(403)->setJSON([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses untuk mengubah absensi kelas tersebut.'
                    ]);
                }
            }
        }

        $IdTpq = session()->get('IdTpq');
        $IdTahunAjaran = session()->get('IdTahunAjaran');
        $IdGuru = session()->get('IdGuru');

        try {
            $absensiModel = new AbsensiModel();
            $result = $absensiModel->simpanPerbaikanAbsensiKosong($items, $IdTpq, $IdTahunAjaran, $IdGuru);

            return $this->response->setJSON([
                'success' => true,
                'message' => "Berhasil menyimpan {$result['inserted']} data absensi" . ($result['skipped'] > 0 ? " ({$result['skipped']} dilewati karena sudah ada/tidak valid)." : '.'),
                'inserted' => $result['inserted'],
                'skipped' => $result['skipped'],
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan perbaikan absensi: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * AJAX endpoint untuk mendapatkan daftar tanggal aktif TPQ yang belum diabsen per kelas (Konsep Opsi B)
     */
    public function getTanggalBelumAbsenPerKelas()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request - must be AJAX'
            ]);
        }

        try {
            $absensiModel = new AbsensiModel();
            $IdTpq = session()->get('IdTpq');
            $IdTahunAjaran = session()->get('IdTahunAjaran');

            $tanggal = $this->request->getGet('tanggal') ?: date('Y-m-d');
            $periode = $this->request->getGet('periode') ?: 'semester';

            $info = $absensiModel->getTanggalBelumAbsenPerKelasPeriode($IdTpq, $periode, $tanggal, $IdTahunAjaran);

            return $this->response->setJSON([
                'success' => true,
                'data' => $info
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengambil data tanggal belum absen: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * AJAX endpoint untuk mencari santri berdasarkan nama
     */
    public function searchSantri()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $keyword = $this->request->getGet('keyword');
        $tanggal = $this->request->getGet('tanggal');
        $IdTpq = session()->get('IdTpq');
        $IdTahunAjaran = session()->get('IdTahunAjaran');
        $IdGuru = session()->get('IdGuru');

        if (empty($keyword) || strlen($keyword) < 2) {
            return $this->response->setJSON([
                'success' => true,
                'data' => []
            ]);
        }

        $santriModel = new SantriBaruModel();
        $absensiModel = new AbsensiModel();
        $helpFunction = new HelpFunctionModel();
        $db = db_connect();
        
        // Ambil daftar kelas yang diajar oleh guru ini
        $kelasList = $helpFunction->getListKelas($IdTpq, $IdTahunAjaran, null, $IdGuru, false);
        
        // Ekstrak IdKelas dari daftar kelas
        $idKelasArray = [];
        foreach ($kelasList as $kelas) {
            $IdKelas = is_array($kelas) ? ($kelas['IdKelas'] ?? null) : ($kelas->IdKelas ?? null);
            if ($IdKelas) {
                $idKelasArray[] = $IdKelas;
            }
        }
        
        // Jika guru tidak memiliki kelas, kembalikan array kosong
        if (empty($idKelasArray)) {
            return $this->response->setJSON([
                'success' => true,
                'data' => []
            ]);
        }
        
        // Cari santri berdasarkan nama, hanya dari kelas yang diajar oleh guru
        $builder = $db->table('tbl_kelas_santri ks');
        $builder->select('
            s.IdSantri,
            s.NamaSantri,
            s.JenisKelamin,
            s.PhotoProfil,
            k.IdKelas,
            k.NamaKelas
        ');
        $builder->join('tbl_santri_baru s', 'ks.IdSantri = s.IdSantri', 'left');
        $builder->join('tbl_kelas k', 'ks.IdKelas = k.IdKelas', 'left');
        
        $builder->where('s.Active', 1);
        $builder->where('ks.Status', 1);
        $builder->where('ks.IdTpq', $IdTpq);
        $builder->where('ks.IdTahunAjaran', $IdTahunAjaran);
        $builder->whereIn('ks.IdKelas', $idKelasArray); // Filter hanya kelas yang diajar oleh guru
        $builder->like('s.NamaSantri', $keyword);
        
        $builder->orderBy('s.NamaSantri', 'ASC');
        $builder->limit(20);
        
        $results = $builder->get()->getResultArray();

        // Ambil data absensi untuk setiap santri jika tanggal diberikan
        if (!empty($tanggal)) {
            foreach ($results as &$santri) {
                $absensi = $absensiModel
                    ->where('IdSantri', $santri['IdSantri'])
                    ->where('Tanggal', $tanggal)
                    ->first();

                if ($absensi) {
                    $santri['Kehadiran'] = is_array($absensi) ? ($absensi['Kehadiran'] ?? null) : ($absensi->Kehadiran ?? null);
                    $santri['Keterangan'] = is_array($absensi) ? ($absensi['Keterangan'] ?? null) : ($absensi->Keterangan ?? null);
                } else {
                    $santri['Kehadiran'] = null;
                    $santri['Keterangan'] = null;
                }
            }
        }

        return $this->response->setJSON([
            'success' => true,
            'data' => $results
        ]);
    }

    /**
     * AJAX endpoint untuk mengambil data absensi santri pada tanggal tertentu
     */
    public function getAbsensiSantri()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $IdSantri = $this->request->getGet('IdSantri');
        $tanggal = $this->request->getGet('tanggal');

        if (empty($IdSantri) || empty($tanggal)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'IdSantri dan tanggal harus diisi'
            ]);
        }

        $absensiModel = new AbsensiModel();
        
        // Ambil data absensi
        $absensi = $absensiModel
            ->where('IdSantri', $IdSantri)
            ->where('Tanggal', $tanggal)
            ->first();

        // Ambil data santri
        $santriModel = new SantriBaruModel();
        $db = db_connect();
        $builder = $db->table('tbl_kelas_santri ks');
        $builder->select('
            s.IdSantri,
            s.NamaSantri,
            s.JenisKelamin,
            s.PhotoProfil,
            k.IdKelas,
            k.NamaKelas
        ');
        $builder->join('tbl_santri_baru s', 'ks.IdSantri = s.IdSantri', 'left');
        $builder->join('tbl_kelas k', 'ks.IdKelas = k.IdKelas', 'left');
        $builder->where('s.IdSantri', $IdSantri);
        $builder->where('ks.Status', 1);
        $builder->where('s.Active', 1);
        $santri = $builder->get()->getRowArray();

        if (!$santri) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data santri tidak ditemukan'
            ]);
        }

        $result = [
            'santri' => $santri,
            'absensi' => null
        ];

        if ($absensi) {
            $result['absensi'] = [
                'Id' => is_array($absensi) ? ($absensi['Id'] ?? null) : ($absensi->Id ?? null),
                'Kehadiran' => is_array($absensi) ? ($absensi['Kehadiran'] ?? null) : ($absensi->Kehadiran ?? null),
                'Keterangan' => is_array($absensi) ? ($absensi['Keterangan'] ?? null) : ($absensi->Keterangan ?? null),
                'Tanggal' => is_array($absensi) ? ($absensi['Tanggal'] ?? null) : ($absensi->Tanggal ?? null)
            ];
        }

        return $this->response->setJSON([
            'success' => true,
            'data' => $result
        ]);
    }

    /**
     * AJAX endpoint untuk menyimpan perubahan absensi
     */
    public function updateAbsensi()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid request'
            ]);
        }

        $IdSantri = $this->request->getPost('IdSantri');
        $tanggal = $this->request->getPost('tanggal');
        $kehadiran = $this->request->getPost('kehadiran');
        $keterangan = $this->request->getPost('keterangan');
        $IdTpq = session()->get('IdTpq');
        $IdGuru = session()->get('IdGuru');
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        if (empty($IdSantri) || empty($tanggal) || empty($kehadiran)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'IdSantri, tanggal, dan kehadiran harus diisi'
            ]);
        }

        // Validasi kehadiran
        $allowedKehadiran = ['Hadir', 'Izin', 'Sakit', 'Alfa'];
        if (!in_array($kehadiran, $allowedKehadiran)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Status kehadiran tidak valid'
            ]);
        }

        // Ambil data kelas santri
        $santriModel = new SantriBaruModel();
        $db = db_connect();
        $builder = $db->table('tbl_kelas_santri ks');
        $builder->select('k.IdKelas');
        $builder->join('tbl_kelas k', 'ks.IdKelas = k.IdKelas', 'left');
        $builder->where('ks.IdSantri', $IdSantri);
        $builder->where('ks.IdTpq', $IdTpq);
        $builder->where('ks.IdTahunAjaran', $IdTahunAjaran);
        $builder->where('ks.Status', 1);
        $kelasData = $builder->get()->getRowArray();

        if (!$kelasData) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data kelas santri tidak ditemukan'
            ]);
        }

        $IdKelas = $kelasData['IdKelas'];

        try {
            $absensiModel = new AbsensiModel();
            
            // Cek apakah sudah ada data absensi
            $cekAbsensi = $absensiModel
                ->where('IdSantri', $IdSantri)
                ->where('Tanggal', $tanggal)
                ->first();

            $data = [
                'IdSantri' => $IdSantri,
                'Tanggal' => $tanggal,
                'Kehadiran' => $kehadiran,
                'Keterangan' => $keterangan ?? '',
                'IdKelas' => $IdKelas,
                'IdGuru' => $IdGuru,
                'IdTahunAjaran' => $IdTahunAjaran,
                'IdTpq' => $IdTpq,
            ];

            if ($cekAbsensi) {
                // Update jika sudah ada
                $idAbsensi = is_array($cekAbsensi) ? ($cekAbsensi['Id'] ?? null) : ($cekAbsensi->Id ?? null);
                if ($idAbsensi) {
                    $absensiModel->update($idAbsensi, $data);
                } else {
                    // Jika Id tidak ditemukan, insert baru
                    $absensiModel->insert($data);
                }
            } else {
                // Insert jika belum ada
                $absensiModel->insert($data);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data absensi berhasil disimpan!'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan data absensi: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Menampilkan detail absensi untuk user Santri dengan grafik
     */
    public function showAbsensiSantri()
    {
        // Cek apakah user adalah Santri
        if (!in_groups('Santri')) {
            return redirect()->to(base_url())->with('error', 'Akses ditolak');
        }

        // Ambil NIK dari user yang login
        $userNik = user()->nik ?? null;
        if (empty($userNik)) {
            return redirect()->to(base_url())->with('error', 'Data user tidak valid');
        }

        // Ambil data santri berdasarkan NIK
        $santriModel = new \App\Models\SantriBaruModel();
        $santriData = $santriModel->getSantriByNik($userNik);
        
        if (empty($santriData)) {
            return redirect()->to(base_url())->with('error', 'Data santri tidak ditemukan');
        }

        $IdSantri = $santriData['IdSantri'];
        $IdTpq = $santriData['IdTpq'];
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        // Ambil kelas dari tbl_kelas_santri
        $db = db_connect();
        $kelasSantri = $db->table('tbl_kelas_santri ks')
            ->select('ks.IdKelas, k.NamaKelas')
            ->join('tbl_kelas k', 'k.IdKelas = ks.IdKelas', 'inner')
            ->where('ks.IdSantri', $IdSantri)
            ->where('ks.IdTahunAjaran', $IdTahunAjaran)
            ->where('ks.Status', 1)
            ->orderBy('k.NamaKelas', 'ASC')
            ->get()
            ->getRowArray();

        $IdKelas = $kelasSantri['IdKelas'] ?? $santriData['IdKelas'] ?? null;

        // Ambil data absensi per semester
        $absensiModel = new AbsensiModel();
        $absensiGanjil = $this->getAbsensiSantriPerSemester($IdSantri, $IdTpq, $IdKelas, $IdTahunAjaran, 'Ganjil');
        $absensiGenap = $this->getAbsensiSantriPerSemester($IdSantri, $IdTpq, $IdKelas, $IdTahunAjaran, 'Genap');

        // Ambil data absensi per bulan untuk grafik (2 bulan terakhir)
        $absensiPerBulan = [];
        for ($i = 1; $i >= 0; $i--) {
            $bulan = date('Y-m', strtotime("-$i month"));
            $startDate = date('Y-m-01', strtotime("-$i month"));
            $endDate = date('Y-m-t', strtotime("-$i month"));
            
            $builder = $db->table('tbl_absensi_santri');
            $builder->select('Kehadiran, COUNT(*) as jumlah')
                ->where('IdSantri', $IdSantri)
                ->where('IdTpq', $IdTpq)
                ->where('Tanggal >=', $startDate)
                ->where('Tanggal <=', $endDate)
                ->groupBy('Kehadiran');
            
            $bulanData = $builder->get()->getResultArray();
            $absensiPerBulan[$bulan] = [
                'Hadir' => 0,
                'Izin' => 0,
                'Sakit' => 0,
                'Alfa' => 0
            ];
            
            foreach ($bulanData as $row) {
                $absensiPerBulan[$bulan][$row['Kehadiran']] = (int)$row['jumlah'];
            }
        }

        // Ambil history absensi santri dengan data kelas, tahun ajaran, dan guru
        $historyAbsensi = $db->table('tbl_absensi_santri a')
            ->select('a.Tanggal, a.Kehadiran, a.Keterangan, a.IdTahunAjaran, k.NamaKelas, g.Nama as NamaGuru, g.JenisKelamin as JenisKelaminGuru')
            ->join('tbl_kelas k', 'k.IdKelas = a.IdKelas', 'left')
            ->join('tbl_guru g', 'g.IdGuru = a.IdGuru', 'left')
            ->where('a.IdSantri', $IdSantri)
            ->where('a.IdTahunAjaran', $IdTahunAjaran)
            ->orderBy('a.Tanggal', 'DESC')
            ->get()
            ->getResultArray();
        
        // Tambahkan informasi semester dan format nama guru untuk setiap record
        foreach ($historyAbsensi as &$absensi) {
            // Hitung semester berdasarkan bulan tanggal
            if (!empty($absensi['Tanggal'])) {
                $bulan = (int)date('m', strtotime($absensi['Tanggal']));
                $absensi['Semester'] = ($bulan >= 7 && $bulan <= 12) ? 'Ganjil' : 'Genap';
            } else {
                $absensi['Semester'] = '-';
            }
            
            // Format tahun ajaran
            if (!empty($absensi['IdTahunAjaran'])) {
                $tahunAjaranStr = (string)$absensi['IdTahunAjaran'];
                if (strlen($tahunAjaranStr) == 8 && is_numeric($tahunAjaranStr)) {
                    // Format: 20242025
                    $tahunAwal = substr($tahunAjaranStr, 0, 4);
                    $tahunAkhir = substr($tahunAjaranStr, 4, 4);
                    $absensi['TahunAjaran'] = $tahunAwal . '/' . $tahunAkhir;
                } elseif (strpos($tahunAjaranStr, '/') !== false || strpos($tahunAjaranStr, '-') !== false) {
                    // Format sudah ada separator
                    $absensi['TahunAjaran'] = $tahunAjaranStr;
                } else {
                    $absensi['TahunAjaran'] = $tahunAjaranStr;
                }
            } else {
                $absensi['TahunAjaran'] = '-';
            }
            
            // Format nama guru dengan prefix Ustad/Ustadzah
            if (!empty($absensi['NamaGuru'])) {
                $namaGuru = ucwords(strtolower($absensi['NamaGuru']));
                $jenisKelamin = strtolower($absensi['JenisKelaminGuru'] ?? '');
                
                // Tambahkan prefix berdasarkan jenis kelamin
                if (stripos($jenisKelamin, 'l') === 0 || stripos($jenisKelamin, 'laki') !== false) {
                    $absensi['NamaGuruFormatted'] = 'Ustad ' . $namaGuru;
                } elseif (stripos($jenisKelamin, 'p') === 0 || stripos($jenisKelamin, 'perempuan') !== false) {
                    $absensi['NamaGuruFormatted'] = 'Ustadzah ' . $namaGuru;
                } else {
                    $absensi['NamaGuruFormatted'] = $namaGuru;
                }
            } else {
                $absensi['NamaGuruFormatted'] = '-';
            }
        }
        unset($absensi); // Unset reference

        $data = [
            'page_title' => 'Detail Absensi',
            'santri' => $santriData,
            'absensiGanjil' => $absensiGanjil,
            'absensiGenap' => $absensiGenap,
            'absensiPerBulan' => $absensiPerBulan,
            'historyAbsensi' => $historyAbsensi,
            'IdTahunAjaran' => $IdTahunAjaran,
            'NamaKelas' => $kelasSantri['NamaKelas'] ?? $santriData['NamaKelas'] ?? '',
        ];

        return view('backend/absensi/absensiSantriDetail', $data);
    }

    /**
     * Helper method untuk mendapatkan absensi santri per semester
     */
    private function getAbsensiSantriPerSemester($IdSantri, $IdTpq, $IdKelas, $IdTahunAjaran, $semester)
    {
        // Tentukan rentang tanggal berdasarkan semester
        // Format IdTahunAjaran bisa: "2024/2025", "2024-2025", atau "20242025"
        $tahunAjaranStr = is_numeric($IdTahunAjaran) ? (string)$IdTahunAjaran : $IdTahunAjaran;
        
        // Parse tahun ajaran
        if (strpos($tahunAjaranStr, '/') !== false || strpos($tahunAjaranStr, '-') !== false) {
            $tahunAjaranParts = preg_split('/[\/\-]/', $tahunAjaranStr);
            $tahunAwal = isset($tahunAjaranParts[0]) ? (int)trim($tahunAjaranParts[0]) : (int)date('Y');
            $tahunAkhir = isset($tahunAjaranParts[1]) ? (int)trim($tahunAjaranParts[1]) : ($tahunAwal + 1);
        } elseif (strlen($tahunAjaranStr) == 8 && is_numeric($tahunAjaranStr)) {
            // Format: "20242025"
            $tahunAwal = (int)substr($tahunAjaranStr, 0, 4);
            $tahunAkhir = (int)substr($tahunAjaranStr, 4, 4);
        } else {
            // Fallback: gunakan tahun saat ini
            $currentYear = (int)date('Y');
            $currentMonth = (int)date('m');
            if ($currentMonth >= 7) {
                $tahunAwal = $currentYear;
                $tahunAkhir = $currentYear + 1;
            } else {
                $tahunAwal = $currentYear - 1;
                $tahunAkhir = $currentYear;
            }
        }
        
        // Tentukan rentang tanggal berdasarkan semester
        if ($semester === 'Ganjil') {
            // Semester Ganjil: Juli-Desember (tahun awal)
            $startDate = $tahunAwal . '-07-01';
            $endDate = $tahunAwal . '-12-31';
        } else {
            // Semester Genap: Januari-Juni (tahun akhir)
            $startDate = $tahunAkhir . '-01-01';
            $endDate = $tahunAkhir . '-06-30';
        }
        
        $db = db_connect();
        $builder = $db->table('tbl_absensi_santri');
        
        $builder->select('
            SUM(CASE WHEN Kehadiran = "Hadir" THEN 1 ELSE 0 END) as hadir,
            SUM(CASE WHEN Kehadiran = "Izin" THEN 1 ELSE 0 END) as izin,
            SUM(CASE WHEN Kehadiran = "Sakit" THEN 1 ELSE 0 END) as sakit,
            SUM(CASE WHEN Kehadiran = "Alfa" THEN 1 ELSE 0 END) as alfa,
            COUNT(*) as total
        ')
        ->where('IdSantri', $IdSantri)
        ->where('IdTpq', $IdTpq)
        ->where('IdTahunAjaran', $IdTahunAjaran)
        ->where('Tanggal >=', $startDate)
        ->where('Tanggal <=', $endDate);

        if ($IdKelas) {
            $builder->where('IdKelas', $IdKelas);
        }

        $result = $builder->get()->getRowArray();
        
        if (empty($result)) {
            return [
                'hadir' => 0,
                'izin' => 0,
                'sakit' => 0,
                'alfa' => 0,
                'total' => 0,
                'persenHadir' => 0,
                'persenIzin' => 0,
                'persenSakit' => 0,
                'persenAlfa' => 0
            ];
        }

        $total = (int)($result['total'] ?? 0);
        $hadir = (int)($result['hadir'] ?? 0);
        $izin = (int)($result['izin'] ?? 0);
        $sakit = (int)($result['sakit'] ?? 0);
        $alfa = (int)($result['alfa'] ?? 0);

        return [
            'hadir' => $hadir,
            'izin' => $izin,
            'sakit' => $sakit,
            'alfa' => $alfa,
            'total' => $total,
            'persenHadir' => $total > 0 ? round(($hadir / $total) * 100, 1) : 0,
            'persenIzin' => $total > 0 ? round(($izin / $total) * 100, 1) : 0,
            'persenSakit' => $total > 0 ? round(($sakit / $total) * 100, 1) : 0,
            'persenAlfa' => $total > 0 ? round(($alfa / $total) * 100, 1) : 0
        ];
    }

    // =================================================================================================
    // LINK ABSENSI PUBLIC MANAGEMENT
    // =================================================================================================

    public function linkIndex()
    {
        $linkModel = new AbsensiSantriLinkModel();
        $helpFunctionModel = new HelpFunctionModel();
        $idTpq = session()->get('IdTpq'); // Filter for Operator/Guru
        $tahunAjaranSaatIni = $helpFunctionModel->getTahunAjaranSaatIni();

        // Build Query
        $builder = $linkModel->builder();
        $builder->select('tbl_absensi_santri_link.*, tbl_tpq.NamaTpq, tbl_tpq.KelurahanDesa');
        $builder->join('tbl_tpq', 'tbl_tpq.IdTpq = tbl_absensi_santri_link.IdTpq', 'left');

        if (!empty($idTpq)) {
            $builder->where('tbl_absensi_santri_link.IdTpq', $idTpq);
        }

        $builder->orderBy('tbl_absensi_santri_link.IdTahunAjaran', 'DESC');
        $builder->orderBy('tbl_absensi_santri_link.CreatedAt', 'DESC');

        $allLinks = $builder->get()->getResultArray();
        $activeLinks = [];
        $archiveLinks = [];

        foreach ($allLinks as $row) {
            if ((int) ($row['IdTahunAjaran'] ?? 0) < (int) $tahunAjaranSaatIni) {
                $archiveLinks[] = $row;
            } else {
                $activeLinks[] = $row;
            }
        }

        $data['links'] = $allLinks;
        $data['activeLinks'] = $activeLinks;
        $data['archiveLinks'] = $archiveLinks;
        $data['tahunAjaranSaatIni'] = $tahunAjaranSaatIni;
        $data['page_title'] = 'Manajemen Link Absensi Public';
        $data['isAdmin'] = empty($idTpq); // Admin if no IdTpq in session

        // Use renamed view
        return view('backend/absensi/linkIndex', $data);
    }

    public function linkNew()
    {
        $tpqModel = new TpqModel();
        $idTpq = session()->get('IdTpq');
        
        $data = [
            'page_title' => 'Buat Link Absensi Baru',
            'tpqList' => empty($idTpq) ? $tpqModel->findAll() : $tpqModel->where('IdTpq', $idTpq)->findAll(),
            'tahunAjaranList' => $this->getTahunAjaranList(),
            'link' => null
        ];
        
        // Use renamed view
        return view('backend/absensi/linkForm', $data);
    }

    public function linkCreate()
    {
        $linkModel = new AbsensiSantriLinkModel();
        $rules = [
            'IdTpq' => 'required',
            'IdTahunAjaran' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Generate Secure HashKey
        $hashKey = bin2hex(random_bytes(16)); // 32 chars hex
        
        // Ensure uniqueness
        while($linkModel->where('HashKey', $hashKey)->countAllResults() > 0) {
            $hashKey = bin2hex(random_bytes(16));
        }

        $linkModel->insert([
            'IdTpq' => $this->request->getPost('IdTpq'),
            'IdTahunAjaran' => $this->request->getVar('IdTahunAjaran', FILTER_DEFAULT),
            'HashKey' => $hashKey,
            'CreatedAt' => date('Y-m-d H:i:s')
        ]);

        return redirect()->to(base_url('backend/absensi/link'))->with('success', 'Link Absensi berhasil dibuat.');
    }

    public function linkEdit($id)
    {
        $linkModel = new AbsensiSantriLinkModel();
        $tpqModel = new TpqModel();
        
        $link = $linkModel->find($id);
        if (!$link) {
            return redirect()->back()->with('error', 'Data tidak ditemukan.');
        }

        $idTpq = session()->get('IdTpq');
        // Security check for Operator
        if(!empty($idTpq) && $link['IdTpq'] != $idTpq) {
             return redirect()->back()->with('error', 'Akses ditolak.');
        }

        $data = [
            'page_title' => 'Edit Link Absensi',
            'tpqList' => empty($idTpq) ? $tpqModel->findAll() : $tpqModel->where('IdTpq', $idTpq)->findAll(),
            'tahunAjaranList' => $this->getTahunAjaranList(),
            'link' => $link
        ];
        
        return view('backend/absensi/linkForm', $data);
    }

    public function linkUpdate($id)
    {
        $linkModel = new AbsensiSantriLinkModel();
        $link = $linkModel->find($id);
        if (!$link) return redirect()->back()->with('error', 'Data tidak ditemukan.');

        $rules = [
            'IdTpq' => 'required',
            'IdTahunAjaran' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $linkModel->update($id, [
            'IdTpq' => $this->request->getPost('IdTpq'),
            'IdTahunAjaran' => $this->request->getPost('IdTahunAjaran'),
        ]);

        return redirect()->to(base_url('backend/absensi/link'))->with('success', 'Data berhasil diperbarui.');
    }
    
    public function linkDelete($id)
    {
        $linkModel = new AbsensiSantriLinkModel();
        $link = $linkModel->find($id);
        if (!$link) return redirect()->back()->with('error', 'Data tidak ditemukan.');
        
        $linkModel->delete($id);
        return redirect()->to(base_url('backend/absensi/link'))->with('success', 'Link berhasil dihapus.');
    }
    
    public function linkRegenerate($id)
    {
        $linkModel = new AbsensiSantriLinkModel();
        $link = $linkModel->find($id);
        if (!$link) return redirect()->back();

        $newKey = bin2hex(random_bytes(16));
        $linkModel->update($id, ['HashKey' => $newKey]);
        
        return redirect()->back()->with('success', 'HashKey berhasil diperbarui (Link lama sudah tidak berlaku).');
    }

    private function getTahunAjaranList()
    {
       $currentYear = date('Y');
       $list = [];
       for($i = $currentYear - 2; $i <= $currentYear + 2; $i++) {
           // Store value without / for database, display with /
           $list[] = [
               'value' => $i . ($i+1),          // 20252026
               'display' => $i . '/' . ($i+1)   // 2025/2026
           ];
       }
       return $list; 
    }
}
