<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();
require_csrf();

if (!is_post()) {
    redirect('mahasiswa/notifikasi.php');
}

$userId = (int) auth_id();
$mode = input('mode');

if ($mode === 'all') {
    $count = mark_all_notifications_read($userId);
    if ($count > 0) {
        log_activity('read_notifications', 'notification', null, 'Menandai ' . $count . ' notifikasi sebagai sudah dibaca.');
    }
    flash('success', __('notif.all_read'));
    redirect('mahasiswa/notifikasi.php');
}

$id = (int) input('id');
if ($id > 0 && mark_notification_read($id, $userId)) {
    flash('success', __('notif.read_success'));
} else {
    flash('danger', __('notif.not_found'));
}

redirect('mahasiswa/notifikasi.php');
