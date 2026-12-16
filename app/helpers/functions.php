<?php
/**
 * Helper global aplikasi.
 */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = trim($path);
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): void
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

function format_rupiah($number, bool $withPrefix = true): string
{
    $formatted = number_format((float) $number, 0, ',', '.');
    return ($withPrefix ? APP_CURRENCY . ' ' : '') . $formatted;
}

function format_angka($number): string
{
    return number_format((float) $number, 0, ',', '.');
}

function format_tanggal(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '-';
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $ts = strtotime($date);
    if (!$ts) {
        return '-';
    }
    $result = date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    if ($withTime) {
        $result .= ', ' . date('H:i', $ts);
    }
    return $result;
}

function format_tanggal_input(?string $date): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date('Y-m-d', $ts) : '';
}

function format_tanggal_pendek(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d/m/Y', $ts) : '-';
}

function status_class(string $status): string
{
    $map = [
        'selesai'    => 'badge-success',
        'piutang'    => 'badge-warning',
        'dibatalkan' => 'badge-danger',
        'active'     => 'badge-success',
        'inactive'   => 'badge-muted',
    ];
    return $map[$status] ?? 'badge-muted';
}

function status_label(string $status): string
{
    $map = [
        'selesai'    => 'Selesai',
        'piutang'    => 'Piutang',
        'dibatalkan' => 'Dibatalkan',
        'active'     => 'Aktif',
        'inactive'   => 'Nonaktif',
    ];
    return $map[$status] ?? ucfirst($status);
}

function status_badge(string $status): string
{
    return '<span class="badge ' . status_class($status) . '">' . e(status_label($status)) . '</span>';
}

function icon(string $name, string $class = ''): string
{
    $name = preg_replace('/[^a-z0-9\-]/', '', $name);
    return '<svg class="icon ' . e($class) . '" aria-hidden="true" focusable="false"><use href="#i-' . $name . '"></use></svg>';
}

function current_route(): string
{
    return defined('CURRENT_ROUTE') ? CURRENT_ROUTE : '';
}

function nav_active(string ...$routes): string
{
    $current = current_route();
    foreach ($routes as $route) {
        if ($current === $route) {
            return ' active';
        }
        if ($route !== '' && strpos($current, rtrim($route, '/') . '/') === 0) {
            return ' active';
        }
    }
    return '';
}

function product_image(?string $image): string
{
    $image = trim((string) $image);
    if ($image === '') {
        return asset('images/products/placeholder.svg');
    }
    if (preg_match('#^https?://#i', $image)) {
        return $image;
    }
    $relative = 'assets/' . ltrim($image, '/');
    $full = BASE_PATH . '/public/' . $relative;
    if (!is_file($full)) {
        return asset('images/products/placeholder.svg');
    }
    return url($relative);
}

function product_image_path(?string $image): ?string
{
    $image = trim((string) $image);
    if ($image === '') {
        return null;
    }
    $full = BASE_PATH . '/public/assets/' . ltrim($image, '/');
    return is_file($full) ? $full : null;
}

function short_text(?string $text, int $limit = 60): string
{
    $text = trim((string) $text);
    if (function_exists('mb_strlen') && mb_strlen($text) > $limit) {
        return mb_substr($text, 0, $limit - 1) . '…';
    }
    if (!function_exists('mb_strlen') && strlen($text) > $limit) {
        return substr($text, 0, $limit - 1) . '…';
    }
    return $text;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $result = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $result .= strtoupper(substr($part, 0, 1));
    }
    return $result ?: 'B';
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function input_string($value, int $max = 500): string
{
    return trim(mb_substr((string) $value, 0, $max));
}

function today_date(): string
{
    return date('Y-m-d');
}

function first_day_of_month(): string
{
    return date('Y-m-01');
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
