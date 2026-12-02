<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$id = (int) query_param('id');
$student = find_user_by_id($id);
if (!$student || $student['role'] !== 'mahasiswa') {
    flash('danger', __('validation.not_found'));
    redirect('admin/mahasiswa.php');
}

$profile = get_student_profile($id) ?: [];
$stats = student_stats($id);
$achievements = student_achievements($id);
$organizations = student_organizations($id);
$trainings = student_trainings($id);
$nim = (string) ($student['nim'] ?? '');
$backPath = current_relative_url();

$pageTitle = __('students.detail_title');
$pageDescription = __('students.detail_subtitle');
$activeMenu = 'mahasiswa';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.admin')) ?></div>
        <h1><?= e(__('students.detail_title')) ?></h1>
        <p><?= e(__('students.detail_subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('admin/mahasiswa.php')) ?>" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left me-1"></i><?= e(__('common.back')) ?></a>
        <a href="<?= e(url('admin/mahasiswa_edit.php?id=' . $id)) ?>" class="btn btn-primary btn-sm"><i class="bi bi-pencil-square me-1"></i><?= e(__('common.edit')) ?></a>
        <?php if ($nim !== ''): ?>
            <a href="<?= e(public_portfolio_url($nim)) ?>" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener"><i class="bi bi-globe2 me-1"></i><?= e(__('students.portfolio')) ?></a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-4">
        <div class="surface-card h-100">
            <div class="card-body text-center">
                <?= avatar_html($student['foto'] ?? null, (string) $student['name'], 'avatar-xl mb-3') ?>
                <h2 class="h5 fw-bold mb-1"><?= e($student['name']) ?></h2>
                <div class="small text-secondary mb-2"><?= e($nim !== '' ? $nim : __('students.no_profile')) ?> · <?= e($student['program_studi'] ?? '-') ?></div>
                <span class="badge rounded-pill <?= (int) $student['is_active'] === 1 ? 'badge-soft-success' : 'badge-soft-danger' ?>"><?= e((int) $student['is_active'] === 1 ? __('common.active') : __('common.inactive')) ?></span>

                <hr class="divider my-3">
                <div class="text-start">
                    <div class="d-flex justify-content-between gap-2 py-1">
                        <span class="small text-secondary"><?= e(__('common.email')) ?></span>
                        <span class="small fw-semibold text-end text-break"><?= e($student['email']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between gap-2 py-1">
                        <span class="small text-secondary"><?= e(__('common.faculty')) ?></span>
                        <span class="small fw-semibold text-end"><?= e($profile['fakultas'] ?? APP_FACULTY) ?></span>
                    </div>
                    <div class="d-flex justify-content-between gap-2 py-1">
                        <span class="small text-secondary"><?= e(__('students.joined')) ?></span>
                        <span class="small fw-semibold"><?= e(format_short_date($student['created_at'])) ?></span>
                    </div>
                    <div class="d-flex justify-content-between gap-2 py-1">
                        <span class="small text-secondary"><?= e(__('students.last_login')) ?></span>
                        <span class="small fw-semibold text-end"><?= e($student['last_login_at'] ? format_datetime($student['last_login_at']) : __('students.never_login')) ?></span>
                    </div>
                </div>

                <div class="d-flex gap-2 mt-3">
                    <form method="post" action="<?= e(url('actions/admin_student_toggle.php')) ?>" class="flex-fill">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="hidden" name="action" value="<?= (int) $student['is_active'] === 1 ? 'deactivate' : 'activate' ?>">
                        <input type="hidden" name="back" value="<?= e($backPath) ?>">
                        <button type="submit" class="btn btn-sm w-100 <?= (int) $student['is_active'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                            <i class="bi <?= (int) $student['is_active'] === 1 ? 'bi-toggle-on' : 'bi-toggle-off' ?> me-1"></i>
                            <?= e((int) $student['is_active'] === 1 ? __('students.deactivate') : __('students.activate')) ?>
                        </button>
                    </form>
                    <form method="post" action="<?= e(url('actions/admin_student_delete.php')) ?>" class="flex-fill" data-confirm="<?= e(__('students.delete_confirm', ['name' => $student['name']])) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="hidden" name="back" value="<?= e($backPath) ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-trash3 me-1"></i><?= e(__('common.delete')) ?></button>
                    </form>
                </div>
                <div class="small text-danger mt-2"><?= e(__('students.delete_warning')) ?></div>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="stat-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));">
            <div class="stat-card"><div class="stat-card-inner"><div class="stat-icon stat-blue"><i class="bi bi-trophy-fill"></i></div><div class="stat-value"><?= (int) $stats['total'] ?></div><div class="stat-label"><?= e(__('students.achievement_count')) ?></div></div></div>
            <div class="stat-card"><div class="stat-card-inner"><div class="stat-icon stat-teal"><i class="bi bi-patch-check-fill"></i></div><div class="stat-value"><?= (int) $stats['verified'] ?></div><div class="stat-label"><?= e(__('students.verified_count')) ?></div></div></div>
            <div class="stat-card"><div class="stat-card-inner"><div class="stat-icon stat-amber"><i class="bi bi-hourglass-split"></i></div><div class="stat-value"><?= (int) $stats['pending'] ?></div><div class="stat-label"><?= e(__('status.pending')) ?></div></div></div>
            <div class="stat-card"><div class="stat-card-inner"><div class="stat-icon stat-rose"><i class="bi bi-x-octagon-fill"></i></div><div class="stat-value"><?= (int) $stats['rejected'] ?></div><div class="stat-label"><?= e(__('status.rejected')) ?></div></div></div>
        </div>

        <div class="surface-card mb-3">
            <div class="surface-head">
                <div><h2><?= e(__('students.profile_info')) ?></h2><p><?= e(__('profile.subtitle')) ?></p></div>
            </div>
            <div class="card-body">
                <p class="small text-secondary mb-3"><?= nl2br(e($profile['bio'] ?? __('students.no_profile'))) ?></p>
                <div class="row g-3">
                    <div class="col-md-6"><div class="meta-label"><?= e(__('profile.phone')) ?></div><div class="meta-value"><?= e($profile['telepon'] ?? '-') ?></div></div>
                    <div class="col-md-6"><div class="meta-label"><?= e(__('profile.instagram')) ?></div><div class="meta-value"><?= e($profile['instagram'] ?? '-') ?></div></div>
                    <div class="col-md-6"><div class="meta-label"><?= e(__('profile.linkedin')) ?></div><div class="meta-value text-break"><?= e($profile['linkedin'] ?? '-') ?></div></div>
                    <div class="col-md-6"><div class="meta-label"><?= e(__('profile.member_since')) ?></div><div class="meta-value"><?= e(format_date($student['created_at'])) ?></div></div>
                </div>
            </div>
        </div>

        <div class="surface-card table-card">
            <div class="surface-head">
                <div><h2><?= e(__('nav.achievements')) ?></h2><p><?= e(__('prestasi.count', ['count' => format_number(count($achievements))])) ?></p></div>
                <a href="<?= e(url('admin/prestasi.php?q=' . rawurlencode($student['name']))) ?>" class="btn btn-ghost btn-sm"><?= e(__('common.view_all')) ?></a>
            </div>
            <?php if ($achievements): ?>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead><tr><th><?= e(__('prestasi.name')) ?></th><th><?= e(__('common.category')) ?></th><th><?= e(__('common.date')) ?></th><th><?= e(__('common.status')) ?></th><th class="text-end"><?= e(__('common.actions')) ?></th></tr></thead>
                        <tbody>
                            <?php foreach ($achievements as $achievement): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= e(excerpt($achievement['nama_kegiatan'], 58)) ?></div>
                                        <div class="small text-secondary"><?= e(excerpt($achievement['penyelenggara'], 42)) ?></div>
                                    </td>
                                    <td><?= category_badge((string) $achievement['kategori']) ?><div class="mt-1"><?= level_badge((string) $achievement['tingkat']) ?></div></td>
                                    <td><span class="small text-secondary"><?= e(format_short_date($achievement['tanggal'])) ?></span></td>
                                    <td><?= status_badge((string) $achievement['status']) ?></td>
                                    <td class="text-end">
                                        <div class="table-actions justify-content-end">
                                            <?php if (!empty($achievement['dokumen_bukti']) && upload_exists($achievement['dokumen_bukti'])): ?>
                                                <a href="<?= e(upload_url($achievement['dokumen_bukti'])) ?>" class="btn btn-ghost" target="_blank" rel="noopener" title="<?= e(__('prestasi.proof_preview')) ?>"><i class="bi bi-file-earmark-text"></i></a>
                                            <?php endif; ?>
                                            <a href="<?= e(url('admin/verifikasi.php#achievement-' . (int) $achievement['id'])) ?>" class="btn btn-ghost" title="<?= e(__('verifikasi.review')) ?>"><i class="bi bi-patch-check"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state py-4"><h3><?= e(__('prestasi.no_data')) ?></h3></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="surface-card h-100">
            <div class="surface-head"><div><h2><?= e(__('nav.organizations')) ?></h2><p><?= e(__('organisasi.count', ['count' => format_number(count($organizations))])) ?></p></div></div>
            <?php if ($organizations): ?>
                <div class="card-body pt-2">
                    <div class="timeline">
                        <?php foreach ($organizations as $organization): ?>
                            <div class="timeline-item">
                                <h3><?= e($organization['nama_organisasi']) ?></h3>
                                <div class="timeline-meta"><?= e($organization['jabatan']) ?> · <?= e($organization['periode']) ?></div>
                                <?php if (!empty($organization['deskripsi'])): ?><p><?= e(excerpt($organization['deskripsi'], 160)) ?></p><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state py-4"><h3><?= e(__('organisasi.no_data')) ?></h3></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="surface-card h-100">
            <div class="surface-head"><div><h2><?= e(__('nav.trainings')) ?></h2><p><?= e(__('pelatihan.count', ['count' => format_number(count($trainings))])) ?></p></div></div>
            <?php if ($trainings): ?>
                <div class="card-body pt-2">
                    <div class="list-clean">
                        <?php foreach ($trainings as $training): ?>
                            <li class="d-flex justify-content-between gap-2 align-items-start">
                                <div class="min-w-0">
                                    <div class="fw-semibold text-dark"><?= e($training['nama_kegiatan']) ?></div>
                                    <div class="small text-secondary"><?= e($training['penyelenggara']) ?> · <?= e(format_short_date($training['tanggal'])) ?></div>
                                </div>
                                <?php if (!empty($training['sertifikat']) && upload_exists($training['sertifikat'])): ?>
                                    <a href="<?= e(upload_url($training['sertifikat'])) ?>" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><i class="bi bi-file-earmark-check"></i></a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state py-4"><h3><?= e(__('pelatihan.no_data')) ?></h3></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
