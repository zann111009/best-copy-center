<?php
$flashes = pull_flashes();
?>
<main class="auth-wrap">
    <section class="auth-card" aria-label="Form login Best Copy Center">
        <div class="auth-visual">
            <div class="auth-visual-overlay"></div>
            <div class="auth-visual-content">
                <img src="<?= e(asset('images/logo.png')) ?>" alt="Logo TEFA MPLB SMKN 1 Ciamis" class="auth-logo">
                <span class="auth-eyebrow">TEFA MPLB</span>
                <h1>Best Copy Center</h1>
                <p>SMKN 1 CIAMIS</p>
            </div>
            <div class="auth-visual-foot">Teaching Factory &middot; Manajemen Perkantoran dan Layanan Bisnis</div>
        </div>

        <div class="auth-form-side">
            <div class="auth-form-head">
                <h2>LOGIN</h2>
                <p>Laporan Transaksi<br>Tefa MPLB</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <?= icon('alert') ?>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                    <?= icon($flash['type'] === 'success' ? 'check' : 'alert') ?>
                    <span><?= e($flash['message']) ?></span>
                </div>
            <?php endforeach; ?>

            <form method="post" action="<?= e(url('login/proses')) ?>" class="auth-form" id="loginForm" novalidate>
                <?= Csrf::field() ?>

                <div class="form-group">
                    <label for="username">Username<span class="required">*</span></label>
                    <div class="input-icon-wrap">
                        <?= icon('user', 'input-icon') ?>
                        <input type="text" id="username" name="username" class="form-control with-icon"
                               placeholder="Masukan username" autocomplete="username"
                               value="<?= e($oldUsername ?? '') ?>" required maxlength="50" autofocus>
                    </div>
                    <small class="field-error" data-error-for="username"></small>
                </div>

                <div class="form-group">
                    <label for="password">Password<span class="required">*</span></label>
                    <div class="input-icon-wrap">
                        <?= icon('lock', 'input-icon') ?>
                        <input type="password" id="password" name="password" class="form-control with-icon with-action"
                               placeholder="Masukan password" autocomplete="current-password" required maxlength="200">
                        <button type="button" class="input-action" id="togglePassword" aria-label="Tampilkan password">
                            <span class="eye-show"><?= icon('eye') ?></span>
                            <span class="eye-hide" hidden><?= icon('eye-off') ?></span>
                        </button>
                    </div>
                    <small class="field-error" data-error-for="password"></small>
                </div>

                <label class="check-row" for="remember">
                    <input type="checkbox" id="remember" name="remember" value="1">
                    <span class="check-box"><?= icon('check') ?></span>
                    <span>Ingat Saya</span>
                </label>

                <button type="submit" class="btn btn-primary btn-block btn-login" id="loginButton">
                    <span class="btn-label">Masuk</span>
                </button>
            </form>

            <div class="auth-demo-hint">
                <span>Akun demo:</span>
                <button type="button" class="demo-chip" data-demo-user="admin" data-demo-pass="admin123">admin / admin123</button>
                <button type="button" class="demo-chip" data-demo-user="kasir" data-demo-pass="kasir123">kasir / kasir123</button>
            </div>
            <p class="auth-copyright">&copy; <?= date('Y') ?> Best Copy Center &middot; TEFA MPLB SMKN 1 Ciamis</p>
        </div>
    </section>
</main>
