<?php

namespace Config;

use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseFilters
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'login'         => \Myth\Auth\Filters\LoginFilter::class,
        'role'          => \Myth\Auth\Filters\RoleFilter::class,
        'permission'    => \Myth\Auth\Filters\PermissionFilter::class,
        'luckydrawKegiatan' => \App\Filters\LuckydrawKegiatanFilter::class,
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special. They are applied before and after
     * other kinds of filters, and always applied even if a route does not exist.
     *
     * Filters set by default provide framework functionality. If removed,
     * those functions will no longer work.
     *
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'forcehttps', // Force Global Secure Requests
            'pagecache',  // Web Page Caching
        ],
        'after' => [
            'pagecache',   // Web Page Caching
            'performance', // Performance Metrics
            'toolbar',     // Debug Toolbar
        ],
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array<string, array<string, array<string, string>>>|array<string, list<string>>
     */
    public array $globals = [
        'before' => [
            // 'honeypot',
            // 'csrf',
            // 'invalidchars',
            'login' => [
                'except' => [
                    'signature/validateSignature',
                    'signature/validateSignature/*',
                    'signature/validateSurat',
                    'signature/validateSurat/*',
                    'signature/verify',
                    'signature/verify/*',
                    'signature/v',
                    'signature/v/*',
                    'frontend/home',
                    'pendaftaran',           // Form pendaftaran publik
                    'pendaftaran/*',         // Semua route pendaftaran
                    'cek-status',  // Cek status munaqosah publik (route baru)
                    'cek-status/*', // Cek status munaqosah publik dengan parameter (route baru)
                    'munaqosah/cek-status',  // Cek status munaqosah publik (backward compatibility)
                    'munaqosah/cek-status/*', // Cek status munaqosah publik dengan parameter (backward compatibility)
                    'munaqosah/verify-hashkey',
                    'munaqosah/konfirmasi-data',
                    'munaqosah/process-konfirmasi',
                    'munaqosah/verifikasi-data',
                    'munaqosah/status-proses',
                    'munaqosah/kelulusan',
                    'munaqosah/generate-surat-kelulusan',
                    'munaqosah/generate-nilai-kelulusan',
                    'cek-status-rapor',  // Cek status rapor publik
                    'cek-status-rapor/*', // Cek status rapor publik dengan parameter
                    'auth/logout', // untuk logout
                    'helpers/js/*', // JavaScript helper files (public access)
                    'helpers/js/(:segment)', // JavaScript helper files dengan segment (public access)
                    'helpers/css/*', // CSS helper files (public access)
                    'helpers/css/(:segment)', // CSS helper files dengan segment (public access)
                    'presensi',            // Absensi Guru (Public)
                    'presensi/*',          // Absensi Guru Actions (Public)
                    'absensi/haskey/*',    // Public Absensi Link
                    'luckydraw',           // Lucky Draw Public View
                    'luckydraw/*',         // Lucky Draw Public View
                    'survey',              // Public Survey
                    'survey/*',            // Public Survey fill, hasil, submit, api
                    'tv',                  // TV Digital Public View
                    'tv/*',                // TV Digital Public View & API
                    'surat/review',        // Public Draft Surat Review
                    'surat/review/*',      // Public Draft Surat Review & Submit
                    'surat/lihat',         // Public Penerima Surat View
                    'surat/lihat/*',       // Public Penerima Surat View & PDF
                    'validasi-guru',       // Public Validasi Data Guru Mandiri
                    'validasi-guru/*',     // Public Validasi Data Guru Mandiri API & Wilayah
                    'assets/fonts/surat/*', // Font TTF dari vendor mPDF untuk preview surat
                ]
            ],
        ],
        'after' => [
            // 'honeypot',
            // 'secureheaders',
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'POST' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [
        // Exclude backend/rapor dari Debug Toolbar
        // Karena data rapor sangat besar dan menyebabkan Xdebug error "stack depth 512"
        'toolbar' => [
            'except' => [
                'backend/rapor',
                'backend/rapor/*',
            ]
        ],
    ];
}
