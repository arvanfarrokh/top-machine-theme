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
    public static function verifyPostRequest(): void
    {
        $method = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD'])
            ? strtoupper($_SERVER['REQUEST_METHOD'])
            : '';

        if ($method !== 'POST') {
            wp_send_json_error([
                'code'    => 'method_not_allowed',
                'message' => __('روش ارسال درخواست نامعتبر است.', 'top-machine'),
            ], 405);
        }
    }

    public static function verifyAjaxNonce(string $action, string $field = 'nonce', bool $postOnly = true): void
    {
        $source = $postOnly ? $_POST : $_REQUEST;
        $raw    = isset($source[$field]) && is_string($source[$field]) ? $source[$field] : '';
        $nonce  = $raw !== '' ? sanitize_text_field(wp_unslash($raw)) : '';

        if ($nonce === '' || ! wp_verify_nonce($nonce, $action)) {
            wp_send_json_error([
                'code'    => 'invalid_nonce',
                'message' => __('نشست امنیتی منقضی شده است. لطفاً صفحه را تازه‌سازی کنید و دوباره تلاش کنید.', 'top-machine'),
            ], 403);
        }
    }

    /**
     * Safely read an unslashed string value from $_POST without array-to-string coercion.
     */
    public static function getPostString(string $key): string
    {
        if (! isset($_POST[$key]) || ! is_string($_POST[$key])) {
            return '';
        }

        $unslashed = wp_unslash($_POST[$key]);
        return is_string($unslashed) ? $unslashed : '';
    }

    /**
     * Safely read a scalar/string value from an already-unslashed input array.
     *
     * @param array<mixed> $source
     */
    public static function getArrayString(array $source, string $key): string
    {
        if (! array_key_exists($key, $source)) {
            return '';
        }

        $value = $source[$key];
        if (is_string($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return '';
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
     * Sanitize a safe HTTP/HTTPS/tel/mailto, in-page anchor, or relative internal URL.
     * Explicitly blocks protocol-relative URLs (//, /\), control characters, javascript:, and data:.
     */
    public static function sanitizeDestinationUrl(string $raw): string
    {
        $trimmed = trim(str_replace(["\r", "\n", "\0"], '', $raw));
        if ($trimmed === '') {
            return '';
        }

        // Reject protocol-relative external URLs (e.g. //evil.example or /\evil.example).
        if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '/\\') || str_starts_with($trimmed, '\\')) {
            return '';
        }

        if (str_starts_with($trimmed, '#')) {
            $fragment = preg_replace('/[^A-Za-z0-9\-_.:]/', '', substr($trimmed, 1)) ?? '';
            return $fragment !== '' ? '#' . $fragment : '';
        }

        if (str_starts_with($trimmed, '/')) {
            $cleanPath = esc_url_raw($trimmed, ['http', 'https']);
            if ($cleanPath === '' || str_starts_with($cleanPath, '//') || str_starts_with($cleanPath, '/\\')) {
                return '';
            }
            return $cleanPath;
        }

        return esc_url_raw($trimmed, ['http', 'https', 'tel', 'mailto']);
    }

    /**
     * Strictly sanitize an external HTTP or HTTPS URL (used for social channels).
     */
    public static function sanitizeHttpUrl(string $raw): string
    {
        $trimmed = trim(str_replace(["\r", "\n", "\0"], '', $raw));
        if ($trimmed === '') {
            return '';
        }

        if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '/\\') || str_starts_with($trimmed, '/')) {
            return '';
        }

        $clean = esc_url_raw($trimmed, ['http', 'https']);
        if ($clean === '') {
            return '';
        }

        $scheme = strtolower((string) wp_parse_url($clean, PHP_URL_SCHEME));
        $host   = (string) wp_parse_url($clean, PHP_URL_HOST);

        if (($scheme !== 'http' && $scheme !== 'https') || $host === '') {
            return '';
        }

        return $clean;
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
        $remote = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])
            ? $_SERVER['REMOTE_ADDR']
            : '0.0.0.0';
        return substr(hash('sha256', $remote . wp_salt('nonce')), 0, 16);
    }
}
