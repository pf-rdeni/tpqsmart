<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Peserta Insentif - <?= esc($list['NamaList']) ?></title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9.5px; color: #222; }
        .header { text-align: center; margin-bottom: 10px; border-bottom: 2px solid #222; padding-bottom: 6px; }
        .header h2 { margin: 0 0 3px 0; font-size: 14px; text-transform: uppercase; }
        .meta { font-size: 9px; color: #444; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #444; padding: 4px 5px; vertical-align: middle; }
        th { background-color: #1f4e78; color: #fff; text-align: center; font-size: 9px; }
        .center { text-align: center; }
        .ready { color: #155724; font-weight: bold; }
        .missing { color: #b71c1c; font-weight: bold; }
        .footer { margin-top: 10px; font-size: 8.5px; color: #555; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Daftar Peserta <?= esc($list['NamaList']) ?></h2>
        <div>
            Level: <?= esc(ucfirst($list['Level'])) ?> |
            Wilayah: <?= esc(!empty($list['Provinsi']) ? toTitleCase($list['Provinsi']) : '-') ?><?= !empty($list['Kabupaten']) ? ' / ' . esc(toTitleCase($list['Kabupaten'])) : '' ?> |
            Tahun Anggaran: <?= esc($list['TahunAnggaran']) ?>
        </div>
    </div>

    <div class="meta">
        Total Ditampilkan: <strong><?= count($rows) ?></strong> Peserta
        <?php if (!empty($requiredBerkas)): ?>
            | Syarat Berkas: <?= esc(implode(', ', array_column($requiredBerkas, 'NamaBerkas'))) ?>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th width="24">No</th>
                <th width="95">NIK</th>
                <th>Nama Guru</th>
                <th>Lembaga TPQ</th>
                <th width="75">Status</th>
                <th width="80">Peran</th>
                <th width="80">No. Rek BPR</th>
                <th width="75">No. Rek BRK</th>
                <?php foreach ($requiredBerkas as $rb): ?>
                    <th width="55"><?= esc($rb['NamaBerkas']) ?></th>
                <?php endforeach; ?>
                <?php if (!empty($requiredBerkas)): ?>
                    <th width="62">Ket. Berkas</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="<?= 8 + count($requiredBerkas) + (!empty($requiredBerkas) ? 1 : 0) ?>" class="center">
                        Tidak ada data peserta yang sesuai dengan filter.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $idx => $r): $g = $r['guru']; ?>
                    <tr>
                        <td class="center"><?= $idx + 1 ?></td>
                        <td><?= esc($r['IdGuru']) ?></td>
                        <td><?= esc(formatNamaGuru($g['Nama'] ?? '-')) ?></td>
                        <td><?= esc($r['NamaTpq']) ?> (<?= esc($r['KelurahanTpq']) ?>)</td>
                        <td class="center"><?= esc($r['namaStatus'] ?: '-') ?></td>
                        <td class="center"><?= esc($r['namaPeran'] ?: '-') ?></td>
                        <td><?= esc($g['NoRekBpr'] ?: '-') ?></td>
                        <td><?= esc($g['NoRekRiauKepri'] ?: '-') ?></td>
                        <?php foreach ($requiredBerkas as $rb): ?>
                            <?php $st = $r['berkasStatuses'][(int) $rb['IdBerkasMaster']] ?? ['ready' => false]; ?>
                            <td class="center <?= $st['ready'] ? 'ready' : 'missing' ?>">
                                <?= $st['ready'] ? 'READY' : 'BELUM' ?>
                            </td>
                        <?php endforeach; ?>
                        <?php if (!empty($requiredBerkas)): ?>
                            <td class="center <?= $r['isComplete'] ? 'ready' : 'missing' ?>">
                                <?= $r['isComplete'] ? 'LENGKAP' : ($r['readyCount'] . '/' . $r['totalRequired']) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        Dicetak pada <?= date('d-m-Y H:i:s') ?> melalui TPQ Smart
    </div>
</body>
</html>
