<?php
/**
 * Top Machine — Unified WordPress Search Results Template.
 *
 * Handles both post-only (`post_type=post`) and mixed site-wide search queries
 * cleanly without altering WordPress's native search query or interfering with
 * WooCommerce product search (`post_type=product`).
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$searchQuery = trim((string) get_search_query(false));
$heading     = $searchQuery !== ''
    ? sprintf(
        /* translators: %s: Search query string */
        __('نتایج جستجو برای: «%s»', 'top-machine'),
        $searchQuery
    )
    : __('جستجو در وب‌سایت', 'top-machine');

// Show subtle post-type badges whenever results include mixed or non-post types.
global $wp_query;
$hasNonPostType = false;
if ($wp_query instanceof \WP_Query && is_array($wp_query->posts)) {
    foreach ($wp_query->posts as $foundPost) {
        if ($foundPost instanceof \WP_Post && $foundPost->post_type !== 'post') {
            $hasNonPostType = true;
            break;
        }
    }
}

get_template_part('template-parts/blog/archive-layout', null, [
    'context'          => 'search',
    'eyebrow'          => __('جستجو', 'top-machine'),
    'title'            => $heading,
    'description'      => '',
    'show_categories'  => false,
    'allow_featured'   => false,
    'show_search_form' => true,
    'show_post_types'  => $hasNonPostType,
    'search_query'     => $searchQuery,
]);

get_footer();
