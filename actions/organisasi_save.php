<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();
require_csrf();

if (!is_post()) {
    redirect('mahasiswa/organisasi.php');
}

$userId = (int) auth_id();
$id = (int) input('id');
$editing = $id > 0;
$current = null;

if ($editing) {
    $stmt = db()->prepare('SELECT * FROM organisasi WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $current = $stmt->fetch();

    if (!$current || (int) $current['user_id'] !== $userId) {
        flash('danger', __('organisasi.forbidden'));
        redirect('mahasiswa/organisasi.php');
    }
}

$name = input('nama_organisasi');
$position = input('jabatan');
$period = input('periode');
$description = trim((string) ($_POST['deskripsi'] ?? ''));

$old = [
    'nama_organisasi' => $name,
    'jabatan'         => $position,
    'periode'         => $period,
    'deskripsi'       => $description,
];

$errors = [];

if ($name === '') {
    $errors['nama_organisasi'] = __('validation.required', ['field' => __('organisasi.name')]);
} elseif (mb_strlen($name) > 200) {
    $errors['nama_organisasi'] = __('validation.max', ['field' => __('organisasi.name'), 'max' => 200]);
}

if ($position === '') {
    $errors['jabatan'] = __('validation.required', ['field' => __('organisasi.position')]);
} elseif (mb_strlen($position) > 100) {
    $errors['jabatan'] = __('validation.max', ['field' => __('organisasi.position'), 'max' => 100]);
}

if ($period === '') {
    $errors['periode'] = __('validation.required', ['field' => __('organisasi.period')]);
} elseif (mb_strlen($period) > 50) {
    $errors['periode'] = __('validation.max', ['field' => __('organisasi.period'), 'max' => 50]);
}

if ($errors) {
    set_form_state($old, $errors);
    flash('danger', __('error.general_text'));
    redirect('mahasiswa/organisasi_form.php' . ($editing ? '?id=' . $id : ''));
}

try {
    if ($editing) {
        $stmt = db()->prepare(
            'UPDATE organisasi SET nama_organisasi = ?, jabatan = ?, periode = ?, deskripsi = ?, updated_at = NOW()
             WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([$name, $position, $period, $description !== '' ? $description : null, $id, $userId]);
        log_activity('update', 'organisasi', $id, 'Memperbarui pengalaman organisasi "' . $name . '".');
        $flash = __('organisasi.updated');
    } else {
        $stmt = db()->prepare(
            'INSERT INTO organisasi (user_id, nama_organisasi, jabatan, periode, deskripsi, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([$userId, $name, $position, $period, $description !== '' ? $description : null]);
        $id = (int) db()->lastInsertId();
        log_activity('create', 'organisasi', $id, 'Menambahkan pengalaman organisasi "' . $name . '".');
        $flash = __('organisasi.saved');
    }
} catch (Throwable $exception) {
    error_log('Organization save failed: ' . $exception->getMessage());
    set_form_state($old, ['general' => __('validation.save_failed')]);
    flash('danger', __('validation.save_failed'));
    redirect('mahasiswa/organisasi_form.php' . ($editing ? '?id=' . $id : ''));
}

flash('success', $flash);
redirect('mahasiswa/organisasi.php');
