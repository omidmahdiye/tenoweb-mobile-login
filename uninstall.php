<?php
defined('WP_UNINSTALL_PLUGIN') || exit;
$cleanup=function() {
global $wpdb;
$names=$wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'tenoweb\\_otp\\_%' OR option_name LIKE 'tenoweb\\_rate\\_%' OR option_name LIKE 'tenoweb\\_ip\\_lock\\_%' OR option_name LIKE 'tenoweb\\_phone\\_lock\\_%' OR option_name LIKE 'tenoweb\\_password\\_lock\\_%'");
foreach($names as $name) delete_option($name);
$previews=$wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_teno\\_mobile\\_%' OR option_name LIKE '\\_transient\\_timeout\\_teno\\_mobile\\_%'");
foreach($previews as $name) delete_option($name);
delete_option('tenoweb_mobile_settings');
delete_option('teno_mobile_setup');
delete_option('tenoweb_mobile_logs');
delete_transient('tenoweb_sms_credit');
wp_clear_scheduled_hook('tenoweb_mobile_cleanup');

if(get_option('tenoweb_order_sms_settings',false)===false) delete_option('tenoweb_sms_api_key');
};
if(is_multisite()) {
    $offset=0;
    do {
        $ids=get_sites(array('fields'=>'ids','number'=>100,'offset'=>$offset));
        foreach($ids as $id) { switch_to_blog($id); try { $cleanup(); } finally { restore_current_blog(); } }
        $offset+=count($ids);
    } while(count($ids)===100);
} else { $cleanup(); }

delete_site_transient('tenoweb_mobile_release');
