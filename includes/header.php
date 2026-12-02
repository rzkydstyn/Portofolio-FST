<?php
/**
 * Header global. Variabel opsional sebelum include:
 * $pageTitle, $pageDescription, $layout ('app'|'public'), $activeMenu, $extraHead, $extraScripts, $bodyClass, $noIndex
 */

if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

$currentUser = auth_user();
$layout = $layout ?? (is_logged_in() ? 'app' : 'public');
if (!is_logged_in()) {
    $layout = 'public';
}

$pageTitle = $pageTitle ?? __('common.dashboard');
$pageDescription = $pageDescription ?? __('app.tagline');
$activeMenu = $activeMenu ?? '';
$bodyClass = trim(($bodyClass ?? '') . ($layout === 'app' ? ' app-body' : ' public-body'));
$extraHead = $extraHead ?? '';
$noIndex = $noIndex ?? false;

$unreadCount = 0;
$recentNotifs = [];
if (is_mahasiswa()) {
    $userId = (int) $currentUser['id'];
    $unreadCount = unread_notification_count($userId);
    $recentNotifs = recent_notifications($userId, 4);
}

$pendingCount = 0;
if (is_admin()) {
    $pendingCount = (int) db()->query("SELECT COUNT(*) FROM prestasi WHERE status = 'Menunggu Verifikasi'")->fetchColumn();
}

$langNext = rawurlencode(current_relative_url());
$fullTitle = $pageTitle !== '' ? $pageTitle . ' · ' . APP_NAME : APP_NAME;
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e(excerpt($pageDescription, 180)) ?>">
    <?php if ($noIndex): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset_url('css/style.css')) ?>" rel="stylesheet">
    <?= $extraHead ?>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main-content"><?= e(__('common.skip_to_content')) ?></a>

<?php if ($layout === 'app'): ?>
<div class="app-shell">
    <aside class="app-sidebar d-none d-lg-flex">
        <?php include __DIR__ . '/sidebar.php'; ?>
    </aside>

    <div class="offcanvas offcanvas-start sidebar-offcanvas" tabindex="-1" id="appSidebar" aria-labelledby="appSidebarLabel">
        <div class="offcanvas-header d-lg-none">
            <span class="visually-hidden" id="appSidebarLabel"><?= e(__('nav.main_menu')) ?></span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="<?= e(__('common.close')) ?>"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column">
            <?php $offcanvasMode = true; include __DIR__ . '/sidebar.php'; ?>
        </div>
    </div>

    <div class="app-main">
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <button class="btn icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="<?= e(__('nav.main_menu')) ?>">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div class="min-w-0">
                    <div class="topbar-eyebrow">
                        <?= is_admin() ? e(__('menu.admin')) : e(__('menu.student')) ?>
                    </div>
                    <div class="topbar-title text-truncate"><?= e($pageTitle) ?></div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-1 gap-sm-2">
                <div class="dropdown">
                    <button class="btn icon-btn d-inline-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= e(__('nav.language')) ?>">
                        <i class="bi bi-translate"></i>
                        <span class="fw-bold small text-uppercase"><?= e(current_lang()) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <?php foreach (AVAILABLE_LANGS as $code => $label): ?>
                            <li>
                                <a class="dropdown-item d-flex justify-content-between align-items-center <?= current_lang() === $code ? 'active' : '' ?>" href="<?= e(url('actions/set_lang.php?lang=' . $code . '&next=' . $langNext)) ?>">
                                    <?= e($label) ?>
                                    <?php if (current_lang() === $code): ?><i class="bi bi-check2"></i><?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <?php if (is_mahasiswa()): ?>
                    <div class="dropdown">
                        <button class="btn icon-btn position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= e(__('common.notifications')) ?>">
                            <i class="bi bi-bell"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="notif-badge"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end notification-dropdown shadow-sm">
                            <div class="dropdown-header d-flex justify-content-between align-items-center">
                                <strong><?= e(__('notif.dropdown_title')) ?></strong>
                                <span class="badge badge-soft-primary"><?= (int) $unreadCount ?></span>
                            </div>
                            <?php if ($recentNotifs): ?>
                                <?php foreach ($recentNotifs as $notif): ?>
                                    <a class="notification-row <?= (int) $notif['is_read'] === 0 ? 'is-unread' : '' ?>" href="<?= e(url('mahasiswa/notifikasi.php')) ?>">
                                        <span class="notification-icon"><i class="bi <?= e(notification_icon((string) $notif['tipe'])) ?>"></i></span>
                                        <span class="min-w-0">
                                            <span class="d-block fw-semibold text-truncate"><?= e($notif['judul']) ?></span>
                                            <span class="d-block small text-secondary text-truncate"><?= e(excerpt($notif['pesan'], 55)) ?></span>
                                            <span class="d-block small text-secondary mt-1"><?= e(format_datetime($notif['created_at'])) ?></span>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="px-3 py-4 text-center small text-secondary"><?= e(__('dashboard.no_notifications')) ?></div>
                            <?php endif; ?>
                            <a class="dropdown-item text-center fw-semibold border-top py-2" href="<?= e(url('mahasiswa/notifikasi.php')) ?>"><?= e(__('notif.view_all')) ?></a>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="dropdown">
                    <button class="btn user-menu-btn d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?= avatar_html($currentUser['foto'] ?? null, (string) $currentUser['name'], 'avatar-sm') ?>
                        <span class="d-none d-md-block text-start">
                            <span class="d-block fw-semibold lh-sm small text-truncate" style="max-width: 150px;"><?= e($currentUser['name']) ?></span>
                            <span class="d-block text-secondary" style="font-size:.72rem;"><?= e(role_label((string) $currentUser['role'])) ?></span>
                        </span>
                        <i class="bi bi-chevron-down small text-secondary d-none d-md-block"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="px-3 py-2 d-md-none">
                            <div class="fw-semibold"><?= e($currentUser['name']) ?></div>
                            <div class="small text-secondary"><?= e(role_label((string) $currentUser['role'])) ?></div>
                        </li>
                        <li><a class="dropdown-item" href="<?= e(url(dashboard_path())) ?>"><i class="bi bi-grid me-2"></i><?= e(__('nav.dashboard')) ?></a></li>
                        <?php if (is_mahasiswa()): ?>
                            <li><a class="dropdown-item" href="<?= e(url('mahasiswa/profil.php')) ?>"><i class="bi bi-person me-2"></i><?= e(__('nav.profile')) ?></a></li>
                            <li><a class="dropdown-item" href="<?= e(public_portfolio_url((string) ($currentUser['nim'] ?? ''))) ?>"><i class="bi bi-globe2 me-2"></i><?= e(__('nav.my_portfolio')) ?></a></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item" href="<?= e(url()) ?>"><i class="bi bi-house me-2"></i><?= e(__('nav.home')) ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="<?= e(url('actions/logout.php')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i><?= e(__('nav.logout')) ?></button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="app-content" id="main-content">
            <div class="container-fluid app-container">
                <?php include __DIR__ . '/flash.php'; ?>
<?php else: ?>
<nav class="navbar navbar-expand-lg public-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand brand" href="<?= e(url()) ?>">
            <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
            <span class="brand-copy">
                <span class="brand-title"><?= e(APP_NAME) ?></span>
                <span class="brand-subtitle"><?= e(__('home.eyebrow')) ?></span>
            </span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavbar" aria-controls="publicNavbar" aria-expanded="false" aria-label="<?= e(__('nav.main_menu')) ?>">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="publicNavbar">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link <?= $activeMenu === 'home' ? 'active' : '' ?>" href="<?= e(url()) ?>"><?= e(__('nav.home')) ?></a></li>
                <li class="nav-item"><a class="nav-link <?= $activeMenu === 'explore' ? 'active' : '' ?>" href="<?= e(url('public/portfolios.php')) ?>"><?= e(__('nav.explore')) ?></a></li>
                <li class="nav-item"><a class="nav-link <?= $activeMenu === 'ranking' ? 'active' : '' ?>" href="<?= e(url('public/ranking.php')) ?>"><?= e(__('nav.ranking')) ?></a></li>
            </ul>
            <div class="d-flex align-items-center gap-2 gap-lg-3 flex-wrap py-2 py-lg-0">
                <div class="dropdown">
                    <button class="btn btn-ghost btn-sm d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-translate"></i>
                        <span class="fw-semibold text-uppercase"><?= e(current_lang()) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <?php foreach (AVAILABLE_LANGS as $code => $label): ?>
                            <li>
                                <a class="dropdown-item d-flex justify-content-between align-items-center <?= current_lang() === $code ? 'active' : '' ?>" href="<?= e(url('actions/set_lang.php?lang=' . $code . '&next=' . $langNext)) ?>">
                                    <?= e($label) ?>
                                    <?php if (current_lang() === $code): ?><i class="bi bi-check2"></i><?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <?php if (is_logged_in()): ?>
                    <?php if (is_mahasiswa()): ?>
                        <div class="dropdown">
                            <button class="btn btn-ghost btn-sm position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= e(__('common.notifications')) ?>">
                                <i class="bi bi-bell"></i>
                                <?php if ($unreadCount > 0): ?><span class="notif-badge"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span><?php endif; ?>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end notification-dropdown shadow-sm">
                                <div class="dropdown-header d-flex justify-content-between align-items-center">
                                    <strong><?= e(__('notif.dropdown_title')) ?></strong>
                                    <span class="badge badge-soft-primary"><?= (int) $unreadCount ?></span>
                                </div>
                                <?php if ($recentNotifs): ?>
                                    <?php foreach ($recentNotifs as $notif): ?>
                                        <a class="notification-row <?= (int) $notif['is_read'] === 0 ? 'is-unread' : '' ?>" href="<?= e(url('mahasiswa/notifikasi.php')) ?>">
                                            <span class="notification-icon"><i class="bi <?= e(notification_icon((string) $notif['tipe'])) ?>"></i></span>
                                            <span class="min-w-0">
                                                <span class="d-block fw-semibold text-truncate"><?= e($notif['judul']) ?></span>
                                                <span class="d-block small text-secondary"><?= e(format_datetime($notif['created_at'])) ?></span>
                                            </span>
                                        </a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="px-3 py-4 text-center small text-secondary"><?= e(__('dashboard.no_notifications')) ?></div>
                                <?php endif; ?>
                                <a class="dropdown-item text-center fw-semibold border-top py-2" href="<?= e(url('mahasiswa/notifikasi.php')) ?>"><?= e(__('notif.view_all')) ?></a>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="dropdown">
                        <button class="btn user-menu-btn d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <?= avatar_html($currentUser['foto'] ?? null, (string) $currentUser['name'], 'avatar-sm') ?>
                            <span class="d-none d-lg-block text-start">
                                <span class="d-block fw-semibold lh-sm small"><?= e(excerpt($currentUser['name'], 22)) ?></span>
                                <span class="d-block text-secondary" style="font-size:.72rem;"><?= e(role_label((string) $currentUser['role'])) ?></span>
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="<?= e(url(dashboard_path())) ?>"><i class="bi bi-grid me-2"></i><?= e(__('nav.dashboard')) ?></a></li>
                            <?php if (is_mahasiswa()): ?>
                                <li><a class="dropdown-item" href="<?= e(url('mahasiswa/profil.php')) ?>"><i class="bi bi-person me-2"></i><?= e(__('nav.profile')) ?></a></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="<?= e(url()) ?>"><i class="bi bi-house me-2"></i><?= e(__('nav.home')) ?></a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="post" action="<?= e(url('actions/logout.php')) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i><?= e(__('nav.logout')) ?></button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a class="btn btn-ghost btn-sm" href="<?= e(url('auth/login.php')) ?>"><?= e(__('nav.login')) ?></a>
                    <a class="btn btn-primary btn-sm btn-pill px-3" href="<?= e(url('auth/register.php')) ?>"><?= e(__('nav.register')) ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main class="public-main" id="main-content">
    <div class="container">
        <?php include __DIR__ . '/flash.php'; ?>
    </div>
<?php endif; ?>
