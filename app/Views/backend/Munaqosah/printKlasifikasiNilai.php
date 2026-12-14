<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= esc($title ?? 'Pedoman Standar Range Nilai Munaqosah'); ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.2cm 1.5cm;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #111827;
            margin: 0;
            padding: 0;
            background-color: #fff;
            font-size: 9.5pt;
            line-height: 1.4;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .container {
            width: 100%;
        }

<?= view('backend/Munaqosah/klasifikasiNilaiStyles'); ?>
    </style>
</head>
<body>
    <div class="container">
<?= view('backend/Munaqosah/klasifikasiNilaiSection', [
    'typeUjian' => $typeUjian ?? 'munaqosah',
    'idTahunAjaran' => $idTahunAjaran ?? '',
    'tpqInfo' => $tpqInfo ?? null,
    'logoBase64' => $logoBase64 ?? '',
    'kategoriKesalahan' => $kategoriKesalahan ?? [],
    'nilaiMaximal' => $nilaiMaximal ?? 99,
    'nilaiMinimal' => $nilaiMinimal ?? 40,
    'nilaiKelulusan' => $nilaiKelulusan ?? 65,
]); ?>
    </div>
</body>
</html>
