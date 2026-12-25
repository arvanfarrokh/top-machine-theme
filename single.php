<?php
/**
 * Top Machine — Unified Editorial Single Blog Post Template.
 *
 * Uses native WordPress single-post loop and editor/block content while
 * integrating breadcrumbs, primary category context, authentic publication and
 * update metadata, LCP-optimized featured image, tags, author bio, prev/next
 * navigation, related articles, and optional comments.
 *
 * Note: WooCommerce single products route through WooCommerce's `single-product.php`
 * template and are completely unaffected by this file.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Blog\BlogService;

get_header();
?>
<main id="tm-main" class="tm-main tm-blog-main tm-blog-main--single" role="main">
    <div class="tm-container">
        <?php get_template_part('template-parts/blog/breadcrumbs'); ?>

        <?php
        while (have_posts()) :
            the_post();
            $postId      = (int) get_the_ID();
            $primaryCat  = BlogService::getPrimaryCategory($postId);
            $catName     = $primaryCat instanceof \WP_Term ? (string) $primaryCat->name : '';
            $catUrl      = '';
            if ($primaryCat instanceof \WP_Term) {
                $resolvedLink = get_term_link($primaryCat);
                if (is_string($resolvedLink) && $resolvedLink !== '') {
                    $catUrl = $resolvedLink;
                }
            }

            $authorId    = (int) get_the_author_meta('ID');
            $authorName  = trim((string) get_the_author_meta('display_name', $authorId));
            $authorUrl   = $authorId > 0 ? (string) get_author_posts_url($authorId) : '';
            $authorBio   = $authorId > 0 ? trim((string) get_the_author_meta('description', $authorId)) : '';
            $showAvatars = (bool) get_option('show_avatars', true);

            $pubTimestamp = (int) get_the_time('U', $postId);
            $modTimestamp = (int) get_the_modified_time('U', $postId);
            $showUpdated  = $modTimestamp > ($pubTimestamp + DAY_IN_SECONDS);
            $isProtected   = post_password_required($postId);
            $readMinutes   = ! $isProtected ? BlogService::getReadingTimeMinutes($postId) : 0;
            $manualExcerpt = (! $isProtected && has_excerpt($postId))
                ? trim(wp_strip_all_tags((string) get_the_excerpt($postId)))
                : '';

            $thumbId      = (int) get_post_thumbnail_id($postId);
            $thumbCaption = $thumbId > 0 ? trim((string) wp_get_attachment_caption($thumbId)) : '';
            $thumbHtml    = $thumbId > 0 ? wp_get_attachment_image($thumbId, 'tm-engineering', false, [
                'class'         => 'tm-single-post__img',
                'loading'       => 'eager',
                'fetchpriority' => 'high',
                'decoding'      => 'sync',
                'sizes'         => '(max-width: 880px) 100vw, 820px',
            ]) : '';

            $tags     = get_the_terms($postId, 'post_tag');
            $prevPost = get_previous_post();
            $nextPost = get_next_post();
            ?>
            <article id="post-<?php echo esc_attr((string) $postId); ?>" <?php post_class('tm-single-post'); ?>>
                <header class="tm-single-post__header">
                    <?php if ($catName !== '') : ?>
                        <div class="tm-single-post__kicker">
                            <?php if ($catUrl !== '') : ?>
                                <a class="tm-single-post__cat" href="<?php echo esc_url($catUrl); ?>">
                                    <?php echo esc_html($catName); ?>
                                </a>
                            <?php else : ?>
                                <span class="tm-single-post__cat"><?php echo esc_html($catName); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <h1 class="tm-single-post__title"><?php the_title(); ?></h1>

                    <?php if ($manualExcerpt !== '') : ?>
                        <p class="tm-single-post__lead"><?php echo esc_html($manualExcerpt); ?></p>
                    <?php endif; ?>

                    <div class="tm-single-post__meta">
                        <?php if ($authorName !== '') : ?>
                            <span class="tm-single-post__meta-item">
                                <span class="tm-single-post__meta-label"><?php esc_html_e('نویسنده:', 'top-machine'); ?></span>
                                <?php if ($authorUrl !== '') : ?>
                                    <a class="tm-single-post__author-link" href="<?php echo esc_url($authorUrl); ?>">
                                        <?php echo esc_html($authorName); ?>
                                    </a>
                                <?php else : ?>
                                    <span><?php echo esc_html($authorName); ?></span>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>

                        <span class="tm-single-post__meta-item">
                            <span class="tm-single-post__meta-label"><?php esc_html_e('انتشار:', 'top-machine'); ?></span>
                            <time datetime="<?php echo esc_attr((string) get_the_date('c', $postId)); ?>">
                                <?php echo esc_html((string) get_the_date('', $postId)); ?>
                            </time>
                        </span>

                        <?php if ($showUpdated) : ?>
                            <span class="tm-single-post__meta-item">
                                <span class="tm-single-post__meta-label"><?php esc_html_e('به‌روزرسانی:', 'top-machine'); ?></span>
                                <time datetime="<?php echo esc_attr((string) get_the_modified_date('c', $postId)); ?>">
                                    <?php echo esc_html((string) get_the_modified_date('', $postId)); ?>
                                </time>
                            </span>
                        <?php endif; ?>

                        <?php if ($readMinutes > 0) : ?>
                            <span class="tm-single-post__meta-item">
                                <?php echo tm_icon('clock', 15); ?>
                                <span>
                                    <?php
                                    echo esc_html(sprintf(
                                        /* translators: %d: Estimated reading time in minutes */
                                        __('زمان مطالعه: %d دقیقه', 'top-machine'),
                                        $readMinutes
                                    ));
                                    ?>
                                </span>
                            </span>
                        <?php endif; ?>
                    </div>
                </header>

                <?php if (is_string($thumbHtml) && $thumbHtml !== '') : ?>
                    <figure class="tm-single-post__figure">
                        <?php echo $thumbHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <?php if ($thumbCaption !== '') : ?>
                            <figcaption class="tm-single-post__caption">
                                <?php echo esc_html($thumbCaption); ?>
                            </figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endif; ?>

                <div class="tm-prose tm-single-post__content">
                    <?php
                    the_content();

                    wp_link_pages([
                        'before'      => '<nav class="tm-post-pages" aria-label="' . esc_attr__('صفحات مقاله', 'top-machine') . '"><span class="tm-post-pages__label">' . esc_html__('صفحات:', 'top-machine') . '</span>',
                        'after'       => '</nav>',
                        'link_before' => '<span class="tm-post-pages__num">',
                        'link_after'  => '</span>',
                    ]);
                    ?>
                </div>

                <?php if (is_array($tags) && ! empty($tags)) : ?>
                    <footer class="tm-single-post__tags" aria-label="<?php esc_attr_e('برچسب‌های مقاله', 'top-machine'); ?>">
                        <span class="tm-single-post__tags-label"><?php esc_html_e('برچسب‌ها:', 'top-machine'); ?></span>
                        <ul class="tm-single-post__tags-list">
                            <?php foreach ($tags as $tag) :
                                if (! $tag instanceof \WP_Term) {
                                    continue;
                                }
                                $tagLink = get_term_link($tag);
                                if (! is_string($tagLink) || $tagLink === '') {
                                    continue;
                                }
                                ?>
                                <li>
                                    <a class="tm-single-post__tag" href="<?php echo esc_url($tagLink); ?>" rel="tag">
                                        <?php echo esc_html((string) $tag->name); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </footer>
                <?php endif; ?>

                <?php if ($authorName !== '' && $authorBio !== '') : ?>
                    <aside class="tm-single-post__author-box" aria-label="<?php esc_attr_e('درباره نویسنده', 'top-machine'); ?>">
                        <?php if ($showAvatars && $authorId > 0) : ?>
                            <div class="tm-single-post__author-avatar">
                                <?php echo get_avatar($authorId, 64, '', $authorName, ['class' => 'tm-single-post__author-img']); ?>
                            </div>
                        <?php endif; ?>
                        <div class="tm-single-post__author-body">
                            <span class="tm-single-post__author-kicker"><?php esc_html_e('درباره نویسنده', 'top-machine'); ?></span>
                            <h2 class="tm-single-post__author-name">
                                <?php if ($authorUrl !== '') : ?>
                                    <a href="<?php echo esc_url($authorUrl); ?>"><?php echo esc_html($authorName); ?></a>
                                <?php else : ?>
                                    <?php echo esc_html($authorName); ?>
                                <?php endif; ?>
                            </h2>
                            <p class="tm-single-post__author-bio"><?php echo esc_html($authorBio); ?></p>
                        </div>
                    </aside>
                <?php endif; ?>

                <?php if ($prevPost instanceof \WP_Post || $nextPost instanceof \WP_Post) : ?>
                    <nav class="tm-post-nav" aria-label="<?php esc_attr_e('ناوبری مقالات قبلی و بعدی', 'top-machine'); ?>">
                        <div class="tm-post-nav__slot">
                            <?php if ($prevPost instanceof \WP_Post) : ?>
                                <a class="tm-post-nav__link tm-post-nav__link--prev" href="<?php echo esc_url((string) get_permalink($prevPost)); ?>" rel="prev">
                                    <span class="tm-post-nav__dir"><?php esc_html_e('مقاله قبلی', 'top-machine'); ?></span>
                                    <span class="tm-post-nav__title"><?php echo esc_html((string) get_the_title($prevPost)); ?></span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="tm-post-nav__slot">
                            <?php if ($nextPost instanceof \WP_Post) : ?>
                                <a class="tm-post-nav__link tm-post-nav__link--next" href="<?php echo esc_url((string) get_permalink($nextPost)); ?>" rel="next">
                                    <span class="tm-post-nav__dir"><?php esc_html_e('مقاله بعدی', 'top-machine'); ?></span>
                                    <span class="tm-post-nav__title"><?php echo esc_html((string) get_the_title($nextPost)); ?></span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </nav>
                <?php endif; ?>
            </article>

            <?php
            $phone       = trim((string) tm_option('contact_phone', '09124197921'));
            $hours       = trim((string) tm_option('contact_hours', 'همه‌روزه از ساعت ۸ صبح تا ۶ غروب'));
            $postTitle   = trim((string) get_the_title($postId));
            $consultSubj = $postTitle !== ''
                ? sprintf(
                    /* translators: %s: Article title */
                    __('مشاوره فنی — %s', 'top-machine'),
                    $postTitle
                )
                : __('مشاوره تخصصی خط بسته‌بندی', 'top-machine');
            ?>
            <section class="tm-blog-consult" aria-labelledby="tm-blog-consult-heading">
                <div class="tm-cta-banner tm-blog-consult__banner<?php echo $phone !== '' ? '' : ' tm-cta-banner--single'; ?>">
                    <div class="tm-cta-banner__content">
                        <h2 id="tm-blog-consult-heading" class="tm-cta-banner__title">
                            <?php esc_html_e('نیاز به مشاوره فنی برای انتخاب دستگاه مناسب دارید؟', 'top-machine'); ?>
                        </h2>
                        <p class="tm-cta-banner__desc">
                            <?php esc_html_e('مهندسان گروه فنی تاپ ماشین آماده پاسخگویی به پرسش‌های تخصصی و ارائه راهکار متناسب با خط تولید شما هستند.', 'top-machine'); ?>
                        </p>
                        <div class="tm-cta-banner__actions">
                            <button
                                type="button"
                                class="tm-btn tm-btn--primary tm-btn--lg"
                                data-tm-open-inquiry="consultation"
                                data-tm-inquiry-subject="<?php echo esc_attr($consultSubj); ?>"
                            >
                                <?php echo tm_icon('consult', 18); ?>
                                <span><?php esc_html_e('درخواست مشاوره تخصصی', 'top-machine'); ?></span>
                            </button>
                        </div>
                    </div>

                    <?php if ($phone !== '') : ?>
                        <div class="tm-cta-banner__direct">
                            <span class="tm-cta-banner__direct-label"><?php esc_html_e('تماس مستقیم با بخش فنی و فروش', 'top-machine'); ?></span>
                            <a class="tm-cta-banner__phone tm-latin-num" dir="ltr" href="<?php echo esc_url(tm_build_tel_uri($phone)); ?>">
                                <?php echo esc_html($phone); ?>
                            </a>
                            <?php if ($hours !== '') : ?>
                                <span class="tm-cta-banner__hours"><?php echo esc_html($hours); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <?php
            get_template_part('template-parts/blog/related-posts', null, [
                'post_id' => $postId,
            ]);

            if (comments_open($postId) || get_comments_number($postId) > 0) :
                ?>
                <section class="tm-blog-comments" aria-label="<?php esc_attr_e('دیدگاه‌ها', 'top-machine'); ?>">
                    <?php comments_template(); ?>
                </section>
            <?php endif; ?>
        <?php endwhile; ?>
    </div>
</main>
<?php
get_footer();
