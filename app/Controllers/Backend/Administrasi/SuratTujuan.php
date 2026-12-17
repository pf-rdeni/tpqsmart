<?php

namespace App\Controllers\Backend\Administrasi;

use App\Controllers\BaseController;
use App\Models\Administrasi\SuratTujuanMasterModel;
use App\Models\HelpFunctionModel;

class SuratTujuan extends BaseController
{
    protected $tujuanModel;
    protected $helpFunction;

    public function __construct()
    {
        $this->tujuanModel  = new SuratTujuanMasterModel();
        $this->helpFunction = new HelpFunctionModel();
    }

    public function index()
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $tujuan  = $this->tujuanModel->getByTpq($isAdmin ? null : $idTpq);
        $listTpq = $this->helpFunction->getDataTpq(false);

        $data = [
            'page_title' => 'Database Tujuan Surat',
            'tujuan'     => $tujuan,
            'listTpq'    => $listTpq,
            'idTpq'      => $idTpq,
            'isAdmin'    => $isAdmin,
        ];

        return view('backend/administrasi/tujuan/index', $data);
    }

    public function store()
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $rules = [
            'NamaTujuan'     => 'required|min_length[2]',
            'JenisKelamin'   => 'permit_empty|in_list[L,P]',
            'KategoriTujuan' => 'required|in_list[Pejabat Pemerintah,Lembaga,Internal,Perorangan]',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $this->validator->getErrors()
            ]);
        }

        $targetTpq = $isAdmin ? ($this->request->getPost('IdTpq') ?: null) : $idTpq;

        $jk = $this->request->getPost('JenisKelamin');
        $saveData = [
            'IdTpq'          => $targetTpq,
            'KategoriTujuan' => $this->request->getPost('KategoriTujuan'),
            'NamaTujuan'     => $this->request->getPost('NamaTujuan'),
            'JenisKelamin'   => in_array($jk, ['L', 'P'], true) ? $jk : null,
            'Jabatan'        => $this->request->getPost('Jabatan'),
            'Instansi'       => $this->request->getPost('Instansi'),
            'Alamat'         => $this->request->getPost('Alamat'),
            'Kota'           => $this->request->getPost('Kota'),
            'NoHp'           => $this->request->getPost('NoHp'),
            'Email'          => $this->request->getPost('Email'),
            'IsActive'       => 1,
        ];

        if ($this->tujuanModel->insert($saveData)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Tujuan surat berhasil ditambahkan'
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Gagal menyimpan tujuan surat'
        ]);
    }

    public function update($id = null)
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $existing = $this->tujuanModel->find($id);
        if (!$existing) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data tidak ditemukan']);
        }

        if (!$isAdmin && ($existing['IdTpq'] != $idTpq || empty($existing['IdTpq']))) {
            return $this->response->setJSON(['success' => false, 'message' => 'Anda tidak memiliki hak mengubah data master Admin']);
        }

        $rules = [
            'NamaTujuan'     => 'required|min_length[2]',
            'JenisKelamin'   => 'permit_empty|in_list[L,P]',
            'KategoriTujuan' => 'required|in_list[Pejabat Pemerintah,Lembaga,Internal,Perorangan]',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $this->validator->getErrors()
            ]);
        }

        $targetTpq = $isAdmin ? ($this->request->getPost('IdTpq') ?: null) : (int)$idTpq;

        $jk = $this->request->getPost('JenisKelamin');
        $updateData = [
            'IdTpq'          => $targetTpq,
            'KategoriTujuan' => $this->request->getPost('KategoriTujuan'),
            'NamaTujuan'     => $this->request->getPost('NamaTujuan'),
            'JenisKelamin'   => in_array($jk, ['L', 'P'], true) ? $jk : null,
            'Jabatan'        => $this->request->getPost('Jabatan'),
            'Instansi'       => $this->request->getPost('Instansi'),
            'Alamat'         => $this->request->getPost('Alamat'),
            'Kota'           => $this->request->getPost('Kota'),
            'NoHp'           => $this->request->getPost('NoHp'),
            'Email'          => $this->request->getPost('Email'),
        ];

        if ($this->tujuanModel->update($id, $updateData)) {
            $syncedPenerima = 0;
            $syncedSurat    = 0;

            try {
                $db         = \Config\Database::connect();
                $oldNama    = trim((string) ($existing['NamaTujuan'] ?? ''));
                $oldNoHp    = trim((string) ($existing['NoHp'] ?? ''));
                $newNama    = trim((string) ($updateData['NamaTujuan'] ?? ''));
                $newJabatan = (string) ($updateData['Jabatan'] ?? '');
                $newNoHp    = trim((string) ($updateData['NoHp'] ?? ''));

                // 1. Sinkronkan ke tbl_surat_penerima yang merujuk tujuan master ini
                $penerimaRows = $db->table('tbl_surat_penerima')
                    ->where('IdReferensi', (int) $id)
                    ->whereIn('TipePenerima', ['TujuanMaster', 'Master'])
                    ->get()
                    ->getResultArray();

                $affectedSuratIds = [];
                foreach ($penerimaRows as $pRow) {
                    $updPenerima = [
                        'NamaPenerima'    => $newNama,
                        'JabatanPenerima' => $newJabatan,
                    ];
                    $curWa = trim((string) ($pRow['NoWa'] ?? ''));
                    if ($newNoHp !== '' && ($curWa === '' || $curWa === $oldNoHp)) {
                        $updPenerima['NoWa'] = $newNoHp;
                    }
                    $db->table('tbl_surat_penerima')->where('Id', $pRow['Id'])->update($updPenerima);
                    $syncedPenerima++;
                    if (!empty($pRow['IdSurat'])) {
                        $affectedSuratIds[(int) $pRow['IdSurat']] = true;
                    }
                }

                // 2. Sinkronkan ke tbl_surat (berdasarkan IdTujuanMaster maupun TujuanNama yang masih sama dengan nama lama)
                $db->table('tbl_surat')
                    ->where('IdTujuanMaster', (int) $id)
                    ->update([
                        'TujuanNama'    => $newNama,
                        'TujuanJabatan' => $newJabatan,
                    ]);
                $syncedSurat += (int) $db->affectedRows();

                if (!empty($affectedSuratIds) && $oldNama !== '' && strcasecmp($oldNama, $newNama) !== 0) {
                    $db->table('tbl_surat')
                        ->whereIn('Id', array_keys($affectedSuratIds))
                        ->where('LOWER(TujuanNama)', strtolower($oldNama))
                        ->update([
                            'TujuanNama'    => $newNama,
                            'TujuanJabatan' => $newJabatan,
                        ]);
                    $syncedSurat += (int) $db->affectedRows();
                }
            } catch (\Throwable $e) {
                log_message('error', 'SuratTujuan::update sync error: ' . $e->getMessage());
            }

            $msg = 'Tujuan surat berhasil diperbarui';
            if ($syncedPenerima > 0 || $syncedSurat > 0) {
                $msg .= " ({$syncedPenerima} penerima surat tersinkronisasi)";
            }

            return $this->response->setJSON([
                'success'        => true,
                'message'        => $msg,
                'syncedPenerima' => $syncedPenerima,
                'syncedSurat'    => $syncedSurat,
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Gagal memperbarui tujuan surat'
        ]);
    }

    public function delete($id = null)
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $existing = $this->tujuanModel->find($id);
        if (!$existing) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data tidak ditemukan']);
        }

        if (!$isAdmin && $existing['IdTpq'] != $idTpq) {
            return $this->response->setJSON(['success' => false, 'message' => 'Anda tidak memiliki hak menghapus data ini']);
        }

        if ($this->tujuanModel->delete($id)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Tujuan surat berhasil dihapus'
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Gagal menghapus tujuan surat'
        ]);
    }

    public function getByKategori($kategori = null)
    {
        $idTpq   = session()->get('IdTpq');
        $isAdmin = ($idTpq === '0' || $idTpq === 0 || empty($idTpq));

        $data = $this->tujuanModel->getActiveByKategori($kategori, $isAdmin ? null : $idTpq);
        return $this->response->setJSON(['success' => true, 'data' => $data]);
    }
}
