<?php

if (!function_exists('resolveKopImageDataUri')) {
    /**
     * Konversi file gambar kop menjadi data URI base64.
     */
    function resolveKopImageDataUri(string $relativeDir, ?string $filename): ?string
    {
        if (empty($filename)) {
            return null;
        }
        $path = FCPATH . trim($relativeDir, '/\\') . '/' . $filename;
        if (!file_exists($path)) {
            return null;
        }
        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = ($ext === 'png') ? 'image/png' : (($ext === 'webp') ? 'image/webp' : 'image/jpeg');
        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
    }
}

if (!function_exists('getKopSuratData')) {
    /**
     * Helper Unified untuk Merender Kop Surat Lembaga
     * 
     * Mendukung:
     * - Kop TPQ (tbl_tpq)
     * - Kop MDA / MDTA (tbl_mda)
     * - Kop FKPQ Forum Komunikasi (tbl_fkpq)
     * - Kop Kepanitiaan Custom (tbl_surat_kop_custom)
     * - Tanpa Kop
     *
     * @param string|null $sumberKop ('TPQ', 'MDA', 'FKPQ', 'Kepanitiaan', 'TanpaKop')
     * @param int|string|null $idTpq
     * @param int|string|null $idKopCustom
     * @return array ['imageSrc' => string|null, 'text' => array|null, 'hasGaris' => bool]
     */
    function getKopSuratData(?string $sumberKop, $idTpq = null, $idKopCustom = null): array
    {
        $idKopCustom = !empty($idKopCustom) ? (int)$idKopCustom : null;
        $idTpq       = ($idTpq !== null && $idTpq !== '' && (string)$idTpq !== '0') ? (string)$idTpq : null;
        $db = \Config\Database::connect();
        $kopImageSrc = null;
        $kopText     = null;

        if ($sumberKop === 'TanpaKop') {
            return [
                'imageSrc' => null,
                'text'     => null,
                'hasGaris' => false,
            ];
        }

        if ($sumberKop === 'Kepanitiaan' && !empty($idKopCustom)) {
            $kopRow = $db->table('tbl_surat_kop_custom')->where('Id', (int)$idKopCustom)->get()->getRowArray();
            if ($kopRow && !empty($kopRow['GambarKop'])) {
                $kopImageSrc = resolveKopImageDataUri('uploads/kop_custom', $kopRow['GambarKop'])
                    ?? resolveKopImageDataUri('uploads/administrasi/kop', $kopRow['GambarKop']);
            }
        } elseif ($sumberKop === 'FKPQ') {
            $fkpq = $db->table('tbl_fkpq')->get()->getRowArray();
            if ($fkpq) {
                $kopFile     = $fkpq['KopLembaga'] ?? ($fkpq['KopSurat'] ?? null);
                $kopImageSrc = resolveKopImageDataUri('uploads/kop', $kopFile);
            }

            if (!$kopImageSrc) {
                $namaFkpq = $fkpq['NamaFkpq'] ?? ($fkpq['NamaLembaga'] ?? 'FORUM KOMUNIKASI PENDIDIKAN AL-QUR\'AN (FKPQ)');
                $noTelp   = $fkpq['NoHp'] ?? ($fkpq['NoTelp'] ?? '');
                $kopText = [
                    'nama'        => $namaFkpq,
                    'namaLembaga' => $namaFkpq,
                    'subJudul'    => 'KABUPATEN BINTAN - KEPULAUAN RIAU',
                    'alamat'      => !empty($fkpq['Alamat']) ? $fkpq['Alamat'] : 'Sekretariat: Kemenag Kab. Bintan',
                    'kontak'      => !empty($noTelp) ? ('Telp/WA: ' . $noTelp) : '',
                    'noIzin'      => '',
                ];
            }
        } elseif ($sumberKop === 'MDA') {
            $mda = null;
            if ($idTpq !== null) {
                $mda = $db->table('tbl_mda')->where('IdTpq', $idTpq)->get()->getRowArray();
            }
            if (!$mda) {
                $mda = $db->table('tbl_mda')->get()->getRowArray();
            }
            if ($mda) {
                $kopFile     = $mda['KopLembaga'] ?? ($mda['KopSurat'] ?? null);
                $kopImageSrc = resolveKopImageDataUri('uploads/kop', $kopFile);
            }

            if (!$kopImageSrc) {
                $namaMda = $mda['NamaTpq'] ?? ($mda['NamaMda'] ?? 'MADRASAH DINIYAH TAKMILIYAH AWALIYAH');
                $noTelp  = $mda['NoHp'] ?? ($mda['NoTelp'] ?? '');
                $kopText = [
                    'nama'        => $namaMda,
                    'namaLembaga' => $namaMda,
                    'subJudul'    => 'KABUPATEN BINTAN',
                    'alamat'      => !empty($mda['Alamat']) ? $mda['Alamat'] : '',
                    'kontak'      => !empty($noTelp) ? ('Telp: ' . $noTelp) : '',
                    'noIzin'      => '',
                ];
            }
        } else {
            // Default: Kop TPQ
            $tpq = null;
            if ($idTpq !== null) {
                $tpq = $db->table('tbl_tpq')->where('IdTpq', $idTpq)->get()->getRowArray();
            }
            if (!$tpq) {
                $tpq = $db->table('tbl_tpq')->get()->getRowArray();
            }

            if ($tpq) {
                $kopFile     = $tpq['KopLembaga'] ?? ($tpq['KopSurat'] ?? null);
                $kopImageSrc = resolveKopImageDataUri('uploads/kop', $kopFile);
            }

            if (!$kopImageSrc) {
                $namaTpq = !empty($tpq['NamaTpq']) ? strtoupper($tpq['NamaTpq']) : 'TAMAN PENDIDIKAN AL-QUR\'AN';
                $noTelp  = $tpq['NoHp'] ?? ($tpq['NoTelp'] ?? '');
                $kopText = [
                    'nama'        => $namaTpq,
                    'namaLembaga' => $namaTpq,
                    'subJudul'    => 'LEMBAGA PENDIDIKAN AL-QUR\'AN',
                    'alamat'      => !empty($tpq['Alamat']) ? $tpq['Alamat'] : '',
                    'kontak'      => !empty($noTelp) ? ('Telp/HP: ' . $noTelp) : '',
                    'noIzin'      => !empty($tpq['NomorIjinOperasional']) ? ('Izin Operasional: ' . $tpq['NomorIjinOperasional']) : '',
                ];
            }
        }

        return [
            'imageSrc' => $kopImageSrc,
            'text'     => $kopText,
            'hasGaris' => empty($kopImageSrc) && !empty($kopText),
        ];
    }
}

if (!function_exists('formatNamaGelar')) {
    /**
     * Standardisasi format penulisan Nama dan Titel / Gelar
     * Contoh:
     * - "DeNI RUSaNDI" -> "Deni Rusandi"
     * - "DENI RUSANDI, S.PD" -> "Deni Rusandi, S.Pd"
     * - "DENI RUSANDI S.PD.I" -> "Deni Rusandi, S.Pd.I"
     * - "DR. H. ZAKIRMAN, S.KOM, M.M" -> "Dr. H. Zakirman, S.Kom, M.M"
     *
     * @param string|null $raw
     * @return string
     */
    function formatNamaGelar(?string $raw): string
    {
        if (empty($raw)) {
            return '';
        }
        $raw = trim($raw);

        static $gelarMap = [
            // Gelar Depan
            'dr'       => 'Dr.',
            'dr.'      => 'Dr.',
            'dokter'   => 'dr.',
            'drg'      => 'drg.',
            'drg.'     => 'drg.',
            'drs'      => 'Drs.',
            'drs.'     => 'Drs.',
            'dra'      => 'Dra.',
            'dra.'     => 'Dra.',
            'prof'     => 'Prof.',
            'prof.'    => 'Prof.',
            'ir'       => 'Ir.',
            'ir.'      => 'Ir.',
            'h'        => 'H.',
            'h.'       => 'H.',
            'hj'       => 'Hj.',
            'hj.'      => 'Hj.',
            'kh'       => 'K.H.',
            'kh.'      => 'K.H.',
            'k.h.'     => 'K.H.',
            'ust'      => 'Ust.',
            'ust.'     => 'Ust.',
            'ustadz'   => 'Ustadz',
            'kyai'     => 'Kyai',
            'tgk'      => 'Tgk.',
            'tgk.'     => 'Tgk.',

            // Gelar Belakang Sarjana & Diploma
            's.pd'     => 'S.Pd',
            'spd'      => 'S.Pd',
            's.pd.i'   => 'S.Pd.I',
            'spdi'     => 'S.Pd.I',
            's.kom'    => 'S.Kom',
            'skom'     => 'S.Kom',
            's.e'      => 'S.E',
            'se'       => 'S.E',
            's.ag'     => 'S.Ag',
            'sag'      => 'S.Ag',
            's.h'      => 'S.H',
            'sh'       => 'S.H',
            's.t'      => 'S.T',
            'st'       => 'S.T',
            's.sos'    => 'S.Sos',
            'ssos'     => 'S.Sos',
            's.si'     => 'S.Si',
            'ssi'      => 'S.Si',
            's.ked'    => 'S.Ked',
            'sked'     => 'S.Ked',
            's.kep'    => 'S.Kep',
            'skep'     => 'S.Kep',
            's.farm'   => 'S.Farm',
            'sfarm'    => 'S.Farm',
            's.psi'    => 'S.Psi',
            'spsi'     => 'S.Psi',
            's.sn'     => 'S.Sn',
            's.pt'     => 'S.Pt',
            's.p'      => 'S.P',
            'sp'       => 'S.P',
            's.ip'     => 'S.I.P',
            's.i.p'    => 'S.I.P',
            'sip'      => 'S.I.P',
            's.sos.i'  => 'S.Sos.I',
            'ssosi'    => 'S.Sos.I',
            's.hum'    => 'S.Hum',
            'shum'     => 'S.Hum',
            's.pd.sd'  => 'S.Pd.SD',
            'spdsd'    => 'S.Pd.SD',
            's.th.i'   => 'S.Th.I',
            'sthi'     => 'S.Th.I',
            's.sy'     => 'S.Sy',
            'ssy'      => 'S.Sy',
            's.e.i'    => 'S.E.I',
            'sei'      => 'S.E.I',
            's.ak'     => 'S.Ak',
            'sak'      => 'S.Ak',
            's.ab'     => 'S.A.B',
            'sab'      => 'S.A.B',
            's.ap'     => 'S.A.P',
            'sap'      => 'S.A.P',
            's.tr.kom' => 'S.Tr.Kom',
            's.tr.t'   => 'S.Tr.T',
            's.tr.keb' => 'S.Tr.Keb',
            's.tr.kes' => 'S.Tr.Kes',
            's.tr.ak'  => 'S.Tr.Ak',
            's.tr.par' => 'S.Tr.Par',
            's.st'     => 'S.ST',
            's.s.t'    => 'S.ST',
            'sst'      => 'S.ST',
            's.keb'    => 'S.Keb',
            'skeb'     => 'S.Keb',
            's.gz'     => 'S.Gz',
            'sgz'      => 'S.Gz',
            's.km'     => 'S.KM',
            'skm'      => 'S.KM',
            's.par'    => 'S.Par',
            's.hut'    => 'S.Hut',
            's.pi'     => 'S.Pi',
            's.kel'    => 'S.Kel',
            's.mat'    => 'S.Mat',
            's.stat'   => 'S.Stat',
            's.i.kom'  => 'S.I.Kom',
            'sikom'    => 'S.I.Kom',
            's.e.sy'   => 'S.E.Sy',
            'sesy'     => 'S.E.Sy',
            's.h.i'    => 'S.H.I',
            'shi'      => 'S.H.I',
            's.pd.aud' => 'S.Pd.AUD',
            'a.md'     => 'A.Md',
            'amd'      => 'A.Md',
            'a.md.keb' => 'A.Md.Keb',
            'a.md.kep' => 'A.Md.Kep',
            'a.md.kom' => 'A.Md.Kom',
            'a.md.ak'  => 'A.Md.Ak',
            'a.md.farm'=> 'A.Md.Farm',
            'm.keb'    => 'M.Keb',
            'm.kes'    => 'M.Kes',
            'mkes'     => 'M.Kes',
            'm.kn'     => 'M.Kn',
            'mkn'      => 'M.Kn',
            'm.ak'     => 'M.Ak',
            'mak'      => 'M.Ak',
            'm.psi'    => 'M.Psi',
            'm.farm'   => 'M.Farm',
            'm.stat'   => 'M.Stat',
            'm.e'      => 'M.E',
            'me'       => 'M.E',
            'm.e.sy'   => 'M.E.Sy',
            'm.h.i'    => 'M.H.I',
            'sp.a'     => 'Sp.A',
            'sp.pd'    => 'Sp.PD',
            'sp.og'    => 'Sp.OG',
            'sp.b'     => 'Sp.B',
            'ns'       => 'Ns.',
            'ns.'      => 'Ns.',
            'apt'      => 'Apt.',
            'apt.'     => 'Apt.',

            // Gelar Belakang Magister & Doktoral
            'm.pd'     => 'M.Pd',
            'mpd'      => 'M.Pd',
            'm.pd.i'   => 'M.Pd.I',
            'mpdi'     => 'M.Pd.I',
            'm.kom'    => 'M.Kom',
            'mkom'     => 'M.Kom',
            'm.m'      => 'M.M',
            'mm'       => 'M.M',
            'm.ag'     => 'M.Ag',
            'mag'      => 'M.Ag',
            'm.si'     => 'M.Si',
            'msi'      => 'M.Si',
            'm.h'      => 'M.H',
            'mh'       => 'M.H',
            'm.t'      => 'M.T',
            'mt'       => 'M.T',
            'm.sc'     => 'M.Sc',
            'msc'      => 'M.Sc',
            'm.a'      => 'M.A',
            'ma'       => 'M.A',
            'm.b.a'    => 'M.B.A',
            'mba'      => 'M.B.A',
            'b.a'      => 'B.A',
            'ba'       => 'B.A',
            'lc'       => 'Lc.',
            'lc.'      => 'Lc.',
            'ph.d'     => 'Ph.D',
            'phd'      => 'Ph.D',
            'll.m'     => 'LL.M',
            'llm'      => 'LL.M',
            'ak'       => 'Ak.',
            'ak.'      => 'Ak.',
            'cpa'      => 'CPA',
            'ca'       => 'CA'
        ];

        // Simpan bagian penjelas dalam kurung jika ada (misal: "(Wali Aqilah Gunawan)")
        $extraBracket = '';
        if (preg_match('/\s*(\([^)]+\))\s*$/', $raw, $mBracket)) {
            $raw = trim(substr($raw, 0, -strlen($mBracket[0])));
            $inner = trim($mBracket[1], " ()");
            $extraBracket = ' (' . mb_convert_case($inner, MB_CASE_TITLE, 'UTF-8') . ')';
        }

        // Pisahkan nama utama dan gelar di belakang koma
        $parts = array_map('trim', explode(',', $raw));
        $namaUtama = array_shift($parts);

        $words = preg_split('/\s+/', $namaUtama);
        $formattedWords = [];
        $gelarBelakangAuto = [];

        foreach ($words as $idx => $w) {
            $wClean = strtolower(trim($w));
            $wNoDot = rtrim($wClean, '.');

            // Jika kata di akhir dan merupakan gelar belakang (misal "Deni Rusandi S.Pd")
            if ($idx > 0 && (isset($gelarMap[$wClean]) || isset($gelarMap[$wNoDot]))) {
                $canonical = $gelarMap[$wClean] ?? $gelarMap[$wNoDot];
                if (!in_array($wNoDot, ['h', 'hj', 'dr', 'drs', 'dra', 'prof', 'ir', 'kh', 'ust', 'ustadz', 'kyai', 'tgk'])) {
                    $gelarBelakangAuto[] = $canonical;
                    continue;
                }
            }

            // Cek gelar depan
            if (isset($gelarMap[$wClean])) {
                $formattedWords[] = $gelarMap[$wClean];
            } elseif (isset($gelarMap[$wNoDot]) && in_array($wNoDot, ['h', 'hj', 'dr', 'drs', 'dra', 'prof', 'ir', 'kh', 'ust', 'ustadz', 'kyai', 'tgk'])) {
                $formattedWords[] = $gelarMap[$wNoDot];
            } else {
                // Partikel nama bin / binti dsb
                if (in_array($wClean, ['bin', 'binti', 'ibn', 'van', 'de']) && $idx > 0) {
                    $formattedWords[] = $wClean;
                } else {
                    $formattedWords[] = mb_convert_case($w, MB_CASE_TITLE, 'UTF-8');
                }
            }
        }

        $formattedNama = implode(' ', $formattedWords);

        // Format gelar belakang yang dipisahkan koma
        $allGelar = array_merge($gelarBelakangAuto, $parts);
        $formattedGelar = [];
        foreach ($allGelar as $g) {
            $gTrim = trim($g);
            if (empty($gTrim)) continue;
            $gLower = strtolower($gTrim);
            $gNoDot = rtrim($gLower, '.');

            if (isset($gelarMap[$gLower])) {
                $formattedGelar[] = $gelarMap[$gLower];
            } elseif (isset($gelarMap[$gNoDot])) {
                $formattedGelar[] = $gelarMap[$gNoDot];
            } else {
                if (strlen($gTrim) <= 4 && !str_contains($gTrim, '.')) {
                    $formattedGelar[] = strtoupper($gTrim);
                } elseif (str_contains($gTrim, '.')) {
                    $segs = explode('.', $gTrim);
                    $fmtSegs = [];
                    foreach ($segs as $seg) {
                        if ($seg === '') {
                            $fmtSegs[] = '';
                            continue;
                        }
                        $fmtSegs[] = (strlen($seg) <= 2)
                            ? strtoupper($seg)
                            : mb_convert_case($seg, MB_CASE_TITLE, 'UTF-8');
                    }
                    $formattedGelar[] = implode('.', $fmtSegs);
                } else {
                    $formattedGelar[] = mb_convert_case($gTrim, MB_CASE_TITLE, 'UTF-8');
                }
            }
        }

        if (!empty($formattedGelar)) {
            $formattedNama .= ', ' . implode(', ', $formattedGelar);
        }

        return $formattedNama . $extraBracket;
    }
}

if (!function_exists('resolveHighestApprover')) {
    /**
     * Tentukan penandatangan / mengetahui dengan level jabatan tertinggi untuk persetujuan final release.
     * Contoh: Kepala Desa > Camat/Kemenag > Ketua/Kepala TPQ > Wakil > Bendahara > Sekretaris.
     *
     * @return array{nama: string, jabatan: string}
     */
    function resolveHighestApprover(array $renderedSigners = [], ?array $ttd1 = null, ?array $ttd2 = null): array
    {
        $candidates = [];
        foreach ($renderedSigners as $rs) {
            if (!empty($rs['nama'])) {
                $candidates[] = $rs;
            }
        }
        if (empty($candidates)) {
            if (!empty($ttd1['nama'])) $candidates[] = $ttd1;
            if (!empty($ttd2['nama'])) $candidates[] = $ttd2;
        }
        if (empty($candidates)) {
            return ['nama' => '', 'jabatan' => ''];
        }

        $scoreSigner = static function (array $s): int {
            $jab = strtolower(trim((string)($s['jabatan'] ?? '')));
            $pos = strtolower(trim((string)($s['posisi'] ?? '')));
            $labelMengetahui = strtolower(trim((string)($s['label_mengetahui'] ?? '')));
            $score = 20;

            if (preg_match('/\b(bupati|walikota|gubernur)\b/', $jab)) {
                $score = 100;
            } elseif (preg_match('/\b(camat|kakanmenag|kemenag|kepala kantor)\b/', $jab)) {
                $score = 90;
            } elseif (preg_match('/\b(kepala desa|kades|lurah)\b/', $jab)) {
                $score = 80;
            } elseif (preg_match('/\b(pembina|penasihat|ketua yayasan|direktur|pimpinan)\b/', $jab)) {
                $score = 70;
            } elseif (preg_match('/\b(ketua|kepala tpq|kepala sekolah|kepala madrasah|kepala)\b/', $jab) && !preg_match('/\b(wakil)\b/', $jab)) {
                $score = 60;
            } elseif (preg_match('/\b(wakil ketua|wakil kepala|wakil)\b/', $jab)) {
                $score = 50;
            } elseif (preg_match('/\b(bendahara)\b/', $jab)) {
                $score = 35;
            } elseif (preg_match('/\b(sekretaris)\b/', $jab)) {
                $score = 30;
            }

            // Mengetahui / posisi tengah mendapat prioritas lebih tinggi jika setara
            if ($pos === 'tengah' || str_contains($jab, 'mengetahui') || str_contains($labelMengetahui, 'mengetahui')) {
                $score += 15;
            } elseif ($pos === 'kanan') {
                $score += 2;
            }

            return $score;
        };

        $best = $candidates[0];
        $bestScore = $scoreSigner($best);
        foreach ($candidates as $idx => $cand) {
            if ($idx === 0) continue;
            $sc = $scoreSigner($cand);
            if ($sc > $bestScore) {
                $best = $cand;
                $bestScore = $sc;
            }
        }

        $namaRaw = trim((string)($best['nama'] ?? ''));
        $namaFmt = ($namaRaw !== '' && function_exists('formatNamaGelar')) ? formatNamaGelar($namaRaw) : $namaRaw;
        return [
            'nama'    => $namaFmt,
            'jabatan' => trim((string)($best['jabatan'] ?? '')),
        ];
    }
}

if (!function_exists('resolveSapaanPenerima')) {
    /**
     * Tentukan sapaan penerima (Bapak/Ibu/Ustadz/Ustadzah) secara konsisten untuk header tujuan maupun isi surat.
     */
    function resolveSapaanPenerima(array $penerima = [], array $cfg = [], bool $allowEmptyForKedinasan = true): string
    {
        $preset      = $cfg['preset'] ?? 'lembaga_umum';
        $sebutanMode = $cfg['sebutan_mode'] ?? 'auto';

        if ($sebutanMode === 'bapak_ibu') {
            return 'Bapak/Ibu';
        }
        if ($sebutanMode === 'ustadz_ustadzah') {
            return 'Ustadz/Ustadzah';
        }
        if ($sebutanMode === 'bapak') {
            return 'Bapak';
        }
        if ($sebutanMode === 'ibu') {
            return 'Ibu';
        }
        if ($sebutanMode === 'none') {
            return $allowEmptyForKedinasan ? '' : 'Bapak/Ibu';
        }

        if ($preset === 'lembaga_guru') {
            $sebutan = $penerima['sapaan_otomatis'] ?? '';
            if ($sebutan === '' && !empty($penerima['jenis_kelamin'])) {
                $jk = strtolower(trim((string)$penerima['jenis_kelamin']));
                $sebutan = (strpos($jk, 'l') === 0) ? 'Ustadz' : ((strpos($jk, 'p') === 0) ? 'Ustadzah' : 'Ustadz/Ustadzah');
            }
            return $sebutan !== '' ? $sebutan : 'Ustadz/Ustadzah';
        }

        if ($preset === 'lembaga_wali') {
            return $penerima['sapaan_wali'] ?? 'Bapak/Ibu';
        }

        $jk = strtoupper(trim((string)($penerima['jenis_kelamin'] ?? '')));
        if (strpos($jk, 'L') === 0) {
            return 'Bapak';
        }
        if (strpos($jk, 'P') === 0) {
            return 'Ibu';
        }
        if (!empty($penerima['sapaan_otomatis'])) {
            return (string)$penerima['sapaan_otomatis'];
        }

        if ($preset === 'kedinasan' && $allowEmptyForKedinasan) {
            return '';
        }
        return 'Bapak/Ibu';
    }
}

if (!function_exists('renderTujuanSuratHtml')) {
    /**
     * Merender blok tujuan surat (Kepada / Yth.) sesuai konfigurasi preset Kedinasan / Lembaga.
     */
    function renderTujuanSuratHtml(array $surat, array $penerima = [], array $cfg = [], ?array $tpq = null): string
    {
        $preset          = $cfg['preset'] ?? 'lembaga_umum';
        $sapaanAwal      = (($cfg['sapaan_awal'] ?? 'Yth.') === 'Kepada Yth.') ? 'Kepada Yth.' : 'Yth.';
        $sebutanMode     = $cfg['sebutan_mode'] ?? 'auto';
        $urutanKedinasan = $cfg['urutan_kedinasan'] ?? 'nama_dulu';
        $showJabatan     = !isset($cfg['show_jabatan']) || !empty($cfg['show_jabatan']);
        $showInstansi    = !isset($cfg['show_instansi']) || !empty($cfg['show_instansi']);
        $showAlamat      = !isset($cfg['show_alamat']) || !empty($cfg['show_alamat']);
        $waliMode        = $cfg['wali_mode'] ?? 'individu';
        $waliKelasMode   = $cfg['wali_kelas_mode'] ?? 'auto';
        $waliKelasText   = trim((string)($cfg['wali_kelas_text'] ?? ''));
        $showSantri      = !isset($cfg['show_santri']) || !empty($cfg['show_santri']);
        $formatLokasi    = $cfg['format_lokasi'] ?? 'sebaris';
        $indentYth       = !empty($cfg['indent_yth']) && $sapaanAwal === 'Yth.';

        $tpqNamaRaw = trim((string)($tpq['NamaTpq'] ?? ''));
        $tpqLabel   = $tpqNamaRaw !== ''
            ? ((stripos($tpqNamaRaw, 'tpq') === 0) ? ucwords(strtolower($tpqNamaRaw)) : ('TPQ ' . ucwords(strtolower($tpqNamaRaw))))
            : 'TPQ';

        $normalizeLembaga = static function (?string $text) use ($tpqNamaRaw, $tpqLabel): string {
            $t = trim((string)$text);
            if ($t === '') {
                return '';
            }
            if ($tpqNamaRaw !== '' && strcasecmp($t, $tpqNamaRaw) === 0) {
                return $tpqLabel;
            }
            if ($t === strtoupper($t) && strlen($t) > 4 && strpos($t, ' ') === false) {
                return 'TPQ ' . ucwords(strtolower($t));
            }
            return $t;
        };

        $rawNama = $penerima['wali'] ?? ($penerima['NamaPenerima'] ?? ($penerima['nama'] ?? ($surat['TujuanNama'] ?? '')));
        // Hilangkan suffix "(Wali ...)" jika ada agar bersih
        $rawNamaClean = trim((string)preg_replace('/\s*\(Wali\s+[^)]+\)\s*$/i', '', (string)$rawNama));
        $namaFormatted = ($rawNamaClean !== '' && function_exists('formatNamaGelar'))
            ? formatNamaGelar($rawNamaClean)
            : ($rawNamaClean !== '' ? $rawNamaClean : '-');

        $jabatanRaw  = $penerima['jabatan'] ?? ($penerima['JabatanPenerima'] ?? ($surat['TujuanJabatan'] ?? ''));
        $jabatanNorm = $normalizeLembaga($jabatanRaw);
        $instansiRaw = $penerima['instansi'] ?? ($surat['TujuanInstansi'] ?? '');
        $instansiNorm = $normalizeLembaga($instansiRaw);
        $alamat      = trim((string)($penerima['alamat'] ?? ($surat['TujuanAlamat'] ?? '')));
        $kota        = trim((string)($penerima['kota'] ?? ($surat['TujuanKota'] ?? 'Tempat')));
        if ($kota === '') {
            $kota = 'Tempat';
        }

        // Tentukan sebutan sebelum nama
        $sebutan = resolveSapaanPenerima($penerima, $cfg, true);

        $namaDenganSebutan = trim(($sebutan !== '' ? ($sebutan . ' ') : '') . $namaFormatted);
        $lines = [];

        if ($preset === 'lembaga_wali' && $waliMode === 'umum') {
            $lines[] = ['text' => 'Bapak/Ibu Orang Tua / Wali Santri', 'bold' => true];
            $kelasText = '';
            if ($waliKelasMode === 'custom' && $waliKelasText !== '') {
                $kelasText = $waliKelasText;
            }
            $lembagaBaris = trim(($kelasText !== '' ? ($kelasText . ' ') : '') . $tpqLabel);
            if ($lembagaBaris !== '') {
                $lines[] = ['text' => $lembagaBaris, 'bold' => false];
            }
        } elseif ($preset === 'lembaga_wali') {
            $lines[] = ['text' => $namaDenganSebutan, 'bold' => true];
            $santriNama = trim((string)($penerima['santri'] ?? ''));
            if ($showSantri && $santriNama !== '') {
                $lines[] = ['text' => 'Wali Santri Ananda ' . $santriNama, 'bold' => false];
            }
            $kelasStr = '';
            if ($waliKelasMode === 'custom' && $waliKelasText !== '') {
                $kelasStr = $waliKelasText;
            } elseif ($waliKelasMode === 'auto' && !empty($penerima['kelas'])) {
                $kelasStr = 'Kelas ' . $penerima['kelas'];
            }
            $barisKelas = trim(($kelasStr !== '' ? ($kelasStr . ' ') : '') . $tpqLabel);
            if ($barisKelas !== '') {
                $lines[] = ['text' => $barisKelas, 'bold' => false];
            }
        } elseif ($preset === 'lembaga_guru') {
            $lines[] = ['text' => $namaDenganSebutan, 'bold' => true];
            if ($showJabatan) {
                $jabGuru = ($jabatanNorm !== '' && stripos($jabatanNorm, 'tpq') !== false)
                    ? ('Guru ' . $jabatanNorm)
                    : ('Guru ' . $tpqLabel);
                $lines[] = ['text' => $jabGuru, 'bold' => false];
            }
        } elseif ($preset === 'kedinasan' && $urutanKedinasan === 'jabatan_dulu') {
            $jabLine = trim($jabatanNorm . ($showInstansi && $instansiNorm !== '' ? (' ' . $instansiNorm) : ''));
            if ($jabLine !== '') {
                $lines[] = ['text' => $jabLine, 'bold' => true];
                if ($namaFormatted !== '' && $namaFormatted !== '-') {
                    $lines[] = ['text' => 'u.p. ' . $namaDenganSebutan, 'bold' => false];
                }
            } else {
                $lines[] = ['text' => $namaDenganSebutan, 'bold' => true];
            }
        } else {
            // Default: Kedinasan (nama dulu) atau Lembaga Umum
            $lines[] = ['text' => $namaDenganSebutan, 'bold' => true];
            if ($showJabatan && $jabatanNorm !== '') {
                $lines[] = ['text' => $jabatanNorm, 'bold' => false];
            }
            if ($showInstansi && $instansiNorm !== '' && strcasecmp($instansiNorm, $jabatanNorm) !== 0) {
                $lines[] = ['text' => $instansiNorm, 'bold' => false];
            }
        }

        if ($showAlamat && $alamat !== '') {
            $lines[] = ['text' => $alamat, 'bold' => false];
        }

        // Susun HTML output
        $indentStyle = $indentYth ? 'padding-left: 26pt;' : '';
        $html = '';

        if ($sapaanAwal === 'Kepada Yth.') {
            $html .= '<div>Kepada Yth.</div>';
            foreach ($lines as $ln) {
                $txt = esc($ln['text']);
                $html .= '<div>' . (!empty($ln['bold']) ? '<strong>' . $txt . '</strong>' : $txt) . '</div>';
            }
        } else {
            $first = array_shift($lines);
            if ($first) {
                $txt = esc($first['text']);
                $html .= '<div>Yth. ' . (!empty($first['bold']) ? '<strong>' . $txt . '</strong>' : $txt) . '</div>';
            } else {
                $html .= '<div>Yth. -</div>';
            }
            foreach ($lines as $ln) {
                $txt = esc($ln['text']);
                $html .= '<div style="' . $indentStyle . '">' . (!empty($ln['bold']) ? '<strong>' . $txt . '</strong>' : $txt) . '</div>';
            }
        }

        if ($formatLokasi === 'dua_baris') {
            $html .= '<div style="' . $indentStyle . '">di</div>';
            $html .= '<div style="' . $indentStyle . '"><strong>' . esc($kota) . '</strong></div>';
        } else {
            $html .= '<div style="' . $indentStyle . '">di <strong>' . esc($kota) . '</strong></div>';
        }

        return $html;
    }
}
