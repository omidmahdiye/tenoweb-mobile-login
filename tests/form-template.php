<?php
define('ABSPATH',__DIR__);
$logged_in=false;$checkout=false;$hooks=0;
function is_user_logged_in(){return $GLOBALS['logged_in'];}
function home_url($path=''){return 'https://shop.example/';}
function wp_salt($key){return 'test';}
function esc_html($value){return esc_attr($value);}
function is_checkout(){return $GLOBALS['checkout'];}
function do_action(...$args){$GLOBALS['hooks']++;}
function wp_unique_id($prefix){static $id=0;return $prefix.++$id;}
function wc_get_checkout_url(){return 'https://shop.example/checkout/';}
function wc_get_page_permalink($page){return 'https://shop.example/my-account/';}
function add_action(...$args) {}
function add_filter(...$args) {}
function register_activation_hook(...$args) {}
function register_deactivation_hook(...$args) {}
function wp_parse_args($args,$defaults){return array_merge($defaults,$args);}
function get_option($name,$default=false){return $name==='tenoweb_mobile_settings' ? array('api_key'=>'test','template_id'=>1) : $default;}
function add_query_arg($args,$url){return $url.'?'.http_build_query($args);}
function wc_get_endpoint_url($endpoint,$value,$url){return $url.$endpoint.'/';}
function wp_unslash($value){return stripslashes($value);}
function wp_nonce_field($action,$name){if($action!=='teno_customer_auth')throw new RuntimeException('Wrong nonce action');echo '<input name="'.$name.'" value="test-nonce">';}
require dirname(__DIR__).'/tenoweb-mobile-login.php';
function esc_attr($value){return htmlspecialchars($value,ENT_QUOTES,'UTF-8');}
function esc_url($value){return esc_attr($value);}
function render_form(){ob_start();include dirname(__DIR__).'/templates/form-login.php';return ob_get_clean();}
$logged_in=true;
if(render_form()!=='' || $hooks!==0)throw new RuntimeException('Authenticated customer sees login form or login hooks');
$logged_in=false;$account=render_form();$checkout=true;$payment=render_form();
if(strpos($account,'data-context="account"')===false || strpos($payment,'data-context="checkout"')===false || strpos($payment,'tenoweb_return=checkout')===false)throw new RuntimeException('Wrong flow or password return link');
preg_match_all('/\bid="([^"]+)"/',$account.$payment,$ids);
if(count($ids[1])!==count(array_unique($ids[1])))throw new RuntimeException('Duplicate input IDs across forms');
if(strpos($account,'autocomplete="one-time-code"')===false || strpos($account,'inputmode="numeric"')===false || strpos($account,'aria-live="off"')===false)throw new RuntimeException('Autofill or quiet countdown missing');
if(preg_match('/[۰-۹٠-٩]/u',$account.$payment))throw new RuntimeException('Non-English display digits');
echo "Guest/account/checkout rendering, signed-in guard, unique IDs and mobile input semantics passed.\n";

$plugin=new Tenoweb_Mobile_Login();
$_GET=array('tenoweb_login'=>'password','tenoweb_return'=>'checkout');
if(basename($plugin->template('original','myaccount/form-login.php',''))!=='form-password.php' || basename($plugin->template('original','checkout/form-login.php',''))!=='form-login.php')throw new RuntimeException('Wrong password template routing');
$_POST=array('username'=>'<script>alert(1)</script>','password'=>'never-render-this-secret');
ob_start();include dirname(__DIR__).'/templates/form-password.php';$password=ob_get_clean();
foreach(array('method="post"','name="teno_nonce"','name="teno_action"','autocomplete="current-password"','https://shop.example/checkout/','tenoweb_login=forgot') as $required)if(strpos($password,$required)===false)throw new RuntimeException('Missing password form feature: '.$required);
if(strpos($password,'<script>')!==false || strpos($password,'never-render-this-secret')!==false || strpos($account.$payment.$password,'wp-login.php')!==false)throw new RuntimeException('Unsafe password form output');
$_GET['tenoweb_return']='https://evil.example/';
ob_start();include dirname(__DIR__).'/templates/form-password.php';$safe=ob_get_clean();
if(strpos($safe,'href="https://shop.example/my-account/"')===false || strpos($safe,'evil.example')!==false)throw new RuntimeException('Untrusted password redirect');
$logged_in=true;ob_start();include dirname(__DIR__).'/templates/form-password.php';if(ob_get_clean()!=='')throw new RuntimeException('Password form shown while signed in');
echo "Customer password route, nonce, recovery, escaping and safe redirects passed.\n";
