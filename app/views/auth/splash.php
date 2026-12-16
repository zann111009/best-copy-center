<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Best Copy Center &middot; TEFA MPLB SMKN 1 Ciamis</title>
    <link rel="icon" type="image/png" href="<?= e(asset('images/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/css/app.css') ?>">
</head>
<body class="splash-body" style="background-image:url('<?= e(asset('images/splash-bg.png')) ?>')">
    <div class="splash-overlay"></div>
    <main class="splash-content">
        <img src="<?= e(asset('images/logo.png')) ?>" alt="Logo TEFA MPLB SMKN 1 Ciamis" class="splash-logo">
        <h1>Best Copy Center</h1>
        <div class="splash-pill">
            <span class="splash-line"></span>
            <span>Tefa MPLB</span>
            <span class="splash-line"></span>
        </div>
        <p class="splash-school">SMK NEGERI 1 CIAMIS</p>
        <a class="splash-enter" href="<?= e(url('login')) ?>">
            Masuk ke aplikasi
            <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
        </a>
        <div class="splash-loader" aria-hidden="true"><span></span></div>
        <p class="splash-loading-text">Menyiapkan Best Copy Center…</p>
    </main>
    <div class="splash-footer">Teaching Factory &middot; Manajemen Perkantoran dan Layanan Bisnis</div>
    <script>
        setTimeout(function () {
            window.location.href = <?= json_encode(url('login'), JSON_UNESCAPED_UNICODE) ?>;
        }, 3200);
    </script>
</body>
</html>
