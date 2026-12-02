<?php
/**
 * Pencatatan riwayat aktivitas.
 */

declare(strict_types=1);

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
}

function log_activity(
    string $action,
    string $entityType = '',
    ?int $entityId = null,
    string $description = '',
    ?int $actorId = null
): void {
    $actorId = $actorId ?? auth_id();

    try {
        $stmt = db()->prepare(
            'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $actorId,
            $action,
            $entityType !== '' ? $entityType : null,
            $entityId,
            $description,
            client_ip(),
        ]);
    } catch (Throwable $exception) {
        error_log('Activity log failed: ' . $exception->getMessage());
    }
}

function activity_action_label(string $action): string
{
    $key = 'activity.action.' . $action;
    $translated = __($key);
    return $translated !== $key ? $translated : ucfirst(str_replace('_', ' ', $action));
}

function activity_action_class(string $action): string
{
    return match ($action) {
        'create', 'register', 'verify'          => 'activity-success',
        'update', 'activate', 'read'            => 'activity-info',
        'delete', 'reject', 'deactivate'        => 'activity-danger',
        'login', 'logout', 'export', 'bookmark' => 'activity-primary',
        default                                 => 'activity-secondary',
    };
}

function activity_action_icon(string $action): string
{
    return match ($action) {
        'create'            => 'bi-plus-circle-fill',
        'update'            => 'bi-pencil-square',
        'delete'            => 'bi-trash3-fill',
        'verify'            => 'bi-patch-check-fill',
        'reject'            => 'bi-x-octagon-fill',
        'login'             => 'bi-box-arrow-in-right',
        'logout'            => 'bi-box-arrow-right',
        'register'          => 'bi-person-plus-fill',
        'export'            => 'bi-file-earmark-spreadsheet-fill',
        'bookmark'          => 'bi-bookmark-heart-fill',
        'unbookmark'        => 'bi-bookmark-dash-fill',
        'activate'          => 'bi-toggle-on',
        'deactivate'        => 'bi-toggle-off',
        'read_notifications'=> 'bi-bell-fill',
        default             => 'bi-dot',
    };
}
