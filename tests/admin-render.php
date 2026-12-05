<?php
define('ABSPATH',__DIR__);
function add_action(...$a) {} function add_filter(...$a) {} function register_activation_hook(...$args) {}
function register_deactivation_hook(...$a) {}
function wp_parse_args($a,$b) {return array_merge($b,$a);}
function get_option($key,$default=false) {
    if($key==='tenoweb_mobile_settings') return array('api_key'=>'test-example-key','template_id'=>123456,'logging'=>1);
    if($key==='tenoweb_mobile_logs') return array(array('time'=>'2026-10-18 12:30:00','event'=>'sent','phone'=>'0912***89','status'=>''),array('time'=>'2026-10-18 12:31:00','event'=>'login','phone'=>'0912***89','status'=>''));
    return $default;
}
function get_pages($args){return array();}
function home_url($path=''){return 'https://shop.example/';}
function add_query_arg($args,$url){return $url.'?'.http_build_query($args);}
function delete_option(...$args) {}
function current_user_can($cap) {return true;}
function get_transient($key) {return array('value'=>2500);}
function is_wp_error($value) {return false;}
function settings_errors() {} function settings_fields($group) {} function wp_nonce_field($action) {}
function plugins_url($path,$file=''){return $path;}
function admin_url($path) {return '/'.$path;}
function esc_attr($value) {return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function esc_html($value) {return esc_attr($value);} function esc_url($value) {return esc_attr($value);}
function checked($a,$b,$echo=true) {return $a==$b?'checked':'';}
function selected($a,$b,$echo=true) {return $a==$b?'selected':'';}
function submit_button($text,$type,$name,$wrap=true) {echo '<button type="submit" class="button button-primary" name="'.esc_attr($name).'">'.esc_html($text).'</button>';}
require dirname(__DIR__).'/tenoweb-mobile-login.php';
$plugin=new Tenoweb_Mobile_Login();
$base='<!doctype html><html lang="fa" dir="rtl"><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{font:14px Tahoma,Arial;background:#f0f0f1;margin:24px}input,select,button{box-sizing:border-box;font:inherit;border:1px solid #8c8f94;border-radius:3px;padding:8px}button{cursor:pointer;background:#f6f7f7;color:#2271b1}.button-primary{background:#2271b1;color:white}table{width:100%;border-collapse:collapse}h1,h2{line-height:1.5}</style><link rel="stylesheet" href="../assets/admin-ui.css">';
foreach(array('settings','logs') as $tab) {
    $_GET['tab']=$tab;ob_start();$plugin->admin();$html=ob_get_clean();
    if(strpos($html,'tw-brand-logo')===false) throw new RuntimeException('Tenoweb brand missing from settings UI');
    if(preg_match('/class="[^"]*\b(wrap|widefat|button-primary|description)\b/',$html)) throw new RuntimeException('WordPress presentation class leaked');
    if($tab==='settings') {
        foreach(array_keys(Tenoweb_Mobile_Login::defaults()) as $key) if(substr_count($html,'name="tenoweb_mobile_settings['.$key.']"')!==(in_array($key,Teno_Login_Flow::booleans(),true) ? 2 : 1)) throw new RuntimeException('Missing or duplicate setting: '.$key);
        if(strpos($html,'value="test-example-key"')!==false || strpos($html,'data-panel-link=')===false || strpos($html,'page=tenoweb-order-sms')!==false) throw new RuntimeException('Shared API privacy or settings navigation failed');
    }
    if($tab==='logs' && (strpos($html,'0912***89')===false || strpos($html,'کد ارسال‌شده')!==false || strpos($html,'01234')!==false || strpos($html,'ارسال کد تایید')===false)) throw new RuntimeException('Masked log presentation failed');
    file_put_contents(__DIR__.'/admin-'.$tab.'.html',$base.$html.'<script src="../assets/admin-ui.js"></script><script src="../assets/admin.js"></script></html>');
}
echo "Settings render once; logs show masked phones and no OTP values.\n";
