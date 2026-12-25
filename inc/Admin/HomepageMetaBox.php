<?php
/**
 * Top Machine — Native WordPress Homepage Meta Box Interface.
 *
 * Attached strictly to the assigned static front page (`page_on_front`).
 * Allows managing every homepage section's content, repeatable items, Media Library
 * images, native WooCommerce categories/products, native WordPress post queries,
 * section visibility, and display ordering without touching code.
 *
 * Hero H1, main description, and hero image remain owned by native WordPress
 * Page Title, Page Excerpt, and Featured Image (zero duplicate meta fields).
 *
 * @package TopMachine\Admin
 */

declare(strict_types=1);

namespace TopMachine\Admin;

use TopMachine\Homepage\HomepageMigrator;
use TopMachine\Homepage\HomepageRepository;
use TopMachine\WooCommerce\CatalogService;

if (! defined('ABSPATH')) {
    exit;
}

final class HomepageMetaBox
{
    private const NONCE_ACTION = 'tm_save_homepage_meta';
    private const NONCE_FIELD  = 'tm_homepage_meta_nonce';

    public static function register(): void
    {
        add_action('add_meta_boxes_page', [self::class, 'addMetaBox']);
        add_action('save_post_page', [self::class, 'saveMetaBox'], 10, 2);
        add_action('admin_enqueue_scripts', [self::class, 'enqueueAdminAssets']);
    }

    public static function enqueueAdminAssets(mixed $hook = ''): void
    {
        if (! is_string($hook) || ($hook !== 'post.php' && $hook !== 'post-new.php')) {
            return;
        }

        $postId = isset($_GET['post']) ? absint($_GET['post']) : 0;
        if (! HomepageRepository::isFrontPagePost($postId)) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_style(
            'tm-admin-homepage',
            TM_URI . '/assets/css/admin-homepage.css',
            [],
            TM_VERSION
        );
        wp_enqueue_script(
            'tm-admin-media',
            TM_URI . '/assets/js/admin-media.js',
            [],
            TM_VERSION,
            true
        );
    }

    public static function addMetaBox(\WP_Post $post): void
    {
        if (! HomepageRepository::isFrontPagePost((int) $post->ID)) {
            return;
        }

        // Guarantee one-time safe migration before the admin views the editor.
        HomepageMigrator::migrateFrontPage((int) $post->ID);

        add_meta_box(
            'tm-homepage-manager',
            __('مدیریت بخش‌های صفحه اصلی تاپ ماشین', 'top-machine'),
            [self::class, 'renderMetaBox'],
            'page',
            'normal',
            'high'
        );
    }

    public static function renderMetaBox(\WP_Post $post): void
    {
        $postId      = (int) $post->ID;
        $sections    = HomepageRepository::getSectionsConfig($postId);
        $hero        = HomepageRepository::getHeroData($postId);
        $advantages  = HomepageRepository::getAdvantagesData($postId);
        $categories  = HomepageRepository::getCategoriesData($postId);
        $products    = HomepageRepository::getProductsData($postId);
        $engineering = HomepageRepository::getEngineeringData($postId);
        $process     = HomepageRepository::getProcessData($postId);
        $about       = HomepageRepository::getAboutData($postId);
        $clients     = HomepageRepository::getClientsData($postId);
        $articles    = HomepageRepository::getArticlesData($postId);
        $finalCta    = HomepageRepository::getFinalCtaData($postId);
        $iconChoices = tm_get_icon_choices();

        $wooActive   = CatalogService::isWooCommerceActive();
        $wooCats     = self::getWooCategoryOptions();
        $wooProducts = self::getWooProductOptions();
        $wpPostCats  = get_categories(['hide_empty' => false]);

        wp_nonce_field(self::NONCE_ACTION, self::NONCE_FIELD);
        ?>
        <div class="tm-hp-admin" data-tm-admin-tabs>
            <div class="tm-hp-native-note">
                <strong><?php esc_html_e('مدیریت بومی وردپرس:', 'top-machine'); ?></strong>
                <?php esc_html_e('تیتر اصلی هیرو (H1) از «عنوان برگه»، متن معرفی هیرو از «چکیده برگه» (Excerpt) و تصویر اصلی هیرو از «تصویر شاخص برگه» خوانده می‌شود. اطلاعات تماس سراسری (تلفن، ایمیل، نشانی، ساعات پاسخگویی و شبکه‌های اجتماعی) از «نمایش ← تنظیمات تاپ ماشین» مدیریت می‌شوند.', 'top-machine'); ?>
            </div>

            <div class="tm-hp-tabs" role="tablist">
                <button type="button" class="tm-hp-tab is-active" role="tab" aria-selected="true" data-tm-tab-target="sections"><?php esc_html_e('ترتیب و نمایش بخش‌ها', 'top-machine'); ?></button>
                <button type="button" class="tm-hp-tab" role="tab" aria-selected="false" data-tm-tab-target="hero"><?php esc_html_e('هیرو و اعتماد', 'top-machine'); ?></button>
                <button type="button" class="tm-hp-tab" role="tab" aria-selected="false" data-tm-tab-target="advantages"><?php esc_html_e('مزایای رقابتی', 'top-machine'); ?></button>
                <button type="button" class="tm-hp-tab" role="tab" aria-selected="false" data-tm-tab-target="categories"><?php esc_html_e('دسته‌بندی‌ها', 'top-machine'); ?></button>
                <button type="button" class="tm-hp-tab" role="tab" aria-selected="false" data-tm-tab-target="products"><?php esc_html_e('محصولات منتخب', 'top-machine'); ?></button>
                <button type="button" class="tm-hp-tab" role="tab" aria-selected="false" data-tm-tab-target="engineering"><?php esc_html_e('توانمندی مهندسی', 'top-machine'); ?></button>
                <button type="button" class="tm-hp-tab" role="tab" aria-selected="false" data-tm-tab-target="process"><?php esc_html_e('فرآیند همکاری', 'top-machine'); ?></button>
                <button type="button" class="tm-hp-tab" role="tab" aria-selected="false" data-tm-tab-target="about"><?php esc_html_e('درباره ما', 'top-machine'); ?></button>
                <button type="button" class="tm-hp-tab" role="tab" aria-selected="false" data-tm-tab-target="clients"><?php esc_html_e('مشتریان', 'top-machine'); ?></button>
                <button type="button" class="tm-hp-tab" role="tab" aria-selected="false" data-tm-tab-target="articles"><?php esc_html_e('مقالات', 'top-machine'); ?></button>
                <button type="button" class="tm-hp-tab" role="tab" aria-selected="false" data-tm-tab-target="final_cta"><?php esc_html_e('فراخوان پایانی', 'top-machine'); ?></button>
            </div>

            <!-- 1. Section Order & Visibility -->
            <div class="tm-hp-panel is-active" data-tm-tab-panel="sections">
                <div class="tm-hp-panel__head">
                    <h3><?php esc_html_e('ترتیب نمایش و فعال/غیرفعال‌سازی بخش‌های صفحه اصلی', 'top-machine'); ?></h3>
                    <p><?php esc_html_e('با دکمه‌های بالا و پایین ترتیب بخش‌ها را تغییر دهید و با تیک کنار هر بخش نمایش آن را کنترل کنید.', 'top-machine'); ?></p>
                </div>
                <div class="tm-repeater" data-tm-repeater>
                    <div class="tm-repeater__list" data-tm-repeater-list>
                        <?php foreach ($sections as $idx => $sec) : ?>
                            <div class="tm-section-row" data-tm-repeater-item>
                                <div class="tm-section-row__info">
                                    <input type="hidden" name="tm_hp[sections][<?php echo esc_attr((string) $idx); ?>][slug]" value="<?php echo esc_attr($sec['slug']); ?>" />
                                    <label class="tm-inline-check">
                                        <input type="checkbox" name="tm_hp[sections][<?php echo esc_attr((string) $idx); ?>][visible]" value="1" <?php checked($sec['visible']); ?> />
                                        <span><?php echo esc_html($sec['label']); ?></span>
                                    </label>
                                    <span class="tm-section-row__slug" dir="ltr"><?php echo esc_html($sec['slug']); ?></span>
                                </div>
                                <div class="tm-repeater__controls">
                                    <button type="button" class="button" data-tm-repeater-up aria-label="<?php esc_attr_e('انتقال به بالا', 'top-machine'); ?>">↑</button>
                                    <button type="button" class="button" data-tm-repeater-down aria-label="<?php esc_attr_e('انتقال به پایین', 'top-machine'); ?>">↓</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- 2. Hero & Trust Indicators -->
            <div class="tm-hp-panel" data-tm-tab-panel="hero" hidden>
                <div class="tm-hp-panel__head">
                    <h3><?php esc_html_e('تنظیمات تکمیلی هیرو و نوار شاخص‌های اعتماد', 'top-machine'); ?></h3>
                    <p><?php esc_html_e('تیتر H1، توضیحات اصلی و تصویر هیرو مستقیماً از عنوان، چکیده و تصویر شاخص همین برگه دریافت می‌شوند.', 'top-machine'); ?></p>
                </div>
                <div class="tm-hp-grid">
                    <div class="tm-hp-field tm-hp-field--full">
                        <label for="tm_hp_hero_kicker"><?php esc_html_e('برچسب معرفی بالای تیتر (Kicker)', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_hero_kicker" name="tm_hp[hero][kicker]" value="<?php echo esc_attr((string) $hero['kicker']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_hero_cta1"><?php esc_html_e('متن دکمه اصلی', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_hero_cta1" name="tm_hp[hero][primary_cta_label]" value="<?php echo esc_attr((string) $hero['primary_cta_label']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_hero_url1"><?php esc_html_e('لینک دکمه اصلی', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_hero_url1" dir="ltr" name="tm_hp[hero][primary_cta_url]" value="<?php echo esc_attr((string) $hero['primary_cta_url']); ?>" placeholder="#tm-featured-products" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_hero_cta2"><?php esc_html_e('متن دکمه دوم', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_hero_cta2" name="tm_hp[hero][secondary_cta_label]" value="<?php echo esc_attr((string) $hero['secondary_cta_label']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_hero_url2"><?php esc_html_e('لینک دکمه دوم (#tm-inquiry = باز کردن فرم مشاوره)', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_hero_url2" dir="ltr" name="tm_hp[hero][secondary_cta_url]" value="<?php echo esc_attr((string) $hero['secondary_cta_url']); ?>" placeholder="#tm-inquiry" />
                    </div>
                    <div class="tm-hp-field tm-hp-field--full">
                        <label for="tm_hp_hero_caption"><?php esc_html_e('زیرنویس اختیاری تصویر هیرو', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_hero_caption" name="tm_hp[hero][image_caption]" value="<?php echo esc_attr((string) $hero['image_caption']); ?>" placeholder="<?php esc_attr_e('در صورت خالی بودن برای تصاویر واقعی نمایش داده نمی‌شود', 'top-machine'); ?>" />
                    </div>
                </div>

                <h4><?php esc_html_e('شاخص‌های اعتماد زیر هیرو', 'top-machine'); ?></h4>
                <div class="tm-repeater" data-tm-repeater>
                    <div class="tm-repeater__empty" data-tm-repeater-empty <?php echo ! empty($hero['trust_items']) ? 'hidden' : ''; ?>>
                        <?php esc_html_e('هیچ شاخص اعتمادی ثبت نشده است. با دکمه زیر مورد جدید اضافه کنید.', 'top-machine'); ?>
                    </div>
                    <div class="tm-repeater__list" data-tm-repeater-list>
                        <?php foreach ($hero['trust_items'] as $idx => $item) : ?>
                            <?php self::renderTrustItemRow((string) $idx, $item, $iconChoices); ?>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="button button-secondary" data-tm-repeater-add><?php esc_html_e('+ افزودن شاخص اعتماد', 'top-machine'); ?></button>
                    <template data-tm-repeater-template>
                        <?php self::renderTrustItemRow('__INDEX__', ['label' => '', 'value' => '', 'description' => '', 'icon' => ''], $iconChoices); ?>
                    </template>
                </div>
            </div>

            <!-- 3. Competitive Advantages -->
            <div class="tm-hp-panel" data-tm-tab-panel="advantages" hidden>
                <div class="tm-hp-panel__head">
                    <h3><?php esc_html_e('مزایای رقابتی تاپ ماشین', 'top-machine'); ?></h3>
                    <p><?php esc_html_e('می‌توانید کارت‌های مزیت رقابتی را اضافه، حذف، ویرایش و مرتب‌سازی کنید.', 'top-machine'); ?></p>
                </div>
                <div class="tm-repeater" data-tm-repeater>
                    <div class="tm-repeater__empty" data-tm-repeater-empty <?php echo ! empty($advantages['items']) ? 'hidden' : ''; ?>>
                        <?php esc_html_e('هیچ مزیت رقابتی ثبت نشده است.', 'top-machine'); ?>
                    </div>
                    <div class="tm-repeater__list" data-tm-repeater-list>
                        <?php foreach ($advantages['items'] as $idx => $item) : ?>
                            <?php self::renderAdvantageRow((string) $idx, $item, $iconChoices); ?>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="button button-secondary" data-tm-repeater-add><?php esc_html_e('+ افزودن مزیت رقابتی', 'top-machine'); ?></button>
                    <template data-tm-repeater-template>
                        <?php self::renderAdvantageRow('__INDEX__', ['icon' => 'compass', 'title' => '', 'desc' => ''], $iconChoices); ?>
                    </template>
                </div>
            </div>

            <!-- 4. Product Categories -->
            <div class="tm-hp-panel" data-tm-tab-panel="categories" hidden>
                <div class="tm-hp-panel__head">
                    <h3><?php esc_html_e('دسته‌بندی محصولات (متصل به دسته‌های ووکامرس)', 'top-machine'); ?></h3>
                    <p>
                        <?php
                        if ($wooActive) {
                            esc_html_e('دسته‌های واقعی ووکامرس را انتخاب و مرتب کنید. فیلدهای عنوان، توضیح، تصویر و لینک صرفاً برای بازنویسی اختیاری هستند و در صورت خالی ماندن، اطلاعات واقعی دسته ووکامرس نمایش داده می‌شود.', 'top-machine');
                        } else {
                            esc_html_e('ووکامرس در حال حاضر غیرفعال است؛ کارت‌های زیر با اطلاعات تنظیم‌شده نمایش داده می‌شوند و پس از فعال‌سازی ووکامرس می‌توانید آن‌ها را به دسته‌های واقعی متصل کنید.', 'top-machine');
                        }
                        ?>
                    </p>
                </div>
                <div class="tm-hp-grid">
                    <div class="tm-hp-field">
                        <label for="tm_hp_cat_heading"><?php esc_html_e('تیتر بخش', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_cat_heading" name="tm_hp[categories][heading]" value="<?php echo esc_attr((string) $categories['heading']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_cat_cta"><?php esc_html_e('متن لینک مشاهده همه', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_cat_cta" name="tm_hp[categories][cta_label]" value="<?php echo esc_attr((string) $categories['cta_label']); ?>" />
                    </div>
                    <div class="tm-hp-field tm-hp-field--full">
                        <label for="tm_hp_cat_subtitle"><?php esc_html_e('زیرتیتر بخش', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_cat_subtitle" name="tm_hp[categories][subtitle]" value="<?php echo esc_attr((string) $categories['subtitle']); ?>" />
                    </div>
                </div>
                <div class="tm-repeater" data-tm-repeater>
                    <div class="tm-repeater__empty" data-tm-repeater-empty <?php echo ! empty($categories['items']) ? 'hidden' : ''; ?>>
                        <?php esc_html_e('هیچ دسته‌بندی انتخاب نشده است.', 'top-machine'); ?>
                    </div>
                    <div class="tm-repeater__list" data-tm-repeater-list>
                        <?php foreach ($categories['items'] as $idx => $item) : ?>
                            <?php self::renderCategoryRow((string) $idx, $item, $wooCats); ?>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="button button-secondary" data-tm-repeater-add><?php esc_html_e('+ افزودن دسته‌بندی', 'top-machine'); ?></button>
                    <template data-tm-repeater-template>
                        <?php self::renderCategoryRow('__INDEX__', ['term_id' => 0, 'slug' => '', 'title' => '', 'description' => '', 'image_id' => 0, 'url' => '', 'fallback_img' => '', 'featured' => false], $wooCats); ?>
                    </template>
                </div>
            </div>

            <!-- 5. Featured Products -->
            <div class="tm-hp-panel" data-tm-tab-panel="products" hidden>
                <div class="tm-hp-panel__head">
                    <h3><?php esc_html_e('محصولات پرفروش و تخصصی (متصل به محصولات ووکامرس)', 'top-machine'); ?></h3>
                    <p><?php esc_html_e('محصولات واقعی ووکامرس را انتخاب و مرتب کنید. اگر فهرست خالی باشد، محصولات ویژه یا جدیدترین محصولات منتشرشده ووکامرس به‌صورت خودکار نمایش داده می‌شوند.', 'top-machine'); ?></p>
                </div>
                <div class="tm-hp-grid">
                    <div class="tm-hp-field">
                        <label for="tm_hp_prod_heading"><?php esc_html_e('تیتر بخش', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_prod_heading" name="tm_hp[products][heading]" value="<?php echo esc_attr((string) $products['heading']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_prod_cta"><?php esc_html_e('متن لینک کاتالوگ', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_prod_cta" name="tm_hp[products][cta_label]" value="<?php echo esc_attr((string) $products['cta_label']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_prod_subtitle"><?php esc_html_e('زیرتیتر بخش', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_prod_subtitle" name="tm_hp[products][subtitle]" value="<?php echo esc_attr((string) $products['subtitle']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_prod_count"><?php esc_html_e('حداکثر تعداد محصولات نمایشی (۱ تا ۱۲)', 'top-machine'); ?></label>
                        <input type="number" id="tm_hp_prod_count" min="1" max="12" name="tm_hp[products][count]" value="<?php echo esc_attr((string) $products['count']); ?>" />
                    </div>
                    <div class="tm-hp-field tm-hp-field--full">
                        <label class="tm-inline-check">
                            <input type="checkbox" name="tm_hp[products][show_samples]" value="1" <?php checked((bool) $products['show_samples']); ?> />
                            <span><?php esc_html_e('در صورت غیرفعال بودن ووکامرس یا نبود محصول منتشرشده، محصولات نمونه با برچسب شفاف «محصول نمونه» نمایش داده شوند', 'top-machine'); ?></span>
                        </label>
                    </div>
                </div>

                <h4><?php esc_html_e('انتخاب و مرتب‌سازی محصولات ووکامرس', 'top-machine'); ?></h4>
                <?php if ($wooActive && ! empty($wooProducts)) : ?>
                    <div class="tm-repeater" data-tm-repeater data-tm-product-picker>
                        <div class="tm-product-picker__toolbar">
                            <input type="search" placeholder="<?php esc_attr_e('جستجو در نام محصول...', 'top-machine'); ?>" data-tm-product-filter />
                            <select data-tm-product-select>
                                <option value=""><?php esc_html_e('— انتخاب محصول ووکامرس —', 'top-machine'); ?></option>
                                <?php foreach ($wooProducts as $pid => $plabel) : ?>
                                    <option value="<?php echo esc_attr((string) $pid); ?>"><?php echo esc_html($plabel); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="button button-secondary" data-tm-product-add><?php esc_html_e('+ افزودن به لیست', 'top-machine'); ?></button>
                        </div>

                        <div class="tm-repeater__empty" data-tm-repeater-empty <?php echo ! empty($products['product_ids']) ? 'hidden' : ''; ?>>
                            <?php esc_html_e('محصولی به‌صورت دستی انتخاب نشده است (نمایش خودکار محصولات ویژه یا جدیدترین محصولات ووکامرس فعال است).', 'top-machine'); ?>
                        </div>

                        <div class="tm-repeater__list" data-tm-repeater-list>
                            <?php foreach ($products['product_ids'] as $pid) :
                                $label = $wooProducts[$pid] ?? sprintf('#%d — %s', $pid, get_the_title($pid) ?: __('محصول', 'top-machine'));
                                self::renderSelectedProductRow((int) $pid, $label);
                            endforeach; ?>
                        </div>

                        <template data-tm-repeater-template>
                            <?php self::renderSelectedProductRow(0, ''); ?>
                        </template>
                    </div>
                <?php else : ?>
                    <p class="description">
                        <?php esc_html_e('برای انتخاب محصولات واقعی، ابتدا افزونه ووکامرس را فعال کرده و محصولات خود را منتشر کنید. شناسه‌های ذخیره‌شده قبلی همچنان حفظ می‌شوند.', 'top-machine'); ?>
                    </p>
                    <?php foreach ($products['product_ids'] as $pid) : ?>
                        <input type="hidden" name="tm_hp[products][product_ids][]" value="<?php echo esc_attr((string) $pid); ?>" />
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- 6. Engineering Capabilities -->
            <div class="tm-hp-panel" data-tm-tab-panel="engineering" hidden>
                <div class="tm-hp-panel__head">
                    <h3><?php esc_html_e('توانمندی‌های مهندسی و ساخت', 'top-machine'); ?></h3>
                    <p><?php esc_html_e('متن، تصویر، زیرنویس، دکمه و لیست نکات کلیدی مهندسی را مدیریت کنید.', 'top-machine'); ?></p>
                </div>
                <div class="tm-hp-grid">
                    <div class="tm-hp-field">
                        <label for="tm_hp_eng_kicker"><?php esc_html_e('برچسب بالای تیتر', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_eng_kicker" name="tm_hp[engineering][kicker]" value="<?php echo esc_attr((string) $engineering['kicker']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_eng_heading"><?php esc_html_e('تیتر بخش', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_eng_heading" name="tm_hp[engineering][heading]" value="<?php echo esc_attr((string) $engineering['heading']); ?>" />
                    </div>
                    <div class="tm-hp-field tm-hp-field--full">
                        <label for="tm_hp_eng_desc"><?php esc_html_e('توضیحات', 'top-machine'); ?></label>
                        <textarea id="tm_hp_eng_desc" rows="3" name="tm_hp[engineering][desc]"><?php echo esc_textarea((string) $engineering['desc']); ?></textarea>
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_eng_cta"><?php esc_html_e('متن دکمه', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_eng_cta" name="tm_hp[engineering][cta_label]" value="<?php echo esc_attr((string) $engineering['cta_label']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_eng_url"><?php esc_html_e('لینک دکمه', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_eng_url" dir="ltr" name="tm_hp[engineering][cta_url]" value="<?php echo esc_attr((string) $engineering['cta_url']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label><?php esc_html_e('تصویر بخش توانمندی‌ها', 'top-machine'); ?></label>
                        <?php self::renderMediaPicker('tm_hp[engineering][image_id]', (int) $engineering['image_id']); ?>
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_eng_caption"><?php esc_html_e('زیرنویس اختیاری تصویر', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_eng_caption" name="tm_hp[engineering][image_caption]" value="<?php echo esc_attr((string) $engineering['image_caption']); ?>" />
                    </div>
                </div>

                <h4><?php esc_html_e('فهرست نکات کلیدی توانمندی', 'top-machine'); ?></h4>
                <div class="tm-repeater" data-tm-repeater>
                    <div class="tm-repeater__empty" data-tm-repeater-empty <?php echo ! empty($engineering['points']) ? 'hidden' : ''; ?>>
                        <?php esc_html_e('هیچ نکته‌ای ثبت نشده است.', 'top-machine'); ?>
                    </div>
                    <div class="tm-repeater__list" data-tm-repeater-list>
                        <?php foreach ($engineering['points'] as $pt) : ?>
                            <?php self::renderTextItemRow('tm_hp[engineering][points][]', (string) $pt, __('نکته توانمندی', 'top-machine'), false); ?>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="button button-secondary" data-tm-repeater-add><?php esc_html_e('+ افزودن نکته مهندسی', 'top-machine'); ?></button>
                    <template data-tm-repeater-template>
                        <?php self::renderTextItemRow('tm_hp[engineering][points][]', '', __('نکته توانمندی', 'top-machine'), false); ?>
                    </template>
                </div>
            </div>

            <!-- 7. Cooperation Process -->
            <div class="tm-hp-panel" data-tm-tab-panel="process" hidden>
                <div class="tm-hp-panel__head">
                    <h3><?php esc_html_e('فرآیند همکاری فنی', 'top-machine'); ?></h3>
                    <p><?php esc_html_e('تعداد مراحل دلخواه است و شماره‌گذاری فارسی (۰۱، ۰۲، ...) به‌صورت خودکار بر اساس ترتیب انجام می‌شود.', 'top-machine'); ?></p>
                </div>
                <div class="tm-hp-grid">
                    <div class="tm-hp-field">
                        <label for="tm_hp_proc_kicker"><?php esc_html_e('برچسب بالای تیتر', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_proc_kicker" name="tm_hp[process][kicker]" value="<?php echo esc_attr((string) $process['kicker']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_proc_heading"><?php esc_html_e('تیتر بخش', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_proc_heading" name="tm_hp[process][heading]" value="<?php echo esc_attr((string) $process['heading']); ?>" />
                    </div>
                    <div class="tm-hp-field tm-hp-field--full">
                        <label for="tm_hp_proc_desc"><?php esc_html_e('توضیح کوتاه اختیاری زیر تیتر', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_proc_desc" name="tm_hp[process][description]" value="<?php echo esc_attr((string) $process['description']); ?>" />
                    </div>
                </div>
                <div class="tm-repeater" data-tm-repeater>
                    <div class="tm-repeater__empty" data-tm-repeater-empty <?php echo ! empty($process['steps']) ? 'hidden' : ''; ?>>
                        <?php esc_html_e('هیچ مرحله‌ای تعریف نشده است.', 'top-machine'); ?>
                    </div>
                    <div class="tm-repeater__list" data-tm-repeater-list>
                        <?php foreach ($process['steps'] as $idx => $step) : ?>
                            <?php self::renderProcessStepRow((string) $idx, $step, $iconChoices); ?>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="button button-secondary" data-tm-repeater-add><?php esc_html_e('+ افزودن مرحله جدید', 'top-machine'); ?></button>
                    <template data-tm-repeater-template>
                        <?php self::renderProcessStepRow('__INDEX__', ['icon' => 'consult', 'title' => '', 'desc' => ''], $iconChoices); ?>
                    </template>
                </div>
            </div>

            <!-- 8. About Section -->
            <div class="tm-hp-panel" data-tm-tab-panel="about" hidden>
                <div class="tm-hp-panel__head">
                    <h3><?php esc_html_e('درباره گروه فنی تاپ ماشین', 'top-machine'); ?></h3>
                    <p><?php esc_html_e('پاراگراف‌های معرفی، ارزش‌های محوری برند، تصویر و دکمه اقدام را مدیریت کنید.', 'top-machine'); ?></p>
                </div>
                <div class="tm-hp-grid">
                    <div class="tm-hp-field">
                        <label for="tm_hp_about_kicker"><?php esc_html_e('برچسب بالای تیتر', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_about_kicker" name="tm_hp[about][kicker]" value="<?php echo esc_attr((string) $about['kicker']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_about_heading"><?php esc_html_e('تیتر بخش', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_about_heading" name="tm_hp[about][heading]" value="<?php echo esc_attr((string) $about['heading']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_about_cta"><?php esc_html_e('متن دکمه', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_about_cta" name="tm_hp[about][cta_label]" value="<?php echo esc_attr((string) $about['cta_label']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_about_url"><?php esc_html_e('لینک دکمه', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_about_url" dir="ltr" name="tm_hp[about][cta_url]" value="<?php echo esc_attr((string) $about['cta_url']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label><?php esc_html_e('تصویر کارگاه / مهندسی', 'top-machine'); ?></label>
                        <?php self::renderMediaPicker('tm_hp[about][image_id]', (int) $about['image_id']); ?>
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_about_caption"><?php esc_html_e('زیرنویس اختیاری تصویر', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_about_caption" name="tm_hp[about][image_caption]" value="<?php echo esc_attr((string) $about['image_caption']); ?>" />
                    </div>
                </div>

                <h4><?php esc_html_e('پاراگراف‌های معرفی', 'top-machine'); ?></h4>
                <div class="tm-repeater" data-tm-repeater>
                    <div class="tm-repeater__empty" data-tm-repeater-empty <?php echo ! empty($about['paragraphs']) ? 'hidden' : ''; ?>>
                        <?php esc_html_e('هیچ پاراگرافی ثبت نشده است.', 'top-machine'); ?>
                    </div>
                    <div class="tm-repeater__list" data-tm-repeater-list>
                        <?php foreach ($about['paragraphs'] as $para) : ?>
                            <?php self::renderTextItemRow('tm_hp[about][paragraphs][]', (string) $para, __('پاراگراف', 'top-machine'), true); ?>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="button button-secondary" data-tm-repeater-add><?php esc_html_e('+ افزودن پاراگراف', 'top-machine'); ?></button>
                    <template data-tm-repeater-template>
                        <?php self::renderTextItemRow('tm_hp[about][paragraphs][]', '', __('پاراگراف', 'top-machine'), true); ?>
                    </template>
                </div>

                <h4><?php esc_html_e('ارزش‌های محوری برند', 'top-machine'); ?></h4>
                <div class="tm-repeater" data-tm-repeater>
                    <div class="tm-repeater__empty" data-tm-repeater-empty <?php echo ! empty($about['values']) ? 'hidden' : ''; ?>>
                        <?php esc_html_e('هیچ ارزشی ثبت نشده است.', 'top-machine'); ?>
                    </div>
                    <div class="tm-repeater__list" data-tm-repeater-list>
                        <?php foreach ($about['values'] as $idx => $val) : ?>
                            <?php self::renderAboutValueRow((string) $idx, $val); ?>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="button button-secondary" data-tm-repeater-add><?php esc_html_e('+ افزودن ارزش محوری', 'top-machine'); ?></button>
                    <template data-tm-repeater-template>
                        <?php self::renderAboutValueRow('__INDEX__', ['label' => '', 'highlight' => false]); ?>
                    </template>
                </div>
            </div>

            <!-- 9. Clients Section -->
            <div class="tm-hp-panel" data-tm-tab-panel="clients" hidden>
                <div class="tm-hp-panel__head">
                    <h3><?php esc_html_e('مشتریان و همکاران صنعتی', 'top-machine'); ?></h3>
                    <p><?php esc_html_e('برای حفظ اصالت برند، تا زمانی که حداقل یک لوگوی واقعی از کتابخانه رسانه انتخاب نشود، این بخش در صفحه اصلی به‌صورت خودکار مخفی می‌ماند.', 'top-machine'); ?></p>
                </div>
                <div class="tm-hp-grid">
                    <div class="tm-hp-field">
                        <label for="tm_hp_clients_heading"><?php esc_html_e('تیتر بخش', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_clients_heading" name="tm_hp[clients][heading]" value="<?php echo esc_attr((string) $clients['heading']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_clients_desc"><?php esc_html_e('توضیح کوتاه اختیاری', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_clients_desc" name="tm_hp[clients][description]" value="<?php echo esc_attr((string) $clients['description']); ?>" />
                    </div>
                </div>
                <div class="tm-repeater" data-tm-repeater>
                    <div class="tm-repeater__empty" data-tm-repeater-empty <?php echo ! empty($clients['items']) ? 'hidden' : ''; ?>>
                        <?php esc_html_e('هنوز لوگوی مشتری ثبت نشده است (بخش در سایت مخفی است).', 'top-machine'); ?>
                    </div>
                    <div class="tm-repeater__list" data-tm-repeater-list>
                        <?php foreach ($clients['items'] as $idx => $client) : ?>
                            <?php self::renderClientRow((string) $idx, $client); ?>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="button button-secondary" data-tm-repeater-add><?php esc_html_e('+ افزودن لوگوی مشتری', 'top-machine'); ?></button>
                    <template data-tm-repeater-template>
                        <?php self::renderClientRow('__INDEX__', ['image_id' => 0, 'name' => '']); ?>
                    </template>
                </div>
            </div>

            <!-- 10. Articles Section -->
            <div class="tm-hp-panel" data-tm-tab-panel="articles" hidden>
                <div class="tm-hp-panel__head">
                    <h3><?php esc_html_e('دانش و تازه‌های صنعت بسته‌بندی (نوشته‌های بومی وردپرس)', 'top-machine'); ?></h3>
                    <p><?php esc_html_e('عنوان، تاریخ انتشار، تصویر شاخص و خلاصه مستقیماً از نوشته‌های منتشرشده وردپرس خوانده می‌شوند.', 'top-machine'); ?></p>
                </div>
                <div class="tm-hp-grid">
                    <div class="tm-hp-field">
                        <label for="tm_hp_art_heading"><?php esc_html_e('تیتر بخش', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_art_heading" name="tm_hp[articles][heading]" value="<?php echo esc_attr((string) $articles['heading']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_art_cta"><?php esc_html_e('متن لینک مشاهده همه مقالات', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_art_cta" name="tm_hp[articles][cta_label]" value="<?php echo esc_attr((string) $articles['cta_label']); ?>" />
                    </div>
                    <div class="tm-hp-field tm-hp-field--full">
                        <label for="tm_hp_art_subtitle"><?php esc_html_e('زیرتیتر بخش', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_art_subtitle" name="tm_hp[articles][subtitle]" value="<?php echo esc_attr((string) $articles['subtitle']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_art_count"><?php esc_html_e('تعداد مقالات نمایشی (۱ تا ۱۲)', 'top-machine'); ?></label>
                        <input type="number" id="tm_hp_art_count" min="1" max="12" name="tm_hp[articles][count]" value="<?php echo esc_attr((string) $articles['count']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_art_order"><?php esc_html_e('ترتیب نمایش مقالات', 'top-machine'); ?></label>
                        <select id="tm_hp_art_order" name="tm_hp[articles][orderby]">
                            <option value="date_desc" <?php selected($articles['orderby'], 'date_desc'); ?>><?php esc_html_e('جدیدترین‌ها ابتدا', 'top-machine'); ?></option>
                            <option value="date_asc" <?php selected($articles['orderby'], 'date_asc'); ?>><?php esc_html_e('قدیمی‌ترین‌ها ابتدا', 'top-machine'); ?></option>
                            <option value="modified_desc" <?php selected($articles['orderby'], 'modified_desc'); ?>><?php esc_html_e('آخرین بروزرسانی', 'top-machine'); ?></option>
                            <option value="title_asc" <?php selected($articles['orderby'], 'title_asc'); ?>><?php esc_html_e('مرتب‌سازی الفبایی عنوان', 'top-machine'); ?></option>
                        </select>
                    </div>
                    <div class="tm-hp-field tm-hp-field--full">
                        <label for="tm_hp_art_cat"><?php esc_html_e('فیلتر دسته‌بندی نوشته‌ها (اختیاری)', 'top-machine'); ?></label>
                        <select id="tm_hp_art_cat" name="tm_hp[articles][category_id]">
                            <option value="0"><?php esc_html_e('همه دسته‌بندی‌ها', 'top-machine'); ?></option>
                            <?php if (is_array($wpPostCats)) : ?>
                                <?php foreach ($wpPostCats as $wpCat) : ?>
                                    <option value="<?php echo esc_attr((string) $wpCat->term_id); ?>" <?php selected((int) $articles['category_id'], (int) $wpCat->term_id); ?>>
                                        <?php echo esc_html($wpCat->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="tm-hp-field tm-hp-field--full">
                        <label class="tm-inline-check">
                            <input type="checkbox" name="tm_hp[articles][show_topics]" value="1" <?php checked((bool) $articles['show_topics']); ?> />
                            <span><?php esc_html_e('در نبود نوشته منتشرشده، ۳ سرفصل پیشنهادی با برچسب شفاف «موضوع پیشنهادی تحریریه» نمایش داده شود', 'top-machine'); ?></span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- 11. Final CTA -->
            <div class="tm-hp-panel" data-tm-tab-panel="final_cta" hidden>
                <div class="tm-hp-panel__head">
                    <h3><?php esc_html_e('بخش فراخوان پایانی (CTA)', 'top-machine'); ?></h3>
                    <p><?php esc_html_e('شماره تماس مستقیم، ساعات پاسخگویی و لینک واتساپ به‌صورت خودکار از «تنظیمات سراسری تاپ ماشین» خوانده می‌شوند.', 'top-machine'); ?></p>
                </div>
                <div class="tm-hp-grid">
                    <div class="tm-hp-field tm-hp-field--full">
                        <label for="tm_hp_cta_heading"><?php esc_html_e('تیتر فراخوان پایانی', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_cta_heading" name="tm_hp[final_cta][heading]" value="<?php echo esc_attr((string) $finalCta['heading']); ?>" />
                    </div>
                    <div class="tm-hp-field tm-hp-field--full">
                        <label for="tm_hp_cta_desc"><?php esc_html_e('توضیحات', 'top-machine'); ?></label>
                        <textarea id="tm_hp_cta_desc" rows="2" name="tm_hp[final_cta][description]"><?php echo esc_textarea((string) $finalCta['description']); ?></textarea>
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_cta_p_label"><?php esc_html_e('متن دکمه اول (نارنجی)', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_cta_p_label" name="tm_hp[final_cta][primary_label]" value="<?php echo esc_attr((string) $finalCta['primary_label']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_cta_p_url"><?php esc_html_e('مقصد دکمه اول (خالی = تماس تلفنی مستقیم)', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_cta_p_url" dir="ltr" name="tm_hp[final_cta][primary_url]" value="<?php echo esc_attr((string) $finalCta['primary_url']); ?>" placeholder="<?php esc_attr_e('خالی = شماره تلفن سراسری', 'top-machine'); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_cta_s_label"><?php esc_html_e('متن دکمه دوم', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_cta_s_label" name="tm_hp[final_cta][secondary_label]" value="<?php echo esc_attr((string) $finalCta['secondary_label']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_cta_s_url"><?php esc_html_e('مقصد دکمه دوم (خالی = صفحه محصولات)', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_cta_s_url" dir="ltr" name="tm_hp[final_cta][secondary_url]" value="<?php echo esc_attr((string) $finalCta['secondary_url']); ?>" placeholder="<?php esc_attr_e('خالی = کاتالوگ محصولات', 'top-machine'); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label for="tm_hp_cta_c_label"><?php esc_html_e('متن دکمه فرم مشاوره', 'top-machine'); ?></label>
                        <input type="text" id="tm_hp_cta_c_label" name="tm_hp[final_cta][consultation_label]" value="<?php echo esc_attr((string) $finalCta['consultation_label']); ?>" />
                    </div>
                    <div class="tm-hp-field">
                        <label><?php esc_html_e('گزینه‌های نمایشی', 'top-machine'); ?></label>
                        <label class="tm-inline-check">
                            <input type="checkbox" name="tm_hp[final_cta][show_consultation_btn]" value="1" <?php checked((bool) $finalCta['show_consultation_btn']); ?> />
                            <span><?php esc_html_e('نمایش دکمه ثبت فرم مشاوره', 'top-machine'); ?></span>
                        </label>
                        <label class="tm-inline-check">
                            <input type="checkbox" name="tm_hp[final_cta][show_whatsapp]" value="1" <?php checked((bool) $finalCta['show_whatsapp']); ?> />
                            <span><?php esc_html_e('نمایش دکمه واتساپ (در صورت ثبت لینک در تنظیمات سراسری)', 'top-machine'); ?></span>
                        </label>
                        <label class="tm-inline-check">
                            <input type="checkbox" name="tm_hp[final_cta][show_direct_contact]" value="1" <?php checked((bool) $finalCta['show_direct_contact']); ?> />
                            <span><?php esc_html_e('نمایش باکس شماره تماس مستقیم و ساعات پاسخگویی', 'top-machine'); ?></span>
                        </label>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    public static function saveMetaBox(int $postId, \WP_Post $post): void
    {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (wp_is_post_revision($postId) || wp_is_post_autosave($postId)) {
            return;
        }
        if ($post->post_type !== 'page' || ! HomepageRepository::isFrontPagePost($postId)) {
            return;
        }
        $rawNonce = isset($_POST[self::NONCE_FIELD]) && is_string($_POST[self::NONCE_FIELD]) ? $_POST[self::NONCE_FIELD] : '';
        if ($rawNonce === '' || ! wp_verify_nonce(sanitize_text_field(wp_unslash($rawNonce)), self::NONCE_ACTION)) {
            return;
        }
        if (! current_user_can('edit_page', $postId)) {
            return;
        }

        $raw = isset($_POST['tm_hp']) && is_array($_POST['tm_hp']) ? wp_unslash($_POST['tm_hp']) : [];

        $map = [
            'sections'    => HomepageRepository::META_SECTIONS,
            'hero'        => HomepageRepository::META_HERO,
            'advantages'  => HomepageRepository::META_ADVANTAGES,
            'categories'  => HomepageRepository::META_CATEGORIES,
            'products'    => HomepageRepository::META_PRODUCTS,
            'engineering' => HomepageRepository::META_ENGINEERING,
            'process'     => HomepageRepository::META_PROCESS,
            'about'       => HomepageRepository::META_ABOUT,
            'clients'     => HomepageRepository::META_CLIENTS,
            'articles'    => HomepageRepository::META_ARTICLES,
            'final_cta'   => HomepageRepository::META_FINAL_CTA,
        ];

        foreach ($map as $sectionKey => $metaKey) {
            $sectionPayload = isset($raw[$sectionKey]) && is_array($raw[$sectionKey]) ? $raw[$sectionKey] : [];
            $sanitized      = HomepageRepository::sanitizeMetaByKey($metaKey, $sectionPayload);
            update_post_meta($postId, $metaKey, $sanitized);
        }

        update_post_meta($postId, HomepageMigrator::MIGRATION_FLAG, '1');
    }

    /**
     * @param array<string, mixed> $item
     * @param array<string, string> $iconChoices
     */
    private static function renderTrustItemRow(string $idx, array $item, array $iconChoices): void
    {
        ?>
        <div class="tm-repeater__item" data-tm-repeater-item>
            <div class="tm-repeater__bar">
                <span class="tm-repeater__title"><?php esc_html_e('شاخص اعتماد', 'top-machine'); ?> #<span data-tm-repeater-index></span></span>
                <div class="tm-repeater__controls">
                    <button type="button" class="button" data-tm-repeater-up>↑</button>
                    <button type="button" class="button" data-tm-repeater-down>↓</button>
                    <button type="button" class="button tm-repeater__remove" data-tm-repeater-remove><?php esc_html_e('حذف', 'top-machine'); ?></button>
                </div>
            </div>
            <div class="tm-hp-grid">
                <div class="tm-hp-field">
                    <label><?php esc_html_e('عنوان کوتاه (Label)', 'top-machine'); ?></label>
                    <input type="text" name="tm_hp[hero][trust_items][<?php echo esc_attr($idx); ?>][label]" value="<?php echo esc_attr((string) ($item['label'] ?? '')); ?>" />
                </div>
                <div class="tm-hp-field">
                    <label><?php esc_html_e('مقدار شاخص (Value)', 'top-machine'); ?></label>
                    <input type="text" name="tm_hp[hero][trust_items][<?php echo esc_attr($idx); ?>][value]" value="<?php echo esc_attr((string) ($item['value'] ?? '')); ?>" />
                </div>
                <div class="tm-hp-field">
                    <label><?php esc_html_e('توضیح تکمیلی (اختیاری)', 'top-machine'); ?></label>
                    <input type="text" name="tm_hp[hero][trust_items][<?php echo esc_attr($idx); ?>][description]" value="<?php echo esc_attr((string) ($item['description'] ?? '')); ?>" />
                </div>
                <div class="tm-hp-field">
                    <label><?php esc_html_e('آیکون (اختیاری)', 'top-machine'); ?></label>
                    <select name="tm_hp[hero][trust_items][<?php echo esc_attr($idx); ?>][icon]">
                        <option value=""><?php esc_html_e('بدون آیکون', 'top-machine'); ?></option>
                        <?php foreach ($iconChoices as $iconKey => $iconLabel) : ?>
                            <option value="<?php echo esc_attr($iconKey); ?>" <?php selected((string) ($item['icon'] ?? ''), $iconKey); ?>>
                                <?php echo esc_html($iconLabel); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * @param array<string, mixed> $item
     * @param array<string, string> $iconChoices
     */
    private static function renderAdvantageRow(string $idx, array $item, array $iconChoices): void
    {
        ?>
        <div class="tm-repeater__item" data-tm-repeater-item>
            <div class="tm-repeater__bar">
                <span class="tm-repeater__title"><?php esc_html_e('مزیت رقابتی', 'top-machine'); ?> #<span data-tm-repeater-index></span></span>
                <div class="tm-repeater__controls">
                    <button type="button" class="button" data-tm-repeater-up>↑</button>
                    <button type="button" class="button" data-tm-repeater-down>↓</button>
                    <button type="button" class="button tm-repeater__remove" data-tm-repeater-remove><?php esc_html_e('حذف', 'top-machine'); ?></button>
                </div>
            </div>
            <div class="tm-hp-grid">
                <div class="tm-hp-field">
                    <label><?php esc_html_e('عنوان مزیت', 'top-machine'); ?></label>
                    <input type="text" name="tm_hp[advantages][items][<?php echo esc_attr($idx); ?>][title]" value="<?php echo esc_attr((string) ($item['title'] ?? '')); ?>" />
                </div>
                <div class="tm-hp-field">
                    <label><?php esc_html_e('آیکون', 'top-machine'); ?></label>
                    <select name="tm_hp[advantages][items][<?php echo esc_attr($idx); ?>][icon]">
                        <?php foreach ($iconChoices as $iconKey => $iconLabel) : ?>
                            <option value="<?php echo esc_attr($iconKey); ?>" <?php selected((string) ($item['icon'] ?? 'compass'), $iconKey); ?>>
                                <?php echo esc_html($iconLabel); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="tm-hp-field tm-hp-field--full">
                    <label><?php esc_html_e('توضیح کوتاه', 'top-machine'); ?></label>
                    <input type="text" name="tm_hp[advantages][items][<?php echo esc_attr($idx); ?>][desc]" value="<?php echo esc_attr((string) ($item['desc'] ?? '')); ?>" />
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * @param array<string, mixed> $item
     * @param array<int, string>   $wooCats
     */
    private static function renderCategoryRow(string $idx, array $item, array $wooCats): void
    {
        ?>
        <div class="tm-repeater__item" data-tm-repeater-item>
            <div class="tm-repeater__bar">
                <span class="tm-repeater__title"><?php esc_html_e('کارت دسته‌بندی', 'top-machine'); ?> #<span data-tm-repeater-index></span></span>
                <div class="tm-repeater__controls">
                    <button type="button" class="button" data-tm-repeater-up>↑</button>
                    <button type="button" class="button" data-tm-repeater-down>↓</button>
                    <button type="button" class="button tm-repeater__remove" data-tm-repeater-remove><?php esc_html_e('حذف', 'top-machine'); ?></button>
                </div>
            </div>
            <input type="hidden" name="tm_hp[categories][items][<?php echo esc_attr($idx); ?>][slug]" value="<?php echo esc_attr((string) ($item['slug'] ?? '')); ?>" />
            <input type="hidden" name="tm_hp[categories][items][<?php echo esc_attr($idx); ?>][fallback_img]" value="<?php echo esc_attr((string) ($item['fallback_img'] ?? '')); ?>" />
            <div class="tm-hp-grid">
                <?php if (! empty($wooCats)) : ?>
                    <div class="tm-hp-field tm-hp-field--full">
                        <label><?php esc_html_e('دسته‌بندی واقعی ووکامرس (منبع اصلی)', 'top-machine'); ?></label>
                        <select name="tm_hp[categories][items][<?php echo esc_attr($idx); ?>][term_id]">
                            <option value="0"><?php esc_html_e('— انتخاب دسته‌بندی ووکامرس —', 'top-machine'); ?></option>
                            <?php foreach ($wooCats as $termId => $termLabel) : ?>
                                <option value="<?php echo esc_attr((string) $termId); ?>" <?php selected((int) ($item['term_id'] ?? 0), (int) $termId); ?>>
                                    <?php echo esc_html($termLabel); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else : ?>
                    <input type="hidden" name="tm_hp[categories][items][<?php echo esc_attr($idx); ?>][term_id]" value="<?php echo esc_attr((string) absint($item['term_id'] ?? 0)); ?>" />
                <?php endif; ?>
                <div class="tm-hp-field">
                    <label><?php esc_html_e('عنوان سفارشی (اختیاری — خالی = نام دسته ووکامرس)', 'top-machine'); ?></label>
                    <input type="text" name="tm_hp[categories][items][<?php echo esc_attr($idx); ?>][title]" value="<?php echo esc_attr((string) ($item['title'] ?? '')); ?>" />
                </div>
                <div class="tm-hp-field">
                    <label><?php esc_html_e('لینک مقصد سفارشی (اختیاری — خالی = لینک ووکامرس)', 'top-machine'); ?></label>
                    <input type="text" dir="ltr" name="tm_hp[categories][items][<?php echo esc_attr($idx); ?>][url]" value="<?php echo esc_attr((string) ($item['url'] ?? '')); ?>" />
                </div>
                <div class="tm-hp-field tm-hp-field--full">
                    <label><?php esc_html_e('توضیح سفارشی (اختیاری — خالی = توضیح دسته ووکامرس)', 'top-machine'); ?></label>
                    <input type="text" name="tm_hp[categories][items][<?php echo esc_attr($idx); ?>][description]" value="<?php echo esc_attr((string) ($item['description'] ?? '')); ?>" />
                </div>
                <div class="tm-hp-field">
                    <label><?php esc_html_e('تصویر سفارشی (اختیاری — خالی = تصویر دسته ووکامرس)', 'top-machine'); ?></label>
                    <?php self::renderMediaPicker('tm_hp[categories][items][' . $idx . '][image_id]', (int) ($item['image_id'] ?? 0)); ?>
                </div>
                <div class="tm-hp-field">
                    <label><?php esc_html_e('نحوه نمایش در چیدمان بنتو', 'top-machine'); ?></label>
                    <label class="tm-inline-check">
                        <input type="checkbox" name="tm_hp[categories][items][<?php echo esc_attr($idx); ?>][featured]" value="1" <?php checked(! empty($item['featured'])); ?> />
                        <span><?php esc_html_e('نمایش به‌صورت کارت عریض (برجسته)', 'top-machine'); ?></span>
                    </label>
                </div>
            </div>
        </div>
        <?php
    }

    private static function renderSelectedProductRow(int $productId, string $label): void
    {
        ?>
        <div class="tm-section-row" data-tm-repeater-item>
            <div class="tm-section-row__info">
                <input type="hidden" name="tm_hp[products][product_ids][]" value="<?php echo esc_attr($productId > 0 ? (string) $productId : ''); ?>" data-tm-product-id-input />
                <strong data-tm-product-label><?php echo esc_html($label); ?></strong>
            </div>
            <div class="tm-repeater__controls">
                <button type="button" class="button" data-tm-repeater-up>↑</button>
                <button type="button" class="button" data-tm-repeater-down>↓</button>
                <button type="button" class="button tm-repeater__remove" data-tm-repeater-remove><?php esc_html_e('حذف', 'top-machine'); ?></button>
            </div>
        </div>
        <?php
    }

    /**
     * @param array<string, mixed> $step
     * @param array<string, string> $iconChoices
     */
    private static function renderProcessStepRow(string $idx, array $step, array $iconChoices): void
    {
        ?>
        <div class="tm-repeater__item" data-tm-repeater-item>
            <div class="tm-repeater__bar">
                <span class="tm-repeater__title"><?php esc_html_e('مرحله', 'top-machine'); ?> #<span data-tm-repeater-index></span></span>
                <div class="tm-repeater__controls">
                    <button type="button" class="button" data-tm-repeater-up>↑</button>
                    <button type="button" class="button" data-tm-repeater-down>↓</button>
                    <button type="button" class="button tm-repeater__remove" data-tm-repeater-remove><?php esc_html_e('حذف', 'top-machine'); ?></button>
                </div>
            </div>
            <div class="tm-hp-grid">
                <div class="tm-hp-field">
                    <label><?php esc_html_e('عنوان مرحله', 'top-machine'); ?></label>
                    <input type="text" name="tm_hp[process][steps][<?php echo esc_attr($idx); ?>][title]" value="<?php echo esc_attr((string) ($step['title'] ?? '')); ?>" />
                </div>
                <div class="tm-hp-field">
                    <label><?php esc_html_e('آیکون', 'top-machine'); ?></label>
                    <select name="tm_hp[process][steps][<?php echo esc_attr($idx); ?>][icon]">
                        <?php foreach ($iconChoices as $iconKey => $iconLabel) : ?>
                            <option value="<?php echo esc_attr($iconKey); ?>" <?php selected((string) ($step['icon'] ?? 'consult'), $iconKey); ?>>
                                <?php echo esc_html($iconLabel); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="tm-hp-field tm-hp-field--full">
                    <label><?php esc_html_e('توضیح مرحله', 'top-machine'); ?></label>
                    <input type="text" name="tm_hp[process][steps][<?php echo esc_attr($idx); ?>][desc]" value="<?php echo esc_attr((string) ($step['desc'] ?? '')); ?>" />
                </div>
            </div>
        </div>
        <?php
    }

    private static function renderTextItemRow(string $name, string $value, string $titleLabel, bool $isTextarea): void
    {
        ?>
        <div class="tm-repeater__item" data-tm-repeater-item>
            <div class="tm-repeater__bar">
                <span class="tm-repeater__title"><?php echo esc_html($titleLabel); ?> #<span data-tm-repeater-index></span></span>
                <div class="tm-repeater__controls">
                    <button type="button" class="button" data-tm-repeater-up>↑</button>
                    <button type="button" class="button" data-tm-repeater-down>↓</button>
                    <button type="button" class="button tm-repeater__remove" data-tm-repeater-remove><?php esc_html_e('حذف', 'top-machine'); ?></button>
                </div>
            </div>
            <div class="tm-hp-field">
                <?php if ($isTextarea) : ?>
                    <textarea rows="3" name="<?php echo esc_attr($name); ?>"><?php echo esc_textarea($value); ?></textarea>
                <?php else : ?>
                    <input type="text" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>" />
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * @param array<string, mixed> $val
     */
    private static function renderAboutValueRow(string $idx, array $val): void
    {
        ?>
        <div class="tm-repeater__item" data-tm-repeater-item>
            <div class="tm-repeater__bar">
                <span class="tm-repeater__title"><?php esc_html_e('ارزش محوری', 'top-machine'); ?> #<span data-tm-repeater-index></span></span>
                <div class="tm-repeater__controls">
                    <button type="button" class="button" data-tm-repeater-up>↑</button>
                    <button type="button" class="button" data-tm-repeater-down>↓</button>
                    <button type="button" class="button tm-repeater__remove" data-tm-repeater-remove><?php esc_html_e('حذف', 'top-machine'); ?></button>
                </div>
            </div>
            <div class="tm-hp-grid">
                <div class="tm-hp-field">
                    <label><?php esc_html_e('عنوان ارزش', 'top-machine'); ?></label>
                    <input type="text" name="tm_hp[about][values][<?php echo esc_attr($idx); ?>][label]" value="<?php echo esc_attr((string) ($val['label'] ?? '')); ?>" />
                </div>
                <div class="tm-hp-field">
                    <label><?php esc_html_e('سبک نمایش', 'top-machine'); ?></label>
                    <label class="tm-inline-check">
                        <input type="checkbox" name="tm_hp[about][values][<?php echo esc_attr($idx); ?>][highlight]" value="1" <?php checked(! empty($val['highlight'])); ?> />
                        <span><?php esc_html_e('برجسته‌سازی با رنگ نارنجی برند', 'top-machine'); ?></span>
                    </label>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * @param array<string, mixed> $client
     */
    private static function renderClientRow(string $idx, array $client): void
    {
        ?>
        <div class="tm-repeater__item" data-tm-repeater-item>
            <div class="tm-repeater__bar">
                <span class="tm-repeater__title"><?php esc_html_e('لوگوی همکار', 'top-machine'); ?> #<span data-tm-repeater-index></span></span>
                <div class="tm-repeater__controls">
                    <button type="button" class="button" data-tm-repeater-up>↑</button>
                    <button type="button" class="button" data-tm-repeater-down>↓</button>
                    <button type="button" class="button tm-repeater__remove" data-tm-repeater-remove><?php esc_html_e('حذف', 'top-machine'); ?></button>
                </div>
            </div>
            <div class="tm-hp-grid">
                <div class="tm-hp-field">
                    <label><?php esc_html_e('تصویر لوگو (از کتابخانه رسانه)', 'top-machine'); ?></label>
                    <?php self::renderMediaPicker('tm_hp[clients][items][' . $idx . '][image_id]', (int) ($client['image_id'] ?? 0), true); ?>
                </div>
                <div class="tm-hp-field">
                    <label><?php esc_html_e('نام شرکت / کارخانه (اختیاری — برای متن جایگزین تصویر)', 'top-machine'); ?></label>
                    <input type="text" name="tm_hp[clients][items][<?php echo esc_attr($idx); ?>][name]" value="<?php echo esc_attr((string) ($client['name'] ?? '')); ?>" />
                </div>
            </div>
        </div>
        <?php
    }

    private static function renderMediaPicker(string $name, int $attachmentId, bool $isLogo = false): void
    {
        $thumbUrl = $attachmentId > 0 ? (string) wp_get_attachment_image_url($attachmentId, 'thumbnail') : '';
        ?>
        <div class="tm-media-picker" data-tm-media-picker>
            <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr((string) $attachmentId); ?>" data-tm-media-input />
            <div class="tm-media-picker__preview <?php echo $isLogo ? 'tm-media-picker__preview--logo' : ''; ?>" data-tm-media-preview>
                <?php if ($thumbUrl !== '') : ?>
                    <img src="<?php echo esc_url($thumbUrl); ?>" alt="" width="96" height="72" />
                <?php endif; ?>
            </div>
            <button type="button" class="button" data-tm-media-select><?php esc_html_e('انتخاب تصویر', 'top-machine'); ?></button>
            <button type="button" class="button" data-tm-media-clear><?php esc_html_e('حذف', 'top-machine'); ?></button>
        </div>
        <?php
    }

    /**
     * @return array<int, string>
     */
    private static function getWooCategoryOptions(): array
    {
        if (! CatalogService::isWooCommerceActive() || ! taxonomy_exists('product_cat')) {
            return [];
        }

        $terms = get_terms([
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
            'exclude'    => [(int) get_option('default_product_cat', 0)],
        ]);

        if (! is_array($terms)) {
            return [];
        }

        $out = [];
        foreach ($terms as $term) {
            if ($term instanceof \WP_Term) {
                $out[(int) $term->term_id] = sprintf('%s (%d)', $term->name, (int) $term->count);
            }
        }
        return $out;
    }

    /**
     * @return array<int, string>
     */
    private static function getWooProductOptions(): array
    {
        if (! CatalogService::isWooCommerceActive()) {
            return [];
        }

        $products = wc_get_products([
            'status'  => 'publish',
            'limit'   => 200,
            'orderby' => 'title',
            'order'   => 'ASC',
            'return'  => 'objects',
        ]);

        if (! is_array($products)) {
            return [];
        }

        $out = [];
        foreach ($products as $prod) {
            if ($prod instanceof \WC_Product) {
                $out[$prod->get_id()] = sprintf('%s (#%d)', $prod->get_name(), $prod->get_id());
            }
        }
        return $out;
    }
}
