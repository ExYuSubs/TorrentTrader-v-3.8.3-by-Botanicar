<?php
#================================#
#       TorrentTrader 3.00       #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#

if (!isset($GLOBALS["DBconnector"])) {
    require_once("backend/functions.php");
    dbconn();
    loggedinonly();
}

require_once("backend/bbcode.php");

// MariaDB version
$res = SQL_Query_exec("SELECT VERSION() AS mysqli_version");
$row = mysqli_fetch_assoc($res);
$mysqlver = $row['mysqli_version'] ?? '?';

// Operating system
if (is_readable('/etc/os-release')) {
    $data = parse_ini_file('/etc/os-release');
    $os = isset($data['PRETTY_NAME']) ? $data['PRETTY_NAME'] : php_uname();
} else {
    $os = php_uname();
}

// Web server name and version (e.g. "Apache/2.4.71 (Unix)")
if (!function_exists('apache_version')) {
    function apache_version()
    {
        if (!empty($_SERVER["SERVER_SOFTWARE"])) {
            $ver = explode(" ", $_SERVER["SERVER_SOFTWARE"], 3);
            return isset($ver[1]) ? ($ver[0] . " " . $ver[1]) : $_SERVER["SERVER_SOFTWARE"];
        }
        return "Unknown";
    }
}

// How PHP runs
$php_mode = match (php_sapi_name()) {
    'fpm-fcgi'       => 'PHP-FPM',
    'apache2handler' => 'Apache Module',
    'cgi-fcgi'       => 'CGI/FastCGI',
    'cli'            => 'CLI',
    default          => strtoupper(php_sapi_name()),
};

$h = static function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };

echo "<div class='tt-notice is-danger'><i class='fa-solid fa-person-digging'></i><div class='tt-notice-body'><b>"
    . tt_t("SITE_NOT_FINISHED", "This site is just fundament of TT V3.8.3 for PHP 8+ and it's not finished yet.")
    . "</b></div></div>";

echo "<div class='tt-card'><dl class='tt-kv'>";
echo "<div><dt><i class='fa-brands fa-linux'></i><span class='tt-warning'>" . tt_t("OPERATING_SYSTEM", "Operating System") . ":</span></dt><dd class='tt-success'>" . $h($os) . "</dd></div>";
echo "<div><dt><i class='fa-solid fa-server'></i><span class='tt-warning'>" . tt_t("WEB_SERVER", "Web Server") . ":</span></dt><dd class='tt-success'>" . $h(apache_version()) . "</dd></div>";
echo "<div><dt><i class='fa-brands fa-php'></i><span class='tt-warning'>PHP:</span></dt><dd class='tt-success'>" . $h(PHP_VERSION . " (" . $php_mode . ")") . "</dd></div>";
echo "<div><dt><i class='fa-solid fa-database'></i><span class='tt-warning'>MariaDB:</span></dt><dd class='tt-success'>" . $h($mysqlver) . "</dd></div>";
echo "</dl></div>";
?>
