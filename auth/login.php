<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_guest();

$pageTitle = __('nav.login');
$pageDescription = __('auth.login_subtitle');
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
                    <h2><?= e(__('home.hero_title')) ?></h2>
                    <p><?= e(__('home.hero_text')) ?></p>
                </div>
                <div>
                    <div class="auth-feature">
                        <span class="auth-feature-icon"><i class="bi bi-patch-check-fill"></i></span>
                        <div>
                            <strong><?= e(__('home.feature_1_title')) ?></strong>
                            <span><?= e(__('home.stats_verified')) ?></span>
                        </div>
                    </div>
                    <div class="auth-feature">
                        <span class="auth-feature-icon"><i class="bi bi-globe2"></i></span>
                        <div>
                            <strong><?= e(__('home.feature_2_title')) ?></strong>
                            <span><?= e(__('nav.my_portfolio')) ?></span>
                        </div>
                    </div>
                    <div class="auth-feature">
                        <span class="auth-feature-icon"><i class="bi bi-qr-code"></i></span>
                        <div>
                            <strong><?= e(__('home.feature_3_title')) ?></strong>
                            <span><?= e(__('portfolio.qr_hint')) ?></span>
                        </div>
                    </div>
                </div>
            </aside>

            <div class="auth-panel">
                <div class="mb-4">
                    <span class="section-kicker"><?= e(__('auth.welcome_back')) ?></span>
                    <h1><?= e(__('nav.login')) ?></h1>
                    <p class="lead-text"><?= e(__('auth.login_subtitle')) ?></p>
                </div>

                <form method="post" action="<?= e(url('actions/login.php')) ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="identifier"><?= e(__('auth.identifier')) ?></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                            <input type="text" class="form-control <?= field_error('identifier') ? 'is-invalid' : '' ?>" id="identifier" name="identifier" value="<?= e(old('identifier')) ?>" placeholder="<?= e(__('auth.identifier_placeholder')) ?>" autocomplete="username" required autofocus>
                        </div>
                        <?php if (field_error('identifier')): ?><div class="invalid-feedback d-block"><?= e(field_error('identifier')) ?></div><?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="password"><?= e(__('common.password')) ?></label>
                        <div class="password-field">
                            <input type="password" class="form-control <?= field_error('password') ? 'is-invalid' : '' ?>" id="password" name="password" placeholder="<?= e(__('auth.password_placeholder')) ?>" autocomplete="current-password" required>
                            <button type="button" class="toggle-password" data-toggle-password="#password" aria-label="Show password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <?php if (field_error('password')): ?><div class="invalid-feedback d-block"><?= e(field_error('password')) ?></div><?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2">
                        <?= e(__('auth.login_button')) ?> <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </form>

                <div class="auth-switch">
                    <?= e(__('auth.no_account')) ?> <a href="<?= e(url('auth/register.php')) ?>"><?= e(__('auth.create_account')) ?></a>
                </div>

                <details class="mt-4 small text-secondary">
                    <summary class="fw-semibold cursor-pointer"><?= e(__('auth.demo_accounts')) ?></summary>
                    <div class="mt-2 p-3 bg-soft rounded-3">
                        <div class="d-flex justify-content-between gap-2 mb-2"><span class="fw-semibold">Admin</span><span><code>admin@fst.ac.id</code> / <code>Admin@12345</code></span></div>
                        <div class="d-flex justify-content-between gap-2"><span class="fw-semibold">Mahasiswa</span><span><code>aulia@student.fst.ac.id</code> / <code>Mahasiswa@123</code></span></div>
                    </div>
                </details>

                <p class="auth-footer-note mb-0"><i class="bi bi-shield-check me-1"></i><?= e(__('auth.login_hint')) ?></p>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
