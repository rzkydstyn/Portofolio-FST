<?php
/**
 * Konfigurasi aplikasi PortoFST.
 * Tidak memerlukan Composer; seluruh path dihitung otomatis dari lokasi folder.
 */

declare(strict_types=1);

define('APP_NAME', 'PortoFST');
define('APP_FULL_NAME', 'Student Achievement & Portfolio System');
define('APP_FACULTY', 'Fakultas Sains dan Teknologi');
define('APP_VERSION', '1.0.0');

$debugEnv = getenv('APP_DEBUG');
define('APP_DEBUG', $debugEnv === false ? true : filter_var($debugEnv, FILTER_VALIDATE_BOOLEAN));

$timezoneEnv = getenv('APP_TIMEZONE');
define('APP_TIMEZONE', is_string($timezoneEnv) && trim($timezoneEnv) !== '' ? trim($timezoneEnv) : 'Asia/Jakarta');

define('APP_ROOT', dirname(__DIR__));

// ---------------------------------------------------------------------------
// Deteksi BASE_URL otomatis, termasuk saat aplikasi berada di subfolder htdocs.
// Di Vercel, APP_URL atau URL sistem Vercel dipakai agar tautan absolut benar.
// ---------------------------------------------------------------------------
$publicUrl = getenv('APP_URL');
if (!is_string($publicUrl) || trim($publicUrl) === '') {
    $publicUrl = getenv('VERCEL_PROJECT_PRODUCTION_URL');
}
if (!is_string($publicUrl) || trim($publicUrl) === '') {
    $publicUrl = getenv('VERCEL_URL');
}

if (is_string($publicUrl) && trim($publicUrl) !== '') {
    $publicUrl = trim($publicUrl);
    if (!preg_match('~^https?://~i', $publicUrl)) {
        $publicUrl = 'https://' . $publicUrl;
    }
    define('BASE_URL', rtrim($publicUrl, '/'));
} else {
    $scheme = 'http';
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        $scheme = 'https';
    } elseif (strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0])) === 'https') {
        $scheme = 'https';
    } elseif (!empty($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        $scheme = 'https';
    }

    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $forwardedHost = trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''))[0]);
    if ($forwardedHost !== '') {
        $host = $forwardedHost;
    }

    $basePath = '';

    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    if ($documentRoot !== '' && is_dir($documentRoot)) {
        $docRoot = str_replace('\\', '/', rtrim((string) realpath($documentRoot), '/\\'));
        $appRoot = str_replace('\\', '/', rtrim((string) realpath(APP_ROOT), '/\\'));

        if ($docRoot !== '' && strcasecmp($appRoot, $docRoot) === 0) {
            $basePath = '';
        } elseif ($docRoot !== '' && stripos($appRoot, $docRoot . '/') === 0) {
            $basePath = substr($appRoot, strlen($docRoot));
        }
    }

    define('BASE_URL', rtrim($scheme . '://' . $host . $basePath, '/'));
}

// ---------------------------------------------------------------------------
// Preferensi aplikasi
// ---------------------------------------------------------------------------
define('DEFAULT_LANG', 'id');
define('AVAILABLE_LANGS', [
    'id' => 'Bahasa Indonesia',
    'en' => 'English',
]);

define('PROGRAM_STUDI', [
    'Informatika',
    'Sistem Informasi',
    'Teknologi Informasi',
    'Sains Data',
    'Biologi',
    'Kimia',
]);

define('KATEGORI_PRESTASI', [
    'Akademik',
    'Nonakademik',
    'Penelitian',
    'Kompetisi',
    'Organisasi',
    'Pelatihan',
    'Pengabdian Masyarakat',
]);

define('TINGKAT_PRESTASI', [
    'Lokal',
    'Regional',
    'Nasional',
    'Internasional',
]);

define('STATUS_PRESTASI', [
    'Menunggu Verifikasi',
    'Terverifikasi',
    'Ditolak',
]);

define('ITEMS_PER_PAGE', 10);

// ---------------------------------------------------------------------------
// Upload
// ---------------------------------------------------------------------------
$maxDocumentMb = (int) (getenv('UPLOAD_MAX_DOCUMENT_MB') ?: 5);
$maxPhotoMb = (int) (getenv('UPLOAD_MAX_PHOTO_MB') ?: 2);
define('UPLOAD_MAX_DOCUMENT', max(1, $maxDocumentMb) * 1024 * 1024);
define('UPLOAD_MAX_PHOTO', max(1, $maxPhotoMb) * 1024 * 1024);
define('UPLOAD_ALLOWED_DOCUMENT_EXT', ['pdf', 'jpg', 'jpeg', 'png']);
define('UPLOAD_ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png']);
define('UPLOAD_ALLOWED_DOCUMENT_MIME', [
    'pdf'  => ['application/pdf'],
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
]);
define('UPLOAD_ALLOWED_IMAGE_MIME', [
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
]);

define('UPLOAD_PROFILE_DIR', 'uploads/profil');
define('UPLOAD_PROOF_DIR', 'uploads/bukti');
define('UPLOAD_PHOTO_DIR', 'uploads/foto');
define('UPLOAD_CERTIFICATE_DIR', 'uploads/sertifikat');
