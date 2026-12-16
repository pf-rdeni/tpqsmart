<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model untuk header daftar (program) peserta insentif dinamis.
 */
class InsentifListModel extends Model
{
    protected $table            = 'tbl_insentif_list';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'NamaList',
        'Level',
        'Provinsi',
        'Kabupaten',
        'TahunAnggaran',
        'CekBerkas',
        'Keterangan',
        'Status',
        'Urutan',
        'CreatedBy',
    ];

    /**
     * Ambil seluruh daftar insentif terurut (aktif -> draft -> arsip).
     */
    public function getAllListsOrdered(): array
    {
        return $this->orderBy("FIELD(Status, 'aktif', 'draft', 'arsip')", '', false)
            ->orderBy('Urutan', 'ASC')
            ->orderBy('TahunAnggaran', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }
}
