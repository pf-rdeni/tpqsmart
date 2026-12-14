<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lampiran Berkas - <?= esc($guru['Nama'] ?? '') ?></title>
    <style>
        @page {
            margin: 0;
            padding: 0;
            size: A4 portrait;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            color: #000;
            background: #fff;
            padding: 0;
            margin: 0;
        }

        .page {
            width: 210mm;
            padding: 10mm;
            margin: 0 auto;
            background: #fff;
            page-break-after: always;
        }

        .page:last-child {
            page-break-after: auto;
        }

        .header {
            text-align: center;
            margin-bottom: 14px;
            padding-bottom: 8px;
            border-bottom: 2px solid #000;
        }

        .header h2 {
            font-size: 15px;
            font-weight: bold;
            margin-bottom: 2px;
        }

        .lampiran-item {
            margin-bottom: 16px;
            page-break-inside: avoid;
            text-align: center;
        }

        .image-label {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 6px;
            text-align: center;
        }

        .image-wrapper {
            border: 2px solid #000;
            padding: 4px;
            background: #fff;
            display: inline-block;
            max-width: 100%;
        }

        .image-wrapper img {
            height: auto;
            display: block;
            margin: 0 auto;
        }

        .fullpage-section {
            width: 100%;
            text-align: center;
        }

        .fullpage-section .image-wrapper {
            max-width: 190mm;
        }

        .fullpage-section .image-wrapper img {
            max-width: 100%;
            max-height: 252mm;
            width: auto;
            height: auto;
        }

        @media print {
            .page {
                margin: 0;
                padding: 10mm;
            }
        }
    </style>
</head>

<body>
    <?php
    $printItems = $printItems ?? [];
    $inlineItems = [];
    $fullPageItems = [];
    foreach ($printItems as $it) {
        if (($it['pageMode'] ?? 'inline') === 'new_page') {
            $fullPageItems[] = $it;
        } else {
            $inlineItems[] = $it;
        }
    }
    $nomor = 1;
    ?>

    <?php if (!empty($inlineItems)): ?>
        <div class="page">
            <div class="header">
                <h2><?= strtoupper('lampiran berkas - ' . ($guru['Nama'] ?? '')) ?></h2>
            </div>

            <?php
            $inlineCount = count($inlineItems);
            // Bagi tinggi bersih halaman 1 (~235mm) agar semua item inline (mis. KTP + BPR) tetap muat 1 lembar
            $inlineMaxHeightMm = $inlineCount > 1 ? max(65, (int)floor(235 / $inlineCount) + ($inlineCount === 2 ? 45 : 0)) : 245;
            foreach ($inlineItems as $item):
                $wMm = max(40, min(190, (int)($item['widthMm'] ?? 120)));
            ?>
                <div class="lampiran-item">
                    <div class="image-label">
                        <?= $nomor++ ?>. <?= esc($item['label']) ?>
                        <?php if (!empty($item['sublabel'])): ?>
                            <br><span style="font-size: 11px; font-weight: normal;"><?= esc($item['sublabel']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="image-wrapper" style="max-width: <?= $wMm + 4 ?>mm;">
                        <img src="<?= $item['dataUri'] ?>" alt="<?= esc($item['label']) ?>" style="max-width: <?= $wMm ?>mm; max-height: <?= $inlineMaxHeightMm ?>mm; width: auto; height: auto;">
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php foreach ($fullPageItems as $item):
        $wMm = max(40, min(190, (int)($item['widthMm'] ?? 185)));
    ?>
        <div class="page">
            <div class="header">
                <h2><?= strtoupper('lampiran berkas - ' . ($guru['Nama'] ?? '')) ?></h2>
            </div>

            <div class="fullpage-section">
                <div class="image-label" style="margin-bottom: 10px;">
                    <?= $nomor++ ?>. <?= esc($item['label']) ?>
                    <?php if (!empty($item['sublabel'])): ?>
                        <br><span style="font-size: 11px; font-weight: normal;"><?= esc($item['sublabel']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="image-wrapper" style="max-width: <?= $wMm ?>mm;">
                    <img src="<?= $item['dataUri'] ?>" alt="<?= esc($item['label']) ?>" style="width: <?= $wMm ?>mm; max-width: 100%; max-height: 252mm; height: auto;">
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</body>

</html>
