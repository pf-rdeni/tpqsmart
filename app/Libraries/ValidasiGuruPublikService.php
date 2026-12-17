<?php

namespace App\Libraries;

use App\Models\GuruModel;
use App\Models\ToolsModel;

class ValidasiGuruPublikService
{
    public const CONFIG_KEY = 'guru_validasi_publik_config';

    public static function defaultConfig(): array
    {
        return [
            'aktif'                    => true,
            'kecamatan_filter'         => 'Seri Kuala Lobam',
            'wajib_tgl_lahir'          => false,
            'izinkan_lihat_lampiran'   => true,
            'tampilkan_progres_publik' => true,
            'judul_halaman'            => 'Validasi Data Pokok Guru TPQ',
            'pesan_sambutan'           => 'Silakan periksa dan sesuaikan data pokok Anda dengan KTP dan Kartu Keluarga.',
            'wa_bantuan'               => '',
            'wa_grup_link'             => '',
            'aktifkan_data_opsional'   => false,
            'aktifkan_upload_lampiran' => false,
            'batas_waktu_aktif'        => true,
            'batas_waktu_menit'        => 30,
        ];
    }

    public function getConfig(): array
    {
        $toolsModel = new ToolsModel();
        $row = $toolsModel->where([
            'IdTpq'      => 'default',
            'SettingKey' => self::CONFIG_KEY,
        ])->first();

        $defaults = self::defaultConfig();
        if (!$row || empty($row['SettingValue'])) {
            return $defaults;
        }

        $decoded = json_decode((string) $row['SettingValue'], true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        return array_merge($defaults, $decoded);
    }

    public function saveConfig(array $input): bool
    {
        $current = $this->getConfig();
        $newCfg = [
            'aktif'                    => !empty($input['aktif']),
            'kecamatan_filter'         => trim((string) ($input['kecamatan_filter'] ?? '')),
            'wajib_tgl_lahir'          => !empty($input['wajib_tgl_lahir']),
            'izinkan_lihat_lampiran'   => !empty($input['izinkan_lihat_lampiran']),
            'tampilkan_progres_publik' => !empty($input['tampilkan_progres_publik']),
            'judul_halaman'            => trim((string) ($input['judul_halaman'] ?? $current['judul_halaman'])) ?: $current['judul_halaman'],
            'pesan_sambutan'           => trim((string) ($input['pesan_sambutan'] ?? $current['pesan_sambutan'])),
            'wa_bantuan'               => preg_replace('/\D+/', '', (string) ($input['wa_bantuan'] ?? '')),
            'wa_grup_link'             => trim((string) ($input['wa_grup_link'] ?? '')),
            'aktifkan_data_opsional'   => !empty($input['aktifkan_data_opsional']),
            'aktifkan_upload_lampiran' => !empty($input['aktifkan_upload_lampiran']),
            'batas_waktu_aktif'        => !empty($input['batas_waktu_aktif']),
            'batas_waktu_menit'        => max(5, min(1440, (int) ($input['batas_waktu_menit'] ?? 30))),
        ];

        $toolsModel = new ToolsModel();
        $existing = $toolsModel->where([
            'IdTpq'      => 'default',
            'SettingKey' => self::CONFIG_KEY,
        ])->first();

        $payload = [
            'IdTpq'        => 'default',
            'SettingKey'   => self::CONFIG_KEY,
            'SettingValue' => json_encode($newCfg, JSON_UNESCAPED_UNICODE),
            'SettingType'  => 'json',
            'Description'  => 'Konfigurasi halaman validasi data guru mandiri (publik)',
        ];

        if ($existing) {
            $ok = (bool) $toolsModel->update($existing['id'], $payload);
        } else {
            $ok = (bool) $toolsModel->insert($payload);
        }

        cache()->delete('validasi_guru_publik_progress_' . md5($newCfg['kecamatan_filter']));
        return $ok;
    }

    /**
     * Validasi ketat input identitas (hanya angka: NIK 16 digit atau No HP 08xx 10-13 digit).
     */
    public function parseAndValidateIdentitas(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || preg_match('/[^0-9]/', $trimmed)) {
            return [
                'valid'   => false,
                'message' => 'Hanya angka yang diperbolehkan (tanpa huruf, spasi, atau simbol).',
            ];
        }

        // Normalisasi 628xxx -> 08xxx
        $normalized = $trimmed;
        if (strpos($normalized, '628') === 0) {
            $normalized = '0' . substr($normalized, 2);
        }

        // Cek format NIK: tepat 16 digit, tidak diawali 0
        if (strlen($trimmed) === 16 && $trimmed[0] !== '0') {
            return [
                'valid'      => true,
                'type'       => 'nik',
                'normalized' => $trimmed,
            ];
        }

        // Cek format No HP: 10-13 digit diawali 08
        if (preg_match('/^08[0-9]{8,11}$/', $normalized)) {
            return [
                'valid'      => true,
                'type'       => 'hp',
                'normalized' => $normalized,
            ];
        }

        return [
            'valid'   => false,
            'message' => 'Masukkan 16 angka NIK (tidak diawali 0) atau No. HP yang diawali 08 (10–13 angka).',
        ];
    }

    public function maskNama(string $nama): string
    {
        $words = preg_split('/\s+/', trim($nama)) ?: [];
        $masked = [];
        foreach ($words as $w) {
            $len = mb_strlen($w);
            if ($len <= 2) {
                $masked[] = $w;
            } else {
                $keep = min(3, max(1, (int) floor($len / 2)));
                $masked[] = mb_substr($w, 0, $keep) . str_repeat('*', max(2, $len - $keep));
            }
        }
        return implode(' ', $masked);
    }

    public function getValidationStatus(array $guru): array
    {
        $meta = GuruModel::parseMetadata($guru['Metadata'] ?? null);
        $mandiri = is_array($meta['validasi_mandiri'] ?? null) ? $meta['validasi_mandiri'] : [];
        $sekretaris = is_array($meta['validasi'] ?? null) ? $meta['validasi'] : [];

        $isMandiriDone = ($mandiri['status'] ?? '') === 'Terkirim';
        $isSekretarisValid = ($sekretaris['status'] ?? '') === 'Valid';
        $isPerluPerbaikan = ($sekretaris['status'] ?? '') === 'Perlu Perbaikan';

        return [
            'sudah_validasi'     => $isMandiriDone || $isSekretarisValid,
            'mandiri_done'       => $isMandiriDone,
            'sekretaris_valid'   => $isSekretarisValid,
            'perlu_perbaikan'    => $isPerluPerbaikan,
            'mandiri_at'         => $mandiri['submitted_at'] ?? null,
            'sekretaris_at'      => $sekretaris['validated_at'] ?? null,
            'sekretaris_by'      => $sekretaris['validated_by'] ?? null,
            'mandiri_meta'       => $mandiri,
            'sekretaris_meta'    => $sekretaris,
        ];
    }

    /**
     * Hitung progres validasi guru (mandiri + sekretaris/operator) & breakdown per TPQ.
     */
    public function getProgressSummary(?string $kecamatanFilter = null, bool $useCache = true): array
    {
        $kecFilter = trim((string) $kecamatanFilter);
        $cacheKey = 'validasi_guru_publik_progress_' . md5($kecFilter);
        if ($useCache) {
            $cached = cache()->get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $db = \Config\Database::connect();
        $builder = $db->table('tbl_guru g')
            ->select('g.IdGuru, g.IdTpq, g.Nama, g.NoHp, g.Status, g.JenisKelamin, g.PendidikanTerakhir, g.Kecamatan, g.Metadata, t.NamaTpq, t.KelurahanDesa')
            ->join('tbl_tpq t', 't.IdTpq = g.IdTpq', 'left');

        $rows = $builder->get()->getResultArray();

        $kecamatanSet = [];
        $totalSemua = 0;
        $totalAktif = 0;
        $totalNonaktif = 0;
        $sudahValidasi = 0;
        $sudahMandiri = 0;
        $sudahSekretaris = 0;
        $perluPerbaikan = 0;
        $belumValidasi = 0;
        $tpqMap = [];
        $genderCount = ['Laki-laki' => 0, 'Perempuan' => 0, 'Lainnya' => 0];
        $pendCount = [];
        $harianCount = [];

        foreach ($rows as $row) {
            $kecRow = trim((string) ($row['Kecamatan'] ?? ''));
            if ($kecRow !== '') {
                $kecamatanSet[mb_strtolower($kecRow)] = $kecRow;
            }

            if ($kecFilter !== '' && strcasecmp($kecRow, $kecFilter) !== 0) {
                continue;
            }

            $totalSemua++;
            $isAktif = (string) ($row['Status'] ?? '1') === '1';
            if (!$isAktif) {
                $totalNonaktif++;
                continue;
            }
            $totalAktif++;

            $v = $this->getValidationStatus($row);
            if ($v['mandiri_done']) {
                $sudahMandiri++;
                if (!empty($v['mandiri_at'])) {
                    $day = substr((string) $v['mandiri_at'], 0, 10);
                    $harianCount[$day] = ($harianCount[$day] ?? 0) + 1;
                }
            }
            if ($v['sekretaris_valid']) {
                $sudahSekretaris++;
            }
            if ($v['perlu_perbaikan'] && !$v['mandiri_done']) {
                $perluPerbaikan++;
            }

            if ($v['sudah_validasi']) {
                $sudahValidasi++;
            } else {
                $belumValidasi++;
            }

            $jk = strtolower(trim((string) ($row['JenisKelamin'] ?? '')));
            if (strpos($jk, 'l') === 0) {
                $genderCount['Laki-laki']++;
            } elseif (strpos($jk, 'p') === 0) {
                $genderCount['Perempuan']++;
            } else {
                $genderCount['Lainnya']++;
            }

            $pend = trim((string) ($row['PendidikanTerakhir'] ?? ''));
            $pendKey = $pend !== '' ? $pend : 'Belum Diisi';
            $pendCount[$pendKey] = ($pendCount[$pendKey] ?? 0) + 1;

            $idTpq = (string) ($row['IdTpq'] ?? 'unknown');
            if (!isset($tpqMap[$idTpq])) {
                $tpqMap[$idTpq] = [
                    'IdTpq'         => $idTpq,
                    'NamaTpq'       => $row['NamaTpq'] ?: ('TPQ ' . $idTpq),
                    'KelurahanDesa' => $row['KelurahanDesa'] ?? '',
                    'total'         => 0,
                    'sudah'         => 0,
                    'mandiri'       => 0,
                    'sekretaris'    => 0,
                    'belum'         => 0,
                    'persentase'    => 0,
                ];
            }
            $tpqMap[$idTpq]['total']++;
            if ($v['sudah_validasi']) {
                $tpqMap[$idTpq]['sudah']++;
            } else {
                $tpqMap[$idTpq]['belum']++;
            }
            if ($v['mandiri_done']) {
                $tpqMap[$idTpq]['mandiri']++;
            }
            if ($v['sekretaris_valid']) {
                $tpqMap[$idTpq]['sekretaris']++;
            }
        }

        $perTpq = array_values($tpqMap);
        foreach ($perTpq as &$t) {
            $t['persentase'] = $t['total'] > 0 ? round(($t['sudah'] / $t['total']) * 100, 1) : 0.0;
        }
        unset($t);

        usort($perTpq, static function (array $a, array $b): int {
            if ($a['persentase'] === $b['persentase']) {
                return strcmp((string) $a['NamaTpq'], (string) $b['NamaTpq']);
            }
            return $a['persentase'] <=> $b['persentase'];
        });

        ksort($harianCount);
        $harianRecent = array_slice($harianCount, -14, 14, true);

        $kecList = array_values($kecamatanSet);
        sort($kecList);

        $persen = $totalAktif > 0 ? round(($sudahValidasi / $totalAktif) * 100, 1) : 0.0;

        $summary = [
            'kecamatanFilter' => $kecFilter,
            'kecamatanList'   => $kecList,
            'totalSemua'      => $totalSemua,
            'totalAktif'      => $totalAktif,
            'totalNonaktif'   => $totalNonaktif,
            'sudahValidasi'   => $sudahValidasi,
            'sudahMandiri'    => $sudahMandiri,
            'sudahSekretaris' => $sudahSekretaris,
            'perluPerbaikan'  => $perluPerbaikan,
            'belumValidasi'   => $belumValidasi,
            'persentase'      => $persen,
            'perTpq'          => $perTpq,
            'genderCount'     => $genderCount,
            'pendCount'       => $pendCount,
            'harianRecent'    => $harianRecent,
            'generatedAt'     => date('Y-m-d H:i:s'),
        ];

        if ($useCache) {
            cache()->save($cacheKey, $summary, 300);
        }

        return $summary;
    }

    public function invalidateProgressCache(?string $kecamatanFilter = null): void
    {
        if ($kecamatanFilter !== null) {
            cache()->delete('validasi_guru_publik_progress_' . md5(trim($kecamatanFilter)));
        }
        cache()->delete('validasi_guru_publik_progress_' . md5(''));
    }

    public function computeFieldChanges(array $oldGuru, array $newGuru, array $fieldLabels): array
    {
        $changes = [];
        foreach ($fieldLabels as $col => $label) {
            $oldVal = trim((string) ($oldGuru[$col] ?? ''));
            $newVal = trim((string) ($newGuru[$col] ?? ''));
            if ($oldVal !== $newVal) {
                $changes[] = [
                    'field'  => $col,
                    'label'  => $label,
                    'before' => $oldVal,
                    'after'  => $newVal,
                ];
            }
        }
        return $changes;
    }
}
