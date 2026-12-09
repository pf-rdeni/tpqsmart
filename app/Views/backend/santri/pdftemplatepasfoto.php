<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Pas Foto Santri</title>
    <style>
        <?php
        $photoW = isset($photoWidth) ? (float) $photoWidth : 3.0;
        $photoH = isset($photoHeight) ? (float) $photoHeight : 4.0;
        $gapCm = isset($gapCm) ? (float) $gapCm : 0.3;
        $cols = isset($colsPerPage) ? max(1, (int) $colsPerPage) : 5;
        $rows = isset($rowsPerPage) ? max(1, (int) $rowsPerPage) : 5;
        $showCut = !empty($showCutLine);
        $showName = !empty($showNameLabel);
        $labelHeightCm = $showName ? 0.38 : 0.0;
        ?>
        @page {
            margin: 0.5cm 0.4cm;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
            color: #1e293b;
        }

        .page-wrap {
            page-break-after: always;
        }

        .page-wrap:last-child {
            page-break-after: auto;
        }

        table.pasfoto-grid {
            border-collapse: separate;
            border-spacing: <?= number_format($gapCm, 2, '.', '') ?>cm <?= number_format($gapCm, 2, '.', '') ?>cm;
            margin: 0 auto;
        }

        table.pasfoto-grid td.pasfoto-cell {
            padding: 0;
            margin: 0;
            vertical-align: top;
            text-align: center;
            width: <?= number_format($photoW, 2, '.', '') ?>cm;
        }

        .pasfoto-box {
            width: <?= number_format($photoW, 2, '.', '') ?>cm;
            height: <?= number_format($photoH, 2, '.', '') ?>cm;
            overflow: hidden;
            box-sizing: border-box;
            <?php if ($showCut): ?>
            border: 0.6pt dashed #94a3b8;
            <?php else: ?>
            border: none;
            <?php endif; ?>
            background-color: #f8fafc;
        }

        .pasfoto-box img {
            width: <?= number_format($photoW, 2, '.', '') ?>cm;
            height: <?= number_format($photoH, 2, '.', '') ?>cm;
            object-fit: cover;
            display: block;
        }

        .pasfoto-empty {
            width: <?= number_format($photoW, 2, '.', '') ?>cm;
            height: <?= number_format($photoH, 2, '.', '') ?>cm;
            display: table;
            background-color: #f1f5f9;
            color: #64748b;
            font-size: 7pt;
            text-align: center;
        }

        .pasfoto-empty-inner {
            display: table-cell;
            vertical-align: middle;
            padding: 2pt;
        }

        .pasfoto-caption {
            width: <?= number_format($photoW, 2, '.', '') ?>cm;
            height: <?= number_format($labelHeightCm, 2, '.', '') ?>cm;
            line-height: <?= number_format($labelHeightCm, 2, '.', '') ?>cm;
            font-size: 6.5pt;
            color: #334155;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 1pt;
        }
    </style>
</head>

<body>
    <?php
    $perPage = max(1, $cols * $rows);
    $pages = array_chunk($items ?? [], $perPage);
    ?>
    <?php foreach ($pages as $pageItems): ?>
        <div class="page-wrap">
            <table class="pasfoto-grid">
                <?php $pageRows = array_chunk($pageItems, $cols); ?>
                <?php foreach ($pageRows as $rowItems): ?>
                    <tr>
                        <?php foreach ($rowItems as $item): ?>
                            <td class="pasfoto-cell">
                                <div class="pasfoto-box">
                                    <?php if (!empty($item['fotoBase64'])): ?>
                                        <img src="<?= $item['fotoBase64'] ?>" alt="Pas Foto">
                                    <?php else: ?>
                                        <div class="pasfoto-empty">
                                            <div class="pasfoto-empty-inner">Belum ada foto</div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php if ($showName): ?>
                                    <div class="pasfoto-caption">
                                        <?= esc(ucwords(strtolower((string) ($item['namaSantri'] ?? '-')))) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <?php for ($e = count($rowItems); $e < $cols; $e++): ?>
                            <td class="pasfoto-cell"></td>
                        <?php endfor; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endforeach; ?>
</body>

</html>
