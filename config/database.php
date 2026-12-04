<?php
/**
 * Koneksi MySQL/MariaDB menggunakan PDO.
 * Kredensial default mengikuti instalasi XAMPP, tetapi dapat dioverride
 * melalui environment variable saat deploy (Vercel/Railway/Aiven/TiDB).
 */

declare(strict_types=1);

$env = static function (string $key, string $default = ''): string {
    $value = getenv($key);
    return $value === false ? $default : (string) $value;
};

define('DB_HOST', $env('DB_HOST', 'localhost'));
define('DB_PORT', $env('DB_PORT', '3306'));
define('DB_NAME', $env('DB_DATABASE', $env('DB_NAME', 'student_portfolio')));
define('DB_USER', $env('DB_USERNAME', $env('DB_USER', 'root')));
define('DB_PASS', $env('DB_PASSWORD', $env('DB_PASS', '')));
define('DB_CHARSET', $env('DB_CHARSET', 'utf8mb4'));

/**
 * Membuat koneksi PDO baru. Melempar PDOException jika gagal.
 */
function db_connect(): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ];

    // TLS opsional untuk MySQL terkelola (Railway, Aiven, TiDB, PlanetScale).
    $sslEnabled = filter_var((string) getenv('DB_SSL'), FILTER_VALIDATE_BOOLEAN);
    $sslVerify = filter_var((string) (getenv('DB_SSL_VERIFY') ?: '1'), FILTER_VALIDATE_BOOLEAN);
    $sslCa = getenv('DB_SSL_CA');
    $sslCaPath = null;

    if (is_string($sslCa) && trim($sslCa) !== '') {
        $sslCa = trim($sslCa);
        if (strpos($sslCa, 'BEGIN CERTIFICATE') !== false) {
            // Isi CA ditempel sebagai env var; PDO membutuhkan path file.
            $sslCaPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'portofst-db-ca.pem';
            if (@file_put_contents($sslCaPath, $sslCa) === false) {
                $sslCaPath = null;
            }
        } else {
            $sslCaPath = $sslCa;
        }
    }

    if ($sslEnabled || $sslCaPath !== null) {
        if ($sslCaPath !== null) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCaPath;
        }
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            // Jika CA tidak disediakan, koneksi tetap terenkripsi tetapi
            // verifikasi sertifikat server tidak dapat dilakukan.
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = $sslCaPath !== null ? $sslVerify : false;
        }
    }

    return new PDO($dsn, DB_USER, DB_PASS, $options);
}

/**
 * Mengembalikan koneksi PDO tunggal (singleton).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {
        $pdo = db_connect();
    } catch (PDOException $exception) {
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }

        $appName = defined('APP_NAME') ? APP_NAME : 'PortoFST';
        $debug = defined('APP_DEBUG') && APP_DEBUG;
        $detail = $debug ? htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') : '';

        echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Database belum siap</title>'
            . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
            . '<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">'
            . '<style>body{background:#eef2ff;font-family:system-ui,sans-serif}.setup-card{max-width:720px;border:0;border-radius:1.25rem;box-shadow:0 20px 60px rgba(15,23,42,.12)}.brand-mark{width:54px;height:54px;border-radius:16px;background:linear-gradient(135deg,#4338ca,#0f766e);display:grid;place-items:center;color:#fff;font-size:1.5rem;font-weight:800}</style>'
            . '</head><body class="min-vh-100 d-flex align-items-center py-5"><main class="container">'
            . '<div class="card setup-card mx-auto"><div class="card-body p-4 p-md-5">'
            . '<div class="d-flex align-items-center gap-3 mb-4"><div class="brand-mark">P</div><div><h1 class="h4 mb-0">' . htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') . '</h1><small class="text-secondary">Database belum siap</small></div></div>'
            . '<div class="alert alert-warning"><strong>Koneksi database gagal.</strong> Pastikan MySQL/MariaDB sudah berjalan dan database sudah diimpor.</div>'
            . '<ol class="mb-4"><li>Lokal: jalankan MySQL XAMPP dan impor <code>database/student_portfolio.sql</code>.</li><li>Vercel: periksa environment variable <code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_DATABASE</code>, <code>DB_USERNAME</code>, dan <code>DB_PASSWORD</code>.</li><li>Pastikan database eksternal dapat diakses dari internet dan tabel <code>sessions</code> sudah dibuat.</li><li>Muat ulang halaman ini.</li></ol>'
            . ($debug && $detail !== '' ? '<details class="small text-secondary"><summary>Detail teknis</summary><pre class="mt-2 mb-0 text-wrap">' . $detail . '</pre></details>' : '')
            . '</div></div></main></body></html>';
        exit;
    }

    return $pdo;
}
