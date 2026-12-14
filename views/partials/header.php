<?php
declare(strict_types=1);
require_once __DIR__ . '/svg_icons.php';
$pageTitle = $pageTitle ?? 'Teknoplan - Manajemen Proyek Kanban';
$csrfToken = tp_csrf_token();
$activeUser = tp_current_user();
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= tp_sanitize($pageTitle) ?></title>
    <meta name="csrf-token" content="<?= tp_sanitize($csrfToken) ?>">
    <meta name="base-path" content="<?= tp_sanitize(APP_BASE_PATH) ?>">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('teknoplan-theme');
                document.documentElement.dataset.theme = saved === 'dark' ? 'dark' : 'light';
                if (localStorage.getItem('teknoplan-cb-mode') === '1') {
                    document.documentElement.classList.add('tp-colorblind');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="<?= tp_sanitize(tp_url('/assets/css/teknoplan.css')) ?>?v=<?= tp_sanitize(APP_VERSION) ?>">
</head>
<body data-page="<?= tp_sanitize($bodyPage ?? 'app') ?>">
<script>
    window.TEKNOPLAN_BOOT = <?= json_encode([
        'basePath' => APP_BASE_PATH,
        'csrfToken' => $csrfToken,
        'user' => $activeUser,
        'boardBgs' => TEKNOPLAN_BOARD_BGS,
        'defaultLabels' => TEKNOPLAN_DEFAULT_LABELS,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
