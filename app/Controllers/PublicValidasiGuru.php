<?php

namespace App\Controllers;

use App\Controllers\Backend\Wilayah;
use App\Libraries\ValidasiGuruPublikService;
use App\Models\GuruBerkasModel;
use App\Models\GuruModel;
use App\Models\HelpFunctionModel;
use App\Models\TpqModel;

class PublicValidasiGuru extends BaseController
{
    protected ValidasiGuruPublikService $service;
    protected GuruModel $guruModel;
    protected HelpFunctionModel $helpFunction;

    public function __construct()
    {
        $this->service      = new ValidasiGuruPublikService();
        $this->guruModel    = new GuruModel();
        $this->helpFunction = new HelpFunctionModel();
    }

    /**
     * Halaman publik validasi mandiri guru (/validasi-guru)
     */
    public function index()
    {
        if ($this->request->getGet('reset') === '1') {
            session()->remove(['vg_pending_id', 'vg_pending_exp', 'vg_verified_id', 'vg_verified_exp']);
            return redirect()->to(base_url('validasi-guru'));
        }

        $cfg = $this->service->getConfig();
        if (empty($cfg['aktif'])) {
            return view('public/validasi_guru', [
                'closed' => true,
                'cfg'    => $cfg,
            ]);
        }

        $verifiedId       = (string) (session()->get('vg_verified_id') ?? '');
        $verifiedExp      = (int) (session()->get('vg_verified_exp') ?? 0);
        $hasActiveSession = false;
        if ($verifiedId !== '' && time() <= $verifiedExp) {
            $g = $this->guruModel->find($verifiedId);
            if ($g && (string) ($g['Status'] ?? '1') === '1' && !$this->service->getValidationStatus($g)['sudah_validasi']) {
                $hasActiveSession = true;
            }
        }

        $progress = !empty($cfg['tampilkan_progres_publik'])
            ? $this->service->getProgressSummary($cfg['kecamatan_filter'], true)
            : null;

        return view('public/validasi_guru', [
            'closed'           => false,
            'cfg'              => $cfg,
            'progress'         => $progress,
            'hasActiveSession' => $hasActiveSession,
        ]);
    }

    /**
     * AJAX: Cek NIK atau No HP + Rate limit progresif (1m, 2m, 3m...)
     */
    public function cekIdentitas()
    {
        $cfg = $this->service->getConfig();
        if (empty($cfg['aktif'])) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Halaman validasi publik saat ini sedang ditutup oleh Admin.',
            ]);
        }

        $rlCheck = $this->checkRateLimit();
        if (!$rlCheck['allowed']) {
            return $this->response->setStatusCode(429)->setJSON([
                'success'      => false,
                'rate_limited' => true,
                'wait_seconds' => $rlCheck['wait_seconds'],
                'message'      => $rlCheck['message'],
            ]);
        }

        $rawInput = (string) ($this->request->getPost('identitas') ?? '');
        $parsed   = $this->service->parseAndValidateIdentitas($rawInput);
        if (!$parsed['valid']) {
            return $this->response->setJSON([
                'success' => false,
                'message' => $parsed['message'],
            ]);
        }

        $matches = [];
        if ($parsed['type'] === 'nik') {
            $row = $this->guruModel->find($parsed['normalized']);
            if ($row) {
                $matches[] = $row;
            }
        } else {
            // Cari No HP dengan normalisasi (08xxx / 628xxx / +628xxx)
            $hpTarget = $parsed['normalized'];
            $allGuru  = $this->guruModel
                ->select('IdGuru, IdTpq, Nama, NoHp, Status, TanggalLahir, LinkPhoto, Metadata')
                ->where('NoHp !=', '')
                ->findAll();
            foreach ($allGuru as $g) {
                $digits = preg_replace('/\D+/', '', (string) ($g['NoHp'] ?? ''));
                if (strpos($digits, '628') === 0) {
                    $digits = '0' . substr($digits, 2);
                }
                if ($digits === $hpTarget) {
                    $matches[] = $g;
                }
            }
        }

        if (count($matches) === 0) {
            $rl = $this->recordFailedAttempt();
            $msg = 'Data tidak ditemukan. Pastikan NIK (16 angka) atau No. HP sudah terdaftar di TPQ Anda.';
            if ($rl['locked']) {
                $msg = $rl['message'];
            }
            return $this->response->setJSON([
                'success'      => false,
                'rate_limited' => $rl['locked'],
                'wait_seconds' => $rl['wait_seconds'],
                'message'      => $msg,
            ]);
        }

        if (count($matches) > 1) {
            return $this->response->setJSON([
                'success'  => false,
                'need_nik' => true,
                'message'  => 'Nomor HP ini tercatat pada lebih dari satu data guru. Silakan masukkan 16 angka NIK Anda.',
            ]);
        }

        $guru = $matches[0];

        // Cek status aktif guru
        if ((string) ($guru['Status'] ?? '1') !== '1') {
            return $this->response->setJSON([
                'success' => false,
                'blocked' => true,
                'reason'  => 'nonaktif',
                'message' => 'Status data guru Anda saat ini TIDAK AKTIF. Silakan hubungi Lembaga / Operator TPQ Anda untuk konfirmasi.',
            ]);
        }

        // Cek apakah sudah pernah divalidasi (mandiri atau sekretaris/operator)
        $valStatus = $this->service->getValidationStatus($guru);
        if ($valStatus['sudah_validasi']) {
            $infoWaktu = $valStatus['mandiri_at'] ?: ($valStatus['sekretaris_at'] ?: '');
            $waktuText = $infoWaktu !== '' ? ' pada ' . date('d-m-Y H:i', strtotime($infoWaktu)) : '';
            $prefixSubjek = ($parsed['type'] === 'hp')
                ? 'Data guru dengan Nomor HP ini'
                : 'NIK ini';
            return $this->response->setJSON([
                'success' => false,
                'blocked' => true,
                'reason'  => 'already_validated',
                'message' => $prefixSubjek . ' sudah selesai divalidasi' . $waktuText . ' dan tidak dapat diubah lagi. Jika Anda tidak merasa melakukan validasi, silakan hubungi Operator Lembaga.',
            ]);
        }

        // Lolos cek awal: reset rate limit, simpan pending di session
        $this->clearRateLimit();
        $sessionSec = !empty($cfg['batas_waktu_aktif'])
            ? max(300, ((int) ($cfg['batas_waktu_menit'] ?? 30)) * 60)
            : 86400;
        $pendingExp = time() + $sessionSec;
        session()->set([
            'vg_pending_id'  => (string) $guru['IdGuru'],
            'vg_pending_exp' => $pendingExp,
        ]);

        $tpqModel = new TpqModel();
        $tpq      = !empty($guru['IdTpq']) ? $tpqModel->find($guru['IdTpq']) : null;

        $fotoFile = trim((string) ($guru['LinkPhoto'] ?? ''));
        $fotoUrl  = ($fotoFile !== '' && is_file(FCPATH . 'uploads/profil/user/' . $fotoFile))
            ? base_url('uploads/profil/user/' . $fotoFile)
            : null;

        // Ambil 2 huruf inisial dari nama inti (abaikan gelar depan & gelar belakang)
        $namaBersih = trim(explode(',', (string) ($guru['Nama'] ?? ''), 2)[0]);
        $namaBersih = preg_replace('/^(dr\.|Dr\.|Prof\.|H\.|Hj\.)\s+/i', '', $namaBersih);
        $kataNama   = preg_split('/\s+/', trim($namaBersih), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($kataNama) >= 2) {
            $initials = mb_strtoupper(mb_substr($kataNama[0], 0, 1) . mb_substr($kataNama[1], 0, 1));
        } elseif (count($kataNama) === 1) {
            $initials = mb_strtoupper(mb_substr($kataNama[0], 0, 2));
        } else {
            $initials = 'GR';
        }

        return $this->response->setJSON([
            'success'            => true,
            'masked_nama'        => $this->service->maskNama((string) ($guru['Nama'] ?? '')),
            'nama_tpq'           => $tpq['NamaTpq'] ?? ($guru['TempatTugas'] ?? '-'),
            'require_tgl_lahir'  => !empty($cfg['wajib_tgl_lahir']),
            'foto_url'           => $fotoUrl,
            'initials'           => $initials,
            'batas_waktu_aktif'  => !empty($cfg['batas_waktu_aktif']),
            'session_expires_at' => $pendingExp,
        ]);
    }

    /**
     * AJAX: Konfirmasi identitas ("Ya, Ini Saya" + opsional verifikasi tanggal lahir)
     */
    public function konfirmasiIdentitas()
    {
        $cfg = $this->service->getConfig();
        if (empty($cfg['aktif'])) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Validasi publik ditutup.']);
        }

        $rlCheck = $this->checkRateLimit();
        if (!$rlCheck['allowed']) {
            return $this->response->setStatusCode(429)->setJSON([
                'success'      => false,
                'rate_limited' => true,
                'wait_seconds' => $rlCheck['wait_seconds'],
                'message'      => $rlCheck['message'],
            ]);
        }

        $pendingId  = (string) (session()->get('vg_pending_id') ?? '');
        $pendingExp = (int) (session()->get('vg_pending_exp') ?? 0);
        if ($pendingId === '' || time() > $pendingExp) {
            return $this->response->setJSON([
                'success' => false,
                'expired' => true,
                'message' => 'Sesi konfirmasi habis. Silakan masukkan kembali NIK atau No. HP Anda.',
            ]);
        }

        $guru = $this->guruModel->find($pendingId);
        if (!$guru || (string) ($guru['Status'] ?? '1') !== '1') {
            return $this->response->setJSON(['success' => false, 'message' => 'Data guru tidak valid atau tidak aktif.']);
        }

        if ($this->service->getValidationStatus($guru)['sudah_validasi']) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'NIK ini sudah selesai divalidasi sebelumnya.',
            ]);
        }

        $alreadyVerified = (string) (session()->get('vg_verified_id') ?? '') === $pendingId
            && time() <= (int) (session()->get('vg_verified_exp') ?? 0);

        if (!$alreadyVerified && !empty($cfg['wajib_tgl_lahir'])) {
            $inputTgl = trim((string) ($this->request->getPost('tanggal_lahir') ?? ''));
            $dbTgl    = trim((string) ($guru['TanggalLahir'] ?? ''));
            if ($inputTgl === '' || ($dbTgl !== '' && $inputTgl !== $dbTgl)) {
                $rl = $this->recordFailedAttempt();
                return $this->response->setJSON([
                    'success'      => false,
                    'rate_limited' => $rl['locked'],
                    'wait_seconds' => $rl['wait_seconds'],
                    'message'      => $rl['locked']
                        ? $rl['message']
                        : 'Tanggal lahir tidak cocok dengan data kami. Silakan periksa kembali.',
                ]);
            }
        }

        $this->clearRateLimit();
        $sessionSec = !empty($cfg['batas_waktu_aktif'])
            ? max(300, ((int) ($cfg['batas_waktu_menit'] ?? 30)) * 60)
            : 86400;
        $verifiedExp = time() + $sessionSec;
        session()->set([
            'vg_verified_id'  => $pendingId,
            'vg_verified_exp' => $verifiedExp,
        ]);

        // Pecah gelar depan/belakang konsisten dengan form backend
        $rawNamaFull   = trim((string) ($guru['Nama'] ?? ''));
        $namaParts     = explode(',', $rawNamaFull, 2);
        $namaBagianDep = trim($namaParts[0] ?? '');
        $gelarBelakang = isset($namaParts[1]) ? trim($namaParts[1]) : '';
        $gelarDepan    = '';
        if (preg_match('/^(dr\.|Dr\.|Prof\.|H\.|Hj\.)\s+(.+)$/i', $namaBagianDep, $mGelar)) {
            $gelarDepan    = trim($mGelar[1]);
            $namaBagianDep = trim($mGelar[2]);
        }

        $tpqModel = new TpqModel();
        $tpq      = !empty($guru['IdTpq']) ? $tpqModel->find($guru['IdTpq']) : null;

        $lampiranList = [];
        if (!empty($cfg['izinkan_lihat_lampiran'])) {
            $lampiranList = $this->getGuruLampiranList($pendingId);
        }

        return $this->response->setJSON([
            'success'            => true,
            'batas_waktu_aktif'  => !empty($cfg['batas_waktu_aktif']),
            'session_expires_at' => $verifiedExp,
            'lampiranList'       => $lampiranList,
            'guru'         => [
                'IdGuru'             => $guru['IdGuru'],
                'NamaTpq'            => $tpq['NamaTpq'] ?? ($guru['TempatTugas'] ?? '-'),
                'GelarDepan'         => $gelarDepan,
                'Nama'               => $namaBagianDep,
                'GelarBelakang'      => $gelarBelakang,
                'NamaLengkap'        => $rawNamaFull,
                'TempatLahir'        => $guru['TempatLahir'] ?? '',
                'TanggalLahir'       => $guru['TanggalLahir'] ?? '',
                'JenisKelamin'       => $guru['JenisKelamin'] ?? '',
                'PendidikanTerakhir' => $guru['PendidikanTerakhir'] ?? '',
                'Alamat'             => $guru['Alamat'] ?? '',
                'Rt'                 => $guru['Rt'] ?? '',
                'Rw'                 => $guru['Rw'] ?? '',
                'Provinsi'           => $guru['Provinsi'] ?? 'Kepulauan Riau',
                'Kabupaten'          => $guru['Kabupaten'] ?? 'Kabupaten Bintan',
                'Kecamatan'          => $guru['Kecamatan'] ?? '',
                'KelurahanDesa'      => $guru['KelurahanDesa'] ?? '',
                'NoHp'               => $guru['NoHp'] ?? '',
                'TanggalMulaiTugas'  => $guru['TanggalMulaiTugas'] ?? '',
                'NoRekBpr'           => $guru['NoRekBpr'] ?? '',
                'NoRekRiauKepri'     => $guru['NoRekRiauKepri'] ?? '',
                'Npwp'               => $guru['Npwp'] ?? '',
                'NoSk'               => $guru['NoSk'] ?? '',
                'Profesi'            => $guru['Profesi'] ?? '',
                'Jabatan'            => $guru['Jabatan'] ?? '',
                'AlamatTugas'        => $guru['AlamatTugas'] ?? '',
                'foto_url'           => !empty($guru['LinkPhoto']) ? base_url('uploads/profil/user/' . $guru['LinkPhoto']) : '/images/no-photo.jpg',
            ],
        ]);
    }

    /**
     * AJAX: Simpan hasil validasi mandiri ke tbl_guru + simpan backup before/after di Metadata
     */
    public function simpanValidasi()
    {
        $cfg = $this->service->getConfig();
        if (empty($cfg['aktif'])) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Validasi publik ditutup.']);
        }

        $verifiedId  = (string) (session()->get('vg_verified_id') ?? '');
        $verifiedExp = (int) (session()->get('vg_verified_exp') ?? 0);
        if ($verifiedId === '' || time() > $verifiedExp) {
            return $this->response->setJSON([
                'success' => false,
                'expired' => true,
                'message' => 'Sesi validasi Anda telah berakhir. Silakan ulangi dari halaman awal.',
            ]);
        }

        $guru = $this->guruModel->find($verifiedId);
        if (!$guru || (string) ($guru['Status'] ?? '1') !== '1') {
            return $this->response->setJSON(['success' => false, 'message' => 'Data guru tidak ditemukan atau tidak aktif.']);
        }

        if ($this->service->getValidationStatus($guru)['sudah_validasi']) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'NIK ini sudah selesai divalidasi sebelumnya.',
            ]);
        }

        helper(['text_format', 'nilai']);

        $nama          = trim((string) ($this->request->getPost('Nama') ?? ''));
        $gelarDepan    = trim((string) ($this->request->getPost('GelarDepan') ?? ''));
        $gelarBelakang = trim((string) ($this->request->getPost('GelarBelakang') ?? ''));

        if ($nama === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Nama lengkap wajib diisi.']);
        }

        $noHp = preg_replace('/\D+/', '', (string) ($this->request->getPost('NoHp') ?? ''));
        if (strpos($noHp, '628') === 0) {
            $noHp = '0' . substr($noHp, 2);
        }
        if ($noHp !== '' && !preg_match('/^08[0-9]{8,11}$/', $noHp)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Format No. HP harus diawali 08 (10–13 angka).']);
        }

        $namaGabung = $nama;
        if ($gelarDepan !== '') {
            $namaGabung = $gelarDepan . ' ' . $namaGabung;
        }
        if ($gelarBelakang !== '') {
            $namaGabung .= ', ' . $gelarBelakang;
        }

        $updateGuru = [
            'Nama'               => formatNamaGuru($namaGabung),
            'TempatLahir'        => trim((string) toTitleCase((string) ($this->request->getPost('TempatLahir') ?? ''))),
            'TanggalLahir'       => trim((string) ($this->request->getPost('TanggalLahir') ?? '')) ?: null,
            'JenisKelamin'       => trim((string) ($this->request->getPost('JenisKelamin') ?? '')),
            'Agama'              => 'Islam',
            'PendidikanTerakhir' => trim((string) ($this->request->getPost('PendidikanTerakhir') ?? '')),
            'Alamat'             => trim((string) toTitleCase((string) ($this->request->getPost('Alamat') ?? ''))),
            'Rt'                 => trim((string) ($this->request->getPost('Rt') ?? '')) !== '' ? (int) $this->request->getPost('Rt') : null,
            'Rw'                 => trim((string) ($this->request->getPost('Rw') ?? '')) !== '' ? (int) $this->request->getPost('Rw') : null,
            'Provinsi'           => trim((string) toTitleCase((string) ($this->request->getPost('Provinsi') ?? ''))),
            'Kabupaten'          => trim((string) toTitleCase((string) ($this->request->getPost('Kabupaten') ?? ''))),
            'Kecamatan'          => trim((string) toTitleCase((string) ($this->request->getPost('Kecamatan') ?? ''))),
            'KelurahanDesa'      => trim((string) toTitleCase((string) ($this->request->getPost('KelurahanDesa') ?? ''))),
            'NoHp'               => $noHp,
        ];

        $fieldLabels = [
            'Nama'               => 'Nama Lengkap & Gelar',
            'TempatLahir'        => 'Tempat Lahir',
            'TanggalLahir'       => 'Tanggal Lahir',
            'JenisKelamin'       => 'Jenis Kelamin',
            'PendidikanTerakhir' => 'Pendidikan Terakhir',
            'Alamat'             => 'Alamat',
            'Rt'                 => 'RT',
            'Rw'                 => 'RW',
            'Provinsi'           => 'Provinsi',
            'Kabupaten'          => 'Kabupaten / Kota',
            'Kecamatan'          => 'Kecamatan',
            'KelurahanDesa'      => 'Kelurahan / Desa',
            'NoHp'               => 'No. HP / WhatsApp',
        ];

        if (!empty($cfg['aktifkan_data_opsional'])) {
            $updateGuru['TanggalMulaiTugas'] = trim((string) ($this->request->getPost('TanggalMulaiTugas') ?? '')) ?: null;
            $updateGuru['Npwp']              = trim((string) ($this->request->getPost('Npwp') ?? ''));
            $updateGuru['NoSk']              = trim((string) ($this->request->getPost('NoSk') ?? ''));
            $updateGuru['Profesi']           = trim((string) toTitleCase((string) ($this->request->getPost('Profesi') ?? '')));
            $updateGuru['Jabatan']           = trim((string) toTitleCase((string) ($this->request->getPost('Jabatan') ?? '')));
            $updateGuru['AlamatTugas']       = trim((string) toTitleCase((string) ($this->request->getPost('AlamatTugas') ?? '')));

            $fieldLabels['TanggalMulaiTugas'] = 'TMT Mengajar';
            $fieldLabels['Npwp']              = 'NPWP';
            $fieldLabels['NoSk']              = 'No. SK';
            $fieldLabels['Profesi']           = 'Profesi';
            $fieldLabels['Jabatan']           = 'Jabatan';
            $fieldLabels['AlamatTugas']       = 'Alamat Tugas';
        }

        $changes        = $this->service->computeFieldChanges($guru, $updateGuru, $fieldLabels);
        $beforeSnapshot = [];
        foreach (array_keys($fieldLabels) as $col) {
            $beforeSnapshot[$col] = $guru[$col] ?? null;
        }

        $this->guruModel->update($verifiedId, $updateGuru);

        $fotoCropped = trim((string) ($this->request->getPost('foto_profil_cropped') ?? ''));
        if ($fotoCropped !== '') {
            $savedFoto = $this->savePublicGuruPhotoFromBase64(
                $verifiedId,
                (string) ($guru['IdTpq'] ?? ''),
                $fotoCropped,
                $guru['LinkPhoto'] ?? null
            );
            if ($savedFoto !== null) {
                $changes[] = [
                    'field'  => 'LinkPhoto',
                    'label'  => 'Foto Profil',
                    'before' => $guru['LinkPhoto'] ?? '',
                    'after'  => $savedFoto,
                ];
            }
        }

        $nowTime = date('Y-m-d H:i:s');
        $this->guruModel->updateMetadataSection($verifiedId, 'validasi_mandiri', [
            'status'          => 'Terkirim',
            'submitted_at'    => $nowTime,
            'ip_hash'         => hash('sha256', (string) $this->request->getIPAddress()),
            'user_agent'      => substr((string) $this->request->getUserAgent()->getAgentString(), 0, 180),
            'perubahan'       => $changes,
            'before_snapshot' => $beforeSnapshot,
            'restored_at'     => null,
        ]);

        $this->service->invalidateProgressCache($cfg['kecamatan_filter'] ?? '');
        session()->remove(['vg_pending_id', 'vg_pending_exp', 'vg_verified_id', 'vg_verified_exp']);

        $tpqModel = new TpqModel();
        $tpq      = !empty($guru['IdTpq']) ? $tpqModel->find($guru['IdTpq']) : null;
        $namaTpq  = $tpq['NamaTpq'] ?? ($guru['TempatTugas'] ?? '-');
        $namaFinal = $updateGuru['Nama'];

        $waMessage = "Alhamdulillah, sudah berhasil validasi data guru:\n"
            . "Nama: {$namaFinal}\n"
            . "TPQ: {$namaTpq}\n"
            . "Waktu: " . date('d-m-Y H:i', strtotime($nowTime));

        return $this->response->setJSON([
            'success'      => true,
            'message'      => 'Alhamdulillah, data Anda berhasil divalidasi dan disimpan.',
            'nama'         => $namaFinal,
            'nama_tpq'     => $namaTpq,
            'submitted_at' => $nowTime,
            'wa_message'   => $waMessage,
            'wa_grup_link' => $cfg['wa_grup_link'] ?? '',
        ]);
    }

    /**
     * AJAX: Upload / ganti lampiran (KTP/KK/Rekening) dari halaman publik jika diaktifkan Admin
     */
    public function uploadLampiran()
    {
        $cfg = $this->service->getConfig();
        if (empty($cfg['aktif']) || empty($cfg['aktifkan_upload_lampiran'])) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Upload lampiran dari halaman publik tidak diaktifkan.',
            ]);
        }

        $verifiedId  = (string) (session()->get('vg_verified_id') ?? '');
        $verifiedExp = (int) (session()->get('vg_verified_exp') ?? 0);
        if ($verifiedId === '' || time() > $verifiedExp) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Sesi validasi telah berakhir. Silakan masuk kembali.',
            ]);
        }

        $guru = $this->guruModel->find($verifiedId);
        if (!$guru) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data guru tidak ditemukan.']);
        }

        $jenis = trim((string) ($this->request->getPost('jenis_lampiran') ?? ''));
        $mapJenis = [
            'KTP'               => ['KTP', null],
            'KK'                => ['KK', null],
            'BUKU REKENING|BPR' => ['Buku Rekening', 'BPR'],
            'BUKU REKENING|BRK' => ['Buku Rekening', 'BRK'],
        ];
        if (!isset($mapJenis[$jenis])) {
            return $this->response->setJSON(['success' => false, 'message' => 'Jenis lampiran tidak valid.']);
        }
        [$namaBerkas, $dataBerkas] = $mapJenis[$jenis];

        $file = $this->request->getFile('file_lampiran');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->response->setJSON(['success' => false, 'message' => 'File lampiran belum dipilih atau rusak.']);
        }

        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Format file harus JPG, PNG, WebP, atau PDF.']);
        }
        if ($file->getSize() > 26214400) {
            return $this->response->setJSON(['success' => false, 'message' => 'Ukuran file maksimal 25MB.']);
        }

        $uploadDir = FCPATH . 'uploads/berkas/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $safeTag     = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $namaBerkas . ($dataBerkas ? '_' . $dataBerkas : '')));
        $newFileName = $safeTag . '_' . $verifiedId . '_' . time() . '.' . $ext;

        if ($ext !== 'pdf' && function_exists('imagecreatefromstring')) {
            $raw = @file_get_contents($file->getTempName());
            $src = $raw ? @imagecreatefromstring($raw) : false;
            if ($src !== false) {
                $w = imagesx($src);
                $h = imagesy($src);
                if ($w > 1600 || $h > 1600) {
                    $scale = min(1600 / $w, 1600 / $h);
                    $nw = max(1, (int) round($w * $scale));
                    $nh = max(1, (int) round($h * $scale));
                    $dst = imagecreatetruecolor($nw, $nh);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    imagedestroy($src);
                    $src = $dst;
                }
                $newFileName = $safeTag . '_' . $verifiedId . '_' . time() . '.jpg';
                imagejpeg($src, $uploadDir . $newFileName, 85);
                imagedestroy($src);
            } else {
                $file->move($uploadDir, $newFileName);
            }
        } else {
            $file->move($uploadDir, $newFileName);
        }

        $berkasModel = new GuruBerkasModel();
        $builder     = $berkasModel->where('IdGuru', $verifiedId)->where('NamaBerkas', $namaBerkas);
        if ($dataBerkas !== null) {
            $builder->where('DataBerkas', $dataBerkas);
        } else {
            $builder->groupStart()->where('DataBerkas', null)->orWhere('DataBerkas', '')->groupEnd();
        }
        $existing = $builder->first();

        if ($existing) {
            if (!empty($existing['NamaFile']) && $existing['NamaFile'] !== $newFileName) {
                @unlink($uploadDir . $existing['NamaFile']);
            }
            $berkasModel->update($existing['id'], [
                'NamaFile' => $newFileName,
                'Status'   => 1,
            ]);
        } else {
            $berkasModel->insert([
                'IdGuru'     => $verifiedId,
                'IdTpq'      => $guru['IdTpq'] ?? null,
                'NamaBerkas' => $namaBerkas,
                'DataBerkas' => $dataBerkas,
                'NamaFile'   => $newFileName,
                'Status'     => 1,
            ]);
        }

        return $this->response->setJSON([
            'success'      => true,
            'message'      => 'Lampiran ' . $namaBerkas . ($dataBerkas ? " ({$dataBerkas})" : '') . ' berhasil diunggah.',
            'lampiranList' => !empty($cfg['izinkan_lihat_lampiran']) ? $this->getGuruLampiranList($verifiedId) : [],
        ]);
    }

    /**
     * AJAX: Detail progress per TPQ (agregat tanpa data pribadi guru)
     */
    public function progresDetail()
    {
        $cfg = $this->service->getConfig();
        if (empty($cfg['tampilkan_progres_publik'])) {
            return $this->response->setJSON(['success' => false, 'message' => 'Progres publik dinonaktifkan.']);
        }
        $summary = $this->service->getProgressSummary($cfg['kecamatan_filter'], true);
        return $this->response->setJSON([
            'success'  => true,
            'progress' => $summary,
        ]);
    }

    /**
     * Proxy publik untuk cascading wilayah (Emsifa) pada form validasi mandiri
     */
    public function wilayah(string $level = '', string $code = '')
    {
        $wilayahCtrl = new Wilayah();
        $wilayahCtrl->initController($this->request, $this->response, $this->logger);

        return match ($level) {
            'provinces' => $wilayahCtrl->provinces(),
            'regencies' => $wilayahCtrl->regencies($code),
            'districts' => $wilayahCtrl->districts($code),
            'villages'  => $wilayahCtrl->villages($code),
            default     => $this->response->setStatusCode(404)->setJSON(['success' => false]),
        };
    }

    private function getRateLimitKey(): string
    {
        return 'vg_rl_' . md5((string) $this->request->getIPAddress());
    }

    private function checkRateLimit(): array
    {
        $data = cache()->get($this->getRateLimitKey());
        if (!is_array($data)) {
            return ['allowed' => true, 'wait_seconds' => 0, 'message' => ''];
        }
        $lockedUntil = (int) ($data['locked_until'] ?? 0);
        $now         = time();
        if ($lockedUntil > $now) {
            $waitSec = $lockedUntil - $now;
            $menit   = (int) ceil($waitSec / 60);
            return [
                'allowed'      => false,
                'wait_seconds' => $waitSec,
                'message'      => "Terlalu banyak percobaan gagal. Silakan tunggu {$menit} menit sebelum mencoba lagi.",
            ];
        }
        return ['allowed' => true, 'wait_seconds' => 0, 'message' => ''];
    }

    private function recordFailedAttempt(): array
    {
        $key  = $this->getRateLimitKey();
        $data = cache()->get($key);
        if (!is_array($data)) {
            $data = ['fails' => 0, 'blocks' => 0, 'locked_until' => 0];
        }

        $data['fails']++;
        $locked      = false;
        $waitSeconds = 0;
        $message     = '';

        if ($data['fails'] >= 5) {
            $data['blocks']++;
            $data['fails']        = 0;
            $waitMinutes          = (int) $data['blocks']; // 1 menit, lalu 2 menit, 3 menit, dst.
            $waitSeconds          = $waitMinutes * 60;
            $data['locked_until'] = time() + $waitSeconds;
            $locked               = true;
            $message              = "Anda sudah 5 kali salah memasukkan data. Silakan tunggu {$waitMinutes} menit sebelum mencoba kembali.";
        }

        cache()->save($key, $data, 3600);

        return [
            'locked'       => $locked,
            'wait_seconds' => $waitSeconds,
            'message'      => $message,
        ];
    }

    private function clearRateLimit(): void
    {
        cache()->delete($this->getRateLimitKey());
    }

    private function getGuruLampiranList(string $idGuru): array
    {
        $berkasModel = new GuruBerkasModel();
        $rows        = $berkasModel->where('IdGuru', $idGuru)->findAll();
        $list        = [];
        $seen        = [];

        foreach ($rows as $gb) {
            $namaB    = trim((string) ($gb['NamaBerkas'] ?? ''));
            $dataB    = trim((string) ($gb['DataBerkas'] ?? ''));
            $key      = strtolower($namaB . '||' . $dataB);
            $namaFile = trim((string) ($gb['NamaFile'] ?? ''));

            if ($namaFile === '' || (string) ($gb['Status'] ?? '0') !== '1') {
                continue;
            }

            $folder = (strcasecmp($namaB, 'Foto Profil') === 0) ? 'uploads/profil/user/' : 'uploads/berkas/';
            $fullPath = FCPATH . $folder . $namaFile;
            if (!is_file($fullPath)) {
                continue;
            }

            $ext = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
            $label = $namaB . ($dataB !== '' ? ' (' . $dataB . ')' : '');
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $list[] = [
                    'key'   => $key,
                    'label' => $label,
                    'nama'  => $namaB,
                    'data'  => $dataB,
                    'url'   => base_url($folder . $namaFile),
                    'isPdf' => ($ext === 'pdf'),
                ];
            }
        }

        usort($list, static function (array $a, array $b): int {
            $rank = static function (array $item): array {
                $nama = strtoupper(trim((string) ($item['nama'] ?? '')));
                $data = strtoupper(trim((string) ($item['data'] ?? '')));
                if ($nama === 'KTP') return [1, $data];
                if ($nama === 'KK') return [2, $data];
                if ($nama === 'BUKU REKENING' || strpos($nama, 'REKENING') !== false) return [3, $data];
                return [4, $nama . ' ' . $data];
            };
            return $rank($a) <=> $rank($b);
        });

        return $list;
    }

    private function savePublicGuruPhotoFromBase64(string $idGuru, string $idTpq, string $fotoCropped, ?string $oldPhoto = null): ?string
    {
        if (!preg_match('/^data:image\/(\w+);base64,/', $fotoCropped, $type)) {
            return null;
        }
        $raw   = substr($fotoCropped, strpos($fotoCropped, ',') + 1);
        $bytes = base64_decode($raw);
        if ($bytes === false || strlen($bytes) > 26214400) {
            return null;
        }

        $extension = strtolower($type[1] ?? 'jpg');
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if (!in_array($extension, ['jpg', 'png', 'webp'], true)) {
            return null;
        }

        if (function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring($bytes);
            if ($src !== false) {
                $w = imagesx($src);
                $h = imagesy($src);
                if ($w > 900 || $h > 1200) {
                    $scale = min(900 / $w, 1200 / $h);
                    $nw = max(1, (int) round($w * $scale));
                    $nh = max(1, (int) round($h * $scale));
                    $dst = imagecreatetruecolor($nw, $nh);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    imagedestroy($src);
                    $src = $dst;
                }
                ob_start();
                imagejpeg($src, null, 85);
                $opt = ob_get_clean();
                imagedestroy($src);
                if ($opt !== false && $opt !== '') {
                    $bytes = $opt;
                    $extension = 'jpg';
                }
            }
        }

        $uploadPath = FCPATH . 'uploads/profil/user/';
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $newFileName = 'profil_' . $idGuru . '_' . time() . '.' . $extension;
        if (!file_put_contents($uploadPath . $newFileName, $bytes)) {
            return null;
        }

        if (!empty($oldPhoto) && $oldPhoto !== $newFileName) {
            $oldPath = $uploadPath . $oldPhoto;
            if (file_exists($oldPath)) {
                @unlink($oldPath);
            }
        }

        $this->helpFunction->saveGuruProfilPhoto($idGuru, $newFileName, $idTpq);
        return $newFileName;
    }
}
