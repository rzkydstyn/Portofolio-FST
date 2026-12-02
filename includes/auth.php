<?php
/**
 * Autentikasi berbasis session dan middleware role.
 */

declare(strict_types=1);

function auth_user(): ?array
{
    $user = $_SESSION['auth_user'] ?? null;
    return is_array($user) ? $user : null;
}

function auth_id(): ?int
{
    $user = auth_user();
    return $user ? (int) $user['id'] : null;
}

function is_logged_in(): bool
{
    return auth_user() !== null;
}

function is_admin(): bool
{
    $user = auth_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

function is_mahasiswa(): bool
{
    $user = auth_user();
    return $user !== null && ($user['role'] ?? '') === 'mahasiswa';
}

function dashboard_path(): string
{
    return is_admin() ? 'admin/index.php' : 'mahasiswa/index.php';
}

function role_label(string $role): string
{
    return $role === 'admin' ? __('role.admin') : __('role.mahasiswa');
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('warning', __('auth.login_required'));
        redirect('auth/login.php');
    }

    if (empty(auth_user()['is_active'])) {
        logout_session();
        flash('danger', __('auth.account_inactive'));
        redirect('auth/login.php');
    }
}

function require_admin(): void
{
    require_login();

    if (!is_admin()) {
        flash('danger', __('auth.forbidden'));
        redirect(dashboard_path());
    }
}

function require_mahasiswa(): void
{
    require_login();

    if (!is_mahasiswa()) {
        flash('danger', __('auth.forbidden'));
        redirect(dashboard_path());
    }
}

function require_guest(): void
{
    if (is_logged_in()) {
        redirect(dashboard_path());
    }
}

function login_user(array $user): void
{
    session_regenerate_id(true);

    $_SESSION['auth_user'] = [
        'id'            => (int) $user['id'],
        'name'          => (string) $user['name'],
        'email'         => (string) $user['email'],
        'role'          => (string) $user['role'],
        'nim'           => $user['nim'] ?? null,
        'program_studi' => $user['program_studi'] ?? null,
        'foto'          => $user['foto'] ?? null,
        'is_active'     => (int) ($user['is_active'] ?? 1),
    ];
    $_SESSION['login_at'] = time();

    unset($_SESSION['_csrf_token']);
}

function logout_session(): void
{
    unset($_SESSION['auth_user'], $_SESSION['login_at']);
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    session_regenerate_id(true);
}

function find_user_by_identifier(string $identifier): ?array
{
    $stmt = db()->prepare(
        'SELECT u.*, p.nim, p.program_studi, p.fakultas, p.foto
         FROM users u
         LEFT JOIN mahasiswa_profiles p ON p.user_id = u.id
         WHERE u.email = ? OR p.nim = ?
         LIMIT 1'
    );
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function find_user_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT u.*, p.nim, p.program_studi, p.fakultas, p.foto
         FROM users u
         LEFT JOIN mahasiswa_profiles p ON p.user_id = u.id
         WHERE u.id = ?
         LIMIT 1'
    );
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    return $user ?: null;
}

/**
 * Menyegarkan data user di session setelah profil diubah.
 */
function refresh_auth_user(): void
{
    $id = auth_id();
    if ($id === null) {
        return;
    }

    $user = find_user_by_id($id);
    if (!$user) {
        logout_session();
        return;
    }

    $_SESSION['auth_user'] = [
        'id'            => (int) $user['id'],
        'name'          => (string) $user['name'],
        'email'         => (string) $user['email'],
        'role'          => (string) $user['role'],
        'nim'           => $user['nim'] ?? null,
        'program_studi' => $user['program_studi'] ?? null,
        'foto'          => $user['foto'] ?? null,
        'is_active'     => (int) $user['is_active'],
    ];
}

function login_attempt_allowed(): bool
{
    $attempts = $_SESSION['_login_attempts'] ?? ['count' => 0, 'time' => 0];

    if ((int) $attempts['count'] < 6) {
        return true;
    }

    if (time() - (int) $attempts['time'] > 300) {
        unset($_SESSION['_login_attempts']);
        return true;
    }

    return false;
}

function record_login_attempt(bool $success): void
{
    if ($success) {
        unset($_SESSION['_login_attempts']);
        return;
    }

    $attempts = $_SESSION['_login_attempts'] ?? ['count' => 0, 'time' => time()];
    $attempts['count'] = (int) $attempts['count'] + 1;
    $attempts['time'] = time();
    $_SESSION['_login_attempts'] = $attempts;
}

function login_retry_seconds(): int
{
    $attempts = $_SESSION['_login_attempts'] ?? null;
    if (!$attempts) {
        return 0;
    }

    return max(0, 300 - (time() - (int) $attempts['time']));
}
