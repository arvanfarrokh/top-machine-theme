<?php
/**
 * Top Machine — Multi-Column Deep Navy Footer & Functional Inquiry Modal.
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

$brandName    = (string) tm_option('brand_name', 'گروه فنی تاپ ماشین');
$brandEn      = (string) tm_option('brand_name_en', 'Top Machine');
$slogan       = (string) tm_option('brand_slogan', 'تخصص متعهدانه');
$footerIntro  = (string) tm_option('footer_intro', '');
$phone        = (string) tm_option('contact_phone', '09124197921');
$telUri       = tm_build_tel_uri($phone);
$email        = (string) tm_option('contact_email', 'Tpmchn@gmail.com');
$address      = (string) tm_option('contact_address', '');
$hours        = (string) tm_option('contact_hours', '');
$copyright    = (string) tm_option('footer_copyright', '');
$whatsappUrl  = trim((string) tm_option('whatsapp_url', ''));
$telegramUrl  = trim((string) tm_option('telegram_url', ''));
$instagramUrl = trim((string) tm_option('instagram_url', ''));
$productsUrl  = tm_get_products_url();

$defaultFooterProducts = [
    'دستگاه چسب‌زن کارتن اتوماتیک',
    'دستگاه چسب‌زن سه موتوره',
    'دستگاه چسب‌زن دو موتوره',
    'دربند بطری اتوماتیک',
    'ردیف‌کن بطری',
    'میز ترافیک گردان',
];
?>
    <footer class="tm-footer" role="contentinfo">
        <div class="tm-container">
            <div class="tm-footer__grid">
                <!-- Column 1: Company Introduction -->
                <div class="tm-footer__col tm-footer__brand-col">
                    <a class="tm-brand__link tm-brand__link--light" href="<?php echo esc_url(home_url('/')); ?>">
                        <span class="tm-brand__mark tm-brand__mark--orange" aria-hidden="true">TM</span>
                        <span class="tm-brand__text">
                            <span class="tm-brand__title"><?php echo esc_html($brandName); ?></span>
                            <span class="tm-brand__en" dir="ltr"><?php echo esc_html($brandEn); ?></span>
                        </span>
                    </a>

                    <?php if ($footerIntro !== '') : ?>
                        <p class="tm-footer__intro"><?php echo esc_html($footerIntro); ?></p>
                    <?php endif; ?>

                    <?php if ($slogan !== '') : ?>
                        <p class="tm-footer__slogan">
                            <span><?php esc_html_e('شعار مجموعه:', 'top-machine'); ?></span>
                            <strong>«<?php echo esc_html($slogan); ?>»</strong>
                        </p>
                    <?php endif; ?>

                    <?php if ($whatsappUrl !== '' || $telegramUrl !== '' || $instagramUrl !== '') : ?>
                        <div class="tm-footer__socials" aria-label="<?php esc_attr_e('شبکه‌های اجتماعی', 'top-machine'); ?>">
                            <?php if ($whatsappUrl !== '') : ?>
                                <a class="tm-footer__social" href="<?php echo esc_url($whatsappUrl); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e('واتساپ', 'top-machine'); ?>">
                                    <?php echo tm_icon('whatsapp', 18); ?>
                                </a>
                            <?php endif; ?>
                            <?php if ($telegramUrl !== '') : ?>
                                <a class="tm-footer__social" href="<?php echo esc_url($telegramUrl); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e('تلگرام', 'top-machine'); ?>">
                                    <?php echo tm_icon('telegram', 18); ?>
                                </a>
                            <?php endif; ?>
                            <?php if ($instagramUrl !== '') : ?>
                                <a class="tm-footer__social" href="<?php echo esc_url($instagramUrl); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e('اینستاگرام', 'top-machine'); ?>">
                                    <?php echo tm_icon('instagram', 18); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Column 2: Quick Links -->
                <div class="tm-footer__col">
                    <h2 class="tm-footer__heading"><?php esc_html_e('دسترسی سریع', 'top-machine'); ?></h2>
                    <?php
                    if (has_nav_menu('footer_quick')) {
                        wp_nav_menu([
                            'theme_location' => 'footer_quick',
                            'container'      => false,
                            'menu_class'     => 'tm-footer__list',
                            'depth'          => 1,
                        ]);
                    } else {
                        ?>
                        <ul class="tm-footer__list">
                            <li><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('صفحه اصلی', 'top-machine'); ?></a></li>
                            <li><a href="<?php echo esc_url($productsUrl); ?>"><?php esc_html_e('محصولات', 'top-machine'); ?></a></li>
                            <li><a href="<?php echo esc_url(tm_resolve_nav_url((string) tm_option('nav_services_url', '#tm-engineering'), '#tm-engineering')); ?>"><?php esc_html_e('خدمات', 'top-machine'); ?></a></li>
                            <li><a href="<?php echo esc_url(tm_resolve_nav_url((string) tm_option('nav_about_url', '#tm-about'), '#tm-about')); ?>"><?php esc_html_e('درباره ما', 'top-machine'); ?></a></li>
                            <li><a href="<?php echo esc_url(tm_resolve_nav_url((string) tm_option('nav_contact_url', '#tm-cta'), '#tm-cta')); ?>"><?php esc_html_e('تماس با ما', 'top-machine'); ?></a></li>
                        </ul>
                        <?php
                    }
                    ?>
                </div>

                <!-- Column 3: Industrial Products -->
                <div class="tm-footer__col">
                    <h2 class="tm-footer__heading"><?php esc_html_e('محصولات', 'top-machine'); ?></h2>
                    <?php
                    if (has_nav_menu('footer_products')) {
                        wp_nav_menu([
                            'theme_location' => 'footer_products',
                            'container'      => false,
                            'menu_class'     => 'tm-footer__list',
                            'depth'          => 1,
                        ]);
                    } else {
                        ?>
                        <ul class="tm-footer__list">
                            <?php foreach ($defaultFooterProducts as $prodName) : ?>
                                <li><a href="<?php echo esc_url($productsUrl); ?>"><?php echo esc_html($prodName); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php
                    }
                    ?>
                </div>

                <!-- Column 4: Contact Information -->
                <div class="tm-footer__col">
                    <h2 class="tm-footer__heading"><?php esc_html_e('اطلاعات تماس', 'top-machine'); ?></h2>
                    <ul class="tm-footer__contact">
                        <?php if ($phone !== '') : ?>
                            <li>
                                <span class="tm-footer__contact-label"><?php esc_html_e('تلفن مدیریت:', 'top-machine'); ?></span>
                                <a class="tm-footer__contact-val tm-latin-num" dir="ltr" href="<?php echo esc_url($telUri); ?>">
                                    <?php echo esc_html($phone); ?>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($email !== '') : ?>
                            <li>
                                <span class="tm-footer__contact-label"><?php esc_html_e('ایمیل:', 'top-machine'); ?></span>
                                <a class="tm-footer__contact-val tm-latin-num" dir="ltr" href="<?php echo esc_url('mailto:' . $email); ?>">
                                    <?php echo esc_html($email); ?>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($address !== '') : ?>
                            <li>
                                <span class="tm-footer__contact-label"><?php esc_html_e('آدرس:', 'top-machine'); ?></span>
                                <span class="tm-footer__contact-val"><?php echo esc_html($address); ?></span>
                            </li>
                        <?php endif; ?>

                        <?php if ($hours !== '') : ?>
                            <li>
                                <span class="tm-footer__contact-label"><?php esc_html_e('ساعات پاسخگویی:', 'top-machine'); ?></span>
                                <span class="tm-footer__contact-val"><?php echo esc_html($hours); ?></span>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <div class="tm-footer__bottom">
                <p class="tm-footer__copy"><?php echo esc_html($copyright); ?></p>
                <div class="tm-footer__bottom-links">
                    <?php if (function_exists('get_privacy_policy_url') && get_privacy_policy_url() !== '') : ?>
                        <a href="<?php echo esc_url(get_privacy_policy_url()); ?>"><?php esc_html_e('حریم خصوصی', 'top-machine'); ?></a>
                    <?php endif; ?>
                    <a href="#tm-inquiry" data-tm-open-inquiry="consultation" data-tm-inquiry-subject=""><?php esc_html_e('درخواست مشاوره فنی', 'top-machine'); ?></a>
                </div>
            </div>
        </div>
    </footer>
</div><!-- .tm-site -->

<!-- Accessible Consultation & Price Inquiry Modal -->
<div id="tm-inquiry-modal" class="tm-modal" hidden data-tm-inquiry-modal>
    <div class="tm-modal__backdrop" data-tm-modal-close></div>
    <div class="tm-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="tm-inquiry-title">
        <div class="tm-modal__head">
            <div>
                <h2 id="tm-inquiry-title" class="tm-modal__title" data-tm-modal-title>
                    <?php esc_html_e('درخواست مشاوره تخصصی خط بسته‌بندی', 'top-machine'); ?>
                </h2>
                <p class="tm-modal__subtitle">
                    <?php esc_html_e('مشخصات تماس و نیاز خط تولید خود را وارد کنید تا کارشناسان تاپ ماشین با شما ارتباط بگیرند.', 'top-machine'); ?>
                </p>
            </div>
            <button type="button" class="tm-icon-btn" aria-label="<?php esc_attr_e('بستن فرم', 'top-machine'); ?>" data-tm-modal-close>
                <?php echo tm_icon('close', 20); ?>
            </button>
        </div>

        <form class="tm-inquiry-form" data-tm-inquiry-form novalidate>
            <input type="hidden" name="inquiry_type" value="consultation" data-tm-inquiry-type />
            <div class="screen-reader-text" aria-hidden="true">
                <label for="tm_hp_website">Website</label>
                <input type="text" id="tm_hp_website" name="tm_hp_website" tabindex="-1" autocomplete="off" value="" />
            </div>

            <div class="tm-form-grid">
                <div class="tm-field">
                    <label for="tm_full_name"><?php esc_html_e('نام و نام خانوادگی *', 'top-machine'); ?></label>
                    <input type="text" id="tm_full_name" name="full_name" required autocomplete="name" placeholder="<?php esc_attr_e('مثال: مهندس رضایی', 'top-machine'); ?>" />
                </div>
                <div class="tm-field">
                    <label for="tm_phone"><?php esc_html_e('شماره تماس *', 'top-machine'); ?></label>
                    <input type="tel" id="tm_phone" name="phone" required dir="ltr" autocomplete="tel" placeholder="0912XXXXXXX" />
                </div>
            </div>

            <div class="tm-form-grid">
                <div class="tm-field">
                    <label for="tm_company"><?php esc_html_e('نام کارخانه یا مجموعه (اختیاری)', 'top-machine'); ?></label>
                    <input type="text" id="tm_company" name="company" autocomplete="organization" />
                </div>
                <div class="tm-field">
                    <label for="tm_subject"><?php esc_html_e('دستگاه یا موضوع مورد نظر', 'top-machine'); ?></label>
                    <input type="text" id="tm_subject" name="subject" data-tm-inquiry-subject-input placeholder="<?php esc_attr_e('مثال: دستگاه چسب‌زن کارتن اتوماتیک', 'top-machine'); ?>" />
                </div>
            </div>

            <div class="tm-field">
                <label for="tm_message"><?php esc_html_e('توضیحات فنی یا شرایط خط تولید (اختیاری)', 'top-machine'); ?></label>
                <textarea id="tm_message" name="message" rows="3" placeholder="<?php esc_attr_e('ابعاد کارتن یا بطری، ظرفیت مورد انتظار یا نیاز اختصاصی خط تولید...', 'top-machine'); ?>"></textarea>
            </div>

            <div class="tm-form-status" role="status" aria-live="polite" hidden data-tm-form-status></div>

            <div class="tm-modal__actions">
                <button type="submit" class="tm-btn tm-btn--primary" data-tm-form-submit>
                    <?php esc_html_e('ثبت درخواست مشاوره و استعلام', 'top-machine'); ?>
                </button>
                <a class="tm-btn tm-btn--outline-navy" href="<?php echo esc_url($telUri); ?>">
                    <?php echo tm_icon('phone', 16); ?>
                    <span><?php esc_html_e('تماس مستقیم:', 'top-machine'); ?></span>
                    <span dir="ltr" class="tm-latin-num"><?php echo esc_html($phone); ?></span>
                </a>
            </div>
        </form>
    </div>
</div>

<?php wp_footer(); ?>
</body>
</html>
