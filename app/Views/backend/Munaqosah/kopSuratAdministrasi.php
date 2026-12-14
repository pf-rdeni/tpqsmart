<?php
$typeUjian = $typeUjian ?? 'munaqosah';
$tpqInfo = $tpqInfo ?? null;
$logoBase64 = $logoBase64 ?? '';
?>
<!-- KOP SURAT DINAMIS STANDAR -->
<table class="kop-table">
    <tr>
        <?php if (!empty($logoBase64)): ?>
            <td class="kop-logo">
                <img src="<?= $logoBase64; ?>" alt="Logo">
            </td>
        <?php endif; ?>
        <td class="kop-text">
            <?php if ($typeUjian === 'munaqosah'): ?>
                <div class="kop-line-1">PANITIA PELAKSANA MUNAQOSAH SANTRI TPQ</div>
                <div class="kop-line-2">FORUM KOMUNIKASI PENDIDIKAN AL-QUR'AN (FKPQ)</div>
                <div class="kop-line-3">Kecamatan Seri Kuala Lobam - Kabupaten Bintan</div>
            <?php else: ?>
                <?php if (!empty($tpqInfo) && !empty($tpqInfo['NamaTpq'])): ?>
                    <div class="kop-line-1">TAMAN PENDIDIKAN AL-QUR'AN (TPQ)</div>
                    <div class="kop-line-2"><?= esc($tpqInfo['NamaTpq']); ?></div>
                    <?php if (!empty($tpqInfo['Alamat'])): ?>
                        <div class="kop-line-3"><?= esc($tpqInfo['Alamat']); ?></div>
                    <?php endif; ?>
                    <?php
                    $kontakParts = [];
                    if (!empty($tpqInfo['NoHp'])) $kontakParts[] = 'Hp. ' . esc($tpqInfo['NoHp']);
                    if (!empty($tpqInfo['Email'])) $kontakParts[] = 'E-Mail: ' . esc($tpqInfo['Email']);
                    if (!empty($tpqInfo['NoIzinOperasional'])) $kontakParts[] = 'Izin Operasional: ' . esc($tpqInfo['NoIzinOperasional']);
                    if (!empty($tpqInfo['NoStatistik'])) $kontakParts[] = 'No Statistik: ' . esc($tpqInfo['NoStatistik']);
                    ?>
                    <?php if (!empty($kontakParts)): ?>
                        <div class="kop-line-4"><?= implode(' | ', $kontakParts); ?></div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="kop-line-1">PANITIA PELAKSANA PRA-MUNAQOSAH SANTRI</div>
                    <div class="kop-line-2">LEMBAGA PENDIDIKAN AL-QUR'AN (LPQ / TPQ)</div>
                    <div class="kop-line-3">Kecamatan Seri Kuala Lobam - Kabupaten Bintan</div>
                <?php endif; ?>
            <?php endif; ?>
        </td>
    </tr>
</table>
<div class="kop-divider"></div>
