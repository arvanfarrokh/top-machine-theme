<?php
/**
 * Homepage Section 9 — Clients & Social Proof.
 *
 * Authenticity Guard: Renders ONLY when verified client/partner logo Media IDs
 * have been uploaded by the site owner in Theme Settings. Hidden cleanly by default
 * so fabricated customer names or logos are never displayed.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

use TopMachine\Homepage\HomepageRepository;

$clients = HomepageRepository::getClientsData();
$rawItems = is_array($clients['items'] ?? null) ? $clients['items'] : [];
$logos    = [];

foreach ($rawItems as $item) {
    if (! is_array($item)) {
        continue;
    }
    $attId = absint($item['image_id'] ?? 0);
    if ($attId <= 0) {
        continue;
    }

    $name = trim((string) ($item['name'] ?? ''));
    $alt  = $name;
    if ($alt === '') {
        $alt = trim((string) get_post_meta($attId, '_wp_attachment_image_alt', true));
    }
    if ($alt === '') {
        $alt = trim((string) get_the_title($attId));
    }
    if ($alt === '') {
        $alt = __('لوگوی مجموعه همکار تاپ ماشین', 'top-machine');
    }

    $imgHtml = wp_get_attachment_image($attId, 'tm-client-logo', false, [
        'alt'      => $alt,
        'loading'  => 'lazy',
        'decoding' => 'async',
    ]);

    if (is_string($imgHtml) && $imgHtml !== '') {
        $logos[] = [
            'html' => $imgHtml,
            'name' => $name,
        ];
    }
}

if (empty($logos)) {
    return;
}

$heading     = trim((string) ($clients['heading'] ?? 'اعتماد صنایع، سرمایه ارزشمند ماست'));
$description = trim((string) ($clients['description'] ?? ''));
?>
<section id="tm-clients" class="tm-section tm-section--clients" aria-labelledby="tm-clients-heading">
    <div class="tm-container">
        <header class="tm-section-head tm-section-head--center">
            <h2 id="tm-clients-heading" class="tm-section-title"><?php echo esc_html($heading); ?></h2>
            <?php if ($description !== '') : ?>
                <p class="tm-section-subtitle"><?php echo esc_html($description); ?></p>
            <?php endif; ?>
        </header>

        <div class="tm-clients-grid" role="list">
            <?php foreach ($logos as $logo) : ?>
                <div class="tm-client-logo" role="listitem">
                    <?php echo $logo['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
