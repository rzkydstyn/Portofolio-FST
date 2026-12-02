<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$q = query_param('q');
$prodi = query_param('prodi');
if ($prodi !== '' && !in_array($prodi, PROGRAM_STUDI, true)) {
    $prodi = '';
}

$page = pagination_page();
$perPage = 9;
$offset = ($page - 1) * $perPage;
[$students, $total] = get_ranking($q, $prodi, $perPage, $offset, false);

$pageTitle = __('directory.title');
$pageDescription = __('directory.subtitle');
$layout = 'public';
$activeMenu = 'explore';

include __DIR__ . '/../includes/header.php';
?>
<section class="portfolio-hero">
    <div class="container">
        <div class="portfolio-hero-top">
            <div>
                <span class="hero-eyebrow"><span class="dot"></span><?= e(__('home.eyebrow')) ?></span>
                <h1 class="mb-2"><?= e(__('directory.title')) ?></h1>
                <p class="mb-0" style="color:rgba(255,255,255,.63);max-width:660px;"><?= e(__('directory.subtitle')) ?></p>
            </div>
            <a href="<?= e(url('public/ranking.php')) ?>" class="btn btn-glass btn-sm align-self-start">
                <i class="bi bi-bar-chart-line-fill me-1"></i><?= e(__('nav.ranking')) ?>
            </a>
        </div>
    </div>
</section>

<div class="container portfolio-body">
    <form method="get" action="<?= e(url('public/portfolios.php')) ?>" class="surface-card filter-card">
        <div class="filter-form">
            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <label for="directorySearch" class="visually-hidden"><?= e(__('common.search')) ?></label>
                <input type="search" class="form-control" id="directorySearch" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('directory.search_placeholder')) ?>">
            </div>
            <label for="directoryProdi" class="visually-hidden"><?= e(__('common.prodi')) ?></label>
            <select class="form-select" id="directoryProdi" name="prodi">
                <option value=""><?= e(__('common.all_prodi')) ?></option>
                <?php foreach (PROGRAM_STUDI as $program): ?>
                    <option value="<?= e($program) ?>" <?= $prodi === $program ? 'selected' : '' ?>><?= e($program) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i><?= e(__('common.search')) ?></button>
            <?php if ($q !== '' || $prodi !== ''): ?>
                <a href="<?= e(url('public/portfolios.php')) ?>" class="btn btn-ghost"><?= e(__('common.reset')) ?></a>
            <?php endif; ?>
        </div>
        <div class="filter-meta">
            <strong><?= e(__('directory.result_count', ['count' => format_number($total)])) ?></strong>
            <?php if ($q !== ''): ?><span class="ms-1">· “<?= e($q) ?>”</span><?php endif; ?>
            <?php if ($prodi !== ''): ?><span class="ms-1">· <?= e($prodi) ?></span><?php endif; ?>
        </div>
    </form>

    <?php if ($students): ?>
        <div class="row g-3">
            <?php foreach ($students as $student): ?>
                <div class="col-md-6 col-xl-4">
                    <?php include __DIR__ . '/../includes/student_card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (($pagination = render_pagination($total, $perPage, $page, 'public/portfolios.php', ['q' => $q, 'prodi' => $prodi])) !== ''): ?>
            <div class="mt-4"><?= $pagination ?></div>
        <?php endif; ?>
    <?php else: ?>
        <div class="surface-card empty-state">
            <div class="empty-icon"><i class="bi bi-compass"></i></div>
            <h3><?= e(__('directory.empty')) ?></h3>
            <p><?= e(__('directory.empty_hint')) ?></p>
            <a href="<?= e(url('public/portfolios.php')) ?>" class="btn btn-soft-primary btn-sm"><?= e(__('common.reset')) ?></a>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
