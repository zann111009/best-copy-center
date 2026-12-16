<?php $currentId = Auth::id(); ?>
<div class="page-head">
    <div>
        <h1 class="page-title">Manajemen Pengguna</h1>
        <p class="page-sub">Kelola akun administrator dan kasir yang dapat mengakses aplikasi.</p>
    </div>
    <div class="page-head-meta">
        <button type="button" class="btn btn-primary" id="addUserButton"><?= icon('plus') ?> Tambah Pengguna</button>
    </div>
</div>

<div class="mini-stats">
    <div class="mini-stat">
        <span class="mini-stat-icon blue"><?= icon('users') ?></span>
        <div><strong><?= e(format_angka(count($users))) ?></strong><span>Total pengguna</span></div>
    </div>
    <div class="mini-stat">
        <span class="mini-stat-icon navy"><?= icon('settings') ?></span>
        <div><strong><?= e(format_angka(count(array_filter($users, static fn ($u) => $u['role'] === 'admin')))) ?></strong><span>Administrator</span></div>
    </div>
    <div class="mini-stat">
        <span class="mini-stat-icon green"><?= icon('cash-register') ?></span>
        <div><strong><?= e(format_angka(count(array_filter($users, static fn ($u) => $u['role'] === 'kasir')))) ?></strong><span>Kasir</span></div>
    </div>
    <div class="mini-stat">
        <span class="mini-stat-icon amber"><?= icon('check') ?></span>
        <div><strong><?= e(format_angka(count(array_filter($users, static fn ($u) => (int) $u['is_active'] === 1)))) ?></strong><span>Akun aktif</span></div>
    </div>
</div>

<section class="card">
    <div class="table-toolbar">
        <div class="table-toolbar-search">
            <?= icon('search') ?>
            <input type="search" id="userSearch" placeholder="Cari nama atau username…" autocomplete="off">
        </div>
        <span class="text-muted">Password disimpan terenkripsi dengan password_hash()</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>Role</th>
                    <th class="text-center">Status</th>
                    <th>Dibuat</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody id="userTableBody">
            <?php foreach ($users as $user): ?>
                <tr data-row-user data-name="<?= e(strtolower($user['name'] . ' ' . $user['username'])) ?>">
                    <td>
                        <div class="user-cell">
                            <span class="avatar"><?= e(initials($user['name'])) ?></span>
                            <div>
                                <span class="table-primary"><?= e($user['name']) ?><?= (int) $user['id'] === $currentId ? ' <small class="self-tag">Anda</small>' : '' ?></span>
                                <span class="table-secondary">@<?= e($user['username']) ?></span>
                            </div>
                        </div>
                    </td>
                    <td><span class="role-badge role-<?= e($user['role']) ?>"><?= e($user['role'] === 'admin' ? 'Administrator' : 'Kasir') ?></span></td>
                    <td class="text-center">
                        <span class="badge <?= (int) $user['is_active'] === 1 ? 'badge-success' : 'badge-muted' ?>"><?= (int) $user['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span>
                    </td>
                    <td><?= e(format_tanggal($user['created_at'])) ?></td>
                    <td class="text-right">
                        <div class="table-actions">
                            <button type="button" class="btn-icon btn-icon-blue" data-edit-user="<?= (int) $user['id'] ?>" title="Edit pengguna"><?= icon('edit') ?></button>
                            <?php if ((int) $user['id'] !== $currentId): ?>
                            <button type="button" class="btn-icon btn-icon-danger" data-delete-user="<?= (int) $user['id'] ?>" data-user-name="<?= e($user['name']) ?>" title="Hapus pengguna"><?= icon('trash') ?></button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal" id="userModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="userModalTitle">
    <div class="modal-overlay" data-close-modal></div>
    <div class="modal-dialog">
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup"><?= icon('x') ?></button>
        <div class="modal-head">
            <div class="modal-icon modal-icon-blue"><?= icon('users') ?></div>
            <div>
                <h2 id="userModalTitle">Tambah Pengguna</h2>
                <p class="modal-sub">Akun akan langsung dapat digunakan untuk login.</p>
            </div>
        </div>
        <form id="userForm" novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="id" id="userId" value="">
            <div class="form-grid two-cols">
                <div class="form-group">
                    <label for="userName">Nama Lengkap <span class="required">*</span></label>
                    <input type="text" class="form-control" id="userName" name="name" maxlength="100" required placeholder="Nama pengguna">
                </div>
                <div class="form-group">
                    <label for="userUsername">Username <span class="required">*</span></label>
                    <input type="text" class="form-control" id="userUsername" name="username" maxlength="50" required placeholder="username">
                </div>
                <div class="form-group">
                    <label for="userRole">Role <span class="required">*</span></label>
                    <select class="form-control" id="userRole" name="role">
                        <option value="kasir">Kasir</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="userStatus">Status Akun</label>
                    <select class="form-control" id="userStatus" name="is_active">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="userPassword">Password <span class="required" id="passwordRequired">*</span></label>
                <div class="input-icon-wrap">
                    <?= icon('lock', 'input-icon') ?>
                    <input type="password" class="form-control with-icon" id="userPassword" name="password" minlength="8" placeholder="Minimal 8 karakter" autocomplete="new-password">
                </div>
                <small class="field-hint" id="passwordHint">Wajib diisi untuk akun baru.</small>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary" id="saveUserButton">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<script>
window.BCC_USERS = <?= json_encode(array_map(static function (array $u): array {
    return [
        'id'        => (int) $u['id'],
        'name'      => $u['name'],
        'username'  => $u['username'],
        'role'      => $u['role'],
        'is_active' => (int) $u['is_active'],
    ];
}, $users), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
