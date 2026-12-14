<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Ujian Munaqosah</title>
    <style>
        @page {
            size: 21cm 33cm;
            margin: 0.25cm 0.3cm;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            font-size: 10px;
            line-height: 1.2;
        }

        .kartu-slot {
            width: 6.60cm;
            margin: 0.05cm;
            display: inline-block;
            vertical-align: top;
            page-break-inside: avoid;
        }

        .kartu {
            width: 6.10cm;
            height: 7.05cm;
            border: 2px solid #000;
            padding: 0.2cm;
            margin: 0;
            display: block;
            background: white;
            position: relative;
            overflow: hidden;
        }

        .kartu-header {
            text-align: center;
            font-weight: bold;
            font-size: 10px;
            margin-bottom: 0.2cm;
            border-bottom: 1px solid #000;
            padding-bottom: 0.1cm;
        }

        .kartu-group-badge {
            position: absolute;
            top: 0.12cm;
            right: 0.15cm;
            border: 1px solid #000;
            padding: 0 4px;
            font-size: 7.5px;
            font-weight: bold;
            border-radius: 2px;
            background: #fff;
            color: #000;
            line-height: 1.3;
        }

        .kartu-tpq-mark {
            font-size: 6.5px;
            font-weight: bold;
            color: rgba(0, 0, 0, 0.35);
            text-align: center;
            margin-top: 2px;
            height: 11px;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
        }

        .kartu-cut-dash {
            color: rgba(0, 0, 0, 0.3);
            font-weight: normal;
            letter-spacing: -0.5px;
        }

        .kartu-content {
            height: calc(100% - 0.45cm);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .nomor-peserta {
            font-size: 38px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 0.1cm;
        }

        .qr-wrapper {
            width: 100%;
            text-align: center;
            margin-bottom: 0.1cm;
        }

        .qr-code {
            width: 40px;
            height: 40px;
            display: inline-block;
            margin: 0 auto;
        }

        .qr-code img {
            width: 100%;
            height: 100%;
        }

        .nama-peserta {
            text-align: center;
            font-weight: bold;
            font-size: 10px;
            margin-top: 0.05cm;
            margin-bottom: 0.2cm;
            word-wrap: break-word;
        }

        .tabel-nilai {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0.1cm;
            font-size: 8px;
        }

        .tabel-nilai th,
        .tabel-nilai td {
            border: 1px solid #000;
            padding: 0.05cm;
            text-align: center;
            font-size: 8px;
        }

        .tabel-nilai th {
            background-color: #f0f0f0;
            font-weight: bold;
        }

        .tabel-nilai td {
            height: 0.85cm;
            vertical-align: middle;
            border: 1px solid #000;
            color: rgba(0, 0, 0, 0.3);
        }

        .footer {
            position: relative;
            width: 100%;
            height: 54px;
            margin-top: 0.14cm;
            font-size: 7.5px;
            line-height: 1.25;
        }

        .footer-qr {
            position: absolute;
            left: 0;
            top: 1px;
            width: 52px;
            height: 52px;
        }

        .footer-text {
            position: absolute;
            left: 58px;
            top: 2px;
            right: 0;
        }

        .footer-qr img {
            width: 52px !important;
            height: 52px !important;
        }

        .page-break {
            page-break-before: always;
        }
    </style>
</head>

<body>
    <?php
    $totalCards = count($peserta);
    // Hitung jumlah kartu & urutan per kelompok TPQ untuk label individu di bawah kartu (mis. G1_4/1)
    $tpqRunCounts = [];
    $runIdx = 0;
    for ($i = 0; $i < $totalCards; $i++) {
        $curTpq = (string)($peserta[$i]['IdTpq'] ?? '');
        $prevTpq = ($i > 0) ? (string)($peserta[$i - 1]['IdTpq'] ?? '') : null;
        if ($i === 0 || $curTpq !== $prevTpq) {
            $runIdx = $i;
            $tpqRunCounts[$runIdx] = 0;
        }
        $tpqRunCounts[$runIdx]++;
    }
    $activeRunStart = 0;
    $posInRun = 0;
    $scissorsSvgRaw = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#888888" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/></svg>';
    $scissorsSvg = '<img src="data:image/svg+xml;base64,' . base64_encode($scissorsSvgRaw) . '" style="width: 8px; height: 8px; vertical-align: middle;" />';
    ?>
    <?php foreach ($peserta as $idx => $p): ?>
        <?php
        $curTpq  = (string)($p['IdTpq'] ?? '');
        $prevTpq = ($idx > 0) ? (string)($peserta[$idx - 1]['IdTpq'] ?? '') : null;
        $isTpqStart = ($idx === 0 || $curTpq !== $prevTpq);
        if ($isTpqStart) {
            $activeRunStart = $idx;
            $posInRun = 1;
        } else {
            $posInRun++;
        }
        $runTotal = $tpqRunCounts[$activeRunStart] ?? 1;
        $groupShort = !empty($p['GroupPeserta'])
            ? preg_replace('/^Group\s*/i', 'G', trim((string)$p['GroupPeserta']))
            : '';
        $cutCode = ($groupShort !== '' ? ($groupShort . '_') : '') . $runTotal . '/' . $posInRun;
        ?>
        <div class="kartu-slot">
            <div class="kartu">
            <?php if ($groupShort !== ''): ?>
                <span class="kartu-group-badge"><?= esc($groupShort) ?></span>
            <?php endif; ?>
            <!-- Header -->
            <div class="kartu-header">
                No peserta <?= $p['TypeUjian'] ?>
            </div>

            <!-- Content -->
            <div class="kartu-content">
                <!-- Nomor Peserta -->
                <div class="nomor-peserta">
                    <?= $p['NoPeserta'] ?>
                </div>

                <!-- QR Code -->
                <div class="qr-wrapper">
                    <div class="qr-code">
                        <?= $p['qrCode'] ?? '<div style="font-size: 8px; text-align: center; border: 1px solid #000; padding: 2px; background: #f0f0f0;">QR<br>' . $p['NoPeserta'] . '</div>' ?>
                    </div>
                </div>

                <!-- Nama Peserta -->
                <div class="nama-peserta">
                    <?= htmlspecialchars($p['NamaSantri']) ?>
                </div>

                <!-- Tabel Nilai -->
                <table class="tabel-nilai">
                    <thead>
                        <tr>
                            <th>Praktek Wudhu</th>
                            <th>Baca Alquran</th>
                            <th>Sholat & Hafalan</th>
                            <th>Tulis Alquran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Paraf</td>
                            <td>Paraf</td>
                            <td>Paraf</td>
                            <td>Paraf</td>
                        </tr>
                    </tbody>
                </table>

                <!-- Footer -->
                <div class="footer">
                    <div class="footer-qr">
                        <?= $p['footerQrCode'] ?? '<div style="font-size: 8px; text-align: center; border: 1px solid #000; padding: 1px; background: #f0f0f0;">QR</div>' ?>
                    </div>
                    <div class="footer-text" style="top: 1px; font-size: 7.3px; line-height: 1.42;"><span style="font-size: 9.5px; font-weight: bold; line-height: 1.2;">Simpan kartu ini!</span><br>Scan QR di kiri untuk validasi, status &amp; hasil ujian.<br>Atau buka <b>tpqsmart.simpedis.com/cek-status</b><br>Masukkan Key: <span style="font-size: 10px; font-weight: bold; letter-spacing: 0.4px;"><?= $p['HasKey'] ?></span></div>
                </div>
            </div>
        </div>
        <div class="kartu-tpq-mark">
            <span class="kartu-cut-dash">---</span> <?= $scissorsSvg ?> <span class="kartu-cut-dash">-----</span><?= esc($cutCode) ?><span class="kartu-cut-dash">---------</span>
        </div>
        </div>
    <?php endforeach; ?>
</body>

</html>