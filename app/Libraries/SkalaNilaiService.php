<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Layanan terpusat (Single Source of Truth) untuk Skala Nilai Huruf:
 * 1. Angka -> Huruf (berdasarkan rentang Min/Max & operator)
 * 2. Huruf -> Angka (NilaiInput untuk input nilai cepat)
 * 3. Huruf -> Catatan Raport (dipakai KriteriaCatatanRaporModel)
 */
class SkalaNilaiService
{
    protected BaseConnection $db;
    protected static array $rulesCache = [];

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public static function clearCache(): void
    {
        self::$rulesCache = [];
    }

    /**
     * Skala cadangan jika tbl_skala_nilai_huruf belum memiliki baris sama sekali.
     */
    public static function getDefaultRules(): array
    {
        return [
            ['Huruf' => 'A', 'Predikat' => 'Sangat Baik',     'NilaiMin' => 90.0, 'MinOp' => '>=', 'NilaiMax' => 100.0, 'MaxOp' => '<=', 'NilaiInput' => 90, 'Urutan' => 1, 'Status' => 'Aktif'],
            ['Huruf' => 'B', 'Predikat' => 'Baik',            'NilaiMin' => 80.0, 'MinOp' => '>=', 'NilaiMax' => 90.0,  'MaxOp' => '<',  'NilaiInput' => 80, 'Urutan' => 2, 'Status' => 'Aktif'],
            ['Huruf' => 'C', 'Predikat' => 'Cukup',           'NilaiMin' => 70.0, 'MinOp' => '>=', 'NilaiMax' => 80.0,  'MaxOp' => '<',  'NilaiInput' => 70, 'Urutan' => 3, 'Status' => 'Aktif'],
            ['Huruf' => 'D', 'Predikat' => 'Kurang',          'NilaiMin' => 60.0, 'MinOp' => '>=', 'NilaiMax' => 70.0,  'MaxOp' => '<',  'NilaiInput' => 60, 'Urutan' => 4, 'Status' => 'Aktif'],
            ['Huruf' => 'E', 'Predikat' => 'Perlu Bimbingan', 'NilaiMin' => 0.0,  'MinOp' => '>=', 'NilaiMax' => 60.0,  'MaxOp' => '<',  'NilaiInput' => 50, 'Urutan' => 5, 'Status' => 'Aktif'],
        ];
    }

    /**
     * Ambil aturan skala efektif berdasarkan prioritas: Kelas -> TPQ -> Default.
     */
    public function getRules($idTpq = 'default', $idKelas = null, $idTahunAjaran = null): array
    {
        $tpqKey = (!empty($idTpq) && $idTpq !== '0' && $idTpq !== 0) ? (string)$idTpq : 'default';
        $kelasKey = (!empty($idKelas) && $idKelas !== '0' && $idKelas !== 0) ? (string)$idKelas : '';
        $taKey = (!empty($idTahunAjaran)) ? (string)$idTahunAjaran : '';
        $cacheKey = $tpqKey . '|' . $kelasKey . '|' . $taKey;

        if (isset(self::$rulesCache[$cacheKey])) {
            return self::$rulesCache[$cacheKey];
        }

        // Kandidat cakupan berurutan dari paling spesifik ke paling umum
        $candidates = [];
        if ($tpqKey !== 'default') {
            if ($kelasKey !== '' && $taKey !== '') {
                $candidates[] = ['IdTpq' => $tpqKey, 'IdKelas' => $kelasKey, 'IdTahunAjaran' => $taKey];
            }
            if ($kelasKey !== '') {
                $candidates[] = ['IdTpq' => $tpqKey, 'IdKelas' => $kelasKey, 'IdTahunAjaran' => null];
            }
            if ($taKey !== '') {
                $candidates[] = ['IdTpq' => $tpqKey, 'IdKelas' => null, 'IdTahunAjaran' => $taKey];
            }
            $candidates[] = ['IdTpq' => $tpqKey, 'IdKelas' => null, 'IdTahunAjaran' => null];
        }
        $candidates[] = ['IdTpq' => 'default', 'IdKelas' => null, 'IdTahunAjaran' => null];

        foreach ($candidates as $cand) {
            $builder = $this->db->table('tbl_skala_nilai_huruf')
                ->where('IdTpq', $cand['IdTpq'])
                ->where('Status', 'Aktif');

            if ($cand['IdKelas'] !== null) {
                $builder->where('IdKelas', $cand['IdKelas']);
            } else {
                $builder->where('IdKelas IS NULL', null, false);
            }

            if ($cand['IdTahunAjaran'] !== null) {
                $builder->where('IdTahunAjaran', $cand['IdTahunAjaran']);
            } else {
                $builder->where('IdTahunAjaran IS NULL', null, false);
            }

            $rows = $builder->orderBy('Urutan', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
            if (!empty($rows)) {
                self::$rulesCache[$cacheKey] = $rows;
                return $rows;
            }
        }

        $fallback = self::getDefaultRules();
        self::$rulesCache[$cacheKey] = $fallback;
        return $fallback;
    }

    /**
     * Cek apakah nilai numerik memenuhi satu baris aturan skala.
     */
    public function matchesRule(float $nilai, array $rule): bool
    {
        $min = (float)($rule['NilaiMin'] ?? 0);
        $max = (float)($rule['NilaiMax'] ?? 100);
        $minOp = ($rule['MinOp'] ?? '>=') === '>' ? '>' : '>=';
        $maxOp = ($rule['MaxOp'] ?? '<=') === '<' ? '<' : '<=';

        $passMin = ($minOp === '>') ? ($nilai > $min) : ($nilai >= $min);
        $passMax = ($maxOp === '<') ? ($nilai < $max) : ($nilai <= $max);

        return $passMin && $passMax;
    }

    /**
     * Cari baris aturan yang cocok untuk nilai tertentu.
     */
    public function evaluateNilai(float $nilai, array $rules): ?array
    {
        foreach ($rules as $rule) {
            if ($this->matchesRule($nilai, $rule)) {
                return $rule;
            }
        }
        return null;
    }

    /**
     * Konversi nilai numerik menjadi huruf berdasarkan skala TPQ/kelas.
     */
    public function konversiKeHuruf($nilai, $idTpq = 'default', $idKelas = null, $idTahunAjaran = null): string
    {
        if ($nilai === ' ' || $nilai === null || $nilai === '') {
            return ' ';
        }

        $rules = $this->getRules($idTpq, $idKelas, $idTahunAjaran);
        $match = $this->evaluateNilai((float)$nilai, $rules);
        if ($match !== null) {
            return (string)$match['Huruf'];
        }

        // Fallback ke huruf paling bawah jika nilai di luar batas
        if (!empty($rules)) {
            $last = end($rules);
            return (string)$last['Huruf'];
        }

        return 'E';
    }

    /**
     * Format opsi dropdown untuk Input Nilai Cepat (Label = Huruf, Value = NilaiInput).
     */
    public function getDropdownOptions(array $rules): array
    {
        $options = [];
        foreach ($rules as $rule) {
            $options[] = [
                'Label' => (string)$rule['Huruf'],
                'Value' => (int)$rule['NilaiInput'],
                'Predikat' => (string)($rule['Predikat'] ?? ''),
            ];
        }
        return $options;
    }

    /**
     * Validasi daftar aturan skala: wajib urut, tidak boleh tumpang tindih (overlap),
     * tidak boleh ada celah (gap) dari 0 sampai maxBound, dan NilaiInput harus valid di rentangnya.
     */
    public function validateRules(array $rules, float $maxBound = 100.0): array
    {
        $errors = [];
        if (empty($rules)) {
            return ['valid' => false, 'errors' => ['Minimal harus ada satu baris aturan skala nilai huruf.']];
        }

        $seenHuruf = [];
        $normalized = [];

        foreach ($rules as $idx => $r) {
            $rowNo = $idx + 1;
            $huruf = trim((string)($r['Huruf'] ?? ''));
            $min = isset($r['NilaiMin']) ? (float)$r['NilaiMin'] : 0.0;
            $max = isset($r['NilaiMax']) ? (float)$r['NilaiMax'] : 0.0;
            $minOp = ($r['MinOp'] ?? '>=') === '>' ? '>' : '>=';
            $maxOp = ($r['MaxOp'] ?? '<=') === '<' ? '<' : '<=';
            $nilaiInputRaw = $r['NilaiInput'] ?? null;

            if ($huruf === '') {
                $errors[] = "Baris {$rowNo}: Huruf tidak boleh kosong.";
            } else {
                $hKey = strtolower($huruf);
                if (isset($seenHuruf[$hKey])) {
                    $errors[] = "Baris {$rowNo}: Huruf '{$huruf}' duplikat.";
                }
                $seenHuruf[$hKey] = true;
            }

            if ($min > $max || ($min == $max && ($minOp === '>' || $maxOp === '<'))) {
                $errors[] = "Baris {$rowNo} ({$huruf}): Batas Bawah ({$minOp} {$min}) lebih besar atau tidak valid terhadap Batas Atas ({$maxOp} {$max}).";
            }

            if ($nilaiInputRaw === null || $nilaiInputRaw === '' || !is_numeric($nilaiInputRaw) || (float)$nilaiInputRaw != (int)$nilaiInputRaw) {
                $errors[] = "Baris {$rowNo} ({$huruf}): Nilai Input Cepat harus berupa bilangan bulat.";
            } else {
                $ni = (int)$nilaiInputRaw;
                if (!$this->matchesRule((float)$ni, ['NilaiMin' => $min, 'MinOp' => $minOp, 'NilaiMax' => $max, 'MaxOp' => $maxOp])) {
                    $errors[] = "Baris {$rowNo} ({$huruf}): Nilai Input Cepat ({$ni}) berada di luar rentang {$minOp} {$min} s/d {$maxOp} {$max}.";
                }
            }

            $normalized[] = [
                'Huruf' => $huruf,
                'NilaiMin' => $min,
                'MinOp' => $minOp,
                'NilaiMax' => $max,
                'MaxOp' => $maxOp,
            ];
        }

        if (!empty($errors)) {
            return ['valid' => false, 'errors' => $errors];
        }

        // Uji cakupan 0..maxBound tanpa celah dan tanpa tumpang tindih menggunakan titik uji
        $boundaries = [0.0, $maxBound];
        foreach ($normalized as $n) {
            if ($n['NilaiMin'] >= 0 && $n['NilaiMin'] <= $maxBound) {
                $boundaries[] = $n['NilaiMin'];
            }
            if ($n['NilaiMax'] >= 0 && $n['NilaiMax'] <= $maxBound) {
                $boundaries[] = $n['NilaiMax'];
            }
        }
        $boundaries = array_values(array_unique($boundaries, SORT_NUMERIC));
        sort($boundaries, SORT_NUMERIC);

        $testPoints = [];
        for ($i = 0; $i < count($boundaries); $i++) {
            $b = $boundaries[$i];
            $testPoints[] = ['val' => $b, 'label' => (string)$b];
            if ($i + 1 < count($boundaries)) {
                $mid = ($b + $boundaries[$i + 1]) / 2.0;
                $testPoints[] = ['val' => $mid, 'label' => number_format($mid, 2, '.', '')];
            }
        }

        $overlapReported = [];
        $gapReported = [];
        foreach ($testPoints as $tp) {
            $matched = [];
            foreach ($normalized as $n) {
                if ($this->matchesRule($tp['val'], $n)) {
                    $matched[] = $n['Huruf'];
                }
            }
            if (count($matched) > 1) {
                $key = implode('&', $matched);
                if (!isset($overlapReported[$key])) {
                    $overlapReported[$key] = true;
                    $errors[] = "Tumpang tindih (overlap) pada nilai {$tp['label']} antara huruf: " . implode(', ', $matched) . '.';
                }
            } elseif (count($matched) === 0) {
                $gapReported[] = $tp['label'];
            }
        }

        if (!empty($gapReported)) {
            $sampleGaps = implode(', ', array_slice($gapReported, 0, 5));
            $errors[] = "Terdapat celah (gap) rentang nilai dari 0 s/d {$maxBound} yang belum tercakup huruf (contoh nilai: {$sampleGaps}). Pastikan huruf terendah mencakup hingga 0 dan tertinggi mencakup hingga {$maxBound}.";
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Sinkronkan format legacy Nilai_Alphabet_Persamaan (mis. A=90,B=80) di tbl_tools.
     */
    public function syncLegacyToolsPersamaan(string $idTpq, array $rules): void
    {
        $pairs = [];
        foreach ($rules as $r) {
            $huruf = trim((string)($r['Huruf'] ?? ''));
            $ni = (int)($r['NilaiInput'] ?? 0);
            if ($huruf !== '') {
                $pairs[] = $huruf . '=' . $ni;
            }
        }
        $legacyStr = implode(',', $pairs);

        $existing = $this->db->table('tbl_tools')
            ->where(['IdTpq' => $idTpq, 'SettingKey' => 'Nilai_Alphabet_Persamaan'])
            ->get()->getRowArray();

        $now = date('Y-m-d H:i:s');
        if ($existing) {
            $this->db->table('tbl_tools')->where('id', $existing['id'])->update([
                'SettingValue' => $legacyStr,
                'SettingType' => 'text',
                'UpdatedAt' => $now,
            ]);
        } else {
            $this->db->table('tbl_tools')->insert([
                'IdTpq' => $idTpq,
                'SettingKey' => 'Nilai_Alphabet_Persamaan',
                'SettingValue' => $legacyStr,
                'SettingType' => 'text',
                'Description' => 'Otomatis disinkronkan dari Skala Nilai Huruf Terpadu',
                'CreatedAt' => $now,
                'UpdatedAt' => $now,
            ]);
        }
    }
}
