<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$filters = normalize_prestasi_filters($_GET);
$page = pagination_page();
$perPage = 12;

[$where, $params] = prestasi_where_sql($filters);

$countStmt = db()->prepare(
    'SELECT COUNT(*)
     FROM prestasi p
     JOIN users u ON u.id = p.user_id
     LEFT JOIN mahasiswa_profiles mp ON mp.user_id = p.user_id
     ' . $where
);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$page = min($page, total_pages($total, $perPage));
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare(
    'SELECT p.*, u.name AS student_name, u.email AS student_email, mp.nim, mp.program_studi, mp.foto,
            v.name AS verifier_name
     FROM prestasi p
     JOIN users u ON u.id = p.user_id
     LEFT JOIN mahasiswa_profiles mp ON mp.user_id = p.user_id
     LEFT JOIN users v ON v.id = p.verified_by
     ' . $where . '
     ORDER BY p.tanggal DESC, p.id DESC
     LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$stmt->execute($params);
$achievements = $stmt->fetchAll();

$years = available_achievement_years();
$filterQuery = [
    'q'        => $filters['q'],
    'prodi'    => $filters['prodi'],
    'kategori' => $filters['kategori'],
    'tingkat'  => $filters['tingkat'],
    'tahun'    => $filters['tahun'],
    'status'   => $filters['status'],
];
$hasFilters = (bool) array_filter($filterQuery);
$exportQuery = array_filter($filterQuery, static fn($value): bool => $value !== '');

$pageTitle = __('prestasi.title');
$pageDescription = __('prestasi.subtitle');
$activeMenu = 'prestasi';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.admin')) ?></div>
        <h1><?= e(__('prestasi.title')) ?></h1>
        <p><?= e(__('prestasi.subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(query_url('actions/export_prestasi.php', $exportQuery)) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i><?= e(__('report.export_csv')) ?>
        </a>
        <a href="<?= e(url('admin/verifikasi.php')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-patch-check me-1"></i><?= e(__('verifikasi.queue')) ?>
        </a>
    </div>
</div>

<form method="get" action="<?= e(url('admin/prestasi.php')) ?>" class="surface-card filter-card">
    <div class="filter-form">
        <div class="search-wrap">
            <i class="bi bi-search"></i>
            <label for="adminPrestasiSearch" class="visually-hidden"><?= e(__('common.search')) ?></label>
            <input type="search" class="form-control" id="adminPrestasiSearch" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e(__('prestasi.search_placeholder')) ?>">
        </div>
        <label for="adminPrestasiProdi" class="visually-hidden"><?= e(__('common.prodi')) ?></label>
        <select class="form-select" id="adminPrestasiProdi" name="prodi">
            <option value=""><?= e(__('common.all_prodi')) ?></option>
            <?php foreach (PROGRAM_STUDI as $program): ?>
                <option value="<?= e($program) ?>" <?= $filters['prodi'] === $program ? 'selected' : '' ?>><?= e($program) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="adminPrestasiCategory" class="visually-hidden"><?= e(__('common.category')) ?></label>
        <select class="form-select" id="adminPrestasiCategory" name="kategori">
            <option value=""><?= e(__('common.all_categories')) ?></option>
            <?php foreach (KATEGORI_PRESTASI as $item): ?>
                <option value="<?= e($item) ?>" <?= $filters['kategori'] === $item ? 'selected' : '' ?>><?= e(category_label($item)) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="adminPrestasiLevel" class="visually-hidden"><?= e(__('common.level')) ?></label>
        <select class="form-select" id="adminPrestasiLevel" name="tingkat">
            <option value=""><?= e(__('common.all_levels')) ?></option>
            <?php foreach (TINGKAT_PRESTASI as $item): ?>
                <option value="<?= e($item) ?>" <?= $filters['tingkat'] === $item ? 'selected' : '' ?>><?= e(level_label($item)) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="adminPrestasiYear" class="visually-hidden"><?= e(__('common.year')) ?></label>
        <select class="form-select" id="adminPrestasiYear" name="tahun">
            <option value=""><?= e(__('common.all_years')) ?></option>
            <?php foreach ($years as $item): ?>
                <option value="<?= $item ?>" <?= $filters['tahun'] === (string) $item ? 'selected' : '' ?>><?= $item ?></option>
            <?php endforeach; ?>
        </select>
        <label for="adminPrestasiStatus" class="visually-hidden"><?= e(__('common.status')) ?></label>
        <select class="form-select" id="adminPrestasiStatus" name="status">
            <option value=""><?= e(__('common.all_statuses')) ?></option>
            <?php foreach (STATUS_PRESTASI as $item): ?>
                <option value="<?= e($item) ?>" <?= $filters['status'] === $item ? 'selected' : '' ?>><?= e(status_label($item)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i><?= e(__('common.filter')) ?></button>
        <?php if ($hasFilters): ?>
            <a href="<?= e(url('admin/prestasi.php')) ?>" class="btn btn-ghost"><?= e(__('common.reset')) ?></a>
        <?php endif; ?>
    </div>
    <div class="filter-meta">
        <strong><?= e(__('prestasi.count', ['count' => format_number($total)])) ?></strong>
        · <?= e(__('prestasi.subtitle')) ?>
    </div>
</form>

<div class="surface-card table-card">
    <?php if ($achievements): ?>
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th><?= e(__('common.student')) ?></th>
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
                            <td style="min-width:210px;">
                                <div class="table-person">
                                    <?= avatar_html($achievement['foto'] ?? null, (string) $achievement['student_name'], 'avatar-sm') ?>
                                    <div class="min-w-0">
                                        <a href="<?= e(url('admin/mahasiswa_detail.php?id=' . (int) $achievement['user_id'])) ?>" class="name d-block text-truncate"><?= e($achievement['student_name']) ?></a>
                                        <div class="meta"><?= e(($achievement['nim'] ?? '-') . ' · ' . ($achievement['program_studi'] ?? '-')) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td style="min-width:250px;">
                                <div class="fw-semibold text-dark"><?= e(excerpt($achievement['nama_kegiatan'], 72)) ?></div>
                                <div class="small text-secondary"><i class="bi bi-building me-1"></i><?= e(excerpt($achievement['penyelenggara'], 55)) ?></div>
                                <div class="mt-1 d-flex flex-wrap gap-1">
                                    <?= level_badge((string) $achievement['tingkat']) ?>
                                    <?php if (!empty($achievement['peringkat'])): ?>
                                        <span class="badge badge-soft-warning rounded-pill"><i class="bi bi-award me-1"></i><?= e($achievement['peringkat']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?= category_badge((string) $achievement['kategori']) ?></td>
                            <td><span class="small"><?= e(format_short_date($achievement['tanggal'])) ?></span></td>
                            <td style="min-width:170px;">
                                <?= status_badge((string) $achievement['status']) ?>
                                <?php if (!empty($achievement['verifier_name']) && $achievement['status'] !== 'Menunggu Verifikasi'): ?>
                                    <div class="small text-secondary mt-1"><?= e(__('verifikasi.by', ['name' => $achievement['verifier_name']])) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($achievement['catatan_admin'])): ?>
                                    <div class="note-box <?= $achievement['status'] === 'Ditolak' ? 'is-danger' : '' ?> mt-2" style="font-size:.7rem;padding:.5rem .6rem;">
                                        <?= e(excerpt($achievement['catatan_admin'], 100)) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="table-actions justify-content-end">
                                    <?php if (!empty($achievement['dokumen_bukti']) && upload_exists($achievement['dokumen_bukti'])): ?>
                                        <a href="<?= e(upload_url($achievement['dokumen_bukti'])) ?>" class="btn btn-ghost" target="_blank" rel="noopener" data-bs-toggle="tooltip" title="<?= e(__('prestasi.proof_preview')) ?>"><i class="bi bi-file-earmark-text"></i></a>
                                    <?php endif; ?>
                                    <a href="<?= e(url('admin/verifikasi.php#achievement-' . (int) $achievement['id'])) ?>" class="btn btn-soft-primary btn-sm" data-bs-toggle="tooltip" title="<?= e(__('verifikasi.review')) ?>">
                                        <i class="bi bi-patch-check"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="table-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="table-foot-info"><?= e(__('common.showing', ['from' => $total > 0 ? $offset + 1 : 0, 'to' => min($offset + $perPage, $total), 'total' => format_number($total)])) ?></span>
            <?= render_pagination($total, $perPage, $page, 'admin/prestasi.php', $filterQuery) ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="bi bi-trophy"></i></div>
            <h3><?= $hasFilters ? e(__('common.no_results')) : e(__('prestasi.no_data')) ?></h3>
            <p><?= $hasFilters ? e(__('common.no_results_hint')) : e(__('prestasi.only_verified_public')) ?></p>
            <?php if ($hasFilters): ?>
                <a href="<?= e(url('admin/prestasi.php')) ?>" class="btn btn-soft-primary btn-sm"><?= e(__('common.reset')) ?></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
