<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/security.php';

$action = (string) ($_GET['action'] ?? '');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = tp_db();

try {
    // get_detail boleh diakses oleh Observer & Public Viewer
    if ($action === 'get_detail') {
        $user = tp_current_user();
        $userId = $user ? (int) $user['id'] : null;
        $cardId = (int) ($_GET['card_id'] ?? 0);

        $cStmt = $pdo->prepare('SELECT * FROM teknoplan_cards WHERE id = ? LIMIT 1');
        $cStmt->execute([$cardId]);
        $card = $cStmt->fetch();
        if (!$card) {
            tp_json_error('Kartu tidak ditemukan.', 404);
        }
        $boardId = (int) $card['board_id'];
        if (tp_get_board_role($boardId, $userId) === null) {
            tp_json_error('Akses ditolak.', $userId ? 403 : 401);
        }

        $clStmt = $pdo->prepare('SELECT * FROM teknoplan_checklists WHERE card_id = ? ORDER BY position ASC, id ASC');
        $clStmt->execute([$cardId]);
        $checklists = $clStmt->fetchAll();

        $clIds = array_map(fn($x) => (int) $x['id'], $checklists);
        $itemsByCl = [];
        if ($clIds) {
            $in = implode(',', array_fill(0, count($clIds), '?'));
            $ciStmt = $pdo->prepare("SELECT * FROM teknoplan_checklist_items WHERE checklist_id IN ({$in}) ORDER BY position ASC, id ASC");
            $ciStmt->execute($clIds);
            foreach ($ciStmt->fetchAll() as $it) {
                $it['id'] = (int) $it['id'];
                $it['checklist_id'] = (int) $it['checklist_id'];
                $it['is_checked'] = tp_to_bool($it['is_checked']);
                $it['assigned_user_id'] = $it['assigned_user_id'] ? (int) $it['assigned_user_id'] : null;
                $itemsByCl[$it['checklist_id']][] = $it;
            }
        }
        foreach ($checklists as &$cl) {
            $cl['id'] = (int) $cl['id'];
            $cl['items'] = $itemsByCl[$cl['id']] ?? [];
        }
        unset($cl);

        $attStmt = $pdo->prepare(
            'SELECT a.*, u.full_name AS uploader_name FROM teknoplan_attachments a
             INNER JOIN teknoplan_users u ON u.id = a.uploaded_by
             WHERE a.card_id = ? ORDER BY a.created_at DESC, a.id DESC'
        );
        $attStmt->execute([$cardId]);
        $attachments = $attStmt->fetchAll();

        $comStmt = $pdo->prepare(
            'SELECT ca.*, u.username, u.full_name, u.avatar_url, u.avatar_color
             FROM teknoplan_comments_activities ca
             INNER JOIN teknoplan_users u ON u.id = ca.user_id
             WHERE ca.card_id = ? ORDER BY ca.created_at DESC, ca.id DESC'
        );
        $comStmt->execute([$cardId]);
        $entries = $comStmt->fetchAll();

        $lblIds = array_map('intval', $pdo->query("SELECT label_id FROM teknoplan_card_labels WHERE card_id = {$cardId}")->fetchAll(PDO::FETCH_COLUMN));
        $memIds = array_map('intval', $pdo->query("SELECT user_id FROM teknoplan_card_members WHERE card_id = {$cardId}")->fetchAll(PDO::FETCH_COLUMN));
        $watIds = array_map('intval', $pdo->query("SELECT user_id FROM teknoplan_card_watchers WHERE card_id = {$cardId}")->fetchAll(PDO::FETCH_COLUMN));

        $cfvStmt = $pdo->prepare('SELECT field_id, value_text FROM teknoplan_custom_field_values WHERE card_id = ?');
        $cfvStmt->execute([$cardId]);
        $cfValues = [];
        foreach ($cfvStmt->fetchAll() as $r) {
            $cfValues[(int) $r['field_id']] = $r['value_text'];
        }

        $card['id'] = $cardId;
        $card['board_id'] = $boardId;
        $card['list_id'] = (int) $card['list_id'];
        $card['position'] = (float) $card['position'];
        $card['is_completed'] = tp_to_bool($card['is_completed']);
        $card['is_template'] = tp_to_bool($card['is_template']);
        $card['is_archived'] = tp_to_bool($card['is_archived']);
        $card['label_ids'] = $lblIds;
        $card['member_ids'] = $memIds;
        $card['watcher_ids'] = $watIds;
        $card['custom_fields'] = $cfValues ?: new stdClass();

        tp_json_ok([
            'card' => $card,
            'checklists' => $checklists,
            'attachments' => $attachments,
            'entries' => $entries,
        ]);
    }

    $user = tp_require_auth(true);
    if ($method !== 'POST') {
        tp_json_error('Metode tidak diizinkan.', 405);
    }
    tp_verify_csrf();
    $body = tp_read_json_body();

    switch ($action) {
        case 'create':
            $boardId = (int) ($body['board_id'] ?? 0);
            $listId = (int) ($body['list_id'] ?? 0);
            $title = trim((string) ($body['title'] ?? ''));
            $positionMode = (string) ($body['insert_at'] ?? 'bottom');
            $fromTemplateId = (int) ($body['template_card_id'] ?? 0);

            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);
            if ($title === '' || mb_strlen($title) > 255) {
                tp_json_error('Judul kartu harus 1 hingga 255 karakter.', 422);
            }

            $lChk = $pdo->prepare('SELECT id FROM teknoplan_lists WHERE id = ? AND board_id = ?');
            $lChk->execute([$listId, $boardId]);
            if (!$lChk->fetch()) {
                tp_json_error('Kolom List tidak valid untuk papan ini.', 404);
            }

            if ($positionMode === 'top') {
                $minPos = $pdo->query("SELECT MIN(position) FROM teknoplan_cards WHERE list_id = {$listId}")->fetchColumn();
                $pos = $minPos !== null ? ((float) $minPos) / 2.0 : 1000.0;
            } else {
                $maxPos = (float) ($pdo->query("SELECT COALESCE(MAX(position), 0) FROM teknoplan_cards WHERE list_id = {$listId}")->fetchColumn() ?: 0);
                $pos = $maxPos + 1000.0;
            }

            $now = tp_now();
            $pdo->beginTransaction();

            $desc = trim((string) ($body['description'] ?? ''));
            $coverType = null;
            $coverValue = null;
            $coverSize = 'header';
            if ($fromTemplateId > 0) {
                $tStmt = $pdo->prepare('SELECT * FROM teknoplan_cards WHERE id = ? AND board_id = ?');
                $tStmt->execute([$fromTemplateId, $boardId]);
                $tplCard = $tStmt->fetch();
                if ($tplCard) {
                    $desc = $desc !== '' ? $desc : (string) ($tplCard['description'] ?? '');
                    $coverType = $tplCard['cover_type'];
                    $coverValue = $tplCard['cover_value'];
                    $coverSize = $tplCard['cover_size'] ?? 'header';
                }
            }

            $pdo->prepare(
                'INSERT INTO teknoplan_cards (board_id, list_id, created_by, title, description, position, cover_type, cover_value, cover_size, is_completed, is_template, is_archived, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0, ?, ?)'
            )->execute([$boardId, $listId, $user['id'], $title, $desc !== '' ? $desc : null, $pos, $coverType, $coverValue, $coverSize, $now, $now]);
            $cardId = tp_db_last_id($pdo, 'teknoplan_cards');

            // Salin label & checklist bila dari Card Template
            if ($fromTemplateId > 0) {
                $lbls = $pdo->query("SELECT label_id FROM teknoplan_card_labels WHERE card_id = {$fromTemplateId}")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($lbls as $lid) {
                    $pdo->prepare('INSERT INTO teknoplan_card_labels (card_id, label_id) VALUES (?, ?)')->execute([$cardId, (int) $lid]);
                }
                $cls = $pdo->query("SELECT * FROM teknoplan_checklists WHERE card_id = {$fromTemplateId} ORDER BY position ASC")->fetchAll();
                foreach ($cls as $cl) {
                    $pdo->prepare('INSERT INTO teknoplan_checklists (card_id, title, position, created_at) VALUES (?, ?, ?, ?)')
                        ->execute([$cardId, $cl['title'], (float) $cl['position'], $now]);
                    $newClId = tp_db_last_id($pdo, 'teknoplan_checklists');
                    $items = $pdo->query("SELECT * FROM teknoplan_checklist_items WHERE checklist_id = " . (int) $cl['id'] . " ORDER BY position ASC")->fetchAll();
                    foreach ($items as $it) {
                        $pdo->prepare('INSERT INTO teknoplan_checklist_items (checklist_id, content, is_checked, position) VALUES (?, ?, 0, ?)')
                            ->execute([$newClId, $it['content'], (float) $it['position']]);
                    }
                }
            }

            tp_log_activity($boardId, $cardId, $user['id'], 'membuat kartu "' . $title . '"');
            $automations = tp_run_automations($boardId, 'card_created', $cardId, ['list_id' => $listId], $user['id']);
            $pdo->commit();

            tp_json_ok([
                'card' => [
                    'id' => $cardId,
                    'board_id' => $boardId,
                    'list_id' => $listId,
                    'title' => $title,
                    'description' => $desc !== '' ? $desc : null,
                    'position' => $pos,
                    'cover_type' => $coverType,
                    'cover_value' => $coverValue,
                    'cover_size' => $coverSize,
                    'is_completed' => false,
                    'is_template' => false,
                    'is_archived' => false,
                ],
                'automations_triggered' => $automations,
            ], 201);

        case 'move':
            $cardId = (int) ($body['card_id'] ?? 0);
            $targetListId = (int) ($body['target_list_id'] ?? 0);
            $prevPos = isset($body['prev_pos']) && $body['prev_pos'] !== null ? (float) $body['prev_pos'] : null;
            $nextPos = isset($body['next_pos']) && $body['next_pos'] !== null ? (float) $body['next_pos'] : null;

            $cStmt = $pdo->prepare('SELECT * FROM teknoplan_cards WHERE id = ?');
            $cStmt->execute([$cardId]);
            $card = $cStmt->fetch();
            if (!$card) {
                tp_json_error('Kartu tidak ditemukan.', 404);
            }
            $boardId = (int) $card['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);

            $tStmt = $pdo->prepare('SELECT id, title FROM teknoplan_lists WHERE id = ? AND board_id = ?');
            $tStmt->execute([$targetListId, $boardId]);
            $targetList = $tStmt->fetch();
            if (!$targetList) {
                tp_json_error('List tujuan tidak valid.', 404);
            }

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
            $listChanged = (int) $card['list_id'] !== $targetListId;

            $pdo->beginTransaction();
            $pdo->prepare('UPDATE teknoplan_cards SET list_id = ?, position = ?, updated_at = ? WHERE id = ?')
                ->execute([$targetListId, $newPos, tp_now(), $cardId]);
            if ($needsRebalance) {
                tp_rebalance_cards($pdo, $targetListId);
                $newPos = (float) $pdo->query("SELECT position FROM teknoplan_cards WHERE id = {$cardId}")->fetchColumn();
            }

            $automations = [];
            if ($listChanged) {
                $oldTitle = (string) $pdo->query("SELECT title FROM teknoplan_lists WHERE id = " . (int) $card['list_id'])->fetchColumn();
                tp_log_activity($boardId, $cardId, $user['id'], 'memindahkan kartu ini dari "' . $oldTitle . '" ke "' . $targetList['title'] . '"');
                tp_notify_watchers($cardId, $user['id'], $boardId, 'card_moved', $user['full_name'] . ' memindahkan "' . $card['title'] . '" ke "' . $targetList['title'] . '".');
                $automations = tp_run_automations($boardId, 'card_moved_to_list', $cardId, ['list_id' => $targetListId], $user['id']);
            }
            $pdo->commit();

            tp_json_ok([
                'card_id' => $cardId,
                'list_id' => $targetListId,
                'position' => $newPos,
                'rebalanced' => $needsRebalance,
                'automations_triggered' => $automations,
            ]);

        case 'update':
            $cardId = (int) ($body['card_id'] ?? 0);
            $cStmt = $pdo->prepare('SELECT board_id, title FROM teknoplan_cards WHERE id = ?');
            $cStmt->execute([$cardId]);
            $card = $cStmt->fetch();
            if (!$card) {
                tp_json_error('Kartu tidak ditemukan.', 404);
            }
            $boardId = (int) $card['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);

            $fields = [];
            $params = [];
            if (isset($body['title'])) {
                $t = trim((string) $body['title']);
                if ($t === '' || mb_strlen($t) > 255) {
                    tp_json_error('Judul kartu tidak valid.', 422);
                }
                $fields[] = 'title = ?';
                $params[] = $t;
            }
            if (array_key_exists('description', $body)) {
                $fields[] = 'description = ?';
                $params[] = (string) $body['description'];
            }
            if (!$fields) {
                tp_json_error('Tidak ada data yang diperbarui.', 422);
            }
            $fields[] = 'updated_at = ?';
            $params[] = tp_now();
            $params[] = $cardId;
            $pdo->prepare('UPDATE teknoplan_cards SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);
            tp_json_ok(['updated' => true]);

        case 'copy':
            $cardId = (int) ($body['card_id'] ?? 0);
            $targetListId = (int) ($body['target_list_id'] ?? 0);
            $newTitle = trim((string) ($body['title'] ?? ''));

            $cStmt = $pdo->prepare('SELECT * FROM teknoplan_cards WHERE id = ?');
            $cStmt->execute([$cardId]);
            $src = $cStmt->fetch();
            if (!$src) {
                tp_json_error('Kartu tidak ditemukan.', 404);
            }
            $boardId = (int) $src['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);
            if ($targetListId === 0) {
                $targetListId = (int) $src['list_id'];
            }
            if ($newTitle === '') {
                $newTitle = $src['title'] . ' (Salinan)';
            }

            $maxPos = (float) ($pdo->query("SELECT COALESCE(MAX(position), 0) FROM teknoplan_cards WHERE list_id = {$targetListId}")->fetchColumn() ?: 0);
            $now = tp_now();
            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO teknoplan_cards (board_id, list_id, created_by, title, description, position, cover_type, cover_value, cover_size, start_date, due_date, is_completed, is_template, is_archived, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0, ?, ?)'
            )->execute([
                $boardId, $targetListId, $user['id'], $newTitle, $src['description'], $maxPos + 1000.0,
                $src['cover_type'], $src['cover_value'], $src['cover_size'], $src['start_date'], $src['due_date'], $now, $now
            ]);
            $newCardId = tp_db_last_id($pdo, 'teknoplan_cards');

            foreach ($pdo->query("SELECT label_id FROM teknoplan_card_labels WHERE card_id = {$cardId}")->fetchAll(PDO::FETCH_COLUMN) as $lid) {
                $pdo->prepare('INSERT INTO teknoplan_card_labels (card_id, label_id) VALUES (?, ?)')->execute([$newCardId, (int) $lid]);
            }
            foreach ($pdo->query("SELECT * FROM teknoplan_checklists WHERE card_id = {$cardId} ORDER BY position ASC")->fetchAll() as $cl) {
                $pdo->prepare('INSERT INTO teknoplan_checklists (card_id, title, position, created_at) VALUES (?, ?, ?, ?)')
                    ->execute([$newCardId, $cl['title'], (float) $cl['position'], $now]);
                $newClId = tp_db_last_id($pdo, 'teknoplan_checklists');
                foreach ($pdo->query("SELECT * FROM teknoplan_checklist_items WHERE checklist_id = " . (int) $cl['id'] . " ORDER BY position ASC")->fetchAll() as $it) {
                    $pdo->prepare('INSERT INTO teknoplan_checklist_items (checklist_id, content, is_checked, position) VALUES (?, ?, ?, ?)')
                        ->execute([$newClId, $it['content'], tp_bool_param(tp_to_bool($it['is_checked'])), (float) $it['position']]);
                }
            }
            tp_log_activity($boardId, $newCardId, $user['id'], 'menyalin kartu dari "' . $src['title'] . '"');
            $pdo->commit();
            tp_json_ok(['card_id' => $newCardId], 201);

        case 'move_to_board':
            $cardId = (int) ($body['card_id'] ?? 0);
            $targetBoardId = (int) ($body['target_board_id'] ?? 0);
            $targetListId = (int) ($body['target_list_id'] ?? 0);

            $cStmt = $pdo->prepare('SELECT * FROM teknoplan_cards WHERE id = ?');
            $cStmt->execute([$cardId]);
            $card = $cStmt->fetch();
            if (!$card) {
                tp_json_error('Kartu tidak ditemukan.', 404);
            }
            tp_require_board_role((int) $card['board_id'], $user['id'], ['admin', 'member']);
            tp_require_board_role($targetBoardId, $user['id'], ['admin', 'member']);

            if ($targetListId === 0) {
                $targetListId = (int) ($pdo->query("SELECT id FROM teknoplan_lists WHERE board_id = {$targetBoardId} AND is_archived = 0 ORDER BY position ASC LIMIT 1")->fetchColumn() ?: 0);
            }
            if ($targetListId === 0) {
                tp_json_error('Papan tujuan tidak memiliki List aktif.', 422);
            }

            $maxPos = (float) ($pdo->query("SELECT COALESCE(MAX(position), 0) FROM teknoplan_cards WHERE list_id = {$targetListId}")->fetchColumn() ?: 0);
            $pdo->beginTransaction();
            if ((int) $card['board_id'] !== $targetBoardId) {
                $pdo->prepare('DELETE FROM teknoplan_card_labels WHERE card_id = ?')->execute([$cardId]);
                $pdo->prepare('DELETE FROM teknoplan_custom_field_values WHERE card_id = ?')->execute([$cardId]);
            }
            $pdo->prepare('UPDATE teknoplan_cards SET board_id = ?, list_id = ?, position = ?, updated_at = ? WHERE id = ?')
                ->execute([$targetBoardId, $targetListId, $maxPos + 1000.0, tp_now(), $cardId]);
            tp_log_activity($targetBoardId, $cardId, $user['id'], 'memindahkan kartu "' . $card['title'] . '" ke papan ini');
            $pdo->commit();
            tp_json_ok(['moved' => true, 'board_id' => $targetBoardId, 'list_id' => $targetListId]);

        case 'archive':
        case 'restore':
            $cardId = (int) ($body['card_id'] ?? 0);
            $cStmt = $pdo->prepare('SELECT board_id, title FROM teknoplan_cards WHERE id = ?');
            $cStmt->execute([$cardId]);
            $card = $cStmt->fetch();
            if (!$card) {
                tp_json_error('Kartu tidak ditemukan.', 404);
            }
            $boardId = (int) $card['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);
            $arch = $action === 'archive' ? 1 : 0;
            $pdo->prepare('UPDATE teknoplan_cards SET is_archived = ?, updated_at = ? WHERE id = ?')
                ->execute([$arch, tp_now(), $cardId]);
            tp_log_activity($boardId, $cardId, $user['id'], ($arch ? 'mengarsipkan' : 'memulihkan') . ' kartu "' . $card['title'] . '"');
            tp_json_ok(['card_id' => $cardId, 'is_archived' => (bool) $arch]);

        case 'delete':
            $cardId = (int) ($body['card_id'] ?? 0);
            $cStmt = $pdo->prepare('SELECT board_id, title FROM teknoplan_cards WHERE id = ?');
            $cStmt->execute([$cardId]);
            $card = $cStmt->fetch();
            if (!$card) {
                tp_json_error('Kartu tidak ditemukan.', 404);
            }
            tp_require_board_role((int) $card['board_id'], $user['id'], ['admin', 'member']);
            $pdo->prepare('DELETE FROM teknoplan_cards WHERE id = ?')->execute([$cardId]);
            tp_json_ok(['deleted' => true]);

        case 'toggle_template':
            $cardId = (int) ($body['card_id'] ?? 0);
            $cStmt = $pdo->prepare('SELECT board_id, is_template FROM teknoplan_cards WHERE id = ?');
            $cStmt->execute([$cardId]);
            $card = $cStmt->fetch();
            if (!$card) {
                tp_json_error('Kartu tidak ditemukan.', 404);
            }
            tp_require_board_role((int) $card['board_id'], $user['id'], ['admin', 'member']);
            $next = tp_to_bool($card['is_template']) ? 0 : 1;
            $pdo->prepare('UPDATE teknoplan_cards SET is_template = ?, updated_at = ? WHERE id = ?')
                ->execute([$next, tp_now(), $cardId]);
            tp_json_ok(['card_id' => $cardId, 'is_template' => (bool) $next]);

        default:
            tp_json_error('Aksi Card tidak dikenal.', 404);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    tp_json_error('Kesalahan server: ' . $e->getMessage(), 500);
}
