<?php
declare(strict_types=1);
$extraScripts = $extraScripts ?? [];
?>
<script src="<?= tp_sanitize(tp_url('/assets/js/app.js')) ?>?v=<?= tp_sanitize(APP_VERSION) ?>"></script>
<?php foreach ($extraScripts as $script): ?>
<script src="<?= tp_sanitize(tp_url('/assets/js/' . $script)) ?>?v=<?= tp_sanitize(APP_VERSION) ?>"></script>
<?php endforeach; ?>
</body>
</html>
