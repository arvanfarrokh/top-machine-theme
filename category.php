<?php
/**
 * Top Machine — Category Archive Template.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$term        = get_queried_object();
$title       = $term instanceof \WP_Term ? (string) $term->name : wp_strip_all_tags((string) get_the_archive_title());
$description = trim((string) term_description());

get_template_part('template-parts/blog/archive-layout', null, [
    'context'          => 'category',
    'eyebrow'          => __('دسته‌بندی مقالات', 'top-machine'),
    'title'            => $title,
    'description'      => $description,
    'show_categories'  => true,
    'allow_featured'   => false,
    'show_search_form' => false,
    'show_post_types'  => false,
]);

get_footer();
