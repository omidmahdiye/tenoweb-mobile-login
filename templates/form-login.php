<?php
defined('ABSPATH') || exit;
if(is_user_logged_in()) return;
do_action('woocommerce_before_customer_login_form');
$flow=Teno_Login_Flow::settings();
$mobile=!empty($flow['mobile_login']);$email=Tenoweb_Mobile_Login::password_enabled();
$name_mode=$flow['signup_name'];$password_mode=$email ? $flow['mobile_password'] : 'disabled';
$identifier_label=$mobile ? ($email ? 'موبایل یا ایمیل' : 'شماره موبایل') : 'ایمیل';
$form_id=wp_unique_id('tenoweb-login-');
$is_checkout_flow=(function_exists('is_checkout') && is_checkout()) || Teno_Login_Frontend::input('tenoweb_return')==='checkout';
$password_url=Tenoweb_Mobile_Login::password_url($is_checkout_flow);
?>
<form style="<?php echo esc_attr(Teno_Login_Appearance::style()); ?>" class="woocommerce-form woocommerce-form-login login tenoweb-mobile" data-mobile="<?php echo $mobile ? '1' : '0'; ?>" data-name="<?php echo esc_attr($name_mode); ?>" data-mobile-password="<?php echo esc_attr($password_mode); ?>" data-recovery="<?php echo !empty($flow['password_recovery']) ? '1' : '0'; ?>" data-remember="<?php echo !empty($flow['remember_login']) ? '1' : '0'; ?>" data-autosubmit="<?php echo !empty($flow['otp_autosubmit']) ? '1' : '0'; ?>" data-updated="<?php echo Teno_Login_Frontend::input('teno_updated')==='1' ? '1' : '0'; ?>" data-email="<?php echo Tenoweb_Mobile_Login::password_enabled() ? '1' : '0'; ?>" data-context="<?php echo $is_checkout_flow ? 'checkout' : 'account'; ?>" dir="rtl" lang="fa" novalidate aria-labelledby="<?php echo esc_attr($form_id); ?>-title">
    <header class="tenoweb-login-header">
        <?php $logo=Teno_Login_Appearance::logo(); if($logo): echo $logo; else: ?><span class="tenoweb-login-symbol" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10 5h4M11 18h2"/></svg></span><?php endif; ?>
    <h2 id="<?php echo esc_attr($form_id); ?>-title" class="tenoweb-login-title">ورود یا ثبت‌نام</h2>
    </header>
    <p class="tenoweb-login-description" hidden></p>
    <div class="tenoweb-phone-step">
        <label class="tenoweb-field-label" for="<?php echo esc_attr($form_id); ?>-phone"><?php echo esc_html($identifier_label); ?></label>
        <input id="<?php echo esc_attr($form_id); ?>-phone" name="phone" type="text" inputmode="<?php echo Tenoweb_Mobile_Login::password_enabled() ? 'email' : 'tel'; ?>" autocomplete="username" placeholder="<?php echo Tenoweb_Mobile_Login::password_enabled() ? ($mobile ? '09123456789 / name@example.com' : 'name@example.com') : '09123456789'; ?>" maxlength="254" required dir="ltr" lang="en" aria-describedby="<?php echo esc_attr($form_id); ?>-phone-help <?php echo esc_attr($form_id); ?>-status">
        <p class="tenoweb-field-help" id="<?php echo esc_attr($form_id); ?>-phone-help"><?php echo $mobile ? ($email ? 'موبایل با کد پیامکی، ایمیل با رمز عبور' : 'کد تایید به این شماره پیامک می‌شود.') : 'ورود و ثبت‌نام با رمز عبور'; ?></p>
        <button class="tenoweb-primary" type="submit" disabled><span class="tenoweb-button-label">ادامه</span><span class="tenoweb-spinner" aria-hidden="true" hidden></span></button>
    </div>
    <div class="tenoweb-code-step" hidden>
        <div class="tenoweb-recipient"><b class="tenoweb-number" dir="ltr"></b><button class="tenoweb-edit" type="button">ویرایش شماره</button></div>
        <label class="tenoweb-field-label" for="<?php echo esc_attr($form_id); ?>-code">کد تایید</label>
        <input id="<?php echo esc_attr($form_id); ?>-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" enterkeyhint="done" spellcheck="false" pattern="[0-9]*" dir="ltr" lang="en" aria-describedby="<?php echo esc_attr($form_id); ?>-code-help <?php echo esc_attr($form_id); ?>-status">
        <p class="tenoweb-field-help" id="<?php echo esc_attr($form_id); ?>-code-help">کد پیامک‌شده را وارد کنید.</p>
        <div class="tenoweb-code-meta"><span class="tenoweb-expiry" aria-live="off"></span><button class="tenoweb-resend" type="button" disabled>ارسال مجدد کد</button></div>
        <button class="tenoweb-primary" type="submit" disabled><span class="tenoweb-button-label">تایید و ادامه</span><span class="tenoweb-spinner" aria-hidden="true" hidden></span></button>
        <p class="tenoweb-security-note">کد را با دیگران به اشتراک نگذارید.</p>
    </div>
    <section class="tenoweb-details-step" hidden>
        <div class="tenoweb-recipient"><b class="tenoweb-identifier" dir="ltr"></b><button class="tenoweb-back" type="button">ویرایش</button></div>
        <div class="tenoweb-name-field" hidden>
            <label class="tenoweb-field-label" for="<?php echo esc_attr($form_id); ?>-name">نام شما<?php echo $name_mode==='optional' ? ' (اختیاری)' : ''; ?></label>
            <input id="<?php echo esc_attr($form_id); ?>-name" name="name" type="text" autocomplete="name" maxlength="100">
        </div>
        <?php if(Tenoweb_Mobile_Login::password_enabled()): ?>
        <div class="tenoweb-secret-field">
            <label class="tenoweb-field-label" for="<?php echo esc_attr($form_id); ?>-secret">رمز عبور</label>
            <div class="tenoweb-secret-wrap"><input id="<?php echo esc_attr($form_id); ?>-secret" name="password" type="password" autocomplete="current-password" maxlength="4096" dir="ltr"><button class="tenoweb-reveal" type="button" aria-label="نمایش رمز عبور" aria-pressed="false">نمایش</button></div>
            <p class="tenoweb-password-help tenoweb-field-help" hidden>حداقل 12 کاراکتر</p>
        </div>
        <label class="tenoweb-remember"><input type="checkbox" name="rememberme" value="1"><span>مرا به خاطر بسپار</span></label>
        <?php endif; ?>
        <button class="tenoweb-primary" type="submit"><span class="tenoweb-button-label">ورود</span><span class="tenoweb-spinner" aria-hidden="true" hidden></span></button>
        <nav class="tenoweb-password-recovery"><a href="<?php echo esc_url(Tenoweb_Mobile_Login::auth_url('forgot',$is_checkout_flow)); ?>">رمز را فراموش کردم</a></nav>
    </section>
    <section class="tenoweb-confirmation-step" hidden>
        <div class="tenoweb-confirm-mark" aria-hidden="true">✓</div>
        <p>لینک تایید به ایمیل شما ارسال شد.</p>
        <b class="tenoweb-confirm-email" dir="ltr"></b>
        <p class="tenoweb-field-help">پوشه هرزنامه را هم بررسی کنید.</p>
        <button class="tenoweb-back tenoweb-primary" type="button">بازگشت به ورود</button>
    </section>
    <div class="tenoweb-trap" aria-hidden="true"><label>Website <input name="website" type="text" tabindex="-1" autocomplete="off"></label></div>
    <p id="<?php echo esc_attr($form_id); ?>-status" class="tenoweb-status" role="status" aria-live="polite" aria-atomic="true"></p>
    <button class="tenoweb-retry" type="button" hidden>تلاش دوباره</button>

    <noscript><p class="tenoweb-no-script">برای ورود، جاوااسکریپت مرورگر را فعال کنید.</p></noscript>
</form>
<?php do_action('woocommerce_after_customer_login_form'); ?>
