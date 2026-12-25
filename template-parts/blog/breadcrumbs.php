<?php
/**
 * Blog — Semantic RTL Breadcrumb Navigation.
 *
 * Uses Top Machine's `.tm-breadcrumb` grammar with zero inline microdata
 * (JSON-LD BreadcrumbList is owned by active SEO plugin or SeoManager).
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Blog\BlogService;
use TopMachine\SEO\SeoManager;

if (class_exists(SeoManager::class) && SeoManager::renderPluginBreadcrumbs()) {
    return;
}

$args   = is_array($args ?? null) ? $args : [];
$crumbs = is_array($args['crumbs'] ?? null) ? $args['crumbs'] : BlogService::getBreadcrumbs();

if (count($crumbs) < 2) {
    return;
}
$lastIndex = count($crumbs) - 1;
?>
<nav class="tm-breadcrumb" aria-label="<?php esc_attr_e('مسیر صفحه', 'top-machine'); ?>">
    <ol class="tm-breadcrumb__list">
        <?php foreach ($crumbs as $index => $crumb) :
            $label = trim((string) ($crumb['label'] ?? ''));
            $url   = trim((string) ($crumb['url'] ?? ''));
            if ($label === '') {
                continue;
            }
            $isLast = $index === $lastIndex;
            ?>
            <li class="tm-breadcrumb__item"<?php echo $isLast ? ' aria-current="page"' : ''; ?>>
                <?php if (! $isLast && $url !== '') : ?>
                    <a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
                <?php else : ?>
                    <span><?php echo esc_html($label); ?></span>
                <?php endif; ?>
            </li>
            <?php if (! $isLast) : ?>
                <li class="tm-breadcrumb__sep" aria-hidden="true">‹</li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
