<?php
/**
 * Bootstrap aplikasi: konfigurasi, session, helper, dan keamanan dasar.
 */

declare(strict_types=1);

define('APP_BOOTSTRAPPED', true);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/activity.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/pagination.php';
require_once __DIR__ . '/prestasi_filters.php';
require_once __DIR__ . '/students.php';

date_default_timezone_set(APP_TIMEZONE);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secureCookie = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0])) === 'https'
        || (($_SERVER['SERVER_PORT'] ?? null) === '443');

    $secureCookieEnv = getenv('SESSION_SECURE_COOKIE');
    if ($secureCookieEnv !== false && trim((string) $secureCookieEnv) !== '') {
        $secureCookie = filter_var($secureCookieEnv, FILTER_VALIDATE_BOOLEAN);
    }

    $sessionDriver = strtolower(trim((string) (getenv('SESSION_DRIVER') ?: 'file')));
    if ($sessionDriver === 'database') {
        require_once __DIR__ . '/session.php';

        $sessionLifetime = (int) (getenv('SESSION_LIFETIME') ?: 86400);
        if ($sessionLifetime < 300) {
            $sessionLifetime = 86400;
        }

        ini_set('session.gc_maxlifetime', (string) $sessionLifetime);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');

        $sessionHandler = new PortoFstDatabaseSessionHandler(db(), $sessionLifetime);
        session_set_save_handler($sessionHandler, true);
    }

    session_name('portofst_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secureCookie,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!isset($_SESSION['lang']) || !array_key_exists((string) $_SESSION['lang'], AVAILABLE_LANGS)) {
    $_SESSION['lang'] = DEFAULT_LANG;
}

// Muat kamus bahasa untuk request ini.
lang_strings();

if (!isset($_SESSION['_csrf_token'])) {
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
}
