<?php
/**
 * Top Machine — 404 Not Found Template.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

get_header();
?>
<main id="tm-main" class="tm-main tm-fallback-main" role="main">
    <div class="tm-container tm-container--narrow">
        <div class="tm-empty-box">
            <h1 class="tm-section-title"><?php esc_html_e('صفحه مورد نظر یافت نشد (۴۰۴)', 'top-machine'); ?></h1>
            <p class="tm-section-subtitle"><?php esc_html_e('نشانی واردشده ممکن است تغییر کرده باشد. برای مشاهده ماشین‌آلات و خدمات به صفحه اصلی بازگردید.', 'top-machine'); ?></p>
            <div class="tm-empty-box__actions">
                <a class="tm-btn tm-btn--primary" href="<?php echo esc_url(home_url('/')); ?>">
                    <?php esc_html_e('بازگشت به صفحه اصلی', 'top-machine'); ?>
                </a>
                <a class="tm-btn tm-btn--outline-navy" href="<?php echo esc_url(tm_build_tel_uri((string) tm_option('contact_phone', '09124197921'))); ?>">
                    <?php esc_html_e('تماس با کارشناسان', 'top-machine'); ?>
                </a>
            </div>
        </div>
    </div>
</main>
<?php
get_footer();
