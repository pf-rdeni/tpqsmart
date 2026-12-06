<?php

namespace App\Controllers\Backend;

use App\Controllers\BaseController;
use App\Models\NilaiModel;
use App\Models\HelpFunctionModel;
use App\Models\SantriBaruModel;
use App\Models\MunaqosahNilaiModel;
use App\Models\MunaqosahKonfigurasiModel;
use App\Models\MunaqosahBobotNilaiModel;
use App\Models\MateriAlquranModel;

class Nilai extends BaseController
{
    protected $DataNilai;
    protected $helpFunction;
    protected $DataSantriBaru;
    protected $IdTpq;
    protected $IdKelas;
    protected $IdTahunAjaran;
    protected $settingNilaiModel;
    protected $munaqosahNilaiModel;
    protected $munaqosahKonfigurasiModel;
    protected $munaqosahBobotNilaiModel;
    protected $materiAlquranModel;
    protected $db;

    public function __construct()
    {
        $this->IdTpq = session()->get('IdTpq');
        $this->IdKelas = session()->get('IdKelas');
        $this->IdTahunAjaran = session()->get('IdTahunAjaran');
        $this->DataNilai = new NilaiModel();
        $this->helpFunction = new HelpFunctionModel();
        $this->DataSantriBaru = new SantriBaruModel();
        $this->munaqosahNilaiModel = new MunaqosahNilaiModel();
        $this->munaqosahKonfigurasiModel = new MunaqosahKonfigurasiModel();
        $this->munaqosahBobotNilaiModel = new MunaqosahBobotNilaiModel();
        $this->materiAlquranModel = new MateriAlquranModel();
        $this->db = \Config\Database::connect();
    }

    public function showDetail($IdSantri, $IdSemseter)
    {
        log_message('info', '=== showDetail: START ===');
        log_message('info', 'showDetail Parameters - IdSantri: ' . json_encode($IdSantri) . ', IdSemseter: ' . json_encode($IdSemseter));

        // ambil settingan nilai minimun dan maksimal dari session
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        // Ambil IdKelas dan IdTpq dari data santri yang sedang dilihat, bukan dari session
        // Ini penting untuk pengecekan permission yang akurat
        $IdKelas = null;
        $IdTpq = null;

        // Coba ambil dari tbl_kelas_santri berdasarkan IdSantri dan IdTahunAjaran
        $db = db_connect();
        $kelasSantri = $db->table('tbl_kelas_santri ks')
            ->select('ks.IdKelas, ks.IdTpq')
            ->where('ks.IdSantri', $IdSantri)
            ->where('ks.IdTahunAjaran', $IdTahunAjaran)
            ->where('ks.Status', 1)
            ->orderBy('ks.IdKelas', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (!empty($kelasSantri)) {
            $IdKelas = $kelasSantri['IdKelas'];
            $IdTpq = $kelasSantri['IdTpq'];
        } else {
            // Fallback: ambil dari session jika tidak ditemukan di tbl_kelas_santri
            $IdKelas = session()->get('IdKelas');
            $IdTpq = $this->IdTpq;
        }

        log_message('info', 'showDetail Data - IdTahunAjaran: ' . json_encode($IdTahunAjaran) . ', IdKelas (dari santri): ' . json_encode($IdKelas) . ', IdTpq (dari santri): ' . json_encode($IdTpq));

        $settingNilai = (object)[
            'NilaiMin' => session()->get('SettingNilaiMin'),
            'NilaiMax' => session()->get('SettingNilaiMax')
        ];

        // ambil jika settingan nilai alfabetic dari session
        $nilaiAlphabetEnabled = session()->get('SettingNilaiAlphabet') ?? false;
        log_message('info', "showDetail - NilaiAlphabetEnabled: " . ($nilaiAlphabetEnabled ? 'true' : 'false'));

        if ($nilaiAlphabetEnabled) {
            // Jika alphabet enabled, ambil detail settings
            // Gunakan IdTpq dari data santri untuk konsistensi
            $idTpqForSettings = !empty($IdTpq) ? $IdTpq : $this->IdTpq;
            log_message('info', "showDetail Query 1: getNilaiAlphabetSettings START - IdTpq: " . json_encode($idTpqForSettings));
            $queryStartTime = microtime(true);

            $settingNilai->NilaiAlphabet = $this->helpFunction->getNilaiAlphabetSettings($idTpqForSettings);

            $queryEndTime = microtime(true);
            $queryExecutionTime = ($queryEndTime - $queryStartTime) * 1000; // Convert to milliseconds
            log_message('info', "showDetail Query 1: getNilaiAlphabetSettings END - Execution Time: {$queryExecutionTime}ms");
            log_message('info', "showDetail Query 1: getNilaiAlphabetSettings Result - " . (is_null($settingNilai->NilaiAlphabet) ? 'NULL' : 'Object'));
        } else {
            $settingNilai->NilaiAlphabet = false;
        }

        try {
            // Gunakan method yang dioptimasi dengan caching
            log_message('info', 'showDetail Query 2: getDataNilaiDetailOptimized START - IdSantri: ' . json_encode($IdSantri) . ', IdSemseter: ' . json_encode($IdSemseter) . ', IdTahunAjaran: ' . json_encode($IdTahunAjaran) . ', IdKelas: ' . json_encode($IdKelas) . ', IdTpq: ' . json_encode($IdTpq));
            $queryStartTime = microtime(true);

            // TAMBAHKAN IdTpq sebagai parameter untuk menghindari double materi saat ada kelas yang sama di tahun yang sama dengan IdTpq berbeda
            $datanilai = $this->DataNilai->getDataNilaiDetailOptimized($IdSantri, $IdSemseter, $IdTahunAjaran, $IdKelas, $IdTpq);

            $queryEndTime = microtime(true);
            $queryExecutionTime = ($queryEndTime - $queryStartTime) * 1000; // Convert to milliseconds
            $resultCount = is_array($datanilai) ? count($datanilai) : (is_object($datanilai) ? count((array)$datanilai) : 0);
            log_message('info', "showDetail Query 2: getDataNilaiDetailOptimized END - Execution Time: {$queryExecutionTime}ms, Result Count: {$resultCount}");
        } catch (\Exception $e) {
            // Log error dan fallback ke method lama
            log_message('error', 'Error in showDetail optimized method: ' . $e->getMessage());
            log_message('info', 'showDetail Query 2 (FALLBACK): GetDataNilaiDetail START - IdSantri: ' . json_encode($IdSantri) . ', IdSemseter: ' . json_encode($IdSemseter) . ', IdTahunAjaran: ' . json_encode($IdTahunAjaran) . ', IdKelas: ' . json_encode($IdKelas) . ', IdTpq: ' . json_encode($IdTpq));
            $queryStartTime = microtime(true);

            // TAMBAHKAN IdTpq sebagai parameter untuk menghindari double materi saat ada kelas yang sama di tahun yang sama dengan IdTpq berbeda
            $datanilai = $this->DataNilai->GetDataNilaiDetail($IdSantri, $IdSemseter, $IdTahunAjaran, $IdKelas, $IdTpq);

            $queryEndTime = microtime(true);
            $queryExecutionTime = ($queryEndTime - $queryStartTime) * 1000; // Convert to milliseconds
            $resultCount = is_object($datanilai) ? $datanilai->getNumRows() : 0;
            log_message('info', "showDetail Query 2 (FALLBACK): GetDataNilaiDetail END - Execution Time: {$queryExecutionTime}ms, Result Count: {$resultCount}");
        }

        // LOGIKA PERMISSION BERDASARKAN USER GRUP DAN IdJabatan
        // Cek active_role dari session untuk menentukan peran yang sedang digunakan
        // Ini penting untuk user yang memiliki multiple roles (Guru, Operator, Kepala TPQ)
        $activeRole = session()->get('active_role');

        // Cek apakah user memiliki group Admin atau Operator (untuk pengecekan dasar)
        $hasAdminGroup = in_groups('Admin');
        $hasOperatorGroup = in_groups('Operator');

        // Tentukan apakah user sedang menggunakan peran Admin/Operator atau peran Guru
        // Jika active_role adalah 'guru' atau 'wali_kelas', maka user sedang menggunakan peran Guru
        // Jika active_role adalah 'operator' atau 'kepala_tpq' atau 'admin', maka user sedang menggunakan peran tersebut
        $isUsingGuruRole = in_array($activeRole, ['guru', 'wali_kelas']);
        $isUsingAdminRole = ($activeRole === 'admin' && $hasAdminGroup);
        $isUsingOperatorRole = ($activeRole === 'operator' && $hasOperatorGroup);
        $isUsingKepalaTpqRole = ($activeRole === 'kepala_tpq');

        // Jika active_role tidak ada atau tidak valid, cek berdasarkan group
        // Default: jika user memiliki group Guru dan tidak memilih peran lain, anggap sebagai Guru
        if (empty($activeRole) || (!in_array($activeRole, ['admin', 'operator', 'kepala_tpq', 'guru', 'wali_kelas']))) {
            if (in_groups('Guru')) {
                $isUsingGuruRole = true;
            } elseif ($hasAdminGroup) {
                $isUsingAdminRole = true;
            } elseif ($hasOperatorGroup) {
                $isUsingOperatorRole = true;
            }
        }

        // Tentukan isAdmin dan isOperator berdasarkan peran yang sedang digunakan
        // Jika user menggunakan peran Guru, maka bukan Admin/Operator meskipun memiliki group tersebut
        $isAdmin = $isUsingAdminRole;
        $isOperator = $isUsingOperatorRole || $isUsingKepalaTpqRole;

        // Ambil IdGuru dari session
        $IdGuru = session()->get('IdGuru');

        // Cek apakah guru adalah Wali Kelas untuk kelas yang sedang dilihat
        $isWaliKelasUntukKelasIni = false;
        $isGuruPendampingUntukKelasIni = false;

        // Hanya cek permission sebagai Guru jika user sedang menggunakan peran Guru
        if ($isUsingGuruRole && !empty($IdGuru) && !empty($IdKelas) && !empty($IdTpq) && !empty($IdTahunAjaran)) {
            // Cek apakah guru adalah Wali Kelas untuk kelas ini
            $guruKelasData = $this->helpFunction->getDataGuruKelas(
                IdGuru: $IdGuru,
                IdTpq: $IdTpq,
                IdKelas: $IdKelas,
                IdTahunAjaran: $IdTahunAjaran,
                IdJabatan: 3 // Wali Kelas
            );

            if (!empty($guruKelasData)) {
                $isWaliKelasUntukKelasIni = true;
            } else {
                // Jika bukan Wali Kelas, cek apakah dia Guru Pendamping untuk kelas ini
                // Cek semua data guru kelas untuk kelas ini (tanpa filter IdJabatan)
                $guruPendampingData = $this->helpFunction->getDataGuruKelas(
                    IdGuru: $IdGuru,
                    IdTpq: $IdTpq,
                    IdKelas: $IdKelas,
                    IdTahunAjaran: $IdTahunAjaran
                );

                // Jika ada data dan IdJabatan bukan 3 (Wali Kelas), berarti dia pendamping
                if (!empty($guruPendampingData)) {
                    foreach ($guruPendampingData as $gk) {
                        $gkArray = is_object($gk) ? (array)$gk : $gk;
                        $idJabatanGk = $gkArray['IdJabatan'] ?? null;
                        // Jika IdJabatan bukan 3 (Wali Kelas) dan tidak null, berarti dia pendamping
                        if ($idJabatanGk != 3 && $idJabatanGk != null) {
                            $isGuruPendampingUntukKelasIni = true;
                            break;
                        }
                    }
                }
            }
        }

        // Tentukan permission:
        // - Wali Kelas untuk kelas ini: bisa edit semua nilai (baik kosong maupun sudah ada)
        // - Guru Pendamping untuk kelas ini: hanya bisa edit jika nilai kosong, view jika nilai sudah ada
        // - Admin dan Operator: tidak bisa edit sama sekali (hanya view atau tidak akses)
        $canEditAll = $isWaliKelasUntukKelasIni; // Hanya Wali Kelas untuk kelas ini yang bisa edit semua
        $isGuruPendamping = $isGuruPendampingUntukKelasIni && !$isAdmin && !$isOperator; // Guru Pendamping untuk kelas ini (bukan Admin, bukan Operator)

        log_message('info', '=== showDetail: END ===');

        $data = [
            'page_title' => 'Data Nilai',
            'nilai' => $datanilai,
            'canEditAll' => $canEditAll, // Hanya Wali Kelas bisa edit semua
            'isGuruPendamping' => $isGuruPendamping, // Guru Pendamping bisa edit jika nilai kosong
            'isAdmin' => $isAdmin,
            'isOperator' => $isOperator,
            'settingNilai' => $settingNilai,
        ];

        return view('/backend/nilai/nilaiSantriDetail', $data);
    }

    public function showSantriPerKelas($semester = null)
    {
        // Cek query parameter ?semester=Ganjil|Genap jika ada
        $querySemester = $this->request->getGet('semester');
        if (in_array($querySemester, ['Ganjil', 'Genap'], true)) {
            $semester = $querySemester;
        }

        // Default ke semester saat ini sesuai rentang tanggal jika tidak dipilih manual
        if (!in_array($semester, ['Ganjil', 'Genap'], true)) {
            $semester = $this->helpFunction->getSemesterSaatIni();
        }

        $IdGuru = session()->get('IdGuru');
        $IdKelas = session()->get('IdKelas');
        $IdTahunAjaran = session()->get('IdTahunAjaran');
        $dataSantri = $this->DataSantriBaru->GetDataSantriPerKelas($this->IdTpq, $IdTahunAjaran, $IdKelas, $IdGuru);

        // ambil settingan nilai minimun dan maksimal dari session
        $settingNilai = (object)[
            'NilaiMin' => session()->get('SettingNilaiMin'),
            'NilaiMax' => session()->get('SettingNilaiMax')
        ];

        // ambil jika settingan nilai alfabetic dari session
        $nilaiAlphabetEnabled = session()->get('SettingNilaiAlphabet') ?? false;

        if ($nilaiAlphabetEnabled) {
            // Jika alphabet enabled, ambil detail settings
            $settingNilai->NilaiAlphabet = $this->helpFunction->getNilaiAlphabetSettings($this->IdTpq);
        } else {
            $settingNilai->NilaiAlphabet = false;
        }

        // Optimasi pengecekan nilai dengan single query
        $allNilai = $this->DataNilai->getAllNilaiPerKelas($IdTahunAjaran, $semester, $this->IdTpq, $IdKelas);

        // Set status penilaian sementara (akan diupdate setelah progressData dihitung)
        $nilaiStatus = [];
        foreach ($allNilai as $nilai) {
            if ($nilai->Nilai == 0) {
                $nilaiStatus[$nilai->IdSantri] = 0;
            } else if (!isset($nilaiStatus[$nilai->IdSantri])) {
                $nilaiStatus[$nilai->IdSantri] = 1;
            }
        }

        // Set status penilaian sementara untuk setiap santri
        foreach ($dataSantri as $key => $value) {
            $dataSantri[$key]->StatusPenilaian = $nilaiStatus[$value->IdSantri] ?? 0;
        }

        // Tambahkan data kelas tetap "SEMUA KELAS" di awal
        $dataKelas = [0 => 'SEMUA'];
        foreach ($dataSantri as $santri) {
            $dataKelas[$santri->IdKelas] = $santri->NamaKelas;
        }

        // OPTIMASI: Ambil data materi per kelas dalam batch (mendukung array)
        $dataMateri = [];
        $allKelasIds = array_filter(array_keys($dataKelas), function($id) { return $id != 0; });
        if (!empty($allKelasIds)) {
            // Ambil semua materi untuk semua kelas dalam 1 query
            $allMateri = $this->helpFunction->getMateriPelajaranByKelas($this->IdTpq, $allKelasIds, $semester);
            // Group by kelas
            foreach ($allMateri as $materi) {
                if (!isset($dataMateri[$materi->IdKelas])) {
                    $dataMateri[$materi->IdKelas] = [];
                }
                $dataMateri[$materi->IdKelas][] = $materi;
            }
        }

        // OPTIMASI: Ambil semua nilai detail dalam 1 query (bukan N+1 query)
        $allNilaiDetail = $this->DataNilai->getAllNilaiDetailPerKelas(
            $this->IdTpq, 
            $IdTahunAjaran, 
            $IdKelas, 
            $semester
        );

        // Group nilai per santri dan materi untuk akses cepat
        $dataNilaiDetail = [];
        foreach ($allNilaiDetail as $nilai) {
            if (!isset($dataNilaiDetail[$nilai->IdSantri])) {
                $dataNilaiDetail[$nilai->IdSantri] = [];
            }
            $dataNilaiDetail[$nilai->IdSantri][$nilai->IdMateri] = $nilai;
        }

        // OPTIMASI: Hitung progress di controller (sekali), bukan di view (berulang)
        $progressData = [];
        foreach ($dataSantri as $santri) {
            $kelasIdForProgress = $santri->IdKelas;
            $totalMateri = 0;
            $materiTerisi = 0;
            
            if (isset($dataMateri[$kelasIdForProgress]) && isset($dataNilaiDetail[$santri->IdSantri])) {
                $materiKelas = $dataMateri[$kelasIdForProgress];
                $nilaiSantri = $dataNilaiDetail[$santri->IdSantri];
                
                foreach ($materiKelas as $materi) {
                    $totalMateri++;
                    $nilaiMateri = isset($nilaiSantri[$materi->IdMateri]) ? (int)$nilaiSantri[$materi->IdMateri]->Nilai : 0;
                    // Nilai dianggap terisi jika > 0
                    if ($nilaiMateri > 0) {
                        $materiTerisi++;
                    }
                }
            }
            
            // Hitung persentase
            $persentase = $totalMateri > 0 ? round(($materiTerisi / $totalMateri) * 100, 1) : 0;
            
            // Tentukan warna badge berdasarkan persentase
            $badgeColor = 'secondary';
            if ($persentase >= 100) {
                $badgeColor = 'success';
            } elseif ($persentase >= 75) {
                $badgeColor = 'info';
            } elseif ($persentase >= 50) {
                $badgeColor = 'warning';
            } elseif ($persentase > 0) {
                $badgeColor = 'danger';
            }
            
            $progressData[$santri->IdSantri] = [
                'totalMateri' => $totalMateri,
                'materiTerisi' => $materiTerisi,
                'persentase' => $persentase,
                'badgeColor' => $badgeColor
            ];
        }

        // Update StatusPenilaian berdasarkan progress - hanya 1 jika semua materi sudah terisi (100%)
        foreach ($dataSantri as $key => $santri) {
            if (isset($progressData[$santri->IdSantri])) {
                $persentase = $progressData[$santri->IdSantri]['persentase'];
                // StatusPenilaian = 1 hanya jika persentase = 100% (semua materi sudah terisi)
                $dataSantri[$key]->StatusPenilaian = ($persentase >= 100) ? 1 : 0;
            } else {
                // Jika tidak ada progress data, tetap gunakan status sebelumnya
                $dataSantri[$key]->StatusPenilaian = $dataSantri[$key]->StatusPenilaian ?? 0;
            }
        }

        // Ambil jabatan user yang login untuk menentukan permission
        $userJabatanList = session()->get('IdJabatan') ?? [];
        $isWaliKelas = false;
        if (is_array($userJabatanList)) {
            // IdJabatan = 3 adalah Wali Kelas
            $isWaliKelas = in_array(3, $userJabatanList);
        } else {
            $isWaliKelas = ($userJabatanList == 3);
        }

        $data = [
            'page_title' => 'Data Santri Per Semester ' . $semester,
            'dataSantri' => $dataSantri,
            'dataKelas' => $dataKelas,
            'dataMateri' => $dataMateri,
            'dataNilaiDetail' => $dataNilaiDetail,
            'progressData' => $progressData,
            'semester' => $semester,
            'settingNilai' => $settingNilai,
            'isWaliKelas' => $isWaliKelas, // Flag untuk menentukan apakah user login sebagai Wali Kelas
        ];

        return view('backend/santri/santriPerKelas', $data);
    }

    public function showNilaiProfilDetail($IdSantri = null)
    {
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        // Jika user adalah Santri, ambil IdSantri dari user yang login
        $isSantri = in_groups('Santri');
        if ($isSantri && empty($IdSantri)) {
            $userNik = user()->nik ?? null;
            if (!empty($userNik)) {
                $santriData = $this->DataSantriBaru->getSantriByNik($userNik, $IdTahunAjaran);
                if (!empty($santriData)) {
                    $IdSantri = $santriData['IdSantri'];
                }
            }
        }

        if (empty($IdSantri)) {
            return redirect()->to(base_url())->with('error', 'Data santri tidak ditemukan');
        }

        // Ambil data santri lengkap
        $santriDetail = $this->DataSantriBaru->getProfilDetailSantri($IdSantri, $IdTahunAjaran);

        if (empty($santriDetail)) {
            return redirect()->to(base_url())->with('error', 'Data santri tidak ditemukan');
        }

        // Ambil IdTpq default
        $IdTpq = $santriDetail['IdTpq'] ?? $this->IdTpq;

        $db = db_connect();

        // Ambil semua kombinasi tahun ajaran, kelas, dan TPQ yang memiliki nilai dari tbl_nilai
        // Ini akan mengambil semua tahun ajaran yang memiliki data nilai, tidak hanya yang ada di tbl_kelas_santri
        $allNilaiKombinasi = $db->table('tbl_nilai n')
            ->select('n.IdTahunAjaran, n.IdKelas, n.IdTpq, k.NamaKelas')
            ->distinct()
            ->join('tbl_kelas k', 'k.IdKelas = n.IdKelas', 'inner')
            ->where('n.IdSantri', $IdSantri)
            ->orderBy('n.IdTahunAjaran', 'DESC')
            ->orderBy('k.NamaKelas', 'ASC')
            ->get()
            ->getResultArray();

        // Ambil semua kelas santri dari berbagai tahun ajaran dari tbl_kelas_santri
        $allKelasSantri = $db->table('tbl_kelas_santri ks')
            ->select('ks.IdKelas, ks.IdTahunAjaran, ks.IdTpq, k.NamaKelas')
            ->join('tbl_kelas k', 'k.IdKelas = ks.IdKelas', 'inner')
            ->where('ks.IdSantri', $IdSantri)
            ->where('ks.Status', 1)
            ->orderBy('ks.IdTahunAjaran', 'DESC')
            ->orderBy('k.NamaKelas', 'ASC')
            ->get()
            ->getResultArray();

        // Gabungkan data dari tbl_nilai dan tbl_kelas_santri
        // Prioritas: jika ada di tbl_kelas_santri, gunakan data dari sana, jika tidak gunakan dari tbl_nilai
        $combinedKelas = [];

        // Tambahkan dari tbl_kelas_santri dulu (prioritas)
        foreach ($allKelasSantri as $kelas) {
            // Pastikan IdTpq tidak null
            $kelasIdTpq = !empty($kelas['IdTpq']) ? $kelas['IdTpq'] : $IdTpq;
            $key = $kelas['IdKelas'] . '_' . $kelas['IdTahunAjaran'] . '_' . $kelasIdTpq;
            if (!isset($combinedKelas[$key])) {
                $combinedKelas[$key] = $kelas;
                // Pastikan IdTpq di-set jika null
                if (empty($combinedKelas[$key]['IdTpq'])) {
                    $combinedKelas[$key]['IdTpq'] = $kelasIdTpq;
                }
            }
        }

        // Tambahkan dari tbl_nilai jika belum ada
        foreach ($allNilaiKombinasi as $nilai) {
            // Pastikan IdTpq tidak null
            $nilaiIdTpq = !empty($nilai['IdTpq']) ? $nilai['IdTpq'] : $IdTpq;
            $key = $nilai['IdKelas'] . '_' . $nilai['IdTahunAjaran'] . '_' . $nilaiIdTpq;
            if (!isset($combinedKelas[$key])) {
                $combinedKelas[$key] = [
                    'IdKelas' => $nilai['IdKelas'],
                    'IdTahunAjaran' => $nilai['IdTahunAjaran'],
                    'IdTpq' => $nilaiIdTpq,
                    'NamaKelas' => $nilai['NamaKelas']
                ];
            }
        }

        // Konversi ke array indexed
        $allKelasSantri = array_values($combinedKelas);

        // Jika masih tidak ada data, coba ambil dari tbl_santri_baru sebagai fallback
        if (empty($allKelasSantri)) {
            $IdKelas = $santriDetail['IdKelas'] ?? $this->IdKelas;
            $IdTahunAjaran = $this->IdTahunAjaran;
            if (!empty($IdKelas) && !empty($IdTahunAjaran)) {
                $kelasInfo = $db->table('tbl_kelas')
                    ->select('IdKelas, NamaKelas')
                    ->where('IdKelas', $IdKelas)
                    ->get()
                    ->getRowArray();

                if (!empty($kelasInfo)) {
                    $allKelasSantri = [[
                        'IdKelas' => $IdKelas,
                        'IdTahunAjaran' => $IdTahunAjaran,
                        'IdTpq' => $IdTpq,
                        'NamaKelas' => $kelasInfo['NamaKelas']
                    ]];
                }
            }
        }

        // Struktur data untuk setiap kelas dengan nilai Ganjil dan Genap
        $kelasData = [];
        foreach ($allKelasSantri as $kelas) {
            $IdKelas = $kelas['IdKelas'];
            $IdTahunAjaran = $kelas['IdTahunAjaran'];
            $IdTpqKelas = $kelas['IdTpq'] ?? $IdTpq;

            // Ambil data nilai untuk semester Ganjil
            $datanilaiGanjil = [];
            try {
                $datanilaiGanjil = $this->DataNilai->getDataNilaiDetailOptimized($IdSantri, 'Ganjil', $IdTahunAjaran, $IdKelas, $IdTpqKelas);
            } catch (\Exception $e) {
                log_message('error', 'Error in showNilaiProfilDetail Ganjil: ' . $e->getMessage());
                try {
                    $datanilaiGanjil = $this->DataNilai->GetDataNilaiDetail($IdSantri, 'Ganjil', $IdTahunAjaran, $IdKelas, $IdTpqKelas);
                } catch (\Exception $e2) {
                    log_message('error', 'Error in showNilaiProfilDetail Ganjil fallback: ' . $e2->getMessage());
                }
            }

            // Ambil data nilai untuk semester Genap
            $datanilaiGenap = [];
            try {
                $datanilaiGenap = $this->DataNilai->getDataNilaiDetailOptimized($IdSantri, 'Genap', $IdTahunAjaran, $IdKelas, $IdTpqKelas);
            } catch (\Exception $e) {
                log_message('error', 'Error in showNilaiProfilDetail Genap: ' . $e->getMessage());
                try {
                    $datanilaiGenap = $this->DataNilai->GetDataNilaiDetail($IdSantri, 'Genap', $IdTahunAjaran, $IdKelas, $IdTpqKelas);
                } catch (\Exception $e2) {
                    log_message('error', 'Error in showNilaiProfilDetail Genap fallback: ' . $e2->getMessage());
                }
            }

            // Bandingkan nilai dengan semester sebelumnya dan tambahkan status
            $datanilaiGanjil = $this->compareNilaiWithPreviousSemester($datanilaiGanjil, $IdSantri, 'Ganjil', $IdTahunAjaran, $IdKelas, $IdTpqKelas);
            $datanilaiGenap = $this->compareNilaiWithPreviousSemester($datanilaiGenap, $IdSantri, 'Genap', $IdTahunAjaran, $IdKelas, $IdTpqKelas);

            // Ambil wali kelas
            $waliKelas = null;
            if (!empty($IdKelas) && !empty($IdTpqKelas) && !empty($IdTahunAjaran)) {
                $waliKelas = $this->helpFunction->getWaliKelasByIdKelas($IdKelas, $IdTpqKelas, $IdTahunAjaran);
            }

            // Format tahun ajaran untuk display
            $tahunAjaranStr = (string)$IdTahunAjaran;
            $tahunAjaranDisplay = $tahunAjaranStr;
            if (strlen($tahunAjaranStr) == 8) {
                $tahunAjaranDisplay = substr($tahunAjaranStr, 0, 4) . '/' . substr($tahunAjaranStr, 4, 4);
            }

            // Konversi nama kelas menjadi MDA jika sesuai dengan mapping
            $namaKelasOriginal = $kelas['NamaKelas'];
            $mdaCheckResult = $this->helpFunction->checkMdaKelasMapping($IdTpqKelas, $namaKelasOriginal);
            $namaKelasDisplay = $this->helpFunction->convertKelasToMda(
                $namaKelasOriginal,
                $mdaCheckResult['mappedMdaKelas']
            );

            // Hitung statistik untuk semester Ganjil
            $statistikGanjil = $this->calculateNilaiStatistics($datanilaiGanjil);

            // Hitung statistik untuk semester Genap
            $statistikGenap = $this->calculateNilaiStatistics($datanilaiGenap);

            // Tentukan semester saat ini berdasarkan bulan
            // Semester Ganjil: Juli-Desember (bulan 7-12)
            // Semester Genap: Januari-Juni (bulan 1-6)
            $currentMonth = (int)date('m');
            $semesterSaatIni = ($currentMonth >= 7) ? 'Ganjil' : 'Genap';

            // Tentukan apakah tahun ajaran ini adalah tahun ajaran saat ini
            $isTahunAjaranSaatIni = ($IdTahunAjaran == $this->IdTahunAjaran);

            // Tentukan apakah harus hide semester
            $hideGanjil = false;
            $hideGenap = false;

            if ($isTahunAjaranSaatIni) {
                // Jika tahun ajaran saat ini
                if ($semesterSaatIni == 'Ganjil') {
                    // Semester saat ini Ganjil: hide Ganjil dan Genap
                    $hideGanjil = true;
                    $hideGenap = true;
                } else {
                    // Semester saat ini Genap: hide Genap saja
                    $hideGanjil = false;
                    $hideGenap = true;
                }
            } else {
                // Tahun ajaran sebelumnya: tampilkan semua
                $hideGanjil = false;
                $hideGenap = false;
            }

            // Cek apakah setting munaqosah aktif untuk menampilkan nilai munaqosah:
            // Pembatasan AktiveTombolKelulusan hanya berlaku di tahun ajaran berjalan ($this->IdTahunAjaran).
            // Untuk tahun ajaran lampau/lama, nilai munaqosah dan pra-munaqosah selalu aktif/ditampilkan.
            $isTahunBerjalan = ($IdTahunAjaran == $this->IdTahunAjaran);
            $praMunaqosahAktif = !$isTahunBerjalan
                ? true
                : (!empty($IdTpqKelas) ? $this->munaqosahKonfigurasiModel->getSettingAsBool((string)$IdTpqKelas, 'AktiveTombolKelulusan', false) : false);
            $munaqosahAktif = !$isTahunBerjalan
                ? true
                : $this->munaqosahKonfigurasiModel->getSettingAsBool('0', 'AktiveTombolKelulusan', false);

            // Ambil data nilai munaqosah dan pra-munaqosah hanya jika setting aktif
            $nilaiMunaqosah = [];
            $nilaiPraMunaqosah = [];
            if ($munaqosahAktif) {
                $nilaiMunaqosah = $this->getNilaiMunaqosah($IdSantri, $IdTahunAjaran, $IdTpqKelas);
            }
            if ($praMunaqosahAktif) {
                $nilaiPraMunaqosah = $this->getNilaiPraMunaqosah($IdSantri, $IdTahunAjaran, $IdTpqKelas);
            }

            // Buat key unik untuk setiap kombinasi kelas dan tahun ajaran
            $key = $IdKelas . '_' . $IdTahunAjaran;
            $kelasData[$key] = [
                'IdKelas' => $IdKelas,
                'NamaKelas' => $namaKelasDisplay, // Nama kelas yang sudah dikonversi MDA jika perlu
                'IdTahunAjaran' => $IdTahunAjaran,
                'TahunAjaranDisplay' => $tahunAjaranDisplay,
                'IdTpq' => $IdTpqKelas,
                'nilaiGanjil' => $datanilaiGanjil,
                'nilaiGenap' => $datanilaiGenap,
                'statistikGanjil' => $statistikGanjil,
                'statistikGenap' => $statistikGenap,
                'nilaiMunaqosah' => $nilaiMunaqosah,
                'nilaiPraMunaqosah' => $nilaiPraMunaqosah,
                'munaqosahAktif' => ($munaqosahAktif || $praMunaqosahAktif),
                'waliKelas' => $waliKelas ? ($waliKelas->Nama ?? '') : '',
                'hideGanjil' => $hideGanjil,
                'hideGenap' => $hideGenap,
            ];
        }

        // Ambil nama orang tua
        $namaOrangTua = '';
        if (!empty($santriDetail['NamaAyah'])) {
            $namaOrangTua = $santriDetail['NamaAyah'];
            if (!empty($santriDetail['NamaIbu'])) {
                $namaOrangTua .= ' / ' . $santriDetail['NamaIbu'];
            }
        } elseif (!empty($santriDetail['NamaIbu'])) {
            $namaOrangTua = $santriDetail['NamaIbu'];
        }

        // Ambil foto profil
        $photoUrl = base_url('images/no-photo.jpg');
        if (!empty($santriDetail['PhotoProfil'])) {
            $photoPath = FCPATH . 'uploads/santri/' . $santriDetail['PhotoProfil'];
            if (file_exists($photoPath)) {
                $photoUrl = base_url('uploads/santri/' . $santriDetail['PhotoProfil']);
            }
        }

        // Gabungkan semua data munaqosah dari semua kelas menjadi satu
        $allNilaiMunaqosah = [];
        $allNilaiPraMunaqosah = [];
        $munaqosahAktifGlobal = false;
        $tahunAjaranList = [];

        foreach ($kelasData as $kelas) {
            $munaqosahAktif = $kelas['munaqosahAktif'] ?? false;
            if ($munaqosahAktif) {
                $munaqosahAktifGlobal = true;
                $tahunAjaran = $kelas['IdTahunAjaran'] ?? '';
                if (!empty($tahunAjaran) && !in_array($tahunAjaran, $tahunAjaranList)) {
                    $tahunAjaranList[] = $tahunAjaran;
                }
                if (!empty($kelas['nilaiMunaqosah'])) {
                    foreach ($kelas['nilaiMunaqosah'] as $nilai) {
                        $nilai['NamaKelas'] = $kelas['NamaKelas'];
                        $nilai['TahunAjaranDisplay'] = $kelas['TahunAjaranDisplay'];
                        $allNilaiMunaqosah[] = $nilai;
                    }
                }
                if (!empty($kelas['nilaiPraMunaqosah'])) {
                    foreach ($kelas['nilaiPraMunaqosah'] as $nilai) {
                        $nilai['NamaKelas'] = $kelas['NamaKelas'];
                        $nilai['TahunAjaranDisplay'] = $kelas['TahunAjaranDisplay'];
                        $allNilaiPraMunaqosah[] = $nilai;
                    }
                }
            }
        }

        // Ambil data bobot untuk semua tahun ajaran yang ada
        $bobotMap = [];
        foreach ($tahunAjaranList as $tahunAjaran) {
            $bobotData = $this->munaqosahBobotNilaiModel->getBobotWithKategori($tahunAjaran);
            foreach ($bobotData as $row) {
                $catId = $row['IdKategoriMateri'] ?? '';
                if (!empty($catId)) {
                    // Gunakan tahun ajaran sebagai key untuk mapping
                    $key = $tahunAjaran . '_' . $catId;
                    $bobotMap[$key] = (float)($row['NilaiBobot'] ?? 0);
                }
            }

            // Jika tidak ada data untuk tahun ajaran spesifik, coba ambil dari default
            if (empty($bobotData)) {
                $defaultBobot = $this->munaqosahBobotNilaiModel->getBobotWithKategori('Default');
                foreach ($defaultBobot as $row) {
                    $catId = $row['IdKategoriMateri'] ?? '';
                    if (!empty($catId)) {
                        $key = $tahunAjaran . '_' . $catId;
                        if (!isset($bobotMap[$key])) {
                            $bobotMap[$key] = (float)($row['NilaiBobot'] ?? 0);
                        }
                    }
                }
            }
        }

        return view('backend/nilai/nilaiSantriDetailPersonal', [
            'page_title' => 'Detail Nilai',
            'kelasData' => $kelasData,
            'santri' => $santriDetail,
            'namaOrangTua' => $namaOrangTua,
            'photoUrl' => $photoUrl,
            'IdTahunAjaran' => $this->IdTahunAjaran,
            'allNilaiMunaqosah' => $allNilaiMunaqosah,
            'allNilaiPraMunaqosah' => $allNilaiPraMunaqosah,
            'munaqosahAktifGlobal' => $munaqosahAktifGlobal,
            'bobotMap' => $bobotMap,
        ]);
    }

    private function prepareDetailNilaiData($semester)
    {
        $activeRole = session()->get('active_role');
        $isOperatorOrAdmin = in_array($activeRole, ['admin', 'operator'], true)
            || (empty($activeRole) && (in_groups('Admin') || in_groups('Operator')));
        $IdKelas = $isOperatorOrAdmin ? null : session()->get('IdKelas');
        $IdTahunAjaran = session()->get('IdTahunAjaran');
        $IdTpq = $this->IdTpq;

        // Buat query dari tbl_nilai dengan menggabungkan tbl_santri_baru dan tbl_kelas
        $datanilai = $this->DataNilai->getDataNilaiPerKelas($IdTpq, $IdKelas, $IdTahunAjaran, $semester);

        // Konversi nama kelas menjadi MDA jika sesuai dengan mapping
        $dataKelas = [];
        foreach ($datanilai as $key => $nilai) {
            $namaKelasOriginal = $nilai['Nama Kelas'];

            // Check MDA mapping dan convert nama kelas jika sesuai
            $mdaCheckResult = $this->helpFunction->checkMdaKelasMapping($IdTpq, $namaKelasOriginal);
            $namaKelasDisplay = $this->helpFunction->convertKelasToMda(
                $namaKelasOriginal,
                $mdaCheckResult['mappedMdaKelas']
            );

            // Simpan nama kelas yang sudah dikonversi untuk tab dan display
            if (!isset($dataKelas[$nilai['IdKelas']])) {
                $dataKelas[$nilai['IdKelas']] = $namaKelasDisplay;
            }

            // Update nama kelas di data nilai untuk ditampilkan di tabel
            $datanilai[$key]['Nama Kelas'] = $namaKelasDisplay;
        }

        $dataMateri = [];
        // Ambil data materi pelajaran berdasarkan kelas
        foreach ($dataKelas as $idKelas => $namaKelas) {
            $dataMateri[$idKelas] = $this->helpFunction->getMateriPelajaranByKelas($IdTpq, $idKelas, $semester);
        }

        // Ambil settingan nilai minimum dan maksimum dari session
        $settingNilai = (object)[
            'NilaiMin' => session()->get('SettingNilaiMin'),
            'NilaiMax' => session()->get('SettingNilaiMax')
        ];

        // Ambil settingan nilai alfabetic dari session
        $nilaiAlphabetEnabled = session()->get('SettingNilaiAlphabet') ?? false;
        if ($nilaiAlphabetEnabled) {
            $settingNilai->NilaiAlphabet = $this->helpFunction->getNilaiAlphabetSettings($this->IdTpq);
        } else {
            $settingNilai->NilaiAlphabet = false;
        }

        // Ambil settingan angka arabic dari tbl_tools
        $settingNilai->NilaiArabic = session()->get('SettingNilaiArabic') ?? false;

        // Ambil ranking dan ringkasan absensi per kelas menggunakan logika yang sama dengan showRanking
        $kelasIdsForSummary = !empty($IdKelas) ? $IdKelas : array_keys($dataKelas);
        $summaryRows = !empty($kelasIdsForSummary)
            ? $this->DataNilai->getDataNilaiPerSemester($IdTpq, $kelasIdsForSummary, $IdTahunAjaran, $semester)
            : [];
        $rankingMap = [];
        $absensiMap = [];
        $tieMateriMap = [];
        $tieConfigPerKelas = [];
        $tieMateriNames = [];
        $nilaiRataRataMap = [];
        foreach ($summaryRows as $row) {
            $key = $row->IdSantri . '_' . $row->IdKelas;
            $rankingMap[$key] = $row->Rangking;
            $absensiMap[$key] = [
                'hadir' => (int)($row->JumlahHadir ?? 0),
                'alfa' => (int)($row->JumlahAlfa ?? 0),
            ];
            $tieMateriMap[$key] = $row->TieMateriValues ?? [];
            $nilaiRataRataMap[$key] = (float)($row->NilaiRataRata ?? 0);
            if (!isset($tieConfigPerKelas[$row->IdKelas]) && isset($row->TieConfig)) {
                $tieConfigPerKelas[$row->IdKelas] = $row->TieConfig;
            }
            if (empty($tieMateriNames) && !empty($row->TieMateriNames)) {
                $tieMateriNames = $row->TieMateriNames;
            }
        }

        return [
            'IdTpq' => $IdTpq,
            'IdTahunAjaran' => $IdTahunAjaran,
            'dataKelas' => $dataKelas,
            'dataNilai' => $datanilai,
            'dataMateri' => $dataMateri,
            'settingNilai' => $settingNilai,
            'rankingMap' => $rankingMap,
            'absensiMap' => $absensiMap,
            'tieMateriMap' => $tieMateriMap,
            'tieConfigPerKelas' => $tieConfigPerKelas,
            'tieMateriNames' => $tieMateriNames,
            'nilaiRataRataMap' => $nilaiRataRataMap,
        ];
    }

    public function showDetailNilaiSantriPerKelas($semester = null)
    {
        // Cek query parameter ?semester=Ganjil|Genap jika ada
        $querySemester = $this->request->getGet('semester');
        if (in_array($querySemester, ['Ganjil', 'Genap'], true)) {
            $semester = $querySemester;
        }

        // Default ke semester saat ini sesuai rentang tanggal jika tidak dipilih manual
        if (!in_array($semester, ['Ganjil', 'Genap'], true)) {
            $semester = $this->helpFunction->getSemesterSaatIni();
        }

        $detailData = $this->prepareDetailNilaiData($semester);

        $data = [
            'page_title' => 'Data Nilai Santri Per Kelas',
            'semester' => $semester,
            'dataKelas' => $detailData['dataKelas'],
            'dataNilai' => $detailData['dataNilai'],
            'dataMateri' => $detailData['dataMateri'],
            'settingNilai' => $detailData['settingNilai'],
            'rankingMap' => $detailData['rankingMap'],
            'absensiMap' => $detailData['absensiMap'],
            'tieConfigPerKelas' => $detailData['tieConfigPerKelas'],
            'tieMateriNames' => $detailData['tieMateriNames'],
        ];

        return view('backend/nilai/nilaiSantriDetailPerKelas', $data);
    }

    public function exportDetailNilai()
    {
        $semester = $this->request->getGet('semester');
        if (!in_array($semester, ['Ganjil', 'Genap'], true)) {
            $semester = $this->helpFunction->getSemesterSaatIni();
        }

        $format = $this->request->getGet('format') === 'excel' ? 'excel' : 'pdf';
        $model = $this->request->getGet('model') === 'b' ? 'b' : 'a';
        $paper = strtoupper((string)$this->request->getGet('paper')) === 'A4' ? 'A4' : 'F4';
        $orientation = $this->request->getGet('orientation') === 'portrait' ? 'portrait' : 'landscape';
        $kelasFilter = $this->request->getGet('kelas') ?: 'all';
        $showSummary = $this->request->getGet('show_summary') !== '0';
        $showNis = $this->request->getGet('show_nis') === '1';
        $fontSize = (int)($this->request->getGet('font_size') ?: 9);

        $detailData = $this->prepareDetailNilaiData($semester);
        $selectedKelas = $detailData['dataKelas'];
        if ($kelasFilter !== 'all' && isset($selectedKelas[$kelasFilter])) {
            $selectedKelas = [$kelasFilter => $selectedKelas[$kelasFilter]];
        }

        $tpqRow = $this->db->table('tbl_tpq')->select('NamaTpq')->where('IdTpq', $detailData['IdTpq'])->get()->getRowArray();
        $namaTpq = $tpqRow['NamaTpq'] ?? '';

        $html = view('backend/nilai/exportDetailNilai', [
            'semester' => $semester,
            'format' => $format,
            'model' => $model,
            'paper' => $paper,
            'orientation' => $orientation,
            'showSummary' => $showSummary,
            'showNis' => $showNis,
            'fontSize' => $fontSize,
            'namaTpq' => $namaTpq,
            'IdTahunAjaran' => $detailData['IdTahunAjaran'],
            'selectedKelas' => $selectedKelas,
            'dataNilai' => $detailData['dataNilai'],
            'dataMateri' => $detailData['dataMateri'],
            'settingNilai' => $detailData['settingNilai'],
            'rankingMap' => $detailData['rankingMap'],
            'absensiMap' => $detailData['absensiMap'],
            'tieConfigPerKelas' => $detailData['tieConfigPerKelas'],
            'tieMateriNames' => $detailData['tieMateriNames'],
            'nilaiRataRataMap' => $detailData['nilaiRataRataMap'],
        ]);

        $fileBase = 'Detail_Nilai_' . $semester . '_Model_' . strtoupper($model) . '_' . $paper;

        if ($format === 'excel') {
            return $this->response
                ->setHeader('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $fileBase . '.xls"')
                ->setHeader('Cache-Control', 'max-age=0')
                ->setBody("\xEF\xBB\xBF" . $html);
        }

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Arial Unicode MS');
        $options->set('isFontSubsettingEnabled', true);
        $options->set('defaultMediaType', 'print');

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        if ($paper === 'A4') {
            $dompdf->setPaper('A4', $orientation);
        } else {
            // F4 (21cm x 33cm) dalam point
            $dompdf->setPaper([0, 0, 595.276, 935.433], $orientation);
        }
        $dompdf->render();

        if (ob_get_level()) {
            ob_end_clean();
        }
        $dompdf->stream($fileBase . '.pdf', ['Attachment' => false]);
        exit();
    }

    public function update($Edit = false)
    {
        try {
            //Get IdGuru dari session login
            $IdGuru = session()->get('IdGuru');
            $Id = $this->request->getVar('Id');

            // check jika radio button ada nilai maka nilai di ambil dari radio button
            if ($this->request->getVar('NilaiRadio') !== null) {
                $Nilai = $this->request->getVar('NilaiRadio');
            } else {
                // Jika tidak ada nilai dari radio button, ambil dari inputan teks
                $Nilai = $this->request->getVar('Nilai');
            }

            // Validasi nilai sesuai dengan setting (sama seperti di modal)
            $nilaiMin = session()->get('SettingNilaiMin') ?? 0;
            $nilaiMax = session()->get('SettingNilaiMax') ?? 100;

            // Konversi nilai ke float untuk validasi
            $nilaiFloat = floatval($Nilai);

            // Validasi range nilai (kecuali jika nilai adalah 0 atau kosong untuk reset)
            if ($Nilai !== '' && $Nilai !== null && $Nilai !== '0') {
                if ($nilaiFloat < $nilaiMin || $nilaiFloat > $nilaiMax) {
                    return $this->response->setJSON([
                        'status' => 'error',
                        'message' => "Nilai harus antara {$nilaiMin} dan {$nilaiMax}"
                    ]);
                }
            }

            $result = $this->DataNilai->save([
                'Id' => $Id,
                'IdGuru' => $IdGuru,
                'Nilai' => $Nilai,
            ]);

            if ($result) {
                // Clear cache setelah update nilai
                $this->DataNilai->clearNilaiCache();

                // Mengembalikan respons JSON
                return $this->response->setJSON(['status' => 'success', 'newValue' => $Nilai, 'message' => 'Data berhasil diperbarui']);
            } else {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Gagal memperbarui data']);
            }
        } catch (\Exception $e) {
            // Mengembalikan respons JSON dengan kesalahan
            return $this->response->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * Membandingkan nilai dengan semester sebelumnya dan menambahkan status
     * 
     * @param array|object $currentNilai Data nilai semester saat ini
     * @param string $IdSantri ID Santri
     * @param string $currentSemester Semester saat ini (Ganjil/Genap)
     * @param string $IdTahunAjaran Tahun ajaran saat ini
     * @param string $IdKelas ID Kelas
     * @param string $IdTpq ID TPQ
     * @return array|object Data nilai dengan status perbandingan
     */
    private function compareNilaiWithPreviousSemester($currentNilai, $IdSantri, $currentSemester, $IdTahunAjaran, $IdKelas, $IdTpq)
    {
        // Konversi ke array jika object
        $nilaiArray = [];
        if (is_array($currentNilai)) {
            $nilaiArray = $currentNilai;
        } elseif (is_object($currentNilai) && method_exists($currentNilai, 'getResult')) {
            $nilaiArray = $currentNilai->getResult();
        } elseif (is_object($currentNilai)) {
            $nilaiArray = [$currentNilai];
        }

        if (empty($nilaiArray)) {
            return $currentNilai;
        }

        // Tentukan semester sebelumnya
        // Logika:
        // - Semester Genap (2025/2026) → bandingkan dengan Semester Ganjil (2025/2026) tahun ajaran yang sama
        // - Semester Ganjil (2025/2026) → bandingkan dengan Semester Genap (2024/2025) tahun ajaran sebelumnya
        $previousSemester = null;
        $previousTahunAjaran = null;

        if ($currentSemester == 'Genap') {
            // Semester sebelumnya adalah Ganjil dari tahun ajaran yang sama
            $previousSemester = 'Ganjil';
            $previousTahunAjaran = $IdTahunAjaran;
            log_message('debug', "Perbandingan nilai: Semester Genap ({$IdTahunAjaran}) dibandingkan dengan Semester Ganjil ({$previousTahunAjaran})");
        } else {
            // Semester sebelumnya adalah Genap dari tahun ajaran sebelumnya
            $previousSemester = 'Genap';
            // Gunakan fungsi dari HelpFunctionModel untuk mendapatkan tahun ajaran sebelumnya
            $previousTahunAjaran = $this->helpFunction->getTahunAjaranSebelumnyaDari($IdTahunAjaran);
            log_message('debug', "Perbandingan nilai: Semester Ganjil ({$IdTahunAjaran}) dibandingkan dengan Semester Genap ({$previousTahunAjaran})");
        }

        // Ambil nilai dari semester sebelumnya
        // Untuk semester Ganjil: cari di kelas sebelumnya di tahun ajaran sebelumnya
        // Untuk semester Genap: cari di kelas yang sama di tahun ajaran yang sama
        $previousNilai = [];

        $db = db_connect();

        // Tentukan kelas yang akan dicari
        $previousIdKelas = null;
        $searchInSpecificClass = false;

        if ($currentSemester == 'Ganjil') {
            // Untuk semester Ganjil, cari di kelas sebelumnya
            $previousIdKelas = $this->getPreviousKelas($IdKelas);
            $searchInSpecificClass = ($previousIdKelas !== null);
            log_message('debug', "Semester Ganjil: Mencari nilai di kelas sebelumnya - Kelas saat ini: {$IdKelas}, Kelas sebelumnya: " . ($previousIdKelas ?? 'null'));
        } else {
            // Untuk semester Genap, cari di kelas yang sama
            $previousIdKelas = $IdKelas;
            $searchInSpecificClass = true;
            log_message('debug', "Semester Genap: Mencari nilai di kelas yang sama - Kelas: {$IdKelas}");
        }

        // Cari kelas santri di tahun ajaran sebelumnya
        $previousKelasSantri = $db->table('tbl_kelas_santri')
            ->select('IdKelas, IdTpq')
            ->where('IdSantri', $IdSantri)
            ->where('IdTahunAjaran', $previousTahunAjaran);

        // Jika ada kelas sebelumnya yang ditentukan, filter berdasarkan kelas tersebut
        if ($searchInSpecificClass && $previousIdKelas !== null) {
            $previousKelasSantri->where('IdKelas', $previousIdKelas);
        }

        $previousKelasSantri = $previousKelasSantri->get()->getResultArray();

        log_message('debug', "Mencari nilai semester sebelumnya - IdSantri: {$IdSantri}, Semester: {$previousSemester}, TahunAjaran: {$previousTahunAjaran}, Kelas yang dicari: " . ($previousIdKelas ?? 'semua') . ", Jumlah kelas ditemukan: " . count($previousKelasSantri));

        // Jika ada kelas di tahun ajaran sebelumnya, cari nilai di kelas tersebut
        if (!empty($previousKelasSantri)) {
            foreach ($previousKelasSantri as $prevKelas) {
                $prevIdKelas = $prevKelas['IdKelas'];
                $prevIdTpq = $prevKelas['IdTpq'] ?? $IdTpq;

                try {
                    log_message('debug', "Mencari nilai di kelas: {$prevIdKelas}, TPQ: {$prevIdTpq}");
                    $previousNilaiResult = $this->DataNilai->getDataNilaiDetailOptimized($IdSantri, $previousSemester, $previousTahunAjaran, $prevIdKelas, $prevIdTpq);

                    $tempNilai = [];
                    if (is_array($previousNilaiResult)) {
                        $tempNilai = $previousNilaiResult;
                    } elseif (is_object($previousNilaiResult) && method_exists($previousNilaiResult, 'getResult')) {
                        $tempNilai = $previousNilaiResult->getResult();
                    } elseif (is_object($previousNilaiResult)) {
                        $tempNilai = [$previousNilaiResult];
                    }

                    // Gabungkan dengan nilai yang sudah ada (hindari duplikasi berdasarkan IdMateri)
                    foreach ($tempNilai as $temp) {
                        $idMateri = is_object($temp) ? $temp->IdMateri : ($temp['IdMateri'] ?? null);
                        if ($idMateri) {
                            // Cek apakah IdMateri sudah ada
                            $exists = false;
                            foreach ($previousNilai as $existing) {
                                $existingIdMateri = is_object($existing) ? $existing->IdMateri : ($existing['IdMateri'] ?? null);
                                if ($existingIdMateri == $idMateri) {
                                    $exists = true;
                                    break;
                                }
                            }
                            if (!$exists) {
                                $previousNilai[] = $temp;
                            }
                        }
                    }
                } catch (\Exception $e) {
                    log_message('debug', "Error mencari nilai di kelas {$prevIdKelas}: " . $e->getMessage());
                    // Fallback: coba dengan method lama
                    try {
                        $previousNilaiResult = $this->DataNilai->GetDataNilaiDetail($IdSantri, $previousSemester, $previousTahunAjaran, $prevIdKelas, $prevIdTpq);
                        if (is_object($previousNilaiResult) && method_exists($previousNilaiResult, 'getResult')) {
                            $tempNilai = $previousNilaiResult->getResult();
                            foreach ($tempNilai as $temp) {
                                $idMateri = is_object($temp) ? $temp->IdMateri : ($temp['IdMateri'] ?? null);
                                if ($idMateri) {
                                    $exists = false;
                                    foreach ($previousNilai as $existing) {
                                        $existingIdMateri = is_object($existing) ? $existing->IdMateri : ($existing['IdMateri'] ?? null);
                                        if ($existingIdMateri == $idMateri) {
                                            $exists = true;
                                            break;
                                        }
                                    }
                                    if (!$exists) {
                                        $previousNilai[] = $temp;
                                    }
                                }
                            }
                        }
                    } catch (\Exception $e2) {
                        log_message('debug', "Error fallback mencari nilai di kelas {$prevIdKelas}: " . $e2->getMessage());
                    }
                }
            }
        } else {
            // Jika tidak ada kelas di tahun ajaran sebelumnya dengan filter kelas sebelumnya, 
            // coba cari di semua kelas di tahun ajaran sebelumnya sebagai fallback
            log_message('debug', "Tidak ada kelas di tahun ajaran sebelumnya dengan filter, mencoba mencari di semua kelas");
            $allPreviousKelas = $db->table('tbl_kelas_santri')
                ->select('IdKelas, IdTpq')
                ->where('IdSantri', $IdSantri)
                ->where('IdTahunAjaran', $previousTahunAjaran)
                ->where('Status', 1)
                ->get()
                ->getResultArray();

            log_message('debug', "Fallback: Jumlah semua kelas di tahun ajaran sebelumnya: " . count($allPreviousKelas));

            if (!empty($allPreviousKelas)) {
                foreach ($allPreviousKelas as $prevKelas) {
                    $prevIdKelas = $prevKelas['IdKelas'];
                    $prevIdTpq = $prevKelas['IdTpq'] ?? $IdTpq;

                    try {
                        log_message('debug', "Fallback: Mencari nilai di kelas: {$prevIdKelas}, TPQ: {$prevIdTpq}");
                        $previousNilaiResult = $this->DataNilai->getDataNilaiDetailOptimized($IdSantri, $previousSemester, $previousTahunAjaran, $prevIdKelas, $prevIdTpq);

                        $tempNilai = [];
                        if (is_array($previousNilaiResult)) {
                            $tempNilai = $previousNilaiResult;
                        } elseif (is_object($previousNilaiResult) && method_exists($previousNilaiResult, 'getResult')) {
                            $tempNilai = $previousNilaiResult->getResult();
                        } elseif (is_object($previousNilaiResult)) {
                            $tempNilai = [$previousNilaiResult];
                        }

                        log_message('debug', "Fallback: Ditemukan " . count($tempNilai) . " nilai di kelas {$prevIdKelas}");

                        foreach ($tempNilai as $temp) {
                            $idMateri = is_object($temp) ? $temp->IdMateri : ($temp['IdMateri'] ?? null);
                            if ($idMateri) {
                                $exists = false;
                                foreach ($previousNilai as $existing) {
                                    $existingIdMateri = is_object($existing) ? $existing->IdMateri : ($existing['IdMateri'] ?? null);
                                    if ($existingIdMateri == $idMateri) {
                                        $exists = true;
                                        break;
                                    }
                                }
                                if (!$exists) {
                                    $previousNilai[] = $temp;
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        log_message('debug', "Error mencari nilai di kelas {$prevIdKelas} (fallback): " . $e->getMessage());
                        // Coba dengan method lama
                        try {
                            $previousNilaiResult = $this->DataNilai->GetDataNilaiDetail($IdSantri, $previousSemester, $previousTahunAjaran, $prevIdKelas, $prevIdTpq);
                            if (is_object($previousNilaiResult) && method_exists($previousNilaiResult, 'getResult')) {
                                $tempNilai = $previousNilaiResult->getResult();
                                foreach ($tempNilai as $temp) {
                                    $idMateri = is_object($temp) ? $temp->IdMateri : ($temp['IdMateri'] ?? null);
                                    if ($idMateri) {
                                        $exists = false;
                                        foreach ($previousNilai as $existing) {
                                            $existingIdMateri = is_object($existing) ? $existing->IdMateri : ($existing['IdMateri'] ?? null);
                                            if ($existingIdMateri == $idMateri) {
                                                $exists = true;
                                                break;
                                            }
                                        }
                                        if (!$exists) {
                                            $previousNilai[] = $temp;
                                        }
                                    }
                                }
                            }
                        } catch (\Exception $e2) {
                            log_message('debug', "Error fallback method lama di kelas {$prevIdKelas}: " . $e2->getMessage());
                        }
                    }
                }
            }
        }

        log_message('debug', "Total data nilai semester sebelumnya ditemukan: " . count($previousNilai) . " materi");

        // Buat mapping nilai sebelumnya berdasarkan IdMateri
        // Gunakan string untuk key agar matching lebih reliable
        $previousNilaiMap = [];
        foreach ($previousNilai as $prev) {
            $idMateri = is_object($prev) ? $prev->IdMateri : ($prev['IdMateri'] ?? null);
            $nilai = is_object($prev) ? $prev->Nilai : ($prev['Nilai'] ?? null);
            if ($idMateri !== null && $nilai !== null) {
                // Konversi IdMateri ke string untuk konsistensi
                $idMateriKey = (string)$idMateri;
                $previousNilaiMap[$idMateriKey] = (float)$nilai;
                log_message('debug', "Mapping nilai sebelumnya - IdMateri: {$idMateriKey}, Nilai: {$nilai}");
            }
        }

        log_message('debug', "Total mapping nilai sebelumnya: " . count($previousNilaiMap) . " materi");

        // Bandingkan dan tambahkan status
        $result = [];
        foreach ($nilaiArray as $nilai) {
            $idMateri = is_object($nilai) ? $nilai->IdMateri : ($nilai['IdMateri'] ?? null);
            $currentNilaiValue = is_object($nilai) ? $nilai->Nilai : ($nilai['Nilai'] ?? null);

            $status = 'baru'; // Default: materi baru
            $previousNilaiValue = null;

            if ($idMateri !== null) {
                // Konversi IdMateri ke string untuk matching
                $idMateriKey = (string)$idMateri;

                if (isset($previousNilaiMap[$idMateriKey])) {
                    $previousNilaiValue = $previousNilaiMap[$idMateriKey];
                    $currentNilaiFloat = (float)$currentNilaiValue;

                    log_message('debug', "Membandingkan nilai - IdMateri: {$idMateriKey}, Nilai sekarang: {$currentNilaiFloat}, Nilai sebelumnya: {$previousNilaiValue}");

                    if ($currentNilaiFloat > $previousNilaiValue) {
                        $status = 'naik';
                    } elseif ($currentNilaiFloat < $previousNilaiValue) {
                        $status = 'turun';
                    } else {
                        $status = 'sama';
                    }
                } else {
                    log_message('debug', "Materi baru - IdMateri: {$idMateriKey} tidak ditemukan di semester sebelumnya");
                }
            }

            // Tambahkan status ke data nilai
            if (is_object($nilai)) {
                $nilai->statusNilai = $status;
                $nilai->previousNilai = $previousNilaiValue;
            } else {
                $nilai['statusNilai'] = $status;
                $nilai['previousNilai'] = $previousNilaiValue;
            }

            $result[] = $nilai;
        }

        // Kembalikan dalam format yang sama dengan input
        if (is_array($currentNilai)) {
            return $result;
        } elseif (is_object($currentNilai) && method_exists($currentNilai, 'getResult')) {
            // Jika object dengan method getResult, kembalikan sebagai array
            return $result;
        } else {
            return !empty($result) ? $result[0] : $currentNilai;
        }
    }

    /**
     * Mendapatkan kelas sebelumnya berdasarkan ID kelas saat ini
     * @param string $idKelas ID kelas saat ini
     * @return string|null ID kelas sebelumnya, atau null jika tidak ada
     */
    private function getPreviousKelas($idKelas)
    {
        // Mapping kelas sebelumnya (kebalikan dari getNextKelas)
        $previousClassMapping = [
            2 => 1,   // TKQA -> TKQ
            3 => 2,   // TKQB -> TKQA
            4 => 3,   // TPQ1/SD1 -> TKQB
            5 => 4,   // TPQ2/SD2 -> TPQ1/SD1
            6 => 5,   // TPQ3/SD3 -> TPQ2/SD2
            7 => 6,   // TPQ4/SD4 -> TPQ3/SD3
            8 => 7,   // TPQ5/SD5 -> TPQ4/SD4
            9 => 8,   // TPQ6/SD6 -> TPQ5/SD5
            10 => 9,  // ALUMNI -> TPQ6/SD6
        ];

        return $previousClassMapping[$idKelas] ?? null;
    }

    /**
     * Menghitung statistik nilai (naik, turun, sama, baru)
     * @param array|object $nilaiData Data nilai
     * @return array Statistik dengan keys: naik, turun, sama, baru, total
     */
    private function calculateNilaiStatistics($nilaiData)
    {
        // Konversi ke array jika object
        $nilaiArray = [];
        if (is_array($nilaiData)) {
            $nilaiArray = $nilaiData;
        } elseif (is_object($nilaiData) && method_exists($nilaiData, 'getResult')) {
            $nilaiArray = $nilaiData->getResult();
        } elseif (is_object($nilaiData)) {
            $nilaiArray = [$nilaiData];
        }

        $statistik = [
            'naik' => 0,
            'turun' => 0,
            'sama' => 0,
            'baru' => 0,
            'total' => count($nilaiArray)
        ];

        foreach ($nilaiArray as $nilai) {
            $status = is_object($nilai) ? ($nilai->statusNilai ?? 'baru') : ($nilai['statusNilai'] ?? 'baru');

            switch ($status) {
                case 'naik':
                    $statistik['naik']++;
                    break;
                case 'turun':
                    $statistik['turun']++;
                    break;
                case 'sama':
                    $statistik['sama']++;
                    break;
                default:
                    $statistik['baru']++;
                    break;
            }
        }

        return $statistik;
    }

    /**
     * Ambil data nilai munaqosah untuk santri tertentu
     */
    private function getNilaiMunaqosah($IdSantri, $IdTahunAjaran, $IdTpq)
    {
        try {
            $builder = $this->db->table('tbl_munaqosah_nilai mn');
            $builder->select('mn.*, mp.NamaMateri, km.NamaKategoriMateri, r.NoPeserta');
            $builder->join('tbl_materi_pelajaran mp', 'mp.IdMateri = mn.IdMateri', 'left');
            $builder->join('tbl_kategori_materi km', 'km.IdKategoriMateri = mn.IdKategoriMateri', 'left');
            $builder->join('tbl_munaqosah_registrasi_uji r', 'r.NoPeserta = mn.NoPeserta AND r.IdTahunAjaran = mn.IdTahunAjaran AND r.TypeUjian = mn.TypeUjian', 'left');
            $builder->where('mn.IdSantri', $IdSantri);
            $builder->where('mn.IdTahunAjaran', $IdTahunAjaran);
            $builder->where('mn.IdTpq', $IdTpq);
            $builder->where('mn.TypeUjian', 'munaqosah');
            $builder->orderBy('km.NamaKategoriMateri', 'ASC');
            $builder->orderBy('mp.NamaMateri', 'ASC');

            return $builder->get()->getResultArray();
        } catch (\Exception $e) {
            log_message('error', 'Error in getNilaiMunaqosah: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Ambil data nilai pra-munaqosah untuk santri tertentu
     */
    private function getNilaiPraMunaqosah($IdSantri, $IdTahunAjaran, $IdTpq)
    {
        try {
            $builder = $this->db->table('tbl_munaqosah_nilai mn');
            $builder->select('mn.*, mp.NamaMateri, km.NamaKategoriMateri, r.NoPeserta');
            $builder->join('tbl_materi_pelajaran mp', 'mp.IdMateri = mn.IdMateri', 'left');
            $builder->join('tbl_kategori_materi km', 'km.IdKategoriMateri = mn.IdKategoriMateri', 'left');
            $builder->join('tbl_munaqosah_registrasi_uji r', 'r.NoPeserta = mn.NoPeserta AND r.IdTahunAjaran = mn.IdTahunAjaran AND r.TypeUjian = mn.TypeUjian', 'left');
            $builder->where('mn.IdSantri', $IdSantri);
            $builder->where('mn.IdTahunAjaran', $IdTahunAjaran);
            $builder->where('mn.IdTpq', $IdTpq);
            $builder->where('mn.TypeUjian', 'pra-munaqosah');
            $builder->orderBy('km.NamaKategoriMateri', 'ASC');
            $builder->orderBy('mp.NamaMateri', 'ASC');

            return $builder->get()->getResultArray();
        } catch (\Exception $e) {
            log_message('error', 'Error in getNilaiPraMunaqosah: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Ambil data summary nilai untuk setiap santri - SAMA PERSIS DENGAN RAPORT
     */
    private function getSummaryDataForSantri($IdTpq, $IdKelas, $IdTahunAjaran, $semester)
    {
        // Ambil data summary nilai per semester
        $summaryData = $this->DataNilai->getDataNilaiPerSemester($IdTpq, $IdKelas, $IdTahunAjaran, $semester);

        // Buat array dataKelas untuk struktur data
        // Konversi nama kelas menjadi MDA jika sesuai dengan mapping
        $dataKelas = [];
        foreach ($summaryData as $nilai) {
            $namaKelasOriginal = $nilai->NamaKelas;

            // Check MDA mapping dan convert nama kelas jika sesuai
            $mdaCheckResult = $this->helpFunction->checkMdaKelasMapping($IdTpq, $namaKelasOriginal);
            $namaKelasDisplay = $this->helpFunction->convertKelasToMda(
                $namaKelasOriginal,
                $mdaCheckResult['mappedMdaKelas']
            );

            // Simpan nama kelas yang sudah dikonversi
            if (!isset($dataKelas[$nilai->IdKelas])) {
                $dataKelas[$nilai->IdKelas] = $namaKelasDisplay;
            }

            // Update nama kelas di data summary untuk ditampilkan di tabel
            $nilai->NamaKelas = $namaKelasDisplay;
        }

        return [
            'nilai' => $summaryData,
            'dataKelas' => $dataKelas
        ];
    }

    public function showRanking($semester = null)
    {
        // Gunakan logika yang sama persis dengan raport
        $IdTpq = session()->get('IdTpq');
        $IdGuru = session()->get('IdGuru');
        $IdTahunAjaran = session()->get('IdTahunAjaran');

        // Cek query parameter ?semester=Ganjil|Genap jika ada
        $querySemester = $this->request->getGet('semester');
        if (in_array($querySemester, ['Ganjil', 'Genap'], true)) {
            $semester = $querySemester;
        }

        // Default ke semester saat ini sesuai rentang tanggal jika tidak dipilih manual
        if (!in_array($semester, ['Ganjil', 'Genap'], true)) {
            $semester = $this->helpFunction->getSemesterSaatIni();
        }

        // Cek apakah user adalah Operator
        $isOperator = in_groups('Operator');

        // Cek apakah user adalah Kepala Sekolah
        $jabatanData = $this->helpFunction->getStrukturLembagaJabatan($IdGuru, $IdTpq);
        $isKepalaSekolah = false;
        if (!empty($jabatanData)) {
            foreach ($jabatanData as $jabatan) {
                if (isset($jabatan['NamaJabatan']) && $jabatan['NamaJabatan'] === 'Kepala TPQ') {
                    $isKepalaSekolah = true;
                    break;
                }
            }
        }

        // Ambil list id kelas dari tbl_kelas_santri - SAMA PERSIS DENGAN RAPORT
        // Operator dan Kepala Sekolah memiliki akses ke semua kelas
        if ($isKepalaSekolah || $isOperator) {
            $listIdKelas = $this->helpFunction->getListIdKelasFromKelasSantri($IdTpq, $IdTahunAjaran);
        } else {
            $listIdKelas = session()->get('IdKelas');
            // Jika tidak ada kelas di session, ambil semua kelas dari TPQ
            if (empty($listIdKelas)) {
                $listIdKelas = $this->helpFunction->getListIdKelasFromKelasSantri($IdTpq, $IdTahunAjaran);
            }
        }

        // Pastikan listIdKelas adalah array (bisa jadi null atau bukan array) dan kecualikan kelas Alumni (IdKelas = 10)
        if (empty($listIdKelas) || !is_array($listIdKelas)) {
            $listIdKelas = [];
        } else {
            $listIdKelas = array_values(array_filter($listIdKelas, static fn($id) => (int)$id !== 10));
        }

        // Untuk Operator, set IdGuru menjadi null agar getListKelas menggunakan mode admin/kepala sekolah
        $guruIdForKelas = ($isOperator && empty($IdGuru)) ? null : $IdGuru;

        // Ambil object data kelas - kirim flag isOperator agar diperlakukan seperti kepala sekolah
        $dataKelas = $this->helpFunction->getListKelas($IdTpq, $IdTahunAjaran, $listIdKelas, $guruIdForKelas, $isOperator);

        // Konversi nama kelas menjadi MDA jika sesuai dengan mapping - SAMA PERSIS DENGAN RAPORT
        foreach ($dataKelas as $kelas) {
            $namaKelasOriginal = $kelas->NamaKelas;

            // Check MDA mapping dan convert nama kelas jika sesuai
            $mdaCheckResult = $this->helpFunction->checkMdaKelasMapping($IdTpq, $namaKelasOriginal);
            $kelas->NamaKelas = $this->helpFunction->convertKelasToMda(
                $namaKelasOriginal,
                $mdaCheckResult['mappedMdaKelas']
            );
        }

        // Ambil data summary nilai untuk setiap santri - SAMA PERSIS DENGAN RAPORT
        $summaryData = $this->getSummaryDataForSantri($IdTpq, $listIdKelas, $IdTahunAjaran, $semester);

        // Buat array kelas untuk tab (kecualikan Alumni)
        $dataKelasArray = [];
        foreach ($dataKelas as $kelas) {
            if ((int)$kelas->IdKelas === 10 || stripos((string)$kelas->NamaKelas, 'alumni') !== false) {
                continue;
            }
            $dataKelasArray[$kelas->IdKelas] = $kelas->NamaKelas;
        }

        // Gunakan data dari summaryData yang sama dengan raport (kecualikan Alumni)
        $rankingData = array_values(array_filter($summaryData['nilai'] ?? [], static function ($row) {
            return (int)($row->IdKelas ?? 0) !== 10 && stripos((string)($row->NamaKelas ?? ''), 'alumni') === false;
        }));

        // Sort ranking data berdasarkan IdKelas dan Ranking
        usort($rankingData, function ($a, $b) {
            // Urutkan berdasarkan IdKelas dulu
            if ($a->IdKelas != $b->IdKelas) {
                return $a->IdKelas <=> $b->IdKelas;
            }
            // Jika IdKelas sama, urutkan berdasarkan Ranking
            if ($a->Rangking === null && $b->Rangking === null) {
                return 0;
            }
            if ($a->Rangking === null) {
                return 1; // a di akhir
            }
            if ($b->Rangking === null) {
                return -1; // b di akhir
            }
            return $a->Rangking <=> $b->Rangking;
        });

        // Kelompokkan data ranking per kelas
        $rankingPerKelas = [];
        foreach ($rankingData as $data) {
            $idKelas = $data->IdKelas;
            if (!isset($rankingPerKelas[$idKelas])) {
                $rankingPerKelas[$idKelas] = [];
            }
            $rankingPerKelas[$idKelas][] = $data;
        }

        // Sort ranking per kelas berdasarkan ranking
        foreach ($rankingPerKelas as $idKelas => &$data) {
            usort($data, function ($a, $b) {
                if ($a->Rangking === null && $b->Rangking === null) {
                    return 0;
                }
                if ($a->Rangking === null) {
                    return 1; // a di akhir
                }
                if ($b->Rangking === null) {
                    return -1; // b di akhir
                }
                return $a->Rangking <=> $b->Rangking;
            });
        }

        $data = [
            'page_title' => 'Rangking Santri Per Kelas - Semester ' . $semester,
            'rankingData' => $rankingData,
            'rankingPerKelas' => $rankingPerKelas,
            'dataKelas' => $dataKelasArray,
            'semester' => $semester,
            'IdTahunAjaran' => $IdTahunAjaran,
        ];

        return view('backend/nilai/ranking', $data);
    }

    /**
     * Get ayat by IdMateri dari tbl_materi_alquran untuk penilaian semester
     * Mirip dengan getAyahByMateri di Munaqosah, tapi menggunakan tbl_materi_alquran
     */
    public function getAyahByMateri()
    {
        try {
            $idMateri = $this->request->getPost('IdMateri') ?? $this->request->getGet('IdMateri');

            if (empty($idMateri)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'MISSING_ID_MATERI',
                    'message' => 'IdMateri tidak boleh kosong',
                    'details' => 'Parameter IdMateri harus diisi'
                ]);
            }

            // Ambil data materi dari tbl_materi_alquran
            $materiAlquran = $this->materiAlquranModel
                ->where('IdMateri', $idMateri)
                ->first();

            if (empty($materiAlquran)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'DATA_NOT_FOUND',
                    'code' => 'MATERI_NOT_FOUND',
                    'message' => 'Data materi tidak ditemukan',
                    'details' => 'Materi dengan ID ' . $idMateri . ' tidak ditemukan di tabel tbl_materi_alquran'
                ]);
            }

            // Cek apakah IdSurah tersedia
            $idSurah = isset($materiAlquran['IdSurah']) ? (int)$materiAlquran['IdSurah'] : null;
            $ayatMulai = isset($materiAlquran['AyatMulai']) ? (int)$materiAlquran['AyatMulai'] : null;
            // AyatAkhir bisa null atau kosong, jadi cek dengan lebih hati-hati
            $ayatAkhir = null;
            if (isset($materiAlquran['AyatAkhir']) && $materiAlquran['AyatAkhir'] !== null && $materiAlquran['AyatAkhir'] !== '') {
                $ayatAkhir = (int)$materiAlquran['AyatAkhir'];
            }

            if (empty($idSurah) || empty($ayatMulai)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'MISSING_SURAH_AYAT',
                    'message' => 'IdSurah atau AyatMulai tidak tersedia',
                    'details' => 'Materi dengan ID ' . $idMateri . ' tidak memiliki IdSurah atau AyatMulai yang valid'
                ]);
            }

            // Validasi IdSurah (1-114)
            if ($idSurah < 1 || $idSurah > 114) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'INVALID_SURAH',
                    'message' => 'IdSurah tidak valid',
                    'details' => 'IdSurah harus antara 1-114, diberikan: ' . $idSurah
                ]);
            }

            // Validasi AyatMulai
            if ($ayatMulai < 1) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'INVALID_AYAT',
                    'message' => 'AyatMulai tidak valid',
                    'details' => 'AyatMulai harus lebih dari 0, diberikan: ' . $ayatMulai
                ]);
            }

            // Gunakan IslamicApiService untuk mengambil info surah terlebih dahulu
            $islamicApiService = new \App\Libraries\IslamicApiService();
            $edition = $this->request->getGet('edition') ?? 'quran-uthmani';

            // Ambil info surah untuk mendapatkan jumlah ayat total
            $surahInfo = $islamicApiService->getSurah($idSurah, $edition);
            $totalAyahsInSurah = 0;
            if ($surahInfo['success'] && isset($surahInfo['number_of_ayahs'])) {
                $totalAyahsInSurah = (int)$surahInfo['number_of_ayahs'];
            }

            // Tentukan range ayat berdasarkan AyatMulai dan AyatAkhir
            $ayahStart = $ayatMulai;

            // Jika AyatAkhir tidak ada atau kosong, tampilkan semua ayat surah
            if (empty($ayatAkhir) || $ayatAkhir <= $ayatMulai) {
                // Ambil semua ayat surah menggunakan getSurah
                $surahResult = $islamicApiService->getSurah($idSurah, $edition);

                if (!$surahResult['success']) {
                    return $this->response->setJSON([
                        'success' => false,
                        'status' => 'API_ERROR',
                        'code' => 'AYAH_FETCH_FAILED',
                        'message' => 'Gagal mengambil surah dari API',
                        'details' => $surahResult['error'] ?? 'Terjadi kesalahan saat mengambil surah'
                    ]);
                }

                // Update totalAyahsInSurah dari hasil getSurah jika belum ada
                if ($totalAyahsInSurah === 0 && isset($surahResult['number_of_ayahs'])) {
                    $totalAyahsInSurah = (int)$surahResult['number_of_ayahs'];
                }
                $ayahEnd = $totalAyahsInSurah > 0 ? $totalAyahsInSurah : count($surahResult['ayahs'] ?? []);

                // Transform data surah ke format yang sama dengan getAyahRange
                // Data sudah diproses di IslamicApiService untuk menghapus bismillah
                $ayahs = [];
                if (isset($surahResult['ayahs']) && is_array($surahResult['ayahs'])) {
                    foreach ($surahResult['ayahs'] as $ayahItem) {
                        // Handle berbagai format data dari API
                        $ayahs[] = [
                            'surah_number' => $idSurah,
                            'ayah_number' => $ayahItem['numberInSurah'] ?? $ayahItem['number'] ?? 0,
                            'text' => $ayahItem['text'] ?? '', // Text sudah dibersihkan dari bismillah di service
                            'number' => $ayahItem['number'] ?? 0,
                            'number_in_surah' => $ayahItem['numberInSurah'] ?? $ayahItem['number'] ?? 0,
                            'juz' => $ayahItem['juz'] ?? 0,
                            'manzil' => $ayahItem['manzil'] ?? 0,
                            'page' => $ayahItem['page'] ?? 0,
                            'ruku' => $ayahItem['ruku'] ?? 0,
                            'hizb_quarter' => $ayahItem['hizbQuarter'] ?? $ayahItem['hizb_quarter'] ?? 0,
                        ];
                    }
                }

                $result = [
                    'success' => true,
                    'surah_number' => $idSurah,
                    'ayah_start' => $ayahStart,
                    'ayah_end' => $ayahEnd,
                    'surah_name' => $surahResult['surah_name_arabic'] ?? '',
                    'surah_name_english' => $surahResult['surah_name_english'] ?? '',
                    'total_ayahs' => count($ayahs),
                    'ayahs' => $ayahs,
                    'raw_data' => ['note' => 'Data diambil menggunakan getSurah (seluruh surah karena AyatAkhir tidak ada)']
                ];
            } else {
                // Jika AyatAkhir ada, tampilkan sesuai range yang di-set
                $ayahEnd = $ayatAkhir;

                // Pastikan tidak melebihi jumlah ayat dalam surah
                if ($totalAyahsInSurah > 0 && $ayahEnd > $totalAyahsInSurah) {
                    $ayahEnd = $totalAyahsInSurah;
                }

                // Ambil range ayat menggunakan getAyahRange
                $result = $islamicApiService->getAyahRange($idSurah, $ayahStart, $ayahEnd, $edition);
            }

            if (!$result['success']) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'API_ERROR',
                    'code' => 'AYAH_FETCH_FAILED',
                    'message' => 'Gagal mengambil ayat dari API',
                    'details' => $result['error'] ?? 'Terjadi kesalahan saat mengambil ayat'
                ]);
            }

            // Tambahkan informasi materi ke response
            $result['materi_info'] = [
                'IdMateri' => $idMateri,
                'NamaMateri' => $materiAlquran['NamaSurah'] ?? '',
                'IdSurah' => $idSurah,
                'AyatMulai' => $ayatMulai,
                'AyatAkhir' => $ayatAkhir,
                'AyahStart' => $ayahStart,
                'AyahEnd' => $ayahEnd,
                'IsBacaQuran' => false, // Untuk penilaian semester, bukan Baca Quran
                'TotalAyahsInSurah' => $totalAyahsInSurah
            ];

            return $this->response->setJSON([
                'success' => true,
                'status' => 'SUCCESS',
                'code' => 'AYAH_FETCHED',
                'message' => 'Ayat berhasil diambil',
                'data' => $result
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in getAyahByMateri (Nilai): ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'status' => 'SYSTEM_ERROR',
                'code' => 'INTERNAL_ERROR',
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ]);
        }
    }

    /**
     * AJAX — Salin nilai Ujian MDTA terbaik ke tabel nilai santri (`tbl_nilai`).
     */
    /**
     * Hitung nilai terpadu santri (Komponen Harian/Pekanan + UTS + UAS) dengan pembobotan aktif
     */
    private function calculateNilaiTerpaduSantri(string $idSantri, string $idMateri, string $idTahunAjaran, array $semVariants, string $idTpq, ?string $idKelas = null): ?float
    {
        $bobotModel = new \App\Models\Frontend\UjianMdta\UjianMdtaBobotRaportModel();
        $bobotSetting = $bobotModel->getBobotAktif($idTpq, $idKelas);
        
        $bobotHarian = (int)($bobotSetting['BobotHarian'] ?? 40);
        $bobotUTS    = (int)($bobotSetting['BobotUTS'] ?? 30);
        $bobotUAS    = (int)($bobotSetting['BobotUAS'] ?? 30);

        // Ambil komponen nilai dari tbl_ujian_mdta_nilai_komponen (strictly filtered)
        $komponenBuilder = $this->db->table('tbl_ujian_mdta_nilai_komponen')
            ->where('IdSantri', $idSantri)
            ->where('IdMateri', $idMateri)
            ->where('IdTahunAjaran', $idTahunAjaran)
            ->whereIn('Semester', $semVariants);

        if (!empty($idKelas) && (string)$idKelas !== '0') {
            $komponenBuilder->where('IdKelas', $idKelas);
        }
        if (!empty($idTpq) && (string)$idTpq !== '0') {
            $komponenBuilder->where('IdTpq', $idTpq);
        }
        $komponenRows = $komponenBuilder->get()->getResultArray();

        $harianScores = [];
        $utsScores    = [];
        $uasScores    = [];

        foreach ($komponenRows as $kr) {
            $kat = strtolower($kr['Kategori'] ?? 'harian');
            $val = (float)$kr['Nilai'];
            if (in_array($kat, ['harian', 'pekanan', 'tugas'])) {
                $harianScores[] = $val;
            } elseif ($kat === 'uts') {
                $utsScores[] = $val;
            } elseif ($kat === 'uas') {
                $uasScores[] = $val;
            }
        }

        // Ambil juga dari nilai sesi CBT online (strictly filtered by Tahun Ajaran, Kelas, TPQ, Non-Archived)
        $cbtBuilder = $this->db->table('tbl_ujian_mdta_sesi sesi')
            ->select('sesi.NilaiAkhir, j.KategoriUjian')
            ->join('tbl_ujian_mdta_jadwal j', 'j.id = sesi.IdJadwal')
            ->join('tbl_ujian_mdta_paket p', 'p.id = j.IdPaket')
            ->where('sesi.IdSantri', $idSantri)
            ->where('p.IdMateri', $idMateri)
            ->where('j.IdTahunAjaran', $idTahunAjaran)
            ->whereIn('j.Semester', $semVariants)
            ->where('j.IsArchived', 0)
            ->whereIn('sesi.StatusSesi', ['selesai', 'timeout']);

        if (!empty($idKelas) && (string)$idKelas !== '0') {
            $cbtBuilder->where('j.IdKelas', $idKelas);
        }
        if (!empty($idTpq) && (string)$idTpq !== '0') {
            $cbtBuilder->where('j.IdTpq', $idTpq);
        }

        $cbtSesi = $cbtBuilder->orderBy('sesi.NilaiAkhir', 'DESC')->get()->getResultArray();

        foreach ($cbtSesi as $cs) {
            $katJadwal = strtolower($cs['KategoriUjian'] ?? 'uas');
            $val = (float)$cs['NilaiAkhir'];
            if (in_array($katJadwal, ['harian', 'pekanan', 'tugas'])) {
                $harianScores[] = $val;
            } elseif ($katJadwal === 'uts') {
                $utsScores[] = $val;
            } else {
                $uasScores[] = $val;
            }
        }

        if (empty($harianScores) && empty($utsScores) && empty($uasScores)) {
            return null;
        }

        $avgHarian = !empty($harianScores) ? array_sum($harianScores) / count($harianScores) : null;
        $avgUTS    = !empty($utsScores)    ? array_sum($utsScores) / count($utsScores)       : null;
        $avgUAS    = !empty($uasScores)    ? array_sum($uasScores) / count($uasScores)       : null;

        // Jika hanya ada nilai tunggal UAS
        if ($avgHarian === null && $avgUTS === null && $avgUAS !== null) {
            return round($avgUAS, 2);
        }

        // Pembobotan proporsional
        $totalBobotAktif = 0;
        $totalNilaiBobot = 0;

        if ($avgHarian !== null) {
            $totalNilaiBobot += ($avgHarian * $bobotHarian);
            $totalBobotAktif += $bobotHarian;
        }
        if ($avgUTS !== null) {
            $totalNilaiBobot += ($avgUTS * $bobotUTS);
            $totalBobotAktif += $bobotUTS;
        }
        if ($avgUAS !== null) {
            $totalNilaiBobot += ($avgUAS * $bobotUAS);
            $totalBobotAktif += $bobotUAS;
        }

        if ($totalBobotAktif > 0) {
            return round($totalNilaiBobot / $totalBobotAktif, 2);
        }

        return null;
    }

    public function copyNilaiUjianMdta()
    {
        $idSantri      = $this->request->getPost('IdSantri');
        $idMateri      = $this->request->getPost('IdMateri');
        $idTahunAjaran = $this->request->getPost('IdTahunAjaran') ?? session()->get('IdTahunAjaran');
        $semester      = $this->request->getPost('Semester') ?? '1';
        $idTpq         = session()->get('IdTpq') ?? '0';
        $idKelas       = session()->get('IdKelas');

        if (empty($idSantri) || empty($idMateri)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Parameter tidak lengkap.']);
        }

        // Cari data kelas santri jika belum spesifik
        if (empty($idKelas) || (string)$idKelas === '0') {
            $ksRow = $this->db->table('tbl_kelas_santri')
                ->select('IdKelas, IdTpq')
                ->where('IdSantri', $idSantri)
                ->where('IdTahunAjaran', $idTahunAjaran)
                ->where('Status', 1)
                ->get()->getRowArray();
            if ($ksRow) {
                $idKelas = $ksRow['IdKelas'];
                if (empty($idTpq) || (string)$idTpq === '0') {
                    $idTpq = $ksRow['IdTpq'];
                }
            }
        }

        // Validasi ketat: Tolak keras jika kelas santri bukan jenjang kelas MDTA/MDA
        if (!empty($idKelas)) {
            $kelasRow = $this->db->table('tbl_kelas')->select('NamaKelas')->where('IdKelas', $idKelas)->get()->getRowArray();
            $namaKelas = $kelasRow['NamaKelas'] ?? '';
            $mdaCheck = $this->helpFunction->checkMdaKelasMapping($idTpq, $namaKelas);
            if (empty($mdaCheck['useMdaData'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Penarikan nilai Ujian MDTA ditolak: Kelas ' . ($namaKelas ? $namaKelas : '') . ' adalah kelas TPQ reguler, bukan jenjang kelas MDTA/MDA.'
                ]);
            }
        }

        $semText     = (strtolower((string)$semester) === 'genap' || (string)$semester === '2') ? 'Genap' : 'Ganjil';
        $semNum      = ($semText === 'Genap') ? '2' : '1';
        $semVariants = [$semText, $semNum];

        $nilaiUjian = $this->calculateNilaiTerpaduSantri((string)$idSantri, (string)$idMateri, (string)$idTahunAjaran, $semVariants, (string)$idTpq, (string)$idKelas);

        if ($nilaiUjian === null) {
            return $this->response->setJSON(['success' => false, 'message' => 'Nilai Ujian MDTA tidak ditemukan untuk santri dan materi ini.']);
        }

        return $this->response->setJSON([
            'success' => true,
            'nilai'   => $nilaiUjian,
            'message' => "Berhasil mengambil nilai Ujian MDTA Terpadu: {$nilaiUjian}",
        ]);
    }

    /**
     * Helper — Cari record nilai eksisting di tbl_nilai secara ultra-presisi
     * berdasarkan IdSantri, IdMateri, IdTahunAjaran, Semester, IdTpq, dan IdKelas.
     */
    private function findExistingNilaiRow(string $santriId, string $materiId, string $idTahunAjaran, array $semVariants, ?string $idTpq = null, ?string $idKelas = null)
    {
        $builder = $this->db->table('tbl_nilai')
            ->where('IdSantri', $santriId)
            ->where('IdMateri', $materiId)
            ->where('IdTahunAjaran', $idTahunAjaran)
            ->whereIn('Semester', $semVariants);

        if (!empty($idTpq) && (string)$idTpq !== '0') {
            $builder->where('IdTpq', $idTpq);
        }

        if (!empty($idKelas) && (string)$idKelas !== '0') {
            $builder->where('IdKelas', $idKelas);
        }

        return $builder->orderBy('Id', 'DESC')->get()->getRowArray();
    }

    /**
     * AJAX — Salin masal nilai Ujian MDTA terpadu seluruh santri dalam 1 kelas / santri individual ke tabel nilai (`tbl_nilai`).
     */
    public function copyNilaiUjianMdtaBulkKelas()
    {
        $idSantriParam = $this->request->getPost('IdSantri');
        $idKelas       = $this->request->getPost('IdKelas');
        $idTpq         = $this->request->getPost('IdTpq') ?? session()->get('IdTpq') ?? '0';
        $idTahunAjaran = $this->request->getPost('IdTahunAjaran') ?? session()->get('IdTahunAjaran');
        $semester      = $this->request->getPost('Semester') ?? '1';
        $semText       = (strtolower((string)$semester) === 'genap' || (string)$semester === '2') ? 'Genap' : 'Ganjil';
        $semNum        = ($semText === 'Genap') ? '2' : '1';
        $semVariants   = [$semText, $semNum];
        $idGuru        = session()->get('IdGuru') ?? '0';

        if (empty($idKelas) && empty($idSantriParam)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Parameter tidak lengkap.']);
        }

        // Jika santri individual dikirim tetapi IdKelas belum ada, cari dari tbl_kelas_santri
        if (empty($idKelas) && !empty($idSantriParam)) {
            $ksRow = $this->db->table('tbl_kelas_santri')
                ->select('IdKelas, IdTpq')
                ->where('IdSantri', $idSantriParam)
                ->where('IdTahunAjaran', $idTahunAjaran)
                ->where('Status', 1)
                ->get()->getRowArray();
            if ($ksRow) {
                $idKelas = $ksRow['IdKelas'];
                if (empty($idTpq) || (string)$idTpq === '0') {
                    $idTpq = $ksRow['IdTpq'];
                }
            }
        }

        // Validasi ketat: Tolak keras jika kelas sasaran bukan jenjang kelas MDTA/MDA
        if (!empty($idKelas)) {
            $kelasRow = $this->db->table('tbl_kelas')->select('NamaKelas')->where('IdKelas', $idKelas)->get()->getRowArray();
            $namaKelas = $kelasRow['NamaKelas'] ?? '';
            $mdaCheck = $this->helpFunction->checkMdaKelasMapping($idTpq, $namaKelas);
            if (empty($mdaCheck['useMdaData'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Penarikan nilai Ujian MDTA ditolak: Kelas ' . ($namaKelas ? $namaKelas : '') . ' adalah kelas TPQ reguler, bukan jenjang kelas MDTA/MDA.'
                ]);
            }
        }

        if (!empty($idSantriParam)) {
            $santriIds = [(string)$idSantriParam];
        } else {
            $santriBuilder = $this->db->table('tbl_kelas_santri')
                ->select('IdSantri, IdTpq, IdKelas')
                ->where('IdKelas', $idKelas)
                ->where('IdTahunAjaran', $idTahunAjaran)
                ->where('Status', 1);

            if (!empty($idTpq) && (string)$idTpq !== '0') {
                $santriBuilder->where('IdTpq', $idTpq);
            }

            $santriRows = $santriBuilder->get()->getResultArray();

            if (empty($santriRows)) {
                return $this->response->setJSON(['success' => false, 'message' => 'Tidak ada santri aktif di kelas ini.']);
            }

            $santriIds = array_column($santriRows, 'IdSantri');
        }

        // Ambil seluruh materi yang memiliki nilai (komponen atau sesi CBT) untuk santri ini
        $komponenBuilder = $this->db->table('tbl_ujian_mdta_nilai_komponen')
            ->select('IdMateri')
            ->distinct()
            ->whereIn('IdSantri', $santriIds)
            ->where('IdTahunAjaran', $idTahunAjaran)
            ->whereIn('Semester', $semVariants);

        if (!empty($idKelas) && (string)$idKelas !== '0') {
            $komponenBuilder->where('IdKelas', $idKelas);
        }
        if (!empty($idTpq) && (string)$idTpq !== '0') {
            $komponenBuilder->where('IdTpq', $idTpq);
        }
        $materiDariKomponen = $komponenBuilder->get()->getResultArray();

        $sesiBuilder = $this->db->table('tbl_ujian_mdta_sesi sesi')
            ->select('p.IdMateri')
            ->distinct()
            ->join('tbl_ujian_mdta_jadwal j', 'j.id = sesi.IdJadwal')
            ->join('tbl_ujian_mdta_paket p', 'p.id = j.IdPaket')
            ->whereIn('sesi.IdSantri', $santriIds)
            ->where('j.IdTahunAjaran', $idTahunAjaran)
            ->whereIn('j.Semester', $semVariants)
            ->where('j.IsArchived', 0)
            ->whereIn('sesi.StatusSesi', ['selesai', 'timeout']);

        if (!empty($idKelas) && (string)$idKelas !== '0') {
            $sesiBuilder->where('j.IdKelas', $idKelas);
        }
        if (!empty($idTpq) && (string)$idTpq !== '0') {
            $sesiBuilder->where('j.IdTpq', $idTpq);
        }
        $materiDariSesi = $sesiBuilder->get()->getResultArray();

        $allMateriIds = array_unique(array_filter(array_merge(
            array_column($materiDariKomponen, 'IdMateri'),
            array_column($materiDariSesi, 'IdMateri')
        )));

        if (empty($allMateriIds)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Belum ada data nilai Ujian MDTA (Harian, UTS, maupun UAS) yang selesai untuk santri/kelas ini pada semester yang dipilih.']);
        }

        $importedCount = 0;
        foreach ($santriIds as $santriId) {
            foreach ($allMateriIds as $materiId) {
                $calcNilai = $this->calculateNilaiTerpaduSantri((string)$santriId, (string)$materiId, (string)$idTahunAjaran, $semVariants, (string)$idTpq, (string)$idKelas);
                
                if ($calcNilai !== null) {
                    $existing = $this->findExistingNilaiRow((string)$santriId, (string)$materiId, (string)$idTahunAjaran, $semVariants, (string)$idTpq, (string)$idKelas);

                    if ($existing) {
                        $this->db->table('tbl_nilai')
                            ->where('Id', $existing['Id'])
                            ->update([
                                'Nilai'      => $calcNilai,
                                'IdGuru'     => $idGuru,
                                'updated_at' => date('Y-m-d H:i:s'),
                            ]);
                    } else {
                        $targetKelas = !empty($idKelas) ? $idKelas : ($existing['IdKelas'] ?? session()->get('IdKelas') ?? '');
                        $this->db->table('tbl_nilai')->insert([
                            'IdTpq'         => $idTpq,
                            'IdSantri'      => (string)$santriId,
                            'IdKelas'       => $targetKelas,
                            'IdMateri'      => (string)$materiId,
                            'IdGuru'        => $idGuru,
                            'IdTahunAjaran' => $idTahunAjaran,
                            'Semester'      => $semText,
                            'Nilai'         => $calcNilai,
                            'created_at'    => date('Y-m-d H:i:s'),
                            'updated_at'    => date('Y-m-d H:i:s'),
                        ]);
                    }
                    $importedCount++;
                }
            }
        }

        // Clear cache
        $this->DataNilai->clearNilaiCache();

        return $this->response->setJSON([
            'success'       => true,
            'totalImported' => $importedCount,
            'message'       => 'Berhasil menarik & menghitung ' . $importedCount . ' nilai Ujian MDTA Terpadu ke Raport!',
        ]);
    }

    /**
     * AJAX — Ambil rincian ketersediaan nilai Ujian MDTA (CBT) per materi untuk seorang santri / kelas.
     * Mengembalikan status per materi, nilai CBT, status sudah ditarik/belum, dan rekomendasi warna tombol.
     */
    public function getMdtaStatusInfo()
    {
        $idSantri      = $this->request->getGet('IdSantri') ?? $this->request->getPost('IdSantri');
        $idKelas       = $this->request->getGet('IdKelas') ?? $this->request->getPost('IdKelas');
        $idTpq         = $this->request->getGet('IdTpq') ?? $this->request->getPost('IdTpq') ?? session()->get('IdTpq');
        $idTahunAjaran = $this->request->getGet('IdTahunAjaran') ?? session()->get('IdTahunAjaran');
        $semester      = $this->request->getGet('Semester') ?? $this->request->getPost('Semester') ?? '1';
        $semText       = (strtolower((string)$semester) === 'genap' || (string)$semester === '2') ? 'Genap' : 'Ganjil';
        $semNum        = ($semText === 'Genap') ? '2' : '1';
        $semVariants   = [$semText, $semNum];

        if (empty($idSantri) && empty($idKelas)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Parameter tidak lengkap.']);
        }

        // Cari data kelas santri jika idSantri ada tapi idKelas belum dikirim
        if (empty($idKelas) && !empty($idSantri)) {
            $ksRow = $this->db->table('tbl_kelas_santri')
                ->select('IdKelas, IdTpq')
                ->where('IdSantri', $idSantri)
                ->where('IdTahunAjaran', $idTahunAjaran)
                ->where('Status', 1)
                ->get()->getRowArray();
            if ($ksRow) {
                $idKelas = $ksRow['IdKelas'];
                if (empty($idTpq) || (string)$idTpq === '0') {
                    $idTpq = $ksRow['IdTpq'];
                }
            }
        }

        // Validasi ketat: Tolak jika kelas bukan kelas MDTA/MDA
        if (!empty($idKelas)) {
            $kelasRow = $this->db->table('tbl_kelas')->select('NamaKelas')->where('IdKelas', $idKelas)->get()->getRowArray();
            $namaKelas = $kelasRow['NamaKelas'] ?? '';
            $mdaCheck = $this->helpFunction->checkMdaKelasMapping($idTpq, $namaKelas);
            if (empty($mdaCheck['useMdaData'])) {
                return $this->response->setJSON([
                    'success'           => false,
                    'isMdaClass'        => false,
                    'message'           => 'Kelas ' . ($namaKelas ? $namaKelas : '') . ' adalah kelas TPQ reguler, bukan jenjang kelas MDTA/MDA.',
                    'details'           => [],
                    'santriSummary'     => [],
                    'totalMateri'       => 0,
                    'availableCbtCount' => 0,
                    'totalSantri'       => 0,
                    'totalSantriAdaCbt' => 0,
                    'btnClass'          => 'btn-secondary',
                    'buttonColor'       => 'secondary'
                ]);
            }
        }

        // 1. Ambil seluruh materi pelajaran grup MDTA untuk kelas ini (tanpa duplikat)
        $materiList = [];
        if (!empty($idKelas)) {
            $materiRows = $this->db->table('tbl_kelas_materi_pelajaran kmp')
                ->select('m.IdMateri, m.NamaMateri, m.Kategori')
                ->join('tbl_materi_pelajaran m', 'm.IdMateri = kmp.IdMateri')
                ->where('kmp.IdKelas', $idKelas)
                ->groupStart()
                    ->like('m.Kategori', 'MDTA')
                    ->orLike('m.Kategori', 'MDA')
                    ->orWhereIn('m.IdKategori', ['KM009', 'KM010'])
                ->groupEnd()
                ->groupBy('m.IdMateri')
                ->orderBy('m.NamaMateri', 'ASC')
                ->get()->getResultArray();
            $materiList = $materiRows;
        }

        if (empty($materiList)) {
            // Jika kelas ini tidak memiliki mata pelajaran MDTA/MDA yang di-mapping,
            // maka tolak dan informasikan bahwa kelas ini bukan kelas MDTA.
            return $this->response->setJSON([
                'success'           => false,
                'message'           => 'Kelas ini tidak memiliki mata pelajaran kurikulum MDTA/MDA.',
                'details'           => [],
                'santriSummary'     => [],
                'totalMateri'       => 0,
                'availableCbtCount' => 0,
                'totalSantri'       => 0,
                'totalSantriAdaCbt' => 0,
                'btnClass'          => 'btn-secondary',
                'buttonColor'       => 'secondary'
            ]);
        }

        $totalMateriCount = count($materiList);

        // Jika request khusus santri individual ($idSantri)
        if (!empty($idSantri)) {
            // 2. Ambil nilai terpadu per materi untuk santri ini
            $cbtMap = [];
            foreach ($materiList as $m) {
                $matId = $m['IdMateri'];
                $val = $this->calculateNilaiTerpaduSantri((string)$idSantri, (string)$matId, (string)$idTahunAjaran, $semVariants, (string)$idTpq, (string)$idKelas);
                if ($val !== null) {
                    $cbtMap[$matId] = $val;
                }
            }

            // 3. Ambil nilai yang sudah ada di tbl_nilai untuk santri ini (ultra-presisi)
            $existingNilaiBuilder = $this->db->table('tbl_nilai')
                ->select('IdMateri, Nilai')
                ->where('IdSantri', $idSantri)
                ->where('IdTahunAjaran', $idTahunAjaran)
                ->whereIn('Semester', $semVariants);

            if (!empty($idTpq) && (string)$idTpq !== '0') {
                $existingNilaiBuilder->where('IdTpq', $idTpq);
            }
            if (!empty($idKelas) && (string)$idKelas !== '0') {
                $existingNilaiBuilder->where('IdKelas', $idKelas);
            }

            $existingNilaiRows = $existingNilaiBuilder->get()->getResultArray();

            $existingMap = [];
            foreach ($existingNilaiRows as $er) {
                if ($er['Nilai'] !== null && $er['Nilai'] !== '' && (float)$er['Nilai'] > 0) {
                    $existingMap[$er['IdMateri']] = (float)$er['Nilai'];
                }
            }

            // 4. Rincian status per materi
            $details = [];
            $availableCbtCount = 0;
            $alreadyPulledCount = 0;

            foreach ($materiList as $m) {
                $matId = $m['IdMateri'];
                $matNama = $m['NamaMateri'];
                $hasCbt = isset($cbtMap[$matId]);
                $cbtVal = $hasCbt ? $cbtMap[$matId] : null;
                $hasExisting = isset($existingMap[$matId]);
                $existingVal = $hasExisting ? $existingMap[$matId] : null;

                $isPulled = false;
                if ($hasCbt) {
                    $availableCbtCount++;
                    if ($hasExisting && abs($existingVal - $cbtVal) < 0.01) {
                        $isPulled = true;
                        $alreadyPulledCount++;
                    }
                }

                $details[] = [
                    'IdMateri'    => $matId,
                    'NamaMateri'  => $matNama,
                    'hasCbt'      => $hasCbt,
                    'nilaiCbt'    => $cbtVal,
                    'hasExisting' => $hasExisting,
                    'nilaiRapor'  => $existingVal,
                    'isPulled'    => $isPulled,
                ];
            }

            // Tentukan indikator warna tombol:
            // Hijau: Semua materi MDTA ada nilai CBT
            // Kuning: Baru sebagian materi MDTA yang ada nilai CBT
            // Merah: Belum ada nilai CBT sama sekali
            // Abu-abu (Gray/Secondary): Semua nilai CBT yang ada SUDAH ditarik / diinput
            $buttonColor = 'danger';
            $btnClass    = 'btn-danger';

            if ($availableCbtCount === 0) {
                $buttonColor = 'danger';
                $btnClass    = 'btn-danger';
            } else if ($alreadyPulledCount === $availableCbtCount && $availableCbtCount > 0) {
                $buttonColor = 'secondary';
                $btnClass    = 'btn-secondary';
            } else if ($availableCbtCount >= $totalMateriCount && $totalMateriCount > 0) {
                $buttonColor = 'success';
                $btnClass    = 'btn-success';
            } else {
                $buttonColor = 'warning';
                $btnClass    = 'btn-warning';
            }

            return $this->response->setJSON([
                'success'            => true,
                'totalMateri'        => $totalMateriCount,
                'availableCbtCount'  => $availableCbtCount,
                'alreadyPulledCount' => $alreadyPulledCount,
                'buttonColor'        => $buttonColor,
                'btnClass'           => $btnClass,
                'details'            => $details,
            ]);
        }

        // Jika request kelas masal ($idKelas tanpa $idSantri)
        if (!empty($idKelas)) {
            // Ambil daftar santri aktif di kelas ini (presisi IdKelas, IdTpq, IdTahunAjaran)
            $santriBuilder = $this->db->table('tbl_kelas_santri ks')
                ->select('ks.IdSantri, s.NamaSantri')
                ->join('tbl_santri_baru s', 's.IdSantri = ks.IdSantri')
                ->where('ks.IdKelas', $idKelas)
                ->where('ks.IdTahunAjaran', $idTahunAjaran)
                ->where('ks.Status', 1);

            if (!empty($idTpq) && (string)$idTpq !== '0') {
                $santriBuilder->where('ks.IdTpq', $idTpq);
            }

            $santriRows = $santriBuilder->orderBy('s.NamaSantri', 'ASC')->get()->getResultArray();
            $santriIds  = array_column($santriRows, 'IdSantri');

            // Ambil seluruh materi yang memiliki nilai (komponen atau sesi CBT) untuk santri di kelas ini
            $cbtMapPerSantri = [];
            if (!empty($santriIds)) {
                $komponenBuilder = $this->db->table('tbl_ujian_mdta_nilai_komponen')
                    ->select('IdSantri, IdMateri')
                    ->distinct()
                    ->whereIn('IdSantri', $santriIds)
                    ->where('IdTahunAjaran', $idTahunAjaran)
                    ->whereIn('Semester', $semVariants);

                if (!empty($idKelas) && (string)$idKelas !== '0') {
                    $komponenBuilder->where('IdKelas', $idKelas);
                }
                if (!empty($idTpq) && (string)$idTpq !== '0') {
                    $komponenBuilder->where('IdTpq', $idTpq);
                }
                $materiDariKomponen = $komponenBuilder->get()->getResultArray();

                $sesiBuilder = $this->db->table('tbl_ujian_mdta_sesi sesi')
                    ->select('sesi.IdSantri, p.IdMateri')
                    ->distinct()
                    ->join('tbl_ujian_mdta_jadwal j', 'j.id = sesi.IdJadwal')
                    ->join('tbl_ujian_mdta_paket p', 'p.id = j.IdPaket')
                    ->whereIn('sesi.IdSantri', $santriIds)
                    ->where('j.IdTahunAjaran', $idTahunAjaran)
                    ->whereIn('j.Semester', $semVariants)
                    ->where('j.IsArchived', 0)
                    ->whereIn('sesi.StatusSesi', ['selesai', 'timeout']);

                if (!empty($idKelas) && (string)$idKelas !== '0') {
                    $sesiBuilder->where('j.IdKelas', $idKelas);
                }
                if (!empty($idTpq) && (string)$idTpq !== '0') {
                    $sesiBuilder->where('j.IdTpq', $idTpq);
                }
                $materiDariSesi = $sesiBuilder->get()->getResultArray();

                $evalPairMap = [];
                foreach (array_merge($materiDariKomponen, $materiDariSesi) as $item) {
                    $evalPairMap[$item['IdSantri']][$item['IdMateri']] = true;
                }

                foreach ($santriIds as $sId) {
                    if (isset($evalPairMap[$sId])) {
                        foreach (array_keys($evalPairMap[$sId]) as $mId) {
                            $cbtVal = $this->calculateNilaiTerpaduSantri((string)$sId, (string)$mId, (string)$idTahunAjaran, $semVariants, (string)$idTpq, (string)$idKelas);
                            if ($cbtVal !== null) {
                                if (!isset($cbtMapPerSantri[$sId])) {
                                    $cbtMapPerSantri[$sId] = [];
                                }
                                $cbtMapPerSantri[$sId][$mId] = $cbtVal;
                            }
                        }
                    }
                }
            }

            // Ambil semua nilai eksisting di tbl_nilai untuk santri di kelas ini pada tahun ajaran & semester aktif (ultra-presisi)
            $existingMapPerSantri = [];
            if (!empty($santriIds)) {
                $existingNilaiBuilder = $this->db->table('tbl_nilai')
                    ->select('IdSantri, IdMateri, Nilai')
                    ->whereIn('IdSantri', $santriIds)
                    ->where('IdTahunAjaran', $idTahunAjaran)
                    ->whereIn('Semester', $semVariants);

                if (!empty($idTpq) && (string)$idTpq !== '0') {
                    $existingNilaiBuilder->where('IdTpq', $idTpq);
                }
                if (!empty($idKelas) && (string)$idKelas !== '0') {
                    $existingNilaiBuilder->where('IdKelas', $idKelas);
                }

                $existingNilaiRows = $existingNilaiBuilder->get()->getResultArray();

                foreach ($existingNilaiRows as $er) {
                    if ($er['Nilai'] !== null && $er['Nilai'] !== '' && (float)$er['Nilai'] > 0) {
                        $sId = (string)$er['IdSantri'];
                        $mId = (string)$er['IdMateri'];
                        if (!isset($existingMapPerSantri[$sId])) {
                            $existingMapPerSantri[$sId] = [];
                        }
                        $existingMapPerSantri[$sId][$mId] = (float)$er['Nilai'];
                    }
                }
            }

            // Susun rincian per santri
            $santriSummary = [];
            $totalSantriAdaCbt = 0;

            foreach ($santriRows as $s) {
                $sId   = (string)$s['IdSantri'];
                $sNama = $s['NamaSantri'];

                $cbtData      = $cbtMapPerSantri[$sId] ?? [];
                $cbtCount     = count($cbtData);
                $existingData = $existingMapPerSantri[$sId] ?? [];

                if ($cbtCount > 0) {
                    $totalSantriAdaCbt++;
                }

                // Hitung berapa materi UMBK yang sudah ditarik/sama
                $pulledCount = 0;
                foreach ($cbtData as $mId => $valCbt) {
                    if (isset($existingData[$mId]) && abs($existingData[$mId] - $valCbt) < 0.01) {
                        $pulledCount++;
                    }
                }

                $statusText = '';
                $statusBadgeClass = '';
                if ($cbtCount == 0) {
                    $statusText = 'Belum Ujian';
                    $statusBadgeClass = 'bg-danger';
                } else if ($pulledCount == $cbtCount) {
                    $statusText = 'Sudah Ditarik';
                    $statusBadgeClass = 'bg-secondary';
                } else {
                    $statusText = 'Siap Ditarik (' . ($cbtCount - $pulledCount) . ' Materi)';
                    $statusBadgeClass = 'bg-primary';
                }

                $santriSummary[] = [
                    'IdSantri'          => $sId,
                    'NamaSantri'        => $sNama,
                    'availableCbtCount' => $cbtCount,
                    'alreadyPulledCount'=> $pulledCount,
                    'statusText'        => $statusText,
                    'statusBadgeClass'  => $statusBadgeClass,
                ];
            }

            return $this->response->setJSON([
                'success'           => true,
                'totalSantri'       => count($santriRows),
                'totalSantriAdaCbt' => $totalSantriAdaCbt,
                'totalMateri'       => $totalMateriCount,
                'santriSummary'     => $santriSummary,
            ]);
        }

        return $this->response->setJSON([
            'success'     => true,
            'totalMateri' => $totalMateriCount
        ]);
    }
}
