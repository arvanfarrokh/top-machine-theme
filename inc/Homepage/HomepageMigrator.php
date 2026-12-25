<?php
/**
 * Top Machine — Safe, Idempotent Homepage Data Migrator.
 *
 * Transfers legacy homepage-specific settings from `tm_theme_options` into the
 * assigned static front page's native fields (only when empty) and structured
 * `_tm_home_*` post metadata (only when the destination meta key does not exist).
 *
 * Critical Data-Safety Guarantees:
 * - Never deletes or overwrites legacy `tm_theme_options` values (reversible backup).
 * - Never overwrites an existing page title, excerpt, or featured image.
 * - Never overwrites existing `_tm_home_*` post metadata.
 * - Guarded per front-page post ID by `_tm_home_migrated_v1` so migration is repeatable and idempotent.
 *
 * @package TopMachine\Homepage
 */

declare(strict_types=1);

namespace TopMachine\Homepage;

use TopMachine\Security\SecurityGuard;

if (! defined('ABSPATH')) {
    exit;
}

final class HomepageMigrator
{
    public const MIGRATION_FLAG = '_tm_home_migrated_v1';

    private static bool $isMigrating = false;

    public static function register(): void
    {
        add_action('admin_init', [self::class, 'maybeRunAdminMigration']);
        add_action('update_option_page_on_front', [self::class, 'onFrontPageChanged'], 20, 2);
    }

    public static function maybeRunAdminMigration(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        $frontPageId = HomepageRepository::getFrontPageId();
        if ($frontPageId > 0) {
            self::migrateFrontPage($frontPageId);
        }
    }

    /**
     * When the administrator assigns a new static front page, safely seed empty metadata once.
     *
     * @param mixed $oldValue
     * @param mixed $newValue
     */
    public static function onFrontPageChanged($oldValue, $newValue): void
    {
        $newId = absint($newValue);
        if ($newId > 0 && current_user_can('manage_options')) {
            self::migrateFrontPage($newId);
        }
    }

    /**
     * Safely copy legacy `tm_theme_options` homepage fields into the static front page
     * without overwriting any existing native fields or metadata.
     */
    public static function migrateFrontPage(int $frontPageId): void
    {
        if (self::$isMigrating || $frontPageId <= 0) {
            return;
        }

        if (get_post_meta($frontPageId, self::MIGRATION_FLAG, true) === '1') {
            return;
        }

        $post = get_post($frontPageId);
        if (! $post instanceof \WP_Post || $post->post_type !== 'page' || $post->post_status === 'trash') {
            return;
        }

        self::$isMigrating = true;

        try {
            $opts = tm_get_options();

            // 1. Native Page Excerpt: seed ONLY if currently empty. Never touch post_title!
            $legacyHeroDesc = trim((string) ($opts['hero_description'] ?? ''));
            if (trim((string) $post->post_excerpt) === '' && $legacyHeroDesc !== '') {
                wp_update_post([
                    'ID'           => $frontPageId,
                    'post_excerpt' => sanitize_textarea_field($legacyHeroDesc),
                ]);
            }

            // 2. Native Featured Image: seed ONLY if no featured image exists and legacy attachment is valid.
            $legacyHeroImgId = absint($opts['hero_image_id'] ?? 0);
            if (! has_post_thumbnail($frontPageId) && $legacyHeroImgId > 0 && wp_attachment_is_image($legacyHeroImgId)) {
                set_post_thumbnail($frontPageId, $legacyHeroImgId);
            }

            // 3. Section Order & Visibility
            if (! metadata_exists('post', $frontPageId, HomepageRepository::META_SECTIONS)) {
                $sections = [];
                foreach (array_keys(HomepageRepository::getSectionRegistry()) as $slug) {
                    $sections[] = [
                        'slug'    => $slug,
                        'visible' => true,
                    ];
                }
                update_post_meta($frontPageId, HomepageRepository::META_SECTIONS, HomepageRepository::sanitizeSections($sections));
            }

            // 4. Hero Metadata
            if (! metadata_exists('post', $frontPageId, HomepageRepository::META_HERO)) {
                $trustItems = [];
                if (is_array($opts['trust_items'] ?? null)) {
                    foreach ($opts['trust_items'] as $row) {
                        if (! is_array($row)) {
                            continue;
                        }
                        $trustItems[] = [
                            'label'       => (string) ($row['label'] ?? ''),
                            'value'       => (string) ($row['value'] ?? ''),
                            'description' => (string) ($row['description'] ?? ''),
                            'icon'        => (string) ($row['icon'] ?? ''),
                        ];
                    }
                }

                update_post_meta($frontPageId, HomepageRepository::META_HERO, HomepageRepository::sanitizeHero([
                    'kicker'              => (string) ($opts['hero_kicker'] ?? ''),
                    'primary_cta_label'   => (string) ($opts['hero_primary_cta'] ?? ''),
                    'primary_cta_url'     => (string) ($opts['hero_primary_url'] ?? '#tm-featured-products'),
                    'secondary_cta_label' => (string) ($opts['hero_secondary_cta'] ?? ''),
                    'secondary_cta_url'   => (string) ($opts['hero_secondary_url'] ?? '#tm-inquiry'),
                    'image_caption'       => '',
                    'trust_items'         => $trustItems,
                ]));
            }

            // 5. Advantages Metadata
            if (! metadata_exists('post', $frontPageId, HomepageRepository::META_ADVANTAGES)) {
                $advItems = is_array($opts['advantages'] ?? null) ? $opts['advantages'] : [];
                update_post_meta($frontPageId, HomepageRepository::META_ADVANTAGES, HomepageRepository::sanitizeAdvantages([
                    'items' => $advItems,
                ]));
            }

            // 6. Categories Metadata (auto-bind matching WooCommerce product_cat term IDs when active)
            if (! metadata_exists('post', $frontPageId, HomepageRepository::META_CATEGORIES)) {
                $catRows = is_array($opts['categories'] ?? null) ? $opts['categories'] : [];
                $mapped  = [];

                foreach ($catRows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $slug   = sanitize_title((string) ($row['slug'] ?? ''));
                    $title  = trim((string) ($row['title'] ?? ''));
                    $termId = absint($row['term_id'] ?? 0);

                    if ($termId <= 0 && taxonomy_exists('product_cat')) {
                        $term = $slug !== '' ? get_term_by('slug', $slug, 'product_cat') : false;
                        if (! $term instanceof \WP_Term && $title !== '') {
                            $term = get_term_by('name', $title, 'product_cat');
                        }
                        if ($term instanceof \WP_Term) {
                            $termId = (int) $term->term_id;
                        }
                    }

                    $mapped[] = [
                        'term_id'      => $termId,
                        'slug'         => $slug,
                        'title'        => $title,
                        'description'  => (string) ($row['description'] ?? ''),
                        'image_id'     => absint($row['image_id'] ?? 0),
                        'url'          => (string) ($row['url'] ?? ''),
                        'fallback_img' => (string) ($row['fallback_img'] ?? ''),
                        'featured'     => ! empty($row['featured']),
                    ];
                }

                update_post_meta($frontPageId, HomepageRepository::META_CATEGORIES, HomepageRepository::sanitizeCategories([
                    'heading'   => (string) ($opts['categories_heading'] ?? ''),
                    'subtitle'  => (string) ($opts['categories_subtitle'] ?? ''),
                    'cta_label' => __('مشاهده همه دسته‌بندی‌ها', 'top-machine'),
                    'items'     => $mapped,
                ]));
            }

            // 7. Featured Products Metadata
            if (! metadata_exists('post', $frontPageId, HomepageRepository::META_PRODUCTS)) {
                update_post_meta($frontPageId, HomepageRepository::META_PRODUCTS, HomepageRepository::sanitizeProducts([
                    'heading'      => (string) ($opts['products_heading'] ?? ''),
                    'subtitle'     => (string) ($opts['products_subtitle'] ?? ''),
                    'cta_label'    => __('ورود به کاتالوگ محصولات', 'top-machine'),
                    'product_ids'  => SecurityGuard::sanitizeIntArray($opts['featured_product_ids'] ?? []),
                    'count'        => 7,
                    'show_samples' => ! empty($opts['products_show_samples']),
                ]));
            }

            // 8. Engineering Capabilities Metadata
            if (! metadata_exists('post', $frontPageId, HomepageRepository::META_ENGINEERING)) {
                update_post_meta($frontPageId, HomepageRepository::META_ENGINEERING, HomepageRepository::sanitizeEngineering([
                    'kicker'        => __('توانمندی‌های مهندسی و ساخت', 'top-machine'),
                    'heading'       => (string) ($opts['engineering_heading'] ?? ''),
                    'desc'          => (string) ($opts['engineering_desc'] ?? ''),
                    'image_id'      => absint($opts['engineering_image_id'] ?? 0),
                    'image_caption' => '',
                    'cta_label'     => (string) ($opts['engineering_cta_label'] ?? ''),
                    'cta_url'       => (string) ($opts['engineering_cta_url'] ?? '#tm-about'),
                    'points'        => is_array($opts['engineering_points'] ?? null) ? $opts['engineering_points'] : [],
                ]));
            }

            // 9. Cooperation Process Metadata
            if (! metadata_exists('post', $frontPageId, HomepageRepository::META_PROCESS)) {
                $steps = is_array($opts['process_steps'] ?? null) ? $opts['process_steps'] : [];
                update_post_meta($frontPageId, HomepageRepository::META_PROCESS, HomepageRepository::sanitizeProcess([
                    'kicker'      => __('فرآیند همکاری فنی', 'top-machine'),
                    'heading'     => (string) ($opts['process_heading'] ?? ''),
                    'description' => '',
                    'steps'       => $steps,
                ]));
            }

            // 10. About Section Metadata
            if (! metadata_exists('post', $frontPageId, HomepageRepository::META_ABOUT)) {
                $paragraphs = array_values(array_filter([
                    trim((string) ($opts['about_p1'] ?? '')),
                    trim((string) ($opts['about_p2'] ?? '')),
                    trim((string) ($opts['about_p3'] ?? '')),
                ], static fn(string $p): bool => $p !== ''));

                update_post_meta($frontPageId, HomepageRepository::META_ABOUT, HomepageRepository::sanitizeAbout([
                    'kicker'        => __('درباره گروه فنی تاپ ماشین', 'top-machine'),
                    'heading'       => (string) ($opts['about_heading'] ?? ''),
                    'image_id'      => absint($opts['about_image_id'] ?? 0),
                    'image_caption' => '',
                    'cta_label'     => (string) ($opts['about_cta_label'] ?? ''),
                    'cta_url'       => (string) ($opts['about_cta_url'] ?? '#tm-cta'),
                    'paragraphs'    => $paragraphs,
                    'values'        => HomepageRepository::getDefaultAboutValues(),
                ]));
            }

            // 11. Clients Section Metadata
            if (! metadata_exists('post', $frontPageId, HomepageRepository::META_CLIENTS)) {
                $clientIds = SecurityGuard::sanitizeIntArray($opts['client_logo_ids'] ?? []);
                $clientItems = [];
                foreach ($clientIds as $attId) {
                    $clientItems[] = [
                        'image_id' => $attId,
                        'name'     => '',
                    ];
                }

                update_post_meta($frontPageId, HomepageRepository::META_CLIENTS, HomepageRepository::sanitizeClients([
                    'heading'     => (string) ($opts['clients_heading'] ?? ''),
                    'description' => '',
                    'items'       => $clientItems,
                ]));
            }

            // 12. Articles Section Metadata
            if (! metadata_exists('post', $frontPageId, HomepageRepository::META_ARTICLES)) {
                update_post_meta($frontPageId, HomepageRepository::META_ARTICLES, HomepageRepository::sanitizeArticles([
                    'heading'     => (string) ($opts['articles_heading'] ?? ''),
                    'subtitle'    => (string) ($opts['articles_subtitle'] ?? ''),
                    'count'       => max(1, min(12, absint($opts['articles_count'] ?? 3))),
                    'orderby'     => 'date_desc',
                    'category_id' => 0,
                    'cta_label'   => __('مشاهده همه مقالات', 'top-machine'),
                    'show_topics' => ! empty($opts['articles_show_topics']),
                ]));
            }

            // 13. Final CTA Metadata
            if (! metadata_exists('post', $frontPageId, HomepageRepository::META_FINAL_CTA)) {
                update_post_meta($frontPageId, HomepageRepository::META_FINAL_CTA, HomepageRepository::sanitizeFinalCta([
                    'heading'               => (string) ($opts['cta_heading'] ?? ''),
                    'description'           => (string) ($opts['cta_description'] ?? ''),
                    'primary_label'         => (string) ($opts['cta_primary_label'] ?? 'تماس با کارشناسان'),
                    'primary_url'           => '',
                    'show_consultation_btn' => true,
                    'consultation_label'    => __('ثبت درخواست مشاوره', 'top-machine'),
                    'secondary_label'       => (string) ($opts['cta_secondary_label'] ?? 'مشاهده محصولات'),
                    'secondary_url'         => '',
                    'show_whatsapp'         => true,
                    'show_direct_contact'   => true,
                ]));
            }

            update_post_meta($frontPageId, self::MIGRATION_FLAG, '1');
        } finally {
            self::$isMigrating = false;
        }
    }
}
