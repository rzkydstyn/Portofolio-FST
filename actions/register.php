<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_guest();
require_csrf();

if (!is_post()) {
    redirect('auth/register.php');
}

$name = input('name');
$nim = strtoupper(input('nim'));
$prodi = input('program_studi');
$email = strtolower(input('email'));
$password = (string) ($_POST['password'] ?? '');
$passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

$old = [
    'name'          => $name,
    'nim'           => $nim,
    'program_studi' => $prodi,
    'email'         => $email,
];

$errors = [];

if ($name === '') {
    $errors['name'] = __('validation.required', ['field' => __('auth.name')]);
} elseif (mb_strlen($name) > 100) {
    $errors['name'] = __('validation.max', ['field' => __('auth.name'), 'max' => 100]);
}

if ($nim === '') {
    $errors['nim'] = __('validation.required', ['field' => __('auth.nim')]);
} elseif (!preg_match('/^[A-Z0-9]{5,20}$/', $nim)) {
    $errors['nim'] = __('validation.nim');
}

if ($prodi === '' || !in_array($prodi, PROGRAM_STUDI, true)) {
    $errors['program_studi'] = __('validation.invalid_choice', ['field' => __('auth.prodi')]);
}

if ($email === '') {
    $errors['email'] = __('validation.required', ['field' => __('auth.email')]);
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    $errors['email'] = __('validation.email');
}

if (strlen($password) < 8) {
    $errors['password'] = __('validation.password_min');
} elseif (strlen($password) > 72) {
    $errors['password'] = __('validation.max', ['field' => __('common.password'), 'max' => 72]);
}

if ($password !== $passwordConfirmation) {
    $errors['password_confirmation'] = __('validation.password_confirm');
}

if (!$errors) {
    $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    if ($stmt->fetchColumn()) {
        $errors['email'] = __('validation.email_taken');
    }

    $stmt = db()->prepare('SELECT id FROM mahasiswa_profiles WHERE nim = ? LIMIT 1');
    $stmt->execute([$nim]);
    if ($stmt->fetchColumn()) {
        $errors['nim'] = __('validation.nim_taken');
    }
}

if ($errors) {
    set_form_state($old, $errors);
    flash('danger', __('error.general_text'));
    redirect('auth/register.php');
}

$pdo = db();
$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare(
        "INSERT INTO users (name, email, password, role, is_active, created_at, updated_at)
         VALUES (?, ?, ?, 'mahasiswa', 1, NOW(), NOW())"
    );
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_BCRYPT)]);
    $userId = (int) $pdo->lastInsertId();

    $stmt = $pdo->prepare(
        'INSERT INTO mahasiswa_profiles (user_id, nim, program_studi, fakultas, created_at, updated_at)
         VALUES (?, ?, ?, ?, NOW(), NOW())'
    );
    $stmt->execute([$userId, $nim, $prodi, APP_FACULTY]);

    create_notification(
        $userId,
        'info',
        __('notif.welcome_title'),
        __('notif.welcome_message'),
        'mahasiswa/profil.php'
    );

    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    error_log('Registration failed: ' . $exception->getMessage());

    if ($exception instanceof PDOException && (string) $exception->getCode() === '23000') {
        $errors['email'] = __('validation.email_taken');
    } else {
        $errors['general'] = __('error.general_text');
    }

    set_form_state($old, $errors);
    flash('danger', __('error.general_text'));
    redirect('auth/register.php');
}

$user = find_user_by_id($userId);
if (!$user) {
    flash('danger', __('error.general_text'));
    redirect('auth/login.php');
}

log_activity('register', 'user', $userId, $name . ' mendaftar sebagai mahasiswa.', $userId);
login_user($user);

flash('success', __('auth.register_success', ['name' => $name]));
redirect('mahasiswa/index.php');
