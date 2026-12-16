<?php

namespace App\Libraries;

/**
 * Manajemen konfigurasi dinamis profil Export Excel Daftar Peserta Insentif.
 * Disimpan pada tabel `tbl_tools` (SettingKey = 'guru_insentif_excel_config')
 * sehingga tidak memerlukan migrasi tabel baru.
 */
class InsentifExcelConfig
{
    public const SETTING_KEY = 'guru_insentif_excel_config';
    public const SETTING_ID_TPQ = 'default';

    /**
     * Daftar seluruh kolom yang tersedia untuk dipilih, diurutkan, dan diubah labelnya.
     */
    public static function getAvailableColumns(): array
    {
        return [
            'no_urut' => [
                'key' => 'no_urut',
                'default_label' => 'No Urut',
                'description' => 'Nomor urut peserta (1, 2, 3, ...)',
                'is_text_number' => false,
                'align' => 'center',
            ],
            'nama' => [
                'key' => 'nama',
                'default_label' => 'Nama',
                'description' => 'Nama lengkap guru beserta gelar (dinormalisasi Title Case)',
                'is_text_number' => false,
                'align' => 'left',
            ],
            'no_rek_bpr' => [
                'key' => 'no_rek_bpr',
                'default_label' => 'No Rekening BPR',
                'description' => 'Nomor rekening BPR (format teks agar angka tidak terpotong)',
                'is_text_number' => true,
                'align' => 'left',
            ],
            'no_rek_brk' => [
                'key' => 'no_rek_brk',
                'default_label' => 'No Rekening BRK',
                'description' => 'Nomor rekening Bank Riau Kepri (format teks)',
                'is_text_number' => true,
                'align' => 'left',
            ],
            'alamat_lengkap' => [
                'key' => 'alamat_lengkap',
                'default_label' => 'Alamat',
                'description' => 'Alamat lengkap guru (Alamat + RT/RW + Kelurahan/Desa + Kecamatan)',
                'is_text_number' => false,
                'align' => 'left',
            ],
            'alamat_saja' => [
                'key' => 'alamat_saja',
                'default_label' => 'Alamat Jalan/Kampung',
                'description' => 'Kolom Alamat guru saja tanpa RT/RW dan Kelurahan/Kecamatan',
                'is_text_number' => false,
                'align' => 'left',
            ],
            'nama_tpq' => [
                'key' => 'nama_tpq',
                'default_label' => 'Sekolah Tempat Bertugas (Nama TPQ)',
                'description' => 'Nama TPQ / lembaga tempat bertugas',
                'is_text_number' => false,
                'align' => 'left',
            ],
            'kelurahan_tpq' => [
                'key' => 'kelurahan_tpq',
                'default_label' => 'Kelurahan/Desa TPQ',
                'description' => 'Wilayah Kelurahan/Desa dari TPQ tempat bertugas',
                'is_text_number' => false,
                'align' => 'left',
            ],
            'tmt_mengajar' => [
                'key' => 'tmt_mengajar',
                'default_label' => 'TMT Mengajar',
                'description' => 'Tanggal Mulai Tugas mengajar guru',
                'is_text_number' => false,
                'align' => 'center',
            ],
            'nik' => [
                'key' => 'nik',
                'default_label' => 'No NIK',
                'description' => 'Nomor Induk Kependudukan / IdGuru (16 digit format teks)',
                'is_text_number' => true,
                'align' => 'left',
            ],
            'no_hp' => [
                'key' => 'no_hp',
                'default_label' => 'No HP',
                'description' => 'Nomor handphone / WhatsApp guru (format teks)',
                'is_text_number' => true,
                'align' => 'left',
            ],
            'ttl' => [
                'key' => 'ttl',
                'default_label' => 'Tempat, Tanggal Lahir',
                'description' => 'Gabungan Tempat Lahir dan Tanggal Lahir',
                'is_text_number' => false,
                'align' => 'left',
            ],
            'jenis_kelamin' => [
                'key' => 'jenis_kelamin',
                'default_label' => 'Jenis Kelamin',
                'description' => 'Jenis kelamin guru (L/P)',
                'is_text_number' => false,
                'align' => 'center',
            ],
            'pendidikan' => [
                'key' => 'pendidikan',
                'default_label' => 'Pendidikan Terakhir',
                'description' => 'Jenjang pendidikan terakhir guru',
                'is_text_number' => false,
                'align' => 'center',
            ],
            'npwp' => [
                'key' => 'npwp',
                'default_label' => 'No NPWP',
                'description' => 'Nomor NPWP guru (format teks)',
                'is_text_number' => true,
                'align' => 'left',
            ],
            'no_sk' => [
                'key' => 'no_sk',
                'default_label' => 'No SK',
                'description' => 'Nomor SK pengangkatan/tugas guru',
                'is_text_number' => false,
                'align' => 'left',
            ],
            'status_kepegawaian' => [
                'key' => 'status_kepegawaian',
                'default_label' => 'Status Kepegawaian',
                'description' => 'Kategori status kepegawaian (PNS/P3K, Non PNS/P3K, dll.)',
                'is_text_number' => false,
                'align' => 'left',
            ],
            'peran' => [
                'key' => 'peran',
                'default_label' => 'Peran / Kategori',
                'description' => 'Peran guru pada daftar insentif (Mubaligh, Fardu Kifayah, dll.)',
                'is_text_number' => false,
                'align' => 'left',
            ],
            'berkas_matrix' => [
                'key' => 'berkas_matrix',
                'default_label' => 'Matriks Berkas Wajib & Kelengkapan',
                'description' => 'Otomatis mengembang menjadi kolom setiap berkas wajib + kolom Kelengkapan',
                'is_text_number' => false,
                'align' => 'center',
            ],
            'catatan' => [
                'key' => 'catatan',
                'default_label' => 'Catatan',
                'description' => 'Catatan tambahan peserta pada daftar insentif',
                'is_text_number' => false,
                'align' => 'left',
            ],
            'tanda_tangan' => [
                'key' => 'tanda_tangan',
                'default_label' => 'Tanda Tangan',
                'description' => 'Kolom tanda tangan kosong (bernomor) untuk lembar tanda terima cetak',
                'is_text_number' => false,
                'align' => 'left',
            ],
        ];
    }

    /**
     * Preset bawaan yang dapat langsung dipakai atau diedit admin.
     */
    public static function getBuiltinPresets(): array
    {
        return [
            'tanda_terima_bpr' => [
                'id' => 'tanda_terima_bpr',
                'name' => 'Format Tanda Terima BPR & TMT',
                'show_header_title' => true,
                'row_height_px' => 36,
                'columns' => [
                    ['key' => 'no_urut', 'label' => 'No Urut'],
                    ['key' => 'nama', 'label' => 'Nama'],
                    ['key' => 'no_rek_bpr', 'label' => 'No Rekening BPR'],
                    ['key' => 'alamat_lengkap', 'label' => 'Alamat'],
                    ['key' => 'nama_tpq', 'label' => 'Sekolah Tempat Bertugas (Nama TPQ)'],
                    ['key' => 'tmt_mengajar', 'label' => 'TMT Mengajar'],
                    ['key' => 'nik', 'label' => 'No NIK'],
                    ['key' => 'no_hp', 'label' => 'No HP'],
                    ['key' => 'tanda_tangan', 'label' => 'Tanda Tangan'],
                ],
            ],
            'rekap_lengkap' => [
                'id' => 'rekap_lengkap',
                'name' => 'Format Rekap Lengkap + Matriks Berkas',
                'show_header_title' => true,
                'row_height_px' => 22,
                'columns' => [
                    ['key' => 'no_urut', 'label' => 'No'],
                    ['key' => 'nik', 'label' => 'NIK'],
                    ['key' => 'nama', 'label' => 'Nama Guru'],
                    ['key' => 'nama_tpq', 'label' => 'TPQ'],
                    ['key' => 'kelurahan_tpq', 'label' => 'Kelurahan/Desa'],
                    ['key' => 'status_kepegawaian', 'label' => 'Status'],
                    ['key' => 'peran', 'label' => 'Peran'],
                    ['key' => 'no_rek_bpr', 'label' => 'No Rekening BPR'],
                    ['key' => 'no_rek_brk', 'label' => 'No Rekening BRK'],
                    ['key' => 'no_hp', 'label' => 'No HP'],
                    ['key' => 'berkas_matrix', 'label' => 'Matriks Berkas Wajib'],
                    ['key' => 'catatan', 'label' => 'Catatan'],
                ],
            ],
        ];
    }

    /**
     * Ambil seluruh konfigurasi Export Excel dari tbl_tools (fallback ke bawaan).
     */
    public static function getConfig(): array
    {
        $builtins = self::getBuiltinPresets();
        $defaultConfig = [
            'default_preset_id' => 'tanda_terima_bpr',
            'list_presets' => [],
            'presets' => $builtins,
        ];

        try {
            $db = \Config\Database::connect();
            $row = $db->table('tbl_tools')
                ->where('IdTpq', self::SETTING_ID_TPQ)
                ->where('SettingKey', self::SETTING_KEY)
                ->get()
                ->getRowArray();

            if (!$row || empty($row['SettingValue'])) {
                return $defaultConfig;
            }

            $decoded = json_decode((string) $row['SettingValue'], true);
            if (!is_array($decoded)) {
                return $defaultConfig;
            }

            $presets = $decoded['presets'] ?? [];
            if (!is_array($presets) || empty($presets)) {
                $presets = $builtins;
            } else {
                // Pastikan semua preset tervalidasi kolomnya
                $normalizedPresets = [];
                foreach ($presets as $pid => $p) {
                    if (!is_array($p)) {
                        continue;
                    }
                    $cleanId = self::sanitizeId((string) ($p['id'] ?? $pid));
                    if ($cleanId === '') {
                        continue;
                    }
                    $normalizedPresets[$cleanId] = self::normalizePreset($cleanId, $p);
                }
                $presets = !empty($normalizedPresets) ? $normalizedPresets : $builtins;
            }

            $defaultId = self::sanitizeId((string) ($decoded['default_preset_id'] ?? ''));
            if ($defaultId === '' || !isset($presets[$defaultId])) {
                $defaultId = array_key_first($presets);
            }

            $listPresets = [];
            if (!empty($decoded['list_presets']) && is_array($decoded['list_presets'])) {
                foreach ($decoded['list_presets'] as $lid => $pid) {
                    $lidInt = (int) $lid;
                    $pidStr = self::sanitizeId((string) $pid);
                    if ($lidInt > 0 && $pidStr !== '' && isset($presets[$pidStr])) {
                        $listPresets[(string) $lidInt] = $pidStr;
                    }
                }
            }

            return [
                'default_preset_id' => $defaultId,
                'list_presets' => $listPresets,
                'presets' => $presets,
            ];
        } catch (\Throwable $e) {
            return $defaultConfig;
        }
    }

    /**
     * Simpan seluruh konfigurasi ke tbl_tools.
     */
    public static function saveConfig(array $config): bool
    {
        $db = \Config\Database::connect();
        $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $now = date('Y-m-d H:i:s');

        $existing = $db->table('tbl_tools')
            ->where('IdTpq', self::SETTING_ID_TPQ)
            ->where('SettingKey', self::SETTING_KEY)
            ->get()
            ->getRowArray();

        if ($existing) {
            return (bool) $db->table('tbl_tools')
                ->where('id', $existing['id'])
                ->update([
                    'SettingValue' => $json,
                    'SettingType' => 'json',
                    'UpdatedAt' => $now,
                ]);
        }

        return (bool) $db->table('tbl_tools')->insert([
            'IdTpq' => self::SETTING_ID_TPQ,
            'SettingKey' => self::SETTING_KEY,
            'SettingValue' => $json,
            'SettingType' => 'json',
            'Description' => 'Konfigurasi dinamis kolom dan preset Export Excel Daftar Peserta Insentif',
            'CreatedAt' => $now,
            'UpdatedAt' => $now,
        ]);
    }

    /**
     * Resolve preset ID aktif untuk sebuah IdList.
     */
    public static function getPresetIdForList(int $idList, ?array $config = null): string
    {
        $config = $config ?? self::getConfig();
        $listPresets = $config['list_presets'] ?? [];
        if ($idList > 0 && !empty($listPresets[(string) $idList])) {
            $candidate = (string) $listPresets[(string) $idList];
            if (isset($config['presets'][$candidate])) {
                return $candidate;
            }
        }
        return (string) ($config['default_preset_id'] ?? array_key_first($config['presets']));
    }

    /**
     * Ambil detail preset berdasarkan ID atau fallback ke preset list / default.
     */
    public static function getPreset(?string $presetId = null, ?int $idList = null): array
    {
        $config = self::getConfig();
        $presets = $config['presets'];

        $targetId = $presetId ? self::sanitizeId($presetId) : '';
        if ($targetId === '' || !isset($presets[$targetId])) {
            $targetId = self::getPresetIdForList((int) $idList, $config);
        }
        if (!isset($presets[$targetId])) {
            $targetId = array_key_first($presets);
        }

        return $presets[$targetId];
    }

    /**
     * Normalisasi struktur satu preset agar kolom & label selalu valid.
     */
    public static function normalizePreset(string $id, array $raw): array
    {
        $available = self::getAvailableColumns();
        $columns = [];
        $seen = [];

        if (!empty($raw['columns']) && is_array($raw['columns'])) {
            foreach ($raw['columns'] as $col) {
                if (!is_array($col)) {
                    continue;
                }
                $key = trim((string) ($col['key'] ?? ''));
                if ($key === '' || !isset($available[$key]) || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $label = trim((string) ($col['label'] ?? ''));
                if ($label === '') {
                    $label = $available[$key]['default_label'];
                }
                $columns[] = [
                    'key' => $key,
                    'label' => $label,
                ];
            }
        }

        if (empty($columns)) {
            $builtins = self::getBuiltinPresets();
            $columns = $builtins['tanda_terima_bpr']['columns'];
        }

        $rowHeight = (int) ($raw['row_height_px'] ?? 24);
        if ($rowHeight < 18) {
            $rowHeight = 18;
        } elseif ($rowHeight > 80) {
            $rowHeight = 80;
        }

        return [
            'id' => $id,
            'name' => trim((string) ($raw['name'] ?? $id)) ?: $id,
            'show_header_title' => !isset($raw['show_header_title']) || (bool) $raw['show_header_title'],
            'row_height_px' => $rowHeight,
            'columns' => $columns,
        ];
    }

    public static function sanitizeId(string $raw): string
    {
        $clean = strtolower(trim($raw));
        $clean = preg_replace('/[^a-z0-9_-]+/', '_', $clean);
        return trim((string) $clean, '_-');
    }
}
