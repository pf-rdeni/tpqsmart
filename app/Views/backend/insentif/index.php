<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>
<?php
$activeListId = $activeList ? (int) $activeList['id'] : 0;
$viewLists    = $filteredLists ?? ($lists ?? []);
$selectedYear = (string) ($selectedYear ?? 'all');
$filterYears  = $filterYears ?? [];
$totalLists   = count($viewLists);
$nonArchivedLists = array_values(array_filter($viewLists, static fn($l) => ($l['Status'] ?? '') !== 'arsip'));
$viewSummary  = array_intersect_key($listSummaryMap ?? [], array_flip(array_map(static fn($l) => (int) $l['id'], $viewLists)));
$yearCounts   = array_count_values(array_map(static fn($l) => (string) ($l['TahunAnggaran'] ?? ''), $lists ?? []));
$overviewUrl  = base_url('backend/insentif?list=overview&tahun=' . rawurlencode($selectedYear));
$levelBadgeMap = [
    'kabupaten' => ['label' => 'Kab',  'class' => 'badge-primary'],
    'provinsi'  => ['label' => 'Prov', 'class' => 'badge-purple bg-indigo'],
    'lainnya'   => ['label' => 'List', 'class' => 'badge-secondary'],
];
$statusBadgeMap = [
    'aktif' => 'badge-success',
    'draft' => 'badge-warning',
    'arsip' => 'badge-secondary',
];
?>
<style>
    .insentif-nav-bar {
        gap: 8px;
    }
    .insentif-nav-sep {
        width: 1px;
        align-self: stretch;
        background: #dee2e6;
    }
    .insentif-year-select {
        width: auto;
        flex: 0 0 auto;
    }
    .insentif-list-dropdown {
        flex: 1 1 260px;
        min-width: 0;
        max-width: 520px;
    }
    .insentif-list-dropdown > .btn {
        width: 100%;
        display: flex;
        align-items: center;
        text-align: left;
        background: #fff;
    }
    .insentif-list-name {
        flex: 1 1 auto;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-weight: 600;
    }
    .insentif-list-menu {
        width: 100%;
        min-width: 280px;
        max-height: 360px;
        overflow-y: auto;
    }
    .insentif-list-menu .dropdown-item {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .insentif-list-menu .dropdown-item.active .text-muted {
        color: rgba(255, 255, 255, 0.8) !important;
    }
    .filter-pill-btn {
        border-radius: 20px;
        padding: 3px 11px;
        font-size: 12px;
        margin-right: 4px;
        margin-bottom: 4px;
        transition: all 0.15s ease;
    }
    .filter-pill-btn.active {
        box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.35);
        font-weight: 700;
    }
    .bulk-action-bar {
        display: none;
        background: #fff8e1;
        border: 1px solid #ffe082;
        border-radius: 6px;
        padding: 8px 12px;
    }
    .berkas-matrix-cell {
        min-width: 68px;
        text-align: center;
        vertical-align: middle !important;
    }
    #tabelCakupanGuru {
        table-layout: fixed;
        width: 100% !important;
    }
    #tabelCakupanGuru th,
    #tabelCakupanGuru td {
        word-wrap: break-word;
        overflow-wrap: break-word;
        white-space: normal;
    }
    #tabelCakupanGuru thead th {
        position: relative;
        user-select: none;
    }
    .cov-col-resizer {
        position: absolute;
        top: 0;
        right: 0;
        width: 7px;
        height: 100%;
        cursor: col-resize;
        z-index: 5;
        background: transparent;
    }
    .cov-col-resizer:hover,
    .cov-col-resizer.resizing {
        background: rgba(0, 123, 255, 0.35);
    }
</style>

<div class="col-12">
    <div class="card card-outline card-primary">
        <div class="card-header">
            <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                <div>
                    <h3 class="card-title mb-0">
                        <i class="fas fa-hand-holding-usd text-primary mr-1"></i>
                        Manajemen Daftar Peserta Insentif (Admin)
                    </h3>
                </div>
                <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                    <button type="button" class="btn btn-primary btn-sm" id="btnOpenNewList">
                        <i class="fas fa-plus mr-1"></i> Buat List Baru
                    </button>
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-cog mr-1"></i> Pengaturan &amp; Master
                        </button>
                        <div class="dropdown-menu dropdown-menu-right shadow-sm">
                            <h6 class="dropdown-header">Data Master</h6>
                            <button type="button" class="dropdown-item" data-toggle="modal" data-target="#modalKelolaKategori">
                                <i class="fas fa-tags fa-fw text-info mr-1"></i> Kelola Kategori
                            </button>
                            <button type="button" class="dropdown-item" data-toggle="modal" data-target="#modalMasterBerkas">
                                <i class="fas fa-file-alt fa-fw text-secondary mr-1"></i> Master Berkas
                            </button>
                            <div class="dropdown-divider"></div>
                            <h6 class="dropdown-header">Format Cetak &amp; Export</h6>
                            <button type="button" class="dropdown-item" data-toggle="modal" data-target="#modalSettingSurat">
                                <i class="fas fa-envelope-open-text fa-fw text-dark mr-1"></i> Setting Surat &amp; Nomor
                            </button>
                            <button type="button" class="dropdown-item" data-toggle="modal" data-target="#modalSettingExcel">
                                <i class="fas fa-table fa-fw text-success mr-1"></i> Setting Export Excel
                            </button>
                            <div class="dropdown-divider"></div>
                            <a href="<?= base_url('backend/guru/showBerkasLampiran') ?>" class="dropdown-item">
                                <i class="fas fa-folder-open fa-fw text-primary mr-1"></i> Berkas Lampiran Guru
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bar Navigasi: Ikhtisar | Tahun | Nama Daftar -->
        <div class="card-header bg-light py-2 border-bottom">
            <div class="insentif-nav-bar d-flex flex-wrap align-items-center">
                <a class="btn btn-sm <?= $isOverview ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= $overviewUrl ?>">
                    <i class="fas fa-th-list mr-1"></i> Ikhtisar
                    <span class="badge <?= $isOverview ? 'badge-light' : 'badge-primary' ?> ml-1"><?= $totalLists ?></span>
                </a>

                <div class="insentif-nav-sep d-none d-sm-block"></div>

                <div class="input-group input-group-sm insentif-year-select">
                    <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-calendar-alt mr-1"></i> Tahun</span>
                    </div>
                    <select id="filterTahunInsentif" class="custom-select custom-select-sm"
                            data-overview="<?= $isOverview ? '1' : '0' ?>">
                        <option value="all" <?= $selectedYear === 'all' ? 'selected' : '' ?>>Semua Tahun (<?= count($lists ?? []) ?>)</option>
                        <?php foreach ($filterYears as $yr): ?>
                            <option value="<?= esc($yr, 'attr') ?>" <?= $selectedYear === (string) $yr ? 'selected' : '' ?>>
                                <?= esc($yr) ?> (<?= (int) ($yearCounts[(string) $yr] ?? 0) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="insentif-nav-sep d-none d-sm-block"></div>

                <div class="dropdown insentif-list-dropdown">
                    <?php
                    $btnLvl = $activeList ? ($levelBadgeMap[$activeList['Level']] ?? $levelBadgeMap['lainnya']) : null;
                    $btnCnt = $activeList ? ($listSummaryMap[$activeListId]['totalPeserta'] ?? 0) : 0;
                    ?>
                    <button type="button" class="btn btn-sm <?= $isOverview ? 'btn-outline-secondary' : 'btn-outline-primary' ?> dropdown-toggle"
                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                            title="<?= esc($activeList && !$isOverview ? $activeList['NamaList'] : 'Pilih Daftar Insentif', 'attr') ?>">
                        <i class="fas fa-list-ul mr-2 text-muted"></i>
                        <?php if ($activeList && !$isOverview): ?>
                            <span class="badge <?= $btnLvl['class'] ?> mr-1"><?= $btnLvl['label'] ?></span>
                            <span class="insentif-list-name"><?= esc($activeList['NamaList']) ?></span>
                            <span class="badge badge-pill badge-secondary ml-1 mr-1"><?= $btnCnt ?></span>
                        <?php else: ?>
                            <span class="insentif-list-name text-muted font-weight-normal">Pilih Daftar Insentif...</span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu insentif-list-menu shadow-sm">
                        <h6 class="dropdown-header">
                            Daftar <?= $selectedYear === 'all' ? 'Semua Tahun' : 'Tahun ' . esc($selectedYear) ?>
                            (<?= count($nonArchivedLists) ?>)
                        </h6>
                        <?php if (empty($nonArchivedLists)): ?>
                            <span class="dropdown-item-text text-muted small">Tidak ada daftar pada tahun ini.</span>
                        <?php endif; ?>
                        <?php foreach ($nonArchivedLists as $l): ?>
                            <?php
                            $lid = (int) $l['id'];
                            $lvl = $levelBadgeMap[$l['Level']] ?? $levelBadgeMap['lainnya'];
                            $cnt = $listSummaryMap[$lid]['totalPeserta'] ?? 0;
                            ?>
                            <a class="dropdown-item <?= (!$isOverview && $activeListId === $lid) ? 'active' : '' ?>"
                               href="<?= base_url('backend/insentif?list=' . $lid) ?>"
                               title="<?= esc($l['NamaList'], 'attr') ?>">
                                <span class="badge <?= $lvl['class'] ?>"><?= $lvl['label'] ?></span>
                                <span class="insentif-list-name font-weight-normal"><?= esc($l['NamaList']) ?></span>
                                <?php if ($selectedYear === 'all'): ?>
                                    <small class="text-muted"><?= esc($l['TahunAnggaran']) ?></small>
                                <?php endif; ?>
                                <?php if (($l['Status'] ?? '') === 'draft'): ?>
                                    <span class="badge badge-warning">Draft</span>
                                <?php endif; ?>
                                <span class="badge badge-pill badge-secondary"><?= $cnt ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-body">
            <?php if ($isOverview): ?>
                <!-- ==================== TAB IKHTISAR SEMUA LIST ==================== -->
                <div class="row mb-3">
                    <div class="col-md-3 col-sm-6">
                        <div class="info-box bg-light">
                            <span class="info-box-icon bg-primary"><i class="fas fa-layer-group"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Total Daftar Insentif</span>
                                <span class="info-box-number"><?= $totalLists ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="info-box bg-light">
                            <span class="info-box-icon bg-success"><i class="fas fa-users"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Total Peserta Terdaftar</span>
                                <span class="info-box-number"><?= array_sum(array_column($viewSummary, 'totalPeserta')) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="info-box bg-light">
                            <span class="info-box-icon bg-info"><i class="fas fa-check-double"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Peserta Berkas Lengkap</span>
                                <span class="info-box-number"><?= array_sum(array_column($viewSummary, 'completeCount')) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="info-box bg-light">
                            <span class="info-box-icon bg-warning"><i class="fas fa-exclamation-triangle"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Berkas Belum Lengkap</span>
                                <span class="info-box-number"><?= array_sum(array_column($viewSummary, 'incompleteCount')) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($nonArchivedLists)): ?>
                    <div class="mb-3 d-flex justify-content-end">
                        <a href="<?= base_url('backend/insentif?list=' . (int) $nonArchivedLists[0]['id'] . '&tab=cakupan') ?>"
                           class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-user-check mr-1"></i> Lihat Cakupan Guru (Lintas List)
                        </a>
                    </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table id="tabelIkhtisarList" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="40" class="text-center">No</th>
                                <th>Nama Daftar Insentif</th>
                                <th>Level</th>
                                <th>Wilayah</th>
                                <th class="text-center">Tahun</th>
                                <th class="text-center">Peserta</th>
                                <th>Progres Kelengkapan Berkas</th>
                                <th class="text-center">Status</th>
                                <th width="190" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($viewLists as $idx => $l): ?>
                                <?php
                                $lid = (int) $l['id'];
                                $sm  = $listSummaryMap[$lid] ?? ['totalPeserta' => 0, 'completeCount' => 0, 'incompleteCount' => 0, 'requiredCount' => 0];
                                $tot = $sm['totalPeserta'];
                                $cmp = $sm['completeCount'];
                                $pct = $tot > 0 ? round(($cmp / $tot) * 100) : 0;
                                $lvlBadge = $levelBadgeMap[$l['Level']] ?? $levelBadgeMap['lainnya'];
                                $stBadge  = $statusBadgeMap[$l['Status']] ?? 'badge-secondary';
                                ?>
                                <tr>
                                    <td class="text-center"><?= $idx + 1 ?></td>
                                    <td>
                                        <a href="<?= base_url('backend/insentif?list=' . $lid) ?>" class="font-weight-bold">
                                            <?= esc($l['NamaList']) ?>
                                        </a>
                                        <?php if (!empty($l['Keterangan'])): ?>
                                            <br><small class="text-muted"><?= esc($l['Keterangan']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $lvlBadge['class'] ?>"><?= esc(ucfirst($l['Level'])) ?></span>
                                    </td>
                                    <td>
                                        <?= esc(!empty($l['Provinsi']) ? toTitleCase($l['Provinsi']) : '-') ?>
                                        <?= !empty($l['Kabupaten']) ? '<br><small class="text-muted">' . esc(toTitleCase($l['Kabupaten'])) . '</small>' : '' ?>
                                    </td>
                                    <td class="text-center"><?= esc($l['TahunAnggaran']) ?></td>
                                    <td class="text-center">
                                        <span class="badge badge-info badge-pill"><?= $tot ?> Guru</span>
                                    </td>
                                    <td>
                                        <?php if (empty($l['CekBerkas']) || $sm['requiredCount'] === 0): ?>
                                            <span class="text-muted small"><i class="fas fa-minus-circle"></i> Cek berkas nonaktif / belum diset</span>
                                        <?php else: ?>
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span><?= $cmp ?> / <?= $tot ?> Ready</span>
                                                <strong><?= $pct ?>%</strong>
                                            </div>
                                            <div class="progress progress-xs">
                                                <div class="progress-bar <?= $pct >= 100 ? 'bg-success' : ($pct >= 50 ? 'bg-info' : 'bg-warning') ?>"
                                                     style="width: <?= $pct ?>%"></div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $stBadge ?>"><?= esc(ucfirst($l['Status'])) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?= base_url('backend/insentif?list=' . $lid) ?>" class="btn btn-xs btn-primary" title="Buka List">
                                            <i class="fas fa-folder-open"></i> Buka
                                        </a>
                                        <button type="button" class="btn btn-xs btn-warning btn-edit-list"
                                                data-list="<?= esc(json_encode($l), 'attr') ?>" title="Edit List">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-info btn-duplicate-list"
                                                data-id="<?= $lid ?>"
                                                data-nama="<?= esc($l['NamaList']) ?>"
                                                data-tahun="<?= esc($l['TahunAnggaran']) ?>" title="Duplikasi List">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-danger btn-delete-list"
                                                data-id="<?= $lid ?>"
                                                data-nama="<?= esc($l['NamaList']) ?>" title="Hapus List">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($activeList !== null): ?>
                <!-- ==================== HALAMAN DETAIL LIST AKTIF ==================== -->
                <?php
                $lvlBadge = $levelBadgeMap[$activeList['Level']] ?? $levelBadgeMap['lainnya'];
                $stBadge  = $statusBadgeMap[$activeList['Status']] ?? 'badge-secondary';
                ?>
                <div class="callout callout-info py-2 px-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap: 10px;">
                        <div>
                            <h5 class="mb-1">
                                <span class="badge <?= $lvlBadge['class'] ?> mr-1"><?= esc(strtoupper($activeList['Level'])) ?></span>
                                <strong><?= esc($activeList['NamaList']) ?></strong>
                                <span class="badge <?= $stBadge ?> ml-1"><?= esc(ucfirst($activeList['Status'])) ?></span>
                            </h5>
                            <div class="small text-muted">
                                <i class="fas fa-map-marker-alt mr-1"></i>
                                <?= esc(!empty($activeList['Provinsi']) ? toTitleCase($activeList['Provinsi']) : 'Semua Provinsi') ?>
                                <?= !empty($activeList['Kabupaten']) ? ' &bull; ' . esc(toTitleCase($activeList['Kabupaten'])) : '' ?>
                                &nbsp;|&nbsp;
                                <i class="fas fa-calendar-alt mr-1"></i> Tahun <?= esc($activeList['TahunAnggaran']) ?>
                                <?php if (!empty($activeList['Keterangan'])): ?>
                                    &nbsp;|&nbsp; <?= esc($activeList['Keterangan']) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                            <button type="button" class="btn btn-success btn-sm" id="btnOpenTambahGuru">
                                <i class="fas fa-user-plus mr-1"></i> Pilih / Tambah Guru
                            </button>
                            <div class="btn-group">
                                <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-print mr-1"></i> Cetak &amp; Export
                                </button>
                                <div class="dropdown-menu dropdown-menu-right shadow-sm">
                                    <button type="button" class="dropdown-item" data-toggle="modal" data-target="#modalPrintBulkList">
                                        <i class="fas fa-print fa-fw text-primary mr-1"></i> Print Bulk PDF / ZIP
                                    </button>
                                    <a href="<?= base_url('backend/insentif/export-excel/' . $activeListId . (!empty($activeExcelPresetId) ? '?preset=' . urlencode($activeExcelPresetId) : '')) ?>"
                                       id="btnExportExcelActive"
                                       class="dropdown-item btn-export-filtered"
                                       data-base-url="<?= base_url('backend/insentif/export-excel/' . $activeListId) ?>">
                                        <i class="fas fa-file-excel fa-fw text-success mr-1"></i> Export Excel
                                    </a>
                                    <a href="<?= base_url('backend/insentif/export-pdf/' . $activeListId) ?>"
                                       target="_blank"
                                       class="dropdown-item btn-export-filtered"
                                       data-base-url="<?= base_url('backend/insentif/export-pdf/' . $activeListId) ?>">
                                        <i class="fas fa-file-pdf fa-fw text-danger mr-1"></i> Export PDF Rekap
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <button type="button" class="dropdown-item" data-toggle="modal" data-target="#modalSettingSurat">
                                        <i class="fas fa-envelope-open-text fa-fw text-dark mr-1"></i> Atur Profil Surat...
                                    </button>
                                    <button type="button" class="dropdown-item" data-toggle="modal" data-target="#modalSettingExcel">
                                        <i class="fas fa-table fa-fw text-success mr-1"></i> Atur Format Excel...
                                    </button>
                                </div>
                            </div>
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-ellipsis-h mr-1"></i> Kelola List
                                </button>
                                <div class="dropdown-menu dropdown-menu-right shadow-sm">
                                    <button type="button" class="dropdown-item btn-edit-list"
                                            data-list="<?= esc(json_encode($activeList), 'attr') ?>">
                                        <i class="fas fa-edit fa-fw text-warning mr-1"></i> Edit List
                                    </button>
                                    <button type="button" class="dropdown-item btn-duplicate-list"
                                            data-id="<?= $activeListId ?>"
                                            data-nama="<?= esc($activeList['NamaList']) ?>"
                                            data-tahun="<?= esc($activeList['TahunAnggaran']) ?>">
                                        <i class="fas fa-copy fa-fw text-info mr-1"></i> Duplikasi List
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center pt-2 mt-2 border-top" style="gap: 10px;">
                        <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                            <span class="small font-weight-bold text-primary text-nowrap">
                                <i class="fas fa-file-signature mr-1"></i> Profil Surat:
                            </span>
                            <select id="selectActiveListSuratPreset" class="form-control form-control-sm" style="width: auto; max-width: 350px;">
                                <?php foreach (($suratConfig['presets'] ?? []) as $pId => $pRow): ?>
                                    <?php $rp = $resolvedPresets[$pId] ?? $pRow; ?>
                                    <option value="<?= esc($pId) ?>" <?= ($activeSuratPresetId ?? '') === $pId ? 'selected' : '' ?>>
                                        <?= esc($pRow['nama_preset']) ?> — No: <?= esc($rp['nomor_surat'] ?? '') ?> (Usulan <?= esc($rp['tahun_usulan'] ?? '') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                            <span class="small font-weight-bold text-success text-nowrap">
                                <i class="fas fa-file-excel mr-1"></i> Format Excel:
                            </span>
                            <select id="selectActiveListExcelPreset" class="custom-select custom-select-sm" style="width: auto; max-width: 240px;" title="Pilih format kolom Export Excel untuk list ini">
                                <?php foreach (($excelConfig['presets'] ?? []) as $epId => $ep): ?>
                                    <option value="<?= esc($epId) ?>" <?= ($activeExcelPresetId ?? '') === $epId ? 'selected' : '' ?>>
                                        <?= esc($ep['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Sub-Tab Navigasi List -->
                <ul class="nav nav-pills mb-3" id="listSubTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link <?= $activeTab === 'peserta' ? 'active' : '' ?>"
                           data-toggle="pill" href="#tabPeserta" role="tab">
                            <i class="fas fa-users mr-1"></i> Peserta &amp; Matriks Berkas
                            <span class="badge badge-light ml-1"><?= $pesertaSummary['totalPeserta'] ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeTab === 'berkas' ? 'active' : '' ?>"
                           data-toggle="pill" href="#tabSettingBerkas" role="tab">
                            <i class="fas fa-check-square mr-1"></i> Setting Berkas Wajib
                            <span class="badge badge-light ml-1"><?= count($requiredBerkasIds) ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeTab === 'rekap' ? 'active' : '' ?>"
                           data-toggle="pill" href="#tabRekap" role="tab">
                            <i class="fas fa-chart-bar mr-1"></i> Rekap &amp; Statistik
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeTab === 'cakupan' ? 'active' : '' ?>"
                           id="navTabCakupanGuru"
                           data-toggle="pill" href="#tabCakupanGuru" role="tab">
                            <i class="fas fa-user-check mr-1"></i> Cakupan Guru
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- ========== SUB-TAB 1: PESERTA & MATRIKS BERKAS ========== -->
                    <div class="tab-pane fade <?= $activeTab === 'peserta' ? 'show active' : '' ?>" id="tabPeserta" role="tabpanel">
                        <!-- Bar Filter Dropdown Kategori, TPQ & Kelengkapan -->
                        <div class="border rounded p-2 mb-3 bg-light">
                            <div class="row align-items-end">
                                <div class="col-md-6 col-lg-3 mb-2 mb-lg-0">
                                    <label class="small font-weight-bold text-muted mb-1 d-block">Status Kepegawaian</label>
                                    <div class="dropdown w-100">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-dark dropdown-toggle w-100 d-flex justify-content-between align-items-center"
                                                id="btnFilterStatusDropdown"
                                                data-toggle="dropdown"
                                                aria-haspopup="true"
                                                aria-expanded="false">
                                            <span class="text-truncate" id="filterStatusActiveLabel">
                                                Semua <span class="badge badge-dark ml-1"><?= $pesertaSummary['totalPeserta'] ?></span>
                                            </span>
                                        </button>
                                        <div class="dropdown-menu w-100 shadow-sm" aria-labelledby="btnFilterStatusDropdown">
                                            <button type="button" class="dropdown-item d-flex justify-content-between align-items-center filter-status-pill active"
                                                    data-val="" data-label="Semua" data-warna="dark">
                                                <span><i class="fas fa-circle text-dark mr-1" style="font-size:9px;"></i> Semua</span>
                                                <span class="badge badge-dark ml-2" id="cntStatusAll"><?= $pesertaSummary['totalPeserta'] ?></span>
                                            </button>
                                            <?php foreach ($kategoriStatusActive as $ks): ?>
                                                <?php $sid = (int) $ks['id']; ?>
                                                <button type="button"
                                                        class="dropdown-item d-flex justify-content-between align-items-center filter-status-pill"
                                                        data-val="<?= $sid ?>"
                                                        data-label="<?= esc($ks['Nama']) ?>"
                                                        data-warna="<?= esc($ks['Warna']) ?>">
                                                    <span><i class="fas fa-circle text-<?= esc($ks['Warna']) ?> mr-1" style="font-size:9px;"></i> <?= esc($ks['Nama']) ?></span>
                                                    <span class="badge badge-<?= esc($ks['Warna']) ?> ml-2 cnt-status-badge" data-kat-id="<?= $sid ?>">
                                                        <?= $pesertaSummary['byStatus'][$sid] ?? 0 ?>
                                                    </span>
                                                </button>
                                            <?php endforeach; ?>
                                            <div class="dropdown-divider"></div>
                                            <button type="button" class="dropdown-item d-flex justify-content-between align-items-center filter-status-pill"
                                                    data-val="unassigned" data-label="Belum Diatur" data-warna="secondary">
                                                <span><i class="fas fa-circle text-secondary mr-1" style="font-size:9px;"></i> Belum Diatur</span>
                                                <span class="badge badge-secondary ml-2" id="cntStatusUnassigned"><?= $pesertaSummary['byStatus']['unassigned'] ?? 0 ?></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6 col-lg-3 mb-2 mb-lg-0">
                                    <label class="small font-weight-bold text-muted mb-1 d-block">Kategori / Peran</label>
                                    <div class="dropdown w-100">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-dark dropdown-toggle w-100 d-flex justify-content-between align-items-center"
                                                id="btnFilterPeranDropdown"
                                                data-toggle="dropdown"
                                                aria-haspopup="true"
                                                aria-expanded="false">
                                            <span class="text-truncate" id="filterPeranActiveLabel">
                                                Semua <span class="badge badge-dark ml-1"><?= $pesertaSummary['totalPeserta'] ?></span>
                                            </span>
                                        </button>
                                        <div class="dropdown-menu w-100 shadow-sm" aria-labelledby="btnFilterPeranDropdown">
                                            <button type="button" class="dropdown-item d-flex justify-content-between align-items-center filter-peran-pill active"
                                                    data-val="" data-label="Semua" data-warna="dark">
                                                <span><i class="fas fa-circle text-dark mr-1" style="font-size:9px;"></i> Semua</span>
                                                <span class="badge badge-dark ml-2" id="cntPeranAll"><?= $pesertaSummary['totalPeserta'] ?></span>
                                            </button>
                                            <?php foreach ($kategoriPeranActive as $kp): ?>
                                                <?php $pid = (int) $kp['id']; ?>
                                                <button type="button"
                                                        class="dropdown-item d-flex justify-content-between align-items-center filter-peran-pill"
                                                        data-val="<?= $pid ?>"
                                                        data-label="<?= esc($kp['Nama']) ?>"
                                                        data-warna="<?= esc($kp['Warna']) ?>">
                                                    <span><i class="fas fa-circle text-<?= esc($kp['Warna']) ?> mr-1" style="font-size:9px;"></i> <?= esc($kp['Nama']) ?></span>
                                                    <span class="badge badge-<?= esc($kp['Warna']) ?> ml-2 cnt-peran-badge" data-kat-id="<?= $pid ?>">
                                                        <?= $pesertaSummary['byPeran'][$pid] ?? 0 ?>
                                                    </span>
                                                </button>
                                            <?php endforeach; ?>
                                            <div class="dropdown-divider"></div>
                                            <button type="button" class="dropdown-item d-flex justify-content-between align-items-center filter-peran-pill"
                                                    data-val="unassigned" data-label="Belum Diatur" data-warna="secondary">
                                                <span><i class="fas fa-circle text-secondary mr-1" style="font-size:9px;"></i> Belum Diatur</span>
                                                <span class="badge badge-secondary ml-2" id="cntPeranUnassigned"><?= $pesertaSummary['byPeran']['unassigned'] ?? 0 ?></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-5 col-lg-2 mb-2 mb-lg-0">
                                    <label class="small font-weight-bold text-muted mb-1 d-block">Filter Lembaga TPQ</label>
                                    <select id="filterPesertaTpq" class="form-control form-control-sm">
                                        <option value="">Semua TPQ</option>
                                        <?php foreach ($pesertaSummary['byTpq'] as $tpqOpt): ?>
                                            <option value="<?= esc($tpqOpt['IdTpq']) ?>">
                                                <?= esc($tpqOpt['NamaTpq']) ?> (<?= $tpqOpt['total'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <?php if (!empty($requiredBerkas)): ?>
                                    <div class="col-md-4 col-lg-2 mb-2 mb-lg-0">
                                        <label class="small font-weight-bold text-muted mb-1 d-block">Kelengkapan Berkas</label>
                                        <select id="filterPesertaKelengkapan" class="form-control form-control-sm">
                                            <option value="">Semua Status</option>
                                            <option value="lengkap">Lengkap (<?= $pesertaSummary['completeCount'] ?>)</option>
                                            <option value="belum">Belum Lengkap (<?= $pesertaSummary['incompleteCount'] ?>)</option>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <div class="col-md-3 col-lg-2 text-md-right">
                                    <a href="<?= base_url('backend/insentif?list=' . $activeListId . '&tab=peserta') ?>"
                                       class="btn btn-sm btn-outline-secondary w-100" title="Baca ulang status berkas terbaru dari tbl_guru_berkas">
                                        <i class="fas fa-sync-alt mr-1"></i> Refresh Berkas
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Bulk Action Toolbar -->
                        <div class="bulk-action-bar mb-3" id="bulkActionBar">
                            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                                <div>
                                    <strong id="bulkSelectedCount">0</strong> peserta dipilih
                                </div>
                                <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                                    <select id="bulkStatusSelect" class="form-control form-control-sm" style="width: auto;">
                                        <option value="">-- Set Status Kepegawaian --</option>
                                        <?php foreach ($kategoriStatusActive as $ks): ?>
                                            <option value="<?= (int) $ks['id'] ?>"><?= esc($ks['Nama']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="btn btn-xs btn-primary" id="btnBulkSetStatus">Terapkan Status</button>

                                    <select id="bulkPeranSelect" class="form-control form-control-sm ml-2" style="width: auto;">
                                        <option value="">-- Set Peran / Kategori --</option>
                                        <?php foreach ($kategoriPeranActive as $kp): ?>
                                            <option value="<?= (int) $kp['id'] ?>"><?= esc($kp['Nama']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="btn btn-xs btn-info" id="btnBulkSetPeran">Terapkan Peran</button>

                                    <button type="button" class="btn btn-xs btn-danger ml-2" id="btnBulkRemove">
                                        <i class="fas fa-trash"></i> Keluarkan dari List
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Tabel Peserta & Matriks Berkas -->
                        <div class="table-responsive">
                            <table id="tabelPesertaInsentif" class="table table-bordered table-striped table-sm w-100">
                                <thead>
                                    <tr>
                                        <th width="28" class="text-center">
                                            <input type="checkbox" id="checkAllPeserta" title="Pilih Semua yang Tampil">
                                        </th>
                                        <th width="35" class="text-center">No</th>
                                        <th>NIK / Nama Guru / TPQ</th>
                                        <th width="145">Status Kepegawaian</th>
                                        <th width="155">Peran / Kategori</th>
                                        <?php foreach ($requiredBerkas as $rb): ?>
                                            <th class="berkas-matrix-cell"><?= esc($rb['NamaBerkas']) ?></th>
                                        <?php endforeach; ?>
                                        <?php if (!empty($requiredBerkas)): ?>
                                            <th width="95" class="text-center">Kelengkapan</th>
                                        <?php endif; ?>
                                        <th width="215" class="text-center">Cetak &amp; Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pesertaRows as $idx => $row): ?>
                                        <?php
                                        $g = $row['guru'];
                                        $idPeserta = $row['id'];
                                        $idGuru    = $row['IdGuru'];
                                        $missingAttr = esc(json_encode($row['missingLabels']), 'attr');
                                        $peranLabel = $row['namaPeran'] !== '' ? $row['namaPeran'] : ($g['JenisPenerimaInsentif'] ?? '');
                                        ?>
                                        <tr data-id-peserta="<?= $idPeserta ?>"
                                            data-id-guru="<?= esc($idGuru) ?>"
                                            data-nama-guru="<?= esc($g['Nama'] ?? '') ?>"
                                            data-rek-bpr="<?= esc($g['NoRekBpr'] ?? '') ?>"
                                            data-rek-brk="<?= esc($g['NoRekRiauKepri'] ?? '') ?>"
                                            data-idtpq="<?= esc($row['IdTpq']) ?>"
                                            data-kat-status="<?= $row['IdKategoriStatus'] !== null ? $row['IdKategoriStatus'] : 'unassigned' ?>"
                                            data-kat-peran="<?= $row['IdKategoriPeran'] !== null ? $row['IdKategoriPeran'] : 'unassigned' ?>"
                                            data-lengkap="<?= $row['isComplete'] ? '1' : '0' ?>">
                                            <td class="text-center align-middle">
                                                <input type="checkbox" class="row-check-peserta" value="<?= $idPeserta ?>">
                                            </td>
                                            <td class="text-center align-middle"><?= $idx + 1 ?></td>
                                            <td class="align-middle">
                                                <div class="small text-muted"><?= esc($idGuru) ?></div>
                                                <strong><?= esc(function_exists('formatNamaGuru') ? formatNamaGuru($g['Nama'] ?? '') : ($g['Nama'] ?? '-')) ?></strong>
                                                <div class="small text-secondary">
                                                    <i class="fas fa-mosque mr-1"></i><?= esc($row['NamaTpq']) ?>
                                                    <span class="text-muted">(<?= esc($row['KelurahanTpq']) ?>)</span>
                                                </div>
                                                <div class="small mt-1">
                                                    <span class="mr-2">
                                                        BPR: <strong class="row-rek-bpr <?= !empty($g['NoRekBpr']) ? 'text-primary' : 'text-danger' ?>"><?= esc($g['NoRekBpr'] ?: '-') ?></strong>
                                                        <button type="button" class="btn btn-link btn-xs p-0 ml-1 btn-edit-rekening" data-focus="BPR"
                                                                data-id-guru="<?= esc($idGuru) ?>" data-nama="<?= esc($g['Nama'] ?? '') ?>" title="Ubah No. Rekening BPR">
                                                            <i class="fas fa-pen text-muted"></i>
                                                        </button>
                                                    </span>
                                                    <span>
                                                        BRK: <strong class="row-rek-brk <?= !empty($g['NoRekRiauKepri']) ? 'text-primary' : 'text-danger' ?>"><?= esc($g['NoRekRiauKepri'] ?: '-') ?></strong>
                                                        <button type="button" class="btn btn-link btn-xs p-0 ml-1 btn-edit-rekening" data-focus="BRK"
                                                                data-id-guru="<?= esc($idGuru) ?>" data-nama="<?= esc($g['Nama'] ?? '') ?>" title="Ubah No. Rekening BRK">
                                                            <i class="fas fa-pen text-muted"></i>
                                                        </button>
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="align-middle">
                                                <select class="form-control form-control-sm select-peserta-kategori"
                                                        data-id-peserta="<?= $idPeserta ?>"
                                                        data-field="status">
                                                    <option value="">-- Pilih Status --</option>
                                                    <?php foreach ($kategoriStatusActive as $ks): ?>
                                                        <option value="<?= (int) $ks['id'] ?>"
                                                            <?= (int) $row['IdKategoriStatus'] === (int) $ks['id'] ? 'selected' : '' ?>>
                                                            <?= esc($ks['Nama']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td class="align-middle">
                                                <select class="form-control form-control-sm select-peserta-kategori select-peran-inline"
                                                        data-id-peserta="<?= $idPeserta ?>"
                                                        data-field="peran">
                                                    <option value="">-- Pilih Peran --</option>
                                                    <?php foreach ($kategoriPeranActive as $kp): ?>
                                                        <option value="<?= (int) $kp['id'] ?>"
                                                            <?= (int) $row['IdKategoriPeran'] === (int) $kp['id'] ? 'selected' : '' ?>>
                                                            <?= esc($kp['Nama']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <?php foreach ($requiredBerkas as $rb): ?>
                                                <?php
                                                $bmIdCell = (int) $rb['IdBerkasMaster'];
                                                $st = $row['berkasStatuses'][$bmIdCell] ?? ['ready' => false, 'berkasId' => null, 'fileExists' => false, 'fileUrl' => null];
                                                ?>
                                                <td class="berkas-matrix-cell"
                                                    data-bm-id="<?= $bmIdCell ?>"
                                                    data-label-berkas="<?= esc($rb['NamaBerkas']) ?>"
                                                    data-map-nama="<?= esc($rb['MapNamaBerkas']) ?>"
                                                    data-map-data="<?= esc($rb['MapDataBerkas'] ?? '') ?>">
                                                    <?php if ($st['ready']): ?>
                                                        <div class="btn-group btn-group-xs" role="group">
                                                            <?php if (!empty($st['fileExists'])): ?>
                                                                <button type="button"
                                                                        class="btn btn-xs btn-outline-success btn-preview-berkas"
                                                                        data-title="<?= esc(($g['Nama'] ?? '') . ' - ' . $rb['NamaBerkas']) ?>"
                                                                        data-url="<?= esc($st['fileUrl']) ?>"
                                                                        data-berkas-id="<?= (int) ($st['berkasId'] ?? 0) ?>"
                                                                        title="Lihat Berkas">
                                                                    <i class="fas fa-check-circle"></i> Ready
                                                                </button>
                                                            <?php else: ?>
                                                                <span class="btn btn-xs btn-success disabled" title="Tercatat aktif di tbl_guru_berkas (<?= esc($st['namaFile'] ?? '') ?>)">
                                                                    <i class="fas fa-check-circle"></i> Ready
                                                                </span>
                                                            <?php endif; ?>
                                                            <button type="button"
                                                                    class="btn btn-xs btn-outline-warning btn-open-upload-berkas d-none"
                                                                    data-mode="edit"
                                                                    data-berkas-id="<?= (int) ($st['berkasId'] ?? 0) ?>"
                                                                    data-file-url="<?= !empty($st['fileExists']) ? esc($st['fileUrl']) : '' ?>"
                                                                    title="Edit / Ganti Berkas">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                        </div>
                                                    <?php else: ?>
                                                        <button type="button"
                                                                class="btn btn-xs btn-outline-danger btn-open-upload-berkas"
                                                                data-mode="upload"
                                                                data-berkas-id="0"
                                                                data-file-url=""
                                                                title="Upload <?= esc($rb['NamaBerkas']) ?> langsung di sini">
                                                            <i class="fas fa-cloud-upload-alt"></i> Belum
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>
                                            <?php if (!empty($requiredBerkas)): ?>
                                                <td class="text-center align-middle kelengkapan-summary-cell">
                                                    <?php if ($row['isComplete']): ?>
                                                        <span class="badge badge-success">Lengkap</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-warning"><?= $row['readyCount'] ?>/<?= $row['totalRequired'] ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endif; ?>
                                            <td class="text-center align-middle">
                                                <button type="button" class="btn btn-primary btn-sm btn-aksi-peserta"
                                                        data-nama="<?= esc(function_exists('formatNamaGuru') ? formatNamaGuru($g['Nama'] ?? '') : ($g['Nama'] ?? '')) ?>">
                                                    <i class="fas fa-ellipsis-v"></i> Aksi
                                                </button>
                                                <div class="d-none aksi-hidden-source">
                                                <div class="btn-group btn-group-sm mb-1" role="group">
                                                    <button type="button" class="btn btn-info btn-xs btn-print-all"
                                                            data-id-guru="<?= esc($idGuru) ?>"
                                                            data-nama-guru="<?= esc($g['Nama'] ?? '') ?>"
                                                            data-penerima-insentif="<?= esc($peranLabel) ?>"
                                                            data-missing-lampiran="<?= $missingAttr ?>"
                                                            title="Print Semua Dokumen dalam 1 PDF">
                                                        <i class="fas fa-file-pdf"></i> Semua
                                                    </button>
                                                    <a href="<?= base_url('backend/guru/printSuratPernyataanAsn/' . $idGuru . '?idList=' . $activeListId . '&preset=' . urlencode((string) ($activeSuratPresetId ?? ''))) ?>"
                                                       data-base-href="<?= base_url('backend/guru/printSuratPernyataanAsn/' . $idGuru) ?>"
                                                       class="btn btn-primary btn-xs btn-pdf-action btn-surat-dynamic" target="_blank" title="Surat Pernyataan ASN">ASN</a>
                                                    <a href="<?= base_url('backend/guru/printSuratPernyataanInsentif/' . $idGuru . '?idList=' . $activeListId . '&preset=' . urlencode((string) ($activeSuratPresetId ?? ''))) ?>"
                                                       data-base-href="<?= base_url('backend/guru/printSuratPernyataanInsentif/' . $idGuru) ?>"
                                                       class="btn btn-secondary btn-xs btn-pdf-action btn-surat-dynamic" target="_blank" title="Surat Pernyataan Insentif">Insentif</a>
                                                    <a href="<?= base_url('backend/guru/printSuratRekomendasi/' . $idGuru . '?idList=' . $activeListId . '&preset=' . urlencode((string) ($activeSuratPresetId ?? ''))) ?>"
                                                       data-base-href="<?= base_url('backend/guru/printSuratRekomendasi/' . $idGuru) ?>"
                                                       class="btn btn-success btn-xs btn-pdf-action btn-rekomendasi btn-surat-dynamic"
                                                       data-penerima-insentif="<?= esc($peranLabel) ?>"
                                                       target="_blank" title="Surat Rekomendasi (Khusus Guru Ngaji)">Rekom</a>
                                                    <a href="<?= base_url('backend/guru/printLampiran/' . $idGuru) ?>"
                                                       class="btn btn-warning btn-xs btn-lampiran"
                                                       data-id-guru="<?= esc($idGuru) ?>"
                                                       target="_blank" title="Print Lampiran Berkas">Lamp</a>
                                                </div>
                                                <div>
                                                    <button type="button" class="btn btn-outline-danger btn-xs btn-remove-peserta"
                                                            data-id-peserta="<?= $idPeserta ?>"
                                                            data-nama="<?= esc($g['Nama'] ?? '') ?>"
                                                            title="Keluarkan dari list">
                                                        <i class="fas fa-user-minus"></i> Keluarkan
                                                    </button>
                                                </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- ========== SUB-TAB 2: SETTING BERKAS WAJIB ========== -->
                    <div class="tab-pane fade <?= $activeTab === 'berkas' ? 'show active' : '' ?>" id="tabSettingBerkas" role="tabpanel">
                        <div class="card card-outline card-secondary">
                            <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-tasks mr-1"></i> Setting Persyaratan Berkas untuk: <strong><?= esc($activeList['NamaList']) ?></strong>
                                </h5>
                                <div class="d-flex" style="gap: 6px;">
                                    <button type="button" class="btn btn-sm btn-secondary" data-toggle="modal" data-target="#modalMasterBerkas">
                                        <i class="fas fa-plus"></i> Kelola Master Berkas
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="custom-control custom-switch mb-3">
                                    <input type="checkbox" class="custom-control-input" id="switchCekBerkasList"
                                           <?= !empty($activeList['CekBerkas']) ? 'checked' : '' ?>>
                                    <label class="custom-control-label font-weight-bold" for="switchCekBerkasList">
                                        Aktifkan Matriks Pengecekan Berkas pada List Ini (disarankan untuk Insentif Kabupaten)
                                    </label>
                                    <div class="small text-muted">
                                        Status <strong>Ready</strong> atau <strong>Belum</strong> dibaca otomatis dari data unggahan aktif guru (<code>tbl_guru_berkas</code>). Jenis berkas baru dari halaman <em>Berkas Lampiran</em> atau <em>Master Berkas</em> otomatis muncul pada daftar pilihan di bawah; centang yang diperlukan lalu simpan.
                                    </div>
                                </div>

                                <?php
                                $scaleOptions = [
                                    'color'     => 'Berwarna (Asli / Color)',
                                    'grayscale' => 'Grayscale Halus (Abu-abu Standar)',
                                    'bw_soft'   => 'B&W Jelas (Kontras Ringan - Aman Foto KTP)',
                                    'bw_medium' => 'B&W Tegas (Kontras Sedang - Rekening/KK)',
                                    'bw_high'   => 'B&W Tajam (Kontras Tinggi / Fotokopi)',
                                ];
                                $printCfgLocal = $lampiranPrintConfig ?? ['ktp' => true, 'bpr' => true, 'brk' => false, 'kk' => true, 'default_scale_mode' => 'color', 'item_scale_modes' => []];
                                $defaultScaleMode = $printCfgLocal['default_scale_mode'] ?? 'color';
                                $customPrintState = [];
                                foreach (($customLampiranAll ?? []) as $cla) {
                                    $customPrintState[strtolower(trim((string) ($cla['nama'] ?? '')))] = !empty($cla['include_in_print']);
                                }
                                ?>

                                <!-- Bar Aksi Cepat Pilih / Clear & Set Skala Warna -->
                                <div class="border rounded p-2 mb-3 bg-light">
                                    <div class="row align-items-center" style="row-gap: 8px;">
                                        <div class="col-md-3">
                                            <span class="small font-weight-bold d-block mb-1">Syarat Wajib (Matriks):</span>
                                            <button type="button" class="btn btn-xs btn-outline-primary" id="btnCheckAllWajib">
                                                <i class="fas fa-check-double"></i> Pilih Semua
                                            </button>
                                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnClearAllWajib">
                                                <i class="fas fa-eraser"></i> Clear Semua
                                            </button>
                                        </div>
                                        <div class="col-md-3">
                                            <span class="small font-weight-bold d-block mb-1">Ikut Cetak PDF Lampiran:</span>
                                            <button type="button" class="btn btn-xs btn-outline-success" id="btnCheckAllPrint">
                                                <i class="fas fa-check-double"></i> Pilih Semua
                                            </button>
                                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnClearAllPrint">
                                                <i class="fas fa-eraser"></i> Clear Semua
                                            </button>
                                        </div>
                                        <div class="col-md-6">
                                            <span class="small font-weight-bold d-block mb-1">Terapkan Mode Skala ke Semua Berkas (Cepat):</span>
                                            <div class="input-group input-group-sm">
                                                <select id="quickAllScaleSelect" class="form-control">
                                                    <?php foreach ($scaleOptions as $sKey => $sLabel): ?>
                                                        <option value="<?= esc($sKey) ?>" <?= $defaultScaleMode === $sKey ? 'selected' : '' ?>>
                                                            <?= esc($sLabel) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-info" id="btnApplyScaleAll">
                                                        <i class="fas fa-fill-drip"></i> Terapkan ke Semua
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary" id="btnResetScaleColor" title="Kembalikan semua ke Berwarna (Asli)">
                                                        Reset Color
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm">
                                        <thead class="thead-light">
                                            <tr>
                                                <th width="65" class="text-center">Wajib</th>
                                                <th width="80" class="text-center">Cetak PDF</th>
                                                <th>Nama Berkas (Kolom Matriks)</th>
                                                <th>Mapping Sumber di <code>tbl_guru_berkas</code></th>
                                                <th width="270">Mode Skala Cetak PDF (Color / B&amp;W)</th>
                                                <th>Keterangan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($berkasMasterActive as $bm): ?>
                                                <?php
                                                $bmId = (int) $bm['id'];
                                                $pairKey = strtolower(trim((string) $bm['MapNamaBerkas']) . '||' . trim((string) ($bm['MapDataBerkas'] ?? '')));
                                                if ($pairKey === 'ktp||') {
                                                    $isPrintOn = !empty($printCfgLocal['ktp']);
                                                } elseif ($pairKey === 'buku rekening||bpr') {
                                                    $isPrintOn = !empty($printCfgLocal['bpr']);
                                                } elseif ($pairKey === 'buku rekening||brk') {
                                                    $isPrintOn = !empty($printCfgLocal['brk']);
                                                } elseif ($pairKey === 'kk||') {
                                                    $isPrintOn = !empty($printCfgLocal['kk']);
                                                } else {
                                                    $isPrintOn = $customPrintState[strtolower(trim((string) $bm['MapNamaBerkas']))] ?? false;
                                                }
                                                $curScale = $printCfgLocal['item_scale_modes'][$pairKey] ?? $defaultScaleMode;
                                                ?>
                                                <tr>
                                                    <td class="text-center align-middle">
                                                        <input type="checkbox" class="chk-berkas-setting"
                                                               value="<?= $bmId ?>"
                                                               <?= in_array($bmId, $requiredBerkasIds, true) ? 'checked' : '' ?>>
                                                    </td>
                                                    <td class="text-center align-middle">
                                                        <input type="checkbox" class="chk-berkas-print"
                                                               value="<?= $bmId ?>"
                                                               <?= $isPrintOn ? 'checked' : '' ?>>
                                                    </td>
                                                    <td class="align-middle font-weight-bold"><?= esc($bm['NamaBerkas']) ?></td>
                                                    <td class="align-middle">
                                                        <code><?= esc($bm['MapNamaBerkas']) ?></code>
                                                        <?= !empty($bm['MapDataBerkas']) ? ' &rarr; <code>' . esc($bm['MapDataBerkas']) . '</code>' : '' ?>
                                                    </td>
                                                    <td class="align-middle">
                                                        <select class="form-control form-control-sm sel-berkas-scale" data-bm-id="<?= $bmId ?>">
                                                            <?php foreach ($scaleOptions as $sKey => $sLabel): ?>
                                                                <option value="<?= esc($sKey) ?>" <?= $curScale === $sKey ? 'selected' : '' ?>>
                                                                    <?= esc($sLabel) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </td>
                                                    <td class="align-middle text-muted small"><?= esc($bm['Keterangan'] ?? '-') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="d-flex flex-wrap align-items-center justify-content-between mt-3" style="gap: 10px;">
                                    <button type="button" class="btn btn-primary" id="btnSaveBerkasSetting" data-id-list="<?= $activeListId ?>">
                                        <i class="fas fa-save"></i> Simpan Setting Berkas &amp; Mode Cetak
                                    </button>

                                    <?php if (!empty($pesertaRows)): ?>
                                        <div class="form-inline border rounded px-2 py-1 bg-light">
                                            <span class="small font-weight-bold mr-2"><i class="fas fa-vial text-info"></i> Uji Hasil Skala PDF:</span>
                                            <select id="sampleTestGuru" class="form-control form-control-sm mr-1" style="max-width: 190px;">
                                                <?php foreach (array_slice($pesertaRows, 0, 50) as $sr): ?>
                                                    <option value="<?= esc($sr['IdGuru']) ?>">
                                                        <?= esc($sr['guru']['Nama'] ?? $sr['IdGuru']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <select id="sampleTestScale" class="form-control form-control-sm mr-1" style="max-width: 210px;">
                                                <option value="">Sesuai Setting Tersimpan</option>
                                                <?php foreach ($scaleOptions as $sKey => $sLabel): ?>
                                                    <option value="<?= esc($sKey) ?>"><?= esc($sLabel) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="button" class="btn btn-sm btn-outline-info" id="btnTestSampleLampiran">
                                                <i class="fas fa-eye"></i> Tes Buka PDF
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ========== SUB-TAB 3: REKAP & STATISTIK ========== -->
                    <div class="tab-pane fade <?= $activeTab === 'rekap' ? 'show active' : '' ?>" id="tabRekap" role="tabpanel">
                        <div class="row">
                            <div class="col-lg-3 col-6">
                                <div class="small-box bg-info">
                                    <div class="inner">
                                        <h3><?= $pesertaSummary['totalPeserta'] ?></h3>
                                        <p>Total Peserta</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-users"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-3 col-6">
                                <div class="small-box bg-success">
                                    <div class="inner">
                                        <h3><?= $pesertaSummary['completeCount'] ?></h3>
                                        <p>Berkas Lengkap</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-check-circle"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-3 col-6">
                                <div class="small-box bg-warning">
                                    <div class="inner">
                                        <h3><?= $pesertaSummary['incompleteCount'] ?></h3>
                                        <p>Berkas Belum Lengkap</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-exclamation-circle"></i></div>
                                </div>
                            </div>
                            <div class="col-lg-3 col-6">
                                <div class="small-box bg-primary">
                                    <div class="inner">
                                        <h3><?= count($pesertaSummary['byTpq']) ?></h3>
                                        <p>Lembaga TPQ Terlibat</p>
                                    </div>
                                    <div class="icon"><i class="fas fa-mosque"></i></div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="card card-outline card-primary">
                                    <div class="card-header"><h6 class="card-title mb-0">Rekap Status Kepegawaian</h6></div>
                                    <div class="card-body p-0">
                                        <table class="table table-sm mb-0">
                                            <tbody>
                                                <?php foreach ($kategoriStatusActive as $ks): ?>
                                                    <tr>
                                                        <td><span class="badge badge-<?= esc($ks['Warna']) ?>"><?= esc($ks['Nama']) ?></span></td>
                                                        <td class="text-right font-weight-bold"><?= $pesertaSummary['byStatus'][(int) $ks['id']] ?? 0 ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                <tr>
                                                    <td><span class="badge badge-secondary">Belum Diatur</span></td>
                                                    <td class="text-right font-weight-bold"><?= $pesertaSummary['byStatus']['unassigned'] ?? 0 ?></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="card card-outline card-info">
                                    <div class="card-header"><h6 class="card-title mb-0">Rekap Kategori / Peran</h6></div>
                                    <div class="card-body p-0">
                                        <table class="table table-sm mb-0">
                                            <tbody>
                                                <?php foreach ($kategoriPeranActive as $kp): ?>
                                                    <tr>
                                                        <td><span class="badge badge-<?= esc($kp['Warna']) ?>"><?= esc($kp['Nama']) ?></span></td>
                                                        <td class="text-right font-weight-bold"><?= $pesertaSummary['byPeran'][(int) $kp['id']] ?? 0 ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                <tr>
                                                    <td><span class="badge badge-secondary">Belum Diatur</span></td>
                                                    <td class="text-right font-weight-bold"><?= $pesertaSummary['byPeran']['unassigned'] ?? 0 ?></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="card card-outline card-success">
                                    <div class="card-header"><h6 class="card-title mb-0">Rekap Ketersediaan Berkas Wajib</h6></div>
                                    <div class="card-body p-0">
                                        <table class="table table-sm mb-0">
                                            <tbody>
                                                <?php if (empty($pesertaSummary['byBerkas'])): ?>
                                                    <tr><td class="text-muted p-2">Cek berkas tidak diaktifkan atau belum dipilih.</td></tr>
                                                <?php else: ?>
                                                    <?php foreach ($pesertaSummary['byBerkas'] as $bmStat): ?>
                                                        <tr>
                                                            <td><?= esc($bmStat['NamaBerkas']) ?></td>
                                                            <td class="text-right">
                                                                <span class="badge badge-success"><?= $bmStat['ready'] ?> Ready</span>
                                                                <span class="badge badge-danger"><?= $bmStat['missing'] ?> Belum</span>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card card-outline card-secondary">
                            <div class="card-header"><h6 class="card-title mb-0">Rekap Peserta per Lembaga TPQ</h6></div>
                            <div class="card-body p-0 table-responsive">
                                <table class="table table-sm table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th>Lembaga TPQ</th>
                                            <th>Kelurahan/Desa</th>
                                            <th class="text-center">Jumlah Peserta</th>
                                            <?php if (!empty($requiredBerkas)): ?>
                                                <th class="text-center">Berkas Lengkap</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pesertaSummary['byTpq'] as $tpqRow): ?>
                                            <tr>
                                                <td><?= esc($tpqRow['NamaTpq']) ?></td>
                                                <td><?= esc($tpqRow['KelurahanDesa']) ?></td>
                                                <td class="text-center"><?= $tpqRow['total'] ?></td>
                                                <?php if (!empty($requiredBerkas)): ?>
                                                    <td class="text-center">
                                                        <span class="badge <?= $tpqRow['complete'] === $tpqRow['total'] ? 'badge-success' : 'badge-warning' ?>">
                                                            <?= $tpqRow['complete'] ?> / <?= $tpqRow['total'] ?>
                                                        </span>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ========== SUB-TAB 4: CAKUPAN GURU (LINTAS LIST) ========== -->
                    <div class="tab-pane fade <?= $activeTab === 'cakupan' ? 'show active' : '' ?>" id="tabCakupanGuru" role="tabpanel">
                        <!-- Selector Scope -->
                        <div class="border rounded p-2 mb-3 bg-light">
                            <div class="row align-items-end">
                                <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                                    <label class="small font-weight-bold text-muted mb-1 d-block">Tahun Pengajuan</label>
                                    <select id="covFilterTahun" class="form-control form-control-sm">
                                        <?php foreach (($availableYears ?? [$activeCoverageYear ?? date('Y')]) as $yr): ?>
                                            <option value="<?= esc($yr) ?>" <?= (string) $yr === (string) ($activeCoverageYear ?? '') ? 'selected' : '' ?>>
                                                Tahun <?= esc($yr) ?>
                                            </option>
                                        <?php endforeach; ?>
                                        <option value="">Semua Tahun</option>
                                    </select>
                                </div>
                                <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                                    <label class="small font-weight-bold text-muted mb-1 d-block">Kabupaten</label>
                                    <select id="covFilterKabupaten" class="form-control form-control-sm">
                                        <option value="">Semua Wilayah</option>
                                        <?php foreach (($wilayah['kabupaten'] ?? []) as $kabOpt): ?>
                                            <option value="<?= esc($kabOpt) ?>" <?= strcasecmp((string) $kabOpt, (string) ($activeList['Kabupaten'] ?? '')) === 0 ? 'selected' : '' ?>>
                                                <?= esc(toTitleCase((string) $kabOpt)) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                                    <label class="small font-weight-bold text-muted mb-1 d-block">Lembaga TPQ</label>
                                    <select id="covFilterTpq" class="form-control form-control-sm">
                                        <option value="">Semua Lembaga TPQ</option>
                                        <?php foreach (($tpqList ?? []) as $tpqItem): ?>
                                            <option value="<?= esc($tpqItem['IdTpq']) ?>">
                                                <?= esc(toTitleCase((string) ($tpqItem['NamaTpq'] ?? ''))) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                                    <label class="small font-weight-bold text-muted mb-1 d-block">Status Guru</label>
                                    <select id="covFilterStatusGuru" class="form-control form-control-sm">
                                        <option value="1" selected>Guru Aktif Saja</option>
                                        <option value="0">Guru Tidak Aktif</option>
                                        <option value="">Semua Guru</option>
                                    </select>
                                </div>
                                <div class="col-md-2 text-md-right">
                                    <button type="button" class="btn btn-sm btn-outline-primary w-100" id="btnRefreshCoverage">
                                        <i class="fas fa-sync-alt mr-1"></i> Muat Ulang
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Kartu Ringkasan (klik untuk filter cepat) -->
                        <div class="row mb-3" id="covSummaryCards">
                            <div class="col-6 col-md-4 col-lg-2 mb-2">
                                <div class="card mb-0 border-dark cov-card-filter shadow-sm" data-cov-filter="all" style="cursor:pointer;">
                                    <div class="card-body py-2 px-2 text-center">
                                        <div class="small text-muted">Total Guru</div>
                                        <h4 class="mb-0 font-weight-bold text-dark" id="covCntTotal">-</h4>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-lg-2 mb-2">
                                <div class="card mb-0 border-success cov-card-filter" data-cov-filter="in_active" style="cursor:pointer;">
                                    <div class="card-body py-2 px-2 text-center">
                                        <div class="small text-success font-weight-bold">Di List Ini</div>
                                        <h4 class="mb-0 font-weight-bold text-success" id="covCntActive">-</h4>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-lg-2 mb-2">
                                <div class="card mb-0 border-info cov-card-filter" data-cov-filter="in_other" style="cursor:pointer;">
                                    <div class="card-body py-2 px-2 text-center">
                                        <div class="small text-info font-weight-bold">Di List Lain</div>
                                        <h4 class="mb-0 font-weight-bold text-info" id="covCntOther">-</h4>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-lg-2 mb-2">
                                <div class="card mb-0 border-primary cov-card-filter" data-cov-filter="unregistered" style="cursor:pointer;">
                                    <div class="card-body py-2 px-2 text-center">
                                        <div class="small text-primary font-weight-bold">Belum Terdaftar</div>
                                        <h4 class="mb-0 font-weight-bold text-primary" id="covCntUnreg">-</h4>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-lg-2 mb-2">
                                <div class="card mb-0 border-warning cov-card-filter" data-cov-filter="pns_perhatian" style="cursor:pointer;">
                                    <div class="card-body py-2 px-2 text-center">
                                        <div class="small text-warning font-weight-bold"><i class="fas fa-exclamation-triangle"></i> PNS/P3K</div>
                                        <h4 class="mb-0 font-weight-bold text-warning" id="covCntPns">-</h4>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 col-lg-2 mb-2">
                                <div class="card mb-0 border-secondary cov-card-filter" data-cov-filter="status_kosong" style="cursor:pointer;">
                                    <div class="card-body py-2 px-2 text-center">
                                        <div class="small text-secondary font-weight-bold">Status Kosong</div>
                                        <h4 class="mb-0 font-weight-bold text-secondary" id="covCntKosong">-</h4>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-light border py-2 px-3 mb-2 small text-muted">
                            <i class="fas fa-info-circle text-info mr-1"></i>
                            Tampilan ini <strong>bersifat informatif</strong> untuk memudahkan memantau posisi guru lintas daftar insentif.
                            Satu guru dapat terdaftar di lebih dari satu list bila diperlukan, dan label <span class="badge badge-warning">PNS/P3K</span> hanya sebagai pengingat (keputusan tetap di Admin).
                        </div>

                        <!-- Bar Aksi Massal Cakupan Guru -->
                        <div class="border rounded p-2 mb-3 bg-light" id="covBulkBar" style="display:none;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                                <div class="small">
                                    <strong id="covBulkCount">0</strong> guru dipilih
                                </div>
                                <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                                    <select id="covBulkTargetList" class="form-control form-control-sm" style="width:auto; max-width:240px;">
                                        <?php foreach (($nonArchivedLists ?? []) as $nl): ?>
                                            <option value="<?= (int) $nl['id'] ?>" <?= (int) $nl['id'] === (int) $activeListId ? 'selected' : '' ?>>
                                                List: <?= esc($nl['NamaList']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="covBulkStatus" class="form-control form-control-sm" style="width:auto;">
                                        <option value="">-- Status Peg. (Default) --</option>
                                        <?php foreach ($kategoriStatusActive as $ks): ?>
                                            <option value="<?= (int) $ks['id'] ?>"><?= esc($ks['Nama']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="covBulkPeran" class="form-control form-control-sm" style="width:auto;">
                                        <option value="">-- Peran (Otomatis) --</option>
                                        <?php foreach ($kategoriPeranActive as $kp): ?>
                                            <option value="<?= (int) $kp['id'] ?>"><?= esc($kp['Nama']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="btn btn-success btn-sm" id="btnCovBulkAdd">
                                        <i class="fas fa-user-plus mr-1"></i> Masukkan Terpilih
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="tabelCakupanGuru" class="table table-bordered table-striped table-hover table-sm w-100">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 3%;" class="text-center"><input type="checkbox" id="covCheckAll"></th>
                                        <th style="width: 4%;" class="text-center">No</th>
                                        <th style="width: 24%;">Guru (NIK / Nama / TPQ)</th>
                                        <th style="width: 14%;" class="text-center">Status Peg.</th>
                                        <th style="width: 20%;">Posisi Pengajuan</th>
                                        <th style="width: 25%;">Info / Perhatian</th>
                                        <th style="width: 10%;" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= $this->include('backend/insentif/modals'); ?>
<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
(function($) {
    const BASE_URL = '<?= rtrim(base_url(), '/') ?>/';
    const ACTIVE_LIST_ID = <?= (int) $activeListId ?>;
    const CUSTOM_LAMPIRAN_CFG = <?= json_encode(array_column($customLampiranAll ?? [], null, 'nama'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    let filterStatusVal = '';
    let filterPeranVal  = '';
    let filterTpqVal    = '';
    let filterKelVal    = '';
    let pesertaDT       = null;

    $(document).ready(function() {
        // Pindahkan semua modal langsung ke <body> agar tidak terperangkap stacking context AdminLTE (.content-wrapper)
        $('.modal').appendTo('body');

        $('#filterTahunInsentif').on('change', function() {
            const tahun = encodeURIComponent($(this).val());
            const isOverview = $(this).data('overview') === 1 || $(this).data('overview') === '1';
            window.location.href = BASE_URL + 'backend/insentif?' + (isOverview ? 'list=overview&' : '') + 'tahun=' + tahun;
        });

        if ($('#tabelIkhtisarList').length) {
            $('#tabelIkhtisarList').DataTable({
                responsive: true,
                autoWidth: false,
                pageLength: 25,
                language: { search: 'Cari list:' }
            });
        }

        if ($('#tabelPesertaInsentif').length) {
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                if (!settings.nTable || settings.nTable.id !== 'tabelPesertaInsentif') {
                    return true;
                }
                const rowObj = settings.aoData && settings.aoData[dataIndex] ? settings.aoData[dataIndex] : null;
                if (!rowObj || !rowObj.nTr) {
                    return true;
                }
                const tr  = $(rowObj.nTr);
                const st  = String(tr.attr('data-kat-status') || '');
                const pr  = String(tr.attr('data-kat-peran') || '');
                const tpq = String(tr.attr('data-idtpq') || '');
                const lng = String(tr.attr('data-lengkap') || '');

                if (filterStatusVal !== '' && st !== filterStatusVal) return false;
                if (filterPeranVal !== '' && pr !== filterPeranVal) return false;
                if (filterTpqVal !== '' && tpq !== filterTpqVal) return false;
                if (filterKelVal === 'lengkap' && lng !== '1') return false;
                if (filterKelVal === 'belum' && lng !== '0') return false;
                return true;
            });

            pesertaDT = $('#tabelPesertaInsentif').DataTable({
                responsive: false,
                autoWidth: false,
                pageLength: 25,
                order: [[1, 'asc']],
                columnDefs: [
                    { orderable: false, targets: [0, -1] }
                ],
                language: {
                    search: 'Cari nama / NIK / TPQ:',
                    lengthMenu: 'Tampilkan _MENU_ peserta',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ peserta',
                    zeroRecords: 'Tidak ada peserta sesuai filter'
                }
            });
        }

        if ($('#bulkListFilterTpq').length) {
            $('#bulkListFilterTpq').select2({
                placeholder: 'Semua TPQ dalam list ini',
                allowClear: true,
                width: '100%',
                dropdownParent: $('#modalPrintBulkList')
            });
        }
    });

    function syncExportLinks() {
        const excelPresetVal = $('#selectActiveListExcelPreset').length ? ($('#selectActiveListExcelPreset').val() || '') : '';
        $('.btn-export-filtered').each(function() {
            const base = $(this).data('base-url');
            const params = new URLSearchParams();
            if (filterStatusVal) params.set('status_kat', filterStatusVal);
            if (filterPeranVal) params.set('peran_kat', filterPeranVal);
            if (filterTpqVal) params.set('tpq', filterTpqVal);
            if (filterKelVal) params.set('kelengkapan', filterKelVal);
            if (excelPresetVal && String(base).indexOf('export-excel') !== -1) {
                params.set('preset', excelPresetVal);
            }
            const qs = params.toString();
            $(this).attr('href', qs ? base + '?' + qs : base);
        });
    }

    function recomputePillCounters() {
        if (!pesertaDT) return;
        const statusCounts = { unassigned: 0 };
        const peranCounts  = { unassigned: 0 };
        let total = 0;

        pesertaDT.rows().every(function() {
            const tr = $(this.node());
            total++;
            const st = String(tr.attr('data-kat-status') || 'unassigned');
            const pr = String(tr.attr('data-kat-peran') || 'unassigned');
            statusCounts[st] = (statusCounts[st] || 0) + 1;
            peranCounts[pr]  = (peranCounts[pr] || 0) + 1;
        });

        $('#cntStatusAll, #cntPeranAll').text(total);
        $('#cntStatusUnassigned').text(statusCounts.unassigned || 0);
        $('#cntPeranUnassigned').text(peranCounts.unassigned || 0);
        $('.cnt-status-badge').each(function() {
            const id = String($(this).data('kat-id'));
            $(this).text(statusCounts[id] || 0);
        });
        $('.cnt-peran-badge').each(function() {
            const id = String($(this).data('kat-id'));
            $(this).text(peranCounts[id] || 0);
        });
        syncFilterDropdownButton('#btnFilterStatusDropdown', '#filterStatusActiveLabel', '.filter-status-pill.active');
        syncFilterDropdownButton('#btnFilterPeranDropdown', '#filterPeranActiveLabel', '.filter-peran-pill.active');
    }

    function syncFilterDropdownButton(btnSel, labelSel, activeItemSel) {
        const $item = $(activeItemSel).first();
        if (!$item.length) return;
        const label = String($item.data('label') || 'Semua');
        const warna = String($item.data('warna') || 'dark');
        const cnt   = $item.find('.badge').text().trim();
        const $btn  = $(btnSel);
        $btn.removeClass('btn-outline-dark btn-outline-primary btn-outline-secondary btn-outline-success btn-outline-danger btn-outline-warning btn-outline-info')
            .addClass('btn-outline-' + warna);
        $(labelSel).html(
            $('<div>').text(label).html() + ' <span class="badge badge-' + warna + ' ml-1">' + $('<div>').text(cnt).html() + '</span>'
        );
    }

    // Filter dropdowns (Status Kepegawaian & Kategori/Peran)
    $(document).on('click', '.filter-status-pill', function() {
        $('.filter-status-pill').removeClass('active');
        $(this).addClass('active');
        filterStatusVal = String($(this).data('val') || '');
        syncFilterDropdownButton('#btnFilterStatusDropdown', '#filterStatusActiveLabel', '.filter-status-pill.active');
        if (pesertaDT) pesertaDT.draw();
        syncExportLinks();
    });

    $(document).on('click', '.filter-peran-pill', function() {
        $('.filter-peran-pill').removeClass('active');
        $(this).addClass('active');
        filterPeranVal = String($(this).data('val') || '');
        syncFilterDropdownButton('#btnFilterPeranDropdown', '#filterPeranActiveLabel', '.filter-peran-pill.active');
        if (pesertaDT) pesertaDT.draw();
        syncExportLinks();
    });

    $('#filterPesertaTpq').on('change', function() {
        filterTpqVal = $(this).val() || '';
        if (pesertaDT) pesertaDT.draw();
        syncExportLinks();
    });

    $('#filterPesertaKelengkapan').on('change', function() {
        filterKelVal = $(this).val() || '';
        if (pesertaDT) pesertaDT.draw();
        syncExportLinks();
    });

    // Inline category dropdown update
    $(document).on('focus', '.select-peserta-kategori', function() {
        $(this).data('prev-val', $(this).val());
    });

    $(document).on('change', '.select-peserta-kategori', function() {
        const sel       = $(this);
        const idPeserta = sel.data('id-peserta');
        const field     = sel.data('field');
        const value     = sel.val();
        const prevVal   = sel.data('prev-val');

        sel.prop('disabled', true);
        $.post(BASE_URL + 'backend/insentif/update-peserta-kategori', {
            idPeserta: idPeserta,
            field: field,
            value: value
        }).done(function(res) {
            if (res.success) {
                const tr = sel.closest('tr');
                if (field === 'status') {
                    tr.attr('data-kat-status', value || 'unassigned');
                } else if (field === 'peran') {
                    tr.attr('data-kat-peran', value || 'unassigned');
                    const peranLabel = value ? sel.find('option:selected').text().trim() : '';
                    tr.find('.btn-rekomendasi, .btn-print-all').attr('data-penerima-insentif', peranLabel);
                }
                recomputePillCounters();
                if (pesertaDT) pesertaDT.draw(false);
                if (typeof toastr !== 'undefined') {
                    toastr.success(res.message);
                }
            } else {
                sel.val(prevVal);
                Swal.fire('Gagal', res.message || 'Gagal memperbarui kategori.', 'error');
            }
        }).fail(function(xhr) {
            sel.val(prevVal);
            const msg = xhr.responseJSON?.message || 'Terjadi kesalahan jaringan.';
            Swal.fire('Error', msg, 'error');
        }).always(function() {
            sel.prop('disabled', false);
        });
    });

    // Checkbox & Bulk Action Bar
    function refreshBulkBar() {
        const checked = $('.row-check-peserta:checked').length;
        $('#bulkSelectedCount').text(checked);
        if (checked > 0) {
            $('#bulkActionBar').slideDown(120);
        } else {
            $('#bulkActionBar').slideUp(120);
        }
    }

    $(document).on('change', '#checkAllPeserta', function() {
        const isChecked = $(this).is(':checked');
        if (pesertaDT) {
            $(pesertaDT.rows({ search: 'applied' }).nodes()).find('.row-check-peserta').prop('checked', isChecked);
        } else {
            $('.row-check-peserta').prop('checked', isChecked);
        }
        refreshBulkBar();
    });

    $(document).on('change', '.row-check-peserta', refreshBulkBar);

    function getSelectedPesertaIds() {
        const ids = [];
        $('.row-check-peserta:checked').each(function() {
            ids.push($(this).val());
        });
        return ids;
    }

    $('#btnBulkSetStatus, #btnBulkSetPeran').on('click', function() {
        const isStatus = this.id === 'btnBulkSetStatus';
        const field = isStatus ? 'status' : 'peran';
        const val   = isStatus ? $('#bulkStatusSelect').val() : $('#bulkPeranSelect').val();
        const ids   = getSelectedPesertaIds();
        if (!ids.length) return;
        if (!val) {
            Swal.fire('Pilih Nilai', 'Silakan pilih kategori yang ingin diterapkan secara massal.', 'warning');
            return;
        }
        $.post(BASE_URL + 'backend/insentif/update-peserta-kategori', {
            pesertaIds: ids,
            field: field,
            value: val
        }).done(function(res) {
            if (res.success) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1200, showConfirmButton: false })
                    .then(() => location.reload());
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }).fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Gagal memproses pembaruan massal.', 'error');
        });
    });

    $('#btnBulkRemove').on('click', function() {
        const ids = getSelectedPesertaIds();
        if (!ids.length) return;
        Swal.fire({
            icon: 'warning',
            title: 'Keluarkan ' + ids.length + ' peserta?',
            text: 'Guru akan dikeluarkan dari daftar ini (data master guru tetap aman).',
            showCancelButton: true,
            confirmButtonText: 'Ya, Keluarkan',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(BASE_URL + 'backend/insentif/remove-peserta', { pesertaIds: ids })
                .done(function(res) {
                    if (res.success) location.reload();
                    else Swal.fire('Gagal', res.message, 'error');
                });
        });
    });

    $(document).on('click', '.btn-remove-peserta', function() {
        const idPeserta = $(this).data('id-peserta');
        const nama      = $(this).data('nama');
        Swal.fire({
            icon: 'warning',
            title: 'Keluarkan dari list?',
            html: 'Guru <strong>' + $('<div>').text(nama).html() + '</strong> akan dikeluarkan dari daftar insentif ini.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Keluarkan',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(BASE_URL + 'backend/insentif/remove-peserta', { idPeserta: idPeserta })
                .done(function(res) {
                    if (res.success) location.reload();
                    else Swal.fire('Gagal', res.message, 'error');
                });
        });
    });

    // Quick Actions Setting Berkas & Skala
    $('#btnCheckAllWajib').on('click', function() {
        $('.chk-berkas-setting').prop('checked', true);
    });
    $('#btnClearAllWajib').on('click', function() {
        $('.chk-berkas-setting').prop('checked', false);
    });
    $('#btnCheckAllPrint').on('click', function() {
        $('.chk-berkas-print').prop('checked', true);
    });
    $('#btnClearAllPrint').on('click', function() {
        $('.chk-berkas-print').prop('checked', false);
    });
    $('#btnApplyScaleAll').on('click', function() {
        const mode = $('#quickAllScaleSelect').val() || 'color';
        $('.sel-berkas-scale').val(mode);
    });
    $('#btnResetScaleColor').on('click', function() {
        $('#quickAllScaleSelect').val('color');
        $('.sel-berkas-scale').val('color');
    });

    $('#btnTestSampleLampiran').on('click', function() {
        const idGuru = $('#sampleTestGuru').val();
        const scale  = $('#sampleTestScale').val();
        if (!idGuru) return;
        const url = BASE_URL + 'backend/guru/printLampiran/' + idGuru + (scale ? ('?scale=' + encodeURIComponent(scale)) : '');
        window.open(url, '_blank');
    });

    // Save Berkas Setting
    $('#btnSaveBerkasSetting').on('click', function() {
        const idList    = $(this).data('id-list');
        const cekBerkas = $('#switchCekBerkasList').is(':checked') ? 1 : 0;
        const berkasIds = [];
        const printIds  = [];
        const scaleModes = {};

        $('.chk-berkas-setting:checked').each(function() {
            berkasIds.push($(this).val());
        });
        $('.chk-berkas-print:checked').each(function() {
            printIds.push($(this).val());
        });
        $('.sel-berkas-scale').each(function() {
            scaleModes[$(this).data('bm-id')] = $(this).val();
        });

        $.post(BASE_URL + 'backend/insentif/save-berkas-setting', {
            idList: idList,
            cekBerkas: cekBerkas,
            berkasIds: berkasIds,
            savePrintConfig: '1',
            printIds: printIds,
            defaultScaleMode: $('#quickAllScaleSelect').val() || 'color',
            scaleModes: scaleModes
        }).done(function(res) {
            if (res.success) {
                Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 1300, showConfirmButton: false })
                    .then(() => {
                        window.location.href = BASE_URL + 'backend/insentif?list=' + idList + '&tab=berkas';
                    });
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }).fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menyimpan setting berkas.', 'error');
        });
    });

    // Preview Berkas
    let lastPreviewCell = null;
    $(document).on('click', '.btn-preview-berkas', function() {
        lastPreviewCell = $(this).closest('.berkas-matrix-cell');
        const title = $(this).data('title');
        const url   = $(this).data('url');
        $('#previewBerkasTitle').text(title);
        $('#previewBerkasOpenTab').attr('href', url);
        $('#btnEditFromPreview').show();
        const lower = String(url).toLowerCase();
        if (lower.endsWith('.pdf')) {
            $('#previewBerkasBody').html('<iframe src="' + url + '" style="width:100%;height:70vh;border:0;"></iframe>');
        } else {
            $('#previewBerkasBody').html('<img src="' + url + '" class="img-fluid rounded shadow-sm" alt="Berkas">');
        }
        showModalSafe('#modalPreviewBerkas');
    });

    $('#btnEditFromPreview').on('click', function() {
        const cell = lastPreviewCell;
        const $pv = $('#modalPreviewBerkas');
        $pv.one('hidden.bs.modal', function() {
            if (cell && cell.length) {
                setTimeout(function() { cell.find('.btn-open-upload-berkas').first().trigger('click'); }, 60);
            }
        });
        hideModalSafe('#modalPreviewBerkas');
    });

    // ==================== INLINE UPLOAD / EDIT / CROP BERKAS ====================
    let inlineCropper     = null;
    let ueTargetCell      = null;
    let ueDefaultRatio    = NaN;
    let ueCurrentRatio    = NaN;
    let ueMaxW            = 1600;
    let ueMaxH            = 1600;
    let ueExistingFileUrl = '';
    let ueEditBerkasId    = 0;
    let ueIdGuru          = '';
    let ueMapNama         = '';
    let ueMapData         = '';
    let ueLabelBerkas     = '';
    let ueOrigRekVal      = '';

    function resolveBerkasCropSpec(mapNama) {
        if (mapNama === 'KTP') {
            return { ratio: 85.6 / 53.98, maxW: 1200, maxH: 1200 };
        }
        if (mapNama === 'KK') {
            return { ratio: 297 / 210, maxW: 1800, maxH: 1800 };
        }
        if (mapNama === 'Buku Rekening') {
            return { ratio: 210 / 297, maxW: 1400, maxH: 1400 };
        }
        const cl = CUSTOM_LAMPIRAN_CFG[mapNama];
        if (cl) {
            const rMap = {
                a4_portrait: 210 / 297,
                a4_landscape: 297 / 210,
                ktp: 85.6 / 53.98,
                '4_3': 4 / 3,
                '3_4': 3 / 4,
                '1_1': 1
            };
            return {
                ratio: rMap[cl.aspect_ratio] || NaN,
                maxW: (cl.save_max_width && cl.save_max_width > 0) ? cl.save_max_width : 1600,
                maxH: (cl.save_max_height && cl.save_max_height > 0) ? cl.save_max_height : 1600
            };
        }
        return { ratio: NaN, maxW: 1600, maxH: 1600 };
    }

    function destroyInlineCropper() {
        if (inlineCropper) {
            inlineCropper.destroy();
            inlineCropper = null;
        }
        const imgEl = document.getElementById('insentifCropImage');
        if (imgEl) {
            imgEl.onload = null;
            imgEl.onerror = null;
            imgEl.removeAttribute('src');
        }
        $('#insentifCropImage').hide();
        $('#insentifCropPlaceholder').show();
        $('#btnSaveInlineBerkas').prop('disabled', true);
    }

    function initInlineCropperWithSrc(imgSrc) {
        if (inlineCropper) {
            inlineCropper.destroy();
            inlineCropper = null;
        }
        const imgEl = document.getElementById('insentifCropImage');
        $('#insentifCropPlaceholder').hide();
        $('#insentifCropImage').show();

        imgEl.onload = function() {
            if (!imgEl.getAttribute('src')) return;
            inlineCropper = new Cropper(imgEl, {
                aspectRatio: ueCurrentRatio,
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 0.9,
                responsive: true,
                restore: false,
                guides: true,
                center: true
            });
            $('#btnSaveInlineBerkas').prop('disabled', false);
        };
        imgEl.onerror = function() {
            if (!imgEl.getAttribute('src') || !$('#modalUploadEditBerkas').hasClass('show')) {
                return;
            }
            destroyInlineCropper();
            Swal.fire('Gagal Memuat Gambar', 'Gambar tidak ditemukan di server lokal. Silakan pilih file pengganti.', 'warning');
        };
        imgEl.src = imgSrc;
    }

    $(document).on('click', '.btn-open-upload-berkas', function() {
        const btn = $(this);
        ueTargetCell      = btn.closest('.berkas-matrix-cell');
        const tr          = ueTargetCell.closest('tr');
        ueIdGuru          = String(tr.attr('data-id-guru') || '');
        const namaGuru    = String(tr.attr('data-nama-guru') || '');
        ueLabelBerkas     = String(ueTargetCell.attr('data-label-berkas') || '');
        ueMapNama         = String(ueTargetCell.attr('data-map-nama') || '');
        ueMapData         = String(ueTargetCell.attr('data-map-data') || '');
        const mode        = String(btn.data('mode') || 'upload');
        ueEditBerkasId    = parseInt(btn.data('berkas-id') || '0', 10) || 0;
        ueExistingFileUrl = String(btn.data('file-url') || '');

        const spec = resolveBerkasCropSpec(ueMapNama);
        ueDefaultRatio = spec.ratio;
        ueCurrentRatio = spec.ratio;
        ueMaxW         = spec.maxW;
        ueMaxH         = spec.maxH;

        destroyInlineCropper();
        $('#ueFileInput').val('');
        $('#ueFileLabel').text('Pilih file JPG / PNG / PDF atau tekan Ctrl+V...');
        $('#ueGuruNama').text(namaGuru);
        $('#ueGuruNik').text(ueIdGuru);
        $('#ueBerkasLabel').text(ueLabelBerkas);
        $('#uploadEditModalTitle').html(
            (mode === 'edit' ? '<i class="fas fa-edit mr-1"></i> Edit / Ganti Berkas' : '<i class="fas fa-cloud-upload-alt mr-1"></i> Upload Berkas')
        );

        if (ueEditBerkasId > 0) {
            $('#btnDeleteCurrentBerkas').show();
        } else {
            $('#btnDeleteCurrentBerkas').hide();
        }

        if (ueExistingFileUrl) {
            $('#btnReloadCurrentImg').show();
        } else {
            $('#btnReloadCurrentImg').hide();
        }

        // Input nomor rekening cepat khusus Buku Rekening BPR / BRK
        if (ueMapNama === 'Buku Rekening' && (ueMapData === 'BPR' || ueMapData === 'BRK')) {
            ueOrigRekVal = ueMapData === 'BPR' ? String(tr.attr('data-rek-bpr') || '') : String(tr.attr('data-rek-brk') || '');
            $('#inlineNoRekLabel').text('Rek. ' + ueMapData);
            $('#inlineNoRekInput')
                .val(ueOrigRekVal)
                .attr('maxlength', ueMapData === 'BPR' ? 11 : 10)
                .attr('placeholder', ueMapData === 'BPR' ? '11 digit' : '10 digit');
            $('#wrapInlineNoRek').show();
        } else {
            ueOrigRekVal = '';
            $('#wrapInlineNoRek').hide();
        }

        showModalSafe('#modalUploadEditBerkas');
        if (mode === 'edit' && ueExistingFileUrl) {
            const sep = ueExistingFileUrl.includes('?') ? '&' : '?';
            initInlineCropperWithSrc(ueExistingFileUrl + sep + 't=' + Date.now());
        }
    });

    $('#modalUploadEditBerkas').on('hidden.bs.modal', function() {
        destroyInlineCropper();
    });

    async function renderPdfPage1Client(file, maxSide) {
        if (typeof pdfjsLib === 'undefined') {
            throw new Error('PDF.js not loaded');
        }
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        const buf = await file.arrayBuffer();
        const pdf = await pdfjsLib.getDocument({ data: buf }).promise;
        const page = await pdf.getPage(1);
        const baseVp = page.getViewport({ scale: 1 });
        const longest = Math.max(baseVp.width, baseVp.height) || 1000;
        const targetSide = maxSide || 2000;
        const scale = Math.min(3.0, Math.max(1.2, targetSide / longest));
        const vp = page.getViewport({ scale: scale });

        const canvas = document.createElement('canvas');
        canvas.width = Math.round(vp.width);
        canvas.height = Math.round(vp.height);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        await page.render({ canvasContext: ctx, viewport: vp }).promise;
        return canvas.toDataURL('image/jpeg', 0.90);
    }

    function downscaleImageDataUrlClient(dataUrl, maxSide, cb) {
        const img = new Image();
        img.onload = function() {
            const w = img.naturalWidth || img.width;
            const h = img.naturalHeight || img.height;
            const longest = Math.max(w, h);
            if (!longest || longest <= maxSide) {
                cb(dataUrl);
                return;
            }
            const ratio = maxSide / longest;
            const nw = Math.max(1, Math.round(w * ratio));
            const nh = Math.max(1, Math.round(h * ratio));
            const c = document.createElement('canvas');
            c.width = nw;
            c.height = nh;
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, nw, nh);
            ctx.drawImage(img, 0, 0, nw, nh);
            cb(c.toDataURL('image/jpeg', 0.90));
        };
        img.onerror = function() { cb(dataUrl); };
        img.src = dataUrl;
    }

    function loadInlineFile(file) {
        if (!file) return;
        const MAX_BYTES = 26214400; // 25MB
        if (file.size > MAX_BYTES) {
            Swal.fire('File Terlalu Besar', 'Ukuran file maksimal 25MB.', 'error');
            $('#ueFileInput').val('');
            return;
        }
        $('#ueFileLabel').text(file.name);
        const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
        if (isPdf) {
            Swal.fire({ title: 'Memproses PDF...', text: 'Merender halaman pertama PDF...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            renderPdfPage1Client(file, 2000).then(function(imgData) {
                Swal.close();
                initInlineCropperWithSrc(imgData);
            }).catch(function() {
                // Fallback ke server-side Ghostscript / Imagick jika PDF.js gagal
                const fd = new FormData();
                fd.append('pdfFile', file);
                $.ajax({
                    url: BASE_URL + 'backend/guru/convertPdfForCrop',
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false
                }).done(function(res) {
                    Swal.close();
                    if (res.success && res.imageData) {
                        initInlineCropperWithSrc(res.imageData);
                    } else {
                        Swal.fire('Gagal', res.message || 'Gagal mengonversi PDF.', 'error');
                    }
                }).fail(function(xhr) {
                    Swal.close();
                    Swal.fire('Error', xhr.responseJSON?.message || 'Gagal memproses PDF.', 'error');
                });
            });
            return;
        }
        const reader = new FileReader();
        reader.onload = function(ev) {
            downscaleImageDataUrlClient(ev.target.result, 2400, function(readyDataUrl) {
                initInlineCropperWithSrc(readyDataUrl);
            });
        };
        reader.readAsDataURL(file);
    }

    $('#ueFileInput').on('change', function() {
        if (this.files && this.files[0]) {
            loadInlineFile(this.files[0]);
        }
    });

    $(document).on('paste', function(e) {
        if (!$('#modalUploadEditBerkas').hasClass('show')) return;
        const items = (e.originalEvent.clipboardData || e.clipboardData)?.items || [];
        for (let i = 0; i < items.length; i++) {
            if (items[i].type.indexOf('image/') === 0) {
                const file = items[i].getAsFile();
                if (file) {
                    loadInlineFile(file);
                    break;
                }
            }
        }
    });

    $('#btnRatioDefault').on('click', function() {
        ueCurrentRatio = ueDefaultRatio;
        if (inlineCropper) inlineCropper.setAspectRatio(ueCurrentRatio);
    });
    $('#btnRatioSwap').on('click', function() {
        if (!isNaN(ueCurrentRatio) && ueCurrentRatio > 0) {
            ueCurrentRatio = 1 / ueCurrentRatio;
            if (inlineCropper) inlineCropper.setAspectRatio(ueCurrentRatio);
        }
    });
    $('#btnRatioFree').on('click', function() {
        ueCurrentRatio = NaN;
        if (inlineCropper) inlineCropper.setAspectRatio(NaN);
    });
    $('#btnCropRotLeft').on('click', function() { if (inlineCropper) inlineCropper.rotate(-90); });
    $('#btnCropRotRight').on('click', function() { if (inlineCropper) inlineCropper.rotate(90); });
    $('#btnCropReset').on('click', function() { if (inlineCropper) inlineCropper.reset(); });
    $('#btnReloadCurrentImg').on('click', function() {
        if (ueExistingFileUrl) {
            const sep = ueExistingFileUrl.includes('?') ? '&' : '?';
            initInlineCropperWithSrc(ueExistingFileUrl + sep + 't=' + Date.now());
        }
    });

    function updateMatrixCellAfterChange(cellTd, opts) {
        if (!cellTd || !cellTd.length) return;
        const tr        = cellTd.closest('tr');
        const namaGuru  = String(tr.attr('data-nama-guru') || '');
        const labelBrk  = String(cellTd.attr('data-label-berkas') || '');

        if (opts.ready) {
            const freshUrl = opts.fileUrl || '';
            const brkId    = opts.berkasId || 0;
            const escTitle = $('<div>').text(namaGuru + ' - ' + labelBrk).html();
            const escUrl   = $('<div>').text(freshUrl).html();
            const previewBtn = freshUrl
                ? '<button type="button" class="btn btn-xs btn-outline-success btn-preview-berkas" data-title="' + escTitle + '" data-url="' + escUrl + '" data-berkas-id="' + brkId + '" title="Lihat Berkas"><i class="fas fa-check-circle"></i> Ready</button>'
                : '<span class="btn btn-xs btn-success disabled"><i class="fas fa-check-circle"></i> Ready</span>';
            const editBtn = '<button type="button" class="btn btn-xs btn-outline-warning btn-open-upload-berkas d-none" data-mode="edit" data-berkas-id="' + brkId + '" data-file-url="' + escUrl + '" title="Edit / Ganti Berkas"><i class="fas fa-edit"></i></button>';
            cellTd.html('<div class="btn-group btn-group-xs" role="group">' + previewBtn + editBtn + '</div>');
        } else {
            const escLabel = $('<div>').text(labelBrk).html();
            cellTd.html('<button type="button" class="btn btn-xs btn-outline-danger btn-open-upload-berkas" data-mode="upload" data-berkas-id="0" data-file-url="" title="Upload ' + escLabel + '"><i class="fas fa-cloud-upload-alt"></i> Belum</button>');
        }

        // Hitung ulang kelengkapan baris & missingLabels
        const cells = tr.find('td.berkas-matrix-cell');
        const total = cells.length;
        let readyCnt = 0;
        const missingArr = [];
        cells.each(function() {
            const c = $(this);
            const isReadyCell = c.find('.btn-preview-berkas, .btn-success.disabled').length > 0;
            if (isReadyCell) {
                readyCnt++;
            } else {
                missingArr.push(String(c.attr('data-label-berkas') || ''));
            }
        });

        const isComp = total === 0 || readyCnt === total;
        tr.attr('data-lengkap', isComp ? '1' : '0');
        tr.find('.btn-print-all')
            .attr('data-missing-lampiran', JSON.stringify(missingArr))
            .data('missing-lampiran', missingArr);

        const sumCell = tr.find('td.kelengkapan-summary-cell');
        if (sumCell.length) {
            sumCell.html(isComp
                ? '<span class="badge badge-success">Lengkap</span>'
                : '<span class="badge badge-warning">' + readyCnt + '/' + total + '</span>'
            );
        }

        if (pesertaDT) {
            pesertaDT.draw(false);
        }
    }

    $('#btnSaveInlineBerkas').on('click', function() {
        if (!inlineCropper) return;
        const canvas = inlineCropper.getCroppedCanvas({
            maxWidth: ueMaxW,
            maxHeight: ueMaxH,
            fillColor: '#ffffff',
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high'
        });
        if (!canvas) {
            Swal.fire('Error', 'Gagal memproses hasil crop.', 'error');
            return;
        }

        const base64Data = canvas.toDataURL('image/jpeg', 0.88);
        const newRekVal  = $('#wrapInlineNoRek').is(':visible') ? $('#inlineNoRekInput').val().trim() : '';
        const needRekSave = $('#wrapInlineNoRek').is(':visible') && newRekVal !== ueOrigRekVal;

        const btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');
        const payload = {
            IdGuru: ueIdGuru,
            NamaBerkas: ueMapNama,
            DataBerkas: ueMapData,
            berkas_cropped: base64Data
        };
        if (ueEditBerkasId > 0) {
            payload.editBerkasId = ueEditBerkasId;
        }

        $.post(BASE_URL + 'backend/guru/uploadBerkas', payload).done(function(res) {
            if (!res.success) {
                Swal.fire('Gagal', res.message || 'Gagal mengupload berkas.', 'error');
                return;
            }

            const finalizeSuccess = function() {
                const sep = String(res.berkas_url || '').includes('?') ? '&' : '?';
                hideModalSafe('#modalUploadEditBerkas');
                try {
                    updateMatrixCellAfterChange(ueTargetCell, {
                        ready: true,
                        fileUrl: res.berkas_url + sep + 't=' + Date.now(),
                        berkasId: res.berkas_id || ueEditBerkasId
                    });
                } catch (err) {
                    console.error('[updateMatrixCellAfterChange]', err);
                }
                if (typeof toastr !== 'undefined') {
                    toastr.success(res.message || 'Berkas berhasil disimpan.');
                }
            };

            if (needRekSave) {
                $.post(BASE_URL + 'backend/guru/updateNoRekening', {
                    IdGuru: ueIdGuru,
                    BankType: ueMapData,
                    NoRek: newRekVal
                }).done(function(rekRes) {
                    if (rekRes.success) {
                        const tr = ueTargetCell.closest('tr');
                        if (ueMapData === 'BPR') {
                            tr.attr('data-rek-bpr', newRekVal);
                            tr.find('.row-rek-bpr').text(newRekVal || '-')
                                .toggleClass('text-primary', !!newRekVal).toggleClass('text-danger', !newRekVal);
                            tr.find('.btn-edit-rekening').attr('data-bpr', newRekVal);
                        } else {
                            tr.attr('data-rek-brk', newRekVal);
                            tr.find('.row-rek-brk').text(newRekVal || '-')
                                .toggleClass('text-primary', !!newRekVal).toggleClass('text-danger', !newRekVal);
                            tr.find('.btn-edit-rekening').attr('data-brk', newRekVal);
                        }
                    } else if (typeof toastr !== 'undefined') {
                        toastr.warning(rekRes.message || 'Berkas tersimpan, namun nomor rekening belum valid.');
                    }
                    finalizeSuccess();
                }).fail(finalizeSuccess);
            } else {
                finalizeSuccess();
            }
        }).fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menghubungi server.', 'error');
        }).always(function() {
            btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan &amp; Upload Berkas');
        });
    });

    $('#btnDeleteCurrentBerkas').on('click', function() {
        if (!ueEditBerkasId) return;
        Swal.fire({
            icon: 'warning',
            title: 'Hapus Berkas ' + ueLabelBerkas + '?',
            text: 'File berkas akan dihapus permanen dan status kembali menjadi Belum.',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(BASE_URL + 'backend/guru/deleteBerkas/' + ueEditBerkasId, {}).done(function(res) {
                if (res.success) {
                    updateMatrixCellAfterChange(ueTargetCell, { ready: false });
                    hideModalSafe('#modalUploadEditBerkas');
                    if (typeof toastr !== 'undefined') {
                        toastr.info(res.message || 'Berkas dihapus.');
                    }
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menghapus berkas.', 'error');
                }
            }).fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menghapus berkas.', 'error');
            });
        });
    });

    // Print PDF Single Actions (ASN, Insentif, Rekomendasi, Lampiran, Semua)
    $(document).on('click', '.btn-pdf-action', function(e) {
        const btn = $(this);
        const tr  = btn.closest('tr');
        const peran = tr.find('.select-peran-inline option:selected').text().trim();
        const peranVal = tr.find('.select-peran-inline').val();

        if (!peranVal) {
            e.preventDefault();
            Swal.fire('Peran Belum Dipilih', 'Silakan pilih Peran / Kategori peserta terlebih dahulu sebelum mencetak surat.', 'warning');
            return false;
        }
        if (btn.hasClass('btn-rekomendasi') && peran !== 'Guru Ngaji') {
            e.preventDefault();
            Swal.fire('Informasi', 'Surat Rekomendasi hanya berlaku untuk kategori Peran <strong>Guru Ngaji</strong>.', 'info');
            return false;
        }
    });

    $(document).on('click', '.btn-lampiran', function(e) {
        e.preventDefault();
        const idGuru = $(this).data('id-guru');
        const href   = $(this).attr('href');
        $.post(BASE_URL + 'backend/guru/checkBerkasLampiran', { IdGuru: idGuru })
            .done(function(res) {
                if (!res.success) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Berkas Belum Lengkap',
                        html: '<p>' + res.message + '</p>',
                        showCancelButton: true,
                        confirmButtonText: res.uploadUrl ? 'Ke Halaman Upload Berkas' : 'Mengerti',
                        cancelButtonText: 'Tutup'
                    }).then(function(r) {
                        if (r.isConfirmed && res.uploadUrl) {
                            window.location.href = res.uploadUrl;
                        }
                    });
                } else {
                    window.open(href, '_blank');
                }
            })
            .fail(function() {
                window.open(href, '_blank');
            });
    });

    $(document).on('click', '.btn-print-all', function() {
        const btn     = $(this);
        const idGuru  = btn.data('id-guru');
        const tr      = btn.closest('tr');
        const peranVal = tr.find('.select-peran-inline').val();
        const missing = btn.data('missing-lampiran') || [];

        if (!peranVal) {
            Swal.fire('Peran Belum Dipilih', 'Silakan pilih Peran / Kategori peserta terlebih dahulu sebelum mencetak.', 'warning');
            return;
        }

        const openAllPdf = function() {
            const presetId = $('#selectActiveListSuratPreset').val() || '';
            const qs = '?idList=' + ACTIVE_LIST_ID + (presetId ? ('&preset=' + encodeURIComponent(presetId)) : '');
            window.open(BASE_URL + 'backend/guru/printAllDocuments/' + idGuru + qs, '_blank');
        };

        if (Array.isArray(missing) && missing.length > 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Berkas Belum Lengkap',
                html: 'Berkas berikut belum tersedia: <strong>' + missing.join(', ') + '</strong>.<br>Lanjutkan cetak dokumen yang tersedia?',
                showCancelButton: true,
                confirmButtonText: 'Tetap Cetak',
                cancelButtonText: 'Batal'
            }).then(function(r) {
                if (r.isConfirmed) openAllPdf();
            });
        } else {
            openAllPdf();
        }
    });

    // Edit No Rekening Modal
    let rekFocusField = 'BPR';
    $(document).on('click', '.btn-edit-rekening', function() {
        const tr = $(this).closest('tr');
        rekFocusField = String($(this).attr('data-focus') || 'BPR');
        $('#rekIdGuru').val($(this).data('id-guru'));
        $('#rekNamaGuru').text($(this).data('nama'));
        $('#rekNoBpr').val(tr.attr('data-rek-bpr') || '');
        $('#rekNoBrk').val(tr.attr('data-rek-brk') || '');
        showModalSafe('#modalEditRekening');
    });
    $('#modalEditRekening').on('shown.bs.modal', function() {
        $(rekFocusField === 'BRK' ? '#rekNoBrk' : '#rekNoBpr').trigger('focus').select();
    });

    // ===== Popup Aksi per peserta =====
    let aksiTargetRow = null;
    $(document).on('click', '.btn-aksi-peserta', function() {
        aksiTargetRow = $(this).closest('tr');
        $('#aksiPesertaNama').text($(this).attr('data-nama') || '');
        showModalSafe('#modalAksiPeserta');
    });
    $(document).on('click', '#modalAksiPeserta .aksi-pop-btn', function() {
        if (!aksiTargetRow) return;
        const src = aksiTargetRow.find('.aksi-hidden-source ' + $(this).attr('data-target'))[0];
        hideModalSafe('#modalAksiPeserta');
        if (src) {
            setTimeout(function() { src.click(); }, 120);
        }
    });
    $(document).on('click', '#modalAksiPeserta .aksi-pop-rek', function() {
        if (!aksiTargetRow) return;
        const btn = aksiTargetRow.find('.btn-edit-rekening[data-focus="' + $(this).attr('data-focus') + '"]').first();
        $('#modalAksiPeserta').one('hidden.bs.modal', function() { btn.trigger('click'); });
        hideModalSafe('#modalAksiPeserta');
    });

    // ===== Helper modal aman: cegah backdrop hitam menggantung =====
    function cleanupStrayBackdrop(forceIfNoVisible) {
        const anyVisible = $('.modal').filter(function() {
            const $el = $(this);
            if ($el.data('force-closing')) return false;
            return $el.hasClass('show') && $el.is(':visible');
        }).length > 0;

        if (!anyVisible) {
            const anyTransitioningOpen = !forceIfNoVisible && $('.modal').filter(function() {
                const $el = $(this);
                if ($el.data('force-closing')) return false;
                const inst = $el.data('bs.modal');
                return !!(inst && inst._isShown && inst._isTransitioning);
            }).length > 0;

            if (!anyTransitioningOpen) {
                $('.modal-backdrop').remove();
                $('body').removeClass('modal-open').css({ 'padding-right': '', 'overflow': '' });
            }
        }
    }
    function isModalBusy($m) {
        const inst = $m.data('bs.modal');
        return !!(inst && inst._isTransitioning);
    }
    function showModalSafe(sel) {
        const $m = $(sel);
        $m.data('force-closing', false);
        const inst = $m.data('bs.modal');
        if (inst && inst._isTransitioning && !$m.hasClass('show')) {
            inst._isTransitioning = false;
            inst._isShown = false;
        }
        if ($m.hasClass('show') && $m.is(':visible')) return;
        cleanupStrayBackdrop(true);
        $m.modal('show');
    }
    function hideModalSafe(sel) {
        const $m = $(sel);
        $m.data('force-closing', true);
        const inst = $m.data('bs.modal');
        if (inst && inst._isTransitioning) {
            // Jangan biarkan flag transisi Bootstrap 4 yang macet menahan modal('hide')
            inst._isTransitioning = false;
        }
        $m.modal('hide');

        // Fallback terjamin: jika setelah 380ms modal / backdrop masih nyangkut, paksa bersih
        setTimeout(function() {
            if ($m.data('force-closing')) {
                const curInst = $m.data('bs.modal');
                if (curInst) {
                    curInst._isShown = false;
                    curInst._isTransitioning = false;
                }
                $m.removeClass('show').css('display', 'none').attr('aria-hidden', 'true');
                $m.data('force-closing', false);
                cleanupStrayBackdrop(true);
            }
        }, 380);
    }
    $(document).on('hidden.bs.modal', '.modal', function() {
        $(this).data('force-closing', false);
        setTimeout(function() { cleanupStrayBackdrop(false); }, 100);
    });

    $('#btnSaveRekening').on('click', function() {
        const idGuru = $('#rekIdGuru').val();
        const noBpr  = $('#rekNoBpr').val().trim();
        const noBrk  = $('#rekNoBrk').val().trim();

        $.when(
            $.post(BASE_URL + 'backend/guru/updateNoRekening', { IdGuru: idGuru, BankType: 'BPR', NoRek: noBpr }),
            $.post(BASE_URL + 'backend/guru/updateNoRekening', { IdGuru: idGuru, BankType: 'BRK', NoRek: noBrk })
        ).done(function(resBpr, resBrk) {
            const ok1 = resBpr[0]?.success;
            const ok2 = resBrk[0]?.success;
            if (ok1 && ok2) {
                Swal.fire({ icon: 'success', title: 'Tersimpan', text: 'Nomor rekening diperbarui.', timer: 1200, showConfirmButton: false })
                    .then(() => location.reload());
            } else {
                Swal.fire('Perhatian', resBpr[0]?.message || resBrk[0]?.message || 'Periksa panjang digit rekening (BPR 11 digit, BRK 10 digit).', 'warning');
            }
        }).fail(function() {
            Swal.fire('Error', 'Gagal menyimpan nomor rekening.', 'error');
        });
    });

    // Form Buat / Edit List
    function toggleListWilayahFields() {
        const lvl = $('#listLevel').val();
        if (lvl === 'provinsi') {
            $('#wrapListKabupaten').hide();
        } else {
            $('#wrapListKabupaten').show();
        }
    }
    $('#listLevel').on('change', function() {
        toggleListWilayahFields();
        if (!$('#listId').val()) {
            $('#listCekBerkas').prop('checked', $(this).val() === 'kabupaten');
        }
    });

    $('#btnOpenNewList').on('click', function() {
        $('#modalFormListTitle').text('Buat Daftar Insentif Baru');
        $('#formList')[0].reset();
        $('#listId').val('');
        $('#listTahunAnggaran').val('<?= date('Y') ?>');
        $('#listCekBerkas').prop('checked', true);
        toggleListWilayahFields();
        $('#modalFormList').modal('show');
    });

    $(document).on('click', '.btn-edit-list', function() {
        const l = $(this).data('list');
        $('#modalFormListTitle').text('Edit Daftar Insentif');
        $('#listId').val(l.id);
        $('#listNamaList').val(l.NamaList);
        $('#listLevel').val(l.Level);
        $('#listProvinsi').val(l.Provinsi || '');
        $('#listKabupaten').val(l.Kabupaten || '');
        $('#listTahunAnggaran').val(l.TahunAnggaran);
        $('#listStatus').val(l.Status);
        $('#listUrutan').val(l.Urutan || 0);
        $('#listKeterangan').val(l.Keterangan || '');
        $('#listCekBerkas').prop('checked', parseInt(l.CekBerkas, 10) === 1);
        toggleListWilayahFields();
        $('#modalFormList').modal('show');
    });

    $('#formList').on('submit', function(e) {
        e.preventDefault();
        $.post(BASE_URL + 'backend/insentif/save-list', $(this).serialize())
            .done(function(res) {
                if (res.success) {
                    window.location.href = BASE_URL + 'backend/insentif?list=' + res.id;
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menyimpan daftar insentif.', 'error');
            });
    });

    // Duplikasi & Hapus List
    $(document).on('click', '.btn-duplicate-list', function() {
        $('#dupSourceId').val($(this).data('id'));
        $('#dupNamaList').val($(this).data('nama') + ' (Salinan)');
        $('#dupTahunAnggaran').val($(this).data('tahun'));
        $('#dupCopyPeserta').prop('checked', true);
        $('#modalDuplicateList').modal('show');
    });

    $('#formDuplicateList').on('submit', function(e) {
        e.preventDefault();
        const sourceId = $('#dupSourceId').val();
        $.post(BASE_URL + 'backend/insentif/duplicate-list/' + sourceId, $(this).serialize())
            .done(function(res) {
                if (res.success) {
                    window.location.href = BASE_URL + 'backend/insentif?list=' + res.id;
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menduplikasi list.', 'error');
            });
    });

    $(document).on('click', '.btn-delete-list', function() {
        const id   = $(this).data('id');
        const nama = $(this).data('nama');
        Swal.fire({
            icon: 'warning',
            title: 'Hapus Daftar Insentif?',
            html: 'Daftar <strong>' + $('<div>').text(nama).html() + '</strong> beserta seluruh peserta & setting berkas di dalamnya akan dihapus permanen.',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(BASE_URL + 'backend/insentif/delete-list/' + id, {})
                .done(function(res) {
                    if (res.success) {
                        window.location.href = BASE_URL + 'backend/insentif?list=overview';
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                });
        });
    });

    // Modal Pilih & Tambah Guru
    function loadGuruCandidates() {
        $('#candTableBody').html('<tr><td colspan="5" class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i> Memuat kandidat guru...</td></tr>');
        $.get(BASE_URL + 'backend/insentif/guru-candidates', {
            idList: ACTIVE_LIST_ID,
            provinsi: $('#candProvinsi').val(),
            kabupaten: $('#candKabupaten').val(),
            kelurahan: $('#candKelurahan').val(),
            idTpq: $('#candTpq').val(),
            onlyUnassigned: $('#candOnlyUnassigned').is(':checked') ? 1 : 0,
            includeInactive: $('#candIncludeInactive').is(':checked') ? 1 : 0,
            search: $('#candSearch').val()
        }).done(function(res) {
            const rows = res.candidates || [];
            if (!rows.length) {
                $('#candTableBody').html('<tr><td colspan="5" class="text-center text-muted py-3">Tidak ada guru yang cocok dengan filter.</td></tr>');
                $('#candSelectedInfo').text('0 dipilih');
                return;
            }
            let html = '';
            rows.forEach(function(g) {
                const disabledAttr = g.alreadyInList ? 'disabled' : '';
                const badgeIn = g.alreadyInList ? ' <span class="badge badge-secondary">Sudah Masuk</span>' : '';
                const peranBadge = g.JenisPenerimaInsentif ? '<span class="badge badge-info">' + $('<div>').text(g.JenisPenerimaInsentif).html() + '</span>' : '<span class="text-muted">-</span>';
                html += '<tr>' +
                    '<td class="text-center"><input type="checkbox" class="cand-check" value="' + $('<div>').text(g.IdGuru).html() + '" ' + disabledAttr + '></td>' +
                    '<td><div class="small text-muted">' + $('<div>').text(g.IdGuru).html() + '</div><strong>' + $('<div>').text(g.Nama).html() + '</strong>' + badgeIn + '</td>' +
                    '<td>' + $('<div>').text(g.NamaTpq).html() + '</td>' +
                    '<td class="small">' + $('<div>').text(g.KelurahanDesa).html() + ', ' + $('<div>').text(g.Kabupaten).html() + '</td>' +
                    '<td class="text-center">' + peranBadge + '</td>' +
                    '</tr>';
            });
            $('#candTableBody').html(html);
            $('#candCheckAll').prop('checked', false);
            $('#candSelectedInfo').text('0 dipilih dari ' + rows.length + ' kandidat');
        });
    }

    $('#btnOpenTambahGuru').on('click', function() {
        $('#modalTambahGuru').modal('show');
        loadGuruCandidates();
    });

    $('#candProvinsi, #candKabupaten, #candKelurahan, #candTpq, #candOnlyUnassigned, #candIncludeInactive').on('change', loadGuruCandidates);
    let candTimer = null;
    $('#candSearch').on('input', function() {
        clearTimeout(candTimer);
        candTimer = setTimeout(loadGuruCandidates, 280);
    });

    $('#candCheckAll').on('change', function() {
        $('.cand-check:not(:disabled)').prop('checked', $(this).is(':checked'));
        $('#candSelectedInfo').text($('.cand-check:checked').length + ' dipilih');
    });

    $(document).on('change', '.cand-check', function() {
        $('#candSelectedInfo').text($('.cand-check:checked').length + ' dipilih');
    });

    $('#btnSubmitTambahGuru').on('click', function() {
        const guruIds = [];
        $('.cand-check:checked').each(function() {
            guruIds.push($(this).val());
        });
        if (!guruIds.length) {
            Swal.fire('Pilih Guru', 'Centang minimal satu guru untuk ditambahkan.', 'warning');
            return;
        }
        $.post(BASE_URL + 'backend/insentif/add-peserta', {
            idList: ACTIVE_LIST_ID,
            guruIds: guruIds,
            defaultKategoriStatus: $('#candDefaultStatus').val(),
            defaultKategoriPeran: $('#candDefaultPeran').val()
        }).done(function(res) {
            if (res.success) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1300, showConfirmButton: false })
                    .then(() => location.reload());
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }).fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menambahkan guru.', 'error');
        });
    });

    // Kelola Kategori CRUD
    $('#formKategori').on('submit', function(e) {
        e.preventDefault();
        $.post(BASE_URL + 'backend/insentif/save-kategori', $(this).serialize())
            .done(function(res) {
                if (res.success) location.reload();
                else Swal.fire('Gagal', res.message, 'error');
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menyimpan kategori.', 'error');
            });
    });

    $(document).on('click', '.btn-edit-kategori', function() {
        const k = $(this).data('kat');
        $('#katId').val(k.id);
        $('#katNama').val(k.Nama);
        $('#katGrup').val(k.Grup);
        $('#katWarna').val(k.Warna);
        $('#katUrutan').val(k.Urutan);
        $('#btnCancelEditKategori').show();
    });

    $('#btnCancelEditKategori').on('click', function() {
        $('#formKategori')[0].reset();
        $('#katId').val('');
        $(this).hide();
    });

    $(document).on('click', '.btn-toggle-kategori', function() {
        $.post(BASE_URL + 'backend/insentif/toggle-kategori', { id: $(this).data('id') })
            .done(() => location.reload());
    });

    $(document).on('click', '.btn-delete-kategori', function() {
        const id = $(this).data('id');
        Swal.fire({
            icon: 'warning',
            title: 'Hapus Kategori?',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(BASE_URL + 'backend/insentif/delete-kategori', { id: id })
                .done(function(res) {
                    if (res.success) location.reload();
                    else Swal.fire('Gagal', res.message, 'error');
                })
                .fail(function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Tidak bisa menghapus kategori.', 'error');
                });
        });
    });

    // Master Berkas CRUD
    $('#formMasterBerkas').on('submit', function(e) {
        e.preventDefault();
        $.post(BASE_URL + 'backend/insentif/save-berkas-master', $(this).serialize())
            .done(function(res) {
                if (res.success) location.reload();
                else Swal.fire('Gagal', res.message, 'error');
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menyimpan master berkas.', 'error');
            });
    });

    $(document).on('click', '.btn-edit-bm', function() {
        const b = $(this).data('bm');
        $('#bmId').val(b.id);
        $('#bmNamaBerkas').val(b.NamaBerkas);
        $('#bmMapNamaBerkas').val(b.MapNamaBerkas);
        $('#bmMapDataBerkas').val(b.MapDataBerkas || '');
        $('#bmKeterangan').val(b.Keterangan || '');
        $('#bmUrutan').val(b.Urutan || 0);
        $('#btnCancelEditBm').show();
    });

    $('#btnCancelEditBm').on('click', function() {
        $('#formMasterBerkas')[0].reset();
        $('#bmId').val('');
        $(this).hide();
    });

    $(document).on('click', '.btn-toggle-bm', function() {
        $.post(BASE_URL + 'backend/insentif/toggle-berkas-master', { id: $(this).data('id') })
            .done(() => location.reload());
    });

    $(document).on('click', '.btn-delete-bm', function() {
        const id = $(this).data('id');
        Swal.fire({
            icon: 'warning',
            title: 'Hapus Master Berkas?',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(BASE_URL + 'backend/insentif/delete-berkas-master', { id: id })
                .done(function(res) {
                    if (res.success) location.reload();
                    else Swal.fire('Gagal', res.message, 'error');
                })
                .fail(function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Tidak bisa menghapus master berkas.', 'error');
                });
        });
    });

    // Print Bulk PDF / ZIP untuk List Aktif
    $('#btnSubmitPrintBulkList').on('click', function() {
        const fileTypes = [];
        $('input[name="bulkListFileTypes[]"]:checked').each(function() {
            fileTypes.push($(this).val());
        });
        if (!fileTypes.length) {
            Swal.fire('Pilih Dokumen', 'Silakan pilih minimal satu jenis dokumen untuk dicetak.', 'warning');
            return;
        }

        const params = new URLSearchParams();
        params.set('idList', String(ACTIVE_LIST_ID));
        params.set('fileTypes', fileTypes.join(','));
        if ($('#bulkListKatStatus').val()) params.set('idKategoriStatus', $('#bulkListKatStatus').val());
        if ($('#bulkListKatPeran').val()) params.set('idKategoriPeran', $('#bulkListKatPeran').val());
        if ($('#bulkListSuratPreset').val()) params.set('preset', $('#bulkListSuratPreset').val());
        if ($('#bulkListScaleMode').val()) params.set('scale', $('#bulkListScaleMode').val());
        if ($('#bulkListOnlyComplete').is(':checked')) params.set('onlyCompleteBerkas', '1');
        if ($('#bulkListSingleZip').is(':checked')) params.set('singleZip', '1');
        const tpqs = $('#bulkListFilterTpq').val() || [];
        tpqs.forEach((t) => params.append('filterTpq[]', t));

        Swal.fire({
            title: 'Memvalidasi...',
            html: 'Memeriksa peserta yang siap dicetak...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        fetch(BASE_URL + 'backend/guru/checkBulkInsentifData?' + params.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then((r) => r.json()).then((chk) => {
            if (!chk.success) {
                Swal.fire('Data Kosong', chk.message, 'warning');
                return;
            }
            $('#modalPrintBulkList').modal('hide');
            Swal.fire({
                title: 'Membuat File ZIP...',
                html: 'Sedang merender PDF untuk <strong>' + chk.count + '</strong> peserta, mohon tunggu...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            return fetch(BASE_URL + 'backend/guru/printBulkInsentif?' + params.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then((resp) => {
                const ct = resp.headers.get('content-type') || '';
                if (ct.includes('application/json')) {
                    return resp.json().then((d) => { throw new Error(d.message || 'Gagal memproses bulk PDF'); });
                }
                if (!resp.ok) {
                    throw new Error('HTTP ' + resp.status);
                }
                let filename = 'Peserta_Insentif_Bulk_' + Date.now() + '.zip';
                const disp = resp.headers.get('content-disposition') || '';
                const m = disp.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
                if (m && m[1]) filename = m[1].replace(/['"]/g, '');
                return resp.blob().then((blob) => ({ blob, filename }));
            }).then((res) => {
                const url = window.URL.createObjectURL(res.blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = res.filename;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'File ZIP berhasil diunduh.', timer: 2000, showConfirmButton: false });
            });
        }).catch((err) => {
            Swal.fire('Error', err.message || 'Gagal membuat bulk PDF.', 'error');
        });
    });

    // ==================== PENGATURAN DINAMIS SURAT & NOMOR ====================
    function applyPresetToLinks(presetId) {
        $('.btn-surat-dynamic').each(function() {
            const base = $(this).data('base-href');
            if (base) {
                $(this).attr('href', base + '?idList=' + ACTIVE_LIST_ID + '&preset=' + encodeURIComponent(presetId));
            }
        });
        if ($('#bulkListSuratPreset').length) {
            $('#bulkListSuratPreset').val(presetId);
        }
    }

    $('#selectActiveListSuratPreset').on('change', function() {
        const presetId = $(this).val();
        if (!ACTIVE_LIST_ID || !presetId) return;
        $.post(BASE_URL + 'backend/insentif/set-list-surat-preset', {
            idList: ACTIVE_LIST_ID,
            presetId: presetId
        }).done(function(res) {
            if (res.success) {
                applyPresetToLinks(presetId);
                if (typeof toastr !== 'undefined') {
                    toastr.success(res.message);
                }
            } else {
                Swal.fire('Gagal', res.message || 'Gagal mengubah profil surat.', 'error');
            }
        }).fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menyimpan pilihan profil surat.', 'error');
        });
    });

    function syncTahunUsulanModeInput() {
        const mode = $('#spTahunMode').val();
        if (mode === 'manual') {
            $('#spTahunManual').prop('readonly', false).focus();
            if ($('#spTahunManual').val().startsWith('{')) {
                $('#spTahunManual').val('<?= date('Y') ?>');
            }
        } else {
            $('#spTahunManual').val(mode).prop('readonly', true);
        }
    }

    function syncTanggalModeInput() {
        if ($('#spModeTanggal').val() === 'custom') {
            $('#wrapSpTanggalCustom').show();
        } else {
            $('#wrapSpTanggalCustom').hide();
        }
    }

    $('#spTahunMode').on('change', syncTahunUsulanModeInput);
    $('#spModeTanggal').on('change', syncTanggalModeInput);

    $('.btn-add-token').on('click', function() {
        const token = $(this).data('token');
        const inp   = $('#spNomorSurat');
        inp.val((inp.val() || '') + token).focus();
    });

    function fillSuratForm(p) {
        $('#spId').val(p.id || '');
        $('#spNamaPreset').val(p.nama_preset || '');
        $('#spNomorSurat').val(p.nomor_surat || '');
        $('#spPerihal').val(p.perihal || 'Rekomendasi Guru TPQ');

        const tu = String(p.tahun_usulan || '{TAHUN_LIST}');
        if (tu === '{TAHUN_LIST}' || tu === '{TAHUN_SEKARANG}' || tu === '{TAHUN_DEPAN}') {
            $('#spTahunMode').val(tu);
            $('#spTahunManual').val(tu).prop('readonly', true);
        } else {
            $('#spTahunMode').val('manual');
            $('#spTahunManual').val(tu).prop('readonly', false);
        }

        $('#spTujuanJabatan').val(p.tujuan_jabatan || '');
        $('#spTujuanCq').val(p.tujuan_cq || '');
        $('#spTujuanWilayah').val(p.tujuan_wilayah || '');
        $('#spTujuanTempat').val(p.tujuan_tempat || 'Tempat');
        $('#spProgramUsulan').val(p.program_usulan || '');
        $('#spInstansiKas').val(p.instansi_kas_daerah || '');
        $('#spTempatSurat').val(p.tempat_surat || 'Seri Kuala Lobam');
        $('#spModeTanggal').val(p.mode_tanggal === 'custom' ? 'custom' : 'auto');
        $('#spTanggalCustom').val(p.tanggal_custom || '<?= date('Y-m-d') ?>');
        $('#spJabatanTtd').val(p.jabatan_ttd || 'Ketua FKPQ');
        $('#spNamaTtd').val(p.nama_ttd || '');
        $('#spSetDefault').prop('checked', false);
        $('#spAssignList').prop('checked', ACTIVE_LIST_ID > 0);
        syncTanggalModeInput();
    }

    $('#btnNewSuratPreset').on('click', function() {
        fillSuratForm({
            id: '',
            nama_preset: '',
            nomor_surat: '015/FKPQ-SKL/{BULAN_ROMAWI}/{TAHUN}',
            perihal: 'Rekomendasi Guru TPQ',
            tahun_usulan: '{TAHUN_LIST}',
            tujuan_jabatan: 'Bupati Bintan',
            tujuan_cq: 'Bagian Kesejahteraan Rakyat (KESRA)',
            tujuan_wilayah: 'Kabupaten Bintan',
            tujuan_tempat: 'Tempat',
            program_usulan: 'Penerima Insentif Guru Ngaji Kabupaten Bintan',
            instansi_kas_daerah: 'Pemerintah Kabupaten Bintan melalui rekening kas daerah Kabupaten Bintan',
            tempat_surat: 'Seri Kuala Lobam',
            mode_tanggal: 'auto',
            tanggal_custom: '<?= date('Y-m-d') ?>',
            jabatan_ttd: 'Ketua FKPQ',
            nama_ttd: ''
        });
        $('#spNamaPreset').focus();
    });

    $('#btnTplSuratKab').on('click', function() {
        const curId = $('#spId').val();
        fillSuratForm({
            id: curId,
            nama_preset: $('#spNamaPreset').val() || 'Insentif Kabupaten Bintan',
            nomor_surat: '013/FKPQ-SKL/{BULAN_ROMAWI}/{TAHUN}',
            perihal: 'Rekomendasi Guru TPQ',
            tahun_usulan: '{TAHUN_LIST}',
            tujuan_jabatan: 'Bupati Bintan',
            tujuan_cq: 'Bagian Kesejahteraan Rakyat (KESRA)',
            tujuan_wilayah: 'Kabupaten Bintan',
            tujuan_tempat: 'Tempat',
            program_usulan: 'Penerima Insentif Guru Ngaji Kabupaten Bintan',
            instansi_kas_daerah: 'Pemerintah Kabupaten Bintan melalui rekening kas daerah Kabupaten Bintan',
            tempat_surat: 'Seri Kuala Lobam',
            mode_tanggal: 'auto',
            jabatan_ttd: 'Ketua FKPQ',
            nama_ttd: ''
        });
    });

    $('#btnTplSuratProv').on('click', function() {
        const curId = $('#spId').val();
        fillSuratForm({
            id: curId,
            nama_preset: $('#spNamaPreset').val() || 'Insentif Provinsi Kepulauan Riau',
            nomor_surat: '014/FKPQ-SKL/{BULAN_ROMAWI}/{TAHUN}',
            perihal: 'Rekomendasi Guru TPQ',
            tahun_usulan: '{TAHUN_LIST}',
            tujuan_jabatan: 'Gubernur Kepulauan Riau',
            tujuan_cq: 'Biro Kesejahteraan Rakyat (KESRA)',
            tujuan_wilayah: 'Provinsi Kepulauan Riau',
            tujuan_tempat: 'Tempat',
            program_usulan: 'Penerima Insentif Guru Ngaji Provinsi Kepulauan Riau',
            instansi_kas_daerah: 'Pemerintah Provinsi Kepulauan Riau melalui rekening kas daerah Provinsi Kepulauan Riau',
            tempat_surat: 'Seri Kuala Lobam',
            mode_tanggal: 'auto',
            jabatan_ttd: 'Ketua FKPQ',
            nama_ttd: ''
        });
    });

    $(document).on('click', '.btn-edit-surat-preset', function() {
        fillSuratForm($(this).data('preset') || {});
    });

    $(document).on('click', '.btn-default-surat-preset', function() {
        $.post(BASE_URL + 'backend/insentif/set-default-surat-preset', { id: $(this).data('id') })
            .done(function(res) {
                if (res.success) location.reload();
                else Swal.fire('Gagal', res.message, 'error');
            });
    });

    $(document).on('click', '.btn-delete-surat-preset', function() {
        const id = $(this).data('id');
        Swal.fire({
            icon: 'warning',
            title: 'Hapus Profil Surat?',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(BASE_URL + 'backend/insentif/delete-surat-preset', { id: id })
                .done(function(res) {
                    if (res.success) location.reload();
                    else Swal.fire('Gagal', res.message, 'error');
                })
                .fail(function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Tidak dapat menghapus profil surat.', 'error');
                });
        });
    });

    $('#formSuratPreset').on('submit', function(e) {
        e.preventDefault();
        $.post(BASE_URL + 'backend/insentif/save-surat-preset', $(this).serialize())
            .done(function(res) {
                if (res.success) {
                    Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 1200, showConfirmButton: false })
                        .then(() => location.reload());
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menyimpan profil surat.', 'error');
            });
    });

    $('#btnPreviewSuratRekom').on('click', function() {
        const idGuru = $(this).data('sample-guru');
        if (!idGuru) {
            Swal.fire('Belum Ada Peserta', 'Tambahkan minimal 1 peserta ke list untuk pratinjau surat.', 'info');
            return;
        }
        const presetId = $('#spId').val() || ($('#selectActiveListSuratPreset').val() || '');
        const url = BASE_URL + 'backend/guru/printSuratRekomendasi/' + idGuru + '?idList=' + ACTIVE_LIST_ID + (presetId ? ('&preset=' + encodeURIComponent(presetId)) : '');
        window.open(url, '_blank');
    });

    // =========================================================================
    // SETTING PROFIL EXPORT EXCEL DINAMIS
    // =========================================================================
    const EXCEL_CONFIG = <?= json_encode($excelConfig ?? ['default_preset_id' => '', 'presets' => []], JSON_UNESCAPED_UNICODE) ?>;
    const EXCEL_AVAILABLE_COLS = <?= json_encode($excelAvailableColumns ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const EXCEL_COMBINE_SEPS = <?= json_encode($excelCombineSeps ?? [', ' => 'Koma (, )'], JSON_UNESCAPED_UNICODE) ?>;

    function createCombineChip(key) {
        const meta = EXCEL_AVAILABLE_COLS[key];
        const label = meta ? meta.default_label : key;
        return $('<span class="badge badge-info mr-1 mb-1 excel-combine-chip" style="font-size:11px;font-weight:normal;">')
            .attr('data-combine-key', key)
            .text('+ ' + label + ' ')
            .append($('<a href="#" class="text-white ml-1 btn-remove-combine-chip" title="Hapus">&times;</a>'));
    }

    function buildExcelColumnRows(selectedCols) {
        const tbody = $('#excelColumnsBuilderBody');
        if (!tbody.length) return;
        tbody.empty();

        const selectedMap = {};
        const orderedKeys = [];
        (selectedCols || []).forEach(function(col) {
            if (col && col.key && EXCEL_AVAILABLE_COLS[col.key] && !selectedMap[col.key]) {
                selectedMap[col.key] = {
                    label: col.label || EXCEL_AVAILABLE_COLS[col.key].default_label,
                    combine_keys: Array.isArray(col.combine_keys) ? col.combine_keys : [],
                    combine_sep: col.combine_sep || ', '
                };
                orderedKeys.push(col.key);
            }
        });
        Object.keys(EXCEL_AVAILABLE_COLS).forEach(function(k) {
            if (!selectedMap[k]) {
                orderedKeys.push(k);
            }
        });

        orderedKeys.forEach(function(key) {
            const meta = EXCEL_AVAILABLE_COLS[key];
            const isChecked = Object.prototype.hasOwnProperty.call(selectedMap, key);
            const colCfg = isChecked ? selectedMap[key] : { label: meta.default_label, combine_keys: [], combine_sep: ', ' };
            const tr = $('<tr>').attr('data-col-key', key);

            tr.append($('<td class="text-center">').append(
                $('<input type="checkbox" class="excel-col-check">').prop('checked', isChecked)
            ));
            tr.append($('<td>').html(
                '<span class="font-weight-bold small">' + $('<div>').text(meta.default_label).html() + '</span>' +
                '<div class="text-muted" style="font-size:11px;">' + $('<div>').text(meta.description || '').html() + '</div>'
            ));
            tr.append($('<td>').append(
                $('<input type="text" class="form-control form-control-sm excel-col-label">').val(colCfg.label)
            ));

            const combineTd = $('<td>');
            if (key === 'berkas_matrix') {
                combineTd.html('<span class="text-muted small font-italic">Matriks otomatis</span>');
            } else {
                const chipList = $('<div class="excel-combine-list mb-1">');
                (colCfg.combine_keys || []).forEach(function(ck) {
                    if (ck !== key && EXCEL_AVAILABLE_COLS[ck]) {
                        chipList.append(createCombineChip(ck));
                    }
                });

                const addSelect = $('<select class="form-control form-control-sm excel-combine-add" style="font-size:11px;height:26px;padding:2px 4px;">')
                    .append('<option value="">+ Gabung field...</option>');
                Object.keys(EXCEL_AVAILABLE_COLS).forEach(function(ck) {
                    if (ck !== key && ck !== 'berkas_matrix') {
                        addSelect.append($('<option>').val(ck).text(EXCEL_AVAILABLE_COLS[ck].default_label));
                    }
                });

                const sepSelect = $('<select class="form-control form-control-sm excel-combine-sep" style="font-size:11px;height:26px;padding:2px 4px;max-width:115px;" title="Pemisah antar field">');
                Object.keys(EXCEL_COMBINE_SEPS).forEach(function(sk) {
                    sepSelect.append($('<option>').val(sk).text(EXCEL_COMBINE_SEPS[sk]));
                });
                sepSelect.val(colCfg.combine_sep || ', ');

                const ctrlWrap = $('<div class="d-flex" style="gap:4px;">').append(addSelect).append(sepSelect);
                combineTd.append(chipList).append(ctrlWrap);
            }
            tr.append(combineTd);

            tr.append($('<td class="text-center text-nowrap">').html(
                '<button type="button" class="btn btn-xs btn-outline-secondary btn-excel-col-up" title="Naikkan urutan"><i class="fas fa-arrow-up"></i></button> ' +
                '<button type="button" class="btn btn-xs btn-outline-secondary btn-excel-col-down" title="Turunkan urutan"><i class="fas fa-arrow-down"></i></button>'
            ));
            tbody.append(tr);
        });
    }

    function loadExcelPresetToForm(preset) {
        if (!preset) return;
        $('#epId').val(preset.id || '');
        $('#epName').val(preset.name || '');
        $('#epDateFormat').val(preset.date_format || 'd F Y');
        $('#epRowHeight').val(preset.row_height_px || 30);
        $('#epShowHeaderTitle').prop('checked', preset.show_header_title !== false);
        $('#epFormTitle').text(preset.id ? ('Edit Profil: ' + preset.name) : 'Buat Profil Export Excel Baru');
        buildExcelColumnRows(preset.columns || []);
    }

    if ($('#excelColumnsBuilderBody').length) {
        const initExcelId = $('#selectActiveListExcelPreset').val() || EXCEL_CONFIG.default_preset_id;
        const initExcelPreset = (EXCEL_CONFIG.presets && EXCEL_CONFIG.presets[initExcelId])
            ? EXCEL_CONFIG.presets[initExcelId]
            : Object.values(EXCEL_CONFIG.presets || {})[0];
        if (initExcelPreset) {
            loadExcelPresetToForm(initExcelPreset);
        }
    }

    $('#selectActiveListExcelPreset').on('change', function() {
        syncExportLinks();
        const presetId = $(this).val();
        if (!ACTIVE_LIST_ID || !presetId) return;
        $.post(BASE_URL + 'backend/insentif/set-list-excel-preset', {
            id_list: ACTIVE_LIST_ID,
            preset_id: presetId
        }).done(function(res) {
            if (res.success) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, timer: 1400, showConfirmButton: false });
            }
        });
    });

    $(document).on('click', '.btn-excel-col-up', function() {
        const row = $(this).closest('tr');
        const prev = row.prev('tr');
        if (prev.length) row.insertBefore(prev);
    });

    $(document).on('click', '.btn-excel-col-down', function() {
        const row = $(this).closest('tr');
        const next = row.next('tr');
        if (next.length) row.insertAfter(next);
    });

    $('#btnExcelColSelectAll').on('click', function() {
        $('#excelColumnsBuilderBody .excel-col-check').prop('checked', true);
    });

    $('#btnExcelColClearAll').on('click', function() {
        $('#excelColumnsBuilderBody .excel-col-check').prop('checked', false);
    });

    $(document).on('change', '.excel-combine-add', function() {
        const keyToAdd = $(this).val();
        if (!keyToAdd) return;
        const list = $(this).closest('td').find('.excel-combine-list');
        if (list.find('.excel-combine-chip[data-combine-key="' + keyToAdd + '"]').length === 0) {
            list.append(createCombineChip(keyToAdd));
        }
        $(this).val('');
    });

    $(document).on('click', '.btn-remove-combine-chip', function(e) {
        e.preventDefault();
        $(this).closest('.excel-combine-chip').remove();
    });

    $('#btnExcelNewPreset').on('click', function() {
        $('#epId').val('');
        $('#epName').val('');
        $('#epDateFormat').val('d-m-Y');
        $('#epRowHeight').val(32);
        $('#epShowHeaderTitle').prop('checked', true);
        $('#epSetDefault').prop('checked', false);
        $('#epFormTitle').text('Buat Profil Export Excel Baru');
        buildExcelColumnRows([
            { key: 'no_urut', label: 'No Urut' },
            { key: 'nama', label: 'Nama' },
            { key: 'no_rek_bpr', label: 'No Rekening BPR' },
            { key: 'alamat_lengkap', label: 'Alamat' },
            { key: 'nama_tpq', label: 'Sekolah Tempat Bertugas (Nama TPQ)' },
            { key: 'tmt_mengajar', label: 'TMT Mengajar' },
            { key: 'nik', label: 'No NIK' },
            { key: 'no_hp', label: 'No HP' },
            { key: 'tanda_tangan', label: 'Tanda Tangan' }
        ]);
    });

    $(document).on('click', '.btn-edit-excel-preset', function() {
        const id = $(this).data('id');
        if (EXCEL_CONFIG.presets && EXCEL_CONFIG.presets[id]) {
            loadExcelPresetToForm(EXCEL_CONFIG.presets[id]);
        }
    });

    $(document).on('click', '.btn-default-excel-preset', function() {
        const id = $(this).data('id');
        $.post(BASE_URL + 'backend/insentif/set-default-excel-preset', { id: id })
            .done(function(res) {
                if (res.success) location.reload();
                else Swal.fire('Gagal', res.message, 'error');
            });
    });

    $(document).on('click', '.btn-delete-excel-preset', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Hapus Profil Export Excel?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post(BASE_URL + 'backend/insentif/delete-excel-preset', { id: id })
                .done(function(res) {
                    if (res.success) location.reload();
                    else Swal.fire('Gagal', res.message, 'error');
                })
                .fail(function(xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Tidak dapat menghapus profil.', 'error');
                });
        });
    });

    function collectExcelFormPayload() {
        const cols = [];
        $('#excelColumnsBuilderBody tr').each(function() {
            const tr = $(this);
            if (tr.find('.excel-col-check').is(':checked')) {
                const combineKeys = [];
                tr.find('.excel-combine-chip').each(function() {
                    const ck = $(this).attr('data-combine-key');
                    if (ck) combineKeys.push(ck);
                });
                cols.push({
                    key: tr.attr('data-col-key'),
                    label: $.trim(tr.find('.excel-col-label').val()),
                    combine_keys: combineKeys,
                    combine_sep: tr.find('.excel-combine-sep').val() || ', '
                });
            }
        });
        return {
            id: $('#epId').val(),
            name: $('#epName').val(),
            date_format: $('#epDateFormat').val() || 'd F Y',
            row_height_px: $('#epRowHeight').val(),
            show_header_title: $('#epShowHeaderTitle').is(':checked') ? 1 : 0,
            set_as_default: $('#epSetDefault').is(':checked') ? 1 : 0,
            columns: cols
        };
    }

    function loadExcelInlinePreview() {
        if (!ACTIVE_LIST_ID) {
            Swal.fire('Belum Ada List', 'Pilih salah satu list insentif terlebih dahulu untuk preview.', 'info');
            return;
        }
        const payload = collectExcelFormPayload();
        if (!payload.columns.length) {
            Swal.fire('Belum Ada Kolom', 'Pilih minimal 1 kolom untuk ditampilkan pada preview.', 'warning');
            return;
        }
        payload.id_list = ACTIVE_LIST_ID;

        $('#excelPreviewWrapper').show();
        $('#excelPreviewContainer').html('<div class="text-center py-3 text-muted small"><i class="fas fa-spinner fa-spin"></i> Memuat preview tabel...</div>');

        $.ajax({
            url: BASE_URL + 'backend/insentif/preview-excel',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(payload)
        }).done(function(res) {
            if (res.success) {
                $('#excelPreviewContainer').html(res.html);
                $('#excelPreviewMeta').text('(Menampilkan ' + res.preview_rows + ' dari ' + res.total_rows + ' peserta)');
            } else {
                $('#excelPreviewContainer').html('<div class="alert alert-warning mb-0 py-2 small">' + $('<div>').text(res.message || 'Gagal memuat preview.').html() + '</div>');
            }
        }).fail(function(xhr) {
            $('#excelPreviewContainer').html('<div class="alert alert-danger mb-0 py-2 small">' + $('<div>').text(xhr.responseJSON?.message || 'Gagal memuat preview tabel.').html() + '</div>');
        });
    }

    $('#btnPreviewExcelInline').on('click', function() {
        loadExcelInlinePreview();
    });

    $('#btnCloseExcelPreview').on('click', function() {
        $('#excelPreviewWrapper').hide();
    });

    $('#formExcelPreset').on('submit', function(e) {
        e.preventDefault();
        const payload = collectExcelFormPayload();
        if (payload.columns.length === 0) {
            Swal.fire('Belum Ada Kolom', 'Pilih minimal 1 kolom untuk profil export Excel.', 'warning');
            return;
        }

        $.ajax({
            url: BASE_URL + 'backend/insentif/save-excel-preset',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(payload)
        }).done(function(res) {
            if (res.success) {
                Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 1200, showConfirmButton: false })
                    .then(() => location.reload());
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }).fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menyimpan profil export Excel.', 'error');
        });
    });

    $('#btnTestExcelExport').on('click', function() {
        if (!ACTIVE_LIST_ID) {
            Swal.fire('Belum Ada List', 'Pilih salah satu list insentif terlebih dahulu.', 'info');
            return;
        }
        const presetId = $('#epId').val() || ($('#selectActiveListExcelPreset').val() || '');
        const url = BASE_URL + 'backend/insentif/export-excel/' + ACTIVE_LIST_ID + (presetId ? ('?preset=' + encodeURIComponent(presetId)) : '');
        window.open(url, '_blank');
    });

    // =========================================================================
    // SUB-TAB 4: CAKUPAN GURU (LINTAS LIST BERDASARKAN TAHUN PENGAJUAN)
    // =========================================================================
    const COV_STORAGE_KEY = 'tpqsmart_insentif_coverage_prefs_v1';
    const COV_STATUS_OPTIONS = <?= json_encode(array_values($kategoriStatusActive ?? []), JSON_UNESCAPED_UNICODE) ?>;
    let covDT = null;
    let covLoadedOnce = false;
    let covActiveCardFilter = 'all';
    let covAllRows = [];
    let covListsInYear = [];

    function escCov(str) {
        return $('<div>').text(String(str ?? '')).html();
    }

    function saveCovPrefs() {
        try {
            localStorage.setItem(COV_STORAGE_KEY, JSON.stringify({
                tahun: $('#covFilterTahun').val() || '',
                kabupaten: $('#covFilterKabupaten').val() || '',
                tpq: $('#covFilterTpq').val() || '',
                statusGuru: $('#covFilterStatusGuru').val() ?? '1',
                cardFilter: covActiveCardFilter
            }));
        } catch (e) {}
    }

    function restoreCovPrefs() {
        try {
            const raw = localStorage.getItem(COV_STORAGE_KEY);
            if (!raw) return;
            const p = JSON.parse(raw);
            if (!p || typeof p !== 'object') return;
            if (p.tahun !== undefined && $('#covFilterTahun option[value="' + p.tahun + '"]').length) {
                $('#covFilterTahun').val(p.tahun);
            }
            if (p.kabupaten !== undefined && $('#covFilterKabupaten option[value="' + p.kabupaten + '"]').length) {
                $('#covFilterKabupaten').val(p.kabupaten);
            }
            if (p.tpq !== undefined && $('#covFilterTpq option[value="' + p.tpq + '"]').length) {
                $('#covFilterTpq').val(p.tpq);
            }
            if (p.statusGuru !== undefined && $('#covFilterStatusGuru option[value="' + p.statusGuru + '"]').length) {
                $('#covFilterStatusGuru').val(p.statusGuru);
            }
            if (p.cardFilter) {
                covActiveCardFilter = p.cardFilter;
            }
        } catch (e) {}
    }

    function updateCovCardHighlight() {
        $('.cov-card-filter').removeClass('bg-light shadow').css('border-width', '1px');
        $('.cov-card-filter[data-cov-filter="' + covActiveCardFilter + '"]')
            .addClass('bg-light shadow')
            .css('border-width', '2px');
    }

    function updateCovBulkBar() {
        const checked = $('.cov-row-check:checked');
        const cnt = checked.length;
        $('#covBulkCount').text(cnt);
        $('#covBulkBar').toggle(cnt > 0);
    }

    function filterCovRowsByCard(rows) {
        if (covActiveCardFilter === 'in_active') return rows.filter(r => r.inActiveList);
        if (covActiveCardFilter === 'in_other') return rows.filter(r => r.isOtherOnly);
        if (covActiveCardFilter === 'unregistered') return rows.filter(r => r.isUnregistered);
        if (covActiveCardFilter === 'pns_perhatian') return rows.filter(r => r.isPnsPerhatian);
        if (covActiveCardFilter === 'status_kosong') return rows.filter(r => r.isStatusKosong);
        return rows;
    }

    function renderCoverageTable() {
        if (!$('#tabelCakupanGuru').length) return;
        const filtered = filterCovRowsByCard(covAllRows);

        if (covDT) {
            covDT.destroy();
            covDT = null;
        }
        $('#covCheckAll').prop('checked', false);

        let tbodyHtml = '';
        filtered.forEach(function(r, idx) {
            let statusOptsHtml = '<option value="">-- Belum Diatur --</option>';
            (COV_STATUS_OPTIONS || []).forEach(function(opt) {
                const sel = (r.statusPegId !== null && String(r.statusPegId) === String(opt.id)) ? ' selected' : '';
                statusOptsHtml += '<option value="' + escCov(opt.id) + '"' + sel + '>' + escCov(opt.Nama) + '</option>';
            });
            const borderCls = r.isPnsPerhatian
                ? 'border-warning text-dark'
                : (r.statusPegNama ? ('border-' + escCov(r.statusPegWarna || 'secondary')) : 'text-muted');
            const statusPegHtml = '<select class="form-control form-control-sm select-cov-status-peg ' + borderCls + '"'
                + ' data-id-guru="' + escCov(r.IdGuru) + '"'
                + ' style="min-width:130px;font-size:12px;">'
                + statusOptsHtml
                + '</select>';

            let posHtml = '';
            if (r.memberships && r.memberships.length > 0) {
                r.memberships.forEach(function(m) {
                    const isThis = (ACTIVE_LIST_ID > 0 && m.idList === ACTIVE_LIST_ID);
                    const peranTxt = m.peranNama ? (m.peranNama + ' &bull; ') : '';
                    posHtml += '<span class="badge badge-' + escCov(m.peranWarna || 'info') + ' mr-1 mb-1" style="font-weight:normal;">'
                        + (isThis ? '<i class="fas fa-check-circle mr-1"></i>' : '')
                        + peranTxt + escCov(m.namaList)
                        + '</span>';
                });
            } else {
                posHtml = '<span class="text-muted small font-italic">&mdash; Belum masuk list &mdash;</span>';
            }

            let infoHtml = '';
            if (r.inActiveList) {
                infoHtml += '<span class="badge badge-success d-inline-block mb-1"><i class="fas fa-check"></i> Di list ini</span> ';
            } else if (r.isOtherOnly) {
                infoHtml += '<span class="badge badge-info d-inline-block mb-1"><i class="fas fa-info-circle"></i> Ada di list lain</span> ';
            } else {
                infoHtml += '<span class="badge badge-primary d-inline-block mb-1"><i class="fas fa-plus-circle"></i> Belum terdaftar</span> ';
            }
            if (r.isPnsPerhatian) {
                infoHtml += '<span class="badge badge-warning d-inline-block mb-1" title="Umumnya tidak diajukan (keputusan tetap di Admin)"><i class="fas fa-exclamation-triangle"></i> Perhatian: PNS/P3K</span> ';
            }
            if (r.isStatusKosong) {
                infoHtml += '<span class="badge badge-light border text-secondary d-inline-block mb-1">Status kosong</span>';
            }

            // Status kelengkapan berkas yang sudah tersedia
            const availBerkas = Array.isArray(r.berkasTersedia) ? r.berkasTersedia : [];
            const missBerkas  = Array.isArray(r.berkasBelum) ? r.berkasBelum : [];
            if (availBerkas.length > 0 || missBerkas.length > 0) {
                const missTitle = missBerkas.length > 0 ? ('Belum ada: ' + missBerkas.join(', ')) : 'Semua berkas master sudah tersedia';
                infoHtml += '<div class="mt-1" title="' + escCov(missTitle) + '">';
                if (availBerkas.length > 0) {
                    availBerkas.forEach(function(bLbl) {
                        infoHtml += '<span class="badge badge-light border border-success text-success mr-1 mb-1" style="font-size:10px;font-weight:600;"><i class="fas fa-check mr-1"></i>' + escCov(bLbl) + '</span>';
                    });
                } else {
                    infoHtml += '<span class="badge badge-light border border-danger text-danger mb-1" style="font-size:10px;"><i class="fas fa-times mr-1"></i>Belum ada berkas</span>';
                }
                infoHtml += '</div>';
            }

            const existingListIds = (r.memberships || []).map(m => m.idList);
            let menuItems = '';
            (covListsInYear || []).forEach(function(lst) {
                const alreadyIn = existingListIds.indexOf(lst.id) !== -1;
                menuItems += '<button type="button" class="dropdown-item small btn-cov-add-single"'
                    + ' data-id-guru="' + escCov(r.IdGuru) + '"'
                    + ' data-nama="' + escCov(r.Nama) + '"'
                    + ' data-is-pns="' + (r.isPnsPerhatian ? '1' : '0') + '"'
                    + ' data-id-list="' + lst.id + '"'
                    + ' data-nama-list="' + escCov(lst.NamaList) + '"'
                    + (alreadyIn ? ' disabled' : '') + '>'
                    + (alreadyIn ? '<i class="fas fa-check text-success mr-1"></i>' : '<i class="fas fa-plus text-primary mr-1"></i>')
                    + escCov(lst.NamaList)
                    + (alreadyIn ? ' <small class="text-muted">(Sudah ada)</small>' : '')
                    + '</button>';
            });

            const aksiHtml = menuItems
                ? '<div class="btn-group btn-group-xs">'
                  + '<button type="button" class="btn btn-xs btn-outline-success dropdown-toggle" data-toggle="dropdown">'
                  + '<i class="fas fa-user-plus"></i> Masukkan ke'
                  + '</button>'
                  + '<div class="dropdown-menu dropdown-menu-right shadow-sm">' + menuItems + '</div>'
                  + '</div>'
                : '<span class="text-muted small">-</span>';

            const statusSortVal = r.statusPegNama ? ('1_' + r.statusPegNama) : '2_Belum Diatur';

            tbodyHtml += '<tr>'
                + '<td class="text-center align-middle"><input type="checkbox" class="cov-row-check" value="' + escCov(r.IdGuru) + '" data-is-pns="' + (r.isPnsPerhatian ? '1' : '0') + '"></td>'
                + '<td class="text-center align-middle">' + (idx + 1) + '</td>'
                + '<td class="align-middle" data-order="' + escCov(r.Nama) + '">'
                +   '<div class="small text-muted">' + escCov(r.IdGuru) + (r.StatusGuru !== '1' ? ' <span class="badge badge-secondary">Non-Aktif</span>' : '') + '</div>'
                +   '<strong>' + escCov(r.Nama) + '</strong>'
                +   '<div class="small text-secondary"><i class="fas fa-mosque mr-1"></i>' + escCov(r.NamaTpq) + ' <span class="text-muted">(' + escCov(r.KelurahanTpq) + ')</span></div>'
                +   (r.JenisLama ? '<div class="small text-muted">Catatan lama: <span class="badge badge-light border">' + escCov(r.JenisLama) + '</span></div>' : '')
                + '</td>'
                + '<td class="text-center align-middle" data-order="' + escCov(statusSortVal) + '" data-search="' + escCov(r.statusPegNama || 'Belum Diatur') + '">' + statusPegHtml + '</td>'
                + '<td class="align-middle">' + posHtml + '</td>'
                + '<td class="align-middle"><div class="d-flex flex-wrap align-items-center" style="gap:3px;">' + infoHtml + '</div></td>'
                + '<td class="text-center align-middle">' + aksiHtml + '</td>'
                + '</tr>';
        });

        $('#tabelCakupanGuru tbody').html(tbodyHtml);

        covDT = $('#tabelCakupanGuru').DataTable({
            responsive: false,
            autoWidth: false,
            scrollX: false,
            pageLength: 25,
            stateSave: true,
            stateDuration: 0,
            order: [[1, 'asc']],
            columnDefs: [{ orderable: false, targets: [0, -1] }],
            language: {
                search: 'Cari guru / TPQ / list:',
                lengthMenu: 'Tampilkan _MENU_ guru',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ guru',
                zeroRecords: 'Tidak ada guru pada filter ini'
            }
        });

        initCovColumnResizer();
        updateCovCardHighlight();
        updateCovBulkBar();
    }

    const COV_WIDTHS_KEY = 'tpqsmart_cov_col_widths_v2';

    function applyCovSavedWidths($table) {
        try {
            const raw = localStorage.getItem(COV_WIDTHS_KEY);
            if (!raw) return;
            const widths = JSON.parse(raw);
            if (!Array.isArray(widths) || widths.length === 0) return;
            $table.find('thead th').each(function(idx) {
                if (widths[idx] && widths[idx] > 0) {
                    $(this).css('width', widths[idx] + '%');
                }
            });
        } catch (e) {}
    }

    function initCovColumnResizer() {
        const $table = $('#tabelCakupanGuru');
        if (!$table.length) return;
        const $headThs = $table.find('thead th');

        applyCovSavedWidths($table);

        $headThs.each(function(colIdx) {
            const $th = $(this);
            $th.find('.cov-col-resizer').remove();
            const $handle = $('<div class="cov-col-resizer" title="Geser untuk ubah lebar kolom"></div>');
            $th.append($handle);

            $handle.on('mousedown', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const startX = e.pageX;
                const tableW = $table.outerWidth() || 1000;
                const startW = $th.outerWidth();
                const $nextTh = $th.next('th');
                const startNextW = $nextTh.length ? $nextTh.outerWidth() : 0;
                $handle.addClass('resizing');

                $(document).on('mousemove.covResize', function(ev) {
                    const delta = ev.pageX - startX;
                    const newW = Math.max(32, startW + delta);
                    if ($nextTh.length) {
                        const newNextW = Math.max(40, startNextW - delta);
                        const pctCur  = (newW / tableW) * 100;
                        const pctNext = (newNextW / tableW) * 100;
                        $th.css('width', pctCur.toFixed(2) + '%');
                        $nextTh.css('width', pctNext.toFixed(2) + '%');
                    } else {
                        $th.css('width', ((newW / tableW) * 100).toFixed(2) + '%');
                    }
                });

                $(document).on('mouseup.covResize', function() {
                    $(document).off('.covResize');
                    $handle.removeClass('resizing');
                    try {
                        const curTableW = $table.outerWidth() || 1000;
                        const widths = [];
                        $headThs.each(function() {
                            widths.push(Number((($(this).outerWidth() / curTableW) * 100).toFixed(2)));
                        });
                        localStorage.setItem(COV_WIDTHS_KEY, JSON.stringify(widths));
                    } catch (err) {}
                });
            });
        });

        $table.off('draw.dt.covWidth').on('draw.dt.covWidth', function() {
            applyCovSavedWidths($table);
        });
    }

    function loadCoverageData() {
        if (!$('#tabCakupanGuru').length) return;
        const $btn = $('#btnRefreshCoverage');
        $btn.prop('disabled', true).find('i').addClass('fa-spin');

        $.get(BASE_URL + 'backend/insentif/coverage', {
            tahun: $('#covFilterTahun').val() || '',
            active_list: ACTIVE_LIST_ID,
            kabupaten: $('#covFilterKabupaten').val() || '',
            tpq: $('#covFilterTpq').val() || '',
            status_guru: $('#covFilterStatusGuru').val() ?? '1'
        }).done(function(res) {
            if (!res.success || !res.data) return;
            const d = res.data;
            covAllRows = d.rows || [];
            covListsInYear = d.listsInYear || [];

            const s = d.summary || {};
            $('#covCntTotal').text(s.totalGuru ?? 0);
            $('#covCntActive').text(s.inActiveListCount ?? 0);
            $('#covCntOther').text(s.inOtherListOnlyCount ?? 0);
            $('#covCntUnreg').text(s.unregisteredCount ?? 0);
            $('#covCntPns').text(s.pnsPerhatianCount ?? 0);
            $('#covCntKosong').text(s.statusKosongCount ?? 0);

            // Sinkronkan opsi target list di bar aksi massal
            if (covListsInYear.length > 0) {
                const curTarget = $('#covBulkTargetList').val();
                const $sel = $('#covBulkTargetList').empty();
                covListsInYear.forEach(function(l) {
                    $sel.append($('<option>').val(l.id).text('List: ' + l.NamaList));
                });
                if (curTarget && $sel.find('option[value="' + curTarget + '"]').length) {
                    $sel.val(curTarget);
                } else if (ACTIVE_LIST_ID && $sel.find('option[value="' + ACTIVE_LIST_ID + '"]').length) {
                    $sel.val(ACTIVE_LIST_ID);
                }
            }

            covLoadedOnce = true;
            renderCoverageTable();
        }).always(function() {
            $btn.prop('disabled', false).find('i').removeClass('fa-spin');
        });
    }

    function submitAddGuruFromCoverage(idList, guruIds, statusId, peranId, pnsCount, targetListName) {
        const doPost = function() {
            $.post(BASE_URL + 'backend/insentif/add-peserta', {
                idList: idList,
                guruIds: guruIds,
                defaultKategoriStatus: statusId || 0,
                defaultKategoriPeran: peranId || 0
            }).done(function(res) {
                if (res.success) {
                    if (typeof toastr !== 'undefined') {
                        toastr.success(res.message || 'Guru berhasil dimasukkan ke list.');
                    } else {
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, timer: 1600, showConfirmButton: false });
                    }
                    loadCoverageData();
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal memasukkan guru ke list.', 'error');
                }
            }).fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menghubungi server.', 'error');
            });
        };

        if (pnsCount > 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Perhatian: Status PNS/P3K',
                html: 'Terdapat <strong>' + pnsCount + ' guru</strong> berstatus <strong>PNS/P3K</strong> (umumnya tidak diajukan insentif).<br>Tetap masukkan ke <strong>' + escCov(targetListName) + '</strong>?',
                showCancelButton: true,
                confirmButtonText: 'Ya, Tetap Masukkan',
                cancelButtonText: 'Batal'
            }).then(function(r) {
                if (r.isConfirmed) doPost();
            });
        } else {
            doPost();
        }
    }

    if ($('#tabCakupanGuru').length) {
        restoreCovPrefs();
        if ($('#tabCakupanGuru').hasClass('active')) {
            loadCoverageData();
        }
        $('#navTabCakupanGuru').on('shown.bs.tab', function() {
            if (!covLoadedOnce) {
                loadCoverageData();
            }
        });
    }

    $('#covFilterTahun, #covFilterKabupaten, #covFilterTpq, #covFilterStatusGuru').on('change', function() {
        saveCovPrefs();
        loadCoverageData();
    });

    $('#btnRefreshCoverage').on('click', function() {
        loadCoverageData();
    });

    $(document).on('click', '.cov-card-filter', function() {
        covActiveCardFilter = String($(this).data('cov-filter') || 'all');
        saveCovPrefs();
        renderCoverageTable();
    });

    $(document).on('change', '#covCheckAll', function() {
        $('.cov-row-check').prop('checked', $(this).is(':checked'));
        updateCovBulkBar();
    });

    $(document).on('change', '.cov-row-check', function() {
        updateCovBulkBar();
    });

    $(document).on('focus', '.select-cov-status-peg', function() {
        $(this).data('prev-val', $(this).val());
    });

    $(document).on('change', '.select-cov-status-peg', function() {
        const $sel = $(this);
        const idGuru = String($sel.attr('data-id-guru') || '');
        const statusId = $sel.val() || '';
        const prevVal = $sel.data('prev-val') || '';
        if (!idGuru) return;

        $sel.prop('disabled', true);
        $.post(BASE_URL + 'backend/insentif/set-guru-status-peg', {
            idGuru: idGuru,
            statusId: statusId
        }).done(function(res) {
            if (res.success) {
                if (typeof toastr !== 'undefined') {
                    toastr.success(res.message || 'Status kepegawaian diperbarui.');
                } else {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, timer: 1400, showConfirmButton: false });
                }
                loadCoverageData();
            } else {
                $sel.val(prevVal);
                Swal.fire('Gagal', res.message || 'Gagal menyimpan status kepegawaian.', 'error');
            }
        }).fail(function(xhr) {
            $sel.val(prevVal);
            Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menghubungi server.', 'error');
        }).always(function() {
            $sel.prop('disabled', false);
        });
    });

    $(document).on('click', '.btn-cov-add-single', function() {
        const $b = $(this);
        if ($b.is(':disabled')) return;
        const idList = parseInt($b.data('id-list'), 10);
        const idGuru = String($b.data('id-guru') || '');
        const isPns  = String($b.data('is-pns')) === '1' ? 1 : 0;
        const namaList = String($b.data('nama-list') || 'list tujuan');
        if (!idList || !idGuru) return;
        submitAddGuruFromCoverage(idList, [idGuru], 0, 0, isPns, namaList);
    });

    $('#btnCovBulkAdd').on('click', function() {
        const guruIds = [];
        let pnsCount = 0;
        $('.cov-row-check:checked').each(function() {
            guruIds.push($(this).val());
            if (String($(this).attr('data-is-pns')) === '1') pnsCount++;
        });
        if (guruIds.length === 0) return;
        const idList = parseInt($('#covBulkTargetList').val(), 10);
        const namaList = $('#covBulkTargetList option:selected').text();
        const statusId = parseInt($('#covBulkStatus').val() || '0', 10);
        const peranId  = parseInt($('#covBulkPeran').val() || '0', 10);
        submitAddGuruFromCoverage(idList, guruIds, statusId, peranId, pnsCount, namaList);
    });

    // =========================================================================
    // PERSISTENSI TAB LIST & SUB-TAB TERAKHIR DI LOCALSTORAGE
    // =========================================================================
    const LAST_LIST_TAB_KEY   = 'tpqsmart_insentif_last_list_v1';
    const LAST_SUB_TAB_KEY    = 'tpqsmart_insentif_last_subtab_v1';
    const urlParamsTab        = new URLSearchParams(window.location.search);

    // 1. Simpan pilihan List Tab saat diklik & saat ini aktif (bila ?list=... ada)
    try {
        if (urlParamsTab.has('list')) {
            localStorage.setItem(LAST_LIST_TAB_KEY, urlParamsTab.get('list') || '');
        } else {
            const savedList = localStorage.getItem(LAST_LIST_TAB_KEY);
            const curListStr = <?= $isOverview ? "'overview'" : "'" . (int) $activeListId . "'" ?>;
            if (savedList && savedList !== curListStr) {
                const $targetListLink = $('.insentif-nav-bar a[href]').filter(function() {
                    const m = ($(this).attr('href') || '').match(/[?&]list=([^&]+)/);
                    return m && decodeURIComponent(m[1]) === savedList;
                }).first();
                if ($targetListLink.length) {
                    window.location.replace($targetListLink.attr('href'));
                    return;
                }
            }
        }
    } catch (e) {}

    $(document).on('click', '.insentif-nav-bar a[href]', function() {
        try {
            const href = $(this).attr('href') || '';
            const m = href.match(/[?&]list=([^&]+)/);
            if (m && m[1]) {
                localStorage.setItem(LAST_LIST_TAB_KEY, decodeURIComponent(m[1]));
            }
        } catch (e) {}
    });

    // 2. Simpan & pulihkan Sub-Tab aktif (#listSubTabs: Peserta, Setting Berkas, Rekap, Cakupan Guru)
    if ($('#listSubTabs').length) {
        $('#listSubTabs a[data-toggle="pill"]').on('shown.bs.tab', function(e) {
            try {
                const target = $(e.target).attr('href') || '';
                if (target) {
                    localStorage.setItem(LAST_SUB_TAB_KEY, target);
                }
            } catch (err) {}
        });

        try {
            if (urlParamsTab.has('tab')) {
                const activeHref = $('#listSubTabs a.nav-link.active').attr('href') || '';
                if (activeHref) {
                    localStorage.setItem(LAST_SUB_TAB_KEY, activeHref);
                }
            } else {
                const savedSubTab = localStorage.getItem(LAST_SUB_TAB_KEY);
                if (savedSubTab && $('#listSubTabs a[href="' + savedSubTab + '"]').length) {
                    $('#listSubTabs a[href="' + savedSubTab + '"]').tab('show');
                }
            }
        } catch (e) {}
    }
})(jQuery);
</script>
<?= $this->endSection(); ?>
