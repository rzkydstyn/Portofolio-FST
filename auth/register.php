<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_guest();

$pageTitle = __('nav.register');
$pageDescription = __('auth.register_subtitle');
$layout = 'public';
$activeMenu = '';
$bodyClass = 'auth-page-body';

include __DIR__ . '/../includes/header.php';
?>
<section class="auth-page">
    <div class="container">
        <div class="auth-shell">
            <aside class="auth-aside">
                <div>
                    <a class="brand" href="<?= e(url()) ?>">
                        <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
                        <span class="brand-copy">
                            <span class="brand-title"><?= e(APP_NAME) ?></span>
                            <span class="brand-subtitle"><?= e(__('app.full_name')) ?></span>
                        </span>
                    </a>
                    <h2><?= e(__('home.cta_banner_title')) ?></h2>
                    <p><?= e(__('home.cta_banner_text')) ?></p>
                </div>
                <div>
                    <div class="auth-feature">
                        <span class="auth-feature-icon"><i class="bi bi-1-circle-fill"></i></span>
                        <div>
                            <strong><?= e(__('home.step_1')) ?></strong>
                            <span><?= e(__('home.step_1_text')) ?></span>
                        </div>
                    </div>
                    <div class="auth-feature">
                        <span class="auth-feature-icon"><i class="bi bi-2-circle-fill"></i></span>
                        <div>
                            <strong><?= e(__('home.step_2')) ?></strong>
                            <span><?= e(__('home.step_2_text')) ?></span>
                        </div>
                    </div>
                    <div class="auth-feature">
                        <span class="auth-feature-icon"><i class="bi bi-3-circle-fill"></i></span>
                        <div>
                            <strong><?= e(__('home.step_3')) ?></strong>
                            <span><?= e(__('home.step_3_text')) ?></span>
                        </div>
                    </div>
                </div>
            </aside>

            <div class="auth-panel">
                <div class="mb-4">
                    <span class="section-kicker"><?= e(__('auth.register_free')) ?></span>
                    <h1><?= e(__('auth.register_title')) ?></h1>
                    <p class="lead-text"><?= e(__('auth.register_subtitle')) ?></p>
                </div>

                <form method="post" action="<?= e(url('actions/register.php')) ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="name"><?= e(__('auth.name')) ?></label>
                            <input type="text" class="form-control <?= field_error('name') ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= e(old('name')) ?>" maxlength="100" required autocomplete="name">
                            <?php if (field_error('name')): ?><div class="invalid-feedback"><?= e(field_error('name')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="nim"><?= e(__('auth.nim')) ?></label>
                            <input type="text" class="form-control <?= field_error('nim') ? 'is-invalid' : '' ?>" id="nim" name="nim" value="<?= e(old('nim')) ?>" maxlength="20" pattern="[A-Za-z0-9]{5,20}" required autocomplete="off">
                            <?php if (field_error('nim')): ?><div class="invalid-feedback"><?= e(field_error('nim')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="program_studi"><?= e(__('auth.prodi')) ?></label>
                            <select class="form-select <?= field_error('program_studi') ? 'is-invalid' : '' ?>" id="program_studi" name="program_studi" required>
                                <option value=""><?= e(__('common.select_prodi')) ?></option>
                                <?php foreach (PROGRAM_STUDI as $program): ?>
                                    <option value="<?= e($program) ?>" <?= old('program_studi') === $program ? 'selected' : '' ?>><?= e($program) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (field_error('program_studi')): ?><div class="invalid-feedback"><?= e(field_error('program_studi')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="email"><?= e(__('auth.email')) ?></label>
                            <input type="email" class="form-control <?= field_error('email') ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= e(old('email')) ?>" maxlength="150" required autocomplete="email">
                            <?php if (field_error('email')): ?><div class="invalid-feedback"><?= e(field_error('email')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password"><?= e(__('auth.password')) ?></label>
                            <div class="password-field">
                                <input type="password" class="form-control <?= field_error('password') ? 'is-invalid' : '' ?>" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">
                                <button type="button" class="toggle-password" data-toggle-password="#password" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>
                            <?php if (field_error('password')): ?><div class="invalid-feedback d-block"><?= e(field_error('password')) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password_confirmation"><?= e(__('auth.password_confirmation')) ?></label>
                            <div class="password-field">
                                <input type="password" class="form-control <?= field_error('password_confirmation') ? 'is-invalid' : '' ?>" id="password_confirmation" name="password_confirmation" minlength="8" maxlength="72" required autocomplete="new-password">
                                <button type="button" class="toggle-password" data-toggle-password="#password_confirmation" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>
                            <?php if (field_error('password_confirmation')): ?><div class="invalid-feedback d-block"><?= e(field_error('password_confirmation')) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-text mt-2 mb-3"><i class="bi bi-info-circle me-1"></i><?= e(__('auth.password_hint')) ?></div>
                    <button type="submit" class="btn btn-primary w-100 py-2">
                        <?= e(__('auth.register_button')) ?> <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </form>

                <div class="auth-switch">
                    <?= e(__('auth.have_account')) ?> <a href="<?= e(url('auth/login.php')) ?>"><?= e(__('auth.login_here')) ?></a>
                </div>
                <p class="auth-footer-note mb-0"><i class="bi bi-shield-check me-1"></i><?= e(__('auth.register_free')) ?></p>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
