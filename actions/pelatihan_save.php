<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();
require_csrf();

if (!is_post()) {
    redirect('mahasiswa/pelatihan.php');
}

$userId = (int) auth_id();
$id = (int) input('id');
$editing = $id > 0;
$current = null;

if ($editing) {
    $stmt = db()->prepare('SELECT * FROM pelatihan WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $current = $stmt->fetch();

    if (!$current || (int) $current['user_id'] !== $userId) {
        flash('danger', __('pelatihan.forbidden'));
        redirect('mahasiswa/pelatihan.php');
    }
}

$name = input('nama_kegiatan');
$organizer = input('penyelenggara');
$date = input('tanggal');
$description = trim((string) ($_POST['deskripsi'] ?? ''));
$removeCertificate = isset($_POST['remove_certificate']);

$old = [
    'nama_kegiatan' => $name,
    'penyelenggara' => $organizer,
    'tanggal'       => $date,
    'deskripsi'     => $description,
];

$errors = [];

if ($name === '') {
    $errors['nama_kegiatan'] = __('validation.required', ['field' => __('pelatihan.name')]);
} elseif (mb_strlen($name) > 200) {
    $errors['nama_kegiatan'] = __('validation.max', ['field' => __('pelatihan.name'), 'max' => 200]);
}

if ($organizer === '') {
    $errors['penyelenggara'] = __('validation.required', ['field' => __('pelatihan.organizer')]);
} elseif (mb_strlen($organizer) > 200) {
    $errors['penyelenggara'] = __('validation.max', ['field' => __('pelatihan.organizer'), 'max' => 200]);
}

if ($date === '') {
    $errors['tanggal'] = __('validation.required', ['field' => __('pelatihan.date')]);
} else {
    $parsedDate = DateTime::createFromFormat('Y-m-d', $date);
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
        $errors['tanggal'] = __('validation.date');
    }
}

$hasCertificateUpload = isset($_FILES['sertifikat']) && (int) ($_FILES['sertifikat']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
$newCertificate = null;

if (!$errors && $hasCertificateUpload) {
    $upload = store_uploaded_file(
        $_FILES['sertifikat'],
        UPLOAD_CERTIFICATE_DIR,
        UPLOAD_ALLOWED_DOCUMENT_EXT,
        UPLOAD_MAX_DOCUMENT
    );
    if (!$upload['success']) {
        $errors['sertifikat'] = (string) $upload['error'];
    } else {
        $newCertificate = $upload['path'];
    }
}

if ($errors) {
    if ($newCertificate) {
        remove_upload_file($newCertificate);
    }
    set_form_state($old, $errors);
    flash('danger', __('error.general_text'));
    redirect('mahasiswa/pelatihan_form.php' . ($editing ? '?id=' . $id : ''));
}

$oldCertificate = $editing ? ($current['sertifikat'] ?? null) : null;
$certificate = $newCertificate ?? $oldCertificate;
if ($editing && $removeCertificate && $newCertificate === null) {
    $certificate = null;
}

try {
    if ($editing) {
        $stmt = db()->prepare(
            'UPDATE pelatihan SET nama_kegiatan = ?, penyelenggara = ?, tanggal = ?, deskripsi = ?, sertifikat = ?, updated_at = NOW()
             WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([
            $name,
            $organizer,
            $date,
            $description !== '' ? $description : null,
            $certificate,
            $id,
            $userId,
        ]);
        log_activity('update', 'pelatihan', $id, 'Memperbarui pelatihan "' . $name . '".');
        $flash = __('pelatihan.updated');
    } else {
        $stmt = db()->prepare(
            'INSERT INTO pelatihan (user_id, nama_kegiatan, penyelenggara, tanggal, deskripsi, sertifikat, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([$userId, $name, $organizer, $date, $description !== '' ? $description : null, $certificate]);
        $id = (int) db()->lastInsertId();
        log_activity('create', 'pelatihan', $id, 'Menambahkan pelatihan "' . $name . '".');
        $flash = __('pelatihan.saved');
    }
} catch (Throwable $exception) {
    if ($newCertificate) {
        remove_upload_file($newCertificate);
    }
    error_log('Training save failed: ' . $exception->getMessage());
    set_form_state($old, ['general' => __('validation.save_failed')]);
    flash('danger', __('validation.save_failed'));
    redirect('mahasiswa/pelatihan_form.php' . ($editing ? '?id=' . $id : ''));
}

if (($newCertificate || $removeCertificate) && $oldCertificate && $oldCertificate !== $newCertificate) {
    remove_upload_file($oldCertificate);
}

flash('success', $flash);
redirect('mahasiswa/pelatihan.php');
