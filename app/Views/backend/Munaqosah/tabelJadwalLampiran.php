<?php
$idTahunAjaran = trim((string)($tahunAjaran ?? ''));
$typeUjian     = trim((string)($typeUjian ?? 'munaqosah'));
$idTpq         = $idTpq ?? 0;
$isFilteredTpq = !empty($isFilteredTpq) && !empty($idTpq) && (string)$idTpq !== '0';

if ($idTahunAjaran === '') {
    $helpFn = new \App\Models\HelpFunctionModel();
    $idTahunAjaran = $helpFn->getTahunAjaranSaatIni();
}

$jadwalModel = new \App\Models\MunaqosahJadwalUjianModel();
$jadwalRaw   = $jadwalModel->getJadwalGrouped($idTahunAjaran, $typeUjian);

if ($isFilteredTpq) {
    $jadwalRaw = array_values(array_filter($jadwalRaw, function ($item) use ($idTpq) {
        return $item['IdTpq'] == $idTpq;
    }));
}

$groupedData = [];
foreach ($jadwalRaw as $row) {
    $jumlahPeserta = $jadwalModel->getCountPesertaByTpq(
        $row['IdTpq'],
        $idTahunAjaran,
        $row['TypeUjian']
    );
    $key = $row['GroupPeserta'] . '_' . $row['Tanggal'] . '_' . $row['Jam'];
    if (!isset($groupedData[$key])) {
        $groupedData[$key] = [
            'GroupPeserta' => $row['GroupPeserta'],
            'Tanggal'      => $row['Tanggal'],
            'Jam'          => $row['Jam'],
            'rows'         => []
        ];
    }
    $groupedData[$key]['rows'][] = [
        'id'            => $row['id'],
        'GroupPeserta'  => $row['GroupPeserta'],
        'Tanggal'       => $row['Tanggal'],
        'Jam'           => $row['Jam'],
        'IdTpq'         => $row['IdTpq'],
        'NamaTpq'       => $row['NamaTpq'] ?? '-',
        'KelurahanDesa' => $row['KelurahanDesa'] ?? '-',
        'Jumlah'        => $jumlahPeserta,
        'TypeUjian'     => $row['TypeUjian'],
    ];
}

$jadwal = array_values($groupedData);
usort($jadwal, function ($a, $b) {
    if ($a['Tanggal'] != $b['Tanggal']) {
        return strcmp($a['Tanggal'], $b['Tanggal']);
    }
    if ($a['Jam'] != $b['Jam']) {
        return strcmp($a['Jam'], $b['Jam']);
    }
    return strcmp($a['GroupPeserta'], $b['GroupPeserta']);
});

$namaTpq = null;
if ($isFilteredTpq) {
    $tpqModel = new \App\Models\TpqModel();
    $tpqData  = $tpqModel->find($idTpq);
    if ($tpqData) {
        $namaTpq = $tpqData['NamaTpq'];
    }
}

$taLabel = preg_match('/^\d{8}$/', $idTahunAjaran)
    ? 'T.A ' . substr($idTahunAjaran, 0, 4) . '/' . substr($idTahunAjaran, 4, 4)
    : $idTahunAjaran;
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
<div style="font-family: Arial, sans-serif; color: #000;">
    <div style="text-align: center; margin-bottom: 10px;">
        <div style="font-size: 13pt; font-weight: bold; margin-bottom: 2px;">JADWAL PESERTA UJIAN <?= strtoupper(esc($typeLabel)) ?></div>
        <div style="font-size: 9.5pt;">
            <?= esc($taLabel) ?>
            <?php if (!empty($namaTpq)): ?>
                | TPQ: <strong><?= esc($namaTpq) ?></strong>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($jadwal)): ?>
        <div style="border: 1px dashed #999; padding: 14px; text-align: center; font-size: 9.5pt; color: #555;">
            Belum ada data jadwal untuk <?= esc($typeLabel) ?> (<?= esc($taLabel) ?>).
        </div>
    <?php else: ?>
        <table style="width: 100%; border-collapse: collapse; font-size: 9pt;">
            <thead>
                <tr style="background-color: #28a745; color: #ffffff;">
                    <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 10%;">Group</th>
                    <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 18%;">Tanggal</th>
                    <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 15%;">Waktu</th>
                    <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 27%;">Nama TPQ</th>
                    <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 20%;">Desa/Kelurahan</th>
                    <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 10%;">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $prevTanggal = null;
                $prevJam = null;
                $prevJamTime = null;
                $subtotalPagi = 0;
                $subtotalSiang = 0;
                $subtotalPerTanggal = 0;
                $grandTotalCalc = 0;

                foreach ($jadwal as $group):
                    if (empty($group['rows'])) continue;
                    $currentTanggal = $group['Tanggal'];
                    $currentJam     = $group['Jam'];
                    $currentJamTime = $currentJam ? (int)explode(':', $currentJam)[0] : 0;

                    if ($prevTanggal !== null && $prevTanggal !== $currentTanggal):
                        if ($subtotalPagi > 0):
                ?>
                            <tr style="background-color: #ffc107; font-weight: bold;">
                                <td colspan="5" style="border: 1px solid #000; padding: 4px 6px; text-align: right;">Sub</td>
                                <td style="border: 1px solid #000; padding: 4px 6px; text-align: center;"><?= $subtotalPagi ?></td>
                            </tr>
                        <?php
                            $subtotalPerTanggal += $subtotalPagi;
                        endif;
                        if ($subtotalSiang > 0):
                        ?>
                            <tr style="background-color: #ffc107; font-weight: bold;">
                                <td colspan="5" style="border: 1px solid #000; padding: 4px 6px; text-align: right;">Sub</td>
                                <td style="border: 1px solid #000; padding: 4px 6px; text-align: center;"><?= $subtotalSiang ?></td>
                            </tr>
                        <?php
                            $subtotalPerTanggal += $subtotalSiang;
                        endif;
                        if ($subtotalPerTanggal > 0):
                        ?>
                            <tr style="background-color: #90EE90; font-weight: bold;">
                                <td colspan="5" style="border: 1px solid #000; padding: 4px 6px; text-align: right;">Sub Total</td>
                                <td style="border: 1px solid #000; padding: 4px 6px; text-align: center;"><?= $subtotalPerTanggal ?></td>
                            </tr>
                            <?php
                            $grandTotalCalc += $subtotalPerTanggal;
                        endif;
                        $subtotalPagi = 0;
                        $subtotalSiang = 0;
                        $subtotalPerTanggal = 0;
                    endif;

                    if ($prevTanggal === $currentTanggal && $prevJam !== $currentJam && $prevJamTime !== null):
                        if ($prevJamTime < 13 && $currentJamTime >= 13 && $subtotalPagi > 0):
                            ?>
                            <tr style="background-color: #ffc107; font-weight: bold;">
                                <td colspan="5" style="border: 1px solid #000; padding: 4px 6px; text-align: right;">Sub</td>
                                <td style="border: 1px solid #000; padding: 4px 6px; text-align: center;"><?= $subtotalPagi ?></td>
                            </tr>
                        <?php
                            $subtotalPerTanggal += $subtotalPagi;
                            $subtotalPagi = 0;
                        elseif ($prevJamTime >= 13 && $currentJamTime < 13 && $subtotalSiang > 0):
                        ?>
                            <tr style="background-color: #ffc107; font-weight: bold;">
                                <td colspan="5" style="border: 1px solid #000; padding: 4px 6px; text-align: right;">Sub</td>
                                <td style="border: 1px solid #000; padding: 4px 6px; text-align: center;"><?= $subtotalSiang ?></td>
                            </tr>
                        <?php
                            $subtotalPerTanggal += $subtotalSiang;
                            $subtotalSiang = 0;
                        endif;
                    endif;

                    $tanggalObj       = new \DateTime($currentTanggal);
                    $dayName          = $daysId[$tanggalObj->format('l')] ?? $tanggalObj->format('l');
                    $monthName        = $monthsId[$tanggalObj->format('F')] ?? $tanggalObj->format('F');
                    $tanggalFormatted = $dayName . ' ' . $tanggalObj->format('d') . ' ' . $monthName . ' ' . $tanggalObj->format('Y');
                    $jamFormatted     = $currentJam ? 'Jam ' . $currentJam . ' s/d Selesai' : '-';
                    $rowCount         = count($group['rows']);

                    foreach ($group['rows'] as $rowIndex => $row):
                        ?>
                        <tr>
                            <?php if ($rowIndex === 0): ?>
                                <td rowspan="<?= $rowCount ?>" style="border: 1px solid #000; padding: 4px 6px; text-align: center; vertical-align: middle;"><?= esc($row['GroupPeserta']) ?></td>
                                <td rowspan="<?= $rowCount ?>" style="border: 1px solid #000; padding: 4px 6px; text-align: center; vertical-align: middle;"><?= esc($tanggalFormatted) ?></td>
                                <td rowspan="<?= $rowCount ?>" style="border: 1px solid #000; padding: 4px 6px; text-align: center; vertical-align: middle;"><?= esc($jamFormatted) ?></td>
                            <?php endif; ?>
                            <td style="border: 1px solid #000; padding: 4px 6px; text-align: left;"><?= esc($row['NamaTpq']) ?></td>
                            <td style="border: 1px solid #000; padding: 4px 6px; text-align: left;"><?= esc($row['KelurahanDesa']) ?></td>
                            <td style="border: 1px solid #000; padding: 4px 6px; text-align: center;"><?= esc($row['Jumlah']) ?></td>
                        </tr>
                    <?php
                        $jumlah = (int)$row['Jumlah'];
                        if ($currentJamTime < 13) {
                            $subtotalPagi += $jumlah;
                        } else {
                            $subtotalSiang += $jumlah;
                        }
                    endforeach;

                    $prevTanggal = $currentTanggal;
                    $prevJam     = $currentJam;
                    $prevJamTime = $currentJamTime;
                endforeach;

                if ($subtotalPagi > 0):
                    ?>
                    <tr style="background-color: #ffc107; font-weight: bold;">
                        <td colspan="5" style="border: 1px solid #000; padding: 4px 6px; text-align: right;">Sub</td>
                        <td style="border: 1px solid #000; padding: 4px 6px; text-align: center;"><?= $subtotalPagi ?></td>
                    </tr>
                <?php
                    $subtotalPerTanggal += $subtotalPagi;
                endif;
                if ($subtotalSiang > 0):
                ?>
                    <tr style="background-color: #ffc107; font-weight: bold;">
                        <td colspan="5" style="border: 1px solid #000; padding: 4px 6px; text-align: right;">Sub</td>
                        <td style="border: 1px solid #000; padding: 4px 6px; text-align: center;"><?= $subtotalSiang ?></td>
                    </tr>
                <?php
                    $subtotalPerTanggal += $subtotalSiang;
                endif;
                if ($subtotalPerTanggal > 0):
                ?>
                    <tr style="background-color: #90EE90; font-weight: bold;">
                        <td colspan="5" style="border: 1px solid #000; padding: 4px 6px; text-align: right;">Sub Total</td>
                        <td style="border: 1px solid #000; padding: 4px 6px; text-align: center;"><?= $subtotalPerTanggal ?></td>
                    </tr>
                <?php
                    $grandTotalCalc += $subtotalPerTanggal;
                endif;
                ?>
                <tr style="background-color: #90EE90; font-weight: bold;">
                    <td colspan="5" style="border: 1px solid #000; padding: 4px 6px; text-align: right;">Grand Total</td>
                    <td style="border: 1px solid #000; padding: 4px 6px; text-align: center;"><?= $grandTotalCalc ?></td>
                </tr>
            </tbody>
        </table>
    <?php endif; ?>
</div>
