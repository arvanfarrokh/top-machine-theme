<?php
/**
 * Top Machine — Non-Conflicting SEO, OpenGraph & Factual Organization Schema.
 *
 * Automatically yields to dedicated SEO plugins (Yoast, Rank Math, SEOPress, AIOSEO)
 * to prevent duplicate meta tags or canonical collisions.
 * Outputs strictly factual business data supplied in Theme Settings.
 *
 * @package TopMachine\SEO
 */

declare(strict_types=1);

namespace TopMachine\SEO;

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
            || class_exists('RankMath')
            || defined('SEOPRESS_VERSION')
            || defined('AIOSEO_VERSION');
    }

    public static function outputHeadMeta(): void
    {
        if (self::hasDedicatedSeoPlugin()) {
            return;
        }

        $brandName = (string) tm_option('brand_name', get_bloginfo('name'));
        $title     = wp_get_document_title();
        $desc      = is_front_page()
            ? (string) tm_option('hero_description', get_bloginfo('description'))
            : (string) get_bloginfo('description');
        $canonical = is_front_page() ? home_url('/') : '';

        if ($desc !== '') {
            echo '<meta name="description" content="' . esc_attr(wp_strip_all_tags($desc)) . '" />' . "\n";
        }
        if ($canonical !== '') {
            echo '<link rel="canonical" href="' . esc_url($canonical) . '" />' . "\n";
        }

        echo '<meta property="og:site_name" content="' . esc_attr($brandName) . '" />' . "\n";
        echo '<meta property="og:title" content="' . esc_attr($title) . '" />' . "\n";
        echo '<meta property="og:type" content="website" />' . "\n";
        if ($canonical !== '') {
            echo '<meta property="og:url" content="' . esc_url($canonical) . '" />' . "\n";
        }
        if ($desc !== '') {
            echo '<meta property="og:description" content="' . esc_attr(wp_strip_all_tags($desc)) . '" />' . "\n";
        }

        if (is_front_page()) {
            $phone   = (string) tm_option('contact_phone', '09124197921');
            $email   = (string) tm_option('contact_email', 'Tpmchn@gmail.com');
            $address = (string) tm_option('contact_address', '');

            $orgSchema = [
                '@context'      => 'https://schema.org',
                '@type'         => 'Organization',
                'name'          => $brandName,
                'alternateName' => (string) tm_option('brand_name_en', 'Top Machine'),
                'url'           => home_url('/'),
                'telephone'     => $phone,
                'email'         => $email,
                'address'       => [
                    '@type'           => 'PostalAddress',
                    'streetAddress'   => $address,
                    'addressLocality' => 'تهران، شهر قدس',
                    'addressCountry'  => 'IR',
                ],
            ];

            $sameAs = array_values(array_filter([
                (string) tm_option('instagram_url', ''),
                (string) tm_option('telegram_url', ''),
                (string) tm_option('whatsapp_url', ''),
            ], static fn(string $u): bool => filter_var($u, FILTER_VALIDATE_URL) !== false));

            if (! empty($sameAs)) {
                $orgSchema['sameAs'] = $sameAs;
            }

            echo '<script type="application/ld+json">' . wp_json_encode($orgSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
        }
    }
}
