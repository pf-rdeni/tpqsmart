<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Resmi - TPQ Smart</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background: #f1f5f9;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            padding-bottom: 40px;
        }
        .doc-topbar {
            background: #14532d;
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
    </style>
</head>
<body>

<div class="doc-topbar">
    <div class="container d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <div>
            <div class="font-weight-bold" style="font-size: 1rem;">
                <i class="fas fa-envelope-open-text text-warning mr-1"></i> Surat Resmi Elektronik
            </div>
            <?php if (!empty($valid) && !empty($surat)): ?>
                <small class="text-light opacity-75">
                    Kepada: <strong><?= esc($penerima['NamaPenerima'] ?? '-') ?></strong> &bull; No: <?= esc($surat['NomorSurat'] ?: '-') ?>
                </small>
            <?php endif; ?>
        </div>
        <?php if (!empty($valid) && !empty($surat)): ?>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <a href="<?= base_url('surat/lihat/' . $token . '/pdf') ?>" target="_blank" class="btn btn-sm btn-warning font-weight-bold text-dark">
                    <i class="fas fa-file-pdf mr-1"></i> Unduh PDF
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="container mt-3">
    <?php if (empty($valid)): ?>
        <?php
        $bType = $bannerType ?? 'danger';
        $icon  = $bType === 'warning' ? 'fa-exclamation-triangle text-warning' : 'fa-ban text-danger';
        ?>
        <div class="card border-0 shadow mx-auto mt-5" style="max-width: 520px; border-radius: 12px;">
            <div class="card-body text-center py-5">
                <i class="fas <?= $icon ?> fa-3x mb-3"></i>
                <h4 class="font-weight-bold text-dark"><?= esc($errorTitle ?? 'Surat Tidak Tersedia') ?></h4>
                <p class="text-muted mb-0"><?= esc($errorMessage ?? 'Link surat tidak dapat dibuka.') ?></p>
            </div>
        </div>
    <?php else: ?>
        <div class="preview-shell">
            <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                <small class="text-dark font-weight-bold"><i class="fas fa-file-alt mr-1"></i> Dokumen Surat</small>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-light" id="btnZoomOut"><i class="fas fa-search-minus"></i></button>
                    <button type="button" class="btn btn-light" id="btnZoomFit">Fit <span id="zoomPctLabel" class="text-muted"></span></button>
                    <button type="button" class="btn btn-light" id="btnZoomIn"><i class="fas fa-search-plus"></i></button>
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
    <?php endif; ?>
</div>

<?php if (!empty($valid)): ?>
<script>
(function() {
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
        applyZoom(avail < naturalWidth ? (avail / naturalWidth) : 1);
    }

    if (frame) {
        frame.addEventListener('load', () => setTimeout(fitToWidth, 200));
        window.addEventListener('resize', fitToWidth);
    }
    document.getElementById('btnZoomOut').addEventListener('click', () => applyZoom(currentScale - 0.12));
    document.getElementById('btnZoomIn').addEventListener('click', () => applyZoom(currentScale + 0.12));
    document.getElementById('btnZoomFit').addEventListener('click', fitToWidth);
})();
</script>
<?php endif; ?>
</body>
</html>
