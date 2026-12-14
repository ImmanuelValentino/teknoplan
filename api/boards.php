<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/security.php';

$action = (string) ($_GET['action'] ?? 'list_dashboard');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = tp_db();

try {
    // Endpoint get_full mendukung akses baca untuk board visibility = 'public'
    if ($action === 'get_full') {
        $user = tp_current_user();
        $userId = $user ? (int) $user['id'] : null;
        $slug = trim((string) ($_GET['slug'] ?? ''));
        $boardIdParam = (int) ($_GET['id'] ?? 0);

        if ($slug !== '') {
            $bStmt = $pdo->prepare('SELECT * FROM teknoplan_boards WHERE slug = ? LIMIT 1');
            $bStmt->execute([$slug]);
        } else {
            $bStmt = $pdo->prepare('SELECT * FROM teknoplan_boards WHERE id = ? LIMIT 1');
            $bStmt->execute([$boardIdParam]);
        }
        $board = $bStmt->fetch();
        if (!$board) {
            tp_json_error('Papan tidak ditemukan.', 404);
        }

        $boardId = (int) $board['id'];
        $role = tp_get_board_role($boardId, $userId);
        if ($role === null) {
            tp_json_error('Anda tidak memiliki izin melihat papan ini.', $userId ? 403 : 401);
        }

        // Perbarui last_viewed_at & cek status starred
        $isStarred = false;
        if ($userId !== null) {
            $bmStmt = $pdo->prepare('SELECT is_starred FROM teknoplan_board_members WHERE board_id = ? AND user_id = ?');
            $bmStmt->execute([$boardId, $userId]);
            $bm = $bmStmt->fetch();
            if ($bm) {
                $isStarred = tp_to_bool($bm['is_starred']);
                $pdo->prepare('UPDATE teknoplan_board_members SET last_viewed_at = ? WHERE board_id = ? AND user_id = ?')
                    ->execute([tp_now(), $boardId, $userId]);
            } else {
                // Jika akses via workspace visibility, catat kunjungan
                $wsRole = tp_get_workspace_role((int) $board['workspace_id'], $userId);
                if ($wsRole !== null) {
                    $pdo->prepare('INSERT INTO teknoplan_board_members (board_id, user_id, role, is_starred, last_viewed_at) VALUES (?, ?, ?, 0, ?)')
                        ->execute([$boardId, $userId, $role, tp_now()]);
                }
            }
        }

        // Kueri terkelompok tanpa N+1
        $wsStmt = $pdo->prepare('SELECT id, name, slug FROM teknoplan_workspaces WHERE id = ?');
        $wsStmt->execute([(int) $board['workspace_id']]);
        $workspace = $wsStmt->fetch();

        $listsStmt = $pdo->prepare('SELECT * FROM teknoplan_lists WHERE board_id = ? ORDER BY position ASC, id ASC');
        $listsStmt->execute([$boardId]);
        $lists = $listsStmt->fetchAll();

        $cardsStmt = $pdo->prepare('SELECT * FROM teknoplan_cards WHERE board_id = ? ORDER BY position ASC, id ASC');
        $cardsStmt->execute([$boardId]);
        $cards = $cardsStmt->fetchAll();

        $labelsStmt = $pdo->prepare('SELECT * FROM teknoplan_board_labels WHERE board_id = ? ORDER BY id ASC');
        $labelsStmt->execute([$boardId]);
        $boardLabels = $labelsStmt->fetchAll();

        $membersStmt = $pdo->prepare(
            'SELECT bm.role, bm.is_starred, u.id, u.username, u.email, u.full_name, u.avatar_url, u.avatar_color
             FROM teknoplan_board_members bm
             INNER JOIN teknoplan_users u ON u.id = bm.user_id
             WHERE bm.board_id = ?
             ORDER BY bm.role ASC, u.full_name ASC'
        );
        $membersStmt->execute([$boardId]);
        $boardMembers = $membersStmt->fetchAll();

        $cfStmt = $pdo->prepare('SELECT * FROM teknoplan_custom_fields WHERE board_id = ? ORDER BY position ASC, id ASC');
        $cfStmt->execute([$boardId]);
        $customFields = $cfStmt->fetchAll();

        $rulesStmt = $pdo->prepare('SELECT * FROM teknoplan_automation_rules WHERE board_id = ? ORDER BY id ASC');
        $rulesStmt->execute([$boardId]);
        $automationRules = $rulesStmt->fetchAll();

        $actStmt = $pdo->prepare(
            'SELECT a.id, a.card_id, a.entry_type, a.content, a.created_at, u.username, u.full_name, u.avatar_url, u.avatar_color
             FROM teknoplan_comments_activities a
             INNER JOIN teknoplan_users u ON u.id = a.user_id
             WHERE a.board_id = ?
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT 40'
        );
        $actStmt->execute([$boardId]);
        $activities = $actStmt->fetchAll();

        // Agregasi relasi per kartu dalam 1 query masing-masing
        $cardIds = array_map(fn($c) => (int) $c['id'], $cards);
        $cardLabelsMap = [];
        $cardMembersMap = [];
        $cardWatchersMap = [];
        $checkSummaryMap = [];
        $attachCountMap = [];
        $commentCountMap = [];
        $cfValuesMap = [];

        if ($cardIds) {
            $in = implode(',', array_fill(0, count($cardIds), '?'));

            $clStmt = $pdo->prepare("SELECT card_id, label_id FROM teknoplan_card_labels WHERE card_id IN ({$in})");
            $clStmt->execute($cardIds);
            foreach ($clStmt->fetchAll() as $r) {
                $cardLabelsMap[(int) $r['card_id']][] = (int) $r['label_id'];
            }

            $cmStmt = $pdo->prepare("SELECT card_id, user_id FROM teknoplan_card_members WHERE card_id IN ({$in})");
            $cmStmt->execute($cardIds);
            foreach ($cmStmt->fetchAll() as $r) {
                $cardMembersMap[(int) $r['card_id']][] = (int) $r['user_id'];
            }

            $cwStmt = $pdo->prepare("SELECT card_id, user_id FROM teknoplan_card_watchers WHERE card_id IN ({$in})");
            $cwStmt->execute($cardIds);
            foreach ($cwStmt->fetchAll() as $r) {
                $cardWatchersMap[(int) $r['card_id']][] = (int) $r['user_id'];
            }

            $chkStmt = $pdo->prepare(
                "SELECT c.card_id, COUNT(ci.id) AS total_items,
                        SUM(CASE WHEN ci.is_checked = 1 THEN 1 ELSE 0 END) AS done_items
                 FROM teknoplan_checklists c
                 LEFT JOIN teknoplan_checklist_items ci ON ci.checklist_id = c.id
                 WHERE c.card_id IN ({$in})
                 GROUP BY c.card_id"
            );
            $chkStmt->execute($cardIds);
            foreach ($chkStmt->fetchAll() as $r) {
                $checkSummaryMap[(int) $r['card_id']] = [
                    'done' => (int) ($r['done_items'] ?? 0),
                    'total' => (int) ($r['total_items'] ?? 0),
                ];
            }

            $attStmt = $pdo->prepare("SELECT card_id, COUNT(*) AS cnt FROM teknoplan_attachments WHERE card_id IN ({$in}) GROUP BY card_id");
            $attStmt->execute($cardIds);
            foreach ($attStmt->fetchAll() as $r) {
                $attachCountMap[(int) $r['card_id']] = (int) $r['cnt'];
            }

            $comStmt = $pdo->prepare("SELECT card_id, COUNT(*) AS cnt FROM teknoplan_comments_activities WHERE card_id IN ({$in}) AND entry_type = 'comment' GROUP BY card_id");
            $comStmt->execute($cardIds);
            foreach ($comStmt->fetchAll() as $r) {
                $commentCountMap[(int) $r['card_id']] = (int) $r['cnt'];
            }

            $cfvStmt = $pdo->prepare("SELECT card_id, field_id, value_text FROM teknoplan_custom_field_values WHERE card_id IN ({$in})");
            $cfvStmt->execute($cardIds);
            foreach ($cfvStmt->fetchAll() as $r) {
                $cfValuesMap[(int) $r['card_id']][(int) $r['field_id']] = $r['value_text'];
            }
        }

        // Normalisasi tipe data JSON
        $board['id'] = $boardId;
        $board['workspace_id'] = (int) $board['workspace_id'];
        $board['is_template'] = tp_to_bool($board['is_template']);
        $board['is_closed'] = tp_to_bool($board['is_closed']);
        $board['is_starred'] = $isStarred;
        $board['my_role'] = $role;

        foreach ($lists as &$l) {
            $l['id'] = (int) $l['id'];
            $l['board_id'] = (int) $l['board_id'];
            $l['position'] = (float) $l['position'];
            $l['is_archived'] = tp_to_bool($l['is_archived']);
        }
        unset($l);

        foreach ($cards as &$c) {
            $cid = (int) $c['id'];
            $c['id'] = $cid;
            $c['board_id'] = (int) $c['board_id'];
            $c['list_id'] = (int) $c['list_id'];
            $c['position'] = (float) $c['position'];
            $c['is_completed'] = tp_to_bool($c['is_completed']);
            $c['is_template'] = tp_to_bool($c['is_template']);
            $c['is_archived'] = tp_to_bool($c['is_archived']);
            $c['label_ids'] = $cardLabelsMap[$cid] ?? [];
            $c['member_ids'] = $cardMembersMap[$cid] ?? [];
            $c['watcher_ids'] = $cardWatchersMap[$cid] ?? [];
            $c['checklist_summary'] = $checkSummaryMap[$cid] ?? ['done' => 0, 'total' => 0];
            $c['attachment_count'] = $attachCountMap[$cid] ?? 0;
            $c['comment_count'] = $commentCountMap[$cid] ?? 0;
            $c['custom_fields'] = $cfValuesMap[$cid] ?? new stdClass();
        }
        unset($c);

        foreach ($boardLabels as &$bl) {
            $bl['id'] = (int) $bl['id'];
            $bl['board_id'] = (int) $bl['board_id'];
        }
        unset($bl);

        foreach ($boardMembers as &$bmItem) {
            $bmItem['id'] = (int) $bmItem['id'];
            $bmItem['is_starred'] = tp_to_bool($bmItem['is_starred']);
        }
        unset($bmItem);

        foreach ($customFields as &$cf) {
            $cf['id'] = (int) $cf['id'];
            $cf['options'] = $cf['options_json'] ? (json_decode((string) $cf['options_json'], true) ?: []) : [];
        }
        unset($cf);

        foreach ($automationRules as &$ar) {
            $ar['id'] = (int) $ar['id'];
            $ar['is_active'] = tp_to_bool($ar['is_active']);
            $ar['trigger_config'] = json_decode((string) $ar['trigger_config_json'], true) ?: [];
            $ar['action_config'] = json_decode((string) $ar['action_config_json'], true) ?: [];
        }
        unset($ar);

        tp_json_ok([
            'board' => $board,
            'workspace' => $workspace,
            'lists' => $lists,
            'cards' => $cards,
            'labels' => $boardLabels,
            'members' => $boardMembers,
            'custom_fields' => $customFields,
            'automation_rules' => $automationRules,
            'activities' => $activities,
        ]);
    }

    // Semua aksi lain wajib login
    $user = tp_require_auth(true);

    switch ($action) {
        case 'list_dashboard':
            $wsStmt = $pdo->prepare(
                'SELECT w.id, w.owner_id, w.name, w.slug, w.description, wm.role AS my_role
                 FROM teknoplan_workspaces w
                 INNER JOIN teknoplan_workspace_members wm ON wm.workspace_id = w.id
                 WHERE wm.user_id = ?
                 ORDER BY w.created_at ASC'
            );
            $wsStmt->execute([$user['id']]);
            $workspaces = $wsStmt->fetchAll();

            // Semua board yang dapat diakses user (anggota board atau visibilitas workspace)
            $bStmt = $pdo->prepare(
                "SELECT DISTINCT b.id, b.workspace_id, b.title, b.slug, b.description, b.visibility,
                        b.bg_type, b.bg_value, b.is_template, b.is_closed, b.updated_at,
                        COALESCE(bm.is_starred, 0) AS is_starred,
                        bm.last_viewed_at,
                        COALESCE(bm.role, CASE WHEN wm.role = 'admin' THEN 'admin' ELSE 'member' END) AS my_role
                 FROM teknoplan_boards b
                 LEFT JOIN teknoplan_board_members bm ON bm.board_id = b.id AND bm.user_id = ?
                 LEFT JOIN teknoplan_workspace_members wm ON wm.workspace_id = b.workspace_id AND wm.user_id = ?
                 WHERE bm.user_id IS NOT NULL OR (b.visibility = 'workspace' AND wm.user_id IS NOT NULL)
                 ORDER BY b.updated_at DESC"
            );
            $bStmt->execute([$user['id'], $user['id']]);
            $boards = $bStmt->fetchAll();

            foreach ($boards as &$b) {
                $b['id'] = (int) $b['id'];
                $b['workspace_id'] = (int) $b['workspace_id'];
                $b['is_template'] = tp_to_bool($b['is_template']);
                $b['is_closed'] = tp_to_bool($b['is_closed']);
                $b['is_starred'] = tp_to_bool($b['is_starred']);
            }
            unset($b);

            $userTemplates = array_values(array_filter($boards, fn($b) => $b['is_template'] && !$b['is_closed']));
            $starred = array_values(array_filter($boards, fn($b) => $b['is_starred'] && !$b['is_closed']));
            $recent = array_values(array_filter($boards, fn($b) => !empty($b['last_viewed_at']) && !$b['is_closed']));
            usort($recent, fn($a, $b) => strcmp((string) $b['last_viewed_at'], (string) $a['last_viewed_at']));
            $recent = array_slice($recent, 0, 6);

            tp_json_ok([
                'workspaces' => $workspaces,
                'boards' => $boards,
                'starred' => $starred,
                'recent' => $recent,
                'builtin_templates' => array_values(TEKNOPLAN_BUILTIN_TEMPLATES),
                'user_templates' => $userTemplates,
            ]);

        case 'create':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $wsId = (int) ($body['workspace_id'] ?? 0);
            $title = trim((string) ($body['title'] ?? ''));
            $description = trim((string) ($body['description'] ?? ''));
            $visibility = in_array((string) ($body['visibility'] ?? 'workspace'), ['private', 'workspace', 'public'], true)
                ? (string) $body['visibility']
                : 'workspace';
            $bgType = in_array((string) ($body['bg_type'] ?? 'gradient'), ['color', 'gradient', 'image'], true)
                ? (string) $body['bg_type']
                : 'gradient';
            $bgValue = trim((string) ($body['bg_value'] ?? 'rose-slate'));
            $templateId = trim((string) ($body['template_id'] ?? ''));

            tp_require_workspace_role($wsId, $user['id'], ['admin', 'member']);
            if (mb_strlen($title) < 2 || mb_strlen($title) > 160) {
                tp_json_error('Judul papan harus antara 2 hingga 160 karakter.', 422);
            }

            $slug = tp_unique_slug($pdo, 'teknoplan_boards', $title);
            $now = tp_now();

            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO teknoplan_boards (workspace_id, created_by, title, slug, description, visibility, bg_type, bg_value, is_template, is_closed, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?)'
            )->execute([$wsId, $user['id'], $title, $slug, $description !== '' ? $description : null, $visibility, $bgType, $bgValue, $now, $now]);
            $boardId = tp_db_last_id($pdo, 'teknoplan_boards');

            $pdo->prepare(
                'INSERT INTO teknoplan_board_members (board_id, user_id, role, is_starred, last_viewed_at) VALUES (?, ?, ?, 0, ?)'
            )->execute([$boardId, $user['id'], 'admin', $now]);

            tp_seed_board_labels($pdo, $boardId);

            // Jika dibuat dari built-in template
            if ($templateId !== '' && isset(TEKNOPLAN_BUILTIN_TEMPLATES[$templateId])) {
                $tpl = TEKNOPLAN_BUILTIN_TEMPLATES[$templateId];
                $lPos = 1000.0;
                foreach ($tpl['lists'] as $tplList) {
                    $pdo->prepare('INSERT INTO teknoplan_lists (board_id, title, position, is_archived, created_at) VALUES (?, ?, ?, 0, ?)')
                        ->execute([$boardId, $tplList['title'], $lPos, $now]);
                    $listId = tp_db_last_id($pdo, 'teknoplan_lists');
                    $lPos += 1000.0;

                    $cPos = 1000.0;
                    foreach ($tplList['cards'] as $tplCard) {
                        $pdo->prepare(
                            'INSERT INTO teknoplan_cards (board_id, list_id, created_by, title, description, position, created_at, updated_at)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                        )->execute([$boardId, $listId, $user['id'], $tplCard['title'], $tplCard['description'] ?? null, $cPos, $now, $now]);
                        $cPos += 1000.0;
                    }
                }
            } elseif ($templateId !== '' && ctype_digit($templateId)) {
                // Salin dari papan templat pengguna
                $srcBoardId = (int) $templateId;
                if (tp_get_board_role($srcBoardId, $user['id']) !== null) {
                    $srcLists = $pdo->prepare('SELECT * FROM teknoplan_lists WHERE board_id = ? AND is_archived = 0 ORDER BY position ASC');
                    $srcLists->execute([$srcBoardId]);
                    foreach ($srcLists->fetchAll() as $sl) {
                        $pdo->prepare('INSERT INTO teknoplan_lists (board_id, title, position, is_archived, created_at) VALUES (?, ?, ?, 0, ?)')
                            ->execute([$boardId, $sl['title'], (float) $sl['position'], $now]);
                        $newListId = tp_db_last_id($pdo, 'teknoplan_lists');

                        $srcCards = $pdo->prepare('SELECT * FROM teknoplan_cards WHERE list_id = ? AND is_archived = 0 ORDER BY position ASC');
                        $srcCards->execute([(int) $sl['id']]);
                        foreach ($srcCards->fetchAll() as $sc) {
                            $pdo->prepare(
                                'INSERT INTO teknoplan_cards (board_id, list_id, created_by, title, description, position, cover_type, cover_value, cover_size, created_at, updated_at)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                            )->execute([
                                $boardId, $newListId, $user['id'], $sc['title'], $sc['description'],
                                (float) $sc['position'], $sc['cover_type'], $sc['cover_value'], $sc['cover_size'] ?? 'header', $now, $now
                            ]);
                        }
                    }
                }
            } else {
                // Default 3 kolom dasar agar papan langsung siap pakai
                foreach (['Akan Dikerjakan', 'Sedang Berjalan', 'Selesai'] as $idx => $defaultTitle) {
                    $pdo->prepare('INSERT INTO teknoplan_lists (board_id, title, position, is_archived, created_at) VALUES (?, ?, ?, 0, ?)')
                        ->execute([$boardId, $defaultTitle, ($idx + 1) * 1000.0, $now]);
                }
            }

            tp_log_activity($boardId, null, $user['id'], 'membuat papan "' . $title . '"');
            $pdo->commit();

            tp_json_ok([
                'board' => [
                    'id' => $boardId,
                    'workspace_id' => $wsId,
                    'title' => $title,
                    'slug' => $slug,
                    'visibility' => $visibility,
                    'bg_type' => $bgType,
                    'bg_value' => $bgValue,
                    'url' => tp_url('/board/' . $slug),
                ],
            ], 201);

        case 'update':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $boardId = (int) ($body['board_id'] ?? 0);
            tp_require_board_role($boardId, $user['id'], ['admin']);

            $fields = [];
            $params = [];
            if (isset($body['title'])) {
                $t = trim((string) $body['title']);
                if (mb_strlen($t) < 2 || mb_strlen($t) > 160) {
                    tp_json_error('Judul papan harus 2-160 karakter.', 422);
                }
                $fields[] = 'title = ?';
                $params[] = $t;
            }
            if (array_key_exists('description', $body)) {
                $fields[] = 'description = ?';
                $params[] = trim((string) $body['description']);
            }
            if (isset($body['visibility']) && in_array($body['visibility'], ['private', 'workspace', 'public'], true)) {
                $fields[] = 'visibility = ?';
                $params[] = $body['visibility'];
            }
            if (isset($body['bg_type']) && in_array($body['bg_type'], ['color', 'gradient', 'image'], true)) {
                $fields[] = 'bg_type = ?';
                $params[] = $body['bg_type'];
            }
            if (isset($body['bg_value'])) {
                $fields[] = 'bg_value = ?';
                $params[] = trim((string) $body['bg_value']);
            }
            if (!$fields) {
                tp_json_error('Tidak ada perubahan yang dikirim.', 422);
            }
            $fields[] = 'updated_at = ?';
            $params[] = tp_now();
            $params[] = $boardId;

            $pdo->prepare('UPDATE teknoplan_boards SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);
            tp_log_activity($boardId, null, $user['id'], 'memperbarui pengaturan papan');
            tp_json_ok(['updated' => true]);

        case 'toggle_star':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $boardId = (int) ($body['board_id'] ?? 0);
            $role = tp_require_board_role($boardId, $user['id'], ['admin', 'member', 'observer']);

            $stmt = $pdo->prepare('SELECT is_starred FROM teknoplan_board_members WHERE board_id = ? AND user_id = ?');
            $stmt->execute([$boardId, $user['id']]);
            $row = $stmt->fetch();
            if ($row) {
                $next = tp_to_bool($row['is_starred']) ? 0 : 1;
                $pdo->prepare('UPDATE teknoplan_board_members SET is_starred = ? WHERE board_id = ? AND user_id = ?')
                    ->execute([$next, $boardId, $user['id']]);
            } else {
                $next = 1;
                $pdo->prepare('INSERT INTO teknoplan_board_members (board_id, user_id, role, is_starred, last_viewed_at) VALUES (?, ?, ?, 1, ?)')
                    ->execute([$boardId, $user['id'], $role, tp_now()]);
            }
            tp_json_ok(['is_starred' => (bool) $next]);

        case 'close_reopen':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $boardId = (int) ($body['board_id'] ?? 0);
            $isClosed = tp_to_bool($body['is_closed'] ?? true) ? 1 : 0;
            tp_require_board_role($boardId, $user['id'], ['admin']);

            $pdo->prepare('UPDATE teknoplan_boards SET is_closed = ?, updated_at = ? WHERE id = ?')
                ->execute([$isClosed, tp_now(), $boardId]);
            tp_log_activity($boardId, null, $user['id'], $isClosed ? 'menutup papan' : 'membuka kembali papan');
            tp_json_ok(['is_closed' => (bool) $isClosed]);

        case 'save_as_template':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $boardId = (int) ($body['board_id'] ?? 0);
            $isTemplate = tp_to_bool($body['is_template'] ?? true) ? 1 : 0;
            tp_require_board_role($boardId, $user['id'], ['admin']);

            $pdo->prepare('UPDATE teknoplan_boards SET is_template = ?, updated_at = ? WHERE id = ?')
                ->execute([$isTemplate, tp_now(), $boardId]);
            tp_json_ok(['is_template' => (bool) $isTemplate]);

        case 'manage_member':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $boardId = (int) ($body['board_id'] ?? 0);
            $role = (string) ($body['role'] ?? 'member');
            tp_require_board_role($boardId, $user['id'], ['admin']);

            $targetId = (int) ($body['user_id'] ?? 0);
            if ($targetId === 0 && !empty($body['identity'])) {
                $identity = strtolower(trim((string) $body['identity']));
                $uStmt = $pdo->prepare('SELECT id, username, email, full_name, avatar_url, avatar_color FROM teknoplan_users WHERE LOWER(username) = ? OR LOWER(email) = ? LIMIT 1');
                $uStmt->execute([$identity, $identity]);
                $targetUser = $uStmt->fetch();
                if (!$targetUser) {
                    tp_json_error('Pengguna tidak ditemukan.', 404);
                }
                $targetId = (int) $targetUser['id'];
            } else {
                $uStmt = $pdo->prepare('SELECT id, username, email, full_name, avatar_url, avatar_color FROM teknoplan_users WHERE id = ? LIMIT 1');
                $uStmt->execute([$targetId]);
                $targetUser = $uStmt->fetch();
                if (!$targetUser) {
                    tp_json_error('Pengguna tidak ditemukan.', 404);
                }
            }

            if ($role === 'remove') {
                $adminCnt = (int) $pdo->query("SELECT COUNT(*) FROM teknoplan_board_members WHERE board_id = {$boardId} AND role = 'admin'")->fetchColumn();
                $cur = tp_get_board_role($boardId, $targetId);
                if ($cur === 'admin' && $adminCnt <= 1) {
                    tp_json_error('Papan harus memiliki minimal satu Admin.', 422);
                }
                $pdo->prepare('DELETE FROM teknoplan_board_members WHERE board_id = ? AND user_id = ?')->execute([$boardId, $targetId]);
                tp_json_ok(['removed' => true, 'user_id' => $targetId]);
            }

            if (!in_array($role, ['admin', 'member', 'observer'], true)) {
                tp_json_error('Peran papan tidak valid.', 422);
            }

            $chk = $pdo->prepare('SELECT role FROM teknoplan_board_members WHERE board_id = ? AND user_id = ?');
            $chk->execute([$boardId, $targetId]);
            if ($chk->fetch()) {
                $pdo->prepare('UPDATE teknoplan_board_members SET role = ? WHERE board_id = ? AND user_id = ?')
                    ->execute([$role, $boardId, $targetId]);
            } else {
                $pdo->prepare('INSERT INTO teknoplan_board_members (board_id, user_id, role, is_starred) VALUES (?, ?, ?, 0)')
                    ->execute([$boardId, $targetId, $role]);
                $bTitle = (string) $pdo->query("SELECT title FROM teknoplan_boards WHERE id = {$boardId}")->fetchColumn();
                tp_create_notification($targetId, $user['id'], $boardId, null, 'invited', $user['full_name'] . ' menambahkan Anda ke papan "' . $bTitle . '" sebagai ' . $role . '.');
            }
            tp_log_activity($boardId, null, $user['id'], 'mengatur peran ' . $targetUser['full_name'] . ' menjadi ' . $role);
            $targetUser['id'] = $targetId;
            $targetUser['role'] = $role;
            tp_json_ok(['member' => $targetUser]);

        case 'save_label':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $boardId = (int) ($body['board_id'] ?? 0);
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);

            $labelId = (int) ($body['label_id'] ?? 0);
            $name = trim((string) ($body['name'] ?? ''));
            $colorHex = trim((string) ($body['color_hex'] ?? '#ce7c8a'));
            $pattern = trim((string) ($body['pattern_type'] ?? 'solid'));
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $colorHex)) {
                $colorHex = '#ce7c8a';
            }

            if ($labelId > 0) {
                $pdo->prepare('UPDATE teknoplan_board_labels SET name = ?, color_hex = ?, pattern_type = ? WHERE id = ? AND board_id = ?')
                    ->execute([$name, $colorHex, $pattern, $labelId, $boardId]);
            } else {
                $pdo->prepare('INSERT INTO teknoplan_board_labels (board_id, name, color_hex, pattern_type) VALUES (?, ?, ?, ?)')
                    ->execute([$boardId, $name, $colorHex, $pattern]);
                $labelId = tp_db_last_id($pdo, 'teknoplan_board_labels');
            }
            tp_json_ok(['label' => ['id' => $labelId, 'board_id' => $boardId, 'name' => $name, 'color_hex' => $colorHex, 'pattern_type' => $pattern]]);

        case 'delete_label':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $boardId = (int) ($body['board_id'] ?? 0);
            $labelId = (int) ($body['label_id'] ?? 0);
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);
            $pdo->prepare('DELETE FROM teknoplan_board_labels WHERE id = ? AND board_id = ?')->execute([$labelId, $boardId]);
            tp_json_ok(['deleted' => true]);

        case 'save_custom_field':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $boardId = (int) ($body['board_id'] ?? 0);
            tp_require_board_role($boardId, $user['id'], ['admin']);

            $fieldId = (int) ($body['field_id'] ?? 0);
            $name = trim((string) ($body['name'] ?? ''));
            $fieldType = (string) ($body['field_type'] ?? 'text');
            $options = is_array($body['options'] ?? null) ? $body['options'] : [];

            if ($name === '' || mb_strlen($name) > 80) {
                tp_json_error('Nama Custom Field harus 1-80 karakter.', 422);
            }
            if (!in_array($fieldType, ['text', 'number', 'date', 'checkbox', 'dropdown'], true)) {
                tp_json_error('Tipe Custom Field tidak valid.', 422);
            }
            $optionsJson = $fieldType === 'dropdown' ? json_encode(array_values($options), JSON_UNESCAPED_UNICODE) : null;

            if ($fieldId > 0) {
                $pdo->prepare('UPDATE teknoplan_custom_fields SET name = ?, field_type = ?, options_json = ? WHERE id = ? AND board_id = ?')
                    ->execute([$name, $fieldType, $optionsJson, $fieldId, $boardId]);
            } else {
                $maxPos = (float) ($pdo->query("SELECT COALESCE(MAX(position), 0) FROM teknoplan_custom_fields WHERE board_id = {$boardId}")->fetchColumn() ?: 0);
                $pdo->prepare('INSERT INTO teknoplan_custom_fields (board_id, name, field_type, options_json, position) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$boardId, $name, $fieldType, $optionsJson, $maxPos + 1000.0]);
                $fieldId = tp_db_last_id($pdo, 'teknoplan_custom_fields');
            }

            tp_json_ok([
                'custom_field' => [
                    'id' => $fieldId,
                    'board_id' => $boardId,
                    'name' => $name,
                    'field_type' => $fieldType,
                    'options' => $options,
                ],
            ]);

        case 'delete_custom_field':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $boardId = (int) ($body['board_id'] ?? 0);
            $fieldId = (int) ($body['field_id'] ?? 0);
            tp_require_board_role($boardId, $user['id'], ['admin']);
            $pdo->prepare('DELETE FROM teknoplan_custom_fields WHERE id = ? AND board_id = ?')->execute([$fieldId, $boardId]);
            tp_json_ok(['deleted' => true]);

        default:
            tp_json_error('Aksi Board tidak dikenal.', 404);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    tp_json_error('Kesalahan server: ' . $e->getMessage(), 500);
}
