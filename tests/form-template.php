<?php
define('ABSPATH',__DIR__);
$logged_in=false;$checkout=false;$hooks=0;
function is_user_logged_in(){return $GLOBALS['logged_in'];}
function is_checkout(){return $GLOBALS['checkout'];}
function do_action(...$args){$GLOBALS['hooks']++;}
function wp_unique_id($prefix){static $id=0;return $prefix.++$id;}
function wc_get_checkout_url(){return 'https://shop.example/checkout/';}
function wc_get_page_permalink($page){return 'https://shop.example/my-account/';}
function wp_login_url($redirect){return 'https://shop.example/wp-login.php?redirect_to='.urlencode($redirect);}
function esc_attr($value){return htmlspecialchars($value,ENT_QUOTES,'UTF-8');}
function esc_url($value){return esc_attr($value);}
function render_form(){ob_start();include dirname(__DIR__).'/templates/form-login.php';return ob_get_clean();}
$logged_in=true;
if(render_form()!=='' || $hooks!==0)throw new RuntimeException('Authenticated customer sees login form or login hooks');
$logged_in=false;$account=render_form();$checkout=true;$payment=render_form();
if(strpos($account,'data-context="account"')===false || strpos($payment,'data-context="checkout"')===false || strpos($payment,urlencode(wc_get_checkout_url()))===false)throw new RuntimeException('Wrong flow or password return link');
preg_match_all('/\bid="([^"]+)"/',$account.$payment,$ids);
if(count($ids[1])!==count(array_unique($ids[1])))throw new RuntimeException('Duplicate input IDs across forms');
if(strpos($account,'autocomplete="one-time-code"')===false || strpos($account,'inputmode="numeric"')===false || strpos($account,'aria-live="off"')===false)throw new RuntimeException('Autofill or quiet countdown missing');
if(preg_match('/[۰-۹٠-٩]/u',$account.$payment))throw new RuntimeException('Non-English display digits');
echo "Guest/account/checkout rendering, signed-in guard, unique IDs and mobile input semantics passed.\n";
