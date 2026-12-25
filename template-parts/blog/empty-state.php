<?php
/**
 * Blog — Contextual Empty Archive / No Search Results State.
 *
 * Provides relevant next actions (search refinement, blog index, shop catalog,
 * or consultation modal) without fabricating content.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Blog\BlogService;

$args        = is_array($args ?? null) ? $args : [];
$context     = (string) ($args['context'] ?? 'archive');
$searchQuery = trim((string) ($args['search_query'] ?? ''));
$blogUrl     = BlogService::getBlogIndexUrl();
$productsUrl = tm_get_products_url();

if ($context === 'search') {
    $heading = $searchQuery !== ''
        ? sprintf(
            /* translators: %s: Search query */
            __('نتیجه‌ای برای «%s» یافت نشد', 'top-machine'),
            $searchQuery
        )
        : __('عبارتی برای جستجو وارد نشده است', 'top-machine');
    $desc = __('می‌توانید با کلیدواژه کوتاه‌تر یا عبارت دیگری جستجو کنید، مقالات تخصصی را مرور نمایید یا برای دریافت راهنمایی فنی با کارشناسان تاپ ماشین در ارتباط باشید.', 'top-machine');
} elseif ($context === 'category' || $context === 'tag') {
    $heading = __('مقاله‌ای در این بخش ثبت نشده است', 'top-machine');
    $desc    = __('در حال حاضر نوشته‌ای برای این دسته‌بندی یا برچسب منتشر نشده است. می‌توانید سایر مقالات تخصصی یا فهرست ماشین‌آلات را مشاهده کنید.', 'top-machine');
} elseif ($context === 'author') {
    $heading = __('هنوز مقاله‌ای از این نویسنده منتشر نشده است', 'top-machine');
    $desc    = __('برای مطالعه تازه‌ترین مطالب فنی و راهنماهای صنعتی به فهرست اصلی مقالات بازگردید.', 'top-machine');
} elseif ($context === 'date') {
    $heading = __('مقاله‌ای در این بازه زمانی یافت نشد', 'top-machine');
    $desc    = __('در تاریخ انتخاب‌شده نوشته‌ای منتشر نشده است. می‌توانید همه مقالات وبلاگ را مشاهده کنید.', 'top-machine');
} else {
    $heading = __('هنوز مقاله‌ای منتشر نشده است', 'top-machine');
    $desc    = __('مطالب تخصصی و راهنماهای فنی گروه فنی تاپ ماشین به‌زودی در این بخش منتشر می‌شوند.', 'top-machine');
}
?>
<div class="tm-empty-box tm-blog-empty" role="status">
    <div class="tm-blog-empty__icon" aria-hidden="true">
        <?php echo tm_icon('compass', 30); ?>
    </div>
    <h2 class="tm-blog-empty__title"><?php echo esc_html($heading); ?></h2>
    <p class="tm-blog-empty__desc"><?php echo esc_html($desc); ?></p>

    <?php if ($context === 'search') :
        $preservePostType = get_query_var('post_type') === 'post';
        ?>
        <form role="search" method="get" class="tm-blog-search-form tm-blog-search-form--centered" action="<?php echo esc_url(home_url('/')); ?>">
            <?php if ($preservePostType) : ?>
                <input type="hidden" name="post_type" value="post" />
            <?php endif; ?>
            <label class="screen-reader-text" for="tm-empty-search-input">
                <?php esc_html_e('جستجو در وب‌سایت', 'top-machine'); ?>
            </label>
            <input
                id="tm-empty-search-input"
                type="search"
                class="tm-blog-search-form__input"
                name="s"
                value="<?php echo esc_attr($searchQuery); ?>"
                placeholder="<?php esc_attr_e('عبارت دیگری را جستجو کنید...', 'top-machine'); ?>"
            />
            <button type="submit" class="tm-btn tm-btn--primary tm-btn--sm">
                <?php esc_html_e('جستجو', 'top-machine'); ?>
            </button>
        </form>
    <?php endif; ?>

    <div class="tm-empty-box__actions tm-blog-empty__actions">
        <?php if ($blogUrl !== '' && $context !== 'home') : ?>
            <a class="tm-btn tm-btn--secondary" href="<?php echo esc_url($blogUrl); ?>">
                <span><?php esc_html_e('مشاهده همه مقالات', 'top-machine'); ?></span>
                <?php echo tm_icon('arrow-left', 16); ?>
            </a>
        <?php else : ?>
            <a class="tm-btn tm-btn--secondary" href="<?php echo esc_url(home_url('/')); ?>">
                <span><?php esc_html_e('بازگشت به صفحه اصلی', 'top-machine'); ?></span>
            </a>
        <?php endif; ?>

        <?php if ($productsUrl !== '' && ! str_contains($productsUrl, '#')) : ?>
            <a class="tm-btn tm-btn--ghost" href="<?php echo esc_url($productsUrl); ?>">
                <?php esc_html_e('مشاهده ماشین‌آلات', 'top-machine'); ?>
            </a>
        <?php endif; ?>

        <button
            type="button"
            class="tm-btn tm-btn--outline-navy"
            data-tm-open-inquiry="consultation"
            data-tm-inquiry-subject="<?php esc_attr_e('درخواست مشاوره فنی', 'top-machine'); ?>"
        >
            <?php echo tm_icon('consult', 16); ?>
            <span><?php esc_html_e('مشاوره با کارشناسان', 'top-machine'); ?></span>
        </button>
    </div>
</div>
