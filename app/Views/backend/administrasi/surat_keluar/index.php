<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>

<div class="container-fluid">

    <?php if (session()->getFlashdata('message')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle mr-1"></i> <?= session()->getFlashdata('message') ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap">
                    <h3 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-paper-plane text-primary mr-2"></i>Daftar Arsip Surat Keluar
                    </h3>
                    <div class="card-tools ml-auto">
                        <a href="<?= base_url('backend/administrasi/surat-keluar/buat') ?>" class="btn btn-primary btn-sm font-weight-bold">
                            <i class="fas fa-plus mr-1"></i> Buat Surat Baru
                        </a>
                    </div>
                </div>

                <!-- Filter Bar -->
                <div class="card-body border-bottom bg-light py-2">
                    <form method="GET" action="<?= base_url('backend/administrasi/surat-keluar') ?>" class="form-inline">
                        <label class="mr-2 small font-weight-bold">Filter Kategori:</label>
                        <select name="kategori" class="form-control form-control-sm mr-3">
                            <option value="">-- Semua Kategori --</option>
                            <?php foreach ($kategoriList as $k): ?>
                                <option value="<?= $k['Id'] ?>" <?= (request()->getGet('kategori') == $k['Id']) ? 'selected' : '' ?>>
                                    <?= esc($k['NamaKategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label class="mr-2 small font-weight-bold">Status:</label>
                        <select name="status" class="form-control form-control-sm mr-3">
                            <option value="">-- Semua Status --</option>
                            <option value="Final" <?= (request()->getGet('status') == 'Final') ? 'selected' : '' ?>>Final</option>
                            <option value="Draft" <?= (request()->getGet('status') == 'Draft') ? 'selected' : '' ?>>Draft</option>
                            <option value="Dibatalkan" <?= (request()->getGet('status') == 'Dibatalkan') ? 'selected' : '' ?>>Dibatalkan</option>
                            <option value="Diarsipkan" <?= (request()->getGet('status') == 'Diarsipkan') ? 'selected' : '' ?>>Diarsipkan</option>
                        </select>

                        <button type="submit" class="btn btn-outline-secondary btn-sm mr-2">
                            <i class="fas fa-filter mr-1"></i> Terapkan
                        </button>
                        <a href="<?= base_url('backend/administrasi/surat-keluar') ?>" class="btn btn-link btn-sm text-muted">
                            Reset
                        </a>
                    </form>
                </div>

                <?php
                $suratAktif = array_values(array_filter($suratList, fn($item) => ($item['Status'] ?? '') !== 'Diarsipkan'));
                $suratArsip = array_values(array_filter($suratList, fn($item) => ($item['Status'] ?? '') === 'Diarsipkan'));
                $isArsipTabDefault = (request()->getGet('status') === 'Diarsipkan');
                $tabDatasets = [
                    [
                        'tableId'  => 'tableSuratKeluar',
                        'paneId'   => 'paneSuratAktif',
                        'title'    => 'Surat Aktif',
                        'icon'     => 'fas fa-envelope-open-text',
                        'badgeCls' => 'badge-primary',
                        'rows'     => $suratAktif,
                        'active'   => !$isArsipTabDefault,
                    ],
                    [
                        'tableId'  => 'tableSuratArsip',
                        'paneId'   => 'paneSuratArsip',
                        'title'    => 'Arsip Surat',
                        'icon'     => 'fas fa-archive',
                        'badgeCls' => 'badge-secondary',
                        'rows'     => $suratArsip,
                        'active'   => $isArsipTabDefault,
                    ],
                ];
                ?>

                <div class="card-body">
                    <ul class="nav nav-tabs mb-3" id="suratKeluarTabs" role="tablist">
                        <?php foreach ($tabDatasets as $tab): ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $tab['active'] ? 'active' : '' ?>" id="<?= $tab['paneId'] ?>-tab" data-toggle="tab" href="#<?= $tab['paneId'] ?>" role="tab">
                                    <i class="<?= $tab['icon'] ?> mr-1"></i> <?= $tab['title'] ?>
                                    <span class="badge <?= $tab['badgeCls'] ?> ml-1"><?= count($tab['rows']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="tab-content" id="suratKeluarTabContent">
                        <?php foreach ($tabDatasets as $tab): ?>
                            <div class="tab-pane fade <?= $tab['active'] ? 'show active' : '' ?>" id="<?= $tab['paneId'] ?>" role="tabpanel">
                                <table class="table table-bordered table-striped table-hover w-100" id="<?= $tab['tableId'] ?>">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width: 40px;" class="text-center">No</th>
                                            <th style="width: 90px;" class="text-center">Aksi</th>
                                            <th>Nomor Surat</th>
                                            <th style="width: 90px;">Tanggal</th>
                                            <th>Perihal / Hal</th>
                                            <th>Tujuan / Penerima</th>
                                            <th>Kategori</th>
                                            <th style="width: 80px;" class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no = 1; foreach ($tab['rows'] as $s): ?>
                                <tr>
                                    <td class="text-center"><?= $no++ ?></td>
                                    <td class="text-center">
                                        <div class="dropdown">
                                            <button class="btn btn-primary btn-sm dropdown-toggle shadow-sm" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                <i class="fas fa-cog mr-1"></i> Aksi
                                            </button>
                                            <div class="dropdown-menu shadow">
                                                <!-- Cetak PDF Gabungan -->
                                                <a class="dropdown-item text-danger" href="<?= base_url('backend/administrasi/surat-keluar/cetak/' . $s['Id']) ?>" target="_blank">
                                                    <i class="fas fa-file-pdf mr-2"></i> Buka / Cetak PDF
                                                </a>

                                                <!-- Unduh ZIP jika banyak penerima -->
                                                <?php if (!empty($s['TotalPenerima']) && $s['TotalPenerima'] > 1): ?>
                                                    <a class="dropdown-item text-primary" href="<?= base_url('backend/administrasi/surat-keluar/cetak-zip/' . $s['Id']) ?>">
                                                        <i class="fas fa-file-archive mr-2"></i> Unduh File ZIP (<?= $s['TotalPenerima'] ?>)
                                                    </a>
                                                <?php endif; ?>

                                                <!-- Kirim Link Unik Per Penerima via WA -->
                                                <?php if ($s['Status'] === 'Final'): ?>
                                                    <a class="dropdown-item text-success btn-kirim-penerima" href="javascript:void(0)" data-id="<?= $s['Id'] ?>">
                                                        <i class="fab fa-whatsapp mr-2"></i> Kirim Link Surat ke Penerima (WA)
                                                    </a>
                                                <?php endif; ?>

                                                <div class="dropdown-divider"></div>

                                                <!-- Edit Surat -->
                                                <a class="dropdown-item text-warning" href="<?= base_url('backend/administrasi/surat-keluar/edit/' . $s['Id']) ?>">
                                                    <i class="fas fa-edit mr-2"></i> Edit Surat
                                                </a>

                                                <!-- Duplikat Surat -->
                                                <a class="dropdown-item text-info" href="<?= base_url('backend/administrasi/surat-keluar/duplikat/' . $s['Id']) ?>">
                                                    <i class="fas fa-copy mr-2"></i> Duplikat Surat
                                                </a>

                                                <?php if ($s['Status'] === 'Draft'): ?>
                                                    <div class="dropdown-divider"></div>
                                                    <h6 class="dropdown-header py-1 text-uppercase text-muted" style="font-size: 0.7rem;">Link Review Publik</h6>
                                                    <a class="dropdown-item text-success btn-wa-review" href="javascript:void(0)" data-id="<?= $s['Id'] ?>">
                                                        <i class="fab fa-whatsapp mr-2"></i> Kirim Link Review Draft (WA)
                                                    </a>
                                                    <a class="dropdown-item text-primary btn-copy-review" href="javascript:void(0)" data-id="<?= $s['Id'] ?>">
                                                        <i class="fas fa-link mr-2"></i> Salin Link Review
                                                    </a>
                                                    <a class="dropdown-item text-secondary btn-reset-review" href="javascript:void(0)" data-id="<?= $s['Id'] ?>">
                                                        <i class="fas fa-sync-alt mr-2"></i> Buat Link Baru (Reset)
                                                    </a>
                                                    <?php if (!empty($s['ReviewToken'])): ?>
                                                        <a class="dropdown-item text-danger btn-revoke-review" href="javascript:void(0)" data-id="<?= $s['Id'] ?>">
                                                            <i class="fas fa-unlink mr-2"></i> Nonaktifkan Link
                                                        </a>
                                                    <?php endif; ?>
                                                <?php endif; ?>

                                                <div class="dropdown-divider"></div>
                                                <h6 class="dropdown-header py-1 text-uppercase text-muted" style="font-size: 0.7rem;">Ubah Status</h6>
                                                <?php if ($s['Status'] !== 'Final'): ?>
                                                    <a class="dropdown-item text-success btn-ubah-status" href="javascript:void(0)" data-id="<?= $s['Id'] ?>" data-status="Final" data-nomor="<?= esc($s['NomorSurat']) ?>">
                                                        <i class="fas fa-check-circle mr-2"></i> Set Final
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($s['Status'] !== 'Draft'): ?>
                                                    <a class="dropdown-item text-warning btn-ubah-status" href="javascript:void(0)" data-id="<?= $s['Id'] ?>" data-status="Draft" data-nomor="<?= esc($s['NomorSurat']) ?>">
                                                        <i class="fas fa-edit mr-2"></i> Set Draft
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($s['Status'] !== 'Dibatalkan'): ?>
                                                    <a class="dropdown-item text-secondary btn-ubah-status" href="javascript:void(0)" data-id="<?= $s['Id'] ?>" data-status="Dibatalkan" data-nomor="<?= esc($s['NomorSurat']) ?>">
                                                        <i class="fas fa-ban mr-2"></i> Tarik / Batalkan
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($s['Status'] !== 'Diarsipkan'): ?>
                                                    <a class="dropdown-item text-dark btn-ubah-status" href="javascript:void(0)" data-id="<?= $s['Id'] ?>" data-status="Diarsipkan" data-nomor="<?= esc($s['NomorSurat']) ?>">
                                                        <i class="fas fa-archive mr-2 text-secondary"></i> Arsipkan
                                                    </a>
                                                <?php endif; ?>

                                                <div class="dropdown-divider"></div>

                                                <!-- Hapus Surat -->
                                                <a class="dropdown-item text-danger btn-delete-surat" href="javascript:void(0)" data-id="<?= $s['Id'] ?>" data-nomor="<?= esc($s['NomorSurat']) ?>">
                                                    <i class="fas fa-trash-alt mr-2"></i> Hapus Surat
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?= esc($s['NomorSurat'] ?: '-') ?></strong>
                                        <?php if ($isAdmin && !empty($s['NamaTpq'])): ?>
                                            <small class="d-block text-muted"><?= esc($s['NamaTpq']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= !empty($s['Tanggal']) ? date('d-m-Y', strtotime($s['Tanggal'])) : '-' ?></td>
                                    <td>
                                        <strong><?= esc($s['Hal'] ?: '-') ?></strong>
                                    </td>
                                    <td>
                                        <?= esc($s['TujuanNama'] ?: '-') ?>
                                        <?php if (!empty($s['TotalPenerima']) && $s['TotalPenerima'] > 1): ?>
                                            <span class="badge badge-info ml-1" title="Surat ditujukan ke <?= $s['TotalPenerima'] ?> penerima">
                                                <i class="fas fa-users"></i> <?= $s['TotalPenerima'] ?> Penerima
                                            </span>
                                        <?php endif; ?>
                                        <?php if (in_array($s['Status'] ?? '', ['Final', 'Draft'], true) && !empty($s['TotalPenerima'])): ?>
                                            <?php
                                            $totalPenerima = (int)($s['TotalPenerima'] ?? 0);
                                            $totalViewer   = (int)($s['TotalViewer'] ?? 0);
                                            $totalOpen     = (int)($s['TotalOpenCount'] ?? 0);
                                            $viewerBadge   = $totalViewer > 0 ? 'badge-success' : 'badge-secondary';
                                            ?>
                                            <div class="mt-1">
                                                <span class="badge <?= $viewerBadge ?>" title="<?= $totalViewer ?> dari <?= $totalPenerima ?> penerima telah membuka surat (total <?= $totalOpen ?>x dilihat)">
                                                    <i class="fas fa-eye mr-1"></i><?= $totalViewer ?>/<?= $totalPenerima ?> Dilihat<?= $totalOpen > 0 ? ' (' . $totalOpen . 'x)' : '' ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= esc($s['WarnaKategori'] ?: 'secondary') ?>">
                                            <?= esc($s['NamaKategori'] ?: '-') ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <?php if ($s['Status'] === 'Final'): ?>
                                                <button type="button" class="btn btn-xs btn-success dropdown-toggle" data-toggle="dropdown" title="Klik untuk ubah status">
                                                    <i class="fas fa-check"></i> Final
                                                </button>
                                            <?php elseif ($s['Status'] === 'Draft'): ?>
                                                <button type="button" class="btn btn-xs btn-warning dropdown-toggle" data-toggle="dropdown" title="Klik untuk ubah status">
                                                    <i class="fas fa-edit"></i> Draft
                                                </button>
                                            <?php elseif ($s['Status'] === 'Diarsipkan'): ?>
                                                <button type="button" class="btn btn-xs btn-secondary dropdown-toggle" data-toggle="dropdown" title="Klik untuk ubah status">
                                                    <i class="fas fa-archive"></i> Diarsipkan
                                                </button>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-xs btn-danger dropdown-toggle" data-toggle="dropdown" title="Klik untuk ubah status">
                                                    <i class="fas fa-ban"></i> <?= esc($s['Status']) ?>
                                                </button>
                                            <?php endif; ?>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                <a class="dropdown-item btn-ubah-status <?= $s['Status'] === 'Final' ? 'active' : '' ?>" href="javascript:void(0)" data-id="<?= $s['Id'] ?>" data-status="Final" data-nomor="<?= esc($s['NomorSurat']) ?>">
                                                    <i class="fas fa-check-circle text-success mr-2"></i> Final
                                                </a>
                                                <a class="dropdown-item btn-ubah-status <?= $s['Status'] === 'Draft' ? 'active' : '' ?>" href="javascript:void(0)" data-id="<?= $s['Id'] ?>" data-status="Draft" data-nomor="<?= esc($s['NomorSurat']) ?>">
                                                    <i class="fas fa-edit text-warning mr-2"></i> Draft
                                                </a>
                                                <a class="dropdown-item btn-ubah-status <?= $s['Status'] === 'Dibatalkan' ? 'active' : '' ?>" href="javascript:void(0)" data-id="<?= $s['Id'] ?>" data-status="Dibatalkan" data-nomor="<?= esc($s['NomorSurat']) ?>">
                                                    <i class="fas fa-ban text-danger mr-2"></i> Tarik / Batalkan
                                                </a>
                                                <a class="dropdown-item btn-ubah-status <?= $s['Status'] === 'Diarsipkan' ? 'active' : '' ?>" href="javascript:void(0)" data-id="<?= $s['Id'] ?>" data-status="Diarsipkan" data-nomor="<?= esc($s['NomorSurat']) ?>">
                                                    <i class="fas fa-archive text-secondary mr-2"></i> Arsipkan
                                                </a>
                                            </div>
                                        </div>
                                        <?php
                                        $revStatus  = $s['ReviewStatus'] ?? '';
                                        $revBy      = $s['ReviewedBy'] ?? '-';
                                        $revAtRaw   = $s['ReviewedAt'] ?? '';
                                        $revAtFmt   = !empty($revAtRaw) ? date('d/m/Y H:i', strtotime($revAtRaw)) . ' WIB' : '-';
                                        $revAtShort = !empty($revAtRaw) ? date('d/m H:i', strtotime($revAtRaw)) : '';
                                        $revCatatan = $s['ReviewCatatan'] ?? '';
                                        ?>
                                        <?php if ($revStatus === 'Revisi'): ?>
                                            <div class="mt-1">
                                                <button type="button" class="btn btn-xs btn-outline-warning text-dark font-weight-bold btn-info-review"
                                                    data-status="Revisi"
                                                    data-id="<?= $s['Id'] ?>"
                                                    data-nomor="<?= esc($s['NomorSurat'] ?? '-') ?>"
                                                    data-hal="<?= esc($s['Hal'] ?? '-') ?>"
                                                    data-reviewer="<?= esc($revBy) ?>"
                                                    data-reviewed-at="<?= esc($revAtFmt) ?>"
                                                    data-catatan="<?= esc($revCatatan) ?>"
                                                    data-can-edit="<?= ($s['Status'] === 'Draft') ? '1' : '0' ?>"
                                                    title="Klik untuk melihat detail revisi">
                                                    <i class="fas fa-exclamation-circle text-warning mr-1"></i>Revisi
                                                    <i class="fas fa-info-circle ml-1 text-info"></i>
                                                </button>
                                                <div class="text-muted" style="font-size: 10px; line-height: 1.2; margin-top: 2px;">
                                                    <?= esc($revBy) ?><?= $revAtShort ? ' • ' . esc($revAtShort) : '' ?>
                                                </div>
                                            </div>
                                        <?php elseif ($revStatus === 'Disetujui'): ?>
                                            <div class="mt-1">
                                                <span class="text-success font-weight-bold small">
                                                    <i class="fas fa-check-double"></i> Disetujui
                                                </span>
                                                <button type="button" class="btn btn-xs btn-link text-info p-0 ml-1 btn-info-review"
                                                    data-status="Disetujui"
                                                    data-id="<?= $s['Id'] ?>"
                                                    data-nomor="<?= esc($s['NomorSurat'] ?? '-') ?>"
                                                    data-hal="<?= esc($s['Hal'] ?? '-') ?>"
                                                    data-reviewer="<?= esc($revBy) ?>"
                                                    data-reviewed-at="<?= esc($revAtFmt) ?>"
                                                    data-catatan="<?= esc($revCatatan) ?>"
                                                    data-can-edit="0"
                                                    title="Klik untuk melihat detail persetujuan">
                                                    <i class="fas fa-info-circle"></i>
                                                </button>
                                                <div class="text-muted" style="font-size: 10px; line-height: 1.2; margin-top: 1px;">
                                                    <?= esc($revBy) ?><?= $revAtShort ? ' • ' . esc($revAtShort) : '' ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
        </div>
    </div>

<!-- Modal Kirim Link Unik Per Penerima via WhatsApp -->
<div class="modal fade" id="modalKirimWaPenerima" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title font-weight-bold">
                    <i class="fab fa-whatsapp mr-2"></i>Kirim Link Surat Per Individu
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border py-2 mb-3 small" id="modalPenerimaSuratInfo">Memuat...</div>

                <!-- Pilihan Template Pesan WhatsApp & Live Preview -->
                <div class="card border mb-3 shadow-none">
                    <div class="card-body py-2 px-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 8px;">
                            <span class="small font-weight-bold text-dark">
                                <i class="fas fa-comment-alt text-success mr-1"></i> Template Pesan WhatsApp:
                            </span>
                            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                <select id="waSapaanOverride" class="form-control form-control-sm" style="width: auto; max-width: 175px;" title="Pilih sapaan untuk penerima">
                                    <option value="auto" selected>Sapaan: Otomatis</option>
                                    <option value="Bapak/Ibu">Sapaan: Bapak/Ibu</option>
                                    <option value="Ustadz/Ustadzah">Sapaan: Ustadz/Ustadzah</option>
                                    <option value="Bapak">Sapaan: Bapak</option>
                                    <option value="Ibu">Sapaan: Ibu</option>
                                    <option value="Ustadz">Sapaan: Ustadz</option>
                                    <option value="Ustadzah">Sapaan: Ustadzah</option>
                                    <option value="none">Tanpa Sapaan</option>
                                </select>
                                <select id="waLembagaSelect" class="form-control form-control-sm" style="width: auto; max-width: 185px;" title="Pilih nama lembaga/pengirim">
                                    <option value="auto" selected>Pengirim: Auto</option>
                                    <option value="Panitia Munaqosah">Panitia Munaqosah</option>
                                    <option value="Panitia Wisuda">Panitia Wisuda</option>
                                    <option value="custom">Pengirim: Custom...</option>
                                </select>
                                <input type="text" id="waLembagaCustomInput" class="form-control form-control-sm" style="width: 165px; display: none;" placeholder="Ketik nama pengirim..." title="Nama pengirim custom">
                                <div class="btn-group btn-group-sm btn-group-toggle" data-toggle="buttons" id="waTemplateModeGroup">
                                    <label class="btn btn-outline-success">
                                        <input type="radio" name="waTemplateMode" value="simple"> Simple
                                    </label>
                                    <label class="btn btn-outline-success active">
                                        <input type="radio" name="waTemplateMode" value="medium" checked> Medium
                                    </label>
                                    <label class="btn btn-outline-success">
                                        <input type="radio" name="waTemplateMode" value="detail"> Detail
                                    </label>
                                    <label class="btn btn-outline-success">
                                        <input type="radio" name="waTemplateMode" value="custom"> Custom
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div id="waCustomEditorWrap" class="mb-2" style="display: none;">
                            <textarea id="waCustomTemplateInput" class="form-control form-control-sm" rows="4" placeholder="Tulis template pesan custom..."></textarea>
                            <small class="text-muted d-block mt-1">
                                Variabel tersedia: <code>{sapaan}</code>, <code>{nama}</code>, <code>{jabatan}</code>, <code>{lembaga}</code>, <code>{nomor}</code>, <code>{tanggal}</code>, <code>{hal}</code>, <code>{link}</code>
                            </small>
                        </div>
                        <div class="p-2 rounded border small" id="waLivePreviewBox" style="background: #dcf8c6; white-space: pre-wrap; font-family: inherit; max-height: 160px; overflow-y: auto; color: #1e293b;">
                            Memuat pratinjau pesan...
                        </div>
                    </div>
                </div>

                <!-- Tab Fokus: Belum Dikirim vs Sudah Dikirim + Tombol Refresh -->
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 8px;">
                    <ul class="nav nav-tabs mb-0 flex-grow-1" id="waPenerimaTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active font-weight-bold small py-2 px-3" id="tabWaBelumLink" data-toggle="tab" href="#paneWaBelumDikirim" role="tab" aria-selected="true">
                                <i class="fas fa-clock text-warning mr-1"></i> Belum Dikirim
                                <span class="badge badge-warning ml-1" id="countBelumDikirim">0</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold small py-2 px-3" id="tabWaSudahLink" data-toggle="tab" href="#paneWaSudahDikirim" role="tab" aria-selected="false">
                                <i class="fas fa-check-circle text-success mr-1"></i> Sudah Dikirim
                                <span class="badge badge-success ml-1" id="countSudahDikirim">0</span>
                            </a>
                        </li>
                    </ul>
                    <div class="d-flex align-items-center" style="gap: 6px;">
                        <button type="button" class="btn btn-sm btn-primary" id="btnOpenKelolaFromWa" title="Tambah atau kelola tujuan penerima surat ini">
                            <i class="fas fa-user-plus mr-1"></i> Tambah Tujuan
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnRefreshPenerimaModal" title="Muat ulang daftar penerima dari server">
                            <i class="fas fa-sync-alt mr-1"></i> Refresh
                        </button>
                    </div>
                </div>

                <div class="tab-content border border-top-0 rounded-bottom bg-white">
                    <div class="tab-pane fade show active" id="paneWaBelumDikirim" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-hover mb-0" id="tablePenerimaBelum">
                                <thead class="thead-light">
                                    <tr>
                                        <th width="5%">#</th>
                                        <th>Penerima</th>
                                        <th width="22%">No. WhatsApp</th>
                                        <th width="20%">Status</th>
                                        <th width="24%" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="paneWaSudahDikirim" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-hover mb-0" id="tablePenerimaSudah">
                                <thead class="thead-light">
                                    <tr>
                                        <th width="5%">#</th>
                                        <th>Penerima</th>
                                        <th width="22%">No. WhatsApp</th>
                                        <th width="20%">Status</th>
                                        <th width="24%" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <small class="text-muted mr-auto">Setiap penerima memiliki link unik pribadi &bull; Klik <b>Kirim WA</b> untuk mengirim dan menandai terkirim.</small>
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah / Kelola Tujuan Penerima Surat -->
<div class="modal fade" id="modalKelolaPenerima" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-user-plus mr-2"></i>Tambah &amp; Kelola Tujuan / Penerima Surat
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border py-2 mb-3 small" id="kelolaPenerimaSuratInfo">Memuat...</div>
                <input type="hidden" id="kelolaPenerimaSuratId" value="">

                <!-- Daftar Penerima Saat Ini -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <strong class="small text-dark"><i class="fas fa-users mr-1 text-primary"></i>Penerima Terdaftar (<span id="kelolaPenerimaCount">0</span>)</strong>
                    </div>
                    <div class="table-responsive border rounded" style="max-height: 170px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0 small" id="tableKelolaPenerimaExisting">
                            <thead class="thead-light">
                                <tr>
                                    <th>Nama Penerima</th>
                                    <th>Tipe</th>
                                    <th class="text-center" style="width: 70px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td colspan="3" class="text-center text-muted py-2">Memuat...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Form Tambah Penerima Baru -->
                <div class="card card-outline card-primary mb-0">
                    <div class="card-header p-2">
                        <ul class="nav nav-pills nav-sm" id="tabsTambahPenerima">
                            <li class="nav-item">
                                <a class="nav-link active py-1 px-2 small" data-toggle="pill" href="#paneTambahDariDb">
                                    <i class="fas fa-database mr-1"></i> Pilih dari Database
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link py-1 px-2 small" data-toggle="pill" href="#paneTambahManual">
                                    <i class="fas fa-keyboard mr-1"></i> Input Manual
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body p-3">
                        <div class="tab-content">
                            <!-- Tab 1: Pilih dari Database -->
                            <div class="tab-pane fade show active" id="paneTambahDariDb">
                                <div class="row mb-2">
                                    <div class="col-md-5 form-group mb-2 mb-md-0">
                                        <select id="kelolaDbSourceType" class="form-control form-control-sm">
                                            <option value="tujuan_master">Master Tujuan Surat</option>
                                            <option value="guru">Data Guru</option>
                                            <option value="wali_santri">Wali Santri</option>
                                        </select>
                                    </div>
                                    <div class="col-md-7 form-group mb-0">
                                        <input type="text" id="kelolaDbSearch" class="form-control form-control-sm" placeholder="Cari nama, jabatan, instansi...">
                                    </div>
                                </div>
                                <div id="kelolaDbList" class="border rounded p-2 bg-light mb-2" style="max-height: 200px; overflow-y: auto;">
                                    <div class="text-center text-muted small py-3">Memuat daftar penerima...</div>
                                </div>
                                <div class="text-right">
                                    <button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnSubmitTambahDariDb">
                                        <i class="fas fa-plus mr-1"></i> Tambahkan Terpilih
                                    </button>
                                </div>
                            </div>

                            <!-- Tab 2: Input Manual -->
                            <div class="tab-pane fade" id="paneTambahManual">
                                <form id="formTambahPenerimaManual">
                                    <div class="row">
                                        <div class="col-md-6 form-group mb-2">
                                            <label class="small font-weight-bold mb-1">Nama Penerima <span class="text-danger">*</span></label>
                                            <input type="text" id="kelolaManualNama" class="form-control form-control-sm" placeholder="Contoh: H. Abu Sufyan" required>
                                        </div>
                                        <div class="col-md-6 form-group mb-2">
                                            <label class="small font-weight-bold mb-1">Jabatan / Keterangan</label>
                                            <input type="text" id="kelolaManualJabatan" class="form-control form-control-sm" placeholder="Opsional">
                                        </div>
                                    </div>
                                    <div class="row align-items-end">
                                        <div class="col-md-6 form-group mb-2 mb-md-0">
                                            <label class="small font-weight-bold mb-1">No. WhatsApp (Opsional)</label>
                                            <input type="text" id="kelolaManualWa" class="form-control form-control-sm" placeholder="08xxxxxxxxxx">
                                        </div>
                                        <div class="col-md-6 text-right">
                                            <button type="submit" class="btn btn-sm btn-success font-weight-bold" id="btnSubmitTambahManual">
                                                <i class="fas fa-plus mr-1"></i> Tambah Penerima
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if ($.fn.DataTable) {
        $('#tableSuratKeluar, #tableSuratArsip').DataTable({
            responsive: true,
            language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
            columnDefs: [
                { targets: [0, 1], orderable: false }
            ]
        });

        $('a[data-toggle="tab"]').on('shown.bs.tab', function() {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust().responsive.recalc();
        });
    }

    // Hapus Surat via delegated event
    $(document).on('click', '.btn-delete-surat', function(e) {
        e.preventDefault();
        let id = $(this).data('id');
        let nomor = $(this).data('nomor');
        Swal.fire({
            title: 'Hapus Surat Keluar?',
            text: 'Surat nomor "' + nomor + '" akan dihapus permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('<?= base_url('backend/administrasi/surat-keluar/delete') ?>/' + id, function(res) {
                    if (res.success) {
                        Swal.fire('Terhapus', res.message, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                }, 'json');
            }
        });
    });

    $(document).on('click', '.btn-ubah-status', function() {
        let id = $(this).data('id');
        let newStatus = $(this).data('status');
        let nomor = $(this).data('nomor');

        let labelMap = {
            'Final': 'Final (tanpa watermark)',
            'Draft': 'Draft (watermark DRAFT)',
            'Dibatalkan': 'Dibatalkan / Ditarik (watermark DIBATALKAN)',
            'Diarsipkan': 'Diarsipkan (tidak dapat dilihat secara publik)'
        };

        Swal.fire({
            title: 'Ubah Status Surat?',
            html: 'Surat <b>' + nomor + '</b> akan diubah menjadi <b>' + (labelMap[newStatus] || newStatus) + '</b>.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: newStatus === 'Dibatalkan' ? '#d33' : '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Ubah Status',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('<?= base_url('backend/administrasi/surat-keluar/ubah-status') ?>/' + id, { status: newStatus }, function(res) {
                    if (res.success) {
                        Swal.fire('Berhasil', res.message, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Gagal', res.message || 'Gagal mengubah status.', 'error');
                    }
                }, 'json').fail(function() {
                    Swal.fire('Error', 'Terjadi kesalahan jaringan saat mengubah status.', 'error');
                });
            }
        });
    });

    function requestReviewLink(id, reset, callback) {
        $.post('<?= base_url('backend/administrasi/surat-keluar/review-link') ?>/' + id, { reset: reset ? '1' : '0' }, function(res) {
            if (res.success) {
                callback(res);
            } else {
                Swal.fire('Gagal', res.message || 'Gagal membuat link review.', 'error');
            }
        }, 'json').fail(function() {
            Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
        });
    }

    $(document).on('click', '.btn-wa-review', function() {
        const id = $(this).data('id');
        requestReviewLink(id, false, function(res) {
            window.open(res.whatsappUrl, '_blank');
        });
    });

    $(document).on('click', '.btn-copy-review', function() {
        const id = $(this).data('id');
        requestReviewLink(id, false, function(res) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(res.reviewUrl).then(() => {
                    Swal.fire({
                        title: 'Link Disalin!',
                        html: '<div class="small text-muted mb-2">Berlaku s.d. ' + res.expiredLabel + '</div><input type="text" class="form-control form-control-sm" value="' + res.reviewUrl + '" readonly>',
                        icon: 'success'
                    });
                });
            } else {
                Swal.fire({
                    title: 'Link Review Publik',
                    html: '<div class="small text-muted mb-2">Berlaku s.d. ' + res.expiredLabel + '</div><input type="text" class="form-control form-control-sm" value="' + res.reviewUrl + '" onclick="this.select()" readonly>',
                    icon: 'info'
                });
            }
        });
    });

    $(document).on('click', '.btn-reset-review', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Buat Link Review Baru?',
            text: 'Link review lama akan otomatis tidak berlaku lagi.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Buat Link Baru',
            cancelButtonText: 'Batal'
        }).then((r) => {
            if (!r.isConfirmed) return;
            requestReviewLink(id, true, function(res) {
                Swal.fire({
                    title: 'Link Baru Dibuat!',
                    html: '<p class="small mb-2">Berlaku s.d. <b>' + res.expiredLabel + '</b></p>'
                        + '<input type="text" class="form-control form-control-sm mb-3" value="' + res.reviewUrl + '" onclick="this.select()" readonly>'
                        + '<a href="' + res.whatsappUrl + '" target="_blank" class="btn btn-success btn-sm"><i class="fab fa-whatsapp mr-1"></i> Kirim via WhatsApp</a>',
                    icon: 'success'
                });
            });
        });
    });

    $(document).on('click', '.btn-revoke-review', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Nonaktifkan Link Review?',
            text: 'Link review yang sudah dibagikan tidak akan bisa diakses lagi.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Nonaktifkan',
            cancelButtonText: 'Batal'
        }).then((r) => {
            if (!r.isConfirmed) return;
            $.post('<?= base_url('backend/administrasi/surat-keluar/review-revoke') ?>/' + id, function(res) {
                if (res.success) {
                    Swal.fire('Dinonaktifkan', res.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            }, 'json');
        });
    });

    $(document).on('click', '.btn-info-review, .btn-lihat-catatan-revisi', function() {
        const status     = $(this).data('status') || 'Revisi';
        const idSurat    = $(this).data('id') || '';
        const nomor      = $(this).data('nomor') || '-';
        const hal        = $(this).data('hal') || '-';
        const reviewer   = $(this).data('reviewer') || '-';
        const reviewedAt = $(this).data('reviewed-at') || '-';
        const catatan    = $(this).data('catatan') || '';
        const canEdit    = String($(this).data('can-edit') || '0') === '1';

        const isRevisi   = (status === 'Revisi');
        const badgeHtml  = isRevisi
            ? '<span class="badge badge-warning text-dark px-2 py-1"><i class="fas fa-exclamation-circle mr-1"></i>Perlu Revisi</span>'
            : '<span class="badge badge-success px-2 py-1"><i class="fas fa-check-double mr-1"></i>Disetujui</span>';
        const actorLabel = isRevisi ? 'Direvisi oleh' : 'Disetujui oleh';
        const catatanEsc = catatan
            ? $('<div>').text(catatan).html().replace(/\n/g, '<br>')
            : '<span class="text-muted font-italic">Tidak ada catatan tambahan.</span>';

        const htmlBody = `
            <div class="text-left small">
                <div class="mb-2">${badgeHtml}</div>
                <table class="table table-sm table-borderless mb-2">
                    <tr>
                        <td class="text-muted pl-0" style="width: 115px;">Nomor Surat</td>
                        <td class="font-weight-bold">: ${$('<div>').text(nomor).html()}</td>
                    </tr>
                    <tr>
                        <td class="text-muted pl-0">Perihal</td>
                        <td>: ${$('<div>').text(hal).html()}</td>
                    </tr>
                    <tr>
                        <td class="text-muted pl-0">${actorLabel}</td>
                        <td class="font-weight-bold">: ${$('<div>').text(reviewer).html()}</td>
                    </tr>
                    <tr>
                        <td class="text-muted pl-0">Waktu</td>
                        <td>: ${$('<div>').text(reviewedAt).html()}</td>
                    </tr>
                </table>
                <div class="font-weight-bold mb-1">${isRevisi ? 'Poin / Catatan Revisi:' : 'Catatan Persetujuan:'}</div>
                <div class="p-2 bg-light rounded border" style="max-height: 180px; overflow-y: auto;">${catatanEsc}</div>
            </div>
        `;

        Swal.fire({
            title: isRevisi ? 'Detail Revisi Surat' : 'Detail Persetujuan Surat',
            html: htmlBody,
            icon: isRevisi ? 'warning' : 'success',
            showCancelButton: canEdit && !!idSurat,
            confirmButtonText: 'Tutup',
            cancelButtonText: '<i class="fas fa-edit mr-1"></i> Edit Surat Sekarang',
            cancelButtonColor: '#ffc107',
            reverseButtons: true
        }).then((res) => {
            if (res.dismiss === Swal.DismissReason.cancel && idSurat) {
                window.location.href = '<?= base_url('backend/administrasi/surat-keluar/edit') ?>/' + idSurat;
            }
        });
    });

    let currentPenerimaModalData = { surat: null, items: [] };
    let currentPenerimaSuratId = 0;
    const WA_PENERIMA_STORAGE_KEY = 'tpqsmart_wa_penerima_prefs_v1';

    function saveWaPrefsToStorage() {
        try {
            const prefs = {
                sapaan: $('#waSapaanOverride').val() || 'auto',
                lembagaMode: $('#waLembagaSelect').val() || 'auto',
                lembagaCustom: $('#waLembagaCustomInput').val() || '',
                templateMode: $('input[name="waTemplateMode"]:checked').val() || 'medium',
                customTemplate: $('#waCustomTemplateInput').val() || ''
            };
            localStorage.setItem(WA_PENERIMA_STORAGE_KEY, JSON.stringify(prefs));
        } catch (e) {}
    }

    function restoreWaPrefsFromStorage() {
        try {
            const raw = localStorage.getItem(WA_PENERIMA_STORAGE_KEY);
            if (!raw) return;
            const prefs = JSON.parse(raw);
            if (!prefs || typeof prefs !== 'object') return;

            if (prefs.sapaan && $('#waSapaanOverride option[value="' + prefs.sapaan + '"]').length) {
                $('#waSapaanOverride').val(prefs.sapaan);
            }
            if (prefs.lembagaMode && $('#waLembagaSelect option[value="' + prefs.lembagaMode + '"]').length) {
                $('#waLembagaSelect').val(prefs.lembagaMode);
            }
            if (typeof prefs.lembagaCustom === 'string') {
                $('#waLembagaCustomInput').val(prefs.lembagaCustom);
            }
            $('#waLembagaCustomInput').toggle($('#waLembagaSelect').val() === 'custom');

            if (typeof prefs.customTemplate === 'string') {
                $('#waCustomTemplateInput').val(prefs.customTemplate);
            }
            if (prefs.templateMode) {
                const $radio = $('input[name="waTemplateMode"][value="' + prefs.templateMode + '"]');
                if ($radio.length) {
                    $('#waTemplateModeGroup label').removeClass('active');
                    $radio.prop('checked', true).closest('label').addClass('active');
                    $('#waCustomEditorWrap').toggle(prefs.templateMode === 'custom');
                }
            }
        } catch (e) {}
    }

    restoreWaPrefsFromStorage();

    function resolveWaLembaga(surat) {
        const mode = $('#waLembagaSelect').val() || 'auto';
        const autoName = (surat && surat.lembaga) ? surat.lembaga : 'TPQ Smart';
        if (mode === 'custom') {
            const customVal = ($('#waLembagaCustomInput').val() || '').trim();
            return customVal || autoName;
        }
        if (mode !== 'auto') {
            return mode;
        }
        return autoName;
    }

    function resolveWaSapaan(item) {
        const override = $('#waSapaanOverride').val() || 'auto';
        if (override === 'none') {
            return '';
        }
        if (override !== 'auto') {
            return override;
        }
        return (item && item.sapaan) ? item.sapaan : 'Bapak/Ibu';
    }

    function buildWaMessageByMode(surat, item, mode) {
        const nama = item ? item.nama : 'Bapak/Ibu';
        const sapaan = resolveWaSapaan(item);
        const alreadyHasSapaan = /^(bapak|ibu|ustadz|ustadzah|yth)\b/i.test(String(nama || '').trim());
        const sapaanPrefix = (sapaan && !alreadyHasSapaan) ? (sapaan + ' ') : '';
        const jabatanPlain = (item && item.jabatan) ? item.jabatan : '';
        const jabatan = jabatanPlain ? ' (' + jabatanPlain + ')' : '';
        const viewUrl = item ? item.viewUrl : '';
        const lembaga = resolveWaLembaga(surat);
        const nomor = (surat && surat.nomor) ? surat.nomor : '-';
        const hal = (surat && surat.hal) ? surat.hal : '-';
        const tanggal = (surat && surat.tanggal) ? surat.tanggal : '-';

        if (mode === 'custom') {
            let tpl = $('#waCustomTemplateInput').val() || '';
            return tpl
                .replace(/\{sapaan\}/gi, sapaan)
                .replace(/\{nama\}/gi, nama)
                .replace(/\{jabatan\}/gi, jabatanPlain)
                .replace(/\{lembaga\}/gi, lembaga)
                .replace(/\{nomor\}/gi, nomor)
                .replace(/\{tanggal\}/gi, tanggal)
                .replace(/\{hal\}/gi, hal)
                .replace(/\{link\}/gi, viewUrl);
        }
        if (mode === 'simple') {
            return "Assalamu'alaikum " + sapaanPrefix + nama + ", berikut surat resmi (" + hal + "): " + viewUrl;
        }
        if (mode === 'detail') {
            return "Assalamu'alaikum Wr. Wb.\n"
                + "Kepada Yth. " + sapaanPrefix + "*" + nama + "*" + jabatan + "\n\n"
                + "Dengan hormat, bersama ini kami sampaikan surat resmi dari *" + lembaga + "*:\n"
                + "• *Nomor Surat:* " + nomor + "\n"
                + "• *Tanggal Surat:* " + tanggal + "\n"
                + "• *Perihal:* " + hal + "\n\n"
                + "Mohon berkenan membuka dan mengunduh dokumen surat resmi Anda melalui tautan pribadi berikut:\n"
                + viewUrl + "\n\n"
                + "Terima kasih atas perhatian dan kerja samanya.\n"
                + "Wassalamu'alaikum Wr. Wb.";
        }
        return "Assalamu'alaikum Wr. Wb.\n"
            + "Yth. " + sapaanPrefix + "*" + nama + "*,\n\n"
            + "Berikut kami sampaikan surat resmi dari *" + lembaga + "*:\n"
            + "• *Nomor:* " + nomor + "\n"
            + "• *Perihal:* " + hal + "\n\n"
            + "Silakan buka surat resmi Anda melalui link pribadi berikut:\n"
            + viewUrl;
    }

    function renderWaLivePreview() {
        const mode = $('input[name="waTemplateMode"]:checked').val() || 'medium';
        const items = currentPenerimaModalData.items || [];
        const sampleItem = items.find(it => it.statusKirim !== 'Sudah') || (items.length > 0 ? items[0] : null);
        if (!currentPenerimaModalData.surat || !sampleItem) {
            $('#waLivePreviewBox').text('Belum ada data penerima untuk pratinjau pesan.');
            return;
        }
        $('#waLivePreviewBox').text(buildWaMessageByMode(currentPenerimaModalData.surat, sampleItem, mode));
    }

    $(document).on('change', 'input[name="waTemplateMode"]', function() {
        const mode = $(this).val();
        if (mode === 'custom') {
            if (!$('#waCustomTemplateInput').val().trim()) {
                $('#waCustomTemplateInput').val(
                    "Assalamu'alaikum Yth. {sapaan} *{nama}*,\nBerikut surat resmi *{hal}* (No: {nomor}) dari *{lembaga}*:\n{link}"
                );
            }
            $('#waCustomEditorWrap').slideDown(150);
        } else {
            $('#waCustomEditorWrap').slideUp(150);
        }
        saveWaPrefsToStorage();
        renderWaLivePreview();
    });

    $(document).on('change', '#waSapaanOverride', function() {
        saveWaPrefsToStorage();
        renderWaLivePreview();
    });

    $(document).on('change', '#waLembagaSelect', function() {
        const isCustom = $(this).val() === 'custom';
        $('#waLembagaCustomInput').toggle(isCustom);
        if (isCustom && !$('#waLembagaCustomInput').val().trim() && currentPenerimaModalData.surat) {
            $('#waLembagaCustomInput').val(currentPenerimaModalData.surat.lembaga || '');
        }
        saveWaPrefsToStorage();
        renderWaLivePreview();
    });

    $(document).on('input', '#waLembagaCustomInput', function() {
        saveWaPrefsToStorage();
        renderWaLivePreview();
    });

    $(document).on('input', '#waCustomTemplateInput', function() {
        saveWaPrefsToStorage();
        if ($('input[name="waTemplateMode"]:checked').val() === 'custom') {
            renderWaLivePreview();
        }
    });

    function buildWaUrlWithPhoneAndText(phone, text) {
        let digits = String(phone || '').replace(/[^0-9]/g, '');
        if (digits.startsWith('0')) {
            digits = '62' + digits.slice(1);
        } else if (digits.startsWith('8')) {
            digits = '62' + digits;
        }
        return (digits ? 'https://wa.me/' + digits : 'https://wa.me/') + '?text=' + encodeURIComponent(text);
    }

    function buildPenerimaRowHtml(item, idx, rowNum) {
        const isSent = item.statusKirim === 'Sudah';
        const kirimBadge = isSent
            ? '<span class="badge badge-success"><i class="fas fa-check"></i> Terkirim' + (item.tanggalKirim ? ' (' + item.tanggalKirim + ')' : '') + '</span>'
            : '<span class="badge badge-secondary">Belum dikirim</span>';
        const bacaBadge = item.openedAt
            ? '<small class="d-block text-primary mt-1"><i class="fas fa-eye"></i> Dibuka ' + item.openedAt + ' (' + item.openCount + 'x)</small>'
            : '<small class="d-block text-muted mt-1">Belum dibuka</small>';

        const totalItemsCount = (currentPenerimaModalData.items || []).length;
        const disableDelAttr = totalItemsCount <= 1 ? 'disabled title="Minimal 1 penerima"' : 'title="Hapus penerima & nonaktifkan link"';

        return '<tr data-penerima-id="' + item.id + '" data-item-index="' + idx + '">'
            + '<td class="align-middle text-center row-num">' + rowNum + '</td>'
            + '<td class="align-middle"><strong>' + $('<div>').text(item.nama).html() + '</strong>'
            + (item.jabatan ? '<small class="d-block text-muted">' + $('<div>').text(item.jabatan).html() + '</small>' : '')
            + '</td>'
            + '<td class="align-middle"><input type="text" class="form-control form-control-sm input-no-wa" value="' + $('<div>').text(item.noWa || '').html() + '" placeholder="0812..."></td>'
            + '<td class="align-middle status-cell">' + kirimBadge + bacaBadge + '</td>'
            + '<td class="align-middle text-center">'
            +   '<div class="btn-group btn-group-sm">'
            +     '<button type="button" class="btn ' + (isSent ? 'btn-outline-success' : 'btn-success') + ' btn-send-wa-row" data-id="' + item.id + '" data-item-index="' + idx + '" title="' + (isSent ? 'Kirim Ulang via WhatsApp' : 'Kirim via WhatsApp') + '"><i class="fab fa-whatsapp"></i> ' + (isSent ? 'Ulang' : 'Kirim') + '</button>'
            +     '<button type="button" class="btn btn-outline-primary btn-copy-penerima-link" data-url="' + $('<div>').text(item.viewUrl).html() + '" title="Salin Link"><i class="fas fa-link"></i></button>'
            +     '<a href="' + $('<div>').text(item.viewUrl).html() + '" target="_blank" class="btn btn-outline-secondary" title="Buka Surat"><i class="fas fa-external-link-alt"></i></a>'
            +     '<button type="button" class="btn btn-outline-danger btn-remove-wa-penerima" data-id="' + item.id + '" data-item-index="' + idx + '" ' + disableDelAttr + '><i class="fas fa-trash"></i></button>'
            +   '</div>'
            + '</td>'
            + '</tr>';
    }

    function renderPenerimaGroupedTables() {
        const $tbodyBelum = $('#tablePenerimaBelum tbody');
        const $tbodySudah = $('#tablePenerimaSudah tbody');
        const items = currentPenerimaModalData.items || [];

        let htmlBelum = '';
        let htmlSudah = '';
        let countBelum = 0;
        let countSudah = 0;

        items.forEach(function(item, idx) {
            if (item.statusKirim === 'Sudah') {
                countSudah++;
                htmlSudah += buildPenerimaRowHtml(item, idx, countSudah);
            } else {
                countBelum++;
                htmlBelum += buildPenerimaRowHtml(item, idx, countBelum);
            }
        });

        $('#countBelumDikirim').text(countBelum);
        $('#countSudahDikirim').text(countSudah);

        $tbodyBelum.html(htmlBelum || '<tr><td colspan="5" class="text-center text-success py-3"><i class="fas fa-check-double mr-1"></i> Semua penerima sudah dikirim!</td></tr>');
        $tbodySudah.html(htmlSudah || '<tr><td colspan="5" class="text-center text-muted py-3">Belum ada surat yang dikirim.</td></tr>');
    }

    function loadPenerimaLinksModalData(idSurat, isRefresh) {
        const $tbodyBelum = $('#tablePenerimaBelum tbody');
        const $tbodySudah = $('#tablePenerimaSudah tbody');
        const $refreshBtn = $('#btnRefreshPenerimaModal');
        if (!idSurat) return;

        if (isRefresh) {
            $refreshBtn.prop('disabled', true).find('i').addClass('fa-spin');
        } else {
            currentPenerimaModalData = { surat: null, items: [] };
            $('#waLivePreviewBox').text('Memuat pratinjau pesan...');
            $('#countBelumDikirim, #countSudahDikirim').text('0');
            $tbodyBelum.html('<tr><td colspan="5" class="text-center py-4"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat daftar penerima...</td></tr>');
            $tbodySudah.html('');
        }

        $.get('<?= base_url('backend/administrasi/surat-keluar/penerima-links') ?>/' + idSurat + '?_=' + Date.now(), function(res) {
            if (!res.success) {
                $tbodyBelum.html('<tr><td colspan="5" class="text-center text-danger py-3">' + (res.message || 'Gagal memuat') + '</td></tr>');
                return;
            }
            currentPenerimaModalData = { surat: res.surat, items: res.items || [] };
            const autoLabel = (res.surat && res.surat.lembaga) ? ('Pengirim: Auto (' + res.surat.lembaga + ')') : 'Pengirim: Auto';
            $('#waLembagaSelect option[value="auto"]').text(autoLabel);
            restoreWaPrefsFromStorage();
            renderWaLivePreview();

            const isArsip = (res.surat && res.surat.status === 'Diarsipkan');
            $('#btnOpenKelolaFromWa').toggle(!isArsip);

            $('#modalPenerimaSuratInfo').html(
                '<strong>Nomor:</strong> ' + $('<div>').text(res.surat.nomor).html()
                + ' &bull; <strong>Perihal:</strong> ' + $('<div>').text(res.surat.hal).html()
            );

            renderPenerimaGroupedTables();
            if (isRefresh && typeof Swal !== 'undefined') {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Daftar penerima diperbarui', showConfirmButton: false, timer: 1300 });
            }
        }, 'json').fail(function() {
            $tbodyBelum.html('<tr><td colspan="5" class="text-center text-danger py-3">Gagal memuat data penerima.</td></tr>');
        }).always(function() {
            $refreshBtn.prop('disabled', false).find('i').removeClass('fa-spin');
        });
    }

    $(document).on('click', '.btn-kirim-penerima', function() {
        currentPenerimaSuratId = parseInt($(this).data('id'), 10) || 0;
        $('#tabWaBelumLink').tab('show');
        $('#modalKirimWaPenerima').modal('show');
        loadPenerimaLinksModalData(currentPenerimaSuratId, false);
    });

    $(document).on('click', '#btnRefreshPenerimaModal', function() {
        if (currentPenerimaSuratId > 0) {
            loadPenerimaLinksModalData(currentPenerimaSuratId, true);
        }
    });

    $(document).on('click', '.btn-send-wa-row', function() {
        const $btn = $(this);
        const $row = $btn.closest('tr');
        const idPenerima = $btn.data('id');
        const idx = parseInt($btn.data('item-index'), 10);
        const item = (currentPenerimaModalData.items && currentPenerimaModalData.items[idx]) || null;
        const mode = $('input[name="waTemplateMode"]:checked').val() || 'medium';
        const noWa = $row.find('.input-no-wa').val().trim();
        const waText = buildWaMessageByMode(currentPenerimaModalData.surat, item, mode);
        const waUrl = buildWaUrlWithPhoneAndText(noWa, waText);

        window.open(waUrl, '_blank');

        $.post('<?= base_url('backend/administrasi/surat-keluar/mark-sent') ?>/' + idPenerima, { no_wa: noWa }, function(res) {
            if (res.success && item) {
                item.statusKirim = 'Sudah';
                item.tanggalKirim = res.tanggalKirim;
                item.noWa = noWa;
                renderPenerimaGroupedTables();
            }
        }, 'json');
    });

    $(document).on('click', '.btn-copy-penerima-link', function() {
        const url = $(this).data('url');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(() => {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Link penerima disalin', showConfirmButton: false, timer: 1800 });
            });
        } else {
            Swal.fire({ title: 'Link Penerima', html: '<input type="text" class="form-control form-control-sm" value="' + url + '" onclick="this.select()" readonly>' });
        }
    });

    // ---- Modal Tambah / Kelola Tujuan Penerima Surat ----
    let kelolaPenerimaDirty = false;
    let kelolaDbItemsCache = [];
    let kelolaExistingItemsCache = [];

    function normalizeKelolaTipe(raw) {
        const t = String(raw || '').trim().toLowerCase();
        if (t === 'tujuan_master' || t === 'tujuanmaster' || t === 'master') return 'tujuan_master';
        if (t === 'guru') return 'guru';
        if (t === 'wali_santri' || t === 'walisantri' || t === 'wali santri') return 'wali_santri';
        if (t === 'santri') return 'santri';
        return t;
    }

    function isAlreadyInKelolaExisting(dbItem, sourceType) {
        if (!Array.isArray(kelolaExistingItemsCache) || kelolaExistingItemsCache.length === 0) {
            return false;
        }
        const normType = normalizeKelolaTipe(sourceType);
        const dbId = String(dbItem.id ?? '').trim();
        const dbNama = String(dbItem.nama ?? '').trim().toLowerCase();
        const dbWali = String(dbItem.wali ?? '').trim().toLowerCase();

        return kelolaExistingItemsCache.some(function(ex) {
            const exType = normalizeKelolaTipe(ex.tipe);
            const exRef  = String(ex.idRef ?? '').trim();
            const exNama = String(ex.nama ?? '').trim().toLowerCase();

            if (dbId !== '' && exRef !== '' && dbId === exRef && exType === normType) {
                return true;
            }
            if (exNama !== '' && (exNama === dbNama || (dbWali !== '' && exNama === dbWali))) {
                return true;
            }
            return false;
        });
    }

    function escapeHtmlIdx(str) {
        return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function loadKelolaPenerimaExisting(idSurat) {
        $('#tableKelolaPenerimaExisting tbody').html('<tr><td colspan="3" class="text-center text-muted py-2"><i class="fas fa-spinner fa-spin mr-1"></i>Memuat...</td></tr>');
        $.get('<?= base_url('backend/administrasi/surat-keluar/penerima-links') ?>/' + idSurat + '?_=' + Date.now(), function(res) {
            if (!res.success) {
                kelolaExistingItemsCache = [];
                $('#tableKelolaPenerimaExisting tbody').html('<tr><td colspan="3" class="text-center text-danger py-2">Gagal memuat data</td></tr>');
                return;
            }
            const items = res.items || [];
            kelolaExistingItemsCache = items;
            $('#kelolaPenerimaCount').text(items.length);
            if (items.length === 0) {
                $('#tableKelolaPenerimaExisting tbody').html('<tr><td colspan="3" class="text-center text-muted py-2">Belum ada penerima</td></tr>');
                renderKelolaDbList();
                return;
            }
            let rows = '';
            items.forEach(function(it, idx) {
                const disableDel = items.length <= 1 ? 'disabled title="Minimal 1 penerima"' : 'title="Hapus penerima & nonaktifkan link"';
                const stBadge = it.openCount > 0
                    ? '<span class="badge badge-danger ml-1" title="Sudah dilihat ' + it.openCount + 'x">Dilihat ' + it.openCount + 'x</span>'
                    : (it.statusKirim === 'Sudah'
                        ? '<span class="badge badge-warning ml-1">Terkirim</span>'
                        : '<span class="badge badge-success ml-1">Aman</span>');
                rows += '<tr>' +
                    '<td><strong>' + escapeHtmlIdx(it.nama) + '</strong> ' + stBadge + (it.jabatan ? '<br><small class="text-muted">' + escapeHtmlIdx(it.jabatan) + '</small>' : '') + '</td>' +
                    '<td class="align-middle"><span class="badge badge-info">' + escapeHtmlIdx(it.tipe || 'Manual') + '</span></td>' +
                    '<td class="text-center align-middle"><button type="button" class="btn btn-xs btn-danger btn-remove-kelola-penerima" data-id="' + it.id + '" data-idx="' + idx + '" ' + disableDel + '><i class="fas fa-trash"></i></button></td>' +
                '</tr>';
            });
            $('#tableKelolaPenerimaExisting tbody').html(rows);
            renderKelolaDbList();
        }, 'json');
    }

    function loadKelolaDbRecipients() {
        const type = $('#kelolaDbSourceType').val() || 'tujuan_master';
        $('#kelolaDbList').html('<div class="text-center text-muted small py-3"><i class="fas fa-spinner fa-spin mr-1"></i>Memuat daftar...</div>');
        $.get('<?= base_url('backend/administrasi/surat-keluar/ajax-recipients') ?>', { type: type }, function(res) {
            if (!res.success || !Array.isArray(res.data)) {
                $('#kelolaDbList').html('<div class="text-center text-danger small py-2">Gagal memuat daftar penerima</div>');
                return;
            }
            kelolaDbItemsCache = res.data;
            renderKelolaDbList();
        }, 'json');
    }

    function renderKelolaDbList() {
        const q = ($('#kelolaDbSearch').val() || '').trim().toLowerCase();
        const type = $('#kelolaDbSourceType').val() || 'tujuan_master';
        const available = kelolaDbItemsCache.filter(function(item) {
            return !isAlreadyInKelolaExisting(item, type);
        });
        const filtered = available.filter(function(item) {
            if (!q) return true;
            const hay = ((item.nama || '') + ' ' + (item.info || '') + ' ' + (item.jabatan || '') + ' ' + (item.instansi || '')).toLowerCase();
            return hay.indexOf(q) !== -1;
        });
        if (available.length === 0 && kelolaDbItemsCache.length > 0) {
            $('#kelolaDbList').html('<div class="text-center text-success small py-2"><i class="fas fa-check-circle mr-1"></i> Semua data dari sumber ini sudah dimasukkan sebagai penerima.</div>');
            return;
        }
        if (filtered.length === 0) {
            $('#kelolaDbList').html('<div class="text-center text-muted small py-2">Tidak ada data yang cocok</div>');
            return;
        }
        let html = '<div class="row">';
        filtered.forEach(function(item, idx) {
            html += '<div class="col-md-6 mb-1">' +
                '<div class="custom-control custom-checkbox border rounded bg-white p-2 pl-4">' +
                    '<input type="checkbox" class="custom-control-input chk-kelola-db" id="kelolaDbChk_' + idx + '" ' +
                        'data-type="' + escapeHtmlIdx(type) + '" ' +
                        'data-id="' + escapeHtmlIdx(item.id) + '" ' +
                        'data-nama="' + escapeHtmlIdx(item.wali || item.nama) + '" ' +
                        'data-jabatan="' + escapeHtmlIdx(item.jabatan || item.info || '') + '" ' +
                        'data-wa="' + escapeHtmlIdx(item.kontak || '') + '">' +
                    '<label class="custom-control-label small font-weight-bold" for="kelolaDbChk_' + idx + '">' + escapeHtmlIdx(item.nama) + '</label>' +
                    (item.info ? '<div class="text-muted" style="font-size:11px;">' + escapeHtmlIdx(item.info) + '</div>' : '') +
                '</div>' +
            '</div>';
        });
        html += '</div>';
        $('#kelolaDbList').html(html);
    }

    let returnToWaModalAfterKelola = false;

    function openKelolaPenerimaModal(idSurat, nomor, hal) {
        kelolaPenerimaDirty = false;
        $('#kelolaPenerimaSuratId').val(idSurat);
        $('#kelolaPenerimaSuratInfo').html('<strong>Nomor:</strong> ' + escapeHtmlIdx(nomor || '-') + ' &bull; <strong>Perihal:</strong> ' + escapeHtmlIdx(hal || '-'));
        $('#kelolaDbSearch').val('');
        $('#kelolaManualNama').val('');
        $('#kelolaManualJabatan').val('');
        $('#kelolaManualWa').val('');
        $('#modalKelolaPenerima').modal('show');
        loadKelolaPenerimaExisting(idSurat);
        loadKelolaDbRecipients();
    }

    $(document).on('click', '#btnOpenKelolaFromWa', function() {
        if (!currentPenerimaSuratId) return;
        const surat = currentPenerimaModalData.surat || {};
        returnToWaModalAfterKelola = true;
        $('#modalKirimWaPenerima').one('hidden.bs.modal', function() {
            openKelolaPenerimaModal(currentPenerimaSuratId, surat.nomor || '-', surat.hal || '-');
        });
        $('#modalKirimWaPenerima').modal('hide');
    });

    function confirmRemovePenerimaSurat(item, idSurat, onSuccessReload) {
        if (!item || !item.id) return;
        const isSent = item.statusKirim === 'Sudah';
        const openCnt = parseInt(item.openCount || 0, 10) || 0;
        const isOpened = openCnt > 0 || !!item.openedAt;
        const safeNama = escapeHtmlIdx(item.nama || 'Penerima');

        let badgeHtml = '';
        let infoHtml = '';
        let iconType = 'success';
        let confirmText = '<i class="fas fa-trash mr-1"></i> Ya, Hapus Penerima';
        let confirmColor = '#d33';

        if (!isSent && !isOpened) {
            badgeHtml = '<span class="badge badge-success px-3 py-1 mb-2" style="font-size:0.85rem;"><i class="fas fa-shield-alt mr-1"></i> STATUS: AMAN DIHAPUS</span>';
            infoHtml = '<p class="small mb-2">Penerima <strong>' + safeNama + '</strong> <strong>belum dikirim</strong> dan <strong>belum pernah dilihat</strong>.</p>'
                + '<div class="alert alert-light border text-left small mb-0"><i class="fas fa-check-circle text-success mr-1"></i> Aman untuk dihapus permanen dari database penerima surat.</div>';
            iconType = 'question';
        } else if (isSent && !isOpened) {
            badgeHtml = '<span class="badge badge-warning px-3 py-1 mb-2" style="font-size:0.85rem;"><i class="fas fa-exclamation-circle mr-1"></i> STATUS: SUDAH DIKIRIM (BELUM DILIHAT)</span>';
            infoHtml = '<p class="small mb-2">Link surat untuk <strong>' + safeNama + '</strong> sudah dikirim' + (item.tanggalKirim ? ' (' + escapeHtmlIdx(item.tanggalKirim) + ')' : '') + ', namun <strong>belum pernah dibuka/dilihat</strong>.</p>'
                + '<div class="alert alert-warning text-left small mb-0"><i class="fas fa-info-circle mr-1"></i> Menghapus akan menghapus data di database dan <strong>menonaktifkan link</strong> yang sudah terkirim sehingga tidak bisa dibuka lagi.</div>';
            iconType = 'warning';
            confirmText = '<i class="fas fa-trash mr-1"></i> Ya, Hapus &amp; Nonaktifkan Link';
        } else {
            badgeHtml = '<span class="badge badge-danger px-3 py-1 mb-2" style="font-size:0.85rem;"><i class="fas fa-exclamation-triangle mr-1"></i> STATUS: SURAT SUDAH DILIHAT (' + openCnt + 'x)</span>';
            infoHtml = '<p class="small mb-2">Penerima <strong>' + safeNama + '</strong> <strong>sudah membuka/melihat surat</strong> sebanyak <strong>' + openCnt + 'x</strong>' + (item.openedAt ? ' (terakhir ' + escapeHtmlIdx(item.openedAt) + ')' : '') + '.</p>'
                + '<div class="alert alert-danger text-left small mb-0"><i class="fas fa-exclamation-triangle mr-1"></i> Jika tetap dihapus, data penerima dan riwayat buka akan dihapus dari database serta <strong>link yang sudah terkirim akan dinonaktifkan</strong>.</div>';
            iconType = 'warning';
            confirmText = '<i class="fas fa-trash mr-1"></i> Tetap Hapus &amp; Nonaktifkan Link';
        }

        Swal.fire({
            title: 'Konfirmasi Hapus Penerima',
            icon: iconType,
            html: '<div>' + badgeHtml + infoHtml + '</div>',
            showCancelButton: true,
            confirmButtonColor: confirmColor,
            cancelButtonColor: '#6c757d',
            confirmButtonText: confirmText,
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post('<?= base_url('backend/administrasi/surat-keluar/ajax-remove-penerima') ?>/' + item.id, function(res) {
                if (res.success) {
                    kelolaPenerimaDirty = true;
                    if (typeof onSuccessReload === 'function') {
                        onSuccessReload();
                    }
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 2000 });
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menghapus penerima', 'error');
                }
            }, 'json');
        });
    }

    $(document).on('click', '.btn-remove-wa-penerima', function() {
        const idx = parseInt($(this).data('item-index'), 10);
        const item = (currentPenerimaModalData.items && currentPenerimaModalData.items[idx]) || null;
        if (!item) return;
        confirmRemovePenerimaSurat(item, currentPenerimaSuratId, function() {
            loadPenerimaLinksModalData(currentPenerimaSuratId, true);
        });
    });

    $(document).on('click', '.btn-kelola-penerima', function() {
        returnToWaModalAfterKelola = false;
        openKelolaPenerimaModal($(this).data('id'), $(this).data('nomor') || '-', $(this).data('hal') || '-');
    });

    $('#kelolaDbSourceType').on('change', loadKelolaDbRecipients);
    $('#kelolaDbSearch').on('input', renderKelolaDbList);

    $('#btnSubmitTambahDariDb').on('click', function() {
        const idSurat = $('#kelolaPenerimaSuratId').val();
        const selected = [];
        $('.chk-kelola-db:checked').each(function() {
            selected.push({
                tipe: $(this).data('type'),
                id_ref: $(this).data('id'),
                nama: $(this).data('nama'),
                jabatan: $(this).data('jabatan'),
                no_wa: $(this).data('wa')
            });
        });
        if (selected.length === 0) {
            Swal.fire('Pilih Penerima', 'Centang minimal satu penerima dari daftar.', 'warning');
            return;
        }
        const $btn = $(this).prop('disabled', true);
        $.post('<?= base_url('backend/administrasi/surat-keluar/ajax-add-penerima') ?>/' + idSurat, {
            penerimaList: JSON.stringify(selected)
        }, function(res) {
            if (res.success) {
                kelolaPenerimaDirty = true;
                $('.chk-kelola-db:checked').prop('checked', false);
                loadKelolaPenerimaExisting(idSurat);
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 1600 });
            } else {
                Swal.fire('Info', res.message || 'Gagal menambahkan penerima', 'warning');
            }
        }, 'json').always(function() {
            $btn.prop('disabled', false);
        });
    });

    $('#formTambahPenerimaManual').on('submit', function(e) {
        e.preventDefault();
        const idSurat = $('#kelolaPenerimaSuratId').val();
        const nama = ($('#kelolaManualNama').val() || '').trim();
        if (!nama) return;
        const $btn = $('#btnSubmitTambahManual').prop('disabled', true);
        $.post('<?= base_url('backend/administrasi/surat-keluar/ajax-add-penerima') ?>/' + idSurat, {
            nama: nama,
            jabatan: $('#kelolaManualJabatan').val() || '',
            no_wa: $('#kelolaManualWa').val() || ''
        }, function(res) {
            if (res.success) {
                kelolaPenerimaDirty = true;
                $('#kelolaManualNama').val('');
                $('#kelolaManualJabatan').val('');
                $('#kelolaManualWa').val('');
                loadKelolaPenerimaExisting(idSurat);
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 1600 });
            } else {
                Swal.fire('Info', res.message || 'Gagal menambahkan penerima', 'warning');
            }
        }, 'json').always(function() {
            $btn.prop('disabled', false);
        });
    });

    $(document).on('click', '.btn-remove-kelola-penerima', function() {
        const idx = parseInt($(this).data('idx'), 10);
        const item = (kelolaExistingItemsCache && kelolaExistingItemsCache[idx]) || { id: $(this).data('id'), nama: 'Penerima', statusKirim: 'Belum', openCount: 0 };
        const idSurat = $('#kelolaPenerimaSuratId').val();
        confirmRemovePenerimaSurat(item, idSurat, function() {
            loadKelolaPenerimaExisting(idSurat);
        });
    });

    $('#modalKelolaPenerima').on('hidden.bs.modal', function() {
        if (returnToWaModalAfterKelola && currentPenerimaSuratId > 0) {
            returnToWaModalAfterKelola = false;
            $('#modalKirimWaPenerima').modal('show');
            loadPenerimaLinksModalData(currentPenerimaSuratId, true);
        } else if (kelolaPenerimaDirty) {
            location.reload();
        }
    });
});
</script>

<?= $this->endSection(); ?>
