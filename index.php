<?php
/**
 * Top Machine — Default Fallback & Blog Posts Index Template.
 *
 * When WordPress is still set to "Your latest posts" (no static front page assigned),
 * renders the full Top Machine homepage seamlessly. When a dedicated Posts Page
 * (`page_for_posts`) is visited, renders the native blog post archive cleanly.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

if (is_front_page() || (is_home() && (int) get_option('page_for_posts') <= 0)) {
    get_template_part('front-page');
    return;
}

get_header();
?>
<main id="tm-main" class="tm-main tm-fallback-main" role="main">
    <div class="tm-container">
        <?php if (is_home()) :
            $postsPageId = (int) get_option('page_for_posts');
            $blogHeading = $postsPageId > 0 ? get_the_title($postsPageId) : __('مقالات و تازه‌ها', 'top-machine');
            ?>
            <header class="tm-fallback-header">
                <h1 class="tm-section-title"><?php echo esc_html((string) $blogHeading); ?></h1>
            </header>

            <?php if (have_posts()) : ?>
                <div class="tm-articles-grid">
                    <?php while (have_posts()) :
                        the_post();
                        $postId = (int) get_the_ID();
                        $thumb  = has_post_thumbnail($postId)
                            ? wp_get_attachment_image((int) get_post_thumbnail_id($postId), 'tm-card', false, ['loading' => 'lazy', 'decoding' => 'async'])
                            : '';
                        ?>
                        <article id="post-<?php the_ID(); ?>" <?php post_class('tm-article-card'); ?>>
                            <a class="tm-article-card__media" href="<?php the_permalink(); ?>">
                                <?php if ($thumb !== '') : ?>
                                    <?php echo $thumb; ?>
                                <?php else : ?>
                                    <div class="tm-article-card__placeholder" aria-hidden="true">
                                        <?php echo tm_icon('compass', 32); ?>
                                    </div>
                                <?php endif; ?>
                            </a>
                            <div class="tm-article-card__body">
                                <p class="tm-article-card__meta">
                                    <time datetime="<?php echo esc_attr((string) get_the_date('c', $postId)); ?>">
                                        <?php echo esc_html((string) get_the_date('', $postId)); ?>
                                    </time>
                                </p>
                                <h2 class="tm-article-card__title">
                                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                </h2>
                                <p class="tm-article-card__excerpt"><?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_the_excerpt()), 22)); ?></p>
                                <a class="tm-article-card__link" href="<?php the_permalink(); ?>">
                                    <span><?php esc_html_e('مطالعه مقاله', 'top-machine'); ?></span>
                                    <?php echo tm_icon('arrow-left', 15); ?>
                                </a>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>
                <?php the_posts_pagination(); ?>
            <?php else : ?>
                <div class="tm-empty-box">
                    <p><?php esc_html_e('هنوز مقاله‌ای منتشر نشده است.', 'top-machine'); ?></p>
                    <a class="tm-btn tm-btn--primary" href="<?php echo esc_url(home_url('/')); ?>">
                        <?php esc_html_e('بازگشت به صفحه اصلی', 'top-machine'); ?>
                    </a>
                </div>
            <?php endif; ?>
        <?php elseif (have_posts()) : ?>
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
