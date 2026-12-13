<?php
$taLabel = preg_match('/^\d{8}$/', (string)$tahunAjaran)
    ? 'T.A ' . substr($tahunAjaran, 0, 4) . '/' . substr($tahunAjaran, 4, 4)
    : $tahunAjaran;
$typeLabel = ($typeUjian === 'pra-munaqosah') ? 'Pra-Munaqosah' : 'Munaqosah';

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
    'January'   => 'Jan',
    'February'  => 'Feb',
    'March'     => 'Mar',
    'April'     => 'Apr',
    'May'       => 'Mei',
    'June'      => 'Jun',
    'July'      => 'Jul',
    'August'    => 'Agu',
    'September' => 'Sep',
    'October'   => 'Okt',
    'November'  => 'Nov',
    'December'  => 'Des',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Serah Terima Kartu Ujian</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 14mm;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 9pt;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #064e3b;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header h2 {
            margin: 0 0 3px 0;
            font-size: 13pt;
            color: #064e3b;
        }
        .header p {
            margin: 0;
            font-size: 9pt;
            color: #475569;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #334155;
            padding: 6px 6px;
            vertical-align: middle;
        }
        thead th {
            background-color: #065f46;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
            font-size: 8.5pt;
        }
        tbody td {
            font-size: 8.5pt;
        }
        .row-even {
            background-color: #f8fafc;
        }
        .tfoot-row td {
            background-color: #d1fae5;
            font-weight: bold;
            color: #064e3b;
        }
        .paraf-box {
            height: 22px;
        }
        .note-footer {
            margin-top: 10px;
            font-size: 8pt;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>CATATAN PANITIA: REKAP SERAH TERIMA KARTU UJIAN <?= strtoupper(esc($typeLabel)) ?></h2>
        <p><?= esc($taLabel) ?> • Agenda: <?= esc($typeLabel) ?><?= ($groupFilter !== 'all') ? ' • Filter: ' . esc($groupFilter) : '' ?> • Dicetak: <?= esc($generated_at) ?></p>
    </div>

    <?php if (empty($entries)): ?>
        <div style="border: 1px dashed #94a3b8; padding: 20px; text-align: center; color: #64748b;">
            Belum ada data jadwal TPQ untuk filter yang dipilih.
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 11%;">Grup</th>
                    <th style="width: 19%;">Tanggal &amp; Jam</th>
                    <th style="width: 24%;">Nama TPQ</th>
                    <th style="width: 7%;">Jml</th>
                    <th style="width: 16%;">Nama Pengambil</th>
                    <th style="width: 9%;">Tgl Ambil</th>
                    <th style="width: 9%;">Paraf</th>
                </tr>
            </thead>
            <tbody>
                <?php $totalKartu = 0; ?>
                <?php foreach ($entries as $idx => $entry): ?>
                    <?php
                    $tglObj  = !empty($entry['Tanggal']) ? new \DateTime($entry['Tanggal']) : null;
                    $tglText = '-';
                    if ($tglObj) {
                        $dName = $daysId[$tglObj->format('l')] ?? $tglObj->format('l');
                        $mName = $monthsId[$tglObj->format('F')] ?? $tglObj->format('F');
                        $tglText = $dName . ', ' . $tglObj->format('d') . ' ' . $mName . ' ' . $tglObj->format('Y');
                    }
                    $jamText = !empty($entry['Jam']) ? ($entry['Jam'] . ' WIB') : '-';
                    $jml     = count($entry['peserta'] ?? []);
                    $totalKartu += $jml;
                    ?>
                    <tr class="<?= ($idx % 2 === 1) ? 'row-even' : '' ?>">
                        <td style="text-align: center;"><?= $idx + 1 ?></td>
                        <td style="text-align: center; font-weight: bold;"><?= esc($entry['GroupPeserta'] ?? '-') ?></td>
                        <td style="text-align: left;">
                            <div><?= esc($tglText) ?></div>
                            <div style="font-size: 8pt; color: #475569;">Jam <?= esc($jamText) ?></div>
                        </td>
                        <td style="text-align: left;">
                            <strong><?= esc($entry['NamaTpq'] ?? '-') ?></strong>
                            <?php if (!empty($entry['KelurahanDesa'])): ?>
                                <div style="font-size: 7.5pt; color: #64748b;"><?= esc($entry['KelurahanDesa']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center; font-weight: bold;"><?= $jml ?></td>
                        <td><div class="paraf-box"></div></td>
                        <td><div class="paraf-box"></div></td>
                        <td><div class="paraf-box"></div></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="tfoot-row">
                    <td colspan="4" style="text-align: right;">TOTAL KARTU PESERTA</td>
                    <td style="text-align: center;"><?= $totalKartu ?></td>
                    <td colspan="3"></td>
                </tr>
            </tbody>
        </table>
        <div class="note-footer">
            * Lembar ini digunakan sebagai bukti serah terima kartu peserta ujian dari Panitia kepada Koordinator / Perwakilan masing-masing TPQ.
        </div>
    <?php endif; ?>
</body>
</html>
