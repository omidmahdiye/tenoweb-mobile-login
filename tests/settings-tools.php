<?php
define('ABSPATH',__DIR__);
$options=array();$transients=array();
function add_action(...$a){}function add_filter(...$a){}function register_activation_hook(...$a){}function register_deactivation_hook(...$a){}
function get_option($key,$default=false){return $GLOBALS['options'][$key]??$default;}
function update_option($key,$value,...$a){$GLOBALS['options'][$key]=$value;}
function set_transient($key,$value,$ttl){$GLOBALS['transients'][$key]=$value;}
function get_current_user_id(){return 7;}
function current_user_can($cap){return $GLOBALS['allowed']??false;}
function wp_die(...$args){throw new RuntimeException('permission');}
function check_admin_referer($action){throw new RuntimeException('nonce');}
function wp_parse_args($a,$b){return array_merge($b,$a);}
function wp_attachment_is_image($id){return $id===42;}
function wc_get_order_statuses(){return array('wc-processing'=>'Processing');}
function must($condition,$message){if(!$condition)throw new RuntimeException($message);}
require dirname(__DIR__).'/tenoweb-mobile-login.php';
$class='Teno_Login_Tools';
$config=Tenoweb_Mobile_Login::defaults();
$export=$class::portable(array_merge($config,array('api_key'=>'never-export','clear_api_key'=>1,'login_page'=>23,'logo_id'=>42)));
foreach(array('api_key','clear_api_key','login_page','logo_id') as $key)must(!array_key_exists($key,$export),'Sensitive or local reference leaked');
$document=array('schema'=>1,'plugin'=>$class::PAGE,'settings'=>$export);
must($class::validate($document)===$export,'Valid export rejected');
$invalid=array(null,array(),array_replace($document,array('schema'=>2)),array_replace($document,array('plugin'=>'other-plugin')));
foreach(array('api_key'=>'injected','login_page'=>99,'unexpected'=>'x') as $key=>$value){$bad=$document;$bad['settings'][$key]=$value;$invalid[]=$bad;}
foreach(array('digits'=>9,'resend'=>'60','color_accent'=>'url(javascript:bad)','form_font'=>'bad','appearance_theme'=>'unknown','parameter'=>'<script>','signup_name'=>'bad','mobile_password'=>'bad','mobile_login'=>2,'generated_email_pattern'=>'{unknown}@example.test') as $key=>$value){$bad=$document;$bad['settings'][$key]=$value;$invalid[]=$bad;}
foreach($invalid as $bad){$rejected=false;try{$class::validate($bad);}catch(InvalidArgumentException $e){$rejected=true;}must($rejected,'Unsafe import accepted');}
$before=$options;$class::validate($document);must($before===$options,'Validation mutated settings');
$class::activate();must(get_option($class::SLUG.'_setup')==='pending','Fresh activation not pending');
update_option($class::SLUG.'_setup','skipped');$class::activate();must(get_option($class::SLUG.'_setup')==='skipped','Reactivation reset skipped wizard');
unset($options[$class::SLUG.'_setup']);$options[$class::OPTION]=$config;$class::activate();must(get_option($class::SLUG.'_setup')==='existing','Existing configuration was forced into setup');
unset($options[$class::SLUG.'_setup']);$class::activate(true);must(!isset($options[$class::SLUG.'_setup']),'Network activation scheduled per-site redirect');
$clean=Teno_Login_Appearance::clean(array('color_accent'=>'red;display:none','form_radius'=>500,'form_width'=>100,'logo_id'=>100,'form_font'=>'bad'));must($clean['color_accent']==='#315ae8' && $clean['form_radius']===28 && $clean['form_width']===320 && $clean['logo_id']===0 && $clean['form_font']==='vazirmatn','Appearance sanitization failed');
echo "Settings export privacy, import schemas, pure validation, first activation, skip persistence and existing setup preservation passed.\n";

$handler=new $class(new stdClass(),function(){});
try{$handler->handle();throw new LogicException('Unauthorized tools request accepted');}catch(RuntimeException $e){must($e->getMessage()==='permission','Capability not checked first');}
$allowed=true;
try{$handler->handle();throw new LogicException('Missing nonce accepted');}catch(RuntimeException $e){must($e->getMessage()==='nonce','Nonce not checked before mutation/export');}
echo "Settings tools require capability and nonce before processing.\n";

foreach(array('teno-light','teno-dark') as $theme) {
    $preset=Teno_Login_Appearance::presets()[$theme];
    $settings=array_merge($config,array('appearance_theme'=>$theme));
    foreach(array('accent','ink','muted','surface','border') as $key)$settings['color_'.$key]=$preset[$key];
    $doc=array('schema'=>1,'plugin'=>$class::PAGE,'settings'=>$class::portable($settings));
    must($class::validate($doc)['appearance_theme']===$theme,'Theme export/import rejected');
    $options[Tenoweb_Mobile_Login::OPTION]=$settings;
    must(strpos(Teno_Login_Appearance::style(),'--tenoweb-login-scheme:'.($theme==='teno-dark'?'dark':'light'))!==false,'Theme color scheme not applied');
}
echo "Light/dark preset import and frontend color scheme passed.\n";
