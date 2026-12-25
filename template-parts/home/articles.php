<?php
/**
 * Homepage Section 10 — Industrial Articles.
 *
 * Queries real published WordPress posts when available; if no articles have been
 * published yet, displays the 3 suggested editorial topics clearly labeled as
 * «موضوع پیشنهادی تحریریه» without fabricating publication dates or authors.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Homepage\HomepageRepository;

$art        = HomepageRepository::getArticlesData();
$heading    = trim((string) ($art['heading'] ?? 'دانش و تازه‌های صنعت بسته‌بندی'));
$subtitle   = trim((string) ($art['subtitle'] ?? ''));
$count      = max(1, min(12, absint($art['count'] ?? 3)));
$orderbyKey = (string) ($art['orderby'] ?? 'date_desc');
$categoryId = absint($art['category_id'] ?? 0);
$ctaLabel   = trim((string) ($art['cta_label'] ?? __('مشاهده همه مقالات', 'top-machine')));
$showTopics = ! empty($art['show_topics']);

[$orderby, $order] = match ($orderbyKey) {
    'date_asc'      => ['date', 'ASC'],
    'modified_desc' => ['modified', 'DESC'],
    'title_asc'     => ['title', 'ASC'],
    default         => ['date', 'DESC'],
};

$queryArgs = [
    'post_type'           => 'post',
    'post_status'         => 'publish',
    'posts_per_page'      => $count,
    'orderby'             => $orderby,
    'order'               => $order,
    'ignore_sticky_posts' => true,
    'no_found_rows'       => true,
    'has_password'        => false,
];

if ($categoryId > 0) {
    $queryArgs['cat'] = $categoryId;
}

$query        = new \WP_Query($queryArgs);
$hasRealPosts = $query->have_posts();

if (! $hasRealPosts && ! $showTopics) {
    wp_reset_postdata();
    return;
}

$suggestedTopics = [
    [
        'title'   => 'راهنمای انتخاب دستگاه چسب‌زن کارتن مناسب',
        'excerpt' => 'بررسی ابعاد کارتن، سرعت خط تولید و نحوه انتخاب ساختار مناسب دستگاه چسب‌زن برای واحدهای تولیدی.',
        'image'   => 'hero-carton-sealer.jpg',
    ],
    [
        'title'   => 'تفاوت دستگاه‌های چسب‌زن دو موتوره و سه موتوره',
        'excerpt' => 'مقایسه مکانیزم انتقال، پایداری حرکت کارتن و کاربرد هر مدل در خطوط بسته‌بندی نیمه‌اتوماتیک و اتوماتیک.',
        'image'   => 'about-workshop.jpg',
    ],
    [
        'title'   => 'نقش اتوماسیون در بهینه‌سازی خطوط بسته‌بندی',
        'excerpt' => 'چگونه هماهنگی میان ردیف‌کن، دربند، میز ترافیک و چسب‌زن کارتن موجب افزایش نظم و یکنواختی خط تولید می‌شود.',
        'image'   => 'engineering-line.jpg',
    ],
];
?>
<section id="tm-articles" class="tm-section tm-section--articles" aria-labelledby="tm-articles-heading">
    <div class="tm-container">
        <header class="tm-section-head">
            <div class="tm-section-head__text">
                <h2 id="tm-articles-heading" class="tm-section-title"><?php echo esc_html($heading); ?></h2>
                <?php if ($subtitle !== '') : ?>
                    <p class="tm-section-subtitle"><?php echo esc_html($subtitle); ?></p>
                <?php endif; ?>
            </div>
            <?php if ($hasRealPosts && $ctaLabel !== '') : ?>
                <a class="tm-link-more" href="<?php echo esc_url(tm_get_blog_url()); ?>">
                    <span><?php echo esc_html($ctaLabel); ?></span>
                    <?php echo tm_icon('arrow-left', 16); ?>
                </a>
            <?php endif; ?>
        </header>

        <div class="tm-articles-grid">
            <?php if ($hasRealPosts) : ?>
                <?php while ($query->have_posts()) :
                    $query->the_post();
                    $postId    = (int) get_the_ID();
                    $thumbId   = (int) get_post_thumbnail_id($postId);
                    $thumbHtml = $thumbId > 0 ? wp_get_attachment_image($thumbId, 'tm-card', false, [
                        'loading'  => 'lazy',
                        'decoding' => 'async',
                        'sizes'    => '(max-width: 767px) 100vw, (max-width: 1023px) 50vw, 33vw',
                    ]) : '';
                    $excerpt   = trim(wp_strip_all_tags(get_the_excerpt($postId)));
                    ?>
                    <article class="tm-article-card">
                        <a class="tm-article-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
                            <?php if (is_string($thumbHtml) && $thumbHtml !== '') : ?>
                                <?php echo $thumbHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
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
                            <h3 class="tm-article-card__title">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h3>
                            <?php if ($excerpt !== '') : ?>
                                <p class="tm-article-card__excerpt"><?php echo esc_html(wp_trim_words($excerpt, 24)); ?></p>
                            <?php endif; ?>
                            <a class="tm-article-card__link" href="<?php the_permalink(); ?>">
                                <span><?php esc_html_e('مطالعه مقاله', 'top-machine'); ?></span>
                                <?php echo tm_icon('arrow-left', 15); ?>
                            </a>
                        </div>
                    </article>
                <?php endwhile; ?>
                <?php wp_reset_postdata(); ?>
            <?php else : ?>
                <?php foreach ($suggestedTopics as $topic) :
                    $img = tm_render_image(0, 'tm-card', $topic['image'], $topic['title'], [
                        'width'    => 640,
                        'height'   => 420,
                        'loading'  => 'lazy',
                        'decoding' => 'async',
                    ]);
                    ?>
                    <article class="tm-article-card tm-article-card--topic">
                        <div class="tm-article-card__media">
                            <?php if ($img['html'] !== '') : ?>
                                <?php echo $img['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <?php endif; ?>
                        </div>
                        <div class="tm-article-card__body">
                            <p class="tm-article-card__meta">
                                <?php esc_html_e('موضوع پیشنهادی تحریریه · آماده انتشار در نوشته‌های وردپرس', 'top-machine'); ?>
                            </p>
                            <h3 class="tm-article-card__title"><?php echo esc_html($topic['title']); ?></h3>
                            <p class="tm-article-card__excerpt"><?php echo esc_html($topic['excerpt']); ?></p>
                            <button
                                type="button"
                                class="tm-article-card__link tm-article-card__link--btn"
                                data-tm-open-inquiry="consultation"
                                data-tm-inquiry-subject="<?php echo esc_attr($topic['title']); ?>"
                            >
                                <span><?php esc_html_e('درخواست راهنمایی فنی در این موضوع', 'top-machine'); ?></span>
                                <?php echo tm_icon('arrow-left', 15); ?>
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
