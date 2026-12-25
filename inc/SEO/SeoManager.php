<?php
/**
 * Top Machine — Non-Conflicting SEO, OpenGraph & Factual Structured Data.
 *
 * Automatically yields completely to dedicated SEO plugins (Rank Math & Pro,
 * Yoast SEO, SEOPress, All in One SEO) to prevent duplicate meta descriptions,
 * canonical links, OpenGraph tags, or JSON-LD schemas.
 *
 * When no dedicated SEO plugin is active:
 * - Outputs factual Organization schema on the front page.
 * - Outputs context-aware meta descriptions, OpenGraph tags, self-referencing
 *   archive canonicals (preserving pagination and never duplicating WordPress
 *   core's `rel_canonical()` on singular posts), BlogPosting schema on single
 *   posts, and BreadcrumbList schema on blog/archive views.
 * - Never emits Product or WooCommerce BreadcrumbList schema (owned by WooCommerce).
 *
 * @package TopMachine\SEO
 */

declare(strict_types=1);

namespace TopMachine\SEO;

use TopMachine\Blog\BlogService;

if (! defined('ABSPATH')) {
    exit;
}

final class SeoManager
{
    public static function register(): void
    {
        add_action('wp_head', [self::class, 'outputHeadMeta'], 5);
    }

    public static function hasDedicatedSeoPlugin(): bool
    {
        return defined('WPSEO_VERSION')
            || defined('RANK_MATH_VERSION')
            || class_exists('RankMath')
            || defined('SEOPRESS_VERSION')
            || defined('AIOSEO_VERSION');
    }

    public static function outputHeadMeta(): void
    {
        if (self::hasDedicatedSeoPlugin()) {
            return;
        }

        $isWooView = function_exists('is_woocommerce')
            && (is_woocommerce() || (function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout()) || (function_exists('is_account_page') && is_account_page()));

        $brandName = (string) tm_option('brand_name', get_bloginfo('name'));
        $title     = wp_get_document_title();
        $isPost    = is_singular('post');
        $desc      = self::resolveMetaDescription();

        // WordPress core `rel_canonical()` already outputs <link rel="canonical"> on singular views.
        // Emit <link rel="canonical"> only for front page and non-singular, non-WooCommerce blog archives.
        $archiveCanonical = '';
        $ogUrl            = '';

        if (is_front_page()) {
            $ogUrl = home_url('/');
            // WordPress core `rel_canonical()` already emits canonical when a static front page is assigned (`is_singular()`).
            if (! is_singular()) {
                $archiveCanonical = $ogUrl;
            }
        } elseif ($isPost) {
            $postCanonical = wp_get_canonical_url();
            $ogUrl         = is_string($postCanonical) && $postCanonical !== '' ? $postCanonical : (string) get_permalink();
        } elseif (! $isWooView && ! is_search() && ! is_404() && (is_home() || is_category() || is_tag() || is_author() || is_date())) {
            $archiveCanonical = self::resolveArchiveCanonical();
            $ogUrl            = $archiveCanonical;
        }

        if ($desc !== '') {
            echo '<meta name="description" content="' . esc_attr($desc) . '" />' . "\n";
        }
        if ($archiveCanonical !== '') {
            echo '<link rel="canonical" href="' . esc_url($archiveCanonical) . '" />' . "\n";
        }

        echo '<meta property="og:site_name" content="' . esc_attr($brandName) . '" />' . "\n";
        echo '<meta property="og:title" content="' . esc_attr($title) . '" />' . "\n";
        echo '<meta property="og:type" content="' . esc_attr($isPost ? 'article' : 'website') . '" />' . "\n";
        if ($ogUrl !== '') {
            echo '<meta property="og:url" content="' . esc_url($ogUrl) . '" />' . "\n";
        }
        if ($desc !== '') {
            echo '<meta property="og:description" content="' . esc_attr($desc) . '" />' . "\n";
        }

        if (is_front_page()) {
            self::outputFrontPageMetaAndSchema($brandName);
            return;
        }

        if ($isWooView) {
            return;
        }

        if ($isPost) {
            self::outputSinglePostMetaAndSchema($brandName, $desc);
        }

        if (! is_search() && class_exists(BlogService::class) && BlogService::isBlogView()) {
            self::outputBlogBreadcrumbSchema();
        }
    }

    private static function resolveMetaDescription(): string
    {
        if (is_front_page()) {
            $heroData = \TopMachine\Homepage\HomepageRepository::getHeroData();
            if (is_array($heroData) && trim((string) ($heroData['description'] ?? '')) !== '') {
                return trim(wp_strip_all_tags((string) $heroData['description']));
            }
            return trim(wp_strip_all_tags((string) get_bloginfo('description')));
        }

        if (is_singular('post')) {
            $postId = (int) get_queried_object_id();
            if ($postId <= 0 || post_password_required($postId)) {
                return '';
            }
            $excerpt = trim(wp_strip_all_tags((string) get_the_excerpt($postId)));
            if ($excerpt !== '') {
                return wp_trim_words($excerpt, 28);
            }
            $content = trim(wp_strip_all_tags(strip_shortcodes((string) get_post_field('post_content', $postId))));
            return $content !== '' ? wp_trim_words($content, 28) : '';
        }

        if (is_category() || is_tag()) {
            $termDesc = trim(wp_strip_all_tags((string) term_description()));
            if ($termDesc !== '') {
                return wp_trim_words($termDesc, 28);
            }
        }

        if (is_author()) {
            $author = get_queried_object();
            if ($author instanceof \WP_User) {
                $bio = trim(wp_strip_all_tags((string) get_the_author_meta('description', (int) $author->ID)));
                if ($bio !== '') {
                    return wp_trim_words($bio, 28);
                }
            }
        }

        if (is_home() && class_exists(BlogService::class)) {
            $blogDesc = trim(wp_strip_all_tags(BlogService::getBlogIndexDescription()));
            if ($blogDesc !== '') {
                return $blogDesc;
            }
        }

        return trim(wp_strip_all_tags((string) get_bloginfo('description')));
    }

    /**
     * Resolve a clean, self-referencing canonical URL for non-singular blog archives,
     * preserving pagination (`/page/2/`) without leaking arbitrary `REQUEST_URI` query params.
     */
    private static function resolveArchiveCanonical(): string
    {
        $base = '';

        if (is_home() && class_exists(BlogService::class)) {
            $base = BlogService::getBlogIndexUrl();
        } elseif (is_category() || is_tag()) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $link = get_term_link($term);
                $base = is_string($link) ? $link : '';
            }
        } elseif (is_author()) {
            $author = get_queried_object();
            if ($author instanceof \WP_User) {
                $base = (string) get_author_posts_url((int) $author->ID);
            }
        } elseif (is_date()) {
            $parts = class_exists(BlogService::class)
                ? BlogService::getDateArchiveParts()
                : [
                    'year'  => absint(get_query_var('year')),
                    'month' => absint(get_query_var('monthnum')),
                    'day'   => absint(get_query_var('day')),
                ];

            if (is_day() && $parts['year'] > 0 && $parts['month'] > 0 && $parts['day'] > 0) {
                $base = (string) get_day_link($parts['year'], $parts['month'], $parts['day']);
            } elseif (is_month() && $parts['year'] > 0 && $parts['month'] > 0) {
                $base = (string) get_month_link($parts['year'], $parts['month']);
            } elseif (is_year() && $parts['year'] > 0) {
                $base = (string) get_year_link($parts['year']);
            }
        }

        if ($base === '') {
            return '';
        }

        $paged = max(1, (int) get_query_var('paged'));
        if ($paged <= 1) {
            return $base;
        }

        global $wp_rewrite;
        if ($wp_rewrite instanceof \WP_Rewrite && $wp_rewrite->using_permalinks() && ! str_contains($base, '?')) {
            return trailingslashit($base) . user_trailingslashit($wp_rewrite->pagination_base . '/' . $paged, 'paged');
        }

        return add_query_arg('paged', $paged, $base);
    }

    private static function outputFrontPageMetaAndSchema(string $brandName): void
    {
        $heroData  = \TopMachine\Homepage\HomepageRepository::getHeroData();
        $heroImgId = is_array($heroData) ? absint($heroData['image_id'] ?? 0) : 0;
        $ogImg     = tm_resolve_image($heroImgId, 'tm-hero', 'hero-carton-sealer.jpg', $brandName);
        if ($ogImg['url'] !== '') {
            echo '<meta property="og:image" content="' . esc_url($ogImg['url']) . '" />' . "\n";
        }

        $phone    = trim((string) tm_option('contact_phone', ''));
        $email    = trim((string) tm_option('contact_email', ''));
        $address  = trim((string) tm_option('contact_address', ''));
        $locality = trim((string) tm_option('contact_location_short', ''));

        $orgSchema = [
            '@context'      => 'https://schema.org',
            '@type'         => 'Organization',
            'name'          => $brandName,
            'alternateName' => (string) tm_option('brand_name_en', 'Top Machine'),
            'url'           => home_url('/'),
        ];

        if ($phone !== '') {
            $orgSchema['telephone'] = $phone;
        }
        if ($email !== '') {
            $orgSchema['email'] = $email;
        }
        if ($address !== '' || $locality !== '') {
            $postal = [
                '@type'          => 'PostalAddress',
                'addressCountry' => 'IR',
            ];
            if ($address !== '') {
                $postal['streetAddress'] = $address;
            }
            if ($locality !== '') {
                $postal['addressLocality'] = $locality;
            }
            $orgSchema['address'] = $postal;
        }

        $sameAs = array_values(array_filter([
            (string) tm_option('instagram_url', ''),
            (string) tm_option('telegram_url', ''),
            (string) tm_option('whatsapp_url', ''),
        ], static fn(string $u): bool => filter_var($u, FILTER_VALIDATE_URL) !== false));

        if (! empty($sameAs)) {
            $orgSchema['sameAs'] = $sameAs;
        }

        self::emitJsonLd($orgSchema);
    }

    private static function outputSinglePostMetaAndSchema(string $brandName, string $desc): void
    {
        $postId = (int) get_queried_object_id();
        if ($postId <= 0 || post_password_required($postId)) {
            return;
        }

        $permalink    = (string) get_permalink($postId);
        $publishedIso = (string) get_the_date('c', $postId);
        $modifiedIso  = (string) get_the_modified_date('c', $postId);

        if ($publishedIso !== '') {
            echo '<meta property="article:published_time" content="' . esc_attr($publishedIso) . '" />' . "\n";
        }
        if ($modifiedIso !== '') {
            echo '<meta property="article:modified_time" content="' . esc_attr($modifiedIso) . '" />' . "\n";
        }

        $thumbId  = (int) get_post_thumbnail_id($postId);
        $thumbUrl = $thumbId > 0 ? wp_get_attachment_image_url($thumbId, 'large') : false;
        if (is_string($thumbUrl) && $thumbUrl !== '') {
            echo '<meta property="og:image" content="' . esc_url($thumbUrl) . '" />' . "\n";
        }

        $publisher = [
            '@type' => 'Organization',
            'name'  => $brandName,
            'url'   => home_url('/'),
        ];
        $logoId = (int) get_theme_mod('custom_logo', 0);
        if ($logoId > 0) {
            $logoUrl = wp_get_attachment_image_url($logoId, 'full');
            if (is_string($logoUrl) && $logoUrl !== '') {
                $publisher['logo'] = [
                    '@type' => 'ImageObject',
                    'url'   => $logoUrl,
                ];
            }
        }

        $schema = [
            '@context'         => 'https://schema.org',
            '@type'            => 'BlogPosting',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id'   => $permalink,
            ],
            'headline'         => self::decodePlainText((string) get_the_title($postId)),
            'url'              => $permalink,
            'datePublished'    => $publishedIso,
            'dateModified'     => $modifiedIso !== '' ? $modifiedIso : $publishedIso,
            'publisher'        => $publisher,
            'inLanguage'       => get_bloginfo('language'),
        ];

        $cleanDesc = self::decodePlainText($desc);
        if ($cleanDesc !== '') {
            $schema['description'] = $cleanDesc;
        }

        if (is_string($thumbUrl) && $thumbUrl !== '') {
            $schema['image'] = [$thumbUrl];
        }

        $authorId   = (int) get_post_field('post_author', $postId);
        $authorName = $authorId > 0 ? self::decodePlainText((string) get_the_author_meta('display_name', $authorId)) : '';
        if ($authorName !== '') {
            $authorSchema = [
                '@type' => 'Person',
                'name'  => $authorName,
            ];
            $authorUrl = (string) get_author_posts_url($authorId);
            if ($authorUrl !== '') {
                $authorSchema['url'] = $authorUrl;
            }
            $schema['author'] = $authorSchema;
        }

        if (class_exists(BlogService::class)) {
            $primaryCat = BlogService::getPrimaryCategory($postId);
            if ($primaryCat instanceof \WP_Term) {
                $schema['articleSection'] = self::decodePlainText((string) $primaryCat->name);
            }
        }

        self::emitJsonLd($schema);
    }

    private static function outputBlogBreadcrumbSchema(): void
    {
        $crumbs = BlogService::getBreadcrumbs();
        if (count($crumbs) < 2) {
            return;
        }

        $items    = [];
        $position = 1;
        foreach ($crumbs as $crumb) {
            $label = self::decodePlainText((string) ($crumb['label'] ?? ''));
            $url   = trim((string) ($crumb['url'] ?? ''));
            if ($label === '') {
                continue;
            }

            $item = [
                '@type'    => 'ListItem',
                'position' => $position,
                'name'     => $label,
            ];
            if ($url !== '') {
                $item['item'] = $url;
            }
            $items[] = $item;
            $position++;
        }

        if (count($items) < 2) {
            return;
        }

        self::emitJsonLd([
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $items,
        ]);
    }

    private static function decodePlainText(string $value): string
    {
        return trim(html_entity_decode(wp_strip_all_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function emitJsonLd(array $payload): void
    {
        $json = wp_json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        if (is_string($json) && $json !== '') {
            echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
        }
    }
}
