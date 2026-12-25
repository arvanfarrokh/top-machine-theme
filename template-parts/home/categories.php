<?php
/**
 * Homepage Section 4 — Product Categories (Asymmetric 5-card industrial showcase).
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Homepage\HomepageRepository;
use TopMachine\WooCommerce\CatalogService;

$catConfig  = HomepageRepository::getCategoriesData();
$heading    = trim((string) ($catConfig['heading'] ?? 'راهکارهای صنعتی تاپ ماشین'));
$subtitle   = trim((string) ($catConfig['subtitle'] ?? ''));
$ctaLabel   = trim((string) ($catConfig['cta_label'] ?? __('مشاهده همه دسته‌بندی‌ها', 'top-machine')));
$categories = CatalogService::getCategoryCards();

if (empty($categories)) {
    return;
}
?>
<section id="tm-categories" class="tm-section tm-section--categories" aria-labelledby="tm-categories-heading">
    <div class="tm-container">
        <header class="tm-section-head">
            <div class="tm-section-head__text">
                <h2 id="tm-categories-heading" class="tm-section-title"><?php echo esc_html($heading); ?></h2>
                <?php if ($subtitle !== '') : ?>
                    <p class="tm-section-subtitle"><?php echo esc_html($subtitle); ?></p>
                <?php endif; ?>
            </div>
            <?php if ($ctaLabel !== '') : ?>
                <a class="tm-link-more" href="<?php echo esc_url(tm_get_products_url()); ?>">
                    <span><?php echo esc_html($ctaLabel); ?></span>
                    <?php echo tm_icon('arrow-left', 16); ?>
                </a>
            <?php endif; ?>
        </header>

        <div class="tm-categories-bento">
            <?php foreach ($categories as $cat) :
                $isWide  = ! empty($cat['featured']);
                $catImg  = tm_render_image(
                    (int) ($cat['image_id'] ?? 0),
                    (string) ($cat['image_size'] ?? ($isWide ? 'tm-category-wide' : 'tm-card')),
                    (string) ($cat['fallback_img'] ?? ''),
                    (string) ($cat['image_alt'] ?? $cat['title'] ?? ''),
                    [
                        'width'    => $isWide ? 960 : 640,
                        'height'   => $isWide ? 600 : 480,
                        'loading'  => 'lazy',
                        'decoding' => 'async',
                        'sizes'    => $isWide ? '(max-width: 767px) 100vw, 50vw' : '(max-width: 767px) 100vw, 33vw',
                    ]
                );
                ?>
                <article class="tm-cat-card<?php echo $isWide ? ' tm-cat-card--wide' : ''; ?>">
                    <a class="tm-cat-card__media" href="<?php echo esc_url((string) $cat['url']); ?>" tabindex="-1" aria-hidden="true">
                        <?php if ($catImg['html'] !== '') : ?>
                            <?php echo $catImg['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <?php endif; ?>
                    </a>

                    <div class="tm-cat-card__body">
                        <h3 class="tm-cat-card__title">
                            <a href="<?php echo esc_url((string) $cat['url']); ?>">
                                <?php echo esc_html((string) $cat['title']); ?>
                            </a>
                        </h3>
                        <?php if (! empty($cat['description'])) : ?>
                            <p class="tm-cat-card__desc"><?php echo esc_html((string) $cat['description']); ?></p>
                        <?php endif; ?>
                        <a class="tm-cat-card__link" href="<?php echo esc_url((string) $cat['url']); ?>">
                            <span><?php esc_html_e('مشاهده محصولات', 'top-machine'); ?></span>
                            <?php echo tm_icon('arrow-left', 16); ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
