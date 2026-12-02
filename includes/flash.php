<?php
$flashMessages = get_flashes();
$flashIcons = [
    'success' => 'bi-check-circle-fill',
    'danger'  => 'bi-x-octagon-fill',
    'warning' => 'bi-exclamation-triangle-fill',
    'info'    => 'bi-info-circle-fill',
];
?>
<?php if ($flashMessages): ?>
    <div class="flash-stack" aria-live="polite">
        <?php foreach ($flashMessages as $message): ?>
            <?php
            $type = in_array($message['type'], ['success', 'danger', 'warning', 'info'], true) ? $message['type'] : 'info';
            ?>
            <div class="alert alert-<?= e($type) ?> alert-dismissible fade show app-alert" role="alert">
                <i class="bi <?= e($flashIcons[$type]) ?> me-2"></i>
                <span><?= e($message['message']) ?></span>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= e(__('common.close')) ?>"></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
