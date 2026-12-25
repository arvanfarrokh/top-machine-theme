<?php
/**
 * Homepage Section 3 — Competitive Advantages (4 compact horizontal engineering pillars).
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$advantages = tm_option('advantages', []);
if (! is_array($advantages) || empty($advantages)) {
    return;
}
?>
<section class="tm-section tm-section--advantages" aria-label="<?php esc_attr_e('مزایای رقابتی تاپ ماشین', 'top-machine'); ?>">
    <div class="tm-container">
        <div class="tm-advantages-grid">
            <?php foreach ($advantages as $adv) :
                $title = trim((string) ($adv['title'] ?? ''));
                $desc  = trim((string) ($adv['desc'] ?? ''));
                $icon  = (string) ($adv['icon'] ?? 'compass');
                if ($title === '') {
                    continue;
                }
                ?>
                <article class="tm-advantage">
                    <div class="tm-advantage__icon">
                        <?php echo tm_icon($icon, 22); ?>
                    </div>
                    <div class="tm-advantage__body">
                        <h2 class="tm-advantage__title"><?php echo esc_html($title); ?></h2>
                        <?php if ($desc !== '') : ?>
                            <p class="tm-advantage__desc"><?php echo esc_html($desc); ?></p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
