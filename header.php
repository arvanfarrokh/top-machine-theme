<?php
/**
 * Top Machine — Two-Level Industrial Header & Accessible Mobile Drawer.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$brandName    = (string) tm_option('brand_name', 'گروه فنی تاپ ماشین');
$brandEn      = (string) tm_option('brand_name_en', 'Top Machine');
$phone        = (string) tm_option('contact_phone', '09124197921');
$telUri       = tm_build_tel_uri($phone);
$hours        = (string) tm_option('contact_hours', 'همه‌روزه از ساعت ۸ صبح تا ۶ غروب');
$location     = (string) tm_option('contact_location_short', '');
$whatsappUrl    = trim((string) tm_option('whatsapp_url', ''));
$telegramUrl    = trim((string) tm_option('telegram_url', ''));
$instagramUrl   = trim((string) tm_option('instagram_url', ''));
$headerCtaLabel = trim((string) tm_option('header_cta_label', 'درخواست مشاوره'));
$hasPrimaryMenu = has_nav_menu('primary');
$navItems       = $hasPrimaryMenu ? [] : \TopMachine\Navigation\tm_get_default_nav_items();
?>
<!doctype html>
<html <?php language_attributes(); ?><?php echo is_rtl() ? '' : ' dir="rtl"'; ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="tm-skip-link screen-reader-text" href="#tm-main">
    <?php esc_html_e('رفتن به محتوای اصلی', 'top-machine'); ?>
</a>

<div class="tm-site">
    <header class="tm-header" data-tm-header>
        <!-- Level 1: Top Industrial Information Bar -->
        <div class="tm-topbar">
            <div class="tm-container tm-topbar__inner">
                <div class="tm-topbar__meta">
                    <?php if ($phone !== '') : ?>
                        <a class="tm-topbar__item tm-topbar__phone" href="<?php echo esc_url($telUri); ?>">
                            <?php echo tm_icon('phone', 15); ?>
                            <span dir="ltr" class="tm-latin-num"><?php echo esc_html($phone); ?></span>
                        </a>
                    <?php endif; ?>

                    <?php if ($hours !== '') : ?>
                        <span class="tm-topbar__sep" aria-hidden="true">/</span>
                        <span class="tm-topbar__item tm-topbar__hours">
                            <?php echo tm_icon('clock', 15); ?>
                            <span><?php echo esc_html($hours); ?></span>
                        </span>
                    <?php endif; ?>

                    <?php if ($location !== '') : ?>
                        <span class="tm-topbar__sep tm-hide-tablet" aria-hidden="true">/</span>
                        <span class="tm-topbar__item tm-hide-tablet">
                            <?php echo tm_icon('pin', 15); ?>
                            <span><?php echo esc_html($location); ?></span>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($whatsappUrl !== '' || $telegramUrl !== '' || $instagramUrl !== '') : ?>
                    <div class="tm-topbar__socials" aria-label="<?php esc_attr_e('شبکه‌های اجتماعی', 'top-machine'); ?>">
                        <?php if ($whatsappUrl !== '') : ?>
                            <a class="tm-topbar__social" href="<?php echo esc_url($whatsappUrl); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e('واتساپ تاپ ماشین', 'top-machine'); ?>">
                                <?php echo tm_icon('whatsapp', 15); ?>
                            </a>
                        <?php endif; ?>
                        <?php if ($telegramUrl !== '') : ?>
                            <a class="tm-topbar__social" href="<?php echo esc_url($telegramUrl); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e('تلگرام تاپ ماشین', 'top-machine'); ?>">
                                <?php echo tm_icon('telegram', 15); ?>
                            </a>
                        <?php endif; ?>
                        <?php if ($instagramUrl !== '') : ?>
                            <a class="tm-topbar__social" href="<?php echo esc_url($instagramUrl); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e('اینستاگرام تاپ ماشین', 'top-machine'); ?>">
                                <?php echo tm_icon('instagram', 15); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Level 2: Main Sticky Navigation Bar -->
        <div class="tm-navbar">
            <div class="tm-container tm-navbar__inner">
                <!-- Right Zone: Brand Logo / Clean Text Wordmark -->
                <div class="tm-brand">
                    <?php if (has_custom_logo()) : ?>
                        <?php the_custom_logo(); ?>
                    <?php else : ?>
                        <a class="tm-brand__link" href="<?php echo esc_url(home_url('/')); ?>" rel="home">
                            <span class="tm-brand__mark" aria-hidden="true">TM</span>
                            <span class="tm-brand__text">
                                <span class="tm-brand__title"><?php echo esc_html($brandName); ?></span>
                                <span class="tm-brand__en" dir="ltr"><?php echo esc_html($brandEn); ?></span>
                            </span>
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Center Zone: Primary Desktop Navigation -->
                <nav class="tm-nav" aria-label="<?php esc_attr_e('منوی اصلی', 'top-machine'); ?>">
                    <?php
                    if ($hasPrimaryMenu) {
                        wp_nav_menu([
                            'theme_location' => 'primary',
                            'container'      => false,
                            'menu_class'     => 'tm-nav__list',
                            'depth'          => 2,
                            'walker'         => new \TopMachine\Navigation\PrimaryMenuWalker(),
                        ]);
                    } else {
                        ?>
                        <ul class="tm-nav__list">
                            <?php foreach ($navItems as $item) :
                                $hasChildren = ! empty($item['children']);
                                $isCurrent   = ! empty($item['current']);
                                ?>
                                <li class="tm-nav__item <?php echo $hasChildren ? 'tm-nav__item--has-dropdown' : ''; ?> <?php echo $isCurrent ? 'is-current' : ''; ?>"<?php echo $hasChildren ? ' data-tm-dropdown' : ''; ?>>
                                    <a
                                        class="tm-nav__link"
                                        href="<?php echo esc_url((string) $item['url']); ?>"
                                        <?php echo $hasChildren ? 'aria-haspopup="true" aria-expanded="false" data-tm-dropdown-trigger' : ''; ?>
                                        <?php echo $isCurrent ? 'aria-current="page"' : ''; ?>
                                    >
                                        <span><?php echo esc_html((string) $item['label']); ?></span>
                                        <?php if ($hasChildren) : ?>
                                            <?php echo tm_icon('chevron-down', 15); ?>
                                        <?php endif; ?>
                                    </a>
                                    <?php if ($hasChildren) : ?>
                                        <ul class="tm-nav__dropdown" role="menu">
                                            <?php foreach ($item['children'] as $child) : ?>
                                                <li class="tm-nav__subitem" role="none">
                                                    <a class="tm-nav__sublink" role="menuitem" href="<?php echo esc_url((string) $child['url']); ?>">
                                                        <?php echo esc_html((string) $child['label']); ?>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php
                    }
                    ?>
                </nav>

                <!-- Left Zone: Primary CTA + Mobile Trigger -->
                <div class="tm-navbar__actions">
                    <?php if ($headerCtaLabel !== '') : ?>
                        <button
                            type="button"
                            class="tm-btn tm-btn--primary tm-navbar__cta"
                            data-tm-open-inquiry="consultation"
                            data-tm-inquiry-subject=""
                        >
                            <?php echo esc_html($headerCtaLabel); ?>
                        </button>
                    <?php endif; ?>

                    <button
                        type="button"
                        class="tm-menu-toggle"
                        aria-label="<?php esc_attr_e('باز کردن منوی موبایل', 'top-machine'); ?>"
                        aria-expanded="false"
                        aria-controls="tm-mobile-drawer"
                        data-tm-mobile-open
                    >
                        <?php echo tm_icon('menu', 22); ?>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Accessible RTL Mobile Navigation Drawer -->
    <div id="tm-mobile-drawer" class="tm-drawer" hidden data-tm-mobile-drawer>
        <div class="tm-drawer__backdrop" data-tm-mobile-close></div>
        <div class="tm-drawer__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('ناوبری موبایل', 'top-machine'); ?>">
            <div class="tm-drawer__head">
                <span class="tm-drawer__brand"><?php echo esc_html($brandName); ?></span>
                <button type="button" class="tm-icon-btn" aria-label="<?php esc_attr_e('بستن منو', 'top-machine'); ?>" data-tm-mobile-close>
                    <?php echo tm_icon('close', 20); ?>
                </button>
            </div>

            <nav class="tm-drawer__nav" aria-label="<?php esc_attr_e('منوی موبایل', 'top-machine'); ?>">
                <?php
                if ($hasPrimaryMenu) {
                    wp_nav_menu([
                        'theme_location' => 'primary',
                        'container'      => false,
                        'menu_class'     => 'tm-drawer__list',
                        'depth'          => 2,
                        'walker'         => new \TopMachine\Navigation\MobileMenuWalker(),
                    ]);
                } else {
                    ?>
                    <ul class="tm-drawer__list">
                        <?php foreach ($navItems as $idx => $item) :
                            $hasChildren = ! empty($item['children']);
                            $itemLabel   = (string) $item['label'];
                            ?>
                            <li class="tm-drawer__item">
                                <?php if ($hasChildren) : ?>
                                    <div class="tm-drawer__row">
                                        <a class="tm-drawer__link" href="<?php echo esc_url((string) $item['url']); ?>" data-tm-mobile-close>
                                            <?php echo esc_html($itemLabel); ?>
                                        </a>
                                        <button
                                            type="button"
                                            class="tm-drawer__expand"
                                            aria-label="<?php echo esc_attr(sprintf(__('باز یا بسته کردن زیرمنوی %s', 'top-machine'), $itemLabel)); ?>"
                                            aria-expanded="false"
                                            aria-controls="tm-mob-sub-<?php echo esc_attr((string) $idx); ?>"
                                            data-tm-mobile-accordion
                                        >
                                            <?php echo tm_icon('chevron-down', 18); ?>
                                        </button>
                                    </div>
                                    <ul id="tm-mob-sub-<?php echo esc_attr((string) $idx); ?>" class="tm-drawer__sublist" hidden>
                                        <?php foreach ($item['children'] as $child) : ?>
                                            <li>
                                                <a class="tm-drawer__sublink" href="<?php echo esc_url((string) $child['url']); ?>" data-tm-mobile-close>
                                                    <?php echo esc_html((string) $child['label']); ?>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else : ?>
                                    <a class="tm-drawer__link" href="<?php echo esc_url((string) $item['url']); ?>" data-tm-mobile-close>
                                        <?php echo esc_html($itemLabel); ?>
                                    </a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php
                }
                ?>
            </nav>

            <div class="tm-drawer__footer">
                <button
                    type="button"
                    class="tm-btn tm-btn--primary tm-btn--full"
                    data-tm-open-inquiry="consultation"
                    data-tm-inquiry-subject=""
                    data-tm-mobile-close
                >
                    <?php esc_html_e('درخواست مشاوره تخصصی', 'top-machine'); ?>
                </button>
                <a class="tm-btn tm-btn--outline-navy tm-btn--full" href="<?php echo esc_url($telUri); ?>">
                    <?php echo tm_icon('phone', 17); ?>
                    <span dir="ltr" class="tm-latin-num"><?php echo esc_html($phone); ?></span>
                </a>
                <?php if ($whatsappUrl !== '') : ?>
                    <a class="tm-btn tm-btn--secondary tm-btn--full" href="<?php echo esc_url($whatsappUrl); ?>" target="_blank" rel="noopener noreferrer">
                        <?php echo tm_icon('whatsapp', 17); ?>
                        <span><?php esc_html_e('ارتباط در واتساپ', 'top-machine'); ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
