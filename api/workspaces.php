<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/security.php';

$user = tp_require_auth(true);
$action = (string) ($_GET['action'] ?? 'list');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = tp_db();

try {
    switch ($action) {
        case 'list':
            $stmt = $pdo->prepare(
                'SELECT w.id, w.owner_id, w.name, w.slug, w.description, w.created_at, wm.role AS my_role
                 FROM teknoplan_workspaces w
                 INNER JOIN teknoplan_workspace_members wm ON wm.workspace_id = w.id
                 WHERE wm.user_id = ?
                 ORDER BY w.created_at ASC'
            );
            $stmt->execute([$user['id']]);
            $workspaces = $stmt->fetchAll();

            $wsIds = array_map(fn($w) => (int) $w['id'], $workspaces);
            $membersByWs = [];
            if ($wsIds) {
                $in = implode(',', array_fill(0, count($wsIds), '?'));
                $mStmt = $pdo->prepare(
                    "SELECT wm.workspace_id, wm.role, wm.joined_at, u.id, u.username, u.email, u.full_name, u.avatar_url, u.avatar_color
                     FROM teknoplan_workspace_members wm
                     INNER JOIN teknoplan_users u ON u.id = wm.user_id
                     WHERE wm.workspace_id IN ({$in})
                     ORDER BY wm.role ASC, u.full_name ASC"
                );
                $mStmt->execute($wsIds);
                foreach ($mStmt->fetchAll() as $m) {
                    $wid = (int) $m['workspace_id'];
                    $m['id'] = (int) $m['id'];
                    $membersByWs[$wid][] = $m;
                }
            }

            foreach ($workspaces as &$ws) {
                $ws['id'] = (int) $ws['id'];
                $ws['owner_id'] = (int) $ws['owner_id'];
                $ws['members'] = $membersByWs[$ws['id']] ?? [];
            }
            unset($ws);

            tp_json_ok(['workspaces' => $workspaces]);

        case 'create':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $name = trim((string) ($body['name'] ?? ''));
            $description = trim((string) ($body['description'] ?? ''));
            if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
                tp_json_error('Nama Workspace harus 2 hingga 120 karakter.', 422);
            }

            $slug = tp_unique_slug($pdo, 'teknoplan_workspaces', $name);
            $now = tp_now();
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO teknoplan_workspaces (owner_id, name, slug, description, created_at) VALUES (?, ?, ?, ?, ?)')
                ->execute([$user['id'], $name, $slug, $description !== '' ? $description : null, $now]);
            $wsId = tp_db_last_id($pdo, 'teknoplan_workspaces');
            $pdo->prepare('INSERT INTO teknoplan_workspace_members (workspace_id, user_id, role, joined_at) VALUES (?, ?, ?, ?)')
                ->execute([$wsId, $user['id'], 'admin', $now]);
            $pdo->commit();

            tp_json_ok([
                'workspace' => [
                    'id' => $wsId,
                    'owner_id' => $user['id'],
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'my_role' => 'admin',
                ],
            ], 201);

        case 'update':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $wsId = (int) ($body['workspace_id'] ?? 0);
            tp_require_workspace_role($wsId, $user['id'], ['admin']);
            $name = trim((string) ($body['name'] ?? ''));
            $description = trim((string) ($body['description'] ?? ''));
            if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
                tp_json_error('Nama Workspace harus 2 hingga 120 karakter.', 422);
            }
            $pdo->prepare('UPDATE teknoplan_workspaces SET name = ?, description = ? WHERE id = ?')
                ->execute([$name, $description !== '' ? $description : null, $wsId]);
            tp_json_ok(['id' => $wsId, 'name' => $name, 'description' => $description]);

        case 'invite_member':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $wsId = (int) ($body['workspace_id'] ?? 0);
            $identity = strtolower(trim((string) ($body['identity'] ?? '')));
            $role = in_array((string) ($body['role'] ?? 'member'), ['admin', 'member'], true)
                ? (string) $body['role']
                : 'member';

            tp_require_workspace_role($wsId, $user['id'], ['admin']);
            if ($identity === '') {
                tp_json_error('Masukkan username atau email pengguna yang akan diundang.', 422);
            }

            $uStmt = $pdo->prepare('SELECT id, username, email, full_name, avatar_url, avatar_color FROM teknoplan_users WHERE LOWER(username) = ? OR LOWER(email) = ? LIMIT 1');
            $uStmt->execute([$identity, $identity]);
            $target = $uStmt->fetch();
            if (!$target) {
                tp_json_error('Pengguna dengan username atau email tersebut belum terdaftar di Teknoplan.', 404);
            }
            $targetId = (int) $target['id'];

            $chk = $pdo->prepare('SELECT role FROM teknoplan_workspace_members WHERE workspace_id = ? AND user_id = ?');
            $chk->execute([$wsId, $targetId]);
            if ($chk->fetch()) {
                tp_json_error('Pengguna tersebut sudah menjadi anggota Workspace ini.', 409);
            }

            $pdo->prepare('INSERT INTO teknoplan_workspace_members (workspace_id, user_id, role, joined_at) VALUES (?, ?, ?, ?)')
                ->execute([$wsId, $targetId, $role, tp_now()]);

            $wsName = (string) $pdo->query("SELECT name FROM teknoplan_workspaces WHERE id = {$wsId}")->fetchColumn();
            tp_create_notification($targetId, $user['id'], null, null, 'invited', $user['full_name'] . ' mengundang Anda ke Workspace "' . $wsName . '" sebagai ' . $role . '.');

            $target['id'] = $targetId;
            $target['role'] = $role;
            tp_json_ok(['member' => $target], 201);

        case 'update_member_role':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $wsId = (int) ($body['workspace_id'] ?? 0);
            $targetId = (int) ($body['user_id'] ?? 0);
            $role = (string) ($body['role'] ?? 'member');
            if (!in_array($role, ['admin', 'member'], true)) {
                tp_json_error('Peran Workspace tidak valid.', 422);
            }
            tp_require_workspace_role($wsId, $user['id'], ['admin']);

            if ($role === 'member') {
                $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM teknoplan_workspace_members WHERE workspace_id = {$wsId} AND role = 'admin'")->fetchColumn();
                $curRole = tp_get_workspace_role($wsId, $targetId);
                if ($curRole === 'admin' && $adminCount <= 1) {
                    tp_json_error('Workspace harus memiliki minimal satu Admin.', 422);
                }
            }

            $pdo->prepare('UPDATE teknoplan_workspace_members SET role = ? WHERE workspace_id = ? AND user_id = ?')
                ->execute([$role, $wsId, $targetId]);
            tp_json_ok(['workspace_id' => $wsId, 'user_id' => $targetId, 'role' => $role]);

        case 'remove_member':
            if ($method !== 'POST') {
                tp_json_error('Metode tidak diizinkan.', 405);
            }
            tp_verify_csrf();
            $body = tp_read_json_body();
            $wsId = (int) ($body['workspace_id'] ?? 0);
            $targetId = (int) ($body['user_id'] ?? 0);
            if ($targetId !== $user['id']) {
                tp_require_workspace_role($wsId, $user['id'], ['admin']);
            }
            $wsOwner = (int) $pdo->query("SELECT owner_id FROM teknoplan_workspaces WHERE id = {$wsId}")->fetchColumn();
            if ($targetId === $wsOwner) {
                tp_json_error('Pemilik utama Workspace tidak dapat dikeluarkan.', 422);
            }
            $pdo->prepare('DELETE FROM teknoplan_workspace_members WHERE workspace_id = ? AND user_id = ?')
                ->execute([$wsId, $targetId]);
            tp_json_ok(['removed' => true]);

        default:
            tp_json_error('Aksi Workspace tidak dikenal.', 404);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    tp_json_error('Kesalahan server: ' . $e->getMessage(), 500);
}
