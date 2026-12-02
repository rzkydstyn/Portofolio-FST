<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
require_csrf();

if (!is_post()) {
    redirect('admin/mahasiswa.php');
}

$id = (int) input('id');
$action = input('action');
$back = input('back');

if (!in_array($action, ['activate', 'deactivate'], true)) {
    flash('danger', __('error.general_text'));
    redirect_to_path($back, 'admin/mahasiswa.php');
}

$student = find_user_by_id($id);
if (!$student || $student['role'] !== 'mahasiswa') {
    flash('danger', __('validation.not_found'));
    redirect_to_path($back, 'admin/mahasiswa.php');
}

$isActive = $action === 'activate' ? 1 : 0;
$stmt = db()->prepare('UPDATE users SET is_active = ?, updated_at = NOW() WHERE id = ?');
$stmt->execute([$isActive, $id]);

log_activity(
    $action,
    'mahasiswa',
    $id,
    ($action === 'activate' ? 'Mengaktifkan' : 'Menonaktifkan') . ' akun mahasiswa ' . $student['name'] . '.'
);

flash('success', $action === 'activate' ? __('students.activated') : __('students.deactivated'));
redirect_to_path($back, 'admin/mahasiswa.php');
