<?php

namespace App\Models;

use CodeIgniter\Model;

class InsentifPembagianModel extends Model
{
    protected $table         = 'tbl_insentif_pembagian';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'Tahun',
        'NamaPeriode',
        'JumlahBulan',
        'SumberJson',
        'TotalKuotaTpq',
        'TambahanPembagiKas',
        'TotalPembagiB2',
        'TotalDanaC1',
        'NominalRataC2',
        'PembulatanStep',
        'InsentifAkhirC3',
        'KasFkpqPerGuru',
        'TotalKasFkpq',
        'TemplatePesanWa',
        'StatusPeriode',
        'CreatedBy',
    ];

    public function getKuotaByTahun(int $tahun): array
    {
        $rows = $this->db->table('tbl_insentif_kuota_tpq')
            ->where('Tahun', $tahun)
            ->get()
            ->getResultArray();
        $map = [];
        foreach ($rows as $r) {
            $map[(string) $r['IdTpq']] = $r;
        }
        return $map;
    }

    public function upsertKuota(int $tahun, string $idTpq, int $kuota, int $isHighlight, string $catatan, string $updatedBy): bool
    {
        $tbl = $this->db->table('tbl_insentif_kuota_tpq');
        $existing = $tbl->where(['Tahun' => $tahun, 'IdTpq' => $idTpq])->get()->getRowArray();
        $now = date('Y-m-d H:i:s');
        $payload = [
            'Tahun'       => $tahun,
            'IdTpq'       => $idTpq,
            'Kuota'       => max(0, $kuota),
            'IsHighlight' => $isHighlight ? 1 : 0,
            'Catatan'     => $catatan !== '' ? $catatan : null,
            'UpdatedBy'   => $updatedBy,
            'updated_at'  => $now,
        ];

        if ($existing) {
            return (bool) $tbl->where('id', $existing['id'])->update($payload);
        }

        $payload['created_at'] = $now;
        return (bool) $tbl->insert($payload);
    }

    public function copyKuotaTahun(int $fromTahun, int $toTahun, string $updatedBy): int
    {
        $src = $this->getKuotaByTahun($fromTahun);
        $count = 0;
        foreach ($src as $idTpq => $row) {
            if ($this->upsertKuota(
                $toTahun,
                (string) $idTpq,
                (int) $row['Kuota'],
                (int) $row['IsHighlight'],
                (string) ($row['Catatan'] ?? ''),
                $updatedBy
            )) {
                $count++;
            }
        }
        return $count;
    }

    public function getSettlementByPembagian(int $idPembagian): array
    {
        return $this->db->table('tbl_insentif_pembagian_tpq p')
            ->select('p.*, t.NamaTpq, t.KelurahanDesa')
            ->join('tbl_tpq t', 't.IdTpq = p.IdTpq', 'left')
            ->where('p.IdPembagian', $idPembagian)
            ->orderBy('t.NamaTpq', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function syncSettlementRows(int $idPembagian, array $rows, string $updatedBy): void
    {
        $tbl = $this->db->table('tbl_insentif_pembagian_tpq');
        $existingRows = $tbl->where('IdPembagian', $idPembagian)->get()->getResultArray();
        $existingMap = [];
        foreach ($existingRows as $er) {
            $existingMap[(string) $er['IdTpq']] = $er;
        }

        $now = date('Y-m-d H:i:s');
        $seenTpq = [];

        foreach ($rows as $r) {
            $idTpq = (string) $r['IdTpq'];
            $seenTpq[] = $idTpq;
            $payload = [
                'IdPembagian'           => $idPembagian,
                'IdTpq'                 => $idTpq,
                'KuotaTpq'              => (int) $r['KuotaTpq'],
                'JumlahPenerimaKab'     => (int) $r['JumlahPenerimaKab'],
                'RincianSumberJson'     => json_encode($r['RincianSumber'] ?? [], JSON_UNESCAPED_UNICODE),
                'TotalSetorPemegangRek' => (int) $r['TotalSetorPemegangRek'],
                'TotalHakNonPenerima'   => (int) $r['TotalHakNonPenerima'],
                'NetoBendahara'         => (int) $r['NetoBendahara'],
                'UpdatedBy'             => $updatedBy,
                'updated_at'            => $now,
            ];

            if (isset($existingMap[$idTpq])) {
                $tbl->where('id', $existingMap[$idTpq]['id'])->update($payload);
            } else {
                $payload['StatusSerahTerima'] = 'Belum';
                $payload['created_at'] = $now;
                $tbl->insert($payload);
            }
        }

        if (!empty($seenTpq)) {
            $tbl->where('IdPembagian', $idPembagian)
                ->whereNotIn('IdTpq', $seenTpq)
                ->delete();
        }
    }

    public function toggleSettlementStatus(int $settlementId, string $updatedBy): ?string
    {
        $tbl = $this->db->table('tbl_insentif_pembagian_tpq');
        $row = $tbl->where('id', $settlementId)->get()->getRowArray();
        if (!$row) {
            return null;
        }
        $next = ($row['StatusSerahTerima'] ?? 'Belum') === 'Lunas' ? 'Belum' : 'Lunas';
        $tbl->where('id', $settlementId)->update([
            'StatusSerahTerima' => $next,
            'TglSerahTerima'    => $next === 'Lunas' ? date('Y-m-d H:i:s') : null,
            'UpdatedBy'         => $updatedBy,
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
        return $next;
    }
}
