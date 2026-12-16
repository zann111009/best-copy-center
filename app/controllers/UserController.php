<?php
/**
 * Manajemen akun pengguna (khusus admin).
 */
class UserController extends Controller
{
    public function index(): void
    {
        Auth::requireAdmin();
        $users = (new User())->all();
        $this->view('users/index', [
            'pageTitle'  => 'Manajemen Pengguna',
            'users'      => $users,
            'pageScript' => 'users.js',
        ]);
    }

    public function store(): void
    {
        $this->adminApi();
        $this->requirePost();
        $this->requireCsrf();

        $input = $this->input();
        $name = input_string($input['name'] ?? '', 100);
        $username = input_string($input['username'] ?? '', 50);
        $password = (string) ($input['password'] ?? '');
        $role = input_string($input['role'] ?? '', 10);
        $isActive = isset($input['is_active']) && (string) $input['is_active'] === '1' ? 1 : 0;

        if (mb_strlen($name) < 2) {
            $this->error('Nama pengguna minimal 2 karakter.');
        }
        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            $this->error('Username 3-50 karakter, hanya huruf, angka, titik, garis bawah, atau minus.');
        }
        if (strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');
        }
        if (!in_array($role, ['admin', 'kasir'], true)) {
            $this->error('Role pengguna tidak valid.');
        }

        $model = new User();
        if ($model->usernameExists($username)) {
            $this->error('Username sudah digunakan.');
        }

        $id = $model->create($name, $username, $password, $role, $isActive);
        $this->success('Akun berhasil dibuat.', ['user' => $model->find($id)]);
    }

    public function update(): void
    {
        $this->adminApi();
        $this->requirePost();
        $this->requireCsrf();

        $input = $this->input();
        $id = (int) ($input['id'] ?? 0);
        $name = input_string($input['name'] ?? '', 100);
        $username = input_string($input['username'] ?? '', 50);
        $password = (string) ($input['password'] ?? '');
        $role = input_string($input['role'] ?? '', 10);
        $isActive = isset($input['is_active']) && (string) $input['is_active'] === '1' ? 1 : 0;

        $model = new User();
        $user = $model->find($id);
        if (!$user) {
            $this->error('Pengguna tidak ditemukan.', 404);
        }
        if (mb_strlen($name) < 2) {
            $this->error('Nama pengguna minimal 2 karakter.');
        }
        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            $this->error('Username 3-50 karakter, hanya huruf, angka, titik, garis bawah, atau minus.');
        }
        if ($password !== '' && strlen($password) < 8) {
            $this->error('Password baru minimal 8 karakter.');
        }
        if (!in_array($role, ['admin', 'kasir'], true)) {
            $this->error('Role pengguna tidak valid.');
        }
        if ($model->usernameExists($username, $id)) {
            $this->error('Username sudah digunakan.');
        }
        if ($id === Auth::id() && ($role !== 'admin' || $isActive !== 1)) {
            $this->error('Anda tidak dapat menurunkan role atau menonaktifkan akun sendiri.');
        }
        if ($user['role'] === 'admin' && ($role !== 'admin' || $isActive !== 1)) {
            $activeAdmins = $model->countAdmins(true);
            if ($activeAdmins <= 1) {
                $this->error('Minimal harus ada satu administrator aktif.');
            }
        }

        $model->update($id, $name, $username, $role, $isActive, $password !== '' ? $password : null);
        if ($id === Auth::id()) {
            $_SESSION['user_name'] = $name;
            $_SESSION['user_role'] = $role;
        }
        $this->success('Akun berhasil diperbarui.', ['user' => $model->find($id)]);
    }

    public function delete(): void
    {
        $this->adminApi();
        $this->requirePost();
        $this->requireCsrf();

        $input = $this->input();
        $id = (int) ($input['id'] ?? 0);
        $model = new User();
        $user = $model->find($id);
        if (!$user) {
            $this->error('Pengguna tidak ditemukan.', 404);
        }
        if ($id === Auth::id()) {
            $this->error('Anda tidak dapat menghapus akun sendiri.');
        }
        if ($user['role'] === 'admin' && $model->countAdmins(true) <= 1) {
            $this->error('Administrator terakhir tidak dapat dihapus.');
        }

        $count = $this->countTransactions($id);
        if ($count > 0) {
            $this->error('Akun tidak dapat dihapus karena memiliki ' . $count . ' transaksi. Nonaktifkan akun ini sebagai gantinya.');
        }

        $model->delete($id);
        $this->success('Akun berhasil dihapus.');
    }

    private function countTransactions(int $userId): int
    {
        $db = Database::pdo();
        $stmt = $db->prepare('SELECT COUNT(*) FROM transactions WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }
}
