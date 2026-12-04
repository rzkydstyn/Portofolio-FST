<?php
/**
 * Health check ringan untuk deployment Vercel.
 * Tidak membutuhkan session dan tidak menampilkan kredensial.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$checks = [
    'app'      => 'ok',
    'database' => 'unknown',
    'sessions' => 'unknown',
    'storage'  => 'unknown',
];
$healthy = true;
$error = null;

try {
    $pdo = db_connect();
    $pdo->query('SELECT 1');
    $checks['database'] = 'ok';

    $pdo->query('SELECT 1 FROM sessions LIMIT 1');
    $checks['sessions'] = 'ok';
} catch (Throwable $exception) {
    $healthy = false;
    $checks['database'] = 'error';
    $checks['sessions'] = 'error';
    $error = APP_DEBUG ? $exception->getMessage() : 'database connection failed';
}

$blobToken = getenv('BLOB_READ_WRITE_TOKEN');
if (is_string($blobToken) && trim($blobToken) !== '') {
    $checks['storage'] = 'vercel-blob';
} elseif (getenv('VERCEL') === '1' || getenv('VERCEL_ENV') !== false) {
    $checks['storage'] = 'missing-vercel-blob';
    $healthy = false;
} elseif (is_writable(APP_ROOT . DIRECTORY_SEPARATOR . 'uploads')) {
    $checks['storage'] = 'local-filesystem';
} else {
    $checks['storage'] = 'read-only';
    $healthy = false;
}

http_response_code($healthy ? 200 : 503);

$payload = [
    'status' => $healthy ? 'ok' : 'degraded',
    'checks' => $checks,
    'time'   => gmdate('c'),
];

if ($error !== null) {
    $payload['error'] = $error;
}

echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
