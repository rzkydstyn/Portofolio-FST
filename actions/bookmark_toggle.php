<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();
require_csrf();

if (!is_post()) {
    redirect('public/portfolios.php');
}

$userId = (int) auth_id();
$portfolioUserId = (int) input('portfolio_user_id');
$back = input('back');

if ($portfolioUserId === 0) {
    flash('danger', __('portfolio.not_found'));
    redirect_to_path($back, 'public/portfolios.php');
}

if ($portfolioUserId === $userId) {
    flash('warning', __('bookmark.own'));
    redirect_to_path($back, 'public/portfolios.php');
}

$stmt = db()->prepare(
    "SELECT u.id, u.name, mp.nim
     FROM users u JOIN mahasiswa_profiles mp ON mp.user_id = u.id
     WHERE u.id = ? AND u.role = 'mahasiswa' AND u.is_active = 1 LIMIT 1"
);
$stmt->execute([$portfolioUserId]);
$target = $stmt->fetch();

if (!$target) {
    flash('danger', __('portfolio.not_found'));
    redirect_to_path($back, 'public/portfolios.php');
}

$stmt = db()->prepare('SELECT id FROM bookmarks WHERE user_id = ? AND portfolio_user_id = ? LIMIT 1');
$stmt->execute([$userId, $portfolioUserId]);
$bookmarkId = $stmt->fetchColumn();

try {
    if ($bookmarkId) {
        $stmt = db()->prepare('DELETE FROM bookmarks WHERE id = ? AND user_id = ?');
        $stmt->execute([(int) $bookmarkId, $userId]);
        log_activity('unbookmark', 'bookmark', (int) $bookmarkId, 'Menghapus portofolio ' . $target['name'] . ' dari bookmark.');
        flash('success', __('bookmark.removed'));
    } else {
        $stmt = db()->prepare('INSERT INTO bookmarks (user_id, portfolio_user_id, created_at) VALUES (?, ?, NOW())');
        $stmt->execute([$userId, $portfolioUserId]);
        $newId = (int) db()->lastInsertId();
        log_activity('bookmark', 'bookmark', $newId, 'Menyimpan portofolio ' . $target['name'] . ' ke bookmark.');
        flash('success', __('bookmark.added'));
    }
} catch (Throwable $exception) {
    error_log('Bookmark toggle failed: ' . $exception->getMessage());
    flash('danger', __('validation.save_failed'));
}

redirect_to_path($back, 'public/portfolios.php');
