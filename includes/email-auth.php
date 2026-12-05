<?php
/** Email/password branch of the unified customer flow. Never authenticates privileged users. */
defined('ABSPATH') || exit;
final class Teno_Login_Email_Auth {
    public static function password_valid($password) {
        return is_string($password) && strlen($password)<=4096 && preg_match_all('/./us',$password,$unused)>=12;
    }
    public static function confirmation($user,$checkout=false) {
        $key=get_password_reset_key($user);
        if(is_wp_error($key)) return false;
        $url=add_query_arg(array('teno_key'=>$key,'teno_user'=>$user->user_login),Tenoweb_Mobile_Login::auth_url('confirm',$checkout));
        return wp_mail($user->user_email,'تایید ایمیل',"برای تکمیل ثبت‌نام، ایمیل خود را تایید کنید:\n\n".$url."\n\nاگر این درخواست از طرف شما نیست، این پیام را نادیده بگیرید.");
    }
    public static function run($action,$email,$settings) {
        $settings=array_merge(Teno_Login_Flow::defaults(),$settings);
        if(!Tenoweb_Mobile_Login::password_enabled()) return new WP_Error('disabled','ورود ایمیلی غیرفعال است. از موبایل استفاده کنید.');
        if(strlen($email)>254 || !is_email($email)) return new WP_Error('email','ایمیل معتبر وارد کنید.');
        $user=get_user_by('email',$email);
        if(Teno_Login_Flow::generated_user($user)) return new WP_Error('placeholder','از شماره موبایل این حساب استفاده کنید.');
        if($action==='identify') {
            // The requested password/signup branch reveals membership; rate limited by the caller.
            if(!$user && empty($settings['password_signup'])) return new WP_Error('closed','ثبت‌نام ایمیلی غیرفعال است.');
            return array('next'=>$user ? 'password' : 'signup','identifier'=>$email);
        }
        $password=Teno_Login_Frontend::input('password',true);
        if($action==='email_login') {
            if(!$user || !Teno_Login_Frontend::customer($user) || !$password || strlen($password)>4096) return new WP_Error('credentials','ایمیل یا رمز عبور درست نیست.');
            $errors=apply_filters('woocommerce_process_login_errors',new WP_Error(),$email,$password);
            if(is_wp_error($errors) && $errors->has_errors()) return new WP_Error('policy','بررسی امنیتی ورود انجام نشد.');
            if(get_user_meta($user->ID,'teno_email_pending',true)) {
                if(!wp_check_password($password,$user->user_pass,$user->ID)) return new WP_Error('credentials','ایمیل یا رمز عبور درست نیست.');
                if(!self::confirmation($user,($_POST['context']??'')==='checkout')) return new WP_Error('mail','ارسال ایمیل انجام نشد. دوباره تلاش کنید.');
                return array('next'=>'confirmation','identifier'=>$email);
            }
            $signed=wp_signon(array('user_login'=>$user->user_login,'user_password'=>$password,'remember'=>!empty($settings['remember_login']) && !empty($_POST['rememberme'])),is_ssl());
            if(is_wp_error($signed)) return new WP_Error('credentials','ایمیل یا رمز عبور درست نیست.');
            return array('redirect'=>Tenoweb_Mobile_Login::destination(($_POST['context']??'')==='checkout'));
        }
        if($action!=='email_signup' || empty($settings['password_signup'])) return new WP_Error('closed','ثبت‌نام ایمیلی غیرفعال است.');
        if($user) return new WP_Error('exists','این ایمیل حساب دارد. به مرحله قبل برگردید و وارد شوید.');
        $name=sanitize_text_field(Teno_Login_Frontend::input('name',true));
        if($settings['signup_name']==='hidden') $name='';
        if(($settings['signup_name']==='required' && !$name) || strlen($name)>200) return new WP_Error('name','نام خود را وارد کنید.');
        if(!self::password_valid($password)) return new WP_Error('password','رمز باید حداقل 12 کاراکتر باشد.');
        $login='teno_'.bin2hex(random_bytes(12));
        $errors=apply_filters('registration_errors',new WP_Error(),$login,$email);
        if($errors->has_errors()) return new WP_Error('policy','ثبت‌نام با این اطلاعات مجاز نیست.');
        $id=wp_insert_user(array('user_login'=>$login,'user_email'=>$email,'user_pass'=>$password,'display_name'=>$name ?: 'کاربر','first_name'=>$name,'role'=>function_exists('WC') ? 'customer' : 'subscriber','meta_input'=>array('teno_email_pending'=>!empty($settings['email_confirmation']) ? 1 : 0)));
        if(is_wp_error($id)) return new WP_Error('create','ایجاد حساب انجام نشد. دوباره تلاش کنید.');
        $user=get_user_by('id',$id);
        if(empty($settings['email_confirmation'])) {
            $signed=wp_signon(array('user_login'=>$user->user_login,'user_password'=>$password,'remember'=>false),is_ssl());
            if(is_wp_error($signed)) return new WP_Error('login','حساب ساخته شد. با رمز خود وارد شوید.');
            return array('redirect'=>Tenoweb_Mobile_Login::destination(($_POST['context']??'')==='checkout'));
        }
        if(!self::confirmation($user,($_POST['context']??'')==='checkout')) return new WP_Error('mail','ارسال ایمیل انجام نشد. با رمز انتخاب‌شده وارد شوید تا دوباره ارسال شود.');
        return array('next'=>'confirmation','identifier'=>$email);
    }
}
