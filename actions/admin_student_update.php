<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
require_csrf();

if (!is_post()) {
    redirect('admin/mahasiswa.php');
}

$id = (int) input('id');
$student = find_user_by_id($id);

if (!$student || $student['role'] !== 'mahasiswa') {
    flash('danger', __('validation.not_found'));
    redirect('admin/mahasiswa.php');
}

$name = input('name');
$email = strtolower(input('email'));
$nim = strtoupper(input('nim'));
$prodi = input('program_studi');
$bio = trim((string) ($_POST['bio'] ?? ''));
$telepon = input('telepon');
$instagram = input('instagram');
$linkedin = input('linkedin');
$isActive = isset($_POST['is_active']) ? 1 : 0;
$removePhoto = isset($_POST['remove_photo']);

$old = [
    'name'          => $name,
    'email'         => $email,
    'nim'           => $nim,
    'program_studi' => $prodi,
    'bio'           => $bio,
    'telepon'       => $telepon,
    'instagram'     => $instagram,
    'linkedin'      => $linkedin,
    'is_active'     => $isActive,
];

$errors = [];

if ($name === '') {
    $errors['name'] = __('validation.required', ['field' => __('auth.name')]);
} elseif (mb_strlen($name) > 100) {
    $errors['name'] = __('validation.max', ['field' => __('auth.name'), 'max' => 100]);
}

if ($email === '') {
    $errors['email'] = __('validation.required', ['field' => __('auth.email')]);
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    $errors['email'] = __('validation.email');
}

if ($nim === '') {
    $errors['nim'] = __('validation.required', ['field' => __('auth.nim')]);
} elseif (!preg_match('/^[A-Z0-9]{5,20}$/', $nim)) {
    $errors['nim'] = __('validation.nim');
}

if ($prodi === '' || !in_array($prodi, PROGRAM_STUDI, true)) {
    $errors['program_studi'] = __('validation.invalid_choice', ['field' => __('auth.prodi')]);
}

if (mb_strlen($bio) > 500) {
    $errors['bio'] = __('validation.max', ['field' => __('profile.bio'), 'max' => 500]);
}

if (!$errors) {
    $stmt = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
    $stmt->execute([$email, $id]);
    if ($stmt->fetchColumn()) {
        $errors['email'] = __('validation.email_taken');
    }

    $stmt = db()->prepare('SELECT id FROM mahasiswa_profiles WHERE nim = ? AND user_id <> ? LIMIT 1');
    $stmt->execute([$nim, $id]);
    if ($stmt->fetchColumn()) {
        $errors['nim'] = __('validation.nim_taken');
    }
}

$newPhoto = null;
$hasPhotoUpload = isset($_FILES['foto']) && (int) ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if (!$errors && $hasPhotoUpload) {
    $upload = store_uploaded_file($_FILES['foto'], UPLOAD_PROFILE_DIR, UPLOAD_ALLOWED_IMAGE_EXT, UPLOAD_MAX_PHOTO);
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
    redirect('admin/mahasiswa_edit.php?id=' . $id);
}

$oldPhoto = $student['foto'] ?? null;
$photo = $oldPhoto;
if ($newPhoto !== null) {
    $photo = $newPhoto;
} elseif ($removePhoto) {
    $photo = null;
}

$pdo = db();
$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, is_active = ?, updated_at = NOW() WHERE id = ?');
    $stmt->execute([$name, $email, $isActive, $id]);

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
        $instagram !== '' ? ltrim($instagram, '@') : null,
        $linkedin !== '' ? $linkedin : null,
        $photo,
        $id,
    ]);

    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    if ($newPhoto) {
        remove_upload_file($newPhoto);
    }
    error_log('Admin student update failed: ' . $exception->getMessage());
    set_form_state($old, ['general' => __('validation.save_failed')]);
    flash('danger', __('validation.save_failed'));
    redirect('admin/mahasiswa_edit.php?id=' . $id);
}

if ($oldPhoto && $oldPhoto !== $photo) {
    remove_upload_file($oldPhoto);
}

log_activity('update', 'mahasiswa', $id, 'Memperbarui data mahasiswa ' . $name . ' (' . $nim . ').');
flash('success', __('students.updated'));
redirect('admin/mahasiswa_edit.php?id=' . $id);
