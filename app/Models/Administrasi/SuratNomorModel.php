<?php

namespace App\Models\Administrasi;

use CodeIgniter\Model;

class SuratNomorModel extends Model
{
    protected $table            = 'tbl_surat_nomor';
    protected $primaryKey       = 'Id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'IdTpq',
        'IdKategori',
        'Tahun',
        'Bulan',
        'UrutanTerakhir',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'CreatedAt';
    protected $updatedField  = 'UpdatedAt';

    /**
     * Dapatkan nomor urut berikutnya secara aman (mendukung IdTpq varchar(50) & anti duplicate-entry)
     */
    public function getNextNomor($idTpq, int $idKategori, int $tahun, ?int $bulan = null): int
    {
        $idTpqStr = ($idTpq !== null && $idTpq !== '') ? (string)$idTpq : '0';

        $findRow = function () use ($idTpqStr, $idKategori, $tahun, $bulan) {
            $builder = $this->where('IdTpq', $idTpqStr)
                            ->where('IdKategori', $idKategori)
                            ->where('Tahun', $tahun);

            if ($bulan !== null) {
                $builder->where('Bulan', $bulan);
            } else {
                $builder->where('Bulan IS NULL', null, false);
            }

            return $builder->first();
        };

        $row = $findRow();
        if ($row) {
            $next = (int)$row['UrutanTerakhir'] + 1;
            $this->update($row['Id'], ['UrutanTerakhir' => $next]);
            return $next;
        }

        // Jika belum ada record untuk periode ini, insert mulai dari 1 (tahan race condition / duplicate entry)
        try {
            $this->insert([
                'IdTpq'          => $idTpqStr,
                'IdKategori'     => $idKategori,
                'Tahun'          => $tahun,
                'Bulan'          => $bulan,
                'UrutanTerakhir' => 1,
            ]);
            return 1;
        } catch (\Throwable $e) {
            $row = $findRow();
            if ($row) {
                $next = (int)$row['UrutanTerakhir'] + 1;
                $this->update($row['Id'], ['UrutanTerakhir' => $next]);
                return $next;
            }
            throw $e;
        }
    }

    /**
     * Sinkronkan UrutanTerakhir agar minimal sebesar $urutan (dipakai saat simpan Final / edit manual / promosi Draft->Final)
     */
    public function syncUrutan($idTpq, int $idKategori, int $tahun, ?int $bulan, int $urutan): int
    {
        $idTpqStr = ($idTpq !== null && $idTpq !== '') ? (string)$idTpq : '0';
        $urutan   = max(1, $urutan);

        $findRow = function () use ($idTpqStr, $idKategori, $tahun, $bulan) {
            $builder = $this->where('IdTpq', $idTpqStr)
                            ->where('IdKategori', $idKategori)
                            ->where('Tahun', $tahun);
            if ($bulan !== null) {
                $builder->where('Bulan', $bulan);
            } else {
                $builder->where('Bulan IS NULL', null, false);
            }
            return $builder->first();
        };

        $row = $findRow();
        if ($row) {
            $target = max((int)$row['UrutanTerakhir'], $urutan);
            if ($target > (int)$row['UrutanTerakhir']) {
                $this->update($row['Id'], ['UrutanTerakhir' => $target]);
            }
            return $target;
        }

        try {
            $this->insert([
                'IdTpq'          => $idTpqStr,
                'IdKategori'     => $idKategori,
                'Tahun'          => $tahun,
                'Bulan'          => $bulan,
                'UrutanTerakhir' => $urutan,
            ]);
            return $urutan;
        } catch (\Throwable $e) {
            $row = $findRow();
            if ($row) {
                $target = max((int)$row['UrutanTerakhir'], $urutan);
                if ($target > (int)$row['UrutanTerakhir']) {
                    $this->update($row['Id'], ['UrutanTerakhir' => $target]);
                }
                return $target;
            }
            throw $e;
        }
    }

    /**
     * Simulasi nomor urut berikutnya dengan memperhitungkan counter tbl_surat_nomor & MAX(UrutanNomor) di tbl_surat
     */
    public function peekNextUrutan($idTpq, int $idKategori, int $tahun, ?int $bulan = null): int
    {
        $idTpqStr = ($idTpq !== null && $idTpq !== '') ? (string)$idTpq : '0';

        $builder = $this->where('IdTpq', $idTpqStr)
                        ->where('IdKategori', $idKategori)
                        ->where('Tahun', $tahun);
        if ($bulan !== null) {
            $builder->where('Bulan', $bulan);
        } else {
            $builder->where('Bulan IS NULL', null, false);
        }
        $row = $builder->first();
        $fromCounter = $row ? (int)$row['UrutanTerakhir'] : 0;

        $suratBuilder = $this->db->table('tbl_surat')
            ->selectMax('UrutanNomor', 'max_urutan')
            ->where('IdTpq', $idTpqStr)
            ->where('IdKategori', $idKategori)
            ->where('Tahun', $tahun)
            ->where('JenisSurat', 'Keluar')
            ->whereNotIn('Status', ['Draft', 'Dibatalkan']);
        if ($bulan !== null) {
            $suratBuilder->where('Bulan', $bulan);
        }
        $maxRow = $suratBuilder->get()->getRowArray();
        $fromSurat = $maxRow && !empty($maxRow['max_urutan']) ? (int)$maxRow['max_urutan'] : 0;

        return max($fromCounter, $fromSurat) + 1;
    }

    /**
     * Reset counter nomor
     */
    public function resetCounter(int $id): bool
    {
        return $this->update($id, ['UrutanTerakhir' => 0]);
    }

    /**
     * Ambil data penomoran dengan info kategori dan TPQ
     */
    public function getAllWithDetails($idTpq = null): array
    {
        $builder = $this->select('tbl_surat_nomor.*, k.NamaKategori, k.Kode as KodeKategori, t.NamaTpq')
                        ->join('tbl_surat_kategori k', 'k.Id = tbl_surat_nomor.IdKategori', 'left')
                        ->join('tbl_tpq t', 't.IdTpq = tbl_surat_nomor.IdTpq', 'left');

        if (!empty($idTpq)) {
            $builder->where('tbl_surat_nomor.IdTpq', $idTpq);
        }

        return $builder->orderBy('tbl_surat_nomor.Tahun', 'DESC')
                       ->orderBy('tbl_surat_nomor.Bulan', 'DESC')
                       ->findAll();
    }
}
