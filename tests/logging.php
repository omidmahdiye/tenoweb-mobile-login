<?php
define('ABSPATH',__DIR__);
$options=array('tenoweb_mobile_settings'=>array('logging'=>1));
function add_action(...$a) {} function add_filter(...$a) {} function register_activation_hook(...$args) {}
function register_deactivation_hook(...$a) {}
function wp_parse_args($a,$b) {return array_merge($b,$a);}
function get_option($key,$default=false) {global $options;return $options[$key]??$default;}
function update_option($key,$value,...$a) {global $options;$options[$key]=$value;}
function delete_option($key) {global $options;unset($options[$key]);}
function current_time($type) {return '2026-10-18 12:00:00';}
function sanitize_text_field($text) {return strip_tags($text);}
require dirname(__DIR__).'/tenoweb-mobile-login.php';
$plugin=new Tenoweb_Mobile_Login();
$method=new ReflectionMethod($plugin,'log');$method->setAccessible(true);
$method->invoke($plugin,'sent','09123456789');
$method->invoke($plugin,'sent','09123456789');
$method->invoke($plugin,'invalid_code','09123456789');
$logs=$options['tenoweb_mobile_logs'];
if($logs[0]['phone']!=='0912***89' || isset($logs[0]['otp']) || isset($logs[1]['otp']) || isset($logs[2]['otp'])) throw new RuntimeException('Masked phone / OTP privacy check failed');
for($i=0;$i<205;$i++) $method->invoke($plugin,'login','09123456789');
if(count($options['tenoweb_mobile_logs'])!==200) throw new RuntimeException('Log retention failed');
$options['tenoweb_mobile_settings']['logging']=0;
$before=$options['tenoweb_mobile_logs'];$method->invoke($plugin,'sent','09351234567');
if($options['tenoweb_mobile_logs']!==$before) throw new RuntimeException('Disabled logging wrote data');
echo "Masked phone, OTP privacy, retention and disabled logging checks passed.\n";
