<?php
define('ABSPATH',__DIR__);
$options=array(
    'tenoweb_mobile_settings'=>array('api_key'=>'legacy-mobile-key'),
    'tenoweb_order_sms_settings'=>array('api_key'=>'legacy-order-key'),
);
function add_action(...$a) {} function add_filter(...$a) {} function register_activation_hook(...$args) {}
function register_deactivation_hook(...$a) {}
function wp_parse_args($a,$b) {return array_merge($b,$a);}
function get_option($key,$default=false) {global $options;return $options[$key]??$default;}
function update_option($key,$value,$autoload=null) {global $options;$options[$key]=$value;}
function delete_option($key) {global $options;unset($options[$key]);}
function sanitize_text_field($value) {return strip_tags($value);}
function absint($value) {return abs((int)$value);}
function delete_transient($key) {}
require dirname(__DIR__).'/tenoweb-mobile-login.php';
if(Tenoweb_Mobile_Login::api_key()!=='legacy-mobile-key') throw new RuntimeException('Legacy mobile API key fallback failed');
unset($options['tenoweb_mobile_settings']['api_key']);
if(Tenoweb_Mobile_Login::api_key()!=='legacy-order-key') throw new RuntimeException('Legacy order API key fallback failed');
$options['tenoweb_sms_api_key']='shared-key';
if(Tenoweb_Mobile_Login::api_key()!=='shared-key') throw new RuntimeException('Shared API key did not take precedence');
$plugin=new Tenoweb_Mobile_Login();
$plugin->sanitize(array('api_key'=>'','template_id'=>123));
if($options['tenoweb_sms_api_key']!=='shared-key') throw new RuntimeException('Saving other settings removed the shared API key');
$saved=$plugin->sanitize(array('api_key'=>'new-key','template_id'=>123));
if($options['tenoweb_sms_api_key']!=='new-key' || $saved['api_key']!=='') throw new RuntimeException('Mobile settings did not update shared credential storage');
$plugin->sanitize(array('api_key'=>'','template_id'=>123,'clear_api_key'=>1));
if($options['tenoweb_sms_api_key']!=='' || Tenoweb_Mobile_Login::api_key()!=='') throw new RuntimeException('Clearing key did not clear the shared credential');
echo "Shared SMS.ir key preference, legacy fallback, save and clear passed.\n";
