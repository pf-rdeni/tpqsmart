<?php

namespace App\Controllers\Backend;

use App\Controllers\BaseController;

/**
 * Proxy & Cache Wilayah Administratif Indonesia (Provinsi, Kabupaten/Kota, Kecamatan, Kelurahan/Desa).
 * Mengambil data JSON publik dari Emsifa API (v2 dengan fallback v1) dan menyimpan cache di writable/cache/wilayah.
 */
class Wilayah extends BaseController
{
    private const CACHE_TTL = 2592000; // 30 hari

    public function provinces()
    {
        $items = $this->fetchCached('provinces', [
            'https://www.emsifa.com/api-wilayah-indonesia/v2/provinces.json',
            'https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json',
        ]);

        return $this->response->setJSON([
            'success' => !empty($items),
            'data'    => $items,
        ]);
    }

    public function regencies($provinceId = '')
    {
        $pid = trim((string) preg_replace('/[^0-9.]/', '', (string) $provinceId), '.');
        if ($pid === '') {
            return $this->response->setJSON(['success' => false, 'data' => []]);
        }

        $items = $this->fetchCached('regencies_' . $pid, [
            "https://www.emsifa.com/api-wilayah-indonesia/v2/regencies/{$pid}.json",
            "https://www.emsifa.com/api-wilayah-indonesia/api/regencies/{$pid}.json",
        ]);

        return $this->response->setJSON([
            'success' => !empty($items),
            'data'    => $items,
        ]);
    }

    public function districts($regencyId = '')
    {
        $rid = trim((string) preg_replace('/[^0-9.]/', '', (string) $regencyId), '.');
        if ($rid === '') {
            return $this->response->setJSON(['success' => false, 'data' => []]);
        }

        $items = $this->fetchCached('districts_' . $rid, [
            "https://www.emsifa.com/api-wilayah-indonesia/v2/districts/{$rid}.json",
            "https://www.emsifa.com/api-wilayah-indonesia/api/districts/{$rid}.json",
        ]);

        return $this->response->setJSON([
            'success' => !empty($items),
            'data'    => $items,
        ]);
    }

    public function villages($districtId = '')
    {
        $did = trim((string) preg_replace('/[^0-9.]/', '', (string) $districtId), '.');
        if ($did === '') {
            return $this->response->setJSON(['success' => false, 'data' => []]);
        }

        $items = $this->fetchCached('villages_' . $did, [
            "https://www.emsifa.com/api-wilayah-indonesia/v2/villages/{$did}.json",
            "https://www.emsifa.com/api-wilayah-indonesia/api/villages/{$did}.json",
        ]);

        return $this->response->setJSON([
            'success' => !empty($items),
            'data'    => $items,
        ]);
    }

    /**
     * Ambil dari cache lokal atau fetch HTTP JSON dan normalisasi TitleCase.
     */
    private function fetchCached(string $cacheKey, array $urls): array
    {
        helper('nilai');
        $cacheDir = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'wilayah' . DIRECTORY_SEPARATOR;
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }

        $cacheFile = $cacheDir . $cacheKey . '.json';
        if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < self::CACHE_TTL) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached)) {
                return $cached;
            }
        }

        $ctx = stream_context_create([
            'http' => [
                'timeout'    => 10,
                'user_agent' => 'TPQSmart/1.0',
            ],
        ]);

        foreach ($urls as $url) {
            $raw = @file_get_contents($url, false, $ctx);
            if ($raw === false || $raw === '') {
                continue;
            }
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                continue;
            }
            // Emsifa v2 membungkus array dalam key 'data'; v1 langsung array
            $list = (isset($decoded['data']) && is_array($decoded['data'])) ? $decoded['data'] : $decoded;
            if (empty($list)) {
                continue;
            }

            $normalized = [];
            foreach ($list as $row) {
                if (!is_array($row) || empty($row['id']) || empty($row['name'])) {
                    continue;
                }
                $name = trim((string) $row['name']);
                $name = function_exists('toTitleCase') ? trim((string) toTitleCase($name)) : ucwords(strtolower($name));
                $normalized[] = [
                    'id'   => (string) $row['id'],
                    'name' => $name,
                ];
            }

            if (!empty($normalized)) {
                usort($normalized, static fn($a, $b) => strcasecmp($a['name'], $b['name']));
                @file_put_contents($cacheFile, json_encode($normalized, JSON_UNESCAPED_UNICODE));
                return $normalized;
            }
        }

        // Fallback ke cache lama meski sudah lewat TTL jika offline
        if (is_file($cacheFile)) {
            $stale = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($stale)) {
                return $stale;
            }
        }

        return [];
    }
}
