<?php
/**
 * Top Machine — Minimal Search Results Template.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

get_header();
?>
<main id="tm-main" class="tm-main tm-fallback-main" role="main">
    <div class="tm-container">
        <header class="tm-fallback-header">
            <h1 class="tm-section-title">
                <?php echo esc_html(sprintf(__('نتایج جستجو برای: %s', 'top-machine'), get_search_query())); ?>
            </h1>
        </header>

        <?php if (have_posts()) : ?>
            <div class="tm-articles-grid">
                <?php while (have_posts()) :
                    the_post();
                    ?>
                    <article class="tm-article-card">
                        <div class="tm-article-card__body">
                            <h2 class="tm-article-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                            <p class="tm-article-card__excerpt"><?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_the_excerpt()), 22)); ?></p>
                            <a class="tm-article-card__link" href="<?php the_permalink(); ?>">
                                <span><?php esc_html_e('مشاهده', 'top-machine'); ?></span>
                                <?php echo tm_icon('arrow-left', 15); ?>
                            </a>
                        </div>
                    </article>
                <?php endwhile; ?>
            </div>
            <?php the_posts_pagination(); ?>
        <?php else : ?>
            <div class="tm-empty-box">
                <p><?php esc_html_e('نتیجه‌ای برای عبارت جستجوشده یافت نشد.', 'top-machine'); ?></p>
                <a class="tm-btn tm-btn--primary" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('بازگشت به صفحه اصلی', 'top-machine'); ?></a>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php
get_footer();
