<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/security.php';

$user = tp_require_auth(true);
$action = (string) ($_GET['action'] ?? 'list_notifications');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = tp_db();

try {
    switch ($action) {
        case 'global_search':
            $q = trim((string) ($_GET['q'] ?? ''));
            if (mb_strlen($q) < 2) {
                tp_json_ok(['boards' => [], 'cards' => []]);
            }
            $like = '%' . strtolower($q) . '%';

            // Cari board yang dapat diakses user
            $bStmt = $pdo->prepare(
                "SELECT DISTINCT b.id, b.title, b.slug, b.bg_type, b.bg_value, w.name AS workspace_name
                 FROM teknoplan_boards b
                 INNER JOIN teknoplan_workspaces w ON w.id = b.workspace_id
                 LEFT JOIN teknoplan_board_members bm ON bm.board_id = b.id AND bm.user_id = ?
                 LEFT JOIN teknoplan_workspace_members wm ON wm.workspace_id = b.workspace_id AND wm.user_id = ?
                 WHERE b.is_closed = 0
                   AND (bm.user_id IS NOT NULL OR (b.visibility = 'workspace' AND wm.user_id IS NOT NULL))
                   AND LOWER(b.title) LIKE ?
                 LIMIT 10"
            );
            $bStmt->execute([$user['id'], $user['id'], $like]);
            $boards = $bStmt->fetchAll();

            // Cari kartu di seluruh board yang dapat diakses user
            $cStmt = $pdo->prepare(
                "SELECT DISTINCT c.id, c.title, c.board_id, c.due_date, c.is_completed,
                        b.title AS board_title, b.slug AS board_slug, l.title AS list_title
                 FROM teknoplan_cards c
                 INNER JOIN teknoplan_boards b ON b.id = c.board_id
                 INNER JOIN teknoplan_lists l ON l.id = c.list_id
                 LEFT JOIN teknoplan_board_members bm ON bm.board_id = b.id AND bm.user_id = ?
                 LEFT JOIN teknoplan_workspace_members wm ON wm.workspace_id = b.workspace_id AND wm.user_id = ?
                 WHERE c.is_archived = 0 AND b.is_closed = 0
                   AND (bm.user_id IS NOT NULL OR (b.visibility = 'workspace' AND wm.user_id IS NOT NULL))
                   AND (LOWER(c.title) LIKE ? OR LOWER(COALESCE(c.description, '')) LIKE ?)
                 ORDER BY c.updated_at DESC
                 LIMIT 20"
            );
            $cStmt->execute([$user['id'], $user['id'], $like, $like]);
            $cards = $cStmt->fetchAll();

            tp_json_ok(['boards' => $boards, 'cards' => $cards]);

        case 'list_notifications':
            $stmt = $pdo->prepare(
                'SELECT n.id, n.board_id, n.card_id, n.notif_type, n.message, n.is_read, n.created_at,
                        u.username AS actor_username, u.full_name AS actor_name, u.avatar_color AS actor_color,
                        b.slug AS board_slug
                 FROM teknoplan_notifications n
                 INNER JOIN teknoplan_users u ON u.id = n.actor_id
                 LEFT JOIN teknoplan_boards b ON b.id = n.board_id
                 WHERE n.user_id = ?
                 ORDER BY n.created_at DESC, n.id DESC
                 LIMIT 30'
            );
            $stmt->execute([$user['id']]);
            $items = $stmt->fetchAll();
            $unread = 0;
            foreach ($items as &$it) {
                $it['id'] = (int) $it['id'];
                $it['is_read'] = tp_to_bool($it['is_read']);
                if (!$it['is_read']) {
                    $unread++;
                }
            }
            unset($it);
            tp_json_ok(['notifications' => $items, 'unread_count' => $unread]);

        case 'mark_read':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $notifId = (int) ($body['notification_id'] ?? 0);
            $pdo->prepare('UPDATE teknoplan_notifications SET is_read = 1 WHERE id = ? AND user_id = ?')
                ->execute([$notifId, $user['id']]);
            tp_json_ok(['marked' => true]);

        case 'mark_all_read':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $pdo->prepare('UPDATE teknoplan_notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0')
                ->execute([$user['id']]);
            tp_json_ok(['marked_all' => true]);

        default:
            tp_json_error('Aksi pencarian/notifikasi tidak dikenal.', 404);
    }
} catch (Throwable $e) {
    tp_json_error('Kesalahan server: ' . $e->getMessage(), 500);
}
