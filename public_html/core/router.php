<?php
/**
 * Page router (tracker_reorg.sh)
 * .htaccess sends here the requests for pages that are no longer in the root:
 *    /name.php?x=1  or  /name  ->  core/router.php?_r=name&x=1
 * The router loads modules/.../name.php with the site root as the working
 * directory, so the page works exactly as before (same URL, same $_GET/$_POST,
 * same PHP_SELF).
 */
if (!defined('ROOT_DIR')) define('ROOT_DIR', dirname(__DIR__));

$__rt_qs = isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '';
if (!preg_match('/^_r=([A-Za-z0-9_-]{1,64})(?:&|$)/', $__rt_qs, $__rt_m)) {
    http_response_code(404);
    exit('404 Not Found');
}
$__rt_name = $__rt_m[1];
$_SERVER['QUERY_STRING'] = (string) substr($__rt_qs, strlen($__rt_m[0]));
if (isset($_GET['_r']) && $_GET['_r'] === $__rt_name)         unset($_GET['_r']);
if (isset($_REQUEST['_r']) && $_REQUEST['_r'] === $__rt_name) unset($_REQUEST['_r']);

$__rt_map = require __DIR__ . '/routes.php';
if (isset($__rt_map[$__rt_name]) && is_file(ROOT_DIR . '/' . $__rt_map[$__rt_name])) {
    $__rt_file = ROOT_DIR . '/' . $__rt_map[$__rt_name];
} else {
    http_response_code(404);
    $__rt_name = '404';
    $__rt_file = isset($__rt_map['404']) ? ROOT_DIR . '/' . $__rt_map['404'] : ROOT_DIR . '/modules/info/404.php';
    if (!is_file($__rt_file)) exit('404 Not Found');
}

chdir(ROOT_DIR);
$__rt_pi = isset($_SERVER['PATH_INFO']) ? $_SERVER['PATH_INFO'] : '';
$_SERVER['SCRIPT_NAME']     = '/' . $__rt_name . '.php';
$_SERVER['PHP_SELF']        = $_SERVER['SCRIPT_NAME'] . $__rt_pi;
$_SERVER['SCRIPT_FILENAME'] = $__rt_file;


$__router_file = $__rt_file;
unset($__rt_qs, $__rt_m, $__rt_name, $__rt_map, $__rt_file, $__rt_pi);
require $__router_file;
