<?php
/**
 * Homepage Section 7 — Cooperation Process (4-stage horizontal diagram -> vertical mobile timeline).
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$heading = (string) tm_option('process_heading', 'از نیاز شما تا راهکار نهایی');
$steps   = tm_option('process_steps', []);

if (! is_array($steps) || empty($steps)) {
    return;
}
?>
<section id="tm-process" class="tm-section tm-section--process" aria-labelledby="tm-process-heading">
    <div class="tm-container">
        <header class="tm-section-head tm-section-head--center">
            <p class="tm-kicker"><?php esc_html_e('فرآیند همکاری فنی', 'top-machine'); ?></p>
            <h2 id="tm-process-heading" class="tm-section-title"><?php echo esc_html($heading); ?></h2>
        </header>

        <ol class="tm-process-steps">
            <?php foreach ($steps as $idx => $step) :
                $num   = trim((string) ($step['number'] ?? sprintf('۰%d', ((int) $idx) + 1)));
                $title = trim((string) ($step['title'] ?? ''));
                $desc  = trim((string) ($step['desc'] ?? ''));
                $icon  = (string) ($step['icon'] ?? 'consult');
                if ($title === '') {
                    continue;
                }
                ?>
                <li class="tm-process-step">
                    <div class="tm-process-step__head">
                        <span class="tm-process-step__num"><?php echo esc_html($num); ?></span>
                        <span class="tm-process-step__icon"><?php echo tm_icon($icon, 20); ?></span>
                    </div>
                    <h3 class="tm-process-step__title"><?php echo esc_html($title); ?></h3>
                    <?php if ($desc !== '') : ?>
                        <p class="tm-process-step__desc"><?php echo esc_html($desc); ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
