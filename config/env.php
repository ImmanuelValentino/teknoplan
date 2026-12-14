<?php
declare(strict_types=1);

/**
 * Konfigurasi Lingkungan Teknoplan (htdocs/plan/config/env.php)
 * Sesuaikan kredensial Shared Database (portal Teknogames / games) sebelum unggah ke VPS.
 */

if (!defined('TEKNOPLAN_ROOT')) {
    define('TEKNOPLAN_ROOT', dirname(__DIR__));
}

define('APP_NAME', 'Teknoplan');
define('APP_VERSION', '1.0.0');

// Deteksi otomatis base path: '/plan' saat berjalan di teknotama.com/plan, '' saat di root localhost:8080
$envBasePath = getenv('TEKNOPLAN_BASE_PATH');
if ($envBasePath !== false) {
    $basePath = rtrim($envBasePath, '/');
} else {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $scriptDir = preg_replace('#/(api|views)(/.*)?$#', '', $scriptDir) ?: '';
    $basePath = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
}
define('APP_BASE_PATH', $basePath);

// Kredensial Shared Database (bersama portal Teknogames `games`, isolasi prefix `teknoplan_*`)
// Nilai DB_DRIVER: 'auto' | 'pgsql' | 'mysql' | 'sqlite'
define('DB_DRIVER', getenv('TEKNOPLAN_DB_DRIVER') ?: 'auto');
define('DB_HOST', getenv('TEKNOPLAN_DB_HOST') ?: '');
define('DB_PORT', getenv('TEKNOPLAN_DB_PORT') ?: '5432');
define('DB_NAME', getenv('TEKNOPLAN_DB_NAME') ?: 'postgres');
define('DB_USER', getenv('TEKNOPLAN_DB_USER') ?: '');
define('DB_PASS', getenv('TEKNOPLAN_DB_PASS') ?: '');
define('DB_SSLMODE', getenv('TEKNOPLAN_DB_SSLMODE') ?: 'require');

// Opsional: Supabase PostgREST API (jika VPS memblokir port PostgreSQL 5432/6543)
define('SUPABASE_URL', getenv('TEKNOPLAN_SUPABASE_URL') ?: '');
define('SUPABASE_SERVICE_KEY', getenv('TEKNOPLAN_SUPABASE_KEY') ?: '');

// Lokasi file SQLite lokal untuk pengujian mandiri saat kredensial DB remote belum diisi
define('DB_SQLITE_PATH', getenv('TEKNOPLAN_SQLITE_PATH') ?: (TEKNOPLAN_ROOT . '/config/.teknoplan_local.sqlite'));

// Batas unggahan berkas
define('MAX_AVATAR_BYTES', 2 * 1024 * 1024);      // 2 MB
define('MAX_ATTACHMENT_BYTES', 10 * 1024 * 1024); // 10 MB

// Palet 8 Warna Label Standar (Design.md) + Pola Ramah Buta Warna
define('TEKNOPLAN_DEFAULT_LABELS', [
    ['name' => 'Selesai / Siap', 'color_hex' => '#2f9e66', 'pattern_type' => 'stripe'],
    ['name' => 'Perhatian',      'color_hex' => '#e6a817', 'pattern_type' => 'dots'],
    ['name' => 'Prioritas',      'color_hex' => '#d96b27', 'pattern_type' => 'diag'],
    ['name' => 'Kritis / Bug',   'color_hex' => '#d9141d', 'pattern_type' => 'cross'],
    ['name' => 'Desain',         'color_hex' => '#7c5dfa', 'pattern_type' => 'grid'],
    ['name' => 'Pengembangan',   'color_hex' => '#2b7de9', 'pattern_type' => 'wave'],
    ['name' => 'Riset',          'color_hex' => '#179bb0', 'pattern_type' => 'chevron'],
    ['name' => 'Teknotama',      'color_hex' => '#ce7c8a', 'pattern_type' => 'solid'],
]);

// Palet Gradasi & Warna Latar Board
define('TEKNOPLAN_BOARD_BGS', [
    'gradients' => [
        'rose-slate'   => ['label' => 'Rose Slate',   'css' => 'linear-gradient(135deg, #ce7c8a 0%, #5c4d57 100%)'],
        'velvet-dusk'  => ['label' => 'Velvet Dusk',  'css' => 'linear-gradient(135deg, #3c3144 0%, #8a5665 100%)'],
        'ocean-mist'   => ['label' => 'Ocean Mist',   'css' => 'linear-gradient(135deg, #1f5c78 0%, #2d8299 100%)'],
        'forest-pine'  => ['label' => 'Forest Pine',  'css' => 'linear-gradient(135deg, #255948 0%, #3d7d63 100%)'],
        'amber-clay'   => ['label' => 'Amber Clay',   'css' => 'linear-gradient(135deg, #8c4a2b 0%, #c77b48 100%)'],
        'obsidian-ink' => ['label' => 'Obsidian Ink', 'css' => 'linear-gradient(135deg, #1f222a 0%, #383c4a 100%)'],
    ],
    'colors' => [
        '#8f525d', '#495867', '#2f6f5e', '#6b4c7a', '#9c5a3c', '#2b4c7e'
    ],
]);

// 4 Templat Papan Bawaan (spec.md US-05)
define('TEKNOPLAN_BUILTIN_TEMPLATES', [
    'tpl-software-pm' => [
        'id' => 'tpl-software-pm',
        'title' => 'Manajemen Proyek Perangkat Lunak',
        'description' => 'Alur kerja rekayasa perangkat lunak dari spesifikasi hingga rilis produksi.',
        'bg_type' => 'gradient',
        'bg_value' => 'rose-slate',
        'lists' => [
            ['title' => 'Backlog', 'cards' => [
                ['title' => 'Riset arsitektur dan spesifikasi fitur', 'description' => 'Susun dokumen spesifikasi kebutuhan dan batasan teknis.'],
                ['title' => 'Audit keamanan dan validasi akses', 'description' => 'Pastikan proteksi CSRF, sesi, dan RBAC berjalan konsisten.'],
            ]],
            ['title' => 'Siap Dikerjakan', 'cards' => [
                ['title' => 'Desain antarmuka komponen utama', 'description' => 'Selaraskan komponen dengan panduan warna dan tipografi Teknotama.'],
            ]],
            ['title' => 'Sedang Dikerjakan', 'cards' => [
                ['title' => 'Implementasi modul backend inti', 'description' => 'Bangun endpoint API modular dengan prepared statements.'],
            ]],
            ['title' => 'Tinjauan Kode', 'cards' => []],
            ['title' => 'Selesai', 'cards' => [
                ['title' => 'Inisialisasi repositori dan struktur proyek', 'description' => 'Struktur direktori dasar siap dikembangkan.'],
            ]],
        ],
    ],
    'tpl-agile-sprint' => [
        'id' => 'tpl-agile-sprint',
        'title' => 'Sprint Agile',
        'description' => 'Papan iterasi Sprint mingguan dengan kolom backlog, progres, QA, dan retrospektif.',
        'bg_type' => 'gradient',
        'bg_value' => 'ocean-mist',
        'lists' => [
            ['title' => 'Sprint Backlog', 'cards' => [
                ['title' => 'User Story: Optimasi pemuatan papan', 'description' => 'Kurangi jumlah kueri saat membuka halaman board.'],
            ]],
            ['title' => 'In Progress', 'cards' => [
                ['title' => 'User Story: Interaksi seret-lepas kartu', 'description' => 'Dukungan pointer events desktop dan layar sentuh.'],
            ]],
            ['title' => 'Pengujian QA', 'cards' => []],
            ['title' => 'Done', 'cards' => []],
            ['title' => 'Retrospektif', 'cards' => [
                ['title' => 'Catatan evaluasi sprint berjalan', 'description' => 'Catat hal yang berjalan baik dan poin perbaikan untuk sprint berikutnya.'],
            ]],
        ],
    ],
    'tpl-content-cal' => [
        'id' => 'tpl-content-cal',
        'title' => 'Kalender Konten',
        'description' => 'Perencanaan ide, penulisan naskah, desain visual, hingga jadwal publikasi konten.',
        'bg_type' => 'gradient',
        'bg_value' => 'velvet-dusk',
        'lists' => [
            ['title' => 'Ide Konten', 'cards' => [
                ['title' => 'Artikel pengenalan Teknoplan untuk tim', 'description' => 'Bahasan alur kerja Kanban tanpa biaya langganan.'],
            ]],
            ['title' => 'Penulisan Draf', 'cards' => []],
            ['title' => 'Desain & Aset', 'cards' => []],
            ['title' => 'Terjadwal', 'cards' => []],
            ['title' => 'Terbit', 'cards' => []],
        ],
    ],
    'tpl-personal-tasks' => [
        'id' => 'tpl-personal-tasks',
        'title' => 'Tugas Pribadi',
        'description' => 'Papan ringkas untuk mengelola prioritas harian, mingguan, dan arsip selesai.',
        'bg_type' => 'gradient',
        'bg_value' => 'forest-pine',
        'lists' => [
            ['title' => 'Daftar Tugas', 'cards' => [
                ['title' => 'Tinjau agenda prioritas minggu ini', 'description' => 'Tentukan 3 sasaran utama yang harus tuntas.'],
            ]],
            ['title' => 'Fokus Hari Ini', 'cards' => []],
            ['title' => 'Menunggu', 'cards' => []],
            ['title' => 'Selesai', 'cards' => []],
        ],
    ],
]);
