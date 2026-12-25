<?php
/**
 * Top Machine — Security Guard (Nonces, Capabilities, Rate Limiting & Sanitizers).
 *
 * Self-contained security utility adapted from proven studio patterns with zero
 * external framework dependencies.
 *
 * @package TopMachine\Security
 */

declare(strict_types=1);

namespace TopMachine\Security;

if (! defined('ABSPATH')) {
    exit;
}

final class SecurityGuard
{
    public static function verifyAjaxNonce(string $action, string $field = 'nonce'): void
    {
        $nonce = isset($_REQUEST[$field]) ? sanitize_text_field(wp_unslash((string) $_REQUEST[$field])) : '';
        if ($nonce === '' || ! wp_verify_nonce($nonce, $action)) {
            wp_send_json_error([
                'code'    => 'invalid_nonce',
                'message' => __('نشست امنیتی منقضی شده است. لطفاً صفحه را تازه‌سازی کنید و دوباره تلاش کنید.', 'top-machine'),
            ], 403);
        }
    }

    public static function verifyAdminCapability(string $capability = 'manage_options'): void
    {
        if (! current_user_can($capability)) {
            wp_die(
                esc_html__('شما مجوز دسترسی به این بخش را ندارید.', 'top-machine'),
                esc_html__('خطای دسترسی', 'top-machine'),
                ['response' => 403]
            );
        }
    }

    /**
     * Transient-backed sliding-window rate limiter keyed by salted IP hash.
     */
    public static function enforceRateLimit(string $bucket, int $maxRequests = 12, int $windowSeconds = 300): void
    {
        $ipHash = self::getClientIpHash();
        $key    = 'tm_rl_' . sanitize_key($bucket) . '_' . $ipHash;
        $count  = (int) get_transient($key);

        if ($count >= $maxRequests) {
            wp_send_json_error([
                'code'    => 'rate_limited',
                'message' => __('تعداد درخواست‌های ارسالی بیش از حد مجاز است. لطفاً چند دقیقه دیگر تلاش کنید.', 'top-machine'),
            ], 429);
        }

        set_transient($key, $count + 1, $windowSeconds);
    }

    /**
     * Sanitize a safe HTTP/HTTPS/anchor/relative URL (blocks javascript: and data:).
     */
    public static function sanitizeDestinationUrl(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        if (str_starts_with($trimmed, '#') || str_starts_with($trimmed, '/')) {
            return sanitize_text_field($trimmed);
        }

        return esc_url_raw($trimmed, ['http', 'https', 'tel', 'mailto']);
    }

    public static function sanitizePhone(string $raw): string
    {
        $normalized = strtr(trim($raw), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        return preg_replace('/[^0-9+\-\s()]/', '', $normalized) ?? '';
    }

    /**
     * @param mixed $raw
     * @return array<int, int>
     */
    public static function sanitizeIntArray(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }
        $clean = array_map('absint', $raw);
        return array_values(array_unique(array_filter($clean, static fn(int $id): bool => $id > 0)));
    }

    private static function getClientIpHash(): string
    {
        $remote = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
        return substr(hash('sha256', $remote . wp_salt('nonce')), 0, 16);
    }
}
