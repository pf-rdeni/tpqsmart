<?php

namespace App\Libraries;

use App\Models\InsentifListModel;
use App\Models\ToolsModel;

/**
 * Pengelola konfigurasi dinamis Surat Rekomendasi & Surat Pernyataan Insentif
 * (Nomor surat, tahun usulan, tujuan, program, tempat/tanggal, penandatangan)
 * yang disimpan sebagai JSON di tbl_tools tanpa migrasi tabel.
 */
class InsentifSuratConfig
{
    public const SETTING_KEY = 'guru_insentif_surat_config';

    private ToolsModel $toolsModel;

    public function __construct()
    {
        $this->toolsModel = new ToolsModel();
    }

    /**
     * Preset bawaan jika konfigurasi belum pernah disimpan di tbl_tools.
     */
    public function getBuiltinPresets(): array
    {
        $today = date('Y-m-d');
        return [
            'kab_default' => [
                'id'                  => 'kab_default',
                'nama_preset'         => 'Insentif Kabupaten Bintan',
                'nomor_surat'         => '013/FKPQ-SKL/{BULAN_ROMAWI}/{TAHUN}',
                'perihal'             => 'Rekomendasi Guru TPQ',
                'tahun_usulan'        => '{TAHUN_LIST}',
                'tujuan_jabatan'      => 'Bupati Bintan',
                'tujuan_cq'           => 'Bagian Kesejahteraan Rakyat (KESRA)',
                'tujuan_wilayah'      => 'Kabupaten Bintan',
                'tujuan_tempat'       => 'Tempat',
                'program_usulan'      => 'Penerima Insentif Guru Ngaji Kabupaten Bintan',
                'instansi_kas_daerah' => 'Pemerintah Kabupaten Bintan melalui rekening kas daerah Kabupaten Bintan',
                'tempat_surat'        => 'Seri Kuala Lobam',
                'mode_tanggal'        => 'auto',
                'tanggal_custom'      => $today,
                'jabatan_ttd'         => 'Ketua FKPQ',
                'nama_ttd'            => '',
            ],
            'prov_default' => [
                'id'                  => 'prov_default',
                'nama_preset'         => 'Insentif Provinsi Kepulauan Riau',
                'nomor_surat'         => '014/FKPQ-SKL/{BULAN_ROMAWI}/{TAHUN}',
                'perihal'             => 'Rekomendasi Guru TPQ',
                'tahun_usulan'        => '{TAHUN_LIST}',
                'tujuan_jabatan'      => 'Gubernur Kepulauan Riau',
                'tujuan_cq'           => 'Biro Kesejahteraan Rakyat (KESRA)',
                'tujuan_wilayah'      => 'Provinsi Kepulauan Riau',
                'tujuan_tempat'       => 'Tempat',
                'program_usulan'      => 'Penerima Insentif Guru Ngaji Provinsi Kepulauan Riau',
                'instansi_kas_daerah' => 'Pemerintah Provinsi Kepulauan Riau melalui rekening kas daerah Provinsi Kepulauan Riau',
                'tempat_surat'        => 'Seri Kuala Lobam',
                'mode_tanggal'        => 'auto',
                'tanggal_custom'      => $today,
                'jabatan_ttd'         => 'Ketua FKPQ',
                'nama_ttd'            => '',
            ],
        ];
    }

    /**
     * Ambil seluruh konfigurasi surat dari tbl_tools (lengkap dengan fallback default).
     */
    public function getConfig(): array
    {
        $builtins = $this->getBuiltinPresets();
        $saved    = $this->toolsModel->getSetting('default', self::SETTING_KEY);

        if (!is_array($saved) || empty($saved['presets']) || !is_array($saved['presets'])) {
            return [
                'default_preset_id' => 'kab_default',
                'list_preset_map'   => [],
                'presets'           => $builtins,
            ];
        }

        $presets = [];
        foreach ($saved['presets'] as $key => $p) {
            if (!is_array($p)) {
                continue;
            }
            $id = trim((string) ($p['id'] ?? $key));
            if ($id === '') {
                continue;
            }
            $base = $builtins[$id] ?? $builtins['kab_default'];
            $presets[$id] = array_merge($base, $p, ['id' => $id]);
        }

        if (empty($presets)) {
            $presets = $builtins;
        }

        $defaultId = (string) ($saved['default_preset_id'] ?? '');
        if ($defaultId === '' || !isset($presets[$defaultId])) {
            $defaultId = (string) array_key_first($presets);
        }

        $listMap = [];
        if (!empty($saved['list_preset_map']) && is_array($saved['list_preset_map'])) {
            foreach ($saved['list_preset_map'] as $lid => $pid) {
                if (isset($presets[(string) $pid])) {
                    $listMap[(string) $lid] = (string) $pid;
                }
            }
        }

        return [
            'default_preset_id' => $defaultId,
            'list_preset_map'   => $listMap,
            'presets'           => $presets,
        ];
    }

    /**
     * Simpan konfigurasi surat ke tbl_tools (tanpa migrasi tabel).
     */
    public function saveConfig(array $config): bool
    {
        $existing = $this->toolsModel
            ->where(['IdTpq' => 'default', 'SettingKey' => self::SETTING_KEY])
            ->first();

        $row = [
            'IdTpq'        => 'default',
            'SettingKey'   => self::SETTING_KEY,
            'SettingValue' => json_encode($config, JSON_UNESCAPED_UNICODE),
            'SettingType'  => 'json',
            'Description'  => 'Pengaturan dinamis nomor surat, tahun usulan, dan tujuan Surat Rekomendasi & Pernyataan Insentif',
        ];

        if ($existing) {
            return (bool) $this->toolsModel->update($existing['id'], $row);
        }

        return (bool) $this->toolsModel->insert($row);
    }

    /**
     * Tentukan preset aktif untuk sebuah daftar (list) insentif.
     */
    public function getPresetIdForList(array $list, ?array $config = null): string
    {
        $config = $config ?? $this->getConfig();
        $idList = (string) ($list['id'] ?? '');
        $presets = $config['presets'];

        if ($idList !== '' && isset($config['list_preset_map'][$idList])) {
            $mapped = $config['list_preset_map'][$idList];
            if (isset($presets[$mapped])) {
                return $mapped;
            }
        }

        if (($list['Level'] ?? '') === 'provinsi' && isset($presets['prov_default'])) {
            return 'prov_default';
        }

        return $config['default_preset_id'];
    }

    /**
     * Resolusi seluruh variabel surat untuk keperluan cetak PDF maupun pratinjau di UI.
     */
    public function resolveForPrint(?string $presetId = null, ?int $idList = null, ?array $fkpqRow = null): array
    {
        if (!function_exists('formatTanggalIndonesia')) {
            helper('nilai');
        }

        $config  = $this->getConfig();
        $presets = $config['presets'];

        $list = null;
        if ($idList !== null && $idList > 0) {
            $list = (new InsentifListModel())->find($idList);
        }

        $selectedId = null;
        if ($presetId !== null && $presetId !== '' && isset($presets[$presetId])) {
            $selectedId = $presetId;
        } elseif ($list !== null) {
            $selectedId = $this->getPresetIdForList($list, $config);
        } else {
            $selectedId = $config['default_preset_id'];
        }

        if (!isset($presets[$selectedId])) {
            $selectedId = (string) array_key_first($presets);
        }

        $preset = $presets[$selectedId];

        // Resolusi tanggal surat
        $modeTanggal = ($preset['mode_tanggal'] ?? 'auto') === 'custom' ? 'custom' : 'auto';
        $customDate  = trim((string) ($preset['tanggal_custom'] ?? ''));
        $rawDate     = ($modeTanggal === 'custom' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customDate))
            ? $customDate
            : date('Y-m-d');

        $ts = strtotime($rawDate) ?: time();
        $tanggalFormatted = function_exists('formatTanggalIndonesia')
            ? formatTanggalIndonesia(date('Y-m-d', $ts), 'd F Y')
            : date('d-m-Y', $ts);

        $romanMonths = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        $bulanRomawi = $romanMonths[(int) date('n', $ts)] ?? 'I';
        $bulanAngka  = date('m', $ts);
        $tahunSurat  = date('Y', $ts);

        // Resolusi tahun usulan
        $rawTahunUsulan = trim((string) ($preset['tahun_usulan'] ?? ''));
        if ($rawTahunUsulan === '' || $rawTahunUsulan === '{TAHUN_LIST}') {
            $tahunUsulan = (!empty($list['TahunAnggaran'])) ? (string) $list['TahunAnggaran'] : $tahunSurat;
        } elseif ($rawTahunUsulan === '{TAHUN_SEKARANG}') {
            $tahunUsulan = $tahunSurat;
        } elseif ($rawTahunUsulan === '{TAHUN_DEPAN}') {
            $tahunUsulan = (string) ((int) $tahunSurat + 1);
        } else {
            $tahunUsulan = $rawTahunUsulan;
        }

        $replacements = [
            '{BULAN_ROMAWI}' => $bulanRomawi,
            '{BULAN}'        => $bulanAngka,
            '{TAHUN}'        => $tahunSurat,
            '{TAHUN_USULAN}' => $tahunUsulan,
        ];

        $replaceTokens = static function (string $text) use ($replacements): string {
            return strtr($text, $replacements);
        };

        $namaTtd = trim((string) ($preset['nama_ttd'] ?? ''));
        if ($namaTtd === '') {
            $namaTtd = trim((string) ($fkpqRow['KetuaFkpq'] ?? ''));
        }
        if ($namaTtd === '') {
            $namaTtd = 'Sudarno';
        }

        return [
            'preset_id'               => $selectedId,
            'nama_preset'             => (string) ($preset['nama_preset'] ?? 'Default'),
            'nomor_surat'             => $replaceTokens((string) ($preset['nomor_surat'] ?? '')),
            'perihal'                 => $replaceTokens((string) ($preset['perihal'] ?? 'Rekomendasi Guru TPQ')),
            'tahun_usulan'            => $tahunUsulan,
            'tujuan_jabatan'          => trim((string) ($preset['tujuan_jabatan'] ?? 'Bupati Bintan')),
            'tujuan_cq'               => trim((string) ($preset['tujuan_cq'] ?? '')),
            'tujuan_wilayah'          => trim((string) ($preset['tujuan_wilayah'] ?? '')),
            'tujuan_tempat'           => trim((string) ($preset['tujuan_tempat'] ?? 'Tempat')),
            'program_usulan'          => $replaceTokens(trim((string) ($preset['program_usulan'] ?? 'Penerima Insentif Guru Ngaji Kabupaten Bintan'))),
            'instansi_kas_daerah'     => trim((string) ($preset['instansi_kas_daerah'] ?? 'Pemerintah Kabupaten Bintan melalui rekening kas daerah Kabupaten Bintan')),
            'tempat_surat'            => trim((string) ($preset['tempat_surat'] ?? 'Seri Kuala Lobam')),
            'raw_date'                => date('Y-m-d', $ts),
            'tanggal_surat_formatted' => $tanggalFormatted,
            'jabatan_ttd'             => trim((string) ($preset['jabatan_ttd'] ?? 'Ketua FKPQ')),
            'nama_ttd'                => $namaTtd,
        ];
    }
}
