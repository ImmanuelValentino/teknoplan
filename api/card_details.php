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

function tp_get_card_or_fail(PDO $pdo, int $cardId): array
{
    $stmt = $pdo->prepare('SELECT * FROM teknoplan_cards WHERE id = ? LIMIT 1');
    $stmt->execute([$cardId]);
    $card = $stmt->fetch();
    if (!$card) {
        tp_json_error('Kartu tidak ditemukan.', 404);
    }
    return $card;
}

try {
    switch ($action) {
        case 'toggle_member':
            $cardId = (int) ($body['card_id'] ?? 0);
            $targetUserId = (int) ($body['user_id'] ?? $user['id']);
            $card = tp_get_card_or_fail($pdo, $cardId);
            $boardId = (int) $card['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);

            $chk = $pdo->prepare('SELECT 1 FROM teknoplan_card_members WHERE card_id = ? AND user_id = ?');
            $chk->execute([$cardId, $targetUserId]);
            if ($chk->fetch()) {
                $pdo->prepare('DELETE FROM teknoplan_card_members WHERE card_id = ? AND user_id = ?')->execute([$cardId, $targetUserId]);
                $assigned = false;
            } else {
                $pdo->prepare('INSERT INTO teknoplan_card_members (card_id, user_id, assigned_at) VALUES (?, ?, ?)')->execute([$cardId, $targetUserId, tp_now()]);
                $assigned = true;
                tp_create_notification($targetUserId, $user['id'], $boardId, $cardId, 'assigned', $user['full_name'] . ' menugaskan Anda pada kartu "' . $card['title'] . '".');
                tp_log_activity($boardId, $cardId, $user['id'], 'menugaskan anggota pada kartu ini');
            }
            tp_json_ok(['assigned' => $assigned, 'user_id' => $targetUserId]);

        case 'toggle_label':
            $cardId = (int) ($body['card_id'] ?? 0);
            $labelId = (int) ($body['label_id'] ?? 0);
            $card = tp_get_card_or_fail($pdo, $cardId);
            $boardId = (int) $card['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);

            $chk = $pdo->prepare('SELECT 1 FROM teknoplan_card_labels WHERE card_id = ? AND label_id = ?');
            $chk->execute([$cardId, $labelId]);
            if ($chk->fetch()) {
                $pdo->prepare('DELETE FROM teknoplan_card_labels WHERE card_id = ? AND label_id = ?')->execute([$cardId, $labelId]);
                $attached = false;
            } else {
                $pdo->prepare('INSERT INTO teknoplan_card_labels (card_id, label_id) VALUES (?, ?)')->execute([$cardId, $labelId]);
                $attached = true;
            }
            tp_json_ok(['attached' => $attached, 'label_id' => $labelId]);

        case 'toggle_watch':
            $cardId = (int) ($body['card_id'] ?? 0);
            $card = tp_get_card_or_fail($pdo, $cardId);
            tp_require_board_role((int) $card['board_id'], $user['id'], ['admin', 'member', 'observer']);

            $chk = $pdo->prepare('SELECT 1 FROM teknoplan_card_watchers WHERE card_id = ? AND user_id = ?');
            $chk->execute([$cardId, $user['id']]);
            if ($chk->fetch()) {
                $pdo->prepare('DELETE FROM teknoplan_card_watchers WHERE card_id = ? AND user_id = ?')->execute([$cardId, $user['id']]);
                $watching = false;
            } else {
                $pdo->prepare('INSERT INTO teknoplan_card_watchers (card_id, user_id) VALUES (?, ?)')->execute([$cardId, $user['id']]);
                $watching = true;
            }
            tp_json_ok(['watching' => $watching]);

        case 'set_dates':
            $cardId = (int) ($body['card_id'] ?? 0);
            $card = tp_get_card_or_fail($pdo, $cardId);
            $boardId = (int) $card['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);

            $startDate = !empty($body['start_date']) ? trim((string) $body['start_date']) : null;
            $dueDate = !empty($body['due_date']) ? trim((string) $body['due_date']) : null;
            $isCompleted = isset($body['is_completed']) ? (tp_to_bool($body['is_completed']) ? 1 : 0) : tp_bool_param(tp_to_bool($card['is_completed']));

            $pdo->prepare('UPDATE teknoplan_cards SET start_date = ?, due_date = ?, is_completed = ?, updated_at = ? WHERE id = ?')
                ->execute([$startDate, $dueDate, $isCompleted, tp_now(), $cardId]);
            tp_log_activity($boardId, $cardId, $user['id'], $dueDate ? ('mengatur tenggat waktu kartu menjadi ' . $dueDate) : 'memperbarui tanggal kartu');
            tp_notify_watchers($cardId, $user['id'], $boardId, 'due_soon', $user['full_name'] . ' memperbarui tanggal pada kartu "' . $card['title'] . '".');
            tp_json_ok([
                'start_date' => $startDate,
                'due_date' => $dueDate,
                'is_completed' => (bool) $isCompleted,
            ]);

        case 'set_cover':
            $cardId = (int) ($body['card_id'] ?? 0);
            $card = tp_get_card_or_fail($pdo, $cardId);
            tp_require_board_role((int) $card['board_id'], $user['id'], ['admin', 'member']);

            $coverType = !empty($body['cover_type']) && in_array($body['cover_type'], ['color', 'image'], true) ? (string) $body['cover_type'] : null;
            $coverValue = $coverType ? trim((string) ($body['cover_value'] ?? '')) : null;
            $coverSize = in_array((string) ($body['cover_size'] ?? 'header'), ['header', 'full'], true) ? (string) $body['cover_size'] : 'header';

            $pdo->prepare('UPDATE teknoplan_cards SET cover_type = ?, cover_value = ?, cover_size = ?, updated_at = ? WHERE id = ?')
                ->execute([$coverType, $coverValue, $coverSize, tp_now(), $cardId]);
            tp_json_ok(['cover_type' => $coverType, 'cover_value' => $coverValue, 'cover_size' => $coverSize]);

        case 'set_custom_field':
            $cardId = (int) ($body['card_id'] ?? 0);
            $fieldId = (int) ($body['field_id'] ?? 0);
            $valueText = array_key_exists('value_text', $body) ? ($body['value_text'] === null ? null : (string) $body['value_text']) : null;
            $card = tp_get_card_or_fail($pdo, $cardId);
            tp_require_board_role((int) $card['board_id'], $user['id'], ['admin', 'member']);

            $chk = $pdo->prepare('SELECT 1 FROM teknoplan_custom_field_values WHERE card_id = ? AND field_id = ?');
            $chk->execute([$cardId, $fieldId]);
            if ($chk->fetch()) {
                $pdo->prepare('UPDATE teknoplan_custom_field_values SET value_text = ? WHERE card_id = ? AND field_id = ?')
                    ->execute([$valueText, $cardId, $fieldId]);
            } else {
                $pdo->prepare('INSERT INTO teknoplan_custom_field_values (card_id, field_id, value_text) VALUES (?, ?, ?)')
                    ->execute([$cardId, $fieldId, $valueText]);
            }
            tp_json_ok(['card_id' => $cardId, 'field_id' => $fieldId, 'value_text' => $valueText]);

        case 'add_checklist':
            $cardId = (int) ($body['card_id'] ?? 0);
            $title = trim((string) ($body['title'] ?? 'Daftar Periksa'));
            $card = tp_get_card_or_fail($pdo, $cardId);
            $boardId = (int) $card['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);
            if ($title === '') {
                $title = 'Daftar Periksa';
            }

            $maxPos = (float) ($pdo->query("SELECT COALESCE(MAX(position), 0) FROM teknoplan_checklists WHERE card_id = {$cardId}")->fetchColumn() ?: 0);
            $pdo->prepare('INSERT INTO teknoplan_checklists (card_id, title, position, created_at) VALUES (?, ?, ?, ?)')
                ->execute([$cardId, mb_substr($title, 0, 120), $maxPos + 1000.0, tp_now()]);
            $clId = tp_db_last_id($pdo, 'teknoplan_checklists');
            tp_log_activity($boardId, $cardId, $user['id'], 'menambahkan checklist "' . $title . '"');
            tp_json_ok(['checklist' => ['id' => $clId, 'card_id' => $cardId, 'title' => $title, 'items' => []]], 201);

        case 'delete_checklist':
            $clId = (int) ($body['checklist_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT c.board_id, cl.card_id FROM teknoplan_checklists cl INNER JOIN teknoplan_cards c ON c.id = cl.card_id WHERE cl.id = ?');
            $stmt->execute([$clId]);
            $row = $stmt->fetch();
            if (!$row) {
                tp_json_error('Checklist tidak ditemukan.', 404);
            }
            tp_require_board_role((int) $row['board_id'], $user['id'], ['admin', 'member']);
            $pdo->prepare('DELETE FROM teknoplan_checklists WHERE id = ?')->execute([$clId]);
            tp_json_ok(['deleted' => true]);

        case 'add_check_item':
            $clId = (int) ($body['checklist_id'] ?? 0);
            $content = trim((string) ($body['content'] ?? ''));
            $dueDate = !empty($body['due_date']) ? trim((string) $body['due_date']) : null;
            $assignedUid = !empty($body['assigned_user_id']) ? (int) $body['assigned_user_id'] : null;

            $stmt = $pdo->prepare('SELECT c.board_id, cl.card_id FROM teknoplan_checklists cl INNER JOIN teknoplan_cards c ON c.id = cl.card_id WHERE cl.id = ?');
            $stmt->execute([$clId]);
            $row = $stmt->fetch();
            if (!$row) {
                tp_json_error('Checklist tidak ditemukan.', 404);
            }
            tp_require_board_role((int) $row['board_id'], $user['id'], ['admin', 'member']);
            if ($content === '' || mb_strlen($content) > 255) {
                tp_json_error('Teks item checklist harus 1-255 karakter.', 422);
            }

            $maxPos = (float) ($pdo->query("SELECT COALESCE(MAX(position), 0) FROM teknoplan_checklist_items WHERE checklist_id = {$clId}")->fetchColumn() ?: 0);
            $pdo->prepare('INSERT INTO teknoplan_checklist_items (checklist_id, content, is_checked, position, due_date, assigned_user_id) VALUES (?, ?, 0, ?, ?, ?)')
                ->execute([$clId, $content, $maxPos + 1000.0, $dueDate, $assignedUid]);
            $itemId = tp_db_last_id($pdo, 'teknoplan_checklist_items');
            tp_json_ok([
                'item' => [
                    'id' => $itemId,
                    'checklist_id' => $clId,
                    'content' => $content,
                    'is_checked' => false,
                    'due_date' => $dueDate,
                    'assigned_user_id' => $assignedUid,
                ],
            ], 201);

        case 'toggle_check_item':
            $itemId = (int) ($body['item_id'] ?? 0);
            $isChecked = tp_to_bool($body['is_checked'] ?? false) ? 1 : 0;
            $stmt = $pdo->prepare(
                'SELECT ci.checklist_id, cl.card_id, c.board_id, c.list_id
                 FROM teknoplan_checklist_items ci
                 INNER JOIN teknoplan_checklists cl ON cl.id = ci.checklist_id
                 INNER JOIN teknoplan_cards c ON c.id = cl.card_id
                 WHERE ci.id = ?'
            );
            $stmt->execute([$itemId]);
            $row = $stmt->fetch();
            if (!$row) {
                tp_json_error('Item checklist tidak ditemukan.', 404);
            }
            $boardId = (int) $row['board_id'];
            $cardId = (int) $row['card_id'];
            $clId = (int) $row['checklist_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);

            $pdo->prepare('UPDATE teknoplan_checklist_items SET is_checked = ? WHERE id = ?')->execute([$isChecked, $itemId]);

            // Evaluasi aturan otomasi jika seluruh item pada checklist sudah dicentang
            $automations = [];
            if ($isChecked === 1) {
                $rem = (int) $pdo->query("SELECT COUNT(*) FROM teknoplan_checklist_items WHERE checklist_id = {$clId} AND is_checked = 0")->fetchColumn();
                $tot = (int) $pdo->query("SELECT COUNT(*) FROM teknoplan_checklist_items WHERE checklist_id = {$clId}")->fetchColumn();
                if ($tot > 0 && $rem === 0) {
                    $automations = tp_run_automations($boardId, 'checklist_completed', $cardId, ['list_id' => (int) $row['list_id']], $user['id']);
                }
            }
            tp_json_ok(['item_id' => $itemId, 'is_checked' => (bool) $isChecked, 'automations_triggered' => $automations]);

        case 'update_check_item':
            $itemId = (int) ($body['item_id'] ?? 0);
            $stmt = $pdo->prepare(
                'SELECT c.board_id FROM teknoplan_checklist_items ci
                 INNER JOIN teknoplan_checklists cl ON cl.id = ci.checklist_id
                 INNER JOIN teknoplan_cards c ON c.id = cl.card_id WHERE ci.id = ?'
            );
            $stmt->execute([$itemId]);
            $row = $stmt->fetch();
            if (!$row) {
                tp_json_error('Item checklist tidak ditemukan.', 404);
            }
            tp_require_board_role((int) $row['board_id'], $user['id'], ['admin', 'member']);

            $fields = [];
            $params = [];
            if (isset($body['content'])) {
                $fields[] = 'content = ?';
                $params[] = trim((string) $body['content']);
            }
            if (array_key_exists('due_date', $body)) {
                $fields[] = 'due_date = ?';
                $params[] = $body['due_date'] ?: null;
            }
            if (array_key_exists('assigned_user_id', $body)) {
                $fields[] = 'assigned_user_id = ?';
                $params[] = $body['assigned_user_id'] ? (int) $body['assigned_user_id'] : null;
            }
            if (!$fields) {
                tp_json_error('Tidak ada perubahan item.', 422);
            }
            $params[] = $itemId;
            $pdo->prepare('UPDATE teknoplan_checklist_items SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);
            tp_json_ok(['updated' => true]);

        case 'delete_check_item':
            $itemId = (int) ($body['item_id'] ?? 0);
            $stmt = $pdo->prepare(
                'SELECT c.board_id FROM teknoplan_checklist_items ci
                 INNER JOIN teknoplan_checklists cl ON cl.id = ci.checklist_id
                 INNER JOIN teknoplan_cards c ON c.id = cl.card_id WHERE ci.id = ?'
            );
            $stmt->execute([$itemId]);
            $row = $stmt->fetch();
            if (!$row) {
                tp_json_error('Item checklist tidak ditemukan.', 404);
            }
            tp_require_board_role((int) $row['board_id'], $user['id'], ['admin', 'member']);
            $pdo->prepare('DELETE FROM teknoplan_checklist_items WHERE id = ?')->execute([$itemId]);
            tp_json_ok(['deleted' => true]);

        case 'convert_item_to_card':
            $itemId = (int) ($body['item_id'] ?? 0);
            $stmt = $pdo->prepare(
                'SELECT ci.*, cl.card_id, c.board_id, c.list_id
                 FROM teknoplan_checklist_items ci
                 INNER JOIN teknoplan_checklists cl ON cl.id = ci.checklist_id
                 INNER JOIN teknoplan_cards c ON c.id = cl.card_id WHERE ci.id = ?'
            );
            $stmt->execute([$itemId]);
            $row = $stmt->fetch();
            if (!$row) {
                tp_json_error('Item checklist tidak ditemukan.', 404);
            }
            $boardId = (int) $row['board_id'];
            $listId = (int) $row['list_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);

            $maxPos = (float) ($pdo->query("SELECT COALESCE(MAX(position), 0) FROM teknoplan_cards WHERE list_id = {$listId}")->fetchColumn() ?: 0);
            $now = tp_now();
            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO teknoplan_cards (board_id, list_id, created_by, title, position, due_date, is_completed, is_template, is_archived, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, 0, 0, 0, ?, ?)'
            )->execute([$boardId, $listId, $user['id'], $row['content'], $maxPos + 1000.0, $row['due_date'], $now, $now]);
            $newCardId = tp_db_last_id($pdo, 'teknoplan_cards');
            if (!empty($row['assigned_user_id'])) {
                $pdo->prepare('INSERT INTO teknoplan_card_members (card_id, user_id, assigned_at) VALUES (?, ?, ?)')
                    ->execute([$newCardId, (int) $row['assigned_user_id'], $now]);
            }
            $pdo->prepare('DELETE FROM teknoplan_checklist_items WHERE id = ?')->execute([$itemId]);
            tp_log_activity($boardId, $newCardId, $user['id'], 'mengonversi item checklist menjadi kartu mandiri "' . $row['content'] . '"');
            $pdo->commit();
            tp_json_ok(['new_card_id' => $newCardId], 201);

        case 'add_comment':
            $cardId = (int) ($body['card_id'] ?? 0);
            $content = trim((string) ($body['content'] ?? ''));
            $card = tp_get_card_or_fail($pdo, $cardId);
            $boardId = (int) $card['board_id'];
            // Observer diperbolehkan mengirim komentar
            tp_require_board_role($boardId, $user['id'], ['admin', 'member', 'observer']);

            if ($content === '' || mb_strlen($content) > 4000) {
                tp_json_error('Komentar tidak boleh kosong dan maksimal 4000 karakter.', 422);
            }
            $now = tp_now();
            $pdo->prepare(
                'INSERT INTO teknoplan_comments_activities (board_id, card_id, user_id, entry_type, content, created_at) VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$boardId, $cardId, $user['id'], 'comment', $content, $now]);
            $commentId = tp_db_last_id($pdo, 'teknoplan_comments_activities');

            // Parse @username mentions
            $mentionedIds = [];
            if (preg_match_all('/@([a-zA-Z0-9_.-]{3,40})/', $content, $matches)) {
                $usernames = array_unique(array_map('strtolower', $matches[1]));
                $uStmt = $pdo->prepare('SELECT id, username FROM teknoplan_users WHERE LOWER(username) = ? LIMIT 1');
                foreach ($usernames as $uname) {
                    $uStmt->execute([$uname]);
                    $mu = $uStmt->fetch();
                    if ($mu) {
                        $mid = (int) $mu['id'];
                        $mentionedIds[] = $mid;
                        tp_create_notification($mid, $user['id'], $boardId, $cardId, 'mention', $user['full_name'] . ' menyebut Anda dalam komentar di "' . $card['title'] . '".');
                    }
                }
            }
            tp_notify_watchers($cardId, $user['id'], $boardId, 'mention', $user['full_name'] . ' berkomentar pada kartu "' . $card['title'] . '".', $mentionedIds);

            tp_json_ok([
                'comment' => [
                    'id' => $commentId,
                    'card_id' => $cardId,
                    'entry_type' => 'comment',
                    'content' => $content,
                    'created_at' => $now,
                    'username' => $user['username'],
                    'full_name' => $user['full_name'],
                    'avatar_url' => $user['avatar_url'],
                    'avatar_color' => $user['avatar_color'],
                ],
                'mentioned_count' => count($mentionedIds),
            ], 201);

        case 'edit_comment':
            $commentId = (int) ($body['comment_id'] ?? 0);
            $content = trim((string) ($body['content'] ?? ''));
            $stmt = $pdo->prepare('SELECT * FROM teknoplan_comments_activities WHERE id = ? AND entry_type = ?');
            $stmt->execute([$commentId, 'comment']);
            $com = $stmt->fetch();
            if (!$com || (int) $com['user_id'] !== $user['id']) {
                tp_json_error('Komentar tidak ditemukan atau bukan milik Anda.', 403);
            }
            if ($content === '') {
                tp_json_error('Isi komentar tidak boleh kosong.', 422);
            }
            $pdo->prepare('UPDATE teknoplan_comments_activities SET content = ?, updated_at = ? WHERE id = ?')
                ->execute([$content, tp_now(), $commentId]);
            tp_json_ok(['updated' => true]);

        case 'delete_comment':
            $commentId = (int) ($body['comment_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM teknoplan_comments_activities WHERE id = ? AND entry_type = ?');
            $stmt->execute([$commentId, 'comment']);
            $com = $stmt->fetch();
            if (!$com) {
                tp_json_error('Komentar tidak ditemukan.', 404);
            }
            $role = tp_get_board_role((int) $com['board_id'], $user['id']);
            if ((int) $com['user_id'] !== $user['id'] && $role !== 'admin') {
                tp_json_error('Anda tidak berhak menghapus komentar ini.', 403);
            }
            $pdo->prepare('DELETE FROM teknoplan_comments_activities WHERE id = ?')->execute([$commentId]);
            tp_json_ok(['deleted' => true]);

        default:
            tp_json_error('Aksi detail kartu tidak dikenal.', 404);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    tp_json_error('Kesalahan server: ' . $e->getMessage(), 500);
}
