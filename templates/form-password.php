<?php
defined('ABSPATH') || exit;
if(is_user_logged_in()) return;
if(!Tenoweb_Mobile_Login::password_enabled()) {include __DIR__.'/form-login.php';return;}
do_action('woocommerce_before_customer_login_form');
$form_id=wp_unique_id('tenoweb-password-');
$mode=Teno_Login_Frontend::mode();
$checkout=Teno_Login_Frontend::input('tenoweb_return')==='checkout';
$destination=Tenoweb_Mobile_Login::destination($checkout);
$settings=get_option(Tenoweb_Mobile_Login::OPTION,array());
$titles=array('password'=>'ورود با رمز عبور','forgot'=>'رمز عبور را فراموش کرده‌اید؟','reset'=>'انتخاب رمز عبور جدید','signup'=>'ساخت حساب با ایمیل');
$descriptions=array('password'=>'با نام کاربری یا ایمیل و رمز حساب خود وارد شوید.','forgot'=>'نام کاربری یا ایمیل حساب را وارد کنید تا پیوند انتخاب رمز جدید را دریافت کنید.','reset'=>'رمزی با حداقل 12 نویسه انتخاب کنید که در سایت‌های دیگر استفاده نمی‌کنید.','signup'=>'پیوند انتخاب رمز به ایمیل شما ارسال می‌شود. برای تکمیل ثبت‌نام، ایمیل را باز کنید.');
$key=Teno_Login_Frontend::input('teno_key') ?: Teno_Login_Frontend::input('key',true);
$login=Teno_Login_Frontend::input('teno_user') ?: Teno_Login_Frontend::input('user_login',true);
$invalid=false;
if($mode==='reset') {$user=check_password_reset_key($key,$login);$invalid=is_wp_error($user) || !Teno_Login_Frontend::customer($user);}
?>
<form style="<?php echo esc_attr(Teno_Login_Appearance::style()); ?>" class="woocommerce-form woocommerce-form-login login tenoweb-mobile tenoweb-password" data-mode="password" method="post" action="<?php echo esc_url(Tenoweb_Mobile_Login::auth_url($mode,$checkout)); ?>" dir="rtl" lang="fa" aria-labelledby="<?php echo esc_attr($form_id); ?>-title">
    <header class="tenoweb-login-header"><?php $logo=Teno_Login_Appearance::logo(); if($logo): echo $logo; else: ?><span class="tenoweb-login-symbol" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg></span><?php endif; ?></header>
    <h2 class="tenoweb-login-title" id="<?php echo esc_attr($form_id); ?>-title"><?php echo esc_html($titles[$mode]??$titles['password']); ?></h2>
    <p class="tenoweb-login-description"><?php echo esc_html($descriptions[$mode]??$descriptions['password']); ?></p>
    <?php if(Teno_Login_Frontend::$message): ?><p class="tenoweb-status" role="<?php echo Teno_Login_Frontend::$success ? 'status' : 'alert'; ?>" data-type="<?php echo Teno_Login_Frontend::$success ? 'success' : 'error'; ?>"><?php echo esc_html(Teno_Login_Frontend::$message); ?></p><?php endif; ?>
    <?php if(Teno_Login_Frontend::input('teno_updated')==='1'): ?><p class="tenoweb-status" role="status" data-type="success">رمز تغییر کرد. با رمز جدید وارد شوید.</p><?php endif; ?>
    <?php if($invalid): ?>
        <p class="tenoweb-status" data-type="error" role="alert">پیوند معتبر نیست یا منقضی شده است. پیوند جدید درخواست کنید.</p>
    <?php elseif(!Teno_Login_Frontend::$success): ?>
        <?php if($mode==='password') do_action('woocommerce_login_form_start'); ?>
        <?php if($mode!=='reset'): ?>
            <label class="tenoweb-field-label" for="<?php echo esc_attr($form_id); ?>-username"><?php echo $mode==='signup' ? 'نام کاربری' : 'نام کاربری یا ایمیل'; ?></label>
            <input id="<?php echo esc_attr($form_id); ?>-username" name="username" type="text" autocomplete="username" maxlength="<?php echo $mode==='signup' ? '60' : '254'; ?>" value="<?php echo esc_attr(Teno_Login_Frontend::input('username',true)); ?>" required dir="ltr">
        <?php endif; ?>
        <?php if($mode==='signup'): ?>
            <label class="tenoweb-field-label tenoweb-password-label" for="<?php echo esc_attr($form_id); ?>-email">ایمیل</label>
            <input id="<?php echo esc_attr($form_id); ?>-email" name="email" type="email" autocomplete="email" value="<?php echo esc_attr(Teno_Login_Frontend::input('email',true)); ?>" required dir="ltr">
            <?php do_action('register_form'); ?>
        <?php endif; ?>
        <?php if(in_array($mode,array('password','reset'),true)): ?>
            <label class="tenoweb-field-label tenoweb-password-label" for="<?php echo esc_attr($form_id); ?>-password">رمز عبور<?php echo $mode==='reset' ? ' جدید' : ''; ?></label>
            <input id="<?php echo esc_attr($form_id); ?>-password" name="password" type="password" autocomplete="<?php echo $mode==='reset' ? 'new-password' : 'current-password'; ?>" <?php echo $mode==='reset' ? 'minlength="12"' : ''; ?> required dir="ltr">
            <?php if($mode==='reset'): ?>
                <label class="tenoweb-field-label tenoweb-password-label" for="<?php echo esc_attr($form_id); ?>-confirm">تکرار رمز جدید</label>
                <input id="<?php echo esc_attr($form_id); ?>-confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="12" required dir="ltr">
                <input name="key" type="hidden" value="<?php echo esc_attr($key); ?>"><input name="user_login" type="hidden" value="<?php echo esc_attr($login); ?>">
            <?php else: ?>
                <?php do_action('woocommerce_login_form'); ?>
                <label class="tenoweb-remember"><input type="checkbox" name="rememberme" value="forever"> <span>مرا به خاطر بسپار</span></label>
            <?php endif; ?>
        <?php endif; ?>
        <?php Teno_Login_Frontend::fields(); ?>
        <button class="tenoweb-primary" name="teno_action" value="<?php echo esc_attr($mode); ?>" type="submit"><?php echo $mode==='password' ? 'ورود به حساب' : ($mode==='reset' ? 'ذخیره رمز جدید' : 'ارسال پیوند به ایمیل'); ?></button>
        <?php if($mode==='password') do_action('woocommerce_login_form_end'); ?>
    <?php endif; ?>
    <nav class="tenoweb-password-recovery" aria-label="روش‌های ورود">
        <?php if($mode!=='forgot'): ?><a href="<?php echo esc_url(Tenoweb_Mobile_Login::auth_url('forgot',$checkout)); ?>">درخواست پیوند بازیابی رمز</a><?php endif; ?>
        <?php if($mode!=='password'): ?><a href="<?php echo esc_url(Tenoweb_Mobile_Login::password_url($checkout)); ?>">ورود با رمز عبور</a><?php elseif(!empty($settings['password_signup'])): ?><a href="<?php echo esc_url(Tenoweb_Mobile_Login::auth_url('signup',$checkout)); ?>">ساخت حساب با ایمیل</a><?php endif; ?>
    </nav>
    <footer class="tenoweb-login-footer"><a href="<?php echo esc_url($destination); ?>">بازگشت به ورود پیامکی</a></footer>
</form>
<?php do_action('woocommerce_after_customer_login_form'); ?>
