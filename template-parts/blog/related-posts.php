<?php
/**
 * Blog Single Post — Related Articles Section.
 *
 * Displays up to 3 meaningful related articles retrieved from BlogService's
 * cached query. Outputs nothing when no related posts exist.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Blog\BlogService;

$args    = is_array($args ?? null) ? $args : [];
$postId  = (int) ($args['post_id'] ?? get_the_ID());
$items   = BlogService::getRelatedPosts($postId, 3);
$blogUrl = BlogService::getBlogIndexUrl();

if (empty($items)) {
    return;
}
?>
<section class="tm-blog-related" aria-labelledby="tm-blog-related-heading">
    <div class="tm-blog-related__head">
        <h2 id="tm-blog-related-heading" class="tm-blog-related__title">
            <?php esc_html_e('مقالات مرتبط', 'top-machine'); ?>
        </h2>
        <?php if ($blogUrl !== '') : ?>
            <a class="tm-link-more" href="<?php echo esc_url($blogUrl); ?>">
                <span><?php esc_html_e('مشاهده همه مقالات', 'top-machine'); ?></span>
                <?php echo tm_icon('arrow-left', 16); ?>
            </a>
        <?php endif; ?>
    </div>

    <div class="tm-blog-grid tm-blog-grid--cols-3">
        <?php foreach ($items as $item) :
            $thumbId   = (int) ($item['thumb_id'] ?? 0);
            $thumbHtml = $thumbId > 0 ? wp_get_attachment_image($thumbId, 'tm-card', false, [
                'class'    => 'tm-blog-card__img',
                'loading'  => 'lazy',
                'decoding' => 'async',
                'sizes'    => '(max-width: 767px) 100vw, (max-width: 1023px) 50vw, 33vw',
            ]) : '';
            ?>
            <article class="tm-article-card tm-blog-card">
                <a class="tm-article-card__media tm-blog-card__media" href="<?php echo esc_url((string) $item['permalink']); ?>" tabindex="-1" aria-hidden="true">
                    <?php if (is_string($thumbHtml) && $thumbHtml !== '') : ?>
                        <?php echo $thumbHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php else : ?>
                        <div class="tm-article-card__placeholder tm-blog-card__placeholder" aria-hidden="true">
                            <?php echo tm_icon('compass', 32); ?>
                        </div>
                    <?php endif; ?>
                </a>

                <div class="tm-article-card__body tm-blog-card__body">
                    <?php if (! empty($item['category_name'])) : ?>
                        <div class="tm-blog-card__eyebrow">
                            <?php if (! empty($item['category_url'])) : ?>
                                <a class="tm-blog-card__cat" href="<?php echo esc_url((string) $item['category_url']); ?>">
                                    <?php echo esc_html((string) $item['category_name']); ?>
                                </a>
                            <?php else : ?>
                                <span class="tm-blog-card__cat"><?php echo esc_html((string) $item['category_name']); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <h3 class="tm-article-card__title tm-blog-card__title">
                        <a href="<?php echo esc_url((string) $item['permalink']); ?>">
                            <?php echo esc_html((string) $item['title']); ?>
                        </a>
                    </h3>

                    <?php if (! empty($item['excerpt'])) : ?>
                        <p class="tm-article-card__excerpt tm-blog-card__excerpt">
                            <?php echo esc_html((string) $item['excerpt']); ?>
                        </p>
                    <?php endif; ?>

                    <footer class="tm-blog-card__footer">
                        <div class="tm-article-card__meta tm-blog-card__meta">
                            <time datetime="<?php echo esc_attr((string) $item['date_iso']); ?>">
                                <?php echo esc_html((string) $item['date_display']); ?>
                            </time>
                        </div>

                        <a class="tm-article-card__link tm-blog-card__link" href="<?php echo esc_url((string) $item['permalink']); ?>">
                            <span><?php esc_html_e('مطالعه مقاله', 'top-machine'); ?></span>
                            <?php echo tm_icon('arrow-left', 15); ?>
                        </a>
                    </footer>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
