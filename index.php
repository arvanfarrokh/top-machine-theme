<?php
/**
 * Top Machine — Default Fallback & Blog Posts Index Template.
 *
 * When WordPress is set to "Your latest posts" (no static front page assigned),
 * renders the full Top Machine homepage seamlessly. When a dedicated Posts Page
 * (`page_for_posts`) is visited, delegates to the unified blog archive layout.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Blog\BlogService;

if (is_front_page() || (is_home() && (int) get_option('page_for_posts') <= 0)) {
    get_template_part('front-page');
    return;
}

get_header();

if (is_home()) {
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
    return;
}
?>
<main id="tm-main" class="tm-main tm-fallback-main" role="main">
    <div class="tm-container">
        <?php if (have_posts()) : ?>
            <div class="tm-container--narrow">
                <?php while (have_posts()) :
                    the_post();
                    ?>
                    <article id="post-<?php the_ID(); ?>" <?php post_class('tm-fallback-article'); ?>>
                        <h1 class="tm-section-title"><?php the_title(); ?></h1>
                        <div class="tm-prose"><?php the_content(); ?></div>
                    </article>
                <?php endwhile; ?>
            </div>
        <?php else : ?>
            <div class="tm-empty-box">
                <h1><?php esc_html_e('محتوایی یافت نشد', 'top-machine'); ?></h1>
                <a class="tm-btn tm-btn--primary" href="<?php echo esc_url(home_url('/')); ?>">
                    <?php esc_html_e('بازگشت به صفحه اصلی', 'top-machine'); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php
get_footer();
