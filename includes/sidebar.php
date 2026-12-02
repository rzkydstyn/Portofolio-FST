<?php
/**
 * Sidebar role-aware. Dapat dipakai pada desktop dan offcanvas mobile.
 */

$isOffcanvas = !empty($offcanvasMode);
$sidebarUser = auth_user();
$nim = (string) ($sidebarUser['nim'] ?? '');
?>
<div class="sidebar-inner w-100 d-flex flex-column">
    <a class="sidebar-brand" href="<?= e(url(dashboard_path())) ?>">
        <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
        <span class="brand-copy">
            <span class="brand-title"><?= e(APP_NAME) ?></span>
            <span class="brand-subtitle"><?= e(__('app.full_name')) ?></span>
        </span>
    </a>

    <div class="sidebar-user">
        <?= avatar_html($sidebarUser['foto'] ?? null, (string) $sidebarUser['name'], 'avatar-md') ?>
        <div class="min-w-0">
            <div class="fw-semibold text-white text-truncate"><?= e($sidebarUser['name']) ?></div>
            <div class="sidebar-user-role">
                <?= is_admin() ? e(__('role.admin')) : e(__('role.mahasiswa')) ?>
                <?php if (is_mahasiswa() && $nim !== ''): ?>
                    <span class="sidebar-dot">·</span><?= e($nim) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="sidebar-scroll">
        <?php if (is_admin()): ?>
            <div class="sidebar-label"><?= e(__('menu.admin')) ?></div>
            <nav class="sidebar-nav" aria-label="<?= e(__('nav.main_menu')) ?>">
                <a class="sidebar-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('admin/index.php')) ?>">
                    <i class="bi bi-grid-1x2-fill"></i><span><?= e(__('nav.dashboard')) ?></span>
                </a>
                <a class="sidebar-link <?= $activeMenu === 'mahasiswa' ? 'active' : '' ?>" href="<?= e(url('admin/mahasiswa.php')) ?>">
                    <i class="bi bi-people-fill"></i><span><?= e(__('nav.students')) ?></span>
                </a>
                <a class="sidebar-link <?= $activeMenu === 'prestasi' ? 'active' : '' ?>" href="<?= e(url('admin/prestasi.php')) ?>">
                    <i class="bi bi-trophy-fill"></i><span><?= e(__('nav.achievements')) ?></span>
                </a>
                <a class="sidebar-link <?= $activeMenu === 'verifikasi' ? 'active' : '' ?>" href="<?= e(url('admin/verifikasi.php')) ?>">
                    <i class="bi bi-patch-check-fill"></i><span><?= e(__('nav.verification')) ?></span>
                    <?php if ($pendingCount > 0): ?><span class="sidebar-badge"><?= (int) $pendingCount ?></span><?php endif; ?>
                </a>
                <a class="sidebar-link <?= $activeMenu === 'ranking' ? 'active' : '' ?>" href="<?= e(url('admin/ranking.php')) ?>">
                    <i class="bi bi-bar-chart-line-fill"></i><span><?= e(__('nav.ranking')) ?></span>
                </a>
                <a class="sidebar-link <?= $activeMenu === 'laporan' ? 'active' : '' ?>" href="<?= e(url('admin/laporan.php')) ?>">
                    <i class="bi bi-file-earmark-text-fill"></i><span><?= e(__('nav.reports')) ?></span>
                </a>
                <a class="sidebar-link <?= $activeMenu === 'aktivitas' ? 'active' : '' ?>" href="<?= e(url('admin/aktivitas.php')) ?>">
                    <i class="bi bi-clock-history"></i><span><?= e(__('nav.activity')) ?></span>
                </a>
            </nav>
        <?php else: ?>
            <div class="sidebar-label"><?= e(__('menu.student')) ?></div>
            <nav class="sidebar-nav" aria-label="<?= e(__('nav.main_menu')) ?>">
                <a class="sidebar-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('mahasiswa/index.php')) ?>">
                    <i class="bi bi-grid-1x2-fill"></i><span><?= e(__('nav.dashboard')) ?></span>
                </a>
                <a class="sidebar-link <?= $activeMenu === 'profil' ? 'active' : '' ?>" href="<?= e(url('mahasiswa/profil.php')) ?>">
                    <i class="bi bi-person-fill"></i><span><?= e(__('nav.profile')) ?></span>
                </a>
                <a class="sidebar-link <?= $activeMenu === 'prestasi' ? 'active' : '' ?>" href="<?= e(url('mahasiswa/prestasi.php')) ?>">
                    <i class="bi bi-trophy-fill"></i><span><?= e(__('nav.achievements')) ?></span>
                </a>
                <a class="sidebar-link <?= $activeMenu === 'organisasi' ? 'active' : '' ?>" href="<?= e(url('mahasiswa/organisasi.php')) ?>">
                    <i class="bi bi-people-fill"></i><span><?= e(__('nav.organizations')) ?></span>
                </a>
                <a class="sidebar-link <?= $activeMenu === 'pelatihan' ? 'active' : '' ?>" href="<?= e(url('mahasiswa/pelatihan.php')) ?>">
                    <i class="bi bi-easel2-fill"></i><span><?= e(__('nav.trainings')) ?></span>
                </a>
                <a class="sidebar-link <?= $activeMenu === 'notifikasi' ? 'active' : '' ?>" href="<?= e(url('mahasiswa/notifikasi.php')) ?>">
                    <i class="bi bi-bell-fill"></i><span><?= e(__('nav.notifications')) ?></span>
                    <?php if ($unreadCount > 0): ?><span class="sidebar-badge"><?= $unreadCount > 99 ? '99+' : (int) $unreadCount ?></span><?php endif; ?>
                </a>
                <a class="sidebar-link <?= $activeMenu === 'bookmark' ? 'active' : '' ?>" href="<?= e(url('mahasiswa/bookmark.php')) ?>">
                    <i class="bi bi-bookmark-heart-fill"></i><span><?= e(__('nav.bookmarks')) ?></span>
                </a>
            </nav>
        <?php endif; ?>

        <div class="sidebar-label mt-3"><?= e(__('menu.public')) ?></div>
        <nav class="sidebar-nav" aria-label="<?= e(__('menu.public')) ?>">
            <a class="sidebar-link <?= $activeMenu === 'home' ? 'active' : '' ?>" href="<?= e(url()) ?>">
                <i class="bi bi-house-door-fill"></i><span><?= e(__('nav.home')) ?></span>
            </a>
            <a class="sidebar-link <?= $activeMenu === 'explore' ? 'active' : '' ?>" href="<?= e(url('public/portfolios.php')) ?>">
                <i class="bi bi-compass-fill"></i><span><?= e(__('nav.explore')) ?></span>
            </a>
            <?php if (is_mahasiswa()): ?>
                <a class="sidebar-link" href="<?= e(public_portfolio_url($nim)) ?>">
                    <i class="bi bi-globe2"></i><span><?= e(__('nav.my_portfolio')) ?></span>
                </a>
            <?php endif; ?>
        </nav>
    </div>

    <div class="sidebar-foot">
        <div class="small text-white-50"><?= e(APP_FACULTY) ?></div>
        <div class="small text-white-50">PortoFST v<?= e(APP_VERSION) ?></div>
    </div>
</div>
