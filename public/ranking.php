<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$q = query_param('q');
$prodi = query_param('prodi');
if ($prodi !== '' && !in_array($prodi, PROGRAM_STUDI, true)) {
    $prodi = '';
}

$page = pagination_page();
$perPage = 10;
$offset = ($page - 1) * $perPage;
[$students, $total] = get_ranking($q, $prodi, $perPage, $offset, true);
$topStudents = ($page === 1 && $q === '' && $prodi === '') ? array_slice($students, 0, 3) : [];

$pageTitle = __('ranking.public_title');
$pageDescription = __('ranking.public_subtitle');
$layout = 'public';
$activeMenu = 'ranking';

include __DIR__ . '/../includes/header.php';
?>
<section class="portfolio-hero">
    <div class="container">
        <div class="portfolio-hero-top">
            <div>
                <span class="hero-eyebrow"><span class="dot"></span><?= e(__('nav.ranking')) ?></span>
                <h1 class="mb-2"><?= e(__('ranking.public_title')) ?></h1>
                <p class="mb-0" style="color:rgba(255,255,255,.63);max-width:660px;"><?= e(__('ranking.public_subtitle')) ?></p>
            </div>
            <a href="<?= e(url('public/portfolios.php')) ?>" class="btn btn-glass btn-sm align-self-start">
                <i class="bi bi-compass me-1"></i><?= e(__('nav.explore')) ?>
            </a>
        </div>
    </div>
</section>

<div class="container portfolio-body">
    <?php if ($topStudents): ?>
        <div class="row g-3 mb-4">
            <?php foreach ($topStudents as $index => $top): ?>
                <div class="col-md-4">
                    <div class="surface-card h-100 p-3 d-flex align-items-center gap-3">
                        <span class="rank-position rank-<?= $index + 1 ?>"><?= $index + 1 ?></span>
                        <?= avatar_html($top['foto'] ?? null, (string) $top['name'], 'avatar-md') ?>
                        <div class="min-w-0 flex-grow-1">
                            <a class="fw-bold text-dark d-block text-truncate" href="<?= e(public_portfolio_url((string) $top['nim'])) ?>"><?= e($top['name']) ?></a>
                            <span class="d-block small text-secondary text-truncate"><?= e($top['program_studi']) ?> · <?= e($top['nim']) ?></span>
                            <span class="badge badge-soft-success rounded-pill mt-1"><?= e(__('home.verified_count', ['count' => (int) $top['verified_count']])) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="get" action="<?= e(url('public/ranking.php')) ?>" class="surface-card filter-card">
        <div class="filter-form">
            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <label for="rankingSearch" class="visually-hidden"><?= e(__('common.search')) ?></label>
                <input type="search" class="form-control" id="rankingSearch" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('directory.search_placeholder')) ?>">
            </div>
            <label for="rankingProdi" class="visually-hidden"><?= e(__('common.prodi')) ?></label>
            <select class="form-select" id="rankingProdi" name="prodi">
                <option value=""><?= e(__('common.all_prodi')) ?></option>
                <?php foreach (PROGRAM_STUDI as $program): ?>
                    <option value="<?= e($program) ?>" <?= $prodi === $program ? 'selected' : '' ?>><?= e($program) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i><?= e(__('common.filter')) ?></button>
            <?php if ($q !== '' || $prodi !== ''): ?>
                <a href="<?= e(url('public/ranking.php')) ?>" class="btn btn-ghost"><?= e(__('common.reset')) ?></a>
            <?php endif; ?>
        </div>
        <div class="filter-meta"><strong><?= e(__('directory.result_count', ['count' => format_number($total)])) ?></strong> · <?= e(__('ranking.note')) ?></div>
    </form>

    <div class="surface-card table-card">
        <div class="surface-head">
            <div>
                <h2><?= e(__('ranking.title')) ?></h2>
                <p><?= e(__('ranking.subtitle')) ?></p>
            </div>
            <span class="badge badge-soft-primary rounded-pill"><?= e(__('ranking.verified')) ?></span>
        </div>
        <?php if ($students): ?>
            <div class="table-responsive">
                <table class="table table-modern">
                    <thead>
                        <tr>
                            <th style="width:80px;"><?= e(__('ranking.position')) ?></th>
                            <th><?= e(__('ranking.student')) ?></th>
                            <th><?= e(__('ranking.prodi')) ?></th>
                            <th class="text-center"><?= e(__('ranking.verified')) ?></th>
                            <th><?= e(__('ranking.latest')) ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $index => $row): ?>
                            <?php $position = $offset + $index + 1; ?>
                            <tr>
                                <td><span class="rank-position <?= $position <= 3 ? 'rank-' . $position : '' ?>"><?= $position ?></span></td>
                                <td>
                                    <div class="table-person">
                                        <?= avatar_html($row['foto'] ?? null, (string) $row['name'], 'avatar-sm') ?>
                                        <div class="min-w-0">
                                            <a class="name d-block text-truncate" href="<?= e(public_portfolio_url((string) $row['nim'])) ?>"><?= e($row['name']) ?></a>
                                            <span class="meta"><?= e($row['nim']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="small"><?= e($row['program_studi']) ?></span></td>
                                <td class="text-center"><span class="rank-points"><?= (int) $row['verified_count'] ?></span></td>
                                <td><span class="small text-secondary"><?= $row['latest_achievement'] ? e(format_short_date((string) $row['latest_achievement'])) : '—' ?></span></td>
                                <td class="text-end">
                                    <a href="<?= e(public_portfolio_url((string) $row['nim'])) ?>" class="btn btn-soft-primary btn-sm"><?= e(__('ranking.view_profile')) ?></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="table-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="table-foot-info"><?= e(__('common.showing', ['from' => $offset + 1, 'to' => min($offset + $perPage, $total), 'total' => format_number($total)])) ?></span>
                <?= render_pagination($total, $perPage, $page, 'public/ranking.php', ['q' => $q, 'prodi' => $prodi]) ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-trophy"></i></div>
                <h3><?= e(__('ranking.empty')) ?></h3>
                <p><?= e(__('ranking.empty_hint')) ?></p>
                <a href="<?= e(url('public/portfolios.php')) ?>" class="btn btn-soft-primary btn-sm"><?= e(__('common.view_all')) ?></a>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
