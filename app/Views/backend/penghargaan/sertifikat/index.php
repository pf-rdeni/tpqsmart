<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>

<div class="container-fluid">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle mr-1"></i> <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-triangle mr-1"></i> <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <!-- Informasi Proses & Hak Akses (Default Collapse) -->
    <div class="card border-info shadow-sm mb-3">
        <div class="card-header bg-light py-2 px-3 d-flex align-items-center justify-content-between" style="cursor: pointer;" data-toggle="collapse" data-target="#guideSertifikatCollapse" aria-expanded="false" aria-controls="guideSertifikatCollapse">
            <span class="text-sm font-weight-bold text-info">
                <i class="fas fa-info-circle mr-1"></i> Panduan Proses, Hak Akses &amp; Aturan Halaman Daftar Sertifikat
            </span>
            <button type="button" class="btn btn-xs btn-outline-info ml-auto">
                <i class="fas fa-chevron-down mr-1"></i> Detail
            </button>
        </div>
        <div id="guideSertifikatCollapse" class="collapse">
            <div class="card-body py-2 px-3 text-sm bg-white">
                <p class="mb-1"><strong>Proses yang Dapat Dilakukan:</strong></p>
                <ul class="pl-3 mb-2">
                    <li><strong>Filter Tahun Ajaran, Semester &amp; Status:</strong> Secara default menampilkan periode tahun ajaran dan semester berjalan. Pilih <em>Semua TA</em> atau <em>Semua Semester</em> untuk melihat arsip periode lainnya.</li>
                    <li><strong>Detail &amp; Penerima:</strong> Melihat daftar penerima, mengganti template sertifikat, serta mengubah tanggal penetapan.</li>
                    <li><strong>Cetak PDF (Semua) &amp; Download ZIP:</strong> Mencetak gabungan semua penerima dalam 1 PDF atau 1 PDF per santri dalam ZIP. Nilai &amp; kehadiran otomatis disinkronkan dari data sumber terbaru sebelum dicetak.</li>
                    <li><strong>Release Final:</strong> Merilis batch berstatus <em>Draft</em> menjadi <em>Final</em> agar sertifikat muncul di Portal Santri.</li>
                    <li><strong>Batalkan Batch &amp; Aktifkan Kembali:</strong> Membatalkan batch sementara (sembunyi dari Portal Santri, jenis penghargaan bisa di-generate ulang) dan mengaktifkannya kembali ke status <em>Draft</em> jika belum ada batch aktif lain pada jenis &amp; periode yang sama.</li>
                    <li><strong>Hapus Permanen:</strong> Menghapus batch beserta seluruh data penerima, nomor seri, dan token QR secara permanen (wajib konfirmasi checklist).</li>
                </ul>
                <p class="mb-1"><strong>Hak Akses &amp; Aturan Role:</strong></p>
                <ul class="pl-3 mb-0">
                    <li><strong>Admin:</strong> Memiliki akses penuh terhadap seluruh proses termasuk <em>Release</em>, <em>Batalkan</em>, <em>Aktifkan Kembali</em>, dan <em>Hapus Permanen</em>.</li>
                    <li><strong>Operator Lembaga / Kepala TPQ:</strong> Dapat melakukan <em>Generate Baru</em>, <em>Release</em>, <em>Batalkan</em>, <em>Aktifkan Kembali</em>, dan <em>Hapus Permanen</em> khusus untuk batch <strong>milik lembaganya sendiri</strong>.</li>
                    <li><strong>Wali Kelas / Guru:</strong> Hanya dapat melihat detail dan mencetak PDF/ZIP untuk penerima dari <strong>kelas yang diampu</strong> (<em>read-only</em>, tidak dapat me-release, membatalkan, atau menghapus batch).</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap">
            <h3 class="card-title font-weight-bold"><i class="fas fa-certificate text-success mr-2"></i>Daftar Batch Sertifikat Penghargaan</h3>
            <div class="ml-auto d-flex align-items-center flex-wrap">
                <form method="get" class="form-inline mr-2">
                    <select name="tahun_ajaran" class="form-control form-control-sm mr-1" onchange="this.form.submit()" title="Filter Tahun Ajaran">
                        <option value="">Semua TA</option>
                        <?php foreach (($tahunAjaranList ?? []) as $ta): ?>
                            <option value="<?= esc($ta) ?>" <?= ($idTahunAjaran ?? '') === (string) $ta ? 'selected' : '' ?>>
                                TA <?= esc($ta) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="semester" class="form-control form-control-sm mr-1" onchange="this.form.submit()" title="Filter Semester">
                        <option value="">Semua Semester</option>
                        <option value="Ganjil" <?= ($semester ?? '') === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
                        <option value="Genap" <?= ($semester ?? '') === 'Genap' ? 'selected' : '' ?>>Genap</option>
                        <option value="Tahunan" <?= ($semester ?? '') === 'Tahunan' ? 'selected' : '' ?>>Tahunan</option>
                    </select>
                    <select name="status" class="form-control form-control-sm mr-1" onchange="this.form.submit()" title="Filter Status">
                        <option value="">Semua Status</option>
                        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="final" <?= $status === 'final' ? 'selected' : '' ?>>Final (Dirilis)</option>
                        <option value="dibatal" <?= $status === 'dibatal' ? 'selected' : '' ?>>Dibatalkan</option>
                    </select>
                </form>
                <?php if (!empty($roleCtx['isOperatorOrAdmin']) || !empty($roleCtx['isWaliKelas'])): ?>
                    <a href="<?= base_url('backend/penghargaan/generate') ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-magic mr-1"></i> Generate Baru
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0 text-sm">
                    <thead class="thead-light">
                        <tr>
                            <th class="text-center" style="width: 100px;">Aksi</th>
                            <th>Jenis Penghargaan</th>
                            <th>Periode</th>
                            <th>Template</th>
                            <th class="text-center">Penerima</th>
                            <th class="text-center">Status</th>
                            <th>Tgl Generate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($list)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="fas fa-certificate fa-2x mb-2 d-block"></i>
                                    Belum ada batch sertifikat. Klik <strong>Generate Baru</strong> untuk membuat.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($list as $row): ?>
                                <?php
                                $canManageRow = !empty($roleCtx['isOperatorOrAdmin'])
                                    && empty($roleCtx['isGuruOnly'])
                                    && (!empty($isAdmin) || (string) ($row['IdTpq'] ?? '') === (string) ($currentIdTpq ?? ''));
                                $batchLabel = '[' . ($row['Kode'] ?? '') . '] ' . ($row['NamaPenghargaan'] ?? '') . ' (' . ($row['Semester'] ?? '') . ' · TA ' . ($row['IdTahunAjaran'] ?? '') . ')';
                                ?>
                                <tr>
                                    <td class="text-center align-middle">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false">
                                                <i class="fas fa-cog mr-1"></i> Aksi
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-left shadow-sm">
                                                <a class="dropdown-item" href="<?= base_url('backend/penghargaan/sertifikat/detail/' . $row['Id']) ?>">
                                                    <i class="fas fa-list text-info mr-2"></i> Detail &amp; Penerima
                                                </a>
                                                <a class="dropdown-item" href="<?= base_url('backend/penghargaan/sertifikat/cetak-bulk/' . $row['Id']) ?>" target="_blank">
                                                    <i class="fas fa-file-pdf text-danger mr-2"></i> Cetak PDF (Semua)
                                                </a>
                                                <a class="dropdown-item" href="<?= base_url('backend/penghargaan/sertifikat/cetak-zip/' . $row['Id']) ?>">
                                                    <i class="fas fa-file-archive text-secondary mr-2"></i> Download ZIP
                                                </a>
                                                <?php if ($canManageRow): ?>
                                                    <div class="dropdown-divider"></div>
                                                    <?php if ($row['Status'] === 'draft'): ?>
                                                        <form action="<?= base_url('backend/penghargaan/sertifikat/release/' . $row['Id']) ?>" method="post" onsubmit="return confirm('Release sertifikat ini agar terlihat di portal santri?')">
                                                            <?= csrf_field() ?>
                                                            <button type="submit" class="dropdown-item text-success font-weight-bold">
                                                                <i class="fas fa-check mr-2"></i> Release Final
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <?php if ($row['Status'] !== 'dibatal'): ?>
                                                        <form action="<?= base_url('backend/penghargaan/sertifikat/cancel/' . $row['Id']) ?>" method="post" class="form-cancel-batch">
                                                            <?= csrf_field() ?>
                                                            <button type="button" class="dropdown-item text-warning font-weight-bold btn-cancel-batch" data-label="<?= esc($batchLabel) ?>">
                                                                <i class="fas fa-ban mr-2"></i> Batalkan Batch
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form action="<?= base_url('backend/penghargaan/sertifikat/reactivate/' . $row['Id']) ?>" method="post" class="form-reactivate-batch">
                                                            <?= csrf_field() ?>
                                                            <button type="button" class="dropdown-item text-primary font-weight-bold btn-reactivate-batch" data-label="<?= esc($batchLabel) ?>">
                                                                <i class="fas fa-redo mr-2"></i> Aktifkan Kembali
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form action="<?= base_url('backend/penghargaan/sertifikat/delete/' . $row['Id']) ?>" method="post" class="form-delete-batch">
                                                        <?= csrf_field() ?>
                                                        <button type="button" class="dropdown-item text-danger font-weight-bold btn-delete-batch"
                                                            data-label="<?= esc($batchLabel) ?>"
                                                            data-total="<?= (int) $row['TotalPenerima'] ?>">
                                                            <i class="fas fa-trash-alt mr-2"></i> Hapus Permanen
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-light border mr-1"><?= esc($row['Kode']) ?></span>
                                        <strong><?= esc($row['NamaPenghargaan']) ?></strong>
                                    </td>
                                    <td><?= esc($row['Semester']) ?> · TA <?= esc($row['IdTahunAjaran']) ?></td>
                                    <td><?= esc($row['NamaTemplate'] ?? 'Default Aktif') ?></td>
                                    <td class="text-center"><span class="badge badge-info"><?= esc($row['TotalPenerima']) ?> santri</span></td>
                                    <td class="text-center">
                                        <?php if ($row['Status'] === 'final'): ?>
                                            <span class="badge badge-success">Final</span>
                                        <?php elseif ($row['Status'] === 'draft'): ?>
                                            <span class="badge badge-warning">Draft</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Dibatalkan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc(date('d/m/Y H:i', strtotime($row['TanggalGenerate']))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // Konfirmasi Batalkan Batch
    document.querySelectorAll('.btn-cancel-batch').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = this.closest('form');
            const label = this.dataset.label || '';
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Batalkan Batch Sertifikat?',
                    html: '<div class="text-left text-sm">' +
                        '<p class="mb-2">Anda akan membatalkan batch: <strong>' + escapeHtml(label) + '</strong></p>' +
                        '<div class="alert alert-warning py-2 px-3 mb-0">' +
                        '<strong>Dampak Pembatalan:</strong>' +
                        '<ul class="pl-3 mb-0 mt-1">' +
                        '<li>Status berubah menjadi <strong>Dibatalkan</strong> dan sertifikat tidak lagi tampil di portal santri.</li>' +
                        '<li>Data penerima &amp; nomor seri tetap tersimpan dan masih bisa <strong>diaktifkan kembali</strong> kapan saja.</li>' +
                        '<li>Jenis penghargaan ini dapat di-generate ulang pada Tahun Ajaran &amp; Semester yang sama.</li>' +
                        '</ul></div></div>',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-ban mr-1"></i> Ya, Batalkan',
                    cancelButtonText: 'Tutup',
                    confirmButtonColor: '#f39c12'
                }).then(function (res) {
                    if (res.isConfirmed && form) form.submit();
                });
            } else if (confirm('Batalkan batch "' + label + '"? Sertifikat akan disembunyikan dari portal santri namun masih bisa diaktifkan kembali.')) {
                form.submit();
            }
        });
    });

    // Konfirmasi Aktifkan Kembali
    document.querySelectorAll('.btn-reactivate-batch').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = this.closest('form');
            const label = this.dataset.label || '';
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'question',
                    title: 'Aktifkan Kembali Batch?',
                    html: '<div class="text-left text-sm">' +
                        '<p class="mb-2">Batch <strong>' + escapeHtml(label) + '</strong> akan diaktifkan kembali ke status <strong>Draft</strong>.</p>' +
                        '<p class="text-muted mb-0">Setelah aktif, Anda dapat meninjau ulang dan melakukan <em>Release Final</em> agar tampil di portal santri.</p>' +
                        '</div>',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-redo mr-1"></i> Aktifkan Kembali',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#007bff'
                }).then(function (res) {
                    if (res.isConfirmed && form) form.submit();
                });
            } else if (confirm('Aktifkan kembali batch "' + label + '" ke status Draft?')) {
                form.submit();
            }
        });
    });

    // Konfirmasi Hapus Permanen dengan Checklist Wajib
    document.querySelectorAll('.btn-delete-batch').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = this.closest('form');
            const label = this.dataset.label || '';
            const total = this.dataset.total || '0';
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Hapus Permanen Batch Sertifikat?',
                    html: '<div class="text-left text-sm">' +
                        '<p class="mb-2">Batch: <strong>' + escapeHtml(label) + '</strong></p>' +
                        '<div class="alert alert-danger py-2 px-3 mb-3">' +
                        '<strong><i class="fas fa-exclamation-triangle mr-1"></i> Dampak Penghapusan Permanen:</strong>' +
                        '<ul class="pl-3 mb-0 mt-1">' +
                        '<li>Seluruh <strong>' + escapeHtml(total) + ' data penerima</strong>, nomor seri, dan token verifikasi QR akan <strong>dihapus permanen</strong>.</li>' +
                        '<li>Data <strong>tidak dapat dikembalikan</strong> (jika hanya ingin menonaktifkan sementara, gunakan <em>Batalkan Batch</em>).</li>' +
                        '<li>QR verifikasi pada sertifikat yang terlanjur dicetak tidak akan valid lagi.</li>' +
                        '</ul></div>' +
                        '<div class="custom-control custom-checkbox">' +
                        '<input type="checkbox" class="custom-control-input" id="swalDeleteConfirmCb">' +
                        '<label class="custom-control-label font-weight-bold text-danger" for="swalDeleteConfirmCb">Saya memahami dampak di atas dan yakin ingin menghapus permanen.</label>' +
                        '</div></div>',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-trash-alt mr-1"></i> Hapus Permanen',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#dc3545',
                    didOpen: function () {
                        const confirmBtn = Swal.getConfirmButton();
                        const cb = document.getElementById('swalDeleteConfirmCb');
                        if (confirmBtn && cb) {
                            confirmBtn.disabled = true;
                            cb.addEventListener('change', function () {
                                confirmBtn.disabled = !this.checked;
                            });
                        }
                    },
                    preConfirm: function () {
                        const cb = document.getElementById('swalDeleteConfirmCb');
                        if (!cb || !cb.checked) {
                            Swal.showValidationMessage('Silakan centang kotak konfirmasi terlebih dahulu.');
                            return false;
                        }
                        return true;
                    }
                }).then(function (res) {
                    if (res.isConfirmed && form) form.submit();
                });
            } else if (confirm('PERINGATAN: Hapus permanen batch "' + label + '" beserta ' + total + ' data penerima? Tindakan ini tidak dapat dikembalikan!')) {
                form.submit();
            }
        });
    });
});
</script>

<?= $this->endSection(); ?>
