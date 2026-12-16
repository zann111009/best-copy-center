<?php
/**
 * Base controller: render view, JSON response, redirect.
 */
abstract class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'app'): void
    {
        $data['pageTitle'] = $data['pageTitle'] ?? APP_NAME;
        extract($data, EXTR_SKIP);

        $viewFile = BASE_PATH . '/app/views/' . $view . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException('View tidak ditemukan: ' . $view);
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        $layoutFile = BASE_PATH . '/app/views/layouts/' . $layout . '.php';
        require $layoutFile;
    }

    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function success(string $message, array $extra = [], int $status = 200): void
    {
        $this->json(array_merge(['success' => true, 'message' => $message], $extra), $status);
    }

    protected function error(string $message, int $status = 422, array $extra = []): void
    {
        $this->json(array_merge(['success' => false, 'message' => $message], $extra), $status);
    }

    protected function redirect(string $path): void
    {
        redirect($path);
    }

    protected function input(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            $json = json_decode($raw, true);
            return is_array($json) ? $json : [];
        }
        return $_POST;
    }

    protected function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Metode request tidak diizinkan.', 405);
        }
    }

    protected function requireCsrf(): void
    {
        if (!Csrf::validateRequest()) {
            if ($this->wantsJson()) {
                $this->error('Sesi keamanan (CSRF) tidak valid. Muat ulang halaman lalu coba lagi.', 419);
            }
            flash('error', 'Sesi keamanan (CSRF) tidak valid. Silakan coba lagi.');
            redirect('login');
        }
    }

    protected function authApi(): void
    {
        if (!Auth::check()) {
            $this->error('Sesi Anda telah berakhir. Silakan login kembali.', 401);
        }
    }

    protected function adminApi(): void
    {
        $this->authApi();
        if (!Auth::isAdmin()) {
            $this->error('Akses ditolak. Fitur ini hanya untuk administrator.', 403);
        }
    }

    protected function wantsJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $requested = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        return stripos($accept, 'application/json') !== false
            || strtolower($requested) === 'xmlhttprequest'
            || stripos($contentType, 'application/json') !== false
            || strpos(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/api/') !== false;
    }
}
