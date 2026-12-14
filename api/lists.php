<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/security.php';

$user = tp_require_auth(true);
$action = (string) ($_GET['action'] ?? '');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = tp_db();

if ($method !== 'POST') {
    tp_json_error('Metode tidak diizinkan.', 405);
}
tp_verify_csrf();
$body = tp_read_json_body();

try {
    switch ($action) {
        case 'create':
            $boardId = (int) ($body['board_id'] ?? 0);
            $title = trim((string) ($body['title'] ?? ''));
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);
            if ($title === '' || mb_strlen($title) > 140) {
                tp_json_error('Judul List harus 1 hingga 140 karakter.', 422);
            }
            $maxPos = (float) ($pdo->query("SELECT COALESCE(MAX(position), 0) FROM teknoplan_lists WHERE board_id = {$boardId}")->fetchColumn() ?: 0);
            $pos = $maxPos + 1000.0;
            $now = tp_now();
            $pdo->prepare('INSERT INTO teknoplan_lists (board_id, title, position, is_archived, created_at) VALUES (?, ?, ?, 0, ?)')
                ->execute([$boardId, $title, $pos, $now]);
            $listId = tp_db_last_id($pdo, 'teknoplan_lists');
            tp_log_activity($boardId, null, $user['id'], 'menambahkan kolom "' . $title . '"');
            tp_json_ok([
                'list' => [
                    'id' => $listId,
                    'board_id' => $boardId,
                    'title' => $title,
                    'position' => $pos,
                    'is_archived' => false,
                ],
            ], 201);

        case 'rename':
            $listId = (int) ($body['list_id'] ?? 0);
            $title = trim((string) ($body['title'] ?? ''));
            $lStmt = $pdo->prepare('SELECT board_id FROM teknoplan_lists WHERE id = ?');
            $lStmt->execute([$listId]);
            $list = $lStmt->fetch();
            if (!$list) {
                tp_json_error('List tidak ditemukan.', 404);
            }
            $boardId = (int) $list['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);
            if ($title === '' || mb_strlen($title) > 140) {
                tp_json_error('Judul List tidak valid.', 422);
            }
            $pdo->prepare('UPDATE teknoplan_lists SET title = ? WHERE id = ?')->execute([$title, $listId]);
            tp_json_ok(['id' => $listId, 'title' => $title]);

        case 'move':
            $listId = (int) ($body['list_id'] ?? 0);
            $prevPos = isset($body['prev_pos']) && $body['prev_pos'] !== null ? (float) $body['prev_pos'] : null;
            $nextPos = isset($body['next_pos']) && $body['next_pos'] !== null ? (float) $body['next_pos'] : null;

            $lStmt = $pdo->prepare('SELECT board_id FROM teknoplan_lists WHERE id = ?');
            $lStmt->execute([$listId]);
            $list = $lStmt->fetch();
            if (!$list) {
                tp_json_error('List tidak ditemukan.', 404);
            }
            $boardId = (int) $list['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);

            if ($prevPos !== null && $nextPos !== null) {
                $newPos = ($prevPos + $nextPos) / 2.0;
            } elseif ($prevPos !== null) {
                $newPos = $prevPos + 1000.0;
            } elseif ($nextPos !== null) {
                $newPos = $nextPos / 2.0;
            } else {
                $newPos = (float) ($body['new_position'] ?? 1000.0);
            }

            $needsRebalance = ($prevPos !== null && $nextPos !== null && abs($nextPos - $prevPos) < 0.0001) || $newPos < 0.0001;
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE teknoplan_lists SET position = ? WHERE id = ?')->execute([$newPos, $listId]);
            if ($needsRebalance) {
                tp_rebalance_lists($pdo, $boardId);
                $newPos = (float) $pdo->query("SELECT position FROM teknoplan_lists WHERE id = {$listId}")->fetchColumn();
            }
            $pdo->commit();
            tp_json_ok(['id' => $listId, 'position' => $newPos, 'rebalanced' => $needsRebalance]);

        case 'copy':
            $listId = (int) ($body['list_id'] ?? 0);
            $newTitle = trim((string) ($body['title'] ?? ''));
            $lStmt = $pdo->prepare('SELECT * FROM teknoplan_lists WHERE id = ?');
            $lStmt->execute([$listId]);
            $src = $lStmt->fetch();
            if (!$src) {
                tp_json_error('List tidak ditemukan.', 404);
            }
            $boardId = (int) $src['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);
            if ($newTitle === '') {
                $newTitle = $src['title'] . ' (Salinan)';
            }

            $maxPos = (float) ($pdo->query("SELECT COALESCE(MAX(position), 0) FROM teknoplan_lists WHERE board_id = {$boardId}")->fetchColumn() ?: 0);
            $now = tp_now();

            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO teknoplan_lists (board_id, title, position, is_archived, created_at) VALUES (?, ?, ?, 0, ?)')
                ->execute([$boardId, $newTitle, $maxPos + 1000.0, $now]);
            $newListId = tp_db_last_id($pdo, 'teknoplan_lists');

            $cardsStmt = $pdo->prepare('SELECT * FROM teknoplan_cards WHERE list_id = ? AND is_archived = 0 ORDER BY position ASC');
            $cardsStmt->execute([$listId]);
            $copiedCards = [];
            foreach ($cardsStmt->fetchAll() as $c) {
                $pdo->prepare(
                    'INSERT INTO teknoplan_cards (board_id, list_id, created_by, title, description, position, cover_type, cover_value, cover_size, start_date, due_date, is_completed, is_template, is_archived, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)'
                )->execute([
                    $boardId, $newListId, $user['id'], $c['title'], $c['description'], (float) $c['position'],
                    $c['cover_type'], $c['cover_value'], $c['cover_size'], $c['start_date'], $c['due_date'],
                    tp_bool_param(tp_to_bool($c['is_completed'])), tp_bool_param(tp_to_bool($c['is_template'])), $now, $now
                ]);
                $copiedCards[] = tp_db_last_id($pdo, 'teknoplan_cards');
            }
            tp_log_activity($boardId, null, $user['id'], 'menyalin kolom "' . $src['title'] . '" menjadi "' . $newTitle . '"');
            $pdo->commit();
            tp_json_ok(['list_id' => $newListId, 'copied_cards' => count($copiedCards)], 201);

        case 'sort_cards':
            $listId = (int) ($body['list_id'] ?? 0);
            $sortBy = (string) ($body['sort_by'] ?? 'due_date');
            $lStmt = $pdo->prepare('SELECT board_id FROM teknoplan_lists WHERE id = ?');
            $lStmt->execute([$listId]);
            $list = $lStmt->fetch();
            if (!$list) {
                tp_json_error('List tidak ditemukan.', 404);
            }
            tp_require_board_role((int) $list['board_id'], $user['id'], ['admin', 'member']);

            $orderSql = match ($sortBy) {
                'title_asc'  => 'LOWER(title) ASC, id ASC',
                'newest'     => 'created_at DESC, id DESC',
                'oldest'     => 'created_at ASC, id ASC',
                default      => 'CASE WHEN due_date IS NULL THEN 1 ELSE 0 END ASC, due_date ASC, id ASC',
            };
            $rows = $pdo->query("SELECT id FROM teknoplan_cards WHERE list_id = {$listId} AND is_archived = 0 ORDER BY {$orderSql}")->fetchAll();
            $pdo->beginTransaction();
            $upd = $pdo->prepare('UPDATE teknoplan_cards SET position = ? WHERE id = ?');
            $pos = 1000.0;
            foreach ($rows as $r) {
                $upd->execute([$pos, (int) $r['id']]);
                $pos += 1000.0;
            }
            $pdo->commit();
            tp_json_ok(['sorted' => true]);

        case 'move_all_cards':
            $sourceListId = (int) ($body['list_id'] ?? 0);
            $targetListId = (int) ($body['target_list_id'] ?? 0);
            $sStmt = $pdo->prepare('SELECT board_id FROM teknoplan_lists WHERE id = ?');
            $sStmt->execute([$sourceListId]);
            $src = $sStmt->fetch();
            if (!$src || $sourceListId === $targetListId) {
                tp_json_error('List sumber atau tujuan tidak valid.', 422);
            }
            $boardId = (int) $src['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);

            $tStmt = $pdo->prepare('SELECT id FROM teknoplan_lists WHERE id = ? AND board_id = ?');
            $tStmt->execute([$targetListId, $boardId]);
            if (!$tStmt->fetch()) {
                tp_json_error('List tujuan tidak ditemukan di papan ini.', 404);
            }

            $maxPos = (float) ($pdo->query("SELECT COALESCE(MAX(position), 0) FROM teknoplan_cards WHERE list_id = {$targetListId}")->fetchColumn() ?: 0);
            $cards = $pdo->query("SELECT id FROM teknoplan_cards WHERE list_id = {$sourceListId} AND is_archived = 0 ORDER BY position ASC")->fetchAll();
            $pdo->beginTransaction();
            $upd = $pdo->prepare('UPDATE teknoplan_cards SET list_id = ?, position = ?, updated_at = ? WHERE id = ?');
            $pos = $maxPos + 1000.0;
            foreach ($cards as $c) {
                $upd->execute([$targetListId, $pos, tp_now(), (int) $c['id']]);
                $pos += 1000.0;
            }
            $pdo->commit();
            tp_json_ok(['moved_count' => count($cards)]);

        case 'archive':
        case 'restore':
            $listId = (int) ($body['list_id'] ?? 0);
            $lStmt = $pdo->prepare('SELECT board_id, title FROM teknoplan_lists WHERE id = ?');
            $lStmt->execute([$listId]);
            $list = $lStmt->fetch();
            if (!$list) {
                tp_json_error('List tidak ditemukan.', 404);
            }
            $boardId = (int) $list['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);
            $archived = $action === 'archive' ? 1 : 0;
            $pdo->prepare('UPDATE teknoplan_lists SET is_archived = ? WHERE id = ?')->execute([$archived, $listId]);
            tp_log_activity($boardId, null, $user['id'], ($archived ? 'mengarsipkan' : 'memulihkan') . ' kolom "' . $list['title'] . '"');
            tp_json_ok(['id' => $listId, 'is_archived' => (bool) $archived]);

        default:
            tp_json_error('Aksi List tidak dikenal.', 404);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    tp_json_error('Kesalahan server: ' . $e->getMessage(), 500);
}
