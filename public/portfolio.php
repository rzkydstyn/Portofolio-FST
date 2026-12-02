<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$nim = query_param('nim');
$student = $nim !== '' ? get_student_by_nim($nim) : null;

if (!$student || (int) $student['is_active'] !== 1) {
    http_response_code(404);
    $pageTitle = __('portfolio.not_found');
    $pageDescription = __('portfolio.not_found_text');
    $layout = 'public';
    $activeMenu = 'explore';
    include __DIR__ . '/../includes/header.php';
    ?>
    <div class="container py-5 my-4">
        <div class="surface-card empty-state">
            <div class="empty-icon"><i class="bi bi-person-x"></i></div>
            <h3><?= e(__('portfolio.not_found')) ?></h3>
            <p><?= e(__('portfolio.not_found_text')) ?></p>
            <a href="<?= e(url('public/portfolios.php')) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-compass me-1"></i><?= e(__('nav.explore')) ?>
            </a>
        </div>
    </div>
    <?php
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$studentId = (int) $student['id'];
$isOwner = is_mahasiswa() && (int) auth_id() === $studentId;
$isSaved = is_mahasiswa() && !$isOwner ? is_bookmarked((int) auth_id(), $studentId) : false;
$verifiedAchievements = student_achievements($studentId, true);
$organizations = student_organizations($studentId);
$trainings = student_trainings($studentId);
$gallery = student_gallery($studentId);
$stats = student_stats($studentId);
$publicUrl = public_portfolio_url((string) $student['nim']);
$instagram = instagram_url($student['instagram'] ?? null);
$linkedin = ensure_external_url($student['linkedin'] ?? null);
$backPath = current_relative_url();

$pageTitle = $student['name'];
$pageDescription = $student['bio'] ?: __('portfolio.about_empty');
$layout = 'public';
$activeMenu = 'explore';

$portfolioUrlJs = json_encode($publicUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$pdfFilenameJs = json_encode('Portofolio-' . $student['nim'] . '.pdf', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

$extraScripts = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
(function () {
    'use strict';
    var portfolioUrl = {$portfolioUrlJs};
    var pdfFilename = {$pdfFilenameJs};

    var qrTarget = document.getElementById('portfolioQr');
    if (qrTarget && window.QRCode) {
        new QRCode(qrTarget, {
            text: portfolioUrl,
            width: 148,
            height: 148,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
    }

    var downloadButton = document.getElementById('portfolioDownload');
    if (downloadButton && window.html2pdf) {
        downloadButton.addEventListener('click', function () {
            var content = document.getElementById('portfolioDocument');
            if (!content) return;
            if (window.pfToast) window.pfToast(window.PORTOFST.download);
            window.html2pdf().set({
                margin: [8, 8, 8, 8],
                filename: pdfFilename,
                image: { type: 'jpeg', quality: 0.96 },
                html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                pagebreak: { mode: ['css', 'legacy'] }
            }).from(content).save().catch(function () {
                if (window.pfToast) window.pfToast(window.PORTOFST.pdfError, 'danger');
            });
        });
    }

    var galleryModal = document.getElementById('galleryModal');
    if (galleryModal) {
        galleryModal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            if (!trigger) return;
            var image = galleryModal.querySelector('[data-gallery-image]');
            var title = galleryModal.querySelector('[data-gallery-title]');
            if (image) {
                image.src = trigger.getAttribute('data-img') || '';
                image.alt = trigger.getAttribute('data-title') || '';
            }
            if (title) title.textContent = trigger.getAttribute('data-title') || '';
        });
    }
})();
</script>
HTML;

include __DIR__ . '/../includes/header.php';
?>
<div id="portfolioDocument">
    <section class="portfolio-hero">
        <div class="container">
            <nav class="mb-3" aria-label="breadcrumb">
                <a href="<?= e(url('public/portfolios.php')) ?>" class="small text-white-50">
                    <i class="bi bi-arrow-left me-1"></i><?= e(__('nav.explore')) ?>
                </a>
            </nav>

            <div class="portfolio-hero-top">
                <div class="portfolio-profile">
                    <?= avatar_html($student['foto'] ?? null, (string) $student['name'], 'avatar-xl') ?>
                    <div class="portfolio-identity">
                        <h1><?= e($student['name']) ?></h1>
                        <div class="meta">
                            <span><i class="bi bi-hash"></i><?= e($student['nim']) ?></span>
                            <span><i class="bi bi-mortarboard"></i><?= e($student['program_studi']) ?></span>
                            <span><i class="bi bi-building"></i><?= e($student['fakultas'] ?: APP_FACULTY) ?></span>
                        </div>
                        <div class="portfolio-hero-badges">
                            <span class="hero-badge"><i class="bi bi-patch-check-fill text-success"></i><?= e(__('status.verified')) ?></span>
                            <span class="hero-badge"><i class="bi bi-calendar3"></i><?= e(__('students.joined')) ?> <?= e((string) year_from_date($student['joined_at'])) ?></span>
                        </div>
                    </div>
                </div>

                <div class="portfolio-actions" data-html2canvas-ignore="true">
                    <button type="button" class="btn btn-glass btn-sm" data-copy="<?= e($publicUrl) ?>">
                        <i class="bi bi-link-45deg me-1"></i><?= e(__('portfolio.copy_link')) ?>
                    </button>
                    <button type="button" class="btn btn-glass btn-sm" id="portfolioDownload">
                        <i class="bi bi-file-earmark-pdf me-1"></i><?= e(__('portfolio.download_pdf')) ?>
                    </button>
                    <button type="button" class="btn btn-glass btn-sm" data-print>
                        <i class="bi bi-printer me-1"></i><?= e(__('portfolio.print')) ?>
                    </button>
                    <?php if (is_mahasiswa() && !$isOwner): ?>
                        <form method="post" action="<?= e(url('actions/bookmark_toggle.php')) ?>" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="portfolio_user_id" value="<?= $studentId ?>">
                            <input type="hidden" name="back" value="<?= e($backPath) ?>">
                            <button type="submit" class="btn btn-glass btn-sm">
                                <i class="bi <?= $isSaved ? 'bi-bookmark-heart-fill text-warning' : 'bi-bookmark-heart' ?> me-1"></i>
                                <?= e($isSaved ? __('portfolio.bookmark_saved') : __('portfolio.bookmark_add')) ?>
                            </button>
                        </form>
                    <?php elseif (!is_logged_in()): ?>
                        <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-glass btn-sm">
                            <i class="bi bi-bookmark-heart me-1"></i><?= e(__('portfolio.bookmark_login')) ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="hero-stats">
                <div class="hero-stat">
                    <strong><?= e(format_number($stats['verified'])) ?></strong>
                    <span><?= e(__('portfolio.stats_verified')) ?></span>
                </div>
                <div class="hero-stat">
                    <strong><?= e(format_number(count($organizations))) ?></strong>
                    <span><?= e(__('portfolio.stats_organizations')) ?></span>
                </div>
                <div class="hero-stat">
                    <strong><?= e(format_number(count($trainings))) ?></strong>
                    <span><?= e(__('portfolio.stats_trainings')) ?></span>
                </div>
            </div>
        </div>
    </section>

    <div class="container portfolio-body">
        <?php if ($isOwner): ?>
            <div class="alert alert-info d-flex align-items-start gap-2 no-print">
                <i class="bi bi-info-circle-fill mt-1"></i>
                <div><?= e(__('portfolio.owner_note')) ?></div>
            </div>
        <?php elseif (is_admin()): ?>
            <div class="alert alert-warning d-flex align-items-start gap-2 no-print">
                <i class="bi bi-shield-check mt-1"></i>
                <div class="flex-grow-1"><?= e(__('portfolio.admin_note')) ?></div>
                <a href="<?= e(url('admin/verifikasi.php')) ?>" class="btn btn-sm btn-outline-dark"><?= e(__('nav.verification')) ?></a>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="portfolio-sidebar">
                    <div class="surface-card mb-3">
                        <div class="surface-head">
                            <div>
                                <h2><?= e(__('portfolio.about')) ?></h2>
                                <p><?= e(__('portfolio.last_updated')) ?> <?= e(format_short_date($student['profile_updated_at'] ?? $student['joined_at'])) ?></p>
                            </div>
                        </div>
                        <div class="card-body pt-3">
                            <p class="portfolio-bio mb-0"><?= nl2br(e($student['bio'] ?: __('portfolio.about_empty'))) ?></p>
                            <hr class="divider my-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small text-secondary"><?= e(__('portfolio.stats_total')) ?></span>
                                <span class="fw-bold"><?= e(format_number($stats['total'])) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="surface-card mb-3">
                        <div class="surface-head">
                            <h2><?= e(__('portfolio.contact')) ?></h2>
                        </div>
                        <div class="card-body pt-2">
                            <div class="portfolio-contact-item">
                                <i class="bi bi-envelope-fill"></i>
                                <div class="min-w-0"><span class="d-block meta-label"><?= e(__('portfolio.email')) ?></span><a href="mailto:<?= e($student['email']) ?>" class="text-break"><?= e($student['email']) ?></a></div>
                            </div>
                            <?php if (!empty($student['telepon'])): ?>
                                <div class="portfolio-contact-item">
                                    <i class="bi bi-telephone-fill"></i>
                                    <div><span class="d-block meta-label"><?= e(__('portfolio.phone')) ?></span><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $student['telepon'])) ?>"><?= e($student['telepon']) ?></a></div>
                                </div>
                            <?php endif; ?>
                            <?php if ($instagram): ?>
                                <div class="portfolio-contact-item">
                                    <i class="bi bi-instagram"></i>
                                    <div><span class="d-block meta-label"><?= e(__('portfolio.instagram')) ?></span><a href="<?= e($instagram) ?>" target="_blank" rel="noopener">@<?= e(ltrim((string) $student['instagram'], '@')) ?></a></div>
                                </div>
                            <?php endif; ?>
                            <?php if ($linkedin): ?>
                                <div class="portfolio-contact-item">
                                    <i class="bi bi-linkedin"></i>
                                    <div class="min-w-0"><span class="d-block meta-label"><?= e(__('portfolio.linkedin')) ?></span><a href="<?= e($linkedin) ?>" target="_blank" rel="noopener" class="text-break"><?= e(preg_replace('~^https?://(www\.)?~i', '', $linkedin)) ?></a></div>
                                </div>
                            <?php endif; ?>
                            <?php if (empty($student['telepon']) && !$instagram && !$linkedin): ?>
                                <div class="small text-secondary mt-2"><?= e(__('common.not_available')) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="qr-card no-print">
                        <div class="qr-box"><div id="portfolioQr" aria-label="<?= e(__('portfolio.qr_title')) ?>"></div></div>
                        <p><?= e(__('portfolio.qr_hint')) ?></p>
                        <div class="d-flex gap-1 justify-content-center mt-2">
                            <button type="button" class="btn btn-soft-primary btn-sm" data-copy="<?= e($publicUrl) ?>"><i class="bi bi-link me-1"></i><?= e(__('common.copy')) ?></button>
                            <a href="<?= e($publicUrl) ?>" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i></a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <section class="portfolio-section pt-0" id="prestasi">
                    <div class="portfolio-section-head">
                        <div>
                            <h2><?= e(__('portfolio.achievements')) ?></h2>
                            <p><?= e(__('portfolio.achievements_subtitle')) ?></p>
                        </div>
                        <span class="badge badge-soft-success rounded-pill"><?= e(__('prestasi.count', ['count' => format_number(count($verifiedAchievements))])) ?></span>
                    </div>
                    <?php if ($verifiedAchievements): ?>
                        <?php foreach ($verifiedAchievements as $achievement): ?>
                            <article class="achievement-item">
                                <span class="achievement-icon"><i class="bi <?= e(category_icon((string) $achievement['kategori'])) ?>"></i></span>
                                <div class="achievement-body">
                                    <h3 class="achievement-title"><?= e($achievement['nama_kegiatan']) ?></h3>
                                    <div class="achievement-meta">
                                        <span><i class="bi bi-calendar3"></i><?= e(format_date($achievement['tanggal'])) ?></span>
                                        <span><i class="bi bi-building"></i><?= e($achievement['penyelenggara']) ?></span>
                                        <?php if (!empty($achievement['peringkat'])): ?><span><i class="bi bi-award"></i><?= e($achievement['peringkat']) ?></span><?php endif; ?>
                                    </div>
                                    <div class="achievement-tags">
                                        <?= category_badge((string) $achievement['kategori']) ?>
                                        <?= level_badge((string) $achievement['tingkat']) ?>
                                    </div>
                                    <?php if (!empty($achievement['deskripsi'])): ?>
                                        <p class="achievement-desc"><?= nl2br(e($achievement['deskripsi'])) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($achievement['dokumen_bukti']) && upload_exists($achievement['dokumen_bukti'])): ?>
                                        <div class="mt-2">
                                            <a href="<?= e(upload_url($achievement['dokumen_bukti'])) ?>" class="btn btn-ghost btn-sm" target="_blank" rel="noopener">
                                                <i class="bi bi-file-earmark-text me-1"></i><?= e(__('portfolio.proof')) ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="surface-card empty-state">
                            <div class="empty-icon"><i class="bi bi-trophy"></i></div>
                            <h3><?= e(__('portfolio.no_achievements')) ?></h3>
                            <p><?= e(__('portfolio.verified_only')) ?></p>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="portfolio-section" id="organisasi">
                    <div class="portfolio-section-head">
                        <div>
                            <h2><?= e(__('portfolio.organizations')) ?></h2>
                            <p><?= e(__('organisasi.subtitle')) ?></p>
                        </div>
                        <span class="badge badge-soft-primary rounded-pill"><?= e(__('organisasi.count', ['count' => format_number(count($organizations))])) ?></span>
                    </div>
                    <?php if ($organizations): ?>
                        <div class="surface-card p-4">
                            <div class="timeline">
                                <?php foreach ($organizations as $organization): ?>
                                    <div class="timeline-item">
                                        <h3><?= e($organization['nama_organisasi']) ?></h3>
                                        <div class="timeline-meta">
                                            <span class="fw-semibold"><?= e($organization['jabatan']) ?></span>
                                            <span class="mx-1">·</span>
                                            <span><?= e($organization['periode']) ?></span>
                                        </div>
                                        <?php if (!empty($organization['deskripsi'])): ?>
                                            <p><?= nl2br(e($organization['deskripsi'])) ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="surface-card empty-state">
                            <div class="empty-icon"><i class="bi bi-people"></i></div>
                            <h3><?= e(__('portfolio.no_organizations')) ?></h3>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="portfolio-section" id="pelatihan">
                    <div class="portfolio-section-head">
                        <div>
                            <h2><?= e(__('portfolio.trainings')) ?></h2>
                            <p><?= e(__('pelatihan.subtitle')) ?></p>
                        </div>
                        <span class="badge badge-soft-teal rounded-pill"><?= e(__('pelatihan.count', ['count' => format_number(count($trainings))])) ?></span>
                    </div>
                    <?php if ($trainings): ?>
                        <div class="row g-3">
                            <?php foreach ($trainings as $training): ?>
                                <div class="col-md-6">
                                    <article class="training-item">
                                        <h3><?= e($training['nama_kegiatan']) ?></h3>
                                        <div class="training-meta"><i class="bi bi-building me-1"></i><?= e($training['penyelenggara']) ?> · <?= e(format_date($training['tanggal'])) ?></div>
                                        <?php if (!empty($training['deskripsi'])): ?><p><?= e(excerpt($training['deskripsi'], 180)) ?></p><?php endif; ?>
                                        <?php if (!empty($training['sertifikat']) && upload_exists($training['sertifikat'])): ?>
                                            <a href="<?= e(upload_url($training['sertifikat'])) ?>" class="btn btn-ghost btn-sm mt-2 px-0" target="_blank" rel="noopener">
                                                <i class="bi bi-file-earmark-check me-1"></i><?= e(__('portfolio.certificate')) ?>
                                            </a>
                                        <?php endif; ?>
                                    </article>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="surface-card empty-state">
                            <div class="empty-icon"><i class="bi bi-easel2"></i></div>
                            <h3><?= e(__('portfolio.no_trainings')) ?></h3>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="portfolio-section" id="galeri">
                    <div class="portfolio-section-head">
                        <div>
                            <h2><?= e(__('portfolio.gallery')) ?></h2>
                            <p><?= e(__('portfolio.gallery_subtitle')) ?></p>
                        </div>
                    </div>
                    <?php if ($gallery): ?>
                        <div class="gallery-grid">
                            <?php foreach ($gallery as $item): ?>
                                <?php if (!empty($item['foto_dokumentasi']) && upload_exists($item['foto_dokumentasi'])): ?>
                                    <button type="button" class="gallery-item js-gallery-item" data-bs-toggle="modal" data-bs-target="#galleryModal" data-img="<?= e(upload_url($item['foto_dokumentasi'])) ?>" data-title="<?= e($item['nama_kegiatan']) ?>">
                                        <img src="<?= e(upload_url($item['foto_dokumentasi'])) ?>" alt="<?= e($item['nama_kegiatan']) ?>" loading="lazy">
                                        <span class="gallery-overlay"><?= e($item['nama_kegiatan']) ?></span>
                                    </button>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="surface-card empty-state">
                            <div class="empty-icon"><i class="bi bi-images"></i></div>
                            <h3><?= e(__('portfolio.no_gallery')) ?></h3>
                        </div>
                    <?php endif; ?>
                </section>

                <div class="text-center small text-secondary mt-4">
                    <i class="bi bi-patch-check-fill text-success me-1"></i><?= e(__('portfolio.based_on_verified')) ?> · <?= e(__('portfolio.generated_by')) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="galleryModal" tabindex="-1" aria-labelledby="galleryModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="galleryModalTitle" data-gallery-title><?= e(__('portfolio.gallery')) ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(__('common.close')) ?>"></button>
            </div>
            <div class="modal-body text-center">
                <img src="" alt="" class="img-fluid rounded-3" data-gallery-image>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
