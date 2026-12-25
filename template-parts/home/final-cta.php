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

use TopMachine\Homepage\HomepageRepository;

$cta               = HomepageRepository::getFinalCtaData();
$heading           = trim((string) ($cta['heading'] ?? 'برای تجهیز و بهینه‌سازی خط تولید خود آماده‌اید؟'));
$description       = trim((string) ($cta['description'] ?? ''));
$primaryLabel      = trim((string) ($cta['primary_label'] ?? ''));
$primaryUrl        = trim((string) ($cta['primary_url'] ?? ''));
$showConsultation  = ! empty($cta['show_consultation_btn']);
$consultationLabel = trim((string) ($cta['consultation_label'] ?? __('ثبت درخواست مشاوره', 'top-machine')));
$secondaryLabel    = trim((string) ($cta['secondary_label'] ?? ''));
$secondaryUrl      = trim((string) ($cta['secondary_url'] ?? ''));
$showWhatsapp      = ! empty($cta['show_whatsapp']);
$showDirectContact = ! empty($cta['show_direct_contact']);

$phone       = trim((string) tm_option('contact_phone', '09124197921'));
$telUri      = tm_build_tel_uri($phone);
$hours       = trim((string) tm_option('contact_hours', 'همه‌روزه از ساعت ۸ صبح تا ۶ غروب'));
$whatsappUrl = trim((string) tm_option('whatsapp_url', ''));
$productsUrl = tm_get_products_url();

$resolvedPrimaryUrl   = $primaryUrl !== '' ? $primaryUrl : $telUri;
$resolvedSecondaryUrl = $secondaryUrl !== '' ? $secondaryUrl : $productsUrl;
$primaryIsTel         = str_starts_with(strtolower($resolvedPrimaryUrl), 'tel:');
$renderDirectCard     = $showDirectContact && $phone !== '';
?>
<section id="tm-cta" class="tm-section tm-section--cta" aria-labelledby="tm-cta-heading">
    <div class="tm-container">
        <div class="tm-cta-banner<?php echo $renderDirectCard ? '' : ' tm-cta-banner--single'; ?>">
            <div class="tm-cta-banner__content">
                <h2 id="tm-cta-heading" class="tm-cta-banner__title"><?php echo esc_html($heading); ?></h2>
                <?php if ($description !== '') : ?>
                    <p class="tm-cta-banner__desc"><?php echo esc_html($description); ?></p>
                <?php endif; ?>

                <div class="tm-cta-banner__actions">
                    <?php if ($primaryLabel !== '' && $resolvedPrimaryUrl !== '') : ?>
                        <?php if ($resolvedPrimaryUrl === '#tm-inquiry') : ?>
                            <button
                                type="button"
                                class="tm-btn tm-btn--primary tm-btn--lg"
                                data-tm-open-inquiry="consultation"
                                data-tm-inquiry-subject=""
                            >
                                <span><?php echo esc_html($primaryLabel); ?></span>
                                <?php echo tm_icon('arrow-left', 18); ?>
                            </button>
                        <?php else : ?>
                            <a class="tm-btn tm-btn--primary tm-btn--lg" href="<?php echo esc_url($resolvedPrimaryUrl); ?>">
                                <?php if ($primaryIsTel) : ?>
                                    <?php echo tm_icon('phone', 18); ?>
                                    <span><?php echo esc_html($primaryLabel); ?></span>
                                <?php else : ?>
                                    <span><?php echo esc_html($primaryLabel); ?></span>
                                    <?php echo tm_icon('arrow-left', 18); ?>
                                <?php endif; ?>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($showConsultation && $consultationLabel !== '') : ?>
                        <button
                            type="button"
                            class="tm-btn tm-btn--light tm-btn--lg"
                            data-tm-open-inquiry="consultation"
                            data-tm-inquiry-subject=""
                        >
                            <?php echo esc_html($consultationLabel); ?>
                        </button>
                    <?php endif; ?>

                    <?php if ($secondaryLabel !== '' && $resolvedSecondaryUrl !== '') : ?>
                        <?php if ($resolvedSecondaryUrl === '#tm-inquiry') : ?>
                            <button
                                type="button"
                                class="tm-btn tm-btn--outline-light tm-btn--lg"
                                data-tm-open-inquiry="consultation"
                                data-tm-inquiry-subject=""
                            >
                                <span><?php echo esc_html($secondaryLabel); ?></span>
                                <?php echo tm_icon('arrow-left', 17); ?>
                            </button>
                        <?php else : ?>
                            <a class="tm-btn tm-btn--outline-light tm-btn--lg" href="<?php echo esc_url($resolvedSecondaryUrl); ?>">
                                <span><?php echo esc_html($secondaryLabel); ?></span>
                                <?php echo tm_icon('arrow-left', 17); ?>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($showWhatsapp && $whatsappUrl !== '') : ?>
                        <a class="tm-btn tm-btn--outline-light tm-btn--lg" href="<?php echo esc_url($whatsappUrl); ?>" target="_blank" rel="noopener noreferrer">
                            <?php echo tm_icon('whatsapp', 18); ?>
                            <span><?php esc_html_e('پیام در واتساپ', 'top-machine'); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($renderDirectCard) : ?>
                <div class="tm-cta-banner__direct">
                    <span class="tm-cta-banner__direct-label"><?php esc_html_e('شماره تماس مستقیم کارشناسان', 'top-machine'); ?></span>
                    <a class="tm-cta-banner__phone tm-latin-num" dir="ltr" href="<?php echo esc_url($telUri); ?>">
                        <?php echo esc_html($phone); ?>
                    </a>
                    <?php if ($hours !== '') : ?>
                        <span class="tm-cta-banner__hours"><?php echo esc_html($hours); ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
