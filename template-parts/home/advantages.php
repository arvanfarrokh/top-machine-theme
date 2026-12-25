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

use TopMachine\Homepage\HomepageRepository;

$data       = HomepageRepository::getAdvantagesData();
$advantages = is_array($data['items'] ?? null) ? $data['items'] : [];
if (empty($advantages)) {
    return;
}
?>
<section class="tm-section tm-section--advantages" aria-label="<?php esc_attr_e('مزایای رقابتی تاپ ماشین', 'top-machine'); ?>">
    <div class="tm-container">
        <div class="tm-advantages-grid">
            <?php foreach ($advantages as $adv) :
                if (! is_array($adv)) {
                    continue;
                }
                $title = trim((string) ($adv['title'] ?? ''));
                $desc  = trim((string) ($adv['desc'] ?? ''));
                $icon  = sanitize_key((string) ($adv['icon'] ?? 'compass')) ?: 'compass';
                if ($title === '') {
                    continue;
                }
                ?>
                <article class="tm-advantage">
                    <div class="tm-advantage__icon" aria-hidden="true">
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
