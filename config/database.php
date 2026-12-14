<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Lapisan Abstraksi Shared Database Teknoplan (config/database.php)
 * Mendukung PDO pgsql (Supabase / PostgreSQL shared `games`), PDO mysql,
 * fallback PDO sqlite untuk pengujian mandiri, serta helper PostgREST cURL.
 */

class TeknoplanDatabase
{
    private static ?PDO $pdo = null;
    private static string $activeDriver = 'sqlite';

    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $driver = DB_DRIVER;
        if ($driver === 'auto') {
            if (DB_HOST !== '' && DB_USER !== '') {
                $driver = in_array('pgsql', PDO::getAvailableDrivers(), true) ? 'pgsql' : 'mysql';
            } else {
                $driver = 'sqlite';
            }
        }

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        if ($driver === 'pgsql') {
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
                DB_HOST,
                DB_PORT ?: '5432',
                DB_NAME,
                DB_SSLMODE ?: 'require'
            );
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            self::$activeDriver = 'pgsql';
        } elseif ($driver === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                DB_HOST,
                DB_PORT ?: '3306',
                DB_NAME
            );
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            self::$activeDriver = 'mysql';
        } else {
            $dir = dirname(DB_SQLITE_PATH);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            self::$pdo = new PDO('sqlite:' . DB_SQLITE_PATH, null, null, $options);
            self::$pdo->exec('PRAGMA foreign_keys = ON;');
            self::$pdo->exec('PRAGMA journal_mode = WAL;');
            self::$activeDriver = 'sqlite';
            self::ensureSqliteSchema(self::$pdo);
        }

        return self::$pdo;
    }

    public static function driver(): string
    {
        if (self::$pdo === null) {
            self::connection();
        }
        return self::$activeDriver;
    }

    public static function lastInsertId(PDO $pdo, string $table = ''): int
    {
        if (self::$activeDriver === 'pgsql' && $table !== '') {
            return (int) $pdo->lastInsertId($table . '_id_seq');
        }
        return (int) $pdo->lastInsertId();
    }

    /**
     * Helper opsional untuk mengakses Supabase PostgREST melalui cURL
     * apabila firewall VPS memblokir port PostgreSQL secara langsung.
     */
    public static function supabaseRest(string $method, string $table, array $query = [], ?array $body = null): array
    {
        if (SUPABASE_URL === '' || SUPABASE_SERVICE_KEY === '') {
            return ['ok' => false, 'error' => 'Konfigurasi Supabase REST belum diisi.'];
        }
        $url = rtrim(SUPABASE_URL, '/') . '/rest/v1/' . ltrim($table, '/');
        if ($query) {
            $url .= '?' . http_build_query($query);
        }
        $ch = curl_init($url);
        $headers = [
            'apikey: ' . SUPABASE_SERVICE_KEY,
            'Authorization: Bearer ' . SUPABASE_SERVICE_KEY,
            'Content-Type: application/json',
            'Prefer: return=representation',
        ];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 15,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return ['ok' => false, 'error' => 'Gagal menghubungi Supabase REST: ' . $err];
        }
        $decoded = json_decode($response, true);
        return [
            'ok' => $status >= 200 && $status < 300,
            'status' => $status,
            'data' => $decoded,
        ];
    }

    private static function ensureSqliteSchema(PDO $pdo): void
    {
        $check = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='teknoplan_notifications'")->fetch();
        if ($check) {
            return;
        }

        $sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS teknoplan_users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    avatar_url VARCHAR(255) NULL,
    avatar_color VARCHAR(16) NOT NULL DEFAULT '#ce7c8a',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS teknoplan_workspaces (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    owner_id INTEGER NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL UNIQUE,
    description TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_tp_workspaces_owner ON teknoplan_workspaces(owner_id);

CREATE TABLE IF NOT EXISTS teknoplan_workspace_members (
    workspace_id INTEGER NOT NULL REFERENCES teknoplan_workspaces(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    role VARCHAR(20) NOT NULL DEFAULT 'member',
    joined_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (workspace_id, user_id)
);
CREATE INDEX IF NOT EXISTS idx_tp_ws_members_user ON teknoplan_workspace_members(user_id);

CREATE TABLE IF NOT EXISTS teknoplan_boards (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    workspace_id INTEGER NOT NULL REFERENCES teknoplan_workspaces(id) ON DELETE CASCADE,
    created_by INTEGER NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    title VARCHAR(160) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description TEXT NULL,
    visibility VARCHAR(20) NOT NULL DEFAULT 'workspace',
    bg_type VARCHAR(20) NOT NULL DEFAULT 'gradient',
    bg_value VARCHAR(255) NOT NULL DEFAULT 'rose-slate',
    is_template INTEGER NOT NULL DEFAULT 0,
    is_closed INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_tp_boards_workspace ON teknoplan_boards(workspace_id);

CREATE TABLE IF NOT EXISTS teknoplan_board_members (
    board_id INTEGER NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    role VARCHAR(20) NOT NULL DEFAULT 'member',
    is_starred INTEGER NOT NULL DEFAULT 0,
    last_viewed_at TEXT NULL,
    PRIMARY KEY (board_id, user_id)
);
CREATE INDEX IF NOT EXISTS idx_tp_board_members_user ON teknoplan_board_members(user_id);

CREATE TABLE IF NOT EXISTS teknoplan_lists (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    board_id INTEGER NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    title VARCHAR(140) NOT NULL,
    position REAL NOT NULL DEFAULT 1000.0,
    is_archived INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_tp_lists_board_pos ON teknoplan_lists(board_id, position);

CREATE TABLE IF NOT EXISTS teknoplan_cards (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    board_id INTEGER NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    list_id INTEGER NOT NULL REFERENCES teknoplan_lists(id) ON DELETE CASCADE,
    created_by INTEGER NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    position REAL NOT NULL DEFAULT 1000.0,
    cover_type VARCHAR(20) NULL,
    cover_value VARCHAR(255) NULL,
    cover_size VARCHAR(10) NOT NULL DEFAULT 'header',
    start_date TEXT NULL,
    due_date TEXT NULL,
    is_completed INTEGER NOT NULL DEFAULT 0,
    is_template INTEGER NOT NULL DEFAULT 0,
    is_archived INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_tp_cards_board ON teknoplan_cards(board_id);
CREATE INDEX IF NOT EXISTS idx_tp_cards_list_pos ON teknoplan_cards(list_id, position);
CREATE INDEX IF NOT EXISTS idx_tp_cards_due_date ON teknoplan_cards(due_date);

CREATE TABLE IF NOT EXISTS teknoplan_board_labels (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    board_id INTEGER NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    name VARCHAR(60) NOT NULL DEFAULT '',
    color_hex VARCHAR(16) NOT NULL,
    pattern_type VARCHAR(20) NULL
);
CREATE INDEX IF NOT EXISTS idx_tp_board_labels_board ON teknoplan_board_labels(board_id);

CREATE TABLE IF NOT EXISTS teknoplan_card_labels (
    card_id INTEGER NOT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    label_id INTEGER NOT NULL REFERENCES teknoplan_board_labels(id) ON DELETE CASCADE,
    PRIMARY KEY (card_id, label_id)
);

CREATE TABLE IF NOT EXISTS teknoplan_card_members (
    card_id INTEGER NOT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    assigned_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (card_id, user_id)
);

CREATE TABLE IF NOT EXISTS teknoplan_card_watchers (
    card_id INTEGER NOT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    PRIMARY KEY (card_id, user_id)
);

CREATE TABLE IF NOT EXISTS teknoplan_checklists (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    card_id INTEGER NOT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    title VARCHAR(120) NOT NULL,
    position REAL NOT NULL DEFAULT 1000.0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_tp_checklists_card ON teknoplan_checklists(card_id);

CREATE TABLE IF NOT EXISTS teknoplan_checklist_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    checklist_id INTEGER NOT NULL REFERENCES teknoplan_checklists(id) ON DELETE CASCADE,
    content VARCHAR(255) NOT NULL,
    is_checked INTEGER NOT NULL DEFAULT 0,
    position REAL NOT NULL DEFAULT 1000.0,
    due_date TEXT NULL,
    assigned_user_id INTEGER NULL REFERENCES teknoplan_users(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_tp_checklist_items_cl ON teknoplan_checklist_items(checklist_id, position);

CREATE TABLE IF NOT EXISTS teknoplan_attachments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    card_id INTEGER NOT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    uploaded_by INTEGER NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    type VARCHAR(16) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path_or_url TEXT NOT NULL,
    mime_type VARCHAR(100) NULL,
    file_size_bytes INTEGER NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_tp_attachments_card ON teknoplan_attachments(card_id);

CREATE TABLE IF NOT EXISTS teknoplan_comments_activities (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    board_id INTEGER NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    card_id INTEGER NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    entry_type VARCHAR(20) NOT NULL,
    content TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NULL
);
CREATE INDEX IF NOT EXISTS idx_tp_comments_board ON teknoplan_comments_activities(board_id, created_at);
CREATE INDEX IF NOT EXISTS idx_tp_comments_card ON teknoplan_comments_activities(card_id, created_at);

CREATE TABLE IF NOT EXISTS teknoplan_custom_fields (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    board_id INTEGER NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    name VARCHAR(80) NOT NULL,
    field_type VARCHAR(20) NOT NULL,
    options_json TEXT NULL,
    position REAL NOT NULL DEFAULT 1000.0
);
CREATE INDEX IF NOT EXISTS idx_tp_custom_fields_board ON teknoplan_custom_fields(board_id, position);

CREATE TABLE IF NOT EXISTS teknoplan_custom_field_values (
    card_id INTEGER NOT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    field_id INTEGER NOT NULL REFERENCES teknoplan_custom_fields(id) ON DELETE CASCADE,
    value_text TEXT NULL,
    PRIMARY KEY (card_id, field_id)
);

CREATE TABLE IF NOT EXISTS teknoplan_automation_rules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    board_id INTEGER NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    name VARCHAR(120) NOT NULL,
    trigger_type VARCHAR(40) NOT NULL,
    trigger_config_json TEXT NOT NULL,
    action_type VARCHAR(40) NOT NULL,
    action_config_json TEXT NOT NULL,
    is_active INTEGER NOT NULL DEFAULT 1
);
CREATE INDEX IF NOT EXISTS idx_tp_automation_board ON teknoplan_automation_rules(board_id, is_active);

CREATE TABLE IF NOT EXISTS teknoplan_notifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    actor_id INTEGER NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    board_id INTEGER NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    card_id INTEGER NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    notif_type VARCHAR(30) NOT NULL,
    message VARCHAR(255) NOT NULL,
    is_read INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_tp_notifications_user ON teknoplan_notifications(user_id, is_read, created_at);
SQL;

        $pdo->exec($sql);
    }
}

function tp_db(): PDO
{
    return TeknoplanDatabase::connection();
}

function tp_db_last_id(PDO $pdo, string $table = ''): int
{
    return TeknoplanDatabase::lastInsertId($pdo, $table);
}

function tp_now(): string
{
    return gmdate('Y-m-d H:i:s');
}

function tp_bool_param(bool $val): int
{
    return $val ? 1 : 0;
}

function tp_to_bool($val): bool
{
    if (is_bool($val)) {
        return $val;
    }
    return in_array(strtolower((string) $val), ['1', 't', 'true', 'yes'], true);
}
