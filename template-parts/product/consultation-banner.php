<?php
/**
 * Single Product — Section G: Engineering Consultation Banner.
 *
 * Reuses Top Machine's .tm-cta-banner visual aesthetic in a compact industrial
 * contextual block that opens the existing global #tm-inquiry-modal prefilled
 * with the active product name and SKU.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$args        = is_array($args ?? null) ? $args : [];
$subject     = trim((string) ($args['subject'] ?? ''));
$phone       = trim((string) tm_option('contact_phone', '09124197921'));
$hours       = trim((string) tm_option('contact_hours', 'همه‌روزه از ساعت ۸ صبح تا ۶ غروب'));
$whatsappUrl = trim((string) tm_option('whatsapp_url', ''));
$hasDirect   = $phone !== '';
?>
<section class="tm-product-consult-section" aria-labelledby="tm-product-consult-heading">
    <div class="tm-cta-banner tm-product-consult-banner<?php echo $hasDirect ? '' : ' tm-cta-banner--single'; ?>">
        <div class="tm-cta-banner__content">
            <h2 id="tm-product-consult-heading" class="tm-cta-banner__title">
                <?php esc_html_e('نیاز به سفارشی‌سازی این دستگاه برای خط تولید خود دارید؟', 'top-machine'); ?>
            </h2>
            <p class="tm-cta-banner__desc">
                <?php esc_html_e('مهندسان تاپ ماشین آماده بررسی مشخصات محصول، ظرفیت تولید و شرایط سالن شما جهت ارائه راهکار اختصاصی بسته‌بندی هستند.', 'top-machine'); ?>
            </p>
            <div class="tm-cta-banner__actions">
                <button
                    type="button"
                    class="tm-btn tm-btn--primary tm-btn--lg"
                    data-tm-open-inquiry="consultation"
                    data-tm-inquiry-subject="<?php echo esc_attr($subject); ?>"
                    data-tm-product-base-subject="<?php echo esc_attr($subject); ?>"
                >
                    <?php echo tm_icon('consult', 18); ?>
                    <span><?php esc_html_e('درخواست مشاوره تخصصی', 'top-machine'); ?></span>
                </button>

                <?php if ($whatsappUrl !== '') : ?>
                    <a
                        class="tm-btn tm-btn--outline-light tm-btn--lg"
                        href="<?php echo esc_url($whatsappUrl); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <?php echo tm_icon('whatsapp', 18); ?>
                        <span><?php esc_html_e('ارتباط در واتساپ', 'top-machine'); ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($hasDirect) : ?>
            <div class="tm-cta-banner__direct">
                <span class="tm-cta-banner__direct-label"><?php esc_html_e('تماس مستقیم با بخش فنی و فروش', 'top-machine'); ?></span>
                <a class="tm-cta-banner__phone tm-latin-num" dir="ltr" href="<?php echo esc_url(tm_build_tel_uri($phone)); ?>">
                    <?php echo esc_html($phone); ?>
                </a>
                <?php if ($hours !== '') : ?>
                    <span class="tm-cta-banner__hours"><?php echo esc_html($hours); ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
