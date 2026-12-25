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

use TopMachine\Homepage\HomepageRepository;

get_header();

$sections = HomepageRepository::getSectionsConfig();
?>

<main id="tm-main" class="tm-main" role="main">
    <?php
    foreach ($sections as $section) {
        if (empty($section['visible'])) {
            continue;
        }
        $template = (string) ($section['template'] ?? '');
        if ($template !== '') {
            get_template_part($template);
        }
    }
    ?>
</main>

<?php
get_footer();
