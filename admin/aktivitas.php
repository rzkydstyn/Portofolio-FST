<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$actor = query_param('actor');
$action = query_param('action');
$from = query_param('from');
$to = query_param('to');

$validDate = static function (string $value): bool {
    if ($value === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
};

if (!$validDate($from)) {
    $from = '';
}
if (!$validDate($to)) {
    $to = '';
}
if ($from !== '' && $to !== '' && $from > $to) {
    [$from, $to] = [$to, $from];
}

$actions = db()->query('SELECT DISTINCT action FROM activity_logs ORDER BY action ASC')->fetchAll(PDO::FETCH_COLUMN);
if ($action !== '' && !in_array($action, $actions, true)) {
    $action = '';
}

$where = ['1 = 1'];
$params = [];
if ($actor !== '') {
    $like = '%' . $actor . '%';
    $where[] = '(u.name LIKE ? OR u.email LIKE ?)';
    array_push($params, $like, $like);
}
if ($action !== '') {
    $where[] = 'l.action = ?';
    $params[] = $action;
}
if ($from !== '') {
    $where[] = 'DATE(l.created_at) >= ?';
    $params[] = $from;
}
if ($to !== '') {
    $where[] = 'DATE(l.created_at) <= ?';
    $params[] = $to;
}
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare(
    'SELECT COUNT(*) FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id WHERE ' . $whereSql
);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$perPage = 20;
$page = min(pagination_page(), total_pages($total, $perPage));
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare(
    'SELECT l.*, u.name AS actor_name, u.email AS actor_email, u.role AS actor_role
     FROM activity_logs l
     LEFT JOIN users u ON u.id = l.user_id
     WHERE ' . $whereSql . '
     ORDER BY l.created_at DESC, l.id DESC
     LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$filterQuery = ['actor' => $actor, 'action' => $action, 'from' => $from, 'to' => $to];
$hasFilters = (bool) array_filter($filterQuery);
$todayCount = (int) db()->query('SELECT COUNT(*) FROM activity_logs WHERE DATE(created_at) = CURDATE()')->fetchColumn();
$weekCount = (int) db()->query('SELECT COUNT(*) FROM activity_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)')->fetchColumn();
$totalLogs = (int) db()->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn();

$pageTitle = __('activity.title');
$pageDescription = __('activity.subtitle');
$activeMenu = 'aktivitas';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.admin')) ?></div>
        <h1><?= e(__('activity.title')) ?></h1>
        <p><?= e(__('activity.subtitle')) ?></p>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="surface-card p-3 d-flex align-items-center gap-3 h-100">
            <span class="stat-icon stat-blue mb-0"><i class="bi bi-clock-history"></i></span>
            <div><div class="fw-bold fs-5"><?= e(format_number($totalLogs)) ?></div><div class="small text-secondary"><?= e(__('common.total')) ?></div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="surface-card p-3 d-flex align-items-center gap-3 h-100">
            <span class="stat-icon stat-teal mb-0"><i class="bi bi-calendar-check-fill"></i></span>
            <div><div class="fw-bold fs-5"><?= e(format_number($todayCount)) ?></div><div class="small text-secondary"><?= e(__('activity.today')) ?> · <?= e(format_short_date(date('Y-m-d'))) ?></div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="surface-card p-3 d-flex align-items-center gap-3 h-100">
            <span class="stat-icon stat-purple mb-0"><i class="bi bi-graph-up-arrow"></i></span>
            <div><div class="fw-bold fs-5"><?= e(format_number($weekCount)) ?></div><div class="small text-secondary"><?= e(__('activity.last_7_days')) ?></div></div>
        </div>
    </div>
</div>

<form method="get" action="<?= e(url('admin/aktivitas.php')) ?>" class="surface-card filter-card">
    <div class="filter-form">
        <div class="search-wrap">
            <i class="bi bi-person-search"></i>
            <label for="activityActor" class="visually-hidden"><?= e(__('activity.actor')) ?></label>
            <input type="search" class="form-control" id="activityActor" name="actor" value="<?= e($actor) ?>" placeholder="<?= e(__('activity.filter_actor')) ?>">
        </div>
        <label for="activityAction" class="visually-hidden"><?= e(__('activity.action')) ?></label>
        <select class="form-select" id="activityAction" name="action">
            <option value=""><?= e(__('activity.filter_action')) ?></option>
            <?php foreach ($actions as $item): ?>
                <option value="<?= e($item) ?>" <?= $action === $item ? 'selected' : '' ?>><?= e(activity_action_label((string) $item)) ?></option>
            <?php endforeach; ?>
        </select>
        <div>
            <label class="form-label small mb-1" for="activityFrom"><?= e(__('activity.from')) ?></label>
            <input type="date" class="form-control" id="activityFrom" name="from" value="<?= e($from) ?>">
        </div>
        <div>
            <label class="form-label small mb-1" for="activityTo"><?= e(__('activity.to')) ?></label>
            <input type="date" class="form-control" id="activityTo" name="to" value="<?= e($to) ?>">
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i><?= e(__('common.filter')) ?></button>
        <?php if ($hasFilters): ?>
            <a href="<?= e(url('admin/aktivitas.php')) ?>" class="btn btn-ghost"><?= e(__('common.reset')) ?></a>
        <?php endif; ?>
    </div>
    <div class="filter-meta"><strong><?= e(__('common.showing', ['from' => $total > 0 ? $offset + 1 : 0, 'to' => min($offset + $perPage, $total), 'total' => format_number($total)])) ?></strong></div>
</form>

<div class="surface-card table-card">
    <?php if ($logs): ?>
        <div class="table-responsive">
            <table class="table table-modern align-middle">
                <thead>
                    <tr>
                        <th><?= e(__('activity.actor')) ?></th>
                        <th><?= e(__('activity.action')) ?></th>
                        <th><?= e(__('activity.description')) ?></th>
                        <th><?= e(__('activity.entity')) ?></th>
                        <th><?= e(__('activity.ip')) ?></th>
                        <th><?= e(__('activity.time')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td style="min-width:190px;">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="activity-dot <?= e(activity_action_class((string) $log['action'])) ?>"><i class="bi <?= e(activity_action_icon((string) $log['action'])) ?>"></i></span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-dark text-truncate"><?= e($log['actor_name'] ?? __('activity.system')) ?></div>
                                        <div class="small text-secondary text-truncate"><?= e($log['actor_role'] ? role_label((string) $log['actor_role']) : '-') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-soft-primary rounded-pill"><?= e(activity_action_label((string) $log['action'])) ?></span></td>
                            <td style="min-width:260px;"><span class="small"><?= e($log['description'] ?: '-') ?></span></td>
                            <td>
                                <?php if (!empty($log['entity_type'])): ?>
                                    <span class="small text-secondary"><?= e($log['entity_type']) ?><?= $log['entity_id'] !== null ? ' #' . (int) $log['entity_id'] : '' ?></span>
                                <?php else: ?>
                                    <span class="small text-secondary">—</span>
                                <?php endif; ?>
                            </td>
                            <td><code class="small"><?= e($log['ip_address'] ?: '-') ?></code></td>
                            <td><span class="small text-secondary text-nowrap"><?= e(format_datetime($log['created_at'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="table-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="table-foot-info"><?= e(__('common.showing', ['from' => $offset + 1, 'to' => min($offset + $perPage, $total), 'total' => format_number($total)])) ?></span>
            <?= render_pagination($total, $perPage, $page, 'admin/aktivitas.php', $filterQuery) ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="bi bi-clock-history"></i></div>
            <h3><?= e(__('activity.empty')) ?></h3>
            <p><?= e(__('activity.empty_hint')) ?></p>
            <?php if ($hasFilters): ?>
                <a href="<?= e(url('admin/aktivitas.php')) ?>" class="btn btn-soft-primary btn-sm"><?= e(__('common.reset')) ?></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
