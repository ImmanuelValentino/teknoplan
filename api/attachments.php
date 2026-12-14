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

try {
    switch ($action) {
        case 'upload_file':
            $cardId = (int) ($_POST['card_id'] ?? 0);
            $cStmt = $pdo->prepare('SELECT id, board_id, title FROM teknoplan_cards WHERE id = ?');
            $cStmt->execute([$cardId]);
            $card = $cStmt->fetch();
            if (!$card) {
                tp_json_error('Kartu tidak ditemukan.', 404);
            }
            $boardId = (int) $card['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);

            if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                tp_json_error('Berkas lampiran tidak ditemukan atau gagal diunggah.', 422);
            }
            $file = $_FILES['file'];
            $size = (int) $file['size'];
            if ($size <= 0 || $size > MAX_ATTACHMENT_BYTES) {
                tp_json_error('Ukuran berkas tidak valid atau melebihi batas maksimal 10 MB.', 422);
            }

            $origName = basename((string) $file['name']);
            $origExt = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

            // Validasi MIME asli dengan finfo_file
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file($file['tmp_name']);

            $allowedMimes = [
                'image/jpeg' => ['jpg', 'jpeg'],
                'image/png'  => ['png'],
                'image/webp' => ['webp'],
                'application/pdf' => ['pdf'],
                'text/plain' => ['txt'],
                'application/zip' => ['zip', 'docx', 'xlsx'],
                'application/x-zip-compressed' => ['zip', 'docx', 'xlsx'],
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['xlsx'],
            ];

            if (!isset($allowedMimes[$mime])) {
                tp_json_error('Tipe berkas (' . $mime . ') tidak diizinkan. Gunakan JPG, PNG, WEBP, PDF, DOCX, XLSX, TXT, atau ZIP.', 422);
            }

            $safeExt = in_array($origExt, $allowedMimes[$mime], true) ? $origExt : $allowedMimes[$mime][0];
            $targetDir = TEKNOPLAN_ROOT . '/uploads/cards/' . $boardId;
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $storedName = tp_uuid_v4() . '.' . $safeExt;
            $destPath = $targetDir . '/' . $storedName;
            if (!move_uploaded_file($file['tmp_name'], $destPath)) {
                tp_json_error('Gagal menyimpan lampiran pada direktori server.', 500);
            }

            $relPath = 'uploads/cards/' . $boardId . '/' . $storedName;
            $now = tp_now();
            $pdo->prepare(
                'INSERT INTO teknoplan_attachments (card_id, uploaded_by, type, file_name, file_path_or_url, mime_type, file_size_bytes, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$cardId, $user['id'], 'file', mb_substr($origName, 0, 255), $relPath, $mime, $size, $now]);
            $attId = tp_db_last_id($pdo, 'teknoplan_attachments');

            tp_log_activity($boardId, $cardId, $user['id'], 'melampirkan berkas "' . $origName . '"');
            tp_json_ok([
                'attachment' => [
                    'id' => $attId,
                    'card_id' => $cardId,
                    'type' => 'file',
                    'file_name' => $origName,
                    'file_path_or_url' => $relPath,
                    'mime_type' => $mime,
                    'file_size_bytes' => $size,
                    'created_at' => $now,
                    'uploader_name' => $user['full_name'],
                ],
            ], 201);

        case 'add_link':
            $body = tp_read_json_body();
            $cardId = (int) ($body['card_id'] ?? 0);
            $url = trim((string) ($body['url'] ?? ''));
            $title = trim((string) ($body['title'] ?? ''));

            $cStmt = $pdo->prepare('SELECT id, board_id FROM teknoplan_cards WHERE id = ?');
            $cStmt->execute([$cardId]);
            $card = $cStmt->fetch();
            if (!$card) {
                tp_json_error('Kartu tidak ditemukan.', 404);
            }
            $boardId = (int) $card['board_id'];
            tp_require_board_role($boardId, $user['id'], ['admin', 'member']);

            if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
                tp_json_error('URL tautan tidak valid. Gunakan protokol http:// atau https://.', 422);
            }
            if ($title === '') {
                $title = $url;
            }
            $now = tp_now();
            $pdo->prepare(
                'INSERT INTO teknoplan_attachments (card_id, uploaded_by, type, file_name, file_path_or_url, mime_type, file_size_bytes, created_at)
                 VALUES (?, ?, ?, ?, ?, NULL, NULL, ?)'
            )->execute([$cardId, $user['id'], 'link', mb_substr($title, 0, 255), $url, $now]);
            $attId = tp_db_last_id($pdo, 'teknoplan_attachments');

            tp_log_activity($boardId, $cardId, $user['id'], 'melampirkan tautan "' . $title . '"');
            tp_json_ok([
                'attachment' => [
                    'id' => $attId,
                    'card_id' => $cardId,
                    'type' => 'link',
                    'file_name' => $title,
                    'file_path_or_url' => $url,
                    'mime_type' => null,
                    'file_size_bytes' => null,
                    'created_at' => $now,
                    'uploader_name' => $user['full_name'],
                ],
            ], 201);

        case 'delete':
            $body = tp_read_json_body();
            $attId = (int) ($body['attachment_id'] ?? 0);
            $stmt = $pdo->prepare(
                'SELECT a.*, c.board_id FROM teknoplan_attachments a INNER JOIN teknoplan_cards c ON c.id = a.card_id WHERE a.id = ?'
            );
            $stmt->execute([$attId]);
            $att = $stmt->fetch();
            if (!$att) {
                tp_json_error('Lampiran tidak ditemukan.', 404);
            }
            tp_require_board_role((int) $att['board_id'], $user['id'], ['admin', 'member']);

            if ($att['type'] === 'file' && str_starts_with((string) $att['file_path_or_url'], 'uploads/cards/')) {
                $fullPath = TEKNOPLAN_ROOT . '/' . $att['file_path_or_url'];
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
            $pdo->prepare('DELETE FROM teknoplan_attachments WHERE id = ?')->execute([$attId]);
            tp_json_ok(['deleted' => true]);

        default:
            tp_json_error('Aksi lampiran tidak dikenal.', 404);
    }
} catch (Throwable $e) {
    tp_json_error('Kesalahan server: ' . $e->getMessage(), 500);
}
