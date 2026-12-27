<?php
declare(strict_types=1);
require __DIR__.'/../../../inc/lib/redirect.php';
$_SERVER['SCRIPT_NAME'] = '/farm/index.php';
header_register_callback('redirect_normalize_headers');
header('Location: /?myfarm', true, 303);
echo 'redirect';
