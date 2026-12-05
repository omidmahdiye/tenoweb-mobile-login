<?php
defined('ABSPATH') || exit;
if(is_user_logged_in()) return;
do_action('woocommerce_before_customer_login_form');
$form_id=wp_unique_id('tenoweb-password-');
$checkout=($_GET['tenoweb_return']??'')==='checkout';
$destination=$checkout ? wc_get_checkout_url() : wc_get_page_permalink('myaccount');
$username=isset($_POST['username']) && is_string($_POST['username']) ? wp_unslash($_POST['username']) : '';
?>
<form class="woocommerce-form woocommerce-form-login login tenoweb-mobile tenoweb-password" data-mode="password" method="post" action="<?php echo esc_url(Tenoweb_Mobile_Login::password_url($checkout)); ?>" dir="rtl" lang="fa" aria-labelledby="<?php echo esc_attr($form_id); ?>-title">
    <header class="tenoweb-login-header"><span class="tenoweb-login-symbol" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg></span></header>
    <h2 class="tenoweb-login-title" id="<?php echo esc_attr($form_id); ?>-title">ورود با رمز عبور</h2>
    <p class="tenoweb-login-description">با نام کاربری یا ایمیل و رمز حساب فروشگاه وارد شوید.</p>
    <?php do_action('woocommerce_login_form_start'); ?>
    <label class="tenoweb-field-label" for="<?php echo esc_attr($form_id); ?>-username">نام کاربری یا ایمیل</label>
    <input id="<?php echo esc_attr($form_id); ?>-username" name="username" type="text" autocomplete="username" value="<?php echo esc_attr($username); ?>" required dir="ltr">
    <label class="tenoweb-field-label tenoweb-password-label" for="<?php echo esc_attr($form_id); ?>-password">رمز عبور</label>
    <input id="<?php echo esc_attr($form_id); ?>-password" name="password" type="password" autocomplete="current-password" required dir="ltr">
    <?php do_action('woocommerce_login_form'); ?>
    <label class="tenoweb-remember"><input type="checkbox" name="rememberme" value="forever"> <span>مرا به خاطر بسپار</span></label>
    <?php wp_nonce_field('woocommerce-login','woocommerce-login-nonce'); ?>
    <input type="hidden" name="redirect" value="<?php echo esc_attr($destination); ?>">
    <button class="tenoweb-primary" name="login" value="1" type="submit">ورود به حساب</button>
    <p class="tenoweb-password-recovery"><a href="<?php echo esc_url(wc_get_endpoint_url('lost-password','',wc_get_page_permalink('myaccount'))); ?>">رمز عبور را فراموش کرده‌اید؟</a></p>
    <?php do_action('woocommerce_login_form_end'); ?>
    <footer class="tenoweb-login-footer"><a href="<?php echo esc_url($destination); ?>">بازگشت به ورود پیامکی</a></footer>
</form>
<?php do_action('woocommerce_after_customer_login_form'); ?>
