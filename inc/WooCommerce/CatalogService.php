<?php
/**
 * Top Machine — Native WooCommerce Integration & Authentic Catalog Presenter.
 *
 * Uses native WooCommerce APIs (`wc_get_products`, `WC_Product`, `product_cat`) when
 * WooCommerce is active, respecting publication status, catalog visibility, simple &
 * variable products, and HPOS compatibility.
 *
 * Reads homepage category selections/overrides and featured product selections/count
 * from HomepageRepository (backed by static front page metadata with safe fallbacks).
 *
 * Authenticity Guard:
 * - Never fabricates prices, stock counts, or technical specifications.
 * - Displays «استعلام قیمت» whenever a verified WooCommerce price is empty/unavailable.
 * - Gracefully degrades without fatal errors when WooCommerce is inactive or empty,
 *   clearly marking sample showcase entries as «محصول نمونه» / «تصویر نمایشی».
 *
 * @package TopMachine\WooCommerce
 */

declare(strict_types=1);

namespace TopMachine\WooCommerce;

use TopMachine\Homepage\HomepageRepository;
use TopMachine\Performance\VersionedCache;
use TopMachine\Security\SecurityGuard;

if (! defined('ABSPATH')) {
    exit;
}

final class CatalogService
{
    public static function register(): void
    {
        if (! self::isWooCommerceActive()) {
            return;
        }

        // Keep standard WooCommerce wrappers aligned cleanly if shop pages are visited later.
        remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
        remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
        add_action('woocommerce_before_main_content', [self::class, 'openShopWrapper'], 10);
        add_action('woocommerce_after_main_content', [self::class, 'closeShopWrapper'], 10);
    }

    public static function isWooCommerceActive(): bool
    {
        return class_exists('WooCommerce') && function_exists('wc_get_products');
    }

    public static function openShopWrapper(): void
    {
        echo '<main id="tm-main" class="tm-main tm-woo-main" role="main"><div class="tm-container">';
    }

    public static function closeShopWrapper(): void
    {
        echo '</div></main>';
    }

    /**
     * Resolve industrial product category cards, using native WooCommerce `product_cat`
     * terms as primary source when selected or matched, with optional per-card overrides.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getCategoryCards(?int $frontPageId = null): array
    {
        $catConfig  = HomepageRepository::getCategoriesData($frontPageId);
        $configured = is_array($catConfig['items'] ?? null) ? $catConfig['items'] : [];

        $wooTermsById   = [];
        $wooTermsBySlug = [];
        $wooTermsByName = [];

        if (self::isWooCommerceActive() && taxonomy_exists('product_cat')) {
            $terms = VersionedCache::remember('woo_product_cats', 600, static function (): array {
                $fetched = get_terms([
                    'taxonomy'   => 'product_cat',
                    'hide_empty' => false,
                    'exclude'    => [(int) get_option('default_product_cat', 0)],
                ]);
                return is_array($fetched) ? $fetched : [];
            });

            foreach ($terms as $term) {
                if ($term instanceof \WP_Term) {
                    $wooTermsById[(int) $term->term_id] = $term;
                    $wooTermsBySlug[$term->slug]        = $term;
                    $wooTermsByName[trim($term->name)]  = $term;
                }
            }
        }

        $cards = [];
        foreach ($configured as $idx => $item) {
            if (! is_array($item)) {
                continue;
            }

            $termId   = absint($item['term_id'] ?? 0);
            $title    = trim((string) ($item['title'] ?? ''));
            $desc     = trim((string) ($item['description'] ?? ''));
            $slug     = sanitize_title((string) ($item['slug'] ?? ''));
            $url      = trim((string) ($item['url'] ?? ''));
            $imageId  = absint($item['image_id'] ?? 0);
            $fallback = sanitize_file_name((string) ($item['fallback_img'] ?? ''));
            $featured = ! empty($item['featured']);

            $matchedTerm = null;
            if ($termId > 0 && isset($wooTermsById[$termId])) {
                $matchedTerm = $wooTermsById[$termId];
            } elseif ($slug !== '' && isset($wooTermsBySlug[$slug])) {
                $matchedTerm = $wooTermsBySlug[$slug];
            } elseif ($title !== '' && isset($wooTermsByName[$title])) {
                $matchedTerm = $wooTermsByName[$title];
            }

            $isRealTerm = false;
            if ($matchedTerm instanceof \WP_Term) {
                $isRealTerm = true;
                if ($title === '') {
                    $title = trim((string) $matchedTerm->name);
                }
                if ($url === '') {
                    $termLink = get_term_link($matchedTerm);
                    if (is_string($termLink) && $termLink !== '') {
                        $url = $termLink;
                    }
                }
                if ($imageId <= 0) {
                    $termThumb = (int) get_term_meta($matchedTerm->term_id, 'thumbnail_id', true);
                    if ($termThumb > 0) {
                        $imageId = $termThumb;
                    }
                }
                if ($desc === '' && trim((string) $matchedTerm->description) !== '') {
                    $desc = wp_trim_words(wp_strip_all_tags((string) $matchedTerm->description), 22);
                }
            }

            if ($title === '') {
                continue;
            }

            if ($url === '') {
                $url = tm_get_products_url();
            }

            $imgSize = $featured ? 'tm-category-wide' : 'tm-card';
            $img     = tm_resolve_image($imageId, $imgSize, $fallback, $title);

            $cards[] = [
                'index'           => (int) $idx,
                'term_id'         => $matchedTerm instanceof \WP_Term ? (int) $matchedTerm->term_id : 0,
                'title'           => $title,
                'description'     => $desc,
                'url'             => $url,
                'image_id'        => $imageId,
                'image_size'      => $imgSize,
                'fallback_img'    => $fallback,
                'image_url'       => $img['url'],
                'image_alt'       => $img['alt'],
                'is_illustrative' => $img['is_illustrative'],
                'featured'        => $featured,
                'is_real_term'    => $isRealTerm,
            ];
        }

        return $cards;
    }

    /**
     * Retrieve featured products strictly from WooCommerce when active & populated;
     * otherwise return clearly labeled sample entries when enabled in homepage metadata.
     *
     * @return array{source: 'woocommerce'|'sample'|'empty', items: array<int, array<string, mixed>>}
     */
    public static function getFeaturedProducts(?int $frontPageId = null): array
    {
        $config = HomepageRepository::getProductsData($frontPageId);
        $limit  = max(1, min(12, absint($config['count'] ?? 7)));

        if (self::isWooCommerceActive()) {
            $selectedIds = SecurityGuard::sanitizeIntArray($config['product_ids'] ?? []);
            $wooItems    = self::fetchRealWooCommerceProducts($selectedIds, $limit);
            if (! empty($wooItems)) {
                return [
                    'source' => 'woocommerce',
                    'items'  => $wooItems,
                ];
            }
        }

        if (! empty($config['show_samples'])) {
            return [
                'source' => 'sample',
                'items'  => array_slice(self::getSampleProductTypes(), 0, $limit),
            ];
        }

        return [
            'source' => 'empty',
            'items'  => [],
        ];
    }

    /**
     * Fetch published, catalog-visible WooCommerce products (supporting simple & variable types).
     * Preserves exact administrator-configured order when manual product IDs are selected.
     *
     * @param array<int, int> $selectedIds
     * @return array<int, array<string, mixed>>
     */
    private static function fetchRealWooCommerceProducts(array $selectedIds, int $limit): array
    {
        $cacheKey = 'woo_featured_' . $limit . '_' . implode('_', $selectedIds);

        return VersionedCache::remember($cacheKey, 300, static function () use ($selectedIds, $limit): array {
            if (! empty($selectedIds)) {
                $products = wc_get_products([
                    'status'  => 'publish',
                    'include' => $selectedIds,
                    'limit'   => count($selectedIds),
                    'return'  => 'objects',
                ]);

                if (! is_array($products) || empty($products)) {
                    return [];
                }

                $byId = [];
                foreach ($products as $product) {
                    if ($product instanceof \WC_Product && $product->is_visible()) {
                        $byId[$product->get_id()] = $product;
                    }
                }

                $presented = [];
                foreach ($selectedIds as $pid) {
                    if (isset($byId[$pid])) {
                        $presented[] = self::presentProduct($byId[$pid]);
                        if (count($presented) >= $limit) {
                            break;
                        }
                    }
                }

                return $presented;
            }

            $featuredIds = function_exists('wc_get_featured_product_ids') ? wc_get_featured_product_ids() : [];
            $args        = [
                'status' => 'publish',
                'limit'  => $limit + 6, // Over-fetch slightly to account for hidden/search-only items.
                'return' => 'objects',
            ];

            if (! empty($featuredIds)) {
                $args['include'] = array_slice(array_map('intval', $featuredIds), 0, $limit + 6);
            } else {
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
            }

            $products = wc_get_products($args);
            if (! is_array($products) || empty($products)) {
                return [];
            }

            $presented = [];
            foreach ($products as $product) {
                if (! $product instanceof \WC_Product || ! $product->is_visible()) {
                    continue;
                }

                $presented[] = self::presentProduct($product);
                if (count($presented) >= $limit) {
                    break;
                }
            }

            return $presented;
        });
    }

    /**
     * Determine whether a real WC_Product has a verified, positive price
     * (supporting both simple and variable products).
     */
    public static function hasVerifiedPrice(\WC_Product $product): bool
    {
        if ($product->is_type('variable') && $product instanceof \WC_Product_Variable) {
            $minPrice = $product->get_variation_price('min', true);
            return $minPrice !== '' && (float) $minPrice > 0;
        }

        $rawPrice = $product->get_price();
        return $rawPrice !== '' && (float) $rawPrice > 0;
    }

    /**
     * Normalize a real WC_Product (simple or variable) into a clean template DTO.
     * Never fabricates missing prices or stock claims.
     *
     * @return array<string, mixed>
     */
    public static function presentProduct(\WC_Product $product): array
    {
        $productId = $product->get_id();
        $cats      = wp_get_post_terms($productId, 'product_cat', ['fields' => 'names']);
        $catLabel  = (is_array($cats) && ! is_wp_error($cats) && ! empty($cats)) ? (string) $cats[0] : __('ماشین‌آلات بسته‌بندی', 'top-machine');

        $hasVerifiedPrice = self::hasVerifiedPrice($product);

        $shortDesc = trim(wp_strip_all_tags((string) $product->get_short_description()));
        if ($shortDesc === '') {
            $shortDesc = wp_trim_words(wp_strip_all_tags((string) $product->get_description()), 18);
        }

        $imageId  = (int) $product->get_image_id();
        $imageUrl = $imageId > 0 ? (string) wp_get_attachment_image_url($imageId, 'tm-card') : '';
        $imageAlt = $imageId > 0 ? trim((string) get_post_meta($imageId, '_wp_attachment_image_alt', true)) : '';
        if ($imageAlt === '') {
            $imageAlt = $product->get_name();
        }

        return [
            'id'              => $productId,
            'name'            => $product->get_name(),
            'category'        => $catLabel,
            'description'     => $shortDesc,
            'permalink'       => $product->get_permalink(),
            'image_id'        => $imageId,
            'fallback_img'    => '',
            'image_url'       => $imageUrl,
            'image_alt'       => $imageAlt,
            'price_html'      => $hasVerifiedPrice ? $product->get_price_html() : '',
            'has_price'       => $hasVerifiedPrice,
            'is_in_stock'     => $product->is_in_stock(),
            'is_sample'       => false,
            'is_illustrative' => false,
        ];
    }

    /**
     * Clearly labeled sample showcase for industrial product types when WooCommerce
     * is inactive or no verified product records exist yet.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function getSampleProductTypes(): array
    {
        $samples = [
            [
                'name'        => 'دستگاه چسب‌زن کارتن اتوماتیک',
                'category'    => 'دستگاه‌های چسب‌زن کارتن',
                'description' => 'مناسب برای چسب‌زنی پیوسته و هم‌راستا روی خطوط بسته‌بندی صنعتی با انتقال روان کارتن.',
                'image'       => 'hero-carton-sealer.jpg',
                'img_pos'     => 'center center',
            ],
            [
                'name'        => 'دستگاه چسب‌زن کارتن سه موتوره',
                'category'    => 'دستگاه‌های چسب‌زن کارتن',
                'description' => 'طراحی‌شده برای انتقال پایدار و چسب‌زنی یکنواخت کارتن‌های حجیم‌تر در خطوط تولید.',
                'image'       => 'hero-carton-sealer.jpg',
                'img_pos'     => 'left center',
            ],
            [
                'name'        => 'دستگاه چسب‌زن کارتن دو موتوره',
                'category'    => 'دستگاه‌های چسب‌زن کارتن',
                'description' => 'راهکاری کاربردی و کارآمد برای چسب‌زنی منظم کارتن در کارگاه‌ها و خطوط بسته‌بندی.',
                'image'       => 'engineering-line.jpg',
                'img_pos'     => 'center bottom',
            ],
            [
                'name'        => 'دستگاه چسب‌زن کوچک',
                'category'    => 'دستگاه‌های چسب‌زن کارتن',
                'description' => 'ساختار جمع‌وجور برای فضاهای محدود و بسته‌بندی دقیق کارتن‌های با ابعاد کوچک‌تر.',
                'image'       => 'about-workshop.jpg',
                'img_pos'     => 'right center',
            ],
            [
                'name'        => 'دربند بطری اتوماتیک',
                'category'    => 'ماشین‌آلات درب‌بندی بطری',
                'description' => 'بستن یکنواخت و مطمئن درب انواع بطری در امتداد خط تولید با ساختار استیل صنعتی.',
                'image'       => 'cat-bottle-capper.jpg',
                'img_pos'     => 'center center',
            ],
            [
                'name'        => 'ردیف‌کن بطری اتوماتیک',
                'category'    => 'سیستم‌های ردیف‌کن و مرتب‌سازی بطری',
                'description' => 'مرتب‌سازی خودکار بطری‌ها و هدایت پیوسته آن‌ها روی کانوایر ورودی خط بسته‌بندی.',
                'image'       => 'cat-bottle-sorter.jpg',
                'img_pos'     => 'center center',
            ],
            [
                'name'        => 'میز ترافیک گردان',
                'category'    => 'تجهیزات انتقال و میزهای ترافیک',
                'description' => 'تجمع کنترل‌شده، هدایت چرخشی و تنظیم جریان بطری و بسته‌ها در نقاط انتقال خط تولید.',
                'image'       => 'cat-rotary-table.jpg',
                'img_pos'     => 'center center',
            ],
        ];

        $result = [];
        foreach ($samples as $item) {
            $img      = tm_resolve_image(0, 'tm-card', $item['image'], $item['name'] . ' — تصویر نمایشی');
            $result[] = [
                'id'              => 0,
                'name'            => $item['name'],
                'category'        => $item['category'],
                'description'     => $item['description'],
                'permalink'       => '#tm-inquiry',
                'image_id'        => 0,
                'fallback_img'    => $item['image'],
                'image_url'       => $img['url'],
                'image_alt'       => $img['alt'],
                'image_pos'       => $item['img_pos'],
                'price_html'      => '',
                'has_price'       => false,
                'is_in_stock'     => true,
                'is_sample'       => true,
                'is_illustrative' => true,
            ];
        }

        return $result;
    }
}
