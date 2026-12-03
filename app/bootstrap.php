<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Tehran');

$GLOBALS['CONFIG'] = array_replace(
    require ROOT . '/config.sample.php',
    is_file(ROOT . '/config.php') ? require ROOT . '/config.php' : []
);

require __DIR__ . '/helpers.php';

ini_set('display_errors', cfg('debug') ? '1' : '0');
error_reporting(E_ALL);

require __DIR__ . '/db.php';
require __DIR__ . '/store.php';
require __DIR__ . '/payment.php';
require __DIR__ . '/views/_ui.php';

session_name('kn');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => is_https(),
]);
session_start();
