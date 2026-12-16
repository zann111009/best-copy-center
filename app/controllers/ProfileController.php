<?php
/**
 * Profil pengguna, ubah data, dan ubah password.
 */
class ProfileController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        $model = new User();
        $fresh = $model->find((int) $user['id']);

        $transactionModel = new Transaction();
        $summary = $transactionModel->getSummary([], Auth::isKasir() ? Auth::id() : null);

        $this->view('profile/index', [
            'pageTitle' => 'Profil Saya',
            'user'      => $fresh,
            'summary'   => $summary,
        ]);
    }

    public function update(): void
    {
        Auth::requireLogin();
        $this->requirePost();
        $this->requireCsrf();

        $name = input_string($_POST['name'] ?? '', 100);
        $username = input_string($_POST['username'] ?? '', 50);
        $user = Auth::user();
        $model = new User();

        if (mb_strlen($name) < 2) {
            flash('error', 'Nama minimal 2 karakter.');
            redirect('profile');
        }
        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            flash('error', 'Username 3-50 karakter, hanya huruf, angka, titik, garis bawah, atau minus.');
            redirect('profile');
        }
        if ($model->usernameExists($username, (int) $user['id'])) {
            flash('error', 'Username tersebut sudah digunakan akun lain.');
            redirect('profile');
        }

        $model->updateProfile((int) $user['id'], $name, $username);
        $_SESSION['user_name'] = $name;
        flash('success', 'Profil berhasil diperbarui.');
        redirect('profile');
    }

    public function password(): void
    {
        Auth::requireLogin();
        $this->requirePost();
        $this->requireCsrf();

        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $user = Auth::user();
        $model = new User();
        $fresh = $model->find((int) $user['id']);

        if (!$fresh || !password_verify($current, $fresh['password'])) {
            flash('error', 'Password saat ini tidak sesuai.');
            redirect('profile');
        }
        if (strlen($new) < 8) {
            flash('error', 'Password baru minimal 8 karakter.');
            redirect('profile');
        }
        if ($new !== $confirm) {
            flash('error', 'Konfirmasi password baru tidak sama.');
            redirect('profile');
        }
        if ($new === $current) {
            flash('error', 'Password baru harus berbeda dari password lama.');
            redirect('profile');
        }

        $model->updatePassword((int) $user['id'], $new);
        Csrf::rotate();
        flash('success', 'Password berhasil diubah.');
        redirect('profile');
    }
}
