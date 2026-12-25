<?php
/**
 * Shop Archive — Native Product Category Navigation Bar.
 *
 * Displays only real, non-empty WooCommerce `product_cat` terms with active
 * archive highlighting and optional direct subcategory row when browsing a
 * parent/child category branch.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$args              = is_array($args ?? null) ? $args : [];
$topTerms          = is_array($args['top_terms'] ?? null) ? $args['top_terms'] : [];
$childTerms        = is_array($args['child_terms'] ?? null) ? $args['child_terms'] : [];
$shopUrl           = trim((string) ($args['shop_url'] ?? ''));
$isAllActive       = ! empty($args['is_all_active']);
$activeTermId      = (int) ($args['active_term_id'] ?? 0);
$activeAncestorIds = is_array($args['active_ancestor_ids'] ?? null)
    ? array_map('intval', $args['active_ancestor_ids'])
    : [];

if (empty($topTerms)) {
    return;
}
?>
<nav class="tm-shop-cats" aria-label="<?php esc_attr_e('دسته‌بندی محصولات', 'top-machine'); ?>">
    <ul class="tm-shop-cats__list">
        <?php if ($shopUrl !== '') : ?>
            <li class="tm-shop-cats__item">
                <a
                    class="tm-shop-cats__link<?php echo $isAllActive ? ' is-active' : ''; ?>"
                    href="<?php echo esc_url($shopUrl); ?>"
                    <?php echo $isAllActive ? 'aria-current="page"' : ''; ?>
                >
                    <span><?php esc_html_e('همه محصولات', 'top-machine'); ?></span>
                </a>
            </li>
        <?php endif; ?>

        <?php foreach ($topTerms as $term) : ?>
            <?php
            if (! $term instanceof \WP_Term) {
                continue;
            }
            $termLink = get_term_link($term);
            if (! is_string($termLink) || $termLink === '') {
                continue;
            }
            $termId      = (int) $term->term_id;
            $isExact     = $termId === $activeTermId;
            $isInBranch  = $isExact || in_array($termId, $activeAncestorIds, true);
            $termCount   = (int) $term->count;
            ?>
            <li class="tm-shop-cats__item">
                <a
                    class="tm-shop-cats__link<?php echo $isInBranch ? ' is-active' : ''; ?>"
                    href="<?php echo esc_url($termLink); ?>"
                    <?php echo $isExact ? 'aria-current="page"' : ''; ?>
                >
                    <span><?php echo esc_html((string) $term->name); ?></span>
                    <?php if ($termCount > 0) : ?>
                        <span class="tm-shop-cats__count tm-latin-num"><?php echo esc_html((string) $termCount); ?></span>
                    <?php endif; ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if (! empty($childTerms)) : ?>
        <ul class="tm-shop-cats__sublist" aria-label="<?php esc_attr_e('زیردسته‌های محصولات', 'top-machine'); ?>">
            <?php foreach ($childTerms as $childTerm) : ?>
                <?php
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
                <li class="tm-shop-cats__subitem">
                    <a
                        class="tm-shop-cats__sublink<?php echo $isChildPage ? ' is-active' : ''; ?>"
                        href="<?php echo esc_url($childLink); ?>"
                        <?php echo $isChildPage ? 'aria-current="page"' : ''; ?>
                    >
                        <span><?php echo esc_html((string) $childTerm->name); ?></span>
                        <?php if ($childCount > 0) : ?>
                            <span class="tm-shop-cats__count tm-latin-num"><?php echo esc_html((string) $childCount); ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</nav>
