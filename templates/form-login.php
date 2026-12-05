<?php
defined('ABSPATH') || exit;
if(is_user_logged_in()) return;
do_action('woocommerce_before_customer_login_form');
$form_id=wp_unique_id('tenoweb-login-');
$is_checkout_flow=function_exists('is_checkout') && is_checkout();
$password_url=Tenoweb_Mobile_Login::password_url($is_checkout_flow);
?>
<form style="<?php echo esc_attr(Teno_Login_Appearance::style()); ?>" class="woocommerce-form woocommerce-form-login login tenoweb-mobile" data-context="<?php echo $is_checkout_flow ? 'checkout' : 'account'; ?>" dir="rtl" lang="fa" novalidate aria-labelledby="<?php echo esc_attr($form_id); ?>-title">
    <header class="tenoweb-login-header">
        <?php $logo=Teno_Login_Appearance::logo(); if($logo): echo $logo; else: ?><span class="tenoweb-login-symbol" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10 5h4M11 18h2"/></svg></span><?php endif; ?>
        <ol class="tenoweb-steps" aria-label="مراحل ورود"><li aria-current="step"><span>1</span> شماره موبایل</li><li><span>2</span> تایید شماره</li></ol>
    </header>
    <h2 id="<?php echo esc_attr($form_id); ?>-title" class="tenoweb-login-title">ورود به حساب</h2>
    <p class="tenoweb-login-description">با شماره موبایل وارد شوید یا حساب جدید بسازید.</p>
    <div class="tenoweb-phone-step">
        <label class="tenoweb-field-label" for="<?php echo esc_attr($form_id); ?>-phone">شماره موبایل</label>
        <input id="<?php echo esc_attr($form_id); ?>-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="09123456789" maxlength="30" required dir="ltr" lang="en" aria-describedby="<?php echo esc_attr($form_id); ?>-phone-help <?php echo esc_attr($form_id); ?>-status">
        <p class="tenoweb-field-help" id="<?php echo esc_attr($form_id); ?>-phone-help">کد تایید به این شماره پیامک می‌شود.</p>
        <button class="tenoweb-primary" type="submit" disabled><span class="tenoweb-button-label">دریافت کد تایید</span><span class="tenoweb-spinner" aria-hidden="true" hidden></span></button>
        <p class="tenoweb-signup-note">اولین بار است؟ حساب شما پس از تایید شماره ساخته می‌شود.</p>
    </div>
    <div class="tenoweb-code-step" hidden>
        <div class="tenoweb-recipient"><b class="tenoweb-number" dir="ltr"></b><button class="tenoweb-edit" type="button">ویرایش شماره</button></div>
        <label class="tenoweb-field-label" for="<?php echo esc_attr($form_id); ?>-code">کد تایید</label>
        <input id="<?php echo esc_attr($form_id); ?>-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" enterkeyhint="done" spellcheck="false" pattern="[0-9]*" dir="ltr" lang="en" aria-describedby="<?php echo esc_attr($form_id); ?>-code-help <?php echo esc_attr($form_id); ?>-status">
        <p class="tenoweb-field-help" id="<?php echo esc_attr($form_id); ?>-code-help">کد پیامک‌شده را وارد کنید؛ ورود به‌صورت خودکار انجام می‌شود.</p>
        <div class="tenoweb-code-meta"><span class="tenoweb-expiry" aria-live="off"></span><button class="tenoweb-resend" type="button" disabled>ارسال مجدد کد</button></div>
        <button class="tenoweb-primary" type="submit" disabled><span class="tenoweb-button-label">تایید و ورود</span><span class="tenoweb-spinner" aria-hidden="true" hidden></span></button>
        <p class="tenoweb-security-note">کد تایید را در اختیار دیگران قرار ندهید.</p>
    </div>
    <div class="tenoweb-trap" aria-hidden="true"><label>Website <input name="website" type="text" tabindex="-1" autocomplete="off"></label></div>
    <p id="<?php echo esc_attr($form_id); ?>-status" class="tenoweb-status" role="status" aria-live="polite" aria-atomic="true"></p>
    <button class="tenoweb-retry" type="button" hidden>تلاش دوباره برای اتصال</button>
    <?php if(Tenoweb_Mobile_Login::password_enabled()): ?><footer class="tenoweb-login-footer"><a href="<?php echo esc_url($password_url); ?>">ورود با رمز عبور</a></footer><?php endif; ?>
    <noscript><p class="tenoweb-no-script">برای ورود پیامکی جاوااسکریپت را فعال کنید و دوباره تلاش کنید.</p></noscript>
</form>
<?php do_action('woocommerce_after_customer_login_form'); ?>
