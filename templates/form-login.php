<?php defined('ABSPATH') || exit; do_action('woocommerce_before_customer_login_form'); ?>
<form class="woocommerce-form woocommerce-form-login login tenoweb-mobile" dir="rtl" novalidate>
    <h2>ورود / ثبت‌نام</h2>
    <div class="tenoweb-phone-step">
        <p class="form-row form-row-wide"><label>شماره موبایل <input class="input-text" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="09123456789" required dir="ltr"></label></p>
        <button class="woocommerce-button button" type="submit" disabled>دریافت کد تایید</button>
    </div>
    <div class="tenoweb-code-step" hidden>
        <p>کد تایید به <b class="tenoweb-number" dir="ltr"></b> ارسال شد.</p>
        <p class="tenoweb-expiry" role="status" aria-live="polite"></p>
        <p class="form-row form-row-wide"><label>کد تایید <input class="input-text" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" dir="ltr"></label></p>
        <button class="woocommerce-button button" type="submit">ورود</button>
        <button class="button tenoweb-edit" type="button">ویرایش شماره</button>
        <button class="button tenoweb-resend" type="button">ارسال مجدد</button>
    </div>
    <div class="tenoweb-trap" aria-hidden="true"><label>Website <input name="website" type="text" tabindex="-1" autocomplete="off"></label></div>
    <p class="tenoweb-status" role="status" aria-live="polite"></p>
    <p><a href="<?php echo esc_url(wp_login_url(wc_get_page_permalink('myaccount'))); ?>"><?php echo esc_html__('ورود با رمز عبور','tenoweb-mobile-login'); ?></a></p>
    <noscript><p><?php echo esc_html__('برای ورود پیامکی جاوااسکریپت را فعال کنید یا از ورود با رمز عبور استفاده کنید.','tenoweb-mobile-login'); ?></p></noscript>
</form>
<?php do_action('woocommerce_after_customer_login_form'); ?>
