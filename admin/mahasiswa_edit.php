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
$photo = $student['foto'] ?? null;
$activeValue = (int) old('is_active', (int) $student['is_active']);

$pageTitle = __('students.edit_title');
$pageDescription = __('students.edit_subtitle');
$activeMenu = 'mahasiswa';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.admin')) ?></div>
        <h1><?= e(__('students.edit_title')) ?></h1>
        <p><?= e(__('students.edit_subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('admin/mahasiswa_detail.php?id=' . $id)) ?>" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left me-1"></i><?= e(__('common.back')) ?></a>
    </div>
</div>

<div class="alert alert-warning d-flex align-items-start gap-2 mb-3">
    <i class="bi bi-shield-exclamation mt-1"></i>
    <div class="small"><?= e(__('students.delete_warning')) ?> <?= e(__('students.account_active_hint')) ?></div>
</div>

<form method="post" action="<?= e(url('actions/admin_student_update.php')) ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="surface-card form-card mb-3">
                <div class="form-section-title"><?= e(__('profile.personal')) ?></div>

                <div class="profile-photo-wrap mb-4">
                    <?= avatar_html($photo, (string) $student['name'], 'avatar-xl') ?>
                    <div class="flex-grow-1">
                        <label class="form-label" for="foto"><?= e(__('profile.photo')) ?></label>
                        <input type="file" class="form-control js-file-input <?= field_error('foto') ? 'is-invalid' : '' ?>" id="foto" name="foto" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-file-label="#adminPhotoName">
                        <div class="form-text" id="adminPhotoName"><?= e(__('profile.photo_hint')) ?></div>
                        <?php if (field_error('foto')): ?><div class="invalid-feedback d-block"><?= e(field_error('foto')) ?></div><?php endif; ?>
                        <?php if ($photo): ?>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_photo" id="remove_photo" value="1">
                                <label class="form-check-label small text-danger" for="remove_photo"><?= e(__('students.delete_profile_photo')) ?></label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label" for="name"><?= e(__('auth.name')) ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= field_error('name') ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= e(old('name', $student['name'])) ?>" maxlength="100" required>
                        <?php if (field_error('name')): ?><div class="invalid-feedback"><?= e(field_error('name')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="email"><?= e(__('auth.email')) ?> <span class="text-danger">*</span></label>
                        <input type="email" class="form-control <?= field_error('email') ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= e(old('email', $student['email'])) ?>" maxlength="150" required>
                        <?php if (field_error('email')): ?><div class="invalid-feedback"><?= e(field_error('email')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="nim"><?= e(__('auth.nim')) ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= field_error('nim') ? 'is-invalid' : '' ?>" id="nim" name="nim" value="<?= e(old('nim', $student['nim'] ?? '')) ?>" maxlength="20" pattern="[A-Za-z0-9]{5,20}" required>
                        <?php if (field_error('nim')): ?><div class="invalid-feedback"><?= e(field_error('nim')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="program_studi"><?= e(__('auth.prodi')) ?> <span class="text-danger">*</span></label>
                        <select class="form-select <?= field_error('program_studi') ? 'is-invalid' : '' ?>" id="program_studi" name="program_studi" required>
                            <?php foreach (PROGRAM_STUDI as $program): ?>
                                <option value="<?= e($program) ?>" <?= old('program_studi', $student['program_studi'] ?? '') === $program ? 'selected' : '' ?>><?= e($program) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (field_error('program_studi')): ?><div class="invalid-feedback"><?= e(field_error('program_studi')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="bio"><?= e(__('profile.bio')) ?></label>
                        <textarea class="form-control <?= field_error('bio') ? 'is-invalid' : '' ?>" id="bio" name="bio" rows="4" maxlength="500"><?= e(old('bio', $student['bio'] ?? '')) ?></textarea>
                        <?php if (field_error('bio')): ?><div class="invalid-feedback"><?= e(field_error('bio')) ?></div><?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="surface-card form-card">
                <div class="form-section-title"><?= e(__('profile.contact')) ?></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="telepon"><?= e(__('profile.phone')) ?></label>
                        <input type="text" class="form-control" id="telepon" name="telepon" value="<?= e(old('telepon', $student['telepon'] ?? '')) ?>" maxlength="30">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="instagram"><?= e(__('profile.instagram')) ?></label>
                        <input type="text" class="form-control" id="instagram" name="instagram" value="<?= e(ltrim((string) old('instagram', $student['instagram'] ?? ''), '@')) ?>" maxlength="100">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="linkedin"><?= e(__('profile.linkedin')) ?></label>
                        <input type="url" class="form-control" id="linkedin" name="linkedin" value="<?= e(old('linkedin', $student['linkedin'] ?? '')) ?>" maxlength="190">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" <?= $activeValue === 1 ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_active"><?= e(__('students.account_status')) ?> — <?= e(__('common.active')) ?></label>
                            <div class="form-text"><?= e(__('students.account_active_hint')) ?></div>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="<?= e(url('admin/mahasiswa_detail.php?id=' . $id)) ?>" class="btn btn-ghost"><?= e(__('common.cancel')) ?></a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i><?= e(__('common.save_changes')) ?></button>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="surface-card mb-3">
                <div class="surface-head"><h2><?= e(__('common.info')) ?></h2></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between gap-2 py-1 border-bottom"><span class="small text-secondary"><?= e(__('students.joined')) ?></span><span class="small fw-semibold"><?= e(format_short_date($student['created_at'])) ?></span></div>
                    <div class="d-flex justify-content-between gap-2 py-1 border-bottom"><span class="small text-secondary"><?= e(__('students.last_login')) ?></span><span class="small fw-semibold"><?= e($student['last_login_at'] ? format_datetime($student['last_login_at']) : __('students.never_login')) ?></span></div>
                    <div class="d-flex justify-content-between gap-2 py-1"><span class="small text-secondary"><?= e(__('common.profile')) ?></span><span class="badge <?= $profile ? 'badge-soft-success' : 'badge-soft-warning' ?>"><?= e($profile ? __('common.active') : __('students.no_profile')) ?></span></div>
                </div>
            </div>
            <div class="surface-card">
                <div class="surface-head"><h2><?= e(__('students.portfolio')) ?></h2></div>
                <div class="card-body">
                    <?php if (!empty($student['nim'])): ?>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" value="<?= e(public_portfolio_url((string) $student['nim'])) ?>" readonly aria-label="<?= e(__('portfolio.public_url')) ?>">
                            <a href="<?= e(public_portfolio_url((string) $student['nim'])) ?>" class="btn btn-soft-primary" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i></a>
                        </div>
                    <?php else: ?>
                        <p class="small text-secondary mb-0"><?= e(__('students.no_profile')) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
