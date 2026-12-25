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

use TopMachine\Homepage\HomepageRepository;

$proc        = HomepageRepository::getProcessData();
$kicker      = trim((string) ($proc['kicker'] ?? ''));
$heading     = trim((string) ($proc['heading'] ?? 'از نیاز شما تا راهکار نهایی'));
$description = trim((string) ($proc['description'] ?? ''));
$rawSteps    = is_array($proc['steps'] ?? null) ? $proc['steps'] : [];

$steps = [];
foreach ($rawSteps as $step) {
    if (! is_array($step)) {
        continue;
    }
    $title = trim((string) ($step['title'] ?? ''));
    if ($title === '') {
        continue;
    }
    $steps[] = [
        'title' => $title,
        'desc'  => trim((string) ($step['desc'] ?? '')),
        'icon'  => sanitize_key((string) ($step['icon'] ?? 'consult')) ?: 'consult',
    ];
}

if (empty($steps)) {
    return;
}

$listClasses = 'tm-process-steps';
if (count($steps) > 4) {
    $listClasses .= ' tm-process-steps--multi';
}
?>
<section id="tm-process" class="tm-section tm-section--process" aria-labelledby="tm-process-heading">
    <div class="tm-container">
        <header class="tm-section-head tm-section-head--center">
            <?php if ($kicker !== '') : ?>
                <p class="tm-kicker"><?php echo esc_html($kicker); ?></p>
            <?php endif; ?>
            <h2 id="tm-process-heading" class="tm-section-title"><?php echo esc_html($heading); ?></h2>
            <?php if ($description !== '') : ?>
                <p class="tm-section-subtitle"><?php echo esc_html($description); ?></p>
            <?php endif; ?>
        </header>

        <ol class="<?php echo esc_attr($listClasses); ?>">
            <?php foreach ($steps as $idx => $step) :
                $num = tm_format_persian_step_number(((int) $idx) + 1);
                ?>
                <li class="tm-process-step">
                    <div class="tm-process-step__head">
                        <span class="tm-process-step__num"><?php echo esc_html($num); ?></span>
                        <span class="tm-process-step__icon" aria-hidden="true"><?php echo tm_icon($step['icon'], 20); ?></span>
                    </div>
                    <h3 class="tm-process-step__title"><?php echo esc_html($step['title']); ?></h3>
                    <?php if ($step['desc'] !== '') : ?>
                        <p class="tm-process-step__desc"><?php echo esc_html($step['desc']); ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
