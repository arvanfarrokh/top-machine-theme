<?php
/**
 * Top Machine — Theme Setup, Native Supports, Image Sizes & Optional WooCommerce HPOS.
 *
 * @package TopMachine\Setup
 */

declare(strict_types=1);

namespace TopMachine\Setup;

if (! defined('ABSPATH')) {
    exit;
}

final class ThemeSetup
{
    public static function register(): void
    {
        add_action('after_setup_theme', [self::class, 'setup']);
        add_action('before_woocommerce_init', [self::class, 'declareWooCommerceFeatures']);
        add_filter('body_class', [self::class, 'filterBodyClasses']);
    }

    public static function setup(): void
    {
        load_theme_textdomain('top-machine', TM_DIR . '/languages');

        add_theme_support('title-tag');
        add_theme_support('post-thumbnails');
        add_post_type_support('page', 'excerpt');
        add_theme_support('automatic-feed-links');
        add_theme_support('responsive-embeds');
        add_theme_support('align-wide');
        add_theme_support('wp-block-styles');
        add_theme_support('html5', [
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'style',
            'script',
            'navigation-widgets',
        ]);
        add_theme_support('custom-logo', [
            'height'      => 56,
            'width'       => 220,
            'flex-height' => true,
            'flex-width'  => true,
        ]);

        // Native WooCommerce compatibility (safe when WooCommerce is inactive).
        add_theme_support('woocommerce', [
            'thumbnail_image_width' => 540,
            'single_image_width'    => 920,
            'product_grid'          => [
                'default_rows'    => 3,
                'min_rows'        => 2,
                'max_rows'        => 6,
                'default_columns' => 4,
                'min_columns'     => 2,
                'max_columns'     => 4,
            ],
        ]);
        add_theme_support('wc-product-gallery-zoom');
        add_theme_support('wc-product-gallery-lightbox');
        add_theme_support('wc-product-gallery-slider');

        // Crisp industrial image crops for homepage & future templates.
        add_image_size('tm-hero', 1200, 900, true);
        add_image_size('tm-category-wide', 960, 640, true);
        add_image_size('tm-card', 640, 480, true);
        add_image_size('tm-engineering', 1280, 720, true);
        add_image_size('tm-client-logo', 240, 120, false);

        register_nav_menus([
            'primary'         => __('منوی اصلی هدر', 'top-machine'),
            'footer_quick'    => __('فوتر — دسترسی سریع', 'top-machine'),
            'footer_products' => __('فوتر — محصولات صنعتی', 'top-machine'),
        ]);
    }

    /**
     * Declare full compatibility with WooCommerce High-Performance Order Storage (HPOS).
     */
    public static function declareWooCommerceFeatures(): void
    {
        if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
                'custom_order_tables',
                TM_DIR . '/functions.php',
                true
            );
        }
    }

    /**
     * @param array<int, string> $classes
     * @return array<int, string>
     */
    public static function filterBodyClasses(array $classes): array
    {
        $classes[] = 'tm-theme';
        if (is_front_page()) {
            $classes[] = 'tm-front-page';
        }
        if (class_exists('WooCommerce')) {
            $classes[] = 'tm-has-woocommerce';
        }
        return $classes;
    }
}
