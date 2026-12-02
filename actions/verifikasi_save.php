<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
require_csrf();

if (!is_post()) {
    redirect('admin/verifikasi.php');
}

$id = (int) input('id');
$status = input('status');
$note = trim((string) ($_POST['catatan_admin'] ?? ''));
$back = input('back');

if (!in_array($status, STATUS_PRESTASI, true)) {
    flash('danger', __('validation.status'));
    redirect_to_path($back, 'admin/verifikasi.php');
}

if ($status === 'Ditolak' && $note === '') {
    flash('danger', __('verifikasi.note_required'));
    redirect_to_path($back, 'admin/verifikasi.php?id=' . $id);
}

if (mb_strlen($note) > 2000) {
    flash('danger', __('validation.max', ['field' => __('verifikasi.note'), 'max' => 2000]));
    redirect_to_path($back, 'admin/verifikasi.php');
}

$stmt = db()->prepare(
    'SELECT p.*, u.name AS owner_name, u.email AS owner_email
     FROM prestasi p JOIN users u ON u.id = p.user_id WHERE p.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$achievement = $stmt->fetch();

if (!$achievement) {
    flash('danger', __('prestasi.not_found'));
    redirect_to_path($back, 'admin/verifikasi.php');
}

$adminId = (int) auth_id();
$noteValue = $note !== '' ? $note : null;

try {
    if ($status === 'Menunggu Verifikasi') {
        $stmt = db()->prepare(
            "UPDATE prestasi SET status = ?, catatan_admin = NULL, verified_by = NULL, verified_at = NULL, updated_at = NOW()
             WHERE id = ?"
        );
        $stmt->execute([$status, $id]);
    } else {
        $stmt = db()->prepare(
            'UPDATE prestasi SET status = ?, catatan_admin = ?, verified_by = ?, verified_at = NOW(), updated_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([$status, $noteValue, $adminId, $id]);
    }
} catch (Throwable $exception) {
    error_log('Verification failed: ' . $exception->getMessage());
    flash('danger', __('validation.save_failed'));
    redirect_to_path($back, 'admin/verifikasi.php');
}

$link = 'mahasiswa/prestasi.php';
if ($status === 'Terverifikasi') {
    create_notification(
        (int) $achievement['user_id'],
        'success',
        __('notif.verified_title'),
        __('notif.verified_message', ['name' => $achievement['nama_kegiatan']]),
        $link
    );
    log_activity(
        'verify',
        'prestasi',
        $id,
        'Memverifikasi prestasi "' . $achievement['nama_kegiatan'] . '" milik ' . $achievement['owner_name'] . '.'
    );
    flash('success', __('verifikasi.approved'));
} elseif ($status === 'Ditolak') {
    create_notification(
        (int) $achievement['user_id'],
        'danger',
        __('notif.rejected_title'),
        __('notif.rejected_message', ['name' => $achievement['nama_kegiatan'], 'note' => $note]),
        $link
    );
    log_activity(
        'reject',
        'prestasi',
        $id,
        'Menolak prestasi "' . $achievement['nama_kegiatan'] . '" milik ' . $achievement['owner_name'] . '.'
    );
    flash('success', __('verifikasi.rejected'));
} else {
    create_notification(
        (int) $achievement['user_id'],
        'warning',
        __('notif.pending_title'),
        __('notif.pending_message', ['name' => $achievement['nama_kegiatan']]),
        $link
    );
    log_activity(
        'update',
        'prestasi',
        $id,
        'Mengembalikan prestasi "' . $achievement['nama_kegiatan'] . '" milik ' . $achievement['owner_name'] . ' ke status menunggu verifikasi.'
    );
    flash('success', __('verifikasi.pending_set'));
}

redirect_to_path($back, 'admin/verifikasi.php');
