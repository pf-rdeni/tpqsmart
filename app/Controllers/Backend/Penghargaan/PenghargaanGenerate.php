<?php

namespace App\Controllers\Backend\Penghargaan;

use App\Controllers\BaseController;
use App\Helpers\PenghargaanHelper;
use App\Models\HelpFunctionModel;
use App\Models\Backend\Penghargaan\PenghargaanJenisModel;
use App\Models\Backend\Penghargaan\PenghargaanJenjangModel;
use App\Models\Backend\Penghargaan\PenghargaanKriteriaModel;
use App\Models\Backend\Penghargaan\PenghargaanPenerimaModel;
use App\Models\Backend\Penghargaan\PenghargaanSertifikatModel;
use App\Models\Backend\Penghargaan\PenghargaanSettingModel;

/**
 * Controller Generate Penghargaan Otomatis & Konfirmasi Penerima.
 */
class PenghargaanGenerate extends BaseController
{
    protected $jenisModel;
    protected $kriteriaModel;
    protected $jenjangModel;
    protected $settingModel;
    protected $sertifikatModel;
    protected $penerimaModel;
    protected $helpFunction;

    public function __construct()
    {
        $this->jenisModel      = new PenghargaanJenisModel();
        $this->kriteriaModel   = new PenghargaanKriteriaModel();
        $this->jenjangModel    = new PenghargaanJenjangModel();
        $this->settingModel    = new PenghargaanSettingModel();
        $this->sertifikatModel = new PenghargaanSertifikatModel();
        $this->penerimaModel   = new PenghargaanPenerimaModel();
        $this->helpFunction    = new HelpFunctionModel();
    }

    private function isAdminUser(): bool
    {
        $idTpq = (string) (session()->get('IdTpq') ?? '0');
        return (function_exists('in_groups') && in_groups('Admin')) || $idTpq === '0' || $idTpq === '';
    }

    private function isJenisAlreadyGenerated(string $idTpq, int $idJenis, string $idTahunAjaran, string $semester): bool
    {
        return $this->sertifikatModel
            ->where('IdTpq', $idTpq)
            ->where('IdJenis', $idJenis)
            ->where('IdTahunAjaran', $idTahunAjaran)
            ->where('Semester', $semester)
            ->where('Status !=', 'dibatal')
            ->countAllResults() > 0;
    }

    /**
     * Form pilih parameter Generate Penghargaan.
     */
    public function index()
    {
        $idTpq         = (string) (session()->get('IdTpq') ?? '0');
        $idTahunAjaran = session()->get('IdTahunAjaran') ?: $this->helpFunction->getTahunAjaranSaatIni();
        $roleCtx       = PenghargaanHelper::getRoleContext($idTahunAjaran);
        $isAdmin       = $this->isAdminUser();

        if ($roleCtx['isGuruOnly'] && !$roleCtx['isWaliKelas']) {
            return redirect()->to(base_url('backend/penghargaan/dashboard'))
                ->with('error', 'Hanya Wali Kelas atau Operator/Admin yang diizinkan melakukan generate penghargaan.');
        }

        $setting       = $this->settingModel->getOrCreateByTpq($idTpq);
        $listJenis     = $this->jenisModel->getAvailableByTpq($idTpq, true, $isAdmin);
        $listKelas     = array_values(array_filter($this->helpFunction->getDataKelas(), static function ($k) {
            return stripos((string) ($k['NamaKelas'] ?? ''), 'alumni') === false;
        }));
        $jenjangRows   = $this->jenjangModel->getWithKelasByTpq($idTpq, true);

        if ($roleCtx['isGuruOnly']) {
            $listKelas = array_values(array_filter($listKelas, static function ($k) use ($roleCtx) {
                return in_array((string) ($k['IdKelas'] ?? ''), $roleCtx['waliKelasIds'], true);
            }));
            $listJenis = array_values(array_filter($listJenis, static function ($j) {
                return !in_array($j['Kode'] ?? '', ['AKD-02', 'HAD-03', 'GAB-02', 'KHS-02'], true);
            }));
        }

        // Kelompokkan nama jenjang unik
        $listJenjang = [];
        foreach ($jenjangRows as $r) {
            $listJenjang[$r['NamaJenjang']] = $r['NamaJenjang'];
        }

        // Daftar tahun ajaran dari tbl_kelas_santri
        $db = \Config\Database::connect();
        $tahunAjaranList = $db->table('tbl_kelas_santri')
            ->select('IdTahunAjaran')
            ->distinct()
            ->orderBy('IdTahunAjaran', 'DESC')
            ->get()
            ->getResultArray();

        // Peta jenis penghargaan yang sudah digenerate (non-dibatal) per Tahun Ajaran & Semester
        $usedRows = $db->table('tbl_penghargaan_sertifikat')
            ->select('IdJenis, IdTahunAjaran, Semester')
            ->where('IdTpq', $idTpq)
            ->where('Status !=', 'dibatal')
            ->get()
            ->getResultArray();

        $usedJenisMap = [];
        foreach ($usedRows as $ur) {
            $key = $ur['IdTahunAjaran'] . '|' . $ur['Semester'];
            $usedJenisMap[$key][] = (int) $ur['IdJenis'];
        }

        return view('backend/penghargaan/generate/form', [
            'page_title'      => 'Generate Penghargaan Otomatis',
            'roleCtx'         => $roleCtx,
            'idTahunAjaran'   => $idTahunAjaran,
            'setting'         => $setting,
            'listJenis'       => $listJenis,
            'listKelas'       => $listKelas,
            'listJenjang'     => array_values($listJenjang),
            'tahunAjaranList' => $tahunAjaranList,
            'usedJenisMap'    => $usedJenisMap,
        ]);
    }

    /**
     * Hitung kandidat penerima dan tampilkan halaman Preview Konfirmasi.
     */
    public function preview()
    {
        $idTpq         = (string) (session()->get('IdTpq') ?? '0');
        $idJenis       = (int) $this->request->getPost('IdJenis');
        $idTahunAjaran = trim((string) $this->request->getPost('IdTahunAjaran'));
        $semester      = trim((string) $this->request->getPost('Semester'));
        $momen         = trim((string) $this->request->getPost('Momen'));
        $scope         = trim((string) $this->request->getPost('Scope')); // 'kelas' | 'jenjang' | 'semua'
        $namaJenjang   = $scope === 'jenjang' ? trim((string) $this->request->getPost('NamaJenjang')) : null;

        $roleCtx = PenghargaanHelper::getRoleContext($idTahunAjaran);
        if ($roleCtx['isGuruOnly']) {
            if (!$roleCtx['isWaliKelas']) {
                return redirect()->to(base_url('backend/penghargaan/dashboard'))
                    ->with('error', 'Akses ditolak: Hanya Wali Kelas yang dapat men-generate penghargaan kelas.');
            }
            $scope       = 'kelas';
            $namaJenjang = null;
        }

        $selectedKelas = [];
        if ($scope === 'kelas') {
            $rawKelas = $this->request->getPost('IdKelas');
            $rawArr   = is_array($rawKelas) ? $rawKelas : (trim((string) $rawKelas) !== '' ? [trim((string) $rawKelas)] : []);
            $rawArr   = array_values(array_filter(array_map('strval', $rawArr), static fn($v) => $v !== ''));

            $allKelas = array_values(array_filter($this->helpFunction->getDataKelas(), static function ($k) {
                return stripos((string) ($k['NamaKelas'] ?? ''), 'alumni') === false;
            }));
            $allKelasIds = array_map(static fn($k) => (string) $k['IdKelas'], $allKelas);

            if ($roleCtx['isGuruOnly']) {
                $allowedIds = array_values(array_intersect($allKelasIds, array_map('strval', $roleCtx['waliKelasIds'])));
                if (in_array('__ALL__', $rawArr, true)) {
                    $selectedKelas = $allowedIds;
                } else {
                    foreach ($rawArr as $klsId) {
                        if (!in_array($klsId, $allowedIds, true)) {
                            return redirect()->back()->with('error', 'Anda hanya diizinkan men-generate penghargaan untuk kelas wali Anda sendiri.');
                        }
                    }
                    $selectedKelas = $rawArr;
                }
            } else {
                $selectedKelas = in_array('__ALL__', $rawArr, true)
                    ? $allKelasIds
                    : array_values(array_intersect($rawArr, $allKelasIds));
            }
        }

        $jenis = $this->jenisModel->find($idJenis);
        if (!$jenis) {
            return redirect()->back()->with('error', 'Jenis penghargaan tidak ditemukan.');
        }

        $isAdmin = $this->isAdminUser();
        if (!$isAdmin && !empty($jenis['IsAdminOnly'])) {
            return redirect()->back()->with('error', 'Jenis penghargaan ini hanya dapat dibuat oleh Admin.');
        }

        if ($this->isJenisAlreadyGenerated($idTpq, $idJenis, $idTahunAjaran, $semester)) {
            return redirect()->back()->with('error', "Jenis penghargaan \"{$jenis['NamaPenghargaan']}\" sudah pernah di-generate pada Tahun Ajaran {$idTahunAjaran} Semester {$semester}.");
        }

        if ($scope === 'kelas' && empty($selectedKelas)) {
            return redirect()->back()->with('error', 'Silakan pilih minimal satu kelas terlebih dahulu.');
        }
        if ($scope === 'jenjang' && empty($namaJenjang)) {
            return redirect()->back()->with('error', 'Silakan pilih jenjang terlebih dahulu.');
        }

        $setting  = $this->settingModel->getOrCreateByTpq($idTpq);
        $kriteria = $this->kriteriaModel->getByJenisAndTpq($idJenis, $idTpq, $idTahunAjaran);

        if ($scope === 'kelas') {
            $kandidat = [];
            foreach ($selectedKelas as $klsId) {
                $perKelas = PenghargaanHelper::kalkulasiKandidat(
                    $jenis,
                    $kriteria,
                    $setting,
                    $idTpq,
                    $idTahunAjaran,
                    $semester,
                    (string) $klsId,
                    null
                );
                if (!empty($perKelas)) {
                    $kandidat = array_merge($kandidat, $perKelas);
                }
            }
        } else {
            $kandidat = PenghargaanHelper::kalkulasiKandidat(
                $jenis,
                $kriteria,
                $setting,
                $idTpq,
                $idTahunAjaran,
                $semester,
                null,
                $namaJenjang
            );
        }

        return view('backend/penghargaan/generate/preview_penerima', [
            'page_title'    => 'Preview Kandidat Penerima Penghargaan',
            'jenis'         => $jenis,
            'setting'       => $setting,
            'idTahunAjaran' => $idTahunAjaran,
            'semester'      => $semester,
            'momen'         => $momen,
            'scope'         => $scope,
            'idKelas'       => count($selectedKelas) === 1 ? $selectedKelas[0] : implode(',', $selectedKelas),
            'namaJenjang'   => $namaJenjang,
            'kandidat'      => $kandidat,
        ]);
    }

    /**
     * Simpan batch sertifikat (status: draft) dan daftar penerima terpilih.
     */
    public function store()
    {
        $idTpq         = (string) (session()->get('IdTpq') ?? '0');
        $idJenis       = (int) $this->request->getPost('IdJenis');
        $idTahunAjaran = trim((string) $this->request->getPost('IdTahunAjaran'));
        $semester          = trim((string) $this->request->getPost('Semester'));
        $momen             = trim((string) $this->request->getPost('Momen'));
        $tanggalSertifikat = trim((string) $this->request->getPost('TanggalSertifikat')) ?: date('Y-m-d');
        $selected          = $this->request->getPost('selected');
        $rows          = $this->request->getPost('rows');

        $roleCtx = PenghargaanHelper::getRoleContext($idTahunAjaran);
        if ($roleCtx['isGuruOnly']) {
            if (!$roleCtx['isWaliKelas']) {
                return redirect()->to(base_url('backend/penghargaan/dashboard'))
                    ->with('error', 'Akses ditolak: Hanya Wali Kelas yang diizinkan menyimpan generate penghargaan.');
            }
            if (is_array($selected) && is_array($rows)) {
                foreach ($selected as $idx) {
                    $kls = (string) ($rows[$idx]['IdKelas'] ?? '');
                    if (!in_array($kls, $roleCtx['waliKelasIds'], true)) {
                        return redirect()->to(base_url('backend/penghargaan/generate'))
                            ->with('error', 'Terdapat santri di luar kelas wali Anda.');
                    }
                }
            }
        }

        if (!$idJenis || empty($selected) || !is_array($selected) || empty($rows)) {
            return redirect()->to(base_url('backend/penghargaan/generate'))
                ->with('error', 'Minimal 1 santri penerima harus dipilih untuk disimpan.');
        }

        $jenis = $this->jenisModel->find($idJenis);
        if (!$jenis || (!$this->isAdminUser() && !empty($jenis['IsAdminOnly']))) {
            return redirect()->to(base_url('backend/penghargaan/generate'))
                ->with('error', 'Jenis penghargaan tidak valid atau hanya dapat dibuat oleh Admin.');
        }

        if ($this->isJenisAlreadyGenerated($idTpq, $idJenis, $idTahunAjaran, $semester)) {
            return redirect()->to(base_url('backend/penghargaan/generate'))
                ->with('error', "Gagal menyimpan: Jenis penghargaan ini sudah pernah di-generate pada Tahun Ajaran {$idTahunAjaran} Semester {$semester}.");
        }

        $setting = $this->settingModel->getOrCreateByTpq($idTpq);
        $format  = $setting['FormatNomorSeri'] ?: 'TPQ/SNRT/{TAHUN}/{NO}';
        $userId  = function_exists('user_id') ? user_id() : null;

        $db = \Config\Database::connect();
        $db->transStart();

        $idSertifikat = $this->sertifikatModel->insert([
            'IdTpq'             => $idTpq,
            'IdJenis'           => $idJenis,
            'IdTemplate'        => null,
            'IdTahunAjaran'     => $idTahunAjaran,
            'Semester'          => $semester,
            'Momen'             => $momen ?: 'ganjil',
            'TanggalSertifikat' => $tanggalSertifikat,
            'TanggalGenerate'   => date('Y-m-d H:i:s'),
            'GeneratedBy'       => $userId,
            'Status'            => 'draft',
        ], true);

        // Hitung nomor urut terakhir agar nomor seri tidak bentrok
        $lastCount = $this->penerimaModel->where('IdTpq', $idTpq)->countAllResults();
        $urutan    = $lastCount + 1;

        foreach ($selected as $idx) {
            if (!isset($rows[$idx])) {
                continue;
            }
            $r         = $rows[$idx];
            $nomorSeri = PenghargaanHelper::generateNomorSeri($format, 'TPQ' . $idTpq, $semester, $urutan++) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
            $token     = bin2hex(random_bytes(5));

            $this->penerimaModel->insert([
                'IdTpq'           => $idTpq,
                'IdSertifikat'    => $idSertifikat,
                'IdSantri'        => (string) ($r['IdSantri'] ?? ''),
                'IdKelas'         => (string) ($r['IdKelas'] ?? ''),
                'IdJenjang'       => null,
                'Peringkat'       => (int) ($r['Peringkat'] ?? 0),
                'NilaiRataRata'   => (float) ($r['NilaiRataRata'] ?? 0),
                'PersenKehadiran' => (float) ($r['PersenKehadiran'] ?? 0),
                'SkorGabungan'    => (float) ($r['SkorGabungan'] ?? 0),
                'CatatanKhusus'   => trim((string) ($r['CatatanKhusus'] ?? '')),
                'NomorSeri'       => $nomorSeri,
                'TokenVerifikasi' => $token,
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to(base_url('backend/penghargaan/generate'))
                ->with('error', 'Terjadi kesalahan saat menyimpan data penerima penghargaan.');
        }

        return redirect()->to(base_url('backend/penghargaan/dashboard'))
            ->with('success', 'Batch penghargaan berhasil disimpan sebagai Draft (' . count($selected) . ' penerima).');
    }
}
