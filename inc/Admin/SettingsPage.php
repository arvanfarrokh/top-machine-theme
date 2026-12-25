<?php
/**
 * Top Machine — Dedicated WordPress Administration Panel («تنظیمات تاپ ماشین»).
 *
 * Self-contained settings panel under Appearance using native WordPress Media Library,
 * `admin_post` handler, `check_admin_referer`, and strict `manage_options` capability check.
 * Allows editing every homepage section without modifying PHP files.
 *
 * @package TopMachine\Admin
 */

declare(strict_types=1);

namespace TopMachine\Admin;

use TopMachine\Security\SecurityGuard;

if (! defined('ABSPATH')) {
    exit;
}

final class SettingsPage
{
    private const PAGE_SLUG    = 'top-machine-settings';
    private const NONCE_ACTION = 'tm_save_theme_settings';
    private const NONCE_FIELD  = 'tm_settings_nonce';

    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'registerMenu']);
        add_action('admin_post_tm_save_settings', [self::class, 'handleSave']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueueAdminAssets']);
    }

    public static function registerMenu(): void
    {
        add_theme_page(
            __('تنظیمات تاپ ماشین', 'top-machine'),
            __('تنظیمات تاپ ماشین', 'top-machine'),
            'manage_options',
            self::PAGE_SLUG,
            [self::class, 'renderPage']
        );
    }

    public static function enqueueAdminAssets(string $hook): void
    {
        if ($hook !== 'appearance_page_' . self::PAGE_SLUG) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_script(
            'tm-admin-media',
            TM_URI . '/assets/js/admin-media.js',
            [],
            TM_VERSION,
            true
        );
    }

    public static function renderPage(): void
    {
        SecurityGuard::verifyAdminCapability('manage_options');

        $opts       = tm_get_options();
        $saved      = isset($_GET['tm_saved']) && $_GET['tm_saved'] === '1';
        $trustItems = is_array($opts['trust_items'] ?? null) ? $opts['trust_items'] : [];
        $advantages = is_array($opts['advantages'] ?? null) ? $opts['advantages'] : [];
        $categories = is_array($opts['categories'] ?? null) ? $opts['categories'] : [];
        $steps      = is_array($opts['process_steps'] ?? null) ? $opts['process_steps'] : [];
        $engPoints  = is_array($opts['engineering_points'] ?? null) ? $opts['engineering_points'] : [];
        $clientIds  = is_array($opts['client_logo_ids'] ?? null) ? $opts['client_logo_ids'] : [];
        $featIds    = is_array($opts['featured_product_ids'] ?? null) ? $opts['featured_product_ids'] : [];
        ?>
        <div class="wrap tm-admin-wrap" dir="rtl">
            <h1><?php esc_html_e('تنظیمات صفحه اصلی و هویت برند تاپ ماشین', 'top-machine'); ?></h1>
            <p class="description">
                <?php esc_html_e('تمامی بخش‌های صفحه اصلی، اطلاعات تماس، شبکه‌های اجتماعی، تصاویر، دسته‌بندی‌ها، محصولات منتخب و فوتر از این بخش قابل ویرایش هستند. برای تنظیم لوگوی رسمی برند از «نمایش ← سفارشی‌سازی ← هویت سایت» استفاده کنید.', 'top-machine'); ?>
            </p>

            <?php if ($saved) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('تنظیمات تاپ ماشین با موفقیت ذخیره شد.', 'top-machine'); ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="tm-admin-form">
                <input type="hidden" name="action" value="tm_save_settings" />
                <?php wp_nonce_field(self::NONCE_ACTION, self::NONCE_FIELD); ?>

                <!-- 1. Brand, Contact & Social -->
                <div class="postbox tm-admin-card">
                    <h2><?php esc_html_e('۱. هویت برند، اطلاعات تماس و شبکه‌های اجتماعی', 'top-machine'); ?></h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th><label for="tm_brand_name"><?php esc_html_e('نام برند (فارسی)', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_brand_name" name="tm[brand_name]" value="<?php echo esc_attr((string) $opts['brand_name']); ?>" class="regular-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_brand_name_en"><?php esc_html_e('نام برند (انگلیسی)', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_brand_name_en" name="tm[brand_name_en]" value="<?php echo esc_attr((string) $opts['brand_name_en']); ?>" class="regular-text" dir="ltr" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_brand_slogan"><?php esc_html_e('شعار برند', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_brand_slogan" name="tm[brand_slogan]" value="<?php echo esc_attr((string) $opts['brand_slogan']); ?>" class="regular-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_contact_phone"><?php esc_html_e('شماره تماس مدیریت / مشاوره', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_contact_phone" name="tm[contact_phone]" value="<?php echo esc_attr((string) $opts['contact_phone']); ?>" class="regular-text" dir="ltr" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_contact_email"><?php esc_html_e('ایمیل رسمی', 'top-machine'); ?></label></th>
                            <td><input type="email" id="tm_contact_email" name="tm[contact_email]" value="<?php echo esc_attr((string) $opts['contact_email']); ?>" class="regular-text" dir="ltr" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_contact_hours"><?php esc_html_e('ساعات پاسخگویی', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_contact_hours" name="tm[contact_hours]" value="<?php echo esc_attr((string) $opts['contact_hours']); ?>" class="large-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_contact_location_short"><?php esc_html_e('موقعیت کوتاه (نوار بالای هدر)', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_contact_location_short" name="tm[contact_location_short]" value="<?php echo esc_attr((string) $opts['contact_location_short']); ?>" class="regular-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_contact_address"><?php esc_html_e('نشانی کامل (فوتر)', 'top-machine'); ?></label></th>
                            <td><textarea id="tm_contact_address" name="tm[contact_address]" rows="2" class="large-text"><?php echo esc_textarea((string) $opts['contact_address']); ?></textarea></td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e('لینک شبکه‌های اجتماعی (فقط در صورت تکمیل نمایش داده می‌شوند)', 'top-machine'); ?></th>
                            <td>
                                <p><input type="url" name="tm[whatsapp_url]" value="<?php echo esc_url((string) $opts['whatsapp_url']); ?>" class="large-text" dir="ltr" placeholder="https://wa.me/989124197921" /></p>
                                <p><input type="url" name="tm[telegram_url]" value="<?php echo esc_url((string) $opts['telegram_url']); ?>" class="large-text" dir="ltr" placeholder="https://t.me/..." /></p>
                                <p><input type="url" name="tm[instagram_url]" value="<?php echo esc_url((string) $opts['instagram_url']); ?>" class="large-text" dir="ltr" placeholder="https://instagram.com/..." /></p>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- 2. Navigation Destinations -->
                <div class="postbox tm-admin-card">
                    <h2><?php esc_html_e('۲. مسیر لینک‌های ناوبری (برای اتصال به برگه‌های آینده)', 'top-machine'); ?></h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th><label for="tm_nav_products_url"><?php esc_html_e('لینک صفحه محصولات', 'top-machine'); ?></label></th>
                            <td>
                                <input type="text" id="tm_nav_products_url" name="tm[nav_products_url]" value="<?php echo esc_attr((string) $opts['nav_products_url']); ?>" class="large-text" dir="ltr" placeholder="خالی = صفحه فروشگاه ووکامرس یا بخش محصولات صفحه اصلی" />
                            </td>
                        </tr>
                        <tr>
                            <th><label for="tm_nav_services_url"><?php esc_html_e('لینک خدمات', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_nav_services_url" name="tm[nav_services_url]" value="<?php echo esc_attr((string) $opts['nav_services_url']); ?>" class="regular-text" dir="ltr" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_nav_projects_url"><?php esc_html_e('لینک پروژه‌ها', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_nav_projects_url" name="tm[nav_projects_url]" value="<?php echo esc_attr((string) $opts['nav_projects_url']); ?>" class="regular-text" dir="ltr" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_nav_about_url"><?php esc_html_e('لینک درباره ما', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_nav_about_url" name="tm[nav_about_url]" value="<?php echo esc_attr((string) $opts['nav_about_url']); ?>" class="regular-text" dir="ltr" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_nav_contact_url"><?php esc_html_e('لینک تماس با ما', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_nav_contact_url" name="tm[nav_contact_url]" value="<?php echo esc_attr((string) $opts['nav_contact_url']); ?>" class="regular-text" dir="ltr" /></td>
                        </tr>
                    </table>
                </div>

                <!-- 3. Hero & Trust Strip -->
                <div class="postbox tm-admin-card">
                    <h2><?php esc_html_e('۳. بخش هیرو و نوار شاخص‌های اعتماد', 'top-machine'); ?></h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th><label for="tm_hero_kicker"><?php esc_html_e('برچسب معرفی بالای تیتر', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_hero_kicker" name="tm[hero_kicker]" value="<?php echo esc_attr((string) $opts['hero_kicker']); ?>" class="large-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_hero_title"><?php esc_html_e('تیتر اصلی (H1)', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_hero_title" name="tm[hero_title]" value="<?php echo esc_attr((string) $opts['hero_title']); ?>" class="large-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_hero_description"><?php esc_html_e('توضیحات هیرو', 'top-machine'); ?></label></th>
                            <td><textarea id="tm_hero_description" name="tm[hero_description]" rows="3" class="large-text"><?php echo esc_textarea((string) $opts['hero_description']); ?></textarea></td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e('دکمه‌های اقدام هیرو', 'top-machine'); ?></th>
                            <td>
                                <p>
                                    <input type="text" name="tm[hero_primary_cta]" value="<?php echo esc_attr((string) $opts['hero_primary_cta']); ?>" placeholder="دکمه اول" class="regular-text" />
                                    <input type="text" name="tm[hero_primary_url]" value="<?php echo esc_attr((string) $opts['hero_primary_url']); ?>" placeholder="#tm-featured-products" class="regular-text" dir="ltr" />
                                </p>
                                <p>
                                    <input type="text" name="tm[hero_secondary_cta]" value="<?php echo esc_attr((string) $opts['hero_secondary_cta']); ?>" placeholder="دکمه دوم" class="regular-text" />
                                    <input type="text" name="tm[hero_secondary_url]" value="<?php echo esc_attr((string) $opts['hero_secondary_url']); ?>" placeholder="#tm-inquiry" class="regular-text" dir="ltr" />
                                </p>
                            </td>
                        </tr>
                        <?php self::renderMediaControl('tm[hero_image_id]', __('تصویر اصلی هیرو (دستگاه چسب‌زن کارتن)', 'top-machine'), (int) $opts['hero_image_id']); ?>
                        <tr>
                            <th><?php esc_html_e('شاخص‌های اعتماد زیر هیرو (۴ مورد)', 'top-machine'); ?></th>
                            <td>
                                <?php for ($i = 0; $i < 4; $i++) :
                                    $item = $trustItems[$i] ?? ['label' => '', 'value' => ''];
                                    ?>
                                    <p>
                                        <input type="text" name="tm[trust_items][<?php echo esc_attr((string) $i); ?>][label]" value="<?php echo esc_attr((string) ($item['label'] ?? '')); ?>" placeholder="عنوان کوتاه" class="regular-text" />
                                        <input type="text" name="tm[trust_items][<?php echo esc_attr((string) $i); ?>][value]" value="<?php echo esc_attr((string) ($item['value'] ?? '')); ?>" placeholder="متن شاخص" class="regular-text" />
                                    </p>
                                <?php endfor; ?>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- 4. Competitive Advantages -->
                <div class="postbox tm-admin-card">
                    <h2><?php esc_html_e('۴. مزایای رقابتی (۴ مورد)', 'top-machine'); ?></h2>
                    <table class="form-table" role="presentation">
                        <?php for ($i = 0; $i < 4; $i++) :
                            $adv = $advantages[$i] ?? ['icon' => 'compass', 'title' => '', 'desc' => ''];
                            ?>
                            <tr>
                                <th><?php echo esc_html(sprintf(__('مزیت %d', 'top-machine'), $i + 1)); ?></th>
                                <td>
                                    <input type="hidden" name="tm[advantages][<?php echo esc_attr((string) $i); ?>][icon]" value="<?php echo esc_attr((string) ($adv['icon'] ?? 'compass')); ?>" />
                                    <p><input type="text" name="tm[advantages][<?php echo esc_attr((string) $i); ?>][title]" value="<?php echo esc_attr((string) ($adv['title'] ?? '')); ?>" class="regular-text" placeholder="عنوان" /></p>
                                    <p><input type="text" name="tm[advantages][<?php echo esc_attr((string) $i); ?>][desc]" value="<?php echo esc_attr((string) ($adv['desc'] ?? '')); ?>" class="large-text" placeholder="توضیح یک‌خطی" /></p>
                                </td>
                            </tr>
                        <?php endfor; ?>
                    </table>
                </div>

                <!-- 5. Product Categories -->
                <div class="postbox tm-admin-card">
                    <h2><?php esc_html_e('۵. دسته‌بندی محصولات (راهکارهای صنعتی)', 'top-machine'); ?></h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th><label for="tm_categories_heading"><?php esc_html_e('تیتر بخش دسته‌بندی‌ها', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_categories_heading" name="tm[categories_heading]" value="<?php echo esc_attr((string) $opts['categories_heading']); ?>" class="large-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_categories_subtitle"><?php esc_html_e('زیرتیتر بخش دسته‌بندی‌ها', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_categories_subtitle" name="tm[categories_subtitle]" value="<?php echo esc_attr((string) $opts['categories_subtitle']); ?>" class="large-text" /></td>
                        </tr>
                        <?php foreach ($categories as $idx => $cat) : ?>
                            <tr>
                                <th><?php echo esc_html(sprintf(__('دسته %d', 'top-machine'), ((int) $idx) + 1)); ?></th>
                                <td>
                                    <input type="hidden" name="tm[categories][<?php echo esc_attr((string) $idx); ?>][fallback_img]" value="<?php echo esc_attr((string) ($cat['fallback_img'] ?? '')); ?>" />
                                    <input type="hidden" name="tm[categories][<?php echo esc_attr((string) $idx); ?>][featured]" value="<?php echo ! empty($cat['featured']) ? '1' : '0'; ?>" />
                                    <p><input type="text" name="tm[categories][<?php echo esc_attr((string) $idx); ?>][title]" value="<?php echo esc_attr((string) ($cat['title'] ?? '')); ?>" class="regular-text" placeholder="نام دسته‌بندی" /></p>
                                    <p><input type="text" name="tm[categories][<?php echo esc_attr((string) $idx); ?>][description]" value="<?php echo esc_attr((string) ($cat['description'] ?? '')); ?>" class="large-text" placeholder="توضیح فنی کوتاه" /></p>
                                    <p>
                                        <input type="text" name="tm[categories][<?php echo esc_attr((string) $idx); ?>][slug]" value="<?php echo esc_attr((string) ($cat['slug'] ?? '')); ?>" class="regular-text" dir="ltr" placeholder="نامک دسته در ووکامرس (اختیاری)" />
                                        <input type="text" name="tm[categories][<?php echo esc_attr((string) $idx); ?>][url]" value="<?php echo esc_attr((string) ($cat['url'] ?? '')); ?>" class="regular-text" dir="ltr" placeholder="لینک دلخواه (خالی = اتصال خودکار)" />
                                    </p>
                                    <?php self::renderInlineMediaPicker('tm[categories][' . (int) $idx . '][image_id]', (int) ($cat['image_id'] ?? 0)); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>

                <!-- 6. Featured Products -->
                <div class="postbox tm-admin-card">
                    <h2><?php esc_html_e('۶. محصولات پرفروش و تخصصی (متصل به ووکامرس)', 'top-machine'); ?></h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th><label for="tm_products_heading"><?php esc_html_e('تیتر بخش محصولات', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_products_heading" name="tm[products_heading]" value="<?php echo esc_attr((string) $opts['products_heading']); ?>" class="large-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_products_subtitle"><?php esc_html_e('زیرتیتر بخش محصولات', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_products_subtitle" name="tm[products_subtitle]" value="<?php echo esc_attr((string) $opts['products_subtitle']); ?>" class="large-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_featured_product_ids"><?php esc_html_e('شناسه محصولات منتخب ووکامرس (اختیاری)', 'top-machine'); ?></label></th>
                            <td>
                                <input type="text" id="tm_featured_product_ids" name="tm[featured_product_ids]" value="<?php echo esc_attr(implode(', ', $featIds)); ?>" class="regular-text" dir="ltr" placeholder="مثال: 42, 48, 55" />
                                <p class="description"><?php esc_html_e('در صورت خالی گذاشتن، محصولات ویژه یا جدیدترین محصولات منتشرشده ووکامرس به صورت خودکار نمایش داده می‌شوند.', 'top-machine'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e('نمایش کارت‌های نمونه در نبود محصول ووکامرس', 'top-machine'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="tm[products_show_samples]" value="1" <?php checked((bool) $opts['products_show_samples']); ?> />
                                    <?php esc_html_e('نمایش ۷ گروه محصول نمونه با برچسب شفاف «محصول نمونه» تا زمان ثبت محصولات واقعی در ووکامرس', 'top-machine'); ?>
                                </label>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- 7. Engineering Capabilities & Process -->
                <div class="postbox tm-admin-card">
                    <h2><?php esc_html_e('۷. توانمندی‌های مهندسی و فرآیند همکاری', 'top-machine'); ?></h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th><label for="tm_engineering_heading"><?php esc_html_e('تیتر توانمندی‌های مهندسی', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_engineering_heading" name="tm[engineering_heading]" value="<?php echo esc_attr((string) $opts['engineering_heading']); ?>" class="large-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_engineering_desc"><?php esc_html_e('توضیحات توانمندی‌ها', 'top-machine'); ?></label></th>
                            <td><textarea id="tm_engineering_desc" name="tm[engineering_desc]" rows="3" class="large-text"><?php echo esc_textarea((string) $opts['engineering_desc']); ?></textarea></td>
                        </tr>
                        <tr>
                            <th><label for="tm_engineering_points"><?php esc_html_e('نکات کلیدی توانمندی (هر خط یک مورد)', 'top-machine'); ?></label></th>
                            <td><textarea id="tm_engineering_points" name="tm[engineering_points]" rows="4" class="large-text"><?php echo esc_textarea(implode("\n", $engPoints)); ?></textarea></td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e('دکمه بخش توانمندی‌ها', 'top-machine'); ?></th>
                            <td>
                                <input type="text" name="tm[engineering_cta_label]" value="<?php echo esc_attr((string) $opts['engineering_cta_label']); ?>" class="regular-text" />
                                <input type="text" name="tm[engineering_cta_url]" value="<?php echo esc_attr((string) $opts['engineering_cta_url']); ?>" class="regular-text" dir="ltr" />
                            </td>
                        </tr>
                        <?php self::renderMediaControl('tm[engineering_image_id]', __('تصویر خط تولید / ماشین‌آلات بخش توانمندی‌ها', 'top-machine'), (int) $opts['engineering_image_id']); ?>
                        <tr>
                            <th><label for="tm_process_heading"><?php esc_html_e('تیتر فرآیند همکاری', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_process_heading" name="tm[process_heading]" value="<?php echo esc_attr((string) $opts['process_heading']); ?>" class="large-text" /></td>
                        </tr>
                        <?php for ($i = 0; $i < 4; $i++) :
                            $st = $steps[$i] ?? ['number' => '', 'icon' => 'consult', 'title' => '', 'desc' => ''];
                            ?>
                            <tr>
                                <th><?php echo esc_html(sprintf(__('مرحله %d', 'top-machine'), $i + 1)); ?></th>
                                <td>
                                    <input type="hidden" name="tm[process_steps][<?php echo esc_attr((string) $i); ?>][number]" value="<?php echo esc_attr((string) ($st['number'] ?? '')); ?>" />
                                    <input type="hidden" name="tm[process_steps][<?php echo esc_attr((string) $i); ?>][icon]" value="<?php echo esc_attr((string) ($st['icon'] ?? 'consult')); ?>" />
                                    <p><input type="text" name="tm[process_steps][<?php echo esc_attr((string) $i); ?>][title]" value="<?php echo esc_attr((string) ($st['title'] ?? '')); ?>" class="regular-text" /></p>
                                    <p><input type="text" name="tm[process_steps][<?php echo esc_attr((string) $i); ?>][desc]" value="<?php echo esc_attr((string) ($st['desc'] ?? '')); ?>" class="large-text" /></p>
                                </td>
                            </tr>
                        <?php endfor; ?>
                    </table>
                </div>

                <!-- 8. About, Clients, Articles, CTA & Footer -->
                <div class="postbox tm-admin-card">
                    <h2><?php esc_html_e('۸. درباره تاپ ماشین، لوگوهای مشتریان، مقالات و فوتر', 'top-machine'); ?></h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th><label for="tm_about_heading"><?php esc_html_e('تیتر بخش درباره ما', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_about_heading" name="tm[about_heading]" value="<?php echo esc_attr((string) $opts['about_heading']); ?>" class="large-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_about_p1"><?php esc_html_e('پاراگراف ۱ (تاریخچه و بنیان‌گذاری)', 'top-machine'); ?></label></th>
                            <td><textarea id="tm_about_p1" name="tm[about_p1]" rows="3" class="large-text"><?php echo esc_textarea((string) $opts['about_p1']); ?></textarea></td>
                        </tr>
                        <tr>
                            <th><label for="tm_about_p2"><?php esc_html_e('پاراگراف ۲ (رویکرد و تعهد)', 'top-machine'); ?></label></th>
                            <td><textarea id="tm_about_p2" name="tm[about_p2]" rows="2" class="large-text"><?php echo esc_textarea((string) $opts['about_p2']); ?></textarea></td>
                        </tr>
                        <tr>
                            <th><label for="tm_about_p3"><?php esc_html_e('پاراگراف ۳ (ارزش‌ها و شعار)', 'top-machine'); ?></label></th>
                            <td><textarea id="tm_about_p3" name="tm[about_p3]" rows="2" class="large-text"><?php echo esc_textarea((string) $opts['about_p3']); ?></textarea></td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e('دکمه بخش درباره ما', 'top-machine'); ?></th>
                            <td>
                                <input type="text" name="tm[about_cta_label]" value="<?php echo esc_attr((string) $opts['about_cta_label']); ?>" class="regular-text" />
                                <input type="text" name="tm[about_cta_url]" value="<?php echo esc_attr((string) $opts['about_cta_url']); ?>" class="regular-text" dir="ltr" />
                            </td>
                        </tr>
                        <?php self::renderMediaControl('tm[about_image_id]', __('تصویر کارگاه / مهندسی بخش درباره ما', 'top-machine'), (int) $opts['about_image_id']); ?>
                        <tr>
                            <th><label for="tm_clients_heading"><?php esc_html_e('تیتر بخش لوگوهای مشتریان', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_clients_heading" name="tm[clients_heading]" value="<?php echo esc_attr((string) $opts['clients_heading']); ?>" class="large-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_client_logo_ids"><?php esc_html_e('شناسه‌های تصاویر لوگوی مشتریان تأییدشده (Media IDs)', 'top-machine'); ?></label></th>
                            <td>
                                <input type="text" id="tm_client_logo_ids" name="tm[client_logo_ids]" value="<?php echo esc_attr(implode(', ', $clientIds)); ?>" class="regular-text" dir="ltr" placeholder="مثال: 101, 102, 103" />
                                <p class="description"><?php esc_html_e('برای حفظ اصالت برند، تا زمانی که لوگوی واقعی مشتریان وارد نشود، این بخش به صورت خودکار مخفی می‌ماند.', 'top-machine'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="tm_articles_heading"><?php esc_html_e('تیتر بخش مقالات صنعتی', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_articles_heading" name="tm[articles_heading]" value="<?php echo esc_attr((string) $opts['articles_heading']); ?>" class="large-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_articles_subtitle"><?php esc_html_e('زیرتیتر بخش مقالات', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_articles_subtitle" name="tm[articles_subtitle]" value="<?php echo esc_attr((string) $opts['articles_subtitle']); ?>" class="large-text" /></td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e('نمایش موضوعات پیشنهادی در نبود نوشته منتشرشده', 'top-machine'); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="tm[articles_show_topics]" value="1" <?php checked((bool) $opts['articles_show_topics']); ?> />
                                    <?php esc_html_e('نمایش ۳ سرفصل پیشنهادی با برچسب شفاف «موضوع پیشنهادی تحریریه» تا زمان انتشار مقالات واقعی وردپرس', 'top-machine'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="tm_cta_heading"><?php esc_html_e('تیتر بخش فراخوان پایانی (CTA)', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_cta_heading" name="tm[cta_heading]" value="<?php echo esc_attr((string) $opts['cta_heading']); ?>" class="large-text" /></td>
                        </tr>
                        <tr>
                            <th><label for="tm_cta_description"><?php esc_html_e('توضیحات بخش فراخوان پایانی', 'top-machine'); ?></label></th>
                            <td><textarea id="tm_cta_description" name="tm[cta_description]" rows="2" class="large-text"><?php echo esc_textarea((string) $opts['cta_description']); ?></textarea></td>
                        </tr>
                        <tr>
                            <th><label for="tm_footer_intro"><?php esc_html_e('معرفی کوتاه فوتر', 'top-machine'); ?></label></th>
                            <td><textarea id="tm_footer_intro" name="tm[footer_intro]" rows="2" class="large-text"><?php echo esc_textarea((string) $opts['footer_intro']); ?></textarea></td>
                        </tr>
                        <tr>
                            <th><label for="tm_footer_copyright"><?php esc_html_e('متن کپی‌رایت فوتر', 'top-machine'); ?></label></th>
                            <td><input type="text" id="tm_footer_copyright" name="tm[footer_copyright]" value="<?php echo esc_attr((string) $opts['footer_copyright']); ?>" class="large-text" /></td>
                        </tr>
                    </table>
                </div>

                <?php submit_button(__('ذخیره تنظیمات تاپ ماشین', 'top-machine')); ?>
            </form>
        </div>
        <?php
    }

    private static function renderMediaControl(string $name, string $label, int $attachmentId): void
    {
        ?>
        <tr>
            <th><?php echo esc_html($label); ?></th>
            <td><?php self::renderInlineMediaPicker($name, $attachmentId); ?></td>
        </tr>
        <?php
    }

    private static function renderInlineMediaPicker(string $name, int $attachmentId): void
    {
        $thumbUrl = $attachmentId > 0 ? (string) wp_get_attachment_image_url($attachmentId, 'thumbnail') : '';
        ?>
        <div class="tm-media-picker" data-tm-media-picker>
            <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr((string) $attachmentId); ?>" data-tm-media-input />
            <div data-tm-media-preview>
                <?php if ($thumbUrl !== '') : ?>
                    <img src="<?php echo esc_url($thumbUrl); ?>" alt="" width="96" height="72" />
                <?php endif; ?>
            </div>
            <button type="button" class="button" data-tm-media-select><?php esc_html_e('انتخاب تصویر از رسانه', 'top-machine'); ?></button>
            <button type="button" class="button" data-tm-media-clear><?php esc_html_e('حذف تصویر', 'top-machine'); ?></button>
        </div>
        <?php
    }

    public static function handleSave(): void
    {
        SecurityGuard::verifyAdminCapability('manage_options');
        check_admin_referer(self::NONCE_ACTION, self::NONCE_FIELD);

        $raw      = isset($_POST['tm']) && is_array($_POST['tm']) ? wp_unslash($_POST['tm']) : [];
        $defaults = tm_default_options();
        $clean    = $defaults;

        $textFields = [
            'brand_name', 'brand_name_en', 'brand_slogan', 'contact_hours', 'contact_location_short',
            'hero_kicker', 'hero_title', 'hero_primary_cta', 'hero_secondary_cta',
            'categories_heading', 'categories_subtitle', 'products_heading', 'products_subtitle',
            'engineering_heading', 'engineering_cta_label', 'process_heading',
            'about_heading', 'about_cta_label', 'clients_heading',
            'articles_heading', 'articles_subtitle', 'cta_heading',
            'cta_primary_label', 'cta_secondary_label', 'footer_copyright',
        ];

        foreach ($textFields as $field) {
            if (isset($raw[$field])) {
                $clean[$field] = sanitize_text_field((string) $raw[$field]);
            }
        }

        $textareaFields = [
            'contact_address', 'hero_description', 'engineering_desc',
            'about_p1', 'about_p2', 'about_p3', 'cta_description', 'footer_intro',
        ];
        foreach ($textareaFields as $field) {
            if (isset($raw[$field])) {
                $clean[$field] = sanitize_textarea_field((string) $raw[$field]);
            }
        }

        $clean['contact_phone'] = isset($raw['contact_phone'])
            ? SecurityGuard::sanitizePhone((string) $raw['contact_phone'])
            : (string) $defaults['contact_phone'];
        $clean['contact_email'] = isset($raw['contact_email'])
            ? sanitize_email((string) $raw['contact_email'])
            : (string) $defaults['contact_email'];

        $urlFields = [
            'whatsapp_url', 'telegram_url', 'instagram_url',
            'nav_products_url', 'nav_services_url', 'nav_projects_url', 'nav_about_url', 'nav_contact_url', 'nav_blog_url',
            'hero_primary_url', 'hero_secondary_url', 'engineering_cta_url', 'about_cta_url',
        ];
        foreach ($urlFields as $field) {
            if (isset($raw[$field])) {
                $clean[$field] = SecurityGuard::sanitizeDestinationUrl((string) $raw[$field]);
            }
        }

        $clean['hero_image_id']        = absint($raw['hero_image_id'] ?? 0);
        $clean['engineering_image_id'] = absint($raw['engineering_image_id'] ?? 0);
        $clean['about_image_id']       = absint($raw['about_image_id'] ?? 0);
        $clean['products_show_samples']= ! empty($raw['products_show_samples']);
        $clean['articles_show_topics'] = ! empty($raw['articles_show_topics']);

        // Comma-separated ID lists
        $parseCsvIds = static function (mixed $val): array {
            if (! is_string($val) || trim($val) === '') {
                return [];
            }
            return SecurityGuard::sanitizeIntArray(explode(',', $val));
        };
        $clean['featured_product_ids'] = $parseCsvIds($raw['featured_product_ids'] ?? '');
        $clean['client_logo_ids']      = $parseCsvIds($raw['client_logo_ids'] ?? '');

        // Engineering points (line-by-line)
        if (isset($raw['engineering_points'])) {
            $lines = preg_split('/\r\n|\r|\n/', (string) $raw['engineering_points']) ?: [];
            $clean['engineering_points'] = array_values(array_filter(array_map('sanitize_text_field', $lines)));
        }

        // Trust indicators
        if (isset($raw['trust_items']) && is_array($raw['trust_items'])) {
            $items = [];
            foreach ($raw['trust_items'] as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $label = sanitize_text_field((string) ($row['label'] ?? ''));
                $value = sanitize_text_field((string) ($row['value'] ?? ''));
                if ($value !== '') {
                    $items[] = ['label' => $label, 'value' => $value];
                }
            }
            if (! empty($items)) {
                $clean['trust_items'] = $items;
            }
        }

        // Advantages
        if (isset($raw['advantages']) && is_array($raw['advantages'])) {
            $advs = [];
            foreach ($raw['advantages'] as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $title = sanitize_text_field((string) ($row['title'] ?? ''));
                $desc  = sanitize_text_field((string) ($row['desc'] ?? ''));
                $icon  = sanitize_key((string) ($row['icon'] ?? 'compass'));
                if ($title !== '') {
                    $advs[] = ['icon' => $icon, 'title' => $title, 'desc' => $desc];
                }
            }
            if (! empty($advs)) {
                $clean['advantages'] = $advs;
            }
        }

        // Categories
        if (isset($raw['categories']) && is_array($raw['categories'])) {
            $cats = [];
            foreach ($raw['categories'] as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $title = sanitize_text_field((string) ($row['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $cats[] = [
                    'title'        => $title,
                    'description'  => sanitize_text_field((string) ($row['description'] ?? '')),
                    'slug'         => sanitize_title((string) ($row['slug'] ?? '')),
                    'url'          => SecurityGuard::sanitizeDestinationUrl((string) ($row['url'] ?? '')),
                    'image_id'     => absint($row['image_id'] ?? 0),
                    'fallback_img' => sanitize_file_name((string) ($row['fallback_img'] ?? 'hero-carton-sealer.jpg')),
                    'featured'     => ! empty($row['featured']),
                ];
            }
            if (! empty($cats)) {
                $clean['categories'] = $cats;
            }
        }

        // Process steps
        if (isset($raw['process_steps']) && is_array($raw['process_steps'])) {
            $steps = [];
            foreach ($raw['process_steps'] as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $title = sanitize_text_field((string) ($row['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $steps[] = [
                    'number' => sanitize_text_field((string) ($row['number'] ?? '')),
                    'icon'   => sanitize_key((string) ($row['icon'] ?? 'consult')),
                    'title'  => $title,
                    'desc'   => sanitize_text_field((string) ($row['desc'] ?? '')),
                ];
            }
            if (! empty($steps)) {
                $clean['process_steps'] = $steps;
            }
        }

        update_option('tm_theme_options', $clean, true);

        wp_safe_redirect(add_query_arg([
            'page'     => self::PAGE_SLUG,
            'tm_saved' => '1',
        ], admin_url('themes.php')));
        exit;
    }
}
