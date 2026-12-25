<?php
/**
 * Homepage Section 6 — Engineering Capabilities (Deep Navy 2-column industrial showcase).
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$heading  = (string) tm_option('engineering_heading', 'مهندسی دقیق، ساخت متعهدانه');
$desc     = (string) tm_option('engineering_desc', '');
$points   = tm_option('engineering_points', []);
$ctaLabel = (string) tm_option('engineering_cta_label', 'آشنایی بیشتر با توانمندی‌های ما');
$ctaUrl   = (string) tm_option('engineering_cta_url', '#tm-about');
$image    = tm_resolve_image(
    (int) tm_option('engineering_image_id', 0),
    'tm-engineering',
    'engineering-line.jpg',
    'خط تولید و بسته‌بندی صنعتی — توانمندی‌های مهندسی تاپ ماشین'
);
?>
<section id="tm-engineering" class="tm-section tm-section--navy" aria-labelledby="tm-engineering-heading">
    <div class="tm-container">
        <div class="tm-split tm-split--engineering">
            <div class="tm-engineering__content">
                <p class="tm-kicker tm-kicker--light"><?php esc_html_e('توانمندی‌های مهندسی و ساخت', 'top-machine'); ?></p>
                <h2 id="tm-engineering-heading" class="tm-section-title tm-section-title--light">
                    <?php echo esc_html($heading); ?>
                </h2>

                <?php if ($desc !== '') : ?>
                    <p class="tm-engineering__desc"><?php echo esc_html($desc); ?></p>
                <?php endif; ?>

                <?php if (is_array($points) && ! empty($points)) : ?>
                    <ul class="tm-capability-list">
                        <?php foreach ($points as $point) :
                            $text = trim((string) $point);
                            if ($text === '') {
                                continue;
                            }
                            ?>
                            <li>
                                <span class="tm-capability-list__icon"><?php echo tm_icon('check', 16); ?></span>
                                <span><?php echo esc_html($text); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if ($ctaLabel !== '') : ?>
                    <div class="tm-engineering__actions">
                        <a class="tm-btn tm-btn--primary" href="<?php echo esc_url($ctaUrl !== '' ? $ctaUrl : '#tm-about'); ?>">
                            <span><?php echo esc_html($ctaLabel); ?></span>
                            <?php echo tm_icon('arrow-left', 17); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tm-engineering__media">
                <figure class="tm-engineering__frame">
                    <?php if ($image['url'] !== '') : ?>
                        <img
                            src="<?php echo esc_url($image['url']); ?>"
                            alt="<?php echo esc_attr($image['alt']); ?>"
                            width="1280"
                            height="720"
                            loading="lazy"
                            decoding="async"
                        />
                    <?php endif; ?>
                    <?php if ($image['is_illustrative']) : ?>
                        <figcaption class="tm-media-caption tm-media-caption--dark">
                            <?php esc_html_e('تصویر نمایشی از خط بسته‌بندی صنعتی', 'top-machine'); ?>
                        </figcaption>
                    <?php endif; ?>
                </figure>
            </div>
        </div>
    </div>
</section>
