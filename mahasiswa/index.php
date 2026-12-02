<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();

$studentId = (int) auth_id();
$student = find_user_by_id($studentId);
if (!$student) {
    logout_session();
    redirect('auth/login.php');
}

$profile = get_student_profile($studentId) ?: [];
$stats = student_stats($studentId);
$rank = student_rank_position($studentId);
$rankTotal = student_rank_total();
$completeness = profile_completeness($profile);
$achievements = array_slice(student_achievements($studentId), 0, 5);
$notifications = recent_notifications($studentId, 4);

$stmt = db()->prepare(
    'SELECT YEAR(tanggal) AS tahun, COUNT(*) AS total
     FROM prestasi WHERE user_id = ?
     GROUP BY YEAR(tanggal) ORDER BY tahun ASC'
);
$stmt->execute([$studentId]);
$yearRows = $stmt->fetchAll();

$statusLabels = [__('status.verified'), __('status.pending'), __('status.rejected')];
$statusData = [$stats['verified'], $stats['pending'], $stats['rejected']];
$yearLabels = array_map(static fn(array $row): string => (string) $row['tahun'], $yearRows);
$yearData = array_map(static fn(array $row): int => (int) $row['total'], $yearRows);

$pageTitle = __('nav.dashboard');
$pageDescription = __('dashboard.student.subtitle');
$activeMenu = 'dashboard';

$statusLabelsJs = json_encode($statusLabels, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$statusDataJs = json_encode($statusData);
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

    var statusCanvas = document.getElementById('studentStatusChart');
    if (statusCanvas) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: {$statusLabelsJs},
                datasets: [{ data: {$statusDataJs}, backgroundColor: ['#0f766e', '#f59e0b', '#ef4444'], borderWidth: 0, hoverOffset: 4 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, padding: 16 } } }
            }
        });
    }

    var yearCanvas = document.getElementById('studentYearChart');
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
        <div class="page-eyebrow"><?= e(__('menu.student')) ?></div>
        <h1><?= e(__('dashboard.welcome', ['name' => $student['name']])) ?></h1>
        <p><?= e(__('dashboard.welcome_text')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('mahasiswa/prestasi_form.php')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i><?= e(__('dashboard.add_achievement')) ?>
        </a>
        <a href="<?= e(public_portfolio_url((string) ($student['nim'] ?? ''))) ?>" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">
            <i class="bi bi-globe2 me-1"></i><?= e(__('dashboard.view_public')) ?>
        </a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-blue"><i class="bi bi-trophy-fill"></i></div>
            <div class="stat-value"><?= e(format_number($stats['total'])) ?></div>
            <div class="stat-label"><?= e(__('dashboard.my_achievements')) ?></div>
            <a class="stat-link" href="<?= e(url('mahasiswa/prestasi.php')) ?>"><?= e(__('common.view_all')) ?> <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-teal"><i class="bi bi-patch-check-fill"></i></div>
            <div class="stat-value"><?= e(format_number($stats['verified'])) ?></div>
            <div class="stat-label"><?= e(__('dashboard.my_verified')) ?></div>
            <a class="stat-link" href="<?= e(url('mahasiswa/prestasi.php?status=' . rawurlencode('Terverifikasi'))) ?>"><?= e(__('common.detail')) ?> <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-amber"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-value"><?= e(format_number($stats['pending'])) ?></div>
            <div class="stat-label"><?= e(__('dashboard.my_pending')) ?></div>
            <a class="stat-link" href="<?= e(url('mahasiswa/prestasi.php?status=' . rawurlencode('Menunggu Verifikasi'))) ?>"><?= e(__('common.detail')) ?> <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-purple"><i class="bi bi-person-check-fill"></i></div>
            <div class="stat-value"><?= e(format_number($completeness)) ?>%</div>
            <div class="stat-label"><?= e(__('dashboard.profile_completion')) ?></div>
            <a class="stat-link" href="<?= e(url('mahasiswa/profil.php')) ?>"><?= e(__('dashboard.manage_profile')) ?> <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="surface-card chart-card">
            <div class="surface-head">
                <div>
                    <h2><?= e(__('dashboard.chart.status_title')) ?></h2>
                    <p><?= e(__('dashboard.chart.status_subtitle')) ?></p>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-wrap chart-wrap-sm"><canvas id="studentStatusChart" aria-label="<?= e(__('dashboard.chart.status_title')) ?>" role="img"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="surface-card chart-card">
            <div class="surface-head">
                <div>
                    <h2><?= e(__('dashboard.chart.year_title')) ?></h2>
                    <p><?= e(__('dashboard.chart.year_subtitle')) ?></p>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-wrap chart-wrap-sm"><canvas id="studentYearChart" aria-label="<?= e(__('dashboard.chart.year_title')) ?>" role="img"></canvas></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="surface-card table-card mb-3">
            <div class="surface-head">
                <div>
                    <h2><?= e(__('dashboard.recent_my_achievements')) ?></h2>
                    <p><?= e(__('prestasi.subtitle')) ?></p>
                </div>
                <a href="<?= e(url('mahasiswa/prestasi.php')) ?>" class="btn btn-ghost btn-sm"><?= e(__('common.view_all')) ?></a>
            </div>
            <?php if ($achievements): ?>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th><?= e(__('prestasi.name')) ?></th>
                                <th><?= e(__('common.level')) ?></th>
                                <th><?= e(__('common.date')) ?></th>
                                <th><?= e(__('common.status')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($achievements as $achievement): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= e(excerpt($achievement['nama_kegiatan'], 62)) ?></div>
                                        <div class="small text-secondary"><?= e(excerpt($achievement['penyelenggara'], 48)) ?></div>
                                    </td>
                                    <td><?= level_badge((string) $achievement['tingkat']) ?></td>
                                    <td><span class="small text-secondary"><?= e(format_short_date($achievement['tanggal'])) ?></span></td>
                                    <td><?= status_badge((string) $achievement['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="bi bi-trophy"></i></div>
                    <h3><?= e(__('dashboard.no_achievements')) ?></h3>
                    <a href="<?= e(url('mahasiswa/prestasi_form.php')) ?>" class="btn btn-primary btn-sm mt-2"><?= e(__('dashboard.add_achievement')) ?></a>
                </div>
            <?php endif; ?>
        </div>

        <div class="surface-card">
            <div class="surface-head">
                <div>
                    <h2><?= e(__('dashboard.notif_latest')) ?></h2>
                    <p><?= e(__('notif.subtitle')) ?></p>
                </div>
                <a href="<?= e(url('mahasiswa/notifikasi.php')) ?>" class="btn btn-ghost btn-sm"><?= e(__('common.view_all')) ?></a>
            </div>
            <?php if ($notifications): ?>
                <div>
                    <?php foreach ($notifications as $notification): ?>
                        <a class="notification-row <?= (int) $notification['is_read'] === 0 ? 'is-unread' : '' ?>" href="<?= e(url('mahasiswa/notifikasi.php?id=' . (int) $notification['id'])) ?>">
                            <span class="notification-icon"><i class="bi <?= e(notification_icon((string) $notification['tipe'])) ?>"></i></span>
                            <span class="min-w-0 flex-grow-1">
                                <span class="d-block fw-semibold"><?= e($notification['judul']) ?></span>
                                <span class="d-block small text-secondary"><?= e(excerpt($notification['pesan'], 90)) ?></span>
                                <span class="d-block small text-secondary mt-1"><?= e(format_datetime($notification['created_at'])) ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state py-4">
                    <div class="empty-icon mb-2"><i class="bi bi-bell"></i></div>
                    <h3><?= e(__('dashboard.no_notifications')) ?></h3>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="surface-card mb-3">
            <div class="surface-head">
                <div>
                    <h2><?= e(__('dashboard.profile_completion')) ?></h2>
                    <p><?= e(__('dashboard.profile_completion_text')) ?></p>
                </div>
                <span class="fw-bold text-primary"><?= e(format_number($completeness)) ?>%</span>
            </div>
            <div class="card-body">
                <div class="progress progress-thin mb-3" role="progressbar" aria-valuenow="<?= $completeness ?>" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" style="width: <?= $completeness ?>%"></div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <?= avatar_html($profile['foto'] ?? null, (string) $student['name'], 'avatar-md') ?>
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate"><?= e($student['name']) ?></div>
                        <div class="small text-secondary text-truncate"><?= e(($profile['nim'] ?? '') . ' · ' . ($profile['program_studi'] ?? '')) ?></div>
                    </div>
                </div>
                <a href="<?= e(url('mahasiswa/profil.php')) ?>" class="btn btn-soft-primary btn-sm w-100 mt-3">
                    <?= e($completeness >= 100 ? __('dashboard.manage_profile') : __('dashboard.complete_now')) ?>
                </a>
            </div>
        </div>

        <div class="surface-card mb-3">
            <div class="surface-head">
                <div>
                    <h2><?= e(__('dashboard.my_rank')) ?></h2>
                    <p><?= e(__('dashboard.my_rank_text', ['total' => format_number($rankTotal)])) ?></p>
                </div>
            </div>
            <div class="card-body d-flex align-items-center gap-3">
                <span class="rank-position <?= $rank !== null && $rank <= 3 ? 'rank-' . $rank : '' ?>"><?= $rank !== null ? '#' . $rank : '—' ?></span>
                <div class="flex-grow-1">
                    <?php if ($rank !== null): ?>
                        <div class="fw-bold"><?= e(__('ranking.position')) ?> <?= $rank ?></div>
                        <div class="small text-secondary"><?= e(__('ranking.subtitle')) ?></div>
                    <?php else: ?>
                        <div class="fw-bold"><?= e(__('dashboard.rank_empty')) ?></div>
                        <div class="small text-secondary"><?= e(__('ranking.empty_hint')) ?></div>
                    <?php endif; ?>
                </div>
                <a href="<?= e(url('public/ranking.php')) ?>" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-up-right"></i></a>
            </div>
        </div>

        <div class="surface-card mb-3">
            <div class="surface-head">
                <div>
                    <h2><?= e(__('dashboard.portfolio_ready')) ?></h2>
                    <p><?= e(__('portfolio.share_hint')) ?></p>
                </div>
            </div>
            <div class="card-body">
                <div class="input-group mb-2">
                    <input type="text" class="form-control form-control-sm" value="<?= e(public_portfolio_url((string) ($profile['nim'] ?? ''))) ?>" readonly aria-label="<?= e(__('portfolio.public_url')) ?>">
                    <button class="btn btn-soft-primary btn-sm" type="button" data-copy="<?= e(public_portfolio_url((string) ($profile['nim'] ?? ''))) ?>"><i class="bi bi-copy"></i></button>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= e(public_portfolio_url((string) ($profile['nim'] ?? ''))) ?>" class="btn btn-ghost btn-sm flex-fill" target="_blank" rel="noopener"><i class="bi bi-globe2 me-1"></i><?= e(__('common.open')) ?></a>
                    <a href="<?= e(url('mahasiswa/bookmark.php')) ?>" class="btn btn-ghost btn-sm flex-fill"><i class="bi bi-bookmark-heart me-1"></i><?= e(__('dashboard.bookmarks')) ?></a>
                </div>
            </div>
        </div>

        <div class="surface-card">
            <div class="surface-head"><h2><?= e(__('dashboard.quick_links')) ?></h2></div>
            <div class="card-body d-grid gap-2">
                <a href="<?= e(url('mahasiswa/organisasi.php')) ?>" class="btn btn-ghost btn-sm text-start"><i class="bi bi-people me-2 text-primary"></i><?= e(__('dashboard.my_organizations')) ?> <span class="badge badge-soft-primary ms-auto"><?= (int) $stats['organizations'] ?></span></a>
                <a href="<?= e(url('mahasiswa/pelatihan.php')) ?>" class="btn btn-ghost btn-sm text-start"><i class="bi bi-easel2 me-2 text-primary"></i><?= e(__('dashboard.my_trainings')) ?> <span class="badge badge-soft-teal ms-auto"><?= (int) $stats['trainings'] ?></span></a>
                <a href="<?= e(url('public/portfolios.php')) ?>" class="btn btn-ghost btn-sm text-start"><i class="bi bi-compass me-2 text-primary"></i><?= e(__('dashboard.browse_portfolios')) ?></a>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
