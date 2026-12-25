<?php
/**
 * Blog — Unified Editorial Article Card (Grid & Featured Hero Variants).
 *
 * Designed for use inside the main WordPress loop (`the_post()`).
 * Preserves responsive WordPress `srcset`/`sizes`, LCP image prioritization,
 * primed term cache lookups, and centralized visibility settings.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Blog\BlogService;

$args         = is_array($args ?? null) ? $args : [];
$isFeatured   = ! empty($args['featured']);
$isLcp        = ! empty($args['is_lcp']);
$showPostType = ! empty($args['show_post_type']);
$settings     = is_array($args['settings'] ?? null) ? $args['settings'] : BlogService::getSettings();

$postId    = (int) get_the_ID();
$postType  = (string) get_post_type($postId);
$permalink = (string) get_permalink($postId);
$title     = (string) get_the_title($postId);

$primaryCat = $postType === 'post' ? BlogService::getPrimaryCategory($postId) : null;
$catName    = $primaryCat instanceof \WP_Term ? (string) $primaryCat->name : '';
$catUrl     = '';
if ($primaryCat instanceof \WP_Term) {
    $resolvedCatUrl = get_term_link($primaryCat);
    if (is_string($resolvedCatUrl) && $resolvedCatUrl !== '') {
        $catUrl = $resolvedCatUrl;
    }
}

$typeBadge = $showPostType ? BlogService::getPostTypeBadge($postType) : '';

$thumbId   = (int) get_post_thumbnail_id($postId);
$imageSize = $isFeatured ? 'tm-category-wide' : 'tm-card';
$imgAttrs  = [
    'class'    => 'tm-blog-card__img',
    'decoding' => $isLcp ? 'sync' : 'async',
    'sizes'    => $isFeatured
        ? '(max-width: 1023px) 100vw, 52vw'
        : '(max-width: 767px) 100vw, (max-width: 1023px) 50vw, 33vw',
];
if ($isLcp) {
    $imgAttrs['loading']       = 'eager';
    $imgAttrs['fetchpriority'] = 'high';
} else {
    $imgAttrs['loading'] = 'lazy';
}

$thumbHtml = $thumbId > 0 ? wp_get_attachment_image($thumbId, $imageSize, false, $imgAttrs) : '';

$showExcerpt = ! empty($settings['show_excerpt']);
$showDate    = ! empty($settings['show_date']);
$showAuthor  = ! empty($settings['show_author']) && $postType === 'post';

$excerptText = '';
if ($showExcerpt) {
    $rawExcerpt = trim(wp_strip_all_tags((string) get_the_excerpt($postId)));
    if ($rawExcerpt !== '') {
        $excerptText = wp_trim_words($rawExcerpt, $isFeatured ? 34 : 22);
    }
}

$authorId   = (int) get_post_field('post_author', $postId);
$authorName = $showAuthor && $authorId > 0 ? trim((string) get_the_author_meta('display_name', $authorId)) : '';
$authorUrl  = $showAuthor && $authorId > 0 ? (string) get_author_posts_url($authorId) : '';
$ctaLabel   = $postType === 'product'
    ? __('مشاهده محصول', 'top-machine')
    : ($postType === 'page' ? __('مشاهده برگه', 'top-machine') : __('مطالعه مقاله', 'top-machine'));

$cardClasses = $isFeatured
    ? 'tm-article-card tm-blog-card tm-blog-card--featured'
    : 'tm-article-card tm-blog-card';
?>
<article id="post-<?php echo esc_attr((string) $postId); ?>" <?php post_class($cardClasses, $postId); ?>>
    <a class="tm-article-card__media tm-blog-card__media" href="<?php echo esc_url($permalink); ?>" tabindex="-1" aria-hidden="true">
        <?php if (is_string($thumbHtml) && $thumbHtml !== '') : ?>
            <?php echo $thumbHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php else : ?>
            <div class="tm-article-card__placeholder tm-blog-card__placeholder" aria-hidden="true">
                <?php echo tm_icon($postType === 'product' ? 'gear' : 'compass', $isFeatured ? 40 : 32); ?>
            </div>
        <?php endif; ?>
    </a>

    <div class="tm-article-card__body tm-blog-card__body">
        <?php if ($typeBadge !== '' || $catName !== '' || $isFeatured) : ?>
            <div class="tm-blog-card__eyebrow">
                <?php if ($isFeatured) : ?>
                    <span class="tm-blog-card__badge tm-blog-card__badge--featured"><?php esc_html_e('جدیدترین مقاله', 'top-machine'); ?></span>
                <?php endif; ?>

                <?php if ($typeBadge !== '') : ?>
                    <span class="tm-blog-card__badge tm-blog-card__badge--type"><?php echo esc_html($typeBadge); ?></span>
                <?php endif; ?>

                <?php if ($catName !== '') : ?>
                    <?php if ($catUrl !== '') : ?>
                        <a class="tm-blog-card__cat" href="<?php echo esc_url($catUrl); ?>">
                            <?php echo esc_html($catName); ?>
                        </a>
                    <?php else : ?>
                        <span class="tm-blog-card__cat"><?php echo esc_html($catName); ?></span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <h2 class="tm-article-card__title tm-blog-card__title">
            <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
        </h2>

        <?php if ($excerptText !== '') : ?>
            <p class="tm-article-card__excerpt tm-blog-card__excerpt"><?php echo esc_html($excerptText); ?></p>
        <?php endif; ?>

        <footer class="tm-blog-card__footer">
            <?php if ($showDate || $authorName !== '') : ?>
                <div class="tm-article-card__meta tm-blog-card__meta">
                    <?php if ($showDate) : ?>
                        <time datetime="<?php echo esc_attr((string) get_the_date('c', $postId)); ?>">
                            <?php echo esc_html((string) get_the_date('', $postId)); ?>
                        </time>
                    <?php endif; ?>

                    <?php if ($showDate && $authorName !== '') : ?>
                        <span aria-hidden="true">·</span>
                    <?php endif; ?>

                    <?php if ($authorName !== '') : ?>
                        <?php if ($authorUrl !== '') : ?>
                            <a class="tm-blog-card__author" href="<?php echo esc_url($authorUrl); ?>">
                                <?php echo esc_html($authorName); ?>
                            </a>
                        <?php else : ?>
                            <span><?php echo esc_html($authorName); ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <a class="tm-article-card__link tm-blog-card__link" href="<?php echo esc_url($permalink); ?>">
                <span><?php echo esc_html($ctaLabel); ?></span>
                <?php echo tm_icon('arrow-left', 15); ?>
            </a>
        </footer>
    </div>
</article>
