<?php
define('ABSPATH',__DIR__);
$options=array(); $sent=array();
class TestResponse extends Exception { public $success; public $data; public function __construct($success,$data) { $this->success=$success; $this->data=$data; } }
function add_action(...$a) {} function add_filter(...$a) {} function register_activation_hook(...$args) {}
function register_deactivation_hook(...$a) {}
function wp_parse_args($a,$b) { return array_merge($b,$a); }
function get_option($key,$default=false) { global $options; return $options[$key]??$default; }
function add_option($key,$value,...$a) { global $options; if(isset($options[$key])) return false; $options[$key]=$value; return true; }
function update_option($key,$value,...$a) { global $options; $options[$key]=$value; }
function delete_option($key) { global $options; unset($options[$key]); }
function wp_cache_delete(...$a) {} function nocache_headers() {} function WC() {}
function wp_doing_ajax() { return true; } function is_ssl() { return true; }
function wp_salt($scheme) { return 'test-secret'; }
function sanitize_key($value) { return $value; } function wp_unslash($value) { return $value; }
function wp_send_json_success($data) { throw new TestResponse(true,$data); }
function wp_send_json_error($data) { throw new TestResponse(false,$data); }
function wp_json_encode($value) { return json_encode($value); }
function wp_remote_request($url,$args) { global $sent; $sent[]=json_decode($args['body'],true); return array('code'=>200,'body'=>'{"status":1,"data":{}}'); }
function wp_remote_retrieve_body($r) { return $r['body']; } function wp_remote_retrieve_response_code($r) { return $r['code']; }
function is_wp_error($r) { return false; }
require dirname(__DIR__).'/tenoweb-mobile-login.php';
function check($value,$message) { if(!$value) throw new RuntimeException($message); }
$options[Tenoweb_Mobile_Login::OPTION]=array('template_id'=>123,'api_key'=>'fake-key');
$_COOKIE['tenoweb_mobile_session']=str_repeat('b',64);
$_SERVER['REQUEST_METHOD']='POST'; $_SERVER['REMOTE_ADDR']='127.0.0.1';
$_REQUEST['action']='tenoweb_mobile_boot';
$plugin=new Tenoweb_Mobile_Login(); $plugin->session();
$dispatch=new ReflectionMethod($plugin,'dispatch'); $dispatch->setAccessible(true);
$call=function($action,$post=array()) use($dispatch,$plugin) {
    global $options;
    foreach(array_keys($options) as $key) if(strpos($key,'_lock')!==false) unset($options[$key]);
    $_REQUEST=array('action'=>'tenoweb_mobile_'.$action); $_POST=$post;
    try { $dispatch->invoke($plugin); } catch(TestResponse $r) { return $r; }
    throw new RuntimeException('No response');
};
$r=$call('boot'); check($r->success,'Boot works');
$key='tenoweb_otp_'.hash_hmac('sha256',str_repeat('b',64),'test-secret');
check($options[$key]['until']>time(),'Session expiry stored');
$options[$key]['started']=time()-5;
$post=array('token'=>$r->data['token'],'phone'=>'09123456789');
$r=$call('send',$post); check($r->success,'Send works');
$entry=$options[$key]['numbers']['09123456789'];
check(!isset($entry['code']) && $entry['hash']===hash_hmac('sha256',$sent[0]['parameters'][0]['value'],'test-secret'),'Only keyed OTP hash persisted');
$r=$call('send',$post); check(!$r->success && count($sent)===1,'Resend cooldown prevents request');
$options[$key]['sent']=time()-61;
$options[$key]['numbers']['09123456789']['attempts']=2;
$r=$call('send',$post); check($r->success && count($sent)===2,'Resend after cooldown');
$next=$options[$key]['numbers']['09123456789'];
check($next['attempts']===2 && $next['expires']===$entry['expires'],'Resend does not reset attempt or expiry budget');
check($next['hash']===hash_hmac('sha256',$sent[1]['parameters'][0]['value'],'test-secret'),'Resent code matches stored hash');
$r=$call('send',array('token'=>array('bad'))); check(!$r->success,'Array request rejected');
$options[$key]['until']=time()-1;
$r=$call('send',$post); check(!$r->success && !isset($options[$key]),'Expired session cannot send');
echo "OTP storage, resend budgets, request validation and session expiry passed.\n";
