<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_guest();
require_csrf();

if (!is_post()) {
    redirect('auth/login.php');
}

$identifier = input('identifier');
$password = (string) ($_POST['password'] ?? '');

if ($identifier === '' || $password === '') {
    set_form_state(['identifier' => $identifier], [
        'identifier' => __('validation.required', ['field' => __('auth.identifier')]),
        'password'   => __('validation.required', ['field' => __('common.password')]),
    ]);
    flash('danger', __('auth.invalid'));
    redirect('auth/login.php');
}

if (!login_attempt_allowed()) {
    flash('warning', __('auth.rate_limited', ['seconds' => login_retry_seconds()]));
    redirect('auth/login.php');
}

$user = find_user_by_identifier($identifier);

if (!$user || !password_verify($password, (string) $user['password'])) {
    record_login_attempt(false);
    set_form_state(['identifier' => $identifier], [
        'identifier' => __('auth.invalid'),
    ]);
    flash('danger', __('auth.invalid'));
    redirect('auth/login.php');
}

if ((int) $user['is_active'] !== 1) {
    record_login_attempt(false);
    flash('danger', __('auth.inactive'));
    redirect('auth/login.php');
}

record_login_attempt(true);

$stmt = db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
$stmt->execute([(int) $user['id']]);

login_user($user);
log_activity('login', 'auth', (int) $user['id'], $user['name'] . ' masuk ke sistem.');

flash('success', __('auth.login_success', ['name' => $user['name']]));
redirect(dashboard_path());
