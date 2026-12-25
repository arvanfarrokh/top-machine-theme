<?php
/**
 * Top Machine — Unified Standard Archive Fallback Template.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

get_header();

get_template_part('template-parts/blog/archive-layout', null, [
    'context'          => 'archive',
    'eyebrow'          => __('آرشیو مطالب', 'top-machine'),
    'title'            => wp_strip_all_tags((string) get_the_archive_title()),
    'description'      => trim((string) get_the_archive_description()),
    'show_categories'  => false,
    'allow_featured'   => false,
    'show_search_form' => false,
    'show_post_types'  => false,
]);

get_footer();
