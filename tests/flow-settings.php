<?php
define('ABSPATH',__DIR__);
$users=array();$meta=array();
class WP_User {public $ID,$user_email;public function __construct($id,$email){$this->ID=$id;$this->user_email=$email;}}
class WP_Error {public $code;public function __construct($code,$message){$this->code=$code;}}
function home_url($path=''){return 'https://www.example.test/subsite/';}
function is_email($email){return filter_var($email,FILTER_VALIDATE_EMAIL)!==false;}
function get_user_by($field,$email){return $GLOBALS['users'][strtolower($email)]??false;}
function email_exists($email){return get_user_by('email',$email) ? 1 : false;}
function get_user_meta($id,$key,$single){return $GLOBALS['meta'][$id][$key]??'';}
function get_option($key,$default=false){return $default;}
require dirname(__DIR__).'/includes/flow-settings.php';
function check_flow($ok,$message){if(!$ok)throw new RuntimeException($message);}
$s=array_merge(Teno_Login_Flow::defaults(),array('password_login'=>1));
check_flow(Teno_Login_Flow::validate($s)==='','Defaults rejected');
foreach(array('mobile_login','mobile_signup','otp_autosubmit','password_recovery') as $key)check_flow($s[$key]===1,'Legacy behavior changed');
$off=$s;$off['password_login']=0;$off['mobile_login']=0;check_flow(Teno_Login_Flow::validate($off)!=='','All methods disabled');
foreach(array('{mobile}@{domain}','user-{mobile}@members.example.test','{random}@{domain}') as $pattern)check_flow(Teno_Login_Flow::valid_pattern($pattern),'Valid pattern rejected');
foreach(array('same@example.test','{unknown}@{domain}','{mobile}@{mobile}','bad {mobile}@example.test',"{mobile}@example.test\r\nBcc: other@example.test",array()) as $pattern)check_flow(!Teno_Login_Flow::valid_pattern($pattern),'Unsafe pattern accepted');
check_flow(Teno_Login_Flow::generated_address('09123456789',$s)==='','Generated email not opt-in');
$s['generated_email']=1;$address=Teno_Login_Flow::generated_address('09123456789',$s);check_flow($address==='09123456789@example.test','Site domain not expanded');
$users[$address]=new WP_User(1,$address);
$collision=Teno_Login_Flow::generated_address('09123456789',$s);check_flow($collision!==$address && is_email($collision) && strpos($collision,'09123456789+')===0,'Collision linked existing address');
$meta[1]['teno_generated_email']=$address;
$real='admin@example.test';$mail=array('to'=>array('Customer <'.$address.'>',$real),'headers'=>array('Cc: '.$address.', cc@example.test','Bcc: '.$address),'subject'=>'test');
$clean=Teno_Login_Flow::mail($mail);check_flow($clean['to']===array($real) && $clean['headers']===array('Cc: cc@example.test'),'Placeholder recipient not removed independently');
check_flow(Teno_Login_Flow::pre_mail(null,$clean)===null,'Real mail blocked');
check_flow(Teno_Login_Flow::pre_mail(null,array('to'=>$address))===false,'Late placeholder recipient not blocked');
check_flow(Teno_Login_Flow::pre_mail(true,Teno_Login_Flow::mail(array('to'=>$address)))===false,'Empty recipient mail sent');
$normal=array('to'=>$real,'headers'=>'Reply-To: support@example.test');check_flow(Teno_Login_Flow::mail($normal)===$normal,'Normal mail mutated');
$users[$address]->user_email='real@example.test';check_flow(!Teno_Login_Flow::generated_user($users[$address]),'Real replacement still marked placeholder');
echo "Flow defaults, safe patterns, site-domain expansion, collisions, recipient filtering and real-email replacement passed.\n";
