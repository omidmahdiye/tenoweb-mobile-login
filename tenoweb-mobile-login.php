<?php
/**
 * Plugin Name: ورود پیامکی تنو
 * Description: ورود و ثبت‌نام با پیامک؛ با پشتیبانی از SMS.ir و ووکامرس اختیاری.
 * Version: 1.8.1
 * Requires at least: 6.5
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI: https://github.com/omidmahdiye/tenoweb-mobile-login
 * Plugin URI: https://tenoweb.com
 * Author: Tenoweb
 * Author URI: https://tenoweb.com
 * Requires PHP: 7.4
 * Text Domain: tenoweb-mobile-login
 */
defined('ABSPATH') || exit;
require_once __DIR__.'/includes/updater.php';
new Tenoweb_Mobile_Login_Updater(__FILE__);
require_once __DIR__.'/includes/admin-ui.php';
require_once __DIR__.'/includes/settings-tools.php';
require_once __DIR__.'/includes/admin-view.php';
require_once __DIR__.'/includes/frontend.php';
require_once __DIR__.'/includes/email-auth.php';
require_once __DIR__.'/includes/flow-settings.php';
require_once __DIR__.'/includes/appearance.php';

final class Tenoweb_Mobile_Login {
    const OPTION = 'tenoweb_mobile_settings';
    const SHARED_API_OPTION = 'tenoweb_sms_api_key';
    const OTP_LIFETIME = 600;
    const SESSION_LIFETIME = 86400;
    private $sid;
    private $tools;
    private $response_buffer_level;
    public static function defaults() {
        return array_merge(Teno_Login_Appearance::defaults(),Teno_Login_Flow::defaults(),array('api_key'=>'','template_id'=>0,'parameter'=>'CODE','digits'=>5,'resend'=>60,'window'=>3600,'phone_limit'=>5,'ip_limit'=>20,'attempts'=>5,'logging'=>0,'remove_email'=>0,'password_login'=>1,'password_signup'=>0,'login_page'=>0));
    }
    public function settings() {
        $settings=wp_parse_args(get_option(self::OPTION,array()),self::defaults());
        $settings['api_key']=self::api_key();
        return $settings;
    }
    public static function api_key() {
        if(defined('TENOWEB_SMS_API_KEY')) return (string)TENOWEB_SMS_API_KEY;
        $shared=get_option(self::SHARED_API_OPTION,false);
        if($shared!==false) return (string)$shared;
        $mobile=get_option(self::OPTION,array());
        if(!empty($mobile['api_key'])) return (string)$mobile['api_key'];
        $order=get_option('tenoweb_order_sms_settings',array());
        return (string)($order['api_key']??'');
    }
    public function __construct() {
        Tenoweb_Mobile_Admin_UI::register(array(__CLASS__,'api_key'));
        new Teno_Login_Frontend($this);
        add_filter('wp_mail',array('Teno_Login_Flow','mail'),100);
        add_filter('pre_wp_mail',array('Teno_Login_Flow','pre_mail'),PHP_INT_MAX,2);
        $this->tools=new Teno_Login_Tools($this,array($this,'sanitize'));
        add_filter('woocommerce_locate_template', array($this,'template'), 99, 3);
        add_action('woocommerce_before_customer_login_form', array($this,'assets'));
        add_action('wp_enqueue_scripts', function() { if (function_exists('is_checkout') && is_checkout()) $this->assets(); });
        add_action('init', array($this,'session'));
        add_action('tenoweb_mobile_cleanup', array($this,'cleanup'));
        add_action('init', function() { if(!wp_next_scheduled('tenoweb_mobile_cleanup')) wp_schedule_event(time()+3600,'daily','tenoweb_mobile_cleanup'); });
        foreach (array('boot','send','verify','complete','identify','email_login','email_signup') as $action) {
            add_action('wp_ajax_nopriv_tenoweb_mobile_'.$action, array($this,'ajax'));
            add_action('wp_ajax_tenoweb_mobile_'.$action, array($this,'ajax'));
        }
        add_action('admin_menu', array($this,'menu'));
        add_action('admin_enqueue_scripts',function(){wp_enqueue_style('teno-login-menu',plugins_url('assets/menu.css',__FILE__),array(),'1.8.1');});
        add_action('admin_init', array($this,'register_settings'));
        add_action('admin_bar_menu',array($this,'toolbar_credit'),90);
        foreach(array('admin_enqueue_scripts','wp_enqueue_scripts') as $hook) add_action($hook,function() {
            if(current_user_can('manage_options') && is_admin_bar_showing()) wp_enqueue_style('tenoweb-sms-toolbar',plugins_url('assets/toolbar.css',__FILE__),array(),'1.8.1');
        });
        add_action('admin_enqueue_scripts',function($hook) {
            if($hook!=='toplevel_page_tenoweb-mobile') return;
            wp_enqueue_media();
            wp_enqueue_script('teno-appearance',plugins_url('assets/appearance.js',__FILE__),array(),(string)filemtime(__DIR__.'/assets/appearance.js'),true);
            wp_localize_script('teno-appearance','tenoAppearance',array('presets'=>Teno_Login_Appearance::presets()));
            wp_enqueue_style('tenoweb-mobile-admin-ui',plugins_url('assets/admin-ui.css',__FILE__),array(),(string)filemtime(__DIR__.'/assets/admin-ui.css'));
            wp_enqueue_script('tenoweb-mobile-admin-controls',plugins_url('assets/admin-controls.js',__FILE__),array(),(string)filemtime(__DIR__.'/assets/admin-controls.js'),true);
            wp_enqueue_script('tenoweb-mobile-admin-ui',plugins_url('assets/admin-ui.js',__FILE__),array('tenoweb-mobile-admin-controls'),(string)filemtime(__DIR__.'/assets/admin-ui.js'),true);
            wp_localize_script('tenoweb-mobile-admin-ui','tenowebAdminUI',array('url'=>admin_url('admin-ajax.php'),'action'=>'tenoweb_mobile_admin_connection','nonce'=>wp_create_nonce('tenoweb_mobile_admin_connection')));
            wp_enqueue_script('tenoweb-otp-admin',plugins_url('assets/admin.js',__FILE__),array('tenoweb-mobile-admin-ui'),(string)filemtime(__DIR__.'/assets/admin.js'),true);
        });
        add_action('wp_dashboard_setup', function() { if(current_user_can('manage_options')) wp_add_dashboard_widget('tenoweb_login_credit','ورود پیامکی تنو — SMS.ir',array($this,'credit')); });
        add_filter('woocommerce_checkout_fields', function($fields) { if($this->settings()['remove_email']) $fields['billing']['billing_email']['required']=false; return $fields; });
        add_filter('woocommerce_get_country_locale', function($locale) { if($this->settings()['remove_email']) foreach($locale as &$country) $country['email']['required']=false; return $locale; });
        add_filter('woocommerce_checkout_registration_required', function($required) { return is_user_logged_in() ? false : $required; });
        add_action('before_woocommerce_init', function() { if(class_exists('Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) { \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables',__FILE__,true); } });
    }
    public static function normalize($phone) {
        if(!is_scalar($phone)) return '';
        if(strlen((string)$phone)>100) return '';
        $phone=strtr((string)$phone,array_combine(preg_split('//u','۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩',-1,PREG_SPLIT_NO_EMPTY),str_split('01234567890123456789')));
        $phone=preg_replace('/[\s\-()]+/u','',$phone);
        $phone=preg_replace('/^(?:\+98|0098|98)(9\d{9})$/','0$1',$phone);
        return preg_match('/^09[0-9]{9}$/D',$phone) ? $phone : '';
    }
    public function session() {
        if (wp_doing_ajax() && isset($_REQUEST['action']) && strpos(sanitize_key(is_string($_REQUEST['action']) ? $_REQUEST['action'] : ''),'tenoweb_mobile_')===0) {
            $cookie=isset($_COOKIE['tenoweb_mobile_session']) && is_string($_COOKIE['tenoweb_mobile_session']) ? $_COOKIE['tenoweb_mobile_session'] : '';
            $this->sid=preg_match('/^[a-f0-9]{64}$/D',$cookie) ? $cookie : bin2hex(random_bytes(32));
            if($cookie!==$this->sid) setcookie('tenoweb_mobile_session',$this->sid,array('expires'=>0,'path'=>'/','secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Lax'));
        }
    }
    private function key() { return 'tenoweb_otp_'.hash_hmac('sha256',$this->sid,wp_salt('auth')); }
    public function cleanup() {
        global $wpdb;
        $names=$wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'tenoweb\\_rate\\_%' OR option_name LIKE 'tenoweb\\_%\\_lock%' OR option_name LIKE 'tenoweb\\_otp\\_%'");
        foreach($names as $name) {
            $value=get_option($name);
            if(strpos($name,'tenoweb_otp_')===0 && is_array($value) && (int)($value['until']??(($value['started']??0)+self::SESSION_LIFETIME))<=time()) { delete_option($name); continue; }
            if((is_array($value) && ($value['until']??PHP_INT_MAX)<time()) || (is_numeric($value) && (int)$value<time()-120)) delete_option($name);
            elseif(strpos($name,'tenoweb_otp_')===0 && is_array($value) && !empty($value['numbers']) && is_array($value['numbers'])) {
                $changed=false;
                foreach($value['numbers'] as $phone=>$entry) {
                    if(!is_array($entry) || empty($entry['expires']) || $entry['expires']<=time()) {
                        unset($value['numbers'][$phone]);
                        $changed=true;
                    }
                }
                if(isset($value['phone']) && !isset($value['numbers'][$value['phone']])) {
                    unset($value['phone'],$value['sent'],$value['digits']);
                    $changed=true;
                }
                if($changed) update_option($name,$value,false);
            }
        }
    }
    private function respond($success,$data) {
        // Discard incidental PHP warnings/output from hooks, never the JSON itself.
        if($this->response_buffer_level!==null) while(ob_get_level()>$this->response_buffer_level) ob_end_clean();
        if($success) wp_send_json_success($data);
        else wp_send_json_error($data);
    }
    private function fail($message,$retry=0) { $this->respond(false,array('message'=>$message,'retry'=>$retry)); }
    private function log($event,$phone='',$status='') {
        if(!$this->settings()['logging']) return;
        $logs=get_option('tenoweb_mobile_logs',array());
        if(!is_array($logs)) $logs=array();
        $masked_phone=$phone ? substr($phone,0,4).'***'.substr($phone,-2) : '';
        $logs[]=array('time'=>current_time('mysql'),'event'=>$event,'phone'=>$masked_phone,'status'=>sanitize_text_field($status));
        update_option('tenoweb_mobile_logs',array_slice($logs,-200),false);
    }
    private function api($path,$body=null) {
        $s=$this->settings();
        $args=array('timeout'=>15,'redirection'=>0,'limit_response_size'=>65536,'headers'=>array('X-API-KEY'=>$s['api_key'],'Content-Type'=>'application/json','Accept'=>'application/json'));
        if($body!==null) { $args['method']='POST'; $args['body']=wp_json_encode($body); }
        $r=wp_remote_request('https://api.sms.ir/v1/'.$path,$args);
        if(is_wp_error($r)) return $r;
        $data=json_decode(wp_remote_retrieve_body($r),true);
        if(wp_remote_retrieve_response_code($r)!==200 || !is_array($data) || (int)($data['status']??0)!==1) return new WP_Error('sms','SMS.ir status '.(int)($data['status']??0));
        return $data['data']??null;
    }
    private function limit($identity,$max,$window) {
        $key='tenoweb_rate_'.hash_hmac('sha256',$identity,wp_salt('auth'));
        $r=get_option($key,array('count'=>0,'until'=>0));
        if($r['until']<=time()) $r=array('count'=>0,'until'=>time()+$window);
        if($r['count'] >= $max) return $r['until']-time();
        $r['count']++; update_option($key,$r,false); return 0;
    }
    public function ajax() {
        $this->response_buffer_level=ob_get_level();
        ob_start();
        try {
            $this->dispatch();
        } catch (\Throwable $error) {
            $reference=bin2hex(random_bytes(6));
            // Private server log only: no request payload, OTP, credentials or stack arguments.
            error_log('[Tenoweb Mobile Login '.$reference.'] '.get_class($error).' in '.$error->getFile().':'.$error->getLine());
            $this->log('server_error','','reference='.$reference);
            $this->fail('خطای سرور هنگام ورود. لطفاً با پشتیبانی تماس بگیرید. شناسه پیگیری: '.$reference);
        }
    }
    private function dispatch() {
        nocache_headers();
        if(!$this->sid) $this->fail('سرویس در دسترس نیست.');
        foreach(array('action','token','phone','code','website','context','email','name','password','rememberme') as $field) {
            if(isset($_REQUEST[$field]) && !is_string($_REQUEST[$field])) $this->fail('Invalid request.');
            if(isset($_POST[$field]) && !is_string($_POST[$field])) $this->fail('Invalid request.');
        }
        $action=str_replace('tenoweb_mobile_','',sanitize_key($_REQUEST['action']??''));
        if(!in_array($action,array('boot','send','verify','complete','identify','email_login','email_signup'),true)) $this->fail('Invalid request.');
        $key=$this->key(); $state=get_option($key,array());
        if(($_SERVER['REQUEST_METHOD']??'')!=='POST') $this->fail('Invalid request.');
        // Database-backed locks serialize requests even without a persistent object cache.
        $locks=array($key.'_lock','tenoweb_ip_lock_'.hash('sha256',$_SERVER['REMOTE_ADDR']??''));
        $phone=self::normalize(wp_unslash(in_array($action,array('verify','complete'),true) ? ($state['phone']??'') : ($_POST['phone']??'')));
        if($action!=='boot') $locks[]='tenoweb_phone_lock_'.hash('sha256',$phone);
        $email=strtolower(trim(wp_unslash($_POST['email']??'')));
        if(in_array($action,array('identify','email_login','email_signup'),true)) $locks[]='tenoweb_email_lock_'.hash('sha256',$email);
        $owned=array();
        foreach($locks as $lock) {
            $old=get_option($lock);
            if(is_numeric($old) && (int)$old<time()-120) delete_option($lock);
            if(!add_option($lock,time(),'','no')) {
                foreach($owned as $item) delete_option($item);
                $this->fail('درخواست دیگری در حال انجام است. چند ثانیه بعد تلاش کنید.',3);
            }
            $owned[]=$lock;
        }
        register_shutdown_function(function() use($owned) { foreach($owned as $lock) delete_option($lock); });
        // Re-read after acquiring locks; a concurrent request may have consumed the OTP.
        wp_cache_delete($key,'options');
        $state=get_option($key,array()); $s=$this->settings();
        if(!is_array($state) || (int)($state['until']??(($state['started']??0)+self::SESSION_LIFETIME))<=time()) {
            delete_option($key); $state=array();
        }
        if($action==='boot') {
            if(empty($s['mobile_login'])) {unset($state['phone'],$state['verified_until'],$state['digits']);if($state) update_option($key,$state,false);}
            if(empty($state['csrf'])) {
                $retry=$this->limit('boot:'.($_SERVER['REMOTE_ADDR']??''),100,3600);
                if($retry) $this->fail('Too many sessions. Please try again later.',$retry);
                $state=array('csrf'=>bin2hex(random_bytes(24)),'started'=>time(),'until'=>time()+self::SESSION_LIFETIME);
                update_option($key,$state,false);
            }
            if(($state['verified_until']??0)>time()) $this->respond(true,array('token'=>$state['csrf'],'next'=>'profile','phone'=>$state['phone']));
            $entry=$state['numbers'][$state['phone']??'']??array();
            $active=!empty($entry['hash']) && ($entry['expires']??0)>time();
            $this->respond(true,array('token'=>$state['csrf'],'phone'=>$active ? $state['phone'] : '','retry'=>max(0,($state['sent']??0)+$s['resend']-time()),'digits'=>$state['digits']??$s['digits'],'expires_in'=>max(0,($entry['expires']??0)-time())));
        }
        if(empty($state['csrf']) || !hash_equals($state['csrf'],(string)($_POST['token']??'')) || !empty($_POST['website']) || time()-$state['started']<2) $this->fail('درخواست نامعتبر است. دوباره تلاش کنید.');
        if(in_array($action,array('identify','email_login','email_signup'),true)) {
            foreach(array('email-ip:'.($_SERVER['REMOTE_ADDR']??''),'email:'.$email) as $identity) {
                $retry=$this->limit($identity,10,900);
                if($retry) $this->fail('تعداد تلاش‌ها زیاد است. کمی بعد تلاش کنید.',$retry);
            }
            if($action==='identify') {unset($state['verified_until'],$state['phone'],$state['digits']);update_option($key,$state,false);}
            $result=Teno_Login_Email_Auth::run($action,$email,$s);
            if(is_wp_error($result)) $this->fail($result->get_error_message());
            if(isset($result['redirect'])) delete_option($key);
            $this->respond(true,$result);
        }
        if(in_array($action,array('send','verify','complete'),true) && empty($s['mobile_login'])) $this->fail('ورود پیامکی غیرفعال است.');
        if($action==='send') {
            unset($state['verified_until']);
            if(!$phone) $this->fail('شماره موبایل معتبر مانند 09123456789 وارد کنید.');
            if(!$s['api_key'] || !$s['template_id']) $this->fail('تنظیمات پیامک تکمیل نشده است.');
            $wait=max(0,($state['sent']??0)+$s['resend']-time());
            if($wait) $this->fail('برای ارسال مجدد صبر کنید.',$wait);
            foreach(array(array('ip:'.($_SERVER['REMOTE_ADDR']??''),$s['ip_limit']),array('phone:'.$phone,$s['phone_limit'])) as $rule) {
                $retry=$this->limit($rule[0],$rule[1],$s['window']);
                if($retry) { $this->log('rate_limit',$phone); $this->fail('تعداد درخواست‌ها بیش از حد مجاز است.',$retry); }
            }
            // Rotate the code on resend; retain attempts and expiry to prevent brute-force resets.
            $entry=$state['numbers'][$phone]??array();
            if(empty($entry['expires']) || $entry['expires']<=time()) {
                $entry=array('attempts'=>0,'digits'=>$s['digits'],'expires'=>time()+self::OTP_LIFETIME);
            }
            if($entry['attempts'] >= $s['attempts']) $this->fail('تعداد تلاش‌ها بیش از حد مجاز است. مرورگر را ببندید و دوباره باز کنید.');
            $code=str_pad((string)random_int(0,(10**$entry['digits'])-1),$entry['digits'],'0',STR_PAD_LEFT);
            $entry['hash']=hash_hmac('sha256',$code,wp_salt('auth'));
            unset($entry['code']);
            foreach($state['numbers']??array() as $number=>$previous) if(($previous['expires']??0)<=time()) unset($state['numbers'][$number]);
            if(count($state['numbers']??array())>=20 && !isset($state['numbers'][$phone])) $this->fail('Too many numbers in this session.');
            $state['numbers'][$phone]=$entry;
            $state['sent']=time(); update_option($key,$state,false);
            $result=$this->api('send/verify',array('mobile'=>$phone,'templateId'=>(int)$s['template_id'],'parameters'=>array(array('name'=>$s['parameter'],'value'=>$code))));
            if(is_wp_error($result)) { $this->log('send_failed',$phone,$result->get_error_message()); $this->fail('ارسال پیامک ناموفق بود. کمی بعد تلاش کنید.',$s['resend']); }
            $state['phone']=$phone; $state['digits']=$entry['digits']; update_option($key,$state,false);
            $this->log('sent',$phone); $this->respond(true,array('phone'=>$phone,'retry'=>$s['resend'],'digits'=>$entry['digits'],'expires_in'=>max(0,$entry['expires']-time())));
        }
        if(!in_array($action,array('verify','complete'),true) || empty($state['phone'])) $this->fail('ابتدا کد دریافت کنید.');
        $phone=$state['phone']; $entry=$state['numbers'][$phone];
        if($action==='complete') {
            if(($state['verified_until']??0)<=time()) $this->fail('تایید شماره منقضی شد. کد جدید بگیرید.');
        } else {
        if(empty($entry['expires']) || $entry['expires']<=time()) $this->fail('کد تایید منقضی شده است. لطفاً کد جدید درخواست کنید.');
        $retry=$this->limit('verify:'.($_SERVER['REMOTE_ADDR']??''),$s['ip_limit']*3,$s['window']);
        if($retry) $this->fail('تعداد تلاش‌ها بیش از حد مجاز است.',$retry);
        if($entry['attempts'] >= $s['attempts']) $this->fail('تعداد تلاش‌ها بیش از حد مجاز است.');
        $code=strtr(wp_unslash($_POST['code']??''),array('۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9'));
        $state['numbers'][$phone]['attempts']++; update_option($key,$state,false);
        if(empty($entry['hash']) || !hash_equals($entry['hash'],hash_hmac('sha256',$code,wp_salt('auth')))) { $this->log('invalid_code',$phone); $this->fail('کد وارد شده صحیح نیست.'); }
        }
        // Billing fields are editable contact details, never proof of account ownership.
        $users=get_users(array('meta_key'=>'tenoweb_verified_mobile','meta_value'=>$phone,'number'=>2,'count_total'=>false));
        if(count($users)>1) $this->fail('این شماره به چند حساب متصل است. با پشتیبانی تماس بگیرید.');
        $user=$users ? $users[0] : false;
        if(!$user && get_user_by('login',$phone)) $this->fail('برای اتصال شماره به حساب موجود با پشتیبانی تماس بگیرید.');
        if($user && !Teno_Login_Frontend::customer($user)) $this->fail('برای این حساب از ورود عادی وردپرس استفاده کنید.');
        if(!$user) {
            if(empty($s['mobile_signup'])) $this->fail('ثبت‌نام با موبایل غیرفعال است.');
            $password_mode=self::password_enabled() ? $s['mobile_password'] : 'disabled';
            if($action==='verify' && ($s['signup_name']!=='hidden' || $password_mode!=='disabled')) {
                unset($state['numbers'][$phone]['hash']);
                $state['verified_until']=time()+600;
                update_option($key,$state,false);
                $this->respond(true,array('next'=>'profile','phone'=>$phone));
            }
            $name=sanitize_text_field(wp_unslash($_POST['name']??''));
            $password=wp_unslash($_POST['password']??'');
            if($s['signup_name']==='hidden') $name='';
            if(($s['signup_name']==='required' && !$name) || strlen($name)>200) $this->fail('نام خود را وارد کنید.');
            if($password_mode==='disabled') $password='';
            if($password_mode==='required' && !$password) $this->fail('رمز عبور را وارد کنید.');
            if($password && !self::password_enabled()) $this->fail('رمز عبور غیرفعال است.');
            if($password && !Teno_Login_Email_Auth::password_valid($password)) $this->fail('رمز باید حداقل 12 کاراکتر باشد.');
            $generated_email=Teno_Login_Flow::generated_address($phone,$s);
            if(is_wp_error($generated_email)) $this->fail($generated_email->get_error_message());
            $customer_data=array('user_login'=>$phone,'user_pass'=>$password ?: wp_generate_password(32,true,true),'user_email'=>$generated_email,'meta_input'=>$generated_email ? array('teno_generated_email'=>$generated_email) : array(),'role'=>function_exists('WC') ? 'customer' : 'subscriber','display_name'=>$name ?: 'کاربر','first_name'=>$name,'last_name'=>'','source'=>'tenoweb-mobile-login');
            $id=wp_insert_user($customer_data);
            if(is_wp_error($id)) $this->fail('ایجاد حساب ناموفق بود. دوباره تلاش کنید.');
            if(function_exists('WC')) update_user_meta($id,'billing_phone',$phone);
            update_user_meta($id,'tenoweb_verified_mobile',$phone);
            $user=get_user_by('id',$id);
            if(function_exists('WC')) do_action('woocommerce_created_customer',$id,$customer_data,true);
        }
        if(!$user instanceof WP_User) $this->fail('خواندن حساب کاربری ناموفق بود. دوباره تلاش کنید.');
        update_user_meta($user->ID,'tenoweb_verified_mobile',$phone);
        // Consume before authentication hooks, which may throw or terminate the request.
        delete_option($key);
        if(function_exists('WC')) {
            if(!WC()->session && is_callable(array(WC(),'initialize_session'))) WC()->initialize_session();
            if(!empty($s['remember_mobile'])) wc_set_customer_auth_cookie($user->ID);
            else {wp_set_current_user($user->ID);wp_set_auth_cookie($user->ID,false,is_ssl());}
            if(is_callable(array(WC()->session,'set_customer_session_cookie'))) WC()->session->set_customer_session_cookie(true);
        } else {
            wp_set_current_user($user->ID);
            wp_set_auth_cookie($user->ID,!empty($s['remember_mobile']),is_ssl());
        }
        do_action('wp_login',$user->user_login,$user);
        $this->log('login',$phone);
        delete_option($key);
        // The client chooses a known flow, never a redirect URL.
        $destination=self::destination(($_POST['context']??'')==='checkout');
        $redirect=apply_filters('tenoweb_mobile_login_redirect',$destination,$user);
        $this->respond(true,array('redirect'=>wp_validate_redirect($redirect,$destination)));
    }
    public static function account_url() {
        $s=get_option(self::OPTION,array());
        $page=(int)($s['login_page']??0);
        if($page && get_post_status($page)==='publish') return get_permalink($page);
        if(function_exists('wc_get_page_permalink')) {
            $url=wc_get_page_permalink('myaccount');
            if($url && $url!==home_url('/')) return $url;
        }
        return add_query_arg(array('tenoweb_auth'=>'1'),home_url('/'));
    }
    public static function destination($checkout=false) {
        return $checkout && function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : self::account_url();
    }
    public static function password_enabled() {
        $s=get_option(self::OPTION,array());
        return !isset($s['password_login']) || !empty($s['password_login']);
    }
    public static function password_url($checkout=false) {
        return self::auth_url('password',$checkout);
    }
    public static function auth_url($mode='',$checkout=false) {
        return add_query_arg(array('tenoweb_login'=>$mode,'tenoweb_return'=>$checkout ? 'checkout' : 'account'),self::account_url());
    }
    public function template($template,$name,$path) {
        if(!in_array($name,array('myaccount/form-login.php','checkout/form-login.php'),true)) return $template;
        if($name==='myaccount/form-login.php' && Teno_Login_Frontend::mode()!=='otp') return __DIR__.'/templates/form-password.php';
        return __DIR__.'/templates/form-login.php';
    }
    public function assets() {
        wp_enqueue_style('tenoweb-mobile',plugins_url('assets/login.css',__FILE__),array(),'1.8.1');
        wp_enqueue_script('tenoweb-mobile',plugins_url('assets/login.js',__FILE__),array(),(string)filemtime(__DIR__.'/assets/login.js'),true);
        wp_localize_script('tenoweb-mobile','tenowebMobile',array('url'=>admin_url('admin-ajax.php')));
    }
    public function menu() { add_menu_page('ورود پیامکی تنو','ورود پیامکی تنو','manage_options','tenoweb-mobile',array($this,'admin'),'dashicons-smartphone',56); }
    public function register_settings() {
        register_setting('tenoweb_mobile',self::OPTION,array('sanitize_callback'=>array($this,'sanitize')));
        add_filter('option_page_capability_tenoweb_mobile',function(){ return 'manage_options'; });
    }
    public function sanitize($input) {
        if(!is_array($input)) return get_option(self::OPTION,self::defaults());
        foreach($input as $value) if(!is_scalar($value) && $value!==null) return get_option(self::OPTION,self::defaults());
        $out=self::defaults();
        foreach(array('logging','remove_email','password_login','password_signup') as $key) $out[$key]=empty($input[$key]) ? 0 : 1;
        foreach(Teno_Login_Flow::booleans() as $key) $out[$key]=!empty($input[$key]??$out[$key]) ? 1 : 0;
        foreach(Teno_Login_Flow::enums() as $key=>$values) $out[$key]=(string)($input[$key]??$out[$key]);
        $out['generated_email_pattern']=trim((string)($input['generated_email_pattern']??$out['generated_email_pattern']));
        if(!$out['generated_email'] && !Teno_Login_Flow::valid_pattern($out['generated_email_pattern'])) $out['generated_email_pattern']=Teno_Login_Flow::settings()['generated_email_pattern'];
        $flow_error=Teno_Login_Flow::validate($out);
        if($flow_error) {add_settings_error(self::OPTION,'teno_flow',$flow_error,'error');return wp_parse_args(get_option(self::OPTION,array()),self::defaults());}
        $api_key=trim((string)($input['api_key']??''));
        if(!defined('TENOWEB_SMS_API_KEY')) {
            if(!empty($input['clear_api_key'])) update_option(self::SHARED_API_OPTION,'',false);
            elseif($api_key!=='') update_option(self::SHARED_API_OPTION,sanitize_text_field($api_key),false);
            elseif(self::api_key()!=='') update_option(self::SHARED_API_OPTION,self::api_key(),false);
        }
        $out['api_key']='';
        $out['parameter']=preg_replace('/[^a-zA-Z0-9_]/','',$input['parameter']??'CODE') ?: 'CODE';
        foreach(array('template_id'=>array(0,PHP_INT_MAX),'digits'=>array(4,8),'resend'=>array(10,3600),'window'=>array(60,86400),'phone_limit'=>array(1,100),'ip_limit'=>array(1,1000),'attempts'=>array(1,20)) as $key=>$bounds) $out[$key]=max($bounds[0],min($bounds[1],absint($input[$key]??$out[$key])));
        $out=array_merge($out,Teno_Login_Appearance::clean($input));
        $out['login_page']=absint($input['login_page']??0);
        if(!$out['password_login']) $out['password_signup']=0;
        delete_transient('tenoweb_sms_credit');
        if(!$out['logging']) delete_option('tenoweb_mobile_logs');
        return $out;
    }
    private function credit_value() {
        $credit=get_transient('tenoweb_sms_credit');
        if($credit===false) {
            $result=$this->api('credit');
            $credit=!is_wp_error($result) && is_numeric($result) ? array('value'=>$result) : array('error'=>true);
            set_transient('tenoweb_sms_credit',$credit,isset($credit['error']) ? 60 : 300);
        }
        if(!is_array($credit) || !isset($credit['value']) || !is_numeric($credit['value'])) return new WP_Error('credit','دریافت شارژ پنل ناموفق بود.');
        return $credit['value'];
    }
    public static function format_credit($value) { return sprintf('%.0f',floor((float)$value)); }
    public function toolbar_credit($bar) {
        if(!current_user_can('manage_options')) return;
        $credit=$this->settings()['api_key'] ? $this->credit_value() : null;
        $label=$credit===null ? 'تنظیم نشده' : (is_wp_error($credit) ? 'نامشخص' : self::format_credit($credit));
        $bar->add_node(array('id'=>'tenoweb-login-credit','parent'=>'top-secondary','title'=>esc_html('شارژ ورود پیامکی: '.$label),'href'=>admin_url('admin.php?page=tenoweb-mobile'),'meta'=>array('title'=>'شارژ پنل SMS.ir — تنظیمات ورود با موبایل')));
    }
    public function credit() {
        if(!current_user_can('manage_options')) return;
        if(!$this->settings()['api_key']) { echo '<p>کلید API را در تنظیمات وارد کنید.</p>'; return; }
        $credit=$this->credit_value();
        echo '<p>'.esc_html(is_wp_error($credit) ? 'دریافت شارژ پنل ناموفق بود.' : 'شارژ پنل: '.self::format_credit($credit)).'</p><p><small>اعتبار اعلام‌شده توسط SMS.ir؛ کش تا 5 دقیقه.</small></p>';
    }
    public function admin() {
        if(!current_user_can('manage_options')) return;
        if(isset($_GET['tools'])) {$this->tools->render();return;}
        if(isset($_POST['tenoweb_clear'])) { check_admin_referer('tenoweb_clear_logs'); delete_option('tenoweb_mobile_logs'); }
        Tenoweb_OTP_Admin_View::render($this);
    }
}
add_action('plugins_loaded',function() { new Tenoweb_Mobile_Login(); });
add_action('before_woocommerce_init',function() {
    if(class_exists('Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks',__FILE__,false);
    }
});
register_deactivation_hook(__FILE__,function() { wp_clear_scheduled_hook('tenoweb_mobile_cleanup'); });

register_activation_hook(__FILE__,array('Teno_Login_Tools','activate'));
