<?php
/**
 * Homepage Section 4 — Product Categories (Asymmetric 5-card industrial showcase).
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\WooCommerce\CatalogService;

$heading    = (string) tm_option('categories_heading', 'راهکارهای صنعتی تاپ ماشین');
$subtitle   = (string) tm_option('categories_subtitle', 'تجهیزات تخصصی برای بهینه‌سازی فرآیندهای بسته‌بندی و خطوط تولید');
$categories = CatalogService::getCategoryCards();

if (empty($categories)) {
    return;
}
?>
<section id="tm-categories" class="tm-section tm-section--categories" aria-labelledby="tm-categories-heading">
    <div class="tm-container">
        <header class="tm-section-head">
            <div class="tm-section-head__text">
                <h2 id="tm-categories-heading" class="tm-section-title"><?php echo esc_html($heading); ?></h2>
                <?php if ($subtitle !== '') : ?>
                    <p class="tm-section-subtitle"><?php echo esc_html($subtitle); ?></p>
                <?php endif; ?>
            </div>
            <a class="tm-link-more" href="<?php echo esc_url(tm_get_products_url()); ?>">
                <span><?php esc_html_e('مشاهده همه دسته‌بندی‌ها', 'top-machine'); ?></span>
                <?php echo tm_icon('arrow-left', 16); ?>
            </a>
        </header>

        <div class="tm-categories-bento">
            <?php foreach ($categories as $idx => $cat) :
                $isWide = ($idx === 0 || $idx === 4);
                ?>
                <article class="tm-cat-card <?php echo $isWide ? 'tm-cat-card--wide' : ''; ?>">
                    <a class="tm-cat-card__media" href="<?php echo esc_url((string) $cat['url']); ?>">
                        <?php if (! empty($cat['image_url'])) : ?>
                            <img
                                src="<?php echo esc_url((string) $cat['image_url']); ?>"
                                alt="<?php echo esc_attr((string) $cat['image_alt']); ?>"
                                width="640"
                                height="480"
                                loading="lazy"
                                decoding="async"
                            />
                        <?php endif; ?>
                    </a>

                    <div class="tm-cat-card__body">
                        <h3 class="tm-cat-card__title">
                            <a href="<?php echo esc_url((string) $cat['url']); ?>">
                                <?php echo esc_html((string) $cat['title']); ?>
                            </a>
                        </h3>
                        <?php if (! empty($cat['description'])) : ?>
                            <p class="tm-cat-card__desc"><?php echo esc_html((string) $cat['description']); ?></p>
                        <?php endif; ?>
                        <a class="tm-cat-card__link" href="<?php echo esc_url((string) $cat['url']); ?>">
                            <span><?php esc_html_e('مشاهده محصولات', 'top-machine'); ?></span>
                            <?php echo tm_icon('arrow-left', 16); ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
