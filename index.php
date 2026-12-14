<?php
declare(strict_types=1);

/**
 * Front Controller & Router Teknoplan (htdocs/plan/index.php)
 * Mendukung Apache mod_rewrite (.htaccess) serta PHP built-in server (php -S localhost:8080 index.php).
 */

$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$parsedPath = (string) (parse_url($requestUri, PHP_URL_PATH) ?? '/');

// Saat dijalankan lewat PHP built-in server, layani file statis & blokir folder sensitif
if (PHP_SAPI === 'cli-server') {
    $cleanReq = ltrim($parsedPath, '/');
    if (preg_match('#^(config|sql)/#i', $cleanReq) || preg_match('/\.(md|sql|sqlite|db|env|log)$/i', $cleanReq)) {
        http_response_code(403);
        echo 'Akses ditolak.';
        exit;
    }
    if (preg_match('#^uploads/.*\.(php|phtml|php[3-8]|phar)$#i', $cleanReq)) {
        http_response_code(403);
        echo 'Eksekusi skrip di direktori uploads dilarang.';
        exit;
    }
    $localFile = __DIR__ . '/' . $cleanReq;
    if ($cleanReq !== '' && is_file($localFile)) {
        return false;
    }
}

require_once __DIR__ . '/config/security.php';
tp_start_session();

$routePath = $parsedPath;
if (APP_BASE_PATH !== '' && str_starts_with($routePath, APP_BASE_PATH)) {
    $routePath = substr($routePath, strlen(APP_BASE_PATH));
}
$routePath = '/' . trim($routePath, '/');
if ($routePath === '/index.php') {
    $routePath = '/';
}

$currentUser = tp_current_user();

// Rute: Root
if ($routePath === '/') {
    header('Location: ' . tp_url($currentUser ? '/dashboard' : '/login'));
    exit;
}

// Rute: Login & Register
if ($routePath === '/login' || $routePath === '/register') {
    if ($currentUser) {
        header('Location: ' . tp_url('/dashboard'));
        exit;
    }
    $authMode = $routePath === '/register' ? 'register' : 'login';
    require __DIR__ . '/views/auth.php';
    exit;
}

// Rute: Dashboard Workspace
if ($routePath === '/dashboard') {
    $currentUser = tp_require_auth(false);
    require __DIR__ . '/views/dashboard.php';
    exit;
}

// Rute: Pengaturan Profil
if ($routePath === '/profile') {
    $currentUser = tp_require_auth(false);
    require __DIR__ . '/views/profile.php';
    exit;
}

// Rute: Halaman Board (/board/{slug})
if (preg_match('#^/board/([a-zA-Z0-9_-]+)$#', $routePath, $m)) {
    $boardSlug = $m[1];
    $pdo = tp_db();
    $stmt = $pdo->prepare('SELECT id, title, slug, visibility FROM teknoplan_boards WHERE slug = ? LIMIT 1');
    $stmt->execute([$boardSlug]);
    $boardMeta = $stmt->fetch();

    if (!$boardMeta) {
        http_response_code(404);
        $pageTitle = 'Papan Tidak Ditemukan - Teknoplan';
        require __DIR__ . '/views/partials/header.php';
        if ($currentUser) {
            require __DIR__ . '/views/partials/navbar.php';
        }
        echo '<main class="tp-empty-page"><div class="tp-card-panel"><h1>Papan tidak ditemukan</h1><p>Tautan papan mungkin sudah diubah atau dihapus.</p><a class="tp-btn tp-btn-primary" href="' . tp_sanitize(tp_url('/dashboard')) . '">Kembali ke Beranda</a></div></main>';
        require __DIR__ . '/views/partials/footer.php';
        exit;
    }

    $boardRole = tp_get_board_role((int) $boardMeta['id'], $currentUser ? (int) $currentUser['id'] : null);
    if ($boardRole === null) {
        if (!$currentUser) {
            header('Location: ' . tp_url('/login'));
            exit;
        }
        http_response_code(403);
        $pageTitle = 'Akses Ditolak - Teknoplan';
        require __DIR__ . '/views/partials/header.php';
        require __DIR__ . '/views/partials/navbar.php';
        echo '<main class="tp-empty-page"><div class="tp-card-panel"><h1>Akses Papan Ditolak</h1><p>Anda belum diundang sebagai anggota pada papan privat ini.</p><a class="tp-btn tp-btn-primary" href="' . tp_sanitize(tp_url('/dashboard')) . '">Kembali ke Beranda</a></div></main>';
        require __DIR__ . '/views/partials/footer.php';
        exit;
    }

    require __DIR__ . '/views/board.php';
    exit;
}

// 404 Fallback
http_response_code(404);
$pageTitle = 'Halaman Tidak Ditemukan - Teknoplan';
require __DIR__ . '/views/partials/header.php';
echo '<main class="tp-empty-page"><div class="tp-card-panel"><h1>404 - Halaman Tidak Ditemukan</h1><p>Rute yang diminta tidak tersedia di Teknoplan.</p><a class="tp-btn tp-btn-primary" href="' . tp_sanitize(tp_url($currentUser ? '/dashboard' : '/login')) . '">Kembali</a></div></main>';
require __DIR__ . '/views/partials/footer.php';
