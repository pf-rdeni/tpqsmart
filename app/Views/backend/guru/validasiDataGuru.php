<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>

<div class="col-12">
    <div class="card card-outline card-primary">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
            <h3 class="card-title mb-0">
                <i class="fas fa-user-check text-primary mr-1"></i> Validasi Data Guru (Perbandingan KTP &amp; KK)
            </h3>
            <div>
                <a href="<?= base_url('backend/guru/showBerkasLampiran') ?>" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-folder-open mr-1"></i> Berkas Lampiran
                </a>
                <a href="<?= base_url('backend/guru/show') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-users mr-1"></i> Daftar Guru
                </a>
            </div>
        </div>

        <div class="card-body">
            <!-- Kartu Ringkasan (klik untuk filter) -->
            <div class="row mb-3">
                <div class="col-6 col-md-4 col-lg-2 mb-2">
                    <div class="card mb-0 border-dark val-card-filter shadow-sm" data-val-filter="all" style="cursor:pointer;">
                        <div class="card-body py-2 px-2 text-center">
                            <div class="small text-muted">Total Guru Aktif</div>
                            <h4 class="mb-0 font-weight-bold text-dark"><?= (int) ($summary['totalAktif'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2 mb-2">
                    <div class="card mb-0 border-success val-card-filter" data-val-filter="valid_operator" style="cursor:pointer;">
                        <div class="card-body py-2 px-2 text-center">
                            <div class="small text-success font-weight-bold">Valid (Operator/Sekr)</div>
                            <h4 class="mb-0 font-weight-bold text-success"><?= (int) ($summary['validOperator'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2 mb-2">
                    <div class="card mb-0 border-info val-card-filter" data-val-filter="valid_mandiri" style="cursor:pointer;">
                        <div class="card-body py-2 px-2 text-center">
                            <div class="small text-info font-weight-bold">Validasi Mandiri</div>
                            <h4 class="mb-0 font-weight-bold text-info"><?= (int) ($summary['validMandiri'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2 mb-2">
                    <div class="card mb-0 border-warning val-card-filter" data-val-filter="Perlu Perbaikan" style="cursor:pointer;">
                        <div class="card-body py-2 px-2 text-center">
                            <div class="small text-warning font-weight-bold">Perlu Perbaikan</div>
                            <h4 class="mb-0 font-weight-bold text-warning"><?= (int) ($summary['perluPerbaikan'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2 mb-2">
                    <div class="card mb-0 border-secondary val-card-filter" data-val-filter="Belum" style="cursor:pointer;">
                        <div class="card-body py-2 px-2 text-center">
                            <div class="small text-secondary font-weight-bold">Belum Divalidasi</div>
                            <h4 class="mb-0 font-weight-bold text-secondary"><?= (int) ($summary['belum'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2 mb-2">
                    <div class="card mb-0 border-danger val-card-filter" data-val-filter="tanpa_berkas" style="cursor:pointer;">
                        <div class="card-body py-2 px-2 text-center">
                            <div class="small text-danger font-weight-bold">Belum Ada KTP/KK</div>
                            <h4 class="mb-0 font-weight-bold text-danger"><?= (int) ($summary['tanpaKtpKk'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bar Filter -->
            <div class="border rounded p-2 mb-3 bg-light">
                <div class="row align-items-end">
                    <div class="col-md-3 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1 d-block">Status Guru</label>
                        <select id="valFilterStatusGuru" class="form-control form-control-sm">
                            <option value="1" selected>Guru Aktif Saja</option>
                            <option value="0">Guru Tidak Aktif</option>
                            <option value="">Semua Status</option>
                        </select>
                    </div>
                    <?php if (!empty($isGlobalScope)): ?>
                        <div class="col-md-3 mb-2 mb-md-0">
                            <label class="small font-weight-bold text-muted mb-1 d-block">Lembaga TPQ</label>
                            <select id="valFilterTpq" class="form-control form-control-sm">
                                <option value="">Semua TPQ</option>
                                <?php foreach (($tpqList ?? []) as $tpqItem): ?>
                                    <option value="<?= esc($tpqItem['IdTpq']) ?>">
                                        <?= esc(toTitleCase((string) ($tpqItem['NamaTpq'] ?? ''))) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-3 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1 d-block">Status Validasi</label>
                        <select id="valFilterStatusVal" class="form-control form-control-sm">
                            <option value="">Semua Status Validasi</option>
                            <option value="Belum">Belum Divalidasi</option>
                            <option value="Valid">Valid / Sesuai</option>
                            <option value="Perlu Perbaikan">Perlu Perbaikan</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="small font-weight-bold text-muted mb-1 d-block">Kelengkapan KTP &amp; KK</label>
                        <select id="valFilterBerkas" class="form-control form-control-sm">
                            <option value="">Semua</option>
                            <option value="lengkap">KTP &amp; KK Tersedia</option>
                            <option value="sebagian">Salah Satu Tersedia</option>
                            <option value="kosong">Belum Ada KTP &amp; KK</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table id="tabelValidasiGuru" class="table table-bordered table-striped table-hover table-sm w-100">
                    <thead class="thead-light">
                        <tr>
                            <th width="36" class="text-center">No</th>
                            <th>NIK / Nama Guru / TPQ</th>
                            <th width="160" class="text-center">Lampiran KTP &amp; KK</th>
                            <th width="140" class="text-center">Status Validasi</th>
                            <th>Catatan Validasi</th>
                            <th width="155" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($rows ?? []) as $idx => $r): ?>
                            <?php
                            $stVal = $r['statusValidasi'];
                            $badgeCls = $stVal === 'Valid' ? 'badge-success' : ($stVal === 'Perlu Perbaikan' ? 'badge-warning' : 'badge-secondary');
                            $berkasKey = ($r['ktpReady'] && $r['kkReady']) ? 'lengkap' : (($r['ktpReady'] || $r['kkReady']) ? 'sebagian' : 'kosong');
                            ?>
                            <tr data-status-guru="<?= esc($r['StatusGuru']) ?>"
                                data-idtpq="<?= esc($r['IdTpq']) ?>"
                                data-status-val="<?= esc($stVal) ?>"
                                data-mandiri-done="<?= !empty($r['mandiriDone']) ? '1' : '0' ?>"
                                data-berkas-key="<?= esc($berkasKey) ?>">
                                <td class="text-center align-middle"><?= $idx + 1 ?></td>
                                <td class="align-middle" data-order="<?= esc($r['Nama']) ?>">
                                    <div class="small text-muted">
                                        <?= esc($r['IdGuru']) ?>
                                        <?php if ($r['StatusGuru'] !== '1'): ?>
                                            <span class="badge badge-secondary ml-1">Non-Aktif</span>
                                        <?php endif; ?>
                                    </div>
                                    <strong><?= esc($r['Nama']) ?></strong>
                                    <div class="small text-secondary"><i class="fas fa-mosque mr-1"></i><?= esc($r['NamaTpq']) ?></div>
                                </td>
                                <td class="text-center align-middle">
                                    <span class="badge <?= $r['ktpReady'] ? 'badge-success' : 'badge-danger' ?> mr-1">
                                        <i class="fas <?= $r['ktpReady'] ? 'fa-check' : 'fa-times' ?>"></i> KTP
                                    </span>
                                    <span class="badge <?= $r['kkReady'] ? 'badge-success' : 'badge-danger' ?>">
                                        <i class="fas <?= $r['kkReady'] ? 'fa-check' : 'fa-times' ?>"></i> KK
                                    </span>
                                </td>
                                <td class="text-center align-middle" data-order="<?= esc($stVal) ?>">
                                    <span class="badge <?= $badgeCls ?> px-2 py-1"><?= esc($stVal) ?></span>
                                    <?php if (!empty($r['mandiriDone'])): ?>
                                        <div class="mt-1">
                                            <span class="badge badge-info px-2 py-1">
                                                <i class="fas fa-mobile-alt mr-1"></i>Mandiri (Publik)
                                            </span>
                                            <?php if (!empty($r['mandiriAt'])): ?>
                                                <div class="text-muted" style="font-size:10px;"><?= esc(date('d/m/Y H:i', strtotime($r['mandiriAt']))) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['validatedBy'])): ?>
                                        <div class="text-muted mt-1" style="font-size:10px; line-height:1.25;">
                                            <i class="fas fa-user-edit"></i> <?= esc($r['validatedBy']) ?>
                                            <?= !empty($r['validatedRole']) ? '<span class="badge badge-light border">' . esc($r['validatedRole']) . '</span>' : '' ?>
                                            <?php if (!empty($r['validatedAt'])): ?>
                                                <div><?= esc(date('d/m/Y H:i', strtotime($r['validatedAt']))) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle small">
                                    <?= !empty($r['catatanValidasi']) ? esc($r['catatanValidasi']) : '<span class="text-muted">-</span>' ?>
                                </td>
                                <td class="text-center align-middle">
                                    <a href="<?= base_url('backend/guru/perbandinganDataGuru/' . urlencode($r['IdGuru'])) ?>"
                                       class="btn btn-primary btn-xs">
                                        <i class="fas fa-columns mr-1"></i> Bandingkan &amp; Validasi
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script>
(function($) {
    const STORAGE_KEY = 'tpqsmart_validasi_guru_filters_v1';
    let cardFilterMode = 'all';
    let dtValidasi = null;

    function saveFilters() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({
                statusGuru: $('#valFilterStatusGuru').val() ?? '1',
                tpq: $('#valFilterTpq').length ? ($('#valFilterTpq').val() || '') : '',
                statusVal: $('#valFilterStatusVal').val() || '',
                berkas: $('#valFilterBerkas').val() || '',
                cardMode: cardFilterMode
            }));
        } catch (e) {}
    }

    function restoreFilters() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return;
            const p = JSON.parse(raw);
            if (!p || typeof p !== 'object') return;
            if (p.statusGuru !== undefined) $('#valFilterStatusGuru').val(p.statusGuru);
            if (p.tpq !== undefined && $('#valFilterTpq').length) $('#valFilterTpq').val(p.tpq);
            if (p.statusVal !== undefined) $('#valFilterStatusVal').val(p.statusVal);
            if (p.berkas !== undefined) $('#valFilterBerkas').val(p.berkas);
            if (p.cardMode) cardFilterMode = p.cardMode;
        } catch (e) {}
    }

    function updateCardHighlight() {
        $('.val-card-filter').removeClass('bg-light shadow').css('border-width', '1px');
        $('.val-card-filter[data-val-filter="' + cardFilterMode + '"]').addClass('bg-light shadow').css('border-width', '2px');
    }

    $(document).ready(function() {
        restoreFilters();

        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
            if (!settings.nTable || settings.nTable.id !== 'tabelValidasiGuru') return true;
            const rowObj = settings.aoData && settings.aoData[dataIndex] ? settings.aoData[dataIndex] : null;
            const tr = rowObj && rowObj.nTr ? $(rowObj.nTr) : null;
            if (!tr) return true;

            const fStatusGuru = $('#valFilterStatusGuru').val() ?? '1';
            const fTpq        = $('#valFilterTpq').length ? ($('#valFilterTpq').val() || '') : '';
            const fStatusVal  = $('#valFilterStatusVal').val() || '';
            const fBerkas     = $('#valFilterBerkas').val() || '';

            if (fStatusGuru !== '' && String(tr.attr('data-status-guru')) !== fStatusGuru) return false;
            if (fTpq !== '' && String(tr.attr('data-idtpq')) !== fTpq) return false;
            if (fStatusVal !== '' && String(tr.attr('data-status-val')) !== fStatusVal) return false;
            if (fBerkas !== '' && String(tr.attr('data-berkas-key')) !== fBerkas) return false;

            if (cardFilterMode === 'tanpa_berkas') {
                if (String(tr.attr('data-berkas-key')) !== 'kosong') return false;
            } else if (cardFilterMode === 'valid_operator') {
                if (String(tr.attr('data-status-val')) !== 'Valid') return false;
            } else if (cardFilterMode === 'valid_mandiri') {
                if (String(tr.attr('data-mandiri-done')) !== '1') return false;
            } else if (cardFilterMode === 'Belum') {
                if (String(tr.attr('data-status-val')) !== 'Belum' || String(tr.attr('data-mandiri-done')) === '1') return false;
            } else if (cardFilterMode !== 'all') {
                if (String(tr.attr('data-status-val')) !== cardFilterMode) return false;
            }
            return true;
        });

        dtValidasi = $('#tabelValidasiGuru').DataTable({
            responsive: true,
            autoWidth: false,
            pageLength: 25,
            stateSave: true,
            stateDuration: 0,
            order: [[1, 'asc']],
            columnDefs: [{ orderable: false, targets: [0, -1] }],
            language: {
                search: 'Cari NIK / nama / TPQ:',
                lengthMenu: 'Tampilkan _MENU_ guru',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ guru',
                zeroRecords: 'Tidak ada data guru sesuai filter'
            }
        });

        updateCardHighlight();
        dtValidasi.draw();

        $('#valFilterStatusGuru, #valFilterTpq, #valFilterStatusVal, #valFilterBerkas').on('change', function() {
            saveFilters();
            dtValidasi.draw();
        });

        $('.val-card-filter').on('click', function() {
            cardFilterMode = String($(this).data('val-filter') || 'all');
            updateCardHighlight();
            saveFilters();
            dtValidasi.draw();
        });
    });
})(jQuery);
</script>
<?= $this->endSection(); ?>
