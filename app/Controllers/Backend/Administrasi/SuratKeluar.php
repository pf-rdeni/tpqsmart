<?php

namespace App\Controllers\Backend\Administrasi;

use App\Controllers\BaseController;
use App\Models\Administrasi\SuratModel;
use App\Models\Administrasi\SuratTemplateModel;
use App\Models\Administrasi\SuratKategoriModel;
use App\Models\Administrasi\SuratNomorModel;
use App\Models\Administrasi\SuratPenerimaModel;
use App\Models\Administrasi\SuratLampiranModel;
use App\Models\Administrasi\SuratTujuanMasterModel;
use App\Models\Administrasi\SuratKopCustomModel;
use App\Models\GuruModel;
use App\Models\TpqModel;
use App\Models\HelpFunctionModel;
use App\Models\QrCodeModel;
use Mpdf\Mpdf;
use Dompdf\Dompdf;
use Dompdf\Options;
use ZipArchive;

class SuratKeluar extends BaseController
{
    protected $suratModel;
    protected $templateModel;
    protected $kategoriModel;
    protected $nomorModel;
    protected $penerimaModel;
    protected $lampiranModel;
    protected $tujuanMasterModel;
    protected $kopCustomModel;
    protected $guruModel;
    protected $tpqModel;
    protected $helpFunction;
    protected $qrCodeModel;

    public function __construct()
    {
        $this->suratModel        = new SuratModel();
        $this->templateModel     = new SuratTemplateModel();
        $this->kategoriModel     = new SuratKategoriModel();
        $this->nomorModel        = new SuratNomorModel();
        $this->penerimaModel     = new SuratPenerimaModel();
        $this->lampiranModel     = new SuratLampiranModel();
        $this->tujuanMasterModel = new SuratTujuanMasterModel();
        $this->kopCustomModel    = new SuratKopCustomModel();
        $this->guruModel         = new GuruModel();
        $this->tpqModel          = new TpqModel();
        $this->helpFunction      = new HelpFunctionModel();
        $this->qrCodeModel       = new QrCodeModel();
        helper(['kop_surat']);
    }

    /**
     * Arsip Surat Keluar (Index)
     */
    public function index()
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $kategoriId = $this->request->getGet('kategori');
        $status     = $this->request->getGet('status');

        $builder = $this->suratModel->select('tbl_surat.*, k.NamaKategori, k.Kode as KodeKategori, k.Warna as WarnaKategori, t.NamaTpq,
                                            COUNT(p.Id) as TotalPenerima,
                                            SUM(CASE WHEN p.OpenedAt IS NOT NULL OR p.OpenCount > 0 THEN 1 ELSE 0 END) as TotalViewer,
                                            COALESCE(SUM(p.OpenCount), 0) as TotalOpenCount')
                                    ->join('tbl_surat_kategori k', 'k.Id = tbl_surat.IdKategori', 'left')
                                    ->join('tbl_tpq t', 't.IdTpq = tbl_surat.IdTpq', 'left')
                                    ->join('tbl_surat_penerima p', 'p.IdSurat = tbl_surat.Id', 'left')
                                    ->where('tbl_surat.JenisSurat', 'Keluar');

        if (!$isAdmin && !empty($idTpq)) {
            $builder->where('tbl_surat.IdTpq', $idTpq);
        }

        if (!empty($kategoriId)) {
            $builder->where('tbl_surat.IdKategori', $kategoriId);
        }

        if (!empty($status)) {
            $builder->where('tbl_surat.Status', $status);
        }

        $suratList = $builder->groupBy('tbl_surat.Id')
                             ->orderBy('tbl_surat.Id', 'DESC')
                             ->findAll();

        $kategoriList = $this->kategoriModel->getByJenis('Keluar');

        $data = [
            'page_title'   => 'Arsip Surat Keluar',
            'suratList'    => $suratList,
            'kategoriList' => $kategoriList,
            'idTpq'        => $idTpq,
            'isAdmin'      => $isAdmin,
        ];

        return view('backend/administrasi/surat_keluar/index', $data);
    }

    /**
     * Wizard Pembuatan Surat Baru (5 Langkah)
     */
    public function buat()
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $templates = $this->templateModel->getActiveByTpq($isAdmin ? null : $idTpq);
        $kategori  = $this->kategoriModel->getByJenis('Keluar');
        $kopCustom = $this->kopCustomModel->where('IsActive', 1)->findAll();

        // Data Guru untuk pilihan Tanda Tangan & Penerima
        $guruList = $this->getGuruListForSurat($idTpq, $isAdmin);

        // Data Kelas untuk filter santri
        $db = \Config\Database::connect();
        $kelasList = $db->table('tbl_kelas')->orderBy('NamaKelas', 'ASC')->get()->getResultArray();

        // Tujuan Master
        $tujuanMaster = $this->tujuanMasterModel->getByTpq($isAdmin ? null : $idTpq);

        $listTpq = $this->helpFunction->getDataTpq(false);

        $data = [
            'page_title'   => 'Buat Surat Keluar Baru',
            'surat'        => null,
            'penerima'     => [],
            'lampiranList' => [],
            'isEdit'       => false,
            'isDuplicate'  => false,
            'templates'    => $templates,
            'kategori'     => $kategori,
            'kopCustom'    => $kopCustom,
            'guruList'     => $guruList,
            'kelasList'    => $kelasList,
            'tujuanMaster' => $tujuanMaster,
            'listTpq'      => $listTpq,
            'idTpq'        => $idTpq,
            'isAdmin'      => $isAdmin,
            'hasMda'       => $this->hasMdaSetting($idTpq, $isAdmin),
        ];

        return view('backend/administrasi/surat_keluar/wizard', $data);
    }

    /**
     * Edit Surat Keluar (Fase 4)
     */
    public function edit($id = null)
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $surat = $this->suratModel->find($id);
        if (!$surat) {
            return redirect()->to(base_url('backend/administrasi/surat-keluar'))->with('error', 'Surat tidak ditemukan');
        }

        if (!$isAdmin && $surat['IdTpq'] != $idTpq) {
            return redirect()->to(base_url('backend/administrasi/surat-keluar'))->with('error', 'Akses ditolak');
        }

        $penerima     = $this->penerimaModel->getBySurat($id);
        $lampiranList = $this->lampiranModel->getBySurat((int)$id);
        $templates    = $this->templateModel->getActiveByTpq($isAdmin ? null : $idTpq);
        $kategori     = $this->kategoriModel->getByJenis('Keluar');
        $kopCustom    = $this->kopCustomModel->where('IsActive', 1)->findAll();

        $guruList = $this->getGuruListForSurat($idTpq, $isAdmin, $surat);

        $db = \Config\Database::connect();
        $kelasList    = $db->table('tbl_kelas')->orderBy('NamaKelas', 'ASC')->get()->getResultArray();
        $tujuanMaster = $this->tujuanMasterModel->getByTpq($isAdmin ? null : $idTpq);
        $listTpq      = $this->helpFunction->getDataTpq(false);

        $templateSurat = !empty($surat['IdTemplate']) ? $this->templateModel->find($surat['IdTemplate']) : null;

        $data = [
            'page_title'    => 'Edit Surat Keluar',
            'surat'         => $surat,
            'templateSurat' => $templateSurat,
            'penerima'      => $penerima,
            'lampiranList'  => $lampiranList,
            'isEdit'        => true,
            'isDuplicate'   => false,
            'templates'     => $templates,
            'kategori'      => $kategori,
            'kopCustom'     => $kopCustom,
            'guruList'      => $guruList,
            'kelasList'     => $kelasList,
            'tujuanMaster'  => $tujuanMaster,
            'listTpq'       => $listTpq,
            'idTpq'         => $idTpq,
            'isAdmin'       => $isAdmin,
            'hasMda'        => $this->hasMdaSetting($idTpq, $isAdmin),
        ];

        return view('backend/administrasi/surat_keluar/wizard', $data);
    }

    /**
     * Duplikat Surat Keluar (Fase 4)
     */
    public function duplikat($id = null)
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $surat = $this->suratModel->find($id);
        if (!$surat) {
            return redirect()->to(base_url('backend/administrasi/surat-keluar'))->with('error', 'Surat sumber tidak ditemukan');
        }

        if (!$isAdmin && $surat['IdTpq'] != $idTpq) {
            return redirect()->to(base_url('backend/administrasi/surat-keluar'))->with('error', 'Akses ditolak');
        }

        $penerima     = $this->penerimaModel->getBySurat($id);
        $lampiranList = $this->lampiranModel->getBySurat((int)$id);

        // Reset atribut khusus untuk duplikasi
        $surat['Id']         = null;
        $surat['Tanggal']    = date('Y-m-d');
        $surat['TanggalTtd'] = date('Y-m-d');
        $surat['NomorSurat'] = ''; // Di-generate baru

        $templates    = $this->templateModel->getActiveByTpq($isAdmin ? null : $idTpq);
        $kategori     = $this->kategoriModel->getByJenis('Keluar');
        $kopCustom    = $this->kopCustomModel->where('IsActive', 1)->findAll();

        $guruList = $this->getGuruListForSurat($idTpq, $isAdmin, $surat);

        $db = \Config\Database::connect();
        $kelasList    = $db->table('tbl_kelas')->orderBy('NamaKelas', 'ASC')->get()->getResultArray();
        $tujuanMaster = $this->tujuanMasterModel->getByTpq($isAdmin ? null : $idTpq);
        $listTpq      = $this->helpFunction->getDataTpq(false);

        $templateSurat = !empty($surat['IdTemplate']) ? $this->templateModel->find($surat['IdTemplate']) : null;

        $data = [
            'page_title'    => 'Duplikasi Surat Keluar',
            'surat'         => $surat,
            'templateSurat' => $templateSurat,
            'penerima'      => $penerima,
            'lampiranList'  => $lampiranList,
            'isEdit'        => false,
            'isDuplicate'   => true,
            'templates'     => $templates,
            'kategori'      => $kategori,
            'kopCustom'     => $kopCustom,
            'guruList'      => $guruList,
            'kelasList'     => $kelasList,
            'tujuanMaster'  => $tujuanMaster,
            'listTpq'       => $listTpq,
            'idTpq'         => $idTpq,
            'isAdmin'       => $isAdmin,
            'hasMda'        => $this->hasMdaSetting($idTpq, $isAdmin),
        ];

        return view('backend/administrasi/surat_keluar/wizard', $data);
    }

    /**
     * AJAX: Ambil detail template
     */
    public function ajaxGetTemplate($id = null)
    {
        $template = $this->templateModel->find($id);
        if (!$template) {
            return $this->response->setJSON(['success' => false, 'message' => 'Template tidak ditemukan']);
        }

        // Ambil info kategori
        $kategori = $this->kategoriModel->find($template['IdKategori']);
        $template['KodeKategori'] = $kategori['Kode'] ?? 'SURAT';

        return $this->response->setJSON(['success' => true, 'template' => $template]);
    }

    /**
     * AJAX: Ambil daftar penerima dinamis (Guru / Santri / Tujuan Master)
     */
    public function ajaxGetRecipients()
    {
        $type    = $this->request->getGet('type');
        $idTpq   = session()->get('IdTpq');
        $idKelas = $this->request->getGet('id_kelas');
        $db      = \Config\Database::connect();

        $results = [];

        if ($type === 'guru') {
            $builder = $db->table('tbl_guru')
                          ->select('IdGuru as id, Nama as nama, JenisKelamin, Jabatan, TempatTugas as info, NoHp as kontak')
                          ->where('Status', 1);
            if (!empty($idTpq)) {
                $builder->where('IdTpq', $idTpq);
            }
            $raw = $builder->orderBy('Nama', 'ASC')->get()->getResultArray();
            foreach ($raw as $r) {
                $jkRaw = strtolower(trim($r['JenisKelamin'] ?? ''));
                $sapaan = (strpos($jkRaw, 'l') === 0)
                    ? 'Ustadz'
                    : ((strpos($jkRaw, 'p') === 0) ? 'Ustadzah' : 'Ustadz/Ustadzah');
                $results[] = [
                    'id'              => $r['id'],
                    'nama'            => formatNamaGelar($r['nama']),
                    'info'            => $r['info'],
                    'jabatan'         => $r['Jabatan'] ?? '',
                    'tempat_tugas'    => $r['info'] ?? '',
                    'jenis_kelamin'   => $r['JenisKelamin'] ?? '',
                    'sapaan_otomatis' => $sapaan,
                    'kontak'          => $r['kontak']
                ];
            }
        } 
        elseif ($type === 'wali_santri' || $type === 'santri') {
            $builder = $db->table('tbl_santri_baru s')
                          ->select('s.IdSantri as id, s.NamaSantri, s.NamaAyah, s.NamaIbu, s.NamaWali, s.NoHpSantri, s.NoHpAyah, COALESCE(k_ks.NamaKelas, k.NamaKelas) as NamaKelas')
                          ->join('tbl_kelas k', 'k.IdKelas = s.IdKelas', 'left')
                          ->join('tbl_kelas_santri ks', 'ks.IdSantri = s.IdSantri AND ks.Status = 1', 'left')
                          ->join('tbl_kelas k_ks', 'k_ks.IdKelas = ks.IdKelas', 'left')
                          ->where('s.Active', 1);

            if (!empty($idTpq)) {
                $builder->where('s.IdTpq', $idTpq);
            }
            if (!empty($idKelas)) {
                $builder->groupStart()
                        ->where('s.IdKelas', $idKelas)
                        ->orWhere('ks.IdKelas', $idKelas)
                        ->groupEnd();
            }

            $raw = $builder->groupBy('s.IdSantri')->orderBy('s.NamaSantri', 'ASC')->get()->getResultArray();

            foreach ($raw as $r) {
                $waliName   = !empty($r['NamaAyah']) ? $r['NamaAyah'] : (!empty($r['NamaIbu']) ? $r['NamaIbu'] : (!empty($r['NamaWali']) ? $r['NamaWali'] : 'Orang Tua / Wali'));
                $sapaanWali = !empty($r['NamaAyah']) ? 'Bapak' : (!empty($r['NamaIbu']) ? 'Ibu' : 'Bapak/Ibu');
                $kontak     = !empty($r['NoHpAyah']) ? $r['NoHpAyah'] : $r['NoHpSantri'];
                $waliFormatted   = formatNamaGelar($waliName);
                $santriFormatted = formatNamaGelar($r['NamaSantri']);

                if ($type === 'wali_santri') {
                    $results[] = [
                        'id'          => $r['id'],
                        'nama'        => $waliFormatted . ' (Wali ' . $santriFormatted . ')',
                        'info'        => 'Kelas: ' . ($r['NamaKelas'] ?: '-'),
                        'kontak'      => $kontak,
                        'santri'      => $santriFormatted,
                        'wali'        => $waliFormatted,
                        'sapaan_wali' => $sapaanWali,
                        'kelas'       => $r['NamaKelas']
                    ];
                } else {
                    $results[] = [
                        'id'     => $r['id'],
                        'nama'   => $santriFormatted,
                        'info'   => 'Kelas: ' . ($r['NamaKelas'] ?: '-'),
                        'kontak' => $kontak,
                        'santri' => $santriFormatted,
                        'wali'   => $waliFormatted,
                        'kelas'  => $r['NamaKelas']
                    ];
                }
            }
        }
        elseif ($type === 'tujuan_master' || $type === 'master') {
            $kategoriTujuan = $this->request->getGet('kategori_tujuan');
            $builder = $db->table('tbl_surat_tujuan_master')
                          ->select('Id as id, NamaTujuan as nama, JenisKelamin, Jabatan, Instansi, Alamat, Kota, NoHp as kontak, KategoriTujuan')
                          ->where('IsActive', 1);

            if (!empty($idTpq)) {
                $builder->groupStart()
                        ->where('IdTpq', $idTpq)
                        ->orWhere('IdTpq IS NULL', null, false)
                        ->orWhere('IdTpq', 0)
                        ->groupEnd();
            }

            if (!empty($kategoriTujuan)) {
                $builder->where('KategoriTujuan', $kategoriTujuan);
            }
            $raw = $builder->orderBy('NamaTujuan', 'ASC')->get()->getResultArray();
            foreach ($raw as $r) {
                $info = trim(($r['Jabatan'] ? $r['Jabatan'] . ' - ' : '') . ($r['Instansi'] ?: ''));
                $jkVal = strtoupper(trim((string)($r['JenisKelamin'] ?? '')));
                $sapaanOtomatis = ($jkVal === 'L') ? 'Bapak' : (($jkVal === 'P') ? 'Ibu' : 'Bapak/Ibu');
                $results[] = [
                    'id'              => $r['id'],
                    'nama'            => formatNamaGelar($r['nama']),
                    'jenis_kelamin'   => $jkVal,
                    'sapaan_otomatis' => $sapaanOtomatis,
                    'info'            => $info ?: ($r['Kota'] ?: '-'),
                    'jabatan'         => $r['Jabatan'] ?? '',
                    'instansi'        => $r['Instansi'] ?? '',
                    'alamat'          => $r['Alamat'] ?? '',
                    'kota'            => $r['Kota'] ?? '',
                    'kontak'          => $r['kontak'] ?? '',
                    'kategori'        => $r['KategoriTujuan'] ?? ''
                ];
            }
        }

        return $this->response->setJSON(['success' => true, 'data' => $results]);
    }

    /**
     * AJAX: Hitung nomor surat otomatis berikutnya
     */
    public function ajaxGenerateNomor()
    {
        $idTpq      = session()->get('IdTpq');
        $isAdmin    = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));
        $postIdTpq  = $this->request->getPost('id_tpq');
        $targetTpq  = $isAdmin
            ? (($postIdTpq !== null && $postIdTpq !== '') ? (string)$postIdTpq : '0')
            : (string)$idTpq;

        $idKategori = (int)$this->request->getPost('id_kategori');
        $format     = $this->request->getPost('format') ?: '[NO:3]/[KODE-TPQ]/[KODE-KAT]/[BLN-ROMAWI]/[TAHUN]';
        $tahun      = (int)date('Y');
        $bulan      = (int)date('n');

        $kategori = $this->kategoriModel->find($idKategori);
        $kodeKat  = $kategori['Kode'] ?? 'SURAT';

        if ($targetTpq === '0' || $targetTpq === '') {
            $kodeTpq = 'FKPQ';
        } else {
            $tpqData  = $this->tpqModel->find($targetTpq);
            $kodeTpq  = !empty($tpqData['NamaTpq']) ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', substr($tpqData['NamaTpq'], 0, 12))) : 'TPQ';
        }

        // Hitung counter saat ini + 1 (memperhitungkan tbl_surat_nomor & MAX UrutanNomor di tbl_surat)
        $urutan = $this->nomorModel->peekNextUrutan($targetTpq, $idKategori, $tahun, $bulan);

        $nomorSurat = $this->formatStringNomor($format, $urutan, $kodeTpq, $kodeKat, $bulan, $tahun);

        return $this->response->setJSON([
            'success'    => true,
            'nomorSurat' => $nomorSurat,
            'urutan'     => $urutan
        ]);
    }

    /**
     * AJAX: Upload file lampiran (PDF / Gambar) sebelum finalisasi
     */
    public function ajaxUploadLampiran()
    {
        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'File tidak valid atau gagal diunggah.'
            ]);
        }

        $ext = strtolower($file->getClientExtension());
        $allowedExt = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowedExt, true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Format file harus PDF, JPG, PNG, atau WEBP.'
            ]);
        }

        if ($file->getSize() > 5 * 1024 * 1024) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Ukuran file maksimal 5 MB.'
            ]);
        }

        $uploadDir = FCPATH . 'uploads/administrasi/lampiran/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $origName   = $file->getClientName();
        $size       = $file->getSize();
        $randomName = $file->getRandomName();
        $file->move($uploadDir, $randomName);

        return $this->response->setJSON([
            'success'  => true,
            'lampiran' => [
                'JenisLampiran' => 'File',
                'JudulLampiran' => pathinfo($origName, PATHINFO_FILENAME),
                'KontenHtml'    => '',
                'NamaFile'      => $origName,
                'PathFile'      => 'uploads/administrasi/lampiran/' . $randomName,
                'Ukuran'        => $size,
                'TipeFile'      => $ext,
                'Orientasi'     => 'Portrait',
            ]
        ]);
    }

    /**
     * AJAX: Siapkan lampiran dinamis Jadwal Munaqosah (Admin) / Pra-Munaqosah (Lembaga)
     * agar selalu sinkron langsung dengan data jadwal terbaru.
     */
    public function ajaxGenerateLampiranJadwal()
    {
        try {
            $idTpq   = session()->get('IdTpq');
            $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

            $idTahunAjaran = trim((string)($this->request->getPost('tahunAjaran') ?? ''));
            if (empty($idTahunAjaran)) {
                $idTahunAjaran = $this->helpFunction->getTahunAjaranSaatIni();
            }

            $typeUjian = trim((string)($this->request->getPost('typeUjian') ?? ''));
            if (!$isAdmin) {
                $typeUjian = 'pra-munaqosah';
            } elseif (!in_array($typeUjian, ['munaqosah', 'pra-munaqosah'], true)) {
                $typeUjian = 'munaqosah';
            }

            $jadwalModel = new \App\Models\MunaqosahJadwalUjianModel();
            $jadwal = $jadwalModel->getJadwalGrouped($idTahunAjaran, $typeUjian);

            if (!$isAdmin) {
                $jadwal = array_values(array_filter($jadwal, function ($item) use ($idTpq) {
                    return $item['IdTpq'] == $idTpq;
                }));
            }

            $taLabel = preg_match('/^\d{8}$/', $idTahunAjaran)
                ? 'T.A ' . substr($idTahunAjaran, 0, 4) . '/' . substr($idTahunAjaran, 4, 4)
                : $idTahunAjaran;
            $typeLabel = $typeUjian === 'pra-munaqosah' ? 'Pra-Munaqosah' : 'Munaqosah';

            if (empty($jadwal)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data jadwal ' . $typeLabel . ' ' . $taLabel . ' belum tersedia.'
                ]);
            }

            $judul = 'Jadwal Peserta Ujian ' . $typeLabel . ' ' . $taLabel;
            $markerPayload = json_encode([
                'tahunAjaran'   => $idTahunAjaran,
                'typeUjian'     => $typeUjian,
                'idTpq'         => $isAdmin ? 0 : $idTpq,
                'isFilteredTpq' => !$isAdmin,
            ], JSON_UNESCAPED_UNICODE);

            return $this->response->setJSON([
                'success'  => true,
                'lampiran' => [
                    'JenisLampiran' => 'Desain',
                    'JudulLampiran' => $judul,
                    'KontenHtml'    => '<!--DYNAMIC_JADWAL_MUNAQOSAH:' . $markerPayload . '-->',
                    'NamaFile'      => '',
                    'PathFile'      => '',
                    'Ukuran'        => 0,
                    'TipeFile'      => '',
                    'Orientasi'     => 'Landscape',
                ]
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Error in ajaxGenerateLampiranJadwal: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyiapkan lampiran jadwal: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * AJAX: Preview HTML Surat (Step 7)
     */
    public function ajaxPreviewHtml()
    {
        $postData = $this->request->getPost();
        $penerimaPreview = null;
        if (!empty($postData['PenerimaFirst'])) {
            $decodedFirst = is_string($postData['PenerimaFirst'])
                ? json_decode($postData['PenerimaFirst'], true)
                : $postData['PenerimaFirst'];
            if (is_array($decodedFirst)) {
                $penerimaPreview = $decodedFirst;
            }
        }
        $rendered = $this->prepareSuratViewData($postData, $penerimaPreview);

        $lampiranRaw = $postData['LampiranList'] ?? '[]';
        $lampiranList = is_string($lampiranRaw) ? json_decode($lampiranRaw, true) : $lampiranRaw;
        $rendered['lampiranList'] = is_array($lampiranList) ? $lampiranList : [];

        return $this->response->setJSON([
            'success' => true,
            'html'    => view('backend/administrasi/surat_keluar/pdf/surat_template_pdf', $rendered)
        ]);
    }

    /**
     * Simpan Surat (Draft atau Final)
     */
    public function simpan()
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $rules = [
            'IdTemplate' => 'required|numeric',
            'Hal'        => 'required|min_length[3]',
            'NomorSurat' => 'required',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $this->validator->getErrors()
            ]);
        }

        try {

        $postTpq    = $this->request->getPost('IdTpq');
        $targetTpq  = $isAdmin ? (($postTpq !== null && $postTpq !== '') ? (string)$postTpq : '0') : (string)$idTpq;
        $idTemplate = (int)$this->request->getPost('IdTemplate');
        $template   = $this->templateModel->find($idTemplate);
        $idKategori = (int)($template['IdKategori'] ?? $this->request->getPost('IdKategori') ?? 1);
        $status     = $this->request->getPost('Status') ?: 'Final'; // Langsung Final sesuai instruksi

        $tahun  = (int)date('Y');
        $bulan  = (int)date('n');
        $nomorSuratInput = trim((string)$this->request->getPost('NomorSurat'));
        $urutan = (int)$this->request->getPost('UrutanNomor');
        if (preg_match('/^(\d+)/', $nomorSuratInput, $m) && (int)$m[1] > 0) {
            $urutan = (int)$m[1];
        }
        if ($urutan <= 0) {
            $urutan = 1;
        }

        // Ambil data penerima list jika ada
        $penerimaList = $this->request->getPost('PenerimaList');
        if (!empty($penerimaList) && is_string($penerimaList)) {
            $penerimaList = json_decode($penerimaList, true);
        }

        $tujuanNama    = formatNamaGelar($this->request->getPost('TujuanNama'));
        $tujuanJabatan = $this->request->getPost('TujuanJabatan');
        if (empty($tujuanNama) && !empty($penerimaList) && is_array($penerimaList) && !empty($penerimaList[0]['nama'])) {
            $tujuanNama    = formatNamaGelar($penerimaList[0]['nama']);
            $tujuanJabatan = $penerimaList[0]['jabatan'] ?? '';
        }

        $sumberKopPost   = $this->request->getPost('SumberKop') ?: null;
        $idKopCustomPost = ($sumberKopPost === 'Kepanitiaan' && !empty($this->request->getPost('IdKopCustom')))
            ? (int)$this->request->getPost('IdKopCustom')
            : null;

        $suratData = [
            'IdTpq'            => $targetTpq,
            'IdTemplate'       => $idTemplate,
            'IdKategori'       => $idKategori,
            'SumberKop'        => $sumberKopPost,
            'IdKopCustom'      => $idKopCustomPost,
            'UkuranKertas'     => $this->request->getPost('UkuranKertas') ?: null,
            'Orientasi'        => $this->request->getPost('Orientasi') ?: null,
            'MarginAtas'       => $this->request->getPost('MarginAtas') !== '' ? $this->request->getPost('MarginAtas') : null,
            'MarginBawah'      => $this->request->getPost('MarginBawah') !== '' ? $this->request->getPost('MarginBawah') : null,
            'MarginKiri'       => $this->request->getPost('MarginKiri') !== '' ? $this->request->getPost('MarginKiri') : null,
            'MarginKanan'      => $this->request->getPost('MarginKanan') !== '' ? $this->request->getPost('MarginKanan') : null,
            'FontFamily'       => $this->request->getPost('FontFamily') ?: null,
            'FontSize'         => $this->request->getPost('FontSize') !== '' ? $this->request->getPost('FontSize') : null,
            'JenisSurat'       => 'Keluar',
            'NomorSurat'       => $this->request->getPost('NomorSurat'),
            'UrutanNomor'      => $urutan,
            'Tahun'            => $tahun,
            'Bulan'            => $bulan,
            'Tanggal'          => $this->request->getPost('Tanggal') ?: date('Y-m-d'),
            'Hal'              => $this->request->getPost('Hal'),
            'Lampiran'         => $this->request->getPost('Lampiran'),
            'IdTujuanMaster'   => $this->request->getPost('IdTujuanMaster') ?: null,
            'TujuanNama'       => $tujuanNama,
            'TujuanJabatan'    => $tujuanJabatan,
            'TujuanInstansi'   => $this->request->getPost('TujuanInstansi'),
            'TujuanAlamat'     => $this->request->getPost('TujuanAlamat'),
            'TujuanKota'       => $this->request->getPost('TujuanKota') ?: 'Tempat',
            'TujuanConfig'     => $this->request->getPost('TujuanConfig') ?: null,
            'IsiSurat'         => $this->request->getPost('IsiSurat'),
            'TempatTtd'              => $this->request->getPost('TempatTtd') ?: 'Bintan',
            'TanggalTtd'             => $this->request->getPost('TanggalTtd') ?: date('Y-m-d'),
            'IdPenandaTangan1'       => $this->request->getPost('IdPenandaTangan1') ?: null,
            'Jabatan1'               => $this->request->getPost('Jabatan1'),
            'ModeTtd1'               => $this->request->getPost('ModeTtd1') ?: 'Manual',
            'IdPenandaTangan2'       => $this->request->getPost('IdPenandaTangan2') ?: null,
            'Jabatan2'               => $this->request->getPost('Jabatan2'),
            'ModeTtd2'               => $this->request->getPost('ModeTtd2') ?: 'Manual',
            'PenandaTanganConfig'    => $this->request->getPost('PenandaTanganConfig') ?: null,
            'Status'           => $status,
            'Catatan'          => $this->request->getPost('Catatan'),
        ];

        $idSuratEdit = (int)$this->request->getPost('IdSurat');

        if (!empty($idSuratEdit)) {
            $existing = $this->suratModel->find($idSuratEdit);
            if (!$existing) {
                return $this->response->setJSON(['success' => false, 'message' => 'Surat tidak ditemukan']);
            }
            if (!$isAdmin && $existing['IdTpq'] != $idTpq) {
                return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak']);
            }

            $suratData['UpdatedBy'] = function_exists('user_id') ? user_id() : null;
            $this->suratModel->update($idSuratEdit, $suratData);
            $idSurat = $idSuratEdit;

            if ($status === 'Final') {
                $this->nomorModel->syncUrutan(
                    $targetTpq,
                    $idKategori,
                    (int)($existing['Tahun'] ?: $tahun),
                    !empty($existing['Bulan']) ? (int)$existing['Bulan'] : $bulan,
                    $urutan
                );
            }
        } else {
            // Jika surat baru dan status Final, sinkronkan counter di tbl_surat_nomor
            if ($status === 'Final') {
                $this->nomorModel->syncUrutan($targetTpq, $idKategori, $tahun, $bulan, $urutan);
            }

            $suratData['CreatedBy'] = function_exists('user_id') ? user_id() : null;
            $idSurat = $this->suratModel->insert($suratData);

            if (!$idSurat) {
                return $this->response->setJSON(['success' => false, 'message' => 'Gagal menyimpan surat']);
            }
        }

        // Simpan / Sinkronkan Penerima tanpa menghapus AccessToken yang sudah terkirim
        $normalizeTipePenerima = static function (?string $raw): string {
            $t = trim((string)$raw);
            if ($t === 'Master' || $t === 'TujuanMaster') return 'TujuanMaster';
            if ($t === 'Wali Santri' || $t === 'WaliSantri') return 'WaliSantri';
            if (in_array($t, ['Guru', 'Santri', 'Manual'], true)) return $t;
            return 'Manual';
        };

        $desiredRecipients = [];
        if (!empty($penerimaList) && is_array($penerimaList)) {
            foreach ($penerimaList as $p) {
                $desiredRecipients[] = [
                    'TipePenerima'    => $normalizeTipePenerima($p['tipe'] ?? 'Manual'),
                    'IdReferensi'     => $p['id_ref'] ?? null,
                    'NamaPenerima'    => formatNamaGelar($p['nama'] ?? ''),
                    'JabatanPenerima' => $p['jabatan'] ?? '',
                ];
            }
        } elseif (!empty($suratData['TujuanNama'])) {
            $idTujuanMasterVal = !empty($suratData['IdTujuanMaster']) ? (int)$suratData['IdTujuanMaster'] : null;
            $desiredRecipients[] = [
                'TipePenerima'    => $idTujuanMasterVal ? 'TujuanMaster' : 'Manual',
                'IdReferensi'     => $idTujuanMasterVal,
                'NamaPenerima'    => formatNamaGelar($suratData['TujuanNama']),
                'JabatanPenerima' => $suratData['TujuanJabatan'],
            ];
        }

        $oldRows = !empty($idSuratEdit)
            ? $this->penerimaModel->where('IdSurat', $idSurat)->findAll()
            : [];

        $oldByRefKey  = [];
        $oldByNameKey = [];
        foreach ($oldRows as $old) {
            $oldId = (int) ($old['Id'] ?? 0);
            if ($oldId <= 0) continue;
            $oldTipe = $normalizeTipePenerima($old['TipePenerima'] ?? 'Manual');
            $oldRef  = trim((string) ($old['IdReferensi'] ?? ''));
            if ($oldRef !== '') {
                $oldByRefKey[$oldTipe . '|' . $oldRef][] = $old;
            }
            $oldNameKey = strtolower(trim((string) ($old['NamaPenerima'] ?? '')));
            if ($oldNameKey !== '') {
                $oldByNameKey[$oldNameKey][] = $old;
            }
        }

        $keptIds = [];
        foreach ($desiredRecipients as $des) {
            $matched = null;
            $desRef  = trim((string) ($des['IdReferensi'] ?? ''));
            if ($desRef !== '') {
                $rk = $des['TipePenerima'] . '|' . $desRef;
                if (!empty($oldByRefKey[$rk])) {
                    foreach ($oldByRefKey[$rk] as $cand) {
                        $cid = (int) $cand['Id'];
                        if (!in_array($cid, $keptIds, true)) {
                            $matched = $cand;
                            break;
                        }
                    }
                }
            }
            if ($matched === null) {
                $nk = strtolower(trim((string) ($des['NamaPenerima'] ?? '')));
                if ($nk !== '' && !empty($oldByNameKey[$nk])) {
                    foreach ($oldByNameKey[$nk] as $cand) {
                        $cid = (int) $cand['Id'];
                        if (!in_array($cid, $keptIds, true)) {
                            $matched = $cand;
                            break;
                        }
                    }
                }
            }

            if ($matched !== null) {
                $matchedId = (int) $matched['Id'];
                $keptIds[] = $matchedId;
                $upd = [
                    'TipePenerima'    => $des['TipePenerima'],
                    'IdReferensi'     => $des['IdReferensi'],
                    'NamaPenerima'    => $des['NamaPenerima'],
                    'JabatanPenerima' => $des['JabatanPenerima'],
                ];
                if (empty($matched['AccessToken'])) {
                    $upd['AccessToken'] = bin2hex(random_bytes(16));
                }
                $this->penerimaModel->update($matchedId, $upd);
            } else {
                $newPenerimaId = $this->penerimaModel->insert([
                    'IdSurat'         => $idSurat,
                    'TipePenerima'    => $des['TipePenerima'],
                    'IdReferensi'     => $des['IdReferensi'],
                    'NamaPenerima'    => $des['NamaPenerima'],
                    'JabatanPenerima' => $des['JabatanPenerima'],
                    'StatusKirim'     => 'Belum',
                    'AccessToken'     => bin2hex(random_bytes(16)),
                ]);
                if ($newPenerimaId) {
                    $keptIds[] = (int) $newPenerimaId;
                }
            }
        }

        if (!empty($oldRows)) {
            $toDeleteIds = [];
            foreach ($oldRows as $old) {
                $oid = (int) ($old['Id'] ?? 0);
                if ($oid > 0 && !in_array($oid, $keptIds, true)) {
                    $toDeleteIds[] = $oid;
                }
            }
            if (!empty($toDeleteIds)) {
                $this->penerimaModel->whereIn('Id', $toDeleteIds)->delete();
            }
        }

        // Simpan Lampiran Surat (Desain & File)
        $lampiranRaw  = $this->request->getPost('LampiranList');
        $lampiranList = !empty($lampiranRaw) && is_string($lampiranRaw) ? json_decode($lampiranRaw, true) : (is_array($lampiranRaw) ? $lampiranRaw : []);
        $this->saveLampiranSurat((int)$idSurat, is_array($lampiranList) ? $lampiranList : []);

        // ====================================================================
        // Fase 3 & 6: Proses PenandaTanganConfig, Token QR 10 Karakter & Auto-Save
        // ====================================================================
        $tokenModel = new \App\Models\Administrasi\SuratSignerTokenModel();
        $rawConfig  = $this->request->getPost('PenandaTanganConfig');

        if (!empty($rawConfig)) {
            $config = is_string($rawConfig) ? json_decode($rawConfig, true) : $rawConfig;
            if (is_array($config) && !empty($config['signers'])) {
                if ($status === 'Final') {
                    // Revoke token lama jika ada pembaruan dokumen (surat diedit ulang)
                    $tokenModel->revokeBySurat($idSurat, 'Pembaruan Dokumen Final');

                    foreach ($config['signers'] as $idx => &$signer) {
                        // Auto-save pejabat baru ke master tujuan jika dipilih
                        if (($signer['sumber'] ?? '') === 'manual' && !empty($signer['save_master']) && !empty($signer['nama'])) {
                            $this->tujuanMasterModel->insert([
                                'IdTpq'          => $targetTpq,
                                'KategoriTujuan' => 'Pejabat Pemerintah',
                                'NamaTujuan'     => function_exists('formatNamaGelar') ? formatNamaGelar($signer['nama']) : $signer['nama'],
                                'Jabatan'        => $signer['jabatan'] ?? '',
                                'Instansi'       => $signer['instansi'] ?? '',
                                'Nip'            => $signer['nip'] ?? '',
                                'IsActive'       => 1,
                            ]);
                        }

                        // Generate token 10 karakter jika mode QR
                        if (($signer['mode_ttd'] ?? 'Manual') === 'QR') {
                            $token10 = $tokenModel->generateUniqueToken();
                            $signer['token_10'] = $token10;

                            $tokenModel->insert([
                                'IdSurat'       => $idSurat,
                                'SignerIndex'   => $idx + 1,
                                'Token'         => $token10,
                                'Nama'          => function_exists('formatNamaGelar') ? formatNamaGelar($signer['nama'] ?? '') : ($signer['nama'] ?? ''),
                                'Jabatan'       => $signer['jabatan'] ?? '',
                                'Instansi'      => $signer['instansi'] ?? '',
                                'IsRevoked'     => 0,
                                'CreatedAt'     => date('Y-m-d H:i:s'),
                            ]);
                        } else {
                            $signer['token_10'] = null;
                        }
                    }
                    unset($signer);

                    // Update kembali config yang sudah terisi token_10 ke tbl_surat
                    $this->suratModel->update($idSurat, [
                        'PenandaTanganConfig' => json_encode($config)
                    ]);
                } elseif ($status === 'Draft' || $status === 'Dibatalkan') {
                    // Jika Draft atau Dibatalkan, revoke semua token
                    $tokenModel->revokeBySurat($idSurat, 'Status surat diubah menjadi ' . $status);
                }
            }
        }

        return $this->response->setJSON([
            'success'   => true,
            'message'   => !empty($idSuratEdit) ? 'Perubahan surat berhasil disimpan' : 'Surat berhasil difinalisasi',
            'idSurat'   => $idSurat,
            'printUrl'  => base_url('backend/administrasi/surat-keluar/cetak/' . $idSurat),
            'zipUrl'    => base_url('backend/administrasi/surat-keluar/cetak-zip/' . $idSurat),
        ]);
        } catch (\Throwable $e) {
            log_message('error', 'SuratKeluar::simpan error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Kesalahan server: ' . $e->getMessage(),
                'debug'   => [
                    'exception' => get_class($e),
                    'file'      => basename($e->getFile()),
                    'line'      => $e->getLine(),
                ],
            ]);
        }
    }

    /**
     * Cetak PDF on-demand (Streaming ke browser — tidak disimpan di server)
     * Mode: 'gabungan' (semua penerima dalam 1 file) atau per penerima
     */
    public function cetakPdf($idSurat = null)
    {
        $surat = $this->suratModel->find($idSurat);
        if (!$surat) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Surat tidak ditemukan');
        }

        $idTpqSession = session()->get('IdTpq');
        $isAdmin      = ($idTpqSession === '0' || $idTpqSession === 0 || empty($idTpqSession));
        if (!$isAdmin && $surat['IdTpq'] != $idTpqSession) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Akses ditolak: Dokumen bukan milik lembaga Anda');
        }

        $template     = $this->templateModel->find($surat['IdTemplate']);
        $penerima     = $this->penerimaModel->getBySurat($idSurat);
        $lampiranList = $this->lampiranModel->getBySurat((int)$idSurat);

        if (empty($penerima)) {
            $penerima = [[
                'NamaPenerima'    => $surat['TujuanNama'],
                'JabatanPenerima' => $surat['TujuanJabatan']
            ]];
        }

        // Inisialisasi mPDF (utamakan override per surat, lalu fallback ke template)
        $ukuranKertas = !empty($surat['UkuranKertas']) ? $surat['UkuranKertas'] : (!empty($template['UkuranKertas']) ? $template['UkuranKertas'] : 'A4');
        $mpdfFormat   = $this->resolveMpdfPaperFormat($ukuranKertas);
        $dompdfFormat = $this->resolveDompdfPaperFormat($ukuranKertas);
        $orientasiRaw = !empty($surat['Orientasi']) ? $surat['Orientasi'] : ($template['Orientasi'] ?? 'Portrait');
        $orientasi    = strtolower($orientasiRaw) === 'landscape' ? 'L' : 'P';
        $marginTop    = (isset($surat['MarginAtas']) && $surat['MarginAtas'] !== '' && $surat['MarginAtas'] !== null) ? (float)$surat['MarginAtas'] : (!empty($template['MarginAtas']) ? (float)$template['MarginAtas'] : 20);
        $marginBottom = (isset($surat['MarginBawah']) && $surat['MarginBawah'] !== '' && $surat['MarginBawah'] !== null) ? (float)$surat['MarginBawah'] : (!empty($template['MarginBawah']) ? (float)$template['MarginBawah'] : 20);
        $marginLeft   = (isset($surat['MarginKiri']) && $surat['MarginKiri'] !== '' && $surat['MarginKiri'] !== null) ? (float)$surat['MarginKiri'] : (!empty($template['MarginKiri']) ? (float)$template['MarginKiri'] : 25);
        $marginRight  = (isset($surat['MarginKanan']) && $surat['MarginKanan'] !== '' && $surat['MarginKanan'] !== null) ? (float)$surat['MarginKanan'] : (!empty($template['MarginKanan']) ? (float)$template['MarginKanan'] : 15);

        $fontFamily   = !empty($surat['FontFamily']) ? $surat['FontFamily'] : ($template['FontFamily'] ?? 'Times New Roman');
        $defaultFont  = $this->resolveMpdfDefaultFont($fontFamily);

        try {
            $mpdf = new Mpdf([
                'format'        => $mpdfFormat,
                'orientation'   => $orientasi,
                'default_font'  => $defaultFont,
                'margin_top'    => $marginTop,
                'margin_bottom' => $marginBottom,
                'margin_left'   => $marginLeft,
                'margin_right'  => $marginRight,
                'margin_footer' => 5,
                'tempDir'       => sys_get_temp_dir(),
            ]);
            $this->applyMpdfWatermark($mpdf, $surat['Status'] ?? 'Final');

            $total = count($penerima);
            foreach ($penerima as $idx => $p) {
                if ($idx > 0) {
                    $mpdf->AddPage();
                }

                $viewData = $this->prepareSuratViewData($surat, $p, $template);
                $viewData['isPdf'] = true;
                if ($idx === 0 && !empty($viewData['hasQrSignature'])) {
                    $mpdf->SetHTMLFooter($this->buildQrFooterHtml());
                }
                $html = view('backend/administrasi/surat_keluar/pdf/surat_template_pdf', $viewData);
                $mpdf->WriteHTML($html);
                $this->appendLampiranToMpdf($mpdf, $lampiranList, $template);
            }

            $cleanNomor   = preg_replace('/[^A-Za-z0-9\-]/', '-', $surat['NomorSurat'] ?: 'SURAT');
            $penerimaName = !empty($penerima[0]['NamaPenerima']) ? preg_replace('/[^A-Za-z0-9]/', '', $penerima[0]['NamaPenerima']) : 'DOKUMEN';
            $filename     = date('Y-m-d') . '_' . $cleanNomor . '_' . ($total > 1 ? 'GABUNGAN' : $penerimaName) . '.pdf';

            // Stream langsung ke browser (inline display)
            return $this->response
                        ->setHeader('Content-Type', 'application/pdf')
                        ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
                        ->setBody($mpdf->Output($filename, 'S'));

        } catch (\Exception $e) {
            // Fallback ke Dompdf jika ada kendala di mPDF
            log_message('error', 'mPDF error: ' . $e->getMessage() . ', trying Dompdf fallback');

            $options = new Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isRemoteEnabled', true);
            $dompdf = new Dompdf($options);

            $viewData = $this->prepareSuratViewData($surat, $penerima[0] ?? null, $template);
            $html = view('backend/administrasi/surat_keluar/pdf/surat_template_pdf', $viewData);
            $dompdf->loadHtml($html);
            $dompdf->setPaper($dompdfFormat, $orientasi === 'L' ? 'landscape' : 'portrait');
            $dompdf->render();

            $cleanNomor = preg_replace('/[^A-Za-z0-9\-]/', '-', $surat['NomorSurat'] ?: 'SURAT');
            $filename   = date('Y-m-d') . '_' . $cleanNomor . '.pdf';

            return $this->response
                        ->setHeader('Content-Type', 'application/pdf')
                        ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
                        ->setBody($dompdf->output());
        }
    }

    /**
     * Cetak PDF Individual dikemas dalam 1 file ZIP (Streaming on-demand)
     */
    public function cetakZip($idSurat = null)
    {
        $surat = $this->suratModel->find($idSurat);
        if (!$surat) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Surat tidak ditemukan');
        }

        $idTpqSession = session()->get('IdTpq');
        $isAdmin      = ($idTpqSession === '0' || $idTpqSession === 0 || empty($idTpqSession));
        if (!$isAdmin && $surat['IdTpq'] != $idTpqSession) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Akses ditolak: Dokumen bukan milik lembaga Anda');
        }

        $template     = $this->templateModel->find($surat['IdTemplate']);
        $penerima     = $this->penerimaModel->getBySurat($idSurat);
        $lampiranList = $this->lampiranModel->getBySurat((int)$idSurat);

        if (empty($penerima)) {
            $penerima = [[
                'NamaPenerima'    => $surat['TujuanNama'],
                'JabatanPenerima' => $surat['TujuanJabatan']
            ]];
        }

        $ukuranKertas = !empty($surat['UkuranKertas']) ? $surat['UkuranKertas'] : (!empty($template['UkuranKertas']) ? $template['UkuranKertas'] : 'A4');
        $mpdfFormat   = $this->resolveMpdfPaperFormat($ukuranKertas);
        $orientasiRaw = !empty($surat['Orientasi']) ? $surat['Orientasi'] : ($template['Orientasi'] ?? 'Portrait');
        $orientasi    = strtolower($orientasiRaw) === 'landscape' ? 'L' : 'P';
        $marginTop    = (isset($surat['MarginAtas']) && $surat['MarginAtas'] !== '' && $surat['MarginAtas'] !== null) ? (float)$surat['MarginAtas'] : (!empty($template['MarginAtas']) ? (float)$template['MarginAtas'] : 20);
        $marginBottom = (isset($surat['MarginBawah']) && $surat['MarginBawah'] !== '' && $surat['MarginBawah'] !== null) ? (float)$surat['MarginBawah'] : (!empty($template['MarginBawah']) ? (float)$template['MarginBawah'] : 20);
        $marginLeft   = (isset($surat['MarginKiri']) && $surat['MarginKiri'] !== '' && $surat['MarginKiri'] !== null) ? (float)$surat['MarginKiri'] : (!empty($template['MarginKiri']) ? (float)$template['MarginKiri'] : 25);
        $marginRight  = (isset($surat['MarginKanan']) && $surat['MarginKanan'] !== '' && $surat['MarginKanan'] !== null) ? (float)$surat['MarginKanan'] : (!empty($template['MarginKanan']) ? (float)$template['MarginKanan'] : 15);

        $fontFamily   = !empty($surat['FontFamily']) ? $surat['FontFamily'] : ($template['FontFamily'] ?? 'Times New Roman');
        $defaultFont  = $this->resolveMpdfDefaultFont($fontFamily);

        $zipFile = tempnam(sys_get_temp_dir(), 'zip_surat_');
        $zip     = new ZipArchive();

        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return redirect()->back()->with('error', 'Gagal membuat file ZIP');
        }

        $cleanNomor = preg_replace('/[^A-Za-z0-9\-]/', '-', $surat['NomorSurat'] ?: 'SURAT');

        foreach ($penerima as $p) {
            $mpdf = new Mpdf([
                'format'        => $mpdfFormat,
                'orientation'   => $orientasi,
                'default_font'  => $defaultFont,
                'margin_top'    => $marginTop,
                'margin_bottom' => $marginBottom,
                'margin_left'   => $marginLeft,
                'margin_right'  => $marginRight,
                'margin_footer' => 5,
                'tempDir'       => sys_get_temp_dir(),
            ]);
            $this->applyMpdfWatermark($mpdf, $surat['Status'] ?? 'Final');

            $viewData = $this->prepareSuratViewData($surat, $p, $template);
            $viewData['isPdf'] = true;
            if (!empty($viewData['hasQrSignature'])) {
                $mpdf->SetHTMLFooter($this->buildQrFooterHtml());
            }
            $html = view('backend/administrasi/surat_keluar/pdf/surat_template_pdf', $viewData);
            $mpdf->WriteHTML($html);
            $this->appendLampiranToMpdf($mpdf, $lampiranList, $template);
            $pdfContent = $mpdf->Output('', 'S');

            $cleanPenerima = preg_replace('/[^A-Za-z0-9]/', '_', $p['NamaPenerima'] ?: 'Penerima');
            $pdfName = date('Y-m-d') . '_' . $cleanNomor . '_' . $cleanPenerima . '.pdf';

            $zip->addFromString($pdfName, $pdfContent);
        }

        $zip->close();

        $zipDownloadName = date('Y-m-d') . '_' . $cleanNomor . '_INDIVIDUAL.zip';
        $zipContent = file_get_contents($zipFile);
        unlink($zipFile); // Hapus file zip sementara di server!

        return $this->response
                    ->setHeader('Content-Type', 'application/zip')
                    ->setHeader('Content-Disposition', 'attachment; filename="' . $zipDownloadName . '"')
                    ->setBody($zipContent);
    }

    /**
     * Hapus Draft Surat Keluar
     */
    public function delete($id = null)
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $surat = $this->suratModel->find($id);
        if (!$surat) {
            return $this->response->setJSON(['success' => false, 'message' => 'Surat tidak ditemukan']);
        }

        if (!$isAdmin && $surat['IdTpq'] != $idTpq) {
            return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak']);
        }

        // Hapus penerima, lampiran, & revoke token tanda tangan
        $this->penerimaModel->where('IdSurat', $id)->delete();
        $this->saveLampiranSurat((int)$id, []);
        $tokenModel = new \App\Models\Administrasi\SuratSignerTokenModel();
        $tokenModel->revokeBySurat($id, 'Surat telah dihapus dari sistem');
        $this->suratModel->delete($id);

        return $this->response->setJSON(['success' => true, 'message' => 'Surat berhasil dihapus']);
    }

    /**
     * AJAX: Ubah Status Surat (Draft / Final / Dibatalkan) langsung dari Arsip
     */
    public function ubahStatus($id = null)
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $surat = $this->suratModel->find($id);
        if (!$surat) {
            return $this->response->setJSON(['success' => false, 'message' => 'Surat tidak ditemukan']);
        }
        if (!$isAdmin && $surat['IdTpq'] != $idTpq) {
            return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak']);
        }

        $newStatus = $this->request->getPost('status');
        if (!in_array($newStatus, ['Draft', 'Final', 'Dibatalkan', 'Diarsipkan'], true)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Status tidak valid']);
        }

        $this->suratModel->update($id, [
            'Status'    => $newStatus,
            'UpdatedBy' => function_exists('user_id') ? user_id() : null,
        ]);

        $tokenModel = new \App\Models\Administrasi\SuratSignerTokenModel();
        if ($newStatus !== 'Final') {
            $tokenModel->revokeBySurat($id, 'Status surat diubah menjadi ' . $newStatus);
        } else {
            $urutanSync = (int)($surat['UrutanNomor'] ?: 1);
            if (preg_match('/^(\d+)/', trim((string)($surat['NomorSurat'] ?? '')), $m) && (int)$m[1] > 0) {
                $urutanSync = (int)$m[1];
            }
            $this->nomorModel->syncUrutan(
                $surat['IdTpq'],
                (int)$surat['IdKategori'],
                (int)($surat['Tahun'] ?: date('Y')),
                !empty($surat['Bulan']) ? (int)$surat['Bulan'] : (int)date('n'),
                $urutanSync
            );
            $this->activateSignerTokensForFinal((int) $id);

            // Set nama penyetuju otomatis dari penandatangan/mengetahui level tertinggi jika belum ada
            if (empty($surat['ReviewedBy'])) {
                $template = !empty($surat['IdTemplate']) ? $this->templateModel->find($surat['IdTemplate']) : null;
                $vd = $this->prepareSuratViewData($surat, null, $template);
                $approver = function_exists('resolveHighestApprover')
                    ? resolveHighestApprover($vd['renderedSigners'] ?? [], $vd['ttd1'] ?? null, $vd['ttd2'] ?? null)
                    : ['nama' => '', 'jabatan' => ''];
                if (!empty($approver['nama'])) {
                    $this->suratModel->update($id, [
                        'ReviewStatus'  => 'Disetujui',
                        'ReviewedBy'    => $approver['nama'],
                        'ReviewedAt'    => date('Y-m-d H:i:s'),
                        'ReviewCatatan' => !empty($surat['ReviewCatatan']) ? $surat['ReviewCatatan'] : ('Disetujui oleh ' . ($approver['jabatan'] ?: 'Pimpinan Tertinggi')),
                    ]);
                }
            }
        }

        $statusLabelMap = [
            'Dibatalkan' => 'Dibatalkan / Ditarik',
            'Diarsipkan' => 'Diarsipkan',
        ];

        return $this->response->setJSON([
            'success' => true,
            'status'  => $newStatus,
            'message' => 'Status surat berhasil diubah menjadi ' . ($statusLabelMap[$newStatus] ?? $newStatus),
        ]);
    }

    /**
     * Generate atau ambil Link Review Publik Aman untuk Draft Surat
     */
    public function generateReviewLink($id = null)
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $surat = $this->suratModel->find($id);
        if (!$surat) {
            return $this->response->setJSON(['success' => false, 'message' => 'Surat tidak ditemukan']);
        }
        if (!$isAdmin && $surat['IdTpq'] != $idTpq) {
            return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak']);
        }

        $forceReset = (string) $this->request->getPost('reset') === '1';
        $pinInput   = trim((string) $this->request->getPost('pin'));

        $token     = $surat['ReviewToken'] ?? '';
        $expiredAt = $surat['ReviewTokenExpiredAt'] ?? null;
        $isExpired = empty($expiredAt) || strtotime($expiredAt) < time();

        $updateData = [];
        if (empty($token) || $isExpired || $forceReset) {
            $token     = bin2hex(random_bytes(24));
            $expiredAt = date('Y-m-d H:i:s', strtotime('+7 days'));
            $updateData['ReviewToken']          = $token;
            $updateData['ReviewTokenExpiredAt'] = $expiredAt;
            $updateData['ReviewStatus']         = 'BelumDireview';
            $updateData['UpdatedBy']            = function_exists('user_id') ? user_id() : null;
        }

        if ($pinInput !== '') {
            $updateData['ReviewPin'] = password_hash($pinInput, PASSWORD_DEFAULT);
        } elseif ($forceReset && $this->request->getPost('clear_pin') === '1') {
            $updateData['ReviewPin'] = null;
        }

        if (!empty($updateData)) {
            $this->suratModel->update($id, $updateData);
            $surat = $this->suratModel->find($id);
        }

        $reviewUrl    = base_url('surat/review/' . $token);
        $expiredLabel = date('d/m/Y H:i', strtotime($expiredAt));
        $nomor        = $surat['NomorSurat'] ?: '(Belum bernomor)';
        $hal          = $surat['Hal'] ?: '-';

        $waText = "Assalamu'alaikum Wr. Wb.\n"
                . "Mohon review & persetujuan *Draft Surat* berikut sebelum release:\n\n"
                . "• *Nomor:* {$nomor}\n"
                . "• *Perihal:* {$hal}\n"
                . "• *Status:* {$surat['Status']}\n\n"
                . "Silakan buka link aman berikut (tanpa perlu login/unduh PDF):\n"
                . "{$reviewUrl}\n\n"
                . "_Link berlaku s.d. {$expiredLabel}_";

        return $this->response->setJSON([
            'success'      => true,
            'token'        => $token,
            'reviewUrl'    => $reviewUrl,
            'whatsappUrl'  => 'https://wa.me/?text=' . rawurlencode($waText),
            'waText'       => $waText,
            'expiredAt'    => $expiredAt,
            'expiredLabel' => $expiredLabel,
            'hasPin'       => !empty($surat['ReviewPin']),
        ]);
    }

    /**
     * Nonaktifkan / Cabut Link Review Publik
     */
    public function revokeReviewLink($id = null)
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $surat = $this->suratModel->find($id);
        if (!$surat) {
            return $this->response->setJSON(['success' => false, 'message' => 'Surat tidak ditemukan']);
        }
        if (!$isAdmin && $surat['IdTpq'] != $idTpq) {
            return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak']);
        }

        $this->suratModel->update($id, [
            'ReviewToken'          => null,
            'ReviewTokenExpiredAt' => null,
            'ReviewPin'            => null,
            'UpdatedBy'            => function_exists('user_id') ? user_id() : null,
        ]);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Link review publik berhasil dinonaktifkan.',
        ]);
    }

    /**
     * Ambil daftar penerima individu beserta AccessToken unik dan link WhatsApp masing-masing
     */
    public function ajaxGetPenerimaLinks($id = null)
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $surat = $this->suratModel->find($id);
        if (!$surat) {
            return $this->response->setJSON(['success' => false, 'message' => 'Surat tidak ditemukan']);
        }
        if (!$isAdmin && $surat['IdTpq'] != $idTpq) {
            return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak']);
        }

        $penerimaList = $this->penerimaModel->getBySurat((int) $id);
        if (empty($penerimaList) && !empty($surat['TujuanNama'])) {
            $newId = $this->penerimaModel->insert([
                'IdSurat'         => $id,
                'TipePenerima'    => 'Manual',
                'NamaPenerima'    => $surat['TujuanNama'],
                'JabatanPenerima' => $surat['TujuanJabatan'] ?? '',
                'StatusKirim'     => 'Belum',
                'AccessToken'     => bin2hex(random_bytes(16)),
            ]);
            if ($newId) {
                $penerimaList = $this->penerimaModel->getBySurat((int) $id);
            }
        }

        $db    = \Config\Database::connect();
        helper('kop_surat');
        $sumberKop = (string) ($surat['SumberKop'] ?? '');
        $idTpqSurat = (string) ($surat['IdTpq'] ?? '');
        $lembaga = '';

        if ($sumberKop === 'Kepanitiaan' && !empty($surat['IdKopCustom'])) {
            $kopRow = $db->table('tbl_surat_kop_custom')->select('NamaKop')->where('Id', (int) $surat['IdKopCustom'])->get()->getRowArray();
            $lembaga = trim((string) ($kopRow['NamaKop'] ?? ''));
        } elseif ($sumberKop === 'MDA') {
            $mda = ($idTpqSurat !== '' && $idTpqSurat !== '0')
                ? $db->table('tbl_mda')->where('IdTpq', $idTpqSurat)->get()->getRowArray()
                : $db->table('tbl_mda')->get()->getRowArray();
            $lembaga = trim((string) ($mda['NamaTpq'] ?? ($mda['NamaMda'] ?? '')));
        } elseif ($sumberKop === 'FKPQ' || $idTpqSurat === '' || $idTpqSurat === '0') {
            $fkpq = $db->table('tbl_fkpq')->get()->getRowArray();
            $lembaga = trim((string) ($fkpq['NamaFkpq'] ?? ($fkpq['NamaLembaga'] ?? '')));
        }

        if ($lembaga === '' && $idTpqSurat !== '' && $idTpqSurat !== '0') {
            $tpq = $this->tpqModel->find($idTpqSurat);
            $lembaga = trim((string) ($tpq['NamaTpq'] ?? ''));
        }
        if ($lembaga === '') {
            $fkpq = $db->table('tbl_fkpq')->get()->getRowArray();
            $lembaga = trim((string) ($fkpq['NamaFkpq'] ?? ($fkpq['NamaLembaga'] ?? 'TPQ Smart')));
        }

        $nomor = $surat['NomorSurat'] ?: '-';
        $hal   = $surat['Hal'] ?: '-';

        $tujuanConfig = [];
        if (!empty($surat['TujuanConfig'])) {
            $decodedCfg = is_string($surat['TujuanConfig']) ? json_decode($surat['TujuanConfig'], true) : $surat['TujuanConfig'];
            if (is_array($decodedCfg)) {
                $tujuanConfig = $decodedCfg;
            }
        }

        $items = [];
        foreach ($penerimaList as $p) {
            $updateRow = [];
            $token = $p['AccessToken'] ?? '';
            if (empty($token)) {
                $token = bin2hex(random_bytes(16));
                $updateRow['AccessToken'] = $token;
            }

            $refId = $p['IdReferensi'] ?? null;
            $tipe  = $p['TipePenerima'] ?? 'Manual';
            $noWa  = trim((string) ($p['NoWa'] ?? ''));
            $jkVal = '';
            $sapaanOtomatis = '';
            $sapaanWali = '';

            if ($tipe === 'Guru') {
                $g = null;
                if (!empty($refId) && (string) $refId !== '2147483647') {
                    $g = $db->table('tbl_guru')->select('NoHp, JenisKelamin')->where('IdGuru', $refId)->get()->getRowArray();
                }
                if (!$g && !empty($p['NamaPenerima'])) {
                    $cleanNama = trim(explode(',', (string) $p['NamaPenerima'])[0]);
                    $gBuilder  = $db->table('tbl_guru')->select('NoHp, JenisKelamin');
                    if (!empty($surat['IdTpq']) && (string) $surat['IdTpq'] !== '0') {
                        $gBuilder->where('IdTpq', $surat['IdTpq']);
                    }
                    $g = $gBuilder->groupStart()
                            ->where('LOWER(Nama)', strtolower(trim((string) $p['NamaPenerima'])))
                            ->orLike('Nama', $cleanNama, 'both')
                        ->groupEnd()
                        ->get()->getRowArray();
                }
                if ($noWa === '') {
                    $noWa = trim((string) ($g['NoHp'] ?? ''));
                }
                $jkVal = strtoupper(trim((string) ($g['JenisKelamin'] ?? '')));
                $sapaanOtomatis = ($jkVal === 'L' || strpos($jkVal, 'L') === 0) ? 'Ustadz' : (($jkVal === 'P' || strpos($jkVal, 'P') === 0) ? 'Ustadzah' : 'Ustadz/Ustadzah');
            } elseif (in_array($tipe, ['TujuanMaster', 'Master'], true) && !empty($refId)) {
                $tm = $db->table('tbl_surat_tujuan_master')->select('NoHp, JenisKelamin')->where('Id', $refId)->get()->getRowArray();
                if ($noWa === '') {
                    $noWa = trim((string) ($tm['NoHp'] ?? ''));
                }
                $jkVal = strtoupper(trim((string) ($tm['JenisKelamin'] ?? '')));
                $sapaanOtomatis = ($jkVal === 'L') ? 'Bapak' : (($jkVal === 'P') ? 'Ibu' : 'Bapak/Ibu');
            } elseif (in_array($tipe, ['Santri', 'WaliSantri'], true) && !empty($refId)) {
                $s = $db->table('tbl_santri_baru')
                    ->select('NoHpWali, NoHpAyah, NoHpIbu, NoHpSantri, NamaAyah, NamaIbu')
                    ->groupStart()
                        ->where('id', $refId)
                        ->orWhere('IdSantri', $refId)
                    ->groupEnd()
                    ->get()->getRowArray();
                if ($s) {
                    if ($noWa === '') {
                        $noWa = trim((string) ($s['NoHpWali'] ?: ($s['NoHpAyah'] ?: ($s['NoHpIbu'] ?: ($s['NoHpSantri'] ?? '')))));
                    }
                    $sapaanWali = !empty($s['NamaAyah']) ? 'Bapak' : (!empty($s['NamaIbu']) ? 'Ibu' : 'Bapak/Ibu');
                }
            }

            if ($noWa !== '' && empty($p['NoWa'])) {
                $updateRow['NoWa'] = $noWa;
            }

            if (!empty($updateRow)) {
                $this->penerimaModel->update($p['Id'], $updateRow);
            }

            if ($jkVal === '' && !empty($tujuanConfig['manual_jk'])) {
                $jkVal = strtoupper(trim((string) $tujuanConfig['manual_jk']));
                $sapaanOtomatis = ($jkVal === 'L') ? 'Bapak' : (($jkVal === 'P') ? 'Ibu' : 'Bapak/Ibu');
            }

            if (!empty($tujuanConfig) && function_exists('resolveSapaanPenerima')) {
                $sapaan = resolveSapaanPenerima([
                    'jenis_kelamin'   => $jkVal,
                    'sapaan_otomatis' => $sapaanOtomatis,
                    'sapaan_wali'     => $sapaanWali ?: 'Bapak/Ibu',
                ], $tujuanConfig, false);
            } else {
                $sapaan = $sapaanOtomatis ?: ($sapaanWali ?: 'Bapak/Ibu');
            }

            $viewUrl = base_url('surat/lihat/' . $token);
            $rawNama = $p['NamaPenerima'] ?: 'Bapak/Ibu';
            $nama    = ($rawNama !== 'Bapak/Ibu' && function_exists('formatNamaGelar'))
                ? formatNamaGelar($rawNama)
                : $rawNama;
            $sapaanPrefix = ($sapaan !== '' && !preg_match('/^(bapak|ibu|ustadz|ustadzah|yth)\b/i', $nama))
                ? ($sapaan . ' ')
                : '';

            $waText  = "Assalamu'alaikum Wr. Wb.\n"
                     . "Yth. {$sapaanPrefix}*{$nama}*,\n\n"
                     . "Berikut kami sampaikan surat resmi dari *{$lembaga}*:\n"
                     . "• *Nomor:* {$nomor}\n"
                     . "• *Perihal:* {$hal}\n\n"
                     . "Silakan buka surat resmi Anda melalui link pribadi berikut:\n"
                     . "{$viewUrl}";

            $waDigits = $this->normalizeWaPhone($noWa);
            $waUrl    = ($waDigits !== '' ? "https://wa.me/{$waDigits}" : "https://wa.me/") . '?text=' . rawurlencode($waText);

            $items[] = [
                'id'              => $p['Id'],
                'idRef'           => $refId,
                'nama'            => $nama,
                'sapaan'          => $sapaan,
                'jabatan'         => $p['JabatanPenerima'] ?? '',
                'tipe'            => $tipe,
                'noWa'            => $noWa,
                'statusKirim'     => $p['StatusKirim'] ?? 'Belum',
                'tanggalKirim'    => !empty($p['TanggalKirim']) ? date('d/m/Y', strtotime($p['TanggalKirim'])) : null,
                'openedAt'        => !empty($p['OpenedAt']) ? date('d/m/Y H:i', strtotime($p['OpenedAt'])) : null,
                'openCount'       => (int) ($p['OpenCount'] ?? 0),
                'viewUrl'         => $viewUrl,
                'waUrl'           => $waUrl,
            ];
        }

        return $this->response->setJSON([
            'success' => true,
            'surat'   => [
                'id'      => $surat['Id'],
                'nomor'   => $nomor,
                'hal'     => $hal,
                'tanggal' => !empty($surat['Tanggal']) ? date('d F Y', strtotime($surat['Tanggal'])) : '-',
                'lembaga' => $lembaga,
                'status'  => $surat['Status'],
            ],
            'items'   => $items,
        ]);
    }

    /**
     * Tandai penerima sudah dikirim via WhatsApp dan simpan NoWa jika diubah
     */
    public function ajaxMarkPenerimaSent($idPenerima = null)
    {
        $row = $this->penerimaModel->find($idPenerima);
        if (!$row) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data penerima tidak ditemukan']);
        }

        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));
        $surat   = $this->suratModel->find($row['IdSurat']);
        if (!$surat || (!$isAdmin && $surat['IdTpq'] != $idTpq)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak']);
        }

        $updateData = [
            'StatusKirim'  => 'Sudah',
            'TanggalKirim' => date('Y-m-d'),
        ];

        $noWa = trim((string) $this->request->getPost('no_wa'));
        if ($noWa !== '') {
            $updateData['NoWa'] = $noWa;
        }

        $this->penerimaModel->update($idPenerima, $updateData);

        return $this->response->setJSON([
            'success'      => true,
            'tanggalKirim' => date('d/m/Y'),
        ]);
    }

    /**
     * AJAX: Tambah satu atau beberapa penerima baru ke surat keluar yang sudah ada
     */
    public function ajaxAddPenerima($idSurat = null)
    {
        $surat = $this->suratModel->find($idSurat);
        if (!$surat) {
            return $this->response->setJSON(['success' => false, 'message' => 'Surat tidak ditemukan']);
        }

        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));
        if (!$isAdmin && $surat['IdTpq'] != $idTpq) {
            return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak']);
        }

        $listRaw = $this->request->getPost('penerimaList');
        $itemsToAdd = [];
        if (!empty($listRaw)) {
            $decoded = is_string($listRaw) ? json_decode($listRaw, true) : $listRaw;
            if (is_array($decoded)) {
                $itemsToAdd = $decoded;
            }
        } else {
            $namaManual = trim((string) $this->request->getPost('nama'));
            if ($namaManual !== '') {
                $itemsToAdd[] = [
                    'tipe'    => 'Manual',
                    'id_ref'  => null,
                    'nama'    => $namaManual,
                    'jabatan' => trim((string) $this->request->getPost('jabatan')),
                    'no_wa'   => trim((string) $this->request->getPost('no_wa')),
                ];
            }
        }

        if (empty($itemsToAdd)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Pilih atau isi minimal 1 penerima']);
        }

        $existing = $this->penerimaModel->where('IdSurat', $idSurat)->findAll();
        $existingKeys = [];
        foreach ($existing as $ex) {
            if (!empty($ex['IdReferensi']) && (string)$ex['IdReferensi'] !== '2147483647') {
                $existingKeys[strtolower($ex['TipePenerima'] . '|' . $ex['IdReferensi'])] = true;
            }
            if (!empty($ex['NamaPenerima'])) {
                $existingKeys['name|' . strtolower(trim($ex['NamaPenerima']))] = true;
            }
        }

        $normalizeTipe = static function (?string $raw): string {
            $t = trim((string)$raw);
            if ($t === 'Master' || $t === 'TujuanMaster' || $t === 'tujuan_master' || $t === 'master') return 'TujuanMaster';
            if ($t === 'Wali Santri' || $t === 'WaliSantri' || $t === 'wali_santri') return 'WaliSantri';
            if ($t === 'Guru' || $t === 'guru') return 'Guru';
            if ($t === 'Santri' || $t === 'santri') return 'Santri';
            return 'Manual';
        };

        $addedCount = 0;
        $firstAddedName = null;
        foreach ($itemsToAdd as $p) {
            $namaRaw = trim((string)($p['nama'] ?? ''));
            if ($namaRaw === '') continue;

            $namaFmt = function_exists('formatNamaGelar') ? formatNamaGelar($namaRaw) : $namaRaw;
            $tipe    = $normalizeTipe($p['tipe'] ?? 'Manual');
            $refId   = !empty($p['id_ref']) ? (string)$p['id_ref'] : null;

            if ($refId !== null && $refId !== '2147483647' && isset($existingKeys[strtolower($tipe . '|' . $refId)])) {
                continue;
            }
            if (isset($existingKeys['name|' . strtolower($namaFmt)])) {
                continue;
            }

            $this->penerimaModel->insert([
                'IdSurat'         => (int)$idSurat,
                'TipePenerima'    => $tipe,
                'IdReferensi'     => $refId,
                'NamaPenerima'    => $namaFmt,
                'JabatanPenerima' => trim((string)($p['jabatan'] ?? '')),
                'NoWa'            => trim((string)($p['no_wa'] ?? '')),
                'StatusKirim'     => 'Belum',
                'AccessToken'     => bin2hex(random_bytes(16)),
            ]);

            if ($firstAddedName === null) {
                $firstAddedName = $namaFmt;
            }
            if ($refId !== null) {
                $existingKeys[strtolower($tipe . '|' . $refId)] = true;
            }
            $existingKeys['name|' . strtolower($namaFmt)] = true;
            $addedCount++;
        }

        if ($addedCount === 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Penerima yang dipilih sudah ada dalam daftar surat ini']);
        }

        $allNow = $this->penerimaModel->where('IdSurat', $idSurat)->findAll();
        $tujuanNama = $surat['TujuanNama'];
        if ((empty($tujuanNama) || $tujuanNama === '-') && $firstAddedName !== null) {
            $tujuanNama = $firstAddedName;
            $this->suratModel->update($idSurat, ['TujuanNama' => $tujuanNama]);
        }

        return $this->response->setJSON([
            'success'       => true,
            'message'       => $addedCount . ' penerima berhasil ditambahkan',
            'addedCount'    => $addedCount,
            'totalPenerima' => count($allNow),
            'tujuanNama'    => $tujuanNama,
        ]);
    }

    /**
     * AJAX: Hapus salah satu penerima dari surat keluar
     */
    public function ajaxRemovePenerima($idPenerima = null)
    {
        $row = $this->penerimaModel->find($idPenerima);
        if (!$row) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data penerima tidak ditemukan']);
        }

        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));
        $surat   = $this->suratModel->find($row['IdSurat']);
        if (!$surat || (!$isAdmin && $surat['IdTpq'] != $idTpq)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Akses ditolak']);
        }

        $all = $this->penerimaModel->where('IdSurat', $row['IdSurat'])->findAll();
        if (count($all) <= 1) {
            return $this->response->setJSON(['success' => false, 'message' => 'Minimal harus tersisa 1 penerima pada surat']);
        }

        $wasSent   = (($row['StatusKirim'] ?? 'Belum') === 'Sudah');
        $openCount = (int) ($row['OpenCount'] ?? 0);
        $wasOpened = ($openCount > 0 || !empty($row['OpenedAt']));

        // Hapus permanen dari tbl_surat_penerima (sekaligus menonaktifkan AccessToken / link yang sudah terkirim)
        $deleted = $this->penerimaModel->delete($idPenerima);
        if (!$deleted) {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal menghapus data penerima dari database']);
        }

        $remaining = $this->penerimaModel->where('IdSurat', $row['IdSurat'])->findAll();
        $tujuanNama = $surat['TujuanNama'];
        if (!empty($remaining) && strcasecmp(trim((string)$tujuanNama), trim((string)$row['NamaPenerima'])) === 0) {
            $tujuanNama = $remaining[0]['NamaPenerima'];
            $this->suratModel->update($row['IdSurat'], ['TujuanNama' => $tujuanNama]);
        }

        $msg = $wasSent
            ? 'Penerima berhasil dihapus dari database dan link yang sudah terkirim telah dinonaktifkan.'
            : 'Penerima berhasil dihapus dari database.';

        return $this->response->setJSON([
            'success'       => true,
            'message'       => $msg,
            'wasSent'       => $wasSent,
            'wasOpened'     => $wasOpened,
            'openCount'     => $openCount,
            'totalPenerima' => count($remaining),
            'tujuanNama'    => $tujuanNama,
        ]);
    }

    private function normalizeWaPhone(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }
        return $digits;
    }

    /**
     * Aktifkan kembali atau buatkan token QR 10-karakter saat surat berubah dari Draft/Dibatalkan menjadi Final
     */
    public function activateSignerTokensForFinal(int $idSurat): void
    {
        $surat = $this->suratModel->find($idSurat);
        if (!$surat || empty($surat['PenandaTanganConfig'])) {
            return;
        }

        $config = is_string($surat['PenandaTanganConfig'])
            ? json_decode($surat['PenandaTanganConfig'], true)
            : $surat['PenandaTanganConfig'];

        if (!is_array($config) || empty($config['signers'])) {
            return;
        }

        $tokenModel    = new \App\Models\Administrasi\SuratSignerTokenModel();
        $configChanged = false;

        foreach ($config['signers'] as $idx => &$signer) {
            if (($signer['mode_ttd'] ?? 'Manual') !== 'QR') {
                continue;
            }

            $existingToken = !empty($signer['token_10'])
                ? $tokenModel->where('IdSurat', $idSurat)->where('Token', $signer['token_10'])->first()
                : $tokenModel->where('IdSurat', $idSurat)->where('SignerIndex', $idx + 1)->orderBy('Id', 'DESC')->first();

            if ($existingToken) {
                if ((int) $existingToken['IsRevoked'] === 1) {
                    $tokenModel->update($existingToken['Id'], [
                        'IsRevoked'     => 0,
                        'RevokedAt'     => null,
                        'RevokedReason' => null,
                    ]);
                }
                if (($signer['token_10'] ?? '') !== $existingToken['Token']) {
                    $signer['token_10'] = $existingToken['Token'];
                    $configChanged = true;
                }
            } else {
                $token10            = $tokenModel->generateUniqueToken();
                $signer['token_10'] = $token10;
                $configChanged      = true;

                $tokenModel->insert([
                    'IdSurat'     => $idSurat,
                    'SignerIndex' => $idx + 1,
                    'Token'       => $token10,
                    'Nama'        => function_exists('formatNamaGelar') ? formatNamaGelar($signer['nama'] ?? '') : ($signer['nama'] ?? ''),
                    'Jabatan'     => $signer['jabatan'] ?? '',
                    'Instansi'    => $signer['instansi'] ?? '',
                    'IsRevoked'   => 0,
                    'CreatedAt'   => date('Y-m-d H:i:s'),
                ]);
            }
        }
        unset($signer);

        if ($configChanged) {
            $this->suratModel->update($idSurat, [
                'PenandaTanganConfig' => json_encode($config),
            ]);
        }
    }

    private function resolveWatermarkText(?string $status): string
    {
        if ($status === 'Draft') {
            return 'DRAFT';
        }
        if ($status === 'Dibatalkan') {
            return 'DIBATALKAN';
        }
        return '';
    }

    public function applyMpdfWatermark(Mpdf $mpdf, ?string $status): void
    {
        $text = $this->resolveWatermarkText($status);
        if ($text === '') {
            return;
        }
        $mpdf->SetWatermarkText(new \Mpdf\WatermarkText($text, 82, 45, '#dc3545', 0.14));
        $mpdf->showWatermarkText = true;
    }

    /**
     * Sinkronisasi lampiran surat ke tbl_surat_lampiran dan bersihkan file fisik yang tidak dipakai
     */
    private function saveLampiranSurat(int $idSurat, array $lampiranList): void
    {
        $oldItems = $this->lampiranModel->getBySurat($idSurat);
        $oldPaths = array_filter(array_column($oldItems, 'PathFile'));

        $this->lampiranModel->where('IdSurat', $idSurat)->delete();

        $newPaths = [];
        foreach ($lampiranList as $idx => $item) {
            $jenis = ($item['JenisLampiran'] ?? 'File') === 'Desain' ? 'Desain' : 'File';
            $path  = $jenis === 'File' ? ($item['PathFile'] ?? null) : null;
            if (!empty($path)) {
                $newPaths[] = $path;
            }

            $this->lampiranModel->insert([
                'IdSurat'       => $idSurat,
                'JenisLampiran' => $jenis,
                'JudulLampiran' => $item['JudulLampiran'] ?? null,
                'KontenHtml'    => $jenis === 'Desain' ? ($item['KontenHtml'] ?? '') : null,
                'NamaFile'      => $jenis === 'File' ? ($item['NamaFile'] ?? 'Lampiran') : null,
                'PathFile'      => $path,
                'Ukuran'        => $jenis === 'File' ? (int)($item['Ukuran'] ?? 0) : null,
                'TipeFile'      => $jenis === 'File' ? ($item['TipeFile'] ?? null) : null,
                'Orientasi'     => (($item['Orientasi'] ?? 'Portrait') === 'Landscape') ? 'Landscape' : 'Portrait',
                'Urutan'        => $idx + 1,
            ]);
        }

        // Hapus file fisik yang sudah tidak dipakai di baris manapun
        $removedPaths = array_diff($oldPaths, $newPaths);
        foreach ($removedPaths as $relPath) {
            $stillUsed = $this->lampiranModel->where('PathFile', $relPath)->countAllResults();
            if ($stillUsed === 0) {
                $fullPath = FCPATH . ltrim($relPath, '/\\');
                if (file_exists($fullPath)) {
                    @unlink($fullPath);
                }
            }
        }
    }

    /**
     * Gabungkan seluruh lampiran (Desain HTML, Gambar, & PDF eksternal) ke instance mPDF
     */
    public function appendLampiranToMpdf(Mpdf $mpdf, array $lampiranList, array $template): void
    {
        if (empty($lampiranList)) {
            return;
        }

        $minDim     = min((float)$mpdf->w, (float)$mpdf->h);
        $maxDim     = max((float)$mpdf->w, (float)$mpdf->h);
        $origLeft   = (float)$mpdf->lMargin;
        $origRight  = (float)$mpdf->rMargin;

        foreach ($lampiranList as $lamp) {
            $jenis     = $lamp['JenisLampiran'] ?? 'File';
            $orient    = (($lamp['Orientasi'] ?? 'Portrait') === 'Landscape') ? 'L' : 'P';
            $sheetSize = ($orient === 'L') ? [$maxDim, $minDim] : [$minDim, $maxDim];

            if ($jenis === 'Desain') {
                $mpdf->AddPageByArray([
                    'orientation' => $orient,
                    'sheet-size'  => $sheetSize,
                ]);
                if ($orient === 'L') {
                    $mpdf->SetLeftMargin(14);
                    $mpdf->SetRightMargin(14);
                } else {
                    $mpdf->SetLeftMargin($origLeft);
                    $mpdf->SetRightMargin($origRight);
                }
                $mpdf->pgwidth = $mpdf->w - $mpdf->lMargin - $mpdf->rMargin;
                $html = view('backend/administrasi/surat_keluar/pdf/lampiran_desain_pdf', [
                    'lampiran' => $lamp,
                    'template' => $template,
                    'isPdf'    => true,
                ]);
                $mpdf->WriteHTML($html);
                continue;
            }

            $relPath  = $lamp['PathFile'] ?? '';
            $fullPath = FCPATH . ltrim($relPath, '/\\');
            if ($relPath === '' || !file_exists($fullPath)) {
                continue;
            }

            $ext = strtolower($lamp['TipeFile'] ?: pathinfo($fullPath, PATHINFO_EXTENSION));
            if ($ext === 'pdf') {
                try {
                    $pageCount = $mpdf->setSourceFile($fullPath);
                    for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                        $tplId   = $mpdf->importPage($pageNo);
                        $tplSize = $mpdf->getTemplateSize($tplId);
                        $pOrient = ($tplSize['width'] > $tplSize['height']) ? 'L' : 'P';
                        $mpdf->AddPageByArray([
                            'orientation' => $pOrient,
                            'sheet-size'  => [$tplSize['width'], $tplSize['height']],
                        ]);
                        $mpdf->useTemplate($tplId);
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'Gagal merge lampiran PDF (' . $relPath . '): ' . $e->getMessage());
                }
            } else {
                $mpdf->AddPageByArray([
                    'orientation' => $orient,
                    'sheet-size'  => $sheetSize,
                ]);
                if ($orient === 'L') {
                    $mpdf->SetLeftMargin(14);
                    $mpdf->SetRightMargin(14);
                } else {
                    $mpdf->SetLeftMargin($origLeft);
                    $mpdf->SetRightMargin($origRight);
                }
                $mpdf->pgwidth = $mpdf->w - $mpdf->lMargin - $mpdf->rMargin;
                $html = view('backend/administrasi/surat_keluar/pdf/lampiran_desain_pdf', [
                    'lampiran' => $lamp,
                    'template' => $template,
                    'isPdf'    => true,
                ]);
                $mpdf->WriteHTML($html);
            }
        }
    }

    // ----------------------------------------------------------------
    // Private Helpers
    // ----------------------------------------------------------------

    private function hasMdaSetting($idTpq, bool $isAdmin): bool
    {
        if ($isAdmin) {
            return true;
        }
        if (empty($idTpq) || (string)$idTpq === '0') {
            return false;
        }
        $toolsModel = new \App\Models\ToolsModel();
        return $toolsModel->getSettingAsBoolStrict((string)$idTpq, 'MDA_S1_ApakahMemilikiLembagaMDATA', false);
    }

    private function formatStringNomor($format, $urutan, $kodeTpq, $kodeKat, $bulan, $tahun)
    {
        $romawiMap = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V',
            6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X',
            11 => 'XI', 12 => 'XII'
        ];
        $bulanRomawi = $romawiMap[$bulan] ?? 'I';

        $output = $format;
        if (preg_match('/\[NO:(\d+)\]/', $output, $matches)) {
            $padLen = (int)$matches[1];
            $output = str_replace($matches[0], str_pad($urutan, $padLen, '0', STR_PAD_LEFT), $output);
        } else {
            $output = str_replace('[NO]', str_pad($urutan, 3, '0', STR_PAD_LEFT), $output);
        }

        $output = str_replace('[KODE-TPQ]', $kodeTpq, $output);
        $output = str_replace('[KODE-KAT]', $kodeKat, $output);
        $output = str_replace('[BLN-ROMAWI]', $bulanRomawi, $output);
        $output = str_replace('[BLN]', str_pad($bulan, 2, '0', STR_PAD_LEFT), $output);
        $output = str_replace('[TAHUN]', $tahun, $output);
        $output = str_replace('[TAHUN-PENDEK]', substr($tahun, -2), $output);

        return $output;
    }

    public function prepareSuratViewData($surat, $penerima = null, $template = null)
    {
        if (empty($template) && !empty($surat['IdTemplate'])) {
            $template = $this->templateModel->find($surat['IdTemplate']);
        }
        $template = $template ?? [];

        // Timpa konfigurasi layout jika dispesifikasikan dalam input surat (misal saat live preview wizard)
        if (!empty($surat['UkuranKertas'])) {
            $template['UkuranKertas'] = $surat['UkuranKertas'];
        }
        if (!empty($surat['Orientasi'])) {
            $template['Orientasi'] = $surat['Orientasi'];
        }
        if (!empty($surat['FontFamily'])) {
            $template['FontFamily'] = $surat['FontFamily'];
        }
        if (!empty($surat['FontSize'])) {
            $template['FontSize'] = $surat['FontSize'];
        }
        if (isset($surat['MarginAtas']) && $surat['MarginAtas'] !== '') {
            $template['MarginAtas'] = $surat['MarginAtas'];
        }
        if (isset($surat['MarginBawah']) && $surat['MarginBawah'] !== '') {
            $template['MarginBawah'] = $surat['MarginBawah'];
        }
        if (isset($surat['MarginKiri']) && $surat['MarginKiri'] !== '') {
            $template['MarginKiri'] = $surat['MarginKiri'];
        }
        if (isset($surat['MarginKanan']) && $surat['MarginKanan'] !== '') {
            $template['MarginKanan'] = $surat['MarginKanan'];
        }
        if (!empty($surat['SumberKop'])) {
            $template['SumberKop'] = $surat['SumberKop'];
            $template['ShowKopLembaga'] = ($surat['SumberKop'] === 'TanpaKop') ? 0 : 1;
        }
        if (isset($surat['IdKopCustom']) && $surat['IdKopCustom'] !== null && $surat['IdKopCustom'] !== '') {
            $template['IdKopCustom'] = (int)$surat['IdKopCustom'];
        } elseif (!empty($surat['SumberKop']) && $surat['SumberKop'] !== 'Kepanitiaan') {
            $template['IdKopCustom'] = null;
        }

        $sessionTpq = session()->get('IdTpq');
        $isAdmin    = ($sessionTpq === '0' || $sessionTpq === 0 || empty($sessionTpq));
        $idTpqRaw   = $isAdmin ? ($surat['IdTpq'] ?? '0') : $sessionTpq;
        $idTpq      = ($idTpqRaw !== null && $idTpqRaw !== '' && (string)$idTpqRaw !== '0') ? (string)$idTpqRaw : null;
        $tpq        = ($idTpq !== null) ? $this->tpqModel->find($idTpq) : null;

        // 1. Resolve Kop menggunakan Helper Unified
        $sumberKop   = $template['SumberKop'] ?? 'TPQ';
        $idKopCustom = !empty($template['IdKopCustom']) ? (int)$template['IdKopCustom'] : null;
        $kopData     = getKopSuratData($sumberKop, $idTpq, $idKopCustom);
        $kopImageSrc = $kopData['imageSrc'];
        $kopText     = $kopData['text'];

        // 2. Resolve Tanda Tangan Dinamis & Multi-Signer QR Code
        $ttd1            = null;
        $ttd2            = null;
        $ttdConfig       = null;
        $renderedSigners = [];
        $rawConfig       = $surat['PenandaTanganConfig'] ?? null;

        if (!empty($rawConfig)) {
            $decodedConfig = is_string($rawConfig) ? json_decode($rawConfig, true) : $rawConfig;
            if (is_array($decodedConfig) && !empty($decodedConfig['signers'])) {
                $ttdConfig = $decodedConfig;
                foreach ($decodedConfig['signers'] as $idx => $s) {
                    $namaSigner = $s['nama'] ?? '';
                    if (empty($namaSigner)) {
                        if (($s['sumber'] ?? '') === 'guru' && !empty($s['ref_id'])) {
                            $g = $this->guruModel->find($s['ref_id']);
                            if ($g) $namaSigner = $g['Nama'];
                        } elseif (($s['sumber'] ?? '') === 'master_tujuan' && !empty($s['ref_id'])) {
                            $m = $this->tujuanMasterModel->find($s['ref_id']);
                            if ($m) $namaSigner = $m['NamaTujuan'];
                        } elseif (($s['sumber'] ?? '') === 'fkpq') {
                            $db = \Config\Database::connect();
                            $fkpq = $db->table('tbl_fkpq')->get()->getRowArray();
                            if (!empty($fkpq['KetuaFkpq'])) $namaSigner = $fkpq['KetuaFkpq'];
                        }
                    }
                    if (empty($namaSigner)) {
                        $namaSigner = '____________________';
                    } else {
                        $namaSigner = function_exists('formatNamaGelar') ? formatNamaGelar($namaSigner) : $namaSigner;
                    }

                    $qrSrc         = null;
                    $validationUrl = null;
                    if (($s['mode_ttd'] ?? 'Manual') === 'QR') {
                        // URL QR Code verifikasi bersih 10 karakter
                        if (!empty($s['token_10'])) {
                            $cleanUrl = base_url('signature/verify/' . $s['token_10']);
                        } elseif (!empty($surat['Id'])) {
                            // Cek apakah sudah ada token terdaftar di tbl_surat_signer_tokens
                            $tokenModel = new \App\Models\Administrasi\SuratSignerTokenModel();
                            $existingToken = $tokenModel->where('IdSurat', $surat['Id'])
                                                        ->where('SignerIndex', $idx + 1)
                                                        ->where('IsRevoked', 0)
                                                        ->first();
                            if ($existingToken) {
                                $cleanUrl = base_url('signature/verify/' . $existingToken['Token']);
                            } else {
                                $cleanUrl = base_url('signature/validateSurat/' . $surat['Id'] . '?signer=' . ($idx + 1));
                            }
                        } else {
                            $cleanUrl = base_url('signature/verify/preview?s=' . ($idx + 1));
                        }

                        // Render gambar QR matriks murni dari cleanUrl (agar saat discan kamera HP URL-nya 100% bersih tanpa ?v=1.0)
                        try {
                            $options = new \chillerlan\QRCode\QROptions([
                                'outputType'   => \chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG,
                                'eccLevel'     => \chillerlan\QRCode\Common\EccLevel::M,
                                'imageBase64'  => true,
                                'addQuietzone' => true,
                                'quietzoneSize'=> 1,
                            ]);
                            $qrcode = new \chillerlan\QRCode\QRCode($options);
                            $qrSrc  = $qrcode->render($cleanUrl);
                        } catch (\Exception $e) {
                            log_message('error', 'QR Code generation failed: ' . $e->getMessage());
                            $qrSrc = null;
                        }

                        // Normalisasi URL tautan mPDF (hanya jika host tanpa titik seperti localhost, sertakan query bertitik agar mPDF menjadikannya /URI external link bukan internal bookmark /Dest)
                        $validationUrl = $cleanUrl;
                        if (!empty($validationUrl) && strpos($validationUrl, '.') === false) {
                            $validationUrl .= (strpos($validationUrl, '?') !== false ? '&' : '?') . 'v=1.0';
                        }
                    }

                    $renderedSigners[] = [
                        'signer_id'        => $s['signer_id'] ?? ('signer_' . ($idx + 1)),
                        'posisi'           => $s['posisi'] ?? 'kanan',
                        'sumber'           => $s['sumber'] ?? 'guru',
                        'nama'             => $namaSigner,
                        'jabatan'          => $s['jabatan'] ?? '',
                        'instansi'         => $s['instansi'] ?? '',
                        'nip'              => $s['nip'] ?? null,
                        'show_nip'         => !empty($s['show_nip']),
                        'show_instansi'    => !empty($s['show_instansi']),
                        'mode'             => $s['mode_ttd'] ?? 'Manual',
                        'token_10'         => $s['token_10'] ?? ($existingToken['Token'] ?? null),
                        'validation_url'   => $validationUrl,
                        'qrSrc'            => $qrSrc,
                        'label_mengetahui' => $s['label_mengetahui'] ?? ($decodedConfig['label_mengetahui'] ?? 'Mengetahui,'),
                    ];
                }

                // Backward compatibility mapping for ttd1 & ttd2
                $kananSigner = null;
                $kiriSigner  = null;
                foreach ($renderedSigners as $rs) {
                    if ($rs['posisi'] === 'kanan' && !$kananSigner) $kananSigner = $rs;
                    if ($rs['posisi'] === 'kiri'  && !$kiriSigner)  $kiriSigner  = $rs;
                }
                $ttd1 = $kananSigner ?: ($renderedSigners[0] ?? null);
                $ttd2 = $kiriSigner  ?: ($renderedSigners[1] ?? null);
            }
        }

        // Fallback jika belum ada konfigurasi dinamis (surat lama)
        if (empty($renderedSigners) && (!isset($template['ShowMengetahui']) || !empty($template['ShowMengetahui']) || !empty($surat['IdPenandaTangan1']) || !empty($surat['Jabatan1']))) {
            $nama1  = '____________________';
            $nip1   = null;
            $qrSrc1 = null;

            if (!empty($surat['IdPenandaTangan1'])) {
                $guru1 = $this->guruModel->find($surat['IdPenandaTangan1']);
                if ($guru1) {
                    $nama1 = $guru1['Nama'];
                    $nip1  = $guru1['IdGuru'] ?? null;
                }
            } elseif ($sumberKop === 'FKPQ') {
                $db = \Config\Database::connect();
                $fkpq = $db->table('tbl_fkpq')->get()->getRowArray();
                if (!empty($fkpq['KetuaFkpq'])) {
                    $nama1 = $fkpq['KetuaFkpq'];
                }
            } elseif (!empty($tpq['KepalaSekolah'])) {
                $nama1 = $tpq['KepalaSekolah'];
            }

            // Generate QR Code Digital Verifikasi Resmi jika Mode QR
            $validationUrl1 = null;
            if (($surat['ModeTtd1'] ?? 'Manual') === 'QR') {
                $validationUrl1 = !empty($surat['Id']) 
                    ? base_url('signature/validateSurat/' . $surat['Id']) 
                    : base_url('signature/validateSurat?preview=1&no=' . urlencode($surat['NomorSurat'] ?? ''));

                if (!empty($validationUrl1) && strpos($validationUrl1, '.') === false) {
                    $validationUrl1 .= (strpos($validationUrl1, '?') !== false ? '&' : '?') . 'v=1.0';
                }

                try {
                    $options = new \chillerlan\QRCode\QROptions([
                        'outputType'   => \chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG,
                        'eccLevel'     => \chillerlan\QRCode\Common\EccLevel::M,
                        'imageBase64'  => true,
                        'addQuietzone' => true,
                        'quietzoneSize'=> 1,
                    ]);
                    $qrcode = new \chillerlan\QRCode\QRCode($options);
                    $qrSrc1 = $qrcode->render($validationUrl1);
                } catch (\Exception $e) {
                    log_message('error', 'QR Code generation failed (TTD1): ' . $e->getMessage());
                    $qrSrc1 = null;
                }
            }

            $ttd1 = [
                'nama'           => $nama1,
                'jabatan'        => $surat['Jabatan1'] ?? ($sumberKop === 'FKPQ' ? 'Ketua FKPQ' : 'Kepala TPQ'),
                'qrSrc'          => $qrSrc1,
                'validation_url' => $validationUrl1,
                'nip'            => $nip1,
                'mode'           => $surat['ModeTtd1'] ?? 'Manual'
            ];

            if (!empty($surat['IdPenandaTangan2']) || !empty($surat['Jabatan2'])) {
                $nama2          = '____________________';
                $nip2           = null;
                $qrSrc2         = null;
                $validationUrl2 = null;

                if (!empty($surat['IdPenandaTangan2'])) {
                    $guru2 = $this->guruModel->find($surat['IdPenandaTangan2']);
                    if ($guru2) {
                        $nama2 = $guru2['Nama'];
                        $nip2  = $guru2['IdGuru'] ?? null;
                    }
                }

                if (($surat['ModeTtd2'] ?? 'Manual') === 'QR') {
                    $validationUrl2 = !empty($surat['Id']) 
                        ? base_url('signature/validateSurat/' . $surat['Id']) 
                        : base_url('signature/validateSurat?preview=1&no=' . urlencode($surat['NomorSurat'] ?? ''));

                    if (!empty($validationUrl2) && strpos($validationUrl2, '.') === false) {
                        $validationUrl2 .= (strpos($validationUrl2, '?') !== false ? '&' : '?') . 'v=1.0';
                    }

                    try {
                        $options = new \chillerlan\QRCode\QROptions([
                            'outputType'   => \chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG,
                            'eccLevel'     => \chillerlan\QRCode\Common\EccLevel::M,
                            'imageBase64'  => true,
                            'addQuietzone' => true,
                            'quietzoneSize'=> 1,
                        ]);
                        $qrcode = new \chillerlan\QRCode\QRCode($options);
                        $qrSrc2 = $qrcode->render($validationUrl2);
                    } catch (\Exception $e) {
                        log_message('error', 'QR Code generation failed (TTD2): ' . $e->getMessage());
                        $qrSrc2 = null;
                    }
                }

                $ttd2 = [
                    'nama'           => $nama2,
                    'jabatan'        => $surat['Jabatan2'] ?? 'Sekretaris',
                    'qrSrc'          => $qrSrc2,
                    'validation_url' => $validationUrl2,
                    'nip'            => $nip2,
                    'mode'           => $surat['ModeTtd2'] ?? 'Manual'
                ];
            }
        }

        // Enrich metadata penerima (untuk cetakPdf / cetakZip dari DB tbl_surat_penerima)
        $penerima = is_array($penerima) ? $penerima : [];
        if (!empty($penerima['IdReferensi'])) {
            $dbEnrich = \Config\Database::connect();
            $tipeP    = trim((string)($penerima['TipePenerima'] ?? ''));
            $refId    = $penerima['IdReferensi'];
            if ($tipeP === 'Guru') {
                $gRow = $dbEnrich->table('tbl_guru')->select('JenisKelamin, Jabatan, TempatTugas')->where('IdGuru', $refId)->get()->getRowArray();
                if (!$gRow && !empty($penerima['NamaPenerima'])) {
                    // Fallback jika IdReferensi di tbl_surat_penerima terpotong INT (2147483647)
                    $gRow = $dbEnrich->table('tbl_guru')
                        ->select('JenisKelamin, Jabatan, TempatTugas')
                        ->where('LOWER(TRIM(Nama))', strtolower(trim((string)$penerima['NamaPenerima'])))
                        ->get()->getRowArray();
                }
                if ($gRow) {
                    $jkRaw = strtolower(trim($gRow['JenisKelamin'] ?? ''));
                    $penerima['jenis_kelamin']   = $gRow['JenisKelamin'] ?? '';
                    $penerima['sapaan_otomatis'] = (strpos($jkRaw, 'l') === 0) ? 'Ustadz' : ((strpos($jkRaw, 'p') === 0) ? 'Ustadzah' : 'Ustadz/Ustadzah');
                    $penerima['jabatan']         = $gRow['Jabatan'] ?? ($penerima['JabatanPenerima'] ?? '');
                    $penerima['tempat_tugas']    = $gRow['TempatTugas'] ?? '';
                }
            } elseif ($tipeP === 'Wali Santri' || $tipeP === 'WaliSantri' || $tipeP === 'Santri') {
                $sRow = $dbEnrich->table('tbl_santri_baru s')
                    ->select('s.NamaSantri, s.NamaAyah, s.NamaIbu, s.NamaWali, COALESCE(k_ks.NamaKelas, k.NamaKelas) as NamaKelas')
                    ->join('tbl_kelas k', 'k.IdKelas = s.IdKelas', 'left')
                    ->join('tbl_kelas_santri ks', 'ks.IdSantri = s.IdSantri AND ks.Status = 1', 'left')
                    ->join('tbl_kelas k_ks', 'k_ks.IdKelas = ks.IdKelas', 'left')
                    ->where('s.IdSantri', $refId)
                    ->get()->getRowArray();
                if ($sRow) {
                    $waliName = !empty($sRow['NamaAyah']) ? $sRow['NamaAyah'] : (!empty($sRow['NamaIbu']) ? $sRow['NamaIbu'] : (!empty($sRow['NamaWali']) ? $sRow['NamaWali'] : ''));
                    $penerima['sapaan_wali'] = !empty($sRow['NamaAyah']) ? 'Bapak' : (!empty($sRow['NamaIbu']) ? 'Ibu' : 'Bapak/Ibu');
                    $penerima['wali']        = $waliName ? formatNamaGelar($waliName) : ($penerima['NamaPenerima'] ?? '');
                    $penerima['santri']      = !empty($sRow['NamaSantri']) ? formatNamaGelar($sRow['NamaSantri']) : '';
                    $penerima['kelas']       = $sRow['NamaKelas'] ?? '';
                }
            } elseif ($tipeP === 'Master' || $tipeP === 'TujuanMaster' || $tipeP === '') {
                $mRow = $dbEnrich->table('tbl_surat_tujuan_master')->where('Id', $refId)->get()->getRowArray();
                if ($mRow) {
                    $jkVal = strtoupper(trim((string)($mRow['JenisKelamin'] ?? '')));
                    $penerima['jenis_kelamin']   = $jkVal;
                    $penerima['sapaan_otomatis'] = ($jkVal === 'L') ? 'Bapak' : (($jkVal === 'P') ? 'Ibu' : 'Bapak/Ibu');
                    $penerima['jabatan']         = $mRow['Jabatan'] ?? ($penerima['JabatanPenerima'] ?? '');
                    $penerima['instansi']        = $mRow['Instansi'] ?? '';
                    $penerima['alamat']          = $mRow['Alamat'] ?? '';
                    $penerima['kota']            = $mRow['Kota'] ?? '';
                }
            } elseif ($tipeP === 'Manual' && !empty($surat['IdTujuanMaster'])) {
                $mRow = $dbEnrich->table('tbl_surat_tujuan_master')->where('Id', (int)$surat['IdTujuanMaster'])->get()->getRowArray();
                if ($mRow) {
                    $jkVal = strtoupper(trim((string)($mRow['JenisKelamin'] ?? '')));
                    $penerima['jenis_kelamin']   = $jkVal;
                    $penerima['sapaan_otomatis'] = ($jkVal === 'L') ? 'Bapak' : (($jkVal === 'P') ? 'Ibu' : 'Bapak/Ibu');
                }
            }
        }

        $tujuanConfig = null;
        if (!empty($surat['TujuanConfig'])) {
            $tujuanConfig = is_string($surat['TujuanConfig']) ? json_decode($surat['TujuanConfig'], true) : $surat['TujuanConfig'];
        }
        if (empty($penerima['jenis_kelamin']) && is_array($tujuanConfig) && !empty($tujuanConfig['manual_jk'])) {
            $jkCfg = strtoupper(trim((string)$tujuanConfig['manual_jk']));
            $penerima['jenis_kelamin']   = $jkCfg;
            $penerima['sapaan_otomatis'] = ($jkCfg === 'L') ? 'Bapak' : (($jkCfg === 'P') ? 'Ibu' : 'Bapak/Ibu');
        }

        // 3. Substitusi Variabel Isi Surat
        $isiSurat = $surat['IsiSurat'] ?? '';
        $rawNamaTujuan   = $penerima['NamaPenerima'] ?? $surat['TujuanNama'] ?? '-';
        $namaTujuanFinal = ($rawNamaTujuan !== '-' && function_exists('formatNamaGelar'))
            ? formatNamaGelar($rawNamaTujuan)
            : $rawNamaTujuan;
        $jabatanFinal    = $penerima['JabatanPenerima'] ?? $surat['TujuanJabatan'] ?? '';

        $sapaanUntukIsi = function_exists('resolveSapaanPenerima')
            ? resolveSapaanPenerima($penerima, is_array($tujuanConfig) ? $tujuanConfig : [], false)
            : 'Bapak/Ibu';

        $placeholders = [
            '{{NOMOR_SURAT}}'   => $surat['NomorSurat'] ?? '-',
            '{{TANGGAL_SURAT}}' => !empty($surat['Tanggal']) ? formatTanggalIndonesia($surat['Tanggal']) : formatTanggalIndonesia(date('Y-m-d')),
            '{{HAL}}'           => $surat['Hal'] ?? '-',
            '{{LAMPIRAN}}'      => $surat['Lampiran'] ?? '-',
            '{{SAPAAN}}'        => $sapaanUntukIsi,
            '{{SAPAAN_NAMA}}'   => trim(($sapaanUntukIsi !== '' ? ($sapaanUntukIsi . ' ') : '') . $namaTujuanFinal),
            '{{NAMA_TUJUAN}}'   => $namaTujuanFinal,
            '{{JABATAN_TUJUAN}}'=> $jabatanFinal,
            '{{NAMA_TPQ}}'      => $tpq['NamaTpq'] ?? 'TPQ',
            '{{ALAMAT_TPQ}}'    => $tpq['Alamat'] ?? '',
            '{{NAMA_GURU}}'     => $namaTujuanFinal,
            '{{NAMA_SANTRI}}'   => $penerima['santri'] ?? $namaTujuanFinal,
            '{{NAMA_WALI}}'     => $penerima['wali'] ?? $namaTujuanFinal,
            '{{NAMA_KELAS}}'    => $penerima['kelas'] ?? '',
        ];

        $renderedIsiSurat = str_replace(array_keys($placeholders), array_values($placeholders), $isiSurat);

        $hasQrSignature = false;
        foreach ($renderedSigners as $rs) {
            if (($rs['mode'] ?? '') === 'QR') {
                $hasQrSignature = true;
                break;
            }
        }
        if (!$hasQrSignature && (($surat['ModeTtd1'] ?? '') === 'QR' || ($surat['ModeTtd2'] ?? '') === 'QR')) {
            $hasQrSignature = true;
        }

        return [
            'surat'            => $surat,
            'penerima'         => $penerima,
            'tujuanConfig'     => is_array($tujuanConfig) ? $tujuanConfig : [],
            'tpq'              => $tpq,
            'template'         => $template,
            'kopImageSrc'      => $kopImageSrc,
            'kopText'          => $kopText,
            'ttd1'             => $ttd1,
            'ttd2'             => $ttd2,
            'ttdConfig'        => $ttdConfig,
            'renderedSigners'  => $renderedSigners,
            'renderedIsiSurat' => $renderedIsiSurat,
            'hasQrSignature'   => $hasQrSignature,
            'watermarkText'    => $this->resolveWatermarkText($surat['Status'] ?? 'Final'),
            'isPdf'            => false,
        ];
    }

    /**
     * Footer resmi gaya ringkas SRIKANDI / BSrE untuk surat bertanda tangan QR
     */
    public function buildQrFooterHtml(): string
    {
        return '<div style="border-top: 0.5pt solid #cbd5e1; padding-top: 4pt; font-family: Arial, sans-serif; font-size: 7.5pt; color: #555555; line-height: 1.35;">'
            . 'Dokumen ini telah ditandatangani secara elektronik menggunakan QR Code oleh Sistem TPQ Smart.<br>'
            . 'Keabsahan dokumen dapat diverifikasi dengan memindai QR Code pada bagian tanda tangan.'
            . '</div>';
    }

    /**
     * Ambil daftar guru penanda tangan dengan memastikan guru tersimpan selalu ada di list
     */
    private function getGuruListForSurat($idTpq, $isAdmin, $surat = null): array
    {
        $builder = $this->guruModel->where('Status', 1);

        if ($isAdmin || empty($idTpq)) {
            $guruList = $builder->orderBy('Nama', 'ASC')->findAll();
        } else {
            $guruList = $builder->where('IdTpq', $idTpq)->orderBy('Nama', 'ASC')->findAll();
        }

        if (!empty($surat['IdPenandaTangan1'])) {
            $found = false;
            foreach ($guruList as $g) {
                if ((string)$g['IdGuru'] === (string)$surat['IdPenandaTangan1']) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $g1 = $this->guruModel->find($surat['IdPenandaTangan1']);
                if ($g1) {
                    array_unshift($guruList, $g1);
                }
            }
        }

        if (!empty($surat['IdPenandaTangan2'])) {
            $found = false;
            foreach ($guruList as $g) {
                if ((string)$g['IdGuru'] === (string)$surat['IdPenandaTangan2']) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $g2 = $this->guruModel->find($surat['IdPenandaTangan2']);
                if ($g2) {
                    $guruList[] = $g2;
                }
            }
        }

        return $guruList;
    }

    /**
     * Resolve nama font internal mPDF agar metrik identik dengan @font-face di browser
     */
    public function resolveMpdfDefaultFont(?string $fontFamily): string
    {
        $key = strtolower(trim((string) $fontFamily));
        if (in_array($key, ['arial', 'calibri'], true)) {
            return 'freesans';
        }
        return 'freeserif';
    }

    /**
     * Resolve format kertas untuk mPDF (mPDF memerlukan array [w, h] dalam mm untuk F4 / Folio)
     */
    public function resolveMpdfPaperFormat(string $ukuran): string|array
    {
        $ukuranUpper = strtoupper(trim($ukuran));
        if (in_array($ukuranUpper, ['F4', 'FOLIO'])) {
            return [215, 330];
        }
        return $ukuran;
    }

    /**
     * Resolve format kertas untuk Dompdf (Dompdf memerlukan bounding box [0, 0, w, h] dalam pt untuk F4)
     */
    private function resolveDompdfPaperFormat(string $ukuran): string|array
    {
        $ukuranUpper = strtoupper(trim($ukuran));
        if (in_array($ukuranUpper, ['F4', 'FOLIO'])) {
            return [0, 0, 609.45, 935.43];
        }
        return $ukuran;
    }
}
