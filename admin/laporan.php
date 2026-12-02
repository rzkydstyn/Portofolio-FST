<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$filters = normalize_prestasi_filters($_GET);
$page = pagination_page();
$perPage = 20;

[$where, $params] = prestasi_where_sql($filters);

$fromSql = 'FROM prestasi p
            JOIN users u ON u.id = p.user_id
            LEFT JOIN mahasiswa_profiles mp ON mp.user_id = p.user_id
            ' . $where;

$summaryStmt = db()->prepare(
    'SELECT COUNT(*) AS total,
            COUNT(DISTINCT p.user_id) AS students,
            COUNT(DISTINCT CASE WHEN p.status = \'Terverifikasi\' THEN p.user_id END) AS verified_students
     ' . $fromSql
);
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch() ?: ['total' => 0, 'students' => 0, 'verified_students' => 0];

$countStmt = db()->prepare('SELECT COUNT(*) ' . $fromSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$page = min($page, total_pages($total, $perPage));
$offset = ($page - 1) * $perPage;

$rowsStmt = db()->prepare(
    'SELECT p.*, u.name AS student_name, mp.nim, mp.program_studi
     ' . $fromSql . '
     ORDER BY p.tanggal DESC, p.id DESC
     LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$rowsStmt->execute($params);
$rows = $rowsStmt->fetchAll();

$categoryStmt = db()->prepare(
    'SELECT p.kategori, COUNT(*) AS total
     ' . $fromSql . '
     GROUP BY p.kategori ORDER BY total DESC'
);
$categoryStmt->execute($params);
$categoryRows = $categoryStmt->fetchAll();

$levelStmt = db()->prepare(
    'SELECT p.tingkat, COUNT(*) AS total
     ' . $fromSql . '
     GROUP BY p.tingkat ORDER BY total DESC'
);
$levelStmt->execute($params);
$levelRows = $levelStmt->fetchAll();

$years = available_achievement_years();
$yearRows = [];
if ($years) {
    $yearStmt = db()->prepare(
        'SELECT YEAR(p.tanggal) AS tahun, COUNT(*) AS total
         ' . $fromSql . '
         GROUP BY YEAR(p.tanggal) ORDER BY tahun DESC'
    );
    $yearStmt->execute($params);
    $yearRows = $yearStmt->fetchAll();
}

$filterQuery = [
    'q'          => $filters['q'],
    'prodi'      => $filters['prodi'],
    'kategori'   => $filters['kategori'],
    'tingkat'    => $filters['tingkat'],
    'tahun'      => $filters['tahun'],
    'status'     => $filters['status'],
    'year_start' => $filters['year_start'],
    'year_end'   => $filters['year_end'],
];
$hasFilters = (bool) array_filter($filterQuery);
$exportQuery = array_filter($filterQuery, static fn($value): bool => $value !== '');
$printUrl = query_url('admin/laporan_print.php', $exportQuery);
$pdfUrl = query_url('admin/laporan_print.php', $exportQuery + ['auto' => '1']);
$filterLabels = prestasi_filter_labels($filters);
$maxCategory = 0;
foreach ($categoryRows as $row) {
    $maxCategory = max($maxCategory, (int) $row['total']);
}

$pageTitle = __('report.title');
$pageDescription = __('report.subtitle');
$activeMenu = 'laporan';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.admin')) ?></div>
        <h1><?= e(__('report.title')) ?></h1>
        <p><?= e(__('report.subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e($printUrl) ?>" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">
            <i class="bi bi-printer me-1"></i><?= e(__('report.print')) ?>
        </a>
        <a href="<?= e($pdfUrl) ?>" class="btn btn-primary btn-sm" target="_blank" rel="noopener">
            <i class="bi bi-file-earmark-pdf me-1"></i><?= e(__('report.download_pdf')) ?>
        </a>
    </div>
</div>

<form method="get" action="<?= e(url('admin/laporan.php')) ?>" class="surface-card filter-card">
    <div class="filter-form">
        <div class="search-wrap">
            <i class="bi bi-search"></i>
            <label for="reportSearch" class="visually-hidden"><?= e(__('common.search')) ?></label>
            <input type="search" class="form-control" id="reportSearch" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e(__('prestasi.search_placeholder')) ?>">
        </div>
        <label for="reportProdi" class="visually-hidden"><?= e(__('report.prodi')) ?></label>
        <select class="form-select" id="reportProdi" name="prodi">
            <option value=""><?= e(__('common.all_prodi')) ?></option>
            <?php foreach (PROGRAM_STUDI as $program): ?>
                <option value="<?= e($program) ?>" <?= $filters['prodi'] === $program ? 'selected' : '' ?>><?= e($program) ?></option>
            <?php endforeach; ?>
        </select>
        <div>
            <label class="form-label small mb-1" for="reportYearStart"><?= e(__('report.year_start')) ?></label>
            <select class="form-select" id="reportYearStart" name="year_start">
                <option value=""><?= e(__('common.all_years')) ?></option>
                <?php foreach ($years as $item): ?>
                    <option value="<?= $item ?>" <?= $filters['year_start'] === (string) $item ? 'selected' : '' ?>><?= $item ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label small mb-1" for="reportYearEnd"><?= e(__('report.year_end')) ?></label>
            <select class="form-select" id="reportYearEnd" name="year_end">
                <option value=""><?= e(__('common.all_years')) ?></option>
                <?php foreach ($years as $item): ?>
                    <option value="<?= $item ?>" <?= $filters['year_end'] === (string) $item ? 'selected' : '' ?>><?= $item ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <label for="reportStatus" class="visually-hidden"><?= e(__('report.status')) ?></label>
        <select class="form-select" id="reportStatus" name="status">
            <option value=""><?= e(__('report.all_statuses')) ?></option>
            <?php foreach (STATUS_PRESTASI as $item): ?>
                <option value="<?= e($item) ?>" <?= $filters['status'] === $item ? 'selected' : '' ?>><?= e(status_label($item)) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="reportCategory" class="visually-hidden"><?= e(__('common.category')) ?></label>
        <select class="form-select" id="reportCategory" name="kategori">
            <option value=""><?= e(__('common.all_categories')) ?></option>
            <?php foreach (KATEGORI_PRESTASI as $item): ?>
                <option value="<?= e($item) ?>" <?= $filters['kategori'] === $item ? 'selected' : '' ?>><?= e(category_label($item)) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="reportLevel" class="visually-hidden"><?= e(__('common.level')) ?></label>
        <select class="form-select" id="reportLevel" name="tingkat">
            <option value=""><?= e(__('common.all_levels')) ?></option>
            <?php foreach (TINGKAT_PRESTASI as $item): ?>
                <option value="<?= e($item) ?>" <?= $filters['tingkat'] === $item ? 'selected' : '' ?>><?= e(level_label($item)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary"><i class="bi bi-file-earmark-text me-1"></i><?= e(__('report.generate')) ?></button>
        <?php if ($hasFilters): ?>
            <a href="<?= e(url('admin/laporan.php')) ?>" class="btn btn-ghost"><?= e(__('report.reset')) ?></a>
        <?php endif; ?>
    </div>
    <div class="filter-meta">
        <div class="d-flex flex-wrap gap-1">
            <?php if ($filterLabels): ?>
                <?php foreach ($filterLabels as $label): ?>
                    <span class="badge badge-soft-primary rounded-pill"><?= e($label) ?></span>
                <?php endforeach; ?>
            <?php else: ?>
                <span class="badge badge-soft-primary rounded-pill"><?= e(__('report.unknown_period')) ?></span>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap gap-1 mt-2">
            <a href="<?= e(query_url('actions/export_prestasi.php', $exportQuery)) ?>" class="btn btn-ghost btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i><?= e(__('report.export_csv')) ?></a>
            <a href="<?= e($printUrl) ?>" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><i class="bi bi-printer me-1"></i><?= e(__('report.print')) ?></a>
        </div>
    </div>
</form>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-blue"><i class="bi bi-trophy-fill"></i></div>
            <div class="stat-value"><?= e(format_number((int) $summary['total'])) ?></div>
            <div class="stat-label"><?= e(__('report.total_achievements')) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-teal"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value"><?= e(format_number((int) $summary['students'])) ?></div>
            <div class="stat-label"><?= e(__('report.total_students')) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-purple"><i class="bi bi-patch-check-fill"></i></div>
            <div class="stat-value"><?= e(format_number((int) $summary['verified_students'])) ?></div>
            <div class="stat-label"><?= e(__('report.verified_students')) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-inner">
            <div class="stat-icon stat-amber"><i class="bi bi-bar-chart-fill"></i></div>
            <div class="stat-value"><?= e(format_number(count($categoryRows))) ?></div>
            <div class="stat-label"><?= e(__('common.category')) ?></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="surface-card h-100">
            <div class="surface-head"><div><h2><?= e(__('report.by_category')) ?></h2><p><?= e(__('report.summary')) ?></p></div></div>
            <div class="card-body">
                <?php if ($categoryRows): ?>
                    <?php foreach ($categoryRows as $row): ?>
                        <?php $width = $maxCategory > 0 ? (int) round(((int) $row['total'] / $maxCategory) * 100) : 0; ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold"><?= category_badge((string) $row['kategori']) ?></span>
                                <span class="small text-secondary"><?= e(format_number((int) $row['total'])) ?></span>
                            </div>
                            <div class="progress progress-thin"><div class="progress-bar" style="width: <?= $width ?>%"></div></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="small text-secondary mb-0"><?= e(__('report.no_data')) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="surface-card h-100">
            <div class="surface-head"><div><h2><?= e(__('report.by_level')) ?></h2><p><?= e(__('report.summary')) ?></p></div></div>
            <div class="card-body">
                <?php if ($levelRows): ?>
                    <?php foreach ($levelRows as $row): ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span><?= level_badge((string) $row['tingkat']) ?></span>
                            <span class="small fw-semibold"><?= e(format_number((int) $row['total'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="small text-secondary mb-0"><?= e(__('report.no_data')) ?></p>
                <?php endif; ?>
                <?php if ($yearRows): ?>
                    <div class="mt-3">
                        <div class="meta-label mb-2"><?= e(__('common.year')) ?></div>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach ($yearRows as $row): ?>
                                <span class="badge badge-soft-primary rounded-pill"><?= e((string) $row['tahun']) ?>: <?= e(format_number((int) $row['total'])) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="surface-card table-card">
    <div class="surface-head">
        <div>
            <h2><?= e(__('report.title')) ?></h2>
            <p><?= e(__('report.subtitle')) ?></p>
        </div>
        <div class="d-flex gap-1">
            <a href="<?= e($printUrl) ?>" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><i class="bi bi-printer me-1"></i><?= e(__('report.print')) ?></a>
            <a href="<?= e($pdfUrl) ?>" class="btn btn-soft-primary btn-sm" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf me-1"></i><?= e(__('report.download_pdf')) ?></a>
        </div>
    </div>
    <?php if ($rows): ?>
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        <th><?= e(__('report.table_student')) ?></th>
                        <th><?= e(__('report.table_achievement')) ?></th>
                        <th><?= e(__('report.table_category')) ?></th>
                        <th><?= e(__('report.table_level')) ?></th>
                        <th><?= e(__('report.table_year')) ?></th>
                        <th><?= e(__('report.table_rank')) ?></th>
                        <th><?= e(__('report.table_status')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td style="min-width:200px;">
                                <div class="fw-semibold text-dark"><?= e($row['student_name']) ?></div>
                                <div class="small text-secondary"><?= e(($row['nim'] ?? '-') . ' · ' . ($row['program_studi'] ?? '-')) ?></div>
                            </td>
                            <td style="min-width:240px;">
                                <div class="fw-semibold text-dark"><?= e(excerpt($row['nama_kegiatan'], 70)) ?></div>
                                <div class="small text-secondary"><?= e(excerpt($row['penyelenggara'], 48)) ?></div>
                            </td>
                            <td><?= category_badge((string) $row['kategori']) ?></td>
                            <td><?= level_badge((string) $row['tingkat']) ?></td>
                            <td><span class="small"><?= e((string) year_from_date($row['tanggal'])) ?></span></td>
                            <td><span class="small"><?= e($row['peringkat'] ?: '-') ?></span></td>
                            <td><?= status_badge((string) $row['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="table-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="table-foot-info"><?= e(__('common.showing', ['from' => $total > 0 ? $offset + 1 : 0, 'to' => min($offset + $perPage, $total), 'total' => format_number($total)])) ?></span>
            <?= render_pagination($total, $perPage, $page, 'admin/laporan.php', $filterQuery) ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="bi bi-file-earmark-x"></i></div>
            <h3><?= e(__('report.no_data')) ?></h3>
            <p><?= e(__('report.no_data_hint')) ?></p>
            <a href="<?= e(url('admin/laporan.php')) ?>" class="btn btn-soft-primary btn-sm"><?= e(__('report.reset')) ?></a>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
