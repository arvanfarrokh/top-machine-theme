<?php
/**
 * Single Product — Section H: Related Products Grid.
 *
 * Reuses Top Machine's exact .tm-products-grid and .tm-product-card component
 * architecture using real WooCommerce related products presented via
 * CatalogService::presentProduct(). Never renders fabricated fallback items.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$args    = is_array($args ?? null) ? $args : [];
$items   = is_array($args['items'] ?? null) ? $args['items'] : [];
$shopUrl = trim((string) ($args['shop_url'] ?? ''));

if (empty($items)) {
    return;
}
?>
<section class="tm-product-related" aria-labelledby="tm-related-products-heading">
    <header class="tm-section-head">
        <div class="tm-section-head__text">
            <h2 id="tm-related-products-heading" class="tm-section-title">
                <?php esc_html_e('محصولات مرتبط', 'top-machine'); ?>
            </h2>
            <p class="tm-section-subtitle">
                <?php esc_html_e('سایر ماشین‌آلات و تجهیزات مرتبط در خطوط بسته‌بندی تاپ ماشین', 'top-machine'); ?>
            </p>
        </div>

        <?php if ($shopUrl !== '' && ! str_starts_with($shopUrl, '#')) : ?>
            <a class="tm-link-more" href="<?php echo esc_url($shopUrl); ?>">
                <span><?php esc_html_e('مشاهده همه محصولات', 'top-machine'); ?></span>
                <?php echo tm_icon('arrow-left', 16); ?>
            </a>
        <?php endif; ?>
    </header>

    <div class="tm-products-grid">
        <?php foreach ($items as $prod) :
            $hasPrice  = ! empty($prod['has_price']);
            $prodName  = (string) ($prod['name'] ?? '');
            $permalink = (string) ($prod['permalink'] ?? '');
            $prodImg   = tm_render_image(
                (int) ($prod['image_id'] ?? 0),
                'tm-card',
                '',
                (string) ($prod['image_alt'] ?? $prodName),
                [
                    'class'    => 'tm-product-card__img',
                    'width'    => 640,
                    'height'   => 480,
                    'loading'  => 'lazy',
                    'decoding' => 'async',
                    'sizes'    => '(max-width: 767px) 100vw, (max-width: 1023px) 50vw, 25vw',
                ]
            );
            ?>
            <article class="tm-product-card">
                <a class="tm-product-card__media" href="<?php echo esc_url($permalink); ?>" tabindex="-1" aria-hidden="true">
                    <?php if ($prodImg['html'] !== '') : ?>
                        <?php echo $prodImg['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php else : ?>
                        <div class="tm-product-card__placeholder" aria-hidden="true">
                            <?php echo tm_icon('gear', 36); ?>
                        </div>
                    <?php endif; ?>
                </a>

                <div class="tm-product-card__body">
                    <div class="tm-product-card__meta">
                        <span><?php echo esc_html((string) ($prod['category'] ?? '')); ?></span>
                    </div>

                    <h3 class="tm-product-card__title">
                        <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($prodName); ?></a>
                    </h3>

                    <?php if (! empty($prod['description'])) : ?>
                        <p class="tm-product-card__desc"><?php echo esc_html((string) $prod['description']); ?></p>
                    <?php endif; ?>

                    <div class="tm-product-card__pricing">
                        <?php if ($hasPrice && ! empty($prod['price_html'])) : ?>
                            <div class="tm-product-card__price"><?php echo wp_kses_post((string) $prod['price_html']); ?></div>
                        <?php else : ?>
                            <span class="tm-product-card__price-inquiry">
                                <?php esc_html_e('قیمت: تماس بگیرید / استعلام قیمت', 'top-machine'); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="tm-product-card__actions">
                        <button
                            type="button"
                            class="tm-btn tm-btn--primary tm-btn--sm"
                            data-tm-open-inquiry="price_inquiry"
                            data-tm-inquiry-subject="<?php echo esc_attr($prodName); ?>"
                        >
                            <?php esc_html_e('استعلام قیمت', 'top-machine'); ?>
                        </button>

                        <a class="tm-btn tm-btn--ghost tm-btn--sm" href="<?php echo esc_url($permalink); ?>">
                            <?php esc_html_e('مشاهده جزئیات', 'top-machine'); ?>
                        </a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
