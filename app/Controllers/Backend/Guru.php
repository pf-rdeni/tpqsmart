<?php

namespace App\Controllers\Backend;

use App\Controllers\BaseController;
use App\Models\GuruModel;
use App\Models\HelpFunctionModel;
use App\Models\FkpqModel;
use App\Models\SignatureModel;
use App\Models\GuruBerkasModel;
use App\Models\TpqModel;
use Dompdf\Dompdf;
use Dompdf\Options;
use App\Models\AbsensiGuruModel;
use App\Models\KegiatanAbsensiModel;
use App\Models\ToolsModel;

class Guru extends BaseController
{
    protected $DataModels;
    protected $helpFunction;
    protected $fkpqModel;
    protected $signatureModel;
    protected $guruBerkasModel;
    protected $tpqModel;
    protected $toolsModel;

    private const LAMPIRAN_SETTING_KEY = 'guru_berkas_lampiran_custom';
    private const LAMPIRAN_PRINT_CONFIG_KEY = 'guru_berkas_print_config';

    public function __construct()
    {
        $this->DataModels = new GuruModel();
        $this->helpFunction = new HelpFunctionModel();
        $this->fkpqModel = new FkpqModel();
        $this->signatureModel = new SignatureModel();
        $this->guruBerkasModel = new GuruBerkasModel();
        $this->tpqModel = new TpqModel();
        $this->toolsModel = new ToolsModel();
    }

    public function show()
    {
        // ambil IdTpq dari session
        $IdTpq = session()->get('IdTpq');
        $isAdmin = in_groups('Admin');
        $isOperator = in_groups('Operator') || in_groups('Sekretaris');

        // query data guru berdasarkan IdTpq jika idtpq tidak ada maka akan menampilkan semua data guru
        if ($IdTpq == null) {
            $data = [
                'page_title' => 'Data Guru',
                'guru' => $this->DataModels->findAll(),
                'tpq' => $this->helpFunction->getDataTpq(),
                'sessionIdTpq' => $IdTpq,
                'isAdmin' => $isAdmin,
                'isOperator' => $isOperator
            ];
        } else {
            $data = [
                'page_title' => 'Data Guru',
                'guru' => $this->DataModels->where('IdTpq', $IdTpq)->findAll(),
                'tpq' => $this->helpFunction->getDataTpq(),
                'sessionIdTpq' => $IdTpq,
                'isAdmin' => $isAdmin,
                'isOperator' => $isOperator
            ];
        }
        return view('backend/guru/guru', $data);
    }

    public function create()
    {
        $data = [
            'page_title' => 'Tambah Data Guru',
            'tpq' => $this->helpFunction->getDataTpq()
        ];
        return view('backend/guru/create', $data);
    }

    public function store()
    {
        // Validasi input - semua field wajib kecuali GelarDepan dan GelarBelakang
        $rules = [
            'IdGuru' => 'required|min_length[16]|max_length[16]|is_unique[tbl_guru.IdGuru]',
            'Nama' => 'required',
            'IdTpq' => 'required',
            'TempatTugas' => 'required',
            'TanggalMulaiTugas' => 'required',
            'NoHp' => 'required|min_length[10]|max_length[13]',
            'JenisKelamin' => 'required|in_list[Laki-laki,Perempuan]',
            'TempatLahir' => 'required',
            'TanggalLahir' => 'required',
            'PendidikanTerakhir' => 'required|in_list[SD,SMP,SMA,D1,D2,D3,D4,S1,S2,S3]',
            'Alamat' => 'required',
            'Rt' => 'required',
            'Rw' => 'required',
            'KelurahanDesa' => 'required',
            'NoRekBpr' => 'permit_empty|numeric|max_length[11]',
            'NoRekRiauKepri' => 'permit_empty|numeric|max_length[10]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        helper(['text_format', 'nilai']);

        // Gabungkan gelar dengan nama lalu normalisasi menggunakan helper formatNamaGuru
        $nama = $this->request->getPost('Nama');
        $gelarDepan = $this->request->getPost('GelarDepan');
        $gelarBelakang = $this->request->getPost('GelarBelakang');

        $namaLengkap = '';
        if (!empty($gelarDepan)) {
            $namaLengkap .= trim((string) $gelarDepan) . ' ';
        }
        $namaLengkap .= trim((string) $nama);
        if (!empty($gelarBelakang)) {
            $namaLengkap .= ', ' . trim((string) $gelarBelakang);
        }
        $namaLengkap = formatNamaGuru($namaLengkap);

        // Simpan data dengan normalisasi TitleCase
        $data = [
            'IdGuru' => $this->request->getPost('IdGuru'),
            'Nama' => $namaLengkap,
            'IdTpq' => $this->request->getPost('IdTpq'),
            'TempatTugas' => trim((string) toTitleCase((string) $this->request->getPost('TempatTugas'))),
            'TanggalMulaiTugas' => $this->request->getPost('TanggalMulaiTugas'),
            'NoHp' => $this->request->getPost('NoHp'),
            'JenisKelamin' => $this->request->getPost('JenisKelamin'),
            'TempatLahir' => trim((string) toTitleCase((string) $this->request->getPost('TempatLahir'))),
            'TanggalLahir' => $this->request->getPost('TanggalLahir'),
            'PendidikanTerakhir' => $this->request->getPost('PendidikanTerakhir'),
            'Alamat' => trim((string) toTitleCase((string) $this->request->getPost('Alamat'))),
            'Rt' => $this->request->getPost('Rt'),
            'Rw' => $this->request->getPost('Rw'),
            'KelurahanDesa' => trim((string) toTitleCase((string) $this->request->getPost('KelurahanDesa'))),
            'Kecamatan' => trim((string) toTitleCase((string) ($this->request->getPost('Kecamatan') ?? ''))),
            'Kabupaten' => trim((string) toTitleCase((string) ($this->request->getPost('Kabupaten') ?? ''))),
            'Provinsi' => trim((string) toTitleCase((string) ($this->request->getPost('Provinsi') ?? ''))),
            'NoRekBpr' => $this->request->getPost('NoRekBpr'),
            'NoRekRiauKepri' => $this->request->getPost('NoRekRiauKepri'),
            'Agama' => 'Islam',
            'Npwp' => trim((string) ($this->request->getPost('Npwp') ?? '')),
            'NoSk' => trim((string) ($this->request->getPost('NoSk') ?? '')),
            'Profesi' => trim((string) toTitleCase((string) ($this->request->getPost('Profesi') ?? ''))),
            'Jabatan' => trim((string) toTitleCase((string) ($this->request->getPost('Jabatan') ?? ''))),
            'AlamatTugas' => trim((string) toTitleCase((string) ($this->request->getPost('AlamatTugas') ?? ''))),
        ];

        $this->DataModels->insert($data);

        $fotoCropped = trim((string) ($this->request->getPost('foto_profil_cropped') ?? ''));
        if ($fotoCropped !== '') {
            $this->saveGuruPhotoFromBase64((string) $data['IdGuru'], (string) ($data['IdTpq'] ?? ''), $fotoCropped, null);
        }

        return redirect()->to(base_url('backend/guru/show'))->with('success', 'Data guru berhasil ditambahkan');
    }
    //validasi nik
    public function validateNik()
    {
        $nik = $this->request->getPost('IdGuru');
        
        // Validasi format NIK (16 digit angka)
        if (empty($nik)) {
            return $this->response->setJSON([
                'exists' => false,
                'message' => 'NIK harus diisi',
                'data' => null,
                'valid' => false
            ]);
        }
        
        // Validasi format: harus 16 digit angka
        if (!preg_match('/^\d{16}$/', $nik)) {
            return $this->response->setJSON([
                'exists' => false,
                'message' => 'Format NIK tidak valid. NIK harus 16 digit angka.',
                'data' => null,
                'valid' => false
            ]);
        }
        
        // Cek apakah NIK sudah terdaftar
        $exists = $this->DataModels->where('IdGuru', $nik)->first();
        return $this->response->setJSON([
            'exists' => !empty($exists), // true jika NIK ditemukan, false jika tidak
            'message' => !empty($exists) ? 'NIK sudah terdaftar' : 'NIK belum terdaftar',
            'data' => $exists,
            'valid' => true
        ]);
    }

    /**
     * Periksa keterkaitan IdGuru di seluruh tabel histori/relasi sebelum penghapusan.
     */
    private function getGuruNikRelationDefs(): array
    {
        return [
            ['table' => 'tbl_guru_kelas',        'col' => 'IdGuru', 'label' => 'Penugasan Guru Kelas'],
            ['table' => 'tbl_guru_berkas',       'col' => 'IdGuru', 'label' => 'Berkas Lampiran Guru'],
            ['table' => 'tbl_nilai',             'col' => 'IdGuru', 'label' => 'Data Nilai Santri'],
            ['table' => 'tbl_absensi_santri',    'col' => 'IdGuru', 'label' => 'Absensi Santri'],
            ['table' => 'tbl_absensi_guru',      'col' => 'IdGuru', 'label' => 'Absensi Guru'],
            ['table' => 'tbl_absensi_device',    'col' => 'IdGuru', 'label' => 'Perangkat Absensi Guru'],
            ['table' => 'tbl_insentif_peserta',  'col' => 'IdGuru', 'label' => 'Daftar Peserta Insentif'],
            ['table' => 'tbl_iuran_bulanan',     'col' => 'IdGuru', 'label' => 'Iuran Bulanan'],
            ['table' => 'tbl_tabungan_santri',   'col' => 'IdGuru', 'label' => 'Tabungan Santri'],
            ['table' => 'tbl_prestasi',          'col' => 'IdGuru', 'label' => 'Prestasi Santri'],
            ['table' => 'tbl_rombel',            'col' => 'IdGuru', 'label' => 'Rombongan Belajar'],
            ['table' => 'tbl_serah_terima_rapor','col' => 'IdGuru', 'label' => 'Serah Terima Rapor'],
            ['table' => 'tbl_struktur_lembaga',  'col' => 'IdGuru', 'label' => 'Struktur Lembaga'],
            ['table' => 'tbl_tanda_tangan',      'col' => 'IdGuru', 'label' => 'Tanda Tangan Digital / QR'],
            ['table' => 'users',                 'col' => 'nik',    'label' => 'Akun Login Pengguna'],
        ];
    }

    public function analyzeGuruDeleteSafety(string $idGuru): array
    {
        $db = \Config\Database::connect();
        $checks = $this->getGuruNikRelationDefs();

        $relatedTables = [];
        $totalRelated  = 0;

        foreach ($checks as $chk) {
            try {
                if (!$db->tableExists($chk['table'])) {
                    continue;
                }
                $cnt = (int) $db->table($chk['table'])->where($chk['col'], $idGuru)->countAllResults();
                if ($cnt > 0) {
                    $relatedTables[] = [
                        'table' => $chk['table'],
                        'label' => $chk['label'],
                        'count' => $cnt,
                    ];
                    $totalRelated += $cnt;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return [
            'isSafe'        => $totalRelated === 0,
            'status'        => $totalRelated === 0 ? 'safe' : 'danger',
            'totalRelated'  => $totalRelated,
            'relatedTables' => $relatedTables,
        ];
    }

    /**
     * AJAX: Cek keamanan penghapusan guru (Aman vs Danger) beserta daftar tabel terkait.
     */
    public function checkDeleteSafety($id)
    {
        $guru = $this->DataModels->find($id);
        if (!$guru) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Data guru tidak ditemukan.',
            ]);
        }

        $isAdmin = function_exists('in_groups') && in_groups('Admin');
        $sessionIdTpq = session()->get('IdTpq');
        if (!$isAdmin && !empty($sessionIdTpq) && (string) ($guru['IdTpq'] ?? '') !== (string) $sessionIdTpq) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke data guru lembaga lain.',
            ]);
        }

        $safety = $this->analyzeGuruDeleteSafety((string) $id);
        $statusAktif = ((string) ($guru['Status'] ?? '0') === '1' || strtolower((string) ($guru['Status'] ?? '')) === 'aktif');

        return $this->response->setJSON([
            'success'       => true,
            'isAdmin'       => $isAdmin,
            'canDelete'     => $isAdmin || $safety['isSafe'],
            'isSafe'        => $safety['isSafe'],
            'status'        => $safety['status'],
            'totalRelated'  => $safety['totalRelated'],
            'relatedTables' => $safety['relatedTables'],
            'guru'          => [
                'IdGuru'  => $guru['IdGuru'],
                'Nama'    => formatNamaGuru($guru['Nama'] ?? ''),
                'isAktif' => $statusAktif,
            ],
        ]);
    }

    /**
     * AJAX: Nonaktifkan guru (Status = 0) tanpa menghapus data histori.
     */
    public function nonaktifkan($id)
    {
        $guru = $this->DataModels->find($id);
        if (!$guru) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Data guru tidak ditemukan.',
            ]);
        }

        $isAdmin = function_exists('in_groups') && in_groups('Admin');
        $sessionIdTpq = session()->get('IdTpq');
        if (!$isAdmin && !empty($sessionIdTpq) && (string) ($guru['IdTpq'] ?? '') !== (string) $sessionIdTpq) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk mengubah status guru lembaga lain.',
            ]);
        }

        $this->DataModels->update($id, ['Status' => 0]);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Guru berhasil dinonaktifkan. Seluruh data histori tetap aman tersimpan.',
        ]);
    }

    //fungsi untuk menghapus data guru
    public function delete($id)
    {
        try {
            // Cek apakah data guru ada
            $guru = $this->DataModels->find($id);
            if (!$guru) {
                return $this->response->setStatusCode(404)->setJSON([
                    'success' => false,
                    'message' => 'Data guru tidak ditemukan'
                ]);
            }

            $isAdmin = function_exists('in_groups') && in_groups('Admin');
            $sessionIdTpq = session()->get('IdTpq');
            if (!$isAdmin && !empty($sessionIdTpq) && (string) ($guru['IdTpq'] ?? '') !== (string) $sessionIdTpq) {
                $msg = 'Akses ditolak. Anda tidak dapat menghapus data guru milik lembaga lain.';
                if ($this->request->isAJAX()) {
                    return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => $msg]);
                }
                return redirect()->to(base_url('backend/guru/show'))->with('error', $msg);
            }

            // Proteksi server-side: Non-Admin (Lembaga) hanya boleh menghapus jika tidak ada relasi di tabel lain
            if (!$isAdmin) {
                $safety = $this->analyzeGuruDeleteSafety((string) $id);
                if (!$safety['isSafe']) {
                    $msg = 'Penghapusan permanen ditolak. ID Guru sudah digunakan pada ' . $safety['totalRelated']
                        . ' data di ' . count($safety['relatedTables']) . ' tabel histori lain. Silakan Nonaktifkan guru atau hubungi Admin.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setStatusCode(403)->setJSON([
                            'success'       => false,
                            'blocked'       => true,
                            'status'        => 'danger',
                            'totalRelated'  => $safety['totalRelated'],
                            'relatedTables' => $safety['relatedTables'],
                            'message'       => $msg,
                        ]);
                    }
                    return redirect()->to(base_url('backend/guru/show'))->with('error', $msg);
                }
            }

            // Hapus data guru
            $this->DataModels->delete($id);

            // Jika request AJAX, kembalikan response JSON
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data guru berhasil dihapus'
                ]);
            }

            // Jika bukan AJAX, redirect dengan flash message
            return redirect()->to(base_url('backend/guru/show'))->with('success', 'Data guru berhasil dihapus');
        } catch (\Exception $e) {
            // Jika request AJAX, kembalikan response JSON dengan error
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menghapus data guru: ' . $e->getMessage()
                ]);
            }

            // Jika bukan AJAX, redirect dengan flash message error
            return redirect()->to(base_url('backend/guru/show'))->with('error', 'Gagal menghapus data guru: ' . $e->getMessage());
        }
    }

    // Fungsi untuk mengambil data guru
    public function getData($id)
    {
        try {
            $guru = $this->DataModels->find($id);
            if (!$guru) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data guru tidak ditemukan'
                ]);
            }

            // Pisahkan nama dan gelar
            $namaParts = explode(',', $guru['Nama']);
            $namaLengkap = trim($namaParts[0]);

            // Cek apakah ada gelar belakang
            if (count($namaParts) > 1) {
                $guru['GelarBelakang'] = trim($namaParts[1]);
            }

            // Cek apakah ada gelar depan
            $namaWords = explode(' ', $namaLengkap);
            if (in_array($namaWords[0], ['dr.', 'Dr.', 'Prof.'])) {
                $guru['GelarDepan'] = $namaWords[0];
                array_shift($namaWords);
                $guru['Nama'] = implode(' ', $namaWords);
            } else {
                $guru['Nama'] = $namaLengkap;
            }

            return $this->response->setJSON([
                'success' => true,
                'data' => $guru
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengambil data guru: ' . $e->getMessage()
            ]);
        }
    }

    // Fungsi untuk update data guru
    public function update()
    {
        try {
            // Validasi input - semua field wajib kecuali GelarDepan dan GelarBelakang
            $rules = [
                'IdGuru' => 'required|min_length[16]|max_length[16]',
                'Nama' => 'required',
                'IdTpq' => 'required',
                'TempatTugas' => 'permit_empty',
                'TanggalMulaiTugas' => 'required',
                'NoHp' => 'required|min_length[10]|max_length[13]',
                'Status' => 'required|in_list[0,1]',
                'JenisKelamin' => 'required|in_list[Laki-laki,Perempuan]',
                'TempatLahir' => 'required',
                'TanggalLahir' => 'required',
                'PendidikanTerakhir' => 'required|in_list[SD,SMP,SMA,D1,D2,D3,D4,S1,S2,S3]',
                'Alamat' => 'required',
                'Rt' => 'required',
                'Rw' => 'required',
                'KelurahanDesa' => 'required',
                'NoRekBpr' => 'permit_empty|numeric|max_length[11]',
                'NoRekRiauKepri' => 'permit_empty|numeric|max_length[10]',
            ];

            if (!$this->validate($rules)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $this->validator->getErrors()
                ]);
            }

            // Cek apakah data guru ada
            $guru = $this->DataModels->find($this->request->getPost('IdGuru'));
            if (!$guru) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data guru tidak ditemukan'
                ]);
            }

            helper(['text_format', 'nilai']);

            // Gabungkan gelar dengan nama lalu normalisasi menggunakan helper formatNamaGuru
            $nama = $this->request->getPost('Nama');
            $gelarDepan = $this->request->getPost('GelarDepan');
            $gelarBelakang = $this->request->getPost('GelarBelakang');

            $namaLengkap = '';
            if (!empty($gelarDepan)) {
                $namaLengkap .= trim((string) $gelarDepan) . ' ';
            }
            $namaLengkap .= trim((string) $nama);
            if (!empty($gelarBelakang)) {
                $namaLengkap .= ', ' . trim((string) $gelarBelakang);
            }
            $namaLengkap = formatNamaGuru($namaLengkap);

            // Update data dengan normalisasi TitleCase
            $data = [
                'Nama' => $namaLengkap,
                'IdTpq' => $this->request->getPost('IdTpq'),
                'TempatTugas' => trim((string) toTitleCase((string) $this->request->getPost('TempatTugas'))),
                'TanggalMulaiTugas' => $this->request->getPost('TanggalMulaiTugas'),
                'NoHp' => $this->request->getPost('NoHp'),
                'JenisKelamin' => $this->request->getPost('JenisKelamin'),
                'TempatLahir' => trim((string) toTitleCase((string) $this->request->getPost('TempatLahir'))),
                'TanggalLahir' => $this->request->getPost('TanggalLahir'),
                'PendidikanTerakhir' => $this->request->getPost('PendidikanTerakhir'),
                'Alamat' => trim((string) toTitleCase((string) $this->request->getPost('Alamat'))),
                'Rt' => $this->request->getPost('Rt'),
                'Rw' => $this->request->getPost('Rw'),
                'KelurahanDesa' => trim((string) toTitleCase((string) $this->request->getPost('KelurahanDesa'))),
                'Status' => $this->request->getPost('Status'),
                'NoRekBpr' => $this->request->getPost('NoRekBpr'),
                'NoRekRiauKepri' => $this->request->getPost('NoRekRiauKepri'),
                'Agama' => 'Islam',
                'Npwp' => trim((string) ($this->request->getPost('Npwp') ?? '')),
                'NoSk' => trim((string) ($this->request->getPost('NoSk') ?? '')),
                'Profesi' => trim((string) toTitleCase((string) ($this->request->getPost('Profesi') ?? ''))),
                'Jabatan' => trim((string) toTitleCase((string) ($this->request->getPost('Jabatan') ?? ''))),
                'AlamatTugas' => trim((string) toTitleCase((string) ($this->request->getPost('AlamatTugas') ?? ''))),
            ];
            foreach (['Kecamatan', 'Kabupaten', 'Provinsi'] as $wCol) {
                $wVal = $this->request->getPost($wCol);
                if ($wVal !== null && trim((string) $wVal) !== '') {
                    $data[$wCol] = trim((string) toTitleCase((string) $wVal));
                }
            }

            $idGuruPost = (string) $this->request->getPost('IdGuru');
            $existingGuru = null;
            $fotoCropped = trim((string) ($this->request->getPost('foto_profil_cropped') ?? ''));
            if ($fotoCropped !== '') {
                $existingGuru = $this->DataModels->find($idGuruPost);
            }

            $this->DataModels->update($idGuruPost, $data);

            if ($fotoCropped !== '') {
                $this->saveGuruPhotoFromBase64(
                    $idGuruPost,
                    (string) ($data['IdTpq'] ?? $existingGuru['IdTpq'] ?? ''),
                    $fotoCropped,
                    $existingGuru['LinkPhoto'] ?? null
                );
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Data guru berhasil diperbarui'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal memperbarui data guru: ' . $e->getMessage()
            ]);
        }
    }

    // Halaman Pengajuan Insentif (dialihkan ke fitur baru Peserta Insentif khusus Admin)
    public function pengajuanInsentif()
    {
        if (in_groups('Admin')) {
            return redirect()->to(base_url('backend/insentif'));
        }

        return redirect()->to(base_url('/'))
            ->with('error', 'Halaman Peserta Insentif hanya dapat diakses oleh Admin.');
    }

    /**
     * Helper: Evaluasi status kelengkapan berkas guru sesuai pengaturan cetak PDF Admin
     */
    private function evaluateGuruLampiranStatus(string $idGuru, ?array $printCfg = null, ?array $customLampiranPrint = null): array
    {
        $printCfg = $printCfg ?? $this->getLampiranPrintConfig();
        if ($customLampiranPrint === null) {
            $customLampiranPrint = array_values(array_filter($this->getCustomLampiranSettings(true), static function ($item) {
                return !empty($item['include_in_print']);
            }));
        }

        $checkExists = function (string $namaBerkas, ?string $dataBerkas = null) use ($idGuru): bool {
            $berkas = $this->guruBerkasModel->getBerkasAktifByGuruAndType($idGuru, $namaBerkas, $dataBerkas);
            return $berkas && !empty($berkas['NamaFile']) && file_exists(FCPATH . 'uploads/berkas/' . $berkas['NamaFile']);
        };

        $hasKtp = $checkExists('KTP');
        $hasBpr = $checkExists('Buku Rekening', 'BPR');
        $hasBrk = $checkExists('Buku Rekening', 'BRK');
        $hasKk = $checkExists('KK');

        $statuses = [];
        $missing = [];

        if (!empty($printCfg['ktp'])) {
            $statuses[] = ['label' => 'KTP', 'exists' => $hasKtp];
            if (!$hasKtp) $missing[] = 'KTP';
        }
        if (!empty($printCfg['bpr'])) {
            $statuses[] = ['label' => 'BPR', 'exists' => $hasBpr];
            if (!$hasBpr) $missing[] = 'Rekening BPR';
        }
        if (!empty($printCfg['brk'])) {
            $statuses[] = ['label' => 'BRK', 'exists' => $hasBrk];
            if (!$hasBrk) $missing[] = 'Rekening BRK';
        }
        if (!empty($printCfg['kk'])) {
            $statuses[] = ['label' => 'KK', 'exists' => $hasKk];
            if (!$hasKk) $missing[] = 'KK';
        }

        foreach ($customLampiranPrint as $cl) {
            $exists = $checkExists($cl['nama']);
            $statuses[] = ['label' => $cl['nama'], 'exists' => $exists];
            if (!$exists) $missing[] = $cl['nama'];
        }

        return [
            'hasKtp' => $hasKtp,
            'hasBpr' => $hasBpr,
            'hasBrk' => $hasBrk,
            'hasKk' => $hasKk,
            'statuses' => $statuses,
            'missing' => $missing,
        ];
    }

    // Update No Rekening via AJAX
    public function updateNoRekening()
    {
        try {
            if (!$this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Request harus menggunakan AJAX'
                ]);
            }

            $IdGuru = $this->request->getPost('IdGuru');
            $BankType = $this->request->getPost('BankType');
            $NoRek = trim($this->request->getPost('NoRek') ?? '');

            // Validasi
            if (empty($IdGuru)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'ID Guru harus diisi'
                ]);
            }

            if (empty($BankType) || !in_array($BankType, ['BPR', 'BRK'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tipe bank tidak valid. Harus BPR atau BRK'
                ]);
            }

            // Validasi nomor rekening (opsional)
            if (!empty($NoRek)) {
                // Harus berupa angka
                if (!ctype_digit($NoRek)) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Nomor rekening harus berupa angka'
                    ]);
                }

                // Validasi panjang berdasarkan tipe bank
                if ($BankType === 'BPR') {
                    if (strlen($NoRek) !== 11) {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Nomor rekening BPR harus 11 digit'
                        ]);
                    }
                } else if ($BankType === 'BRK') {
                    if (strlen($NoRek) !== 10) {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Nomor rekening BRK harus 10 digit'
                        ]);
                    }
                }
            }

            // Cek apakah data guru ada
            $guru = $this->DataModels->find($IdGuru);
            if (!$guru) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data guru tidak ditemukan'
                ]);
            }

            // Update no rekening berdasarkan tipe bank
            $updateData = [];
            if ($BankType === 'BPR') {
                $updateData['NoRekBpr'] = !empty($NoRek) ? $NoRek : null;
            } else if ($BankType === 'BRK') {
                $updateData['NoRekRiauKepri'] = !empty($NoRek) ? $NoRek : null;
            }

            // Update data
            $updateResult = $this->DataModels->update($IdGuru, $updateData);

            if ($updateResult) {
                $bankName = $BankType === 'BPR' ? 'BPR' : 'BRK';
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Nomor rekening ' . $bankName . ' berhasil diupdate'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal mengupdate nomor rekening'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Guru: updateNoRekening - Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    // Update Penerima Insentif via AJAX
    public function updatePenerimaInsentif()
    {
        try {
            $IdGuru = $this->request->getPost('IdGuru');
            $JenisPenerimaInsentif = $this->request->getPost('JenisPenerimaInsentif');

            // Validasi
            if (empty($IdGuru)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'ID Guru harus diisi'
                ]);
            }

            // Validasi pilihan (termasuk kategori peran dinamis)
            $validOptions = ['Guru Ngaji', 'Mubaligh', 'Fardu Kifayah'];
            $katModel = new \App\Models\InsentifKategoriModel();
            foreach ($katModel->getByGrup('peran', true) as $kp) {
                if (!empty($kp['Nama']) && !in_array($kp['Nama'], $validOptions, true)) {
                    $validOptions[] = $kp['Nama'];
                }
            }
            if (!empty($JenisPenerimaInsentif) && !in_array($JenisPenerimaInsentif, $validOptions)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Pilihan Penerima Insentif tidak valid'
                ]);
            }

            // Cek apakah data guru ada
            $guru = $this->DataModels->find($IdGuru);
            if (!$guru) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data guru tidak ditemukan'
                ]);
            }

            // Update data
            $this->DataModels->update($IdGuru, [
                'JenisPenerimaInsentif' => $JenisPenerimaInsentif
            ]);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Penerima Insentif berhasil diperbarui'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal memperbarui Penerima Insentif: ' . $e->getMessage()
            ]);
        }
    }

    // Generate PDF Surat Pernyataan Tidak Berstatus ASN
    /**
     * Print All Documents per Guru dalam 1 PDF
     * Menggabungkan ASN, Insentif, Rekomendasi, dan Lampiran
     */
    public function printAllDocuments($idGuru)
    {
        try {
            helper('nilai');

            // Ambil data guru
            $guru = $this->DataModels->find($idGuru);
            if (!$guru) {
                return $this->response->setStatusCode(404)->setJSON([
                    'success' => false,
                    'message' => 'Data guru tidak ditemukan'
                ]);
            }

            // Validasi Penerima Insentif harus sudah diisi
            if (empty($guru['JenisPenerimaInsentif'])) {
                return $this->response->setStatusCode(400)->setJSON([
                    'success' => false,
                    'message' => 'Penerima Insentif belum diisi'
                ]);
            }

            log_message('info', 'Guru: printAllDocuments - Start for IdGuru: ' . $idGuru);

            // Generate PDFs untuk semua dokumen
            $pdfContents = [];
            $fileTypes = ['asn', 'insentif'];

            // Tambahkan rekomendasi hanya untuk Guru Ngaji
            if ($guru['JenisPenerimaInsentif'] === 'Guru Ngaji') {
                $fileTypes[] = 'rekomendasi';
            }

            $fileTypes[] = 'lampiran';

            foreach ($fileTypes as $type) {
                $pdfContent = $this->generatePdfByType($guru, $type);
                if ($pdfContent) {
                    $pdfContents[] = [
                        'type' => $type,
                        'content' => $pdfContent
                    ];
                    log_message('info', "Guru: printAllDocuments - Generated PDF for type: {$type}");
                }
            }

            if (empty($pdfContents)) {
                log_message('error', 'Guru: printAllDocuments - No PDF generated');
                return $this->response->setStatusCode(500)->setJSON([
                    'success' => false,
                    'message' => 'Gagal generate PDF'
                ]);
            }

            $fileName = $this->buildAllDocsFilename($guru);

            // Jika hanya ada 1 PDF, langsung return
            if (count($pdfContents) === 1) {
                $filename = $fileName . '.pdf';

                if (ob_get_level()) {
                    ob_end_clean();
                }

                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Cache-Control: private, max-age=0, must-revalidate');
                header('Pragma: public');

                echo $pdfContents[0]['content'];
                exit();
            }

            // Merge multiple PDFs menggunakan FPDI
            $mergedPdf = $this->mergePdfs($pdfContents);

            if (!$mergedPdf) {
                log_message('error', 'Guru: printAllDocuments - Failed to merge PDFs');
                return $this->response->setStatusCode(500)->setJSON([
                    'success' => false,
                    'message' => 'Gagal menggabungkan PDF'
                ]);
            }

            // Output merged PDF
            $filename = $fileName . '.pdf';

            if (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');

            echo $mergedPdf;
            exit();
        } catch (\Exception $e) {
            log_message('error', 'Guru: printAllDocuments - Error: ' . $e->getMessage());
            log_message('error', 'Guru: printAllDocuments - Stack trace: ' . $e->getTraceAsString());

            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    public function printSuratPernyataanAsn($idGuru)
    {
        try {
            helper('nilai');
            
            // Ambil data guru
            $guru = $this->DataModels->find($idGuru);
            if (!$guru) {
                return redirect()->back()->with('error', 'Data guru tidak ditemukan');
            }

            // Ambil konfigurasi surat dinamis
            $suratCfg = $this->resolveActiveSuratConfig();

            // Format tanggal Indonesia
            $tanggalSurat = $suratCfg['tanggal_surat_formatted'];
            $tanggalLahirFormatted = !empty($guru['TanggalLahir']) ? formatTanggalIndonesia($guru['TanggalLahir'], 'd F Y') : '';

            // Siapkan data untuk view
            $data = [
                'guru' => $guru,
                'tanggalSurat' => $tanggalSurat,
                'tanggalLahirFormatted' => $tanggalLahirFormatted,
                'alamatLengkap' => $guru['Alamat'] . ', RT ' . $guru['Rt'] . ' / RW ' . $guru['Rw'] . ', ' . $guru['KelurahanDesa'],
                'suratCfg' => $suratCfg,
            ];

            // Load view untuk PDF
            $html = view('backend/guru/pdf/suratPernyataanAsn', $data);

            // Setup Dompdf
            $options = new Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('isFontSubsettingEnabled', true);
            $options->set('defaultMediaType', 'print');
            $options->set('isJavascriptEnabled', false);

            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            // Format filename
            $filename = 'Surat_Pernyataan_ASN_' . str_replace(' ', '_', $guru['Nama']) . '_' . date('Y-m-d') . '.pdf';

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
            log_message('error', 'Guru: printSuratPernyataanAsn - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF: ' . $e->getMessage());
        }
    }

    // Generate PDF Surat Pernyataan Tidak Sedang Menerima Insentif
    public function printSuratPernyataanInsentif($idGuru)
    {
        try {
            helper('nilai');
            
            // Ambil data guru
            $guru = $this->DataModels->find($idGuru);
            if (!$guru) {
                return redirect()->back()->with('error', 'Data guru tidak ditemukan');
            }

            // Ambil konfigurasi surat dinamis
            $suratCfg = $this->resolveActiveSuratConfig();

            // Format tanggal Indonesia
            $tanggalSurat = $suratCfg['tanggal_surat_formatted'];
            $tanggalLahirFormatted = !empty($guru['TanggalLahir']) ? formatTanggalIndonesia($guru['TanggalLahir'], 'd F Y') : '';

            // Siapkan data untuk view
            $data = [
                'guru' => $guru,
                'tanggalSurat' => $tanggalSurat,
                'tanggalLahirFormatted' => $tanggalLahirFormatted,
                'alamatLengkap' => $guru['Alamat'] . ', RT ' . $guru['Rt'] . ' / RW ' . $guru['Rw'] . ', ' . $guru['KelurahanDesa'],
                'suratCfg' => $suratCfg,
            ];

            // Load view untuk PDF
            $html = view('backend/guru/pdf/suratPernyataanInsentif', $data);

            // Setup Dompdf
            $options = new Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('isFontSubsettingEnabled', true);
            $options->set('defaultMediaType', 'print');
            $options->set('isJavascriptEnabled', false);

            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            // Format filename
            $filename = 'Surat_Pernyataan_Insentif_' . str_replace(' ', '_', $guru['Nama']) . '_' . date('Y-m-d') . '.pdf';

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
            log_message('error', 'Guru: printSuratPernyataanInsentif - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF: ' . $e->getMessage());
        }
    }

    // Generate PDF Surat Rekomendasi
    public function printSuratRekomendasi($idGuru)
    {
        try {
            helper('nilai');
            
            // Ambil data guru
            $guru = $this->DataModels->find($idGuru);
            if (!$guru) {
                return redirect()->back()->with('error', 'Data guru tidak ditemukan');
            }

            // Ambil data FKPQ untuk kop lembaga
            $fkpqData = $this->fkpqModel->GetData();
            $fkpqRow = null;
            if (!empty($fkpqData) && !empty($fkpqData[0])) {
                $fkpqRow = $fkpqData[0];
            }

            // Ambil konfigurasi surat dinamis & signature QR terikat Tahun Usulan + Profil Surat
            $suratCfg = $this->resolveActiveSuratConfig($fkpqRow);
            $signatureKetuaFkpq = $this->resolveSuratRekomendasiSignature($guru, $suratCfg);
            $tanggalSurat = $suratCfg['tanggal_surat_formatted'];

            // Siapkan data untuk view
            $data = [
                'guru' => $guru,
                'tanggalSurat' => $tanggalSurat,
                'alamatLengkap' => $guru['Alamat'] . ', RT ' . $guru['Rt'] . ' / RW ' . $guru['Rw'] . ', ' . $guru['KelurahanDesa'],
                'fkpqData' => $fkpqRow,
                'signatureKetuaFkpq' => $signatureKetuaFkpq,
                'suratCfg' => $suratCfg,
            ];

            // Load view untuk PDF
            $html = view('backend/guru/pdf/suratRekomendasi', $data);

            // Setup Dompdf
            $options = new Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('isFontSubsettingEnabled', true);
            $options->set('defaultMediaType', 'print');
            $options->set('isJavascriptEnabled', false);

            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            // Format filename
            $filename = 'Surat_Rekomendasi_' . str_replace(' ', '_', $guru['Nama']) . '_' . date('Y-m-d') . '.pdf';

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
            log_message('error', 'Guru: printSuratRekomendasi - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF: ' . $e->getMessage());
        }
    }

    // Generate PDF Lampiran sesuai pengaturan cetak Admin
    public function printLampiran($idGuru)
    {
        try {
            helper('nilai');

            $guru = $this->DataModels->find($idGuru);
            if (!$guru) {
                return redirect()->back()->with('error', 'Data guru tidak ditemukan');
            }

            $pdfData = $this->buildLampiranPdfData($guru);
            if (empty($pdfData['printItems'])) {
                return redirect()->back()->with('error', 'Tidak ada berkas lampiran aktif yang tersedia untuk dicetak. Silakan upload berkas atau periksa pengaturan cetak.');
            }

            $html = view('backend/guru/pdf/lampiran', $pdfData);

            $options = new Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('isFontSubsettingEnabled', true);
            $options->set('defaultMediaType', 'print');
            $options->set('isJavascriptEnabled', false);

            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $filename = 'Lampiran_Berkas_' . str_replace(' ', '_', $guru['Nama']) . '_' . date('Y-m-d') . '.pdf';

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
            log_message('error', 'Guru: printLampiran - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat PDF: ' . $e->getMessage());
        }
    }

    private const VALID_SCALE_MODES = ['color', 'grayscale', 'bw_soft', 'bw_medium', 'bw_high'];

    /**
     * Process KK image: detect orientation and rotate if landscape
     * Rotate 90 degrees clockwise if landscape to make it portrait
     */
    private function processKkImage($imagePath, string $scaleMode = 'color')
    {
        return $this->processLampiranImage($imagePath, true, $scaleMode);
    }

    /**
     * Proses gambar lampiran PDF: opsional rotasi landscape->portrait dan filter skala Color / B&W via GD.
     */
    private function processLampiranImage(string $imagePath, bool $rotateLandscapeToPortrait = false, string $scaleMode = 'color'): string
    {
        if (!in_array($scaleMode, self::VALID_SCALE_MODES, true)) {
            $scaleMode = 'color';
        }

        try {
            $imageInfo = @getimagesize($imagePath);
            if (!$imageInfo) {
                throw new \Exception('Tidak dapat membaca informasi gambar');
            }

            $width    = (int) $imageInfo[0];
            $height   = (int) $imageInfo[1];
            $mimeType = (string) ($imageInfo['mime'] ?? 'image/jpeg');
            $needsRotate = $rotateLandscapeToPortrait && ($width > $height);

            // Fast path: jika mode color asli dan tidak perlu rotasi, kembalikan langsung
            if ($scaleMode === 'color' && !$needsRotate) {
                return 'data:' . $mimeType . ';base64,' . base64_encode((string) file_get_contents($imagePath));
            }

            switch ($mimeType) {
                case 'image/jpeg':
                    $source = @imagecreatefromjpeg($imagePath);
                    break;
                case 'image/png':
                    $source = @imagecreatefrompng($imagePath);
                    break;
                case 'image/gif':
                    $source = @imagecreatefromgif($imagePath);
                    break;
                case 'image/webp':
                    $source = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($imagePath) : false;
                    break;
                default:
                    $base64 = base64_encode((string) file_get_contents($imagePath));
                    return 'data:' . $mimeType . ';base64,' . $base64;
            }

            if (!$source) {
                throw new \Exception('Gagal membuat image resource');
            }

            // Salin ke kanvas truecolor berlatar putih agar transparansi PNG/GIF aman
            $canvas = imagecreatetruecolor($width, $height);
            $white  = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);
            imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);
            imagedestroy($source);

            if ($needsRotate) {
                $rotated = imagerotate($canvas, -90, 0);
                imagedestroy($canvas);
                $canvas = $rotated;
            }

            // Terapkan filter skala warna / hitam-putih
            switch ($scaleMode) {
                case 'grayscale':
                    imagefilter($canvas, IMG_FILTER_GRAYSCALE);
                    break;
                case 'bw_soft':
                    imagefilter($canvas, IMG_FILTER_GRAYSCALE);
                    imagefilter($canvas, IMG_FILTER_BRIGHTNESS, 8);
                    imagefilter($canvas, IMG_FILTER_CONTRAST, -20);
                    break;
                case 'bw_medium':
                    imagefilter($canvas, IMG_FILTER_GRAYSCALE);
                    imagefilter($canvas, IMG_FILTER_BRIGHTNESS, 14);
                    imagefilter($canvas, IMG_FILTER_CONTRAST, -38);
                    break;
                case 'bw_high':
                    imagefilter($canvas, IMG_FILTER_GRAYSCALE);
                    imagefilter($canvas, IMG_FILTER_BRIGHTNESS, 20);
                    imagefilter($canvas, IMG_FILTER_CONTRAST, -60);
                    break;
                case 'color':
                default:
                    break;
            }

            ob_start();
            imagejpeg($canvas, null, 90);
            $imageData = (string) ob_get_clean();
            imagedestroy($canvas);

            return 'data:image/jpeg;base64,' . base64_encode($imageData);
        } catch (\Throwable $e) {
            log_message('error', 'Guru: processLampiranImage - Error: ' . $e->getMessage());
            $mimeType = @mime_content_type($imagePath) ?: 'image/jpeg';
            $base64 = base64_encode((string) file_get_contents($imagePath));
            return 'data:' . $mimeType . ';base64,' . $base64;
        }
    }

    /**
     * Convert PDF to Image (first page only)
     * Uses Imagick extension OR Ghostscript binary to convert PDF to JPEG
     * 
     * @param string $pdfPath Path to PDF file
     * @return string Base64 encoded JPEG image with data URI prefix
     * @throws \Exception if conversion fails
     */
    private function convertPdfToImage($pdfPath)
    {
        @ini_set('memory_limit', '512M');

        // Check if file exists
        if (!file_exists($pdfPath)) {
            throw new \Exception('File PDF tidak ditemukan');
        }

        // Validate file is actually a PDF
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $pdfPath);
        finfo_close($finfo);

        $ext = strtolower((string) pathinfo($pdfPath, PATHINFO_EXTENSION));
        if (!in_array($mimeType, ['application/pdf', 'application/x-pdf'], true) && $ext !== 'pdf') {
            throw new \Exception('File bukan PDF yang valid');
        }

        // 1. Try Imagick Extension
        if (extension_loaded('imagick')) {
            try {
                $imagick = new \Imagick();
                $imagick->setResolution(180, 180);
                $imagick->readImage($pdfPath . '[0]');
                $imagick->setImageBackgroundColor('white');
                $imagick = $imagick->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);

                $w = $imagick->getImageWidth();
                $h = $imagick->getImageHeight();
                if ($w > 2200 || $h > 2200) {
                    $imagick->resizeImage(2200, 2200, \Imagick::FILTER_LANCZOS, 1, true);
                }

                $imagick->setImageFormat('jpeg');
                $imagick->setImageCompressionQuality(85);
                $imageBlob = $imagick->getImageBlob();
                $imagick->clear();
                $imagick->destroy();
                return 'data:image/jpeg;base64,' . base64_encode($imageBlob);
            } catch (\Throwable $e) {
                log_message('error', 'Guru: convertPdfToImage - Imagick failed, trying Ghostscript. Error: ' . $e->getMessage());
            }
        }

        // 2. Try Ghostscript Binary (Fallback)
        $gsBin = $this->getGhostscriptBinary();
        if ($gsBin) {
            return $this->convertPdfWithGhostscript($pdfPath, $gsBin);
        }

        throw new \Exception('Server tidak mendukung konversi PDF. Ekstensi Imagick tidak tersedia dan Ghostscript tidak ditemukan.');
    }

    /**
     * Get Ghostscript binary path
     */
    private function getGhostscriptBinary()
    {
        $binaries = ['gswin64c', 'gswin32c', 'gs'];
        
        foreach ($binaries as $binary) {
            // Check if binary exists in PATH
            $output = [];
            $returnVar = -1;
            
            // On Windows use 'where', on Linux use 'which'
            $cmd = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') ? "where $binary" : "which $binary";
            
            exec($cmd, $output, $returnVar);
            
            if ($returnVar === 0) {
                return $binary;
            }
        }

        // Check common default install locations on Windows
        $commonPaths = [
            'C:\Program Files\gs\gs10.04.0\bin\gswin64c.exe',
            'C:\Program Files\gs\gs10.03.1\bin\gswin64c.exe',
            'C:\Program Files\gs\gs10.03.0\bin\gswin64c.exe',
            'C:\Program Files\gs\gs10.02.1\bin\gswin64c.exe',
            'C:\Program Files\gs\gs10.02.0\bin\gswin64c.exe',
            'C:\Program Files\gs\gs10.01.2\bin\gswin64c.exe',
            'C:\Program Files\gs\gs10.01.1\bin\gswin64c.exe', 
            'C:\Program Files\gs\gs10.01.0\bin\gswin64c.exe',
            'C:\Program Files\gs\gs10.00.0\bin\gswin64c.exe',
            'C:\Program Files\gs\gs9.56.1\bin\gswin64c.exe',
        ];

        foreach ($commonPaths as $path) {
            if (file_exists($path)) {
                return '"' . $path . '"';
            }
        }

        return false;
    }

    /**
     * Convert PDF to Image using Ghostscript CLI
     */
    private function convertPdfWithGhostscript($pdfPath, $gsBin)
    {
        try {
            $outputFile = tempnam(sys_get_temp_dir(), 'gs_conv_') . '.jpg';
            
            // Command: gs -dSAFER -dBATCH -dNOPAUSE -sDEVICE=jpeg -dTextAlphaBits=4 -dGraphicsAlphaBits=4 -r180 -dFirstPage=1 -dLastPage=1 -sOutputFile=output.jpg input.pdf
            $cmd = "$gsBin -dSAFER -dBATCH -dNOPAUSE -sDEVICE=jpeg -dTextAlphaBits=4 -dGraphicsAlphaBits=4 -r180 -dFirstPage=1 -dLastPage=1 -sOutputFile=\"$outputFile\" \"$pdfPath\"";
            
            // Redirect stderr to stdout to capture errors
            $cmd .= ' 2>&1';
            
            $output = [];
            $returnVar = -1;
            
            exec($cmd, $output, $returnVar);
            
            if ($returnVar !== 0) {
                log_message('error', 'Guru: convertPdfWithGhostscript - Failed. Output: ' . implode("\n", $output));
                
                // Cleanup
                if (file_exists($outputFile)) @unlink($outputFile);
                
                throw new \Exception('Ghostscript conversion failed (Exit Code: ' . $returnVar . ')');
            }
            
            if (!file_exists($outputFile) || filesize($outputFile) === 0) {
                throw new \Exception('Ghostscript did not generate output file');
            }
            
            $imageData = (string) file_get_contents($outputFile);
            @unlink($outputFile);

            $optimized = $this->optimizeSavedBerkasImage($imageData, 2200, 2200, 900000);
            $finalBytes = $optimized ?? $imageData;
            return 'data:image/jpeg;base64,' . base64_encode($finalBytes);
            
        } catch (\Exception $e) {
            log_message('error', 'Guru: convertPdfWithGhostscript - Error: ' . $e->getMessage());
            throw $e;
        }
    }

    // Halaman Berkas Lampiran
    public function showBerkasLampiran()
    {
        // ambil IdTpq dari session
        $IdTpq = session()->get('IdTpq');

        // Query data guru berdasarkan IdTpq jika idtpq tidak ada maka akan menampilkan semua data guru
        if ($IdTpq == null) {
            $guruList = $this->DataModels->findAll();
        } else {
            $guruList = $this->DataModels->where('IdTpq', $IdTpq)->findAll();
        }

        // Ambil data berkas untuk setiap guru
        $guruWithBerkas = [];
        foreach ($guruList as $guru) {
            $guru['Nama'] = formatNamaGuru($guru['Nama']);
            $berkasAktif = $this->guruBerkasModel->getBerkasAktifByGuru($guru['IdGuru']);

            // Organize berkas by type
            $berkasByType = [];
            $bukuRekeningList = [];
            $bukuRekeningDataBerkas = []; // Untuk tracking DataBerkas yang sudah ada

            foreach ($berkasAktif as $berkas) {
                if ($berkas['NamaBerkas'] === 'Buku Rekening') {
                    // Untuk Buku Rekening, simpan sebagai array multiple files
                    // Pastikan tidak ada duplikasi berdasarkan DataBerkas
                    $dataBerkasKey = $berkas['DataBerkas'] ?? 'null';
                    if (!isset($bukuRekeningDataBerkas[$dataBerkasKey])) {
                        $bukuRekeningList[] = $berkas;
                        $bukuRekeningDataBerkas[$dataBerkasKey] = true;
                    }
                } else {
                    // Untuk KTP dan KK, hanya satu file
                    $berkasByType[$berkas['NamaBerkas']] = $berkas;
                }
            }
            // Simpan array Buku Rekening
            if (!empty($bukuRekeningList)) {
                $berkasByType['Buku Rekening'] = $bukuRekeningList;
            }

            // Get TPQ name
            $tpqData = $this->tpqModel->GetData($guru['IdTpq']);
            $namaTpq = !empty($tpqData) && !empty($tpqData[0]) ? $tpqData[0]['NamaTpq'] : '-';

            $guruWithBerkas[] = [
                'guru' => $guru,
                'berkas' => $berkasByType,
                'namaTpq' => $namaTpq
            ];
        }

        $customLampiranAll = $this->getCustomLampiranSettings(false);
        $customLampiranAktif = array_values(array_filter($customLampiranAll, static function ($item) {
            return !empty($item['aktif']);
        }));

        $data = [
            'page_title' => 'Berkas Lampiran Guru',
            'guruWithBerkas' => $guruWithBerkas,
            'tpq' => $this->helpFunction->getDataTpq(),
            'customLampiranAll' => $customLampiranAll,
            'customLampiranAktif' => $customLampiranAktif,
            'lampiranPrintConfig' => $this->getLampiranPrintConfig(),
        ];

        return view('backend/guru/berkasLampiran', $data);
    }

    /**
     * Helper: Ambil pengaturan cetak PDF lampiran bawaan dari tbl_tools
     */
    private function getLampiranPrintConfig(): array
    {
        $defaults = [
            'ktp' => true,
            'bpr' => true,
            'brk' => false,
            'kk' => true,
            'default_scale_mode' => 'color',
            'item_scale_modes' => [],
        ];
        $saved = $this->toolsModel->getSetting('default', self::LAMPIRAN_PRINT_CONFIG_KEY);
        if (!is_array($saved)) {
            return $defaults;
        }

        $defaultScale = (string) ($saved['default_scale_mode'] ?? 'color');
        if (!in_array($defaultScale, self::VALID_SCALE_MODES, true)) {
            $defaultScale = 'color';
        }

        $itemScales = [];
        if (!empty($saved['item_scale_modes']) && is_array($saved['item_scale_modes'])) {
            foreach ($saved['item_scale_modes'] as $k => $v) {
                if (in_array((string) $v, self::VALID_SCALE_MODES, true)) {
                    $itemScales[strtolower((string) $k)] = (string) $v;
                }
            }
        }

        return [
            'ktp' => isset($saved['ktp']) ? (bool)$saved['ktp'] : true,
            'bpr' => isset($saved['bpr']) ? (bool)$saved['bpr'] : true,
            'brk' => isset($saved['brk']) ? (bool)$saved['brk'] : false,
            'kk' => isset($saved['kk']) ? (bool)$saved['kk'] : true,
            'default_scale_mode' => $defaultScale,
            'item_scale_modes' => $itemScales,
        ];
    }

    /**
     * Helper: Bangun daftar item lampiran yang akan dicetak ke PDF sesuai pengaturan Admin
     */
    private function buildLampiranPdfData(array $guru): array
    {
        $idGuru = $guru['IdGuru'];
        $printCfg = $this->getLampiranPrintConfig();
        $printItems = [];

        $overrideScale = trim((string) ($this->request->getGet('scale') ?? ''));
        $hasOverride = $overrideScale !== '' && in_array($overrideScale, self::VALID_SCALE_MODES, true);
        $resolveScale = static function (string $pairKey) use ($printCfg, $hasOverride, $overrideScale): string {
            if ($hasOverride) {
                return $overrideScale;
            }
            return $printCfg['item_scale_modes'][$pairKey] ?? $printCfg['default_scale_mode'] ?? 'color';
        };

        if (!empty($printCfg['ktp'])) {
            $b = $this->guruBerkasModel->getBerkasAktifByGuruAndType($idGuru, 'KTP');
            if ($b && file_exists(FCPATH . 'uploads/berkas/' . $b['NamaFile'])) {
                $p = FCPATH . 'uploads/berkas/' . $b['NamaFile'];
                $printItems[] = [
                    'label' => 'KARTU TANDA PENDUDUK (KTP)',
                    'sublabel' => '',
                    'dataUri' => $this->processLampiranImage($p, false, $resolveScale('ktp||')),
                    'widthMm' => 85,
                    'pageMode' => 'inline',
                ];
            }
        }

        if (!empty($printCfg['bpr'])) {
            $b = $this->guruBerkasModel->getBerkasAktifByGuruAndType($idGuru, 'Buku Rekening', 'BPR');
            if ($b && file_exists(FCPATH . 'uploads/berkas/' . $b['NamaFile'])) {
                $p = FCPATH . 'uploads/berkas/' . $b['NamaFile'];
                $printItems[] = [
                    'label' => 'BUKU REKENING BANK BPR',
                    'sublabel' => !empty($guru['NoRekBpr']) ? 'No. Rekening: ' . $guru['NoRekBpr'] : '',
                    'dataUri' => $this->processLampiranImage($p, true, $resolveScale('buku rekening||bpr')),
                    'widthMm' => 120,
                    'pageMode' => 'inline',
                ];
            }
        }

        if (!empty($printCfg['brk'])) {
            $b = $this->guruBerkasModel->getBerkasAktifByGuruAndType($idGuru, 'Buku Rekening', 'BRK');
            if ($b && file_exists(FCPATH . 'uploads/berkas/' . $b['NamaFile'])) {
                $p = FCPATH . 'uploads/berkas/' . $b['NamaFile'];
                $printItems[] = [
                    'label' => 'BUKU REKENING BANK RIAU KEPRI (BRK)',
                    'sublabel' => !empty($guru['NoRekRiauKepri']) ? 'No. Rekening: ' . $guru['NoRekRiauKepri'] : '',
                    'dataUri' => $this->processLampiranImage($p, true, $resolveScale('buku rekening||brk')),
                    'widthMm' => 120,
                    'pageMode' => 'inline',
                ];
            }
        }

        if (!empty($printCfg['kk'])) {
            $b = $this->guruBerkasModel->getBerkasAktifByGuruAndType($idGuru, 'KK');
            if ($b && file_exists(FCPATH . 'uploads/berkas/' . $b['NamaFile'])) {
                $p = FCPATH . 'uploads/berkas/' . $b['NamaFile'];
                $printItems[] = [
                    'label' => 'KARTU KELUARGA (KK)',
                    'sublabel' => '',
                    'dataUri' => $this->processLampiranImage($p, true, $resolveScale('kk||')),
                    'widthMm' => 185,
                    'pageMode' => 'new_page',
                ];
            }
        }

        // Lampiran tambahan yang aktif dan diikutsertakan dalam cetak PDF
        foreach ($this->getCustomLampiranSettings(true) as $cl) {
            if (empty($cl['include_in_print'])) {
                continue;
            }
            $b = $this->guruBerkasModel->getBerkasAktifByGuruAndType($idGuru, $cl['nama']);
            if ($b && file_exists(FCPATH . 'uploads/berkas/' . $b['NamaFile'])) {
                $p = FCPATH . 'uploads/berkas/' . $b['NamaFile'];
                $isNewPage = ($cl['print_page_mode'] ?? 'new_page') === 'new_page';
                $pairKey = strtolower(trim($cl['nama'])) . '||';
                $printItems[] = [
                    'label' => mb_strtoupper($cl['nama']),
                    'sublabel' => '',
                    'dataUri' => $this->processLampiranImage($p, $isNewPage, $resolveScale($pairKey)),
                    'widthMm' => (int)($cl['print_width_mm'] ?? 150),
                    'pageMode' => $isNewPage ? 'new_page' : 'inline',
                ];
            }
        }

        return [
            'guru' => $guru,
            'printItems' => $printItems,
        ];
    }

    /**
     * Admin Only: Simpan pengaturan lampiran bawaan mana yang ikut dicetak PDF
     */
    public function saveLampiranPrintConfig()
    {
        if (!in_groups('Admin')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Hanya Admin yang dapat mengubah pengaturan cetak lampiran',
            ]);
        }

        $current = $this->getLampiranPrintConfig();
        $defaultScale = trim((string) ($this->request->getPost('print_default_scale') ?? $current['default_scale_mode']));
        if (!in_array($defaultScale, self::VALID_SCALE_MODES, true)) {
            $defaultScale = $current['default_scale_mode'];
        }

        $itemScales = $current['item_scale_modes'] ?? [];
        if ($this->request->getPost('apply_default_to_all') === '1') {
            foreach ($itemScales as $k => $v) {
                $itemScales[$k] = $defaultScale;
            }
        }

        $payload = [
            'ktp' => $this->request->getPost('print_ktp') === '1',
            'bpr' => $this->request->getPost('print_bpr') === '1',
            'brk' => $this->request->getPost('print_brk') === '1',
            'kk' => $this->request->getPost('print_kk') === '1',
            'default_scale_mode' => $defaultScale,
            'item_scale_modes' => $itemScales,
        ];

        $existing = $this->toolsModel
            ->where(['IdTpq' => 'default', 'SettingKey' => self::LAMPIRAN_PRINT_CONFIG_KEY])
            ->first();

        $row = [
            'IdTpq' => 'default',
            'SettingKey' => self::LAMPIRAN_PRINT_CONFIG_KEY,
            'SettingValue' => json_encode($payload),
            'SettingType' => 'json',
            'Description' => 'Pengaturan lampiran bawaan guru yang diikutsertakan saat cetak PDF',
        ];

        $ok = $existing
            ? $this->toolsModel->update($existing['id'], $row)
            : $this->toolsModel->insert($row);

        return $this->response->setJSON([
            'success' => (bool)$ok,
            'message' => $ok ? 'Pengaturan cetak lampiran berhasil disimpan' : 'Gagal menyimpan pengaturan cetak',
            'data' => $payload,
        ]);
    }

    /**
     * Helper: Ambil daftar pengaturan lampiran tambahan guru dari tbl_tools
     */
    private function getCustomLampiranSettings(bool $activeOnly = false): array
    {
        $raw = $this->toolsModel->getSetting('default', self::LAMPIRAN_SETTING_KEY);
        if (!is_array($raw)) {
            return [];
        }

        $items = [];
        foreach ($raw as $row) {
            if (!is_array($row) || empty($row['nama'])) {
                continue;
            }
            $aktif = isset($row['aktif']) ? (bool)$row['aktif'] : true;
            if ($activeOnly && !$aktif) {
                continue;
            }
            $items[] = [
                'kode' => (string)($row['kode'] ?? url_title((string)$row['nama'], '_', true)),
                'nama' => trim((string)$row['nama']),
                'deskripsi' => trim((string)($row['deskripsi'] ?? '')),
                'aspect_ratio' => (string)($row['aspect_ratio'] ?? 'free'),
                'preview_width' => max(40, min(300, (int)($row['preview_width'] ?? 120))),
                'preview_height' => max(40, min(300, (int)($row['preview_height'] ?? 80))),
                'save_max_width' => max(0, min(4000, (int)($row['save_max_width'] ?? 1200))),
                'save_max_height' => max(0, min(4000, (int)($row['save_max_height'] ?? 1200))),
                'include_in_print' => isset($row['include_in_print']) ? (bool)$row['include_in_print'] : false,
                'print_width_mm' => max(40, min(190, (int)($row['print_width_mm'] ?? 150))),
                'print_page_mode' => in_array(($row['print_page_mode'] ?? 'new_page'), ['inline', 'new_page'], true) ? $row['print_page_mode'] : 'new_page',
                'aktif' => $aktif,
            ];
        }

        return $items;
    }

    /**
     * Helper: Simpan daftar pengaturan lampiran tambahan guru ke tbl_tools
     */
    private function saveCustomLampiranSettings(array $items): bool
    {
        $jsonValue = json_encode(array_values($items), JSON_UNESCAPED_UNICODE);
        $existing = $this->toolsModel
            ->where(['IdTpq' => 'default', 'SettingKey' => self::LAMPIRAN_SETTING_KEY])
            ->first();

        $payload = [
            'IdTpq' => 'default',
            'SettingKey' => self::LAMPIRAN_SETTING_KEY,
            'SettingValue' => $jsonValue,
            'SettingType' => 'json',
            'Description' => 'Daftar jenis lampiran tambahan guru beserta pengaturan ukuran tampilan & simpan gambar',
        ];

        if ($existing) {
            return (bool)$this->toolsModel->update($existing['id'], $payload);
        }

        return (bool)$this->toolsModel->insert($payload);
    }

    /**
     * Admin Only: Tambah atau ubah jenis lampiran tambahan guru
     */
    public function saveLampiranSetting()
    {
        if (!in_groups('Admin')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Hanya Admin yang dapat mengubah pengaturan lampiran',
            ]);
        }

        $kodeEdit = trim((string)$this->request->getPost('kode'));
        $nama = trim((string)$this->request->getPost('nama'));
        $deskripsi = trim((string)$this->request->getPost('deskripsi'));
        $aspectRatio = (string)($this->request->getPost('aspect_ratio') ?: 'free');
        $previewWidth = max(40, min(300, (int)($this->request->getPost('preview_width') ?: 120)));
        $previewHeight = max(40, min(300, (int)($this->request->getPost('preview_height') ?: 80)));
        $saveMaxWidth = max(0, min(4000, (int)($this->request->getPost('save_max_width') ?? 1200)));
        $saveMaxHeight = max(0, min(4000, (int)($this->request->getPost('save_max_height') ?? 1200)));
        $includeInPrint = $this->request->getPost('include_in_print') === '1';
        $printWidthMm = max(40, min(190, (int)($this->request->getPost('print_width_mm') ?: 150)));
        $printPageMode = $this->request->getPost('print_page_mode') === 'inline' ? 'inline' : 'new_page';
        $aktif = $this->request->getPost('aktif') !== '0';

        if ($nama === '' || mb_strlen($nama) > 100) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nama lampiran wajib diisi (maksimal 100 karakter)',
            ]);
        }

        $reserved = ['ktp', 'kk', 'buku rekening', 'profil'];
        if (in_array(mb_strtolower($nama), $reserved, true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nama lampiran "' . $nama . '" sudah menjadi lampiran bawaan sistem',
            ]);
        }

        $allowedRatios = ['free', 'a4_portrait', 'a4_landscape', 'ktp', '1_1', '3_4', '4_3'];
        if (!in_array($aspectRatio, $allowedRatios, true)) {
            $aspectRatio = 'free';
        }

        $items = $this->getCustomLampiranSettings(false);

        // Cek duplikasi nama
        foreach ($items as $item) {
            if (mb_strtolower($item['nama']) === mb_strtolower($nama) && $item['kode'] !== $kodeEdit) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Nama lampiran "' . $nama . '" sudah ada',
                ]);
            }
        }

        $newItem = [
            'kode' => $kodeEdit !== '' ? $kodeEdit : url_title($nama, '_', true) . '_' . substr(md5((string)microtime(true)), 0, 4),
            'nama' => $nama,
            'deskripsi' => $deskripsi,
            'aspect_ratio' => $aspectRatio,
            'preview_width' => $previewWidth,
            'preview_height' => $previewHeight,
            'save_max_width' => $saveMaxWidth,
            'save_max_height' => $saveMaxHeight,
            'include_in_print' => $includeInPrint,
            'print_width_mm' => $printWidthMm,
            'print_page_mode' => $printPageMode,
            'aktif' => $aktif,
        ];

        $updated = false;
        $oldNama = null;
        foreach ($items as $idx => $item) {
            if ($kodeEdit !== '' && $item['kode'] === $kodeEdit) {
                $oldNama = $item['nama'];
                $items[$idx] = $newItem;
                $updated = true;
                break;
            }
        }

        if (!$updated) {
            $items[] = $newItem;
        } elseif ($oldNama !== null && $oldNama !== $nama) {
            // Sinkronkan NamaBerkas pada berkas yang sudah terupload jika nama lampiran diubah
            $this->guruBerkasModel->where('NamaBerkas', $oldNama)->set(['NamaBerkas' => $nama])->update();
        }

        if (!$this->saveCustomLampiranSettings($items)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan pengaturan lampiran ke database',
            ]);
        }

        // Otomatis sinkronkan ke Master Berkas Peserta Insentif
        $bmModel = new \App\Models\InsentifBerkasMasterModel();
        if ($updated && $oldNama !== null && $oldNama !== $nama) {
            $bmModel->where('MapNamaBerkas', $oldNama)
                ->where('IsDefault', 0)
                ->set(['NamaBerkas' => $nama, 'MapNamaBerkas' => $nama])
                ->update();
        }
        $bmModel->autoSyncFromLampiranAndBerkas();

        return $this->response->setJSON([
            'success' => true,
            'message' => $updated ? 'Pengaturan lampiran berhasil diperbarui' : 'Lampiran baru berhasil ditambahkan',
            'data' => $items,
        ]);
    }

    /**
     * Admin Only: Aktifkan / nonaktifkan jenis lampiran tambahan guru
     */
    public function toggleLampiranSetting()
    {
        if (!in_groups('Admin')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Hanya Admin yang dapat mengubah pengaturan lampiran',
            ]);
        }

        $kode = trim((string)$this->request->getPost('kode'));
        $items = $this->getCustomLampiranSettings(false);
        $found = false;
        $toggledNama = null;
        $toggledAktif = 1;
        foreach ($items as $idx => $item) {
            if ($item['kode'] === $kode) {
                $items[$idx]['aktif'] = !$item['aktif'];
                $toggledNama = $item['nama'];
                $toggledAktif = $items[$idx]['aktif'] ? 1 : 0;
                $found = true;
                break;
            }
        }

        if (!$found) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Jenis lampiran tidak ditemukan',
            ]);
        }

        $this->saveCustomLampiranSettings($items);
        if ($toggledNama !== null) {
            (new \App\Models\InsentifBerkasMasterModel())
                ->where('MapNamaBerkas', $toggledNama)
                ->where('IsDefault', 0)
                ->set(['Aktif' => $toggledAktif])
                ->update();
        }
        return $this->response->setJSON([
            'success' => true,
            'message' => 'Status lampiran berhasil diperbarui',
            'data' => $items,
        ]);
    }

    /**
     * Admin Only: Hapus jenis lampiran tambahan dari daftar pengaturan
     */
    public function deleteLampiranSetting()
    {
        if (!in_groups('Admin')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Hanya Admin yang dapat menghapus pengaturan lampiran',
            ]);
        }

        $kode = trim((string)$this->request->getPost('kode'));
        $items = $this->getCustomLampiranSettings(false);
        $deletedNama = null;
        foreach ($items as $item) {
            if ($item['kode'] === $kode) {
                $deletedNama = $item['nama'];
                break;
            }
        }
        $filtered = array_values(array_filter($items, static function ($item) use ($kode) {
            return $item['kode'] !== $kode;
        }));

        if (count($filtered) === count($items)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Jenis lampiran tidak ditemukan',
            ]);
        }

        $this->saveCustomLampiranSettings($filtered);
        if ($deletedNama !== null) {
            $bmModel = new \App\Models\InsentifBerkasMasterModel();
            $bmRow = $bmModel->where('MapNamaBerkas', $deletedNama)->where('IsDefault', 0)->first();
            if ($bmRow) {
                $usedInList = (new \App\Models\InsentifListBerkasModel())->where('IdBerkasMaster', (int) $bmRow['id'])->countAllResults() > 0;
                $hasUploads = $this->guruBerkasModel->where('NamaBerkas', $deletedNama)->countAllResults() > 0;
                if ($usedInList || $hasUploads) {
                    $bmModel->update((int) $bmRow['id'], ['Aktif' => 0]);
                } else {
                    $bmModel->delete((int) $bmRow['id']);
                }
            }
        }
        return $this->response->setJSON([
            'success' => true,
            'message' => 'Jenis lampiran berhasil dihapus dari pengaturan',
            'data' => $filtered,
        ]);
    }

    // Check Berkas Lampiran untuk validasi sebelum generate PDF
    public function checkBerkasLampiran()
    {
        try {
            if (!$this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Request harus menggunakan AJAX'
                ]);
            }

            $idGuru = $this->request->getPost('IdGuru');

            if (empty($idGuru)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'IdGuru tidak tersedia'
                ]);
            }

            $eval = $this->evaluateGuruLampiranStatus((string)$idGuru);
            $missingBerkas = $eval['missing'];

            if (empty($eval['statuses'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Belum ada jenis lampiran yang diaktifkan pada Pengaturan Cetak Admin.',
                    'missingBerkas' => [],
                    'uploadUrl' => base_url('backend/guru/showBerkasLampiran')
                ]);
            }

            // Jika ada berkas yang belum di-upload
            if (!empty($missingBerkas)) {
                $berkasList = implode(', ', $missingBerkas);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Berkas ' . $berkasList . ' belum di-upload. Silakan upload terlebih dahulu di menu Berkas Lampiran.',
                    'missingBerkas' => $missingBerkas,
                    'uploadUrl' => base_url('backend/guru/showBerkasLampiran')
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Berkas lengkap'
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Guru: checkBerkasLampiran - Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    // Convert PDF to Image for Crop (AJAX endpoint)
    public function convertPdfForCrop()
    {
        try {
            if (!$this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Request harus menggunakan AJAX'
                ]);
            }

            // Get uploaded file
            $file = $this->request->getFile('pdfFile');
            
            if (!$file) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'File PDF tidak ditemukan'
                ]);
            }

            // Validate file
            if (!$file->isValid()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'File tidak valid: ' . $file->getErrorString()
                ]);
            }

            // Validate file size (max 25MB)
            if ($file->getSize() > 26214400) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Ukuran file terlalu besar. Maksimal 25MB'
                ]);
            }

            // Validate MIME type (dukung application/pdf, application/x-pdf, atau ekstensi .pdf)
            $mimeType = $file->getMimeType();
            $ext = strtolower((string) $file->getClientExtension());
            if (!in_array($mimeType, ['application/pdf', 'application/x-pdf'], true) && $ext !== 'pdf') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'File harus berformat PDF'
                ]);
            }

            // Create temp directory inside WRITEPATH
            $tempDir = WRITEPATH . 'uploads/temp/';
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0755, true);
            }

            // Save PDF to temp location
            $tempFileName = 'pdf_' . time() . '_' . uniqid() . '.pdf';
            $tempFilePath = $tempDir . $tempFileName;
            
            if (!$file->move($tempDir, $tempFileName)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan file PDF'
                ]);
            }

            try {
                $imageBase64 = $this->convertPdfToImage($tempFilePath);
            } finally {
                if (is_file($tempFilePath)) {
                    @unlink($tempFilePath);
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'PDF berhasil dikonversi',
                'imageData' => $imageBase64
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Guru: convertPdfForCrop - Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    // Upload Berkas
    public function uploadBerkas()
    {
        try {
            if (!$this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Request harus menggunakan AJAX'
                ]);
            }

            $idGuru = $this->request->getPost('IdGuru');
            $namaBerkas = $this->request->getPost('NamaBerkas');
            $dataBerkas = $this->request->getPost('DataBerkas');
            $berkasCropped = $this->request->getPost('berkas_cropped');
            $editBerkasId = $this->request->getPost('editBerkasId'); // ID berkas yang sedang di-edit

            // Validasi
            if (empty($idGuru)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'IdGuru tidak tersedia'
                ]);
            }

            $customAllowed = array_map(static function ($item) {
                return $item['nama'];
            }, $this->getCustomLampiranSettings(empty($editBerkasId)));
            $bmMasterAllowed = array_map(static function ($item) {
                return trim((string) ($item['MapNamaBerkas'] ?? ''));
            }, (new \App\Models\InsentifBerkasMasterModel())->findAll());
            $allowedBerkasTypes = array_values(array_unique(array_filter(array_merge(
                ['KTP', 'KK', 'Buku Rekening'],
                $customAllowed,
                $bmMasterAllowed
            ))));

            if (empty($namaBerkas) || !in_array($namaBerkas, $allowedBerkasTypes, true)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Nama Berkas tidak valid'
                ]);
            }

            // Validasi DataBerkas untuk Buku Rekening
            if ($namaBerkas === 'Buku Rekening') {
                if (empty($dataBerkas) || !in_array($dataBerkas, ['BPR', 'BRK'])) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Nama Bank harus dipilih (BPR atau BRK)'
                    ]);
                }
            } else {
                $dataBerkas = trim((string) $dataBerkas) !== '' ? trim((string) $dataBerkas) : null;
            }

            // Cek apakah guru ada
            $guru = $this->DataModels->find($idGuru);
            if (!$guru) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data guru tidak ditemukan'
                ]);
            }

            // Validasi IdTpq untuk operator
            $sessionIdTpq = session()->get('IdTpq');
            if ($sessionIdTpq != null && $guru['IdTpq'] != $sessionIdTpq) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengupload berkas guru ini'
                ]);
            }

            // Buat direktori uploads/berkas jika belum ada
            $uploadPath = FCPATH . 'uploads/berkas/';
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            // Tentukan apakah ini edit atau upload baru
            $isEditMode = !empty($editBerkasId);
            $berkasToUpdate = null;

            if ($isEditMode) {
                // Mode edit: validasi bahwa berkas yang di-edit ada dan milik guru yang benar
                $berkasToUpdate = $this->guruBerkasModel->find($editBerkasId);
                if (!$berkasToUpdate || $berkasToUpdate['IdGuru'] != $idGuru) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Data berkas tidak ditemukan atau tidak memiliki akses'
                    ]);
                }

                // Untuk edit, tidak perlu deactivate file lain karena kita akan update record yang sama
                // File lama akan dihapus setelah file baru berhasil disimpan
            } else {
                // Mode upload baru: cek apakah sudah ada file aktif dengan NamaBerkas yang sama
                // Untuk Buku Rekening, cek berdasarkan DataBerkas juga
                // Untuk KTP dan KK, hanya satu file aktif (replace yang lama)
                $existingBerkas = $this->guruBerkasModel->getBerkasAktifByGuruAndType($idGuru, $namaBerkas, $dataBerkas);
                if ($existingBerkas) {
                    // PERBAIKAN: Jika sudah ada file aktif dengan DataBerkas yang sama,
                    // kita akan UPDATE file tersebut daripada deactivate dan insert baru
                    // Ini mencegah status menjadi 0 yang tidak diinginkan
                    // Set edit mode agar file yang ada di-update, bukan di-deactivate
                    $isEditMode = true;
                    $berkasToUpdate = $existingBerkas;
                    $editBerkasId = $existingBerkas['id'];

                    log_message('info', 'Guru: uploadBerkas - Found existing active file. Switching to edit mode. editBerkasId: ' . $editBerkasId . ', IdGuru: ' . $idGuru . ', NamaBerkas: ' . $namaBerkas . ', DataBerkas: ' . ($dataBerkas ?? 'null'));

                    // Validasi ownership untuk existing file yang akan di-update
                    if ($berkasToUpdate['IdGuru'] != $idGuru) {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Data berkas tidak ditemukan atau tidak memiliki akses'
                        ]);
                    }
                }
            }

            // Handle base64 image dari crop
            if (!empty($berkasCropped)) {
                if (preg_match('/^data:image\/(\w+);base64,/', $berkasCropped, $type)) {
                    $data = substr($berkasCropped, strpos($berkasCropped, ',') + 1);
                    $data = base64_decode($data);

                    if ($data === false) {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Gagal decode base64 image'
                        ]);
                    }

                    if (strlen($data) > 26214400) {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Ukuran file terlalu besar. Maksimal 25MB'
                        ]);
                    }

                    $extension = strtolower($type[1] ?? 'jpg');
                    if ($extension === 'jpeg') {
                        $extension = 'jpg';
                    }

                    // Validasi extension
                    if (!in_array($extension, ['jpg', 'png', 'jpeg', 'webp'])) {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Format file tidak didukung. Hanya JPG, JPEG, PNG, dan WebP yang diperbolehkan'
                        ]);
                    }

                    // Optimasi ukuran & kompresi gambar di server agar hemat storage tetap jelas
                    [$maxW, $maxH] = $this->getBerkasSaveDimensions($namaBerkas);
                    $optimizedBytes = $this->optimizeSavedBerkasImage($data, $maxW, $maxH, 450000);
                    if ($optimizedBytes !== null) {
                        $data = $optimizedBytes;
                        $extension = 'jpg';
                    }

                    // Generate nama file baru (untuk edit dan upload baru)
                    $namaBerkasSanitized = str_replace(' ', '_', $namaBerkas);
                    $fileNamePrefix = $namaBerkasSanitized;
                    if ($dataBerkas) {
                        $fileNamePrefix .= '_' . $dataBerkas;
                    }
                    $newFileName = $fileNamePrefix . '_' . $idGuru . '_' . time() . '.' . $extension;

                    $filePath = $uploadPath . $newFileName;

                    // Simpan file
                    if (file_put_contents($filePath, $data)) {
                        // Pastikan variabel edit mode tersedia (gunakan yang sudah didefinisikan di atas)
                        // $isEditMode dan $berkasToUpdate sudah didefinisikan di baris 783-794
                        $updateResult = false;

                        if ($isEditMode && $berkasToUpdate) {
                            // Mode edit: UPDATE record yang ada
                            $berkasData = [
                                'NamaFile' => $newFileName,
                                'Status' => 1
                            ];

                            // Update record yang ada
                            $updateResult = $this->guruBerkasModel->update($editBerkasId, $berkasData);

                            // Log untuk debugging
                            log_message('info', 'Guru: uploadBerkas - Edit mode. editBerkasId: ' . $editBerkasId . ', Update result: ' . ($updateResult ? 'success' : 'failed') . ', berkasToUpdate exists: ' . ($berkasToUpdate ? 'yes' : 'no'));

                            if ($updateResult) {
                                // Hapus file lama jika berbeda
                                if (isset($berkasToUpdate['NamaFile']) && $berkasToUpdate['NamaFile'] != $newFileName) {
                                    $oldFilePath = $uploadPath . $berkasToUpdate['NamaFile'];
                                    if (file_exists($oldFilePath)) {
                                        @unlink($oldFilePath);
                                    }
                                }

                                return $this->response->setJSON([
                                    'success' => true,
                                    'message' => 'Berkas berhasil diperbarui',
                                    'berkas_url' => base_url('uploads/berkas/' . $newFileName),
                                    'berkas_id' => $editBerkasId
                                ]);
                            } else {
                                // Jika update gagal, log error dan fallback ke insert
                                log_message('error', 'Guru: uploadBerkas - Update failed for editBerkasId: ' . $editBerkasId . ', falling back to insert');
                            }
                        }

                        // Mode upload baru atau update gagal: INSERT record baru
                        // Hanya insert jika BUKAN mode edit, atau jika update gagal
                        if (!$isEditMode || !$berkasToUpdate || !$updateResult) {
                            // Mode upload baru: INSERT record baru
                            $berkasData = [
                                'IdGuru' => $idGuru,
                                'IdTpq' => $guru['IdTpq'],
                                'NamaBerkas' => $namaBerkas,
                                'DataBerkas' => $dataBerkas,
                                'NamaFile' => $newFileName,
                                'Status' => 1
                            ];

                            $this->guruBerkasModel->insert($berkasData);

                            // Log untuk debugging
                            log_message('info', 'Guru: uploadBerkas - Insert mode. editBerkasId: ' . ($editBerkasId ?? 'null') . ', isEditMode: ' . ($isEditMode ? 'true' : 'false') . ', berkasToUpdate: ' . ($berkasToUpdate ? 'exists' : 'null') . ', updateResult: ' . ($updateResult ? 'true' : 'false'));

                            return $this->response->setJSON([
                                'success' => true,
                                'message' => 'Berkas berhasil diupload',
                                'berkas_url' => base_url('uploads/berkas/' . $newFileName),
                                'berkas_id' => $this->guruBerkasModel->getInsertID()
                            ]);
                        }
                    } else {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Gagal menyimpan berkas'
                        ]);
                    }
                } else {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Format base64 image tidak valid'
                    ]);
                }
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'File berkas tidak ditemukan'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Guru: uploadBerkas - Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Tentukan batas resolusi simpan maksimal berdasarkan jenis berkas.
     */
    private function getBerkasSaveDimensions(string $namaBerkas): array
    {
        if ($namaBerkas === 'KTP') {
            return [1200, 1200];
        }
        if ($namaBerkas === 'KK') {
            return [1800, 1800];
        }
        if ($namaBerkas === 'Buku Rekening') {
            return [1400, 1400];
        }
        foreach ($this->getCustomLampiranSettings(false) as $cl) {
            if (strcasecmp($cl['nama'], $namaBerkas) === 0) {
                $w = (int) ($cl['save_max_width'] ?? 1600);
                $h = (int) ($cl['save_max_height'] ?? 1600);
                return [$w > 0 ? $w : 1600, $h > 0 ? $h : 1600];
            }
        }
        return [1600, 1600];
    }

    /**
     * Resize proporsional dan kompresi gambar berkas via GD agar hemat storage namun teks tetap tajam.
     */
    private function optimizeSavedBerkasImage(string $rawBinary, int $maxW = 1600, int $maxH = 1600, int $targetMaxBytes = 450000): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }
        try {
            $src = @imagecreatefromstring($rawBinary);
            if (!$src) {
                return null;
            }
            $origW = imagesx($src);
            $origH = imagesy($src);
            if ($origW <= 0 || $origH <= 0) {
                imagedestroy($src);
                return null;
            }

            $scale = min(1.0, $maxW / $origW, $maxH / $origH);
            $newW  = max(1, (int) round($origW * $scale));
            $newH  = max(1, (int) round($origH * $scale));

            $canvas = imagecreatetruecolor($newW, $newH);
            $white  = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);
            imagecopyresampled($canvas, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
            imagedestroy($src);

            $encoded = '';
            foreach ([85, 78, 72, 65] as $q) {
                ob_start();
                imagejpeg($canvas, null, $q);
                $encoded = (string) ob_get_clean();
                if (strlen($encoded) <= $targetMaxBytes) {
                    break;
                }
            }
            imagedestroy($canvas);

            return $encoded !== '' ? $encoded : null;
        } catch (\Throwable $e) {
            log_message('error', 'Guru: optimizeSavedBerkasImage - Error: ' . $e->getMessage());
            return null;
        }
    }

    // Delete Berkas
    public function deleteBerkas($id)
    {
        try {
            if (!$this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Request harus menggunakan AJAX'
                ]);
            }

            // Ambil data berkas
            $berkas = $this->guruBerkasModel->find($id);
            if (!$berkas) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data berkas tidak ditemukan'
                ]);
            }

            // Validasi ownership
            $sessionIdTpq = session()->get('IdTpq');
            if ($sessionIdTpq != null) {
                $guru = $this->DataModels->find($berkas['IdGuru']);
                if (!$guru || $guru['IdTpq'] != $sessionIdTpq) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses untuk menghapus berkas ini'
                    ]);
                }
            }

            // Hapus file fisik
            $uploadPath = FCPATH . 'uploads/berkas/';
            $filePath = $uploadPath . $berkas['NamaFile'];
            if (file_exists($filePath)) {
                @unlink($filePath);
            }

            // Delete record dari database
            $this->guruBerkasModel->delete($id);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Berkas berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Guru: deleteBerkas - Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    // Get Berkas By ID (for AJAX)
    public function getBerkasById($id)
    {
        try {
            if (!$this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Request harus menggunakan AJAX'
                ]);
            }

            // Ambil data berkas
            $berkas = $this->guruBerkasModel->find($id);
            if (!$berkas) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data berkas tidak ditemukan'
                ]);
            }

            // Validasi ownership
            $sessionIdTpq = session()->get('IdTpq');
            if ($sessionIdTpq != null) {
                $guru = $this->DataModels->find($berkas['IdGuru']);
                if (!$guru || $guru['IdTpq'] != $sessionIdTpq) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses untuk melihat berkas ini'
                    ]);
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'data' => $berkas
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Guru: getBerkasById - Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    // Get Berkas By Guru (for AJAX)
    public function getBerkasByGuru($idGuru)
    {
        try {
            if (!$this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Request harus menggunakan AJAX'
                ]);
            }

            // Validasi ownership
            $sessionIdTpq = session()->get('IdTpq');
            if ($sessionIdTpq != null) {
                $guru = $this->DataModels->find($idGuru);
                if (!$guru || $guru['IdTpq'] != $sessionIdTpq) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses untuk melihat berkas guru ini'
                    ]);
                }
            }

            $berkas = $this->guruBerkasModel->getBerkasByGuru($idGuru);

            return $this->response->setJSON([
                'success' => true,
                'data' => $berkas
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Guru: getBerkasByGuru - Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    // Update Status Berkas
    public function updateStatusBerkas()
    {
        try {
            if (!$this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Request harus menggunakan AJAX'
                ]);
            }

            $id = $this->request->getPost('id');
            $status = $this->request->getPost('status');

            if (empty($id)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'ID berkas tidak tersedia'
                ]);
            }

            $status = (int)$status;
            if (!in_array($status, [0, 1])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Status tidak valid'
                ]);
            }

            // Ambil data berkas
            $berkas = $this->guruBerkasModel->find($id);
            if (!$berkas) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data berkas tidak ditemukan'
                ]);
            }

            // Validasi ownership
            $sessionIdTpq = session()->get('IdTpq');
            if ($sessionIdTpq != null) {
                $guru = $this->DataModels->find($berkas['IdGuru']);
                if (!$guru || $guru['IdTpq'] != $sessionIdTpq) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses untuk mengubah status berkas ini'
                    ]);
                }
            }

            // Update status
            $this->guruBerkasModel->update($id, ['Status' => $status]);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Status berkas berhasil diupdate'
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Guru: updateStatusBerkas - Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    // Upload Profil Photo (for berkasLampiran page)
    public function uploadProfilPhoto()
    {
        try {
            if (!$this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Request harus menggunakan AJAX'
                ]);
            }

            $idGuru = $this->request->getPost('IdGuru');
            $fotoCropped = $this->request->getPost('foto_cropped');

            // Validasi
            if (empty($idGuru)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'IdGuru tidak tersedia'
                ]);
            }

            // Cek apakah guru ada
            $guru = $this->DataModels->find($idGuru);
            if (!$guru) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data guru tidak ditemukan'
                ]);
            }

            // Validasi IdTpq untuk operator
            $sessionIdTpq = session()->get('IdTpq');
            if ($sessionIdTpq != null && $guru['IdTpq'] != $sessionIdTpq) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengupload foto guru ini'
                ]);
            }

            // Buat direktori uploads/profil/user jika belum ada
            $uploadPath = FCPATH . 'uploads/profil/user/';
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            // Handle base64 image dari crop
            if (!empty($fotoCropped)) {
                if (preg_match('/^data:image\/(\w+);base64,/', $fotoCropped, $type)) {
                    $data = substr($fotoCropped, strpos($fotoCropped, ',') + 1);
                    $data = base64_decode($data);

                    if ($data === false) {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Gagal decode base64 image'
                        ]);
                    }

                    if (strlen($data) > 26214400) {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Ukuran file terlalu besar. Maksimal 25MB'
                        ]);
                    }

                    $extension = strtolower($type[1] ?? 'jpg');
                    if ($extension === 'jpeg') {
                        $extension = 'jpg';
                    }

                    // Validasi extension
                    if (!in_array($extension, ['jpg', 'png', 'jpeg', 'webp'])) {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Format file tidak didukung. Hanya JPG, JPEG, PNG, dan WebP yang diperbolehkan'
                        ]);
                    }

                    // Optimasi ukuran & kompresi gambar di server agar hemat storage tetap jelas
                    [$maxW, $maxH] = $this->getBerkasSaveDimensions($namaBerkas);
                    $optimizedBytes = $this->optimizeSavedBerkasImage($data, $maxW, $maxH, 450000);
                    if ($optimizedBytes !== null) {
                        $data = $optimizedBytes;
                        $extension = 'jpg';
                    }

                    // Generate nama file baru
                    $newFileName = 'profil_' . $idGuru . '_' . time() . '.' . $extension;
                    $filePath = $uploadPath . $newFileName;

                    // Simpan file
                    if (file_put_contents($filePath, $data)) {
                        // Hapus foto lama jika ada
                        if (!empty($guru['LinkPhoto'])) {
                            $oldFilePath = $uploadPath . $guru['LinkPhoto'];
                            if (file_exists($oldFilePath) && $guru['LinkPhoto'] != $newFileName) {
                                @unlink($oldFilePath);
                            }
                        }

                        // Gunakan helper untuk sync ke 3 tabel
                        $result = $this->helpFunction->saveGuruProfilPhoto($idGuru, $newFileName, $guru['IdTpq']);

                        if ($result['success']) {
                            return $this->response->setJSON([
                                'success' => true,
                                'message' => 'Foto profil berhasil diupload',
                                'foto_url' => base_url('uploads/profil/user/' . $newFileName)
                            ]);
                        } else {
                            return $this->response->setJSON($result);
                        }
                    } else {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Gagal menyimpan foto profil'
                        ]);
                    }
                } else {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Format base64 image tidak valid'
                    ]);
                }
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'File foto tidak ditemukan'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Guru: uploadProfilPhoto - Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    // Delete Profil Photo
    public function deleteProfilPhoto($idGuru)
    {
        try {
            if (!$this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Request harus menggunakan AJAX'
                ]);
            }

            // Validasi
            if (empty($idGuru)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'IdGuru tidak tersedia'
                ]);
            }

            // Cek apakah guru ada
            $guru = $this->DataModels->find($idGuru);
            if (!$guru) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data guru tidak ditemukan'
                ]);
            }

            // Validasi IdTpq untuk operator
            $sessionIdTpq = session()->get('IdTpq');
            if ($sessionIdTpq != null && $guru['IdTpq'] != $sessionIdTpq) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk menghapus foto guru ini'
                ]);
            }

            // Hapus file fisik jika ada
            if (!empty($guru['LinkPhoto'])) {
                $uploadPath = FCPATH . 'uploads/profil/user/';
                $filePath = $uploadPath . $guru['LinkPhoto'];
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
            }

            // Gunakan helper untuk sync delete ke 3 tabel
            $result = $this->helpFunction->deleteGuruProfilPhoto($idGuru);

            return $this->response->setJSON($result);
        } catch (\Exception $e) {
            log_message('error', 'Guru: deleteProfilPhoto - Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    // Check data untuk print bulk (validasi sebelum print)
    public function checkBulkInsentifData()
    {
        // Set header untuk JSON response
        $this->response->setHeader('Content-Type', 'application/json');

        try {
            // Hanya Admin, Operator, dan Sekretaris yang bisa akses
            if (!in_groups('Admin') && !in_groups('Operator') && !in_groups('Sekretaris')) {
                return $this->response->setStatusCode(403)->setJSON([
                    'success' => false,
                    'message' => 'Akses ditolak'
                ]);
            }

            // Untuk Operator / Sekretaris, ambil TPQ dari session dan override filterTpq
            $isOperator = in_groups('Operator') || in_groups('Sekretaris');
            $operatorIdTpq = null;
            if ($isOperator) {
                $operatorIdTpq = session()->get('IdTpq');
                if (empty($operatorIdTpq)) {
                    log_message('error', 'Guru: checkBulkInsentifData - Operator tidak memiliki IdTpq di session');
                    return $this->response->setStatusCode(403)->setJSON([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses TPQ. Silakan hubungi administrator.'
                    ]);
                }
            }

            // Ambil parameter
            $idList = (int) ($this->request->getGet('idList') ?? 0);
            $jenisPenerimaInsentif = $this->request->getGet('jenisPenerimaInsentif');
            $filterTpq = $this->request->getGet('filterTpq'); // Bisa array atau single value

            // Override filterTpq untuk Operator
            if ($isOperator) {
                $filterTpq = [$operatorIdTpq];
            }

            // Handle multiple TPQ filter
            $filterTpqArray = [];
            if (!empty($filterTpq)) {
                if (is_array($filterTpq)) {
                    $filterTpqArray = array_filter($filterTpq); // Remove empty values
                } else {
                    $filterTpqArray = [$filterTpq];
                }
            }

            // Mode List Dinamis (khusus Admin dari halaman Peserta Insentif)
            if ($idList > 0) {
                if (!in_groups('Admin')) {
                    return $this->response->setStatusCode(403)->setJSON([
                        'success' => false,
                        'message' => 'Akses bulk print per list hanya untuk Admin.'
                    ]);
                }
                $resolved = $this->resolveBulkInsentifByList($idList, $filterTpqArray);
                if ($resolved === null) {
                    return $this->response->setStatusCode(404)->setJSON([
                        'success' => false,
                        'message' => 'Daftar insentif tidak ditemukan.'
                    ]);
                }
                $count = count($resolved['listGuru']);
                if ($count === 0) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Tidak ada peserta pada list <strong>' . esc($resolved['list']['NamaList']) . '</strong> yang sesuai filter yang dipilih.',
                        'count' => 0
                    ]);
                }
                return $this->response->setJSON([
                    'success' => true,
                    'message' => "Ditemukan {$count} peserta yang siap dicetak.",
                    'count' => $count,
                    'filter' => $resolved['filterInfo']
                ]);
            }

            // Validasi: Jenis Penerima Insentif wajib dipilih (mode lama)
            if (empty($jenisPenerimaInsentif)) {
                return $this->response->setStatusCode(400)->setJSON([
                    'success' => false,
                    'message' => 'Jenis Penerima Insentif wajib dipilih'
                ]);
            }

            // Ambil data guru berdasarkan filter
            $guruQuery = $this->DataModels->builder();

            $filterInfo = [];

            if (!empty($filterTpqArray)) {
                if (count($filterTpqArray) === 1) {
                    $guruQuery->where('IdTpq', $filterTpqArray[0]);
                    $tpqData = $this->tpqModel->GetData($filterTpqArray[0]);
                    if (!empty($tpqData) && !empty($tpqData[0])) {
                        $filterInfo['tpq'] = $tpqData[0]['NamaTpq'] . ' - ' . ($tpqData[0]['KelurahanDesa'] ?? '-');
                    } else {
                        $filterInfo['tpq'] = 'TPQ yang dipilih';
                    }
                } else {
                    $guruQuery->whereIn('IdTpq', $filterTpqArray);
                    // Ambil nama semua TPQ yang dipilih
                    $tpqNames = [];
                    foreach ($filterTpqArray as $tpqId) {
                        $tpqData = $this->tpqModel->GetData($tpqId);
                        if (!empty($tpqData) && !empty($tpqData[0])) {
                            $tpqNames[] = $tpqData[0]['NamaTpq'] . ' - ' . ($tpqData[0]['KelurahanDesa'] ?? '-');
                        }
                    }
                    $filterInfo['tpq'] = implode(', ', $tpqNames);
                }
            } else {
                $filterInfo['tpq'] = 'Semua TPQ';
            }

            // Jenis Penerima Insentif wajib dipilih
            $guruQuery->where('JenisPenerimaInsentif', $jenisPenerimaInsentif);
            $filterInfo['jenis'] = $jenisPenerimaInsentif;

            $count = $guruQuery->countAllResults(false);

            if ($count === 0) {
                $message = 'Tidak ada data guru yang ditemukan untuk filter yang dipilih.';
                $message .= '<br><br><strong>Filter yang dipilih:</strong>';
                $message .= '<br>- TPQ: ' . $filterInfo['tpq'];
                $message .= '<br>- Jenis Penerima Insentif: ' . $filterInfo['jenis'];
                $message .= '<br><br><strong>Kemungkinan penyebab:</strong>';
                $message .= '<br>1. Belum ada guru yang sesuai dengan filter yang dipilih';
                $message .= '<br>2. Kolom "Penerima Insentif" di tabel belum diisi/dipilih untuk guru-guru tersebut';
                $message .= '<br><br><strong>Solusi:</strong>';
                $message .= '<br>- Pastikan di tabel "Pengajuan Insentif", kolom "Penerima Insentif" sudah dipilih untuk setiap guru';
                $message .= '<br>- Atau pilih filter lain yang sesuai dengan data yang tersedia';

                return $this->response->setJSON([
                    'success' => false,
                    'message' => $message,
                    'count' => 0
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => "Ditemukan {$count} guru untuk filter yang dipilih.",
                'count' => $count,
                'filter' => $filterInfo
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Guru: checkBulkInsentifData - Error: ' . $e->getMessage());
            log_message('error', 'Guru: checkBulkInsentifData - Stack trace: ' . $e->getTraceAsString());
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memvalidasi data: ' . $e->getMessage()
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Guru: checkBulkInsentifData - Fatal Error: ' . $e->getMessage());
            log_message('error', 'Guru: checkBulkInsentifData - Stack trace: ' . $e->getTraceAsString());
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan fatal: ' . $e->getMessage()
            ]);
        }
    }

    // Print Bulk Insentif - Generate PDF bulk untuk multiple guru
    public function printBulkInsentif()
    {
        try {
            // Hanya Admin, Operator, dan Sekretaris yang bisa akses
            if (!in_groups('Admin') && !in_groups('Operator') && !in_groups('Sekretaris')) {
                log_message('error', 'Guru: printBulkInsentif - Akses ditolak, bukan Admin, Operator, atau Sekretaris');
                return $this->response->setStatusCode(403)->setJSON([
                    'success' => false,
                    'message' => 'Akses ditolak'
                ]);
            }

            // Untuk Operator / Sekretaris, ambil TPQ dari session dan override filterTpq
            $isOperator = in_groups('Operator') || in_groups('Sekretaris');
            $operatorIdTpq = null;
            if ($isOperator) {
                $operatorIdTpq = session()->get('IdTpq');
                if (empty($operatorIdTpq)) {
                    log_message('error', 'Guru: printBulkInsentif - Operator tidak memiliki IdTpq di session');
                    return $this->response->setStatusCode(403)->setJSON([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses TPQ. Silakan hubungi administrator.'
                    ]);
                }
            }

            // Set memory limit dan timeout untuk bulk processing
            // Untuk 100+ guru, butuh waktu dan memory lebih besar
            ini_set('memory_limit', '2048M'); // 2GB memory
            ini_set('max_execution_time', '3600'); // 1 jam
            set_time_limit(3600); // 1 jam (3600 detik)
            mb_internal_encoding('UTF-8');

            // Disable output buffering
            if (ob_get_level()) {
                ob_end_clean();
            }

            // Ambil parameter
            $idList = (int) ($this->request->getGet('idList') ?? 0);
            $fileTypes = $this->request->getGet('fileTypes');
            $jenisPenerimaInsentif = $this->request->getGet('jenisPenerimaInsentif');
            $filterTpq = $this->request->getGet('filterTpq'); // Bisa array atau single value
            $singleZip = $this->request->getGet('singleZip'); // Opsi untuk semua guru dalam satu ZIP

            // Override filterTpq untuk Operator
            if ($isOperator) {
                $filterTpq = [$operatorIdTpq];
            }

            // Handle multiple TPQ filter
            $filterTpqArray = [];
            if (!empty($filterTpq)) {
                if (is_array($filterTpq)) {
                    $filterTpqArray = array_filter($filterTpq); // Remove empty values
                } else {
                    $filterTpqArray = [$filterTpq];
                }
            }

            if (empty($fileTypes)) {
                log_message('warning', 'Guru: printBulkInsentif - File types kosong');
                return $this->response->setStatusCode(400)->setJSON([
                    'success' => false,
                    'message' => 'Silakan pilih minimal satu file yang akan di print'
                ]);
            }

            $fileTypesArray = explode(',', $fileTypes);

            // Mode List Dinamis (khusus Admin dari halaman Peserta Insentif)
            if ($idList > 0) {
                if (!in_groups('Admin')) {
                    return $this->response->setStatusCode(403)->setJSON([
                        'success' => false,
                        'message' => 'Akses bulk print per list hanya untuk Admin.'
                    ]);
                }
                $resolved = $this->resolveBulkInsentifByList($idList, $filterTpqArray);
                if ($resolved === null || empty($resolved['listGuru'])) {
                    return $this->response->setStatusCode(404)->setJSON([
                        'success' => false,
                        'message' => 'Tidak ada peserta pada list yang sesuai dengan filter yang dipilih.'
                    ]);
                }
                log_message('info', "Guru: printBulkInsentif (idList={$idList}) - Memproses " . count($resolved['listGuru']) . " peserta");
                return $this->printBulkInsentifZip($resolved['listGuru'], $fileTypesArray, $filterTpqArray, $singleZip);
            }

            // Validasi: Jenis Penerima Insentif wajib dipilih (mode lama)
            if (empty($jenisPenerimaInsentif)) {
                log_message('warning', 'Guru: printBulkInsentif - Jenis Penerima Insentif tidak dipilih');
                return $this->response->setStatusCode(400)->setJSON([
                    'success' => false,
                    'message' => 'Jenis Penerima Insentif wajib dipilih'
                ]);
            }

            log_message('info', "Guru: printBulkInsentif - Request: fileTypes={$fileTypes}, jenisPenerimaInsentif={$jenisPenerimaInsentif}, singleZip={$singleZip}, filterTpq=" . json_encode($filterTpqArray));
            log_message('info', "Guru: printBulkInsentif - File types array: " . json_encode($fileTypesArray));

            // Ambil data guru berdasarkan filter
            $guruQuery = $this->DataModels->builder();

            if (!empty($filterTpqArray)) {
                if (count($filterTpqArray) === 1) {
                    $guruQuery->where('IdTpq', $filterTpqArray[0]);
                    log_message('info', "Guru: printBulkInsentif - Filter TPQ (single): {$filterTpqArray[0]}");
                } else {
                    $guruQuery->whereIn('IdTpq', $filterTpqArray);
                    log_message('info', "Guru: printBulkInsentif - Filter TPQ (multiple): " . json_encode($filterTpqArray));
                }
            }

            // Jenis Penerima Insentif wajib dipilih
            $guruQuery->where('JenisPenerimaInsentif', $jenisPenerimaInsentif);
            log_message('info', "Guru: printBulkInsentif - Filter Jenis Penerima Insentif: {$jenisPenerimaInsentif}");

            $listGuru = $guruQuery->get()->getResultArray();

            if (empty($listGuru)) {
                log_message('warning', 'Guru: printBulkInsentif - Tidak ada guru yang ditemukan');

                // Buat pesan error yang lebih detail
                $message = 'Tidak ada guru yang ditemukan berdasarkan filter yang dipilih.';
                $message .= '<br><br><strong>Filter yang dipilih:</strong>';

                if (!empty($filterTpqArray)) {
                    if (count($filterTpqArray) === 1) {
                        $tpqData = $this->tpqModel->GetData($filterTpqArray[0]);
                        $tpqName = !empty($tpqData) && !empty($tpqData[0])
                            ? $tpqData[0]['NamaTpq'] . ' - ' . ($tpqData[0]['KelurahanDesa'] ?? '-')
                            : 'TPQ yang dipilih';
                        $message .= '<br>- TPQ: ' . $tpqName;
                    } else {
                        $tpqNames = [];
                        foreach ($filterTpqArray as $tpqId) {
                            $tpqData = $this->tpqModel->GetData($tpqId);
                            if (!empty($tpqData) && !empty($tpqData[0])) {
                                $tpqNames[] = $tpqData[0]['NamaTpq'] . ' - ' . ($tpqData[0]['KelurahanDesa'] ?? '-');
                            }
                        }
                        $message .= '<br>- TPQ: ' . implode(', ', $tpqNames);
                    }
                } else {
                    $message .= '<br>- TPQ: Semua TPQ';
                }

                // Jenis Penerima Insentif wajib dipilih
                $message .= '<br>- Jenis Penerima Insentif: ' . $jenisPenerimaInsentif;

                $message .= '<br><br><strong>Kemungkinan penyebab:</strong>';
                $message .= '<br>1. Belum ada guru yang sesuai dengan filter yang dipilih';
                $message .= '<br>2. Kolom "Penerima Insentif" di tabel belum diisi/dipilih untuk guru-guru tersebut';
                $message .= '<br><br><strong>Solusi:</strong>';
                $message .= '<br>- Pastikan di tabel "Pengajuan Insentif", kolom "Penerima Insentif" sudah dipilih untuk setiap guru';
                $message .= '<br>- Atau pilih filter lain yang sesuai dengan data yang tersedia';

                return $this->response->setStatusCode(404)->setJSON([
                    'success' => false,
                    'message' => $message
                ]);
            }

            log_message('info', "Guru: printBulkInsentif - Memproses " . count($listGuru) . " guru");

            // Panggil method untuk generate dan zip
            // Pass array TPQ untuk handle multiple TPQ
            return $this->printBulkInsentifZip($listGuru, $fileTypesArray, $filterTpqArray, $singleZip);
        } catch (\Exception $e) {
            log_message('error', 'Guru: printBulkInsentif - Error: ' . $e->getMessage());
            log_message('error', 'Guru: printBulkInsentif - Stack trace: ' . $e->getTraceAsString());

            // Return JSON error untuk AJAX
            if ($this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $this->response->setStatusCode(500)->setJSON([
                    'success' => false,
                    'message' => 'Gagal membuat PDF bulk: ' . $e->getMessage()
                ]);
            }

            return redirect()->back()->with('error', 'Gagal membuat PDF bulk: ' . $e->getMessage());
        }
    }

    /**
     * Helper: Resolve peserta dari tbl_insentif_peserta untuk bulk print PDF/ZIP.
     */
    private function resolveBulkInsentifByList(int $idList, array $filterTpqArray): ?array
    {
        $listModel = new \App\Models\InsentifListModel();
        $list = $listModel->find($idList);
        if (!$list) {
            return null;
        }

        $listBerkasModel = new \App\Models\InsentifListBerkasModel();
        $pesertaModel    = new \App\Models\InsentifPesertaModel();

        $requiredBerkas = !empty($list['CekBerkas'])
            ? $listBerkasModel->getBerkasForList($idList)
            : [];

        $hydrated = $pesertaModel->getHydratedPesertaByList($idList, $requiredBerkas);

        $idKategoriStatus   = (string) ($this->request->getGet('idKategoriStatus') ?? '');
        $idKategoriPeran    = (string) ($this->request->getGet('idKategoriPeran') ?? '');
        $jenisPenerima      = trim((string) ($this->request->getGet('jenisPenerimaInsentif') ?? ''));
        $onlyCompleteBerkas = (string) ($this->request->getGet('onlyCompleteBerkas') ?? '0') === '1';

        $filteredGuru = [];
        foreach ($hydrated['rows'] as $row) {
            if (!empty($filterTpqArray) && !in_array((string) ($row['IdTpq'] ?? ''), $filterTpqArray, true)) {
                continue;
            }
            if ($idKategoriStatus !== '' && (string) ($row['IdKategoriStatus'] ?? '') !== $idKategoriStatus) {
                continue;
            }
            if ($idKategoriPeran !== '' && (string) ($row['IdKategoriPeran'] ?? '') !== $idKategoriPeran) {
                continue;
            }
            if ($jenisPenerima !== '' && strcasecmp((string) ($row['namaPeran'] ?? ''), $jenisPenerima) !== 0) {
                continue;
            }
            if ($onlyCompleteBerkas && !$row['isComplete']) {
                continue;
            }
            $guru = $row['guru'];
            if (!empty($row['namaPeran'])) {
                $guru['JenisPenerimaInsentif'] = $row['namaPeran'];
            }
            $filteredGuru[] = $guru;
        }

        return [
            'list'       => $list,
            'listGuru'   => $filteredGuru,
            'filterInfo' => [
                'list' => $list['NamaList'],
                'tpq'  => empty($filterTpqArray) ? 'Semua TPQ' : count($filterTpqArray) . ' TPQ',
            ],
        ];
    }

    /**
     * Print PDF bulk dengan metode zip (satu per satu lalu di-zip)
     * Jika multiple TPQ, buat ZIP terpisah per TPQ (kecuali jika singleZip = true)
     */
    private function printBulkInsentifZip($listGuru, $fileTypesArray, $filterTpqArray = [], $singleZip = false)
    {
        // Buat temporary directory
        $tempDir = sys_get_temp_dir() . '/insentif_bulk_' . uniqid();
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }

        $pdfFiles = [];
        $successCount = 0;
        $errorCount = 0;
        $errors = []; // Array untuk menyimpan error detail

        log_message('info', "Guru: printBulkInsentifZip - Temp directory: {$tempDir}");
        log_message('info', "Guru: printBulkInsentifZip - Total guru: " . count($listGuru));
        log_message('info', "Guru: printBulkInsentifZip - File types: " . json_encode($fileTypesArray));

        try {
            // Generate PDF satu per satu untuk setiap guru
            foreach ($listGuru as $index => $guru) {
                try {
                    log_message('info', "Guru: printBulkInsentifZip - Memproses guru " . ($index + 1) . " dari " . count($listGuru) . ": " . $guru['Nama'] . " (ID: " . $guru['IdGuru'] . ")");

                    // Generate PDF untuk setiap jenis file yang dipilih
                    $pdfsToMerge = [];
                    $pdfTypes = []; // Simpan jenis file untuk setiap PDF yang berhasil di-generate

                    foreach ($fileTypesArray as $fileType) {
                        try {
                            log_message('info', "Guru: printBulkInsentifZip - Generate {$fileType} untuk guru: {$guru['Nama']}");
                            $pdfContent = $this->generatePdfByType($guru, $fileType);
                            if ($pdfContent) {
                                $pdfsToMerge[] = $pdfContent;
                                $pdfTypes[] = $fileType; // Simpan jenis file
                                log_message('info', "Guru: printBulkInsentifZip - Berhasil generate {$fileType} untuk guru: {$guru['Nama']}");
                            } else {
                                log_message('warning', "Guru: printBulkInsentifZip - PDF content null untuk {$fileType}, guru: {$guru['Nama']}");
                            }
                        } catch (\Exception $e) {
                            $errorMsg = "Error generate {$fileType} untuk guru {$guru['Nama']} ({$guru['IdGuru']}): " . $e->getMessage();
                            $errors[] = $errorMsg;
                            log_message('error', "Guru: printBulkInsentifZip - {$errorMsg}");
                            log_message('error', "Guru: printBulkInsentifZip - Stack trace: " . $e->getTraceAsString());
                            // Continue dengan file lain
                        }
                    }

                    if (empty($pdfsToMerge)) {
                        $errorCount++;
                        $errorMsg = "Tidak ada PDF yang berhasil dibuat untuk guru: {$guru['Nama']} ({$guru['IdGuru']})";
                        $errors[] = $errorMsg;
                        log_message('warning', "Guru: printBulkInsentifZip - {$errorMsg}");
                        continue;
                    }

                    log_message('info', "Guru: printBulkInsentifZip - Berhasil generate " . count($pdfsToMerge) . " PDF untuk guru: {$guru['Nama']}");

                    // Merge PDF menjadi satu (jika FPDI tersedia)
                    $mergedPdf = $this->mergePdfs($pdfsToMerge);

                    $namaGuru = preg_replace('/[^a-zA-Z0-9_-]/', '_', str_replace(' ', '_', strtoupper($guru['Nama'])));

                    if ($mergedPdf && !empty($mergedPdf)) {
                        // Jika merge berhasil, simpan sebagai satu file
                        log_message('info', "Guru: printBulkInsentifZip - Berhasil merge PDF untuk guru: {$guru['Nama']}, size: " . strlen($mergedPdf) . " bytes");

                        $pdfFilename = $namaGuru . '_' . $guru['IdGuru'] . '.pdf';
                        $pdfPath = $tempDir . '/' . $pdfFilename;

                        file_put_contents($pdfPath, $mergedPdf);

                        $pdfFiles[] = [
                            'path' => $pdfPath,
                            'name' => $pdfFilename,
                            'IdTpq' => $guru['IdTpq'] // Simpan IdTpq untuk grouping
                        ];
                    } else {
                        // Jika merge tidak tersedia atau gagal, simpan sebagai file individual
                        log_message('info', "Guru: printBulkInsentifZip - FPDI tidak tersedia atau merge gagal, menyimpan file individual untuk guru: {$guru['Nama']}");

                        $fileTypeNames = [
                            'asn' => 'ASN',
                            'insentif' => 'Insentif',
                            'rekomendasi' => 'Rekomendasi',
                            'lampiran' => 'Lampiran'
                        ];

                        foreach ($pdfsToMerge as $pdfIndex => $pdfContent) {
                            // Ambil nama file type dari array $pdfTypes yang sesuai dengan index
                            $fileTypeName = 'File' . ($pdfIndex + 1);
                            if (isset($pdfTypes[$pdfIndex]) && isset($fileTypeNames[$pdfTypes[$pdfIndex]])) {
                                $fileTypeName = $fileTypeNames[$pdfTypes[$pdfIndex]];
                            }

                            $pdfFilename = $namaGuru . '_' . $guru['IdGuru'] . '_' . $fileTypeName . '.pdf';
                            $pdfPath = $tempDir . '/' . $pdfFilename;

                            file_put_contents($pdfPath, $pdfContent);

                            $pdfFiles[] = [
                                'path' => $pdfPath,
                                'name' => $pdfFilename,
                                'IdTpq' => $guru['IdTpq'] // Simpan IdTpq untuk grouping
                            ];
                        }
                    }

                    $successCount++;

                    // Free memory
                    unset($mergedPdf, $pdfsToMerge);

                    // Garbage collection setiap 10 guru untuk mencegah memory leak
                    if ($successCount % 10 === 0) {
                        gc_collect_cycles();
                        log_message('info', "Guru: printBulkInsentifZip - Progress: {$successCount} dari " . count($listGuru) . " guru berhasil diproses");
                    }
                } catch (\Exception $e) {
                    $errorCount++;
                    log_message('error', "Guru: printBulkInsentifZip - Error untuk guru {$guru['IdGuru']}: " . $e->getMessage());
                    continue;
                }
            }

            // Final garbage collection
            gc_collect_cycles();

            if (empty($pdfFiles)) {
                throw new \Exception('Tidak ada PDF yang berhasil dibuat');
            }

            log_message('info', "Guru: printBulkInsentifZip - Berhasil membuat {$successCount} PDF, {$errorCount} error");

            // Buat ZIP file berdasarkan opsi singleZip
            $foldersPerTpq = []; // Untuk cleanup nanti
            try {
                // Jika singleZip = true, semua guru dalam satu ZIP tanpa grouping per TPQ
                if ($singleZip) {
                    log_message('info', "Guru: printBulkInsentifZip - Opsi Single ZIP dipilih, semua guru dalam satu ZIP");
                    $zipFilename = $this->createZipFromPdfsInsentif($pdfFiles, null, $tempDir, 'Pengajuan_Insentif_Semua_Guru');
                } else {
                    // Group PDF files berdasarkan TPQ
                    $pdfFilesByTpq = [];
                    foreach ($pdfFiles as $pdfFile) {
                        $idTpq = $pdfFile['IdTpq'] ?? null;
                        if (!isset($pdfFilesByTpq[$idTpq])) {
                            $pdfFilesByTpq[$idTpq] = [];
                        }
                        $pdfFilesByTpq[$idTpq][] = $pdfFile;
                    }

                    log_message('info', "Guru: printBulkInsentifZip - PDF files grouped by TPQ: " . count($pdfFilesByTpq) . " TPQ");

                    // Jika multiple TPQ, buat folder per TPQ lalu zip semua folder
                    if (count($pdfFilesByTpq) > 1 || (count($filterTpqArray) > 1)) {
                    // Buat folder untuk setiap TPQ dan pindahkan PDF files ke folder tersebut
                    foreach ($pdfFilesByTpq as $idTpq => $files) {
                        // Ambil nama TPQ
                        $tpqData = $this->tpqModel->GetData($idTpq);
                        $namaTpq = 'TPQ_' . $idTpq;
                        $kelurahanDesa = '';
                        if (!empty($tpqData) && !empty($tpqData[0])) {
                            $namaTpq = preg_replace('/[^a-zA-Z0-9_-]/', '_', $tpqData[0]['NamaTpq']);
                            $kelurahanDesa = !empty($tpqData[0]['KelurahanDesa'])
                                ? preg_replace('/[^a-zA-Z0-9_-]/', '_', $tpqData[0]['KelurahanDesa'])
                                : '';
                        }

                        // Buat nama folder
                        $folderName = $namaTpq;
                        if (!empty($kelurahanDesa)) {
                            $folderName .= '_' . $kelurahanDesa;
                        }

                        // Buat folder di tempDir
                        $tpqFolder = $tempDir . '/' . $folderName;
                        if (!is_dir($tpqFolder)) {
                            @mkdir($tpqFolder, 0755, true);
                        }

                        // Pindahkan PDF files ke folder TPQ
                        foreach ($files as $pdfFile) {
                            if (file_exists($pdfFile['path'])) {
                                $newPath = $tpqFolder . '/' . $pdfFile['name'];
                                @rename($pdfFile['path'], $newPath);
                                // Update path di array untuk cleanup nanti
                                $pdfFile['path'] = $newPath;
                            }
                        }

                        $foldersPerTpq[] = $tpqFolder;
                        log_message('info', "Guru: printBulkInsentifZip - Created folder for TPQ {$idTpq}: {$folderName}");
                    }

                        // Buat ZIP utama yang berisi semua folder per TPQ
                        $mainZipFilename = $this->createMainZipFromTpqFolders($foldersPerTpq, $tempDir);
                        $zipFilename = $mainZipFilename;
                    } else {
                        // Single TPQ, buat ZIP langsung
                        $idTpq = !empty($filterTpqArray) && count($filterTpqArray) === 1 ? $filterTpqArray[0] : (key($pdfFilesByTpq) ?? null);
                        $zipFilename = $this->createZipFromPdfsInsentif($pdfFiles, $idTpq, $tempDir);
                    }
                }

                $zipFileSize = filesize($zipFilename);
                $zipBasename = basename($zipFilename);
                log_message('info', "Guru: printBulkInsentifZip - Final ZIP file created: {$zipFilename}");
                log_message('info', "Guru: printBulkInsentifZip - ZIP basename: {$zipBasename}");
                log_message('info', "Guru: printBulkInsentifZip - ZIP file size: {$zipFileSize} bytes");
            } catch (\Exception $zipError) {
                log_message('error', "Guru: printBulkInsentifZip - Error creating ZIP: " . $zipError->getMessage());
                log_message('error', "Guru: printBulkInsentifZip - ZIP error stack: " . $zipError->getTraceAsString());
                throw $zipError;
            }

            // Cleanup temporary PDF files (setelah ZIP dibuat)
            // PDF files akan dihapus setelah ZIP dibuat, tidak perlu dihapus sekarang
            // karena masih diperlukan untuk ZIP per TPQ

            // Output ZIP file
            if (file_exists($zipFilename)) {
                $fileSize = filesize($zipFilename);
                $downloadFilename = basename($zipFilename);

                log_message('info', "Guru: printBulkInsentifZip - ZIP file exists: {$zipFilename}");
                log_message('info', "Guru: printBulkInsentifZip - Download filename: {$downloadFilename}");
                log_message('info', "Guru: printBulkInsentifZip - File size: {$fileSize} bytes");

                if ($fileSize === 0) {
                    log_message('error', "Guru: printBulkInsentifZip - ZIP file kosong!");
                    throw new \Exception('File ZIP kosong. Silakan cek log untuk detail error.');
                }

                if (ob_get_level()) {
                    ob_end_clean();
                }

                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $downloadFilename . '"');
                header('Content-Length: ' . $fileSize);
                header('Cache-Control: private, max-age=0, must-revalidate');
                header('Pragma: public');
                header('X-Content-Type-Options: nosniff');

                log_message('info', "Guru: printBulkInsentifZip - Sending ZIP file to client: {$downloadFilename}");
                readfile($zipFilename);
                log_message('info', "Guru: printBulkInsentifZip - ZIP file sent successfully");

                // Cleanup ZIP file dan temporary files
                register_shutdown_function(function () use ($zipFilename, $tempDir, $pdfFiles, $foldersPerTpq) {
                    sleep(2);
                    if (file_exists($zipFilename)) {
                        @unlink($zipFilename);
                    }
                    // Cleanup folders per TPQ (jika multiple)
                    foreach ($foldersPerTpq as $folderPerTpq) {
                        if (is_dir($folderPerTpq)) {
                            $this->deleteDirectory($folderPerTpq);
                        }
                    }
                    // Cleanup temporary PDF files (jika masih ada di root tempDir)
                    foreach ($pdfFiles as $pdfFile) {
                        if (file_exists($pdfFile['path'])) {
                            @unlink($pdfFile['path']);
                        }
                    }
                    if (is_dir($tempDir)) {
                        $this->deleteDirectory($tempDir);
                    }
                });

                exit();
            } else {
                throw new \Exception('Gagal membuat file ZIP');
            }
        } catch (\Exception $e) {
            // Cleanup on error
            foreach ($pdfFiles as $pdfFile) {
                if (file_exists($pdfFile['path'])) {
                    @unlink($pdfFile['path']);
                }
            }
            if (is_dir($tempDir)) {
                $this->deleteDirectory($tempDir);
            }
            throw $e;
        }
    }

    /**
     * Helper: Resolusi & simpan signature QR Surat Rekomendasi per Tahun Usulan + Profil Surat
     * tanpa mengubah token lama (2025) yang memiliki IdTahunAjaran kosong.
     */
    private function resolveSuratRekomendasiSignature(array $guru, array $suratCfg): ?array
    {
        if (empty($guru['IdGuru'])) {
            return null;
        }

        $tahunUsulan = trim((string) ($suratCfg['tahun_usulan'] ?? date('Y')));
        $presetId    = trim((string) ($suratCfg['preset_id'] ?? 'default'));
        $scopeKey    = substr($tahunUsulan . ':' . $presetId, 0, 50);

        $metaPayload = json_encode([
            'signer_role'    => 'Ketua FKPQ',
            'preset_id'      => $presetId,
            'nama_preset'    => (string) ($suratCfg['nama_preset'] ?? ''),
            'nomor_surat'    => (string) ($suratCfg['nomor_surat'] ?? ''),
            'perihal'        => (string) ($suratCfg['perihal'] ?? 'Rekomendasi Guru TPQ'),
            'tahun_usulan'   => $tahunUsulan,
            'program_usulan' => (string) ($suratCfg['program_usulan'] ?? ''),
            'tujuan_jabatan' => (string) ($suratCfg['tujuan_jabatan'] ?? ''),
            'tujuan_cq'      => (string) ($suratCfg['tujuan_cq'] ?? ''),
            'tujuan_wilayah' => (string) ($suratCfg['tujuan_wilayah'] ?? ''),
            'tempat_surat'   => (string) ($suratCfg['tempat_surat'] ?? ''),
            'tanggal_surat'  => (string) ($suratCfg['tanggal_surat_formatted'] ?? ''),
            'jabatan_ttd'    => (string) ($suratCfg['jabatan_ttd'] ?? 'Ketua FKPQ'),
            'nama_ttd'       => (string) ($suratCfg['nama_ttd'] ?? ''),
        ], JSON_UNESCAPED_UNICODE);

        $tanggalTtd = (!empty($suratCfg['raw_date']) ? $suratCfg['raw_date'] : date('Y-m-d')) . ' ' . date('H:i:s');

        $existing = $this->signatureModel->where([
            'IdGuru'         => $guru['IdGuru'],
            'JenisDokumen'   => 'Surat Rekomendasi',
            'IdTahunAjaran'  => $scopeKey,
            'StatusValidasi' => 'Valid',
        ])->first();

        if ($existing) {
            if (!empty($existing['QrCode']) && !is_file(FCPATH . 'uploads/qr/' . $existing['QrCode'])) {
                helper('signature');
                generateSignatureQRCode($existing['Token']);
            }
            if ((string) ($existing['SignatureData'] ?? '') !== $metaPayload) {
                $this->signatureModel->update($existing['Id'], [
                    'SignatureData' => $metaPayload,
                    'IdTpq'         => $guru['IdTpq'] ?? ($existing['IdTpq'] ?? null),
                ]);
                $existing = $this->signatureModel->find($existing['Id']);
            }
            return $existing;
        }

        helper('signature');
        $token = generateUniqueSignatureToken($this->signatureModel);
        $qrCodeData = generateSignatureQRCode($token);
        if (!$qrCodeData) {
            return null;
        }

        $signatureId = $this->signatureModel->insert([
            'Token'          => $token,
            'IdGuru'         => $guru['IdGuru'],
            'IdTpq'          => $guru['IdTpq'] ?? null,
            'IdTahunAjaran'  => $scopeKey,
            'JenisDokumen'   => 'Surat Rekomendasi',
            'SignatureData'  => $metaPayload,
            'QrCode'         => $qrCodeData['filename'],
            'StatusValidasi' => 'Valid',
            'TanggalTtd'     => $tanggalTtd,
        ]);

        return $signatureId ? $this->signatureModel->find($signatureId) : null;
    }

    /**
     * Helper: Resolusi pengaturan dinamis Surat Rekomendasi & Surat Pernyataan Insentif
     */
    private function resolveActiveSuratConfig(?array $fkpqRow = null): array
    {
        if ($fkpqRow === null) {
            $fkpqData = $this->fkpqModel->GetData();
            if (!empty($fkpqData) && !empty($fkpqData[0])) {
                $fkpqRow = $fkpqData[0];
            }
        }
        $presetId = trim((string) ($this->request->getGet('preset') ?? ''));
        $idList   = (int) ($this->request->getGet('idList') ?? 0);

        return (new \App\Libraries\InsentifSuratConfig())->resolveForPrint(
            $presetId !== '' ? $presetId : null,
            $idList > 0 ? $idList : null,
            $fkpqRow
        );
    }

    /**
     * Generate PDF berdasarkan jenis file
     */
    private function generatePdfByType($guru, $fileType)
    {
        helper('nilai');

        $html = '';
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isFontSubsettingEnabled', true);
        $options->set('defaultMediaType', 'print');
        $options->set('isJavascriptEnabled', false);

        $suratCfg = $this->resolveActiveSuratConfig();

        switch ($fileType) {
            case 'asn':
                $tanggalSurat = $suratCfg['tanggal_surat_formatted'];
                $tanggalLahirFormatted = !empty($guru['TanggalLahir']) ? formatTanggalIndonesia($guru['TanggalLahir'], 'd F Y') : '';
                $data = [
                    'guru' => $guru,
                    'tanggalSurat' => $tanggalSurat,
                    'tanggalLahirFormatted' => $tanggalLahirFormatted,
                    'alamatLengkap' => $guru['Alamat'] . ', RT ' . $guru['Rt'] . ' / RW ' . $guru['Rw'] . ', ' . $guru['KelurahanDesa'],
                    'suratCfg' => $suratCfg,
                ];
                $html = view('backend/guru/pdf/suratPernyataanAsn', $data);
                break;

            case 'insentif':
                $tanggalSurat = $suratCfg['tanggal_surat_formatted'];
                $tanggalLahirFormatted = !empty($guru['TanggalLahir']) ? formatTanggalIndonesia($guru['TanggalLahir'], 'd F Y') : '';
                $data = [
                    'guru' => $guru,
                    'tanggalSurat' => $tanggalSurat,
                    'tanggalLahirFormatted' => $tanggalLahirFormatted,
                    'alamatLengkap' => $guru['Alamat'] . ', RT ' . $guru['Rt'] . ' / RW ' . $guru['Rw'] . ', ' . $guru['KelurahanDesa'],
                    'suratCfg' => $suratCfg,
                ];
                $html = view('backend/guru/pdf/suratPernyataanInsentif', $data);
                break;

            case 'rekomendasi':
                // Validasi: hanya untuk Guru Ngaji
                if (($guru['JenisPenerimaInsentif'] ?? '') !== 'Guru Ngaji') {
                    return null;
                }

                $fkpqData = $this->fkpqModel->GetData();
                $fkpqRow = null;
                if (!empty($fkpqData) && !empty($fkpqData[0])) {
                    $fkpqRow = $fkpqData[0];
                }

                $suratCfgRekom = $this->resolveActiveSuratConfig($fkpqRow);
                $signatureKetuaFkpq = $this->resolveSuratRekomendasiSignature($guru, $suratCfgRekom);
                $tanggalSurat = $suratCfgRekom['tanggal_surat_formatted'];
                $data = [
                    'guru' => $guru,
                    'tanggalSurat' => $tanggalSurat,
                    'alamatLengkap' => $guru['Alamat'] . ', RT ' . $guru['Rt'] . ' / RW ' . $guru['Rw'] . ', ' . $guru['KelurahanDesa'],
                    'fkpqData' => $fkpqRow,
                    'signatureKetuaFkpq' => $signatureKetuaFkpq,
                    'suratCfg' => $suratCfgRekom,
                ];
                $html = view('backend/guru/pdf/suratRekomendasi', $data);
                break;

            case 'lampiran':
                $pdfData = $this->buildLampiranPdfData($guru);
                if (empty($pdfData['printItems'])) {
                    return null;
                }
                $html = view('backend/guru/pdf/lampiran', $pdfData);
                break;

            default:
                return null;
        }

        if (empty($html)) {
            return null;
        }

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Merge multiple PDFs menjadi satu
     * Menggunakan setasign/fpdi jika tersedia
     * Return null jika FPDI tidak tersedia (tidak throw error)
     */
    private function mergePdfs($pdfContents)
    {
        log_message('info', "Guru: mergePdfs - Mulai merge " . count($pdfContents) . " PDF files");

        // Cek apakah FPDI tersedia
        // FPDI membutuhkan FPDF untuk berfungsi
        $fpdiClass = '\setasign\Fpdi\Fpdi';
        $fpdiAvailable = class_exists($fpdiClass);

        if ($fpdiAvailable) {
            try {
                // Coba instansiasi FPDI - ini akan trigger error jika FPDF tidak tersedia
                // Kita catch error ini dan return null
                $pdf = new $fpdiClass();

                // Simpan setiap PDF ke temporary file untuk FPDI
                $tempFiles = [];
                $totalPages = 0;

                foreach ($pdfContents as $index => $pdfContent) {
                    if (empty($pdfContent)) {
                        log_message('warning', "Guru: mergePdfs - PDF content kosong untuk index {$index}");
                        continue;
                    }

                    $tempFile = sys_get_temp_dir() . '/pdf_temp_' . uniqid() . '_' . $index . '.pdf';
                    $writeResult = file_put_contents($tempFile, $pdfContent);

                    if ($writeResult === false) {
                        log_message('error', "Guru: mergePdfs - Gagal menulis temp file untuk index {$index}");
                        continue;
                    }

                    $tempFiles[] = $tempFile;

                    try {
                        $pageCount = $pdf->setSourceFile($tempFile);
                        log_message('info', "Guru: mergePdfs - PDF {$index} memiliki {$pageCount} halaman");
                        $totalPages += $pageCount;

                        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                            $templateId = $pdf->importPage($pageNo);
                            $size = $pdf->getTemplateSize($templateId);
                            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                            $pdf->useTemplate($templateId);
                        }
                    } catch (\Exception $e) {
                        log_message('warning', "Guru: mergePdfs - Error import PDF {$index}: " . $e->getMessage());
                        // Continue dengan PDF berikutnya
                    }
                }

                if ($totalPages === 0) {
                    log_message('warning', 'Guru: mergePdfs - Tidak ada halaman yang berhasil di-import, return null');
                    // Cleanup temp files
                    foreach ($tempFiles as $tempFile) {
                        if (file_exists($tempFile)) {
                            @unlink($tempFile);
                        }
                    }
                    return null;
                }

                log_message('info', "Guru: mergePdfs - Total halaman: {$totalPages}");

                $mergedContent = $pdf->Output('S');

                if (empty($mergedContent)) {
                    log_message('warning', 'Guru: mergePdfs - Merged content kosong, return null');
                    // Cleanup temp files
                    foreach ($tempFiles as $tempFile) {
                        if (file_exists($tempFile)) {
                            @unlink($tempFile);
                        }
                    }
                    return null;
                }

                log_message('info', "Guru: mergePdfs - Berhasil merge, size: " . strlen($mergedContent) . " bytes");

                // Cleanup temp files
                foreach ($tempFiles as $tempFile) {
                    if (file_exists($tempFile)) {
                        @unlink($tempFile);
                    }
                }

                return $mergedContent;
            } catch (\Error $e) {
                // Catch Error (bukan Exception) untuk menangani "Class not found"
                $errorMessage = $e->getMessage();
                log_message('warning', 'Guru: mergePdfs - Error menggunakan FPDI: ' . $errorMessage . ', return null');

                // Jika error adalah "Class FPDF not found", log pesan yang lebih jelas
                if (strpos($errorMessage, 'FPDF') !== false || strpos($errorMessage, 'FpdfTpl') !== false) {
                    log_message('warning', 'Guru: mergePdfs - Library FPDF tidak tersedia (diperlukan oleh FPDI), akan menyimpan file individual');
                }

                // Cleanup temp files jika ada
                if (isset($tempFiles)) {
                    foreach ($tempFiles as $tempFile) {
                        if (file_exists($tempFile)) {
                            @unlink($tempFile);
                        }
                    }
                }

                return null; // Return null instead of throwing exception
            } catch (\Exception $e) {
                log_message('warning', 'Guru: mergePdfs - Error menggunakan FPDI: ' . $e->getMessage() . ', return null');
                log_message('warning', 'Guru: mergePdfs - Stack trace: ' . $e->getTraceAsString());

                // Cleanup temp files jika ada
                if (isset($tempFiles)) {
                    foreach ($tempFiles as $tempFile) {
                        if (file_exists($tempFile)) {
                            @unlink($tempFile);
                        }
                    }
                }

                return null; // Return null instead of throwing exception
            }
        } else {
            // Jika FPDI tidak tersedia, return null (tidak throw error)
            log_message('info', 'Guru: mergePdfs - Library FPDI tidak tersedia, akan menyimpan file individual');
            return null;
        }
    }

    /**
     * Buat ZIP utama yang berisi multiple folder per TPQ
     */
    private function createMainZipFromTpqFolders($folders, $tempDir)
    {
        $zipName = 'Pengajuan_Insentif_MultipleTPQ_' . date('Y-m-d') . '.zip';
        $zipFilename = $tempDir . '/' . $zipName;

        if (!class_exists('ZipArchive')) {
            throw new \Exception('Extension ZipArchive tidak tersedia di server');
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipFilename, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
            throw new \Exception('Tidak dapat membuat file ZIP utama');
        }

        // Tambahkan semua file dari setiap folder ke ZIP
        foreach ($folders as $folder) {
            if (is_dir($folder)) {
                $folderName = basename($folder);
                $folderPath = realpath($folder);

                // Iterate semua file di folder
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($folderPath, \RecursiveDirectoryIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::LEAVES_ONLY
                );

                foreach ($iterator as $file) {
                    if ($file->isFile()) {
                        $filePath = $file->getRealPath();
                        // Dapatkan relative path dari folder root
                        $relativePath = $folderName . '/' . str_replace($folderPath . DIRECTORY_SEPARATOR, '', $filePath);
                        $relativePath = str_replace('\\', '/', $relativePath); // Normalize path separator
                        $zip->addFile($filePath, $relativePath);
                    }
                }
            }
        }

        $zip->close();

        log_message('info', "Guru: createMainZipFromTpqFolders - Main ZIP created: {$zipFilename}");
        return $zipFilename;
    }

    /**
     * Buat ZIP file dari array PDF files
     */
    private function createZipFromPdfsInsentif($pdfFiles, $filterTpq, $tempDir, $customPrefix = null)
    {
        // Inisialisasi variabel di luar blok if/else
        $namaTpq = 'SemuaTPQ';
        $kelurahanDesa = '';

        // Jika ada custom prefix, gunakan itu
        if (!empty($customPrefix)) {
            $zipName = $customPrefix . '_' . date('Y-m-d') . '.zip';
            $namaTpq = $customPrefix; // Set untuk logging
        } else {
            // Ambil nama TPQ dan Kelurahan/Desa jika filter ada
            if (!empty($filterTpq)) {
                $tpqData = $this->tpqModel->GetData($filterTpq);
                if (!empty($tpqData) && !empty($tpqData[0])) {
                    $namaTpq = preg_replace('/[^a-zA-Z0-9_-]/', '_', $tpqData[0]['NamaTpq']);
                    $kelurahanDesa = !empty($tpqData[0]['KelurahanDesa'])
                        ? preg_replace('/[^a-zA-Z0-9_-]/', '_', $tpqData[0]['KelurahanDesa'])
                        : '';
                }
            }

            // Buat nama file dengan format: Pengajuan_Insentif_NamaTPQ_KelurahanDesa_Tanggal.zip
            $zipName = 'Pengajuan_Insentif_' . $namaTpq;
            if (!empty($kelurahanDesa)) {
                $zipName .= '_' . $kelurahanDesa;
            }
            $zipName .= '_' . date('Y-m-d') . '.zip';
        }

        $zipFilename = $tempDir . '/' . $zipName;

        log_message('info', "Guru: createZipFromPdfsInsentif - Nama TPQ: {$namaTpq}");
        log_message('info', "Guru: createZipFromPdfsInsentif - Kelurahan/Desa: {$kelurahanDesa}");
        log_message('info', "Guru: createZipFromPdfsInsentif - ZIP name: {$zipName}");
        log_message('info', "Guru: createZipFromPdfsInsentif - Full path: {$zipFilename}");

        if (!class_exists('ZipArchive')) {
            throw new \Exception('Extension ZipArchive tidak tersedia di server');
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipFilename, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
            throw new \Exception('Tidak dapat membuat file ZIP');
        }

        foreach ($pdfFiles as $pdfFile) {
            if (file_exists($pdfFile['path'])) {
                $zip->addFile($pdfFile['path'], $pdfFile['name']);
            }
        }

        $zip->close();

        log_message('info', "Guru: createZipFromPdfsInsentif - ZIP file created: {$zipFilename}");
        log_message('info', "Guru: createZipFromPdfsInsentif - ZIP filename (basename): " . basename($zipFilename));

        return $zipFilename;
    }

    /**
     * Hapus directory secara recursive
     */
    private function deleteDirectory($dir)
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), array('.', '..'));
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    private function buildAllDocsFilename(array $guru): string
    {
        $name = strtoupper(trim($guru['Nama'] ?? 'guru'));
        $name = preg_replace('/[^A-Z0-9]+/', '_', $name);
        $name = preg_replace('/_+/', '_', $name);
        $name = trim($name, '_');

        $idGuru = $guru['IdGuru'] ?? 'unknown';

        return $name . '_' . $idGuru;
    }

    // Halaman Statistik Presensi dengan Peta Lokasi
    public function statistikPresensi()
    {
        // Access control - only Admin, Operator, Guru, Sekretaris
        if (!in_groups(['Admin', 'Operator', 'Guru', 'Sekretaris'])) {
            return redirect()->to(base_url('backend/dashboard'))->with('error', 'Anda tidak memiliki akses ke halaman ini');
        }

        // Load models
        $kegiatanModel = new \App\Models\KegiatanAbsensiModel();
        $absensiModel = new \App\Models\AbsensiGuruModel();
        
        $isAdmin = in_groups('Admin');
        $sessionIdTpq = session()->get('IdTpq');

        // Get filter parameters
        $filterTanggalDari = $this->request->getGet('tanggal_dari');
        $filterTanggalSampai = $this->request->getGet('tanggal_sampai');
        $filterKegiatan = $this->request->getGet('kegiatan');
        $filterTpq = $this->request->getGet('tpq');
        $filterPeriode = $this->request->getGet('periode') ?? 'bulanan'; // harian, mingguan, bulanan, semester, tahunan
        $filterTipeKegiatan = $this->request->getGet('tipe_kegiatan'); // sekali, harian, mingguan, bulanan, tahunan
        $filterLingkup = $this->request->getGet('lingkup'); // Umum atau TPQ


        // Set default date range based on periode filter
        if (!$filterTanggalDari || !$filterTanggalSampai) {
            $today = date('Y-m-d');
            switch ($filterPeriode) {
                case 'harian':
                    $filterTanggalDari = $filterTanggalDari ?: date('Y-m-d', strtotime('-7 days'));
                    $filterTanggalSampai = $filterTanggalSampai ?: $today;
                    break;
                case 'mingguan':
                    $filterTanggalDari = $filterTanggalDari ?: date('Y-m-d', strtotime('-4 weeks'));
                    $filterTanggalSampai = $filterTanggalSampai ?: $today;
                    break;
                case 'semester':
                    $month = (int)date('m');
                    if ($month >= 7) {
                        $filterTanggalDari = $filterTanggalDari ?: date('Y-07-01');
                        $filterTanggalSampai = $filterTanggalSampai ?: date('Y-12-31');
                    } else {
                        $filterTanggalDari = $filterTanggalDari ?: date('Y-01-01');
                        $filterTanggalSampai = $filterTanggalSampai ?: date('Y-06-30');
                    }
                    break;
                case 'tahunan':
                    $month = (int)date('m');
                    if ($month >= 7) {
                        $filterTanggalDari = $filterTanggalDari ?: date('Y-07-01');
                        $filterTanggalSampai = $filterTanggalSampai ?: date('Y-06-30', strtotime('+1 year'));
                    } else {
                        $filterTanggalDari = $filterTanggalDari ?: date('Y-07-01', strtotime('-1 year'));
                        $filterTanggalSampai = $filterTanggalSampai ?: date('Y-06-30');
                    }
                    break;
                case 'bulanan':
                default:
                    $filterTanggalDari = $filterTanggalDari ?: date('Y-m-01');
                    $filterTanggalSampai = $filterTanggalSampai ?: date('Y-m-t');
                    break;
            }
        }

        // Get list of kegiatan for dropdown - filtered by TPQ for Operator/Guru
        $kegiatanBuilder = $kegiatanModel->builder();
        if (!$isAdmin) {
            $kegiatanBuilder->where('(IdTpq = ' . $sessionIdTpq . ' OR IdTpq IS NULL OR IdTpq = "")');
        }
        if ($filterTipeKegiatan) {
            $kegiatanBuilder->where('JenisJadwal', $filterTipeKegiatan);
        }
        // Apply Lingkup filter
        if ($filterLingkup == 'Umum') {
            $kegiatanBuilder->where('Lingkup', 'Umum');
        } elseif ($filterLingkup == 'TPQ') {
            $kegiatanBuilder->where('Lingkup', 'TPQ');
            if (!$isAdmin && $sessionIdTpq) {
                $kegiatanBuilder->where('IdTpq', $sessionIdTpq);
            }
        }
        $kegiatanList = $kegiatanBuilder->orderBy('Tanggal', 'DESC')->get()->getResultArray();

        // Get list of kegiatan rutin (non-sekali) for separate dropdown
        $kegiatanRutinBuilder = $kegiatanModel->builder();
        if (!$isAdmin) {
            $kegiatanRutinBuilder->where('(IdTpq = ' . $sessionIdTpq . ' OR IdTpq IS NULL OR IdTpq = "")');
        }
        $kegiatanRutinBuilder->where('JenisJadwal !=', 'sekali');
        $kegiatanRutinList = $kegiatanRutinBuilder->orderBy('NamaKegiatan', 'ASC')->get()->getResultArray();


        // Get list of TPQ for dropdown (Admin only)
        $tpqList = [];
        if ($isAdmin) {
            $tpqList = $this->tpqModel->orderBy('NamaTpq', 'ASC')->findAll();
        }

        // Initialize data
        $locationData = [];
        $stats = [
            'total' => 0,
            'hadir' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alfa' => 0
        ];
        $selectedKegiatan = null;
        $trendData = [];
        $perKegiatanStats = [];
        $guruRanking = [];
        $summaryStats = [
            'totalHariEfektif' => 0,
            'rataRataKehadiran' => 0,
            'totalKegiatan' => 0
        ];

        // --- AGGREGATED STATISTICS FOR ROUTINE ATTENDANCE ---
        $allAttendanceBuilder = $absensiModel->db->table('tbl_absensi_guru');
        $allAttendanceBuilder->select('tbl_absensi_guru.*, tbl_guru.Nama as NamaGuru, tbl_guru.IdTpq as GuruIdTpq, tbl_guru.NoHp, tbl_tpq.NamaTpq, tbl_kegiatan_absensi.NamaKegiatan, tbl_kegiatan_absensi.JenisJadwal');
        $allAttendanceBuilder->join('tbl_guru', 'CONVERT(tbl_guru.IdGuru USING utf8) = CONVERT(tbl_absensi_guru.IdGuru USING utf8)');
        $allAttendanceBuilder->join('tbl_tpq', 'tbl_tpq.IdTpq = tbl_guru.IdTpq', 'left');
        $allAttendanceBuilder->join('tbl_kegiatan_absensi', 'tbl_kegiatan_absensi.Id = tbl_absensi_guru.IdKegiatan', 'left');

        // Apply TPQ filter
        if ($isAdmin && $filterTpq) {
            $allAttendanceBuilder->where('tbl_guru.IdTpq', $filterTpq);
        } elseif (!$isAdmin && $sessionIdTpq) {
            $allAttendanceBuilder->where('tbl_guru.IdTpq', $sessionIdTpq);
        }

        // Apply date filter - use TanggalOccurrence instead of WaktuAbsen to include Alfa records
        if ($filterTanggalDari && $filterTanggalSampai) {
            $allAttendanceBuilder->where('DATE(tbl_absensi_guru.TanggalOccurrence) >=', $filterTanggalDari);
            $allAttendanceBuilder->where('DATE(tbl_absensi_guru.TanggalOccurrence) <=', $filterTanggalSampai);
        }


        // Apply tipe kegiatan filter
        if ($filterTipeKegiatan) {
            $allAttendanceBuilder->where('tbl_kegiatan_absensi.JenisJadwal', $filterTipeKegiatan);
        }

        // Apply lingkup filter
        if ($filterLingkup == 'Umum') {
            $allAttendanceBuilder->where('tbl_kegiatan_absensi.Lingkup', 'Umum');
        } elseif ($filterLingkup == 'TPQ') {
            $allAttendanceBuilder->where('tbl_kegiatan_absensi.Lingkup', 'TPQ');
        }

        // Apply specific kegiatan filter
        if ($filterKegiatan) {
            $allAttendanceBuilder->where('tbl_absensi_guru.IdKegiatan', $filterKegiatan);
            $selectedKegiatan = $kegiatanModel->find($filterKegiatan);
        }


        $allAttendanceBuilder->orderBy('tbl_absensi_guru.WaktuAbsen', 'ASC');
        $allAttendanceRecords = $allAttendanceBuilder->get()->getResult();

        // Process all attendance data
        $trendByDate = [];
        $statsByKegiatan = [];
        $statsByGuru = [];
        $uniqueDates = [];

        foreach ($allAttendanceRecords as $record) {
            $stats['total']++;
            // Use TanggalOccurrence for date key (WaktuAbsen may be NULL for Alfa)
            $dateKey = date('Y-m-d', strtotime($record->TanggalOccurrence ?? $record->WaktuAbsen));
            $uniqueDates[$dateKey] = true;


            // Count by status
            if ($record->StatusKehadiran == 'Hadir') {
                $stats['hadir']++;
            } elseif ($record->StatusKehadiran == 'Izin') {
                $stats['izin']++;
            } elseif ($record->StatusKehadiran == 'Sakit') {
                $stats['sakit']++;
            } else {
                $stats['alfa']++;
            }

            // Collect location data
            if ($record->StatusKehadiran != 'Alfa' && !empty($record->Latitude) && !empty($record->Longitude)) {
                $locationData[] = [
                    'lat' => floatval($record->Latitude),
                    'lng' => floatval($record->Longitude),
                    'nama' => formatNamaGuru($record->NamaGuru),
                    'status' => $record->StatusKehadiran,
                    'waktu' => date('d/m/Y H:i', strtotime($record->WaktuAbsen ?? 'now')),
                    'tpq' => toTitleCase($record->NamaTpq ?? '-'),
                    'keterangan' => $record->Keterangan ?? ''
                ];
            }

            // Trend data by date
            if (!isset($trendByDate[$dateKey])) {
                $trendByDate[$dateKey] = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alfa' => 0, 'total' => 0];
            }
            $trendByDate[$dateKey]['total']++;
            $trendByDate[$dateKey][strtolower($record->StatusKehadiran)]++;

            // Stats by kegiatan
            $kegiatanId = $record->IdKegiatan;
            if (!isset($statsByKegiatan[$kegiatanId])) {
                $statsByKegiatan[$kegiatanId] = [
                    'nama' => $record->NamaKegiatan ?? 'Kegiatan #' . $kegiatanId,
                    'jenisJadwal' => $record->JenisJadwal ?? 'sekali',
                    'hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alfa' => 0, 'total' => 0
                ];
            }
            $statsByKegiatan[$kegiatanId]['total']++;
            $statsByKegiatan[$kegiatanId][strtolower($record->StatusKehadiran)]++;

            // Stats by guru
            $guruId = $record->IdGuru;
            if (!isset($statsByGuru[$guruId])) {
                $statsByGuru[$guruId] = [
                    'nama' => formatNamaGuru($record->NamaGuru),
                    'tpq' => toTitleCase($record->NamaTpq ?? '-'),
                    'idTpq' => $record->GuruIdTpq ?? '',
                    'noHp' => $record->NoHp ?? '',
                    'hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alfa' => 0, 'total' => 0
                ];
            }

            $statsByGuru[$guruId]['total']++;
            $statsByGuru[$guruId][strtolower($record->StatusKehadiran)]++;
        }

        // Sort and format trend data
        ksort($trendByDate);
        $trendLabels = [];
        $trendHadir = [];
        $trendPersentase = [];

        foreach ($trendByDate as $date => $data) {
            $trendLabels[] = date('d M', strtotime($date));
            $trendHadir[] = $data['hadir'];
            $trendPersentase[] = $data['total'] > 0 ? round(($data['hadir'] / $data['total']) * 100, 1) : 0;
        }

        $trendData = [
            'labels' => $trendLabels,
            'hadir' => $trendHadir,
            'persentase' => $trendPersentase
        ];

        // Format per-kegiatan stats
        foreach ($statsByKegiatan as $id => $data) {
            $persentase = $data['total'] > 0 ? round(($data['hadir'] / $data['total']) * 100, 1) : 0;
            $perKegiatanStats[] = array_merge(['id' => $id, 'persentase' => $persentase], $data);
        }
        usort($perKegiatanStats, fn($a, $b) => $b['total'] - $a['total']);

        // Format guru ranking
        foreach ($statsByGuru as $id => $data) {
            $persentase = $data['total'] > 0 ? round(($data['hadir'] / $data['total']) * 100, 1) : 0;
            $guruRanking[] = array_merge(['id' => $id, 'persentase' => $persentase], $data);
        }
        usort($guruRanking, fn($a, $b) => $b['persentase'] <=> $a['persentase']);

        // Calculate summary stats
        $summaryStats = [
            'totalHariEfektif' => count($uniqueDates),
            'rataRataKehadiran' => $stats['total'] > 0 ? round(($stats['hadir'] / $stats['total']) * 100, 1) : 0,
            'totalKegiatan' => count($statsByKegiatan),
            'totalGuru' => count($statsByGuru)
        ];

        $data = [
            'page_title' => 'Statistik Presensi Guru',
            'kegiatanList' => $kegiatanList,
            'kegiatanRutinList' => $kegiatanRutinList,
            'tpqList' => $tpqList,
            'locationData' => $locationData,
            'stats' => $stats,
            'selectedKegiatan' => $selectedKegiatan,
            'filterTanggalDari' => $filterTanggalDari,
            'filterTanggalSampai' => $filterTanggalSampai,
            'filterKegiatan' => $filterKegiatan,
            'filterTpq' => $filterTpq,
            'filterPeriode' => $filterPeriode,
            'filterTipeKegiatan' => $filterTipeKegiatan,
            'filterLingkup' => $filterLingkup,
            'isAdmin' => $isAdmin,
            'trendData' => $trendData,
            'perKegiatanStats' => $perKegiatanStats,
            'guruRanking' => $guruRanking,
            'summaryStats' => $summaryStats
        ];


        return view('backend/guru/statistikPresensi', $data);
    }

    /**
     * Halaman untuk mengubah absensi guru
     */
    public function ubahAbsensi()
    {
        $kegiatanModel = new KegiatanAbsensiModel();
        $isAdmin = in_groups('Admin');
        $sessionIdTpq = session()->get('IdTpq');

        // Get list of kegiatan for dropdown - filtered by TPQ for Operator/Guru
        $kegiatanBuilder = $kegiatanModel->builder();
        if (!$isAdmin) {
            $kegiatanBuilder->where('(IdTpq = ' . $sessionIdTpq . ' OR IdTpq IS NULL OR IdTpq = "")');
        }
        $kegiatanList = $kegiatanBuilder->where('IsActive', 1)->orderBy('NamaKegiatan', 'ASC')->get()->getResultArray();
        
        $tpqList = [];
        if ($isAdmin) {
             $tpqModel = new TpqModel();
             $tpqList = $tpqModel->orderBy('NamaTpq', 'ASC')->findAll();
        }

        $data = [
            'page_title' => 'Ubah Absensi Guru',
            'kegiatanList' => $kegiatanList,
            'tpqList' => $tpqList,
            'isAdmin' => $isAdmin
        ];
        return view('backend/guru/ubahAbsensi', $data);
    }

    /**
     * AJAX endpoint search guru
     */
    public function searchGuru()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid request']);
        }

        $keyword = $this->request->getGet('keyword');
        $filterTpq = $this->request->getGet('IdTpq'); // New param for Admin filter
        
        $IdTpqSession = session()->get('IdTpq');
        $isAdmin = in_groups('Admin');

        // Logic: 
        // 1. If Admin and filterTpq is set -> search in that TPQ (allow empty keyword).
        // 2. If Operator -> auto filter by IdTpqSession (allow empty keyword to show all).
        // 3. Otherwise (Global search for Admin without filter) -> require keyword.

        if (!$isAdmin) {
             // Operator: Force filter by Session TPQ
             $filterTpq = $IdTpqSession;
        }

        // If no TPQ filter is active (Admin global search), require keyword length
        if (empty($filterTpq) && (empty($keyword) || strlen($keyword) < 2)) {
            return $this->response->setJSON(['success' => true, 'data' => []]);
        }

        $guruModel = new GuruModel();
        $builder = $guruModel->builder();
        $builder->select('tbl_guru.IdGuru, tbl_guru.Nama, tbl_tpq.NamaTpq');
        $builder->join('tbl_tpq', 'tbl_tpq.IdTpq = tbl_guru.IdTpq', 'left');
        
        if (!empty($keyword)) {
            $builder->like('tbl_guru.Nama', $keyword);
        }
        
        if (!empty($filterTpq)) {
            $builder->where('tbl_guru.IdTpq', $filterTpq);
        }

        // $builder->where('tbl_guru.Active', 1); // Column Active not found in GuruModel, skipping
        $builder->orderBy('tbl_guru.Nama', 'ASC');
        $builder->limit(50); // Increased limit since we might show all
        $data = $builder->get()->getResult();

        return $this->response->setJSON(['success' => true, 'data' => $data]);
    }
    
    /**
     * AJAX endpoint get dates by kegiatan
     */
    public function getDatesByKegiatan()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid request']);
        }

        $IdKegiatan = $this->request->getGet('IdKegiatan');
        if (empty($IdKegiatan)) {
            return $this->response->setJSON(['success' => false, 'message' => 'IdKegiatan required']);
        }

        $absensiModel = new AbsensiGuruModel();
        // Use safer query construction
        $query = $absensiModel->select('DATE(TanggalOccurrence) as Tanggal')
                              ->where('IdKegiatan', $IdKegiatan)
                              ->groupBy('DATE(TanggalOccurrence)')
                              ->orderBy('Tanggal', 'DESC')
                              ->limit(20)
                              ->get();

        $results = $query->getResultArray();
        $dates = array_column($results, 'Tanggal');

        return $this->response->setJSON(['success' => true, 'data' => $dates ?: []]);
    }

    /**
     * AJAX endpoint get schedule list for DataTable
     */
    public function getScheduleList()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid request']);
        }

        $filterType = $this->request->getGet('type'); // 'Rutin', 'Sekali', or empty for All

        $absensiModel = new AbsensiGuruModel();
        $builder = $absensiModel->builder();
        $builder->select('
            tbl_kegiatan_absensi.NamaKegiatan,
            tbl_kegiatan_absensi.JenisJadwal,
            tbl_kegiatan_absensi.JamMulai,
            tbl_kegiatan_absensi.JamSelesai,
            tbl_kegiatan_absensi.IdTpq,
            DATE(tbl_absensi_guru.TanggalOccurrence) as Tanggal,
            tbl_absensi_guru.IdKegiatan,
            tbl_tpq.NamaTpq
        ');
        $builder->join('tbl_kegiatan_absensi', 'tbl_kegiatan_absensi.Id = tbl_absensi_guru.IdKegiatan');
        $builder->join('tbl_tpq', 'tbl_tpq.IdTpq = tbl_kegiatan_absensi.IdTpq', 'left');
        
        if (!empty($filterType)) {
            if ($filterType === 'Rutin') {
                 $builder->where('tbl_kegiatan_absensi.JenisJadwal !=', 'Sekali');
            } elseif ($filterType === 'Sekali') {
                 $builder->where('tbl_kegiatan_absensi.JenisJadwal', 'Sekali');
            }
        }

        $isAdmin = in_groups('Admin');
        $sessionIdTpq = session()->get('IdTpq');

        if (!$isAdmin) {
            $builder->where('(tbl_kegiatan_absensi.IdTpq = "' . $sessionIdTpq . '" OR tbl_kegiatan_absensi.IdTpq IS NULL OR tbl_kegiatan_absensi.IdTpq = "")');
        }

        $builder->groupBy('tbl_absensi_guru.IdKegiatan, DATE(tbl_absensi_guru.TanggalOccurrence)');
        $builder->orderBy('Tanggal', 'DESC');
        $builder->orderBy('tbl_kegiatan_absensi.NamaKegiatan', 'ASC');
        
        $results = $builder->get()->getResultArray();
        
        // Format for DataTable
        $data = [];
        foreach ($results as $index => $row) {
            $lingkup = $row['NamaTpq'] ? $row['NamaTpq'] : 'Kecamatan';
            $data[] = [
                'no' => $index + 1,
                'kegiatan' => $row['NamaKegiatan'],
                'lingkup' => $lingkup,
                'jenis' => $row['JenisJadwal'],
                'tanggal' => $row['Tanggal'],
                'jam' => $row['JamMulai'] . ' - ' . $row['JamSelesai'],
                'aksi' => '<button class="btn btn-sm btn-primary btn-pilih" data-id="'.$row['IdKegiatan'].'" data-tanggal="'.$row['Tanggal'].'" data-kegiatan="'.$row['NamaKegiatan'].'"><i class="fas fa-edit"></i> Pilih</button>'
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    /**
     * AJAX endpoint get bulk absensi data (Multi-Guru, Single Activity)
     */
    public function getBulkAbsensiData()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid request']);
        }

        $IdKegiatan = $this->request->getGet('IdKegiatan');
        $Tanggal = $this->request->getGet('Tanggal');
        $IdTpq = $this->request->getGet('IdTpq');
        $keyword = $this->request->getGet('keyword');
        
        $sessionTpq = session()->get('IdTpq');
        $isAdmin = in_groups('Admin');

        if (empty($IdKegiatan) || empty($Tanggal)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Kegiatan dan Tanggal wajib dipilih']);
        }

        // 1. Prepare Query for Gurus
        $guruModel = new GuruModel();
        $builder = $guruModel->builder();
        $builder->select('tbl_guru.IdGuru, tbl_guru.Nama, tbl_guru.NoHp, tbl_tpq.NamaTpq, tbl_tpq.Alamat as AlamatTpq');
        $builder->join('tbl_tpq', 'tbl_tpq.IdTpq = tbl_guru.IdTpq', 'left');

        // Access Control & Filters
        if (!$isAdmin) {
             // Operator: Force Session TPQ
             $builder->where('tbl_guru.IdTpq', $sessionTpq);
        } else {
             // Admin: Filter by IdTpq if provided
             if (!empty($IdTpq)) {
                 $builder->where('tbl_guru.IdTpq', $IdTpq);
             }
        }

        // Keyword search (Name)
        if (!empty($keyword)) {
            $builder->like('tbl_guru.Nama', $keyword);
        }

        // Optimization: Don't fetch if no filter applied (unless Operator)
        // BUT allow loading if IdKegiatan and Tanggal are specific (user selected a session)
        // We still limit to 100 to avoid performance issues if no search term
        if ($isAdmin && empty($IdTpq) && (empty($keyword) || strlen($keyword) < 2)) {
             // Let it pass but limit result? Or just rely on limit 100 below.
             // If we really want to prevent "All Data" loading, we can keep this, 
             // but user complains they see nothing.
             // We will allow it but keep the limit.
             // return $this->response->setJSON(['success' => true, 'data' => []]); 
        }
        
        $builder->orderBy('tbl_guru.Nama', 'ASC');
        $builder->limit(100); 
        $gurus = $builder->get()->getResultArray();

        if (empty($gurus)) {
            return $this->response->setJSON(['success' => true, 'data' => []]);
        }

        // 2. Fetch Attendance for these Gurus on this Date/Activity
        $guruIds = array_column($gurus, 'IdGuru');
        
        $absensiModel = new AbsensiGuruModel();
        $absensiRecords = $absensiModel->whereIn('IdGuru', $guruIds)
                                       ->where('IdKegiatan', $IdKegiatan)
                                       ->where('DATE(TanggalOccurrence)', $Tanggal)
                                       ->findAll();

        // 3. Merge Data
        $result = [];
        foreach ($gurus as $guru) {
            $attendance = null;
            foreach ($absensiRecords as $rec) {
                // Handle object/array return types safely
                $recIdGuru = is_object($rec) ? $rec->IdGuru : $rec['IdGuru'];
                if ($recIdGuru == $guru['IdGuru']) {
                    $attendance = $rec;
                    break;
                }
            }

            $result[] = [
                'IdGuru' => $guru['IdGuru'],
                'Nama' => $guru['Nama'],
                'NamaTpq' => $guru['NamaTpq'],
                'AlamatTpq' => $guru['AlamatTpq'],
                'AbsensiId' => $attendance ? (is_object($attendance) ? $attendance->Id : $attendance['Id']) : null,
                'StatusKehadiran' => $attendance ? (is_object($attendance) ? $attendance->StatusKehadiran : $attendance['StatusKehadiran']) : null,
                'WaktuAbsen' => $attendance ? (is_object($attendance) ? $attendance->WaktuAbsen : $attendance['WaktuAbsen']) : null,
                'Keterangan' => $attendance ? (is_object($attendance) ? $attendance->Keterangan : $attendance['Keterangan']) : null
            ];
        }

        return $this->response->setJSON(['success' => true, 'data' => $result]);
    }

    /**
     * AJAX endpoint get absensi guru data
     */
    public function getAbsensiGuruData()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid request']);
        }

        $IdGuru = $this->request->getGet('IdGuru');
        $tanggal = $this->request->getGet('tanggal');
        $IdKegiatan = $this->request->getGet('IdKegiatan'); // New Parameter
        $IdTpqSession = session()->get('IdTpq');
        $isAdmin = in_groups('Admin');

        if (empty($IdGuru) || empty($tanggal)) {
           return $this->response->setJSON(['success' => false, 'message' => 'Parameter incomplete']);
        }

        // Validate permissions
        $guruModel = new GuruModel();
        $guru = $guruModel->find($IdGuru);
        if (!$guru) {
             return $this->response->setJSON(['success' => false, 'message' => 'Guru not found']);
        }

        // Use IdTpq from Guru data to fetch relevant activities
        $guruTpq = is_object($guru) ? $guru->IdTpq : $guru['IdTpq'];

         if (!$isAdmin && $IdTpqSession && $guruTpq != $IdTpqSession) {
             return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access']);
         }
         
         // Get Guru Name and TPQ Name
         $tpqModel = new TpqModel();
         $tpq = $tpqModel->find($guruTpq);
         $guruData = [
             'IdGuru' => is_object($guru) ? $guru->IdGuru : $guru['IdGuru'],
             'Nama' => is_object($guru) ? $guru->Nama : $guru['Nama'],
             'NamaTpq' => $tpq ? (is_object($tpq) ? $tpq->NamaTpq : $tpq['NamaTpq']) : '-' 
         ];

        // Get Available Activities for this Guru/TPQ
        $kegiatanModel = new KegiatanAbsensiModel();
        $kegiatanBuilder = $kegiatanModel->groupStart()
                        ->where('Lingkup', 'Umum')
                        ->orGroupStart()
                            ->where('Lingkup', 'TPQ')
                            ->where('IdTpq', $guruTpq)
                        ->groupEnd()
                    ->groupEnd()
                    ->where('IsActive', 1);
        
        // If IdKegiatan provided, filter specifically (or ensure it's in the list)
        if (!empty($IdKegiatan)) {
             $kegiatanBuilder->where('Id', $IdKegiatan);
        }

        $activities = $kegiatanBuilder->findAll();
        
        // Fetch existing attendance records
        $absensiModel = new AbsensiGuruModel();
        $absensiBuilder = $absensiModel->where('IdGuru', $IdGuru)
                                       ->where('DATE(TanggalOccurrence)', $tanggal);
        
        if (!empty($IdKegiatan)) {
            $absensiBuilder->where('IdKegiatan', $IdKegiatan);
        }

        $absensiRecords = $absensiBuilder->findAll();
                                       
        // Merge data
        $result = [];
        foreach ($activities as $act) {
            $existing = null;
            $actId = is_object($act) ? $act->Id : $act['Id'];
            
            // Find in absensiRecords
            foreach ($absensiRecords as $rec) {
                 $recIdKegiatan = is_object($rec) ? $rec->IdKegiatan : $rec['IdKegiatan'];
                 if ($recIdKegiatan == $actId) {
                     $existing = $rec;
                     break;
                 }
            }
            
            $result[] = [
                'IdKegiatan' => $actId,
                'NamaKegiatan' => is_object($act) ? $act->NamaKegiatan : $act['NamaKegiatan'],
                'JenisJadwal' => is_object($act) ? $act->JenisJadwal : $act['JenisJadwal'],
                'Id' => $existing ? (is_object($existing) ? $existing->Id : $existing['Id']) : null,
                'StatusKehadiran' => $existing ? (is_object($existing) ? $existing->StatusKehadiran : $existing['StatusKehadiran']) : null, 
                'Keterangan' => $existing ? (is_object($existing) ? $existing->Keterangan : $existing['Keterangan']) : null
            ];
        }

        return $this->response->setJSON(['success' => true, 'guru' => $guruData, 'absensi' => $result]);
    }

    /**
     * AJAX endpoint update absensi guru
     */
    public function updateAbsensiGuru()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid request']);
        }
        
        $Id = $this->request->getPost('Id'); 
        $IdGuru = $this->request->getPost('IdGuru');
        $IdKegiatan = $this->request->getPost('IdKegiatan');
        $Tanggal = $this->request->getPost('Tanggal');
        $Kehadiran = $this->request->getPost('Kehadiran');
        $Keterangan = $this->request->getPost('Keterangan');
        
        if (empty($IdGuru) || empty($IdKegiatan) || empty($Tanggal) || empty($Kehadiran)) {
             return $this->response->setJSON(['success' => false, 'message' => 'Data incomplete']);
        }
        
        $absensiModel = new AbsensiGuruModel();
        
        $data = [
            'IdGuru' => $IdGuru,
            'IdKegiatan' => $IdKegiatan,
            'TanggalOccurrence' => $Tanggal, 
            'WaktuAbsen' => date('Y-m-d H:i:s'), 
            'StatusKehadiran' => $Kehadiran,
            'Keterangan' => $Keterangan
        ];
        
        try {
            if (!empty($Id)) {
                $absensiModel->update($Id, $data);
                $newId = $Id;
            } else {
                 $existing = $absensiModel->where('IdGuru', $IdGuru)
                                           ->where('IdKegiatan', $IdKegiatan)
                                           ->where('DATE(TanggalOccurrence)', $Tanggal)
                                           ->first();
                 if ($existing) {
                     $idToUpdate = is_object($existing) ? $existing->Id : $existing['Id'];
                     $absensiModel->update($idToUpdate, $data);
                     $newId = $idToUpdate;
                 } else {
                     $absensiModel->insert($data);
                     $newId = $absensiModel->getInsertID();
                 }
            }
            
            return $this->response->setJSON(['success' => true, 'newId' => $newId]);
        } catch (\Exception $e) {
            return $this->response->setJSON(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Cek apakah user berhak mengakses fitur Validasi Data Guru.
     */
    private function canAccessValidasiGuru(): bool
    {
        if (!function_exists('in_groups')) {
            return false;
        }
        $activeRole = (string) (session()->get('active_role') ?? '');
        return in_groups(['Admin', 'Operator', 'Kepala Sekolah', 'Sekretaris', 'Sekretaris FKPQ'])
            || in_array($activeRole, ['admin', 'operator', 'kepala_tpq', 'sekretaris_lembaga', 'sekretaris_fkpq'], true);
    }

    /**
     * Resolve URL & keberadaan file fisik berkas guru dari tbl_guru_berkas.
     */
    private function resolveGuruBerkasPreviewInfo(?array $berkasRow): array
    {
        if (!$berkasRow || empty($berkasRow['NamaFile'])) {
            return ['ready' => false, 'url' => null, 'isPdf' => false, 'namaFile' => null];
        }
        $namaFile = (string) $berkasRow['NamaFile'];
        $fullPath = FCPATH . 'uploads/berkas/' . $namaFile;
        $exists   = is_file($fullPath);
        $ext      = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
        return [
            'ready'    => $exists,
            'url'      => $exists ? base_url('uploads/berkas/' . $namaFile) : null,
            'isPdf'    => ($ext === 'pdf'),
            'namaFile' => $namaFile,
        ];
    }

    /**
     * Halaman daftar Validasi Data Guru (perbandingan KTP & KK).
     */
    public function validasiDataGuru()
    {
        if (!$this->canAccessValidasiGuru()) {
            return redirect()->to(base_url('/'))->with('error', 'Anda tidak memiliki akses ke halaman Validasi Data Guru.');
        }

        helper(['text_format', 'nilai']);
        $db = \Config\Database::connect();

        $sessionIdTpq = (string) (session()->get('IdTpq') ?? '');
        $activeRole   = (string) (session()->get('active_role') ?? '');
        $isGlobalScope = (function_exists('in_groups') && (in_groups('Admin') || in_groups('Sekretaris FKPQ')))
            || $activeRole === 'sekretaris_fkpq'
            || $sessionIdTpq === '' || $sessionIdTpq === '0';

        $gBuilder = $this->DataModels->builder();
        if (!$isGlobalScope && $sessionIdTpq !== '') {
            $gBuilder->where('IdTpq', $sessionIdTpq);
        }
        $guruList = $gBuilder->orderBy('Nama', 'ASC')->get()->getResultArray();

        $tpqMap = [];
        foreach ($db->table('tbl_tpq')->select('IdTpq, NamaTpq, KelurahanDesa')->get()->getResultArray() as $t) {
            $tpqMap[(string) $t['IdTpq']] = $t;
        }

        $berkasByGuru = [];
        $guruIds = array_map(static fn($r) => (string) $r['IdGuru'], $guruList);
        if (!empty($guruIds)) {
            $gbRows = $db->table('tbl_guru_berkas')
                ->whereIn('IdGuru', $guruIds)
                ->whereIn('NamaBerkas', ['KTP', 'KK'])
                ->where('Status', 1)
                ->get()
                ->getResultArray();
            foreach ($gbRows as $gb) {
                $gid = (string) $gb['IdGuru'];
                $nb  = strtoupper(trim((string) $gb['NamaBerkas']));
                $berkasByGuru[$gid][$nb] = $gb;
            }
        }

        $summary = [
            'totalAktif'     => 0,
            'valid'          => 0,
            'validMandiri'   => 0,
            'validOperator'  => 0,
            'perluPerbaikan' => 0,
            'belum'          => 0,
            'tanpaKtpKk'     => 0,
        ];

        $rows = [];
        foreach ($guruList as $g) {
            $gid     = (string) $g['IdGuru'];
            $isAktif = ((string) ($g['Status'] ?? '0') === '1');
            $meta    = \App\Models\GuruModel::parseMetadata($g['Metadata'] ?? null);
            $valMeta = is_array($meta['validasi'] ?? null) ? $meta['validasi'] : [];
            $valMand = is_array($meta['validasi_mandiri'] ?? null) ? $meta['validasi_mandiri'] : [];

            $statusVal = (string) ($valMeta['status'] ?? 'Belum');
            if (!in_array($statusVal, ['Valid', 'Perlu Perbaikan', 'Belum'], true)) {
                $statusVal = 'Belum';
            }
            $isMandiriDone = (($valMand['status'] ?? '') === 'Terkirim');

            $ktpInfo = $this->resolveGuruBerkasPreviewInfo($berkasByGuru[$gid]['KTP'] ?? null);
            $kkInfo  = $this->resolveGuruBerkasPreviewInfo($berkasByGuru[$gid]['KK'] ?? null);

            if ($isAktif) {
                $summary['totalAktif']++;
                if ($statusVal === 'Valid') {
                    $summary['validOperator']++;
                }
                if ($isMandiriDone) {
                    $summary['validMandiri']++;
                }
                if ($statusVal === 'Valid' || $isMandiriDone) {
                    $summary['valid']++;
                } elseif ($statusVal === 'Perlu Perbaikan') {
                    $summary['perluPerbaikan']++;
                } else {
                    $summary['belum']++;
                }
                if (!$ktpInfo['ready'] && !$kkInfo['ready']) {
                    $summary['tanpaKtpKk']++;
                }
            }

            $tpqRow = $tpqMap[(string) ($g['IdTpq'] ?? '')] ?? null;
            $rows[] = [
                'IdGuru'            => $gid,
                'Nama'              => formatNamaGuru((string) ($g['Nama'] ?? '')),
                'IdTpq'             => (string) ($g['IdTpq'] ?? ''),
                'NamaTpq'           => $tpqRow && !empty($tpqRow['NamaTpq']) ? toTitleCase((string) $tpqRow['NamaTpq']) : '-',
                'StatusGuru'        => $isAktif ? '1' : '0',
                'ktpReady'          => $ktpInfo['ready'],
                'kkReady'           => $kkInfo['ready'],
                'statusValidasi'    => $statusVal,
                'mandiriDone'       => $isMandiriDone,
                'mandiriAt'         => (string) ($valMand['submitted_at'] ?? ''),
                'catatanValidasi'   => (string) ($valMeta['catatan'] ?? ''),
                'validatedBy'       => (string) ($valMeta['validated_by'] ?? ''),
                'validatedUsername' => (string) ($valMeta['validated_username'] ?? ''),
                'validatedRole'     => (string) ($valMeta['validated_role'] ?? ''),
                'validatedAt'       => (string) ($valMeta['validated_at'] ?? ''),
            ];
        }

        return view('backend/guru/validasiDataGuru', [
            'page_title'    => 'Validasi Data Guru (KTP & KK)',
            'rows'          => $rows,
            'summary'       => $summary,
            'isGlobalScope' => $isGlobalScope,
            'tpqList'       => $this->helpFunction->getDataTpq(),
        ]);
    }

    /**
     * Halaman perbandingan Split-Screen Data Guru vs Lampiran KTP & KK.
     */
    public function perbandinganDataGuru($idGuru = null)
    {
        if (!$this->canAccessValidasiGuru()) {
            return redirect()->to(base_url('/'))->with('error', 'Anda tidak memiliki akses ke halaman Validasi Data Guru.');
        }
        if (empty($idGuru)) {
            return redirect()->to(base_url('backend/guru/validasiDataGuru'))->with('error', 'ID Guru tidak valid.');
        }

        $guru = $this->DataModels->find($idGuru);
        if (!$guru) {
            return redirect()->to(base_url('backend/guru/validasiDataGuru'))->with('error', 'Data guru tidak ditemukan.');
        }

        $sessionIdTpq = (string) (session()->get('IdTpq') ?? '');
        $activeRole   = (string) (session()->get('active_role') ?? '');
        $isGlobalScope = (function_exists('in_groups') && (in_groups('Admin') || in_groups('Sekretaris FKPQ')))
            || $activeRole === 'sekretaris_fkpq'
            || $sessionIdTpq === '' || $sessionIdTpq === '0';

        if (!$isGlobalScope && (string) ($guru['IdTpq'] ?? '') !== $sessionIdTpq) {
            return redirect()->to(base_url('backend/guru/validasiDataGuru'))->with('error', 'Anda tidak memiliki akses ke data guru lembaga lain.');
        }

        helper(['text_format', 'nilai']);
        $db = \Config\Database::connect();

        $tpqRow = !empty($guru['IdTpq'])
            ? $db->table('tbl_tpq')->select('NamaTpq, KelurahanDesa')->where('IdTpq', $guru['IdTpq'])->get()->getRowArray()
            : null;

        $gbRows = $db->table('tbl_guru_berkas')
            ->where('IdGuru', (string) $idGuru)
            ->where('Status', 1)
            ->orderBy('NamaBerkas', 'ASC')
            ->orderBy('DataBerkas', 'ASC')
            ->get()
            ->getResultArray();

        $gbMap = [];
        $lampiranList = [];
        $seenKeys = [];

        foreach ($gbRows as $gb) {
            $namaB = trim((string) ($gb['NamaBerkas'] ?? ''));
            $dataB = trim((string) ($gb['DataBerkas'] ?? ''));
            $label = $dataB !== '' ? ($namaB . ' (' . $dataB . ')') : $namaB;
            $key   = strtolower($namaB . '||' . $dataB);

            if (strtoupper($namaB) === 'KTP') {
                $gbMap['KTP'] = $gb;
            } elseif (strtoupper($namaB) === 'KK') {
                $gbMap['KK'] = $gb;
            }

            $info = $this->resolveGuruBerkasPreviewInfo($gb);
            if (!isset($seenKeys[$key])) {
                $seenKeys[$key] = true;
                $lampiranList[] = [
                    'key'      => $key,
                    'label'    => $label !== '' ? $label : 'Lampiran',
                    'nama'     => $namaB,
                    'data'     => $dataB,
                    'ready'    => $info['ready'],
                    'url'      => $info['url'],
                    'isPdf'    => $info['isPdf'],
                    'namaFile' => $info['namaFile'],
                ];
            }
        }

        // Pastikan KTP & KK selalu tersedia sebagai pilihan standar meski belum diupload
        foreach (['KTP' => 'ktp||', 'KK' => 'kk||'] as $stdLabel => $stdKey) {
            if (!isset($seenKeys[$stdKey])) {
                $lampiranList[] = [
                    'key'      => $stdKey,
                    'label'    => $stdLabel,
                    'nama'     => $stdLabel,
                    'data'     => '',
                    'ready'    => false,
                    'url'      => null,
                    'isPdf'    => false,
                    'namaFile' => null,
                ];
            }
        }

        // Urutkan default: 1. KTP, 2. KK, 3. Buku Rekening (BPR -> BRK -> lainnya), 4. Lampiran lainnya
        usort($lampiranList, static function (array $a, array $b): int {
            $rank = static function (array $item): array {
                $nama = strtoupper(trim((string) ($item['nama'] ?? '')));
                $data = strtoupper(trim((string) ($item['data'] ?? '')));
                if ($nama === 'KTP') {
                    return [1, $data];
                }
                if ($nama === 'KK') {
                    return [2, $data];
                }
                if ($nama === 'BUKU REKENING' || strpos($nama, 'REKENING') !== false) {
                    $sub = ($data === 'BPR') ? '0_BPR' : (($data === 'BRK') ? '1_BRK' : '2_' . $data);
                    return [3, $sub];
                }
                return [4, $nama . ' ' . $data];
            };
            return $rank($a) <=> $rank($b);
        });

        $meta    = \App\Models\GuruModel::parseMetadata($guru['Metadata'] ?? null);
        $valMeta = is_array($meta['validasi'] ?? null) ? $meta['validasi'] : [];

        // Pecah Nama menjadi GelarDepan, Nama Lengkap, dan GelarBelakang agar konsisten dengan Create/Edit Guru
        $rawNamaFull   = trim((string) ($guru['Nama'] ?? ''));
        $namaParts     = explode(',', $rawNamaFull, 2);
        $namaBagianDep = trim($namaParts[0] ?? '');
        $gelarBelakang = isset($namaParts[1]) ? trim($namaParts[1]) : '';
        $gelarDepan    = '';
        if (preg_match('/^(dr\.|Dr\.|Prof\.|H\.|Hj\.)\s+(.+)$/i', $namaBagianDep, $mGelar)) {
            $gelarDepan = trim($mGelar[1]);
            $namaBagianDep = trim($mGelar[2]);
        }

        return view('backend/guru/perbandinganDataGuru', [
            'page_title'    => 'Perbandingan & Validasi Data Guru',
            'guru'          => $guru,
            'gelarDepan'    => $gelarDepan,
            'namaTanpaGelar'=> $namaBagianDep,
            'gelarBelakang' => $gelarBelakang,
            'namaTpq'       => $tpqRow && !empty($tpqRow['NamaTpq']) ? toTitleCase((string) $tpqRow['NamaTpq']) : '-',
            'ktpInfo'      => $this->resolveGuruBerkasPreviewInfo($gbMap['KTP'] ?? null),
            'kkInfo'       => $this->resolveGuruBerkasPreviewInfo($gbMap['KK'] ?? null),
            'lampiranList' => $lampiranList,
            'valMandiri'   => is_array($meta['validasi_mandiri'] ?? null) ? $meta['validasi_mandiri'] : [],
            'validasi'     => [
                'status'             => (string) ($valMeta['status'] ?? 'Belum'),
                'catatan'            => (string) ($valMeta['catatan'] ?? ''),
                'sumber_cek'         => (string) ($valMeta['sumber_cek'] ?? 'KTP & KK'),
                'validated_by'       => (string) ($valMeta['validated_by'] ?? ''),
                'validated_username' => (string) ($valMeta['validated_username'] ?? ''),
                'validated_role'     => (string) ($valMeta['validated_role'] ?? ''),
                'validated_at'       => (string) ($valMeta['validated_at'] ?? ''),
                'history'            => is_array($valMeta['history'] ?? null) ? $valMeta['history'] : [],
            ],
        ]);
    }

    /**
     * AJAX: Simpan perbaikan data guru + status validasi ke tbl_guru.Metadata.
     */
    public function saveValidasiGuru()
    {
        if (!$this->canAccessValidasiGuru()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Akses ditolak.',
            ]);
        }

        $idGuru = trim((string) ($this->request->getPost('IdGuru') ?? ''));
        $guru   = $idGuru !== '' ? $this->DataModels->find($idGuru) : null;
        if (!$guru) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Data guru tidak ditemukan.',
            ]);
        }

        $sessionIdTpq = (string) (session()->get('IdTpq') ?? '');
        $activeRole   = (string) (session()->get('active_role') ?? '');
        $isGlobalScope = (function_exists('in_groups') && (in_groups('Admin') || in_groups('Sekretaris FKPQ')))
            || $activeRole === 'sekretaris_fkpq'
            || $sessionIdTpq === '' || $sessionIdTpq === '0';

        if (!$isGlobalScope && (string) ($guru['IdTpq'] ?? '') !== $sessionIdTpq) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Anda tidak memiliki akses mengubah data guru lembaga lain.',
            ]);
        }

        $nama = trim((string) ($this->request->getPost('Nama') ?? ''));
        if ($nama === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Nama guru wajib diisi.',
            ]);
        }

        $gelarDepan    = trim((string) ($this->request->getPost('GelarDepan') ?? ''));
        $gelarBelakang = trim((string) ($this->request->getPost('GelarBelakang') ?? ''));
        $namaGabung    = ($gelarDepan !== '' ? $gelarDepan . ' ' : '')
            . $nama
            . ($gelarBelakang !== '' ? ', ' . $gelarBelakang : '');

        $statusVal = (string) ($this->request->getPost('StatusValidasi') ?? 'Belum');
        if (!in_array($statusVal, ['Valid', 'Perlu Perbaikan', 'Belum'], true)) {
            $statusVal = 'Belum';
        }
        $catatan   = trim((string) ($this->request->getPost('CatatanValidasi') ?? ''));
        $sumberCek = trim((string) ($this->request->getPost('SumberCek') ?? 'KTP & KK'));

        helper(['text_format', 'nilai']);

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
            'KelurahanDesa'      => trim((string) toTitleCase((string) ($this->request->getPost('KelurahanDesa') ?? ''))),
            'Kecamatan'          => trim((string) toTitleCase((string) ($this->request->getPost('Kecamatan') ?? ''))),
            'Kabupaten'          => trim((string) toTitleCase((string) ($this->request->getPost('Kabupaten') ?? ''))),
            'Provinsi'           => trim((string) toTitleCase((string) ($this->request->getPost('Provinsi') ?? ''))),
            'NoHp'               => trim((string) ($this->request->getPost('NoHp') ?? '')),
            'TanggalMulaiTugas'  => trim((string) ($this->request->getPost('TanggalMulaiTugas') ?? '')) ?: null,
            'NoRekBpr'           => trim((string) ($this->request->getPost('NoRekBpr') ?? '')),
            'NoRekRiauKepri'     => trim((string) ($this->request->getPost('NoRekRiauKepri') ?? '')),
            'Npwp'               => trim((string) ($this->request->getPost('Npwp') ?? '')),
            'NoSk'               => trim((string) ($this->request->getPost('NoSk') ?? '')),
            'Profesi'            => trim((string) toTitleCase((string) ($this->request->getPost('Profesi') ?? ''))),
            'Jabatan'            => trim((string) toTitleCase((string) ($this->request->getPost('Jabatan') ?? ''))),
            'AlamatTugas'        => trim((string) toTitleCase((string) ($this->request->getPost('AlamatTugas') ?? ''))),
        ];

        $this->DataModels->update($idGuru, $updateGuru);

        $newFotoUrl = null;
        $fotoCropped = trim((string) ($this->request->getPost('foto_profil_cropped') ?? ''));
        if ($fotoCropped !== '') {
            $savedFile = $this->saveGuruPhotoFromBase64(
                $idGuru,
                (string) ($guru['IdTpq'] ?? ''),
                $fotoCropped,
                $guru['LinkPhoto'] ?? null
            );
            if ($savedFile !== null) {
                $newFotoUrl = base_url('uploads/profil/user/' . $savedFile);
            }
        }

        $loginUser     = function_exists('user') ? user() : null;
        $userId        = $loginUser ? (int) ($loginUser->id ?? 0) : 0;
        $username      = $loginUser ? trim((string) ($loginUser->username ?? '')) : '';
        $fullname      = $loginUser ? trim((string) ($loginUser->fullname ?? '')) : '';
        $displayUser   = $fullname !== '' ? trim((string) toTitleCase($fullname)) : ($username !== '' ? $username : 'user');
        $activeRole    = (string) (session()->get('active_role') ?? '');
        if ($activeRole === '' && function_exists('in_groups')) {
            foreach (['Admin', 'Sekretaris FKPQ', 'Sekretaris', 'Operator', 'Kepala Sekolah'] as $grp) {
                if (in_groups($grp)) {
                    $activeRole = $grp;
                    break;
                }
            }
        }
        $nowTime = date('Y-m-d H:i:s');

        $oldMeta    = \App\Models\GuruModel::parseMetadata($guru['Metadata'] ?? null);
        $oldVal     = is_array($oldMeta['validasi'] ?? null) ? $oldMeta['validasi'] : [];
        $history    = is_array($oldVal['history'] ?? null) ? $oldVal['history'] : [];
        array_unshift($history, [
            'status'       => $statusVal,
            'catatan'      => $catatan,
            'sumber_cek'   => $sumberCek,
            'by_id'        => $userId,
            'by'           => $displayUser,
            'username'     => $username,
            'role'         => $activeRole,
            'at'           => $nowTime,
        ]);
        $history = array_slice($history, 0, 10);

        $this->DataModels->updateMetadataSection($idGuru, 'validasi', [
            'status'             => $statusVal,
            'catatan'            => $catatan,
            'sumber_cek'         => $sumberCek,
            'validated_by_id'    => $userId,
            'validated_by'       => $displayUser,
            'validated_username' => $username,
            'validated_role'     => $activeRole,
            'validated_tpq'      => $sessionIdTpq,
            'validated_at'       => $nowTime,
            'history'            => $history,
        ]);

        return $this->response->setJSON([
            'success'  => true,
            'message'  => 'Data guru dan status validasi berhasil disimpan.',
            'status'   => $statusVal,
            'foto_url' => $newFotoUrl,
        ]);
    }

    /**
     * Simpan foto profil guru dari data base64 (crop 3:4) ke uploads/profil/user/
     * dan sinkronkan ke tabel terkait melalui HelpFunctionModel.
     */
    private function saveGuruPhotoFromBase64(string $idGuru, string $idTpq, string $fotoCropped, ?string $oldPhoto = null): ?string
    {
        if (!preg_match('/^data:image\/(\w+);base64,/', $fotoCropped, $type)) {
            return null;
        }
        $raw = substr($fotoCropped, strpos($fotoCropped, ',') + 1);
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

        $optimized = $this->optimizeSavedBerkasImage($bytes, 900, 1200, 450000);
        if ($optimized !== null) {
            $bytes = $optimized;
            $extension = 'jpg';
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

    /**
     * Halaman Pengaturan & Dashboard Statistik Validasi Guru Mandiri (Khusus Admin)
     */
    public function validasiMandiriAdmin()
    {
        if (!in_groups('Admin')) {
            return redirect()->to(base_url('backend'))->with('error', 'Halaman ini hanya dapat diakses oleh Admin.');
        }

        $service  = new \App\Libraries\ValidasiGuruPublikService();
        $cfg      = $service->getConfig();
        $progress = $service->getProgressSummary($cfg['kecamatan_filter'], false);

        // Ambil daftar guru belum validasi & sudah validasi mandiri untuk tabel tindak lanjut Admin
        $db   = \Config\Database::connect();
        $rows = $db->table('tbl_guru g')
            ->select('g.IdGuru, g.IdTpq, g.Nama, g.JenisKelamin, g.NoHp, g.Status, g.Kecamatan, g.Metadata, t.NamaTpq')
            ->join('tbl_tpq t', 't.IdTpq = g.IdTpq', 'left')
            ->where('g.Status', 1)
            ->orderBy('t.NamaTpq', 'ASC')
            ->orderBy('g.Nama', 'ASC')
            ->get()
            ->getResultArray();

        helper(['text_format', 'nilai']);
        $kecFilter    = trim((string) ($cfg['kecamatan_filter'] ?? ''));
        $belumList    = [];
        $mandiriList  = [];

        foreach ($rows as $r) {
            if ($kecFilter !== '' && strcasecmp(trim((string) ($r['Kecamatan'] ?? '')), $kecFilter) !== 0) {
                continue;
            }
            $namaGuruFmt = formatNamaGuru((string) ($r['Nama'] ?? ''));
            $namaTpqFmt  = !empty($r['NamaTpq']) ? toTitleCase((string) $r['NamaTpq']) : '-';
            $v = $service->getValidationStatus($r);
            if ($v['mandiri_done']) {
                $mandiriList[] = [
                    'IdGuru'       => $r['IdGuru'],
                    'Nama'         => $namaGuruFmt,
                    'NamaTpq'      => $namaTpqFmt,
                    'NoHp'         => $r['NoHp'] ?? '',
                    'submitted_at' => $v['mandiri_at'],
                    'perubahan'    => $v['mandiri_meta']['perubahan'] ?? [],
                    'restored_at'  => $v['mandiri_meta']['restored_at'] ?? null,
                ];
            }
            if (!$v['sudah_validasi']) {
                $belumList[] = [
                    'IdGuru'       => $r['IdGuru'],
                    'IdTpq'        => $r['IdTpq'],
                    'Nama'         => $namaGuruFmt,
                    'JenisKelamin' => $r['JenisKelamin'] ?? '',
                    'NamaTpq'      => $namaTpqFmt,
                    'NoHp'         => $r['NoHp'] ?? '',
                ];
            }
        }

        return view('backend/guru/validasiMandiriAdmin', [
            'page_title'  => 'Dashboard & Pengaturan Validasi Guru Publik',
            'cfg'         => $cfg,
            'progress'    => $progress,
            'belumList'   => $belumList,
            'mandiriList' => $mandiriList,
            'publicUrl'   => base_url('validasi-guru'),
        ]);
    }

    /**
     * AJAX: Simpan konfigurasi validasi publik (Khusus Admin)
     */
    public function saveValidasiMandiriConfig()
    {
        if (!in_groups('Admin')) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
        }
        $service = new \App\Libraries\ValidasiGuruPublikService();
        $ok = $service->saveConfig($this->request->getPost() ?? []);
        return $this->response->setJSON([
            'success' => $ok,
            'message' => $ok ? 'Pengaturan validasi publik berhasil disimpan.' : 'Gagal menyimpan pengaturan.',
        ]);
    }

    /**
     * AJAX: Reset status validasi mandiri satu guru agar guru dapat mengisi ulang (Khusus Admin)
     */
    public function resetValidasiMandiri()
    {
        if (!in_groups('Admin')) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
        }
        $idGuru = trim((string) ($this->request->getPost('IdGuru') ?? ''));
        if ($idGuru === '' || !$this->DataModels->find($idGuru)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data guru tidak ditemukan.']);
        }

        $this->DataModels->updateMetadataSection($idGuru, 'validasi_mandiri', [
            'status'       => 'Direset',
            'reset_at'     => date('Y-m-d H:i:s'),
            'reset_by'     => function_exists('user') && user() ? (user()->username ?? 'admin') : 'admin',
        ]);

        $service = new \App\Libraries\ValidasiGuruPublikService();
        $cfg     = $service->getConfig();
        $service->invalidateProgressCache($cfg['kecamatan_filter'] ?? '');

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Status validasi mandiri berhasil direset. Guru dapat mengisi ulang.',
        ]);
    }

    /**
     * AJAX: Pulihkan (Restore) data guru dari backup before_snapshot milik validasi_mandiri
     * Dapat dijalankan oleh Admin, Sekretaris, atau Operator lembaga terkait.
     */
    public function restoreValidasiMandiri()
    {
        $isSekretaris = function_exists('in_groups') && (in_groups('Sekretaris') || in_groups('Sekretaris FKPQ'));
        $isAdmin      = function_exists('in_groups') && in_groups('Admin');
        $isOperator   = function_exists('in_groups') && (in_groups('Operator') || in_groups('Kepala Sekolah'));
        if (!$isAdmin && !$isSekretaris && !$isOperator) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
        }

        $idGuru = trim((string) ($this->request->getPost('IdGuru') ?? ''));
        $guru   = $this->DataModels->find($idGuru);
        if (!$guru) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data guru tidak ditemukan.']);
        }

        $sessionIdTpq = session()->get('IdTpq');
        if (!$isAdmin && !in_groups('Sekretaris FKPQ') && $sessionIdTpq && (string) $guru['IdTpq'] !== (string) $sessionIdTpq) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Anda tidak berwenang memulihkan data guru lembaga lain.']);
        }

        $meta       = \App\Models\GuruModel::parseMetadata($guru['Metadata'] ?? null);
        $valMandiri = is_array($meta['validasi_mandiri'] ?? null) ? $meta['validasi_mandiri'] : [];
        $snapshot   = is_array($valMandiri['before_snapshot'] ?? null) ? $valMandiri['before_snapshot'] : [];

        if (empty($snapshot)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Backup data sebelumnya tidak tersedia.']);
        }

        $allowedRestoreCols = [
            'Nama', 'TempatLahir', 'TanggalLahir', 'JenisKelamin', 'PendidikanTerakhir',
            'Alamat', 'Rt', 'Rw', 'Provinsi', 'Kabupaten', 'Kecamatan', 'KelurahanDesa', 'NoHp',
            'TanggalMulaiTugas', 'NoRekBpr', 'NoRekRiauKepri', 'Npwp', 'NoSk', 'Profesi', 'Jabatan', 'AlamatTugas',
        ];
        $restoreData = [];
        foreach ($allowedRestoreCols as $col) {
            if (array_key_exists($col, $snapshot)) {
                $restoreData[$col] = $snapshot[$col];
            }
        }

        if (!empty($restoreData)) {
            $this->DataModels->update($idGuru, $restoreData);
        }

        $valMandiri['restored_at'] = date('Y-m-d H:i:s');
        $valMandiri['restored_by'] = function_exists('user') && user() ? (user()->username ?? 'user') : 'user';
        $this->DataModels->updateMetadataSection($idGuru, 'validasi_mandiri', $valMandiri);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Data guru berhasil dipulihkan ke kondisi sebelum validasi mandiri.',
        ]);
    }

    /**
     * AJAX (Khusus Admin): Preview dampak perubahan NIK guru di seluruh tabel terkait.
     */
    public function previewUbahNik($oldNik = '')
    {
        if (!function_exists('in_groups') || !in_groups('Admin')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Hanya Admin yang berwenang mengubah NIK guru.',
            ]);
        }

        $oldNik = trim((string) $oldNik);
        $guru   = $this->DataModels->find($oldNik);
        if (!$guru) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Data guru tidak ditemukan.',
            ]);
        }

        $safety = $this->analyzeGuruDeleteSafety($oldNik);

        return $this->response->setJSON([
            'success'       => true,
            'oldNik'        => $oldNik,
            'nama'          => $guru['Nama'] ?? '',
            'totalRelated'  => $safety['totalRelated'],
            'relatedTables' => $safety['relatedTables'],
        ]);
    }

    /**
     * AJAX (Khusus Admin): Ubah NIK guru secara menyeluruh di tbl_guru dan seluruh tabel terkait.
     */
    public function ubahNik()
    {
        if (!function_exists('in_groups') || !in_groups('Admin')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Hanya Admin yang berwenang mengubah NIK guru.',
            ]);
        }

        $oldNik = trim((string) ($this->request->getPost('old_nik') ?? ''));
        $newNik = preg_replace('/\D+/', '', (string) ($this->request->getPost('new_nik') ?? ''));

        if ($oldNik === '' || !preg_match('/^[1-9]\d{15}$/', $newNik)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'NIK baru harus terdiri dari 16 digit angka dan tidak diawali angka 0.',
            ]);
        }

        if ($oldNik === $newNik) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'NIK baru tidak boleh sama dengan NIK lama.',
            ]);
        }

        $guru = $this->DataModels->find($oldNik);
        if (!$guru) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data guru dengan NIK lama tidak ditemukan.',
            ]);
        }

        if ($this->DataModels->find($newNik)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => "NIK baru {$newNik} sudah digunakan oleh data guru lain.",
            ]);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $affected = [];
        $db->table('tbl_guru')->where('IdGuru', $oldNik)->update(['IdGuru' => $newNik]);
        $affected[] = [
            'table' => 'tbl_guru',
            'label' => 'Data Pokok Guru (Primary)',
            'count' => 1,
        ];

        foreach ($this->getGuruNikRelationDefs() as $def) {
            if (!$db->tableExists($def['table'])) {
                continue;
            }
            $cnt = (int) $db->table($def['table'])->where($def['col'], $oldNik)->countAllResults();
            if ($cnt > 0) {
                $db->table($def['table'])->where($def['col'], $oldNik)->update([$def['col'] => $newNik]);
                $affected[] = [
                    'table' => $def['table'],
                    'label' => $def['label'],
                    'count' => $cnt,
                ];
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal memperbarui NIK guru (transaksi database dibatalkan).',
            ]);
        }

        // Catat riwayat perubahan NIK di Metadata
        $loginUser = function_exists('user') ? user() : null;
        $meta      = \App\Models\GuruModel::parseMetadata($guru['Metadata'] ?? null);
        $nikLog    = is_array($meta['nik_history'] ?? null) ? $meta['nik_history'] : [];
        array_unshift($nikLog, [
            'old_nik'  => $oldNik,
            'new_nik'  => $newNik,
            'by'       => $loginUser ? ($loginUser->username ?? 'admin') : 'admin',
            'at'       => date('Y-m-d H:i:s'),
            'affected' => $affected,
        ]);
        $this->DataModels->updateMetadataSection($newNik, 'nik_history', array_slice($nikLog, 0, 10));

        // Bersihkan cache progres validasi publik bila ada
        (new \App\Libraries\ValidasiGuruPublikService())->invalidateProgressCache();

        return $this->response->setJSON([
            'success'  => true,
            'message'  => "NIK berhasil diubah dari {$oldNik} menjadi {$newNik} di seluruh tabel terkait.",
            'old_nik'  => $oldNik,
            'new_nik'  => $newNik,
            'affected' => $affected,
        ]);
    }
}