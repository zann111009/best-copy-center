<?php
$errorMessage = $errorMessage ?? 'Terjadi kesalahan pada server.';
$errorFile = $errorFile ?? '';
$errorDetails = $errorDetails ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terjadi Kesalahan &middot; <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= e(asset('images/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="error-body">
    <div class="error-card error-card-wide">
        <img src="<?= e(asset('images/logo.png')) ?>" alt="Logo TEFA MPLB" class="error-logo">
        <span class="error-code">500</span>
        <h1>Terjadi kesalahan</h1>
        <p><?= e($errorMessage) ?></p>
        <div class="error-help">
            <strong>Yang dapat dilakukan:</strong>
            <ul>
                <li>Pastikan Apache dan MySQL pada XAMPP sudah berjalan.</li>
                <li>Pastikan database <code>best_copy_center</code> sudah diimpor.</li>
                <li>Periksa konfigurasi koneksi di <code>config/database.php</code>.</li>
                <li>Lihat detail log di <code>storage/logs/app.log</code>.</li>
            </ul>
        </div>
        <?php if (APP_DEBUG && $errorFile): ?>
            <details class="error-trace">
                <summary>Detail teknis (mode pengembangan)</summary>
                <p><strong>Lokasi:</strong> <?= e($errorFile) ?></p>
                <pre><?= e($errorDetails) ?></pre>
            </details>
        <?php endif; ?>
        <div class="error-actions">
            <a href="<?= e(url(Auth::check() ? (Auth::isAdmin() ? 'dashboard' : 'kasir/beranda') : 'login')) ?>" class="btn btn-primary">Kembali</a>
            <button type="button" class="btn btn-secondary" onclick="window.location.reload()">Muat Ulang</button>
        </div>
    </div>
</body>
</html>
