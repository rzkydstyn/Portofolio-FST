<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();
require_csrf();

if (!is_post()) {
    redirect('mahasiswa/organisasi.php');
}

$id = (int) input('id');
$userId = (int) auth_id();

$stmt = db()->prepare('SELECT * FROM organisasi WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$organization = $stmt->fetch();

if (!$organization) {
    flash('danger', __('organisasi.not_found'));
    redirect('mahasiswa/organisasi.php');
}

if ((int) $organization['user_id'] !== $userId) {
    flash('danger', __('organisasi.forbidden'));
    redirect('mahasiswa/organisasi.php');
}

try {
    $stmt = db()->prepare('DELETE FROM organisasi WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
} catch (Throwable $exception) {
    error_log('Organization delete failed: ' . $exception->getMessage());
    flash('danger', __('validation.delete_failed'));
    redirect('mahasiswa/organisasi.php');
}

log_activity('delete', 'organisasi', $id, 'Menghapus pengalaman organisasi "' . $organization['nama_organisasi'] . '".');
flash('success', __('organisasi.deleted'));
redirect('mahasiswa/organisasi.php');
