<?php
/**
 * Template Name: تماس با ما (تاپ ماشین)
 * Template Post Type: page
 *
 * Top Machine — Dedicated Contact Us Page Template.
 *
 * Displays verified business contact details from Theme Settings (`tm_option`)
 * alongside an inline consultation & price inquiry form powered directly by
 * `TopMachine\Integrations\InquiryHandler` (`tm_submit_inquiry`).
 *
 * @package TopMachine
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$brandName     = trim((string) tm_option('brand_name', 'گروه فنی تاپ ماشین'));
$phone         = trim((string) tm_option('contact_phone', '09124197921'));
$telUri        = $phone !== '' ? tm_build_tel_uri($phone) : '';
$email         = trim((string) tm_option('contact_email', 'Tpmchn@gmail.com'));
$hours         = trim((string) tm_option('contact_hours', ''));
$address       = trim((string) tm_option('contact_address', ''));
$locationShort = trim((string) tm_option('contact_location_short', ''));
$displayAddr   = $address !== '' ? $address : $locationShort;
$whatsappUrl   = trim((string) tm_option('whatsapp_url', ''));
$telegramUrl   = trim((string) tm_option('telegram_url', ''));
$instagramUrl  = trim((string) tm_option('instagram_url', ''));
$hasSocials    = ($whatsappUrl !== '' || $telegramUrl !== '' || $instagramUrl !== '');
$hasContactInfo = ($phone !== '' || $email !== '' || $hours !== '' || $displayAddr !== '' || $hasSocials);
?>
<main id="tm-main" class="tm-main tm-contact-main" role="main">
    <?php while (have_posts()) :
        the_post();
        $pageId      = (int) get_the_ID();
        $isProtected = post_password_required($pageId);
        $pageExcerpt = (! $isProtected && has_excerpt($pageId))
            ? trim(wp_strip_all_tags((string) get_the_excerpt($pageId)))
            : '';
        $introText = $pageExcerpt !== ''
            ? $pageExcerpt
            : __('برای دریافت مشاوره تخصصی خط بسته‌بندی، استعلام قیمت ماشین‌آلات صنعتی یا هماهنگی سفارش تجهیزات اختصاصی، با کارشناسان گروه فنی تاپ ماشین در ارتباط باشید.', 'top-machine');
        $rawContent = ! $isProtected ? trim((string) get_the_content()) : '';
        ?>
        <section class="tm-contact-hero" aria-labelledby="tm-contact-heading">
            <div class="tm-container">
                <div class="tm-contact-hero__inner">
                    <span class="tm-contact-hero__kicker">
                        <?php esc_html_e('ارتباط مستقیم و مشاوره فنی', 'top-machine'); ?>
                    </span>
                    <h1 id="tm-contact-heading" class="tm-contact-hero__title"><?php the_title(); ?></h1>
                    <p class="tm-contact-hero__desc"><?php echo esc_html($introText); ?></p>
                </div>
            </div>
        </section>

        <section class="tm-section tm-contact-section" aria-label="<?php esc_attr_e('فرم تماس و اطلاعات ارتباطی', 'top-machine'); ?>">
            <div class="tm-container">
                <div class="tm-contact-grid<?php echo $hasContactInfo ? '' : ' tm-contact-grid--single'; ?>">
                    <!-- Primary Column: Inline Inquiry & Consultation Form (InquiryHandler) -->
                    <div class="tm-contact-card tm-contact-card--form">
                        <div class="tm-contact-card__head">
                            <h2 class="tm-contact-card__title">
                                <?php esc_html_e('ارسال درخواست مشاوره و استعلام', 'top-machine'); ?>
                            </h2>
                            <p class="tm-contact-card__subtitle">
                                <?php esc_html_e('مشخصات تماس و نیاز خط تولید خود را وارد کنید تا کارشناسان تاپ ماشین با شما ارتباط بگیرند.', 'top-machine'); ?>
                            </p>
                        </div>

                        <form class="tm-inquiry-form" data-tm-inquiry-form novalidate>
                            <div class="screen-reader-text" aria-hidden="true">
                                <label for="tm_contact_hp_website">Website</label>
                                <input type="text" id="tm_contact_hp_website" name="tm_hp_website" tabindex="-1" autocomplete="off" value="" />
                            </div>

                            <div class="tm-field">
                                <label for="tm_contact_type"><?php esc_html_e('نوع درخواست', 'top-machine'); ?></label>
                                <select id="tm_contact_type" name="inquiry_type">
                                    <option value="consultation"><?php esc_html_e('مشاوره تخصصی خط بسته‌بندی', 'top-machine'); ?></option>
                                    <option value="price_inquiry"><?php esc_html_e('استعلام قیمت ماشین‌آلات', 'top-machine'); ?></option>
                                </select>
                            </div>

                            <div class="tm-form-grid">
                                <div class="tm-field">
                                    <label for="tm_contact_full_name"><?php esc_html_e('نام و نام خانوادگی *', 'top-machine'); ?></label>
                                    <input
                                        type="text"
                                        id="tm_contact_full_name"
                                        name="full_name"
                                        required
                                        autocomplete="name"
                                        placeholder="<?php esc_attr_e('مثال: مهندس رضایی', 'top-machine'); ?>"
                                    />
                                </div>
                                <div class="tm-field">
                                    <label for="tm_contact_phone"><?php esc_html_e('شماره تماس *', 'top-machine'); ?></label>
                                    <input
                                        type="tel"
                                        id="tm_contact_phone"
                                        name="phone"
                                        required
                                        dir="ltr"
                                        autocomplete="tel"
                                        placeholder="0912XXXXXXX"
                                    />
                                </div>
                            </div>

                            <div class="tm-form-grid">
                                <div class="tm-field">
                                    <label for="tm_contact_company"><?php esc_html_e('نام کارخانه یا مجموعه (اختیاری)', 'top-machine'); ?></label>
                                    <input
                                        type="text"
                                        id="tm_contact_company"
                                        name="company"
                                        autocomplete="organization"
                                    />
                                </div>
                                <div class="tm-field">
                                    <label for="tm_contact_subject"><?php esc_html_e('دستگاه یا موضوع مورد نظر', 'top-machine'); ?></label>
                                    <input
                                        type="text"
                                        id="tm_contact_subject"
                                        name="subject"
                                        placeholder="<?php esc_attr_e('مثال: دستگاه چسب‌زن کارتن اتوماتیک', 'top-machine'); ?>"
                                    />
                                </div>
                            </div>

                            <div class="tm-field">
                                <label for="tm_contact_message"><?php esc_html_e('توضیحات فنی یا شرایط خط تولید (اختیاری)', 'top-machine'); ?></label>
                                <textarea
                                    id="tm_contact_message"
                                    name="message"
                                    rows="4"
                                    placeholder="<?php esc_attr_e('ابعاد کارتن یا بطری، ظرفیت مورد انتظار یا نیاز اختصاصی خط تولید...', 'top-machine'); ?>"
                                ></textarea>
                            </div>

                            <div class="tm-form-status" role="status" aria-live="polite" hidden data-tm-form-status></div>

                            <div class="tm-contact-form__actions">
                                <button type="submit" class="tm-btn tm-btn--primary tm-btn--lg" data-tm-form-submit>
                                    <?php esc_html_e('ثبت درخواست مشاوره و استعلام', 'top-machine'); ?>
                                </button>

                                <?php if ($phone !== '' && $telUri !== '') : ?>
                                    <a class="tm-btn tm-btn--outline-navy tm-btn--lg" href="<?php echo esc_url($telUri); ?>">
                                        <?php echo tm_icon('phone', 16); ?>
                                        <span><?php esc_html_e('تماس مستقیم:', 'top-machine'); ?></span>
                                        <span dir="ltr" class="tm-latin-num"><?php echo esc_html($phone); ?></span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <!-- Secondary Column: Verified Business Contact Details -->
                    <?php if ($hasContactInfo) : ?>
                        <aside class="tm-contact-card tm-contact-card--info" aria-label="<?php esc_attr_e('اطلاعات تماس مجموعه', 'top-machine'); ?>">
                            <div class="tm-contact-card__head">
                                <h2 class="tm-contact-card__title">
                                    <?php esc_html_e('راه‌های ارتباط مستقیم', 'top-machine'); ?>
                                </h2>
                                <?php if ($brandName !== '') : ?>
                                    <p class="tm-contact-card__subtitle"><?php echo esc_html($brandName); ?></p>
                                <?php endif; ?>
                            </div>

                            <ul class="tm-contact-list">
                                <?php if ($phone !== '' && $telUri !== '') : ?>
                                    <li class="tm-contact-list__item">
                                        <span class="tm-contact-list__icon" aria-hidden="true">
                                            <?php echo tm_icon('phone', 18); ?>
                                        </span>
                                        <div class="tm-contact-list__body">
                                            <span class="tm-contact-list__label"><?php esc_html_e('تلفن مدیریت و مشاوره', 'top-machine'); ?></span>
                                            <a class="tm-contact-list__value tm-contact-list__link tm-latin-num" dir="ltr" href="<?php echo esc_url($telUri); ?>">
                                                <?php echo esc_html($phone); ?>
                                            </a>
                                        </div>
                                    </li>
                                <?php endif; ?>

                                <?php if ($email !== '') : ?>
                                    <li class="tm-contact-list__item">
                                        <span class="tm-contact-list__icon" aria-hidden="true">
                                            <?php echo tm_icon('mail', 18); ?>
                                        </span>
                                        <div class="tm-contact-list__body">
                                            <span class="tm-contact-list__label"><?php esc_html_e('ایمیل رسمی', 'top-machine'); ?></span>
                                            <a class="tm-contact-list__value tm-contact-list__link tm-latin-num" dir="ltr" href="<?php echo esc_url('mailto:' . $email); ?>">
                                                <?php echo esc_html($email); ?>
                                            </a>
                                        </div>
                                    </li>
                                <?php endif; ?>

                                <?php if ($hours !== '') : ?>
                                    <li class="tm-contact-list__item">
                                        <span class="tm-contact-list__icon" aria-hidden="true">
                                            <?php echo tm_icon('clock', 18); ?>
                                        </span>
                                        <div class="tm-contact-list__body">
                                            <span class="tm-contact-list__label"><?php esc_html_e('ساعات پاسخگویی', 'top-machine'); ?></span>
                                            <span class="tm-contact-list__value"><?php echo esc_html($hours); ?></span>
                                        </div>
                                    </li>
                                <?php endif; ?>

                                <?php if ($displayAddr !== '') : ?>
                                    <li class="tm-contact-list__item">
                                        <span class="tm-contact-list__icon" aria-hidden="true">
                                            <?php echo tm_icon('pin', 18); ?>
                                        </span>
                                        <div class="tm-contact-list__body">
                                            <span class="tm-contact-list__label"><?php esc_html_e('نشانی مجموعه', 'top-machine'); ?></span>
                                            <span class="tm-contact-list__value"><?php echo esc_html($displayAddr); ?></span>
                                        </div>
                                    </li>
                                <?php endif; ?>
                            </ul>

                            <?php if ($hasSocials) : ?>
                                <div class="tm-contact-socials">
                                    <span class="tm-contact-socials__label"><?php esc_html_e('شبکه‌های ارتباطی', 'top-machine'); ?></span>
                                    <div class="tm-contact-socials__links">
                                        <?php if ($whatsappUrl !== '') : ?>
                                            <a class="tm-contact-social" href="<?php echo esc_url($whatsappUrl); ?>" target="_blank" rel="noopener noreferrer">
                                                <?php echo tm_icon('whatsapp', 17); ?>
                                                <span><?php esc_html_e('واتساپ', 'top-machine'); ?></span>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($telegramUrl !== '') : ?>
                                            <a class="tm-contact-social" href="<?php echo esc_url($telegramUrl); ?>" target="_blank" rel="noopener noreferrer">
                                                <?php echo tm_icon('telegram', 17); ?>
                                                <span><?php esc_html_e('تلگرام', 'top-machine'); ?></span>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($instagramUrl !== '') : ?>
                                            <a class="tm-contact-social" href="<?php echo esc_url($instagramUrl); ?>" target="_blank" rel="noopener noreferrer">
                                                <?php echo tm_icon('instagram', 17); ?>
                                                <span><?php esc_html_e('اینستاگرام', 'top-machine'); ?></span>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </aside>
                    <?php endif; ?>
                </div>

                <?php if ($isProtected) : ?>
                    <div class="tm-contact-extra">
                        <div class="tm-fallback-article">
                            <div class="tm-prose">
                                <?php echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </div>
                        </div>
                    </div>
                <?php elseif ($rawContent !== '') : ?>
                    <div class="tm-contact-extra">
                        <article id="post-<?php echo esc_attr((string) $pageId); ?>" <?php post_class('tm-fallback-article'); ?>>
                            <div class="tm-prose">
                                <?php the_content(); ?>
                            </div>
                        </article>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endwhile; ?>
</main>
<?php
get_footer();
