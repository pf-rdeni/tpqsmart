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
                        </select>

                        <button type="submit" class="btn btn-outline-secondary btn-sm mr-2">
                            <i class="fas fa-filter mr-1"></i> Terapkan
                        </button>
                        <a href="<?= base_url('backend/administrasi/surat-keluar') ?>" class="btn btn-link btn-sm text-muted">
                            Reset
                        </a>
                    </form>
                </div>

                <div class="card-body">
                    <table class="table table-bordered table-striped table-hover" id="tableSuratKeluar">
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
                            <?php $no = 1; foreach ($suratList as $s): ?>
                                <tr>
                                    <td class="text-center"><?= $no++ ?></td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <?php if ($s['Status'] === 'Draft'): ?>
                                                <button type="button" class="btn btn-success btn-sm shadow-sm btn-wa-review" data-id="<?= $s['Id'] ?>" title="Kirim Link Review Draft via WhatsApp">
                                                    <i class="fab fa-whatsapp"></i>
                                                </button>
                                            <?php endif; ?>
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
                                                        <i class="fab fa-whatsapp mr-2"></i> Kirim Review via WA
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

                                                <div class="dropdown-divider"></div>

                                                <!-- Hapus Surat -->
                                                <a class="dropdown-item text-danger btn-delete-surat" href="javascript:void(0)" data-id="<?= $s['Id'] ?>" data-nomor="<?= esc($s['NomorSurat']) ?>">
                                                    <i class="fas fa-trash-alt mr-2"></i> Hapus Surat
                                                </a>
                                            </div>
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
                                            </div>
                                        </div>
                                        <?php if (($s['ReviewStatus'] ?? '') === 'Revisi'): ?>
                                            <div class="mt-1">
                                                <button type="button" class="btn btn-xs btn-outline-warning text-dark btn-lihat-catatan-revisi"
                                                    data-reviewer="<?= esc($s['ReviewedBy'] ?? 'Reviewer') ?>"
                                                    data-catatan="<?= esc($s['ReviewCatatan'] ?? '') ?>">
                                                    <i class="fas fa-comment-dots mr-1"></i> Ada Revisi
                                                </button>
                                            </div>
                                        <?php elseif (($s['ReviewStatus'] ?? '') === 'Disetujui'): ?>
                                            <div class="mt-1">
                                                <small class="text-success font-weight-bold" title="Disetujui oleh <?= esc($s['ReviewedBy'] ?? '-') ?>">
                                                    <i class="fas fa-check-double"></i> Disetujui
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if ($.fn.DataTable) {
        $('#tableSuratKeluar').DataTable({
            responsive: true,
            language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' },
            columnDefs: [
                { targets: [0, 1], orderable: false }
            ]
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
            'Dibatalkan': 'Dibatalkan / Ditarik (watermark DIBATALKAN)'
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

    $(document).on('click', '.btn-lihat-catatan-revisi', function() {
        const reviewer = $(this).data('reviewer');
        const catatan = $(this).data('catatan');
        Swal.fire({
            title: 'Catatan Revisi',
            html: '<div class="text-left"><strong>Dari:</strong> ' + reviewer + '<hr class="my-2"><div class="p-2 bg-light rounded border">' + $('<div>').text(catatan).html() + '</div></div>',
            icon: 'info'
        });
    });
});
</script>

<?= $this->endSection(); ?>
