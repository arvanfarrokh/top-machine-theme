<?php
/**
 * Homepage Section 8 — About Top Machine (Exact supplied company history & values).
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$heading  = (string) tm_option('about_heading', 'تاپ ماشین؛ تخصص متعهدانه در صنعت بسته‌بندی');
$p1       = (string) tm_option('about_p1', '');
$p2       = (string) tm_option('about_p2', '');
$p3       = (string) tm_option('about_p3', '');
$ctaLabel = (string) tm_option('about_cta_label', 'درباره تاپ ماشین');
$ctaUrl   = (string) tm_option('about_cta_url', '#tm-cta');
$image    = tm_resolve_image(
    (int) tm_option('about_image_id', 0),
    'tm-hero',
    'about-workshop.jpg',
    'کارگاه طراحی و ساخت ماشین‌آلات صنعتی بسته‌بندی — گروه فنی تاپ ماشین'
);
?>
<section id="tm-about" class="tm-section tm-section--about" aria-labelledby="tm-about-heading">
    <div class="tm-container">
        <div class="tm-split tm-split--about">
            <div class="tm-about__media">
                <figure class="tm-about__frame">
                    <?php if ($image['url'] !== '') : ?>
                        <img
                            src="<?php echo esc_url($image['url']); ?>"
                            alt="<?php echo esc_attr($image['alt']); ?>"
                            width="1200"
                            height="900"
                            loading="lazy"
                            decoding="async"
                        />
                    <?php endif; ?>
                    <?php if ($image['is_illustrative']) : ?>
                        <figcaption class="tm-media-caption">
                            <?php esc_html_e('تصویر نمایشی از فضای طراحی و مونتاژ ماشین‌آلات صنعتی', 'top-machine'); ?>
                        </figcaption>
                    <?php endif; ?>
                </figure>
            </div>

            <div class="tm-about__content">
                <p class="tm-kicker"><?php esc_html_e('درباره گروه فنی تاپ ماشین', 'top-machine'); ?></p>
                <h2 id="tm-about-heading" class="tm-section-title"><?php echo esc_html($heading); ?></h2>

                <div class="tm-about__prose">
                    <?php if ($p1 !== '') : ?>
                        <p><?php echo esc_html($p1); ?></p>
                    <?php endif; ?>
                    <?php if ($p2 !== '') : ?>
                        <p><?php echo esc_html($p2); ?></p>
                    <?php endif; ?>
                    <?php if ($p3 !== '') : ?>
                        <p><?php echo esc_html($p3); ?></p>
                    <?php endif; ?>
                </div>

                <div class="tm-about__values" aria-label="<?php esc_attr_e('ارزش‌های محوری برند', 'top-machine'); ?>">
                    <span><?php esc_html_e('صداقت', 'top-machine'); ?></span>
                    <span aria-hidden="true">·</span>
                    <span><?php esc_html_e('مسئولیت‌پذیری', 'top-machine'); ?></span>
                    <span aria-hidden="true">·</span>
                    <span><?php esc_html_e('اعتماد', 'top-machine'); ?></span>
                    <span aria-hidden="true">·</span>
                    <strong><?php esc_html_e('تخصص متعهدانه', 'top-machine'); ?></strong>
                </div>

                <?php if ($ctaLabel !== '') : ?>
                    <div class="tm-about__actions">
                        <a class="tm-btn tm-btn--outline-navy" href="<?php echo esc_url($ctaUrl !== '' ? $ctaUrl : '#tm-cta'); ?>">
                            <span><?php echo esc_html($ctaLabel); ?></span>
                            <?php echo tm_icon('arrow-left', 16); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
