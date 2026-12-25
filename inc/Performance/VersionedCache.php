<?php
/**
 * Top Machine — Versioned Cache Manager with Automatic Native Invalidation.
 *
 * Uses WordPress Object Cache with Transient fallback and O(1) namespace version
 * bumping on Post, Category, Option, and optional WooCommerce catalog updates.
 *
 * @package TopMachine\Performance
 */

declare(strict_types=1);

namespace TopMachine\Performance;

if (! defined('ABSPATH')) {
    exit;
}

final class VersionedCache
{
    private const GROUP          = 'top_machine';
    private const VERSION_OPTION = 'tm_cache_version';

    public static function register(): void
    {
        add_action('save_post', [self::class, 'bump']);
        add_action('deleted_post', [self::class, 'bump']);
        add_action('trashed_post', [self::class, 'bump']);
        add_action('created_term', [self::class, 'bump']);
        add_action('edited_term', [self::class, 'bump']);
        add_action('delete_term', [self::class, 'bump']);
        add_action('update_option_tm_theme_options', [self::class, 'bump']);
        add_action('update_option_page_on_front', [self::class, 'bump']);
        add_action('update_option_show_on_front', [self::class, 'bump']);
        add_action('added_post_meta', [self::class, 'maybeBumpOnPostMeta'], 10, 3);
        add_action('updated_post_meta', [self::class, 'maybeBumpOnPostMeta'], 10, 3);
        add_action('deleted_post_meta', [self::class, 'maybeBumpOnPostMeta'], 10, 3);

        // Optional WooCommerce hooks (safe no-op if WooCommerce is inactive).
        add_action('woocommerce_update_product', [self::class, 'bump']);
        add_action('woocommerce_new_product', [self::class, 'bump']);
        add_action('woocommerce_product_set_stock', [self::class, 'bump']);
    }

    /**
     * Bump cache version only when homepage metadata or featured image changes.
     *
     * @param int|string $metaId
     * @param int        $objectId
     * @param string     $metaKey
     */
    public static function maybeBumpOnPostMeta($metaId, $objectId, $metaKey): void
    {
        $key = (string) $metaKey;
        if (str_starts_with($key, '_tm_home_') || $key === '_thumbnail_id') {
            self::bump();
        }
    }

    public static function remember(string $key, int $ttl, callable $callback): mixed
    {
        $versionedKey = self::buildKey($key);
        $found        = false;
        $cached       = wp_cache_get($versionedKey, self::GROUP, false, $found);

        if ($found) {
            return $cached;
        }

        $transient = get_transient($versionedKey);
        if ($transient !== false) {
            wp_cache_set($versionedKey, $transient, self::GROUP, $ttl);
            return $transient;
        }

        $computed = $callback();
        wp_cache_set($versionedKey, $computed, self::GROUP, $ttl);
        set_transient($versionedKey, $computed, $ttl);

        return $computed;
    }

    public static function bump(): void
    {
        $next = ((int) get_option(self::VERSION_OPTION, 1)) + 1;
        update_option(self::VERSION_OPTION, $next, false);
        wp_cache_delete(self::VERSION_OPTION, self::GROUP);
    }

    private static function buildKey(string $key): string
    {
        $version = (int) get_option(self::VERSION_OPTION, 1);
        return 'tm_v' . $version . '_' . md5($key);
    }
}
