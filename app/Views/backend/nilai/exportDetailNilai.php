<?php
helper('nilai');

$isExcel = ($format === 'excel');
$paperCss = ($paper === 'A4') ? '21cm 29.7cm' : '21cm 33cm';
$orientationCss = ($orientation === 'portrait') ? 'portrait' : 'landscape';
$fontSizePt = in_array((int)$fontSize, [8, 9, 10], true) ? (int)$fontSize : 9;

if (!function_exists('renderVerticalHeader')) {
    function renderVerticalHeader($label, $isExcel)
    {
        $safe = htmlspecialchars($label);
        if ($isExcel) {
            return '<th class="vertical-th">' . $safe . '</th>';
        }
        return '<th class="vertical-th"><div class="vertical-box"><span class="vertical-text">' . $safe . '</span></div></th>';
    }
}
?>
<!DOCTYPE html>
<html<?= $isExcel ? ' xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"' : '' ?>>
<head>
    <meta charset="UTF-8">
    <title>Detail Nilai Santri - Semester <?= htmlspecialchars($semester) ?></title>
    <?php if ($isExcel): ?>
        <!--[if gte mso 9]>
        <xml>
            <x:ExcelWorkbook>
                <x:ExcelWorksheets>
                    <x:ExcelWorksheet>
                        <x:Name>Detail Nilai</x:Name>
                        <x:WorksheetOptions>
                            <x:DisplayGridlines/>
                            <x:PageSetup>
                                <x:Layout x:Orientation="<?= ucfirst($orientationCss) ?>"/>
                            </x:PageSetup>
                        </x:WorksheetOptions>
                    </x:ExcelWorksheet>
                </x:ExcelWorksheets>
            </x:ExcelWorkbook>
        </xml>
        <![endif]-->
    <?php endif; ?>
    <style>
        @page {
            <?php if ($isExcel): ?>
            size: <?= $paperCss ?> <?= $orientationCss ?>;
            <?php endif; ?>
            margin: 10mm 8mm;
        }
        body {
            font-family: 'Arial Unicode MS', 'DejaVu Sans', Arial, sans-serif;
            font-size: <?= $fontSizePt ?>pt;
            margin: 0;
            padding: 0;
            color: #000;
        }
        .doc-header {
            text-align: center;
            margin-bottom: 8px;
        }
        .doc-header h2 {
            margin: 0;
            font-size: <?= $fontSizePt + 3 ?>pt;
        }
        .doc-header p {
            margin: 2px 0 0 0;
            font-size: <?= $fontSizePt ?>pt;
        }
        .kelas-block {
            margin-bottom: 12px;
        }
        .kelas-title {
            font-weight: bold;
            font-size: <?= $fontSizePt + 1 ?>pt;
            margin: 4px 0 4px 0;
        }
        table.nilai-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.nilai-table thead {
            display: table-header-group;
        }
        table.nilai-table tr {
            page-break-inside: avoid;
        }
        table.nilai-table th,
        table.nilai-table td {
            border: 1px solid #333;
            padding: 2px 3px;
            font-size: <?= $fontSizePt ?>pt;
            vertical-align: middle;
        }
        .col-no {
            width: 20px;
            white-space: nowrap;
        }
        .col-nis {
            width: 52px;
            white-space: nowrap;
        }
        .col-nama {
            min-width: <?= $orientationCss === 'portrait' ? '125px' : '160px' ?>;
            white-space: normal;
        }
        .col-materi-label {
            min-width: <?= $orientationCss === 'portrait' ? '130px' : '170px' ?>;
            white-space: normal;
        }
        .col-score {
            width: 24px;
            white-space: nowrap;
        }
        .col-absensi {
            width: 36px;
            white-space: nowrap;
        }
        table.nilai-table th {
            background-color: #e9ecef;
            font-weight: bold;
            text-align: center;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .text-danger { color: #c00; }
        .summary-row td,
        .summary-row th {
            background-color: #f4f6f9;
            font-weight: bold;
        }
        .vertical-th {
            height: 120px;
            width: 26px;
            padding: 2px 1px !important;
            vertical-align: bottom !important;
            text-align: center;
            <?php if ($isExcel): ?>
            mso-rotate: 90;
            white-space: normal;
            <?php endif; ?>
        }
        <?php if (!$isExcel): ?>
        .vertical-box {
            width: 24px;
            height: 116px;
            margin: 0 auto;
            position: relative;
            overflow: hidden;
        }
        .vertical-text {
            position: absolute;
            left: 1px;
            top: 112px;
            width: 110px;
            height: 22px;
            line-height: 10px;
            font-size: <?= max(6.5, $fontSizePt - 1.5) ?>pt;
            white-space: normal;
            word-wrap: break-word;
            text-align: left;
            transform: rotate(-90deg);
            transform-origin: 0 0;
        }
        <?php endif; ?>
        .page-break {
            page-break-after: always;
        }
        .tie-info-box {
            border: 1px solid #d39e00;
            background-color: #fff8e1;
            padding: 5px 8px;
            margin-top: 4px;
            font-size: <?= max(7.5, $fontSizePt - 0.5) ?>pt;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    <?php
    $kelasKeys = array_keys($selectedKelas);
    $totalKelas = count($kelasKeys);
    $kelasIdx = 0;

    // Tentukan batas kolom vertikal per halaman untuk PDF agar tidak terpotong ke kanan
    if ($orientationCss === 'portrait') {
        $baseMaxCols = 11;
    } elseif ($paper === 'A4') {
        $baseMaxCols = 19;
    } else {
        // F4 Landscape
        $baseMaxCols = 22;
    }

    foreach ($selectedKelas as $kelasId => $namaKelas):
        $kelasIdx++;
        $isAlphabet = getAlphabetKelasSettings($settingNilai, $kelasId)['isAlphabetKelas'] ?? false;
        $kelasTieConfig = $tieConfigPerKelas[$kelasId] ?? ['aktif' => false];
        $showAbsensiTie = !empty($kelasTieConfig['aktif']) && !empty($kelasTieConfig['absensi']['aktif']);

        // Ambil & urutkan materi untuk kelas ini
        $materiSorted = $dataMateri[$kelasId] ?? [];
        if (!empty($materiSorted)) {
            usort($materiSorted, function ($a, $b) {
                return $a->UrutanMateri - $b->UrutanMateri;
            });
        }

        // Ambil santri untuk kelas ini
        $santriList = [];
        foreach ($dataNilai as $row) {
            if (($row['IdKelas'] ?? null) == $kelasId || ($row['Nama Kelas'] ?? '') === $namaKelas) {
                $santriList[] = $row;
            }
        }

        // Hitung kapasitas kolom per halaman untuk model yang dipilih
        $maxCols = $baseMaxCols;
        if ($model === 'a' && $showNis) {
            $maxCols = max(7, $baseMaxCols - 2);
        }

        if ($model === 'a') {
            // +1 untuk kolom Rangking, dan +1 lagi jika Absensi tie-breaker aktif
            $summaryColCount = ($showSummary ? ($isAlphabet ? 1 : 2) : 0) + ($showAbsensiTie ? 1 : 0) + 1;
            $itemsToChunk = $materiSorted;
        } else {
            $summaryColCount = $showSummary ? 1 : 0;
            $itemsToChunk = $santriList;
        }

        if ($isExcel || empty($itemsToChunk)) {
            $chunks = [$itemsToChunk];
        } else {
            $chunks = array_chunk($itemsToChunk, $maxCols);
            $lastIdx = count($chunks) - 1;
            $neededOverflow = (count($chunks[$lastIdx]) + $summaryColCount) - $maxCols;
            if ($neededOverflow > 0 && count($chunks[$lastIdx]) > $neededOverflow) {
                $overflow = array_splice($chunks[$lastIdx], -$neededOverflow);
                $chunks[] = $overflow;
            }
        }
        $totalChunks = count($chunks);

        // Pre-hitung total keseluruhan untuk Model A dan Model B agar akurat di halaman terakhir
        $santriRowTotals = [];
        $santriRowCounts = [];
        $materiColTotals = [];
        $materiRowTotals = [];
        $santriColTotals = [];

        foreach ($santriList as $sIdx => $santri) {
            $sTot = 0;
            $sCnt = 0;
            foreach ($materiSorted as $mIdx => $materi) {
                $val = isset($santri[$materi->NamaMateri]) ? (int)$santri[$materi->NamaMateri] : 0;
                $sTot += $val;
                $sCnt++;
                $materiColTotals[$materi->NamaMateri] = ($materiColTotals[$materi->NamaMateri] ?? 0) + $val;
                $materiRowTotals[$mIdx] = ($materiRowTotals[$mIdx] ?? 0) + $val;
                $santriColTotals[$sIdx] = ($santriColTotals[$sIdx] ?? 0) + $val;
            }
            $santriRowTotals[$sIdx] = $sTot;
            $santriRowCounts[$sIdx] = $sCnt;
        }

        // Deteksi nilai rata-rata sama dan rangking sama (kembar) di kelas ini untuk summary di akhir tabel
        $nilaiSamaMap = [];
        $rankKembarMap = [];
        foreach ($santriList as $sIdx => $sRow) {
            $sKey = $sRow['IdSantri'] . '_' . $kelasId;
            $rk = $rankingMap[$sKey] ?? null;
            $avgVal = $nilaiRataRataMap[$sKey] ?? ($santriRowCounts[$sIdx] > 0 ? round(($santriRowTotals[$sIdx] ?? 0) / $santriRowCounts[$sIdx], 1) : 0);

            if ($avgVal > 0) {
                $avgKey = (string)(float)$avgVal;
                $nilaiSamaMap[$avgKey]['avg'] = (float)$avgVal;
                $nilaiSamaMap[$avgKey]['items'][] = [
                    'nama' => $sRow['Nama Santri'],
                    'rank' => $rk,
                ];
            }
            if (!empty($rk)) {
                $rankKembarMap[(int)$rk][] = $sRow['Nama Santri'];
            }
        }
        $nilaiSamaGroups = array_filter($nilaiSamaMap, static fn($g) => count($g['items']) > 1);
        ksort($rankKembarMap);
        $rankKembarGroups = array_filter($rankKembarMap, static fn($names) => count($names) > 1);

        // Siapkan teks kriteria penentuan rangking kelas ini
        $kriteriaParts = ['Nilai Rata-Rata'];
        if (!empty($kelasTieConfig['aktif'])) {
            foreach (($kelasTieConfig['urutan_prioritas'] ?? []) as $blok) {
                if ($blok === 'nilai_materi' && !empty($kelasTieConfig['nilai_materi']['aktif']) && !empty($kelasTieConfig['nilai_materi']['materi_ids'])) {
                    $mNames = array_map(static fn($id) => $tieMateriNames[$id] ?? $id, $kelasTieConfig['nilai_materi']['materi_ids']);
                    $kriteriaParts[] = 'Materi (' . implode(' -> ', $mNames) . ')';
                } elseif ($blok === 'absensi' && $showAbsensiTie) {
                    $absUrutan = $kelasTieConfig['absensi']['urutan'] ?? ['alfa_asc', 'hadir_desc'];
                    if (count($absUrutan) === 1 && $absUrutan[0] === 'hadir_desc') {
                        $absOrder = 'Hanya Hadir terbanyak';
                    } elseif (count($absUrutan) === 1 && $absUrutan[0] === 'alfa_asc') {
                        $absOrder = 'Hanya Alfa tersedikit';
                    } elseif (($absUrutan[0] ?? 'alfa_asc') === 'hadir_desc') {
                        $absOrder = 'Hadir terbanyak -> Alfa tersedikit';
                    } else {
                        $absOrder = 'Alfa tersedikit -> Hadir terbanyak';
                    }
                    $kriteriaParts[] = 'Absensi (' . $absOrder . ')';
                }
            }
        }

        foreach ($chunks as $chunkIdx => $chunkItems):
            $isLastChunk = ($chunkIdx === $totalChunks - 1);
            $isVeryLastBlock = ($kelasIdx === $totalKelas && $isLastChunk);
            $partLabel = ($totalChunks > 1) ? ' (Bagian ' . ($chunkIdx + 1) . '/' . $totalChunks . ')' : '';
    ?>
        <div class="kelas-block <?= (!$isExcel && !$isVeryLastBlock) ? 'page-break' : '' ?>">
            <div class="doc-header">
                <h2><?= !empty($namaTpq) ? htmlspecialchars($namaTpq) . ' - ' : '' ?>DAFTAR NILAI SANTRI</h2>
                <p>Semester <?= htmlspecialchars($semester) ?> • Tahun Ajaran <?= htmlspecialchars(convertTahunAjaran($IdTahunAjaran)) ?></p>
            </div>

            <div class="kelas-title"><?= htmlspecialchars($namaKelas . $partLabel) ?></div>

            <?php if ($model === 'a'): ?>
                <!-- MODEL A: Baris = Santri, Kolom = Materi -->
                <table class="nilai-table">
                    <thead>
                        <tr>
                            <th class="col-no">No</th>
                            <?php if ($showNis): ?>
                                <th class="col-nis">NIS</th>
                            <?php endif; ?>
                            <th class="col-nama">Nama Santri</th>
                            <?php foreach ($chunkItems as $materi): ?>
                                <?= renderVerticalHeader(ucwords(strtolower($materi->NamaMateri)), $isExcel) ?>
                            <?php endforeach; ?>
                            <?php if ($showSummary && $isLastChunk): ?>
                                <?php if ($isAlphabet): ?>
                                    <?= renderVerticalHeader('Rata-Rata Huruf', $isExcel) ?>
                                <?php else: ?>
                                    <?= renderVerticalHeader('Total', $isExcel) ?>
                                    <?= renderVerticalHeader('Rata-Rata', $isExcel) ?>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($isLastChunk): ?>
                                <?php if ($showAbsensiTie): ?>
                                    <?= renderVerticalHeader('Absensi (H/A)', $isExcel) ?>
                                <?php endif; ?>
                                <?= renderVerticalHeader('Rangking', $isExcel) ?>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $rowCount = count($santriList);
                        foreach ($santriList as $sIdx => $santri):
                            $totalNilai = $santriRowTotals[$sIdx] ?? 0;
                            $jumlahMateri = $santriRowCounts[$sIdx] ?? 0;
                        ?>
                            <tr>
                                <td class="text-center col-no"><?= $no++ ?></td>
                                <?php if ($showNis): ?>
                                    <td class="text-center col-nis"><?= htmlspecialchars($santri['IdSantri']) ?></td>
                                <?php endif; ?>
                                <td class="text-left col-nama"><?= htmlspecialchars($santri['Nama Santri']) ?></td>
                                <?php foreach ($chunkItems as $materi):
                                    $val = isset($santri[$materi->NamaMateri]) ? (int)$santri[$materi->NamaMateri] : 0;
                                    $displayVal = $isAlphabet
                                        ? konversiNilaiHuruf($val, $settingNilai)
                                        : konversiNilaiAngkaArabic($val);
                                ?>
                                    <td class="text-center col-score<?= $val === 0 ? ' text-danger' : '' ?>"><?= htmlspecialchars($displayVal) ?></td>
                                <?php endforeach; ?>
                                <?php if ($showSummary && $isLastChunk): ?>
                                    <?php if ($isAlphabet): ?>
                                        <td class="text-center col-score"><strong><?= $jumlahMateri > 0 ? htmlspecialchars(konversiNilaiHuruf(round($totalNilai / $jumlahMateri, 1), $settingNilai)) : '-' ?></strong></td>
                                    <?php else: ?>
                                        <td class="text-center col-score"><strong><?= htmlspecialchars(konversiNilaiAngkaArabic($totalNilai)) ?></strong></td>
                                        <td class="text-center col-score"><strong><?= $jumlahMateri > 0 ? htmlspecialchars(konversiNilaiAngkaArabic(round($totalNilai / $jumlahMateri, 1))) : '-' ?></strong></td>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if ($isLastChunk):
                                    $attSantri = $absensiMap[$santri['IdSantri'] . '_' . $kelasId] ?? ['hadir' => 0, 'alfa' => 0];
                                    $rankSantri = $rankingMap[$santri['IdSantri'] . '_' . $kelasId] ?? null;
                                ?>
                                    <?php if ($showAbsensiTie): ?>
                                        <td class="text-center col-absensi"><?= $attSantri['hadir'] ?>H/<?= $attSantri['alfa'] ?>A</td>
                                    <?php endif; ?>
                                    <td class="text-center col-score"><strong><?= $rankSantri !== null ? htmlspecialchars(konversiNilaiAngkaArabic($rankSantri)) : '-' ?></strong></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>

                        <?php if ($showSummary && $rowCount > 0): ?>
                            <tr class="summary-row">
                                <td colspan="<?= $showNis ? 3 : 2 ?>" class="text-right">Rata-Rata Kelas</td>
                                <?php foreach ($chunkItems as $materi):
                                    $avgCol = round(($materiColTotals[$materi->NamaMateri] ?? 0) / $rowCount, 1);
                                    $displayAvg = $isAlphabet
                                        ? konversiNilaiHuruf($avgCol, $settingNilai)
                                        : konversiNilaiAngkaArabic($avgCol);
                                ?>
                                    <td class="text-center"><?= htmlspecialchars($displayAvg) ?></td>
                                <?php endforeach; ?>
                                <?php if ($isLastChunk):
                                    $grandTotal = array_sum($materiColTotals);
                                    $materiCount = count($materiSorted);
                                ?>
                                    <?php if ($isAlphabet): ?>
                                        <td class="text-center"><?= $materiCount > 0 ? htmlspecialchars(konversiNilaiHuruf(round(($grandTotal / $materiCount) / $rowCount, 1), $settingNilai)) : '-' ?></td>
                                    <?php else: ?>
                                        <td class="text-center"><?= htmlspecialchars(konversiNilaiAngkaArabic(round($grandTotal / $rowCount, 1))) ?></td>
                                        <td class="text-center"><?= $materiCount > 0 ? htmlspecialchars(konversiNilaiAngkaArabic(round(($grandTotal / $materiCount) / $rowCount, 1))) : '-' ?></td>
                                    <?php endif; ?>
                                    <?php if ($showAbsensiTie): ?>
                                        <td class="text-center"></td>
                                    <?php endif; ?>
                                    <td class="text-center"></td>
                                <?php endif; ?>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php else: ?>
                <!-- MODEL B: Baris = Materi, Kolom = Santri -->
                <?php
                // Pertahankan index asli $santriList agar $santriColTotals cocok
                $chunkSantriWithIdx = [];
                $offset = $chunkIdx * $maxCols;
                foreach ($chunkItems as $localIdx => $sItem) {
                    $chunkSantriWithIdx[$offset + $localIdx] = $sItem;
                }
                ?>
                <table class="nilai-table">
                    <thead>
                        <tr>
                            <th class="col-no">No</th>
                            <th class="col-materi-label">Materi</th>
                            <?php foreach ($chunkSantriWithIdx as $santri): ?>
                                <?= renderVerticalHeader($santri['Nama Santri'], $isExcel) ?>
                            <?php endforeach; ?>
                            <?php if ($showSummary && $isLastChunk): ?>
                                <?= renderVerticalHeader('Rata-Rata', $isExcel) ?>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $materiCount = count($materiSorted);
                        $santriCount = count($santriList);
                        foreach ($materiSorted as $mIdx => $materi):
                            $materiTotal = $materiRowTotals[$mIdx] ?? 0;
                        ?>
                            <tr>
                                <td class="text-center col-no"><?= $no++ ?></td>
                                <td class="text-left col-materi-label"><?= htmlspecialchars(ucwords(strtolower($materi->NamaMateri))) ?></td>
                                <?php foreach ($chunkSantriWithIdx as $sIdx => $santri):
                                    $val = isset($santri[$materi->NamaMateri]) ? (int)$santri[$materi->NamaMateri] : 0;
                                    $displayVal = $isAlphabet
                                        ? konversiNilaiHuruf($val, $settingNilai)
                                        : konversiNilaiAngkaArabic($val);
                                ?>
                                    <td class="text-center col-score<?= $val === 0 ? ' text-danger' : '' ?>"><?= htmlspecialchars($displayVal) ?></td>
                                <?php endforeach; ?>
                                <?php if ($showSummary && $isLastChunk):
                                    $avgMateri = $santriCount > 0 ? round($materiTotal / $santriCount, 1) : 0;
                                    $displayAvgMateri = $isAlphabet
                                        ? konversiNilaiHuruf($avgMateri, $settingNilai)
                                        : konversiNilaiAngkaArabic($avgMateri);
                                ?>
                                    <td class="text-center col-score"><strong><?= $santriCount > 0 ? htmlspecialchars($displayAvgMateri) : '-' ?></strong></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>

                        <?php if ($showSummary && $materiCount > 0 && $santriCount > 0): ?>
                            <?php if (!$isAlphabet): ?>
                                <tr class="summary-row">
                                    <td colspan="2" class="text-right">Total Nilai</td>
                                    <?php foreach ($chunkSantriWithIdx as $sIdx => $santri):
                                        $tot = $santriColTotals[$sIdx] ?? 0;
                                    ?>
                                        <td class="text-center"><?= htmlspecialchars(konversiNilaiAngkaArabic($tot)) ?></td>
                                    <?php endforeach; ?>
                                    <?php if ($isLastChunk):
                                        $sumAllTotals = array_sum($santriColTotals);
                                    ?>
                                        <td class="text-center"><?= htmlspecialchars(konversiNilaiAngkaArabic(round($sumAllTotals / $santriCount, 1))) ?></td>
                                    <?php endif; ?>
                                </tr>
                            <?php endif; ?>
                            <tr class="summary-row">
                                <td colspan="2" class="text-right">Rata-Rata</td>
                                <?php foreach ($chunkSantriWithIdx as $sIdx => $santri):
                                    $avgSantri = round(($santriColTotals[$sIdx] ?? 0) / $materiCount, 1);
                                    $displayAvgSantri = $isAlphabet
                                        ? konversiNilaiHuruf($avgSantri, $settingNilai)
                                        : konversiNilaiAngkaArabic($avgSantri);
                                ?>
                                    <td class="text-center"><?= htmlspecialchars($displayAvgSantri) ?></td>
                                <?php endforeach; ?>
                                <?php if ($isLastChunk):
                                    $sumAllAvg = 0;
                                    foreach ($santriList as $sIdx => $santri) {
                                        $sumAllAvg += round(($santriColTotals[$sIdx] ?? 0) / $materiCount, 1);
                                    }
                                    $overallAvg = round($sumAllAvg / $santriCount, 1);
                                    $displayOverallAvg = $isAlphabet
                                        ? konversiNilaiHuruf($overallAvg, $settingNilai)
                                        : konversiNilaiAngkaArabic($overallAvg);
                                ?>
                                    <td class="text-center"><?= htmlspecialchars($displayOverallAvg) ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endif; ?>
                        <?php if ($santriCount > 0): ?>
                            <?php if ($showAbsensiTie): ?>
                                <tr class="summary-row">
                                    <td colspan="2" class="text-right">Absensi (H/A)</td>
                                    <?php foreach ($chunkSantriWithIdx as $santri):
                                        $attSantri = $absensiMap[$santri['IdSantri'] . '_' . $kelasId] ?? ['hadir' => 0, 'alfa' => 0];
                                    ?>
                                        <td class="text-center col-absensi"><?= $attSantri['hadir'] ?>H/<?= $attSantri['alfa'] ?>A</td>
                                    <?php endforeach; ?>
                                    <?php if ($showSummary && $isLastChunk): ?>
                                        <td class="text-center"></td>
                                    <?php endif; ?>
                                </tr>
                            <?php endif; ?>
                            <tr class="summary-row">
                                <td colspan="2" class="text-right">Rangking</td>
                                <?php foreach ($chunkSantriWithIdx as $santri):
                                    $rankSantri = $rankingMap[$santri['IdSantri'] . '_' . $kelasId] ?? null;
                                ?>
                                    <td class="text-center"><strong><?= $rankSantri !== null ? htmlspecialchars(konversiNilaiAngkaArabic($rankSantri)) : '-' ?></strong></td>
                                <?php endforeach; ?>
                                <?php if ($showSummary && $isLastChunk): ?>
                                    <td class="text-center"></td>
                                <?php endif; ?>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <?php if ($isLastChunk && (!empty($nilaiSamaGroups) || !empty($rankKembarGroups))): ?>
                <div class="tie-info-box">
                    <div>
                        <strong>Informasi Penentuan Rangking &mdash; <?= htmlspecialchars($namaKelas) ?></strong>
                        <span style="color: #555;">(Kriteria: <?= htmlspecialchars(implode(' -> ', $kriteriaParts)) ?>)</span>
                    </div>
                    <?php if (!empty($nilaiSamaGroups)): ?>
                        <div style="margin-top: 3px;"><strong>Terdeteksi Nilai Rata-Rata Sama:</strong></div>
                        <ul style="margin: 2px 0 0 16px; padding: 0;">
                            <?php foreach ($nilaiSamaGroups as $grp):
                                $avgFormatted = number_format(round($grp['avg'], 1), 1, ',', '.');
                                $santriLabels = array_map(
                                    static fn($it) => htmlspecialchars($it['nama']) . ' (Rank ' . ($it['rank'] ?? '-') . ')',
                                    $grp['items']
                                );
                            ?>
                                <li>Nilai <strong><?= $avgFormatted ?></strong>: <?= implode(', ', $santriLabels) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if (!empty($rankKembarGroups)): ?>
                        <div style="margin-top: 3px; color: #a00;">
                            <strong>Rangking Kembar (perlu tinjauan manual guru):</strong>
                            <?php
                            $kembarLabels = [];
                            foreach ($rankKembarGroups as $rk => $names) {
                                $kembarLabels[] = 'Rank ' . htmlspecialchars(konversiNilaiAngkaArabic($rk)) . ' (' . htmlspecialchars(implode(', ', $names)) . ')';
                            }
                            echo implode('; ', $kembarLabels);
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php
        endforeach;
    endforeach;
    ?>
</body>
</html>
