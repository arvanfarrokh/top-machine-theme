<?php
/**
 * Top Machine — Template Helpers, Default Content & Minimal Industrial Line Icons.
 *
 * Strictly preserves all supplied business facts, history, contact details, and copy.
 * Never fabricates customer names, testimonials, certifications, prices, or social URLs.
 *
 * @package TopMachine\Helpers
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Default editable theme options for Top Machine homepage.
 *
 * @return array<string, mixed>
 */
function tm_default_options(): array
{
    return [
        // Brand & Contact (Strictly supplied facts only — zero invented URLs)
        'brand_name'            => 'گروه فنی تاپ ماشین',
        'brand_name_en'         => 'Top Machine',
        'brand_slogan'          => 'تخصص متعهدانه',
        'contact_phone'         => '09124197921',
        'contact_email'         => 'Tpmchn@gmail.com',
        'contact_hours'         => 'همه‌روزه از ساعت ۸ صبح تا ۶ غروب',
        'contact_location_short'=> 'تهران، شهر قدس',
        'contact_address'       => 'تهران، شهر قدس، خیابان سی‌متری شوری، میدان امام حسین، بلوار اصناف، جنب پمپ بنزین پارسیان، کوچه صنعت ۱، پلاک ۱۱۳',
        'whatsapp_url'          => '',
        'telegram_url'          => '',
        'instagram_url'         => '',

        // Global Header CTA & Fallback Navigation Destinations (used when no custom WP menu is assigned)
        'header_cta_label'      => 'درخواست مشاوره',
        'nav_products_url'      => '',
        'nav_services_url'      => '#tm-engineering',
        'nav_projects_url'      => '#tm-process',
        'nav_about_url'         => '#tm-about',
        'nav_contact_url'       => '#tm-cta',
        'nav_blog_url'          => '',

        // Hero Section
        'hero_kicker'           => 'طراحی، مهندسی و ساخت ماشین‌آلات صنعتی',
        'hero_title'            => 'راهکارهای هوشمند بسته‌بندی، از طراحی تا تولید',
        'hero_description'      => 'گروه فنی تاپ ماشین، فعال در زمینه طراحی و ساخت ماشین‌آلات صنعتی و تجهیزات خطوط بسته‌بندی؛ همراه صنایع تولیدی برای بهبود بهره‌وری، دقت و کیفیت فرآیندهای بسته‌بندی.',
        'hero_primary_cta'      => 'مشاهده محصولات',
        'hero_primary_url'      => '#tm-featured-products',
        'hero_secondary_cta'    => 'دریافت مشاوره تخصصی',
        'hero_secondary_url'    => '#tm-inquiry',
        'hero_image_id'         => 0,

        // Trust Indicators Strip (Strictly based on supplied brief)
        'trust_items'           => [
            ['label' => 'شروع فعالیت', 'value' => '۱۳۹۰'],
            ['label' => 'سابقه تخصصی', 'value' => 'بیش از یک دهه تجربه'],
            ['label' => 'حوزه تمرکز', 'value' => 'تخصص در طراحی و ساخت ماشین‌آلات بسته‌بندی'],
            ['label' => 'همراهی فنی', 'value' => 'مشاوره و پشتیبانی تخصصی'],
        ],

        // Competitive Advantages (4 items)
        'advantages'            => [
            [
                'icon'  => 'compass',
                'title' => 'طراحی مهندسی اختصاصی',
                'desc'  => 'راهکارهای متناسب با نیاز و شرایط خط تولید.',
            ],
            [
                'icon'  => 'shield',
                'title' => 'کیفیت ساخت صنعتی',
                'desc'  => 'توجه به ساختار، قطعات و جزئیات فنی متناسب با کاربرد صنعتی.',
            ],
            [
                'icon'  => 'consult',
                'title' => 'مشاوره تخصصی',
                'desc'  => 'همراهی در انتخاب و سفارش تجهیزات متناسب با نیاز مجموعه.',
            ],
            [
                'icon'  => 'support',
                'title' => 'تعهد و پشتیبانی',
                'desc'  => 'تأکید بر مشتری‌مداری، مسئولیت‌پذیری و ارتباط مستمر با مشتری.',
            ],
        ],

        // Product Categories Section (5 required categories)
        'categories_heading'    => 'راهکارهای صنعتی تاپ ماشین',
        'categories_subtitle'   => 'تجهیزات تخصصی برای بهینه‌سازی فرآیندهای بسته‌بندی و خطوط تولید',
        'categories'            => [
            [
                'title'       => 'دستگاه‌های چسب‌زن کارتن',
                'description' => 'چسب‌زنی دقیق و یکنواخت کارتن در خطوط بسته‌بندی پیوسته با ساختار صنعتی مقاوم.',
                'slug'        => 'carton-sealers',
                'url'         => '',
                'image_id'    => 0,
                'fallback_img'=> 'hero-carton-sealer.jpg',
                'featured'    => true,
            ],
            [
                'title'       => 'ماشین‌آلات درب‌بندی بطری',
                'description' => 'درب‌بندی یکنواخت و مطمئن انواع بطری در خطوط تولید صنایع غذایی، شیمیایی و بهداشتی.',
                'slug'        => 'bottle-cappers',
                'url'         => '',
                'image_id'    => 0,
                'fallback_img'=> 'cat-bottle-capper.jpg',
                'featured'    => true,
            ],
            [
                'title'       => 'سیستم‌های ردیف‌کن و مرتب‌سازی بطری',
                'description' => 'تغذیه منظم، جداسازی و هدایت خودکار بطری‌ها پیش از مراحل پرکن و درب‌بندی.',
                'slug'        => 'bottle-sorters',
                'url'         => '',
                'image_id'    => 0,
                'fallback_img'=> 'cat-bottle-sorter.jpg',
                'featured'    => false,
            ],
            [
                'title'       => 'تجهیزات انتقال و میزهای ترافیک',
                'description' => 'کانوایرها و میزهای ترافیک گردان برای مدیریت جریان محصول و توازن سرعت خط تولید.',
                'slug'        => 'conveyors-traffic-tables',
                'url'         => '',
                'image_id'    => 0,
                'fallback_img'=> 'cat-rotary-table.jpg',
                'featured'    => false,
            ],
            [
                'title'       => 'ماشین‌آلات و تجهیزات سفارشی بسته‌بندی',
                'description' => 'طراحی و ساخت ماشین‌آلات اختصاصی متناسب با ابعاد محصول، چیدمان سالن و نیاز خط تولید.',
                'slug'        => 'custom-packaging-machinery',
                'url'         => '',
                'image_id'    => 0,
                'fallback_img'=> 'engineering-line.jpg',
                'featured'    => false,
            ],
        ],

        // Featured Products Section
        'products_heading'      => 'محصولات پرفروش و تخصصی تاپ ماشین',
        'products_subtitle'     => 'انتخابی دقیق برای افزایش سرعت، کیفیت و بهره‌وری خطوط بسته‌بندی',
        'products_show_samples' => true,
        'featured_product_ids'  => [],

        // Engineering Capabilities Section
        'engineering_heading'   => 'مهندسی دقیق، ساخت متعهدانه',
        'engineering_desc'      => 'در تاپ ماشین، طراحی و ساخت ماشین‌آلات صنعتی با تکیه بر دانش مهندسی، تجربه تخصصی و شناخت نیاز صنایع انجام می‌شود. هدف ما ارائه راهکارهایی کاربردی برای بهینه‌سازی فرآیندهای تولید و بسته‌بندی است.',
        'engineering_points'    => [
            'طراحی متناسب با نیاز مشتری',
            'توجه به جزئیات فنی و عملکرد دستگاه',
            'امکان ارائه راهکارهای اختصاصی',
            'تمرکز بر کیفیت، تعهد و رضایت مشتری',
        ],
        'engineering_cta_label' => 'آشنایی بیشتر با توانمندی‌های ما',
        'engineering_cta_url'   => '#tm-about',
        'engineering_image_id'  => 0,

        // Cooperation Process Section (4 stages)
        'process_heading'       => 'از نیاز شما تا راهکار نهایی',
        'process_steps'         => [
            [
                'number' => '۰۱',
                'icon'   => 'consult',
                'title'  => 'مشاوره و نیازسنجی',
                'desc'   => 'بررسی نیازها و شرایط خط تولید مشتری.',
            ],
            [
                'number' => '۰۲',
                'icon'   => 'compass',
                'title'  => 'طراحی و پیشنهاد راهکار',
                'desc'   => 'بررسی فنی و ارائه راهکار متناسب.',
            ],
            [
                'number' => '۰۳',
                'icon'   => 'gear',
                'title'  => 'ساخت و آماده‌سازی',
                'desc'   => 'طراحی و تولید تجهیزات موردنیاز.',
            ],
            [
                'number' => '۰۴',
                'icon'   => 'delivery',
                'title'  => 'تحویل و پشتیبانی',
                'desc'   => 'ارائه خدمات و همراهی پس از خرید.',
            ],
        ],

        // About Top Machine Section (Exact supplied company history)
        'about_heading'         => 'تاپ ماشین؛ تخصص متعهدانه در صنعت بسته‌بندی',
        'about_p1'              => 'با عنایت خداوند متعال، تجهیز اوژن پرهون در بهار سال ۱۳۹۰ توسط جمعی از مهندسین مجرب در حوزه صنایع بسته‌بندی پایه‌گذاری شد. اندیشه بهینه‌سازی و نوآوری در حوزه ماشین‌آلات بسته‌بندی باعث شد تا اولین تولیدات این مجموعه مورد توجه قرار گیرد و بتواند نخستین محصولات خود را با برند تاپ ماشین راهی بازار مصرف کند.',
        'about_p2'              => 'مشتری‌مداری، تعهد و ارائه تکنولوژی روز همواره چراغ راه فعالیت این مجموعه بوده و مفتخریم به پشتوانه تجربه و رزومه خود، خدماتی ارزشمند به مشتریان ارائه کنیم.',
        'about_p3'              => 'صداقت، مسئولیت‌پذیری و اعتماد ارزش‌هایی هستند که تاپ ماشین همواره می‌کوشد به آن‌ها پایبند باشد و با شعار «تخصص متعهدانه»، نامی نیک از خود در ذهن مشتریان به‌جای بگذارد.',
        'about_cta_label'       => 'درباره تاپ ماشین',
        'about_cta_url'         => '#tm-cta',
        'about_image_id'        => 0,

        // Clients & Social Proof (Hidden by default unless verified logos are uploaded!)
        'clients_heading'       => 'اعتماد صنایع، سرمایه ارزشمند ماست',
        'clients_show_empty'    => false,
        'client_logo_ids'       => [],

        // Industrial Articles Section
        'articles_heading'      => 'دانش و تازه‌های صنعت بسته‌بندی',
        'articles_subtitle'     => 'مطالب تخصصی، معرفی تجهیزات و راهکارهایی برای شناخت بهتر ماشین‌آلات صنعتی',
        'articles_count'        => 3,
        'articles_show_topics'  => true,

        // Final CTA Section
        'cta_heading'           => 'برای تجهیز و بهینه‌سازی خط تولید خود آماده‌اید؟',
        'cta_description'       => 'برای دریافت مشاوره تخصصی و انتخاب مناسب‌ترین ماشین‌آلات بسته‌بندی، با کارشناسان تاپ ماشین در ارتباط باشید.',
        'cta_primary_label'     => 'تماس با کارشناسان',
        'cta_secondary_label'   => 'مشاهده محصولات',

        // Footer
        'footer_intro'          => 'گروه فنی تاپ ماشین (تجهیز اوژن پرهون)، طراح و سازنده ماشین‌آلات صنعتی و تجهیزات خطوط بسته‌بندی از سال ۱۳۹۰.',
        'footer_copyright'      => 'تمامی حقوق مادی و معنوی این وب‌سایت متعلق به گروه فنی تاپ ماشین (تجهیز اوژن پرهون) است.',

        // Unified Blog & Archive Presentation
        'blog_columns'          => 3,
        'blog_posts_per_page'   => 0,
        'blog_show_featured'    => true,
        'blog_show_excerpt'     => true,
        'blog_show_date'        => true,
        'blog_show_author'      => true,
    ];
}

/**
 * Retrieve merged theme options.
 *
 * @return array<string, mixed>
 */
function tm_get_options(): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }

    $defaults = tm_default_options();
    $saved    = get_option('tm_theme_options', []);
    if (! is_array($saved)) {
        $saved = [];
    }

    $cache = array_merge($defaults, $saved);
    return $cache;
}

/**
 * Read a single option with fallback.
 */
function tm_option(string $key, mixed $fallback = null): mixed
{
    $opts = tm_get_options();
    if (array_key_exists($key, $opts)) {
        return $opts[$key];
    }
    return $fallback;
}

/**
 * Resolve a navigation URL so homepage fragment anchors (`#section`) stay in-page
 * on the front page and resolve to `home_url('/#section')` on internal pages.
 * Absolute URLs and relative paths are returned unchanged.
 */
function tm_resolve_nav_url(string $url, string $defaultAnchor = ''): string
{
    $resolved = trim($url);
    if ($resolved === '') {
        $resolved = trim($defaultAnchor);
    }

    if ($resolved === '') {
        return home_url('/');
    }

    if (str_starts_with($resolved, '#')) {
        return is_front_page() ? $resolved : home_url('/' . $resolved);
    }

    return $resolved;
}

/**
 * Resolve the primary products destination (real WooCommerce shop page when active, else configured URL or homepage anchor).
 */
function tm_get_products_url(): string
{
    $configured = trim((string) tm_option('nav_products_url', ''));
    if ($configured !== '') {
        return tm_resolve_nav_url($configured);
    }

    if (class_exists('WooCommerce') && function_exists('wc_get_page_permalink')) {
        $shopUrl = (string) wc_get_page_permalink('shop');
        if ($shopUrl !== '' && $shopUrl !== home_url('/')) {
            return $shopUrl;
        }
    }

    return tm_resolve_nav_url('#tm-featured-products');
}

/**
 * Resolve the blog archive URL cleanly.
 */
function tm_get_blog_url(): string
{
    $configured = trim((string) tm_option('nav_blog_url', ''));
    if ($configured !== '') {
        return tm_resolve_nav_url($configured);
    }

    $postsPageId = (int) get_option('page_for_posts');
    if ($postsPageId > 0) {
        $link = get_permalink($postsPageId);
        if (is_string($link) && $link !== '') {
            return $link;
        }
    }

    return tm_resolve_nav_url('#tm-articles');
}

/**
 * Convert a Persian or formatted phone number into a clean tel: URI.
 */
function tm_build_tel_uri(string $phone): string
{
    $clean = \TopMachine\Security\SecurityGuard::sanitizePhone($phone);
    $clean = preg_replace('/[^0-9+]/', '', $clean) ?? '';
    return $clean !== '' ? 'tel:' . $clean : '#tm-cta';
}

/**
 * Resolve an attachment ID or bundled local industrial theme image cleanly.
 *
 * @return array{url: string, alt: string, is_illustrative: bool}
 */
function tm_resolve_image(int $attachmentId, string $size, string $fallbackFilename, string $fallbackAlt): array
{
    if ($attachmentId > 0) {
        $src = wp_get_attachment_image_url($attachmentId, $size);
        if (is_string($src) && $src !== '') {
            $metaAlt = trim((string) get_post_meta($attachmentId, '_wp_attachment_image_alt', true));
            return [
                'url'             => $src,
                'alt'             => $metaAlt !== '' ? $metaAlt : $fallbackAlt,
                'is_illustrative' => false,
            ];
        }
    }

    $safeFilename = sanitize_file_name(basename($fallbackFilename));
    if ($safeFilename !== '' && validate_file($safeFilename) === 0) {
        $localRel = '/assets/images/' . $safeFilename;
        if (file_exists(TM_DIR . $localRel)) {
            return [
                'url'             => TM_URI . $localRel,
                'alt'             => $fallbackAlt,
                'is_illustrative' => true,
            ];
        }
    }

    return [
        'url'             => '',
        'alt'             => $fallbackAlt,
        'is_illustrative' => true,
    ];
}

/**
 * Render a responsive WordPress attachment image (with native srcset/sizes) or
 * cleanly fall back to a bundled local theme asset when no Media Library ID is set.
 *
 * @param array<string, string|int> $attrs
 * @return array{html: string, url: string, alt: string, is_illustrative: bool}
 */
function tm_render_image(
    int $attachmentId,
    string $size,
    string $fallbackFilename,
    string $fallbackAlt,
    array $attrs = []
): array {
    $class         = isset($attrs['class']) ? trim((string) $attrs['class']) : '';
    $loading       = isset($attrs['loading']) ? (string) $attrs['loading'] : 'lazy';
    $decoding      = isset($attrs['decoding']) ? (string) $attrs['decoding'] : 'async';
    $fetchPriority = isset($attrs['fetchpriority']) ? (string) $attrs['fetchpriority'] : '';
    $sizesAttr     = isset($attrs['sizes']) ? (string) $attrs['sizes'] : '';
    $fallbackW     = isset($attrs['width']) ? (int) $attrs['width'] : 0;
    $fallbackH     = isset($attrs['height']) ? (int) $attrs['height'] : 0;

    if ($attachmentId > 0) {
        $src = wp_get_attachment_image_url($attachmentId, $size);
        if (is_string($src) && $src !== '') {
            $metaAlt = trim((string) get_post_meta($attachmentId, '_wp_attachment_image_alt', true));
            $alt     = $metaAlt !== '' ? $metaAlt : $fallbackAlt;

            $wpAttrs = [
                'alt'      => $alt,
                'loading'  => $loading,
                'decoding' => $decoding,
            ];
            if ($class !== '') {
                $wpAttrs['class'] = $class;
            }
            if ($fetchPriority !== '') {
                $wpAttrs['fetchpriority'] = $fetchPriority;
            }
            if ($sizesAttr !== '') {
                $wpAttrs['sizes'] = $sizesAttr;
            }

            $html = wp_get_attachment_image($attachmentId, $size, false, $wpAttrs);
            if (is_string($html) && $html !== '') {
                return [
                    'html'            => $html,
                    'url'             => $src,
                    'alt'             => $alt,
                    'is_illustrative' => false,
                ];
            }
        }
    }

    $safeFilename = sanitize_file_name(basename($fallbackFilename));
    $localRel     = $safeFilename !== '' && validate_file($safeFilename) === 0
        ? '/assets/images/' . $safeFilename
        : '';
    if ($localRel !== '' && file_exists(TM_DIR . $localRel)) {
        $url       = TM_URI . $localRel;
        $attrParts = [];
        if ($class !== '') {
            $attrParts[] = 'class="' . esc_attr($class) . '"';
        }
        $attrParts[] = 'src="' . esc_url($url) . '"';
        $attrParts[] = 'alt="' . esc_attr($fallbackAlt) . '"';
        if ($fallbackW > 0) {
            $attrParts[] = 'width="' . esc_attr((string) $fallbackW) . '"';
        }
        if ($fallbackH > 0) {
            $attrParts[] = 'height="' . esc_attr((string) $fallbackH) . '"';
        }
        if ($loading !== '') {
            $attrParts[] = 'loading="' . esc_attr($loading) . '"';
        }
        if ($fetchPriority !== '') {
            $attrParts[] = 'fetchpriority="' . esc_attr($fetchPriority) . '"';
        }
        if ($decoding !== '') {
            $attrParts[] = 'decoding="' . esc_attr($decoding) . '"';
        }

        return [
            'html'            => '<img ' . implode(' ', $attrParts) . ' />',
            'url'             => $url,
            'alt'             => $fallbackAlt,
            'is_illustrative' => true,
        ];
    }

    return [
        'html'            => '',
        'url'             => '',
        'alt'             => $fallbackAlt,
        'is_illustrative' => true,
    ];
}

/**
 * Available industrial line icon choices for WordPress dashboard selectors.
 *
 * @return array<string, string>
 */
function tm_get_icon_choices(): array
{
    return [
        'compass'  => __('پرگار / طراحی مهندسی', 'top-machine'),
        'shield'   => __('سپر / کیفیت و استاندارد', 'top-machine'),
        'consult'  => __('گفتگو / مشاوره تخصصی', 'top-machine'),
        'support'  => __('هدست / تعهد و پشتیبانی', 'top-machine'),
        'gear'     => __('چرخ‌دنده / ساخت و تولید', 'top-machine'),
        'delivery' => __('ارسال / تحویل و اجرا', 'top-machine'),
        'check'    => __('تیک / تایید و کنترل کیفیت', 'top-machine'),
        'clock'    => __('ساعت / سابقه و زمان‌بندی', 'top-machine'),
        'phone'    => __('تلفن / ارتباط مستقیم', 'top-machine'),
        'pin'      => __('مکان / موقعیت کارخانه', 'top-machine'),
    ];
}

/**
 * Format a 1-based step index into two-digit Persian numerals (۰۱, ۰۲, ...).
 */
function tm_format_persian_step_number(int $index): string
{
    $padded = str_pad((string) max(1, $index), 2, '0', STR_PAD_LEFT);
    return strtr($padded, [
        '0' => '۰',
        '1' => '۱',
        '2' => '۲',
        '3' => '۳',
        '4' => '۴',
        '5' => '۵',
        '6' => '۶',
        '7' => '۷',
        '8' => '۸',
        '9' => '۹',
    ]);
}

/**
 * Render clean, restrained industrial SVG line icons.
 */
function tm_icon(string $name, int $size = 20): string
{
    $s = max(14, min(48, $size));
    $attrs = sprintf(
        'width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"',
        $s,
        $s
    );

    return match ($name) {
        'phone' => '<svg ' . $attrs . '><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
        'clock' => '<svg ' . $attrs . '><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/></svg>',
        'pin' => '<svg ' . $attrs . '><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>',
        'mail' => '<svg ' . $attrs . '><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>',
        'whatsapp' => '<svg ' . $attrs . '><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>',
        'telegram' => '<svg ' . $attrs . '><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>',
        'instagram' => '<svg ' . $attrs . '><rect width="20" height="20" x="2" y="2" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/></svg>',
        'chevron-down' => '<svg ' . $attrs . '><path d="m6 9 6 6 6-6"/></svg>',
        'arrow-left' => '<svg ' . $attrs . '><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>',
        'menu' => '<svg ' . $attrs . '><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="18" y2="18"/></svg>',
        'close' => '<svg ' . $attrs . '><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>',
        'compass' => '<svg ' . $attrs . '><circle cx="12" cy="12" r="9"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>',
        'shield' => '<svg ' . $attrs . '><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
        'consult' => '<svg ' . $attrs . '><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
        'support' => '<svg ' . $attrs . '><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>',
        'gear' => '<svg ' . $attrs . '><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
        'delivery' => '<svg ' . $attrs . '><path d="M5 18H3c-.6 0-1-.4-1-1V7c0-.6.4-1 1-1h10c.6 0 1 .4 1 1v11"/><path d="M14 9h4l4 4v4c0 .6-.4 1-1 1h-2"/><circle cx="7" cy="18" r="2"/><path d="M15 18H9"/><circle cx="17" cy="18" r="2"/></svg>',
        'check' => '<svg ' . $attrs . '><polyline points="20 6 9 17 4 12"/></svg>',
        default => '<svg ' . $attrs . '><circle cx="12" cy="12" r="4"/></svg>',
    };
}
