<?php
require __DIR__.'/api-key.php';
define('TENOWEB_SMS_API_KEY','server-secret');
$options['tenoweb_sms_api_key']='database-key';
foreach(array(array(),array('api_key'=>'browser-key'),array('clear_api_key'=>1)) as $input) {
    $plugin->sanitize($input);
    if($options['tenoweb_sms_api_key']!=='database-key' || Tenoweb_Mobile_Login::api_key()!=='server-secret') throw new RuntimeException('Managed key changed or copied');
}
echo "Server-managed API key stays out of settings writes.\n";
