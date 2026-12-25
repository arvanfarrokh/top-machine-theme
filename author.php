<?php
/**
 * Top Machine — Author Archive Template.
 *
 * Displays only public author profile fields (display name, optional avatar,
 * biography, and published articles). Never exposes private user credentials.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$authorObj  = get_queried_object();
$authorUser = $authorObj instanceof \WP_User ? $authorObj : null;
$title      = $authorUser instanceof \WP_User
    ? (string) $authorUser->display_name
    : wp_strip_all_tags((string) get_the_archive_title());

get_template_part('template-parts/blog/archive-layout', null, [
    'context'          => 'author',
    'eyebrow'          => __('نویسنده', 'top-machine'),
    'title'            => $title,
    'description'      => '',
    'author'           => $authorUser,
    'show_categories'  => false,
    'allow_featured'   => false,
    'show_search_form' => false,
    'show_post_types'  => false,
]);

get_footer();
