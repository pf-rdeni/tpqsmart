<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model untuk konfigurasi berkas wajib per daftar insentif.
 */
class InsentifListBerkasModel extends Model
{
    protected $table            = 'tbl_insentif_list_berkas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'IdList',
        'IdBerkasMaster',
        'Urutan',
    ];

    /**
     * Ambil berkas wajib yang aktif untuk satu list tertentu.
     */
    public function getBerkasForList(int $idList): array
    {
        return $this->select('tbl_insentif_list_berkas.id AS IdListBerkas, tbl_insentif_list_berkas.IdList, tbl_insentif_list_berkas.IdBerkasMaster, tbl_insentif_list_berkas.Urutan AS ListUrutan, bm.Kode, bm.NamaBerkas, bm.MapNamaBerkas, bm.MapDataBerkas, bm.Keterangan')
            ->join('tbl_insentif_berkas_master bm', 'bm.id = tbl_insentif_list_berkas.IdBerkasMaster', 'inner')
            ->where('tbl_insentif_list_berkas.IdList', $idList)
            ->where('bm.Aktif', 1)
            ->orderBy('tbl_insentif_list_berkas.Urutan', 'ASC')
            ->orderBy('bm.Urutan', 'ASC')
            ->findAll();
    }
}
