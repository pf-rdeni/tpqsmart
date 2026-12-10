<?php
/**
 * View partial/standalone untuk merender satu item Lampiran (Desain HTML atau Gambar)
 * Digunakan baik di output mPDF maupun di preview HTML (surat_template_pdf.php).
 */
$jenis       = $lampiran['JenisLampiran'] ?? 'Desain';
$judul       = trim($lampiran['JudulLampiran'] ?? '');
$kontenHtml  = $lampiran['KontenHtml'] ?? '';
$pathFile    = $lampiran['PathFile'] ?? '';
$fontFamily  = !empty($template['FontFamily']) ? esc($template['FontFamily']) : 'Times New Roman';
$fontSize    = !empty($template['FontSize']) ? (int)$template['FontSize'] : 12;
$isPdf       = !empty($isPdf);
?>
<?php if ($isPdf): ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: <?= $fontFamily ?>, serif;
            font-size: <?= $fontSize ?>pt;
            color: #000;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }
        .lampiran-header {
            font-weight: bold;
            font-size: <?= $fontSize ?>pt;
            border-bottom: 1.5px solid #000;
            padding-bottom: 4px;
            margin-bottom: 12px;
        }
        .lampiran-body {
            text-align: justify;
            line-height: 1.5;
        }
        .lampiran-body p {
            margin: 0 0 6pt 0;
        }
        .lampiran-body table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
        }
        .lampiran-body table, .lampiran-body th, .lampiran-body td {
            border: 1px solid #000;
        }
        .lampiran-body th, .lampiran-body td {
            padding: 4px 6px;
            vertical-align: top;
        }
        .lampiran-image-wrap {
            text-align: center;
        }
        .lampiran-image-wrap img {
            max-width: 100%;
            height: auto;
        }
    </style>
</head>
<body>
<?php endif; ?>

<?php if ($judul !== ''): ?>
    <div class="lampiran-header"><?= esc($judul) ?></div>
<?php endif; ?>

<?php if ($jenis === 'Desain'): ?>
    <div class="lampiran-body">
        <?= str_replace('<!-- pagebreak -->', '<div style="page-break-before: always;"></div>', $kontenHtml) ?>
    </div>
<?php else: ?>
    <?php
        $fullPath = FCPATH . ltrim($pathFile, '/\\');
        $imgSrc   = '';
        if ($pathFile !== '' && file_exists($fullPath)) {
            $ext    = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            $mime   = ($ext === 'png') ? 'image/png' : (($ext === 'webp') ? 'image/webp' : 'image/jpeg');
            $imgSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($fullPath));
        }
    ?>
    <div class="lampiran-image-wrap">
        <?php if ($imgSrc !== ''): ?>
            <img src="<?= $imgSrc ?>" alt="<?= esc($lampiran['NamaFile'] ?? 'Lampiran') ?>">
        <?php else: ?>
            <p style="color:#888;">File gambar lampiran tidak ditemukan.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($isPdf): ?>
</body>
</html>
<?php endif; ?>
