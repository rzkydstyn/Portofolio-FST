<?php
/**
 * Footer global + script.
 */
$extraScripts = $extraScripts ?? '';
?>
<?php if ($layout === 'app'): ?>
            </div>
        </main>
        <footer class="app-footer">
            <span><?= e(__('footer.rights', ['year' => (string) date('Y')])) ?></span>
            <span class="d-none d-sm-inline"><?= e(APP_FACULTY) ?></span>
        </footer>
    </div>
</div>
<?php else: ?>
</main>
<footer class="public-footer">
    <div class="container">
        <div class="row g-4 py-5">
            <div class="col-lg-5">
                <a class="brand brand-light" href="<?= e(url()) ?>">
                    <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
                    <span class="brand-copy">
                        <span class="brand-title"><?= e(APP_NAME) ?></span>
                        <span class="brand-subtitle"><?= e(__('app.full_name')) ?></span>
                    </span>
                </a>
                <p class="text-white-50 mt-3 mb-3 footer-tagline"><?= e(__('footer.tagline')) ?></p>
                <p class="text-white-50 small mb-0"><i class="bi bi-building me-2"></i><?= e(APP_FACULTY) ?></p>
            </div>
            <div class="col-6 col-lg-2 offset-lg-1">
                <h2 class="footer-heading"><?= e(__('footer.quick_links')) ?></h2>
                <ul class="footer-links">
                    <li><a href="<?= e(url()) ?>"><?= e(__('nav.home')) ?></a></li>
                    <li><a href="<?= e(url('public/portfolios.php')) ?>"><?= e(__('footer.explore')) ?></a></li>
                    <li><a href="<?= e(url('public/ranking.php')) ?>"><?= e(__('footer.ranking')) ?></a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h2 class="footer-heading"><?= e(__('footer.account')) ?></h2>
                <ul class="footer-links">
                    <?php if (is_logged_in()): ?>
                        <li><a href="<?= e(url(dashboard_path())) ?>"><?= e(__('nav.dashboard')) ?></a></li>
                        <li><a href="<?= e(url()) ?>"><?= e(__('nav.home')) ?></a></li>
                    <?php else: ?>
                        <li><a href="<?= e(url('auth/login.php')) ?>"><?= e(__('footer.login')) ?></a></li>
                        <li><a href="<?= e(url('auth/register.php')) ?>"><?= e(__('footer.register')) ?></a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span><?= e(__('footer.rights', ['year' => (string) date('Y')])) ?></span>
            <span><?= e(__('footer.note')) ?></span>
        </div>
    </div>
</footer>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    window.PORTOFST = <?= json_encode([
        'baseUrl' => BASE_URL,
        'lang' => current_lang(),
        'copied' => __('common.copied'),
        'download' => __('portfolio.downloading'),
        'pdfError' => __('error.general_text'),
        'deleteTitle' => __('common.delete_confirm'),
        'deleteText' => __('common.delete_irreversible'),
        'deleteConfirm' => __('common.yes'),
        'cancel' => __('common.cancel'),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= e(asset_url('js/app.js')) ?>"></script>
<?= $extraScripts ?>
<?php clear_form_state(); ?>
</body>
</html>
