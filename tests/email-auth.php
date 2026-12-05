<?php
/** Isolated email authentication boundaries; no real mail or users. */
define('ABSPATH',__DIR__);
$settings=array('password_login'=>1,'password_signup'=>1);$users=array();$signed=false;$mail=true;$created=array();
class WP_Error {private $message;public function __construct($code='',$message=''){$this->message=$message;}public function has_errors(){return (bool)$this->message;}public function get_error_message(){return $this->message;}}
class WP_User {public $ID=1,$user_login='customer',$user_email='customer@example.test',$user_pass='saved',$roles=array('customer');}
class Tenoweb_Mobile_Login {public static function password_enabled(){return (bool)$GLOBALS['settings']['password_login'];}public static function auth_url($mode){return 'https://example.test/?tenoweb_login='.$mode;}public static function destination($checkout){return $checkout ? 'https://example.test/checkout/' : 'https://example.test/account/';}}
class Teno_Login_Frontend {public static function input($name,$post){return isset($_POST[$name]) && is_string($_POST[$name]) ? $_POST[$name] : '';}public static function customer($user){return $user instanceof WP_User && $user->roles===array('customer');}}
function is_wp_error($v){return $v instanceof WP_Error;}function is_email($v){return filter_var($v,FILTER_VALIDATE_EMAIL)!==false;}
function get_user_by($field,$value){foreach($GLOBALS['users'] as $u)if(($field==='id' && $u->ID===$value)||($field==='email' && $u->user_email===$value))return $u;return false;}
function sanitize_text_field($v){return trim(strip_tags($v));}function apply_filters($hook,$value,...$a){return $value;}
function get_user_meta($id,$key,$single){return $key==='teno_generated_email' ? ($GLOBALS['generated']??'') : ($GLOBALS['pending']??false);}
function wp_check_password($password,...$a){return $password==='Good-password-2026!';}
function wp_signon($args,$secure){$GLOBALS['signed']=true;return $args['user_password']==='Good-password-2026!' ? new WP_User() : new WP_Error('bad','wrong');}
function is_ssl(){return true;}function get_password_reset_key($user){return 'random-confirmation-key';}
function add_query_arg($args,$url){return $url.'&'.http_build_query($args);}function wp_mail($to,$subject,$message){if(strpos($message,'wp-login.php')!==false)throw new RuntimeException('Exposed core login URL');return $GLOBALS['mail'];}
function wp_insert_user($data){$GLOBALS['created']=$data;$u=new WP_User();$u->user_email=$data['user_email'];$GLOBALS['users'][]=$u;return 1;}
require dirname(__DIR__).'/includes/flow-settings.php';
require dirname(__DIR__).'/includes/email-auth.php';
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
function run_email($action,$email='customer@example.test'){return Teno_Login_Email_Auth::run($action,$email,$GLOBALS['settings']);}
check(run_email('identify')['next']==='signup','New email should select signup');
$settings['password_signup']=0;check(is_wp_error(run_email('identify')),'Registration policy bypass');$settings['password_signup']=1;
$settings['password_login']=0;check(is_wp_error(run_email('identify')),'Password policy bypass');$settings['password_login']=1;
check(is_wp_error(run_email('identify','broken')),'Invalid email accepted');
$_POST=array('name'=>'Sara','password'=>'short');check(is_wp_error(run_email('email_signup')),'Weak password accepted');
$_POST['password']='Good-password-2026!';$_POST['name']='';check(is_wp_error(run_email('email_signup')),'Empty name accepted');
$_POST['name']='Sara';$r=run_email('email_signup');check($r['next']==='confirmation' && !$signed,'Signup logged in before email proof');
check($created['role']==='subscriber' && $created['meta_input']['teno_email_pending']===1,'Unsafe registration role or missing pending gate');
check(run_email('identify')['next']==='password','Existing email should select password');
check(is_wp_error(run_email('email_signup')),'Duplicate signup accepted');
$pending=true;$signed=false;check(run_email('email_login')['next']==='confirmation' && !$signed,'Unverified email signed in');
$mail=false;check(is_wp_error(run_email('email_login')),'Mail failure hidden');$mail=true;
$_POST['password']='bad';check(is_wp_error(run_email('email_login')) && !$signed,'Bad pending credentials accepted');
$pending=false;$_POST['password']='Good-password-2026!';$_POST['context']='https://evil.example/';check(run_email('email_login')['redirect']==='https://example.test/account/','Unsafe redirect');
$users[0]->roles=array('administrator');$signed=false;check(is_wp_error(run_email('email_login')) && !$signed,'Privileged customer login accepted');
echo "Email routing, admin policies, signup validation, pending gate, confirmation delivery, duplicate/privileged protection and safe redirects passed.\n";

$users=array();$settings['signup_name']='hidden';$settings['email_confirmation']=0;$signed=false;$_POST['name']='Not stored';
$r=run_email('email_signup','other@example.test');check(isset($r['redirect']) && $signed && $created['first_name']==='' && $created['meta_input']['teno_email_pending']===0,'No-confirmation/hidden-name flow failed');
$users[0]->user_email='customer@example.test';$generated='customer@example.test';$signed=false;check(is_wp_error(run_email('email_login')) && !$signed,'Generated email login allowed');
echo "Configurable confirmation, hidden name and placeholder login policy passed.\n";
