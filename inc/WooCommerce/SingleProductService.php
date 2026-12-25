<?php
/**
 * Top Machine — Native WooCommerce Single Product Page Architecture.
 *
 * Composes the industrial B2B Single Product Page strictly through native
 * WooCommerce hooks, filters, and reusable template parts — preserving full
 * compatibility with WooCommerce core updates, HPOS, simple & variable products,
 * native gallery (zoom, lightbox, slider), native tabs, structured data, and
 * third-party SEO/catalog plugins.
 *
 * Authenticity Guard:
 * - Never fabricates prices, stock levels, SKUs, technical attributes,
 *   certifications, warranties, or fallback related products.
 * - Preserves native purchasing for verified priced products while offering
 *   direct B2B technical consultation & price inquiry through the existing
 *   global #tm-inquiry-modal workflow.
 *
 * @package TopMachine\WooCommerce
 */

declare(strict_types=1);

namespace TopMachine\WooCommerce;

use TopMachine\SEO\SeoManager;

if (! defined('ABSPATH')) {
    exit;
}

final class SingleProductService
{
    public static function register(): void
    {
        if (! CatalogService::isWooCommerceActive()) {
            return;
        }

        add_action('wp', [self::class, 'setupSingleProductHooks']);
    }

    /**
     * Attach single-product layout, breadcrumb, conversion, tab, and related
     * product hooks strictly when viewing a single WooCommerce product.
     */
    public static function setupSingleProductHooks(): void
    {
        if (! function_exists('is_product') || ! is_product()) {
            return;
        }

        // Remove unused sidebar hook on single product pages.
        remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);

        // Section A — Semantic RTL Breadcrumbs: yield to active SEO plugin when enabled
        // to prevent duplicate breadcrumb markup or BreadcrumbList JSON-LD.
        add_filter('woocommerce_breadcrumb_defaults', [self::class, 'filterBreadcrumbDefaults']);
        add_filter('woocommerce_get_breadcrumb', [self::class, 'filterBreadcrumbTrail'], 20, 2);
        if (class_exists(SeoManager::class) && SeoManager::seoPluginManagesBreadcrumbs()) {
            remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
            add_action('woocommerce_before_main_content', [self::class, 'renderDelegatedBreadcrumbs'], 20);
        }

        // Section B — Main 2-column industrial showcase wrapper & LCP optimization.
        add_filter('woocommerce_gallery_image_html_attachment_image_params', [self::class, 'optimizeGalleryImageParams'], 10, 4);
        add_action('woocommerce_before_single_product_summary', [self::class, 'openHeroWrapper'], 1);
        add_action('woocommerce_before_single_product_summary', [self::class, 'openGalleryColumn'], 5);
        add_action('woocommerce_before_single_product_summary', [self::class, 'closeGalleryColumn'], 30);
        add_action('woocommerce_after_single_product_summary', [self::class, 'closeHeroWrapper'], 1);

        // Re-compose the summary column in industrial B2B hierarchy while keeping
        // native title (5), rating (10), and sharing (50) hooks intact.
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_price', 10);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40);

        add_action('woocommerce_single_product_summary', [self::class, 'renderSummaryTopMeta'], 3);
        add_action('woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 15);
        add_action('woocommerce_single_product_summary', [self::class, 'renderKeyHighlights'], 18);
        add_action('woocommerce_single_product_summary', [self::class, 'renderConversionPanel'], 22);
        add_action('woocommerce_single_product_summary', [self::class, 'renderTrustStrip'], 42);
        add_action('woocommerce_single_product_summary', [self::class, 'renderSecondaryMeta'], 45);

        // Sections E & F — Native WooCommerce product tabs & specification table.
        add_filter('woocommerce_product_tabs', [self::class, 'filterProductTabs'], 20);
        add_filter('woocommerce_product_description_heading', '__return_empty_string');
        add_filter('woocommerce_product_additional_information_heading', '__return_empty_string');

        // Section G — Contextual engineering consultation banner.
        add_action('woocommerce_after_single_product_summary', [self::class, 'renderConsultationBanner'], 18);

        // Section H — Related products using Top Machine's .tm-product-card grid.
        remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20);
        add_action('woocommerce_after_single_product_summary', [self::class, 'renderRelatedProducts'], 25);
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
     * Ensure the «محصولات» catalog link appears cleanly in the product breadcrumb
     * trail when WooCommerce does not already prepend the shop archive crumb.
     *
     * @param mixed $crumbs
     * @param mixed $breadcrumb
     * @return array<int, array{0: string, 1: string}>
     */
    public static function filterBreadcrumbTrail(mixed $crumbs, mixed $breadcrumb = null): array
    {
        if (! is_array($crumbs) || count($crumbs) < 2) {
            return is_array($crumbs) ? $crumbs : [];
        }

        $productsUrl = tm_get_products_url();
        if ($productsUrl === '' || str_contains($productsUrl, '#')) {
            return $crumbs;
        }

        $normalizedTarget = untrailingslashit($productsUrl);
        foreach ($crumbs as $crumb) {
            if (is_array($crumb) && isset($crumb[1]) && untrailingslashit((string) $crumb[1]) === $normalizedTarget) {
                return $crumbs;
            }
        }

        $shopLabel = __('محصولات', 'top-machine');
        array_splice($crumbs, 1, 0, [[$shopLabel, $productsUrl]]);

        return $crumbs;
    }

    /**
     * Optimize above-the-fold main gallery image for LCP while keeping secondary
     * gallery images lazy-loaded.
     *
     * @param mixed $attrs
     * @param mixed $attachmentId
     * @param mixed $imageSize
     * @param mixed $mainImage
     * @return array<string, mixed>
     */
    public static function optimizeGalleryImageParams(
        mixed $attrs,
        mixed $attachmentId = 0,
        mixed $imageSize = '',
        mixed $mainImage = false
    ): array {
        $params = is_array($attrs) ? $attrs : [];

        if ((bool) $mainImage) {
            $params['loading']       = 'eager';
            $params['fetchpriority'] = 'high';
            $params['decoding']      = 'sync';
        } else {
            $params['loading']  = 'lazy';
            $params['decoding'] = 'async';
        }

        return $params;
    }

    public static function openHeroWrapper(): void
    {
        echo '<section class="tm-product-hero" aria-label="' . esc_attr__('معرفی محصول', 'top-machine') . '">';
    }

    public static function openGalleryColumn(): void
    {
        echo '<div class="tm-product-hero__gallery">';
    }

    public static function closeGalleryColumn(): void
    {
        echo '</div>';
    }

    public static function closeHeroWrapper(): void
    {
        echo '</section>';
    }

    /**
     * Render compact category kicker and authentic SKU (only if present).
     */
    public static function renderSummaryTopMeta(): void
    {
        $product = self::getCurrentProduct();
        if (! $product instanceof \WC_Product) {
            return;
        }

        $primaryCat = self::getPrimaryCategory($product);
        $sku        = trim((string) $product->get_sku());

        if ($primaryCat === null && $sku === '') {
            return;
        }
        ?>
        <div class="tm-product-top-meta product_meta">
            <?php if ($primaryCat !== null) : ?>
                <a class="tm-product-top-meta__cat" href="<?php echo esc_url($primaryCat['url']); ?>">
                    <?php echo esc_html($primaryCat['name']); ?>
                </a>
            <?php endif; ?>

            <?php if ($sku !== '') : ?>
                <span class="tm-product-sku sku_wrapper">
                    <span class="tm-product-sku__label"><?php esc_html_e('کد محصول:', 'top-machine'); ?></span>
                    <span class="tm-product-sku__value sku tm-latin-num" dir="ltr"><?php echo esc_html($sku); ?></span>
                </span>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render up to 4 compact technical highlights derived strictly from visible
     * native WooCommerce product attributes. Outputs nothing if none exist.
     */
    public static function renderKeyHighlights(): void
    {
        $product = self::getCurrentProduct();
        if (! $product instanceof \WC_Product) {
            return;
        }

        $attributes = $product->get_attributes();
        if (empty($attributes) || ! is_array($attributes)) {
            return;
        }

        $highlights = [];
        foreach ($attributes as $attribute) {
            if (! $attribute instanceof \WC_Product_Attribute || ! $attribute->get_visible()) {
                continue;
            }

            $attrName = (string) $attribute->get_name();
            if ($attrName === '') {
                continue;
            }

            $label = trim(wp_strip_all_tags((string) wc_attribute_label($attrName, $product)));
            $value = trim(wp_strip_all_tags((string) $product->get_attribute($attrName)));

            if ($label === '' || $value === '') {
                continue;
            }

            $highlights[] = [
                'label' => $label,
                'value' => $value,
            ];

            if (count($highlights) >= 4) {
                break;
            }
        }

        if (empty($highlights)) {
            return;
        }
        ?>
        <div class="tm-product-highlights" aria-label="<?php esc_attr_e('مشخصات کلیدی محصول', 'top-machine'); ?>">
            <dl class="tm-product-highlights__grid">
                <?php foreach ($highlights as $item) : ?>
                    <div class="tm-product-highlights__item">
                        <dt class="tm-product-highlights__label"><?php echo esc_html($item['label']); ?></dt>
                        <dd class="tm-product-highlights__value"><?php echo esc_html($item['value']); ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </div>
        <?php
    }

    /**
     * Render Section C — Dual-mode industrial Pricing & Conversion Panel.
     *
     * Case 1 (Verified price & purchasable — simple or variable):
     *   Preserves native WooCommerce price + native add-to-cart / variation form,
     *   accompanied by secondary technical consultation & direct contact actions.
     *
     * Case 2 (No verified price or non-purchasable):
     *   Displays authentic «قیمت: تماس بگیرید / استعلام قیمت» with primary CTA
     *   opening the global #tm-inquiry-modal prefilled with product name & SKU,
     *   plus direct call and optional configured WhatsApp link.
     */
    public static function renderConversionPanel(): void
    {
        $product = self::getCurrentProduct();
        if (! $product instanceof \WC_Product) {
            return;
        }

        $hasVerifiedPrice = CatalogService::hasVerifiedPrice($product);
        $isPurchasable    = self::isProductPurchasable($product, $hasVerifiedPrice);
        $subject          = self::buildInquirySubject($product);
        $phoneDisplay     = trim((string) tm_option('contact_phone', '09124197921'));
        $phoneHref        = $phoneDisplay !== '' ? tm_build_tel_uri($phoneDisplay) : '';
        $whatsappUrl      = trim((string) tm_option('whatsapp_url', ''));
        ?>
        <div class="tm-product-conversion <?php echo $isPurchasable ? 'tm-product-conversion--priced' : 'tm-product-conversion--inquiry'; ?>">
            <?php if ($isPurchasable) : ?>
                <div class="tm-product-conversion__commerce">
                    <div class="tm-product-conversion__price-row">
                        <span class="tm-product-conversion__price-label"><?php esc_html_e('قیمت:', 'top-machine'); ?></span>
                        <?php woocommerce_template_single_price(); ?>
                    </div>

                    <div class="tm-product-conversion__cart-wrap">
                        <?php woocommerce_template_single_add_to_cart(); ?>
                    </div>
                </div>

                <div class="tm-product-conversion__consult">
                    <button
                        type="button"
                        class="tm-btn tm-btn--outline-navy tm-btn--sm"
                        data-tm-open-inquiry="price_inquiry"
                        data-tm-inquiry-subject="<?php echo esc_attr($subject); ?>"
                        data-tm-product-base-subject="<?php echo esc_attr($subject); ?>"
                    >
                        <?php echo tm_icon('consult', 17); ?>
                        <span><?php esc_html_e('استعلام قیمت و مشاوره فنی', 'top-machine'); ?></span>
                    </button>

                    <?php if ($phoneDisplay !== '' && $phoneHref !== '') : ?>
                        <a class="tm-btn tm-btn--ghost tm-btn--sm" href="<?php echo esc_url($phoneHref); ?>">
                            <?php echo tm_icon('phone', 16); ?>
                            <span class="tm-latin-num" dir="ltr"><?php echo esc_html($phoneDisplay); ?></span>
                        </a>
                    <?php endif; ?>

                    <?php if ($whatsappUrl !== '') : ?>
                        <a
                            class="tm-btn tm-btn--ghost tm-btn--sm"
                            href="<?php echo esc_url($whatsappUrl); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <?php echo tm_icon('whatsapp', 16); ?>
                            <span><?php esc_html_e('واتساپ', 'top-machine'); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            <?php else : ?>
                <div class="tm-product-conversion__inquiry-head">
                    <span class="tm-product-conversion__price-label"><?php esc_html_e('قیمت:', 'top-machine'); ?></span>
                    <strong class="tm-product-conversion__inquiry-status">
                        <?php esc_html_e('تماس بگیرید / استعلام قیمت', 'top-machine'); ?>
                    </strong>
                </div>

                <div class="tm-product-conversion__primary-cta">
                    <button
                        type="button"
                        class="tm-btn tm-btn--primary tm-btn--lg tm-btn--full"
                        data-tm-open-inquiry="price_inquiry"
                        data-tm-inquiry-subject="<?php echo esc_attr($subject); ?>"
                        data-tm-product-base-subject="<?php echo esc_attr($subject); ?>"
                    >
                        <?php echo tm_icon('consult', 18); ?>
                        <span><?php esc_html_e('استعلام قیمت و مشاوره فنی', 'top-machine'); ?></span>
                    </button>
                </div>

                <?php if (($phoneDisplay !== '' && $phoneHref !== '') || $whatsappUrl !== '') : ?>
                    <div class="tm-product-conversion__direct">
                        <?php if ($phoneDisplay !== '' && $phoneHref !== '') : ?>
                            <a class="tm-btn tm-btn--outline-navy tm-btn--sm" href="<?php echo esc_url($phoneHref); ?>">
                                <?php echo tm_icon('phone', 16); ?>
                                <span><?php esc_html_e('تماس مستقیم:', 'top-machine'); ?></span>
                                <span class="tm-latin-num" dir="ltr"><?php echo esc_html($phoneDisplay); ?></span>
                            </a>
                        <?php endif; ?>

                        <?php if ($whatsappUrl !== '') : ?>
                            <a
                                class="tm-btn tm-btn--ghost tm-btn--sm"
                                href="<?php echo esc_url($whatsappUrl); ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <?php echo tm_icon('whatsapp', 16); ?>
                                <span><?php esc_html_e('گفتگو در واتساپ', 'top-machine'); ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render Section D — Compact factual trust strip aligned strictly with
     * Top Machine's verified brand capabilities.
     */
    public static function renderTrustStrip(): void
    {
        $items = [
            [
                'icon'  => 'gear',
                'label' => __('ساخت صنعتی', 'top-machine'),
            ],
            [
                'icon'  => 'consult',
                'label' => __('مشاوره فنی پیش از خرید', 'top-machine'),
            ],
            [
                'icon'  => 'support',
                'label' => __('پشتیبانی تخصصی', 'top-machine'),
            ],
        ];
        ?>
        <ul class="tm-product-trust" aria-label="<?php esc_attr_e('مزایای خرید از تاپ ماشین', 'top-machine'); ?>">
            <?php foreach ($items as $item) : ?>
                <li class="tm-product-trust__item">
                    <span class="tm-product-trust__icon" aria-hidden="true">
                        <?php echo tm_icon($item['icon'], 18); ?>
                    </span>
                    <span><?php echo esc_html($item['label']); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php
    }

    /**
     * Render secondary product tags / additional categories only when present,
     * avoiding redundant repetition of the primary category and SKU.
     */
    public static function renderSecondaryMeta(): void
    {
        $product = self::getCurrentProduct();
        if (! $product instanceof \WC_Product) {
            return;
        }

        $productId = $product->get_id();
        $rawTags   = wc_get_product_tag_list($productId, '، ');
        $tagsHtml  = is_string($rawTags) ? trim($rawTags) : '';
        $catTerms  = wp_get_post_terms($productId, 'product_cat');
        $rawCats   = is_array($catTerms) && ! is_wp_error($catTerms) && count($catTerms) > 1
            ? wc_get_product_category_list($productId, '، ')
            : '';
        $extraCats = is_string($rawCats) ? trim($rawCats) : '';

        if ($tagsHtml === '' && $extraCats === '') {
            return;
        }
        ?>
        <div class="tm-product-secondary-meta">
            <?php if ($extraCats !== '') : ?>
                <div class="tm-product-secondary-meta__row">
                    <span class="tm-product-secondary-meta__label"><?php esc_html_e('دسته‌بندی‌ها:', 'top-machine'); ?></span>
                    <span class="tm-product-secondary-meta__links"><?php echo wp_kses_post($extraCats); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($tagsHtml !== '') : ?>
                <div class="tm-product-secondary-meta__row">
                    <span class="tm-product-secondary-meta__label"><?php esc_html_e('برچسب‌ها:', 'top-machine'); ?></span>
                    <span class="tm-product-secondary-meta__links"><?php echo wp_kses_post($tagsHtml); ?></span>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Refine native WooCommerce product tabs with clear Persian industrial labels
     * and suppress empty tabs while preserving all third-party plugin tabs.
     *
     * @param mixed $tabs
     * @return array<string, array<string, mixed>>
     */
    public static function filterProductTabs(mixed $tabs): array
    {
        $resolvedTabs = is_array($tabs) ? $tabs : [];
        $product      = self::getCurrentProduct();
        if (! $product instanceof \WC_Product) {
            return $resolvedTabs;
        }

        $tabs = $resolvedTabs;

        if (isset($tabs['description'])) {
            $descPlain = trim(wp_strip_all_tags((string) $product->get_description()));
            if ($descPlain === '') {
                unset($tabs['description']);
            } else {
                $tabs['description']['title'] = __('معرفی فنی', 'top-machine');
            }
        }

        if (isset($tabs['additional_information'])) {
            $tabs['additional_information']['title'] = __('مشخصات فنی', 'top-machine');
        }

        if (isset($tabs['reviews'])) {
            $reviewCount = (int) $product->get_review_count();
            if (! comments_open($product->get_id()) && $reviewCount === 0) {
                unset($tabs['reviews']);
            } else {
                $tabs['reviews']['title'] = $reviewCount > 0
                    ? sprintf(
                        /* translators: %d: review count */
                        __('دیدگاه‌ها (%d)', 'top-machine'),
                        $reviewCount
                    )
                    : __('دیدگاه‌ها', 'top-machine');
            }
        }

        return $tabs;
    }

    /**
     * Render Section G — Compact Engineering Consultation Banner.
     */
    public static function renderConsultationBanner(): void
    {
        $product = self::getCurrentProduct();
        if (! $product instanceof \WC_Product) {
            return;
        }

        get_template_part('template-parts/product/consultation-banner', null, [
            'product_name' => $product->get_name(),
            'subject'      => self::buildInquirySubject($product),
        ]);
    }

    /**
     * Render Section H — Related Products reusing Top Machine's .tm-product-card
     * markup and CatalogService::presentProduct(). Hides cleanly when empty.
     */
    public static function renderRelatedProducts(): void
    {
        $product = self::getCurrentProduct();
        if (! $product instanceof \WC_Product || ! function_exists('wc_get_related_products')) {
            return;
        }

        $productId  = $product->get_id();
        $relatedIds = wc_get_related_products($productId, 8);
        if (empty($relatedIds) || ! is_array($relatedIds)) {
            return;
        }

        $items = [];
        foreach ($relatedIds as $relId) {
            $relId = absint($relId);
            if ($relId <= 0 || $relId === $productId) {
                continue;
            }

            $relProduct = wc_get_product($relId);
            if (
                ! $relProduct instanceof \WC_Product
                || $relProduct->get_status() !== 'publish'
                || ! $relProduct->is_visible()
            ) {
                continue;
            }

            $items[] = CatalogService::presentProduct($relProduct);
            if (count($items) >= 4) {
                break;
            }
        }

        if (empty($items)) {
            return;
        }

        get_template_part('template-parts/product/related-products', null, [
            'items'    => $items,
            'shop_url' => tm_get_products_url(),
        ]);
    }

    /**
     * Safely retrieve the active WC_Product instance for the current request.
     */
    private static function getCurrentProduct(): ?\WC_Product
    {
        global $product;

        if ($product instanceof \WC_Product) {
            return $product;
        }

        $postId = get_queried_object_id();
        if ($postId > 0 && function_exists('wc_get_product')) {
            $resolved = wc_get_product($postId);
            if ($resolved instanceof \WC_Product) {
                return $resolved;
            }
        }

        return null;
    }

    /**
     * Determine whether the product supports active WooCommerce purchasing
     * (verified price + purchasable status, handling both simple & variable types).
     */
    private static function isProductPurchasable(\WC_Product $product, bool $hasVerifiedPrice): bool
    {
        if (! $hasVerifiedPrice) {
            return false;
        }

        if ($product->is_type('external')) {
            return true;
        }

        return $product->is_purchasable();
    }

    /**
     * Build a clean, readable inquiry subject prefilled with product name & SKU.
     */
    public static function buildInquirySubject(\WC_Product $product): string
    {
        $name = trim((string) $product->get_name());
        $sku  = trim((string) $product->get_sku());

        if ($sku !== '') {
            return sprintf('%s (%s)', $name, $sku);
        }

        return $name;
    }

    /**
     * Resolve the primary product category (preferring the deepest non-default term).
     *
     * @return array{name: string, url: string}|null
     */
    private static function getPrimaryCategory(\WC_Product $product): ?array
    {
        $terms = wp_get_post_terms($product->get_id(), 'product_cat');
        if (! is_array($terms) || is_wp_error($terms) || empty($terms)) {
            return null;
        }

        $defaultCatId = (int) get_option('default_product_cat', 0);
        $selected     = null;

        foreach ($terms as $term) {
            if (! $term instanceof \WP_Term) {
                continue;
            }
            if ((int) $term->term_id === $defaultCatId && count($terms) > 1) {
                continue;
            }
            if ($selected === null || (int) $term->parent > 0) {
                $selected = $term;
                if ((int) $term->parent > 0) {
                    break;
                }
            }
        }

        if (! $selected instanceof \WP_Term) {
            return null;
        }

        $link = get_term_link($selected);
        if (! is_string($link) || $link === '') {
            return null;
        }

        return [
            'name' => (string) $selected->name,
            'url'  => $link,
        ];
    }
}
