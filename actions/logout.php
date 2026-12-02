<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (!is_post()) {
    redirect('index.php');
}

require_csrf();

$user = auth_user();
if (!$user) {
    redirect('auth/login.php');
}

log_activity('logout', 'auth', (int) $user['id'], $user['name'] . ' keluar dari sistem.');
logout_session();

flash('success', __('auth.logout_success'));
redirect('auth/login.php');
