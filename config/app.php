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
define('APP_DEBUG', true);
define('APP_TIMEZONE', 'Asia/Jakarta');

define('APP_ROOT', dirname(__DIR__));

// ---------------------------------------------------------------------------
// Deteksi BASE_URL otomatis, termasuk saat aplikasi berada di subfolder htdocs.
// ---------------------------------------------------------------------------
$scheme = 'http';
if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
    $scheme = 'https';
} elseif (!empty($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
    $scheme = 'https';
}

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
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
define('UPLOAD_MAX_DOCUMENT', 5 * 1024 * 1024); // 5 MB
define('UPLOAD_MAX_PHOTO', 2 * 1024 * 1024);    // 2 MB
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
