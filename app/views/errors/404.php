<?php $message = $message ?? 'Halaman tidak ditemukan.'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 &middot; <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= e(asset('images/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="error-body">
    <div class="error-card">
        <img src="<?= e(asset('images/logo.png')) ?>" alt="Logo TEFA MPLB" class="error-logo">
        <span class="error-code">404</span>
        <h1>Halaman tidak ditemukan</h1>
        <p><?= e($message) ?></p>
        <div class="error-actions">
            <?php if (Auth::check()): ?>
                <a href="<?= e(url(Auth::isAdmin() ? 'dashboard' : 'kasir/beranda')) ?>" class="btn btn-primary">Kembali ke Dashboard</a>
            <?php else: ?>
                <a href="<?= e(url('login')) ?>" class="btn btn-primary">Ke Halaman Login</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
