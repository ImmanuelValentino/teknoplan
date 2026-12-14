<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

/**
 * Middleware Keamanan, Sesi, CSRF, RBAC, Fractional Indexing & Automation Engine
 */

function tp_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => APP_BASE_PATH !== '' ? APP_BASE_PATH : '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('TEKNOPLAN_SID');
    session_start();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function tp_csrf_token(): string
{
    tp_start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function tp_verify_csrf(): void
{
    tp_start_session();
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if ($headerToken === '' && isset($_POST['_csrf'])) {
        $headerToken = (string) $_POST['_csrf'];
    }
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    if ($sessionToken === '' || $headerToken === '' || !hash_equals($sessionToken, $headerToken)) {
        tp_json_error('Token CSRF tidak valid atau sesi telah kedaluwarsa. Muat ulang halaman.', 403);
    }
}

function tp_json_ok($data = null, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function tp_json_error(string $message, int $status = 400, array $extra = []): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $payload = array_merge(['ok' => false, 'error' => $message], $extra);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function tp_read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST ?: [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return $_POST ?: [];
    }
    return $decoded;
}

function tp_sanitize(?string $str): string
{
    return htmlspecialchars((string) $str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function tp_url(string $path = ''): string
{
    $clean = '/' . ltrim($path, '/');
    if ($clean === '/') {
        return APP_BASE_PATH !== '' ? APP_BASE_PATH . '/' : '/';
    }
    return APP_BASE_PATH . $clean;
}

function tp_slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? substr($text, 0, 100) : 'item';
}

function tp_unique_slug(PDO $pdo, string $table, string $baseText): string
{
    $base = tp_slugify($baseText);
    $slug = $base;
    $suffix = substr(bin2hex(random_bytes(3)), 0, 6);
    $stmt = $pdo->prepare("SELECT id FROM {$table} WHERE slug = ? LIMIT 1");
    $stmt->execute([$slug]);
    if (!$stmt->fetch()) {
        return $slug;
    }
    return $base . '-' . $suffix;
}

function tp_uuid_v4(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function tp_current_user(): ?array
{
    tp_start_session();
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cached = null;
    static $cachedId = null;
    $uid = (int) $_SESSION['user_id'];
    if ($cached !== null && $cachedId === $uid) {
        return $cached;
    }
    $pdo = tp_db();
    $stmt = $pdo->prepare('SELECT id, username, email, full_name, avatar_url, avatar_color, created_at FROM teknoplan_users WHERE id = ? LIMIT 1');
    $stmt->execute([$uid]);
    $user = $stmt->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }
    $user['id'] = (int) $user['id'];
    $cached = $user;
    $cachedId = $uid;
    return $user;
}

function tp_require_auth(bool $isApi = true): array
{
    $user = tp_current_user();
    if ($user === null) {
        if ($isApi) {
            tp_json_error('Sesi tidak aktif. Silakan masuk terlebih dahulu.', 401);
        }
        header('Location: ' . tp_url('/login'));
        exit;
    }
    return $user;
}

function tp_get_workspace_role(int $workspaceId, int $userId): ?string
{
    $pdo = tp_db();
    $stmt = $pdo->prepare('SELECT role FROM teknoplan_workspace_members WHERE workspace_id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$workspaceId, $userId]);
    $row = $stmt->fetch();
    return $row ? (string) $row['role'] : null;
}

function tp_require_workspace_role(int $workspaceId, int $userId, array $allowedRoles = ['admin', 'member']): string
{
    $role = tp_get_workspace_role($workspaceId, $userId);
    if ($role === null || !in_array($role, $allowedRoles, true)) {
        tp_json_error('Anda tidak memiliki izin untuk tindakan ini pada Workspace terkait.', 403);
    }
    return $role;
}

/**
 * Mengembalikan peran efektif pengguna pada sebuah Board:
 * 'admin', 'member', 'observer', 'public_viewer', atau null (tidak berhak).
 */
function tp_get_board_role(int $boardId, ?int $userId): ?string
{
    $pdo = tp_db();
    $stmt = $pdo->prepare('SELECT id, workspace_id, visibility FROM teknoplan_boards WHERE id = ? LIMIT 1');
    $stmt->execute([$boardId]);
    $board = $stmt->fetch();
    if (!$board) {
        return null;
    }

    if ($userId !== null) {
        $mStmt = $pdo->prepare('SELECT role FROM teknoplan_board_members WHERE board_id = ? AND user_id = ? LIMIT 1');
        $mStmt->execute([$boardId, $userId]);
        $member = $mStmt->fetch();
        if ($member) {
            return (string) $member['role'];
        }
        if ($board['visibility'] === 'workspace') {
            $wsRole = tp_get_workspace_role((int) $board['workspace_id'], $userId);
            if ($wsRole !== null) {
                return $wsRole === 'admin' ? 'admin' : 'member';
            }
        }
    }

    if ($board['visibility'] === 'public') {
        return $userId !== null ? 'observer' : 'public_viewer';
    }

    return null;
}

function tp_require_board_role(int $boardId, ?int $userId, array $allowedRoles = ['admin', 'member']): string
{
    $role = tp_get_board_role($boardId, $userId);
    if ($role === null || !in_array($role, $allowedRoles, true)) {
        $msg = $role === 'observer'
            ? 'Peran Observer hanya diperbolehkan membaca dan mengirim komentar.'
            : 'Anda tidak memiliki izin akses pada papan ini.';
        tp_json_error($msg, 403);
    }
    return $role;
}

function tp_log_activity(int $boardId, ?int $cardId, int $userId, string $content): void
{
    $pdo = tp_db();
    $stmt = $pdo->prepare(
        'INSERT INTO teknoplan_comments_activities (board_id, card_id, user_id, entry_type, content, created_at) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$boardId, $cardId, $userId, 'activity', $content, tp_now()]);
}

function tp_create_notification(int $userId, int $actorId, ?int $boardId, ?int $cardId, string $type, string $message): void
{
    if ($userId === $actorId) {
        return;
    }
    $pdo = tp_db();
    $stmt = $pdo->prepare(
        'INSERT INTO teknoplan_notifications (user_id, actor_id, board_id, card_id, notif_type, message, is_read, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, ?)'
    );
    $stmt->execute([$userId, $actorId, $boardId, $cardId, $type, mb_substr($message, 0, 250), tp_now()]);
}

function tp_notify_watchers(int $cardId, int $actorId, int $boardId, string $type, string $message, array $excludeUserIds = []): void
{
    $pdo = tp_db();
    $stmt = $pdo->prepare('SELECT user_id FROM teknoplan_card_watchers WHERE card_id = ?');
    $stmt->execute([$cardId]);
    $watchers = $stmt->fetchAll();
    $exclude = array_map('intval', $excludeUserIds);
    $exclude[] = $actorId;
    foreach ($watchers as $w) {
        $uid = (int) $w['user_id'];
        if (!in_array($uid, $exclude, true)) {
            tp_create_notification($uid, $actorId, $boardId, $cardId, $type, $message);
        }
    }
}

/**
 * Normalisasi ulang posisi Fractional Indexing saat celah desimal < 0.0001
 */
function tp_rebalance_lists(PDO $pdo, int $boardId): void
{
    $stmt = $pdo->prepare('SELECT id FROM teknoplan_lists WHERE board_id = ? ORDER BY position ASC, id ASC');
    $stmt->execute([$boardId]);
    $rows = $stmt->fetchAll();
    $upd = $pdo->prepare('UPDATE teknoplan_lists SET position = ? WHERE id = ?');
    $pos = 1000.0;
    foreach ($rows as $row) {
        $upd->execute([$pos, (int) $row['id']]);
        $pos += 1000.0;
    }
}

function tp_rebalance_cards(PDO $pdo, int $listId): void
{
    $stmt = $pdo->prepare('SELECT id FROM teknoplan_cards WHERE list_id = ? ORDER BY position ASC, id ASC');
    $stmt->execute([$listId]);
    $rows = $stmt->fetchAll();
    $upd = $pdo->prepare('UPDATE teknoplan_cards SET position = ? WHERE id = ?');
    $pos = 1000.0;
    foreach ($rows as $row) {
        $upd->execute([$pos, (int) $row['id']]);
        $pos += 1000.0;
    }
}

/**
 * Automation Rule Engine (SDD 5.2.4.1)
 * Mengevaluasi aturan aktif pada papan dan mengeksekusi aksi otomatis.
 */
function tp_run_automations(int $boardId, string $triggerType, int $cardId, array $context = [], ?int $actorId = null, int $depth = 0): array
{
    if ($depth > 2) {
        return [];
    }
    $pdo = tp_db();
    $stmt = $pdo->prepare('SELECT * FROM teknoplan_automation_rules WHERE board_id = ? AND trigger_type = ? AND is_active = 1');
    $stmt->execute([$boardId, $triggerType]);
    $rules = $stmt->fetchAll();
    $executed = [];

    foreach ($rules as $rule) {
        $tCfg = json_decode((string) $rule['trigger_config_json'], true) ?: [];
        $aCfg = json_decode((string) $rule['action_config_json'], true) ?: [];

        $matched = false;
        if ($triggerType === 'card_moved_to_list') {
            $targetListId = (int) ($tCfg['list_id'] ?? 0);
            if ($targetListId > 0 && $targetListId === (int) ($context['list_id'] ?? 0)) {
                $matched = true;
            }
        } elseif ($triggerType === 'card_created') {
            $targetListId = (int) ($tCfg['list_id'] ?? 0);
            if ($targetListId === 0 || $targetListId === (int) ($context['list_id'] ?? 0)) {
                $matched = true;
            }
        } elseif ($triggerType === 'checklist_completed') {
            $matched = true;
        }

        if (!$matched) {
            continue;
        }

        $actionType = (string) $rule['action_type'];
        if ($actionType === 'mark_due_complete') {
            $completed = isset($aCfg['is_completed']) ? (tp_to_bool($aCfg['is_completed']) ? 1 : 0) : 1;
            $pdo->prepare('UPDATE teknoplan_cards SET is_completed = ?, updated_at = ? WHERE id = ?')
                ->execute([$completed, tp_now(), $cardId]);
            if ($actorId) {
                tp_log_activity($boardId, $cardId, $actorId, 'Otomasi "' . $rule['name'] . '" menandai tenggat kartu selesai');
            }
            $executed[] = $rule['name'];
        } elseif ($actionType === 'add_label') {
            $labelId = (int) ($aCfg['label_id'] ?? 0);
            if ($labelId > 0) {
                $chk = $pdo->prepare('SELECT 1 FROM teknoplan_card_labels WHERE card_id = ? AND label_id = ?');
                $chk->execute([$cardId, $labelId]);
                if (!$chk->fetch()) {
                    $pdo->prepare('INSERT INTO teknoplan_card_labels (card_id, label_id) VALUES (?, ?)')->execute([$cardId, $labelId]);
                    if ($actorId) {
                        tp_log_activity($boardId, $cardId, $actorId, 'Otomasi "' . $rule['name'] . '" menambahkan label');
                    }
                    $executed[] = $rule['name'];
                }
            }
        } elseif ($actionType === 'assign_member') {
            $uid = (int) ($aCfg['user_id'] ?? 0);
            if ($uid > 0) {
                $chk = $pdo->prepare('SELECT 1 FROM teknoplan_card_members WHERE card_id = ? AND user_id = ?');
                $chk->execute([$cardId, $uid]);
                if (!$chk->fetch()) {
                    $pdo->prepare('INSERT INTO teknoplan_card_members (card_id, user_id, assigned_at) VALUES (?, ?, ?)')
                        ->execute([$cardId, $uid, tp_now()]);
                    if ($actorId) {
                        tp_log_activity($boardId, $cardId, $actorId, 'Otomasi "' . $rule['name'] . '" menugaskan anggota');
                        tp_create_notification($uid, $actorId, $boardId, $cardId, 'assigned', 'Otomasi menugaskan Anda pada sebuah kartu.');
                    }
                    $executed[] = $rule['name'];
                }
            }
        } elseif ($actionType === 'move_to_list') {
            $destListId = (int) ($aCfg['list_id'] ?? 0);
            if ($destListId > 0 && $destListId !== (int) ($context['list_id'] ?? 0)) {
                $maxPos = (float) ($pdo->query("SELECT COALESCE(MAX(position), 0) FROM teknoplan_cards WHERE list_id = {$destListId}")->fetchColumn() ?: 0);
                $pdo->prepare('UPDATE teknoplan_cards SET list_id = ?, position = ?, updated_at = ? WHERE id = ?')
                    ->execute([$destListId, $maxPos + 1000.0, tp_now(), $cardId]);
                if ($actorId) {
                    tp_log_activity($boardId, $cardId, $actorId, 'Otomasi "' . $rule['name'] . '" memindahkan kartu');
                }
                $executed[] = $rule['name'];
            }
        }
    }

    return $executed;
}

/**
 * Menyemai 8 label warna default (Design.md) pada papan baru
 */
function tp_seed_board_labels(PDO $pdo, int $boardId): void
{
    $stmt = $pdo->prepare('INSERT INTO teknoplan_board_labels (board_id, name, color_hex, pattern_type) VALUES (?, ?, ?, ?)');
    foreach (TEKNOPLAN_DEFAULT_LABELS as $lbl) {
        $stmt->execute([$boardId, $lbl['name'], $lbl['color_hex'], $lbl['pattern_type']]);
    }
}
