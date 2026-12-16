<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model untuk master jenis berkas persyaratan insentif.
 */
class InsentifBerkasMasterModel extends Model
{
    protected $table            = 'tbl_insentif_berkas_master';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'Kode',
        'NamaBerkas',
        'MapNamaBerkas',
        'MapDataBerkas',
        'Keterangan',
        'Urutan',
        'IsDefault',
        'Aktif',
    ];

    /**
     * Ambil daftar master berkas terurut.
     */
    public function getAllOrdered(bool $activeOnly = false): array
    {
        $builder = $this->orderBy('Urutan', 'ASC')
            ->orderBy('id', 'ASC');

        if ($activeOnly) {
            $builder->where('Aktif', 1);
        }

        return $builder->findAll();
    }

    /**
     * Sinkronisasi otomatis jenis berkas dari Lampiran Custom Guru (tbl_tools)
     * dan jenis berkas yang sudah diunggah di tbl_guru_berkas ke tbl_insentif_berkas_master.
     */
    public function autoSyncFromLampiranAndBerkas(): int
    {
        $existing = $this->findAll();
        $existingPairs = [];
        $maxUrutan = 0;

        foreach ($existing as $ex) {
            $pairKey = strtolower(trim((string) $ex['MapNamaBerkas']) . '||' . trim((string) ($ex['MapDataBerkas'] ?? '')));
            $existingPairs[$pairKey] = true;
            if ((int) $ex['Urutan'] > $maxUrutan) {
                $maxUrutan = (int) $ex['Urutan'];
            }
        }

        $candidates = [];

        // 1. Dari pengaturan Berkas Lampiran Custom Admin (tbl_tools)
        $toolsModel = new ToolsModel();
        $rawCustom = $toolsModel->getSetting('default', 'guru_berkas_lampiran_custom');
        if (is_array($rawCustom)) {
            foreach ($rawCustom as $row) {
                if (!is_array($row) || empty($row['nama'])) {
                    continue;
                }
                $nama = trim((string) $row['nama']);
                if ($nama === '') {
                    continue;
                }
                $deskripsi = trim((string) ($row['deskripsi'] ?? ''));
                $aktif = (!isset($row['aktif']) || (bool) $row['aktif']) ? 1 : 0;

                $candidates[] = [
                    'NamaBerkas'    => $nama,
                    'MapNamaBerkas' => $nama,
                    'MapDataBerkas' => null,
                    'Keterangan'    => $deskripsi !== '' ? $deskripsi : 'Lampiran Custom Guru',
                    'Aktif'         => $aktif,
                ];
            }
        }

        // 2. Dari jenis berkas aktual pada tbl_guru_berkas
        $db = \Config\Database::connect();
        $distinctRows = $db->table('tbl_guru_berkas')
            ->select('NamaBerkas, DataBerkas')
            ->where("TRIM(COALESCE(NamaBerkas, '')) !=", '')
            ->groupBy('NamaBerkas, DataBerkas')
            ->get()
            ->getResultArray();

        foreach ($distinctRows as $dr) {
            $nb = trim((string) $dr['NamaBerkas']);
            $dbVal = trim((string) ($dr['DataBerkas'] ?? ''));
            $label = $dbVal !== '' ? ($nb . ' (' . $dbVal . ')') : $nb;
            $candidates[] = [
                'NamaBerkas'    => $label,
                'MapNamaBerkas' => $nb,
                'MapDataBerkas' => $dbVal !== '' ? $dbVal : null,
                'Keterangan'    => 'Berkas Upload Guru',
                'Aktif'         => 1,
            ];
        }

        $added = 0;
        foreach ($candidates as $cand) {
            $pairKey = strtolower(trim($cand['MapNamaBerkas']) . '||' . trim((string) ($cand['MapDataBerkas'] ?? '')));
            if (isset($existingPairs[$pairKey])) {
                continue;
            }
            $existingPairs[$pairKey] = true;

            $kode = url_title($cand['MapNamaBerkas'] . ($cand['MapDataBerkas'] ? '_' . $cand['MapDataBerkas'] : ''), '_', true);
            $baseKode = $kode !== '' ? $kode : 'berkas';
            if ($kode === '') {
                $kode = $baseKode;
            }
            $suffix = 1;
            while ($this->where('Kode', $kode)->first()) {
                $kode = $baseKode . '_' . $suffix++;
            }

            $this->insert([
                'Kode'          => $kode,
                'NamaBerkas'    => $cand['NamaBerkas'],
                'MapNamaBerkas' => $cand['MapNamaBerkas'],
                'MapDataBerkas' => $cand['MapDataBerkas'],
                'Keterangan'    => $cand['Keterangan'],
                'Urutan'        => ++$maxUrutan,
                'IsDefault'     => 0,
                'Aktif'         => $cand['Aktif'],
            ]);
            $added++;
        }

        return $added;
    }
}
