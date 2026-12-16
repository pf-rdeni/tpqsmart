<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model peserta insentif guru beserta hidrasi data guru, TPQ, kategori, dan status berkas otomatis.
 */
class InsentifPesertaModel extends Model
{
    protected $table            = 'tbl_insentif_peserta';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'IdList',
        'IdGuru',
        'IdTpq',
        'IdKategoriStatus',
        'IdKategoriPeran',
        'Catatan',
    ];

    /**
     * Ambil peserta satu list lengkap dengan data guru, TPQ, kategori, serta evaluasi
     * kelengkapan berkas otomatis dari tbl_guru_berkas (tanpa SQL JOIN lintas collation).
     */
    public function getHydratedPesertaByList(int $idList, array $requiredBerkas = []): array
    {
        if (!function_exists('formatNamaGuru') || !function_exists('toTitleCase')) {
            helper(['nilai', 'text_format']);
        }
        $pesertaRows = $this->where('IdList', $idList)->findAll();

        $summary = [
            'totalPeserta'    => count($pesertaRows),
            'completeCount'   => 0,
            'incompleteCount' => 0,
            'byStatus'        => ['unassigned' => 0],
            'byPeran'         => ['unassigned' => 0],
            'byBerkas'        => [],
            'byTpq'           => [],
        ];

        foreach ($requiredBerkas as $rb) {
            $bmId = (int) $rb['IdBerkasMaster'];
            $summary['byBerkas'][$bmId] = [
                'IdBerkasMaster' => $bmId,
                'NamaBerkas'     => $rb['NamaBerkas'],
                'ready'          => 0,
                'missing'        => 0,
            ];
        }

        if (empty($pesertaRows)) {
            return ['rows' => [], 'summary' => $summary];
        }

        $guruIds = array_values(array_unique(array_column($pesertaRows, 'IdGuru')));

        $db = \Config\Database::connect();

        // Batch query tbl_guru
        $guruRows = $db->table('tbl_guru')
            ->whereIn('IdGuru', $guruIds)
            ->get()
            ->getResultArray();
        $guruMap = [];
        foreach ($guruRows as $g) {
            $guruMap[$g['IdGuru']] = $g;
        }

        // Batch query tbl_tpq
        $tpqRows = $db->table('tbl_tpq')->get()->getResultArray();
        $tpqMap = [];
        foreach ($tpqRows as $t) {
            $tpqMap[$t['IdTpq']] = $t;
        }

        // Batch query kategori
        $katRows = $db->table('tbl_insentif_kategori')->get()->getResultArray();
        $katMap = [];
        foreach ($katRows as $k) {
            $katMap[(int) $k['id']] = $k;
        }

        // Batch query berkas aktif guru
        $berkasRows = $db->table('tbl_guru_berkas')
            ->whereIn('IdGuru', $guruIds)
            ->where('Status', 1)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        $berkasByGuru = [];
        foreach ($berkasRows as $b) {
            $nb = trim((string) ($b['NamaBerkas'] ?? ''));
            $nf = trim((string) ($b['NamaFile'] ?? ''));
            if ($nb === '' || $nf === '') {
                continue;
            }
            $berkasByGuru[$b['IdGuru']][] = $b;
        }

        $totalRequired = count($requiredBerkas);
        $hydrated = [];

        foreach ($pesertaRows as $p) {
            $idGuru = $p['IdGuru'];
            $guru = $guruMap[$idGuru] ?? [
                'IdGuru'                => $idGuru,
                'Nama'                  => '[Guru tidak ditemukan]',
                'IdTpq'                 => $p['IdTpq'],
                'TempatTugas'           => '-',
                'NoRekBpr'              => null,
                'NoRekRiauKepri'        => null,
                'JenisPenerimaInsentif' => null,
                'Provinsi'              => null,
                'Kabupaten'             => null,
                'Kecamatan'             => null,
                'KelurahanDesa'         => null,
                'NoHp'                  => null,
                'Status'                => '0',
            ];

            $idTpq = !empty($p['IdTpq']) ? $p['IdTpq'] : ($guru['IdTpq'] ?? '');
            $tpq = $tpqMap[$idTpq] ?? null;
            $rawNamaTpq = (string) ($tpq['NamaTpq'] ?? ($guru['TempatTugas'] ?? '-'));
            $rawKelTpq  = (string) ($tpq['KelurahanDesa'] ?? ($guru['KelurahanDesa'] ?? '-'));
            $namaTpq      = $rawNamaTpq !== '-' ? toTitleCase($rawNamaTpq) : '-';
            $kelurahanTpq = $rawKelTpq !== '-' ? toTitleCase($rawKelTpq) : '-';

            if (!empty($guru['Nama']) && $guru['Nama'] !== '[Guru tidak ditemukan]') {
                $guru['Nama'] = formatNamaGuru($guru['Nama']);
            }

            $idKatStatus = !empty($p['IdKategoriStatus']) ? (int) $p['IdKategoriStatus'] : null;
            $idKatPeran = !empty($p['IdKategoriPeran']) ? (int) $p['IdKategoriPeran'] : null;

            $katStatus = $idKatStatus !== null ? ($katMap[$idKatStatus] ?? null) : null;
            $katPeran = $idKatPeran !== null ? ($katMap[$idKatPeran] ?? null) : null;

            // Sinkronkan label peran untuk kompatibilitas view cetak PDF lama
            if ($katPeran !== null && empty($guru['JenisPenerimaInsentif'])) {
                $guru['JenisPenerimaInsentif'] = $katPeran['Nama'];
            }

            // Evaluasi status ready tiap berkas wajib
            $guruBerkasList = $berkasByGuru[$idGuru] ?? [];
            $berkasStatuses = [];
            $missingLabels = [];
            $readyCount = 0;

            foreach ($requiredBerkas as $rb) {
                $bmId = (int) $rb['IdBerkasMaster'];
                $match = $this->findMatchingActiveBerkas(
                    $guruBerkasList,
                    (string) $rb['MapNamaBerkas'],
                    $rb['MapDataBerkas'] !== null ? (string) $rb['MapDataBerkas'] : null
                );

                $isReady = $match !== null;
                if ($isReady) {
                    $readyCount++;
                    $summary['byBerkas'][$bmId]['ready']++;
                } else {
                    $missingLabels[] = $rb['NamaBerkas'];
                    $summary['byBerkas'][$bmId]['missing']++;
                }

                $berkasStatuses[$bmId] = [
                    'IdBerkasMaster' => $bmId,
                    'NamaBerkas'     => $rb['NamaBerkas'],
                    'mapNamaBerkas'  => (string) $rb['MapNamaBerkas'],
                    'mapDataBerkas'  => (string) ($rb['MapDataBerkas'] ?? ''),
                    'ready'          => $isReady,
                    'berkasId'       => isset($match['id']) ? (int) $match['id'] : null,
                    'fileExists'     => $isReady && is_file(FCPATH . 'uploads/berkas/' . $match['NamaFile']),
                    'namaFile'       => $match['NamaFile'] ?? null,
                    'fileUrl'        => $isReady ? base_url('uploads/berkas/' . $match['NamaFile']) : null,
                ];
            }

            $isComplete = ($totalRequired === 0) || ($readyCount === $totalRequired);
            if ($isComplete) {
                $summary['completeCount']++;
            } else {
                $summary['incompleteCount']++;
            }

            if ($idKatStatus !== null) {
                $summary['byStatus'][$idKatStatus] = ($summary['byStatus'][$idKatStatus] ?? 0) + 1;
            } else {
                $summary['byStatus']['unassigned']++;
            }

            if ($idKatPeran !== null) {
                $summary['byPeran'][$idKatPeran] = ($summary['byPeran'][$idKatPeran] ?? 0) + 1;
            } else {
                $summary['byPeran']['unassigned']++;
            }

            $tpqKey = $idTpq !== '' ? (string) $idTpq : 'UNASSIGNED';
            if (!isset($summary['byTpq'][$tpqKey])) {
                $summary['byTpq'][$tpqKey] = [
                    'IdTpq'         => $tpqKey,
                    'NamaTpq'       => $namaTpq,
                    'KelurahanDesa' => $kelurahanTpq,
                    'total'         => 0,
                    'complete'      => 0,
                ];
            }
            $summary['byTpq'][$tpqKey]['total']++;
            if ($isComplete) {
                $summary['byTpq'][$tpqKey]['complete']++;
            }

            $hydrated[] = [
                'id'               => (int) $p['id'],
                'IdList'           => (int) $p['IdList'],
                'IdGuru'           => $idGuru,
                'IdTpq'            => $idTpq,
                'NamaTpq'          => $namaTpq,
                'KelurahanTpq'     => $kelurahanTpq,
                'IdKategoriStatus' => $idKatStatus,
                'IdKategoriPeran'  => $idKatPeran,
                'katStatus'        => $katStatus,
                'katPeran'         => $katPeran,
                'namaStatus'       => $katStatus['Nama'] ?? '',
                'namaPeran'        => $katPeran['Nama'] ?? '',
                'Catatan'          => $p['Catatan'] ?? '',
                'guru'             => $guru,
                'berkasStatuses'   => $berkasStatuses,
                'missingLabels'    => $missingLabels,
                'readyCount'       => $readyCount,
                'totalRequired'    => $totalRequired,
                'isComplete'       => $isComplete,
            ];
        }

        usort($hydrated, static function (array $a, array $b): int {
            $cmpTpq = strcasecmp((string) $a['NamaTpq'], (string) $b['NamaTpq']);
            if ($cmpTpq !== 0) {
                return $cmpTpq;
            }
            return strcasecmp((string) ($a['guru']['Nama'] ?? ''), (string) ($b['guru']['Nama'] ?? ''));
        });

        uasort($summary['byTpq'], static function (array $a, array $b): int {
            return strcasecmp((string) $a['NamaTpq'], (string) $b['NamaTpq']);
        });

        return [
            'rows'    => $hydrated,
            'summary' => $summary,
        ];
    }

    /**
     * Hitung jumlah peserta dan progres kelengkapan berkas untuk daftar list (halaman Ikhtisar & Badge Tab).
     */
    public function getListSummaryMap(array $lists): array
    {
        if (empty($lists)) {
            return [];
        }

        $listBerkasModel = new InsentifListBerkasModel();
        $result = [];

        foreach ($lists as $list) {
            $idList = (int) $list['id'];
            $cekBerkas = !empty($list['CekBerkas']);
            $requiredBerkas = $cekBerkas ? $listBerkasModel->getBerkasForList($idList) : [];
            $hydrated = $this->getHydratedPesertaByList($idList, $requiredBerkas);
            $result[$idList] = [
                'totalPeserta'    => $hydrated['summary']['totalPeserta'],
                'completeCount'   => $hydrated['summary']['completeCount'],
                'incompleteCount' => $hydrated['summary']['incompleteCount'],
                'requiredCount'   => count($requiredBerkas),
            ];
        }

        return $result;
    }

    /**
     * Cari kecocokan berkas aktif di tbl_guru_berkas dan pastikan file fisik tersedia.
     */
    private function findMatchingActiveBerkas(array $guruBerkasList, string $mapNama, ?string $mapData): ?array
    {
        $targetNama = trim($mapNama);
        $targetData = $mapData !== null ? trim($mapData) : '';

        foreach ($guruBerkasList as $row) {
            $rowNama = trim((string) ($row['NamaBerkas'] ?? ''));
            if (strcasecmp($rowNama, $targetNama) !== 0) {
                continue;
            }

            if ($targetData !== '') {
                $rowData = trim((string) ($row['DataBerkas'] ?? ''));
                if (strcasecmp($rowData, $targetData) !== 0) {
                    continue;
                }
            }

            $namaFile = trim((string) ($row['NamaFile'] ?? ''));
            if ($namaFile !== '') {
                return $row;
            }
        }

        return null;
    }
}
