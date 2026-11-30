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

    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap">
            <h3 class="card-title font-weight-bold"><i class="fas fa-certificate text-success mr-2"></i>Daftar Batch Sertifikat Penghargaan</h3>
            <div class="ml-auto d-flex align-items-center">
                <form method="get" class="form-inline mr-2">
                    <select name="status" class="form-control form-control-sm mr-1" onchange="this.form.submit()">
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
                                                <?php if ($row['Status'] === 'draft' && !empty($roleCtx['isOperatorOrAdmin'])): ?>
                                                    <div class="dropdown-divider"></div>
                                                    <form action="<?= base_url('backend/penghargaan/sertifikat/release/' . $row['Id']) ?>" method="post" onsubmit="return confirm('Release sertifikat ini agar terlihat di portal santri?')">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="dropdown-item text-success font-weight-bold">
                                                            <i class="fas fa-check mr-2"></i> Release Final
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

<?= $this->endSection(); ?>
