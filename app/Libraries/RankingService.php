<?php

namespace App\Libraries;

use App\Models\ToolsModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Layanan terpusat untuk konfigurasi dan perhitungan rangking santri per kelas.
 */
class RankingService
{
    public const SETTING_KEY = 'Rangking_TieBreaker';

    protected BaseConnection $db;
    protected ToolsModel $toolsModel;

    public function __construct(?BaseConnection $db = null, ?ToolsModel $toolsModel = null)
    {
        $this->db = $db ?? db_connect();
        $this->toolsModel = $toolsModel ?? new ToolsModel();
    }

    /**
     * Konfigurasi default: hanya menggunakan nilai rata-rata (tanpa tie-breaker).
     */
    public static function getDefaultConfig(): array
    {
        return [
            'aktif' => false,
            'urutan_prioritas' => ['nilai_materi', 'absensi'],
            'nilai_materi' => [
                'aktif' => false,
                'materi_ids' => [],
            ],
            'absensi' => [
                'aktif' => false,
                'urutan' => ['alfa_asc', 'hadir_desc'],
            ],
            'berlaku' => 'semua_kelas',
            'per_kelas' => [],
        ];
    }

    /**
     * Ambil konfigurasi rangking untuk TPQ tertentu dari tbl_tools.
     */
    public function getConfig($idTpq): array
    {
        $default = self::getDefaultConfig();
        if (empty($idTpq)) {
            return $default;
        }

        $raw = $this->toolsModel->getSetting((string)$idTpq, self::SETTING_KEY);
        if (!is_array($raw)) {
            return $default;
        }

        return $this->normalizeConfig($raw, $default);
    }

    /**
     * Normalisasi struktur array konfigurasi agar selalu lengkap dan aman.
     */
    public function normalizeConfig(array $raw, ?array $base = null): array
    {
        $base = $base ?? self::getDefaultConfig();

        $urutanPrioritas = $raw['urutan_prioritas'] ?? $base['urutan_prioritas'];
        if (!is_array($urutanPrioritas) || empty($urutanPrioritas)) {
            $urutanPrioritas = ['nilai_materi', 'absensi'];
        }
        $urutanPrioritas = array_values(array_intersect($urutanPrioritas, ['nilai_materi', 'absensi']));
        if (empty($urutanPrioritas)) {
            $urutanPrioritas = ['nilai_materi', 'absensi'];
        }

        $materiIds = $raw['nilai_materi']['materi_ids'] ?? $base['nilai_materi']['materi_ids'];
        if (!is_array($materiIds)) {
            $materiIds = [];
        }
        $materiIds = array_values(array_unique(array_filter(array_map('strval', $materiIds), static fn($v) => $v !== '')));

        $urutanAbsensi = $raw['absensi']['urutan'] ?? $base['absensi']['urutan'];
        if (!is_array($urutanAbsensi) || empty($urutanAbsensi)) {
            $urutanAbsensi = ['alfa_asc', 'hadir_desc'];
        }
        $urutanAbsensi = array_values(array_intersect($urutanAbsensi, ['alfa_asc', 'hadir_desc']));
        if (empty($urutanAbsensi)) {
            $urutanAbsensi = ['alfa_asc', 'hadir_desc'];
        }

        $berlaku = ($raw['berlaku'] ?? $base['berlaku']) === 'per_kelas' ? 'per_kelas' : 'semua_kelas';

        $perKelas = [];
        if (isset($raw['per_kelas']) && is_array($raw['per_kelas'])) {
            foreach ($raw['per_kelas'] as $kelasId => $override) {
                if (is_array($override)) {
                    $perKelas[(string)$kelasId] = $override;
                }
            }
        }

        return [
            'aktif' => !empty($raw['aktif']),
            'urutan_prioritas' => $urutanPrioritas,
            'nilai_materi' => [
                'aktif' => isset($raw['nilai_materi']['aktif']) ? (bool)$raw['nilai_materi']['aktif'] : $base['nilai_materi']['aktif'],
                'materi_ids' => $materiIds,
            ],
            'absensi' => [
                'aktif' => isset($raw['absensi']['aktif']) ? (bool)$raw['absensi']['aktif'] : $base['absensi']['aktif'],
                'urutan' => $urutanAbsensi,
            ],
            'berlaku' => $berlaku,
            'per_kelas' => $perKelas,
        ];
    }

    /**
     * Resolusi konfigurasi efektif untuk satu kelas tertentu.
     */
    public function resolveConfigForKelas(array $config, int $idKelas): array
    {
        if (empty($config['aktif'])) {
            return self::getDefaultConfig();
        }

        $effective = $config;
        $key = (string)$idKelas;

        if (($config['berlaku'] ?? 'semua_kelas') === 'per_kelas' && isset($config['per_kelas'][$key]) && is_array($config['per_kelas'][$key])) {
            $override = $config['per_kelas'][$key];
            if (array_key_exists('aktif', $override) && !$override['aktif']) {
                return self::getDefaultConfig();
            }
            $merged = array_replace_recursive($config, $override);
            // Replace materi_ids & urutan arrays directly instead of merging by index
            if (isset($override['nilai_materi']['materi_ids'])) {
                $merged['nilai_materi']['materi_ids'] = $override['nilai_materi']['materi_ids'];
            }
            if (isset($override['urutan_prioritas'])) {
                $merged['urutan_prioritas'] = $override['urutan_prioritas'];
            }
            if (isset($override['absensi']['urutan'])) {
                $merged['absensi']['urutan'] = $override['absensi']['urutan'];
            }
            $effective = $this->normalizeConfig($merged, $config);
        }

        return $effective;
    }

    /**
     * Ambil seluruh data tie-breaker (nilai materi terpilih dan absensi) secara batch.
     */
    public function getTieBreakerData($idTpq, $idKelas, $idTahunAjaran, $semester, array $config): array
    {
        $materiNilaiMap = [];
        $materiNames = [];
        $absensiMap = [];

        if (empty($config['aktif'])) {
            return [
                'nilai_materi' => $materiNilaiMap,
                'materi_names' => $materiNames,
                'absensi' => $absensiMap,
            ];
        }

        // Kumpulkan semua IdMateri yang dibutuhkan (konfigurasi utama + override per kelas)
        $allMateriIds = [];
        if (!empty($config['nilai_materi']['aktif']) && !empty($config['nilai_materi']['materi_ids'])) {
            $allMateriIds = array_merge($allMateriIds, $config['nilai_materi']['materi_ids']);
        }
        if (($config['berlaku'] ?? 'semua_kelas') === 'per_kelas' && !empty($config['per_kelas'])) {
            foreach ($config['per_kelas'] as $ov) {
                if (!empty($ov['nilai_materi']['materi_ids']) && is_array($ov['nilai_materi']['materi_ids'])) {
                    $allMateriIds = array_merge($allMateriIds, $ov['nilai_materi']['materi_ids']);
                }
            }
        }
        $allMateriIds = array_values(array_unique(array_filter(array_map('strval', $allMateriIds))));

        if (!empty($allMateriIds)) {
            $builderNilai = $this->db->table('tbl_nilai')
                ->select('IdSantri, IdKelas, IdMateri, Nilai')
                ->where('IdTpq', $idTpq)
                ->where('IdTahunAjaran', $idTahunAjaran)
                ->where('Semester', $semester)
                ->whereIn('IdMateri', $allMateriIds);

            if (is_array($idKelas) && !empty($idKelas)) {
                $builderNilai->whereIn('IdKelas', $idKelas);
            } elseif (!empty($idKelas)) {
                $builderNilai->where('IdKelas', $idKelas);
            }

            foreach ($builderNilai->get()->getResultArray() as $row) {
                $sKey = $row['IdSantri'] . '_' . $row['IdKelas'];
                $materiNilaiMap[$sKey][(string)$row['IdMateri']] = (float)$row['Nilai'];
            }

            $materiRows = $this->db->table('tbl_materi_pelajaran')
                ->select('IdMateri, NamaMateri')
                ->whereIn('IdMateri', $allMateriIds)
                ->get()->getResultArray();
            foreach ($materiRows as $mr) {
                $materiNames[(string)$mr['IdMateri']] = $mr['NamaMateri'];
            }
        }

        // Cek apakah ada kriteria absensi yang aktif di utama atau override kelas
        $needAbsensi = !empty($config['absensi']['aktif']);
        if (!$needAbsensi && ($config['berlaku'] ?? 'semua_kelas') === 'per_kelas' && !empty($config['per_kelas'])) {
            foreach ($config['per_kelas'] as $ov) {
                if (!empty($ov['absensi']['aktif'])) {
                    $needAbsensi = true;
                    break;
                }
            }
        }

        if ($needAbsensi) {
            $builderAbs = $this->db->table('tbl_absensi_santri')
                ->select("
                    IdSantri,
                    IdKelas,
                    SUM(CASE WHEN Kehadiran = 'Hadir' THEN 1 ELSE 0 END) as total_hadir,
                    SUM(CASE WHEN Kehadiran IN ('Alfa', 'Alpa') THEN 1 ELSE 0 END) as total_alfa
                ")
                ->where('IdTpq', $idTpq)
                ->where('IdTahunAjaran', $idTahunAjaran)
                ->where('Kehadiran !=', 'Pra-Masuk');

            if ($semester === 'Ganjil') {
                $builderAbs->where('MONTH(Tanggal) >=', 7);
            } elseif ($semester === 'Genap') {
                $builderAbs->where('MONTH(Tanggal) <=', 6);
            }

            if (is_array($idKelas) && !empty($idKelas)) {
                $builderAbs->whereIn('IdKelas', $idKelas);
            } elseif (!empty($idKelas)) {
                $builderAbs->where('IdKelas', $idKelas);
            }

            foreach ($builderAbs->groupBy('IdSantri, IdKelas')->get()->getResultArray() as $row) {
                $sKey = $row['IdSantri'] . '_' . $row['IdKelas'];
                $absensiMap[$sKey] = [
                    'hadir' => (int)$row['total_hadir'],
                    'alfa' => (int)$row['total_alfa'],
                ];
            }
        }

        return [
            'nilai_materi' => $materiNilaiMap,
            'materi_names' => $materiNames,
            'absensi' => $absensiMap,
        ];
    }

    /**
     * Hitung rangking per kelas dari hasil agregasi nilai menggunakan konfigurasi tie-breaker.
     */
    public function rankPerKelas(array $nilaiAggregation, array $tieData, array $config): array
    {
        $dataPerKelas = [];
        foreach ($nilaiAggregation as $item) {
            $dataPerKelas[(int)$item->IdKelas][] = $item;
        }

        $materiNilaiMap = $tieData['nilai_materi'] ?? [];
        $absensiMap = $tieData['absensi'] ?? [];
        $result = [];

        foreach ($dataPerKelas as $idKelas => $items) {
            $kelasConfig = $this->resolveConfigForKelas($config, $idKelas);

            // Hitung signature pembanding tiap santri untuk sort & deteksi tie (kembar)
            $signatures = [];
            foreach ($items as $item) {
                $sKey = $item->IdSantri . '_' . $item->IdKelas;
                $signatures[$sKey] = $this->buildSignature($item, $sKey, $kelasConfig, $materiNilaiMap, $absensiMap);
            }

            usort($items, static function ($a, $b) use ($signatures) {
                if ($a->NilaiRataRata == 0 && $b->NilaiRataRata == 0) {
                    return 0;
                }
                if ($a->NilaiRataRata == 0) {
                    return 1;
                }
                if ($b->NilaiRataRata == 0) {
                    return -1;
                }

                $sigA = $signatures[$a->IdSantri . '_' . $a->IdKelas];
                $sigB = $signatures[$b->IdSantri . '_' . $b->IdKelas];

                // Elemen signature sudah dinormalisasi: nilai lebih besar = lebih baik
                $len = count($sigA);
                for ($i = 0; $i < $len; $i++) {
                    if ($sigA[$i] != $sigB[$i]) {
                        return $sigB[$i] <=> $sigA[$i];
                    }
                }
                return 0;
            });

            $currentRank = 1;
            $prevSig = null;
            $sameRankCount = 0;

            foreach ($items as $item) {
                $sKey = $item->IdSantri . '_' . $item->IdKelas;
                $sig = $signatures[$sKey];

                if ($item->NilaiRataRata > 0) {
                    if ($prevSig !== null && $sig == $prevSig) {
                        $ranking = $currentRank - $sameRankCount;
                        $sameRankCount++;
                    } else {
                        $ranking = $currentRank;
                        $sameRankCount = 1;
                    }
                    $prevSig = $sig;
                    $currentRank++;
                } else {
                    $ranking = null;
                }

                $att = $absensiMap[$sKey] ?? ['hadir' => 0, 'alfa' => 0];
                $tieMateriValues = [];
                if (!empty($kelasConfig['aktif']) && !empty($kelasConfig['nilai_materi']['aktif'])) {
                    foreach ($kelasConfig['nilai_materi']['materi_ids'] as $mId) {
                        $tieMateriValues[$mId] = $materiNilaiMap[$sKey][$mId] ?? 0;
                    }
                }

                $result[] = (object)[
                    'IdSantri' => $item->IdSantri,
                    'IdKelas' => $item->IdKelas,
                    'Rangking' => $ranking,
                    'JumlahHadir' => $att['hadir'],
                    'JumlahAlfa' => $att['alfa'],
                    'TieMateriValues' => $tieMateriValues,
                ];
            }
        }

        return $result;
    }

    /**
     * Bangun array angka signature (semakin besar = semakin unggul) sesuai urutan prioritas.
     */
    private function buildSignature($item, string $sKey, array $kelasConfig, array $materiNilaiMap, array $absensiMap): array
    {
        $sig = [(float)$item->NilaiRataRata];

        if (empty($kelasConfig['aktif'])) {
            return $sig;
        }

        foreach ($kelasConfig['urutan_prioritas'] as $blok) {
            if ($blok === 'nilai_materi' && !empty($kelasConfig['nilai_materi']['aktif'])) {
                foreach ($kelasConfig['nilai_materi']['materi_ids'] as $mId) {
                    $sig[] = (float)($materiNilaiMap[$sKey][$mId] ?? 0);
                }
            } elseif ($blok === 'absensi' && !empty($kelasConfig['absensi']['aktif'])) {
                $att = $absensiMap[$sKey] ?? ['hadir' => 0, 'alfa' => 0];
                foreach ($kelasConfig['absensi']['urutan'] as $kriteria) {
                    if ($kriteria === 'alfa_asc') {
                        // Negatif agar alfa lebih sedikit bernilai lebih besar
                        $sig[] = -(int)$att['alfa'];
                    } elseif ($kriteria === 'hadir_desc') {
                        $sig[] = (int)$att['hadir'];
                    }
                }
            }
        }

        return $sig;
    }
}
