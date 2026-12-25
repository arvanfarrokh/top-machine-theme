<?php
/**
 * Blog — Unified Archive Layout Engine.
 *
 * Shared by home.php, category.php, tag.php, author.php, date.php, archive.php,
 * search.php, and index.php so every content archive shares one cohesive design
 * system, main WordPress query, pagination, and accessibility architecture.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Blog\BlogService;

$args = is_array($args ?? null) ? $args : [];

$context        = (string) ($args['context'] ?? 'archive');
$eyebrow        = trim((string) ($args['eyebrow'] ?? ''));
$title          = trim((string) ($args['title'] ?? ''));
$description    = trim((string) ($args['description'] ?? ''));
$showCategories = ! empty($args['show_categories']);
$allowFeatured  = ! empty($args['allow_featured']);
$showSearchForm = ! empty($args['show_search_form']);
$showPostTypes  = ! empty($args['show_post_types']);
$searchQuery    = trim((string) ($args['search_query'] ?? ''));
$authorObj      = ($args['author'] ?? null) instanceof \WP_User ? $args['author'] : null;

$settings = BlogService::getSettings();
$columns  = (int) $settings['columns'];

global $wp_query;
$foundPosts  = ($wp_query instanceof \WP_Query) ? (int) $wp_query->found_posts : 0;
$postCount   = ($wp_query instanceof \WP_Query) ? (int) $wp_query->post_count : 0;
$isPaged     = is_paged();
$pagedNum    = max(1, (int) get_query_var('paged'));
$useFeatured = $allowFeatured && ! $isPaged && ! empty($settings['show_featured']) && $postCount >= 2;
?>
<main id="tm-main" class="tm-main tm-blog-main" role="main">
    <div class="tm-container">
        <?php get_template_part('template-parts/blog/breadcrumbs'); ?>

        <header class="tm-blog-header<?php echo $authorObj instanceof \WP_User ? ' tm-blog-header--author' : ''; ?>">
            <?php if ($authorObj instanceof \WP_User) :
                $authorId   = (int) $authorObj->ID;
                $authorBio  = trim((string) get_the_author_meta('description', $authorId));
                $showAvatar = (bool) get_option('show_avatars', true);
                ?>
                <div class="tm-blog-author-hero">
                    <?php if ($showAvatar) : ?>
                        <div class="tm-blog-author-hero__avatar">
                            <?php echo get_avatar($authorId, 80, '', (string) $authorObj->display_name, ['class' => 'tm-blog-author-hero__img']); ?>
                        </div>
                    <?php endif; ?>
                    <div class="tm-blog-author-hero__info">
                        <?php if ($eyebrow !== '') : ?>
                            <span class="tm-blog-header__eyebrow"><?php echo esc_html($eyebrow); ?></span>
                        <?php endif; ?>
                        <h1 class="tm-blog-header__title">
                            <?php echo esc_html($title); ?>
                            <?php if ($isPaged && $pagedNum > 1) : ?>
                                <span class="tm-blog-header__page-num">
                                    <?php
                                    echo esc_html(sprintf(
                                        /* translators: %d: Page number */
                                        __('— صفحه %d', 'top-machine'),
                                        $pagedNum
                                    ));
                                    ?>
                                </span>
                            <?php endif; ?>
                        </h1>
                        <?php if ($authorBio !== '') : ?>
                            <p class="tm-blog-header__desc"><?php echo esc_html($authorBio); ?></p>
                        <?php endif; ?>
                        <?php if ($foundPosts > 0) : ?>
                            <p class="tm-blog-header__count">
                                <?php
                                echo esc_html(sprintf(
                                    /* translators: %d: Number of published posts by author */
                                    __('%d مقاله منتشرشده', 'top-machine'),
                                    $foundPosts
                                ));
                                ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else : ?>
                <div class="tm-blog-header__row">
                    <div class="tm-blog-header__text">
                        <?php if ($eyebrow !== '') : ?>
                            <span class="tm-blog-header__eyebrow"><?php echo esc_html($eyebrow); ?></span>
                        <?php endif; ?>

                        <h1 class="tm-blog-header__title">
                            <?php echo esc_html($title); ?>
                            <?php if ($isPaged && $pagedNum > 1) : ?>
                                <span class="tm-blog-header__page-num">
                                    <?php
                                    echo esc_html(sprintf(
                                        /* translators: %d: Page number */
                                        __('— صفحه %d', 'top-machine'),
                                        $pagedNum
                                    ));
                                    ?>
                                </span>
                            <?php endif; ?>
                        </h1>

                        <?php if ($description !== '' && ! $isPaged) : ?>
                            <div class="tm-blog-header__desc">
                                <?php echo wp_kses_post($description); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($context === 'search' && $foundPosts > 0) : ?>
                            <p class="tm-blog-header__count">
                                <?php
                                echo esc_html(sprintf(
                                    /* translators: %d: Number of search results found */
                                    __('%d نتیجه یافت شد', 'top-machine'),
                                    $foundPosts
                                ));
                                ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <?php if ($showSearchForm) :
                        $preservePostType = $context === 'search' && get_query_var('post_type') === 'post';
                        ?>
                        <form role="search" method="get" class="tm-blog-search-form" action="<?php echo esc_url(home_url('/')); ?>">
                            <?php if ($preservePostType) : ?>
                                <input type="hidden" name="post_type" value="post" />
                            <?php endif; ?>
                            <label class="screen-reader-text" for="tm-blog-search-input">
                                <?php esc_html_e('جستجو در مقالات و سایت', 'top-machine'); ?>
                            </label>
                            <input
                                id="tm-blog-search-input"
                                type="search"
                                class="tm-blog-search-form__input"
                                name="s"
                                value="<?php echo esc_attr($searchQuery); ?>"
                                placeholder="<?php esc_attr_e('جستجو در مقالات و محتوای سایت...', 'top-machine'); ?>"
                            />
                            <button type="submit" class="tm-btn tm-btn--secondary tm-btn--sm">
                                <?php esc_html_e('جستجو', 'top-machine'); ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </header>

        <?php if ($showCategories) : ?>
            <?php get_template_part('template-parts/blog/category-nav'); ?>
        <?php endif; ?>

        <?php if (have_posts()) : ?>
            <?php
            $loopIndex = 0;
            if ($useFeatured) :
                the_post();
                $loopIndex++;
                ?>
                <section class="tm-blog-featured" aria-label="<?php esc_attr_e('مقاله ویژه', 'top-machine'); ?>">
                    <?php
                    get_template_part('template-parts/blog/post-card', null, [
                        'featured'       => true,
                        'is_lcp'         => true,
                        'show_post_type' => false,
                        'settings'       => $settings,
                    ]);
                    ?>
                </section>
            <?php endif; ?>

            <?php if (have_posts()) : ?>
                <div class="tm-blog-grid tm-blog-grid--cols-<?php echo esc_attr((string) $columns); ?>">
                    <?php
                    while (have_posts()) :
                        the_post();
                        $isFirstGridCard = ($loopIndex === 0);
                        $loopIndex++;

                        get_template_part('template-parts/blog/post-card', null, [
                            'featured'       => false,
                            'is_lcp'         => $isFirstGridCard,
                            'show_post_type' => $showPostTypes,
                            'settings'       => $settings,
                        ]);
                    endwhile;
                    ?>
                </div>
            <?php endif; ?>

            <?php BlogService::renderPagination(); ?>
        <?php else : ?>
            <?php
            get_template_part('template-parts/blog/empty-state', null, [
                'context'      => $context,
                'search_query' => $searchQuery,
            ]);
            ?>
        <?php endif; ?>
    </div>
</main>
