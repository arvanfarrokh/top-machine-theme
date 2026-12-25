<?php
/**
 * Top Machine — Complete Industrial Machinery Corporate Homepage Template.
 *
 * Renders the full art-directed homepage from Hero through Final CTA using
 * modular template parts backed by native WordPress settings, standard Posts,
 * and optional native WooCommerce catalog APIs.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

get_header();
?>

<main id="tm-main" class="tm-main" role="main">
    <?php
    get_template_part('template-parts/home/hero');
    get_template_part('template-parts/home/advantages');
    get_template_part('template-parts/home/categories');
    get_template_part('template-parts/home/featured-products');
    get_template_part('template-parts/home/engineering');
    get_template_part('template-parts/home/process');
    get_template_part('template-parts/home/about');
    get_template_part('template-parts/home/clients');
    get_template_part('template-parts/home/articles');
    get_template_part('template-parts/home/final-cta');
    ?>
</main>

<?php
get_footer();
