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

$logoIds = \TopMachine\Security\SecurityGuard::sanitizeIntArray(tm_option('client_logo_ids', []));
$logos   = [];

foreach ($logoIds as $attId) {
    $src = wp_get_attachment_image_url($attId, 'tm-client-logo');
    if (is_string($src) && $src !== '') {
        $alt = trim((string) get_post_meta($attId, '_wp_attachment_image_alt', true));
        if ($alt === '') {
            $alt = trim((string) get_the_title($attId));
        }
        $logos[] = [
            'src' => $src,
            'alt' => $alt !== '' ? $alt : __('لوگوی مجموعه همکار تاپ ماشین', 'top-machine'),
        ];
    }
}

if (empty($logos)) {
    return;
}

$heading = (string) tm_option('clients_heading', 'اعتماد صنایع، سرمایه ارزشمند ماست');
?>
<section id="tm-clients" class="tm-section tm-section--clients" aria-labelledby="tm-clients-heading">
    <div class="tm-container">
        <header class="tm-section-head tm-section-head--center">
            <h2 id="tm-clients-heading" class="tm-section-title"><?php echo esc_html($heading); ?></h2>
        </header>

        <div class="tm-clients-grid" role="list">
            <?php foreach ($logos as $logo) : ?>
                <div class="tm-client-logo" role="listitem">
                    <img
                        src="<?php echo esc_url($logo['src']); ?>"
                        alt="<?php echo esc_attr($logo['alt']); ?>"
                        width="180"
                        height="84"
                        loading="lazy"
                        decoding="async"
                    />
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
