<?php
/**
 * Top Machine — Default Fallback Template.
 *
 * When a static front page is not yet set in WordPress Settings -> Reading,
 * renders the full Top Machine homepage seamlessly on the site home view.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

if (is_front_page() || is_home()) {
    get_template_part('front-page');
    return;
}

get_header();
?>
<main id="tm-main" class="tm-main tm-fallback-main" role="main">
    <div class="tm-container tm-container--narrow">
        <?php if (have_posts()) : ?>
            <?php while (have_posts()) :
                the_post();
                ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class('tm-fallback-article'); ?>>
                    <h1 class="tm-section-title"><?php the_title(); ?></h1>
                    <div class="tm-prose"><?php the_content(); ?></div>
                </article>
            <?php endwhile; ?>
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
