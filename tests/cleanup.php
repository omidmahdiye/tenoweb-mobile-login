<?php
define('ABSPATH',__DIR__);
function add_action(...$a) {} function add_filter(...$a) {} function register_activation_hook(...$args) {}
function register_deactivation_hook(...$a) {}
function wp_parse_args($a,$b) {return array_merge($b,$a);}
function get_option($key,$default=false) {global $options;return $options[$key]??$default;}
function update_option($key,$value,$autoload=null) {global $options;$options[$key]=$value;}
function delete_option($key) {global $options;unset($options[$key]);}
class Tenoweb_Cleanup_DB {
    public $options='wp_options';
    public $names=array();
    public function get_col($query) {return $this->names;}
}
global $wpdb,$options;
$wpdb=new Tenoweb_Cleanup_DB();
$now=time();
$expired='tenoweb_otp_expired';
$mixed='tenoweb_otp_mixed';
$wpdb->names=array($expired,$mixed,'tenoweb_rate_expired','tenoweb_lock_expired');
$options=array(
    $expired=>array('csrf'=>'expired-token','started'=>$now-1000,'phone'=>'09120000000','sent'=>$now-900,'digits'=>5,'numbers'=>array('09120000000'=>array('code'=>'12345','expires'=>$now-1))),
    $mixed=>array('csrf'=>'active-token','started'=>$now-20,'phone'=>'09120000002','sent'=>$now-10,'digits'=>5,'numbers'=>array('09120000001'=>array('code'=>'11111','expires'=>$now-1),'09120000002'=>array('code'=>'22222','expires'=>$now+600))),
    'tenoweb_rate_expired'=>array('count'=>1,'until'=>$now-1),
    'tenoweb_lock_expired'=>$now-121,
);
$options['tenoweb_otp_abandoned']=array('csrf'=>'old','started'=>$now-86401);
$wpdb->names[]='tenoweb_otp_abandoned';
require dirname(__DIR__).'/tenoweb-mobile-login.php';
(new Tenoweb_Mobile_Login())->cleanup();
if(isset($options[$expired]['numbers']['09120000000']) || isset($options[$expired]['phone'])) throw new RuntimeException('Expired session OTP was not removed');
if(isset($options[$mixed]['numbers']['09120000001']) || !isset($options[$mixed]['numbers']['09120000002']) || $options[$mixed]['phone']!=='09120000002') throw new RuntimeException('Mixed OTP session cleanup failed');
if(isset($options['tenoweb_rate_expired']) || isset($options['tenoweb_lock_expired'])) throw new RuntimeException('Expired rate/lock cleanup failed');
if(isset($options['tenoweb_otp_abandoned'])) throw new RuntimeException('Abandoned session retained');
echo "Expired OTP entries, rate counters and locks are cleaned while live session state is preserved.\n";
