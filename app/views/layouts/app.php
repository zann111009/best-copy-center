<?php
$currentUser = Auth::user();
$flashes = pull_flashes();
$isAdmin = Auth::isAdmin();
$roleLabel = $isAdmin ? 'Administrator' : 'Kasir';
$homeUrl = $isAdmin ? url('dashboard') : url('kasir/beranda');
$pageScript = $pageScript ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <meta name="theme-color" content="#12295b">
    <title><?= e($pageTitle ?? APP_NAME) ?> &middot; <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= e(asset('images/logo.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/css/app.css') ?>">
</head>
<body class="app-body" data-route="<?= e(current_route()) ?>">
<?php require BASE_PATH . '/app/views/partials/icons.php'; ?>

<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="sidebar-brand" href="<?= e($homeUrl) ?>">
            <img src="<?= e(asset('images/logo.png')) ?>" alt="Logo TEFA MPLB SMKN 1 Ciamis">
            <span class="sidebar-brand-text">
                <strong>Best Copy Center</strong>
                <small>Tefa MPLB</small>
            </span>
        </a>

        <nav class="sidebar-nav" aria-label="Navigasi utama">
            <a class="nav-item<?= nav_active('dashboard') ?><?= $isAdmin ? '' : ' nav-item-alt' ?>" href="<?= e($isAdmin ? url('dashboard') : url('kasir/beranda')) ?>">
                <?= icon('home') ?><span>Beranda</span>
            </a>
            <a class="nav-item<?= nav_active('kasir') ?>" href="<?= e(url('kasir')) ?>">
                <?= icon('cash-register') ?><span>Kasir</span>
            </a>
            <a class="nav-item<?= nav_active('transactions') ?>" href="<?= e(url('transactions')) ?>">
                <?= icon('receipt') ?><span>Transaksi</span>
            </a>
            <?php if ($isAdmin): ?>
            <a class="nav-item<?= nav_active('reports') ?>" href="<?= e(url('reports')) ?>">
                <?= icon('chart') ?><span>Laporan</span>
            </a>

            <div class="nav-label">Master Data</div>
            <a class="nav-item<?= nav_active('products') ?>" href="<?= e(url('products')) ?>">
                <?= icon('box') ?><span>Produk</span>
            </a>
            <a class="nav-item<?= nav_active('categories') ?>" href="<?= e(url('categories')) ?>">
                <?= icon('tags') ?><span>Kategori</span>
            </a>
            <a class="nav-item<?= nav_active('users') ?>" href="<?= e(url('users')) ?>">
                <?= icon('users') ?><span>Pengguna</span>
            </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-foot">
            <div class="sidebar-foot-line"></div>
            <div class="sidebar-foot-info">
                <span>TEFA MPLB</span>
                <small>SMKN 1 Ciamis</small>
            </div>
        </div>
    </aside>

    <div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

    <div class="app-main">
        <header class="topbar">
            <button class="icon-button mobile-menu-btn" type="button" id="sidebarToggle" aria-label="Buka menu">
                <?= icon('menu') ?>
            </button>

            <div class="topbar-right">
                <div class="user-menu" id="userMenu">
                    <button class="user-trigger" type="button" id="userMenuButton" aria-haspopup="true" aria-expanded="false">
                        <span class="avatar avatar-lg"><?= e(initials($currentUser['name'] ?? 'B')) ?></span>
                        <span class="user-trigger-name">
                            <strong><?= e($currentUser['name'] ?? '') ?></strong>
                            <small><?= e($roleLabel) ?></small>
                        </span>
                        <?= icon('chevron-down', 'chevron') ?>
                    </button>
                    <div class="user-dropdown" id="userDropdown" role="menu">
                        <div class="user-dropdown-head">
                            <span class="avatar"><?= e(initials($currentUser['name'] ?? 'B')) ?></span>
                            <div>
                                <strong><?= e($currentUser['name'] ?? '') ?></strong>
                                <small><?= e($roleLabel) ?> &middot; @<?= e($currentUser['username'] ?? '') ?></small>
                            </div>
                        </div>
                        <a href="<?= e(url('profile')) ?>" class="dropdown-item" role="menuitem">
                            <?= icon('user') ?><span>Profil Saya</span>
                        </a>
                        <button type="button" class="dropdown-item" data-open-modal="aboutModal" role="menuitem">
                            <?= icon('info') ?><span>Tentang Aplikasi</span>
                        </button>
                        <div class="dropdown-separator"></div>
                        <button type="button" class="dropdown-item dropdown-item-danger" data-open-modal="logoutModal" role="menuitem">
                            <?= icon('logout') ?><span>Logout</span>
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <main class="content">
            <?= $content ?>
        </main>
    </div>
</div>

<!-- Modal Logout -->
<div class="modal" id="logoutModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="logoutTitle">
    <div class="modal-overlay" data-close-modal></div>
    <div class="modal-dialog logout-dialog">
        <div class="logout-icon"><?= icon('logout') ?></div>
        <h2 id="logoutTitle">Logout</h2>
        <p>Apakah Anda yakin ingin keluar dari aplikasi?</p>
        <div class="logout-actions">
            <button type="button" class="btn btn-ghost-blue" data-close-modal>Batal</button>
            <form method="post" action="<?= e(url('logout')) ?>" id="logoutForm">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-primary btn-pill">Logout</button>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tentang -->
<div class="modal" id="aboutModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="aboutTitle">
    <div class="modal-overlay" data-close-modal></div>
    <div class="modal-dialog about-dialog">
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup"><?= icon('x') ?></button>
        <img src="<?= e(asset('images/logo.png')) ?>" alt="Logo TEFA MPLB" class="about-logo">
        <h2 id="aboutTitle">Best Copy Center</h2>
        <p class="about-sub">TEFA MPLB &middot; SMKN 1 Ciamis</p>
        <p class="about-text">Sistem kasir dan pengelolaan penjualan barang serta jasa Teaching Factory Manajemen Perkantoran dan Layanan Bisnis SMKN 1 Ciamis.</p>
        <div class="about-meta">
            <span>Versi 1.0.0</span>
            <span>&copy; <?= date('Y') ?> TEFA MPLB</span>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi generik -->
<div class="modal" id="confirmModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
    <div class="modal-overlay" data-confirm-cancel></div>
    <div class="modal-dialog confirm-dialog">
        <div class="confirm-icon" id="confirmIcon"><?= icon('alert') ?></div>
        <h2 id="confirmTitle">Konfirmasi</h2>
        <p id="confirmMessage">Apakah Anda yakin?</p>
        <div class="confirm-actions">
            <button type="button" class="btn btn-secondary" data-confirm-cancel>Batal</button>
            <button type="button" class="btn btn-danger" id="confirmButton">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

<div class="toast-wrap" id="toastWrap" aria-live="polite" aria-atomic="true"></div>

<script>
window.BCC = {
    baseUrl: <?= json_encode(BASE_URL, JSON_UNESCAPED_UNICODE) ?>,
    csrf: <?= json_encode(Csrf::token()) ?>,
    user: <?= json_encode([
        'id' => (int) ($currentUser['id'] ?? 0),
        'name' => $currentUser['name'] ?? '',
        'role' => $currentUser['role'] ?? '',
    ], JSON_UNESCAPED_UNICODE) ?>,
    route: <?= json_encode(current_route()) ?>,
    flashes: <?= json_encode($flashes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
};
</script>
<script src="<?= e(asset('js/app.js')) ?>?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/js/app.js') ?>"></script>
<?php if ($pageScript): ?>
<script src="<?= e(asset('js/' . $pageScript)) ?>?v=<?= (int) @filemtime(BASE_PATH . '/public/assets/js/' . $pageScript) ?>"></script>
<?php endif; ?>
</body>
</html>
