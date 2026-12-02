<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$source = $_GET;
if (!array_key_exists('status', $source)) {
    $source['status'] = 'Menunggu Verifikasi';
}
$filters = normalize_prestasi_filters($source);
$page = pagination_page();
$perPage = 8;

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

$order = $filters['status'] === 'Menunggu Verifikasi'
    ? 'p.created_at ASC, p.id ASC'
    : 'p.updated_at DESC, p.id DESC';

$stmt = db()->prepare(
    'SELECT p.*, u.name AS student_name, u.email AS student_email, mp.nim, mp.program_studi, mp.foto, mp.bio,
            v.name AS verifier_name
     FROM prestasi p
     JOIN users u ON u.id = p.user_id
     LEFT JOIN mahasiswa_profiles mp ON mp.user_id = p.user_id
     LEFT JOIN users v ON v.id = p.verified_by
     ' . $where . '
     ORDER BY ' . $order . '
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

$pendingTotal = (int) db()->query("SELECT COUNT(*) FROM prestasi WHERE status = 'Menunggu Verifikasi'")->fetchColumn();
$verifiedTotal = (int) db()->query("SELECT COUNT(*) FROM prestasi WHERE status = 'Terverifikasi'")->fetchColumn();
$rejectedTotal = (int) db()->query("SELECT COUNT(*) FROM prestasi WHERE status = 'Ditolak'")->fetchColumn();

$pageTitle = __('verifikasi.title');
$pageDescription = __('verifikasi.subtitle');
$activeMenu = 'verifikasi';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.admin')) ?></div>
        <h1><?= e(__('verifikasi.title')) ?></h1>
        <p><?= e(__('verifikasi.subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('admin/prestasi.php')) ?>" class="btn btn-ghost btn-sm">
            <i class="bi bi-list-ul me-1"></i><?= e(__('nav.achievements')) ?>
        </a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <a class="surface-card p-3 d-flex align-items-center gap-3 text-decoration-none h-100" href="<?= e(url('admin/verifikasi.php')) ?>">
            <span class="stat-icon stat-amber mb-0"><i class="bi bi-hourglass-split"></i></span>
            <div>
                <div class="fw-bold fs-5"><?= e(format_number($pendingTotal)) ?></div>
                <div class="small text-secondary"><?= e(__('dashboard.stat.pending')) ?></div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a class="surface-card p-3 d-flex align-items-center gap-3 text-decoration-none h-100" href="<?= e(url('admin/verifikasi.php?status=' . rawurlencode('Terverifikasi'))) ?>">
            <span class="stat-icon stat-teal mb-0"><i class="bi bi-patch-check-fill"></i></span>
            <div>
                <div class="fw-bold fs-5"><?= e(format_number($verifiedTotal)) ?></div>
                <div class="small text-secondary"><?= e(__('status.verified')) ?></div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a class="surface-card p-3 d-flex align-items-center gap-3 text-decoration-none h-100" href="<?= e(url('admin/verifikasi.php?status=' . rawurlencode('Ditolak'))) ?>">
            <span class="stat-icon stat-rose mb-0"><i class="bi bi-x-octagon-fill"></i></span>
            <div>
                <div class="fw-bold fs-5"><?= e(format_number($rejectedTotal)) ?></div>
                <div class="small text-secondary"><?= e(__('status.rejected')) ?></div>
            </div>
        </a>
    </div>
</div>

<?php if ($pendingTotal > 0 && $filters['status'] === 'Menunggu Verifikasi'): ?>
    <div class="alert alert-warning d-flex align-items-start gap-2">
        <i class="bi bi-hourglass-split mt-1"></i>
        <div><?= e(__('verifikasi.pending_hint', ['count' => format_number($pendingTotal)])) ?></div>
    </div>
<?php endif; ?>

<form method="get" action="<?= e(url('admin/verifikasi.php')) ?>" class="surface-card filter-card">
    <div class="filter-form">
        <div class="search-wrap">
            <i class="bi bi-search"></i>
            <label for="verifySearch" class="visually-hidden"><?= e(__('common.search')) ?></label>
            <input type="search" class="form-control" id="verifySearch" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e(__('prestasi.search_placeholder')) ?>">
        </div>
        <label for="verifyProdi" class="visually-hidden"><?= e(__('common.prodi')) ?></label>
        <select class="form-select" id="verifyProdi" name="prodi">
            <option value=""><?= e(__('common.all_prodi')) ?></option>
            <?php foreach (PROGRAM_STUDI as $program): ?>
                <option value="<?= e($program) ?>" <?= $filters['prodi'] === $program ? 'selected' : '' ?>><?= e($program) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="verifyStatus" class="visually-hidden"><?= e(__('common.status')) ?></label>
        <select class="form-select" id="verifyStatus" name="status">
            <option value="" <?= $filters['status'] === '' ? 'selected' : '' ?>><?= e(__('verifikasi.all')) ?></option>
            <?php foreach (STATUS_PRESTASI as $item): ?>
                <option value="<?= e($item) ?>" <?= $filters['status'] === $item ? 'selected' : '' ?>><?= e(status_label($item)) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="verifyCategory" class="visually-hidden"><?= e(__('common.category')) ?></label>
        <select class="form-select" id="verifyCategory" name="kategori">
            <option value=""><?= e(__('common.all_categories')) ?></option>
            <?php foreach (KATEGORI_PRESTASI as $item): ?>
                <option value="<?= e($item) ?>" <?= $filters['kategori'] === $item ? 'selected' : '' ?>><?= e(category_label($item)) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="verifyYear" class="visually-hidden"><?= e(__('common.year')) ?></label>
        <select class="form-select" id="verifyYear" name="tahun">
            <option value=""><?= e(__('common.all_years')) ?></option>
            <?php foreach ($years as $item): ?>
                <option value="<?= $item ?>" <?= $filters['tahun'] === (string) $item ? 'selected' : '' ?>><?= $item ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i><?= e(__('common.filter')) ?></button>
        <?php if ($hasFilters): ?>
            <a href="<?= e(url('admin/verifikasi.php')) ?>" class="btn btn-ghost"><?= e(__('common.reset')) ?></a>
        <?php endif; ?>
    </div>
    <div class="filter-meta">
        <strong><?= e(__('prestasi.count', ['count' => format_number($total)])) ?></strong>
        · <?= e(__('verifikasi.filter_hint')) ?>
    </div>
</form>

<?php if ($achievements): ?>
    <?php foreach ($achievements as $achievement): ?>
        <?php
        $achievementId = (int) $achievement['id'];
        $proof = (string) ($achievement['dokumen_bukti'] ?? '');
        $hasProof = $proof !== '' && upload_exists($proof);
        $photo = (string) ($achievement['foto_dokumentasi'] ?? '');
        $hasPhoto = $photo !== '' && upload_exists($photo);
        $backTo = '/admin/verifikasi.php?' . http_build_query(array_filter($filterQuery, static fn($value): bool => $value !== ''))
            . ($page > 1 ? '&page=' . $page : '') . '#achievement-' . $achievementId;
        $isPending = $achievement['status'] === 'Menunggu Verifikasi';
        ?>
        <article class="surface-card verification-card mb-3" id="achievement-<?= $achievementId ?>">
            <div class="surface-head flex-wrap">
                <div class="d-flex align-items-center gap-2">
                    <span class="stat-icon stat-blue mb-0"><i class="bi <?= e(category_icon((string) $achievement['kategori'])) ?>"></i></span>
                    <div>
                        <h2><?= e($achievement['nama_kegiatan']) ?></h2>
                        <p><?= e($achievement['penyelenggara']) ?> · <?= e(format_date($achievement['tanggal'])) ?></p>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <?= category_badge((string) $achievement['kategori']) ?>
                    <?= level_badge((string) $achievement['tingkat']) ?>
                    <?= status_badge((string) $achievement['status']) ?>
                </div>
            </div>

            <div class="card-body">
                <div class="row g-4">
                    <div class="col-xl-5">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <?= avatar_html($achievement['foto'] ?? null, (string) $achievement['student_name'], 'avatar-md') ?>
                            <div class="min-w-0">
                                <a class="fw-bold text-dark d-block text-truncate" href="<?= e(url('admin/mahasiswa_detail.php?id=' . (int) $achievement['user_id'])) ?>"><?= e($achievement['student_name']) ?></a>
                                <div class="small text-secondary"><?= e(($achievement['nim'] ?? '-') . ' · ' . ($achievement['program_studi'] ?? '-')) ?></div>
                                <div class="small text-secondary text-break"><?= e($achievement['student_email']) ?></div>
                            </div>
                        </div>

                        <div class="meta-grid">
                            <div>
                                <div class="meta-label"><?= e(__('prestasi.rank')) ?></div>
                                <div class="meta-value"><?= e($achievement['peringkat'] ?: '-') ?></div>
                            </div>
                            <div>
                                <div class="meta-label"><?= e(__('common.date')) ?></div>
                                <div class="meta-value"><?= e(format_date($achievement['tanggal'])) ?></div>
                            </div>
                            <div>
                                <div class="meta-label"><?= e(__('common.status')) ?></div>
                                <div class="meta-value"><?= status_badge((string) $achievement['status']) ?></div>
                            </div>
                            <div>
                                <div class="meta-label"><?= e(__('common.created_at')) ?></div>
                                <div class="meta-value"><?= e(format_datetime($achievement['created_at'])) ?></div>
                            </div>
                        </div>

                        <?php if (!empty($achievement['deskripsi'])): ?>
                            <div class="mt-3">
                                <div class="meta-label"><?= e(__('prestasi.description')) ?></div>
                                <p class="small text-secondary mb-0"><?= nl2br(e($achievement['deskripsi'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($achievement['catatan_admin'])): ?>
                            <div class="note-box <?= $achievement['status'] === 'Ditolak' ? 'is-danger' : 'is-success' ?> mt-3">
                                <div class="fw-semibold mb-1"><?= e(__('prestasi.admin_note')) ?></div>
                                <?= nl2br(e($achievement['catatan_admin'])) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($achievement['verifier_name'])): ?>
                            <div class="small text-secondary mt-2">
                                <i class="bi bi-patch-check-fill text-success me-1"></i>
                                <?= e(__('verifikasi.by', ['name' => $achievement['verifier_name']])) ?>
                                <?php if (!empty($achievement['verified_at'])): ?>
                                    · <?= e(__('verifikasi.at', ['date' => format_datetime($achievement['verified_at'])])) ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-xl-7">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <div class="fw-semibold"><i class="bi bi-file-earmark-text me-1 text-primary"></i><?= e(__('verifikasi.preview_document')) ?></div>
                            <?php if ($hasProof): ?>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-ghost btn-sm" data-bs-toggle="collapse" data-bs-target="#proof-<?= $achievementId ?>" aria-expanded="false" aria-controls="proof-<?= $achievementId ?>">
                                        <i class="bi bi-eye me-1"></i><?= e(__('common.preview')) ?>
                                    </button>
                                    <a href="<?= e(upload_url($proof)) ?>" class="btn btn-soft-primary btn-sm" target="_blank" rel="noopener">
                                        <i class="bi bi-box-arrow-up-right me-1"></i><?= e(__('verifikasi.open_new_tab')) ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($hasProof): ?>
                            <?php if (is_image_path($proof)): ?>
                                <a href="<?= e(upload_url($proof)) ?>" target="_blank" rel="noopener" class="d-block">
                                    <img src="<?= e(upload_url($proof)) ?>" alt="<?= e(__('prestasi.proof_preview')) ?>" class="img-fluid rounded-3 border w-100" style="max-height:360px;object-fit:contain;background:#f8fafc;">
                                </a>
                            <?php else: ?>
                                <div class="collapse" id="proof-<?= $achievementId ?>">
                                    <div class="ratio" style="--bs-aspect-ratio:75%;max-height:420px;">
                                        <iframe src="<?= e(upload_url($proof)) ?>#view=FitH" title="<?= e(__('verifikasi.preview_document')) ?>" class="rounded-3 border"></iframe>
                                    </div>
                                </div>
                                <a href="<?= e(upload_url($proof)) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-sm mt-2">
                                    <i class="bi bi-file-earmark-pdf me-1"></i><?= e(__('verifikasi.view_document')) ?>
                                </a>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="note-box is-danger"><?= e(__('verifikasi.preview_unavailable')) ?></div>
                        <?php endif; ?>

                        <?php if ($hasPhoto): ?>
                            <div class="mt-3">
                                <div class="meta-label mb-1"><?= e(__('prestasi.photo_preview')) ?></div>
                                <a href="<?= e(upload_url($photo)) ?>" target="_blank" rel="noopener">
                                    <img src="<?= e(upload_url($photo)) ?>" alt="<?= e(__('prestasi.photo_preview')) ?>" class="rounded-3 border" style="max-height:140px;">
                                </a>
                            </div>
                        <?php endif; ?>

                        <hr class="divider my-3">

                        <form method="post" action="<?= e(url('actions/verifikasi_save.php')) ?>" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $achievementId ?>">
                            <input type="hidden" name="back" value="<?= e($backTo) ?>">

                            <label class="form-label" for="note-<?= $achievementId ?>"><?= e(__('verifikasi.note')) ?></label>
                            <textarea class="form-control mb-2" id="note-<?= $achievementId ?>" name="catatan_admin" rows="3" maxlength="2000" placeholder="<?= e(__('verifikasi.note_placeholder')) ?>"><?= e($achievement['catatan_admin'] ?? '') ?></textarea>
                            <div class="form-text mb-3"><?= e(__('verifikasi.note_required')) ?></div>

                            <div class="d-flex flex-wrap gap-2">
                                <?php if ($achievement['status'] !== 'Terverifikasi'): ?>
                                    <button type="submit" name="status" value="Terverifikasi" class="btn btn-success" data-confirm="<?= e(__('verifikasi.confirm_approve')) ?>">
                                        <i class="bi bi-patch-check me-1"></i><?= e(__('verifikasi.approve')) ?>
                                    </button>
                                <?php endif; ?>
                                <?php if ($achievement['status'] !== 'Ditolak'): ?>
                                    <button type="submit" name="status" value="Ditolak" class="btn btn-outline-danger" data-confirm="<?= e(__('verifikasi.confirm_reject')) ?>">
                                        <i class="bi bi-x-octagon me-1"></i><?= e(__('verifikasi.reject')) ?>
                                    </button>
                                <?php endif; ?>
                                <?php if (!$isPending): ?>
                                    <button type="submit" name="status" value="Menunggu Verifikasi" class="btn btn-ghost" data-confirm="<?= e(__('verifikasi.confirm_pending')) ?>">
                                        <i class="bi bi-hourglass me-1"></i><?= e(__('verifikasi.set_pending')) ?>
                                    </button>
                                <?php endif; ?>
                                <a href="<?= e(public_portfolio_url((string) ($achievement['nim'] ?? ''))) ?>" class="btn btn-ghost ms-auto" target="_blank" rel="noopener">
                                    <i class="bi bi-globe2 me-1"></i><?= e(__('students.portfolio')) ?>
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </article>
    <?php endforeach; ?>

    <div class="surface-card p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="table-foot-info"><?= e(__('common.showing', ['from' => $total > 0 ? $offset + 1 : 0, 'to' => min($offset + $perPage, $total), 'total' => format_number($total)])) ?></span>
        <?= render_pagination($total, $perPage, $page, 'admin/verifikasi.php', $filterQuery) ?>
    </div>
<?php else: ?>
    <div class="surface-card empty-state">
        <div class="empty-icon"><i class="bi bi-patch-check"></i></div>
        <h3><?= e(__('verifikasi.no_data')) ?></h3>
        <p><?= e(__('verifikasi.filter_hint')) ?></p>
        <?php if ($hasFilters): ?>
            <a href="<?= e(url('admin/verifikasi.php')) ?>" class="btn btn-soft-primary btn-sm"><?= e(__('common.reset')) ?></a>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
