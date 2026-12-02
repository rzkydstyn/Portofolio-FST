<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();

$studentId = (int) auth_id();
$q = query_param('q');
$status = query_param('status');
$category = query_param('kategori');
$level = query_param('tingkat');
$year = query_param('tahun');

if (!in_array($status, STATUS_PRESTASI, true)) {
    $status = '';
}
if (!in_array($category, KATEGORI_PRESTASI, true)) {
    $category = '';
}
if (!in_array($level, TINGKAT_PRESTASI, true)) {
    $level = '';
}
if ($year !== '' && (!ctype_digit($year) || (int) $year < 1990 || (int) $year > 2100)) {
    $year = '';
}

$where = ['p.user_id = ?'];
$params = [$studentId];

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(p.nama_kegiatan LIKE ? OR p.penyelenggara LIKE ? OR p.peringkat LIKE ?)';
    array_push($params, $like, $like, $like);
}
if ($status !== '') {
    $where[] = 'p.status = ?';
    $params[] = $status;
}
if ($category !== '') {
    $where[] = 'p.kategori = ?';
    $params[] = $category;
}
if ($level !== '') {
    $where[] = 'p.tingkat = ?';
    $params[] = $level;
}
if ($year !== '') {
    $where[] = 'YEAR(p.tanggal) = ?';
    $params[] = (int) $year;
}

$whereSql = implode(' AND ', $where);
$countStmt = db()->prepare('SELECT COUNT(*) FROM prestasi p WHERE ' . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$perPage = 8;
$page = min(pagination_page(), total_pages($total, $perPage));
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare(
    'SELECT p.* FROM prestasi p WHERE ' . $whereSql . ' ORDER BY p.tanggal DESC, p.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$stmt->execute($params);
$achievements = $stmt->fetchAll();

$stats = student_stats($studentId);
$years = available_achievement_years();
$filterQuery = ['q' => $q, 'status' => $status, 'kategori' => $category, 'tingkat' => $level, 'tahun' => $year];

$pageTitle = __('prestasi.title');
$pageDescription = __('prestasi.subtitle');
$activeMenu = 'prestasi';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.student')) ?></div>
        <h1><?= e(__('prestasi.title')) ?></h1>
        <p><?= e(__('prestasi.subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('mahasiswa/prestasi_form.php')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i><?= e(__('prestasi.add')) ?>
        </a>
    </div>
</div>

<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3">
        <div class="surface-card p-3 d-flex align-items-center gap-2">
            <span class="stat-icon stat-blue mb-0"><i class="bi bi-trophy-fill"></i></span>
            <div><div class="fw-bold"><?= (int) $stats['total'] ?></div><div class="small text-secondary"><?= e(__('common.total')) ?></div></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="surface-card p-3 d-flex align-items-center gap-2">
            <span class="stat-icon stat-teal mb-0"><i class="bi bi-patch-check-fill"></i></span>
            <div><div class="fw-bold"><?= (int) $stats['verified'] ?></div><div class="small text-secondary"><?= e(__('status.verified')) ?></div></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="surface-card p-3 d-flex align-items-center gap-2">
            <span class="stat-icon stat-amber mb-0"><i class="bi bi-hourglass-split"></i></span>
            <div><div class="fw-bold"><?= (int) $stats['pending'] ?></div><div class="small text-secondary"><?= e(__('status.pending')) ?></div></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="surface-card p-3 d-flex align-items-center gap-2">
            <span class="stat-icon stat-rose mb-0"><i class="bi bi-x-octagon-fill"></i></span>
            <div><div class="fw-bold"><?= (int) $stats['rejected'] ?></div><div class="small text-secondary"><?= e(__('status.rejected')) ?></div></div>
        </div>
    </div>
</div>

<form method="get" action="<?= e(url('mahasiswa/prestasi.php')) ?>" class="surface-card filter-card">
    <div class="filter-form">
        <div class="search-wrap">
            <i class="bi bi-search"></i>
            <label for="prestasiSearch" class="visually-hidden"><?= e(__('common.search')) ?></label>
            <input type="search" class="form-control" id="prestasiSearch" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('prestasi.search_placeholder')) ?>">
        </div>
        <label for="prestasiStatus" class="visually-hidden"><?= e(__('common.status')) ?></label>
        <select class="form-select" id="prestasiStatus" name="status">
            <option value=""><?= e(__('common.all_statuses')) ?></option>
            <?php foreach (STATUS_PRESTASI as $item): ?>
                <option value="<?= e($item) ?>" <?= $status === $item ? 'selected' : '' ?>><?= e(status_label($item)) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="prestasiCategory" class="visually-hidden"><?= e(__('common.category')) ?></label>
        <select class="form-select" id="prestasiCategory" name="kategori">
            <option value=""><?= e(__('common.all_categories')) ?></option>
            <?php foreach (KATEGORI_PRESTASI as $item): ?>
                <option value="<?= e($item) ?>" <?= $category === $item ? 'selected' : '' ?>><?= e(category_label($item)) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="prestasiLevel" class="visually-hidden"><?= e(__('common.level')) ?></label>
        <select class="form-select" id="prestasiLevel" name="tingkat">
            <option value=""><?= e(__('common.all_levels')) ?></option>
            <?php foreach (TINGKAT_PRESTASI as $item): ?>
                <option value="<?= e($item) ?>" <?= $level === $item ? 'selected' : '' ?>><?= e(level_label($item)) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="prestasiYear" class="visually-hidden"><?= e(__('common.year')) ?></label>
        <select class="form-select" id="prestasiYear" name="tahun">
            <option value=""><?= e(__('common.all_years')) ?></option>
            <?php foreach ($years as $item): ?>
                <option value="<?= $item ?>" <?= $year === (string) $item ? 'selected' : '' ?>><?= $item ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i><?= e(__('common.filter')) ?></button>
        <?php if (array_filter($filterQuery)): ?>
            <a href="<?= e(url('mahasiswa/prestasi.php')) ?>" class="btn btn-ghost"><?= e(__('common.reset')) ?></a>
        <?php endif; ?>
    </div>
    <div class="filter-meta"><strong><?= e(__('prestasi.count', ['count' => format_number($total)])) ?></strong> · <?= e(__('prestasi.only_verified_public')) ?></div>
</form>

<div class="surface-card table-card">
    <?php if ($achievements): ?>
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th><?= e(__('prestasi.name')) ?></th>
                        <th><?= e(__('common.category')) ?></th>
                        <th><?= e(__('common.date')) ?></th>
                        <th><?= e(__('common.status')) ?></th>
                        <th class="text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($achievements as $achievement): ?>
                        <tr>
                            <td style="min-width:260px;">
                                <div class="fw-semibold text-dark"><?= e(excerpt($achievement['nama_kegiatan'], 72)) ?></div>
                                <div class="small text-secondary"><i class="bi bi-building me-1"></i><?= e(excerpt($achievement['penyelenggara'], 55)) ?></div>
                                <?php if (!empty($achievement['peringkat'])): ?>
                                    <span class="badge badge-soft-warning rounded-pill mt-1"><i class="bi bi-award me-1"></i><?= e($achievement['peringkat']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= category_badge((string) $achievement['kategori']) ?>
                                <div class="mt-1"><?= level_badge((string) $achievement['tingkat']) ?></div>
                            </td>
                            <td><span class="small"><?= e(format_short_date($achievement['tanggal'])) ?></span></td>
                            <td style="min-width:160px;">
                                <?= status_badge((string) $achievement['status']) ?>
                                <?php if (!empty($achievement['catatan_admin'])): ?>
                                    <div class="note-box <?= $achievement['status'] === 'Ditolak' ? 'is-danger' : '' ?> mt-2" style="font-size:.7rem;padding:.5rem .6rem;">
                                        <?= e(excerpt($achievement['catatan_admin'], 120)) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="table-actions justify-content-end">
                                    <?php if (!empty($achievement['dokumen_bukti']) && upload_exists($achievement['dokumen_bukti'])): ?>
                                        <a href="<?= e(upload_url($achievement['dokumen_bukti'])) ?>" class="btn btn-ghost" target="_blank" rel="noopener" data-bs-toggle="tooltip" title="<?= e(__('prestasi.proof_preview')) ?>">
                                            <i class="bi bi-file-earmark-text"></i>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= e(url('mahasiswa/prestasi_form.php?id=' . (int) $achievement['id'])) ?>" class="btn btn-ghost" data-bs-toggle="tooltip" title="<?= e(__('common.edit')) ?>">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form method="post" action="<?= e(url('actions/prestasi_delete.php')) ?>" data-confirm="<?= e(__('prestasi.delete_confirm')) ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $achievement['id'] ?>">
                                        <input type="hidden" name="back" value="<?= e(current_relative_url()) ?>">
                                        <button type="submit" class="btn btn-ghost text-danger" data-bs-toggle="tooltip" title="<?= e(__('common.delete')) ?>">
                                            <i class="bi bi-trash3"></i>
                                        </button>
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
            <?= render_pagination($total, $perPage, $page, 'mahasiswa/prestasi.php', $filterQuery) ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="bi bi-trophy"></i></div>
            <h3><?= array_filter($filterQuery) ? e(__('common.no_results')) : e(__('prestasi.no_data')) ?></h3>
            <p><?= array_filter($filterQuery) ? e(__('common.no_results_hint')) : e(__('prestasi.no_data_hint')) ?></p>
            <a href="<?= e(url('mahasiswa/prestasi_form.php')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i><?= e(__('prestasi.add')) ?></a>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
