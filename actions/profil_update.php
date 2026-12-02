<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();
require_csrf();

if (!is_post()) {
    redirect('mahasiswa/profil.php');
}

$userId = (int) auth_id();
$user = find_user_by_id($userId);
if (!$user) {
    logout_session();
    redirect('auth/login.php');
}

$name = input('name');
$nim = strtoupper(input('nim'));
$prodi = input('program_studi');
$email = strtolower(input('email'));
$bio = trim((string) ($_POST['bio'] ?? ''));
$telepon = input('telepon');
$instagram = input('instagram');
$linkedin = input('linkedin');
$removePhoto = isset($_POST['remove_photo']);

$old = [
    'name'          => $name,
    'nim'           => $nim,
    'program_studi' => $prodi,
    'email'         => $email,
    'bio'           => $bio,
    'telepon'       => $telepon,
    'instagram'     => $instagram,
    'linkedin'      => $linkedin,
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

if (mb_strlen($bio) > 500) {
    $errors['bio'] = __('validation.max', ['field' => __('profile.bio'), 'max' => 500]);
}

if ($telepon !== '' && mb_strlen($telepon) > 30) {
    $errors['telepon'] = __('validation.max', ['field' => __('profile.phone'), 'max' => 30]);
}

if ($instagram !== '') {
    $instagram = ltrim($instagram, '@');
    if (str_contains($instagram, 'instagram.com/')) {
        $instagram = trim((string) parse_url('https://' . ltrim($instagram, '/'), PHP_URL_PATH), '/');
    }
    if (mb_strlen($instagram) > 100) {
        $errors['instagram'] = __('validation.max', ['field' => __('profile.instagram'), 'max' => 100]);
    }
}

if ($linkedin !== '') {
    if (!preg_match('~^https?://~i', $linkedin)) {
        $linkedin = 'https://' . ltrim($linkedin, '/');
    }
    if (!filter_var($linkedin, FILTER_VALIDATE_URL) || mb_strlen($linkedin) > 190) {
        $errors['linkedin'] = __('validation.max', ['field' => __('profile.linkedin'), 'max' => 190]);
    }
}

if (!$errors) {
    $stmt = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
    $stmt->execute([$email, $userId]);
    if ($stmt->fetchColumn()) {
        $errors['email'] = __('validation.email_taken');
    }

    $stmt = db()->prepare('SELECT id FROM mahasiswa_profiles WHERE nim = ? AND user_id <> ? LIMIT 1');
    $stmt->execute([$nim, $userId]);
    if ($stmt->fetchColumn()) {
        $errors['nim'] = __('validation.nim_taken');
    }
}

$newPhoto = null;
$hasPhotoUpload = isset($_FILES['foto']) && (int) ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if (!$errors && $hasPhotoUpload) {
    $upload = store_uploaded_file(
        $_FILES['foto'],
        UPLOAD_PROFILE_DIR,
        UPLOAD_ALLOWED_IMAGE_EXT,
        UPLOAD_MAX_PHOTO
    );

    if (!$upload['success']) {
        $errors['foto'] = (string) $upload['error'];
    } else {
        $newPhoto = $upload['path'];
    }
}

if ($errors) {
    if ($newPhoto) {
        remove_upload_file($newPhoto);
    }
    set_form_state($old, $errors);
    flash('danger', __('error.general_text'));
    redirect('mahasiswa/profil.php');
}

$oldPhoto = $user['foto'] ?? null;
$photo = $oldPhoto;

if ($newPhoto !== null) {
    $photo = $newPhoto;
} elseif ($removePhoto) {
    $photo = null;
}

$pdo = db();
$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, updated_at = NOW() WHERE id = ?');
    $stmt->execute([$name, $email, $userId]);

    $stmt = $pdo->prepare(
        'UPDATE mahasiswa_profiles
         SET nim = ?, program_studi = ?, bio = ?, telepon = ?, instagram = ?, linkedin = ?, foto = ?, updated_at = NOW()
         WHERE user_id = ?'
    );
    $stmt->execute([
        $nim,
        $prodi,
        $bio !== '' ? $bio : null,
        $telepon !== '' ? $telepon : null,
        $instagram !== '' ? $instagram : null,
        $linkedin !== '' ? $linkedin : null,
        $photo,
        $userId,
    ]);

    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    if ($newPhoto) {
        remove_upload_file($newPhoto);
    }
    error_log('Profile update failed: ' . $exception->getMessage());
    set_form_state($old, ['general' => __('validation.save_failed')]);
    flash('danger', __('validation.save_failed'));
    redirect('mahasiswa/profil.php');
}

if ($oldPhoto && $oldPhoto !== $photo) {
    remove_upload_file($oldPhoto);
}

refresh_auth_user();
log_activity('update', 'profil', $userId, $name . ' memperbarui profil mahasiswa.');

if ($newPhoto !== null) {
    flash('success', __('profile.photo_updated'));
} elseif ($removePhoto && $oldPhoto) {
    flash('success', __('profile.photo_removed'));
} else {
    flash('success', __('profile.updated'));
}

redirect('mahasiswa/profil.php');
