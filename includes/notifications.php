<?php
/**
 * Notifikasi dalam aplikasi.
 */

declare(strict_types=1);

function create_notification(
    int $userId,
    string $type,
    string $title,
    string $message,
    ?string $link = null
): void {
    try {
        $stmt = db()->prepare(
            'INSERT INTO notifications (user_id, tipe, judul, pesan, link, is_read, created_at)
             VALUES (?, ?, ?, ?, ?, 0, NOW())'
        );
        $stmt->execute([$userId, $type, $title, $message, $link]);
    } catch (Throwable $exception) {
        error_log('Notification failed: ' . $exception->getMessage());
    }
}

function unread_notification_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function recent_notifications(int $userId, int $limit = 5): array
{
    $limit = max(1, min(20, $limit));
    $stmt = db()->prepare(
        'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . $limit
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function mark_notification_read(int $notificationId, int $userId): bool
{
    $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
    $stmt->execute([$notificationId, $userId]);
    return $stmt->rowCount() > 0;
}

function mark_all_notifications_read(int $userId): int
{
    $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return $stmt->rowCount();
}

function notification_icon(string $type): string
{
    return match ($type) {
        'success' => 'bi-patch-check-fill text-success',
        'danger'  => 'bi-x-octagon-fill text-danger',
        'warning' => 'bi-exclamation-triangle-fill text-warning',
        default   => 'bi-info-circle-fill text-primary',
    };
}
