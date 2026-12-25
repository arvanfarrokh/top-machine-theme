<?php
/**
 * Homepage Section 11 — Final Call to Action (Distinctive Orange × Deep Navy Conversion Block).
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$heading        = (string) tm_option('cta_heading', 'برای تجهیز و بهینه‌سازی خط تولید خود آماده‌اید؟');
$description    = (string) tm_option('cta_description', 'برای دریافت مشاوره تخصصی و انتخاب مناسب‌ترین ماشین‌آلات بسته‌بندی، با کارشناسان تاپ ماشین در ارتباط باشید.');
$primaryLabel   = (string) tm_option('cta_primary_label', 'تماس با کارشناسان');
$secondaryLabel = (string) tm_option('cta_secondary_label', 'مشاهده محصولات');
$phone          = (string) tm_option('contact_phone', '09124197921');
$telUri         = tm_build_tel_uri($phone);
$hours          = (string) tm_option('contact_hours', 'همه‌روزه از ساعت ۸ صبح تا ۶ غروب');
$whatsappUrl    = trim((string) tm_option('whatsapp_url', ''));
$productsUrl    = tm_get_products_url();
?>
<section id="tm-cta" class="tm-section tm-section--cta" aria-labelledby="tm-cta-heading">
    <div class="tm-container">
        <div class="tm-cta-banner">
            <div class="tm-cta-banner__content">
                <h2 id="tm-cta-heading" class="tm-cta-banner__title"><?php echo esc_html($heading); ?></h2>
                <?php if ($description !== '') : ?>
                    <p class="tm-cta-banner__desc"><?php echo esc_html($description); ?></p>
                <?php endif; ?>

                <div class="tm-cta-banner__actions">
                    <a class="tm-btn tm-btn--primary tm-btn--lg" href="<?php echo esc_url($telUri); ?>">
                        <?php echo tm_icon('phone', 18); ?>
                        <span><?php echo esc_html($primaryLabel); ?></span>
                    </a>

                    <button
                        type="button"
                        class="tm-btn tm-btn--light tm-btn--lg"
                        data-tm-open-inquiry="consultation"
                        data-tm-inquiry-subject=""
                    >
                        <?php esc_html_e('ثبت درخواست مشاوره', 'top-machine'); ?>
                    </button>

                    <a class="tm-btn tm-btn--outline-light tm-btn--lg" href="<?php echo esc_url($productsUrl); ?>">
                        <span><?php echo esc_html($secondaryLabel); ?></span>
                        <?php echo tm_icon('arrow-left', 17); ?>
                    </a>

                    <?php if ($whatsappUrl !== '') : ?>
                        <a class="tm-btn tm-btn--outline-light tm-btn--lg" href="<?php echo esc_url($whatsappUrl); ?>" target="_blank" rel="noopener noreferrer">
                            <?php echo tm_icon('whatsapp', 18); ?>
                            <span><?php esc_html_e('پیام در واتساپ', 'top-machine'); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tm-cta-banner__direct">
                <span class="tm-cta-banner__direct-label"><?php esc_html_e('شماره تماس مستقیم کارشناسان', 'top-machine'); ?></span>
                <a class="tm-cta-banner__phone tm-latin-num" dir="ltr" href="<?php echo esc_url($telUri); ?>">
                    <?php echo esc_html($phone); ?>
                </a>
                <?php if ($hours !== '') : ?>
                    <span class="tm-cta-banner__hours"><?php echo esc_html($hours); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
