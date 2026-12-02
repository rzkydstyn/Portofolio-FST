<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$filters = normalize_prestasi_filters($_GET);
[$where, $params] = prestasi_where_sql($filters);

$sql = 'SELECT p.*, u.name AS student_name, u.email AS student_email, mp.nim, mp.program_studi
        FROM prestasi p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN mahasiswa_profiles mp ON mp.user_id = p.user_id
        ' . $where . '
        ORDER BY mp.program_studi ASC, u.name ASC, p.tanggal DESC, p.id DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$total = count($rows);
$studentCount = count(array_unique(array_map(static fn(array $row): int => (int) $row['user_id'], $rows)));
$verifiedCount = 0;
foreach ($rows as $row) {
    if ($row['status'] === 'Terverifikasi') {
        $verifiedCount++;
    }
}

$categoryCounts = [];
$levelCounts = [];
foreach ($rows as $row) {
    $category = (string) $row['kategori'];
    $level = (string) $row['tingkat'];
    $categoryCounts[$category] = ($categoryCounts[$category] ?? 0) + 1;
    $levelCounts[$level] = ($levelCounts[$level] ?? 0) + 1;
}
arsort($categoryCounts);
arsort($levelCounts);

$filterLabels = prestasi_filter_labels($filters);
$printedBy = auth_user();
$printedByName = (string) ($printedBy['name'] ?? __('role.admin'));
$autoPrint = query_param('auto') === '1';

log_activity('export', 'prestasi', null, 'Mencetak laporan prestasi (' . $total . ' data).');

$title = __('report.title_print');
$faculty = APP_FACULTY;
$subtitle = __('report.subtitle_print');
$printHint = __('report.print_hint');
$generatedLabel = __('report.generated_at');
$printedByLabel = __('report.printed_by');
$signatureLabel = __('report.signature');
$signatureName = __('report.signature_name');
$datePlace = __('report.date_place', ['date' => format_date(date('Y-m-d'))]);
$appName = APP_NAME;
$appUrl = url();
$logoSrc = asset_url('img/logo.png');
$hasLogo = is_file(APP_ROOT . '/assets/img/logo.png');
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> — <?= e($faculty) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset_url('css/style.css')) ?>" rel="stylesheet">
    <style>
        body { background: #eef2f7; color: #0f172a; }
        .report-toolbar { position: sticky; top: 0; z-index: 20; background: #fff; border-bottom: 1px solid #e2e8f0; }
        .report-sheet { width: 297mm; max-width: 100%; margin: 24px auto 48px; background: #fff; padding: 16mm 14mm; box-shadow: 0 18px 48px rgba(15, 23, 42, .12); }
        .report-head { display: flex; align-items: center; gap: 16px; border-bottom: 3px double #0f172a; padding-bottom: 12px; }
        .report-head img { width: 64px; height: 64px; object-fit: contain; }
        .report-head .report-kicker { font-size: .72rem; letter-spacing: .14em; text-transform: uppercase; color: #64748b; }
        .report-head h1 { font-size: 1.3rem; font-weight: 800; margin: 2px 0; letter-spacing: .02em; }
        .report-head p { margin: 0; color: #475569; font-size: .85rem; }
        .report-meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px 24px; font-size: .78rem; margin: 14px 0 12px; }
        .report-meta .label { color: #64748b; }
        .report-filter-list { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
        .report-filter-list span { border: 1px solid #e2e8f0; background: #f8fafc; border-radius: 999px; padding: 2px 10px; font-size: .72rem; color: #334155; }
        .report-summary { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
        .report-summary div { border: 1px solid #e2e8f0; border-radius: 10px; padding: 6px 12px; font-size: .76rem; background: #f8fafc; }
        .report-summary strong { font-size: .95rem; }
        .report-table { font-size: .72rem; }
        .report-table th { background: #0f172a !important; color: #fff !important; font-weight: 600; white-space: nowrap; }
        .report-table td, .report-table th { border-color: #cbd5e1 !important; vertical-align: top; padding: 5px 6px; }
        .report-table tbody tr:nth-child(even) { background: #f8fafc; }
        .report-signature { margin-top: 28px; display: flex; justify-content: flex-end; }
        .report-signature .box { width: 240px; text-align: center; font-size: .8rem; }
        .report-signature .space { height: 68px; }
        .report-signature .name { font-weight: 700; text-decoration: underline; }
        .report-foot { margin-top: 18px; border-top: 1px solid #e2e8f0; padding-top: 8px; display: flex; justify-content: space-between; gap: 12px; font-size: .68rem; color: #64748b; }
        .report-empty { padding: 48px 0; text-align: center; color: #64748b; }
        @media (max-width: 991.98px) {
            .report-sheet { width: 100%; padding: 20px; margin: 12px auto; }
            .report-table { font-size: .65rem; }
        }
        @media print {
            @page { size: A4 landscape; margin: 10mm; }
            body { background: #fff !important; }
            .report-toolbar, .no-print { display: none !important; }
            .report-sheet { width: 100%; margin: 0; padding: 0; box-shadow: none; }
            .report-table { font-size: 9pt; }
            .report-table thead { display: table-header-group; }
            .report-table tr { page-break-inside: avoid; }
            a { color: inherit !important; text-decoration: none !important; }
        }
    </style>
</head>
<body>
<div class="report-toolbar no-print">
    <div class="container-fluid d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3">
        <div class="small text-secondary">
            <i class="bi bi-printer me-1"></i><?= e($printHint) ?>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(query_url('admin/laporan.php', array_filter($filters, static fn($value): bool => $value !== ''))) ?>" class="btn btn-ghost btn-sm">
                <i class="bi bi-arrow-left me-1"></i><?= e(__('common.back')) ?>
            </a>
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i><?= e(__('report.print')) ?>
            </button>
        </div>
    </div>
</div>

<main class="report-sheet">
    <header class="report-head">
        <?php if ($hasLogo): ?>
            <img src="<?= e($logoSrc) ?>" alt="<?= e($appName) ?>">
        <?php else: ?>
            <span class="d-inline-flex align-items-center justify-content-center rounded-3 text-white" style="width:64px;height:64px;background:#4f46e5;">
                <i class="bi bi-mortarboard-fill fs-2"></i>
            </span>
        <?php endif; ?>
        <div class="flex-grow-1">
            <div class="report-kicker"><?= e($appName) ?></div>
            <h1><?= e($title) ?></h1>
            <p><?= e($subtitle) ?></p>
        </div>
        <div class="text-end small text-secondary">
            <div><?= e($generatedLabel) ?></div>
            <div><?= e(format_date(date('Y-m-d'))) ?> · <?= e(date('H:i')) ?></div>
        </div>
    </header>

    <section class="report-meta">
        <div><span class="label"><?= e($printedByLabel) ?>:</span> <strong><?= e($printedByName) ?></strong></div>
        <div><span class="label"><?= e(__('report.period')) ?>:</span>
            <strong>
                <?= e($filters['year_start'] !== '' ? $filters['year_start'] : __('report.unknown_period')) ?>
                <?= $filters['year_start'] !== '' || $filters['year_end'] !== '' ? '–' . e($filters['year_end'] !== '' ? $filters['year_end'] : '…') : '' ?>
            </strong>
        </div>
        <div><span class="label"><?= e(__('report.filter_summary')) ?>:</span>
            <?= $filterLabels ? e(implode(' · ', $filterLabels)) : e(__('report.unknown_period')) ?>
        </div>
        <div><span class="label"><?= e(__('common.faculty')) ?>:</span> <?= e($faculty) ?></div>
    </section>

    <div class="report-summary">
        <div><?= e(__('report.total_achievements')) ?>: <strong><?= e(format_number($total)) ?></strong></div>
        <div><?= e(__('report.total_students')) ?>: <strong><?= e(format_number($studentCount)) ?></strong></div>
        <div><?= e(__('status.verified')) ?>: <strong><?= e(format_number($verifiedCount)) ?></strong></div>
        <?php foreach ($categoryCounts as $category => $count): ?>
            <div><?= e(category_label((string) $category)) ?>: <strong><?= e(format_number($count)) ?></strong></div>
        <?php endforeach; ?>
    </div>

    <?php if ($rows): ?>
        <table class="table report-table table-bordered align-middle">
            <thead>
                <tr>
                    <th style="width:32px;"><?= e(__('report.table_no')) ?></th>
                    <th style="width:150px;"><?= e(__('report.table_student')) ?></th>
                    <th style="width:80px;"><?= e(__('report.table_nim')) ?></th>
                    <th style="width:120px;"><?= e(__('report.table_prodi')) ?></th>
                    <th><?= e(__('report.table_achievement')) ?></th>
                    <th style="width:90px;"><?= e(__('report.table_category')) ?></th>
                    <th style="width:70px;"><?= e(__('report.table_level')) ?></th>
                    <th style="width:46px;"><?= e(__('report.table_year')) ?></th>
                    <th style="width:90px;"><?= e(__('report.table_rank')) ?></th>
                    <th style="width:92px;"><?= e(__('report.table_status')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $index => $row): ?>
                    <tr>
                        <td class="text-center"><?= $index + 1 ?></td>
                        <td class="fw-semibold"><?= e($row['student_name']) ?></td>
                        <td><?= e($row['nim'] ?? '-') ?></td>
                        <td><?= e($row['program_studi'] ?? '-') ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($row['nama_kegiatan']) ?></div>
                            <div class="text-secondary"><?= e($row['penyelenggara']) ?><?= !empty($row['tanggal']) ? ' · ' . e(format_short_date($row['tanggal'])) : '' ?></div>
                        </td>
                        <td><?= e(category_label((string) $row['kategori'])) ?></td>
                        <td><?= e(level_label((string) $row['tingkat'])) ?></td>
                        <td class="text-center"><?= e((string) year_from_date($row['tanggal'])) ?></td>
                        <td><?= e($row['peringkat'] ?: '-') ?></td>
                        <td><?= e(status_label((string) $row['status'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="report-empty">
            <h2 class="h5 fw-bold"><?= e(__('report.no_data')) ?></h2>
            <p class="mb-0"><?= e(__('report.no_data_hint')) ?></p>
        </div>
    <?php endif; ?>

    <div class="report-signature">
        <div class="box">
            <div><?= e($datePlace) ?></div>
            <div class="mt-1"><?= e($signatureLabel) ?></div>
            <div class="space"></div>
            <div class="name"><?= e($printedByName) ?></div>
            <div><?= e($signatureName) ?></div>
        </div>
    </div>

    <footer class="report-foot">
        <span><?= e($appName) ?> — <?= e($faculty) ?></span>
        <span><?= e($appUrl) ?></span>
    </footer>
</main>

<?php if ($autoPrint): ?>
<script>
window.addEventListener('load', function () {
    window.print();
});
</script>
<?php endif; ?>
</body>
</html>
