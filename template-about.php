<?php
/**
 * Template Name: درباره ما (تاپ ماشین)
 * Template Post Type: page
 *
 * Top Machine — Dedicated About Us Page Template.
 *
 * Presents verified company identity, history, values, engineering approach,
 * cooperation process, and direct CTA to the Contact Us page using native
 * WordPress page fields (Title, Excerpt, Featured Image, Content) with
 * graceful fallback to verified `HomepageRepository` & `tm_option()` data.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Homepage\HomepageRepository;

get_header();

$brandName   = trim((string) tm_option('brand_name', 'گروه فنی تاپ ماشین'));
$brandSlogan = trim((string) tm_option('brand_slogan', 'تخصص متعهدانه'));
$phone       = trim((string) tm_option('contact_phone', '09124197921'));
$telUri      = $phone !== '' ? tm_build_tel_uri($phone) : '';
$hours       = trim((string) tm_option('contact_hours', ''));
$productsUrl = tm_get_products_url();

// Resolve Contact Us page destination (explicit non-anchor setting -> published template-contact.php -> homepage CTA fallback).
$configuredContactUrl = trim((string) tm_option('nav_contact_url', ''));
$contactUrl           = '';
if ($configuredContactUrl !== '' && ! str_starts_with($configuredContactUrl, '#')) {
    $contactUrl = tm_resolve_nav_url($configuredContactUrl);
}
if ($contactUrl === '') {
    $contactPages = get_pages([
        'meta_key'    => '_wp_page_template',
        'meta_value'  => 'template-contact.php',
        'post_status' => 'publish',
        'number'      => 1,
    ]);
    if (is_array($contactPages) && ! empty($contactPages[0]) && $contactPages[0] instanceof \WP_Post) {
        $contactPermalink = get_permalink($contactPages[0]->ID);
        if (is_string($contactPermalink) && $contactPermalink !== '') {
            $contactUrl = $contactPermalink;
        }
    }
}
if ($contactUrl === '') {
    $contactUrl = tm_resolve_nav_url($configuredContactUrl !== '' ? $configuredContactUrl : '#tm-cta', '#tm-cta');
}

// Verified project content sources from HomepageRepository.
$heroData       = HomepageRepository::getHeroData();
$aboutData      = HomepageRepository::getAboutData();
$advantagesData = HomepageRepository::getAdvantagesData();
$engData        = HomepageRepository::getEngineeringData();
$processData    = HomepageRepository::getProcessData();
$ctaData        = HomepageRepository::getFinalCtaData();

// Normalize Trust Indicators Strip.
$trustItems = [];
if (is_array($heroData['trust_items'] ?? null)) {
    foreach ($heroData['trust_items'] as $row) {
        if (! is_array($row)) {
            continue;
        }
        $val = trim((string) ($row['value'] ?? ''));
        if ($val === '') {
            continue;
        }
        $trustItems[] = [
            'label'       => trim((string) ($row['label'] ?? '')),
            'value'       => $val,
            'description' => trim((string) ($row['description'] ?? '')),
            'icon'        => sanitize_key((string) ($row['icon'] ?? '')),
        ];
    }
}

// Normalize About Values.
$aboutValues = [];
if (is_array($aboutData['values'] ?? null)) {
    foreach ($aboutData['values'] as $val) {
        if (! is_array($val)) {
            continue;
        }
        $lbl = trim((string) ($val['label'] ?? ''));
        if ($lbl === '') {
            continue;
        }
        $aboutValues[] = [
            'label'     => $lbl,
            'highlight' => ! empty($val['highlight']),
        ];
    }
}

// Normalize About Fallback Paragraphs.
$aboutParagraphs = [];
if (is_array($aboutData['paragraphs'] ?? null)) {
    foreach ($aboutData['paragraphs'] as $paragraph) {
        $pText = trim((string) $paragraph);
        if ($pText !== '') {
            $aboutParagraphs[] = $pText;
        }
    }
}

// Normalize Competitive Advantages.
$advantages = [];
if (is_array($advantagesData['items'] ?? null)) {
    foreach ($advantagesData['items'] as $adv) {
        if (! is_array($adv)) {
            continue;
        }
        $title = trim((string) ($adv['title'] ?? ''));
        if ($title === '') {
            continue;
        }
        $advantages[] = [
            'icon'  => sanitize_key((string) ($adv['icon'] ?? 'compass')) ?: 'compass',
            'title' => $title,
            'desc'  => trim((string) ($adv['desc'] ?? '')),
        ];
    }
}

// Normalize Engineering Capabilities.
$engKicker  = trim((string) ($engData['kicker'] ?? ''));
$engHeading = trim((string) ($engData['heading'] ?? ''));
$engDesc    = trim((string) ($engData['desc'] ?? ''));
$engPoints  = [];
if (is_array($engData['points'] ?? null)) {
    foreach ($engData['points'] as $pt) {
        $cleanPt = trim((string) $pt);
        if ($cleanPt !== '') {
            $engPoints[] = $cleanPt;
        }
    }
}
$engImage = tm_render_image(
    (int) ($engData['image_id'] ?? 0),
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
$engCaptionRaw = trim((string) ($engData['image_caption'] ?? ''));
$engCaption    = $engCaptionRaw !== ''
    ? $engCaptionRaw
    : ($engImage['is_illustrative'] ? __('تصویر نمایشی از خط بسته‌بندی صنعتی', 'top-machine') : '');

// Normalize Cooperation Process Steps.
$procKicker  = trim((string) ($processData['kicker'] ?? ''));
$procHeading = trim((string) ($processData['heading'] ?? ''));
$procDesc    = trim((string) ($processData['description'] ?? ''));
$procSteps   = [];
if (is_array($processData['steps'] ?? null)) {
    foreach ($processData['steps'] as $step) {
        if (! is_array($step)) {
            continue;
        }
        $sTitle = trim((string) ($step['title'] ?? ''));
        if ($sTitle === '') {
            continue;
        }
        $procSteps[] = [
            'title' => $sTitle,
            'desc'  => trim((string) ($step['desc'] ?? '')),
            'icon'  => sanitize_key((string) ($step['icon'] ?? 'consult')) ?: 'consult',
        ];
    }
}

// CTA Copy.
$ctaHeading = trim((string) ($ctaData['heading'] ?? 'برای تجهیز و بهینه‌سازی خط تولید خود آماده‌اید؟'));
$ctaDesc    = trim((string) ($ctaData['description'] ?? 'برای دریافت مشاوره تخصصی و انتخاب مناسب‌ترین ماشین‌آلات بسته‌بندی، با کارشناسان تاپ ماشین در ارتباط باشید.'));
?>
<main id="tm-main" class="tm-main tm-about-main" role="main">
    <?php while (have_posts()) :
        the_post();
        $pageId      = (int) get_the_ID();
        $isProtected = post_password_required($pageId);
        $pageExcerpt = (! $isProtected && has_excerpt($pageId))
            ? trim(wp_strip_all_tags((string) get_the_excerpt($pageId)))
            : '';
        $heroIntro = $pageExcerpt !== ''
            ? $pageExcerpt
            : trim((string) ($heroData['description'] ?? ''));
        $aboutKicker = trim((string) ($aboutData['kicker'] ?? ''));
        if ($aboutKicker === '') {
            $aboutKicker = $brandName !== '' ? $brandName : __('درباره گروه فنی تاپ ماشین', 'top-machine');
        }
        $aboutHeading = trim((string) ($aboutData['heading'] ?? 'تاپ ماشین؛ تخصص متعهدانه در صنعت بسته‌بندی'));
        $rawContent   = ! $isProtected ? trim((string) get_the_content()) : '';

        // Prefer the page's own Featured Image when assigned, otherwise reuse verified About workshop image.
        $pageThumbId  = ! $isProtected ? (int) get_post_thumbnail_id($pageId) : 0;
        $storyImgId   = $pageThumbId > 0 ? $pageThumbId : (int) ($aboutData['image_id'] ?? 0);
        $storyImage   = tm_render_image(
            $storyImgId,
            'tm-hero',
            'about-workshop.jpg',
            'کارگاه طراحی و ساخت ماشین‌آلات صنعتی بسته‌بندی — گروه فنی تاپ ماشین',
            [
                'width'         => 1200,
                'height'        => 900,
                'loading'       => 'eager',
                'fetchpriority' => 'high',
                'decoding'      => 'sync',
                'sizes'         => '(max-width: 1023px) 100vw, 50vw',
            ]
        );
        $storyCaption = '';
        if ($pageThumbId > 0) {
            $storyCaption = trim((string) wp_get_attachment_caption($pageThumbId));
        } else {
            $storedAboutCaption = trim((string) ($aboutData['image_caption'] ?? ''));
            $storyCaption       = $storedAboutCaption !== ''
                ? $storedAboutCaption
                : ($storyImage['is_illustrative'] ? __('تصویر نمایشی از فضای طراحی و مونتاژ ماشین‌آلات صنعتی', 'top-machine') : '');
        }
        ?>
        <!-- 1. Page Introduction & Verified Trust Indicators -->
        <section class="tm-about-hero" aria-labelledby="tm-about-page-heading">
            <div class="tm-container">
                <div class="tm-about-hero__inner">
                    <span class="tm-about-hero__kicker">
                        <?php echo esc_html($aboutKicker); ?>
                    </span>
                    <h1 id="tm-about-page-heading" class="tm-about-hero__title"><?php the_title(); ?></h1>
                    <?php if ($heroIntro !== '') : ?>
                        <p class="tm-about-hero__desc"><?php echo esc_html($heroIntro); ?></p>
                    <?php endif; ?>
                    <?php if ($brandSlogan !== '') : ?>
                        <p class="tm-about-hero__slogan">
                            <span><?php esc_html_e('شعار و تعهد مجموعه:', 'top-machine'); ?></span>
                            <strong>«<?php echo esc_html($brandSlogan); ?>»</strong>
                        </p>
                    <?php endif; ?>
                </div>

                <?php if (! $isProtected && ! empty($trustItems)) : ?>
                    <div class="tm-trust-strip" role="list" aria-label="<?php esc_attr_e('شاخص‌های هویتی مجموعه', 'top-machine'); ?>">
                        <?php foreach ($trustItems as $item) : ?>
                            <div class="tm-trust-strip__item" role="listitem">
                                <div class="tm-trust-strip__head">
                                    <?php if ($item['icon'] !== '') : ?>
                                        <span class="tm-trust-strip__icon" aria-hidden="true"><?php echo tm_icon($item['icon'], 16); ?></span>
                                    <?php endif; ?>
                                    <?php if ($item['label'] !== '') : ?>
                                        <span class="tm-trust-strip__label"><?php echo esc_html($item['label']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <strong class="tm-trust-strip__value"><?php echo esc_html($item['value']); ?></strong>
                                <?php if ($item['description'] !== '') : ?>
                                    <span class="tm-trust-strip__desc"><?php echo esc_html($item['description']); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($isProtected) : ?>
            <section class="tm-section tm-section--about">
                <div class="tm-container tm-container--narrow">
                    <div class="tm-fallback-article">
                        <div class="tm-prose">
                            <?php echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                    </div>
                </div>
            </section>
        <?php else : ?>
            <!-- 2. Company Identity, Story & Core Values -->
            <section class="tm-section tm-section--about" aria-labelledby="tm-about-story-heading">
                <div class="tm-container">
                    <article id="post-<?php echo esc_attr((string) $pageId); ?>" <?php post_class('tm-split tm-split--about'); ?>>
                        <div class="tm-about__media">
                            <figure class="tm-about__frame">
                                <?php if ($storyImage['html'] !== '') : ?>
                                    <?php echo $storyImage['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <?php endif; ?>
                                <?php if ($storyCaption !== '') : ?>
                                    <figcaption class="tm-media-caption">
                                        <?php echo esc_html($storyCaption); ?>
                                    </figcaption>
                                <?php endif; ?>
                            </figure>
                        </div>

                        <div class="tm-about__content">
                            <p class="tm-kicker"><?php esc_html_e('هویت، سابقه و ارزش‌ها', 'top-machine'); ?></p>
                            <h2 id="tm-about-story-heading" class="tm-section-title">
                                <?php echo esc_html($aboutHeading); ?>
                            </h2>

                            <?php if ($rawContent !== '') : ?>
                                <div class="tm-prose tm-about-page__editor">
                                    <?php the_content(); ?>
                                </div>
                            <?php elseif (! empty($aboutParagraphs)) : ?>
                                <div class="tm-about__prose">
                                    <?php foreach ($aboutParagraphs as $paragraph) : ?>
                                        <p><?php echo esc_html($paragraph); ?></p>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if (! empty($aboutValues)) : ?>
                                <div class="tm-about__values" aria-label="<?php esc_attr_e('ارزش‌های محوری برند', 'top-machine'); ?>">
                                    <?php foreach ($aboutValues as $vIdx => $val) : ?>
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
                        </div>
                    </article>
                </div>
            </section>

            <!-- 3. Value Proposition & Competitive Approach -->
            <?php if (! empty($advantages)) : ?>
                <section class="tm-section tm-section--advantages tm-about-page__advantages" aria-labelledby="tm-about-advantages-heading">
                    <div class="tm-container">
                        <header class="tm-section-head tm-about-page__advantages-head">
                            <div>
                                <p class="tm-kicker"><?php esc_html_e('رویکرد و ارزش پیشنهادی', 'top-machine'); ?></p>
                                <h2 id="tm-about-advantages-heading" class="tm-section-title">
                                    <?php esc_html_e('اصول کاری گروه فنی تاپ ماشین', 'top-machine'); ?>
                                </h2>
                            </div>
                        </header>

                        <div class="tm-advantages-grid">
                            <?php foreach ($advantages as $adv) : ?>
                                <article class="tm-advantage">
                                    <div class="tm-advantage__icon" aria-hidden="true">
                                        <?php echo tm_icon($adv['icon'], 22); ?>
                                    </div>
                                    <div class="tm-advantage__body">
                                        <h3 class="tm-advantage__title"><?php echo esc_html($adv['title']); ?></h3>
                                        <?php if ($adv['desc'] !== '') : ?>
                                            <p class="tm-advantage__desc"><?php echo esc_html($adv['desc']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- 4. Engineering Capabilities & Industrial Expertise -->
            <?php if ($engHeading !== '' || ! empty($engPoints)) : ?>
                <section class="tm-section tm-section--navy" aria-labelledby="tm-about-engineering-heading">
                    <div class="tm-container">
                        <div class="tm-split tm-split--engineering">
                            <div class="tm-engineering__content">
                                <?php if ($engKicker !== '') : ?>
                                    <p class="tm-kicker tm-kicker--light"><?php echo esc_html($engKicker); ?></p>
                                <?php endif; ?>

                                <?php if ($engHeading !== '') : ?>
                                    <h2 id="tm-about-engineering-heading" class="tm-section-title tm-section-title--light">
                                        <?php echo esc_html($engHeading); ?>
                                    </h2>
                                <?php endif; ?>

                                <?php if ($engDesc !== '') : ?>
                                    <p class="tm-engineering__desc"><?php echo esc_html($engDesc); ?></p>
                                <?php endif; ?>

                                <?php if (! empty($engPoints)) : ?>
                                    <ul class="tm-capability-list">
                                        <?php foreach ($engPoints as $point) : ?>
                                            <li>
                                                <span class="tm-capability-list__icon" aria-hidden="true"><?php echo tm_icon('check', 16); ?></span>
                                                <span><?php echo esc_html($point); ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>

                                <div class="tm-engineering__actions">
                                    <a class="tm-btn tm-btn--primary" href="<?php echo esc_url($productsUrl); ?>">
                                        <span><?php esc_html_e('مشاهده محصولات و ماشین‌آلات', 'top-machine'); ?></span>
                                        <?php echo tm_icon('arrow-left', 17); ?>
                                    </a>
                                </div>
                            </div>

                            <div class="tm-engineering__media">
                                <figure class="tm-engineering__frame">
                                    <?php if ($engImage['html'] !== '') : ?>
                                        <?php echo $engImage['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    <?php endif; ?>
                                    <?php if ($engCaption !== '') : ?>
                                        <figcaption class="tm-media-caption tm-media-caption--dark">
                                            <?php echo esc_html($engCaption); ?>
                                        </figcaption>
                                    <?php endif; ?>
                                </figure>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- 5. Technical Cooperation Process -->
            <?php if (! empty($procSteps)) :
                $listClasses = 'tm-process-steps';
                if (count($procSteps) > 4) {
                    $listClasses .= ' tm-process-steps--multi';
                }
                ?>
                <section class="tm-section tm-section--process" aria-labelledby="tm-about-process-heading">
                    <div class="tm-container">
                        <header class="tm-section-head tm-section-head--center">
                            <?php if ($procKicker !== '') : ?>
                                <p class="tm-kicker"><?php echo esc_html($procKicker); ?></p>
                            <?php endif; ?>
                            <h2 id="tm-about-process-heading" class="tm-section-title">
                                <?php echo esc_html($procHeading !== '' ? $procHeading : __('از نیاز شما تا راهکار نهایی', 'top-machine')); ?>
                            </h2>
                            <?php if ($procDesc !== '') : ?>
                                <p class="tm-section-subtitle"><?php echo esc_html($procDesc); ?></p>
                            <?php endif; ?>
                        </header>

                        <ol class="<?php echo esc_attr($listClasses); ?>">
                            <?php foreach ($procSteps as $idx => $step) :
                                $num = tm_format_persian_step_number(((int) $idx) + 1);
                                ?>
                                <li class="tm-process-step">
                                    <div class="tm-process-step__head">
                                        <span class="tm-process-step__num"><?php echo esc_html($num); ?></span>
                                        <span class="tm-process-step__icon" aria-hidden="true"><?php echo tm_icon($step['icon'], 20); ?></span>
                                    </div>
                                    <h3 class="tm-process-step__title"><?php echo esc_html($step['title']); ?></h3>
                                    <?php if ($step['desc'] !== '') : ?>
                                        <p class="tm-process-step__desc"><?php echo esc_html($step['desc']); ?></p>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                </section>
            <?php endif; ?>

            <!-- 6. Call to Action Linking to Contact Us -->
            <section class="tm-section tm-section--cta" aria-labelledby="tm-about-cta-heading">
                <div class="tm-container">
                    <div class="tm-cta-banner<?php echo $phone !== '' ? '' : ' tm-cta-banner--single'; ?>">
                        <div class="tm-cta-banner__content">
                            <h2 id="tm-about-cta-heading" class="tm-cta-banner__title">
                                <?php echo esc_html($ctaHeading); ?>
                            </h2>
                            <?php if ($ctaDesc !== '') : ?>
                                <p class="tm-cta-banner__desc"><?php echo esc_html($ctaDesc); ?></p>
                            <?php endif; ?>

                            <div class="tm-cta-banner__actions">
                                <a class="tm-btn tm-btn--primary tm-btn--lg" href="<?php echo esc_url($contactUrl); ?>">
                                    <span><?php esc_html_e('تماس با ما و ثبت درخواست', 'top-machine'); ?></span>
                                    <?php echo tm_icon('arrow-left', 18); ?>
                                </a>
                                <a class="tm-btn tm-btn--outline-light tm-btn--lg" href="<?php echo esc_url($productsUrl); ?>">
                                    <span><?php esc_html_e('مشاهده محصولات', 'top-machine'); ?></span>
                                    <?php echo tm_icon('arrow-left', 17); ?>
                                </a>
                            </div>
                        </div>

                        <?php if ($phone !== '' && $telUri !== '') : ?>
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
        <?php endif; ?>
    <?php endwhile; ?>
</main>
<?php
get_footer();
