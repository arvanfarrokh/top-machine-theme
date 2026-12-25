<?php
/**
 * Top Machine — Date Archive Template (Year, Month, Day).
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Blog\BlogService;

get_header();

get_template_part('template-parts/blog/archive-layout', null, [
    'context'          => 'date',
    'eyebrow'          => __('آرشیو زمانی', 'top-machine'),
    'title'            => BlogService::getDateArchiveTitle(),
    'description'      => '',
    'show_categories'  => true,
    'allow_featured'   => false,
    'show_search_form' => false,
    'show_post_types'  => false,
]);

get_footer();
