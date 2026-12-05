<?php
/** Lightweight customer authentication using WordPress password/reset primitives. */
defined('ABSPATH') || exit;
final class Teno_Login_Frontend {
    private $plugin;
    public static $message='';
    public static $success=false;
    public function __construct($plugin) {
        $this->plugin=$plugin;
        add_action('init',function(){add_shortcode('teno_sms_login',array($this,'shortcode'));});
        add_action('after_password_reset',function($user){delete_user_meta($user->ID,'teno_email_pending');});
        add_action('template_redirect',array($this,'route'),0);
        add_filter('authenticate',array($this,'password_policy'),100,3);
        add_filter('allow_password_reset',array($this,'reset_policy'),100,2);
        add_filter('woocommerce_registration_errors',array($this,'registration_policy'),100);
        add_filter('registration_errors',array($this,'registration_policy'),100);
        add_action('wp_enqueue_scripts',function(){
            global $post;
            if(isset($_GET['tenoweb_auth']) || isset($_GET['tenoweb_login']) || (function_exists('is_account_page') && is_account_page()) || ($post && has_shortcode($post->post_content,'teno_sms_login'))) $this->plugin->assets();
        });
    }
    public static function input($name,$post=false) {
        $source=$post ? $_POST : $_GET;
        return isset($source[$name]) && is_string($source[$name]) ? wp_unslash($source[$name]) : '';
    }
    public static function mode() {
        if(!Tenoweb_Mobile_Login::password_enabled()) return 'otp';
        if(in_array(self::input('tenoweb_login'),array('forgot','reset'),true) && empty(Teno_Login_Flow::settings()['password_recovery'])) return 'otp';
        $mode=self::input('tenoweb_login');
        if(in_array($mode,array('password','signup'),true)) return 'otp';
        $s=get_option(Tenoweb_Mobile_Login::OPTION,array());
        if($mode==='signup' && empty($s['password_signup'])) return 'password';
        return in_array($mode,array('password','forgot','reset','signup','confirm'),true) ? $mode : 'otp';
    }
    public static function customer($user) {
        return $user instanceof WP_User && !user_can($user,'manage_options') && !user_can($user,'manage_woocommerce') && !user_can($user,'edit_posts') && (bool)array_intersect(array('subscriber','customer'),$user->roles);
    }
    public function password_policy($user,$username,$password) {
        if(!Tenoweb_Mobile_Login::password_enabled() && self::customer($user)) return new WP_Error('teno_password_disabled','ورود با رمز عبور غیرفعال است. از ورود پیامکی استفاده کنید.');
        if(self::customer($user) && get_user_meta($user->ID,'teno_email_pending',true)) return new WP_Error('teno_email_pending','ابتدا ایمیل خود را تایید کنید.');
        return $user;
    }
    public function reset_policy($allow,$id) {
        return self::customer(get_user_by('id',$id)) && (!Tenoweb_Mobile_Login::password_enabled() || empty(Teno_Login_Flow::settings()['password_recovery']) || Teno_Login_Flow::generated_user(get_user_by('id',$id))) ? false : $allow;
    }
    public function registration_policy($errors) {
        $s=$this->plugin->settings();
        if(!Tenoweb_Mobile_Login::password_enabled() || empty($s['password_signup'])) $errors->add('teno_password_disabled','ثبت‌نام با رمز عبور غیرفعال است. از ورود پیامکی استفاده کنید.');
        return $errors;
    }
    private static function csrf() {
        $cookie=$_COOKIE['teno_auth_csrf']??'';
        return is_string($cookie) && preg_match('/^[a-f0-9]{64}$/D',$cookie) ? hash_hmac('sha256',$cookie,wp_salt('nonce')) : '';
    }
    public static function fields() {
        wp_nonce_field('teno_customer_auth','teno_nonce');
        echo '<input type="hidden" name="teno_csrf" value="'.esc_attr(self::csrf()).'">';
    }
    private function prepare() {
        nocache_headers();
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');
        if(!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE',true);
        if(!self::csrf()) {
            $value=bin2hex(random_bytes(32));
            setcookie('teno_auth_csrf',$value,array('expires'=>0,'path'=>'/','secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Lax'));
            $_COOKIE['teno_auth_csrf']=$value;
        }
    }
    private function budget($identity,$max,$window) {
        $key='tenoweb_rate_'.hash_hmac('sha256','password:'.$identity,wp_salt('auth'));
        $state=get_option($key,array());
        if(($state['until']??0)<=time()) $state=array('count'=>0,'until'=>time()+$window);
        if($state['count'] >= $max) return false;
        $state['count']++;update_option($key,$state,false);return true;
    }
    private function identity_lock($identity,&$owned) {
        $key='tenoweb_password_lock_'.hash_hmac('sha256',$identity,wp_salt('auth'));
        $old=get_option($key);
        if(is_numeric($old) && (int)$old<time()-120) delete_option($key);
        if(!add_option($key,time(),'','no')) {self::$message='درخواست دیگری در حال انجام است. چند ثانیه بعد تلاش کنید.';return false;}
        $owned[]=$key;return true;
    }
    public function reset_message($message,$key,$login,$user) {
        $url=add_query_arg(array('teno_key'=>$key,'teno_user'=>$login),Tenoweb_Mobile_Login::auth_url('reset'));
        return "برای رمز عبور جدید، پیوند زیر را باز کنید:\n\n".$url."\n\nاگر این درخواست از طرف شما نیست، این پیام را نادیده بگیرید.\n";
    }
    private function send_reset($login) {
        add_filter('retrieve_password_message',array($this,'reset_message'),100,4);
        try { return retrieve_password($login); }
        finally { remove_filter('retrieve_password_message',array($this,'reset_message'),100); }
    }
    public function submit() {
        if(is_user_logged_in()) return;
        $action=self::input('teno_action',true);
        if(!Tenoweb_Mobile_Login::password_enabled() || !in_array($action,array('password','forgot','reset'),true)) { self::$message='این روش ورود غیرفعال است. از ورود پیامکی استفاده کنید.';return; }
        if(in_array($action,array('forgot','reset'),true) && empty(Teno_Login_Flow::settings()['password_recovery'])) {self::$message='بازیابی رمز غیرفعال است.';return;}
        $nonce=self::input('teno_nonce',true);$csrf=self::input('teno_csrf',true);
        if(!wp_verify_nonce($nonce,'teno_customer_auth') || !self::csrf() || !hash_equals(self::csrf(),$csrf)) {self::$message='فرم منقضی شده است. صفحه را تازه‌سازی کنید.';return;}
        $ip=(string)($_SERVER['REMOTE_ADDR']??'');
        $lock='tenoweb_password_lock_'.hash('sha256',$ip);
        $old=get_option($lock);
        if(is_numeric($old) && (int)$old<time()-120) delete_option($lock);
        if(!add_option($lock,time(),'','no')) {self::$message='درخواست دیگری در حال انجام است. چند ثانیه بعد تلاش کنید.';return;}
        $redirect='';$owned=array($lock);
        try {
            if(!$this->budget($ip.':'.$action,$action==='password' ? 10 : 5,900)) {self::$message='تعداد درخواست‌ها بیش از حد مجاز است. 15 دقیقه بعد دوباره تلاش کنید.';return;}
            if($action==='password') {
                $username=self::input('username',true);$password=self::input('password',true);
                if(!$username || !$password || strlen($username)>254 || strlen($password)>4096) {self::$message='نام کاربری و رمز عبور را وارد کنید.';return;}
                if(!$this->identity_lock('login:'.strtolower($username),$owned)) return;
                // Restrict this public customer form before issuing authentication cookies.
                $lookup=get_user_by('login',$username);
                if(!$lookup && is_email($username)) $lookup=get_user_by('email',$username);
                if(!$this->budget('account:'.strtolower($username),20,900)) {self::$message='تعداد درخواست‌ها بیش از حد مجاز است. 15 دقیقه بعد دوباره تلاش کنید.';return;}
                if(!self::customer($lookup)) {self::$message='ورود انجام نشد. اطلاعات حساب و بررسی امنیتی را بررسی کنید.';return;}
                $errors=apply_filters('woocommerce_process_login_errors',new WP_Error(),$username,$password);
                if(is_wp_error($errors) && $errors->has_errors()) {self::$message='بررسی امنیتی ورود انجام نشد. دوباره تلاش کنید.';return;}
                $user=wp_signon(array('user_login'=>$username,'user_password'=>$password,'remember'=>!empty(Teno_Login_Flow::settings()['remember_login']) && !empty($_POST['rememberme'])),is_ssl());
                if(is_wp_error($user)) {self::$message='ورود انجام نشد. اطلاعات حساب و بررسی امنیتی را بررسی کنید.';return;}
                $redirect=Tenoweb_Mobile_Login::destination(self::input('tenoweb_return')==='checkout');
            } elseif($action==='forgot') {
                $login=trim(self::input('username',true));
                if(!$login || strlen($login)>254) {self::$message='نام کاربری یا ایمیل را وارد کنید.';return;}
                $user=get_user_by('login',$login);
                if(!$user && is_email($login)) $user=get_user_by('email',$login);
                if(self::customer($user) && !Teno_Login_Flow::generated_user($user)) $this->send_reset($user->user_login);
                self::$success=true;self::$message='اگر حسابی با این ایمیل دارید، لینک بازیابی ارسال می‌شود.';
            } elseif($action==='reset') {
                if(!$this->identity_lock('reset:'.strtolower(self::input('user_login',true)),$owned)) return;
                $user=check_password_reset_key(self::input('key',true),self::input('user_login',true));
                if(is_wp_error($user) || !self::customer($user) || Teno_Login_Flow::generated_user($user)) {self::$message='لینک نامعتبر یا منقضی است. لینک جدید بگیرید.';return;}
                $password=self::input('password',true);
                if(strlen($password)>4096 || preg_match_all('/./us',$password,$characters)<12 || $password!==self::input('password_confirm',true)) {self::$message='رمز باید حداقل 12 کاراکتر و با تکرار آن یکسان باشد.';return;}
                $errors=new WP_Error();do_action('validate_password_reset',$errors,$user);
                if($errors->has_errors()) {self::$message='رمز انتخاب‌شده با سیاست امنیتی سایت سازگار نیست.';return;}
                reset_password($user,$password);
                $redirect=add_query_arg(array('teno_updated'=>'1'),Tenoweb_Mobile_Login::password_url());
            }
        } finally {foreach($owned as $item) delete_option($item);}
        if($redirect) {wp_safe_redirect($redirect);exit;}
    }
    public function route() {
        global $post;
        $page=(int)($this->plugin->settings()['login_page']);
        $ours=isset($_GET['tenoweb_auth']) || isset($_GET['tenoweb_login']) || ($post && (has_shortcode($post->post_content,'teno_sms_login') || ($page && (int)$post->ID===$page))) || (function_exists('is_account_page') && is_account_page());
        if(!$ours) return;
        $this->prepare();
        if(self::mode()==='confirm') {
            $owned=array();
            if($this->identity_lock('confirm:'.self::input('teno_user'),$owned)) {
                try {
                    $user=check_password_reset_key(self::input('teno_key'),self::input('teno_user'));
                    if(!is_wp_error($user) && self::customer($user) && get_user_meta($user->ID,'teno_email_pending',true)) {
                        wp_update_user(array('ID'=>$user->ID,'user_activation_key'=>''));
                        delete_user_meta($user->ID,'teno_email_pending');
                        self::$success=true;self::$message='ایمیل تایید شد. با رمز خود وارد شوید.';
                    } else self::$message='لینک نامعتبر یا منقضی است. برای دریافت لینک جدید وارد شوید.';
                } finally {foreach($owned as $lock) delete_option($lock);}
            }
        }
        if(self::input('tenoweb_login')==='logout' && is_user_logged_in()) {
            if(wp_verify_nonce(self::input('_wpnonce'),'teno_logout')) {wp_logout();wp_safe_redirect(Tenoweb_Mobile_Login::account_url());exit;}
        }
        if(isset($_POST['teno_action']) && ($_SERVER['REQUEST_METHOD']??'')==='POST') $this->submit();
        // WooCommerce's email and legacy recovery entry points share the same customer UI.
        if(function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('lost-password') && !isset($_GET['tenoweb_login'])) {
            $target=Tenoweb_Mobile_Login::auth_url(Tenoweb_Mobile_Login::password_enabled() ? 'forgot' : '');
            if(Tenoweb_Mobile_Login::password_enabled() && self::input('key') && self::input('id')) {
                $user=get_user_by('id',(int)self::input('id'));
                if(self::customer($user)) $target=add_query_arg(array('teno_key'=>self::input('key'),'teno_user'=>$user->user_login),Tenoweb_Mobile_Login::auth_url('reset'));
            }
            wp_safe_redirect($target);exit;
        }
        if(isset($_GET['tenoweb_auth'])) {
            status_header(200);$this->plugin->assets();
            include dirname(__DIR__).'/templates/auth-page.php';exit;
        }
    }
    public function shortcode() {
        $this->plugin->assets();
        if(is_user_logged_in()) return '<section class="tenoweb-mobile tenoweb-account" style="'.esc_attr(Teno_Login_Appearance::style()).'" dir="rtl"><h2>وارد شده‌اید</h2><a class="tenoweb-account-continue" href="'.esc_url(home_url('/')).'">رفتن به سایت</a><a href="'.esc_url(wp_nonce_url(Tenoweb_Mobile_Login::auth_url('logout'),'teno_logout')).'">خروج از حساب</a></section>';
        ob_start();include dirname(__DIR__).'/templates/'.(self::mode()==='otp' ? 'form-login.php' : 'form-password.php');return ob_get_clean();
    }
}
