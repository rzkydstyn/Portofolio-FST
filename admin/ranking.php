<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$q = query_param('q');
$prodi = query_param('prodi');
if ($prodi !== '' && !in_array($prodi, PROGRAM_STUDI, true)) {
    $prodi = '';
}

$page = pagination_page();
$perPage = 10;
$offset = ($page - 1) * $perPage;
[$students, $total] = get_ranking($q, $prodi, $perPage, $offset, true);
$page = min($page, total_pages($total, $perPage));
$offset = ($page - 1) * $perPage;
$topStudents = ($page === 1 && $q === '' && $prodi === '') ? array_slice($students, 0, 3) : [];

$totalVerified = (int) db()->query("SELECT COUNT(*) FROM prestasi WHERE status = 'Terverifikasi'")->fetchColumn();
$totalAchievers = (int) db()->query(
    "SELECT COUNT(DISTINCT user_id) FROM prestasi WHERE status = 'Terverifikasi'"
)->fetchColumn();
$average = $totalAchievers > 0 ? round($totalVerified / $totalAchievers, 1) : 0;

$pageTitle = __('ranking.title');
$pageDescription = __('ranking.subtitle');
$activeMenu = 'ranking';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.admin')) ?></div>
        <h1><?= e(__('ranking.title')) ?></h1>
        <p><?= e(__('ranking.subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('public/ranking.php')) ?>" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">
            <i class="bi bi-globe2 me-1"></i><?= e(__('nav.public_site')) ?>
        </a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-teal"><i class="bi bi-patch-check-fill"></i></div>
            <div class="stat-value"><?= e(format_number($totalVerified)) ?></div>
            <div class="stat-label"><?= e(__('ranking.verified')) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-blue"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value"><?= e(format_number($totalAchievers)) ?></div>
            <div class="stat-label"><?= e(__('report.total_students')) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-purple"><i class="bi bi-calculator-fill"></i></div>
            <div class="stat-value"><?= e(format_number($average)) ?></div>
            <div class="stat-label"><?= e(__('ranking.average')) ?></div>
        </div>
    </div>
</div>

<?php if ($topStudents): ?>
    <div class="row g-3 mb-3">
        <?php foreach ($topStudents as $index => $top): ?>
            <div class="col-md-4">
                <div class="surface-card p-3 h-100 d-flex align-items-center gap-3">
                    <span class="rank-position rank-<?= $index + 1 ?>"><?= $index + 1 ?></span>
                    <?= avatar_html($top['foto'] ?? null, (string) $top['name'], 'avatar-md') ?>
                    <div class="min-w-0 flex-grow-1">
                        <a class="fw-bold text-dark d-block text-truncate" href="<?= e(url('admin/mahasiswa_detail.php?id=' . (int) $top['id'])) ?>"><?= e($top['name']) ?></a>
                        <span class="d-block small text-secondary text-truncate"><?= e($top['program_studi']) ?> · <?= e($top['nim']) ?></span>
                        <span class="badge badge-soft-success rounded-pill mt-1"><?= e(__('home.verified_count', ['count' => (int) $top['verified_count']])) ?></span>
                    </div>
                    <a href="<?= e(public_portfolio_url((string) $top['nim'])) ?>" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i></a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="get" action="<?= e(url('admin/ranking.php')) ?>" class="surface-card filter-card">
    <div class="filter-form">
        <div class="search-wrap">
            <i class="bi bi-search"></i>
            <label for="adminRankingSearch" class="visually-hidden"><?= e(__('common.search')) ?></label>
            <input type="search" class="form-control" id="adminRankingSearch" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('common.search_placeholder')) ?>">
        </div>
        <label for="adminRankingProdi" class="visually-hidden"><?= e(__('common.prodi')) ?></label>
        <select class="form-select" id="adminRankingProdi" name="prodi">
            <option value=""><?= e(__('common.all_prodi')) ?></option>
            <?php foreach (PROGRAM_STUDI as $program): ?>
                <option value="<?= e($program) ?>" <?= $prodi === $program ? 'selected' : '' ?>><?= e($program) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i><?= e(__('common.filter')) ?></button>
        <?php if ($q !== '' || $prodi !== ''): ?>
            <a href="<?= e(url('admin/ranking.php')) ?>" class="btn btn-ghost"><?= e(__('common.reset')) ?></a>
        <?php endif; ?>
    </div>
    <div class="filter-meta"><strong><?= e(__('directory.result_count', ['count' => format_number($total)])) ?></strong> · <?= e(__('ranking.subtitle')) ?></div>
</form>

<div class="surface-card table-card">
    <?php if ($students): ?>
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th style="width:80px;"><?= e(__('ranking.position')) ?></th>
                        <th><?= e(__('ranking.student')) ?></th>
                        <th><?= e(__('ranking.prodi')) ?></th>
                        <th class="text-center"><?= e(__('ranking.verified')) ?></th>
                        <th><?= e(__('ranking.latest')) ?></th>
                        <th class="text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $index => $row): ?>
                        <?php $position = $offset + $index + 1; ?>
                        <tr>
                            <td><span class="rank-position <?= $position <= 3 ? 'rank-' . $position : '' ?>"><?= $position ?></span></td>
                            <td>
                                <div class="table-person">
                                    <?= avatar_html($row['foto'] ?? null, (string) $row['name'], 'avatar-sm') ?>
                                    <div class="min-w-0">
                                        <a class="name d-block text-truncate" href="<?= e(url('admin/mahasiswa_detail.php?id=' . (int) $row['id'])) ?>"><?= e($row['name']) ?></a>
                                        <span class="meta"><?= e($row['nim']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><span class="small"><?= e($row['program_studi']) ?></span></td>
                            <td class="text-center"><span class="rank-points"><?= (int) $row['verified_count'] ?></span></td>
                            <td><span class="small text-secondary"><?= $row['latest_achievement'] ? e(format_short_date((string) $row['latest_achievement'])) : '—' ?></span></td>
                            <td class="text-end">
                                <div class="table-actions justify-content-end">
                                    <a href="<?= e(url('admin/mahasiswa_detail.php?id=' . (int) $row['id'])) ?>" class="btn btn-ghost" data-bs-toggle="tooltip" title="<?= e(__('common.detail')) ?>"><i class="bi bi-eye"></i></a>
                                    <a href="<?= e(public_portfolio_url((string) $row['nim'])) ?>" class="btn btn-soft-primary btn-sm" target="_blank" rel="noopener"><?= e(__('ranking.view_profile')) ?></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="table-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="table-foot-info"><?= e(__('common.showing', ['from' => $total > 0 ? $offset + 1 : 0, 'to' => min($offset + $perPage, $total), 'total' => format_number($total)])) ?></span>
            <?= render_pagination($total, $perPage, $page, 'admin/ranking.php', ['q' => $q, 'prodi' => $prodi]) ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="bi bi-bar-chart-line"></i></div>
            <h3><?= e(__('ranking.empty')) ?></h3>
            <p><?= e(__('ranking.empty_hint')) ?></p>
            <a href="<?= e(url('admin/verifikasi.php')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-patch-check me-1"></i><?= e(__('verifikasi.queue')) ?></a>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
