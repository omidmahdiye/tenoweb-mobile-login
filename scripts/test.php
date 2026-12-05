<?php
// Run each isolated test in a separate process, failing on the first failure.
$tests=array('admin-key-view.php','flow-settings.php','email-auth.php','settings-tools.php','password-policy.php','form-template.php','admin-managed-key.php','admin-connection.php','updater.php','uninstall.php','admin-render.php','normalize.php','api-key.php','cleanup.php','credit.php','logging.php','otp.php','login.php standalone','login.php new','login.php checkout','login.php external-context','login.php profile','login.php missing-proof','login.php expired-proof','login.php mobile-disabled','login.php signup-disabled','login.php required-password','login.php nameless','login.php generated','login.php existing','login.php warning','login.php error','login.php wrong','login.php expired','login.php unverified','login.php duplicate','login.php privileged');
foreach($tests as $test) {
    $args=explode(' ',$test);
    $command=escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/tests/'.array_shift($args));
    foreach($args as $arg) $command.=' '.escapeshellarg($arg);
    passthru($command,$status);
    if($status!==0) exit($status);
}
foreach(glob(dirname(__DIR__).'/tests/*.mjs') as $test) {
    passthru('node '.escapeshellarg($test),$status);
    if($status!==0) exit($status);
}
echo "All regression suites passed.\n";
