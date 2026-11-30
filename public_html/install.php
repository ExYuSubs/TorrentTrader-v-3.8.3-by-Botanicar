<?php
#================================#
#       TorrentTrader 3.8.3      #
#  Web installer (28.11.2026)    #
#================================#
#
#  install.php - installs the tracker in five steps:
#    1. server requirements
#    2. database: connection to a LOCAL database, check, import of the tables
#       (install/install.sql.php, in parts, no phpMyAdmin needed)
#    3. site: name, address, e-mail, language, registration
#    4. owner account (Argon2id); the System account is made or gets new keys
#    5. finish: writes backend/mysql.php + backend/config.php, puts the site
#       name, address and folder path into the files and tables of the
#       package, makes the data folders, writes cache/install.lock, deletes
#       the install/ folder and tries to delete this file
#
#  Security:
#   - only a database on this server (localhost) is accepted, so only somebody
#     with the database user and password of this hosting can install;
#     10 failed connections per hour lock the installer for one hour
#   - every form has its own token; values are checked; nothing is written
#     before step 4
#   - the files in install/ start with a PHP exit line - they can not be read
#     over the web
#   - when cache/install.lock exists the installer only shows "already
#     installed" and changes nothing
#   - while this file exists after the installation the whole site is closed
#     (tt_install_guard() in backend/functions.php)
#   - step 1 also checks .htaccess (router rules) and tests URL rewriting
#     in the browser (30.11.2026)
#
#  The texts are plain English on purpose: the language system of the site
#  does not work before the installation.
#

define('TT_PACKAGE_DATE', '20261128_1605');
define('TT_MIN_PHP', '8.1.0');

error_reporting(E_ALL);
ini_set('display_errors', '0');
mysqli_report(MYSQLI_REPORT_OFF);

$ROOT = __DIR__;
$LOCK = $ROOT . '/cache/install.lock';
$SQLF = $ROOT . '/install/install.sql.php';
$DOMF = $ROOT . '/install/files.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

session_name('ttinstall');
session_set_cookie_params(array('httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])));
session_start();
if (empty($_SESSION['csrf']))
	$_SESSION['csrf'] = bin2hex(random_bytes(24));
$S = &$_SESSION;

/* =====================================================================
   1. HELPERS
   ===================================================================== */

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function post($k, $d = '') { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : $d; }

function csrf_ok() { return isset($_POST['csrf']) && is_string($_POST['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']); }

function csrf_field() { return "<input type='hidden' name='csrf' value='" . h($_SESSION['csrf']) . "'>"; }

function json_out($a) {
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode($a);
	exit;
}

/** Address of the site, found from this request (no trailing slash). */
function detect_url() {
	$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') || (($_SERVER['HTTP_CF_VISITOR'] ?? '') !== '' && strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false);
	$host = preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
	$dir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/install.php'))), '/');
	return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

/** $site_config from backend/config.php (read only). */
function read_config($root) {
	$site_config = array();
	if (is_file($root . '/backend/config.php')) {
		ob_start();
		try { include $root . '/backend/config.php'; } catch (Throwable $e) {}
		ob_end_clean();
	}
	return is_array($site_config) ? $site_config : array();
}

/**
 * Replaces the value of $site_config['KEY'] = ...; in the text of config.php.
 * Returns the new text, or null when the line was not found.
 */
function cfg_set($src, $key, $value) {
	$re = '/^([ \t]*\$site_config[ \t]*\[[ \t]*([\'"])' . preg_quote($key, '/') . '\2[ \t]*\][ \t]*=[ \t]*)(.+?);([ \t]*(?:\/\/[^\r\n]*|#[^\r\n]*)?)$/m';
	if (!preg_match($re, $src))
		return null;
	$lit = var_export($value, true);
	return preg_replace_callback($re, function ($m) use ($lit) { return $m[1] . $lit . ';' . $m[4]; }, $src, 1);
}

/** Opens the database with the values in the session (or returns an error text). */
function db_open(&$err) {
	$d = $_SESSION['db'] ?? null;
	if (!$d) { $err = 'Database values are missing - go back to step 2.'; return null; }
	try {
		$c = @new mysqli($d['host'], $d['user'], $d['pass'], $d['name'], (int)$d['port'] ?: null);
	} catch (Throwable $e) { $err = $e->getMessage(); return null; }
	if ($c->connect_errno) { $err = $c->connect_error; return null; }
	$c->set_charset('utf8mb4');
	@$c->query("SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO'");
	return $c;
}

function db_tables(mysqli $c) {
	$t = array();
	if ($r = $c->query("SHOW TABLES"))
		while ($row = $r->fetch_row()) $t[] = $row[0];
	return $t;
}

/** Splits an SQL dump into single statements (quotes, comments and backticks are respected). */
function sql_split($sql) {
	$out = array();
	$len = strlen($sql);
	$buf = '';
	$q = '';
	for ($i = 0; $i < $len; $i++) {
		$c = $sql[$i];
		if ($q !== '') {
			$buf .= $c;
			if ($c === '\\' && $q !== '`') { $buf .= $sql[++$i] ?? ''; continue; }
			if ($c === $q) $q = '';
			continue;
		}
		if ($c === "'" || $c === '"' || $c === '`') { $q = $c; $buf .= $c; continue; }
		if ($c === '-' && ($sql[$i + 1] ?? '') === '-' && (($sql[$i + 2] ?? '') === ' ' || ($sql[$i + 2] ?? '') === "\n" || ($sql[$i + 2] ?? '') === "\r")) {
			$e = strpos($sql, "\n", $i); $i = $e === false ? $len : $e; continue;
		}
		if ($c === '#') { $e = strpos($sql, "\n", $i); $i = $e === false ? $len : $e; continue; }
		if ($c === '/' && ($sql[$i + 1] ?? '') === '*') {
			$e = strpos($sql, '*/', $i + 2);
			$chunk = substr($sql, $i, ($e === false ? $len : $e + 2) - $i);
			if (strncmp($chunk, '/*!', 3) === 0) $buf .= $chunk;   // keep MySQL version comments
			$i = $e === false ? $len : $e + 1;
			continue;
		}
		if ($c === ';') { if (trim($buf) !== '') $out[] = trim($buf); $buf = ''; continue; }
		$buf .= $c;
	}
	if (trim($buf) !== '') $out[] = trim($buf);
	return $out;
}

/** Recursively deletes a folder (used for install/ at the end). */
function rrmdir($dir) {
	if (!is_dir($dir)) return true;
	foreach (array_diff(scandir($dir), array('.', '..')) as $f) {
		$p = "$dir/$f";
		is_dir($p) && !is_link($p) ? rrmdir($p) : @unlink($p);
	}
	return @rmdir($dir);
}

/** Content of a protected install file (everything after the first "?>" line). */
function read_protected($f) {
	$t = (string)@file_get_contents($f);
	if (strncmp($t, '<?php', 5) === 0) {
		$p = strpos($t, "?>");
		$t = $p === false ? '' : ltrim(substr($t, $p + 2), "\r\n");
	}
	return $t;
}

/** Only a database on this server is accepted. */
function local_db_host($h) {
	return (bool)preg_match('/^(localhost|127\.0\.0\.1|::1|\[::1\])(:\d{1,5})?$|^(localhost:)?\/[A-Za-z0-9_.\/-]+\.sock$/i', $h);
}

/** Failed connections (all visitors together): 10 per hour. */
function tries_file() { return dirname(__FILE__) . '/cache/.install_tries'; }
function tries_get() {
	$t = json_decode((string)@file_get_contents(tries_file()), true);
	if (!is_array($t) || time() - (int)($t['t'] ?? 0) > 3600) $t = array('n' => 0, 't' => time());
	return $t;
}
function tries_add() { $t = tries_get(); $t['n']++; @file_put_contents(tries_file(), json_encode($t)); sleep(1); }

/** PHP OPcache must not serve the old version of a file the installer just changed. */
function opcache_drop($f) {
	clearstatcache(true, $f);
	if (function_exists('opcache_invalidate')) @opcache_invalidate($f, true);
}

function rand_str($n) {
	$chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
	$s = '';
	for ($i = 0; $i < $n; $i++) $s .= $chars[random_int(0, strlen($chars) - 1)];
	return $s;
}

/* =====================================================================
   2. PAGE LAYOUT
   ===================================================================== */

function page($step, $title, $sub, $icon, $body, $foot = '', $notice = '') {
	$steps = array(array('fa-list-check', 'Requirements'), array('fa-database', 'Database'), array('fa-globe', 'Site'), array('fa-user-shield', 'Owner account'), array('fa-flag-checkered', 'Finish'));
	?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Installer &middot; TorrentTrader 3.8.3</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" referrerpolicy="no-referrer">
<style>
:root{--bg:#0b1526;--c1:#121f38;--c2:#16274a;--ln:#22365c;--ln2:#2a4170;--tx:#e6edf7;--mu:#93a4c3;--ac:#4c9be8;--ok:#2fb37a;--bad:#e5534b;--warn:#e0a800}
*{box-sizing:border-box}body{margin:0;background:radial-gradient(1200px 600px at 20% -10%,#1b3566 0%,transparent 60%),var(--bg);color:var(--tx);font:14px/1.55 "Segoe UI",Inter,system-ui,sans-serif;min-height:100vh;display:flex;justify-content:center;padding:40px 16px}
a{color:var(--ac)}.w{width:880px;max-width:100%}
.top{display:flex;align-items:center;gap:14px;margin-bottom:22px}
.logo{width:46px;height:46px;border-radius:13px;display:grid;place-items:center;background:linear-gradient(135deg,#2f6fd6,#4c9be8);font-size:20px;color:#fff;box-shadow:0 10px 26px rgba(76,155,232,.35)}
.top h1{margin:0;font-size:20px}.top small{display:block;color:var(--mu);font-size:12.5px}
.top .ver{margin-left:auto;padding:3px 10px;border-radius:999px;border:1px solid var(--ln2);color:var(--mu);font-size:12px;white-space:nowrap}
.steps{display:flex;margin:0 0 20px;padding:0;list-style:none}
.steps li{flex:1;position:relative;display:flex;flex-direction:column;align-items:center;gap:7px;color:var(--mu);font-size:12px;font-weight:600;text-align:center}
.steps li::before{content:"";position:absolute;top:17px;left:-50%;width:100%;height:2px;background:var(--ln2);z-index:0}
.steps li:first-child::before{display:none}
.steps li i{position:relative;z-index:1;width:36px;height:36px;border-radius:50%;display:grid;place-items:center;background:var(--c1);border:2px solid var(--ln2);font-size:13px}
.steps li.done{color:var(--tx)}.steps li.done i{background:var(--ok);border-color:var(--ok);color:#fff}.steps li.done::before{background:var(--ok)}
.steps li.cur{color:var(--tx)}.steps li.cur i{border-color:var(--ac);color:var(--ac);box-shadow:0 0 0 5px rgba(76,155,232,.18)}.steps li.cur::before{background:linear-gradient(90deg,var(--ok),var(--ac))}
.card{background:var(--c1);border:1px solid var(--ln);border-radius:18px;overflow:hidden;box-shadow:0 20px 50px rgba(0,0,0,.35)}
.ch{display:flex;align-items:center;gap:12px;padding:18px 22px;border-bottom:1px solid var(--ln);background:linear-gradient(90deg,rgba(76,155,232,.12),transparent)}
.ch>i{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;background:rgba(76,155,232,.16);color:var(--ac)}
.ch b{font-size:16px}.ch small{display:block;color:var(--mu);font-weight:400}
.cb{padding:20px 22px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px 18px}
.f{display:flex;flex-direction:column;gap:6px}.f.w2{grid-column:1/-1}
.f label{font-size:12px;font-weight:700;color:var(--mu);text-transform:uppercase;letter-spacing:.05em}
.in{position:relative;display:flex;align-items:center}
.in>i{position:absolute;left:13px;color:var(--mu);width:16px;text-align:center;pointer-events:none}
.in input,.in select{width:100%;height:42px;padding:0 40px 0 38px;border-radius:11px;border:1px solid var(--ln2);background:var(--bg);color:var(--tx);font:inherit;outline:none;appearance:none}
.in input:focus,.in select:focus{border-color:var(--ac);box-shadow:0 0 0 3px rgba(76,155,232,.2)}
.in .eye{position:absolute;right:8px;width:28px;height:28px;border:0;background:none;color:var(--mu);cursor:pointer}
.hint{font-size:12px;color:var(--mu)}
.chk{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.row{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:11px;background:var(--c2);border:1px solid var(--ln);min-width:0}
.row b{flex:1;font-weight:600;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.row small{color:var(--mu);text-align:right}
.ok{color:var(--ok)}.bad{color:var(--bad)}.warn{color:var(--warn)}
.sec{margin:18px 0 10px;font-size:12px;font-weight:800;color:var(--mu);text-transform:uppercase;letter-spacing:.07em;display:flex;align-items:center;gap:8px}
.sec::after{content:"";flex:1;border-top:1px dotted var(--ln2)}
.cf{display:flex;align-items:center;gap:10px;padding:16px 22px;border-top:1px solid var(--ln);background:rgba(0,0,0,.12)}
.btn{display:inline-flex;align-items:center;gap:8px;height:42px;padding:0 20px;border-radius:999px;border:1px solid var(--ln2);background:var(--c2);color:var(--tx)!important;font:inherit;font-weight:700;cursor:pointer;text-decoration:none}
.btn.p{margin-left:auto;border:0;background:linear-gradient(135deg,#2f6fd6,#4c9be8);color:#fff!important;box-shadow:0 8px 22px rgba(76,155,232,.35)}
.btn.g{margin-left:auto;border:0;background:linear-gradient(135deg,#21a366,#2fb37a);color:#fff!important}
.btn[disabled]{opacity:.5;cursor:not-allowed}
.note{display:flex;gap:10px;padding:12px 14px;border-radius:12px;border:1px solid var(--ln2);border-left:4px solid var(--ac);background:var(--c2);color:var(--mu);font-size:13px;margin:0 0 14px}
.note.ok{border-left-color:var(--ok)}.note.bad{border-left-color:var(--bad)}.note.warn{border-left-color:var(--warn)}
.note>i{margin-top:3px}.note b{color:var(--tx)}
.bar{height:10px;border-radius:999px;background:var(--bg);border:1px solid var(--ln);overflow:hidden}.bar span{display:block;height:100%;width:0;background:linear-gradient(90deg,#2f6fd6,#2fb37a);transition:width .3s}
.log{margin-top:12px;padding:12px 14px;border-radius:12px;background:var(--bg);border:1px solid var(--ln);font:12px/1.7 ui-monospace,Consolas,monospace;color:var(--mu);max-height:180px;overflow:auto}
.log b{color:var(--ok);font-weight:600}
.meter{display:flex;gap:4px;margin-top:2px}.meter span{flex:1;height:5px;border-radius:5px;background:var(--ln2)}.meter span.on{background:var(--ok)}
.big{display:flex;flex-direction:column;align-items:center;text-align:center;gap:10px;padding:10px 0 4px}
.ring{position:relative;width:90px;height:90px;border-radius:50%;display:grid;place-items:center;font-size:38px;color:var(--ok);background:rgba(47,179,122,.14);border:2px solid var(--ok)}
.ring.warn{color:var(--warn);background:rgba(224,168,0,.12);border-color:var(--warn)}.ring.bad{color:var(--bad);background:rgba(229,83,75,.12);border-color:var(--bad)}
.big h2{margin:6px 0 0;font-size:22px}
.kv{display:grid;grid-template-columns:170px 1fr;gap:8px 14px;margin-top:6px;font-size:13px}.kv dt{color:var(--mu)}.kv dd{margin:0;font-weight:600;overflow-wrap:anywhere}
code{font:12.5px ui-monospace,Consolas,monospace;padding:1px 6px;border-radius:6px;background:var(--bg);border:1px solid var(--ln)}
@media (max-width:700px){.grid,.chk{grid-template-columns:1fr}.steps li{font-size:0}.kv{grid-template-columns:1fr}}
</style></head><body><div class="w">
<div class="top"><div class="logo"><i class="fa-solid fa-magnet"></i></div><div><h1>TorrentTrader 3.8.3 &middot; Installer</h1><small>Install the tracker in five steps</small></div><span class="ver">package <?php echo h(TT_PACKAGE_DATE); ?></span></div>
<?php if ($step > 0) { ?>
<ul class="steps"><?php foreach ($steps as $i => $s) { $n = $i + 1; echo "<li class='" . ($n < $step ? "done" : ($n == $step ? "cur" : "")) . "'><i class='fa-solid " . ($n < $step ? "fa-check" : $s[0]) . "'></i>" . h($s[1]) . "</li>"; } ?></ul>
<?php } ?>
<div class="card"><?php if ($title !== '') { ?><div class="ch"><i class="fa-solid <?php echo h($icon); ?>"></i><div><b><?php echo $title; ?></b><small><?php echo $sub; ?></small></div></div><?php } ?>
<div class="cb"><?php echo $notice . $body; ?></div><?php if ($foot !== '') echo "<div class='cf'>$foot</div>"; ?></div>
</div>
<script>
document.querySelectorAll('.eye').forEach(function (b) { b.addEventListener('click', function () { var i = b.parentNode.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password'; b.firstElementChild.className = i.type === 'password' ? 'fa-regular fa-eye' : 'fa-regular fa-eye-slash'; }); });
var pw = document.getElementById('pw');
if (pw) pw.addEventListener('input', function () {
	var v = pw.value, s = 0;
	if (v.length >= 10) s++; if (v.length >= 14) s++; if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++; if (/\d/.test(v) && /[^A-Za-z0-9]/.test(v)) s++;
	document.querySelectorAll('.meter span').forEach(function (m, i) { m.className = i < s ? 'on' : ''; });
	document.getElementById('pwtxt').textContent = ['Too short', 'Weak', 'OK', 'Good', 'Strong'][s];
});
</script>
</body></html><?php
	exit;
}

function err_note($msg) { return $msg === '' ? '' : "<div class='note bad'><i class='fa-solid fa-circle-xmark bad'></i><div>$msg</div></div>"; }

/* =====================================================================
   3. LOCKED / ALREADY INSTALLED
   ===================================================================== */

if (is_file($LOCK)) {
	$info = json_decode((string)@file_get_contents($LOCK), true);
	if (($_POST['action'] ?? '') === 'import')
		json_out(array('ok' => false, 'error' => 'Already installed.'));
	page(0, '', '', '', "<div class='big'><div class='ring bad'><i class='fa-solid fa-ban'></i></div><h2>Already installed</h2><div class='hint' style='max-width:540px'>This tracker was installed"
		. (!empty($info['date']) ? " on " . h($info['date']) . " (UTC)" : "") . ". The installer is locked and does not change anything.<br>Delete <code>install.php</code> from the web folder - the site stays closed while it is there.</div></div>");
}

/* =====================================================================
   4. ACTIONS
   ===================================================================== */

$step = (int)($S['step'] ?? 1);
$want = (int)($_GET['step'] ?? $step);
if ($want >= 1 && $want <= $step && $want <= 4)
	$view = $want;
else
	$view = $step;
$error = '';
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? post('action') : '';

if ($action !== '' && !csrf_ok()) {
	if ($action === 'import') json_out(array('ok' => false, 'error' => 'The form expired - reload the page.'));
	$error = 'The form expired - please try again.';
	$action = '';
}

// requirements (step 1)
$cfg = read_config($ROOT);
$req = array();
$req[] = array('fa-brands fa-php', 'PHP version', PHP_VERSION . ' (' . TT_MIN_PHP . '+)', version_compare(PHP_VERSION, TT_MIN_PHP, '>=') ? 'ok' : 'bad');
foreach (array('mysqli' => array('fa-plug', true), 'mbstring' => array('fa-language', true), 'json' => array('fa-code', true), 'iconv' => array('fa-font', false), 'gd' => array('fa-image', false), 'curl' => array('fa-cloud', false), 'zlib' => array('fa-file-zipper', false)) as $ext => $x)
	$req[] = array('fa-solid ' . $x[0], $ext, extension_loaded($ext) ? 'loaded' : ($x[1] ? 'missing' : 'missing - optional'), extension_loaded($ext) ? 'ok' : ($x[1] ? 'bad' : 'warn'));
$argon = defined('PASSWORD_ARGON2ID');
$req[] = array('fa-solid fa-lock', 'Argon2id passwords', $argon ? 'available' : 'missing', $argon ? 'ok' : 'bad');
// .htaccess with the router rules must be in the package root. Without it every
// page except index.php shows "File not found" after the installation.
// (Files that start with a dot are easily lost when a package is zipped/uploaded.)
$HTA = $ROOT . '/.htaccess';
$htaTxt = is_file($HTA) ? (string)@file_get_contents($HTA) : '';
$htaOk = strlen($htaTxt) > 500 && strpos($htaTxt, 'core/router.php') !== false && stripos($htaTxt, 'RewriteEngine On') !== false;
$req[] = array('fa-solid fa-route', '.htaccess (router)', $htaOk ? 'present' : (is_file($HTA) ? 'empty or wrong' : 'missing'), $htaOk ? 'ok' : 'bad');
$paths = array('backend/config.php' => true, 'backend/mysql.php' => true, 'cache' => true);
foreach (array('torrent_dir', 'nfo_dir') as $k)
	if (!empty($cfg[$k]) && is_string($cfg[$k])) {
		$p = preg_replace('~^(__TT_ROOT__|' . preg_quote(rtrim(str_replace('\\', '/', $ROOT), '/'), '~') . ')/~', '', str_replace('\\', '/', $cfg[$k]));
		if (strpos($p, '/') !== 0 && strpos($p, '..') === false) $paths[$p] = false;
	}
foreach (array('uploads', 'backups') as $p)
	if (is_dir("$ROOT/$p")) $paths[$p] = false;
$writable = array();
foreach ($paths as $p => $must) {
	$full = "$ROOT/$p";
	$ok = file_exists($full) ? is_writable($full) : false;
	$writable[] = array(is_dir($full) || !strpos($p, '.') ? 'fa-solid fa-folder' : 'fa-solid fa-file-code', $p . (is_dir($full) ? '/' : ''), $ok ? 'ok' : ($must ? 'bad' : 'warn'), file_exists($full));
}
$reqFail = false;
foreach ($req as $r) if ($r[3] === 'bad') $reqFail = true;
foreach ($writable as $r) if ($r[2] === 'bad') $reqFail = true;
if (!is_file($SQLF)) $reqFail = true;

if ($action === 'req') {
	if ($reqFail) $error = 'Some required checks failed - fix them and press Check again.';
	else { $S['step'] = max($step, 2); header('Location: install.php?step=2'); exit; }
	$view = 1;
}

$gate = function ($n) use (&$S) { return (int)($S['step'] ?? 1) >= $n; };

// ---------- step 2: database ----------
if ($action === 'dbtest' && $gate(2)) {
	$S['db'] = array('host' => post('host', 'localhost'), 'port' => 0, 'name' => post('name'), 'user' => post('user'), 'pass' => isset($_POST['pass']) && is_string($_POST['pass']) ? $_POST['pass'] : '');
	$S['db_state'] = '';
	if (tries_get()['n'] >= 10)
		$error = 'Too many failed connections. The installer is locked for one hour.';
	elseif (!local_db_host($S['db']['host']))
		$error = 'Only a database on this server can be used: host <b>localhost</b> (or 127.0.0.1).';
	elseif ($S['db']['name'] === '' || $S['db']['user'] === '' || !preg_match('/^[A-Za-z0-9_$\-]{1,64}$/', $S['db']['name']))
		$error = 'Fill in database name and user (the name may only have letters, digits, _ and -).';
	elseif (!($c = db_open($e))) {
		tries_add();
		$error = 'No connection: ' . h($e);
	} else {
		@unlink(tries_file());
		$tables = db_tables($c);
		$S['db_ver'] = $c->server_info;
		if (!$tables) {
			$S['db_state'] = 'empty';
		} elseif (in_array('users', $tables, true) && in_array('groups', $tables, true) && in_array('categories', $tables, true)) {
			$n = (int)($c->query("SELECT COUNT(*) FROM users WHERE class < (SELECT MAX(group_id) FROM `groups`)")->fetch_row()[0] ?? 0);
			$S['db_state'] = $n > 0 ? 'used' : 'imported';
			if ($n > 0) $error = 'This database already has members - choose an empty database. The installer never overwrites a working site.';
		} else {
			$S['db_state'] = 'other';
			$error = 'The database has ' . count($tables) . ' tables that do not belong to this tracker. Choose an empty database.';
		}
		$S['db_tables'] = count($tables);
	}
	$view = 2;
}

if ($action === 'import' && $gate(2)) {
	// imports install.sql in parts (called again and again by the page script)
	if (!in_array($S['db_state'] ?? '', array('empty', 'importing'), true))
		json_out(array('ok' => false, 'error' => 'Test the database connection first.'));
	if (!($c = db_open($e)))
		json_out(array('ok' => false, 'error' => 'No connection: ' . $e));
	$spool = $ROOT . '/cache/.install_sql_' . substr(hash('sha256', session_id()), 0, 16);
	if (($S['db_state'] ?? '') === 'empty' || !is_file($spool)) {
		$sql = read_protected($SQLF);
		if ($sql === '') json_out(array('ok' => false, 'error' => 'install/install.sql.php is missing.'));
		$st = sql_split($sql);
		file_put_contents($spool, serialize($st));
		$S['import_pos'] = 0;
		$S['db_state'] = 'importing';
	}
	$st = unserialize((string)file_get_contents($spool));
	$pos = (int)$S['import_pos'];
	$total = count($st);
	$c->query("SET FOREIGN_KEY_CHECKS = 0");
	$log = array();
	$end = min($total, $pos + 40);
	for ($i = $pos; $i < $end; $i++) {
		if (preg_match('/@(saved_|OLD_)\w+/', $st[$i])) continue;   // dump session variables (every part is a new connection)
		if (!$c->query($st[$i])) {
			$S['import_pos'] = $i;
			json_out(array('ok' => false, 'error' => 'SQL error in statement ' . ($i + 1) . ': ' . $c->error));
		}
		if (preg_match('/^CREATE TABLE (?:IF NOT EXISTS )?`?([A-Za-z0-9_]+)/i', $st[$i], $m)) $log[] = 'table ' . $m[1];
		elseif (preg_match('/^INSERT INTO `?([A-Za-z0-9_]+)/i', $st[$i], $m)) $log[] = 'data ' . $m[1];
	}
	$S['import_pos'] = $end;
	if ($end >= $total) {
		@unlink($spool);
		$S['db_state'] = 'imported';
		$S['db_tables'] = count(db_tables($c));
		$S['step'] = max((int)$S['step'], 3);
	}
	json_out(array('ok' => true, 'done' => $end >= $total, 'pct' => $total ? (int)floor($end * 100 / $total) : 100, 'pos' => $end, 'total' => $total, 'log' => array_values(array_unique($log)), 'tables' => $S['db_tables'] ?? 0));
}

if ($action === 'dbnext' && $gate(2)) {
	if (($S['db_state'] ?? '') === 'imported') { $S['step'] = max((int)$S['step'], 3); header('Location: install.php?step=3'); exit; }
	$error = 'Import the tables first.';
	$view = 2;
}

// ---------- step 3: site ----------
if ($action === 'site' && $gate(3)) {
	$site = array('name' => post('sitename'), 'url' => rtrim(post('siteurl'), '/'), 'email' => post('siteemail'), 'lang' => post('lang'), 'reg' => post('reg'));
	$S['site'] = $site;
	if (mb_strlen($site['name']) < 2 || mb_strlen($site['name']) > 60) $error = 'The site name needs 2 - 60 characters.';
	elseif (!preg_match('#^https?://[A-Za-z0-9.\-]+(:\d+)?(/[A-Za-z0-9._~\-/]*)?$#', $site['url'])) $error = 'The site address must look like https://example.com (no slash at the end).';
	elseif (!filter_var($site['email'], FILTER_VALIDATE_EMAIL)) $error = 'The site e-mail is not valid.';
	else { $S['step'] = max((int)$S['step'], 4); header('Location: install.php?step=4'); exit; }
	$view = 3;
}

// ---------- step 4: owner + install ----------
if ($action === 'install' && $gate(4)) {
	$own = array('user' => post('ouser'), 'email' => post('oemail'));
	$pw = isset($_POST['opass']) && is_string($_POST['opass']) ? $_POST['opass'] : '';
	$pw2 = isset($_POST['opass2']) && is_string($_POST['opass2']) ? $_POST['opass2'] : '';
	$S['owner'] = $own;
	$view = 4;
	if (!preg_match('/^[A-Za-z0-9_.\-]{3,20}$/', $own['user'])) $error = 'The username needs 3 - 20 characters: letters, digits, _ . -';
	elseif (strcasecmp($own['user'], 'System') === 0) $error = 'The name System is reserved.';
	elseif (!filter_var($own['email'], FILTER_VALIDATE_EMAIL)) $error = 'The e-mail is not valid.';
	elseif (strlen($pw) < 10) $error = 'The password needs at least 10 characters.';
	elseif ($pw !== $pw2) $error = 'The two passwords are not the same.';
	elseif (!($c = db_open($e))) $error = 'No database connection: ' . h($e);
	else {
		// 1) everything that will be written must be writable
		foreach (array('backend/config.php', 'backend/mysql.php', 'cache') as $p)
			if (!is_writable("$ROOT/$p")) $error = "$p is not writable.";
		$cfgSrc = (string)@file_get_contents("$ROOT/backend/config.php");
		if (!preg_match('~^[A-Za-z0-9_./:\\ -]+$~', $ROOT)) $error = 'The folder path of the site has unusual characters: ' . h($ROOT);
		$mySrc = (string)@file_get_contents("$ROOT/backend/mysql.php");
		$site = $S['site'];
		$db = $S['db'];
		if ($error === '') {
			// 2) config.php: site values + new secrets
			$set = array('SITENAME' => $site['name'], 'SITEURL' => $site['url'], 'SITEEMAIL' => $site['email']);
			foreach ($set as $k => $v) {
				$n = cfg_set($cfgSrc, $k, $v);
				if ($n === null) { $error = "config.php: the line \$site_config['$k'] was not found."; break; }
				$cfgSrc = $n;
			}
		}
		if ($error === '') {
			foreach (array('CSRF_SECRET' => bin2hex(random_bytes(32)), 'passhash_salt' => rand_str(32)) as $k => $v)
				if (($n = cfg_set($cfgSrc, $k, $v)) !== null) $cfgSrc = $n;
			if ($site['lang'] !== '' && isset($cfg['default_language'])) {
				$lv = is_numeric($cfg['default_language']) ? (int)$site['lang'] : $site['lang'];
				if (($n = cfg_set($cfgSrc, 'default_language', $lv)) !== null) $cfgSrc = $n;
			}
			if (isset($cfg['INVITEONLY']) && in_array($site['reg'], array('open', 'invite'), true))
				if (($n = cfg_set($cfgSrc, 'INVITEONLY', $site['reg'] === 'invite')) !== null) $cfgSrc = $n;
			// 3) mysql.php: same form as the original, only the values change
			$vars = array('mysql_host' => $db['host'], 'mysql_user' => $db['user'], 'mysql_pass' => $db['pass'], 'mysql_db' => $db['name']);
			$newMy = $mySrc;
			foreach ($vars as $k => $v) {
				$re = '/^([ \t]*\$' . $k . '[ \t]*=[ \t]*)(.*?);/m';
				if (!preg_match($re, $newMy)) { $newMy = null; break; }
				$lit = var_export($v, true);
				$newMy = preg_replace_callback($re, function ($m) use ($lit) { return $m[1] . $lit . ';'; }, $newMy, 1);
			}
			if ($newMy === null)
				$newMy = "<?php\n// Database access - written by install.php on " . gmdate('Y-m-d H:i') . " UTC\n"
					. "if (basename((string)(\$_SERVER['SCRIPT_FILENAME'] ?? '')) === 'mysql.php') { http_response_code(403); exit; }\n"
					. "\$mysql_host = " . var_export($vars['mysql_host'], true) . ";\n\$mysql_user = " . var_export($vars['mysql_user'], true) . ";\n"
					. "\$mysql_pass = " . var_export($vars['mysql_pass'], true) . ";\n\$mysql_db = " . var_export($vars['mysql_db'], true) . ";\n";
		}
		if ($error === '') {
			// 4) owner account (+ new keys for System)
			$tables = db_tables($c);
			if (!in_array('users', $tables, true) || !in_array('groups', $tables, true)) $error = 'The tables users / groups are missing - import install.sql first.';
		}
		if ($error === '') {
			$groups = array();
			$r = $c->query("SELECT group_id, level FROM `groups` ORDER BY group_id");
			while ($r && ($g = $r->fetch_assoc())) $groups[(int)$g['group_id']] = (string)$g['level'];
			$ownerClass = 0;
			foreach ($groups as $id => $name) if (preg_match('/^(site\s*)?owner$/i', trim($name))) $ownerClass = $id;
			if (!$ownerClass) foreach ($groups as $id => $name) if (!preg_match('/system|bot/i', $name)) $ownerClass = max($ownerClass, $id);
			$ex = $c->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
			$ex->bind_param('ss', $own['user'], $own['email']);
			$ex->execute();
			if ((int)$ex->get_result()->fetch_row()[0] > 0) $error = 'A member with this username or e-mail already exists.';
		}
		if ($error === '') {
			$now = gmdate('Y-m-d H:i:s');
			$hash = password_hash($pw, PASSWORD_ARGON2ID, array('memory_cost' => 1 << 16, 'time_cost' => 4, 'threads' => 2));
			$langId = $site['lang'] !== '' ? $site['lang'] : (string)($cfg['default_language'] ?? '1');
			$vals = array('username' => $own['user'], 'password' => $hash, 'secret' => rand_str(20), 'passkey' => bin2hex(random_bytes(16)), 'email' => $own['email'],
				'status' => 'confirmed', 'added' => $now, 'last_login' => $now, 'last_access' => $now, 'class' => $ownerClass, 'enabled' => 'yes',
				'privacy' => 'normal', 'stylesheet' => (int)($cfg['default_theme'] ?? 1), 'language' => $langId, 'ip' => '', 'title' => '', 'invites' => 0);
			// only columns that exist; NOT NULL columns without a default get a neutral value
			$cols = array();
			$r = $c->query("SHOW COLUMNS FROM users");
			while ($r && ($col = $r->fetch_assoc())) $cols[$col['Field']] = $col;
			$ins = array();
			foreach ($cols as $f => $col) {
				if (strpos((string)$col['Extra'], 'auto_increment') !== false) continue;
				if (array_key_exists($f, $vals)) { $ins[$f] = $vals[$f]; continue; }
				if ($col['Null'] === 'NO' && $col['Default'] === null) {
					$t = strtolower($col['Type']);
					if (preg_match('/int|decimal|float|double|bit/', $t)) $ins[$f] = 0;
					elseif (preg_match('/^(datetime|timestamp)/', $t)) $ins[$f] = $now;
					elseif (preg_match('/^date/', $t)) $ins[$f] = gmdate('Y-m-d');
					elseif (preg_match("/^enum\\('([^']*)'/", $t, $m)) $ins[$f] = $m[1];
					else $ins[$f] = '';
				}
			}
			$sql = "INSERT INTO users (`" . implode("`,`", array_keys($ins)) . "`) VALUES (" . implode(",", array_fill(0, count($ins), "?")) . ")";
			$stm = $c->prepare($sql);
			if (!$stm) { $error = 'Owner account: ' . h($c->error); }
			else {
				$types = str_repeat('s', count($ins));
				$args = array_map('strval', array_values($ins));
				$stm->bind_param($types, ...$args);
				if (!$stm->execute()) $error = 'Owner account: ' . h($stm->error);
			}
		}
		if ($error === '') {
			// System account (sender of automatic messages): made when it is missing, never used to log in
			$sysClass = 0;
			foreach ($groups as $id => $name) if (preg_match('/^system$/i', trim($name))) $sysClass = $id;
			if (!$sysClass) $sysClass = max(array_keys($groups) ?: array($ownerClass));
			$r = $c->query("SELECT id FROM users WHERE username = 'System'");
			if (!$r || !$r->num_rows) {
				$sv = $vals;
				$sv['username'] = 'System';
				$sv['email'] = 'system@' . preg_replace('/^www\./', '', (string)parse_url($site['url'], PHP_URL_HOST));
				$sv['password'] = password_hash(bin2hex(random_bytes(24)), PASSWORD_ARGON2ID);
				$sv['class'] = $sysClass;
				$sv['last_login'] = $sv['last_access'] = $now;
				$sins = array();
				foreach ($ins as $f => $x) $sins[$f] = array_key_exists($f, $sv) ? $sv[$f] : $x;
				$stm = $c->prepare("INSERT INTO users (`" . implode("`,`", array_keys($sins)) . "`) VALUES (" . implode(",", array_fill(0, count($sins), "?")) . ")");
				if ($stm) { $a = array_map('strval', array_values($sins)); $stm->bind_param(str_repeat('s', count($a)), ...$a); $stm->execute(); }
			}
			if (isset($cols['passkey']) && isset($cols['secret']))
				$c->query("UPDATE users SET passkey = '" . bin2hex(random_bytes(16)) . "', secret = '" . rand_str(20) . "' WHERE username = 'System'");
			// placeholders of the package in the tables (site name, address, domain)
			$host = (string)parse_url($site['url'], PHP_URL_HOST);
			$ph = array('__TT_SITEURL__' => $site['url'], '__TT_DOMAIN__' => $host, '__TT_SITENAME__' => $site['name'], '__TT_ROOT__' => $ROOT);
			foreach (db_tables($c) as $tb) {
				$r = $c->query("SHOW COLUMNS FROM `" . str_replace('`', '', $tb) . "`");
				while ($r && ($col = $r->fetch_assoc())) {
					if (!preg_match('/char|text/i', $col['Type'])) continue;
					$cn = str_replace('`', '', $col['Field']);
					foreach ($ph as $k => $v) {
						$stm = $c->prepare("UPDATE `$tb` SET `$cn` = REPLACE(`$cn`, ?, ?) WHERE LOCATE(?, `$cn`) > 0");
						if ($stm) { $stm->bind_param('sss', $k, $v, $k); $stm->execute(); }
					}
				}
			}
			// panel overrides from the old site must not hide the new site values
			if (in_array('site_settings', $tables, true))
				$c->query("DELETE FROM site_settings WHERE skey IN ('SITENAME','SITEURL','SITEEMAIL')");
			// 5) write the files
			if (@file_put_contents("$ROOT/backend/config.php", $cfgSrc, LOCK_EX) === false) $error = 'config.php could not be written.';
			elseif (@file_put_contents("$ROOT/backend/mysql.php", $newMy, LOCK_EX) === false) $error = 'mysql.php could not be written.';
			opcache_drop("$ROOT/backend/config.php");
			opcache_drop("$ROOT/backend/mysql.php");
		}
		if ($error === '') {
			// 6) site name, address, domain and folder path in the listed files
			//    (the name without quotes / backslashes / $ / < > so no PHP or HTML string can break)
			$host = (string)parse_url($site['url'], PHP_URL_HOST);
			$safeName = trim(preg_replace('/[^\p{L}\p{N} .,:!?&()+_\-]/u', '', $site['name'])) ?: 'Tracker';
			$rootPath = rtrim(str_replace('\\', '/', $ROOT), '/');
			$changed = 0;
			foreach (preg_split('/\R/', read_protected($DOMF), -1, PREG_SPLIT_NO_EMPTY) as $rel) {
				$rel = trim(str_replace('\\', '/', $rel));
				if ($rel === '' || strpos($rel, '..') !== false || $rel[0] === '/') continue;
				$p = "$ROOT/$rel";
				if (!is_file($p) || !is_writable($p)) continue;
				$t = file_get_contents($p);
				$n = str_replace(array('__TT_SITEURL__', '__TT_DOMAIN__', '__TT_SITENAME__', '__TT_ROOT__'), array($site['url'], $host, $safeName, $rootPath), $t);
				if ($n !== $t && file_put_contents($p, $n) !== false) { $changed++; opcache_drop($p); }
			}
			// 7) data folders from config.php (torrents, nfo ...) must exist
			$nc = read_config($ROOT);
			foreach (array('torrent_dir', 'nfo_dir') as $k)
				if (!empty($nc[$k]) && is_string($nc[$k]) && $nc[$k][0] === '/' && strpos($nc[$k], '..') === false && strpos($nc[$k], '__TT_') === false && !is_dir($nc[$k]))
					@mkdir($nc[$k], 0755, true);
			// 8) lock, clean up, try to delete the installer
			file_put_contents($LOCK, json_encode(array('date' => gmdate('Y-m-d H:i'), 'owner' => $own['user'], 'site' => $site['url'])));
			@chmod("$ROOT/backend/mysql.php", 0640);
			foreach (glob("$ROOT/cache/.install_*") ?: array() as $f) @unlink($f);
			rrmdir("$ROOT/install");
			$done = array('site' => $site['url'], 'name' => $site['name'], 'owner' => $own['user'], 'db' => $db['name'], 'tables' => count(db_tables($c)), 'files' => $changed);
			$_SESSION = array();
			session_destroy();
			$done['self'] = @unlink(__FILE__);   // the page below is still shown from memory
			finish_page($done);
		}
	}
}

/* =====================================================================
   5. VIEWS
   ===================================================================== */

/** Finish page - shown in the same request as the installation (install.php may be gone already). */
function finish_page($d) {
	page(6, '', '', '', "<div class='big'><div class='ring'><i class='fa-solid fa-check'></i></div><h2>" . h($d['name']) . " is installed</h2><span class='hint'>The installer is locked (cache/install.lock) and can not be run again.</span></div>"
		. "<dl class='kv'><dt>Site address</dt><dd>" . h($d['site']) . "</dd><dt>Owner</dt><dd>" . h($d['owner']) . "</dd><dt>Database</dt><dd>" . h($d['db']) . " &middot; " . (int)$d['tables'] . " tables</dd>"
		. "<dt>Written</dt><dd><code>backend/mysql.php</code> <code>backend/config.php</code>" . ($d['files'] ? " + " . (int)$d['files'] . " files with the new domain" : "") . "</dd></dl>"
		. ($d['self'] ? "<div class='note ok' style='margin-top:18px'><i class='fa-solid fa-circle-check ok'></i><div><b>install.php was deleted</b> - the site is open.</div></div>"
			: "<div class='note warn' style='margin-top:18px'><i class='fa-solid fa-trash-can warn'></i><div><b>Last step: delete install.php</b><br>The site stays closed while <code>install.php</code> is in the web folder. Your hosting did not allow the installer to delete itself - delete it by FTP or in the File manager.</div></div>")
		. "<div class='sec'>Next</div><div class='chk'><div class='row'><i class='fa-solid fa-key' style='color:var(--ac)'></i><b>API keys</b><small>backend/config.php</small></div>"
		. "<div class='row'><i class='fa-solid fa-clock-rotate-left' style='color:var(--ac)'></i><b>Cron for the cleanup</b><small>backend/cron-cleanup.php</small></div></div>",
		"<a class='btn g' href='" . h(rtrim($d['site'], '/')) . "/index.php'><i class='fa-solid fa-house'></i> Open the site</a>");
}

$v = $view;

if ($v === 1) {
	$rows = '';
	foreach ($req as $r)
		$rows .= "<div class='row'><i class='{$r[0]} {$r[3]}'></i><b>" . h($r[1]) . "</b><small>" . h($r[2]) . "</small><i class='fa-solid " . ($r[3] === 'ok' ? 'fa-circle-check' : ($r[3] === 'warn' ? 'fa-triangle-exclamation' : 'fa-circle-xmark')) . " {$r[3]}'></i></div>";
	$wr = '';
	foreach ($writable as $r)
		$wr .= "<div class='row'><i class='{$r[0]} {$r[2]}'></i><b>" . h($r[1]) . "</b><small>" . ($r[3] ? ($r[2] === 'ok' ? 'writable' : 'not writable') : 'missing') . "</small><i class='fa-solid " . ($r[2] === 'ok' ? 'fa-circle-check' : ($r[2] === 'warn' ? 'fa-triangle-exclamation' : 'fa-circle-xmark')) . " {$r[2]}'></i></div>";
	$warn = array();
	foreach ($req as $r) if ($r[3] === 'warn') $warn[] = $r[1];
	$body = '';
	$body .= "<div class='sec' style='margin-top:0'>PHP</div><div class='chk'>$rows</div><div class='sec'>Files and folders that must be writable</div><div class='chk'>$wr</div>";
	if (!is_file($SQLF)) $body .= "<div class='note bad' style='margin-top:14px'><i class='fa-solid fa-circle-xmark bad'></i><div><b>install/install.sql.php is missing.</b> Unpack the whole package into the web folder.</div></div>";
	if (!$htaOk) $body .= "<div class='note bad' style='margin-top:14px'><i class='fa-solid fa-circle-xmark bad'></i><div><b>.htaccess is missing or empty.</b> Upload the <code>.htaccess</code> file of the package into the web folder (next to <code>index.php</code>). Some FTP programs and file managers hide or skip files that start with a dot - turn on \"show hidden files\".</div></div>";
	// Live test of URL rewriting, done by the browser: GET index.php must be
	// redirected (301) to / by the .htaccess rules. If no redirect comes back,
	// mod_rewrite is off or .htaccess is ignored (AllowOverride None).
	$body .= "<div class='sec'>Web server</div><div class='chk'><div class='row'><i class='fa-solid fa-shuffle' id='rwi'></i><b>URL rewriting (mod_rewrite)</b><small id='rwtxt'>testing...</small><i class='fa-solid fa-spinner fa-spin' id='rwico'></i></div></div><div id='rwnote'></div>"
		. "<script>
document.addEventListener('DOMContentLoaded',function(){var t=document.getElementById('rwtxt'),ic=document.getElementById('rwico'),ri=document.getElementById('rwi'),nb=document.getElementById('nextbtn');
function res(ok){t.textContent=ok?'working':'not working';ic.className='fa-solid '+(ok?'fa-circle-check ok':'fa-circle-xmark bad');ri.className='fa-solid fa-shuffle '+(ok?'ok':'bad');
if(!ok){if(nb)nb.disabled=true;document.getElementById('rwnote').innerHTML=\"<div class='note bad' style='margin-top:14px'><i class='fa-solid fa-circle-xmark bad'></i><div><b>URL rewriting does not work.</b> Apache <code>mod_rewrite</code> must be enabled and <code>.htaccess</code> files must be allowed (<code>AllowOverride All</code>). The tracker must be installed in the root of the domain, not in a subfolder. Without this every page shows &quot;File not found&quot;.</div></div>\";}}
fetch('index.php?tt_rwtest=1',{redirect:'manual',credentials:'same-origin',cache:'no-store'}).then(function(r){res(r.type==='opaqueredirect');}).catch(function(){res(false);});
});
</script>";
	if ($warn) $body .= "<div class='note warn' style='margin-top:14px'><i class='fa-solid fa-triangle-exclamation warn'></i><div>Optional: " . h(implode(', ', $warn)) . " - the site works, but some parts (IMDb / TMDB data, trailers, pictures, compression) need them.</div></div>";
	$foot = "<a class='btn' href='install.php?step=1'><i class='fa-solid fa-rotate'></i> Check again</a>"
		. "<form method='post' style='margin-left:auto'>" . csrf_field() . "<input type='hidden' name='action' value='req'><button class='btn p' id='nextbtn'" . ($reqFail ? " disabled" : "") . ">Next <i class='fa-solid fa-arrow-right'></i></button></form>";
	page(1, 'Step 1 &middot; Requirements', 'The server is checked before anything is written', 'fa-list-check', $body, $foot, err_note($error));
}

if ($v === 2) {
	$d = $S['db'] ?? array('host' => 'localhost', 'port' => 0, 'name' => '', 'user' => '', 'pass' => '');
	$state = $S['db_state'] ?? '';
	$body = "<form method='post' id='dbf'>" . csrf_field() . "<input type='hidden' name='action' value='dbtest'><div class='grid'>"
		. "<div class='f'><label>Database host</label><div class='in'><i class='fa-solid fa-server'></i><input name='host' value='" . h($d['host']) . "' required></div></div>"
		. "<div class='f'><label>Database name</label><div class='in'><i class='fa-solid fa-database'></i><input name='name' value='" . h($d['name']) . "' required></div></div>"
		. "<div class='f'><label>Database user</label><div class='in'><i class='fa-solid fa-user'></i><input name='user' value='" . h($d['user']) . "' autocomplete='off' required></div></div>"
		. "<div class='f'><label>Database password</label><div class='in'><i class='fa-solid fa-lock'></i><input type='password' name='pass' value='" . h($d['pass']) . "' autocomplete='new-password'><button type='button' class='eye'><i class='fa-regular fa-eye'></i></button></div></div>"
		. "<div class='f w2' style='align-items:flex-end'><button class='btn'><i class='fa-solid fa-plug'></i> Test connection</button></div></div></form>";
	if ($state === 'empty' || $state === 'importing' || $state === 'imported')
		$body .= "<div class='note ok' style='margin-top:16px'><i class='fa-solid fa-circle-check ok'></i><div><b>Connected</b> to " . h($S['db_ver'] ?? '') . " &middot; " . ($state === 'imported' ? (int)($S['db_tables'] ?? 0) . " tables of the tracker found" : "the database is empty") . " &middot; utf8mb4</div></div>";
	if ($state === 'empty' || $state === 'importing') {
		$body .= "<div class='sec'>Import of the tables</div><div class='bar'><span id='bar'></span></div><div class='log' id='log'>Press &quot;Import and continue&quot;.</div>"
			. "<script>
document.addEventListener('DOMContentLoaded',function(){var btn=document.getElementById('imp'),bar=document.getElementById('bar'),log=document.getElementById('log'),tok=" . json_encode($_SESSION['csrf']) . ",seen={};
btn.addEventListener('click',function(){btn.disabled=true;log.innerHTML='';next();});
function next(){var fd=new FormData();fd.append('action','import');fd.append('csrf',tok);
fetch('install.php',{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(d){
if(!d.ok){log.innerHTML+='<span style=\"color:#e5534b\">'+(d.error||'Error')+'</span><br>';btn.disabled=false;return;}
bar.style.width=d.pct+'%';d.log.forEach(function(l){if(!seen[l]){seen[l]=1;log.innerHTML+='<b>&#10003;</b> '+l.replace(/</g,'&lt;')+'<br>';}});log.scrollTop=log.scrollHeight;
if(d.done){log.innerHTML+='<b>&#10003; '+d.tables+' tables ready</b>';setTimeout(function(){location.href='install.php?step=3';},700);}else next();
}).catch(function(){log.innerHTML+='<span style=\"color:#e5534b\">Connection problem - press the button again.</span><br>';btn.disabled=false;});}
});
</script>";
	}
	if ($state === 'imported')
		$body .= "<div class='note' style='margin-top:4px'><i class='fa-solid fa-circle-info'></i><div>The tables are already there (the import was finished before). Continue with the site settings.</div></div>";
	$foot = "<a class='btn' href='install.php?step=1'><i class='fa-solid fa-arrow-left'></i> Back</a>";
	if ($state === 'empty' || $state === 'importing')
		$foot .= "<button class='btn p' id='imp' type='button'>Import and continue <i class='fa-solid fa-arrow-right'></i></button>";
	elseif ($state === 'imported')
		$foot .= "<form method='post' style='margin-left:auto'>" . csrf_field() . "<input type='hidden' name='action' value='dbnext'><button class='btn p'>Next <i class='fa-solid fa-arrow-right'></i></button></form>";
	page(2, 'Step 2 &middot; Database', 'Create an empty database and a database user in your hosting panel first (CWP / cPanel / Plesk)', 'fa-database', $body, $foot, err_note($error));
}

if ($v === 3) {
	$s = $S['site'] ?? array('name' => '', 'url' => detect_url(), 'email' => 'noreply@' . preg_replace('/^www\./', '', (string)parse_url(detect_url(), PHP_URL_HOST)), 'lang' => '', 'reg' => '');
	$langs = '';
	if ($c = db_open($e)) {
		$r = $c->query("SELECT * FROM languages ORDER BY id");
		while ($r && ($l = $r->fetch_assoc())) {
			$val = is_numeric($cfg['default_language'] ?? '1') ? (string)$l['id'] : (string)($l['uri'] ?? $l['id']);
			$sel = ($s['lang'] !== '' ? $s['lang'] === $val : (string)($cfg['default_language'] ?? '') === $val) ? ' selected' : '';
			$langs .= "<option value='" . h($val) . "'$sel>" . h($l['name'] ?? $val) . "</option>";
		}
	}
	$body = "<form method='post' id='sf'>" . csrf_field() . "<input type='hidden' name='action' value='site'><div class='grid'>"
		. "<div class='f'><label>Site name</label><div class='in'><i class='fa-solid fa-signature'></i><input name='sitename' value='" . h($s['name']) . "' maxlength='60' required autofocus></div></div>"
		. "<div class='f'><label>Site address (found automatically)</label><div class='in'><i class='fa-solid fa-link'></i><input name='siteurl' value='" . h($s['url']) . "' required></div></div>"
		. "<div class='f'><label>Site e-mail</label><div class='in'><i class='fa-solid fa-at'></i><input name='siteemail' type='email' value='" . h($s['email']) . "' required></div></div>"
		. ($langs !== '' ? "<div class='f'><label>Default language</label><div class='in'><i class='fa-solid fa-language'></i><select name='lang'>$langs</select></div></div>" : "<input type='hidden' name='lang' value=''>")
		. (isset($cfg['INVITEONLY']) ? "<div class='f'><label>Registration</label><div class='in'><i class='fa-solid fa-user-plus'></i><select name='reg'><option value='invite'" . (($s['reg'] ?: (!empty($cfg['INVITEONLY']) ? 'invite' : 'open')) === 'invite' ? ' selected' : '') . ">Invite only</option><option value='open'" . (($s['reg'] ?: (!empty($cfg['INVITEONLY']) ? 'invite' : 'open')) === 'open' ? ' selected' : '') . ">Open registration</option></select></div></div>" : "<input type='hidden' name='reg' value=''>")
		. "<div class='f w2'><span class='hint'>The announce address is made from the site address (<code>/announce.php</code>). Keys for OMDb / TMDB / YouTube / SMTP stay empty - add them later in backend/config.php. Everything else can be changed later in Admin CP &rarr; Site settings.</span></div>"
		. "</div></form>";
	page(3, 'Step 3 &middot; Site', 'Written to backend/config.php', 'fa-globe', $body,
		"<a class='btn' href='install.php?step=2'><i class='fa-solid fa-arrow-left'></i> Back</a><button class='btn p' form='sf'>Next <i class='fa-solid fa-arrow-right'></i></button>", err_note($error));
}

if ($v === 4) {
	$o = $S['owner'] ?? array('user' => '', 'email' => $S['site']['email'] ?? '');
	$body = "<form method='post' id='of'>" . csrf_field() . "<input type='hidden' name='action' value='install'><div class='grid'>"
		. "<div class='f'><label>Username</label><div class='in'><i class='fa-solid fa-user'></i><input name='ouser' value='" . h($o['user']) . "' maxlength='20' pattern='[A-Za-z0-9_.\\-]{3,20}' required autofocus></div></div>"
		. "<div class='f'><label>E-mail</label><div class='in'><i class='fa-solid fa-envelope'></i><input name='oemail' type='email' value='" . h($o['email']) . "' required></div></div>"
		. "<div class='f'><label>Password (at least 10 characters)</label><div class='in'><i class='fa-solid fa-lock'></i><input id='pw' type='password' name='opass' minlength='10' autocomplete='new-password' required><button type='button' class='eye'><i class='fa-regular fa-eye'></i></button></div><div class='meter'><span></span><span></span><span></span><span></span></div><span class='hint' id='pwtxt'>Argon2id</span></div>"
		. "<div class='f'><label>Repeat password</label><div class='in'><i class='fa-solid fa-lock'></i><input type='password' name='opass2' minlength='10' autocomplete='new-password' required><button type='button' class='eye'><i class='fa-regular fa-eye'></i></button></div></div>"
		. "</div></form><div class='note' style='margin:16px 0 0'><i class='fa-solid fa-circle-info'></i><div>The account gets the highest staff class (Owner). The system account <b>System</b> (sends automatic messages) gets a new passkey and secret. When you press Install, backend/mysql.php and backend/config.php are written and the installer locks itself.</div></div>";
	page(4, 'Step 4 &middot; Owner account', 'The first member, with every right', 'fa-user-shield', $body,
		"<a class='btn' href='install.php?step=3'><i class='fa-solid fa-arrow-left'></i> Back</a><button class='btn p' form='of'>Install <i class='fa-solid fa-bolt'></i></button>", err_note($error));
}
