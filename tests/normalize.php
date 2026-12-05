<?php
define('ABSPATH',__DIR__);
function add_filter(...$args) {}
function add_action(...$args) {}
function register_activation_hook(...$args) {}
function register_deactivation_hook(...$args) {}
function wp_parse_args($args,$defaults) { return array_merge($defaults,$args); }
function get_option($name,$default=false) { return $default; }
function delete_transient(...$args) {}
function delete_option(...$args) {}
function sanitize_text_field($text) { return strip_tags($text); }
function add_settings_error(...$args){$GLOBALS['settings_error']=true;}
function absint($n) { return abs((int)$n); }
require dirname(__DIR__).'/tenoweb-mobile-login.php';
$cases=array('۰۹۱۲۳۴۵۶۷۸۹'=>'09123456789','٠٩١٢٣٤٥٦٧٨٩'=>'09123456789','+98 912 345 6789'=>'09123456789','00989123456789'=>'09123456789','989123456789'=>'09123456789','09123456789'=>'09123456789','09123'=>'','+979123456789'=>'','091234567890'=>'','0912abc6789'=>'');
foreach($cases as $input=>$expected) if(Tenoweb_Mobile_Login::normalize($input)!==$expected) throw new RuntimeException('Failed normalization: '.$input);
$p=new Tenoweb_Mobile_Login();
$s=$p->sanitize(array('digits'=>99,'resend'=>0,'attempts'=>0,'parameter'=>'<CODE>','logging'=>0));
if($s['digits']!==8 || $s['resend']!==10 || $s['attempts']!==1 || $s['parameter']!=='CODE') throw new RuntimeException('Settings bounds failed');
echo "10 normalization cases and settings bounds passed.\n";

$settings_error=false;$clean=$p->sanitize(array('mobile_login'=>0,'password_login'=>0,'api_key'=>'must-not-write'));
if(!$settings_error || $clean['mobile_login']!==1)throw new RuntimeException('Invalid flow saved or credentials changed before validation');
$settings_error=false;$clean=$p->sanitize(array('signup_name'=>'invalid'));
if(!$settings_error)throw new RuntimeException('Invalid name policy accepted');
echo "Invalid flow settings rejected before shared credential mutation.\n";
