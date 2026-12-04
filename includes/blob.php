<?php
/**
 * Adapter penyimpanan Vercel Blob.
 *
 * Aplikasi tetap memakai path relatif seperti "uploads/bukti/xxx.pdf" saat
 * berjalan lokal. Jika BLOB_READ_WRITE_TOKEN tersedia, file baru diunggah ke
 * Vercel Blob dan URL publiknya disimpan di kolom yang sama.
 */

declare(strict_types=1);

function blob_storage_enabled(): bool
{
    $token = getenv('BLOB_READ_WRITE_TOKEN');

    return is_string($token)
        && trim($token) !== ''
        && strpos(trim($token), 'vercel_blob_rw_') === 0;
}

/**
 * Di Vercel filesystem container tidak persisten, jadi upload lokal harus
 * ditolak agar file tidak hilang setelah instance di-scale down.
 */
function blob_storage_required(): bool
{
    return getenv('VERCEL') === '1' || getenv('VERCEL_ENV') !== false;
}

function blob_store_id(): string
{
    $token = getenv('BLOB_READ_WRITE_TOKEN');
    if (!is_string($token) || trim($token) === '') {
        return '';
    }

    $parts = explode('_', trim($token));
    return isset($parts[3]) ? (string) $parts[3] : '';
}

/**
 * @return array<string, mixed>
 */
function blob_api_request(string $method, string $url, array $headers, ?string $body = null): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Ekstensi cURL tidak tersedia untuk upload Vercel Blob.');
    }

    $curl = curl_init($url);
    if ($curl === false) {
        throw new RuntimeException('Tidak dapat menginisialisasi cURL.');
    }

    $options = [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => false,
    ];

    if ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = $body;
    }

    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);

    if ($response === false) {
        throw new RuntimeException('Koneksi ke Vercel Blob gagal: ' . $curlError);
    }

    $decoded = json_decode((string) $response, true);
    if ($status < 200 || $status >= 300) {
        $message = is_array($decoded) && isset($decoded['error']['message'])
            ? (string) $decoded['error']['message']
            : 'HTTP ' . $status;
        throw new RuntimeException('Vercel Blob menolak permintaan: ' . $message);
    }

    return is_array($decoded) ? $decoded : [];
}

function blob_api_base_url(): string
{
    $base = getenv('BLOB_API_BASE_URL');
    if (is_string($base) && trim($base) !== '') {
        return rtrim(trim($base), '/');
    }

    return 'https://vercel.com/api/blob';
}

function blob_upload_file(string $tmpPath, string $pathname, string $contentType): string
{
    $token = getenv('BLOB_READ_WRITE_TOKEN');
    if (!is_string($token) || trim($token) === '') {
        throw new RuntimeException('BLOB_READ_WRITE_TOKEN belum diatur.');
    }

    $pathname = ltrim(str_replace('\\', '/', $pathname), '/');
    if ($pathname === '' || strpos($pathname, '..') !== false) {
        throw new RuntimeException('Pathname Vercel Blob tidak valid.');
    }

    $body = @file_get_contents($tmpPath);
    if ($body === false) {
        throw new RuntimeException('Tidak dapat membaca file sementara.');
    }

    $headers = [
        'Authorization: Bearer ' . trim($token),
        'Accept: application/json',
        'Content-Type: ' . $contentType,
        'x-api-version: 13',
        'x-vercel-blob-access: public',
        'x-content-type: ' . $contentType,
        'x-add-random-suffix: 0',
        'x-allow-overwrite: 0',
        'x-cache-control-max-age: 31536000',
    ];

    $storeId = blob_store_id();
    if ($storeId !== '') {
        $headers[] = 'x-vercel-blob-store-id: ' . $storeId;
    }

    $url = blob_api_base_url() . '/?pathname=' . rawurlencode($pathname);
    $result = blob_api_request('PUT', $url, $headers, $body);
    $blobUrl = $result['url'] ?? null;

    if (!is_string($blobUrl) || !preg_match('~^https://~i', $blobUrl)) {
        throw new RuntimeException('Respons Vercel Blob tidak berisi URL file.');
    }

    return $blobUrl;
}

function blob_delete_url(string $url): void
{
    $url = trim($url);
    if (!preg_match('~^https://[^/]+\.blob\.vercel-storage\.com/~i', $url)) {
        return;
    }

    $token = getenv('BLOB_READ_WRITE_TOKEN');
    if (!is_string($token) || trim($token) === '') {
        return;
    }

    $headers = [
        'Authorization: Bearer ' . trim($token),
        'Accept: application/json',
        'Content-Type: application/json',
        'x-api-version: 13',
    ];

    $storeId = blob_store_id();
    if ($storeId !== '') {
        $headers[] = 'x-vercel-blob-store-id: ' . $storeId;
    }

    $body = json_encode(['urls' => [$url]], JSON_UNESCAPED_SLASHES);
    if ($body === false) {
        return;
    }

    blob_api_request('POST', blob_api_base_url() . '/delete', $headers, $body);
}
