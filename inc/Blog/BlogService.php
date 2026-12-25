<?php
/**
 * Top Machine — Unified Blog & Content Archive Service.
 *
 * Centralizes native WordPress blog business logic (template context,
 * hierarchical category navigation with count padding, breadcrumb trails,
 * primed term lookups, reading time, related posts, pagination, and optional
 * posts-per-page alignment) while keeping presentation strictly in template parts.
 *
 * Strictly scoped away from WooCommerce views (`is_woocommerce()`), homepage,
 * and admin screens.
 *
 * @package TopMachine\Blog
 */

declare(strict_types=1);

namespace TopMachine\Blog;

use TopMachine\Performance\VersionedCache;

if (! defined('ABSPATH')) {
    exit;
}

final class BlogService
{
    public static function register(): void
    {
        add_action('pre_get_posts', [self::class, 'filterMainArchiveQuery']);
    }

    /**
     * Determine whether the active front-end request is a native WordPress blog,
     * post archive, non-WooCommerce search, or single blog post view.
     * Mutually exclusive with Homepage and all WooCommerce views.
     */
    public static function isBlogView(): bool
    {
        if (is_front_page()) {
            return false;
        }

        if (
            function_exists('is_woocommerce')
            && (is_woocommerce() || (function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout()) || (function_exists('is_account_page') && is_account_page()))
        ) {
            return false;
        }

        if (is_home() || is_category() || is_tag() || is_author() || is_date() || is_singular('post') || is_search()) {
            return true;
        }

        if (is_archive()) {
            return true;
        }

        return false;
    }

    /**
     * Apply the optional blog posts-per-page setting strictly to the main
     * front-end blog/post archive query when explicitly configured (> 0).
     * Never modifies WooCommerce, search, or custom post type archive queries.
     */
    public static function filterMainArchiveQuery(\WP_Query $query): void
    {
        if (is_admin() || ! $query->is_main_query() || $query->is_front_page()) {
            return;
        }

        if (! ($query->is_home() || $query->is_category() || $query->is_tag() || $query->is_author() || $query->is_date())) {
            return;
        }

        if ($query->is_post_type_archive() || $query->is_tax()) {
            return;
        }

        $settings     = self::getSettings();
        $postsPerPage = (int) $settings['posts_per_page'];
        if ($postsPerPage > 0) {
            $query->set('posts_per_page', $postsPerPage);
        }
    }

    /**
     * Retrieve sanitized centralized blog presentation settings from `tm_theme_options`.
     *
     * @return array{
     *     columns: int,
     *     posts_per_page: int,
     *     show_featured: bool,
     *     show_excerpt: bool,
     *     show_date: bool,
     *     show_author: bool
     * }
     */
    public static function getSettings(): array
    {
        $cols = (int) tm_option('blog_columns', 3);
        if ($cols !== 2 && $cols !== 3) {
            $cols = 3;
        }

        $perPage = (int) tm_option('blog_posts_per_page', 0);
        if ($perPage < 0) {
            $perPage = 0;
        } elseif ($perPage > 24) {
            $perPage = 24;
        }

        return [
            'columns'        => $cols,
            'posts_per_page' => $perPage,
            'show_featured'  => ! empty(tm_option('blog_show_featured', true)),
            'show_excerpt'   => ! empty(tm_option('blog_show_excerpt', true)),
            'show_date'      => ! empty(tm_option('blog_show_date', true)),
            'show_author'    => ! empty(tm_option('blog_show_author', true)),
        ];
    }

    /**
     * Resolve the canonical WordPress Posts Page URL without ever returning a
     * homepage fragment anchor (safe for breadcrumbs, links, and JSON-LD).
     */
    public static function getBlogIndexUrl(): string
    {
        $postsPageId = (int) get_option('page_for_posts');
        if ($postsPageId > 0) {
            $link = get_permalink($postsPageId);
            if (is_string($link) && $link !== '' && ! str_contains($link, '#')) {
                return $link;
            }
        }

        $configured = trim((string) tm_option('nav_blog_url', ''));
        if ($configured !== '' && ! str_contains($configured, '#') && filter_var($configured, FILTER_VALIDATE_URL) !== false) {
            return $configured;
        }

        return '';
    }

    /**
     * Resolve the main blog heading from the assigned Posts Page title or fallback.
     */
    public static function getBlogIndexTitle(): string
    {
        $postsPageId = (int) get_option('page_for_posts');
        if ($postsPageId > 0) {
            $title = trim((string) get_the_title($postsPageId));
            if ($title !== '') {
                return $title;
            }
        }

        return __('مقالات و دانش فنی', 'top-machine');
    }

    /**
     * Resolve optional factual intro text for the main Blog Index (only on page 1).
     */
    public static function getBlogIndexDescription(): string
    {
        if (is_paged()) {
            return '';
        }

        $postsPageId = (int) get_option('page_for_posts');
        if ($postsPageId > 0) {
            $postsPage = get_post($postsPageId);
            if ($postsPage instanceof \WP_Post) {
                $excerpt = trim(wp_strip_all_tags((string) $postsPage->post_excerpt));
                if ($excerpt !== '') {
                    return $excerpt;
                }

                $content = trim(wp_strip_all_tags((string) $postsPage->post_content));
                if ($content !== '') {
                    return wp_trim_words($content, 36);
                }
            }
        }

        return __('مطالب تخصصی، راهنمای انتخاب ماشین‌آلات بسته‌بندی و تازه‌های فنی گروه فنی تاپ ماشین', 'top-machine');
    }

    /**
     * Resolve all non-empty WordPress post categories grouped by parent ID in one
     * cached query with `pad_counts => true` so parent categories whose posts live
     * in child categories remain visible with accurate aggregate counts.
     *
     * @return array<int, array<int, \WP_Term>>
     */
    public static function getHierarchicalCategories(): array
    {
        return VersionedCache::remember('blog_cat_tree', 600, static function (): array {
            $terms = get_terms([
                'taxonomy'   => 'category',
                'hide_empty' => true,
                'pad_counts' => true,
                'orderby'    => 'count',
                'order'      => 'DESC',
            ]);

            if (! is_array($terms)) {
                return [];
            }

            $defaultCatId = (int) get_option('default_category', 0);
            $validTerms   = array_values(array_filter(
                $terms,
                static fn(mixed $term): bool => $term instanceof \WP_Term && (int) $term->count > 0
            ));

            // Exclude WordPress's default "Uncategorized" term only when at least one other category exists.
            $hasNonDefault = false;
            foreach ($validTerms as $term) {
                if ((int) $term->term_id !== $defaultCatId) {
                    $hasNonDefault = true;
                    break;
                }
            }

            $byParent = [];
            foreach ($validTerms as $term) {
                if ($hasNonDefault && $defaultCatId > 0 && (int) $term->term_id === $defaultCatId) {
                    continue;
                }

                $parentId              = (int) $term->parent;
                $byParent[$parentId][] = $term;
            }

            return $byParent;
        });
    }

    /**
     * Resolve primary category for a post using WordPress's primed post-term cache
     * (`get_the_terms`) to avoid N+1 database queries inside archive loops.
     */
    public static function getPrimaryCategory(int $postId): ?\WP_Term
    {
        if ($postId <= 0) {
            return null;
        }

        $terms = get_the_terms($postId, 'category');
        if (! is_array($terms) || empty($terms)) {
            return null;
        }

        $defaultCatId = (int) get_option('default_category', 0);
        $selected     = null;

        foreach ($terms as $term) {
            if (! $term instanceof \WP_Term) {
                continue;
            }
            if ($defaultCatId > 0 && (int) $term->term_id === $defaultCatId && count($terms) > 1) {
                continue;
            }
            if ($selected === null || (int) $term->parent > 0) {
                $selected = $term;
                if ((int) $term->parent > 0) {
                    break;
                }
            }
        }

        return $selected instanceof \WP_Term ? $selected : null;
    }

    /**
     * Estimate article reading time in minutes (Persian & English word count at ~200 wpm).
     */
    public static function getReadingTimeMinutes(int $postId): int
    {
        $content = (string) get_post_field('post_content', $postId);
        $plain   = trim(wp_strip_all_tags(strip_shortcodes($content)));
        if ($plain === '') {
            return 0;
        }

        $words = preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY);
        $count = is_array($words) ? count($words) : 0;
        if ($count === 0) {
            return 0;
        }

        return max(1, (int) ceil($count / 200));
    }

    /**
     * Build a clean, valid breadcrumb trail for the active blog or archive view.
     * Never injects `#` fragment URLs or fabricated nodes.
     *
     * @return array<int, array{label: string, url: string}>
     */
    public static function getBreadcrumbs(): array
    {
        $crumbs = [
            [
                'label' => __('خانه', 'top-machine'),
                'url'   => home_url('/'),
            ],
        ];

        $blogUrl   = self::getBlogIndexUrl();
        $blogTitle = self::getBlogIndexTitle();

        if (is_home()) {
            $crumbs[] = [
                'label' => $blogTitle,
                'url'   => '',
            ];
            return $crumbs;
        }

        if ($blogUrl !== '' && ! is_search()) {
            $crumbs[] = [
                'label' => $blogTitle,
                'url'   => $blogUrl,
            ];
        }

        if (is_category()) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $ancestors = get_ancestors((int) $term->term_id, 'category', 'taxonomy');
                if (is_array($ancestors) && ! empty($ancestors)) {
                    foreach (array_reverse($ancestors) as $ancestorId) {
                        $ancestor = get_term((int) $ancestorId, 'category');
                        if ($ancestor instanceof \WP_Term) {
                            $link = get_term_link($ancestor);
                            if (is_string($link) && $link !== '') {
                                $crumbs[] = [
                                    'label' => (string) $ancestor->name,
                                    'url'   => $link,
                                ];
                            }
                        }
                    }
                }
                $crumbs[] = [
                    'label' => (string) $term->name,
                    'url'   => '',
                ];
            }
            return $crumbs;
        }

        if (is_tag()) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $crumbs[] = [
                    'label' => sprintf(
                        /* translators: %s: Tag name */
                        __('برچسب: %s', 'top-machine'),
                        (string) $term->name
                    ),
                    'url' => '',
                ];
            }
            return $crumbs;
        }

        if (is_author()) {
            $author = get_queried_object();
            if ($author instanceof \WP_User) {
                $crumbs[] = [
                    'label' => (string) $author->display_name,
                    'url'   => '',
                ];
            }
            return $crumbs;
        }

        if (is_date()) {
            $crumbs[] = [
                'label' => self::getDateArchiveTitle(),
                'url'   => '',
            ];
            return $crumbs;
        }

        if (is_search()) {
            $query    = trim((string) get_search_query(false));
            $crumbs[] = [
                'label' => $query !== ''
                    ? sprintf(
                        /* translators: %s: Search query */
                        __('جستجو: %s', 'top-machine'),
                        $query
                    )
                    : __('جستجو', 'top-machine'),
                'url' => '',
            ];
            return $crumbs;
        }

        if (is_singular('post')) {
            $postId = (int) get_queried_object_id();
            $cat    = self::getPrimaryCategory($postId);
            if ($cat instanceof \WP_Term) {
                $catLink = get_term_link($cat);
                if (is_string($catLink) && $catLink !== '') {
                    $crumbs[] = [
                        'label' => (string) $cat->name,
                        'url'   => $catLink,
                    ];
                }
            }
            $crumbs[] = [
                'label' => (string) get_the_title($postId),
                'url'   => '',
            ];
            return $crumbs;
        }

        if (is_archive()) {
            $crumbs[] = [
                'label' => wp_strip_all_tags((string) get_the_archive_title()),
                'url'   => '',
            ];
        }

        return $crumbs;
    }

    /**
     * Extract year, month, and day from native date archive query vars,
     * supporting both pretty permalinks (`year`/`monthnum`/`day`) and plain
     * permalinks (`?m=YYYY`, `?m=YYYYMM`, `?m=YYYYMMDD`).
     *
     * @return array{year: int, month: int, day: int}
     */
    public static function getDateArchiveParts(): array
    {
        $year  = absint(get_query_var('year'));
        $month = absint(get_query_var('monthnum'));
        $day   = absint(get_query_var('day'));

        if ($year === 0) {
            $m = preg_replace('/[^0-9]/', '', (string) get_query_var('m')) ?? '';
            if (strlen($m) >= 4) {
                $year = absint(substr($m, 0, 4));
            }
            if ($month === 0 && strlen($m) >= 6) {
                $month = absint(substr($m, 4, 2));
            }
            if ($day === 0 && strlen($m) >= 8) {
                $day = absint(substr($m, 6, 2));
            }
        }

        if ($month < 1 || $month > 12) {
            $month = 0;
        }
        if ($day < 1 || $day > 31) {
            $day = 0;
        }

        return [
            'year'  => $year,
            'month' => $month,
            'day'   => $day,
        ];
    }

    /**
     * Build a clean, localized Persian date archive heading (day, month, or year)
     * directly from date query vars so it works accurately in `<head>` and on
     * empty date archives without relying on loop-dependent `get_the_date()`.
     */
    public static function getDateArchiveTitle(): string
    {
        $parts = self::getDateArchiveParts();
        $year  = $parts['year'];
        $month = $parts['month'];
        $day   = $parts['day'];
        $utc   = new \DateTimeZone('UTC');

        if (is_day()) {
            $formatted = ($year > 0 && $month > 0 && $day > 0)
                ? wp_date((string) get_option('date_format', 'Y/m/d'), gmmktime(12, 0, 0, $month, $day, $year), $utc)
                : (string) get_the_date();

            if (is_string($formatted) && trim($formatted) !== '') {
                return sprintf(
                    /* translators: %s: Formatted day date */
                    __('آرشیو روزانه: %s', 'top-machine'),
                    $formatted
                );
            }
        }

        if (is_month()) {
            $monthFormat = _x('F Y', 'monthly archives date format', 'top-machine');
            $formatted   = ($year > 0 && $month > 0)
                ? wp_date($monthFormat, gmmktime(12, 0, 0, $month, 1, $year), $utc)
                : (string) get_the_date($monthFormat);

            if (is_string($formatted) && trim($formatted) !== '') {
                return sprintf(
                    /* translators: %s: Formatted month and year */
                    __('آرشیو ماهانه: %s', 'top-machine'),
                    $formatted
                );
            }
        }

        if (is_year()) {
            $yearFormat = _x('Y', 'yearly archives date format', 'top-machine');
            $formatted  = $year > 0
                ? wp_date($yearFormat, gmmktime(12, 0, 0, 1, 1, $year), $utc)
                : (string) get_the_date($yearFormat);

            if (is_string($formatted) && trim($formatted) !== '') {
                return sprintf(
                    /* translators: %s: Formatted year */
                    __('آرشیو سالانه: %s', 'top-machine'),
                    $formatted
                );
            }
        }

        return __('آرشیو زمانی مقالات', 'top-machine');
    }

    /**
     * Resolve a concise Persian label for mixed search results post types.
     */
    public static function getPostTypeBadge(string $postType): string
    {
        return match ($postType) {
            'post'    => __('مقاله', 'top-machine'),
            'product' => __('محصول', 'top-machine'),
            'page'    => __('برگه', 'top-machine'),
            default   => (static function (string $type): string {
                $obj = get_post_type_object($type);
                return ($obj instanceof \WP_Post_Type && isset($obj->labels->singular_name))
                    ? (string) $obj->labels->singular_name
                    : '';
            })($postType),
        };
    }

    /**
     * Retrieve up to `$limit` meaningful related posts for a single article,
     * matching by shared categories (then tags) in a single lightweight cached query.
     *
     * @return array<int, array{
     *     id: int,
     *     title: string,
     *     permalink: string,
     *     excerpt: string,
     *     date_iso: string,
     *     date_display: string,
     *     thumb_id: int,
     *     category_name: string,
     *     category_url: string
     * }>
     */
    public static function getRelatedPosts(int $postId, int $limit = 3): array
    {
        if ($postId <= 0 || $limit <= 0) {
            return [];
        }

        return VersionedCache::remember('blog_related_' . $postId . '_' . $limit, 600, static function () use ($postId, $limit): array {
            $catTerms = get_the_terms($postId, 'category');
            $catIds   = [];
            if (is_array($catTerms)) {
                foreach ($catTerms as $t) {
                    if ($t instanceof \WP_Term) {
                        $catIds[] = (int) $t->term_id;
                    }
                }
            }

            $tagTerms = get_the_terms($postId, 'post_tag');
            $tagIds   = [];
            if (is_array($tagTerms)) {
                foreach ($tagTerms as $t) {
                    if ($t instanceof \WP_Term) {
                        $tagIds[] = (int) $t->term_id;
                    }
                }
            }

            $args = [
                'post_type'              => 'post',
                'post_status'            => 'publish',
                'posts_per_page'         => $limit,
                'post__not_in'           => [$postId],
                'ignore_sticky_posts'    => true,
                'no_found_rows'          => true,
                'has_password'           => false,
                'update_post_meta_cache' => true,
                'update_post_term_cache' => true,
            ];

            if (! empty($catIds)) {
                $args['category__in'] = $catIds;
            } elseif (! empty($tagIds)) {
                $args['tag__in'] = $tagIds;
            }

            $query = new \WP_Query($args);
            $items = [];

            if ($query->have_posts()) {
                foreach ($query->posts as $relPost) {
                    if (! $relPost instanceof \WP_Post) {
                        continue;
                    }
                    $relId   = (int) $relPost->ID;
                    $primary = self::getPrimaryCategory($relId);
                    $catName = $primary instanceof \WP_Term ? (string) $primary->name : '';
                    $catLink = $primary instanceof \WP_Term ? get_term_link($primary) : '';
                    $rawDesc = trim(wp_strip_all_tags((string) get_the_excerpt($relPost)));

                    $items[] = [
                        'id'            => $relId,
                        'title'         => (string) get_the_title($relPost),
                        'permalink'     => (string) get_permalink($relPost),
                        'excerpt'       => $rawDesc !== '' ? wp_trim_words($rawDesc, 20) : '',
                        'date_iso'      => (string) get_the_date('c', $relPost),
                        'date_display'  => (string) get_the_date('', $relPost),
                        'thumb_id'      => (int) get_post_thumbnail_id($relId),
                        'category_name' => $catName,
                        'category_url'  => is_string($catLink) ? $catLink : '',
                    ];
                }
            }

            wp_reset_postdata();

            return $items;
        });
    }

    /**
     * Render accessible, RTL-friendly native WordPress pagination matching `.tm-pagination`.
     */
    public static function renderPagination(): void
    {
        the_posts_pagination([
            'mid_size'           => 2,
            'prev_text'          => '<span aria-hidden="true">&rarr;</span><span class="screen-reader-text">' . esc_html__('صفحه قبلی', 'top-machine') . '</span>',
            'next_text'          => '<span aria-hidden="true">&larr;</span><span class="screen-reader-text">' . esc_html__('صفحه بعدی', 'top-machine') . '</span>',
            'screen_reader_text' => __('ناوبری صفحات مقالات', 'top-machine'),
            'aria_label'         => __('صفحه‌بندی مقالات', 'top-machine'),
            'class'              => 'tm-pagination',
        ]);
    }
}
