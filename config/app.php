<?php
/**
 * Konfigurasi umum aplikasi.
 */
define('APP_NAME', 'Best Copy Center');
define('APP_SUBTITLE', 'TEFA MPLB SMKN 1 CIAMIS');
define('APP_SCHOOL', 'SMKN 1 CIAMIS');
define('APP_TIMEZONE', 'Asia/Jakarta');
define('APP_DEBUG', true);
define('APP_CURRENCY', 'Rp');
define('REMEMBER_COOKIE', 'BCC_REMEMBER');
define('REMEMBER_DAYS', 30);
define('SESSION_NAME', 'BCC_SESSION');
define('SESSION_LIFETIME', 7200);
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024);

date_default_timezone_set(APP_TIMEZONE);
