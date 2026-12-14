<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/security.php';

tp_start_session();
$action = (string) ($_GET['action'] ?? '');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

try {
    switch ($action) {
        case 'me':
            $user = tp_current_user();
            tp_json_ok([
                'user' => $user,
                'csrf_token' => tp_csrf_token(),
            ]);

        case 'register':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            $body = tp_read_json_body();
            $username = strtolower(trim((string) ($body['username'] ?? '')));
            $email = strtolower(trim((string) ($body['email'] ?? '')));
            $fullName = trim((string) ($body['full_name'] ?? ''));
            $password = (string) ($body['password'] ?? '');

            if (!preg_match('/^[a-z0-9_.-]{3,40}$/', $username)) {
                tp_json_error('Username harus 3-40 karakter (huruf kecil, angka, titik, strip, atau garis bawah).', 422);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                tp_json_error('Format alamat email tidak valid.', 422);
            }
            if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
                tp_json_error('Nama lengkap harus antara 2 hingga 120 karakter.', 422);
            }
            if (strlen($password) < 8) {
                tp_json_error('Kata sandi minimal terdiri dari 8 karakter.', 422);
            }

            $pdo = tp_db();
            $chk = $pdo->prepare('SELECT id FROM teknoplan_users WHERE username = ? OR email = ? LIMIT 1');
            $chk->execute([$username, $email]);
            if ($chk->fetch()) {
                tp_json_error('Username atau email sudah terdaftar.', 409);
            }

            $colors = ['#ce7c8a', '#2b7de9', '#2f9e66', '#7c5dfa', '#d96b27', '#179bb0'];
            $avatarColor = $colors[array_rand($colors)];
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $now = tp_now();

            $pdo->beginTransaction();
            $ins = $pdo->prepare(
                'INSERT INTO teknoplan_users (username, email, password_hash, full_name, avatar_color, created_at) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$username, $email, $hash, $fullName, $avatarColor, $now]);
            $userId = tp_db_last_id($pdo, 'teknoplan_users');

            // Buat Workspace pribadi otomatis untuk pengguna baru
            $wsName = 'Workspace ' . $fullName;
            $wsSlug = tp_unique_slug($pdo, 'teknoplan_workspaces', 'ws-' . $username);
            $wsIns = $pdo->prepare(
                'INSERT INTO teknoplan_workspaces (owner_id, name, slug, description, created_at) VALUES (?, ?, ?, ?, ?)'
            );
            $wsIns->execute([$userId, $wsName, $wsSlug, 'Ruang kerja pribadi untuk mengelola papan proyek Anda.', $now]);
            $wsId = tp_db_last_id($pdo, 'teknoplan_workspaces');

            $wmIns = $pdo->prepare(
                'INSERT INTO teknoplan_workspace_members (workspace_id, user_id, role, joined_at) VALUES (?, ?, ?, ?)'
            );
            $wmIns->execute([$wsId, $userId, 'admin', $now]);
            $pdo->commit();

            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            tp_json_ok([
                'user' => [
                    'id' => $userId,
                    'username' => $username,
                    'email' => $email,
                    'full_name' => $fullName,
                    'avatar_url' => null,
                    'avatar_color' => $avatarColor,
                ],
                'workspace_id' => $wsId,
                'csrf_token' => $_SESSION['csrf_token'],
                'redirect' => tp_url('/dashboard'),
            ], 201);

        case 'login':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            $body = tp_read_json_body();
            $identity = strtolower(trim((string) ($body['identity'] ?? '')));
            $password = (string) ($body['password'] ?? '');

            if ($identity === '' || $password === '') {
                tp_json_error('Email/username dan kata sandi wajib diisi.', 422);
            }

            $pdo = tp_db();
            $stmt = $pdo->prepare(
                'SELECT id, username, email, password_hash, full_name, avatar_url, avatar_color FROM teknoplan_users WHERE LOWER(email) = ? OR LOWER(username) = ? LIMIT 1'
            );
            $stmt->execute([$identity, $identity]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, (string) $user['password_hash'])) {
                tp_json_error('Kredensial masuk tidak valid. Periksa kembali email/username dan kata sandi Anda.', 401);
            }

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            unset($user['password_hash']);
            $user['id'] = (int) $user['id'];

            tp_json_ok([
                'user' => $user,
                'csrf_token' => $_SESSION['csrf_token'],
                'redirect' => tp_url('/dashboard'),
            ]);

        case 'logout':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            tp_json_ok(['redirect' => tp_url('/login')]);

        case 'update_profile':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            $user = tp_require_auth(true);
            tp_verify_csrf();
            $body = tp_read_json_body();
            $fullName = trim((string) ($body['full_name'] ?? $user['full_name']));
            $avatarColor = trim((string) ($body['avatar_color'] ?? $user['avatar_color']));
            $currentPassword = (string) ($body['current_password'] ?? '');
            $newPassword = (string) ($body['new_password'] ?? '');

            if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
                tp_json_error('Nama lengkap harus 2-120 karakter.', 422);
            }
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $avatarColor)) {
                $avatarColor = '#ce7c8a';
            }

            $pdo = tp_db();
            if ($newPassword !== '') {
                if (strlen($newPassword) < 8) {
                    tp_json_error('Kata sandi baru minimal 8 karakter.', 422);
                }
                $pStmt = $pdo->prepare('SELECT password_hash FROM teknoplan_users WHERE id = ?');
                $pStmt->execute([$user['id']]);
                $row = $pStmt->fetch();
                if (!$row || !password_verify($currentPassword, (string) $row['password_hash'])) {
                    tp_json_error('Kata sandi saat ini tidak sesuai.', 422);
                }
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE teknoplan_users SET full_name = ?, avatar_color = ?, password_hash = ? WHERE id = ?')
                    ->execute([$fullName, $avatarColor, $newHash, $user['id']]);
            } else {
                $pdo->prepare('UPDATE teknoplan_users SET full_name = ?, avatar_color = ? WHERE id = ?')
                    ->execute([$fullName, $avatarColor, $user['id']]);
            }

            tp_json_ok([
                'full_name' => $fullName,
                'avatar_color' => $avatarColor,
                'password_changed' => $newPassword !== '',
            ]);

        case 'upload_avatar':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            $user = tp_require_auth(true);
            tp_verify_csrf();

            if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
                tp_json_error('Berkas avatar tidak valid atau gagal diunggah.', 422);
            }
            $file = $_FILES['avatar'];
            if ((int) $file['size'] > MAX_AVATAR_BYTES) {
                tp_json_error('Ukuran foto avatar melebihi batas maksimal 2 MB.', 422);
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file($file['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            if (!isset($allowed[$mime])) {
                tp_json_error('Format avatar tidak didukung. Gunakan JPG, PNG, atau WEBP.', 422);
            }

            $ext = $allowed[$mime];
            $targetDir = TEKNOPLAN_ROOT . '/uploads/avatars';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            $fileName = $user['id'] . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $destPath = $targetDir . '/' . $fileName;
            if (!move_uploaded_file($file['tmp_name'], $destPath)) {
                tp_json_error('Gagal menyimpan berkas avatar di server.', 500);
            }

            // Hapus avatar lama jika ada
            if (!empty($user['avatar_url']) && str_starts_with((string) $user['avatar_url'], 'uploads/avatars/')) {
                $oldFile = TEKNOPLAN_ROOT . '/' . $user['avatar_url'];
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }

            $relPath = 'uploads/avatars/' . $fileName;
            tp_db()->prepare('UPDATE teknoplan_users SET avatar_url = ? WHERE id = ?')->execute([$relPath, $user['id']]);

            tp_json_ok(['avatar_url' => $relPath]);

        default:
            tp_json_error('Aksi autentikasi tidak dikenal.', 404);
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    tp_json_error('Kesalahan server: ' . $e->getMessage(), 500);
}
