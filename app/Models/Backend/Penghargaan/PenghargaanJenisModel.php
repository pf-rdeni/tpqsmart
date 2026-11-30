<?php

namespace App\Models\Backend\Penghargaan;

use CodeIgniter\Model;

/**
 * Model master jenis penghargaan (akademik, kehadiran, gabungan, khusus).
 */
class PenghargaanJenisModel extends Model
{
    protected $table          = 'tbl_penghargaan_jenis';
    protected $primaryKey     = 'Id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'IdTpq',
        'Kode',
        'NamaPenghargaan',
        'Deskripsi',
        'Kategori',
        'Momen',
        'IsDefault',
        'IsAdminOnly',
        'IsActive',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'CreatedAt';
    protected $updatedField  = 'UpdatedAt';

    private static bool $columnChecked = false;

    /**
     * Pastikan kolom IsAdminOnly tersedia di tabel tbl_penghargaan_jenis.
     */
    public function ensureAdminOnlyColumn(): void
    {
        if (self::$columnChecked) {
            return;
        }
        self::$columnChecked = true;
        if (!$this->db->fieldExists('IsAdminOnly', $this->table)) {
            $this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `IsAdminOnly` TINYINT(1) NOT NULL DEFAULT 0 AFTER `IsDefault`");
        }
    }

    /**
     * Ambil jenis penghargaan yang tersedia untuk lembaga (master global + custom TPQ).
     */
    public function getAvailableByTpq(?string $idTpq = null, bool $onlyActive = true, bool $includeAdminOnly = false): array
    {
        $this->ensureAdminOnlyColumn();

        $builder = $this->builder();
        $builder->groupStart()
            ->where('IdTpq IS NULL');

        if ($idTpq !== null && $idTpq !== '') {
            $builder->orWhere('IdTpq', $idTpq);
        }
        $builder->groupEnd();

        if ($onlyActive) {
            $builder->where('IsActive', 1);
        }

        if (!$includeAdminOnly) {
            $builder->groupStart()
                ->where('IsAdminOnly', 0)
                ->orWhere('IsAdminOnly IS NULL')
                ->groupEnd();
        }

        return $builder->orderBy('Kategori', 'ASC')
            ->orderBy('Kode', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Toggle status aktif jenis penghargaan.
     */
    public function toggleActive(int $id): bool
    {
        $row = $this->find($id);
        if (!$row) {
            return false;
        }

        return $this->update($id, ['IsActive' => $row['IsActive'] ? 0 : 1]);
    }
}
