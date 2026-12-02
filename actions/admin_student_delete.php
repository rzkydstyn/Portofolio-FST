<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
require_csrf();

if (!is_post()) {
    redirect('admin/mahasiswa.php');
}

$id = (int) input('id');
$back = input('back');
$student = find_user_by_id($id);

if (!$student || $student['role'] !== 'mahasiswa') {
    flash('danger', __('validation.not_found'));
    redirect_to_path($back, 'admin/mahasiswa.php');
}

$files = [];
if (!empty($student['foto'])) {
    $files[] = $student['foto'];
}

$stmt = db()->prepare('SELECT dokumen_bukti, foto_dokumentasi FROM prestasi WHERE user_id = ?');
$stmt->execute([$id]);
foreach ($stmt->fetchAll() as $row) {
    if (!empty($row['dokumen_bukti'])) {
        $files[] = $row['dokumen_bukti'];
    }
    if (!empty($row['foto_dokumentasi'])) {
        $files[] = $row['foto_dokumentasi'];
    }
}

$stmt = db()->prepare('SELECT sertifikat FROM pelatihan WHERE user_id = ?');
$stmt->execute([$id]);
foreach ($stmt->fetchAll() as $row) {
    if (!empty($row['sertifikat'])) {
        $files[] = $row['sertifikat'];
    }
}

try {
    $stmt = db()->prepare('DELETE FROM users WHERE id = ? AND role = ?');
    $stmt->execute([$id, 'mahasiswa']);
} catch (Throwable $exception) {
    error_log('Admin student delete failed: ' . $exception->getMessage());
    flash('danger', __('validation.delete_failed'));
    redirect_to_path($back, 'admin/mahasiswa.php');
}

foreach (array_unique($files) as $file) {
    remove_upload_file($file);
}

log_activity(
    'delete',
    'mahasiswa',
    $id,
    'Menghapus akun mahasiswa ' . $student['name'] . ' (' . ($student['nim'] ?? '-') . ') beserta seluruh datanya.'
);

flash('success', __('students.deleted'));
redirect_to_path($back, 'admin/mahasiswa.php');
