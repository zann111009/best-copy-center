<?php
/**
 * Splash screen, login, logout.
 */
class AuthController extends Controller
{
    public function splash(): void
    {
        if (Auth::check()) {
            redirect(Auth::isAdmin() ? 'dashboard' : 'kasir/beranda');
        }
        $this->view('auth/splash', ['pageTitle' => 'Selamat Datang'], 'blank');
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect(Auth::isAdmin() ? 'dashboard' : 'kasir/beranda');
        }

        $error = Session::get('_login_error');
        $oldUsername = Session::get('_old_username', '');
        Session::remove('_login_error');
        Session::remove('_old_username');

        $this->view('auth/login', [
            'pageTitle'   => 'Login',
            'error'       => $error,
            'oldUsername' => $oldUsername,
        ], 'auth');
    }

    public function login(): void
    {
        if (Auth::check()) {
            redirect(Auth::isAdmin() ? 'dashboard' : 'kasir/beranda');
        }

        if (!is_post()) {
            redirect('login');
        }

        $this->requireCsrf();

        $username = input_string($_POST['username'] ?? '', 50);
        $password = (string) ($_POST['password'] ?? '');
        $remember = isset($_POST['remember']) && $_POST['remember'] === '1';

        // Pembatasan percobaan login sederhana (maksimal 6 kali / 5 menit).
        $now = time();
        $attempts = array_values(array_filter(
            (array) Session::get('_login_attempts', []),
            static fn ($ts) => ($now - (int) $ts) < 300
        ));
        if (count($attempts) >= 6) {
            Session::set('_login_error', 'Terlalu banyak percobaan login. Tunggu beberapa menit lalu coba lagi.');
            Session::set('_old_username', $username);
            redirect('login');
        }

        if ($username === '' || $password === '') {
            $attempts[] = $now;
            Session::set('_login_attempts', $attempts);
            Session::set('_login_error', 'Username dan password wajib diisi.');
            Session::set('_old_username', $username);
            redirect('login');
        }

        $result = Auth::attempt($username, $password, $remember);
        if (!$result['success']) {
            $attempts[] = $now;
            Session::set('_login_attempts', $attempts);
            Session::set('_login_error', $result['message']);
            Session::set('_old_username', $username);
            redirect('login');
        }

        Session::remove('_login_attempts');
        Session::remove('_login_error');
        Session::remove('_old_username');
        (new User())->purgeExpiredRememberTokens();

        $user = $result['user'];
        flash('success', 'Selamat datang, ' . $user['name'] . '!');
        redirect($user['role'] === 'admin' ? 'dashboard' : 'kasir/beranda');
    }

    public function logout(): void
    {
        if (!is_post()) {
            redirect(Auth::check() ? (Auth::isAdmin() ? 'dashboard' : 'kasir/beranda') : 'login');
        }
        $this->requireCsrf();
        Auth::logout();
        flash('success', 'Anda telah berhasil keluar. Sampai jumpa!');
        redirect('login');
    }
}
