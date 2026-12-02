<?php
/**
 * Kartu portofolio mahasiswa. Variabel: $student (hasil get_ranking).
 */

$isOwnCard = is_mahasiswa() && (int) auth_id() === (int) $student['id'];
$isSaved = false;
if (is_mahasiswa() && !$isOwnCard) {
    $isSaved = is_bookmarked((int) auth_id(), (int) $student['id']);
}
$backUrl = current_relative_url();
?>
<article class="portfolio-card d-flex flex-column">
    <div class="portfolio-card-top">
        <?= avatar_html($student['foto'] ?? null, (string) $student['name'], 'avatar-lg') ?>
        <div class="min-w-0">
            <h3 class="text-truncate"><a href="<?= e(public_portfolio_url((string) $student['nim'])) ?>" class="text-dark"><?= e($student['name']) ?></a></h3>
            <p class="portfolio-meta"><i class="bi bi-mortarboard me-1"></i><?= e($student['program_studi']) ?></p>
            <p class="portfolio-meta mt-1"><i class="bi bi-hash"></i><?= e($student['nim']) ?></p>
        </div>
    </div>
    <div class="portfolio-card-body d-flex flex-column flex-grow-1">
        <p class="text-secondary fs-7 mb-0 line-clamp-2"><?= e($student['bio'] ?: __('portfolio.about_empty')) ?></p>
        <div class="portfolio-stat-row">
            <div class="portfolio-stat">
                <strong><?= (int) $student['verified_count'] ?></strong>
                <span><?= e(__('portfolio.stats_verified')) ?></span>
            </div>
            <div class="portfolio-stat">
                <strong><?= $student['latest_achievement'] ? e((string) year_from_date($student['latest_achievement'])) : '—' ?></strong>
                <span><?= e(__('common.year')) ?></span>
            </div>
            <div class="portfolio-stat">
                <strong><?= e(date('Y', strtotime((string) $student['joined_at']))) ?></strong>
                <span><?= e(__('students.joined')) ?></span>
            </div>
        </div>
        <div class="portfolio-card-foot mt-auto">
            <a href="<?= e(public_portfolio_url((string) $student['nim'])) ?>" class="btn btn-soft-primary btn-sm">
                <?= e(__('common.view_detail')) ?> <i class="bi bi-arrow-right ms-1"></i>
            </a>
            <?php if (is_mahasiswa() && !$isOwnCard): ?>
                <form method="post" action="<?= e(url('actions/bookmark_toggle.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="portfolio_user_id" value="<?= (int) $student['id'] ?>">
                    <input type="hidden" name="back" value="<?= e($backUrl) ?>">
                    <button type="submit" class="btn btn-sm <?= $isSaved ? 'btn-primary' : 'btn-ghost' ?>" title="<?= e($isSaved ? __('bookmark.saved') : __('bookmark.toggle')) ?>">
                        <i class="bi <?= $isSaved ? 'bi-bookmark-heart-fill' : 'bi-bookmark-heart' ?>"></i>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</article>
