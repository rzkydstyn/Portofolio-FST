<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();

$studentId = (int) auth_id();
$openId = (int) query_param('id');

if ($openId > 0) {
    $stmt = db()->prepare('SELECT * FROM notifications WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$openId, $studentId]);
    $notification = $stmt->fetch();

    if (!$notification) {
        flash('danger', __('notif.not_found'));
        redirect('mahasiswa/notifikasi.php');
    }

    if ((int) $notification['is_read'] === 0) {
        mark_notification_read($openId, $studentId);
        log_activity('read_notifications', 'notification', $openId, 'Membuka notifikasi "' . $notification['judul'] . '".');
    }

    $target = (string) ($notification['link'] ?? '');
    if ($target !== '') {
        if (!preg_match('~^https?://~i', $target)) {
            $target = '/' . ltrim($target, '/');
        }
        redirect_to_path($target, 'mahasiswa/notifikasi.php');
    }

    redirect('mahasiswa/notifikasi.php');
}

$status = query_param('status');
if (!in_array($status, ['all', 'unread'], true)) {
    $status = 'all';
}

$where = 'WHERE user_id = ?';
$params = [$studentId];
if ($status === 'unread') {
    $where .= ' AND is_read = 0';
}

$countStmt = db()->prepare('SELECT COUNT(*) FROM notifications ' . $where);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$perPage = 10;
$page = min(pagination_page(), total_pages($total, $perPage));
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare(
    'SELECT * FROM notifications ' . $where . ' ORDER BY created_at DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

$unreadTotal = unread_notification_count($studentId);
$pageTitle = __('notif.title');
$pageDescription = __('notif.subtitle');
$activeMenu = 'notifikasi';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.student')) ?></div>
        <h1><?= e(__('notif.title')) ?></h1>
        <p><?= e(__('notif.subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <?php if ($unreadTotal > 0): ?>
            <form method="post" action="<?= e(url('actions/notification_read.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="mode" value="all">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check2-all me-1"></i><?= e(__('notif.mark_all')) ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="surface-card table-card">
    <div class="surface-head flex-wrap">
        <div>
            <h2><?= e(__('notif.title')) ?></h2>
            <p><?= e(__('notif.unread_count', ['count' => $unreadTotal])) ?></p>
        </div>
        <div class="btn-group btn-group-sm" role="group" aria-label="<?= e(__('common.filter')) ?>">
            <a href="<?= e(query_url('mahasiswa/notifikasi.php', ['status' => 'all'])) ?>" class="btn <?= $status === 'all' ? 'btn-primary' : 'btn-ghost' ?>"><?= e(__('common.all')) ?></a>
            <a href="<?= e(query_url('mahasiswa/notifikasi.php', ['status' => 'unread'])) ?>" class="btn <?= $status === 'unread' ? 'btn-primary' : 'btn-ghost' ?>"><?= e(__('notif.unread')) ?><?php if ($unreadTotal > 0): ?> <span class="badge bg-light text-dark ms-1"><?= $unreadTotal ?></span><?php endif; ?></a>
        </div>
    </div>

    <?php if ($notifications): ?>
        <?php foreach ($notifications as $notification): ?>
            <div class="notification-row align-items-start <?= (int) $notification['is_read'] === 0 ? 'is-unread' : '' ?>">
                <span class="notification-icon"><i class="bi <?= e(notification_icon((string) $notification['tipe'])) ?>"></i></span>
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="fw-semibold"><?= e($notification['judul']) ?></span>
                        <?php if ((int) $notification['is_read'] === 0): ?>
                            <span class="badge badge-soft-primary rounded-pill"><?= e(__('notif.unread')) ?></span>
                        <?php else: ?>
                            <span class="badge badge-soft-success rounded-pill"><?= e(__('notif.read')) ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="small text-secondary mb-1 mt-1"><?= e($notification['pesan']) ?></p>
                    <div class="small text-secondary"><i class="bi bi-clock me-1"></i><?= e(format_datetime($notification['created_at'])) ?></div>
                </div>
                <div class="d-flex flex-column flex-sm-row gap-1 ms-auto">
                    <a href="<?= e(url('mahasiswa/notifikasi.php?id=' . (int) $notification['id'])) ?>" class="btn btn-soft-primary btn-sm">
                        <?= e(__('notif.open')) ?> <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <?php if ((int) $notification['is_read'] === 0): ?>
                        <form method="post" action="<?= e(url('actions/notification_read.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $notification['id'] ?>">
                            <button type="submit" class="btn btn-ghost btn-sm" title="<?= e(__('notif.mark_read')) ?>"><i class="bi bi-check2"></i></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <div class="table-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="table-foot-info"><?= e(__('common.showing', ['from' => $offset + 1, 'to' => min($offset + $perPage, $total), 'total' => format_number($total)])) ?></span>
            <?= render_pagination($total, $perPage, $page, 'mahasiswa/notifikasi.php', ['status' => $status]) ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="bi bi-bell-slash"></i></div>
            <h3><?= e(__('notif.empty')) ?></h3>
            <p><?= e(__('notif.empty_hint')) ?></p>
            <a href="<?= e(url('mahasiswa/prestasi.php')) ?>" class="btn btn-soft-primary btn-sm"><?= e(__('nav.achievements')) ?></a>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
