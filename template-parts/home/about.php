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

use TopMachine\Homepage\HomepageRepository;

$about        = HomepageRepository::getAboutData();
$kicker       = trim((string) ($about['kicker'] ?? ''));
$heading      = trim((string) ($about['heading'] ?? 'تاپ ماشین؛ تخصص متعهدانه در صنعت بسته‌بندی'));
$paragraphs   = is_array($about['paragraphs'] ?? null) ? $about['paragraphs'] : [];
$rawValues    = is_array($about['values'] ?? null) ? $about['values'] : [];
$ctaLabel     = trim((string) ($about['cta_label'] ?? ''));
$ctaUrl       = trim((string) ($about['cta_url'] ?? '#tm-cta'));
$imageCaption = trim((string) ($about['image_caption'] ?? ''));
$image        = tm_render_image(
    (int) ($about['image_id'] ?? 0),
    'tm-hero',
    'about-workshop.jpg',
    'کارگاه طراحی و ساخت ماشین‌آلات صنعتی بسته‌بندی — گروه فنی تاپ ماشین',
    [
        'width'    => 1200,
        'height'   => 900,
        'loading'  => 'lazy',
        'decoding' => 'async',
        'sizes'    => '(max-width: 1023px) 100vw, 50vw',
    ]
);
$captionToShow = $imageCaption !== ''
    ? $imageCaption
    : ($image['is_illustrative'] ? __('تصویر نمایشی از فضای طراحی و مونتاژ ماشین‌آلات صنعتی', 'top-machine') : '');

$values = [];
foreach ($rawValues as $val) {
    if (! is_array($val)) {
        continue;
    }
    $lbl = trim((string) ($val['label'] ?? ''));
    if ($lbl === '') {
        continue;
    }
    $values[] = [
        'label'     => $lbl,
        'highlight' => ! empty($val['highlight']),
    ];
}
?>
<section id="tm-about" class="tm-section tm-section--about" aria-labelledby="tm-about-heading">
    <div class="tm-container">
        <div class="tm-split tm-split--about">
            <div class="tm-about__media">
                <figure class="tm-about__frame">
                    <?php if ($image['html'] !== '') : ?>
                        <?php echo $image['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php endif; ?>
                    <?php if ($captionToShow !== '') : ?>
                        <figcaption class="tm-media-caption">
                            <?php echo esc_html($captionToShow); ?>
                        </figcaption>
                    <?php endif; ?>
                </figure>
            </div>

            <div class="tm-about__content">
                <?php if ($kicker !== '') : ?>
                    <p class="tm-kicker"><?php echo esc_html($kicker); ?></p>
                <?php endif; ?>

                <h2 id="tm-about-heading" class="tm-section-title"><?php echo esc_html($heading); ?></h2>

                <?php if (! empty($paragraphs)) : ?>
                    <div class="tm-about__prose">
                        <?php foreach ($paragraphs as $paragraph) :
                            $pText = trim((string) $paragraph);
                            if ($pText === '') {
                                continue;
                            }
                            ?>
                            <p><?php echo esc_html($pText); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (! empty($values)) : ?>
                    <div class="tm-about__values" aria-label="<?php esc_attr_e('ارزش‌های محوری برند', 'top-machine'); ?>">
                        <?php foreach ($values as $vIdx => $val) : ?>
                            <?php if ($vIdx > 0) : ?>
                                <span aria-hidden="true">·</span>
                            <?php endif; ?>
                            <?php if ($val['highlight']) : ?>
                                <strong><?php echo esc_html($val['label']); ?></strong>
                            <?php else : ?>
                                <span><?php echo esc_html($val['label']); ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($ctaLabel !== '') : ?>
                    <div class="tm-about__actions">
                        <?php if ($ctaUrl === '#tm-inquiry') : ?>
                            <button
                                type="button"
                                class="tm-btn tm-btn--outline-navy"
                                data-tm-open-inquiry="consultation"
                                data-tm-inquiry-subject=""
                            >
                                <span><?php echo esc_html($ctaLabel); ?></span>
                                <?php echo tm_icon('arrow-left', 16); ?>
                            </button>
                        <?php else : ?>
                            <a class="tm-btn tm-btn--outline-navy" href="<?php echo esc_url($ctaUrl !== '' ? $ctaUrl : '#tm-cta'); ?>">
                                <span><?php echo esc_html($ctaLabel); ?></span>
                                <?php echo tm_icon('arrow-left', 16); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
