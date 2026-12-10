<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Tanda Tangan - TPQ Smart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f4f6f9;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            color: #1e293b;
        }
        .verify-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }
        .verify-header {
            background: linear-gradient(135deg, #198754 0%, #146c43 100%);
            color: #fff;
            padding: 20px;
            text-align: center;
        }
        .meta-table td {
            padding: 7px 0;
            vertical-align: top;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 0.92rem;
        }
        .meta-table tr:last-child td {
            border-bottom: none;
        }
        .meta-label {
            width: 125px;
            color: #64748b;
            font-weight: 600;
        }
    </style>
</head>
<body class="py-4 px-2">

    <div class="container" style="max-width: 540px;">
        <div class="card verify-card">
            <!-- Header Status (Hijau = Release/Sah) -->
            <div class="verify-header">
                <i class="fas fa-check-circle fa-2x mb-2"></i>
                <h5 class="fw-bold mb-0">TERVERIFIKASI SAH</h5>
                <small class="opacity-75">Verifikasi Keabsahan Tanda Tangan Elektronik &bull; Sistem Informasi TPQ Smart</small>
            </div>

            <div class="card-body p-4 bg-white">
                <!-- Blok Penanda Tangan -->
                <?php
                $primaryName     = $scannedSigner['Nama'] ?? ($penandaTangan1['Nama'] ?? ($allSigners[0]['nama'] ?? '-'));
                $rawJabatan      = trim((string)($scannedSigner['Jabatan'] ?? ($surat['Jabatan1'] ?? ($allSigners[0]['jabatan'] ?? ''))));
                $isGenericGuru   = in_array(strtoupper($rawJabatan), ['GURU', 'GURU TPQ', '-'], true);
                $primaryJabatan  = $isGenericGuru ? '' : $rawJabatan;
                $primaryInstansi = !empty($scannedSigner['Instansi']) ? $scannedSigner['Instansi'] : ($surat['NamaTpq'] ?? 'Lembaga TPQ');
                $primaryTime     = !empty($scannedSigner['CreatedAt']) ? date('d/m/Y H:i', strtotime($scannedSigner['CreatedAt'])) : (!empty($surat['Tanggal']) ? date('d/m/Y', strtotime($surat['Tanggal'])) : '-');
                ?>
                <div class="p-3 rounded-3 mb-3" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                    <div class="text-success small fw-bold text-uppercase mb-1">
                        <i class="fas fa-signature me-1"></i> Ditandatangani Secara Sah Oleh
                    </div>
                    <div class="fw-bold fs-5 text-dark lh-sm"><?= esc($primaryName) ?></div>
                    <div class="text-secondary small mt-1">
                        <?= $primaryJabatan !== '' ? esc($primaryJabatan) . ' &bull; ' : '' ?><?= esc($primaryInstansi) ?>
                    </div>
                </div>

                <!-- Blok Info Surat Ringkas -->
                <table class="table table-borderless meta-table mb-3">
                    <tbody>
                        <tr>
                            <td class="meta-label">Nomor Surat</td>
                            <td class="fw-semibold text-dark"><?= esc($surat['NomorSurat'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="meta-label">Tanggal Surat</td>
                            <td><?= !empty($surat['Tanggal']) ? date('d F Y', strtotime($surat['Tanggal'])) : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="meta-label">Perihal</td>
                            <td><?= esc($surat['Hal'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td class="meta-label">Waktu &amp; Kode</td>
                            <td>
                                <span><?= esc($primaryTime) ?></span>
                                <?php if (!empty($scannedSigner['Token'])): ?>
                                    <span class="badge bg-dark font-monospace ms-1"><?= esc($scannedSigner['Token']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <!-- Tombol Opsional Lihat Ringkasan -->
                <div class="text-center">
                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" data-bs-toggle="collapse" data-bs-target="#collapseRingkasan" aria-expanded="false" aria-controls="collapseRingkasan">
                        <i class="fas fa-chevron-down me-1"></i> Lihat Ringkasan
                    </button>
                </div>

                <div class="collapse mt-3" id="collapseRingkasan">
                    <div class="p-3 rounded bg-light border small">
                        <?php if (!empty($surat['TujuanNama'])): ?>
                            <div class="mb-2">
                                <span class="text-muted fw-semibold d-block">Ditujukan Kepada:</span>
                                <span class="text-dark"><?= esc($surat['TujuanNama']) ?><?= !empty($surat['TujuanJabatan']) ? ' (' . esc($surat['TujuanJabatan']) . ')' : '' ?></span>
                            </div>
                        <?php endif; ?>

                        <span class="text-muted fw-semibold d-block mb-1">Penanda Tangan pada Dokumen:</span>
                        <?php if (!empty($allSigners) && is_array($allSigners)): ?>
                            <ul class="list-unstyled mb-0">
                                <?php foreach ($allSigners as $s): ?>
                                    <?php
                                    $isCurrent = (!empty($scannedSigner['Token']) && ($s['token_10'] ?? '') === $scannedSigner['Token']);
                                    $sJab = trim((string)($s['jabatan'] ?? ''));
                                    $sJabDisplay = in_array(strtoupper($sJab), ['GURU', 'GURU TPQ', '-'], true) ? '' : $sJab;
                                    ?>
                                    <li class="d-flex justify-content-between align-items-center py-1 border-bottom">
                                        <div>
                                            <strong class="text-dark"><?= esc($s['nama'] ?: '-') ?></strong>
                                            <?php if ($sJabDisplay !== ''): ?>
                                                <span class="text-muted d-block"><?= esc($sJabDisplay) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($isCurrent || ($s['mode_ttd'] ?? '') === 'QR'): ?>
                                            <span class="badge bg-success">QR Sah</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Manual</span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <ul class="list-unstyled mb-0">
                                <?php if (!empty($penandaTangan1)): ?>
                                    <li class="py-1"><?= esc($penandaTangan1['Nama'] ?? '-') ?> (<?= esc($surat['Jabatan1'] ?? 'Penanda Tangan 1') ?>)</li>
                                <?php endif; ?>
                                <?php if (!empty($penandaTangan2)): ?>
                                    <li class="py-1"><?= esc($penandaTangan2['Nama'] ?? '-') ?> (<?= esc($surat['Jabatan2'] ?? 'Penanda Tangan 2') ?>)</li>
                                <?php endif; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card-footer bg-light text-center py-2">
                <small class="text-muted">Diverifikasi: <?= date('d/m/Y H:i') ?> WIB &bull; TPQ Smart</small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
