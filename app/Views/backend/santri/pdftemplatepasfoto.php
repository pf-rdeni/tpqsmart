<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Pas Foto Santri</title>
    <style>
        <?php
        $gapCm = isset($gapCm) ? (float) $gapCm : 0.3;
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

        .group-wrap {
            margin-bottom: <?= number_format($gapCm, 2, '.', '') ?>cm;
        }

        .group-wrap:last-child {
            margin-bottom: 0;
        }

        table.pasfoto-grid {
            border-collapse: separate;
            border-spacing: <?= number_format($gapCm, 2, '.', '') ?>cm <?= number_format($gapCm, 2, '.', '') ?>cm;
            margin: 0 auto;
        }

        table.pasfoto-grid tr {
            page-break-inside: avoid;
        }

        table.pasfoto-grid td.pasfoto-cell {
            padding: 0;
            margin: 0;
            vertical-align: top;
            text-align: center;
        }

        .pasfoto-box {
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
            object-fit: cover;
            display: block;
        }

        .pasfoto-empty {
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
    <?php foreach ($sizeGroups ?? [] as $group): ?>
        <?php
        $w = number_format((float) ($group['w'] ?? 3.0), 2, '.', '');
        $h = number_format((float) ($group['h'] ?? 4.0), 2, '.', '');
        $cols = max(1, (int) ($group['cols'] ?? 5));
        $pageRows = array_chunk($group['items'] ?? [], $cols);
        ?>
        <div class="group-wrap">
            <table class="pasfoto-grid">
                <?php foreach ($pageRows as $rowItems): ?>
                    <tr>
                        <?php foreach ($rowItems as $item): ?>
                            <td class="pasfoto-cell" style="width: <?= $w ?>cm;">
                                <div class="pasfoto-box" style="width: <?= $w ?>cm; height: <?= $h ?>cm;">
                                    <?php if (!empty($item['fotoBase64'])): ?>
                                        <img src="<?= $item['fotoBase64'] ?>" alt="Pas Foto" style="width: <?= $w ?>cm; height: <?= $h ?>cm;">
                                    <?php else: ?>
                                        <div class="pasfoto-empty" style="width: <?= $w ?>cm; height: <?= $h ?>cm;">
                                            <div class="pasfoto-empty-inner">Belum ada foto</div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php if ($showName): ?>
                                    <div class="pasfoto-caption" style="width: <?= $w ?>cm;">
                                        <?= esc(ucwords(strtolower((string) ($item['namaSantri'] ?? '-')))) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <?php for ($e = count($rowItems); $e < $cols; $e++): ?>
                            <td class="pasfoto-cell" style="width: <?= $w ?>cm;"></td>
                        <?php endfor; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endforeach; ?>
</body>

</html>
