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

$heading    = (string) tm_option('articles_heading', 'دانش و تازه‌های صنعت بسته‌بندی');
$subtitle   = (string) tm_option('articles_subtitle', 'مطالب تخصصی، معرفی تجهیزات و راهکارهایی برای شناخت بهتر ماشین‌آلات صنعتی');
$showTopics = (bool) tm_option('articles_show_topics', true);

$query = new \WP_Query([
    'post_type'           => 'post',
    'post_status'         => 'publish',
    'posts_per_page'      => 3,
    'ignore_sticky_posts' => true,
    'no_found_rows'       => true,
    'has_password'        => false,
]);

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
            <?php if ($hasRealPosts) : ?>
                <a class="tm-link-more" href="<?php echo esc_url(tm_get_blog_url()); ?>">
                    <span><?php esc_html_e('مشاهده همه مقالات', 'top-machine'); ?></span>
                    <?php echo tm_icon('arrow-left', 16); ?>
                </a>
            <?php endif; ?>
        </header>

        <div class="tm-articles-grid">
            <?php if ($hasRealPosts) : ?>
                <?php while ($query->have_posts()) :
                    $query->the_post();
                    $postId   = (int) get_the_ID();
                    $thumbUrl = has_post_thumbnail($postId) ? (string) get_the_post_thumbnail_url($postId, 'tm-card') : '';
                    $excerpt  = trim(wp_strip_all_tags(get_the_excerpt($postId)));
                    ?>
                    <article class="tm-article-card">
                        <a class="tm-article-card__media" href="<?php the_permalink(); ?>">
                            <?php if ($thumbUrl !== '') : ?>
                                <img
                                    src="<?php echo esc_url($thumbUrl); ?>"
                                    alt="<?php echo esc_attr(get_the_title($postId)); ?>"
                                    width="640"
                                    height="420"
                                    loading="lazy"
                                    decoding="async"
                                />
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
                    $img = tm_resolve_image(0, 'tm-card', $topic['image'], $topic['title']);
                    ?>
                    <article class="tm-article-card tm-article-card--topic">
                        <div class="tm-article-card__media">
                            <?php if ($img['url'] !== '') : ?>
                                <img
                                    src="<?php echo esc_url($img['url']); ?>"
                                    alt="<?php echo esc_attr($img['alt']); ?>"
                                    width="640"
                                    height="420"
                                    loading="lazy"
                                    decoding="async"
                                />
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
