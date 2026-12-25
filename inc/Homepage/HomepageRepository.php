<?php
/**
 * Top Machine — Homepage Repository (Native WordPress First Data Layer).
 *
 * Single source of truth for reading, registering, sanitizing, and normalizing
 * homepage content across:
 * 1. Native WordPress page fields (title, excerpt, featured image) on the static front page.
 * 2. Structured homepage post metadata (`_tm_home_*`) owned by the static front page.
 * 3. Graceful backward-compatible fallback to legacy `tm_theme_options` and defaults
 *    when metadata is not yet present or when no static front page is assigned.
 *
 * @package TopMachine\Homepage
 */

declare(strict_types=1);

namespace TopMachine\Homepage;

use TopMachine\Security\SecurityGuard;

if (! defined('ABSPATH')) {
    exit;
}

final class HomepageRepository
{
    public const META_SECTIONS    = '_tm_home_sections';
    public const META_HERO        = '_tm_home_hero';
    public const META_ADVANTAGES  = '_tm_home_advantages';
    public const META_CATEGORIES  = '_tm_home_categories';
    public const META_PRODUCTS    = '_tm_home_products';
    public const META_ENGINEERING = '_tm_home_engineering';
    public const META_PROCESS     = '_tm_home_process';
    public const META_ABOUT       = '_tm_home_about';
    public const META_CLIENTS     = '_tm_home_clients';
    public const META_ARTICLES    = '_tm_home_articles';
    public const META_FINAL_CTA   = '_tm_home_final_cta';

    /**
     * Canonical homepage sections in their default display order.
     *
     * @return array<string, array{label: string, template: string}>
     */
    public static function getSectionRegistry(): array
    {
        return [
            'hero'              => [
                'label'    => __('بخش هیرو و شاخص‌های اعتماد', 'top-machine'),
                'template' => 'template-parts/home/hero',
            ],
            'advantages'        => [
                'label'    => __('مزایای رقابتی', 'top-machine'),
                'template' => 'template-parts/home/advantages',
            ],
            'categories'        => [
                'label'    => __('دسته‌بندی محصولات (راهکارهای صنعتی)', 'top-machine'),
                'template' => 'template-parts/home/categories',
            ],
            'featured_products' => [
                'label'    => __('محصولات پرفروش و تخصصی', 'top-machine'),
                'template' => 'template-parts/home/featured-products',
            ],
            'engineering'       => [
                'label'    => __('توانمندی‌های مهندسی و ساخت', 'top-machine'),
                'template' => 'template-parts/home/engineering',
            ],
            'process'           => [
                'label'    => __('فرآیند همکاری فنی', 'top-machine'),
                'template' => 'template-parts/home/process',
            ],
            'about'             => [
                'label'    => __('درباره گروه فنی تاپ ماشین', 'top-machine'),
                'template' => 'template-parts/home/about',
            ],
            'clients'           => [
                'label'    => __('لوگوهای مشتریان و همکاران', 'top-machine'),
                'template' => 'template-parts/home/clients',
            ],
            'articles'          => [
                'label'    => __('دانش و تازه‌های صنعت بسته‌بندی (مقالات)', 'top-machine'),
                'template' => 'template-parts/home/articles',
            ],
            'final_cta'         => [
                'label'    => __('فراخوان پایانی (CTA)', 'top-machine'),
                'template' => 'template-parts/home/final-cta',
            ],
        ];
    }

    public static function register(): void
    {
        add_action('init', [self::class, 'registerMeta']);
    }

    /**
     * Register structured post metadata keys on WordPress pages with capability checks.
     */
    public static function registerMeta(): void
    {
        $metaKeys = [
            self::META_SECTIONS,
            self::META_HERO,
            self::META_ADVANTAGES,
            self::META_CATEGORIES,
            self::META_PRODUCTS,
            self::META_ENGINEERING,
            self::META_PROCESS,
            self::META_ABOUT,
            self::META_CLIENTS,
            self::META_ARTICLES,
            self::META_FINAL_CTA,
        ];

        foreach ($metaKeys as $key) {
            register_post_meta('page', $key, [
                'type'              => 'array',
                'single'            => true,
                'show_in_rest'      => false,
                'sanitize_callback' => static fn($value): array => self::sanitizeMetaByKey($key, $value),
                'auth_callback'     => static function ($allowed, $metaKey, $postId): bool {
                    return current_user_can('edit_post', (int) $postId);
                },
            ]);
        }
    }

    /**
     * Resolve the assigned static front page ID (0 if WordPress is not using a static front page).
     */
    public static function getFrontPageId(): int
    {
        if (get_option('show_on_front') !== 'page') {
            return 0;
        }

        $frontId = (int) get_option('page_on_front', 0);
        if ($frontId <= 0) {
            return 0;
        }

        $status = get_post_status($frontId);
        if (! is_string($status) || $status === 'trash') {
            return 0;
        }

        return $frontId;
    }

    /**
     * Determine whether a given post ID is the assigned static front page.
     */
    public static function isFrontPagePost(int $postId): bool
    {
        return $postId > 0 && $postId === self::getFrontPageId();
    }

    /**
     * Resolve effective target page ID for read operations.
     */
    private static function resolvePageId(?int $postId = null): int
    {
        if ($postId !== null && $postId > 0) {
            return $postId;
        }
        return self::getFrontPageId();
    }

    /**
     * Read a post meta array only if it exists on the target page.
     *
     * @return array<string, mixed>|null
     */
    private static function getStoredMeta(int $postId, string $metaKey): ?array
    {
        if ($postId <= 0 || ! metadata_exists('post', $postId, $metaKey)) {
            return null;
        }

        $raw = get_post_meta($postId, $metaKey, true);
        return is_array($raw) ? $raw : null;
    }

    /**
     * Ordered section configuration with visibility flags.
     *
     * @return array<int, array{slug: string, label: string, template: string, visible: bool}>
     */
    public static function getSectionsConfig(?int $postId = null): array
    {
        $pageId   = self::resolvePageId($postId);
        $registry = self::getSectionRegistry();
        $stored   = self::getStoredMeta($pageId, self::META_SECTIONS);
        $ordered  = [];
        $seen     = [];

        if (is_array($stored)) {
            foreach ($stored as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $slug = sanitize_key((string) ($row['slug'] ?? ''));
                if ($slug === '' || ! isset($registry[$slug]) || isset($seen[$slug])) {
                    continue;
                }
                $seen[$slug] = true;
                $ordered[]   = [
                    'slug'     => $slug,
                    'label'    => $registry[$slug]['label'],
                    'template' => $registry[$slug]['template'],
                    'visible'  => array_key_exists('visible', $row) ? (bool) $row['visible'] : true,
                ];
            }
        }

        // Ensure every canonical section exists exactly once.
        foreach ($registry as $slug => $meta) {
            if (! isset($seen[$slug])) {
                $ordered[] = [
                    'slug'     => $slug,
                    'label'    => $meta['label'],
                    'template' => $meta['template'],
                    'visible'  => true,
                ];
            }
        }

        return $ordered;
    }

    /**
     * Hero Section — Native WordPress Page Title, Excerpt & Featured Image + Structured Metadata.
     *
     * @return array<string, mixed>
     */
    public static function getHeroData(?int $postId = null): array
    {
        $pageId = self::resolvePageId($postId);
        $stored = self::getStoredMeta($pageId, self::META_HERO);

        // Native WordPress Page fields take precedence when a static front page exists.
        $nativeTitle = '';
        $nativeDesc  = '';
        $nativeImgId = 0;

        if ($pageId > 0) {
            $nativeTitle = trim((string) get_the_title($pageId));
            $nativeDesc  = trim((string) get_post_field('post_excerpt', $pageId));
            $nativeImgId = (int) get_post_thumbnail_id($pageId);
        }

        $title       = $nativeTitle !== '' ? $nativeTitle : (string) tm_option('hero_title', 'راهکارهای هوشمند بسته‌بندی، از طراحی تا تولید');
        $description = $nativeDesc !== '' ? $nativeDesc : (string) tm_option('hero_description', '');
        $imageId     = $nativeImgId > 0 ? $nativeImgId : (int) tm_option('hero_image_id', 0);

        $legacyTrust = tm_option('trust_items', []);
        $defaultTrust = [];
        if (is_array($legacyTrust)) {
            foreach ($legacyTrust as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $val = trim((string) ($row['value'] ?? ''));
                if ($val === '') {
                    continue;
                }
                $defaultTrust[] = [
                    'label'       => trim((string) ($row['label'] ?? '')),
                    'value'       => $val,
                    'description' => trim((string) ($row['description'] ?? '')),
                    'icon'        => sanitize_key((string) ($row['icon'] ?? '')),
                ];
            }
        }

        if ($stored === null) {
            return [
                'title'               => $title,
                'description'         => $description,
                'image_id'            => $imageId,
                'kicker'              => (string) tm_option('hero_kicker', 'طراحی، مهندسی و ساخت ماشین‌آلات صنعتی'),
                'primary_cta_label'   => (string) tm_option('hero_primary_cta', 'مشاهده محصولات'),
                'primary_cta_url'     => (string) tm_option('hero_primary_url', '#tm-featured-products'),
                'secondary_cta_label' => (string) tm_option('hero_secondary_cta', 'دریافت مشاوره تخصصی'),
                'secondary_cta_url'   => (string) tm_option('hero_secondary_url', '#tm-inquiry'),
                'image_caption'       => '',
                'trust_items'         => $defaultTrust,
            ];
        }

        return [
            'title'               => $title,
            'description'         => $description,
            'image_id'            => $imageId,
            'kicker'              => (string) ($stored['kicker'] ?? ''),
            'primary_cta_label'   => (string) ($stored['primary_cta_label'] ?? ''),
            'primary_cta_url'     => (string) ($stored['primary_cta_url'] ?? '#tm-featured-products'),
            'secondary_cta_label' => (string) ($stored['secondary_cta_label'] ?? ''),
            'secondary_cta_url'   => (string) ($stored['secondary_cta_url'] ?? '#tm-inquiry'),
            'image_caption'       => (string) ($stored['image_caption'] ?? ''),
            'trust_items'         => is_array($stored['trust_items'] ?? null) ? $stored['trust_items'] : [],
        ];
    }

    /**
     * Competitive Advantages Section.
     *
     * @return array{items: array<int, array{icon: string, title: string, desc: string}>}
     */
    public static function getAdvantagesData(?int $postId = null): array
    {
        $pageId = self::resolvePageId($postId);
        $stored = self::getStoredMeta($pageId, self::META_ADVANTAGES);

        if ($stored !== null) {
            return [
                'items' => is_array($stored['items'] ?? null) ? $stored['items'] : [],
            ];
        }

        $legacy = tm_option('advantages', []);
        $items  = [];
        if (is_array($legacy)) {
            foreach ($legacy as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $title = trim((string) ($row['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $items[] = [
                    'icon'  => sanitize_key((string) ($row['icon'] ?? 'compass')),
                    'title' => $title,
                    'desc'  => trim((string) ($row['desc'] ?? '')),
                ];
            }
        }

        return ['items' => $items];
    }

    /**
     * Product Categories Section configuration (backed by WooCommerce product_cat in CatalogService).
     *
     * @return array<string, mixed>
     */
    public static function getCategoriesData(?int $postId = null): array
    {
        $pageId = self::resolvePageId($postId);
        $stored = self::getStoredMeta($pageId, self::META_CATEGORIES);

        if ($stored !== null) {
            return [
                'heading'   => (string) ($stored['heading'] ?? 'راهکارهای صنعتی تاپ ماشین'),
                'subtitle'  => (string) ($stored['subtitle'] ?? ''),
                'cta_label' => (string) ($stored['cta_label'] ?? __('مشاهده همه دسته‌بندی‌ها', 'top-machine')),
                'items'     => is_array($stored['items'] ?? null) ? $stored['items'] : [],
            ];
        }

        $legacy = tm_option('categories', []);
        if (! is_array($legacy) || empty($legacy)) {
            $defaults = tm_default_options();
            $legacy   = $defaults['categories'];
        }

        $items = [];
        foreach ($legacy as $row) {
            if (! is_array($row)) {
                continue;
            }
            $items[] = [
                'term_id'      => absint($row['term_id'] ?? 0),
                'slug'         => sanitize_title((string) ($row['slug'] ?? '')),
                'title'        => trim((string) ($row['title'] ?? '')),
                'description'  => trim((string) ($row['description'] ?? '')),
                'image_id'     => absint($row['image_id'] ?? 0),
                'url'          => trim((string) ($row['url'] ?? '')),
                'fallback_img' => sanitize_file_name((string) ($row['fallback_img'] ?? 'hero-carton-sealer.jpg')),
                'featured'     => ! empty($row['featured']),
            ];
        }

        return [
            'heading'   => (string) tm_option('categories_heading', 'راهکارهای صنعتی تاپ ماشین'),
            'subtitle'  => (string) tm_option('categories_subtitle', 'تجهیزات تخصصی برای بهینه‌سازی فرآیندهای بسته‌بندی و خطوط تولید'),
            'cta_label' => __('مشاهده همه دسته‌بندی‌ها', 'top-machine'),
            'items'     => $items,
        ];
    }

    /**
     * Featured Products Section configuration.
     *
     * @return array<string, mixed>
     */
    public static function getProductsData(?int $postId = null): array
    {
        $pageId = self::resolvePageId($postId);
        $stored = self::getStoredMeta($pageId, self::META_PRODUCTS);

        if ($stored !== null) {
            return [
                'heading'      => (string) ($stored['heading'] ?? 'محصولات پرفروش و تخصصی تاپ ماشین'),
                'subtitle'     => (string) ($stored['subtitle'] ?? ''),
                'cta_label'    => (string) ($stored['cta_label'] ?? __('ورود به کاتالوگ محصولات', 'top-machine')),
                'product_ids'  => SecurityGuard::sanitizeIntArray($stored['product_ids'] ?? []),
                'count'        => max(1, min(12, absint($stored['count'] ?? 7))),
                'show_samples' => array_key_exists('show_samples', $stored) ? (bool) $stored['show_samples'] : true,
            ];
        }

        return [
            'heading'      => (string) tm_option('products_heading', 'محصولات پرفروش و تخصصی تاپ ماشین'),
            'subtitle'     => (string) tm_option('products_subtitle', 'انتخابی دقیق برای افزایش سرعت، کیفیت و بهره‌وری خطوط بسته‌بندی'),
            'cta_label'    => __('ورود به کاتالوگ محصولات', 'top-machine'),
            'product_ids'  => SecurityGuard::sanitizeIntArray(tm_option('featured_product_ids', [])),
            'count'        => 7,
            'show_samples' => (bool) tm_option('products_show_samples', true),
        ];
    }

    /**
     * Engineering Capabilities Section.
     *
     * @return array<string, mixed>
     */
    public static function getEngineeringData(?int $postId = null): array
    {
        $pageId = self::resolvePageId($postId);
        $stored = self::getStoredMeta($pageId, self::META_ENGINEERING);

        if ($stored !== null) {
            return [
                'kicker'        => (string) ($stored['kicker'] ?? ''),
                'heading'       => (string) ($stored['heading'] ?? ''),
                'desc'          => (string) ($stored['desc'] ?? ''),
                'image_id'      => absint($stored['image_id'] ?? 0),
                'image_caption' => (string) ($stored['image_caption'] ?? ''),
                'cta_label'     => (string) ($stored['cta_label'] ?? ''),
                'cta_url'       => (string) ($stored['cta_url'] ?? '#tm-about'),
                'points'        => is_array($stored['points'] ?? null) ? $stored['points'] : [],
            ];
        }

        $points = tm_option('engineering_points', []);
        return [
            'kicker'        => __('توانمندی‌های مهندسی و ساخت', 'top-machine'),
            'heading'       => (string) tm_option('engineering_heading', 'مهندسی دقیق، ساخت متعهدانه'),
            'desc'          => (string) tm_option('engineering_desc', ''),
            'image_id'      => (int) tm_option('engineering_image_id', 0),
            'image_caption' => '',
            'cta_label'     => (string) tm_option('engineering_cta_label', 'آشنایی بیشتر با توانمندی‌های ما'),
            'cta_url'       => (string) tm_option('engineering_cta_url', '#tm-about'),
            'points'        => is_array($points) ? array_values(array_filter(array_map('strval', $points))) : [],
        ];
    }

    /**
     * Cooperation Process Section.
     *
     * @return array<string, mixed>
     */
    public static function getProcessData(?int $postId = null): array
    {
        $pageId = self::resolvePageId($postId);
        $stored = self::getStoredMeta($pageId, self::META_PROCESS);

        if ($stored !== null) {
            return [
                'kicker'      => (string) ($stored['kicker'] ?? ''),
                'heading'     => (string) ($stored['heading'] ?? ''),
                'description' => (string) ($stored['description'] ?? ''),
                'steps'       => is_array($stored['steps'] ?? null) ? $stored['steps'] : [],
            ];
        }

        $legacy = tm_option('process_steps', []);
        $steps  = [];
        if (is_array($legacy)) {
            foreach ($legacy as $idx => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $title = trim((string) ($row['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $steps[] = [
                    'number' => trim((string) ($row['number'] ?? tm_format_persian_step_number(((int) $idx) + 1))),
                    'icon'   => sanitize_key((string) ($row['icon'] ?? 'consult')),
                    'title'  => $title,
                    'desc'   => trim((string) ($row['desc'] ?? '')),
                ];
            }
        }

        return [
            'kicker'      => __('فرآیند همکاری فنی', 'top-machine'),
            'heading'     => (string) tm_option('process_heading', 'از نیاز شما تا راهکار نهایی'),
            'description' => '',
            'steps'       => $steps,
        ];
    }

    /**
     * About Top Machine Section.
     *
     * @return array<string, mixed>
     */
    public static function getAboutData(?int $postId = null): array
    {
        $pageId = self::resolvePageId($postId);
        $stored = self::getStoredMeta($pageId, self::META_ABOUT);

        if ($stored !== null) {
            return [
                'kicker'        => (string) ($stored['kicker'] ?? ''),
                'heading'       => (string) ($stored['heading'] ?? ''),
                'image_id'      => absint($stored['image_id'] ?? 0),
                'image_caption' => (string) ($stored['image_caption'] ?? ''),
                'cta_label'     => (string) ($stored['cta_label'] ?? ''),
                'cta_url'       => (string) ($stored['cta_url'] ?? '#tm-cta'),
                'paragraphs'    => is_array($stored['paragraphs'] ?? null) ? $stored['paragraphs'] : [],
                'values'        => is_array($stored['values'] ?? null) ? $stored['values'] : [],
            ];
        }

        $paragraphs = array_values(array_filter([
            trim((string) tm_option('about_p1', '')),
            trim((string) tm_option('about_p2', '')),
            trim((string) tm_option('about_p3', '')),
        ], static fn(string $p): bool => $p !== ''));

        return [
            'kicker'        => __('درباره گروه فنی تاپ ماشین', 'top-machine'),
            'heading'       => (string) tm_option('about_heading', 'تاپ ماشین؛ تخصص متعهدانه در صنعت بسته‌بندی'),
            'image_id'      => (int) tm_option('about_image_id', 0),
            'image_caption' => '',
            'cta_label'     => (string) tm_option('about_cta_label', 'درباره تاپ ماشین'),
            'cta_url'       => (string) tm_option('about_cta_url', '#tm-cta'),
            'paragraphs'    => $paragraphs,
            'values'        => self::getDefaultAboutValues(),
        ];
    }

    /**
     * @return array<int, array{label: string, highlight: bool}>
     */
    public static function getDefaultAboutValues(): array
    {
        return [
            ['label' => __('صداقت', 'top-machine'), 'highlight' => false],
            ['label' => __('مسئولیت‌پذیری', 'top-machine'), 'highlight' => false],
            ['label' => __('اعتماد', 'top-machine'), 'highlight' => false],
            ['label' => __('تخصص متعهدانه', 'top-machine'), 'highlight' => true],
        ];
    }

    /**
     * Clients & Social Proof Section.
     *
     * @return array<string, mixed>
     */
    public static function getClientsData(?int $postId = null): array
    {
        $pageId = self::resolvePageId($postId);
        $stored = self::getStoredMeta($pageId, self::META_CLIENTS);

        if ($stored !== null) {
            return [
                'heading'     => (string) ($stored['heading'] ?? 'اعتماد صنایع، سرمایه ارزشمند ماست'),
                'description' => (string) ($stored['description'] ?? ''),
                'items'       => is_array($stored['items'] ?? null) ? $stored['items'] : [],
            ];
        }

        $legacyIds = SecurityGuard::sanitizeIntArray(tm_option('client_logo_ids', []));
        $items     = [];
        foreach ($legacyIds as $attId) {
            $items[] = [
                'image_id' => $attId,
                'name'     => '',
            ];
        }

        return [
            'heading'     => (string) tm_option('clients_heading', 'اعتماد صنایع، سرمایه ارزشمند ماست'),
            'description' => '',
            'items'       => $items,
        ];
    }

    /**
     * Industrial Articles Section configuration (backed by native WP Posts).
     *
     * @return array<string, mixed>
     */
    public static function getArticlesData(?int $postId = null): array
    {
        $pageId = self::resolvePageId($postId);
        $stored = self::getStoredMeta($pageId, self::META_ARTICLES);

        if ($stored !== null) {
            return [
                'heading'     => (string) ($stored['heading'] ?? 'دانش و تازه‌های صنعت بسته‌بندی'),
                'subtitle'    => (string) ($stored['subtitle'] ?? ''),
                'count'       => max(1, min(12, absint($stored['count'] ?? 3))),
                'orderby'     => self::sanitizeArticleOrderby((string) ($stored['orderby'] ?? 'date_desc')),
                'category_id' => absint($stored['category_id'] ?? 0),
                'cta_label'   => (string) ($stored['cta_label'] ?? __('مشاهده همه مقالات', 'top-machine')),
                'show_topics' => array_key_exists('show_topics', $stored) ? (bool) $stored['show_topics'] : true,
            ];
        }

        return [
            'heading'     => (string) tm_option('articles_heading', 'دانش و تازه‌های صنعت بسته‌بندی'),
            'subtitle'    => (string) tm_option('articles_subtitle', 'مطالب تخصصی، معرفی تجهیزات و راهکارهایی برای شناخت بهتر ماشین‌آلات صنعتی'),
            'count'       => max(1, min(12, absint(tm_option('articles_count', 3)))),
            'orderby'     => 'date_desc',
            'category_id' => 0,
            'cta_label'   => __('مشاهده همه مقالات', 'top-machine'),
            'show_topics' => (bool) tm_option('articles_show_topics', true),
        ];
    }

    /**
     * Final CTA Section (contact phone/hours/WhatsApp come strictly from Global Theme Settings).
     *
     * @return array<string, mixed>
     */
    public static function getFinalCtaData(?int $postId = null): array
    {
        $pageId = self::resolvePageId($postId);
        $stored = self::getStoredMeta($pageId, self::META_FINAL_CTA);

        if ($stored !== null) {
            return [
                'heading'               => (string) ($stored['heading'] ?? ''),
                'description'           => (string) ($stored['description'] ?? ''),
                'primary_label'         => (string) ($stored['primary_label'] ?? ''),
                'primary_url'           => (string) ($stored['primary_url'] ?? ''),
                'show_consultation_btn' => array_key_exists('show_consultation_btn', $stored) ? (bool) $stored['show_consultation_btn'] : true,
                'consultation_label'    => (string) ($stored['consultation_label'] ?? __('ثبت درخواست مشاوره', 'top-machine')),
                'secondary_label'       => (string) ($stored['secondary_label'] ?? ''),
                'secondary_url'         => (string) ($stored['secondary_url'] ?? ''),
                'show_whatsapp'         => array_key_exists('show_whatsapp', $stored) ? (bool) $stored['show_whatsapp'] : true,
                'show_direct_contact'   => array_key_exists('show_direct_contact', $stored) ? (bool) $stored['show_direct_contact'] : true,
            ];
        }

        return [
            'heading'               => (string) tm_option('cta_heading', 'برای تجهیز و بهینه‌سازی خط تولید خود آماده‌اید؟'),
            'description'           => (string) tm_option('cta_description', 'برای دریافت مشاوره تخصصی و انتخاب مناسب‌ترین ماشین‌آلات بسته‌بندی، با کارشناسان تاپ ماشین در ارتباط باشید.'),
            'primary_label'         => (string) tm_option('cta_primary_label', 'تماس با کارشناسان'),
            'primary_url'           => '',
            'show_consultation_btn' => true,
            'consultation_label'    => __('ثبت درخواست مشاوره', 'top-machine'),
            'secondary_label'       => (string) tm_option('cta_secondary_label', 'مشاهده محصولات'),
            'secondary_url'         => '',
            'show_whatsapp'         => true,
            'show_direct_contact'   => true,
        ];
    }

    /**
     * Unified sanitization dispatcher for all homepage post metadata keys.
     *
     * @param mixed $raw
     * @return array<mixed>
     */
    public static function sanitizeMetaByKey(string $metaKey, mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        return match ($metaKey) {
            self::META_SECTIONS    => self::sanitizeSections($raw),
            self::META_HERO        => self::sanitizeHero($raw),
            self::META_ADVANTAGES  => self::sanitizeAdvantages($raw),
            self::META_CATEGORIES  => self::sanitizeCategories($raw),
            self::META_PRODUCTS    => self::sanitizeProducts($raw),
            self::META_ENGINEERING => self::sanitizeEngineering($raw),
            self::META_PROCESS     => self::sanitizeProcess($raw),
            self::META_ABOUT       => self::sanitizeAbout($raw),
            self::META_CLIENTS     => self::sanitizeClients($raw),
            self::META_ARTICLES    => self::sanitizeArticles($raw),
            self::META_FINAL_CTA   => self::sanitizeFinalCta($raw),
            default                => [],
        };
    }

    /**
     * @param array<mixed> $raw
     * @return array<int, array{slug: string, visible: bool}>
     */
    public static function sanitizeSections(array $raw): array
    {
        $registry = self::getSectionRegistry();
        $clean    = [];
        $seen     = [];

        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $slug = sanitize_key((string) ($row['slug'] ?? ''));
            if ($slug === '' || ! isset($registry[$slug]) || isset($seen[$slug])) {
                continue;
            }
            $seen[$slug] = true;
            $clean[]     = [
                'slug'    => $slug,
                'visible' => ! empty($row['visible']),
            ];
        }

        foreach (array_keys($registry) as $slug) {
            if (! isset($seen[$slug])) {
                $clean[] = [
                    'slug'    => $slug,
                    'visible' => true,
                ];
            }
        }

        return $clean;
    }

    /**
     * @param array<mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeHero(array $raw): array
    {
        $trustItems = [];
        if (isset($raw['trust_items']) && is_array($raw['trust_items'])) {
            foreach ($raw['trust_items'] as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $label = sanitize_text_field((string) ($row['label'] ?? ''));
                $value = sanitize_text_field((string) ($row['value'] ?? ''));
                $desc  = sanitize_text_field((string) ($row['description'] ?? ''));
                $icon  = sanitize_key((string) ($row['icon'] ?? ''));
                if ($value === '' && $label === '') {
                    continue;
                }
                $trustItems[] = [
                    'label'       => $label,
                    'value'       => $value,
                    'description' => $desc,
                    'icon'        => $icon,
                ];
            }
        }

        return [
            'kicker'              => sanitize_text_field((string) ($raw['kicker'] ?? '')),
            'primary_cta_label'   => sanitize_text_field((string) ($raw['primary_cta_label'] ?? '')),
            'primary_cta_url'     => SecurityGuard::sanitizeDestinationUrl((string) ($raw['primary_cta_url'] ?? '')),
            'secondary_cta_label' => sanitize_text_field((string) ($raw['secondary_cta_label'] ?? '')),
            'secondary_cta_url'   => SecurityGuard::sanitizeDestinationUrl((string) ($raw['secondary_cta_url'] ?? '')),
            'image_caption'       => sanitize_text_field((string) ($raw['image_caption'] ?? '')),
            'trust_items'         => $trustItems,
        ];
    }

    /**
     * @param array<mixed> $raw
     * @return array{items: array<int, array{icon: string, title: string, desc: string}>}
     */
    public static function sanitizeAdvantages(array $raw): array
    {
        $items = [];
        $rows  = isset($raw['items']) && is_array($raw['items']) ? $raw['items'] : [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = sanitize_text_field((string) ($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $items[] = [
                'icon'  => sanitize_key((string) ($row['icon'] ?? 'compass')) ?: 'compass',
                'title' => $title,
                'desc'  => sanitize_text_field((string) ($row['desc'] ?? '')),
            ];
        }

        return ['items' => $items];
    }

    /**
     * @param array<mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeCategories(array $raw): array
    {
        $items = [];
        $rows  = isset($raw['items']) && is_array($raw['items']) ? $raw['items'] : [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $termId      = absint($row['term_id'] ?? 0);
            $title       = sanitize_text_field((string) ($row['title'] ?? ''));
            $description = sanitize_text_field((string) ($row['description'] ?? ''));
            $slug        = sanitize_title((string) ($row['slug'] ?? ''));
            $url         = SecurityGuard::sanitizeDestinationUrl((string) ($row['url'] ?? ''));
            $imageId     = absint($row['image_id'] ?? 0);
            $fallbackImg = sanitize_file_name((string) ($row['fallback_img'] ?? ''));

            if ($termId <= 0 && $title === '') {
                continue;
            }

            $items[] = [
                'term_id'      => $termId,
                'slug'         => $slug,
                'title'        => $title,
                'description'  => $description,
                'image_id'     => $imageId,
                'url'          => $url,
                'fallback_img' => $fallbackImg,
                'featured'     => ! empty($row['featured']),
            ];
        }

        return [
            'heading'   => sanitize_text_field((string) ($raw['heading'] ?? '')),
            'subtitle'  => sanitize_text_field((string) ($raw['subtitle'] ?? '')),
            'cta_label' => sanitize_text_field((string) ($raw['cta_label'] ?? '')),
            'items'     => $items,
        ];
    }

    /**
     * @param array<mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeProducts(array $raw): array
    {
        $idsRaw = $raw['product_ids'] ?? [];
        if (is_string($idsRaw)) {
            $idsRaw = explode(',', $idsRaw);
        }

        return [
            'heading'      => sanitize_text_field((string) ($raw['heading'] ?? '')),
            'subtitle'     => sanitize_text_field((string) ($raw['subtitle'] ?? '')),
            'cta_label'    => sanitize_text_field((string) ($raw['cta_label'] ?? '')),
            'product_ids'  => SecurityGuard::sanitizeIntArray($idsRaw),
            'count'        => max(1, min(12, absint($raw['count'] ?? 7))),
            'show_samples' => ! empty($raw['show_samples']),
        ];
    }

    /**
     * @param array<mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeEngineering(array $raw): array
    {
        $points = [];
        if (isset($raw['points']) && is_array($raw['points'])) {
            foreach ($raw['points'] as $pt) {
                $cleanPt = sanitize_text_field((string) $pt);
                if ($cleanPt !== '') {
                    $points[] = $cleanPt;
                }
            }
        }

        return [
            'kicker'        => sanitize_text_field((string) ($raw['kicker'] ?? '')),
            'heading'       => sanitize_text_field((string) ($raw['heading'] ?? '')),
            'desc'          => sanitize_textarea_field((string) ($raw['desc'] ?? '')),
            'image_id'      => absint($raw['image_id'] ?? 0),
            'image_caption' => sanitize_text_field((string) ($raw['image_caption'] ?? '')),
            'cta_label'     => sanitize_text_field((string) ($raw['cta_label'] ?? '')),
            'cta_url'       => SecurityGuard::sanitizeDestinationUrl((string) ($raw['cta_url'] ?? '')),
            'points'        => $points,
        ];
    }

    /**
     * @param array<mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeProcess(array $raw): array
    {
        $steps = [];
        $rows  = isset($raw['steps']) && is_array($raw['steps']) ? $raw['steps'] : [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = sanitize_text_field((string) ($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $steps[] = [
                'icon'  => sanitize_key((string) ($row['icon'] ?? 'consult')) ?: 'consult',
                'title' => $title,
                'desc'  => sanitize_text_field((string) ($row['desc'] ?? '')),
            ];
        }

        return [
            'kicker'      => sanitize_text_field((string) ($raw['kicker'] ?? '')),
            'heading'     => sanitize_text_field((string) ($raw['heading'] ?? '')),
            'description' => sanitize_text_field((string) ($raw['description'] ?? '')),
            'steps'       => $steps,
        ];
    }

    /**
     * @param array<mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeAbout(array $raw): array
    {
        $paragraphs = [];
        if (isset($raw['paragraphs']) && is_array($raw['paragraphs'])) {
            foreach ($raw['paragraphs'] as $p) {
                $cleanP = sanitize_textarea_field((string) $p);
                if ($cleanP !== '') {
                    $paragraphs[] = $cleanP;
                }
            }
        }

        $values = [];
        if (isset($raw['values']) && is_array($raw['values'])) {
            foreach ($raw['values'] as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $label = sanitize_text_field((string) ($row['label'] ?? ''));
                if ($label === '') {
                    continue;
                }
                $values[] = [
                    'label'     => $label,
                    'highlight' => ! empty($row['highlight']),
                ];
            }
        }

        return [
            'kicker'        => sanitize_text_field((string) ($raw['kicker'] ?? '')),
            'heading'       => sanitize_text_field((string) ($raw['heading'] ?? '')),
            'image_id'      => absint($raw['image_id'] ?? 0),
            'image_caption' => sanitize_text_field((string) ($raw['image_caption'] ?? '')),
            'cta_label'     => sanitize_text_field((string) ($raw['cta_label'] ?? '')),
            'cta_url'       => SecurityGuard::sanitizeDestinationUrl((string) ($raw['cta_url'] ?? '')),
            'paragraphs'    => $paragraphs,
            'values'        => $values,
        ];
    }

    /**
     * @param array<mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeClients(array $raw): array
    {
        $items = [];
        $rows  = isset($raw['items']) && is_array($raw['items']) ? $raw['items'] : [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $imageId = absint($row['image_id'] ?? 0);
            if ($imageId <= 0) {
                continue;
            }
            $items[] = [
                'image_id' => $imageId,
                'name'     => sanitize_text_field((string) ($row['name'] ?? '')),
            ];
        }

        return [
            'heading'     => sanitize_text_field((string) ($raw['heading'] ?? '')),
            'description' => sanitize_text_field((string) ($raw['description'] ?? '')),
            'items'       => $items,
        ];
    }

    /**
     * @param array<mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeArticles(array $raw): array
    {
        return [
            'heading'     => sanitize_text_field((string) ($raw['heading'] ?? '')),
            'subtitle'    => sanitize_text_field((string) ($raw['subtitle'] ?? '')),
            'count'       => max(1, min(12, absint($raw['count'] ?? 3))),
            'orderby'     => self::sanitizeArticleOrderby((string) ($raw['orderby'] ?? 'date_desc')),
            'category_id' => absint($raw['category_id'] ?? 0),
            'cta_label'   => sanitize_text_field((string) ($raw['cta_label'] ?? '')),
            'show_topics' => ! empty($raw['show_topics']),
        ];
    }

    /**
     * @param array<mixed> $raw
     * @return array<string, mixed>
     */
    public static function sanitizeFinalCta(array $raw): array
    {
        return [
            'heading'               => sanitize_text_field((string) ($raw['heading'] ?? '')),
            'description'           => sanitize_textarea_field((string) ($raw['description'] ?? '')),
            'primary_label'         => sanitize_text_field((string) ($raw['primary_label'] ?? '')),
            'primary_url'           => SecurityGuard::sanitizeDestinationUrl((string) ($raw['primary_url'] ?? '')),
            'show_consultation_btn' => ! empty($raw['show_consultation_btn']),
            'consultation_label'    => sanitize_text_field((string) ($raw['consultation_label'] ?? '')),
            'secondary_label'       => sanitize_text_field((string) ($raw['secondary_label'] ?? '')),
            'secondary_url'         => SecurityGuard::sanitizeDestinationUrl((string) ($raw['secondary_url'] ?? '')),
            'show_whatsapp'         => ! empty($raw['show_whatsapp']),
            'show_direct_contact'   => ! empty($raw['show_direct_contact']),
        ];
    }

    public static function sanitizeArticleOrderby(string $orderby): string
    {
        $allowed = ['date_desc', 'date_asc', 'modified_desc', 'title_asc'];
        return in_array($orderby, $allowed, true) ? $orderby : 'date_desc';
    }
}
