<?php
/**
 * Top Machine — Asset Manager (Typography, Industrial Design System & Vanilla JS).
 *
 * Enqueues local self-hosted Vazirmatn typography, semantic stylesheets, and deferred
 * vanilla JavaScript with zero external font requests, jQuery, or framework bloat.
 *
 * @package TopMachine\Setup
 */

declare(strict_types=1);

namespace TopMachine\Setup;

if (! defined('ABSPATH')) {
    exit;
}

final class Assets
{
    public static function register(): void
    {
        add_action('wp_enqueue_scripts', [self::class, 'enqueueFrontend'], 20);
        add_action('init', [self::class, 'cleanupEmojiAssets']);
    }

    public static function enqueueFrontend(): void
    {
        $designDeps    = [];
        $localFontPath = TM_DIR . '/assets/fonts/vazirmatn.css';
        if (file_exists($localFontPath)) {
            wp_enqueue_style(
                'tm-fonts',
                TM_URI . '/assets/fonts/vazirmatn.css',
                [],
                TM_VERSION
            );
            $designDeps[] = 'tm-fonts';
        }

        wp_enqueue_style(
            'tm-design-system',
            TM_URI . '/assets/css/top-machine.css',
            $designDeps,
            TM_VERSION
        );

        if (
            class_exists('WooCommerce')
            && function_exists('is_woocommerce')
            && (is_woocommerce() || is_cart() || is_checkout() || is_account_page())
        ) {
            wp_enqueue_style(
                'tm-woocommerce',
                TM_URI . '/assets/css/woocommerce.css',
                ['tm-design-system'],
                TM_VERSION
            );

            if (
                (function_exists('is_shop') && is_shop())
                || (function_exists('is_product_taxonomy') && is_product_taxonomy())
            ) {
                wp_enqueue_style(
                    'tm-woocommerce-shop',
                    TM_URI . '/assets/css/woocommerce-shop.css',
                    ['tm-design-system', 'tm-woocommerce'],
                    TM_VERSION
                );
            }

            if (function_exists('is_product') && is_product()) {
                wp_enqueue_script(
                    'tm-woocommerce-product',
                    TM_URI . '/assets/js/woocommerce-product.js',
                    [],
                    TM_VERSION,
                    [
                        'in_footer' => true,
                        'strategy'  => 'defer',
                    ]
                );
            }
        }

        if (
            class_exists(\TopMachine\Blog\BlogService::class)
            && \TopMachine\Blog\BlogService::isBlogView()
        ) {
            wp_enqueue_style(
                'tm-blog',
                TM_URI . '/assets/css/blog.css',
                ['tm-design-system'],
                TM_VERSION
            );
        }

        wp_enqueue_script(
            'tm-frontend',
            TM_URI . '/assets/js/top-machine.js',
            [],
            TM_VERSION,
            [
                'in_footer' => true,
                'strategy'  => 'defer',
            ]
        );

        $phoneDisplay = (string) tm_option('contact_phone', '09124197921');
        $networkError = $phoneDisplay !== ''
            ? sprintf(
                /* translators: %s: Contact phone number */
                __('خطا در ارتباط با سرور. لطفاً مستقیماً با شماره %s تماس بگیرید.', 'top-machine'),
                $phoneDisplay
            )
            : __('خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.', 'top-machine');

        wp_localize_script('tm-frontend', 'TopMachineConfig', [
            'ajaxUrl'      => admin_url('admin-ajax.php'),
            'inquiryNonce' => wp_create_nonce('tm_submit_inquiry'),
            'phoneDisplay' => $phoneDisplay,
            'i18n'         => [
                'sending'         => __('در حال ارسال درخواست...', 'top-machine'),
                'submitDefault'   => __('ثبت درخواست مشاوره و استعلام', 'top-machine'),
                'validationError' => __('لطفاً نام و شماره تماس معتبر خود را وارد کنید.', 'top-machine'),
                'networkError'    => $networkError,
                'inquiryHeading'  => __('استعلام قیمت و مشاوره فنی', 'top-machine'),
                'consultHeading'  => __('درخواست مشاوره تخصصی خط بسته‌بندی', 'top-machine'),
            ],
        ]);
    }

    public static function cleanupEmojiAssets(): void
    {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('wp_print_styles', 'print_emoji_styles');
    }
}
