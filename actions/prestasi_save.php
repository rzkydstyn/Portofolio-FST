<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();
require_csrf();

if (!is_post()) {
    redirect('mahasiswa/prestasi.php');
}

$userId = (int) auth_id();
$id = (int) input('id');
$editing = $id > 0;
$current = null;

if ($editing) {
    $stmt = db()->prepare('SELECT * FROM prestasi WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $current = $stmt->fetch();

    if (!$current || (int) $current['user_id'] !== $userId) {
        flash('danger', __('prestasi.forbidden'));
        redirect('mahasiswa/prestasi.php');
    }
}

$name = input('nama_kegiatan');
$category = input('kategori');
$level = input('tingkat');
$organizer = input('penyelenggara');
$date = input('tanggal');
$rank = input('peringkat');
$description = trim((string) ($_POST['deskripsi'] ?? ''));
$removePhoto = isset($_POST['remove_photo']);

$old = [
    'nama_kegiatan' => $name,
    'kategori'      => $category,
    'tingkat'       => $level,
    'penyelenggara' => $organizer,
    'tanggal'       => $date,
    'peringkat'     => $rank,
    'deskripsi'     => $description,
];

$errors = [];

if ($name === '') {
    $errors['nama_kegiatan'] = __('validation.required', ['field' => __('prestasi.name')]);
} elseif (mb_strlen($name) > 200) {
    $errors['nama_kegiatan'] = __('validation.max', ['field' => __('prestasi.name'), 'max' => 200]);
}

if (!in_array($category, KATEGORI_PRESTASI, true)) {
    $errors['kategori'] = __('validation.category');
}

if (!in_array($level, TINGKAT_PRESTASI, true)) {
    $errors['tingkat'] = __('validation.level');
}

if ($organizer === '') {
    $errors['penyelenggara'] = __('validation.required', ['field' => __('prestasi.organizer')]);
} elseif (mb_strlen($organizer) > 200) {
    $errors['penyelenggara'] = __('validation.max', ['field' => __('prestasi.organizer'), 'max' => 200]);
}

if ($date === '') {
    $errors['tanggal'] = __('validation.required', ['field' => __('prestasi.date')]);
} else {
    $parsedDate = DateTime::createFromFormat('Y-m-d', $date);
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
        $errors['tanggal'] = __('validation.date');
    } elseif ($date > date('Y-m-d')) {
        $errors['tanggal'] = __('validation.future_date');
    }
}

if ($rank !== '' && mb_strlen($rank) > 100) {
    $errors['peringkat'] = __('validation.max', ['field' => __('prestasi.rank'), 'max' => 100]);
}

$hasProofUpload = isset($_FILES['dokumen_bukti']) && (int) ($_FILES['dokumen_bukti']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
$hasPhotoUpload = isset($_FILES['foto_dokumentasi']) && (int) ($_FILES['foto_dokumentasi']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if (!$hasProofUpload && (!$editing || empty($current['dokumen_bukti']))) {
    $errors['dokumen_bukti'] = __('validation.file_required');
}

$newProof = null;
$newPhoto = null;

if (!$errors && $hasProofUpload) {
    $upload = store_uploaded_file(
        $_FILES['dokumen_bukti'],
        UPLOAD_PROOF_DIR,
        UPLOAD_ALLOWED_DOCUMENT_EXT,
        UPLOAD_MAX_DOCUMENT
    );
    if (!$upload['success']) {
        $errors['dokumen_bukti'] = (string) $upload['error'];
    } else {
        $newProof = $upload['path'];
    }
}

if (!$errors && $hasPhotoUpload) {
    $upload = store_uploaded_file(
        $_FILES['foto_dokumentasi'],
        UPLOAD_PHOTO_DIR,
        UPLOAD_ALLOWED_IMAGE_EXT,
        UPLOAD_MAX_PHOTO
    );
    if (!$upload['success']) {
        $errors['foto_dokumentasi'] = (string) $upload['error'];
    } else {
        $newPhoto = $upload['path'];
    }
}

if ($errors) {
    if ($newProof) {
        remove_upload_file($newProof);
    }
    if ($newPhoto) {
        remove_upload_file($newPhoto);
    }
    set_form_state($old, $errors);
    flash('danger', __('error.general_text'));
    redirect('mahasiswa/prestasi_form.php' . ($editing ? '?id=' . $id : ''));
}

$oldProof = $editing ? ($current['dokumen_bukti'] ?? null) : null;
$oldPhoto = $editing ? ($current['foto_dokumentasi'] ?? null) : null;
$proof = $newProof ?? $oldProof;
$photo = $newPhoto ?? $oldPhoto;
if ($editing && $removePhoto && $newPhoto === null) {
    $photo = null;
}

$descriptionValue = $description !== '' ? $description : null;
$rankValue = $rank !== '' ? $rank : null;

try {
    if ($editing) {
        $stmt = db()->prepare(
            "UPDATE prestasi
             SET nama_kegiatan = ?, kategori = ?, tingkat = ?, penyelenggara = ?, tanggal = ?, peringkat = ?,
                 deskripsi = ?, dokumen_bukti = ?, foto_dokumentasi = ?, status = 'Menunggu Verifikasi',
                 catatan_admin = NULL, verified_by = NULL, verified_at = NULL, updated_at = NOW()
             WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([
            $name,
            $category,
            $level,
            $organizer,
            $date,
            $rankValue,
            $descriptionValue,
            $proof,
            $photo,
            $id,
            $userId,
        ]);
        log_activity('update', 'prestasi', $id, 'Memperbarui prestasi "' . $name . '".');
        $flash = __('prestasi.updated');
    } else {
        $stmt = db()->prepare(
            "INSERT INTO prestasi
                (user_id, nama_kegiatan, kategori, tingkat, penyelenggara, tanggal, peringkat, deskripsi,
                 dokumen_bukti, foto_dokumentasi, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu Verifikasi', NOW(), NOW())"
        );
        $stmt->execute([
            $userId,
            $name,
            $category,
            $level,
            $organizer,
            $date,
            $rankValue,
            $descriptionValue,
            $proof,
            $photo,
        ]);
        $id = (int) db()->lastInsertId();
        log_activity('create', 'prestasi', $id, 'Menambahkan prestasi "' . $name . '".');
        $flash = __('prestasi.saved');
    }
} catch (Throwable $exception) {
    if ($newProof) {
        remove_upload_file($newProof);
    }
    if ($newPhoto) {
        remove_upload_file($newPhoto);
    }
    error_log('Achievement save failed: ' . $exception->getMessage());
    set_form_state($old, ['general' => __('validation.save_failed')]);
    flash('danger', __('validation.save_failed'));
    redirect('mahasiswa/prestasi_form.php' . ($editing ? '?id=' . $id : ''));
}

if ($newProof && $oldProof && $oldProof !== $newProof) {
    remove_upload_file($oldProof);
}
if (($newPhoto || $removePhoto) && $oldPhoto && $oldPhoto !== $newPhoto) {
    remove_upload_file($oldPhoto);
}

flash('success', $flash);
redirect('mahasiswa/prestasi.php');
