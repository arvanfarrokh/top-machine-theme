<?php
/**
 * Top Machine — Minimal Standard Post Template (extensible foundation for Phase 2 articles).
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
    <div class="tm-container tm-container--narrow">
        <?php while (have_posts()) :
            the_post();
            ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('tm-fallback-article'); ?>>
                <header class="tm-fallback-header">
                    <p class="tm-article-card__meta">
                        <time datetime="<?php echo esc_attr((string) get_the_date('c')); ?>"><?php echo esc_html((string) get_the_date()); ?></time>
                    </p>
                    <h1 class="tm-section-title"><?php the_title(); ?></h1>
                </header>
                <div class="tm-prose">
                    <?php the_content(); ?>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
</main>
<?php
get_footer();
