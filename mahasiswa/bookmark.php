<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();

$studentId = (int) auth_id();
$page = pagination_page();
$perPage = 9;
$offset = ($page - 1) * $perPage;

$countStmt = db()->prepare(
    'SELECT COUNT(*)
     FROM bookmarks b
     JOIN users u ON u.id = b.portfolio_user_id AND u.role = ? AND u.is_active = 1
     WHERE b.user_id = ?'
);
$countStmt->execute(['mahasiswa', $studentId]);
$total = (int) $countStmt->fetchColumn();
$page = min($page, total_pages($total, $perPage));
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare(
    "SELECT u.id, u.name, u.created_at AS joined_at, mp.nim, mp.program_studi, mp.foto, mp.bio,
            b.created_at AS bookmarked_at,
            COUNT(pr.id) AS verified_count, MAX(pr.tanggal) AS latest_achievement
     FROM bookmarks b
     JOIN users u ON u.id = b.portfolio_user_id AND u.role = 'mahasiswa' AND u.is_active = 1
     JOIN mahasiswa_profiles mp ON mp.user_id = u.id
     LEFT JOIN prestasi pr ON pr.user_id = u.id AND pr.status = 'Terverifikasi'
     WHERE b.user_id = ?
     GROUP BY u.id, u.name, u.created_at, mp.nim, mp.program_studi, mp.foto, mp.bio, b.created_at
     ORDER BY b.created_at DESC
     LIMIT " . $perPage . ' OFFSET ' . $offset
);
$stmt->execute([$studentId]);
$students = $stmt->fetchAll();

$pageTitle = __('bookmark.title');
$pageDescription = __('bookmark.subtitle');
$activeMenu = 'bookmark';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.student')) ?></div>
        <h1><?= e(__('bookmark.title')) ?></h1>
        <p><?= e(__('bookmark.subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('public/portfolios.php')) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-compass me-1"></i><?= e(__('bookmark.browse')) ?></a>
    </div>
</div>

<div class="surface-card p-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2">
        <span class="stat-icon stat-rose mb-0"><i class="bi bi-bookmark-heart-fill"></i></span>
        <div><div class="fw-bold"><?= e(__('bookmark.count', ['count' => format_number($total)])) ?></div><div class="small text-secondary"><?= e(__('bookmark.subtitle')) ?></div></div>
    </div>
    <span class="badge badge-soft-primary rounded-pill"><?= e(__('common.portfolios')) ?></span>
</div>

<?php if ($students): ?>
    <div class="row g-3">
        <?php foreach ($students as $student): ?>
            <div class="col-md-6 col-xl-4">
                <?php include __DIR__ . '/../includes/student_card.php'; ?>
                <div class="small text-secondary text-center mt-1">
                    <i class="bi bi-bookmark-check me-1"></i><?= e(__('bookmark.saved_at', ['date' => format_short_date($student['bookmarked_at'])])) ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if (($pagination = render_pagination($total, $perPage, $page, 'mahasiswa/bookmark.php')) !== ''): ?>
        <div class="mt-4"><?= $pagination ?></div>
    <?php endif; ?>
<?php else: ?>
    <div class="surface-card empty-state">
        <div class="empty-icon"><i class="bi bi-bookmark-heart"></i></div>
        <h3><?= e(__('bookmark.empty')) ?></h3>
        <p><?= e(__('bookmark.empty_hint')) ?></p>
        <a href="<?= e(url('public/portfolios.php')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-compass me-1"></i><?= e(__('bookmark.browse')) ?></a>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
