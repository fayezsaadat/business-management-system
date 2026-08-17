<?php
/**
 * Application configuration.
 * >>> Edit the database credentials below for your hosting (XAMPP defaults shown). <<<
 */
declare(strict_types=1);

define('DB_HOST', 'sql209.infinityfree.com');
define('DB_NAME', 'if0_42621579_bms');
define('DB_USER', 'if0_42621579');
define('DB_PASS', '12G82drOqiS6b3');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'Bizora');
define('APP_VERSION', '1.0.0');

/*
 * Base URL where the app is reachable.
 *   ''        = auto-detect (recommended — works at web root AND in sub-folders like /bms)
 * If links ever misbehave, hardcode it, e.g.:  '/bms'   (no trailing slash)
 */
$appUrl = '';
if ($appUrl === '') {
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $moduleDirs = ['config', 'includes', 'api', 'dashboard', 'customers', 'suppliers', 'products',
                   'inventory', 'sales', 'invoices', 'payments', 'purchases', 'expenses',
                   'employees', 'reports', 'users', 'settings', 'assets'];
    $parts = array_values(array_filter(explode('/', $dir), static fn($p) => $p !== '' && $p !== '.'));
    if ($parts && in_array((string)end($parts), $moduleDirs, true)) {
        array_pop($parts);
    }
    $appUrl = $parts ? '/' . implode('/', $parts) : '';
}
define('APP_URL', $appUrl);

/*
 * 'local'      -> shows detailed errors + on-screen password-reset links (good for XAMPP setup)
 * 'production' -> hides errors (set this on any live/public server!)
 */
define('APP_ENV', 'local');

/* Upload directory for logos / product images */
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL', 'assets/uploads/');

/* -------------------------------------------------------------------- */
if (APP_ENV === 'local') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

/* Secure session cookies + hardened session */
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
if (session_status() === PHP_SESSION_NONE) {
    session_name('BMSSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* Absolute URL helper base */
function baseUrl(string $path = ''): string
{
    $base = rtrim(APP_URL, '/');
    return $base . '/' . ltrim($path, '/');
}
