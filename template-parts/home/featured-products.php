<?php
/**
 * Homepage Section 5 — Featured Products (7 requested industrial machinery types).
 *
 * Uses native WooCommerce catalog data whenever active and populated; degrades
 * cleanly with transparent «محصول نمونه» labeling when catalog records are pending.
 * Never fabricates prices or technical performance specs.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Homepage\HomepageRepository;
use TopMachine\WooCommerce\CatalogService;

$prodConfig = HomepageRepository::getProductsData();
$heading    = trim((string) ($prodConfig['heading'] ?? 'محصولات پرفروش و تخصصی تاپ ماشین'));
$subtitle   = trim((string) ($prodConfig['subtitle'] ?? ''));
$ctaLabel   = trim((string) ($prodConfig['cta_label'] ?? __('ورود به کاتالوگ محصولات', 'top-machine')));
$catalog    = CatalogService::getFeaturedProducts();
$items      = $catalog['items'];
$source     = $catalog['source'];

if (empty($items)) {
    return;
}
?>
<section id="tm-featured-products" class="tm-section tm-section--products" aria-labelledby="tm-products-heading">
    <div class="tm-container">
        <header class="tm-section-head">
            <div class="tm-section-head__text">
                <h2 id="tm-products-heading" class="tm-section-title"><?php echo esc_html($heading); ?></h2>
                <?php if ($subtitle !== '') : ?>
                    <p class="tm-section-subtitle"><?php echo esc_html($subtitle); ?></p>
                <?php endif; ?>
            </div>
            <?php if ($source === 'woocommerce' && $ctaLabel !== '') : ?>
                <a class="tm-link-more" href="<?php echo esc_url(tm_get_products_url()); ?>">
                    <span><?php echo esc_html($ctaLabel); ?></span>
                    <?php echo tm_icon('arrow-left', 16); ?>
                </a>
            <?php endif; ?>
        </header>

        <?php if ($source === 'sample') : ?>
            <p class="tm-authenticity-note">
                <?php esc_html_e('محصولات زیر به‌عنوان «محصول نمونه» جهت نمایش ساختار کاتالوگ درج شده‌اند؛ پس از ثبت محصولات واقعی در ووکامرس، اطلاعات تاییدشده به‌صورت خودکار جایگزین می‌شود.', 'top-machine'); ?>
            </p>
        <?php endif; ?>

        <div class="tm-products-grid">
            <?php foreach ($items as $prod) :
                $isSample = ! empty($prod['is_sample']);
                $hasPrice = ! empty($prod['has_price']);
                $prodName = (string) $prod['name'];
                $imgClass = 'tm-product-card__img';
                if (! empty($prod['image_pos']) && $prod['image_pos'] !== 'center center') {
                    $posSlug = sanitize_html_class(str_replace(' ', '-', (string) $prod['image_pos']));
                    $imgClass .= ' tm-img-pos--' . $posSlug;
                }
                $prodImg = tm_render_image(
                    (int) ($prod['image_id'] ?? 0),
                    'tm-card',
                    (string) ($prod['fallback_img'] ?? ''),
                    (string) ($prod['image_alt'] ?? $prodName),
                    [
                        'class'    => $imgClass,
                        'width'    => 640,
                        'height'   => 480,
                        'loading'  => 'lazy',
                        'decoding' => 'async',
                        'sizes'    => '(max-width: 767px) 100vw, (max-width: 1023px) 50vw, 25vw',
                    ]
                );
                ?>
                <article class="tm-product-card">
                    <div class="tm-product-card__media">
                        <?php if ($prodImg['html'] !== '') : ?>
                            <?php echo $prodImg['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <?php else : ?>
                            <div class="tm-product-card__placeholder" aria-hidden="true">
                                <?php echo tm_icon('gear', 36); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="tm-product-card__body">
                        <div class="tm-product-card__meta">
                            <span><?php echo esc_html((string) $prod['category']); ?></span>
                            <?php if ($isSample) : ?>
                                <span aria-hidden="true">·</span>
                                <span class="tm-product-card__sample-tag"><?php esc_html_e('محصول نمونه', 'top-machine'); ?></span>
                            <?php endif; ?>
                        </div>

                        <h3 class="tm-product-card__title">
                            <?php if (! $isSample && ! empty($prod['permalink'])) : ?>
                                <a href="<?php echo esc_url((string) $prod['permalink']); ?>"><?php echo esc_html($prodName); ?></a>
                            <?php else : ?>
                                <?php echo esc_html($prodName); ?>
                            <?php endif; ?>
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

                            <?php if (! $isSample && ! empty($prod['permalink'])) : ?>
                                <a class="tm-btn tm-btn--ghost tm-btn--sm" href="<?php echo esc_url((string) $prod['permalink']); ?>">
                                    <?php esc_html_e('مشاهده جزئیات', 'top-machine'); ?>
                                </a>
                            <?php else : ?>
                                <button
                                    type="button"
                                    class="tm-btn tm-btn--ghost tm-btn--sm"
                                    data-tm-open-inquiry="consultation"
                                    data-tm-inquiry-subject="<?php echo esc_attr($prodName); ?>"
                                >
                                    <?php esc_html_e('مشاهده جزئیات', 'top-machine'); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
