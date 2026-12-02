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
    $where .= ' AND (nama_organisasi LIKE ? OR jabatan LIKE ? OR periode LIKE ?)';
    array_push($params, $like, $like, $like);
}

$countStmt = db()->prepare('SELECT COUNT(*) FROM organisasi ' . $where);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$page = min($page, total_pages($total, $perPage));
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare(
    'SELECT * FROM organisasi ' . $where . ' ORDER BY periode DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$stmt->execute($params);
$organizations = $stmt->fetchAll();

$pageTitle = __('organisasi.title');
$pageDescription = __('organisasi.subtitle');
$activeMenu = 'organisasi';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.student')) ?></div>
        <h1><?= e(__('organisasi.title')) ?></h1>
        <p><?= e(__('organisasi.subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('mahasiswa/organisasi_form.php')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i><?= e(__('organisasi.add')) ?>
        </a>
    </div>
</div>

<form method="get" action="<?= e(url('mahasiswa/organisasi.php')) ?>" class="surface-card filter-card">
    <div class="filter-form">
        <div class="search-wrap">
            <i class="bi bi-search"></i>
            <label for="organisasiSearch" class="visually-hidden"><?= e(__('common.search')) ?></label>
            <input type="search" class="form-control" id="organisasiSearch" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('common.search_placeholder')) ?>">
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i><?= e(__('common.search')) ?></button>
        <?php if ($q !== ''): ?><a href="<?= e(url('mahasiswa/organisasi.php')) ?>" class="btn btn-ghost"><?= e(__('common.reset')) ?></a><?php endif; ?>
    </div>
    <div class="filter-meta"><strong><?= e(__('organisasi.count', ['count' => format_number($total)])) ?></strong></div>
</form>

<div class="surface-card table-card">
    <?php if ($organizations): ?>
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th><?= e(__('organisasi.name')) ?></th>
                        <th><?= e(__('organisasi.position')) ?></th>
                        <th><?= e(__('organisasi.period')) ?></th>
                        <th class="text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($organizations as $organization): ?>
                        <tr>
                            <td style="min-width:240px;">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="stat-icon stat-teal mb-0" style="width:36px;height:36px;font-size:.9rem;"><i class="bi bi-people-fill"></i></span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-dark"><?= e($organization['nama_organisasi']) ?></div>
                                        <?php if (!empty($organization['deskripsi'])): ?>
                                            <div class="small text-secondary"><?= e(excerpt($organization['deskripsi'], 75)) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-soft-primary rounded-pill"><?= e($organization['jabatan']) ?></span></td>
                            <td><span class="small text-secondary"><?= e($organization['periode']) ?></span></td>
                            <td class="text-end">
                                <div class="table-actions justify-content-end">
                                    <a href="<?= e(url('mahasiswa/organisasi_form.php?id=' . (int) $organization['id'])) ?>" class="btn btn-ghost" data-bs-toggle="tooltip" title="<?= e(__('common.edit')) ?>"><i class="bi bi-pencil-square"></i></a>
                                    <form method="post" action="<?= e(url('actions/organisasi_delete.php')) ?>" data-confirm="<?= e(__('organisasi.delete_confirm')) ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $organization['id'] ?>">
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
            <?= render_pagination($total, $perPage, $page, 'mahasiswa/organisasi.php', ['q' => $q]) ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="bi bi-people"></i></div>
            <h3><?= $q !== '' ? e(__('common.no_results')) : e(__('organisasi.no_data')) ?></h3>
            <p><?= $q !== '' ? e(__('common.no_results_hint')) : e(__('organisasi.no_data_hint')) ?></p>
            <a href="<?= e(url('mahasiswa/organisasi_form.php')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i><?= e(__('organisasi.add')) ?></a>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
