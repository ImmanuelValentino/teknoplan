<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/security.php';

$user = tp_require_auth(true);
$action = (string) ($_GET['action'] ?? 'list');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$pdo = tp_db();

try {
    if ($action === 'list') {
        $boardId = (int) ($_GET['board_id'] ?? 0);
        tp_require_board_role($boardId, $user['id'], ['admin', 'member', 'observer']);
        $stmt = $pdo->prepare('SELECT * FROM teknoplan_automation_rules WHERE board_id = ? ORDER BY id ASC');
        $stmt->execute([$boardId]);
        $rules = $stmt->fetchAll();
        foreach ($rules as &$r) {
            $r['id'] = (int) $r['id'];
            $r['is_active'] = tp_to_bool($r['is_active']);
            $r['trigger_config'] = json_decode((string) $r['trigger_config_json'], true) ?: [];
            $r['action_config'] = json_decode((string) $r['action_config_json'], true) ?: [];
        }
        unset($r);
        tp_json_ok(['rules' => $rules]);
    }

    if ($method !== 'POST') {
        tp_json_error('Metode tidak diizinkan.', 405);
    }
    tp_verify_csrf();
    $body = tp_read_json_body();

    switch ($action) {
        case 'save_rule':
            $boardId = (int) ($body['board_id'] ?? 0);
            tp_require_board_role($boardId, $user['id'], ['admin']);

            $ruleId = (int) ($body['rule_id'] ?? 0);
            $name = trim((string) ($body['name'] ?? ''));
            $triggerType = (string) ($body['trigger_type'] ?? '');
            $actionType = (string) ($body['action_type'] ?? '');
            $triggerConfig = is_array($body['trigger_config'] ?? null) ? $body['trigger_config'] : [];
            $actionConfig = is_array($body['action_config'] ?? null) ? $body['action_config'] : [];
            $isActive = isset($body['is_active']) ? (tp_to_bool($body['is_active']) ? 1 : 0) : 1;

            if ($name === '' || mb_strlen($name) > 120) {
                tp_json_error('Nama aturan otomasi harus 1-120 karakter.', 422);
            }
            if (!in_array($triggerType, ['card_moved_to_list', 'card_created', 'checklist_completed'], true)) {
                tp_json_error('Jenis pemicu otomasi tidak valid.', 422);
            }
            if (!in_array($actionType, ['mark_due_complete', 'add_label', 'assign_member', 'move_to_list'], true)) {
                tp_json_error('Jenis aksi otomasi tidak valid.', 422);
            }

            $tJson = json_encode($triggerConfig, JSON_UNESCAPED_UNICODE);
            $aJson = json_encode($actionConfig, JSON_UNESCAPED_UNICODE);

            if ($ruleId > 0) {
                $pdo->prepare(
                    'UPDATE teknoplan_automation_rules SET name = ?, trigger_type = ?, trigger_config_json = ?, action_type = ?, action_config_json = ?, is_active = ? WHERE id = ? AND board_id = ?'
                )->execute([$name, $triggerType, $tJson, $actionType, $aJson, $isActive, $ruleId, $boardId]);
            } else {
                $pdo->prepare(
                    'INSERT INTO teknoplan_automation_rules (board_id, name, trigger_type, trigger_config_json, action_type, action_config_json, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)'
                )->execute([$boardId, $name, $triggerType, $tJson, $actionType, $aJson, $isActive]);
                $ruleId = tp_db_last_id($pdo, 'teknoplan_automation_rules');
            }

            tp_log_activity($boardId, null, $user['id'], 'menyimpan aturan otomasi "' . $name . '"');
            tp_json_ok([
                'rule' => [
                    'id' => $ruleId,
                    'board_id' => $boardId,
                    'name' => $name,
                    'trigger_type' => $triggerType,
                    'trigger_config' => $triggerConfig,
                    'action_type' => $actionType,
                    'action_config' => $actionConfig,
                    'is_active' => (bool) $isActive,
                ],
            ], 201);

        case 'toggle_rule':
            $ruleId = (int) ($body['rule_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT board_id, is_active FROM teknoplan_automation_rules WHERE id = ?');
            $stmt->execute([$ruleId]);
            $rule = $stmt->fetch();
            if (!$rule) {
                tp_json_error('Aturan otomasi tidak ditemukan.', 404);
            }
            tp_require_board_role((int) $rule['board_id'], $user['id'], ['admin']);
            $next = tp_to_bool($rule['is_active']) ? 0 : 1;
            $pdo->prepare('UPDATE teknoplan_automation_rules SET is_active = ? WHERE id = ?')->execute([$next, $ruleId]);
            tp_json_ok(['id' => $ruleId, 'is_active' => (bool) $next]);

        case 'delete_rule':
            $ruleId = (int) ($body['rule_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT board_id FROM teknoplan_automation_rules WHERE id = ?');
            $stmt->execute([$ruleId]);
            $rule = $stmt->fetch();
            if (!$rule) {
                tp_json_error('Aturan otomasi tidak ditemukan.', 404);
            }
            tp_require_board_role((int) $rule['board_id'], $user['id'], ['admin']);
            $pdo->prepare('DELETE FROM teknoplan_automation_rules WHERE id = ?')->execute([$ruleId]);
            tp_json_ok(['deleted' => true]);

        default:
            tp_json_error('Aksi otomasi tidak dikenal.', 404);
    }
} catch (Throwable $e) {
    tp_json_error('Kesalahan server: ' . $e->getMessage(), 500);
}
