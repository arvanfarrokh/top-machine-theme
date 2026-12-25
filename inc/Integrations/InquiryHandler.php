<?php
/**
 * Top Machine — Consultation & Price Inquiry Manager.
 *
 * Powers every «درخواست مشاوره» and «استعلام قیمت» CTA on the homepage cleanly using
 * a private native WordPress Custom Post Type (`tm_inquiry`) restricted strictly to
 * administrators (`manage_options`) — zero custom database tables.
 *
 * Security:
 * - Nonce verification (`tm_submit_inquiry`)
 * - IP-hashed sliding-window rate limiting
 * - Honeypot anti-spam trap (`tm_hp_website`)
 * - Strict server-side validation and sanitization
 *
 * @package TopMachine\Integrations
 */

declare(strict_types=1);

namespace TopMachine\Integrations;

use TopMachine\Security\SecurityGuard;

if (! defined('ABSPATH')) {
    exit;
}

final class InquiryHandler
{
    public const CPT = 'tm_inquiry';

    public static function register(): void
    {
        add_action('init', [self::class, 'registerPostType']);
        add_action('wp_ajax_tm_submit_inquiry', [self::class, 'handleAjaxSubmit']);
        add_action('wp_ajax_nopriv_tm_submit_inquiry', [self::class, 'handleAjaxSubmit']);
        add_filter('manage_' . self::CPT . '_posts_columns', [self::class, 'adminColumns']);
        add_action('manage_' . self::CPT . '_posts_custom_column', [self::class, 'renderAdminColumn'], 10, 2);
    }

    public static function registerPostType(): void
    {
        register_post_type(self::CPT, [
            'labels' => [
                'name'               => __('درخواست‌های مشاوره و استعلام', 'top-machine'),
                'singular_name'      => __('درخواست', 'top-machine'),
                'menu_name'          => __('استعلام‌ها و مشاوره', 'top-machine'),
                'all_items'          => __('همه درخواست‌ها', 'top-machine'),
                'edit_item'          => __('مشاهده درخواست', 'top-machine'),
                'not_found'          => __('درخواستی ثبت نشده است.', 'top-machine'),
            ],
            'public'              => false,
            'publicly_queryable'  => false,
            'exclude_from_search' => true,
            'show_in_rest'        => false,
            'query_var'           => false,
            'rewrite'             => false,
            'has_archive'         => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'menu_icon'           => 'dashicons-clipboard',
            'menu_position'       => 28,
            'supports'            => ['title', 'editor'],
            'capability_type'     => 'post',
            'capabilities'        => [
                'create_posts'       => 'do_not_allow',
                'edit_post'          => 'manage_options',
                'read_post'          => 'manage_options',
                'delete_post'        => 'manage_options',
                'edit_posts'         => 'manage_options',
                'edit_others_posts'  => 'manage_options',
                'publish_posts'      => 'manage_options',
                'read_private_posts' => 'manage_options',
            ],
            'map_meta_cap'        => false,
        ]);
    }

    public static function handleAjaxSubmit(): void
    {
        SecurityGuard::verifyPostRequest();
        SecurityGuard::verifyAjaxNonce('tm_submit_inquiry', 'nonce', true);
        SecurityGuard::enforceRateLimit('tm_inquiry', 10, 600);

        // Silent honeypot check against automated spam bots.
        $honeypot = trim(SecurityGuard::getPostString('tm_hp_website'));
        if ($honeypot !== '') {
            wp_send_json_success([
                'message' => __('درخواست شما با موفقیت ثبت شد.', 'top-machine'),
            ]);
        }

        $name    = sanitize_text_field(SecurityGuard::getPostString('full_name'));
        $phone   = SecurityGuard::sanitizePhone(SecurityGuard::getPostString('phone'));
        $company = sanitize_text_field(SecurityGuard::getPostString('company'));
        $subject = sanitize_text_field(SecurityGuard::getPostString('subject'));
        $message = sanitize_textarea_field(SecurityGuard::getPostString('message'));
        $type    = sanitize_key(SecurityGuard::getPostString('inquiry_type'));

        if (! in_array($type, ['consultation', 'price_inquiry'], true)) {
            $type = 'consultation';
        }

        $phoneDigits = strlen(preg_replace('/\D/', '', $phone) ?? '');
        if (mb_strlen($name) < 2 || $phoneDigits < 8) {
            wp_send_json_error([
                'message' => __('لطفاً نام و شماره تماس معتبر خود را وارد کنید.', 'top-machine'),
            ], 422);
        }

        // Enforce server-side maximum input lengths to prevent database/email payload abuse.
        if (
            mb_strlen($name) > 120
            || mb_strlen($phone) > 30
            || mb_strlen($company) > 160
            || mb_strlen($subject) > 200
            || mb_strlen($message) > 3000
        ) {
            wp_send_json_error([
                'message' => __('طول متن واردشده در یکی از فیلدها بیش از حد مجاز است. لطفاً آن را کوتاه‌تر کنید.', 'top-machine'),
            ], 422);
        }

        $typeLabel = $type === 'price_inquiry'
            ? __('استعلام قیمت', 'top-machine')
            : __('مشاوره تخصصی', 'top-machine');

        $titleParts = [$typeLabel, $name];
        if ($subject !== '') {
            $titleParts[] = $subject;
        }

        $postId = wp_insert_post(wp_slash([
            'post_type'    => self::CPT,
            'post_status'  => 'private',
            'post_title'   => implode(' — ', $titleParts),
            'post_content' => $message,
        ]), true);

        if (is_wp_error($postId)) {
            wp_send_json_error([
                'message' => __('خطایی در ثبت درخواست رخ داد. لطفاً از طریق تماس تلفنی با کارشناسان ارتباط بگیرید.', 'top-machine'),
            ], 500);
        }

        update_post_meta($postId, '_tm_inquiry_type', wp_slash($type));
        update_post_meta($postId, '_tm_inquiry_name', wp_slash($name));
        update_post_meta($postId, '_tm_inquiry_phone', wp_slash($phone));
        update_post_meta($postId, '_tm_inquiry_company', wp_slash($company));
        update_post_meta($postId, '_tm_inquiry_subject', wp_slash($subject));

        // Notify configured admin email cleanly (non-blocking if mail server is unconfigured).
        $adminEmail = sanitize_email((string) tm_option('contact_email', get_option('admin_email')));
        if ($adminEmail !== '' && is_email($adminEmail)) {
            $safeSubjectName = trim((string) preg_replace('/[\r\n\t]+/', ' ', $name));
            $body            = sprintf(
                "نوع درخواست: %s\nنام: %s\nتلفن: %s\nشرکت / کارخانه: %s\nمحصول / موضوع: %s\nتوضیحات:\n%s",
                $typeLabel,
                $name,
                $phone,
                $company !== '' ? $company : '—',
                $subject !== '' ? $subject : '—',
                $message !== '' ? $message : '—'
            );
            @wp_mail($adminEmail, 'درخواست جدید در وب‌سایت تاپ ماشین: ' . $safeSubjectName, $body);
        }

        wp_send_json_success([
            'message' => __('درخواست شما با موفقیت ثبت شد. کارشناسان فنی تاپ ماشین در ساعات پاسخگویی با شما تماس می‌گیرند.', 'top-machine'),
        ]);
    }

    /**
     * @param mixed $columns
     * @return array<string, string>
     */
    public static function adminColumns(mixed $columns): array
    {
        $cols = is_array($columns) ? $columns : [];
        return [
            'cb'          => isset($cols['cb']) && is_string($cols['cb']) ? $cols['cb'] : '',
            'title'       => __('درخواست', 'top-machine'),
            'tm_phone'    => __('تلفن تماس', 'top-machine'),
            'tm_company'  => __('مجموعه / کارخانه', 'top-machine'),
            'tm_subject'  => __('محصول / موضوع', 'top-machine'),
            'date'        => __('تاریخ ثبت', 'top-machine'),
        ];
    }

    public static function renderAdminColumn(string $column, int $postId): void
    {
        match ($column) {
            'tm_phone'   => print('<span dir="ltr">' . esc_html((string) get_post_meta($postId, '_tm_inquiry_phone', true)) . '</span>'),
            'tm_company' => print(esc_html((string) get_post_meta($postId, '_tm_inquiry_company', true) ?: '—')),
            'tm_subject' => print(esc_html((string) get_post_meta($postId, '_tm_inquiry_subject', true) ?: '—')),
            default      => null,
        };
    }
}
