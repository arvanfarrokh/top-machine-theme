<?php
/**
 * Top Machine — Main Blog / Posts Index Template.
 *
 * Respects WordPress Reading Settings: when a dedicated Posts Page is configured
 * (`page_for_posts`), renders the unified editorial blog landing page. If ever
 * resolved directly as the front page without a static homepage, defers cleanly
 * to `front-page.php`.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Blog\BlogService;

if (is_front_page() && (int) get_option('page_for_posts') <= 0) {
    get_template_part('front-page');
    return;
}

get_header();

get_template_part('template-parts/blog/archive-layout', null, [
    'context'          => 'home',
    'eyebrow'          => __('مجله تخصصی تاپ ماشین', 'top-machine'),
    'title'            => BlogService::getBlogIndexTitle(),
    'description'      => BlogService::getBlogIndexDescription(),
    'show_categories'  => true,
    'allow_featured'   => true,
    'show_search_form' => true,
    'show_post_types'  => false,
]);

get_footer();
