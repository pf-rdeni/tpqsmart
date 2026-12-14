<?php
/**
 * Shared Partial: Pedoman Standar Klasifikasi & Range Nilai Kesalahan
 * Digunakan oleh printKlasifikasiNilai.php, printInfoJuri.php, dan printAllInfoJuri.php
 *
 * Variabel yang diharapkan:
 * - $typeUjian, $idTahunAjaran, $tpqInfo
 * - $kategoriKesalahan
 * - $nilaiMaximal, $nilaiMinimal, $nilaiKelulusan
 * - Opsional: $juriTarget (array data juri), $klasifikasiScope ('juri' | 'all')
 */
$juriTarget = $juriTarget ?? null;
$klasifikasiScope = $klasifikasiScope ?? 'all';
$showKop = $showKop ?? true;
$showSignature = $showSignature ?? true;
?>
<div class="klasifikasi-section">
    <?php if ($showKop): ?>
        <?= view('backend/Munaqosah/kopSuratAdministrasi', [
            'typeUjian' => $typeUjian ?? 'munaqosah',
            'tpqInfo' => $tpqInfo ?? null,
            'logoBase64' => $logoBase64 ?? '',
        ]); ?>
    <?php endif; ?>

    <!-- JUDUL DOKUMEN -->
    <div class="doc-header">
        <h4>PEDOMAN STANDAR KLASIFIKASI &amp; RANGE NILAI KESALAHAN</h4>
        <p>Panduan Resmi Penilaian Dewan Juri Penguji Pelaksanaan Ujian <?= (($typeUjian ?? 'munaqosah') === 'pra-munaqosah') ? 'Pra-Munaqosah' : 'Munaqosah'; ?></p>
    </div>

    <?php if (!empty($juriTarget)): ?>
        <div class="juri-context-banner">
            <strong>Juri:</strong> <?= esc($juriTarget['NamaJuri'] ?? $juriTarget['UsernameJuri'] ?? '-'); ?>
            (<?= esc($juriTarget['UsernameJuri'] ?? '-'); ?>)
            &nbsp;|&nbsp;
            <strong>Grup Materi:</strong> <?= esc($juriTarget['NamaMateriGrup'] ?? '-'); ?>
            <?php if (!empty($juriTarget['RoomId'])): ?>
                &nbsp;|&nbsp; <strong>Ruangan:</strong> <?= esc($juriTarget['RoomId']); ?>
            <?php endif; ?>
            <?php if ($klasifikasiScope === 'juri'): ?>
                <div style="font-size: 7.8pt; color: #0369a1; margin-top: 2px;">
                    * Menampilkan kriteria standarisasi khusus untuk grup materi yang diampu juri ini.
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- TABEL RANGE NILAI PER MATERI PENGUJIAN -->
    <?php if (!empty($kategoriKesalahan)): ?>
        <?php
        $groupedKategori = [];
        foreach ($kategoriKesalahan as $kk) {
            $materi = !empty($kk['NamaKategoriMateri']) ? $kk['NamaKategoriMateri'] : 'Materi Umum / Lainnya';
            $groupedKategori[$materi][] = $kk;
        }
        ?>
        <?php foreach ($groupedKategori as $namaMateri => $items): ?>
            <div class="materi-group-block">
                <div class="materi-header-banner">
                    Materi Pengujian: <?= esc($namaMateri); ?>
                </div>

                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 8%;">No</th>
                            <th style="width: 25%;">Range Nilai</th>
                            <th style="width: 67%; text-align: left;">Kriteria Poin Penilaian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        foreach ($items as $item):
                            $rangeText = esc($item['NilaiMin']) . ' - ' . esc($item['NilaiMax']);
                        ?>
                            <tr>
                                <td style="text-align: center; font-weight: bold;"><?= $no++; ?></td>
                                <td style="text-align: center;">
                                    <span class="range-badge"><?= $rangeText; ?></span>
                                </td>
                                <td><?= esc($item['NamaKategoriKesalahan']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="materi-group-block">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 8%;">No</th>
                        <th style="width: 25%;">Range Nilai</th>
                        <th style="width: 67%; text-align: left;">Kriteria Poin Penilaian</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="3" style="text-align: center; color: #94a3b8; padding: 15px;">
                            <?= !empty($juriTarget) && $klasifikasiScope === 'juri'
                                ? 'Belum ada data kategori kesalahan yang terhubung dengan grup materi juri ini.'
                                : 'Belum ada data kategori kesalahan yang tersimpan dalam sistem.'; ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <!-- CATATAN & PETUNJUK DEWAN JURI -->
    <div class="notes-box">
        <h5>Ketentuan dan Tata Tertib Penilaian:</h5>
        <ol>
            <li>Dewan Juri wajib melakukan penilaian secara objektif, adil, dan berpedoman pada rentang nilai kesalahan di atas.</li>
            <li>Setiap santri memulai dengan skor dasar maksimal (<strong><?= esc($nilaiMaximal ?? 99); ?> poin</strong>) pada setiap materi uji dengan batas nilai minimal <strong><?= esc($nilaiMinimal ?? 40); ?> poin</strong>.</li>
            <li>Standar threshold kelulusan munaqosah minimal adalah <strong><?= esc($nilaiKelulusan ?? 65); ?> poin</strong>.</li>
            <li>Pengurangan nilai dilakukan berdasarkan akumulasi kesalahan ringan, sedang, maupun berat yang terjadi selama pengujian.</li>
            <li>Nilai akhir diinputkan ke dalam sistem TPQSmart oleh masing-masing juri ruangan.</li>
        </ol>
    </div>

    <!-- FOOTER INFO STANDAR -->
    <table class="footer-table">
        <tr>
            <td style="text-align: left;">Dokumen Resmi Panitia Pelaksana | TPQSmart System</td>
            <td style="text-align: right;">Dicetak pada: <?= date('d/m/Y H:i'); ?> WIB</td>
        </tr>
    </table>
</div>
