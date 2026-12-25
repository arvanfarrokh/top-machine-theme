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

$kicker       = (string) tm_option('hero_kicker', 'طراحی، مهندسی و ساخت ماشین‌آلات صنعتی');
$title        = (string) tm_option('hero_title', 'راهکارهای هوشمند بسته‌بندی، از طراحی تا تولید');
$description  = (string) tm_option('hero_description', '');
$primaryLabel = (string) tm_option('hero_primary_cta', 'مشاهده محصولات');
$primaryUrl   = (string) tm_option('hero_primary_url', '#tm-featured-products');
$secLabel     = (string) tm_option('hero_secondary_cta', 'دریافت مشاوره تخصصی');
$secUrl       = (string) tm_option('hero_secondary_url', '#tm-inquiry');
$heroImage    = tm_resolve_image(
    (int) tm_option('hero_image_id', 0),
    'tm-hero',
    'hero-carton-sealer.jpg',
    'دستگاه چسب‌زن کارتن اتوماتیک همراه با کانوایر صنعتی — گروه فنی تاپ ماشین'
);
$trustItems   = tm_option('trust_items', []);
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

                <div class="tm-hero__actions">
                    <a class="tm-btn tm-btn--primary tm-btn--lg" href="<?php echo esc_url($primaryUrl); ?>">
                        <span><?php echo esc_html($primaryLabel); ?></span>
                        <?php echo tm_icon('arrow-left', 18); ?>
                    </a>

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
                </div>
            </div>

            <div class="tm-hero__media">
                <figure class="tm-hero__frame">
                    <?php if ($heroImage['url'] !== '') : ?>
                        <img
                            class="tm-hero__img"
                            src="<?php echo esc_url($heroImage['url']); ?>"
                            alt="<?php echo esc_attr($heroImage['alt']); ?>"
                            width="1200"
                            height="900"
                            loading="eager"
                            fetchpriority="high"
                            decoding="async"
                        />
                    <?php endif; ?>
                    <?php if ($heroImage['is_illustrative']) : ?>
                        <figcaption class="tm-media-caption">
                            <?php esc_html_e('تصویر نمایشی — دستگاه چسب‌زن کارتن و کانوایر صنعتی', 'top-machine'); ?>
                        </figcaption>
                    <?php endif; ?>
                </figure>
            </div>
        </div>

        <?php if (is_array($trustItems) && ! empty($trustItems)) : ?>
            <div class="tm-trust-strip" aria-label="<?php esc_attr_e('شاخص‌های سابقه و تخصص', 'top-machine'); ?>">
                <?php foreach ($trustItems as $item) :
                    $label = trim((string) ($item['label'] ?? ''));
                    $value = trim((string) ($item['value'] ?? ''));
                    if ($value === '') {
                        continue;
                    }
                    ?>
                    <div class="tm-trust-strip__item">
                        <?php if ($label !== '') : ?>
                            <span class="tm-trust-strip__label"><?php echo esc_html($label); ?></span>
                        <?php endif; ?>
                        <strong class="tm-trust-strip__value"><?php echo esc_html($value); ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
