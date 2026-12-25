<?php
/**
 * Blog — Real WordPress Post Category Navigation Bar.
 *
 * Displays only real, non-empty `category` terms (with hierarchical count
 * padding), active ancestor highlighting, and an optional subcategory row
 * when browsing a category branch.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Blog\BlogService;

$tree     = BlogService::getHierarchicalCategories();
$topTerms = $tree[0] ?? [];
if (empty($topTerms)) {
    return;
}

$blogUrl           = BlogService::getBlogIndexUrl();
$isAllActive       = is_home() && ! is_front_page();
$queried           = get_queried_object();
$activeTermId      = 0;
$activeAncestorIds = [];
$childTerms        = [];

if ($queried instanceof \WP_Term && $queried->taxonomy === 'category') {
    $activeTermId      = (int) $queried->term_id;
    $activeParentId    = (int) $queried->parent;
    $rawAncestors      = get_ancestors($activeTermId, 'category', 'taxonomy');
    $activeAncestorIds = is_array($rawAncestors) ? array_map('intval', $rawAncestors) : [];

    if (! empty($tree[$activeTermId])) {
        $childTerms = $tree[$activeTermId];
    } elseif ($activeParentId > 0 && ! empty($tree[$activeParentId])) {
        $childTerms = $tree[$activeParentId];
    }
}
?>
<nav class="tm-blog-cats" aria-label="<?php esc_attr_e('دسته‌بندی مقالات', 'top-machine'); ?>">
    <ul class="tm-blog-cats__list">
        <?php if ($blogUrl !== '') : ?>
            <li class="tm-blog-cats__item">
                <a
                    class="tm-blog-cats__link<?php echo $isAllActive ? ' is-active' : ''; ?>"
                    href="<?php echo esc_url($blogUrl); ?>"
                    <?php echo $isAllActive ? 'aria-current="page"' : ''; ?>
                >
                    <span><?php esc_html_e('همه مقالات', 'top-machine'); ?></span>
                </a>
            </li>
        <?php endif; ?>

        <?php foreach ($topTerms as $term) :
            if (! $term instanceof \WP_Term) {
                continue;
            }
            $termLink = get_term_link($term);
            if (! is_string($termLink) || $termLink === '') {
                continue;
            }
            $termId     = (int) $term->term_id;
            $isExact    = $termId === $activeTermId;
            $isInBranch = $isExact || in_array($termId, $activeAncestorIds, true);
            $termCount  = (int) $term->count;
            ?>
            <li class="tm-blog-cats__item">
                <a
                    class="tm-blog-cats__link<?php echo $isInBranch ? ' is-active' : ''; ?>"
                    href="<?php echo esc_url($termLink); ?>"
                    <?php echo $isExact ? 'aria-current="page"' : ''; ?>
                >
                    <span><?php echo esc_html((string) $term->name); ?></span>
                    <?php if ($termCount > 0) : ?>
                        <span class="tm-blog-cats__count tm-latin-num"><?php echo esc_html((string) $termCount); ?></span>
                    <?php endif; ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if (! empty($childTerms)) : ?>
        <ul class="tm-blog-cats__sublist" aria-label="<?php esc_attr_e('زیردسته‌های مقالات', 'top-machine'); ?>">
            <?php foreach ($childTerms as $childTerm) :
                if (! $childTerm instanceof \WP_Term) {
                    continue;
                }
                $childLink = get_term_link($childTerm);
                if (! is_string($childLink) || $childLink === '') {
                    continue;
                }
                $childId     = (int) $childTerm->term_id;
                $isChildPage = $childId === $activeTermId;
                $childCount  = (int) $childTerm->count;
                ?>
                <li class="tm-blog-cats__subitem">
                    <a
                        class="tm-blog-cats__sublink<?php echo $isChildPage ? ' is-active' : ''; ?>"
                        href="<?php echo esc_url($childLink); ?>"
                        <?php echo $isChildPage ? 'aria-current="page"' : ''; ?>
                    >
                        <span><?php echo esc_html((string) $childTerm->name); ?></span>
                        <?php if ($childCount > 0) : ?>
                            <span class="tm-blog-cats__count tm-latin-num"><?php echo esc_html((string) $childCount); ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</nav>
