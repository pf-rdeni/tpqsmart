<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review & Persetujuan Surat - TPQ Smart</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background: #f1f5f9;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            padding-bottom: 40px;
        }
        .review-topbar {
            background: #1e293b;
            color: #fff;
            padding: 12px 16px;
            position: sticky;
            top: 0;
            z-index: 1020;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
        }
        .preview-shell {
            background: #cbd5e1;
            border-radius: 10px;
            padding: 12px;
            overflow: hidden;
            box-shadow: inset 0 1px 4px rgba(0,0,0,0.12);
        }
        .preview-iframe-wrap {
            width: 100%;
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
        }
        #previewSizeBox {
            margin: 0 auto;
            overflow: hidden;
        }
        #previewZoomStage {
            transform-origin: top left;
        }
        #suratPreviewFrame {
            border: none;
            background: transparent;
            width: 840px;
            min-height: 950px;
            display: block;
        }
        .action-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
        }
    </style>
</head>
<body>

<div class="review-topbar">
    <div class="container d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <div>
            <div class="font-weight-bold" style="font-size: 1rem;">
                <i class="fas fa-file-signature text-warning mr-1"></i> Review & Persetujuan Surat
            </div>
            <?php if (!empty($valid) && !empty($surat)): ?>
                <small class="text-light opacity-75">
                    <?= esc($tpq['NamaTpq'] ?? 'TPQ Smart') ?> &bull; No: <strong><?= esc($surat['NomorSurat'] ?: 'Belum Bernomor') ?></strong>
                </small>
            <?php endif; ?>
        </div>
        <?php if (!empty($valid) && empty($requirePin) && !empty($surat)): ?>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <?php if ($surat['Status'] === 'Final'): ?>
                    <span class="badge badge-success px-3 py-2"><i class="fas fa-check-circle mr-1"></i> FINAL</span>
                <?php elseif ($surat['Status'] === 'Dibatalkan'): ?>
                    <span class="badge badge-danger px-3 py-2"><i class="fas fa-ban mr-1"></i> DIBATALKAN</span>
                <?php else: ?>
                    <span class="badge badge-warning px-3 py-2"><i class="fas fa-edit mr-1"></i> DRAFT</span>
                <?php endif; ?>
                <a href="<?= base_url('surat/review/' . $token . '/pdf') ?>" target="_blank" class="btn btn-sm btn-outline-light">
                    <i class="fas fa-file-pdf mr-1"></i> PDF
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="container mt-3">
    <?php if (empty($valid)): ?>
        <div class="card action-card mx-auto mt-5" style="max-width: 520px;">
            <div class="card-body text-center py-5">
                <i class="fas fa-link fa-3x text-danger mb-3"></i>
                <h4 class="font-weight-bold text-dark"><?= esc($errorTitle ?? 'Link Tidak Valid') ?></h4>
                <p class="text-muted mb-0"><?= esc($errorMessage ?? 'Link review surat tidak dapat dibuka.') ?></p>
            </div>
        </div>
    <?php elseif (!empty($requirePin)): ?>
        <div class="card action-card mx-auto mt-5" style="max-width: 420px;">
            <div class="card-body p-4">
                <div class="text-center mb-3">
                    <i class="fas fa-lock fa-2x text-primary mb-2"></i>
                    <h5 class="font-weight-bold mb-1">Masukkan Kode PIN</h5>
                    <p class="text-muted small mb-0">Surat ini dilindungi PIN oleh pengirim.</p>
                </div>
                <form id="formPin">
                    <div class="form-group">
                        <input type="password" class="form-control form-control-lg text-center" id="inputPin" name="pin" placeholder="••••" autocomplete="off" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block font-weight-bold">
                        <i class="fas fa-unlock mr-1"></i> Buka Preview Surat
                    </button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <!-- Info Ringkas Surat -->
        <div class="card action-card mb-3">
            <div class="card-body py-3">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="text-muted small">Perihal Surat</div>
                        <h5 class="font-weight-bold mb-1 text-dark"><?= esc($surat['Hal'] ?: '-') ?></h5>
                        <div class="small text-secondary">
                            <span class="mr-3"><i class="fas fa-hashtag mr-1"></i> <?= esc($surat['NomorSurat'] ?: 'Belum bernomor') ?></span>
                            <span class="mr-3"><i class="fas fa-calendar-alt mr-1"></i> <?= !empty($surat['Tanggal']) ? date('d/m/Y', strtotime($surat['Tanggal'])) : '-' ?></span>
                            <?php if (!empty($lampiranList)): ?>
                                <span><i class="fas fa-paperclip mr-1"></i> <?= count($lampiranList) ?> Lampiran</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-right mt-2 mt-md-0">
                        <?php if (($surat['ReviewStatus'] ?? '') === 'Disetujui'): ?>
                            <span class="badge badge-success p-2"><i class="fas fa-check-double mr-1"></i> Disetujui oleh <?= esc($surat['ReviewedBy'] ?: '-') ?></span>
                        <?php elseif (($surat['ReviewStatus'] ?? '') === 'Revisi'): ?>
                            <span class="badge badge-warning p-2"><i class="fas fa-comment-dots mr-1"></i> Catatan Revisi Terkirim</span>
                        <?php else: ?>
                            <span class="badge badge-info p-2"><i class="fas fa-hourglass-half mr-1"></i> Menunggu Persetujuan</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!empty($surat['ReviewCatatan'])): ?>
                    <div class="alert alert-<?= ($surat['ReviewStatus'] ?? '') === 'Revisi' ? 'warning' : 'success' ?> mt-2 mb-0 py-2 small">
                        <strong>Catatan (<?= esc($surat['ReviewedBy'] ?: 'Reviewer') ?>):</strong> <?= esc($surat['ReviewCatatan']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Preview Surat -->
        <div class="preview-shell mb-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-2 px-1" style="gap: 8px;">
                <small class="text-dark font-weight-bold"><i class="fas fa-eye mr-1"></i> Pratinjau Dokumen Surat</small>
                <?php if (!empty($penerima) && count($penerima) > 1):
                    $curIdx = (int) ($penerimaIdx ?? 0);
                    $totalP = count($penerima);
                    $prevIdx = ($curIdx - 1 + $totalP) % $totalP;
                    $nextIdx = ($curIdx + 1) % $totalP;
                ?>
                    <div class="d-flex align-items-center" style="gap: 4px;">
                        <a href="?penerima=<?= $prevIdx ?>" class="btn btn-light btn-sm" title="Penerima Sebelumnya"><i class="fas fa-chevron-left"></i></a>
                        <select class="form-control form-control-sm" style="max-width: 220px;" onchange="window.location.href='?penerima=' + this.value">
                            <?php foreach ($penerima as $idx => $pr): ?>
                                <option value="<?= $idx ?>" <?= $idx === $curIdx ? 'selected' : '' ?>>
                                    <?= ($idx + 1) . '/' . $totalP . ': ' . esc($pr['NamaPenerima'] ?? '-') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <a href="?penerima=<?= $nextIdx ?>" class="btn btn-light btn-sm" title="Penerima Berikutnya"><i class="fas fa-chevron-right"></i></a>
                    </div>
                <?php endif; ?>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-light" id="btnZoomOut" title="Perkecil"><i class="fas fa-search-minus"></i></button>
                    <button type="button" class="btn btn-light" id="btnZoomFit" title="Sesuaikan Layar">Fit <span id="zoomPctLabel" class="text-muted"></span></button>
                    <button type="button" class="btn btn-light" id="btnZoomIn" title="Perbesar"><i class="fas fa-search-plus"></i></button>
                </div>
            </div>
            <div class="preview-iframe-wrap" id="previewIframeWrap">
                <div id="previewSizeBox">
                    <div id="previewZoomStage">
                        <iframe id="suratPreviewFrame" srcdoc="<?= esc($previewHtml) ?>"></iframe>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Persetujuan -->
        <?php if ($surat['Status'] === 'Draft'): ?>
            <div class="card action-card border-top border-primary" style="border-top-width: 4px !important;">
                <div class="card-body">
                    <h5 class="font-weight-bold mb-3"><i class="fas fa-check-square text-primary mr-2"></i>Keputusan Persetujuan</h5>
                    <div class="row">
                        <div class="col-md-4">
                            <?php
                            $autoApproverNama = $defaultApprover['nama'] ?? '';
                            $autoApproverJab  = $defaultApprover['jabatan'] ?? '';
                            $reviewedByVal    = !empty($surat['ReviewedBy']) ? $surat['ReviewedBy'] : $autoApproverNama;
                            ?>
                            <div class="form-group">
                                <label class="font-weight-bold small">Nama Penyetuju / Pimpinan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="reviewedBy" placeholder="Contoh: Kepala TPQ / Ketua" value="<?= esc($reviewedByVal) ?>">
                                <?php if ($autoApproverNama !== ''): ?>
                                    <small class="form-text text-muted">
                                        Otomatis level tertinggi: <strong><?= esc($autoApproverNama) ?></strong><?= $autoApproverJab !== '' ? ' (' . esc($autoApproverJab) . ')' : '' ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label class="font-weight-bold small">Catatan Persetujuan / Revisi <span class="text-muted">(wajib diisi jika minta revisi)</span></label>
                                <textarea class="form-control" id="reviewCatatan" rows="2" placeholder="Tulis catatan di sini jika ada koreksi redaksi, nomor, atau tujuan..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-end" style="gap: 10px;">
                        <button type="button" class="btn btn-warning font-weight-bold px-4" id="btnRevise">
                            <i class="fas fa-edit mr-1"></i> Minta Revisi
                        </button>
                        <button type="button" class="btn btn-success font-weight-bold px-4" id="btnApprove">
                            <i class="fas fa-check-circle mr-1"></i> Setujui & Release Final
                        </button>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-<?= $surat['Status'] === 'Final' ? 'success' : 'danger' ?> text-center shadow-sm">
                <i class="fas fa-info-circle mr-1"></i>
                Surat ini sudah berstatus <strong><?= esc($surat['Status']) ?></strong>. Halaman ini dalam mode hanya-baca.
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(function() {
    <?php if (!empty($requirePin)): ?>
    $('#formPin').on('submit', function(e) {
        e.preventDefault();
        $.post('<?= base_url('surat/review/' . $token . '/verify-pin') ?>', { pin: $('#inputPin').val() }, function(res) {
            if (res.success) {
                location.reload();
            } else {
                Swal.fire('PIN Salah', res.message || 'Kode PIN tidak sesuai.', 'error');
            }
        }, 'json');
    });
    <?php elseif (!empty($valid)): ?>
    let currentScale = 1;
    let naturalWidth = 840;
    let naturalHeight = 1150;
    const frame = document.getElementById('suratPreviewFrame');
    const wrap = document.getElementById('previewIframeWrap');
    const sizeBox = document.getElementById('previewSizeBox');
    const stage = document.getElementById('previewZoomStage');
    const pctLabel = document.getElementById('zoomPctLabel');

    function measureFrame() {
        try {
            const doc = frame.contentDocument || frame.contentWindow.document;
            if (doc && doc.body) {
                naturalWidth = Math.max(doc.documentElement.scrollWidth || 0, doc.body.scrollWidth || 0, 840);
                naturalHeight = Math.max(doc.documentElement.scrollHeight || 0, doc.body.scrollHeight || 0, 1000);
                frame.style.width = naturalWidth + 'px';
                frame.style.height = naturalHeight + 'px';
                stage.style.width = naturalWidth + 'px';
                stage.style.height = naturalHeight + 'px';
            }
        } catch (err) {}
    }

    function applyZoom(scale) {
        currentScale = Math.max(0.3, Math.min(1.5, scale));
        if (!frame || !stage || !sizeBox) return;
        measureFrame();
        stage.style.transform = 'scale(' + currentScale + ')';
        sizeBox.style.width = Math.round(naturalWidth * currentScale) + 'px';
        sizeBox.style.height = Math.round(naturalHeight * currentScale) + 'px';
        if (pctLabel) {
            pctLabel.textContent = '(' + Math.round(currentScale * 100) + '%)';
        }
    }

    function fitToWidth() {
        if (!wrap) return;
        measureFrame();
        const avail = Math.max(wrap.clientWidth - 4, 240);
        const fitScale = avail < naturalWidth ? (avail / naturalWidth) : 1;
        applyZoom(fitScale);
    }

    if (frame) {
        frame.addEventListener('load', function() {
            setTimeout(fitToWidth, 200);
        });
        window.addEventListener('resize', fitToWidth);
    }
    $('#btnZoomOut').on('click', () => applyZoom(currentScale - 0.12));
    $('#btnZoomIn').on('click', () => applyZoom(currentScale + 0.12));
    $('#btnZoomFit').on('click', fitToWidth);

    function submitDecision(action) {
        const reviewedBy = $('#reviewedBy').val().trim();
        const catatan = $('#reviewCatatan').val().trim();

        if (!reviewedBy) {
            Swal.fire('Nama Wajib Diisi', 'Mohon isi Nama Penyetuju / Pimpinan terlebih dahulu.', 'warning');
            return;
        }
        if (action === 'revise' && !catatan) {
            Swal.fire('Catatan Wajib Diisi', 'Mohon tuliskan catatan revisi agar pembuat surat tahu bagian yang perlu diperbaiki.', 'warning');
            return;
        }

        const isApprove = action === 'approve';
        Swal.fire({
            title: isApprove ? 'Setujui & Release Final?' : 'Kirim Permintaan Revisi?',
            text: isApprove
                ? 'Status surat akan berubah menjadi FINAL dan watermark DRAFT akan dihapus.'
                : 'Catatan revisi akan dikirim ke pembuat surat dan status tetap DRAFT.',
            icon: isApprove ? 'question' : 'warning',
            showCancelButton: true,
            confirmButtonColor: isApprove ? '#28a745' : '#e0a800',
            confirmButtonText: isApprove ? 'Ya, Setujui & Release' : 'Ya, Kirim Revisi',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.post('<?= base_url('surat/review/' . $token . '/submit') ?>', {
                action: action,
                reviewed_by: reviewedBy,
                catatan: catatan
            }, function(res) {
                if (res.success) {
                    Swal.fire('Berhasil', res.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal memproses persetujuan.', 'error');
                }
            }, 'json').fail(function() {
                Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
            });
        });
    }

    $('#btnApprove').on('click', () => submitDecision('approve'));
    $('#btnRevise').on('click', () => submitDecision('revise'));
    <?php endif; ?>
});
</script>
</body>
</html>
