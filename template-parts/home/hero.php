<?php
/**
 * Homepage Section 1 & 2 — Hero & Trust Indicators Strip.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Homepage\HomepageRepository;

$hero          = HomepageRepository::getHeroData();
$kicker        = trim((string) ($hero['kicker'] ?? ''));
$title         = trim((string) ($hero['title'] ?? ''));
$description   = trim((string) ($hero['description'] ?? ''));
$primaryLabel  = trim((string) ($hero['primary_cta_label'] ?? ''));
$primaryUrl    = trim((string) ($hero['primary_cta_url'] ?? '#tm-featured-products'));
$secLabel      = trim((string) ($hero['secondary_cta_label'] ?? ''));
$secUrl        = trim((string) ($hero['secondary_cta_url'] ?? '#tm-inquiry'));
$imageCaption  = trim((string) ($hero['image_caption'] ?? ''));
$heroImage     = tm_render_image(
    (int) ($hero['image_id'] ?? 0),
    'tm-hero',
    'hero-carton-sealer.jpg',
    'دستگاه چسب‌زن کارتن اتوماتیک همراه با کانوایر صنعتی — گروه فنی تاپ ماشین',
    [
        'class'         => 'tm-hero__img',
        'width'         => 1200,
        'height'        => 900,
        'loading'       => 'eager',
        'fetchpriority' => 'high',
        'decoding'      => 'async',
        'sizes'         => '(max-width: 1023px) 100vw, 52vw',
    ]
);
$trustItems    = is_array($hero['trust_items'] ?? null) ? $hero['trust_items'] : [];
$captionToShow = $imageCaption !== ''
    ? $imageCaption
    : ($heroImage['is_illustrative'] ? __('تصویر نمایشی — دستگاه چسب‌زن کارتن و کانوایر صنعتی', 'top-machine') : '');
?>
<section class="tm-hero" aria-labelledby="tm-hero-heading">
    <div class="tm-hero__grid-bg" aria-hidden="true"></div>
    <div class="tm-container">
        <div class="tm-hero__layout">
            <div class="tm-hero__content">
                <?php if ($kicker !== '') : ?>
                    <p class="tm-kicker"><?php echo esc_html($kicker); ?></p>
                <?php endif; ?>

                <h1 id="tm-hero-heading" class="tm-hero__title">
                    <?php echo esc_html($title); ?>
                </h1>

                <?php if ($description !== '') : ?>
                    <p class="tm-hero__desc"><?php echo esc_html($description); ?></p>
                <?php endif; ?>

                <?php if ($primaryLabel !== '' || $secLabel !== '') : ?>
                    <div class="tm-hero__actions">
                        <?php if ($primaryLabel !== '') : ?>
                            <?php if ($primaryUrl === '#tm-inquiry') : ?>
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
                                <a class="tm-btn tm-btn--primary tm-btn--lg" href="<?php echo esc_url($primaryUrl !== '' ? $primaryUrl : '#tm-featured-products'); ?>">
                                    <span><?php echo esc_html($primaryLabel); ?></span>
                                    <?php echo tm_icon('arrow-left', 18); ?>
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($secLabel !== '') : ?>
                            <?php if ($secUrl === '#tm-inquiry' || $secUrl === '') : ?>
                                <button
                                    type="button"
                                    class="tm-btn tm-btn--outline-navy tm-btn--lg"
                                    data-tm-open-inquiry="consultation"
                                    data-tm-inquiry-subject=""
                                >
                                    <?php echo esc_html($secLabel); ?>
                                </button>
                            <?php else : ?>
                                <a class="tm-btn tm-btn--outline-navy tm-btn--lg" href="<?php echo esc_url($secUrl); ?>">
                                    <?php echo esc_html($secLabel); ?>
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tm-hero__media">
                <figure class="tm-hero__frame">
                    <?php if ($heroImage['html'] !== '') : ?>
                        <?php echo $heroImage['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside tm_render_image / wp_get_attachment_image ?>
                    <?php endif; ?>
                    <?php if ($captionToShow !== '') : ?>
                        <figcaption class="tm-media-caption">
                            <?php echo esc_html($captionToShow); ?>
                        </figcaption>
                    <?php endif; ?>
                </figure>
            </div>
        </div>

        <?php if (! empty($trustItems)) : ?>
            <div class="tm-trust-strip" aria-label="<?php esc_attr_e('شاخص‌های سابقه و تخصص', 'top-machine'); ?>">
                <?php foreach ($trustItems as $item) :
                    if (! is_array($item)) {
                        continue;
                    }
                    $label = trim((string) ($item['label'] ?? ''));
                    $value = trim((string) ($item['value'] ?? ''));
                    $desc  = trim((string) ($item['description'] ?? ''));
                    $icon  = sanitize_key((string) ($item['icon'] ?? ''));
                    if ($value === '' && $label === '') {
                        continue;
                    }
                    ?>
                    <div class="tm-trust-strip__item">
                        <?php if ($label !== '' || $icon !== '') : ?>
                            <span class="tm-trust-strip__head">
                                <?php if ($icon !== '') : ?>
                                    <span class="tm-trust-strip__icon" aria-hidden="true"><?php echo tm_icon($icon, 15); ?></span>
                                <?php endif; ?>
                                <?php if ($label !== '') : ?>
                                    <span class="tm-trust-strip__label"><?php echo esc_html($label); ?></span>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($value !== '') : ?>
                            <strong class="tm-trust-strip__value"><?php echo esc_html($value); ?></strong>
                        <?php endif; ?>
                        <?php if ($desc !== '') : ?>
                            <span class="tm-trust-strip__desc"><?php echo esc_html($desc); ?></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
