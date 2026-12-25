<?php
/**
 * Top Machine — Single-Owner Technical SEO, Robots, Sitemaps & Structured Data.
 *
 * Designed as a clean, plugin-independent baseline with granular module-level
 * coexistence for major WordPress SEO plugins (Rank Math / Pro, Yoast SEO,
 * SEOPress, All in One SEO, The SEO Framework, Slim SEO):
 *
 * - Yields head meta, canonicals, Open Graph, Twitter Cards, and `wp_robots`
 *   directives when a dedicated SEO plugin manages them.
 * - Yields JSON-LD `@graph` output only when an active SEO plugin has its
 *   Schema / Rich Snippets module active (preventing silent schema loss when
 *   a plugin's schema module is intentionally disabled).
 * - Yields XML sitemap hygiene filters when a dedicated SEO plugin owns sitemaps;
 *   otherwise hardens native WordPress core sitemaps (`/wp-sitemap.xml`).
 * - Delegates breadcrumbs cleanly when an active SEO plugin has breadcrumbs
 *   enabled, preventing duplicate breadcrumb markup or `BreadcrumbList` JSON-LD.
 * - Preserves WooCommerce Product JSON-LD ownership while removing fabricated
 *   `$0` offers on inquiry-only / unpriced industrial machinery products.
 *
 * @package TopMachine\SEO
 */

declare(strict_types=1);

namespace TopMachine\SEO;

use TopMachine\Blog\BlogService;
use TopMachine\Homepage\HomepageRepository;
use TopMachine\WooCommerce\CatalogService;

if (! defined('ABSPATH')) {
    exit;
}

final class SeoManager
{
    public static function register(): void
    {
        add_action('wp_head', [self::class, 'outputHeadMeta'], 5);
        add_filter('wp_robots', [self::class, 'filterRobots'], 20);
        add_filter('wp_sitemaps_posts_query_args', [self::class, 'filterSitemapPostsQueryArgs'], 20, 2);
        add_filter('wp_sitemaps_taxonomies', [self::class, 'filterSitemapTaxonomies'], 20);
        add_filter('woocommerce_structured_data_product', [self::class, 'filterWooCommerceProductSchema'], 20, 2);
    }

    /**
     * Detect whether any major dedicated SEO plugin is active.
     */
    public static function hasDedicatedSeoPlugin(): bool
    {
        return defined('WPSEO_VERSION')
            || defined('RANK_MATH_VERSION')
            || class_exists('RankMath')
            || defined('SEOPRESS_VERSION')
            || function_exists('seopress_init')
            || defined('AIOSEO_VERSION')
            || defined('THE_SEO_FRAMEWORK_VERSION')
            || defined('SLIM_SEO_VER');
    }

    /**
     * Whether an active SEO plugin owns head metadata, canonicals, and social tags.
     */
    public static function seoPluginManagesHeadMeta(): bool
    {
        return self::hasDedicatedSeoPlugin();
    }

    /**
     * Whether an active SEO plugin owns `wp_robots` directives.
     */
    public static function seoPluginManagesRobots(): bool
    {
        return self::hasDedicatedSeoPlugin();
    }

    /**
     * Whether an active SEO plugin owns XML sitemaps (otherwise WordPress core owns them).
     */
    public static function seoPluginManagesSitemaps(): bool
    {
        if (defined('RANK_MATH_VERSION') || class_exists('RankMath')) {
            if (class_exists('\RankMath\Helper') && method_exists('\RankMath\Helper', 'is_module_active')) {
                return (bool) \RankMath\Helper::is_module_active('sitemap');
            }
            return true;
        }

        if (defined('WPSEO_VERSION')) {
            if (class_exists('\WPSEO_Options') && method_exists('\WPSEO_Options', 'get')) {
                return (bool) \WPSEO_Options::get('enable_xml_sitemap', true);
            }
            return true;
        }

        return defined('SEOPRESS_VERSION')
            || function_exists('seopress_init')
            || defined('AIOSEO_VERSION')
            || defined('THE_SEO_FRAMEWORK_VERSION')
            || defined('SLIM_SEO_VER');
    }

    /**
     * Granular module-level check for JSON-LD Schema ownership.
     * Prevents silent schema disappearance when Rank Math is active with its
     * Rich Snippets / Schema module disabled.
     */
    public static function seoPluginManagesSchema(): bool
    {
        if (defined('RANK_MATH_VERSION') || class_exists('RankMath')) {
            if (class_exists('\RankMath\Helper') && method_exists('\RankMath\Helper', 'is_module_active')) {
                return (bool) \RankMath\Helper::is_module_active('rich-snippet');
            }
            return true;
        }

        if (
            defined('WPSEO_VERSION')
            || defined('SEOPRESS_VERSION')
            || function_exists('seopress_init')
            || defined('AIOSEO_VERSION')
            || defined('THE_SEO_FRAMEWORK_VERSION')
            || defined('SLIM_SEO_VER')
        ) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether an active SEO plugin has its breadcrumb feature enabled.
     */
    public static function seoPluginManagesBreadcrumbs(): bool
    {
        if (function_exists('rank_math_the_breadcrumbs') || function_exists('rank_math_get_breadcrumbs')) {
            if (class_exists('\RankMath\Helper') && method_exists('\RankMath\Helper', 'is_breadcrumbs_enabled')) {
                return (bool) \RankMath\Helper::is_breadcrumbs_enabled();
            }
        }

        if (function_exists('yoast_breadcrumb') && class_exists('\WPSEO_Options') && method_exists('\WPSEO_Options', 'get')) {
            return (bool) \WPSEO_Options::get('breadcrumbs-enable', false);
        }

        if (function_exists('seopress_display_breadcrumbs')) {
            $proOptions = get_option('seopress_pro_option_name');
            if (is_array($proOptions) && ! empty($proOptions['seopress_breadcrumbs_enable'])) {
                return true;
            }
        }

        if (function_exists('aioseo_breadcrumbs') && function_exists('aioseo')) {
            $aioseo = aioseo();
            if (is_object($aioseo) && isset($aioseo->options->breadcrumbs->enable) && (bool) $aioseo->options->breadcrumbs->enable) {
                return true;
            }
        }

        return false;
    }

    /**
     * Render enabled SEO plugin breadcrumbs cleanly inside Top Machine's
     * `.tm-breadcrumb` wrapper. Returns true only when non-empty HTML was output.
     */
    public static function renderPluginBreadcrumbs(): bool
    {
        if (! self::seoPluginManagesBreadcrumbs()) {
            return false;
        }

        $html = '';

        if (function_exists('rank_math_get_breadcrumbs')) {
            $raw  = rank_math_get_breadcrumbs();
            $html = is_string($raw) ? trim($raw) : '';
        } elseif (function_exists('rank_math_the_breadcrumbs')) {
            ob_start();
            rank_math_the_breadcrumbs();
            $html = trim((string) ob_get_clean());
        } elseif (function_exists('yoast_breadcrumb')) {
            $raw  = yoast_breadcrumb(
                '<nav class="tm-breadcrumb tm-breadcrumb--plugin" aria-label="' . esc_attr__('مسیر صفحه', 'top-machine') . '">',
                '</nav>',
                false
            );
            $html = is_string($raw) ? trim($raw) : '';
            if ($html !== '') {
                echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by Yoast SEO.
                return true;
            }
            return false;
        } elseif (function_exists('seopress_display_breadcrumbs')) {
            ob_start();
            seopress_display_breadcrumbs();
            $html = trim((string) ob_get_clean());
        } elseif (function_exists('aioseo_breadcrumbs')) {
            ob_start();
            aioseo_breadcrumbs();
            $html = trim((string) ob_get_clean());
        }

        if ($html === '') {
            return false;
        }

        echo '<div class="tm-breadcrumb tm-breadcrumb--plugin">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output generated by active SEO plugin.
        return true;
    }

    /**
     * Output non-conflicting head metadata, canonical URLs, Open Graph,
     * Twitter Cards, and connected `@graph` JSON-LD.
     */
    public static function outputHeadMeta(): void
    {
        if (is_admin() || is_feed() || is_embed()) {
            return;
        }

        $suppressPublicSeo = self::shouldSuppressPublicMetadata();
        if ($suppressPublicSeo) {
            return;
        }

        $managesHead   = self::seoPluginManagesHeadMeta();
        $managesSchema = self::seoPluginManagesSchema();

        if ($managesHead && $managesSchema) {
            return;
        }

        $brandName = self::decodePlainText((string) tm_option('brand_name', (string) get_bloginfo('name')));
        $title     = self::decodePlainText((string) wp_get_document_title());
        $desc      = self::resolveMetaDescription();
        $canonical = self::resolveCanonicalUrl();
        $imageMeta = self::resolvePrimaryImageMeta();

        if (! $managesHead) {
            self::outputMetaAndSocialTags($brandName, $title, $desc, $canonical, $imageMeta);
        }

        if (! $managesSchema) {
            self::outputConnectedGraphSchema($brandName, $title, $desc, $canonical, $imageMeta);
        }
    }

    /**
     * Manage native WordPress `wp_robots` directives when no SEO plugin owns them.
     * Accepts `mixed` defensively to remain safe under PHP 8.1+ `strict_types=1`.
     *
     * @param mixed $robots
     * @return array<string, mixed>
     */
    public static function filterRobots(mixed $robots): array
    {
        $directives = is_array($robots) ? $robots : [];

        if (is_admin() || self::seoPluginManagesRobots()) {
            return $directives;
        }

        // Transactional, account, and WooCommerce endpoint URLs must never be indexed.
        if (self::isWooTransactionalView()) {
            unset($directives['index'], $directives['follow']);
            $directives['noindex']  = true;
            $directives['nofollow'] = true;
            return $directives;
        }

        // Internal search, 404, filtered/sorted shop URLs, and empty archives: noindex, follow.
        if (
            is_search()
            || is_404()
            || self::isFilteredOrSortedShopArchive()
            || self::isEmptyArchiveView()
        ) {
            unset($directives['index'], $directives['nofollow']);
            $directives['noindex'] = true;
            $directives['follow']  = true;
            return $directives;
        }

        return $directives;
    }

    /**
     * Harden native WordPress core XML sitemaps (`/wp-sitemap.xml`) when no
     * SEO plugin manages sitemaps: exclude WooCommerce transactional pages
     * (Cart, Checkout, My Account) and password-protected entries.
     *
     * @param mixed $args
     * @param mixed $postType
     * @return array<string, mixed>
     */
    public static function filterSitemapPostsQueryArgs(mixed $args, mixed $postType = ''): array
    {
        $queryArgs = is_array($args) ? $args : [];

        if (self::seoPluginManagesSitemaps()) {
            return $queryArgs;
        }

        $queryArgs['has_password'] = false;

        if ((string) $postType === 'page' && function_exists('wc_get_page_id')) {
            $excludedIds = [];
            foreach (['cart', 'checkout', 'myaccount'] as $wcPageSlug) {
                $pageId = (int) wc_get_page_id($wcPageSlug);
                if ($pageId > 0) {
                    $excludedIds[] = $pageId;
                }
            }

            if (! empty($excludedIds)) {
                $existing = isset($queryArgs['post__not_in']) && is_array($queryArgs['post__not_in'])
                    ? array_map('intval', $queryArgs['post__not_in'])
                    : [];
                $queryArgs['post__not_in'] = array_values(array_unique(array_merge($existing, $excludedIds)));
            }
        }

        return $queryArgs;
    }

    /**
     * Keep utility/internal taxonomies out of native WordPress core sitemaps
     * when WordPress core owns sitemaps.
     *
     * @param mixed $taxonomies
     * @return array<string, mixed>
     */
    public static function filterSitemapTaxonomies(mixed $taxonomies): array
    {
        $taxList = is_array($taxonomies) ? $taxonomies : [];

        if (self::seoPluginManagesSitemaps()) {
            return $taxList;
        }

        foreach (['post_format', 'product_type', 'product_visibility', 'product_shipping_class'] as $internalTax) {
            unset($taxList[$internalTax]);
        }

        return $taxList;
    }

    /**
     * Ensure WooCommerce native `Product` JSON-LD accurately reflects Top Machine's
     * B2B industrial catalog rules:
     * - Inquiry-only / unpriced / zero-price products NEVER emit fabricated `$0` Offers.
     * - Priced simple & variable products preserve native `Offer` / `AggregateOffer` data.
     * - Attaches verified brand name only when absent.
     *
     * Accepts `mixed` defensively to remain safe under PHP 8.1+ `strict_types=1`.
     *
     * @param mixed $markup
     * @param mixed $product
     * @return array<string, mixed>
     */
    public static function filterWooCommerceProductSchema(mixed $markup, mixed $product = null): array
    {
        if (! is_array($markup)) {
            return [];
        }

        if (! $product instanceof \WC_Product) {
            return $markup;
        }

        // Inquiry-only products hide price in UI; never emit synthetic or $0 Offer schema.
        if (class_exists(CatalogService::class) && ! CatalogService::hasVerifiedPrice($product)) {
            unset($markup['offers']);
        }

        if (empty($markup['brand'])) {
            $brandName = self::decodePlainText((string) tm_option('brand_name', (string) get_bloginfo('name')));
            if ($brandName !== '') {
                $markup['brand'] = [
                    '@type' => 'Brand',
                    'name'  => $brandName,
                ];
            }
        }

        return $markup;
    }

    /**
     * Determine whether the current view is a WooCommerce transactional or account route.
     */
    public static function isWooTransactionalView(): bool
    {
        if (! class_exists('WooCommerce')) {
            return false;
        }

        return (function_exists('is_cart') && is_cart())
            || (function_exists('is_checkout') && is_checkout())
            || (function_exists('is_account_page') && is_account_page())
            || (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url());
    }

    /**
     * Detect whether the active request is a WooCommerce Shop or Product Taxonomy
     * archive with active sorting, price/rating/attribute filtering, or cart-action parameters.
     */
    public static function isFilteredOrSortedShopArchive(): bool
    {
        if (! self::isWooCatalogArchive()) {
            return false;
        }

        if (empty($_GET) || ! is_array($_GET)) {
            return false;
        }

        $knownFilterKeys = [
            'orderby',
            'min_price',
            'max_price',
            'rating_filter',
            'add-to-cart',
        ];

        foreach ($_GET as $key => $value) {
            $paramKey = strtolower((string) $key);
            if (in_array($paramKey, $knownFilterKeys, true)) {
                return true;
            }
            if (str_starts_with($paramKey, 'filter_') || str_starts_with($paramKey, 'query_type_')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detect whether the active request is a WooCommerce Shop or product taxonomy archive.
     */
    private static function isWooCatalogArchive(): bool
    {
        if (! class_exists('WooCommerce')) {
            return false;
        }

        return (function_exists('is_shop') && is_shop())
            || (function_exists('is_product_taxonomy') && is_product_taxonomy());
    }

    /**
     * Detect whether the current archive/blog/shop view returned zero posts.
     */
    private static function isEmptyArchiveView(): bool
    {
        if (! (is_archive() || is_home() || self::isWooCatalogArchive())) {
            return false;
        }

        global $wp_query;
        return $wp_query instanceof \WP_Query && ! $wp_query->have_posts();
    }

    /**
     * Suppress public descriptions, canonicals, OG/Twitter tags, and public schema
     * on non-public/transactional/error/search/password-protected views.
     */
    private static function shouldSuppressPublicMetadata(): bool
    {
        if (is_404() || is_search() || self::isWooTransactionalView()) {
            return true;
        }

        if (is_singular()) {
            $postId = (int) get_queried_object_id();
            if ($postId > 0 && post_password_required($postId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Output `<meta name="description">`, non-singular `<link rel="canonical">`,
     * Open Graph tags, and Twitter Card tags.
     *
     * @param array{url: string, width: int, height: int, alt: string} $imageMeta
     */
    private static function outputMetaAndSocialTags(
        string $brandName,
        string $title,
        string $desc,
        string $canonical,
        array $imageMeta
    ): void {
        $isPost    = is_singular('post');
        $isProduct = function_exists('is_product') && is_product();
        $ogType    = $isPost ? 'article' : ($isProduct ? 'product' : 'website');
        $locale    = trim((string) get_locale());

        if ($desc !== '') {
            echo '<meta name="description" content="' . esc_attr($desc) . '" />' . "\n";
        }

        // WordPress core `rel_canonical()` already emits `<link rel="canonical">` on `is_singular()`.
        if (! is_singular() && $canonical !== '') {
            echo '<link rel="canonical" href="' . esc_url($canonical) . '" />' . "\n";
        }

        if ($locale !== '') {
            echo '<meta property="og:locale" content="' . esc_attr($locale) . '" />' . "\n";
        }
        if ($brandName !== '') {
            echo '<meta property="og:site_name" content="' . esc_attr($brandName) . '" />' . "\n";
        }
        if ($title !== '') {
            echo '<meta property="og:title" content="' . esc_attr($title) . '" />' . "\n";
        }
        echo '<meta property="og:type" content="' . esc_attr($ogType) . '" />' . "\n";

        if ($canonical !== '') {
            echo '<meta property="og:url" content="' . esc_url($canonical) . '" />' . "\n";
        }
        if ($desc !== '') {
            echo '<meta property="og:description" content="' . esc_attr($desc) . '" />' . "\n";
        }

        if ($isPost) {
            $postId       = (int) get_queried_object_id();
            $publishedIso = $postId > 0 ? (string) get_the_date('c', $postId) : '';
            $modifiedIso  = $postId > 0 ? (string) get_the_modified_date('c', $postId) : '';
            if ($publishedIso !== '') {
                echo '<meta property="article:published_time" content="' . esc_attr($publishedIso) . '" />' . "\n";
            }
            if ($modifiedIso !== '') {
                echo '<meta property="article:modified_time" content="' . esc_attr($modifiedIso) . '" />' . "\n";
            }
        }

        if ($imageMeta['url'] !== '') {
            echo '<meta property="og:image" content="' . esc_url($imageMeta['url']) . '" />' . "\n";
            if ($imageMeta['width'] > 0 && $imageMeta['height'] > 0) {
                echo '<meta property="og:image:width" content="' . esc_attr((string) $imageMeta['width']) . '" />' . "\n";
                echo '<meta property="og:image:height" content="' . esc_attr((string) $imageMeta['height']) . '" />' . "\n";
            }
            if ($imageMeta['alt'] !== '') {
                echo '<meta property="og:image:alt" content="' . esc_attr($imageMeta['alt']) . '" />' . "\n";
            }
        }

        $twitterCard = $imageMeta['url'] !== '' ? 'summary_large_image' : 'summary';
        echo '<meta name="twitter:card" content="' . esc_attr($twitterCard) . '" />' . "\n";
        if ($title !== '') {
            echo '<meta name="twitter:title" content="' . esc_attr($title) . '" />' . "\n";
        }
        if ($desc !== '') {
            echo '<meta name="twitter:description" content="' . esc_attr($desc) . '" />' . "\n";
        }
        if ($imageMeta['url'] !== '') {
            echo '<meta name="twitter:image" content="' . esc_url($imageMeta['url']) . '" />' . "\n";
        }
    }

    /**
     * Emit a single connected `@graph` JSON-LD payload with stable `@id` URIs.
     * Never emits `Product` schema (owned by WooCommerce) or duplicate `BreadcrumbList`.
     *
     * @param array{url: string, width: int, height: int, alt: string} $imageMeta
     */
    private static function outputConnectedGraphSchema(
        string $brandName,
        string $title,
        string $desc,
        string $canonical,
        array $imageMeta
    ): void {
        $siteUrl = trailingslashit(home_url('/'));
        $pageUrl = $canonical !== '' ? $canonical : $siteUrl;
        $lang    = trim((string) get_bloginfo('language'));
        $orgId   = $siteUrl . '#organization';
        $siteId  = $siteUrl . '#website';
        $pageId  = $pageUrl . '#webpage';

        $graph = [];

        // 1. Organization node (factual configured brand & contact data only).
        $orgNode = self::buildOrganizationNode($orgId, $siteUrl, $brandName);
        if (! empty($orgNode)) {
            $graph[] = $orgNode;
        }

        // 2. WebSite node linked to Organization.
        $websiteNode = [
            '@type'       => 'WebSite',
            '@id'         => $siteId,
            'url'         => $siteUrl,
            'name'        => $brandName !== '' ? $brandName : self::decodePlainText((string) get_bloginfo('name')),
            'publisher'   => ['@id' => $orgId],
            'inLanguage'  => $lang !== '' ? $lang : 'fa-IR',
        ];
        if (is_front_page()) {
            $websiteNode['potentialAction'] = [
                '@type'       => 'SearchAction',
                'target'      => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => home_url('/?s={search_term_string}'),
                ],
                'query-input' => 'required name=search_term_string',
            ];
        }
        $graph[] = $websiteNode;

        // 3. BreadcrumbList node (only on non-WooCommerce blog/archive views when no plugin owns breadcrumbs).
        $breadcrumbId   = '';
        $breadcrumbNode = self::buildBlogBreadcrumbNode($pageUrl);
        if (! empty($breadcrumbNode)) {
            $breadcrumbId = (string) $breadcrumbNode['@id'];
        }

        // 4. WebPage / AboutPage / ContactPage / CollectionPage / ItemPage node.
        $pageNode = [
            '@type'      => self::resolveWebPageSchemaType(),
            '@id'        => $pageId,
            'url'        => $pageUrl,
            'name'       => $title,
            'isPartOf'   => ['@id' => $siteId],
            'inLanguage' => $lang !== '' ? $lang : 'fa-IR',
        ];

        if ($desc !== '') {
            $pageNode['description'] = $desc;
        }
        if (
            is_front_page()
            || is_page_template('template-about.php')
            || is_page_template('template-contact.php')
        ) {
            $pageNode['about'] = ['@id' => $orgId];
        }
        if ($breadcrumbId !== '') {
            $pageNode['breadcrumb'] = ['@id' => $breadcrumbId];
        }

        if ($imageMeta['url'] !== '') {
            $primaryImg = [
                '@type' => 'ImageObject',
                'url'   => $imageMeta['url'],
            ];
            if ($imageMeta['width'] > 0 && $imageMeta['height'] > 0) {
                $primaryImg['width']  = $imageMeta['width'];
                $primaryImg['height'] = $imageMeta['height'];
            }
            $pageNode['primaryImageOfPage'] = $primaryImg;
        }

        if (is_singular() && ! (function_exists('is_product') && is_product())) {
            $postId = (int) get_queried_object_id();
            if ($postId > 0) {
                $pubIso = (string) get_the_date('c', $postId);
                $modIso = (string) get_the_modified_date('c', $postId);
                if ($pubIso !== '') {
                    $pageNode['datePublished'] = $pubIso;
                }
                if ($modIso !== '') {
                    $pageNode['dateModified'] = $modIso;
                }
            }
        }

        $graph[] = $pageNode;

        // 5. BlogPosting node on single blog posts linked to WebPage & Organization.
        if (is_singular('post')) {
            $articleNode = self::buildBlogPostingNode($pageUrl, $pageId, $orgId, $desc, $imageMeta, $lang);
            if (! empty($articleNode)) {
                $graph[] = $articleNode;
            }
        }

        if (! empty($breadcrumbNode)) {
            $graph[] = $breadcrumbNode;
        }

        self::emitJsonLd([
            '@context' => 'https://schema.org',
            '@graph'   => $graph,
        ]);
    }

    /**
     * Build the factual Organization entity node without fabricating missing properties.
     *
     * @return array<string, mixed>
     */
    private static function buildOrganizationNode(string $orgId, string $siteUrl, string $brandName): array
    {
        $altName  = self::decodePlainText((string) tm_option('brand_name_en', 'Top Machine'));
        $phone    = trim((string) tm_option('contact_phone', ''));
        $email    = trim((string) tm_option('contact_email', ''));
        $address  = trim((string) tm_option('contact_address', ''));
        $locality = trim((string) tm_option('contact_location_short', ''));

        $org = [
            '@type' => 'Organization',
            '@id'   => $orgId,
            'name'  => $brandName !== '' ? $brandName : self::decodePlainText((string) get_bloginfo('name')),
            'url'   => $siteUrl,
        ];

        if ($altName !== '' && $altName !== $org['name']) {
            $org['alternateName'] = $altName;
        }

        $logoId = (int) get_theme_mod('custom_logo', 0);
        if ($logoId > 0) {
            $logoSrc = wp_get_attachment_image_src($logoId, 'full');
            if (is_array($logoSrc) && ! empty($logoSrc[0]) && is_string($logoSrc[0])) {
                $logoObj = [
                    '@type' => 'ImageObject',
                    '@id'   => $siteUrl . '#logo',
                    'url'   => $logoSrc[0],
                ];
                if (! empty($logoSrc[1]) && ! empty($logoSrc[2])) {
                    $logoObj['width']  = (int) $logoSrc[1];
                    $logoObj['height'] = (int) $logoSrc[2];
                }
                $org['logo']  = $logoObj;
                $org['image'] = ['@id' => $siteUrl . '#logo'];
            }
        }

        if ($phone !== '') {
            $org['telephone'] = $phone;
        }
        if ($email !== '' && is_email($email)) {
            $org['email'] = $email;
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
            $org['address'] = $postal;
        }

        $sameAs = array_values(array_filter([
            trim((string) tm_option('instagram_url', '')),
            trim((string) tm_option('telegram_url', '')),
            trim((string) tm_option('whatsapp_url', '')),
        ], static fn(string $u): bool => filter_var($u, FILTER_VALIDATE_URL) !== false));

        if (! empty($sameAs)) {
            $org['sameAs'] = $sameAs;
        }

        return $org;
    }

    /**
     * Build the BlogPosting node for single blog posts linked to WebPage & Organization.
     *
     * @param array{url: string, width: int, height: int, alt: string} $imageMeta
     * @return array<string, mixed>
     */
    private static function buildBlogPostingNode(
        string $pageUrl,
        string $pageId,
        string $orgId,
        string $desc,
        array $imageMeta,
        string $lang
    ): array {
        $postId = (int) get_queried_object_id();
        if ($postId <= 0 || post_password_required($postId)) {
            return [];
        }

        $publishedIso = (string) get_the_date('c', $postId);
        $modifiedIso  = (string) get_the_modified_date('c', $postId);

        $article = [
            '@type'            => 'BlogPosting',
            '@id'              => $pageUrl . '#article',
            'isPartOf'         => ['@id' => $pageId],
            'mainEntityOfPage' => ['@id' => $pageId],
            'headline'         => self::decodePlainText((string) get_the_title($postId)),
            'url'              => $pageUrl,
            'datePublished'    => $publishedIso,
            'dateModified'     => $modifiedIso !== '' ? $modifiedIso : $publishedIso,
            'publisher'        => ['@id' => $orgId],
            'inLanguage'       => $lang !== '' ? $lang : 'fa-IR',
        ];

        if ($desc !== '') {
            $article['description'] = $desc;
        }

        if ($imageMeta['url'] !== '') {
            $imgObj = [
                '@type' => 'ImageObject',
                'url'   => $imageMeta['url'],
            ];
            if ($imageMeta['width'] > 0 && $imageMeta['height'] > 0) {
                $imgObj['width']  = $imageMeta['width'];
                $imgObj['height'] = $imageMeta['height'];
            }
            $article['image'] = $imgObj;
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
            $article['author'] = $authorSchema;
        }

        if (class_exists(BlogService::class)) {
            $primaryCat = BlogService::getPrimaryCategory($postId);
            if ($primaryCat instanceof \WP_Term) {
                $article['articleSection'] = self::decodePlainText((string) $primaryCat->name);
            }
        }

        return $article;
    }

    /**
     * Build a BreadcrumbList node strictly matching visible blog/archive breadcrumbs
     * when neither WooCommerce nor an active SEO plugin owns breadcrumbs.
     *
     * @return array<string, mixed>
     */
    private static function buildBlogBreadcrumbNode(string $pageUrl): array
    {
        if (
            self::seoPluginManagesBreadcrumbs()
            || ! class_exists(BlogService::class)
            || ! BlogService::isBlogView()
            || is_search()
        ) {
            return [];
        }

        $crumbs = BlogService::getBreadcrumbs();
        if (count($crumbs) < 2) {
            return [];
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
            return [];
        }

        return [
            '@type'           => 'BreadcrumbList',
            '@id'             => $pageUrl . '#breadcrumb',
            'itemListElement' => $items,
        ];
    }

    /**
     * Resolve the most accurate Schema.org WebPage subtype for the current route.
     */
    private static function resolveWebPageSchemaType(): string
    {
        if (is_page_template('template-about.php')) {
            return 'AboutPage';
        }
        if (is_page_template('template-contact.php')) {
            return 'ContactPage';
        }
        if (function_exists('is_product') && is_product()) {
            return 'ItemPage';
        }
        if (is_home() || is_archive() || self::isWooCatalogArchive()) {
            return 'CollectionPage';
        }

        return 'WebPage';
    }

    /**
     * Resolve clean context-aware meta description from verified content sources.
     */
    private static function resolveMetaDescription(): string
    {
        if (is_front_page()) {
            if (class_exists(HomepageRepository::class)) {
                $heroData = HomepageRepository::getHeroData();
                if (is_array($heroData) && trim((string) ($heroData['description'] ?? '')) !== '') {
                    return self::normalizeExcerpt((string) $heroData['description'], 28);
                }
            }
            return self::normalizeExcerpt((string) get_bloginfo('description'), 28);
        }

        if (function_exists('is_product') && is_product()) {
            $productId = (int) get_queried_object_id();
            if ($productId > 0 && function_exists('wc_get_product')) {
                $product = wc_get_product($productId);
                if ($product instanceof \WC_Product) {
                    $shortDesc = self::normalizeExcerpt((string) $product->get_short_description(), 28);
                    if ($shortDesc !== '') {
                        return $shortDesc;
                    }
                    $longDesc = self::normalizeExcerpt(strip_shortcodes((string) $product->get_description()), 28);
                    if ($longDesc !== '') {
                        return $longDesc;
                    }
                }
            }
        }

        if (is_singular()) {
            $postId = (int) get_queried_object_id();
            if ($postId > 0 && ! post_password_required($postId)) {
                if (has_excerpt($postId)) {
                    $manualExcerpt = self::normalizeExcerpt((string) get_the_excerpt($postId), 28);
                    if ($manualExcerpt !== '') {
                        return $manualExcerpt;
                    }
                }

                $content = self::normalizeExcerpt(strip_shortcodes((string) get_post_field('post_content', $postId)), 28);
                if ($content !== '') {
                    return $content;
                }

                if (is_page_template('template-contact.php')) {
                    return self::normalizeExcerpt(
                        __('برای دریافت مشاوره تخصصی خط بسته‌بندی، استعلام قیمت ماشین‌آلات صنعتی یا هماهنگی سفارش تجهیزات اختصاصی، با کارشناسان گروه فنی تاپ ماشین در ارتباط باشید.', 'top-machine'),
                        28
                    );
                }

                if (is_page_template('template-about.php') && class_exists(HomepageRepository::class)) {
                    $heroData = HomepageRepository::getHeroData();
                    if (is_array($heroData) && trim((string) ($heroData['description'] ?? '')) !== '') {
                        return self::normalizeExcerpt((string) $heroData['description'], 28);
                    }
                }
            }
        }

        if (function_exists('is_shop') && is_shop()) {
            $shopPageId = function_exists('wc_get_page_id') ? (int) wc_get_page_id('shop') : 0;
            if ($shopPageId > 0) {
                $shopPost = get_post($shopPageId);
                if ($shopPost instanceof \WP_Post) {
                    $shopExcerpt = self::normalizeExcerpt((string) $shopPost->post_excerpt, 28);
                    if ($shopExcerpt !== '') {
                        return $shopExcerpt;
                    }
                    $shopContent = self::normalizeExcerpt(strip_shortcodes((string) $shopPost->post_content), 28);
                    if ($shopContent !== '') {
                        return $shopContent;
                    }
                }
            }
            return self::normalizeExcerpt(
                __('مجموعه ماشین‌آلات صنعتی و تجهیزات خطوط بسته‌بندی گروه فنی تاپ ماشین', 'top-machine'),
                28
            );
        }

        if (is_category() || is_tag() || is_tax() || (function_exists('is_product_taxonomy') && is_product_taxonomy())) {
            $termDesc = self::normalizeExcerpt((string) term_description(), 28);
            if ($termDesc !== '') {
                return $termDesc;
            }
        }

        if (is_author()) {
            $author = get_queried_object();
            if ($author instanceof \WP_User) {
                $bio = self::normalizeExcerpt((string) get_the_author_meta('description', (int) $author->ID), 28);
                if ($bio !== '') {
                    return $bio;
                }
            }
        }

        if (is_home() && class_exists(BlogService::class)) {
            $blogDesc = self::normalizeExcerpt(BlogService::getBlogIndexDescription(), 28);
            if ($blogDesc !== '') {
                return $blogDesc;
            }
        }

        return self::normalizeExcerpt((string) get_bloginfo('description'), 28);
    }

    /**
     * Resolve a clean, self-referencing canonical URL across singular, front page,
     * blog archive, and WooCommerce Shop / product taxonomy archive routes.
     *
     * Strips tracking, sort, and faceted filter parameters. Preserves clean
     * self-referencing pagination (`/page/2/`) on unfiltered indexable archives.
     */
    private static function resolveCanonicalUrl(): string
    {
        if (is_front_page()) {
            $base = home_url('/');
            return is_singular() ? self::resolveSingularCanonical() : self::appendPaginationToUrl($base);
        }

        if (is_singular()) {
            return self::resolveSingularCanonical();
        }

        $base = '';

        if (function_exists('is_shop') && is_shop()) {
            if (function_exists('wc_get_page_permalink')) {
                $shopUrl = trim((string) wc_get_page_permalink('shop'));
                if ($shopUrl !== '' && ! str_contains($shopUrl, '#')) {
                    $base = $shopUrl;
                }
            }
            if ($base === '') {
                $archiveLink = get_post_type_archive_link('product');
                $base        = is_string($archiveLink) ? $archiveLink : '';
            }
        } elseif (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $link = get_term_link($term);
                $base = is_string($link) ? $link : '';
            }
        } elseif (is_home() && class_exists(BlogService::class)) {
            $base = BlogService::getBlogIndexUrl();
        } elseif (is_category() || is_tag() || is_tax()) {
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
        } elseif (is_post_type_archive()) {
            $postType = get_query_var('post_type');
            if (is_array($postType)) {
                $postType = reset($postType);
            }
            if (is_string($postType) && $postType !== '') {
                $archiveLink = get_post_type_archive_link($postType);
                $base        = is_string($archiveLink) ? $archiveLink : '';
            }
        }

        if ($base === '') {
            return '';
        }

        // Filtered or sorted WooCommerce archives canonicalize cleanly to the unfiltered base archive URL.
        if (self::isFilteredOrSortedShopArchive()) {
            return $base;
        }

        return self::appendPaginationToUrl($base);
    }

    /**
     * Resolve singular canonical URL aligned with WordPress core `wp_get_canonical_url()`.
     */
    private static function resolveSingularCanonical(): string
    {
        $postId = (int) get_queried_object_id();
        if ($postId > 0) {
            $canonical = wp_get_canonical_url($postId);
            if (is_string($canonical) && $canonical !== '') {
                return $canonical;
            }
            $permalink = get_permalink($postId);
            if (is_string($permalink) && $permalink !== '') {
                return $permalink;
            }
        }

        return '';
    }

    /**
     * Append clean self-referencing pagination (`/page/2/`) when `paged > 1`.
     */
    private static function appendPaginationToUrl(string $base): string
    {
        $paged = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
        if ($paged <= 1) {
            return $base;
        }

        global $wp_rewrite;
        if ($wp_rewrite instanceof \WP_Rewrite && $wp_rewrite->using_permalinks() && ! str_contains($base, '?')) {
            return trailingslashit($base) . user_trailingslashit($wp_rewrite->pagination_base . '/' . $paged, 'paged');
        }

        return add_query_arg('paged', $paged, $base);
    }

    /**
     * Resolve the primary verified image (URL, dimensions, alt) for Open Graph,
     * Twitter Cards, and JSON-LD `primaryImageOfPage`.
     *
     * @return array{url: string, width: int, height: int, alt: string}
     */
    private static function resolvePrimaryImageMeta(): array
    {
        $empty = [
            'url'    => '',
            'width'  => 0,
            'height' => 0,
            'alt'    => '',
        ];

        if (is_front_page()) {
            $brandName = self::decodePlainText((string) tm_option('brand_name', (string) get_bloginfo('name')));
            $heroData  = class_exists(HomepageRepository::class) ? HomepageRepository::getHeroData() : [];
            $heroImgId = is_array($heroData) ? absint($heroData['image_id'] ?? 0) : 0;

            if ($heroImgId > 0) {
                return self::extractAttachmentImageMeta($heroImgId, 'tm-hero', $brandName);
            }

            if (function_exists('tm_resolve_image')) {
                $resolved = tm_resolve_image(0, 'tm-hero', 'hero-carton-sealer.jpg', $brandName);
                if (! empty($resolved['url'])) {
                    return [
                        'url'    => (string) $resolved['url'],
                        'width'  => 1200,
                        'height' => 900,
                        'alt'    => self::decodePlainText((string) ($resolved['alt'] ?? $brandName)),
                    ];
                }
            }

            return $empty;
        }

        if (is_singular()) {
            $postId  = (int) get_queried_object_id();
            $thumbId = $postId > 0 ? (int) get_post_thumbnail_id($postId) : 0;
            if ($thumbId > 0) {
                return self::extractAttachmentImageMeta($thumbId, 'large', (string) get_the_title($postId));
            }
        }

        if (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $termThumbId = (int) get_term_meta((int) $term->term_id, 'thumbnail_id', true);
                if ($termThumbId > 0) {
                    return self::extractAttachmentImageMeta($termThumbId, 'large', (string) $term->name);
                }
            }
        }

        $logoId = (int) get_theme_mod('custom_logo', 0);
        if ($logoId > 0) {
            return self::extractAttachmentImageMeta($logoId, 'full', (string) get_bloginfo('name'));
        }

        return $empty;
    }

    /**
     * Extract verified URL, intrinsic dimensions, and alt text for an attachment ID.
     *
     * @return array{url: string, width: int, height: int, alt: string}
     */
    private static function extractAttachmentImageMeta(int $attachmentId, string $size, string $fallbackAlt): array
    {
        $src = wp_get_attachment_image_src($attachmentId, $size);
        if (! is_array($src) || empty($src[0]) || ! is_string($src[0])) {
            return [
                'url'    => '',
                'width'  => 0,
                'height' => 0,
                'alt'    => '',
            ];
        }

        $alt = trim((string) get_post_meta($attachmentId, '_wp_attachment_image_alt', true));
        if ($alt === '') {
            $alt = $fallbackAlt;
        }

        return [
            'url'    => $src[0],
            'width'  => isset($src[1]) ? (int) $src[1] : 0,
            'height' => isset($src[2]) ? (int) $src[2] : 0,
            'alt'    => self::decodePlainText($alt),
        ];
    }

    private static function normalizeExcerpt(string $raw, int $maxWords = 28): string
    {
        $clean = self::decodePlainText($raw);
        if ($clean === '') {
            return '';
        }

        $collapsed = preg_replace('/\s+/u', ' ', $clean) ?? $clean;
        return trim(wp_trim_words($collapsed, $maxWords));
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
        $json = wp_json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
        );
        if (is_string($json) && $json !== '') {
            echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
        }
    }
}
