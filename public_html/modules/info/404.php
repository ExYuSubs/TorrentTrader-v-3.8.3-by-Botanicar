<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - 404 page      #
#================================#
#
#  modules/info/404.php - "404 File not found" page (25.11.2026)
#   - big Font Awesome icon in the middle with pulsing rings around it
#   - "404 FILE NOT FOUND", the address that was asked for, buttons
#     Home / Back / Search
#   - colours from the theme variables (follows the dark / light switch);
#     no font definitions - the theme fonts are used
#   - multi-language through tt_t() (keys in languages/*_extras.php)
#
#  Works in two ways:
#   1. included by core/router.php when a page does not exist:
#        require ROOT_DIR . '/modules/info/404.php'; exit;
#   2. as Apache error page (.htaccess):  ErrorDocument 404 /404.php
#      (route '404' => 'modules/info/404.php' in core/routes.php)
#

// Torrent clients (announce / scrape) can not read HTML: answer them with a
// bencoded failure, so the client shows a clear message instead of
// "Could not parse bencoded data".
$tt404_uri = (string)($_SERVER['REDIRECT_URL'] ?? ($_SERVER['REQUEST_URI'] ?? ''));
if (isset($_GET['info_hash']) || isset($_GET['peer_id']) || preg_match('#/(announce|scrape)(\.php)?(/|\?|$)#i', $tt404_uri)) {
	$msg = 'Tracker URL not found (404) - re-download the .torrent file';
	if (!headers_sent()) {
		header('HTTP/1.1 200 OK');
		header('Content-Type: text/plain');
		header('Pragma: no-cache');
	}
	echo 'd14:failure reason' . strlen($msg) . ':' . $msg . 'e';
	exit;
}

if (!function_exists('dbconn')) {
	$root = defined('ROOT_DIR') ? ROOT_DIR : dirname(__DIR__, 2);
	chdir($root);
	require_once($root . "/backend/functions.php");
}
if (!isset($GLOBALS["DBconnector"]) || !($GLOBALS["DBconnector"] instanceof mysqli))
	dbconn();

// the real HTTP status, so search engines do not index missing pages
if (!headers_sent())
	header((($_SERVER['SERVER_PROTOCOL'] ?? '') === 'HTTP/2.0' ? 'HTTP/2.0' : 'HTTP/1.1') . ' 404 Not Found');

$asked = (string)($_SERVER['REDIRECT_URL'] ?? ($_SERVER['REQUEST_URI'] ?? ''));
$asked = mb_substr(strtok($asked, '?') ?: '/', 0, 200);

stdhead(tt_t("E404_TITLE", "File not found"));
?>
<style>
.e404{min-height:62vh;display:flex;align-items:center;justify-content:center;padding:40px 16px;text-align:center}
.e404-box{max-width:620px;width:100%;display:flex;flex-direction:column;align-items:center;gap:18px}
.e404-ring{--e404-c:var(--accent,#4c9be8);position:relative;width:210px;height:210px;display:flex;align-items:center;justify-content:center;margin-bottom:10px}
.e404-ring::before,.e404-ring::after,.e404-ring span{content:"";position:absolute;inset:0;border-radius:50%;border:3px solid var(--e404-c);opacity:0;animation:e404-pulse 2.7s ease-out infinite}
.e404-ring::after{animation-delay:.9s}
.e404-ring span{animation-delay:1.8s}
.e404-core{position:relative;z-index:1;width:150px;height:150px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:var(--surface,#232323);border:2px solid var(--e404-c);box-shadow:0 0 0 8px color-mix(in srgb,var(--e404-c) 14%,transparent),0 12px 40px rgba(0,0,0,.35)}
.e404-core i{font-size:72px;color:var(--e404-c);animation:e404-float 3.2s ease-in-out infinite}
.e404-code{margin:0;color:var(--e404-c);letter-spacing:.08em;line-height:1}
.e404-label{margin:0;text-transform:uppercase;letter-spacing:.3em;opacity:.9}
.e404-text{margin:0;opacity:.8;line-height:1.6}
.e404-url{display:inline-block;max-width:100%;overflow-wrap:anywhere;padding:4px 12px;border-radius:999px;border:1px solid var(--border,#3a3a3a);background:var(--surface-2,#2c2c2c);opacity:.85}
.e404-actions{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:6px}
.e404-btn{display:inline-flex;align-items:center;gap:8px;padding:10px 18px;border-radius:999px;border:1px solid var(--border,#3a3a3a);background:var(--surface-2,#2c2c2c);color:inherit;text-decoration:none !important;transition:transform .15s ease,border-color .15s ease}
.e404-btn:hover{transform:translateY(-2px);border-color:var(--accent,#4c9be8)}
.e404-btn.is-primary{background:var(--accent,#4c9be8);border-color:var(--accent,#4c9be8);color:#fff !important}
@keyframes e404-pulse{0%{transform:scale(.72);opacity:.75}100%{transform:scale(1.35);opacity:0}}
@keyframes e404-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}
@media (prefers-reduced-motion:reduce){.e404-ring::before,.e404-ring::after,.e404-ring span,.e404-core i{animation:none}.e404-ring::before{opacity:.35;transform:scale(1.1)}}
</style>

<div class="e404" role="main">
	<div class="e404-box">
		<div class="e404-ring" aria-hidden="true">
			<span></span>
			<div class="e404-core"><i class="fa-solid fa-file-circle-xmark"></i></div>
		</div>
		<h1 class="e404-code">404</h1>
		<h2 class="e404-label"><?php echo tt_h(tt_t("E404_FILE_NOT_FOUND", "File not found")); ?></h2>
		<p class="e404-text"><?php echo tt_h(tt_t("E404_TEXT", "The page you are looking for does not exist, was moved or the address is wrong.")); ?></p>
		<span class="e404-url"><i class="fa-solid fa-link"></i> <?php echo tt_h($asked); ?></span>
		<div class="e404-actions">
			<a class="e404-btn is-primary" href="index.php"><i class="fa-solid fa-house"></i> <?php echo tt_h(tt_t("E404_HOME", "Home")); ?></a>
			<a class="e404-btn" href="javascript:history.back()"><i class="fa-solid fa-arrow-left"></i> <?php echo tt_h(tt_t("E404_BACK", "Back")); ?></a>
			<?php if (!empty($GLOBALS['CURUSER'])): ?>
			<a class="e404-btn" href="torrents.php"><i class="fa-solid fa-magnifying-glass"></i> <?php echo tt_h(tt_t("E404_BROWSE", "Browse torrents")); ?></a>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php
stdfoot();
exit;
