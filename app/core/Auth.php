<?php
/**
 * Autentikasi session, remember me, dan role based access control.
 */
class Auth
{
    /** @var array|null */
    private static $user = null;
    private static $loaded = false;

    public static function attempt(string $username, string $password, bool $remember = false): array
    {
        $model = new User();
        $user = $model->findByUsername($username);

        if (!$user || !password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Username atau password salah.'];
        }

        if ((int) $user['is_active'] !== 1) {
            return ['success' => false, 'message' => 'Akun ini sedang tidak aktif. Hubungi administrator.'];
        }

        self::loginUser($user);
        if ($remember) {
            self::createRememberToken((int) $user['id']);
        }

        return ['success' => true, 'user' => $user];
    }

    public static function loginUser(array $user): void
    {
        Session::regenerate();
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['_last_activity'] = time();
        Csrf::rotate();
        self::$user = $user;
        self::$loaded = true;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;

        $userId = $_SESSION['user_id'] ?? null;
        if ($userId) {
            $model = new User();
            $user = $model->find((int) $userId);
            if ($user && (int) $user['is_active'] === 1) {
                self::$user = $user;
                return self::$user;
            }
            Session::destroy();
        }

        // Coba login otomatis melalui remember-me cookie.
        $remembered = self::attemptRemember();
        if ($remembered) {
            self::$user = $remembered;
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user['role'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isKasir(): bool
    {
        return self::role() === 'kasir';
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
            redirect('login');
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            flash('error', 'Akses ditolak. Halaman tersebut hanya untuk administrator.');
            redirect('kasir');
        }
    }

    public static function requireKasirOrAdmin(): void
    {
        self::requireLogin();
        if (!in_array(self::role(), ['admin', 'kasir'], true)) {
            redirect('login');
        }
    }

    public static function logout(): void
    {
        $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
        if ($cookie !== '' && strpos($cookie, ':') !== false) {
            [$selector] = explode(':', $cookie, 2);
            (new User())->deleteRememberToken($selector);
        }
        self::clearRememberCookie();
        Session::destroy();
        self::$user = null;
        self::$loaded = true;
    }

    private static function createRememberToken(int $userId): void
    {
        $selector = bin2hex(random_bytes(9));
        $validator = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + (REMEMBER_DAYS * 86400));

        (new User())->storeRememberToken($userId, $selector, hash('sha256', $validator), $expiresAt);

        setcookie(REMEMBER_COOKIE, $selector . ':' . $validator, [
            'expires'  => time() + (REMEMBER_DAYS * 86400),
            'path'     => '/',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function attemptRemember(): ?array
    {
        $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
        if ($cookie === '' || strpos($cookie, ':') === false) {
            return null;
        }

        [$selector, $validator] = explode(':', $cookie, 2);
        if (!preg_match('/^[a-f0-9]{18}$/', $selector) || !preg_match('/^[a-f0-9]{64}$/', $validator)) {
            self::clearRememberCookie();
            return null;
        }

        $userModel = new User();
        $token = $userModel->findRememberToken($selector);
        if (!$token) {
            self::clearRememberCookie();
            return null;
        }

        if (strtotime($token['expires_at']) < time()) {
            $userModel->deleteRememberToken($selector);
            self::clearRememberCookie();
            return null;
        }

        if (!hash_equals($token['token_hash'], hash('sha256', $validator))) {
            $userModel->deleteRememberToken($selector);
            self::clearRememberCookie();
            return null;
        }

        $user = $userModel->find((int) $token['user_id']);
        if (!$user || (int) $user['is_active'] !== 1) {
            $userModel->deleteRememberToken($selector);
            self::clearRememberCookie();
            return null;
        }

        // Rotasi token setiap kali dipakai.
        $userModel->deleteRememberToken($selector);
        self::loginUser($user);
        self::createRememberToken((int) $user['id']);
        return $user;
    }

    private static function clearRememberCookie(): void
    {
        setcookie(REMEMBER_COOKIE, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE[REMEMBER_COOKIE]);
    }
}
