<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();
require_csrf();

if (!is_post()) {
    redirect('mahasiswa/pelatihan.php');
}

$id = (int) input('id');
$userId = (int) auth_id();

$stmt = db()->prepare('SELECT * FROM pelatihan WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$training = $stmt->fetch();

if (!$training) {
    flash('danger', __('pelatihan.not_found'));
    redirect('mahasiswa/pelatihan.php');
}

if ((int) $training['user_id'] !== $userId) {
    flash('danger', __('pelatihan.forbidden'));
    redirect('mahasiswa/pelatihan.php');
}

try {
    $stmt = db()->prepare('DELETE FROM pelatihan WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
} catch (Throwable $exception) {
    error_log('Training delete failed: ' . $exception->getMessage());
    flash('danger', __('validation.delete_failed'));
    redirect('mahasiswa/pelatihan.php');
}

remove_upload_file($training['sertifikat'] ?? null);
log_activity('delete', 'pelatihan', $id, 'Menghapus pelatihan "' . $training['nama_kegiatan'] . '".');
flash('success', __('pelatihan.deleted'));
redirect('mahasiswa/pelatihan.php');
