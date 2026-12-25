<?php
/**
 * Top Machine — Standalone WordPress Theme Bootstrap.
 *
 * Completely independent corporate & industrial machinery WordPress theme
 * for گروه فنی تاپ ماشین (Top Machine).
 * Zero dependency on any parent theme or external theme framework.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

define('TM_VERSION', '1.0.0');
define('TM_DIR', get_template_directory());
define('TM_URI', get_template_directory_uri());

// Load self-contained modular architecture cleanly.
$tmModules = [
    '/inc/Security/SecurityGuard.php',
    '/inc/Performance/VersionedCache.php',
    '/inc/Helpers/TemplateHelpers.php',
    '/inc/Homepage/HomepageRepository.php',
    '/inc/Homepage/HomepageMigrator.php',
    '/inc/Setup/ThemeSetup.php',
    '/inc/Setup/Assets.php',
    '/inc/Navigation/PrimaryMenuWalker.php',
    '/inc/Blog/BlogService.php',
    '/inc/WooCommerce/CatalogService.php',
    '/inc/WooCommerce/ShopArchiveService.php',
    '/inc/WooCommerce/SingleProductService.php',
    '/inc/Integrations/InquiryHandler.php',
    '/inc/Admin/HomepageMetaBox.php',
    '/inc/Admin/SettingsPage.php',
    '/inc/SEO/SeoManager.php',
];

foreach ($tmModules as $tmRelPath) {
    $tmFullPath = TM_DIR . $tmRelPath;
    if (file_exists($tmFullPath)) {
        require_once $tmFullPath;
    }
}

// Register independent theme services.
\TopMachine\Performance\VersionedCache::register();
\TopMachine\Homepage\HomepageRepository::register();
\TopMachine\Homepage\HomepageMigrator::register();
\TopMachine\Setup\ThemeSetup::register();
\TopMachine\Setup\Assets::register();
\TopMachine\Blog\BlogService::register();
\TopMachine\WooCommerce\CatalogService::register();
\TopMachine\WooCommerce\ShopArchiveService::register();
\TopMachine\WooCommerce\SingleProductService::register();
\TopMachine\Integrations\InquiryHandler::register();
\TopMachine\Admin\HomepageMetaBox::register();
\TopMachine\Admin\SettingsPage::register();
\TopMachine\SEO\SeoManager::register();
