<?php
define('ABSPATH',__DIR__);
$cache=false;$calls=0;$allowed=true;
class WP_Error {public function __construct(...$a) {}}
function add_action(...$a) {} function add_filter(...$a) {} function register_activation_hook(...$args) {}
function register_deactivation_hook(...$a) {}
function wp_parse_args($a,$b) {return array_merge($b,$a);}
function get_option($key,$default=false) {return $key==='tenoweb_mobile_settings'?array('api_key'=>'test-key'):$default;}
function delete_option(...$args) {}
function get_transient($key) {global $cache;return $cache;}
function set_transient($key,$value,$ttl) {global $cache;$cache=$value;}
function is_wp_error($value) {return $value instanceof WP_Error;}
function wp_remote_request(...$a) {global $calls;$calls++;return array('code'=>200,'body'=>'{"status":1,"data":1969.53}');}
function wp_remote_retrieve_body($r) {return $r['body'];} function wp_remote_retrieve_response_code($r) {return $r['code'];}
function current_user_can($cap) {global $allowed;return $allowed;}
function esc_html($text) {return htmlspecialchars($text,ENT_QUOTES,'UTF-8');} function admin_url($path) {return '/'.$path;}
require dirname(__DIR__).'/tenoweb-mobile-login.php';
$plugin=new Tenoweb_Mobile_Login();
foreach(array('1969.53'=>'1969','1969.99'=>'1969','0.99'=>'0','2000'=>'2000') as $input=>$expected) if(Tenoweb_Mobile_Login::format_credit($input)!==$expected) throw new RuntimeException('Credit flooring failed');
$bar=new class {public $nodes=array();public function add_node($node){$this->nodes[]=$node;}};
$plugin->toolbar_credit($bar);ob_start();$plugin->credit();$html=ob_get_clean();
if($bar->nodes[0]['title']!=='شارژ ورود پیامکی: 1969' || strpos($html,'شارژ پنل: 1969')===false || strpos($html,'1969.53')!==false || $calls!==1) throw new RuntimeException('Toolbar/widget shared credit failed');
$allowed=false;$plugin->toolbar_credit($bar);if(count($bar->nodes)!==1) throw new RuntimeException('Credit permission failed');
echo "Whole-number display, toolbar link, shared cache and permission checks passed.\n";
