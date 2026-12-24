<?php

namespace App\Controllers\Backend;

use App\Controllers\BaseController;
use App\Libraries\InsentifExcelConfig;
use App\Libraries\InsentifSuratConfig;
use App\Models\FkpqModel;
use App\Models\GuruModel;
use App\Models\HelpFunctionModel;
use App\Models\InsentifBerkasMasterModel;
use App\Models\InsentifKategoriModel;
use App\Models\InsentifListBerkasModel;
use App\Models\InsentifListModel;
use App\Models\InsentifPesertaModel;
use App\Models\ToolsModel;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Controller Admin untuk pengelolaan Daftar Peserta Insentif Guru Dinamis
 * (Provinsi / Kabupaten / Lainnya), Kategori Dinamis, dan Cek Kelengkapan Berkas.
 */
class InsentifPeserta extends BaseController
{
    protected InsentifListModel $listModel;
    protected InsentifKategoriModel $kategoriModel;
    protected InsentifPesertaModel $pesertaModel;
    protected InsentifBerkasMasterModel $berkasMasterModel;
    protected InsentifListBerkasModel $listBerkasModel;
    protected GuruModel $guruModel;
    protected HelpFunctionModel $helpFunction;
    protected ToolsModel $toolsModel;

    public function __construct()
    {
        $this->listModel         = new InsentifListModel();
        $this->kategoriModel     = new InsentifKategoriModel();
        $this->pesertaModel      = new InsentifPesertaModel();
        $this->berkasMasterModel = new InsentifBerkasMasterModel();
        $this->listBerkasModel   = new InsentifListBerkasModel();
        $this->guruModel         = new GuruModel();
        $this->helpFunction      = new HelpFunctionModel();
        $this->toolsModel        = new ToolsModel();
    }

    /**
     * Halaman utama Daftar Peserta Insentif (khusus Admin).
     */
    public function index()
    {
        if ($deny = $this->guardAdmin(false)) {
            return $deny;
        }

        // Otomatis sinkronkan jenis berkas baru dari Lampiran Guru & tbl_guru_berkas
        $this->berkasMasterModel->autoSyncFromLampiranAndBerkas();

        $lists = $this->listModel->getAllListsOrdered();
        $listSummaryMap = $this->pesertaModel->getListSummaryMap($lists);

        $requestedList = (string) ($this->request->getGet('list') ?? '');
        $requestedYear = trim((string) ($this->request->getGet('tahun') ?? ''));
        $activeList = null;
        $isOverview = false;

        // Daftar tahun anggaran yang tersedia (untuk filter tahun)
        $filterYears = [];
        foreach ($lists as $l) {
            if (!empty($l['TahunAnggaran'])) {
                $filterYears[(string) $l['TahunAnggaran']] = true;
            }
        }
        $filterYears = array_keys($filterYears);
        rsort($filterYears);
        $filterYears = array_map('strval', $filterYears);

        if ($requestedList !== '' && ctype_digit($requestedList)) {
            $reqId = (int) $requestedList;
            foreach ($lists as $l) {
                if ((int) $l['id'] === $reqId) {
                    $activeList = $l;
                    break;
                }
            }
        }

        // Tentukan tahun terpilih: ikut list yang dibuka, lalu ?tahun=, lalu tahun terakhir yang punya list aktif
        if ($activeList !== null) {
            $selectedYear = (string) $activeList['TahunAnggaran'];
        } elseif ($requestedYear === 'all' || in_array($requestedYear, $filterYears, true)) {
            $selectedYear = $requestedYear;
        } else {
            $activeYears = [];
            foreach ($lists as $l) {
                if (($l['Status'] ?? '') === 'aktif' && !empty($l['TahunAnggaran'])) {
                    $activeYears[] = (int) $l['TahunAnggaran'];
                }
            }
            $selectedYear = !empty($activeYears)
                ? (string) max($activeYears)
                : ($filterYears[0] ?? 'all');
        }

        $filteredLists = $selectedYear === 'all'
            ? $lists
            : array_values(array_filter($lists, static fn($l) => (string) ($l['TahunAnggaran'] ?? '') === $selectedYear));

        if ($activeList !== null) {
            // list dibuka langsung via ?list=ID
        } elseif ($requestedList === 'overview' || ($requestedList !== '' && ctype_digit($requestedList)) || empty($filteredLists)) {
            $isOverview = true;
        } else {
            // Default: buka list aktif pertama pada tahun terpilih
            foreach ($filteredLists as $l) {
                if (($l['Status'] ?? '') === 'aktif') {
                    $activeList = $l;
                    break;
                }
            }
            if ($activeList === null) {
                $activeList = $filteredLists[0];
            }
        }

        $activeTab = (string) ($this->request->getGet('tab') ?? 'peserta');
        if (!in_array($activeTab, ['peserta', 'berkas', 'rekap', 'cakupan'], true)) {
            $activeTab = 'peserta';
        }

        $requiredBerkas = [];
        $requiredBerkasIds = [];
        $hydrated = [
            'rows'    => [],
            'summary' => [
                'totalPeserta'    => 0,
                'completeCount'   => 0,
                'incompleteCount' => 0,
                'byStatus'        => ['unassigned' => 0],
                'byPeran'         => ['unassigned' => 0],
                'byBerkas'        => [],
                'byTpq'           => [],
            ],
        ];

        if ($activeList !== null) {
            $idList = (int) $activeList['id'];
            $allSelectedBerkas = $this->listBerkasModel->getBerkasForList($idList);
            $requiredBerkasIds = array_map(static fn($r) => (int) $r['IdBerkasMaster'], $allSelectedBerkas);
            $requiredBerkas = !empty($activeList['CekBerkas']) ? $allSelectedBerkas : [];
            $hydrated = $this->pesertaModel->getHydratedPesertaByList($idList, $requiredBerkas);
        }

        $kategoriActiveGrouped = $this->kategoriModel->getAllGrouped(true);
        $kategoriAllGrouped    = $this->kategoriModel->getAllGrouped(false);
        $berkasMasterAll       = $this->berkasMasterModel->getAllOrdered(false);
        $berkasMasterActive    = $this->berkasMasterModel->getAllOrdered(true);

        // Distinct wilayah dari tbl_guru untuk filter & form list
        $wilayah = $this->getDistinctWilayah();
        $tpqList = $this->helpFunction->getDataTpq();

        // Info pengaturan cetak lampiran PDF untuk tab Setting Berkas & modal bulk print
        $printCfg = $this->getLampiranPrintConfig();
        $customLampiranAll = $this->getCustomLampiranSettings(false);
        $customLampiranPrint = array_values(array_filter(
            $customLampiranAll,
            static fn($item) => !empty($item['aktif']) && !empty($item['include_in_print'])
        ));

        // Pengaturan dinamis surat (Nomor surat, tahun usulan, tujuan, dll.)
        $fkpqData = (new FkpqModel())->GetData();
        $fkpqRow  = (!empty($fkpqData) && !empty($fkpqData[0])) ? $fkpqData[0] : null;
        $suratLib = new InsentifSuratConfig();
        $suratConfig = $suratLib->getConfig();
        $activeSuratPresetId = $activeList !== null
            ? $suratLib->getPresetIdForList($activeList, $suratConfig)
            : $suratConfig['default_preset_id'];

        $resolvedPresets = [];
        foreach ($suratConfig['presets'] as $pId => $pData) {
            $resolvedPresets[$pId] = $suratLib->resolveForPrint(
                (string) $pId,
                $activeList ? (int) $activeList['id'] : null,
                $fkpqRow
            );
        }

        $excelConfig = InsentifExcelConfig::getConfig();
        $activeExcelPresetId = $activeList !== null
            ? InsentifExcelConfig::getPresetIdForList((int) $activeList['id'], $excelConfig)
            : $excelConfig['default_preset_id'];

        $availableYears = [];
        foreach ($lists as $l) {
            if (($l['Status'] ?? '') !== 'arsip' && !empty($l['TahunAnggaran'])) {
                $availableYears[(string) $l['TahunAnggaran']] = true;
            }
        }
        $availableYears = array_keys($availableYears);
        rsort($availableYears);
        $activeCoverageYear = $activeList !== null && !empty($activeList['TahunAnggaran'])
            ? (string) $activeList['TahunAnggaran']
            : ($selectedYear !== 'all' ? $selectedYear : ($availableYears[0] ?? date('Y')));

        return view('backend/insentif/index', [
            'page_title'            => 'Daftar Peserta Insentif',
            'lists'                 => $lists,
            'filteredLists'         => $filteredLists,
            'filterYears'           => $filterYears,
            'selectedYear'          => $selectedYear,
            'listSummaryMap'        => $listSummaryMap,
            'activeList'            => $activeList,
            'activeListId'          => $activeList ? (int) $activeList['id'] : 0,
            'isOverview'            => $isOverview,
            'activeTab'             => $activeTab,
            'pesertaRows'           => $hydrated['rows'],
            'pesertaSummary'        => $hydrated['summary'],
            'requiredBerkas'        => $requiredBerkas,
            'requiredBerkasIds'     => $requiredBerkasIds,
            'kategoriStatusActive'  => $kategoriActiveGrouped['status_kepegawaian'] ?? [],
            'kategoriPeranActive'   => $kategoriActiveGrouped['peran'] ?? [],
            'kategoriAllGrouped'    => $kategoriAllGrouped,
            'berkasMasterAll'       => $berkasMasterAll,
            'berkasMasterActive'    => $berkasMasterActive,
            'wilayah'               => $wilayah,
            'tpqList'               => $tpqList,
            'lampiranPrintConfig'   => $printCfg,
            'customLampiranAll'     => $customLampiranAll,
            'customLampiranPrint'   => $customLampiranPrint,
            'suratConfig'           => $suratConfig,
            'activeSuratPresetId'   => $activeSuratPresetId,
            'resolvedPresets'       => $resolvedPresets,
            'fkpqRow'               => $fkpqRow,
            'excelConfig'           => $excelConfig,
            'excelAvailableColumns' => InsentifExcelConfig::getAvailableColumns(),
            'excelDateFormats'      => InsentifExcelConfig::getDateFormatOptions(),
            'excelCombineSeps'      => InsentifExcelConfig::getCombineSeparatorOptions(),
            'activeExcelPresetId'   => $activeExcelPresetId,
            'availableYears'        => $availableYears,
            'activeCoverageYear'    => $activeCoverageYear,
        ]);
    }

    /**
     * Buat atau perbarui daftar (list) insentif.
     */
    public function saveList()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $id            = (int) ($this->request->getPost('id') ?? 0);
        $namaList      = trim((string) $this->request->getPost('NamaList'));
        $level         = (string) ($this->request->getPost('Level') ?? 'kabupaten');
        $provinsi      = trim((string) $this->request->getPost('Provinsi'));
        $kabupaten     = trim((string) $this->request->getPost('Kabupaten'));
        $tahunAnggaran = trim((string) ($this->request->getPost('TahunAnggaran') ?? date('Y')));
        $cekBerkas     = $this->request->getPost('CekBerkas') ? 1 : 0;
        $keterangan    = trim((string) $this->request->getPost('Keterangan'));
        $status        = (string) ($this->request->getPost('Status') ?? 'aktif');
        $urutan        = (int) ($this->request->getPost('Urutan') ?? 0);

        if ($namaList === '') {
            return $this->jsonError('Nama list insentif wajib diisi.');
        }
        if (!in_array($level, ['kabupaten', 'provinsi', 'lainnya'], true)) {
            return $this->jsonError('Level insentif tidak valid.');
        }
        if (!in_array($status, ['draft', 'aktif', 'arsip'], true)) {
            return $this->jsonError('Status list tidak valid.');
        }
        if ($tahunAnggaran === '') {
            $tahunAnggaran = date('Y');
        }

        $payload = [
            'NamaList'      => $namaList,
            'Level'         => $level,
            'Provinsi'      => $provinsi !== '' ? $provinsi : null,
            'Kabupaten'     => ($level === 'provinsi') ? null : ($kabupaten !== '' ? $kabupaten : null),
            'TahunAnggaran' => $tahunAnggaran,
            'CekBerkas'     => $cekBerkas,
            'Keterangan'    => $keterangan !== '' ? $keterangan : null,
            'Status'        => $status,
            'Urutan'        => $urutan,
        ];

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            if ($id > 0) {
                $existing = $this->listModel->find($id);
                if (!$existing) {
                    $db->transRollback();
                    return $this->jsonError('Data list tidak ditemukan.', 404);
                }
                $this->listModel->update($id, $payload);
                $savedId = $id;
                $msg = 'Daftar insentif berhasil diperbarui.';
            } else {
                $payload['CreatedBy'] = function_exists('user') && user() ? (string) (user()->username ?? user()->id) : 'admin';
                $this->listModel->insert($payload);
                $savedId = (int) $this->listModel->getInsertID();

                // Auto-seed berkas wajib awal sesuai level saat membuat list baru
                $defaultCodes = [];
                if ($level === 'kabupaten' && $cekBerkas === 1) {
                    $defaultCodes = ['ktp', 'kk', 'rek_bpr'];
                } elseif ($level === 'provinsi' && $cekBerkas === 1) {
                    $defaultCodes = ['ktp', 'kk', 'rek_brk'];
                }

                if (!empty($defaultCodes)) {
                    $bmRows = $this->berkasMasterModel
                        ->whereIn('Kode', $defaultCodes)
                        ->where('Aktif', 1)
                        ->orderBy('Urutan', 'ASC')
                        ->findAll();
                    $ord = 1;
                    foreach ($bmRows as $bm) {
                        $this->listBerkasModel->insert([
                            'IdList'         => $savedId,
                            'IdBerkasMaster' => (int) $bm['id'],
                            'Urutan'         => $ord++,
                        ]);
                    }
                }

                $msg = 'Daftar insentif baru berhasil dibuat.';
            }

            $db->transCommit();
            return $this->response->setJSON([
                'success' => true,
                'message' => $msg,
                'id'      => $savedId,
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'InsentifPeserta::saveList error: ' . $e->getMessage());
            return $this->jsonError('Gagal menyimpan daftar insentif: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Duplikasi list beserta setting berkas dan opsional peserta di dalamnya.
     */
    public function duplicateList($id)
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $source = $this->listModel->find((int) $id);
        if (!$source) {
            return $this->jsonError('List sumber tidak ditemukan.', 404);
        }

        $namaBaru     = trim((string) $this->request->getPost('NamaList'));
        $tahunBaru    = trim((string) ($this->request->getPost('TahunAnggaran') ?? $source['TahunAnggaran']));
        $copyPeserta  = (int) ($this->request->getPost('CopyPeserta') ?? 1) === 1;

        if ($namaBaru === '') {
            $namaBaru = $source['NamaList'] . ' (Salinan)';
        }

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            $this->listModel->insert([
                'NamaList'      => $namaBaru,
                'Level'         => $source['Level'],
                'Provinsi'      => $source['Provinsi'],
                'Kabupaten'     => $source['Kabupaten'],
                'TahunAnggaran' => $tahunBaru !== '' ? $tahunBaru : date('Y'),
                'CekBerkas'     => (int) $source['CekBerkas'],
                'Keterangan'    => $source['Keterangan'],
                'Status'        => 'aktif',
                'Urutan'        => (int) $source['Urutan'],
                'CreatedBy'     => function_exists('user') && user() ? (string) (user()->username ?? user()->id) : 'admin',
            ]);
            $newListId = (int) $this->listModel->getInsertID();

            // Salin setting berkas
            $sourceBerkas = $this->listBerkasModel->where('IdList', (int) $id)->findAll();
            foreach ($sourceBerkas as $sb) {
                $this->listBerkasModel->insert([
                    'IdList'         => $newListId,
                    'IdBerkasMaster' => (int) $sb['IdBerkasMaster'],
                    'Urutan'         => (int) $sb['Urutan'],
                ]);
            }

            // Salin peserta jika diminta
            $copiedCount = 0;
            if ($copyPeserta) {
                $sourcePeserta = $this->pesertaModel->where('IdList', (int) $id)->findAll();
                foreach ($sourcePeserta as $sp) {
                    $this->pesertaModel->insert([
                        'IdList'           => $newListId,
                        'IdGuru'           => $sp['IdGuru'],
                        'IdTpq'            => $sp['IdTpq'],
                        'IdKategoriStatus' => $sp['IdKategoriStatus'],
                        'IdKategoriPeran'  => $sp['IdKategoriPeran'],
                        'Catatan'          => $sp['Catatan'],
                    ]);
                    $copiedCount++;
                }
            }

            $db->transCommit();
            return $this->response->setJSON([
                'success' => true,
                'message' => 'List berhasil diduplikasi' . ($copyPeserta ? " ({$copiedCount} peserta disalin)." : '.'),
                'id'      => $newListId,
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'InsentifPeserta::duplicateList error: ' . $e->getMessage());
            return $this->jsonError('Gagal menduplikasi list: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Hapus list beserta peserta dan setting berkasnya dalam satu transaksi.
     */
    public function deleteList($id)
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $idList = (int) $id;
        $existing = $this->listModel->find($idList);
        if (!$existing) {
            return $this->jsonError('Daftar insentif tidak ditemukan.', 404);
        }

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            $this->pesertaModel->where('IdList', $idList)->delete();
            $this->listBerkasModel->where('IdList', $idList)->delete();
            $this->listModel->delete($idList);
            $db->transCommit();

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Daftar insentif "' . $existing['NamaList'] . '" berhasil dihapus.',
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'InsentifPeserta::deleteList error: ' . $e->getMessage());
            return $this->jsonError('Gagal menghapus daftar insentif: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Ambil kandidat guru untuk modal pemilihan peserta (filter wilayah, TPQ, dan pencarian).
     */
    public function guruCandidates()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $idList          = (int) ($this->request->getGet('idList') ?? 0);
        $provinsi        = trim((string) ($this->request->getGet('provinsi') ?? ''));
        $kabupaten       = trim((string) ($this->request->getGet('kabupaten') ?? ''));
        $kelurahan       = trim((string) ($this->request->getGet('kelurahan') ?? ''));
        $idTpq           = trim((string) ($this->request->getGet('idTpq') ?? ''));
        $onlyUnassigned  = (string) ($this->request->getGet('onlyUnassigned') ?? '1') === '1';
        $includeInactive = (string) ($this->request->getGet('includeInactive') ?? '0') === '1';
        $search          = trim((string) ($this->request->getGet('search') ?? ''));

        $db = \Config\Database::connect();
        $builder = $db->table('tbl_guru');
        if (!$includeInactive) {
            $builder->where('Status', '1');
        }
        $allGuru = $builder->orderBy('Nama', 'ASC')->get()->getResultArray();

        $tpqMap = [];
        foreach ($db->table('tbl_tpq')->get()->getResultArray() as $t) {
            $tpqMap[$t['IdTpq']] = $t;
        }

        $existingInList = [];
        if ($idList > 0) {
            foreach ($this->pesertaModel->where('IdList', $idList)->findAll() as $p) {
                $existingInList[$p['IdGuru']] = true;
            }
        }

        $candidates = [];
        foreach ($allGuru as $g) {
            $alreadyInList = isset($existingInList[$g['IdGuru']]);
            if ($onlyUnassigned && $alreadyInList) {
                continue;
            }

            if ($provinsi !== '' && strcasecmp(trim((string) ($g['Provinsi'] ?? '')), $provinsi) !== 0) {
                continue;
            }
            if ($kabupaten !== '' && strcasecmp(trim((string) ($g['Kabupaten'] ?? '')), $kabupaten) !== 0) {
                continue;
            }

            $tpq = $tpqMap[$g['IdTpq'] ?? ''] ?? null;
            $gKel = trim((string) ($g['KelurahanDesa'] ?? ($tpq['KelurahanDesa'] ?? '')));
            if ($kelurahan !== '' && strcasecmp($gKel, $kelurahan) !== 0) {
                continue;
            }

            if ($idTpq !== '' && (string) ($g['IdTpq'] ?? '') !== $idTpq) {
                continue;
            }

            $namaTpq = toTitleCase((string) ($tpq['NamaTpq'] ?? ($g['TempatTugas'] ?? '-')));
            $namaGuruFormatted = formatNamaGuru((string) ($g['Nama'] ?? ''));
            if ($search !== '') {
                $haystack = strtolower($g['IdGuru'] . ' ' . ($g['Nama'] ?? '') . ' ' . $namaGuruFormatted . ' ' . $namaTpq . ' ' . $gKel);
                if (strpos($haystack, strtolower($search)) === false) {
                    continue;
                }
            }

            $candidates[] = [
                'IdGuru'                => $g['IdGuru'],
                'Nama'                  => $namaGuruFormatted,
                'IdTpq'                 => $g['IdTpq'],
                'NamaTpq'               => $namaTpq,
                'KelurahanDesa'         => $gKel !== '' ? toTitleCase($gKel) : '-',
                'Kabupaten'             => !empty($g['Kabupaten']) ? toTitleCase((string) $g['Kabupaten']) : '-',
                'Provinsi'              => !empty($g['Provinsi']) ? toTitleCase((string) $g['Provinsi']) : '-',
                'JenisPenerimaInsentif' => $g['JenisPenerimaInsentif'] ?? '',
                'Status'                => $g['Status'] ?? '0',
                'alreadyInList'         => $alreadyInList,
            ];
        }

        return $this->response->setJSON([
            'success'    => true,
            'candidates' => $candidates,
            'total'      => count($candidates),
        ]);
    }

    /**
     * Tambahkan satu atau banyak guru terpilih ke sebuah list insentif.
     */
    public function addPeserta()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $idList          = (int) ($this->request->getPost('idList') ?? 0);
        $guruIds         = $this->request->getPost('guruIds');
        $defaultStatusId = (int) ($this->request->getPost('defaultKategoriStatus') ?? 0);
        $defaultPeranId  = (int) ($this->request->getPost('defaultKategoriPeran') ?? 0);

        if ($idList <= 0 || !$this->listModel->find($idList)) {
            return $this->jsonError('Daftar insentif tidak valid.', 404);
        }
        if (empty($guruIds) || !is_array($guruIds)) {
            return $this->jsonError('Pilih minimal satu guru.');
        }

        $guruIds = array_values(array_unique(array_filter(array_map('trim', $guruIds))));
        if (empty($guruIds)) {
            return $this->jsonError('Data guru yang dipilih kosong.');
        }

        // Map existing peserta di list ini untuk mencegah duplikasi
        $existingMap = [];
        foreach ($this->pesertaModel->where('IdList', $idList)->findAll() as $p) {
            $existingMap[$p['IdGuru']] = true;
        }

        // Ambil data guru terpilih
        $guruRows = $this->guruModel->whereIn('IdGuru', $guruIds)->findAll();
        $guruMap = [];
        foreach ($guruRows as $g) {
            $guruMap[$g['IdGuru']] = $g;
        }

        // Siapkan fallback kategori peran berdasarkan JenisPenerimaInsentif dan kategori default status
        $peranByName = [];
        foreach ($this->kategoriModel->getByGrup('peran', false) as $kp) {
            $peranByName[strtolower(trim($kp['Nama']))] = (int) $kp['id'];
        }

        $fallbackStatusId = $defaultStatusId > 0 ? $defaultStatusId : null;
        if ($fallbackStatusId === null) {
            $nonPns = $this->kategoriModel->where('Kode', 'non_pns_p3k')->first();
            $fallbackStatusId = $nonPns ? (int) $nonPns['id'] : null;
        }

        // Ambil histori kategori terakhir guru dari list lain jika ada
        $prevKategoriByGuru = [];
        $prevRows = $this->pesertaModel
            ->whereIn('IdGuru', $guruIds)
            ->orderBy('id', 'DESC')
            ->findAll();
        foreach ($prevRows as $pr) {
            if (!isset($prevKategoriByGuru[$pr['IdGuru']])) {
                $prevKategoriByGuru[$pr['IdGuru']] = $pr;
            }
        }

        $addedCount   = 0;
        $skippedCount = 0;
        $syncPeranGuru = [];

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            foreach ($guruIds as $idGuru) {
                if (isset($existingMap[$idGuru]) || !isset($guruMap[$idGuru])) {
                    $skippedCount++;
                    continue;
                }

                $guru = $guruMap[$idGuru];
                $prev = $prevKategoriByGuru[$idGuru] ?? null;

                $statusToUse = $defaultStatusId > 0
                    ? $defaultStatusId
                    : (!empty($prev['IdKategoriStatus']) ? (int) $prev['IdKategoriStatus'] : $fallbackStatusId);

                $peranToUse = $defaultPeranId > 0 ? $defaultPeranId : null;
                if ($peranToUse === null) {
                    $jenisLama = strtolower(trim((string) ($guru['JenisPenerimaInsentif'] ?? '')));
                    if ($jenisLama !== '' && isset($peranByName[$jenisLama])) {
                        $peranToUse = $peranByName[$jenisLama];
                    } elseif (!empty($prev['IdKategoriPeran'])) {
                        $peranToUse = (int) $prev['IdKategoriPeran'];
                    }
                }

                $this->pesertaModel->insert([
                    'IdList'           => $idList,
                    'IdGuru'           => $idGuru,
                    'IdTpq'            => $guru['IdTpq'] ?? null,
                    'IdKategoriStatus' => $statusToUse,
                    'IdKategoriPeran'  => $peranToUse,
                    'Catatan'          => null,
                ]);
                $addedCount++;

                if ($peranToUse !== null) {
                    $syncPeranGuru[$peranToUse][] = $idGuru;
                }
            }

            foreach ($syncPeranGuru as $katId => $gIds) {
                $this->syncGuruJenisPenerimaInsentif($gIds, (int) $katId);
            }

            $db->transCommit();
            return $this->response->setJSON([
                'success'      => true,
                'addedCount'   => $addedCount,
                'skippedCount' => $skippedCount,
                'message'      => "{$addedCount} guru berhasil ditambahkan" . ($skippedCount > 0 ? " ({$skippedCount} sudah terdaftar/dilewati)." : '.'),
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'InsentifPeserta::addPeserta error: ' . $e->getMessage());
            return $this->jsonError('Gagal menambahkan peserta: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Perbarui kategori (Status Kepegawaian / Peran) atau catatan peserta (inline maupun massal).
     */
    public function updatePesertaKategori()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $idPeserta  = (int) ($this->request->getPost('idPeserta') ?? 0);
        $pesertaIds = $this->request->getPost('pesertaIds');
        $field      = (string) ($this->request->getPost('field') ?? '');
        $value      = $this->request->getPost('value');

        $targetIds = [];
        if (is_array($pesertaIds) && !empty($pesertaIds)) {
            $targetIds = array_values(array_unique(array_filter(array_map('intval', $pesertaIds))));
        } elseif ($idPeserta > 0) {
            $targetIds = [$idPeserta];
        }

        if (empty($targetIds)) {
            return $this->jsonError('Peserta tidak dipilih.');
        }

        $rows = $this->pesertaModel->whereIn('id', $targetIds)->findAll();
        if (empty($rows)) {
            return $this->jsonError('Data peserta tidak ditemukan.', 404);
        }

        $updateData = [];
        $syncPeranId = null;
        $shouldSyncPeran = false;

        if ($field === 'status') {
            $katId = ($value === '' || $value === null) ? null : (int) $value;
            if ($katId !== null && !$this->kategoriModel->where('id', $katId)->where('Grup', 'status_kepegawaian')->first()) {
                return $this->jsonError('Kategori status kepegawaian tidak valid.');
            }
            $updateData['IdKategoriStatus'] = $katId;
        } elseif ($field === 'peran') {
            $katId = ($value === '' || $value === null) ? null : (int) $value;
            if ($katId !== null && !$this->kategoriModel->where('id', $katId)->where('Grup', 'peran')->first()) {
                return $this->jsonError('Kategori peran tidak valid.');
            }
            $updateData['IdKategoriPeran'] = $katId;
            $syncPeranId = $katId;
            $shouldSyncPeran = true;
        } elseif ($field === 'catatan') {
            $updateData['Catatan'] = trim((string) $value) !== '' ? trim((string) $value) : null;
        } else {
            return $this->jsonError('Field pembaruan tidak dikenal.');
        }

        try {
            $this->pesertaModel->whereIn('id', $targetIds)->set($updateData)->update();

            if ($shouldSyncPeran) {
                $guruIds = array_values(array_unique(array_column($rows, 'IdGuru')));
                $this->syncGuruJenisPenerimaInsentif($guruIds, $syncPeranId);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => count($targetIds) > 1
                    ? count($targetIds) . ' peserta berhasil diperbarui.'
                    : 'Data peserta berhasil diperbarui.',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'InsentifPeserta::updatePesertaKategori error: ' . $e->getMessage());
            return $this->jsonError('Gagal memperbarui peserta: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Hapus satu atau banyak peserta dari sebuah list (data master guru tetap aman).
     */
    public function removePeserta()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $idPeserta  = (int) ($this->request->getPost('idPeserta') ?? 0);
        $pesertaIds = $this->request->getPost('pesertaIds');

        $targetIds = [];
        if (is_array($pesertaIds) && !empty($pesertaIds)) {
            $targetIds = array_values(array_unique(array_filter(array_map('intval', $pesertaIds))));
        } elseif ($idPeserta > 0) {
            $targetIds = [$idPeserta];
        }

        if (empty($targetIds)) {
            return $this->jsonError('Pilih peserta yang akan dihapus dari list.');
        }

        try {
            $this->pesertaModel->whereIn('id', $targetIds)->delete();
            return $this->response->setJSON([
                'success' => true,
                'message' => count($targetIds) . ' peserta berhasil dikeluarkan dari list.',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'InsentifPeserta::removePeserta error: ' . $e->getMessage());
            return $this->jsonError('Gagal menghapus peserta: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Simpan centang setting berkas wajib untuk sebuah list.
     */
    public function saveBerkasSetting()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $idList          = (int) ($this->request->getPost('idList') ?? 0);
        $cekBerkas       = (int) ($this->request->getPost('cekBerkas') ?? 0) === 1 ? 1 : 0;
        $berkasIds       = $this->request->getPost('berkasIds');
        $savePrintConfig = (string) ($this->request->getPost('savePrintConfig') ?? '') === '1';

        if ($idList <= 0 || !$this->listModel->find($idList)) {
            return $this->jsonError('Daftar insentif tidak ditemukan.', 404);
        }

        $cleanIds = [];
        if (is_array($berkasIds)) {
            $cleanIds = array_values(array_unique(array_filter(array_map('intval', $berkasIds))));
        }

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            $this->listModel->update($idList, ['CekBerkas' => $cekBerkas]);
            $this->listBerkasModel->where('IdList', $idList)->delete();

            $ord = 1;
            foreach ($cleanIds as $bmId) {
                if ($this->berkasMasterModel->find($bmId)) {
                    $this->listBerkasModel->insert([
                        'IdList'         => $idList,
                        'IdBerkasMaster' => $bmId,
                        'Urutan'         => $ord++,
                    ]);
                }
            }

            if ($savePrintConfig) {
                $this->persistLampiranPrintSettings();
            }

            $db->transCommit();
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Pengaturan berkas wajib & mode cetak PDF berhasil disimpan (' . count($cleanIds) . ' berkas wajib dipilih).',
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'InsentifPeserta::saveBerkasSetting error: ' . $e->getMessage());
            return $this->jsonError('Gagal menyimpan pengaturan berkas: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Simpan pengaturan cetak PDF & mode skala Color/B&W ke tbl_tools tanpa migrasi tabel.
     */
    private function persistLampiranPrintSettings(): void
    {
        $validModes = ['color', 'grayscale', 'bw_soft', 'bw_medium', 'bw_high'];
        $printIdsRaw = $this->request->getPost('printIds');
        $cleanPrintIds = is_array($printIdsRaw)
            ? array_values(array_unique(array_filter(array_map('intval', $printIdsRaw))))
            : [];

        $scaleModesPost = $this->request->getPost('scaleModes');
        if (!is_array($scaleModesPost)) {
            $scaleModesPost = [];
        }

        $defaultScale = trim((string) ($this->request->getPost('defaultScaleMode') ?? 'color'));
        if (!in_array($defaultScale, $validModes, true)) {
            $defaultScale = 'color';
        }

        $current = $this->getLampiranPrintConfig();
        $itemScaleModes = $current['item_scale_modes'] ?? [];
        $printKtp = $current['ktp'];
        $printBpr = $current['bpr'];
        $printBrk = $current['brk'];
        $printKk  = $current['kk'];
        $customPrintMap = [];

        foreach ($this->berkasMasterModel->getAllOrdered(true) as $bm) {
            $bmId = (int) $bm['id'];
            $pairKey = strtolower(trim((string) $bm['MapNamaBerkas']) . '||' . trim((string) ($bm['MapDataBerkas'] ?? '')));
            $isPrintChecked = in_array($bmId, $cleanPrintIds, true);

            $mode = isset($scaleModesPost[$bmId]) ? (string) $scaleModesPost[$bmId] : ($itemScaleModes[$pairKey] ?? $defaultScale);
            if (!in_array($mode, $validModes, true)) {
                $mode = $defaultScale;
            }
            $itemScaleModes[$pairKey] = $mode;

            if ($pairKey === 'ktp||') {
                $printKtp = $isPrintChecked;
            } elseif ($pairKey === 'buku rekening||bpr') {
                $printBpr = $isPrintChecked;
            } elseif ($pairKey === 'buku rekening||brk') {
                $printBrk = $isPrintChecked;
            } elseif ($pairKey === 'kk||') {
                $printKk = $isPrintChecked;
            } else {
                $customPrintMap[strtolower(trim((string) $bm['MapNamaBerkas']))] = $isPrintChecked;
            }
        }

        $payload = [
            'ktp'                => $printKtp,
            'bpr'                => $printBpr,
            'brk'                => $printBrk,
            'kk'                 => $printKk,
            'default_scale_mode' => $defaultScale,
            'item_scale_modes'   => $itemScaleModes,
        ];

        $existing = $this->toolsModel
            ->where(['IdTpq' => 'default', 'SettingKey' => 'guru_berkas_print_config'])
            ->first();
        $row = [
            'IdTpq'        => 'default',
            'SettingKey'   => 'guru_berkas_print_config',
            'SettingValue' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'SettingType'  => 'json',
            'Description'  => 'Pengaturan lampiran bawaan guru & mode skala Color/B&W saat cetak PDF',
        ];
        if ($existing) {
            $this->toolsModel->update($existing['id'], $row);
        } else {
            $this->toolsModel->insert($row);
        }

        // Sinkronkan status include_in_print pada custom lampiran di tbl_tools tanpa menghapus field lainnya
        if (!empty($customPrintMap)) {
            $existingCustom = $this->toolsModel
                ->where(['IdTpq' => 'default', 'SettingKey' => 'guru_berkas_lampiran_custom'])
                ->first();
            $rawCustom = $this->toolsModel->getSetting('default', 'guru_berkas_lampiran_custom');
            if ($existingCustom && is_array($rawCustom)) {
                $changed = false;
                foreach ($rawCustom as $idx => $item) {
                    if (!is_array($item) || empty($item['nama'])) {
                        continue;
                    }
                    $key = strtolower(trim((string) $item['nama']));
                    if (array_key_exists($key, $customPrintMap)) {
                        $rawCustom[$idx]['include_in_print'] = $customPrintMap[$key];
                        $changed = true;
                    }
                }
                if ($changed) {
                    $this->toolsModel->update($existingCustom['id'], [
                        'SettingValue' => json_encode(array_values($rawCustom), JSON_UNESCAPED_UNICODE),
                    ]);
                }
            }
        }
    }

    /**
     * Tambah atau ubah master jenis berkas.
     */
    public function saveBerkasMaster()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $id            = (int) ($this->request->getPost('id') ?? 0);
        $namaBerkas    = trim((string) $this->request->getPost('NamaBerkas'));
        $mapNamaBerkas = trim((string) $this->request->getPost('MapNamaBerkas'));
        $mapDataBerkas = trim((string) $this->request->getPost('MapDataBerkas'));
        $keterangan    = trim((string) $this->request->getPost('Keterangan'));
        $urutan        = (int) ($this->request->getPost('Urutan') ?? 0);

        if ($namaBerkas === '') {
            return $this->jsonError('Nama berkas wajib diisi.');
        }
        if ($mapNamaBerkas === '') {
            $mapNamaBerkas = $namaBerkas;
        }

        $kode = url_title($namaBerkas . ($mapDataBerkas !== '' ? '_' . $mapDataBerkas : ''), '_', true);
        if ($kode === '') {
            $kode = 'berkas_' . time();
        }

        $payload = [
            'NamaBerkas'    => $namaBerkas,
            'MapNamaBerkas' => $mapNamaBerkas,
            'MapDataBerkas' => $mapDataBerkas !== '' ? $mapDataBerkas : null,
            'Keterangan'    => $keterangan !== '' ? $keterangan : null,
            'Urutan'        => $urutan,
        ];

        try {
            if ($id > 0) {
                $existing = $this->berkasMasterModel->find($id);
                if (!$existing) {
                    return $this->jsonError('Master berkas tidak ditemukan.', 404);
                }
                $this->berkasMasterModel->update($id, $payload);
                $msg = 'Master berkas berhasil diperbarui.';
            } else {
                // Pastikan kode unik
                $baseKode = $kode;
                $suffix = 1;
                while ($this->berkasMasterModel->where('Kode', $kode)->first()) {
                    $kode = $baseKode . '_' . $suffix++;
                }
                $payload['Kode'] = $kode;
                $payload['IsDefault'] = 0;
                $payload['Aktif'] = 1;
                $this->berkasMasterModel->insert($payload);
                $msg = 'Master berkas baru berhasil ditambahkan.';
            }

            return $this->response->setJSON(['success' => true, 'message' => $msg]);
        } catch (\Throwable $e) {
            log_message('error', 'InsentifPeserta::saveBerkasMaster error: ' . $e->getMessage());
            return $this->jsonError('Gagal menyimpan master berkas: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Aktif/nonaktifkan master berkas.
     */
    public function toggleBerkasMaster()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $id = (int) ($this->request->getPost('id') ?? 0);
        $row = $this->berkasMasterModel->find($id);
        if (!$row) {
            return $this->jsonError('Master berkas tidak ditemukan.', 404);
        }

        $newAktif = ((int) $row['Aktif'] === 1) ? 0 : 1;
        $this->berkasMasterModel->update($id, ['Aktif' => $newAktif]);

        return $this->response->setJSON([
            'success' => true,
            'aktif'   => $newAktif,
            'message' => $newAktif === 1 ? 'Master berkas diaktifkan.' : 'Master berkas dinonaktifkan.',
        ]);
    }

    /**
     * Hapus master berkas custom yang tidak terpakai di list.
     */
    public function deleteBerkasMaster()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $id = (int) ($this->request->getPost('id') ?? 0);
        $row = $this->berkasMasterModel->find($id);
        if (!$row) {
            return $this->jsonError('Master berkas tidak ditemukan.', 404);
        }
        if ((int) ($row['IsDefault'] ?? 0) === 1) {
            return $this->jsonError('Berkas bawaan sistem tidak dapat dihapus (bisa dinonaktifkan).');
        }
        if ($this->listBerkasModel->where('IdBerkasMaster', $id)->countAllResults() > 0) {
            return $this->jsonError('Berkas ini sedang dipakai di salah satu list. Lepaskan dari setting list terlebih dahulu.');
        }

        $this->berkasMasterModel->delete($id);
        return $this->response->setJSON(['success' => true, 'message' => 'Master berkas berhasil dihapus.']);
    }

    /**
     * Sinkronisasi otomatis master berkas dari Berkas Lampiran Custom & jenis berkas aktual di tbl_guru_berkas.
     */
    public function syncBerkasMaster()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $added = $this->berkasMasterModel->autoSyncFromLampiranAndBerkas();

        return $this->response->setJSON([
            'success' => true,
            'added'   => $added,
            'message' => $added > 0
                ? "{$added} jenis berkas baru berhasil disinkronkan ke Master Berkas."
                : 'Semua jenis berkas sudah tersinkron.',
        ]);
    }

    /**
     * Tambah atau ubah kategori dinamis (Status Kepegawaian / Peran).
     */
    public function saveKategori()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $id     = (int) ($this->request->getPost('id') ?? 0);
        $nama   = trim((string) $this->request->getPost('Nama'));
        $grup   = (string) ($this->request->getPost('Grup') ?? 'peran');
        $warna  = (string) ($this->request->getPost('Warna') ?? 'secondary');
        $urutan = (int) ($this->request->getPost('Urutan') ?? 0);

        if ($nama === '') {
            return $this->jsonError('Nama kategori wajib diisi.');
        }
        if (!in_array($grup, ['status_kepegawaian', 'peran'], true)) {
            return $this->jsonError('Grup kategori tidak valid.');
        }
        if (!in_array($warna, ['primary', 'secondary', 'success', 'info', 'warning', 'danger', 'dark'], true)) {
            $warna = 'secondary';
        }

        try {
            if ($id > 0) {
                $existing = $this->kategoriModel->find($id);
                if (!$existing) {
                    return $this->jsonError('Kategori tidak ditemukan.', 404);
                }

                $this->kategoriModel->update($id, [
                    'Nama'   => $nama,
                    'Grup'   => $grup,
                    'Warna'  => $warna,
                    'Urutan' => $urutan,
                ]);

                // Jika nama kategori Peran berubah, sinkronkan ke tbl_guru peserta terkait
                if ($grup === 'peran' && $existing['Nama'] !== $nama) {
                    $affected = $this->pesertaModel->where('IdKategoriPeran', $id)->findAll();
                    if (!empty($affected)) {
                        $guruIds = array_values(array_unique(array_column($affected, 'IdGuru')));
                        $this->syncGuruJenisPenerimaInsentif($guruIds, $id);
                    }
                }

                $msg = 'Kategori berhasil diperbarui.';
            } else {
                $kode = url_title($nama, '_', true);
                $baseKode = $kode !== '' ? $kode : 'kat';
                $suffix = 1;
                while ($this->kategoriModel->where('Kode', $kode)->first()) {
                    $kode = $baseKode . '_' . $suffix++;
                }

                $this->kategoriModel->insert([
                    'Kode'      => $kode,
                    'Nama'      => $nama,
                    'Grup'      => $grup,
                    'Warna'     => $warna,
                    'Urutan'    => $urutan,
                    'IsDefault' => 0,
                    'Aktif'     => 1,
                ]);
                $msg = 'Kategori baru berhasil ditambahkan.';
            }

            return $this->response->setJSON(['success' => true, 'message' => $msg]);
        } catch (\Throwable $e) {
            log_message('error', 'InsentifPeserta::saveKategori error: ' . $e->getMessage());
            return $this->jsonError('Gagal menyimpan kategori: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Aktif/nonaktifkan kategori.
     */
    public function toggleKategori()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $id = (int) ($this->request->getPost('id') ?? 0);
        $row = $this->kategoriModel->find($id);
        if (!$row) {
            return $this->jsonError('Kategori tidak ditemukan.', 404);
        }

        $newAktif = ((int) $row['Aktif'] === 1) ? 0 : 1;
        $this->kategoriModel->update($id, ['Aktif' => $newAktif]);

        return $this->response->setJSON([
            'success' => true,
            'aktif'   => $newAktif,
            'message' => $newAktif === 1 ? 'Kategori diaktifkan.' : 'Kategori dinonaktifkan.',
        ]);
    }

    /**
     * Hapus kategori custom yang belum dipakai peserta.
     */
    public function deleteKategori()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $id = (int) ($this->request->getPost('id') ?? 0);
        $row = $this->kategoriModel->find($id);
        if (!$row) {
            return $this->jsonError('Kategori tidak ditemukan.', 404);
        }
        if ((int) ($row['IsDefault'] ?? 0) === 1) {
            return $this->jsonError('Kategori bawaan sistem tidak dapat dihapus (bisa dinonaktifkan).');
        }

        $usedCount = $this->pesertaModel
            ->groupStart()
            ->where('IdKategoriStatus', $id)
            ->orWhere('IdKategoriPeran', $id)
            ->groupEnd()
            ->countAllResults();

        if ($usedCount > 0) {
            return $this->jsonError("Kategori sedang dipakai oleh {$usedCount} peserta. Ubah peserta terlebih dahulu atau nonaktifkan kategori.");
        }

        $this->kategoriModel->delete($id);
        return $this->response->setJSON(['success' => true, 'message' => 'Kategori berhasil dihapus.']);
    }

    /**
     * Export daftar peserta insentif ke Excel (.xls HTML table dinamis sesuai profil kolom).
     */
    public function exportExcel($idList)
    {
        if ($deny = $this->guardAdmin(false)) {
            return $deny;
        }

        $exportData = $this->prepareExportData((int) $idList);
        if ($exportData === null) {
            return redirect()->to(base_url('backend/insentif'))->with('error', 'Daftar insentif tidak ditemukan.');
        }

        $presetId = trim((string) ($this->request->getGet('preset') ?? ''));
        $preset   = InsentifExcelConfig::getPreset($presetId !== '' ? $presetId : null, (int) $idList);
        $list     = $exportData['list'];

        $filename = 'Peserta_Insentif_' . url_title($list['NamaList'], '_', true)
            . '_' . url_title($preset['id'] ?? 'custom', '_', true)
            . '_' . date('Ymd_His') . '.xls';

        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        echo "\xEF\xBB\xBF";
        echo $this->renderExcelHtml($exportData, $preset);
        exit;
    }

    /**
     * Bangun HTML tabel Excel (.xls) secara dinamis berdasarkan preset kolom aktif.
     */
    public function renderExcelHtml(array $exportData, array $preset, bool $fragmentOnly = false): string
    {
        helper(['text_format', 'nilai']);

        $list           = $exportData['list'];
        $rows           = $exportData['rows'];
        $requiredBerkas = $exportData['requiredBerkas'] ?? [];
        $availableCols  = InsentifExcelConfig::getAvailableColumns();
        $columns        = $preset['columns'] ?? [];
        $rowHeightPx    = (int) ($preset['row_height_px'] ?? 24);
        $dateFormat     = (string) ($preset['date_format'] ?? 'd F Y');
        $showHeader     = !isset($preset['show_header_title']) || (bool) $preset['show_header_title'];

        // Hitung total kolom aktual (termasuk ekspansi berkas_matrix)
        $totalColSpan = 0;
        foreach ($columns as $col) {
            if (($col['key'] ?? '') === 'berkas_matrix') {
                if (!empty($requiredBerkas)) {
                    $totalColSpan += count($requiredBerkas) + 1;
                }
            } else {
                $totalColSpan++;
            }
        }
        $totalColSpan = max(1, $totalColSpan);

        ob_start();
        if (!$fragmentOnly):
        ?>
        <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta charset="utf-8">
            <style>
                table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11px; }
                th, td { border: 1px solid #333; padding: 5px 7px; vertical-align: middle; }
                th { background-color: #1f4e78; color: #ffffff; text-align: center; font-weight: bold; }
                .text-cell { mso-number-format: "\@"; }
                .center { text-align: center; }
                .left { text-align: left; }
                .ttd-cell { min-width: 145px; width: 145px; vertical-align: middle; text-align: left; }
                .ready { color: #155724; background-color: #d4edda; font-weight: bold; }
                .missing { color: #721c24; background-color: #f8d7da; font-weight: bold; }
            </style>
        </head>
        <body>
        <?php endif; ?>
            <?php if ($showHeader): ?>
                <h3 style="font-size:14px;margin:0 0 4px;"><?= esc($list['NamaList']) ?> (<?= esc(ucfirst($list['Level'])) ?> - Tahun <?= esc($list['TahunAnggaran']) ?>)</h3>
                <p style="font-size:11px;margin:0 0 8px;">Wilayah: <?= esc(!empty($list['Provinsi']) ? toTitleCase($list['Provinsi']) : '-') ?><?= !empty($list['Kabupaten']) ? ' / ' . esc(toTitleCase($list['Kabupaten'])) : '' ?> | Format: <?= esc($preset['name'] ?? '-') ?> | Total Tampil: <?= count($rows) ?> Peserta | Dicetak: <?= date('d-m-Y H:i') ?></p>
            <?php endif; ?>
            <table class="excel-preview-table">
                <thead>
                    <tr>
                        <?php foreach ($columns as $col): ?>
                            <?php $key = $col['key'] ?? ''; ?>
                            <?php if ($key === 'berkas_matrix'): ?>
                                <?php foreach ($requiredBerkas as $rb): ?>
                                    <th><?= esc($rb['NamaBerkas']) ?></th>
                                <?php endforeach; ?>
                                <?php if (!empty($requiredBerkas)): ?>
                                    <th>Kelengkapan Berkas</th>
                                <?php endif; ?>
                            <?php else: ?>
                                <th><?= esc($col['label'] ?? ($availableCols[$key]['default_label'] ?? $key)) ?></th>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="<?= $totalColSpan ?>" class="center">Tidak ada data peserta sesuai filter.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $idx => $r): $g = $r['guru'] ?? []; ?>
                            <tr style="height: <?= $rowHeightPx ?>px;">
                                <?php foreach ($columns as $col): ?>
                                    <?php
                                    $key = $col['key'] ?? '';
                                    if ($key === 'berkas_matrix'):
                                        foreach ($requiredBerkas as $rb):
                                            $st = $r['berkasStatuses'][(int) $rb['IdBerkasMaster']] ?? ['ready' => false];
                                            ?>
                                            <td class="center <?= $st['ready'] ? 'ready' : 'missing' ?>">
                                                <?= $st['ready'] ? 'READY' : 'BELUM' ?>
                                            </td>
                                            <?php
                                        endforeach;
                                        if (!empty($requiredBerkas)):
                                            ?>
                                            <td class="center <?= !empty($r['isComplete']) ? 'ready' : 'missing' ?>">
                                                <?= !empty($r['isComplete']) ? 'LENGKAP' : (($r['readyCount'] ?? 0) . '/' . ($r['totalRequired'] ?? 0)) ?>
                                            </td>
                                            <?php
                                        endif;
                                        continue;
                                    endif;

                                    $cellMeta     = $availableCols[$key] ?? ['is_text_number' => false, 'align' => 'left'];
                                    $combineKeys  = !empty($col['combine_keys']) && is_array($col['combine_keys']) ? $col['combine_keys'] : [];
                                    $combineSep   = (string) ($col['combine_sep'] ?? ', ');
                                    $hasDateField = in_array($key, ['tmt_mengajar', 'ttl'], true)
                                        || in_array('tmt_mengajar', $combineKeys, true)
                                        || in_array('ttl', $combineKeys, true);
                                    $isTextNumber = (!empty($cellMeta['is_text_number']) && empty($combineKeys)) || $hasDateField;
                                    $classes      = [$cellMeta['align'] ?? 'left'];
                                    if ($isTextNumber) {
                                        $classes[] = 'text-cell';
                                    }
                                    if ($key === 'tanda_tangan') {
                                        $classes[] = 'ttd-cell';
                                    }

                                    $val = $this->resolveExcelCellValue($key, $idx, $r, $g, $dateFormat);
                                    if (!empty($combineKeys)) {
                                        $combinedParts = [];
                                        if ($val !== '' && $val !== '-') {
                                            $combinedParts[] = $val;
                                        }
                                        foreach ($combineKeys as $ck) {
                                            $extraVal = $this->resolveExcelCellValue((string) $ck, $idx, $r, $g, $dateFormat);
                                            if ($extraVal !== '' && $extraVal !== '-') {
                                                $combinedParts[] = $extraVal;
                                            }
                                        }
                                        $val = !empty($combinedParts) ? implode($combineSep, $combinedParts) : '-';
                                    }

                                    $cellHtml = ($combineSep === "\n" && strpos($val, "\n") !== false)
                                        ? implode('<br style="mso-data-placement:same-cell;">', array_map('esc', explode("\n", $val)))
                                        : esc($val);
                                    ?>
                                    <td class="<?= esc(implode(' ', $classes)) ?>"<?= $isTextNumber ? ' x:str="' . esc($val) . '" style="mso-number-format:\'\\@\';"' : '' ?>><?= $cellHtml ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php if (!$fragmentOnly): ?>
        </body>
        </html>
        <?php endif; ?>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * Ambil dan format nilai satu sel Excel sesuai key kolom.
     */
    private function resolveExcelCellValue(string $key, int $idx, array $r, array $g, string $dateFormat = 'd F Y'): string
    {
        switch ($key) {
            case 'no_urut':
                return (string) ($idx + 1);
            case 'nama':
                return formatNamaGuru($g['Nama'] ?? '-');
            case 'no_rek_bpr':
                return !empty($g['NoRekBpr']) ? (string) $g['NoRekBpr'] : '-';
            case 'no_rek_brk':
                return !empty($g['NoRekRiauKepri']) ? (string) $g['NoRekRiauKepri'] : '-';
            case 'alamat_lengkap':
                $parts = [];
                if (!empty($g['Alamat'])) {
                    $parts[] = toTitleCase((string) $g['Alamat']);
                }
                $rt = trim((string) ($g['Rt'] ?? ''));
                $rw = trim((string) ($g['Rw'] ?? ''));
                if ($rt !== '' || $rw !== '') {
                    $parts[] = 'RT ' . ($rt !== '' ? $rt : '-') . '/RW ' . ($rw !== '' ? $rw : '-');
                }
                if (!empty($g['KelurahanDesa'])) {
                    $parts[] = 'Kel. ' . toTitleCase((string) $g['KelurahanDesa']);
                }
                if (!empty($g['Kecamatan'])) {
                    $parts[] = 'Kec. ' . toTitleCase((string) $g['Kecamatan']);
                }
                return !empty($parts) ? implode(', ', $parts) : '-';
            case 'alamat_saja':
                return !empty($g['Alamat']) ? toTitleCase((string) $g['Alamat']) : '-';
            case 'nama_tpq':
                if (!empty($r['NamaTpq']) && $r['NamaTpq'] !== '-') {
                    return (string) $r['NamaTpq'];
                }
                return !empty($g['TempatTugas']) ? toTitleCase((string) $g['TempatTugas']) : '-';
            case 'kelurahan_tpq':
                if (!empty($r['KelurahanTpq']) && $r['KelurahanTpq'] !== '-') {
                    return (string) $r['KelurahanTpq'];
                }
                return !empty($g['KelurahanDesa']) ? toTitleCase((string) $g['KelurahanDesa']) : '-';
            case 'tmt_mengajar':
                return InsentifExcelConfig::formatDateValue($g['TanggalMulaiTugas'] ?? '', $dateFormat);
            case 'nik':
                return (string) ($r['IdGuru'] ?? ($g['IdGuru'] ?? '-'));
            case 'no_hp':
                return !empty($g['NoHp']) ? (string) $g['NoHp'] : '-';
            case 'ttl':
                $tmp = !empty($g['TempatLahir']) ? toTitleCase((string) $g['TempatLahir']) : '';
                $tglFmt = InsentifExcelConfig::formatDateValue($g['TanggalLahir'] ?? '', $dateFormat);
                if ($tglFmt === '-') {
                    $tglFmt = '';
                }
                if ($tmp !== '' && $tglFmt !== '') {
                    return $tmp . ', ' . $tglFmt;
                }
                return $tmp !== '' ? $tmp : ($tglFmt !== '' ? $tglFmt : '-');
            case 'jenis_kelamin':
                return !empty($g['JenisKelamin']) ? (string) $g['JenisKelamin'] : '-';
            case 'pendidikan':
                return !empty($g['PendidikanTerakhir']) ? (string) $g['PendidikanTerakhir'] : '-';
            case 'npwp':
                return !empty($g['Npwp']) ? (string) $g['Npwp'] : '-';
            case 'no_sk':
                return !empty($g['NoSk']) ? (string) $g['NoSk'] : '-';
            case 'status_kepegawaian':
                return !empty($r['namaStatus']) ? (string) $r['namaStatus'] : '-';
            case 'peran':
                return !empty($r['namaPeran']) ? (string) $r['namaPeran'] : '-';
            case 'catatan':
                return (string) ($r['Catatan'] ?? '');
            case 'tanda_tangan':
                return ($idx + 1) . '.';
            default:
                return '-';
        }
    }

    /**
     * Export rekap & daftar peserta insentif ke PDF (Dompdf A4 Landscape).
     */
    public function exportPdf($idList)
    {
        if ($deny = $this->guardAdmin(false)) {
            return $deny;
        }

        $exportData = $this->prepareExportData((int) $idList);
        if ($exportData === null) {
            return redirect()->to(base_url('backend/insentif'))->with('error', 'Daftar insentif tidak ditemukan.');
        }

        $html = view('backend/insentif/pdf_export', $exportData);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('isJavascriptEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'Rekap_Peserta_' . url_title($exportData['list']['NamaList'], '_', true) . '_' . date('Ymd') . '.pdf';

        if (ob_get_level()) {
            ob_end_clean();
        }

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($dompdf->output());
    }

    /**
     * Siapkan data & filter untuk keperluan export Excel / PDF.
     */
    private function prepareExportData(int $idList): ?array
    {
        $list = $this->listModel->find($idList);
        if (!$list) {
            return null;
        }

        $requiredBerkas = !empty($list['CekBerkas'])
            ? $this->listBerkasModel->getBerkasForList($idList)
            : [];

        $hydrated = $this->pesertaModel->getHydratedPesertaByList($idList, $requiredBerkas);
        $rows = $hydrated['rows'];

        $filterStatus      = (string) ($this->request->getGet('status_kat') ?? '');
        $filterPeran       = (string) ($this->request->getGet('peran_kat') ?? '');
        $filterTpq         = (string) ($this->request->getGet('tpq') ?? '');
        $filterKelengkapan = (string) ($this->request->getGet('kelengkapan') ?? '');

        $filtered = array_values(array_filter($rows, static function (array $r) use ($filterStatus, $filterPeran, $filterTpq, $filterKelengkapan): bool {
            if ($filterStatus !== '') {
                if ($filterStatus === 'unassigned' && $r['IdKategoriStatus'] !== null) {
                    return false;
                }
                if ($filterStatus !== 'unassigned' && (string) ($r['IdKategoriStatus'] ?? '') !== $filterStatus) {
                    return false;
                }
            }
            if ($filterPeran !== '') {
                if ($filterPeran === 'unassigned' && $r['IdKategoriPeran'] !== null) {
                    return false;
                }
                if ($filterPeran !== 'unassigned' && (string) ($r['IdKategoriPeran'] ?? '') !== $filterPeran) {
                    return false;
                }
            }
            if ($filterTpq !== '' && (string) ($r['IdTpq'] ?? '') !== $filterTpq) {
                return false;
            }
            if ($filterKelengkapan === 'lengkap' && !$r['isComplete']) {
                return false;
            }
            if ($filterKelengkapan === 'belum' && $r['isComplete']) {
                return false;
            }
            return true;
        }));

        return [
            'list'           => $list,
            'rows'           => $filtered,
            'summary'        => $hydrated['summary'],
            'requiredBerkas' => $requiredBerkas,
            'filters'        => [
                'status_kat'  => $filterStatus,
                'peran_kat'   => $filterPeran,
                'tpq'         => $filterTpq,
                'kelengkapan' => $filterKelengkapan,
            ],
        ];
    }

    /**
     * Sinkronkan kolom legacy tbl_guru.JenisPenerimaInsentif agar cetak PDF lama tetap sesuai.
     */
    private function syncGuruJenisPenerimaInsentif(array $guruIds, ?int $idKategoriPeran): void
    {
        if (empty($guruIds)) {
            return;
        }

        $namaPeran = null;
        if ($idKategoriPeran !== null && $idKategoriPeran > 0) {
            $kat = $this->kategoriModel->find($idKategoriPeran);
            if ($kat && ($kat['Grup'] ?? '') === 'peran') {
                $namaPeran = $kat['Nama'];
            }
        }

        $db = \Config\Database::connect();
        $db->table('tbl_guru')
            ->whereIn('IdGuru', $guruIds)
            ->update(['JenisPenerimaInsentif' => $namaPeran]);
    }

    /**
     * Ambil nilai distinct wilayah dari tbl_guru untuk dropdown dinamis.
     */
    private function getDistinctWilayah(): array
    {
        $db = \Config\Database::connect();
        $rows = $db->table('tbl_guru')
            ->select('Provinsi, Kabupaten, KelurahanDesa')
            ->get()
            ->getResultArray();

        $provinsi = [];
        $kabupaten = [];
        $kelurahan = [];

        foreach ($rows as $r) {
            $p = trim((string) ($r['Provinsi'] ?? ''));
            $k = trim((string) ($r['Kabupaten'] ?? ''));
            $kl = trim((string) ($r['KelurahanDesa'] ?? ''));
            if ($p !== '') {
                $provinsi[strtoupper($p)] = toTitleCase($p);
            }
            if ($k !== '') {
                $kabupaten[strtoupper($k)] = toTitleCase($k);
            }
            if ($kl !== '') {
                $kelurahan[strtolower($kl)] = toTitleCase($kl);
            }
        }

        ksort($provinsi);
        ksort($kabupaten);
        asort($kelurahan);

        return [
            'provinsi'  => array_values($provinsi),
            'kabupaten' => array_values($kabupaten),
            'kelurahan' => array_values($kelurahan),
        ];
    }

    private function getLampiranPrintConfig(): array
    {
        $validModes = ['color', 'grayscale', 'bw_soft', 'bw_medium', 'bw_high'];
        $defaults = [
            'ktp'                => true,
            'bpr'                => true,
            'brk'                => false,
            'kk'                 => true,
            'default_scale_mode' => 'color',
            'item_scale_modes'   => [],
        ];
        $saved = $this->toolsModel->getSetting('default', 'guru_berkas_print_config');
        if (!is_array($saved)) {
            return $defaults;
        }
        $defaultScale = (string) ($saved['default_scale_mode'] ?? 'color');
        if (!in_array($defaultScale, $validModes, true)) {
            $defaultScale = 'color';
        }
        $itemScales = [];
        if (!empty($saved['item_scale_modes']) && is_array($saved['item_scale_modes'])) {
            foreach ($saved['item_scale_modes'] as $k => $v) {
                if (in_array((string) $v, $validModes, true)) {
                    $itemScales[strtolower((string) $k)] = (string) $v;
                }
            }
        }
        return [
            'ktp'                => isset($saved['ktp']) ? (bool) $saved['ktp'] : true,
            'bpr'                => isset($saved['bpr']) ? (bool) $saved['bpr'] : true,
            'brk'                => isset($saved['brk']) ? (bool) $saved['brk'] : false,
            'kk'                 => isset($saved['kk']) ? (bool) $saved['kk'] : true,
            'default_scale_mode' => $defaultScale,
            'item_scale_modes'   => $itemScales,
        ];
    }

    private function getCustomLampiranSettings(bool $activeOnly = false): array
    {
        $raw = $this->toolsModel->getSetting('default', 'guru_berkas_lampiran_custom');
        if (!is_array($raw)) {
            return [];
        }
        $items = [];
        foreach ($raw as $row) {
            if (!is_array($row) || empty($row['nama'])) {
                continue;
            }
            $aktif = isset($row['aktif']) ? (bool) $row['aktif'] : true;
            if ($activeOnly && !$aktif) {
                continue;
            }
            $items[] = [
                'kode'             => (string) ($row['kode'] ?? url_title((string) $row['nama'], '_', true)),
                'nama'             => trim((string) $row['nama']),
                'deskripsi'        => trim((string) ($row['deskripsi'] ?? '')),
                'aspect_ratio'     => (string) ($row['aspect_ratio'] ?? 'free'),
                'save_max_width'   => max(0, min(4000, (int) ($row['save_max_width'] ?? 1600))),
                'save_max_height'  => max(0, min(4000, (int) ($row['save_max_height'] ?? 1600))),
                'include_in_print' => isset($row['include_in_print']) ? (bool) $row['include_in_print'] : false,
                'aktif'            => $aktif,
            ];
        }
        return $items;
    }

    /**
     * Simpan atau perbarui profil pengaturan surat (Nomor Surat, Tahun Usulan, Tujuan, dll.).
     */
    public function saveSuratPreset()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $suratLib = new InsentifSuratConfig();
        $config   = $suratLib->getConfig();

        $id               = trim((string) ($this->request->getPost('id') ?? ''));
        $namaPreset       = trim((string) ($this->request->getPost('nama_preset') ?? ''));
        $nomorSurat       = trim((string) ($this->request->getPost('nomor_surat') ?? ''));
        $perihal          = trim((string) ($this->request->getPost('perihal') ?? 'Rekomendasi Guru TPQ'));
        $tahunUsulan      = trim((string) ($this->request->getPost('tahun_usulan') ?? '{TAHUN_LIST}'));
        $tujuanJabatan    = trim((string) ($this->request->getPost('tujuan_jabatan') ?? ''));
        $tujuanCq         = trim((string) ($this->request->getPost('tujuan_cq') ?? ''));
        $tujuanWilayah    = trim((string) ($this->request->getPost('tujuan_wilayah') ?? ''));
        $tujuanTempat     = trim((string) ($this->request->getPost('tujuan_tempat') ?? 'Tempat'));
        $programUsulan    = trim((string) ($this->request->getPost('program_usulan') ?? ''));
        $instansiKas      = trim((string) ($this->request->getPost('instansi_kas_daerah') ?? ''));
        $tempatSurat      = trim((string) ($this->request->getPost('tempat_surat') ?? 'Seri Kuala Lobam'));
        $modeTanggal      = ($this->request->getPost('mode_tanggal') === 'custom') ? 'custom' : 'auto';
        $tanggalCustom    = trim((string) ($this->request->getPost('tanggal_custom') ?? date('Y-m-d')));
        $jabatanTtd       = trim((string) ($this->request->getPost('jabatan_ttd') ?? 'Ketua FKPQ'));
        $namaTtd          = trim((string) ($this->request->getPost('nama_ttd') ?? ''));
        $assignIdList     = (int) ($this->request->getPost('assign_id_list') ?? 0);
        $setAsDefault     = (string) ($this->request->getPost('set_as_default') ?? '') === '1';

        if ($namaPreset === '') {
            return $this->jsonError('Nama profil surat wajib diisi.');
        }
        if ($nomorSurat === '') {
            return $this->jsonError('Nomor surat wajib diisi.');
        }

        if ($id === '' || !isset($config['presets'][$id])) {
            $baseId = url_title($namaPreset, '_', true) ?: 'surat';
            $id     = $baseId;
            $suffix = 1;
            while (isset($config['presets'][$id])) {
                $id = $baseId . '_' . $suffix++;
            }
        }

        $config['presets'][$id] = [
            'id'                  => $id,
            'nama_preset'         => $namaPreset,
            'nomor_surat'         => $nomorSurat,
            'perihal'             => $perihal !== '' ? $perihal : 'Rekomendasi Guru TPQ',
            'tahun_usulan'        => $tahunUsulan !== '' ? $tahunUsulan : '{TAHUN_LIST}',
            'tujuan_jabatan'      => $tujuanJabatan,
            'tujuan_cq'           => $tujuanCq,
            'tujuan_wilayah'      => $tujuanWilayah,
            'tujuan_tempat'       => $tujuanTempat !== '' ? $tujuanTempat : 'Tempat',
            'program_usulan'      => $programUsulan,
            'instansi_kas_daerah' => $instansiKas,
            'tempat_surat'        => $tempatSurat !== '' ? $tempatSurat : 'Seri Kuala Lobam',
            'mode_tanggal'        => $modeTanggal,
            'tanggal_custom'      => preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalCustom) ? $tanggalCustom : date('Y-m-d'),
            'jabatan_ttd'         => $jabatanTtd !== '' ? $jabatanTtd : 'Ketua FKPQ',
            'nama_ttd'            => $namaTtd,
        ];

        if ($setAsDefault) {
            $config['default_preset_id'] = $id;
        }
        if ($assignIdList > 0) {
            $config['list_preset_map'][(string) $assignIdList] = $id;
        }

        $ok = $suratLib->saveConfig($config);
        return $this->response->setJSON([
            'success' => $ok,
            'id'      => $id,
            'message' => $ok ? 'Profil pengaturan surat berhasil disimpan.' : 'Gagal menyimpan pengaturan surat.',
        ]);
    }

    /**
     * Hapus profil pengaturan surat.
     */
    public function deleteSuratPreset()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $id       = trim((string) ($this->request->getPost('id') ?? ''));
        $suratLib = new InsentifSuratConfig();
        $config   = $suratLib->getConfig();

        if (!isset($config['presets'][$id])) {
            return $this->jsonError('Profil surat tidak ditemukan.', 404);
        }
        if (count($config['presets']) <= 1) {
            return $this->jsonError('Minimal harus tersisa satu profil pengaturan surat.');
        }

        unset($config['presets'][$id]);
        if ($config['default_preset_id'] === $id) {
            $config['default_preset_id'] = (string) array_key_first($config['presets']);
        }
        foreach ($config['list_preset_map'] as $lid => $pid) {
            if ($pid === $id) {
                unset($config['list_preset_map'][$lid]);
            }
        }

        $ok = $suratLib->saveConfig($config);
        return $this->response->setJSON([
            'success' => $ok,
            'message' => $ok ? 'Profil surat berhasil dihapus.' : 'Gagal menghapus profil surat.',
        ]);
    }

    /**
     * Tetapkan profil surat default global.
     */
    public function setDefaultSuratPreset()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $id       = trim((string) ($this->request->getPost('id') ?? ''));
        $suratLib = new InsentifSuratConfig();
        $config   = $suratLib->getConfig();

        if (!isset($config['presets'][$id])) {
            return $this->jsonError('Profil surat tidak ditemukan.', 404);
        }

        $config['default_preset_id'] = $id;
        $ok = $suratLib->saveConfig($config);
        return $this->response->setJSON([
            'success' => $ok,
            'message' => $ok ? 'Profil surat default berhasil diperbarui.' : 'Gagal memperbarui default.',
        ]);
    }

    /**
     * Tetapkan profil surat aktif untuk suatu list insentif tertentu.
     */
    public function setListSuratPreset()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $idList   = (int) ($this->request->getPost('idList') ?? 0);
        $presetId = trim((string) ($this->request->getPost('presetId') ?? ''));

        $suratLib = new InsentifSuratConfig();
        $config   = $suratLib->getConfig();

        if ($idList <= 0 || !$this->listModel->find($idList)) {
            return $this->jsonError('Daftar insentif tidak ditemukan.', 404);
        }
        if (!isset($config['presets'][$presetId])) {
            return $this->jsonError('Profil surat tidak ditemukan.', 404);
        }

        $config['list_preset_map'][(string) $idList] = $presetId;
        $ok = $suratLib->saveConfig($config);
        $resolved = $suratLib->resolveForPrint($presetId, $idList);

        return $this->response->setJSON([
            'success'  => $ok,
            'resolved' => $resolved,
            'message'  => $ok ? 'Profil surat untuk list berhasil diperbarui.' : 'Gagal menyimpan pilihan profil surat.',
        ]);
    }

    /**
     * Simpan atau perbarui profil setting kolom Export Excel.
     */
    public function saveExcelPreset()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload) || empty($payload)) {
            $payload = $this->request->getPost();
        }

        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            return $this->jsonError('Nama profil export Excel wajib diisi.');
        }

        $rawCols = $payload['columns'] ?? [];
        if (is_string($rawCols)) {
            $rawCols = json_decode($rawCols, true);
        }
        if (!is_array($rawCols) || empty($rawCols)) {
            return $this->jsonError('Pilih minimal 1 kolom untuk profil export Excel.');
        }

        $config = InsentifExcelConfig::getConfig();
        $presetId = InsentifExcelConfig::sanitizeId((string) ($payload['id'] ?? ''));
        if ($presetId === '') {
            $presetId = InsentifExcelConfig::sanitizeId($name);
            if ($presetId === '') {
                $presetId = 'preset_' . time();
            }
            $baseId = $presetId;
            $n = 2;
            while (isset($config['presets'][$presetId])) {
                $presetId = $baseId . '_' . $n;
                $n++;
            }
        }

        $normalized = InsentifExcelConfig::normalizePreset($presetId, [
            'id'                => $presetId,
            'name'              => $name,
            'show_header_title' => !empty($payload['show_header_title']),
            'row_height_px'     => (int) ($payload['row_height_px'] ?? 28),
            'date_format'       => (string) ($payload['date_format'] ?? 'd F Y'),
            'columns'           => $rawCols,
        ]);

        $config['presets'][$presetId] = $normalized;
        if (!empty($payload['set_as_default'])) {
            $config['default_preset_id'] = $presetId;
        }

        $ok = InsentifExcelConfig::saveConfig($config);
        return $this->response->setJSON([
            'success' => $ok,
            'preset'  => $normalized,
            'config'  => $config,
            'message' => $ok ? 'Profil export Excel berhasil disimpan.' : 'Gagal menyimpan profil export Excel.',
        ]);
    }

    /**
     * Hapus profil setting Export Excel (minimal 1 profil tersisa).
     */
    public function deleteExcelPreset()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $presetId = InsentifExcelConfig::sanitizeId((string) $this->request->getPost('id'));
        $config   = InsentifExcelConfig::getConfig();

        if ($presetId === '' || !isset($config['presets'][$presetId])) {
            return $this->jsonError('Profil export Excel tidak ditemukan.', 404);
        }
        if (count($config['presets']) <= 1) {
            return $this->jsonError('Minimal harus tersisa 1 profil export Excel.');
        }

        unset($config['presets'][$presetId]);
        if ($config['default_preset_id'] === $presetId) {
            $config['default_preset_id'] = array_key_first($config['presets']);
        }
        foreach ($config['list_presets'] as $lid => $pid) {
            if ($pid === $presetId) {
                unset($config['list_presets'][$lid]);
            }
        }

        $ok = InsentifExcelConfig::saveConfig($config);
        return $this->response->setJSON([
            'success' => $ok,
            'config'  => $config,
            'message' => $ok ? 'Profil export Excel berhasil dihapus.' : 'Gagal menghapus profil export Excel.',
        ]);
    }

    /**
     * Tetapkan profil default global Export Excel.
     */
    public function setDefaultExcelPreset()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $presetId = InsentifExcelConfig::sanitizeId((string) $this->request->getPost('id'));
        $config   = InsentifExcelConfig::getConfig();

        if ($presetId === '' || !isset($config['presets'][$presetId])) {
            return $this->jsonError('Profil export Excel tidak ditemukan.', 404);
        }

        $config['default_preset_id'] = $presetId;
        $ok = InsentifExcelConfig::saveConfig($config);

        return $this->response->setJSON([
            'success' => $ok,
            'config'  => $config,
            'message' => $ok ? 'Profil default export Excel berhasil diperbarui.' : 'Gagal memperbarui profil default.',
        ]);
    }

    /**
     * Tetapkan profil Export Excel spesifik untuk satu list insentif.
     */
    public function setListExcelPreset()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $idList   = (int) $this->request->getPost('id_list');
        $presetId = InsentifExcelConfig::sanitizeId((string) $this->request->getPost('preset_id'));
        $config   = InsentifExcelConfig::getConfig();

        if ($idList <= 0 || !$this->listModel->find($idList)) {
            return $this->jsonError('Daftar insentif tidak ditemukan.', 404);
        }
        if ($presetId === '' || !isset($config['presets'][$presetId])) {
            return $this->jsonError('Profil export Excel tidak ditemukan.', 404);
        }

        $config['list_presets'][(string) $idList] = $presetId;
        $ok = InsentifExcelConfig::saveConfig($config);

        return $this->response->setJSON([
            'success'   => $ok,
            'preset_id' => $presetId,
            'message'   => $ok ? 'Format export Excel untuk list berhasil diperbarui.' : 'Gagal menyimpan format export Excel.',
        ]);
    }

    /**
     * Render preview tabel Excel langsung di modal tanpa perlu mengunduh file.
     */
    public function previewExcel()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload) || empty($payload)) {
            $payload = $this->request->getPost();
        }

        $idList = (int) ($payload['id_list'] ?? 0);
        if ($idList <= 0) {
            return $this->jsonError('Pilih daftar (list) insentif terlebih dahulu untuk menampilkan preview.');
        }

        $exportData = $this->prepareExportData($idList);
        if ($exportData === null) {
            return $this->jsonError('Daftar insentif tidak ditemukan.', 404);
        }

        $rawCols = $payload['columns'] ?? [];
        if (is_string($rawCols)) {
            $rawCols = json_decode($rawCols, true);
        }
        if (!is_array($rawCols) || empty($rawCols)) {
            return $this->jsonError('Pilih minimal 1 kolom untuk ditampilkan pada preview.');
        }

        $preset = InsentifExcelConfig::normalizePreset('preview', [
            'id'                => 'preview',
            'name'              => trim((string) ($payload['name'] ?? 'Preview Format Excel')) ?: 'Preview Format Excel',
            'show_header_title' => !empty($payload['show_header_title']),
            'row_height_px'     => (int) ($payload['row_height_px'] ?? 28),
            'date_format'       => (string) ($payload['date_format'] ?? 'd F Y'),
            'columns'           => $rawCols,
        ]);

        $totalRows = count($exportData['rows']);
        $previewData = $exportData;
        $previewData['rows'] = array_slice($exportData['rows'], 0, 15);

        $html = $this->renderExcelHtml($previewData, $preset, true);

        return $this->response->setJSON([
            'success'      => true,
            'html'         => $html,
            'total_rows'   => $totalRows,
            'preview_rows' => count($previewData['rows']),
        ]);
    }

    /**
     * AJAX: Ambil data cakupan pendaftaran guru lintas list berdasarkan Tahun Pengajuan & filter.
     */
    public function coverage()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $data = $this->pesertaModel->getCoverageData([
            'tahun'        => (string) ($this->request->getGet('tahun') ?? ''),
            'activeListId' => (int) ($this->request->getGet('active_list') ?? 0),
            'kabupaten'    => (string) ($this->request->getGet('kabupaten') ?? ''),
            'idTpq'        => (string) ($this->request->getGet('tpq') ?? ''),
            'statusGuru'   => $this->request->getGet('status_guru') !== null
                ? (string) $this->request->getGet('status_guru')
                : '1',
        ]);

        return $this->response->setJSON([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * AJAX: Atur status kepegawaian guru langsung dari tab Cakupan Guru (berlaku untuk guru terdaftar maupun belum terdaftar).
     */
    public function setGuruStatusPeg()
    {
        if ($deny = $this->guardAdmin(true)) {
            return $deny;
        }

        $idGuru = trim((string) ($this->request->getPost('idGuru') ?? ''));
        $rawVal = trim((string) ($this->request->getPost('statusId') ?? ''));
        $statusId = ($rawVal !== '' && ctype_digit($rawVal) && (int) $rawVal > 0) ? (int) $rawVal : null;

        if ($idGuru === '' || !$this->guruModel->find($idGuru)) {
            return $this->jsonError('Data guru tidak ditemukan.', 404);
        }

        if ($statusId !== null) {
            $kat = $this->kategoriModel->find($statusId);
            if (!$kat || ($kat['Grup'] ?? '') !== 'status_kepegawaian') {
                return $this->jsonError('Kategori status kepegawaian tidak valid.');
            }
        }

        $ok = InsentifPesertaModel::saveGuruStatusPeg($idGuru, $statusId);

        return $this->response->setJSON([
            'success' => $ok,
            'message' => $ok ? 'Status kepegawaian guru berhasil diperbarui.' : 'Gagal menyimpan status kepegawaian.',
        ]);
    }

    /**
     * Pastikan hanya Admin yang dapat mengakses semua aksi di controller ini.
     */
    private function guardAdmin(bool $isJson)
    {
        if (function_exists('in_groups') && in_groups('Admin')) {
            return null;
        }

        if ($isJson || $this->request->isAJAX()) {
            return $this->jsonError('Akses ditolak. Fitur ini khusus Admin.', 403);
        }

        return redirect()->to(base_url('/'))->with('error', 'Akses ditolak. Halaman ini khusus Admin.');
    }

    private function jsonError(string $message, int $status = 400)
    {
        return $this->response->setStatusCode($status)->setJSON([
            'success' => false,
            'message' => $message,
        ]);
    }
}
