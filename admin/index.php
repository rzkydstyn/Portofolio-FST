<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$totalStudents = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'mahasiswa'")->fetchColumn();
$totalAchievements = (int) db()->query('SELECT COUNT(*) FROM prestasi')->fetchColumn();
$verifiedCount = (int) db()->query("SELECT COUNT(*) FROM prestasi WHERE status = 'Terverifikasi'")->fetchColumn();
$pendingCount = (int) db()->query("SELECT COUNT(*) FROM prestasi WHERE status = 'Menunggu Verifikasi'")->fetchColumn();
$rejectedCount = (int) db()->query("SELECT COUNT(*) FROM prestasi WHERE status = 'Ditolak'")->fetchColumn();
$organizationCount = (int) db()->query('SELECT COUNT(*) FROM organisasi')->fetchColumn();
$trainingCount = (int) db()->query('SELECT COUNT(*) FROM pelatihan')->fetchColumn();

$pendingRows = db()->query(
    "SELECT p.id, p.nama_kegiatan, p.kategori, p.tingkat, p.tanggal, u.name AS student_name, mp.nim, mp.program_studi
     FROM prestasi p
     JOIN users u ON u.id = p.user_id
     LEFT JOIN mahasiswa_profiles mp ON mp.user_id = p.user_id
     WHERE p.status = 'Menunggu Verifikasi'
     ORDER BY p.created_at ASC, p.id ASC
     LIMIT 7"
)->fetchAll();

$recentActivities = db()->query(
    'SELECT l.*, u.name AS actor_name
     FROM activity_logs l
     LEFT JOIN users u ON u.id = l.user_id
     ORDER BY l.created_at DESC, l.id DESC
     LIMIT 8'
)->fetchAll();

$topStudents = top_students(5);
$categoryRows = db()->query('SELECT kategori, COUNT(*) AS total FROM prestasi GROUP BY kategori ORDER BY total DESC')->fetchAll();
$yearRows = db()->query('SELECT YEAR(tanggal) AS tahun, COUNT(*) AS total FROM prestasi GROUP BY YEAR(tanggal) ORDER BY tahun ASC')->fetchAll();

$categoryLabels = array_map(static fn(array $row): string => category_label((string) $row['kategori']), $categoryRows);
$categoryData = array_map(static fn(array $row): int => (int) $row['total'], $categoryRows);
$yearLabels = array_map(static fn(array $row): string => (string) $row['tahun'], $yearRows);
$yearData = array_map(static fn(array $row): int => (int) $row['total'], $yearRows);

$pageTitle = __('dashboard.admin.title');
$pageDescription = __('dashboard.admin.subtitle');
$activeMenu = 'dashboard';

$categoryLabelsJs = json_encode($categoryLabels, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$categoryDataJs = json_encode($categoryData);
$yearLabelsJs = json_encode($yearLabels, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$yearDataJs = json_encode($yearData);

$extraScripts = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    'use strict';
    if (!window.Chart) return;
    Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
    Chart.defaults.color = '#64748b';

    var categoryCanvas = document.getElementById('adminCategoryChart');
    if (categoryCanvas) {
        new Chart(categoryCanvas, {
            type: 'doughnut',
            data: {
                labels: {$categoryLabelsJs},
                datasets: [{
                    data: {$categoryDataJs},
                    backgroundColor: ['#4f46e5', '#0f766e', '#7e22ce', '#f59e0b', '#0e7490', '#be123c', '#15803d'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, padding: 12 } } }
            }
        });
    }

    var yearCanvas = document.getElementById('adminYearChart');
    if (yearCanvas) {
        new Chart(yearCanvas, {
            type: 'bar',
            data: {
                labels: {$yearLabelsJs},
                datasets: [{ label: 'Prestasi', data: {$yearDataJs}, backgroundColor: '#4f46e5', borderRadius: 8, maxBarThickness: 34 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f7' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
})();
</script>
HTML;

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.admin')) ?></div>
        <h1><?= e(__('dashboard.admin.title')) ?></h1>
        <p><?= e(__('dashboard.admin.subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('admin/verifikasi.php')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-patch-check me-1"></i><?= e(__('verifikasi.queue')) ?><?php if ($pendingCount > 0): ?> <span class="badge bg-white text-primary ms-1"><?= $pendingCount ?></span><?php endif; ?></a>
        <a href="<?= e(url('admin/laporan.php')) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-text me-1"></i><?= e(__('nav.reports')) ?></a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-blue"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value"><?= e(format_number($totalStudents)) ?></div>
            <div class="stat-label"><?= e(__('dashboard.stat.students')) ?></div>
            <a class="stat-link" href="<?= e(url('admin/mahasiswa.php')) ?>"><?= e(__('students.manage')) ?> <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-purple"><i class="bi bi-trophy-fill"></i></div>
            <div class="stat-value"><?= e(format_number($totalAchievements)) ?></div>
            <div class="stat-label"><?= e(__('dashboard.stat.achievements')) ?></div>
            <a class="stat-link" href="<?= e(url('admin/prestasi.php')) ?>"><?= e(__('common.view_all')) ?> <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-teal"><i class="bi bi-patch-check-fill"></i></div>
            <div class="stat-value"><?= e(format_number($verifiedCount)) ?></div>
            <div class="stat-label"><?= e(__('dashboard.stat.verified')) ?></div>
            <a class="stat-link" href="<?= e(url('admin/prestasi.php?status=' . rawurlencode('Terverifikasi'))) ?>"><?= e(__('common.detail')) ?> <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-amber"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-value"><?= e(format_number($pendingCount)) ?></div>
            <div class="stat-label"><?= e(__('dashboard.stat.pending')) ?></div>
            <a class="stat-link" href="<?= e(url('admin/verifikasi.php')) ?>"><?= e(__('dashboard.all_pending')) ?> <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="surface-card p-3 d-flex align-items-center gap-3">
            <span class="stat-icon stat-cyan mb-0"><i class="bi bi-diagram-3-fill"></i></span>
            <div><div class="fw-bold fs-5"><?= e(format_number($organizationCount)) ?></div><div class="small text-secondary"><?= e(__('dashboard.stat.organizations')) ?></div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="surface-card p-3 d-flex align-items-center gap-3">
            <span class="stat-icon stat-teal mb-0"><i class="bi bi-easel2-fill"></i></span>
            <div><div class="fw-bold fs-5"><?= e(format_number($trainingCount)) ?></div><div class="small text-secondary"><?= e(__('dashboard.stat.trainings')) ?></div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="surface-card p-3 d-flex align-items-center gap-3">
            <span class="stat-icon stat-rose mb-0"><i class="bi bi-x-octagon-fill"></i></span>
            <div><div class="fw-bold fs-5"><?= e(format_number($rejectedCount)) ?></div><div class="small text-secondary"><?= e(__('dashboard.stat.rejected')) ?></div></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-5">
        <div class="surface-card chart-card">
            <div class="surface-head">
                <div>
                    <h2><?= e(__('dashboard.chart.category_title')) ?></h2>
                    <p><?= e(__('dashboard.chart.category_subtitle')) ?></p>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-wrap"><canvas id="adminCategoryChart" aria-label="<?= e(__('dashboard.chart.category_title')) ?>" role="img"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-xl-7">
        <div class="surface-card chart-card">
            <div class="surface-head">
                <div>
                    <h2><?= e(__('dashboard.chart.year_title')) ?></h2>
                    <p><?= e(__('dashboard.chart.year_subtitle')) ?></p>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-wrap"><canvas id="adminYearChart" aria-label="<?= e(__('dashboard.chart.year_title')) ?>" role="img"></canvas></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="surface-card table-card mb-3">
            <div class="surface-head">
                <div>
                    <h2><?= e(__('dashboard.recent_pending')) ?></h2>
                    <p><?= e(__('dashboard.recent_pending_subtitle')) ?></p>
                </div>
                <a href="<?= e(url('admin/verifikasi.php')) ?>" class="btn btn-soft-primary btn-sm"><?= e(__('common.view_all')) ?></a>
            </div>
            <?php if ($pendingRows): ?>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th><?= e(__('common.student')) ?></th>
                                <th><?= e(__('prestasi.name')) ?></th>
                                <th><?= e(__('common.level')) ?></th>
                                <th><?= e(__('common.date')) ?></th>
                                <th class="text-end"><?= e(__('common.actions')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingRows as $row): ?>
                                <tr>
                                    <td>
                                        <div class="table-person">
                                            <div class="min-w-0">
                                                <div class="name text-truncate"><?= e($row['student_name']) ?></div>
                                                <div class="meta"><?= e(($row['nim'] ?? '-') . ' · ' . ($row['program_studi'] ?? '-')) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="fw-semibold"><?= e(excerpt($row['nama_kegiatan'], 45)) ?></span></td>
                                    <td><?= level_badge((string) $row['tingkat']) ?></td>
                                    <td><span class="small text-secondary"><?= e(format_short_date($row['tanggal'])) ?></span></td>
                                    <td class="text-end"><a href="<?= e(url('admin/verifikasi.php#achievement-' . (int) $row['id'])) ?>" class="btn btn-soft-primary btn-sm"><?= e(__('verifikasi.review')) ?></a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state py-4">
                    <div class="empty-icon mb-2"><i class="bi bi-patch-check"></i></div>
                    <h3><?= e(__('dashboard.no_pending')) ?></h3>
                </div>
            <?php endif; ?>
        </div>

        <div class="surface-card">
            <div class="surface-head">
                <div>
                    <h2><?= e(__('dashboard.recent_activity')) ?></h2>
                    <p><?= e(__('activity.subtitle')) ?></p>
                </div>
                <a href="<?= e(url('admin/aktivitas.php')) ?>" class="btn btn-ghost btn-sm"><?= e(__('common.view_all')) ?></a>
            </div>
            <?php if ($recentActivities): ?>
                <div>
                    <?php foreach ($recentActivities as $log): ?>
                        <div class="activity-row">
                            <span class="activity-dot <?= e(activity_action_class((string) $log['action'])) ?>"><i class="bi <?= e(activity_action_icon((string) $log['action'])) ?>"></i></span>
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="fw-semibold"><?= e($log['actor_name'] ?? __('activity.system')) ?></span>
                                    <span class="badge badge-soft-primary rounded-pill"><?= e(activity_action_label((string) $log['action'])) ?></span>
                                </div>
                                <div class="small text-secondary"><?= e(excerpt($log['description'] ?? '', 100)) ?></div>
                            </div>
                            <span class="small text-secondary text-nowrap"><?= e(format_datetime($log['created_at'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state py-4"><h3><?= e(__('dashboard.no_activity')) ?></h3></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="surface-card mb-3">
            <div class="surface-head">
                <div>
                    <h2><?= e(__('dashboard.quick_actions')) ?></h2>
                    <p><?= e(__('menu.admin')) ?></p>
                </div>
            </div>
            <div class="card-body d-grid gap-2">
                <a href="<?= e(url('admin/verifikasi.php')) ?>" class="btn btn-soft-primary btn-sm text-start"><i class="bi bi-patch-check me-2"></i><?= e(__('verifikasi.queue')) ?><span class="badge badge-soft-primary ms-auto"><?= $pendingCount ?></span></a>
                <a href="<?= e(url('admin/prestasi.php')) ?>" class="btn btn-ghost btn-sm text-start"><i class="bi bi-trophy me-2 text-primary"></i><?= e(__('nav.achievements')) ?></a>
                <a href="<?= e(url('admin/laporan.php')) ?>" class="btn btn-ghost btn-sm text-start"><i class="bi bi-file-earmark-text me-2 text-primary"></i><?= e(__('nav.reports')) ?></a>
                <a href="<?= e(url('public/portfolios.php')) ?>" class="btn btn-ghost btn-sm text-start"><i class="bi bi-globe2 me-2 text-primary"></i><?= e(__('nav.public_site')) ?></a>
            </div>
        </div>

        <div class="surface-card">
            <div class="surface-head">
                <div>
                    <h2><?= e(__('dashboard.top_students')) ?></h2>
                    <p><?= e(__('dashboard.top_students_subtitle')) ?></p>
                </div>
                <a href="<?= e(url('admin/ranking.php')) ?>" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-right"></i></a>
            </div>
            <?php if ($topStudents): ?>
                <div>
                    <?php foreach ($topStudents as $index => $row): ?>
                        <div class="rank-row">
                            <span class="rank-position <?= $index < 3 ? 'rank-' . ($index + 1) : '' ?>"><?= $index + 1 ?></span>
                            <?= avatar_html($row['foto'] ?? null, (string) $row['name'], 'avatar-sm') ?>
                            <div class="min-w-0 flex-grow-1">
                                <a href="<?= e(url('admin/mahasiswa_detail.php?id=' . (int) $row['id'])) ?>" class="fw-semibold text-dark d-block text-truncate"><?= e($row['name']) ?></a>
                                <div class="small text-secondary text-truncate"><?= e($row['program_studi']) ?> · <?= e($row['nim']) ?></div>
                            </div>
                            <span class="badge badge-soft-success rounded-pill"><?= (int) $row['verified_count'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state py-4"><h3><?= e(__('ranking.empty')) ?></h3></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
