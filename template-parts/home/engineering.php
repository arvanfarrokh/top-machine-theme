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

use TopMachine\Homepage\HomepageRepository;

$eng          = HomepageRepository::getEngineeringData();
$kicker       = trim((string) ($eng['kicker'] ?? ''));
$heading      = trim((string) ($eng['heading'] ?? 'مهندسی دقیق، ساخت متعهدانه'));
$desc         = trim((string) ($eng['desc'] ?? ''));
$points       = is_array($eng['points'] ?? null) ? $eng['points'] : [];
$ctaLabel     = trim((string) ($eng['cta_label'] ?? ''));
$ctaUrl       = trim((string) ($eng['cta_url'] ?? '#tm-about'));
$imageCaption = trim((string) ($eng['image_caption'] ?? ''));
$image        = tm_render_image(
    (int) ($eng['image_id'] ?? 0),
    'tm-engineering',
    'engineering-line.jpg',
    'خط تولید و بسته‌بندی صنعتی — توانمندی‌های مهندسی تاپ ماشین',
    [
        'width'    => 1280,
        'height'   => 720,
        'loading'  => 'lazy',
        'decoding' => 'async',
        'sizes'    => '(max-width: 1023px) 100vw, 50vw',
    ]
);
$captionToShow = $imageCaption !== ''
    ? $imageCaption
    : ($image['is_illustrative'] ? __('تصویر نمایشی از خط بسته‌بندی صنعتی', 'top-machine') : '');
?>
<section id="tm-engineering" class="tm-section tm-section--navy" aria-labelledby="tm-engineering-heading">
    <div class="tm-container">
        <div class="tm-split tm-split--engineering">
            <div class="tm-engineering__content">
                <?php if ($kicker !== '') : ?>
                    <p class="tm-kicker tm-kicker--light"><?php echo esc_html($kicker); ?></p>
                <?php endif; ?>

                <h2 id="tm-engineering-heading" class="tm-section-title tm-section-title--light">
                    <?php echo esc_html($heading); ?>
                </h2>

                <?php if ($desc !== '') : ?>
                    <p class="tm-engineering__desc"><?php echo esc_html($desc); ?></p>
                <?php endif; ?>

                <?php if (! empty($points)) : ?>
                    <ul class="tm-capability-list">
                        <?php foreach ($points as $point) :
                            $text = trim((string) $point);
                            if ($text === '') {
                                continue;
                            }
                            ?>
                            <li>
                                <span class="tm-capability-list__icon" aria-hidden="true"><?php echo tm_icon('check', 16); ?></span>
                                <span><?php echo esc_html($text); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if ($ctaLabel !== '') : ?>
                    <div class="tm-engineering__actions">
                        <?php if ($ctaUrl === '#tm-inquiry') : ?>
                            <button
                                type="button"
                                class="tm-btn tm-btn--primary"
                                data-tm-open-inquiry="consultation"
                                data-tm-inquiry-subject=""
                            >
                                <span><?php echo esc_html($ctaLabel); ?></span>
                                <?php echo tm_icon('arrow-left', 17); ?>
                            </button>
                        <?php else : ?>
                            <a class="tm-btn tm-btn--primary" href="<?php echo esc_url($ctaUrl !== '' ? $ctaUrl : '#tm-about'); ?>">
                                <span><?php echo esc_html($ctaLabel); ?></span>
                                <?php echo tm_icon('arrow-left', 17); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tm-engineering__media">
                <figure class="tm-engineering__frame">
                    <?php if ($image['html'] !== '') : ?>
                        <?php echo $image['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php endif; ?>
                    <?php if ($captionToShow !== '') : ?>
                        <figcaption class="tm-media-caption tm-media-caption--dark">
                            <?php echo esc_html($captionToShow); ?>
                        </figcaption>
                    <?php endif; ?>
                </figure>
            </div>
        </div>
    </div>
</section>
