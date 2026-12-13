<?php
$taLabel = preg_match('/^\d{8}$/', (string)$tahunAjaran)
    ? 'T.A ' . substr($tahunAjaran, 0, 4) . '/' . substr($tahunAjaran, 4, 4)
    : $tahunAjaran;
$typeLabel = ($typeUjian === 'pra-munaqosah') ? 'PRA-MUNAQOSAH' : 'MUNAQOSAH';

$daysId = [
    'Monday'    => 'Senin',
    'Tuesday'   => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis',
    'Friday'    => 'Jumat',
    'Saturday'  => 'Sabtu',
    'Sunday'    => 'Minggu',
];
$monthsId = [
    'January'   => 'Januari',
    'February'  => 'Februari',
    'March'     => 'Maret',
    'April'     => 'April',
    'May'       => 'Mei',
    'June'      => 'Juni',
    'July'      => 'Juli',
    'August'    => 'Agustus',
    'September' => 'September',
    'October'   => 'Oktober',
    'November'  => 'November',
    'December'  => 'Desember',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>List Peserta Per TPQ - <?= esc($typeLabel) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 9.5pt;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .doc-title {
            text-align: center;
            margin-bottom: 10px;
            padding-bottom: 6px;
            border-bottom: 2px solid #000000;
        }
        .doc-title h2 {
            margin: 0 0 2px 0;
            font-size: 12.5pt;
            color: #000000;
        }
        .doc-title p {
            margin: 0;
            font-size: 8.5pt;
            color: #333333;
        }
        .tpq-block {
            border: 1.5px solid #000000;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 8px;
            page-break-inside: avoid;
        }
        .tpq-block-large {
            border: 1.5px solid #000000;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 8px;
        }
        .tpq-header {
            background-color: #f3f4f6;
            color: #000000;
            border-bottom: 1.5px solid #000000;
            padding: 6px 10px;
        }
        .tpq-header-top {
            width: 100%;
            border-collapse: collapse;
        }
        .tpq-header-top td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }
        .badge-group {
            display: inline-block;
            background-color: #ffffff;
            color: #000000;
            border: 1.5px solid #000000;
            font-weight: bold;
            font-size: 8.5pt;
            padding: 1.5px 8px;
            border-radius: 8px;
            margin-right: 6px;
        }
        .schedule-text {
            font-size: 9pt;
            font-weight: bold;
            color: #000000;
        }
        .tpq-name {
            font-size: 11pt;
            font-weight: bold;
            color: #000000;
            margin-top: 3px;
        }
        .tpq-desa {
            font-size: 8.5pt;
            font-weight: normal;
            color: #333333;
        }
        .tpq-total {
            text-align: right;
            font-size: 9.5pt;
            font-weight: bold;
            color: #000000;
            white-space: nowrap;
        }
        table.peserta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.8pt;
        }
        table.peserta-table th {
            background-color: #ffffff;
            color: #000000;
            border-bottom: 1.2px solid #000000;
            border-right: 1px solid #999999;
            padding: 4px 6px;
            font-weight: bold;
            text-align: center;
        }
        table.peserta-table th:last-child {
            border-right: none;
        }
        table.peserta-table td {
            border-bottom: 1px solid #cccccc;
            border-right: 1px solid #cccccc;
            padding: 3.5px 6px;
            vertical-align: middle;
        }
        table.peserta-table td:last-child {
            border-right: none;
        }
        table.peserta-table tr.zebra {
            background-color: #f9fafb;
        }
        .cut-line {
            margin: 10px 0 12px 0;
            border-top: 1.5px dashed #000000;
            text-align: center;
            position: relative;
            height: 8px;
        }
        .cut-label {
            display: inline-block;
            background: #ffffff;
            color: #333333;
            font-size: 7.5pt;
            padding: 0 8px;
            position: relative;
            top: -8px;
        }
        .empty-box {
            border: 1px dashed #94a3b8;
            padding: 20px;
            text-align: center;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="doc-title">
        <h2>DAFTAR PESERTA UJIAN <?= esc($typeLabel) ?> PER TPQ</h2>
        <p><?= esc($taLabel) ?><?= ($groupFilter !== 'all') ? ' • Filter: ' . esc($groupFilter) : '' ?> • Dicetak: <?= esc($generated_at) ?></p>
    </div>

    <?php if (empty($entries)): ?>
        <div class="empty-box">Belum ada data jadwal &amp; peserta terdaftar untuk filter yang dipilih.</div>
    <?php else: ?>
        <?php $totalEntries = count($entries); ?>
        <?php foreach ($entries as $idx => $entry): ?>
            <?php
            $tglObj  = !empty($entry['Tanggal']) ? new \DateTime($entry['Tanggal']) : null;
            $tglText = '-';
            if ($tglObj) {
                $dName = $daysId[$tglObj->format('l')] ?? $tglObj->format('l');
                $mName = $monthsId[$tglObj->format('F')] ?? $tglObj->format('F');
                $tglText = strtoupper($dName . ', ' . $tglObj->format('d') . ' ' . $mName . ' ' . $tglObj->format('Y'));
            }
            $jamText     = !empty($entry['Jam']) ? ('JAM ' . $entry['Jam'] . ' WIB - SELESAI') : '-';
            $pesertaList = $entry['peserta'] ?? [];
            $jmlPeserta  = count($pesertaList);
            $blockClass  = ($jmlPeserta > 28) ? 'tpq-block-large' : 'tpq-block';
            ?>
            <div class="<?= $blockClass ?>">
                <div class="tpq-header">
                    <table class="tpq-header-top">
                        <tr>
                            <td>
                                <span class="badge-group"><?= esc(strtoupper($entry['GroupPeserta'] ?? '-')) ?></span>
                                <span class="schedule-text"><?= esc($tglText) ?> • <?= esc($jamText) ?></span>
                                <div class="tpq-name">
                                    <?= esc($entry['NamaTpq'] ?? '-') ?>
                                    <?php if (!empty($entry['KelurahanDesa'])): ?>
                                        <span class="tpq-desa">(<?= esc($entry['KelurahanDesa']) ?>)</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="tpq-total">
                                Total: <?= $jmlPeserta ?> Peserta
                            </td>
                        </tr>
                    </table>
                </div>

                <table class="peserta-table">
                    <thead>
                        <tr>
                            <th style="width: 7%;">No</th>
                            <th style="width: 22%;">No. Kartu</th>
                            <th style="width: 61%; text-align: left;">Nama Lengkap Santri</th>
                            <th style="width: 10%;">L/P</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pesertaList)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #64748b; padding: 8px;">
                                    Belum ada peserta terdaftar (memiliki No. Kartu).
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pesertaList as $pIdx => $p): ?>
                                <?php
                                $jkRaw = strtoupper(trim((string)($p['JenisKelamin'] ?? '')));
                                $jkShort = ($jkRaw === 'L' || strpos($jkRaw, 'LAKI') !== false) ? 'L' : (($jkRaw === 'P' || strpos($jkRaw, 'PEREMPUAN') !== false) ? 'P' : '-');
                                ?>
                                <tr class="<?= ($pIdx % 2 === 1) ? 'zebra' : '' ?>">
                                    <td style="text-align: center;"><?= $pIdx + 1 ?></td>
                                    <td style="text-align: center; font-weight: bold;"><?= esc($p['NoPeserta'] ?? '-') ?></td>
                                    <td style="text-align: left;"><?= esc($p['NamaSantri'] ?? '-') ?></td>
                                    <td style="text-align: center;"><?= esc($jkShort) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($idx < $totalEntries - 1): ?>
                <div class="cut-line">
                    <span class="cut-label">potong di sini</span>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
