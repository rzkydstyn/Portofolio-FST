<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$studentCount = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'mahasiswa' AND is_active = 1")->fetchColumn();
$achievementCount = (int) db()->query('SELECT COUNT(*) FROM prestasi')->fetchColumn();
$verifiedCount = (int) db()->query("SELECT COUNT(*) FROM prestasi WHERE status = 'Terverifikasi'")->fetchColumn();
$topStudents = top_students(3);

$previewStudent = $topStudents[0] ?? null;
$previewAchievements = [];
if ($previewStudent) {
    $achievements = student_achievements((int) $previewStudent['id'], true);
    $previewAchievements = array_slice($achievements, 0, 2);
}

$pageTitle = __('nav.home');
$pageDescription = __('app.tagline');
$layout = 'public';
$activeMenu = 'home';

include __DIR__ . '/includes/header.php';
?>
<section class="landing-hero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="hero-eyebrow"><span class="dot"></span><?= e(__('home.eyebrow')) ?></span>
                <h1><?= e(__('home.hero_title')) ?></h1>
                <p class="hero-copy"><?= e(__('home.hero_text')) ?></p>
                <div class="hero-actions">
                    <?php if (is_logged_in()): ?>
                        <a href="<?= e(url(dashboard_path())) ?>" class="btn btn-primary btn-lg">
                            <i class="bi bi-grid me-2"></i><?= e(__('nav.dashboard')) ?>
                        </a>
                    <?php else: ?>
                        <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-primary btn-lg">
                            <?= e(__('home.cta_register')) ?> <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-glass btn-lg">
                            <i class="bi bi-box-arrow-in-right me-2"></i><?= e(__('home.cta_login')) ?>
                        </a>
                    <?php endif; ?>
                    <a href="<?= e(url('public/portfolios.php')) ?>" class="btn btn-glass btn-lg">
                        <i class="bi bi-compass me-2"></i><?= e(__('home.cta_explore')) ?>
                    </a>
                </div>
                <div class="hero-trust">
                    <span><i class="bi bi-patch-check-fill"></i><?= e(__('home.feature_1_title')) ?></span>
                    <span><i class="bi bi-qr-code"></i><?= e(__('home.feature_3_title')) ?></span>
                    <span><i class="bi bi-file-earmark-arrow-down-fill"></i><?= e(__('home.download_pdf')) ?></span>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="hero-preview">
                    <div class="hero-preview-card">
                        <div class="preview-head">
                            <?php if ($previewStudent): ?>
                                <?= avatar_html($previewStudent['foto'] ?? null, (string) $previewStudent['name'], 'avatar-md') ?>
                                <div class="min-w-0">
                                    <div class="fw-bold text-truncate"><?= e($previewStudent['name']) ?></div>
                                    <div class="small text-secondary"><?= e($previewStudent['program_studi']) ?> · <?= e($previewStudent['nim']) ?></div>
                                </div>
                                <span class="badge badge-soft-success rounded-pill ms-auto"><i class="bi bi-patch-check-fill me-1"></i>Verified</span>
                            <?php else: ?>
                                <div class="avatar avatar-md">PF</div>
                                <div class="min-w-0">
                                    <div class="fw-bold">Portofolio Mahasiswa</div>
                                    <div class="small text-secondary">Fakultas Sains dan Teknologi</div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <div class="preview-stat flex-fill">
                                <strong><?= $previewStudent ? (int) $previewStudent['verified_count'] : 0 ?></strong>
                                <span><?= e(__('portfolio.stats_verified')) ?></span>
                            </div>
                            <div class="preview-stat flex-fill">
                                <strong>QR</strong>
                                <span><?= e(__('portfolio.scan_hint')) ?></span>
                            </div>
                            <div class="preview-stat flex-fill">
                                <strong>PDF</strong>
                                <span><?= e(__('common.download')) ?></span>
                            </div>
                        </div>
                        <div class="mt-2">
                            <?php if ($previewAchievements): ?>
                                <?php foreach ($previewAchievements as $item): ?>
                                    <div class="mini-achievement">
                                        <span class="mini-icon"><i class="bi <?= e(category_icon((string) $item['kategori'])) ?>"></i></span>
                                        <div class="min-w-0">
                                            <div class="small fw-semibold text-truncate"><?= e($item['nama_kegiatan']) ?></div>
                                            <div class="text-secondary" style="font-size:.65rem;"><?= e(category_label((string) $item['kategori'])) ?> · <?= e(level_label((string) $item['tingkat'])) ?> · <?= e((string) year_from_date((string) $item['tanggal'])) ?></div>
                                        </div>
                                        <i class="bi bi-patch-check-fill text-success ms-auto"></i>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="mini-achievement">
                                    <span class="mini-icon"><i class="bi bi-trophy-fill"></i></span>
                                    <div class="min-w-0">
                                        <div class="small fw-semibold">Prestasi terverifikasi</div>
                                        <div class="text-secondary" style="font-size:.65rem;">Terhubung langsung dengan portofolio publik</div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="hero-floating-badge">
                        <i class="bi bi-qr-code-scan"></i>
                        <span><?= e(__('portfolio.qr_hint')) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="hero-search">
    <div class="container">
        <div class="surface-card">
            <form action="<?= e(url('public/portfolios.php')) ?>" method="get" class="hero-search-form">
                <div class="search-wrap">
                    <i class="bi bi-search"></i>
                    <label for="heroSearch" class="visually-hidden"><?= e(__('home.search_title')) ?></label>
                    <input type="search" class="form-control" id="heroSearch" name="q" placeholder="<?= e(__('home.search_placeholder')) ?>">
                </div>
                <button type="submit" class="btn btn-primary"><?= e(__('home.search_button')) ?> <i class="bi bi-arrow-right ms-1"></i></button>
            </form>
            <div class="filter-meta"><?= e(__('home.search_hint')) ?></div>
        </div>
    </div>
</section>

<section class="landing-stats">
    <div class="container">
        <div class="row g-3">
            <div class="col-4">
                <div class="landing-stat">
                    <strong><?= e(format_number($studentCount)) ?></strong>
                    <span><?= e(__('home.stats_students')) ?></span>
                </div>
            </div>
            <div class="col-4">
                <div class="landing-stat">
                    <strong><?= e(format_number($achievementCount)) ?></strong>
                    <span><?= e(__('home.stats_achievements')) ?></span>
                </div>
            </div>
            <div class="col-4">
                <div class="landing-stat">
                    <strong><?= e(format_number($verifiedCount)) ?></strong>
                    <span><?= e(__('home.stats_verified')) ?></span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="landing-section pt-2">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="section-kicker"><?= e(__('home.eyebrow')) ?></span>
                <h2 class="section-title mb-1"><?= e(__('home.top_students')) ?></h2>
                <p class="section-subtitle"><?= e(__('home.top_students_subtitle')) ?></p>
            </div>
            <a href="<?= e(url('public/portfolios.php')) ?>" class="btn btn-outline-primary btn-sm d-none d-md-inline-flex">
                <?= e(__('common.view_all')) ?> <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <?php if ($topStudents): ?>
            <div class="row g-3">
                <?php foreach ($topStudents as $student): ?>
                    <div class="col-md-6 col-xl-4">
                        <?php include __DIR__ . '/includes/student_card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="surface-card empty-state">
                <div class="empty-icon"><i class="bi bi-people"></i></div>
                <h3><?= e(__('home.no_students')) ?></h3>
                <p><?= e(__('home.browse_text')) ?></p>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="landing-section tinted">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-kicker"><?= e(__('app.name')) ?></span>
            <h2 class="section-title"><?= e(__('home.features_title')) ?></h2>
            <p class="section-subtitle mx-auto"><?= e(__('home.features_subtitle')) ?></p>
        </div>
        <div class="row g-3">
            <div class="col-md-6 col-xl-3">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-patch-check-fill"></i></div>
                    <h3><?= e(__('home.feature_1_title')) ?></h3>
                    <p><?= e(__('home.feature_1_text')) ?></p>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="feature-card" style="--feature-soft:#ecfdf5;--feature-color:#0f766e;">
                    <div class="feature-icon"><i class="bi bi-globe2"></i></div>
                    <h3><?= e(__('home.feature_2_title')) ?></h3>
                    <p><?= e(__('home.feature_2_text')) ?></p>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="feature-card" style="--feature-soft:#faf5ff;--feature-color:#7e22ce;">
                    <div class="feature-icon"><i class="bi bi-qr-code"></i></div>
                    <h3><?= e(__('home.feature_3_title')) ?></h3>
                    <p><?= e(__('home.feature_3_text')) ?></p>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="feature-card" style="--feature-soft:#fffbeb;--feature-color:#b45309;">
                    <div class="feature-icon"><i class="bi bi-file-earmark-spreadsheet-fill"></i></div>
                    <h3><?= e(__('home.feature_4_title')) ?></h3>
                    <p><?= e(__('home.feature_4_text')) ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="landing-section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="section-kicker"><?= e(__('home.how_title')) ?></span>
                <h2 class="section-title mb-1"><?= e(__('home.how_title')) ?></h2>
                <p class="section-subtitle"><?= e(__('home.browse_text')) ?></p>
            </div>
        </div>
        <div class="row g-3 steps-wrap">
            <div class="col-md-4">
                <div class="step-card">
                    <div class="step-number">1</div>
                    <h3><?= e(__('home.step_1')) ?></h3>
                    <p><?= e(__('home.step_1_text')) ?></p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="step-card">
                    <div class="step-number">2</div>
                    <h3><?= e(__('home.step_2')) ?></h3>
                    <p><?= e(__('home.step_2_text')) ?></p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="step-card">
                    <div class="step-number">3</div>
                    <h3><?= e(__('home.step_3')) ?></h3>
                    <p><?= e(__('home.step_3_text')) ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="pb-5">
    <div class="container">
        <div class="cta-banner">
            <div class="row align-items-center g-3 position-relative" style="z-index:1;">
                <div class="col-lg-8">
                    <h2><?= e(__('home.cta_banner_title')) ?></h2>
                    <p class="mb-0"><?= e(__('home.cta_banner_text')) ?></p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="<?= e(is_logged_in() ? url(dashboard_path()) : url('auth/register.php')) ?>" class="btn btn-white btn-lg">
                        <?= e(is_logged_in() ? __('nav.dashboard') : __('home.cta_banner_button')) ?> <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
