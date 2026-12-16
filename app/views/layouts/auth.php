<?php
$flashes = pull_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <meta name="theme-color" content="#0f4cb8">
    <title><?= e($pageTitle ?? 'Login') ?> &middot; <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= e(asset('images/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/css/app.css') ?>">
</head>
<body class="auth-body">
<?php require BASE_PATH . '/app/views/partials/icons.php'; ?>
<?= $content ?>
<script>
window.BCC = {
    baseUrl: <?= json_encode(BASE_URL, JSON_UNESCAPED_UNICODE) ?>,
    csrf: <?= json_encode(Csrf::token()) ?>,
    flashes: <?= json_encode($flashes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>
};
</script>
<script src="<?= e(asset('js/app.js')) ?>?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/js/app.js') ?>"></script>
</body>
</html>
