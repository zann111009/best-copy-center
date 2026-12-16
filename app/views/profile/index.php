<div class="page-head">
    <div>
        <h1 class="page-title">Profil Saya</h1>
        <p class="page-sub">Informasi akun, keamanan, dan ringkasan aktivitas Anda.</p>
    </div>
</div>

<div class="profile-layout">
    <aside class="profile-card">
        <div class="profile-cover"></div>
        <div class="profile-avatar"><?= e(initials($user['name'])) ?></div>
        <h2><?= e($user['name']) ?></h2>
        <span class="role-badge role-<?= e($user['role']) ?>"><?= e($user['role'] === 'admin' ? 'Administrator' : 'Kasir') ?></span>
        <p class="profile-username">@<?= e($user['username']) ?></p>

        <div class="profile-meta">
            <div><span>Status akun</span><strong><span class="badge <?= (int) $user['is_active'] === 1 ? 'badge-success' : 'badge-muted' ?>"><?= (int) $user['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></strong></div>
            <div><span>Terdaftar</span><strong><?= e(format_tanggal($user['created_at'])) ?></strong></div>
        </div>

        <div class="profile-stats">
            <div><strong><?= e(format_angka($summary['total_transaksi'])) ?></strong><span>Transaksi</span></div>
            <div><strong><?= e(format_rupiah($summary['total_pendapatan'], false)) ?></strong><span>Pendapatan</span></div>
        </div>

        <button type="button" class="btn btn-outline-red btn-block" data-open-modal="logoutModal">
            <?= icon('logout') ?> Keluar dari Akun
        </button>
    </aside>

    <div class="profile-forms">
        <section class="card">
            <div class="card-head">
                <div class="card-head-title">
                    <span class="card-head-icon"><?= icon('user') ?></span>
                    <h2>Informasi Akun</h2>
                </div>
            </div>
            <div class="card-body">
                <form method="post" action="<?= e(url('profile/update')) ?>" novalidate>
                    <?= Csrf::field() ?>
                    <div class="form-grid two-cols">
                        <div class="form-group">
                            <label for="profileName">Nama Lengkap</label>
                            <input type="text" class="form-control" id="profileName" name="name" value="<?= e($user['name']) ?>" required maxlength="100">
                        </div>
                        <div class="form-group">
                            <label for="profileUsername">Username</label>
                            <input type="text" class="form-control" id="profileUsername" name="username" value="<?= e($user['username']) ?>" required maxlength="50">
                            <small class="field-hint">Gunakan huruf, angka, titik, garis bawah, atau minus.</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <input type="text" class="form-control" value="<?= e($user['role'] === 'admin' ? 'Administrator' : 'Kasir') ?>" disabled>
                        <small class="field-hint">Role hanya dapat diubah oleh administrator melalui menu Pengguna.</small>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card">
            <div class="card-head">
                <div class="card-head-title">
                    <span class="card-head-icon card-head-icon-navy"><?= icon('lock') ?></span>
                    <h2>Ubah Password</h2>
                </div>
            </div>
            <div class="card-body">
                <form method="post" action="<?= e(url('profile/password')) ?>" novalidate>
                    <?= Csrf::field() ?>
                    <div class="form-group">
                        <label for="currentPassword">Password Saat Ini</label>
                        <div class="input-icon-wrap">
                            <?= icon('lock', 'input-icon') ?>
                            <input type="password" class="form-control with-icon" id="currentPassword" name="current_password" required autocomplete="current-password" placeholder="Masukkan password saat ini">
                        </div>
                    </div>
                    <div class="form-grid two-cols">
                        <div class="form-group">
                            <label for="newPassword">Password Baru</label>
                            <input type="password" class="form-control" id="newPassword" name="new_password" minlength="8" required autocomplete="new-password" placeholder="Minimal 8 karakter">
                        </div>
                        <div class="form-group">
                            <label for="confirmPassword">Konfirmasi Password</label>
                            <input type="password" class="form-control" id="confirmPassword" name="confirm_password" minlength="8" required autocomplete="new-password" placeholder="Ulangi password baru">
                        </div>
                    </div>
                    <div class="form-note">
                        <strong><?= icon('info') ?> Keamanan</strong>
                        <span>Password disimpan dalam bentuk hash menggunakan password_hash(). Jangan bagikan password Anda kepada siapa pun.</span>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Ubah Password</button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</div>
