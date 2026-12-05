<?php
define('ABSPATH',__DIR__);
$settings=array('password_login'=>0,'password_signup'=>0);$options=array();
function add_action(...$a){} function add_filter(...$a){} function register_activation_hook(...$args) {}
function register_deactivation_hook(...$a){}
function get_option($key,$default=false){return $key==='tenoweb_mobile_settings' ? $GLOBALS['settings'] : ($GLOBALS['options'][$key]??$default);}
function add_option($key,$value,...$a){if(isset($GLOBALS['options'][$key]))return false;$GLOBALS['options'][$key]=$value;return true;}
function update_option($key,$value,...$a){$GLOBALS['options'][$key]=$value;}
function delete_option($key){unset($GLOBALS['options'][$key]);}
function home_url($path=''){return 'https://example.test/';}
function add_query_arg($args,$url){return $url.'?'.http_build_query($args);}
function wp_unslash($x){return $x;}
function wp_parse_args($a,$b){return array_merge($b,$a);}
function wp_salt($scheme){return 'test';}
function is_user_logged_in(){return false;}
function wp_verify_nonce($nonce,$action){return $nonce==='valid' && $action==='teno_customer_auth';}
function is_email($input){return strpos($input,'@')!==false;}
function is_wp_error($x){return $x instanceof WP_Error;}
class WP_Error {public $errors=array();public function __construct($code='',$message=''){if($code)$this->add($code,$message);}public function add($code,$message){$this->errors[$code]=$message;}public function has_errors(){return (bool)$this->errors;}}
class WP_User {public $roles;public $ID=1;public function __construct($role){$this->roles=array($role);}}
function get_user_meta(...$args){return $GLOBALS['pending']??false;}
function user_can($user,$cap){return in_array('administrator',$user->roles,true);}
function get_user_by($field,$id){return $id===1 ? new WP_User('subscriber') : false;}
require dirname(__DIR__).'/tenoweb-mobile-login.php';
function verify($condition,$message){if(!$condition)throw new RuntimeException($message);}
$plugin=new Tenoweb_Mobile_Login();$front=new Teno_Login_Frontend($plugin);
foreach(array('subscriber','customer') as $role)verify(is_wp_error($front->password_policy(new WP_User($role),'test','password')),'Disabled passwords accepted');
$admin=new WP_User('administrator');verify($front->password_policy($admin,'admin','password')===$admin,'Administrator locked out');
verify($front->reset_policy(true,1)===false,'Disabled reset accepted');
verify($front->registration_policy(new WP_Error())->has_errors(),'Disabled registration accepted');
$_GET=array('tenoweb_login'=>'password');verify(Teno_Login_Frontend::mode()==='otp','Disabled form route accepted');
verify(Tenoweb_Mobile_Login::account_url()==='https://example.test/?tenoweb_auth=1','Standalone route unavailable');
$_POST=array('teno_action'=>'password');$front->submit();verify(Teno_Login_Frontend::$message!=='','Direct disabled POST accepted');
$settings['password_login']=1;$pending=true;verify(is_wp_error($front->password_policy(new WP_User('subscriber'),'test','password')),'Unconfirmed email accepted by native password auth');$pending=false;verify(Teno_Login_Frontend::mode()==='otp','Enabled password route unavailable');
$_GET['tenoweb_login']='signup';verify(Teno_Login_Frontend::mode()==='otp','Disabled signup route accepted');
verify($front->registration_policy(new WP_Error())->has_errors(),'Independent signup policy not enforced');
$settings['password_signup']=1;verify(Teno_Login_Frontend::mode()==='otp','Enabled signup unavailable');
$_COOKIE['teno_auth_csrf']=str_repeat('a',64);$_POST=array('teno_action'=>'password','teno_nonce'=>'invalid','teno_csrf'=>hash_hmac('sha256',str_repeat('a',64),'test'));
$front->submit();verify(strpos(Teno_Login_Frontend::$message,'فرم منقضی')!==false,'Missing nonce validation');
$_POST['teno_nonce']='valid';$_POST['teno_csrf']='forged';$front->submit();verify(strpos(Teno_Login_Frontend::$message,'فرم منقضی')!==false,'Missing browser CSRF binding');
$_POST['teno_csrf']=hash_hmac('sha256',str_repeat('a',64),'test');$_POST['username']='unknown';$_POST['password']='bad';$_SERVER['REMOTE_ADDR']='127.0.0.1';
for($i=0;$i<11;$i++)$front->submit();
verify(strpos(Teno_Login_Frontend::$message,'15')!==false,'Password rate limit missing');
$_GET['tenoweb_login']=array('reset');verify(Teno_Login_Frontend::mode()==='otp','Array input not rejected');
echo "Standalone routing, password/signup policy, admin access, reset policy, CSRF and password rate limits passed.\n";

$settings['password_recovery']=0;verify($front->reset_policy(true,1)===false,'Recovery policy bypass');
$_POST=array('teno_action'=>'forgot');$front->submit();verify(strpos(Teno_Login_Frontend::$message,'غیرفعال')!==false,'Direct disabled recovery POST accepted');
echo "Independent recovery policy enforced on native reset and direct POST.\n";
