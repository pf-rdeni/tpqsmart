<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model untuk master kategori dinamis peserta insentif (Status Kepegawaian & Peran).
 */
class InsentifKategoriModel extends Model
{
    protected $table            = 'tbl_insentif_kategori';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'Kode',
        'Nama',
        'Grup',
        'Warna',
        'Urutan',
        'IsDefault',
        'Aktif',
    ];

    /**
     * Ambil daftar kategori berdasarkan grup ('status_kepegawaian' atau 'peran').
     */
    public function getByGrup(string $grup, bool $activeOnly = true): array
    {
        $builder = $this->where('Grup', $grup);
        if ($activeOnly) {
            $builder->where('Aktif', 1);
        }

        return $builder->orderBy('Urutan', 'ASC')
            ->orderBy('Nama', 'ASC')
            ->findAll();
    }

    /**
     * Ambil semua kategori dikelompokkan berdasarkan grup.
     */
    public function getAllGrouped(bool $activeOnly = false): array
    {
        $builder = $this->orderBy('Grup', 'ASC')
            ->orderBy('Urutan', 'ASC')
            ->orderBy('Nama', 'ASC');

        if ($activeOnly) {
            $builder->where('Aktif', 1);
        }

        $rows = $builder->findAll();
        $grouped = [
            'status_kepegawaian' => [],
            'peran'              => [],
        ];

        foreach ($rows as $row) {
            $grup = $row['Grup'] ?? 'peran';
            $grouped[$grup][] = $row;
        }

        return $grouped;
    }
}
