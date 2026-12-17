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
     * Ambil data cakupan pendaftaran guru lintas list berdasarkan Tahun Pengajuan & filter relevan.
     * Bersifat informatif (tidak memblokir): menampilkan posisi guru di list ini, list lain,
     * belum terdaftar, label perhatian PNS/P3K, dan status kosong.
     */
    public function getCoverageData(array $filters = []): array
    {
        helper(['text_format', 'nilai']);
        $db = \Config\Database::connect();

        $tahun        = trim((string) ($filters['tahun'] ?? ''));
        $activeListId = (int) ($filters['activeListId'] ?? 0);
        $kabupaten    = trim((string) ($filters['kabupaten'] ?? ''));
        $idTpq        = trim((string) ($filters['idTpq'] ?? ''));
        $statusGuru   = isset($filters['statusGuru']) ? trim((string) $filters['statusGuru']) : '1';

        // 1. Ambil semua list non-arsip untuk tahun pengajuan (dan daftar tahun tersedia)
        $allLists = $db->table('tbl_insentif_list')
            ->where('Status !=', 'arsip')
            ->orderBy('TahunAnggaran', 'DESC')
            ->orderBy('Urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $yearsMap = [];
        foreach ($allLists as $l) {
            $th = trim((string) ($l['TahunAnggaran'] ?? ''));
            if ($th !== '') {
                $yearsMap[$th] = true;
            }
        }
        $availableYears = array_keys($yearsMap);
        if ($tahun === '' && !empty($availableYears)) {
            $tahun = (string) $availableYears[0];
        }

        $listsInYear = [];
        $listMap = [];
        foreach ($allLists as $l) {
            if ($tahun === '' || (string) ($l['TahunAnggaran'] ?? '') === $tahun) {
                $listsInYear[] = [
                    'id'            => (int) $l['id'],
                    'NamaList'      => $l['NamaList'],
                    'Level'         => $l['Level'],
                    'TahunAnggaran' => $l['TahunAnggaran'],
                    'Status'        => $l['Status'],
                ];
                $listMap[(int) $l['id']] = $l;
            }
        }

        // 2. Map kategori (status_kepegawaian & peran)
        $katRows = $db->table('tbl_insentif_kategori')->get()->getResultArray();
        $katMap  = [];
        foreach ($katRows as $k) {
            $katMap[(int) $k['id']] = $k;
        }

        // 3. Ambil seluruh keanggotaan peserta di list-list pada tahun terpilih
        $membershipsByGuru = [];
        $listIdsInYear = array_keys($listMap);
        if (!empty($listIdsInYear)) {
            $pesertaRows = $db->table('tbl_insentif_peserta')
                ->whereIn('IdList', $listIdsInYear)
                ->get()
                ->getResultArray();

            foreach ($pesertaRows as $p) {
                $gid    = (string) $p['IdGuru'];
                $lid    = (int) $p['IdList'];
                $lInfo  = $listMap[$lid] ?? null;
                if (!$lInfo) {
                    continue;
                }
                $kSt = !empty($p['IdKategoriStatus']) ? ($katMap[(int) $p['IdKategoriStatus']] ?? null) : null;
                $kPr = !empty($p['IdKategoriPeran']) ? ($katMap[(int) $p['IdKategoriPeran']] ?? null) : null;

                $membershipsByGuru[$gid][] = [
                    'idList'      => $lid,
                    'namaList'    => $lInfo['NamaList'],
                    'level'       => $lInfo['Level'],
                    'peranId'     => $kPr ? (int) $kPr['id'] : null,
                    'peranNama'   => $kPr['Nama'] ?? '',
                    'peranWarna'  => $kPr['Warna'] ?? 'secondary',
                    'statusId'    => $kSt ? (int) $kSt['id'] : null,
                    'statusKode'  => $kSt['Kode'] ?? '',
                    'statusNama'  => $kSt['Nama'] ?? '',
                    'statusWarna' => $kSt['Warna'] ?? 'secondary',
                ];
            }
        }

        // 4. Ambil data TPQ & map status kepegawaian global (tbl_tools)
        $tpqMap = [];
        foreach ($db->table('tbl_tpq')->select('IdTpq, NamaTpq, KelurahanDesa')->get()->getResultArray() as $t) {
            $tpqMap[(string) $t['IdTpq']] = $t;
        }
        $globalStatusMap = self::getGuruStatusPegMap();

        // 5. Query guru sesuai scope filter
        $gBuilder = $db->table('tbl_guru')
            ->select('IdGuru, Nama, IdTpq, Status, JenisPenerimaInsentif, Kabupaten, Provinsi, NoHp, NoRekBpr, NoRekRiauKepri');

        if ($statusGuru === '1') {
            $gBuilder->where('Status', '1');
        } elseif ($statusGuru === '0') {
            $gBuilder->where('Status !=', '1');
        }
        if ($kabupaten !== '') {
            $gBuilder->where('LOWER(TRIM(Kabupaten))', strtolower($kabupaten));
        }
        if ($idTpq !== '') {
            $gBuilder->where('IdTpq', $idTpq);
        }

        $guruRows = $gBuilder->orderBy('Nama', 'ASC')->get()->getResultArray();

        // 5b. Ambil master berkas aktif & berkas yang sudah diupload tiap guru di tbl_guru_berkas
        $berkasMasterRows = $db->table('tbl_insentif_berkas_master')
            ->where('Aktif', 1)
            ->orderBy('Urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $guruIdsAll = array_map(static fn($r) => (string) $r['IdGuru'], $guruRows);
        $berkasByGuru = [];
        if (!empty($guruIdsAll)) {
            $gbRows = $db->table('tbl_guru_berkas')
                ->whereIn('IdGuru', $guruIdsAll)
                ->where('Status', 1)
                ->get()
                ->getResultArray();
            foreach ($gbRows as $gb) {
                $berkasByGuru[(string) $gb['IdGuru']][] = $gb;
            }
        }

        $summary = [
            'totalGuru'            => 0,
            'inActiveListCount'    => 0,
            'inOtherListOnlyCount' => 0,
            'unregisteredCount'    => 0,
            'pnsPerhatianCount'    => 0,
            'statusKosongCount'    => 0,
        ];

        $rows = [];
        foreach ($guruRows as $g) {
            $gid         = (string) $g['IdGuru'];
            $tid         = (string) ($g['IdTpq'] ?? '');
            $tpqInfo     = $tpqMap[$tid] ?? null;
            $namaTpq     = $tpqInfo && !empty($tpqInfo['NamaTpq']) ? toTitleCase((string) $tpqInfo['NamaTpq']) : '-';
            $kelTpq      = $tpqInfo && !empty($tpqInfo['KelurahanDesa']) ? toTitleCase((string) $tpqInfo['KelurahanDesa']) : '-';
            $memberships = $membershipsByGuru[$gid] ?? [];

            $inActiveList = false;
            $inOtherList  = false;
            $statusPegId    = null;
            $statusPegKode  = '';
            $statusPegNama  = '';
            $statusPegWarna = 'secondary';

            foreach ($memberships as $m) {
                if ($activeListId > 0 && $m['idList'] === $activeListId) {
                    $inActiveList = true;
                    if (!empty($m['statusId'])) {
                        $statusPegId    = $m['statusId'];
                        $statusPegKode  = $m['statusKode'];
                        $statusPegNama  = $m['statusNama'];
                        $statusPegWarna = $m['statusWarna'];
                    }
                } else {
                    $inOtherList = true;
                }
            }

            // Jika belum dapat status kepegawaian dari list aktif, ambil dari list lain
            if ($statusPegId === null) {
                foreach ($memberships as $m) {
                    if (!empty($m['statusId'])) {
                        $statusPegId    = $m['statusId'];
                        $statusPegKode  = $m['statusKode'];
                        $statusPegNama  = $m['statusNama'];
                        $statusPegWarna = $m['statusWarna'];
                        break;
                    }
                }
            }

            // Fallback ke map status kepegawaian global di tbl_tools (untuk guru yang belum masuk list manapun)
            if ($statusPegId === null && !empty($globalStatusMap[$gid])) {
                $mappedId = (int) $globalStatusMap[$gid];
                if (isset($katMap[$mappedId])) {
                    $statusPegId    = $mappedId;
                    $statusPegKode  = (string) ($katMap[$mappedId]['Kode'] ?? '');
                    $statusPegNama  = (string) ($katMap[$mappedId]['Nama'] ?? '');
                    $statusPegWarna = (string) ($katMap[$mappedId]['Warna'] ?? 'secondary');
                }
            }

            $isUnregistered = empty($memberships);
            $isOtherOnly    = (!$inActiveList && $inOtherList);
            $isStatusKosong = ($statusPegNama === '');
            $isPnsPerhatian = ($statusPegKode === 'pns_p3k')
                || (stripos($statusPegNama, 'pns') !== false && stripos($statusPegNama, 'non') === false);

            $summary['totalGuru']++;
            if ($inActiveList) {
                $summary['inActiveListCount']++;
            } elseif ($inOtherList) {
                $summary['inOtherListOnlyCount']++;
            } else {
                $summary['unregisteredCount']++;
            }
            if ($isPnsPerhatian) {
                $summary['pnsPerhatianCount']++;
            }
            if ($isStatusKosong) {
                $summary['statusKosongCount']++;
            }

            $guruBerkasList = $berkasByGuru[$gid] ?? [];
            $berkasTersedia = [];
            $berkasBelum    = [];
            foreach ($berkasMasterRows as $bm) {
                $matchedBerkas = $this->findMatchingActiveBerkas(
                    $guruBerkasList,
                    (string) ($bm['MapNamaBerkas'] ?? ''),
                    isset($bm['MapDataBerkas']) ? (string) $bm['MapDataBerkas'] : null
                );
                $lblBerkas = (string) ($bm['NamaBerkas'] ?? '');
                if ($matchedBerkas !== null) {
                    $berkasTersedia[] = $lblBerkas;
                } else {
                    $berkasBelum[] = $lblBerkas;
                }
            }

            $rows[] = [
                'IdGuru'          => $gid,
                'Nama'            => formatNamaGuru((string) ($g['Nama'] ?? '')),
                'IdTpq'           => $tid,
                'NamaTpq'         => $namaTpq,
                'KelurahanTpq'    => $kelTpq,
                'StatusGuru'      => ((string) ($g['Status'] ?? '0') === '1') ? '1' : '0',
                'JenisLama'       => trim((string) ($g['JenisPenerimaInsentif'] ?? '')),
                'Kabupaten'       => !empty($g['Kabupaten']) ? toTitleCase((string) $g['Kabupaten']) : '-',
                'statusPegId'     => $statusPegId,
                'statusPegNama'   => $statusPegNama,
                'statusPegWarna'  => $statusPegWarna,
                'memberships'     => $memberships,
                'inActiveList'    => $inActiveList,
                'inOtherList'     => $inOtherList,
                'isOtherOnly'     => $isOtherOnly,
                'isUnregistered'  => $isUnregistered,
                'isPnsPerhatian'  => $isPnsPerhatian,
                'isStatusKosong'  => $isStatusKosong,
                'berkasTersedia'  => $berkasTersedia,
                'berkasBelum'     => $berkasBelum,
            ];
        }

        usort($rows, static function (array $a, array $b): int {
            $cmpTpq = strcasecmp($a['NamaTpq'], $b['NamaTpq']);
            if ($cmpTpq !== 0) {
                return $cmpTpq;
            }
            return strcasecmp($a['Nama'], $b['Nama']);
        });

        return [
            'tahun'          => $tahun,
            'activeListId'   => $activeListId,
            'availableYears' => $availableYears,
            'listsInYear'    => $listsInYear,
            'summary'        => $summary,
            'rows'           => $rows,
        ];
    }

    /**
     * Ambil map status kepegawaian guru (IdGuru => IdKategoriStatus) dari tbl_tools (tanpa migrasi).
     */
    public static function getGuruStatusPegMap(): array
    {
        try {
            $db  = \Config\Database::connect();
            $row = $db->table('tbl_tools')
                ->where('IdTpq', 'default')
                ->where('SettingKey', 'guru_insentif_status_peg_map')
                ->get()
                ->getRowArray();
            if (!$row || empty($row['SettingValue'])) {
                return [];
            }
            $decoded = json_decode((string) $row['SettingValue'], true);
            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Simpan status kepegawaian guru ke tbl_tools dan sinkronkan ke tbl_insentif_peserta bila sudah terdaftar.
     */
    public static function saveGuruStatusPeg(string $idGuru, ?int $idKategoriStatus): bool
    {
        $idGuru = trim($idGuru);
        if ($idGuru === '') {
            return false;
        }
        $db  = \Config\Database::connect();
        $map = self::getGuruStatusPegMap();

        if ($idKategoriStatus !== null && $idKategoriStatus > 0) {
            $map[$idGuru] = $idKategoriStatus;
        } else {
            unset($map[$idGuru]);
        }

        $json = json_encode($map, JSON_UNESCAPED_UNICODE);
        $now  = date('Y-m-d H:i:s');
        $existing = $db->table('tbl_tools')
            ->where('IdTpq', 'default')
            ->where('SettingKey', 'guru_insentif_status_peg_map')
            ->get()
            ->getRowArray();

        if ($existing) {
            $db->table('tbl_tools')->where('id', $existing['id'])->update([
                'SettingValue' => $json,
                'SettingType'  => 'json',
                'UpdatedAt'    => $now,
            ]);
        } else {
            $db->table('tbl_tools')->insert([
                'IdTpq'        => 'default',
                'SettingKey'   => 'guru_insentif_status_peg_map',
                'SettingValue' => $json,
                'SettingType'  => 'json',
                'Description'  => 'Map status kepegawaian guru (PNS/P3K, Non PNS/P3K, dll.) untuk modul Cakupan Guru Insentif',
                'CreatedAt'    => $now,
                'UpdatedAt'    => $now,
            ]);
        }

        // Sinkronkan juga ke seluruh baris peserta guru ini di tbl_insentif_peserta
        $db->table('tbl_insentif_peserta')
            ->where('IdGuru', $idGuru)
            ->update([
                'IdKategoriStatus' => ($idKategoriStatus !== null && $idKategoriStatus > 0) ? $idKategoriStatus : null,
                'updated_at'       => $now,
            ]);

        return true;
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
