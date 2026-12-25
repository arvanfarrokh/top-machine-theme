<?php
/**
 * Top Machine — Global Theme Settings Panel («تنظیمات تاپ ماشین»).
 *
 * Dedicated strictly to genuinely site-wide settings (Brand Identity, Contact Details,
 * Social Channels, Global Header CTA, Footer Copy, and Fallback Navigation URLs).
 *
 * Homepage-specific content lives natively on the assigned Static Front Page editor
 * (Title, Excerpt, Featured Image + Homepage Meta Box).
 *
 * Save Safety: Merges submitted global fields onto existing saved `tm_theme_options`
 * so legacy homepage values are NEVER discarded or overwritten by defaults.
 *
 * @package TopMachine\Admin
 */

declare(strict_types=1);

namespace TopMachine\Admin;

use TopMachine\Homepage\HomepageRepository;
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

    public static function enqueueAdminAssets(mixed $hook = ''): void
    {
        if (! is_string($hook) || $hook !== 'appearance_page_' . self::PAGE_SLUG) {
            return;
        }

        wp_enqueue_style(
            'tm-admin-homepage',
            TM_URI . '/assets/css/admin-homepage.css',
            [],
            TM_VERSION
        );
    }

    public static function renderPage(): void
    {
        SecurityGuard::verifyAdminCapability('manage_options');

        $opts        = tm_get_options();
        $saved       = isset($_GET['tm_saved']) && $_GET['tm_saved'] === '1';
        $frontPageId = HomepageRepository::getFrontPageId();
        $editHomeUrl = $frontPageId > 0 ? (string) get_edit_post_link($frontPageId, 'raw') : '';
        ?>
        <div class="wrap tm-admin-wrap" dir="rtl">
            <h1><?php esc_html_e('تنظیمات سراسری قالب تاپ ماشین', 'top-machine'); ?></h1>
            <p class="description">
                <?php esc_html_e('این بخش صرفاً برای تنظیمات مشترک در کل وب‌سایت (اطلاعات تماس، شبکه‌های اجتماعی، هدر و فوتر) است. محتوای اختصاصی صفحه اصلی مستقیماً در ویرایشگر برگه «صفحه اصلی» مدیریت می‌شود.', 'top-machine'); ?>
            </p>

            <?php if ($saved) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('تنظیمات سراسری تاپ ماشین با موفقیت ذخیره شد.', 'top-machine'); ?></p>
                </div>
            <?php endif; ?>

            <!-- Quick Shortcuts Hub to Native WordPress Managers -->
            <div class="tm-admin-hub">
                <div class="tm-admin-hub__text">
                    <?php if ($frontPageId > 0 && $editHomeUrl !== '') : ?>
                        <h2><?php esc_html_e('مدیریت محتوای صفحه اصلی، منوها و لوگوی برند', 'top-machine'); ?></h2>
                        <p>
                            <?php
                            echo esc_html(sprintf(
                                /* translators: %s: Front page title */
                                __('برگه «%s» به‌عنوان صفحه اصلی تنظیم شده است. برای ویرایش تیتر هیرو، چکیده، تصویر شاخص، بخش‌ها، کارت‌ها، ترتیب و نمایش آن‌ها وارد ویرایشگر صفحه اصلی شوید.', 'top-machine'),
                                get_the_title($frontPageId)
                            ));
                            ?>
                        </p>
                    <?php else : ?>
                        <h2><?php esc_html_e('برگه ایستا برای صفحه اصلی انتخاب نشده است', 'top-machine'); ?></h2>
                        <p><?php esc_html_e('برای فعال‌سازی مدیریت کامل بخش‌های صفحه اصلی در ویرایشگر وردپرس، از مسیر «تنظیمات ← خواندن» یک برگه ایستا به‌عنوان «برگه نخست» تعیین کنید. تا آن زمان محتوای پیش‌فرض به‌صورت ایمن نمایش داده می‌شود.', 'top-machine'); ?></p>
                    <?php endif; ?>
                </div>
                <div class="tm-admin-hub__actions">
                    <?php if ($editHomeUrl !== '') : ?>
                        <a class="button button-primary" href="<?php echo esc_url($editHomeUrl); ?>">
                            <?php esc_html_e('ویرایش محتوای صفحه اصلی', 'top-machine'); ?>
                        </a>
                    <?php else : ?>
                        <a class="button button-primary" href="<?php echo esc_url(admin_url('options-reading.php')); ?>">
                            <?php esc_html_e('تعیین برگه صفحه اصلی (تنظیمات خواندن)', 'top-machine'); ?>
                        </a>
                    <?php endif; ?>
                    <a class="button" href="<?php echo esc_url(admin_url('nav-menus.php')); ?>">
                        <?php esc_html_e('مدیریت منوهای هدر و فوتر', 'top-machine'); ?>
                    </a>
                    <a class="button" href="<?php echo esc_url(admin_url('customize.php?autofocus[section]=title_tagline')); ?>">
                        <?php esc_html_e('لوگو و هویت سایت', 'top-machine'); ?>
                    </a>
                </div>
            </div>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="tm-admin-form">
                <input type="hidden" name="action" value="tm_save_settings" />
                <?php wp_nonce_field(self::NONCE_ACTION, self::NONCE_FIELD); ?>

                <!-- 1. Brand, Contact & Social -->
                <div class="postbox tm-admin-card">
                    <h2><?php esc_html_e('۱. هویت برند، اطلاعات تماس و شبکه‌های اجتماعی', 'top-machine'); ?></h2>
                    <div class="tm-admin-card__body">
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
                                <th><label for="tm_contact_email"><?php esc_html_e('ایمیل رسمی (دریافت استعلام‌ها)', 'top-machine'); ?></label></th>
                                <td><input type="email" id="tm_contact_email" name="tm[contact_email]" value="<?php echo esc_attr((string) $opts['contact_email']); ?>" class="regular-text" dir="ltr" /></td>
                            </tr>
                            <tr>
                                <th><label for="tm_contact_hours"><?php esc_html_e('ساعات پاسخگویی', 'top-machine'); ?></label></th>
                                <td><input type="text" id="tm_contact_hours" name="tm[contact_hours]" value="<?php echo esc_attr((string) $opts['contact_hours']); ?>" class="large-text" /></td>
                            </tr>
                            <tr>
                                <th><label for="tm_contact_location_short"><?php esc_html_e('موقعیت کوتاه (نوار بالای هدر و سئو)', 'top-machine'); ?></label></th>
                                <td><input type="text" id="tm_contact_location_short" name="tm[contact_location_short]" value="<?php echo esc_attr((string) $opts['contact_location_short']); ?>" class="regular-text" /></td>
                            </tr>
                            <tr>
                                <th><label for="tm_contact_address"><?php esc_html_e('نشانی کامل (فوتر و اسکیما)', 'top-machine'); ?></label></th>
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
                </div>

                <!-- 2. Global Header & Footer -->
                <div class="postbox tm-admin-card">
                    <h2><?php esc_html_e('۲. تنظیمات سراسری هدر و فوتر', 'top-machine'); ?></h2>
                    <div class="tm-admin-card__body">
                        <table class="form-table" role="presentation">
                            <tr>
                                <th><label for="tm_header_cta_label"><?php esc_html_e('متن دکمه فراخوان هدر', 'top-machine'); ?></label></th>
                                <td><input type="text" id="tm_header_cta_label" name="tm[header_cta_label]" value="<?php echo esc_attr((string) $opts['header_cta_label']); ?>" class="regular-text" /></td>
                            </tr>
                            <tr>
                                <th><label for="tm_footer_intro"><?php esc_html_e('معرفی کوتاه شرکت در فوتر', 'top-machine'); ?></label></th>
                                <td><textarea id="tm_footer_intro" name="tm[footer_intro]" rows="2" class="large-text"><?php echo esc_textarea((string) $opts['footer_intro']); ?></textarea></td>
                            </tr>
                            <tr>
                                <th><label for="tm_footer_copyright"><?php esc_html_e('متن کپی‌رایت فوتر', 'top-machine'); ?></label></th>
                                <td><input type="text" id="tm_footer_copyright" name="tm[footer_copyright]" value="<?php echo esc_attr((string) $opts['footer_copyright']); ?>" class="large-text" /></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- 3. Fallback Navigation Destinations -->
                <div class="postbox tm-admin-card">
                    <h2><?php esc_html_e('۳. لینک‌های پیش‌فرض ناوبری (در صورت عدم تعریف فهرست اختصاصی وردپرس)', 'top-machine'); ?></h2>
                    <div class="tm-admin-card__body">
                        <p class="description">
                            <?php esc_html_e('در صورت ساخت و اختصاص فهرست در «نمایش ← فهرست‌ها»، منوی اصلی (دسکتاپ و موبایل) و منوهای فوتر مستقیماً از فهرست‌های وردپرس خوانده می‌شوند.', 'top-machine'); ?>
                        </p>
                        <table class="form-table" role="presentation">
                            <tr>
                                <th><label for="tm_nav_products_url"><?php esc_html_e('لینک صفحه محصولات', 'top-machine'); ?></label></th>
                                <td>
                                    <input type="text" id="tm_nav_products_url" name="tm[nav_products_url]" value="<?php echo esc_attr((string) $opts['nav_products_url']); ?>" class="large-text" dir="ltr" placeholder="خالی = صفحه فروشگاه ووکامرس یا بخش محصولات صفحه اصلی" />
                                </td>
                            </tr>
                            <tr>
                                <th><label for="tm_nav_blog_url"><?php esc_html_e('لینک صفحه مقالات / وبلاگ', 'top-machine'); ?></label></th>
                                <td>
                                    <input type="text" id="tm_nav_blog_url" name="tm[nav_blog_url]" value="<?php echo esc_attr((string) $opts['nav_blog_url']); ?>" class="large-text" dir="ltr" placeholder="خالی = برگه نوشته‌های وردپرس یا بخش مقالات صفحه اصلی" />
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
                </div>

                <!-- 4. Blog & Archive Presentation -->
                <div class="postbox tm-admin-card">
                    <h2><?php esc_html_e('۴. تنظیمات وبلاگ و آرشیو مقالات', 'top-machine'); ?></h2>
                    <div class="tm-admin-card__body">
                        <p class="description">
                            <?php esc_html_e('این تنظیمات به‌صورت یکپارچه بر صفحه اصلی وبلاگ، آرشیو دسته‌بندی‌ها، برچسب‌ها، نویسندگان، آرشیو زمانی و نتایج جستجو اعمال می‌شوند.', 'top-machine'); ?>
                        </p>
                        <table class="form-table" role="presentation">
                            <tr>
                                <th><label for="tm_blog_columns"><?php esc_html_e('تعداد ستون کارت‌های مقاله (دسکتاپ)', 'top-machine'); ?></label></th>
                                <td>
                                    <select id="tm_blog_columns" name="tm[blog_columns]">
                                        <option value="3" <?php selected((int) ($opts['blog_columns'] ?? 3), 3); ?>><?php esc_html_e('۳ ستونه (پیشنهادی)', 'top-machine'); ?></option>
                                        <option value="2" <?php selected((int) ($opts['blog_columns'] ?? 3), 2); ?>><?php esc_html_e('۲ ستونه', 'top-machine'); ?></option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="tm_blog_posts_per_page"><?php esc_html_e('تعداد مقاله در هر صفحه آرشیو', 'top-machine'); ?></label></th>
                                <td>
                                    <input
                                        type="number"
                                        id="tm_blog_posts_per_page"
                                        name="tm[blog_posts_per_page]"
                                        value="<?php echo esc_attr((string) (int) ($opts['blog_posts_per_page'] ?? 0)); ?>"
                                        min="0"
                                        max="24"
                                        step="1"
                                        class="small-text"
                                        dir="ltr"
                                    />
                                    <p class="description"><?php esc_html_e('مقدار ۰ = استفاده از تنظیمات پیش‌فرض خواندن وردپرس (تنظیمات ← خواندن).', 'top-machine'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('نمایش اجزای کارت‌ها و صفحه وبلاگ', 'top-machine'); ?></th>
                                <td>
                                    <fieldset>
                                        <label>
                                            <input type="hidden" name="tm[blog_show_featured]" value="0" />
                                            <input type="checkbox" name="tm[blog_show_featured]" value="1" <?php checked(! empty($opts['blog_show_featured'])); ?> />
                                            <?php esc_html_e('نمایش جدیدترین مقاله به‌صورت ویژه در ابتدای صفحه اول وبلاگ', 'top-machine'); ?>
                                        </label>
                                        <br />
                                        <label>
                                            <input type="hidden" name="tm[blog_show_excerpt]" value="0" />
                                            <input type="checkbox" name="tm[blog_show_excerpt]" value="1" <?php checked(! empty($opts['blog_show_excerpt'])); ?> />
                                            <?php esc_html_e('نمایش خلاصه (چکیده) مقاله در کارت‌های آرشیو', 'top-machine'); ?>
                                        </label>
                                        <br />
                                        <label>
                                            <input type="hidden" name="tm[blog_show_date]" value="0" />
                                            <input type="checkbox" name="tm[blog_show_date]" value="1" <?php checked(! empty($opts['blog_show_date'])); ?> />
                                            <?php esc_html_e('نمایش تاریخ انتشار در کارت‌های آرشیو', 'top-machine'); ?>
                                        </label>
                                        <br />
                                        <label>
                                            <input type="hidden" name="tm[blog_show_author]" value="0" />
                                            <input type="checkbox" name="tm[blog_show_author]" value="1" <?php checked(! empty($opts['blog_show_author'])); ?> />
                                            <?php esc_html_e('نمایش نام نویسنده در کارت‌های آرشیو', 'top-machine'); ?>
                                        </label>
                                    </fieldset>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <?php submit_button(__('ذخیره تنظیمات سراسری', 'top-machine')); ?>
            </form>
        </div>
        <?php
    }

    public static function handleSave(): void
    {
        SecurityGuard::verifyAdminCapability('manage_options');
        check_admin_referer(self::NONCE_ACTION, self::NONCE_FIELD);

        $raw      = isset($_POST['tm']) && is_array($_POST['tm']) ? wp_unslash($_POST['tm']) : [];
        $defaults = tm_default_options();
        $existing = get_option('tm_theme_options', []);

        // CRITICAL DATA SAFETY: Start from existing saved options so legacy homepage keys are never wiped out.
        $clean = array_merge($defaults, is_array($existing) ? $existing : []);

        $textFields = [
            'brand_name',
            'brand_name_en',
            'brand_slogan',
            'contact_hours',
            'contact_location_short',
            'header_cta_label',
            'footer_copyright',
        ];
        foreach ($textFields as $field) {
            if (array_key_exists($field, $raw)) {
                $clean[$field] = sanitize_text_field(SecurityGuard::getArrayString($raw, $field));
            }
        }

        $textareaFields = [
            'contact_address',
            'footer_intro',
        ];
        foreach ($textareaFields as $field) {
            if (array_key_exists($field, $raw)) {
                $clean[$field] = sanitize_textarea_field(SecurityGuard::getArrayString($raw, $field));
            }
        }

        if (array_key_exists('contact_phone', $raw)) {
            $clean['contact_phone'] = SecurityGuard::sanitizePhone(SecurityGuard::getArrayString($raw, 'contact_phone'));
        }
        if (array_key_exists('contact_email', $raw)) {
            $sanitizedEmail         = sanitize_email(SecurityGuard::getArrayString($raw, 'contact_email'));
            $clean['contact_email'] = ($sanitizedEmail !== '' && is_email($sanitizedEmail)) ? $sanitizedEmail : '';
        }

        $socialUrlFields = [
            'whatsapp_url',
            'telegram_url',
            'instagram_url',
        ];
        foreach ($socialUrlFields as $field) {
            if (array_key_exists($field, $raw)) {
                $clean[$field] = SecurityGuard::sanitizeHttpUrl(SecurityGuard::getArrayString($raw, $field));
            }
        }

        $navUrlFields = [
            'nav_products_url',
            'nav_blog_url',
            'nav_services_url',
            'nav_projects_url',
            'nav_about_url',
            'nav_contact_url',
        ];
        foreach ($navUrlFields as $field) {
            if (array_key_exists($field, $raw)) {
                $clean[$field] = SecurityGuard::sanitizeDestinationUrl(SecurityGuard::getArrayString($raw, $field));
            }
        }

        if (array_key_exists('blog_columns', $raw)) {
            $cols                  = absint(SecurityGuard::getArrayString($raw, 'blog_columns'));
            $clean['blog_columns'] = ($cols === 2 || $cols === 3) ? $cols : 3;
        }
        if (array_key_exists('blog_posts_per_page', $raw)) {
            $perPage                      = max(0, min(24, absint(SecurityGuard::getArrayString($raw, 'blog_posts_per_page'))));
            $clean['blog_posts_per_page'] = $perPage;
        }

        $boolFields = [
            'blog_show_featured',
            'blog_show_excerpt',
            'blog_show_date',
            'blog_show_author',
        ];
        foreach ($boolFields as $field) {
            if (array_key_exists($field, $raw)) {
                $clean[$field] = SecurityGuard::getArrayString($raw, $field) === '1';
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
