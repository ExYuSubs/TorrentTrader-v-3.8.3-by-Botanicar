<?php

#================================#
#       TorrentTrader 3.8.3      #
#  http://torrenttrader.uk       #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by MicroMonkey, #
#       Coco, Botanicar          #
#================================#

#
#  backend/functions.php - all core functions of the site.
#
#  28.11.2026: dbconn() calls tt_install_guard() - the site is closed while install.php
#  is in the web folder (and goes to the installer before the installation).
#  28.11.2026: stdhead() calls tt_blocks_scope() (backend/extras.php) - the
#  side blocks are shown only on the pages chosen in Site settings.
#
#  Reorganised on 18.11.2026: the functions are grouped by topic and every
#  function has a short English description. The code of the functions is
#  unchanged - only the order in the file and the comments are new.
#
#  Font Awesome round 2 (18.11.2026): images in class_user(), format_comment()
#  (spoilers, censored words), torrenttable(), commenttable() and ratingpic()
#  are now Font Awesome icons; new section 11 with interface helpers.
#
#  Emoji round (18.11.2026): format_comment() shows smilies as emoji through
#  smilies_render() from backend/smilies.php (was: images/smilies/*.gif).
#
#  Security / multi-language round (25.11.2026):
#   - getip(): proxy headers (Cloudflare / X-Forwarded-For) are trusted only
#     when the request really comes from Cloudflare or from a local proxy
#     (before: anybody could fake an IP with one header and dodge IP bans)
#   - IP bans: correct IPv4 + IPv6 range check (IPv6 check was broken)
#   - class_user(): SQL injection + XSS fixed, one query per name per page
#   - torrenttable(): torrent name / category / TMDB data escaped (stored XSS)
#   - deletetorrent(): bug that overwrote $site_config["torrent_dir"] fixed,
#     works without the removed image1/image2 columns
#   - torrent_scrape_url(): only http/https/udp scrape URLs (SSRF, file://)
#   - tt_safe_redirect_url(): also blocks /\evil.com and other scheme tricks
#   - is_valid_id() strict, validemail() returns true/false, mksecret() uses
#     a cryptographic random generator
#   - NEW section 12: CSRF tokens (added automatically to every POST form),
#     safe HTML for logs, IP/CIDR helpers, safe remote URL check
#   - visible phrases go through tt_t() (English fallback, keys in languages/)
#
#  26.11.2026: torrent name cell without nowrap (long names wrap).
#  27.11.2026: torrenttable() shows the "x2" badge of double upload torrents
#              (tt_doubleup_badge() in backend/extras.php); dbconn() loads the
#              settings of Admin CP -> Site settings (tt_settings_apply()).
#
#  Contents:
#     0. Setup (error level, time zone, config / database / cache / language files)
#     1. DATABASE
#     2. USERS AND LOGIN
#     3. IP ADDRESSES
#     4. PAGE OUTPUT
#     5. TEXT FORMATTING
#     6. DATE AND TIME
#     7. TORRENTS
#     8. VALIDATION
#     9. SITE LOG AND CLEANUP
#    10. Class autoloader
#    11. USER INTERFACE HELPERS (account menu, avatars, health meter, icons)
#    12. SECURITY HELPERS (CSRF, trusted proxies, safe HTML, safe URLs)
#

/* =====================================================================
   0. SETUP
   Runs when this file is loaded. Order is important - do not move.
   ===================================================================== */

error_reporting(E_ERROR | E_WARNING);
ini_set('display_startup_errors', 1);
error_reporting(1);

// Prefer unescaped. Data will be escaped as needed.
if (ini_get("magic_quotes_gpc")) {
	$_POST = array_map_recursive("unesc", $_POST);
	$_GET = array_map_recursive("unesc", $_GET);
	$_REQUEST = array_map_recursive("unesc", $_REQUEST);
	$_COOKIE = array_map_recursive("unesc", $_COOKIE);
}

//==========|  TTMDB (IMDb/TMDB) data cache per torrent   |==========//

$TTIMDB_CACHE = array();   // used by tt_get_imdb_cache() (section TORRENTS)

if (function_exists("date_default_timezone_set"))
	date_default_timezone_set("Europe/London"); // Do NOT change this. All times are converted to user's chosen timezone.

$includes = [
    "mysql.php",
    "config.php",
    "tzs.php",
    "cache.php",
    "mail.php",
    "mysql.class.php",
    "languages.php"
];

foreach ($includes as $file) {
    require_once __DIR__ . "/" . $file;
}

// New systems (donations, announcements, freeleech, inactive users ...): backend/extras.php
if (is_file(__DIR__ . "/extras.php"))
    require_once __DIR__ . "/extras.php";

$GLOBALS['tstart'] = array_sum(explode(" ", microtime()));

/* =====================================================================
   1. DATABASE
   Connection, escaping and result helpers
   ===================================================================== */

/**
 * Connect to the database and load user details
 *
 * @param $autoclean
 *   (optional) boolean - Check whether or not to run cleanup (default: false)
 */
/**
 * Installer guard (28.11.2026). While install.php is in the web folder:
 *  - before the installation (no cache/install.lock): every page goes to install.php
 *  - after the installation: the whole site is closed until install.php is deleted
 * Nothing happens when install.php does not exist (a normal running site).
 */
function tt_install_guard() {
	$root = dirname(__DIR__);
	if (PHP_SAPI === 'cli' || !is_file($root . '/install.php'))
		return;
	if (!is_file($root . '/cache/install.lock')) {
		header('Location: install.php');
		exit;
	}
	http_response_code(503);
	header('Retry-After: 600');
	header('Content-Type: text/html; charset=utf-8');
	header('Cache-Control: no-store');
	echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
		. '<title>Closed for maintenance</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:radial-gradient(1200px 600px at 20% -10%,#1b3566 0%,transparent 60%),#0b1526;color:#e6edf7;font:14px/1.6 "Segoe UI",system-ui,sans-serif;padding:20px}'
		. '.c{max-width:620px;text-align:center;background:#121f38;border:1px solid #22365c;border-radius:18px;padding:34px 28px;box-shadow:0 20px 50px rgba(0,0,0,.35)}'
		. '.r{width:92px;height:92px;margin:0 auto 14px;border-radius:50%;display:grid;place-items:center;font-size:40px;color:#e0a800;background:rgba(224,168,0,.12);border:2px solid #e0a800}'
		. 'h1{margin:0 0 8px;font-size:22px}p{color:#93a4c3;margin:0 0 14px}code{font:12.5px ui-monospace,Consolas,monospace;padding:1px 6px;border-radius:6px;background:#0b1526;border:1px solid #22365c;color:#e6edf7}'
		. '.n{text-align:left;padding:12px 14px;border-radius:12px;border:1px solid #2a4170;border-left:4px solid #4c9be8;background:#16274a;color:#93a4c3;font-size:13px}</style></head><body><div class="c">'
		. '<div class="r">&#128274;</div><h1>The site is closed for maintenance</h1><p>The tracker is installed, but <code>install.php</code> is still in the web folder. For safety the site opens again as soon as the file is deleted.</p>'
		. '<div class="n">Owner: delete <code>install.php</code> from the web folder (public_html) by FTP or in the File manager of your hosting panel, then reload this page.</div></div></body></html>';
	exit;
}

function dbconn($autoclean = false) {
	global $mysql_host, $mysql_user, $mysql_pass, $mysql_db, $THEME, $LANGUAGE, $LANG, $site_config;
	$THEME = $LANGUAGE = null;

	tt_install_guard();

	if (!ob_get_level()) {
		if (extension_loaded('zlib') && !ini_get('zlib.output_compression'))
			ob_start('ob_gzhandler');
		else
			ob_start();
	}

	header("Content-Type: text/html;charset=$site_config[CHARSET]");

	function_exists("mysqli_connect") or die("MySQLi support not available.");

	//DBconnector is defined below for site database connections
	// The real connection error goes only to the PHP error log, never to the
	// visitor (it can contain the database host and user name).
	try {
		$GLOBALS["DBconnector"] = new mysqli($mysql_host, $mysql_user, $mysql_pass, $mysql_db);
	} catch (\Throwable $e) {
		error_log("dbconn(): " . $e->getMessage());
		die("Database connection failed.");
	}
	if ($GLOBALS["DBconnector"]->connect_error) {
		error_log("dbconn(): " . $GLOBALS["DBconnector"]->connect_error);
		die("Database connection failed.");
	}
	$GLOBALS["DBconnector"]->set_charset("utf8mb4");

	unset($mysql_pass); //security

	// settings changed in Admin CP -> Site settings override config.php (backend/extras.php, section 10)
	if (function_exists('tt_settings_apply'))
		tt_settings_apply();

	userlogin(); //Get user info

	//Get language and theme
	$CURUSER = $GLOBALS["CURUSER"] ?? [];

	$ss_a = mysqli_fetch_assoc(SQL_Query_exec("select uri from stylesheets where id=" . (int)( $CURUSER ? $CURUSER['stylesheet'] : $site_config['default_theme'] )));
	if (!$ss_a)   // theme of the user was deleted -> default theme
		$ss_a = mysqli_fetch_assoc(SQL_Query_exec("select uri from stylesheets where id=" . (int)$site_config['default_theme']));
	$THEME = basename((string)($ss_a["uri"] ?? 'default'));

	$lng_a = mysqli_fetch_assoc(SQL_Query_exec("select uri from languages where id=" . (int)( $CURUSER ? $CURUSER['language'] : $site_config['default_language'] )));
	if (!$lng_a)
		$lng_a = mysqli_fetch_assoc(SQL_Query_exec("select uri from languages where id=" . (int)$site_config['default_language']));
	$LANGUAGE = basename((string)($lng_a["uri"] ?? 'english.php'));

	require_once("languages/$LANGUAGE");

	// CSRF: a hidden csrf_token is added automatically to every POST form of
	// this site (see tt_csrf_ob_filter() in section 12). Pages that change
	// data check it with tt_csrf_require().
	if (!empty($GLOBALS["CURUSER"]))
		ob_start('tt_csrf_ob_filter');

	if ($autoclean)
		autoclean();
}

/** Returns one value (row/column) from a mysqli result, like the old mysql_result(). */
// mysql_result replacement for php 7+. Change all mysql_result to mysqli_result in all TT files. mysql_result deprercated/removed, so emulate it.
function mysqli_result($res,$row=0,$col=0){
    $numrows = mysqli_num_rows($res);
    if ($numrows && $row <= ($numrows-1) && $row >=0){
        mysqli_data_seek($res,$row);
        $resrow = (is_numeric($col)) ? mysqli_fetch_row($res) : mysqli_fetch_assoc($res);
        if (isset($resrow[$col])){
            return $resrow[$col];
        }
    }
    return false;
}

/** Escapes a value for SQL and wraps it in quotes (numbers are returned as they are). */
// MySQL escaping
function sqlesc($x) {
   if (!is_numeric($x)) {
       $x = "'".mysqli_real_escape_string($GLOBALS["DBconnector"],$x)."'";
   }
   return $x;
}

/** Kept for compatibility (magic quotes no longer exist) - returns the value unchanged. */
function unesc($x) {
    return $x;
}

/** Counts rows in a table, with an optional WHERE/other SQL suffix. */
function get_row_count($table, $suffix = "") {
    $res = SQL_Query_exec("SELECT COUNT(*) FROM $table $suffix");
    $row = mysqli_fetch_row($res);
    return $row[0];
}

/** Applies a callback to every value of a (nested) array. */
function array_map_recursive ($callback, $array) {
	$ret = array();

	if (!is_array($array))
		return $callback($array);

	foreach ($array as $key => $val) {
		$ret[$key] = array_map_recursive($callback, $val);
	}
	return $ret;
}

/* =====================================================================
   2. USERS AND LOGIN
   Login, cookies, passwords, classes, guests
   ===================================================================== */

/** Checks the login cookie and loads the current user into $CURUSER (IP bans, last access). */
function userlogin() {
	$ip = getip();
	// If there's no IP a script is being ran from CLI. Any checks here will fail, skip all.
	if ($ip == "") return;

	GLOBAL $CURUSER;
	unset($GLOBALS["CURUSER"]);

	//Check IP bans (IPv4 and IPv6). The addresses are compared in binary form
	// (inet_pton), so first <= ip <= last works for both families without
	// GMP/BCMath. The old IPv6 check was wrong (it compared in one direction only).
	$res = SQL_Query_exec("SELECT first, last, comment FROM bans");
	while ($row = mysqli_fetch_assoc($res)) {
		if (tt_ip_in_range($ip, $row["first"], $row["last"])) {
			header("HTTP/1.0 403 Forbidden");
			echo "<html><head><title>" . tt_h(tt_t("BANNED_FORBIDDEN", "Forbidden")) . "</title></head><body><h1>" . tt_h(tt_t("BANNED_FORBIDDEN", "Forbidden")) . "</h1>" .
				tt_h(tt_t("BANNED_UNAUTHORIZED_IP", "Unauthorized IP address.")) . "<br />" .
				tt_h(tt_t("BANNED_REASON", "Reason for banning:")) . " " . tt_h($row["comment"]) . "</body></html>";
			die;
		}
	}

	//Check The Cookie and get CURUSER details
	if (
    !isset($_COOKIE["pass"], $_COOKIE["uid"]) ||
    !is_string($_COOKIE["pass"]) ||
    strlen($_COOKIE["pass"]) !== 40 ||
    !ctype_xdigit($_COOKIE["pass"]) ||
    !is_numeric($_COOKIE["uid"])
) {
    logoutcookie();
    return;
}

	//Get User Details And Permissions
	$uid = (int)$_COOKIE["uid"];
	$res = SQL_Query_exec("SELECT * FROM users INNER JOIN groups ON users.class=groups.group_id WHERE id=$uid AND users.enabled='yes' AND users.status = 'confirmed'");
	$row = mysqli_fetch_assoc($res);

	// hash_equals(): constant-time compare (no timing attack on the cookie)
	if (!$row || !hash_equals(sha1($row["id"].$row["secret"].$row["password"].$ip.$row["secret"]), strtolower($_COOKIE["pass"]))) {
		logoutcookie();
		return;
	}

	$where = where ($_SERVER["SCRIPT_FILENAME"], $row["id"], 0);
	SQL_Query_exec("UPDATE users SET last_access='" . get_date_time() . "', ip=".sqlesc($ip).", page=".sqlesc($where)." WHERE id=" . $row["id"]);


	$GLOBALS["CURUSER"] = $row;
	unset($row);
}

/** Sets the login cookie (30 days by default) and optionally updates the last login in the database. */
function logincookie($id, $password, $secret, $updatedb = true, $expires = null) {
if ($expires === null) {
$expires = time() + (30 * 24 * 60 * 60); // 30 days
}
$hash = sha1($id . $secret . $password . getip() . $secret);
setcookie("pass", $hash, [
'expires' => $expires,
'path' => '/',
'secure' => true,
'httponly' => true,
'samesite' => 'Lax'
]);
setcookie("uid", $id, [
'expires' => $expires,
'path' => '/',
'secure' => true,
'httponly' => true,
'samesite' => 'Lax'
]);
if ($updatedb) {
$stmt = $GLOBALS["DBconnector"]->prepare("UPDATE users SET last_login = ? WHERE id = ?");
$now = get_date_time();   // bind_param() needs variables (references), not function results
$id = (int)$id;
$stmt->bind_param("si", $now, $id);
$stmt->execute();
$stmt->close();
}
}

/** Deletes the login cookie. */
function logoutcookie() {
setcookie("pass", "", [
'expires' => time() - 3600,
'path' => '/',
'secure' => true,
'httponly' => true,
'samesite' => 'Lax'
]);
setcookie("uid", "", [
'expires' => time() - 3600,
'path' => '/',
'secure' => true,
'httponly' => true,
'samesite' => 'Lax'
]);
}

/** Sends guests to the login page and stops the script. */
function loggedinonly() {
	global $CURUSER;
	if (!$CURUSER) {
		header("Refresh: 0; url=account-login.php?returnto=" . urlencode($_SERVER["REQUEST_URI"]));
		exit();
	}
}

/** Generates a random secret string (default 20 characters). */
function mksecret($len = 20) {
	$chars = array_merge(range(0, 9), range("A", "Z"), range("a", "z"));
	shuffle($chars);
	$x = count($chars) - 1;
	$str = "";
	// random_int() is cryptographically secure (mt_rand() is predictable,
	// and the secret is part of the login cookie hash)
	for ($i = 1; $i <= $len; $i++)
		$str .= $chars[random_int(0, $x)];
	return $str;
}

/** Hashes a password with the method from config.php (passhash_method). */
function passhash($text) {
   GLOBAL $site_config;

   switch (strtolower($site_config["passhash_method"])) {
       case "argon2id":
           // Argon2id password hashing
           return password_hash($text, PASSWORD_ARGON2ID);
       case "sha1":
           return sha1($text);
       case "md5":
           return md5($text);
       case "hmac":
           $ret = hash_hmac($site_config["passhash_algorithm"], $text, $site_config["passhash_salt"]);
           return $ret ? $ret : die("Config Error: Unknown algorithm '".$site_config["passhash_algorithm"]."'");
       default:
           die("Unrecognised passhash_method. Check your config.");
   }
}

/** Hashes a password with Argon2id. */
function tt_hash_password(string $plain): string {
   $options = [
       'memory_cost' => 1<<16, // 64 MB
       'time_cost'   => 4,
       'threads'     => 2,
   ];
   return password_hash($plain, PASSWORD_ARGON2ID, $options);
}

/** Checks a password against an Argon2id or old SHA1 hash. */
function tt_verify_password(string $plain, string $hash): bool {
   if (substr($hash, 0, 9) === '$argon2id') {
       return password_verify($plain, $hash);
   } elseif (strlen($hash) === 40 && preg_match('/^[0-9a-f]{40}$/i', $hash)) {
       // legacy SHA1
       return hash_equals($hash, sha1($plain));
   } else {
       // fallback for any other hash
       return password_verify($plain, $hash);
   }
}

/** Returns the username coloured by class, with donor/warned/disabled marks. */
// start class colors function
function class_user($name) {
	global $site_config;
	// One query per user name per page (the same name is often shown many times).
	// The name is escaped for SQL (was an SQL injection) and for HTML (XSS).
	static $cache = array();
	$name = (string)$name;
	if ($name === '')
		return '';
	if (!array_key_exists($name, $cache)) {
		$res = SQL_Query_exec("SELECT class, donated, warned, enabled FROM `users` WHERE username = " . tt_sqlq($name) . " LIMIT 1");
		$cache[$name] = $res ? mysqli_fetch_row($res) : null;
	}
	if ($classy = $cache[$name]) {
		// Determine color based on class
		switch ($classy[0]) {
			case 8: // Site Owner
				$col = $site_config["siteowner_color"] ?? '';
				break;
			case 7: // Administrator
				$col = $site_config["administrator_color"] ?? '';
				break;
			case 6: // Super Moderator
				$col = $site_config["super_moderator_color"] ?? '';
				break;
			case 5: // Moderator
				$col = $site_config["moderator_color"] ?? '';
				break;
			case 4: // Uploader
				$col = $site_config["uploader_color"] ?? '';
				break;
			case 3: // VIP
				$col = $site_config["vip_color"] ?? '';
				break;
			case 2: // Power User
				$col = $site_config["power_user_color"] ?? '';
				break;
			case 1: // User
				$col = $site_config["user_color"] ?? '';
				break;
			default:
				$col = ''; // Default if no match
		}

		// Prepare icons based on conditions
		// Font Awesome marks (the old star.png / warned.png / disabled.png images)
		$star = ($classy[1] > 0) ? "<i class='fa-solid fa-star tt-user-mark is-donor' title='" . tt_h(T_("DONATED")) . "'></i>" : '';
		$warn = ($classy[2] == "yes") ? "<i class='fa-solid fa-triangle-exclamation tt-user-mark is-warned' title='" . tt_h(T_("WARNED")) . "'></i>" : '';
		$disabled = ($classy[3] == "no") ? "<i class='fa-solid fa-ban tt-user-mark is-disabled' title='" . tt_h(T_("DISABLED")) . "'></i>" : '';

		// Return the formatted HTML (colour of the user class)
		return "<span style='color:" . tt_h($col) . "'>" . tt_h($name) . "{$star}{$warn}{$disabled}</span>";
	} else {
		return ''; // Return an empty string if the user is not found
	}
	}

/** Returns the class of the current user. */
function get_user_class(){
	return $GLOBALS["CURUSER"]["class"];
}

/** Returns the name of a user class (group level). */
function get_user_class_name($i){
	GLOBAL $CURUSER;
	if ($i == $CURUSER["class"])
		return $CURUSER["level"];

	$res=SQL_Query_exec("SELECT level FROM groups WHERE group_id=".(int)$i);
	$row=mysqli_fetch_row($res);
	return $row ? $row[0] : '';
}

/** Returns all user classes (groups table). */
function classlist() {
    $ret = array();
    $res = SQL_Query_exec("SELECT * FROM groups ORDER BY group_id ASC");
    while ($row = mysqli_fetch_assoc($res))
        $ret[] = $row;
    return $ret;
}

/** Returns a colour for a ratio value (red = low, green = high). */
function get_ratio_color($ratio) {
	if ($ratio < 0.1) return "#ff0000";
	if ($ratio < 0.2) return "#ee0000";
	if ($ratio < 0.3) return "#dd0000";
	if ($ratio < 0.4) return "#cc0000";
	if ($ratio < 0.5) return "#bb0000";
	if ($ratio < 0.6) return "#aa0000";
	if ($ratio < 0.7) return "#990000";
	if ($ratio < 0.8) return "#880000";
	if ($ratio < 0.9) return "#770000";
	if ($ratio < 1) return "#660000";
	return "#000000";
}

/** Stores where the user currently is on the site (page name). */
// WHO IS WHERE FUNCTION
function where ($where, $userid, $update=1){
        if (!is_valid_id($userid))
                die;

        if(empty($where))
                $where = "Unknown Location...";

        if ($update)
                SQL_Query_exec("UPDATE users SET last_access='" . get_date_time() . "', page=".sqlesc($where)." WHERE id=" . $userid);

        if (!$update){
                return $where;
                }else{
                return;
                }
}

/** Records a guest (IP and time) for the online guests counter. */
function guestadd() {
    $ip = tt_sqlq(getip());
    $time = (int)gmtime();
    SQL_Query_exec("INSERT INTO `guests` (`ip`, `time`) VALUES ($ip, '$time') ON DUPLICATE KEY UPDATE `time` = '$time'");
}

/** Removes old guests and returns the number of guests online. */
function getguests() {
    $past = (gmtime() - 2400);
    SQL_Query_exec("DELETE FROM `guests` WHERE `time` < $past");
    return get_row_count("guests");
}

/** Deletes a user account and all of its data. */
function deleteaccount($userid)
{
	$userid = (int)$userid;
	if ($userid <= 0)
		return;
	SQL_Query_exec("DELETE FROM users WHERE id = $userid");
	SQL_Query_exec("DELETE FROM warnings WHERE userid = $userid");
	SQL_Query_exec("DELETE FROM ratings WHERE user = $userid");
	SQL_Query_exec("DELETE FROM peers WHERE userid = $userid");
	SQL_Query_exec("DELETE FROM completed WHERE userid = $userid");
	SQL_Query_exec("DELETE FROM reports WHERE addedby = $userid");
	SQL_Query_exec("DELETE FROM reports WHERE votedfor = $userid AND type = 'user'");
	SQL_Query_exec("DELETE FROM forum_readposts WHERE userid = $userid");
	SQL_Query_exec("DELETE FROM pollanswers WHERE userid = $userid");
	SQL_Query_exec("DELETE FROM bookmarks WHERE userid = $userid");
}

/* =====================================================================
   3. IP ADDRESSES
   IPv4 and IPv6
   ===================================================================== */

/**
 * Returns the visitor IP.
 * Proxy headers are used ONLY when they come from a trusted proxy:
 *  - local proxies (127.0.0.0/8, ::1, private networks, and the extra
 *    networks in $site_config['TRUSTED_PROXIES']) - e.g. nginx in front of Apache
 *  - Cloudflare ($site_config['USE_CLOUDFLARE'], default true): the
 *    CF-Connecting-IP header is used only when the request really comes
 *    from a Cloudflare address.
 * Before, anybody could send "X-Forwarded-For: 1.2.3.4" and get any IP
 * (IP bans, logs, duplicate IP checks and the two-IP announce rule were useless).
 */
function getip() {
	global $site_config;
	static $cached = null;
	if ($cached !== null)
		return $cached;

	$remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
	if ($remote === '')
		return $cached = '';   // CLI

	// Chain of hops: X-Forwarded-For entries + the direct peer, read from right to left
	$chain = array();
	if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
		foreach (explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']) as $hop) {
			$hop = trim($hop);
			if (filter_var($hop, FILTER_VALIDATE_IP))
				$chain[] = $hop;
		}
	}
	$chain[] = $remote;

	// Skip our own (local / configured) proxies from the right
	$peer = $remote;
	for ($i = count($chain) - 1; $i >= 0; $i--) {
		$peer = $chain[$i];
		if (!tt_ip_is_local_proxy($peer))
			break;
	}

	// The peer is Cloudflare -> the real visitor is in CF-Connecting-IP
	if (($site_config['USE_CLOUDFLARE'] ?? true) && tt_ip_is_cloudflare($peer)) {
		$cf = trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
		if ($cf !== '' && filter_var($cf, FILTER_VALIDATE_IP))
			return $cached = $cf;
	}

	return $cached = $peer;
}

/** Checks that an IP address is valid and public (no private/reserved ranges). */
function validip($ip) {
    if (extension_loaded("filter")) {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    if (preg_match('![:a-f0-9]!i', $ip))
        return true; // IPv6 basic check

    if (!empty($ip) && $ip == long2ip(ip2long($ip))) {
        $reserved_ips = array (
            array('0.0.0.0','2.255.255.255'),
            array('10.0.0.0','10.255.255.255'),
            array('127.0.0.0','127.255.255.255'),
            array('169.254.0.0','169.254.255.255'),
            array('172.16.0.0','172.31.255.255'),
            array('192.0.2.0','192.0.2.255'),
            array('192.168.0.0','192.168.255.255'),
            array('255.255.255.0','255.255.255.255')
        );

        foreach ($reserved_ips as $r) {
            $min = ip2long($r[0]);
            $max = ip2long($r[1]);
            if ((ip2long($ip) >= $min) && (ip2long($ip) <= $max)) return false;
        }
        return true;
    }
    return false;
}

/** Returns true if the address is IPv6. */
function is_ipv6 ($s) {
	return is_int(strpos($s, ":"));
}

/** Converts an IPv6 address to a number (string). */
// Fixed: the old version reset the result inside the loop (only the last byte
// was used) and needed GMP. Now GMP is used when available, otherwise BCMath.
function ip2long6($ipv6) {
	$ip_n = @inet_pton((string)$ipv6);
	if ($ip_n === false || strlen($ip_n) !== 16)
		return '0';
	$hex = bin2hex($ip_n);
	if (function_exists('gmp_init'))
		return gmp_strval(gmp_init($hex, 16), 10);
	if (function_exists('bcadd')) {
		$dec = '0';
		for ($i = 0; $i < 32; $i++)
			$dec = bcadd(bcmul($dec, '16'), (string)hexdec($hex[$i]));
		return $dec;
	}
	return '0';
}

/** Converts a number (string) back to an IPv6 address. */
// Fixed the same way as ip2long6() (the result was reset inside the loop).
function long2ip6($ipv6long) {
	$ipv6long = (string)$ipv6long;
	if (function_exists('gmp_init')) {
		$hex = gmp_strval(gmp_init($ipv6long, 10), 16);
	} elseif (function_exists('bcmod')) {
		$hex = '';
		while (bccomp($ipv6long, '0') > 0) {
			$hex = dechex((int)bcmod($ipv6long, '16')) . $hex;
			$ipv6long = bcdiv($ipv6long, '16', 0);
		}
	} else {
		return '::';
	}
	$hex = str_pad($hex, 32, '0', STR_PAD_LEFT);
	$ip = @inet_ntop(hex2bin($hex));
	return $ip === false ? '::' : $ip;
}

/* =====================================================================
   4. PAGE OUTPUT
   Header, footer, blocks, messages, pager, redirects, translations
   ===================================================================== */

/** Prints the page header of the theme (also the "site offline" check). */
function stdhead($title = "") {
	global $site_config, $CURUSER, $THEME, $LANGUAGE;  //Define globals

	//site online check
	if (!$site_config["SITE_ONLINE"]){
		if ($CURUSER["control_panel"] != "yes") {
			echo '<br /><br /><br /><center>'. stripslashes($site_config["OFFLINEMSG"]) .'</center><br /><br />';
			die;
		}else{
			echo '<div class="tt-notice is-danger"><i class="fa-solid fa-power-off"></i><div class="tt-notice-body"><b>' . tt_t("SITE_OFFLINE_STAFF", "SITE OFFLINE, STAFF ONLY VIEWING! DO NOT LOGOUT") . '</b><br />' . tt_t("SITE_OFFLINE_STAFF_HELP", "If you logout please edit backend/config.php and set SITE_ONLINE to true") . '</div></div>';
		}
	}
	//end check

    if (!$CURUSER)
		guestadd();

    if ($title == "")
        $title = $site_config['SITENAME'];
    else
        $title = $site_config['SITENAME']. " : ". htmlspecialchars($title);

	// side blocks only on the pages chosen in Site settings (default: only index.php)
	if (function_exists('tt_blocks_scope'))
		tt_blocks_scope();

	require_once("themes/" . $THEME . "/block.php");
	require_once("themes/" . $THEME . "/header.php");
}

/** Prints the page footer of the theme and closes the database connection. */
function stdfoot() {
	global $site_config, $CURUSER, $THEME, $LANGUAGE;
	require_once("themes/" . $THEME . "/footer.php");
	mysqli_close($GLOBALS["DBconnector"]);
}

/** Prints the enabled left-side blocks. */
function leftblocks() {
    global $site_config, $CURUSER, $THEME, $LANGUAGE, $TTCache, $blockfilename;  //Define globals

    if (($blocks=$TTCache->get("blocks_left", 900)) === false) {
        $res = SQL_Query_exec("SELECT * FROM blocks WHERE position='left' AND enabled=1 ORDER BY sort");
        $blocks = array();
        while ($result = mysqli_fetch_assoc($res)) {
                $blocks[] = $result["name"];
        }
        $TTCache->Set("blocks_left", $blocks, 900);
    }

    foreach ($blocks as $blockfilename){
        //==| block is registered in the database but its file is missing -> skip it (no Warning in the log)
        $blockfile = "blocks/" . basename((string) $blockfilename) . "_block.php";
        if (is_file($blockfile))
            include($blockfile);
    }
}

/** Prints the enabled middle blocks. */
function middleblocks() {
    global $site_config, $CURUSER, $THEME, $LANGUAGE, $TTCache;  //Define globals

    if (($blocks=$TTCache->get("blocks_middle", 900)) === false) {
        $res = SQL_Query_exec("SELECT * FROM blocks WHERE position='middle' AND enabled=1 ORDER BY sort");
        $blocks = array();
        while ($result = mysqli_fetch_assoc($res)) {
                $blocks[] = $result["name"];
        }
        $TTCache->Set("blocks_middle", $blocks, 900);
    }

    foreach ($blocks as $blockfilename){
        //==| block is registered in the database but its file is missing -> skip it (no Warning in the log)
        $blockfile = "blocks/" . basename((string) $blockfilename) . "_block.php";
        if (is_file($blockfile))
            include($blockfile);
    }
}

/** Prints the enabled right-side blocks. */
function rightblocks() {
    global $site_config, $CURUSER, $THEME, $LANGUAGE, $TTCache, $blockfilename;  //Define globals

    if (($blocks=$TTCache->get("blocks_right", 900)) === false) {
        $res = SQL_Query_exec("SELECT * FROM blocks WHERE position='right' AND enabled=1 ORDER BY sort");
        $blocks = array();
        while ($result = mysqli_fetch_assoc($res)) {
                $blocks[] = $result["name"];
        }
        $TTCache->Set("blocks_right", $blocks, 900);
    }

    foreach ($blocks as $blockfilename){
        //==| block is registered in the database but its file is missing -> skip it (no Warning in the log)
        $blockfile = "blocks/" . basename((string) $blockfilename) . "_block.php";
        if (is_file($blockfile))
            include($blockfile);
    }
}

/** Shows an error/info message in a frame; with $wrapper it is a whole page and the script stops. */
function show_error_msg($title, $message, $wrapper = "1") {
	if ($wrapper) {
        ob_start();
        ob_clean();
		stdhead($title);
	}
	begin_frame("<span class='error'>". htmlspecialchars($title) ."</span>");
	print("<div class='tt-notice is-danger'><i class='fa-solid fa-circle-exclamation'></i><div class='tt-notice-body'><b>" . $message . "</b></div></div>\n");
	end_frame();

	if ($wrapper){
		stdfoot();
		die();
	}
}

/** Builds page links and the SQL LIMIT for lists: returns [top, bottom, limit]. */
function pager($rpp, $count, $href, $opts = array()) {
    $pages = ceil($count / $rpp);

	if (isset($opts["lastpagedefault"]) && $opts["lastpagedefault"]) {
		$pagedefault = floor(($count - 1) / $rpp);
		if ($pagedefault < 0) {
			$pagedefault = 0;
		}
	} else {
		$pagedefault = 0;
	}


    if (isset($_GET["page"])) {
        $page = (int) $_GET["page"];
        if ($page < 0)
            $page = $pagedefault;
    }
    else
        $page = $pagedefault;

    $pager = "";

    $mp = $pages - 1;
    $as = "<b>&lt;&lt;&nbsp;".T_("PREVIOUS")."</b>";
    if ($page >= 1) {
        $pager .= "<a href=\"{$href}page=" . ($page - 1) . "\">";
        $pager .= $as;
        $pager .= "</a>";
    }
    else
        $pager .= $as;
    $pager .= "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
    $as = "<b>".T_("NEXT")."&nbsp;&gt;&gt;</b>";
    if ($page < $mp && $mp >= 0) {
        $pager .= "<a href=\"{$href}page=" . ($page + 1) . "\">";
        $pager .= $as;
        $pager .= "</a>";
    }
    else
        $pager .= $as;

    if ($count) {
        $pagerarr = array();
        $dotted = 0;
        $dotspace = 3;
        $dotend = $pages - $dotspace;
        $curdotend = $page - $dotspace;
        $curdotstart = $page + $dotspace;
        for ($i = 0; $i < $pages; $i++) {
            if (($i >= $dotspace && $i <= $curdotend) || ($i >= $curdotstart && $i < $dotend)) {
                if (!$dotted)
                    $pagerarr[] = "...";
                $dotted = 1;
                continue;
            }
            $dotted = 0;
            $start = $i * $rpp + 1;
            $end = $start + $rpp - 1;
            if ($end > $count)
                $end = $count;
            $text = "$start&nbsp;-&nbsp;$end";
            if ($i != $page)
                $pagerarr[] = "<a href=\"{$href}page=$i\"><b>$text</b></a>";
            else
                $pagerarr[] = "<b>$text</b>";
        }
        $pagerstr = join(" | ", $pagerarr);
        $pagertop = "<p align=\"center\">$pager<br />$pagerstr</p>\n";
        $pagerbottom = "<p align=\"center\">$pagerstr<br />$pager</p>\n";
    }
    else {
        $pagertop = "<p align=\"center\">$pager</p>\n";
        $pagerbottom = $pagertop;
    }

    $start = $page * $rpp;

    return array($pagertop, $pagerbottom, "LIMIT $start,$rpp");
}

/* =====================================================================
   TRANSLATIONS WITH AN ENGLISH FALLBACK
   tt_t('KEY', 'English text') returns the translation from the language
   file; if the key does not exist there (yet), it returns the English
   text. Nothing breaks in languages where the phrase was not added.
   ===================================================================== */
function tt_t($key, $fallback = '') {
	if (function_exists('T_')) {
		$val = T_($key);
		if ($val !== '' && $val !== null && $val !== $key && $val !== '{' . $key . '}')
			return $val;
	}
	return $fallback !== '' ? $fallback : $key;
}

/* =====================================================================
   SAFE REDIRECT ADDRESS
   - 'back'  -> previous page (returnto / referer), only from this site
   - relative address (e.g. admincp.php?action=x) -> stays as it is
   - absolute address -> only if it is on the same host, otherwise index.php
   ===================================================================== */
function tt_safe_redirect_url($url) {
	global $site_config;

	// Allowed hosts are worked out automatically (see tt_allowed_hosts()).
	$allowed = tt_allowed_hosts();

	if ($url === 'back' || $url === '' || $url === null) {
		$url = '';
		if (!empty($_REQUEST['returnto']))      $url = (string) $_REQUEST['returnto'];
		elseif (!empty($_SERVER['HTTP_REFERER'])) $url = (string) $_SERVER['HTTP_REFERER'];
		if ($url === '') return 'index.php';
	}

	$url = trim(str_replace(array("\r", "\n", "\0"), '', (string) $url));
	$url = html_entity_decode($url, ENT_QUOTES, 'UTF-8');

	// Browsers read "\" like "/" : /\evil.com == //evil.com
	$check = str_replace('\\', '/', $url);

	// javascript:, data: and similar - never
	if (preg_match('~^\s*(javascript|data|vbscript):~i', $check)) return 'index.php';

	// //other-site.com or http(s)://...
	if (preg_match('~^\s*(https?:)?//~i', $check)) {
		$target = strtolower((string) parse_url((strpos(ltrim($check), '//') === 0 ? 'http:' : '') . ltrim($check), PHP_URL_HOST));
		if ($target === '' || !in_array($target, $allowed, true)) return 'index.php';
		return $url;
	}
	// any other scheme ("https:evil.com", "ftp:...") - never
	if (preg_match('~^\s*[a-z][a-z0-9+.\-]*:~i', $check)) return 'index.php';
	return $url;
}

/* =====================================================================
   tt_redirect() - information message + spinner, then redirect

   tt_redirect($url, $message, $type = 'success', $seconds = 3, $title = '')

   $url      'back' for the previous page, or an address (e.g. 'mailbox.php')
   $message  message text (may contain HTML written by the site itself)
   $type     success | info | warning | error
   $seconds  how long the message is shown (default 3)
   $title    title; empty = title based on the type (Success, Error...)

   The function calls stdhead()/stdfoot() itself and stops execution (exit).
   Without JavaScript it works through <meta refresh>.
   ===================================================================== */
function tt_redirect($url, $message, $type = 'success', $seconds = 3, $title = '') {
	$is_back = ($url === 'back');
	$url     = tt_safe_redirect_url($url);
	$seconds = max(1, (int) $seconds);

	$types = array(
		'success' => array('fa-check',                tt_t('REDIRECT_TITLE_SUCCESS', 'Success')),
		'info'    => array('fa-info',                 tt_t('REDIRECT_TITLE_INFO', 'Information')),
		'warning' => array('fa-exclamation',          tt_t('REDIRECT_TITLE_WARNING', 'Warning')),
		'error'   => array('fa-xmark',                tt_t('REDIRECT_TITLE_ERROR', 'Error')),
	);
	if (!isset($types[$type])) $type = 'info';
	list($icon, $default_title) = $types[$type];
	if ($title === '' || $title === null) $title = $default_title;

	$status_tpl = $is_back
		? tt_t('REDIRECT_BACK_IN', 'Returning to the previous page in %s s...')
		: tt_t('REDIRECT_IN', 'Redirecting in %s s...');
	$status = sprintf(htmlspecialchars($status_tpl, ENT_QUOTES, 'UTF-8'), "<b data-tt-count>$seconds</b>");

	$url_attr = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
	$url_js   = json_encode($url, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
	$ms       = $seconds * 1000;

	if (!headers_sent())
		header("Cache-Control: no-store");

	ob_start();
	ob_clean();
	stdhead($title);

	echo "
<div class='tt-redirect tt-redirect--$type' role='status' aria-live='polite' style='--tt-redirect-time: {$seconds}s'>
	<div class='tt-redirect__spinner' aria-hidden='true'>
		<svg viewBox='0 0 50 50' width='72' height='72'><circle class='tt-redirect__track' cx='25' cy='25' r='21' fill='none' stroke='currentColor' stroke-opacity='.25' stroke-width='3'></circle><circle class='tt-redirect__arc' cx='25' cy='25' r='21' fill='none' stroke='currentColor' stroke-width='3.5' stroke-linecap='round' stroke-dasharray='34 132'></circle></svg>
		<i class='fa-solid $icon'></i>
	</div>
	<div class='tt-redirect__title'>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</div>
	<div class='tt-redirect__msg'>$message</div>
	<div class='tt-redirect__status'>$status</div>
	<noscript><meta http-equiv='refresh' content='$seconds; url=$url_attr'></noscript>
</div>
<script>
(function () {
	var left = $seconds, el = document.querySelector('.tt-redirect [data-tt-count]');
	var t = setInterval(function () { left--; if (el && left >= 0) el.textContent = left; if (left <= 0) clearInterval(t); }, 1000);
	setTimeout(function () { window.location.replace($url_js); }, $ms);
})();
</script>
";

	stdfoot();
	exit;
}

/* Old function - kept for compatibility, now uses tt_redirect().
   The third parameter is optional: success | info | warning | error */
function autolink($al_url, $al_msg, $al_type = 'info') {
	tt_redirect($al_url, $al_msg, $al_type);
}

/* =====================================================================
   5. TEXT FORMATTING
   Posts, BBCode, sizes, strings, colours
   ===================================================================== */

/** Formats posts and comments: BBCode, smilies, censor, links. */
function format_comment($text) {
	global $site_config, $smilies;

	$s = (string)$text;

	// ENT_QUOTES: ' and " are always escaped, so no BBCode value can leave an HTML attribute
	$s = htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	$s = format_urls($s);

	// translated words used inside the replacements below ($ and \ must be escaped for preg_replace)
	$rx = function ($t) { return str_replace(array('\\', '$'), array('\\\\', '\\$'), $t); };
	$l_quote   = $rx(tt_h(tt_t("BB_QUOTE", "Quote:")));
	$l_wrote   = $rx(tt_h(tt_t("BB_WROTE", "wrote:")));
	$l_spoiler = $rx(tt_h(tt_t("BB_SPOILER", "Spoiler")));

	// [*]
	$s = preg_replace("/\[\*\]/", "<li>", $s);

	// [ul]List[/ul]
	$s = preg_replace("/\[ul\]((\s|.)+?)\[\/ul\]/i", "<ul>\\1</ul>", $s);

	// [ol]List[/ol]
	$s = preg_replace("/\[ol\]((\s|.)+?)\[\/ol\]/i", "<ol>\\1</ol>", $s);

	// [li]Item[/li]
	$s = preg_replace("/\[li\]((\s|.)+?)\[\/li\]/i", "<li>\\1</li>", $s);

	// Plain "* item" / "1. item" lists, as this SCEditor build's Source view
	// actually generates for the Bullet List / Numbered List toolbar buttons
	// (instead of [ul]/[ol]/[li] tags).
	$lines = preg_split("/\r\n|\r|\n/", $s);
	$out = array();
	$i = 0;
	$linecount = count($lines);
	while ($i < $linecount) {
		if (preg_match('/^\*\s+(.*)$/', $lines[$i], $m)) {
			$items = array($m[1]);
			$i++;
			while ($i < $linecount && preg_match('/^\*\s+(.*)$/', $lines[$i], $m2)) {
				$items[] = $m2[1];
				$i++;
			}
			$out[] = "<ul><li>" . implode("</li><li>", $items) . "</li></ul>";
		} elseif (preg_match('/^\d+\.\s+(.*)$/', $lines[$i], $m)) {
			$items = array($m[1]);
			$i++;
			while ($i < $linecount && preg_match('/^\d+\.\s+(.*)$/', $lines[$i], $m2)) {
				$items[] = $m2[1];
				$i++;
			}
			$out[] = "<ol><li>" . implode("</li><li>", $items) . "</li></ol>";
		} else {
			$out[] = $lines[$i];
			$i++;
		}
	}
	$s = implode("\n", $out);

	// [b]Bold[/b]
	$s = preg_replace("/\[b\]((\s|.)+?)\[\/b\]/", "<b>\\1</b>", $s);

	// [i]Italic[/i]
	$s = preg_replace("/\[i\]((\s|.)+?)\[\/i\]/", "<i>\\1</i>", $s);

	// [u]Underline[/u]
	$s = preg_replace("/\[u\]((\s|.)+?)\[\/u\]/", "<u>\\1</u>", $s);

	// [u]Underline[/u]
	$s = preg_replace("/\[u\]((\s|.)+?)\[\/u\]/i", "<u>\\1</u>", $s);

	// [s]Strikethrough[/s]
	$s = preg_replace("/\[s\]((\s|.)+?)\[\/s\]/i", "<s>\\1</s>", $s);

	// [youtube]VIDEO_ID[/youtube]
	$s = preg_replace(
		"/\[youtube\]([a-zA-Z0-9_-]{5,20})\[\/youtube\]/i",
		"<div style='max-width:1280px'><iframe width='100%' height='720' style='aspect-ratio:16/9' src='https://www.youtube.com/embed/\\1' title='YouTube video player' frameborder='0' allow='accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture' allowfullscreen></iframe></div>",
		$s);

	// [img]http://www/image.gif[/img]
	$s = preg_replace("/\[img\]((http|https):\/\/[^\s'\"<>]+(\.gif|\.jpg|\.png|\.bmp|\.jpeg))\[\/img\]/i", "<img border='0' src=\"\\1\" alt='' />", $s);

	// [img=http://www/image.gif]
	$s = preg_replace("/\[img=((http|https):\/\/[^\s'\"<>]+(\.gif|\.jpg|\.png|\.bmp|\.jpeg))\]/i", "<img border='0' src=\"\\1\" alt='' />", $s);

	// [color=blue]Text[/color]
	$s = preg_replace(
		"/\[color=([a-zA-Z]+)\]((\s|.)+?)\[\/color\]/i",
		"<font color='\\1'>\\2</font>", $s);

	// [color=#ffcc99]Text[/color]
	$s = preg_replace(
		"/\[color=(#[a-f0-9][a-f0-9][a-f0-9][a-f0-9][a-f0-9][a-f0-9])\]((\s|.)+?)\[\/color\]/i",
		"<font color='\\1'>\\2</font>", $s);

	// [url=http://www.example.com]Text[/url]
	$s = preg_replace(
		"/\[url=((http|ftp|https|ftps|irc):\/\/[^<>\s]+?)\]((\s|.)+?)\[\/url\]/i",
		"<a href='\\1' target='_blank'>\\3</a>", $s);

	// [url]http://www.example.com[/url]
	$s = preg_replace(
		"/\[url\]((http|ftp|https|ftps|irc):\/\/[^<>\s]+?)\[\/url\]/i",
		"<a href='\\1' target='_blank'>\\1</a>", $s);

	// [size=4]Text[/size]
	$s = preg_replace(
		"/\[size=([1-7])\]((\s|.)+?)\[\/size\]/i",
		"<font size='\\1'>\\2</font>", $s);

	// [font=Arial]Text[/font]
	$s = preg_replace(
		"/\[font=([a-zA-Z ,]+)\]((\s|.)+?)\[\/font\]/i",
		"<font face=\"\\1\">\\2</font>", $s);

	//[quote]Text[/quote]
	while (preg_match("/\[quote\]\s*((\s|.)+?)\s*\[\/quote\]\s*/i", $s))
	$s = preg_replace(
		"/\[quote\]\s*((\s|.)+?)\s*\[\/quote\]\s*/i",
		"<p class='sub'><b>$l_quote</b></p><table class='main' border='1' cellspacing='0' cellpadding='10'><tr><td style='border: 1px black dotted'>\\1</td></tr></table><br />", $s);

	//[quote=Author]Text[/quote]
	while (preg_match("/\[quote=(.+?)\]\s*((\s|.)+?)\s*\[\/quote\]\s*/i", $s))
	$s = preg_replace(
		"/\[quote=(.+?)\]\s*((\s|.)+?)\s*\[\/quote\]\s*/i",
		"<p class='sub'><b>\\1 $l_wrote</b></p><table class='main' border='1' cellspacing='0' cellpadding='10'><tr><td style='border: 1px black dotted'>\\2</td></tr></table><br />", $s);

	// [spoiler]Text[/spoiler]
	$r = substr(md5($text), 0, 4);
	$i = 0;
	while (preg_match("/\[spoiler\]\s*((\s|.)+?)\s*\[\/spoiler\]\s*/i", $s)) {
		$s = preg_replace("/\[spoiler\]\s*((\s|.)+?)\s*\[\/spoiler\]\s*/i",
		"<br /><span class='tt-spoiler' onclick='klappe_torrent(\"$r$i\")'><i class='fa-regular fa-square-plus tt-toggle' id='pic$r$i'></i>$l_spoiler</span><div id='k$r$i' class='tt-spoiler-body' style='display: none;'>\\1</div>", $s);
		$i++;
	}

	// [spoiler=Heading]Text[/spoiler]
	while (preg_match("/\[spoiler=(.+?)\]\s*((\s|.)+?)\s*\[\/spoiler\]\s*/i", $s)) {
		$s = preg_replace("/\[spoiler=(.+?)\]\s*((\s|.)+?)\s*\[\/spoiler\]\s*/i",
		"<br /><span class='tt-spoiler' onclick='klappe_torrent(\"$r$i\")'><i class='fa-regular fa-square-plus tt-toggle' id='pic$r$i'></i>\\1</span><div id='k$r$i' class='tt-spoiler-body' style='display: none;'>\\2</div>", $s);
		$i++;
	}

     //[hr]
        $s = preg_replace("/\[hr\]/i", "<hr />", $s);

     //[hr=#ffffff] [hr=red]
        $s = preg_replace("/\[hr=((#[a-f0-9][a-f0-9][a-f0-9][a-f0-9][a-f0-9][a-f0-9])|([a-zA-Z]+))\]/i", "<hr color=\"\\1\"/>", $s);

        //[swf]http://somesite.com/test.swf[/swf]
        $s = preg_replace("/\[swf\]((www.|http:\/\/|https:\/\/)[^\s]+(\.swf))\[\/swf\]/i",
        "<param name='movie' value='\\1'/><embed width='470' height='310' src='\\1'></embed>", $s);

        //[swf=http://somesite.com/test.swf]
        $s = preg_replace("/\[swf=((www.|http:\/\/|https:\/\/)[^\s]+(\.swf))\]/i",
        "<param name='movie' value='\\1'/><embed width='470' height='310' src='\\1'></embed>", $s);

	// Linebreaks
	$s = nl2br($s);

	// Clean up stray <br /> that nl2br() adds around/inside list tags
	$s = preg_replace('/(<\/?(?:ul|ol|li)[^>]*>)(\s*<br\s*\/?>)+/i', '\\1', $s);
	$s = preg_replace('/(<br\s*\/?>)+(\s*<\/?(?:ul|ol|li)[^>]*>)/i', '\\2', $s);

	// Maintain spacing
	$s = str_replace("  ", " &nbsp;", $s);

	// Smilies -> emoji (codes like :) stay in the database, see backend/smilies.php)
	require_once(__DIR__ . "/smilies.php");
	$s = smilies_render($s);

	if($site_config["OLD_CENSOR"])
	{
    // str_ireplace(): a word with "/" or a replacement with "$1" can no longer break the regex
    $r = SQL_Query_exec("SELECT * FROM censor");
	while($rr=mysqli_fetch_row($r))
		if ((string)$rr[0] !== '')
			$s = str_ireplace(htmlspecialchars($rr[0], ENT_QUOTES, 'UTF-8'), htmlspecialchars($rr[1], ENT_QUOTES, 'UTF-8'), $s);
    }
	else
	{

    $f = @fopen("censor.txt","r");

    if ($f && filesize("censor.txt") != 0) {

       $bw = fread($f, filesize("censor.txt"));
       $badwords = explode("\n",$bw);

       for ($i=0; $i<count($badwords); ++$i)
           $badwords[$i] = trim($badwords[$i]);
       $badwords = array_values(array_filter($badwords, 'strlen'));   // an empty line would match everything
       if ($badwords)
           $s = str_replace($badwords, "<i class='fa-solid fa-ban tt-censored' title='" . tt_h(tt_t("CENSORED", "Censored")) . "'></i>", $s);
    }
    if ($f) fclose($f);   // PHP 8: fclose(false) is a fatal TypeError when censor.txt is missing
	}

	return $s;
}

/** Turns plain URLs in text into links. */
function format_urls($s){
	return preg_replace(
    "/(\A|[^=\]'\"a-zA-Z0-9])((http|ftp|https|ftps|irc):\/\/[^<>\s]+)/i",
    "\\1<a href='\\2' target='_blank'>\\2</a>", $s);
}

/** Escapes < and & and optionally converts line breaks to <br />. */
function encodehtml($s, $linebreaks = true) {
	  $s = str_replace("<", "&lt;", str_replace("&", "&amp;", $s));
	  if ($linebreaks)
		$s = nl2br($s);
	  return $s;
}

/** Formats bytes as B, kB, MB, GB... */
function mksize ($s, $precision = 2) {
	$suf = array("B", "kB", "MB", "GB", "TB", "PB", "EB", "ZB", "YB");

	for ($i = 1, $x = 0; $i <= count($suf); $i++, $x++) {
		if ($s < pow(1024, $i) || $i == count($suf)) // Change 1024 to 1000 if you want 0.98GB instead of 1,0000MB
			return number_format($s/pow(1024, $x), $precision)." ".$suf[$x];
	}
}

/** Converts a size like "10 MB" to bytes. */
function strtobytes ($str) {
	$str = trim($str);
	if (!preg_match('!^([\d\.]+)\s*(\w\w)?$!', $str, $matches))
		return 0;

	$num = (float)$matches[1];
	$suffix = strtolower($matches[2] ?? '');
	switch ($suffix) {
		case "tb": // TeraByte
			return $num * 1099511627776;
		case "gb": // GigaByte
			return $num * 1073741824;
		case "mb": // MegaByte
			return $num * 1048576;
		case "kb": // KiloByte
			return $num * 1024;
		case "b": // Byte
		default:
			return $num;
	}
}

/** Shortens text to a given length and adds "...". */
function CutName ($vTxt, $Car) {
	if (strlen($vTxt) > $Car) {
		return substr($vTxt, 0, $Car) . "...";
	}
	return $vTxt;
}

/** Cleans a search string (letters and numbers only, single spaces). */
function searchfield($s) {
    return preg_replace(array('/[^a-z0-9]/si', '/^\s*/s', '/\s*$/s', '/\s+/s'), array(" ", "", "", " "), $s);
}

/** Removes control characters from a string. */
function cleanstr ($s) {
	return preg_replace('/[\x00-\x1F]/', "", $s);
	}

/** URL-encodes a hex info_hash for a scrape request. */
function escape_url($url) {
	$ret = '';
	for($i = 0; $i < strlen($url); $i+=2)
	$ret .= '%'.$url[$i].$url[$i + 1];
	return $ret;
}

/** Makes a stable colour from any text (same text = same colour). */
function generate_color_from_string($str) {
    $hash = crc32($str);
    $hue = $hash % 360;
    return hsl_to_hex($hue, 65, 50);
}

/** Converts an HSL colour to #rrggbb. */
function hsl_to_hex($h, $s, $l) {
    $s /= 100; $l /= 100;
    $c = (1 - abs(2 * $l - 1)) * $s;
    $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
    $m = $l - $c / 2;
    if ($h < 60)      { $r=$c; $g=$x; $b=0; }
    elseif ($h < 120) { $r=$x; $g=$c; $b=0; }
    elseif ($h < 180) { $r=0;  $g=$c; $b=$x; }
    elseif ($h < 240) { $r=0;  $g=$x; $b=$c; }
    elseif ($h < 300) { $r=$x; $g=0;  $b=$c; }
    else              { $r=$c; $g=0;  $b=$x; }
    return sprintf("#%02x%02x%02x",
        round(($r+$m)*255), round(($g+$m)*255), round(($b+$m)*255));
}

/* =====================================================================
   6. DATE AND TIME
   UTC, time zones, elapsed time
   ===================================================================== */

/** Returns a datetime string (UTC now, or the given timestamp). */
function get_date_time($timestamp = 0){
	if ($timestamp)
		return date("Y-m-d H:i:s", $timestamp);
	else
		return gmdate("Y-m-d H:i:s");
}

/** Returns the current UTC time as a Unix timestamp. */
function gmtime() {
	return sql_timestamp_to_unix_timestamp(get_date_time());
}

/** Converts a MySQL datetime (Y-m-d H:i:s) to a Unix timestamp. */
function sql_timestamp_to_unix_timestamp($s){
    return mktime(
        intval(substr($s, 11, 2)),
        intval(substr($s, 14, 2)),
        intval(substr($s, 17, 2)),
        intval(substr($s, 5, 2)),
        intval(substr($s, 8, 2)),
        intval(substr($s, 0, 4))
    );
}

/** Converts a UTC datetime to the user time zone (returns a datetime string). */
// Convert UTC to user's timezone
function utc_to_tz ($timestamp=0) {
	GLOBAL $CURUSER, $tzs;

	if (method_exists("DateTime", "setTimezone")) {
		if (!$timestamp)
			$timestamp = get_date_time();
		$date = new DateTime($timestamp, new DateTimeZone("UTC"));

		$date->setTimezone(new DateTimeZone($CURUSER ? $tzs[$CURUSER["tzoffset"]][1] : "Europe/London"));
		return $date->format('Y-m-d H:i:s');
	}
	if (!is_numeric($timestamp))
		$timestamp = sql_timestamp_to_unix_timestamp($timestamp);
	if ($timestamp == 0)
		$timestamp = gmtime();

	$timestamp = $timestamp + ($CURUSER['tzoffset']*60);
	if (date("I")) $timestamp += 3600; // DST Fix
	return date("Y-m-d H:i:s", $timestamp);
}

/** Converts a UTC datetime to the user time zone (returns a timestamp). */
function utc_to_tz_time ($timestamp=0) {
	GLOBAL $CURUSER, $tzs;

	if (method_exists("DateTime", "setTimezone")) {
		if (!$timestamp)
			$timestamp = get_date_time();
		$date = new DateTime($timestamp, new DateTimeZone("UTC"));
		$date->setTimezone(new DateTimeZone($CURUSER ? $tzs[$CURUSER["tzoffset"]][1] : "Europe/London"));
		return sql_timestamp_to_unix_timestamp($date->format('Y-m-d H:i:s'));
	}

	if (!is_numeric($timestamp))
		$timestamp = sql_timestamp_to_unix_timestamp($timestamp);
	if ($timestamp == 0)
		$timestamp = gmtime();

	$timestamp = $timestamp + ($CURUSER['tzoffset']*60);
	if (date("I")) $timestamp += 3600; // DST Fix

	return $timestamp;
}

/** Returns how long ago a timestamp was (e.g. "3 days"). */
function get_elapsed_time($ts){
  $mins = floor((gmtime() - $ts) / 60);
  $hours = floor($mins / 60);
  $mins -= $hours * 60;
  $days = floor($hours / 24);
  $hours -= $days * 24;
  $weeks = floor($days / 7);
  $days -= $weeks * 7;
  if ($weeks > 0)
    return "$weeks " . ($weeks > 1 ? tt_t("TIME_WEEKS", "wks") : tt_t("TIME_WEEK", "wk"));
  if ($days > 0)
    return "$days " . ($days > 1 ? tt_t("TIME_DAYS", "days") : tt_t("TIME_DAY", "day"));
  if ($hours > 0)
    return "$hours " . ($hours > 1 ? tt_t("TIME_HOURS", "hrs") : tt_t("TIME_HOUR", "hr"));
  if ($mins > 0)
    return "$mins " . ($mins > 1 ? tt_t("TIME_MINUTES", "mins") : tt_t("TIME_MINUTE", "min"));
  return tt_t("TIME_LESS_MINUTE", "< 1 min");
}

/** Same as get_elapsed_time(), but for a MySQL datetime. */
function time_ago($addtime) {
   $addtime = get_elapsed_time(sql_timestamp_to_unix_timestamp($addtime));
   return $addtime;
}

/** Formats seconds as days/hours/minutes/seconds. */
function mkprettytime($s) {
	if ($s < 0)
		$s = 0;

	$t = array();
	$t["day"] = floor($s / 86400);
	$s -= $t["day"] * 86400;

	$t["hour"] = floor($s / 3600);
	$s -= $t["hour"] * 3600;

	$t["min"] = floor($s / 60);
	$s -= $t["min"] * 60;

	$t["sec"] = $s;

	if ($t["day"])
		return $t["day"] . "d " . sprintf("%02d:%02d:%02d", $t["hour"], $t["min"], $t["sec"]);
	if ($t["hour"])
		return sprintf("%d:%02d:%02d", $t["hour"], $t["min"], $t["sec"]);
        return sprintf("%d:%02d", $t["min"], $t["sec"]);
}

/** Returns the difference between two dates in seconds. */
function DateDiff ($start, $end) {
	if (!is_numeric($start))
		$start = sql_timestamp_to_unix_timestamp($start);
	if (!is_numeric($end))
		$end = sql_timestamp_to_unix_timestamp($end);
	return ($end - $start);
}

/* =====================================================================
   7. TORRENTS
   Categories, IMDb cache, lists, comments, health, scrape, delete
   ===================================================================== */

/** Returns all torrent categories. */
function genrelist() {
    $ret = array();
    $res = SQL_Query_exec("SELECT id, name, parent_cat FROM categories ORDER BY parent_cat ASC, sort_index ASC");
    while ($row = mysqli_fetch_assoc($res))
        $ret[] = $row;
    return $ret;
}

/** Returns all torrent languages. */
function langlist() {
    $ret = array();
    $res = SQL_Query_exec("SELECT id, name, image FROM torrentlang ORDER BY sort_index, id");
    while ($row = mysqli_fetch_assoc($res))
        $ret[] = $row;
    return $ret;
}

/** Loads all categories with their Font Awesome icon and colour (once per page). */
function get_all_category_icons() {
    static $cats = null;
    if ($cats === null) {
        $cats = array();
        $res = SQL_Query_exec("SELECT id, name, parent_cat, fa_icon, fa_color FROM categories");
        while ($row = mysqli_fetch_assoc($res)) {
            $cats[$row['id']] = $row;
        }
    }
    return $cats;
}

/** Returns the icon, colour and label of one category. */
function get_category_icon($cat_id) {
    $cats = get_all_category_icons();

    if (!isset($cats[$cat_id])) {
        return array('icon' => 'fa-folder', 'color' => '#7f8c8d', 'label' => '');
    }

    $row = $cats[$cat_id];
    $parent = !empty($row['parent_cat']) ? $row['parent_cat'] : $row['name'];

    // Find fa_icon/fa_color from ANY row that has the same parent_cat
    // (e.g. the row whose name == parent_cat, if such a row exists)
    static $parent_lookup = null;
    if ($parent_lookup === null) {
        $parent_lookup = array();
        foreach ($cats as $c) {
            if (!empty($c['fa_icon']) && $c['fa_icon'] !== 'fa-folder') {
                $parent_lookup[$c['parent_cat']] = $c;
            }
        }
    }

    if (isset($parent_lookup[$parent])) {
        $icon  = $parent_lookup[$parent]['fa_icon'];
        $color = !empty($parent_lookup[$parent]['fa_color']) ? $parent_lookup[$parent]['fa_color'] : generate_color_from_string($parent);
    } else {
        $icon  = 'fa-folder';
        $color = generate_color_from_string($parent);
    }

    return array('icon' => $icon, 'color' => $color, 'label' => $parent);
}

/** Returns the Font Awesome icon and colour of a category (from the database). */
function get_category_fa($catid){
	static $cache = null;
	if ($cache === null) {
		$cache = array();
		$res = SQL_Query_exec("SELECT id, fa_icon, fa_color FROM categories");
		while ($r = mysqli_fetch_assoc($res))
			$cache[(int)$r['id']] = array('icon' => trim($r['fa_icon']), 'color' => trim($r['fa_color']));
	}
	$catid = (int)$catid;
	return isset($cache[$catid]) ? $cache[$catid] : array('icon' => '', 'color' => '');
}

/** Returns the cached IMDb/TMDB data of a torrent (loaded once per page). */
function tt_get_imdb_cache($torrentid)
{
    global $TTIMDB_CACHE;

    if (isset($TTIMDB_CACHE[$torrentid])) {
        return $TTIMDB_CACHE[$torrentid];
    }

    $torrentid = (int)$torrentid;
    $root = defined("ROOT_DIR") ? ROOT_DIR : (!empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : dirname(__DIR__));
    $file = $root."/cache/imdb/".$torrentid.".cache";

    if (!is_file($file)) {
        $TTIMDB_CACHE[$torrentid] = false;
        return false;
    }

    // allowed_classes: only plain objects - a changed cache file can not create
    // other PHP objects (PHP object injection)
    $data = @unserialize((string)file_get_contents($file), array('allowed_classes' => array('stdClass')));

    $TTIMDB_CACHE[$torrentid] = $data;

    return $data;
}

/** Prints the torrent list table (columns from config.php). */
function torrenttable($res) {
	global $site_config, $CURUSER, $THEME, $LANGUAGE;  //Define globals

	if ($site_config["MEMBERSONLY_WAIT"] && $site_config["MEMBERSONLY"] && in_array($CURUSER["class"], explode(",",$site_config["WAIT_CLASS"]))) {
		$gigs = $CURUSER["uploaded"] / (1024*1024*1024);
		$ratio = (($CURUSER["downloaded"] > 0) ? ($CURUSER["uploaded"] / $CURUSER["downloaded"]) : 0);
		if ($ratio < 0 || $gigs < 0) $wait = $site_config["WAITA"];
		elseif ($ratio < $site_config["RATIOA"] || $gigs < $site_config["GIGSA"]) $wait = $site_config["WAITA"];
		elseif ($ratio < $site_config["RATIOB"] || $gigs < $site_config["GIGSB"]) $wait = $site_config["WAITB"];
		elseif ($ratio < $site_config["RATIOC"] || $gigs < $site_config["GIGSC"]) $wait = $site_config["WAITC"];
		elseif ($ratio < $site_config["RATIOD"] || $gigs < $site_config["GIGSD"]) $wait = $site_config["WAITD"];
		else $wait = 0;
	}

	// Columns
	$cols = explode(",", $site_config["torrenttable_columns"]);
	$cols = array_map("strtolower", $cols);
	$cols = array_map("trim", $cols);
	$colspan = count($cols);
	// End

	// Expanding Area
	$expandrows = array();
	if (!empty($site_config["torrenttable_expand"])) {
		$expandrows = explode(",", $site_config["torrenttable_expand"]);
		$expandrows = array_map("strtolower", $expandrows);
		$expandrows = array_map("trim", $expandrows);
	}
	// End

	echo '<table align="center" class="ttable_headinner" width="100%"><thead><tr class="ttable_head">';

	foreach ($cols as $col) {
		switch ($col) {
			case 'category':
				echo "<th align='center'>".T_("TYPE")."</th>";
			break;
			case 'name':
				echo "<th align='center'>".T_("NAME")."</th>";
			break;
			case 'dl':
				echo "<th align='center'>".T_("DL")."</th>";
			break;
			case 'uploader':
				echo "<th align='center'>".T_("UPLOADER")."</th>";
			break;
			case 'comments':
				echo "<th align='center'>".T_("COMM")."</th>";
			break;
			case 'nfo':
				echo "<th align='center'>".T_("NFO")."</th>";
			break;
			case 'size':
				echo "<th align='center'>".T_("SIZE")."</th>";
			break;
			case 'completed':
				echo "<th align='center'>".T_("C")."</th>";
			break;
			case 'seeders':
				echo "<th align='center'>".T_("S")."</th>";
			break;
			case 'leechers':
				echo "<th align='center'>".T_("L")."</th>";
			break;
			case 'health':
				echo "<th align='center'>".T_("HEALTH")."</th>";
			break;
			case 'external':
				if ($site_config["ALLOWEXTERNAL"])
					echo "<th align='center'>".T_("L/E")."</th>";
			break;
			case 'added':
				echo "<th align='center'>".T_("ADDED")."</th>";
			break;
			case 'speed':
				echo "<th align='center'>".T_("SPEED")."</th>";
			break;
			case 'wait':
				if ($wait)
					echo "<th align='center'>".T_("WAIT")."</th>";
			break;
			case 'rating':
				echo "<th align='center'>".T_("RATINGS")."</th>";
			break;
		}
	}
	$wait = $wait ?? false; // Default to false if $wait is not set

	if ($wait && !in_array("wait", $cols)) {
		echo "<th align='center'>" . T_("WAIT") . "</th>";
	}

	echo "</tr></thead>";


	while ($row = mysqli_fetch_assoc($res)) {
		$id = $row["id"];

//== iMDB ==//
$imdbData = tt_get_imdb_cache($row['id']);

$imdb = "";

// TMDB/IMDb data comes from outside the site -> always escaped
$genre = ($imdbData && !empty($imdbData->Genre))
    ? "<span style='color:Silver;'>" . T_("GENRE") . ":</span> ".tt_h($imdbData->Genre)
    : "<span style='color:Silver;'>" . T_("GENRE") . ":</span> . ";

$runtime = ($imdbData && !empty($imdbData->Runtime))
    ? "<span style='color:Silver;'>" . tt_h(tt_t("RUNTIME", "Runtime")) . ":</span> ".tt_h($imdbData->Runtime)
    : "<span style='color:Silver;'>" . tt_h(tt_t("RUNTIME", "Runtime")) . ":</span> . . . ";

$stars = "";   // was undefined (PHP warning) for torrents without a rating

if ($imdbData && !empty($imdbData->imdbRating) && $imdbData->imdbRating != "N/A") {

    $ratingValue = floatval($imdbData->imdbRating);
    $stars = "";

    // === NUMBER OF GOLD STARS (own rules)
    if ($ratingValue >= 8.5) {
        $gold = 5;
    } elseif ($ratingValue >= 7.0) {
        $gold = 4;
    } elseif ($ratingValue >= 5.5) {
        $gold = 3;
    } elseif ($ratingValue >= 4.0) {
        $gold = 2;
    } elseif ($ratingValue >= 2.0) {
        $gold = 1;
    } else {
        $gold = 0;
    }

    // === BUILD THE 5 STARS
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $gold) {
            $stars .= "<i class='fa fa-star' style='color:#caac00; margin:0 1px;'></i>"; // gold
        } else {
            $stars .= "<i class='fa fa-star' style='color:#555; margin:0 1px;'></i>"; // grey
        }
    }

    // === FINAL OUTPUT (stars + number)
    $rating = " " . $stars . " <span style='color:#999;'>(" . number_format($ratingValue, 1) . "/10)</span>";

} else {

    $rating = " <span style='color:#777;'>" . tt_h(tt_t("NOT_AVAILABLE", "N/A")) . "</span> ";

}

//== iMDB ==//

		print("<tr class='t-row'>\n");

	$x = 1;

	foreach ($cols as $col) {
		switch ($col) {

			case 'category':
    print("<td class='ttable_col$x' align='center' valign='middle'>");
    if (!empty($row["cat_name"])) {
        print("<a href=\"torrents.php?cat=" . $row["category"] . "\">");
        $cat_icon = get_category_icon($row["category"]);
        $cat_fa   = get_category_fa($row["category"]);

        // icon from the database; if empty, the one from get_category_icon() stays
        $icon_class = ($cat_fa['icon'] != '') ? $cat_fa['icon'] : $cat_icon["icon"];

        // colour from the database (hex only); if not set or invalid, silver
        $icon_color = preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $cat_fa['color']) ? $cat_fa['color'] : 'silver';

        print("<span class=\"cat-icon-wrap\">");
        print("<i class=\"fas " . htmlspecialchars($icon_class) . "\" style=\"color:" . $icon_color . ";\"></i>");
        print("<span class=\"cat-name\"> " . htmlspecialchars($cat_icon["label"]) . " <br> " . tt_h($row["cat_name"]) . "</span>");
        print("</span>");
        print("</a>");
    } else
        print("-");
    print("</td>\n");
    break;

			case 'name':
				$char1 = 75; //cut name length
				$smallname = htmlspecialchars(CutName($row["name"], $char1));
				$dispname = "<b>".$smallname."</b>";

				//==| Bookmark Torrents
				$bookt = SQL_Query_exec("SELECT torrentid FROM bookmarks WHERE torrentid = " . (int)$id . " AND userid = " . (int)($CURUSER["id"] ?? 0));
				if (mysqli_num_rows($bookt) > 0) { $bookmark = "<a href='takedelbookmark.php?torrent=".$row['id']."' title='".T_("T_DELETE_BOOKMARK")."'><i class='fa-solid fa-bookmark tt-gold'></i></a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;"; }
				else { $bookmark = "<a href='bookmarks.php?torrent=$id'> <i class='fa-regular fa-bookmark'></i> </a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;"; }


				$last_access = $CURUSER["last_browse"] ?? null;
				$time_now = gmtime();
				if ($last_access > $time_now || !is_numeric($last_access))
					$last_access = $time_now;
				if (sql_timestamp_to_unix_timestamp($row["added"]) >= $last_access)
					$dispname .= "<span class='tt-mark-new'><i class='fa-regular fa-bell'></i> - (".tt_h(T_("NEW"))."!)</span>";

				if ($row["freeleech"] == 1)
					$dispname .= " <i class='fa-solid fa-gift tt-mark-free' title='".tt_h(T_("FREE_LEECH"))."'></i>";
				// double upload badge "x2" (backend/extras.php, section 8)
				if (function_exists('tt_doubleup_badge'))
					$dispname .= tt_doubleup_badge($id);
				// title attribute: the torrent name was not escaped (stored XSS by any uploader)
				// name cell without nowrap (26.11.2026): long names wrap, the page keeps its width
				print("<td class='ttable_col$x'>".(count($expandrows)?"<a href=\"javascript: klappe_torrent('t".(int)$row['id']."')\" title=\"".tt_h(tt_t("SHOW_HIDE", "Show/Hide"))."\"><i class=\"fa-regular fa-square-plus tt-toggle showthecross\" id=\"pict".(int)$row['id']."\"></i></a>":"")."&nbsp;<a title=\"".tt_h($row["name"])."\" href=\"torrents-details.php?id=$id&amp;hit=1\">$dispname</a><div class='tt-torrent-meta'>  $genre | $runtime | <span style='color:Silver;'>".tt_h(tt_t("RATING", "Rating")).":</span> $stars </div></td>");
			break;
			case 'dl':
				print("<td class='ttable_col$x' align='center'><a href=\"download.php?id=$id&amp;name=" . rawurlencode($row["filename"]) . "\" class='tt-icon-btn' title=\"".tt_h(tt_t("DOWNLOAD_TORRENT_FILE", "Download .torrent"))."\"><i class='fa-solid fa-download'></i></a></td>");
			break;
			case 'uploader':
				echo "<td class='ttable_col$x' align='center'>";
				if (($row["anon"] == "yes" || $row["privacy"] == "strong") && $CURUSER["id"] != $row["owner"] && $CURUSER["edit_torrents"] != "yes")
					echo tt_h(tt_t("ANONYMOUS", "Anonymous"));
				elseif ($row["username"])
					echo "<a href='account-details.php?id=" . (int)$row["owner"] . "'>" . tt_h($row["username"]) . "</a>";
				else
					echo tt_h(tt_t("UNKNOWN", "Unknown"));
				echo "</td>";
			break;
			case 'comments':
				print("<td class='ttable_col$x' align='center'><button class='Tsiz'><i class='fa-regular fa-message' style='color: Orange; margin-right: 15px;'></i> <a href='comments.php?type=torrent&amp;id=$id'>" . number_format($row["comments"]) . "</a></button></td>\n");
			break;
			case 'nfo':
				if ($row["nfo"] == "yes")
					print("<td class='ttable_col$x' align='center'><a href='nfo-view.php?id=" . (int)$row["id"] . "' class='tt-icon-btn' title='" . tt_h(tt_t("VIEW_NFO", "View NFO")) . "'><i class='fa-solid fa-file-lines'></i></a></td>");
				else
					print("<td class='ttable_col$x' align='center'>-</td>");
			break;
			case 'size':
				print("<td class='ttable_col$x' align='center'><button class='Tsiz'><i class='fas fa-database' style='color: Orange; margin-right: 15px;'></i><span> ".mksize($row["size"])." </span></button></td>\n");
			break;
			case 'completed':
				print("<td class='ttable_col$x' align='center'><button class='Tsiz'><i class='fa-solid fa-download' style='color: lime; margin-right: 15px;'></i> ".number_format($row["times_completed"])." </button></td>");
			break;
			case 'seeders':
				if ($row["seeders"] == "0")
				print("<td class='ttable_col$x' align='center'><button class='Tsiz'><i class='fas fa-angle-double-up' style='color: Green; margin-right: 15px;'></i> ".number_format($row["seeders"])."</button></td>\n");
				else
				print("<td class='ttable_col$x' align='center'><button class='Tsiz'><i class='fas fa-angle-double-up' style='color: Green; margin-right: 15px;'></i> ".number_format($row["seeders"])."</button></td>\n");
			break;
			case 'leechers':
				if ($row["leechers"] > "0")
				print("<td class='ttable_col$x' align='center'><button class='Tsiz'><i class='fas fa-angle-double-down' style='color: Red; margin-right: 15px;'></i> " . number_format($row["leechers"]) . " </button></td>\n");
				else
				print("<td class='ttable_col$x' align='center'><button class='Tsiz'><i class='fas fa-angle-double-down' style='color: Red; margin-right: 15px;'></i> " . number_format($row["leechers"]) . " </button></td>\n");
			break;
			case 'health':
				print("<td class='ttable_col$x' align='center'>".tt_health_html(health($row["leechers"], $row["seeders"]), false)."</td>\n");
			break;
			case 'external':
				if ($site_config["ALLOWEXTERNAL"]){
					if ($row["external"]=='yes')
						print("<td class='ttable_col$x' align='center'><i class='fa-solid fa-house-signal tt-danger' title='" . tt_h(tt_t("EXTERNAL", "External")) . "'></i></td>\n");
					else
						print("<td class='ttable_col$x' align='center'><i class='fa-solid fa-house-chimney-window tt-success' title='" . tt_h(tt_t("LOCAL", "Local")) . "'></i></td>\n");
				}
			break;
			case 'added':
				print("<td class='ttable_col$x' align='center'><span class='tt-muted'>".date("d-m-Y H:i:s", utc_to_tz_time($row['added']))."</span></td>");
			break;
			case 'speed':
				if ($row["external"] != "yes" && $row["leechers"] >= 1){
					$speedQ = SQL_Query_exec("SELECT (SUM(downloaded)) / (UNIX_TIMESTAMP('".get_date_time()."') - UNIX_TIMESTAMP(started)) AS totalspeed FROM peers WHERE seeder = 'no' AND torrent = " . (int)$id . " ORDER BY started ASC");
					$a = mysqli_fetch_assoc($speedQ);
					$totalspeed = mksize($a["totalspeed"] ?? 0) . "/s";
				} else
					$totalspeed = "--";
			print("<td class='ttable_col$x' align='center'>$totalspeed</td>");
			break;
			case 'wait':
				if ($wait){
					$elapsed = floor((gmtime() - strtotime($row["added"])) / 3600);
					if ($elapsed < $wait && $row["external"] != "yes") {
						$color = dechex(floor(127*($wait - $elapsed)/48 + 128)*65536);
						print("<td class='ttable_col$x' align='center'><a href=\"faq.php#section46\"><span style=\"color:#$color\">" . number_format($wait - $elapsed) . " h</span></a></td>\n");
					} else
						print("<td class='ttable_col$x' align='center'>--</td>\n");
				}
			break;
			case 'rating':
				if (!$row["rating"])
					$rating = "--";
				else
					$rating = "<a title='" . (float)$row["rating"] . "/5'>".ratingpic($row["rating"])."</a>";
					//$rating = ratingpic($row["rating"]);
                     //$srating .= "$rpic (" . $row["rating"] . " out of 5) " . $row["numratings"] . " users have rated this torrent";
				print("<td class='ttable_col$x' align='center'>$rating</td>");
			break;
		}
		if ($x == 2)
			$x--;
		else
			$x++;
	}


		//Wait Time Check
		if ($wait && !in_array("wait", $cols)) {
			$elapsed = floor((gmtime() - strtotime($row["added"])) / 3600);
			if ($elapsed < $wait && $row["external"] != "yes") {
				$color = dechex(floor(127*($wait - $elapsed)/48 + 128)*65536);
				print("<td class='ttable_col$x' align='center'><a href=\"faq.php\"><span style=\"color:#$color\">" . number_format($wait - $elapsed) . " h</span></a></td>\n");
			} else
				print("<td class='ttable_col$x' align='center'>--</td>\n");
			$colspan++;
			if ($x == 2)
				$x--;
			else
				$x++;
		}

		print("</tr>\n");

		//Expanding area
		if (count($expandrows)) {
			print("<tr class='t-row'><td class='ttable_col$x' colspan='$colspan'><div id=\"kt".$row['id']."\" style=\"margin-left: 2px; display: none;\">");
			print("<table width='100%' border='0' cellspacing='0' cellpadding='0'>");
			foreach ($expandrows as $expandrow) {
				switch ($expandrow) {
					case 'size':
						print("<tr><td><b>".T_("SIZE")."</b>: ".mksize($row['size'])."</td></tr>");
					break;
					case 'speed':
						if ($row["external"] != "yes" && $row["leechers"] >= 1){
							$speedQ = SQL_Query_exec("SELECT (SUM(downloaded)) / (UNIX_TIMESTAMP('".get_date_time()."') - UNIX_TIMESTAMP(started)) AS totalspeed FROM peers WHERE seeder = 'no' AND torrent = " . (int)$id . " ORDER BY started ASC");
							$a = mysqli_fetch_assoc($speedQ);
							$totalspeed = mksize($a["totalspeed"] ?? 0) . "/s";
							print("<tr><td><b>".T_("SPEED").":</b> $totalspeed</td></tr>");
						}
					break;
					case 'added':
						print("<tr><td><b>".T_("ADDED").":</b> ".date("d-m-Y \\a\\t H:i:s", utc_to_tz_time($row['added']))."</td></tr>");
					break;
					case 'tracker':
					if ($row["external"] == "yes")
						print("<tr><td><b>".T_("TRACKER").":</b> ".htmlspecialchars($row["announce"])."</td></tr>");
					break;
					case 'completed':
						print("<tr><td><b>".T_("COMPLETED")."</b>: ".number_format($row['times_completed'])."</td></tr>");
					break;
				}
			}
				print("</table></div></td></tr>\n");
		}
		//End Expanding Area


	}

	print("</table><br />\n");

}

/** Prints comments (torrents, news, requests) with user details and actions. */
function commenttable($res, $type = null) {
	global $site_config, $CURUSER, $THEME, $LANGUAGE;  //Define globals

	while ($row = mysqli_fetch_assoc($res)) {

		$postername = htmlspecialchars((string)$row["username"]);
		$privacylevel = "normal";   // was undefined for deleted accounts
		if ($postername == "") {
			$postername = T_("DELUSER");
			$title = T_("DELETED_ACCOUNT");
			$avatar = "";
			$usersignature = "";
			$userdownloaded = "";
			$useruploaded = "";
		}else {
			$privacylevel = $row["privacy"];
			$avatar = htmlspecialchars($row["avatar"]);
			$title =  format_comment($row["title"]);
			$usersignature = stripslashes(format_comment($row["signature"]));
			$userdownloaded = mksize($row["downloaded"]);
			$useruploaded = mksize($row["uploaded"]);
		}

		if ($row["downloaded"] > 0)
			$userratio = number_format($row["uploaded"] / $row["downloaded"], 2);
		else
			$userratio = "---";

		$commenttext = format_comment($row["text"]);

        $edit = null;
        if ($type == "torrent" && $CURUSER["edit_torrents"] == "yes" || $type == "news" && $CURUSER["edit_news"] == "yes" || $CURUSER['id'] == $row['user'])
            $edit = '<a href="comments.php?id='.(int)$row["id"].'&amp;type='.tt_h($type).'&amp;edit=1" class="fp-btn fp-btn-edit" title="'.tt_h(T_("EDIT")).'"><i class="fas fa-pen"></i>'.tt_h(T_("EDIT")).'</a>';

        $delete = null;
        if ($type == "torrent" && $CURUSER["delete_torrents"] == "yes" || $type == "news" && $CURUSER["delete_news"] == "yes")
            $delete = '<a href="comments.php?id='.(int)$row["id"].'&amp;type='.tt_h($type).'&amp;delete=1" class="fp-btn fp-btn-delete" title="'.tt_h(T_("DELETE")).'"><i class="fas fa-trash"></i>'.tt_h(T_("DELETE")).'</a>';

        $report = '<a href="report.php?comment='.(int)$row["id"].'" class="fp-btn fp-btn-report" title="'.tt_h(tt_t("REPORT", "Report")).'"><i class="fas fa-flag"></i>'.tt_h(tt_t("REPORT", "Report")).'</a>';

        $dateBadge = '<span class="fp-date">'.date("d-m-Y \\a\\t H:i:s", utc_to_tz_time($row["added"])).'</span>';

        print('<div class="f-post f-border"><table cellspacing="0" width="100%">');
        print('<tr class="p-title">');
        print('<th align="center" width="150"></th>');
        print('<th align="right">' . $edit . ' ' . $delete . ' ' . $report . ' ' . $dateBadge . '<a id="comment'.$row["id"].'"></a></th>');
        print('</tr>');
        print('<tr valign="top">');

        $profileBtn = '<a href="account-details.php?id='.(int)$row["user"].'" class="fp-btn fp-btn-icon" title="'.tt_h(tt_t("PROFILE", "Profile")).'"><i class="fas fa-user"></i></a>';
        $pmBtn = '<a href="mailbox.php?compose&amp;id='.(int)$row["user"].'" class="fp-btn fp-btn-icon" title="'.tt_h(tt_t("SEND_PM", "Send PM")).'"><i class="fas fa-envelope"></i></a>';

        $l_up = tt_h(T_("UPLOADED")); $l_down = tt_h(T_("DOWNLOADED")); $l_ratio = tt_h(T_("RATIO"));
        if ($CURUSER['edit_users'] == 'no' && $privacylevel == 'strong')
            print('<td class="f-border comment-details" align="left" width="150"><center><b>'.$postername.'</b><br /><i>'.$title.'</i><br />'.tt_avatar($avatar, '', 'md', true).'<br /><br />'.$l_up.': ---<br />'.$l_down.': ---<br />'.$l_ratio.': ---<br /><br />'.$profileBtn.' '.$pmBtn.'</center></td>');
        else
            print('<td class="f-border comment-details" align="left" width="150"><center><b>'.$postername.'</b><br /><i>'.$title.'</i><br />'.tt_avatar($avatar, '', 'md', true).'<br /><br />'.$l_up.': '.$useruploaded.'<br />'.$l_down.': '.$userdownloaded.'<br />'.$l_ratio.': '.$userratio.'<br /><br />'.$profileBtn.' '.$pmBtn.'</center></td>');

        print('<td class="f-border comment">'.$commenttext.'<hr />'.$usersignature.'</td>');
        print('</tr>');
        print('</table></div>');
        print('<br />');
	}
}

/** Returns five Font Awesome rating stars (was: images/rating/N.png) for a rating value. */
function ratingpic($num) {
	GLOBAL $site_config;
    $r = round($num * 2) / 2;
	if ($r != $num) {
		$n = $num-$r;
		if ($n < .25)
			$n = 0;
		elseif ($n >= .25 && $n < .75)
			$n = .5;
		$r += $n;
	}
    if ($r < 1 || $r > 5)
        return;

    $stars = "";
    for ($i = 1; $i <= 5; $i++) {
        if ($r >= $i)
            $stars .= "<i class='fa-solid fa-star is-on'></i>";
        elseif ($r >= $i - 0.5)
            $stars .= "<i class='fa-solid fa-star-half-stroke is-on'></i>";
        else
            $stars .= "<i class='fa-regular fa-star'></i>";
    }
    return "<span class='tt-stars' title='" . tt_h(tt_t("RATING", "Rating")) . ": " . (float)$num . "/5'>" . $stars . "</span>";
}

/** Returns torrent health from 0 to 10 from seeders and leechers. */
function health($leechers, $seeders) {
	if (($leechers == 0 && $seeders == 0) || ($leechers > 0 && $seeders == 0))
		return 0;
	elseif ($seeders > $leechers)
		return 10;

	$ratio = $seeders / $leechers * 100;
	if ($ratio > 0 && $ratio < 15)
		return 1;
	elseif ($ratio >= 15 && $ratio < 25)
		return 2;
	elseif ($ratio >= 25 && $ratio < 35)
		return 3;
	elseif ($ratio >= 35 && $ratio < 45)
		return 4;
	elseif ($ratio >= 45 && $ratio < 55)
		return 5;
	elseif ($ratio >= 55 && $ratio < 65)
		return 6;
	elseif ($ratio >= 65 && $ratio < 75)
		return 7;
	elseif ($ratio >= 75 && $ratio < 85)
		return 8;
	elseif ($ratio >= 85 && $ratio < 95)
		return 9;
	else
		return 10;
}

/** Asks an external tracker (scrape) for seeders, leechers and completed. */
function torrent_scrape_url($scrape, $hash) {
	$ret = array('seeds' => -1, 'peers' => -1, 'downloaded' => -1);
	// The scrape URL comes from an uploaded .torrent file: only http(s), never
	// file://, gopher://, php:// ... (SSRF / reading local files)
	$scrape = (string)$scrape;
	if (!preg_match('~^https?://~i', $scrape) || !preg_match('/^[a-f0-9]{40}$/i', (string)$hash))
		return $ret;
	$sep = (strpos($scrape, '?') === false) ? '?' : '&';
	$fp = false;
	if (function_exists("curl_exec")) {
		$ch = curl_init();
		$timeout = 5;
		curl_setopt ($ch, CURLOPT_URL, $scrape.$sep.'info_hash='.escape_url($hash));
		curl_setopt ($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt ($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
		curl_setopt ($ch, CURLOPT_TIMEOUT, 10);
		if (defined('CURLOPT_PROTOCOLS')) {
			curl_setopt ($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
			curl_setopt ($ch, CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
		}
		$fp = curl_exec($ch);
		curl_close($ch);
	} else {
		ini_set('default_socket_timeout',10);
		$fp = @file_get_contents($scrape.$sep.'info_hash='.escape_url($hash));
	}
	if ($fp) {
		$stats = BDecode($fp);
		$binhash = pack("H*", $hash);
		// isset(): the old check "isset() === null" was always false
		if (isset($stats['files'][$binhash]['complete'])) {
			$ret['seeds'] = (int)$stats['files'][$binhash]['complete'];
			$ret['peers'] = (int)($stats['files'][$binhash]['incomplete'] ?? 0);
			$ret['downloaded'] = (int)($stats['files'][$binhash]['downloaded'] ?? 0);
		}
	}

	return $ret;
}

/** Deletes a torrent with its files, peers, comments, ratings and images. */
//=====  Delete Torrent ====//
function deletetorrent($id) {
    global $site_config;

    $id = (int)$id;
    if ($id <= 0)
        return;

    // SELECT *: the columns image1/image2 were removed from the torrents table
    $row = @mysqli_fetch_assoc(@SQL_Query_exec("SELECT * FROM torrents WHERE id=$id"));
    if (!is_array($row))
        $row = array();

    foreach(explode(".","peers.comments.ratings.files.announce") as $x)
        SQL_Query_exec("DELETE FROM $x WHERE torrent = $id");

    SQL_Query_exec("DELETE FROM completed WHERE torrentid = $id");

    if (file_exists($site_config["torrent_dir"] . "/$id.torrent"))
        unlink($site_config["torrent_dir"] . "/$id.torrent");

    // basename(): a file name from the database can never point outside images/
    foreach (array("image1", "image2") as $img) {
        if (!empty($row[$img])) {
            $f = $site_config['torrent_dir'] . "/images/" . basename((string)$row[$img]);
            if (is_file($f))
                @unlink($f);
        }
    }

    @unlink($site_config["nfo_dir"]."/$id.nfo");

    SQL_Query_exec("DELETE FROM torrents WHERE id = $id");
    SQL_Query_exec("DELETE FROM bookmarks WHERE torrentid = $id");
    SQL_Query_exec("DELETE FROM reports WHERE votedfor = $id AND type = 'torrent'");
    SQL_Query_exec("DELETE FROM snatched WHERE tid = '$id'");

    // was: $site_config["torrent_dir"] = "/imdb/$id.jpg"  (an assignment - it
    // overwrote the torrent folder for every next deletetorrent() call)
    $path = $site_config["torrent_dir"] . "/imdb/$id.jpg";
    if ( is_file( $path ) )
    {
        @unlink( $path );
    }
}

/* =====================================================================
   8. VALIDATION
   IDs, numbers, e-mail, file names
   ===================================================================== */

/** Returns true for a positive whole number (database ID). */
// Strict: only whole numbers ("12" or 12). Before, "1e3", " 12" and "12.0"
// were accepted and could reach SQL unchanged.
function is_valid_id($id){
	if (is_int($id))
		return $id > 0;
	if (is_string($id) && $id !== '' && ctype_digit($id))
		return (int)$id > 0;
	if (is_float($id))
		return $id > 0 && floor($id) == $id;
	return false;
}

/** Returns true for a whole number. */
function is_valid_int($id){
	return is_numeric($id) && (floor($id) == $id);
}

/** Checks that an e-mail address is valid. */
// Returns true/false (filter_var() returned the address itself, so checks
// like "validemail($x) !== 1" were always wrong)
function validemail($email) {
	if (!is_string($email) || $email === '' || strlen($email) > 254)
		return false;
	if (function_exists("filter_var"))
		return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
	return (bool)preg_match('/^([a-z0-9._-](\+[a-z0-9])*)+@[a-z0-9.-]+\.[a-z]{2,6}$/i', $email);
}

/** Checks that a file name has no forbidden characters. */
function validfilename($name) {
    return preg_match('/^[^\0-\x1f:\\\\\/?*\xff#<>|]+$/si', $name);
}

/* =====================================================================
   9. SITE LOG AND CLEANUP
   ===================================================================== */

/** Writes a line to the site log (log table). */
function write_log($text){
	$text = sqlesc($text);
	$added = sqlesc(get_date_time());
	SQL_Query_exec("INSERT INTO log (added, txt) VALUES($added, $text)");
}

/** Runs the cleanup (backend/cleanup.php) when its interval has passed. */
// Main Cleanup
function autoclean() {
	global $site_config;
    require_once("cleanup.php");

    $now = gmtime();

    $res = SQL_Query_exec("SELECT last_time FROM tasks WHERE task='cleanup'");
    $row = mysqli_fetch_row($res);
    if (!$row) {
        SQL_Query_exec("INSERT INTO tasks (task, last_time) VALUES ('cleanup',$now)");
        return;
    }
    $ts = $row[0];
    if ($ts + $site_config["autoclean_interval"] > $now)
        return;
    SQL_Query_exec("UPDATE tasks SET last_time=$now WHERE task='cleanup' AND last_time = $ts");
    if (!mysqli_affected_rows($GLOBALS["DBconnector"]))
        return;

    do_cleanup();

    // automatic jobs of backend/extras.php (VIP end, freeleech, inactive users)
    if (function_exists('tt_extras_maintenance'))
        tt_extras_maintenance();
}

/* =====================================================================
   10. CLASS AUTOLOADER
   Loads backend/ClassName.php when an unknown class is used.
   ===================================================================== */

spl_autoload_register(function ($f) {
   // only plain class names, and only files that exist (no path tricks, no fatal error)
   if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', (string)$f))
       return;
   $file = __DIR__ . '/' . $f . '.php';
   if (is_file($file))
       require_once($file);
});

/* =====================================================================
   11. USER INTERFACE HELPERS  (added 18.11.2026, Font Awesome round 2)
   Small functions that print the same interface parts on every page:
   account menu, avatars, health meter, +/- icons and file type icons.
   The look comes from themes/default/ui.css.
   ===================================================================== */

/** Escapes text for HTML output (short form of htmlspecialchars). */
function tt_h($s) {
	return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Returns true if a page exists on this site, e.g. tt_page_exists("snatched").
 * Looks in core/routes.php (pages moved into modules/) and in the site root.
 * Used to hide links to pages this site does not have.
 */
function tt_page_exists($page) {
	static $routes = null;
	$page = basename(strtok((string) $page, "?"), ".php");
	if ($page === "")
		return false;
	$root = defined("ROOT_DIR") ? ROOT_DIR : dirname(__DIR__);
	if ($routes === null) {
		$routes = array();
		if (is_file($root . "/core/routes.php")) {
			$map = include $root . "/core/routes.php";
			if (is_array($map))
				$routes = $map;
		}
	}
	return isset($routes[$page]) || is_file($root . "/" . $page . ".php");
}

/**
 * Returns an avatar: the picture inside a round frame with a user icon behind it.
 * If the URL is empty or the picture cannot be loaded, the user icon is shown
 * (this replaces images/default_avatar.png / .gif).
 *   $size    : xs, sm, md, lg, xl (see .tt-avatar in ui.css)
 *   $escaped : true if $url is already passed through htmlspecialchars()
 */
function tt_avatar($url, $alt = '', $size = 'md', $escaped = false) {
	$url = trim((string) $url);
	if ($url !== '' && preg_match('~^\s*(javascript|data|vbscript):~i', html_entity_decode($url)))
		$url = '';
	$src = $escaped ? $url : tt_h($url);
	$img = $url !== '' ? "<img src='$src' alt='" . tt_h($alt) . "' loading='lazy' onerror=\"this.remove()\">" : '';
	return "<span class='tt-avatar is-" . tt_h($size) . "'><i class='fa-solid fa-user'></i>$img</span>";
}

/**
 * Prints the account menu (profile, settings, password, torrents, messages...).
 * Links to pages that do not exist on this site are skipped automatically.
 *   $active : key of the current item, e.g. "profile", "mailbox", "bookmarks"
 */
function tt_account_menu($active = '') {
	global $CURUSER;
	$items = array(
		"profile"   => array("account.php", "fa-solid fa-user", T_("YOUR_PROFILE")),
		"settings"  => array("account.php?action=edit_settings&amp;do=edit", "fa-solid fa-gear", T_("YOUR_SETTINGS")),
		"password"  => array("account.php?action=changepw", "fa-solid fa-key", T_("CHANGE_PASS")),
		"torrents"  => array("account.php?action=mytorrents", "fa-solid fa-magnet", T_("YOUR_TORRENTS")),
		"mailbox"   => array("mailbox.php", "fa-solid fa-envelope", T_("YOUR_MESSAGES")),
		"bookmarks" => array("bookmark.php", "fa-solid fa-bookmark", T_("YOUR_BOOKMARKS")),
		"bitbucket" => array("bitbucket.php", "fa-solid fa-images", T_("YOUR_BITBUCKET")),
		"avatar"    => array("upavatar.php", "fa-solid fa-circle-user", T_("UP_AVATAR")),
		"snatched"  => array("snatched.php", "fa-solid fa-angles-down", T_("YOUR_SNATCH_LIST")),
		"debts"     => array("debts.php", "fa-solid fa-angles-up", T_("DEBTS_OF_SEEDING")),
		"seedbonus" => array("seedbonus.php", "fa-solid fa-trophy", T_("YOUR_SEED_BONUS")),
		"friends"   => array("friends.php", "fa-solid fa-user-group", T_("YOUR_FRIENDS")),
		"uptransfer"=> array("uptransfer.php", "fa-solid fa-heart", T_("DONATE_UPLOAD")),
	);
	echo "<nav class='tt-menu'>";
	foreach ($items as $key => $item) {
		list($href, $icon, $label) = $item;
		if (!tt_page_exists($href))
			continue;
		if ($key === "torrents" && ($CURUSER["can_upload"] ?? "yes") == "no")
			continue;
		$cls = ($key === $active) ? " class='is-active'" : "";
		echo "<a href='$href'$cls><i class='$icon'></i>$label</a>";
	}
	echo "</nav>";
}

/**
 * Returns the torrent health meter (replaces images/health/health_N.gif).
 *   $health   : 0 - 10, from health()
 *   $withText : also print "7/10" next to the bar
 */
function tt_health_html($health, $withText = true) {
	$h = max(0, min(10, (int) $health));
	$cls = $h >= 7 ? " is-good" : ($h >= 4 ? " is-mid" : "");
	$txt = $withText ? "<span class='tt-health-text'>$h/10</span>" : "";
	return "<span class='tt-health$cls' style='--tt-h:$h' title='" . T_("HEALTH") . ": $h/10'><span class='tt-health-bar'></span>$txt</span>";
}

/**
 * Returns the +/- icon for a box that is opened with klappe_torrent($id)
 * (replaces images/plus.gif). The icon gets id "pic$id"; js/ui.js switches it.
 */
function tt_toggle_icon($id, $float = false) {
	$cls = $float ? " tt-toggle-float" : "";
	return "<i class='fa-regular fa-square-plus tt-toggle$cls' id='pic" . tt_h($id) . "' onclick=\"klappe_torrent('" . tt_h($id) . "')\" title='" . tt_h(tt_t("SHOW_HIDE", "Show/Hide")) . "'></i>";
}

/** Returns a Font Awesome icon for a file name (replaces images/filetype-icons/). */
function tt_filetype_icon($path) {
	$ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
	$groups = array(
		array("is-video",   "fa-file-video",        array("mkv", "mp4", "avi", "m4v", "mov", "wmv", "mpg", "mpeg", "ts", "m2ts", "webm", "vob", "divx", "flv")),
		array("is-audio",   "fa-file-audio",        array("mp3", "flac", "aac", "ogg", "wav", "m4a", "wma", "ac3", "dts", "opus")),
		array("is-image",   "fa-file-image",        array("jpg", "jpeg", "png", "gif", "webp", "bmp", "tif", "tiff")),
		array("is-archive", "fa-file-zipper",       array("rar", "zip", "7z", "tar", "gz", "bz2", "xz")),
		array("is-sub",     "fa-closed-captioning", array("srt", "sub", "ass", "ssa", "idx", "vtt", "sup")),
		array("is-text",    "fa-file-lines",        array("nfo", "txt", "md", "log", "sfv", "md5")),
		array("is-disc",    "fa-compact-disc",      array("iso", "img", "bin", "cue", "mdf", "nrg")),
		array("is-text",    "fa-file-pdf",          array("pdf", "epub", "mobi")),
	);
	$cls = "";
	$icon = "fa-file";
	if (preg_match('/^r\d{2}$/', $ext)) {
		$cls = "is-archive";
		$icon = "fa-file-zipper";
	} else {
		foreach ($groups as $g) {
			if (in_array($ext, $g[2], true)) {
				$cls = $g[0];
				$icon = $g[1];
				break;
			}
		}
	}
	return "<span class='tt-ft $cls' title='" . tt_h($ext !== "" ? strtoupper($ext) : "?") . "'><i class='fa-solid $icon'></i></span>";
}

/** Returns an "empty list" box with an icon and a message. */
function tt_empty_state($message, $icon = "fa-regular fa-folder-open") {
	return "<div class='tt-empty'><i class='$icon'></i><div>$message</div></div>";
}

/* =====================================================================
   12. SECURITY HELPERS  (added 25.11.2026)
   CSRF tokens, quoting for SQL, trusted proxies / IP ranges,
   safe HTML for log lines and a check for remote URLs (avatars).
   Settings (all optional) are read from backend/config.php:
     $site_config['CSRF_SECRET']      long random string (key for the tokens)
     $site_config['USE_CLOUDFLARE']   true/false (default true)
     $site_config['TRUSTED_PROXIES']  array of extra proxy IPs / CIDR ranges
   ===================================================================== */

/** Quotes a value for SQL. Unlike sqlesc() it ALWAYS returns a quoted string. */
function tt_sqlq($v) {
	return "'" . mysqli_real_escape_string($GLOBALS["DBconnector"], (string)$v) . "'";
}

/** Reads a value from $site_config with a default (for settings that may be missing in config.php). */
function tt_cfg($key, $default = null) {
	global $site_config;
	return (isset($site_config[$key]) && $site_config[$key] !== '') ? $site_config[$key] : $default;
}

/** Host names of this site: host of SITEURL + host the visitor used (with and without www.). */
function tt_allowed_hosts() {
	global $site_config;
	static $allowed = null;
	if ($allowed !== null)
		return $allowed;
	$allowed = array();
	if (!empty($site_config['SITEURL'])) {
		$h = parse_url((string) $site_config['SITEURL'], PHP_URL_HOST);
		if ($h) $allowed[] = strtolower($h);
	}
	if (!empty($_SERVER['HTTP_HOST']))
		$allowed[] = strtolower(preg_replace('~:\d+$~', '', (string)$_SERVER['HTTP_HOST']));
	foreach ($allowed as $h)
		$allowed[] = (strpos($h, 'www.') === 0) ? substr($h, 4) : 'www.' . $h;
	$allowed = array_values(array_unique($allowed));
	return $allowed;
}

/** True if a form action / link stays on this site (relative, or absolute to our own host). */
function tt_is_local_url($url) {
	$url = trim(str_replace('\\', '/', html_entity_decode((string)$url, ENT_QUOTES, 'UTF-8')));
	if ($url === '')
		return true;
	if (preg_match('~^(https?:)?//~i', $url)) {
		$host = strtolower((string)parse_url((strpos($url, '//') === 0 ? 'http:' : '') . $url, PHP_URL_HOST));
		return $host !== '' && in_array($host, tt_allowed_hosts(), true);
	}
	return !preg_match('~^[a-z][a-z0-9+.\-]*:~i', $url);
}

/* ---------- IP helpers ---------- */

/** True if $ip is inside $cidr ("1.2.3.0/24", "2400:cb00::/32" or a single address). IPv4 + IPv6. */
function tt_ip_in_cidr($ip, $cidr) {
	$cidr = trim((string)$cidr);
	if (strpos($cidr, '/') === false) {
		$a = @inet_pton((string)$ip); $b = @inet_pton($cidr);
		return $a !== false && $b !== false && $a === $b;
	}
	list($net, $bits) = explode('/', $cidr, 2);
	$ipb = @inet_pton((string)$ip);
	$netb = @inet_pton($net);
	if ($ipb === false || $netb === false || strlen($ipb) !== strlen($netb))
		return false;
	$bits = (int)$bits;
	$max = strlen($ipb) * 8;
	if ($bits < 0 || $bits > $max)
		return false;
	$bytes = intdiv($bits, 8);
	if ($bytes && substr($ipb, 0, $bytes) !== substr($netb, 0, $bytes))
		return false;
	$rest = $bits % 8;
	if ($rest) {
		$mask = (0xFF << (8 - $rest)) & 0xFF;
		if ((ord($ipb[$bytes]) & $mask) !== (ord($netb[$bytes]) & $mask))
			return false;
	}
	return true;
}

/** True if $first <= $ip <= $last (both IPv4 or both IPv6). Used for IP bans. */
function tt_ip_in_range($ip, $first, $last) {
	$i = @inet_pton(trim((string)$ip));
	$f = @inet_pton(trim((string)$first));
	$l = @inet_pton(trim((string)$last));
	if ($i === false || $f === false || $l === false)
		return false;
	if (strlen($i) !== strlen($f) || strlen($i) !== strlen($l))
		return false;
	return strcmp($f, $i) <= 0 && strcmp($i, $l) <= 0;
}

/** Local proxies we trust (nginx/Apache on this server, private networks, config TRUSTED_PROXIES). */
function tt_ip_is_local_proxy($ip) {
	global $site_config;
	static $list = null;
	if ($list === null) {
		$list = array('127.0.0.0/8', '::1', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', 'fc00::/7');
		if (!empty($site_config['TRUSTED_PROXIES']) && is_array($site_config['TRUSTED_PROXIES']))
			$list = array_merge($list, $site_config['TRUSTED_PROXIES']);
	}
	foreach ($list as $cidr)
		if (tt_ip_in_cidr($ip, $cidr))
			return true;
	return false;
}

/** True if $ip belongs to Cloudflare (official ranges, https://www.cloudflare.com/ips/). */
function tt_ip_is_cloudflare($ip) {
	static $cf = array(
		'173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
		'108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
		'162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
		'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
		'2a06:98c0::/29', '2c0f:f248::/32',
	);
	foreach ($cf as $cidr)
		if (tt_ip_in_cidr($ip, $cidr))
			return true;
	return false;
}

/* ---------- CSRF ---------- */

/**
 * CSRF token of the logged in user. No session is needed: it is an HMAC of
 * the user id + secret + password hash, so it changes when the password or
 * secret changes, and nobody outside can calculate it.
 */
function tt_csrf_token() {
	global $CURUSER, $site_config;
	if (empty($CURUSER['id']))
		return '';
	$key = (string)($site_config['CSRF_SECRET'] ?? '');
	if ($key === '')   // fallback until CSRF_SECRET is set in config.php
		$key = (string)($site_config['passhash_salt'] ?? '') . '|' . __FILE__ . '|' . ($site_config['SITENAME'] ?? '');
	return hash_hmac('sha256', $CURUSER['id'] . '|' . ($CURUSER['secret'] ?? '') . '|' . ($CURUSER['password'] ?? ''), $key);
}

/** Hidden form field with the token (forms get it automatically, see tt_csrf_ob_filter()). */
function tt_csrf_field() {
	return "<input type='hidden' name='csrf_token' value='" . tt_csrf_token() . "' />";
}

/** "&amp;csrf_token=..." for links that change data (delete, clear...). $html=false gives a plain "&". */
function tt_csrf_qs($html = true) {
	return ($html ? '&amp;' : '&') . 'csrf_token=' . tt_csrf_token();
}

/** True if the request carries the correct token (POST field or GET parameter). */
function tt_csrf_valid() {
	$t = $_POST['csrf_token'] ?? ($_GET['csrf_token'] ?? '');
	$expected = tt_csrf_token();
	return is_string($t) && $expected !== '' && hash_equals($expected, $t);
}

/** Stops the page with an error if the token is missing or wrong. */
function tt_csrf_require() {
	if (!tt_csrf_valid()) {
		header("HTTP/1.1 403 Forbidden");
		show_error_msg(tt_t("ERROR", "Error"), tt_t("CSRF_INVALID", "The security token is missing or has expired. Please go back, reload the page and try again."), 1);
	}
}

/**
 * Output buffer filter (started in dbconn() for logged in users): adds the
 * hidden csrf_token field to every <form method="post"> that sends data to
 * this site. Only for HTML pages; forms to other sites never get the token.
 */
function tt_csrf_ob_filter($buffer) {
	if ($buffer === '' || stripos($buffer, '<form') === false)
		return $buffer;
	$html = true;
	foreach (headers_list() as $h)
		if (stripos($h, 'content-type:') === 0)
			$html = (stripos($h, 'text/html') !== false);
	if (!$html)
		return $buffer;
	$token = tt_csrf_token();
	if ($token === '')
		return $buffer;
	$field = "<input type='hidden' name='csrf_token' value='$token' />";
	$out = preg_replace_callback('~<form\b[^>]*>~i', function ($m) use ($field) {
		$tag = $m[0];
		if (!preg_match('~\bmethod\s*=\s*["\']?\s*post~i', $tag))
			return $tag;
		if (preg_match('~\baction\s*=\s*(["\'])(.*?)\1~is', $tag, $a) && !tt_is_local_url($a[2]))
			return $tag;
		return $tag . $field;
	}, $buffer);
	return ($out === null) ? $buffer : $out;
}

/* ---------- safe output ---------- */

/**
 * Cleans HTML that is stored in the database and meant to be shown as HTML
 * (site log lines). Keeps simple formatting (b, i, u, a, font, span, br),
 * removes everything else: <script>, on...= handlers, style, javascript: links.
 */
function tt_safe_html($html) {
	$html = strip_tags((string)$html, '<b><i><u><s><a><font><span><br><strong><em>');
	// remove event handlers and inline styles
	$html = preg_replace('~\s(on[a-z]+|style|formaction|srcdoc)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $html);
	// href only to normal links
	$html = preg_replace_callback('~\shref\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', function ($m) {
		$url = $m[2] !== '' ? $m[2] : ($m[3] ?? '') . ($m[4] ?? '');
		$check = strtolower(preg_replace('~[\s\x00-\x1F]+~', '', html_entity_decode($url, ENT_QUOTES, 'UTF-8')));
		if (preg_match('~^(javascript|data|vbscript):~', $check))
			return '';
		return " href='" . htmlspecialchars(html_entity_decode($url, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8') . "'";
	}, $html);
	return $html;
}

/**
 * True if $url is an http(s) URL whose host resolves only to public IP
 * addresses. Used before the server downloads something a user typed
 * (avatar check), so nobody can make the server open file://, phar://,
 * localhost or the internal network (SSRF).
 */
function tt_is_safe_remote_url($url) {
	$url = trim((string)$url);
	if (!preg_match('~^https?://~i', $url) || strlen($url) > 1000)
		return false;
	$p = parse_url($url);
	if (!$p || empty($p['host']) || isset($p['user']) || isset($p['pass']))
		return false;
	$host = trim($p['host'], '[]');
	$ips = array();
	if (filter_var($host, FILTER_VALIDATE_IP)) {
		$ips[] = $host;
	} else {
		$v4 = @gethostbynamel($host);
		if ($v4) $ips = array_merge($ips, $v4);
		if (function_exists('dns_get_record')) {
			$v6 = @dns_get_record($host, DNS_AAAA);
			if ($v6) foreach ($v6 as $r) if (!empty($r['ipv6'])) $ips[] = $r['ipv6'];
		}
	}
	if (!$ips)
		return false;
	foreach ($ips as $ip)
		if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))
			return false;
	return true;
}

?>
