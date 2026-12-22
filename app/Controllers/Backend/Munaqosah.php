<?php

namespace App\Controllers\Backend;

use App\Controllers\BaseController;
use App\Models\MunaqosahNilaiModel;
use App\Models\MunaqosahAntrianModel;
use App\Models\MunaqosahBobotNilaiModel;
use App\Models\MunaqosahMateriModel;
use App\Models\MunaqosahPesertaModel;

use App\Models\TpqModel;
use App\Models\GuruModel;
use App\Models\MateriPelajaranModel;
use App\Models\HelpFunctionModel;
use App\Models\MunaqosahGrupMateriUjiModel;
use App\Models\MunaqosahAlquranModel;
use App\Models\MunaqosahRegistrasiUjiModel;
use App\Models\SantriBaruModel;
use App\Models\MunaqosahJuriModel;
use App\Models\UserModel;
use App\Models\MunaqosahKategoriKesalahanModel;
use App\Models\MunaqosahKonfigurasiModel;
use App\Models\MunaqosahJadwalUjianModel;
use App\Models\KategoriMateriModel;
use App\Models\MdaModel;
use App\Models\FkpqModel;
use App\Models\SignatureModel;
use App\Models\MunaqosahIklanModel;
use Myth\Auth\Password;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
class Munaqosah extends BaseController
{
    protected $nilaiMunaqosahModel;
    protected $antrianMunaqosahModel;
    protected $bobotNilaiMunaqosahModel;
    protected $materiMunaqosahModel;
    protected $pesertaMunaqosahModel;

    protected $tpqModel;
    protected $guruModel;
    protected $materiPelajaranModel;
    protected $helpFunction;
    protected $grupMateriUjiMunaqosahModel;
    protected $munaqosahAlquranModel;
    protected $munaqosahRegistrasiUjiModel;
    protected $santriBaruModel;
    protected $munaqosahJuriModel;
    protected $userModel;
    protected $munaqosahKategoriModel;
    protected $munaqosahKategoriKesalahanModel;
    protected $munaqosahKonfigurasiModel;
    protected $munaqosahJadwalUjianModel;
    protected $mdaModel;
    protected $fkpqModel;
    protected $signatureModel;
    protected $munaqosahIklanModel;
    protected $db;
    private array $bobotWeightCache = [];
    private array $kelulusanThresholdCache = [];
    
    public function __construct()
    {
        $this->nilaiMunaqosahModel = new MunaqosahNilaiModel();
        $this->antrianMunaqosahModel = new MunaqosahAntrianModel();
        $this->bobotNilaiMunaqosahModel = new MunaqosahBobotNilaiModel();
        $this->materiMunaqosahModel = new MunaqosahMateriModel();
        $this->pesertaMunaqosahModel = new MunaqosahPesertaModel();

        $this->tpqModel = new TpqModel();
        $this->guruModel = new GuruModel();
        $this->materiPelajaranModel = new MateriPelajaranModel();
        $this->helpFunction = new HelpFunctionModel();
        $this->grupMateriUjiMunaqosahModel = new MunaqosahGrupMateriUjiModel();
        $this->munaqosahAlquranModel = new MunaqosahAlquranModel();
        $this->munaqosahRegistrasiUjiModel = new MunaqosahRegistrasiUjiModel();
        $this->santriBaruModel = new SantriBaruModel();
        $this->munaqosahJuriModel = new MunaqosahJuriModel();
        $this->userModel = new UserModel();
        $this->munaqosahKategoriKesalahanModel = new MunaqosahKategoriKesalahanModel();
        $this->munaqosahKonfigurasiModel = new MunaqosahKonfigurasiModel();
        $this->munaqosahJadwalUjianModel = new MunaqosahJadwalUjianModel();
        $this->munaqosahKategoriModel = new KategoriMateriModel();
        $this->mdaModel = new MdaModel();
        $this->fkpqModel = new FkpqModel();
        $this->signatureModel = new SignatureModel();
        $this->munaqosahIklanModel = new MunaqosahIklanModel();
        $this->db = \Config\Database::connect();
    }

    // ==================== DASHBOARD & PANDUAN ====================

    /**
     * Halaman Panduan Penggunaan Munaqosah
     */
    public function panduan()
    {
        // Deteksi role user
        $isAdmin = in_groups('Admin');
        $isOperator = in_groups('Operator');
        
        $data = [
            'page_title' => 'Panduan Penggunaan Munaqosah',
            'isAdmin' => $isAdmin,
            'isOperator' => $isOperator,
        ];

        return view('backend/Munaqosah/panduan', $data);
    }


    /**
     * Dashboard Munaqosah berdasarkan grup user
     * Dibedakan untuk Juri, Admin, dan Operator
     */
    public function dashboardMunaqosah()
    {
        helper('munaqosah');
        helper('nilai');

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();
        $idTpq = session()->get('IdTpq');

        // Tentukan grup user
        $isJuri = in_groups('Juri');
        $isAdmin = in_groups('Admin');
        $isOperator = in_groups('Operator');
        $isPanitia = in_groups('Panitia');

        // Dashboard untuk Juri
        if ($isJuri) {
            $usernameJuri = user()->username;
            $juriData = $this->munaqosahJuriModel->getJuriByUsernameJuri($usernameJuri);

            if (!$juriData) {
                return redirect()->to(base_url('auth/index'))->with('error', 'Data juri tidak ditemukan');
            }

            $juriIdTpq = $juriData->IdTpq;
            $typeUjian = $juriData->TypeUjian;
            $idJuri = $juriData->IdJuri;

            // Statistik untuk Juri - Total Peserta Terdaftar (hanya yang ada di tbl_munaqosah_peserta)
            // Filter untuk memastikan hanya peserta yang valid yang dihitung
            // Handle juri umum (IdTpq null atau 0): jangan filter IdTpq karena data sudah memiliki IdTpq yang valid
            if ($juriIdTpq && $juriIdTpq != 0) {
                // Untuk juri TPQ tertentu, filter berdasarkan IdTpq
                $query = $this->db->query("
                    SELECT COUNT(DISTINCT r.NoPeserta) as total 
                    FROM tbl_munaqosah_registrasi_uji r
                    INNER JOIN tbl_munaqosah_peserta p ON p.IdSantri = r.IdSantri AND p.IdTahunAjaran = r.IdTahunAjaran
                    WHERE r.IdTahunAjaran = ? 
                    AND r.TypeUjian = ?
                    AND r.IdTpq = ?
                ", [$currentTahunAjaran, $typeUjian, $juriIdTpq]);
            } else {
                // Untuk juri umum (IdTpq null atau 0), jangan filter IdTpq
                // Data di database sudah memiliki IdTpq yang valid
                $query = $this->db->query("
                    SELECT COUNT(DISTINCT r.NoPeserta) as total 
                    FROM tbl_munaqosah_registrasi_uji r
                    INNER JOIN tbl_munaqosah_peserta p ON p.IdSantri = r.IdSantri AND p.IdTahunAjaran = r.IdTahunAjaran
                    WHERE r.IdTahunAjaran = ? 
                    AND r.TypeUjian = ?
                ", [$currentTahunAjaran, $typeUjian]);
            }
            $result = $query->getRow();
            $totalPesertaTerdaftar = $result ? (int)$result->total : 0;

            // Query untuk total peserta sudah dinilai oleh juri ini (handle null IdTpq)
            if ($juriIdTpq && $juriIdTpq != 0) {
                // Untuk juri TPQ tertentu, filter berdasarkan IdTpq
                $totalPesertaSudahDinilai = $this->nilaiMunaqosahModel->getTotalPesertaByJuri(
                    $juriIdTpq,
                    $idJuri,
                    $currentTahunAjaran,
                    $typeUjian
                );
            } else {
                // Untuk juri umum (IdTpq null atau 0), jangan filter IdTpq
                // Data di database sudah memiliki IdTpq yang valid
                $builder = $this->db->table('tbl_munaqosah_nilai');
                $totalPesertaSudahDinilai = $builder->where('IdJuri', $idJuri)
                    ->where('IdTahunAjaran', $currentTahunAjaran)
                    ->where('TypeUjian', $typeUjian)
                    ->distinct()
                    ->countAllResults('NoPeserta');
            }

            // Check total semua peserta yang sudah dinilai di SEMUA kategori (cara sama seperti monitoring)
            if ($juriIdTpq) {
                $totalPesertaSudahDinilaiSemuaJuri = getTotalPesertaSudahDinilaiSemuaKategori($currentTahunAjaran, $typeUjian, $juriIdTpq);
            } else {
                $totalPesertaSudahDinilaiSemuaJuri = getTotalPesertaSudahDinilaiSemuaKategori($currentTahunAjaran, $typeUjian, 0);
            }


            $totalPesertaBelumDinilai = $totalPesertaTerdaftar - $totalPesertaSudahDinilaiSemuaJuri;

            // Peserta terakhir yang dinilai
            $pesertaTerakhir = $this->nilaiMunaqosahModel->getPesertaTerakhirByJuri(
                $idJuri,
                $currentTahunAjaran,
                $typeUjian
            );

            // Data antrian untuk grup materi juri ini
            $grupMateriJuri = $juriData->IdGrupMateriUjian;
            $antrianFilters = [
                'IdTahunAjaran' => $currentTahunAjaran,
                'IdGrupMateriUjian' => $grupMateriJuri,
                'TypeUjian' => $typeUjian,
            ];
            if ($juriIdTpq) {
                $antrianFilters['IdTpq'] = $juriIdTpq;
            }

            $statusCounts = $this->antrianMunaqosahModel->getStatusCounts($antrianFilters);
            $totalAntrian = array_sum($statusCounts);
            $antrianSelesai = $statusCounts[2] ?? 0;
            $antrianMenunggu = $statusCounts[0] ?? 0;
            $antrianProses = $statusCounts[1] ?? 0;

            $data = [
                'page_title' => 'Dashboard Munaqosah - Juri',
                'current_tahun_ajaran' => $currentTahunAjaran,
                'juri_data' => $juriData,
                'total_peserta_terdaftar' => $totalPesertaTerdaftar,
                'total_peserta_sudah_dinilai' => $totalPesertaSudahDinilaiSemuaJuri,
                'total_peserta_sudah_dinilai_juri_ini' => $totalPesertaSudahDinilai,
                'total_peserta_belum_dinilai' => $totalPesertaBelumDinilai,
                'peserta_terakhir' => $pesertaTerakhir,
                'total_antrian' => $totalAntrian,
                'antrian_selesai' => $antrianSelesai,
                'antrian_menunggu' => $antrianMenunggu,
                'antrian_proses' => $antrianProses,
                'type_ujian' => $typeUjian,
            ];

            return view('backend/Munaqosah/dashboardJuri', $data);
        }

        // Dashboard untuk Admin (Fokus ke Munaqosah)
        if ($isAdmin) {
            // Statistik umum
            $statistik = getStatistikMunaqosah();

            // Total peserta group by NoPeserta (hanya Munaqosah)
            $query = $this->db->query("
                SELECT COUNT(*) as total 
                FROM (
                    SELECT NoPeserta 
                    FROM tbl_munaqosah_registrasi_uji 
                    WHERE IdTahunAjaran = ? AND TypeUjian = 'munaqosah'
                    GROUP BY NoPeserta
                ) as grouped_peserta
            ", [$currentTahunAjaran]);
            $result = $query->getRow();
            $totalPeserta = $result ? (int)$result->total : 0;

            // Total juri aktif (hanya Munaqosah)
            $totalJuri = $this->munaqosahJuriModel->where('Status', 'Aktif')
                ->where('TypeUjian', 'munaqosah')
                ->countAllResults();

            // Total grup materi aktif (hanya Munaqosah)
            $totalGrupMateri = $this->grupMateriUjiMunaqosahModel->where('Status', 'Aktif')
                ->countAllResults();

            // Total peserta sudah dinilai di SEMUA kategori (cara sama seperti monitoring)
            $totalSudahDinilai = getTotalPesertaSudahDinilaiSemuaKategori($currentTahunAjaran, 'munaqosah', null);

            // Hitung jumlah peserta berdasarkan status verifikasi (hanya Munaqosah)
            // Status Valid (valid atau dikonfirmasi)
            $query = $this->db->query("
                SELECT COUNT(DISTINCT p.id) as total 
                FROM tbl_munaqosah_peserta p
                INNER JOIN tbl_munaqosah_registrasi_uji r ON r.IdSantri = p.IdSantri AND r.IdTahunAjaran = p.IdTahunAjaran
                WHERE p.IdTahunAjaran = ? 
                AND r.TypeUjian = 'munaqosah'
                AND (p.status_verifikasi = 'valid' OR p.status_verifikasi = 'dikonfirmasi')
            ", [$currentTahunAjaran]);
            $result = $query->getRow();
            $totalStatusValid = $result ? (int)$result->total : 0;

            // Status Perbaikan
            $query = $this->db->query("
                SELECT COUNT(DISTINCT p.id) as total 
                FROM tbl_munaqosah_peserta p
                INNER JOIN tbl_munaqosah_registrasi_uji r ON r.IdSantri = p.IdSantri AND r.IdTahunAjaran = p.IdTahunAjaran
                WHERE p.IdTahunAjaran = ? 
                AND r.TypeUjian = 'munaqosah'
                AND p.status_verifikasi = 'perlu_perbaikan'
            ", [$currentTahunAjaran]);
            $result = $query->getRow();
            $totalStatusPerbaikan = $result ? (int)$result->total : 0;

            // Status Belum Dikonfirmasi (NULL atau empty)
            $query = $this->db->query("
                SELECT COUNT(DISTINCT p.id) as total 
                FROM tbl_munaqosah_peserta p
                INNER JOIN tbl_munaqosah_registrasi_uji r ON r.IdSantri = p.IdSantri AND r.IdTahunAjaran = p.IdTahunAjaran
                WHERE p.IdTahunAjaran = ? 
                AND r.TypeUjian = 'munaqosah'
                AND (p.status_verifikasi IS NULL OR p.status_verifikasi = '' OR p.status_verifikasi NOT IN ('valid', 'dikonfirmasi', 'perlu_perbaikan'))
            ", [$currentTahunAjaran]);
            $result = $query->getRow();
            $totalStatusBelumDikonfirmasi = $result ? (int)$result->total : 0;

            // Menu yang bisa diakses Admin
            $menuItems = [
                'kategori_materi' => base_url('backend/kategori-materi'),
                'kategori_kesalahan' => base_url('backend/munaqosah/list-kategori-kesalahan'),
                'grup_materi_ujian' => base_url('backend/munaqosah/grup-materi-ujian'),
                'materi_ujian' => base_url('backend/munaqosah/materi'),
                'bobot_nilai' => base_url('backend/munaqosah/bobot'),
                'jadwal_peserta_ujian' => base_url('backend/munaqosah/jadwal-peserta-ujian'),
                'dashboard_monitoring' => base_url('backend/munaqosah/dashboard-monitoring'),
                'monitoring' => base_url('backend/munaqosah/monitoring'),
                'cek_nilai_pasangan_juri' => base_url('backend/munaqosah/monitoring-penilaian-juri-pasangan'),
                'kelulusan' => base_url('backend/munaqosah/kelulusan'),
                'kelulusan_simple' => base_url('backend/munaqosah/kelulusan-simple'),
                'export_hasil_munaqosah' => base_url('backend/munaqosah/export-hasil-munaqosah'),
                'konfigurasi' => base_url('backend/munaqosah/list-konfigurasi-munaqosah'),
                'data_juri' => base_url('backend/munaqosah/juri'),
                'daftar_peserta' => base_url('backend/munaqosah/peserta'),
                'registrasi_peserta' => base_url('backend/munaqosah/registrasi-peserta'),
                'antrian' => base_url('backend/munaqosah/antrian'),
            ];

            // Cek setting AktiveTombolKelulusan untuk Admin (IdTpq = '0' atau 0)
            // Prioritas: 1. IdTpq = '0' atau 0, 2. IdTpq = 'default'
            $idTpqForSetting = '0';

            // Cek dulu dengan IdTpq = '0' atau 0 (prioritas utama)
            $aktiveTombolKelulusanSetting = $this->munaqosahKonfigurasiModel

                ->where('IdTpq', '0')

                ->where('SettingKey', 'AktiveTombolKelulusan')
                ->first();

            // Jika tidak ditemukan dengan IdTpq = '0', cek dengan 'default'
            if (empty($aktiveTombolKelulusanSetting)) {
                $aktiveTombolKelulusanSetting = $this->munaqosahKonfigurasiModel
                    ->where('IdTpq', 'default')
                    ->where('SettingKey', 'AktiveTombolKelulusan')
                    ->first();
            }

            $aktiveTombolKelulusanExists = !empty($aktiveTombolKelulusanSetting);

            // Jika setting ditemukan, ambil nilai langsung dari setting yang ditemukan
            if ($aktiveTombolKelulusanExists) {
                // Convert nilai langsung dari database
                $settingValue = $aktiveTombolKelulusanSetting['SettingValue'] ?? 'false';
                $settingType = $aktiveTombolKelulusanSetting['SettingType'] ?? 'boolean';

                // Convert to boolean
                if (is_bool($settingValue)) {
                    $aktiveTombolKelulusanValue = $settingValue;
                } else {
                    $lowerValue = strtolower(trim($settingValue));
                    $aktiveTombolKelulusanValue = in_array($lowerValue, ['true', '1', 'yes', 'on', 'enabled', 'active']);
                }

                // Update idTpqForSetting berdasarkan setting yang ditemukan
                $foundIdTpq = $aktiveTombolKelulusanSetting['IdTpq'];
                // Jika yang ditemukan adalah 'default', tetap gunakan '0' untuk update/create
                // Tapi jika yang ditemukan adalah '0' atau 0, gunakan '0'
                if ($foundIdTpq !== 'default') {
                    $idTpqForSetting = (string)$foundIdTpq;
                }
            } else {
                $aktiveTombolKelulusanValue = false;
            }

            // Statistik Jumlah Peserta per Tahun Ajaran dan TPQ
            $statistikQuery = $this->db->table('tbl_munaqosah_peserta p')
                ->select('p.IdTahunAjaran, t.IdTpq, t.NamaTpq, t.KelurahanDesa, COUNT(DISTINCT p.id) as jumlah_peserta')
                ->join('tbl_tpq t', 't.IdTpq = p.IdTpq', 'left')
                ->groupBy('p.IdTahunAjaran, t.IdTpq, t.NamaTpq, t.KelurahanDesa')
                ->orderBy('p.IdTahunAjaran', 'DESC')
                ->orderBy('t.NamaTpq', 'ASC');

            $statistikPesertaPerTahun = $statistikQuery->get()->getResultArray();

            // Kelompokkan data per tahun ajaran untuk format tree
            $statistikGroupedByTahun = [];
            foreach ($statistikPesertaPerTahun as $stat) {
                $tahunAjaranKey = $stat['IdTahunAjaran'];
                if (!isset($statistikGroupedByTahun[$tahunAjaranKey])) {
                    $statistikGroupedByTahun[$tahunAjaranKey] = [
                        'IdTahunAjaran' => $tahunAjaranKey,
                        'total_peserta' => 0,
                        'detail_tpq' => []
                    ];
                }
                $statistikGroupedByTahun[$tahunAjaranKey]['total_peserta'] += $stat['jumlah_peserta'];
                $statistikGroupedByTahun[$tahunAjaranKey]['detail_tpq'][] = [
                    'IdTpq' => $stat['IdTpq'],
                    'NamaTpq' => $stat['NamaTpq'],
                    'KelurahanDesa' => $stat['KelurahanDesa'] ?? '-',
                    'jumlah_peserta' => $stat['jumlah_peserta']
                ];
            }

            // Convert ke array untuk view
            $statistikGroupedByTahun = array_values($statistikGroupedByTahun);

            $data = [
                'page_title' => 'Dashboard Munaqosah - Admin',
                'current_tahun_ajaran' => $currentTahunAjaran,
                'total_peserta' => $totalPeserta,
                'total_juri' => $totalJuri,
                'total_grup_materi' => $totalGrupMateri,
                'total_sudah_dinilai' => $totalSudahDinilai,
                'total_belum_dinilai' => max(0, $totalPeserta - $totalSudahDinilai),
                'total_status_valid' => $totalStatusValid,
                'total_status_perbaikan' => $totalStatusPerbaikan,
                'total_status_belum_dikonfirmasi' => $totalStatusBelumDikonfirmasi,
                'aktive_tombol_kelulusan_exists' => $aktiveTombolKelulusanExists,
                'aktive_tombol_kelulusan_value' => $aktiveTombolKelulusanValue,
                'id_tpq_setting' => $idTpqForSetting,
                'menu_items' => $menuItems,
                'statistik' => $statistik,
                'statistikGroupedByTahun' => $statistikGroupedByTahun,
                'is_admin' => $isAdmin,
            ];

            return view('backend/Munaqosah/dashboardAdmin', $data);
        }

        // Dashboard untuk Operator (Fokus ke Pra-Munaqosah)
        if ($isOperator) {
            // Statistik untuk Operator (terbatas pada TPQ mereka, hanya Pra-Munaqosah)
            $statistik = getStatistikMunaqosah();

            // Total peserta di TPQ operator (hitung distinct NoPeserta, hanya Pra-Munaqosah)
            $query = $this->db->query("
                SELECT COUNT(DISTINCT NoPeserta) as total 
                FROM tbl_munaqosah_registrasi_uji 
                WHERE IdTahunAjaran = ? AND IdTpq = ? AND TypeUjian = 'pra-munaqosah'
            ", [$currentTahunAjaran, $idTpq]);
            $result = $query->getRow();
            $totalPeserta = $result ? (int)$result->total : 0;

            // Total peserta sudah dinilai di SEMUA kategori untuk TPQ ini (cara sama seperti monitoring)
            $totalSudahDinilai = getTotalPesertaSudahDinilaiSemuaKategori($currentTahunAjaran, 'pra-munaqosah', $idTpq);

            // Hitung jumlah peserta berdasarkan status verifikasi untuk TPQ ini (hanya Pra-Munaqosah)
            // Status Valid (valid atau dikonfirmasi)
            $query = $this->db->query("
                SELECT COUNT(DISTINCT p.id) as total 
                FROM tbl_munaqosah_peserta p
                INNER JOIN tbl_munaqosah_registrasi_uji r ON r.IdSantri = p.IdSantri AND r.IdTahunAjaran = p.IdTahunAjaran
                WHERE p.IdTahunAjaran = ? 
                AND p.IdTpq = ?
                AND r.TypeUjian = 'pra-munaqosah'
                AND (p.status_verifikasi = 'valid' OR p.status_verifikasi = 'dikonfirmasi')
            ", [$currentTahunAjaran, $idTpq]);
            $result = $query->getRow();
            $totalStatusValid = $result ? (int)$result->total : 0;

            // Status Perbaikan
            $query = $this->db->query("
                SELECT COUNT(DISTINCT p.id) as total 
                FROM tbl_munaqosah_peserta p
                INNER JOIN tbl_munaqosah_registrasi_uji r ON r.IdSantri = p.IdSantri AND r.IdTahunAjaran = p.IdTahunAjaran
                WHERE p.IdTahunAjaran = ? 
                AND p.IdTpq = ?
                AND r.TypeUjian = 'pra-munaqosah'
                AND p.status_verifikasi = 'perlu_perbaikan'
            ", [$currentTahunAjaran, $idTpq]);
            $result = $query->getRow();
            $totalStatusPerbaikan = $result ? (int)$result->total : 0;

            // Status Belum Dikonfirmasi (NULL atau empty)
            $query = $this->db->query("
                SELECT COUNT(DISTINCT p.id) as total 
                FROM tbl_munaqosah_peserta p
                INNER JOIN tbl_munaqosah_registrasi_uji r ON r.IdSantri = p.IdSantri AND r.IdTahunAjaran = p.IdTahunAjaran
                WHERE p.IdTahunAjaran = ? 
                AND p.IdTpq = ?
                AND r.TypeUjian = 'pra-munaqosah'
                AND (p.status_verifikasi IS NULL OR p.status_verifikasi = '' OR p.status_verifikasi NOT IN ('valid', 'dikonfirmasi', 'perlu_perbaikan'))
            ", [$currentTahunAjaran, $idTpq]);
            $result = $query->getRow();
            $totalStatusBelumDikonfirmasi = $result ? (int)$result->total : 0;

            // Statistik per type ujian untuk TPQ ini (hitung distinct NoPeserta)
            $queryMunaqosah = $this->db->query("
                SELECT COUNT(DISTINCT NoPeserta) as total 
                FROM tbl_munaqosah_registrasi_uji 
                WHERE IdTahunAjaran = ? AND IdTpq = ? AND TypeUjian = 'munaqosah'
            ", [$currentTahunAjaran, $idTpq]);
            $resultMunaqosah = $queryMunaqosah->getRow();
            $statistikMunaqosah = $resultMunaqosah ? (int)$resultMunaqosah->total : 0;

            $queryPraMunaqosah = $this->db->query("
                SELECT COUNT(DISTINCT NoPeserta) as total 
                FROM tbl_munaqosah_registrasi_uji 
                WHERE IdTahunAjaran = ? AND IdTpq = ? AND TypeUjian = 'pra-munaqosah'
            ", [$currentTahunAjaran, $idTpq]);
            $resultPraMunaqosah = $queryPraMunaqosah->getRow();
            $statistikPraMunaqosah = $resultPraMunaqosah ? (int)$resultPraMunaqosah->total : 0;

            // Juri di TPQ ini (hanya Pra-Munaqosah)
            $totalJuri = $this->munaqosahJuriModel->where('IdTpq', $idTpq)
                ->where('Status', 'Aktif')
                ->where('TypeUjian', 'pra-munaqosah')
                ->countAllResults();

            // Menu yang bisa diakses Operator
            $menuItems = [
                'dashboard_monitoring' => base_url('backend/munaqosah/dashboard-monitoring'),
                'monitoring' => base_url('backend/munaqosah/monitoring'),
                'kelulusan' => base_url('backend/munaqosah/kelulusan'),
                'kelulusan_simple' => base_url('backend/munaqosah/kelulusan-simple'),
                'konfigurasi' => base_url('backend/munaqosah/list-konfigurasi-munaqosah'),
                'data_juri' => base_url('backend/munaqosah/juri'),
                'daftar_peserta' => base_url('backend/munaqosah/peserta'),
                'registrasi_peserta' => base_url('backend/munaqosah/registrasi-peserta'),
                'antrian' => base_url('backend/munaqosah/antrian'),
                'jadwal_peserta_ujian' => base_url('backend/munaqosah/jadwal-peserta-ujian?type=pra-munaqosah'),
            ];

            // Data TPQ
            $dataTpq = null;
            if (!empty($idTpq)) {
                // Coba menggunakan find() terlebih dahulu
                $dataTpq = $this->tpqModel->find($idTpq);
            }

            // Cek setting AktiveTombolKelulusan untuk Operator (IdTpq dari session)
            $idTpqForSetting = (string)$idTpq;
            $aktiveTombolKelulusanSetting = $this->munaqosahKonfigurasiModel
                ->where('IdTpq', $idTpqForSetting)
                ->where('SettingKey', 'AktiveTombolKelulusan')
                ->first();
            $aktiveTombolKelulusanExists = !empty($aktiveTombolKelulusanSetting);
            $aktiveTombolKelulusanValue = $aktiveTombolKelulusanExists
                ? $this->munaqosahKonfigurasiModel->getSettingAsBool($idTpqForSetting, 'AktiveTombolKelulusan', false)
                : false;

            $data = [
                'page_title' => 'Dashboard Munaqosah - Operator',
                'current_tahun_ajaran' => $currentTahunAjaran,
                'id_tpq' => $idTpq,
                'data_tpq' => $dataTpq,
                'total_peserta' => $totalPeserta,
                'total_juri' => $totalJuri,
                'total_sudah_dinilai' => $totalSudahDinilai,
                'total_belum_dinilai' => max(0, $totalPeserta - $totalSudahDinilai),
                'total_status_valid' => $totalStatusValid,
                'total_status_perbaikan' => $totalStatusPerbaikan,
                'total_status_belum_dikonfirmasi' => $totalStatusBelumDikonfirmasi,
                'aktive_tombol_kelulusan_exists' => $aktiveTombolKelulusanExists,
                'aktive_tombol_kelulusan_value' => $aktiveTombolKelulusanValue,
                'id_tpq_setting' => $idTpqForSetting,
                'statistik_munaqosah' => $statistikMunaqosah,
                'statistik_pra_munaqosah' => $statistikPraMunaqosah,
                'menu_items' => $menuItems,
                'statistik' => $statistik,
            ];

            return view('backend/Munaqosah/dashboardOperator', $data);
        }

        // Dashboard untuk Panitia
        if ($isPanitia) {
            // Ambil IdTpq dari username panitia yang login
            $usernamePanitia = user()->username;
            $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

            // Jika panitia memiliki IdTpq (bukan 0), maka hanya melihat Pra-munaqosah
            // Jika IdTpq = 0, maka melihat Munaqosah umum
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                $typeUjian = 'pra-munaqosah';
            } else {
                $typeUjian = 'munaqosah';
                $idTpqPanitia = 0; // Pastikan 0 untuk panitia umum
            }

            // Statistik umum untuk Munaqosah
            $statistik = getStatistikMunaqosah();

            // Total peserta group by NoPeserta
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                // Untuk panitia TPQ tertentu, filter berdasarkan IdTpq
                $query = $this->db->query("
                    SELECT COUNT(*) as total 
                    FROM (
                        SELECT NoPeserta 
                        FROM tbl_munaqosah_registrasi_uji 
                        WHERE IdTahunAjaran = ? 
                        AND TypeUjian = ? 
                        AND IdTpq = ?
                        GROUP BY NoPeserta
                    ) as grouped_peserta
                ", [$currentTahunAjaran, $typeUjian, $idTpqPanitia]);
            } else {
                // Untuk panitia umum, filter IdTpq = 0 atau NULL
                $query = $this->db->query("
                    SELECT COUNT(*) as total 
                    FROM (
                        SELECT NoPeserta 
                        FROM tbl_munaqosah_registrasi_uji 
                        WHERE IdTahunAjaran = ? 
                        AND TypeUjian = ? 
                        AND (IdTpq IS NULL OR IdTpq = 0)
                        GROUP BY NoPeserta
                    ) as grouped_peserta
                ", [$currentTahunAjaran, $typeUjian]);
            }
            $result = $query->getRow();
            $totalPeserta = $result ? (int)$result->total : 0;

            // Total juri aktif
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                // Untuk panitia TPQ tertentu, filter berdasarkan IdTpq
                $totalJuri = $this->munaqosahJuriModel->where('Status', 'Aktif')
                    ->where('TypeUjian', $typeUjian)
                    ->where('IdTpq', $idTpqPanitia)
                    ->countAllResults();
            } else {
                // Untuk panitia umum, filter IdTpq = 0 atau NULL
                $totalJuri = $this->munaqosahJuriModel->where('Status', 'Aktif')
                    ->where('TypeUjian', $typeUjian)
                    ->groupStart()
                    ->where('IdTpq IS NULL')
                    ->orWhere('IdTpq', 0)
                    ->groupEnd()
                    ->countAllResults();
            }

            // Total grup materi aktif
            $totalGrupMateri = $this->grupMateriUjiMunaqosahModel->where('Status', 'Aktif')
                ->countAllResults();

            // Total peserta sudah dinilai
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                // Untuk panitia TPQ tertentu, filter berdasarkan IdTpq
                $query = $this->db->query("
                    SELECT COUNT(DISTINCT NoPeserta) as total 
                    FROM tbl_munaqosah_nilai 
                    WHERE IdTahunAjaran = ? 
                    AND TypeUjian = ? 
                    AND IdTpq = ?
                ", [$currentTahunAjaran, $typeUjian, $idTpqPanitia]);
            } else {
                // Untuk panitia umum, filter IdTpq = 0 atau NULL
                $query = $this->db->query("
                    SELECT COUNT(DISTINCT NoPeserta) as total 
                    FROM tbl_munaqosah_nilai 
                    WHERE IdTahunAjaran = ? 
                    AND TypeUjian = ? 
                    AND (IdTpq IS NULL OR IdTpq = 0)
                ", [$currentTahunAjaran, $typeUjian]);
            }
            $result = $query->getRow();
            $totalSudahDinilai = $result ? (int)$result->total : 0;

            // Hitung jumlah peserta berdasarkan status verifikasi untuk Panitia
            // Status Valid (valid atau dikonfirmasi)
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                // Untuk panitia TPQ tertentu
                $query = $this->db->query("
                    SELECT COUNT(DISTINCT p.id) as total 
                    FROM tbl_munaqosah_peserta p
                    INNER JOIN tbl_munaqosah_registrasi_uji r ON r.IdSantri = p.IdSantri AND r.IdTahunAjaran = p.IdTahunAjaran
                    WHERE p.IdTahunAjaran = ? 
                    AND p.IdTpq = ?
                    AND r.TypeUjian = ?
                    AND (p.status_verifikasi = 'valid' OR p.status_verifikasi = 'dikonfirmasi')
                ", [$currentTahunAjaran, $idTpqPanitia, $typeUjian]);
            } else {
                // Untuk panitia umum
                $query = $this->db->query("
                    SELECT COUNT(DISTINCT p.id) as total 
                    FROM tbl_munaqosah_peserta p
                    INNER JOIN tbl_munaqosah_registrasi_uji r ON r.IdSantri = p.IdSantri AND r.IdTahunAjaran = p.IdTahunAjaran
                    WHERE p.IdTahunAjaran = ? 
                    AND (p.IdTpq IS NULL OR p.IdTpq = 0)
                    AND r.TypeUjian = ?
                    AND (p.status_verifikasi = 'valid' OR p.status_verifikasi = 'dikonfirmasi')
                ", [$currentTahunAjaran, $typeUjian]);
            }
            $result = $query->getRow();
            $totalStatusValid = $result ? (int)$result->total : 0;

            // Status Perbaikan
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                // Untuk panitia TPQ tertentu
                $query = $this->db->query("
                    SELECT COUNT(DISTINCT p.id) as total 
                    FROM tbl_munaqosah_peserta p
                    INNER JOIN tbl_munaqosah_registrasi_uji r ON r.IdSantri = p.IdSantri AND r.IdTahunAjaran = p.IdTahunAjaran
                    WHERE p.IdTahunAjaran = ? 
                    AND p.IdTpq = ?
                    AND r.TypeUjian = ?
                    AND p.status_verifikasi = 'perlu_perbaikan'
                ", [$currentTahunAjaran, $idTpqPanitia, $typeUjian]);
            } else {
                // Untuk panitia umum
                $query = $this->db->query("
                    SELECT COUNT(DISTINCT p.id) as total 
                    FROM tbl_munaqosah_peserta p
                    INNER JOIN tbl_munaqosah_registrasi_uji r ON r.IdSantri = p.IdSantri AND r.IdTahunAjaran = p.IdTahunAjaran
                    WHERE p.IdTahunAjaran = ? 
                    AND (p.IdTpq IS NULL OR p.IdTpq = 0)
                    AND r.TypeUjian = ?
                    AND p.status_verifikasi = 'perlu_perbaikan'
                ", [$currentTahunAjaran, $typeUjian]);
            }
            $result = $query->getRow();
            $totalStatusPerbaikan = $result ? (int)$result->total : 0;

            // Status Belum Dikonfirmasi (NULL atau empty)
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                // Untuk panitia TPQ tertentu
                $query = $this->db->query("
                    SELECT COUNT(DISTINCT p.id) as total 
                    FROM tbl_munaqosah_peserta p
                    INNER JOIN tbl_munaqosah_registrasi_uji r ON r.IdSantri = p.IdSantri AND r.IdTahunAjaran = p.IdTahunAjaran
                    WHERE p.IdTahunAjaran = ? 
                    AND p.IdTpq = ?
                    AND r.TypeUjian = ?
                    AND (p.status_verifikasi IS NULL OR p.status_verifikasi = '' OR p.status_verifikasi NOT IN ('valid', 'dikonfirmasi', 'perlu_perbaikan'))
                ", [$currentTahunAjaran, $idTpqPanitia, $typeUjian]);
            } else {
                // Untuk panitia umum
                $query = $this->db->query("
                    SELECT COUNT(DISTINCT p.id) as total 
                    FROM tbl_munaqosah_peserta p
                    INNER JOIN tbl_munaqosah_registrasi_uji r ON r.IdSantri = p.IdSantri AND r.IdTahunAjaran = p.IdTahunAjaran
                    WHERE p.IdTahunAjaran = ? 
                    AND (p.IdTpq IS NULL OR p.IdTpq = 0)
                    AND r.TypeUjian = ?
                    AND (p.status_verifikasi IS NULL OR p.status_verifikasi = '' OR p.status_verifikasi NOT IN ('valid', 'dikonfirmasi', 'perlu_perbaikan'))
                ", [$currentTahunAjaran, $typeUjian]);
            }
            $result = $query->getRow();
            $totalStatusBelumDikonfirmasi = $result ? (int)$result->total : 0;

            // Statistik antrian untuk semua grup materi
            $grupList = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();
            $antrianData = [];
            $totalAntrian = 0;
            $antrianSelesai = 0;
            $antrianMenunggu = 0;
            $antrianProses = 0;

            foreach ($grupList as $grup) {
                $antrianFilters = [
                    'IdTahunAjaran' => $currentTahunAjaran,
                    'IdGrupMateriUjian' => $grup['IdGrupMateriUjian'],
                    'TypeUjian' => $typeUjian,
                ];

                // Filter IdTpq = 0 atau NULL untuk Panitia
                // Gunakan method getStatusCounts dengan filter khusus untuk Panitia
                $antrianFilters = [
                    'IdTahunAjaran' => $currentTahunAjaran,
                    'IdGrupMateriUjian' => $grup['IdGrupMateriUjian'],
                    'TypeUjian' => $typeUjian,
                ];

                // Query manual untuk filter IdTpq = 0 atau NULL
                $builder = $this->db->table('tbl_munaqosah_antrian q');
                $builder->select('q.Status, COUNT(DISTINCT q.id) as total');
                $builder->join('tbl_munaqosah_registrasi_uji r', 'r.NoPeserta = q.NoPeserta AND r.IdTahunAjaran = q.IdTahunAjaran', 'left');
                $builder->where('q.IdTahunAjaran', $currentTahunAjaran);

                // Filter TypeUjian
                $builder->groupStart()
                    ->where('q.TypeUjian', $typeUjian)
                    ->orGroupStart()
                    ->where('(q.TypeUjian IS NULL OR q.TypeUjian = \'\')', null, false)
                    ->where('r.TypeUjian', $typeUjian)
                    ->groupEnd()
                    ->groupEnd();

                // Filter IdGrupMateriUjian
                $builder->groupStart()
                    ->where('q.IdGrupMateriUjian', $grup['IdGrupMateriUjian'])
                    ->orGroupStart()
                    ->where('q.IdGrupMateriUjian IS NULL')
                    ->where('r.IdGrupMateriUjian', $grup['IdGrupMateriUjian'])
                    ->groupEnd()
                    ->groupEnd();

                // Filter IdTpq berdasarkan panitia
                if ($idTpqPanitia && $idTpqPanitia != 0) {
                    // Untuk panitia TPQ tertentu, filter berdasarkan IdTpq
                    $builder->groupStart()
                        ->where('q.IdTpq', $idTpqPanitia)
                        ->orGroupStart()
                        ->where('q.IdTpq IS NULL')
                        ->where('r.IdTpq', $idTpqPanitia)
                        ->groupEnd()
                        ->groupEnd();
                } else {
                    // Untuk panitia umum, filter IdTpq = 0 atau NULL
                    $builder->groupStart()
                        ->groupStart()
                        ->where('q.IdTpq IS NULL')
                        ->where('r.IdTpq IS NULL')
                        ->groupEnd()
                        ->orGroupStart()
                        ->where('q.IdTpq IS NULL')
                        ->where('r.IdTpq', 0)
                        ->groupEnd()
                        ->orWhere('q.IdTpq', 0)
                        ->groupEnd();
                }

                $builder->groupBy('q.Status');
                $results = $builder->get()->getResultArray();

                $statusCounts = [0 => 0, 1 => 0, 2 => 0];
                foreach ($results as $row) {
                    $status = (int) $row['Status'];
                    $statusCounts[$status] = (int) $row['total'];
                }

                $antrianData[$grup['IdGrupMateriUjian']] = [
                    'nama' => $grup['NamaMateriGrup'] ?? '-',
                    'total' => array_sum($statusCounts),
                    'selesai' => $statusCounts[2] ?? 0,
                    'menunggu' => $statusCounts[0] ?? 0,
                    'proses' => $statusCounts[1] ?? 0,
                ];

                $totalAntrian += array_sum($statusCounts);
                $antrianSelesai += $statusCounts[2] ?? 0;
                $antrianMenunggu += $statusCounts[0] ?? 0;
                $antrianProses += $statusCounts[1] ?? 0;
            }

            // Menu yang bisa diakses Panitia
            $menuType = $typeUjian;
            $menuTpq = $idTpqPanitia;
            $menuItems = [
                'daftar_peserta' => base_url('backend/munaqosah/peserta?type=' . $menuType . '&tpq=' . $menuTpq),
                'registrasi_peserta' => base_url('backend/munaqosah/registrasi-peserta?type=' . $menuType . '&tpq=' . $menuTpq),
                'jadwal_peserta_ujian' => base_url('backend/munaqosah/jadwal-peserta-ujian?type=' . $menuType . '&tpq=' . $menuTpq),
                'antrian' => base_url('backend/munaqosah/antrian?type=' . $menuType . '&tpq=' . $menuTpq),
                'dashboard_monitoring' => base_url('backend/munaqosah/dashboard-monitoring?type=' . $menuType . '&tpq=' . $menuTpq),
                'monitoring' => base_url('backend/munaqosah/monitoring?type=' . $menuType . '&tpq=' . $menuTpq),
            ];

            // Cek setting AktiveTombolKelulusan untuk Panitia
            $idTpqForSetting = ($idTpqPanitia && $idTpqPanitia != 0) ? (string)$idTpqPanitia : '0';

            // Untuk typeUjian munaqosah (IdTpq = '0'), hanya Admin yang bisa mengubah pengaturan
            $isAdmin = in_groups('Admin');
            $canEditMunaqosahSetting = false;

            // Jika IdTpq = '0' (munaqosah), hanya Admin yang bisa edit
            if ($idTpqForSetting === '0') {
                $canEditMunaqosahSetting = $isAdmin;
            } else {
                // Untuk pra-munaqosah (IdTpq != '0'), panitia bisa edit
                $canEditMunaqosahSetting = true;
            }

            $aktiveTombolKelulusanSetting = $this->munaqosahKonfigurasiModel
                ->where('IdTpq', $idTpqForSetting)
                ->where('SettingKey', 'AktiveTombolKelulusan')
                ->first();
            $aktiveTombolKelulusanExists = !empty($aktiveTombolKelulusanSetting);
            $aktiveTombolKelulusanValue = $aktiveTombolKelulusanExists
                ? $this->munaqosahKonfigurasiModel->getSettingAsBool($idTpqForSetting, 'AktiveTombolKelulusan', false)
                : false;

            // Query untuk mendapatkan data peserta Munaqosah per TPQ dengan jumlah Laki-Laki dan Perempuan
            // Hanya untuk panitia umum (IdTpq = 0 atau NULL) - sama seperti query admin
            $pesertaPerTpq = [];
            if (!$idTpqPanitia || $idTpqPanitia == 0) {
                $query = $this->db->query("
                    SELECT 
                        t.IdTpq,
                        t.NamaTpq,
                        t.KelurahanDesa,
                        COUNT(DISTINCT CASE WHEN s.JenisKelamin = 'LAKI-LAKI' THEN p.IdSantri END) as jumlah_laki_laki,
                        COUNT(DISTINCT CASE WHEN s.JenisKelamin = 'PEREMPUAN' THEN p.IdSantri END) as jumlah_perempuan,
                        COUNT(DISTINCT p.IdSantri) as total_peserta
                    FROM tbl_munaqosah_peserta p
                    INNER JOIN tbl_santri_baru s ON s.IdSantri = p.IdSantri
                    INNER JOIN tbl_tpq t ON t.IdTpq = p.IdTpq
                    WHERE p.IdTahunAjaran = ? 
                    GROUP BY t.IdTpq, t.NamaTpq, t.KelurahanDesa
                    ORDER BY t.NamaTpq ASC
                ", [$currentTahunAjaran]);
                $pesertaPerTpq = $query->getResultArray();
            }

            $data = [
                'page_title' => 'Dashboard Munaqosah - Panitia',
                'current_tahun_ajaran' => $currentTahunAjaran,
                'type_ujian' => $typeUjian,
                'id_tpq' => $idTpqPanitia,
                'total_peserta' => $totalPeserta,
                'total_juri' => $totalJuri,
                'total_grup_materi' => $totalGrupMateri,
                'total_sudah_dinilai' => $totalSudahDinilai,
                'total_belum_dinilai' => max(0, $totalPeserta - $totalSudahDinilai),
                'total_status_valid' => $totalStatusValid,
                'total_status_perbaikan' => $totalStatusPerbaikan,
                'total_status_belum_dikonfirmasi' => $totalStatusBelumDikonfirmasi,
                'aktive_tombol_kelulusan_exists' => $aktiveTombolKelulusanExists,
                'aktive_tombol_kelulusan_value' => $aktiveTombolKelulusanValue,
                'id_tpq_setting' => $idTpqForSetting,
                'total_antrian' => $totalAntrian,
                'antrian_selesai' => $antrianSelesai,
                'antrian_menunggu' => $antrianMenunggu,
                'antrian_proses' => $antrianProses,
                'antrian_data' => $antrianData,
                'menu_items' => $menuItems,
                'statistik' => $statistik,
                'peserta_per_tpq' => $pesertaPerTpq,
                'is_panitia_umum' => (!$idTpqPanitia || $idTpqPanitia == 0),
                'is_admin' => $isAdmin,
                'can_edit_munaqosah_setting' => $canEditMunaqosahSetting,
            ];

            return view('backend/Munaqosah/dashboardPanitia', $data);
        }

        // Jika tidak ada grup yang sesuai, redirect ke dashboard utama
        return redirect()->to(base_url('auth/index'));
    }

    /**
     * Display input nilai juri form
     */
    public function inputNilaiJuri()
    {
        helper('munaqosah');

        // Ambil tahun ajaran saat ini dari HelpFunctionModel
        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        // Ambil tahun ajaran saat ini
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

        // Ambil username juri dari user yang login
        $usernameJuri = user()->username;
        // Ambil informasi juri dari username juri
        $juriData = $this->munaqosahJuriModel->getJuriByUsernameJuri($usernameJuri);
        // Ambil IdTpq dari data juri
        $idTpq = $juriData->IdTpq;
        // Ambil Typeujian dari data juri
        $typeUjian = $juriData->TypeUjian;
        // Ambil 5 peserta terakhir yang sudah dinilai oleh juri ini
        $pesertaTerakhir = $this->nilaiMunaqosahModel->getPesertaTerakhirByJuri(
            $juriData->IdJuri,
            $currentTahunAjaran,
            $typeUjian
        );
        // Ambil total peserta yang terdaftar di tbl_munaqosah_registrasi_uji
        // Handle juri umum (IdTpq null atau 0): jangan filter IdTpq
        $totalPesertaYangTerregister = $this->munaqosahRegistrasiUjiModel->getTotalRegisteredParticipants(
            $currentTahunAjaran,
            $typeUjian,
            $idTpq ?? 0
        );

        // Ambil total peserta yang sudah dinilai oleh juri ini
        // Handle juri umum (IdTpq null atau 0): jangan filter IdTpq
        $totalPesertaSudahDinilaiJuriIni = $this->nilaiMunaqosahModel->getTotalPesertaByJuri(
            $idTpq ?? 0,
            $juriData->IdJuri,
            $currentTahunAjaran,
            $typeUjian
        );

        // Ambil total peserta yang sudah dinilai oleh semua juri di SEMUA kategori
        // Menggunakan helper function yang sudah mempertimbangkan semua juri per kategori
        if ($idTpq && $idTpq != 0) {
            $totalPesertaSudahDinilaiSemuaJuri = getTotalPesertaSudahDinilaiSemuaKategori($currentTahunAjaran, $typeUjian, $idTpq);
        } else {
            // Untuk juri umum (IdTpq null atau 0), jangan filter IdTpq
            $totalPesertaSudahDinilaiSemuaJuri = getTotalPesertaSudahDinilaiSemuaKategori($currentTahunAjaran, $typeUjian, 0);
        }

        $totalPesertaBelumDinilai = $totalPesertaYangTerregister - $totalPesertaSudahDinilaiSemuaJuri;

        // Get nilai min dan max from configuration
        // Use IdTpq from juri, fallback to 'default' if not found
        $configIdTpq = $idTpq ?? 'default';
        $nilaiMinimal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, 'NilaiMinimal', 40);
        $nilaiMaximal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, 'NilaiMaximal', 99);

        $data = [
            'page_title' => 'Input Nilai Munaqosah',
            'current_tahun_ajaran' => $currentTahunAjaran,
            'juri_data' => $juriData,
            'peserta_terakhir' => $pesertaTerakhir,
            'total_peserta_sudah_dinilai' => $totalPesertaSudahDinilaiSemuaJuri,
            'total_peserta_sudah_dinilai_juri_ini' => $totalPesertaSudahDinilaiJuriIni,
            'total_peserta_belum_dinilai' => $totalPesertaBelumDinilai,
            'total_peserta_terdaftar' => $totalPesertaYangTerregister,
            'nilai_minimal' => $nilaiMinimal,
            'nilai_maximal' => $nilaiMaximal,
        ];
        return view('backend/Munaqosah/inputNilaiJuri', $data);
    }

    /**
     * Cek peserta untuk input nilai juri
     */
    public function cekPeserta()
    {
        try {
            $noPeserta = $this->request->getPost('noPeserta');
            $IdJuri = $this->request->getPost('IdJuri');
            $IdTahunAjaran = $this->request->getPost('IdTahunAjaran');
            $TypeUjian = $this->request->getPost('TypeUjian') ?? 'munaqosah';

            // Ambil data juri lengkap termasuk TypeUjian dan IdTpq
            $juriDataForCheck = $this->munaqosahJuriModel->getJuriByIdJuri($IdJuri);
            if (empty($juriDataForCheck)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'DATA_NOT_FOUND',
                    'code' => 'JURI_NOT_FOUND',
                    'message' => 'Data juri tidak ditemukan',
                    'details' => 'Data juri dengan ID ' . $IdJuri . ' tidak ditemukan'
                ]);
            }

            // Ambil TypeUjian dari data juri atau dari parameter
            $juriTypeUjian = $juriDataForCheck['TypeUjian'] ?? $TypeUjian;
            $idTpq = $juriDataForCheck['IdTpq'] ?? null;

            // Validasi IdTpq berdasarkan TypeUjian
            // Untuk pra-munaqosah, IdTpq harus ada
            // Untuk munaqosah, IdTpq boleh null (ini normal)
            if ($juriTypeUjian === 'pra-munaqosah' && empty($idTpq)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'ID_TPQ_REQUIRED_FOR_PRA_MUNAQOSAH',
                    'message' => 'ID TPQ wajib untuk Pra-Munaqosah',
                    'details' => 'Juri Pra-Munaqosah harus memiliki ID TPQ, namun ID TPQ tidak ditemukan untuk ID Juri ' . $IdJuri
                ]);
            }

            // Pastikan TypeUjian konsisten
            if (!empty($juriTypeUjian) && $juriTypeUjian !== $TypeUjian) {
                // Jika TypeUjian dari juri berbeda dengan parameter, gunakan yang dari juri
                $TypeUjian = $juriTypeUjian;
            }

            // Validasi parameter input
            if (empty($noPeserta)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'MISSING_NO_PESERTA',
                    'message' => 'Nomor peserta tidak boleh kosong',
                    'details' => 'Parameter noPeserta harus diisi'
                ]);
            }

            if (empty($IdTahunAjaran)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'MISSING_TAHUN_AJARAN',
                    'message' => 'Tahun ajaran tidak boleh kosong',
                    'details' => 'Parameter IdTahunAjaran harus diisi'
                ]);
            }

            // Validasi format No Peserta
            if (!preg_match('/^[A-Z0-9]+$/', $noPeserta)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'INVALID_NO_PESERTA_FORMAT',
                    'message' => 'Format nomor peserta tidak valid',
                    'details' => 'Nomor peserta hanya boleh berisi huruf kapital dan angka'
                ]);
            }

            // Cek data registrasi peserta
            // Untuk munaqosah dengan juri tanpa IdTpq, kirim null
            // Untuk pra-munaqosah atau munaqosah dengan IdTpq, kirim IdTpq
            $idTpqForQuery = ($TypeUjian === 'munaqosah' && empty($idTpq)) ? null : ($idTpq ?? 0);
            $registrasi = $this->munaqosahRegistrasiUjiModel->getRegistrasiByNoPeserta($noPeserta, $TypeUjian, $IdTahunAjaran, $idTpqForQuery);

            if (empty($registrasi)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'DATA_NOT_FOUND',
                    'code' => 'PESERTA_NOT_FOUND',
                    'message' => 'Peserta dengan nomor ' . $noPeserta . ' tidak ditemukan',
                    'details' => 'Data registrasi peserta tidak ditemukan di database'
                ]);
            }

            // Ambil data santri
            $santriData = $this->santriBaruModel->getDetailSantri($registrasi['IdSantri']);
            if (empty($santriData)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'DATA_NOT_FOUND',
                    'code' => 'SANTRI_NOT_FOUND',
                    'message' => 'Data santri tidak ditemukan',
                    'details' => 'Data santri dengan ID ' . $registrasi['IdSantri'] . ' tidak ditemukan'
                ]);
            }

            // Ambil data juri
            $juriData = null;
            if (!empty($IdJuri)) {
                $juriData = $this->munaqosahJuriModel->getJuriByIdJuri($IdJuri);
            }

            if (empty($juriData)) {
                // Jika tidak ada data juri, coba ambil dari session atau default
                $juriData = [
                    'IdJuri' => $IdJuri ?? 'J001',
                    'UsernameJuri' => session()->get('username') ?? 'Juri Default',
                    'IdGrupMateriUjian' => 'GM001' // Default grup
                ];
            }

            // Ambil data grup materi ujian
            $grupMateri = $this->grupMateriUjiMunaqosahModel->where('IdGrupMateriUjian', $juriData['IdGrupMateriUjian'])->first();
            if (!$grupMateri) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'DATA_NOT_FOUND',
                    'code' => 'GRUP_MATERI_NOT_FOUND',
                    'message' => 'Data grup materi ujian tidak ditemukan',
                    'details' => 'Grup materi dengan ID ' . $juriData['IdGrupMateriUjian'] . ' tidak ditemukan'
                ]);
            }

            // Ambil materi berdasarkan registrasi peserta dan grup materi ujian
            $materiData = $this->munaqosahRegistrasiUjiModel->getMateriByNoPesertaAndGrup($noPeserta, $juriData['IdGrupMateriUjian'], $TypeUjian, $IdTahunAjaran);
            if (empty($materiData)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'DATA_NOT_FOUND',
                    'code' => 'MATERI_NOT_FOUND',
                    'message' => 'Tidak ada materi yang tersedia untuk peserta ini',
                    'details' => 'Peserta ' . $noPeserta . ' tidak memiliki materi untuk grup ' . $juriData['IdGrupMateriUjian']
                ]);
            }

            // Transform data materi untuk konsistensi
            $transformedMateriData = [];
            foreach ($materiData as $materi) {
                $namaKategori = $materi['NamaKategoriMateri'] ?? ($materi['KategoriMateriUjian'] ?? null);

                $transformedMateriData[] = [
                    'IdMateri' => $materi['IdMateri'],
                    'NamaMateri' => $materi['NamaMateri'],
                    'IdKategoriMateri' => $materi['IdKategoriMateri'] ?? null,
                    'NamaKategoriMateri' => $namaKategori,
                    'KategoriMateriUjian' => $namaKategori,
                    'IdGrupMateriUjian' => $materi['IdGrupMateriUjian'],
                    'WebLinkAyat' => isset($materi['WebLinkAyat']) ? $materi['WebLinkAyat'] : null,
                    'IdSurah' => isset($materi['IdSurah']) ? $materi['IdSurah'] : null,
                    'IdAyat' => isset($materi['IdAyat']) ? $materi['IdAyat'] : null,
                    'KategoriAsli' => isset($materi['KategoriAsli']) ? $materi['KategoriAsli'] : null
                ];
            }

            // Ambil kategori kesalahan untuk setiap kategori materi sekaligus
            $kategoriNames = array_unique(array_filter(array_map(static function ($materi) {
                return $materi['KategoriMateriUjian'] ?? $materi['NamaKategoriMateri'] ?? null;
            }, $transformedMateriData)));

            $errorCategoriesByKategori = [];
            if (!empty($kategoriNames)) {
                $errorCategoryRows = $this->munaqosahKategoriKesalahanModel
                    ->select('tbl_munaqosah_kategori_kesalahan.IdKategoriKesalahan, tbl_munaqosah_kategori_kesalahan.NamaKategoriKesalahan, tbl_munaqosah_kategori_kesalahan.NilaiMin, tbl_munaqosah_kategori_kesalahan.NilaiMax, tbl_kategori_materi.NamaKategoriMateri')
                    ->join('tbl_kategori_materi', 'tbl_kategori_materi.IdKategoriMateri = tbl_munaqosah_kategori_kesalahan.IdKategoriMateri', 'left')
                    ->whereIn('tbl_kategori_materi.NamaKategoriMateri', $kategoriNames)
                    ->where('tbl_munaqosah_kategori_kesalahan.Status', 'Aktif')
                    ->orderBy('tbl_kategori_materi.NamaKategoriMateri', 'ASC')
                    ->orderBy('tbl_munaqosah_kategori_kesalahan.IdKategoriKesalahan', 'ASC')
                    ->findAll();

                foreach ($errorCategoryRows as $row) {
                    $kategoriName = $row['NamaKategoriMateri'] ?? null;
                    $idKesalahan = $row['IdKategoriKesalahan'] ?? null;
                    $namaKesalahan = $row['NamaKategoriKesalahan'] ?? null;
                    $nilaiMin = isset($row['NilaiMin']) ? (int)$row['NilaiMin'] : null;
                    $nilaiMax = isset($row['NilaiMax']) ? (int)$row['NilaiMax'] : null;

                    if (!$kategoriName || !$namaKesalahan || !$idKesalahan) {
                        continue;
                    }

                    if (!isset($errorCategoriesByKategori[$kategoriName])) {
                        $errorCategoriesByKategori[$kategoriName] = [];
                    }

                    // Cek apakah kategori kesalahan dengan id yang sama sudah ada
                    $exists = false;
                    foreach ($errorCategoriesByKategori[$kategoriName] as $existing) {
                        if (is_array($existing) && $existing['id'] === $idKesalahan) {
                            $exists = true;
                            break;
                        } elseif (is_string($existing)) {
                            // Skip untuk format lama
                            continue;
                        }
                    }

                    if (!$exists) {
                        // Simpan sebagai object dengan id, nama, nilaiMin, dan nilaiMax
                        $errorCategoriesByKategori[$kategoriName][] = [
                            'id' => $idKesalahan,
                            'nama' => $namaKesalahan,
                            'nilaiMin' => $nilaiMin,
                            'nilaiMax' => $nilaiMax
                        ];
                    }
                }

                // Pastikan semua array sudah di-index ulang
                foreach ($errorCategoriesByKategori as $kategori => $daftarKesalahan) {
                    $errorCategoriesByKategori[$kategori] = array_values($daftarKesalahan);
                }
            }

            // Cek apakah nilai sudah ada untuk peserta ini
            $existingNilai = $this->nilaiMunaqosahModel->where('NoPeserta', $noPeserta)
                ->where('IdTahunAjaran', $IdTahunAjaran)
                ->where('IdJuri', $juriData['IdJuri'])
                ->where('TypeUjian', $TypeUjian)
                ->findAll();

            $nilaiExists = !empty($existingNilai);

            // === VALIDASI ROOM SYSTEM ===
            $idGrupMateriUjian = $juriData['IdGrupMateriUjian'];
            $currentJuriRoom = $juriData['RoomId'] ?? null;

            // Cek apakah room validation aktif untuk grup materi ini
            $configIdTpq = $idTpq ?? 'default';
            $enableRoomValidation = $this->munaqosahKonfigurasiModel->getSetting(
                $configIdTpq,
                'EnableRoomValidation_' . $idGrupMateriUjian
            );

            $roomValidationInfo = [
                'enabled' => false,
                'currentRoom' => $currentJuriRoom,
                'existingRoom' => null,
                'juriCount' => 0,
                'maxJuri' => 2,
                'canProceed' => true,
                'message' => null
            ];

            if ($enableRoomValidation && !$nilaiExists) {
                $roomValidationInfo['enabled'] = true;

                // Cek apakah peserta sudah di-test di room lain untuk grup materi ini
                $existingRoom = $this->nilaiMunaqosahModel->getPesertaRoomByGrupMateri(
                    $noPeserta,
                    $idGrupMateriUjian,
                    $IdTahunAjaran,
                    $TypeUjian
                );

                if ($existingRoom && !empty($existingRoom['RoomId'])) {
                    $roomValidationInfo['existingRoom'] = $existingRoom['RoomId'];

                    // Jika room berbeda, tidak bisa proceed
                    if ($currentJuriRoom && $existingRoom['RoomId'] !== $currentJuriRoom) {
                        return $this->response->setJSON([
                            'success' => false,
                            'status' => 'ROOM_VALIDATION_ERROR',
                            'code' => 'DIFFERENT_ROOM',
                            'message' => 'Peserta sudah diuji di room lain',
                            'details' => "Peserta {$noPeserta} sudah diuji di room {$existingRoom['RoomId']}. Tidak bisa diuji di room {$currentJuriRoom}.",
                            'roomInfo' => [
                                'existingRoom' => $existingRoom['RoomId'],
                                'currentRoom' => $currentJuriRoom
                            ]
                        ]);
                    }
                }

                // Cek maksimal juri per room untuk grup materi ini
                $maxJuriPerRoom = $this->munaqosahKonfigurasiModel->getSettingAsInt(
                    $configIdTpq,
                    'MaxJuriPerRoom_' . $idGrupMateriUjian,
                    2 // default 2 juri
                );

                $currentJuriCount = $this->nilaiMunaqosahModel->countJuriByPesertaGrupMateri(
                    $noPeserta,
                    $idGrupMateriUjian,
                    $IdTahunAjaran,
                    $TypeUjian
                );

                $roomValidationInfo['juriCount'] = $currentJuriCount;
                $roomValidationInfo['maxJuri'] = $maxJuriPerRoom;

                if ($currentJuriCount >= $maxJuriPerRoom) {
                    $settingKey = 'MaxJuriPerRoom_' . $idGrupMateriUjian;
                    return $this->response->setJSON([
                        'success' => false,
                        'status' => 'ROOM_VALIDATION_ERROR',
                        'code' => 'MAX_JURI_EXCEEDED',
                        'message' => 'Maksimal juri sudah tercapai',
                        'details' => "Peserta {$noPeserta} sudah dinilai oleh {$currentJuriCount} juri (maksimal {$maxJuriPerRoom}).\nSettingKey: {$settingKey} = {$maxJuriPerRoom}",
                        'roomInfo' => [
                            'currentCount' => $currentJuriCount,
                            'maxCount' => $maxJuriPerRoom
                        ]
                    ]);
                }

                // Get list of juri who already scored
                $juriList = $this->nilaiMunaqosahModel->getJuriByPesertaGrupMateri(
                    $noPeserta,
                    $idGrupMateriUjian,
                    $IdTahunAjaran,
                    $TypeUjian
                );

                $roomValidationInfo['juriList'] = $juriList;
                $roomValidationInfo['message'] = "Peserta ini sudah dinilai oleh {$currentJuriCount} dari {$maxJuriPerRoom} juri di room " . ($existingRoom['RoomId'] ?? $currentJuriRoom);
            }

            // Siapkan data response
            $responseData = [
                'peserta' => [
                    'NoPeserta' => $registrasi['NoPeserta'],
                    'IdSantri' => $registrasi['IdSantri'],
                    'IdTpq' => $registrasi['IdTpq'],
                    'NamaSantri' => $santriData['NamaSantri'],
                    'NamaTpq' => $santriData['IdTpq'],
                    'NamaKelas' => $santriData['IdKelas']
                ],
                'juri' => [
                    'IdJuri' => $juriData['IdJuri'],
                    'UsernameJuri' => $juriData['UsernameJuri'],
                    'IdGrupMateriUjian' => $juriData['IdGrupMateriUjian'],
                    'RoomId' => $currentJuriRoom,
                    'NamaMateriGrup' => $grupMateri['NamaMateriGrup']
                ],
                'materi' => $transformedMateriData,
                'error_categories' => $errorCategoriesByKategori,
                'nilaiExists' => $nilaiExists,
                'existingNilai' => $existingNilai,
                'roomValidation' => $roomValidationInfo
            ];

            return $this->response->setJSON([
                'success' => true,
                'status' => 'SUCCESS',
                'code' => 'PESERTA_FOUND',
                'message' => 'Data peserta ditemukan',
                'data' => $responseData
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in cekPeserta: ' . $e->getMessage());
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
     * Simpan nilai juri
     */
    public function simpanNilaiJuri()
    {
        try {
            $NoPeserta = $this->request->getPost('NoPeserta');
            $IdSantri = $this->request->getPost('IdSantri');
            $IdTpq = $this->request->getPost('IdTpq');
            $IdTahunAjaran = $this->request->getPost('IdTahunAjaran');
            $IdJuri = $this->request->getPost('IdJuri');
            $TypeUjian = $this->request->getPost('TypeUjian');
            $isEditMode = $this->request->getPost('isEditMode') === 'true';
            $nilaiData = $this->request->getPost('nilai');
            $catatanData = $this->request->getPost('catatan') ?? [];

            // Validasi parameter wajib
            if (empty($NoPeserta)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'MISSING_NO_PESERTA',
                    'message' => 'Nomor peserta tidak boleh kosong',
                    'details' => 'Parameter NoPeserta harus diisi'
                ]);
            }

            if (empty($IdSantri)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'MISSING_ID_SANTRI',
                    'message' => 'ID Santri tidak boleh kosong',
                    'details' => 'Parameter IdSantri harus diisi'
                ]);
            }

            if (empty($IdTahunAjaran)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'MISSING_TAHUN_AJARAN',
                    'message' => 'Tahun ajaran tidak boleh kosong',
                    'details' => 'Parameter IdTahunAjaran harus diisi'
                ]);
            }

            if (empty($IdJuri)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'MISSING_ID_JURI',
                    'message' => 'ID Juri tidak boleh kosong',
                    'details' => 'Parameter IdJuri harus diisi'
                ]);
            }

            if (empty($nilaiData) || !is_array($nilaiData)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'MISSING_NILAI_DATA',
                    'message' => 'Data nilai tidak boleh kosong',
                    'details' => 'Parameter nilai harus berupa array dan tidak boleh kosong'
                ]);
            }

            // Validasi nilai
            foreach ($nilaiData as $idMateri => $nilai) {
                // Validasi format nilai
                if (!is_numeric($nilai)) {
                    return $this->response->setJSON([
                        'success' => false,
                        'status' => 'VALIDATION_ERROR',
                        'code' => 'INVALID_NILAI_FORMAT',
                        'message' => 'Format nilai tidak valid',
                        'details' => 'Nilai untuk materi ' . $idMateri . ' harus berupa angka'
                    ]);
                }

                $nilai = floatval($nilai);
                if ($nilai < 10 || $nilai > 99) {
                    return $this->response->setJSON([
                        'success' => false,
                        'status' => 'VALIDATION_ERROR',
                        'code' => 'NILAI_OUT_OF_RANGE',
                        'message' => 'Nilai di luar range yang diizinkan',
                        'details' => 'Nilai untuk materi ' . $idMateri . ' harus dalam range 10-99, nilai yang dimasukkan: ' . $nilai
                    ]);
                }
            }

            // Ambil data materi dari registrasi peserta untuk validasi
            $materiList = $this->munaqosahRegistrasiUjiModel->getMateriByNoPeserta($NoPeserta);

            if (empty($materiList)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'DATA_NOT_FOUND',
                    'code' => 'MATERI_NOT_FOUND',
                    'message' => 'Data materi tidak ditemukan',
                    'details' => 'Peserta ' . $NoPeserta . ' tidak memiliki materi yang terdaftar'
                ]);
            }

            $materiMap = [];
            foreach ($materiList as $materi) {
                $materiMap[$materi['IdMateri']] = $materi;
            }

            // Validasi apakah semua materi yang diminta ada dalam registrasi peserta
            $missingMateri = [];
            foreach (array_keys($nilaiData) as $idMateri) {
                if (!isset($materiMap[$idMateri])) {
                    $missingMateri[] = $idMateri;
                }
            }

            if (!empty($missingMateri)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'DATA_NOT_FOUND',
                    'code' => 'MATERI_MISSING',
                    'message' => 'Beberapa materi tidak ditemukan',
                    'details' => 'Materi dengan ID: ' . implode(', ', $missingMateri) . ' tidak terdaftar untuk peserta ' . $NoPeserta
                ]);
            }

            $this->db->transStart();

            if ($isEditMode) {
                // Mode edit: update nilai yang sudah ada
                foreach ($nilaiData as $idMateri => $nilai) {
                    if (isset($materiMap[$idMateri])) {
                        $materi = $materiMap[$idMateri];

                        $updateData = [
                            'Nilai' => floatval($nilai)
                        ];

                        // Tambahkan catatan jika ada
                        if (isset($catatanData[$idMateri]) && !empty($catatanData[$idMateri])) {
                            $updateData['Catatan'] = $catatanData[$idMateri];
                        }

                        $this->nilaiMunaqosahModel->where('NoPeserta', $NoPeserta)
                            ->where('IdTahunAjaran', $IdTahunAjaran)
                            ->where('IdJuri', $IdJuri)
                            ->where('TypeUjian', $TypeUjian)
                            ->where('IdMateri', $idMateri)
                            ->set($updateData)
                            ->update();
                    }
                }
            } else {
                // Mode baru: insert nilai baru

                // Ambil data juri untuk mendapatkan RoomId
                $juriData = $this->munaqosahJuriModel->getJuriByIdJuri($IdJuri);
                $currentJuriRoom = $juriData['RoomId'] ?? null;

                // === VALIDASI ROOM SEBELUM INSERT ===
                $idGrupMateriUjian = $juriData['IdGrupMateriUjian'];

                if ($idGrupMateriUjian) {
                    // Ambil IdTpq dari data juri, jika tidak ada gunakan default
                    $juriIdTpq = $juriData['IdTpq'] ?? null;
                    $configIdTpq = (!empty($juriIdTpq) && $juriIdTpq != 0) ? (string)$juriIdTpq : 'default';

                    // Cek apakah room validation aktif untuk grup materi ini
                    $enableRoomValidation = $this->munaqosahKonfigurasiModel->getSetting(
                        $configIdTpq,
                        'EnableRoomValidation_' . $idGrupMateriUjian
                    );

                    if ($enableRoomValidation) {
                        // Cek apakah peserta sudah di-test di room lain untuk grup materi ini
                        $existingRoom = $this->nilaiMunaqosahModel->getPesertaRoomByGrupMateri(
                            $NoPeserta,
                            $idGrupMateriUjian,
                            $IdTahunAjaran,
                            $TypeUjian
                        );

                        if ($existingRoom && !empty($existingRoom['RoomId'])) {
                            // Jika room berbeda, tidak bisa proceed
                            if ($currentJuriRoom && $existingRoom['RoomId'] !== $currentJuriRoom) {
                                return $this->response->setJSON([
                                    'success' => false,
                                    'status' => 'ROOM_VALIDATION_ERROR',
                                    'code' => 'DIFFERENT_ROOM',
                                    'message' => 'Peserta sudah diuji di room lain',
                                    'details' => "Peserta {$NoPeserta} sudah diuji di room {$existingRoom['RoomId']}. Tidak bisa diuji di room {$currentJuriRoom}."
                                ]);
                            }
                        }

                        // Cek maksimal juri per room untuk grup materi ini
                        // $configIdTpq sudah didefinisikan di atas (baris 1472) dengan pengecekan IdTpq dari juri
                        $maxJuriPerRoom = $this->munaqosahKonfigurasiModel->getSettingAsInt(
                            $configIdTpq,
                            'MaxJuriPerRoom_' . $idGrupMateriUjian,
                            2 // default 2 juri
                        );

                        $currentJuriCount = $this->nilaiMunaqosahModel->countJuriByPesertaGrupMateri(
                            $NoPeserta,
                            $idGrupMateriUjian,
                            $IdTahunAjaran,
                            $TypeUjian
                        );

                        if ($currentJuriCount >= $maxJuriPerRoom) {
                            $settingKey = 'MaxJuriPerRoom_' . $idGrupMateriUjian;
                            return $this->response->setJSON([
                                'success' => false,
                                'status' => 'ROOM_VALIDATION_ERROR',
                                'code' => 'MAX_JURI_EXCEEDED',
                                'message' => 'Maksimal juri sudah tercapai',
                                'details' => "Peserta {$NoPeserta} sudah dinilai oleh {$currentJuriCount} juri (maksimal {$maxJuriPerRoom}).\nSettingKey: {$settingKey} = {$maxJuriPerRoom}"
                            ]);
                        }

                        // Cek apakah juri ini sudah pernah menilai peserta ini
                        $alreadyScored = $this->nilaiMunaqosahModel->checkJuriAlreadyScored(
                            $NoPeserta,
                            $IdJuri,
                            $idGrupMateriUjian,
                            $IdTahunAjaran,
                            $TypeUjian
                        );

                        if ($alreadyScored) {
                            return $this->response->setJSON([
                                'success' => false,
                                'status' => 'VALIDATION_ERROR',
                                'code' => 'ALREADY_SCORED',
                                'message' => 'Juri sudah menilai peserta ini',
                                'details' => "Juri {$IdJuri} sudah menilai peserta {$NoPeserta} sebelumnya."
                            ]);
                        }
                    }
                }

                $nilaiRecords = [];
                foreach ($nilaiData as $idMateri => $nilai) {
                    if (isset($materiMap[$idMateri])) {
                        $materi = $materiMap[$idMateri];

                        $catatan = '';
                        if (isset($catatanData[$idMateri]) && !empty($catatanData[$idMateri])) {
                            $catatan = $catatanData[$idMateri];
                        }

                        $nilaiRecords[] = [
                            'NoPeserta' => $NoPeserta,
                            'IdSantri' => $IdSantri,
                            'IdTpq' => $IdTpq,
                            'IdTahunAjaran' => $IdTahunAjaran,
                            'IdJuri' => $IdJuri,
                            'IdMateri' => $idMateri,
                            'IdGrupMateriUjian' => $materi['IdGrupMateriUjian'],
                            'RoomId' => $currentJuriRoom, // Tambahkan RoomId
                            'IdKategoriMateri' => $materi['IdKategoriMateri'] ?? null,
                            'TypeUjian' => $TypeUjian,
                            'Nilai' => floatval($nilai),
                            'Catatan' => $catatan
                        ];
                    }
                }

                if (!empty($nilaiRecords)) {
                    $this->nilaiMunaqosahModel->insertBatch($nilaiRecords);
                }
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'DATABASE_ERROR',
                    'code' => 'TRANSACTION_FAILED',
                    'message' => 'Gagal menyimpan data nilai',
                    'details' => 'Transaksi database gagal, data tidak tersimpan'
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'status' => 'SUCCESS',
                'code' => $isEditMode ? 'NILAI_UPDATED' : 'NILAI_SAVED',
                'message' => $isEditMode ? 'Nilai berhasil diperbarui' : 'Nilai berhasil disimpan',
                'details' => 'Data nilai telah ' . ($isEditMode ? 'diperbarui' : 'disimpan') . ' dengan sukses'
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in simpanNilaiJuri: ' . $e->getMessage());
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
     * Verify admin credentials for editing nilai
     */
    public function verifyAdminCredentials()
    {
        try {
            $username = $this->request->getPost('username');
            $password = $this->request->getPost('password');

            // Validasi parameter input
            if (empty($username)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'MISSING_USERNAME',
                    'message' => 'Username tidak boleh kosong',
                    'details' => 'Parameter username harus diisi'
                ]);
            }

            if (empty($password)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'MISSING_PASSWORD',
                    'message' => 'Password tidak boleh kosong',
                    'details' => 'Parameter password harus diisi'
                ]);
            }

            // Validasi format username
            if (strlen($username) < 3) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'INVALID_USERNAME_LENGTH',
                    'message' => 'Username terlalu pendek',
                    'details' => 'Username harus minimal 3 karakter'
                ]);
            }

            // Cek apakah user ada di database
            $userModel = new \App\Models\UserModel();
            $user = $userModel->where('username', $username)->first();

            if (!$user) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'AUTHENTICATION_ERROR',
                    'code' => 'USER_NOT_FOUND',
                    'message' => 'Username tidak ditemukan',
                    'details' => 'User dengan username ' . $username . ' tidak ditemukan di database'
                ]);
            }

            // Cek apakah user aktif
            if (!$user['active']) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'AUTHENTICATION_ERROR',
                    'code' => 'USER_INACTIVE',
                    'message' => 'User tidak aktif',
                    'details' => 'User dengan username ' . $username . ' tidak aktif'
                ]);
            }

            // Cek apakah user adalah admin (IdTpq = 0 atau null)
            if (!empty($user['IdTpq']) && $user['IdTpq'] != 0) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'AUTHORIZATION_ERROR',
                    'code' => 'NOT_ADMIN',
                    'message' => 'Hanya admin yang dapat mengedit nilai',
                    'details' => 'User dengan username ' . $username . ' bukan admin (IdTpq: ' . $user['IdTpq'] . ')'
                ]);
            }

            // Verify password
            if (!Password::verify($password, $user['password_hash'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'AUTHENTICATION_ERROR',
                    'code' => 'INVALID_PASSWORD',
                    'message' => 'Password tidak sesuai',
                    'details' => 'Password yang dimasukkan tidak sesuai dengan password user'
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'status' => 'SUCCESS',
                'code' => 'ADMIN_VERIFIED',
                'message' => 'Kredensial admin valid',
                'details' => 'Admin dengan username ' . $username . ' berhasil diverifikasi'
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in verifyAdminCredentials: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'status' => 'SYSTEM_ERROR',
                'code' => 'INTERNAL_ERROR',
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ]);
        }
    }

    // ==================== ANTRIAN MUNAQOSAH ====================

    /**
     * Function untuk menampilkan halaman antrian munaqosah
     * Menampilkan daftar peserta dalam antrian beserta statistik dan status ruangan
     * 
     * @return view Halaman list antrian munaqosah
     */
    public function antrian()
    {
        // ============================================
        // STEP 1: INISIALISASI PARAMETER DASAR
        // ============================================
        // Ambil tahun ajaran saat ini sebagai default
        $currentTahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();

        // Ambil parameter filter dari URL (GET), jika tidak ada gunakan default
        $selectedTahun = $this->request->getGet('tahun') ?? $currentTahunAjaran;
        $selectedType = $this->request->getGet('type') ?? 'pra-munaqosah'; // Default: pra-munaqosah
        $selectedGroup = $this->request->getGet('group'); // Grup materi ujian yang dipilih

        // ============================================
        // STEP 2: PENANGANAN SESSION DAN ROLE USER
        // ============================================
        // Ambil IdTpq dari session (untuk admin TPQ)
        $sessionIdTpq = session()->get('IdTpq');
        $selectedTpq = $this->request->getGet('tpq'); // Ambil dari parameter URL jika ada

        // Cek apakah user adalah Panitia
        $isPanitia = in_groups('Panitia');
        $isPanitiaTpq = false;
        $isPanitiaUmum = false;

        // Jika user adalah Panitia, ambil IdTpq dari username
        if ($isPanitia) {
            $usernamePanitia = user()->username;
            $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

            // Jika panitia memiliki IdTpq (bukan 0), maka hanya melihat Pra-munaqosah
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                $selectedType = 'pra-munaqosah';
                $selectedTpq = $idTpqPanitia;
                $selectedTahun = $currentTahunAjaran;
                $isPanitiaTpq = true;
            } else {
                // Panitia umum (IdTpq = 0), melihat Munaqosah
                $selectedType = 'munaqosah';
                $selectedTpq = 0;
                $selectedTahun = $currentTahunAjaran;
                $isPanitiaUmum = true;
            }
        } elseif (!empty($sessionIdTpq)) {
            // Jika user login sebagai admin TPQ (ada IdTpq di session)
            // Set IdTpq dari session jika belum ada filter dari URL
            if (empty($selectedTpq)) {
                $selectedTpq = $sessionIdTpq;
            }
            // Admin TPQ hanya bisa melihat pra-munaqosah
            $selectedType = 'pra-munaqosah';
            // Admin TPQ hanya bisa melihat tahun ajaran saat ini
            $selectedTahun = $currentTahunAjaran;
        } else {
            // Admin super: ambil semua parameter dari URL GET (bisa filter semua)
            $selectedType = $this->request->getGet('type') ?? 'pra-munaqosah';
            $selectedTahun = $this->request->getGet('tahun') ?? $currentTahunAjaran;
        }

        // ============================================
        // STEP 3: PENGAMBILAN DATA MASTER (TPQ LIST)
        // ============================================
        // Get list TPQ untuk dropdown filter (jika admin super atau panitia umum)
        $tpqList = [];
        if (empty($sessionIdTpq) && !$isPanitiaTpq) {
            // Jika admin super (tidak ada IdTpq di session), tampilkan semua TPQ
            $tpqList = $this->tpqModel->GetData();
        } else {
            // Jika admin TPQ atau panitia TPQ tertentu, hanya tampilkan TPQ yang sesuai
            if ($isPanitiaTpq) {
                $tpqList = $this->tpqModel->GetData($selectedTpq);
            } else {
                $tpqList = $this->tpqModel->GetData($sessionIdTpq);
            }
            // Pastikan hasilnya dalam format array
            if (!empty($tpqList) && !is_array($tpqList)) {
                $tpqList = [$tpqList];
            }
        }

        // ============================================
        // STEP 4: PENGAMBILAN DATA GRUP MATERI
        // ============================================
        // Ambil daftar grup materi ujian yang aktif
        $grupList = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();

        // Jika belum ada grup yang dipilih, gunakan grup pertama sebagai default
        if (!$selectedGroup && !empty($grupList)) {
            $selectedGroup = $grupList[0]['IdGrupMateriUjian'];
        }

        // ============================================
        // STEP 5: DEFINISI OPSI TYPE UJIAN
        // ============================================
        // Definisikan opsi type ujian untuk dropdown
        $typeOptions = [
            'pra-munaqosah' => 'Pra Munaqosah',
            'munaqosah' => 'Munaqosah'
        ];

        // ============================================
        // STEP 6: PEMBUATAN FILTER UNTUK QUERY DATA
        // ============================================
        // Siapkan array filter untuk query data antrian
        $filters = [
            'IdTahunAjaran' => $selectedTahun,
            'IdGrupMateriUjian' => $selectedGroup,
            'TypeUjian' => $selectedType,
        ];

        // Tambahkan filter IdTpq jika ada (untuk filter per TPQ)
        if (!empty($selectedTpq)) {
            $filters['IdTpq'] = $selectedTpq;
        }

        // ============================================
        // STEP 7: PENGAMBILAN DATA ANTRIAN
        // ============================================
        // Ambil data antrian dengan detail lengkap berdasarkan filter
        $queue = $this->antrianMunaqosahModel->getQueueWithDetails($filters);

        // Sort queue dengan prioritas waktu (Pagi/Siang)
        // Prioritas: Status -> PrioritasWaktu (Pagi=1, Siang=2) -> created_at
        $queue = $this->antrianMunaqosahModel->sortQueueByTimePriority($queue, $selectedTahun, $selectedType);

        // Ambil jumlah peserta per status (untuk statistik)
        $statusCounts = $this->antrianMunaqosahModel->getStatusCounts($filters);

        // ============================================
        // STEP 8: PERHITUNGAN STATISTIK ANTRIAN
        // ============================================
        // Hitung total peserta dari semua status
        $totalPeserta = array_sum($statusCounts);

        // Hitung jumlah peserta per status:
        // Status 2 = Selesai
        $totalSelesai = $statusCounts[2] ?? 0;
        // Status 1 = Sedang proses
        $totalProses = $statusCounts[1] ?? 0;
        // Status 0 = Menunggu
        $totalMenunggu = $statusCounts[0] ?? 0;

        // Hitung total antrian aktif (total peserta dikurangi yang selesai)
        $totalAntrianAktif = max($totalPeserta - $totalSelesai, 0);

        // Hitung persentase progress (peserta selesai / total peserta * 100)
        $progressPersentase = $totalPeserta > 0 ? round(($totalSelesai / $totalPeserta) * 100) : 0;

        // ============================================
        // STEP 9: INISIALISASI VARIABEL RUANGAN
        // ============================================
        // Inisialisasi array untuk menyimpan data ruangan
        $rooms = [];
        $availableRooms = []; // Ruangan yang masih tersedia (belum penuh)

        // ============================================
        // STEP 10: PENGELOLAAN RUANGAN DAN KAPASITAS
        // ============================================
        // Proses hanya dilakukan jika ada grup materi yang dipilih
        if ($selectedGroup) {
            // STEP 10.1: Ambil kapasitas maksimal ruangan dari konfigurasi
            // Gunakan IdTpq yang dipilih, atau '0' jika tidak ada (untuk konfigurasi global)
            $configIdTpq = $selectedTpq ?? '0';
            $settingKey = 'KapasitasRuanganMaksimal_' . $selectedGroup;

            // Ambil setting kapasitas dari konfigurasi (default: 1 jika tidak ada)
            $kapasitasMaksimal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, $settingKey, 1);

            // Pastikan kapasitas minimal 1 (validasi)
            if ($kapasitasMaksimal <= 0) {
                $kapasitasMaksimal = 1;
            }

            // STEP 10.2: Ambil daftar ruangan berdasarkan grup, type, dan TPQ
            $roomRows = $this->munaqosahJuriModel->getRoomsByGrupAndType($selectedGroup, $selectedType, $selectedTpq);
            $roomStatuses = [];

            // STEP 10.3: Inisialisasi status untuk setiap ruangan
            // Loop melalui setiap ruangan yang ditemukan
            foreach ($roomRows as $roomRow) {
                $roomId = $roomRow['RoomId'];
                // Buat struktur data status ruangan dengan nilai default
                $roomStatuses[$roomId] = [
                    'RoomId' => $roomId,
                    'occupied' => false, // Belum terisi
                    'participant_count' => 0, // Jumlah peserta: 0
                    'participants' => [], // Array kosong untuk data peserta
                    'max_capacity' => $kapasitasMaksimal, // Kapasitas maksimal
                    'is_full' => false, // Belum penuh
                ];
            }

            // STEP 10.4: Hitung jumlah peserta per ruangan dari data antrian
            // Loop melalui setiap peserta dalam antrian
            foreach ($queue as $row) {
                // Hanya proses peserta yang:
                // - Status = 1 (sedang ujian/proses)
                // - Memiliki RoomId (sudah ditentukan ruangannya)
                if ((int) ($row['Status'] ?? 0) === 1 && !empty($row['RoomId'])) {
                    $roomId = $row['RoomId'];

                    // Jika ruangan belum ada di array roomStatuses, buat baru
                    if (!isset($roomStatuses[$roomId])) {
                        $roomStatuses[$roomId] = [
                            'RoomId' => $roomId,
                            'occupied' => false,
                            'participant_count' => 0,
                            'participants' => [],
                            'max_capacity' => $kapasitasMaksimal,
                            'is_full' => false,
                        ];
                    }

                    // Update statistik ruangan:
                    // - Tambah jumlah peserta
                    $roomStatuses[$roomId]['participant_count']++;
                    // - Tambahkan data peserta ke array
                    $roomStatuses[$roomId]['participants'][] = $row;
                    // - Tandai ruangan sudah terisi
                    $roomStatuses[$roomId]['occupied'] = true;

                    // STEP 10.5: Cek apakah ruangan sudah penuh
                    // Tandai ruangan penuh jika jumlah peserta mencapai kapasitas maksimal
                    if ($roomStatuses[$roomId]['participant_count'] >= $kapasitasMaksimal) {
                        $roomStatuses[$roomId]['is_full'] = true;
                    }
                }
            }

            // STEP 10.6: Konversi array roomStatuses menjadi indexed array
            // (menghilangkan key berdasarkan RoomId)
            $rooms = array_values($roomStatuses);

            // STEP 10.7: Identifikasi ruangan yang masih tersedia
            // Loop melalui setiap ruangan untuk mencari yang belum penuh
            foreach ($roomStatuses as $roomStatus) {
                // Ruangan tersedia jika belum penuh (is_full = false)
                if (!$roomStatus['is_full']) {
                    $availableRooms[] = $roomStatus['RoomId'];
                }
            }
        }

        // ============================================
        // STEP 11: PENYUSUNAN DATA UNTUK VIEW
        // ============================================
        // Siapkan array data yang akan dikirim ke view
        $data = [
            'page_title' => 'Data Antrian Munaqosah',
            'queue' => $queue, // Data antrian peserta
            'groups' => $grupList, // Daftar grup materi untuk dropdown
            'selected_group' => $selectedGroup, // Grup materi yang dipilih
            'types' => $typeOptions, // Opsi type ujian untuk dropdown
            'selected_type' => $selectedType, // Type ujian yang dipilih
            'selected_tahun' => $selectedTahun, // Tahun ajaran yang dipilih
            'selected_tpq' => $selectedTpq ?? '', // TPQ yang dipilih
            'tpq_list' => $tpqList, // Daftar TPQ untuk dropdown
            'session_id_tpq' => $sessionIdTpq ?? '', // IdTpq dari session
            'current_tahun' => $currentTahunAjaran, // Tahun ajaran saat ini
            'rooms' => $rooms, // Data ruangan beserta status
            'available_rooms' => $availableRooms, // Daftar ruangan yang masih tersedia
            'is_panitia_tpq' => $isPanitiaTpq, // Flag apakah panitia dengan IdTpq
            'is_panitia_umum' => $isPanitiaUmum, // Flag apakah panitia umum
            'statistics' => [
                'total' => $totalPeserta, // Total peserta
                'completed' => $totalSelesai, // Peserta selesai
                'waiting' => $totalMenunggu, // Peserta menunggu
                'in_progress' => $totalProses, // Peserta sedang proses
                'queueing' => $totalAntrianAktif, // Total antrian aktif
                'progress' => $progressPersentase, // Persentase progress
            ],
        ];

        // ============================================
        // STEP 12: RETURN VIEW
        // ============================================
        // Kembalikan view dengan data yang sudah disiapkan
        return view('backend/Munaqosah/listAntrian', $data);
    }

    /**
     * AJAX endpoint untuk mendapatkan data antrian (tanpa reload halaman)
     */
    public function getAntrianAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        $currentTahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();
        $selectedTahun = $this->request->getGet('tahun') ?? $currentTahunAjaran;
        $selectedType = $this->request->getGet('type') ?? 'pra-munaqosah';
        $selectedGroup = $this->request->getGet('group');
        $selectedTpq = $this->request->getGet('tpq');

        // Ambil IdTpq dari session (untuk admin TPQ)
        $sessionIdTpq = session()->get('IdTpq');
        $isPanitia = in_groups('Panitia');
        $isPanitiaTpq = false;
        $isPanitiaUmum = false;

        // Jika user adalah Panitia, ambil IdTpq dari username
        if ($isPanitia) {
            $usernamePanitia = user()->username;
            $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

            if ($idTpqPanitia && $idTpqPanitia != 0) {
                $selectedType = 'pra-munaqosah';
                $selectedTpq = $idTpqPanitia;
                $selectedTahun = $currentTahunAjaran;
                $isPanitiaTpq = true;
            } else {
                $selectedType = 'munaqosah';
                $selectedTpq = 0;
                $selectedTahun = $currentTahunAjaran;
                $isPanitiaUmum = true;
            }
        } elseif (!empty($sessionIdTpq)) {
            if (empty($selectedTpq)) {
                $selectedTpq = $sessionIdTpq;
            }
            $selectedType = 'pra-munaqosah';
            $selectedTahun = $currentTahunAjaran;
        }

        $grupList = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();

        if (!$selectedGroup && !empty($grupList)) {
            $selectedGroup = $grupList[0]['IdGrupMateriUjian'];
        }

        $filters = [
            'IdTahunAjaran' => $selectedTahun,
            'IdGrupMateriUjian' => $selectedGroup,
            'TypeUjian' => $selectedType,
        ];

        if (!empty($selectedTpq)) {
            $filters['IdTpq'] = $selectedTpq;
        }

        $queue = $this->antrianMunaqosahModel->getQueueWithDetails($filters);
        $queue = $this->antrianMunaqosahModel->sortQueueByTimePriority($queue, $selectedTahun, $selectedType);

        $statusCounts = $this->antrianMunaqosahModel->getStatusCounts($filters);

        $totalPeserta = array_sum($statusCounts);
        $totalSelesai = $statusCounts[2] ?? 0;
        $totalProses = $statusCounts[1] ?? 0;
        $totalMenunggu = $statusCounts[0] ?? 0;
        $totalAntrianAktif = max($totalPeserta - $totalSelesai, 0);
        $progressPersentase = $totalPeserta > 0 ? round(($totalSelesai / $totalPeserta) * 100) : 0;

        $rooms = [];
        $availableRooms = [];

        if ($selectedGroup) {
            $configIdTpq = $selectedTpq ?? '0';
            $settingKey = 'KapasitasRuanganMaksimal_' . $selectedGroup;
            $kapasitasMaksimal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, $settingKey, 1);
            if ($kapasitasMaksimal <= 0) {
                $kapasitasMaksimal = 1;
            }

            $roomRows = $this->munaqosahJuriModel->getRoomsByGrupAndType($selectedGroup, $selectedType, $selectedTpq);
            $roomStatuses = [];

            foreach ($roomRows as $roomRow) {
                $roomId = $roomRow['RoomId'];
                $roomStatuses[$roomId] = [
                    'RoomId' => $roomId,
                    'occupied' => false,
                    'participant_count' => 0,
                    'participants' => [],
                    'max_capacity' => $kapasitasMaksimal,
                    'is_full' => false,
                ];
            }

            foreach ($queue as $row) {
                if ((int) ($row['Status'] ?? 0) === 1 && !empty($row['RoomId'])) {
                    $roomId = $row['RoomId'];
                    if (!isset($roomStatuses[$roomId])) {
                        $roomStatuses[$roomId] = [
                            'RoomId' => $roomId,
                            'occupied' => false,
                            'participant_count' => 0,
                            'participants' => [],
                            'max_capacity' => $kapasitasMaksimal,
                            'is_full' => false,
                        ];
                    }

                    $roomStatuses[$roomId]['participant_count']++;
                    $roomStatuses[$roomId]['participants'][] = [
                        'id' => $row['id'] ?? null,
                        'NoPeserta' => $row['NoPeserta'],
                        'NamaSantri' => $row['NamaSantri'] ?? '-',
                    ];
                    $roomStatuses[$roomId]['occupied'] = true;

                    if ($roomStatuses[$roomId]['participant_count'] >= $kapasitasMaksimal) {
                        $roomStatuses[$roomId]['is_full'] = true;
                    }
                }
            }

            $rooms = array_values($roomStatuses);

            foreach ($roomStatuses as $roomStatus) {
                if (!$roomStatus['is_full']) {
                    $availableRooms[] = $roomStatus['RoomId'];
                }
            }
        }

        // Format queue untuk response
        $formattedQueue = [];
        $totalRooms = count($rooms);
        $currentWaitingOrder = 0;

        // Kumpulkan semua unique GroupPeserta dari data queue
        $uniqueGroups = [];
        foreach ($queue as $q) {
            $group = $q['GroupPeserta'] ?? 'Group 1';
            if (!in_array($group, $uniqueGroups)) {
                $uniqueGroups[] = $group;
            }
        }
        sort($uniqueGroups);

        // Array warna Bootstrap yang bisa diulang
        $baseColors = ['badge-primary', 'badge-success', 'badge-warning', 'badge-danger', 'badge-info', 'badge-dark', 'badge-secondary'];

        // Buat mapping warna dinamis untuk setiap group
        $groupColorMap = [];
        foreach ($uniqueGroups as $index => $group) {
            $colorIndex = $index % count($baseColors);
            $groupColorMap[$group] = $baseColors[$colorIndex];
        }

        foreach ($queue as $row) {
            $status = (int) ($row['Status'] ?? 0);
            $statusLabel = 'Menunggu';
            $badgeClass = 'badge-warning';
            if ($status === 1) {
                $statusLabel = 'Sedang Ujian';
                $badgeClass = 'badge-danger';
            } elseif ($status === 2) {
                $statusLabel = 'Selesai';
                $badgeClass = 'badge-success';
            }

            $groupPeserta = $row['GroupPeserta'] ?? 'Group 1';
            $groupBadgeClass = $groupColorMap[$groupPeserta] ?? 'badge-secondary';

            $typeResolved = $row['TypeUjian'] ?? ($row['TypeUjianResolved'] ?? '-');

            $formattedQueue[] = [
                'id' => $row['id'] ?? null,
                'NoPeserta' => $row['NoPeserta'],
                'NamaSantri' => $row['NamaSantri'] ?? '-',
                'PhotoProfil' => $row['PhotoProfil'] ?? null,
                'GroupPeserta' => $groupPeserta,
                'groupBadgeClass' => $groupBadgeClass,
                'Status' => $status,
                'statusLabel' => $statusLabel,
                'badgeClass' => $badgeClass,
                'RoomId' => $row['RoomId'] ?? null,
                'TypeUjian' => $typeResolved,
                'created_at' => $row['created_at'] ?? null,
            ];
        }

        return $this->response->setJSON([
            'success' => true,
            'queue' => $formattedQueue,
            'rooms' => $rooms,
            'available_rooms' => $availableRooms,
            'statistics' => [
                'total' => $totalPeserta,
                'completed' => $totalSelesai,
                'waiting' => $totalMenunggu,
                'in_progress' => $totalProses,
                'queueing' => $totalAntrianAktif,
                'progress' => $progressPersentase,
            ],
            'timestamp' => date('Y-m-d H:i:s'),
        ]);
    }

    public function registerAntrianAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        $noPeserta = trim($this->request->getPost('NoPeserta'));
        $idTahunAjaran = $this->request->getPost('IdTahunAjaran');
        $idGrupMateri = $this->request->getPost('IdGrupMateriUjian');
        $typeUjian = $this->request->getPost('TypeUjian');

        // Validasi input
        if (empty($noPeserta)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nomor peserta harus diisi'
            ]);
        }

        if (empty($idTahunAjaran)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tahun ajaran harus dipilih'
            ]);
        }

        if (empty($idGrupMateri)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Grup materi ujian harus dipilih'
            ]);
        }

        if (empty($typeUjian)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Type ujian harus dipilih'
            ]);
        }

        // Cek apakah peserta terdaftar untuk grup materi dan tipe ujian yang dipilih
        $registrasi = $this->munaqosahRegistrasiUjiModel
            ->where('NoPeserta', $noPeserta)
            ->where('IdTahunAjaran', $idTahunAjaran)
            ->where('IdGrupMateriUjian', $idGrupMateri)
            ->where('TypeUjian', $typeUjian)
            ->first();

        if (!$registrasi) {
            // Ambil nama santri untuk informasi yang lebih jelas
            $santriData = $this->santriBaruModel->where('NoPeserta', $noPeserta)->first();
            $namaSantri = $santriData['NamaSantri'] ?? '-';

            // Ambil nama grup materi
            $grupMateriData = $this->grupMateriUjiMunaqosahModel->find($idGrupMateri);
            $namaGrupMateri = $grupMateriData['NamaMateriGrup'] ?? 'Grup Materi';

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Peserta ' . $noPeserta . ' (' . $namaSantri . ') tidak terdaftar untuk grup ' . $namaGrupMateri
            ]);
        }

        // Ambil IdTpq dan IdSantri dari registrasi
        $idTpq = $registrasi['IdTpq'] ?? null;
        $idSantri = $registrasi['IdSantri'] ?? null;
        $kategoriId = $registrasi['IdKategoriMateri'] ?? null;

        // Ambil GroupPeserta dari jadwal ujian berdasarkan IdTpq, IdTahunAjaran, dan TypeUjian
        // Jika tidak ditemukan, default ke 'Group 1'
        $groupPeserta = 'Group 1'; // Default
        if (!empty($idTpq)) {
            $groupPeserta = $this->munaqosahJadwalUjianModel->getGroupPesertaByTpq($idTpq, $idTahunAjaran, $typeUjian);
        }

        // Cek apakah peserta sudah ada di antrian aktif dengan menggunakan IdTpq juga
        // Gunakan query dengan join untuk mendapatkan informasi lengkap
        $builder = $this->db->table('tbl_munaqosah_antrian q');
        $builder->select('q.*, r.IdGrupMateriUjian as IdGrupMateriResolved, r.TypeUjian as TypeUjianResolved, 
                         r.IdTpq as IdTpqResolved, s.NamaSantri, gm.NamaMateriGrup');
        $builder->join('tbl_munaqosah_registrasi_uji r', 'r.NoPeserta = q.NoPeserta AND r.IdTahunAjaran = q.IdTahunAjaran', 'left');
        $builder->join('tbl_santri_baru s', 's.IdSantri = COALESCE(q.IdSantri, r.IdSantri)', 'left');
        $builder->join('tbl_munaqosah_grup_materi_uji gm', 'gm.IdGrupMateriUjian = COALESCE(q.IdGrupMateriUjian, r.IdGrupMateriUjian)', 'left');

        $builder->where('q.NoPeserta', $noPeserta);
        $builder->where('q.IdTahunAjaran', $idTahunAjaran);
        $builder->where('q.IdGrupMateriUjian', $idGrupMateri);
        $builder->where('q.TypeUjian', $typeUjian);
        $builder->whereIn('q.Status', [0, 1]);

        if (!empty($idTpq)) {
            $builder->groupStart()
                ->where('q.IdTpq', $idTpq)
                ->orGroupStart()
                ->where('q.IdTpq IS NULL')
                ->where('r.IdTpq', $idTpq)
                ->groupEnd()
                ->groupEnd();
        }

        $existing = $builder->get()->getRowArray();

        if ($existing) {
            // Ambil informasi lengkap untuk response
            $namaGrupMateri = $existing['NamaMateriGrup'] ?? 'Grup Materi';
            $namaSantri = $existing['NamaSantri'] ?? '-';
            $typeUjianExisting = $existing['TypeUjian'] ?? $existing['TypeUjianResolved'] ?? $typeUjian;
            $statusExisting = $existing['Status'] ?? 0;

            // Cek apakah grup materi adalah Tulis Al-Quran (GM002)
            $idGrupMateriExisting = $existing['IdGrupMateriUjian'] ?? $existing['IdGrupMateriResolved'] ?? $idGrupMateri;
            $isTulisAlQuran = ($idGrupMateriExisting === 'GM002') ||
                (stripos($namaGrupMateri, 'TULIS') !== false && stripos($namaGrupMateri, 'QURAN') !== false);

            // Cek apakah peserta sudah memiliki nilai
            $hasNilai = false;
            if (!empty($idGrupMateriExisting)) {
                $hasNilai = $this->nilaiMunaqosahModel->hasNilaiByGrupMateri(
                    $noPeserta,
                    $idGrupMateriExisting,
                    $idTahunAjaran,
                    $typeUjianExisting,
                    $idTpq
                );
            }

            $statusLabel = 'Menunggu';
            if ($statusExisting == 1) {
                $statusLabel = 'Sedang Ujian';
            }

            return $this->response->setJSON([
                'success' => false,
                'already_in_queue' => true,
                'message' => $namaSantri . ' (' . $noPeserta . ') sudah ada di antrian',
                'queue_data' => [
                    'antrian_id' => $existing['id'],
                    'no_peserta' => $noPeserta,
                    'nama_santri' => $namaSantri,
                    'grup_materi' => $namaGrupMateri,
                    'id_grup_materi' => $idGrupMateriExisting,
                    'type_ujian' => $typeUjianExisting,
                    'status' => $statusExisting,
                    'status_label' => $statusLabel,
                    'room_id' => $existing['RoomId'] ?? null,
                    'has_nilai' => $hasNilai,
                    'is_tulis_al_quran' => $isTulisAlQuran,
                    'created_at' => $existing['created_at'] ?? null
                ]
            ]);
        }

        // Cek apakah peserta sudah selesai (status 2) di grup materi yang sama
        $builderSelesai = $this->db->table('tbl_munaqosah_antrian q');
        $builderSelesai->select('q.*, r.IdGrupMateriUjian as IdGrupMateriResolved, r.TypeUjian as TypeUjianResolved, 
                         r.IdTpq as IdTpqResolved, s.NamaSantri, gm.NamaMateriGrup');
        $builderSelesai->join('tbl_munaqosah_registrasi_uji r', 'r.NoPeserta = q.NoPeserta AND r.IdTahunAjaran = q.IdTahunAjaran', 'left');
        $builderSelesai->join('tbl_santri_baru s', 's.IdSantri = COALESCE(q.IdSantri, r.IdSantri)', 'left');
        $builderSelesai->join('tbl_munaqosah_grup_materi_uji gm', 'gm.IdGrupMateriUjian = COALESCE(q.IdGrupMateriUjian, r.IdGrupMateriUjian)', 'left');

        $builderSelesai->where('q.NoPeserta', $noPeserta);
        $builderSelesai->where('q.IdTahunAjaran', $idTahunAjaran);
        $builderSelesai->where('q.Status', 2); // Status 2 = selesai

        // Cek grup materi yang sama (dari q atau r)
        $builderSelesai->groupStart()
            ->where('q.IdGrupMateriUjian', $idGrupMateri)
            ->orGroupStart()
            ->where('q.IdGrupMateriUjian IS NULL')
            ->where('r.IdGrupMateriUjian', $idGrupMateri)
            ->groupEnd()
            ->groupEnd();

        // Cek type ujian yang sama
        $builderSelesai->groupStart()
            ->where('q.TypeUjian', $typeUjian)
            ->orGroupStart()
            ->where('(q.TypeUjian IS NULL OR q.TypeUjian = \'\')', null, false)
            ->where('r.TypeUjian', $typeUjian)
            ->groupEnd()
            ->groupEnd();

        // Cek IdTpq jika tersedia
        if (!empty($idTpq)) {
            $builderSelesai->groupStart()
                ->where('q.IdTpq', $idTpq)
                ->orGroupStart()
                ->where('q.IdTpq IS NULL')
                ->where('r.IdTpq', $idTpq)
                ->groupEnd()
                ->groupEnd();
        }

        $existingSelesai = $builderSelesai->get()->getRowArray();

        if ($existingSelesai) {
            // Filter pasca-query untuk memastikan TypeUjian sesuai
            $typeUjianFromQ = $existingSelesai['TypeUjian'] ?? null;
            $typeUjianResolved = $existingSelesai['TypeUjianResolved'] ?? null;
            $isTypeUjianMatch = false;

            if (!empty($typeUjianFromQ)) {
                $isTypeUjianMatch = ($typeUjianFromQ === $typeUjian);
            } else {
                $isTypeUjianMatch = ($typeUjianResolved === $typeUjian);
            }

            if ($isTypeUjianMatch) {
                // Ambil informasi lengkap untuk response
                $namaGrupMateri = $existingSelesai['NamaMateriGrup'] ?? 'Grup Materi';
                $namaSantri = $existingSelesai['NamaSantri'] ?? '-';
                $idGrupMateriExisting = $existingSelesai['IdGrupMateriUjian'] ?? $existingSelesai['IdGrupMateriResolved'] ?? $idGrupMateri;

                return $this->response->setJSON([
                    'success' => false,
                    'already_completed' => true,
                    'message' => $namaSantri . ' (' . $noPeserta . ') sudah selesai ujian di grup ' . $namaGrupMateri,
                    'queue_data' => [
                        'antrian_id' => $existingSelesai['id'],
                        'no_peserta' => $noPeserta,
                        'nama_santri' => $namaSantri,
                        'grup_materi' => $namaGrupMateri,
                        'id_grup_materi' => $idGrupMateriExisting,
                        'type_ujian' => $typeUjian,
                        'status' => 2,
                        'status_label' => 'Selesai',
                        'completed_at' => $existingSelesai['updated_at'] ?? $existingSelesai['created_at'] ?? null
                    ]
                ]);
            }
        }

        // Cek apakah peserta sudah ada di antrian grup lain (status bukan 2)
        // Validasi: Jika peserta ada di grup lain dengan status bukan selesai, tidak diizinkan masuk antrian
        $antrianGrupLain = $this->antrianMunaqosahModel->getAntrianDiGrupLain(
            $noPeserta,
            $idTahunAjaran,
            $idGrupMateri,
            $typeUjian,
            $idTpq
        );

        if ($antrianGrupLain) {
            // Ambil nama grup materi dari hasil query (sudah di-join)
            $namaGrupLain = $antrianGrupLain['NamaMateriGrup'] ?? 'Grup Materi Lain';

            // Ambil TypeUjian dari antrian (prioritas dari q, jika null ambil dari registrasi)
            $typeUjianLain = $antrianGrupLain['TypeUjian'] ?? $antrianGrupLain['TypeUjianResolved'] ?? $typeUjian;

            // Ambil IdGrupMateriUjian yang sebenarnya (dari q atau r)
            $idGrupMateriLain = $antrianGrupLain['IdGrupMateriUjian'] ?? $antrianGrupLain['IdGrupMateriResolved'] ?? null;

            // Ambil nama santri
            $namaSantri = $antrianGrupLain['NamaSantri'] ?? '-';

            // Tentukan status label
            $statusLabel = 'Menunggu';
            if ($antrianGrupLain['Status'] == 1) {
                $statusLabel = 'Sedang Ujian';
            }

            // Ambil nama grup materi yang akan didaftarkan
            $grupMateriData = $this->grupMateriUjiMunaqosahModel->find($idGrupMateri);
            $namaGrupMateriBaru = $grupMateriData['NamaMateriGrup'] ?? 'Grup Materi';

            // Pesan error yang simple dengan no peserta dan nama
            $errorMessage = $namaSantri . ' (' . $noPeserta . ') masih antri di grup ' . $namaGrupLain . ' (Status: ' . $statusLabel . ')';

            return $this->response->setJSON([
                'success' => false,
                'blocked_by_other_group' => true,
                'message' => $errorMessage,
                'conflict_data' => [
                    'antrian_id' => $antrianGrupLain['id'],
                    'no_peserta' => $noPeserta,
                    'nama_santri' => $namaSantri,
                    'grup_materi_lain' => $namaGrupLain,
                    'id_grup_materi_lain' => $idGrupMateriLain,
                    'grup_materi_baru' => $namaGrupMateriBaru,
                    'id_grup_materi_baru' => $idGrupMateri,
                    'type_ujian' => $typeUjianLain,
                    'status' => $antrianGrupLain['Status'],
                    'status_label' => $statusLabel,
                    'room_id' => $antrianGrupLain['RoomId'] ?? null,
                    'created_at' => $antrianGrupLain['created_at'] ?? null
                ]
            ]);
        }

        // Simpan data antrian
        $data = [
            'NoPeserta' => $noPeserta,
            'IdTahunAjaran' => $idTahunAjaran,
            'IdGrupMateriUjian' => $idGrupMateri,
            'TypeUjian' => $typeUjian,
            'IdKategoriMateri' => $kategoriId,
            'IdTpq' => $idTpq,
            'IdSantri' => $idSantri,
            'Status' => 0,
            'RoomId' => null,
            'Keterangan' => null,
            'GroupPeserta' => $groupPeserta
        ];

        if ($this->antrianMunaqosahModel->save($data)) {
            // Ambil data peserta untuk response
            $builder = $this->db->table('tbl_munaqosah_registrasi_uji r');
            $builder->select('r.NoPeserta, s.NamaSantri');
            $builder->join('tbl_santri_baru s', 's.IdSantri = r.IdSantri', 'left');
            $builder->where('r.NoPeserta', $noPeserta);
            $pesertaData = $builder->get()->getRowArray();

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Peserta berhasil diregistrasi ke antrian',
                'data' => [
                    'NoPeserta' => $noPeserta,
                    'NamaSantri' => $pesertaData['NamaSantri'] ?? '-'
                ]
            ]);
        }

        $errors = $this->antrianMunaqosahModel->errors();
        $errorMessage = 'Gagal menyimpan data antrian';
        if (!empty($errors)) {
            $errorMessage .= ': ' . implode(', ', $errors);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => $errorMessage
        ]);
    }

    public function autoAssignRoomAjax($id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        $antrian = $this->antrianMunaqosahModel->find($id);

        if (!$antrian) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data antrian tidak ditemukan'
            ]);
        }

        // Ambil filter dari antrian
        $idGrupMateri = $antrian['IdGrupMateriUjian'] ?? null;
        $typeUjian = $antrian['TypeUjian'] ?? null;
        $idTpq = $antrian['IdTpq'] ?? null;

        // Tentukan grup login sebagai panitia atau operator
        $isPanitia = in_groups('Panitia');
        $isOperator = in_groups('Operator');

        if ($isPanitia) {
            // Ambil IdTpq dari username panitia yang login
            $usernamePanitia = user()->username;
            $idTpq = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

            // Jika panitia memiliki IdTpq (bukan 0), maka hanya melihat Pra-munaqosah
            // Jika IdTpq = 0, maka melihat Munaqosah umum
            if (!$idTpq || $idTpq == 0) {
                $idTpq = 0; // Pastikan 0 untuk panitia umum
            }
        } elseif ($isOperator) {
            // Operator menggunakan IdTpq dari antrian atau session
            // Jika IdTpq dari antrian null, ambil dari session
            if (empty($idTpq)) {
                $idTpq = session()->get('IdTpq') ?? null;
            }
        }

        // Cari ruangan yang tersedia berdasarkan filter
        $availableRooms = $this->munaqosahJuriModel->getRoomsByGrupAndType($idGrupMateri, $typeUjian, $idTpq);

        if (empty($availableRooms)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak ada ruangan tersedia untuk grup materi dan tipe ujian ini'
            ]);
        }

        // Ambil kapasitas maksimal ruangan dari konfigurasi berdasarkan grup materi
        $configIdTpq = $idTpq ?? '0';
        $settingKey = !empty($idGrupMateri) ? 'KapasitasRuanganMaksimal_' . $idGrupMateri : 'KapasitasRuanganMaksimal';
        $kapasitasMaksimal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, $settingKey, 1);

        // Jika kapasitas tidak di-set atau 0, default ke 1 (satu peserta per ruangan)
        if ($kapasitasMaksimal <= 0) {
            $kapasitasMaksimal = 1;
        }

        // Hitung jumlah peserta per ruangan yang sedang digunakan (Status = 1)
        $occupiedQuery = $this->antrianMunaqosahModel
            ->where('Status', 1)
            ->where('RoomId IS NOT NULL')
            ->where('RoomId !=', '');

        if (!empty($idGrupMateri)) {
            $occupiedQuery->where('IdGrupMateriUjian', $idGrupMateri);
        }

        if (!empty($typeUjian)) {
            $occupiedQuery->where('TypeUjian', $typeUjian);
        }

        // Filter IdTpq berdasarkan TypeUjian
        // Untuk Munaqosah: tidak filter IdTpq (semua peserta Munaqosah dihitung bersama)
        // Untuk pra-munaqosah: filter berdasarkan IdTpq
        if ($typeUjian === 'munaqosah') {
            // Untuk Munaqosah, hitung semua peserta tanpa filter IdTpq
            // Semua peserta Munaqosah (dengan berbagai IdTpq) dihitung bersama dalam satu ruangan
            // Tidak perlu filter IdTpq
        } else {
            // Untuk pra-munaqosah, filter berdasarkan IdTpq
            if ($idTpq !== null) {
                if ($idTpq == 0) {
                    // Untuk panitia, filter berdasarkan IdTpq mereka
                    $occupiedQuery->groupStart()
                        ->where('IdTpq', 0)
                        ->orWhere('IdTpq IS NULL', null, false)
                        ->groupEnd();
                } else {
                    // Untuk operator/admin dengan IdTpq tertentu
                    $occupiedQuery->where('IdTpq', $idTpq);
                }
            }
        }

        $occupiedData = $occupiedQuery->findAll();

        // Hitung jumlah peserta per ruangan
        $roomOccupancy = [];
        foreach ($occupiedData as $row) {
            if (!empty($row['RoomId'])) {
                $roomId = $row['RoomId'];
                if (!isset($roomOccupancy[$roomId])) {
                    $roomOccupancy[$roomId] = 0;
                }
                $roomOccupancy[$roomId]++;
            }
        }

        // Cari ruangan pertama yang masih memiliki kapasitas
        $selectedRoom = null;
        foreach ($availableRooms as $room) {
            $roomId = $room['RoomId'];
            $currentOccupancy = $roomOccupancy[$roomId] ?? 0;

            // Jika ruangan masih memiliki kapasitas (belum penuh)
            if ($currentOccupancy < $kapasitasMaksimal) {
                $selectedRoom = $roomId;
                break;
            }
        }

        if (empty($selectedRoom)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Semua ruangan sudah mencapai kapasitas maksimal'
            ]);
        }

        // Assign ruangan ke antrian
        if ($this->antrianMunaqosahModel->updateStatus($id, 1, $selectedRoom)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => "Peserta masuk ke ruangan {$selectedRoom}",
                'data' => [
                    'roomId' => $selectedRoom
                ]
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Gagal mengassign ruangan'
        ]);
    }

    public function updateStatusAntrianAjax($id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        $status = (int) $this->request->getPost('status');

        $antrian = $this->antrianMunaqosahModel->find($id);

        if (!$antrian) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data antrian tidak ditemukan'
            ]);
        }

        // Update status tanpa room (untuk selesai atau keluar)
        if (in_array($status, [0, 2], true)) {
            $message = $status === 0 ? 'Peserta dikembalikan ke status menunggu.' : 'Peserta selesai mengikuti ujian.';

            if ($this->antrianMunaqosahModel->updateStatus($id, $status, null)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => $message
                ]);
            }

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengupdate status antrian'
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Status tidak valid'
        ]);
    }

    public function updateStatusAntrian($id)
    {
        $status = (int) $this->request->getPost('status');
        $roomId = $this->request->getPost('room_id');
        $isAjax = $this->request->isAJAX();

        $antrian = $this->antrianMunaqosahModel->find($id);

        if (!$antrian) {
            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data antrian tidak ditemukan.'
                ]);
            }
            return redirect()->to('/backend/munaqosah/antrian')->with('error', 'Data antrian tidak ditemukan.');
        }

        if ($status === 1) {
            if (empty($roomId)) {
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Pilih ruangan terlebih dahulu sebelum peserta masuk.'
                    ]);
                }
                return redirect()->back()->with('error', 'Pilih ruangan terlebih dahulu sebelum peserta masuk.');
            }

            $roomId = trim($roomId);

            $occupiedQuery = $this->antrianMunaqosahModel
                ->where('RoomId', $roomId)
                ->where('Status', 1);

            if (!empty($antrian['IdGrupMateriUjian'])) {
                $occupiedQuery->where('IdGrupMateriUjian', $antrian['IdGrupMateriUjian']);
            }

            if (!empty($antrian['TypeUjian'])) {
                $occupiedQuery->where('TypeUjian', $antrian['TypeUjian']);
            }

            // Gunakan IdTpq untuk check RoomId yang lebih akurat
            if (!empty($antrian['IdTpq'])) {
                $occupiedQuery->where('IdTpq', $antrian['IdTpq']);
            }

            $occupied = $occupiedQuery->first();

            if ($occupied && (int) $occupied['id'] !== (int) $id) {
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => "Ruangan {$roomId} sedang digunakan peserta lain."
                    ]);
                }
                return redirect()->back()->with('error', "Ruangan {$roomId} sedang digunakan peserta lain.");
            }

            if ($this->antrianMunaqosahModel->updateStatus($id, 1, $roomId)) {
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => "Peserta masuk ke {$roomId}."
                    ]);
                }
                return redirect()->to('/backend/munaqosah/antrian')->with('success', "Peserta masuk ke {$roomId}.");
            }

            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal mengupdate status antrian.'
                ]);
            }
            return redirect()->back()->with('error', 'Gagal mengupdate status antrian.');
        }

        if (in_array($status, [0, 2], true)) {
            $message = $status === 0 ? 'Peserta dikembalikan ke status menunggu.' : 'Peserta selesai mengikuti ujian.';

            if ($this->antrianMunaqosahModel->updateStatus($id, $status, null)) {
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => $message
                    ]);
                }
                return redirect()->to('/backend/munaqosah/antrian')->with('success', $message);
            }

            if ($isAjax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal mengupdate status antrian.'
                ]);
            }
            return redirect()->back()->with('error', 'Gagal mengupdate status antrian.');
        }

        if ($isAjax) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Status tidak valid.'
            ]);
        }
        return redirect()->back()->with('error', 'Status tidak valid.');
    }

    public function deleteAntrian($id)
    {
        if ($this->antrianMunaqosahModel->delete($id)) {
            return redirect()->to('/backend/munaqosah/antrian')->with('success', 'Data antrian berhasil dihapus');
        } else {
            return redirect()->to('/backend/munaqosah/antrian')->with('error', 'Gagal menghapus data antrian');
        }
    }

    // ==================== MONITORING STATUS ANTRIAN ====================

    public function monitoringStatusAntrian()
    {
        $currentTahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();
        $selectedTahun = $this->request->getGet('tahun') ?? $currentTahunAjaran;
        $selectedType = $this->request->getGet('type') ?? 'pra-munaqosah';
        $selectedGroup = $this->request->getGet('group');
        $refreshInterval = (int)($this->request->getGet('interval') ?? 5); // Default 5 detik

        // Ambil IdTpq dari session (untuk admin TPQ)
        $sessionIdTpq = session()->get('IdTpq');
        $selectedTpq = $this->request->getGet('tpq');

        // Cek apakah user adalah Panitia
        $isPanitia = in_groups('Panitia');
        $isPanitiaTpq = false;

        // Jika user adalah Panitia, ambil IdTpq dari username
        if ($isPanitia) {
            $usernamePanitia = user()->username;
            $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

            // Jika panitia memiliki IdTpq (bukan 0), maka hanya melihat Pra-munaqosah
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                $selectedType = 'pra-munaqosah';
                $selectedTpq = $idTpqPanitia;
                $selectedTahun = $currentTahunAjaran;
                $isPanitiaTpq = true;
            } else {
                // Panitia umum (IdTpq = 0), melihat Munaqosah
                $selectedType = 'munaqosah';
                $selectedTpq = 0;
                $selectedTahun = $currentTahunAjaran;
            }
        } elseif (!empty($sessionIdTpq)) {
            // Jika user login sebagai admin TPQ
            if (empty($selectedTpq)) {
                $selectedTpq = $sessionIdTpq;
            }
            $selectedType = 'pra-munaqosah';
            $selectedTahun = $currentTahunAjaran;
        } else {
            $selectedType = $this->request->getGet('type') ?? 'pra-munaqosah';
            $selectedTahun = $this->request->getGet('tahun') ?? $currentTahunAjaran;
        }

        // Get list TPQ untuk dropdown (jika admin super atau panitia umum)
        $tpqList = [];
        if (empty($sessionIdTpq) && !$isPanitiaTpq) {
            $tpqList = $this->tpqModel->GetData();
        } else {
            if ($isPanitiaTpq) {
                // Panitia TPQ tertentu, hanya tampilkan TPQ mereka
                $tpqList = $this->tpqModel->GetData($selectedTpq);
            } else {
                $tpqList = $this->tpqModel->GetData($sessionIdTpq);
            }
            if (!empty($tpqList) && !is_array($tpqList)) {
                $tpqList = [$tpqList];
            }
        }

        $grupList = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();

        if (!$selectedGroup && !empty($grupList)) {
            $selectedGroup = $grupList[0]['IdGrupMateriUjian'];
        }

        $typeOptions = [
            'pra-munaqosah' => 'Pra Munaqosah',
            'munaqosah' => 'Munaqosah'
        ];

        $filters = [
            'IdTahunAjaran' => $selectedTahun,
            'IdGrupMateriUjian' => $selectedGroup,
            'TypeUjian' => $selectedType,
        ];

        if (!empty($selectedTpq)) {
            $filters['IdTpq'] = $selectedTpq;
        }

        $queue = $this->antrianMunaqosahModel->getQueueWithDetails($filters);

        // Sort queue dengan prioritas waktu (Pagi/Siang)
        $queue = $this->antrianMunaqosahModel->sortQueueByTimePriority($queue, $selectedTahun, $selectedType);

        // Limit tampilan antrian menjadi 10 item
        $queue = array_slice($queue, 0, 10);

        $statusCounts = $this->antrianMunaqosahModel->getStatusCounts($filters);

        $totalPeserta = array_sum($statusCounts);
        $totalSelesai = $statusCounts[2] ?? 0;
        $totalProses = $statusCounts[1] ?? 0;
        $totalMenunggu = $statusCounts[0] ?? 0;
        $totalAntrianAktif = max($totalPeserta - $totalSelesai, 0);
        $progressPersentase = $totalPeserta > 0 ? round(($totalSelesai / $totalPeserta) * 100) : 0;

        $rooms = [];
        $availableRooms = [];

        if ($selectedGroup) {
            // Ambil kapasitas maksimal ruangan dari konfigurasi berdasarkan grup materi
            $configIdTpq = $selectedTpq ?? '0';
            $settingKey = 'KapasitasRuanganMaksimal_' . $selectedGroup;
            $kapasitasMaksimal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, $settingKey, 1);
            if ($kapasitasMaksimal <= 0) {
                $kapasitasMaksimal = 1;
            }

            $roomRows = $this->munaqosahJuriModel->getRoomsByGrupAndType($selectedGroup, $selectedType, $selectedTpq);
            $roomStatuses = [];

            foreach ($roomRows as $roomRow) {
                $roomId = $roomRow['RoomId'];
                $roomStatuses[$roomId] = [
                    'RoomId' => $roomId,
                    'occupied' => false,
                    'participant_count' => 0,
                    'participants' => [],
                    'max_capacity' => $kapasitasMaksimal,
                    'is_full' => false,
                ];
            }

            // Hitung jumlah peserta per ruangan
            foreach ($queue as $row) {
                if ((int) ($row['Status'] ?? 0) === 1 && !empty($row['RoomId'])) {
                    $roomId = $row['RoomId'];
                    if (!isset($roomStatuses[$roomId])) {
                        $roomStatuses[$roomId] = [
                            'RoomId' => $roomId,
                            'occupied' => false,
                            'participant_count' => 0,
                            'participants' => [],
                            'max_capacity' => $kapasitasMaksimal,
                            'is_full' => false,
                        ];
                    }

                    $roomStatuses[$roomId]['participant_count']++;
                    $roomStatuses[$roomId]['participants'][] = $row;
                    $roomStatuses[$roomId]['occupied'] = true;

                    // Tandai ruangan penuh jika mencapai kapasitas maksimal
                    if ($roomStatuses[$roomId]['participant_count'] >= $kapasitasMaksimal) {
                        $roomStatuses[$roomId]['is_full'] = true;
                    }
                }
            }

            $rooms = array_values($roomStatuses);

            foreach ($roomStatuses as $roomStatus) {
                // Ruangan tersedia jika belum penuh
                if (!$roomStatus['is_full']) {
                    $availableRooms[] = $roomStatus['RoomId'];
                }
            }
        }

        // Data antrian untuk semua grup (untuk card Monitoring Antrian per Grup Materi)
        $antrianData = [];

        // Ambil statistik antrian untuk setiap grup
        foreach ($grupList as $grup) {
            $grupFilters = [
                'IdTahunAjaran' => $selectedTahun,
                'IdGrupMateriUjian' => $grup['IdGrupMateriUjian'],
                'TypeUjian' => $selectedType,
            ];

            if (!empty($selectedTpq)) {
                $grupFilters['IdTpq'] = $selectedTpq;
            }

            $grupStatusCounts = $this->antrianMunaqosahModel->getStatusCounts($grupFilters);
            $grupQueue = $this->antrianMunaqosahModel->getQueueWithDetails($grupFilters);

            // Sort queue dengan prioritas waktu (Pagi/Siang)
            $grupQueue = $this->antrianMunaqosahModel->sortQueueByTimePriority($grupQueue, $selectedTahun, $selectedType);

            $grupTotalPeserta = array_sum($grupStatusCounts);
            $grupTotalSelesai = $grupStatusCounts[2] ?? 0;
            $grupTotalProses = $grupStatusCounts[1] ?? 0;
            $grupTotalMenunggu = $grupStatusCounts[0] ?? 0;
            $grupProgressPersentase = $grupTotalPeserta > 0 ? round(($grupTotalSelesai / $grupTotalPeserta) * 100) : 0;

            // Ambil status ruangan untuk grup ini
            $grupRooms = [];
            if ($grup['IdGrupMateriUjian']) {
                // Ambil kapasitas maksimal ruangan dari konfigurasi berdasarkan grup materi
                $configIdTpq = $selectedTpq ?? '0';
                $settingKey = 'KapasitasRuanganMaksimal_' . $grup['IdGrupMateriUjian'];
                $kapasitasMaksimal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, $settingKey, 1);
                if ($kapasitasMaksimal <= 0) {
                    $kapasitasMaksimal = 1;
                }

                $grupRoomRows = $this->munaqosahJuriModel->getRoomsByGrupAndType($grup['IdGrupMateriUjian'], $selectedType, $selectedTpq ?? null);
                $grupRoomStatuses = [];

                foreach ($grupRoomRows as $roomRow) {
                    $roomId = $roomRow['RoomId'];
                    $grupRoomStatuses[$roomId] = [
                        'RoomId' => $roomId,
                        'occupied' => false,
                        'participant_count' => 0,
                        'participants' => [],
                        'max_capacity' => $kapasitasMaksimal,
                        'is_full' => false,
                    ];
                }

                // Hitung jumlah peserta per ruangan
                foreach ($grupQueue as $row) {
                    if ((int) ($row['Status'] ?? 0) === 1 && !empty($row['RoomId'])) {
                        $roomId = $row['RoomId'];
                        if (!isset($grupRoomStatuses[$roomId])) {
                            $grupRoomStatuses[$roomId] = [
                                'RoomId' => $roomId,
                                'occupied' => false,
                                'participant_count' => 0,
                                'participants' => [],
                                'max_capacity' => $kapasitasMaksimal,
                                'is_full' => false,
                            ];
                        }

                        $grupRoomStatuses[$roomId]['participant_count']++;
                        $grupRoomStatuses[$roomId]['participants'][] = $row;
                        $grupRoomStatuses[$roomId]['occupied'] = true;

                        // Tandai ruangan penuh jika mencapai kapasitas maksimal
                        if ($grupRoomStatuses[$roomId]['participant_count'] >= $kapasitasMaksimal) {
                            $grupRoomStatuses[$roomId]['is_full'] = true;
                        }
                    }
                }

                $grupRooms = array_values($grupRoomStatuses);
            }

            $antrianData[] = [
                'grup' => $grup,
                'statistics' => [
                    'total' => $grupTotalPeserta,
                    'completed' => $grupTotalSelesai,
                    'waiting' => $grupTotalMenunggu,
                    'in_progress' => $grupTotalProses,
                    'progress' => $grupProgressPersentase,
                ],
                'rooms' => $grupRooms,
                'queue' => array_slice($grupQueue, 0, 10), // Ambil 10 teratas saja untuk preview
            ];
        }

        $iklanConfigIdTpq = ($selectedType === 'munaqosah' || empty($selectedTpq) || $selectedTpq === '0') ? '0' : (string)$selectedTpq;
        $iklanSettings = [
            'iklan_interval'      => $this->munaqosahKonfigurasiModel->getSetting($iklanConfigIdTpq, 'Monitoring_Iklan_Interval') ?? 10,
            'iklan_mode'          => $this->munaqosahKonfigurasiModel->getSetting($iklanConfigIdTpq, 'Monitoring_Iklan_Mode') ?? 'loop',
            'iklan_single_id'     => $this->munaqosahKonfigurasiModel->getSetting($iklanConfigIdTpq, 'Monitoring_Iklan_SingleId') ?? 0,
            'iklan_video_enabled' => $this->munaqosahKonfigurasiModel->getSetting($iklanConfigIdTpq, 'Monitoring_Iklan_VideoEnabled') ?? 0,
            'header_format'       => $this->munaqosahKonfigurasiModel->getSetting($iklanConfigIdTpq, 'Monitoring_Header_Format') ?? 'A',
            'iklan_fit'           => $this->munaqosahKonfigurasiModel->getSetting($iklanConfigIdTpq, 'Monitoring_Iklan_Fit') ?? 'contain_blur',
            'iklan_enabled'       => $this->munaqosahKonfigurasiModel->getSetting($iklanConfigIdTpq, 'Monitoring_Iklan_Enabled') ?? 0,
            'iklan_sound_enabled' => $this->munaqosahKonfigurasiModel->getSetting($iklanConfigIdTpq, 'Monitoring_Iklan_SoundEnabled') ?? 0,
            'iklan_volume'        => $this->munaqosahKonfigurasiModel->getSetting($iklanConfigIdTpq, 'Monitoring_Iklan_Volume') ?? 30,
        ];

        $data = [
            'page_title' => 'Monitoring Status Antrian',
            'queue' => $queue,
            'groups' => $grupList,
            'selected_group' => $selectedGroup,
            'types' => $typeOptions,
            'selected_type' => $selectedType,
            'selected_tahun' => $selectedTahun,
            'selected_tpq' => $selectedTpq ?? '',
            'tpq_list' => $tpqList,
            'session_id_tpq' => $sessionIdTpq ?? '',
            'current_tahun' => $currentTahunAjaran,
            'rooms' => $rooms,
            'available_rooms' => $availableRooms,
            'refresh_interval' => $refreshInterval,
            'is_panitia_tpq' => $isPanitiaTpq,
            'antrianData' => $antrianData,
            'iklan_settings' => $iklanSettings,
            'statistics' => [
                'total' => $totalPeserta,
                'completed' => $totalSelesai,
                'waiting' => $totalMenunggu,
                'in_progress' => $totalProses,
                'queueing' => $totalAntrianAktif,
                'progress' => $progressPersentase,
            ],
        ];

        return view('backend/Munaqosah/monitoringStatusAntrian', $data);
    }

    /**
     * AJAX endpoint untuk mendapatkan data monitoring status antrian (tanpa reload halaman)
     */
    public function getMonitoringStatusAntrianAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        $currentTahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();
        $selectedTahun = $this->request->getGet('tahun') ?? $currentTahunAjaran;
        $selectedType = $this->request->getGet('type') ?? 'pra-munaqosah';
        $selectedGroup = $this->request->getGet('group');
        $selectedTpq = $this->request->getGet('tpq');

        // Ambil IdTpq dari session (untuk admin TPQ)
        $sessionIdTpq = session()->get('IdTpq');
        $isPanitia = in_groups('Panitia');
        $isPanitiaTpq = false;

        // Jika user adalah Panitia, ambil IdTpq dari username
        if ($isPanitia) {
            $usernamePanitia = user()->username;
            $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

            if ($idTpqPanitia && $idTpqPanitia != 0) {
                $selectedType = 'pra-munaqosah';
                $selectedTpq = $idTpqPanitia;
                $selectedTahun = $currentTahunAjaran;
                $isPanitiaTpq = true;
            } else {
                $selectedType = 'munaqosah';
                $selectedTpq = 0;
                $selectedTahun = $currentTahunAjaran;
            }
        } elseif (!empty($sessionIdTpq)) {
            if (empty($selectedTpq)) {
                $selectedTpq = $sessionIdTpq;
            }
            $selectedType = 'pra-munaqosah';
            $selectedTahun = $currentTahunAjaran;
        }

        $grupList = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();

        if (!$selectedGroup && !empty($grupList)) {
            $selectedGroup = $grupList[0]['IdGrupMateriUjian'];
        }

        $filters = [
            'IdTahunAjaran' => $selectedTahun,
            'IdGrupMateriUjian' => $selectedGroup,
            'TypeUjian' => $selectedType,
        ];

        if (!empty($selectedTpq)) {
            $filters['IdTpq'] = $selectedTpq;
        }

        $queue = $this->antrianMunaqosahModel->getQueueWithDetails($filters);
        $queue = $this->antrianMunaqosahModel->sortQueueByTimePriority($queue, $selectedTahun, $selectedType);

        // Limit tampilan antrian menjadi 10 item
        $queue = array_slice($queue, 0, 10);

        $statusCounts = $this->antrianMunaqosahModel->getStatusCounts($filters);

        $totalPeserta = array_sum($statusCounts);
        $totalSelesai = $statusCounts[2] ?? 0;
        $totalProses = $statusCounts[1] ?? 0;
        $totalMenunggu = $statusCounts[0] ?? 0;
        $totalAntrianAktif = max($totalPeserta - $totalSelesai, 0);
        $progressPersentase = $totalPeserta > 0 ? round(($totalSelesai / $totalPeserta) * 100) : 0;

        $rooms = [];
        $availableRooms = [];

        if ($selectedGroup) {
            $configIdTpq = $selectedTpq ?? '0';
            $settingKey = 'KapasitasRuanganMaksimal_' . $selectedGroup;
            $kapasitasMaksimal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, $settingKey, 1);
            if ($kapasitasMaksimal <= 0) {
                $kapasitasMaksimal = 1;
            }

            $roomRows = $this->munaqosahJuriModel->getRoomsByGrupAndType($selectedGroup, $selectedType, $selectedTpq);
            $roomStatuses = [];

            foreach ($roomRows as $roomRow) {
                $roomId = $roomRow['RoomId'];
                $roomStatuses[$roomId] = [
                    'RoomId' => $roomId,
                    'occupied' => false,
                    'participant_count' => 0,
                    'participants' => [],
                    'max_capacity' => $kapasitasMaksimal,
                    'is_full' => false,
                ];
            }

            foreach ($queue as $row) {
                if ((int) ($row['Status'] ?? 0) === 1 && !empty($row['RoomId'])) {
                    $roomId = $row['RoomId'];
                    if (!isset($roomStatuses[$roomId])) {
                        $roomStatuses[$roomId] = [
                            'RoomId' => $roomId,
                            'occupied' => false,
                            'participant_count' => 0,
                            'participants' => [],
                            'max_capacity' => $kapasitasMaksimal,
                            'is_full' => false,
                        ];
                    }

                    $roomStatuses[$roomId]['participant_count']++;
                    $roomStatuses[$roomId]['participants'][] = [
                        'NoPeserta' => $row['NoPeserta'],
                        'NamaSantri' => $row['NamaSantri'] ?? '-',
                    ];
                    $roomStatuses[$roomId]['occupied'] = true;

                    if ($roomStatuses[$roomId]['participant_count'] >= $kapasitasMaksimal) {
                        $roomStatuses[$roomId]['is_full'] = true;
                    }
                }
            }

            $rooms = array_values($roomStatuses);

            foreach ($roomStatuses as $roomStatus) {
                if (!$roomStatus['is_full']) {
                    $availableRooms[] = $roomStatus['RoomId'];
                }
            }
        }

        // Data antrian untuk semua grup
        $antrianData = [];

        foreach ($grupList as $grup) {
            $grupFilters = [
                'IdTahunAjaran' => $selectedTahun,
                'IdGrupMateriUjian' => $grup['IdGrupMateriUjian'],
                'TypeUjian' => $selectedType,
            ];

            if (!empty($selectedTpq)) {
                $grupFilters['IdTpq'] = $selectedTpq;
            }

            $grupStatusCounts = $this->antrianMunaqosahModel->getStatusCounts($grupFilters);
            $grupQueue = $this->antrianMunaqosahModel->getQueueWithDetails($grupFilters);
            $grupQueue = $this->antrianMunaqosahModel->sortQueueByTimePriority($grupQueue, $selectedTahun, $selectedType);

            $grupTotalPeserta = array_sum($grupStatusCounts);
            $grupTotalSelesai = $grupStatusCounts[2] ?? 0;
            $grupTotalProses = $grupStatusCounts[1] ?? 0;
            $grupTotalMenunggu = $grupStatusCounts[0] ?? 0;
            $grupProgressPersentase = $grupTotalPeserta > 0 ? round(($grupTotalSelesai / $grupTotalPeserta) * 100) : 0;

            $grupRooms = [];
            if ($grup['IdGrupMateriUjian']) {
                $configIdTpq = $selectedTpq ?? '0';
                $settingKey = 'KapasitasRuanganMaksimal_' . $grup['IdGrupMateriUjian'];
                $kapasitasMaksimal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, $settingKey, 1);
                if ($kapasitasMaksimal <= 0) {
                    $kapasitasMaksimal = 1;
                }

                $grupRoomRows = $this->munaqosahJuriModel->getRoomsByGrupAndType($grup['IdGrupMateriUjian'], $selectedType, $selectedTpq ?? null);
                $grupRoomStatuses = [];

                foreach ($grupRoomRows as $roomRow) {
                    $roomId = $roomRow['RoomId'];
                    $grupRoomStatuses[$roomId] = [
                        'RoomId' => $roomId,
                        'occupied' => false,
                        'participant_count' => 0,
                        'participants' => [],
                        'max_capacity' => $kapasitasMaksimal,
                        'is_full' => false,
                    ];
                }

                foreach ($grupQueue as $row) {
                    if ((int) ($row['Status'] ?? 0) === 1 && !empty($row['RoomId'])) {
                        $roomId = $row['RoomId'];
                        if (!isset($grupRoomStatuses[$roomId])) {
                            $grupRoomStatuses[$roomId] = [
                                'RoomId' => $roomId,
                                'occupied' => false,
                                'participant_count' => 0,
                                'participants' => [],
                                'max_capacity' => $kapasitasMaksimal,
                                'is_full' => false,
                            ];
                        }

                        $grupRoomStatuses[$roomId]['participant_count']++;
                        $grupRoomStatuses[$roomId]['participants'][] = $row;
                        $grupRoomStatuses[$roomId]['occupied'] = true;

                        if ($grupRoomStatuses[$roomId]['participant_count'] >= $kapasitasMaksimal) {
                            $grupRoomStatuses[$roomId]['is_full'] = true;
                        }
                    }
                }

                $grupRooms = array_values($grupRoomStatuses);
            }

            $antrianData[] = [
                'grup' => $grup,
                'statistics' => [
                    'total' => $grupTotalPeserta,
                    'completed' => $grupTotalSelesai,
                    'waiting' => $grupTotalMenunggu,
                    'in_progress' => $grupTotalProses,
                    'progress' => $grupProgressPersentase,
                ],
                'rooms' => $grupRooms,
            ];
        }

        // Format queue untuk response
        $formattedQueue = [];
        $totalRooms = count($rooms);
        $currentWaitingOrder = 0;

        foreach ($queue as $row) {
            $status = (int) ($row['Status'] ?? 0);
            $statusLabel = 'Menunggu';
            $badgeClass = 'badge-warning';
            if ($status === 1) {
                $statusLabel = 'Sedang Ujian';
                $badgeClass = 'badge-danger';
            } elseif ($status === 2) {
                $statusLabel = 'Selesai';
                $badgeClass = 'badge-success';
            }

            $groupPeserta = $row['GroupPeserta'] ?? 'Group 1';
            $groupColors = ['badge-primary', 'badge-success', 'badge-warning', 'badge-danger', 'badge-info', 'badge-dark', 'badge-secondary'];
            $colorIndex = crc32($groupPeserta) % count($groupColors);
            $groupBadgeClass = $groupColors[abs($colorIndex)];

            $noPesertaBadgeClass = 'badge-info';
            $isTopQueue = false;

            if ($status === 0) {
                $currentWaitingOrder++;
                if ($totalRooms > 0) {
                    if ($currentWaitingOrder <= $totalRooms) {
                        $noPesertaBadgeClass = 'badge-success';
                        if ($currentWaitingOrder === 1) {
                            $isTopQueue = true;
                        }
                    } elseif ($currentWaitingOrder <= ($totalRooms * 2)) {
                        $noPesertaBadgeClass = 'badge-warning';
                    } else {
                        $noPesertaBadgeClass = 'badge-info';
                    }
                }
            } elseif ($status === 1) {
                $noPesertaBadgeClass = 'badge-danger';
            } elseif ($status === 2) {
                $noPesertaBadgeClass = 'badge-secondary';
            }

            $formattedQueue[] = [
                'NoPeserta' => $row['NoPeserta'],
                'NamaSantri' => $row['NamaSantri'] ?? '-',
                'PhotoProfil' => $row['PhotoProfil'] ?? null,
                'GroupPeserta' => $groupPeserta,
                'Status' => $status,
                'statusLabel' => $statusLabel,
                'badgeClass' => $badgeClass,
                'groupBadgeClass' => $groupBadgeClass,
                'noPesertaBadgeClass' => $noPesertaBadgeClass,
                'isTopQueue' => $isTopQueue,
            ];
        }

        return $this->response->setJSON([
            'success' => true,
            'queue' => $formattedQueue,
            'rooms' => $rooms,
            'statistics' => [
                'total' => $totalPeserta,
                'completed' => $totalSelesai,
                'waiting' => $totalMenunggu,
                'in_progress' => $totalProses,
                'queueing' => $totalAntrianAktif,
                'progress' => $progressPersentase,
            ],
            'antrianData' => $antrianData,
            'timestamp' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Monitoring Antrian Peserta Ruangan untuk Juri
     * Menampilkan peserta yang masuk ke ruangan juri yang sedang login
     */
    public function monitoringAntrianPesertaRuanganJuri()
    {
        // Cek apakah user adalah Juri
        if (!in_groups('Juri')) {
            return redirect()->to('/auth/index')->with('error', 'Akses ditolak. Halaman ini khusus untuk Juri.');
        }

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();
        $refreshInterval = (int)($this->request->getGet('interval') ?? 10); // Default 10 detik

        // Ambil data juri yang sedang login
        $usernameJuri = user()->username;
        $juriData = $this->munaqosahJuriModel->getJuriByUsernameJuri($usernameJuri);

        if (empty($juriData)) {
            return redirect()->to('/auth/index')->with('error', 'Data juri tidak ditemukan.');
        }

        $roomId = $juriData->RoomId ?? null;
        $idGrupMateriUjian = $juriData->IdGrupMateriUjian ?? null;
        $typeUjian = $juriData->TypeUjian ?? 'munaqosah';

        if (empty($roomId)) {
            return redirect()->to('/auth/index')->with('error', 'Juri belum memiliki Room ID. Silakan hubungi administrator.');
        }

        // Ambil peserta yang masuk ke ruangan ini (Status = 1: sedang ujian)
        // Filter: Status = 1 (sedang ujian) dan RoomId sesuai dengan RoomId Juri
        // Menggunakan DISTINCT untuk menghindari duplikasi karena join
        $builder = $this->db->table('tbl_munaqosah_antrian a');
        $builder->distinct();
        $builder->select('a.id, a.NoPeserta, a.IdTahunAjaran, a.RoomId, a.Status, a.IdGrupMateriUjian, a.TypeUjian, a.IdSantri, a.created_at, a.updated_at');

        // Filter utama: Status = 1 (sedang ujian) dan RoomId sesuai dengan RoomId Juri
        $builder->where('a.Status', 1); // Status 1 = sedang ujian
        $builder->where('a.RoomId', $roomId); // RoomId sesuai dengan RoomId Juri yang sedang login
        $builder->where('a.IdTahunAjaran', $currentTahunAjaran);

        // Filter berdasarkan grup materi juri - hanya tampilkan peserta yang sesuai dengan grup materi juri
        if ($idGrupMateriUjian) {
            $builder->where('a.IdGrupMateriUjian', $idGrupMateriUjian);
        }

        // Filter berdasarkan type ujian jika ada
        if ($typeUjian) {
            $builder->groupStart()
                ->where('a.TypeUjian', $typeUjian)
                ->orWhere('(a.TypeUjian IS NULL OR a.TypeUjian = \'\')', null, false)
                ->groupEnd();
        }

        $builder->orderBy('a.updated_at', 'DESC');
        $pesertaAntrian = $builder->get()->getResultArray();

        // Ambil data santri untuk setiap peserta dengan join yang tepat
        // Gunakan subquery atau join untuk mendapatkan nama santri tanpa duplikasi
        $pesertaAntrianWithDetails = [];
        foreach ($pesertaAntrian as $peserta) {
            $noPeserta = $peserta['NoPeserta'];
            $idSantri = $peserta['IdSantri'] ?? null;

            // Ambil nama santri dengan join yang tepat
            $namaSantri = '-';

            // Coba ambil dari IdSantri di antrian terlebih dahulu
            if ($idSantri) {
                $santriData = $this->santriBaruModel->where('IdSantri', $idSantri)->first();
                if ($santriData && !empty($santriData['NamaSantri'])) {
                    $namaSantri = $santriData['NamaSantri'];
                }
            }

            // Jika masih tidak ada, ambil dari registrasi dengan join ke santri
            if ($namaSantri === '-') {
                $builder = $this->db->table('tbl_munaqosah_registrasi_uji r');
                $builder->select('s.NamaSantri');
                $builder->join('tbl_santri_baru s', 's.IdSantri = r.IdSantri', 'left');
                $builder->where('r.NoPeserta', $noPeserta);
                $builder->where('r.IdTahunAjaran', $currentTahunAjaran);
                $builder->limit(1);
                $result = $builder->get()->getRowArray();

                if ($result && !empty($result['NamaSantri'])) {
                    $namaSantri = $result['NamaSantri'];
                    // Update IdSantri jika ditemukan
                    if (!$idSantri) {
                        $registrasiData = $this->munaqosahRegistrasiUjiModel
                            ->where('NoPeserta', $noPeserta)
                            ->where('IdTahunAjaran', $currentTahunAjaran)
                            ->first();
                        if ($registrasiData) {
                            $idSantri = $registrasiData['IdSantri'] ?? null;
                        }
                    }
                }
            }

            $pesertaAntrianWithDetails[] = [
                'id' => $peserta['id'],
                'NoPeserta' => $noPeserta,
                'IdTahunAjaran' => $peserta['IdTahunAjaran'],
                'RoomId' => $peserta['RoomId'],
                'Status' => $peserta['Status'],
                'IdGrupMateriUjian' => $peserta['IdGrupMateriUjian'],
                'TypeUjian' => $peserta['TypeUjian'],
                'IdSantri' => $idSantri,
                'IdSantriResolved' => $idSantri,
                'NamaSantri' => $namaSantri,
                'IdGrupMateriResolved' => $peserta['IdGrupMateriUjian'] ?? null,
                'TypeUjianResolved' => $peserta['TypeUjian'] ?? null,
                'created_at' => $peserta['created_at'],
                'updated_at' => $peserta['updated_at']
            ];
        }

        $pesertaAntrian = $pesertaAntrianWithDetails;

        // Ambil materi untuk setiap peserta berdasarkan kategori yang diminta
        $kategoriYangDitampilkan = ['BACA AL-QURAN', 'AYAT PILIHAN', 'SURAH PENDEK', 'DOA'];

        // Ambil ID kategori dari nama kategori
        $kategoriMaster = $this->munaqosahKategoriModel
            ->select('IdKategoriMateri, NamaKategoriMateri')
            ->whereIn('NamaKategoriMateri', $kategoriYangDitampilkan)
            ->findAll();

        $kategoriIdList = array_column($kategoriMaster, 'IdKategoriMateri');

        // Ambil daftar grup materi untuk mapping IdGrupMateriUjian ke NamaMateriGrup
        $grupMateriList = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();
        $grupMateriMap = [];
        foreach ($grupMateriList as $grup) {
            $grupMateriMap[$grup['IdGrupMateriUjian']] = $grup['NamaMateriGrup'];
        }

        $pesertaDenganMateri = [];
        foreach ($pesertaAntrian as $peserta) {
            $noPeserta = $peserta['NoPeserta'];
            $typeUjianResolved = $peserta['TypeUjianResolved'] ?? $typeUjian;

            // Ambil materi untuk peserta ini berdasarkan IdGrupMateriUjian dari juri
            // Filter hanya materi yang sesuai dengan grup materi juri yang sedang login
            $materiBuilder = $this->db->table('tbl_munaqosah_registrasi_uji r');
            $materiBuilder->select('r.IdMateri, r.IdGrupMateriUjian, r.IdKategoriMateri, 
                                   km.NamaKategoriMateri as NamaKategoriMateri, 
                                   mp.NamaMateri, mp.Kategori as KategoriAsli, 
                                   a.NamaSurah, a.WebLinkAyat');
            $materiBuilder->join('tbl_materi_pelajaran mp', 'mp.IdMateri = r.IdMateri AND r.IdGrupMateriUjian != "GM001"', 'left');
            $materiBuilder->join('tbl_munaqosah_alquran a', 'a.IdMateri = r.IdMateri AND a.IdKategoriMateri = r.IdKategoriMateri AND a.Status = "Aktif"', 'left');
            $materiBuilder->join('tbl_kategori_materi km', 'km.IdKategoriMateri = r.IdKategoriMateri', 'left');
            $materiBuilder->where('r.NoPeserta', $noPeserta);
            $materiBuilder->where('r.IdTahunAjaran', $currentTahunAjaran);
            $materiBuilder->where('r.TypeUjian', $typeUjianResolved);

            // Filter berdasarkan IdGrupMateriUjian dari juri
            if ($idGrupMateriUjian) {
                $materiBuilder->where('r.IdGrupMateriUjian', $idGrupMateriUjian);
            }

            if (!empty($kategoriIdList)) {
                $materiBuilder->whereIn('r.IdKategoriMateri', $kategoriIdList);
            }

            // Untuk grup Quran (GM001), pastikan ada data di alquran
            if ($idGrupMateriUjian === 'GM001') {
                $materiBuilder->where('a.IdMateri IS NOT NULL');
            }

            $materiBuilder->groupBy('r.IdMateri, r.IdGrupMateriUjian, r.IdKategoriMateri, km.NamaKategoriMateri, mp.NamaMateri, mp.Kategori, a.NamaSurah, a.WebLinkAyat');
            $materiBuilder->orderBy('r.IdGrupMateriUjian', 'ASC');
            $materiBuilder->orderBy('r.IdKategoriMateri', 'ASC');
            $materiData = $materiBuilder->get()->getResultArray();

            // Group materi by Grup Materi, lalu by kategori
            $materiByGrup = [];
            foreach ($materiData as $materi) {
                $idGrup = $materi['IdGrupMateriUjian'] ?? 'Lainnya';
                $kategori = $materi['NamaKategoriMateri'] ?? 'Lainnya';

                if (!isset($materiByGrup[$idGrup])) {
                    $materiByGrup[$idGrup] = [];
                }

                if (!isset($materiByGrup[$idGrup][$kategori])) {
                    $materiByGrup[$idGrup][$kategori] = [];
                }

                // Tentukan NamaMateri: dari alquran jika ada (untuk grup Quran atau kategori yang punya alquran), jika tidak dari materi pelajaran
                $namaMateri = $materi['NamaSurah'] ?? $materi['NamaMateri'] ?? '-';
                $webLinkAyat = $materi['WebLinkAyat'] ?? null;

                $materiByGrup[$idGrup][$kategori][] = [
                    'IdMateri' => $materi['IdMateri'],
                    'NamaMateri' => $namaMateri,
                    'WebLinkAyat' => $webLinkAyat,
                    'KategoriAsli' => $materi['KategoriAsli'] ?? null
                ];
            }

            // Tambahkan nama grup materi ke setiap grup
            $materiByGrupWithNames = [];
            foreach ($materiByGrup as $idGrup => $kategoriData) {
                $materiByGrupWithNames[$idGrup] = [
                    'IdGrupMateriUjian' => $idGrup,
                    'NamaMateriGrup' => $grupMateriMap[$idGrup] ?? $idGrup,
                    'kategori' => $kategoriData
                ];
            }

            $pesertaDenganMateri[] = [
                'NoPeserta' => $noPeserta,
                'NamaSantri' => $peserta['NamaSantri'] ?? '-',
                'IdSantri' => $peserta['IdSantriResolved'] ?? null,
                'materi' => $materiByGrupWithNames
            ];
        }

        $data = [
            'page_title' => 'Monitoring Antrian Peserta Ruangan',
            'juri_data' => $juriData,
            'room_id' => $roomId,
            'peserta' => $pesertaDenganMateri,
            'refresh_interval' => $refreshInterval,
            'current_tahun_ajaran' => $currentTahunAjaran,
            'kategori_ditampilkan' => $kategoriYangDitampilkan
        ];

        return view('backend/Munaqosah/monitoringAntrianPesertaRuanganJuri', $data);
    }

    /**
     * API endpoint untuk check status antrian (untuk auto-refresh)
     * Return hash dari status antrian untuk detect perubahan
     */
    public function checkStatusAntrianJuri()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        // Cek apakah user adalah Juri
        if (!in_groups('Juri')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Akses ditolak'
            ]);
        }

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

        $usernameJuri = user()->username;
        $juriData = $this->munaqosahJuriModel->getJuriByUsernameJuri($usernameJuri);

        if (empty($juriData)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data juri tidak ditemukan'
            ]);
        }

        $roomId = $juriData->RoomId ?? null;
        $idGrupMateriUjian = $juriData->IdGrupMateriUjian ?? null;
        $typeUjian = $juriData->TypeUjian ?? 'munaqosah';

        if (empty($roomId)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Juri belum memiliki Room ID'
            ]);
        }

        // Query untuk mendapatkan data antrian yang relevan
        $builder = $this->db->table('tbl_munaqosah_antrian a');
        $builder->select('a.NoPeserta, a.Status, a.updated_at');
        $builder->where('a.Status', 1); // Status 1 = sedang ujian
        $builder->where('a.RoomId', $roomId);
        $builder->where('a.IdTahunAjaran', $currentTahunAjaran);

        if ($idGrupMateriUjian) {
            $builder->where('a.IdGrupMateriUjian', $idGrupMateriUjian);
        }

        if ($typeUjian) {
            $builder->groupStart()
                ->where('a.TypeUjian', $typeUjian)
                ->orWhere('(a.TypeUjian IS NULL OR a.TypeUjian = \'\')', null, false)
                ->groupEnd();
        }

        $builder->orderBy('a.updated_at', 'DESC');
        $pesertaAntrian = $builder->get()->getResultArray();

        // Buat hash dari data antrian (NoPeserta + Status + updated_at)
        // Hash ini akan berubah jika ada peserta baru, status berubah, atau data diupdate
        $statusData = [];
        foreach ($pesertaAntrian as $peserta) {
            $statusData[] = [
                'NoPeserta' => $peserta['NoPeserta'],
                'Status' => $peserta['Status'],
                'updated_at' => $peserta['updated_at']
            ];
        }

        // Generate hash dari status data
        $statusHash = md5(json_encode($statusData));
        $countPeserta = count($statusData);

        return $this->response->setJSON([
            'success' => true,
            'hash' => $statusHash,
            'count' => $countPeserta,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * API endpoint untuk get next peserta dari antrian (status 1) untuk juri
     * Return NoPeserta yang siap untuk dinilai
     */
    public function getNextPesertaFromAntrian()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        // Cek apakah user adalah Juri
        if (!in_groups('Juri')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Akses ditolak'
            ]);
        }

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

        $usernameJuri = user()->username;
        $juriData = $this->munaqosahJuriModel->getJuriByUsernameJuri($usernameJuri);

        if (empty($juriData)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data juri tidak ditemukan'
            ]);
        }

        $roomId = $juriData->RoomId ?? null;
        $idGrupMateriUjian = $juriData->IdGrupMateriUjian ?? null;
        $typeUjian = $juriData->TypeUjian ?? 'munaqosah';

        if (empty($roomId)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Juri belum memiliki Room ID'
            ]);
        }

        // Query untuk mendapatkan peserta pertama dengan status 1 di ruangan ini
        // Exclude peserta yang sudah dinilai oleh juri ini
        $builder = $this->db->table('tbl_munaqosah_antrian a');
        $builder->select('a.NoPeserta, a.updated_at');
        $builder->where('a.Status', 1); // Status 1 = sedang ujian
        $builder->where('a.RoomId', $roomId);
        $builder->where('a.IdTahunAjaran', $currentTahunAjaran);

        if ($idGrupMateriUjian) {
            $builder->where('a.IdGrupMateriUjian', $idGrupMateriUjian);
        }

        if ($typeUjian) {
            $builder->groupStart()
                ->where('a.TypeUjian', $typeUjian)
                ->orWhere('(a.TypeUjian IS NULL OR a.TypeUjian = \'\')', null, false)
                ->groupEnd();
        }

        // Exclude peserta yang sudah dinilai oleh juri ini
        // Gunakan subquery untuk exclude peserta yang sudah ada di tabel nilai
        $builder->whereNotIn('a.NoPeserta', function ($query) use ($currentTahunAjaran, $juriData, $typeUjian) {
            return $query->select('NoPeserta')
                ->from('tbl_munaqosah_nilai')
                ->where('IdTahunAjaran', $currentTahunAjaran)
                ->where('IdJuri', $juriData->IdJuri)
                ->where('TypeUjian', $typeUjian)
                ->groupBy('NoPeserta');
        });

        $builder->orderBy('a.updated_at', 'DESC');
        $builder->limit(1);
        $result = $builder->get()->getRowArray();

        if ($result && !empty($result['NoPeserta'])) {
            return $this->response->setJSON([
                'success' => true,
                'hasPeserta' => true,
                'NoPeserta' => $result['NoPeserta'],
                'updated_at' => $result['updated_at'],
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        } else {
            return $this->response->setJSON([
                'success' => true,
                'hasPeserta' => false,
                'NoPeserta' => null,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        }
    }

    // ==================== INPUT REGISTRASI ANTRIAN ====================

    public function inputRegistrasiAntrian()
    {
        $currentTahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();
        $selectedTahun = $this->request->getGet('tahun') ?? $currentTahunAjaran;
        $selectedType = $this->request->getGet('type') ?? 'pra-munaqosah';
        $selectedGroup = $this->request->getGet('group');

        // Ambil IdTpq dari session (untuk admin TPQ)
        $sessionIdTpq = session()->get('IdTpq');
        $selectedTpq = $this->request->getGet('tpq');

        // Jika user login sebagai admin TPQ
        if (!empty($sessionIdTpq)) {
            if (empty($selectedTpq)) {
                $selectedTpq = $sessionIdTpq;
            }
            $selectedType = 'pra-munaqosah';
            $selectedTahun = $currentTahunAjaran;
        } else {
            $selectedType = $this->request->getGet('type') ?? 'pra-munaqosah';
            $selectedTahun = $this->request->getGet('tahun') ?? $currentTahunAjaran;
        }

        // Get list TPQ untuk dropdown (jika admin super)
        $tpqList = [];
        if (empty($sessionIdTpq)) {
            $tpqList = $this->tpqModel->GetData();
        } else {
            $tpqList = $this->tpqModel->GetData($sessionIdTpq);
            if (!empty($tpqList) && !is_array($tpqList)) {
                $tpqList = [$tpqList];
            }
        }

        $grupList = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();

        if (!$selectedGroup && !empty($grupList)) {
            $selectedGroup = $grupList[0]['IdGrupMateriUjian'];
        }

        $typeOptions = [
            'pra-munaqosah' => 'Pra Munaqosah',
            'munaqosah' => 'Munaqosah'
        ];

        $filters = [
            'IdTahunAjaran' => $selectedTahun,
            'IdGrupMateriUjian' => $selectedGroup,
            'TypeUjian' => $selectedType,
        ];

        if (!empty($selectedTpq)) {
            $filters['IdTpq'] = $selectedTpq;
        }

        $queue = $this->antrianMunaqosahModel->getQueueWithDetails($filters);

        // Sort queue dengan prioritas waktu (Pagi/Siang)
        $queue = $this->antrianMunaqosahModel->sortQueueByTimePriority($queue, $selectedTahun, $selectedType);

        $statusCounts = $this->antrianMunaqosahModel->getStatusCounts($filters);

        $totalPeserta = array_sum($statusCounts);
        $totalSelesai = $statusCounts[2] ?? 0;
        $totalProses = $statusCounts[1] ?? 0;
        $totalMenunggu = $statusCounts[0] ?? 0;
        $totalAntrianAktif = max($totalPeserta - $totalSelesai, 0);
        $progressPersentase = $totalPeserta > 0 ? round(($totalSelesai / $totalPeserta) * 100) : 0;

        $rooms = [];
        $availableRooms = [];

        if ($selectedGroup) {
            // Ambil kapasitas maksimal ruangan dari konfigurasi berdasarkan grup materi
            $configIdTpq = $selectedTpq ?? '0';
            $settingKey = 'KapasitasRuanganMaksimal_' . $selectedGroup;
            $kapasitasMaksimal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, $settingKey, 1);
            if ($kapasitasMaksimal <= 0) {
                $kapasitasMaksimal = 1;
            }

            $roomRows = $this->munaqosahJuriModel->getRoomsByGrupAndType($selectedGroup, $selectedType, $selectedTpq);
            $roomStatuses = [];

            foreach ($roomRows as $roomRow) {
                $roomId = $roomRow['RoomId'];
                $roomStatuses[$roomId] = [
                    'RoomId' => $roomId,
                    'occupied' => false,
                    'participant_count' => 0,
                    'participants' => [],
                    'max_capacity' => $kapasitasMaksimal,
                    'is_full' => false,
                ];
            }

            // Hitung jumlah peserta per ruangan
            foreach ($queue as $row) {
                if ((int) ($row['Status'] ?? 0) === 1 && !empty($row['RoomId'])) {
                    $roomId = $row['RoomId'];
                    if (!isset($roomStatuses[$roomId])) {
                        $roomStatuses[$roomId] = [
                            'RoomId' => $roomId,
                            'occupied' => false,
                            'participant_count' => 0,
                            'participants' => [],
                            'max_capacity' => $kapasitasMaksimal,
                            'is_full' => false,
                        ];
                    }

                    $roomStatuses[$roomId]['participant_count']++;
                    $roomStatuses[$roomId]['participants'][] = $row;
                    $roomStatuses[$roomId]['occupied'] = true;

                    // Tandai ruangan penuh jika mencapai kapasitas maksimal
                    if ($roomStatuses[$roomId]['participant_count'] >= $kapasitasMaksimal) {
                        $roomStatuses[$roomId]['is_full'] = true;
                    }
                }
            }

            $rooms = array_values($roomStatuses);

            foreach ($roomStatuses as $roomStatus) {
                // Ruangan tersedia jika belum penuh
                if (!$roomStatus['is_full']) {
                    $availableRooms[] = $roomStatus['RoomId'];
                }
            }
        }

        $data = [
            'page_title' => 'Input Registrasi Antrian',
            'queue' => $queue,
            'groups' => $grupList,
            'selected_group' => $selectedGroup,
            'types' => $typeOptions,
            'selected_type' => $selectedType,
            'selected_tahun' => $selectedTahun,
            'selected_tpq' => $selectedTpq ?? '',
            'tpq_list' => $tpqList,
            'session_id_tpq' => $sessionIdTpq ?? '',
            'current_tahun' => $currentTahunAjaran,
            'rooms' => $rooms,
            'available_rooms' => $availableRooms,
            'statistics' => [
                'total' => $totalPeserta,
                'completed' => $totalSelesai,
                'waiting' => $totalMenunggu,
                'in_progress' => $totalProses,
                'queueing' => $totalAntrianAktif,
                'progress' => $progressPersentase,
            ],
        ];

        return view('backend/Munaqosah/inputRegistrasiAntrian', $data);
    }

    // ==================== BOBOT NILAI ====================

    public function bobotNilai()
    {
        // Ambil semua data bobot nilai beserta nama kategori
        $bobotData = $this->bobotNilaiMunaqosahModel->getBobotWithKategori();

        // Siapkan daftar kategori (id => nama) untuk kebutuhan tampilan/JS
        $kategoriList = [];
        foreach ($bobotData as $row) {
            if (!empty($row['IdKategoriMateri'])) {
                $kategoriList[$row['IdKategoriMateri']] = $row['NamaKategoriMateri'] ?? $row['IdKategoriMateri'];
            }
        }

        // Jika belum ada data bobot, gunakan daftar kategori aktif sebagai fallback
        if (empty($kategoriList)) {
            $kategoriAktif = $this->munaqosahKategoriModel
                ->select('IdKategoriMateri, NamaKategoriMateri')
                ->where('Status', 'Aktif')
                ->orderBy('NamaKategoriMateri', 'ASC')
                ->findAll();

            foreach ($kategoriAktif as $kategori) {
                $kategoriList[$kategori['IdKategoriMateri']] = $kategori['NamaKategoriMateri'];
            }
        }

        $data = [
            'page_title' => 'Data Bobot Nilai Munaqosah',
            'bobot' => $bobotData,
            'kategoriList' => $kategoriList
        ];
        return view('backend/Munaqosah/listBobotNilai', $data);
    }

    public function saveBobotNilai()
    {
        $rules = [
            'IdTahunAjaran' => 'required',
            'IdKategoriMateri' => 'required',
            'NilaiBobot' => 'required|decimal|greater_than[0]|less_than_equal_to[100]'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors()
            ]);
        }

        $idKategori = strtoupper($this->request->getPost('IdKategoriMateri'));
        $kategoriExists = $this->munaqosahKategoriModel
            ->where('IdKategoriMateri', $idKategori)
            ->first();

        if (!$kategoriExists) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Kategori materi tidak ditemukan'
            ]);
        }

        $data = [
            'IdTahunAjaran' => $this->request->getPost('IdTahunAjaran'),
            'IdKategoriMateri' => $idKategori,
            'NilaiBobot' => $this->request->getPost('NilaiBobot')
        ];

        if ($this->bobotNilaiMunaqosahModel->save($data)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data bobot nilai berhasil disimpan'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan data',
                'errors' => $this->bobotNilaiMunaqosahModel->errors()
            ]);
        }
    }

    public function updateBobotNilai($id)
    {
        $rules = [
            'IdTahunAjaran' => 'required',
            'IdKategoriMateri' => 'required',
            'NilaiBobot' => 'required|decimal|greater_than[0]|less_than_equal_to[100]'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors()
            ]);
        }

        $idKategori = strtoupper($this->request->getPost('IdKategoriMateri'));
        $kategoriExists = $this->munaqosahKategoriModel
            ->where('IdKategoriMateri', $idKategori)
            ->first();

        if (!$kategoriExists) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Kategori materi tidak ditemukan'
            ]);
        }

        $data = [
            'IdTahunAjaran' => $this->request->getPost('IdTahunAjaran'),
            'IdKategoriMateri' => $idKategori,
            'NilaiBobot' => $this->request->getPost('NilaiBobot')
        ];

        if ($this->bobotNilaiMunaqosahModel->update($id, $data)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data bobot nilai berhasil diupdate'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengupdate data',
                'errors' => $this->bobotNilaiMunaqosahModel->errors()
            ]);
        }
    }

    public function deleteBobotNilai($id)
    {
        if ($this->bobotNilaiMunaqosahModel->delete($id)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data bobot nilai berhasil dihapus'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus data'
            ]);
        }
    }

    // ==================== PESERTA MUNAQOSAH ====================

    public function pesertaMunaqosah()
    {
        // Ambil filter dari GET parameter (bisa array untuk multiple select)
        $filterTpq = $this->request->getGet('filter_tpq');
        $filterTahunAjaran = $this->request->getGet('filter_tahun');
        $filterKelurahanDesa = $this->request->getGet('filter_kelurahan');

        // Handle array untuk filter TPQ
        $filterTpqArray = [];
        if ($filterTpq) {
            if (is_array($filterTpq)) {
                $filterTpqArray = $filterTpq;
            } else {
                $filterTpqArray = [$filterTpq];
            }
        }

        // Handle array untuk filter Tahun Ajaran (default ke tahun ajaran saat ini jika tidak ada filter)
        $filterTahunAjaranArray = [];
        if ($filterTahunAjaran) {
            if (is_array($filterTahunAjaran)) {
                $filterTahunAjaranArray = $filterTahunAjaran;
            } else {
                $filterTahunAjaranArray = [$filterTahunAjaran];
            }
        } else {
            $filterTahunAjaranArray = [$this->helpFunction->getTahunAjaranSaatIni()];
        }

        $isAllTahunAjaran = in_array('all', $filterTahunAjaranArray) || in_array('semua', $filterTahunAjaranArray);

        // Normalize tahun ajaran array
        $normalizedTahunAjaranArray = [];
        if (!$isAllTahunAjaran) {
            foreach ($filterTahunAjaranArray as $ta) {
                try {
                    $normalizedTahunAjaranArray[] = $this->helpFunction->normalizeTahunAjaran($ta);
                } catch (\Exception $e) {
                    // Skip invalid values
                }
            }
        }

        // ambil tahun ajaran saat ini (gunakan yang pertama jika ada filter, atau default)
        $tahunAjaran = (!$isAllTahunAjaran && !empty($normalizedTahunAjaranArray)) 
            ? $normalizedTahunAjaranArray[0] 
            : $this->helpFunction->getTahunAjaranSaatIni();
        // IdTpq dari session
        $idTpq = session()->get('IdTpq');

        // Cek apakah user adalah Panitia atau Operator
        $isPanitia = in_groups('Panitia');
        $isOperator = in_groups('Operator');
        $isAdmin = in_groups('Admin');

        // Jika user adalah Panitia, ambil IdTpq dari username
        if ($isPanitia) {
            $usernamePanitia = user()->username;
            $idTpq = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

            // Jika panitia memiliki IdTpq (bukan 0), maka hanya melihat Pra-munaqosah
            // Jika IdTpq = 0, maka melihat Munaqosah umum
            if (!$idTpq || $idTpq == 0) {
                $idTpq = 0; // Pastikan 0 untuk panitia umum
            }
        }

        // Untuk Operator, IdTpq sudah diambil dari session di atas
        // Pastikan IdTpq tidak null atau empty untuk Operator dan Panitia TPQ
        // Jika Admin atau Panitia Umum, IdTpq akan 0 atau null
        $shouldFilterByTpq = ($isOperator || ($isPanitia && $idTpq && $idTpq != 0)) && $idTpq && $idTpq != 0;

        // Jika admin menggunakan filter TPQ, gunakan filter tersebut (bisa multiple)
        // Jika operator, tetap gunakan TPQ dari session (tidak bisa diubah)
        $filterTpqFinalArray = [];
        if ($isAdmin && !empty($filterTpqArray)) {
            $filterTpqFinalArray = $filterTpqArray;
        } elseif ($isOperator && $idTpq) {
            $filterTpqFinalArray = [$idTpq]; // Operator tidak bisa mengubah TPQ
        } elseif ($shouldFilterByTpq && $idTpq) {
            $filterTpqFinalArray = [$idTpq];
        } elseif (!empty($filterTpqArray)) {
            $filterTpqFinalArray = $filterTpqArray;
        }

        // DataKelas dari help function model
        $dataKelas = $this->helpFunction->getDataKelas();
        $dataTpq = $this->helpFunction->getDataTpq($isOperator ? $idTpq : null);

        // Ambil daftar KelurahanDesa dari TPQ untuk filter
        $listKelurahanDesa = [];
        if (!empty($dataTpq)) {
            foreach ($dataTpq as $tpq) {
                if (!empty($tpq['KelurahanDesa']) && !in_array($tpq['KelurahanDesa'], $listKelurahanDesa)) {
                    $listKelurahanDesa[] = $tpq['KelurahanDesa'];
                }
            }
            sort($listKelurahanDesa);
        }

        // Ambil data peserta dengan filter (handle multiple TPQ dan multiple tahun ajaran)
        // Untuk getPesertaWithRelations, kita perlu query manual jika multiple
        if (!empty($filterTpqFinalArray) || !empty($normalizedTahunAjaranArray) || $filterKelurahanDesa || $isAllTahunAjaran) {
            $builder = $this->db->table('tbl_munaqosah_peserta pm');
            $select = 's.*, t.*, pm.*, '
                . 'COALESCE('
                . '(SELECT k.NamaKelas FROM tbl_kelas_santri ks LEFT JOIN tbl_kelas k ON k.IdKelas = ks.IdKelas WHERE ks.IdSantri = pm.IdSantri ORDER BY (ks.IdTahunAjaran = pm.IdTahunAjaran AND ks.IdTpq = pm.IdTpq AND ks.Status = 1) DESC, (ks.IdTahunAjaran = pm.IdTahunAjaran AND ks.Status = 1) DESC, (ks.IdTahunAjaran = pm.IdTahunAjaran) DESC, (ks.Status = 1) DESC, ks.Id DESC LIMIT 1), '
                . '(SELECT k2.NamaKelas FROM tbl_kelas k2 WHERE k2.IdKelas = s.IdKelas)'
                . ') AS NamaKelas, '
                . 'COALESCE('
                . '(SELECT ks.IdKelas FROM tbl_kelas_santri ks WHERE ks.IdSantri = pm.IdSantri ORDER BY (ks.IdTahunAjaran = pm.IdTahunAjaran AND ks.IdTpq = pm.IdTpq AND ks.Status = 1) DESC, (ks.IdTahunAjaran = pm.IdTahunAjaran AND ks.Status = 1) DESC, (ks.IdTahunAjaran = pm.IdTahunAjaran) DESC, (ks.Status = 1) DESC, ks.Id DESC LIMIT 1), '
                . 's.IdKelas'
                . ') AS IdKelas';
            $builder->select($select, false);
            $builder->join('tbl_santri_baru s', 's.IdSantri = pm.IdSantri', 'left');
            $builder->join('tbl_tpq t', 't.IdTpq = pm.IdTpq', 'left');

            // Filter multiple TPQ
            if (!empty($filterTpqFinalArray)) {
                $builder->whereIn('pm.IdTpq', $filterTpqFinalArray);
            }

            // Filter multiple Tahun Ajaran
            if (!$isAllTahunAjaran && !empty($normalizedTahunAjaranArray)) {
                $builder->whereIn('pm.IdTahunAjaran', $normalizedTahunAjaranArray);
            }

            // Filter KelurahanDesa
            if ($filterKelurahanDesa) {
                if (is_array($filterKelurahanDesa)) {
                    $builder->whereIn('t.KelurahanDesa', $filterKelurahanDesa);
                } else {
                    $builder->where('t.KelurahanDesa', $filterKelurahanDesa);
                }
            }

            $builder->orderBy('pm.IdTpq', 'ASC');
            $builder->orderBy('s.NamaSantri', 'ASC');

            $peserta = $builder->get()->getResult();
        } else {
            // Jika tidak ada filter, gunakan method biasa
            $peserta = $this->pesertaMunaqosahModel->getPesertaWithRelations(
                null,
                null,
                $tahunAjaran
            );
        }

        // Pisahkan peserta berdasarkan status verifikasi & cek status pembatalan
        $pesertaValid = [];
        $pesertaPerluPerbaikan = [];
        $pesertaBelumDikonfirmasi = [];
        $totalPesertaBatal = 0;

        if (!empty($peserta) && is_array($peserta)) {
            foreach ($peserta as $row) {
                // Parse pembatalan status dari keterangan
                $pembatalan = $this->pesertaMunaqosahModel->parsePembatalanData($row->keterangan ?? '');
                $row->is_batal = $pembatalan['is_batal'];
                $row->data_batal = $pembatalan['data'];
                $row->has_nilai_pra = $this->pesertaMunaqosahModel->hasNilaiPraMunaqosah($row->IdSantri, $row->IdTahunAjaran);
                $row->has_nilai_final = $this->pesertaMunaqosahModel->hasNilaiMunaqosahFinal($row->IdSantri, $row->IdTahunAjaran);

                if ($row->is_batal) {
                    $totalPesertaBatal++;
                }

                $statusVerifikasi = $row->status_verifikasi ?? null;
                if ($statusVerifikasi === 'valid' || $statusVerifikasi === 'dikonfirmasi') {
                    $pesertaValid[] = $row;
                } elseif ($statusVerifikasi === 'perlu_perbaikan') {
                    $pesertaPerluPerbaikan[] = $row;
                } else {
                    $pesertaBelumDikonfirmasi[] = $row;
                }
            }
        }

        // Query terpisah untuk parsing keterangan (digunakan di modal edit)
        $pesertaPerluPerbaikanForModal = $this->pesertaMunaqosahModel
            ->select('tbl_munaqosah_peserta.*, tbl_santri_baru.NamaSantri, tbl_santri_baru.JenisKelamin, tbl_santri_baru.TempatLahirSantri, 
                     tbl_santri_baru.TanggalLahirSantri, tbl_santri_baru.NamaAyah, tbl_tpq.NamaTpq')
            ->join('tbl_santri_baru', 'tbl_santri_baru.IdSantri = tbl_munaqosah_peserta.IdSantri', 'left')
            ->join('tbl_tpq', 'tbl_tpq.IdTpq = tbl_munaqosah_peserta.IdTpq', 'left')
            ->where('tbl_munaqosah_peserta.status_verifikasi', 'perlu_perbaikan');

        // Filter berdasarkan IdTpq untuk Operator dan Panitia TPQ (multiple)
        if (!empty($filterTpqFinalArray)) {
            $pesertaPerluPerbaikanForModal->whereIn('tbl_munaqosah_peserta.IdTpq', $filterTpqFinalArray);
        } elseif ($shouldFilterByTpq) {
            $pesertaPerluPerbaikanForModal->where('tbl_munaqosah_peserta.IdTpq', $idTpq);
        }

        // Filter berdasarkan multiple Tahun Ajaran
        if (!empty($normalizedTahunAjaranArray)) {
            $pesertaPerluPerbaikanForModal->whereIn('tbl_munaqosah_peserta.IdTahunAjaran', $normalizedTahunAjaranArray);
        }

        // Filter berdasarkan KelurahanDesa
        if ($filterKelurahanDesa) {
            $pesertaPerluPerbaikanForModal->join('tbl_tpq t2', 't2.IdTpq = tbl_munaqosah_peserta.IdTpq', 'left');
            if (is_array($filterKelurahanDesa)) {
                $pesertaPerluPerbaikanForModal->whereIn('t2.KelurahanDesa', $filterKelurahanDesa);
            } else {
                $pesertaPerluPerbaikanForModal->where('t2.KelurahanDesa', $filterKelurahanDesa);
            }
        }

        $pesertaPerluPerbaikanForModal = $pesertaPerluPerbaikanForModal->findAll();

        // Parse data perbaikan dari keterangan untuk setiap peserta (untuk modal)
        foreach ($pesertaPerluPerbaikanForModal as &$pesertaItem) {
            $keterangan = $pesertaItem['keterangan'] ?? '';
            if (!empty($keterangan) && strpos($keterangan, '[Data Perbaikan JSON]') !== false) {
                $jsonMatch = preg_match('/\[Data Perbaikan JSON\]\s*\n([\s\S]*)/', $keterangan, $matches);
                if ($jsonMatch && !empty($matches[1])) {
                    try {
                        $perbaikanData = json_decode(trim($matches[1]), true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $pesertaItem['perbaikan_data'] = $perbaikanData;
                            // Ambil hanya bagian text sebelum JSON
                            $pesertaItem['keterangan_text'] = trim(explode('[Data Perbaikan JSON]', $keterangan)[0]);
                        }
                    } catch (\Exception $e) {
                        // Jika gagal parse, gunakan keterangan asli
                        $pesertaItem['keterangan_text'] = $keterangan;
                    }
                } else {
                    $pesertaItem['keterangan_text'] = $keterangan;
                }
            } else {
                $pesertaItem['keterangan_text'] = $keterangan;
            }
        }
        unset($pesertaItem); // Hapus reference

        // Tentukan TypeUjian berdasarkan user
        $typeUjian = 'munaqosah'; // Default
        if ($isPanitia && $idTpq && $idTpq != 0) {
            $typeUjian = 'pra-munaqosah';
        } elseif ($isOperator) {
            $typeUjian = 'pra-munaqosah'; // Operator selalu melihat pra-munaqosah
        }

        // Hitung statistik status verifikasi peserta dengan filter (multiple TPQ dan multiple tahun ajaran)
        // Status Valid (valid atau dikonfirmasi)
        $whereConditions = [];
        $whereParams = [];

        // Filter multiple Tahun Ajaran
        if ($isAllTahunAjaran) {
            // Semua tahun ajaran: jangan filter IdTahunAjaran
        } elseif (!empty($normalizedTahunAjaranArray)) {
            $placeholders = implode(',', array_fill(0, count($normalizedTahunAjaranArray), '?'));
            $whereConditions[] = "p.IdTahunAjaran IN ($placeholders)";
            $whereParams = array_merge($whereParams, $normalizedTahunAjaranArray);
        } else {
            $whereConditions[] = "p.IdTahunAjaran = ?";
            $whereParams[] = $tahunAjaran;
        }

        // Filter multiple TPQ
        if (!empty($filterTpqFinalArray)) {
            $placeholders = implode(',', array_fill(0, count($filterTpqFinalArray), '?'));
            $whereConditions[] = "p.IdTpq IN ($placeholders)";
            $whereParams = array_merge($whereParams, $filterTpqFinalArray);
        }

        // Filter KelurahanDesa
        if ($filterKelurahanDesa) {
            if (is_array($filterKelurahanDesa)) {
                $placeholders = implode(',', array_fill(0, count($filterKelurahanDesa), '?'));
                $whereConditions[] = "EXISTS (SELECT 1 FROM tbl_tpq t WHERE t.IdTpq = p.IdTpq AND t.KelurahanDesa IN ($placeholders))";
                $whereParams = array_merge($whereParams, $filterKelurahanDesa);
            } else {
                $whereConditions[] = "EXISTS (SELECT 1 FROM tbl_tpq t WHERE t.IdTpq = p.IdTpq AND t.KelurahanDesa = ?)";
                $whereParams[] = $filterKelurahanDesa;
            }
        }

        $whereClause = implode(' AND ', $whereConditions);

        // Status Valid
        $query = $this->db->query("
            SELECT COUNT(DISTINCT p.id) as total 
            FROM tbl_munaqosah_peserta p
            WHERE {$whereClause}
            AND (p.status_verifikasi = 'valid' OR p.status_verifikasi = 'dikonfirmasi')
        ", $whereParams);
        $result = $query->getRow();
        $totalStatusValid = $result ? (int)$result->total : 0;

        // Status Perbaikan
        $query = $this->db->query("
            SELECT COUNT(DISTINCT p.id) as total 
            FROM tbl_munaqosah_peserta p
            WHERE {$whereClause}
            AND p.status_verifikasi = 'perlu_perbaikan'
        ", $whereParams);
        $result = $query->getRow();
        $totalStatusPerbaikan = $result ? (int)$result->total : 0;

        // Status Belum Dikonfirmasi (NULL atau empty)
        $query = $this->db->query("
            SELECT COUNT(DISTINCT p.id) as total 
            FROM tbl_munaqosah_peserta p
            WHERE {$whereClause}
            AND (p.status_verifikasi IS NULL OR p.status_verifikasi = '' OR p.status_verifikasi NOT IN ('valid', 'dikonfirmasi', 'perlu_perbaikan'))
        ", $whereParams);
        $result = $query->getRow();
        $totalStatusBelumDikonfirmasi = $result ? (int)$result->total : 0;

        // Total Santri yang Didaftarkan (semua peserta tanpa filter status)
        $query = $this->db->query("
            SELECT COUNT(DISTINCT p.id) as total 
            FROM tbl_munaqosah_peserta p
            WHERE {$whereClause}
        ", $whereParams);
        $result = $query->getRow();
        $totalSantriTerdaftar = $result ? (int)$result->total : 0;

        // Tentukan apakah kolom TPQ/Alamat harus disembunyikan
        // Hide untuk: Operator, Kepala Sekolah, Panitia TPQ (bukan panitia umum)
        // Show untuk: Admin, Panitia Umum (IdTpq = 0)
        $isKepalaSekolah = in_groups('Kepala Sekolah');
        $isPanitiaTpq = $isPanitia && $idTpq && $idTpq != 0;
        $hideTpqColumn = $isOperator || $isKepalaSekolah || $isPanitiaTpq;

        // Ambil list tahun ajaran untuk dropdown
        $listTahunAjaran = $this->db->table('tbl_munaqosah_peserta')
            ->select('IdTahunAjaran')
            ->distinct()
            ->orderBy('IdTahunAjaran', 'DESC')
            ->get()
            ->getResultArray();

        $tahunAjaranList = [];
        foreach ($listTahunAjaran as $ta) {
            if (!empty($ta['IdTahunAjaran'])) {
                $tahunAjaranList[] = $ta['IdTahunAjaran'];
            }
        }
        // Tambahkan tahun ajaran saat ini jika belum ada
        if (!in_array($tahunAjaran, $tahunAjaranList)) {
            array_unshift($tahunAjaranList, $tahunAjaran);
        }

        // Statistik Jumlah Peserta per Tahun Ajaran dan TPQ
        $statistikQuery = $this->db->table('tbl_munaqosah_peserta p')
            ->select('p.IdTahunAjaran, t.IdTpq, t.NamaTpq, t.KelurahanDesa, COUNT(DISTINCT p.id) as jumlah_peserta')
            ->join('tbl_tpq t', 't.IdTpq = p.IdTpq', 'left')
            ->groupBy('p.IdTahunAjaran, t.IdTpq, t.NamaTpq, t.KelurahanDesa')
            ->orderBy('p.IdTahunAjaran', 'DESC')
            ->orderBy('t.NamaTpq', 'ASC');

        // Filter berdasarkan multiple TPQ
        if (!empty($filterTpqFinalArray)) {
            $statistikQuery->whereIn('p.IdTpq', $filterTpqFinalArray);
        } elseif ($shouldFilterByTpq && $idTpq) {
            $statistikQuery->where('p.IdTpq', $idTpq);
        }

        // Filter berdasarkan multiple Tahun Ajaran
        if (!$isAllTahunAjaran && !empty($normalizedTahunAjaranArray)) {
            $statistikQuery->whereIn('p.IdTahunAjaran', $normalizedTahunAjaranArray);
        }

        // Filter berdasarkan KelurahanDesa
        if ($filterKelurahanDesa) {
            if (is_array($filterKelurahanDesa)) {
                $statistikQuery->whereIn('t.KelurahanDesa', $filterKelurahanDesa);
            } else {
                $statistikQuery->where('t.KelurahanDesa', $filterKelurahanDesa);
            }
        }

        $statistikPesertaPerTahun = $statistikQuery->get()->getResultArray();

        // Kelompokkan data per tahun ajaran untuk format tree
        $statistikGroupedByTahun = [];
        foreach ($statistikPesertaPerTahun as $stat) {
            $tahunAjaranKey = $stat['IdTahunAjaran'];
            if (!isset($statistikGroupedByTahun[$tahunAjaranKey])) {
                $statistikGroupedByTahun[$tahunAjaranKey] = [
                    'IdTahunAjaran' => $tahunAjaranKey,
                    'total_peserta' => 0,
                    'detail_tpq' => []
                ];
            }
            $statistikGroupedByTahun[$tahunAjaranKey]['total_peserta'] += $stat['jumlah_peserta'];
            $statistikGroupedByTahun[$tahunAjaranKey]['detail_tpq'][] = [
                'IdTpq' => $stat['IdTpq'],
                'NamaTpq' => $stat['NamaTpq'],
                'KelurahanDesa' => $stat['KelurahanDesa'] ?? '-',
                'jumlah_peserta' => $stat['jumlah_peserta']
            ];
        }

        // Convert ke array untuk view
        $statistikGroupedByTahun = array_values($statistikGroupedByTahun);

        // Siapkan data ringkasan untuk WhatsApp Summary
        $allTpqList = $this->helpFunction->getDataTpq();
        $nameFreq = [];
        foreach ($allTpqList as $t) {
            $cleanName = strtoupper(trim($t['NamaTpq']));
            $nameFreq[$cleanName] = ($nameFreq[$cleanName] ?? 0) + 1;
        }

        $kelurahanAbbr = [
            'BUSUNG' => 'BS',
            'KUALA SEMPANG' => 'KS',
            'TELUK SASAH' => 'TS',
            'TELUK LOBAM' => 'TL',
            'TANJUNG PERMAI' => 'TP',
        ];

        $formatNamaTpq = function($namaTpq, $kelurahanDesa) use ($nameFreq, $kelurahanAbbr) {
            $cleanName = strtoupper(trim($namaTpq));
            if (isset($nameFreq[$cleanName]) && $nameFreq[$cleanName] > 1) {
                $kelClean = strtoupper(trim($kelurahanDesa ?? ''));
                $abbr = $kelurahanAbbr[$kelClean] ?? '';
                if (empty($abbr) && !empty($kelClean)) {
                    $words = preg_split('/\s+/', $kelClean);
                    if (count($words) > 1) {
                        $abbr = '';
                        foreach ($words as $w) {
                            $abbr .= strtoupper(substr($w, 0, 1));
                        }
                    } else {
                        $abbr = strtoupper(substr($kelClean, 0, 2));
                    }
                }
                return trim($namaTpq) . ($abbr ? ' ' . $abbr : '');
            }
            return trim($namaTpq);
        };

        // Ambil data peserta munaqosah untuk tahun ajaran aktif untuk mapping WA
        $pesertaQueryForWa = $this->db->table('tbl_munaqosah_peserta')
            ->select('IdTpq, keterangan');
        if (!$isAllTahunAjaran) {
            $pesertaQueryForWa->where('IdTahunAjaran', $tahunAjaran);
        }
        $pesertaRowsForWa = $pesertaQueryForWa->get()->getResultArray();

        $countTpqMap = [];
        $batalCount = 0;
        foreach ($pesertaRowsForWa as $pRow) {
            $tId = $pRow['IdTpq'];
            $countTpqMap[$tId] = ($countTpqMap[$tId] ?? 0) + 1;
            $parseBatal = $this->pesertaMunaqosahModel->parsePembatalanData($pRow['keterangan'] ?? '');
            if ($parseBatal['is_batal']) {
                $batalCount++;
            }
        }

        $waTpqSudah = [];
        $waTpqBelum = [];
        $waTotalPeserta = 0;

        foreach ($allTpqList as $tpq) {
            $id = $tpq['IdTpq'];
            $displayName = $formatNamaTpq($tpq['NamaTpq'], $tpq['KelurahanDesa'] ?? '');
            $jumlah = $countTpqMap[$id] ?? 0;
            if ($jumlah > 0) {
                $waTpqSudah[] = [
                    'id' => $id,
                    'nama' => $displayName,
                    'kelurahan' => $tpq['KelurahanDesa'] ?? '-',
                    'jumlah' => $jumlah
                ];
                $waTotalPeserta += $jumlah;
            } else {
                $waTpqBelum[] = [
                    'id' => $id,
                    'nama' => $displayName,
                    'kelurahan' => $tpq['KelurahanDesa'] ?? '-'
                ];
            }
        }

        usort($waTpqSudah, function($a, $b) {
            if ($b['jumlah'] !== $a['jumlah']) {
                return $b['jumlah'] - $a['jumlah'];
            }
            return strcmp($a['nama'], $b['nama']);
        });

        usort($waTpqBelum, function($a, $b) {
            return strcmp($a['nama'], $b['nama']);
        });

        $hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulanIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $waktuUpdate = $hariIndo[date('w')] . ', ' . date('d') . ' ' . $bulanIndo[(int)date('n')] . ' ' . date('Y') . ' - ' . date('H:i') . ' WIB';

        $waSummaryData = [
            'tahunAjaranFormatted' => $isAllTahunAjaran ? 'Semua Tahun Ajaran' : convertTahunAjaran($tahunAjaran),
            'tahunAjaranRaw' => $isAllTahunAjaran ? 'all' : $tahunAjaran,
            'totalPeserta' => $waTotalPeserta,
            'totalBatal' => $batalCount,
            'tpqSudah' => $waTpqSudah,
            'tpqBelum' => $waTpqBelum,
            'waktuUpdate' => $waktuUpdate
        ];

        $data = [
            'page_title' => 'Data Peserta Munaqosah',
            'peserta' => $peserta,
            'pesertaValid' => $pesertaValid,
            'pesertaPerluPerbaikan' => $pesertaPerluPerbaikan,
            'pesertaBelumDikonfirmasi' => $pesertaBelumDikonfirmasi,
            'pesertaPerluPerbaikanForModal' => $pesertaPerluPerbaikanForModal, // Untuk parsing di modal
            'dataKelas' => $dataKelas,
            'dataTpq' => $dataTpq,
            'tahunAjaran' => $tahunAjaran,
            'listTahunAjaran' => $tahunAjaranList,
            'total_status_valid' => $totalStatusValid,
            'total_status_perbaikan' => $totalStatusPerbaikan,
            'total_status_belum_dikonfirmasi' => $totalStatusBelumDikonfirmasi,
            'total_santri_terdaftar' => $totalSantriTerdaftar,
            'total_peserta_batal' => $totalPesertaBatal,
            'statistikPesertaPerTahun' => $statistikPesertaPerTahun,
            'statistikGroupedByTahun' => $statistikGroupedByTahun,
            'listKelurahanDesa' => $listKelurahanDesa,
            'hideTpqColumn' => $hideTpqColumn, // Flag untuk menyembunyikan kolom TPQ/Alamat
            'isOperator' => $isOperator, // Flag untuk menonaktifkan filter TPQ untuk operator
            'isAdmin' => $isAdmin, // Flag untuk admin
            'waSummaryData' => $waSummaryData, // Data ringkasan untuk WhatsApp
            'isAllTahunAjaran' => $isAllTahunAjaran, // Flag semua tahun ajaran
        ];
        return view('backend/Munaqosah/listPesertaMunaqosah', $data);
    }

    /**
     * Konfirmasi perbaikan data oleh operator/admin/panitia
     */
    public function konfirmasiPerbaikanPeserta()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        $id = $this->request->getPost('id');
        $keterangan = $this->request->getPost('keterangan');

        if (empty($id)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'ID peserta tidak boleh kosong'
            ]);
        }

        // Cek apakah peserta ada
        $peserta = $this->pesertaMunaqosahModel->find($id);
        if (empty($peserta)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data peserta tidak ditemukan'
            ]);
        }

        // Cek apakah status verifikasi adalah 'perlu_perbaikan'
        if ($peserta['status_verifikasi'] !== 'perlu_perbaikan') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Status verifikasi harus "perlu_perbaikan" untuk dapat dikonfirmasi'
            ]);
        }

        // Ambil user yang mengkonfirmasi
        $user = user();
        $confirmedBy = $user->username ?? $user->email ?? session()->get('username') ?? 'Unknown';

        // Update status menjadi 'valid'
        $updateData = [
            'status_verifikasi' => 'valid',
            'confirmed_at' => date('Y-m-d H:i:s'),
            'confirmed_by' => $confirmedBy
        ];

        if (!empty($keterangan)) {
            $updateData['keterangan'] = $keterangan;
        }

        if ($this->pesertaMunaqosahModel->update($id, $updateData)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Perbaikan data telah dikonfirmasi dan status diubah menjadi Valid'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengkonfirmasi perbaikan. Silakan coba lagi.'
            ]);
        }
    }

    /**
     * Menandai santri Batal mengikuti Munaqosah Final (Soft Cancel pada kolom keterangan)
     */
    public function batalkanPeserta()
    {
        try {
            $id = $this->request->getPost('id');
            $kategoriAlasan = $this->request->getPost('kategori_alasan') ?? 'lainnya';
            $alasan = trim($this->request->getPost('alasan') ?? '');

            if (empty($id)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'ID peserta tidak boleh kosong'
                ]);
            }

            if (empty($kategoriAlasan)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Kategori alasan pembatalan wajib dipilih'
                ]);
            }

            // Validasi: Wajib diisi HANYA jika kategori adalah "lainnya"
            if ($kategoriAlasan === 'lainnya' && empty($alasan)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Keterangan / rincian alasan wajib diisi jika memilih kategori "Lainnya"'
                ]);
            }

            // Jika bukan lainnya dan rincian kosong, isi dengan label kategori
            if (empty($alasan)) {
                $kategoriMap = [
                    'permintaan_wali' => 'Permintaan Orang Tua / Wali Santri',
                    'belum_siap' => 'Belum Siap Materi / Mental',
                    'sakit_keluarga' => 'Sakit / Urusan Keluarga',
                    'pindah_domisili' => 'Pindah Domisili / Keluar TPQ'
                ];
                $alasan = $kategoriMap[$kategoriAlasan] ?? 'Dibatalkan dari Munaqosah Final';
            }

            $peserta = $this->pesertaMunaqosahModel->find($id);
            if (empty($peserta)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data peserta tidak ditemukan'
                ]);
            }

            $isAdmin = in_groups('Admin');
            $isPanitia = in_groups('Panitia');
            $isOperator = in_groups('Operator');

            $sessionIdTpq = session()->get('IdTpq');
            // Jika Operator, pastikan peserta milik TPQ-nya
            if ($isOperator && !empty($sessionIdTpq) && $sessionIdTpq != 0) {
                if ((string)$peserta['IdTpq'] !== (string)$sessionIdTpq) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Akses ditolak: Anda hanya dapat membatalkan santri dari lembaga TPQ Anda sendiri.'
                    ]);
                }
            }

            // Cek apakah santri sudah memiliki nilai munaqosah final
            $hasNilaiFinal = $this->pesertaMunaqosahModel->hasNilaiMunaqosahFinal($peserta['IdSantri'], $peserta['IdTahunAjaran']);

            // INTEGRITAS DATA: Jika sudah ada nilai munaqosah final, operator dilarang membatalkan! Hanya Admin.
            if ($hasNilaiFinal && !$isAdmin) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Akses ditolak: Santri telah memiliki nilai Munaqosah Final. Demi integritas data ujian, operator lembaga tidak diizinkan membatalkan peserta ini. Silakan hubungi Admin FKPQ.'
                ]);
            }

            $user = user();
            $username = $user->username ?? $user->email ?? session()->get('username') ?? 'Operator';
            $roleName = $isAdmin ? 'Admin' : ($isPanitia ? 'Panitia' : 'Operator');

            $payloadBatal = [
                'status' => 'batal',
                'alasan' => $alasan,
                'kategori_alasan' => $kategoriAlasan,
                'batal_at' => date('Y-m-d H:i:s'),
                'batal_by' => $username,
                'role_by' => $roleName
            ];

            $newKeterangan = $this->pesertaMunaqosahModel->amendPembatalanKeterangan($peserta['keterangan'] ?? '', $payloadBatal);

            if ($this->pesertaMunaqosahModel->update($id, ['keterangan' => $newKeterangan])) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Santri berhasil ditandai Batal Munaqosah.'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal memperbarui status santri.'
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Memulihkan / mengaktifkan kembali santri yang sebelumnya dibatalkan
     */
    public function aktifkanPeserta()
    {
        try {
            $id = $this->request->getPost('id');

            if (empty($id)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'ID peserta tidak boleh kosong'
                ]);
            }

            $peserta = $this->pesertaMunaqosahModel->find($id);
            if (empty($peserta)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data peserta tidak ditemukan'
                ]);
            }

            $isAdmin = in_groups('Admin');
            $isPanitia = in_groups('Panitia');
            $isOperator = in_groups('Operator');

            $sessionIdTpq = session()->get('IdTpq');
            if ($isOperator && !empty($sessionIdTpq) && $sessionIdTpq != 0) {
                if ((string)$peserta['IdTpq'] !== (string)$sessionIdTpq) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Akses ditolak: Anda hanya dapat memulihkan santri dari lembaga TPQ Anda sendiri.'
                    ]);
                }
            }

            $hasNilaiFinal = $this->pesertaMunaqosahModel->hasNilaiMunaqosahFinal($peserta['IdSantri'], $peserta['IdTahunAjaran']);
            if ($hasNilaiFinal && !$isAdmin) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Akses ditolak: Santri telah memiliki nilai Munaqosah Final. Pemulihan status hanya dapat dilakukan oleh Admin FKPQ.'
                ]);
            }

            $currentPembatalan = $this->pesertaMunaqosahModel->parsePembatalanData($peserta['keterangan'] ?? '');

            $user = user();
            $username = $user->username ?? $user->email ?? session()->get('username') ?? 'Operator';
            $roleName = $isAdmin ? 'Admin' : ($isPanitia ? 'Panitia' : 'Operator');

            $payloadAktif = [
                'status' => 'aktif',
                'riwayat_batal' => $currentPembatalan['data'] ?? null,
                'pulih_at' => date('Y-m-d H:i:s'),
                'pulih_by' => $username,
                'role_by' => $roleName
            ];

            $newKeterangan = $this->pesertaMunaqosahModel->amendPembatalanKeterangan($peserta['keterangan'] ?? '', $payloadAktif);

            if ($this->pesertaMunaqosahModel->update($id, ['keterangan' => $newKeterangan])) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Status keikutsertaan santri berhasil diaktifkan kembali.'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal mengaktifkan kembali peserta.'
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    public function savePesertaMunaqosah()
    {
        $rules = [
            'IdSantri' => 'required',
            'IdTpq' => 'required',
            'IdTahunAjaran' => 'required'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors()
            ]);
        }

        // Normalisasi tahun ajaran - hapus garis miring jika ada (2025/2026 -> 20252026)
        try {
            $idTahunAjaran = $this->helpFunction->normalizeTahunAjaran($this->request->getPost('IdTahunAjaran'));
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Format tahun ajaran tidak valid',
                'errors' => ['IdTahunAjaran' => $e->getMessage()]
            ]);
        }

        // Cek apakah santri sudah terdaftar
        if ($this->pesertaMunaqosahModel->isPesertaExists(
            $this->request->getPost('IdSantri'),
            $idTahunAjaran
        )) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Santri sudah terdaftar sebagai peserta munaqosah'
            ]);
        }

        // Generate HasKey saat registrasi peserta
        $hasKey = $this->generateUniqueHasKey();

        $data = [
            'IdSantri' => $this->request->getPost('IdSantri'),
            'IdTpq' => $this->request->getPost('IdTpq'),
            'IdTahunAjaran' => $idTahunAjaran,
            'HasKey' => $hasKey
        ];

        if ($this->pesertaMunaqosahModel->save($data)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data peserta berhasil disimpan'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan data',
                'errors' => $this->pesertaMunaqosahModel->errors()
            ]);
        }
    }

    public function savePesertaMunaqosahMultiple()
    {
        $rules = [
            'santri_ids' => 'required',
            'IdTpq' => 'required',
            'IdTahunAjaran' => 'required'
        ];

        if (!$this->validate($rules)) {
            $validationErrors = $this->validator->getErrors();
            $detailedErrors = [];
            
            // Detail error untuk setiap field
            foreach ($validationErrors as $field => $error) {
                switch ($field) {
                    case 'santri_ids':
                        $detailedErrors[] = "Field 'santri_ids' tidak boleh kosong. Pastikan Anda telah memilih minimal satu santri.";
                        break;
                    case 'IdTpq':
                        $detailedErrors[] = "Field 'IdTpq' tidak boleh kosong. Pastikan TPQ telah dipilih.";
                        break;
                    case 'IdTahunAjaran':
                        $detailedErrors[] = "Field 'IdTahunAjaran' tidak boleh kosong. Pastikan tahun ajaran telah dipilih.";
                        break;
                    default:
                        $detailedErrors[] = "Field '{$field}': {$error}";
                        break;
                }
            }
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validationErrors,
                'detailed_errors' => $detailedErrors,
                'error_count' => count($validationErrors)
            ]);
        }

        $santriIds = $this->request->getPost('santri_ids');
        $idTpqList = $this->request->getPost('IdTpq'); // Sekarang berupa array

        // Normalisasi tahun ajaran - hapus garis miring jika ada (2025/2026 -> 20252026)
        try {
            $idTahunAjaran = $this->helpFunction->normalizeTahunAjaran($this->request->getPost('IdTahunAjaran'));
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Format tahun ajaran tidak valid',
                'errors' => ['IdTahunAjaran' => $e->getMessage()],
                'detailed_errors' => [$e->getMessage()],
                'error_count' => 1
            ]);
        }

        $successCount = 0;
        $errorCount = 0;
        $errors = [];

        // Buat mapping IdTpq untuk setiap santri
        $santriTpqMap = [];
        
        // Ambil data santri untuk mendapatkan IdTpq mereka
        $builder = $this->db->table('tbl_santri_baru');
        $builder->select('IdSantri, IdTpq');
        $builder->whereIn('IdSantri', $santriIds);
        $santriData = $builder->get()->getResultArray();
        
        // Buat mapping IdSantri -> IdTpq
        foreach ($santriData as $santri) {
            $santriTpqMap[$santri['IdSantri']] = $santri['IdTpq'];
        }

        foreach ($santriIds as $idSantri) {
            // Cek apakah santri sudah terdaftar
            if ($this->pesertaMunaqosahModel->isPesertaExists($idSantri, $idTahunAjaran)) {
                $errorCount++;
                $errors[] = "Santri ID {$idSantri} sudah terdaftar";
                continue;
            }

            // Gunakan IdTpq dari data santri, bukan dari input
            $idTpq = $santriTpqMap[$idSantri] ?? null;
            
            if (!$idTpq) {
                $errorCount++;
                $errors[] = "Santri ID {$idSantri} tidak memiliki data TPQ yang valid";
                continue;
            }

            // Generate HasKey saat registrasi peserta
            $hasKey = $this->generateUniqueHasKey();

            $data = [
                'IdSantri' => $idSantri,
                'IdTpq' => $idTpq,
                'IdTahunAjaran' => $idTahunAjaran,
                'HasKey' => $hasKey
            ];

            if ($this->pesertaMunaqosahModel->save($data)) {
                $successCount++;
            } else {
                $errorCount++;
                $errors[] = "Gagal menyimpan santri ID {$idSantri}";
            }
        }

        if ($successCount > 0) {
            $message = "Berhasil menyimpan {$successCount} peserta";
            if ($errorCount > 0) {
                $message .= ", {$errorCount} gagal";
            }
            
            return $this->response->setJSON([
                'success' => true,
                'message' => $message,
                'success_count' => $successCount,
                'error_count' => $errorCount,
                'detailed_errors' => $errors
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan semua data',
                'detailed_errors' => $errors
            ]);
        }
    }


    // ==================== MATERI MUNAQOSAH ====================

    public function materiMunaqosah()
    {
        // Get materi relation dari materiMunaqosahModel
        $materi = $this->materiMunaqosahModel->getMateriWithRelations();
        // Get materi pelajaran dari materiPelajaranModel
        $materiPelajaran = $this->materiPelajaranModel->findAll();
        // Get grup materi aktif
        $grupMateriAktif = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();

        // Mapping kategori materi pelajaran ke master kategori munaqosah
        $kategoriMaster = $this->munaqosahKategoriModel
            ->select('IdKategoriMateri, NamaKategoriMateri')
            ->findAll();

        $kategoriNameMap = [];
        foreach ($kategoriMaster as $km) {
            $kategoriNameMap[$km['IdKategoriMateri']] = $km['NamaKategoriMateri'];
        }

        foreach ($materiPelajaran as &$mp) {
            $kategoriLabel = $mp['Kategori'] ?? null;
            $idKategori = $this->mapKategoriToId($kategoriLabel);

            $mp['IdKategoriMateri'] = $idKategori;
            if ($idKategori && isset($kategoriNameMap[$idKategori])) {
                $mp['NamaKategoriMateri'] = $kategoriNameMap[$idKategori];
            } else {
                $mp['NamaKategoriMateri'] = $kategoriLabel ?? '-';
            }
        }
        unset($mp);

        $data = [
            'page_title' => 'Data Materi Munaqosah',
            'materi' => $materi,
            'materiPelajaran' => $materiPelajaran,
            'grupMateriAktif' => $grupMateriAktif
        ];
        return view('backend/Munaqosah/listMateriMunaqosah', $data);
    }

    public function saveMateriMunaqosah()
    {
        $rules = [
            'IdMateri' => 'required',
            'IdKategoriMateri' => 'required'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors()
            ]);
        }

        $data = [
            'IdMateri' => $this->request->getPost('IdMateri'),
            'IdKategoriMateri' => $this->request->getPost('IdKategoriMateri')
        ];

        if ($this->materiMunaqosahModel->save($data)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data materi berhasil disimpan'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan data',
                'errors' => $this->materiMunaqosahModel->errors()
            ]);
        }
    }

    public function saveMateriBatch()
    {
        $materiArray = $this->request->getPost('materi');

        if (!is_array($materiArray) || empty($materiArray)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Pilih minimal satu materi'
            ]);
        }

        // Validasi data
        $validMateri = [];
        $errors = [];

        foreach ($materiArray as $materi) {
            $idMateri = $materi['IdMateri'] ?? null;
            $idGrupMateri = $materi['IdGrupMateriUjian'] ?? null;
            $idKategoriMateri = $materi['IdKategoriMateri'] ?? null;

            if (empty($idMateri) || empty($idGrupMateri)) {
                $errors[] = "ID Materi dan ID Grup Materi Ujian harus diisi";
                continue;
            }

            if (empty($idKategoriMateri)) {
                $kategoriLabel = $materi['KategoriMateri'] ?? $materi['Kategori'] ?? null;
                $idKategoriMateri = $this->mapKategoriToId($kategoriLabel);
            } else {
                $idKategoriMateri = strtoupper(trim($idKategoriMateri));
            }

            if (empty($idKategoriMateri)) {
                $label = $materi['KategoriMateri'] ?? $materi['Kategori'] ?? '-';
                $errors[] = "Kategori materi '{$label}' belum memiliki mapping IdKategoriMateri yang valid";
                continue;
            }

            $materi['IdMateri'] = $idMateri;
            $materi['IdKategoriMateri'] = $idKategoriMateri;
            $materi['IdGrupMateriUjian'] = $idGrupMateri;

            $validMateri[] = $materi;
        }

        if (empty($validMateri)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak ada data materi yang valid',
                'errors' => $errors
            ]);
        }

        // Cek duplikasi
        $idMateriArray = array_column($validMateri, 'IdMateri');
        $duplicateMateri = $this->materiMunaqosahModel->checkDuplicateMateri($idMateriArray);
        
        if (!empty($duplicateMateri)) {
            // Ambil info materi yang duplikat
            $materiInfo = $this->materiMunaqosahModel->getMateriInfo($duplicateMateri);
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terdapat materi yang sudah ada di sistem',
                'duplicate_check' => true,
                'duplicate_materi' => $duplicateMateri,
                'materi_info' => $materiInfo,
                'errors' => $errors
            ]);
        }

        // Simpan data jika tidak ada duplikasi
        $savedCount = 0;
        $saveErrors = [];

        foreach ($validMateri as $materi) {
            $data = [
                'IdMateri' => $materi['IdMateri'],
                'IdKategoriMateri' => $materi['IdKategoriMateri'],
                'IdGrupMateriUjian' => $materi['IdGrupMateriUjian'],
                'Status' => 'Aktif'
            ];

            if ($this->materiMunaqosahModel->save($data)) {
                $savedCount++;
            } else {
                $saveErrors[] = "Gagal menyimpan materi ID: " . $materi['IdMateri'];
            }
        }
        
        if ($savedCount > 0) {
            return $this->response->setJSON([
                'success' => true,
                'message' => "Berhasil menyimpan $savedCount materi",
                'saved_count' => $savedCount,
                'errors' => array_merge($errors, $saveErrors)
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Gagal menyimpan semua materi',
            'errors' => array_merge($errors, $saveErrors)
        ]);
    }

    public function saveMateriBatchWithConfirmation()
    {
        $materiArray = $this->request->getPost('materi');
        $skipDuplicates = $this->request->getPost('skip_duplicates') === 'true';

        if (!is_array($materiArray) || empty($materiArray)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Pilih minimal satu materi'
            ]);
        }

        // Validasi data
        $validMateri = [];
        $errors = [];

        foreach ($materiArray as $materi) {
            $idMateri = $materi['IdMateri'] ?? null;
            $idGrupMateri = $materi['IdGrupMateriUjian'] ?? null;
            $idKategoriMateri = $materi['IdKategoriMateri'] ?? null;

            if (empty($idMateri) || empty($idGrupMateri)) {
                $errors[] = "ID Materi dan ID Grup Materi Ujian harus diisi";
                continue;
            }

            if (empty($idKategoriMateri)) {
                $kategoriLabel = $materi['KategoriMateri'] ?? $materi['Kategori'] ?? null;
                $idKategoriMateri = $this->mapKategoriToId($kategoriLabel);
            } else {
                $idKategoriMateri = strtoupper(trim($idKategoriMateri));
            }

            if (empty($idKategoriMateri)) {
                $label = $materi['KategoriMateri'] ?? $materi['Kategori'] ?? '-';
                $errors[] = "Kategori materi '{$label}' belum memiliki mapping IdKategoriMateri yang valid";
                continue;
            }

            $materi['IdMateri'] = $idMateri;
            $materi['IdKategoriMateri'] = $idKategoriMateri;
            $materi['IdGrupMateriUjian'] = $idGrupMateri;

            $validMateri[] = $materi;
        }

        if (empty($validMateri)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak ada data materi yang valid',
                'errors' => $errors
            ]);
        }

        // Cek duplikasi
        $idMateriArray = array_column($validMateri, 'IdMateri');
        $duplicateMateri = $this->materiMunaqosahModel->checkDuplicateMateri($idMateriArray);
        
        if (!empty($duplicateMateri) && !$skipDuplicates) {
            // Ambil info materi yang duplikat
            $materiInfo = $this->materiMunaqosahModel->getMateriInfo($duplicateMateri);
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terdapat materi yang sudah ada di sistem',
                'duplicate_check' => true,
                'duplicate_materi' => $duplicateMateri,
                'materi_info' => $materiInfo,
                'errors' => $errors
            ]);
        }

        // Filter materi yang tidak duplikat jika skip_duplicates = true
        $materiToSave = $validMateri;
        if ($skipDuplicates && !empty($duplicateMateri)) {
            $materiToSave = array_filter($validMateri, function($materi) use ($duplicateMateri) {
                return !in_array($materi['IdMateri'], $duplicateMateri);
            });
        }

        // Simpan data
        $savedCount = 0;
        $saveErrors = [];

        foreach ($materiToSave as $materi) {
            $data = [
                'IdMateri' => $materi['IdMateri'],
                'IdKategoriMateri' => $materi['IdKategoriMateri'],
                'IdGrupMateriUjian' => $materi['IdGrupMateriUjian'],
                'Status' => 'Aktif'
            ];

            if ($this->materiMunaqosahModel->save($data)) {
                $savedCount++;
            } else {
                $saveErrors[] = "Gagal menyimpan materi ID: " . $materi['IdMateri'];
            }
        }

        $message = "Berhasil menyimpan $savedCount materi";
        if ($skipDuplicates && !empty($duplicateMateri)) {
            $skippedCount = count($duplicateMateri);
            $message .= " (Melewati $skippedCount materi yang sudah ada)";
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => $message,
            'saved_count' => $savedCount,
            'skipped_count' => $skipDuplicates && !empty($duplicateMateri) ? count($duplicateMateri) : 0,
            'errors' => array_merge($errors, $saveErrors)
        ]);
    }

    public function updateMateriMunaqosah($id)
    {
        $rules = [
            'IdGrupMateriUjian' => 'required',
            'Status' => 'required'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors()
            ]);
        }

        $data = [
            'IdGrupMateriUjian' => $this->request->getPost('IdGrupMateriUjian'),
            'Status' => $this->request->getPost('Status')
        ];

        if ($this->materiMunaqosahModel->update($id, $data)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data materi berhasil diupdate'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengupdate data',
                'errors' => $this->materiMunaqosahModel->errors()
            ]);
        }
    }

    public function deleteMateriMunaqosah($id)
    {
        // Ambil data materi yang akan dihapus
        $materi = $this->materiMunaqosahModel->find($id);
        if (!$materi) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data materi tidak ditemukan'
            ]);
        }

        // Cek apakah IdMateri sudah digunakan di tabel nilai
        $isUsed = $this->materiMunaqosahModel->checkMateriUsedInNilai($materi['IdMateri']);
        
        if ($isUsed) {
            // Ambil informasi penggunaan
            $usageInfo = $this->materiMunaqosahModel->getMateriUsageInfo($materi['IdMateri']);
            $usageCount = $usageInfo ? $usageInfo->usage_count : 0;
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Materi tidak dapat dihapus karena sudah digunakan',
                'blocked_delete' => true,
                'usage_count' => $usageCount,
                'materi_info' => [
                    'IdMateri' => $materi['IdMateri'],
                    'IdGrupMateriUjian' => $materi['IdGrupMateriUjian']
                ]
            ]);
        }

        // Jika tidak digunakan, lanjutkan delete
        if ($this->materiMunaqosahModel->delete($id)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data materi berhasil dihapus'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus data'
            ]);
        }
    }

    // ==================== GRUP MATERI UJIAN ====================

    public function grupMateriUjian()
    {
        $data = [
            'page_title' => 'Data Grup Materi Ujian',
            'grupMateri' => $this->grupMateriUjiMunaqosahModel->findAll()
        ];
        return view('backend/Munaqosah/listGrupMateriUjian', $data);
    }

    public function saveIdGrupMateriUjian()
    {
        $rules = [
            'IdIdGrupMateriUjian' => 'required|max_length[50]|is_unique[tbl_munaqosah_grup_materi_uji.IdIdGrupMateriUjian]',
            'NamaMateriGrup' => 'required|max_length[100]',
            'Status' => 'required|in_list[Aktif,Tidak Aktif]'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors()
            ]);
        }

        // Konversi nama materi grup ke huruf kapital
        $namaMateriGrup = strtoupper($this->request->getPost('NamaMateriGrup'));
        
        // Cek apakah nama grup materi sudah ada (case insensitive)
        $existingGrup = $this->grupMateriUjiMunaqosahModel->checkNamaMateriGrupExists($namaMateriGrup);
        
        if ($existingGrup) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nama grup materi sudah ada',
                'duplicate_name' => true,
                'existing_name' => $existingGrup->NamaMateriGrup,
                'suggestion' => 'Gunakan nama yang berbeda untuk grup materi ini'
            ]);
        }

        $data = [
            'IdIdGrupMateriUjian' => $this->request->getPost('IdIdGrupMateriUjian'),
            'NamaMateriGrup' => $namaMateriGrup,
            'Status' => $this->request->getPost('Status')
        ];

        if ($this->grupMateriUjiMunaqosahModel->save($data)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data grup materi ujian berhasil disimpan'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan data',
                'errors' => $this->grupMateriUjiMunaqosahModel->errors()
            ]);
        }
    }

    public function updateIdGrupMateriUjian($id)
    {
        $rules = [
            'NamaMateriGrup' => 'required|max_length[100]',
            'Status' => 'required|in_list[Aktif,Tidak Aktif]'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors()
            ]);
        }

        // Konversi nama materi grup ke huruf kapital
        $namaMateriGrup = strtoupper($this->request->getPost('NamaMateriGrup'));
        
        // Cek apakah nama grup materi sudah ada (case insensitive) - exclude current record
        $existingGrup = $this->grupMateriUjiMunaqosahModel->checkNamaMateriGrupExists($namaMateriGrup, $id);
        
        if ($existingGrup) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nama grup materi sudah ada',
                'duplicate_name' => true,
                'existing_name' => $existingGrup->NamaMateriGrup,
                'suggestion' => 'Gunakan nama yang berbeda untuk grup materi ini'
            ]);
        }

        $data = [
            'NamaMateriGrup' => $namaMateriGrup,
            'Status' => $this->request->getPost('Status')
        ];

        if ($this->grupMateriUjiMunaqosahModel->update($id, $data)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data grup materi ujian berhasil diupdate'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengupdate data',
                'errors' => $this->grupMateriUjiMunaqosahModel->errors()
            ]);
        }
    }

    public function deleteIdGrupMateriUjian($id)
    {
        // Ambil data grup materi yang akan dihapus
        $grupMateri = $this->grupMateriUjiMunaqosahModel->find($id);
        if (!$grupMateri) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data grup materi tidak ditemukan'
            ]);
        }

        // Cek apakah IdIdGrupMateriUjian sudah digunakan di tabel materi
        $isUsed = $this->grupMateriUjiMunaqosahModel->checkGrupMateriUsed($grupMateri['IdIdGrupMateriUjian']);
        
        if ($isUsed) {
            // Ambil informasi penggunaan
            $usageInfo = $this->grupMateriUjiMunaqosahModel->getGrupMateriUsageInfo($grupMateri['IdIdGrupMateriUjian']);
            $usageCount = $usageInfo ? $usageInfo->usage_count : 0;
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Grup materi tidak dapat dihapus karena sudah digunakan',
                'blocked_delete' => true,
                'usage_count' => $usageCount,
                'grup_info' => [
                    'IdIdGrupMateriUjian' => $grupMateri['IdIdGrupMateriUjian'],
                    'NamaMateriGrup' => $grupMateri['NamaMateriGrup']
                ]
            ]);
        }

        // Jika tidak digunakan, lanjutkan delete
        if ($this->grupMateriUjiMunaqosahModel->delete($id)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data grup materi berhasil dihapus'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus data'
            ]);
        }
    }

    public function getGrupMateriAktif()
    {
        $grupMateri = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();
        return $this->response->setJSON($grupMateri);
    }

    public function getNextIdGrupMateriUjian()
    {
        $nextId = $this->grupMateriUjiMunaqosahModel->generateNextIdGrupMateriUjian();
        return $this->response->setJSON([
            'success' => true,
            'next_id' => $nextId
        ]);
    }

    // ==================== API METHODS ====================

    public function getSantriData($idKelas, $idTpq, $idTahunAjaranParam = null)
    {
        // Ambil IdTpq dari session jika user bukan admin
        $sessionIdTpq = session()->get('IdTpq');
        
        // Jika ada session IdTpq (user bukan admin), gunakan session IdTpq
        if ($sessionIdTpq) {
            $idTpq = $sessionIdTpq;
        }
        
        // Handle parameter 0 untuk "semua"
        $filterTpq = ($idTpq == 0) ? 0 : $idTpq;
        $filterKelas = ($idKelas == 0) ? 0 : $idKelas;

        // Ambil tahun ajaran dari parameter route atau query GET ?tahun_ajaran=...
        $tahunAjaranInput = $idTahunAjaranParam ?? $this->request->getGet('tahun_ajaran');

        // Jika tidak ada atau bernilai "all", gunakan tahun ajaran saat ini
        if (empty($tahunAjaranInput) || $tahunAjaranInput === 'all') {
            $tahunAjaranInput = $this->helpFunction->getTahunAjaranSaatIni();
        }

        // Normalisasi tahun ajaran
        $idTahunAjaran = $this->helpFunction->normalizeTahunAjaran($tahunAjaranInput);

        // Ambil data santri dengan IdTahunAjaran eksplisit (memfilter tbl_kelas_santri aktif)
        $santri = $this->helpFunction->getDataSantriStatus(1, $filterTpq, $filterKelas, $idTahunAjaran);

        // Ambil semua IdSantri yang sudah terdaftar sebagai peserta munaqosah
        $pesertaTerdaftar = $this->pesertaMunaqosahModel
            ->where('IdTahunAjaran', $idTahunAjaran)
            ->findAll();

        // Buat array IdSantri yang sudah terdaftar untuk pengecekan cepat
        $idSantriTerdaftar = [];
        foreach ($pesertaTerdaftar as $peserta) {
            $idSantriTerdaftar[$peserta['IdSantri']] = true;
        }

        // Deduplikasi data santri jika ada duplikat IdSantri
        $uniqueSantri = [];
        foreach ($santri as $item) {
            if (!isset($uniqueSantri[$item['IdSantri']])) {
                $uniqueSantri[$item['IdSantri']] = $item;
            }
        }
        $santri = array_values($uniqueSantri);

        // Tambahkan status untuk setiap santri
        foreach ($santri as &$item) {
            $item['sudah_terdaftar'] = isset($idSantriTerdaftar[$item['IdSantri']]);
            $item['status_peserta'] = $item['sudah_terdaftar'] ? 'Sudah Terdaftar' : 'Belum Terdaftar';
        }
        unset($item); // Hapus reference

        return $this->response->setJSON($santri);
    }

    public function getTpqData()
    {
        $tpq = $this->tpqModel->findAll();
        return $this->response->setJSON($tpq);
    }

    public function getGuruData()
    {
        $guru = $this->guruModel->findAll();
        return $this->response->setJSON($guru);
    }

    public function getMateriData()
    {
        $materi = $this->materiPelajaranModel->findAll();
        return $this->response->setJSON($materi);
    }

    public function getStatistikData()
    {
        helper('munaqosah');
        $statistik = getStatistikMunaqosah();
        return $this->response->setJSON($statistik);
    }

    public function getNilaiByPeserta($noPeserta)
    {
        $nilai = $this->nilaiMunaqosahModel->getNilaiByPeserta($noPeserta);
        return $this->response->setJSON($nilai);
    }

    public function getAntrianByStatus($status)
    {
        $tahunAjaran = session()->get('IdTahunAjaran') ?? '2024/2025';
        
        if ($status == 'belum') {
            $antrian = $this->antrianMunaqosahModel->getAntrianBelumSelesai($tahunAjaran);
        } else {
            $antrian = $this->antrianMunaqosahModel->getAntrianSelesai($tahunAjaran);
        }
        
        return $this->response->setJSON($antrian);
    }

    public function getBobotByTahunAjaran($tahunAjaran)
    {
        $bobot = $this->bobotNilaiMunaqosahModel->getBobotByTahunAjaran($tahunAjaran);
        return $this->response->setJSON($bobot);
    }

    public function getPesertaByTpq($idTpq)
    {
        $tahunAjaran = session()->get('IdTahunAjaran') ?? '2024/2025';
        $peserta = $this->pesertaMunaqosahModel->getPesertaByTpq($idTpq, $tahunAjaran);
        return $this->response->setJSON($peserta);
    }

    public function checkDataTerkait($idSantri)
    {
        try {
            $dataTerkait = [];
            $db = \Config\Database::connect();

            // Ambil data peserta untuk mendapatkan IdTahunAjaran
            $peserta = $this->pesertaMunaqosahModel->where('IdSantri', $idSantri)->first();
            if (!$peserta) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data peserta tidak ditemukan'
                ]);
            }

            $idTahunAjaran = $peserta['IdTahunAjaran'] ?? null;

            // Cek di tbl_munaqosah_registrasi_uji
            $registrasiBuilder = $db->table('tbl_munaqosah_registrasi_uji')
                ->where('IdSantri', $idSantri);

            if ($idTahunAjaran) {
                $registrasiBuilder->where('IdTahunAjaran', $idTahunAjaran);
            }

            $registrasiUji = $registrasiBuilder->get()->getResultArray();

            if (!empty($registrasiUji)) {
                // Hitung jumlah registrasi per type ujian
                $registrasiByType = [];
                foreach ($registrasiUji as $reg) {
                    $type = $reg['TypeUjian'] ?? 'unknown';
                    if (!isset($registrasiByType[$type])) {
                        $registrasiByType[$type] = 0;
                    }
                    $registrasiByType[$type]++;
                }

                $dataTerkait['registrasi_uji'] = [
                    'count' => count($registrasiUji),
                    'data' => $registrasiUji,
                    'by_type' => $registrasiByType
                ];
            }

            // Cek di tbl_munaqosah_nilai
            $nilaiBuilder = $db->table('tbl_munaqosah_nilai')
                ->where('IdSantri', $idSantri);

            if ($idTahunAjaran) {
                $nilaiBuilder->where('IdTahunAjaran', $idTahunAjaran);
            }

            $nilaiMunaqosah = $nilaiBuilder->get()->getResultArray();
            
            $hasNilaiFinal = false;
            $hasNilaiPra = false;
            if (!empty($nilaiMunaqosah)) {
                $nilaiByType = [];
                foreach ($nilaiMunaqosah as $n) {
                    $type = $n['TypeUjian'] ?? 'munaqosah';
                    if (!isset($nilaiByType[$type])) {
                        $nilaiByType[$type] = 0;
                    }
                    $nilaiByType[$type]++;
                    if ($type === 'munaqosah') {
                        $hasNilaiFinal = true;
                    } elseif ($type === 'pra-munaqosah') {
                        $hasNilaiPra = true;
                    }
                }
                $dataTerkait['nilai_munaqosah'] = [
                    'count' => count($nilaiMunaqosah),
                    'data' => $nilaiMunaqosah,
                    'by_type' => $nilaiByType,
                    'has_nilai_final' => $hasNilaiFinal,
                    'has_nilai_pra' => $hasNilaiPra
                ];
            }

            $isAdmin = in_groups('Admin');
            if ($hasNilaiFinal && !$isAdmin) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Santri telah memiliki nilai Munaqosah Final. Demi integritas data ujian, penghapusan hanya dapat dilakukan oleh Admin FKPQ.'
                ]);
            }

            // Cek di tbl_munaqosah_antrian
            $antrianBuilder = $db->table('tbl_munaqosah_antrian')
                ->where('IdSantri', $idSantri);

            if ($idTahunAjaran) {
                $antrianBuilder->where('IdTahunAjaran', $idTahunAjaran);
            }

            $antrianMunaqosah = $antrianBuilder->get()->getResultArray();
            
            if (!empty($antrianMunaqosah)) {
                $dataTerkait['antrian_munaqosah'] = [
                    'count' => count($antrianMunaqosah),
                    'data' => $antrianMunaqosah
                ];
            }

            // Tentukan status aman/tidak aman
            $isAman = empty($dataTerkait);
            $statusColor = $isAman ? 'success' : 'danger';
            $statusText = $isAman ? 'Aman untuk dihapus' : 'Tidak aman untuk dihapus';

            return $this->response->setJSON([
                'success' => true,
                'data_terkait' => $dataTerkait,
                'total_terkait' => count($dataTerkait),
                'is_aman' => $isAman,
                'status_color' => $statusColor,
                'status_text' => $statusText
            ]);
            
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengecek data terkait: ' . $e->getMessage()
            ]);
        }
    }

    public function deletePesertaMunaqosah($id)
    {
        try {
            // Ambil data peserta untuk mendapatkan IdSantri
            $peserta = $this->pesertaMunaqosahModel->find($id);
            if (!$peserta) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data peserta tidak ditemukan'
                ]);
            }
            
            $idSantri = $peserta['IdSantri'];
            $idTahunAjaran = $peserta['IdTahunAjaran'] ?? null;

            $isAdmin = in_groups('Admin');
            $isPanitia = in_groups('Panitia');
            $isOperator = in_groups('Operator');
            $sessionIdTpq = session()->get('IdTpq');

            // Cek kepemilikan TPQ untuk operator
            if ($isOperator && !empty($sessionIdTpq) && $sessionIdTpq != 0) {
                if ((string)$peserta['IdTpq'] !== (string)$sessionIdTpq) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Akses ditolak: Anda hanya dapat menghapus santri dari lembaga TPQ Anda sendiri.'
                    ]);
                }
            }

            // Cek apakah ada nilai munaqosah final
            $hasNilaiFinal = $this->pesertaMunaqosahModel->hasNilaiMunaqosahFinal($idSantri, $idTahunAjaran);
            if ($hasNilaiFinal && !$isAdmin) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Akses ditolak: Santri telah memiliki nilai Munaqosah Final. Demi integritas data, penghapusan hanya dapat dilakukan oleh Admin FKPQ.'
                ]);
            }

            $db = \Config\Database::connect();
            $db->transStart();

            // 1. Hapus data nilai
            $nilaiBuilder = $db->table('tbl_munaqosah_nilai')->where('IdSantri', $idSantri);
            if (!empty($idTahunAjaran)) {
                $nilaiBuilder->where('IdTahunAjaran', $idTahunAjaran);
            }
            $nilaiBuilder->delete();

            // 2. Hapus data antrian
            $antrianBuilder = $db->table('tbl_munaqosah_antrian')->where('IdSantri', $idSantri);
            if (!empty($idTahunAjaran)) {
                $antrianBuilder->where('IdTahunAjaran', $idTahunAjaran);
            }
            $antrianBuilder->delete();

            // 3. Hapus data registrasi uji
            $regBuilder = $db->table('tbl_munaqosah_registrasi_uji')->where('IdSantri', $idSantri);
            if (!empty($idTahunAjaran)) {
                $regBuilder->where('IdTahunAjaran', $idTahunAjaran);
            }
            $regBuilder->delete();

            // 4. Hapus peserta munaqosah
            $this->pesertaMunaqosahModel->delete($id);

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menghapus data peserta dari database.'
                ]);
            }
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Peserta dan seluruh data ujian terkait berhasil dihapus permanen'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus peserta: ' . $e->getMessage()
            ]);
        }
    }

    public function deletePesertaBySantri($idSantri)
    {
        try {
            // Cari peserta munaqosah berdasarkan IdSantri
            $peserta = $this->pesertaMunaqosahModel->where('IdSantri', $idSantri)->first();
            if (!$peserta) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data peserta tidak ditemukan'
                ]);
            }

            $idTahunAjaran = $peserta['IdTahunAjaran'] ?? null;

            $isAdmin = in_groups('Admin');
            $isPanitia = in_groups('Panitia');
            $isOperator = in_groups('Operator');
            $sessionIdTpq = session()->get('IdTpq');

            // Cek kepemilikan TPQ untuk operator
            if ($isOperator && !empty($sessionIdTpq) && $sessionIdTpq != 0) {
                if ((string)$peserta['IdTpq'] !== (string)$sessionIdTpq) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Akses ditolak: Anda hanya dapat menghapus santri dari lembaga TPQ Anda sendiri.'
                    ]);
                }
            }

            // Cek apakah ada nilai munaqosah final
            $hasNilaiFinal = $this->pesertaMunaqosahModel->hasNilaiMunaqosahFinal($idSantri, $idTahunAjaran);
            if ($hasNilaiFinal && !$isAdmin) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Akses ditolak: Santri telah memiliki nilai Munaqosah Final. Demi integritas data ujian, penghapusan hanya dapat dilakukan oleh Admin FKPQ.'
                ]);
            }

            $db = \Config\Database::connect();

            // Mulai transaksi
            $db->transStart();

            // Hapus data terkait terlebih dahulu (dengan filter tahun ajaran jika ada)

            // 1. Hapus data nilai
            $nilaiBuilder = $db->table('tbl_munaqosah_nilai')->where('IdSantri', $idSantri);
            if ($idTahunAjaran) {
                $nilaiBuilder->where('IdTahunAjaran', $idTahunAjaran);
            }
            $nilaiBuilder->delete();

            // 2. Hapus data antrian
            $antrianBuilder = $db->table('tbl_munaqosah_antrian')->where('IdSantri', $idSantri);
            if ($idTahunAjaran) {
                $antrianBuilder->where('IdTahunAjaran', $idTahunAjaran);
            }
            $antrianBuilder->delete();

            // 3. Hapus data registrasi uji
            $registrasiBuilder = $db->table('tbl_munaqosah_registrasi_uji')->where('IdSantri', $idSantri);
            if ($idTahunAjaran) {
                $registrasiBuilder->where('IdTahunAjaran', $idTahunAjaran);
            }
            $registrasiBuilder->delete();

            // 4. Hapus peserta munaqosah
            $this->pesertaMunaqosahModel->where('IdSantri', $idSantri)->delete();

            // Selesaikan transaksi
            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menghapus data. Transaksi database gagal.'
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Peserta dan semua data terkait (registrasi, nilai, antrian) berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus peserta: ' . $e->getMessage()
            ]);
        }
    }

    public function updateStatusMateri($id)
    {
        try {
            // Debug: Log input data
            log_message('debug', 'Update Status Request - ID: ' . $id);
            log_message('debug', 'POST Data: ' . json_encode($this->request->getPost()));
            log_message('debug', 'Request Method: ' . $this->request->getMethod());
            log_message('debug', 'Request URI: ' . $this->request->getUri());
            
            $rules = [
                'status' => 'required|in_list[Aktif,Tidak Aktif]'
            ];

            if (!$this->validate($rules)) {
                log_message('error', 'Validation failed: ' . json_encode($this->validator->getErrors()));
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $this->validator->getErrors()
                ]);
            }

            // Check if record exists
            $materi = $this->materiMunaqosahModel->find($id);
            if (!$materi) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data materi tidak ditemukan'
                ]);
            }

            $data = [
                'Status' => $this->request->getPost('status')
            ];

            log_message('debug', 'Update data: ' . json_encode($data));

            if ($this->materiMunaqosahModel->update($id, $data)) {
                log_message('info', 'Status updated successfully for ID: ' . $id);
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Status materi berhasil diupdate'
                ]);
            } else {
                log_message('error', 'Failed to update status: ' . json_encode($this->materiMunaqosahModel->errors()));
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal mengupdate status materi',
                    'errors' => $this->materiMunaqosahModel->errors()
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Exception in updateStatusMateri: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }


    public function updateGrupMateri($id)
    {
        try {
            // Debug: Log input data
            log_message('debug', 'Update Grup Materi Request - ID: ' . $id);
            log_message('debug', 'POST Data: ' . json_encode($this->request->getPost()));
            log_message('debug', 'Request Method: ' . $this->request->getMethod());
            log_message('debug', 'Request URI: ' . $this->request->getUri());
            
            $rules = [
                'IdGrupMateriUjian' => 'required|max_length[50]'
            ];

            if (!$this->validate($rules)) {
                log_message('error', 'Validation failed: ' . json_encode($this->validator->getErrors()));
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $this->validator->getErrors()
                ]);
            }

            // Check if record exists
            $materi = $this->materiMunaqosahModel->find($id);
            if (!$materi) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data materi tidak ditemukan'
                ]);
            }

            // Check if new grup exists
            $grupExists = $this->grupMateriUjiMunaqosahModel->where('IdGrupMateriUjian', $this->request->getPost('IdGrupMateriUjian'))->first();
            if (!$grupExists) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Grup materi ujian tidak ditemukan'
                ]);
            }

            $data = [
                'IdGrupMateriUjian' => $this->request->getPost('IdGrupMateriUjian')
            ];

            log_message('debug', 'Update data: ' . json_encode($data));

            if ($this->materiMunaqosahModel->update($id, $data)) {
                log_message('info', 'Grup materi updated successfully for ID: ' . $id);
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Grup materi ujian berhasil diupdate'
                ]);
            } else {
                log_message('error', 'Failed to update grup materi: ' . json_encode($this->materiMunaqosahModel->errors()));
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal mengupdate grup materi ujian',
                    'errors' => $this->materiMunaqosahModel->errors()
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Exception in updateGrupMateri: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    public function saveBobotBatch()
    {
        try {
            $data = $this->request->getPost('data');
            
            if (!$data || !is_array($data)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data tidak valid'
                ]);
            }

            $bobotNilaiModel = new \App\Models\MunaqosahBobotNilaiModel();

            $kategoriList = $this->munaqosahKategoriModel
                ->select('IdKategoriMateri')
                ->findAll();
            $allowedKategori = array_column($kategoriList, 'IdKategoriMateri');

            $sanitizedData = [];
            foreach ($data as $item) {
                if (empty($item['IdTahunAjaran']) || empty($item['IdKategoriMateri']) || !isset($item['NilaiBobot'])) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Data tidak lengkap'
                    ]);
                }

                $idKategori = strtoupper($item['IdKategoriMateri']);
                if (!in_array($idKategori, $allowedKategori, true)) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Kategori materi dengan ID ' . $idKategori . ' tidak ditemukan'
                    ]);
                }

                $sanitizedData[] = [
                    'IdTahunAjaran' => $item['IdTahunAjaran'],
                    'IdKategoriMateri' => $idKategori,
                    'NilaiBobot' => $item['NilaiBobot']
                ];
            }

            // Hapus data lama untuk tahun ajaran yang sama
            $tahunAjaran = $sanitizedData[0]['IdTahunAjaran'];
            $bobotNilaiModel->where('IdTahunAjaran', $tahunAjaran)->delete();

            // Simpan data baru
            if ($bobotNilaiModel->insertBatch($sanitizedData)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data bobot nilai berhasil disimpan'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan data bobot nilai'
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    public function deleteBobotByTahun()
    {
        try {
            $tahunAjaran = $this->request->getPost('IdTahunAjaran');
            
            if (!$tahunAjaran) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tahun ajaran tidak boleh kosong'
                ]);
            }

            $bobotNilaiModel = new \App\Models\MunaqosahBobotNilaiModel();
            
            if ($bobotNilaiModel->where('IdTahunAjaran', $tahunAjaran)->delete()) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data bobot nilai berhasil dihapus'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menghapus data bobot nilai'
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    public function getDefaultBobot()
    {
        try {
            $bobotNilaiModel = new \App\Models\MunaqosahBobotNilaiModel();

            // Ambil data default dari database
            $defaultData = $bobotNilaiModel->getDefaultBobot();
            
            if (empty($defaultData)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data default tidak ditemukan'
                ]);
            }
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $defaultData,
                'message' => 'Data default berhasil diambil'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    public function duplicateDefaultBobot()
    {
        try {
            $tahunAjaran = $this->request->getPost('IdTahunAjaran');
            
            if (!$tahunAjaran) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tahun ajaran tidak boleh kosong'
                ]);
            }

            $bobotNilaiModel = new \App\Models\MunaqosahBobotNilaiModel();

            // Ambil data default
            $defaultData = $bobotNilaiModel->getDefaultBobot();
            
            if (empty($defaultData)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data default tidak ditemukan'
                ]);
            }

            // Cek apakah tahun ajaran sudah ada
            $existingData = $bobotNilaiModel->where('IdTahunAjaran', $tahunAjaran)->first();
            if ($existingData) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data untuk tahun ajaran ' . $tahunAjaran . ' sudah ada'
                ]);
            }

            // Duplicate data default dengan tahun ajaran baru
            $duplicateData = [];
            foreach ($defaultData as $item) {
                $duplicateData[] = [
                    'IdTahunAjaran' => $tahunAjaran,
                    'IdKategoriMateri' => $item['IdKategoriMateri'],
                    'NilaiBobot' => $item['NilaiBobot'],
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
            }

            // Simpan data duplicate
            if ($bobotNilaiModel->insertBatch($duplicateData)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data default berhasil diduplikasi untuk tahun ajaran ' . $tahunAjaran
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menduplikasi data default'
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    public function getBobotByTahun($tahunAjaran)
    {
        try {
            $bobotNilaiModel = new \App\Models\MunaqosahBobotNilaiModel();

            // Ambil data berdasarkan tahun ajaran
            $data = $bobotNilaiModel->getBobotWithKategori($tahunAjaran);
            
            if (empty($data)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data untuk tahun ajaran ' . $tahunAjaran . ' tidak ditemukan'
                ]);
            }
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $data,
                'message' => 'Data berhasil diambil'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    public function getTahunAjaranOptions()
    {
        try {
            $bobotNilaiModel = new \App\Models\MunaqosahBobotNilaiModel();
            $data = $bobotNilaiModel->select('IdTahunAjaran')
                                   ->groupBy('IdTahunAjaran')
                                   ->orderBy('IdTahunAjaran', 'ASC')
                                   ->findAll();
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $data,
                'message' => 'Data tahun ajaran berhasil diambil'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    public function duplicateBobotData()
    {
        try {
            $sourceTahunAjaran = $this->request->getPost('sourceTahunAjaran');
            $targetTahunAjaran = $this->request->getPost('targetTahunAjaran');
            
            if (!$sourceTahunAjaran || !$targetTahunAjaran) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tahun ajaran sumber dan target harus diisi'
                ]);
            }
            
            if ($sourceTahunAjaran === $targetTahunAjaran) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tahun ajaran target tidak boleh sama dengan sumber'
                ]);
            }
            
            // Validasi format tahun ajaran target (harus 8 digit angka)
            if (!preg_match('/^\d{8}$/', $targetTahunAjaran)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Format tahun ajaran target harus berupa 8 digit angka (contoh: 20252026)'
                ]);
            }
            
            // Validasi tahun ajaran yang masuk akal
            $tahun1 = (int) substr($targetTahunAjaran, 0, 4);
            $tahun2 = (int) substr($targetTahunAjaran, 4, 4);
            $currentYear = (int) date('Y');
            
            if ($tahun2 !== $tahun1 + 1) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tahun kedua harus tahun pertama + 1 (contoh: 20252026)'
                ]);
            }
            
            if ($tahun1 < 2000 || $tahun1 > $currentYear + 10) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tahun ajaran harus antara 2000 dan ' . ($currentYear + 10)
                ]);
            }
            
            $bobotNilaiModel = new \App\Models\MunaqosahBobotNilaiModel();
            
            // Cek apakah data target sudah ada
            $existingData = $bobotNilaiModel->where('IdTahunAjaran', $targetTahunAjaran)->first();
            if ($existingData) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data untuk tahun ajaran ' . $targetTahunAjaran . ' sudah ada'
                ]);
            }
            
            // Ambil data sumber
            $sourceData = $bobotNilaiModel->where('IdTahunAjaran', $sourceTahunAjaran)->findAll();
            if (empty($sourceData)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data sumber tidak ditemukan'
                ]);
            }
            
            // Duplikasi data
            $duplicateData = [];
            foreach ($sourceData as $item) {
                $duplicateData[] = [
                    'IdTahunAjaran' => $targetTahunAjaran,
                    'IdKategoriMateri' => $item['IdKategoriMateri'],
                    'NilaiBobot' => $item['NilaiBobot'],
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
            }
            
            if ($bobotNilaiModel->insertBatch($duplicateData)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data berhasil diduplikasi dari ' . $sourceTahunAjaran . ' ke ' . $targetTahunAjaran
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menduplikasi data'
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    // ==================== REGISTRASI PESERTA MUNAQOSAH ====================

    /**
     * Registrasi peserta munaqosah
     * @return \CodeIgniter\HTTP\Response
     */
    public function registrasiPesertaMunaqosah()
    {
        // Ambil tahun ajaran saat ini
        $tahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();

        // Ambil data TPQ
        $idTpq = session()->get('IdTpq');
        $isPanitiaTpq = false;

        // Cek apakah user adalah Panitia
        $isPanitia = in_groups('Panitia');

        // Jika user adalah Panitia, ambil IdTpq dari username
        if ($isPanitia) {
            $usernamePanitia = user()->username;
            $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

            // Jika panitia memiliki IdTpq (bukan 0), maka hanya melihat Pra-munaqosah
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                $idTpq = $idTpqPanitia;
                $isPanitiaTpq = true;
            } else {
                // Panitia umum (IdTpq = 0), melihat Munaqosah
                $idTpq = 0;
            }
        }

        if ($idTpq && $idTpq != 0) {
            // User TPQ atau Panitia TPQ tertentu - hanya tampilkan TPQ mereka
            $tpq = [$this->tpqModel->find($idTpq)];
        } else {
            // Admin atau Panitia umum - tampilkan semua TPQ
            $tpq = $this->tpqModel->findAll();
        }
        
        // Ambil data kelas
        $kelas = $this->helpFunction->getDataKelas();
        
        $data = [
            'page_title' => 'Registrasi Peserta Munaqosah',
            'tahunAjaran' => $tahunAjaran,
            'tpq' => $tpq,
            'kelas' => $kelas,
            'is_panitia_tpq' => $isPanitiaTpq,
            'panitia_id_tpq' => $isPanitiaTpq ? $idTpq : null,
        ];
        
        return view('backend/Munaqosah/registrasiPesertaMunaqosah', $data);
    }

    /**
     * Get santri for registrasi peserta munaqosah
     * @return \CodeIgniter\HTTP\Response
     */
    public function getSantriForRegistrasi()
    {
        try {
            $filterTpq = $this->request->getGet('filterTpq') ?? 0;
            $filterKelas = $this->request->getGet('filterKelas') ?? 0;
            $typeUjian = $this->request->getGet('typeUjian') ?? 'munaqosah';
            $tahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();

            // Check if user is admin (IdTpq = 0 or null means Admin)
            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = empty($sessionIdTpq) || $sessionIdTpq == 0;
            $isPanitia = in_groups('Panitia');

            // Jika user adalah Panitia, ambil IdTpq dari username
            if ($isPanitia) {
                $usernamePanitia = user()->username;
                $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

                // Jika panitia memiliki IdTpq (bukan 0), maka hanya melihat Pra-munaqosah
                if ($idTpqPanitia && $idTpqPanitia != 0) {
                    $typeUjian = 'pra-munaqosah';
                    $filterTpq = $idTpqPanitia;
                } else {
                    // Panitia umum (IdTpq = 0), melihat Munaqosah
                    $typeUjian = 'munaqosah';
                    $filterTpq = 0;
                }
            } elseif (!$isAdmin) {
                // Force Pra-Munaqosah for non-admin users (selain panitia)
                $typeUjian = 'pra-munaqosah';
                // Force filter TPQ to user's TPQ only
                $filterTpq = $sessionIdTpq;
            }

            // Ambil data peserta munaqosah dengan relasi ke tabel santri
            $builder = $this->db->table('tbl_munaqosah_peserta mp');
            $select = 'mp.*, s.*, mp.IdTpq, t.NamaTpq, t.KelurahanDesa, '
                . 'mn_munaqosah.NoPeserta as NoPesertaMunaqosah, '
                . 'mn_pra.NoPeserta as NoPesertaPraMunaqosah, '
                . 'COALESCE('
                . '(SELECT k.NamaKelas FROM tbl_kelas_santri ks LEFT JOIN tbl_kelas k ON k.IdKelas = ks.IdKelas WHERE ks.IdSantri = mp.IdSantri ORDER BY (ks.IdTahunAjaran = mp.IdTahunAjaran AND ks.IdTpq = mp.IdTpq AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mp.IdTahunAjaran AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mp.IdTahunAjaran) DESC, (ks.Status = 1) DESC, ks.Id DESC LIMIT 1), '
                . '(SELECT k2.NamaKelas FROM tbl_kelas k2 WHERE k2.IdKelas = s.IdKelas)'
                . ') AS NamaKelas, '
                . 'COALESCE('
                . '(SELECT ks.IdKelas FROM tbl_kelas_santri ks WHERE ks.IdSantri = mp.IdSantri ORDER BY (ks.IdTahunAjaran = mp.IdTahunAjaran AND ks.IdTpq = mp.IdTpq AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mp.IdTahunAjaran AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mp.IdTahunAjaran) DESC, (ks.Status = 1) DESC, ks.Id DESC LIMIT 1), '
                . 's.IdKelas'
                . ') AS IdKelas';
            $builder->select($select, false);
            // Note: HasKey diambil dari tbl_munaqosah_peserta (mp) melalui mp.*
            $builder->join('tbl_santri_baru s', 's.IdSantri = mp.IdSantri', 'left');
            $builder->join('tbl_tpq t', 't.IdTpq = mp.IdTpq', 'left');
            // Join untuk data munaqosah
            $builder->join('tbl_munaqosah_registrasi_uji mn_munaqosah', 'mn_munaqosah.IdSantri = mp.IdSantri AND mn_munaqosah.IdTahunAjaran = mp.IdTahunAjaran AND mn_munaqosah.TypeUjian = "munaqosah"', 'left');
            // Join untuk data pra-munaqosah
            $builder->join('tbl_munaqosah_registrasi_uji mn_pra', 'mn_pra.IdSantri = mp.IdSantri AND mn_pra.IdTahunAjaran = mp.IdTahunAjaran AND mn_pra.TypeUjian = "pra-munaqosah"', 'left');
            $builder->where('mp.IdTahunAjaran', $tahunAjaran);
            
            // Filter TPQ
            if ($filterTpq != 0) {
                $builder->where('mp.IdTpq', $filterTpq);
            }
            
            // Filter Kelas
            if ($filterKelas != 0) {
                $builder->having('IdKelas', $filterKelas);
            }

            // Group by untuk menghindari duplikasi
            $builder->groupBy('mp.IdSantri, mp.IdTpq, mp.IdTahunAjaran, mp.HasKey, mn_munaqosah.NoPeserta, mn_pra.NoPeserta');

            $builder->orderBy('mp.IdTpq', 'ASC');
            $builder->orderBy('s.NamaSantri', 'ASC');
            $builder->orderBy('mp.created_at', 'DESC');
            
            $santriData = $builder->get()->getResultArray();
            
            // Cek apakah santri sudah memiliki data di tabel nilai munaqosah
            $result = [];
            foreach ($santriData as $santri) {
                // Cek status berdasarkan type ujian yang dipilih
                // HasKey diambil langsung dari tabel tbl_munaqosah_peserta (mp)
                if ($typeUjian === 'pra-munaqosah') {
                    $hasNilai = !empty($santri['NoPesertaPraMunaqosah']);
                    $santri['isPesertaPraMunaqosah'] = $hasNilai;
                    $santri['NoPesertaMunaqosah'] = $santri['NoPesertaPraMunaqosah'] ?? '-';
                    // HasKey sudah diambil dari mp.HasKey di select statement
                    $santri['HasKey'] = $santri['HasKey'] ?? null;
                } else {
                    $hasNilai = !empty($santri['NoPesertaMunaqosah']);
                    $santri['isPeserta'] = $hasNilai;
                    $santri['NoPesertaMunaqosah'] = $santri['NoPesertaMunaqosah'] ?? '-';
                    // HasKey sudah diambil dari mp.HasKey di select statement
                    $santri['HasKey'] = $santri['HasKey'] ?? null;
                }

                $result[] = $santri;
            }
            
            return $this->response->setJSON($result);
        } catch (\Exception $e) {
            // Log error untuk debugging
            log_message('error', 'Error in getSantriForRegistrasi: ' . $e->getMessage());
            log_message('error', 'Stack trace: ' . $e->getTraceAsString());

            // Return detailed error information
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data santri',
                'error_details' => [
                    'error_message' => $e->getMessage(),
                    'error_type' => get_class($e),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ],
                'user_message' => 'Gagal memuat data santri. Silakan coba lagi atau hubungi administrator jika masalah berlanjut.'
            ]);
        }
    }

    /**
     * Get list TPQ dengan jumlah peserta terdaftar
     * @return \CodeIgniter\HTTP\Response
     */
    public function getListTpqWithPeserta()
    {
        try {
            $tahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();
            $typeUjian = $this->request->getGet('typeUjian') ?? 'munaqosah';

            // Check if user is admin (IdTpq = 0 or null means Admin)
            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = empty($sessionIdTpq) || $sessionIdTpq == 0;
            $isPanitia = in_groups('Panitia');
            $isPanitiaTpq = false;
            $idTpqPanitia = null;

            // Jika user adalah Panitia, ambil IdTpq dari username
            if ($isPanitia) {
                $usernamePanitia = user()->username;
                $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

                // Jika panitia memiliki IdTpq (bukan 0), maka hanya melihat Pra-munaqosah
                if ($idTpqPanitia && $idTpqPanitia != 0) {
                    $isPanitiaTpq = true;
                    $typeUjian = 'pra-munaqosah';
                } else {
                    // Panitia umum (IdTpq = 0), melihat Munaqosah
                    $typeUjian = 'munaqosah';
                }
            } elseif (!$isAdmin) {
                // Force Pra-Munaqosah for non-admin users (selain panitia)
                $typeUjian = 'pra-munaqosah';
            }

            // Query untuk mendapatkan list TPQ dengan jumlah peserta terdaftar
            $builder = $this->db->table('tbl_munaqosah_registrasi_uji r');
            $builder->select('r.IdTpq, t.NamaTpq, t.KelurahanDesa, COUNT(DISTINCT r.NoPeserta) as jumlah_peserta');
            $builder->join('tbl_tpq t', 't.IdTpq = r.IdTpq', 'left');
            $builder->where('r.IdTahunAjaran', $tahunAjaran);
            $builder->where('r.TypeUjian', $typeUjian);

            // Filter berdasarkan role user
            if ($isPanitiaTpq) {
                // Panitia TPQ hanya melihat TPQ sendiri
                $builder->where('r.IdTpq', $idTpqPanitia);
            } elseif (!$isAdmin && !$isPanitia) {
                // User TPQ hanya melihat TPQ sendiri
                $builder->where('r.IdTpq', $sessionIdTpq);
            }
            // Admin dan Panitia umum melihat semua TPQ

            $builder->groupBy('r.IdTpq, t.NamaTpq, t.KelurahanDesa');
            $builder->orderBy('t.NamaTpq', 'ASC');

            $result = $builder->get()->getResultArray();

            return $this->response->setJSON([
                'success' => true,
                'data' => $result
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in getListTpqWithPeserta: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data TPQ',
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Print kartu ujian per TPQ
     * @return \CodeIgniter\HTTP\Response
     */
    public function printKartuUjianPerTpq()
    {
        try {
            // Set memory limit dan timeout
            ini_set('memory_limit', '256M');
            set_time_limit(300);
            mb_internal_encoding('UTF-8');

            // Ambil data dari POST request
            $idTpq = $this->request->getPost('idTpq');
            $typeUjian = $this->request->getPost('typeUjian') ?? 'munaqosah';
            $tahunAjaran = $this->request->getPost('tahunAjaran');

            // Validasi input
            if (empty($idTpq)) {
                throw new \Exception('ID TPQ harus diisi');
            }

            if (empty($tahunAjaran)) {
                $tahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();
            }

            // Ambil data TPQ untuk filename
            $tpqData = $this->tpqModel->find($idTpq);
            if (!$tpqData) {
                throw new \Exception('Data TPQ tidak ditemukan');
            }

            // Ambil data peserta munaqosah dengan relasi
            $builder = $this->db->table('tbl_munaqosah_peserta mp');
            $select = 'mp.*, s.*, t.NamaTpq, '
                . 'mn.NoPeserta, mn.TypeUjian, '
                . 'COALESCE('
                . '(SELECT k.NamaKelas FROM tbl_kelas_santri ks LEFT JOIN tbl_kelas k ON k.IdKelas = ks.IdKelas WHERE ks.IdSantri = mp.IdSantri ORDER BY (ks.IdTahunAjaran = mp.IdTahunAjaran AND ks.IdTpq = mp.IdTpq AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mp.IdTahunAjaran AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mp.IdTahunAjaran) DESC, (ks.Status = 1) DESC, ks.Id DESC LIMIT 1), '
                . '(SELECT k2.NamaKelas FROM tbl_kelas k2 WHERE k2.IdKelas = s.IdKelas)'
                . ') AS NamaKelas, '
                . 'COALESCE('
                . '(SELECT ks.IdKelas FROM tbl_kelas_santri ks WHERE ks.IdSantri = mp.IdSantri ORDER BY (ks.IdTahunAjaran = mp.IdTahunAjaran AND ks.IdTpq = mp.IdTpq AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mp.IdTahunAjaran AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mp.IdTahunAjaran) DESC, (ks.Status = 1) DESC, ks.Id DESC LIMIT 1), '
                . 's.IdKelas'
                . ') AS IdKelas';
            $builder->select($select, false);
            $builder->join('tbl_santri_baru s', 's.IdSantri = mp.IdSantri', 'left');
            $builder->join('tbl_tpq t', 't.IdTpq = mp.IdTpq', 'left');
            $builder->join('tbl_munaqosah_registrasi_uji mn', 'mn.IdSantri = mp.IdSantri AND mn.IdTahunAjaran = mp.IdTahunAjaran AND mn.TypeUjian = "' . $typeUjian . '"', 'left');
            $builder->where('mp.IdTpq', $idTpq);
            $builder->where('mp.IdTahunAjaran', $tahunAjaran);
            $builder->where('mn.NoPeserta IS NOT NULL'); // Hanya ambil yang sudah ada nomor peserta

            $builder->groupBy('mp.IdSantri');
            $builder->orderBy('s.NamaSantri', 'ASC');

            $pesertaData = $builder->get()->getResultArray();

            if (empty($pesertaData)) {
                throw new \Exception('Tidak ada data peserta yang ditemukan untuk TPQ ini');
            }

            // check HasKey IdSantri di tabel tbl_munaqosah_peserta dari data pesertaData
            $hasKey = $this->db->table('tbl_munaqosah_peserta')
                ->whereIn('IdSantri', array_column($pesertaData, 'IdSantri'))
                ->get()
                ->getResultArray();

            // Buat mapping IdSantri -> HasKey
            $hasKeyMap = [];
            foreach ($hasKey as $hk) {
                $hasKeyMap[$hk['IdSantri']] = $hk['HasKey'];
            }

            // Tambahkan HasKey ke data peserta
            foreach ($pesertaData as &$peserta) {
                $peserta['HasKey'] = $hasKeyMap[$peserta['IdSantri']] ?? null;
            }

            // Siapkan array untuk batch update
            $batchUpdateData = [];

            // Tambahkan QR code ke data peserta
            foreach ($pesertaData as &$peserta) {
                $noPeserta = $peserta['NoPeserta'];

                // Generate QR code langsung untuk nomor peserta
                $qrOptions = new QROptions([
                    'outputType' => \chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG,
                    'eccLevel' => \chillerlan\QRCode\Common\EccLevel::L,
                    'scale' => 2,
                    'imageBase64' => false,
                    'addQuietzone' => true,
                    'quietzoneSize' => 1,
                ]);

                // QR Code untuk nomor peserta
                $qrCode = new QRCode($qrOptions);
                $qrContent = (string)$noPeserta;
                $svgContent = $qrCode->render($qrContent);
                $base64Svg = 'data:image/svg+xml;base64,' . base64_encode($svgContent);
                $peserta['qrCode'] = '<img src="' . $base64Svg . '" style="width: 30px; height: 30px;" />';

                // QR Code footer untuk link
                $footerQrOptions = new QROptions([
                    'outputType' => \chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG,
                    'eccLevel' => \chillerlan\QRCode\Common\EccLevel::L,
                    'scale' => 2,
                    'imageBase64' => false,
                    'addQuietzone' => true,
                    'quietzoneSize' => 1,
                ]);

                // Jika HasKey sudah ada, gunakan HasKey yang sudah ada
                if ($peserta['HasKey'] != null && $peserta['HasKey'] != '') {
                    $hash = $peserta['HasKey'];
                } else {
                    // Generate unique key yang aman
                    $hash = $this->generateUniqueHasKey();
                    $batchUpdateData[] = [
                        'IdSantri' => $peserta['IdSantri'],
                        'HasKey' => $hash
                    ];
                }

                // QR Code footer untuk link hasil ujian
                $footerQrCode = new QRCode($footerQrOptions);
                $footerSvgContent = $footerQrCode->render('https://tpqsmart.simpedis.com/cek-status/' . $hash);
                $footerBase64Svg = 'data:image/svg+xml;base64,' . base64_encode($footerSvgContent);
                $peserta['footerQrCode'] = '<img src="' . $footerBase64Svg . '" style="width: 50px; height: 50px;" />';
            }

            // Batch update HasKey setelah loop selesai
            if (!empty($batchUpdateData)) {
                $this->db->table('tbl_munaqosah_peserta')->updateBatch($batchUpdateData, 'IdSantri');
                log_message('info', 'Batch update HasKey for ' . count($batchUpdateData) . ' participants');
            }

            // Siapkan data untuk view
            $pesertaData = $this->attachGroupPesertaToPeserta($pesertaData, (string)$tahunAjaran, (string)$typeUjian);
            $data = [
                'peserta' => $pesertaData,
                'typeUjian' => $typeUjian,
                'tahunAjaran' => $tahunAjaran
            ];

            // Load view untuk PDF
            $html = view('backend/Munaqosah/printKartuUjian', $data);

            // Setup Dompdf
            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('isRemoteEnabled', false);
            $options->set('defaultFont', 'Arial');
            $options->set('isFontSubsettingEnabled', true);
            $options->set('defaultMediaType', 'print');
            $options->set('isJavascriptEnabled', false);
            $options->set('isCssFloatEnabled', true);
            $options->set('isHtml5ParserEnabled', true);
            $options->set('debugPng', false);
            $options->set('debugKeepTemp', false);
            $options->set('debugCss', false);

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('F4', 'portrait');
            $dompdf->render();

            // Format filename: NamaLembaga_KelurahanDesa_TahunAjaran.pdf
            // Contoh: Al-Amin_TelukSasah_20252026.pdf
            $namaLembaga = $tpqData['NamaTpq'] ?? '';
            // Hapus karakter khusus kecuali dash dan huruf/angka, lalu hapus spasi
            $namaLembaga = preg_replace('/[^a-zA-Z0-9\-]/', '', $namaLembaga);
            $namaLembaga = str_replace(' ', '', $namaLembaga);
            
            $kelurahanDesa = $tpqData['KelurahanDesa'] ?? '';
            // Hapus karakter khusus kecuali huruf/angka, lalu hapus spasi
            $kelurahanDesa = preg_replace('/[^a-zA-Z0-9]/', '', $kelurahanDesa);
            $kelurahanDesa = str_replace(' ', '', $kelurahanDesa);
            
            // Format tahun ajaran: 2025/2026 -> 20252026
            $tahunAjaranFormatted = str_replace('/', '', $tahunAjaran);
            
            $filename = $namaLembaga . '_' . $kelurahanDesa . '_' . $tahunAjaranFormatted . '.pdf';

            // Hapus semua output sebelumnya
            if (ob_get_level()) {
                ob_end_clean();
            }

            // Set header
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            // Output PDF
            echo $dompdf->output();
            exit();
        } catch (\Exception $e) {
            log_message('error', 'Munaqosah: printKartuUjianPerTpq - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF: ' . $e->getMessage());
        }
    }

    /**
     * Process registrasi peserta munaqosah
     * @return \CodeIgniter\HTTP\Response
     */
    public function processRegistrasiPeserta()
    {
        try {
            // Validasi input data
            $santriIds = json_decode($this->request->getPost('santri_ids'), true);
            $tahunAjaran = $this->request->getPost('tahunAjaran');

            // Normalisasi tahun ajaran - hapus garis miring jika ada (2025/2026 -> 20252026)
            try {
                $tahunAjaran = $this->helpFunction->normalizeTahunAjaran($tahunAjaran);
            } catch (\Exception $e) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Format tahun ajaran tidak valid',
                    'detailed_errors' => [$e->getMessage()],
                    'error_count' => 1
                ]);
            }

            $typeUjian = $this->request->getPost('typeUjian') ?? 'munaqosah';

            // Check if user is admin (IdTpq = 0 or null means Admin)
            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = empty($sessionIdTpq) || $sessionIdTpq == 0;

            // Cek apakah user adalah Panitia
            $isPanitia = in_groups('Panitia');
            $isPanitiaTpq = false;
            $idTpqPanitia = null;

            // Jika user adalah Panitia, ambil IdTpq dari username
            if ($isPanitia) {
                $usernamePanitia = user()->username;
                $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

                // Jika panitia memiliki IdTpq (bukan 0), maka hanya bisa registrasi Pra-munaqosah
                if ($idTpqPanitia && $idTpqPanitia != 0) {
                    $isPanitiaTpq = true;
                    $typeUjian = 'pra-munaqosah'; // Force pra-munaqosah untuk panitia TPQ
                    $filterTpq = $idTpqPanitia;
                } else {
                    // Panitia umum (IdTpq = 0), bisa registrasi Munaqosah
                    $typeUjian = 'munaqosah';
                    $filterTpq = 0;
                }
            }
            // Force Pra-Munaqosah for non-admin users (selain panitia)
            elseif (!$isAdmin) {
                $typeUjian = 'pra-munaqosah';
                // Force filter TPQ to user's TPQ only
                $filterTpq = $sessionIdTpq;
            }
            
            // Detail validasi input
            $validationErrors = [];
            
            if (empty($santriIds)) {
                $validationErrors[] = "Parameter 'santri_ids' tidak boleh kosong";
            } elseif (!is_array($santriIds)) {
                $validationErrors[] = "Parameter 'santri_ids' harus berupa array";
            } elseif (count($santriIds) === 0) {
                $validationErrors[] = "Minimal harus memilih satu santri";
            }

            // Validasi tahun ajaran sudah dilakukan di normalisasi di atas
            // Tidak perlu validasi lagi karena sudah dinormalisasi

            // Validasi: Panitia TPQ hanya bisa registrasi pra-munaqosah
            if ($isPanitiaTpq && $typeUjian !== 'pra-munaqosah') {
                $validationErrors[] = "Panitia TPQ hanya dapat melakukan registrasi untuk Pra-Munaqosah";
                $typeUjian = 'pra-munaqosah'; // Force ke pra-munaqosah
            }

            if (!empty($validationErrors)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi input gagal',
                    'detailed_errors' => $validationErrors,
                    'error_count' => count($validationErrors)
                ]);
            }

            // Validasi: cek apakah ada santri yang sudah memiliki data registrasi berdasarkan type ujian
            $existingRegistrasi = $this->munaqosahRegistrasiUjiModel->whereIn('IdSantri', $santriIds)
                                                      ->where('IdTahunAjaran', $tahunAjaran)
                ->where('TypeUjian', $typeUjian)
                                                      ->findAll();

            if (!empty($existingRegistrasi)) {
                $existingIds = array_unique(array_column($existingRegistrasi, 'IdSantri'));
                $existingCount = count($existingIds);
                $totalSelected = count($santriIds);
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Beberapa santri sudah memiliki data registrasi munaqosah',
                    'detailed_errors' => [
                        "Ditemukan {$existingCount} santri yang sudah memiliki data registrasi dari {$totalSelected} santri yang dipilih",
                        "ID Santri yang sudah memiliki data: " . implode(', ', $existingIds),
                        "Silakan pilih santri lain yang belum memiliki data registrasi munaqosah"
                    ],
                    'existing_santri_ids' => $existingIds,
                    'existing_count' => $existingCount,
                    'total_selected' => $totalSelected
                ]);
            }
            
            // Start database transaction
            $this->db->transStart();
            
            $successCount = 0;
            $errorCount = 0;
            $errors = [];

            // Ambil semua data peserta munaqosah sekaligus
            $builder = $this->db->table('tbl_munaqosah_peserta mp');
            $builder->select('mp.*, s.*');
            $builder->join('tbl_santri_baru s', 's.IdSantri = mp.IdSantri', 'left');
            $builder->whereIn('mp.IdSantri', $santriIds);
            $builder->where('mp.IdTahunAjaran', $tahunAjaran);
            $allSantri = $builder->get()->getResultArray();
            
            // Buat mapping untuk akses cepat
            $santriMap = [];
            foreach ($allSantri as $santri) {
                $santriMap[$santri['IdSantri']] = $santri;
            }
            
            // Ambil data grup materi ujian aktif sekali saja
            $grupMateri = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();

            // Ambil master kategori untuk mapping ID -> Nama
            $kategoriMaster = $this->munaqosahKategoriModel
                ->select('IdKategoriMateri, NamaKategoriMateri')
                ->findAll();

            $kategoriNameById = [];
            $kategoriIdByName = [];
            foreach ($kategoriMaster as $kategori) {
                $idKat = $kategori['IdKategoriMateri'];
                $namaKat = strtoupper($kategori['NamaKategoriMateri']);
                $kategoriNameById[$idKat] = $namaKat;
                $kategoriIdByName[$namaKat] = $idKat;
            }

            // Ambil semua materi sekaligus
            $allMateri = [];
            foreach ($grupMateri as $grup) {
                $materi = $this->materiMunaqosahModel->getMateriByGrup($grup['IdGrupMateriUjian']);
                if (!empty($materi)) {
                    foreach ($materi as $m) {
                        $kategoriId = $m['IdKategoriMateri'] ?? null;
                        if (empty($kategoriId)) {
                            continue;
                        }
                        if (!isset($allMateri[$kategoriId])) {
                            $allMateri[$kategoriId] = [];
                        }
                        $allMateri[$kategoriId][] = $m;
                    }
                }
            }

            // Ambil data surah alquran untuk kategori QURAN dengan filter IdKategoriMateri
            $quranKategoriId = $kategoriIdByName['BACA AL-QURAN'] ?? ($kategoriIdByName["QUR'AN"] ?? null);
            if ($quranKategoriId) {
                // Ambil surah alquran dengan filter IdKategoriMateri untuk presisi
                $alquranMateri = $this->munaqosahAlquranModel->getSurahForMunaqosah($quranKategoriId);
                if (!empty($alquranMateri)) {
                    foreach ($alquranMateri as &$alquran) {
                        // Set IdKategoriMateri jika belum ada
                        if (empty($alquran['IdKategoriMateri'])) {
                            $alquran['IdKategoriMateri'] = $quranKategoriId;
                        }
                        if (empty($alquran['IdGrupMateriUjian'])) {
                            $alquran['IdGrupMateriUjian'] = 'GM001';
                        }
                    }
                    unset($alquran);
                    $allMateri[$quranKategoriId] = $alquranMateri;
                }
            }

            // Debug: Log data materi
            log_message('info', 'Grup materi: ' . json_encode($grupMateri));
            log_message('info', 'All materi: ' . json_encode($allMateri));

            // Get minRange and maxRange from configuration
            // Use IdTpq from session, fallback to 'default' if not found
            $configIdTpq = $sessionIdTpq ?? 'default';
            $minRange = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, 'NoPesertaStart', 100);
            $maxRange = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, 'NoPesertaEnd', 400);

            // Generate semua NoPeserta sekaligus dengan validasi ketat
            $noPesertaMap = [];
            $usedNoPeserta = [];
            
            foreach ($santriIds as $santriId) {
                try {
                    $noPeserta = $this->generateUniqueNoPeserta($tahunAjaran, $usedNoPeserta, $typeUjian, $minRange, $maxRange);

                    // Validasi ketat: pastikan nomor peserta dalam range
                    if ($noPeserta < $minRange || $noPeserta > $maxRange) {
                        throw new \Exception("Nomor peserta {$noPeserta} di luar range yang diizinkan ({$minRange}-{$maxRange})");
                    }

                    $noPesertaMap[$santriId] = $noPeserta;
                    $usedNoPeserta[] = $noPeserta; // Tambahkan ke daftar yang sudah digunakan

                    log_message('info', "Generated NoPeserta {$noPeserta} for santri {$santriId} with type {$typeUjian}");
                } catch (\Exception $e) {
                    $this->db->transRollback();
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Gagal generate nomor peserta: ' . $e->getMessage(),
                        'santri_id' => $santriId
                    ]);
                }
            }
            
            // Proses semua santri dan kumpulkan data untuk batch insert
            $allNilaiData = [];
            foreach ($santriIds as $santriId) {
                try {
                    if (!isset($santriMap[$santriId])) {
                        $errorCount++;
                        $errors[] = "Peserta munaqosah dengan ID {$santriId} tidak ditemukan";
                        continue;
                    }
                    
                    $santri = $santriMap[$santriId];
                    $noPeserta = $noPesertaMap[$santriId];
                    
                    // Debug: Log data santri
                    log_message('info', "Processing santri: {$santriId}, NoPeserta: {$noPeserta}");

                    // Generate data nilai untuk santri ini
                    foreach ($allMateri as $kategoriId => $materiList) {
                        if (!empty($materiList)) {
                            $kategoriNama = $kategoriNameById[$kategoriId] ?? $kategoriId;
                            // Pilih materi secara acak
                            $randomMateri = $materiList[array_rand($materiList)];

                            // Untuk kategori QURAN, gunakan data dari tabel alquran
                            if ($kategoriNama === 'QURAN' || $kategoriNama === "QUR'AN") {
                                $nilaiRecord = [
                                    'NoPeserta' => $noPeserta,
                                    'IdSantri' => $santriId,
                                    'IdTpq' => $santri['IdTpq'],
                                    'IdTahunAjaran' => $tahunAjaran,
                                    'IdMateri' => $randomMateri['IdMateri'], // id dari tbl_munaqosah_alquran
                                    'IdGrupMateriUjian' => $randomMateri['IdGrupMateriUjian'], // 'GM001'
                                    'IdKategoriMateri' => $kategoriId,
                                    'TypeUjian' => $typeUjian,
                                    'Nilai' => 0,
                                    'Catatan' => ''
                                ];
                            } else {
                                // Untuk kategori lain, gunakan data dari tabel materi biasa
                                $nilaiRecord = [
                                    'NoPeserta' => $noPeserta,
                                    'IdSantri' => $santriId,
                                    'IdTpq' => $santri['IdTpq'],
                                    'IdTahunAjaran' => $tahunAjaran,
                                    'IdMateri' => $randomMateri['IdMateri'],
                                    'IdGrupMateriUjian' => $randomMateri['IdGrupMateriUjian'],
                                    'IdKategoriMateri' => $kategoriId,
                                    'TypeUjian' => $typeUjian,
                                    'Nilai' => 0,
                                    'Catatan' => ''
                                ];
                            }
                            
                            $allNilaiData[] = $nilaiRecord;
                            
                            // Debug: Log setiap record
                            log_message('info', "Nilai record: " . json_encode($nilaiRecord));
                        }
                    }
                    
                    $successCount++;
                    
                } catch (\Exception $e) {
                    $errorCount++;
                    $errors[] = "Error processing santri ID {$santriId}: " . $e->getMessage();
                    log_message('error', "Error processing santri {$santriId}: " . $e->getMessage());
                }
            }
            
            // Insert semua data sekaligus
            if (!empty($allNilaiData)) {
                // Validasi final: cek range nomor peserta sebelum validasi lainnya
                $rangeValidation = $this->validateNoPesertaRange($allNilaiData, $minRange, $maxRange);
                if (!$rangeValidation['valid']) {
                    $this->db->transRollback();
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Validasi range gagal: ' . $rangeValidation['message']
                    ]);
                }

                // Validasi final: cek duplikasi NoPeserta sebelum insert dan perbaiki jika ada
                $finalValidation = $this->validateNoPesertaUniqueness($allNilaiData, $tahunAjaran, $typeUjian, $minRange, $maxRange);
                if (!$finalValidation['valid']) {
                    $this->db->transRollback();
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Validasi gagal: ' . $finalValidation['message']
                    ]);
                }
                
                // Gunakan data yang sudah diperbaiki jika ada
                if (isset($finalValidation['fixedData'])) {
                    $allNilaiData = $finalValidation['fixedData'];
                    log_message('info', 'Data telah diperbaiki: ' . $finalValidation['message']);
                }
                
                // Debug: Log data yang akan diinsert
                log_message('info', 'Data yang akan diinsert: ' . json_encode($allNilaiData));

                $result = $this->munaqosahRegistrasiUjiModel->insertBatch($allNilaiData);
                
                // Debug: Log hasil insert
                log_message('info', 'Hasil insert: ' . ($result ? 'Berhasil' : 'Gagal'));
                
                if (!$result) {
                    $errorCount++;
                    $modelErrors = $this->munaqosahRegistrasiUjiModel->errors();
                    $errors[] = "Gagal insert data ke database: " . implode(', ', $modelErrors);
                    
                    // Log detail error untuk debugging
                    log_message('error', 'Insert batch gagal: ' . json_encode($modelErrors));
                    log_message('error', 'Data yang gagal diinsert: ' . json_encode($allNilaiData));
                }
            }
            
            $this->db->transComplete();
            
            if ($this->db->transStatus() === false) {
                $transactionError = $this->db->error();
                log_message('error', 'Database transaction failed: ' . json_encode($transactionError));
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Database transaction failed',
                    'detailed_errors' => [
                        'Transaction rollback terjadi karena kesalahan database',
                        'Error code: ' . ($transactionError['code'] ?? 'Unknown'),
                        'Error message: ' . ($transactionError['message'] ?? 'Unknown error')
                    ],
                    'database_error' => $transactionError
                ]);
            }
            
            $message = "Berhasil memproses {$successCount} santri";
            if ($errorCount > 0) {
                $message .= ", {$errorCount} gagal";
            }
            
            return $this->response->setJSON([
                'success' => true,
                'message' => $message,
                'success_count' => $successCount,
                'error_count' => $errorCount,
                'errors' => $errors
            ]);
            
        } catch (\Exception $e) {
            $this->db->transRollback();
            
            // Log detail error untuk debugging
            log_message('error', 'Exception in processRegistrasiPeserta: ' . $e->getMessage());
            log_message('error', 'Stack trace: ' . $e->getTraceAsString());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'detailed_errors' => [
                    'Exception message: ' . $e->getMessage(),
                    'File: ' . $e->getFile() . ' Line: ' . $e->getLine(),
                    'Silakan hubungi administrator jika masalah berlanjut'
                ],
                'exception_details' => [
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'code' => $e->getCode()
                ]
            ]);
        }
    }

    /**
     * Generate unique NoPeserta for peserta munaqosah
     * @param int $tahunAjaran
     * @param array $usedNoPeserta
     * @param string $typeUjian
     * @param int $minRange Range minimum dari konfigurasi
     * @param int $maxRange Range maksimum dari konfigurasi
     * @return int $noPeserta
     */
    private function generateUniqueNoPeserta($tahunAjaran, $usedNoPeserta = [], $typeUjian = 'munaqosah', $minRange = 100, $maxRange = 400)
    {
        // Validasi ketat: nomor peserta harus dalam range yang ditentukan dari konfigurasi
        $maxAttempts = 100; // Maksimal 100 percobaan untuk menghindari infinite loop

        // Generate random number between 100-400
        $noPeserta = rand($minRange, $maxRange);

        // Cek apakah NoPeserta sudah ada di database untuk tahun ajaran dan TypeUjian yang sama
        $existing = $this->munaqosahRegistrasiUjiModel->where('NoPeserta', $noPeserta)
                                            ->where('IdTahunAjaran', $tahunAjaran)
            ->where('TypeUjian', $typeUjian)
                                            ->first();
        
        // Cek apakah NoPeserta sudah digunakan dalam batch yang sama
        $isUsedInBatch = in_array($noPeserta, $usedNoPeserta);
        
        // Jika sudah ada di database atau sudah digunakan dalam batch, coba generate ulang
        $attempts = 0;
        while (($existing || $isUsedInBatch) && $attempts < $maxAttempts) {
            $noPeserta = rand($minRange, $maxRange);
            $existing = $this->munaqosahRegistrasiUjiModel->where('NoPeserta', $noPeserta)
                                                ->where('IdTahunAjaran', $tahunAjaran)
                ->where('TypeUjian', $typeUjian)
                                                ->first();
            $isUsedInBatch = in_array($noPeserta, $usedNoPeserta);
            $attempts++;
        }

        // Jika masih ada duplikasi setelah maxAttempts, cari nomor yang tersedia secara sequential
        if ($existing || $isUsedInBatch) {
            $noPeserta = $this->findAvailableNoPesertaInRange($tahunAjaran, $usedNoPeserta, $minRange, $maxRange, $typeUjian);
        }

        // Validasi final: pastikan nomor peserta dalam range yang benar
        if ($noPeserta < $minRange || $noPeserta > $maxRange) {
            log_message('error', "Generated NoPeserta out of range: {$noPeserta}. Expected range: {$minRange}-{$maxRange}");
            throw new \Exception("Tidak dapat menghasilkan nomor peserta dalam range {$minRange}-{$maxRange}. Semua nomor dalam range sudah digunakan.");
        }

        return $noPeserta;
    }

    /**
     * Find available NoPeserta in range
     * @param int $tahunAjaran
     * @param array $usedNoPeserta
     * @param int $minRange
     * @param int $maxRange
     * @param string $typeUjian
     * @return int $availableNoPeserta
     */
    private function findAvailableNoPesertaInRange($tahunAjaran, $usedNoPeserta, $minRange, $maxRange, $typeUjian = 'munaqosah')
    {
        // Cari nomor yang tersedia secara sequential dalam range
        for ($i = $minRange; $i <= $maxRange; $i++) {
            // Cek apakah nomor sudah digunakan dalam batch
            if (in_array($i, $usedNoPeserta)) {
                continue;
            }

            // Cek apakah nomor sudah ada di database
            $existing = $this->munaqosahRegistrasiUjiModel->where('NoPeserta', $i)
                                                ->where('IdTahunAjaran', $tahunAjaran)
                ->where('TypeUjian', $typeUjian)
                                                ->first();

            if (!$existing) {
                return $i; // Nomor tersedia ditemukan
            }
        }

        // Jika tidak ada nomor yang tersedia dalam range, throw exception
        throw new \Exception("Tidak ada nomor peserta yang tersedia dalam range {$minRange}-{$maxRange} untuk tahun ajaran {$tahunAjaran}");
    }

    private function mapKategoriToId(?string $kategori): ?string
    {
        if ($kategori === null) {
            return null;
        }

        $trimmed = trim($kategori);
        if ($trimmed === '') {
            return null;
        }

        $upper = strtoupper($trimmed);

        if (preg_match('/^KM\d{3}$/', $upper)) {
            return $upper;
        }

        $upper = str_replace(["\"", '`'], chr(39), $upper);
        $slug = preg_replace('/[\s\'`-]+/', '', $upper);
        if ($slug === null) {
            return null;
        }

        $mapping = [
            'DOA' => 'KM004',
            'AYATPILIHAN' => 'KM003',
            'QURAN' => 'KM001',
            'ALQURAN' => 'KM001',
            'IMLA' => 'KM006',
            'SHOLAT' => 'KM005',
            'SURATPENDEK' => 'KM002',
        ];

        return $mapping[$slug] ?? null;
    }

    /**
     * Validate NoPeserta Range
     * @param array $allNilaiData
     * @param int $minRange
     * @param int $maxRange
     * @return array $validatedData
     */
    private function validateNoPesertaRange($allNilaiData, $minRange, $maxRange)
    {
        $outOfRangeNumbers = [];

        foreach ($allNilaiData as $data) {
            $noPeserta = $data['NoPeserta'];

            // Validasi: pastikan nomor peserta dalam range yang benar
            if ($noPeserta < $minRange || $noPeserta > $maxRange) {
                $outOfRangeNumbers[] = $noPeserta;
            }
        }

        if (!empty($outOfRangeNumbers)) {
            $uniqueOutOfRange = array_unique($outOfRangeNumbers);
            return [
                'valid' => false,
                'message' => "Ditemukan nomor peserta di luar range {$minRange}-{$maxRange}: " . implode(', ', $uniqueOutOfRange)
            ];
        }

        return ['valid' => true];
    }

    /**
     * Validate NoPeserta Uniqueness
     * @param array $allNilaiData
     * @param int $tahunAjaran
     * @param string $typeUjian
     * @param int $minRange Range minimum dari konfigurasi
     * @param int $maxRange Range maksimum dari konfigurasi
     * @return array $validatedData
     */
    private function validateNoPesertaUniqueness($allNilaiData, $tahunAjaran, $typeUjian = 'munaqosah', $minRange = 100, $maxRange = 400)
    {
        // Group data by IdSantri untuk memastikan satu IdSantri = satu NoPeserta
        $santriNoPesertaMap = [];
        $duplicateSantri = [];
        
        foreach ($allNilaiData as $data) {
            $idSantri = $data['IdSantri'];
            $noPeserta = $data['NoPeserta'];
            
            if (!isset($santriNoPesertaMap[$idSantri])) {
                $santriNoPesertaMap[$idSantri] = $noPeserta;
            } else {
                // Jika IdSantri yang sama memiliki NoPeserta berbeda, ini error
                if ($santriNoPesertaMap[$idSantri] !== $noPeserta) {
                    $duplicateSantri[] = $idSantri;
                }
            }
        }
        
        if (!empty($duplicateSantri)) {
            return [
                'valid' => false,
                'message' => 'Error: Satu IdSantri memiliki NoPeserta yang berbeda: ' . implode(', ', $duplicateSantri)
            ];
        }
        
        // Ekstrak unique NoPeserta (karena satu IdSantri = satu NoPeserta)
        $uniqueNoPesertaList = array_unique(array_column($allNilaiData, 'NoPeserta'));

        // Cek apakah NoPeserta sudah ada di database untuk TypeUjian yang sama
        $existingNoPeserta = $this->munaqosahRegistrasiUjiModel->whereIn('NoPeserta', $uniqueNoPesertaList)
                                                      ->where('IdTahunAjaran', $tahunAjaran)
            ->where('TypeUjian', $typeUjian)
                                                      ->findAll();
        
        if (!empty($existingNoPeserta)) {
            // Jika ada duplikasi dengan database, perbaiki dengan mengubah NoPeserta yang konflik
            $fixedData = $this->fixDuplicateNoPesertaWithDatabase($allNilaiData, $tahunAjaran, $existingNoPeserta, $typeUjian, $minRange, $maxRange);
            return [
                'valid' => true,
                'message' => 'Duplikasi dengan database telah diperbaiki',
                'fixedData' => $fixedData
            ];
        }
        
        return [
            'valid' => true,
            'message' => 'Validasi berhasil',
            'fixedData' => $allNilaiData
        ];
    }

    /**
     * Fix duplicate NoPeserta with database
     * @param array $allNilaiData
     * @param int $tahunAjaran
     * @param array $existingNoPeserta
     * @param string $typeUjian
     * @param int $minRange Range minimum dari konfigurasi
     * @param int $maxRange Range maksimum dari konfigurasi
     * @return array $fixedData
     */
    private function fixDuplicateNoPesertaWithDatabase($allNilaiData, $tahunAjaran, $existingNoPeserta, $typeUjian = 'munaqosah', $minRange = 100, $maxRange = 400)
    {
        $fixedData = [];
        $usedNoPeserta = [];
        $existingNumbers = array_column($existingNoPeserta, 'NoPeserta');
        
        // Group data by IdSantri untuk memastikan konsistensi
        $santriNoPesertaMap = [];
        
        foreach ($allNilaiData as $data) {
            $idSantri = $data['IdSantri'];
            $noPeserta = $data['NoPeserta'];
            
            // Jika IdSantri belum diproses atau NoPeserta konflik
            if (!isset($santriNoPesertaMap[$idSantri]) || 
                in_array($noPeserta, $existingNumbers) || 
                in_array($noPeserta, $usedNoPeserta)) {

                // Generate NoPeserta baru untuk IdSantri ini dengan range dari konfigurasi
                $newNoPeserta = $this->generateUniqueNoPeserta($tahunAjaran, $usedNoPeserta, $typeUjian, $minRange, $maxRange);
                $santriNoPesertaMap[$idSantri] = $newNoPeserta;
                $usedNoPeserta[] = $newNoPeserta;
            }
            
            // Gunakan NoPeserta yang sudah ditetapkan untuk IdSantri ini
            $data['NoPeserta'] = $santriNoPesertaMap[$idSantri];
            $fixedData[] = $data;
        }
        
        return $fixedData;
    }

    /**
     * Generate unique key (panjang fleksibel dari ToolsModel MunaqosahHasKeyLength, default 10) untuk HasKey peserta munaqosah
     */
    private function generateUniqueHasKey(): string
    {
        $toolsModel = new \App\Models\ToolsModel();
        $targetLen  = $toolsModel->getSettingAsInt('0', 'MunaqosahHasKeyLength', 10);
        $targetLen  = max(6, min(32, $targetLen));

        $alphabet  = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIdx    = strlen($alphabet) - 1;
        $hasOldCol = $this->db->fieldExists('OldHasKey', 'tbl_munaqosah_peserta');

        do {
            $hasKey = '';
            for ($i = 0; $i < $targetLen; $i++) {
                $hasKey .= $alphabet[random_int(0, $maxIdx)];
            }
            $builder = $this->db->table('tbl_munaqosah_peserta')->groupStart()->where('HasKey', $hasKey);
            if ($hasOldCol) {
                $builder->orWhere('OldHasKey', $hasKey);
            }
            $exists = $builder->groupEnd()->get()->getRow();
        } while ($exists);

        return $hasKey;
    }

    /**
     * Migrasi aman seluruh HasKey ke panjang target (dari ToolsModel) dengan menyimpan key lama ke OldHasKey (Admin only)
     */
    public function migrateHasKeyTo10Chars()
    {
        $idTpq = session()->get('IdTpq');
        $isAdmin = in_groups('Admin') && (empty($idTpq) || $idTpq == 0);
        if (!$isAdmin) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Hanya Admin yang dapat menjalankan migrasi HasKey.'
            ]);
        }

        try {
            $toolsModel = new \App\Models\ToolsModel();
            $targetLen  = $toolsModel->getSettingAsInt('0', 'MunaqosahHasKeyLength', 10);
            $targetLen  = max(6, min(32, $targetLen));

            if (!$this->db->fieldExists('OldHasKey', 'tbl_munaqosah_peserta')) {
                $this->db->query('ALTER TABLE `tbl_munaqosah_peserta` ADD COLUMN `OldHasKey` VARCHAR(255) NULL DEFAULT NULL AFTER `HasKey`, ADD INDEX `idx_munaqosah_peserta_old_haskey` (`OldHasKey`)');
            }

            $rows = $this->db->table('tbl_munaqosah_peserta')
                ->select('id, HasKey, OldHasKey')
                ->groupStart()
                    ->where('HasKey IS NULL', null, false)
                    ->orWhere('HasKey', '')
                    ->orWhere('CHAR_LENGTH(HasKey) !=', $targetLen)
                ->groupEnd()
                ->get()
                ->getResultArray();

            $migrated = 0;
            foreach ($rows as $row) {
                $oldKey = trim((string)($row['HasKey'] ?? ''));
                $newKey = $this->generateUniqueHasKey();
                $updateData = ['HasKey' => $newKey];
                if ($oldKey !== '' && strlen($oldKey) !== $targetLen && empty($row['OldHasKey'])) {
                    $updateData['OldHasKey'] = $oldKey;
                }
                $this->db->table('tbl_munaqosah_peserta')->where('id', $row['id'])->update($updateData);
                $migrated++;
            }

            return $this->response->setJSON([
                'success'       => true,
                'migratedCount' => $migrated,
                'targetLength'  => $targetLen,
                'message'       => "Berhasil memigrasikan {$migrated} HasKey ke {$targetLen} karakter (key lama tersimpan di OldHasKey)."
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Error in migrateHasKeyTo10Chars: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal migrasi HasKey: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Format string menjadi Title Case (huruf kapital di awal setiap kata)
     */
    private function formatTitleCase($string)
    {
        if (empty($string)) {
            return $string;
        }
        
        // Decode HTML entities terlebih dahulu
        $string = html_entity_decode($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $string = trim($string);
        
        // Convert to title case
        $words = explode(' ', $string);
        $result = '';
        
        foreach ($words as $word) {
            if (!empty($word)) {
                // Convert seluruh kata ke lowercase terlebih dahulu
                $word = mb_strtolower($word, 'UTF-8');
                
                // Cek apakah kata mengandung tanda petik
                if (strpos($word, "'") !== false) {
                    // Pisahkan kata berdasarkan tanda petik
                    $parts = explode("'", $word);
                    
                    // Proses setiap bagian
                    foreach ($parts as $key => $part) {
                        if (!empty($part)) {
                            if ($key === 0) {
                                // Untuk bagian pertama, ubah huruf pertama menjadi uppercase
                                $parts[$key] = mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8') .
                                    mb_substr($part, 1, null, 'UTF-8');
                            } else {
                                // Untuk bagian setelah tanda petik, biarkan lowercase
                                $parts[$key] = $part;
                            }
                        }
                    }
                    
                    // Gabungkan kembali dengan tanda petik
                    $word = implode("'", $parts);
                } else {
                    // Jika tidak ada tanda petik, gunakan title case biasa
                    $word = mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8') .
                        mb_substr($word, 1, null, 'UTF-8');
                }
                
                $result .= $word . ' ';
            }
        }
        
        return trim($result);
    }

    public function getDetailSantri()
    {
        $idSantri = $this->request->getPost('IdSantri');
        
        if (!$idSantri) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'ID Santri tidak boleh kosong'
            ]);
        }

        try {
            $tahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();
            // Ambil data santri dari SantriBaruModel dengan relasi tbl_kelas_santri sesuai tahun ajaran
            $santriData = $this->santriBaruModel->getDetailSantriById($idSantri, $tahunAjaran) ?: $this->santriBaruModel->getDetailSantri($idSantri);
            
            if (!$santriData) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data santri tidak ditemukan'
                ]);
            }

            // Ambil data verifikasi peserta munaqosah jika ada
            $pesertaData = $this->pesertaMunaqosahModel
                ->where('IdSantri', $idSantri)
                ->where('IdTahunAjaran', $tahunAjaran)
                ->first();

            $verifikasiData = null;
            if ($pesertaData) {
                $keterangan = $pesertaData['keterangan'] ?? '';
                $statusVerifikasi = $pesertaData['status_verifikasi'] ?? null;

                // Parse data perbaikan dari keterangan jika status "perlu_perbaikan"
                if ($statusVerifikasi === 'perlu_perbaikan' && !empty($keterangan) && strpos($keterangan, '[Data Perbaikan JSON]') !== false) {
                    $jsonMatch = preg_match('/\[Data Perbaikan JSON\]\s*\n([\s\S]*)/', $keterangan, $matches);
                    if ($jsonMatch && !empty($matches[1])) {
                        try {
                            $perbaikanData = json_decode(trim($matches[1]), true);
                            if (json_last_error() === JSON_ERROR_NONE) {
                                $verifikasiData = [
                                    'status_verifikasi' => $statusVerifikasi,
                                    'perbaikan_data' => $perbaikanData,
                                    'keterangan_text' => trim(explode('[Data Perbaikan JSON]', $keterangan)[0]),
                                    'verified_at' => $pesertaData['verified_at'] ?? null,
                                    'id_peserta' => $pesertaData['id'] ?? null
                                ];
                            }
                        } catch (\Exception $e) {
                            // Jika gagal parse, gunakan keterangan asli
                            $verifikasiData = [
                                'status_verifikasi' => $statusVerifikasi,
                                'keterangan_text' => $keterangan,
                                'verified_at' => $pesertaData['verified_at'] ?? null,
                                'id_peserta' => $pesertaData['id'] ?? null
                            ];
                        }
                    } else {
                        $verifikasiData = [
                            'status_verifikasi' => $statusVerifikasi,
                            'keterangan_text' => $keterangan,
                            'verified_at' => $pesertaData['verified_at'] ?? null,
                            'id_peserta' => $pesertaData['id'] ?? null
                        ];
                    }
                } else if ($statusVerifikasi === 'perlu_perbaikan') {
                    $verifikasiData = [
                        'status_verifikasi' => $statusVerifikasi,
                        'keterangan_text' => $keterangan,
                        'verified_at' => $pesertaData['verified_at'] ?? null,
                        'id_peserta' => $pesertaData['id'] ?? null
                    ];
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data santri berhasil diambil',
                'data' => $santriData,
                'verifikasi' => $verifikasiData
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Error in getDetailSantri: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data santri: ' . $e->getMessage()
            ]);
        }
    }

    public function printKartuUjian()
    {
        try {
            // Set memory limit dan timeout
            ini_set('memory_limit', '256M');
            set_time_limit(300);
            mb_internal_encoding('UTF-8');

            // Ambil data dari POST request
            $santriIds = $this->request->getPost('santri_ids');
            $typeUjian = $this->request->getPost('typeUjian') ?? 'munaqosah';
            $tahunAjaran = $this->request->getPost('tahunAjaran');
            $filterTpq = $this->request->getPost('filterTpq') ?? 0;
            $filterKelas = $this->request->getPost('filterKelas') ?? 0;

            // Validasi input
            if (empty($santriIds)) {
                throw new \Exception('Tidak ada santri yang dipilih untuk dicetak');
            }

            // Decode JSON jika berupa string
            if (is_string($santriIds)) {
                $santriIds = json_decode($santriIds, true);
            }

            if (!is_array($santriIds) || empty($santriIds)) {
                throw new \Exception('Data santri tidak valid');
            }

            // Ambil data peserta munaqosah dengan relasi
            $builder = $this->db->table('tbl_munaqosah_peserta mp');
            $select = 'mp.*, s.*, t.NamaTpq, '
                . 'mn.NoPeserta, mn.TypeUjian, '
                . 'COALESCE('
                . '(SELECT k.NamaKelas FROM tbl_kelas_santri ks LEFT JOIN tbl_kelas k ON k.IdKelas = ks.IdKelas WHERE ks.IdSantri = mp.IdSantri ORDER BY (ks.IdTahunAjaran = mp.IdTahunAjaran AND ks.IdTpq = mp.IdTpq AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mp.IdTahunAjaran AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mp.IdTahunAjaran) DESC, (ks.Status = 1) DESC, ks.Id DESC LIMIT 1), '
                . '(SELECT k2.NamaKelas FROM tbl_kelas k2 WHERE k2.IdKelas = s.IdKelas)'
                . ') AS NamaKelas, '
                . 'COALESCE('
                . '(SELECT ks.IdKelas FROM tbl_kelas_santri ks WHERE ks.IdSantri = mp.IdSantri ORDER BY (ks.IdTahunAjaran = mp.IdTahunAjaran AND ks.IdTpq = mp.IdTpq AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mp.IdTahunAjaran AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mp.IdTahunAjaran) DESC, (ks.Status = 1) DESC, ks.Id DESC LIMIT 1), '
                . 's.IdKelas'
                . ') AS IdKelas';
            $builder->select($select, false);
            $builder->join('tbl_santri_baru s', 's.IdSantri = mp.IdSantri', 'left');
            $builder->join('tbl_tpq t', 't.IdTpq = mp.IdTpq', 'left');
            $builder->join('tbl_munaqosah_registrasi_uji mn', 'mn.IdSantri = mp.IdSantri AND mn.IdTahunAjaran = mp.IdTahunAjaran AND mn.TypeUjian = "' . $typeUjian . '"', 'left');
            $builder->whereIn('mp.IdSantri', $santriIds);
            $builder->where('mp.IdTahunAjaran', $tahunAjaran);
            $builder->where('mn.NoPeserta IS NOT NULL'); // Hanya ambil yang sudah ada nomor peserta

            // Filter TPQ
            if ($filterTpq != 0) {
                $builder->where('mp.IdTpq', $filterTpq);
            }

            // Filter Kelas
            if ($filterKelas != 0) {
                $builder->having('IdKelas', $filterKelas);
            }

            $builder->groupBy('mp.IdSantri');
            $builder->orderBy('mp.IdTpq', 'ASC');
            $builder->orderBy('s.NamaSantri', 'ASC');

            $pesertaData = $builder->get()->getResultArray();

            // Debug log untuk melihat jumlah data
            log_message('info', 'Print Kartu Ujian - Jumlah data peserta: ' . count($pesertaData));
            log_message('info', 'Print Kartu Ujian - Data peserta: ' . json_encode(array_column($pesertaData, 'IdSantri')));

            if (empty($pesertaData)) {
                throw new \Exception('Tidak ada data peserta yang ditemukan untuk dicetak');
            }

            // check HasKey IdSantri di tabel tbl_munaqosah_peserta dari data pesertaData
            $hasKey = $this->db->table('tbl_munaqosah_peserta')
                ->whereIn('IdSantri', array_column($pesertaData, 'IdSantri'))
                ->get()
                ->getResultArray();

            // Buat mapping IdSantri -> HasKey
            $hasKeyMap = [];
            foreach ($hasKey as $hk) {
                $hasKeyMap[$hk['IdSantri']] = $hk['HasKey'];
            }

            // Tambahkan HasKey ke data peserta
            foreach ($pesertaData as &$peserta) {
                $peserta['HasKey'] = $hasKeyMap[$peserta['IdSantri']] ?? null;
            }


            // Siapkan array untuk batch update
            $batchUpdateData = [];

            // Tambahkan QR code ke data peserta
            foreach ($pesertaData as &$peserta) {
                $noPeserta = $peserta['NoPeserta'];

                // Generate QR code langsung untuk nomor peserta
                $qrOptions = new QROptions([
                    'outputType' => \chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG,
                    'eccLevel' => \chillerlan\QRCode\Common\EccLevel::L,
                    'scale' => 2,
                    'imageBase64' => false,
                    'addQuietzone' => true,
                    'quietzoneSize' => 1,
                ]);

                // QR Code untuk nomor peserta
                $qrCode = new QRCode($qrOptions);
                $qrContent = (string)$noPeserta;
                $svgContent = $qrCode->render($qrContent);
                $base64Svg = 'data:image/svg+xml;base64,' . base64_encode($svgContent);
                $peserta['qrCode'] = '<img src="' . $base64Svg . '" style="width: 30px; height: 30px;" />';

                // QR Code footer untuk link
                $footerQrOptions = new QROptions([
                    'outputType' => \chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG,
                    'eccLevel' => \chillerlan\QRCode\Common\EccLevel::L,
                    'scale' => 2,
                    'imageBase64' => false,
                    'addQuietzone' => true,
                    'quietzoneSize' => 1,
                ]);

                // Jika HasKey sudah ada, gunakan HasKey yang sudah ada
                if ($peserta['HasKey'] != null && $peserta['HasKey'] != '') {
                    $hash = $peserta['HasKey'];
                } else {
                    // Generate unique key yang aman
                    $hash = $this->generateUniqueHasKey();
                    $batchUpdateData[] = [
                        'IdSantri' => $peserta['IdSantri'],
                        'HasKey' => $hash
                    ];
                }

                // QR Code footer untuk link hasil ujian
                $footerQrCode = new QRCode($footerQrOptions);
                $footerSvgContent = $footerQrCode->render('https://tpqsmart.simpedis.com/cek-status/' . $hash);
                $footerBase64Svg = 'data:image/svg+xml;base64,' . base64_encode($footerSvgContent);
                $peserta['footerQrCode'] = '<img src="' . $footerBase64Svg . '" style="width: 50px; height: 50px;" />';
            }

            // Batch update HasKey setelah loop selesai
            if (!empty($batchUpdateData)) {
                $this->db->table('tbl_munaqosah_peserta')->updateBatch($batchUpdateData, 'IdSantri');
                log_message('info', 'Batch update HasKey for ' . count($batchUpdateData) . ' participants');
            }

            // Siapkan data untuk view
            $pesertaData = $this->attachGroupPesertaToPeserta($pesertaData, (string)$tahunAjaran, (string)$typeUjian);
            $data = [
                'peserta' => $pesertaData,
                'typeUjian' => $typeUjian,
                'tahunAjaran' => $tahunAjaran
            ];

            // Load view untuk PDF
            $html = view('backend/Munaqosah/printKartuUjian', $data);

            // Setup Dompdf
            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('isRemoteEnabled', false);
            $options->set('defaultFont', 'Arial');
            $options->set('isFontSubsettingEnabled', true);
            $options->set('defaultMediaType', 'print');
            $options->set('isJavascriptEnabled', false);
            $options->set('isCssFloatEnabled', true);
            $options->set('isHtml5ParserEnabled', true);
            $options->set('debugPng', false);
            $options->set('debugKeepTemp', false);
            $options->set('debugCss', false);

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('F4', 'portrait');
            $dompdf->render();

            // Output PDF
            $filename = 'kartu_ujian_' . $typeUjian . '_' . date('Y-m-d_H-i-s') . '.pdf';

            // Hapus semua output sebelumnya
            if (ob_get_level()) {
                ob_end_clean();
            }

            // Set header
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            // Output PDF
            echo $dompdf->output();
            exit();
        } catch (\Exception $e) {
            log_message('error', 'Munaqosah: printKartuUjian - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF: ' . $e->getMessage());
        }
    }

    // ==================== JURI MUNAQOSAH ====================

    /**
     * Halaman list juri dan panitia munaqosah
     */
    public function listUserJuriMunaqosah()
    {
        // Ambil IdTpq dari session
        $idTpq = session()->get('IdTpq');

        // Cek apakah user adalah Admin atau Operator
        $isAdmin = in_groups('Admin') || (empty($idTpq) || $idTpq == 0);
        $isOperator = in_groups('Operator');

        // Ambil data grup materi ujian langsung dari model
        $DataGrupMateriUjian = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();

        // Ambil data TPQ untuk dropdown
        // Jika Admin, ambil semua TPQ; jika Operator, hanya TPQ sendiri
        if ($isAdmin) {
            // Ambil semua TPQ untuk admin
            $DataTpqDropdown = $this->helpFunction->getDataTpq(null);
        } else {
            // Operator hanya TPQ sendiri
            $DataTpqDropdown = $this->helpFunction->getDataTpq($idTpq);
        }

        // Ambil data juri dengan relasi untuk ditampilkan langsung
        // Untuk filter, kita akan ambil semua data dulu, kemudian filter di frontend
        $DataJuri = $this->munaqosahJuriModel->getJuriWithRelations($isAdmin ? null : $idTpq);

        // Ambil data panitia dari users table dengan group_id = 6
        $DataPanitia = $this->getPanitiaFromUsers($isAdmin ? null : $idTpq);

        $roomConfig = $this->getRoomIdRange($idTpq);

        // Ambil data guru aktif untuk pilihan nama juri
        $guruBuilder = $this->db->table('tbl_guru g');
        $guruBuilder->select('g.IdGuru, g.Nama, g.IdTpq, t.NamaTpq');
        $guruBuilder->join('tbl_tpq t', 't.IdTpq = g.IdTpq', 'left');
        $guruBuilder->where('g.Status', '1');
        $guruBuilder->orderBy('g.Nama', 'ASC');
        if (!$isAdmin && !empty($idTpq)) {
            $guruBuilder->where('g.IdTpq', $idTpq);
        }
        $DataGuru = $guruBuilder->get()->getResultArray();

        $data = [
            'page_title' => 'Data Juri dan Panitia Munaqosah',
            'juri' => $DataJuri,
            'panitia' => $DataPanitia,
            'grupMateriUjian' => $DataGrupMateriUjian,
            'tpqDropdown' => $DataTpqDropdown,
            'guruList' => $DataGuru,
            'roomOptions' => $roomConfig['rooms'],
            'roomIdMin' => $roomConfig['min'],
            'roomIdMax' => $roomConfig['max'],
            'isAdmin' => $isAdmin,
            'isOperator' => $isOperator,
            'sessionIdTpq' => $idTpq,
        ];
        return view('backend/Munaqosah/listUserJuriMunaqosah', $data);
    }


    /**
     * Get grup materi ujian untuk dropdown
     */
    public function getGrupMateriUjian()
    {
        try {
            $grupMateri = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();
            return $this->response->setJSON([
                'success' => true,
                'data' => $grupMateri
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengambil data grup materi: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Display data nilai juri page
     */
    public function dataNilaiJuri()
    {
        helper('munaqosah');

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

        $idTpq = session()->get('IdTpq');
        $dataTpq = $this->helpFunction->getDataTpq($idTpq);

        // Cek apakah user adalah Juri
        $isJuri = in_groups('Juri');
        $currentJuriData = null;
        $currentJuriId = null;
        $currentTypeUjian = null;

        if ($isJuri) {
            // Ambil data juri yang sedang login
            $usernameJuri = user()->username;
            $currentJuriData = $this->munaqosahJuriModel->getJuriByUsernameJuri($usernameJuri);

            if ($currentJuriData) {
                $currentJuriId = $currentJuriData->IdJuri;
                $currentTypeUjian = $currentJuriData->TypeUjian ?? 'munaqosah';
            }
        }

        // Ambil daftar juri untuk dropdown (hanya untuk admin)
        $juriList = [];
        if (!$isJuri) {
            if ($idTpq && $idTpq != 0) {
                $juriList = $this->munaqosahJuriModel->getJuriByTpq($idTpq);
            } else {
                // Jika admin, ambil semua juri aktif
                $juriList = $this->munaqosahJuriModel->where('Status', 'Aktif')->findAll();
            }
        }

        // Ambil nilai min dan max dari konfigurasi
        $nilaiMinimal = 40;
        $nilaiMaximal = 99;
        if ($currentJuriData && !empty($currentJuriData->IdTpq)) {
            $configIdTpq = (string)$currentJuriData->IdTpq;
            $nilaiMinimal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, 'NilaiMinimal', 40);
            $nilaiMaximal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, 'NilaiMaximal', 99);
        } else {
            $nilaiMinimal = $this->munaqosahKonfigurasiModel->getSettingAsInt('default', 'NilaiMinimal', 40);
            $nilaiMaximal = $this->munaqosahKonfigurasiModel->getSettingAsInt('default', 'NilaiMaximal', 99);
        }

        $data = [
            'page_title' => 'Data Nilai Juri',
            'current_tahun_ajaran' => $currentTahunAjaran,
            'tpqDropdown' => $dataTpq,
            'juriList' => $juriList,
            'isJuri' => $isJuri,
            'currentJuriId' => $currentJuriId,
            'currentJuriData' => $currentJuriData ? [
                'IdJuri' => $currentJuriData->IdJuri,
                'UsernameJuri' => $currentJuriData->UsernameJuri,
                'TypeUjian' => $currentJuriData->TypeUjian ?? 'munaqosah',
            ] : null,
            'currentTypeUjian' => $currentTypeUjian,
            'nilai_minimal' => $nilaiMinimal,
            'nilai_maximal' => $nilaiMaximal,
        ];

        return view('backend/Munaqosah/dataNilaiJuri', $data);
    }

    /**
     * Get data nilai juri untuk ditampilkan
     */
    public function getDataNilaiJuri()
    {
        $idJuri = $this->request->getPost('IdJuri');
        $idTahunAjaran = $this->request->getPost('IdTahunAjaran');
        $typeUjian = $this->request->getPost('TypeUjian') ?? 'munaqosah';

        if (empty($idJuri)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'IdJuri harus diisi'
            ]);
        }

        if (empty($idTahunAjaran)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'IdTahunAjaran harus diisi'
            ]);
        }

        try {
            // Ambil data juri
            $juriData = $this->munaqosahJuriModel->getJuriByIdJuri($idJuri);
            if (empty($juriData)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data juri tidak ditemukan'
                ]);
            }

            $idGrupMateriUjian = $juriData['IdGrupMateriUjian'] ?? null;
            if (empty($idGrupMateriUjian)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Juri tidak memiliki grup materi ujian'
                ]);
            }

            // Ambil data nilai yang sudah diinput oleh juri ini
            $nilaiBuilder = $this->db->table('tbl_munaqosah_nilai n');
            $nilaiBuilder->select('n.*, r.NoPeserta, r.IdSantri, r.IdTpq, r.TypeUjian as RegTypeUjian, 
                s.NamaSantri, t.NamaTpq, km.NamaKategoriMateri');
            $nilaiBuilder->join('tbl_munaqosah_registrasi_uji r', 'r.NoPeserta = n.NoPeserta AND r.IdKategoriMateri = n.IdKategoriMateri AND r.IdTahunAjaran = n.IdTahunAjaran AND r.TypeUjian = n.TypeUjian', 'left');
            $nilaiBuilder->join('tbl_santri_baru s', 's.IdSantri = n.IdSantri', 'left');
            $nilaiBuilder->join('tbl_tpq t', 't.IdTpq = n.IdTpq', 'left');
            $nilaiBuilder->join('tbl_kategori_materi km', 'km.IdKategoriMateri = n.IdKategoriMateri', 'left');
            $nilaiBuilder->where('n.IdJuri', $idJuri);
            $nilaiBuilder->where('n.IdTahunAjaran', $idTahunAjaran);
            $nilaiBuilder->where('n.TypeUjian', $typeUjian);
            $nilaiBuilder->where('n.IdGrupMateriUjian', $idGrupMateriUjian);
            $nilaiBuilder->orderBy('n.NoPeserta', 'ASC');
            $nilaiBuilder->orderBy('n.IdKategoriMateri', 'ASC');

            $nilaiRows = $nilaiBuilder->get()->getResultArray();

            if (empty($nilaiRows)) {
                return $this->response->setJSON([
                    'success' => true,
                    'data' => [
                        'categories' => [],
                        'rows' => [],
                        'meta' => [
                            'IdJuri' => $idJuri,
                            'UsernameJuri' => $juriData['UsernameJuri'] ?? '',
                            'IdGrupMateriUjian' => $idGrupMateriUjian,
                            'IdTahunAjaran' => $idTahunAjaran,
                            'TypeUjian' => $typeUjian,
                        ]
                    ]
                ]);
            }

            // Buat map kategori materi
            $categoriesMap = [];
            foreach ($nilaiRows as $row) {
                $catId = $row['IdKategoriMateri'];
                if (empty($catId)) continue;

                if (!isset($categoriesMap[$catId])) {
                    $categoriesMap[$catId] = [
                        'id' => $catId,
                        'name' => $row['NamaKategoriMateri'] ?? $catId,
                        'IdGrupMateriUjian' => $idGrupMateriUjian,
                    ];
                }
            }

            // Ambil konfigurasi MaxJuriPerRoom untuk grup materi
            $configIdTpq = (!empty($juriData['IdTpq'])) ? (string)$juriData['IdTpq'] : 'default';
            $settingKey = 'MaxJuriPerRoom_' . $idGrupMateriUjian;
            $maxJuriSetting = $this->munaqosahKonfigurasiModel->getSetting($configIdTpq, $settingKey);
            $maxJuri = ($maxJuriSetting !== null && is_numeric($maxJuriSetting)) ? (int)$maxJuriSetting : 2;

            // Set maxJuri untuk setiap kategori
            foreach ($categoriesMap as $catId => $catData) {
                $categoriesMap[$catId]['maxJuri'] = $maxJuri;
            }

            ksort($categoriesMap);
            $categories = array_values($categoriesMap);

            // Buat map peserta dengan nilai
            $pesertaMap = [];
            foreach ($nilaiRows as $row) {
                $np = $row['NoPeserta'];
                $catId = $row['IdKategoriMateri'];

                if (!isset($pesertaMap[$np])) {
                    $pesertaMap[$np] = [
                        'NoPeserta' => $np,
                        'IdSantri' => $row['IdSantri'],
                        'IdTpq' => $row['IdTpq'],
                        'NamaSantri' => $row['NamaSantri'] ?? '-',
                        'NamaTpq' => $row['NamaTpq'] ?? '-',
                        'TypeUjian' => $row['RegTypeUjian'] ?? $typeUjian,
                        'IdTahunAjaran' => $idTahunAjaran,
                        'nilai' => [],
                        'nilaiIds' => [], // Untuk menyimpan ID nilai untuk edit
                    ];
                }

                // Simpan nilai dengan ID
                if (!isset($pesertaMap[$np]['nilai'][$catId])) {
                    $pesertaMap[$np]['nilai'][$catId] = [];
                    $pesertaMap[$np]['nilaiIds'][$catId] = [];
                }

                // Simpan nilai dan ID
                $pesertaMap[$np]['nilai'][$catId][0] = (float)$row['Nilai'];
                $pesertaMap[$np]['nilaiIds'][$catId][0] = $row['id']; // ID dari tabel nilai untuk edit
            }

            // Convert pesertaMap ke array
            $rows = array_values($pesertaMap);

            return $this->response->setJSON([
                'success' => true,
                'data' => [
                    'categories' => $categories,
                    'rows' => $rows,
                    'meta' => [
                        'IdJuri' => $idJuri,
                        'UsernameJuri' => $juriData['UsernameJuri'] ?? '',
                        'IdGrupMateriUjian' => $idGrupMateriUjian,
                        'IdTahunAjaran' => $idTahunAjaran,
                        'TypeUjian' => $typeUjian,
                        'maxJuri' => $maxJuri,
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in getDataNilaiJuri: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get detail nilai untuk edit
     */
    public function getDetailNilai()
    {
        $id = $this->request->getPost('id');

        if (empty($id)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'ID nilai harus diisi'
            ]);
        }

        try {
            $nilai = $this->nilaiMunaqosahModel->find($id);
            if (empty($nilai)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data nilai tidak ditemukan'
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'data' => $nilai
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in getDetailNilai: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update nilai
     */
    public function updateNilai()
    {
        $id = $this->request->getPost('id');
        $nilai = $this->request->getPost('Nilai');
        $catatan = $this->request->getPost('Catatan');

        if (empty($id)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'ID nilai harus diisi'
            ]);
        }

        if ($nilai === null || $nilai === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nilai harus diisi'
            ]);
        }

        $nilai = (float)$nilai;
        if ($nilai < 0 || $nilai > 100) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nilai harus antara 0-100'
            ]);
        }

        try {
            // Ambil data nilai yang akan diupdate
            $nilaiData = $this->nilaiMunaqosahModel->find($id);
            if (empty($nilaiData)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data nilai tidak ditemukan'
                ]);
            }

            // Update data
            $updateData = [
                'Nilai' => $nilai,
                'Catatan' => $catatan ?? $nilaiData['Catatan'],
                'IsModified' => 1,
                'ModifiedBy' => session()->get('username') ?? 'System',
                'ModifiedAt' => date('Y-m-d H:i:s'),
                'ModificationReason' => 'Edit dari halaman Data Nilai Juri'
            ];

            if ($this->nilaiMunaqosahModel->update($id, $updateData)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Nilai berhasil diperbarui'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal memperbarui nilai',
                    'errors' => $this->nilaiMunaqosahModel->errors()
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Error in updateNilai: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Verify Admin/Operator credentials for editing nilai
     */
    public function verifyEditNilaiCredentials()
    {
        try {
            $username = $this->request->getPost('username');
            $password = $this->request->getPost('password');
            $typeUjian = $this->request->getPost('typeUjian') ?? 'munaqosah';
            $idNilai = $this->request->getPost('idNilai'); // ID nilai yang akan diedit

            if (empty($username)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'message' => 'Username tidak boleh kosong'
                ]);
            }

            if (empty($password)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'message' => 'Password tidak boleh kosong'
                ]);
            }

            // Verify user
            $userModel = new \App\Models\UserModel();
            $user = $userModel->where('username', $username)->first();

            if (!$user) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'AUTHENTICATION_ERROR',
                    'message' => 'Username tidak ditemukan'
                ]);
            }

            if (!$user['active']) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'AUTHENTICATION_ERROR',
                    'message' => 'User tidak aktif'
                ]);
            }

            // Verify password using Myth\Auth\Password
            $passwordLib = new \Myth\Auth\Password();
            if (!$passwordLib->verify($password, $user['password_hash'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'AUTHENTICATION_ERROR',
                    'message' => 'Password tidak valid'
                ]);
            }

            // Check authorization based on typeUjian - query groups dari database
            $builder = $this->db->table('auth_groups_users agu');
            $builder->select('ag.name');
            $builder->join('auth_groups ag', 'ag.id = agu.group_id', 'inner');
            $builder->where('agu.user_id', $user['id']);

            $userGroups = $builder->get()->getResultArray();

            $isAdmin = false;
            $isOperator = false;

            foreach ($userGroups as $group) {
                if ($group['name'] === 'Admin') {
                    $isAdmin = true;
                }
                if ($group['name'] === 'Operator') {
                    $isOperator = true;
                }
            }

            if ($typeUjian === 'munaqosah') {
                // Untuk munaqosah, harus Admin
                if (!$isAdmin) {
                    return $this->response->setJSON([
                        'success' => false,
                        'status' => 'AUTHORIZATION_ERROR',
                        'message' => 'Hanya Admin yang dapat mengedit nilai Munaqosah'
                    ]);
                }
            } else if ($typeUjian === 'pra-munaqosah') {
                // Untuk pra-munaqosah, harus Operator
                if (!$isOperator) {
                    return $this->response->setJSON([
                        'success' => false,
                        'status' => 'AUTHORIZATION_ERROR',
                        'message' => 'Hanya Operator yang dapat mengedit nilai Pra-Munaqosah'
                    ]);
                }

                // Validasi IdTpq: Operator hanya bisa edit nilai dari juri yang berasal dari TPQ yang sama
                if (!empty($idNilai)) {
                    // Ambil data nilai untuk mendapatkan IdTpq dari juri
                    $nilaiData = $this->nilaiMunaqosahModel->find($idNilai);
                    if (!empty($nilaiData)) {
                        // Ambil IdJuri dari nilai
                        $idJuri = $nilaiData['IdJuri'] ?? null;
                        if (!empty($idJuri)) {
                            // Ambil data juri untuk mendapatkan IdTpq
                            $juriData = $this->munaqosahJuriModel->getJuriByIdJuri($idJuri);
                            $idTpqJuri = $juriData['IdTpq'] ?? null;

                            // Ambil IdTpq dari Operator (user)
                            // Operator biasanya terkait dengan TPQ melalui tabel tbl_guru atau langsung dari user
                            $operatorIdTpq = null;

                            // Coba ambil dari tabel guru jika user terkait dengan guru
                            $guruData = $this->db->table('tbl_guru')
                                ->where('IdGuru', $user['nik'])
                                ->get()
                                ->getRowArray();

                            if ($guruData && !empty($guruData)) {
                                $operatorIdTpq = $guruData['IdTpq'] ?? null;
                            } else {
                                // Jika tidak ada di guru, coba ambil dari user langsung (jika ada field IdTpq di users)
                                $operatorIdTpq = $user['IdTpq'] ?? null;
                            }

                            // Validasi: IdTpq Operator harus sama dengan IdTpq Juri
                            if (!empty($idTpqJuri) && !empty($operatorIdTpq)) {
                                // Konversi ke string untuk perbandingan yang konsisten
                                $idTpqJuriStr = (string)$idTpqJuri;
                                $operatorIdTpqStr = (string)$operatorIdTpq;

                                if ($idTpqJuriStr !== $operatorIdTpqStr) {
                                    return $this->response->setJSON([
                                        'success' => false,
                                        'status' => 'AUTHORIZATION_ERROR',
                                        'message' => 'Operator hanya dapat mengedit nilai dari juri yang berasal dari TPQ yang sama. IdTpq Operator: ' . $operatorIdTpqStr . ', IdTpq Juri: ' . $idTpqJuriStr
                                    ]);
                                }
                            } else if (empty($operatorIdTpq)) {
                                return $this->response->setJSON([
                                    'success' => false,
                                    'status' => 'AUTHORIZATION_ERROR',
                                    'message' => 'Operator tidak memiliki IdTpq yang valid'
                                ]);
                            }
                        }
                    }
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Kredensial valid'
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in verifyEditNilaiCredentials: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'status' => 'SYSTEM_ERROR',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get data peserta untuk edit nilai (mirip cekPeserta)
     */
    public function getPesertaForEditNilai()
    {
        try {
            $noPeserta = $this->request->getPost('noPeserta');
            $idNilai = $this->request->getPost('idNilai');

            if (empty($noPeserta) && empty($idNilai)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'No Peserta atau ID Nilai harus diisi'
                ]);
            }

            // Ambil data nilai
            $nilaiPertama = null;
            if (!empty($idNilai)) {
                $nilaiPertama = $this->nilaiMunaqosahModel->find($idNilai);
                if (empty($nilaiPertama)) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Data nilai tidak ditemukan'
                    ]);
                }
                $noPeserta = $nilaiPertama['NoPeserta'];
            }

            // Ambil data registrasi peserta
            $registrasi = $this->munaqosahRegistrasiUjiModel
                ->where('NoPeserta', $noPeserta)
                ->where('IdTahunAjaran', $nilaiPertama['IdTahunAjaran'] ?? session()->get('IdTahunAjaran'))
                ->where('TypeUjian', $nilaiPertama['TypeUjian'] ?? 'munaqosah')
                ->first();

            if (empty($registrasi)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data registrasi peserta tidak ditemukan'
                ]);
            }

            // Ambil data santri
            $santriData = $this->santriBaruModel->getDetailSantri($registrasi['IdSantri']);
            if (empty($santriData)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data santri tidak ditemukan'
                ]);
            }

            // Ambil data juri dari nilai
            $juriData = $this->munaqosahJuriModel->getJuriByIdJuri($nilaiPertama['IdJuri'] ?? '');

            // Ambil grup materi
            $grupMateri = $this->grupMateriUjiMunaqosahModel
                ->where('IdGrupMateriUjian', $nilaiPertama['IdGrupMateriUjian'] ?? '')
                ->first();

            // Ambil materi berdasarkan registrasi
            $materiData = $this->munaqosahRegistrasiUjiModel->getMateriByNoPesertaAndGrup(
                $noPeserta,
                $nilaiPertama['IdGrupMateriUjian'] ?? '',
                $nilaiPertama['TypeUjian'] ?? 'munaqosah',
                $nilaiPertama['IdTahunAjaran'] ?? session()->get('IdTahunAjaran')
            );

            // Transform data materi untuk konsistensi
            $transformedMateriData = [];
            foreach ($materiData as $materi) {
                $namaKategori = $materi['NamaKategoriMateri'] ?? ($materi['KategoriMateriUjian'] ?? null);

                $transformedMateriData[] = [
                    'IdMateri' => $materi['IdMateri'],
                    'NamaMateri' => $materi['NamaMateri'],
                    'IdKategoriMateri' => $materi['IdKategoriMateri'] ?? null,
                    'NamaKategoriMateri' => $namaKategori,
                    'KategoriMateriUjian' => $namaKategori,
                    'IdGrupMateriUjian' => $materi['IdGrupMateriUjian'],
                    'WebLinkAyat' => isset($materi['WebLinkAyat']) ? $materi['WebLinkAyat'] : null,
                    'KategoriAsli' => isset($materi['KategoriAsli']) ? $materi['KategoriAsli'] : null
                ];
            }

            // Ambil semua nilai yang sudah ada untuk peserta ini (dari juri yang sama)
            $nilaiYangAda = $this->nilaiMunaqosahModel
                ->where('NoPeserta', $noPeserta)
                ->where('IdJuri', $nilaiPertama['IdJuri'] ?? '')
                ->where('IdTahunAjaran', $nilaiPertama['IdTahunAjaran'] ?? '')
                ->where('TypeUjian', $nilaiPertama['TypeUjian'] ?? '')
                ->findAll();

            // Buat map nilai yang sudah ada berdasarkan IdMateri
            $nilaiMap = [];
            foreach ($nilaiYangAda as $nilai) {
                $nilaiMap[$nilai['IdMateri']] = [
                    'id' => $nilai['id'],
                    'Nilai' => $nilai['Nilai'],
                    'Catatan' => $nilai['Catatan']
                ];
            }

            // Ambil kategori kesalahan per kategori materi (mirip cekPeserta)
            $kategoriNames = array_unique(array_filter(array_map(function ($materi) {
                return $materi['KategoriMateriUjian'] ?? $materi['NamaKategoriMateri'] ?? null;
            }, $transformedMateriData)));

            $errorCategoriesByKategori = [];
            if (!empty($kategoriNames)) {
                $errorCategoryRows = $this->munaqosahKategoriKesalahanModel
                    ->select('tbl_munaqosah_kategori_kesalahan.IdKategoriKesalahan, tbl_munaqosah_kategori_kesalahan.NamaKategoriKesalahan, tbl_munaqosah_kategori_kesalahan.NilaiMin, tbl_munaqosah_kategori_kesalahan.NilaiMax, tbl_kategori_materi.NamaKategoriMateri')
                    ->join('tbl_kategori_materi', 'tbl_kategori_materi.IdKategoriMateri = tbl_munaqosah_kategori_kesalahan.IdKategoriMateri', 'left')
                    ->whereIn('tbl_kategori_materi.NamaKategoriMateri', $kategoriNames)
                    ->where('tbl_munaqosah_kategori_kesalahan.Status', 'Aktif')
                    ->orderBy('tbl_kategori_materi.NamaKategoriMateri', 'ASC')
                    ->orderBy('tbl_munaqosah_kategori_kesalahan.IdKategoriKesalahan', 'ASC')
                    ->findAll();

                foreach ($errorCategoryRows as $row) {
                    $kategoriName = $row['NamaKategoriMateri'] ?? null;
                    $idKesalahan = $row['IdKategoriKesalahan'] ?? null;
                    $namaKesalahan = $row['NamaKategoriKesalahan'] ?? null;
                    $nilaiMin = isset($row['NilaiMin']) ? (int)$row['NilaiMin'] : null;
                    $nilaiMax = isset($row['NilaiMax']) ? (int)$row['NilaiMax'] : null;

                    if (!$kategoriName || !$namaKesalahan || !$idKesalahan) {
                        continue;
                    }

                    if (!isset($errorCategoriesByKategori[$kategoriName])) {
                        $errorCategoriesByKategori[$kategoriName] = [];
                    }

                    // Cek apakah kategori kesalahan dengan id yang sama sudah ada
                    $exists = false;
                    foreach ($errorCategoriesByKategori[$kategoriName] as $existing) {
                        if (is_array($existing) && $existing['id'] === $idKesalahan) {
                            $exists = true;
                            break;
                        } elseif (is_string($existing)) {
                            // Skip untuk format lama
                            continue;
                        }
                    }

                    if (!$exists) {
                        // Simpan sebagai object dengan id, nama, nilaiMin, dan nilaiMax
                        $errorCategoriesByKategori[$kategoriName][] = [
                            'id' => $idKesalahan,
                            'nama' => $namaKesalahan,
                            'nilaiMin' => $nilaiMin,
                            'nilaiMax' => $nilaiMax
                        ];
                    }
                }

                // Pastikan semua array sudah di-index ulang
                foreach ($errorCategoriesByKategori as $kategori => $daftarKesalahan) {
                    $errorCategoriesByKategori[$kategori] = array_values($daftarKesalahan);
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'data' => [
                    'peserta' => [
                        'NoPeserta' => $noPeserta,
                        'IdSantri' => $santriData['IdSantri'],
                        'NamaSantri' => $santriData['NamaSantri'],
                        'IdTpq' => $registrasi['IdTpq'],
                    ],
                    'juri' => [
                        'IdJuri' => $juriData['IdJuri'] ?? '',
                        'UsernameJuri' => $juriData['UsernameJuri'] ?? '',
                        'NamaMateriGrup' => $grupMateri['NamaMateriGrup'] ?? '',
                        'RoomId' => $juriData['RoomId'] ?? '',
                    ],
                    'materi' => $transformedMateriData,
                    'nilai_yang_ada' => $nilaiMap,
                    'error_categories' => $errorCategoriesByKategori,
                    'typeUjian' => $nilaiPertama['TypeUjian'] ?? 'munaqosah',
                    'idTahunAjaran' => $nilaiPertama['IdTahunAjaran'] ?? session()->get('IdTahunAjaran'),
                ]
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in getPesertaForEditNilai: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update nilai dengan alasan edit (versi baru)
     */
    public function updateNilaiWithReason()
    {
        $idNilai = $this->request->getPost('idNilai');
        $alasanEdit = $this->request->getPost('alasanEdit');
        $nilaiData = $this->request->getPost('nilai');
        $catatanData = $this->request->getPost('catatan') ?? [];

        if (empty($idNilai)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'ID nilai harus diisi'
            ]);
        }

        if (empty($alasanEdit)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Alasan edit harus diisi'
            ]);
        }

        if (empty($nilaiData) || !is_array($nilaiData)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data nilai harus diisi'
            ]);
        }

        try {
            // Ambil data nilai pertama untuk mendapatkan info dasar
            $nilaiPertama = $this->nilaiMunaqosahModel->find($idNilai);
            if (empty($nilaiPertama)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data nilai tidak ditemukan'
                ]);
            }

            $noPeserta = $nilaiPertama['NoPeserta'];
            $idJuri = $nilaiPertama['IdJuri'];
            $typeUjian = $nilaiPertama['TypeUjian'];
            $idTahunAjaran = $nilaiPertama['IdTahunAjaran'];

            // Validasi nilai
            foreach ($nilaiData as $idMateri => $nilai) {
                if (!is_numeric($nilai)) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Format nilai tidak valid untuk materi ' . $idMateri
                    ]);
                }

                $nilai = floatval($nilai);
                // Ambil nilai min/max dari konfigurasi
                $configIdTpq = $nilaiPertama['IdTpq'] ?? 'default';
                $nilaiMinimal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, 'NilaiMinimal', 40);
                $nilaiMaximal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, 'NilaiMaximal', 99);

                if ($nilai < $nilaiMinimal || $nilai > $nilaiMaximal) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Nilai untuk materi ' . $idMateri . ' harus dalam range ' . $nilaiMinimal . '-' . $nilaiMaximal
                    ]);
                }
            }

            // Update semua nilai untuk peserta ini dari juri yang sama
            $updateCount = 0;
            foreach ($nilaiData as $idMateri => $nilai) {
                // Cari nilai berdasarkan IdMateri, NoPeserta, dan IdJuri
                $nilaiRecord = $this->nilaiMunaqosahModel
                    ->where('IdMateri', $idMateri)
                    ->where('NoPeserta', $noPeserta)
                    ->where('IdJuri', $idJuri)
                    ->where('IdTahunAjaran', $idTahunAjaran)
                    ->where('TypeUjian', $typeUjian)
                    ->first();

                if ($nilaiRecord) {
                    $catatan = isset($catatanData[$idMateri]) ? $catatanData[$idMateri] : $nilaiRecord['Catatan'];

                    $updateData = [
                        'Nilai' => (float)$nilai,
                        'Catatan' => $catatan,
                        'IsModified' => 1,
                        'ModifiedBy' => session()->get('username') ?? 'System',
                        'ModifiedAt' => date('Y-m-d H:i:s'),
                        'ModificationReason' => $alasanEdit
                    ];

                    if ($this->nilaiMunaqosahModel->update($nilaiRecord['id'], $updateData)) {
                        $updateCount++;
                    }
                }
            }

            if ($updateCount > 0) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Nilai berhasil diperbarui (' . $updateCount . ' nilai)'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tidak ada nilai yang berhasil diperbarui'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Error in updateNilaiWithReason: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get TPQ data untuk dropdown
     */
    public function getTpqDataForJuri()
    {
        try {
            $tpq = $this->tpqModel->findAll();
            return $this->response->setJSON([
                'success' => true,
                'data' => $tpq
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengambil data TPQ: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Generate username juri berdasarkan grup materi dan TPQ
     */
    public function generateUsernameJuri()
    {
        try {
            // Set header untuk kompatibilitas browser
            $this->response->setHeader('Content-Type', 'application/json; charset=utf-8');
            $this->response->setHeader('Cache-Control', 'no-cache, must-revalidate');

            $idGrupMateriUjian = $this->request->getPost('IdGrupMateriUjian');
            $idTpq = $this->request->getPost('IdTpq') ?: '';

            // Ambil nama grup materi dari tbl_munaqosah_grup_materi_uji
            $namaGrupMateri = $this->grupMateriUjiMunaqosahModel->getGrupMateriById($idGrupMateriUjian);

            if (!$idGrupMateriUjian) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'ID Grup Materi Ujian harus diisi'
                ]);
            }

            $usernameJuri = $this->munaqosahJuriModel->generateUsernameJuri($namaGrupMateri, $idTpq);

            if (!$usernameJuri) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal generate username juri'
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'username' => $usernameJuri
            ]);
        } catch (\Exception $e) {
            // Set header untuk error response juga
            $this->response->setHeader('Content-Type', 'application/json; charset=utf-8');
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal generate username: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Save juri baru
     */
    public function saveJuri()
    {
        try {
            $validation = \Config\Services::validation();

            // Set validation rules (TypeUjian ditentukan server-side berdasar IdTpq)
            $validation->setRules([
                'IdGrupMateriUjian' => 'required',
                'UsernameJuri' => 'required|max_length[100]|is_unique[tbl_munaqosah_juri.UsernameJuri]',
                'Status' => 'required|in_list[Aktif,Tidak Aktif]'
            ], [
                'IdGrupMateriUjian' => [
                    'required' => 'Grup Materi Ujian harus dipilih'
                ],
                'UsernameJuri' => [
                    'required' => 'Username Juri harus diisi',
                    'max_length' => 'Username Juri maksimal 100 karakter',
                    'is_unique' => 'Username Juri sudah digunakan'
                ],
                'Status' => [
                    'required' => 'Status harus dipilih',
                    'in_list' => 'Status harus Aktif atau Tidak Aktif'
                ]
            ]);

            if (!$validation->withRequest($this->request)->run()) {
                $errors = $validation->getErrors();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $errors
                ]);
            }

            // Generate IdJuri
            $idJuri = $this->munaqosahJuriModel->generateNextIdJuri();

            // Tentukan TypeUjian berdasarkan IdTpq (jika ada nilai dan bukan '0' maka pra-munaqosah, else munaqosah)
            $idTpqPost = $this->request->getPost('IdTpq');
            $computedTypeUjian = (!empty($idTpqPost) && $idTpqPost !== '0') ? 'pra-munaqosah' : 'munaqosah';

            $sessionIdTpq = session()->get('IdTpq');
            $roomConfigReferenceId = ($idTpqPost !== null && $idTpqPost !== '') ? $idTpqPost : $sessionIdTpq;
            $roomConfig = $this->getRoomIdRange($roomConfigReferenceId);
            $allowedRooms = $roomConfig['rooms'];
            $roomIdMinLabel = sprintf('ROOM-%02d', $roomConfig['min']);
            $roomIdMaxLabel = sprintf('ROOM-%02d', $roomConfig['max']);

            // Validasi dan siapkan RoomId
            $roomIdPost = $this->request->getPost('RoomId');
            $roomId = null;
            if ($roomIdPost !== null && $roomIdPost !== '') {
                $roomIdPost = strtoupper(trim($roomIdPost));

                if (empty($allowedRooms) || !in_array($roomIdPost, $allowedRooms, true)) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Validasi gagal',
                        'errors' => [
                            'RoomId' => sprintf('Room ID tidak valid. Pilih %s sampai %s.', $roomIdMinLabel, $roomIdMaxLabel)
                        ]
                    ]);
                }

                $roomId = $roomIdPost;
            }

            // Prepare data
            $data = [
                'IdJuri' => $idJuri,
                'IdTpq' => $this->request->getPost('IdTpq') ?: null,
                'UsernameJuri' => $this->request->getPost('UsernameJuri'),
                'IdGrupMateriUjian' => $this->request->getPost('IdGrupMateriUjian'),
                'RoomId' => $roomId,
                'TypeUjian' => $computedTypeUjian,
                'Status' => $this->request->getPost('Status')
            ];

            // Nama Juri / Fullname dan IdGuru (opsional jika dari guru)
            $namaJuri = trim($this->request->getPost('NamaJuri') ?? '');
            $idGuru = $this->request->getPost('IdGuru') ?: null;
            if (empty($namaJuri)) {
                $namaJuri = $data['UsernameJuri'];
            }

            // Start database transaction
            $this->db->transStart();

            try {
                // Save to tbl_munaqosah_juri
                if (!$this->munaqosahJuriModel->save($data)) {
                    $errors = $this->munaqosahJuriModel->errors();
                    throw new \Exception('Gagal menyimpan data juri: ' . implode(', ', $errors));
                }

                // Create user in MyAuth
                $email = $data['UsernameJuri'] . '@smartpq.simpedis.com';
                $password = $this->request->getPost('PasswordJuri') ?: 'JuriTpqSmart';

                // Hash password
                if (empty($password)) {
                    throw new \Exception('Password tidak boleh kosong');
                }

                $passwordHash = Password::hash($password);
                if (!$passwordHash) {
                    throw new \Exception('Gagal membuat hash password');
                }

                // Insert to users table with fullname & nik
                $userData = [
                    'fullname' => $namaJuri,
                    'nik' => $idGuru,
                    'username' => $data['UsernameJuri'],
                    'email' => $email,
                    'password_hash' => $passwordHash,
                    'active' => 1
                ];

                // Cek apakah username sudah ada di users
                $existingUser = $this->db->table('users')->where('username', $data['UsernameJuri'])->get()->getRow();
                if ($existingUser) {
                    throw new \Exception('Username sudah digunakan di sistem user');
                }

                // Cek apakah email sudah ada
                $existingEmail = $this->db->table('users')->where('email', $email)->get()->getRow();
                if ($existingEmail) {
                    throw new \Exception('Email sudah digunakan: ' . $email);
                }

                if (!$this->db->table('users')->insert($userData)) {
                    $error = $this->db->error();
                    throw new \Exception('Gagal menyimpan user: ' . ($error['message'] ?? 'Unknown error'));
                }

                $userId = $this->db->insertID();
                if (!$userId) {
                    throw new \Exception('Gagal mendapatkan ID user yang baru dibuat');
                }

                // Insert to auth_groups_users table
                $groupData = [
                    'group_id' => 5, // Group ID untuk juri
                    'user_id' => $userId,
                ];

                // Cek apakah group_id 5 ada
                $groupExists = $this->db->table('auth_groups')->where('id', 5)->get()->getRow();
                if (!$groupExists) {
                    throw new \Exception('Group ID 5 (Juri) tidak ditemukan di auth_groups');
                }

                if (!$this->db->table('auth_groups_users')->insert($groupData)) {
                    $error = $this->db->error();
                    throw new \Exception('Gagal menyimpan group user: ' . ($error['message'] ?? 'Unknown error'));
                }

                $this->db->transComplete();

                if ($this->db->transStatus() === false) {
                    $error = $this->db->error();
                    throw new \Exception('Database transaction failed: ' . ($error['message'] ?? 'Unknown database error'));
                }
            } catch (\Exception $e) {
                $this->db->transRollback();
                throw $e;
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data juri berhasil disimpan',
                'data' => $data
            ]);
        } catch (\Exception $e) {
            // Rollback sudah dilakukan di dalam try-catch internal
            // Tapi pastikan transaction di-rollback jika belum
            if ($this->db->transStatus() !== false) {
                $this->db->transRollback();
            }

            // Log error untuk debugging (opsional, bisa diaktifkan jika perlu)
            // log_message('error', 'Save Juri Error: ' . $e->getMessage());

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan data juri: ' . $e->getMessage()
            ]);
        }
    }



    /**
     * Update room juri
     */
    public function updateRoomJuri($id)
    {
        try {
            $roomIdPost = $this->request->getPost('RoomId');
            $roomIdPost = $roomIdPost !== null ? trim($roomIdPost) : '';

            $existingJuri = $this->munaqosahJuriModel->find($id);
            if (!$existingJuri) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data juri tidak ditemukan'
                ]);
            }

            $sessionIdTpq = session()->get('IdTpq');
            $roomConfigReferenceId = (!empty($existingJuri['IdTpq']) || $existingJuri['IdTpq'] === '0')
                ? $existingJuri['IdTpq']
                : $sessionIdTpq;

            $roomConfig = $this->getRoomIdRange($roomConfigReferenceId);
            $allowedRooms = $roomConfig['rooms'];
            $roomIdMinLabel = sprintf('ROOM-%02d', $roomConfig['min']);
            $roomIdMaxLabel = sprintf('ROOM-%02d', $roomConfig['max']);

            $roomId = null;
            if ($roomIdPost !== '') {
                $roomIdPost = strtoupper($roomIdPost);
                if (empty($allowedRooms) || !in_array($roomIdPost, $allowedRooms, true)) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Room ID tidak valid. Pilih ' . $roomIdMinLabel . ' sampai ' . $roomIdMaxLabel . '.'
                    ]);
                }
                $roomId = $roomIdPost;
            }

            $this->munaqosahJuriModel->update($id, [
                'RoomId' => $roomId
            ]);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Room juri berhasil diupdate'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update password juri
     */
    public function updatePasswordJuri($id)
    {
        try {
            $password = $this->request->getPost('password');

            if (!$password) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Password harus diisi'
                ]);
            }

            // Get existing juri data
            $existingJuri = $this->munaqosahJuriModel->find($id);
            if (!$existingJuri) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data juri tidak ditemukan'
                ]);
            }

            // Update password in users table
            $this->db->table('users')
                ->where('username', $existingJuri['UsernameJuri'])
                ->update([
                    'password_hash' => Password::hash($password),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Password juri berhasil diupdate'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengupdate password: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update nama/fullname juri
     */
    public function updateNamaJuri($id)
    {
        try {
            $namaJuri = trim($this->request->getPost('NamaJuri') ?? '');
            $idGuru = $this->request->getPost('IdGuru') ?: null;

            if (empty($namaJuri)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Nama juri harus diisi'
                ]);
            }

            // Get existing juri data
            $existingJuri = $this->munaqosahJuriModel->find($id);
            if (!$existingJuri) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data juri tidak ditemukan'
                ]);
            }

            // Update fullname & nik in users table
            $this->db->table('users')
                ->where('username', $existingJuri['UsernameJuri'])
                ->update([
                    'fullname' => $namaJuri,
                    'nik' => $idGuru,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Nama juri berhasil diperbarui'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengupdate nama juri: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Delete juri
     */
    public function deleteJuri($id)
    {
        try {
            // Get existing data
            $existingJuri = $this->munaqosahJuriModel->find($id);
            if (!$existingJuri) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data juri tidak ditemukan'
                ]);
            }

            // Start database transaction
            $this->db->transStart();

            // Delete from auth_groups_users
            $this->db->table('auth_groups_users')
                ->where('user_id', function ($builder) use ($existingJuri) {
                    $builder->select('id')
                        ->from('users')
                        ->where('username', $existingJuri['UsernameJuri']);
                })
                ->delete();

            // Delete from users
            $this->db->table('users')
                ->where('username', $existingJuri['UsernameJuri'])
                ->delete();

            // Delete from tbl_munaqosah_juri
            if (!$this->munaqosahJuriModel->delete($id)) {
                throw new \Exception('Gagal menghapus data juri');
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                throw new \Exception('Database transaction failed');
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data juri berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            $this->db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus data juri: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Print informasi username, password, dan tata cara login untuk juri
     */
    /**
     * Helper: Ambil daftar kategori kesalahan (opsional difilter sesuai IdGrupMateriUjian juri)
     */
    private function getKategoriKesalahanForGrup(?string $idGrupMateriUjian = null, bool $onlyMatchingGrup = false): array
    {
        $kategoriIds = null;
        if ($onlyMatchingGrup && !empty($idGrupMateriUjian)) {
            $materiCats = $this->db->table('tbl_munaqosah_materi')
                ->select('IdKategoriMateri')
                ->distinct()
                ->where('IdGrupMateriUjian', $idGrupMateriUjian)
                ->where('Status', 'Aktif')
                ->get()->getResultArray();

            $ids = [];
            foreach ($materiCats as $row) {
                if (!empty($row['IdKategoriMateri'])) {
                    $ids[] = $row['IdKategoriMateri'];
                }
            }
            $kategoriIds = array_values(array_unique($ids));
            if (empty($kategoriIds)) {
                return [];
            }
        }

        $builder = $this->db->table('tbl_munaqosah_kategori_kesalahan kk')
            ->select('kk.*, km.NamaKategoriMateri')
            ->join('tbl_kategori_materi km', 'km.IdKategoriMateri = kk.IdKategoriMateri', 'left')
            ->where('kk.Status', 'Aktif');

        if (is_array($kategoriIds)) {
            $builder->whereIn('kk.IdKategoriMateri', $kategoriIds);
        }

        return $builder->orderBy("CASE 
                WHEN km.NamaKategoriMateri LIKE '%Qur%' OR km.NamaKategoriMateri LIKE '%Baca%' THEN 1
                WHEN km.NamaKategoriMateri LIKE '%Surat%' OR km.NamaKategoriMateri LIKE '%Juz%' OR km.NamaKategoriMateri LIKE '%Hafalan%' THEN 2
                WHEN km.NamaKategoriMateri LIKE '%Sholat%' OR km.NamaKategoriMateri LIKE '%Ibadah%' OR km.NamaKategoriMateri LIKE '%Wudhu%' THEN 3
                WHEN km.NamaKategoriMateri LIKE '%Doa%' OR km.NamaKategoriMateri LIKE '%Do\'a%' THEN 4
                WHEN km.NamaKategoriMateri LIKE '%Dinul%' OR km.NamaKategoriMateri LIKE '%Teori%' OR km.NamaKategoriMateri LIKE '%Tajwid%' THEN 5
                WHEN km.NamaKategoriMateri LIKE '%Imla%' OR km.NamaKategoriMateri LIKE '%Tulis%' THEN 6
                ELSE 7
            END", "ASC", false)
            ->orderBy('km.NamaKategoriMateri', 'ASC')
            ->orderBy('kk.NilaiMin', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Helper: Ambil logo lembaga dalam format base64 untuk KOP surat PDF
     */
    private function getLogoBase64(?array $tpqInfo): string
    {
        if (empty($tpqInfo['LogoLembaga'])) {
            return '';
        }

        $logoPath = FCPATH . 'uploads/logo/' . $tpqInfo['LogoLembaga'];
        if (!file_exists($logoPath)) {
            return '';
        }

        $type = pathinfo($logoPath, PATHINFO_EXTENSION);
        $dataImg = file_get_contents($logoPath);
        return 'data:image/' . $type . ';base64,' . base64_encode($dataImg);
    }

    /**
     * Helper: Bangun konteks umum dokumen Pedoman Standar Klasifikasi Nilai & Kop Surat
     */
    private function buildKlasifikasiContext(?string $defaultType = null, ?string $defaultTpq = null): array
    {
        $typeUjian = $this->request->getVar('type') ?? ($defaultType ?: 'munaqosah');
        $idTpqRaw = $this->request->getVar('tpq');
        $idTpq = ($idTpqRaw !== null && $idTpqRaw !== '') ? trim((string)$idTpqRaw) : ($defaultTpq ?: '0');
        $tahunAjaran = $this->request->getVar('tahun_ajaran') ?: $this->helpFunction->getTahunAjaranSaatIni();

        $sessionIdTpq = session()->get('IdTpq');
        $isAdmin = in_groups('Admin') || (empty($sessionIdTpq) || $sessionIdTpq == 0);
        if (!$isAdmin && !empty($sessionIdTpq)) {
            $idTpq = (string)$sessionIdTpq;
            $typeUjian = 'pra-munaqosah';
        }

        $tpqInfo = null;
        if (!empty($idTpq) && $idTpq !== '0') {
            $tpqInfo = $this->db->table('tbl_tpq')->where('IdTpq', $idTpq)->get()->getRowArray();
        }

        $configKey = (!empty($idTpq) && $idTpq !== '0') ? (string)$idTpq : '0';

        return [
            'idTahunAjaran' => $tahunAjaran,
            'typeUjian' => $typeUjian,
            'idTpq' => $idTpq,
            'tpqInfo' => $tpqInfo,
            'logoBase64' => $this->getLogoBase64($tpqInfo),
            'nilaiMaximal' => $this->munaqosahKonfigurasiModel->getSettingAsInt($configKey, 'NilaiMaximal', 99),
            'nilaiMinimal' => $this->munaqosahKonfigurasiModel->getSettingAsInt($configKey, 'NilaiMinimal', 40),
            'nilaiKelulusan' => $this->munaqosahKonfigurasiModel->getSettingAsInt($configKey, 'NilaiKelulusan', 65),
        ];
    }

    public function printInfoJuri()
    {
        try {
            $juriId = $this->request->getPost('juriId');
            $includeKlasifikasi = $this->request->getPost('include_klasifikasi') === '1';
            $klasifikasiScope = $this->request->getPost('klasifikasi_scope') === 'all' ? 'all' : 'juri';

            if (empty($juriId)) {
                return redirect()->back()->with('error', 'ID Juri tidak ditemukan');
            }

            // Get juri data with relations by ID
            $builder = $this->db->table('tbl_munaqosah_juri j');
            $builder->select('j.*, t.NamaTpq, g.NamaMateriGrup, u.fullname as NamaJuri');
            $builder->join('tbl_tpq t', 't.IdTpq = j.IdTpq', 'left');
            $builder->join('tbl_munaqosah_grup_materi_uji g', 'g.IdGrupMateriUjian = j.IdGrupMateriUjian', 'left');
            $builder->join('users u', 'u.username = j.UsernameJuri', 'left');
            $builder->where('j.id', $juriId);
            $juri = $builder->get()->getRowArray();

            if (!$juri) {
                return redirect()->back()->with('error', 'Data juri tidak ditemukan');
            }

            // Get user data to check password
            $userModel = new \App\Models\UserModel();
            $user = $userModel->where('username', $juri['UsernameJuri'])->first();

            if (!$user) {
                return redirect()->back()->with('error', 'Data user tidak ditemukan');
            }

            // Check if password is default password
            $passwordLib = new \Myth\Auth\Password();
            $password = '********'; // Default hidden
            $isDefaultPassword = false;

            // Check if password matches default
            if ($passwordLib->verify('JuriTpqSmart', $user['password_hash'])) {
                $password = 'JuriTpqSmart';
                $isDefaultPassword = true;
            }

            // Prepare data for view
            $ctx = $this->buildKlasifikasiContext(
                $juri['TypeUjian'] ?? 'munaqosah',
                !empty($juri['IdTpq']) ? (string)$juri['IdTpq'] : '0'
            );
            $data = array_merge($ctx, [
                'juri' => $juri,
                'username' => $juri['UsernameJuri'],
                'password' => $password,
                'isDefaultPassword' => $isDefaultPassword,
                'includeKlasifikasi' => $includeKlasifikasi,
                'klasifikasiScope' => $klasifikasiScope,
            ]);

            if ($includeKlasifikasi) {
                $data['kategoriKesalahan'] = $this->getKategoriKesalahanForGrup(
                    $juri['IdGrupMateriUjian'] ?? null,
                    $klasifikasiScope === 'juri'
                );
            }

            // Load view
            $html = view('backend/Munaqosah/printInfoJuri', $data);

            // Setup Dompdf
            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('isRemoteEnabled', false);
            $options->set('defaultFont', 'Arial');
            $options->set('isFontSubsettingEnabled', true);
            $options->set('defaultMediaType', 'print');
            $options->set('isJavascriptEnabled', false);
            $options->set('isCssFloatEnabled', true);

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            // Output PDF
            $filename = 'info_login_juri_' . $juri['UsernameJuri'] . '_' . date('Y-m-d') . '.pdf';

            // Clear output buffer
            if (ob_get_level()) {
                ob_end_clean();
            }

            // Set headers
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            // Output PDF
            echo $dompdf->output();
            exit();
        } catch (\Exception $e) {
            log_message('error', 'Munaqosah: printInfoJuri - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF: ' . $e->getMessage());
        }
    }

    /**
     * Print informasi username, password, dan tata cara login untuk semua juri (filtered)
     */
    public function printAllInfoJuri()
    {
        try {
            $juriIdsJson = $this->request->getPost('juriIds');
            $includeKlasifikasi = $this->request->getPost('include_klasifikasi') === '1';
            $klasifikasiScope = $this->request->getPost('klasifikasi_scope') === 'all' ? 'all' : 'juri';

            if (empty($juriIdsJson)) {
                return redirect()->back()->with('error', 'Tidak ada juri yang dipilih');
            }

            // Decode JSON
            $juriIds = json_decode($juriIdsJson, true);

            if (!is_array($juriIds) || empty($juriIds)) {
                return redirect()->back()->with('error', 'Data juri tidak valid');
            }

            // Get all juri data with relations
            $builder = $this->db->table('tbl_munaqosah_juri j');
            $builder->select('j.*, t.NamaTpq, g.NamaMateriGrup, u.fullname as NamaJuri');
            $builder->join('tbl_tpq t', 't.IdTpq = j.IdTpq', 'left');
            $builder->join('tbl_munaqosah_grup_materi_uji g', 'g.IdGrupMateriUjian = j.IdGrupMateriUjian', 'left');
            $builder->join('users u', 'u.username = j.UsernameJuri', 'left');
            $builder->whereIn('j.id', $juriIds);
            $builder->orderBy('j.RoomId', 'ASC');
            $builder->orderBy('j.UsernameJuri', 'ASC');
            $juriList = $builder->get()->getResultArray();

            if (empty($juriList)) {
                return redirect()->back()->with('error', 'Data juri tidak ditemukan');
            }

            // Cache kategori kesalahan per grup agar tidak query berulang
            $kategoriCache = [];
            $allKategoriKesalahan = $includeKlasifikasi && $klasifikasiScope === 'all'
                ? $this->getKategoriKesalahanForGrup(null, false)
                : [];

            // Get user data to check passwords
            $userModel = new \App\Models\UserModel();
            $passwordLib = new \Myth\Auth\Password();

            $juriDataList = [];
            foreach ($juriList as $juri) {
                // Get user data
                $user = $userModel->where('username', $juri['UsernameJuri'])->first();

                if (!$user) {
                    continue; // Skip if user not found
                }

                // Check if password is default password
                $password = '********';
                $isDefaultPassword = false;

                if ($passwordLib->verify('JuriTpqSmart', $user['password_hash'])) {
                    $password = 'JuriTpqSmart';
                    $isDefaultPassword = true;
                }

                $kategoriJuri = [];
                if ($includeKlasifikasi) {
                    if ($klasifikasiScope === 'all') {
                        $kategoriJuri = $allKategoriKesalahan;
                    } else {
                        $grupKey = (string)($juri['IdGrupMateriUjian'] ?? '');
                        if (!isset($kategoriCache[$grupKey])) {
                            $kategoriCache[$grupKey] = $this->getKategoriKesalahanForGrup($grupKey, true);
                        }
                        $kategoriJuri = $kategoriCache[$grupKey];
                    }
                }

                $juriDataList[] = [
                    'juri' => $juri,
                    'username' => $juri['UsernameJuri'],
                    'password' => $password,
                    'isDefaultPassword' => $isDefaultPassword,
                    'kategoriKesalahan' => $kategoriJuri,
                ];
            }

            if (empty($juriDataList)) {
                return redirect()->back()->with('error', 'Tidak ada data juri yang valid untuk dicetak');
            }

            // Prepare data for view
            $firstJuri = $juriDataList[0]['juri'] ?? [];
            $ctx = $this->buildKlasifikasiContext(
                $firstJuri['TypeUjian'] ?? 'munaqosah',
                !empty($firstJuri['IdTpq']) ? (string)$firstJuri['IdTpq'] : '0'
            );
            $data = array_merge($ctx, [
                'juriList' => $juriDataList,
                'includeKlasifikasi' => $includeKlasifikasi,
                'klasifikasiScope' => $klasifikasiScope,
            ]);

            // Load view
            $html = view('backend/Munaqosah/printAllInfoJuri', $data);

            // Setup Dompdf
            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('isRemoteEnabled', false);
            $options->set('defaultFont', 'Arial');
            $options->set('isFontSubsettingEnabled', true);
            $options->set('defaultMediaType', 'print');
            $options->set('isJavascriptEnabled', false);
            $options->set('isCssFloatEnabled', true);

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            // Output PDF
            $filename = 'info_login_juri_all_' . date('Y-m-d_H-i-s') . '.pdf';

            // Clear output buffer
            if (ob_get_level()) {
                ob_end_clean();
            }

            // Set headers
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            // Output PDF
            echo $dompdf->output();
            exit();
        } catch (\Exception $e) {
            log_message('error', 'Munaqosah: printAllInfoJuri - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF: ' . $e->getMessage());
        }
    }

    // ==================== ADMINISTRASI PELAKSANAAN MUNAQOSAH ====================

    /**
     * Halaman Administrasi Pelaksanaan Munaqosah / Pra-Munaqosah
     */
    public function administrasiPelaksanaan()
    {
        $sessionTpq = session()->get('IdTpq');
        $isAdmin = in_groups('Admin') && (empty($sessionTpq) || $sessionTpq == 0);
        $isOperator = in_groups('Operator') || in_groups('User') || (!empty($sessionTpq) && $sessionTpq != 0);
        $activeRole = session()->get('activeRole') ?? ($isAdmin ? 'admin' : 'operator');
        if (!$isAdmin && (!empty($sessionTpq) || in_groups('Operator') || in_groups('User'))) {
            $activeRole = 'operator';
        }

        $tahunSaatIni = $this->helpFunction->getTahunAjaranSaatIni();
        $tahunSebelumnya = $this->helpFunction->getTahunAjaranSebelumnya();

        // Cari tahun ajaran terakhir yang terdata di tbl_munaqosah_peserta
        $latestPesertaTa = $this->db->table('tbl_munaqosah_peserta')->select('IdTahunAjaran')->orderBy('IdTahunAjaran', 'DESC')->limit(1)->get()->getRowArray();
        $fallbackTahun = !empty($latestPesertaTa['IdTahunAjaran']) ? $latestPesertaTa['IdTahunAjaran'] : (session()->get('IdTahunAjaran') ?: $tahunSaatIni);

        $idTahunAjaran = $this->request->getGet('tahun_ajaran') ?: $fallbackTahun;

        // Jika login operator lembaga, Agenda Pelaksanaan otomatis dikunci ke 'pra-munaqosah' dan TPQ ke TPQ miliknya
        if ($isOperator && !$isAdmin) {
            $typeUjian = 'pra-munaqosah';
            $idTpq = (string)$sessionTpq;
        } else {
            $typeUjian = $this->request->getGet('type') ?: 'munaqosah';
            $idTpq = $this->request->getGet('tpq') !== null ? trim((string)$this->request->getGet('tpq')) : '0';
        }

        // Daftar Tahun Ajaran
        $dbTahun = $this->db->table('tbl_munaqosah_peserta')
            ->select('IdTahunAjaran')
            ->distinct()
            ->orderBy('IdTahunAjaran', 'DESC')
            ->get()->getResultArray();

        $allTahun = [$tahunSaatIni, $tahunSebelumnya];
        foreach ($dbTahun as $dt) {
            if (!empty($dt['IdTahunAjaran']) && !in_array($dt['IdTahunAjaran'], $allTahun)) {
                $allTahun[] = $dt['IdTahunAjaran'];
            }
        }
        rsort($allTahun);

        $tahunAjaranList = [];
        foreach ($allTahun as $ta) {
            $tahunAjaranList[] = [
                'IdTahunAjaran' => $ta,
                'NamaTahunAjaran' => convertTahunAjaran($ta),
                'StatusAktif' => ($ta == $tahunSaatIni) ? '1' : '0'
            ];
        }

        // Daftar TPQ
        if ($isAdmin) {
            $tpqList = $this->db->table('tbl_tpq')->select('IdTpq, NamaTpq, Alamat')->orderBy('NamaTpq', 'ASC')->get()->getResultArray();
        } else {
            $tpqList = $this->db->table('tbl_tpq')->select('IdTpq, NamaTpq, Alamat')->where('IdTpq', $idTpq)->get()->getResultArray();
        }

        // Data Juri & Ruangan
        $juriBuilder = $this->db->table('tbl_munaqosah_juri j');
        $juriBuilder->select('j.*, COALESCE(t.NamaTpq, tg.NamaTpq, tgu.NamaTpq, "-") as NamaTpq, g.NamaMateriGrup, COALESCE(u.fullname, j.UsernameJuri) as NamaJuri');
        $juriBuilder->join('tbl_tpq t', 't.IdTpq = j.IdTpq', 'left');
        $juriBuilder->join('users u', 'u.username = j.UsernameJuri', 'left');
        $juriBuilder->join('tbl_guru gr', 'gr.IdGuru = u.nik', 'left');
        $juriBuilder->join('tbl_tpq tg', 'tg.IdTpq = gr.IdTpq', 'left');
        $juriBuilder->join('tbl_guru gru', 'gru.Nama = u.fullname', 'left');
        $juriBuilder->join('tbl_tpq tgu', 'tgu.IdTpq = gru.IdTpq', 'left');
        $juriBuilder->join('tbl_munaqosah_grup_materi_uji g', 'g.IdGrupMateriUjian = j.IdGrupMateriUjian', 'left');
        $juriBuilder->where('j.Status', 'Aktif');
        $juriBuilder->where('j.TypeUjian', $typeUjian);

        if ($typeUjian === 'pra-munaqosah' && !empty($idTpq) && $idTpq !== '0') {
            $juriBuilder->where('j.IdTpq', $idTpq);
        }

        $juriBuilder->where('j.RoomId IS NOT NULL');
        $juriBuilder->where('j.RoomId !=', '');
        $juriBuilder->orderBy('j.RoomId', 'ASC');
        $juriBuilder->orderBy('j.UsernameJuri', 'ASC');
        $juriRaw = $juriBuilder->get()->getResultArray();

        // Data semua juri aktif (termasuk yang belum memiliki RoomId) untuk cetak login & standarisasi
        $juriLoginBuilder = $this->db->table('tbl_munaqosah_juri j');
        $juriLoginBuilder->select('j.*, COALESCE(t.NamaTpq, tg.NamaTpq, tgu.NamaTpq, "-") as NamaTpq, g.NamaMateriGrup, COALESCE(u.fullname, j.UsernameJuri) as NamaJuri');
        $juriLoginBuilder->join('tbl_tpq t', 't.IdTpq = j.IdTpq', 'left');
        $juriLoginBuilder->join('users u', 'u.username = j.UsernameJuri', 'left');
        $juriLoginBuilder->join('tbl_guru gr', 'gr.IdGuru = u.nik', 'left');
        $juriLoginBuilder->join('tbl_tpq tg', 'tg.IdTpq = gr.IdTpq', 'left');
        $juriLoginBuilder->join('tbl_guru gru', 'gru.Nama = u.fullname', 'left');
        $juriLoginBuilder->join('tbl_tpq tgu', 'tgu.IdTpq = gru.IdTpq', 'left');
        $juriLoginBuilder->join('tbl_munaqosah_grup_materi_uji g', 'g.IdGrupMateriUjian = j.IdGrupMateriUjian', 'left');
        $juriLoginBuilder->where('j.Status', 'Aktif');
        $juriLoginBuilder->where('j.TypeUjian', $typeUjian);
        if ($typeUjian === 'pra-munaqosah' && !empty($idTpq) && $idTpq !== '0') {
            $juriLoginBuilder->where('j.IdTpq', $idTpq);
        }
        $juriLoginBuilder->orderBy('j.RoomId', 'ASC');
        $juriLoginBuilder->orderBy('j.UsernameJuri', 'ASC');
        $juriLoginList = $juriLoginBuilder->get()->getResultArray();

        $ruanganList = [];
        foreach ($juriRaw as $j) {
            $rNo = $j['RoomId'];
            if (!isset($ruanganList[$rNo])) {
                $ruanganList[$rNo] = [
                    'RoomNumber' => $rNo,
                    'NamaMateriGrup' => $j['NamaMateriGrup'] ?? 'Materi Ujian',
                    'JuriList' => []
                ];
            }
            $ruanganList[$rNo]['JuriList'][] = $j;
        }

        // Materi & Kategori Kesalahan
        $materiList = $this->db->table('tbl_munaqosah_materi mm')
            ->select('mm.id, mm.IdMateri, mm.Status, m.NamaMateri, g.NamaMateriGrup')
            ->join('tbl_materi_pelajaran m', 'm.IdMateri = mm.IdMateri', 'left')
            ->join('tbl_munaqosah_grup_materi_uji g', 'g.IdGrupMateriUjian = mm.IdGrupMateriUjian', 'left')
            ->where('mm.Status', 'Aktif')
            ->orderBy('m.NamaMateri', 'ASC')
            ->get()->getResultArray();

        $kategoriKesalahan = $this->db->table('tbl_munaqosah_kategori_kesalahan kk')
            ->select('kk.*, km.NamaKategoriMateri')
            ->join('tbl_kategori_materi km', 'km.IdKategoriMateri = kk.IdKategoriMateri', 'left')
            ->where('kk.Status', 'Aktif')
            ->orderBy("CASE 
                WHEN km.NamaKategoriMateri LIKE '%Qur%' OR km.NamaKategoriMateri LIKE '%Baca%' THEN 1
                WHEN km.NamaKategoriMateri LIKE '%Surat%' OR km.NamaKategoriMateri LIKE '%Juz%' OR km.NamaKategoriMateri LIKE '%Hafalan%' THEN 2
                WHEN km.NamaKategoriMateri LIKE '%Sholat%' OR km.NamaKategoriMateri LIKE '%Ibadah%' OR km.NamaKategoriMateri LIKE '%Wudhu%' THEN 3
                WHEN km.NamaKategoriMateri LIKE '%Doa%' OR km.NamaKategoriMateri LIKE '%Do\'a%' THEN 4
                WHEN km.NamaKategoriMateri LIKE '%Dinul%' OR km.NamaKategoriMateri LIKE '%Teori%' OR km.NamaKategoriMateri LIKE '%Tajwid%' THEN 5
                WHEN km.NamaKategoriMateri LIKE '%Imla%' OR km.NamaKategoriMateri LIKE '%Tulis%' THEN 6
                ELSE 7
            END", "ASC", false)
            ->orderBy('km.NamaKategoriMateri', 'ASC')
            ->orderBy('kk.NilaiMin', 'ASC')
            ->get()->getResultArray();

        // Grup Materi untuk Plang Antrian
        $grupMateriList = $this->db->table('tbl_munaqosah_grup_materi_uji')
            ->where('Status', 'Aktif')
            ->orderBy('IdGrupMateriUjian', 'ASC')
            ->get()->getResultArray();

        // Ringkasan Grup Jadwal Ujian untuk Card List Peserta, Serah Terima & Kartu Ujian
        $jadwalTpqEntries = $this->getJadwalTpqPesertaGrouped($idTahunAjaran, $typeUjian, $idTpq, 'all');
        $jadwalGroupSummary = [];
        foreach ($jadwalTpqEntries as $entry) {
            $gName = $entry['GroupPeserta'] ?? '-';
            if (!isset($jadwalGroupSummary[$gName])) {
                $jadwalGroupSummary[$gName] = [
                    'GroupPeserta' => $gName,
                    'Tanggal'      => $entry['Tanggal'] ?? '',
                    'Jam'          => $entry['Jam'] ?? '',
                    'jumlah_tpq'   => 0,
                    'total_peserta'=> 0,
                ];
            }
            $jadwalGroupSummary[$gName]['jumlah_tpq']++;
            $jadwalGroupSummary[$gName]['total_peserta'] += count($entry['peserta']);
        }

        $data = [
            'page_title' => 'Administrasi Pelaksanaan Ujian Munaqosah',
            'title' => 'Administrasi Pelaksanaan Ujian Munaqosah',
            'isAdmin' => $isAdmin,
            'isOperator' => ($isOperator && !$isAdmin),
            'activeRole' => $activeRole,
            'idTahunAjaran' => $idTahunAjaran,
            'tahunAjaranList' => $tahunAjaranList,
            'typeUjian' => $typeUjian,
            'idTpq' => $idTpq,
            'tpqList' => $tpqList,
            'ruanganList' => $ruanganList,
            'juriLoginList' => $juriLoginList,
            'materiList' => $materiList,
            'grupMateriList' => $grupMateriList,
            'kategoriKesalahan' => $kategoriKesalahan,
            'jadwalGroupSummary' => array_values($jadwalGroupSummary),
        ];

        return view('backend/Munaqosah/administrasiPelaksanaan', $data);
    }

    /**
     * Ambil data TPQ & peserta terdaftar berdasarkan jadwal ujian (urut Tanggal -> Jam -> Group -> NamaTpq -> NoPeserta)
     */
    private function getJadwalTpqPesertaGrouped(string $idTahunAjaran, string $typeUjian, $idTpq = 0, string $groupFilter = 'all'): array
    {
        $jadwalBuilder = $this->db->table('tbl_munaqosah_jadwal_ujian j')
            ->select('j.GroupPeserta, j.Tanggal, j.Jam, j.IdTpq, t.NamaTpq, t.KelurahanDesa')
            ->join('tbl_tpq t', 't.IdTpq = j.IdTpq', 'left')
            ->where('j.IdTahunAjaran', $idTahunAjaran)
            ->where('j.TypeUjian', $typeUjian)
            ->where('j.Status', 'aktif');

        if (!empty($idTpq) && $idTpq != 0) {
            $jadwalBuilder->where('j.IdTpq', $idTpq);
        }

        if ($groupFilter !== '' && $groupFilter !== 'all') {
            $jadwalBuilder->where('j.GroupPeserta', $groupFilter);
        }

        $jadwalRows = $jadwalBuilder
            ->orderBy('j.Tanggal', 'ASC')
            ->orderBy('j.Jam', 'ASC')
            ->orderBy('j.GroupPeserta', 'ASC')
            ->orderBy('t.NamaTpq', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($jadwalRows)) {
            return [];
        }

        // Ambil seluruh peserta terdaftar sekaligus agar tidak N+1 query
        $tpqIds = array_values(array_unique(array_column($jadwalRows, 'IdTpq')));
        $pesertaBuilder = $this->db->table('tbl_munaqosah_registrasi_uji mn');
        $select = 'mp.*, s.*, t.NamaTpq, t.KelurahanDesa, mn.NoPeserta, mn.TypeUjian, '
            . 'COALESCE('
            . '(SELECT k.NamaKelas FROM tbl_kelas_santri ks LEFT JOIN tbl_kelas k ON k.IdKelas = ks.IdKelas WHERE ks.IdSantri = mn.IdSantri ORDER BY (ks.IdTahunAjaran = mn.IdTahunAjaran AND ks.IdTpq = mn.IdTpq AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mn.IdTahunAjaran AND ks.Status = 1) DESC, (ks.IdTahunAjaran = mn.IdTahunAjaran) DESC, (ks.Status = 1) DESC, ks.Id DESC LIMIT 1), '
            . '(SELECT k2.NamaKelas FROM tbl_kelas k2 WHERE k2.IdKelas = s.IdKelas)'
            . ') AS NamaKelas';
        $pesertaBuilder->select($select, false)
            ->join('tbl_santri_baru s', 's.IdSantri = mn.IdSantri', 'left')
            ->join('tbl_munaqosah_peserta mp', 'mp.IdSantri = mn.IdSantri AND mp.IdTahunAjaran = mn.IdTahunAjaran', 'left')
            ->join('tbl_tpq t', 't.IdTpq = mn.IdTpq', 'left')
            ->where('mn.IdTahunAjaran', $idTahunAjaran)
            ->where('mn.TypeUjian', $typeUjian)
            ->whereIn('mn.IdTpq', $tpqIds)
            ->where('mn.NoPeserta IS NOT NULL')
            ->where('mn.NoPeserta !=', '')
            ->groupBy('mn.IdSantri')
            ->orderBy('mn.NoPeserta', 'ASC')
            ->orderBy('s.NamaSantri', 'ASC');

        $allPeserta = $pesertaBuilder->get()->getResultArray();
        $pesertaByTpq = [];
        foreach ($allPeserta as $p) {
            $pTpq = $p['IdTpq'] ?? '';
            if (!isset($pesertaByTpq[$pTpq])) {
                $pesertaByTpq[$pTpq] = [];
            }
            $pesertaByTpq[$pTpq][] = $p;
        }

        $entries = [];
        foreach ($jadwalRows as $jr) {
            $jr['peserta'] = $pesertaByTpq[$jr['IdTpq']] ?? [];
            $entries[] = $jr;
        }

        return $entries;
    }

    /**
     * Lampirkan GroupPeserta dari tbl_munaqosah_jadwal_ujian jika TPQ memiliki jadwal aktif
     */
    private function attachGroupPesertaToPeserta(array $pesertaData, string $tahunAjaran, string $typeUjian): array
    {
        if (empty($pesertaData)) {
            return [];
        }
        $tpqIds = array_values(array_unique(array_filter(array_column($pesertaData, 'IdTpq'))));
        if (empty($tpqIds)) {
            return $pesertaData;
        }

        $jadwalRows = $this->db->table('tbl_munaqosah_jadwal_ujian')
            ->select('IdTpq, GroupPeserta')
            ->where('IdTahunAjaran', $tahunAjaran)
            ->where('TypeUjian', $typeUjian)
            ->where('Status', 'aktif')
            ->whereIn('IdTpq', $tpqIds)
            ->get()
            ->getResultArray();

        $groupMap = [];
        foreach ($jadwalRows as $jr) {
            if (!empty($jr['IdTpq']) && !empty($jr['GroupPeserta'])) {
                $groupMap[$jr['IdTpq']] = $jr['GroupPeserta'];
            }
        }

        foreach ($pesertaData as &$p) {
            if (empty($p['GroupPeserta']) && !empty($p['IdTpq']) && isset($groupMap[$p['IdTpq']])) {
                $p['GroupPeserta'] = $groupMap[$p['IdTpq']];
            }
        }
        unset($p);

        return $pesertaData;
    }

    /**
     * Enrich peserta array with QR code & footer QR code (shared by printKartuUjian & printKartuUjianJadwal)
     */
    private function attachQrCodesToPeserta(array $pesertaData): array
    {
        if (empty($pesertaData)) {
            return [];
        }

        $hasKeyRows = $this->db->table('tbl_munaqosah_peserta')
            ->whereIn('IdSantri', array_column($pesertaData, 'IdSantri'))
            ->get()
            ->getResultArray();

        $hasKeyMap = [];
        foreach ($hasKeyRows as $hk) {
            $hasKeyMap[$hk['IdSantri']] = $hk['HasKey'];
        }

        $batchUpdateData = [];
        foreach ($pesertaData as &$peserta) {
            $peserta['HasKey'] = $peserta['HasKey'] ?? ($hasKeyMap[$peserta['IdSantri']] ?? null);
            $noPeserta = $peserta['NoPeserta'];

            $qrOptions = new QROptions([
                'outputType'   => \chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG,
                'eccLevel'     => \chillerlan\QRCode\Common\EccLevel::L,
                'scale'        => 2,
                'imageBase64'  => false,
                'addQuietzone' => true,
                'quietzoneSize'=> 1,
            ]);

            $qrCode = new QRCode($qrOptions);
            $svgContent = $qrCode->render((string)$noPeserta);
            $peserta['qrCode'] = '<img src="data:image/svg+xml;base64,' . base64_encode($svgContent) . '" style="width: 30px; height: 30px;" />';

            if (!empty($peserta['HasKey'])) {
                $hash = $peserta['HasKey'];
            } else {
                $hash = $this->generateUniqueHasKey();
                $batchUpdateData[] = [
                    'IdSantri' => $peserta['IdSantri'],
                    'HasKey'   => $hash,
                ];
            }

            $footerQrCode = new QRCode($qrOptions);
            $footerSvg = $footerQrCode->render('https://tpqsmart.simpedis.com/cek-status/' . $hash);
            $peserta['footerQrCode'] = '<img src="data:image/svg+xml;base64,' . base64_encode($footerSvg) . '" style="width: 50px; height: 50px;" />';
        }
        unset($peserta);

        if (!empty($batchUpdateData)) {
            $this->db->table('tbl_munaqosah_peserta')->updateBatch($batchUpdateData, 'IdSantri');
        }

        return $pesertaData;
    }

    private function resolveAdministrasiParams(): array
    {
        $sessionIdTpq = session()->get('IdTpq');
        $isAdmin      = in_groups('Admin') && (empty($sessionIdTpq) || $sessionIdTpq == 0);
        $isLembaga    = !$isAdmin && (!empty($sessionIdTpq) && $sessionIdTpq != 0 || in_groups('Operator') || in_groups('User'));

        $idTahunAjaran = $this->request->getVar('tahun_ajaran') ?: $this->helpFunction->getTahunAjaranSaatIni();
        $typeUjian     = $this->request->getVar('type') ?: ($isLembaga ? 'pra-munaqosah' : 'munaqosah');
        $idTpq         = $this->request->getVar('tpq') ?? ($isLembaga ? $sessionIdTpq : 0);
        $groupFilter   = trim((string)($this->request->getVar('group_peserta') ?? 'all'));

        if ($isLembaga) {
            $typeUjian = 'pra-munaqosah';
            $idTpq     = $sessionIdTpq;
        }

        return [
            'idTahunAjaran' => $idTahunAjaran,
            'typeUjian'     => $typeUjian,
            'idTpq'         => $idTpq,
            'groupFilter'   => $groupFilter ?: 'all',
        ];
    }

    /**
     * Susun ulang blok TPQ dengan Best-Fit Decreasing (bin packing) agar ruang kertas A4 terisi maksimal tanpa banyak ruang kosong
     */
    private function packTpqEntriesForPages(array $entries): array
    {
        if (count($entries) <= 1) {
            return $entries;
        }

        $estimateHeightMm = static function (array $entry): float {
            $rows = max(1, count($entry['peserta'] ?? []));
            // Overhead header TPQ + thead + border + cut-line (~28mm), tiap baris ~6.0mm
            return 28.0 + ($rows * 6.0);
        };

        $normalEntries = [];
        $oversizedEntries = [];
        foreach ($entries as $entry) {
            $h = $estimateHeightMm($entry);
            $entry['_estHeight'] = $h;
            if ($h > 250.0) {
                $oversizedEntries[] = $entry;
            } else {
                $normalEntries[] = $entry;
            }
        }

        // Urutkan dari yang terbesar agar Best-Fit Decreasing mengisi celah kertas sepadat mungkin
        usort($normalEntries, static function ($a, $b) {
            return $b['_estHeight'] <=> $a['_estHeight'];
        });

        $pages = [
            ['cap' => 252.0, 'used' => 0.0, 'items' => []],
        ];

        foreach ($normalEntries as $entry) {
            $h = $entry['_estHeight'];
            $bestPageIdx = -1;
            $minRemaining = PHP_FLOAT_MAX;

            foreach ($pages as $pIdx => $page) {
                $remaining = $page['cap'] - ($page['used'] + $h);
                if ($remaining >= 0 && $remaining < $minRemaining) {
                    $minRemaining = $remaining;
                    $bestPageIdx = $pIdx;
                }
            }

            if ($bestPageIdx === -1) {
                $pages[] = ['cap' => 268.0, 'used' => $h, 'items' => [$entry]];
            } else {
                $pages[$bestPageIdx]['used'] += $h;
                $pages[$bestPageIdx]['items'][] = $entry;
            }
        }

        $packed = [];
        foreach ($pages as $page) {
            foreach ($page['items'] as $item) {
                unset($item['_estHeight']);
                $packed[] = $item;
            }
        }
        foreach ($oversizedEntries as $item) {
            unset($item['_estHeight']);
            $packed[] = $item;
        }

        return $packed;
    }

    /**
     * PDF #1: List Peserta Per TPQ (Model 2, mengalir dengan garis potong & bin-packing hemat kertas)
     */
    public function printListPesertaJadwal()
    {
        $p = $this->resolveAdministrasiParams();
        $entries = $this->getJadwalTpqPesertaGrouped($p['idTahunAjaran'], $p['typeUjian'], $p['idTpq'], $p['groupFilter']);
        $entries = $this->packTpqEntriesForPages($entries);

        $html = view('backend/Munaqosah/printListPesertaJadwal', [
            'entries'       => $entries,
            'tahunAjaran'   => $p['idTahunAjaran'],
            'typeUjian'     => $p['typeUjian'],
            'groupFilter'   => $p['groupFilter'],
            'generated_at'  => date('d/m/Y H:i:s'),
        ]);

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Arial');
        $options->set('isFontSubsettingEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        if (ob_get_length()) {
            ob_end_clean();
        }
        $filename = 'List_Peserta_Per_TPQ_' . str_replace('/', '_', $p['idTahunAjaran']) . '_' . $p['typeUjian'] . '.pdf';
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($dompdf->output());
    }

    /**
     * PDF #2: Rekap Serah Terima Kartu Ujian (Catatan Panitia)
     */
    public function printRekapSerahTerimaKartu()
    {
        $p = $this->resolveAdministrasiParams();
        $entries = $this->getJadwalTpqPesertaGrouped($p['idTahunAjaran'], $p['typeUjian'], $p['idTpq'], $p['groupFilter']);
        $topikRaw = trim((string)($this->request->getVar('topik_rekap') ?? ''));
        $topikList = [];

        if ($topikRaw !== '') {
            $decoded = json_decode($topikRaw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $t) {
                    $clean = trim((string)$t);
                    if ($clean !== '') {
                        $topikList[] = $clean;
                    }
                }
            } else {
                $topikList[] = $topikRaw;
            }
        }
        if (empty($topikList)) {
            $topikList = ['Serah Terima Kartu Peserta'];
        }

        $html = view('backend/Munaqosah/printRekapSerahTerimaKartu', [
            'entries'       => $entries,
            'tahunAjaran'   => $p['idTahunAjaran'],
            'typeUjian'     => $p['typeUjian'],
            'groupFilter'   => $p['groupFilter'],
            'topikList'     => $topikList,
            'generated_at'  => date('d/m/Y H:i:s'),
        ]);

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Arial');
        $options->set('isFontSubsettingEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        if (ob_get_length()) {
            ob_end_clean();
        }
        $filename = 'Rekap_Serah_Terima_Kartu_' . str_replace('/', '_', $p['idTahunAjaran']) . '_' . $p['typeUjian'] . '.pdf';
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($dompdf->output());
    }

    /**
     * PDF #3: Kartu Ujian Terurut Sesuai Jadwal & List TPQ
     */
    public function printKartuUjianJadwal()
    {
        try {
            ini_set('memory_limit', '256M');
            set_time_limit(300);
            mb_internal_encoding('UTF-8');

            $p = $this->resolveAdministrasiParams();
            $entries = $this->getJadwalTpqPesertaGrouped($p['idTahunAjaran'], $p['typeUjian'], $p['idTpq'], $p['groupFilter']);

            $pesertaData = [];
            foreach ($entries as $entry) {
                foreach ($entry['peserta'] as $row) {
                    $row['GroupPeserta'] = $entry['GroupPeserta'] ?? null;
                    $pesertaData[] = $row;
                }
            }

            if (empty($pesertaData)) {
                return redirect()->back()->with('error', 'Belum ada peserta terdaftar (memiliki No. Kartu) untuk filter jadwal yang dipilih.');
            }

            $pesertaData = $this->attachQrCodesToPeserta($pesertaData);

            $html = view('backend/Munaqosah/printKartuUjian', [
                'peserta'     => $pesertaData,
                'typeUjian'   => $p['typeUjian'],
                'tahunAjaran' => $p['idTahunAjaran'],
            ]);

            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('isRemoteEnabled', false);
            $options->set('defaultFont', 'Arial');
            $options->set('isFontSubsettingEnabled', true);
            $options->set('defaultMediaType', 'print');
            $options->set('isJavascriptEnabled', false);
            $options->set('isCssFloatEnabled', true);

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('F4', 'portrait');
            $dompdf->render();

            if (ob_get_length()) {
                ob_end_clean();
            }
            $filename = 'Kartu_Ujian_Sesuai_Jadwal_' . $p['typeUjian'] . '_' . date('Y-m-d_H-i-s') . '.pdf';
            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
                ->setBody($dompdf->output());
        } catch (\Throwable $e) {
            log_message('error', 'Error in printKartuUjianJadwal: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal mencetak kartu ujian: ' . $e->getMessage());
        }
    }

    /**
     * Cetak Label / Plang Pintu Ruangan Juri
     */
    public function printLabelRuangan()
    {
        try {
            helper('nilai');
            $typeUjian = $this->request->getVar('type') ?? 'munaqosah';
            $idTpqRaw = $this->request->getVar('tpq');
            $idTpq = ($idTpqRaw !== null && $idTpqRaw !== '') ? trim((string)$idTpqRaw) : '0';
            $roomNumber = $this->request->getVar('room_number') ?? 'all';
            $showUsername = $this->request->getVar('show_username') === '1' || $this->request->getVar('show_username') === 'true';
            $tahunAjaran = $this->request->getVar('tahun_ajaran') ?: $this->helpFunction->getTahunAjaranSaatIni();

            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = in_groups('Admin') || (empty($sessionIdTpq) || $sessionIdTpq == 0);
            if (!$isAdmin && !empty($sessionIdTpq)) {
                $idTpq = (string)$sessionIdTpq;
                $typeUjian = 'pra-munaqosah';
            }

            // Info TPQ jika ada
            $tpqInfo = null;
            if (!empty($idTpq) && $idTpq !== '0') {
                $tpqInfo = $this->db->table('tbl_tpq')->where('IdTpq', $idTpq)->get()->getRowArray();
            }

            // Query Juri
            $juriBuilder = $this->db->table('tbl_munaqosah_juri j');
            $juriBuilder->select('j.*, COALESCE(t.NamaTpq, tg.NamaTpq, tgu.NamaTpq, "-") as NamaTpq, g.NamaMateriGrup, COALESCE(u.fullname, j.UsernameJuri) as NamaJuri');
            $juriBuilder->join('tbl_tpq t', 't.IdTpq = j.IdTpq', 'left');
            $juriBuilder->join('users u', 'u.username = j.UsernameJuri', 'left');
            $juriBuilder->join('tbl_guru gr', 'gr.IdGuru = u.nik', 'left');
            $juriBuilder->join('tbl_tpq tg', 'tg.IdTpq = gr.IdTpq', 'left');
            $juriBuilder->join('tbl_guru gru', 'gru.Nama = u.fullname', 'left');
            $juriBuilder->join('tbl_tpq tgu', 'tgu.IdTpq = gru.IdTpq', 'left');
            $juriBuilder->join('tbl_munaqosah_grup_materi_uji g', 'g.IdGrupMateriUjian = j.IdGrupMateriUjian', 'left');
            $juriBuilder->where('j.Status', 'Aktif');
            $juriBuilder->where('j.TypeUjian', $typeUjian);

            if ($typeUjian === 'pra-munaqosah' && !empty($idTpq) && $idTpq !== '0') {
                $juriBuilder->where('j.IdTpq', $idTpq);
            }

            if (!empty($roomNumber) && $roomNumber !== 'all') {
                $juriBuilder->where('j.RoomId', $roomNumber);
            }

            $juriBuilder->where('j.RoomId IS NOT NULL');
            $juriBuilder->where('j.RoomId !=', '');
            $juriBuilder->orderBy('j.RoomId', 'ASC');
            $juriBuilder->orderBy('j.UsernameJuri', 'ASC');
            $juriRaw = $juriBuilder->get()->getResultArray();

            $ruanganList = [];
            foreach ($juriRaw as $j) {
                $rNo = $j['RoomId'];
                if (!isset($ruanganList[$rNo])) {
                    $ruanganList[$rNo] = [
                        'RoomNumber' => $rNo,
                        'NamaMateriGrup' => $j['NamaMateriGrup'] ?? 'Materi Ujian',
                        'JuriList' => []
                    ];
                }
                $ruanganList[$rNo]['JuriList'][] = $j;
            }

            // Jika ruangan dipilih spesifik tapi belum ada juri di ruangan tsb
            if (!empty($roomNumber) && $roomNumber !== 'all' && empty($ruanganList)) {
                $ruanganList[$roomNumber] = [
                    'RoomNumber' => $roomNumber,
                    'NamaMateriGrup' => 'Ujian Munaqosah',
                    'JuriList' => []
                ];
            }

            if (empty($ruanganList)) {
                return redirect()->back()->with('error', 'Tidak ada data ruangan untuk dicetak.');
            }

            $data = [
                'title' => 'Label Ruangan ' . ($roomNumber !== 'all' ? $roomNumber : 'Semua Ruangan'),
                'idTahunAjaran' => $tahunAjaran,
                'typeUjian' => $typeUjian,
                'idTpq' => $idTpq,
                'tpqInfo' => $tpqInfo,
                'logoBase64' => $this->getLogoBase64($tpqInfo),
                'ruanganList' => $ruanganList,
                'showUsername' => $showUsername,
            ];

            $html = view('backend/Munaqosah/printLabelRuangan', $data);

            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('defaultFont', 'Helvetica');
            $options->set('defaultMediaType', 'print');

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();

            $filename = 'label_ruangan_' . $typeUjian . '_' . ($roomNumber !== 'all' ? $roomNumber : 'all') . '_' . date('Ymd') . '.pdf';

            if (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            echo $dompdf->output();
            exit();
        } catch (\Exception $e) {
            log_message('error', 'Munaqosah: printLabelRuangan - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF Label Ruangan: ' . $e->getMessage());
        }
    }

    /**
     * Cetak Form Lembaran Imla / Tulis Al-Qur'an (Master 1 Lembar)
     */
    public function printLembarImla()
    {
        try {
            helper('nilai');
            $typeUjian = $this->request->getVar('type') ?? 'munaqosah';
            $idTpqRaw = $this->request->getVar('tpq');
            $idTpq = ($idTpqRaw !== null && $idTpqRaw !== '') ? trim((string)$idTpqRaw) : '0';
            $tahunAjaran = $this->request->getVar('tahun_ajaran') ?: $this->helpFunction->getTahunAjaranSaatIni();

            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = in_groups('Admin') || (empty($sessionIdTpq) || $sessionIdTpq == 0);
            if (!$isAdmin && !empty($sessionIdTpq)) {
                $idTpq = (string)$sessionIdTpq;
                $typeUjian = 'pra-munaqosah';
            }

            $tpqInfo = null;
            if (!empty($idTpq) && $idTpq !== '0') {
                $tpqInfo = $this->db->table('tbl_tpq')->where('IdTpq', $idTpq)->get()->getRowArray();
            }

            // Cari logo jika ada
            $logoBase64 = '';
            if (!empty($tpqInfo['LogoLembaga'])) {
                $logoPath = FCPATH . 'uploads/logo/' . $tpqInfo['LogoLembaga'];
                if (file_exists($logoPath)) {
                    $type = pathinfo($logoPath, PATHINFO_EXTENSION);
                    $dataImg = file_get_contents($logoPath);
                    $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($dataImg);
                }
            }

            // Cari data juri untuk materi Imla / Tulis Al-Qur'an
            $juriImlaBuilder = $this->db->table('tbl_munaqosah_juri j')
                ->select('j.*, g.NamaMateriGrup, COALESCE(u.fullname, j.UsernameJuri) as NamaJuri')
                ->join('tbl_munaqosah_grup_materi_uji g', 'g.IdGrupMateriUjian = j.IdGrupMateriUjian', 'left')
                ->join('users u', 'u.username = j.UsernameJuri', 'left')
                ->where('j.Status', 'Aktif')
                ->where('j.TypeUjian', $typeUjian);

            if ($typeUjian === 'pra-munaqosah' && !empty($idTpq) && $idTpq !== '0') {
                $juriImlaBuilder->where('j.IdTpq', $idTpq);
            }

            $juriImlaBuilder->groupStart()
                ->like('g.NamaMateriGrup', 'Imla')
                ->orLike('g.NamaMateriGrup', 'Tulis')
                ->orLike('g.NamaMateriGrup', 'Khat')
                ->orLike('g.NamaMateriGrup', 'Ayat')
            ->groupEnd();

            $juriList = $juriImlaBuilder->orderBy('j.IdJuri', 'ASC')->get()->getResultArray();

            // Jika belum ada juri terdaftar khusus imla, default 2 juri
            if (empty($juriList)) {
                $juriList = [
                    ['NamaJuri' => ''],
                    ['NamaJuri' => '']
                ];
            }

            $data = [
                'title' => 'Formulir Penilaian Praktek Tulis Ayat Al-Quran',
                'idTahunAjaran' => $tahunAjaran,
                'typeUjian' => $typeUjian,
                'idTpq' => $idTpq,
                'tpqInfo' => $tpqInfo,
                'logoBase64' => $logoBase64,
                'juriList' => $juriList,
            ];

            $html = view('backend/Munaqosah/printLembarImla', $data);

            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('defaultFont', 'Helvetica');
            $options->set('defaultMediaType', 'print');

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $filename = 'formulir_penilaian_imla_' . $typeUjian . '_' . date('Ymd') . '.pdf';

            if (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            echo $dompdf->output();
            exit();
        } catch (\Exception $e) {
            log_message('error', 'Munaqosah: printLembarImla - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF Lembar Imla: ' . $e->getMessage());
        }
    }

    /**
     * Cetak Lembaran Klasifikasi & Range Nilai (Pedoman Kategori Kesalahan Juri)
     */
    public function printKlasifikasiNilai()
    {
        try {
            helper('nilai');
            $ctx = $this->buildKlasifikasiContext();
            $kategoriKesalahan = $this->getKategoriKesalahanForGrup(null, false);

            $data = array_merge($ctx, [
                'title' => 'Pedoman Standar Range Nilai Kesalahan Munaqosah',
                'kategoriKesalahan' => $kategoriKesalahan,
            ]);

            $html = view('backend/Munaqosah/printKlasifikasiNilai', $data);

            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('defaultFont', 'Helvetica');
            $options->set('defaultMediaType', 'print');

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $filename = 'pedoman_range_nilai_' . date('Ymd') . '.pdf';

            if (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            echo $dompdf->output();
            exit();
        } catch (\Exception $e) {
            log_message('error', 'Munaqosah: printKlasifikasiNilai - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF Klasifikasi Nilai: ' . $e->getMessage());
        }
    }

    /**
     * Cetak Rekapitulasi Penempatan Ruangan Juri
     */
    public function printRekapRuanganJuri()
    {
        try {
            helper('nilai');
            $typeUjian = $this->request->getVar('type') ?? 'munaqosah';
            $idTpqRaw = $this->request->getVar('tpq');
            $idTpq = ($idTpqRaw !== null && $idTpqRaw !== '') ? trim((string)$idTpqRaw) : '0';
            $tahunAjaran = $this->request->getVar('tahun_ajaran') ?: $this->helpFunction->getTahunAjaranSaatIni();

            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = in_groups('Admin') || (empty($sessionIdTpq) || $sessionIdTpq == 0);
            if (!$isAdmin && !empty($sessionIdTpq)) {
                $idTpq = (string)$sessionIdTpq;
                $typeUjian = 'pra-munaqosah';
            }

            $tpqInfo = null;
            if (!empty($idTpq) && $idTpq !== '0') {
                $tpqInfo = $this->db->table('tbl_tpq')->where('IdTpq', $idTpq)->get()->getRowArray();
            }

            // Query Juri
            $juriBuilder = $this->db->table('tbl_munaqosah_juri j');
            $juriBuilder->select('j.*, COALESCE(t.NamaTpq, tg.NamaTpq, tgu.NamaTpq, "-") as NamaTpq, g.NamaMateriGrup, COALESCE(u.fullname, j.UsernameJuri) as NamaJuri');
            $juriBuilder->join('tbl_tpq t', 't.IdTpq = j.IdTpq', 'left');
            $juriBuilder->join('users u', 'u.username = j.UsernameJuri', 'left');
            $juriBuilder->join('tbl_guru gr', 'gr.IdGuru = u.nik', 'left');
            $juriBuilder->join('tbl_tpq tg', 'tg.IdTpq = gr.IdTpq', 'left');
            $juriBuilder->join('tbl_guru gru', 'gru.Nama = u.fullname', 'left');
            $juriBuilder->join('tbl_tpq tgu', 'tgu.IdTpq = gru.IdTpq', 'left');
            $juriBuilder->join('tbl_munaqosah_grup_materi_uji g', 'g.IdGrupMateriUjian = j.IdGrupMateriUjian', 'left');
            $juriBuilder->where('j.Status', 'Aktif');
            $juriBuilder->where('j.TypeUjian', $typeUjian);

            if ($typeUjian === 'pra-munaqosah' && !empty($idTpq) && $idTpq !== '0') {
                $juriBuilder->where('j.IdTpq', $idTpq);
            }

            $juriBuilder->where('j.RoomId IS NOT NULL');
            $juriBuilder->where('j.RoomId !=', '');
            $juriBuilder->orderBy('j.RoomId', 'ASC');
            $juriBuilder->orderBy('j.UsernameJuri', 'ASC');
            $juriRaw = $juriBuilder->get()->getResultArray();

            $ruanganList = [];
            foreach ($juriRaw as $j) {
                $rNo = $j['RoomId'];
                if (!isset($ruanganList[$rNo])) {
                    $ruanganList[$rNo] = [
                        'RoomNumber' => $rNo,
                        'NamaMateriGrup' => $j['NamaMateriGrup'] ?? 'Materi Ujian',
                        'JuriList' => []
                    ];
                }
                $ruanganList[$rNo]['JuriList'][] = $j;
            }

            $materiList = $this->db->table('tbl_munaqosah_materi mm')
                ->select('mm.id, mm.IdMateri, mm.Status, m.NamaMateri, g.NamaMateriGrup')
                ->join('tbl_materi_pelajaran m', 'm.IdMateri = mm.IdMateri', 'left')
                ->join('tbl_munaqosah_grup_materi_uji g', 'g.IdGrupMateriUjian = mm.IdGrupMateriUjian', 'left')
                ->where('mm.Status', 'Aktif')
                ->orderBy('m.NamaMateri', 'ASC')
                ->get()->getResultArray();

            $data = [
                'title' => 'Rekapitulasi Penempatan Juri dan Ruangan',
                'idTahunAjaran' => $tahunAjaran,
                'typeUjian' => $typeUjian,
                'idTpq' => $idTpq,
                'tpqInfo' => $tpqInfo,
                'logoBase64' => $this->getLogoBase64($tpqInfo),
                'ruanganList' => $ruanganList,
                'materiList' => $materiList,
            ];

            $html = view('backend/Munaqosah/printRekapRuanganJuri', $data);

            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('defaultFont', 'Helvetica');
            $options->set('defaultMediaType', 'print');

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $filename = 'rekap_penempatan_juri_' . $typeUjian . '_' . date('Ymd') . '.pdf';

            if (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            echo $dompdf->output();
            exit();
        } catch (\Exception $e) {
            log_message('error', 'Munaqosah: printRekapRuanganJuri - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF Rekap Ruangan: ' . $e->getMessage());
        }
    }

    /**
     * Cetak Formulir / Daftar Hadir Absensi Santri dan Orang Tua/Wali
     */
    public function printAbsensiPeserta()
    {
        try {
            helper('nilai');
            $typeUjian = $this->request->getVar('type') ?? 'munaqosah';
            $idTpqRaw = $this->request->getVar('tpq');
            $idTpq = ($idTpqRaw !== null && $idTpqRaw !== '') ? trim((string)$idTpqRaw) : '0';
            $tahunAjaran = $this->request->getVar('tahun_ajaran') ?: $this->helpFunction->getTahunAjaranSaatIni();
            $mode = $this->request->getVar('mode') ?? 'data';

            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = in_groups('Admin') || (empty($sessionIdTpq) || $sessionIdTpq == 0);
            if (!$isAdmin && !empty($sessionIdTpq)) {
                $idTpq = (string)$sessionIdTpq;
                $typeUjian = 'pra-munaqosah';
            }

            $tpqInfo = null;
            if (!empty($idTpq) && $idTpq !== '0') {
                $tpqInfo = $this->db->table('tbl_tpq')->where('IdTpq', $idTpq)->get()->getRowArray();
            }

            // Cari logo jika ada
            $logoBase64 = '';
            if (!empty($tpqInfo['LogoLembaga'])) {
                $logoPath = FCPATH . 'uploads/logo/' . $tpqInfo['LogoLembaga'];
                if (file_exists($logoPath)) {
                    $type = pathinfo($logoPath, PATHINFO_EXTENSION);
                    $dataImg = file_get_contents($logoPath);
                    $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($dataImg);
                }
            }

            $pesertaList = [];
            if ($mode !== 'blank') {
                $cleanTa = preg_replace('/[^0-9]/', '', (string)$tahunAjaran);
                $formattedTa = convertTahunAjaran($tahunAjaran);
                $taVariants = array_values(array_unique(array_filter([(string)$tahunAjaran, $cleanTa, $formattedTa])));

                // 1. Coba dari tbl_munaqosah_peserta
                $pBuilder = $this->db->table('tbl_munaqosah_peserta mp')
                    ->select('mp.IdSantri, s.NamaSantri, s.NamaAyah, s.NamaIbu, s.NamaWali, s.NamaKepalaKeluarga, COALESCE(NULLIF(s.NamaAyah, ""), NULLIF(s.NamaIbu, ""), NULLIF(s.NamaKepalaKeluarga, ""), NULLIF(s.NamaWali, ""), "-") as NamaOrtuWali, COALESCE(t.NamaTpq, "") as NamaTpq, mp.IdTahunAjaran')
                    ->join('tbl_santri_baru s', 's.IdSantri = mp.IdSantri OR s.id = mp.IdSantri', 'left')
                    ->join('tbl_tpq t', 't.IdTpq = mp.IdTpq OR t.IdTpq = s.IdTpq', 'left');

                if (!empty($taVariants)) {
                    $pBuilder->groupStart();
                    foreach ($taVariants as $idx => $tv) {
                        if ($idx === 0) {
                            $pBuilder->where('mp.IdTahunAjaran', $tv);
                            $pBuilder->orLike('mp.IdTahunAjaran', $tv);
                        } else {
                            $pBuilder->orWhere('mp.IdTahunAjaran', $tv);
                            $pBuilder->orLike('mp.IdTahunAjaran', $tv);
                        }
                    }
                    $pBuilder->groupEnd();
                }

                if (!empty($idTpq) && $idTpq !== '0') {
                    $pBuilder->groupStart()
                        ->where('mp.IdTpq', $idTpq)
                        ->orWhere('s.IdTpq', $idTpq)
                    ->groupEnd();
                }

                $pesertaList = $pBuilder->groupBy('mp.IdSantri')
                    ->orderBy('t.NamaTpq', 'ASC')
                    ->orderBy('s.NamaSantri', 'ASC')
                    ->get()->getResultArray();

                // 2. Jika masih kosong, coba dari tbl_munaqosah_registrasi_uji
                if (empty($pesertaList)) {
                    $rBuilder = $this->db->table('tbl_munaqosah_registrasi_uji mr')
                        ->select('mr.IdSantri, s.NamaSantri, s.NamaAyah, s.NamaIbu, s.NamaWali, s.NamaKepalaKeluarga, COALESCE(NULLIF(s.NamaAyah, ""), NULLIF(s.NamaIbu, ""), NULLIF(s.NamaKepalaKeluarga, ""), NULLIF(s.NamaWali, ""), "-") as NamaOrtuWali, COALESCE(t.NamaTpq, "") as NamaTpq, mr.IdTahunAjaran')
                        ->join('tbl_santri_baru s', 's.IdSantri = mr.IdSantri OR s.id = mr.IdSantri', 'left')
                        ->join('tbl_tpq t', 't.IdTpq = mr.IdTpq OR t.IdTpq = s.IdTpq', 'left');

                    if (!empty($taVariants)) {
                        $rBuilder->groupStart();
                        foreach ($taVariants as $idx => $tv) {
                            if ($idx === 0) {
                                $rBuilder->where('mr.IdTahunAjaran', $tv);
                                $rBuilder->orLike('mr.IdTahunAjaran', $tv);
                            } else {
                                $rBuilder->orWhere('mr.IdTahunAjaran', $tv);
                                $rBuilder->orLike('mr.IdTahunAjaran', $tv);
                            }
                        }
                        $rBuilder->groupEnd();
                    }

                    if (!empty($idTpq) && $idTpq !== '0') {
                        $rBuilder->groupStart()
                            ->where('mr.IdTpq', $idTpq)
                            ->orWhere('s.IdTpq', $idTpq)
                        ->groupEnd();
                    }

                    $pesertaList = $rBuilder->groupBy('mr.IdSantri')
                        ->orderBy('t.NamaTpq', 'ASC')
                        ->orderBy('s.NamaSantri', 'ASC')
                        ->get()->getResultArray();
                }

                // 3. Jika masih kosong untuk tahun ajaran tertentu, ambil dari data peserta munaqosah manapun yang ada di TPQ tersebut
                if (empty($pesertaList) && !empty($idTpq) && $idTpq !== '0') {
                    $pBuilderAll = $this->db->table('tbl_munaqosah_peserta mp')
                        ->select('mp.IdSantri, s.NamaSantri, s.NamaAyah, s.NamaIbu, s.NamaWali, s.NamaKepalaKeluarga, COALESCE(NULLIF(s.NamaAyah, ""), NULLIF(s.NamaIbu, ""), NULLIF(s.NamaKepalaKeluarga, ""), NULLIF(s.NamaWali, ""), "-") as NamaOrtuWali, COALESCE(t.NamaTpq, "") as NamaTpq, mp.IdTahunAjaran')
                        ->join('tbl_santri_baru s', 's.IdSantri = mp.IdSantri OR s.id = mp.IdSantri', 'left')
                        ->join('tbl_tpq t', 't.IdTpq = mp.IdTpq OR t.IdTpq = s.IdTpq', 'left')
                        ->where('mp.IdTpq', $idTpq)
                        ->groupBy('mp.IdSantri')
                        ->orderBy('s.NamaSantri', 'ASC')
                        ->get()->getResultArray();

                    if (!empty($pBuilderAll)) {
                        $pesertaList = $pBuilderAll;
                    }
                }

                // 4. Jika masih kosong, coba santri aktif di TPQ tersebut
                if (empty($pesertaList) && !empty($idTpq) && $idTpq !== '0') {
                    $santriTpq = $this->db->table('tbl_santri_baru s')
                        ->select('s.IdSantri, s.NamaSantri, s.NamaAyah, s.NamaIbu, s.NamaWali, s.NamaKepalaKeluarga, COALESCE(NULLIF(s.NamaAyah, ""), NULLIF(s.NamaIbu, ""), NULLIF(s.NamaKepalaKeluarga, ""), NULLIF(s.NamaWali, ""), "-") as NamaOrtuWali, COALESCE(t.NamaTpq, "") as NamaTpq')
                        ->join('tbl_tpq t', 't.IdTpq = s.IdTpq', 'left')
                        ->where('s.IdTpq', $idTpq)
                        ->where('s.Active', 1)
                        ->orderBy('s.NamaSantri', 'ASC')
                        ->limit(40)
                        ->get()->getResultArray();

                    if (!empty($santriTpq)) {
                        $pesertaList = $santriTpq;
                    }
                }
            }

            // Jika tetap kosong atau mode blank, siapkan 15 baris kosong
            if (empty($pesertaList)) {
                for ($i = 1; $i <= 15; $i++) {
                    $pesertaList[] = [
                        'NamaSantri' => '',
                        'NamaOrtuWali' => '',
                        'NamaTpq' => !empty($tpqInfo['NamaTpq']) ? $tpqInfo['NamaTpq'] : ''
                    ];
                }
            }

            $data = [
                'title' => 'Absensi Santri dan Orang Tua/Wali',
                'idTahunAjaran' => $tahunAjaran,
                'typeUjian' => $typeUjian,
                'idTpq' => $idTpq,
                'tpqInfo' => $tpqInfo,
                'logoBase64' => $logoBase64,
                'pesertaList' => $pesertaList,
                'mode' => $mode
            ];

            $html = view('backend/Munaqosah/printAbsensiPeserta', $data);

            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('defaultFont', 'Helvetica');
            $options->set('defaultMediaType', 'print');

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $filename = 'absensi_santri_ortu_' . $typeUjian . '_' . date('Ymd') . '.pdf';

            if (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            echo $dompdf->output();
            exit();
        } catch (\Exception $e) {
            log_message('error', 'Munaqosah: printAbsensiPeserta - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF Absensi: ' . $e->getMessage());
        }
    }

    /**
     * Cetak Plang / Label Meja Registrasi & Antrian Peserta Berdasarkan Grup Materi
     */
    public function printLabelAntrian()
    {
        try {
            helper('nilai');
            $typeUjian = $this->request->getVar('type') ?? 'munaqosah';
            $idTpqRaw = $this->request->getVar('tpq');
            $idTpq = ($idTpqRaw !== null && $idTpqRaw !== '') ? trim((string)$idTpqRaw) : '0';
            $grupTarget = $this->request->getVar('grup_materi') ?? 'all';
            $labelMeja = $this->request->getVar('label_meja') ?: 'MEJA PENDAFTARAN & ANTRIAN PESERTA';
            $tahunAjaran = $this->request->getVar('tahun_ajaran') ?: $this->helpFunction->getTahunAjaranSaatIni();

            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = in_groups('Admin') || (empty($sessionIdTpq) || $sessionIdTpq == 0);
            if (!$isAdmin && !empty($sessionIdTpq)) {
                $idTpq = (string)$sessionIdTpq;
                $typeUjian = 'pra-munaqosah';
            }

            $tpqInfo = null;
            if (!empty($idTpq) && $idTpq !== '0') {
                $tpqInfo = $this->db->table('tbl_tpq')->where('IdTpq', $idTpq)->get()->getRowArray();
            }

            // Cari logo jika ada
            $logoBase64 = '';
            if (!empty($tpqInfo['LogoLembaga'])) {
                $logoPath = FCPATH . 'uploads/logo/' . $tpqInfo['LogoLembaga'];
                if (file_exists($logoPath)) {
                    $type = pathinfo($logoPath, PATHINFO_EXTENSION);
                    $dataImg = file_get_contents($logoPath);
                    $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($dataImg);
                }
            }

            // Query grup materi
            $grupBuilder = $this->db->table('tbl_munaqosah_grup_materi_uji')
                ->where('Status', 'Aktif');

            if (!empty($grupTarget) && $grupTarget !== 'all') {
                $grupBuilder->where('IdGrupMateriUjian', $grupTarget);
            }

            $grupRaw = $grupBuilder->orderBy('IdGrupMateriUjian', 'ASC')->get()->getResultArray();

            if (empty($grupRaw)) {
                // Fallback default grup jika tabel kosong
                $grupRaw = [
                    ['IdGrupMateriUjian' => 'QURAN', 'NamaMateriGrup' => 'BACA AL-QUR\'AN'],
                    ['IdGrupMateriUjian' => 'IMLA', 'NamaMateriGrup' => 'TULIS AL-QUR\'AN / IMLA'],
                    ['IdGrupMateriUjian' => 'SHOLAT', 'NamaMateriGrup' => 'PRAKTEK SHOLAT & IBADAH'],
                    ['IdGrupMateriUjian' => 'HAFALAN', 'NamaMateriGrup' => 'HAFALAN SURAT & DOA'],
                    ['IdGrupMateriUjian' => 'TEORI', 'NamaMateriGrup' => 'DINUL ISLAM & TAJWID'],
                ];
            }

            $grupList = $grupRaw;

            $data = [
                'title' => 'Plang Meja Antrian ' . ($grupTarget !== 'all' ? $grupTarget : 'Semua Grup Materi'),
                'idTahunAjaran' => $tahunAjaran,
                'typeUjian' => $typeUjian,
                'idTpq' => $idTpq,
                'tpqInfo' => $tpqInfo,
                'logoBase64' => $logoBase64,
                'labelMeja' => $labelMeja,
                'grupList' => $grupList,
            ];

            $html = view('backend/Munaqosah/printLabelAntrian', $data);

            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('defaultFont', 'Helvetica');
            $options->set('defaultMediaType', 'print');

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();

            $filename = 'plang_antrian_' . $typeUjian . '_' . date('Ymd') . '.pdf';

            if (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            echo $dompdf->output();
            exit();
        } catch (\Exception $e) {
            log_message('error', 'Munaqosah: printLabelAntrian - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF Plang Antrian: ' . $e->getMessage());
        }
    }

    // ==================== PANITIA MUNAQOSAH ====================

    /**
     * Get IdTpq from panitia username
     * Format: panitia.munaqosah = 0 (Munaqosah Pusat)
     * Jika di akhir ada 3 digit (misal: panitia.munaqosah.215, panitia.munaqosah.215.1, panitia.munaqosah215):
     * itu untuk TPQ sendiri (cari TPQ yang 3 digit terakhir sama)
     */
    private function getIdTpqFromPanitiaUsername($username)
    {
        // Extract IdTpq dari username jika memiliki 3 digit kode TPQ
        if (preg_match('/panitia\.munaqosah[\._-]?(\d{3})(?:\D|$)/', $username, $matches)) {
            $idTpqTrim = $matches[1];
            // Cari TPQ yang memiliki 3 digit terakhir sama
            $tpqData = $this->db->table('tbl_tpq')
                ->select('IdTpq')
                ->where("SUBSTRING(CAST(IdTpq AS CHAR), -3) =", $idTpqTrim)
                ->get()
                ->getRowArray();
            if (!$tpqData) {
                // Jika tidak ditemukan dengan SUBSTRING, coba dengan LIKE
                $tpqData = $this->db->table('tbl_tpq')
                    ->select('IdTpq')
                    ->like('IdTpq', $idTpqTrim, 'both')
                    ->get()
                    ->getRowArray();
            }
            return $tpqData ? $tpqData['IdTpq'] : 0;
        }

        // Panitia umum: panitia.munaqosah atau panitia.munaqosah.{1-2 digit} -> IdTpq = 0
        return 0;
    }

    /**
     * Get panitia from users table dengan group_id = 6
     */
    private function getPanitiaFromUsers($idTpq = null)
    {
        $builder = $this->db->table('users u');
        $builder->select('u.id, u.username, u.email, u.active');
        $builder->join('auth_groups_users agu', 'agu.user_id = u.id', 'inner');
        $builder->where('agu.group_id', 6); // Group ID untuk Panitia
        $builder->where('u.username LIKE', 'panitia.munaqosah%');

        // Filter berdasarkan IdTpq dari username pattern
        if ($idTpq !== null) {
            if ($idTpq == 0 || $idTpq == '0') {
                // Untuk panitia umum (IdTpq = 0), username format: panitia.munaqosah atau panitia.munaqosah.{1-2 digit}
                $builder->groupStart()
                    ->where("u.username", "panitia.munaqosah")
                    ->orWhere("u.username REGEXP '^panitia\\.munaqosah\\.([0-9]{1,2})$'", null, false)
                ->groupEnd();
            } else {
                // Untuk panitia TPQ tertentu, username format: panitia.munaqosah.{idTpqTrim}
                $idTpqTrim = substr($idTpq, -3);
                $builder->where("u.username REGEXP '^panitia\\\\.munaqosah[\\\\._-]?" . $idTpqTrim . "'", null, false);
            }
        }

        $builder->orderBy('u.created_at', 'DESC');
        $results = $builder->get()->getResultArray();

        // Process results untuk menambahkan informasi IdTpq dan NamaTpq dari username
        foreach ($results as &$result) {
            $username = $result['username'];
            if (preg_match('/panitia\.munaqosah[\._-]?(\d{3})(?:\D|$)/', $username, $matches)) {
                $idTpqTrim = $matches[1];
                $tpqData = $this->db->table('tbl_tpq')
                    ->select('IdTpq, NamaTpq')
                    ->where("SUBSTRING(CAST(IdTpq AS CHAR), -3) =", $idTpqTrim)
                    ->get()
                    ->getRowArray();
                if (!$tpqData) {
                    $tpqData = $this->db->table('tbl_tpq')
                        ->select('IdTpq, NamaTpq')
                        ->like('IdTpq', $idTpqTrim, 'both')
                        ->get()
                        ->getRowArray();
                }
                $result['IdTpq'] = $tpqData ? $tpqData['IdTpq'] : null;
                $result['NamaTpq'] = $tpqData ? $tpqData['NamaTpq'] : '-';
            } else {
                $result['IdTpq'] = 0;
                $result['NamaTpq'] = 'Munaqosah Pusat';
            }
            // Set Status berdasarkan active
            $result['Status'] = $result['active'] == 1 ? 'Aktif' : 'Tidak Aktif';
        }

        return $results;
    }

    /**
     * Generate username panitia berdasarkan TPQ
     */
    public function generateUsernamePanitia()
    {
        try {
            // Set header untuk kompatibilitas browser
            $this->response->setHeader('Content-Type', 'application/json; charset=utf-8');
            $this->response->setHeader('Cache-Control', 'no-cache, must-revalidate');

            $idTpq = $this->request->getPost('IdTpq') ?: '';

            $usernamePanitia = $this->generateUsernamePanitiaFromUsers($idTpq);

            if (!$usernamePanitia) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal generate username panitia'
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'username' => $usernamePanitia
            ]);
        } catch (\Exception $e) {
            // Set header untuk error response juga
            $this->response->setHeader('Content-Type', 'application/json; charset=utf-8');
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal generate username: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Generate username panitia dari users table
     * Format: panitia.munaqosah.{idTpqTrim}.{number} untuk TPQ tertentu
     * Format: panitia.munaqosah.{number} untuk umum
     */
    private function generateUsernamePanitiaFromUsers($idTpq = 0)
    {
        $builder = $this->db->table('users u');
        $builder->select('u.username');
        $builder->join('auth_groups_users agu', 'agu.user_id = u.id', 'inner');
        $builder->where('agu.group_id', 6); // Group ID untuk Panitia

        // trim id tpq 3 digit terakhir
        $idTpqTrim = '';
        if ($idTpq && $idTpq != '0') {
            $idTpqTrim = substr($idTpq, -3);
            // Pencarian untuk TPQ tertentu contoh panitia.munaqosah.215.2
            $prefix = 'panitia.munaqosah.' . $idTpqTrim . '.';
            $builder->like('u.username', $prefix, 'after');
        } else {
            // Pencarian untuk TPQ 0 contoh panitia.munaqosah.2
            $prefix = 'panitia.munaqosah.';
            $builder->like('u.username', $prefix, 'after');
            $builder->where("u.username REGEXP '^panitia\\.munaqosah\\.([0-9]+)$'", null, false);
        }
        $builder->orderBy('u.username', 'DESC');
        $builder->limit(1);
        $result = $builder->get()->getRow();

        // Jika format username panitia ditemukan maka cek jika pattern match, jika match maka ambil angka setelah pattern
        if ($result) {
            $lastUsername = $result->username;
            if ($idTpq && $idTpq != '0') {
                // panitia.munaqosah.215.2
                $pattern = '/^panitia\.munaqosah\.' . preg_quote($idTpqTrim, '/') . '\.(\d+)$/';
            } else {
                // panitia.munaqosah.2
                $pattern = '/^panitia\.munaqosah\.(\d+)$/';
            }

            // cek jika pattern match, jika match maka ambil angka setelah pattern
            if (preg_match($pattern, $lastUsername, $matches)) {
                $nextNumber = intval($matches[1]) + 1;
            } else {
                $nextNumber = 1;
            }
        } else {
            $nextNumber = 1;
        }
        // Format
        if ($idTpq && $idTpq != '0') {
            return 'panitia.munaqosah.' . $idTpqTrim . '.' . $nextNumber;
        } else {
            return 'panitia.munaqosah.' . $nextNumber;
        }
    }

    /**
     * Save panitia baru
     */
    public function savePanitia()
    {
        try {
            $validation = \Config\Services::validation();

            // Set validation rules
            $validation->setRules([
                'UsernamePanitia' => 'required|max_length[100]|is_unique[users.username]',
                'Status' => 'required|in_list[Aktif,Tidak Aktif]'
            ], [
                'UsernamePanitia' => [
                    'required' => 'Username Panitia harus diisi',
                    'max_length' => 'Username Panitia maksimal 100 karakter',
                    'is_unique' => 'Username Panitia sudah digunakan'
                ],
                'Status' => [
                    'required' => 'Status harus dipilih',
                    'in_list' => 'Status harus Aktif atau Tidak Aktif'
                ]
            ]);

            if (!$validation->withRequest($this->request)->run()) {
                $errors = $validation->getErrors();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $errors
                ]);
            }

            $usernamePanitia = $this->request->getPost('UsernamePanitia');
            $idTpqPost = $this->request->getPost('IdTpq');
            $status = $this->request->getPost('Status');
            $active = ($status === 'Aktif') ? 1 : 0;

            // Start database transaction
            $this->db->transStart();

            try {
                // Create user in MyAuth
                $email = $usernamePanitia . '@smartpq.simpedis.com';
                $password = $this->request->getPost('PasswordPanitia') ?: 'PanitiaTpqSmart';

                // Hash password
                if (empty($password)) {
                    throw new \Exception('Password tidak boleh kosong');
                }

                $passwordHash = Password::hash($password);
                if (!$passwordHash) {
                    throw new \Exception('Gagal membuat hash password');
                }

                // Insert to users table
                $userData = [
                    'username' => $usernamePanitia,
                    'email' => $email,
                    'password_hash' => $passwordHash,
                    'active' => $active
                ];

                // Cek apakah username sudah ada di users
                $existingUser = $this->db->table('users')->where('username', $usernamePanitia)->get()->getRow();
                if ($existingUser) {
                    throw new \Exception('Username sudah digunakan di sistem user');
                }

                // Cek apakah email sudah ada
                $existingEmail = $this->db->table('users')->where('email', $email)->get()->getRow();
                if ($existingEmail) {
                    throw new \Exception('Email sudah digunakan: ' . $email);
                }

                if (!$this->db->table('users')->insert($userData)) {
                    $error = $this->db->error();
                    throw new \Exception('Gagal menyimpan user: ' . ($error['message'] ?? 'Unknown error'));
                }

                $userId = $this->db->insertID();
                if (!$userId) {
                    throw new \Exception('Gagal mendapatkan ID user yang baru dibuat');
                }

                // Insert to auth_groups_users table
                $groupData = [
                    'group_id' => 6, // Group ID untuk Panitia
                    'user_id' => $userId,
                ];

                // Cek apakah group_id 6 ada
                $groupExists = $this->db->table('auth_groups')->where('id', 6)->get()->getRow();
                if (!$groupExists) {
                    throw new \Exception('Group ID 6 (Panitia) tidak ditemukan di auth_groups');
                }

                if (!$this->db->table('auth_groups_users')->insert($groupData)) {
                    $error = $this->db->error();
                    throw new \Exception('Gagal menyimpan group user: ' . ($error['message'] ?? 'Unknown error'));
                }

                $this->db->transComplete();

                if ($this->db->transStatus() === false) {
                    throw new \Exception('Database transaction failed');
                }

                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data panitia berhasil disimpan'
                ]);
            } catch (\Exception $e) {
                $this->db->transRollback();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan data panitia: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update room panitia (tidak digunakan karena panitia tidak punya room)
     */
    public function updateRoomPanitia($id)
    {
        return $this->response->setJSON([
            'success' => false,
            'message' => 'Panitia tidak menggunakan sistem room'
        ]);
    }

    /**
     * Update password panitia
     */
    public function updatePasswordPanitia($id)
    {
        try {
            $password = $this->request->getPost('password');

            if (!$password) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Password harus diisi'
                ]);
            }

            // Get existing panitia data from users table
            $existingUser = $this->db->table('users u')
                ->select('u.id, u.username')
                ->join('auth_groups_users agu', 'agu.user_id = u.id', 'inner')
                ->where('agu.group_id', 6)
                ->where('u.id', $id)
                ->get()
                ->getRowArray();

            if (!$existingUser) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data panitia tidak ditemukan'
                ]);
            }

            // Update password in users table
            $this->db->table('users')
                ->where('id', $id)
                ->update([
                    'password_hash' => Password::hash($password),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Password panitia berhasil diupdate'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengupdate password: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Delete panitia
     */
    public function deletePanitia($id)
    {
        try {
            // Get existing data from users table
            $existingUser = $this->db->table('users u')
                ->select('u.id, u.username')
                ->join('auth_groups_users agu', 'agu.user_id = u.id', 'inner')
                ->where('agu.group_id', 6)
                ->where('u.id', $id)
                ->get()
                ->getRowArray();

            if (!$existingUser) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data panitia tidak ditemukan'
                ]);
            }

            // Start database transaction
            $this->db->transStart();

            // Delete from auth_groups_users
            $this->db->table('auth_groups_users')
                ->where('user_id', $id)
                ->delete();

            // Delete from users
            $this->db->table('users')
                ->where('id', $id)
                ->delete();

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                throw new \Exception('Database transaction failed');
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data panitia berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            $this->db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus data panitia: ' . $e->getMessage()
            ]);
        }
    }

    public function updateSantri()
    {
        $validation = \Config\Services::validation();
        
        // Set validation rules
        $validation->setRules([
            'IdSantri' => 'required',
            'NamaSantri' => 'required|min_length[3]|max_length[100]',
            'TempatLahirSantri' => 'required|min_length[2]|max_length[100]',
            'TanggalLahirSantri' => 'required|valid_date',
            'JenisKelamin' => 'required|in_list[Laki-laki,Perempuan]',
            'NamaAyah' => 'required|min_length[3]|max_length[100]'
        ], [
            'IdSantri' => [
                'required' => 'ID Santri harus diisi'
            ],
            'NamaSantri' => [
                'required' => 'Nama Santri harus diisi',
                'min_length' => 'Nama Santri minimal 3 karakter',
                'max_length' => 'Nama Santri maksimal 100 karakter'
            ],
            'TempatLahirSantri' => [
                'required' => 'Tempat Lahir harus diisi',
                'min_length' => 'Tempat Lahir minimal 2 karakter',
                'max_length' => 'Tempat Lahir maksimal 100 karakter'
            ],
            'TanggalLahirSantri' => [
                'required' => 'Tanggal Lahir harus diisi',
                'valid_date' => 'Format tanggal tidak valid'
            ],
            'JenisKelamin' => [
                'required' => 'Jenis Kelamin harus diisi',
                'in_list' => 'Jenis Kelamin harus Laki-laki atau Perempuan'
            ],
            'NamaAyah' => [
                'required' => 'Nama Ayah harus diisi',
                'min_length' => 'Nama Ayah minimal 3 karakter',
                'max_length' => 'Nama Ayah maksimal 100 karakter'
            ]
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            $errors = $validation->getErrors();
            $detailedErrors = [];
            
            foreach ($errors as $field => $error) {
                $detailedErrors[] = $error;
            }
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi input gagal',
                'detailed_errors' => $detailedErrors
            ]);
        }

        try {
            $idSantri = $this->request->getPost('IdSantri');
            
            // Cek apakah santri ada
            $existingSantri = $this->santriBaruModel->getDetailSantri($idSantri);
            if (!$existingSantri) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data santri tidak ditemukan'
                ]);
            }

            // Format data sebelum disimpan
            $namaSantri = $this->formatTitleCase($this->request->getPost('NamaSantri'));
            $tempatLahirSantri = $this->formatTitleCase($this->request->getPost('TempatLahirSantri'));
            $tanggalLahirSantri = $this->request->getPost('TanggalLahirSantri');
            $tanggalLahirSantri = date('Y-m-d', strtotime($tanggalLahirSantri));
            $jenisKelamin = $this->request->getPost('JenisKelamin');
            $namaAyah = $this->formatTitleCase($this->request->getPost('NamaAyah'));

            // Bandingkan data lama dan baru
            $changes = [];
            $changeMessages = [];
            
            // Compare NamaSantri
            if ($existingSantri['NamaSantri'] !== $namaSantri) {
                $changes['NamaSantri'] = $namaSantri;
                $changeMessages[] = "Nama Santri: '{$existingSantri['NamaSantri']}' → '{$namaSantri}'";
            }
            
            // Compare TempatLahirSantri
            if ($existingSantri['TempatLahirSantri'] !== $tempatLahirSantri) {
                $changes['TempatLahirSantri'] = $tempatLahirSantri;
                $changeMessages[] = "Tempat Lahir: '{$existingSantri['TempatLahirSantri']}' → '{$tempatLahirSantri}'";
            }
            
            // Compare TanggalLahirSantri
            $existingTanggal = date('Y-m-d', strtotime($existingSantri['TanggalLahirSantri']));
            if ($existingTanggal !== $tanggalLahirSantri) {
                $changes['TanggalLahirSantri'] = $tanggalLahirSantri;
                $changeMessages[] = "Tanggal Lahir: '{$existingTanggal}' → '{$tanggalLahirSantri}'";
            }
            
            // Compare JenisKelamin
            if ($existingSantri['JenisKelamin'] !== $jenisKelamin) {
                $changes['JenisKelamin'] = $jenisKelamin;
                $changeMessages[] = "Jenis Kelamin: '{$existingSantri['JenisKelamin']}' → '{$jenisKelamin}'";
            }
            
            // Compare NamaAyah
            if ($existingSantri['NamaAyah'] !== $namaAyah) {
                $changes['NamaAyah'] = $namaAyah;
                $changeMessages[] = "Nama Ayah: '{$existingSantri['NamaAyah']}' → '{$namaAyah}'";
            }
            
            // Cek apakah ada perubahan
            if (empty($changes)) {
                $idPeserta = $this->request->getPost('IdPeserta');
                $statusVerifikasi = $this->request->getPost('StatusVerifikasi');

                // Jika sedang dalam proses Review & Konfirmasi (status_verifikasi = perlu_perbaikan),
                // maka walaupun data santri sama dengan sebelumnya (misal usulan tanggal lahir sama dengan data yang tersimpan),
                // verifikasi tetap disetujui dan status diubah menjadi 'valid'.
                if (!empty($idPeserta) && $statusVerifikasi === 'perlu_perbaikan') {
                    $user = user();
                    $confirmedBy = $user->username ?? $user->email ?? session()->get('username') ?? 'Unknown';

                    $updateVerifikasiData = [
                        'status_verifikasi' => 'valid',
                        'confirmed_at' => date('Y-m-d H:i:s'),
                        'confirmed_by' => $confirmedBy
                    ];

                    $this->pesertaMunaqosahModel->update($idPeserta, $updateVerifikasiData);

                    log_message('info', 'Status verifikasi updated to valid for peserta ID: ' . $idPeserta . ' (konfirmasi perbaikan disetujui)');

                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Perbaikan data telah direview dan disetujui. Status verifikasi peserta berhasil dikonfirmasi menjadi Valid.',
                        'changes' => "Tanggal Lahir: '{$existingTanggal}' → '{$tanggalLahirSantri}'",
                        'change_count' => 1,
                        'data' => $existingSantri,
                        'verifikasi_confirmed' => true
                    ]);
                }

                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Tidak ada perubahan data. Semua data sudah sesuai dengan yang tersimpan.',
                    'no_changes' => true,
                    'data' => $existingSantri
                ]);
            }
            
            // Tambahkan updated_at ke changes
            $changes['updated_at'] = date('Y-m-d H:i:s');
            
            // Update data santri hanya field yang berubah
            $result = $this->santriBaruModel->update($existingSantri['id'], $changes);
            
            if ($result) {
                // Jika ada IdPeserta dan status verifikasi adalah "perlu_perbaikan", update status menjadi "valid"
                $idPeserta = $this->request->getPost('IdPeserta');
                $statusVerifikasi = $this->request->getPost('StatusVerifikasi');

                if (!empty($idPeserta) && $statusVerifikasi === 'perlu_perbaikan') {
                    $user = user();
                    $confirmedBy = $user->username ?? $user->email ?? session()->get('username') ?? 'Unknown';

                    $updateVerifikasiData = [
                        'status_verifikasi' => 'valid',
                        'confirmed_at' => date('Y-m-d H:i:s'),
                        'confirmed_by' => $confirmedBy
                    ];

                    // Update status verifikasi di tabel peserta munaqosah
                    $this->pesertaMunaqosahModel->update($idPeserta, $updateVerifikasiData);

                    log_message('info', 'Status verifikasi updated to valid for peserta ID: ' . $idPeserta);
                }

                // Ambil data terbaru untuk response
                $updatedData = $this->santriBaruModel->getDetailSantri($idSantri);
                
                log_message('info', 'Santri updated successfully: ' . $idSantri . ' - Changes: ' . implode(', ', array_keys($changes)));
                
                $changeSummary = implode('<br>', $changeMessages);
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data santri berhasil diperbarui' . (!empty($idPeserta) && $statusVerifikasi === 'perlu_perbaikan' ? ' dan status verifikasi telah dikonfirmasi menjadi valid' : ''),
                    'changes' => $changeSummary,
                    'change_count' => count($changes) - 1, // -1 untuk updated_at
                    'data' => $updatedData,
                    'verifikasi_confirmed' => (!empty($idPeserta) && $statusVerifikasi === 'perlu_perbaikan')
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal memperbarui data santri'
                ]);
            }
            
        } catch (\Exception $e) {
            log_message('error', 'Error in updateSantri: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data santri: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get current tahun ajaran
     */
    public function getCurrentTahunAjaran()
    {
        try {
            $helpFunctionModel = new \App\Models\HelpFunctionModel();
            $tahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

            return $this->response->setJSON([
                'success' => true,
                'status' => 'SUCCESS',
                'code' => 'TAHUN_AJARAN_FOUND',
                'message' => 'Tahun ajaran berhasil diambil',
                'data' => [
                    'IdTahunAjaran' => $tahunAjaran
                ]
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in getCurrentTahunAjaran: ' . $e->getMessage());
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
     * Get ayat berdasarkan IdMateri
     * Mengambil ayat dari API menggunakan IdSurah dan IdAyat dari tabel tbl_munaqosah_alquran
     * 
     * @return \CodeIgniter\HTTP\ResponseInterface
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

            // Ambil data materi dari tbl_munaqosah_alquran dengan join ke kategori
            $materiData = $this->munaqosahAlquranModel
                ->select('tbl_munaqosah_alquran.*, tbl_kategori_materi.NamaKategoriMateri')
                ->join('tbl_kategori_materi', 'tbl_kategori_materi.IdKategoriMateri = tbl_munaqosah_alquran.IdKategoriMateri', 'left')
                ->where('tbl_munaqosah_alquran.IdMateri', $idMateri)
                ->where('tbl_munaqosah_alquran.Status', 'Aktif')
                ->first();

            if (empty($materiData)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'DATA_NOT_FOUND',
                    'code' => 'MATERI_NOT_FOUND',
                    'message' => 'Data materi tidak ditemukan',
                    'details' => 'Materi dengan ID ' . $idMateri . ' tidak ditemukan di tabel tbl_munaqosah_alquran'
                ]);
            }

            // Cek apakah IdSurah dan IdAyat tersedia
            $idSurah = isset($materiData['IdSurah']) ? (int)$materiData['IdSurah'] : null;
            $idAyat = isset($materiData['IdAyat']) ? (int)$materiData['IdAyat'] : null;

            if (empty($idSurah) || empty($idAyat)) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'MISSING_SURAH_AYAT',
                    'message' => 'IdSurah atau IdAyat tidak tersedia',
                    'details' => 'Materi dengan ID ' . $idMateri . ' tidak memiliki IdSurah atau IdAyat yang valid'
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

            // Validasi IdAyat
            if ($idAyat < 1) {
                return $this->response->setJSON([
                    'success' => false,
                    'status' => 'VALIDATION_ERROR',
                    'code' => 'INVALID_AYAT',
                    'message' => 'IdAyat tidak valid',
                    'details' => 'IdAyat harus lebih dari 0, diberikan: ' . $idAyat
                ]);
            }

            // Cek kategori materi untuk menentukan range ayat
            $namaKategori = isset($materiData['NamaKategoriMateri']) ? strtoupper(trim($materiData['NamaKategoriMateri'])) : '';
            $isBacaQuran = in_array($namaKategori, ['BACA AL-QURAN', 'BACA ALQURAN', 'BACA QURAN', "QUR'AN", 'QURAN', 'BACA AL QURAN']);

            // Gunakan IslamicApiService untuk mengambil info surah terlebih dahulu
            $islamicApiService = new \App\Libraries\IslamicApiService();
            $edition = $this->request->getGet('edition') ?? 'quran-uthmani';

            // Ambil info surah untuk mendapatkan jumlah ayat total
            $surahInfo = $islamicApiService->getSurah($idSurah, $edition);
            $totalAyahsInSurah = 0;
            if ($surahInfo['success'] && isset($surahInfo['number_of_ayahs'])) {
                $totalAyahsInSurah = (int)$surahInfo['number_of_ayahs'];
            }

            // Tentukan range ayat berdasarkan kategori
            if ($isBacaQuran) {
                // Untuk Baca Quran: ambil IdAyat + 5
                $ayahStart = $idAyat;
                $ayahEnd = $idAyat + 5;
                // Pastikan tidak melebihi jumlah ayat dalam surah
                if ($totalAyahsInSurah > 0 && $ayahEnd > $totalAyahsInSurah) {
                    $ayahEnd = $totalAyahsInSurah;
                }

                // Ambil range ayat menggunakan getAyahRange
                $result = $islamicApiService->getAyahRange($idSurah, $ayahStart, $ayahEnd, $edition);
            } else {
                // Untuk kategori lain: ambil seluruh surah menggunakan getSurah (lebih efisien)
                $ayahStart = 1; // Set ayahStart untuk kategori non-Baca Quran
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
                    'raw_data' => ['note' => 'Data diambil menggunakan getSurah (seluruh surah)']
                ];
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
                'NamaMateri' => $materiData['NamaSurah'] ?? '',
                'IdSurah' => $idSurah,
                'IdAyat' => $idAyat,
                'AyahStart' => $ayahStart,
                'AyahEnd' => $ayahEnd,
                'IsBacaQuran' => $isBacaQuran,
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
            log_message('error', 'Error in getAyahByMateri: ' . $e->getMessage());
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
     * Toggle AktiveTombolKelulusan setting
     * Update atau create setting AktiveTombolKelulusan di dashboard
     */
    public function toggleAktiveTombolKelulusan()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        try {
            $idTpq = $this->request->getPost('IdTpq');
            $value = $this->request->getPost('value'); // true/false
            $isAdmin = in_groups('Admin');

            // Jika bukan Admin, paksa IdTpq menggunakan IdTpq dari session operator
            if (!$isAdmin) {
                $sessionTpq = session()->get('IdTpq');
                if (empty($sessionTpq) || $sessionTpq == 0) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Anda tidak memiliki hak akses untuk mengubah pengaturan ini'
                    ]);
                }
                $idTpq = (string)$sessionTpq;
            }

            if (empty($idTpq) && $idTpq !== '0' && $idTpq !== 0) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'IdTpq tidak boleh kosong'
                ]);
            }

            // Untuk typeUjian munaqosah (IdTpq = '0' atau 0), hanya Admin yang bisa mengubah pengaturan
            if (($idTpq === '0' || $idTpq === 0) && !$isAdmin) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Hanya Admin yang dapat mengubah pengaturan tombol kelulusan untuk Munaqosah Terpusat'
                ]);
            }

            // Convert value to boolean
            $boolValue = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            $settingValue = $boolValue ? 'true' : 'false';

            // Cek apakah setting sudah ada
            // Untuk IdTpq = '0' atau 0, selalu cari dengan IdTpq = '0' atau 0 (jangan pakai 'default')
            $existing = null;

            if ($idTpq === '0' || $idTpq === 0) {
                // Cek dengan IdTpq = '0' atau 0 (prioritas utama, jangan pakai 'default')
                $existing = $this->munaqosahKonfigurasiModel
                    ->where('IdTpq', '0')
                    ->where('SettingKey', 'AktiveTombolKelulusan')
                    ->first();
            } else {
                // Untuk IdTpq lainnya, cek langsung
                $existing = $this->munaqosahKonfigurasiModel
                    ->where('IdTpq', (string)$idTpq)
                    ->where('SettingKey', 'AktiveTombolKelulusan')
                    ->first();
            }

            $description = ($idTpq === '0' || $idTpq === 0)
                ? 'Mengaktifkan tombol kelulusan Munaqosah Terpusat di halaman publik santri'
                : 'Mengaktifkan tombol kelulusan Pra-Munaqosah lembaga di halaman publik santri';

            if ($existing) {
                // Update existing setting dengan IdTpq yang sesuai
                $updateData = [
                    'SettingValue' => $settingValue,
                    'SettingType' => 'boolean',
                    'Description' => $description
                ];

                if ($this->munaqosahKonfigurasiModel->update($existing['id'], $updateData)) {
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Setting berhasil diupdate',
                        'value' => $boolValue
                    ]);
                } else {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Gagal mengupdate setting',
                        'errors' => $this->munaqosahKonfigurasiModel->errors()
                    ]);
                }
            } else {
                // Create new setting
                $insertData = [
                    'IdTpq' => (string)$idTpq,
                    'SettingKey' => 'AktiveTombolKelulusan',
                    'SettingValue' => $settingValue,
                    'SettingType' => 'boolean',
                    'Description' => $description
                ];

                if ($this->munaqosahKonfigurasiModel->insert($insertData)) {
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Setting berhasil dibuat',
                        'value' => $boolValue
                    ]);
                } else {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Gagal membuat setting',
                        'errors' => $this->munaqosahKonfigurasiModel->errors()
                    ]);
                }
            }
        } catch (\Exception $e) {
            log_message('error', 'Error in toggleAktiveTombolKelulusan: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    // ==================== MONITORING ====================

    public function monitoringMunaqosah()
    {
        helper('munaqosah');

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

        $idTpq = session()->get('IdTpq');
        $selectedTpq = $this->request->getGet('tpq') ?? $idTpq;
        $selectedType = $this->request->getGet('type') ?? 'pra-munaqosah'; // Default untuk monitoring
        $isPanitiaTpq = false;
        $isJuri = in_groups('Juri');
        $isJuriTpq = false;

        // Cek apakah user adalah Panitia
        $isPanitia = in_groups('Panitia');

        // Jika user adalah Panitia, ambil IdTpq dari username
        if ($isPanitia) {
            $usernamePanitia = user()->username;
            $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

            // Jika panitia memiliki IdTpq (bukan 0), maka set filter TPQ dan default Type Ujian
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                $selectedType = 'pra-munaqosah';
                $selectedTpq = $idTpqPanitia;
                $isPanitiaTpq = true;
            } else {
                // Panitia umum (IdTpq = 0), melihat Munaqosah
                $selectedType = 'munaqosah';
                $selectedTpq = 0;
            }
        }
        // Jika user login sebagai Juri, ambil IdTpq dari data juri
        elseif ($isJuri) {
            $usernameJuri = user()->username;
            $juriData = $this->munaqosahJuriModel->getJuriByUsernameJuri($usernameJuri);
            if ($juriData && !empty($juriData->IdTpq) && $juriData->IdTpq != 0) {
                $selectedType = 'pra-munaqosah';
                $selectedTpq = $juriData->IdTpq;
                $isJuriTpq = true;
            }
        }
        // Jika user login sebagai admin TPQ/Operator dengan IdTpq
        elseif (!empty($idTpq) && $idTpq != 0) {
            $selectedTpq = $idTpq;
            $selectedType = 'pra-munaqosah';
        }

        $dataTpq = $this->helpFunction->getDataTpq($selectedTpq);
        $statistik = getStatistikMunaqosah();

        $data = [
            'page_title' => 'Monitoring Munaqosah',
            'current_tahun_ajaran' => $currentTahunAjaran,
            'tpqDropdown' => $dataTpq,
            'statistik' => $statistik,
            'selected_tpq' => $selectedTpq,
            'selected_type' => $selectedType,
            'is_panitia_tpq' => $isPanitiaTpq,
            'is_juri' => $isJuri,
            'is_juri_tpq' => $isJuriTpq,
        ];

        return view('backend/Munaqosah/monitoringMunaqosah', $data);
    }

    public function dashboardMonitoring()
    {
        helper('munaqosah');

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

        $idTpq = session()->get('IdTpq');
        $sessionIdTpq = session()->get('IdTpq');
        $selectedTpq = $this->request->getGet('tpq');
        $selectedType = $this->request->getGet('type') ?? 'pra-munaqosah'; // Default: pra-munaqosah
        $isPanitia = in_groups('Panitia');
        $isPanitiaTpq = false;

        // Jika user adalah Panitia, ambil IdTpq dari username
        if ($isPanitia) {
            $usernamePanitia = user()->username;
            $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

            // Jika panitia memiliki IdTpq (bukan 0), maka hanya melihat Pra-munaqosah
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                $selectedType = 'pra-munaqosah';
                $selectedTpq = $idTpqPanitia;
                $sessionIdTpq = $idTpqPanitia;
                $isPanitiaTpq = true;
            } else {
                // Panitia umum (IdTpq = 0), melihat Munaqosah
                $selectedType = 'munaqosah';
                $selectedTpq = 0;
            }
        }

        // Jika user login sebagai Juri, ambil IdTpq dari data juri
        $isJuri = in_groups('Juri');
        if ($isJuri && !$isPanitia) {
            $usernameJuri = user()->username;
            $juriData = $this->munaqosahJuriModel->getJuriByUsernameJuri($usernameJuri);
            if ($juriData) {
                // Set IdTpq jika ada
                if (!empty($juriData->IdTpq)) {
                    $selectedTpq = $juriData->IdTpq;
                    $sessionIdTpq = $juriData->IdTpq;
                }

                // Set TypeUjian berdasarkan IdTpq: jika ada IdTpq -> pra-munaqosah, jika tidak -> munaqosah
                if (!empty($juriData->IdTpq)) {
                    $selectedType = 'pra-munaqosah';
                } else {
                    $selectedType = 'munaqosah';
                }
            }
        }
        // Jika user login sebagai admin TPQ/Operator
        elseif (!empty($sessionIdTpq) && !$isPanitia) {
            // Jika admin TPQ/Operator, gunakan sessionIdTpq kecuali ada filter dari URL
            if (empty($selectedTpq) || $selectedTpq == '0') {
                $selectedTpq = $sessionIdTpq;
            }
        }
        // Jika admin super (tidak ada sessionIdTpq), dan selectedTpq dari URL adalah 0 atau kosong
        // Maka set selectedTpq menjadi null/empty untuk menampilkan semua TPQ
        elseif (empty($sessionIdTpq) && ($selectedTpq == '0' || $selectedTpq === null || $selectedTpq === '')) {
            $selectedTpq = null;
        }

        $typeOptions = [
            'pra-munaqosah' => 'Pra Munaqosah',
            'munaqosah' => 'Munaqosah'
        ];
        if (!isset($typeOptions[$selectedType])) {
            $selectedType = 'pra-munaqosah';
        }

        // Ambil data TPQ dari query grouped tabel tbl_munaqosah_registrasi_uji
        $builder = $this->db->table('tbl_munaqosah_registrasi_uji r');
        $builder->select('r.IdTpq, t.NamaTpq');
        $builder->join('tbl_tpq t', 't.IdTpq = r.IdTpq', 'left');
        $builder->where('r.IdTahunAjaran', $currentTahunAjaran);
        $builder->where('r.TypeUjian', $selectedType);

        // Jika user login sebagai Juri, operator TPQ, admin TPQ, atau panitia TPQ, filter berdasarkan IdTpq
        if (!empty($sessionIdTpq)) {
            $builder->where('r.IdTpq', $sessionIdTpq);
        }

        $builder->groupBy('r.IdTpq');
        $builder->orderBy('t.NamaTpq', 'ASC');
        $dataTpq = $builder->get()->getResultArray();

        $statistik = getStatistikMunaqosah();

        // Ambil semua grup materi aktif
        $grupList = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();

        // Data antrian untuk semua grup
        $antrianData = [];

        // Ambil statistik antrian untuk setiap grup
        foreach ($grupList as $grup) {
            $filters = [
                'IdTahunAjaran' => $currentTahunAjaran,
                'IdGrupMateriUjian' => $grup['IdGrupMateriUjian'],
                'TypeUjian' => $selectedType,
            ];

            // Hanya tambahkan filter IdTpq jika selectedTpq tidak null dan bukan 0
            // Ini memastikan admin super bisa melihat semua grup untuk semua TPQ
            if (!empty($selectedTpq) && $selectedTpq != '0' && $selectedTpq !== 0) {
                $filters['IdTpq'] = $selectedTpq;
            }

            $statusCounts = $this->antrianMunaqosahModel->getStatusCounts($filters);
            $queue = $this->antrianMunaqosahModel->getQueueWithDetails($filters);

            // Sort queue dengan prioritas waktu (Pagi/Siang)
            $queue = $this->antrianMunaqosahModel->sortQueueByTimePriority($queue, $currentTahunAjaran, $selectedType);

            // Limit tampilan antrian menjadi 10 item
            $queue = array_slice($queue, 0, 10);

            $totalPeserta = array_sum($statusCounts);
            $totalSelesai = $statusCounts[2] ?? 0;
            $totalProses = $statusCounts[1] ?? 0;
            $totalMenunggu = $statusCounts[0] ?? 0;
            $progressPersentase = $totalPeserta > 0 ? round(($totalSelesai / $totalPeserta) * 100) : 0;

            // Ambil status ruangan untuk grup ini
            $rooms = [];
            if ($grup['IdGrupMateriUjian']) {
                // Ambil kapasitas maksimal ruangan dari konfigurasi berdasarkan grup materi
                $configIdTpq = $selectedTpq ?? '0';
                $settingKey = 'KapasitasRuanganMaksimal_' . $grup['IdGrupMateriUjian'];
                $kapasitasMaksimal = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, $settingKey, 1);
                if ($kapasitasMaksimal <= 0) {
                    $kapasitasMaksimal = 1;
                }

                $roomRows = $this->munaqosahJuriModel->getRoomsByGrupAndType($grup['IdGrupMateriUjian'], $selectedType, $selectedTpq ?? null);
                $roomStatuses = [];

                foreach ($roomRows as $roomRow) {
                    $roomId = $roomRow['RoomId'];
                    $roomStatuses[$roomId] = [
                        'RoomId' => $roomId,
                        'occupied' => false,
                        'participant_count' => 0,
                        'participants' => [],
                        'max_capacity' => $kapasitasMaksimal,
                        'is_full' => false,
                    ];
                }

                // Hitung jumlah peserta per ruangan
                foreach ($queue as $row) {
                    if ((int) ($row['Status'] ?? 0) === 1 && !empty($row['RoomId'])) {
                        $roomId = $row['RoomId'];
                        if (!isset($roomStatuses[$roomId])) {
                            $roomStatuses[$roomId] = [
                                'RoomId' => $roomId,
                                'occupied' => false,
                                'participant_count' => 0,
                                'participants' => [],
                                'max_capacity' => $kapasitasMaksimal,
                                'is_full' => false,
                            ];
                        }

                        $roomStatuses[$roomId]['participant_count']++;
                        $roomStatuses[$roomId]['participants'][] = $row;
                        $roomStatuses[$roomId]['occupied'] = true;

                        // Tandai ruangan penuh jika mencapai kapasitas maksimal
                        if ($roomStatuses[$roomId]['participant_count'] >= $kapasitasMaksimal) {
                            $roomStatuses[$roomId]['is_full'] = true;
                        }
                    }
                }

                $rooms = array_values($roomStatuses);
            }

            $antrianData[] = [
                'grup' => $grup,
                'statistics' => [
                    'total' => $totalPeserta,
                    'completed' => $totalSelesai,
                    'waiting' => $totalMenunggu,
                    'in_progress' => $totalProses,
                    'progress' => $progressPersentase,
                ],
                'rooms' => $rooms,
                'queue' => array_slice($queue, 0, 10), // Ambil 10 teratas saja untuk preview
            ];
        }

        // Ambil statistik per Group Peserta
        $statistikGroupPeserta = $this->nilaiMunaqosahModel->getStatistikPesertaDinilai(
            $currentTahunAjaran,
            $selectedType,
            $selectedTpq ?? null
        );

        $data = [
            'page_title' => 'Dashboard Monitoring Munaqosah',
            'current_tahun_ajaran' => $currentTahunAjaran,
            'tpqDropdown' => $dataTpq,
            'statistik' => $statistik,
            'antrianData' => $antrianData,
            'grupList' => $grupList,
            'types' => $typeOptions,
            'selected_tpq' => $selectedTpq ?? '',
            'selected_type' => $selectedType,
            'session_id_tpq' => $sessionIdTpq ?? '',
            'statistikGroupPeserta' => $statistikGroupPeserta,
            'is_juri' => $isJuri,
            'juri_id_tpq' => $isJuri && isset($juriData) ? ($juriData->IdTpq ?? null) : null,
            'is_panitia_tpq' => $isPanitiaTpq,
        ];

        return view('backend/Munaqosah/dashboardMonitoring', $data);
    }

    public function monitoringPenilaianJuriPasangan()
    {
        // Cek apakah user adalah Admin atau Operator
        if (!in_groups('Admin') && !in_groups('Operator')) {
            return redirect()->to('/auth/index')->with('error', 'Akses ditolak. Halaman ini khusus untuk Admin dan Operator.');
        }

        helper('munaqosah');

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

        $sessionIdTpq = session()->get('IdTpq');
        $isAdmin = in_groups('Admin');
        $isLockedTpq = !$isAdmin && !empty($sessionIdTpq);

        // Ambil filter dari URL
        $selectedType = $isLockedTpq ? 'pra-munaqosah' : ($this->request->getGet('type') ?? 'munaqosah');
        $selectedGrupMateri = $this->request->getGet('grup') ?? '';
        $selectedTpq = $isLockedTpq ? $sessionIdTpq : ($this->request->getGet('tpq') ?? '');

        // Ambil semua grup materi aktif
        $grupList = $this->grupMateriUjiMunaqosahModel->getGrupMateriAktif();

        // Ambil data TPQ untuk dropdown filter (jika operator, hanya TPQ miliknya)
        if ($isLockedTpq) {
            $dataTpq = $this->helpFunction->getDataTpq($sessionIdTpq);
            $typeOptions = [
                'pra-munaqosah' => 'Pra Munaqosah'
            ];
        } else {
            $builder = $this->db->table('tbl_tpq');
            $builder->select('IdTpq, NamaTpq');
            $builder->orderBy('NamaTpq', 'ASC');
            $dataTpq = $builder->get()->getResultArray();
            $typeOptions = [
                'pra-munaqosah' => 'Pra Munaqosah',
                'munaqosah' => 'Munaqosah'
            ];
        }

        // Ambil daftar tahun ajaran dari tabel nilai munaqosah
        $tahunAjaranList = $this->getTahunAjaranFromNilaiMunaqosah();

        $data = [
            'page_title' => 'Monitoring Penilaian Juri Pasangan',
            'current_tahun_ajaran' => $currentTahunAjaran,
            'tahunAjaranList' => $tahunAjaranList,
            'grupList' => $grupList,
            'tpqDropdown' => $dataTpq,
            'types' => $typeOptions,
            'selected_type' => $selectedType,
            'selected_grup_materi' => $selectedGrupMateri,
            'selected_tpq' => $selectedTpq,
            'isAdmin' => $isAdmin,
            'is_locked_tpq' => $isLockedTpq,
            'is_locked_type' => $isLockedTpq,
            'session_id_tpq' => $sessionIdTpq,
        ];

        return view('backend/Munaqosah/monitoringPenilaianJuriPasangan', $data);
    }

    public function getMonitoringPenilaianJuriPasanganData()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        // Cek apakah user adalah Admin atau Operator
        if (!in_groups('Admin') && !in_groups('Operator')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Akses ditolak'
            ]);
        }

        try {
            $helpFunctionModel = new \App\Models\HelpFunctionModel();
            $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = in_groups('Admin');
            $isLockedTpq = !$isAdmin && !empty($sessionIdTpq);

            $idTahunAjaran = $this->request->getGet('IdTahunAjaran') ?? $currentTahunAjaran;
            $typeUjian = $isLockedTpq ? 'pra-munaqosah' : ($this->request->getGet('TypeUjian') ?? 'munaqosah');
            $idGrupMateriUjian = $this->request->getGet('IdGrupMateriUjian');

            if ($isLockedTpq) {
                $idTpq = (int)$sessionIdTpq;
            } else {
                $idTpqParam = $this->request->getGet('IdTpq');
                $idTpq = ($idTpqParam === null || $idTpqParam === '' || $idTpqParam === '0') ? null : (int)$idTpqParam;
            }

            // Ambil data peserta dengan status juri pasangan
            $data = $this->nilaiMunaqosahModel->getPesertaDenganStatusJuriPasangan(
                $idTahunAjaran,
                $typeUjian,
                $idGrupMateriUjian,
                $idTpq
            );

            // Debug info (bisa dihapus setelah testing)
            log_message('debug', 'Monitoring Penilaian Juri Pasangan - Total data: ' . count($data));
            log_message('debug', 'Filter: IdTahunAjaran=' . $idTahunAjaran . ', TypeUjian=' . $typeUjian . ', IdGrupMateriUjian=' . ($idGrupMateriUjian ?? 'null') . ', IdTpq=' . ($idTpq ?? 'null'));

            return $this->response->setJSON([
                'success' => true,
                'data' => $data,
                'debug' => [
                    'total' => count($data),
                    'filters' => [
                        'IdTahunAjaran' => $idTahunAjaran,
                        'TypeUjian' => $typeUjian,
                        'IdGrupMateriUjian' => $idGrupMateriUjian,
                        'IdTpq' => $idTpq
                    ]
                ]
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Error in getMonitoringPenilaianJuriPasanganData: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ]);
        }
    }

    public function deleteNilaiPenilaianJuriPasangan()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        // Cek apakah user adalah Admin atau Operator
        if (!in_groups('Admin') && !in_groups('Operator')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Akses ditolak. Anda tidak memiliki izin untuk menghapus nilai.'
            ]);
        }

        try {
            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = in_groups('Admin');

            $noPeserta = $this->request->getPost('NoPeserta');
            $idGrupMateriUjian = $this->request->getPost('IdGrupMateriUjian');
            $idTahunAjaran = $this->request->getPost('IdTahunAjaran');
            $typeUjian = (!$isAdmin && !empty($sessionIdTpq)) ? 'pra-munaqosah' : $this->request->getPost('TypeUjian');

            // Validasi input
            if (empty($noPeserta) || empty($idGrupMateriUjian) || empty($idTahunAjaran) || empty($typeUjian)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Parameter tidak lengkap'
                ]);
            }

            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = in_groups('Admin');

            // Hapus nilai berdasarkan NoPeserta, IdGrupMateriUjian, IdTahunAjaran, dan TypeUjian
            // Hanya menghapus nilai untuk grup materi tertentu, bukan semua nilai peserta
            $builder = $this->db->table('tbl_munaqosah_nilai');
            $builder->where('NoPeserta', $noPeserta);
            $builder->where('IdGrupMateriUjian', $idGrupMateriUjian);
            $builder->where('IdTahunAjaran', $idTahunAjaran);
            $builder->where('TypeUjian', $typeUjian);

            // Jika bukan admin (misal Operator), pastikan hanya menghapus peserta di TPQ miliknya
            if (!$isAdmin && !empty($sessionIdTpq)) {
                $builder->where('IdTpq', $sessionIdTpq);
            }

            $affectedRows = $builder->delete();

            if ($affectedRows > 0) {
                // Clear cache jika ada
                if (function_exists('cache')) {
                    cache()->clean();
                }

                log_message('info', "User menghapus nilai untuk NoPeserta: {$noPeserta}, IdGrupMateriUjian: {$idGrupMateriUjian}, IdTahunAjaran: {$idTahunAjaran}, TypeUjian: {$typeUjian}");

                return $this->response->setJSON([
                    'success' => true,
                    'message' => "Berhasil menghapus {$affectedRows} nilai untuk grup materi ini",
                    'affected_rows' => $affectedRows
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tidak ada data nilai yang ditemukan untuk dihapus'
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error in deleteNilaiPenilaianJuriPasangan: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem saat menghapus nilai',
                'details' => $e->getMessage()
            ]);
        }
    }

    public function kelulusanUjian()
    {
        helper('munaqosah');

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

        $idTpq = session()->get('IdTpq');
        $dataTpq = $this->helpFunction->getDataTpq($idTpq);

        $statistik = getStatistikMunaqosah();

        // Cek setting AktiveTombolKelulusan dengan IdTpq == 0 (setting global/admin)
        // Operator/Kepala TPQ hanya bisa memilih munaqosah jika setting ini aktif
        $aktiveTombolKelulusan = false;
        $isAdmin = empty($idTpq) || $idTpq == 0;

        // Cek apakah user adalah Operator
        $isOperator = in_groups('Operator');

        // Cek apakah user adalah Kepala TPQ
        $isKepalaTpq = false;
        $idGuru = session()->get('IdGuru');
        if (!empty($idGuru) && !empty($idTpq)) {
            try {
                $strukturLembaga = $helpFunctionModel->getStrukturLembagaJabatan($idGuru, $idTpq);
                foreach ($strukturLembaga as $jabatan) {
                    if (isset($jabatan['NamaJabatan']) && $jabatan['NamaJabatan'] === 'Kepala TPQ') {
                        $isKepalaTpq = true;
                        break;
                    }
                }
            } catch (\Throwable $e) {
                // Ignore error
            }
        }

        if (!$isAdmin) {
            // Cek setting dengan IdTpq == 0 terlebih dahulu (setting global)
            // Hanya Operator atau Kepala TPQ yang bisa melihat filter Munaqosah jika setting aktif
            if ($isOperator || $isKepalaTpq) {
                $aktiveTombolKelulusan = $this->munaqosahKonfigurasiModel->getSettingAsBool('0', 'AktiveTombolKelulusan', false);
            }
        } else {
            // Admin selalu bisa melihat semua Type Ujian
            $aktiveTombolKelulusan = true;
        }

        // Ambil tahun ajaran dari tabel nilai munaqosah (grouping IdTahunAjaran)
        $tahunAjaranList = $this->getTahunAjaranFromNilaiMunaqosah();

        $data = [
            'page_title' => 'Nilai Munaqosah',
            'current_tahun_ajaran' => $currentTahunAjaran,
            'tahunAjaranList' => $tahunAjaranList,
            'tpqDropdown' => $dataTpq,
            'statistik' => $statistik,
            'aktiveTombolKelulusan' => $aktiveTombolKelulusan,
            'isAdmin' => $isAdmin,
            'isOperator' => $isOperator,
            'isKepalaTpq' => $isKepalaTpq,
        ];

        return view('backend/Munaqosah/listNilaiMunaqosah', $data);
    }

    public function kelulusanSimple()
    {
        helper('munaqosah');

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

        $idTpq = session()->get('IdTpq');
        $dataTpq = $this->helpFunction->getDataTpq($idTpq);

        // Cek setting AktiveTombolKelulusan dengan IdTpq == 0 (setting global/admin)
        // Operator/Kepala TPQ hanya bisa memilih munaqosah jika setting ini aktif
        $aktiveTombolKelulusan = false;
        $isAdmin = empty($idTpq) || $idTpq == 0;

        // Cek apakah user adalah Operator
        $isOperator = in_groups('Operator');

        // Cek apakah user adalah Kepala TPQ
        $isKepalaTpq = false;
        $idGuru = session()->get('IdGuru');
        if (!empty($idGuru) && !empty($idTpq)) {
            try {
                $strukturLembaga = $helpFunctionModel->getStrukturLembagaJabatan($idGuru, $idTpq);
                foreach ($strukturLembaga as $jabatan) {
                    if (isset($jabatan['NamaJabatan']) && $jabatan['NamaJabatan'] === 'Kepala TPQ') {
                        $isKepalaTpq = true;
                        break;
                    }
                }
            } catch (\Throwable $e) {
                // Ignore error
            }
        }

        if (!$isAdmin) {
            // Cek setting dengan IdTpq == 0 terlebih dahulu (setting global)
            // Hanya Operator atau Kepala TPQ yang bisa melihat filter Munaqosah jika setting aktif
            if ($isOperator || $isKepalaTpq) {
                $aktiveTombolKelulusan = $this->munaqosahKonfigurasiModel->getSettingAsBool('0', 'AktiveTombolKelulusan', false);
            }
        } else {
            // Admin selalu bisa melihat semua Type Ujian
            $aktiveTombolKelulusan = true;
        }

        // Ambil tahun ajaran dari tabel nilai munaqosah (grouping IdTahunAjaran)
        $tahunAjaranList = $this->getTahunAjaranFromNilaiMunaqosah();

        $data = [
            'page_title' => 'Kelulusan Ujian (Simple)',
            'current_tahun_ajaran' => $currentTahunAjaran,
            'tahunAjaranList' => $tahunAjaranList,
            'tpqDropdown' => $dataTpq,
            'aktiveTombolKelulusan' => $aktiveTombolKelulusan,
            'isAdmin' => $isAdmin,
            'isOperator' => $isOperator,
            'isKepalaTpq' => $isKepalaTpq,
        ];

        return view('backend/Munaqosah/kelulusanSimple', $data);
    }

    /**
     * Halaman Statistik Hasil Munaqosah (grafik sebaran nilai rata-rata juri per materi)
     */
    public function statistikHasil()
    {
        helper('munaqosah');

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

        $idTpq = session()->get('IdTpq');
        $dataTpq = $this->helpFunction->getDataTpq($idTpq);
        $akses = $this->resolveStatistikAkses();

        $tahunAjaranList = $this->getTahunAjaranFromNilaiMunaqosah();

        return view('backend/Munaqosah/statistikHasilMunaqosah', [
            'page_title' => 'Statistik Hasil Munaqosah',
            'current_tahun_ajaran' => $currentTahunAjaran,
            'tahunAjaranList' => $tahunAjaranList,
            'tpqDropdown' => $dataTpq,
            'aktiveTombolKelulusan' => $akses['aktive'],
            'isAdmin' => $akses['isAdmin'],
            'isOperator' => $akses['isOperator'],
            'isKepalaTpq' => $akses['isKepalaTpq'],
        ]);
    }

    /**
     * Halaman Presentasi Statistik Hasil Munaqosah (12 Slide Interaktif + Fullscreen + Export PDF)
     */
    public function presentasiHasil()
    {
        helper('munaqosah');

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

        $idTpq = session()->get('IdTpq');
        $dataTpq = $this->helpFunction->getDataTpq($idTpq);
        $akses = $this->resolveStatistikAkses();

        $tahunAjaranList = $this->getTahunAjaranFromNilaiMunaqosah();

        // Data TPQ aktif
        $activeTpq = null;
        if (!empty($idTpq)) {
            $tpqRow = $this->tpqModel->where('IdTpq', $idTpq)->first();
            if ($tpqRow) {
                $activeTpq = $tpqRow;
            }
        }

        // Daftar guru untuk dropdown penanggung jawab langkah aksi
        $guruList = [];
        try {
            $guruQuery = $this->guruModel->where('Status', 1);
            if (!empty($idTpq)) {
                $guruQuery->where('IdTpq', $idTpq);
            }
            $guruList = $guruQuery->orderBy('Nama', 'ASC')->findAll();
        } catch (\Throwable $e) {
            // abaikan jika ada error
        }

        return view('backend/Munaqosah/presentasiHasil', [
            'page_title' => 'Presentasi Statistik Hasil Munaqosah',
            'current_tahun_ajaran' => $currentTahunAjaran,
            'tahunAjaranList' => $tahunAjaranList,
            'tpqDropdown' => $dataTpq,
            'activeTpq' => $activeTpq,
            'guruList' => $guruList,
            'aktiveTombolKelulusan' => $akses['aktive'],
            'isAdmin' => $akses['isAdmin'],
            'isOperator' => $akses['isOperator'],
            'isKepalaTpq' => $akses['isKepalaTpq'],
        ]);
    }

    /**
     * Halaman Slideshow Fullscreen Mandiri
     */
    public function presentasiSlideshow()
    {
        return $this->presentasiHasil();
    }

    /**
     * Data JSON statistik: nilai rata-rata juri per peserta per materi, per tahun ajaran.
     * Memakai buildMonitoringDataset (sama dengan halaman Nilai Munaqosah); bobot diabaikan.
     * Non-admin dipaksa ke IdTpq sesi.
     */
    public function getStatistikHasilData()
    {
        try {
            $akses = $this->resolveStatistikAkses();
            $filter = $this->resolveStatistikFilter($akses);
            if (isset($filter['error'])) {
                return $this->response->setJSON(['success' => false, 'message' => $filter['error']]);
            }

            $categories = [];
            $tpqs = [];
            $rows = [];
            $years = [];
            $types = [];

            foreach ($filter['tahunList'] as $tahun) {
                foreach ($filter['typeList'] as $type) {
                    $hasil = $this->computeStatistikTahun($tahun, $filter['idTpq'], $type);
                    if ($hasil === null) {
                        continue;
                    }
                    $years[] = $tahun;
                    $types[] = $type;
                    foreach ($hasil['categories'] as $id => $name) {
                        $categories[$id] = $name;
                    }
                    foreach ($hasil['tpqs'] as $id => $name) {
                        $tpqs[$id] = $name;
                    }
                    foreach ($hasil['rows'] as $r) {
                        $r['type'] = $type;
                        $rows[] = $r;
                    }
                }
            }

            $catList = [];
            foreach ($categories as $id => $name) {
                $catList[] = ['id' => $id, 'name' => $name];
            }
            usort($catList, fn($a, $b) => strcmp((string)$a['id'], (string)$b['id']));
            $years = array_values(array_unique($years));
            sort($years);
            $typeOrder = ['pra-munaqosah' => 0, 'munaqosah' => 1];
            $types = array_values(array_unique($types));
            usort($types, fn($a, $b) => ($typeOrder[$a] ?? 99) <=> ($typeOrder[$b] ?? 99));

            return $this->response->setJSON([
                'success' => true,
                'data' => [
                    'categories' => $catList,
                    'years' => $years,
                    'types' => $types,
                    'tpqs' => $tpqs,
                    'rows' => $rows,
                    'meta' => ['TypeUjian' => $types, 'IdTpq' => $filter['idTpq']],
                ]
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Error in getStatistikHasilData: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ]);
        }
    }

    /**
     * Hitung data statistik satu tahun ajaran (di-cache singkat).
     * Hanya pasangan peserta-materi yang benar-benar terdaftar (registrasi) yang disertakan,
     * nilai 0 berarti terdaftar tetapi belum/tidak dinilai.
     */
    private function computeStatistikTahun(string $tahun, int $idTpq, string $type): ?array
    {
        $cacheKey = 'stat_hasil_v3_' . md5($tahun . '|' . $idTpq . '|' . $type);
        try {
            $cached = cache($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable $e) {
            // abaikan error cache
        }

        $dataset = $this->buildMonitoringDataset($tahun, $idTpq, $type, true);
        if (empty($dataset['success']) || empty($dataset['data'])) {
            return null;
        }

        // Pasangan peserta-materi yang terdaftar
        $regBuilder = $this->db->table('tbl_munaqosah_registrasi_uji');
        $regBuilder->select('NoPeserta, IdKategoriMateri');
        $regBuilder->where('IdTahunAjaran', $tahun);
        $regBuilder->where('TypeUjian', $type);
        if (!empty($idTpq)) {
            $regBuilder->where('IdTpq', $idTpq);
        }
        $registered = [];
        foreach ($regBuilder->get()->getResultArray() as $reg) {
            if (!empty($reg['IdKategoriMateri'])) {
                $registered[$reg['NoPeserta'] . '|' . $reg['IdKategoriMateri']] = true;
            }
        }

        $categories = [];
        foreach ($dataset['data']['categories'] as $cat) {
            $categories[$cat['id']] = $cat['name'];
        }

        $tpqs = [];
        $rows = [];
        foreach ($dataset['data']['rows'] as $row) {
            $avg = [];
            foreach (($row['averages'] ?? []) as $catId => $value) {
                if (isset($registered[$row['NoPeserta'] . '|' . $catId])) {
                    $avg[$catId] = round((float)$value, 2);
                }
            }
            if (empty($avg)) {
                continue;
            }
            $tpqId = (string)($row['IdTpq'] ?? '');
            $tpqs[$tpqId] = $row['NamaTpq'] ?? $tpqId;
            $rows[] = ['y' => $tahun, 'type' => $type, 'tpq' => $tpqId, 'np' => $row['NoPeserta'], 'nm' => $row['NamaSantri'] ?? '-', 'avg' => $avg];
        }

        $result = ['categories' => $categories, 'tpqs' => $tpqs, 'rows' => $rows];
        try {
            cache()->save($cacheKey, $result, 300);
        } catch (\Throwable $e) {
            // abaikan error cache
        }
        return $result;
    }

    /**
     * Hak akses statistik: sama dengan logika halaman Nilai Munaqosah.
     */
    private function resolveStatistikAkses(): array
    {
        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $idTpq = session()->get('IdTpq');
        $isAdmin = empty($idTpq) || $idTpq == 0;
        $isOperator = in_groups('Operator');

        $isKepalaTpq = false;
        $idGuru = session()->get('IdGuru');
        if (!empty($idGuru) && !empty($idTpq)) {
            try {
                foreach ($helpFunctionModel->getStrukturLembagaJabatan($idGuru, $idTpq) as $jabatan) {
                    if (isset($jabatan['NamaJabatan']) && $jabatan['NamaJabatan'] === 'Kepala TPQ') {
                        $isKepalaTpq = true;
                        break;
                    }
                }
            } catch (\Throwable $e) {
                // Ignore error
            }
        }

        $aktive = false;
        if ($isAdmin) {
            $aktive = true;
        } elseif ($isOperator || $isKepalaTpq) {
            $aktive = $this->munaqosahKonfigurasiModel->getSettingAsBool('0', 'AktiveTombolKelulusan', false);
        }

        return [
            'isAdmin' => $isAdmin,
            'isOperator' => $isOperator,
            'isKepalaTpq' => $isKepalaTpq,
            'aktive' => $aktive,
        ];
    }

    /**
     * Validasi & normalisasi filter dasar statistik (tahun, TPQ, type) dengan scoping akses.
     */
    private function resolveStatistikFilter(array $akses): array
    {
        $sessionTpq = session()->get('IdTpq');
        if (!$akses['isAdmin'] && empty($sessionTpq)) {
            return ['error' => 'Akses ditolak'];
        }

        $tahunRaw = (string)$this->request->getGet('IdTahunAjaran');
        $tahunList = array_values(array_unique(array_filter(array_map('trim', explode(',', $tahunRaw)))));
        if (empty($tahunList)) {
            return ['error' => 'Pilih minimal satu Tahun Ajaran'];
        }
        if (count($tahunList) > 12) {
            return ['error' => 'Maksimal 12 Tahun Ajaran dalam satu waktu'];
        }

        $idTpq = $akses['isAdmin'] ? (int)($this->request->getGet('IdTpq') ?? 0) : (int)$sessionTpq;

        $typeRaw = (string)$this->request->getGet('TypeUjian');
        $typeCandidates = array_values(array_unique(array_filter(array_map('trim', explode(',', $typeRaw)))));

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahun = $helpFunctionModel->getTahunAjaranSaatIni();
        $hasOldTahun = false;
        foreach ($tahunList as $th) {
            if (!empty($th) && !empty($currentTahun) && $th !== $currentTahun) {
                $hasOldTahun = true;
                break;
            }
        }
        $canAccessMunaqosah = $akses['isAdmin'] || $akses['aktive'] || $hasOldTahun;

        $validTypes = [];
        foreach ($typeCandidates as $t) {
            $t = strtolower($t);
            if (in_array($t, ['munaqosah', 'pra-munaqosah'], true)) {
                if ($t === 'munaqosah' && !$canAccessMunaqosah) {
                    continue;
                }
                $validTypes[] = $t;
            }
        }
        if (empty($validTypes)) {
            $validTypes = $canAccessMunaqosah ? ['munaqosah'] : ['pra-munaqosah'];
        }

        return ['tahunList' => $tahunList, 'idTpq' => $idTpq, 'typeList' => $validTypes];
    }

    /**
     * Halaman Analisis Catatan Juri (child "Statistik Hasil").
     * Akses: Admin (semua TPQ) dan Operator (hanya TPQ sendiri).
     */
    public function statistikCatatanJuri()
    {
        helper('munaqosah');

        $akses = $this->resolveStatistikAkses();
        if (!$akses['isAdmin'] && !$akses['isOperator']) {
            return redirect()->to(base_url('/'))->with('error', 'Akses ditolak');
        }

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $idTpq = session()->get('IdTpq');

        return view('backend/Munaqosah/statistikCatatanJuri', [
            'page_title' => 'Analisis Catatan Juri',
            'current_tahun_ajaran' => $helpFunctionModel->getTahunAjaranSaatIni(),
            'tahunAjaranList' => $this->getTahunAjaranFromNilaiMunaqosah(),
            'tpqDropdown' => $this->helpFunction->getDataTpq($idTpq),
            'aktiveTombolKelulusan' => $akses['aktive'],
            'isAdmin' => $akses['isAdmin'],
            'isOperator' => $akses['isOperator'],
        ]);
    }

    /**
     * Data JSON Analisis Catatan Juri.
     * Catatan di tbl_munaqosah_nilai.Catatan berupa JSON {"Kategori":"KS001,KS002","Catatan":"teks"}.
     * Juri 1/Juri 2 ditentukan dari urutan IdJuri terkecil dalam satu room (per peserta + kategori materi).
     */
    public function getStatistikCatatanJuriData()
    {
        try {
            $akses = $this->resolveStatistikAkses();
            if (!$akses['isAdmin'] && !$akses['isOperator']) {
                return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak']);
            }
            $filter = $this->resolveStatistikFilter($akses);
            if (isset($filter['error'])) {
                return $this->response->setJSON(['success' => false, 'message' => $filter['error']]);
            }

            // Master kesalahan generik
            $errBuilder = $this->db->table('tbl_munaqosah_kategori_kesalahan k');
            $errBuilder->select('k.IdKategoriKesalahan, k.NamaKategoriKesalahan, k.IdKategoriMateri, km.NamaKategoriMateri');
            $errBuilder->join('tbl_kategori_materi km', 'km.IdKategoriMateri = k.IdKategoriMateri', 'left');
            $errors = [];
            $categories = [];
            foreach ($errBuilder->get()->getResultArray() as $e) {
                $errors[$e['IdKategoriKesalahan']] = [
                    'name' => $e['NamaKategoriKesalahan'],
                    'cat' => (string)$e['IdKategoriMateri'],
                ];
                $categories[(string)$e['IdKategoriMateri']] = $e['NamaKategoriMateri'] ?? (string)$e['IdKategoriMateri'];
            }

            // Seluruh nilai pada filter (untuk menentukan peserta teruji & urutan juri)
            $builder = $this->db->table('tbl_munaqosah_nilai nm');
            $builder->select('nm.NoPeserta, nm.IdTahunAjaran, nm.TypeUjian, nm.IdTpq, nm.IdJuri, nm.RoomId, nm.IdKategoriMateri, nm.Nilai, nm.Catatan, s.NamaSantri, t.NamaTpq');
            $builder->join('tbl_santri_baru s', 's.IdSantri = nm.IdSantri', 'left');
            $builder->join('tbl_tpq t', 't.IdTpq = nm.IdTpq', 'left');
            $builder->whereIn('nm.IdTahunAjaran', $filter['tahunList']);
            $builder->whereIn('nm.TypeUjian', $filter['typeList']);
            if (!empty($filter['idTpq'])) {
                $builder->where('nm.IdTpq', $filter['idTpq']);
            }
            $builder->where('nm.IdKategoriMateri IS NOT NULL', null, false);
            $result = $builder->get()->getResultArray();

            // Kelompokkan per peserta + kategori materi
            $groups = [];
            foreach ($result as $r) {
                $key = $r['IdTahunAjaran'] . '|' . $r['TypeUjian'] . '|' . $r['NoPeserta'] . '|' . $r['IdKategoriMateri'];
                if (!isset($groups[$key])) {
                    $groups[$key] = [
                        'y' => $r['IdTahunAjaran'],
                        'type' => $r['TypeUjian'],
                        'tpq' => (string)$r['IdTpq'],
                        'tpqName' => $r['NamaTpq'] ?? (string)$r['IdTpq'],
                        'np' => $r['NoPeserta'],
                        'nm' => $r['NamaSantri'] ?? '-',
                        'cat' => (string)$r['IdKategoriMateri'],
                        'juri' => [],
                    ];
                }
                $jid = trim((string)($r['IdJuri'] ?? ''));
                if ($jid === '') {
                    $jid = 'J001';
                }
                if (!isset($groups[$key]['juri'][$jid])) {
                    $groups[$key]['juri'][$jid] = ['k' => [], 't' => [], 'scores' => []];
                }

                if (isset($r['Nilai']) && $r['Nilai'] !== null && is_numeric($r['Nilai'])) {
                    $groups[$key]['juri'][$jid]['scores'][] = (float)$r['Nilai'];
                }

                $catatan = trim((string)($r['Catatan'] ?? ''));
                if ($catatan === '') {
                    continue;
                }
                $decoded = json_decode($catatan, true);
                $kategoriCsv = '';
                $teks = '';
                if (is_array($decoded)) {
                    $kategoriCsv = (string)($decoded['Kategori'] ?? '');
                    $teks = trim((string)($decoded['Catatan'] ?? ''));
                } else {
                    $teks = $catatan; // data lama non-JSON dianggap teks bebas
                }
                foreach (array_filter(array_map('trim', explode(',', $kategoriCsv))) as $kode) {
                    $groups[$key]['juri'][$jid]['k'][$kode] = true;
                }
                if ($teks !== '') {
                    $groups[$key]['juri'][$jid]['t'][$teks] = true;
                }
            }

            $rows = [];
            $tpqs = [];
            foreach ($groups as $g) {
                $jids = array_keys($g['juri']);
                sort($jids, SORT_STRING);
                $j = [];
                $t = [];
                $s = [];
                $allScores = [];
                foreach ($jids as $idx => $jid) {
                    $slot = (string)($idx + 1);
                    $j[$slot] = array_values(array_map('strval', array_keys($g['juri'][$jid]['k'])));
                    $t[$slot] = array_values(array_map('strval', array_keys($g['juri'][$jid]['t'])));
                    $scList = $g['juri'][$jid]['scores'] ?? [];
                    if (!empty($scList)) {
                        $s[$slot] = round(array_sum($scList) / count($scList), 2);
                        $allScores = array_merge($allScores, $scList);
                    } else {
                        $s[$slot] = null;
                    }
                }
                if (!isset($categories[$g['cat']])) {
                    continue; // kategori materi tanpa master kesalahan generik
                }
                $tpqs[$g['tpq']] = $g['tpqName'];
                $avgFinal = !empty($allScores) ? round(array_sum($allScores) / count($allScores), 2) : null;
                $rows[] = [
                    'y' => $g['y'],
                    'type' => $g['type'],
                    'tpq' => $g['tpq'],
                    'np' => $g['np'],
                    'nm' => $g['nm'],
                    'cat' => $g['cat'],
                    'j' => (object)$j,
                    't' => (object)$t,
                    's' => (object)$s,
                    'avg' => $avgFinal,
                ];
            }

            $catList = [];
            foreach ($categories as $id => $name) {
                $catList[] = ['id' => (string)$id, 'name' => $name];
            }
            usort($catList, fn($a, $b) => strcmp($a['id'], $b['id']));

            return $this->response->setJSON([
                'success' => true,
                'data' => [
                    'categories' => $catList,
                    'errors' => $errors,
                    'tpqs' => $tpqs,
                    'rows' => $rows,
                    'meta' => ['TypeUjian' => $filter['typeList'], 'IdTpq' => $filter['idTpq']],
                ],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Error in getStatistikCatatanJuriData: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Halaman detail (tab baru) hasil klik batang chart statistik.
     * Data dimuat via getStatistikHasilDetailData dengan query string yang sama.
     */
    public function statistikHasilDetail()
    {
        return view('backend/Munaqosah/statistikHasilDetail', [
            'page_title' => 'Detail Statistik Hasil Munaqosah',
        ]);
    }

    /**
     * Daftar peserta-materi sesuai batang chart yang diklik.
     * Param: IdTahunAjaran(csv), IdTpq, TypeUjian(csv), Cat(csv, kosong=semua), Tpq(filter TPQ, admin),
     * Min, Max (nilai >= Min dan < Max; kosong = tanpa batas), Zero=1 (hanya nilai 0), NZ=1 (kecualikan nilai 0).
     */
    public function getStatistikHasilDetailData()
    {
        try {
            $akses = $this->resolveStatistikAkses();
            $filter = $this->resolveStatistikFilter($akses);
            if (isset($filter['error'])) {
                return $this->response->setJSON(['success' => false, 'message' => $filter['error']]);
            }

            $cats = array_values(array_filter(array_map('trim', explode(',', (string)$this->request->getGet('Cat')))));
            $tpqFilter = $akses['isAdmin'] ? trim((string)$this->request->getGet('Tpq')) : '';
            $minRaw = $this->request->getGet('Min');
            $maxRaw = $this->request->getGet('Max');
            $min = ($minRaw === null || $minRaw === '' || !is_numeric($minRaw)) ? null : (float)$minRaw;
            $max = ($maxRaw === null || $maxRaw === '' || !is_numeric($maxRaw)) ? null : (float)$maxRaw;
            $zeroOnly = $this->request->getGet('Zero') === '1';
            $excludeZero = $this->request->getGet('NZ') === '1';

            $items = [];
            foreach ($filter['tahunList'] as $tahun) {
                foreach ($filter['typeList'] as $type) {
                    $hasil = $this->computeStatistikTahun($tahun, $filter['idTpq'], $type);
                    if ($hasil === null) {
                        continue;
                    }
                    foreach ($hasil['rows'] as $r) {
                        if ($tpqFilter !== '' && (string)$r['tpq'] !== $tpqFilter) {
                            continue;
                        }
                        foreach ($r['avg'] as $catId => $v) {
                            if (!empty($cats) && !in_array((string)$catId, $cats, true)) {
                                continue;
                            }
                            $v = (float)$v;
                            if ($zeroOnly) {
                                if ($v > 0) {
                                    continue;
                                }
                            } else {
                                if ($excludeZero && $v <= 0) {
                                    continue;
                                }
                                if ($min !== null && $v < $min) {
                                    continue;
                                }
                                if ($max !== null && $v >= $max) {
                                    continue;
                                }
                            }
                            $items[] = [
                                'np' => $r['np'],
                                'nm' => $r['nm'] ?? '-',
                                'tpq' => $r['tpq'],
                                'tpqName' => $hasil['tpqs'][$r['tpq']] ?? $r['tpq'],
                                'y' => $tahun,
                                'type' => $type,
                                'cat' => $catId,
                                'catName' => $hasil['categories'][$catId] ?? $catId,
                                'v' => $v,
                            ];
                        }
                    }
                }
            }

            usort($items, fn($a, $b) => $b['v'] <=> $a['v']);

            return $this->response->setJSON([
                'success' => true,
                'data' => [
                    'items' => $items,
                    'meta' => ['TypeUjian' => implode(',', $filter['typeList']), 'IdTpq' => $filter['idTpq']],
                ]
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Error in getStatistikHasilDetailData: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ]);
        }
    }

    /**
     * Ambil daftar tahun ajaran dari tabel nilai munaqosah (grouping IdTahunAjaran)
     */
    private function getTahunAjaranFromNilaiMunaqosah()
    {
        $builder = $this->nilaiMunaqosahModel->db->table('tbl_munaqosah_nilai');
        $builder->select('IdTahunAjaran');
        $builder->distinct();
        $builder->where('IdTahunAjaran IS NOT NULL');
        $builder->where('IdTahunAjaran !=', '');
        $builder->orderBy('IdTahunAjaran', 'DESC');
        
        $results = $builder->get()->getResultArray();
        
        $tahunAjaranList = [];
        foreach ($results as $row) {
            if (!empty($row['IdTahunAjaran'])) {
                $tahunAjaranList[] = $row['IdTahunAjaran'];
            }
        }
        
        return $tahunAjaranList;
    }

    public function exportHasilMunaqosah()
    {
        helper('munaqosah');

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

        $idTpq = session()->get('IdTpq');

        // Ambil data TPQ dengan KelurahanDesa, diurutkan ASC berdasarkan NamaTpq
        $builder = $this->db->table('tbl_tpq');
        $builder->select('IdTpq, NamaTpq, KelurahanDesa');
        if ($idTpq) {
            $builder->where('IdTpq', $idTpq);
        }
        $builder->orderBy('NamaTpq', 'ASC');
        $dataTpq = $builder->get()->getResultArray();

        $statistik = getStatistikMunaqosah();

        // Cek setting AktiveTombolKelulusan dengan IdTpq == 0 (setting global/admin)
        // Operator/Kepala TPQ hanya bisa memilih munaqosah jika setting ini aktif
        $aktiveTombolKelulusan = false;
        $isAdmin = empty($idTpq) || $idTpq == 0;

        // Cek apakah user adalah Operator
        $isOperator = in_groups('Operator');

        // Cek apakah user adalah Kepala TPQ
        $isKepalaTpq = false;
        $idGuru = session()->get('IdGuru');
        if (!empty($idGuru) && !empty($idTpq)) {
            try {
                $strukturLembaga = $helpFunctionModel->getStrukturLembagaJabatan($idGuru, $idTpq);
                foreach ($strukturLembaga as $jabatan) {
                    if (isset($jabatan['NamaJabatan']) && $jabatan['NamaJabatan'] === 'Kepala TPQ') {
                        $isKepalaTpq = true;
                        break;
                    }
                }
            } catch (\Throwable $e) {
                // Ignore error
            }
        }

        if (!$isAdmin) {
            // Cek setting dengan IdTpq == 0 terlebih dahulu (setting global)
            // Hanya Operator atau Kepala TPQ yang bisa melihat filter Munaqosah jika setting aktif
            if ($isOperator || $isKepalaTpq) {
                $aktiveTombolKelulusan = $this->munaqosahKonfigurasiModel->getSettingAsBool('0', 'AktiveTombolKelulusan', false);
            }
        } else {
            // Admin selalu bisa melihat semua Type Ujian
            $aktiveTombolKelulusan = true;
        }

        // Ambil daftar tahun ajaran dari tbl_nilai
        $builder = $this->db->table('tbl_nilai');
        $builder->select('IdTahunAjaran');
        $builder->distinct();
        $builder->where('IdTahunAjaran IS NOT NULL');
        $builder->where('IdTahunAjaran !=', '');
        $builder->orderBy('IdTahunAjaran', 'DESC');
        $tahunAjaranResult = $builder->get()->getResultArray();
        $tahunAjaranDropdown = array_column($tahunAjaranResult, 'IdTahunAjaran');

        $data = [
            'page_title' => 'Export Hasil Munaqosah',
            'current_tahun_ajaran' => $currentTahunAjaran,
            'tahunAjaranDropdown' => $tahunAjaranDropdown,
            'tpqDropdown' => $dataTpq,
            'statistik' => $statistik,
            'aktiveTombolKelulusan' => $aktiveTombolKelulusan,
            'isAdmin' => $isAdmin,
            'isOperator' => $isOperator,
            'isKepalaTpq' => $isKepalaTpq,
        ];

        return view('backend/Munaqosah/exportHasilMunaqosah', $data);
    }

    private function buildMonitoringDataset(string $idTahunAjaran, ?int $idTpq = 0, ?string $typeParam = null, bool $includeBobot = false, ?string $targetNoPeserta = null): array
    {
        try {
            $idTahunAjaran = trim($idTahunAjaran);
            if ($idTahunAjaran === '') {
                return [
                    'success' => false,
                    'message' => 'IdTahunAjaran harus diisi'
                ];
            }

            $idTpq = (int)($idTpq ?? 0);
            $allowedTypes = ['munaqosah', 'pra-munaqosah'];
            $typeParam = $typeParam !== null ? strtolower($typeParam) : null;
            $typeUjian = in_array($typeParam, $allowedTypes, true)
                ? $typeParam
                : (($idTpq !== 0) ? 'pra-munaqosah' : 'munaqosah');

            $builder = $this->db->table('tbl_munaqosah_registrasi_uji r');
            $builder->select('r.NoPeserta,r.IdSantri,r.IdTpq,r.IdTahunAjaran,r.IdKategoriMateri,r.IdGrupMateriUjian,r.TypeUjian, s.NamaSantri, s.NoHpAyah, s.NoHpIbu, s.NamaAyah, s.NamaIbu, t.NamaTpq, km.NamaKategoriMateri');
            $builder->join('tbl_santri_baru s', 's.IdSantri = r.IdSantri', 'left');
            $builder->join('tbl_tpq t', 't.IdTpq = r.IdTpq', 'left');
            $builder->join('tbl_kategori_materi km', 'km.IdKategoriMateri = r.IdKategoriMateri', 'left');
            $builder->where('r.IdTahunAjaran', $idTahunAjaran);
            $builder->where('r.TypeUjian', $typeUjian);
            if (!empty($idTpq)) {
                $builder->where('r.IdTpq', $idTpq);
            }
            if (!empty($targetNoPeserta)) {
                $builder->where('r.NoPeserta', $targetNoPeserta);
            }

            $registrasiRows = $builder->get()->getResultArray();

            if (empty($registrasiRows)) {
                return [
                    'success' => $targetNoPeserta ? false : true,
                    'message' => $targetNoPeserta ? 'Peserta tidak ditemukan untuk parameter yang diberikan' : null,
                    'data' => [
                        'categories' => [],
                        'rows' => [],
                        'meta' => [
                            'IdTahunAjaran' => $idTahunAjaran,
                            'TypeUjian' => $typeUjian,
                            'IdTpq' => $idTpq,
                            'bobot_source' => $includeBobot ? $idTahunAjaran : null,
                            'has_bobot' => false,
                            'requested_no_peserta' => $targetNoPeserta,
                        ]
                    ]
                ];
            }

            $bobotData = ['map' => [], 'source' => $idTahunAjaran];
            if ($includeBobot) {
                $bobotData = $this->getBobotWeightData($idTahunAjaran);
            }
            $bobotMap = $bobotData['map'];
            $bobotSource = $bobotData['source'];

            $categoriesMap = [];
            $grupMateriMap = []; // Map untuk IdKategoriMateri -> IdGrupMateriUjian

            foreach ($registrasiRows as $row) {
                $catId = $row['IdKategoriMateri'];
                if (empty($catId)) {
                    continue;
                }
                if (!isset($categoriesMap[$catId])) {
                    $idGrupMateriUjian = $row['IdGrupMateriUjian'] ?? null;
                    $grupMateriMap[$catId] = $idGrupMateriUjian;

                    $categoriesMap[$catId] = [
                        'id' => $catId,
                        'name' => $row['NamaKategoriMateri'] ?? $catId,
                        'weight' => isset($bobotMap[$catId]) ? (float)$bobotMap[$catId] : 0.0,
                        'IdGrupMateriUjian' => $idGrupMateriUjian,
                    ];
                }
            }

            // Ambil konfigurasi MaxJuriPerRoom untuk setiap kategori
            foreach ($categoriesMap as $catId => $catData) {
                $idGrupMateriUjian = $catData['IdGrupMateriUjian'] ?? null;
                $maxJuri = 2; // Default 2 juri

                if (!empty($idGrupMateriUjian)) {
                    // Ambil konfigurasi MaxJuriPerRoom untuk grup materi ini
                    // Jika IdTpq tidak ada (0 atau kosong), ambil default setting
                    $configIdTpq = ($idTpq != 0 && !empty($idTpq)) ? (string)$idTpq : 'default';
                    $settingKey = 'MaxJuriPerRoom_' . $idGrupMateriUjian;

                    // Method getSetting sudah otomatis fallback ke default jika tidak ditemukan
                    $maxJuriSetting = $this->munaqosahKonfigurasiModel->getSetting($configIdTpq, $settingKey);

                    if ($maxJuriSetting !== null && is_numeric($maxJuriSetting)) {
                        $maxJuri = (int)$maxJuriSetting;
                    }
                }

                $categoriesMap[$catId]['maxJuri'] = $maxJuri;
            }

            ksort($categoriesMap);
            $categories = array_values($categoriesMap);

            // Ambil HasKey dari tbl_munaqosah_peserta untuk semua IdSantri
            $idSantriList = array_unique(array_column($registrasiRows, 'IdSantri'));
            $hasKeyMap = [];
            if (!empty($idSantriList)) {
                $hasKeyRows = $this->db->table('tbl_munaqosah_peserta')
                    ->select('IdSantri, HasKey')
                    ->whereIn('IdSantri', $idSantriList)
                    ->where('IdTahunAjaran', $idTahunAjaran)
                    ->get()
                    ->getResultArray();

                foreach ($hasKeyRows as $hkRow) {
                    $hasKeyMap[$hkRow['IdSantri']] = $hkRow['HasKey'] ?? null;
                }
            }

            $pesertaInfo = [];
            foreach ($registrasiRows as $row) {
                $np = $row['NoPeserta'];
                if (!isset($pesertaInfo[$np])) {
                    $pesertaInfo[$np] = [
                        'NoPeserta' => $np,
                        'IdSantri' => $row['IdSantri'],
                        'IdTpq' => $row['IdTpq'],
                        'NamaSantri' => $row['NamaSantri'] ?? '-',
                        'NamaTpq' => $row['NamaTpq'] ?? '-',
                        'TypeUjian' => $row['TypeUjian'],
                        'IdTahunAjaran' => $row['IdTahunAjaran'],
                        'HasKey' => $hasKeyMap[$row['IdSantri']] ?? null,
                        'NoHpAyah' => $row['NoHpAyah'] ?? '',
                        'NoHpIbu' => $row['NoHpIbu'] ?? '',
                        'NamaAyah' => $row['NamaAyah'] ?? '',
                        'NamaIbu' => $row['NamaIbu'] ?? '',
                    ];
                }
            }

            $noPesertaList = array_keys($pesertaInfo);

            $nilaiBuilder = $this->db->table('tbl_munaqosah_nilai n');
            $nilaiBuilder->select('n.NoPeserta,n.IdKategoriMateri,n.Nilai,n.RoomId,j.UsernameJuri');
            $nilaiBuilder->join('tbl_munaqosah_juri j', 'j.IdJuri = n.IdJuri', 'left');
            $nilaiBuilder->where('n.IdTahunAjaran', $idTahunAjaran);
            $nilaiBuilder->where('n.TypeUjian', $typeUjian);
            $nilaiBuilder->whereIn('n.NoPeserta', $noPesertaList);
            $nilaiRows = $nilaiBuilder->get()->getResultArray();

            // Helper function untuk ekstrak nomor juri dari username
            // Format: juri.baca.al-quran.218.1 -> return 1
            $extractJuriNumber = function ($username) {
                if (empty($username)) return 0;
                // Ambil angka terakhir setelah titik terakhir
                $parts = explode('.', $username);
                $lastPart = end($parts);
                return is_numeric($lastPart) ? (int)$lastPart : 0;
            };

            // Helper function untuk normalisasi nomor juri
            // Normalisasi berdasarkan maxJuri dari konfigurasi
            // Contoh: jika maxJuri=2, maka juri .1, .2, .3, .4, .5, .6 akan dinormalisasi menjadi 1, 2, 1, 2, 1, 2
            // Formula: ((juriNumber - 1) % maxJuri) + 1
            $normalizeJuriNumber = function ($juriNumber, $maxJuri) {
                if ($juriNumber < 1 || $maxJuri < 1) {
                    return 0;
                }
                // Normalisasi: juri 1,2 -> 1,2; juri 3,4 -> 1,2; juri 5,6 -> 1,2; dst
                return (($juriNumber - 1) % $maxJuri) + 1;
            };

            // Kumpulkan semua nilai dan normalisasi nomor juri berdasarkan konfigurasi maxJuri
            $nilaiIndex = [];

            foreach ($nilaiRows as $row) {
                $np = $row['NoPeserta'];
                $catId = $row['IdKategoriMateri'];
                if ($catId === null) {
                    continue;
                }

                // Dapatkan maxJuri dari konfigurasi untuk kategori ini
                $configuredMaxJuri = isset($categoriesMap[$catId]['maxJuri']) ? (int)$categoriesMap[$catId]['maxJuri'] : 2;

                // Ekstrak nomor juri absolut dari username
                $juriNumberAbsolute = $extractJuriNumber($row['UsernameJuri'] ?? '');

                // Skip jika nomor juri tidak valid
                if ($juriNumberAbsolute < 1) {
                    continue;
                }

                // Normalisasi nomor juri berdasarkan maxJuri dari konfigurasi
                // Contoh: jika maxJuri=2 dan juriNumberAbsolute=3, maka normalizedJuriNumber=1
                // Jika maxJuri=2 dan juriNumberAbsolute=4, maka normalizedJuriNumber=2
                $normalizedJuriNumber = $normalizeJuriNumber($juriNumberAbsolute, $configuredMaxJuri);

                // Skip jika normalisasi gagal
                if ($normalizedJuriNumber < 1 || $normalizedJuriNumber > $configuredMaxJuri) {
                    continue;
                }

                if (!isset($nilaiIndex[$np])) {
                    $nilaiIndex[$np] = [];
                }
                if (!isset($nilaiIndex[$np][$catId])) {
                    $nilaiIndex[$np][$catId] = [];
                }

                // Simpan nilai dengan index sesuai nomor juri yang sudah dinormalisasi
                // Index 0 = juri 1, index 1 = juri 2, dst
                $index = $normalizedJuriNumber - 1;

                // Simpan nilai ke index yang sudah dinormalisasi
                // Jika sudah ada nilai di index yang sama, kita akan overwrite dengan nilai yang baru
                // Dalam praktiknya, satu peserta hanya dinilai oleh 2 juri di satu ruangan,
                // jadi seharusnya tidak ada konflik. Tapi jika ada (misal dari ruangan berbeda),
                // kita ambil nilai yang terakhir diproses
                $nilaiIndex[$np][$catId][$index] = (float)$row['Nilai'];
            }

            // Pastikan maxJuri selalu mengikuti konfigurasi, TIDAK diubah berdasarkan data aktual
            // Konfigurasi adalah sumber kebenaran untuk jumlah kolom juri yang harus ditampilkan
            foreach ($categoriesMap as $catId => $catData) {
                // maxJuri sudah di-set dari konfigurasi di bagian sebelumnya
                // Jangan diubah lagi berdasarkan data aktual
                // Tetap gunakan nilai dari konfigurasi
            }

            // Update categories array dengan maxJuri dari konfigurasi
            foreach ($categories as $idx => $cat) {
                $catId = $cat['id'];
                if (isset($categoriesMap[$catId])) {
                    $categories[$idx]['maxJuri'] = $categoriesMap[$catId]['maxJuri'];
                }
            }

            $rows = [];
            foreach ($pesertaInfo as $np => $info) {
                $row = $info;
                $row['nilai'] = [];
                if ($includeBobot) {
                    $row['averages'] = [];
                    $row['weighted'] = [];
                }

                foreach ($categories as $cat) {
                    $catId = $cat['id'];
                    $rawScoresUnordered = $nilaiIndex[$np][$catId] ?? [];
                    $maxJuri = $cat['maxJuri'] ?? 2;

                    // Urutkan array berdasarkan index (juri 1, juri 2, dll)
                    ksort($rawScoresUnordered);

                    // Buat array nilai dengan panjang sesuai maxJuri
                    // Pastikan nilai ditempatkan di index yang benar (index 0 = juri 1, index 1 = juri 2, dst)
                    // Jangan gunakan array_values karena akan kehilangan informasi index asli
                    $scores = [];
                    for ($i = 0; $i < $maxJuri; $i++) {
                        // Gunakan index langsung dari rawScoresUnordered (sudah di-sort)
                        // Index i dalam loop = juri (i+1), jadi nilai harus di index i
                        $scores[$i] = isset($rawScoresUnordered[$i]) ? (float)$rawScoresUnordered[$i] : 0.0;
                    }

                    $row['nilai'][$catId] = $scores;

                    if ($includeBobot) {
                        // Untuk average, gunakan array scores yang sudah di-construct dengan benar
                        // (yang panjangnya sesuai maxJuri dan nilai sudah dinormalisasi)
                        // Hanya gunakan nilai yang > 0
                        $validScores = array_filter($scores, function ($score) {
                            return $score > 0;
                        });
                        $validScores = array_values($validScores);

                        // Jika hanya ada satu nilai valid, gunakan nilai tersebut
                        if (count($validScores) === 1) {
                            $average = (float)$validScores[0];
                        } else if (count($validScores) > 1) {
                            // Hitung rata-rata dari semua nilai valid
                            $average = $this->computeAverageScore($validScores);
                        } else {
                            // Tidak ada nilai valid
                            $average = 0.0;
                        }

                        $weight = isset($bobotMap[$catId]) ? (float)$bobotMap[$catId] : 0.0;
                        $weightedScore = round(($average * $weight) / 100, 2);

                        $row['averages'][$catId] = $average;
                        $row['weighted'][$catId] = $weightedScore;
                    }
                }

                if ($includeBobot) {
                    $totalWeighted = array_sum($row['weighted']);
                    $totalWeighted = round($totalWeighted, 2);
                    $threshold = $this->getKelulusanThresholdForTpq($row['IdTpq'] ?? null);

                    $row['total_weighted'] = $totalWeighted;
                    $row['kelulusan_threshold'] = $threshold;
                    $row['kelulusan_met'] = $totalWeighted >= $threshold;
                    $row['kelulusan_status'] = $row['kelulusan_met'] ? 'Lulus' : 'Belum Lulus';
                    $row['kelulusan_difference'] = round($totalWeighted - $threshold, 2);
                }

                $rows[] = $row;
            }

            return [
                'success' => true,
                'data' => [
                    'categories' => $categories,
                    'rows' => $rows,
                    'meta' => [
                        'IdTahunAjaran' => $idTahunAjaran,
                        'TypeUjian' => $typeUjian,
                        'IdTpq' => $idTpq,
                        'bobot_source' => $includeBobot ? $bobotSource : null,
                        'has_bobot' => $includeBobot && !empty($bobotMap),
                        'requested_no_peserta' => $targetNoPeserta,
                    ]
                ]
            ];
        } catch (\Throwable $e) {
            log_message('error', 'Error in buildMonitoringDataset: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ];
        }
    }

    private function buildExportHasilMunaqosahDataset(string $idTahunAjaran, ?int $idTpq = 0, ?string $typeParam = null, bool $includeBobot = false, ?string $targetNoPeserta = null): array
    {
        try {
            $idTahunAjaran = trim($idTahunAjaran);
            if ($idTahunAjaran === '') {
                return [
                    'success' => false,
                    'message' => 'IdTahunAjaran harus diisi'
                ];
            }

            $idTpq = (int)($idTpq ?? 0);
            $allowedTypes = ['munaqosah', 'pra-munaqosah'];
            $typeParam = $typeParam !== null ? strtolower($typeParam) : null;
            $typeUjian = in_array($typeParam, $allowedTypes, true)
                ? $typeParam
                : (($idTpq !== 0) ? 'pra-munaqosah' : 'munaqosah');

            $builder = $this->db->table('tbl_munaqosah_registrasi_uji r');
            $builder->select('r.NoPeserta,r.IdSantri,r.IdTpq,r.IdTahunAjaran,r.IdKategoriMateri,r.IdGrupMateriUjian,r.TypeUjian, s.NamaSantri, s.JenisKelamin, s.TanggalLahirSantri, s.TempatLahirSantri, s.NamaAyah, t.NamaTpq, t.KepalaSekolah, t.KelurahanDesa AS KelurahanDesaTpq, km.NamaKategoriMateri');
            $builder->join('tbl_santri_baru s', 's.IdSantri = r.IdSantri', 'left');
            $builder->join('tbl_tpq t', 't.IdTpq = r.IdTpq', 'left');
            $builder->join('tbl_kategori_materi km', 'km.IdKategoriMateri = r.IdKategoriMateri', 'left');
            $builder->where('r.IdTahunAjaran', $idTahunAjaran);
            $builder->where('r.TypeUjian', $typeUjian);
            if (!empty($idTpq)) {
                $builder->where('r.IdTpq', $idTpq);
            }
            if (!empty($targetNoPeserta)) {
                $builder->where('r.NoPeserta', $targetNoPeserta);
            }

            $registrasiRows = $builder->get()->getResultArray();

            if (empty($registrasiRows)) {
                return [
                    'success' => $targetNoPeserta ? false : true,
                    'message' => $targetNoPeserta ? 'Peserta tidak ditemukan untuk parameter yang diberikan' : null,
                    'data' => [
                        'categories' => [],
                        'rows' => [],
                        'meta' => [
                            'IdTahunAjaran' => $idTahunAjaran,
                            'TypeUjian' => $typeUjian,
                            'IdTpq' => $idTpq,
                            'bobot_source' => $includeBobot ? $idTahunAjaran : null,
                            'has_bobot' => false,
                            'requested_no_peserta' => $targetNoPeserta,
                        ]
                    ]
                ];
            }

            $bobotData = ['map' => [], 'source' => $idTahunAjaran];
            if ($includeBobot) {
                $bobotData = $this->getBobotWeightData($idTahunAjaran);
            }
            $bobotMap = $bobotData['map'];
            $bobotSource = $bobotData['source'];

            $categoriesMap = [];
            $grupMateriMap = [];

            foreach ($registrasiRows as $row) {
                $catId = $row['IdKategoriMateri'];
                if (empty($catId)) {
                    continue;
                }
                if (!isset($categoriesMap[$catId])) {
                    $idGrupMateriUjian = $row['IdGrupMateriUjian'] ?? null;
                    $grupMateriMap[$catId] = $idGrupMateriUjian;

                    $categoriesMap[$catId] = [
                        'id' => $catId,
                        'name' => $row['NamaKategoriMateri'] ?? $catId,
                        'weight' => isset($bobotMap[$catId]) ? (float)$bobotMap[$catId] : 0.0,
                        'IdGrupMateriUjian' => $idGrupMateriUjian,
                    ];
                }
            }

            // Ambil konfigurasi MaxJuriPerRoom untuk setiap kategori
            foreach ($categoriesMap as $catId => $catData) {
                $idGrupMateriUjian = $catData['IdGrupMateriUjian'] ?? null;
                $maxJuri = 2; // Default 2 juri

                if (!empty($idGrupMateriUjian)) {
                    $configIdTpq = ($idTpq != 0 && !empty($idTpq)) ? (string)$idTpq : 'default';
                    $settingKey = 'MaxJuriPerRoom_' . $idGrupMateriUjian;
                    $maxJuriSetting = $this->munaqosahKonfigurasiModel->getSetting($configIdTpq, $settingKey);

                    if ($maxJuriSetting !== null && is_numeric($maxJuriSetting)) {
                        $maxJuri = (int)$maxJuriSetting;
                    }
                }

                $categoriesMap[$catId]['maxJuri'] = $maxJuri;
            }

            ksort($categoriesMap);
            $categories = array_values($categoriesMap);

            // Ambil HasKey dari tbl_munaqosah_peserta untuk semua IdSantri
            $idSantriList = array_unique(array_column($registrasiRows, 'IdSantri'));
            $hasKeyMap = [];
            if (!empty($idSantriList)) {
                $hasKeyRows = $this->db->table('tbl_munaqosah_peserta')
                    ->select('IdSantri, HasKey')
                    ->whereIn('IdSantri', $idSantriList)
                    ->where('IdTahunAjaran', $idTahunAjaran)
                    ->get()
                    ->getResultArray();

                foreach ($hasKeyRows as $hkRow) {
                    $hasKeyMap[$hkRow['IdSantri']] = $hkRow['HasKey'] ?? null;
                }
            }

            $pesertaInfo = [];
            helper('nilai');
            foreach ($registrasiRows as $row) {
                $np = $row['NoPeserta'];
                if (!isset($pesertaInfo[$np])) {
                    // Format tanggal lahir ke format Indonesia
                    $tanggalLahir = $row['TanggalLahirSantri'] ?? null;
                    $tanggalLahirFormatted = '-';
                    if (!empty($tanggalLahir) && $tanggalLahir !== '-') {
                        try {
                            $tanggalLahirFormatted = formatTanggalIndonesia($tanggalLahir, 'd F Y');
                        } catch (\Exception $e) {
                            $tanggalLahirFormatted = $tanggalLahir;
                        }
                    }

                    $pesertaInfo[$np] = [
                        'NoPeserta' => $np,
                        'IdSantri' => $row['IdSantri'],
                        'IdTpq' => $row['IdTpq'],
                        'NamaSantri' => $row['NamaSantri'] ?? '-',
                        'JenisKelamin' => $row['JenisKelamin'] ?? '-',
                        'NamaTpq' => !empty($row['NamaTpq']) ? ucwords(strtolower($row['NamaTpq'])) : '-',
                        'KepalaSekolah' => !empty($row['KepalaSekolah']) ? ucwords(strtolower($row['KepalaSekolah'])) : '-',
                        'KelurahanDesaTpq' => !empty($row['KelurahanDesaTpq']) ? ucwords(strtolower($row['KelurahanDesaTpq'])) : '-',
                        'TypeUjian' => $row['TypeUjian'],
                        'IdTahunAjaran' => $row['IdTahunAjaran'],
                        'HasKey' => $hasKeyMap[$row['IdSantri']] ?? null,
                        'TanggalLahirSantri' => $tanggalLahirFormatted,
                        'TempatLahirSantri' => $row['TempatLahirSantri'] ?? '-',
                        'NamaAyah' => $row['NamaAyah'] ?? '-',
                    ];
                }
            }

            $noPesertaList = array_keys($pesertaInfo);

            $nilaiBuilder = $this->db->table('tbl_munaqosah_nilai n');
            $nilaiBuilder->select('n.NoPeserta,n.IdKategoriMateri,n.Nilai,n.RoomId,j.UsernameJuri');
            $nilaiBuilder->join('tbl_munaqosah_juri j', 'j.IdJuri = n.IdJuri', 'left');
            $nilaiBuilder->where('n.IdTahunAjaran', $idTahunAjaran);
            $nilaiBuilder->where('n.TypeUjian', $typeUjian);
            $nilaiBuilder->whereIn('n.NoPeserta', $noPesertaList);
            $nilaiRows = $nilaiBuilder->get()->getResultArray();

            $extractJuriNumber = function ($username) {
                if (empty($username)) return 0;
                $parts = explode('.', $username);
                $lastPart = end($parts);
                return is_numeric($lastPart) ? (int)$lastPart : 0;
            };

            $normalizeJuriNumber = function ($juriNumber, $maxJuri) {
                if ($juriNumber < 1 || $maxJuri < 1) {
                    return 0;
                }
                return (($juriNumber - 1) % $maxJuri) + 1;
            };

            $nilaiIndex = [];

            foreach ($nilaiRows as $row) {
                $np = $row['NoPeserta'];
                $catId = $row['IdKategoriMateri'];
                if ($catId === null) {
                    continue;
                }

                $configuredMaxJuri = isset($categoriesMap[$catId]['maxJuri']) ? (int)$categoriesMap[$catId]['maxJuri'] : 2;
                $juriNumberAbsolute = $extractJuriNumber($row['UsernameJuri'] ?? '');

                if ($juriNumberAbsolute < 1) {
                    continue;
                }

                $normalizedJuriNumber = $normalizeJuriNumber($juriNumberAbsolute, $configuredMaxJuri);

                if ($normalizedJuriNumber < 1 || $normalizedJuriNumber > $configuredMaxJuri) {
                    continue;
                }

                if (!isset($nilaiIndex[$np])) {
                    $nilaiIndex[$np] = [];
                }
                if (!isset($nilaiIndex[$np][$catId])) {
                    $nilaiIndex[$np][$catId] = [];
                }

                $index = $normalizedJuriNumber - 1;
                $nilaiIndex[$np][$catId][$index] = (float)$row['Nilai'];
            }

            $rows = [];
            foreach ($pesertaInfo as $np => $info) {
                $row = $info;
                $row['nilai'] = [];
                if ($includeBobot) {
                    $row['averages'] = [];
                    $row['weighted'] = [];
                }

                foreach ($categories as $cat) {
                    $catId = $cat['id'];
                    $rawScoresUnordered = $nilaiIndex[$np][$catId] ?? [];
                    $maxJuri = $cat['maxJuri'] ?? 2;

                    ksort($rawScoresUnordered);

                    $scores = [];
                    for ($i = 0; $i < $maxJuri; $i++) {
                        $scores[$i] = isset($rawScoresUnordered[$i]) ? (float)$rawScoresUnordered[$i] : 0.0;
                    }

                    $row['nilai'][$catId] = $scores;

                    if ($includeBobot) {
                        $validScores = array_filter($scores, function ($score) {
                            return $score > 0;
                        });
                        $validScores = array_values($validScores);

                        if (count($validScores) === 1) {
                            $average = (float)$validScores[0];
                        } else if (count($validScores) > 1) {
                            $average = $this->computeAverageScore($validScores);
                        } else {
                            $average = 0.0;
                        }

                        $weight = isset($bobotMap[$catId]) ? (float)$bobotMap[$catId] : 0.0;
                        $weightedScore = round(($average * $weight) / 100, 2);

                        $row['averages'][$catId] = $average;
                        $row['weighted'][$catId] = $weightedScore;
                    }
                }

                if ($includeBobot) {
                    $totalWeighted = array_sum($row['weighted']);
                    $totalWeighted = round($totalWeighted, 2);
                    $threshold = $this->getKelulusanThresholdForTpq($row['IdTpq'] ?? null);

                    $row['total_weighted'] = $totalWeighted;
                    $row['kelulusan_threshold'] = $threshold;
                    $row['kelulusan_met'] = $totalWeighted >= $threshold;
                    $row['kelulusan_status'] = $row['kelulusan_met'] ? 'Lulus' : 'Belum Lulus';
                    $row['kelulusan_difference'] = round($totalWeighted - $threshold, 2);
                }

                $rows[] = $row;
            }

            return [
                'success' => true,
                'data' => [
                    'categories' => $categories,
                    'rows' => $rows,
                    'meta' => [
                        'IdTahunAjaran' => $idTahunAjaran,
                        'TypeUjian' => $typeUjian,
                        'IdTpq' => $idTpq,
                        'bobot_source' => $includeBobot ? $bobotSource : null,
                        'has_bobot' => $includeBobot && !empty($bobotMap),
                        'requested_no_peserta' => $targetNoPeserta,
                    ]
                ]
            ];
        } catch (\Throwable $e) {
            log_message('error', 'Error in buildExportHasilMunaqosahDataset: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ];
        }
    }

    private function getBobotWeightData(string $idTahunAjaran): array
    {
        $key = strtolower($idTahunAjaran);
        if (isset($this->bobotWeightCache[$key])) {
            return $this->bobotWeightCache[$key];
        }

        $attempts = [$idTahunAjaran];
        if ($key !== 'default') {
            $attempts[] = 'default';
            $attempts[] = 'Default';
            $attempts[] = 'DEFAULT';
        }
        $attempts = array_unique($attempts);

        foreach ($attempts as $attempt) {
            $attemptKey = strtolower($attempt);
            if (!isset($this->bobotWeightCache[$attemptKey])) {
                $rows = $this->bobotNilaiMunaqosahModel->getBobotWithKategori($attempt);
                $map = [];
                foreach ($rows as $row) {
                    $map[$row['IdKategoriMateri']] = (float)$row['NilaiBobot'];
                }
                $this->bobotWeightCache[$attemptKey] = [
                    'map' => $map,
                    'source' => $attempt,
                ];
            }
            if (!empty($this->bobotWeightCache[$attemptKey]['map'])) {
                $result = $this->bobotWeightCache[$attemptKey];
                if ($attemptKey !== $key) {
                    $this->bobotWeightCache[$key] = $result;
                }
                return $result;
            }
        }

        $empty = ['map' => [], 'source' => $idTahunAjaran];
        $this->bobotWeightCache[$key] = $empty;
        return $empty;
    }

    private function getKelulusanThresholdForTpq($idTpq): int
    {
        $configId = ($idTpq === null || $idTpq === '' || $idTpq === 0) ? 'default' : (string)$idTpq;
        if (!isset($this->kelulusanThresholdCache[$configId])) {
            $rawThreshold = $this->munaqosahKonfigurasiModel->getSetting($configId, 'NilaiKelulusanMinimal');

            if ($rawThreshold === null) {
                $rawThreshold = $this->munaqosahKonfigurasiModel->getSetting($configId, 'KelulusanMinimal');
            }

            if ($rawThreshold === null && $configId !== 'default') {
                $rawThreshold = $this->munaqosahKonfigurasiModel->getSetting('default', 'NilaiKelulusanMinimal');
                if ($rawThreshold === null) {
                    $rawThreshold = $this->munaqosahKonfigurasiModel->getSetting('default', 'KelulusanMinimal');
                }
            }

            $threshold = is_numeric($rawThreshold) ? (int)$rawThreshold : 65;

            $this->kelulusanThresholdCache[$configId] = $threshold;
        }

        return $this->kelulusanThresholdCache[$configId];
    }

    private function computeAverageScore(array $scores): float
    {
        $valid = [];
        foreach ($scores as $score) {
            if ($score === null || $score === '') {
                continue;
            }
            if (!is_numeric($score)) {
                continue;
            }
            $scoreValue = (float)$score;
            // Hanya hitung nilai yang > 0 (bukan nilai 0 yang di-padding)
            if ($scoreValue > 0) {
                $valid[] = $scoreValue;
            }
        }

        if (empty($valid)) {
            return 0.0;
        }

        // Jika hanya ada satu nilai valid, kembalikan nilai tersebut langsung
        if (count($valid) === 1) {
            return round($valid[0], 2);
        }

        return round(array_sum($valid) / count($valid), 2);
    }

    public function getMonitoringData()
    {
        try {
            $idTahunAjaran = $this->request->getGet('IdTahunAjaran');
            if (empty($idTahunAjaran)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'IdTahunAjaran harus diisi'
                ]);
            }

            $idTpqParam = $this->request->getGet('IdTpq');
            $idTpq = ($idTpqParam === null || $idTpqParam === '') ? 0 : (int)$idTpqParam;
            $typeParam = $this->request->getGet('TypeUjian');

            // Cek apakah user adalah Panitia dengan IdTpq
            $isPanitia = in_groups('Panitia');
            if ($isPanitia) {
                $usernamePanitia = user()->username;
                $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

                // Jika panitia memiliki IdTpq (bukan 0), override filter TPQ dan Type Ujian
                if ($idTpqPanitia && $idTpqPanitia != 0) {
                    $idTpq = $idTpqPanitia;
                    // Jika typeParam tidak diset atau kosong, default ke pra-munaqosah
                    if (empty($typeParam)) {
                        $typeParam = 'pra-munaqosah';
                    }
                }
            }
            // Jika user login sebagai Juri dengan IdTpq
            elseif (in_groups('Juri')) {
                $usernameJuri = user()->username;
                $juriData = $this->munaqosahJuriModel->getJuriByUsernameJuri($usernameJuri);
                if ($juriData && !empty($juriData->IdTpq) && $juriData->IdTpq != 0) {
                    $idTpq = (int)$juriData->IdTpq;
                    if (empty($typeParam)) {
                        $typeParam = 'pra-munaqosah';
                    }
                }
            }
            // Jika user login sebagai admin TPQ/Operator dengan IdTpq dari session
            elseif (empty($idTpq) || $idTpq == 0) {
                $sessionIdTpq = session()->get('IdTpq');
                if (!empty($sessionIdTpq) && $sessionIdTpq != 0) {
                    $idTpq = $sessionIdTpq;
                    // Jika typeParam tidak diset atau kosong, default ke pra-munaqosah
                    if (empty($typeParam)) {
                        $typeParam = 'pra-munaqosah';
                    }
                }
            }

            $result = $this->buildMonitoringDataset($idTahunAjaran, $idTpq, $typeParam, false);

            return $this->response->setJSON($result);
        } catch (\Throwable $e) {
            log_message('error', 'Error in getMonitoringData: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ]);
        }
    }

    public function getStatistikGroupPeserta()
    {
        try {
            $idTahunAjaran = $this->request->getGet('IdTahunAjaran');
            if (empty($idTahunAjaran)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'IdTahunAjaran harus diisi'
                ]);
            }

            $sessionIdTpq = session()->get('IdTpq');

            // Jika user login sebagai Juri, ambil IdTpq dari data juri
            if (in_groups('Juri')) {
                $usernameJuri = user()->username;
                $juriData = $this->munaqosahJuriModel->getJuriByUsernameJuri($usernameJuri);
                if ($juriData && !empty($juriData->IdTpq)) {
                    $idTpq = (int)$juriData->IdTpq;
                } else {
                    $idTpq = null;
                }
            }
            // Jika user login sebagai operator TPQ, gunakan IdTpq dari session
            elseif (!empty($sessionIdTpq)) {
                $idTpq = (int)$sessionIdTpq;
            } else {
                $idTpqParam = $this->request->getGet('IdTpq');
                $idTpq = ($idTpqParam === null || $idTpqParam === '' || $idTpqParam === '0') ? null : (int)$idTpqParam;
            }

            $typeParam = $this->request->getGet('TypeUjian');

            $statistikGroupPeserta = $this->nilaiMunaqosahModel->getStatistikPesertaDinilai(
                $idTahunAjaran,
                $typeParam,
                $idTpq
            );

            return $this->response->setJSON([
                'success' => true,
                'data' => $statistikGroupPeserta
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Error in getStatistikGroupPeserta: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ]);
        }
    }

    public function getStatistikPerGroupMateri()
    {
        try {
            $idTahunAjaran = $this->request->getGet('IdTahunAjaran');
            if (empty($idTahunAjaran)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'IdTahunAjaran harus diisi'
                ]);
            }

            $sessionIdTpq = session()->get('IdTpq');

            // Jika user login sebagai Juri, ambil IdTpq dari data juri
            if (in_groups('Juri')) {
                $usernameJuri = user()->username;
                $juriData = $this->munaqosahJuriModel->getJuriByUsernameJuri($usernameJuri);
                if ($juriData && !empty($juriData->IdTpq)) {
                    $idTpq = (int)$juriData->IdTpq;
                } else {
                    $idTpq = null;
                }
            }
            // Jika user login sebagai operator TPQ, gunakan IdTpq dari session
            elseif (!empty($sessionIdTpq)) {
                $idTpq = (int)$sessionIdTpq;
            } else {
                $idTpqParam = $this->request->getGet('IdTpq');
                $idTpq = ($idTpqParam === null || $idTpqParam === '' || $idTpqParam === '0') ? null : (int)$idTpqParam;
            }

            $typeParam = $this->request->getGet('TypeUjian');

            $statistikGroupMateri = $this->nilaiMunaqosahModel->getStatistikPerGroupMateri(
                $idTahunAjaran,
                $typeParam,
                $idTpq
            );

            return $this->response->setJSON([
                'success' => true,
                'data' => $statistikGroupMateri
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Error in getStatistikPerGroupMateri: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ]);
        }
    }

    public function getStatistikPenilaianPerJuri()
    {
        try {
            $idTahunAjaran = $this->request->getGet('IdTahunAjaran');
            if (empty($idTahunAjaran)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'IdTahunAjaran harus diisi'
                ]);
            }

            $sessionIdTpq = session()->get('IdTpq');

            // Jika user login sebagai Juri, ambil IdTpq dari data juri
            if (in_groups('Juri')) {
                $usernameJuri = user()->username;
                $juriData = $this->munaqosahJuriModel->getJuriByUsernameJuri($usernameJuri);
                if ($juriData && !empty($juriData->IdTpq)) {
                    $idTpq = (int)$juriData->IdTpq;
                } else {
                    $idTpq = null;
                }
            }
            // Jika user login sebagai operator TPQ, gunakan IdTpq dari session
            elseif (!empty($sessionIdTpq)) {
                $idTpq = (int)$sessionIdTpq;
            } else {
                $idTpqParam = $this->request->getGet('IdTpq');
                $idTpq = ($idTpqParam === null || $idTpqParam === '' || $idTpqParam === '0') ? null : (int)$idTpqParam;
            }

            $typeParam = $this->request->getGet('TypeUjian');

            $statistikJuri = $this->nilaiMunaqosahModel->getStatistikPenilaianPerJuri(
                $idTahunAjaran,
                $typeParam,
                $idTpq
            );

            return $this->response->setJSON([
                'success' => true,
                'data' => $statistikJuri
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Error in getStatistikPenilaianPerJuri: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ]);
        }
    }

    public function getStatistikPenilaianPerGrupMateriRuangan()
    {
        try {
            $idTahunAjaran = $this->request->getGet('IdTahunAjaran');
            if (empty($idTahunAjaran)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'IdTahunAjaran harus diisi'
                ]);
            }

            $sessionIdTpq = session()->get('IdTpq');

            // Jika user login sebagai Juri, ambil IdTpq dari data juri
            if (in_groups('Juri')) {
                $usernameJuri = user()->username;
                $juriData = $this->munaqosahJuriModel->getJuriByUsernameJuri($usernameJuri);
                if ($juriData && !empty($juriData->IdTpq)) {
                    $idTpq = (int)$juriData->IdTpq;
                } else {
                    $idTpq = null;
                }
            }
            // Jika user login sebagai operator TPQ, gunakan IdTpq dari session
            elseif (!empty($sessionIdTpq)) {
                $idTpq = (int)$sessionIdTpq;
            } else {
                $idTpqParam = $this->request->getGet('IdTpq');
                $idTpq = ($idTpqParam === null || $idTpqParam === '' || $idTpqParam === '0') ? null : (int)$idTpqParam;
            }

            $typeParam = $this->request->getGet('TypeUjian');

            $statistikGrupMateri = $this->nilaiMunaqosahModel->getStatistikPenilaianPerGrupMateriRuangan(
                $idTahunAjaran,
                $typeParam,
                $idTpq
            );

            return $this->response->setJSON([
                'success' => true,
                'data' => $statistikGrupMateri
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Error in getStatistikPenilaianPerGrupMateriRuangan: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ]);
        }
    }

    public function getKelulusanData()
    {
        try {
            $idTahunAjaran = $this->request->getGet('IdTahunAjaran');
            if (empty($idTahunAjaran)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'IdTahunAjaran harus diisi'
                ]);
            }

            $idTpqParam = $this->request->getGet('IdTpq');
            $idTpq = ($idTpqParam === null || $idTpqParam === '') ? 0 : (int)$idTpqParam;
            $typeParam = $this->request->getGet('TypeUjian');

            $result = $this->buildMonitoringDataset($idTahunAjaran, $idTpq, $typeParam, true);

            return $this->response->setJSON($result);
        } catch (\Throwable $e) {
            log_message('error', 'Error in getKelulusanData: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ]);
        }
    }

    public function getExportHasilMunaqosahData()
    {
        try {
            $idTahunAjaran = $this->request->getGet('IdTahunAjaran');
            if (empty($idTahunAjaran)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'IdTahunAjaran harus diisi'
                ]);
            }

            $idTpqParam = $this->request->getGet('IdTpq');
            $idTpq = ($idTpqParam === null || $idTpqParam === '') ? 0 : (int)$idTpqParam;
            $typeParam = $this->request->getGet('TypeUjian');

            $result = $this->buildExportHasilMunaqosahDataset($idTahunAjaran, $idTpq, $typeParam, true);

            return $this->response->setJSON($result);
        } catch (\Throwable $e) {
            log_message('error', 'Error in getExportHasilMunaqosahData: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'details' => $e->getMessage()
            ]);
        }
    }


    // ==================== KELULUSAN DETAIL ====================

    public function prepareKelulusanPesertaData(string $noPeserta, ?string $idTahunAjaran = null, ?string $typeUjian = null, ?int $idTpqFilter = null): array
    {
        $noPeserta = strtoupper(trim($noPeserta));
        if ($noPeserta === '') {
            return [
                'success' => false,
                'message' => 'NoPeserta harus diisi'
            ];
        }

        $registrasiBuilder = $this->db->table('tbl_munaqosah_registrasi_uji r');
        $registrasiBuilder->select('r.*, s.NamaSantri, t.NamaTpq');
        $registrasiBuilder->join('tbl_santri_baru s', 's.IdSantri = r.IdSantri', 'left');
        $registrasiBuilder->join('tbl_tpq t', 't.IdTpq = r.IdTpq', 'left');
        $registrasiBuilder->where('r.NoPeserta', $noPeserta);

        if (!empty($idTahunAjaran)) {
            $registrasiBuilder->where('r.IdTahunAjaran', $idTahunAjaran);
        }

        if (!empty($typeUjian)) {
            $registrasiBuilder->where('r.TypeUjian', $typeUjian);
        }

        if (!empty($idTpqFilter)) {
            $registrasiBuilder->where('r.IdTpq', $idTpqFilter);
        }

        $registrasiBuilder->orderBy('r.IdTahunAjaran', 'DESC');
        $registrasiBuilder->orderBy('r.TypeUjian', 'ASC');

        $registrasiRows = $registrasiBuilder->get()->getResultArray();

        if (empty($registrasiRows)) {
            return [
                'success' => false,
                'message' => 'Data peserta tidak ditemukan'
            ];
        }

        $primaryRow = $registrasiRows[0];
        $resolvedTahun = $idTahunAjaran ?: $primaryRow['IdTahunAjaran'];
        $resolvedType = $typeUjian ?: $primaryRow['TypeUjian'];
        $resolvedType = strtolower($resolvedType);
        $resolvedTpq = $idTpqFilter ?? ($primaryRow['IdTpq'] ?? 0);

        $filteredRegistrasi = array_filter($registrasiRows, static function ($row) use ($resolvedTahun, $resolvedType) {
            return $row['IdTahunAjaran'] === $resolvedTahun && strtolower($row['TypeUjian']) === $resolvedType;
        });

        if (!empty($filteredRegistrasi)) {
            $registrasiRows = array_values($filteredRegistrasi);
        }

        $dataset = $this->buildMonitoringDataset($resolvedTahun, (int)$resolvedTpq, $resolvedType, true, $noPeserta);

        if (!$dataset['success'] || empty($dataset['data']['rows'])) {
            return [
                'success' => false,
                'message' => $dataset['message'] ?? 'Data kelulusan tidak ditemukan'
            ];
        }

        $rowData = $dataset['data']['rows'][0];
        $categories = $dataset['data']['categories'];
        $meta = $dataset['data']['meta'];

        $materiBuilder = $this->db->table('tbl_munaqosah_registrasi_uji r');
        $materiBuilder->select(
            'r.IdKategoriMateri,' .
                ' r.IdMateri,' .
                ' km.NamaKategoriMateri,' .
                ' mp.Id AS IdMa,' .
                ' mp.NamaMateri AS MateriPelajaran,' .
                ' mp.Kategori AS MateriKategori,' .
                ' mp.NamaMateri AS MateriMunaqosah,' .
                ' km.NamaKategoriMateri,' .
                ' al.NamaSurah,' .
                ' al.WebLinkAyat AS AlquranLink'
        );
        $materiBuilder->join('tbl_kategori_materi km', 'km.IdKategoriMateri = r.IdKategoriMateri', 'left');
        $materiBuilder->join('tbl_materi_pelajaran mp', 'mp.IdMateri = r.IdMateri', 'left');
        $materiBuilder->join('tbl_munaqosah_materi mm', 'mm.IdMateri = r.IdMateri', 'left');
        $materiBuilder->join('tbl_munaqosah_alquran al', 'al.IdMateri = r.IdMateri', 'left');
        $materiBuilder->where('r.NoPeserta', $noPeserta);
        $materiBuilder->where('r.IdTahunAjaran', $resolvedTahun);
        $materiBuilder->where('r.TypeUjian', $resolvedType);
        $materiRows = $materiBuilder->get()->getResultArray();

        $materiMap = [];
        $seenMateri = [];
        foreach ($materiRows as $materi) {
            $catId = $materi['IdKategoriMateri'];
            if (empty($catId)) {
                continue;
            }
            $materiNama = $materi['MateriPelajaran'] ?? $materi['MateriMunaqosah'] ?? $materi['NamaSurah'] ?? '-';
            $materiLink = $materi['AlquranLink'] ?? null;
            $uniqueKey = $catId . '|' . trim((string)$materiNama) . '|' . trim((string)$materiLink);
            if (isset($seenMateri[$uniqueKey])) {
                continue;
            }
            $seenMateri[$uniqueKey] = true;

            if (!isset($materiMap[$catId])) {
                $materiMap[$catId] = [];
            }
            $materiMap[$catId][] = [
                'IdMateri' => $materi['IdMateri'],
                'IdMa' => $materi['IdMa'] ?? null,
                'NamaMateri' => $materiNama,
                'KategoriMateriUjian' => $materi['KategoriMateriUjian'] ?? $materi['NamaKategoriMateri'] ?? ($materi['MateriKategori'] ?? '-'),
                'WebLinkAyat' => $materiLink,
            ];
        }

        $nilaiDetails = $this->nilaiMunaqosahModel
            ->select(
                'tbl_munaqosah_nilai.*,' .
                    ' j.UsernameJuri,' .
                    ' j.RoomId,' .
                    ' km.NamaKategoriMateri,' .
                    ' mp.Id AS IdMa,' .
                    ' mp.NamaMateri AS MateriPelajaran,' .
                    ' mp.Kategori AS MateriKategori,' .
                    ' mp.NamaMateri AS MateriMunaqosah,' .
                    ' al.NamaSurah,' .
                    ' al.WebLinkAyat AS AlquranLink'
            )
            ->join('tbl_munaqosah_juri j', 'j.IdJuri = tbl_munaqosah_nilai.IdJuri', 'left')
            ->join('tbl_kategori_materi km', 'km.IdKategoriMateri = tbl_munaqosah_nilai.IdKategoriMateri', 'left')
            ->join('tbl_materi_pelajaran mp', 'mp.IdMateri = tbl_munaqosah_nilai.IdMateri', 'left')
            ->join('tbl_munaqosah_materi mm', 'mm.IdMateri = tbl_munaqosah_nilai.IdMateri', 'left')
            ->join('tbl_munaqosah_alquran al', 'al.IdMateri = tbl_munaqosah_nilai.IdMateri', 'left')
            ->where('tbl_munaqosah_nilai.NoPeserta', $noPeserta)
            ->where('tbl_munaqosah_nilai.IdTahunAjaran', $resolvedTahun)
            ->where('tbl_munaqosah_nilai.TypeUjian', $resolvedType)
            ->orderBy('km.IdKategoriMateri', 'ASC')
            ->orderBy('tbl_munaqosah_nilai.IdJuri', 'ASC')
            ->orderBy('tbl_munaqosah_nilai.created_at', 'ASC')
            ->findAll();

        // Helper function untuk ekstrak dan normalisasi nomor juri
        $extractJuriNumber = function ($username) {
            if (empty($username)) return 0;
            $parts = explode('.', $username);
            $lastPart = end($parts);
            return is_numeric($lastPart) ? (int)$lastPart : 0;
        };

        $normalizeJuriNumber = function ($juriNumber, $maxJuri) {
            if ($juriNumber < 1 || $maxJuri < 1) {
                return 0;
            }
            return (($juriNumber - 1) % $maxJuri) + 1;
        };

        // Ambil daftar kategori kesalahan untuk formatting catatan
        $kategoriKesalahanRows = $this->db->table('tbl_munaqosah_kategori_kesalahan')
            ->select('IdKategoriKesalahan, NamaKategoriKesalahan, IdKategoriMateri')
            ->get()
            ->getResultArray();
        $kesalahanMap = [];
        foreach ($kategoriKesalahanRows as $kk) {
            $kesalahanMap[$kk['IdKategoriKesalahan']] = $kk['NamaKategoriKesalahan'];
        }

        $nilaiMap = [];
        foreach ($nilaiDetails as $detail) {
            $catId = $detail['IdKategoriMateri'];
            if (empty($catId)) {
                continue;
            }

            // Cek maxJuri untuk kategori ini
            $maxJuri = 2;
            foreach ($categories as $cat) {
                if ($cat['id'] === $catId) {
                    $maxJuri = isset($cat['maxJuri']) ? (int)$cat['maxJuri'] : 2;
                    break;
                }
            }

            // Ekstrak nomor juri dari username dan normalisasi
            $juriNumberAbsolute = $extractJuriNumber($detail['UsernameJuri'] ?? '');
            if ($juriNumberAbsolute < 1) {
                continue;
            }
            $juriNumber = $normalizeJuriNumber($juriNumberAbsolute, $maxJuri);
            if ($juriNumber < 1 || $juriNumber > $maxJuri) {
                continue;
            }

            if (!isset($nilaiMap[$catId])) {
                $nilaiMap[$catId] = [];
            }

            // Gunakan nomor juri sebagai key agar tidak duplikat per juri
            $nilaiMap[$catId][$juriNumber] = [
                'IdJuri' => $detail['IdJuri'],
                'UsernameJuri' => $detail['UsernameJuri'] ?? '-',
                'RoomId' => $detail['RoomId'] ?? null,
                'Nilai' => (float)$detail['Nilai'],
                'Catatan' => $detail['Catatan'] ?? '',
                'IdMa' => $detail['IdMa'] ?? null,
                'MateriNama' => $detail['MateriPelajaran'] ?? $detail['MateriMunaqosah'] ?? $detail['NamaSurah'] ?? null,
                'MateriLink' => $detail['AlquranLink'] ?? null,
                'UpdatedAt' => $detail['updated_at'] ?? $detail['created_at'] ?? null,
                'JuriNumber' => $juriNumber,
            ];
        }

        $categoryDetails = [];
        foreach ($categories as $cat) {
            $catId = $cat['id'];
            $scoresMap = $nilaiMap[$catId] ?? [];
            
            // Susun terurut berdasarkan nomor juri
            ksort($scoresMap);
            
            $juriScores = [];
            foreach ($scoresMap as $juriNum => $score) {
                $score['label'] = 'Juri ' . $juriNum;
                $juriScores[] = $score;
            }

            $categoryDetails[$catId] = [
                'category' => $cat,
                'average' => $rowData['averages'][$catId] ?? 0.0,
                'weighted' => $rowData['weighted'][$catId] ?? 0.0,
                'juri_scores' => $juriScores,
                'materi' => $materiMap[$catId] ?? [],
            ];
        }

        $threshold = $rowData['kelulusan_threshold'] ?? $this->getKelulusanThresholdForTpq($rowData['IdTpq'] ?? null);
        $totalWeighted = $rowData['total_weighted'] ?? 0.0;
        $difference = round($totalWeighted - $threshold, 2);
        $kelulusanMet = $rowData['kelulusan_met'] ?? ($totalWeighted >= $threshold);

        $peserta = [
            'NoPeserta' => $rowData['NoPeserta'],
            'NamaSantri' => $rowData['NamaSantri'],
            'NamaTpq' => $rowData['NamaTpq'],
            'IdTpq' => $rowData['IdTpq'],
            'IdSantri' => $rowData['IdSantri'] ?? ($primaryRow['IdSantri'] ?? null),
            'TypeUjian' => $rowData['TypeUjian'],
            'IdTahunAjaran' => $rowData['IdTahunAjaran'],
            'TotalWeighted' => $totalWeighted,
            'KelulusanThreshold' => $threshold,
            'KelulusanStatus' => $kelulusanMet ? 'Lulus' : 'Belum Lulus',
            'KelulusanMet' => $kelulusanMet,
            'KelulusanDifference' => $difference,
        ];

        $meta['bobot_source'] = $meta['bobot_source'] ?? $resolvedTahun;

        return [
            'success' => true,
            'data' => [
                'peserta' => $peserta,
                'categories' => $categories,
                'categoryDetails' => $categoryDetails,
                'meta' => $meta,
                'registrasi' => $registrasiRows,
                'nilai_details' => $nilaiDetails,
                'materi_details' => $materiRows,
                'kesalahanMap' => $kesalahanMap,
            ]
        ];
    }

    public function kelulusanPesertaUjian()
    {
        $noPeserta = $this->request->getGet('NoPeserta');
        $idTahunAjaran = $this->request->getGet('IdTahunAjaran');
        $typeUjian = $this->request->getGet('TypeUjian');
        $idTpqParam = $this->request->getGet('IdTpq');
        $idTpq = ($idTpqParam === null || $idTpqParam === '') ? null : (int)$idTpqParam;

        $result = $this->prepareKelulusanPesertaData($noPeserta ?? '', $idTahunAjaran, $typeUjian, $idTpq);

        if (!$result['success']) {
            return redirect()->to(base_url('backend/munaqosah/kelulusan'))
                ->with('error', $result['message'] ?? 'Data peserta tidak ditemukan');
        }

        $detail = $result['data'];

        $data = array_merge($detail, [
            'page_title' => 'Detail Kelulusan Peserta ' . ($detail['peserta']['NoPeserta'] ?? ''),
        ]);

        return view('backend/Munaqosah/kelulusanPesertaUjian', $data);
    }

    public function printKelulusanPesertaUjian($noPesertaParam = null, $idTahunAjaranParam = null, $typeUjianParam = null, $idTpqParam2 = null)
    {
        try {
            ini_set('memory_limit', '512M');
            set_time_limit(300);

            $noPeserta = $noPesertaParam ?? $this->request->getGet('NoPeserta') ?? ($_GET['NoPeserta'] ?? null);
            $idTahunAjaran = $idTahunAjaranParam ?? $this->request->getGet('IdTahunAjaran') ?? ($_GET['IdTahunAjaran'] ?? null);
            $typeUjian = $typeUjianParam ?? $this->request->getGet('TypeUjian') ?? ($_GET['TypeUjian'] ?? null);
            $idTpqParam = $idTpqParam2 ?? $this->request->getGet('IdTpq') ?? ($_GET['IdTpq'] ?? null);
            $idTpq = ($idTpqParam === null || $idTpqParam === '') ? null : (int)$idTpqParam;

            // Normalisasi TypeUjian untuk pengecekan
            $typeUjianNormalized = strtolower(trim($typeUjian ?? ''));
            if ($typeUjianNormalized === 'pramunaqsah' || $typeUjianNormalized === 'pra-munaqosah') {
                $typeUjianNormalized = 'pra-munaqosah';
            } else {
                $typeUjianNormalized = 'munaqosah';
            }

            // Jika TypeUjian adalah Munaqosah, ambil kop dari FKPQ
            $useFkpqData = false;
            $fkpqRow = null;
            if ($typeUjianNormalized === 'munaqosah') {
                $fkpqData = $this->fkpqModel->GetData();
                if (!empty($fkpqData) && !empty($fkpqData[0])) {
                    $fkpqRow = $fkpqData[0];
                    $useFkpqData = true;
                }
            }

            // Cache data TPQ agar tidak query berulang-ulang saat batch print
            $cachedTpqData = [];
            $buildStudentTpqData = function ($pIdTpq, $pIdSantri, $pTahunAjaran) use ($typeUjianNormalized, $useFkpqData, $fkpqRow, &$cachedTpqData) {
                $pIdTpq = (int)($pIdTpq ?? 0);
                if (!isset($cachedTpqData[$pIdTpq])) {
                    $tpqRaw = $this->helpFunction->getNamaTpqById($pIdTpq);
                    $tData = [];
                    if ($tpqRaw) {
                        $tData = [
                            'NamaTpq' => $tpqRaw['NamaTpq'] ?? '',
                            'AlamatTpq' => $tpqRaw['Alamat'] ?? '',
                            'NoTelp' => $tpqRaw['NoHp'] ?? '',
                            'Logo' => $tpqRaw['LogoLembaga'] ?? null,
                            'KopLembaga' => $tpqRaw['KopLembaga'] ?? '',
                            'KepalaSekolah' => $tpqRaw['KepalaSekolah'] ?? '',
                        ];
                    }

                    if ($typeUjianNormalized === 'munaqosah' && $useFkpqData && $fkpqRow) {
                        $tData['KopLembaga'] = $fkpqRow['KopLembaga'] ?? $tData['KopLembaga'] ?? '';
                        $tData['NamaTpq'] = $fkpqRow['NamaFkpq'] ?? $tData['NamaTpq'] ?? '';
                        $tData['KepalaSekolah'] = $fkpqRow['KetuaFkpq'] ?? $tData['KepalaSekolah'] ?? '';
                        $tData['KecamatanFkpq'] = $fkpqRow['Kecamatan'] ?? '';
                        $tData['KetuaFkpq'] = $fkpqRow['KetuaFkpq'] ?? '';
                        $tData['LembagaType'] = 'FKPQ';
                    } else {
                        $tData['LembagaType'] = 'TPQ';
                    }
                    $cachedTpqData[$pIdTpq] = $tData;
                }

                $tData = $cachedTpqData[$pIdTpq];

                // Jika bukan Munaqosah (Pra-Munaqosah), cek MDA
                if ($typeUjianNormalized !== 'munaqosah') {
                    $namaKelasSantri = null;
                    $santriDetail = $this->helpFunction->getDetailSantriByKelasSantri($pIdSantri, $pTahunAjaran, $pIdTpq);
                    if (!empty($santriDetail) && isset($santriDetail['NamaKelas'])) {
                        $namaKelasSantri = $santriDetail['NamaKelas'];
                    }

                    $useMdaData = false;
                    $mdaRow = null;
                    if (!empty($namaKelasSantri) && !empty($pIdTpq)) {
                        $mdaCheckResult = $this->helpFunction->checkMdaKelasMapping($pIdTpq, $namaKelasSantri);
                        $useMdaData = $mdaCheckResult['useMdaData'];
                        if ($useMdaData) {
                            $mdaData = $this->mdaModel->GetData($pIdTpq);
                            if (!empty($mdaData) && !empty($mdaData[0])) {
                                $mdaRow = $mdaData[0];
                                $tData['KopLembaga'] = $mdaRow['KopLembaga'] ?? $tData['KopLembaga'] ?? '';
                                $tData['NamaTpq'] = $mdaRow['NamaTpq'] ?? $tData['NamaTpq'] ?? '';
                                $tData['KepalaSekolah'] = $mdaRow['KepalaSekolah'] ?? $tData['KepalaSekolah'] ?? '';
                            }
                        }
                    }
                    $tData['LembagaType'] = $useMdaData && $mdaRow ? 'MDA' : 'TPQ';
                }

                return $tData;
            };

            $getStudentSignature = function ($pIdSantri, $pIdTahunAjaran, $pIdTpq) use ($typeUjianNormalized) {
                if (empty($pIdSantri) || empty($pIdTahunAjaran)) {
                    return null;
                }

                helper('signature');

                $isPra = ($typeUjianNormalized === 'pra-munaqosah');
                $jenisDokumen = $isPra ? 'Pra-Munaqosah' : 'Munaqosah';
                $signatureDataLabel = $isPra ? 'Kepala Lembaga' : 'Ketua FKPQ';

                // Cari signature yang sudah ada
                $existingQuery = $this->signatureModel
                    ->where('IdSantri', $pIdSantri)
                    ->where('IdTahunAjaran', $pIdTahunAjaran);

                if ($isPra) {
                    $existingQuery->whereIn('JenisDokumen', ['Pra-Munaqosah', 'Munaqosah'])
                                  ->whereIn('SignatureData', ['Kepala Lembaga', 'Kepala TPQ', 'Ketua MDTA']);
                } else {
                    $existingQuery->where('JenisDokumen', 'Munaqosah')
                                  ->where('SignatureData', 'Ketua FKPQ');
                }

                $existingSignature = $existingQuery->first();

                if ($existingSignature) {
                    $token = $existingSignature['Token'] ?? null;
                    $qrFileName = $existingSignature['QrCode'] ?? null;
                    $qrFile = !empty($qrFileName) ? (FCPATH . 'uploads/qr/' . $qrFileName) : null;

                    // Jika token ada tetapi file fisik di uploads/qr/ hilang, regenerasi SVG QR code
                    if (!empty($token) && ($qrFile === null || !file_exists($qrFile))) {
                        $qrCodeData = generateSignatureQRCode($token);
                        if ($qrCodeData && !empty($qrCodeData['filename'])) {
                            $existingSignature['QrCode'] = $qrCodeData['filename'];
                            $existingSignature['StatusValidasi'] = 'Valid';
                            $this->signatureModel->update($existingSignature['Id'], [
                                'QrCode' => $qrCodeData['filename'],
                                'StatusValidasi' => 'Valid'
                            ]);
                        }
                    } elseif (($existingSignature['StatusValidasi'] ?? '') !== 'Valid') {
                        $this->signatureModel->update($existingSignature['Id'], ['StatusValidasi' => 'Valid']);
                        $existingSignature['StatusValidasi'] = 'Valid';
                    }

                    return $existingSignature;
                }

                // Generate signature baru jika belum ada
                $token = generateUniqueSignatureToken($this->signatureModel);
                $qrCodeData = generateSignatureQRCode($token);

                if ($qrCodeData) {
                    $signatureData = [
                        'Token' => $token,
                        'IdSantri' => $pIdSantri,
                        'IdTahunAjaran' => $pIdTahunAjaran,
                        'IdTpq' => $pIdTpq,
                        'JenisDokumen' => $jenisDokumen,
                        'SignatureData' => $signatureDataLabel,
                        'QrCode' => $qrCodeData['filename'],
                        'StatusValidasi' => 'Valid',
                        'TanggalTtd' => date('Y-m-d H:i:s')
                    ];

                    $signatureId = $this->signatureModel->insert($signatureData);
                    if ($signatureId) {
                        return $this->signatureModel->find($signatureId);
                    }
                }
                return null;
            };

            $isAll = empty($noPeserta) || strtolower(trim($noPeserta)) === 'all' || strtolower(trim($noPeserta)) === 'semua';

            if ($isAll) {
                // Cetak untuk semua peserta sesuai filter
                $resolvedTahun = $idTahunAjaran ?: $this->helpFunction->getTahunAjaranSaatIni();
                $resolvedType = $typeUjianNormalized;
                $resolvedTpq = (int)($idTpq ?? 0);

                $dataset = $this->buildMonitoringDataset($resolvedTahun, $resolvedTpq, $resolvedType, true);

                if (!$dataset['success'] || empty($dataset['data']['rows'])) {
                    return redirect()->back()
                        ->with('error', 'Tidak ada data peserta untuk dicetak');
                }

                $items = [];
                foreach ($dataset['data']['rows'] as $r) {
                    $np = $r['NoPeserta'] ?? '';
                    if (empty($np)) {
                        continue;
                    }
                    $res = $this->prepareKelulusanPesertaData($np, $resolvedTahun, $resolvedType, $resolvedTpq);
                    if (!$res['success']) {
                        continue;
                    }
                    $sDetail = $res['data'];
                    $sPeserta = $sDetail['peserta'];
                    $sSantriId = $sPeserta['IdSantri'] ?? ($r['IdSantri'] ?? null);
                    $sTahun = $sPeserta['IdTahunAjaran'] ?? $resolvedTahun;
                    $sTpq = $sPeserta['IdTpq'] ?? ($r['IdTpq'] ?? null);

                    $sDetail['tpqData'] = $buildStudentTpqData($sTpq, $sSantriId, $sTahun);
                    $sigObj = $getStudentSignature($sSantriId, $sTahun, $sTpq);
                    $sDetail['signatureKetuaFkpq'] = $sigObj;
                    $sDetail['signatureKepalaLembaga'] = $sigObj;
                    $sDetail['signature'] = $sigObj;
                    $items[] = $sDetail;
                }

                if (empty($items)) {
                    return redirect()->back()
                        ->with('error', 'Tidak ada data nilai peserta yang valid untuk dicetak');
                }

                $viewData = [
                    'items' => $items,
                    'isMultiple' => true,
                    'generated_at' => date('Y-m-d H:i:s'),
                ];
                $filename = 'kelulusan_semua_peserta_' . ($resolvedTpq ? 'tpq_' . $resolvedTpq . '_' : '') . date('Ymd_His') . '.pdf';
            } else {
                // Cetak satu peserta
                $result = $this->prepareKelulusanPesertaData($noPeserta, $idTahunAjaran, $typeUjian, $idTpq);

                if (!$result['success']) {
                    return redirect()->back()
                        ->with('error', $result['message'] ?? 'Data peserta tidak ditemukan');
                }

                $detail = $result['data'];
                $pesertaData = $detail['peserta'];
                $detail['generated_at'] = date('Y-m-d H:i:s');
                $detail['tpqData'] = $buildStudentTpqData($pesertaData['IdTpq'] ?? null, $pesertaData['IdSantri'] ?? null, $idTahunAjaran);
                $sigObj = $getStudentSignature($pesertaData['IdSantri'] ?? null, $idTahunAjaran, $pesertaData['IdTpq'] ?? null);
                $detail['signatureKetuaFkpq'] = $sigObj;
                $detail['signatureKepalaLembaga'] = $sigObj;
                $detail['signature'] = $sigObj;

                $viewData = $detail;
                $filename = 'kelulusan_' . strtoupper($noPeserta) . '_' . date('Ymd_His') . '.pdf';
            }

            $html = view('backend/Munaqosah/printKelulusanPesertaUjian', $viewData);

            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('isRemoteEnabled', false);
            $options->set('defaultFont', 'Arial');
            $options->set('isFontSubsettingEnabled', true);

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            if (ob_get_length()) {
                ob_end_clean();
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            echo $dompdf->output();
            exit();
        } catch (\Throwable $e) {
            log_message('error', 'Error in printKelulusanPesertaUjian: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Gagal membuat PDF: ' . $e->getMessage());
        }
    }

    /**
     * Print surat keterangan kelulusan menggunakan template suratKelulusanUjianMunaqosah
     */
    public function printSuratKelulusanPesertaUjian()
    {
        try {
            $noPeserta = $this->request->getGet('NoPeserta');
            $idTahunAjaran = $this->request->getGet('IdTahunAjaran');
            $typeUjian = $this->request->getGet('TypeUjian');
            $idTpqParam = $this->request->getGet('IdTpq');
            $idTpq = ($idTpqParam === null || $idTpqParam === '') ? null : (int)$idTpqParam;

            $result = $this->prepareKelulusanPesertaData($noPeserta ?? '', $idTahunAjaran, $typeUjian, $idTpq);

            if (!$result['success']) {
                return redirect()->to(base_url('backend/munaqosah/kelulusan'))
                    ->with('error', $result['message'] ?? 'Data peserta tidak ditemukan');
            }

            $detail = $result['data'];
            $pesertaData = $detail['peserta'];
            $categoryDetails = $detail['categoryDetails'] ?? [];
            $meta = $detail['meta'] ?? [];

            // Ambil data TPQ untuk logo/kop
            $tpqRaw = $this->helpFunction->getNamaTpqById($pesertaData['IdTpq'] ?? null);

            // Map data TPQ sesuai dengan format yang digunakan template
            $tpqData = [];
            if ($tpqRaw) {
                $tpqData = [
                    'NamaTpq' => $tpqRaw['NamaTpq'] ?? '',
                    'AlamatTpq' => $tpqRaw['Alamat'] ?? '',
                    'NoTelp' => $tpqRaw['NoHp'] ?? '',
                    'Logo' => $tpqRaw['LogoLembaga'] ?? null,
                    'KopLembaga' => $tpqRaw['KopLembaga'] ?? '',
                    'KepalaSekolah' => $tpqRaw['KepalaSekolah'] ?? '',
                ];

                // Ambil nama kepala TPQ dari struktur lembaga
                $kepalaTpq = $this->helpFunction->getDataKepalaTpqStrukturLembaga(null, $pesertaData['IdTpq'] ?? null, null);
                if (!empty($kepalaTpq) && isset($kepalaTpq[0]->Nama)) {
                    $tpqData['NamaKepalaTpq'] = $kepalaTpq[0]->Nama;
                }
            }

            // Normalisasi TypeUjian untuk pengecekan
            $typeUjianNormalized = strtolower(trim($typeUjian ?? ''));
            if ($typeUjianNormalized === 'pramunaqsah' || $typeUjianNormalized === 'pra-munaqosah') {
                $typeUjianNormalized = 'pra-munaqosah';
            } else {
                $typeUjianNormalized = 'munaqosah';
            }

            // Jika TypeUjian adalah Munaqosah, ambil kop dari FKPQ
            $useFkpqData = false;
            $fkpqRow = null;
            $kopLembaga = $tpqData['KopLembaga'] ?? '';
            $namaLembaga = $tpqData['NamaTpq'] ?? '';
            $kepalaSekolah = $tpqData['KepalaSekolah'] ?? '';

            if ($typeUjianNormalized === 'munaqosah') {
                // Ambil data FKPQ (ambil yang pertama jika ada lebih dari satu)
                $fkpqData = $this->fkpqModel->GetData();
                if (!empty($fkpqData) && !empty($fkpqData[0])) {
                    $fkpqRow = $fkpqData[0];
                    $useFkpqData = true;
                    // Gunakan kop lembaga dari FKPQ jika ada
                    $kopLembaga = $fkpqRow['KopLembaga'] ?? $tpqData['KopLembaga'] ?? '';
                    $namaLembaga = $fkpqRow['NamaFkpq'] ?? $tpqData['NamaTpq'] ?? '';
                    $kepalaSekolah = $fkpqRow['KetuaFkpq'] ?? $tpqData['KepalaSekolah'] ?? '';
                    // Simpan data Kecamatan dan Ketua FKPQ untuk tanda tangan
                    $tpqData['KecamatanFkpq'] = $fkpqRow['Kecamatan'] ?? '';
                    $tpqData['KetuaFkpq'] = $fkpqRow['KetuaFkpq'] ?? '';
                }
            }

            // Jika bukan Munaqosah (Pra-Munaqosah), gunakan logic lama (MDA atau TPQ)
            if ($typeUjianNormalized !== 'munaqosah') {
                // Ambil nama kelas dari data santri untuk menentukan apakah menggunakan kop MDA atau TPQ
                $namaKelasSantri = null;
                $santriDetail = $this->helpFunction->getDetailSantriByKelasSantri(
                    $pesertaData['IdSantri'] ?? null,
                    $idTahunAjaran,
                    $pesertaData['IdTpq'] ?? null
                );

                if (!empty($santriDetail) && isset($santriDetail['NamaKelas'])) {
                    $namaKelasSantri = $santriDetail['NamaKelas'];
                }

                // Check apakah kelas sesuai dengan mapping MDA
                $useMdaData = false;
                $mdaRow = null;

                if (!empty($namaKelasSantri) && !empty($pesertaData['IdTpq'])) {
                    $mdaCheckResult = $this->helpFunction->checkMdaKelasMapping($pesertaData['IdTpq'], $namaKelasSantri);
                    $useMdaData = $mdaCheckResult['useMdaData'];

                    // Jika sesuai, ambil data MDA
                    if ($useMdaData) {
                        $mdaData = $this->mdaModel->GetData($pesertaData['IdTpq']);
                        if (!empty($mdaData) && !empty($mdaData[0])) {
                            $mdaRow = $mdaData[0];
                            // Gunakan kop lembaga dari MDA jika ada, fallback ke TPQ
                            $kopLembaga = $mdaRow['KopLembaga'] ?? $tpqData['KopLembaga'] ?? '';
                            $namaLembaga = $mdaRow['NamaTpq'] ?? $tpqData['NamaTpq'] ?? '';
                            $kepalaSekolah = $mdaRow['KepalaSekolah'] ?? $tpqData['KepalaSekolah'] ?? '';
                        }
                    }
                }

                // Tentukan data yang akan digunakan (MDA atau TPQ)
                $lembagaType = $useMdaData && $mdaRow ? 'MDA' : 'TPQ';
            } else {
                // Untuk Munaqosah, gunakan FKPQ
                $lembagaType = $useFkpqData && $fkpqRow ? 'FKPQ' : 'TPQ';
            }

            // Update tpqData dengan kop lembaga yang sesuai
            $tpqData['KopLembaga'] = $kopLembaga;
            $tpqData['NamaTpq'] = $namaLembaga;
            $tpqData['KepalaSekolah'] = $kepalaSekolah;
            $tpqData['LembagaType'] = $lembagaType;

            // Ambil nama kepala sesuai dengan lembaga type (FKPQ, MDA atau TPQ)
            if ($lembagaType === 'FKPQ' && !empty($kepalaSekolah)) {
                // Jika menggunakan FKPQ, gunakan KetuaFkpq dari FKPQ
                $tpqData['NamaKepalaTpq'] = $kepalaSekolah;
            } elseif ($lembagaType === 'MDA' && !empty($kepalaSekolah)) {
                // Jika menggunakan MDA, gunakan KepalaSekolah dari MDA
                $tpqData['NamaKepalaTpq'] = $kepalaSekolah;
            } else {
                // Jika menggunakan TPQ, ambil dari struktur lembaga
                if (empty($tpqData['NamaKepalaTpq'])) {
                    $kepalaTpq = $this->helpFunction->getDataKepalaTpqStrukturLembaga(null, $pesertaData['IdTpq'] ?? null, null);
                    if (!empty($kepalaTpq) && isset($kepalaTpq[0]->Nama)) {
                        $tpqData['NamaKepalaTpq'] = $kepalaTpq[0]->Nama;
                    } elseif (!empty($kepalaSekolah)) {
                        $tpqData['NamaKepalaTpq'] = $kepalaSekolah;
                    }
                }
            }

            // Generate signature untuk Ketua FKPQ jika TypeUjian adalah Munaqosah
            $signatureKetuaFkpq = null;
            if ($typeUjianNormalized === 'munaqosah' && !empty($pesertaData['IdSantri']) && !empty($idTahunAjaran)) {
                // Cek apakah signature sudah ada
                $existingSignature = $this->signatureModel->where([
                    'IdSantri' => $pesertaData['IdSantri'],
                    'IdTahunAjaran' => $idTahunAjaran,
                    'JenisDokumen' => 'Munaqosah',
                    'SignatureData' => 'Ketua FKPQ',
                    'StatusValidasi' => 'Valid'
                ])->first();

                if ($existingSignature) {
                    // Gunakan signature yang sudah ada
                    $signatureKetuaFkpq = $existingSignature;
                } else {
                    // Generate signature baru
                    helper('signature');
                    $token = generateUniqueSignatureToken($this->signatureModel);
                    $qrCodeData = generateSignatureQRCode($token);

                    if ($qrCodeData) {
                        // Simpan signature ke database
                        // Untuk Munaqosah, IdKelas, Semester, dan IdGuru tidak relevan, jadi tidak disertakan
                        $signatureData = [
                            'Token' => $token,
                            'IdSantri' => $pesertaData['IdSantri'],
                            'IdTahunAjaran' => $idTahunAjaran,
                            'IdTpq' => $pesertaData['IdTpq'] ?? null,
                            'JenisDokumen' => 'Munaqosah',
                            'SignatureData' => 'Ketua FKPQ',
                            'QrCode' => $qrCodeData['filename'],
                            'StatusValidasi' => 'Valid',
                            'TanggalTtd' => date('Y-m-d H:i:s')
                        ];

                        $signatureId = $this->signatureModel->insert($signatureData);
                        if ($signatureId) {
                            $signatureKetuaFkpq = $this->signatureModel->find($signatureId);
                        }
                    }
                }
            }

            $data = [
                'peserta' => $pesertaData,
                'categoryDetails' => $categoryDetails,
                'meta' => $meta,
                'tpqData' => $tpqData,
                'signatureKetuaFkpq' => $signatureKetuaFkpq,
                'generated_at' => date('Y-m-d')
            ];

            // Generate PDF
            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isRemoteEnabled', true);
            $options->set('isPhpEnabled', true);

            $dompdf = new \Dompdf\Dompdf($options);
            $html = view('frontend/munaqosah/suratKelulusanUjianMunaqosah', $data);

            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $filename = 'Surat_Kelulusan_' . str_replace(' ', '_', $pesertaData['NamaSantri'] ?? 'peserta') . '_' . date('Ymd_His') . '.pdf';

            if (ob_get_length()) {
                ob_end_clean();
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            echo $dompdf->output();
            exit();
        } catch (\Throwable $e) {
            log_message('error', 'Error in printSuratKelulusanPesertaUjian: ' . $e->getMessage());
            return redirect()->to(base_url('backend/munaqosah/kelulusan'))
                ->with('error', 'Gagal membuat surat keterangan kelulusan: ' . $e->getMessage());
        }
    }

    // ==================== KATEGORI KESALAHAN ====================

    /**
     * Display list kategori kesalahan
     */
    public function listKategoriKesalahan()
    {
        $data = [
            'page_title' => 'Data Kategori Kesalahan Munaqosah'
        ];
        return view('backend/Munaqosah/listKategoriKesalahan', $data);
    }

    /**
     * Get all kategori kesalahan
     */
    public function getKategoriKesalahan()
    {
        try {
            $kesalahan = $this->munaqosahKategoriKesalahanModel
                ->select('tbl_munaqosah_kategori_kesalahan.*, tbl_kategori_materi.NamaKategoriMateri')
                ->join('tbl_kategori_materi', 'tbl_kategori_materi.IdKategoriMateri = tbl_munaqosah_kategori_kesalahan.IdKategoriMateri', 'left')
                ->orderBy('tbl_munaqosah_kategori_kesalahan.IdKategoriKesalahan', 'ASC')
                ->findAll();

            return $this->response->setJSON([
                'success' => true,
                'data' => $kesalahan
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengambil data: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Save kategori kesalahan
     */
    public function saveKategoriKesalahan()
    {
        try {
            $rules = [
                'IdKategoriKesalahan' => 'required|max_length[50]|is_unique[tbl_munaqosah_kategori_kesalahan.IdKategoriKesalahan]',
                'IdKategoriMateri' => 'required',
                'NamaKategoriKesalahan' => 'required|max_length[255]',
                'NilaiMin' => 'required|integer|greater_than_equal_to[40]|less_than[99]',
                'NilaiMax' => 'required|integer|greater_than[40]|less_than_equal_to[99]',
                'Status' => 'required|in_list[Aktif,Tidak Aktif]'
            ];

            if (!$this->validate($rules)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $this->validator->getErrors()
                ]);
            }

            $nilaiMin = (int) $this->request->getPost('NilaiMin');
            $nilaiMax = (int) $this->request->getPost('NilaiMax');

            // Validasi tambahan: min harus lebih kecil dari max
            if ($nilaiMin >= $nilaiMax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Nilai minimum harus lebih kecil dari nilai maximum'
                ]);
            }

            $data = [
                'IdKategoriKesalahan' => strtoupper($this->request->getPost('IdKategoriKesalahan')),
                'IdKategoriMateri' => $this->request->getPost('IdKategoriMateri'),
                'NamaKategoriKesalahan' => $this->request->getPost('NamaKategoriKesalahan'),
                'NilaiMin' => $nilaiMin,
                'NilaiMax' => $nilaiMax,
                'Status' => $this->request->getPost('Status')
            ];

            if ($this->munaqosahKategoriKesalahanModel->save($data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data kategori kesalahan berhasil disimpan'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan data',
                    'errors' => $this->munaqosahKategoriKesalahanModel->errors()
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update kategori kesalahan
     */
    public function updateKategoriKesalahan($id)
    {
        try {
            $rules = [
                'IdKategoriMateri' => 'required',
                'NamaKategoriKesalahan' => 'required|max_length[255]',
                'NilaiMin' => 'required|integer|greater_than_equal_to[40]|less_than[99]',
                'NilaiMax' => 'required|integer|greater_than[40]|less_than_equal_to[99]',
                'Status' => 'required|in_list[Aktif,Tidak Aktif]'
            ];

            if (!$this->validate($rules)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $this->validator->getErrors()
                ]);
            }

            $nilaiMin = (int) $this->request->getPost('NilaiMin');
            $nilaiMax = (int) $this->request->getPost('NilaiMax');

            // Validasi tambahan: min harus lebih kecil dari max
            if ($nilaiMin >= $nilaiMax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Nilai minimum harus lebih kecil dari nilai maximum'
                ]);
            }

            $data = [
                'IdKategoriMateri' => $this->request->getPost('IdKategoriMateri'),
                'NamaKategoriKesalahan' => $this->request->getPost('NamaKategoriKesalahan'),
                'NilaiMin' => $nilaiMin,
                'NilaiMax' => $nilaiMax,
                'Status' => $this->request->getPost('Status')
            ];

            if ($this->munaqosahKategoriKesalahanModel->update($id, $data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data kategori kesalahan berhasil diupdate'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal mengupdate data',
                    'errors' => $this->munaqosahKategoriKesalahanModel->errors()
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Delete kategori kesalahan
     */
    public function deleteKategoriKesalahan($id)
    {
        try {
            if ($this->munaqosahKategoriKesalahanModel->delete($id)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data kategori kesalahan berhasil dihapus'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menghapus data'
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Save kategori kesalahan group (multiple items - new)
     */
    public function saveKategoriKesalahanGroup()
    {
        try {
            $json = $this->request->getJSON(true);

            if (!$json) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data tidak valid'
                ]);
            }

            // Validasi shared fields
            $rules = [
                'IdKategoriMateri' => 'required',
                'NilaiMin' => 'required|integer|greater_than_equal_to[40]|less_than[99]',
                'NilaiMax' => 'required|integer|greater_than[40]|less_than_equal_to[99]',
                'items' => 'required'
            ];

            if (!$this->validate($rules)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $this->validator->getErrors()
                ]);
            }

            $idKategoriMateri = $json['IdKategoriMateri'];
            $nilaiMin = (int) $json['NilaiMin'];
            $nilaiMax = (int) $json['NilaiMax'];
            $items = $json['items'];

            // Validasi min < max
            if ($nilaiMin >= $nilaiMax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Nilai minimum harus lebih kecil dari nilai maximum'
                ]);
            }

            if (empty($items) || !is_array($items)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Items tidak boleh kosong'
                ]);
            }

            $db = \Config\Database::connect();
            $db->transStart();

            $created = 0;
            $errors = [];
            $usedIds = []; // Track ID yang sudah digunakan dalam batch ini

            // Process items
            foreach ($items as $item) {
                $idKesalahan = trim($item['IdKategoriKesalahan'] ?? '');
                $nama = trim($item['NamaKategoriKesalahan'] ?? '');
                $status = $item['Status'] ?? 'Aktif';

                // Validasi nama
                if (empty($nama)) {
                    $errors[] = 'Nama kategori kesalahan tidak boleh kosong';
                    continue;
                }

                // Generate ID jika kosong ATAU jika ID sudah digunakan dalam batch ini
                if (empty($idKesalahan) || in_array(strtoupper($idKesalahan), $usedIds)) {
                    // Generate ID baru yang belum digunakan
                    do {
                        $idKesalahan = $this->generateNextIdKategoriKesalahan(true);
                    } while (in_array(strtoupper($idKesalahan), $usedIds));
                }

                // Check if ID already exists in database
                $exists = $this->munaqosahKategoriKesalahanModel
                    ->where('IdKategoriKesalahan', strtoupper($idKesalahan))
                    ->first();

                if ($exists) {
                    // Jika ID sudah ada di DB, generate ID baru yang belum digunakan
                    do {
                        $idKesalahan = $this->generateNextIdKategoriKesalahan(true);
                    } while (
                        $this->munaqosahKategoriKesalahanModel
                        ->where('IdKategoriKesalahan', strtoupper($idKesalahan))
                        ->first() || in_array(strtoupper($idKesalahan), $usedIds)
                    );
                }

                // Tandai ID sebagai sudah digunakan
                $usedIds[] = strtoupper($idKesalahan);

                // Create new item
                $data = [
                    'IdKategoriKesalahan' => strtoupper($idKesalahan),
                    'IdKategoriMateri' => $idKategoriMateri,
                    'NamaKategoriKesalahan' => $nama,
                    'NilaiMin' => $nilaiMin,
                    'NilaiMax' => $nilaiMax,
                    'Status' => $status
                ];

                if ($this->munaqosahKategoriKesalahanModel->insert($data)) {
                    $created++;
                } else {
                    $errors[] = 'Gagal menyimpan ' . strtoupper($idKesalahan);
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false || !empty($errors)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat menyimpan data',
                    'errors' => $errors
                ]);
            }

            $message = 'Data berhasil disimpan. ';
            $message .= 'Ditambahkan: ' . $created . ' item';

            return $this->response->setJSON([
                'success' => true,
                'message' => $message
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update kategori kesalahan group (multiple items)
     */
    public function updateKategoriKesalahanGroup()
    {
        try {
            $json = $this->request->getJSON(true);

            if (!$json) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data tidak valid'
                ]);
            }

            // Validasi shared fields
            $rules = [
                'IdKategoriMateri' => 'required',
                'NilaiMin' => 'required|integer|greater_than_equal_to[40]|less_than[99]',
                'NilaiMax' => 'required|integer|greater_than[40]|less_than_equal_to[99]',
                'items' => 'required'
            ];

            if (!$this->validate($rules)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $this->validator->getErrors()
                ]);
            }

            $idKategoriMateri = $json['IdKategoriMateri'];
            $nilaiMin = (int) $json['NilaiMin'];
            $nilaiMax = (int) $json['NilaiMax'];
            $items = $json['items'];

            // Validasi min < max
            if ($nilaiMin >= $nilaiMax) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Nilai minimum harus lebih kecil dari nilai maximum'
                ]);
            }

            if (empty($items) || !is_array($items)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Items tidak boleh kosong'
                ]);
            }

            $db = \Config\Database::connect();
            $db->transStart();

            $updated = 0;
            $created = 0;
            $deleted = 0;
            $errors = [];
            $usedIds = []; // Track ID yang sudah digunakan dalam batch ini

            // Get existing items for this group (to identify deleted items)
            $existingItems = $this->munaqosahKategoriKesalahanModel
                ->where('IdKategoriMateri', $idKategoriMateri)
                ->where('NilaiMin', $nilaiMin)
                ->where('NilaiMax', $nilaiMax)
                ->findAll();

            $existingIds = array_column($existingItems, 'id');
            $processedIds = [];

            // Process items
            foreach ($items as $item) {
                $itemId = $item['id'] ?? null;
                $idKesalahan = trim($item['IdKategoriKesalahan'] ?? '');
                $nama = trim($item['NamaKategoriKesalahan'] ?? '');
                $status = $item['Status'] ?? 'Aktif';

                // Validasi nama (ID akan di-generate jika kosong untuk item baru)
                if (empty($nama)) {
                    $errors[] = 'Nama kategori kesalahan tidak boleh kosong';
                    continue;
                }

                // Untuk item existing, ID harus ada
                if ($itemId !== 'new' && !empty($itemId) && empty($idKesalahan)) {
                    $errors[] = 'ID kategori kesalahan tidak boleh kosong untuk item existing';
                    continue;
                }

                if ($itemId === 'new' || empty($itemId)) {
                    // Generate ID jika kosong ATAU jika ID sudah digunakan dalam batch ini
                    if (empty($idKesalahan) || in_array(strtoupper($idKesalahan), $usedIds)) {
                        // Generate ID baru yang belum digunakan
                        do {
                            $idKesalahan = $this->generateNextIdKategoriKesalahan(true);
                        } while (in_array(strtoupper($idKesalahan), $usedIds));
                    }

                    // Check if ID already exists in database
                    $exists = $this->munaqosahKategoriKesalahanModel
                        ->where('IdKategoriKesalahan', strtoupper($idKesalahan))
                        ->first();

                    if ($exists) {
                        // Jika ID sudah ada di DB, generate ID baru yang belum digunakan
                        do {
                            $idKesalahan = $this->generateNextIdKategoriKesalahan(true);
                        } while (
                            $this->munaqosahKategoriKesalahanModel
                            ->where('IdKategoriKesalahan', strtoupper($idKesalahan))
                            ->first() || in_array(strtoupper($idKesalahan), $usedIds)
                        );
                    }

                    // Tandai ID sebagai sudah digunakan
                    $usedIds[] = strtoupper($idKesalahan);

                    // Create new item
                    $data = [
                        'IdKategoriKesalahan' => strtoupper($idKesalahan),
                        'IdKategoriMateri' => $idKategoriMateri,
                        'NamaKategoriKesalahan' => $nama,
                        'NilaiMin' => $nilaiMin,
                        'NilaiMax' => $nilaiMax,
                        'Status' => $status
                    ];

                    if ($this->munaqosahKategoriKesalahanModel->insert($data)) {
                        $created++;
                    } else {
                        $errors[] = 'Gagal menyimpan ' . strtoupper($idKesalahan);
                    }
                } else {
                    // Update existing item
                    $processedIds[] = $itemId;

                    // Tandai ID existing sebagai sudah digunakan (jika ada)
                    if (!empty($idKesalahan)) {
                        $usedIds[] = strtoupper($idKesalahan);
                    }

                    $data = [
                        'IdKategoriMateri' => $idKategoriMateri,
                        'NamaKategoriKesalahan' => $nama,
                        'NilaiMin' => $nilaiMin,
                        'NilaiMax' => $nilaiMax,
                        'Status' => $status
                    ];

                    if ($this->munaqosahKategoriKesalahanModel->update($itemId, $data)) {
                        $updated++;
                    } else {
                        $errors[] = 'Gagal mengupdate ID ' . $itemId;
                    }
                }
            }

            // Delete items that are not in the processed list
            $deletedIds = array_diff($existingIds, $processedIds);
            foreach ($deletedIds as $deleteId) {
                if ($this->munaqosahKategoriKesalahanModel->delete($deleteId)) {
                    $deleted++;
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false || !empty($errors)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat menyimpan data',
                    'errors' => $errors
                ]);
            }

            $message = 'Data berhasil disimpan. ';
            $message .= 'Diupdate: ' . $updated . ', ';
            $message .= 'Ditambahkan: ' . $created . ', ';
            $message .= 'Dihapus: ' . $deleted;

            return $this->response->setJSON([
                'success' => true,
                'message' => $message
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Generate next ID Kategori Kesalahan dengan thread-safe (menggunakan database lock)
     * @param bool $inTransaction Apakah sudah dalam transaction
     * @return string
     */
    private function generateNextIdKategoriKesalahan($inTransaction = false)
    {
        $db = \Config\Database::connect();

        // Jika belum dalam transaction, mulai transaction baru
        if (!$inTransaction) {
            $db->transStart();
        }

        try {
            // Gunakan query langsung dengan FOR UPDATE untuk lock row
            // Ini akan mencegah race condition saat multiple user input bersamaan
            // FOR UPDATE hanya bekerja dalam transaction
            $query = $db->query("
                SELECT IdKategoriKesalahan 
                FROM tbl_munaqosah_kategori_kesalahan 
                ORDER BY IdKategoriKesalahan DESC 
                LIMIT 1 
                FOR UPDATE
            ");

            $lastId = $query->getRowArray();

            if ($lastId) {
                $currentId = $lastId['IdKategoriKesalahan'];

                // Cek format ID (bisa berupa angka saja atau kombinasi huruf+angka)
                // Contoh: KK001, KK002, atau 001, 002
                if (preg_match('/([A-Za-z]*)(\d+)/', $currentId, $matches)) {
                    $prefix = $matches[1] ?? 'KK';  // Bagian huruf (default: KK)
                    $number = intval($matches[2]);  // Bagian angka

                    // Tambah 1 ke angka dan format dengan leading zero
                    $nextNumber = str_pad($number + 1, strlen($matches[2]), '0', STR_PAD_LEFT);
                    $nextId = $prefix . $nextNumber;
                } else {
                    // Jika format tidak sesuai, coba sebagai angka saja
                    if (is_numeric($currentId)) {
                        $nextId = str_pad(intval($currentId) + 1, strlen($currentId), '0', STR_PAD_LEFT);
                    } else {
                        // Default: KK001
                        $nextId = 'KK001';
                    }
                }
            } else {
                // Jika belum ada data, mulai dari KK001
                $nextId = 'KK001';
            }

            // Cek apakah ID sudah ada (untuk memastikan tidak duplikat)
            // Ini penting untuk handle race condition
            $builder = $db->table('tbl_munaqosah_kategori_kesalahan');
            $exists = $builder
                ->where('IdKategoriKesalahan', $nextId)
                ->countAllResults();

            // Jika ID sudah ada, cari ID berikutnya yang belum terpakai
            if ($exists > 0) {
                $counter = 1;
                do {
                    if (preg_match('/([A-Za-z]*)(\d+)/', $nextId, $matches)) {
                        $prefix = $matches[1] ?? 'KK';
                        $number = intval($matches[2]) + $counter;
                        $nextNumber = str_pad($number, strlen($matches[2]), '0', STR_PAD_LEFT);
                        $nextId = $prefix . $nextNumber;
                    } else {
                        $nextId = str_pad(intval($nextId) + $counter, strlen($nextId), '0', STR_PAD_LEFT);
                    }
                    $exists = $builder
                        ->where('IdKategoriKesalahan', $nextId)
                        ->countAllResults();
                    $counter++;
                } while ($exists > 0 && $counter < 1000); // Max 1000 retry
            }

            // Jika kita yang mulai transaction, selesaikan
            if (!$inTransaction) {
                $db->transComplete();
            }

            return strtoupper($nextId);
        } catch (\Exception $e) {
            // Jika kita yang mulai transaction, rollback
            if (!$inTransaction) {
                $db->transRollback();
            }
            // Fallback: return default ID
            return 'KK001';
        }
    }

    /**
     * Get next ID Kategori Kesalahan (auto generate) - untuk AJAX call
     */
    public function getNextIdKategoriKesalahan()
    {
        try {
            $nextId = $this->generateNextIdKategoriKesalahan();

            return $this->response->setJSON([
                'success' => true,
                'nextId' => $nextId
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get error categories by kategori materi for input nilai juri
     */
    public function getErrorCategoriesByKategori()
    {
        try {
            $kategori = $this->request->getGet('kategori');

            if (!$kategori) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Parameter kategori harus diisi'
                ]);
            }

            $kesalahan = $this->munaqosahKategoriKesalahanModel
                ->select('tbl_munaqosah_kategori_kesalahan.*')
                ->join('tbl_kategori_materi', 'tbl_kategori_materi.IdKategoriMateri = tbl_munaqosah_kategori_kesalahan.IdKategoriMateri', 'left')
                ->where('tbl_kategori_materi.NamaKategoriMateri', $kategori)
                ->where('tbl_munaqosah_kategori_kesalahan.Status', 'Aktif')
                ->orderBy('tbl_munaqosah_kategori_kesalahan.IdKategoriKesalahan', 'ASC')
                ->findAll();

            return $this->response->setJSON([
                'success' => true,
                'data' => $kesalahan
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengambil data: ' . $e->getMessage()
            ]);
        }
    }

    // ==================== KONFIGURASI MUNAQOSAH ====================

    /**
     * Display list konfigurasi munaqosah
     */
    public function listKonfigurasiMunaqosah()
    {
        // Ambil IdTpq dari session
        $idTpq = session()->get('IdTpq');

        // Get configuration data based on IdTpq
        // If IdTpq exists and not 0, show default template + IdTpq data
        // If IdTpq = 0 or null (admin), show all
        $konfigurasi = $this->munaqosahKonfigurasiModel->getByTpq($idTpq);

        // Get list TPQ untuk dropdown
        $listTpq = $this->helpFunction->getDataTpq(false); // false = ambil semua TPQ

        $data = [
            'page_title' => 'Konfigurasi Munaqosah',
            'konfigurasi' => $konfigurasi,
            'idTpq' => $idTpq,
            'listTpq' => $listTpq
        ];

        return view('backend/Munaqosah/listKonfigurasiMunaqosah', $data);
    }

    /**
     * Save konfigurasi munaqosah
     */
    public function saveKonfigurasi()
    {
        try {
            $rules = [
                'IdTpq' => 'required',
                'SettingKey' => 'required|min_length[3]',
                'SettingValue' => 'required',
                'SettingType' => 'required|in_list[number,text,boolean,json]',
                'Description' => 'permit_empty'
            ];

            if (!$this->validate($rules)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $this->validator->getErrors()
                ]);
            }

            // Check if combination IdTpq + SettingKey already exists
            $existing = $this->munaqosahKonfigurasiModel
                ->where('IdTpq', $this->request->getPost('IdTpq'))
                ->where('SettingKey', $this->request->getPost('SettingKey'))
                ->first();

            if ($existing) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Konfigurasi dengan IdTpq dan SettingKey tersebut sudah ada',
                    'duplicate' => true
                ]);
            }

            $data = [
                'IdTpq' => $this->request->getPost('IdTpq'),
                'SettingKey' => $this->request->getPost('SettingKey'),
                'SettingValue' => $this->request->getPost('SettingValue'),
                'SettingType' => $this->request->getPost('SettingType'),
                'Description' => $this->request->getPost('Description') ?? ''
            ];

            if ($this->munaqosahKonfigurasiModel->save($data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data konfigurasi berhasil disimpan'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan data',
                    'errors' => $this->munaqosahKonfigurasiModel->errors()
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Error in saveKonfigurasi: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update konfigurasi munaqosah
     */
    public function updateKonfigurasi($id)
    {
        try {
            // Check if record exists
            $existing = $this->munaqosahKonfigurasiModel->find($id);
            if (!$existing) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data konfigurasi tidak ditemukan'
                ]);
            }

            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = ($sessionIdTpq === '0' || $sessionIdTpq === 0 || empty($sessionIdTpq));

            $rules = [
                'SettingKey' => $isAdmin ? 'required|min_length[3]' : 'required',
                'SettingValue' => 'required',
                'SettingType' => 'required|in_list[number,text,boolean,json]',
                'Description' => 'permit_empty'
            ];

            if (!$this->validate($rules)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $this->validator->getErrors()
                ]);
            }

            $newSettingKey = $this->request->getPost('SettingKey');
            $settingValue = $this->request->getPost('SettingValue');
            $settingType = $this->request->getPost('SettingType');
            $description = $this->request->getPost('Description') ?? '';

            if (!$isAdmin && $newSettingKey !== $existing['SettingKey']) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Anda tidak memiliki izin untuk mengubah Setting Key'
                ]);
            }

            if ($isAdmin && $newSettingKey !== $existing['SettingKey']) {
                $duplicate = $this->munaqosahKonfigurasiModel
                    ->where('IdTpq', $existing['IdTpq'])
                    ->where('SettingKey', $newSettingKey)
                    ->where('id !=', $id)
                    ->first();

                if ($duplicate) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Setting Key tersebut sudah digunakan untuk ID TPQ yang sama'
                    ]);
                }
            }

            if (!$isAdmin && $settingType !== $existing['SettingType']) {
                $settingType = $existing['SettingType'];
            }

            $data = [
                'SettingValue' => $settingValue,
                'SettingType' => $settingType,
                'Description' => $description
            ];

            if ($isAdmin) {
                $data['SettingKey'] = $newSettingKey;
            }

            if ($this->munaqosahKonfigurasiModel->update($id, $data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data konfigurasi berhasil diupdate'
                ]);
            }

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengupdate data',
                'errors' => $this->munaqosahKonfigurasiModel->errors()
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in updateKonfigurasi: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Duplicate konfigurasi munaqosah
     */
    public function duplicateKonfigurasi()
    {
        try {
            $sourceId = $this->request->getPost('source_id');
            $targetIdTpq = $this->request->getPost('IdTpq');
            $requestedSettingKey = $this->request->getPost('SettingKey');
            $settingValue = $this->request->getPost('SettingValue');
            $description = $this->request->getPost('Description') ?? '';

            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = ($sessionIdTpq === '0' || $sessionIdTpq === 0 || empty($sessionIdTpq));

            // Validate input
            if (empty($sourceId)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Source ID tidak boleh kosong'
                ]);
            }

            if (empty($targetIdTpq)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'ID TPQ tujuan harus diisi'
                ]);
            }

            // Prevent duplicating to 'default'
            if ($targetIdTpq === 'default') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tidak dapat menduplikasi ke "default". Gunakan ID TPQ lain atau "0" untuk admin.'
                ]);
            }

            // Get source configuration
            $source = $this->munaqosahKonfigurasiModel->find($sourceId);
            if (!$source) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data konfigurasi sumber tidak ditemukan'
                ]);
            }

            // Verify source is from 'default'
            if ($source['IdTpq'] !== 'default') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Hanya konfigurasi dengan IdTpq = "default" yang dapat diduplikasi'
                ]);
            }

            if (!$isAdmin && $requestedSettingKey !== $source['SettingKey']) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Anda tidak memiliki izin untuk mengubah Setting Key'
                ]);
            }

            $requestedSettingKey = $requestedSettingKey ?: $source['SettingKey'];

            if ($isAdmin) {
                $requestedSettingKey = trim($requestedSettingKey);
                if ($requestedSettingKey === '') {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Setting Key tidak boleh kosong'
                    ]);
                }
            } else {
                $requestedSettingKey = $source['SettingKey'];
            }

            // Check if configuration already exists for target IdTpq + SettingKey
            $existing = $this->munaqosahKonfigurasiModel
                ->where('IdTpq', $targetIdTpq)
                ->where('SettingKey', $requestedSettingKey)
                ->first();

            if ($existing) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Konfigurasi dengan IdTpq "' . $targetIdTpq . '" dan SettingKey "' . $requestedSettingKey . '" sudah ada. Silakan edit konfigurasi yang sudah ada.',
                    'duplicate' => true,
                    'existing_id' => $existing['id']
                ]);
            }

            // Create new configuration
            // Use SettingType from source (cannot be changed)
            // Use SettingValue from form if provided, otherwise use source value
            $data = [
                'IdTpq' => $targetIdTpq,
                'SettingKey' => $requestedSettingKey,
                'SettingValue' => !empty($settingValue) ? $settingValue : $source['SettingValue'],
                'SettingType' => $source['SettingType'],
                'Description' => !empty($description) ? $description : $source['Description']
            ];

            if ($this->munaqosahKonfigurasiModel->save($data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Konfigurasi berhasil diduplikasi ke IdTpq "' . $targetIdTpq . '"'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menduplikasi data',
                    'errors' => $this->munaqosahKonfigurasiModel->errors()
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Error in duplicateKonfigurasi: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Delete konfigurasi munaqosah
     */
    public function deleteKonfigurasi($id)
    {
        try {
            // Check if record exists
            $existing = $this->munaqosahKonfigurasiModel->find($id);
            if (!$existing) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data konfigurasi tidak ditemukan'
                ]);
            }

            // Prevent deletion of default template (optional - can be removed if needed)
            // if ($existing['IdTpq'] === 'default') {
            //     return $this->response->setJSON([
            //         'success' => false,
            //         'message' => 'Tidak dapat menghapus konfigurasi default template'
            //     ]);
            // }

            if ($this->munaqosahKonfigurasiModel->delete($id)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data konfigurasi berhasil dihapus'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menghapus data'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Error in deleteKonfigurasi: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    private function getRoomIdRange($idTpq)
    {
        $configId = $idTpq;

        if ($configId === null || $configId === '') {
            $configId = 'default';
        }

        $configId = (string)$configId;

        $roomIdMin = $this->munaqosahKonfigurasiModel->getSetting($configId, 'RoomIdMin');
        $roomIdMax = $this->munaqosahKonfigurasiModel->getSetting($configId, 'RoomIdMax');

        $roomIdMin = $roomIdMin !== null ? (int)$roomIdMin : 1;
        $roomIdMax = $roomIdMax !== null ? (int)$roomIdMax : 10;

        if ($roomIdMin < 0) {
            $roomIdMin = 0;
        }

        if ($roomIdMax < $roomIdMin) {
            $roomIdMax = $roomIdMin;
        }

        $rooms = [];
        for ($i = $roomIdMin; $i <= $roomIdMax; $i++) {
            $rooms[] = sprintf('ROOM-%02d', $i);
        }

        return [
            'rooms' => $rooms,
            'min' => $roomIdMin,
            'max' => $roomIdMax,
        ];
    }

    // ==================== JADWAL PESERTA UJIAN ====================

    public function jadwalPesertaUjian()
    {
        helper('munaqosah');

        $helpFunctionModel = new \App\Models\HelpFunctionModel();
        $currentTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

        $idTpq = session()->get('IdTpq');

        // Cek apakah user adalah Panitia
        $isPanitia = in_groups('Panitia');
        $isPanitiaTpq = false;

        // Jika user adalah Panitia, ambil IdTpq dari username
        if ($isPanitia) {
            $usernamePanitia = user()->username;
            $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

            // Jika panitia memiliki IdTpq (bukan 0), maka hanya melihat TPQ mereka
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                $idTpq = $idTpqPanitia;
                $isPanitiaTpq = true;
            }
        }

        // Cek apakah user adalah Operator
        $isOperator = in_groups('Operator');
        $isOperatorTpq = false;

        // Jika user adalah Operator, ambil IdTpq dari session
        if ($isOperator) {
            // Operator hanya melihat TPQ mereka sendiri
            if ($idTpq && $idTpq != 0) {
                $isOperatorTpq = true;
            }
        }

        $dataTpq = $this->helpFunction->getDataTpq($idTpq);
        $isAdmin = empty($idTpq) || $idTpq == 0;

        // Get TPQ data dari peserta yang terdaftar, grouped by IdTpq
        $tpqFromPeserta = $this->pesertaMunaqosahModel->getTpqFromPeserta(
            $currentTahunAjaran,
            $isAdmin ? null : $idTpq
        );

        // Get konfigurasi grup jadwal peserta (default: start=1, end=8)
        $configIdTpq = $isAdmin ? '0' : $idTpq;
        $groupStart = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, 'NoGroupJadwalPesertaStart', 1);
        $groupEnd = $this->munaqosahKonfigurasiModel->getSettingAsInt($configIdTpq, 'NoGroupJadwalPesertaEnd', 8);

        // Ambil list tahun ajaran dari peserta dan jadwal ujian untuk dropdown
        $taFromPeserta = $this->db->table('tbl_munaqosah_peserta')
            ->select('IdTahunAjaran')
            ->distinct()
            ->get()
            ->getResultArray();
        $taFromJadwal = $this->db->table('tbl_munaqosah_jadwal_ujian')
            ->select('IdTahunAjaran')
            ->distinct()
            ->get()
            ->getResultArray();

        $listTahunAjaran = [$currentTahunAjaran];
        foreach (array_merge($taFromPeserta, $taFromJadwal) as $ta) {
            if (!empty($ta['IdTahunAjaran']) && !in_array($ta['IdTahunAjaran'], $listTahunAjaran, true)) {
                $listTahunAjaran[] = $ta['IdTahunAjaran'];
            }
        }
        rsort($listTahunAjaran);

        $data = [
            'page_title' => 'Jadwal Peserta Ujian',
            'current_tahun_ajaran' => $currentTahunAjaran,
            'listTahunAjaran' => $listTahunAjaran,
            'tpqDropdown' => $dataTpq,
            'tpqFromPeserta' => $tpqFromPeserta,
            'isAdmin' => $isAdmin,
            'groupStart' => $groupStart,
            'groupEnd' => $groupEnd,
            'is_panitia_tpq' => $isPanitiaTpq,
            'panitia_id_tpq' => $isPanitiaTpq ? $idTpq : null,
            'is_operator_tpq' => $isOperatorTpq,
            'operator_id_tpq' => $isOperatorTpq ? $idTpq : null,
        ];

        return view('backend/Munaqosah/jadwalPesertaUjian', $data);
    }

    public function getJadwalPesertaUjian()
    {
        $idTahunAjaran = $this->request->getGet('tahunAjaran');
        $typeUjian = $this->request->getGet('typeUjian');
        $idTpq = session()->get('IdTpq');

        // Cek apakah user adalah Panitia
        $isPanitia = in_groups('Panitia');
        $isPanitiaTpq = false;

        // Jika user adalah Panitia, ambil IdTpq dari username
        if ($isPanitia) {
            $usernamePanitia = user()->username;
            $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

            // Jika panitia memiliki IdTpq (bukan 0), maka hanya melihat TPQ mereka
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                $idTpq = $idTpqPanitia;
                $isPanitiaTpq = true;
                // Panitia TPQ selalu melihat pra-munaqosah
                $typeUjian = 'pra-munaqosah';
            }
        }

        // Cek apakah user adalah Operator
        $isOperator = in_groups('Operator');
        $isOperatorTpq = false;

        // Jika user adalah Operator, ambil IdTpq dari session
        if ($isOperator) {
            // Operator hanya melihat TPQ mereka sendiri
            if ($idTpq && $idTpq != 0) {
                $isOperatorTpq = true;
                // Operator selalu melihat pra-munaqosah
                $typeUjian = 'pra-munaqosah';
            }
        }

        $isAdmin = empty($idTpq) || $idTpq == 0;

        if (empty($idTahunAjaran)) {
            $helpFunctionModel = new \App\Models\HelpFunctionModel();
            $idTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();
        }

        $jadwal = $this->munaqosahJadwalUjianModel->getJadwalGrouped($idTahunAjaran, $typeUjian);

        // Filter berdasarkan IdTpq jika bukan admin, panitia TPQ, atau operator TPQ
        if (!$isAdmin || $isPanitiaTpq || $isOperatorTpq) {
            $jadwal = array_filter($jadwal, function ($item) use ($idTpq) {
                return $item['IdTpq'] == $idTpq;
            });
            $jadwal = array_values($jadwal);
        }

        // Format data untuk tabel dengan grouping berdasarkan Group, Tanggal, Jam
        $formattedData = [];
        $groupedData = [];

        // Group data berdasarkan GroupPeserta, Tanggal, dan Jam
        foreach ($jadwal as $row) {
            $jumlahPeserta = $this->munaqosahJadwalUjianModel->getCountPesertaByTpq(
                $row['IdTpq'],
                $idTahunAjaran,
                $row['TypeUjian']
            );

            $key = $row['GroupPeserta'] . '_' . $row['Tanggal'] . '_' . $row['Jam'];

            if (!isset($groupedData[$key])) {
                $groupedData[$key] = [
                    'GroupPeserta' => $row['GroupPeserta'],
                    'Tanggal' => $row['Tanggal'],
                    'Jam' => $row['Jam'],
                    'rows' => []
                ];
            }

            $groupedData[$key]['rows'][] = [
                'id' => $row['id'],
                'GroupPeserta' => $row['GroupPeserta'],
                'Tanggal' => $row['Tanggal'],
                'Jam' => $row['Jam'],
                'IdTpq' => $row['IdTpq'],
                'NamaTpq' => $row['NamaTpq'] ?? '-',
                'KelurahanDesa' => $row['KelurahanDesa'] ?? ($row['DesaKelurahan'] ?? '-'),
                'Jumlah' => $jumlahPeserta,
                'TypeUjian' => $row['TypeUjian'],
            ];
        }

        // Convert ke array dan sort
        $formattedData = array_values($groupedData);
        usort($formattedData, function ($a, $b) {
            // Sort by Tanggal, then Jam, then GroupPeserta
            if ($a['Tanggal'] != $b['Tanggal']) {
                return strcmp($a['Tanggal'], $b['Tanggal']);
            }
            if ($a['Jam'] != $b['Jam']) {
                return strcmp($a['Jam'], $b['Jam']);
            }
            return strcmp($a['GroupPeserta'], $b['GroupPeserta']);
        });

        // Hitung grand total
        $grandTotal = 0;
        foreach ($formattedData as $group) {
            if (isset($group['rows']) && is_array($group['rows'])) {
                foreach ($group['rows'] as $row) {
                    $grandTotal += isset($row['Jumlah']) ? (int)$row['Jumlah'] : 0;
                }
            }
        }

        // Pastikan data selalu berupa array, meskipun kosong
        if (empty($formattedData)) {
            $formattedData = [];
        }

        return $this->response->setJSON([
            'success' => true,
            'data' => $formattedData,
            'grandTotal' => $grandTotal,
            'message' => empty($formattedData) ? 'Tidak ada data jadwal' : 'Data berhasil dimuat'
        ]);
    }

    public function saveJadwalPesertaUjian()
    {
        $rules = [
            'GroupPeserta' => 'required',
            'Tanggal' => 'required',
            'Jam' => 'required',
            'IdTpq' => 'required',
            'IdTahunAjaran' => 'required',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors()
            ]);
        }

        $idTpq = session()->get('IdTpq');
        $isAdmin = empty($idTpq) || $idTpq == 0;
        $idTpqInput = $this->request->getPost('IdTpq');
        $idTahunAjaran = $this->request->getPost('IdTahunAjaran');
        $typeUjian = $isAdmin ? $this->request->getPost('TypeUjian') : 'pra-munaqosah';

        // Validasi: Cek apakah IdTpq sudah ada di tabel untuk IdTahunAjaran dan TypeUjian yang sama
        // Satu TPQ bisa memiliki jadwal untuk "Munaqosah" dan "Pra-Munaqosah" (type ujian berbeda)
        // Tapi satu TPQ tidak bisa memiliki dua jadwal untuk type ujian yang sama dalam tahun ajaran yang sama
        $existingJadwal = $this->munaqosahJadwalUjianModel->where('IdTpq', $idTpqInput)
            ->where('IdTahunAjaran', $idTahunAjaran)
            ->where('TypeUjian', $typeUjian)
            ->where('Status', 'aktif')
            ->first();

        if ($existingJadwal) {
            $typeUjianLabel = ($typeUjian === 'munaqosah') ? 'Munaqosah' : 'Pra-Munaqosah';
            return $this->response->setJSON([
                'success' => false,
                'message' => 'TPQ ini sudah memiliki jadwal untuk tahun ajaran ' . $idTahunAjaran . ' dengan type ujian ' . $typeUjianLabel . '. Setiap TPQ hanya bisa memiliki satu jadwal per tahun ajaran per type ujian.'
            ]);
        }

        $data = [
            'GroupPeserta' => $this->request->getPost('GroupPeserta'),
            'Tanggal' => $this->request->getPost('Tanggal'),
            'Jam' => $this->request->getPost('Jam'),
            'IdTpq' => $idTpqInput,
            'IdTahunAjaran' => $idTahunAjaran,
            'TypeUjian' => $typeUjian,
            'Status' => 'aktif',
        ];

        if ($this->munaqosahJadwalUjianModel->save($data)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Jadwal berhasil disimpan'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan jadwal',
                'errors' => $this->munaqosahJadwalUjianModel->errors()
            ]);
        }
    }

    public function updateJadwalPesertaUjian($id)
    {
        $rules = [
            'GroupPeserta' => 'required',
            'Tanggal' => 'required',
            'Jam' => 'required',
            'IdTpq' => 'required',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $this->validator->getErrors()
            ]);
        }

        $idTpq = session()->get('IdTpq');
        $isAdmin = empty($idTpq) || $idTpq == 0;
        $idTpqInput = $this->request->getPost('IdTpq');

        // Ambil data jadwal yang sedang di-update untuk mendapatkan IdTahunAjaran
        $currentJadwal = $this->munaqosahJadwalUjianModel->find($id);
        if (!$currentJadwal) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Jadwal tidak ditemukan'
            ]);
        }

        $idTahunAjaran = $currentJadwal['IdTahunAjaran'];
        $typeUjian = $isAdmin ? $this->request->getPost('TypeUjian') : ($currentJadwal['TypeUjian'] ?? 'pra-munaqosah');

        // Validasi: Cek apakah IdTpq sudah ada di tabel untuk IdTahunAjaran dan TypeUjian yang sama
        // Exclude ID yang sedang di-update
        $existingJadwal = $this->munaqosahJadwalUjianModel->where('IdTpq', $idTpqInput)
            ->where('IdTahunAjaran', $idTahunAjaran)
            ->where('TypeUjian', $typeUjian)
            ->where('Status', 'aktif')
            ->where('id !=', $id)
            ->first();

        if ($existingJadwal) {
            $typeUjianLabel = ($typeUjian === 'munaqosah') ? 'Munaqosah' : 'Pra-Munaqosah';
            return $this->response->setJSON([
                'success' => false,
                'message' => 'TPQ ini sudah memiliki jadwal untuk tahun ajaran ' . $idTahunAjaran . ' dengan type ujian ' . $typeUjianLabel . '. Setiap TPQ hanya bisa memiliki satu jadwal per tahun ajaran per type ujian.'
            ]);
        }

        $data = [
            'GroupPeserta' => $this->request->getPost('GroupPeserta'),
            'Tanggal' => $this->request->getPost('Tanggal'),
            'Jam' => $this->request->getPost('Jam'),
            'IdTpq' => $idTpqInput,
        ];

        if ($isAdmin) {
            $data['TypeUjian'] = $typeUjian;
        }

        if ($this->munaqosahJadwalUjianModel->update($id, $data)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Jadwal berhasil diupdate'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengupdate jadwal',
                'errors' => $this->munaqosahJadwalUjianModel->errors()
            ]);
        }
    }

    public function moveGroupJadwalPesertaUjian()
    {
        $tahunAjaran = $this->request->getPost('tahunAjaran');
        $typeUjian = $this->request->getPost('typeUjian');
        $sourceGroup = $this->request->getPost('sourceGroup');
        $sourceTanggal = $this->request->getPost('sourceTanggal');
        $sourceJam = $this->request->getPost('sourceJam');
        $targetGroup = $this->request->getPost('targetGroup');
        $targetTanggal = $this->request->getPost('targetTanggal');
        $targetJam = $this->request->getPost('targetJam');

        if (empty($tahunAjaran) || empty($sourceGroup) || empty($targetGroup)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Parameter grup asal dan grup tujuan wajib diisi'
            ]);
        }

        if ($sourceGroup === $targetGroup) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Grup tujuan tidak boleh sama dengan grup asal'
            ]);
        }

        $idTpq = session()->get('IdTpq');
        $isPanitiaTpq = in_groups('Panitia') && $this->getIdTpqFromPanitiaUsername(user()->username) != 0;
        $isOperatorTpq = in_groups('Operator') && !empty($idTpq) && $idTpq != 0;

        if ($isPanitiaTpq) {
            $idTpq = $this->getIdTpqFromPanitiaUsername(user()->username);
            $typeUjian = 'pra-munaqosah';
        } elseif ($isOperatorTpq) {
            $typeUjian = 'pra-munaqosah';
        }

        $isAdmin = empty($idTpq) || $idTpq == 0;
        if (empty($typeUjian)) {
            $typeUjian = ($isPanitiaTpq || $isOperatorTpq) ? 'pra-munaqosah' : 'munaqosah';
        }

        // Ambil semua jadwal di grup asal
        $sourceQuery = $this->munaqosahJadwalUjianModel
            ->where('IdTahunAjaran', $tahunAjaran)
            ->where('TypeUjian', $typeUjian)
            ->where('GroupPeserta', $sourceGroup)
            ->where('Tanggal', $sourceTanggal)
            ->where('Jam', $sourceJam)
            ->where('Status', 'aktif');

        if (!$isAdmin || $isPanitiaTpq || $isOperatorTpq) {
            $sourceQuery->where('IdTpq', $idTpq);
        }

        $sourceRows = $sourceQuery->findAll();
        if (empty($sourceRows)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data grup asal tidak ditemukan'
            ]);
        }

        // Cek apakah grup tujuan sudah memiliki detail jadwal (Tanggal & Jam)
        $targetExistingQuery = $this->munaqosahJadwalUjianModel
            ->where('IdTahunAjaran', $tahunAjaran)
            ->where('TypeUjian', $typeUjian)
            ->where('GroupPeserta', $targetGroup)
            ->where('Status', 'aktif');

        if (!$isAdmin || $isPanitiaTpq || $isOperatorTpq) {
            $targetExistingQuery->where('IdTpq', $idTpq);
        }

        $targetExisting = $targetExistingQuery->first();
        $mergedWithExisting = false;

        if ($targetExisting) {
            $finalTanggal = $targetExisting['Tanggal'];
            $finalJam = $targetExisting['Jam'];
            $mergedWithExisting = true;
        } else {
            $finalTanggal = !empty($targetTanggal) ? $targetTanggal : $sourceTanggal;
            $finalJam = !empty($targetJam) ? $targetJam : $sourceJam;
        }

        $ids = array_column($sourceRows, 'id');
        $updated = $this->munaqosahJadwalUjianModel
            ->whereIn('id', $ids)
            ->set([
                'GroupPeserta' => $targetGroup,
                'Tanggal' => $finalTanggal,
                'Jam' => $finalJam,
            ])
            ->update();

        if (!$updated) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal memindahkan grup jadwal'
            ]);
        }

        $msg = $mergedWithExisting
            ? count($ids) . " TPQ dari {$sourceGroup} dipindahkan ke {$targetGroup} mengikuti jadwal {$finalTanggal} ({$finalJam})"
            : count($ids) . " TPQ dari {$sourceGroup} berhasil dipindahkan ke {$targetGroup}";

        return $this->response->setJSON([
            'success' => true,
            'message' => $msg,
            'movedCount' => count($ids),
            'mergedWithExisting' => $mergedWithExisting,
            'targetTanggal' => $finalTanggal,
            'targetJam' => $finalJam
        ]);
    }

    /**
     * Ambil daftar TPQ beserta jumlah peserta untuk fitur Generate Jadwal Otomatis
     */
    public function getTpqPesertaForGenerate()
    {
        try {
            $idTahunAjaran = $this->request->getGet('tahunAjaran') ?: $this->helpFunction->getTahunAjaranSaatIni();
            $typeUjian     = $this->request->getGet('typeUjian') ?: 'munaqosah';

            $idTpq         = session()->get('IdTpq');
            $isPanitiaTpq  = in_groups('Panitia') && $this->getIdTpqFromPanitiaUsername(user()->username) != 0;
            $isOperatorTpq = in_groups('Operator') && !empty($idTpq) && $idTpq != 0;

            if ($isPanitiaTpq) {
                $idTpq     = $this->getIdTpqFromPanitiaUsername(user()->username);
                $typeUjian = 'pra-munaqosah';
            } elseif ($isOperatorTpq) {
                $typeUjian = 'pra-munaqosah';
            }

            $isAdmin = empty($idTpq) || $idTpq == 0;
            $tpqRows = $this->pesertaMunaqosahModel->getTpqFromPeserta(
                $idTahunAjaran,
                ($isAdmin && !$isPanitiaTpq && !$isOperatorTpq) ? null : $idTpq
            );

            $existingJadwal = $this->munaqosahJadwalUjianModel->getJadwalGrouped($idTahunAjaran, $typeUjian);
            $existingTpqMap = [];
            foreach ($existingJadwal as $ej) {
                $existingTpqMap[$ej['IdTpq']] = true;
            }

            $result = [];
            foreach ($tpqRows as $tpq) {
                $jumlah = $this->munaqosahJadwalUjianModel->getCountPesertaByTpq(
                    $tpq['IdTpq'],
                    $idTahunAjaran,
                    $typeUjian
                );
                $result[] = [
                    'IdTpq'             => $tpq['IdTpq'],
                    'NamaTpq'           => $tpq['NamaTpq'] ?? '-',
                    'KelurahanDesa'     => $tpq['KelurahanDesa'] ?? '-',
                    'Jumlah'            => (int)$jumlah,
                    'hasExistingJadwal' => isset($existingTpqMap[$tpq['IdTpq']]),
                ];
            }

            return $this->response->setJSON([
                'success' => true,
                'data'    => $result,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Error in getTpqPesertaForGenerate: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal memuat data TPQ: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Simpan hasil Generate Jadwal Otomatis secara batch
     */
    public function saveGeneratedJadwal()
    {
        try {
            $idTahunAjaran = $this->request->getPost('tahunAjaran') ?: $this->helpFunction->getTahunAjaranSaatIni();
            $typeUjian     = $this->request->getPost('typeUjian') ?: 'munaqosah';
            $modeExisting  = $this->request->getPost('modeExisting') ?: 'replace';
            $itemsRaw      = $this->request->getPost('items');
            $items         = is_string($itemsRaw) ? json_decode($itemsRaw, true) : $itemsRaw;

            if (!is_array($items) || empty($items)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tidak ada data jadwal untuk disimpan.',
                ]);
            }

            $idTpq         = session()->get('IdTpq');
            $isPanitiaTpq  = in_groups('Panitia') && $this->getIdTpqFromPanitiaUsername(user()->username) != 0;
            $isOperatorTpq = in_groups('Operator') && !empty($idTpq) && $idTpq != 0;

            if ($isPanitiaTpq) {
                $idTpq     = $this->getIdTpqFromPanitiaUsername(user()->username);
                $typeUjian = 'pra-munaqosah';
            } elseif ($isOperatorTpq) {
                $typeUjian = 'pra-munaqosah';
            }
            $isAdmin = empty($idTpq) || $idTpq == 0;

            $this->db->transStart();

            if ($modeExisting === 'replace') {
                $delQuery = $this->munaqosahJadwalUjianModel
                    ->where('IdTahunAjaran', $idTahunAjaran)
                    ->where('TypeUjian', $typeUjian)
                    ->where('Status', 'aktif');
                if (!$isAdmin || $isPanitiaTpq || $isOperatorTpq) {
                    $delQuery->where('IdTpq', $idTpq);
                }
                $delQuery->delete();
            }

            $existingTpqMap = [];
            if ($modeExisting === 'only_empty') {
                $existingRows = $this->munaqosahJadwalUjianModel->getJadwalGrouped($idTahunAjaran, $typeUjian);
                foreach ($existingRows as $er) {
                    $existingTpqMap[$er['IdTpq']] = true;
                }
            }

            $savedCount = 0;
            foreach ($items as $item) {
                $itemTpq = $item['IdTpq'] ?? '';
                if ($itemTpq === '' || empty($item['GroupPeserta']) || empty($item['Tanggal']) || empty($item['Jam'])) {
                    continue;
                }
                if ((!$isAdmin || $isPanitiaTpq || $isOperatorTpq) && $itemTpq != $idTpq) {
                    continue;
                }
                if ($modeExisting === 'only_empty' && isset($existingTpqMap[$itemTpq])) {
                    continue;
                }

                $this->munaqosahJadwalUjianModel->insert([
                    'GroupPeserta'  => $item['GroupPeserta'],
                    'Tanggal'       => $item['Tanggal'],
                    'Jam'           => $item['Jam'],
                    'IdTpq'         => $itemTpq,
                    'IdTahunAjaran' => $idTahunAjaran,
                    'TypeUjian'     => $typeUjian,
                    'Status'        => 'aktif',
                ]);
                $savedCount++;
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan jadwal ke database.',
                ]);
            }

            return $this->response->setJSON([
                'success'    => true,
                'savedCount' => $savedCount,
                'message'    => "Berhasil menyimpan {$savedCount} jadwal TPQ.",
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Error in saveGeneratedJadwal: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ]);
        }
    }

    public function deleteJadwalPesertaUjian($id)
    {
        if ($this->munaqosahJadwalUjianModel->delete($id)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Jadwal berhasil dihapus'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus jadwal'
            ]);
        }
    }

    public function getTpqFromPeserta()
    {
        $idTahunAjaran = $this->request->getGet('tahunAjaran');
        $typeUjian = $this->request->getGet('typeUjian');
        $idTpq = session()->get('IdTpq');

        // Cek apakah user adalah Panitia
        $isPanitia = in_groups('Panitia');
        $isPanitiaTpq = false;

        // Jika user adalah Panitia, ambil IdTpq dari username
        if ($isPanitia) {
            $usernamePanitia = user()->username;
            $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

            // Jika panitia memiliki IdTpq (bukan 0), maka hanya melihat TPQ mereka
            if ($idTpqPanitia && $idTpqPanitia != 0) {
                $idTpq = $idTpqPanitia;
                $isPanitiaTpq = true;
            }
        }

        // Cek apakah user adalah Operator
        $isOperator = in_groups('Operator');
        $isOperatorTpq = false;

        // Jika user adalah Operator, ambil IdTpq dari session
        if ($isOperator) {
            // Operator hanya melihat TPQ mereka sendiri
            if ($idTpq && $idTpq != 0) {
                $isOperatorTpq = true;
            }
        }

        $isAdmin = empty($idTpq) || $idTpq == 0;

        if (empty($idTahunAjaran)) {
            $helpFunctionModel = new \App\Models\HelpFunctionModel();
            $idTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();
        }

        // Get TPQ dari peserta menggunakan model
        // Jika panitia TPQ, filter berdasarkan IdTpq mereka (sudah di-handle di parameter $idTpq)
        $tpqFromPeserta = $this->pesertaMunaqosahModel->getTpqFromPeserta(
            $idTahunAjaran,
            $isAdmin ? null : $idTpq
        );

        // Get IdTpq yang sudah ada di jadwal untuk tahun ajaran ini dan type ujian yang dipilih
        // Logika: TPQ yang sudah digunakan untuk type ujian tertentu tidak akan muncul lagi untuk type ujian yang sama
        // Tapi TPQ yang sudah digunakan untuk "Munaqosah" bisa muncul lagi untuk "Pra-Munaqosah" dan sebaliknya
        $existingJadwalBuilder = $this->munaqosahJadwalUjianModel->where('IdTahunAjaran', $idTahunAjaran)
            ->where('Status', 'aktif');

        // Filter berdasarkan typeUjian jika ada - hanya exclude TPQ yang sudah digunakan untuk type ujian yang sama
        if (!empty($typeUjian)) {
            $existingJadwalBuilder->where('TypeUjian', $typeUjian);
        }

        $existingJadwal = $existingJadwalBuilder->findAll();

        $existingIdTpq = [];
        foreach ($existingJadwal as $jadwal) {
            $existingIdTpq[] = $jadwal['IdTpq'];
        }

        // Filter TPQ: exclude TPQ yang sudah ada di jadwal untuk type ujian yang sama
        // TPQ yang sudah digunakan untuk type ujian lain tetap muncul
        $filteredTpq = array_filter($tpqFromPeserta, function ($tpq) use ($existingIdTpq) {
            return !in_array($tpq['IdTpq'], $existingIdTpq);
        });

        return $this->response->setJSON([
            'success' => true,
            'data' => array_values($filteredTpq)
        ]);
    }

    public function printJadwalPeserta()
    {
        try {
            $idTahunAjaran = $this->request->getGet('tahunAjaran');
            $typeUjian = $this->request->getGet('typeUjian');
            $idTpq = session()->get('IdTpq');

            // Cek apakah user adalah Panitia
            $isPanitia = in_groups('Panitia');
            $isPanitiaTpq = false;

            // Jika user adalah Panitia, ambil IdTpq dari username
            if ($isPanitia) {
                $usernamePanitia = user()->username;
                $idTpqPanitia = $this->getIdTpqFromPanitiaUsername($usernamePanitia);

                // Jika panitia memiliki IdTpq (bukan 0), maka hanya melihat TPQ mereka
                if ($idTpqPanitia && $idTpqPanitia != 0) {
                    $idTpq = $idTpqPanitia;
                    $isPanitiaTpq = true;
                    // Panitia TPQ selalu melihat pra-munaqosah
                    $typeUjian = 'pra-munaqosah';
                }
            }

            // Cek apakah user adalah Operator
            $isOperator = in_groups('Operator');
            $isOperatorTpq = false;

            // Jika user adalah Operator, ambil IdTpq dari session
            if ($isOperator) {
                // Operator hanya melihat TPQ mereka sendiri
                if ($idTpq && $idTpq != 0) {
                    $isOperatorTpq = true;
                    // Operator selalu melihat pra-munaqosah
                    $typeUjian = 'pra-munaqosah';
                }
            }

            $isAdmin = empty($idTpq) || $idTpq == 0;

            if (empty($idTahunAjaran)) {
                $helpFunctionModel = new \App\Models\HelpFunctionModel();
                $idTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();
            }

            // Jika typeUjian tidak ada, default ke pra-munaqosah untuk panitia/operator, atau munaqosah untuk admin
            if (empty($typeUjian)) {
                if ($isPanitiaTpq || $isOperatorTpq) {
                    $typeUjian = 'pra-munaqosah';
                } else {
                    $typeUjian = 'munaqosah';
                }
            }

            // Get jadwal data
            $jadwal = $this->munaqosahJadwalUjianModel->getJadwalGrouped($idTahunAjaran, $typeUjian);

            // Filter berdasarkan IdTpq jika bukan admin, panitia TPQ, atau operator TPQ
            if (!$isAdmin || $isPanitiaTpq || $isOperatorTpq) {
                $jadwal = array_filter($jadwal, function ($item) use ($idTpq) {
                    return $item['IdTpq'] == $idTpq;
                });
                $jadwal = array_values($jadwal);
            }

            // Format data untuk tabel dengan grouping
            $formattedData = [];
            $groupedData = [];

            foreach ($jadwal as $row) {
                $jumlahPeserta = $this->munaqosahJadwalUjianModel->getCountPesertaByTpq(
                    $row['IdTpq'],
                    $idTahunAjaran,
                    $row['TypeUjian']
                );

                $key = $row['GroupPeserta'] . '_' . $row['Tanggal'] . '_' . $row['Jam'];

                if (!isset($groupedData[$key])) {
                    $groupedData[$key] = [
                        'GroupPeserta' => $row['GroupPeserta'],
                        'Tanggal' => $row['Tanggal'],
                        'Jam' => $row['Jam'],
                        'rows' => []
                    ];
                }

                $groupedData[$key]['rows'][] = [
                    'id' => $row['id'],
                    'GroupPeserta' => $row['GroupPeserta'],
                    'Tanggal' => $row['Tanggal'],
                    'Jam' => $row['Jam'],
                    'IdTpq' => $row['IdTpq'],
                    'NamaTpq' => $row['NamaTpq'] ?? '-',
                    'KelurahanDesa' => $row['KelurahanDesa'] ?? '-',
                    'Jumlah' => $jumlahPeserta,
                    'TypeUjian' => $row['TypeUjian'],
                ];
            }

            // Convert ke array dan sort
            $formattedData = array_values($groupedData);
            usort($formattedData, function ($a, $b) {
                if ($a['Tanggal'] != $b['Tanggal']) {
                    return strcmp($a['Tanggal'], $b['Tanggal']);
                }
                if ($a['Jam'] != $b['Jam']) {
                    return strcmp($a['Jam'], $b['Jam']);
                }
                return strcmp($a['GroupPeserta'], $b['GroupPeserta']);
            });

            // Hitung grand total
            $grandTotal = 0;
            foreach ($formattedData as $group) {
                foreach ($group['rows'] as $row) {
                    $grandTotal += $row['Jumlah'];
                }
            }

            // Get nama TPQ untuk header jika filter TPQ
            $namaTpq = null;
            if ($isPanitiaTpq || $isOperatorTpq) {
                $tpqModel = new \App\Models\TpqModel();
                $tpqData = $tpqModel->find($idTpq);
                if ($tpqData) {
                    $namaTpq = $tpqData['NamaTpq'];
                }
            }

            // Prepare data for view
            $data = [
                'jadwal' => $formattedData,
                'grandTotal' => $grandTotal,
                'tahunAjaran' => $idTahunAjaran,
                'typeUjian' => $typeUjian ?? 'munaqosah',
                'generated_at' => date('d/m/Y H:i:s'),
                'namaTpq' => $namaTpq,
                'isFilteredTpq' => $isPanitiaTpq || $isOperatorTpq
            ];

            // Setup Dompdf
            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('isRemoteEnabled', false);
            $options->set('defaultFont', 'Arial');
            $options->set('isFontSubsettingEnabled', true);

            $renderPdf = function (float $scale) use ($data, $options): \Dompdf\Dompdf {
                $viewData = $data;
                $viewData['scale'] = $scale;
                $html = view('backend/Munaqosah/printJadwalPeserta', $viewData);

                $instance = new \Dompdf\Dompdf($options);
                $instance->loadHtml($html);
                $instance->setPaper('A4', 'landscape');
                $instance->render();

                return $instance;
            };

            $dompdf = $renderPdf(1.0);

            // Paksa hasil PDF menjadi 1 halaman saja jika lebih dari 1 halaman
            if ($dompdf->getCanvas()->get_page_count() > 1) {
                $low = 0.15;
                $high = 1.0;
                $bestDompdf = null;

                for ($i = 0; $i < 6; $i++) {
                    $mid = ($low + $high) / 2;
                    $candidate = $renderPdf($mid);
                    if ($candidate->getCanvas()->get_page_count() <= 1) {
                        $bestDompdf = $candidate;
                        $low = $mid;
                    } else {
                        $high = $mid;
                    }
                }

                if ($bestDompdf === null) {
                    $bestDompdf = $renderPdf($low);
                    while ($bestDompdf->getCanvas()->get_page_count() > 1 && $low > 0.05) {
                        $low = round($low / 2, 3);
                        $bestDompdf = $renderPdf($low);
                    }
                }

                $dompdf = $bestDompdf;
            }

            $filename = 'Jadwal_Peserta_Ujian_' . str_replace('/', '_', $idTahunAjaran) . '_' . ($typeUjian ?? 'munaqosah') . '.pdf';

            if (ob_get_length()) {
                ob_end_clean();
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            echo $dompdf->output();
            exit();
        } catch (\Throwable $e) {
            log_message('error', 'Error in printJadwalPeserta: ' . $e->getMessage());
            return redirect()->to(base_url('backend/munaqosah/jadwal-peserta-ujian'))
                ->with('error', 'Gagal membuat PDF: ' . $e->getMessage());
        }
    }

    /**
     * Print instruksi verifikasi data santri untuk peserta dan orang tua
     * @param int|null $idSantri Jika null, akan mencetak semua peserta
     * @return mixed
     */
    public function printInstruksiVerifikasi($idSantri = null)
    {
        try {
            helper('nilai');

            // Ambil tahun ajaran saat ini
            $helpFunctionModel = new \App\Models\HelpFunctionModel();
            $tahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();

            // Tentukan mode: single atau all
            $isAllMode = ($idSantri === null);

            if ($isAllMode) {
                // Mode: Print semua peserta
                // Ambil IdTpq dari session untuk filter
                $idTpq = session()->get('IdTpq');
                $userGroup = session()->get('UserGroup');

                // Tentukan apakah perlu filter berdasarkan TPQ
                $isOperator = ($userGroup === 'Operator');
                $isPanitia = ($userGroup === 'Panitia Munaqosah TPQ');
                $shouldFilterByTpq = ($isOperator || $isPanitia) && $idTpq && $idTpq != 0;

                // Ambil semua peserta munaqosah
                $munaqosahPesertaModel = new \App\Models\MunaqosahPesertaModel();
                $pesertaQuery = $munaqosahPesertaModel
                    ->select('tbl_munaqosah_peserta.*, tbl_santri_baru.NamaSantri, tbl_santri_baru.JenisKelamin, 
                             tbl_santri_baru.TempatLahirSantri, tbl_santri_baru.TanggalLahirSantri, tbl_santri_baru.NamaAyah,
                             tbl_santri_baru.IdTpq, tbl_tpq.NamaTpq')
                    ->join('tbl_santri_baru', 'tbl_santri_baru.IdSantri = tbl_munaqosah_peserta.IdSantri', 'left')
                    ->join('tbl_tpq', 'tbl_tpq.IdTpq = tbl_santri_baru.IdTpq', 'left')
                    ->where('tbl_munaqosah_peserta.IdTahunAjaran', $tahunAjaran);

                // Filter berdasarkan IdTpq jika Operator atau Panitia TPQ
                if ($shouldFilterByTpq) {
                    $pesertaQuery->where('tbl_munaqosah_peserta.IdTpq', $idTpq);
                }

                $allPesertaMunaqosah = $pesertaQuery->findAll();

                if (empty($allPesertaMunaqosah)) {
                    return redirect()->back()->with('error', 'Tidak ada data peserta untuk dicetak');
                }

                // Siapkan list peserta untuk diproses
                $pesertaList = [];
                foreach ($allPesertaMunaqosah as $pesertaMunaqosah) {
                    $pesertaList[] = [
                        'idSantri' => $pesertaMunaqosah['IdSantri'],
                        'hasKey' => $pesertaMunaqosah['HasKey'] ?? null
                    ];
                }
            } else {
                // Mode: Print single peserta
                $munaqosahPesertaModel = new \App\Models\MunaqosahPesertaModel();
                $pesertaMunaqosah = $munaqosahPesertaModel
                    ->where('IdSantri', $idSantri)
                    ->where('IdTahunAjaran', $tahunAjaran)
                    ->first();

                if (!$pesertaMunaqosah) {
                    return redirect()->back()->with('error', 'Data peserta munaqosah tidak ditemukan');
                }

                $pesertaList = [[
                    'idSantri' => $idSantri,
                    'hasKey' => $pesertaMunaqosah['HasKey'] ?? null
                ]];
            }

            // Generate HTML untuk semua peserta
            $htmlContent = '';
            $baseUrl = base_url('cek-status/');
            $santriModel = new \App\Models\SantriBaruModel();
            $tpqModel = new \App\Models\TpqModel();

            foreach ($pesertaList as $index => $pesertaItem) {
                // Ambil data santri lengkap
                $peserta = $santriModel->where('IdSantri', $pesertaItem['idSantri'])->first();

                if (!$peserta) {
                    continue; // Skip jika data santri tidak ditemukan
                }

                // Ambil data TPQ untuk peserta ini
                $tpqData = $tpqModel->where('IdTpq', $peserta['IdTpq'])->first();
                if (!$tpqData) {
                    $tpqData = ['NamaTpq' => 'TPQ'];
                }

                // Ambil HasKey dan buat status URL
                $hasKey = $pesertaItem['hasKey'];
                $statusUrl = $hasKey ? $baseUrl . $hasKey : '';

                // Generate QR code untuk link verifikasi
                $qrCodeBase64 = $this->generateQRCode($statusUrl);

                // Format data untuk view
                $data = [
                    'peserta' => $peserta,
                    'tpqData' => $tpqData,
                    'tahunAjaran' => $tahunAjaran,
                    'statusUrl' => $statusUrl,
                    'hasKey' => $hasKey,
                    'qrCodeBase64' => $qrCodeBase64
                ];

                // Load view untuk PDF
                $html = view('backend/Munaqosah/printInstruksiVerifikasi', $data);

                // Tambahkan page break kecuali untuk peserta terakhir (hanya untuk mode all)
                if ($isAllMode && $index < count($pesertaList) - 1) {
                    $html .= '<div style="page-break-after: always;"></div>';
                }

                $htmlContent .= $html;
            }

            // Generate PDF
            $dompdf = $this->setupDompdf($htmlContent);

            // Format filename
            if ($isAllMode) {
                $tahunAjaranFormatted = str_replace('/', '_', convertTahunAjaran($tahunAjaran));
                $filename = 'Instruksi_Verifikasi_Semua_Peserta_' . $tahunAjaranFormatted . '.pdf';
                $disposition = 'attachment';
            } else {
                $namaSantri = preg_replace('/[^a-zA-Z0-9\-]/', '', $peserta['NamaSantri'] ?? 'Instruksi');
                $namaSantri = str_replace(' ', '', $namaSantri);
                $filename = 'Instruksi_Verifikasi_' . $namaSantri . '.pdf';
                $disposition = 'inline';
            }

            // Hapus semua output sebelumnya
            if (ob_get_level()) {
                ob_end_clean();
            }

            // Set header
            header('Content-Type: application/pdf');
            header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            // Output PDF
            echo $dompdf->output();
            exit();
        } catch (\Exception $e) {
            log_message('error', 'Munaqosah: printInstruksiVerifikasi - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF: ' . $e->getMessage());
        }
    }

    /**
     * Print instruksi verifikasi data santri untuk semua peserta
     * Alias untuk printInstruksiVerifikasi(null)
     * @return mixed
     */
    public function printInstruksiVerifikasiAll()
    {
        return $this->printInstruksiVerifikasi(null);
    }

    /**
     * Generate QR code untuk link verifikasi
     * @param string $statusUrl
     * @return string
     */
    private function generateQRCode($statusUrl)
    {
        if (empty($statusUrl)) {
            return '';
        }

        try {
            $qrOptions = new QROptions([
                'outputType' => \chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG,
                'eccLevel' => \chillerlan\QRCode\Common\EccLevel::L,
                'scale' => 3,
                'imageBase64' => false,
                'addQuietzone' => true,
                'quietzoneSize' => 1,
            ]);

            $qrCode = new QRCode($qrOptions);
            $svgContent = $qrCode->render($statusUrl);
            return 'data:image/svg+xml;base64,' . base64_encode($svgContent);
        } catch (\Exception $e) {
            log_message('error', 'Error generating QR code: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * Setup Dompdf dengan konfigurasi standar
     * @param string $htmlContent
     * @return \Dompdf\Dompdf
     */
    private function setupDompdf($htmlContent)
    {
        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Arial');
        $options->set('isFontSubsettingEnabled', true);
        $options->set('defaultMediaType', 'print');
        $options->set('isJavascriptEnabled', false);
        $options->set('isCssFloatEnabled', true);
        $options->set('debugPng', false);
        $options->set('debugKeepTemp', false);
        $options->set('debugCss', false);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($htmlContent);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf;
    }

    // ==================== IKLAN MONITORING ANTRIAN ====================

    /**
     * Halaman Kelola Iklan Monitoring Antrian
     */
    public function kelolaIklan()
    {
        $currentTahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();
        $selectedTahun = $this->request->getGet('tahun') ?? $currentTahunAjaran;
        
        $sessionIdTpq = session()->get('IdTpq');
        $isPanitia = in_groups('Panitia');
        $idTpqPanitia = $isPanitia ? $this->getIdTpqFromPanitiaUsername(user()->username) : null;
        $isPanitiaTpq = (!empty($idTpqPanitia) && $idTpqPanitia != 0);

        $canSelectTpq = empty($sessionIdTpq) && !$isPanitiaTpq;
        
        if ($isPanitiaTpq) {
            $selectedTpq = (string) $idTpqPanitia;
        } elseif (!empty($sessionIdTpq) && $sessionIdTpq != 0) {
            $selectedTpq = (string) $sessionIdTpq;
        } else {
            // Admin / Panitia Pusat: default '0' (Munaqosah) jika tidak ada param atau kosong
            $reqTpq = $this->request->getGet('tpq');
            $selectedTpq = ($reqTpq === null || $reqTpq === '') ? '0' : (string) $reqTpq;
        }

        $tpqList = [];
        if ($canSelectTpq) {
            $tpqList = $this->tpqModel->GetData();
        }

        // Ambil nama TPQ terpilih untuk badge/header display
        $selectedTpqName = 'Ujian Munaqosah (Pusat / Gabungan)';
        if ($selectedTpq !== '0') {
            $tpqData = $this->tpqModel->find($selectedTpq);
            if ($tpqData) {
                $selectedTpqName = $tpqData['NamaTpq'];
            } else {
                $selectedTpqName = 'TPQ ' . $selectedTpq;
            }
        }

        $iklanList = $this->munaqosahIklanModel->getAllByTpq($selectedTpq, (string) $selectedTahun);
        foreach ($iklanList as &$item) {
            $item = $this->formatIklanItem($item);
        }

        $configIdTpq = ($selectedTpq === '0' || empty($selectedTpq)) ? '0' : $selectedTpq;
        $settings = [
            'iklan_interval'      => $this->munaqosahKonfigurasiModel->getSetting($configIdTpq, 'Monitoring_Iklan_Interval') ?? 10,
            'iklan_mode'          => $this->munaqosahKonfigurasiModel->getSetting($configIdTpq, 'Monitoring_Iklan_Mode') ?? 'loop',
            'iklan_single_id'     => $this->munaqosahKonfigurasiModel->getSetting($configIdTpq, 'Monitoring_Iklan_SingleId') ?? 0,
            'iklan_video_enabled' => $this->munaqosahKonfigurasiModel->getSetting($configIdTpq, 'Monitoring_Iklan_VideoEnabled') ?? 0,
            'header_format'       => $this->munaqosahKonfigurasiModel->getSetting($configIdTpq, 'Monitoring_Header_Format') ?? 'A',
            'iklan_fit'           => $this->munaqosahKonfigurasiModel->getSetting($configIdTpq, 'Monitoring_Iklan_Fit') ?? 'contain_blur',
            'iklan_enabled'       => $this->munaqosahKonfigurasiModel->getSetting($configIdTpq, 'Monitoring_Iklan_Enabled') ?? 0,
            'iklan_sound_enabled' => $this->munaqosahKonfigurasiModel->getSetting($configIdTpq, 'Monitoring_Iklan_SoundEnabled') ?? 0,
            'iklan_volume'        => $this->munaqosahKonfigurasiModel->getSetting($configIdTpq, 'Monitoring_Iklan_Volume') ?? 30,
        ];

        $data = [
            'page_title'         => 'Kelola Iklan Monitoring Antrian',
            'title'              => 'Kelola Iklan Monitoring',
            'currentTahunAjaran' => $currentTahunAjaran,
            'selectedTahun'      => $selectedTahun,
            'selectedTpq'        => $selectedTpq,
            'selectedTpqName'    => $selectedTpqName,
            'canSelectTpq'       => $canSelectTpq,
            'tpqList'            => $tpqList,
            'iklanList'          => $iklanList,
            'settings'           => $settings,
        ];

        return view('backend/Munaqosah/kelolaIklan', $data);
    }

    /**
     * Ambil daftar iklan aktif untuk monitoring antrian
     */
    public function getIklanListAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        $currentTahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();
        $tahun = $this->request->getGet('tahun') ?? $currentTahunAjaran;
        $type = $this->request->getGet('type');
        $all = (bool) $this->request->getGet('all');

        $sessionIdTpq = session()->get('IdTpq');
        $isPanitia = in_groups('Panitia');
        $idTpqPanitia = $isPanitia ? $this->getIdTpqFromPanitiaUsername(user()->username) : null;
        $isPanitiaTpq = (!empty($idTpqPanitia) && $idTpqPanitia != 0);

        if ($isPanitiaTpq) {
            $idTpq = (string) $idTpqPanitia;
        } elseif (!empty($sessionIdTpq) && $sessionIdTpq != 0) {
            $idTpq = (string) $sessionIdTpq;
        } else {
            // Super Admin / Panitia Pusat
            $reqTpq = $this->request->getGet('tpq');
            if ($type === 'munaqosah' || $reqTpq === '0' || ($reqTpq === null && $type !== 'pra-munaqosah')) {
                $idTpq = '0';
            } else {
                $idTpq = (string) $reqTpq;
            }
        }

        if ($all) {
            $items = $this->munaqosahIklanModel->getAllByTpq((string) $idTpq, (string) $tahun);
        } else {
            $items = $this->munaqosahIklanModel->getActiveByTpq((string) $idTpq, (string) $tahun);
        }

        foreach ($items as &$item) {
            $item = $this->formatIklanItem($item);
        }

        $version = $this->munaqosahIklanModel->getLatestVersion((string) $idTpq, (string) $tahun);

        return $this->response->setJSON([
            'success' => true,
            'data'    => $items,
            'version' => $version
        ]);
    }

    /**
     * Helper format item media iklan untuk response JSON & view
     */
    private function formatIklanItem(array $item): array
    {
        $sourceType = $item['SourceType'] ?? 'local';

        if ($sourceType === 'youtube') {
            $videoId = $item['FileName'] ?? '';
            $item['url'] = 'https://www.youtube.com/embed/' . $videoId;
            $item['thumb'] = 'https://img.youtube.com/vi/' . $videoId . '/mqdefault.jpg';
            $item['videoId'] = $videoId;
        } elseif ($sourceType === 'gdrive' || $sourceType === 'external') {
            $item['url'] = $item['ExternalUrl'] ?? '';
            $item['thumb'] = $item['ExternalUrl'] ?? '';
            $item['videoId'] = null;
        } else {
            $item['url'] = base_url('uploads/iklan/' . ($item['FileName'] ?? ''));
            $item['thumb'] = $item['url'];
            $item['videoId'] = null;
        }

        $item['IsActive'] = (int) ($item['IsActive'] ?? 1);

        return $item;
    }

    /**
     * Ubah status aktif / tidak aktif media iklan secara instan via AJAX
     */
    public function toggleIklanStatusAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        $id = (int) $this->request->getPost('id');
        $isActive = (int) $this->request->getPost('is_active');

        $item = $this->munaqosahIklanModel->find($id);
        if (!$item) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data iklan tidak ditemukan'
            ]);
        }

        // Cek hak akses bila panitia
        $isPanitia = in_groups('Panitia');
        $idTpqPanitia = $isPanitia ? $this->getIdTpqFromPanitiaUsername(user()->username) : null;
        if (!empty($idTpqPanitia) && $idTpqPanitia != 0 && (string)$item['IdTpq'] !== (string)$idTpqPanitia) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses mengubah iklan ini'
            ]);
        }

        $newStatus = ($isActive === 1) ? 1 : 0;
        $this->munaqosahIklanModel->update($id, [
            'IsActive'  => $newStatus,
            'UpdatedAt' => date('Y-m-d H:i:s')
        ]);

        return $this->response->setJSON([
            'success'   => true,
            'is_active' => $newStatus,
            'message'   => 'Status iklan berhasil diubah menjadi ' . ($newStatus === 1 ? 'Aktif' : 'Tidak Aktif')
        ]);
    }

    /**
     * Ubah urutan (reorder) media iklan via Drag and Drop
     */
    public function reorderIklanAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        $ids = $this->request->getPost('ids');
        if (!is_array($ids) || empty($ids)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Daftar urutan ID tidak valid'
            ]);
        }

        $success = $this->munaqosahIklanModel->reorder($ids);

        return $this->response->setJSON([
            'success' => $success,
            'message' => $success ? 'Urutan media iklan berhasil disimpan' : 'Gagal memperbarui urutan media iklan'
        ]);
    }

    /**
     * Ambil versi timestamp iklan untuk cache invalidation ringan
     */
    public function getIklanVersionAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        $type = $this->request->getGet('type');

        $sessionIdTpq = session()->get('IdTpq');
        $isPanitia = in_groups('Panitia');
        $idTpqPanitia = $isPanitia ? $this->getIdTpqFromPanitiaUsername(user()->username) : null;
        $isPanitiaTpq = (!empty($idTpqPanitia) && $idTpqPanitia != 0);

        if ($isPanitiaTpq) {
            $idTpq = (string) $idTpqPanitia;
        } elseif (!empty($sessionIdTpq) && $sessionIdTpq != 0) {
            $idTpq = (string) $sessionIdTpq;
        } else {
            // Super Admin / Panitia Pusat
            $reqTpq = $this->request->getGet('tpq');
            if ($type === 'munaqosah' || $reqTpq === '0' || ($reqTpq === null && $type !== 'pra-munaqosah')) {
                $idTpq = '0';
            } else {
                $idTpq = (string) $reqTpq;
            }
        }

        $currentTahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();
        $tahun = $this->request->getGet('tahun') ?? $currentTahunAjaran;

        $version = $this->munaqosahIklanModel->getLatestVersion((string) $idTpq, (string) $tahun);

        return $this->response->setJSON([
            'success' => true,
            'version' => $version
        ]);
    }

    /**
     * Upload / Simpan media iklan (berkas lokal, video YouTube, Google Drive, atau URL gambar eksternal)
     */
    public function uploadIklanAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        $sessionIdTpq = session()->get('IdTpq');
        $isPanitia = in_groups('Panitia');
        $idTpqPanitia = $isPanitia ? $this->getIdTpqFromPanitiaUsername(user()->username) : null;
        $isPanitiaTpq = (!empty($idTpqPanitia) && $idTpqPanitia != 0);

        if ($isPanitiaTpq) {
            $idTpq = (string) $idTpqPanitia;
        } elseif (!empty($sessionIdTpq) && $sessionIdTpq != 0) {
            $idTpq = (string) $sessionIdTpq;
        } else {
            $postedTpq = $this->request->getPost('tpq');
            if ($postedTpq === null || $postedTpq === '' || $postedTpq === '0') {
                $idTpq = '0';
            } else {
                $idTpq = (string) $postedTpq;
            }
        }
        $currentTahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();
        $tahun = $this->request->getPost('tahun') ?? $currentTahunAjaran;
        $judul = trim((string) $this->request->getPost('judul'));
        if (empty($judul)) {
            $judul = 'Iklan Monitoring ' . date('Y-m-d H:i');
        }

        $sourceType = $this->request->getPost('source_type') ?? 'local';
        $newFileName = null;
        $externalUrl = null;
        $mediaType = 'image';

        if ($sourceType === 'youtube') {
            $youtubeUrl = trim((string) $this->request->getPost('youtube_url'));
            if (empty($youtubeUrl)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'URL YouTube tidak boleh kosong'
                ]);
            }
            if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/|youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/i', $youtubeUrl, $matches)) {
                $videoId = $matches[1];
                $mediaType = 'video';
                $newFileName = $videoId;
                $externalUrl = 'https://www.youtube.com/embed/' . $videoId;
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Format URL YouTube tidak valid. Contoh: https://youtu.be/xxxx atau https://www.youtube.com/watch?v=xxxx'
                ]);
            }
        } elseif ($sourceType === 'gdrive') {
            $gdriveUrl = trim((string) $this->request->getPost('gdrive_url'));
            if (empty($gdriveUrl)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Link Google Drive tidak boleh kosong'
                ]);
            }
            if (preg_match('/\/file\/d\/([a-zA-Z0-9_-]+)/i', $gdriveUrl, $matches) || preg_match('/[?&]id=([a-zA-Z0-9_-]+)/i', $gdriveUrl, $matches)) {
                $fileId = $matches[1];
                $mediaType = 'image';
                $newFileName = $fileId;
                $externalUrl = 'https://lh3.googleusercontent.com/d/' . $fileId . '=w1920-h1080';
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Link Google Drive tidak valid. Gunakan format link share publik: https://drive.google.com/file/d/ID_FILE/view'
                ]);
            }
        } elseif ($sourceType === 'external') {
            $rawUrl = trim((string) $this->request->getPost('external_url'));
            if (empty($rawUrl) || !filter_var($rawUrl, FILTER_VALIDATE_URL)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'URL Gambar eksternal tidak valid'
                ]);
            }
            $mediaType = 'image';
            $newFileName = basename(parse_url($rawUrl, PHP_URL_PATH)) ?: 'gambar_eksternal';
            $externalUrl = $rawUrl;
        } else {
            // Local file upload
            $sourceType = 'local';
            $file = $this->request->getFile('iklan_file');
            if (!$file || !$file->isValid()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $file ? $file->getErrorString() : 'File tidak ditemukan'
                ]);
            }

            $configIdTpq = ($idTpq === '0') ? '0' : $idTpq;
            $videoEnabled = $this->munaqosahKonfigurasiModel->getSetting($configIdTpq, 'Monitoring_Iklan_VideoEnabled');
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            $maxSizeKb = 5120; // 5MB

            if ($videoEnabled) {
                $allowedExts[] = 'mp4';
                $maxSizeKb = 25600; // 25MB
            }

            $ext = strtolower($file->getExtension());
            if (!in_array($ext, $allowedExts, true)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Format file tidak diizinkan. Hanya: ' . implode(', ', $allowedExts)
                ]);
            }

            if ($file->getSizeByUnit('kb') > $maxSizeKb) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Ukuran file melebihi batas maksimal (' . ($maxSizeKb / 1024) . ' MB)'
                ]);
            }

            $uploadDir = FCPATH . 'uploads/iklan/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $newFileName = 'iklan_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $file->move($uploadDir, $newFileName);
            $mediaType = ($ext === 'mp4') ? 'video' : 'image';
        }

        // Hitung max urutan untuk target TPQ tersebut
        $maxOrder = $this->db->table('tbl_munaqosah_iklan')->where('IdTpq', (string)$idTpq)->selectMax('Urutan', 'max_order')->get()->getRowArray();
        $nextOrder = isset($maxOrder['max_order']) ? ((int) $maxOrder['max_order'] + 1) : 1;

        $insertData = [
            'IdTpq'       => (string) $idTpq,
            'Tahun'       => (string) $tahun,
            'Judul'       => $judul,
            'FileName'    => $newFileName,
            'MediaType'   => $mediaType,
            'SourceType'  => $sourceType,
            'ExternalUrl' => $externalUrl,
            'Urutan'      => $nextOrder,
            'IsActive'    => 1,
            'CreatedAt'   => date('Y-m-d H:i:s'),
            'UpdatedAt'   => date('Y-m-d H:i:s')
        ];

        $this->munaqosahIklanModel->insert($insertData);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Media iklan berhasil disimpan'
        ]);
    }

    /**
     * Hapus media iklan
     */
    public function deleteIklanAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        $id = (int) $this->request->getPost('id');
        $item = $this->munaqosahIklanModel->find($id);

        if (!$item) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data iklan tidak ditemukan'
            ]);
        }

        if (($item['SourceType'] ?? 'local') === 'local' && !empty($item['FileName'])) {
            $filePath = FCPATH . 'uploads/iklan/' . $item['FileName'];
            if (file_exists($filePath) && is_file($filePath)) {
                unlink($filePath);
            }
        }

        $this->munaqosahIklanModel->delete($id);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Iklan berhasil dihapus'
        ]);
    }

    /**
     * Update preferensi & pengaturan display iklan
     */
    public function updateIklanSettingsAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request harus menggunakan AJAX'
            ]);
        }

        $sessionIdTpq = session()->get('IdTpq');
        $isPanitia = in_groups('Panitia');
        $idTpqPanitia = $isPanitia ? $this->getIdTpqFromPanitiaUsername(user()->username) : null;
        $isPanitiaTpq = (!empty($idTpqPanitia) && $idTpqPanitia != 0);

        if ($isPanitiaTpq) {
            $targetTpq = (string) $idTpqPanitia;
        } elseif (!empty($sessionIdTpq) && $sessionIdTpq != 0) {
            $targetTpq = (string) $sessionIdTpq;
        } else {
            $postedTpq = $this->request->getPost('tpq');
            if ($postedTpq === null || $postedTpq === '' || $postedTpq === '0') {
                $targetTpq = '0';
            } else {
                $targetTpq = (string) $postedTpq;
            }
        }

        $configIdTpq = ($targetTpq === '0') ? '0' : $targetTpq;

        $configs = [
            'Monitoring_Iklan_Interval'     => ['value' => (string) ($this->request->getPost('iklan_interval') ?? '10'), 'type' => 'number'],
            'Monitoring_Iklan_Mode'         => ['value' => (string) ($this->request->getPost('iklan_mode') ?? 'loop'), 'type' => 'text'],
            'Monitoring_Iklan_SingleId'     => ['value' => (string) ($this->request->getPost('iklan_single_id') ?? '0'), 'type' => 'number'],
            'Monitoring_Iklan_VideoEnabled' => ['value' => (string) ($this->request->getPost('iklan_video_enabled') ?? '0'), 'type' => 'boolean'],
            'Monitoring_Header_Format'      => ['value' => (string) ($this->request->getPost('header_format') ?? 'A'), 'type' => 'text'],
            'Monitoring_Iklan_Fit'          => ['value' => (string) ($this->request->getPost('iklan_fit') ?? 'contain_blur'), 'type' => 'text'],
        ];

        if ($this->request->getPost('iklan_enabled') !== null) {
            $configs['Monitoring_Iklan_Enabled'] = ['value' => (string) $this->request->getPost('iklan_enabled'), 'type' => 'boolean'];
        }

        if ($this->request->getPost('iklan_sound_enabled') !== null) {
            $configs['Monitoring_Iklan_SoundEnabled'] = ['value' => (string) $this->request->getPost('iklan_sound_enabled'), 'type' => 'boolean'];
        }

        if ($this->request->getPost('iklan_volume') !== null) {
            $configs['Monitoring_Iklan_Volume'] = ['value' => (string) $this->request->getPost('iklan_volume'), 'type' => 'number'];
        }

        $table = $this->db->table('tbl_munaqosah_konfigurasi');

        foreach ($configs as $key => $cfg) {
            $existing = $table->where('IdTpq', $configIdTpq)->where('SettingKey', $key)->get()->getRowArray();
            $table->resetQuery();

            if ($existing) {
                $table->where('id', $existing['id'])->update([
                    'SettingValue' => $cfg['value'],
                    'UpdatedAt'    => date('Y-m-d H:i:s')
                ]);
                $table->resetQuery();
            } else {
                $table->insert([
                    'IdTpq'        => $configIdTpq,
                    'SettingKey'   => $key,
                    'SettingValue' => $cfg['value'],
                    'SettingType'  => $cfg['type'],
                    'Description'  => 'Setting ' . $key,
                    'CreatedAt'    => date('Y-m-d H:i:s'),
                    'UpdatedAt'    => date('Y-m-d H:i:s')
                ]);
                $table->resetQuery();
            }
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Pengaturan iklan berhasil disimpan'
        ]);
    }
}

