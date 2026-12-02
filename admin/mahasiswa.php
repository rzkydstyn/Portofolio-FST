<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$q = query_param('q');
$prodi = query_param('prodi');
$status = query_param('status');
if ($prodi !== '' && !in_array($prodi, PROGRAM_STUDI, true)) {
    $prodi = '';
}
if (!in_array($status, ['active', 'inactive'], true)) {
    $status = '';
}

$where = ["u.role = 'mahasiswa'"];
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR mp.nim LIKE ?)';
    array_push($params, $like, $like, $like);
}
if ($prodi !== '') {
    $where[] = 'mp.program_studi = ?';
    $params[] = $prodi;
}
if ($status !== '') {
    $where[] = 'u.is_active = ?';
    $params[] = $status === 'active' ? 1 : 0;
}
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare(
    'SELECT COUNT(*) FROM users u LEFT JOIN mahasiswa_profiles mp ON mp.user_id = u.id WHERE ' . $whereSql
);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$perPage = 10;
$page = min(pagination_page(), total_pages($total, $perPage));
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare(
    "SELECT u.id, u.name, u.email, u.is_active, u.last_login_at, u.created_at AS joined_at,
            mp.nim, mp.program_studi, mp.foto,
            (SELECT COUNT(*) FROM prestasi p WHERE p.user_id = u.id) AS achievement_count,
            (SELECT COUNT(*) FROM prestasi p WHERE p.user_id = u.id AND p.status = 'Terverifikasi') AS verified_count
     FROM users u
     LEFT JOIN mahasiswa_profiles mp ON mp.user_id = u.id
     WHERE $whereSql
     ORDER BY u.name ASC
     LIMIT " . $perPage . ' OFFSET ' . $offset
);
$stmt->execute($params);
$students = $stmt->fetchAll();

$totalStudents = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'mahasiswa'")->fetchColumn();
$activeStudents = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'mahasiswa' AND is_active = 1")->fetchColumn();
$inactiveStudents = $totalStudents - $activeStudents;
$withAchievements = (int) db()->query("SELECT COUNT(DISTINCT user_id) FROM prestasi WHERE status = 'Terverifikasi'")->fetchColumn();
$filterQuery = ['q' => $q, 'prodi' => $prodi, 'status' => $status];

$pageTitle = __('students.title');
$pageDescription = __('students.subtitle');
$activeMenu = 'mahasiswa';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.admin')) ?></div>
        <h1><?= e(__('students.title')) ?></h1>
        <p><?= e(__('students.subtitle')) ?></p>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card"><div class="stat-card-inner"><div class="stat-icon stat-blue"><i class="bi bi-people-fill"></i></div><div class="stat-value"><?= e(format_number($totalStudents)) ?></div><div class="stat-label"><?= e(__('dashboard.stat.students')) ?></div></div></div>
    <div class="stat-card"><div class="stat-card-inner"><div class="stat-icon stat-teal"><i class="bi bi-person-check-fill"></i></div><div class="stat-value"><?= e(format_number($activeStudents)) ?></div><div class="stat-label"><?= e(__('common.active')) ?></div></div></div>
    <div class="stat-card"><div class="stat-card-inner"><div class="stat-icon stat-rose"><i class="bi bi-person-dash-fill"></i></div><div class="stat-value"><?= e(format_number($inactiveStudents)) ?></div><div class="stat-label"><?= e(__('common.inactive')) ?></div></div></div>
    <div class="stat-card"><div class="stat-card-inner"><div class="stat-icon stat-purple"><i class="bi bi-trophy-fill"></i></div><div class="stat-value"><?= e(format_number($withAchievements)) ?></div><div class="stat-label"><?= e(__('home.stats_verified')) ?></div><a class="stat-link" href="<?= e(url('admin/ranking.php')) ?>"><?= e(__('nav.ranking')) ?> <i class="bi bi-arrow-right"></i></a></div></div>
</div>

<form method="get" action="<?= e(url('admin/mahasiswa.php')) ?>" class="surface-card filter-card">
    <div class="filter-form">
        <div class="search-wrap">
            <i class="bi bi-search"></i>
            <label for="studentSearch" class="visually-hidden"><?= e(__('common.search')) ?></label>
            <input type="search" class="form-control" id="studentSearch" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('students.search_placeholder')) ?>">
        </div>
        <label for="studentProdi" class="visually-hidden"><?= e(__('students.filter_prodi')) ?></label>
        <select class="form-select" id="studentProdi" name="prodi">
            <option value=""><?= e(__('common.all_prodi')) ?></option>
            <?php foreach (PROGRAM_STUDI as $program): ?>
                <option value="<?= e($program) ?>" <?= $prodi === $program ? 'selected' : '' ?>><?= e($program) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="studentStatus" class="visually-hidden"><?= e(__('students.account_status')) ?></label>
        <select class="form-select" id="studentStatus" name="status">
            <option value=""><?= e(__('common.all')) ?></option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>><?= e(__('common.active')) ?></option>
            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>><?= e(__('common.inactive')) ?></option>
        </select>
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i><?= e(__('common.filter')) ?></button>
        <?php if (array_filter($filterQuery)): ?><a href="<?= e(url('admin/mahasiswa.php')) ?>" class="btn btn-ghost"><?= e(__('common.reset')) ?></a><?php endif; ?>
    </div>
    <div class="filter-meta"><strong><?= e(__('common.showing', ['from' => $total > 0 ? $offset + 1 : 0, 'to' => min($offset + $perPage, $total), 'total' => format_number($total)])) ?></strong></div>
</form>

<div class="surface-card table-card">
    <?php if ($students): ?>
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th><?= e(__('common.student')) ?></th>
                        <th><?= e(__('common.prodi')) ?></th>
                        <th class="text-center"><?= e(__('students.verified_count')) ?></th>
                        <th><?= e(__('students.account_status')) ?></th>
                        <th><?= e(__('students.last_login')) ?></th>
                        <th class="text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td>
                                <div class="table-person">
                                    <?= avatar_html($student['foto'] ?? null, (string) $student['name'], 'avatar-sm') ?>
                                    <div class="min-w-0">
                                        <a href="<?= e(url('admin/mahasiswa_detail.php?id=' . (int) $student['id'])) ?>" class="name d-block text-truncate"><?= e($student['name']) ?></a>
                                        <div class="meta text-truncate"><?= e($student['email']) ?></div>
                                        <div class="meta"><?= e($student['nim'] ?? __('students.no_profile')) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="small"><?= e($student['program_studi'] ?? '-') ?></span></td>
                            <td class="text-center">
                                <span class="fw-bold text-primary"><?= (int) $student['verified_count'] ?></span>
                                <span class="small text-secondary"> / <?= (int) $student['achievement_count'] ?></span>
                            </td>
                            <td>
                                <span class="badge rounded-pill <?= (int) $student['is_active'] === 1 ? 'badge-soft-success' : 'badge-soft-danger' ?>">
                                    <?= e((int) $student['is_active'] === 1 ? __('common.active') : __('common.inactive')) ?>
                                </span>
                            </td>
                            <td><span class="small text-secondary"><?= e($student['last_login_at'] ? format_datetime($student['last_login_at']) : __('students.never_login')) ?></span></td>
                            <td class="text-end">
                                <div class="table-actions justify-content-end">
                                    <a href="<?= e(url('admin/mahasiswa_detail.php?id=' . (int) $student['id'])) ?>" class="btn btn-ghost" data-bs-toggle="tooltip" title="<?= e(__('common.detail')) ?>"><i class="bi bi-eye"></i></a>
                                    <a href="<?= e(url('admin/mahasiswa_edit.php?id=' . (int) $student['id'])) ?>" class="btn btn-ghost" data-bs-toggle="tooltip" title="<?= e(__('common.edit')) ?>"><i class="bi bi-pencil-square"></i></a>
                                    <form method="post" action="<?= e(url('actions/admin_student_toggle.php')) ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
                                        <input type="hidden" name="action" value="<?= (int) $student['is_active'] === 1 ? 'deactivate' : 'activate' ?>">
                                        <input type="hidden" name="back" value="<?= e(current_relative_url()) ?>">
                                        <button type="submit" class="btn btn-ghost <?= (int) $student['is_active'] === 1 ? 'text-warning' : 'text-success' ?>" data-bs-toggle="tooltip" title="<?= e((int) $student['is_active'] === 1 ? __('students.deactivate') : __('students.activate')) ?>">
                                            <i class="bi <?= (int) $student['is_active'] === 1 ? 'bi-toggle-on' : 'bi-toggle-off' ?>"></i>
                                        </button>
                                    </form>
                                    <form method="post" action="<?= e(url('actions/admin_student_delete.php')) ?>" class="d-inline" data-confirm="<?= e(__('students.delete_confirm', ['name' => $student['name']])) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
                                        <input type="hidden" name="back" value="<?= e(current_relative_url()) ?>">
                                        <button type="submit" class="btn btn-ghost text-danger" data-bs-toggle="tooltip" title="<?= e(__('common.delete')) ?>"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="table-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="table-foot-info"><?= e(__('common.showing', ['from' => $offset + 1, 'to' => min($offset + $perPage, $total), 'total' => format_number($total)])) ?></span>
            <?= render_pagination($total, $perPage, $page, 'admin/mahasiswa.php', $filterQuery) ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="bi bi-people"></i></div>
            <h3><?= e(__('students.empty')) ?></h3>
            <p><?= e(__('common.no_results_hint')) ?></p>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
