<?php
helper('nilai');



?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Rapor Santri</title>
    <style>
        @page {
            size: 21cm 33cm;
            margin: 15mm;
        }

        body {
            font-family: 'Arial Unicode MS', 'Times New Roman', 'DejaVu Sans', Arial, sans-serif;
            margin: 0;
            padding: 0;
        }

        /* CSS untuk memastikan karakter Arab tidak terpisah */
        .arabic-text {
            font-family: 'Arial Unicode MS', 'Times New Roman', 'DejaVu Sans', serif;
            direction: rtl;
            unicode-bidi: bidi-override;
            text-align: right;
            white-space: nowrap;
            font-feature-settings: "liga" 1, "calt" 1;
        }

        .header {
            text-align: center;
            margin-bottom: 12px;
        }

        /* Kelas bantu untuk teks Arab (RTL) */
        .arabic {
            font-family: 'Arial Unicode MS', 'Times New Roman', 'DejaVu Sans', serif;
            direction: rtl;
            unicode-bidi: bidi-override;
            text-align: right;
            font-feature-settings: "liga" 1, "calt" 1;
        }

        /* CSS khusus untuk kolom terbilang Arab */
        .terbilang-arabic {
            font-family: 'Arial Unicode MS', 'Times New Roman', 'DejaVu Sans', serif;
            direction: rtl;
            unicode-bidi: bidi-override;
            text-align: right;
            writing-mode: horizontal-tb;
            font-feature-settings: "liga" 1, "calt" 1;
            white-space: nowrap;
            word-spacing: normal;
            letter-spacing: normal;
        }

        .header h2 {
            margin: 0;
            font-size: 16px;
        }

        .header h3 {
            margin: 3px 0;
            font-size: 14px;
        }

        .header p {
            margin: 2px 0 0 0;
            font-size: 12px;
        }

        .data-santri {
            margin-bottom: 10px;
        }

        .data-santri table {
            width: 100%;
        }

        .data-santri td {
            padding: 2px 3px;
        }

        .nilai-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .nilai-table th,
        .nilai-table td {
            border: 1px solid #000;
            padding: 4px 5px;
            text-align: left;
            font-size: 10px;
        }

        .nilai-table th {
            background-color: #f0f0f0;
        }

        .semester-title {
            font-size: 14px;
            font-weight: bold;
            margin: 6px 0;
        }

        /* CSS untuk kop lembaga */
        .kop-lembaga {
            text-align: center;
            margin-bottom: 6px;
        }

        .kop-lembaga img {
            max-width: 100%;
            width: auto;
            max-height: 136px;
            height: auto;
            display: block;
            margin: 0 auto;
        }

        /* Media query untuk print */
        @media print {
            .kop-lembaga img {
                max-height: 136px;
            }
        }

        .qr-footer {
            margin-top: 14px;
            padding-top: 6px;
            border-top: 1px solid #ccc;
            font-size: 8.5px;
            color: #555;
            text-align: center;
            page-break-inside: avoid;
        }
    </style>
</head>

<body>
    <!-- Header Rapor -->
    <div class="header">
        <?php if (!empty($tpq['KopLembaga'])): ?>
            <!-- Kop Lembaga -->
            <div class="kop-lembaga">
                <?php
                $kopPath = FCPATH . 'uploads/kop/' . $tpq['KopLembaga'];
                if (file_exists($kopPath)) {
                    // Cek ukuran file untuk optimasi
                    $fileSize = filesize($kopPath);
                    if ($fileSize > 2 * 1024 * 1024) { // Jika file > 2MB
                        // Resize image untuk performa yang lebih baik
                        $imageInfo = getimagesize($kopPath);
                        if ($imageInfo) {
                            $width = $imageInfo[0];
                            $height = $imageInfo[1];
                            $mimeType = $imageInfo['mime'];

                            // Resize jika terlalu besar
                            if ($width > 1200) {
                                $newWidth = 1200;
                                $newHeight = ($height * $newWidth) / $width;

                                // Buat image resource berdasarkan tipe
                                switch ($mimeType) {
                                    case 'image/jpeg':
                                        $source = imagecreatefromjpeg($kopPath);
                                        break;
                                    case 'image/png':
                                        $source = imagecreatefrompng($kopPath);
                                        break;
                                    case 'image/gif':
                                        $source = imagecreatefromgif($kopPath);
                                        break;
                                    default:
                                        $source = false;
                                }

                                if ($source) {
                                    $resized = imagecreatetruecolor($newWidth, $newHeight);
                                    imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

                                    // Output ke buffer
                                    ob_start();
                                    switch ($mimeType) {
                                        case 'image/jpeg':
                                            imagejpeg($resized, null, 85);
                                            break;
                                        case 'image/png':
                                            imagepng($resized, null, 8);
                                            break;
                                        case 'image/gif':
                                            imagegif($resized);
                                            break;
                                    }
                                    $kopContent = ob_get_contents();
                                    ob_end_clean();

                                    imagedestroy($source);
                                    imagedestroy($resized);
                                } else {
                                    $kopContent = file_get_contents($kopPath);
                                }
                            } else {
                                $kopContent = file_get_contents($kopPath);
                            }
                        } else {
                            $kopContent = file_get_contents($kopPath);
                        }
                    } else {
                        $kopContent = file_get_contents($kopPath);
                    }

                    $kopBase64 = base64_encode($kopContent);
                    $kopMimeType = mime_content_type($kopPath);
                    echo '<img src="data:' . $kopMimeType . ';base64,' . $kopBase64 . '" alt="Kop Lembaga" style="max-width: 100%; max-height: 136px; width: auto; height: auto; display: block; margin: 0 auto;">';
                } else {
                    echo '<div style="text-align: center; padding: 20px; border: 1px dashed #ccc;">Kop lembaga tidak ditemukan</div>';
                }
                ?>
            </div>
            <h2>RAPOR SANTRI</h2>
            <p>Tahun Ajaran <?= $tahunAjaran ?> - Semester <?= $semester ?></p>
        <?php else: ?>
            <!-- Fallback jika tidak ada kop lembaga -->
            <h2>RAPOR SANTRI</h2>
            <p>Tahun Ajaran <?= $tahunAjaran ?> Semester <?= $semester ?></p>
        <?php endif; ?>
    </div>

    <!-- Data Santri -->
    <div class="data-santri">
        <table style="font-size: 12px;">
            <tr>
                <td width="150">Nama Santri</td>
                <td>: <?= htmlspecialchars(toTitleCase($santri['NamaSantri'])) ?></td>
            </tr>
            <tr>
                <td>NIS</td>
                <td>: <?= $santri['IdSantri'] ?></td>
            </tr>
            <tr>
                <td>Kelas</td>
                <td>: <?= $nilai[0]->NamaKelas ?? $santri['IdKelas'] ?></td>
            </tr>
        </table>
    </div>

    <!-- Nilai Semester -->
    <table class="nilai-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="30%">Materi</th>
                <th width="15%">Kategori</th>
                <th width="10%">Nilai</th>
                <th width="10%">Huruf</th>
                <th width="10%">Rata Kelas</th>
                <th width="20%">Terbilang</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            foreach ($nilai as $n) :
            ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars(toTitleCase($n->NamaMateri)) ?></td>
                    <td><?= htmlspecialchars(toTitleCase($n->Kategori)) ?></td>
                    <td><?= konversiNilaiAngkaArabic(number_format($n->Nilai, 0)) ?></td>
                    <td><?= konversiHurufArabic(konversiNilaiHuruf($n->Nilai, $settingNilai ?? null)) ?></td>
                    <td><?= konversiNilaiAngkaArabic(number_format($n->RataKelas, 0)) ?></td>
                    <td class="terbilang-arabic"><?= konversiTerbilangArabic(number_format($n->Nilai, 0)) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php
            // Hitung total dan rata-rata
            $total = 0;
            $totalRataKelas = 0;
            $count = count($nilai);
            foreach ($nilai as $n) {
                $total += floatval($n->Nilai);
                $totalRataKelas += floatval($n->RataKelas);
            }
            $rata_rata = number_format($count > 0 ? $total / $count : 0, 1);
            $rata_rata_kelas = number_format($count > 0 ? $totalRataKelas / $count : 0, 0);
            $total=number_format($total, 0);
            ?>
            <tr style="font-weight: bold;">
                <td colspan="3" style="text-align: right;">Total Nilai:</td>
                <td><?= konversiNilaiAngkaArabic($total) ?></td>
                <td></td>
                <td></td>
                <td class="terbilang-arabic"><?= konversiTerbilangArabic($total) ?></td>
            </tr>
            <tr style="font-weight: bold;">
                <td colspan="3" style="text-align: right;">Rata-Rata:</td>
                <td><?= konversiNilaiAngkaArabic($rata_rata) ?></td>
                <td><?= konversiHurufArabic(konversiNilaiHuruf($rata_rata, $settingNilai ?? null)) ?></td>
                <td><?= konversiNilaiAngkaArabic($rata_rata_kelas) ?></td>
                <td class="terbilang-arabic"><?= konversiTerbilangArabic($rata_rata) ?></td>
            </tr>
        </tbody>
    </table>

    <!-- Tabel Absensi (jika ShowAbsensi aktif) -->
    <?php if (!empty($raportSetting) && $raportSetting['ShowAbsensi'] == 1 && !empty($raportSetting['AbsensiData'])): ?>
        <?php
        $absensiData = $raportSetting['AbsensiData'];
        ?>
        <table class="nilai-table" style="margin-bottom: 8px;">
            <thead>
                <tr>
                    <th style="background-color: #e9ecee; padding: 4px; font-size: 11px;">Absensi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="padding: 4px; font-size: 10px;">
                        Jumlah Tidak Masuk : <?= $absensiData['jumlahTidakMasuk'] ?? 0 ?> Hari
                        (Izin: <?= $absensiData['jumlahIzin'] ?? 0 ?>,
                        Alfa: <?= $absensiData['jumlahAlfa'] ?? 0 ?>,
                        Sakit: <?= $absensiData['jumlahSakit'] ?? 0 ?>)
                    </td>
                </tr>
            </tbody>
        </table>
    <?php endif; ?>

    <!-- Tabel Catatan (gabungan catatan opsional guru dan catatan peringkat) -->
    <?php
    $catatanGuru = '';
    $catatanPeringkat = '';

    // Ambil catatan opsional guru jika ada
    if (!empty($raportSetting) && $raportSetting['ShowCatatan'] == 1 && !empty($raportSetting['CatatanData'])) {
        $catatanData = $raportSetting['CatatanData'];
        if (!empty($catatanData['catatanFinal'])) {
            $catatanGuru = $catatanData['catatanFinal'];
        }
    }

    // Ambil catatan peringkat jika ada
    if (!empty($peringkatData) && isset($peringkatData['peringkat']) && isset($peringkatData['batasanPeringkat'])) {
        $peringkat = $peringkatData['peringkat'];
        $batasanPeringkat = $peringkatData['batasanPeringkat'];

        // Konversi peringkat ke ordinal menggunakan fungsi angkaKeKata
        $peringkatOrdinal = angkaKeOrdinal($peringkat);

        // Format peringkat dengan bold: 1 (Pertama)
        $peringkatFormatted = "<strong>{$peringkat} ({$peringkatOrdinal})</strong>";

        // Ambil nama santri dan format dengan bold
        $namaSantri = htmlspecialchars(toTitleCase($santri['NamaSantri']));
        $namaSantriBold = "<strong>" . $namaSantri . "</strong>";

        $catatanPeringkat = "Barokalloh, alhamdulillah ananda " . $namaSantriBold . " berhasil masuk dalam peringkat {$batasanPeringkat} besar dan menempati posisi peringkat " . $peringkatFormatted . ". Tingkatkan atau pertahankan prestasi ini dengan terus belajar dan menjaga semangat yang baik.";
    }

    // Gabungkan catatan jika ada salah satu atau kedua catatan
    $catatanFinal = '';
    if (!empty($catatanGuru) && !empty($catatanPeringkat)) {
        // Jika ada kedua catatan, gabungkan dengan spasi kosong di antara
        $catatanFinal = $catatanGuru . "\n\n" . $catatanPeringkat;
    } elseif (!empty($catatanGuru)) {
        $catatanFinal = $catatanGuru;
    } elseif (!empty($catatanPeringkat)) {
        $catatanFinal = $catatanPeringkat;
    }

    // Tampilkan tabel catatan hanya jika ada catatan
    if (!empty($catatanFinal)):
    ?>
        <table class="nilai-table">
            <thead>
                <tr>
                    <th width="30%">Catatan</th>
                </tr>
                <tr>
                    <td style="text-align: justify; padding: 10px;">
                        <?= nl2br($catatanFinal) ?>
                    </td>
                </tr>
            </thead>
        </table>
    <?php endif; ?>
    <!-- Tanda Tangan Layout Gambar Tabel -->
    <table style="width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 12px; page-break-inside: avoid;">
        <tr>
            <td colspan="5" style="width: 50%; padding: 3px 5px; text-align: right;"> Diberikan di Seri Kuala Lobam Tanggal: <?= $tanggal ?></td>
        </tr>
        <tr>
            <td colspan="2" style="width: 50%; padding: 6px 5px 4px 5px; text-align: center;"><?= (($lembagaType ?? 'TPQ') === 'MDA' ? 'Kepala MDTA' : 'Kepala TPQ') ?></td>
            <td style="width: 50%; padding: 4px 5px;"></td>
            <td colspan="2" style="width: 50%; padding: 6px 5px 4px 5px; text-align: center;">Wali Kelas</td>
        </tr>
        <tr>
            <td colspan="2" style="height: 50px; text-align: center;">
                <?php
                // Cari signature untuk kepala sekolah berdasarkan posisi (Kepala TPQ/MDTA/MDA)
                $kepsekSignature = null;
                foreach ($signatures as $signature) {
                    if (isset($signature['NamaJabatan']) && in_array($signature['NamaJabatan'], ['Kepala TPQ', 'Kepala MDTA', 'Kepala MDA']) && isset($signature['QrCode']) && !empty($signature['QrCode'])) {
                        $kepsekSignature = $signature;
                        break;
                    }
                }

                if ($kepsekSignature && !empty($kepsekSignature['QrCode'])) {
                    $qrPath = FCPATH . 'uploads/qr/' . $kepsekSignature['QrCode'];
                    if (file_exists($qrPath)) {
                        $qrContent = file_get_contents($qrPath);

                        // Buat URL validasi dari token
                        $validationUrl = '';
                        if (!empty($kepsekSignature['Token'])) {
                            $validationUrl = base_url("signature/validateSignature/{$kepsekSignature['Token']}");
                        }

                        // Jika ada URL validasi, bungkus QR code dengan link
                        if (!empty($validationUrl)) {
                            echo '<a href="' . htmlspecialchars($validationUrl) . '" target="_blank" style="display: inline-block;">';
                        }

                        echo '<img src="data:image/svg+xml;base64,' . base64_encode($qrContent) . '" alt="QR Code Kepala Sekolah" style="width: 72px; height: 72px; cursor: pointer;">';

                        if (!empty($validationUrl)) {
                            echo '</a>';
                        }
                    }
                }
                ?>
            </td>
            <td></td>
            <td colspan="2" style="height: 50px; text-align: center;">
                <?php
                // Cari signature untuk wali kelas berdasarkan posisi
                $walasSignature = null;
                foreach ($signatures as $signature) {
                    if (isset($signature['NamaJabatan']) && $signature['NamaJabatan'] == 'Wali Kelas' && isset($signature['QrCode']) && !empty($signature['QrCode'])) {
                        $walasSignature = $signature;
                        break;
                    }
                }

                if ($walasSignature && !empty($walasSignature['QrCode'])) {
                    $qrPath = FCPATH . 'uploads/qr/' . $walasSignature['QrCode'];
                    if (file_exists($qrPath)) {
                        $qrContent = file_get_contents($qrPath);

                        // Buat URL validasi dari token
                        $validationUrl = '';
                        if (!empty($walasSignature['Token'])) {
                            $validationUrl = base_url("signature/validateSignature/{$walasSignature['Token']}");
                        }

                        // Jika ada URL validasi, bungkus QR code dengan link
                        if (!empty($validationUrl)) {
                            echo '<a href="' . htmlspecialchars($validationUrl) . '" target="_blank" style="display: inline-block;">';
                        }

                        echo '<img src="data:image/svg+xml;base64,' . base64_encode($qrContent) . '" alt="QR Code Wali Kelas" style="width: 72px; height: 72px; cursor: pointer;">';

                        if (!empty($validationUrl)) {
                            echo '</a>';
                        }
                    }
                }
                ?>
            </td>
        </tr>
        <tr>
            <td colspan="2" style="width: 50%; padding: 4px 5px 8px 5px; text-align: center;">( <?= htmlspecialchars(formatNamaGuru($tpq['KepalaSekolah'])) ?> )</td>
            <td></td>
            <td colspan="2" style="width: 50%; padding: 4px 5px 8px 5px; text-align: center;">( <?= htmlspecialchars(formatNamaGuru($santri['WaliKelas'])) ?> )</td>
        </tr>
        <tr>
            <td colspan="5" style="padding: 8px 5px 4px 5px; text-align: center;">Mengetahui Orang Tua/Wali Santri</td>
        </tr>
        <tr>
            <td colspan="5" style="height: 72px;"></td>
        </tr>
        <tr>
            <td colspan="5" style="padding: 4px 5px; text-align: center;">( <?= $santri['StatusAyah'] == 'Masih Hidup' ? htmlspecialchars(toTitleCase($santri['NamaAyah'])) : ($santri['NamaWali'] ? htmlspecialchars(toTitleCase($santri['NamaWali'])) : '...........................') ?> )</td>
        </tr>
    </table>

    <?php
    $hasKepsekQr = !empty($kepsekSignature['QrCode']) && file_exists(FCPATH . 'uploads/qr/' . $kepsekSignature['QrCode']);
    $hasWalasQr = !empty($walasSignature['QrCode']) && file_exists(FCPATH . 'uploads/qr/' . $walasSignature['QrCode']);
    if ($hasKepsekQr || $hasWalasQr):
    ?>
        <div class="qr-footer">
            Dokumen ini disahkan secara elektronik melalui sistem <strong>tpqsmart.simpedis.com</strong>. Pindai QR Code untuk memverifikasi keaslian.
        </div>
    <?php endif; ?>
</body>

</html>