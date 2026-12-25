<?php
/**
 * Top Machine — Native WooCommerce Shop & Product Archive Architecture.
 *
 * Composes the Shop, Product Category, Product Tag, and Product Taxonomy
 * archive views strictly through native WooCommerce hooks, filters, and
 * template parts — preserving WooCommerce's main query, sorting, pagination,
 * visibility rules, out-of-stock settings, simple & variable product behavior,
 * native AJAX add-to-cart, and SEO/schema ownership.
 *
 * Authenticity Guard:
 * - Never fabricates categories, prices, stock counts, ratings, or descriptions.
 * - Preserves native purchasing for verified priced products while routing
 *   inquiry-only machinery seamlessly to the global #tm-inquiry-modal.
 *
 * @package TopMachine\WooCommerce
 */

declare(strict_types=1);

namespace TopMachine\WooCommerce;

use TopMachine\Performance\VersionedCache;
use TopMachine\SEO\SeoManager;

if (! defined('ABSPATH')) {
    exit;
}

final class ShopArchiveService
{
    public static function register(): void
    {
        if (! CatalogService::isWooCommerceActive()) {
            return;
        }

        add_action('wp', [self::class, 'setupShopArchiveHooks']);
    }

    /**
     * Determine whether the current main request is a WooCommerce shop or
     * product taxonomy archive (never triggers on single product, cart, or checkout).
     */
    public static function isShopArchive(): bool
    {
        if (function_exists('is_shop') && is_shop()) {
            return true;
        }

        if (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
            return true;
        }

        return false;
    }

    /**
     * Attach shop and product archive hooks strictly on shop/taxonomy archives.
     */
    public static function setupShopArchiveHooks(): void
    {
        if (! self::isShopArchive()) {
            return;
        }

        // Remove unused sidebar hook on product archives.
        remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);

        // Semantic RTL breadcrumbs: yield to active SEO plugin when enabled to avoid
        // duplicate breadcrumb markup or BreadcrumbList JSON-LD; otherwise style WooCommerce's native trail.
        add_filter('woocommerce_breadcrumb_defaults', [self::class, 'filterBreadcrumbDefaults']);
        if (class_exists(SeoManager::class) && SeoManager::seoPluginManagesBreadcrumbs()) {
            remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
            add_action('woocommerce_before_main_content', [self::class, 'renderDelegatedBreadcrumbs'], 20);
        }

        // Factual introductory context on main shop when Shop page editor content is empty.
        add_action('woocommerce_archive_description', [self::class, 'renderDefaultShopIntro'], 15);

        // Real WooCommerce category navigation bar (above toolbar & on empty category/search views).
        add_action('woocommerce_before_shop_loop', [self::class, 'renderCategoryNavigation'], 12);
        add_action('woocommerce_no_products_found', [self::class, 'renderCategoryNavigation'], 5);

        // Toolbar wrapper around native result count (20) & catalog ordering (30).
        add_action('woocommerce_before_shop_loop', [self::class, 'openToolbar'], 15);
        add_action('woocommerce_before_shop_loop', [self::class, 'closeToolbar'], 35);

        // Align loop product cards with Top Machine's .tm-product-card component
        // while keeping native WooCommerce loop hooks & extension points intact.
        add_filter('woocommerce_post_class', [self::class, 'filterProductCardClasses'], 20, 2);

        remove_action('woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10);
        remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
        remove_action('woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10);
        remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
        remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10);
        remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5);
        remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10);

        add_action('woocommerce_before_shop_loop_item', [self::class, 'openCardMedia'], 5);
        add_action('woocommerce_before_shop_loop_item_title', [self::class, 'renderCardThumbnail'], 15);
        add_action('woocommerce_before_shop_loop_item_title', [self::class, 'closeCardMediaOpenBody'], 25);
        add_action('woocommerce_shop_loop_item_title', [self::class, 'renderCardMeta'], 5);
        add_action('woocommerce_shop_loop_item_title', [self::class, 'renderCardTitle'], 10);
        add_action('woocommerce_after_shop_loop_item_title', [self::class, 'renderCardExcerpt'], 5);
        add_action('woocommerce_after_shop_loop_item_title', [self::class, 'renderCardRating'], 8);
        add_action('woocommerce_after_shop_loop_item_title', [self::class, 'renderCardPricing'], 10);
        add_action('woocommerce_after_shop_loop_item', [self::class, 'renderCardActions'], 10);
        add_action('woocommerce_after_shop_loop_item', [self::class, 'closeCardBody'], 99);

        // RTL-friendly native pagination labels.
        add_filter('woocommerce_pagination_args', [self::class, 'filterPaginationArgs']);

        // Replace default empty-results notice with contextual industrial empty state.
        remove_action('woocommerce_no_products_found', 'wc_no_products_found', 10);
        add_action('woocommerce_no_products_found', [self::class, 'renderNoProductsState'], 10);

        // Compact engineering consultation banner below product pagination.
        add_action('woocommerce_after_shop_loop', [self::class, 'renderConsultationBanner'], 25);
    }

    /**
     * Customize WooCommerce native breadcrumb wrapper for semantic RTL markup.
     *
     * @param mixed $defaults
     * @return array<string, mixed>
     */
    public static function filterBreadcrumbDefaults(mixed $defaults): array
    {
        $args                = is_array($defaults) ? $defaults : [];
        $args['delimiter']   = '<li class="tm-breadcrumb__sep" aria-hidden="true">‹</li>';
        $args['wrap_before'] = '<nav class="tm-breadcrumb" aria-label="' . esc_attr__('مسیر صفحه', 'top-machine') . '"><ol class="tm-breadcrumb__list">';
        $args['wrap_after']  = '</ol></nav>';
        $args['before']      = '<li class="tm-breadcrumb__item">';
        $args['after']       = '</li>';
        $args['home']        = __('خانه', 'top-machine');

        return $args;
    }

    /**
     * Output SEO plugin breadcrumbs when enabled, falling back safely to native
     * WooCommerce breadcrumbs if the plugin returns empty markup.
     */
    public static function renderDelegatedBreadcrumbs(): void
    {
        if (class_exists(SeoManager::class) && SeoManager::renderPluginBreadcrumbs()) {
            return;
        }

        if (function_exists('woocommerce_breadcrumb')) {
            woocommerce_breadcrumb();
        }
    }

    /**
     * Render a restrained, factual catalog intro on the main Shop page only when
     * no custom Shop page editor content or search query is active.
     */
    public static function renderDefaultShopIntro(): void
    {
        if (! function_exists('is_shop') || ! is_shop() || is_search() || is_paged()) {
            return;
        }

        $shopPageId = function_exists('wc_get_page_id') ? (int) wc_get_page_id('shop') : 0;
        if ($shopPageId > 0) {
            $shopPost = get_post($shopPageId);
            if ($shopPost instanceof \WP_Post && trim(wp_strip_all_tags((string) $shopPost->post_content)) !== '') {
                return;
            }
        }

        echo '<div class="tm-shop-intro"><p>'
            . esc_html__('مجموعه ماشین‌آلات صنعتی و تجهیزات خطوط بسته‌بندی گروه فنی تاپ ماشین', 'top-machine')
            . '</p></div>';
    }

    /**
     * Render horizontal category navigation backed strictly by real non-empty
     * WooCommerce `product_cat` terms (with hierarchical count padding so parent
     * categories containing products only in child categories remain visible).
     */
    public static function renderCategoryNavigation(): void
    {
        if (! taxonomy_exists('product_cat')) {
            return;
        }

        $tree     = self::getHierarchicalCategories();
        $topTerms = $tree[0] ?? [];
        if (empty($topTerms)) {
            return;
        }

        $shopUrl = self::getCanonicalShopUrl();
        $queried = get_queried_object();

        $activeTermId      = 0;
        $activeAncestorIds = [];
        $childTerms        = [];

        if ($queried instanceof \WP_Term && $queried->taxonomy === 'product_cat') {
            $activeTermId      = (int) $queried->term_id;
            $activeParentId    = (int) $queried->parent;
            $rawAncestors      = get_ancestors($activeTermId, 'product_cat', 'taxonomy');
            $activeAncestorIds = is_array($rawAncestors) ? array_map('intval', $rawAncestors) : [];

            // Prefer direct non-empty children of the active term (supports 3+ level drill-down);
            // fall back to sibling subcategories when viewing a leaf subcategory.
            if (! empty($tree[$activeTermId])) {
                $childTerms = $tree[$activeTermId];
            } elseif ($activeParentId > 0 && ! empty($tree[$activeParentId])) {
                $childTerms = $tree[$activeParentId];
            }
        }

        get_template_part('template-parts/shop/category-nav', null, [
            'top_terms'           => $topTerms,
            'child_terms'         => $childTerms,
            'shop_url'            => $shopUrl,
            'is_all_active'       => function_exists('is_shop') && is_shop() && ! is_search(),
            'active_term_id'      => $activeTermId,
            'active_ancestor_ids' => $activeAncestorIds,
        ]);
    }

    public static function openToolbar(): void
    {
        if (! self::shouldRenderToolbar()) {
            return;
        }

        echo '<div class="tm-shop-toolbar">';
    }

    public static function closeToolbar(): void
    {
        if (! self::shouldRenderToolbar()) {
            return;
        }

        echo '</div>';
    }

    /**
     * Mirror WooCommerce's own result-count/ordering guard so an empty toolbar
     * wrapper is never emitted on category-only archive display modes.
     */
    private static function shouldRenderToolbar(): bool
    {
        if (! function_exists('woocommerce_products_will_display') || ! woocommerce_products_will_display()) {
            return false;
        }

        if (function_exists('wc_get_loop_prop') && ! wc_get_loop_prop('is_paginated')) {
            return false;
        }

        return true;
    }

    /**
     * Add Top Machine card classes onto native WooCommerce loop `<li>` items.
     *
     * @param mixed $classes
     * @param mixed $product
     * @return array<int, string>
     */
    public static function filterProductCardClasses(mixed $classes, mixed $product = null): array
    {
        $list = is_array($classes) ? $classes : [];
        if ($product instanceof \WC_Product) {
            $list[] = 'tm-product-card';
            $list[] = 'tm-shop-card';
        }

        return $list;
    }

    public static function openCardMedia(): void
    {
        echo '<div class="tm-product-card__media">';
    }

    /**
     * Render responsive product thumbnail using WordPress `wp_get_attachment_image`
     * (via `tm_render_image`), or a restrained industrial placeholder when missing.
     */
    public static function renderCardThumbnail(): void
    {
        $product = self::getLoopProduct();
        if (! $product instanceof \WC_Product) {
            return;
        }

        $permalink = $product->get_permalink();
        $name      = $product->get_name();
        $imageId   = (int) $product->get_image_id();
        $loopPos   = function_exists('wc_get_loop_prop') ? (int) wc_get_loop_prop('loop') : 0;
        $isLcp     = $loopPos === 1;
        $imgAttrs  = [
            'class'    => 'tm-product-card__img',
            'width'    => 640,
            'height'   => 480,
            'decoding' => $isLcp ? 'sync' : 'async',
            'sizes'    => '(max-width: 767px) 100vw, (max-width: 1023px) 50vw, (max-width: 1180px) 33vw, 25vw',
        ];
        if ($isLcp) {
            $imgAttrs['loading']       = 'eager';
            $imgAttrs['fetchpriority'] = 'high';
        } else {
            $imgAttrs['loading'] = 'lazy';
        }

        $img = tm_render_image(
            $imageId,
            'tm-card',
            '',
            $name,
            $imgAttrs
        );
        ?>
        <a class="tm-product-card__media-link" href="<?php echo esc_url($permalink); ?>" tabindex="-1" aria-hidden="true">
            <?php if ($img['html'] !== '') : ?>
                <?php echo $img['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php else : ?>
                <div class="tm-product-card__placeholder" aria-hidden="true">
                    <?php echo tm_icon('gear', 36); ?>
                </div>
            <?php endif; ?>
        </a>
        <?php
    }

    public static function closeCardMediaOpenBody(): void
    {
        echo '</div><div class="tm-product-card__body">';
    }

    /**
     * Render primary category label and authentic out-of-stock indicator only
     * when applicable. Never fabricates stock or promotional labels.
     */
    public static function renderCardMeta(): void
    {
        $product = self::getLoopProduct();
        if (! $product instanceof \WC_Product) {
            return;
        }

        $categoryName = self::getPrimaryCategoryName($product);
        $isOutOfStock = ! $product->is_in_stock();

        if ($categoryName === '' && ! $isOutOfStock) {
            return;
        }
        ?>
        <div class="tm-product-card__meta">
            <?php if ($categoryName !== '') : ?>
                <span><?php echo esc_html($categoryName); ?></span>
            <?php endif; ?>

            <?php if ($isOutOfStock) : ?>
                <?php if ($categoryName !== '') : ?>
                    <span aria-hidden="true">·</span>
                <?php endif; ?>
                <span class="tm-shop-card__stock-out"><?php esc_html_e('ناموجود', 'top-machine'); ?></span>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render accessible linked `<h2>` product title preserving WooCommerce's
     * standard `.woocommerce-loop-product__title` class.
     */
    public static function renderCardTitle(): void
    {
        $product = self::getLoopProduct();
        if (! $product instanceof \WC_Product) {
            return;
        }
        ?>
        <h2 class="woocommerce-loop-product__title tm-product-card__title">
            <a href="<?php echo esc_url($product->get_permalink()); ?>">
                <?php echo esc_html($product->get_name()); ?>
            </a>
        </h2>
        <?php
    }

    /**
     * Render concise factual excerpt derived strictly from the product's own
     * short description (or trimmed description fallback).
     */
    public static function renderCardExcerpt(): void
    {
        $product = self::getLoopProduct();
        if (! $product instanceof \WC_Product) {
            return;
        }

        $excerpt = trim(wp_strip_all_tags((string) $product->get_short_description()));
        if ($excerpt === '') {
            $excerpt = trim(wp_strip_all_tags((string) $product->get_description()));
        }

        if ($excerpt === '') {
            return;
        }

        $trimmed = wp_trim_words($excerpt, 16);
        ?>
        <p class="tm-product-card__desc"><?php echo esc_html($trimmed); ?></p>
        <?php
    }

    /**
     * Render native WooCommerce star rating only when verified customer reviews exist.
     */
    public static function renderCardRating(): void
    {
        $product = self::getLoopProduct();
        if (! $product instanceof \WC_Product || (int) $product->get_review_count() <= 0) {
            return;
        }

        woocommerce_template_loop_rating();
    }

    /**
     * Render authentic pricing: native WooCommerce price HTML when a verified
     * positive price exists, or «قیمت: تماس بگیرید / استعلام قیمت» otherwise.
     */
    public static function renderCardPricing(): void
    {
        $product = self::getLoopProduct();
        if (! $product instanceof \WC_Product) {
            return;
        }

        $hasVerifiedPrice = CatalogService::hasVerifiedPrice($product);
        ?>
        <div class="tm-product-card__pricing">
            <?php if ($hasVerifiedPrice) : ?>
                <div class="tm-product-card__price">
                    <?php woocommerce_template_loop_price(); ?>
                </div>
            <?php else : ?>
                <span class="tm-product-card__price-inquiry">
                    <?php esc_html_e('قیمت: تماس بگیرید / استعلام قیمت', 'top-machine'); ?>
                </span>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render card actions strictly respecting the commerce distinction:
     * 1. Verified priced & purchasable simple/variable/external products preserve
     *    native `woocommerce_template_loop_add_to_cart()` (AJAX add-to-cart for
     *    in-stock simple products; native option link for variable products).
     * 2. Inquiry-only or out-of-stock products route to `#tm-inquiry-modal`
     *    prefilled with product name and SKU alongside the product details link.
     */
    public static function renderCardActions(): void
    {
        $product = self::getLoopProduct();
        if (! $product instanceof \WC_Product) {
            return;
        }

        $hasVerifiedPrice = CatalogService::hasVerifiedPrice($product);
        $permalink        = $product->get_permalink();
        $subject          = self::buildInquirySubject($product);

        $isPurchasableSimple   = $hasVerifiedPrice && $product->is_type('simple') && $product->is_purchasable() && $product->is_in_stock();
        $isPurchasableVariable = $hasVerifiedPrice && $product->is_type('variable') && $product->is_purchasable() && $product->is_in_stock();
        $isExternalPriced      = $hasVerifiedPrice
            && $product->is_type('external')
            && $product instanceof \WC_Product_External
            && trim((string) $product->get_product_url()) !== '';
        ?>
        <div class="tm-product-card__actions">
            <?php if ($isPurchasableSimple || $isExternalPriced) : ?>
                <?php woocommerce_template_loop_add_to_cart(); ?>
                <a class="tm-btn tm-btn--ghost tm-btn--sm" href="<?php echo esc_url($permalink); ?>">
                    <?php esc_html_e('مشاهده جزئیات', 'top-machine'); ?>
                </a>
            <?php elseif ($isPurchasableVariable) : ?>
                <?php woocommerce_template_loop_add_to_cart(); ?>
                <button
                    type="button"
                    class="tm-btn tm-btn--ghost tm-btn--sm"
                    data-tm-open-inquiry="price_inquiry"
                    data-tm-inquiry-subject="<?php echo esc_attr($subject); ?>"
                >
                    <?php esc_html_e('استعلام قیمت', 'top-machine'); ?>
                </button>
            <?php else : ?>
                <button
                    type="button"
                    class="tm-btn tm-btn--primary tm-btn--sm"
                    data-tm-open-inquiry="price_inquiry"
                    data-tm-inquiry-subject="<?php echo esc_attr($subject); ?>"
                >
                    <?php esc_html_e('استعلام قیمت', 'top-machine'); ?>
                </button>
                <a class="tm-btn tm-btn--ghost tm-btn--sm" href="<?php echo esc_url($permalink); ?>">
                    <?php esc_html_e('مشاهده جزئیات', 'top-machine'); ?>
                </a>
            <?php endif; ?>
        </div>
        <?php
    }

    public static function closeCardBody(): void
    {
        echo '</div>';
    }

    /**
     * Set clean RTL previous/next labels on WooCommerce native pagination.
     *
     * @param mixed $args
     * @return array<string, mixed>
     */
    public static function filterPaginationArgs(mixed $args): array
    {
        $pagination              = is_array($args) ? $args : [];
        $pagination['prev_text'] = '<span aria-hidden="true">&rarr;</span><span class="screen-reader-text">' . esc_html__('صفحه قبلی', 'top-machine') . '</span>';
        $pagination['next_text'] = '<span aria-hidden="true">&larr;</span><span class="screen-reader-text">' . esc_html__('صفحه بعدی', 'top-machine') . '</span>';

        return $pagination;
    }

    /**
     * Render contextual empty-catalog or no-results state.
     */
    public static function renderNoProductsState(): void
    {
        $queried    = get_queried_object();
        $isTaxonomy = function_exists('is_product_taxonomy') && is_product_taxonomy();

        get_template_part('template-parts/shop/no-products', null, [
            'is_search'   => is_search(),
            'search_term' => is_search() ? trim((string) get_search_query()) : '',
            'is_taxonomy' => $isTaxonomy,
            'term_name'   => ($isTaxonomy && $queried instanceof \WP_Term) ? (string) $queried->name : '',
            'shop_url'    => self::getCanonicalShopUrl(),
        ]);
    }

    /**
     * Render compact engineering consultation banner below product pagination.
     */
    public static function renderConsultationBanner(): void
    {
        $queried = get_queried_object();
        $subject = __('مشاوره انتخاب ماشین‌آلات بسته‌بندی', 'top-machine');

        if ($queried instanceof \WP_Term && trim((string) $queried->name) !== '') {
            $subject = sprintf(
                /* translators: %s: Product category or tag name */
                __('مشاوره تخصصی — %s', 'top-machine'),
                trim((string) $queried->name)
            );
        }

        get_template_part('template-parts/shop/consultation-banner', null, [
            'subject' => $subject,
        ]);
    }

    /**
     * Safely retrieve the active loop WC_Product instance.
     */
    private static function getLoopProduct(): ?\WC_Product
    {
        global $product;

        if ($product instanceof \WC_Product) {
            return $product;
        }

        $postId = get_the_ID();
        if (is_int($postId) && $postId > 0 && function_exists('wc_get_product')) {
            $resolved = wc_get_product($postId);
            if ($resolved instanceof \WC_Product) {
                return $resolved;
            }
        }

        return null;
    }

    /**
     * Resolve all non-empty WooCommerce product categories grouped by parent ID
     * in a single cached query with `pad_counts => true` so parent categories
     * whose products live only inside subcategories are preserved with accurate counts.
     *
     * @return array<int, array<int, \WP_Term>>
     */
    private static function getHierarchicalCategories(): array
    {
        return VersionedCache::remember('woo_shop_cat_tree', 600, static function (): array {
            $defaultCatId = (int) get_option('default_product_cat', 0);
            $terms        = get_terms([
                'taxonomy'   => 'product_cat',
                'hide_empty' => true,
                'pad_counts' => true,
                'orderby'    => 'menu_order',
                'order'      => 'ASC',
            ]);

            if (! is_array($terms)) {
                return [];
            }

            $byParent = [];
            foreach ($terms as $term) {
                if (! $term instanceof \WP_Term) {
                    continue;
                }
                if ($defaultCatId > 0 && (int) $term->term_id === $defaultCatId) {
                    continue;
                }
                if ((int) $term->count <= 0) {
                    continue;
                }

                $parentId              = (int) $term->parent;
                $byParent[$parentId][] = $term;
            }

            return $byParent;
        });
    }

    /**
     * Resolve canonical WooCommerce Shop archive URL (never returns a fragment URL).
     */
    private static function getCanonicalShopUrl(): string
    {
        if (function_exists('wc_get_page_permalink')) {
            $shopUrl = trim((string) wc_get_page_permalink('shop'));
            if ($shopUrl !== '' && ! str_contains($shopUrl, '#')) {
                return $shopUrl;
            }
        }

        $archiveLink = get_post_type_archive_link('product');
        return is_string($archiveLink) ? $archiveLink : '';
    }

    /**
     * Resolve primary non-default category name for a loop product using
     * WordPress's primed post-term cache (`get_the_terms`) to avoid N+1 queries.
     */
    private static function getPrimaryCategoryName(\WC_Product $product): string
    {
        $terms = get_the_terms($product->get_id(), 'product_cat');
        if (! is_array($terms) || empty($terms)) {
            return '';
        }

        $defaultCatId = (int) get_option('default_product_cat', 0);
        $selected     = null;

        foreach ($terms as $term) {
            if (! $term instanceof \WP_Term) {
                continue;
            }
            if ($defaultCatId > 0 && (int) $term->term_id === $defaultCatId && count($terms) > 1) {
                continue;
            }
            if ($selected === null || (int) $term->parent > 0) {
                $selected = $term;
                if ((int) $term->parent > 0) {
                    break;
                }
            }
        }

        return ($selected instanceof \WP_Term) ? (string) $selected->name : '';
    }

    /**
     * Build inquiry subject consistently with SingleProductService (`Name (SKU)`).
     */
    private static function buildInquirySubject(\WC_Product $product): string
    {
        $name = trim((string) $product->get_name());
        $sku  = trim((string) $product->get_sku());

        return $sku !== '' ? sprintf('%s (%s)', $name, $sku) : $name;
    }
}
