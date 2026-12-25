<?php
/**
 * Shop Archive — Contextual Empty Catalog / No-Results State.
 *
 * Replaces WooCommerce's default unstyled empty notice with a structured
 * industrial empty state tailored for product search, empty category/tag
 * archives, or an empty main catalog, offering direct navigation and
 * consultation pathways.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$args       = is_array($args ?? null) ? $args : [];
$isSearch   = ! empty($args['is_search']);
$searchTerm = trim((string) ($args['search_term'] ?? ''));
$isTaxonomy = ! empty($args['is_taxonomy']);
$termName   = trim((string) ($args['term_name'] ?? ''));
$shopUrl    = trim((string) ($args['shop_url'] ?? ''));
$phone      = trim((string) tm_option('contact_phone', '09124197921'));

if ($isSearch && $searchTerm !== '') {
    $heading = sprintf(
        /* translators: %s: Search query string */
        __('محصولی مطابق با «%s» یافت نشد', 'top-machine'),
        $searchTerm
    );
    $message = __('می‌توانید کلیدواژه دیگری جستجو کنید، فهرست کامل ماشین‌آلات را بررسی نمایید یا برای سفارش دستگاه اختصاصی با مهندسان ما در ارتباط باشید.', 'top-machine');
    $subject = sprintf(
        /* translators: %s: Search query string */
        __('استعلام دستگاه — %s', 'top-machine'),
        $searchTerm
    );
} elseif ($isTaxonomy && $termName !== '') {
    $heading = sprintf(
        /* translators: %s: Product category or tag name */
        __('در حال حاضر محصولی در «%s» ثبت نشده است', 'top-machine'),
        $termName
    );
    $message = __('ممکن است دستگاه مورد نظر شما به صورت سفارشی طراحی و تولید شود. برای بررسی نیاز خط تولید با واحد فنی تاپ ماشین تماس بگیرید.', 'top-machine');
    $subject = sprintf(
        /* translators: %s: Product category or tag name */
        __('مشاوره و استعلام — %s', 'top-machine'),
        $termName
    );
} else {
    $heading = __('هنوز محصولی در فروشگاه منتشر نشده است', 'top-machine');
    $message = __('گروه فنی تاپ ماشین آماده طراحی و ساخت ماشین‌آلات بسته‌بندی متناسب با نیاز خط تولید شما است. برای مشاوره و استعلام با ما در ارتباط باشید.', 'top-machine');
    $subject = __('درخواست مشاوره و کاتالوگ ماشین‌آلات', 'top-machine');
}
?>
<div class="tm-empty-box tm-shop-empty" role="status">
    <div class="tm-shop-empty__icon" aria-hidden="true">
        <?php echo tm_icon('gear', 32); ?>
    </div>

    <h2 class="tm-shop-empty__title"><?php echo esc_html($heading); ?></h2>
    <p class="tm-shop-empty__desc"><?php echo esc_html($message); ?></p>

    <div class="tm-empty-box__actions tm-shop-empty__actions">
        <?php if (($isSearch || $isTaxonomy) && $shopUrl !== '') : ?>
            <a class="tm-btn tm-btn--secondary" href="<?php echo esc_url($shopUrl); ?>">
                <span><?php esc_html_e('مشاهده همه محصولات', 'top-machine'); ?></span>
                <?php echo tm_icon('arrow-left', 16); ?>
            </a>
        <?php endif; ?>

        <button
            type="button"
            class="tm-btn tm-btn--primary"
            data-tm-open-inquiry="consultation"
            data-tm-inquiry-subject="<?php echo esc_attr($subject); ?>"
        >
            <?php echo tm_icon('consult', 17); ?>
            <span><?php esc_html_e('درخواست مشاوره تخصصی', 'top-machine'); ?></span>
        </button>

        <?php if ($phone !== '') : ?>
            <a class="tm-btn tm-btn--ghost" href="<?php echo esc_url(tm_build_tel_uri($phone)); ?>">
                <?php echo tm_icon('phone', 16); ?>
                <span class="tm-latin-num" dir="ltr"><?php echo esc_html($phone); ?></span>
            </a>
        <?php endif; ?>
    </div>
</div>
