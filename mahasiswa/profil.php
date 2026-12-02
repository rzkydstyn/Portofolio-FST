<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();

$studentId = (int) auth_id();
$profile = get_student_profile($studentId);
if (!$profile) {
    flash('danger', __('students.no_profile'));
    redirect('mahasiswa/index.php');
}

$photo = $profile['foto'] ?? null;
$pageTitle = __('profile.title');
$pageDescription = __('profile.subtitle');
$activeMenu = 'profil';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('menu.student')) ?></div>
        <h1><?= e(__('profile.title')) ?></h1>
        <p><?= e(__('profile.subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(public_portfolio_url((string) $profile['nim'])) ?>" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">
            <i class="bi bi-globe2 me-1"></i><?= e(__('profile.view_public')) ?>
        </a>
    </div>
</div>

<form method="post" action="<?= e(url('actions/profil_update.php')) ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="surface-card form-card mb-3">
                <div class="form-section-title"><?= e(__('profile.personal')) ?></div>

                <div class="profile-photo-wrap mb-4">
                    <?= avatar_html($photo, (string) $profile['name'], 'avatar-xl') ?>
                    <div class="flex-grow-1">
                        <label class="form-label" for="foto"><?= e(__('profile.photo')) ?></label>
                        <input type="file" class="form-control js-file-input <?= field_error('foto') ? 'is-invalid' : '' ?>" id="foto" name="foto" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-file-label="#photoFileName">
                        <div class="form-text" id="photoFileName"><?= e(__('profile.photo_hint')) ?></div>
                        <?php if (field_error('foto')): ?><div class="invalid-feedback d-block"><?= e(field_error('foto')) ?></div><?php endif; ?>
                        <?php if ($photo): ?>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_photo" id="remove_photo" value="1">
                                <label class="form-check-label small text-danger" for="remove_photo"><?= e(__('profile.remove_photo')) ?></label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label" for="name"><?= e(__('auth.name')) ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= field_error('name') ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= e(old('name', $profile['name'])) ?>" maxlength="100" required autocomplete="name">
                        <?php if (field_error('name')): ?><div class="invalid-feedback"><?= e(field_error('name')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="email"><?= e(__('auth.email')) ?> <span class="text-danger">*</span></label>
                        <input type="email" class="form-control <?= field_error('email') ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= e(old('email', $profile['email'])) ?>" maxlength="150" required autocomplete="email">
                        <?php if (field_error('email')): ?><div class="invalid-feedback"><?= e(field_error('email')) ?></div><?php endif; ?>
                        <div class="form-text"><?= e(__('profile.email_hint')) ?></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="bio"><?= e(__('profile.bio')) ?></label>
                        <textarea class="form-control <?= field_error('bio') ? 'is-invalid' : '' ?>" id="bio" name="bio" rows="4" maxlength="500" placeholder="<?= e(__('profile.bio_placeholder')) ?>"><?= e(old('bio', $profile['bio'] ?? '')) ?></textarea>
                        <?php if (field_error('bio')): ?><div class="invalid-feedback"><?= e(field_error('bio')) ?></div><?php endif; ?>
                        <div class="form-text"><?= e(__('profile.bio_hint')) ?></div>
                    </div>
                </div>
            </div>

            <div class="surface-card form-card mb-3">
                <div class="form-section-title"><?= e(__('profile.academic')) ?></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="nim"><?= e(__('auth.nim')) ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= field_error('nim') ? 'is-invalid' : '' ?>" id="nim" name="nim" value="<?= e(old('nim', $profile['nim'])) ?>" maxlength="20" pattern="[A-Za-z0-9]{5,20}" required>
                        <?php if (field_error('nim')): ?><div class="invalid-feedback"><?= e(field_error('nim')) ?></div><?php endif; ?>
                        <div class="form-text"><?= e(__('profile.nim_hint')) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="program_studi"><?= e(__('auth.prodi')) ?> <span class="text-danger">*</span></label>
                        <select class="form-select <?= field_error('program_studi') ? 'is-invalid' : '' ?>" id="program_studi" name="program_studi" required>
                            <?php foreach (PROGRAM_STUDI as $program): ?>
                                <option value="<?= e($program) ?>" <?= old('program_studi', $profile['program_studi']) === $program ? 'selected' : '' ?>><?= e($program) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (field_error('program_studi')): ?><div class="invalid-feedback"><?= e(field_error('program_studi')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?= e(__('common.faculty')) ?></label>
                        <input type="text" class="form-control" value="<?= e($profile['fakultas'] ?: APP_FACULTY) ?>" readonly>
                    </div>
                </div>
            </div>

            <div class="surface-card form-card">
                <div class="form-section-title"><?= e(__('profile.contact')) ?></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="telepon"><?= e(__('profile.phone')) ?></label>
                        <input type="text" class="form-control <?= field_error('telepon') ? 'is-invalid' : '' ?>" id="telepon" name="telepon" value="<?= e(old('telepon', $profile['telepon'] ?? '')) ?>" maxlength="30" placeholder="0812-3456-7890">
                        <?php if (field_error('telepon')): ?><div class="invalid-feedback"><?= e(field_error('telepon')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="instagram"><?= e(__('profile.instagram')) ?></label>
                        <div class="input-group">
                            <span class="input-group-text">@</span>
                            <input type="text" class="form-control <?= field_error('instagram') ? 'is-invalid' : '' ?>" id="instagram" name="instagram" value="<?= e(ltrim((string) old('instagram', $profile['instagram'] ?? ''), '@')) ?>" maxlength="100" placeholder="username">
                            <?php if (field_error('instagram')): ?><div class="invalid-feedback"><?= e(field_error('instagram')) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="linkedin"><?= e(__('profile.linkedin')) ?></label>
                        <input type="url" class="form-control <?= field_error('linkedin') ? 'is-invalid' : '' ?>" id="linkedin" name="linkedin" value="<?= e(old('linkedin', $profile['linkedin'] ?? '')) ?>" maxlength="190" placeholder="https://www.linkedin.com/in/username">
                        <?php if (field_error('linkedin')): ?><div class="invalid-feedback"><?= e(field_error('linkedin')) ?></div><?php endif; ?>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="<?= e(url('mahasiswa/index.php')) ?>" class="btn btn-ghost"><?= e(__('common.cancel')) ?></a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i><?= e(__('common.save_changes')) ?></button>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="surface-card mb-3">
                <div class="surface-head">
                    <h2><?= e(__('profile.account')) ?></h2>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                        <span class="small text-secondary"><?= e(__('common.email')) ?></span>
                        <span class="small fw-semibold text-end text-break"><?= e($profile['email']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                        <span class="small text-secondary"><?= e(__('profile.member_since')) ?></span>
                        <span class="small fw-semibold"><?= e(format_short_date($profile['joined_at'])) ?></span>
                    </div>
                    <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                        <span class="small text-secondary"><?= e(__('profile.last_login')) ?></span>
                        <span class="small fw-semibold"><?= e($profile['last_login_at'] ? format_datetime($profile['last_login_at']) : __('students.never_login')) ?></span>
                    </div>
                    <div class="d-flex justify-content-between gap-2 py-2">
                        <span class="small text-secondary"><?= e(__('common.status')) ?></span>
                        <span class="badge <?= (int) $profile['is_active'] === 1 ? 'badge-soft-success' : 'badge-soft-danger' ?>"><?= e((int) $profile['is_active'] === 1 ? __('common.active') : __('common.inactive')) ?></span>
                    </div>
                </div>
            </div>

            <div class="surface-card">
                <div class="surface-head">
                    <h2><?= e(__('profile.view_public')) ?></h2>
                </div>
                <div class="card-body">
                    <p class="small text-secondary"><?= e(__('prestasi.only_verified_public')) ?></p>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" value="<?= e(public_portfolio_url((string) $profile['nim'])) ?>" readonly aria-label="<?= e(__('portfolio.public_url')) ?>">
                        <button class="btn btn-soft-primary" type="button" data-copy="<?= e(public_portfolio_url((string) $profile['nim'])) ?>"><i class="bi bi-copy"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
