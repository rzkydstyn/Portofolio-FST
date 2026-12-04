<?php
/**
 * Helper umum: keamanan output, URL, flash message, bahasa, format, dan validasi.
 */

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . ($path === '' ? '' : '/' . $path);
}

function asset_url(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function upload_url(?string $relativePath): ?string
{
    if (!$relativePath) {
        return null;
    }

    $normalized = str_replace('\\', '/', $relativePath);
    if (preg_match('~^https?://~i', $normalized)) {
        return $normalized;
    }

    return url(ltrim($normalized, '/'));
}

function upload_absolute_path(?string $relativePath): ?string
{
    if (!$relativePath) {
        return null;
    }

    $normalized = ltrim(str_replace('\\', '/', $relativePath), '/');
    if (preg_match('~^https?://~i', $normalized)) {
        return null;
    }

    if (!str_starts_with($normalized, 'uploads/') || str_contains($normalized, '../')) {
        return null;
    }

    return APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
}

function upload_exists(?string $relativePath): bool
{
    if (!$relativePath) {
        return false;
    }

    if (preg_match('~^https?://~i', str_replace('\\', '/', $relativePath))) {
        return true;
    }

    $absolute = upload_absolute_path($relativePath);
    return $absolute !== null && is_file($absolute);
}

function redirect(string $path): void
{
    if (!preg_match('~^https?://~i', $path)) {
        $path = url($path);
    }

    if (!headers_sent()) {
        header('Location: ' . $path);
    }
    exit;
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

function query_param(string $key, string $default = ''): string
{
    return trim((string) ($_GET[$key] ?? $default));
}

function nullable_string(?string $value): ?string
{
    $value = trim((string) $value);
    return $value === '' ? null : $value;
}

/**
 * Flash message sekali tampil.
 */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * Menyimpan input lama dan error validasi, lalu halaman form menampilkannya.
 */
function set_form_state(array $old, array $errors = []): void
{
    $_SESSION['_old'] = $old;
    $_SESSION['_form_errors'] = $errors;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

function form_errors(): array
{
    $errors = $_SESSION['_form_errors'] ?? [];
    return is_array($errors) ? $errors : [];
}

function field_error(string $field): ?string
{
    $errors = form_errors();
    return isset($errors[$field]) ? (string) $errors[$field] : null;
}

function clear_form_state(): void
{
    unset($_SESSION['_old'], $_SESSION['_form_errors']);
}

function selected(string $key, string $value): string
{
    return (string) old($key) === $value ? 'selected' : '';
}

/**
 * CSRF
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $posted = (string) ($_POST['csrf_token'] ?? '');
    $stored = (string) ($_SESSION['_csrf_token'] ?? '');

    return $posted !== '' && $stored !== '' && hash_equals($stored, $posted);
}

function require_csrf(): void
{
    if (!csrf_valid()) {
        http_response_code(419);
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>419</title>'
            . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
            . '<body class="bg-light"><div class="container py-5"><div class="alert alert-danger mt-5">'
            . '<strong>Sesi formulir kedaluwarsa.</strong> Muat ulang halaman lalu coba lagi.</div>'
            . '<a href="' . e(url()) . '" class="btn btn-primary">Kembali ke beranda</a></div></body></html>';
        exit;
    }
}

/**
 * Multi-bahasa
 */
function current_lang(): string
{
    $lang = $_SESSION['lang'] ?? DEFAULT_LANG;
    return array_key_exists($lang, AVAILABLE_LANGS) ? $lang : DEFAULT_LANG;
}

function set_language(string $lang): bool
{
    if (!array_key_exists($lang, AVAILABLE_LANGS)) {
        return false;
    }

    $_SESSION['lang'] = $lang;
    return true;
}

function lang_strings(): array
{
    if (isset($GLOBALS['_lang_strings']) && is_array($GLOBALS['_lang_strings'])) {
        return $GLOBALS['_lang_strings'];
    }

    $file = APP_ROOT . '/lang/' . current_lang() . '.php';
    $strings = is_file($file) ? require $file : [];
    $GLOBALS['_lang_strings'] = is_array($strings) ? $strings : [];

    return $GLOBALS['_lang_strings'];
}

function __(string $key, array $replace = []): string
{
    $strings = lang_strings();
    $text = $strings[$key] ?? $key;

    foreach ($replace as $name => $value) {
        $text = str_replace('{' . $name . '}', (string) $value, $text);
    }

    return $text;
}

function html_lang(): string
{
    return current_lang() === 'en' ? 'en' : 'id';
}

/**
 * Label domain (nilai database tetap Bahasa Indonesia).
 */
function category_key(string $category): string
{
    $map = [
        'Akademik'              => 'academic',
        'Nonakademik'           => 'nonacademic',
        'Penelitian'            => 'research',
        'Kompetisi'             => 'competition',
        'Organisasi'            => 'organization',
        'Pelatihan'             => 'training',
        'Pengabdian Masyarakat' => 'community',
    ];

    return $map[$category] ?? 'academic';
}

function category_label(string $category): string
{
    return __('category.' . category_key($category));
}

function level_key(string $level): string
{
    return match ($level) {
        'Lokal'         => 'local',
        'Regional'      => 'regional',
        'Nasional'      => 'national',
        'Internasional' => 'international',
        default         => 'local',
    };
}

function level_label(string $level): string
{
    return __('level.' . level_key($level));
}

function status_key(string $status): string
{
    return match ($status) {
        'Terverifikasi'        => 'verified',
        'Ditolak'              => 'rejected',
        'Menunggu Verifikasi'  => 'pending',
        default                => 'pending',
    };
}

function status_label(string $status): string
{
    return __('status.' . status_key($status));
}

function status_badge(string $status): string
{
    $class = match (status_key($status)) {
        'verified' => 'badge-soft-success',
        'rejected' => 'badge-soft-danger',
        default    => 'badge-soft-warning',
    };
    $icon = match (status_key($status)) {
        'verified' => 'bi-patch-check-fill',
        'rejected' => 'bi-x-octagon-fill',
        default    => 'bi-hourglass-split',
    };

    return '<span class="badge rounded-pill ' . $class . '"><i class="bi ' . $icon . ' me-1"></i>'
        . e(status_label($status)) . '</span>';
}

function category_badge(string $category): string
{
    $classes = [
        'academic'     => 'badge-soft-primary',
        'nonacademic'  => 'badge-soft-info',
        'research'     => 'badge-soft-purple',
        'competition'  => 'badge-soft-warning',
        'organization' => 'badge-soft-success',
        'training'     => 'badge-soft-teal',
        'community'    => 'badge-soft-rose',
    ];

    return '<span class="badge rounded-pill ' . ($classes[category_key($category)] ?? 'badge-soft-primary') . '">'
        . e(category_label($category)) . '</span>';
}

function category_icon(string $category): string
{
    return match (category_key($category)) {
        'academic'     => 'bi-mortarboard-fill',
        'nonacademic'  => 'bi-stars',
        'research'     => 'bi-journal-richtext',
        'competition'  => 'bi-trophy-fill',
        'organization' => 'bi-people-fill',
        'training'     => 'bi-easel2-fill',
        'community'    => 'bi-heart-fill',
        default        => 'bi-award-fill',
    };
}

function level_badge(string $level): string
{
    $classes = [
        'local'         => 'level-local',
        'regional'      => 'level-regional',
        'national'      => 'level-national',
        'international' => 'level-international',
    ];

    return '<span class="level-pill ' . ($classes[level_key($level)] ?? 'level-local') . '">'
        . e(level_label($level)) . '</span>';
}

function level_icon(string $level): string
{
    return match (level_key($level)) {
        'international' => 'bi-globe2',
        'national'      => 'bi-flag-fill',
        'regional'      => 'bi-geo-alt-fill',
        default         => 'bi-pin-map-fill',
    };
}

/**
 * Format tanggal mengikuti bahasa aktif.
 */
function format_date(?string $date): string
{
    if (!$date || $date === '0000-00-00') {
        return '-';
    }

    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return '-';
    }

    return (int) date('j', $timestamp) . ' ' . __('month.' . (int) date('n', $timestamp)) . ' ' . date('Y', $timestamp);
}

function format_short_date(?string $date): string
{
    if (!$date) {
        return '-';
    }

    $timestamp = strtotime($date);
    return $timestamp === false ? '-' : date('d/m/Y', $timestamp);
}

function format_number(int|float $number): string
{
    return current_lang() === 'id'
        ? number_format($number, 0, ',', '.')
        : number_format($number, 0, '.', ',');
}

function format_datetime(?string $datetime): string
{
    if (!$datetime) {
        return '-';
    }

    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return '-';
    }

    return format_date(date('Y-m-d', $timestamp)) . ', ' . date('H:i', $timestamp);
}

function date_input(?string $date): string
{
    if (!$date) {
        return '';
    }

    $timestamp = strtotime($date);
    return $timestamp === false ? '' : date('Y-m-d', $timestamp);
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';

    foreach ($parts as $part) {
        if ($part !== '') {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        if (mb_strlen($initials) >= 2) {
            break;
        }
    }

    return $initials !== '' ? $initials : '?';
}

function profile_photo_url(?string $photo): ?string
{
    if (!$photo || !upload_exists($photo)) {
        return null;
    }

    return upload_url($photo);
}

function avatar_html(?string $photo, string $name, string $extraClass = ''): string
{
    $classes = trim('avatar ' . $extraClass);
    $url = profile_photo_url($photo);

    if ($url !== null) {
        return '<img src="' . e($url) . '" alt="' . e($name) . '" class="' . e($classes) . '">';
    }

    return '<span class="' . e($classes) . ' avatar-initials" aria-hidden="true">' . e(initials($name)) . '</span>';
}

function is_image_path(?string $path): bool
{
    if (!$path) {
        return false;
    }

    $path = parse_url($path, PHP_URL_PATH) ?: $path;
    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return in_array($extension, ['jpg', 'jpeg', 'png'], true);
}

function excerpt(?string $text, int $limit = 160): string
{
    $text = trim(strip_tags((string) $text));
    if ($text === '') {
        return '';
    }

    if (mb_strlen($text) <= $limit) {
        return $text;
    }

    return rtrim(mb_substr($text, 0, $limit - 1)) . '…';
}

function public_portfolio_url(string $nim): string
{
    return url('portfolio.php?nim=' . rawurlencode($nim));
}

function year_from_date(?string $date): int
{
    $timestamp = $date ? strtotime($date) : false;
    return $timestamp ? (int) date('Y', $timestamp) : 0;
}

function pagination_page(): int
{
    $page = (int) ($_GET['page'] ?? 1);
    return max(1, $page);
}

function total_pages(int $total, int $perPage): int
{
    return max(1, (int) ceil($total / max(1, $perPage)));
}

function query_url(string $path, array $params = []): string
{
    $params = array_filter($params, static function ($value): bool {
        return $value !== '' && $value !== null;
    });

    $query = http_build_query($params);
    return url($path) . ($query !== '' ? '?' . $query : '');
}

/**
 * URL halaman saat ini (untuk tombol kembali pada form).
 */
function current_relative_url(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $basePath = parse_url(BASE_URL, PHP_URL_PATH) ?: '';
    $basePath = rtrim($basePath, '/');

    if ($basePath !== '' && str_starts_with($uri, $basePath)) {
        $uri = substr($uri, strlen($basePath));
    }

    $uri = '/' . ltrim($uri, '/');
    return preg_match('~^/[A-Za-z0-9_\-/?=&%.,]+$~', $uri) ? $uri : '/';
}

function redirect_to_path(?string $path, string $fallback): void
{
    $path = (string) $path;
    if ($path !== '' && str_starts_with($path, '/') && !str_starts_with($path, '//') && !str_contains($path, '\\')) {
        redirect($path);
    }

    redirect($fallback);
}

function random_filename(string $extension): string
{
    return bin2hex(random_bytes(16)) . '.' . strtolower($extension);
}

function is_active_status(int $isActive): bool
{
    return $isActive === 1;
}

function plural_id(int $count): string
{
    return (string) $count;
}

function mask_email(string $email): string
{
    [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
    if ($domain === '') {
        return $email;
    }

    return mb_substr($name, 0, 2) . str_repeat('•', max(2, mb_strlen($name) - 2)) . '@' . $domain;
}
