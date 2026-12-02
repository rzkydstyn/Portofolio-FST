<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();

$studentId = (int) auth_id();
$q = query_param('q');
$page = pagination_page();
$perPage = 8;

$where = 'WHERE user_id = ?';
$params = [$studentId];
if ($q !== '') {
    $like = '%' . $q . '%';
    $where .= ' AND (nama_kegiatan LIKE ? OR penyelenggara LIKE ?)';
    array_push($params, $like, $like);
}

$countStmt = db()->prepare('SELECT COUNT(*) FROM pelatihan ' . $where);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$page = min($page, total_pages($total, $perPage));
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare(
    'SELECT * FROM pelatihan ' . $where . ' ORDER BY tanggal DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$stmt->execute($params);
$trainings = $stmt->fetchAll();

$pageTitle = __('pelatihan.title');
$pageDescription = __('pelatihan.subtitle');
$activeMenu = 'pelatihan';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.student')) ?></div>
        <h1><?= e(__('pelatihan.title')) ?></h1>
        <p><?= e(__('pelatihan.subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('mahasiswa/pelatihan_form.php')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i><?= e(__('pelatihan.add')) ?>
        </a>
    </div>
</div>

<form method="get" action="<?= e(url('mahasiswa/pelatihan.php')) ?>" class="surface-card filter-card">
    <div class="filter-form">
        <div class="search-wrap">
            <i class="bi bi-search"></i>
            <label for="pelatihanSearch" class="visually-hidden"><?= e(__('common.search')) ?></label>
            <input type="search" class="form-control" id="pelatihanSearch" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('common.search_placeholder')) ?>">
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i><?= e(__('common.search')) ?></button>
        <?php if ($q !== ''): ?><a href="<?= e(url('mahasiswa/pelatihan.php')) ?>" class="btn btn-ghost"><?= e(__('common.reset')) ?></a><?php endif; ?>
    </div>
    <div class="filter-meta"><strong><?= e(__('pelatihan.count', ['count' => format_number($total)])) ?></strong></div>
</form>

<div class="surface-card table-card">
    <?php if ($trainings): ?>
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th><?= e(__('pelatihan.name')) ?></th>
                        <th><?= e(__('pelatihan.organizer')) ?></th>
                        <th><?= e(__('pelatihan.date')) ?></th>
                        <th><?= e(__('pelatihan.certificate')) ?></th>
                        <th class="text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trainings as $training): ?>
                        <tr>
                            <td style="min-width:240px;">
                                <div class="fw-semibold text-dark"><?= e($training['nama_kegiatan']) ?></div>
                                <?php if (!empty($training['deskripsi'])): ?><div class="small text-secondary"><?= e(excerpt($training['deskripsi'], 80)) ?></div><?php endif; ?>
                            </td>
                            <td><span class="small"><?= e($training['penyelenggara']) ?></span></td>
                            <td><span class="small text-secondary"><?= e(format_short_date($training['tanggal'])) ?></span></td>
                            <td>
                                <?php if (!empty($training['sertifikat']) && upload_exists($training['sertifikat'])): ?>
                                    <a href="<?= e(upload_url($training['sertifikat'])) ?>" class="badge badge-soft-success rounded-pill" target="_blank" rel="noopener"><i class="bi bi-file-earmark-check me-1"></i><?= e(__('common.view')) ?></a>
                                <?php else: ?>
                                    <span class="badge badge-soft-warning rounded-pill"><?= e(__('common.no_file')) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="table-actions justify-content-end">
                                    <a href="<?= e(url('mahasiswa/pelatihan_form.php?id=' . (int) $training['id'])) ?>" class="btn btn-ghost" data-bs-toggle="tooltip" title="<?= e(__('common.edit')) ?>"><i class="bi bi-pencil-square"></i></a>
                                    <form method="post" action="<?= e(url('actions/pelatihan_delete.php')) ?>" data-confirm="<?= e(__('pelatihan.delete_confirm')) ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $training['id'] ?>">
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
            <?= render_pagination($total, $perPage, $page, 'mahasiswa/pelatihan.php', ['q' => $q]) ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="bi bi-easel2"></i></div>
            <h3><?= $q !== '' ? e(__('common.no_results')) : e(__('pelatihan.no_data')) ?></h3>
            <p><?= $q !== '' ? e(__('common.no_results_hint')) : e(__('pelatihan.no_data_hint')) ?></p>
            <a href="<?= e(url('mahasiswa/pelatihan_form.php')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i><?= e(__('pelatihan.add')) ?></a>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
