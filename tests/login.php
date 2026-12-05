<?php
define('ABSPATH',__DIR__);
$mode=$argv[1]??'new'; $options=array(); $created=false; $auth=false; $hook=false;
class WP_User { public $ID=42; public $user_login='09123456789'; public $roles=array('customer'); }
function add_action(...$a) {} function add_filter(...$a) {} function register_activation_hook(...$args) {}
function register_deactivation_hook(...$a) {}
function wp_parse_args($a,$b) {return array_merge($b,$a);}
function get_option($key,$default=false) {global $options; return $options[$key]??$default;}
function update_option($key,$value,...$a) {global $options; $options[$key]=$value;}
function delete_option($key) {global $options; unset($options[$key]);}
function add_option($key,$value,...$a) {global $options; if(isset($options[$key])) return false; $options[$key]=$value; return true;}
function wp_doing_ajax() {return true;} function sanitize_key($v) {return $v;} function is_ssl() {return true;}
function wp_salt($v) {return 'test-salt';} function wp_unslash($v) {return $v;} function sanitize_text_field($v) {return trim(strip_tags($v));} function nocache_headers() {}
function get_user_by($field,$value) {global $mode,$created; return $field==='id' || $mode==='existing' || $mode==='unverified' || $created ? new WP_User() : false;}
function wp_cache_delete(...$a) {}
function get_users($a) {global $mode; if($a['meta_key']!=='tenoweb_verified_mobile') throw new RuntimeException('Unsafe identity lookup'); if($mode==='duplicate') return array(new WP_User(),new WP_User()); if($mode==='privileged') { $u=new WP_User(); $u->roles=array('administrator'); return array($u); } return $mode==='existing' ? array(new WP_User()) : array();} function user_can(...$a) {return false;}
function wp_generate_password(...$a) {return 'test-random-password';}
function is_wp_error($v) {return false;} function is_email($v){return filter_var($v,FILTER_VALIDATE_EMAIL)!==false;} function email_exists($v){return false;}
function wp_insert_user($data) {global $created,$mode; if($data['role']!==($mode==='standalone' ? 'subscriber' : 'customer'))throw new RuntimeException('Unsafe signup role');if($mode==='generated' && ($data['user_email']!=='09123456789@shop.example' || ($data['meta_input']['teno_generated_email']??'')!==$data['user_email']))throw new RuntimeException('Generated address not recorded atomically'); if($mode==='nameless' && $data['first_name']!=='')throw new RuntimeException('Hidden name accepted');$created=true; return 42;}
function update_user_meta(...$a) {}
function get_user_meta(...$a) {return false;}
function delete_user_meta(...$a) {}
function do_action($name,...$args) {
    global $mode,$hook;
    if($name==='woocommerce_created_customer') {
        foreach(array('user_login','user_pass','user_email','role','display_name','first_name','last_name') as $key) if(!array_key_exists($key,$args[1])) throw new Error('Missing '.$key);
        if($mode==='error') throw new TypeError('Simulated incompatible extension');
        if($mode==='warning') echo '<p>Unexpected plugin output</p>';
    }
    if($name==='wp_login') {if(function_exists('WC') && !WC()->session) throw new Error('Session missing'); $hook=true;}
}
class TestSession {public function init_session_cookie() {} public function set_customer_session_cookie($v) {}}
class TestWoo { public $session; public function initialize_session() {$this->session=new TestSession();} }
if($mode!=='standalone') {function WC() {static $woo; return $woo??($woo=new TestWoo());}}
function wp_set_current_user($id) {}
function wp_set_auth_cookie(...$args) {$GLOBALS['auth']=true;}
function add_query_arg($args,$url){return $url.'?'.http_build_query($args);}
function wc_set_customer_auth_cookie($id) {global $auth; $auth=true; WC()->session->init_session_cookie();}
function home_url($path='') {return 'https://shop.example/';}
if($mode!=='standalone'){function wc_get_page_permalink($name) {return 'https://shop.example/my-account/';}}
function wc_get_checkout_url() {return 'https://shop.example/checkout/';}
function apply_filters($hook,$value,...$args) {return $value;}
function wp_validate_redirect($url,$fallback) {return $url;}
function wp_send_json_success($data) {
    global $auth,$hook,$options,$state_key,$mode;
    if($mode==='profile') {if(($data['next']??'')!=='profile' || $auth || empty($options[$state_key]['verified_until']) || isset($options[$state_key]['numbers']['09123456789']['hash'])) {fwrite(STDERR,'Profile proof assertion failed');exit(1);} echo "Verified profile challenge passed\n";exit(0);}
    if(!$auth || !$hook || isset($options[$state_key]) || ob_get_level()!==0) {fwrite(STDERR,'Login assertion failed'); exit(1);}
    $expected=$mode==='standalone' ? 'https://shop.example/?tenoweb_auth=1' : ($mode==='checkout' ? 'https://shop.example/checkout/' : 'https://shop.example/my-account/');
    if($data['redirect']!==$expected) {fwrite(STDERR,'Unexpected login destination');exit(1);}
    echo $mode." login passed\n"; exit(0);
}
function wp_send_json_error($data) {
    global $mode,$options,$state_key;
    $valid=$mode==='error' ? strpos($data['message'],'شناسه پیگیری:')!==false : ($mode==='wrong' ? strpos($data['message'],'صحیح نیست')!==false : ($mode==='expired' && strpos($data['message'],'منقضی')!==false));
    if(in_array($mode,array('unverified','duplicate','privileged','missing-proof','expired-proof','mobile-disabled','signup-disabled','required-password'),true)) $valid=true;
    if(!$valid || !isset($options[$state_key]) || ob_get_level()!==0) {fwrite(STDERR,'Error assertion failed'); exit(1);}
    echo $mode." handling passed\n"; exit(0);
}
require dirname(__DIR__).'/tenoweb-mobile-login.php';
$_COOKIE['tenoweb_mobile_session']=str_repeat('a',64);
$_REQUEST['action']='tenoweb_mobile_verify'; $_SERVER['REQUEST_METHOD']='POST'; $_SERVER['REMOTE_ADDR']='127.0.0.1';
$_POST=array('phone'=>'09123456789','token'=>'test-csrf','code'=>$mode==='wrong' ? '99999' : '12345');
if($mode==='checkout') $_POST['context']='checkout';
if($mode==='external-context') $_POST['context']='https://evil.example/';
$state_key='tenoweb_otp_'.hash_hmac('sha256',str_repeat('a',64),'test-salt');
$expires=$mode==='expired' ? time()-1 : time()+600;
$options[$state_key]=array('csrf'=>'test-csrf','started'=>time()-5,'phone'=>'09123456789','numbers'=>array('09123456789'=>array('hash'=>hash_hmac('sha256','12345','test-salt'),'attempts'=>0,'digits'=>5,'expires'=>$expires)));
if(in_array($mode,array('standalone','new','checkout','external-context','warning','error','required-password','generated'),true)) {
    $_REQUEST['action']='tenoweb_mobile_complete';$_POST['name']='Test Customer';
    $options[$state_key]['verified_until']=time()+600;
    unset($options[$state_key]['numbers']['09123456789']['hash']);
}
if(in_array($mode,array('missing-proof','expired-proof'),true)){$_REQUEST['action']='tenoweb_mobile_complete';$options[$state_key]['verified_until']=$mode==='expired-proof' ? time()-1 : 0;}
if($mode==='mobile-disabled') $options[Tenoweb_Mobile_Login::OPTION]=array('mobile_login'=>0);
if($mode==='signup-disabled') $options[Tenoweb_Mobile_Login::OPTION]=array('mobile_signup'=>0);
if($mode==='required-password') $options[Tenoweb_Mobile_Login::OPTION]=array('mobile_password'=>'required');
if($mode==='nameless') {$options[Tenoweb_Mobile_Login::OPTION]=array('signup_name'=>'hidden','mobile_password'=>'disabled');$_POST['name']='ignore me';}
if($mode==='generated') $options[Tenoweb_Mobile_Login::OPTION]=array('generated_email'=>1);
$plugin=new Tenoweb_Mobile_Login(); $plugin->session(); $plugin->ajax();
exit(1);
