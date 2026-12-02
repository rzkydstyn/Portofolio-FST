<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
require_csrf();

if (!is_post()) {
    redirect(dashboard_path());
}

$id = (int) input('id');
$back = input('back');

$stmt = db()->prepare(
    'SELECT p.*, u.name AS owner_name FROM prestasi p JOIN users u ON u.id = p.user_id WHERE p.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$achievement = $stmt->fetch();

if (!$achievement) {
    flash('danger', __('prestasi.not_found'));
    redirect(is_admin() ? 'admin/prestasi.php' : 'mahasiswa/prestasi.php');
}

if (!is_admin() && (int) $achievement['user_id'] !== (int) auth_id()) {
    flash('danger', __('prestasi.forbidden'));
    redirect('mahasiswa/prestasi.php');
}

try {
    $stmt = db()->prepare('DELETE FROM prestasi WHERE id = ?');
    $stmt->execute([$id]);
} catch (Throwable $exception) {
    error_log('Achievement delete failed: ' . $exception->getMessage());
    flash('danger', __('validation.delete_failed'));
    redirect_to_path($back, is_admin() ? 'admin/prestasi.php' : 'mahasiswa/prestasi.php');
}

remove_upload_file($achievement['dokumen_bukti'] ?? null);
remove_upload_file($achievement['foto_dokumentasi'] ?? null);

log_activity(
    'delete',
    'prestasi',
    $id,
    'Menghapus prestasi "' . $achievement['nama_kegiatan'] . '" milik ' . $achievement['owner_name'] . '.'
);

flash('success', __('prestasi.deleted'));
redirect_to_path($back, is_admin() ? 'admin/prestasi.php' : 'mahasiswa/prestasi.php');
