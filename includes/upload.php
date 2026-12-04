<?php
/**
 * Validasi dan penyimpanan file upload.
 */

declare(strict_types=1);

require_once __DIR__ . '/blob.php';

function upload_error_key(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'upload.err_too_large',
        UPLOAD_ERR_PARTIAL                        => 'upload.err_partial',
        UPLOAD_ERR_NO_FILE                        => 'upload.err_no_file',
        UPLOAD_ERR_NO_TMP_DIR                     => 'upload.err_no_tmp',
        UPLOAD_ERR_CANT_WRITE                     => 'upload.err_write',
        UPLOAD_ERR_EXTENSION                      => 'upload.err_extension',
        default                                   => 'upload.err_general',
    };
}

/**
 * @return array{success: bool, path: ?string, error: ?string}
 */
function store_uploaded_file(array $file, string $relativeDir, array $allowedExtensions, int $maxBytes): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['success' => false, 'path' => null, 'error' => __(upload_error_key($errorCode))];
    }

    $originalName = (string) ($file['name'] ?? '');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = array_map('strtolower', $allowedExtensions);

    if ($extension === '' || !in_array($extension, $allowedExtensions, true)) {
        return ['success' => false, 'path' => null, 'error' => __('upload.err_type')];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0) {
        return ['success' => false, 'path' => null, 'error' => __('upload.err_empty')];
    }

    if ($size > $maxBytes) {
        return [
            'success' => false,
            'path'    => null,
            'error'   => __('upload.err_too_large', ['size' => round($maxBytes / 1024 / 1024, 1)]),
        ];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['success' => false, 'path' => null, 'error' => __('upload.err_general')];
    }

    $mimeMap = in_array($extension, ['jpg', 'jpeg', 'png'], true)
        ? UPLOAD_ALLOWED_IMAGE_MIME
        : UPLOAD_ALLOWED_DOCUMENT_MIME;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $tmpName) : false;
    if ($finfo) {
        finfo_close($finfo);
    }

    if (!is_string($mime) || !in_array($mime, $mimeMap[$extension] ?? [], true)) {
        return ['success' => false, 'path' => null, 'error' => __('upload.err_mime')];
    }

    if (in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
        $imageInfo = @getimagesize($tmpName);
        if ($imageInfo === false) {
            return ['success' => false, 'path' => null, 'error' => __('upload.err_image')];
        }
    }

    $filename = random_filename($extension);
    $relativePath = trim($relativeDir, '/') . '/' . $filename;

    if (blob_storage_enabled()) {
        try {
            $blobUrl = blob_upload_file($tmpName, $relativePath, $mime);

            return [
                'success' => true,
                'path'    => $blobUrl,
                'error'   => null,
            ];
        } catch (Throwable $exception) {
            error_log('Vercel Blob upload failed: ' . $exception->getMessage());

            return ['success' => false, 'path' => null, 'error' => __('upload.err_write')];
        }
    }

    if (blob_storage_required()) {
        error_log('Upload ditolak: BLOB_READ_WRITE_TOKEN belum diatur di Vercel.');

        return ['success' => false, 'path' => null, 'error' => __('upload.err_write')];
    }

    $absoluteDir = APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, trim($relativeDir, '/'));
    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0775, true) && !is_dir($absoluteDir)) {
        return ['success' => false, 'path' => null, 'error' => __('upload.err_directory')];
    }

    $destination = $absoluteDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpName, $destination)) {
        return ['success' => false, 'path' => null, 'error' => __('upload.err_write')];
    }

    return [
        'success' => true,
        'path'    => $relativePath,
        'error'   => null,
    ];
}

function remove_upload_file(?string $relativePath): void
{
    if (!$relativePath) {
        return;
    }

    $normalized = ltrim(str_replace('\\', '/', $relativePath), '/');

    if (preg_match('~^https?://~i', $normalized)) {
        if (blob_storage_enabled()) {
            try {
                blob_delete_url($normalized);
            } catch (Throwable $exception) {
                error_log('Vercel Blob delete failed: ' . $exception->getMessage());
            }
        }
        return;
    }

    $allowedPrefixes = [
        UPLOAD_PROFILE_DIR . '/',
        UPLOAD_PROOF_DIR . '/',
        UPLOAD_PHOTO_DIR . '/',
        UPLOAD_CERTIFICATE_DIR . '/',
    ];

    $allowed = false;
    foreach ($allowedPrefixes as $prefix) {
        if (str_starts_with($normalized, $prefix)) {
            $allowed = true;
            break;
        }
    }

    if (!$allowed || str_contains($normalized, '../')) {
        return;
    }

    $absolute = APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
    if (is_file($absolute)) {
        @unlink($absolute);
    }
}

function upload_size_label(int $bytes): string
{
    return number_format($bytes / 1024 / 1024, 1, ',', '.') . ' MB';
}
