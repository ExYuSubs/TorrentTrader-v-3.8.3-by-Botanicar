<?php defined('ROOT_DIR') || define('ROOT_DIR', dirname(__DIR__, 2));

#================================#
#       TorrentTrader 3.8.3      #
#  http://torrenttrader.uk       #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by MicroMonkey, #
#       Coco, Botanicar          #
#================================#
#
#  Security / multi-language round (25.11.2026):
#   - ACCESS: every action has a minimum user class ($ACP_ACL below, can be
#     changed in config.php with $site_config['ADMINCP_ACL']). Before, every
#     staff member with control_panel=yes could open EVERY action by typing
#     the URL (e.g. an Uploader could edit user groups and give himself rights).
#   - CSRF: every POST and every link that changes data (delete, clear,
#     force clean...) needs the csrf_token (backend/functions.php, tt_csrf_*)
#   - SQL injection fixed: groups update, news add/edit, categories, seedbonus
#     (extract($_POST) could overwrite any variable), invites, theme add ...
#   - XSS fixed: torrent names, search words, SQL error log, site log,
#     report subjects, user search "referer", pager links of the user search
#   - staff can disable / delete / warn only members of a LOWER class
#   - forum delete removed posts of the wrong topic (data loss) - fixed
#   - rules editor never saved (wrong save flag) - fixed
#   - theme folder name is checked (it is used in require_once)
#   - Camelot Mailer folder gets an .htaccess (the address list was public)
#   - all phrases go through T_() / tt_t() (English fallback, keys in languages/)
#
#  27.11.2026: Owner panel - new link "Site settings" (site-settings.php).
#  28.11.2026: Owner panel - new link "Text repair" (text-repair.php).
#  28.11.2026: every admincp.php?action=... page has a "Back to Admin CP" button at the top;
#              the full icon menu is shown only on the start page of the panel.
#  28.11.2026: Peers list - new look; the Peer-ID shows the client and its version
#              ("-UT2210-" = µTorrent 2.2.1), the random bytes as short hex (no more   signs).
#  28.11.2026: "Forum manager" opens the new forum-manager.php (forum v2) when it is installed.
#

require_once ("backend/functions.php");
require_once ("backend/bbcode.php");
dbconn(false);
loggedinonly();

if (!$CURUSER || $CURUSER["control_panel"] != "yes")
	show_error_msg(T_("ERROR"), T_("SORRY_NO_RIGHTS_TO_ACCESS"), 1);

$action = is_string($_REQUEST["action"] ?? null) ? trim($_REQUEST["action"]) : '';
$do     = is_string($_REQUEST["do"] ?? null) ? trim($_REQUEST["do"]) : '';

#======================================================================#
#  ACCESS CONTROL - minimum user class for every action
#  (same levels as the panels in navmenu()). Unknown action = ADMINCP_DEFAULT_CLASS.
#  Change single values in config.php, e.g.:
#     $site_config['ADMINCP_ACL'] = array('peers' => 6, 'massmail' => 11);
#======================================================================#
$ACP_ACL = array(
	// Owner / Team leader / Administrator panels
	'groups' => 8, 'style' => 8, 'blocks' => 8, 'categories' => 8, 'massmail' => 8,
	'invites' => 9, 'sqlerr' => 8, 'rules' => 8, 'users' => 8, 'seedbonus' => 8,
	'censor' => 8, 'torrentlangs' => 8, 'languages' => 8, 'mass2' => 8, 'globaltheme' => 8,
	'privacylevel' => 8, 'sitelog' => 8, 'clearstaffshoutbox' => 8, 'usersearch' => 8,
	'messagespy' => 8, 'masspm' => 8, 'polls' => 8, 'emailbans' => 8, 'ipbans' => 8,
	'news' => 8, 'whoswhere' => 8, 'torrentmanage' => 8, 'disabled' => 8, 'forum' => 8,
	'invited' => 8, 'pendinginvite' => 8, 'adduser' => 8, 'clearmainshoutbox' => 8,
	'clearshoutbox' => 8, 'forceclean' => 8, 'confirmreg' => 8, 'backups' => 8, 'free' => 8,
	// Super moderator panel
	'bannedtorrents' => 7, 'lastcomm' => 7, 'warned' => 7, 'peers' => 7, 'punished' => 7,
	'freetorrents' => 7, 'avatars' => 7, 'hnr' => 7, 'cheats' => 7,
	// Moderator panel
	'reports' => 6, 'duplicateips' => 6,
	// Uploader panel
	'searched' => 5,
);
if (!empty($site_config['ADMINCP_ACL']) && is_array($site_config['ADMINCP_ACL']))
	$ACP_ACL = array_merge($ACP_ACL, array_map('intval', $site_config['ADMINCP_ACL']));

if ($action !== '') {
	$acp_need = $ACP_ACL[$action] ?? (int)tt_cfg('ADMINCP_DEFAULT_CLASS', 8);
	if (get_user_class() < $acp_need)
		show_error_msg(T_("ERROR"), T_("SORRY_NO_RIGHTS_TO_ACCESS"), 1);
}

// CSRF: every POST to the admin panel needs the token (forms get it automatically)
if ($_SERVER['REQUEST_METHOD'] === 'POST')
	tt_csrf_require();

// ===| Safe helpers: no fatal error when a query failed (result null/false) |===
function admin_is_res($res) { return $res instanceof mysqli_result; }
function admin_fetch_assoc($res)  { return admin_is_res($res) ? mysqli_fetch_assoc($res)  : false; }
function admin_fetch_array($res)  { return admin_is_res($res) ? mysqli_fetch_array($res)  : false; }
function admin_fetch_row($res)    { return admin_is_res($res) ? mysqli_fetch_row($res)    : false; }
function admin_fetch_object($res) { return admin_is_res($res) ? mysqli_fetch_object($res) : false; }
function admin_num_rows($res)     { return admin_is_res($res) ? mysqli_num_rows($res)     : 0; }
function admin_free_result($res)  { if (admin_is_res($res)) mysqli_free_result($res); }
// replacement for mysqli_result() (that function never existed in PHP)
function admin_result($res, $row = 0, $field = 0)
{
	if (!admin_is_res($res) || !mysqli_data_seek($res, (int)$row)) return false;
	$r = mysqli_fetch_array($res);
	return isset($r[$field]) ? $r[$field] : false;
}
function admin_table_exists($table)
{
	static $cache = array();
	if (isset($cache[$table])) return $cache[$table];
	$t = mysqli_real_escape_string($GLOBALS["DBconnector"], $table);
	try {
		$r = @mysqli_query($GLOBALS["DBconnector"], "SHOW TABLES LIKE '" . $t . "'");
	} catch (Throwable $e) {
		$r = false;
	}
	return $cache[$table] = ($r && mysqli_num_rows($r) > 0);
}
function admin_column_exists($table, $column)
{
	static $cache = array();
	$k = $table . '.' . $column;
	if (isset($cache[$k])) return $cache[$k];
	if (!admin_table_exists($table)) return $cache[$k] = false;
	$t = str_replace('`', '', $table);
	$c = mysqli_real_escape_string($GLOBALS["DBconnector"], $column);
	try {
		$r = @mysqli_query($GLOBALS["DBconnector"], "SHOW COLUMNS FROM `" . $t . "` LIKE '" . $c . "'");
	} catch (Throwable $e) {
		$r = false;
	}
	return $cache[$k] = ($r && mysqli_num_rows($r) > 0);
}

// replacement for get_row_count(): no fatal error when the table does not exist or the query failed
function admin_row_count($table, $suffix = "")
{
	if (!admin_table_exists($table)) return 0;
	$t = str_replace('`', '', $table);
	try {
		$r = @mysqli_query($GLOBALS["DBconnector"], "SELECT COUNT(*) FROM `" . $t . "` " . $suffix);
	} catch (Throwable $e) {
		return 0;
	}
	if (!($r instanceof mysqli_result)) return 0;
	$row = mysqli_fetch_row($r);
	return $row ? (int)$row[0] : 0;
}

// runs a query and returns true/false instead of throwing (duplicate keys etc.)
function admin_try_query($sql)
{
	$GLOBALS['acp_errno'] = 0;
	try {
		$r = SQL_Query_exec($sql);
		if (!$r) $GLOBALS['acp_errno'] = mysqli_errno($GLOBALS["DBconnector"]);
		return (bool)$r;
	} catch (Throwable $e) {
		$GLOBALS['acp_errno'] = (int)$e->getCode();
		return false;
	}
}

// creates the seedbonus table if it does not exist (admincp.php?action=seedbonus crashed without it)
function admin_ensure_seedbonus()
{
	if (admin_table_exists("seedbonus")) return;
	try {
		@mysqli_query($GLOBALS["DBconnector"], "CREATE TABLE IF NOT EXISTS `seedbonus` (
			`id` int(10) unsigned NOT NULL AUTO_INCREMENT,
			`title` varchar(255) NOT NULL DEFAULT '',
			`descr` text,
			`cost` decimal(10,1) NOT NULL DEFAULT '0.0',
			`value` bigint(20) NOT NULL DEFAULT '0',
			`type` enum('invite','traffic','other') NOT NULL DEFAULT 'other',
			PRIMARY KEY (`id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
	} catch (Throwable $e) {}
}

// ===| Small helpers used by many pages below |===

/** Stops with "no rights". */
function acp_deny()
{
	show_error_msg(T_("ERROR"), T_("SORRY_NO_RIGHTS_TO_ACCESS"), 1);
}

/** Stops unless the request is a POST (data may only be changed by POST or a link with token). */
function acp_need_post()
{
	if ($_SERVER['REQUEST_METHOD'] !== 'POST') acp_deny();
}

/** Stops unless the current user has at least this class. */
function acp_need_class($min)
{
	if (get_user_class() < (int)$min) acp_deny();
}

/** Positive whole numbers from an array (checkbox lists). */
function acp_int_list($arr)
{
	$out = array();
	foreach ((array)$arr as $v)
		if (is_valid_id((string)$v)) $out[(int)$v] = (int)$v;
	return array_values($out);
}

/** Keeps only users with a LOWER class than the current user (and never himself). */
function acp_lower_ids($ids)
{
	global $CURUSER;
	$ids = acp_int_list($ids);
	if (!$ids) return array();
	$out = array();
	$res = SQL_Query_exec("SELECT id FROM users WHERE id IN (" . implode(",", $ids) . ") AND class < " . (int)get_user_class() . " AND id != " . (int)$CURUSER["id"]);
	while ($r = admin_fetch_row($res)) $out[] = (int)$r[0];
	return $out;
}

/** yes / no only. */
function acp_yesno($v)
{
	return ($v === 'yes') ? 'yes' : 'no';
}

/** Green / red icon for yes / no values. */
function acp_yn($v)
{
	return ($v == "yes")
		? "<i class='fa-solid fa-circle-check admin-status-icon admin-yes' aria-hidden='true' title='" . tt_h(T_("YES")) . "'></i>"
		: "<i class='fa-solid fa-circle-xmark admin-status-icon admin-no' aria-hidden='true' title='" . tt_h(T_("NO")) . "'></i>";
}

/** Coloured "Yes" / "No" text. */
function acp_yn_text($yes, $goodWhenYes = true)
{
	$good = $goodWhenYes ? $yes : !$yes;
	return "<b class='" . ($good ? "acp-good" : "acp-bad") . "'>" . tt_h($yes ? T_("YES") : T_("NO")) . "</b>";
}

/** onclick="return confirm(...)" with a safely escaped message. */
function acp_confirm($msg)
{
	return " onclick=\"return confirm(" . tt_h(json_encode((string)$msg)) . ");\"";
}

/** Link to a member profile with the class colour. */
function acp_user_link($id, $username)
{
	if ((string)$username === '')
		return "<i>" . tt_h(tt_t("ACP_DELETED_USER", "Deleted")) . "</i>";
	return "<a href='account-details.php?id=" . (int)$id . "'><b>" . class_user($username) . "</b></a>";
}

/** Date in the user time zone ("---" for empty dates). */
function acp_date($dt, $fmt = "d.M.Y H:i")
{
	if (!$dt || $dt == "0000-00-00 00:00:00") return "---";
	return date($fmt, utc_to_tz_time($dt));
}

/** "3 days ago" */
function acp_ago($dt)
{
	if (!$dt || $dt == "0000-00-00 00:00:00") return "---";
	return sprintf(tt_t("ACP_TIME_AGO", "%s ago"), get_elapsed_time(sql_timestamp_to_unix_timestamp($dt)));
}

/** Coloured ratio. */
function acp_ratio($up, $down, $dec = 2)
{
	if ($down > 0) {
		$r = number_format($up / $down, $dec);
		return "<span style='color:" . get_ratio_color($r) . "'><b>$r</b></span>";
	}
	return ($up > 0) ? tt_h(tt_t("ACP_RATIO_INF", "Inf.")) : "---";
}

/** Small centred info line. */
function acp_note($html)
{
	return "<div class='acp-note'>" . $html . "</div>";
}

/** Theme folder name: only letters, digits, space, _ . - and the folder must have header.php */
function acp_valid_theme_dir($uri)
{
	$uri = (string)$uri;
	return $uri !== '' && strpos($uri, '..') === false && preg_match('/^[A-Za-z0-9 _.\-]+$/', $uri) === 1 && is_file("themes/$uri/header.php");
}

/** Category icon: fa-xxx only. */
function acp_valid_fa_icon($s)
{
	return preg_match('/^fa-[a-z0-9-]{1,45}$/', (string)$s) === 1;
}

/** Colour: #rgb or #rrggbb only. */
function acp_valid_color($s)
{
	return preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', (string)$s) === 1;
}

function admin_assets()
{
	static $done = false;
	if ($done) return;
	$done = true;

	// Font Awesome icons instead of images (no PNG/GIF needed for the admin UI)
	echo <<<'CSS'
<style>
@import url("https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css");
/* 29.11.2026: --accent of the dark theme is the panel colour (#16274a), so icons and
   links of the panel use --link and buttons use their own --acp-primary */
:root{--acp-primary:#3a6bc4}
.admin-panel{margin:18px 0;padding:4px 10px 10px;border:1px solid var(--border,#3a3a3a);border-radius:var(--radius,8px)}
.admin-panel-title{font-size:13px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;margin:6px 0 0 4px}
.admin-menu{width:100%;border-collapse:separate;border-spacing:14px;table-layout:fixed}
.admin-menu td{text-align:center;vertical-align:top;padding:0}
.admin-menu a{--c:hsl(var(--h,210) 75% 62%);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;min-height:112px;padding:18px 10px;background:var(--surface,#232323);border:1px solid var(--border,#3a3a3a);border-radius:var(--radius,8px);text-decoration:none !important;color:var(--c);transition:background-color .15s ease,border-color .15s ease,transform .15s ease,box-shadow .15s ease}
:root[data-theme="light"] .admin-menu a{--c:hsl(var(--h,210) 70% 40%)}
.admin-menu a:hover,.admin-menu a:focus{background:var(--surface-2,#2c2c2c);border-color:var(--c);transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,.35)}
.admin-menu .admin-icon{font-size:48px;line-height:1;color:var(--c) !important}
.admin-menu .admin-label{font-size:12.5px;font-weight:600;line-height:1.3;color:var(--c);text-transform:uppercase;letter-spacing:.4px}
.admin-action-icon{display:inline-block;padding:3px 5px;font-size:18px;color:var(--danger,#d73a49);transition:transform .15s ease,opacity .15s ease}
.admin-action-icon.admin-edit-icon{color:var(--link,#4c9be8)}
a:hover .admin-action-icon{transform:scale(1.15);opacity:.8}
.admin-status-icon{margin:0 3px;font-size:15px;vertical-align:middle}
.admin-yes,.admin-arrow-up{color:#2ea44f}
.admin-no,.admin-arrow-down{color:var(--danger,#d73a49)}
.admin-warn{color:#e0a800}
/* ===| Redizajn: Blocks + Mass Mail |=== */
.acp-wrap{max-width:1100px;margin:12px auto;padding:0 4px}
.acp-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.acp-intro{font-size:13px;opacity:.85;line-height:1.5}
.acp-intro i{color:var(--link,#4c9be8);margin-right:4px}
.acp-card{background:var(--surface,#232323);border:1px solid var(--border,#3a3a3a);border-radius:var(--radius,8px);margin-bottom:16px;overflow:hidden}
.acp-card-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 16px;border-bottom:1px solid var(--border,#3a3a3a);background:var(--surface-2,#2c2c2c)}
.acp-card-title{font-size:13px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;display:flex;align-items:center;gap:8px}
.acp-card-title i{color:var(--link,#4c9be8)}
.acp-pill{min-width:26px;padding:2px 9px;border-radius:999px;font-size:12px;font-weight:700;text-align:center}
.acp-pill-on{background:rgba(46,164,79,.18);color:#2ea44f}
.acp-pill-off{background:rgba(215,58,73,.16);color:var(--danger,#d73a49)}
.acp-table-wrap{overflow-x:auto}
.acp-table{width:100%;border-collapse:collapse;font-size:13px}
.acp-table th{text-align:left;padding:9px 14px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;opacity:.7;border-bottom:1px solid var(--border,#3a3a3a)}
.acp-table td{padding:10px 14px;border-bottom:1px solid var(--border,#3a3a3a);vertical-align:middle}
.acp-table tbody tr:last-child td{border-bottom:0}
.acp-table tbody tr:hover td{background:var(--surface-2,#2c2c2c)}
.acp-table .acp-c{text-align:center}
.acp-strong{font-weight:600}
.acp-muted{opacity:.75}
.acp-tag{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:999px;font-size:11.5px;font-weight:600;text-transform:capitalize;border:1px solid var(--border,#3a3a3a)}
.acp-num{display:inline-block;min-width:26px;padding:2px 6px;border-radius:6px;background:var(--surface-2,#2c2c2c);font-weight:700;font-variant-numeric:tabular-nums}
.acp-icon-btn{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;border:1px solid var(--border,#3a3a3a);color:var(--link,#4c9be8) !important;text-decoration:none !important;transition:background-color .15s ease,border-color .15s ease}
.acp-icon-btn:hover{border-color:var(--link,#4c9be8);background:var(--surface-2,#2c2c2c)}
.acp-empty{padding:22px;text-align:center;opacity:.6;font-size:13px}
.acp-btn{display:inline-flex;align-items:center;gap:7px;padding:9px 16px;border-radius:8px;border:1px solid var(--border,#3a3a3a);background:var(--surface-2,#2c2c2c);color:inherit;font:inherit;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none !important;transition:filter .15s ease,transform .15s ease}
.acp-btn:hover{filter:brightness(1.12);transform:translateY(-1px)}
.acp-btn-primary{background:var(--acp-primary);border-color:var(--acp-primary);color:#fff !important}
.acp-step{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;background:var(--acp-primary);color:#fff;font-size:12px}
.acp-check-all{font-size:12.5px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px}
.acp-chips{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px;padding:16px}
.acp-chip{position:relative;cursor:pointer;display:block}
.acp-chip input{position:absolute;opacity:0;pointer-events:none}
.acp-chip-body{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 12px;border:1px solid var(--border,#3a3a3a);border-radius:8px;transition:border-color .15s ease,background-color .15s ease}
.acp-chip:hover .acp-chip-body{border-color:var(--link,#4c9be8)}
.acp-chip input:checked + .acp-chip-body{border-color:var(--link,#4c9be8);background:rgba(76,155,232,.14)}
.acp-chip input:focus-visible + .acp-chip-body{outline:2px solid var(--link,#4c9be8);outline-offset:2px}
.acp-chip-name{font-size:13px;font-weight:600}
.acp-chip-count{font-size:11.5px;padding:1px 8px;border-radius:999px;background:var(--surface-2,#2c2c2c);opacity:.85;font-variant-numeric:tabular-nums}
.acp-selected{padding:0 16px 14px;font-size:12.5px;opacity:.85}
.acp-field{padding:14px 16px 4px}
.acp-field label{display:block;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px;opacity:.8}
.acp-req{color:var(--danger,#d73a49)}
.acp-input{width:100%;box-sizing:border-box;padding:9px 12px;border-radius:8px;border:1px solid var(--border,#3a3a3a);background:var(--surface-2,#2c2c2c);color:inherit;font:inherit;font-size:14px}
.acp-input:focus{outline:none;border-color:var(--link,#4c9be8)}
.acp-editor{padding-bottom:12px;overflow-x:auto}
.acp-actions{display:flex;justify-content:flex-end;gap:10px;margin-bottom:10px}
@media (max-width:600px){
	.acp-chips{grid-template-columns:1fr 1fr}
	.acp-actions{justify-content:stretch}
	.acp-actions .acp-btn{flex:1;justify-content:center}
}
@media (max-width:900px){
	.admin-menu{border-spacing:8px}
	.admin-menu a{min-height:92px;padding:12px 6px}
	.admin-menu .admin-icon{font-size:20px}
	.admin-menu .admin-label{font-size:11px}
}
/* ===| Security / i18n round: small helper classes (instead of <font color>) |=== */
.acp-note{text-align:center;margin:10px 0;line-height:1.6}
.acp-good{color:#2ea44f}
.acp-bad{color:var(--danger,#d73a49)}
.acp-info{color:var(--link,#4c9be8)}
.acp-orange{color:#e08a00}
/* ===| Number fields:  -  [value]  +  (same look as Site settings) |=== */
.acp-numbox{display:inline-flex;align-items:stretch;height:34px;border:1px solid var(--border-strong,#2a4170);border-radius:8px;background:var(--bg,#0b1526);overflow:hidden;vertical-align:middle}
.acp-numbox:focus-within{border-color:var(--link,#4c9be8)}
.acp-numbox .acp-numinp{width:72px;height:auto;border:0;border-radius:0;background:transparent;color:var(--text,#e7edf7);text-align:center;padding:0 6px;font:inherit;font-variant-numeric:tabular-nums;-moz-appearance:textfield;appearance:textfield}
.acp-numbox .acp-numinp:focus{outline:none}
.acp-numbox .acp-numinp::-webkit-inner-spin-button,.acp-numbox .acp-numinp::-webkit-outer-spin-button{-webkit-appearance:none;margin:0}
.acp-numbox .acp-numinp.acp-numinp-wide{width:110px}
.acp-numstep{width:30px;border:0;background:var(--surface-2,#16274a);color:var(--text-muted,#92a2bf);font-size:12px;cursor:pointer;padding:0}
.acp-numstep:hover{color:var(--link,#4c9be8);background:color-mix(in srgb,var(--link,#4c9be8) 12%,var(--surface-2,#16274a))}
.acp-numstep:first-child{border-right:1px solid var(--border-strong,#2a4170)}
.acp-numstep:last-child{border-left:1px solid var(--border-strong,#2a4170)}
/* ===| Message Spy |=== */
.acp-stats{display:flex;flex-wrap:wrap;gap:8px}
.acp-stat{display:inline-flex;align-items:center;gap:7px;padding:6px 12px;border-radius:999px;border:1px solid var(--border-strong,#2a4170);background:var(--surface-2,#16274a);font-size:12.5px}
.acp-stat b{font-variant-numeric:tabular-nums}
.acp-stat i{color:var(--link,#4c9be8)}
.acp-spy td{vertical-align:top}
.acp-spy .acp-spy-who{width:230px;min-width:230px}
.acp-spy-line{display:flex;align-items:center;gap:7px;white-space:nowrap;line-height:1.9}
.acp-spy-line .lbl{min-width:80px;flex:none;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;opacity:.6}
.acp-spy-line a,.acp-spy-line b{overflow:hidden;text-overflow:ellipsis;max-width:140px;display:inline-block;vertical-align:bottom}
.acp-spy-subj{font-weight:700;margin-bottom:4px}
.acp-spy-msg{line-height:1.6;word-break:break-word}
.acp-spy .acp-spy-date{white-space:nowrap;width:1%;opacity:.85;font-variant-numeric:tabular-nums}
.acp-spy .acp-spy-chk{width:1%}
.acp-badge{display:inline-flex;align-items:center;gap:5px;padding:1px 9px;border-radius:999px;font-size:11.5px;font-weight:700}
.acp-badge-yes{background:rgba(46,164,79,.16);color:#2ea44f}
.acp-badge-no{background:rgba(215,58,73,.16);color:var(--danger,#d73a49)}
.acp-btn-danger{background:transparent;border-color:var(--danger,#d73a49);color:var(--danger,#d73a49) !important}
.acp-btn-danger-solid{background:var(--danger,#d73a49);border-color:var(--danger,#d73a49);color:#fff !important}
.acp-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:12px 16px;border-top:1px solid var(--border,#3a3a3a);background:var(--surface-2,#2c2c2c)}
/* ===| Categories |=== */
.acp-caticon{display:inline-grid;place-items:center;width:34px;height:34px;border-radius:9px;background:var(--surface-2,#16274a);border:1px solid var(--border-strong,#2a4170);font-size:15px}
.acp-caticon img{max-width:26px;max-height:26px}
.acp-actions-cell{white-space:nowrap;text-align:right}
.acp-actions-cell .acp-icon-btn{margin-left:6px}
button.acp-icon-btn{background:transparent;padding:0;font:inherit;cursor:pointer;vertical-align:middle}
.acp-icon-btn.acp-icon-del{color:var(--danger,#d73a49) !important}
.acp-icon-btn.acp-icon-del:hover{border-color:var(--danger,#d73a49)}
.acp-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 8px;padding-bottom:12px}
.acp-form-grid .acp-field{padding-bottom:6px}
.acp-hint{display:block;font-size:12px;opacity:.65;margin-top:5px;text-transform:none;letter-spacing:0;font-weight:400}
.acp-inline{display:flex;align-items:center;gap:10px}
.acp-color{width:42px;height:38px;padding:2px;border-radius:8px;border:1px solid var(--border,#3a3a3a);background:var(--surface-2,#2c2c2c);cursor:pointer}
@media (max-width:700px){.acp-form-grid{grid-template-columns:1fr}.acp-spy .acp-spy-who{width:auto;min-width:0}}
</style>
<script>
/* number fields of the panel: wrap each input.acp-numinp in  -  [value]  +  */
document.addEventListener('DOMContentLoaded', function () {
	document.querySelectorAll('input.acp-numinp').forEach(function (inp) {
		if (inp.parentNode.classList.contains('acp-numbox')) return;
		var box = document.createElement('span');
		box.className = 'acp-numbox';
		inp.parentNode.insertBefore(box, inp);
		function btn(icon, dir) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'acp-numstep';
			b.setAttribute('aria-label', dir < 0 ? '-' : '+');
			b.innerHTML = "<i class='fa-solid " + icon + "'></i>";
			b.addEventListener('click', function () {
				var inc = parseFloat(inp.getAttribute('data-inc') || inp.step || '1') || 1;
				var v = inp.value === '' ? (inp.min !== '' ? parseFloat(inp.min) : 0) : parseFloat(inp.value) + dir * inc;
				if (isNaN(v)) v = 0;
				if (inp.min !== '') v = Math.max(parseFloat(inp.min), v);
				if (inp.max !== '') v = Math.min(parseFloat(inp.max), v);
				inp.value = Math.round(v * 100) / 100;
				inp.dispatchEvent(new Event('input', {bubbles: true}));
			});
			return b;
		}
		box.appendChild(btn('fa-minus', -1));
		box.appendChild(inp);
		box.appendChild(btn('fa-plus', 1));
	});
});
</script>
CSS;
}

/** Number field with  -  [value]  +  buttons (the buttons are added by the script of admin_assets()). */
function acp_num_input($name, $value, $min = 0, $max = '', $step = 1, $extra = '')
{
	$cls = strpos($extra, 'class=') === false ? " class='acp-numinp'" : '';   // $extra may bring its own class (must keep acp-numinp)
	return "<input type='number'" . $cls . " name='" . tt_h($name) . "' value='" . tt_h((string)$value) . "' min='" . tt_h((string)$min) . "'"
		. ($max !== '' ? " max='" . tt_h((string)$max) . "'" : "") . " step='" . tt_h((string)$step) . "'" . ($extra !== '' ? ' ' . $extra : '') . " />";
}

// stdhead() + FA styles on EVERY page of the admin panel (not only where navmenu() is called)
function admin_stdhead()
{
	global $action;
	$args = func_get_args();
	call_user_func_array('stdhead', $args);
	admin_assets();
	// every page of the panel (admincp.php?action=...) gets a "Back to Admin CP" button
	// instead of the whole icon menu (28.11.2026)
	if ($action !== '')
		admin_back_button();
}

/** "Back to Admin CP" button shown above every admin page. */
function admin_back_button()
{
	static $done = false;
	if ($done) return;
	$done = true;
	echo "<style>
.acp-back{display:flex;align-items:center;gap:10px;margin:0 0 12px}
.acp-back a{display:inline-flex;align-items:center;gap:9px;height:38px;padding:0 16px 0 6px;border-radius:999px;border:1px solid var(--border-strong,#2a4170);background:var(--surface-2,#16274a);color:var(--text,#e6edf7)!important;font-weight:700;font-size:13px;text-decoration:none!important;transition:border-color .15s,transform .15s}
.acp-back a:hover{border-color:var(--link,#7fb2f0);transform:translateX(-2px)}
.acp-back a i{width:28px;height:28px;border-radius:50%;display:grid;place-items:center;background:color-mix(in srgb,var(--link,#7fb2f0) 18%,transparent);color:var(--link,#7fb2f0)}
</style>";
	echo "<div class='acp-back'><a href='admincp.php'><i class='fa-solid fa-arrow-left'></i>" . tt_h(tt_t("ACP_BACK", "Back to Admin CP")) . "</a></div>";
}

function admin_web_server()
{
	$ver = explode(" ", isset($_SERVER["SERVER_SOFTWARE"]) ? $_SERVER["SERVER_SOFTWARE"] : '', 3);
	return trim($ver[0] . (isset($ver[1]) ? " " . $ver[1] : ""));
}

function admin_menu_panel($title, $color, $items)
{
	$style = ($color != '') ? ' style="color:' . htmlspecialchars($color, ENT_QUOTES) . '"' : '';
	echo '<div class="admin-panel"><div class="admin-panel-title"' . $style . '>' . $title . '</div>';
	echo '<table class="admin-menu" border="0" cellspacing="0" cellpadding="0">';
	static $n = 0;
	foreach (array_chunk($items, 5) as $row) {
		echo '<tr>';
		foreach ($row as $it) {
			$hue = (int) round(fmod(($n++) * 137.508, 360));
			echo '<td align="center"><a href="' . $it[0] . '" style="--h:' . $hue . '"><span class="admin-icon"><i class="fa-solid ' . $it[1] . '" aria-hidden="true"></i></span><span class="admin-label">' . $it[2] . '</span></a></td>';
		}
		for ($i = count($row); $i < 5; $i++) {
			echo '<td></td>';
		}
		echo '</tr>';
	}
	echo '</table></div>';
}

function navmenu()
{
	global $site_config;

	admin_assets();

	//===| Get Last Cleanup
	$res = SQL_Query_exec("SELECT last_time FROM tasks WHERE task = 'cleanup'");
	$row = admin_fetch_row($res);
	if (!$row)
	{
		$lastclean = tt_t("ACP_CLEANUP_NEVER", "never done...");
	}
	else
	{
		$row[0] = gmtime() - $row[0]; $days = intval($row[0] / 86400); $row[0] -= $days * 86400;
		$hours = intval($row[0] / 3600); $row[0] -= $hours * 3600; $mins = intval($row[0] / 60);
		$secs = $row[0] - ($mins * 60);
		$lastclean = sprintf(tt_t("ACP_CLEANUP_AGO", "%s days, %s hrs, %s minutes, %s seconds ago."), $days, $hours, $mins, $secs);
	}

	begin_frame(T_("STAFF_CP"));

	$res = SQL_Query_exec("SELECT VERSION() AS mysql_version");
	$row = admin_fetch_assoc($res);
	$mysqlver = $row ? $row['mysql_version'] : '';

	if (get_user_class() >= 8)
	{
		echo "<center>" . T_("LAST_CLEANUP") . ": " . tt_h($lastclean) . " [<a href='admincp.php?action=forceclean" . tt_csrf_qs() . "'>" . T_("FORCE_CLEAN") . "</a>]</center><br />";

		$pending = admin_row_count("users", "WHERE status = 'pending' AND invited_by = '0'");
		echo "<center><b>" . T_("USERS_AWAITING_VALIDATION") . ":</b> <a href='admincp.php?action=confirmreg'>(" . (int)$pending . ")</a></center><br />";

		echo "<center>" . T_("VERSION_MYSQL") . ": <b>" . tt_h($mysqlver) . "</b><br />" . T_("VERSION_PHP") . ": <b>" . tt_h(phpversion()) . "</b><br />" . tt_t("ACP_WEB_SERVER", "Web server") . ": <b>" . tt_h(admin_web_server()) . "</b></center><hr/>";
	}

	if (get_user_class() >= 8)
	{
		$items = array(
			array('admincp.php?action=groups&amp;do=view', 'fa-user-group', T_("USER_CLASSES")),
			array('admincp.php?action=style', 'fa-palette', T_("THEMES_MANAGER")),
			array('admincp.php?action=blocks&amp;do=view', 'fa-cubes', T_("BLOCKS_MANAGER")),
			array('admincp.php?action=categories&amp;do=view', 'fa-folder-tree', T_("CATEGORIES_MANAGER")),
			array('admincp.php?action=massmail', 'fa-envelope', T_("MASS_MAIL")),
			array('admincp.php?action=invites', 'fa-envelope-open-text', T_("INVITES_MANAGER")),
			array('donations-admin.php', 'fa-gem', tt_t("ACP_DONATIONS", "Donations")),
			array('faq-manage.php', 'fa-circle-question', T_("FAQ_MANAGER")),
			array('imghost-owner.php', 'fa-images', T_("OWNER_IMAGE_HOST")),
			array('admincp.php?action=sqlerr', 'fa-bug', T_("VIEW_SQL_ERRORS")),
			array('upload-bonus.php', 'fa-cloud-arrow-up', T_("UPLOAD_MANAGER")),
			array('admincp.php?action=rules&amp;do=view', 'fa-scale-balanced', T_("RULES_MANAGER")),
			array('admincp.php?action=users', 'fa-magnifying-glass', T_("SIMPLE_USER_SEARCH")),
			array('announcements.php', 'fa-bullhorn', T_("ANNOUNCEMENTS")),
			array('setfreeleech.php', 'fa-bolt', T_("FREELEECH_MANAGER")),
			array('site-settings.php', 'fa-sliders', tt_t("SET_TITLE", "Site settings")),
			array('text-repair.php', 'fa-wand-magic-sparkles', tt_t("ACP_TEXT_REPAIR", "Text repair")),
			array('admincp.php?action=seedbonus', 'fa-seedling', T_("SEED_BONUS_MANAGER")),
			array('admincp.php?action=censor', 'fa-filter', T_("WORD_CENSOR")),
			array('inactiveusers.php', 'fa-user-slash', T_("INACTIVE_USERS_MANAGER")),
			array('admincp.php?action=languages', 'fa-globe', tt_t("ACP_SITE_LANGS", "Site languages")),
			array('admincp.php?action=torrentlangs&amp;do=view', 'fa-language', tt_t("ACP_TORRENT_LANGS", "Torrent languages")),
			array('admincp.php?action=mass2', 'fa-paper-plane', tt_t("ACP_CAMELOT_MAILER", "Camelot Mailer")),
			array('snatchlist.php', 'fa-clipboard-list', tt_t("ACP_SNATCH_LIST", "Snatch list")),
			array('admincp.php?action=globaltheme', 'fa-brush', T_("SET_ALL_USER_THEMES"))
		);
		admin_menu_panel(T_("OWNER_PANEL"), isset($site_config["owner_color"]) ? $site_config["owner_color"] : '', $items);
	}

	if (get_user_class() >= 8)
	{
		$items = array(
			array('admincp.php?action=privacylevel', 'fa-shield-halved', T_("PRIVACY_LEVEL")),
			array('admincp.php?action=sitelog', 'fa-list-check', T_("SITELOG")),
			array('admincp.php?action=clearstaffshoutbox', 'fa-eraser', T_("CLEAR_STAFF_SHOUTBOX")),
			array('admincp.php?action=usersearch', 'fa-users', T_("ADVANCED_USER_SEARCH")),
			array('admincp.php?action=messagespy', 'fa-user-secret', T_("MESSAGE_SPY")),
			array('admincp.php?action=masspm', 'fa-paper-plane', T_("MASS_PM")),
			array('admincp.php?action=polls&amp;do=view', 'fa-square-poll-vertical', T_("POLLS_MANAGEMENT")),
			array('admincp.php?action=emailbans', 'fa-envelope-circle-check', T_("EMAIL_BANS")),
			array('admincp.php?action=ipbans', 'fa-ban', T_("BANNED_IPS")),
			array('admincp.php?action=news&amp;do=view', 'fa-newspaper', T_("NEWS_MANAGER")),
			array('teams-create.php', 'fa-people-group', T_("TEAMS_MANAGER")),
			array('donations-admin.php?tab=donors', 'fa-heart', T_("DONORS_LIST"))
		);
		$items = array_merge($items, array(
			array('admincp.php?action=whoswhere', 'fa-location-dot', T_("WHOS_WHERE")),
			array('admincp.php?action=torrentmanage', 'fa-download', T_("VIEW_TORRENTS")),
			array('admincp.php?action=disabled', 'fa-user-xmark', T_("DISABLED_USERS")),
			// forum v2: new forum manager (modules/admin/forum-manager.php), old page while it is not installed
			array((function_exists('tt_page_exists') && tt_page_exists('forum-manager')) ? 'forum-manager.php' : 'admincp.php?action=forum', 'fa-comments', T_("FORUM_MANAGER"))
		));
		admin_menu_panel(T_("TEAM_LEADER_PANEL"), isset($site_config["team_leader_color"]) ? $site_config["team_leader_color"] : '', $items);
	}

	if (get_user_class() >= 8)
	{
		$items = array(
			array('admincp.php?action=invited', 'fa-user-check', T_("INVITED_USERS")),
			array('admincp.php?action=pendinginvite', 'fa-user-clock', T_("PENDING_INVITED_USERS")),
			array('admincp.php?action=adduser', 'fa-user-plus', T_("ADD_NEW_USER")),
			array('admincp.php?action=clearmainshoutbox', 'fa-broom', T_("CLEAR_SHOUTBOX"))
		);
		admin_menu_panel(T_("ADMINISTRATOR_PANEL"), isset($site_config["administrator_color"]) ? $site_config["administrator_color"] : '', $items);
	}

	if (get_user_class() >= 7)
	{
		$items = array(
			array('admincp.php?action=bannedtorrents', 'fa-file-circle-xmark', T_("BANNED_TORRENTS")),
			array('admincp.php?action=lastcomm', 'fa-comments', T_("LATEST_COMMENTS")),
			array('admincp.php?action=warned', 'fa-triangle-exclamation', T_("WARNED_USERS")),
			array('admincp.php?action=peers', 'fa-network-wired', T_("PEERS_LIST")),
			array('admincp.php?action=punished', 'fa-gavel', T_("PUNISHED_USERS")),
			array('bitbucket-gallery.php', 'fa-box-archive', T_("BITBUCKET_GALLERY")),
			array('admincp.php?action=freetorrents', 'fa-gift', T_("FREE_LEECH_TORRENTS")),
			array('admincp.php?action=avatars', 'fa-user-pen', T_("AVATAR_LOG")),
			array('admincp.php?action=hnr', 'fa-person-running', T_("LIST_OF_HNR")),
			array('clients.php', 'fa-desktop', T_("BITTORRENT_CLIENTS")),
			array('admincp.php?action=cheats', 'fa-user-ninja', T_("DETECT_POSS_CHEATS"))
		);
		admin_menu_panel(T_("SUPER_MODERATOR_PANEL"), isset($site_config["super_moderator_color"]) ? $site_config["super_moderator_color"] : '', $items);
	}

	if (get_user_class() >= 6)
	{
		$items = array(
			array('upload-stats.php', 'fa-chart-line', T_("UPLOAD_ACTIVITY")),
			array('admincp.php?action=reports&amp;do=view', 'fa-flag', T_("VIEW_REPORTS")),
			array('admincp.php?action=duplicateips', 'fa-clone', T_("DUPLICATE_IPS"))
		);
		admin_menu_panel(T_("MODERATOR_PANEL"), isset($site_config["moderator_color"]) ? $site_config["moderator_color"] : '', $items);
	}

	if (get_user_class() >= 5)
	{
		$items = array(
			array('admincp.php?action=searched', 'fa-magnifying-glass-chart', T_("SEARCHED_WORDS")),
			array('torrents-import.php', 'fa-file-import', T_("TORRENTS_IMPORT"))
		);
		admin_menu_panel(T_("UPLOADER_PANEL"), isset($site_config["uploader_color"]) ? $site_config["uploader_color"] : '', $items);
	}

	end_frame();
}


if (!$action)
{
	admin_stdhead(T_("ADMIN_CP"));
	navmenu();
	stdfoot();
	die;
}

//===| GROUPS MANAGEMENT |===//
// permission columns of the groups table => language key of the label
$ACP_GROUP_PERMS = array(
	'view_torrents' => 'GE_VIEW_TORRENTS', 'edit_torrents' => 'GE_EDIT_TORRENTS', 'delete_torrents' => 'GE_DELETE_TORRENTS',
	'view_users' => 'GE_VIEW_USERS', 'edit_users' => 'GE_EDIT_USERS', 'delete_users' => 'GE_DELETE_USERS',
	'view_news' => 'GE_VIEW_NEWS', 'edit_news' => 'GE_EDIT_NEWS', 'delete_news' => 'GE_DELETE_NEWS',
	'view_forum' => 'GE_VIEW_FORUMS', 'edit_forum' => 'GE_EDIT_IN_FORUMS', 'delete_forum' => 'GE_DELETE_IN_FORUMS',
	'can_upload' => 'GE_CAN_UPLOAD', 'can_download' => 'GE_CAN_DOWNLOAD', 'control_panel' => 'GE_CAN_VIEW_CP',
	'staff_page' => 'GE_STAFF_PAGE', 'staff_public' => 'GE_STAFF_PUBLIC',
);

/**
 * A group with the same or a higher id than your own class can only be
 * changed by GROUPS_SUPER_CLASS (default 11 = Owner) - an Administrator can
 * not give his own group (or a higher one) new rights.
 */
function acp_group_rank_check($group_id)
{
	if ((int)$group_id >= (int)get_user_class() && get_user_class() < (int)tt_cfg('GROUPS_SUPER_CLASS', 11))
		show_error_msg(T_("ERROR"), tt_t("ACP_GROUP_TOO_HIGH", "You can only change groups that are lower than your own class."), 1);
}

if ($action == "groups" && $do == "view") {
	admin_stdhead(T_("GROUPS_MANAGEMENT"));

	begin_frame(T_("GROUPS_USER"));

	print("<div style='margin-top:10px; margin-bottom:20px' align='center'>[<a href='admincp.php?action=groups&amp;do=add'><b>".T_("GROUPS_ADD_NEW")."</b></a>]</div>\n");

	print("<table width=\"100%\" align=\"center\" border=\"0\" class=\"table_table\" cellpadding=\"4\">\n<tr>\n");
	print("<th class='table_head' align='right'>ID</th>\n");
	print("<th class='table_head' align='left'>".T_("NAME")."</th>\n");
	foreach (array("TORRENTS", "MEMBERS", "NEWS", "FORUM") as $k)
		print("<th class='table_head' align='center'><div style='margin-bottom:4px'>".T_($k)."</div>".T_("GROUPS_VIEW_EDIT_DEL")."</th>\n");
	foreach (array("CAN_UPLOAD", "CAN_DOWNLOAD", "VIEW_PANEL", "STAFF_PAGE", "STAFF_PUBLIC", "STAFF_SORT") as $k)
		print("<th class='table_head' align='center'>".T_($k)."</th>\n");
	print("<th class='table_head' align='center'><i class='fa-solid fa-trash admin-action-icon' aria-hidden='true' title='".tt_h(T_("_DEL_"))."'></i></th>\n</tr>\n");

	$getlevel = SQL_Query_exec("SELECT * from groups ORDER BY group_id");
	while ($level = admin_fetch_assoc($getlevel))
	{
		$gid = (int)$level["group_id"];
		print("<tr>\n");
		print("<td class='table_col2' align='right'><b class='acp-bad'>".$gid."</b></td>\n");
		print("<td class='table_col1'><a href='admincp.php?action=groups&amp;do=edit&amp;group_id=$gid'>".tt_h($level["level"])."</a></td>\n");
		$c = 2;
		foreach (array("torrents", "users", "news", "forum") as $p) {
			print("<td class='table_col$c' align='center'>".acp_yn($level["view_$p"])." ".acp_yn($level["edit_$p"])." ".acp_yn($level["delete_$p"])."</td>\n");
			$c = ($c == 2) ? 1 : 2;
		}
		foreach (array("can_upload", "can_download", "control_panel", "staff_page", "staff_public") as $col) {
			print("<td class='table_col$c' align='center'>".acp_yn($level[$col])."</td>\n");
			$c = ($c == 2) ? 1 : 2;
		}
		print("<td class='table_col1' align='center'>".(int)$level["staff_sort"]."</td>\n");
		print("<td class='table_col1' align='center'><a href='admincp.php?action=groups&amp;do=delete&amp;group_id=$gid".tt_csrf_qs()."'".acp_confirm(tt_t("ACP_CONFIRM_DELETE_GROUP", "Really delete this group?"))."><i class='fa-solid fa-trash admin-action-icon' aria-hidden='true' title='".tt_h(T_("_DEL_"))."'></i></a></td>\n");
		print("</tr>\n");
	}
	print("</table><br /><br />");

	end_frame();
	stdfoot();
	die;
}

if ($action == "groups" && $do == "edit") {
	$group_id = (int)($_GET["group_id"] ?? 0);
	$level = admin_fetch_assoc(SQL_Query_exec("SELECT * FROM groups WHERE group_id=$group_id"));
	if (!$level)
		show_error_msg(T_("ERROR"), tt_t("ACP_GROUP_NOT_FOUND", "No group with that ID was found."), 1);

	admin_stdhead(T_("GROUPS_MANAGEMENT"));

	begin_frame(T_("GE_EDIT_GROUP"));
	echo "<form action='admincp.php?action=groups&amp;do=update&amp;group_id=$group_id' name='level' method='post'>
	<br /><table id='downloadbox' align='center' border='0'>
	<tr><td>".T_("GE_GROUP_NAME").":</td><td style='padding-left:20px'><input type='text' name='gname' value='".tt_h($level["level"])."' size='15' /></td></tr>\n";
	foreach ($ACP_GROUP_PERMS as $col => $label) {
		$yes = ($level[$col] == "yes");
		echo "<tr><td>".T_($label).":</td><td style='padding-left:20px'>".T_("YES")." <input type='radio' name='$col' value='yes'".($yes ? " checked='checked'" : "")." />&nbsp;&nbsp; ".T_("NO")." <input type='radio' name='$col' value='no'".(!$yes ? " checked='checked'" : "")." /></td></tr>\n";
	}
	echo "<tr><td>".T_("GE_STAFF_SORT").":</td><td style='padding-left:20px'>".acp_num_input('sort', (int)$level["staff_sort"], 0, 999)."</td></tr>
	</table><table align='center'>
	<tr><td align='center' style='padding-top:10px'><input type='submit' name='write' value='&nbsp;".tt_h(T_("CONFIRM"))."&nbsp;' /></td></tr>
	</table></form><br />";
	end_frame();
	stdfoot();
	die;
}

if ($action == "groups" && $do == "update") {
	acp_need_post();
	$group_id = (int)($_GET["group_id"] ?? 0);
	if (!is_valid_id($group_id))
		show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);
	acp_group_rank_check($group_id);

	$gname = trim((string)($_POST["gname"] ?? ''));
	if ($gname === '')
		show_error_msg(T_("ERROR"), T_("MISSING_FORM_DATA"), 1);

	// only 'yes' or 'no' reach the database (before: raw POST values = SQL injection)
	$update = array("level=" . tt_sqlq($gname));
	foreach ($ACP_GROUP_PERMS as $col => $label)
		$update[] = "`$col`='" . acp_yesno($_POST[$col] ?? 'no') . "'";
	$update[] = "staff_sort=" . (int)($_POST["sort"] ?? 0);

	SQL_Query_exec("UPDATE groups SET " . implode(",", $update) . " WHERE group_id=$group_id");
	write_log("User group <b>" . tt_h($gname) . "</b> (ID: $group_id) was edited by <b>" . tt_h($CURUSER["username"]) . "</b>");

	tt_redirect("admincp.php?action=groups&do=view", tt_t("ACP_GROUP_UPDATED", "The group has been updated."), "success");
}

if ($action == "groups" && $do == "delete") {
	tt_csrf_require();
	$group_id = (int)($_GET["group_id"] ?? 0);
	$protected = array_map('intval', (array)tt_cfg('GROUPS_PROTECTED', array(1, 7)));
	if (!is_valid_id($group_id) || in_array($group_id, $protected, true))
		show_error_msg(T_("ERROR"), tt_t("ACP_GROUP_CANT_DELETE", "You cannot delete this group!"), 1);
	acp_group_rank_check($group_id);
	if (admin_row_count("users", "WHERE class=$group_id") > 0)
		show_error_msg(T_("ERROR"), tt_t("ACP_GROUP_HAS_MEMBERS", "This group still has members. Move them to another group first."), 1);

	SQL_Query_exec("DELETE FROM groups WHERE group_id=$group_id");
	write_log("User group ID $group_id was deleted by <b>" . tt_h($CURUSER["username"]) . "</b>");
	tt_redirect("admincp.php?action=groups&do=view", tt_t("ACP_GROUP_DELETED", "The group has been deleted."), "success");
}


if ($action == "groups" && $do == "add") {
	admin_stdhead(T_("GROUPS_MANAGEMENT"));


	begin_frame(T_("GROUPS_ADD_NEW"));
	echo "<form action='admincp.php?action=groups&amp;do=addnew' name='level' method='post'>
	<br /><table id='downloadbox' align='center' border='0'>
	<tr><td>".T_("GE_GROUP_NAME").":</td><td style='padding-left:20px'><input type='text' name='gname' value='' size='20' /></td></tr>
	<tr><td style='padding-top:10px'>".T_("COPY_SETTINGS_FROM").": </td><td style='padding-left:20px; padding-top:10px'><select name='getlevel' size='1'>";
	$rlevel = SQL_Query_exec("SELECT DISTINCT group_id, level FROM groups ORDER BY group_id");
	while ($level = admin_fetch_array($rlevel))
		echo "\n<option value='".(int)$level["group_id"]."'>".tt_h($level["level"])."</option>";
	echo "\n</select></td></tr></table><table align='center'>
	<tr><td align='center' style='padding-top:10px'><input type='submit' name='confirm' value='&nbsp;".tt_h(T_("CONFIRM"))."&nbsp;' /></td></tr>
	</table></form><br />";
	end_frame();
	stdfoot();
	die;
}

if ($action == "groups" && $do == "addnew") {
	acp_need_post();

	$group_id = (int)($_POST["getlevel"] ?? 0);
	$level = admin_fetch_assoc(SQL_Query_exec("SELECT * FROM groups WHERE group_id=$group_id"));
	if (!$level)
		show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);

	$gname = trim((string)($_POST["gname"] ?? ''));
	if ($gname === '')
		show_error_msg(T_("ERROR"), T_("MISSING_FORM_DATA"), 1);

	$update = array("level=" . tt_sqlq($gname));
	foreach ($ACP_GROUP_PERMS as $col => $label)
		$update[] = "`$col`='" . acp_yesno($level[$col]) . "'";
	$update[] = "staff_sort=" . (int)$level["staff_sort"];
	SQL_Query_exec("INSERT INTO groups SET " . implode(",", $update));
	write_log("User group <b>" . tt_h($gname) . "</b> was added by <b>" . tt_h($CURUSER["username"]) . "</b>");

	tt_redirect("admincp.php?action=groups&do=view", tt_t("ACP_GROUP_ADDED", "The group has been added."), "success");
}

//===| Theme Management |===//
if ($action == "style") {
	if ($do == "add") {
		$name = trim((string)($_POST['name'] ?? ''));
		$uri  = trim((string)($_POST['uri'] ?? ''));
		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$error = '';
			if ($name === '')
				$error .= T_("THEME_NAME_WAS_EMPTY")."<br />";
			if ($uri === '')
				$error .= T_("THEME_FOLDER_NAME_WAS_EMPTY")."<br />";
			elseif (!acp_valid_theme_dir($uri))
				// the folder name is used in require_once("themes/<folder>/header.php")
				$error .= tt_t("ACP_THEME_BAD_FOLDER", "The folder name is not valid, or themes/&lt;folder&gt;/header.php does not exist.");
			if ($error)
				show_error_msg(T_("ERROR"), T_("THEME_NOT_ADDED_REASON")." $error", 1);
			if (admin_try_query("INSERT INTO stylesheets (name, uri) VALUES (".tt_sqlq($name).", ".tt_sqlq($uri).")"))
				tt_redirect("admincp.php?action=style", sprintf(tt_t("ACP_THEME_ADDED", "Theme '%s' added."), tt_h($name)), "success");
			elseif ($GLOBALS['acp_errno'] == 1062)
				show_error_msg(T_("FAILED"), T_("THEME_ALREADY_EXISTS"), 1);
			else
				show_error_msg(T_("FAILED"), T_("THEME_NOT_ADDED_DB_ERROR"), 1);
		}
		admin_stdhead(T_("THEME_ADD"));
		begin_frame(T_("THEME_ADD"));
		?>
        <form action='admincp.php' method='post'><input type='hidden' name='action' value='style' /><input type='hidden' name='do' value='add' /><br />
        <table class='table_table' align='center' cellspacing='0' cellpadding='10'>
			<tr><td class='table_col1'><?php echo T_("THEME_NAME_OF_NEW")?>:</td><td class='table_col2' align='right'><input type='text' name='name' size='30' maxlength='30' value='<?php echo tt_h($name); ?>' /></td></tr>
			<tr><td class='table_col1'><?php echo T_("THEME_FOLDER_NAME_CASE_SENSITIVE")?>:</td><td class='table_col2' align='right'><input type='text' name='uri' size='30' maxlength='30' value='<?php echo tt_h($uri); ?>' /></td></tr>
			<tr><td colspan='2'></td></tr>
			<tr><td colspan='2' align='center'><input type='submit' class='btnSubmit2' value='<?php echo tt_h(T_("THEME_ADD")); ?>' /> <input type='reset' class='button' value='<?php echo tt_h(T_("RESET")); ?>' /></td></tr>
		</table>
        </form>
		<br /><center><?php echo T_("THEME_PLEASE_NOTE_ALL_THEMES_MUST"); ?></center><br />
		<?php
		end_frame();
		stdfoot();
		die;
	} elseif ($do == "del") {
		acp_need_post();
		$ids = acp_int_list($_POST["ids"] ?? array());
		// the default theme can never be deleted
		$ids = array_values(array_diff($ids, array((int)$site_config["default_theme"])));
		if (!$ids)
			show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED"), 1);
		SQL_Query_exec("DELETE FROM `stylesheets` WHERE `id` IN (" . implode(",", $ids) . ")");
		SQL_Query_exec("UPDATE `users` SET `stylesheet` = " . (int)$site_config["default_theme"] . " WHERE stylesheet NOT IN (SELECT id FROM stylesheets)");
		tt_redirect("admincp.php?action=style", T_("THEME_SUCCESS_THEME_DELETED"), "success");

	} elseif ($do == "add2") {
		acp_need_post();
		$add = (isset($_POST["add"]) && is_array($_POST["add"])) ? $_POST["add"] : array();
		$a = 0;
		$error = '';
		$added = '';
		foreach ($add as $theme) {
			if (!is_array($theme) || ($theme['add'] ?? '') != 1) { $a++; continue; }
			$tname = trim((string)($theme['name'] ?? ''));
			$turi  = trim((string)($theme['uri'] ?? ''));
			if ($tname === '' || !acp_valid_theme_dir($turi)) {
				$error .= tt_h($turi) . " - " . tt_t("ACP_THEME_BAD_FOLDER", "The folder name is not valid, or themes/&lt;folder&gt;/header.php does not exist.") . "<br />";
				continue;
			}
			if (!admin_try_query("INSERT INTO stylesheets (name, uri) VALUES(".tt_sqlq($tname).", ".tt_sqlq($turi).")")) {
				if ($GLOBALS['acp_errno'] == 1062)
					$error .= tt_h($tname)." - ".T_("THEME_ALREADY_EXISTS").".<br />";
				else
					$error .= tt_h($tname).": ".T_("THEME_DATEBASE_ERROR")."<br />";
			} else
				$added .= tt_h($tname)."<br />";
		}
		if ($a == count($add))
			tt_redirect("admincp.php?action=style", T_("THEME_NOTHING_SELECTED"), "warning");

		$theme_msg = "";
		if (!empty($added))
			$theme_msg .= sprintf(T_("THEME_THE_FOLLOWING_THEMES_WAS_ADDED"), $added);
		if (!empty($error))
			$theme_msg .= ($theme_msg ? "<br /><br />" : "") . sprintf(T_("THEME_THE_FOLLOWING_THEMES_WAS_NOT_ADDED"), $error);
		tt_redirect("admincp.php?action=style", $theme_msg, empty($error) ? "success" : (empty($added) ? "error" : "warning"), empty($error) ? 3 : 6);

	} else {
		admin_stdhead(T_("THEME_MANAGEMENT"));
		begin_frame(T_("THEME_MANAGEMENT"));
		$res = SQL_Query_exec("SELECT * FROM stylesheets ORDER BY id");
		echo "<br /><center>[<b><a href='admincp.php?action=style&amp;do=add'>".T_("THEME_ADD")."</a></b>]</center><br />";
		echo "<div align='center'>".T_("THEME_CURRENT").":</div>
		<form id='deltheme' method='post' action='admincp.php?action=style&amp;do=del'>
		<table width='60%' class='table_table' align='center'>
			<tr>
				<th class='table_head'>ID</th>
				<th class='table_head'>".T_("NAME")."</th>
				<th class='table_head'>".T_("THEME_FOLDER_NAME")."</th>
				<th width='5%' class='table_head'><input type='checkbox' name='checkall' onclick='checkAll(this.form.id);' /></th>
			</tr>";
		while ($row = admin_fetch_assoc($res)) {
			$uri = tt_h($row['uri']);
			if (!acp_valid_theme_dir($row['uri']))
				$uri .= " <b>- ".T_("THEME_DIR_DONT_EXIST")."</b>";
			$isdef = ((int)$row['id'] === (int)$site_config["default_theme"]);
			echo "<tr>
				<td class='table_col1' align='center'>".(int)$row['id']."</td>
				<td class='table_col2' align='center'>".tt_h($row['name']).($isdef ? " <i class='fa-solid fa-star admin-warn' title='".tt_h(tt_t("ACP_DEFAULT_THEME", "Default theme"))."'></i>" : "")."</td>
				<td class='table_col1' align='center'>$uri</td>
				<td class='table_col2' align='center'>".($isdef ? "" : "<input name='ids[]' type='checkbox' value='".(int)$row['id']."' />")."</td>
			</tr>";
		}
		admin_free_result($res);
		echo "<tr><td colspan='4' align='right' style='padding-top:5px'><input type='submit' class='btnSubmit2' value='".tt_h(tt_t("ACP_DELETE_SELECTED", "Delete selected"))."' /></td></tr></table></form>";

		echo "<br /><div align='center'>".T_("THEME_IN_THEMES_BUT_NOT_IN_DB")."</div>
			<form id='addtheme' action='admincp.php?action=style&amp;do=add2' method='post'>
				<table width='60%' class='table_table' align='center'>
				<tr>
					<th class='table_head'>".T_("NAME")."</th>
					<th class='table_head'>".T_("THEME_FOLDER_NAME")."</th>
					<th width='5%' class='table_head'><input type='checkbox' name='checkall' onclick='checkAll(this.form.id);' /></th>
				</tr>";
		$i = 0;
		$dh = @opendir("themes/");
		while ($dh && ($file = readdir($dh)) !== false) {
			if ($file == "." || $file == ".." || !acp_valid_theme_dir($file))
				continue;
			$res = SQL_Query_exec("SELECT id FROM stylesheets WHERE uri = " . tt_sqlq($file));
			if (admin_num_rows($res) == 0) {
				$f = tt_h($file);
				echo "<tr><td class='table_col1' align='center'><input type='text' name='add[$i][name]' value='$f' /></td><td class='table_col2' align='center'>$f<input type='hidden' name='add[$i][uri]' value='$f' /></td><td class='table_col1' align='center'><input type='checkbox' name='add[$i][add]' value='1' /></td></tr>";
				$i++;
			}
		}
		if ($dh) closedir($dh);
		if (!$i) echo "<tr><td class='table_col1' align='center' colspan='3'>".T_("THEME_NOTHING_TO_SHOW")."</td></tr>";
		echo "</table><p align='center'>".($i ? "<input type='submit' class='btnSubmit2' value='".tt_h(tt_t("ACP_ADD_SELECTED", "Add selected"))."' />" : "")."</p></form>";
		end_frame();
		stdfoot();
		die;
	}
}

#======================================================================#
# Site Languages Manager (30.11.2026)
#  The languages members can choose (table `languages` + files in languages/),
#  in the style of the themes manager:
#   - list with the file, members using it, how complete the translation is
#     (phrases compared with English) and the default language
#   - language files in languages/ that are not in the list can be added
#   - "new language": copies all English files (english.php, english_extras.php,
#     english_forum.php ...) to <name>.php ... so they can be translated
#   - edit the name, delete (members of a deleted language get the default one;
#     the files stay in languages/)
#  Torrent languages (the language of a release) are a different page:
#  admincp.php?action=torrentlangs
#======================================================================#

/** Valid language file name: lower case letters, digits, _ and -, ending in .php. */
function acp_lang_valid_file($f)
{
	return preg_match('/^[a-z0-9][a-z0-9_-]{0,39}\.php$/', (string)$f) === 1;
}

/** Extra parts of the English language (english_extras.php -> 'extras', english_forum.php -> 'forum' ...). */
function acp_lang_parts()
{
	$parts = array();
	foreach (glob("languages/english_*.php") ?: array() as $f)
		if (preg_match('/^english_([a-z0-9-]+)\.php$/', basename($f), $m)) $parts[] = $m[1];
	return $parts;
}

/** Main language files of languages/ (without the extra parts like *_extras.php). */
function acp_lang_main_files()
{
	$parts = acp_lang_parts();
	$out = array();
	foreach (glob("languages/*.php") ?: array() as $f) {
		$b = basename($f);
		if (!acp_lang_valid_file($b)) continue;
		$isPart = false;
		foreach ($parts as $p) if (substr($b, -strlen("_$p.php")) === "_$p.php" && $b !== "_$p.php") { $isPart = true; break; }
		if (!$isPart) $out[] = $b;
	}
	sort($out);
	return $out;
}

/** Phrase keys of one language: the main file and its extra parts (read in an own scope). */
function acp_lang_keys($file)
{
	static $cache = array();
	if (isset($cache[$file])) return $cache[$file];
	$keys = array();
	$base = substr($file, 0, -4);
	$files = array("languages/$file");
	foreach (acp_lang_parts() as $p) $files[] = "languages/{$base}_$p.php";
	foreach ($files as $f) {
		if (!is_file($f)) continue;
		$src = (string)@file_get_contents($f);
		if (preg_match('/\bfunction\s+[A-Za-z_]\w*\s*\(|\bclass\s+\w|\bdefine\s*\(/i', $src)) {
			// a file with functions can not be read twice - only count the keys in the text
			preg_match_all('/(?:\$LANG\s*\[\s*|^\s*)[\'"]([A-Za-z0-9_]+)[\'"]\s*(?:\]\s*=|=>)/m', $src, $m);
			$keys += array_fill_keys($m[1], null);   // value unknown
			continue;
		}
		$LANG = array();
		ob_start();
		try { $ret = include $f; } catch (Throwable $e) { $ret = null; }
		ob_end_clean();
		if (is_array($LANG)) $keys += $LANG;
		if (is_array($ret)) $keys += $ret;   // files that return an array (e.g. *_forum.php)
	}
	return $cache[$file] = $keys;
}

/**
 * Percent of the English phrases that are translated: the phrase exists and its
 * text is not the English text any more (a fresh copy of English shows 0 %).
 */
function acp_lang_complete($file)
{
	$en = acp_lang_keys('english.php');
	if (!$en || $file === 'english.php') return 100;
	$lang = acp_lang_keys($file);
	$done = 0;
	foreach ($en as $k => $v) {
		if (!array_key_exists($k, $lang)) continue;
		// texts without letters (numbers, symbols, codes) count as translated when they are there
		if ($lang[$k] === null || $v === null || $lang[$k] !== $v || !preg_match('/\pL{2}/u', (string)$v)) $done++;
	}
	return (int)floor($done * 100 / count($en));
}

if ($action == "languages") {
	$defLang = (int)($site_config["default_language"] ?? 1);
	$langDirOk = is_dir("languages") && is_writable("languages");

	// ---------- add a file that is already in languages/ ----------
	if ($do == "add" && $_SERVER['REQUEST_METHOD'] === 'POST') {
		$name = trim((string)($_POST['name'] ?? ''));
		$file = (string)($_POST['uri'] ?? '');
		if ($name === '' || mb_strlen($name) > 50 || !acp_lang_valid_file($file) || !is_file("languages/$file"))
			tt_redirect("admincp.php?action=languages", tt_t("ACP_LANG_BAD", "Enter a name and choose an existing language file."), "warning");
		if (admin_num_rows(SQL_Query_exec("SELECT id FROM languages WHERE uri = " . tt_sqlq($file))))
			tt_redirect("admincp.php?action=languages", tt_t("ACP_LANG_EXISTS", "This language file is already in the list."), "warning");
		SQL_Query_exec("INSERT INTO languages (name, uri) VALUES (" . tt_sqlq($name) . ", " . tt_sqlq($file) . ")");
		write_log("Language <b>" . tt_h($name) . "</b> (" . tt_h($file) . ") was added by " . tt_h($CURUSER["username"]));
		tt_redirect("admincp.php?action=languages", sprintf(tt_t("ACP_LANG_ADDED", "Language '%s' added - members can choose it now."), tt_h($name)), "success");
	}

	// ---------- new language: copy of the English files ----------
	if ($do == "create" && $_SERVER['REQUEST_METHOD'] === 'POST') {
		$name = trim((string)($_POST['name'] ?? ''));
		$key  = strtolower(trim((string)($_POST['key'] ?? '')));
		if ($name === '' || mb_strlen($name) > 50 || !preg_match('/^[a-z][a-z0-9-]{1,30}$/', $key) || $key === 'english')
			tt_redirect("admincp.php?action=languages", tt_t("ACP_LANG_BAD_KEY", "Enter a name and a file name with small letters only (e.g. german)."), "warning");
		if (!$langDirOk)
			tt_redirect("admincp.php?action=languages", tt_t("ACP_LANG_NOT_WRITABLE", "The folder languages/ is not writable - copy the files by FTP instead."), "error");
		$copy = array('english.php' => "$key.php");
		foreach (acp_lang_parts() as $p) $copy["english_$p.php"] = "{$key}_$p.php";
		foreach ($copy as $from => $to)
			if (is_file("languages/$to"))
				tt_redirect("admincp.php?action=languages", sprintf(tt_t("ACP_LANG_FILE_EXISTS", "The file languages/%s exists already."), tt_h($to)), "warning");
		foreach ($copy as $from => $to) {
			if (!is_file("languages/$from")) continue;
			$src = (string)file_get_contents("languages/$from");
			// note at the top of the copy, the phrases stay English until they are translated
			$src = preg_replace('/^<\?php\s*/', "<?php\n# languages/$to - " . str_replace(array("\r", "\n", '?>'), '', $name) . " (copy of $from made in the Admin CP on " . gmdate('Y-m-d') . ").\n# Translate the texts on the right side; keep the keys on the left side unchanged.\n", $src, 1);
			if (@file_put_contents("languages/$to", $src) === false)
				tt_redirect("admincp.php?action=languages", sprintf(tt_t("ACP_LANG_WRITE_FAIL", "languages/%s could not be written."), tt_h($to)), "error");
			@chmod("languages/$to", 0644);
		}
		SQL_Query_exec("INSERT INTO languages (name, uri) VALUES (" . tt_sqlq($name) . ", " . tt_sqlq("$key.php") . ")");
		write_log("Language <b>" . tt_h($name) . "</b> ($key.php, copy of English) was created by " . tt_h($CURUSER["username"]));
		tt_redirect("admincp.php?action=languages", sprintf(tt_t("ACP_LANG_CREATED", "Language '%s' created: languages/%s and its parts are copies of English - translate them."), tt_h($name), "$key.php"), "success", 6);
	}

	// ---------- edit name / file ----------
	if ($do == "edit") {
		$id = (int)($_REQUEST['id'] ?? 0);
		$row = admin_fetch_assoc(SQL_Query_exec("SELECT * FROM languages WHERE id = $id"));
		if (!$row) show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);
		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$name = trim((string)($_POST['name'] ?? ''));
			$file = (string)($_POST['uri'] ?? '');
			if ($name === '' || mb_strlen($name) > 50 || !acp_lang_valid_file($file) || !is_file("languages/$file"))
				tt_redirect("admincp.php?action=languages&do=edit&id=$id", tt_t("ACP_LANG_BAD", "Enter a name and choose an existing language file."), "warning");
			SQL_Query_exec("UPDATE languages SET name = " . tt_sqlq($name) . ", uri = " . tt_sqlq($file) . " WHERE id = $id");
			tt_redirect("admincp.php?action=languages", tt_t("ACP_LANG_SAVED", "Language saved."), "success");
		}
		admin_stdhead(tt_t("ACP_SITE_LANGS", "Site languages"));
		begin_frame(tt_t("ACP_LANG_EDIT", "Edit language"));
		echo "<div class='acp-wrap' style='max-width:820px'><form method='post' action='admincp.php?action=languages&amp;do=edit&amp;id=$id'>";
		echo "<div class='acp-card'><div class='acp-card-head'><span class='acp-card-title'><i class='fa-solid fa-pen' aria-hidden='true'></i> " . tt_h($row['name']) . "</span></div><div class='acp-form-grid'>";
		echo "<div class='acp-field'><label for='lang_name'>" . T_("NAME") . " <span class='acp-req'>*</span></label><input type='text' id='lang_name' name='name' class='acp-input' maxlength='50' value=\"" . tt_h($row['name']) . "\" required /></div>";
		echo "<div class='acp-field'><label for='lang_uri'>" . tt_t("ACP_LANG_FILE", "Language file") . "</label><select id='lang_uri' name='uri' class='acp-input'>";
		foreach (acp_lang_main_files() as $f)
			echo "<option value='" . tt_h($f) . "'" . ($f === $row['uri'] ? " selected='selected'" : "") . ">languages/" . tt_h($f) . "</option>";
		echo "</select></div></div></div>";
		echo "<div class='acp-actions'><a class='acp-btn' href='admincp.php?action=languages'><i class='fa-solid fa-xmark' aria-hidden='true'></i> " . tt_t("ACP_CANCEL", "Cancel") . "</a>"
			. "<button type='submit' class='acp-btn acp-btn-primary'><i class='fa-solid fa-floppy-disk' aria-hidden='true'></i> " . tt_t("ACP_SAVE", "Save") . "</button></div></form></div>";
		end_frame();
		stdfoot();
		die;
	}

	// ---------- delete ----------
	if ($do == "delete") {
		acp_need_post();
		$id = (int)($_POST['id'] ?? 0);
		$total = admin_row_count("languages");
		if ($id === $defLang || $total <= 1)
			tt_redirect("admincp.php?action=languages", tt_t("ACP_LANG_NO_DEL_DEFAULT", "The default language can not be deleted."), "warning");
		$row = admin_fetch_assoc(SQL_Query_exec("SELECT * FROM languages WHERE id = $id"));
		if (!$row) show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);
		SQL_Query_exec("DELETE FROM languages WHERE id = $id");
		SQL_Query_exec("UPDATE users SET language = $defLang WHERE language = $id");
		write_log("Language <b>" . tt_h($row['name']) . "</b> was removed from the list by " . tt_h($CURUSER["username"]));
		tt_redirect("admincp.php?action=languages", sprintf(tt_t("ACP_LANG_DELETED", "Language '%s' removed from the list. Its members use the default language now; the files stay in languages/."), tt_h($row['name'])), "success", 5);
	}

	// ---------- list ----------
	admin_stdhead(tt_t("ACP_SITE_LANGS", "Site languages"));
	begin_frame(tt_t("ACP_SITE_LANGS", "Site languages"));

	$users = array();
	$r = SQL_Query_exec("SELECT language, COUNT(*) AS n FROM users GROUP BY language");
	while ($u = admin_fetch_assoc($r)) $users[(int)$u['language']] = (int)$u['n'];
	$rows = array();
	$r = SQL_Query_exec("SELECT * FROM languages ORDER BY id");
	while ($l = admin_fetch_assoc($r)) $rows[] = $l;
	$listed = array_column($rows, 'uri');
	$free = array_values(array_diff(acp_lang_main_files(), $listed));
	$parts = acp_lang_parts();

	echo "<div class='acp-wrap'>";
	echo "<div class='acp-toolbar'><div class='acp-intro'><i class='fa-solid fa-globe' aria-hidden='true'></i> "
		. tt_t("ACP_LANG_INTRO", "Languages of the site that members can choose in their settings. The texts are in the files of the folder languages/.") . "</div>"
		. "<a class='acp-btn' href='admincp.php?action=torrentlangs&amp;do=view'><i class='fa-solid fa-language' aria-hidden='true'></i> " . tt_t("ACP_TORRENT_LANGS", "Torrent languages") . "</a></div>";

	// list
	echo "<div class='acp-card'><div class='acp-card-head'><span class='acp-card-title'><i class='fa-solid fa-globe' aria-hidden='true'></i> " . tt_t("ACP_LANG_ACTIVE", "Languages members can choose") . "</span><span class='acp-pill acp-pill-on'>" . count($rows) . "</span></div>";
	echo "<div class='acp-table-wrap'><table class='acp-table'><thead><tr>"
		. "<th style='width:50px' class='acp-c'>ID</th><th>" . T_("NAME") . "</th><th>" . tt_t("ACP_LANG_FILE", "Language file") . "</th>"
		. "<th class='acp-c'>" . tt_t("ACP_MEMBERS", "Members") . "</th><th style='width:220px'>" . tt_t("ACP_LANG_TRANSLATED", "Translated") . "</th><th style='width:110px;text-align:right'>" . tt_t("ACP_ACTION", "Action") . "</th>"
		. "</tr></thead><tbody>";
	foreach ($rows as $l) {
		$id = (int)$l['id'];
		$ok = acp_lang_valid_file($l['uri']) && is_file("languages/" . $l['uri']);
		$pct = $ok ? acp_lang_complete($l['uri']) : 0;
		$bar = $pct >= 95 ? '#2ea44f' : ($pct >= 60 ? '#e0a800' : 'var(--danger,#d73a49)');
		$fileInfo = "<code>languages/" . tt_h($l['uri']) . "</code>";
		if ($ok && $l['uri'] !== '') {
			$have = array();
			foreach ($parts as $p) if (is_file("languages/" . substr($l['uri'], 0, -4) . "_$p.php")) $have[] = $p;
			if ($have) $fileInfo .= "<div class='acp-muted' style='font-size:11.5px;margin-top:3px'>+ " . tt_h(implode(', ', $have)) . "</div>";
		} else
			$fileInfo .= " <span class='acp-badge acp-badge-no'>" . tt_t("ACP_LANG_MISSING", "file missing") . "</span>";
		echo "<tr><td class='acp-c'><span class='acp-num'>$id</span></td>"
			. "<td class='acp-strong'>" . tt_h($l['name']) . ($id === $defLang ? " <span class='acp-badge acp-badge-yes' title='\$site_config[\"default_language\"]'><i class='fa-solid fa-star' aria-hidden='true'></i> " . tt_t("ACP_DEFAULT", "default") . "</span>" : "") . "</td>"
			. "<td>$fileInfo</td>"
			. "<td class='acp-c'><span class='acp-num'>" . number_format($users[$id] ?? 0) . "</span></td>"
			. "<td><div style='display:flex;align-items:center;gap:8px'><div style='flex:1;height:8px;border-radius:999px;background:var(--surface-2,#16274a);overflow:hidden;border:1px solid var(--border,#3a3a3a)'><div style='width:$pct%;height:100%;background:$bar'></div></div><b style='font-size:12px;width:38px;text-align:right'>$pct%</b></div></td>"
			. "<td class='acp-actions-cell'><a class='acp-icon-btn' href='admincp.php?action=languages&amp;do=edit&amp;id=$id' title='" . tt_h(T_("EDIT")) . "'><i class='fa-solid fa-pen' aria-hidden='true'></i></a>";
		if ($id !== $defLang && count($rows) > 1)
			echo "<form method='post' action='admincp.php?action=languages&amp;do=delete' style='display:inline'><input type='hidden' name='id' value='$id' />"
				. "<button type='submit' class='acp-icon-btn acp-icon-del' title='" . tt_h(T_("DELETE")) . "'" . acp_confirm(sprintf(tt_t("ACP_LANG_CONFIRM_DEL", "Remove %s from the list? Its members get the default language."), $l['name'])) . "><i class='fa-solid fa-trash' aria-hidden='true'></i></button></form>";
		echo "</td></tr>";
	}
	echo "</tbody></table></div>";
	echo "<div class='acp-foot'><span class='acp-muted' style='font-size:12.5px'><i class='fa-solid fa-circle-info' aria-hidden='true'></i> "
		. tt_t("ACP_LANG_DEFAULT_NOTE", "The default language (for guests and new members) is \$site_config['default_language'] in config.php - the ID of the list above.") . "</span></div></div>";

	// files in languages/ that are not in the list
	echo "<div class='acp-card'><div class='acp-card-head'><span class='acp-card-title'><i class='fa-solid fa-file-circle-plus' aria-hidden='true'></i> " . tt_t("ACP_LANG_FREE", "Language files not in the list") . "</span><span class='acp-pill " . ($free ? "acp-pill-on" : "acp-pill-off") . "'>" . count($free) . "</span></div>";
	if ($free) {
		echo "<div class='acp-table-wrap'><table class='acp-table'><thead><tr><th>" . tt_t("ACP_LANG_FILE", "Language file") . "</th><th>" . T_("NAME") . "</th><th style='width:220px'>" . tt_t("ACP_LANG_TRANSLATED", "Translated") . "</th><th style='width:120px'></th></tr></thead><tbody>";
		foreach ($free as $f) {
			$pct = acp_lang_complete($f);
			echo "<tr><td><code>languages/" . tt_h($f) . "</code></td><td colspan='3'><form method='post' action='admincp.php?action=languages&amp;do=add' style='display:flex;gap:10px;align-items:center'>"
				. "<input type='hidden' name='uri' value='" . tt_h($f) . "' />"
				. "<input type='text' name='name' class='acp-input' maxlength='50' style='max-width:260px' value='" . tt_h(ucfirst(str_replace(array('_', '-'), ' ', substr($f, 0, -4)))) . "' required />"
				. "<span style='flex:1;font-size:12px' class='acp-muted'>$pct%</span>"
				. "<button type='submit' class='acp-btn acp-btn-primary'><i class='fa-solid fa-plus' aria-hidden='true'></i> " . tt_t("ACP_ADD", "Add") . "</button></form></td></tr>";
		}
		echo "</tbody></table></div>";
	} else
		echo "<div class='acp-empty' style='padding:14px 16px'>" . tt_t("ACP_LANG_FREE_NONE", "Every language file of languages/ is in the list.") . "</div>";
	echo "</div>";

	// new language from English
	echo "<form method='post' action='admincp.php?action=languages&amp;do=create'><div class='acp-card'><div class='acp-card-head'><span class='acp-card-title'><i class='fa-solid fa-wand-magic-sparkles' aria-hidden='true'></i> " . tt_t("ACP_LANG_NEW", "New language (copy of English to translate)") . "</span></div>";
	echo "<div class='acp-form-grid'>"
		. "<div class='acp-field'><label for='nl_name'>" . T_("NAME") . " <span class='acp-req'>*</span></label><input type='text' id='nl_name' name='name' class='acp-input' maxlength='50' placeholder='Deutsch' required /><span class='acp-hint'>" . tt_t("ACP_LANG_NAME_HINT", "Shown to the members, best in the language itself (Deutsch, Français, Hrvatski).") . "</span></div>"
		. "<div class='acp-field'><label for='nl_key'>" . tt_t("ACP_LANG_KEY", "File name") . " <span class='acp-req'>*</span></label><input type='text' id='nl_key' name='key' class='acp-input' maxlength='31' pattern='[a-z][a-z0-9\\-]{1,30}' placeholder='german' required /><span class='acp-hint' id='nl_files'></span></div>"
		. "</div>";
	if (!$langDirOk)
		echo "<div class='acp-hint' style='padding:0 16px 12px;color:var(--danger,#d73a49);opacity:1'><i class='fa-solid fa-triangle-exclamation' aria-hidden='true'></i> " . tt_t("ACP_LANG_NOT_WRITABLE", "The folder languages/ is not writable - copy the files by FTP instead.") . "</div>";
	echo "<div class='acp-foot'><span class='acp-muted' style='font-size:12.5px'>" . tt_t("ACP_LANG_NEW_NOTE", "All texts stay English until you translate the new files; the new language is in the list at once.") . "</span>"
		. "<button type='submit' class='acp-btn acp-btn-primary'" . ($langDirOk ? "" : " disabled") . "><i class='fa-solid fa-plus' aria-hidden='true'></i> " . tt_t("ACP_LANG_CREATE", "Create language") . "</button></div></div></form>";
	echo "<script>
	(function () {
		var k = document.getElementById('nl_key'), out = document.getElementById('nl_files'), parts = " . json_encode(array_values($parts)) . ";
		function show() {
			var v = k.value.toLowerCase().replace(/[^a-z0-9-]/g, '');
			if (v !== k.value) k.value = v;
			out.textContent = v ? 'languages/' + v + '.php' + parts.map(function (p) { return ', ' + v + '_' + p + '.php'; }).join('') : '';
		}
		k.addEventListener('input', show); show();
	})();
	</script>";
	echo "</div>";

	end_frame();
	stdfoot();
	die;
}

//===| NEWS |===//
if ($action == "news" && $do == "view") {
	admin_stdhead(T_("NEWS_MANAGEMENT"));

	begin_frame(T_("NEWS"));
	echo "<div style='margin-top:10px' align='center'>[<a href='admincp.php?action=news&amp;do=add'><b>".tt_t("ACP_NEWS_ADD", "Add news item")."</b></a>]<br /><br /></div>";

	$res = SQL_Query_exec("SELECT n.*, u.username FROM news n LEFT JOIN users u ON u.id = n.userid ORDER BY n.added DESC");
	if (admin_num_rows($res) > 0) {
		while ($arr = admin_fetch_assoc($res)) {
			$newsid = (int)$arr["id"];
			$body = format_comment($arr["body"]);
			$added = tt_h($arr["added"]) . " GMT (" . acp_ago($arr["added"]) . ")";
			$by = ($arr["username"] == "") ? tt_t("UNKNOWN", "Unknown") : acp_user_link($arr["userid"], $arr["username"]);

			print("<br />");
			print("<table class='table_table' width='100%' border='0' cellspacing='0' cellpadding='10'>
				<tr>
					<td class='table_col1' style='border-color:#084B8A'>
						<b>".tt_t("ACP_TITLE", "Title")."</b>: <b>".tt_h($arr["title"])."</b> -
						<b>".tt_t("ACP_ADDED_ON", "Added on")."</b>: $added -
						<b>".tt_t("ACP_BY", "by")."</b>: $by -
						[<a href='admincp.php?action=news&amp;do=edit&amp;newsid=$newsid'><b>".T_("EDIT")."</b></a>] -
						[<a href='admincp.php?action=news&amp;do=delete&amp;newsid=$newsid".tt_csrf_qs()."'".acp_confirm(tt_t("ACP_CONFIRM_DELETE_NEWS", "Really delete this news item?"))."><b>".T_("DELETE")."</b></a>]
					</td>
				</tr>
				<tr valign='top'><td style='border:1px solid; border-color:#084B8A'>$body</td></tr>
			</table>\n");
		}
	} else {
		echo acp_note(tt_t("ACP_NO_NEWS", "No news posted."));
	}

	end_frame();
	stdfoot();
	die;
}

if ($action == "news" && $do == "takeadd") {
	acp_need_post();
	$body  = trim((string)($_POST["body"] ?? ''));
	$title = trim((string)($_POST["title"] ?? ''));

	if ($body === '')
		show_error_msg(T_("ERROR"), tt_t("ACP_NEWS_EMPTY", "The news item cannot be empty!"), 1);
	if ($title === '')
		show_error_msg(T_("ERROR"), tt_t("ACP_NEWS_TITLE_EMPTY", "The news title cannot be empty!"), 1);

	// "added" is always the current time (the posted value went into SQL unescaped)
	SQL_Query_exec("INSERT INTO news (userid, added, body, title) VALUES (" . (int)$CURUSER['id'] . ", " . tt_sqlq(get_date_time()) . ", " . tt_sqlq($body) . ", " . tt_sqlq($title) . ")");

	if (mysqli_affected_rows($GLOBALS["DBconnector"]) == 1)
		tt_redirect("admincp.php?action=news&do=view", tt_t("ACP_NEWS_ADDED", "The news item was added successfully."), "success");
	else
		show_error_msg(T_("ERROR"), tt_t("ACP_NEWS_ADD_FAILED", "Unable to add news."), 1);
}

if ($action == "news" && $do == "add") {
	admin_stdhead(T_("NEWS_MANAGEMENT"));

	begin_frame(tt_t("ACP_NEWS_ADD", "Add news item"));
	print("<center><form method='post' action='admincp.php' name='news'>\n");
	print("<input type='hidden' name='action' value='news' />\n");
	print("<input type='hidden' name='do' value='takeadd' />\n");
	print("<br /><b>".tt_t("ACP_NEWS_TITLE", "News title").":</b> <input type='text' class='btnHuge' name='title' /><br />\n");
	echo "<br />".textbbcode("news", "body");
	print("<input type='submit' class='btnSubmit' value='".tt_h(T_("SUBMIT"))."' />\n");
	print("</form><br /><br /></center>\n");
	end_frame();
	stdfoot();
	die;
}

if ($action == "news" && $do == "edit") {
	$newsid = (int)($_GET["newsid"] ?? 0);
	if (!is_valid_id($newsid))
		show_error_msg(T_("ERROR"), tt_t("ACP_NEWS_INVALID_ID", "Invalid news item ID."), 1);

	$res = SQL_Query_exec("SELECT * FROM news WHERE id=$newsid");
	if (admin_num_rows($res) != 1)
		show_error_msg(T_("ERROR"), sprintf(tt_t("ACP_NEWS_NOT_FOUND", "No news item with ID %s."), $newsid), 1);
	$arr = admin_fetch_assoc($res);

	if ($_SERVER['REQUEST_METHOD'] == 'POST') {
		$body  = trim((string)($_POST['body'] ?? ''));
		$title = trim((string)($_POST['title'] ?? ''));
		if ($body === "")
			show_error_msg(T_("ERROR"), T_("FORUMS_BODY_CANNOT_BE_EMPTY"), 1);
		if ($title === "")
			show_error_msg(T_("ERROR"), tt_t("ACP_TITLE_EMPTY", "Title cannot be empty!"), 1);

		// title was put into SQL unescaped (SQL injection)
		SQL_Query_exec("UPDATE news SET body=" . tt_sqlq($body) . ", title=" . tt_sqlq($title) . " WHERE id=$newsid");

		$returnto = (string)($_POST['returnto'] ?? '');
		tt_redirect($returnto !== '' ? $returnto : "admincp.php?action=news&do=view", tt_t("ACP_NEWS_EDITED", "The news item was edited successfully."), "success");
	}

	admin_stdhead(T_("NEWS_MANAGEMENT"));
	begin_frame(tt_t("ACP_NEWS_EDIT", "Edit news"));
	print("<form method='post' action='admincp.php?action=news&amp;do=edit&amp;newsid=$newsid' name='news'>\n");
	print("<center>");
	print("<input type='hidden' name='returnto' value='".tt_h($_GET['returnto'] ?? '')."' />\n");
	print("<br /><b>".tt_t("ACP_NEWS_TITLE", "News title").": </b><input type='text' name='title' class='btnHuge' value=\"".tt_h($arr['title'])."\" /><br />\n");
	echo textbbcode("news", "body", $arr["body"]);
	print("<input type='submit' class='button' value='".tt_h(T_("SUBMIT"))."' /><br /><br />\n");
	print("</center>\n");
	print("</form>\n");
	end_frame();
	stdfoot();
	die;
}

if ($action == "news" && $do == "delete") {
	tt_csrf_require();
	$newsid = (int)($_GET["newsid"] ?? 0);
	if (!is_valid_id($newsid))
		show_error_msg(T_("ERROR"), tt_t("ACP_NEWS_INVALID_ID", "Invalid news item ID."), 1);

	SQL_Query_exec("DELETE FROM news WHERE id=$newsid");
	SQL_Query_exec("DELETE FROM comments WHERE news = $newsid");

	tt_redirect("admincp.php?action=news&do=view", tt_t("ACP_NEWS_DELETED", "The news item was deleted successfully."), "success");
}

///////////////// BLOCKS MANAGEMENT /////////////
function admin_blocks_table($res, $title, $icon, $state)
{
	$rows = array();
	while ($b = admin_fetch_assoc($res)) $rows[] = $b;

	echo '<div class="acp-card">';
	echo '<div class="acp-card-head"><span class="acp-card-title"><i class="fa-solid ' . $icon . '" aria-hidden="true"></i> ' . $title . '</span>';
	echo '<span class="acp-pill acp-pill-' . $state . '">' . count($rows) . '</span></div>';

	if (!count($rows)) {
		echo '<div class="acp-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i> ' . tt_t("ACP_BLOCKS_NONE", "No blocks in this group") . '</div>';
	} else {
		echo '<div class="acp-table-wrap"><table class="acp-table">';
		echo '<thead><tr><th>' . T_("NAME") . '</th><th>' . T_("DESCRIPTION") . '</th><th class="acp-c">' . T_("_POSITION_") . '</th><th class="acp-c">' . T_("_SORT_") . '</th><th class="acp-c">' . tt_t("ACP_PREVIEW", "Preview") . '</th></tr></thead><tbody>';
		foreach ($rows as $b) {
			$pos = strtolower(trim($b["position"]));
			$pos_icon = ($pos == "left") ? "fa-arrow-left" : (($pos == "right") ? "fa-arrow-right" : "fa-arrows-left-right-to-line");
			$pos_txt = ($pos == "left") ? T_("_LEFT_") : (($pos == "right") ? T_("_RIGHT_") : T_("_MIDDLE_"));
			echo '<tr>';
			echo '<td class="acp-strong">' . tt_h($b["named"]) . '</td>';
			echo '<td class="acp-muted">' . tt_h($b["description"]) . '</td>';
			echo '<td class="acp-c"><span class="acp-tag"><i class="fa-solid ' . $pos_icon . '" aria-hidden="true"></i> ' . $pos_txt . '</span></td>';
			echo '<td class="acp-c"><span class="acp-num">' . (int)$b["sort"] . '</span></td>';
			echo '<td class="acp-c"><a class="acp-icon-btn" href="blocks-edit.php?preview=true&amp;name=' . urlencode($b["name"]) . '#' . tt_h($b["name"]) . '" target="_blank" title="' . tt_h(tt_t("ACP_PREVIEW", "Preview")) . '"><i class="fa-solid fa-eye" aria-hidden="true"></i></a></td>';
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	}
	echo '</div>';
}

if ($action == "blocks" && $do == "view") {
	admin_stdhead(T_("_BLC_MAN_"));

	begin_frame(T_("_BLC_MAN_"));

	$enabled  = SQL_Query_exec("SELECT named, name, description, position, sort FROM blocks WHERE enabled=1 ORDER BY position, sort");
	$disabled = SQL_Query_exec("SELECT named, name, description, position, sort FROM blocks WHERE enabled=0 ORDER BY position, sort");

	echo '<div class="acp-wrap">';
	echo '<div class="acp-toolbar">';
	echo '<div class="acp-intro"><i class="fa-solid fa-cubes" aria-hidden="true"></i> ' . tt_t("ACP_BLOCKS_INTRO", "Overview of all blocks on the site. To enable, disable or move blocks use <b>Edit Blocks</b>.") . '</div>';
	echo '<a class="acp-btn acp-btn-primary" href="blocks-edit.php"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> ' . tt_t("ACP_BLOCKS_EDIT", "Edit Blocks") . '</a>';
	echo '</div>';

	admin_blocks_table($enabled, tt_t("ACP_BLOCKS_ENABLED", "Enabled blocks"), "fa-toggle-on", "on");
	admin_blocks_table($disabled, tt_t("ACP_BLOCKS_DISABLED", "Disabled blocks"), "fa-toggle-off", "off");

	echo '</div>';

	end_frame();
	stdfoot();
	die;
}


//===| Categories |===//
// The table can have the old "image" column and/or the new fa_icon / fa_color columns.
if ($action == "categories") {
	$CAT_HAS_IMAGE = admin_column_exists("categories", "image");
	$CAT_HAS_FA    = admin_column_exists("categories", "fa_icon") && admin_column_exists("categories", "fa_color");
}

/** Reads and checks the category form, returns array(column => SQL value). */
function acp_category_from_post($hasImage, $hasFa)
{
	$parent_cat = trim((string)($_POST['parent_cat'] ?? ''));
	$name       = trim((string)($_POST['name'] ?? ''));
	if ($parent_cat === "")
		show_error_msg(T_("ERROR"), tt_t("ACP_CAT_PARENT_EMPTY", "Parent category cannot be empty!"), 1);
	if ($name === "")
		show_error_msg(T_("ERROR"), tt_t("ACP_CAT_SUB_EMPTY", "Sub category cannot be empty!"), 1);

	$set = array(
		'parent_cat' => tt_sqlq($parent_cat),
		'name'       => tt_sqlq($name),
		'sort_index' => (int)($_POST['sort_index'] ?? 0),
	);
	if ($hasImage)
		$set['image'] = tt_sqlq(basename(trim((string)($_POST['image'] ?? ''))));
	if ($hasFa) {
		$icon  = trim((string)($_POST['fa_icon'] ?? ''));
		$color = trim((string)($_POST['fa_color'] ?? ''));
		if ($icon !== '' && !acp_valid_fa_icon($icon))
			show_error_msg(T_("ERROR"), tt_t("ACP_CAT_BAD_ICON", "The icon must look like fa-film (Font Awesome name)."), 1);
		if ($color !== '' && !acp_valid_color($color))
			show_error_msg(T_("ERROR"), tt_t("ACP_CAT_BAD_COLOR", "The colour must look like #3498db."), 1);
		$set['fa_icon']  = tt_sqlq($icon);
		$set['fa_color'] = tt_sqlq($color);
	}
	return $set;
}

/** The fields of the add / edit category form (cards with labels, number field with - / +, icon preview). */
function acp_category_fields($arr, $hasImage, $hasFa)
{
	$parents = array();
	$r = SQL_Query_exec("SELECT DISTINCT parent_cat FROM categories ORDER BY parent_cat");
	while ($row = admin_fetch_assoc($r)) $parents[] = (string)$row['parent_cat'];

	$out  = "<div class='acp-form-grid'>";
	$out .= "<div class='acp-field'><label for='cat_parent'>" . tt_t("ACP_CAT_PARENT", "Parent category") . " <span class='acp-req'>*</span></label>"
		. "<input type='text' id='cat_parent' name='parent_cat' class='acp-input' list='cat_parents' maxlength='30' value=\"" . tt_h($arr['parent_cat'] ?? '') . "\" required />"
		. "<datalist id='cat_parents'>";
	foreach ($parents as $pc) $out .= "<option value=\"" . tt_h($pc) . "\">";
	$out .= "</datalist><span class='acp-hint'>" . tt_t("ACP_CAT_GROUP_NOTE", "All subcategories with EXACTLY the same parent category are grouped") . "</span></div>";
	$out .= "<div class='acp-field'><label for='cat_name'>" . tt_t("ACP_CAT_SUB", "Sub category") . " <span class='acp-req'>*</span></label>"
		. "<input type='text' id='cat_name' name='name' class='acp-input' maxlength='30' value=\"" . tt_h($arr['name'] ?? '') . "\" required /></div>";
	$out .= "<div class='acp-field'><label>" . T_("_SORT_") . "</label>" . acp_num_input('sort_index', (int)($arr['sort_index'] ?? 0), 0, 9999) . "</div>";
	if ($hasImage)
		$out .= "<div class='acp-field'><label for='cat_image'>" . tt_t("ACP_IMAGE", "Image") . "</label>"
			. "<input type='text' id='cat_image' name='image' class='acp-input' value=\"" . tt_h($arr['image'] ?? '') . "\" /><span class='acp-hint'>images/categories/...</span></div>";
	if ($hasFa) {
		$icon  = (string)($arr['fa_icon'] ?? '');
		$color = acp_valid_color($arr['fa_color'] ?? '') ? (string)$arr['fa_color'] : '';
		$out .= "<div class='acp-field'><label for='cat_icon'>" . tt_t("ACP_CAT_ICON", "Icon (e.g. fa-film)") . "</label><div class='acp-inline'>"
			. "<span class='acp-caticon'><i id='cat_icon_prev' class='fas " . (acp_valid_fa_icon($icon) ? tt_h($icon) : 'fa-folder') . "' style='color:" . ($color !== '' ? tt_h($color) : 'silver') . "'></i></span>"
			. "<input type='text' id='cat_icon' name='fa_icon' class='acp-input' maxlength='40' placeholder='fa-film' value=\"" . tt_h($icon) . "\" /></div>"
			. "<span class='acp-hint'><a href='https://fontawesome.com/search?ic=free' target='_blank' rel='noopener'>fontawesome.com</a></span></div>";
		$out .= "<div class='acp-field'><label for='cat_color'>" . tt_t("ACP_CAT_COLOR", "Icon colour (e.g. #3498db)") . "</label><div class='acp-inline'>"
			. "<input type='color' class='acp-color' id='cat_color_pick' value='" . ($color !== '' ? tt_h(strtolower(strlen($color) === 4 ? '#' . $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3] : $color)) : '#c0c0c0') . "' aria-label='" . tt_h(tt_t("ACP_CAT_COLOR", "Icon colour")) . "' />"
			. "<input type='text' id='cat_color' name='fa_color' class='acp-input' maxlength='7' placeholder='#3498db' value=\"" . tt_h($color) . "\" /></div></div>";
		$out .= "<script>
		(function () {
			var ic = document.getElementById('cat_icon'), col = document.getElementById('cat_color'), pick = document.getElementById('cat_color_pick'), prev = document.getElementById('cat_icon_prev');
			function show() {
				prev.className = 'fas ' + (/^fa-[a-z0-9-]{1,40}$/.test(ic.value.trim()) ? ic.value.trim() : 'fa-folder');
				prev.style.color = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(col.value.trim()) ? col.value.trim() : 'silver';
			}
			ic.addEventListener('input', show);
			col.addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(col.value.trim())) pick.value = col.value.trim().toLowerCase(); show(); });
			pick.addEventListener('input', function () { col.value = pick.value; show(); });
		})();
		</script>";
	}
	$out .= "</div>";
	return $out;
}

if ($action == "categories" && $do == "view") {
	admin_stdhead(T_("CATEGORY_MANAGEMENT"));

	begin_frame(T_("TORRENT_CATEGORIES"));
	$sql = SQL_Query_exec("SELECT * FROM categories ORDER BY sort_index ASC, parent_cat ASC, name ASC");
	$total = admin_num_rows($sql);

	echo "<div class='acp-wrap'>";
	echo "<div class='acp-toolbar'><div class='acp-intro'><i class='fa-solid fa-folder-tree' aria-hidden='true'></i> " . tt_t("ACP_CAT_INTRO", "Torrent categories. Subcategories with the same parent category are shown together.") . "</div>"
		. "<a class='acp-btn acp-btn-primary' href='admincp.php?action=categories&amp;do=add'><i class='fa-solid fa-plus' aria-hidden='true'></i> " . tt_t("ACP_CAT_ADD", "Add new category") . "</a></div>";
	echo "<div class='acp-card'><div class='acp-card-head'><span class='acp-card-title'><i class='fa-solid fa-folder-open' aria-hidden='true'></i> " . T_("TORRENT_CATEGORIES") . "</span><span class='acp-pill acp-pill-on'>" . (int)$total . "</span></div>";
	echo "<div class='acp-table-wrap'><table class='acp-table'><thead><tr>"
		. "<th class='acp-c' style='width:70px'>" . T_("_SORT_") . "</th>"
		. "<th>" . tt_t("ACP_CAT_PARENT", "Parent category") . "</th>"
		. "<th>" . tt_t("ACP_CAT_SUB", "Sub category") . "</th>"
		. "<th class='acp-c' style='width:80px'>" . tt_t("ACP_ICON", "Icon") . "</th>"
		. "<th style='width:110px;text-align:right'>" . tt_t("ACP_ACTION", "Action") . "</th>"
		. "</tr></thead><tbody>";
	if (!$total)
		echo "<tr><td colspan='5' class='acp-empty'>" . tt_t("ACP_CAT_NONE", "No categories yet.") . "</td></tr>";
	while ($row = admin_fetch_assoc($sql)) {
		$id = (int)$row['id'];
		if ($CAT_HAS_FA && acp_valid_fa_icon($row["fa_icon"]))
			$icon = "<i class='fas " . tt_h($row["fa_icon"]) . "' style='color:" . (acp_valid_color($row["fa_color"]) ? $row["fa_color"] : "silver") . "' title='" . tt_h($row["name"]) . "'></i>";
		elseif ($CAT_HAS_IMAGE && !empty($row["image"]))
			$icon = "<img src='images/categories/" . tt_h(basename($row["image"])) . "' alt='" . tt_h($row["name"]) . "' />";
		else
			$icon = "<i class='fas fa-folder' style='color:silver'></i>";

		echo "<tr>"
			. "<td class='acp-c'><span class='acp-num'>" . (int)$row['sort_index'] . "</span></td>"
			. "<td><span class='acp-tag'>" . tt_h($row['parent_cat']) . "</span></td>"
			. "<td class='acp-strong'>" . tt_h($row['name']) . "</td>"
			. "<td class='acp-c'><span class='acp-caticon'>$icon</span></td>"
			. "<td class='acp-actions-cell'>"
			. "<a class='acp-icon-btn' href='admincp.php?action=categories&amp;do=edit&amp;id=$id' title='" . tt_h(T_("EDIT")) . "'><i class='fa-solid fa-pen' aria-hidden='true'></i></a>"
			. "<a class='acp-icon-btn acp-icon-del' href='admincp.php?action=categories&amp;do=delete&amp;id=$id' title='" . tt_h(T_("DELETE")) . "'><i class='fa-solid fa-trash' aria-hidden='true'></i></a>"
			. "</td></tr>";
	}
	echo "</tbody></table></div></div></div>";
	end_frame();
	stdfoot();
	die;
}

if ($action == "categories" && $do == "edit") {
	$id = (int)($_GET["id"] ?? 0);
	if (!is_valid_id($id))
		show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);

	$res = SQL_Query_exec("SELECT * FROM categories WHERE id=$id");
	if (admin_num_rows($res) != 1)
		show_error_msg(T_("ERROR"), sprintf(tt_t("ACP_CAT_NOT_FOUND", "No category with ID %s."), $id), 1);
	$arr = admin_fetch_assoc($res);

	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$set = acp_category_from_post($CAT_HAS_IMAGE, $CAT_HAS_FA);
		$parts = array();
		foreach ($set as $col => $val) $parts[] = "`$col`=$val";
		SQL_Query_exec("UPDATE categories SET " . implode(", ", $parts) . " WHERE id=$id");
		tt_redirect("admincp.php?action=categories&do=view", tt_t("ACP_CAT_EDITED", "The category was edited successfully."), "success");
	}

	admin_stdhead(T_("CATEGORY_MANAGEMENT"));
	begin_frame(T_("CATEGORY_EDIT"));
	echo "<div class='acp-wrap' style='max-width:820px'><form method='post' action='admincp.php?action=categories&amp;do=edit&amp;id=$id'>";
	echo "<div class='acp-card'><div class='acp-card-head'><span class='acp-card-title'><i class='fa-solid fa-pen' aria-hidden='true'></i> " . tt_h($arr['parent_cat'] . " / " . $arr['name']) . "</span></div>";
	echo acp_category_fields($arr, $CAT_HAS_IMAGE, $CAT_HAS_FA);
	echo "</div><div class='acp-actions'><a class='acp-btn' href='admincp.php?action=categories&amp;do=view'><i class='fa-solid fa-xmark' aria-hidden='true'></i> " . tt_t("ACP_CANCEL", "Cancel") . "</a>"
		. "<button type='submit' class='acp-btn acp-btn-primary'><i class='fa-solid fa-floppy-disk' aria-hidden='true'></i> " . T_("SUBMIT") . "</button></div></form></div>";
	end_frame();
	stdfoot();
	die;
}

if ($action == "categories" && $do == "delete") {
	$id = (int)($_GET["id"] ?? 0);
	if (!is_valid_id($id))
		show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);

	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$newcatid = (int)($_POST["newcat"] ?? 0);
		// the new category must exist and must not be the one that is deleted
		if ($newcatid == $id || admin_row_count("categories", "WHERE id=$newcatid") != 1)
			show_error_msg(T_("ERROR"), tt_t("ACP_CAT_MOVE_INVALID", "Choose another existing category for the torrents."), 1);

		SQL_Query_exec("UPDATE torrents SET category=$newcatid WHERE category=$id"); //move torrents to a new cat
		SQL_Query_exec("DELETE FROM categories WHERE id=$id"); //delete old cat
		write_log("Category ID $id was deleted by <b>" . tt_h($CURUSER["username"]) . "</b> (torrents moved to category $newcatid)");

		tt_redirect("admincp.php?action=categories&do=view", tt_t("ACP_CAT_DELETED", "Category deleted."), "success");
	}

	admin_stdhead(T_("CATEGORY_MANAGEMENT"));
	begin_frame(T_("CATEGORY_DEL"));
	echo "<div class='acp-wrap' style='max-width:820px'><form method='post' action='admincp.php?action=categories&amp;do=delete&amp;id=$id'>";
	echo "<div class='acp-card'><div class='acp-card-head'><span class='acp-card-title'><i class='fa-solid fa-trash' aria-hidden='true' style='color:var(--danger,#d73a49)'></i> " . T_("CATEGORY_DEL") . "</span></div>";
	echo "<div class='acp-field' style='padding-bottom:16px'><label for='cat_newcat'>" . tt_t("ACP_CAT_MOVE_TO", "Move all torrents of this category to") . "</label><select id='cat_newcat' name='newcat' class='acp-input'>";
	$cres = SQL_Query_exec("SELECT id, parent_cat, name FROM categories WHERE id != $id ORDER BY parent_cat, sort_index");
	while ($c = admin_fetch_assoc($cres))
		echo "<option value='" . (int)$c["id"] . "'>" . tt_h($c["parent_cat"] . " / " . $c["name"]) . "</option>";
	echo "</select></div></div><div class='acp-actions'><a class='acp-btn' href='admincp.php?action=categories&amp;do=view'><i class='fa-solid fa-xmark' aria-hidden='true'></i> " . tt_t("ACP_CANCEL", "Cancel") . "</a>"
		. "<button type='submit' class='acp-btn acp-btn-danger-solid'><i class='fa-solid fa-trash' aria-hidden='true'></i> " . T_("DELETE") . "</button></div></form></div>";
	end_frame();
	stdfoot();
	die;
}

if ($action == "categories" && $do == "takeadd") {
	acp_need_post();
	$set = acp_category_from_post($CAT_HAS_IMAGE, $CAT_HAS_FA);
	SQL_Query_exec("INSERT INTO categories (`" . implode("`, `", array_keys($set)) . "`) VALUES (" . implode(", ", $set) . ")");

	if (mysqli_affected_rows($GLOBALS["DBconnector"]) == 1)
		tt_redirect("admincp.php?action=categories&do=view", tt_t("ACP_CAT_ADDED", "The category was added successfully."), "success");
	else
		show_error_msg(T_("ERROR"), tt_t("ACP_CAT_ADD_FAILED", "Unable to add category."), 1);
}

if ($action == "categories" && $do == "add") {
	admin_stdhead(T_("CATEGORY_MANAGEMENT"));

	begin_frame(T_("CATEGORY_ADD"));
	echo "<div class='acp-wrap' style='max-width:820px'><form method='post' action='admincp.php'>";
	echo "<input type='hidden' name='action' value='categories' /><input type='hidden' name='do' value='takeadd' />";
	echo "<div class='acp-card'><div class='acp-card-head'><span class='acp-card-title'><i class='fa-solid fa-plus' aria-hidden='true'></i> " . T_("CATEGORY_ADD") . "</span></div>";
	echo acp_category_fields(array(), $CAT_HAS_IMAGE, $CAT_HAS_FA);
	echo "</div><div class='acp-actions'><a class='acp-btn' href='admincp.php?action=categories&amp;do=view'><i class='fa-solid fa-xmark' aria-hidden='true'></i> " . tt_t("ACP_CANCEL", "Cancel") . "</a>"
		. "<button type='submit' class='acp-btn acp-btn-primary'><i class='fa-solid fa-plus' aria-hidden='true'></i> " . T_("SUBMIT") . "</button></div></form></div>";
	end_frame();
	stdfoot();
	die;
}
//===| End Categories |===//

if ($action == "whoswhere")
{
	admin_stdhead(T_("WHOS_WHERE"));

	$res = SQL_Query_exec("SELECT `id`, `username`, `page`, `last_access`
	FROM `users`
	WHERE `enabled` = 'yes'
	AND `status` = 'confirmed'
	AND `page` != ''
	ORDER BY `last_access`
	DESC LIMIT 100");

	begin_frame(tt_t("ACP_LAST_100_VIEWS", "Last 100 page views"));
	?>
	<br />
	<table border="0" cellpadding="4" cellspacing="0" width="80%" align="center" class="table_table">
	<tr>
		<th class="table_head" align="left"><?php echo T_("USERNAME"); ?></th>
		<th class="table_head" align="left"><?php echo tt_t("ACP_PAGE", "Page"); ?></th>
		<th class="table_head"><?php echo tt_t("ACP_ACCESSED", "Accessed"); ?></th>
	</tr>
	<?php while ($row = admin_fetch_assoc($res)): ?>
	<tr>
		<td class="table_col1" align="left"><?php echo acp_user_link($row["id"], $row["username"]); ?></td>
		<td class="table_col2" align="left"><?php echo tt_h($row["page"]); ?></td>
		<td class="table_col1" align="center"><?php echo acp_date($row["last_access"]); ?></td>
	</tr>
	<?php endwhile; ?>
	</table>
	<?php
	end_frame();
	stdfoot();
	die;
}


/**
 * Peer-ID as text: the first 8 bytes name the client ("-UT2210-" = µTorrent 2.2.1),
 * the other 12 bytes are random (binary) and are shown as short hex, so no broken
 * characters (the   signs) appear any more.
 * Returns array(client name, version, hex of the random part, raw prefix).
 */
function acp_peer_client($pid)
{
	$pid = (string)$pid;
	static $names = array(
		'UT' => 'µTorrent', 'UM' => 'µTorrent Mac', 'UW' => 'µTorrent Web', 'qB' => 'qBittorrent', 'TR' => 'Transmission',
		'DE' => 'Deluge', 'lt' => 'rTorrent (libTorrent)', 'LT' => 'libtorrent', 'AZ' => 'Vuze', 'BI' => 'BiglyBT',
		'BT' => 'BitTorrent', 'BW' => 'BitTorrent Web', 'KT' => 'KTorrent', 'TX' => 'Tixati', 'FD' => 'Free Download Manager',
		'WW' => 'WebTorrent', 'WD' => 'WebTorrent Desktop', 'XL' => 'Xunlei', 'SD' => 'Thunder', 'PI' => 'PicoTorrent',
		'FL' => 'Folx', 'BC' => 'BitComet', 'MO' => 'MonoTorrent', 'AR' => 'Ares', 'TL' => 'Tribler', 'LW' => 'LimeWire',
		'FW' => 'FrostWire', 'HL' => 'Halite', 'SZ' => 'Shareaza', 'XF' => 'Xfplay', 'A2' => 'aria2', 'RT' => 'Retriever',
	);
	if (preg_match('/^-([A-Za-z0-9]{2})([A-Za-z0-9.]{4})-/', $pid, $m)) {
		$code = $m[1];
		$name = $names[$code] ?? $code;
		// every version character is one number: 0-9, then A=10, B=11 ... ("0D80" = 0.13.8.0)
		$parts = array();
		foreach (str_split($m[2]) as $c)
			$parts[] = ctype_digit($c) ? (int)$c : (ctype_alpha($c) ? ord(strtoupper($c)) - 55 : 0);
		while (count($parts) > 2 && end($parts) === 0) array_pop($parts);
		$ver = implode('.', $parts);
		$rest = substr($pid, 8);
		return array($name, $ver, bin2hex($rest), '-' . $code . $m[2] . '-');
	}
	// other styles (old Shadow / Mainline "M7-2-0--"): show only the readable start
	$plain = preg_match('/^[\x21-\x7E]{1,8}/', $pid, $m) ? $m[0] : '';
	return array($plain !== '' ? $plain : tt_t("ACP_UNKNOWN_CLIENT", "Unknown"), '', bin2hex(substr($pid, strlen($plain))), $plain);
}

if ($action == "peers") {
	admin_stdhead(T_("PEERS_LIST"));

	begin_frame(T_("PEERS_LIST"));

	$count = admin_row_count("peers");
	$seeds = admin_row_count("peers", "WHERE seeder = 'yes'");
	$conn  = admin_row_count("peers", "WHERE connectable = 'yes'");

	$peersperpage = 50;
	list($pagertop, $pagerbottom, $limit) = pager($peersperpage, $count, "admincp.php?action=peers&amp;");

	echo "<style>
.acp-pstats{display:flex;flex-wrap:wrap;gap:10px;margin:6px 0 14px}
.acp-pstat{display:flex;align-items:center;gap:10px;padding:10px 14px;border:1px solid var(--border,#3a3a3a);border-radius:12px;background:var(--surface,#232323);min-width:150px}
.acp-pstat i{width:32px;height:32px;border-radius:9px;display:grid;place-items:center;background:color-mix(in srgb,var(--c) 16%,transparent);color:var(--c)}
.acp-pstat b{display:block;font-size:16px;font-variant-numeric:tabular-nums}
.acp-pstat small{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.05em;opacity:.7}
.acp-client{display:flex;flex-direction:column;gap:3px;min-width:0}
.acp-client b{font-weight:700;white-space:nowrap}
.acp-client b em{font-style:normal;font-weight:500;opacity:.7;margin-left:4px}
.acp-client code{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:11px;opacity:.55;white-space:nowrap}
.acp-port{display:inline-block;padding:1px 8px;border-radius:6px;font-size:11.5px;font-weight:700;color:#e08a00;background:rgba(224,138,0,.12);font-variant-numeric:tabular-nums}
.acp-tname{display:block;max-width:340px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
</style>";

	echo "<div class='acp-wrap' style='max-width:none'>";
	echo "<div class='acp-pstats'>"
		. "<div class='acp-pstat' style='--c:var(--link,#4c9be8)'><i class='fa-solid fa-network-wired'></i><div><b>" . number_format($count) . "</b><small>" . tt_t("ACP_PEERS_ALL", "Peers") . "</small></div></div>"
		. "<div class='acp-pstat' style='--c:#2ea44f'><i class='fa-solid fa-arrow-up'></i><div><b>" . number_format($seeds) . "</b><small>" . tt_t("ACP_SEEDERS", "Seeders") . "</small></div></div>"
		. "<div class='acp-pstat' style='--c:#d73a49'><i class='fa-solid fa-arrow-down'></i><div><b>" . number_format($count - $seeds) . "</b><small>" . tt_t("ACP_LEECHERS", "Leechers") . "</small></div></div>"
		. "<div class='acp-pstat' style='--c:#e0a800'><i class='fa-solid fa-plug-circle-check'></i><div><b>" . number_format($conn) . "</b><small>" . tt_t("ACP_CONNECTABLE_LONG", "Connectable") . "</small></div></div>"
		. "</div>";

	if ($count > $peersperpage) { print($pagertop); }

	// one query with JOINs instead of two queries per peer
	$hasClient = admin_column_exists("peers", "client");
	$result = SQL_Query_exec("SELECT p.*, u.username, t.name AS torrent_name FROM peers p LEFT JOIN users u ON u.id = p.userid LEFT JOIN torrents t ON t.id = p.torrent ORDER BY p.started DESC $limit");

	echo "<div class='acp-card'><div class='acp-card-head'><span class='acp-card-title'><i class='fa-solid fa-network-wired'></i> " . T_("PEERS_LIST") . "</span><span class='acp-pill acp-pill-on'>" . number_format($count) . "</span></div>";
	if (admin_num_rows($result) != 0) {
		echo "<div class='acp-table-wrap'><table class='acp-table'><thead><tr>"
			. "<th>" . T_("USERNAME") . "</th>"
			. "<th>" . tt_t("ACP_TORRENT_NAME", "Torrent name") . "</th>"
			. "<th class='acp-c'><i class='fa-solid fa-arrow-up admin-arrow-up' title='" . tt_h(T_("UPLOADED")) . "'></i></th>"
			. "<th class='acp-c'><i class='fa-solid fa-arrow-down admin-arrow-down' title='" . tt_h(T_("DOWNLOADED")) . "'></i></th>"
			. "<th>" . tt_t("ACP_CLIENT", "Client") . " / Peer-ID</th>"
			. "<th class='acp-c'>" . tt_t("ACP_PORT", "Port") . "</th>"
			. "<th class='acp-c'>" . tt_t("ACP_CONNECTABLE", "Conn") . "</th>"
			. "<th class='acp-c'>" . tt_t("ACP_SEED", "Seed") . "</th>"
			. "<th class='acp-c'>" . tt_t("ACP_STARTED", "Started") . "</th>"
			. "<th class='acp-c'>" . tt_t("ACP_LAST_ACTION", "Last action") . "</th>"
			. "</tr></thead><tbody>";

		while ($row = admin_fetch_assoc($result)) {
			$user = ($site_config['MEMBERSONLY'] && $row['username'] != '') ? acp_user_link($row['userid'], $row['username']) : tt_h($row["ip"]);
			$tid = (int)$row['torrent'];
			$turl = function_exists('tt_torrent_url') ? tt_torrent_url($tid, (string)$row['torrent_name']) : "torrents-details.php?id=$tid";
			$tname = function_exists('tt_unmojibake') ? tt_unmojibake((string)$row["torrent_name"]) : (string)$row["torrent_name"];
			list($cname, $cver, $chex, $cpre) = acp_peer_client($row["peer_id"]);
			// the client string sent by the client itself is better than our name list, when the tracker stores it
			if ($hasClient && trim((string)$row['client']) !== '') { $cname = (string)$row['client']; $cver = ''; }
			$upcls = ($row['uploaded'] < $row['downloaded']) ? 'acp-bad' : (($row['uploaded'] == 0) ? '' : 'acp-good');

			echo "<tr>"
				. "<td>$user</td>"
				. "<td><a class='acp-tname' href='$turl' title='" . tt_h($tname) . "'>" . tt_h($tname !== '' ? $tname : "#$tid") . "</a></td>"
				. "<td class='acp-c'><span class='$upcls'>" . mksize($row['uploaded']) . "</span></td>"
				. "<td class='acp-c'><span class='" . ($row['downloaded'] > 0 ? 'acp-bad' : '') . "'>" . mksize($row['downloaded']) . "</span></td>"
				. "<td><div class='acp-client'><b>" . tt_h($cname) . ($cver !== '' ? "<em>" . tt_h($cver) . "</em>" : "") . "</b>"
				. "<code title='" . tt_h($cpre . $chex) . "'>" . tt_h($cpre) . " " . tt_h(substr($chex, 0, 12)) . ($chex !== '' ? "&hellip;" : "") . "</code></div></td>"
				. "<td class='acp-c'><span class='acp-port'>" . (int)$row['port'] . "</span></td>"
				. "<td class='acp-c'>" . acp_yn($row['connectable']) . "</td>"
				. "<td class='acp-c'>" . acp_yn($row['seeder']) . "</td>"
				. "<td class='acp-c acp-muted'>" . acp_date($row['started']) . "</td>"
				. "<td class='acp-c acp-muted'>" . acp_ago($row['last_action']) . "</td>"
				. "</tr>";
		}
		echo "</tbody></table></div>";
	} else {
		echo "<div class='acp-empty'><i class='fa-solid fa-user-slash'></i> " . tt_t("ACP_NO_PEERS", "No peers") . "</div>";
	}
	echo "</div>";
	if ($count > $peersperpage) { print($pagerbottom); }
	echo "</div>";
	end_frame();
	stdfoot();
	die;
}


if ($action == "lastcomm")
{
	$count = admin_row_count("comments");
	list($pagertop, $pagerbottom, $limit) = pager(25, $count, "admincp.php?action=lastcomm&amp;");

	admin_stdhead(T_("LATEST_COMMENTS"));

	begin_frame(T_("LATEST_COMMENTS"));

	$has_req = admin_column_exists("comments", "req") && admin_table_exists("requests");
	$sel_req  = $has_req ? "c.req, r.request," : "0 AS req, '' AS request,";
	$join_req = $has_req ? "LEFT JOIN requests r ON c.req = r.id" : "";

	$res = SQL_Query_exec("
		SELECT
			c.id,
			c.text,
			c.user,
			c.torrent,
			c.news,
			$sel_req
			c.added,
			t.name,
			n.title,
			u.username
		FROM comments c
		LEFT JOIN torrents t ON c.torrent = t.id
		LEFT JOIN news n ON c.news = n.id
		$join_req
		LEFT JOIN users u ON c.user = u.id
		ORDER BY c.added DESC $limit
	");

	if ($count > 25) echo $pagertop;
	echo "<br />";
	while ($arr = admin_fetch_assoc($res))
	{
		$data = date("d M. Y H:i", utc_to_tz_time($arr["added"]));
		$coment = format_comment($arr["text"]);
		$tid = (int)$arr["torrent"];
		$nid = (int)$arr["news"];
		$rid = (int)$arr["req"];
		$cid = (int)$arr["id"];
		$type = $delc = $editc = '';

		// titles come from users (torrent names, requests) -> escaped (stored XSS before)
		if ($tid)
		{
			$type = '<b class="acp-bad">'.T_("TORRENTS").'</b> &bull; <a href="torrents-details.php?id='.$tid.'">'.tt_h($arr['name']).'</a>';
			$delc = 'comments.php?action=delete&amp;id='.$cid.'&amp;type=torrent&amp;delete=1';
			$editc = 'comments.php?id='.$cid.'&amp;type=torrent&amp;edit=1';
		}
		if ($nid)
		{
			$type = '<b class="acp-info">'.T_("NEWS").'</b> &bull; <a href="comments.php?type=news&amp;id='.$nid.'">'.tt_h($arr['title']).'</a>';
			$delc = 'comments.php?action=delete&amp;id='.$cid.'&amp;type=news&amp;delete=1';
			$editc = 'comments.php?id='.$cid.'&amp;type=news&amp;edit=1';
		}
		if ($rid)
		{
			$type = '<b class="acp-orange">'.T_("REQUESTS").'</b> &bull; <a href="reqall.php?Section=Request_Details&amp;id='.$rid.'">'.tt_h($arr['request']).'</a>';
			$delc = 'reqcomment.php?action=delete&amp;cid='.$cid;
			$editc = 'reqcomment.php?action=edit&amp;cid='.$cid;
		}

		echo "<table class='table_table' align='center' cellpadding='4' cellspacing='0' width='99%' border='1'>";
			echo "<tr>
				<td class='table_head'>".T_("USER[0]")."</td>
				<td class='table_head' width='13%'>".T_("DATE_ADDED")."</td>
				<td class='table_head' width='72%'>
					".$type."&nbsp; &nbsp;
					<a href='".$editc."'><i class='fa-solid fa-pen-to-square admin-action-icon admin-edit-icon' aria-hidden='true' title='".tt_h(T_("EDIT"))."'></i></a>&nbsp;
					<a href='".$delc."'><i class='fa-solid fa-trash admin-action-icon' aria-hidden='true' title='".tt_h(T_("DELETE"))."'></i></a>
				</td>
			</tr>";
			echo "<tr>
				<td class='table_col1'>".acp_user_link($arr["user"], $arr["username"])."</td>
				<td class='table_col2'><b>".$data."</b></td>
				<td id='blue' class='table_col1'>".$coment."</td>
			</tr>";
		echo "</table>";
		echo "<br />";
	}
	if ($count > 25) echo $pagerbottom;

	end_frame();
	stdfoot();
	die;
}


if ($action == "messagespy") {
	// Who may delete: same level as the Message Spy menu item (MESSAGESPY_DELETE_CLASS, default 8)
	$spy_can_delete    = (get_user_class() >= (int)tt_cfg('MESSAGESPY_DELETE_CLASS', 8));
	$spy_can_deleteall = (get_user_class() >= (int)tt_cfg('MESSAGESPY_DELETEALL_CLASS', 8));

	if ($do == "del") {
		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$spy_can_delete)
			acp_deny();

		$deleted = 0;
		if (!empty($_POST["delall"])) {
			if (!$spy_can_deleteall)
				acp_deny();
			SQL_Query_exec("DELETE FROM `messages` WHERE `location` IN ('in','both')");
			$deleted = mysqli_affected_rows($GLOBALS["DBconnector"]);
			write_log("Message Spy: ALL user messages ($deleted) were deleted by " . tt_h($CURUSER["username"]));
		} else {
			$ids = acp_int_list($_POST["del"] ?? array());
			if (!$ids)
				tt_redirect("admincp.php?action=messagespy", tt_t("NOTHING_SELECTED", "Nothing selected."), "warning");
			SQL_Query_exec("DELETE FROM `messages` WHERE `id` IN (" . implode(",", $ids) . ")");
			$deleted = mysqli_affected_rows($GLOBALS["DBconnector"]);
		}
		tt_redirect("admincp.php?action=messagespy", sprintf(tt_t("MESSAGES_DELETED_COUNT", "Deleted messages: %s"), "<b>" . (int)$deleted . "</b>"), $deleted > 0 ? "success" : "warning");
	}

	admin_stdhead(T_("MESSAGE_SPY"));

	$count = admin_row_count("messages", "WHERE location in ('in', 'both')");
	$perpage = 50;
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "admincp.php?action=messagespy&amp;");

	begin_frame(T_("MESSAGE_SPY"));

	$res = SQL_Query_exec("SELECT m.*, us.username AS sender_name, ur.username AS receiver_name FROM messages m LEFT JOIN users us ON us.id = m.sender LEFT JOIN users ur ON ur.id = m.receiver WHERE m.location in ('in', 'both') ORDER BY m.id DESC $limit");

	$mess   = number_format(admin_row_count("messages"));
	$read   = number_format(admin_row_count("messages", "WHERE unread = 'no'"));
	$unread = number_format(admin_row_count("messages", "WHERE unread = 'yes'"));
	$cols   = $spy_can_delete ? 4 : 3;

	echo "<div class='acp-wrap' style='max-width:none'>";
	echo "<div class='acp-toolbar'><div class='acp-stats'>"
		. "<span class='acp-stat'><i class='fa-solid fa-envelope' aria-hidden='true'></i>" . tt_t("ACP_MESSAGES", "Messages") . ": <b>$mess</b></span>"
		. "<span class='acp-stat'><i class='fa-solid fa-envelope-open' aria-hidden='true'></i>" . tt_t("ACP_READ", "Read") . ": <b>$read</b></span>"
		. "<span class='acp-stat'><i class='fa-solid fa-envelope-circle-check' aria-hidden='true'></i>" . tt_t("ACP_UNREAD", "Unread") . ": <b>$unread</b></span>"
		. "</div></div>";

	echo $pagertop;

	// own "check all" - does not depend on the theme loading checkAll()
	echo "<script>
	function spyCheckAll(src) {
		var boxes = document.querySelectorAll(\"#messagespy input[name='del[]']\");
		for (var i = 0; i < boxes.length; i++) boxes[i].checked = src.checked;
	}
	</script>\n";

	echo "<form id='messagespy' method='post' action='admincp.php?action=messagespy&amp;do=del'>";
	echo "<div class='acp-card'><div class='acp-table-wrap'><table class='acp-table acp-spy'><thead><tr>";
	if ($spy_can_delete)
		echo "<th class='acp-spy-chk'><input type='checkbox' name='checkall' onclick='spyCheckAll(this);' aria-label='" . tt_h(tt_t("ACP_CHECK_ALL", "Check all")) . "' /></th>";
	echo "<th class='acp-spy-who'>" . tt_t("ACP_INFO", "Info") . "</th><th>" . tt_t("ACP_TEXT", "Text") . "</th><th class='acp-spy-date'>" . tt_t("ACP_DATE", "Date") . "</th></tr></thead><tbody>";

	$rows = 0;
	while ($arr = admin_fetch_assoc($res)) {
		$rows++;
		$receiver = acp_user_link($arr["receiver"], $arr["receiver_name"]);
		if ((int)$arr["sender"] == 0)
			$sender = "<b style='color:" . tt_h($site_config["system_color"] ?? '') . "'>" . tt_t("ACP_SYSTEM", "System") . "</b>";
		else
			$sender = acp_user_link($arr["sender"], $arr["sender_name"]);
		$isRead = ($arr["unread"] != "yes");
		$msg = "<div class='acp-spy-msg'>" . format_comment($arr["msg"]) . "</div>";
		if (!empty($arr["subject"]))
			$msg = "<div class='acp-spy-subj'>" . tt_h($arr["subject"]) . "</div>" . $msg;

		echo "<tr>";
		if ($spy_can_delete)
			echo "<td class='acp-spy-chk'><input type='checkbox' name='del[]' value='" . (int)$arr["id"] . "' /></td>";
		echo "<td class='acp-spy-who'>"
			. "<div class='acp-spy-line'><span class='lbl'>" . tt_t("ACP_SENDER", "Sender") . "</span>$sender</div>"
			. "<div class='acp-spy-line'><span class='lbl'>" . tt_t("ACP_RECEIVER", "Receiver") . "</span>$receiver</div>"
			. "<div class='acp-spy-line'><span class='lbl'>" . tt_t("ACP_READ", "Read") . "</span><span class='acp-badge " . ($isRead ? "acp-badge-yes" : "acp-badge-no") . "'>" . ($isRead ? T_("YES") : T_("NO")) . "</span></div>"
			. "</td>"
			. "<td>$msg</td>"
			. "<td class='acp-spy-date'>" . acp_date($arr["added"]) . "</td>"
			. "</tr>";
	}
	if (!$rows)
		echo "<tr><td colspan='$cols' class='acp-empty'>" . tt_t("ACP_NO_MESSAGES", "No messages.") . "</td></tr>";
	echo "</tbody></table></div>";

	if ($spy_can_delete && $rows) {
		echo "<div class='acp-foot'><span class='acp-muted' style='font-size:12.5px'>" . tt_t("ACP_SPY_HINT", "Check the messages to delete.") . "</span><span style='display:flex;gap:8px'>";
		echo "<button type='submit' class='acp-btn acp-btn-danger'><i class='fa-solid fa-trash' aria-hidden='true'></i> " . tt_t("ACP_DELETE_CHECKED", "Delete checked") . "</button>";
		if ($spy_can_deleteall)
			echo "<button type='submit' class='acp-btn acp-btn-danger-solid' name='delall' value='1'" . acp_confirm(tt_t("ACP_CONFIRM_DELETE_ALL_MSG", "Delete ALL user messages?")) . "><i class='fa-solid fa-dumpster' aria-hidden='true'></i> " . tt_t("ACP_DELETE_ALL", "Delete all") . "</button>";
		echo "</span></div>";
	}
	echo "</div></form>";

	echo $pagerbottom;
	echo "</div>";

	end_frame();
	stdfoot();
	die;
}

if ($action == "torrentmanage")
{
	if (($_POST["do"] ?? '') == "delete") {
		if ($CURUSER["delete_torrents"] != "yes")
			acp_deny();
		$ids = acp_int_list($_POST["torrentids"] ?? array());
		if (!$ids)
			show_error_msg(T_("ERROR"), tt_t("ACP_NOTHING_SELECTED_BACK", "Nothing selected.") . " [<a href='admincp.php?action=torrentmanage'><b>" . T_("GO_BACK") . "</b></a>]", 1);
		foreach ($ids as $id) {
			deletetorrent($id);
			write_log("Torrent ID $id was deleted by " . tt_h($CURUSER["username"]));
		}
		tt_redirect("admincp.php?action=torrentmanage", tt_t("ACP_DELETED_OK", "Deleted successfully."), "success");
	}

	// raw text for SQL (escaped), escaped text for HTML
	$search = trim((string)($_GET["search"] ?? ''));
	$where = ($search === "") ? "" : "WHERE name LIKE " . tt_sqlq("%$search%");
	$count = admin_row_count("torrents", $where);

	$perpage = 250;
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "admincp.php?action=torrentmanage&amp;" . ($search !== '' ? "search=" . urlencode($search) . "&amp;" : ""));

	$res = SQL_Query_exec("SELECT t.id, t.name, t.seeders, t.leechers, t.visible, t.banned, t.external, t.owner, u.username FROM torrents t LEFT JOIN users u ON u.id = t.owner $where ORDER BY t.name $limit");

	admin_stdhead(T_("VIEW_TORRENTS"));

	begin_frame(T_("VIEW_TORRENTS"));
	?>

	<table align='center'><tr><td>

	<center>
		<form method='get' action='admincp.php'>
			<input type='hidden' name='action' value='torrentmanage' />
			<?php echo T_("SEARCH"); ?>: <input type='text' name='search' value='<?php echo tt_h($search); ?>' class='btnBig' />
			<input type='submit' class='button' value='<?php echo tt_h(T_("SEARCH")); ?>' />
		</form>
	</center>

	<?php if ($count > $perpage) { echo $pagertop; } else { echo "<br />"; } ?>

	<form id="myform" method='post' action='admincp.php?action=torrentmanage'>
		<input type='hidden' name='do' value='delete' />
		<table width='100%' cellpadding='4' cellspacing='0' align='center' class='table_table'>
			<tr>
				<th class='table_head' align='left'><?php echo tt_t("ACP_TORRENT_NAME", "Torrent name"); ?></th>
				<th class='table_head' align='left'>ID</th>
				<th class='table_head' align='left'><?php echo T_("UPLOADER"); ?></th>
				<th class='table_head'><?php echo tt_t("ACP_VISIBLE", "Visible"); ?></th>
				<th class="table_head"><i class="fa-solid fa-ban admin-status-icon admin-no" aria-hidden="true" title="<?php echo tt_h(tt_t("ACP_BANNED", "Banned")); ?>"></i></th>
				<th class="table_head"><i class="fa-solid fa-arrow-up admin-arrow-up" aria-hidden="true" title="<?php echo tt_h(tt_t("ACP_SEEDERS", "Seeders")); ?>"></i></th>
				<th class="table_head"><i class="fa-solid fa-arrow-down admin-arrow-down" aria-hidden="true" title="<?php echo tt_h(tt_t("ACP_LEECHERS", "Leechers")); ?>"></i></th>
				<th class='table_head'><?php echo T_("EDIT"); ?></th>
				<th class='table_head'>L|E</th>
				<?php if ($CURUSER["delete_torrents"] == "yes") { ?>
					<th class='table_head'><input type='checkbox' name='checkall' onclick='checkAll(this.form.id);' /></th>
				<?php } ?>
			</tr>
			<?php
			$returnto = urlencode($_SERVER['REQUEST_URI'] ?? 'admincp.php?action=torrentmanage');
			while ($row = admin_fetch_assoc($res))
			{
				$tid = (int)$row["id"];
				?>
				<tr>
					<td class='table_col1'><a href='torrents-details.php?id=<?php echo $tid; ?>'><?php echo tt_h(CutName($row["name"], 70)); ?></a></td>
					<td class='table_col2'><?php echo $tid; ?></td>
					<td class='table_col1'><?php echo ($row["username"] != '') ? class_user($row["username"]) : tt_t("UNKNOWN", "Unknown"); ?></td>
					<td class='table_col2'><?php echo acp_yn_text($row['visible'] == "yes"); ?></td>
					<td class='table_col1'><?php echo acp_yn_text($row['banned'] == "yes", false); ?></td>
					<td class='table_col2'><b class='acp-good'><?php echo number_format($row["seeders"]); ?></b></td>
					<td class='table_col1'><b class='acp-bad'><?php echo number_format($row["leechers"]); ?></b></td>
					<td class='table_col2'>
						<a href='torrents-edit.php?id=<?php echo $tid; ?>&amp;returnto=<?php echo $returnto; ?>'>
						<i class="fa-solid fa-pen-to-square admin-action-icon admin-edit-icon" aria-hidden="true" title="<?php echo tt_h(T_("EDIT")); ?>"></i></a>
					</td>
					<td class='table_col1'><?php echo acp_local_external($row['external']); ?></td>
					<?php if ($CURUSER["delete_torrents"] == "yes") { ?>
						<td class='table_col2' align='center'><input type='checkbox' name='torrentids[]' value='<?php echo $tid; ?>' /></td>
					<?php } ?>
				</tr>
			<?php } ?>
		</table>
		<?php if ($CURUSER["delete_torrents"] == "yes") { ?>
			<table width='100%'>
				<tr><td colspan='8' align='right'><input type='submit' class='btnSubmit2' value='<?php echo tt_h(tt_t("ACP_DELETE_CHECKED", "Delete checked")); ?>'<?php echo acp_confirm(tt_t("ACP_CONFIRM_DELETE_TORRENTS", "Really delete the checked torrents?")); ?> /></td></tr>
			</table>
		<?php } ?>
	</form>

	<?php if ($count > $perpage) { echo $pagerbottom; } else { echo "<br />"; } ?>

	</td></tr></table>

	<?php
	end_frame();
	stdfoot();
	die;
}

/** House icon (local) or globe (external torrent). */
function acp_local_external($external)
{
	if ($external != "yes")
		return "<i class='fa-solid fa-house admin-status-icon' aria-hidden='true' title='" . tt_h(tt_t("ACP_LOCAL_TORRENT", "Local torrent")) . "'></i>";
	return "<i class='fa-solid fa-globe admin-status-icon' aria-hidden='true' title='" . tt_h(tt_t("ACP_EXTERNAL_TORRENT", "External torrent")) . "'></i>";
}


if ($action == "sitelog") {
	$log_can_delete = (get_user_class() >= (int)tt_cfg('SITELOG_DELETE_CLASS', 10));

	if ($do == "del") {
		acp_need_post();
		if (!$log_can_delete)
			acp_deny();
		if (!empty($_POST["delall"]))
			SQL_Query_exec("DELETE FROM `log`");
		else {
			$ids = acp_int_list($_POST["del"] ?? array());
			if (!$ids)
				show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED"), 1);
			SQL_Query_exec("DELETE FROM `log` WHERE `id` IN (" . implode(",", $ids) . ")");
		}
		tt_redirect("admincp.php?action=sitelog", T_("CP_DELETED_ENTRIES"), "success");
	}

	admin_stdhead(T_("SITELOG"));

	$search = trim((string)($_GET['search'] ?? ''));
	$where = ($search !== '') ? "WHERE txt LIKE " . tt_sqlq("%$search%") : "";

	$count = admin_row_count("log", $where);
	$perpage = 100;
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "admincp.php?action=sitelog&amp;" . ($search !== '' ? "search=" . urlencode($search) . "&amp;" : ""));

	begin_frame(T_("SITELOG"));

	print("<form method='get' action='admincp.php'><div style='margin-top:10px; margin-bottom:15px' align='center'>");
	print("<input type='hidden' name='action' value='sitelog' />\n");
	print(T_("SEARCH").": <input type='text' class='btnBig' name='search' value='".tt_h($search)."' />\n");
	print("<input type='submit' class='button' value='".tt_h(T_("SUBMIT"))."' />\n");
	print("</div></form>\n");

	echo $pagertop;
	?>

	<form id='sitelog' action='admincp.php?action=sitelog&amp;do=del' method='post'>
		<table border="0" cellpadding="4" cellspacing="0" width="100%" align="center" class="table_table">
			<tr>
			<?php if ($log_can_delete) { ?>
				<th class="table_head"><input type="checkbox" name="checkall" onclick="checkAll(this.form.id)" /></th>
			<?php } ?>
				<th class="table_head"><?php echo tt_t("ACP_DATE", "Date"); ?></th>
				<th class="table_head"><?php echo tt_t("ACP_EVENT", "Event"); ?></th>
			</tr>

	<?php
	// background colour per event (the log text is written in English by the site; last match wins)
	$log_colors = array(
		'has deleted a recording of H&R' => '#3C5C7C', 'has exchanged' => '#955A00', 'has been banned' => '#4F4D4A',
		'has been disabled' => '#4F4D4A', 'has edited comment' => '#007A9F', 'has edited user' => '#00979F',
		'was edited by' => '#005FAD', 'was Uploaded by' => '#1A8E00', 'invites to' => '#342553',
		'because is dead by over 7 days' => '#B54500', 'because is dead by over 30 days' => '#B51E00',
		'has deleted one shout' => '#5A5A00', 'has deleted torrent' => '#EA0000', 'has deleted external torrent' => '#CC3000',
		'has deleted local torrent' => '#ED3700', 'has deleted account' => '#DF3400', 'has deleted comment' => '#903C3C',
		'was added to the Request section' => '#3B5015', 'deleted the request' => '#3F380E', 'has a low ratio' => '#8B1E60',
		'has rebuilt ratio' => '#6B1E8B', 'has been banned (Auto Leech warning)' => '#A91C4D', 'has changed password for user' => '#233F40',
		'has reseted passkey for user' => '#3E3E2D', 'has added a warning for user' => '#5F1640', 'has removed a warning for user' => '#5F1640',
		'has changed download for user' => '#3F3D77', 'has changed upload for user' => '#3F3D77', 'has changed Seed Bonus for user' => '#55466B',
		'has changed name for user' => '#3F5C7F', 'has changed email for user' => '#3F5C7F', 'has changed Reputation for user' => '#3F5C7F',
		'has changed Team for user' => '#233F40', 'has changed class for user' => '#233F40', 'has changed Invites' => '#233F40',
		'has banned on Forum user' => '#B35E3F', 'has banned to Comments user' => '#B35E3F', 'has banned on Shoutbox user' => '#B35E3F',
		'has removed ban on Forum for user' => '#723A25', 'has removed ban to Comments for user' => '#723A25', 'has removed ban on Shoutbox for user' => '#723A25',
		'has disabled user' => '#9E152C', 'has enabled user' => '#7E1325', 'has changed uploader rank for user' => '#3F5C7F',
		'has manual donation for user' => '#0080FF', 'has been promoted by System to' => '#756BA0', 'has been demoted by System to' => '#504D5C',
		'has sent a <b>Mass E-Mail</b>' => '#642EFE', 'has transferred to' => '#4B610B', 'has sent a mass PM' => '#0B3B39',
		'has settled all local torrents as' => '#778545',
	);

	$res = SQL_Query_exec("SELECT id, added, txt FROM log $where ORDER BY id DESC $limit");
	while ($arr = admin_fetch_assoc($res))
	{
		$color = '#999';
		foreach ($log_colors as $needle => $c)
			if (strpos($arr['txt'], $needle)) $color = $c;

		$date = date("d.M.Y", utc_to_tz_time($arr['added'])) . "<br /> " . date("H:i", utc_to_tz_time($arr['added']));

		print("<tr>");
		if ($log_can_delete)
			print("<td class='table_col2' align='center'><input type='checkbox' name='del[]' value='".(int)$arr["id"]."' /></td>");
		// log lines may contain user names, torrent names ... -> only safe HTML (no scripts)
		print("<td class='table_col1' align='center'>$date</td>
			<td class='table_col2' style='background-color:$color; color:white' align='left'>".tt_safe_html(stripslashes($arr["txt"]))."</td>
		</tr>\n");
	}

	if ($log_can_delete)
	{
		echo "<tr><td class='table_head' align='center' colspan='4'>\n";
		echo "<input type='submit' class='btnSubmit2' value='".tt_h(tt_t("ACP_DELETE_CHECKED", "Delete checked"))."' /> <input type='submit' class='btnSubmit' value='".tt_h(tt_t("ACP_DELETE_ALL", "Delete all"))."' name='delall'".acp_confirm(tt_t("ACP_CONFIRM_DELETE_LOG", "Delete the whole site log?"))." /></td></tr>";
	}
	echo "</table></form>";

	print($pagerbottom);

	end_frame();
	stdfoot();
	die;
}

if ($action == "cheats") {
	admin_stdhead(T_("DETECT_POSS_CHEATS"));

	$megabts = max(0, (int)($_POST['megabts'] ?? 0));
	$daysago = max(0, (int)($_POST['daysago'] ?? 0));

	begin_frame(T_("DETECT_POSS_CHEATS"));

	if ($daysago && $megabts) {
		$timeago   = 86400 * $daysago;            // was 84600 (typo)
		$bytesover = 1073741824 * $megabts;       // GB

		$result = SQL_Query_exec("SELECT id, username, added, uploaded, downloaded FROM users WHERE UNIX_TIMESTAMP('" . get_date_time() . "') - UNIX_TIMESTAMP(added) < $timeago AND status='confirmed' AND uploaded > $bytesover ORDER BY uploaded DESC");
		$num = admin_num_rows($result);

		echo acp_note("<span class='acp-info'>" . sprintf(tt_t("ACP_CHEATS_RESULT", "%s users that joined in the past %s days have more than %s GB uploaded"), "<b>$num</b>", "<b>$daysago</b>", "<b>$megabts</b>") . "</span>");

		if ($num > 0) {
			echo "<table class='table_table' cellpadding='4' align='center'>";
			echo "<tr>";
			echo "<td class='table_head' align='right'>#</td>";
			echo "<td class='table_head'>" .T_("USERNAME"). "</td>";
			echo "<td class='table_head'>" .T_("UPLOADED"). "</td>";
			echo "<td class='table_head'>" .T_("DOWNLOADED"). "</td>";
			echo "<td class='table_head'>" .T_("RATIO"). "</td>";
			echo "<td class='table_head'>" .T_("TORRENTS_POSTED"). "</td>";
			echo "<td class='table_head'>" .tt_t("ACP_DAILY_UPLOAD", "Daily upload"). "</td>";
			echo "<td class='table_head'>" .tt_t("ACP_CONTACT", "Contact"). "</td>";
			echo "<td class='table_head'>" .tt_t("ACP_JOINED", "Joined"). "</td>";
			echo "</tr>";

			$counter = 0;
			while ($u = admin_fetch_assoc($result)) {
				$counter++;
				$id = (int)$u["id"];
				$numtorrents = admin_row_count("torrents", "WHERE owner = $id");
				$days = max(1, (time() - sql_timestamp_to_unix_timestamp($u["added"])) / 86400);
				$dayUpload = $u["uploaded"] / $days;

				echo "<tr>";
				echo "<td align='right' class='table_col1'>$counter.</td>";
				echo "<td class='table_col2'>" . acp_user_link($id, $u["username"]) . "</td>";
				echo "<td class='table_col1'><span class='acp-good'>" . mksize($u["uploaded"]) . "</span></td>";
				echo "<td class='table_col2'><span class='acp-bad'>" . mksize($u["downloaded"]) . "</span></td>";
				echo "<td class='table_col1'>" . acp_ratio($u["uploaded"], $u["downloaded"]) . "</td>";
				echo "<td class='table_col2'><span class='" . ($numtorrents ? "acp-info" : "acp-muted") . "'><b>$numtorrents</b> " . T_("TORRENTS") . "</span></td>";
				echo "<td class='table_col1'>" . mksize($dayUpload) . "</td>";
				echo "<td align='center' class='table_col2'><a href='mailbox.php?compose&amp;id=$id'><i class='fa-solid fa-envelope admin-action-icon admin-edit-icon' aria-hidden='true' title='" . tt_h(tt_t("SEND_PM", "Send PM")) . "'></i></a></td>";
				echo "<td class='table_col1'>" . acp_ago($u["added"]) . "</td>";
				echo "</tr>";
			}
			echo "</table><br /><br />";
		}
	} else {
	?>
		<form action='admincp.php?action=cheats' method='post'><br />
			<table class='table_table' align='center' cellpadding='5' border='0'>
				<tr><td class='table_col1'><?php echo tt_t("ACP_CHEATS_DAYS", "Number of days joined"); ?>:</td><td class='table_col2'>&nbsp;<?php echo acp_num_input('daysago', '', 0, 9999); ?>&nbsp; <?php echo tt_t("TIME_DAYS", "days"); ?></td></tr>
				<tr><td class='table_col1'><?php echo tt_t("ACP_CHEATS_GB", "Gigabytes uploaded"); ?>:</td><td class='table_col2'>&nbsp;<?php echo acp_num_input('megabts', '', 0, 99999); ?>&nbsp; GB<br /></td></tr>
				<tr><td colspan='2' align='center'><br /><input type='submit' class='btnSubmit' value='<?php echo tt_h(T_("SEARCH")); ?>' /></td></tr>
			</table>
		</form>
	<?php
	}
	end_frame();
	stdfoot();
	die;
}


if ($action == "emailbans")
{
	$remove = (int)($_GET['remove'] ?? 0);
	if (is_valid_id($remove)) {
		tt_csrf_require();
		SQL_Query_exec("DELETE FROM email_bans WHERE id=$remove");
		write_log(sprintf(T_("EMAIL_BANS_REM"), $remove, tt_h($CURUSER["username"])));
		tt_redirect("admincp.php?action=emailbans", tt_t("ACP_EMAIL_BAN_REMOVED", "The ban has been removed."), "success");
	}

	if (($_GET["add"] ?? '') == '1') {
		acp_need_post();
		$mail_domain = trim((string)($_POST["mail_domain"] ?? ''));
		$comment = trim((string)($_POST["comment"] ?? ''));

		if ($mail_domain === '' || $comment === '')
			show_error_msg(T_("ERROR"), T_("MISSING_FORM_DATA").".", 1);

		SQL_Query_exec("INSERT INTO email_bans (added, addedby, mail_domain, comment) VALUES(" . tt_sqlq(get_date_time()) . ", " . (int)$CURUSER["id"] . ", " . tt_sqlq($mail_domain) . ", " . tt_sqlq($comment) . ")");

		write_log(sprintf(T_("EMAIL_BANS_ADD"), tt_h($mail_domain), tt_h($CURUSER["username"])));
		tt_redirect("admincp.php?action=emailbans", tt_t("ACP_EMAIL_BAN_ADDED", "The e-mail ban has been added."), "success");
	}

	admin_stdhead(T_("EMAIL_BANS"));

	begin_frame(T_("EMAILS_OR_DOMAINS_BANS"));

	print(acp_note(tt_t("ACP_EMAIL_BANS_INTRO", "You can block specific e-mail addresses or domains from signing up to your tracker")));
	print(acp_note("<b class='acp-bad'>" . tt_t("ACP_EMAIL_BANS_ADD", "Add e-mail or domain ban") . "</b>"));

	print("<form method='post' action='admincp.php?action=emailbans&amp;add=1'>\n");
	print("<table border='0' cellspacing='0' cellpadding='5' align='center'>\n");
	print("<tr><td align='right'>".tt_t("ACP_EMAIL_OR_DOMAIN", "E-mail address or domain to ban")."</td><td><input type='text' name='mail_domain' size='45' /></td></tr>\n");
	print("<tr><td align='right'>".tt_t("ACP_COMMENT", "Comment")."</td><td><input type='text' name='comment' size='45' /></td></tr>\n");
	print("<tr><td colspan='2' align='center' height='5'></td></tr>\n");
	print("<tr><td colspan='2' align='center'><input type='submit' class='btnSubmit' value='".tt_h(tt_t("ACP_ADD_BAN", "Add ban"))."' /></td></tr>\n");
	print("\n</table></form>\n");

	$count = admin_row_count("email_bans");
	$perpage = 50;
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "admincp.php?action=emailbans&amp;");

	print(acp_note(sprintf(tt_t("ACP_EMAIL_BANS_COUNT", "Currently %s e-mail addresses / domains are banned"), "<b>$count</b>")));

	if ($count == 0) {
		print(acp_note("<b>".T_("NOTHING_FOUND")."</b>"));
	} else {
		if ($count > $perpage) { echo $pagertop; }
		print("<table border='0' cellspacing='0' cellpadding='4' align='center' class='table_table'>\n");
		print("<tr>
			<td class='table_head'>".T_("ADDED")."</td>
			<td class='table_head'>".tt_t("ACP_EMAIL_OR_DOMAIN_SHORT", "E-mail address or domain")."</td>
			<td class='table_head'>".tt_t("ACP_BANNED_BY", "Banned by")."</td>
			<td class='table_head'>".tt_t("ACP_COMMENT", "Comment")."</td>
			<td class='table_head'>".tt_t("ACP_REMOVE", "Remove")."</td>
		</tr>\n");
		$res = SQL_Query_exec("SELECT e.*, u.username FROM email_bans e LEFT JOIN users u ON u.id = e.addedby ORDER BY e.added DESC $limit");

		while ($arr = admin_fetch_assoc($res)) {
			print("<tr>
				<td class='table_col1'>".acp_date($arr['added'])."</td>
				<td align='left' class='table_col2'>".tt_h($arr["mail_domain"])."</td>
				<td align='left' class='table_col1'>".acp_user_link($arr["addedby"], $arr["username"])."</td>
				<td align='left' class='table_col2'>".tt_h($arr["comment"])."</td>
				<td class='table_col1' align='center'><a href='admincp.php?action=emailbans&amp;remove=".(int)$arr["id"].tt_csrf_qs()."'".acp_confirm(tt_t("ACP_CONFIRM_REMOVE_BAN", "Remove this ban?"))."><i class='fa-solid fa-trash admin-action-icon' aria-hidden='true' title='".tt_h(T_("DELETE"))."'></i></a></td>
			</tr>\n");
		}

		print("</table>\n");

		if ($count > $perpage) { echo $pagerbottom; }
		echo "<br />";
	}
	end_frame();
	stdfoot();
	die;
}

if ($action == "polls" && $do == "view") {
	admin_stdhead(T_("POLLS_MANAGEMENT"));
	begin_frame(T_("POLLS_MANAGEMENT"));

	echo "<br /><center>[<a href='admincp.php?action=polls&amp;do=add'><b>".tt_t("ACP_POLL_ADD", "Add new poll")."</b></a>] &nbsp;";
	echo "[<a href='admincp.php?action=polls&amp;do=results'><b>".tt_t("ACP_POLL_RESULTS", "View poll results")."</b></a>]</center>";
	echo "<br /><center><b>".tt_t("ACP_POLLS", "Polls")."</b> (".tt_t("ACP_POLL_TOP_CURRENT", "Top poll is current").")</center><br />";

	echo "<table class='table_table' width='80%' cellpadding='4' align='center'>";
	echo "<tr>";
	echo "<td class='table_head' width='70%'><b>".tt_t("ACP_POLL_QUESTION", "Poll question")."</b> (".tt_t("ACP_POLL_CLICK_EDIT", "click to edit the poll").")</td>";
	echo "<td class='table_head' align='center' width='20%'><b>".tt_t("ACP_ADDED_ON", "Added on")."</b></td>";
	echo "<td class='table_head' align='center' width='10%'><b>".T_("DELETE")."</b></td>";
	echo "</tr>";

	$query = SQL_Query_exec("SELECT id, question, added FROM polls ORDER BY added DESC");
	while ($row = admin_fetch_assoc($query)) {
		$pid = (int)$row["id"];
		echo "<tr>";
		echo "<td class='table_col1' width='70%'><a href='admincp.php?action=polls&amp;do=add&amp;subact=edit&amp;pollid=$pid'>".tt_h(stripslashes($row["question"]))."</a></td>";
		echo "<td class='table_col2' align='center' width='20%'>".tt_h(utc_to_tz($row['added']))."</td>";
		echo "<td class='table_col1' align='center' width='10%'>[<a href='admincp.php?action=polls&amp;do=delete&amp;id=$pid".tt_csrf_qs()."'".acp_confirm(tt_t("ACP_CONFIRM_DELETE_POLL", "Delete this poll and all its answers?"))."><b>".T_("DELETE")."</b></a>]</td>";
		echo "</tr>\n";
	}
	echo "</table><br />";

	end_frame();
	stdfoot();
	die;
}


if ($action == "polls" && $do == "results") {
	admin_stdhead(tt_t("ACP_POLLS", "Polls"));
	begin_frame(tt_t("ACP_POLL_RESULTS", "View poll results"));
	echo "<table class=\"table_table\" align=\"center\" cellpadding=\"4\" cellspacing=\"0\" width=\"75%\">";
	echo '<tr>';
	echo '<th class="table_head" align="left">'.T_("USERNAME").'</th>';
	echo '<th class="table_head" align="left">'.tt_t("ACP_POLL_QUESTION", "Poll question").'</th>';
	echo '<th class="table_head" align="left">'.tt_t("ACP_VOTED", "Voted").'</th>';
	echo '</tr>';

	$poll = SQL_Query_exec("SELECT a.*, u.username, p.* FROM pollanswers a LEFT JOIN users u ON u.id = a.userid LEFT JOIN polls p ON p.id = a.pollid ORDER BY a.pollid DESC");
	while ($res = admin_fetch_assoc($poll)) {
		$sel = (int)$res["selection"];
		$vote = ($sel < 255) ? ($res["option" . $sel] ?? '') : tt_t("ACP_BLANK_VOTE", "Blank vote");

		echo '<tr>';
		echo '<td class="table_col1" align="left">&nbsp;&nbsp;'.acp_user_link($res["userid"], $res["username"]).'</td>';
		echo '<td class="table_col2" align="left">&nbsp;&nbsp;'.tt_h($res['question']).'</td>';
		echo '<td class="table_col1" align="left">'.tt_h($vote).'</td>';
		echo '</tr>';
	}

	echo '</table>';
	end_frame();
	stdfoot();
	die;
}


if ($action == "polls" && $do == "delete") {
	tt_csrf_require();
	$id = (int)($_GET["id"] ?? 0);
	if (!is_valid_id($id))
		show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);

	SQL_Query_exec("DELETE FROM polls WHERE id=$id");
	SQL_Query_exec("DELETE FROM pollanswers WHERE pollid=$id");

	tt_redirect("admincp.php?action=polls&do=view", tt_t("ACP_POLL_DELETED", "The poll and its answers were deleted."), "success");
}

if ($action == "polls" && $do == "add") {
	admin_stdhead(tt_t("ACP_POLLS", "Polls"));

	$pollid = (int)($_GET["pollid"] ?? 0);
	$poll = array();
	if (($_GET["subact"] ?? '') == "edit" && $pollid) {
		$poll = admin_fetch_assoc(SQL_Query_exec("SELECT * FROM polls WHERE id = $pollid"));
		if (!$poll) {
			$poll = array();
			$pollid = 0;
		}
	}

	begin_frame(tt_t("ACP_POLLS", "Polls"));
	echo "<form method='post' action='admincp.php?action=polls&amp;do=save'>
		<table border='0' cellspacing='0' cellpadding='3'>
			<tr><td>".tt_t("ACP_POLL_QUESTION", "Poll question")." <span class='acp-bad'>*</span></td><td align='left'><input name='question' size='60' maxlength='255' value='".tt_h($poll['question'] ?? '')."' /></td></tr>\n";
	for ($i = 0; $i < 20; $i++) {
		$req = ($i < 2) ? " <span class='acp-bad'>*</span>" : "";
		echo "<tr><td>".sprintf(tt_t("ACP_POLL_OPTION", "Option %s"), $i + 1)."$req</td><td align='left'><input name='option$i' size='60' maxlength='40' value='".tt_h($poll["option$i"] ?? '')."' /></td></tr>\n";
	}
	$sortno = (($poll["sort"] ?? '') == "no");
	echo "<tr>
				<td>".T_("_SORT_")."</td><td>
					<input type='radio' name='sort' value='yes'".(!$sortno ? " checked='checked'" : "")." /> ".T_("YES")." &nbsp;
					<input type='radio' name='sort' value='no'".($sortno ? " checked='checked'" : "")." /> ".T_("NO")."
				</td>
			</tr>
			<tr><td colspan='2' height='5'></td></tr>
			<tr><td colspan='2' align='center'><input type='submit' class='btnSubmit' value='".tt_h($pollid ? tt_t("ACP_POLL_EDIT", "Edit poll") : tt_t("ACP_POLL_CREATE", "Create poll"))."' /></td></tr>
		</table>
		<p><span class='acp-bad'>*</span> ".tt_t("ACP_REQUIRED", "required")."</p>
		<input type='hidden' name='pollid' value='$pollid' />
		<input type='hidden' name='subact' value='".($pollid ? 'edit' : 'create')."' />
	</form>";
	end_frame();
	stdfoot();
	die;
}

if ($action == "polls" && $do == "save") {
	acp_need_post();

	$subact = (string)($_POST["subact"] ?? '');
	$pollid = (int)($_POST["pollid"] ?? 0);

	$question = trim((string)($_POST["question"] ?? ''));
	$options = array();
	for ($i = 0; $i < 20; $i++)
		$options[$i] = trim((string)($_POST["option$i"] ?? ''));
	// sort is 'yes' / 'no' (was (int)"yes" = 0, so it was never saved)
	$sort = acp_yesno($_POST["sort"] ?? 'yes');

	if ($question === '' || $options[0] === '' || $options[1] === '')
		show_error_msg(T_("ERROR"), T_("MISSING_FORM_DATA")."!", 1);

	if ($subact == "edit") {
		if (!is_valid_id($pollid))
			show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);

		$set = array("question = " . tt_sqlq($question));
		foreach ($options as $i => $o)
			$set[] = "option$i = " . tt_sqlq($o);
		$set[] = "sort = " . tt_sqlq($sort);
		SQL_Query_exec("UPDATE polls SET " . implode(", ", $set) . " WHERE id = $pollid");
	} else {
		$vals = array("0", tt_sqlq(get_date_time()), tt_sqlq($question));
		foreach ($options as $o)
			$vals[] = tt_sqlq($o);
		$vals[] = tt_sqlq($sort);
		SQL_Query_exec("INSERT INTO polls VALUES(" . implode(", ", $vals) . ")");
	}

	tt_redirect("admincp.php?action=polls&do=view", tt_t("ACP_POLL_SAVED", "The poll has been saved."), "success");
}

if ($action == "backups") {
	admin_stdhead(tt_t("ACP_BACKUPS", "Backups"));
	begin_frame(tt_t("ACP_BACKUPS", "Backups"));
	echo "<a href='backup-database.php'>".tt_t("ACP_BACKUP_DB", "Backup database")."</a> (".tt_t("ACP_BACKUP_CRON", "or create a CRON task for backup-database.php").")";
	end_frame();
	stdfoot();
	die;
}

if ($action == "forceclean") {
	tt_csrf_require();
	$now = gmtime();
	SQL_Query_exec("UPDATE tasks SET last_time=$now WHERE task='cleanup'");
	require_once("backend/cleanup.php");
	do_cleanup();
	if (function_exists('tt_extras_maintenance'))
		tt_extras_maintenance();   // VIP end, freeleech, inactive users (backend/extras.php)
	tt_redirect("admincp.php", T_("FORCE_CLEAN_COMPLETED") . ".", "success");
}

//===| Torrents Languages |===//
// (the table torrentlang may already be removed on this site - then a notice is shown)
if ($action == "torrentlangs") {
	if (!admin_table_exists("torrentlang")) {
		admin_stdhead(T_("TORRENT_LANGUAGES"));
		begin_frame(T_("TORRENT_LANGUAGES"));
		echo acp_note(tt_t("ACP_TLANG_NO_TABLE", "The table torrentlang does not exist on this site."));
		end_frame();
		stdfoot();
		die;
	}

	if ($do == "view") {
		admin_stdhead(T_("TORRENT_LANGUAGES"));
		begin_frame(T_("TORRENT_LANGUAGES"));
		echo "<br /><center>[<a href='admincp.php?action=torrentlangs&amp;do=add'><b>".tt_t("ACP_TLANG_ADD", "Add new language")."</b></a>]</center><br />";
		print(acp_note(tt_t("ACP_TLANG_IMAGE_OPTIONAL", "The language image is optional")));

		echo("<center><table class='table_table' align='center' cellpadding='4'><tr>");
		echo("<th class='table_head' align='left'><b>".T_("_SORT_")."</b></th>
			<th class='table_head' align='left'><b>".T_("NAME")."</b></th>
			<th class='table_head' align='center'><b>".tt_t("ACP_IMAGE", "Image")."</b></th>
			<th class='table_head' align='center'>".tt_t("ACP_ACTION", "Action")."</th>
		</tr>");
		$sql = SQL_Query_exec("SELECT * FROM torrentlang ORDER BY sort_index ASC");
		while ($row = admin_fetch_assoc($sql)) {
			$id = (int)$row['id'];
			print("<tr>
				<td class='table_col1'>".(int)$row['sort_index']."</td>
				<td class='table_col2'>".tt_h($row['name'])."</td>
				<td class='table_col1' align='center'>".(!empty($row["image"]) ? "<img border='0' src='images/languages/".tt_h(basename($row["image"]))."' alt='".tt_h($row["name"])."' />" : "-")."</td>
				<td class='table_col1' align='center'>
					&nbsp; <a href='admincp.php?action=torrentlangs&amp;do=edit&amp;id=$id'><i class='fa-solid fa-pen-to-square admin-action-icon admin-edit-icon' aria-hidden='true' title='".tt_h(T_("EDIT"))."'></i></a> &nbsp;
					<a href='admincp.php?action=torrentlangs&amp;do=delete&amp;id=$id'><i class='fa-solid fa-trash admin-action-icon' aria-hidden='true' title='".tt_h(T_("DELETE"))."'></i></a> &nbsp;
				</td>
			</tr>");
		}
		echo("</table></center><br />");
		end_frame();
		stdfoot();
		die;
	}

	if ($do == "edit" || $do == "add") {
		$id = (int)($_GET["id"] ?? 0);
		$arr = array();
		if ($do == "edit") {
			if (!is_valid_id($id))
				show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);
			$arr = admin_fetch_assoc(SQL_Query_exec("SELECT * FROM torrentlang WHERE id=$id"));
			if (!$arr)
				show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);
		}

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$name = trim((string)($_POST['name'] ?? ''));
			if ($name === "")
				show_error_msg(T_("ERROR"), tt_t("ACP_NAME_EMPTY", "Name cannot be empty!"), 1);
			$sort_index = (int)($_POST['sort_index'] ?? 0);
			$image = tt_sqlq(basename(trim((string)($_POST['image'] ?? ''))));
			if ($do == "edit")
				SQL_Query_exec("UPDATE torrentlang SET name=" . tt_sqlq($name) . ", sort_index=$sort_index, image=$image WHERE id=$id");
			else
				SQL_Query_exec("INSERT INTO torrentlang (name, sort_index, image) VALUES (" . tt_sqlq($name) . ", $sort_index, $image)");
			tt_redirect("admincp.php?action=torrentlangs&do=view", tt_t("ACP_TLANG_SAVED", "The language has been saved."), "success");
		}

		admin_stdhead(T_("TORRENT_LANG_MANAGEMENT"));
		begin_frame($do == "edit" ? tt_t("ACP_TLANG_EDIT", "Edit language") : tt_t("ACP_TLANG_ADD", "Add new language"));
		print("<form method='post' action='admincp.php?action=torrentlangs&amp;do=$do" . ($id ? "&amp;id=$id" : "") . "'>\n");
		print("<br /><center><table class='table_table' border='0' cellspacing='0' cellpadding='5'>\n");
		print("<tr><td class='table_col1' align='left'><b>".T_("NAME").":</b></td><td class='table_col2' align='right'><input type='text' name='name' value=\"".tt_h($arr['name'] ?? '')."\" /></td></tr>\n");
		print("<tr><td class='table_col1' align='left'><b>".T_("_SORT_").":</b></td><td class='table_col2' align='right'>".acp_num_input('sort_index', (int)($arr['sort_index'] ?? 0), 0, 9999)."</td></tr>\n");
		print("<tr><td class='table_col1' align='left'><b>".tt_t("ACP_IMAGE", "Image").":</b></td><td class='table_col2' align='right'><input type='text' name='image' value=\"".tt_h($arr['image'] ?? '')."\" /></td></tr>\n");
		print("<tr><td colspan='2' align='center'><br /><input type='submit' class='button' value='".tt_h(T_("SUBMIT"))."' /></td></tr>\n");
		print("</table></center>\n");
		print("</form>\n");
		end_frame();
		stdfoot();
		die;
	}

	if ($do == "delete") {
		$id = (int)($_GET["id"] ?? 0);
		if (!is_valid_id($id))
			show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$newlangid = (int)($_POST["newlangid"] ?? 0);
			if ($newlangid != 0 && ($newlangid == $id || admin_row_count("torrentlang", "WHERE id=$newlangid") != 1))
				show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);
			if (admin_column_exists("torrents", "torrentlang"))
				SQL_Query_exec("UPDATE torrents SET torrentlang=$newlangid WHERE torrentlang=$id");
			SQL_Query_exec("DELETE FROM torrentlang WHERE id=$id");
			tt_redirect("admincp.php?action=torrentlangs&do=view", tt_t("ACP_TLANG_DELETED", "Language deleted."), "success");
		}

		admin_stdhead(T_("TORRENT_LANG_MANAGEMENT"));
		begin_frame(tt_t("ACP_TLANG_DELETE", "Delete language"));
		print("<form method='post' action='admincp.php?action=torrentlangs&amp;do=delete&amp;id=$id'>\n");
		print("<center><br /><table border='0' cellspacing='0' cellpadding='5'>\n");
		print("<tr><td align='left'><b>".tt_t("ACP_TLANG_MOVE_TO", "Move all torrents of this language to").": </b><select name='newlangid'><option value='0'>---</option>");
		$lres = SQL_Query_exec("SELECT id, name FROM torrentlang WHERE id != $id ORDER BY sort_index");
		while ($l = admin_fetch_assoc($lres))
			print("<option value='".(int)$l["id"]."'>".tt_h($l["name"])."</option>");
		print("</select></td></tr>\n");
		print("<tr><td align='center'><br /><input type='submit' class='button' value='".tt_h(T_("DELETE"))."' /></td></tr>\n");
		print("</table></center>\n");
		print("</form>\n");
		end_frame();
		stdfoot();
		die;
	}
}
//===| End Torrents Languages |===//


#======================================================================#
#  Avatar Log
#======================================================================#
if ($action == "avatars") {
	admin_stdhead(T_("AVATAR_LOG"));

	begin_frame(T_("AVATAR_LOG"));

	$count = admin_row_count("users", "WHERE enabled='yes' AND avatar !=''");

	print(acp_note(tt_t("ACP_AVATARS_INTRO", "The gallery of avatars. Click on an image to view the owner profile.")));

	list($pagertop, $pagerbottom, $limit) = pager(50, $count, 'admincp.php?action=avatars&amp;');
	echo $pagertop;

	$res = SQL_Query_exec("SELECT id, username, avatar FROM users WHERE enabled='yes' AND avatar !='' ORDER BY id DESC $limit");

	echo "<table align='center' cellpadding='5'>";
	$cols = 0;
	while ($arr = admin_fetch_assoc($res)) {
		if ($cols % 5 == 0) echo "<tr>";
		$un = tt_h($arr['username']);
		echo "<td class='embedded' width='150' align='center'><a href='account-details.php?id=".(int)$arr['id']."' title='$un'><br />".tt_avatar($arr["avatar"], $arr['username'], 'xl')."<br />$un</a></td>";
		$cols++;
		if ($cols % 5 == 0) echo "</tr>";
	}
	if ($cols % 5 != 0) echo "</tr>";
	echo "</table>";

	echo $pagerbottom;
	end_frame();
	stdfoot();
	die;
}
#======================================================================#
#  End Avatar Log
#======================================================================#

/** One row of the free leech / banned torrents lists. */
function acp_torrent_list_row($row, $showBanned)
{
	$out = "<tr>
		<td class='table_col1'><a href='torrents-details.php?id=".(int)$row["id"]."'>".tt_h(CutName($row["name"], 75))."</a></td>
		<td class='table_col2' align='center'>".acp_yn_text($row['visible'] == "yes")."</td>";
	if ($showBanned)
		$out .= "<td class='table_col1' align='center'>".acp_yn_text($row['banned'] == "yes", false)."</td>";
	$out .= "<td class='table_col2' align='center'><b class='acp-good'>".number_format($row["seeders"])."</b></td>
		<td class='table_col1' align='center'><b class='acp-bad'>".number_format($row["leechers"])."</b></td>
		<td class='table_col2' align='center'>
			<a href='torrents-edit.php?returnto=" . urlencode($_SERVER["REQUEST_URI"] ?? '') . "&amp;id=" . (int)$row["id"] . "'><i class='fa-solid fa-pen-to-square admin-action-icon admin-edit-icon' aria-hidden='true' title='".tt_h(T_("EDIT"))."'></i></a>
		</td>
		<td class='table_col1' align='center'>".acp_local_external($row['external'])."</td>
	</tr>\n";
	return $out;
}

if ($action == "freetorrents")
{
	admin_stdhead(T_("FREE_LEECH_TORRENTS"));

	$search = trim((string)($_GET['search'] ?? ''));
	$whereand = ($search !== '') ? "AND name LIKE " . tt_sqlq("%$search%") : "";

	$count = admin_row_count("torrents", "WHERE freeleech='1' $whereand");
	$perpage = 50;
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "admincp.php?action=freetorrents&amp;" . ($search !== '' ? "search=" . urlencode($search) . "&amp;" : ""));

	begin_frame(T_("FREE_LEECH_TORRENTS"));

	print("<center><form method='get' action='admincp.php'>\n");
	print("<input type='hidden' name='action' value='freetorrents' />\n");
	print(T_("SEARCH").": <input type='text' class='btnBig' name='search' value='".tt_h($search)."' />\n");
	print("<input type='submit' class='button' value='".tt_h(T_("SEARCH"))."' />\n");
	print("</form></center>\n");

	if ($count > $perpage) { echo $pagertop; } else { echo "<br />"; }
	echo "<table align='center' cellpadding='4' cellspacing='0' class='table_table' border='0'>
		<tr>
			<th class='table_head' align='left'>".tt_t("ACP_TORRENT_NAME", "Torrent name")."</th>
			<th class='table_head'>".tt_t("ACP_VISIBLE", "Visible")."</th>
			<th class='table_head'><i class='fa-solid fa-ban admin-status-icon admin-no' aria-hidden='true' title='".tt_h(tt_t("ACP_BANNED", "Banned"))."'></i></th>
			<th class='table_head'><i class='fa-solid fa-arrow-up admin-arrow-up' aria-hidden='true' title='".tt_h(tt_t("ACP_SEEDERS", "Seeders"))."'></i></th>
			<th class='table_head'><i class='fa-solid fa-arrow-down admin-arrow-down' aria-hidden='true' title='".tt_h(tt_t("ACP_LEECHERS", "Leechers"))."'></i></th>
			<th class='table_head'>".T_("EDIT")."</th>
			<th class='table_head'>L/E</th>
		</tr>";

	$resqq = SQL_Query_exec("SELECT id, name, seeders, leechers, visible, banned, size, added, external FROM torrents WHERE freeleech='1' $whereand ORDER BY added DESC $limit");
	while ($row = admin_fetch_assoc($resqq))
		echo acp_torrent_list_row($row, true);
	echo "</table>\n";

	if ($count > $perpage) { echo $pagerbottom; } else { echo "<br />"; }

	end_frame();
	stdfoot();
	die;
}


if ($action == "bannedtorrents")
{
	admin_stdhead(T_("BANNED_TORRENTS"));

	$count = admin_row_count("torrents", "WHERE banned='yes'");
	$perpage = 50;
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "admincp.php?action=bannedtorrents&amp;");

	begin_frame(T_("BANNED_TORRENTS"));

	if ($count > 0)
	{
		if ($count > $perpage) { echo $pagertop; } else { echo "<br />"; }
		echo "<center><table align='center' cellpadding='4' cellspacing='0' class='table_table' border='0'>
		<tr>
		<th class='table_head' align='left'>".tt_t("ACP_TORRENT_NAME", "Torrent name")."</th>
		<th class='table_head'>".tt_t("ACP_VISIBLE", "Visible")."</th>
		<th class='table_head'><i class='fa-solid fa-arrow-up admin-arrow-up' aria-hidden='true' title='".tt_h(tt_t("ACP_SEEDERS", "Seeders"))."'></i></th>
		<th class='table_head'><i class='fa-solid fa-arrow-down admin-arrow-down' aria-hidden='true' title='".tt_h(tt_t("ACP_LEECHERS", "Leechers"))."'></i></th>
		<th class='table_head'>".T_("EDIT")."</th>
		<th class='table_head'>L/E</th>
		</tr>";
		// LIMIT added (the pager was shown, but all rows were loaded)
		$resqq = SQL_Query_exec("SELECT id, name, seeders, leechers, visible, banned, external FROM torrents WHERE banned='yes' ORDER BY name $limit");
		while ($row = admin_fetch_assoc($resqq))
			echo acp_torrent_list_row($row, false);
		echo "</table></center>\n";

		if ($count > $perpage) { print($pagerbottom); } else { echo "<br />"; }
	} else {
		echo acp_note(tt_t("ACP_NO_BANNED_TORRENTS", "No banned torrents!"));
	}

	end_frame();
	stdfoot();
	die;
}


if ($action == "masspm") {
	if (($_GET["send"] ?? '') == '1') {
		acp_need_post();

		$sender_id = (($_POST['sender'] ?? '') == 'system') ? 0 : (int)$CURUSER['id'];
		$msg = trim((string)($_POST['msg'] ?? ''));
		$subject = trim((string)($_POST["subject"] ?? ''));

		if ($msg === '')
			show_error_msg(T_("ERROR"), tt_t("ACP_ENTER_SOMETHING", "Please enter something!"), 1);

		$classes = acp_int_list($_POST['clases'] ?? array());
		if (!$classes)
			show_error_msg(T_("ERROR"), tt_t("ACP_NO_GROUPS_SELECTED", "No groups selected."), 1);

		// one query for all receivers (was one INSERT per member)
		SQL_Query_exec("INSERT INTO messages (sender, receiver, added, msg, subject) SELECT $sender_id, id, " . tt_sqlq(get_date_time()) . ", " . tt_sqlq($msg) . ", " . tt_sqlq($subject) . " FROM users WHERE class IN (" . implode(",", $classes) . ") AND enabled = 'yes' AND status = 'confirmed'");
		$sent = mysqli_affected_rows($GLOBALS["DBconnector"]);

		write_log("<a href='account-details.php?id=" . (int)$CURUSER["id"] . "'><b>" . tt_h($CURUSER["username"]) . "</b></a> has sent a mass PM ($sent)");
		tt_redirect("admincp.php?action=masspm", sprintf(tt_t("ACP_MASSPM_SENT", "Mass PM sent to %s members."), (int)$sent), "success");
	}

	admin_stdhead(T_("MASS_PM"));

	begin_frame(T_("MASS_PM"));

	print("<form name='masspm' method='post' action='admincp.php?action=masspm&amp;send=1'>\n");
	print("<table border='0' cellspacing='0' cellpadding='3' align='center' width='90%'>\n");

	$res = SQL_Query_exec("SELECT `group_id`, `level` FROM `groups` ORDER BY `group_id` ASC");

	echo "<tr><td><div style='margin-left:9px; margin-bottom:5px'><b>".tt_t("ACP_SEND_PM_TO", "Send PM to").":</b></div></td></tr>";
	while ($row = admin_fetch_assoc($res))
		echo "<tr><td style='padding-left:9px'><label><input type='checkbox' name='clases[]' value='".(int)$row["group_id"]."' /> ".tt_h($row["level"])."</label></td></tr>\n";

	echo "<tr>
		<td align='center'><b>".T_("SUBJECT").":</b> <input type='text' name='subject' size='40' /> (".tt_t("ACP_REQUIRED", "required").")</td>
	</tr>
	<tr>
		<td>".textbbcode("masspm", "msg")."</td>
	</tr>
	<tr>
		<td style='padding-left:12px'>
			<b>".tt_t("ACP_SENDER", "Sender").": </b><b>".class_user($CURUSER['username'])."</b> <input name='sender' type='radio' value='self' checked='checked' />&nbsp;
			&nbsp;<b style='color:".tt_h($site_config['system_color'] ?? '')."'>".tt_t("ACP_SYSTEM", "System")."</b> <input name='sender' type='radio' value='system' />
		</td>
	</tr>
	<tr>
		<td align='center'><input type='submit' class='btnSubmit2' value='".tt_h(T_("MASS_PM"))."' /></td>
	</tr>
	</table></form>";
	end_frame();
	stdfoot();
	die;
}

//===| Rules
if ($action == "rules" && $do == "view") {
	admin_stdhead(T_("SITE_RULES_EDITOR"));

	begin_frame(T_("SITE_RULES_EDITOR"));

	$res = SQL_Query_exec("SELECT * FROM rules ORDER BY id");

	print("<center><a href='admincp.php?action=rules&amp;do=addsect'>".T_("ADD_NEW_RULES_SECTION")."</a></center><br />\n");

	while ($arr = admin_fetch_assoc($res)) {
		print("<div class='f-border'>");
		print("<div class='f-cat'>".tt_h($arr["title"])."</div>");
		print("<div>");
		print("<form method='post' action='admincp.php?action=rules&amp;do=edit'><table width='98%' align='center' border='0'>");
		print("<tr><td width='100%'>");
		print(format_comment($arr["text"]));
		print("</td></tr><tr><td><input type='hidden' value='".(int)$arr["id"]."' name='id' /><br /><input type='submit' class='button' value='".tt_h(T_("EDIT"))."' /></td></tr></table></form>");
		print("</div>");
		print("</div>");
		print("<br />");
	}
	end_frame();
	stdfoot();
	die;
}

/** Form for a rules section (edit and add). */
function acp_rules_form($res, $action)
{
	$id = (int)($res["id"] ?? 0);
	$public = ($res["public"] ?? 'yes');
	echo "<form method='post' action='admincp.php?action=rules&amp;do=$action'>
	<input type='hidden' name='save' value='1' />
	<table border='0' cellspacing='0' cellpadding='10' align='center'>
	<tr><td>".tt_t("ACP_TITLE", "Title").":</td><td><input style='width: 75%;' type='text' name='title' value='".tt_h($res["title"] ?? '')."' /></td></tr>
	<tr><td style='vertical-align: top;'>".tt_t("ACP_RULES", "Rules").":</td><td><textarea cols='100' rows='25' name='text'>".tt_h(stripslashes((string)($res["text"] ?? '')))."</textarea><br />".tt_t("ACP_RULES_BBCODE_NOTE", "Note: BB tags can be used (no HTML)")."</td></tr>
	<tr><td colspan='2' align='center'><label><input type='radio' name='public' value='yes'".($public == "yes" ? " checked='checked'" : "")." /> ".tt_t("ACP_FOR_EVERYBODY", "For everybody")."</label> &nbsp; <label><input type='radio' name='public' value='no'".($public == "no" ? " checked='checked'" : "")." /> ".tt_t("ACP_MEMBERS_ONLY", "Members only")."</label> &nbsp; ".tt_t("ACP_MIN_CLASS", "Minimum user class").": <input type='text' name='class' value='".(int)($res["class"] ?? 0)."' size='1' /></td></tr>
	<tr><td colspan='2' align='center'><input type='hidden' value='$id' name='id' /><input type='submit' class='button' value='".tt_h(tt_t("ACP_SAVE", "Save"))."' style='width: 60px;' /></td></tr>
	</table></form>";
}

if ($action == "rules" && $do == "edit") {
	// "save" is a hidden field now (before it was only in the URL, the code read $_POST - edits were never saved)
	if (($_POST['save'] ?? '') == '1') {
		$id = (int)($_POST["id"] ?? 0);
		SQL_Query_exec("UPDATE rules SET title=" . tt_sqlq($_POST["title"] ?? '') . ", text=" . tt_sqlq($_POST["text"] ?? '') . ", public='" . acp_yesno($_POST["public"] ?? 'yes') . "', class=" . (int)($_POST["class"] ?? 0) . " WHERE id=$id");
		write_log("Rules have been changed by (" . tt_h($CURUSER["username"]) . ")");
		tt_redirect("admincp.php?action=rules&do=view", tt_t("ACP_RULES_SAVED", "Rules saved."), "success");
	}

	admin_stdhead(T_("SITE_RULES_EDITOR"));

	begin_frame(tt_t("ACP_RULES_EDIT", "Edit rules section"));
	$id = (int)($_POST["id"] ?? ($_GET["id"] ?? 0));
	$res = admin_fetch_assoc(SQL_Query_exec("SELECT * FROM rules WHERE id=$id"));
	if (!$res)
		echo acp_note(T_("INVALID_ID"));
	else
		acp_rules_form($res, "edit");
	end_frame();
	stdfoot();
	die;
}

if ($action == "rules" && $do == "addsect") {
	if (($_POST['save'] ?? '') == '1') {
		SQL_Query_exec("INSERT INTO rules (title, text, public, class) VALUES(" . tt_sqlq($_POST["title"] ?? '') . ", " . tt_sqlq($_POST["text"] ?? '') . ", '" . acp_yesno($_POST["public"] ?? 'yes') . "', " . (int)($_POST["class"] ?? 0) . ")");
		tt_redirect("admincp.php?action=rules&do=view", tt_t("ACP_RULES_SECTION_ADDED", "New section added."), "success");
	}
	admin_stdhead(T_("SITE_RULES_EDITOR"));
	begin_frame(T_("ADD_NEW_RULES_SECTION"));
	acp_rules_form(array(), "addsect");
	end_frame();
	stdfoot();
	die;
}
//===| End Rules

#========================================================================#
# Reports System
#========================================================================#
if ($action == "reports" && $do == "view") {

	if (isset($_POST["mark"]))
	{
		$ids = acp_int_list($_POST["reports"] ?? array());
		if (!$ids) show_error_msg(T_("ERROR"), tt_t("ACP_NOTHING_TO_MARK", "Nothing selected to mark."), 1);
		SQL_Query_exec("UPDATE reports SET complete = '1', dealtwith = '1', dealtby = " . (int)$CURUSER["id"] . " WHERE id IN (" . implode(",", $ids) . ")");
		tt_redirect("admincp.php?action=reports&do=view", tt_t("ENTRIES_MARKED_COMPLETED", "Entries marked as completed."), "success");
	}

	if (isset($_POST["del"]))
	{
		$ids = acp_int_list($_POST["reports"] ?? array());
		if (!$ids) show_error_msg(T_("ERROR"), tt_t("ACP_NOTHING_TO_DELETE", "Nothing selected to delete."), 1);
		SQL_Query_exec("DELETE FROM reports WHERE id IN (" . implode(",", $ids) . ")");
		tt_redirect("admincp.php?action=reports&do=view", tt_t("ENTRIES_DELETED", "Entries deleted."), "success");
	}

	$type = (string)($_GET["type"] ?? '');
	if (!in_array($type, array('user', 'torrent', 'comment', 'forum'), true))
		$type = '';
	$completed = ((int)($_GET["completed"] ?? 0) == 1) ? 1 : 0;

	$where = array();
	if ($type !== '') $where[] = "type = '$type'";
	$where[] = "complete = '$completed'";
	$where = implode(" AND ", $where);

	$num = admin_row_count("reports", "WHERE $where");

	$perpage = 50;
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $num, "admincp.php?action=reports&amp;do=view&amp;" . ($type !== '' ? "type=$type&amp;" : "") . "completed=$completed&amp;");

	$res = SQL_Query_exec("SELECT reports.id, reports.dealtwith, reports.dealtby, reports.addedby, reports.votedfor, reports.votedfor_xtra, reports.reason, reports.type, users.username, reports.complete, d.username AS dealt_name FROM `reports` INNER JOIN users ON reports.addedby = users.id LEFT JOIN users d ON d.id = reports.dealtby WHERE $where ORDER BY reports.id DESC $limit");

	admin_stdhead(T_("REPORTS"));

	begin_frame(T_("REPORTS"));
	$page = "admincp.php?action=reports&do=view&";
	?>

	<table align="right">
	<tr>
		<td valign="top">
		<form id='sort' action=''>
		<b><?php echo T_("TYPE"); ?>:</b>
		<select name="type" onchange="window.location=<?php echo tt_h(json_encode($page)); ?>+'type='+this.options[this.selectedIndex].value+'&completed='+document.forms['sort'].completed.options[document.forms['sort'].completed.selectedIndex].value">
		<option value=""><?php echo T_("ALL_TYPES"); ?></option>
		<option value="user" <?php echo ($type == "user" ? " selected='selected'" : ""); ?>><?php echo T_("USERS"); ?></option>
		<option value="torrent" <?php echo ($type == "torrent" ? " selected='selected'" : ""); ?>><?php echo T_("TORRENTS"); ?></option>
		<option value="comment" <?php echo ($type == "comment" ? " selected='selected'" : ""); ?>><?php echo T_("COMMENTS"); ?></option>
		<option value="forum" <?php echo ($type == "forum" ? " selected='selected'" : ""); ?>><?php echo T_("FORUM"); ?></option>
		</select> &nbsp;
		<b><?php echo T_("COMPLETED"); ?>:</b>
		<select name="completed" onchange="window.location=<?php echo tt_h(json_encode($page)); ?>+'completed='+this.options[this.selectedIndex].value+'&type='+document.forms['sort'].type.options[document.forms['sort'].type.selectedIndex].value">
		<option value="0" <?php echo ($completed == 0 ? " selected='selected'" : ""); ?>><?php echo T_("NO"); ?></option>
		<option value="1" <?php echo ($completed == 1 ? " selected='selected'" : ""); ?>><?php echo T_("YES"); ?></option>
		</select>
		</form>
		</td>
	</tr>
	</table>
	<br />
	<br />

	<form id="reports" method="post" action="admincp.php?action=reports&amp;do=view">
	<br />
	<?php if ($num > $perpage) { print $pagertop; } ?>
	<table cellpadding="4" cellspacing="0" class="table_table" width="99%" align="center">
	<tr>
		<th class="table_head"><?php echo T_("REPORTED_BY"); ?></th>
		<th class="table_head"><?php echo T_("SUBJECT"); ?></th>
		<th class="table_head"><?php echo T_("TYPE"); ?></th>
		<th class="table_head"><?php echo T_("REASON"); ?></th>
		<th class="table_head"><?php echo T_("DEALT_WITH"); ?></th>
		<th class="table_head"><input type="checkbox" name="checkall" onclick="checkAll(this.form.id);" /></th>
	</tr>

	<?php if (!admin_num_rows($res)): ?>
	<tr>
		<td class="table_col1" colspan="6" align="center"><?php echo T_("NO_REPORTS_FOUND"); ?></td>
	</tr>
	<?php endif; ?>

	<?php
	while ($row = admin_fetch_assoc($res)):

	$dealtwith = '<b>'.T_("NO").'</b>';
	if ($row["dealtby"] > 0)
		$dealtwith = T_("BY").' '.acp_user_link($row['dealtby'], $row['dealt_name']);

	$vf = (int)$row["votedfor"];
	$q = false;
	switch ($row["type"])
	{
		case "user":    $q = SQL_Query_exec("SELECT username FROM users WHERE id = $vf"); break;
		case "torrent": $q = SQL_Query_exec("SELECT name FROM torrents WHERE id = $vf"); break;
		case "comment": $q = SQL_Query_exec("SELECT text, news, torrent FROM comments WHERE id = $vf"); break;
		case "forum":   $q = SQL_Query_exec("SELECT subject FROM forum_topics WHERE id = $vf"); break;
	}
	$r = admin_fetch_row($q);
	if (!$r) $r = array('---', 0, 0);

	$link = "#";
	if ($row["type"] == "user")
		$link = "account-details.php?id=$vf";
	else if ($row["type"] == "torrent")
		$link = "torrents-details.php?id=$vf";
	else if ($row["type"] == "comment")
		$link = "comments.php?type=".($r[1] > 0 ? "news" : "torrent")."&amp;id=".(int)($r[1] > 0 ? $r[1] : $r[2])."#comment$vf";
	else if ($row["type"] == "forum")
		$link = "forums.php?action=viewtopic&amp;topicid=$vf&amp;page=last#post".(int)$row["votedfor_xtra"];
	?>
	<tr>
		<td class="table_col1" align="center" width="10%"><?php echo acp_user_link($row['addedby'], $row['username']); ?></td>
		<td class="table_col2" align="center" width="15%"><a href="<?php echo $link; ?>"><b><?php echo tt_h(CutName((string)$r[0], 40)); ?></b></a></td>
		<td class="table_col1" align="center" width="10%"><?php echo tt_h($row['type']); ?></td>
		<td class="table_col2" align="center" width="50%"><?php echo tt_h($row['reason']); ?></td>
		<td class="table_col1" align="center" width="10%"><?php echo $dealtwith; ?></td>
		<td class="table_col2" align="center" width="5%"><input type="checkbox" name="reports[]" value="<?php echo (int)$row["id"]; ?>" /></td>
	</tr>
	<?php endwhile; ?>

	<tr>
		<td colspan="6" align="right">
		<?php if ($completed != 1): ?>
		<input type="submit" name="mark" value="<?php echo tt_h(T_("MARK_COMPLETED")); ?>" />
		<?php endif; ?>
		<input type="submit" name="del" value="<?php echo tt_h(T_("DELETE")); ?>" />
		</td>
	</tr>
	</table>
	</form>

	<?php

	if ($num > $perpage) { print $pagerbottom; }

	end_frame();
	stdfoot();
	die;
}

#======================================================================#
# Warned Users
#======================================================================#
if ($action == "warned")
{
	$warn_can_remove = (get_user_class() >= (int)tt_cfg('WARNINGS_REMOVE_CLASS', 10));

	if ($do == "delete")
	{
		acp_need_post();
		if (!$warn_can_remove)
			acp_deny();

		if (!empty($_POST["removeall"]))
		{
			$ids = array();
			$res = SQL_Query_exec("SELECT `id` FROM `users` WHERE `enabled` = 'yes' AND `status` = 'confirmed' AND `warned` = 'yes' AND class < " . (int)get_user_class());
			while ($row = admin_fetch_row($res))
				$ids[] = (int)$row[0];
		}
		else
		{
			$ids = acp_lower_ids($_POST["warned"] ?? array());
			if (!$ids) show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED"), 1);
		}
		if ($ids) {
			$list = implode(",", $ids);
			SQL_Query_exec("DELETE FROM `warnings` WHERE `active` = 'yes' AND `userid` IN ($list)");
			SQL_Query_exec("UPDATE `users` SET `warned` = 'no' WHERE `id` IN ($list)");
			write_log(tt_h($CURUSER["username"]) . " has removed a warning for user(s): $list");
		}

		tt_redirect("admincp.php?action=warned", tt_t("ENTRIES_CONFIRMED", "Entries confirmed."), "success");
	}

	$perpage = 50;
	$count = admin_row_count("users", "WHERE enabled = 'yes' AND status = 'confirmed' AND warned = 'yes'");
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, 'admincp.php?action=warned&amp;');

	$res = SQL_Query_exec("SELECT `id`, `username`, `class`, `added`, `last_access`, `downloaded`, `uploaded` FROM `users` WHERE `enabled` = 'yes' AND `status` = 'confirmed' AND `warned` = 'yes' ORDER BY `added` DESC $limit");

	admin_stdhead(T_("WARNED_USERS"));

	begin_frame(T_("WARNED_USERS"));
	?>

	<div style="margin-top:10px; margin-bottom:15px" align="center">
		<?php echo tt_t("ACP_WARNED_INTRO", "This page displays all users which are enabled and have active warnings."); ?>
		<?php if ($warn_can_remove) echo " " . tt_t("ACP_WARNED_INTRO_DELETE", "They can be removed for all or per user. If you remove a warning for poor ratio, the user gets more time."); ?>
		<div style="margin-top:5px" align="center"><?php echo sprintf(tt_t("ACP_WARNED_COUNT", "We have %s warned users"), "<b class='acp-bad'>" . number_format($count) . "</b>"); ?></div>
	</div>

	<?php if ($count > $perpage) { print($pagertop); } ?>
	<?php if ($count > 0): ?>

	<form id="warned" method="post" action="admincp.php?action=warned&amp;do=delete">
	<table border="0" cellpadding="4" cellspacing="0" width="100%" align="center" class="table_table">
	<tr>
		<th class="table_head" align="left"><?php echo T_("USERNAME"); ?></th>
		<th class="table_head" align="left"><?php echo T_("CLASS"); ?></th>
		<th class="table_head" align="left"><?php echo T_("UPLOADED"); ?></th>
		<th class="table_head" align="left"><?php echo T_("DOWNLOADED"); ?></th>
		<th class="table_head" align="left"><?php echo T_("RATIO"); ?></th>
		<th class="table_head"><?php echo T_("ADDED"); ?></th>
		<th class="table_head"><?php echo tt_t("ACP_LAST_ACCESS", "Last access"); ?></th>
		<th class="table_head"><?php echo tt_t("ACP_WARNINGS", "Warnings"); ?></th>
		<th class="table_head"><b class="acp-bad">H&amp;R</b></th>
		<?php if ($warn_can_remove) { ?>
		<th class="table_head"><input type="checkbox" name="checkall" onclick="checkAll(this.form.id);" /></th>
		<?php } ?>
	</tr>

	<?php
	while ($row = admin_fetch_assoc($res)):
		$uid = (int)$row["id"];
		$hnrcount = admin_row_count("snatched", "WHERE `uid` = $uid AND `hnr` = 'yes'");
		$hnr = ($hnrcount > 0) ? "<b class='acp-bad'>$hnrcount</b>" : "<b class='acp-good'>" . T_("NO") . "</b>";
		$lastaccess = ($row["last_access"] == "0000-00-00 00:00:00") ? tt_t("ACP_NEVER_LOGGED", "Never logged in") : acp_date($row["last_access"], "d-M-Y H:i");
	?>

	<tr>
		<td class="table_col1"><?php echo acp_user_link($uid, $row["username"]); ?></td>
		<td class="table_col2"><?php echo tt_h(get_user_class_name($row["class"])); ?></td>
		<td class="table_col1"><b class="acp-good"><?php echo mksize($row["uploaded"]); ?></b></td>
		<td class="table_col2"><b class="acp-bad"><?php echo mksize($row["downloaded"]); ?></b></td>
		<td class="table_col1"><?php echo acp_ratio($row["uploaded"], $row["downloaded"]); ?></td>
		<td class="table_col2" align="center"><?php echo acp_date($row["added"], "d-M-Y H:i") . "<br />" . acp_ago($row["added"]); ?></td>
		<td class="table_col1" align="center"><?php echo $lastaccess . "<br />" . acp_ago($row["last_access"]); ?></td>
		<td class="table_col1" align="center"><b class="acp-bad"><?php echo tt_t("ACP_ACTIVE", "Active"); ?></b>: &nbsp;&nbsp; [<a href="account-details.php?id=<?php echo $uid; ?>#warnings"><b><?php echo number_format(admin_row_count("warnings", "WHERE userid = $uid AND active = 'yes'")); ?></b></a>]
		<div style="margin-top:4px"><b class="acp-good"><?php echo tt_t("ACP_EXPIRED", "Expired"); ?></b>: &nbsp;[<a href="account-details.php?id=<?php echo $uid; ?>#warnings"><b><?php echo number_format(admin_row_count("warnings", "WHERE userid = $uid AND active != 'yes'")); ?></b></a>]</div></td>
		<td class="table_col1" align="center"><?php echo $hnr; ?></td>
		<?php if ($warn_can_remove) { ?>
		<td class="table_col2" align="center"><input type="checkbox" name="warned[]" value="<?php echo $uid; ?>" /></td>
		<?php } ?>
	</tr>
	<?php endwhile; ?>
	<?php if ($warn_can_remove) { ?>
	<tr>
		<td colspan="10" align="right">
			<input type="submit" class="btnSubmit3" name="removeall" value="<?php echo tt_h(tt_t("ACP_REMOVE_ALL", "Remove all")); ?>"<?php echo acp_confirm(tt_t("ACP_CONFIRM_REMOVE_ALL_WARNINGS", "Remove ALL active warnings?")); ?> />
			<input type="submit" class="btnSubmit3" value="<?php echo tt_h(tt_t("ACP_REMOVE_SELECTED", "Remove selected")); ?>" />
		</td>
	</tr>
	<?php } ?>
	</table>
	</form>
	<?php else: ?>
	<?php echo acp_note("<b>" . tt_t("ACP_NO_WARNED", "No warned users!") . "</b>"); ?>
	<?php
	endif;

	if ($count > $perpage) { print($pagerbottom); } else { print("<br />"); }

	end_frame();
	stdfoot();
	die;
}


#====================================#
#  Start Disabled Users              #
#====================================#
if ($action == "disabled")
{
	if ($do == "delete")
	{
		acp_need_post();
		if ($CURUSER["delete_users"] != "yes")
			acp_deny();

		$back = " &nbsp; [<a href='admincp.php?action=disabled'><b>" . T_("GO_BACK") . "</b></a>]";

		if (!empty($_POST["enable"]))
		{
			$ids = acp_lower_ids($_POST['disabled'] ?? array());
			if (!$ids) show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED") . $back, 1);
			$res = SQL_Query_exec("SELECT `id`, `username` FROM `users` WHERE `id` IN (" . implode(",", $ids) . ")");
			while ($row = admin_fetch_row($res))
				write_log("Disabled account <b>" . tt_h($row[1]) . "</b> (ID: <b>" . (int)$row[0] . "</b>) has been <b>enabled</b> by <b>" . tt_h($CURUSER["username"]) . "</b>");
			SQL_Query_exec("UPDATE users SET `enabled` = 'yes' WHERE id IN (" . implode(",", $ids) . ")");
		}
		else
		{
			if (!empty($_POST["removeall"])) {
				$ids = array();
				$res = SQL_Query_exec("SELECT `id` FROM `users` WHERE `enabled` = 'no' AND `status` = 'confirmed' AND class < " . (int)get_user_class());
				while ($row = admin_fetch_row($res))
					$ids[] = (int)$row[0];
			} else {
				$ids = acp_lower_ids($_POST['disabled'] ?? array());
				if (!$ids) show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED") . $back, 1);
			}
			if ($ids) {
				$res = SQL_Query_exec("SELECT `id`, `username` FROM `users` WHERE `id` IN (" . implode(",", $ids) . ")");
				while ($row = admin_fetch_row($res))
				{
					write_log("Disabled account <b>" . tt_h($row[1]) . "</b> (ID: <b>" . (int)$row[0] . "</b>) has been <b>deleted</b> by <b>" . tt_h($CURUSER["username"]) . "</b>");
					deleteaccount($row[0]);
				}
			}
		}
		tt_redirect("admincp.php?action=disabled", tt_t("ACTION_EXECUTED_OK", "The action was executed successfully."), "success");
	}

	$perpage = 50;
	$count = admin_row_count("users", "WHERE enabled = 'no' AND status = 'confirmed'");
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, 'admincp.php?action=disabled&amp;');

	$res = SQL_Query_exec("SELECT `id`, `username`, `class`, `added`, `last_access`, `downloaded`, `uploaded` FROM `users` WHERE `enabled` = 'no' AND `status` = 'confirmed' ORDER BY `added` DESC $limit");

	admin_stdhead(T_("DISABLED_USERS"));
	begin_frame(T_("DISABLED_USERS"));

	echo acp_note(sprintf(tt_t("ACP_DISABLED_COUNT", "We have %s disabled users"), "<b class='acp-bad'>" . number_format($count) . "</b>"));

	if ($count > 0)
	{
		if ($count > $perpage) { print($pagertop); }
		$candel = ($CURUSER["delete_users"] == "yes");
		?>
		<form id="disabled" method="post" action="admincp.php?action=disabled&amp;do=delete">
			<table border="0" cellpadding="4" cellspacing="0" align="center" class="table_table">
				<tr>
					<th class="table_head" align="left"><?php echo T_("USERNAME"); ?></th>
					<th class="table_head" align="left"><?php echo T_("CLASS"); ?></th>
					<th class="table_head" align="left"><?php echo T_("UPLOADED"); ?></th>
					<th class="table_head" align="left"><?php echo T_("DOWNLOADED"); ?></th>
					<th class="table_head" align="left"><?php echo T_("RATIO"); ?></th>
					<th class="table_head"><?php echo T_("ADDED"); ?></th>
					<th class="table_head"><?php echo tt_t("ACP_LAST_ACCESS", "Last access"); ?></th>
				  <?php if ($candel) { ?>
					<th class="table_head"><input type="checkbox" name="checkall" onclick="checkAll(this.form.id);" /></th>
				  <?php } ?>
				</tr>

				<?php while ($row = admin_fetch_assoc($res)):
					$lastaccess = ($row["last_access"] == "0000-00-00 00:00:00") ? tt_t("ACP_NEVER_LOGGED", "Never logged in") : acp_date($row["last_access"]);
				?>
				<tr>
					<td class="table_col1"><?php echo acp_user_link($row["id"], $row["username"]); ?></td>
					<td class="table_col2"><?php echo tt_h(get_user_class_name($row["class"])); ?></td>
					<td class="table_col1"><b class="acp-good"><?php echo mksize($row["uploaded"]); ?></b></td>
					<td class="table_col2"><b class="acp-bad"><?php echo mksize($row["downloaded"]); ?></b></td>
					<td class="table_col1"><?php echo acp_ratio($row["uploaded"], $row["downloaded"]); ?></td>
					<td class="table_col2" align="center"><?php echo acp_date($row["added"]) . "<br />" . acp_ago($row["added"]); ?></td>
					<td class="table_col1" align="center"><?php echo $lastaccess . "<br />" . acp_ago($row["last_access"]); ?></td>
				  <?php if ($candel) { ?>
					<td class="table_col2" align="center"><?php if ((int)$row["class"] < get_user_class()) { ?><input type="checkbox" name="disabled[]" value="<?php echo (int)$row["id"]; ?>" /><?php } ?></td>
				  <?php } ?>
				</tr>
				<?php endwhile; ?>

				<?php if ($candel) { ?>
					<tr>
						<td colspan="3" align="left">
							<input type="submit" name="enable" value="<?php echo tt_h(tt_t("ACP_ENABLE_SELECTED", "Enable selected users")); ?>" />
						</td>
						<td colspan="5" align="right">
							<input type="submit" name="removeall" value="<?php echo tt_h(tt_t("ACP_DELETE_ALL_USERS", "Delete all users")); ?>"<?php echo acp_confirm(tt_t("ACP_CONFIRM_DELETE_ALL_DISABLED", "Delete ALL disabled accounts? This cannot be undone.")); ?> />
							<input type="submit" value="<?php echo tt_h(tt_t("ACP_DELETE_SELECTED_USERS", "Delete selected users")); ?>"<?php echo acp_confirm(tt_t("ACP_CONFIRM_DELETE_USERS", "Delete the selected accounts? This cannot be undone.")); ?> />
						</td>
					</tr>
				<?php } ?>
			</table>
		</form>
		<?php

		if ($count > $perpage) { print($pagerbottom); } else { print("<br />"); }
	} else {
		echo acp_note(tt_t("ACP_NO_DISABLED", "No disabled users!"));
	}

	end_frame();
	stdfoot();
	die;
}
#====================================#
#  End Disabled Users                #
#====================================#


#======================================================================#
#    Manual Registration Confirm
#======================================================================#
if ($action == "confirmreg")
{
	if ($do == "confirm")
	{
		acp_need_post();
		// Upload / download a member gets when the account is confirmed (config.php, defaults 5 GB / 1 GB)
		$upload   = sprintf('%.0f', (float)tt_cfg('CONFIRMREG_UPLOAD', 5368709120));
		$download = sprintf('%.0f', (float)tt_cfg('CONFIRMREG_DOWNLOAD', 1073741824));

		if (!empty($_POST["confirmall"]))
			SQL_Query_exec("UPDATE `users` SET `status` = 'confirmed', `uploaded` = '$upload', `downloaded` = '$download' WHERE `status` = 'pending' AND `invited_by` = '0'");
		else
		{
			$ids = acp_int_list($_POST["users"] ?? array());
			if (!$ids) show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED") . " &nbsp; [<a href='admincp.php?action=confirmreg'><b>" . T_("GO_BACK") . "</b></a>]", 1);
			SQL_Query_exec("UPDATE `users` SET `status` = 'confirmed', `uploaded` = '$upload', `downloaded` = '$download' WHERE `status` = 'pending' AND `invited_by` = '0' AND `id` IN (" . implode(",", $ids) . ")");
		}

		tt_redirect("admincp.php?action=confirmreg", tt_t("ENTRIES_CONFIRMED", "Entries confirmed."), "success");
	}

	$count = admin_row_count("users", "WHERE status = 'pending' AND invited_by = '0'");

	list($pagertop, $pagerbottom, $limit) = pager(25, $count, 'admincp.php?action=confirmreg&amp;');

	$res = SQL_Query_exec("SELECT `id`, `username`, `email`, `added`, `ip` FROM `users` WHERE `status` = 'pending' AND `invited_by` = '0' ORDER BY `added` DESC $limit");

	admin_stdhead(tt_t("ACP_CONFIRMREG", "Manual registration confirm"));

	begin_frame(tt_t("ACP_CONFIRMREG", "Manual registration confirm"));

	echo acp_note(tt_t("ACP_CONFIRMREG_INTRO", "This page displays all unconfirmed users, except users that were invited by members.")
		. "<div style='margin-top:5px'>" . sprintf(tt_t("ACP_PENDING_COUNT", "%s members are pending"), "<b class='acp-info'>" . number_format($count) . "</b>") . "</div>");

	if ($count > 0): ?>
		<form id="confirmreg" method="post" action="admincp.php?action=confirmreg&amp;do=confirm">
			<table border="0" cellpadding="4" cellspacing="0" align="center" class="table_table">
				<tr>
					<th class="table_head" align="left"><?php echo T_("USERNAME"); ?></th>
					<th class="table_head" align="left"><?php echo T_("EMAIL"); ?></th>
					<th class="table_head" align="left"><?php echo T_("IP"); ?></th>
					<th class="table_head"><?php echo T_("REGISTERED"); ?></th>
					<th class="table_head"><input type="checkbox" name="checkall" onclick="checkAll(this.form.id);" /></th>
				</tr>

			<?php while ($row = admin_fetch_assoc($res)): ?>
				<tr>
					<td class="table_col1"><a href="account-details.php?id=<?php echo (int)$row["id"]; ?>"><?php echo tt_h($row["username"]); ?></a></td>
					<td class="table_col2"><?php echo tt_h($row["email"]); ?></td>
					<td class="table_col2"><?php echo tt_h($row["ip"]); ?></td>
					<td class="table_col1" align="center"><?php echo acp_date($row["added"], "d-M-Y H:i"); ?></td>
					<td class="table_col1" align="center"><input type="checkbox" name="users[]" value="<?php echo (int)$row["id"]; ?>" /></td>
				</tr>
			<?php endwhile; ?>

				<tr>
					<td colspan="5" align="right">
					<input type="submit" class="btnSubmit2" name="confirmall" value="<?php echo tt_h(tt_t("ACP_CONFIRM_ALL", "Confirm all")); ?>" />
					<input type="submit" class="btnSubmit3" value="<?php echo tt_h(tt_t("ACP_CONFIRM_CHECKED", "Confirm checked")); ?>" />
					</td>
				</tr>
			</table>
		</form>
	<?php
	endif;

	if ($count > 25) echo $pagerbottom;

	end_frame();
	stdfoot();
	die;
}

#======================================================================#
#    View Pending Invited Users / Invited Users
#======================================================================#
/** Deletes pending invited accounts and gives the invite back to the inviter. */
function acp_delete_pending_invites($ids)
{
	$ids = acp_int_list($ids);
	if (!$ids) show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED"), 1);
	$res = SQL_Query_exec("SELECT u.id, u.invited_by, i.invitees FROM users u LEFT JOIN users i ON u.invited_by = i.id WHERE u.status = 'pending' AND u.invited_by != '0' AND u.id IN (" . implode(",", $ids) . ")");
	while ($row = admin_fetch_assoc($res))
	{
		# We remove the invitee from the inviter and give them back their invite.
		$invitees = str_replace((int)$row["id"] . " ", "", (string)$row["invitees"]);
		SQL_Query_exec("UPDATE `users` SET `invites` = `invites` + 1, `invitees` = " . tt_sqlq($invitees) . " WHERE `id` = " . (int)$row["invited_by"]);
		deleteaccount($row["id"]);
	}
}

if ($action == "pendinginvite")
{
	if ($do == "del")
	{
		acp_need_post();
		acp_delete_pending_invites($_POST["users"] ?? array());
		tt_redirect("admincp.php?action=pendinginvite", tt_t("ENTRIES_DELETED", "Entries deleted."), "success");
	}

	$count = admin_row_count("users", "WHERE status = 'pending' AND invited_by != '0'");

	$perpage = 50;
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, 'admincp.php?action=pendinginvite&amp;');

	$res = SQL_Query_exec("SELECT u.id, u.username, u.email, u.added, u.invited_by, i.username as inviter FROM users u LEFT JOIN users i ON u.invited_by = i.id WHERE u.status = 'pending' AND u.invited_by != '0' ORDER BY u.added DESC $limit");

	admin_stdhead(T_("PENDING_INVITED_USERS"));
	begin_frame(T_("PENDING_INVITED_USERS"));

	echo acp_note(tt_t("ACP_PENDINGINV_INTRO", "This page displays all invited users which have not activated their account yet.")
		. "<br />" . tt_t("ACP_PENDINGINV_INTRO2", "When you delete a user, the inviter gets the invite back and all data of the account is deleted.")
		. "<div style='margin-top:10px'>" . sprintf(tt_t("ACP_PENDING_COUNT", "%s members are pending"), "<b>" . number_format($count) . "</b>") . "</div>");

	if ($count > $perpage) { echo $pagertop; }

	if ($count > 0): ?>
	<form id="pendinginvite" method="post" action="admincp.php?action=pendinginvite">
	<input type="hidden" name="do" value="del" />
	<table border="0" cellpadding="5" cellspacing="0" align="center" class="table_table">
	<tr>
		<td class="table_head" align="left"><?php echo tt_t("ACP_TEMP_NAME", "Temporary name"); ?></td>
		<td class="table_head" align="left"><?php echo T_("EMAIL"); ?></td>
		<td class="table_head" align="center"><?php echo tt_t("ACP_INVITED_AT", "Invited at"); ?></td>
		<td class="table_head" align="left"><?php echo tt_t("ACP_INVITED_BY", "Invited by"); ?></td>
		<td class="table_head" align="center"><input type="checkbox" name="checkall" onclick="checkAll(this.form.id);" /></td>
	</tr>
	<?php while ($row = admin_fetch_assoc($res)): ?>
	<tr>
		<td class="table_col1" align="left"><a href="account-details.php?id=<?php echo (int)$row["id"]; ?>"><?php echo tt_h($row["username"]); ?></a></td>
		<td class="table_col2" align="left"><?php echo tt_h($row["email"]); ?></td>
		<td class="table_col1" align="center"><?php echo acp_date($row["added"]); ?></td>
		<td class="table_col2" align="left"><?php echo acp_user_link($row["invited_by"], $row["inviter"]); ?></td>
		<td class="table_col1" align="center"><input type="checkbox" name="users[]" value="<?php echo (int)$row["id"]; ?>" /></td>
	</tr>
	<?php endwhile; ?>
	<tr>
		<td colspan="5" align="right">
		<input type="submit" class="btnSubmit2" value="<?php echo tt_h(tt_t("ACP_DELETE_CHECKED", "Delete checked")); ?>" />
		</td>
	</tr>
	</table>
	</form>
	<?php
	endif;

	if ($count > $perpage) { echo $pagerbottom; } else { echo "<br />"; }

	end_frame();
	stdfoot();
	die;
}

if ($action == "invited")
{
	if ($do == "del")
	{
		acp_need_post();
		acp_delete_pending_invites($_POST["users"] ?? array());
		tt_redirect("admincp.php?action=invited", tt_t("ENTRIES_DELETED", "Entries deleted."), "success");
	}

	$count = admin_row_count("users", "WHERE status = 'confirmed' AND invited_by != '0'");

	$perpage = 50;
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, 'admincp.php?action=invited&amp;');

	$res = SQL_Query_exec("SELECT u.id, u.username, u.email, u.added, u.last_access, u.class, u.invited_by, i.username as inviter FROM users u LEFT JOIN users i ON u.invited_by = i.id WHERE u.status = 'confirmed' AND u.invited_by != '0' ORDER BY u.added DESC $limit");

	admin_stdhead(T_("INVITED_USERS"));
	begin_frame(T_("INVITED_USERS"));

	echo acp_note(tt_t("ACP_INVITED_INTRO", "This page displays all invited users which have activated their account.")
		. "<div style='margin-top:10px'>" . sprintf(tt_t("ACP_INVITED_COUNT", "%s members have confirmed invites"), "<b>" . number_format($count) . "</b>") . "</div>");

	if ($count > $perpage) { echo $pagertop; }

	if ($count > 0): ?>
	<table border="0" cellpadding="5" cellspacing="0" align="center" class="table_table">
	<tr>
		<td class="table_head" align="left"><?php echo T_("USERNAME"); ?></td>
		<td class="table_head" align="left"><?php echo T_("EMAIL"); ?></td>
		<td class="table_head" align="center"><?php echo tt_t("ACP_INVITED_AT", "Invited at"); ?></td>
		<td class="table_head" align="center"><?php echo tt_t("ACP_LAST_ACCESS", "Last access"); ?></td>
		<td class="table_head" align="left"><?php echo tt_t("ACP_INVITED_BY", "Invited by"); ?></td>
	</tr>
	<?php while ($row = admin_fetch_assoc($res)): ?>
	<tr>
		<td class="table_col1" align="left"><?php echo acp_user_link($row["id"], $row["username"]); ?></td>
		<td class="table_col2" align="left"><?php echo tt_h($row["email"]); ?></td>
		<td class="table_col1" align="center"><?php echo acp_date($row["added"]); ?></td>
		<td class="table_col2" align="center"><?php echo acp_date($row["last_access"]); ?></td>
		<td class="table_col1" align="left"><?php echo acp_user_link($row["invited_by"], $row["inviter"]); ?></td>
	</tr>
	<?php endwhile; ?>
	</table>
	<?php
	endif;

	if ($count > $perpage) { echo $pagerbottom; } else { echo "<br />"; }

	end_frame();
	stdfoot();
	die;
}

#======================================================================#
#  Simple User Search
#======================================================================#
if ($action == "users")
{
	if ($CURUSER['delete_users'] == 'no' || $CURUSER['delete_torrents'] == 'no')
		tt_redirect("admincp.php", tt_t("NO_PERMISSION_HERE", "You do not have permission to be here."), "error");

	if ($do == "del")
	{
		acp_need_post();
		// only members with a lower class than yours (and never yourself)
		$ids = acp_lower_ids($_POST["users"] ?? array());
		if (!$ids) show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED"), 1);
		$list = implode(",", $ids);

		// torrents first (the owner id is needed), then the accounts
		if (!empty($_POST['inc']))
		{
			$res = SQL_Query_exec("SELECT `id`, `name` FROM `torrents` WHERE `owner` IN ($list)");
			while ($row = admin_fetch_row($res))
			{
				write_log("Torrent '" . tt_h($row[1]) . "' (ID: " . (int)$row[0] . ") was deleted by " . tt_h($CURUSER["username"]));
				deletetorrent($row[0]);   // was $row["id"] on a numeric row = never deleted
			}
		}

		$res = SQL_Query_exec("SELECT `id`, `username` FROM `users` WHERE `id` IN ($list)");
		while ($row = admin_fetch_row($res))
		{
			write_log("Account '" . tt_h($row[1]) . "' (ID: " . (int)$row[0] . ") was deleted by " . tt_h($CURUSER["username"]));
			deleteaccount($row[0]);
		}

		tt_redirect("admincp.php?action=users", tt_t("ENTRIES_DELETED", "Entries deleted."), "success");
	}

	$search = trim((string)($_GET['search'] ?? ''));
	$where = '';
	if ($search !== '')
	{
		$s = tt_sqlq('%' . $search . '%');
		// brackets: without them "status='confirmed' AND a OR b OR c" also found unconfirmed users
		$where = "AND (username LIKE $s OR email LIKE $s OR ip LIKE $s)";
	}

	$count = admin_row_count("users", "WHERE status = 'confirmed' $where");

	$perpage = 50;
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, 'admincp.php?action=users&amp;' . ($search !== '' ? 'search=' . urlencode($search) . '&amp;' : ''));

	$res = SQL_Query_exec("SELECT id, username, class, email, ip, added, last_access FROM users WHERE status = 'confirmed' $where ORDER BY id $limit");

	admin_stdhead(T_("SIMPLE_USER_SEARCH"));
	begin_frame(T_("SIMPLE_USER_SEARCH"));

	echo acp_note(tt_t("ACP_USERS_INTRO", "This page shows all users. You can search by user name, e-mail and IP.")
		. "<br /><i>" . tt_t("ACP_USERS_INTRO2", "If nothing is shown, try another search.") . "</i>");
	?>
	<div style="margin-bottom:10px" align="center">
		<form method="get" action="admincp.php">
			<input type="hidden" name="action" value="users" />
			<b><?php echo T_("SEARCH"); ?></b>: <input type="text" name="search" class="btnBig" value="<?php echo tt_h($search); ?>" />
			<input type="submit" class="button2" value="<?php echo tt_h(T_("SEARCH")); ?>" />
		</form>
	</div>

	<?php if ($count > $perpage) { echo $pagertop; } ?>

	<?php if ($count > 0): ?>
	<form id="usersearch" method="post" action="admincp.php?action=users">
	<input type="hidden" name="do" value="del" />
	<table border="0" cellpadding="4" cellspacing="0" align="center" class="table_table">
	<tr>
		<th class="table_head" align="left"><?php echo T_("USERNAME"); ?></th>
		<th class="table_head" align="left"><?php echo T_("EMAIL"); ?></th>
		<th class="table_head" align="left"><?php echo T_("IP"); ?></th>
		<th class="table_head"><?php echo T_("ADDED"); ?></th>
		<th class="table_head"><?php echo T_("LAST_VISIT"); ?></th>
		<th class="table_head"><input type="checkbox" name="checkall" onclick="checkAll(this.form.id);" /></th>
	</tr>
	<?php while ($row = admin_fetch_assoc($res)): ?>
	<tr>
		<td class="table_col1"><?php echo acp_user_link($row["id"], $row["username"]); ?></td>
		<td class="table_col2"><?php echo tt_h($row["email"]); ?></td>
		<td class="table_col1"><?php echo tt_h($row["ip"]); ?></td>
		<td class="table_col2" align="center"><?php echo acp_date($row["added"]); ?></td>
		<td class="table_col1" align="center"><?php echo acp_date($row["last_access"]); ?></td>
		<td class="table_col2" align="center"><?php if ((int)$row["class"] < get_user_class() && (int)$row["id"] != (int)$CURUSER["id"]) { ?><input type="checkbox" name="users[]" value="<?php echo (int)$row["id"]; ?>" /><?php } ?></td>
	</tr>
	<?php endwhile; ?>
	<tr>
		<td colspan="7" align="right">
		<input type="submit" class="btnSubmit4" name="inc" value="<?php echo tt_h(tt_t("ACP_DELETE_INCL_TORRENTS", "Delete (incl. torrents)")); ?>"<?php echo acp_confirm(tt_t("ACP_CONFIRM_DELETE_USERS_TORRENTS", "Delete the selected accounts AND all their torrents?")); ?> />
		<input type="submit" class="button2" value="<?php echo tt_h(T_("DELETE")); ?>"<?php echo acp_confirm(tt_t("ACP_CONFIRM_DELETE_USERS", "Delete the selected accounts? This cannot be undone.")); ?> />
		</td>
	</tr>
	</table>
	</form>
	<?php
	endif;

	if ($count > $perpage) { echo $pagerbottom; }

	end_frame();
	stdfoot();
	die;
}

#======================================================================#
#  SQL Error Log
#======================================================================#
if ($action == 'sqlerr')
{
	if (($_POST['do'] ?? '') == 'delete')
	{
		$ids = acp_int_list($_POST['ids'] ?? array());
		if (!$ids) show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED"), 1);
		SQL_Query_exec("DELETE FROM `sqlerr` WHERE `id` IN (" . implode(",", $ids) . ")");
		tt_redirect("admincp.php?action=sqlerr", tt_t("ENTRIES_DELETED", "Entries deleted."), "success");
	}

	$count = admin_row_count('sqlerr');

	list($pagertop, $pagerbottom, $limit) = pager(50, $count, 'admincp.php?action=sqlerr&amp;');

	$res = SQL_Query_exec("SELECT * FROM `sqlerr` ORDER BY `id` DESC $limit");

	admin_stdhead(T_("VIEW_SQL_ERRORS"));
	begin_frame(T_("VIEW_SQL_ERRORS"));

	if ($count > 50) echo $pagertop;

	if ($count > 0): ?>
	<form id="sqlerr" method="post" action="admincp.php?action=sqlerr">
	<input type="hidden" name="do" value="delete" />
	<table cellpadding="5" class="table_table" width="100%">
	<tr>
		<th class="table_head"><?php echo tt_t("ACP_MESSAGE", "Message"); ?></th>
		<th class="table_head"><?php echo T_("ADDED"); ?></th>
		<th class="table_head"><input type="checkbox" name="checkall" onclick="checkAll(this.form.id);" /></th>
	</tr>
	<?php while ($row = admin_fetch_assoc($res)): ?>
	<tr>
		<!-- SQL errors contain user input -> escaped (XSS before) -->
		<td class="table_col2"><?php echo nl2br(tt_h($row['txt'])); ?></td>
		<td class="table_col1"><?php echo tt_h(utc_to_tz($row['added'])); ?></td>
		<td class="table_col1"><input type="checkbox" name="ids[]" value="<?php echo (int)$row['id']; ?>" /></td>
	</tr>
	<?php endwhile; ?>
	<tr>
		<td align="right" colspan="3">
		<input type="submit" class="button" value="<?php echo tt_h(T_("DELETE")); ?>" />
		</td>
	</tr>
	</table>
	</form>
	<?php
	else:
		echo acp_note('<b>' . tt_t("ACP_NO_SQL_ERRORS", "No error logs found...") . '</b>');
	endif;

	if ($count > 50) echo $pagerbottom;

	end_frame();
	stdfoot();
	die;
}

#======================================================================#
#  Strong Privacy Users
#======================================================================#
if ($action == "privacylevel")
{
	$type = (string)($_GET['type'] ?? '');
	if (!in_array($type, array('low', 'normal', 'strong'), true))
		$type = '';

	$where = array();
	if ($type !== '')
		$where[] = "privacy = '$type'";
	$where[] = "enabled = 'yes'";
	$where[] = "status = 'confirmed'";
	$where = implode(' AND ', $where);

	$count = admin_row_count("users", "WHERE $where");

	$perpage = 50;
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "admincp.php?action=privacylevel&amp;" . ($type !== '' ? "type=$type&amp;" : ""));

	$res = SQL_Query_exec("SELECT id, username, class, email, ip, added, last_access FROM users WHERE $where ORDER BY class DESC, username ASC $limit");

	admin_stdhead(T_("PRIVACY_LEVEL"));
	begin_frame(T_("PRIVACY_LEVEL"));
	?>

	<table width="100%">
		<tr>
			<td align="center" valign="top">
				<form id='sort' action=''>
				<b><span class="acp-info"><?php echo tt_t("ACP_PRIVACY_INTRO", "This page displays all users which are enabled and confirmed, grouped by their"); ?></span> <?php echo T_("PRIVACY_LEVEL"); ?>:</b>
					<select name="type" onchange="window.location='admincp.php?action=privacylevel&type='+this.options[this.selectedIndex].value">
						<option value=""><?php echo T_("ANY"); ?></option>
						<option value="low" <?php echo ($type === "low" ? " selected='selected'" : ""); ?>><?php echo tt_t("ACP_PRIVACY_LOW", "Low"); ?></option>
						<option value="normal" <?php echo ($type === "normal" ? " selected='selected'" : ""); ?>><?php echo tt_t("ACP_PRIVACY_NORMAL", "Normal"); ?></option>
						<option value="strong" <?php echo ($type === "strong" ? " selected='selected'" : ""); ?>><?php echo tt_t("ACP_PRIVACY_STRONG", "Strong"); ?></option>
					</select>
				</form>
			</td>
		</tr>
	</table>

	<?php if ($count > 0): ?>
	<?php if ($count > $perpage) { echo $pagertop; } else { echo "<br />"; } ?>
	<table border="0" cellpadding="5" cellspacing="0" width="100%" align="center" class="table_table">
	<tr>
		<th class="table_head" align="left"><?php echo T_("USERNAME"); ?></th>
		<th class="table_head" align="left"><?php echo T_("CLASS"); ?></th>
		<th class="table_head" align="left"><?php echo T_("EMAIL"); ?></th>
		<th class="table_head" align="left"><?php echo T_("IP"); ?></th>
		<th class="table_head" align="center"><?php echo T_("ADDED"); ?></th>
		<th class="table_head" align="center"><?php echo T_("LAST_VISIT"); ?></th>
	</tr>
	<?php while ($row = admin_fetch_assoc($res)): ?>
	<tr>
		<td class="table_col1" align="left"><?php echo acp_user_link($row["id"], $row["username"]); ?></td>
		<td class="table_col2" align="left"><?php echo tt_h(get_user_class_name($row["class"])); ?></td>
		<td class="table_col1" align="left"><?php echo tt_h($row["email"]); ?></td>
		<td class="table_col2" align="left"><?php echo tt_h($row["ip"]); ?></td>
		<td class="table_col1" align="center"><?php echo acp_date($row["added"]); ?></td>
		<td class="table_col2" align="center"><?php echo acp_date($row["last_access"]); ?></td>
	</tr>
	<?php endwhile; ?>
	</table>
	<?php else: ?>
	<?php echo acp_note("<b>" . T_("NOTHING_FOUND") . "</b>"); ?>
	<?php
	endif;

	if ($count > $perpage) { echo $pagerbottom; } else { echo "<br />"; }

	end_frame();
	stdfoot();
	die;
}

#======================================================================#
# Word Censor Filter
#======================================================================#
if ($action == "censor")
{
	if ($site_config["OLD_CENSOR"])
	{
		// the buttons send a hidden "op" value (the old code compared the English button text)
		$op = (string)($_POST['op'] ?? '');
		if ($op === 'add' && trim((string)($_POST['word'] ?? '')) !== '')
		{
			SQL_Query_exec("INSERT INTO censor (word, censor) VALUES (" . tt_sqlq(trim($_POST['word'])) . "," . tt_sqlq((string)($_POST['censor'] ?? '')) . ")");
			tt_redirect("admincp.php?action=censor", tt_t("CENSOR_UPDATED", "Word censor has been updated."), "success");
		}
		if ($op === 'delete')
		{
			SQL_Query_exec("DELETE FROM censor WHERE word = " . tt_sqlq((string)($_POST['censor'] ?? '')) . " LIMIT 1");
			tt_redirect("admincp.php?action=censor", tt_t("CENSOR_UPDATED", "Word censor has been updated."), "success");
		}

		admin_stdhead(T_("WORD_CENSOR"));
		$res = SQL_Query_exec("SELECT word, censor FROM censor ORDER BY word");

		begin_frame(T_("WORD_CENSOR"));
		echo acp_note(tt_t("ACP_CENSOR_INTRO", "You can censor a single word or a whole sentence by replacing it with another word or phrase!"));
		?>
		<form method="post" action="admincp.php?action=censor">
			<input type="hidden" name="op" value="add" />
			<table class="f-border" cellspacing="0" cellpadding="5" align="center">
				<tr>
					<td><?php echo tt_t("ACP_BAD_WORD", "Bad word"); ?>:</td><td><input type="text" name="word" id="word" size="70" maxlength="500" value="" /></td>
				</tr>
				<tr>
					<td><?php echo tt_t("ACP_CENSOR_WITH", "Censor with"); ?>:</td><td><input type="text" name="censor" id="censor" size="70" maxlength="500" value="" /></td>
				</tr>
				<tr>
					<td colspan="2" align="center"><input type="submit" class="btnSubmit" name="submit" value="<?php echo tt_h(tt_t("ACP_ADD_CENSOR", "Add censor")); ?>" /></td>
				</tr>
			</table>
		</form>
		<br />
		<table border="0" cellpadding="5" cellspacing="0" align="center" class="table_table">
			<tr>
				<td class="table_head" align="center"><?php echo tt_t("ACP_BAD_WORD", "Bad word"); ?></td>
				<td class="table_head" align="center"><?php echo tt_t("ACP_CENSORED_WITH", "Censored with"); ?></td>
			</tr>
			<?php $words = array(); while ($row = admin_fetch_assoc($res)): $words[] = $row["word"]; ?>
			<tr>
				<td class="table_col2" align="left"><?php echo tt_h($row["word"]); ?></td>
				<td class="table_col2" align="left"><?php echo tt_h($row["censor"]); ?></td>
			</tr>
			<?php endwhile; ?>
		</table>
		<br />
		<form method="post" action="admincp.php?action=censor">
			<input type="hidden" name="op" value="delete" />
			<table class="f-border" cellspacing="0" cellpadding="5" align="center">
				<tr>
					<td><?php echo tt_t("ACP_REMOVE_CENSOR_FOR", "Remove censor for"); ?>:
						<select name="censor">
						<?php foreach ($words as $w) echo "<option value='" . tt_h($w) . "'>" . tt_h($w) . "</option>\n"; ?>
						</select>
					</td>
				</tr>
				<tr>
					<td align="center"><input type="submit" name="submit" class="btnSubmit2" value="<?php echo tt_h(tt_t("ACP_DELETE_CENSOR", "Delete censor")); ?>" /></td>
				</tr>
			</table>
		</form>
		<br />
		<?php
	}
	else
	{
		$to = (string)($_GET["to"] ?? '');
		if ($to == 'write')
		{
			acp_need_post();
			if (isset($_POST["badwords"]))
				@file_put_contents("censor.txt", (string)$_POST["badwords"], LOCK_EX);
			tt_redirect("admincp.php?action=censor", tt_t("CENSOR_UPDATED", "Word censor has been updated."), "success");
		}

		$badwords = is_file("censor.txt") ? (string)@file_get_contents("censor.txt") : '';

		admin_stdhead(T_("WORD_CENSOR"));
		begin_frame(T_("ACP_CENSORED"));
		echo '<form action="admincp.php?action=censor&amp;to=write" method="post">
			<table width="100%" align="center">
				<tr>
					<td align="center"><br />'.T_("ACP_CENSORED_NOTE").' <i class="fa-solid fa-ban admin-status-icon admin-no" aria-hidden="true" title="'.tt_h(tt_t("CENSORED", "Censored")).'"></i></td>
				</tr>
				<tr>
					<td align="center"><br /><textarea name="badwords" rows="25" cols="56">'.tt_h($badwords).'</textarea></td>
				</tr>
				<tr>
					<td align="center"><br />
						<input type="submit" class="btnSubmit" name="write" value="'.tt_h(T_("CONFIRM")).'" />
					</td>
				</tr>
			</table>
		</form><br />';
	}
	end_frame();
	stdfoot();
	die;
}
// End Word Censor Filter

#======================================================================#
# Start Camelot Mailer
#======================================================================#
if($action == "mass2")
{
	// ===| Camelot Mailer helpers: no fatal error when a file/folder is missing (PHP 8+) |===
	if (!function_exists('cm_dir')) {
		function cm_dir() { return ROOT_DIR . '/camelotemail/link'; }
		// The folder holds the list of e-mail addresses - it must never be readable from the web
		function cm_protect_dir() {
			$d = cm_dir();
			if (is_dir($d) && !is_file($d . '/.htaccess'))
				@file_put_contents($d . '/.htaccess', "# Camelot Mailer data - no web access\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n");
			if (is_dir($d) && !is_file($d . '/index.html'))
				@file_put_contents($d . '/index.html', '');
		}
		function cm_read($name) {
			$f = cm_dir() . '/' . $name . '.txt';
			if (!is_file($f) || !is_readable($f)) return '';
			$d = file_get_contents($f);
			return $d === false ? '' : $d;
		}
		function cm_write($name, $data) {
			$d = cm_dir();
			if (!is_dir($d)) @mkdir($d, 0755, true);
			cm_protect_dir();
			$data = (string)$data;
			if ($name === 'sender' || $name === 'subject') {
				$data = trim(str_replace(array("\r", "\n"), ' ', $data)); // prevents mail header injection
			}
			return @file_put_contents($d . '/' . $name . '.txt', $data, LOCK_EX) !== false;
		}
	}

	cm_protect_dir();

	// Number of receivers (only for the header)
	$cm_count = 0;
	foreach (preg_split('/\R/', cm_read('receiver')) as $cm_line) {
		if (trim($cm_line) !== '') $cm_count++;
	}

	admin_stdhead(tt_t("ACP_CAMELOT_MAILER", "Camelot Mailer"));
	begin_frame(tt_t("ACP_CAMELOT_MAILER", "Camelot Mailer"));

		if (!is_dir(cm_dir()) || !is_writable(cm_dir())) {
			echo '<div class="cm-alert"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>'.tt_t("ACP_CM_DIR_MISSING", "The folder <b>camelotemail/link</b> is missing or not writable (chmod 755/775).").'</span></div>';
		}

		echo '<div class="cm-wrap">';

		// ---------- Header ----------
		echo '<div class="cm-head">
				<div class="cm-head-title">
					<i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i>
					<div>
						<h2>'.tt_t("ACP_CAMELOT_MAILER", "Camelot Mailer").'</h2>
						<p>'.tt_t("ACP_CM_SUBTITLE", "Mass e-mail to your members").'</p>
					</div>
				</div>
				<div class="cm-head-stat">
					<strong id="cm-total">'.(int)$cm_count.'</strong>
					<span>'.T_("EMAILS_LIST").'</span>
				</div>
			</div>';

		echo '<div class="cm-grid">';

		// ---------- LEFT COLUMN: receivers ----------
		echo '<div class="cm-col cm-col-side">';

		$to = isset($_GET["to"]) ? htmlentities($_GET["to"]) : '';
		switch ($to)
		{
			case 'write':
				if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST["emails"]))
				{
					cm_write('receiver', $_POST["emails"]);
				}
				tt_redirect("admincp.php?action=mass2", tt_t("MAILER_EMAILS_UPDATED", "The list of emails has been updated."), "success");
				break;

			case '':
			case 'read':
			default:
				$emails = cm_read('receiver');

				echo '<form class="cm-card cm-card-tall" action="admincp.php?action=mass2&to=write" method="post" enctype="multipart/form-data">
					<div class="cm-card-head">
						<label for="cm-emails"><i class="fa-solid fa-users" aria-hidden="true"></i>'.T_("RECEIVER").'</label>
						<span class="cm-pill" id="cm-pill">'.(int)$cm_count.'</span>
					</div>
					<div class="cm-card-body">
						<textarea id="cm-emails" name="emails" class="cm-input cm-mono" spellcheck="false" placeholder="one@example.com&#10;two@example.com">'.htmlspecialchars($emails, ENT_QUOTES, "UTF-8").'</textarea>
						<span class="cm-hint">'.tt_t("ACP_CM_ONE_PER_LINE", "One address per line.").'</span>
					</div>
					<div class="cm-card-foot">
						<button type="submit" name="write" class="cm-btn cm-btn-ghost"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>'.T_("UPDATE").'</button>
					</div>
				</form>';
				break;
		}

		echo '</div>';

		// ---------- RIGHT COLUMN: sender, subject, message ----------
		echo '<div class="cm-col cm-col-main">';

		// Sender
		$se = isset($_GET["se"]) ? htmlentities($_GET["se"]) : '';
		switch ($se)
		{
			case 'send':
				if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST["sender"]))
				{
					cm_write('sender', $_POST["sender"]);
				}
				tt_redirect("admincp.php?action=mass2", tt_t("MAILER_SENDER_UPDATED", "The sender has been updated."), "success");
				break;

			case '':
			case 'read':
			default:
				$sender = cm_read('sender');

				echo '<form class="cm-card" action="admincp.php?action=mass2&se=send" method="post" enctype="multipart/form-data">
					<div class="cm-card-head">
						<label for="cm-sender"><i class="fa-solid fa-at" aria-hidden="true"></i>'.T_("SENDER").'</label>
					</div>
					<div class="cm-card-body cm-inline">
						<input type="text" id="cm-sender" name="sender" class="cm-input" value="'.htmlspecialchars($sender, ENT_QUOTES, "UTF-8").'">
						<button type="submit" name="send" class="cm-btn cm-btn-ghost"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>'.T_("UPDATE").'</button>
					</div>
				</form>';
				break;
		}

		// Subject
		$su = isset($_GET["su"]) ? htmlentities($_GET["su"]) : '';
		switch ($su)
		{
			case 'subj':
				if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST["subject"]))
				{
					cm_write('subject', $_POST["subject"]);
				}
				tt_redirect("admincp.php?action=mass2", tt_t("MAILER_SUBJECT_UPDATED", "The subject has been updated."), "success");
				break;

			case '':
			case 'read':
			default:
				$subject = cm_read('subject');

				echo '<form class="cm-card" action="admincp.php?action=mass2&su=subj" method="post" enctype="multipart/form-data">
					<div class="cm-card-head">
						<label for="cm-subject"><i class="fa-solid fa-heading" aria-hidden="true"></i>'.T_("SUBJECT").'</label>
					</div>
					<div class="cm-card-body cm-inline">
						<input type="text" id="cm-subject" name="subject" class="cm-input" value="'.htmlspecialchars($subject, ENT_QUOTES, "UTF-8").'">
						<button type="submit" name="subj" class="cm-btn cm-btn-ghost"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>'.T_("UPDATE").'</button>
					</div>
				</form>';
				break;
		}

		// Message
		$me = isset($_GET["me"]) ? htmlentities($_GET["me"]) : '';
		switch ($me)
		{
			case 'mess':
				if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST["message"]))
				{
					cm_write('message', $_POST["message"]);
				}
				tt_redirect("admincp.php?action=mass2", tt_t("MAILER_MESSAGE_UPDATED", "The message has been updated."), "success");
				break;

			case '':
			case 'read':
			default:
				$message = cm_read('message');

				echo '<form class="cm-card" action="admincp.php?action=mass2&me=mess" method="post" enctype="multipart/form-data">
					<div class="cm-card-head">
						<label for="cm-message"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>'.T_("MESSAGE").'</label>
					</div>
					<div class="cm-card-body">
						<textarea id="cm-message" name="message" class="cm-input cm-message">'.htmlspecialchars($message, ENT_QUOTES, "UTF-8").'</textarea>
					</div>
					<div class="cm-card-foot">
						<button type="submit" name="mess" class="cm-btn cm-btn-ghost"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>'.T_("UPDATE").'</button>
					</div>
				</form>';
				break;
		}

		echo '</div>'; // .cm-col-main
		echo '</div>'; // .cm-grid

		// ---------- Send ----------
		echo '<div class="cm-send">
				<p>'.tt_t("ACP_CM_SEND_NOTE", "Saved changes are used when you send. Update each section before sending.").'</p>
				<a class="cm-btn cm-btn-primary" href="camelotemail/mail.php"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i>'.T_("SUBMIT").'</a>
			</div>';

		echo '</div>'; // .cm-wrap

		// Live receiver counter while typing
		echo '<script>
		(function(){
			var t = document.getElementById("cm-emails");
			if (!t) return;
			var pill = document.getElementById("cm-pill");
			var total = document.getElementById("cm-total");
			function count(){
				var n = 0, lines = t.value.split(/\r?\n/);
				for (var i = 0; i < lines.length; i++) { if (lines[i].trim() !== "") n++; }
				if (pill) pill.textContent = n;
				if (total) total.textContent = n;
			}
			t.addEventListener("input", count);
		})();
		</script>';

	end_frame();
	stdfoot();
	die;
}
// End Camelot Mailer

// IP Bans (TorrentialStorm)
if ($action == "ipbans")
{
	if ($do == "del") {
		acp_need_post();
		$delids = acp_int_list($_POST["delids"] ?? array());
		if (!$delids) show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED"), 1);
		$res = SQL_Query_exec("SELECT * FROM bans WHERE id IN (" . implode(",", $delids) . ")");
		while ($row = admin_fetch_assoc($res)) {
			SQL_Query_exec("DELETE FROM bans WHERE id=" . (int)$row["id"]);
			// first/last are stored as IP text (long2ip() on them was a PHP 8 TypeError)
			write_log("IP Ban (" . tt_h($row["first"]) . " - " . tt_h($row["last"]) . ") was removed by " . (int)$CURUSER["id"] . " (" . tt_h($CURUSER["username"]) . ")");
		}
		tt_redirect("admincp.php?action=ipbans", tt_t("ACP_BANS_DELETED", "Ban(s) deleted."), "success");
	}

	if ($do == "add") {
		acp_need_post();
		$first = trim((string)($_POST["first"] ?? ''));
		$last = trim((string)($_POST["last"] ?? ''));
		$comment = trim((string)($_POST["comment"] ?? ''));
		if ($first == "" || $last == "" || $comment == "")
			show_error_msg(T_("ERROR"), T_("MISSING_FORM_DATA") . ".", 1);

		if (!validip($first) || !validip($last))
			show_error_msg(T_("ERROR"), tt_t("ACP_BAD_IP", "Bad IP address."), 1);
		// both addresses must be of the same family, and first <= last
		if (!tt_ip_in_range($first, $first, $last))
			show_error_msg(T_("ERROR"), tt_t("ACP_BAD_IP_RANGE", "The first IP must be lower than (or equal to) the last IP, both IPv4 or both IPv6."), 1);

		if (!admin_try_query("INSERT INTO bans (added, addedby, first, last, comment) VALUES(" . tt_sqlq(get_date_time()) . ", " . (int)$CURUSER["id"] . ", " . tt_sqlq($first) . ", " . tt_sqlq($last) . ", " . tt_sqlq($comment) . ")")) {
			if ($GLOBALS['acp_errno'] == 1062)
				show_error_msg(T_("ERROR"), tt_t("ACP_DUPLICATE_BAN", "Duplicate ban."), 1);
			show_error_msg(T_("ERROR"), T_("THEME_DATEBASE_ERROR"), 1);
		}
		write_log("<b>" . tt_h($CURUSER["username"]) . "</b> has added a ban for IPs: <b>" . tt_h($first) . "</b> to <b>" . tt_h($last) . "</b> with this comment: <b>" . tt_h($comment) . "</b>");
		tt_redirect("admincp.php?action=ipbans", tt_t("ACP_BAN_ADDED", "Ban added."), "success");
	}

	admin_stdhead(T_("BANNED_IPS"));
	begin_frame(T_("BANNED_IPS"));

	echo acp_note("<span class='acp-info'>" . tt_t("ACP_IPBANS_INTRO", "This page allows you to block single users or groups of users from this tracker by banning their IP or IP range") . "</span>");

	print("<form method='post' action='admincp.php?action=ipbans&amp;do=add'>\n");
		print("<table border='0' cellspacing='0' cellpadding='5' align='center' class='f-border'>\n");
			print("<tr><td colspan='2' align='center' class='table_head'><b>".tt_t("ACP_IPBAN_TITLE", "Ban an IP or a range of IPs")."</b></td></tr>\n");
			print("<tr><td>".tt_t("ACP_FIRST_IP", "First IP").":</td><td><input type='text' name='first' size='45' /></td></tr>\n");
			print("<tr><td>".tt_t("ACP_LAST_IP", "Last IP").":</td><td><input type='text' name='last' size='45' /></td></tr>\n");
			print("<tr><td align='center'>".tt_t("ACP_COMMENT", "Comment").":</td><td><input type='text' name='comment' size='45' /></td></tr>\n");
			print("<tr><td colspan='2' align='center'><div style='margin-bottom:5px'><input type='submit' class='button' value='".tt_h(tt_t("ACP_ADD_BAN", "Add ban"))."' /></div></td></tr>\n");
		print("</table>\n");
	print("</form><br />\n");

	$count = admin_row_count("bans");
	if ($count == 0)
		print(acp_note("<b>" . tt_t("ACP_NO_BANS", "No bans found") . "</b>"));
	else {
		$perpage = 50;	// 50 per page
		list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "admincp.php?action=ipbans&amp;");
		if ($count > $perpage) { echo $pagertop; }

		echo "<form id='ipbans' action='admincp.php?action=ipbans&amp;do=del' method='post'><table cellspacing='0' cellpadding='4' align='center' class='table_table'>
		<tr>
			<td class='table_head' align='center'>".T_("DATE_ADDED")."</td>
			<td class='table_head'>".tt_t("ACP_FIRST_IP", "First IP")."</td>
			<td class='table_head'>".tt_t("ACP_LAST_IP", "Last IP")."</td>
			<td class='table_head'>".T_("ADDED_BY")."</td>
			<td class='table_head'>".tt_t("ACP_COMMENT", "Comment")."</td>
			<td class='table_head'>".tt_t("ACP_BANNED_USER", "Banned user")."</td>
			<td class='table_head' align='center'><input type='checkbox' name='checkall' onclick='checkAll(this.form.id);' /></td>
		</tr>";

		$res = SQL_Query_exec("SELECT bans.*, users.username FROM bans LEFT JOIN users ON bans.addedby=users.id ORDER BY added $limit");
		while ($arr = admin_fetch_assoc($res))
		{
			// members whose last IP is inside the range (checked in PHP: text compare of IPs in SQL was wrong)
			$affected = array();
			$fbin = @inet_pton((string)$arr["first"]);
			if ($fbin !== false && strlen($fbin) == 4) {
				$resu = SQL_Query_exec("SELECT id, username, ip FROM users WHERE ip != '' AND INET_ATON(ip) BETWEEN INET_ATON(" . tt_sqlq($arr["first"]) . ") AND INET_ATON(" . tt_sqlq($arr["last"]) . ") LIMIT 5");
			} else {
				$resu = SQL_Query_exec("SELECT id, username, ip FROM users WHERE ip = " . tt_sqlq($arr["first"]) . " OR ip = " . tt_sqlq($arr["last"]) . " LIMIT 5");
			}
			while ($arru = admin_fetch_assoc($resu))
				$affected[] = acp_user_link($arru["id"], $arru["username"]);
			$affected_user = $affected ? implode(", ", $affected) : tt_t("ACP_NO_USER", "No user");

			echo "<tr>
				<td align='center' class='table_col1'>".acp_date($arr["added"])."</td>
				<td class='table_col2'>".tt_h($arr["first"])."</td>
				<td class='table_col1'>".tt_h($arr["last"])."</td>
				<td class='table_col2'>".acp_user_link($arr["addedby"], $arr["username"])."</td>
				<td class='table_col1'>".tt_h($arr["comment"])."</td>
				<td class='table_col2'>$affected_user</td>
				<td align='center' class='table_col2'><input type='checkbox' name='delids[]' value='".(int)$arr["id"]."' /></td>
			</tr>";
		}
		echo "<tr><td colspan='7' align='right'><input type='submit' class='btnSubmit2' value='".tt_h(tt_t("ACP_DELETE_CHECKED", "Delete checked"))."' /></td></tr>";
		echo "</table></form>";

		if ($count > $perpage) { echo $pagerbottom; }
		echo "<br />";
	}
	end_frame();
	stdfoot();
	die;
}
// End IP Bans (TorrentialStorm)


#======================================================================#
# Advanced User Search
#======================================================================#
if ($action == "usersearch") {
	$us_can_act = (get_user_class() >= (int)tt_cfg('USERSEARCH_ACTIONS_CLASS', 10));

	if ($do == "warndisable") {
		acp_need_post();
		if (!$us_can_act)
			acp_deny();

		// only members of a LOWER class (and never yourself)
		$ids = acp_lower_ids($_POST["warndisable"] ?? array());
		if (!$ids)
			show_error_msg(T_("ERROR"), tt_t("ACP_SELECT_USER", "You must select a user to edit (only members of a lower class can be changed)."), 1);
		$list = implode(",", $ids);

		if (!empty($_POST["disable"])) {
			SQL_Query_exec("UPDATE users SET enabled='no' WHERE id IN ($list)");
			write_log(tt_h($CURUSER["username"]) . " has disabled user(s): $list");
		}

		if (!empty($_POST["enable"])) {
			SQL_Query_exec("UPDATE users SET enabled='yes' WHERE id IN ($list)");
			write_log(tt_h($CURUSER["username"]) . " has enabled user(s): $list");
		}

		if (!empty($_POST["unwarn"])) {
			$msg = tt_sqlq(tt_t("ACP_PM_WARNING_REMOVED", "Your warning has been removed"));
			$now = tt_sqlq(get_date_time());
			$note = tt_sqlq(gmdate("Y-m-d") . " - Warning removed by " . $CURUSER['username'] . ".\n");
			foreach ($ids as $uid)
				SQL_Query_exec("INSERT INTO messages (sender, receiver, added, msg) VALUES (0, $uid, $now, $msg)");
			SQL_Query_exec("UPDATE users SET warned='no', modcomment=CONCAT($note, IFNULL(modcomment, '')) WHERE id IN ($list)");
		}

		tt_redirect((string)($_POST["referer"] ?? '') !== '' ? (string)$_POST["referer"] : "back", tt_t("ACTION_EXECUTED_OK", "The action was executed successfully."), "success");
	}

	admin_stdhead(T_("ADVANCED_USER_SEARCH"));
	begin_frame(T_("ADVANCED_USER_SEARCH"));

	if (isset($_GET['h'])) {
		echo "<br /><table class='table_table' cellspacing='0' cellpadding='4' border='0' align='center'><tr><td class='table_col1'>
			<div style='margin-left:7px; margin-right:7px; margin-top:7px' align='left'>\n
				".T_("SEARCH_INSTRUCTIONS")."
			</div><div style='margin-bottom:10px; margin-top:15px' align='center'><a href='admincp.php?action=usersearch' class='acp-btn'>".T_("GO_BACK")."</a></div>
			</td></tr></table><br />\n";
	} else {
		echo "<div style='margin-top:10px; margin-bottom:12px' align='center'>";
		echo "<a href='admincp.php?action=usersearch&amp;h=1' class='acp-btn'>".T_("INSTRUCTIONS")."</a>";
		echo "&nbsp; <a href='admincp.php?action=usersearch' class='acp-btn'>".T_("RESET")."</a>\n";
		echo "</div>";
	}

	// option lists (translated - the old code had a hard coded Romanian version)
	$opt_cmp  = array(tt_t("ACP_OPT_EQUAL", "Equal"), tt_t("ACP_OPT_ABOVE", "Above"), tt_t("ACP_OPT_BELOW", "Below"), tt_t("ACP_OPT_BETWEEN", "Between"));
	$opt_date = array(tt_t("ACP_OPT_ON", "On"), tt_t("ACP_OPT_BEFORE", "Before"), tt_t("ACP_OPT_AFTER", "After"), tt_t("ACP_OPT_BETWEEN", "Between"));
	$opt_any3 = function ($a, $b) { return array(T_("ANY"), $a, $b); };
	$sel = function ($name, $options) {
		$cur = (string)($_GET[$name] ?? '');
		$o = "<select name='$name' id='$name'>";
		foreach ($options as $i => $label)
			$o .= "<option value='$i'" . ($cur === (string)$i ? " selected='selected'" : "") . ">" . tt_h($label) . "</option>\n";
		return $o . "</select>";
	};
	$val = function ($name) { return tt_h($_GET[$name] ?? ''); };
	?>

	<form method="get" action="admincp.php">
		<input type="hidden" name="action" value="usersearch"/>
		<div>
			<table width="100%" border="0" cellspacing="0" cellpadding="2">
				<tr>
					<td valign="middle" class="table_head" align="right"><?php echo T_("NAME"); ?>:</td>
					<td class="table_col1"><input name="n" type="text" value="<?php echo $val('n'); ?>" size="31" /></td>

					<td valign="middle" class="table_head" align="right"><?php echo T_("RATIO"); ?>:</td>
					<td class="table_col1">
						<?php echo $sel('rt', $opt_cmp); ?>
						<input name="r" type="text" value="<?php echo $val('r'); ?>" size="5" maxlength="10" />
						<input name="r2" type="text" value="<?php echo $val('r2'); ?>" size="5" maxlength="10" />
					</td>

					<td valign="middle" class="table_head" align="right"><?php echo T_("CLASS"); ?>:</td>
					<td class="table_col1">
						<select name="c"><option value='1'><?php echo T_("ANY"); ?></option>
							<?php
							$cclass = (int)($_GET['c'] ?? 0);
							foreach (classlist() as $group) {
								$cid = (int)$group["group_id"] + 2;
								echo "<option value='$cid'".($cclass == $cid ? " selected='selected'" : "").">".tt_h($group["level"])."</option>\n";
							}
							?>
						</select>
					</td>
				</tr>

				<tr>
					<td valign="middle" class="table_head" align="right"><?php echo T_("DOWNLOADED"); ?> (GB):</td>
					<td class="table_col1">
						<?php echo $sel('dlt', $opt_cmp); ?>
						<input name="dl" type="text" id="dl" size="5" maxlength="10" value="<?php echo $val('dl'); ?>" />
						<input name="dl2" type="text" id="dl2" size="5" maxlength="10" value="<?php echo $val('dl2'); ?>" />
					</td>

					<td valign="middle" class="table_head" align="right"><?php echo T_("IP"); ?>:</td>
					<td class="table_col1"><input name="ip" type="text" value="<?php echo $val('ip'); ?>" maxlength="17" /></td>

					<td valign="middle" class="table_head" align="right"><?php echo T_("CONFIRMED"); ?>:</td>
					<td class="table_col1"><?php echo $sel('st', $opt_any3(tt_t("ACP_OPT_CONFIRMED", "Confirmed"), tt_t("ACP_OPT_PENDING", "Pending"))); ?></td>
				</tr>

				<tr>
					<td valign="middle" class="table_head" align="right"><?php echo T_("UPLOADED"); ?> (GB):</td>
					<td class="table_col1">
						<?php echo $sel('ult', $opt_cmp); ?>
						<input name="ul" type="text" id="ul" size="5" maxlength="10" value="<?php echo $val('ul'); ?>" />
						<input name="ul2" type="text" id="ul2" size="5" maxlength="10" value="<?php echo $val('ul2'); ?>" />
					</td>

					<td valign="middle" class="table_head" align="right"><?php echo T_("IP_MASK"); ?>:</td>
					<td class="table_col1"><input name="ma" type="text" value="<?php echo $val('ma'); ?>" maxlength="17" /></td>

					<td valign="middle" class="table_head" align="right"><?php echo T_("ENABLED"); ?>:</td>
					<td class="table_col1"><?php echo $sel('as', $opt_any3(T_("ENABLED"), T_("DISABLED"))); ?></td>
				</tr>

				<tr>
					<td valign="middle" class="table_head" align="right"><?php echo T_("REGISTERED"); ?>:</td>
					<td class="table_col1">
						<?php echo $sel('dt', $opt_date); ?>
						<input name="d" type="text" value="<?php echo $val('d'); ?>" size="8" maxlength="10" />
						<input name="d2" type="text" value="<?php echo $val('d2'); ?>" size="8" maxlength="10" />
					</td>

					<td valign="middle" class="table_head" align="right"><?php echo T_("LAST_VISIT"); ?>:</td>
					<td class="table_col1">
						<?php echo $sel('lst', $opt_date); ?>
						<input name="ls" type="text" value="<?php echo $val('ls'); ?>" size="8" maxlength="10" />
						<input name="ls2" type="text" value="<?php echo $val('ls2'); ?>" size="8" maxlength="10" />
					</td>

					<td valign="middle" class="table_head" align="right"><?php echo T_("WARNED"); ?>:</td>
					<td class="table_col1"><?php echo $sel('w', $opt_any3(T_("YES"), T_("NO"))); ?></td>
				</tr>

				<tr>
					<td valign="middle" class="table_head" align="right"><?php echo T_("EMAIL")?>:</td>
					<td class="table_col1" colspan="5"><input name="em" type="text" value="<?php echo $val('em'); ?>" size="31" /></td>
				</tr>

				<tr>
					<td colspan="6" align="center" style="padding-top:5px; padding-bottom:10px">
						<input name="submit" value="<?php echo tt_h(T_("SEARCH") . " " . T_("MEMBERS")); ?>" type="submit" />
					</td>
				</tr>
			</table>
		</div>
	</form>

<?php

	// Validates date in the form [yy]yy-mm-dd; returns the date if valid, 0 otherwise.
	function mkdate($date) {
		if (strpos($date, '-'))
			$a = explode('-', $date);
		elseif (strpos($date, '/'))
			$a = explode('/', $date);
		else
			return 0;
		if (count($a) != 3)
			return 0;
		for ($i = 0; $i < 3; $i++) {
			if (!ctype_digit($a[$i]))
				return 0;
		}
		if (checkdate((int)$a[1], (int)$a[2], (int)$a[0]))
			return date("Y-m-d", mktime(0, 0, 0, (int)$a[1], (int)$a[2], (int)$a[0]));
		return 0;
	}

	// checks for the usual wildcards *, ? plus mySQL ones
	function haswildcard($text) {
		return !(strpos($text, '*') === false && strpos($text, '?') === false && strpos($text, '%') === false && strpos($text, '_') === false);
	}

	// one name / e-mail / comment condition (with wildcards * and ?)
	function us_like($col, $word, $always_like = false) {
		if (!$always_like && !haswildcard($word))
			return "$col = " . tt_sqlq($word);
		$w = $always_like && !haswildcard($word) ? "%$word%" : str_replace(array('?', '*'), array('_', '%'), $word);
		return "$col LIKE " . tt_sqlq($w);
	}

	// error inside the results (keeps the form visible)
	function us_error($msg) {
		show_error_msg(T_("ERROR"), $msg, 0);
		end_frame();
		stdfoot();
		die;
	}

	///////////////////////////////////////////////////////////////////////////////
	// Every value that goes into $q (the pager link) is validated or url-encoded
	// first - before, rt=, dip=, ac= ... were printed raw into the links (XSS).
	$where = array();
	$q = array();
	$join_is = '';
	$distinct = '';

	if (count($_GET) > 0 && !isset($_GET['h'])) {
		// name (words starting with ~ are excluded)
		$n = trim((string)($_GET['n'] ?? ''));
		if ($n !== '') {
			$inc = array(); $exc = array();
			foreach (preg_split('/\s+/', $n) as $name) {
				if (substr($name, 0, 1) == '~') {
					if ($name != '~') $exc[] = us_like("u.username", substr($name, 1));
				} else
					$inc[] = us_like("u.username", $name);
			}
			if ($inc) $where[] = "(" . implode(" OR ", $inc) . ")";
			if ($exc) $where[] = "NOT (" . implode(" OR ", $exc) . ")";
			$q[] = "n=" . urlencode($n);
		}

		// email
		$em = trim((string)($_GET['em'] ?? ''));
		if ($em !== '') {
			$parts = array();
			foreach (preg_split('/\s+/', $em) as $email) {
				if (!haswildcard($email) && !validemail($email))   // was "!== 1": always an error
					us_error(tt_t("ACP_BAD_EMAIL", "Bad e-mail."));
				$parts[] = us_like("u.email", $email);
			}
			$where[] = "(" . implode(" OR ", $parts) . ")";
			$q[] = "em=" . urlencode($em);
		}

		// class (the c parameter is the real class + 2; 1 = any)
		$class = ((int)($_GET['c'] ?? 0)) - 2;
		if ($class >= 0 && isset($_GET['c']) && (int)$_GET['c'] > 1) {
			$where[] = "u.class=$class";
			$q[] = "c=" . ($class + 2);
		}

		// IP + mask
		$ip = trim((string)($_GET['ip'] ?? ''));
		if ($ip !== '') {
			if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4))
				us_error(tt_t("ACP_BAD_IP", "Bad IP address."));
			$mask = trim((string)($_GET['ma'] ?? ''));
			if ($mask == "" || $mask == "255.255.255.255") {
				$where[] = "u.ip = " . tt_sqlq($ip);
			} else {
				if (substr($mask, 0, 1) == "/") {
					$nbits = substr($mask, 1);
					if (!ctype_digit($nbits) || $nbits < 0 || $nbits > 32)
						us_error(tt_t("ACP_BAD_MASK", "Bad subnet mask."));
					$mask = long2ip((int)(pow(2, 32) - pow(2, 32 - (int)$nbits)));
				} elseif (!filter_var($mask, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
					us_error(tt_t("ACP_BAD_MASK", "Bad subnet mask."));
				}
				$where[] = "INET_ATON(u.ip) & INET_ATON('$mask') = INET_ATON('$ip') & INET_ATON('$mask')";
				$q[] = "ma=" . urlencode($mask);
			}
			$q[] = "ip=" . urlencode($ip);
		}

		// numbers with a compare type (ratio, uploaded, downloaded)
		$cmp = function ($expr, $valKey, $typeKey, $val2Key, $unit, $errBad, $errTwo, $errSecond) use (&$where, &$q) {
			$v = trim((string)($_GET[$valKey] ?? ''));
			if ($v === '') return;
			if (!is_numeric($v) || $v < 0) us_error($errBad);
			$v = (float)$v;
			$type = (int)($_GET[$typeKey] ?? 0);
			if ($type < 0 || $type > 3) $type = 0;
			$q[] = "$typeKey=$type";
			if ($type == 3) {
				$v2 = trim((string)($_GET[$val2Key] ?? ''));
				if ($v2 === '') us_error($errTwo);
				if (!is_numeric($v2) || $v2 < $v) us_error($errSecond);
				$v2 = (float)$v2;
				$where[] = "$expr BETWEEN " . ($v * $unit) . " AND " . ($v2 * $unit);
				$q[] = "$val2Key=" . urlencode((string)$v2);
			} elseif ($type == 2) {
				$where[] = "$expr < " . ($v * $unit);
			} elseif ($type == 1) {
				$where[] = "$expr > " . ($v * $unit);
			} else {
				$where[] = "$expr BETWEEN " . (($v - 0.004) * $unit) . " AND " . (($v + 0.004) * $unit);
			}
			$q[] = "$valKey=" . urlencode((string)$v);
		};

		// ratio ("---" = no traffic, "inf" = only upload)
		$ratio = trim((string)($_GET['r'] ?? ''));
		if ($ratio === '---') {
			$where[] = "u.uploaded = 0 AND u.downloaded = 0";
			$q[] = "r=" . urlencode($ratio);
		} elseif (strtolower(substr($ratio, 0, 3)) == 'inf') {
			$where[] = "u.uploaded > 0 AND u.downloaded = 0";
			$q[] = "r=inf";
		} elseif ($ratio !== '') {
			$cmp("(u.uploaded/u.downloaded)", 'r', 'rt', 'r2', 1, tt_t("ACP_BAD_RATIO", "Bad ratio."), tt_t("ACP_TWO_RATIOS", "Two ratios needed for this type of search."), tt_t("ACP_BAD_RATIO2", "Bad second ratio."));
		}

		// comment (mod comment)
		$co = trim((string)($_GET['co'] ?? ''));
		if ($co !== '') {
			$inc = array(); $exc = array();
			foreach (preg_split('/\s+/', $co) as $comment) {
				if (substr($comment, 0, 1) == '~') {
					if ($comment != '~') $exc[] = us_like("u.modcomment", substr($comment, 1), true);
				} else
					$inc[] = us_like("u.modcomment", $comment, true);
			}
			if ($inc) $where[] = "(" . implode(" OR ", $inc) . ")";
			if ($exc) $where[] = "NOT (" . implode(" OR ", $exc) . ")";
			$q[] = "co=" . urlencode($co);
		}

		$unit = 1073741824; // 1GB
		$cmp("u.uploaded", 'ul', 'ult', 'ul2', $unit, tt_t("ACP_BAD_UPLOADED", "Bad uploaded amount."), tt_t("ACP_TWO_UPLOADED", "Two uploaded amounts needed for this type of search."), tt_t("ACP_BAD_UPLOADED2", "Bad second uploaded amount."));
		$cmp("u.downloaded", 'dl', 'dlt', 'dl2', $unit, tt_t("ACP_BAD_DOWNLOADED", "Bad downloaded amount."), tt_t("ACP_TWO_DOWNLOADED", "Two downloaded amounts needed for this type of search."), tt_t("ACP_BAD_DOWNLOADED2", "Bad second downloaded amount."));

		// dates (registered / last visit)
		$datecmp = function ($col, $dKey, $tKey, $d2Key) use (&$where, &$q) {
			$d = trim((string)($_GET[$dKey] ?? ''));
			if ($d === '') return;
			$d = mkdate($d);
			if (!$d) us_error(tt_t("ACP_BAD_DATE", "Invalid date."));
			$type = (int)($_GET[$tKey] ?? 0);
			if ($type < 0 || $type > 3) $type = 0;
			$q[] = "$dKey=$d";
			$q[] = "$tKey=$type";
			if ($type == 0) {
				$where[] = "(UNIX_TIMESTAMP($col) - UNIX_TIMESTAMP('$d')) BETWEEN 0 AND 86400";
			} elseif ($type == 3) {
				$d2 = mkdate(trim((string)($_GET[$d2Key] ?? '')));
				if (!$d2) us_error(tt_t("ACP_TWO_DATES", "Two dates needed for this type of search."));
				$where[] = "$col BETWEEN '$d' AND '$d2'";
				$q[] = "$d2Key=$d2";
			} elseif ($type == 1) {
				$where[] = "$col < '$d'";
			} else {
				$where[] = "$col > '$d'";
			}
		};
		$datecmp("u.added", 'd', 'dt', 'd2');
		$datecmp("u.last_access", 'ls', 'lst', 'ls2');

		// status / enabled / donor / warned (0 = any, 1 = yes, 2 = no)
		$st = (int)($_GET['st'] ?? 0);
		if ($st == 1) { $where[] = "u.status = 'confirmed'"; $q[] = "st=1"; }
		elseif ($st == 2) { $where[] = "u.status = 'pending' AND u.invited_by = '0'"; $q[] = "st=2"; }

		$as = (int)($_GET['as'] ?? 0);
		if ($as == 1) { $where[] = "u.enabled = 'yes'"; $q[] = "as=1"; }
		elseif ($as == 2) { $where[] = "u.enabled = 'no'"; $q[] = "as=2"; }

		$donor = (int)($_GET['do'] ?? 0);
		if ($donor == 1) { $where[] = "u.donated > '1'"; $q[] = "do=1"; }
		elseif ($donor == 2) { $where[] = "u.donated < '1'"; $q[] = "do=2"; }

		$w = (int)($_GET['w'] ?? 0);
		if ($w == 1) { $where[] = "u.warned = 'yes'"; $q[] = "w=1"; }
		elseif ($w == 2) { $where[] = "u.warned = 'no'"; $q[] = "w=2"; }

		// disabled IP / active
		if ((int)($_GET['dip'] ?? 0) == 1) {
			$distinct = "DISTINCT ";
			$join_is .= " LEFT JOIN users AS u2 ON u.ip = u2.ip";
			$where[] = "u2.enabled = 'no'";
			$q[] = "dip=1";
		}
		if ((int)($_GET['ac'] ?? 0) == 1) {
			$distinct = "DISTINCT ";
			$join_is .= " INNER JOIN peers AS p ON u.id = p.userid";
			$q[] = "ac=1";
		}

		# To avoid confusion we skip invite_* (invited users which have not confirmed yet, see action=pendinginvite)
		$where[] = "u.username NOT LIKE '%invite\\_%'";

		$from_is = "users AS u" . $join_is;
		$where_sql = " WHERE " . implode(" AND ", $where);

		$arr = admin_fetch_row(SQL_Query_exec("SELECT COUNT(" . $distinct . "u.id) FROM " . $from_is . $where_sql));
		$count = (int)($arr[0] ?? 0);

		$qs = $q ? implode("&amp;", $q) . "&amp;" : "";

		$perpage = 25;
		list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "admincp.php?action=usersearch&amp;$qs");
		$res = SQL_Query_exec("SELECT " . $distinct . "u.id, u.username, u.email, u.status, u.added, u.last_access, u.ip, u.class, u.uploaded, u.downloaded, u.donated, u.modcomment, u.enabled, u.warned, u.invited_by FROM " . $from_is . $where_sql . " $limit");

		if (admin_num_rows($res) == 0) {
			echo acp_note("<b>" . T_("NO_MEMBER_FOUND") . "</b>");
		} else {
			if ($count > $perpage) { echo $pagertop; }
			// ONE form around the whole table (before, every row opened its own unclosed form)
			if ($us_can_act)
				echo "<form action='admincp.php?action=usersearch&amp;do=warndisable' method='post'><input type='hidden' name='referer' value='" . tt_h($_SERVER["REQUEST_URI"] ?? '') . "' />";
			echo "<table class='table_table' width='99%' align='center' border='0' cellpadding='4'>\n";
				echo "<tr>\n";
					echo "<td class='table_head'>".T_("NAME")."</td>\n";
					echo "<td class='table_head'>".T_("IP")."</td>\n";
					echo "<td class='table_head'>".T_("EMAIL")."</td>\n";
					echo "<td class='table_head' align='center'>".T_("REGISTERED")."</td>\n";
					echo "<td class='table_head' align='center'>".T_("LAST_VISIT")."</td>\n";
					echo "<td class='table_head' align='center'>".T_("RATIO")."</td>\n";
					echo "<td class='table_head' align='center'>".T_("UPLOADED")."</td>\n";
					echo "<td class='table_head' align='center'>".T_("DOWNLOADED")."</td>\n";
					echo "<td class='table_head' align='center' colspan='2'>".T_("STATUS")."</td>\n";
				echo "</tr>\n";

			while ($user = admin_fetch_assoc($res)) {
				$status = ($user["enabled"] == "yes" && $user["warned"] != "yes")
					? "<i class='fa-solid fa-circle-check admin-status-icon admin-yes' aria-hidden='true' title='".tt_h(T_("ENABLED"))."'></i>"
					: (($user["enabled"] == "no") ? "<i class='fa-solid fa-ban admin-status-icon admin-no' aria-hidden='true' title='".tt_h(T_("DISABLED"))."'></i>" : "")
					  . (($user["warned"] == "yes") ? "<i class='fa-solid fa-triangle-exclamation admin-status-icon admin-warn' aria-hidden='true' title='".tt_h(T_("WARNED"))."'></i>" : "");

				echo "<tr>\n";
					echo "<td class='table_col1'>".acp_user_link($user["id"], $user['username'])."</td>\n";
					echo "<td class='table_col2'>" . ($user['ip'] ? tt_h($user['ip']) : "---") . "</td>\n";
					echo "<td class='table_col1'>" . tt_h($user['email']) . "</td>\n";
					echo "<td class='table_col2' align='center'>".acp_date($user['added'], "d.M.Y")."</td>\n";
					echo "<td class='table_col1' align='center'>".acp_date($user['last_access'], "d.M.Y")."</td>\n";
					echo "<td class='table_col2' align='center'>" . acp_ratio($user['uploaded'], $user['downloaded']) . "</td>\n";
					echo "<td class='table_col1' align='center'><span class='acp-good'>" . mksize($user['uploaded']) . "</span></td>\n";
					echo "<td class='table_col2' align='center'><span class='acp-bad'>" . mksize($user['downloaded']) . "</span></td>\n";
					echo "<td class='table_col1' align='center'>$status</td>\n";
					if ($us_can_act)
						echo "<td class='table_col1' align='center'>" . ((int)$user["class"] < get_user_class() && (int)$user["id"] != (int)$CURUSER["id"] ? "<input type='checkbox' name='warndisable[]' value='" . (int)$user['id'] . "' />" : "") . "</td>\n";
					else
						echo "<td class='table_col1'></td>\n";
				echo "</tr>\n";
			}
			echo "</table>\n";

			if ($us_can_act) {
				echo "<div style='margin-top:5px; margin-bottom:10px' align='center'><table class='table_table' border='0' cellspacing='0' cellpadding='4'><tr>
					<td align='right'><input type='submit' name='disable' value='".tt_h(T_("DISABLE_SELECTED_ACCOUNTS"))."' /></td>
					<td align='center'><input type='submit' name='unwarn' value='".tt_h(tt_t("ACP_REMOVE_WARNING", "Remove warning"))."' /></td>
					<td align='left'><input type='submit' name='enable' value='".tt_h(T_("ENABLE_SELECTED_ACCOUNTS"))."' /></td></tr>
				</table></div></form>\n";
			}

			if ($count > $perpage) { echo $pagerbottom; }
		}
	}

	end_frame();
	stdfoot();
	die;
}
#======================================================================#
# End Advanced User Search
#======================================================================#

// Forum management
if ($action == "forum") {

	$post_do = (string)($_POST["do"] ?? '');
	$get_do  = (string)($_GET["do"] ?? '');
	$error_ac = "";
	$new_forum_name = $new_desc = $new_forum_sort = $new_forumcat_name = $new_forumcat_sort = '';

	if ($post_do == "add_this_forum") {
		$new_forum_name = trim((string)($_POST["new_forum_name"] ?? ''));
		$new_desc       = trim((string)($_POST["new_desc"] ?? ''));
		$new_forum_sort = (int)($_POST["new_forum_sort"] ?? 0);
		$new_forum_cat  = (int)($_POST["new_forum_cat"] ?? 0);
		$minclassread   = (int)($_POST["minclassread"] ?? 0);
		$minclasswrite  = (int)($_POST["minclasswrite"] ?? 0);
		$guest_read     = acp_yesno($_POST["guest_read"] ?? 'no');

		if ($new_forum_name === "") $error_ac .= "<li>".tt_t("ACP_FORUM_NAME_EMPTY", "Forum name was empty")."</li>\n";
		if ($new_desc === "") $error_ac .= "<li>".tt_t("ACP_FORUM_DESC_EMPTY", "Forum description was empty")."</li>\n";
		if (!$new_forum_cat) $error_ac .= "<li>".tt_t("ACP_FORUM_CAT_EMPTY", "Forum category was empty")."</li>\n";

		if ($error_ac == "") {
			if (admin_try_query("INSERT INTO forum_forums (`name`, `description`, `sort`, `category`, `minclassread`, `minclasswrite`, `guest_read`) VALUES (".tt_sqlq($new_forum_name).", ".tt_sqlq($new_desc).", $new_forum_sort, $new_forum_cat, $minclassread, $minclasswrite, '$guest_read')"))
				tt_redirect("admincp.php?action=forum", tt_t("FORUM_ADDED", "The new forum has been added."), "success");
			$error_ac .= "<li>".tt_t("ACP_DB_SAVE_FAILED", "Could not save to the database.")."</li>";
		}
	}

	if ($post_do == "add_this_forumcat") {
		$new_forumcat_name = trim((string)($_POST["new_forumcat_name"] ?? ''));
		$new_forumcat_sort = (int)($_POST["new_forumcat_sort"] ?? 0);

		if ($new_forumcat_name === "") $error_ac .= "<li>".tt_t("ACP_FORUMCAT_NAME_EMPTY", "Forum category name was empty")."</li>\n";

		if ($error_ac == "") {
			if (admin_try_query("INSERT INTO forumcats (`name`, `sort`) VALUES (".tt_sqlq($new_forumcat_name).", $new_forumcat_sort)"))
				tt_redirect("admincp.php?action=forum", tt_t("FORUM_CAT_ADDED", "The new forum category has been added."), "success");
			$error_ac .= "<li>".tt_t("ACP_DB_SAVE_FAILED", "Could not save to the database.")."</li>";
		}
	}

	if ($post_do == "save_edit") {
		$id = (int)($_POST["id"] ?? 0);
		SQL_Query_exec("UPDATE forum_forums SET sort = " . (int)($_POST["changed_sort"] ?? 0) . ", name = " . tt_sqlq(trim((string)($_POST["changed_forum"] ?? ''))) . ", description = " . tt_sqlq((string)($_POST["changed_forum_desc"] ?? '')) . ", category = " . (int)($_POST["changed_forum_cat"] ?? 0) . ", minclassread = " . (int)($_POST["minclassread"] ?? 0) . ", minclasswrite = " . (int)($_POST["minclasswrite"] ?? 0) . ", guest_read = '" . acp_yesno($_POST["guest_read"] ?? 'no') . "' WHERE id = $id");
		tt_redirect("admincp.php?action=forum", tt_t("UPDATE_COMPLETED", "Update completed."), "success");
	}

	if ($post_do == "save_editcat") {
		$id = (int)($_POST["id"] ?? 0);
		SQL_Query_exec("UPDATE forumcats SET sort = " . (int)($_POST["changed_sortcat"] ?? 0) . ", name = " . tt_sqlq(trim((string)($_POST["changed_forumcat"] ?? ''))) . " WHERE id = $id");
		tt_redirect("admincp.php?action=forum", tt_t("UPDATE_COMPLETED", "Update completed."), "success");
	}

	/** Deletes topics, posts and read marks of the given forums. */
	function acp_forum_delete_content($forumIds)
	{
		$forumIds = acp_int_list($forumIds);
		if (!$forumIds) return;
		$res = SQL_Query_exec("SELECT id FROM forum_topics WHERE forumid IN (" . implode(",", $forumIds) . ")");
		$topics = array();
		while ($t = admin_fetch_row($res)) $topics[] = (int)$t[0];
		foreach (array_chunk($topics, 500) as $chunk) {
			$list = implode(",", $chunk);
			SQL_Query_exec("DELETE FROM forum_posts WHERE topicid IN ($list)");
			SQL_Query_exec("DELETE FROM forum_readposts WHERE topicid IN ($list)");
		}
		SQL_Query_exec("DELETE FROM forum_topics WHERE forumid IN (" . implode(",", $forumIds) . ")");
	}

	if ($post_do == "delete_forum" && is_valid_id((string)($_POST["id"] ?? ''))) {
		$id = (int)$_POST["id"];
		// before: "DELETE FROM forum_posts WHERE topicid = <forum id>" deleted the posts of a WRONG topic
		acp_forum_delete_content(array($id));
		SQL_Query_exec("DELETE FROM forum_forums WHERE id = $id");
		write_log("Forum ID $id was deleted by " . tt_h($CURUSER["username"]));
		tt_redirect("admincp.php?action=forum", tt_t("FORUM_DELETED", "The forum has been deleted."), "success");
	}

	if ($post_do == "delete_forumcat" && is_valid_id((string)($_POST["id"] ?? '')))
	{
		$id = (int)$_POST["id"];
		$forums = array();
		$res = SQL_Query_exec("SELECT id FROM forum_forums WHERE category = $id");
		while ($row = admin_fetch_row($res)) $forums[] = (int)$row[0];
		acp_forum_delete_content($forums);
		if ($forums)
			SQL_Query_exec("DELETE FROM forum_forums WHERE id IN (" . implode(",", $forums) . ")");
		SQL_Query_exec("DELETE FROM forumcats WHERE id = $id");
		write_log("Forum category ID $id was deleted by " . tt_h($CURUSER["username"]));
		tt_redirect("admincp.php?action=forum", tt_t("FORUM_CAT_DELETED", "The forum category has been deleted."), "success");
	}

	admin_stdhead(T_("FORUM_MANAGER"));

	$groups = array();
	$groupsres = SQL_Query_exec("SELECT group_id, level FROM groups ORDER BY group_id ASC");
	while ($groupsrow = admin_fetch_row($groupsres))
		$groups[(int)$groupsrow[0]] = $groupsrow[1];

	$cats = array();
	$query = SQL_Query_exec("SELECT * FROM forumcats ORDER BY sort, name");
	while ($row = admin_fetch_assoc($query))
		$cats[(int)$row['id']] = $row;

	$group_select = function ($name, $current) use ($groups) {
		$o = "<select name='$name'>";
		foreach ($groups as $gid => $level)
			$o .= "<option value='$gid'" . ((int)$current == $gid ? " selected='selected'" : "") . ">" . tt_h($level) . "</option>";
		return $o . "</select>";
	};
	$cat_select = function ($name, $current) use ($cats) {
		$o = "<select name='$name'>";
		foreach ($cats as $cid => $c)
			$o .= "<option value='$cid'" . ((int)$current == $cid ? " selected='selected'" : "") . ">" . tt_h($c['name']) . "</option>";
		return $o . "</select>";
	};

	if ($get_do == "edit_forum") {
		$id = (int)($_GET["id"] ?? 0);
		$r = admin_fetch_assoc(SQL_Query_exec("SELECT * FROM forum_forums WHERE id = $id"));
		if (!$r)
			tt_redirect("admincp.php?action=forum", tt_t("INVALID_FORUM", "Invalid forum."), "error");

		begin_frame(tt_t("ACP_FORUM_EDIT", "Edit forum"));
		echo "<form action='admincp.php?action=forum' method='post'>
		<input type='hidden' name='do' value='save_edit' />
		<input type='hidden' name='id' value='$id' />
		<table class='f-border a-form' align='center' width='80%' cellspacing='2' cellpadding='5'>
		<tr class='f-form'><td>".tt_t("ACP_FORUM_NEW_NAME", "New name for the forum").":</td><td align='right'><input type='text' name='changed_forum' class='option' size='35' value='".tt_h($r["name"])."' /></td></tr>
		<tr class='f-form'><td>".tt_t("ACP_NEW_SORT", "New sort order").":</td><td align='right'>".acp_num_input('changed_sort', (int)$r["sort"], 0, 9999)."</td></tr>
		<tr class='f-form'><td>".T_("DESCRIPTION").":</td><td align='right'><textarea cols='50' rows='5' name='changed_forum_desc'>".tt_h($r["description"])."</textarea></td></tr>
		<tr class='f-form'><td>".tt_t("ACP_NEW_CATEGORY", "New category").":</td><td align='right'>".$cat_select('changed_forum_cat', $r["category"])."</td></tr>
		<tr class='f-form'><td>".tt_t("ACP_MIN_CLASS_READ", "Minimum class needed to read").":</td><td align='right'>".$group_select('minclassread', $r["minclassread"])."</td></tr>
		<tr class='f-form'><td>".tt_t("ACP_MIN_CLASS_POST", "Minimum class needed to post").":</td><td align='right'>".$group_select('minclasswrite', $r["minclasswrite"])."</td></tr>
		<tr class='f-form'><td>".tt_t("ACP_GUEST_READ", "Allow guests to read").":</td><td align='right'><label><input type='radio' name='guest_read' value='yes'".($r["guest_read"] == "yes" ? " checked='checked'" : "")." />&nbsp; ".T_("YES")."</label> &nbsp; <label><input type='radio' name='guest_read' value='no'".($r["guest_read"] != "yes" ? " checked='checked'" : "")." />&nbsp; ".T_("NO")."</label></td></tr>
		<tr class='f-form'><td><input type='submit' class='button' value='".tt_h(tt_t("ACP_CHANGE", "Change"))."' /></td></tr>
		</table>
		</form>";
		end_frame();
		stdfoot();
		die;
	}

	if ($get_do == "del_forum" || $get_do == "del_forumcat") {
		$id = (int)($_GET["id"] ?? 0);
		$isCat = ($get_do == "del_forumcat");
		$v = admin_fetch_assoc(SQL_Query_exec("SELECT * FROM " . ($isCat ? "forumcats" : "forum_forums") . " WHERE id = $id"));
		if (!$v)
			tt_redirect("admincp.php?action=forum", $isCat ? tt_t("INVALID_FORUM_CAT", "Invalid forum category.") : tt_t("INVALID_FORUM", "Invalid forum."), "error");

		begin_frame(T_("CONFIRM"));
		echo "<form class='a-form' action='admincp.php?action=forum' method='post'>
		<input type='hidden' name='do' value='" . ($isCat ? "delete_forumcat" : "delete_forum") . "' />
		<input type='hidden' name='id' value='$id' />
		" . sprintf($isCat ? tt_t("ACP_FORUMCAT_REALLY_DELETE", "Really delete the forum category <b>%s</b> (ID %s)? This deletes everything in it.") : tt_t("ACP_FORUM_REALLY_DELETE", "Really delete the forum <b>%s</b> (ID %s)? This deletes everything in it."), tt_h($v["name"]), (int)$v["id"]) . "
		<input type='submit' name='delcat' class='button' value='".tt_h(T_("DELETE"))."' />
		</form>";
		end_frame();
		stdfoot();
		die;
	}

	if ($get_do == "edit_forumcat") {
		$id = (int)($_GET["id"] ?? 0);
		$r = admin_fetch_assoc(SQL_Query_exec("SELECT * FROM forumcats WHERE id = $id"));
		if (!$r)
			tt_redirect("admincp.php?action=forum", tt_t("INVALID_FORUM_CAT", "Invalid forum category."), "error");

		begin_frame(tt_t("ACP_FORUMCAT_EDIT", "Edit category"));
		echo "<form action='admincp.php?action=forum' method='post'>
		<input type='hidden' name='do' value='save_editcat' />
		<input type='hidden' name='id' value='$id' />
		<table class='f-border a-form' align='center' width='80%' cellspacing='2' cellpadding='5'>
		<tr class='p-title'><td class='f-border'>".tt_t("ACP_FORUMCAT_NEW_NAME", "New name for the category").":</td></tr>
		<tr><td align='center' class='f-form'><input type='text' name='changed_forumcat' class='option' size='35' value='".tt_h($r["name"])."' /></td></tr>
		<tr><td align='center' class='f-form'>".tt_t("ACP_NEW_SORT", "New sort order").":</td></tr>
		<tr><td align='center' class='f-form'>".acp_num_input('changed_sortcat', (int)$r["sort"], 0, 9999)."</td></tr>
		<tr><td align='center' class='f-form'><input type='submit' class='button' value='".tt_h(tt_t("ACP_CHANGE", "Change"))."' /></td></tr>
		</table>
		</form>";
		end_frame();
		stdfoot();
		die;
	}

	begin_frame(T_("FORUM_MANAGER"));

	echo "
	<form action='admincp.php' method='post'>
	<input type='hidden' name='action' value='forum' />
	<input type='hidden' name='do' value='add_this_forum' />
	<table class='f-border a-form' align='center' width='80%' cellspacing='2' cellpadding='5'>
	<tr class='f-form'><td>".tt_t("ACP_FORUM_NEW", "Name of the new forum").":</td><td align='right'><input type='text' name='new_forum_name' size='90' maxlength='30' value='".tt_h($new_forum_name)."' /></td></tr>
	<tr class='f-form'><td>".tt_t("ACP_FORUM_SORT", "Forum sort order").":</td><td align='right'>".acp_num_input('new_forum_sort', $new_forum_sort, 0, 9999)."</td></tr>
	<tr class='f-form'><td>".tt_t("ACP_FORUM_NEW_DESC", "Description of the new forum").":</td><td align='right'><textarea cols='50' rows='5' name='new_desc'>".tt_h($new_desc)."</textarea></td></tr>
	<tr class='f-form'><td>".tt_t("ACP_FORUM_CATEGORY", "Forum category").":</td><td align='right'>".$cat_select('new_forum_cat', 0)."</td></tr>
	<tr class='f-form'><td>".tt_t("ACP_MIN_CLASS_READ", "Minimum class needed to read").":</td><td align='right'>".$group_select('minclassread', 0)."</td></tr>
	<tr class='f-form'><td>".tt_t("ACP_MIN_CLASS_POST", "Minimum class needed to post").":</td><td align='right'>".$group_select('minclasswrite', 0)."</td></tr>
	<tr class='f-form'><td>".tt_t("ACP_GUEST_READ", "Allow guests to read").":</td><td align='right'><label><input type='radio' name='guest_read' value='yes' checked='checked' />&nbsp; ".T_("YES")."</label> &nbsp; <label><input type='radio' name='guest_read' value='no' />&nbsp; ".T_("NO")."</label></td></tr>
	<tr class='f-form'><td colspan='2' align='center'>
		<input type='submit' class='btnSubmit2' value='".tt_h(tt_t("ACP_FORUM_ADD", "Add new forum"))."' />
		<input type='reset' class='button' value='".tt_h(T_("RESET"))."' />
	</td></tr>";

	if ($error_ac != "") echo "<tr class='f-form'><td colspan='2' align='center' style='border:2px red solid'><b>".tt_t("ACP_FORUM_ADD_FAILED", "Could not add:")."</b><br /><ul>$error_ac</ul></td></tr>\n";

	echo "</table>
	</form>

	<div style='margin-top:15px; margin-bottom:5px' align='center'><b>".tt_t("ACP_CURRENT_FORUMS", "Current forums")."</b></div>
	<table class='f-border' align='center' width='80%' cellspacing='0' cellpadding='4'>
	<tr><th class='f-border p-title' width='60'><b>ID</b></th><th class='f-border p-title' width='120'>".T_("NAME")."</th><th class='f-border p-title' width='250'>".T_("DESCRIPTION")."</th><th class='f-border p-title' width='45'>".T_("_SORT_")."</th><th class='f-border p-title' width='45'>".tt_t("ACP_CATEGORY", "Category")."</th><th class='f-border p-title' width='18'>".T_("EDIT")."</th><th class='f-border p-title' width='18'>".T_("_DEL_")."</th></tr>\n";

	$query = SQL_Query_exec("SELECT * FROM forum_forums ORDER BY sort, name");
	if (admin_num_rows($query) == 0) {
		echo "<tr class='alt1'><td class='f-border' colspan='7' align='center'>".tt_t("ACP_NO_FORUMS", "No forums found")."</td></tr>\n";
	} else {
		while ($row = admin_fetch_assoc($query)) {
			$fid = (int)$row["id"];
			$category = isset($cats[(int)$row['category']]) ? $cats[(int)$row['category']]['name'] : '---';
			echo "<tr class='alt1'><td class='f-border' width='60'><b>ID($fid)</b></td><td class='f-border' width='120'> ".tt_h($row["name"])."</td><td class='f-border' width='250'>".tt_h($row["description"])."</td><td class='f-border' width='45'>".(int)$row["sort"]."</td><td class='f-border' width='45'>".tt_h($category)."</td>\n";
			echo "<td class='f-border' width='18'><a href='admincp.php?action=forum&amp;do=edit_forum&amp;id=$fid'>[".T_("EDIT")."]</a></td>\n";
			echo "<td class='f-border' width='18'><a href='admincp.php?action=forum&amp;do=del_forum&amp;id=$fid'><i class='fa-solid fa-trash admin-action-icon' aria-hidden='true' title='".tt_h(T_("DELETE"))."'></i></a></td></tr>\n";
		}
	}
	echo "</table>
	<br />
	<div style='margin-top:15px; margin-bottom:5px' align='center'><b>".tt_t("ACP_CURRENT_FORUMCATS", "Current forum categories")."</b></div>
	<table class='f-border' align='center' width='80%' cellspacing='0' cellpadding='4'>
	<tr><th class='f-border p-title' width='60'><b>ID</b></th><th class='f-border p-title' width='120'>".T_("NAME")."</th><th class='f-border p-title' width='18'>".T_("_SORT_")."</th><th class='f-border p-title' width='18'>".T_("EDIT")."</th><th class='f-border p-title' width='18'>".T_("_DEL_")."</th></tr>\n";

	if (!$cats) {
		echo "<tr class='alt1'><td class='f-border' colspan='5' align='center'>".tt_t("ACP_NO_FORUMCATS", "No categories found")."</td></tr>\n";
	} else {
		foreach ($cats as $cid => $row) {
			echo "<tr class='alt1'><td class='f-border' width='60'><b>ID($cid)</b></td><td class='f-border' width='120'> ".tt_h($row["name"])."</td><td class='f-border' width='18'>".(int)$row["sort"]."</td>\n";
			echo "<td class='f-border' width='18'><a href='admincp.php?action=forum&amp;do=edit_forumcat&amp;id=$cid'>[".T_("EDIT")."]</a></td>\n";
			echo "<td class='f-border' width='18'><a href='admincp.php?action=forum&amp;do=del_forumcat&amp;id=$cid'><i class='fa-solid fa-trash admin-action-icon' aria-hidden='true' title='".tt_h(T_("DELETE"))."'></i></a></td></tr>\n";
		}
	}
	echo "</table>\n";

	echo "<br />
	<form action='admincp.php?action=forum' method='post'>
	<input type='hidden' name='do' value='add_this_forumcat' />
	<table class='f-border a-form' align='center' width='80%' cellspacing='2' cellpadding='5'>
	<tr class='f-form'><td>".tt_t("ACP_FORUMCAT_NEW", "Name of the new category").":</td><td align='right' class='f-form'><input type='text' name='new_forumcat_name' size='60' maxlength='30' value='".tt_h($new_forumcat_name)."' /></td></tr>
	<tr class='f-form'><td>".tt_t("ACP_FORUMCAT_SORT", "Category sort order").":</td><td align='right' class='f-form'>".acp_num_input('new_forumcat_sort', $new_forumcat_sort, 0, 9999)."</td></tr>
	<tr class='f-form'><td class='f-form' colspan='2' align='center'>
		<input type='submit' class='btnSubmit2' value='".tt_h(tt_t("ACP_FORUMCAT_ADD", "Add new category"))."' />
		<input type='reset' class='button' value='".tt_h(T_("RESET"))."' />
	</td></tr>
	</table>
	</form><br />";
	end_frame();
	stdfoot();
	die;
} // End Forum management

#======================================================================#
# Add new Users
#======================================================================#
if ($action == "adduser")
{
	if ($_SERVER["REQUEST_METHOD"] == "POST")
	{
		$back = " &nbsp; [<a href='admincp.php?action=adduser'>" . T_("GO_BACK") . "</a>]";
		$username = trim((string)($_POST["username"] ?? ''));
		$password = (string)($_POST["password"] ?? '');
		$email    = trim((string)($_POST["email"] ?? ''));

		if ($username === "" || $password === "" || $email === "")
			show_error_msg(T_("ERROR"), T_("MISSING_FORM_DATA") . $back, 1);
		if ($password !== (string)($_POST["password2"] ?? ''))
			show_error_msg(T_("ERROR"), tt_t("ACP_PASSWORDS_MISMATCH", "Passwords mismatch!") . $back, 1);
		// user names are shown everywhere on the site -> no HTML / special characters
		if (!preg_match('/^[\p{L}\p{N}_.\-]{3,40}$/u', $username))
			show_error_msg(T_("ERROR"), tt_t("ACP_BAD_USERNAME", "The user name may only contain letters, digits, _ . - (3 to 40 characters).") . $back, 1);
		if (!validemail($email))
			show_error_msg(T_("ERROR"), T_("EMAIL_ADDRESS_NOT_VALID") . $back, 1);
		$minlen = (int)tt_cfg('ADMIN_PASSWORD_MIN_LENGTH', 6);
		if (strlen($password) < $minlen)
			show_error_msg(T_("ERROR"), sprintf(tt_t("MODT_PASSWORD_SHORT", "The new password must have at least %s characters."), $minlen) . $back, 1);

		if (admin_row_count("users", "WHERE username = " . tt_sqlq($username)) != 0)
			show_error_msg(T_("ERROR"), tt_t("ACP_USERNAME_TAKEN", "Unable to create the account, this user name is already taken!") . $back, 1);
		if (admin_row_count("users", "WHERE email = " . tt_sqlq($email)) != 0)
			show_error_msg(T_("ERROR"), tt_t("ACP_EMAIL_TAKEN", "Unable to create the account, this e-mail is already in use!") . $back, 1);

		SQL_Query_exec("INSERT INTO users (added, last_access, secret, username, password, status, email) VALUES(" . tt_sqlq(get_date_time()) . ", " . tt_sqlq(get_date_time()) . ", " . tt_sqlq(mksecret()) . ", " . tt_sqlq($username) . ", " . tt_sqlq(passhash($password)) . ", 'confirmed', " . tt_sqlq($email) . ")");
		$newid = (int)mysqli_insert_id($GLOBALS["DBconnector"]);
		write_log("Account <b>" . tt_h($username) . "</b> (ID: $newid) was created by <b>" . tt_h($CURUSER["username"]) . "</b>");

		// relative address (the old "/account-details.php" broke sites in a sub folder)
		header("Location: account-details.php?id=$newid");
		die;
	}

	admin_stdhead(T_("ADD_NEW_USER"));
	begin_frame(T_("ADD_NEW_USER"));
	?>

	<div style="margin-top:20px; margin-bottom:20px" align="center">
		<form method="post" action="admincp.php?action=adduser" autocomplete="off">
			<table class="table_table" border="1" cellspacing="3" cellpadding="5">
				<tr><td class="table_head" colspan="2" align="center"><b><?php echo tt_t("ACP_CREATE_MEMBER", "Create a new member"); ?></b></td></tr>
				<tr><td class="table_col1" align="right"><?php echo T_("USERNAME"); ?>: </td><td class="table_col2"><input type="text" name="username" size="50" /></td></tr>
				<tr><td class="table_col1" align="right"><?php echo tt_t("ACP_PASSWORD", "Password"); ?>: </td><td class="table_col2"><input type="password" name="password" size="50" autocomplete="new-password" /></td></tr>
				<tr><td class="table_col1" align="right"><?php echo tt_t("ACP_PASSWORD_AGAIN", "Password again"); ?>: </td><td class="table_col2"><input type="password" name="password2" size="50" autocomplete="new-password" /></td></tr>
				<tr><td class="table_col1" align="right"><?php echo T_("EMAIL"); ?>: </td><td class="table_col2"><input type="text" name="email" size="50" /></td></tr>
				<tr><td class="table_head" colspan="2" align="center"><input type="submit" value="<?php echo tt_h(T_("SUBMIT")); ?>" class="btnSubmit" /></td></tr>
			</table>
		</form>
	</div>

	<?php
	end_frame();
	stdfoot();
	die;
}
#======================================================================#
# END Add new Users
#======================================================================#


#======================================================================#
#  Duplicate IP's
#======================================================================#
if ($action == "duplicateips")
{
	// accounts listed in config.php $site_config['exclude_user_id'] (e.g. people sharing one computer) are skipped
	$excl = acp_int_list((array)tt_cfg('exclude_user_id', array()));
	$exsql = $excl ? "AND id NOT IN (" . implode(",", $excl) . ")" : "";

	$res = SQL_Query_exec("SELECT ip FROM users WHERE ip != '' $exsql GROUP BY ip HAVING count(*) > 1");
	$num = admin_num_rows($res);

	list($pagertop, $pagerbottom, $limit) = pager(25, $num, 'admincp.php?action=duplicateips&amp;');

	$res = SQL_Query_exec("SELECT MIN(id) AS id, ip, COUNT(*) as count FROM users WHERE ip != '' $exsql GROUP BY ip HAVING count(*) > 1 ORDER BY count DESC, ip $limit");

	admin_stdhead(T_("DUPLICATEIP"));
	begin_frame(T_("DUPLICATEIP"));
	?>

	<br />
	<center><?php echo T_("DUPLICATEIPINFO"); ?></center>
	<br />

	<?php if ($num > 0): ?>
	<?php if ($num > 25) echo $pagertop; ?>
	<br />
	<table border="0" cellpadding="4" cellspacing="0" width="100%" align="center" class="table_table">
	<tr>
		<th class="table_head"><?php echo T_("USERNAME"); ?></th>
		<th class="table_head"><?php echo T_("USERCLASS"); ?></th>
		<th class="table_head"><?php echo T_("EMAIL"); ?></th>
		<th class="table_head"><?php echo T_("IP"); ?></th>
		<th class="table_head"><?php echo T_("ADDED"); ?></th>
		<th class="table_head"><?php echo T_("COUNT"); ?></th>
	</tr>
	<?php while ($dup = admin_fetch_assoc($res)):
		$row = admin_fetch_assoc(SQL_Query_exec("SELECT id, username, class, email, added FROM users WHERE id = " . (int)$dup["id"]));
		if (!$row) continue;
	?>
	<tr>
		<td class="table_col1" align="center"><?php echo acp_user_link($row["id"], $row["username"]); ?></td>
		<td class="table_col2" align="center"><?php echo tt_h(get_user_class_name($row["class"])); ?></td>
		<td class="table_col1" align="center"><?php echo tt_h($row["email"]); ?></td>
		<td class="table_col2" align="center"><?php echo tt_h($dup["ip"]); ?></td>
		<td class="table_col1" align="center"><?php echo tt_h(utc_to_tz($row["added"])); ?></td>
		<td class="table_col2" align="center"><a href="admincp.php?action=usersearch&amp;ip=<?php echo urlencode($dup['ip']); ?>"><?php echo T_("SEE"); ?>: <b><?php echo number_format($dup['count']); ?></b></a></td>
	</tr>
	<?php endwhile; ?>
	</table>
	<?php else: ?>
	<center><b><?php echo T_("NOTHING_FOUND"); ?></b></center>
	<?php
	endif;

	if ($num > 25) echo $pagerbottom;

	end_frame();
	stdfoot();
	die;
}
#======================================================================#
#  End Duplicate IP's
#======================================================================#


#======================================================================#
# Clear shoutboxes (staff / main / old classic shoutbox)
#======================================================================#
$ACP_SHOUTBOXES = array(
	'clearstaffshoutbox' => array('ajshoutbox', tt_t("ACP_SB_STAFF", "Staff shoutbox")),
	'clearmainshoutbox'  => array('ajchat',     tt_t("ACP_SB_MAIN", "Main shoutbox")),
	'clearshoutbox'      => array('shoutbox',   tt_t("ACP_SB_CLASSIC", "VIPs & Uploaders shoutbox")),
);
if (isset($ACP_SHOUTBOXES[$action])) {
	list($sb_table, $sb_name) = $ACP_SHOUTBOXES[$action];

	if (($_GET['yes'] ?? '') == "yes") {
		tt_csrf_require();
		if (admin_table_exists($sb_table) && admin_try_query("TRUNCATE TABLE `$sb_table`")) {
			write_log("The <b>" . tt_h($sb_name) . "</b> has been <b>cleared</b> by <b>" . tt_h($CURUSER["username"]) . "</b>");
			tt_redirect("admincp.php", sprintf(tt_t("ACP_SB_CLEARED", "%s has been cleared."), tt_h($sb_name)), "success");
		}
		tt_redirect("admincp.php", tt_t("ACP_DB_SAVE_FAILED", "Could not save to the database."), "error");
	}

	admin_stdhead(tt_t("ACP_SB_CLEAR", "Clear shoutbox") . " - " . $sb_name);
	begin_frame(tt_t("ACP_SB_CLEAR", "Clear shoutbox") . " - " . tt_h($sb_name));
	echo acp_note("<b class='acp-bad'>" . sprintf(tt_t("ACP_SB_CONFIRM", "Are you sure you want to clear the %s? All messages will be deleted!"), "<b>" . tt_h($sb_name) . "</b>") . "</b>");
	echo acp_note("<a href='admincp.php?action=" . tt_h($action) . "&amp;yes=yes" . tt_csrf_qs() . "' class='acp-btn acp-btn-primary'><b>" . T_("YES") . "</b></a> &nbsp; <a href='admincp.php' class='acp-btn'><b>" . T_("NO") . "</b></a>");
	end_frame();
	stdfoot();
	die;
}
#======================================================================#
# End Clear Shoutbox
#======================================================================#


#======================================================================#
# Mass Mail (29.11.2026)
#  - sends in small parts from the browser (no time limit / Cloudflare 100 s
#    problem), with a progress bar, sent / failed counts and the reasons
#  - one SMTP connection per part (begin_batch), short pause between parts
#  - "Send a test to me" + check of the mail setup (SPF, DKIM, DMARC, MX,
#    reverse DNS) - the reasons why Gmail refuses mails
#  - dark carbon HTML mail: label, date and site logo (MAIL_LOGO or
#    images/tt-logo.png, else the site name), title, text, button, footer;
#    links and pictures with the full address,
#    plain text part, {username} in subject and text
#  config.php (optional): MASSMAIL_BATCH (mails per part, default 20),
#  MASSMAIL_PAUSE (seconds between parts, default 2), MAIL_LOGO (address or
#  path of the logo in the mail)
#======================================================================#
if ($action == "massmail")
{
	$mmDir = ROOT_DIR . '/cache';

	/** Address of the logo for the mail: MAIL_LOGO in config.php, else images/tt-logo.png when it exists, else none. */
	function acp_mm_logo() {
		global $site_config;
		$url = rtrim((string)($site_config["SITEURL"] ?? ''), '/');
		$logo = trim((string)($site_config["MAIL_LOGO"] ?? ''));
		if ($logo === '' && is_file(ROOT_DIR . '/images/tt-logo.png')) $logo = 'images/tt-logo.png';
		if ($logo !== '' && !preg_match('~^https?://~i', $logo)) $logo = $url . '/' . ltrim($logo, '/');
		return $logo;
	}

	/** Text of the mail: BBCode to HTML, quotes as cards, links and bold text readable on the dark mail. */
	function acp_mm_body($raw) {
		$raw = preg_replace('~\[quote(?:=[^\]]*)?\]~i', "\x01QS\x01", $raw);
		$raw = preg_replace('~\[/quote\]~i', "\x01QE\x01", $raw);
		$html = format_comment($raw);
		// a quote box of format_comment() around the marker is not wanted - only the card below
		$html = str_replace(array("\x01QS\x01", "\x01QE\x01"),
			array('<div style="border-left:3px solid #4c9be8;background:#1b2028;padding:10px 14px;margin:6px 0;border-radius:0 8px 8px 0;color:#aeb9c8">', '</div>'), $html);
		$html = preg_replace('~<a\s(?![^>]*\bstyle=)~i', '<a style="color:#5aa9ff;text-decoration:none;font-weight:600" ', $html);
		$html = preg_replace('~<(b|strong)>~i', '<$1 style="color:#ffffff">', $html);
		$html = preg_replace('~<img\s(?![^>]*\bstyle=)~i', '<img style="max-width:100%;height:auto;border:0" ', $html);
		return acp_mm_abs_urls($html);
	}

	/** Full HTML mail (dark carbon): header with label, date and logo, title, text, button, footer. */
	function acp_mm_template($subject, $html, $label = '') {
		global $site_config;
		$siteName = strip_tags((string)($site_config["SITENAME"] ?? ''));
		$site = tt_h($siteName);
		$url = rtrim((string)($site_config["SITEURL"] ?? ''), '/');
		$host = tt_h(preg_replace('/^www\./', '', (string)parse_url($url, PHP_URL_HOST)));
		$u = tt_h($url);
		$logo = acp_mm_logo();
		$brand = $logo !== ''
			? '<img src="' . tt_h($logo) . '" alt="' . $site . '" height="38" style="height:38px;width:auto;max-width:240px;display:block;border:0">'
			: '<span style="color:#f1f4f8;font-size:18px;font-weight:800;letter-spacing:.02em">' . $site . '</span>';
		$pill = trim($label) !== '' ? '<span style="display:inline-block;padding:4px 11px;border-radius:999px;background:#232832;border:1px solid #303744;color:#9fb0c8;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase">' . tt_h($label) . '</span>' : '';
		$btn = 'display:inline-block;margin-left:6px;padding:7px 12px;border-radius:8px;background:#1b1f25;border:1px solid #2a3039;color:#c9d1dc;font-size:12px;text-decoration:none';
		return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="dark"><meta name="supported-color-schemes" content="dark"><title>' . tt_h($subject) . '</title></head>'
			. '<body style="margin:0;padding:0;background:#0b0d10">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#0b0d10;padding:28px 12px;font-family:Segoe UI,Arial,sans-serif"><tr><td align="center">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px;background:#15181d;border:1px solid #262b33;border-radius:14px;overflow:hidden">'
			. '<tr><td style="height:3px;background:#4c9be8;background:linear-gradient(90deg,#2f6fd6,#4c9be8 45%,#2fb37a);font-size:0;line-height:0">&nbsp;</td></tr>'
			. '<tr><td style="background:#1b1f25;background-image:repeating-linear-gradient(45deg,rgba(255,255,255,.025) 0 2px,transparent 2px 6px);padding:18px 24px;border-bottom:1px solid #262b33">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
			. '<td style="vertical-align:middle">' . $pill . '<div style="color:#7d8898;font-size:12px;margin-top:' . ($pill !== '' ? '8' : '0') . 'px">' . date('j F Y') . '</div></td>'
			. '<td align="right" style="vertical-align:middle"><a href="' . $u . '/" style="text-decoration:none">' . $brand . '</a></td>'
			. '</tr></table></td></tr>'
			. '<tr><td style="padding:28px 28px 8px"><div style="color:#f1f4f8;font-size:22px;font-weight:700;line-height:1.3">' . tt_h($subject) . '</div></td></tr>'
			. '<tr><td style="padding:10px 28px 6px;color:#c9d1dc;font-size:15px;line-height:1.7">' . $html . '</td></tr>'
			. '<tr><td style="padding:18px 28px 30px"><a href="' . $u . '/" style="display:inline-block;padding:12px 24px;border-radius:999px;background:#3b82e6;background:linear-gradient(135deg,#2f6fd6,#4c9be8);color:#ffffff;font-weight:700;font-size:14px;text-decoration:none">Open ' . $site . ' &rarr;</a></td></tr>'
			. '<tr><td style="background:#101215;border-top:1px solid #23272e;padding:22px 28px">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
			. '<td style="vertical-align:top;color:#7d8898;font-size:12px;line-height:1.6"><div style="color:#c9d1dc;font-weight:700;font-size:13px;margin-bottom:4px">' . $site . '</div>'
			. 'You receive this e-mail because you are a member of ' . $site . '.<br><a href="' . $u . '/" style="color:#5aa9ff;text-decoration:none">' . $host . '</a></td>'
			. '<td align="right" style="vertical-align:top;white-space:nowrap">'
			. '<a href="' . $u . '/forums.php" style="' . $btn . '">Forum</a><a href="' . $u . '/torrents.php" style="' . $btn . '">Torrents</a><a href="' . $u . '/account.php" style="' . $btn . '">My account</a>'
			. '</td></tr></table>'
			. '<div style="margin-top:16px;padding-top:12px;border-top:1px dashed #23272e;color:#5d6773;font-size:11px;text-align:center">&copy; ' . date('Y') . ' ' . $site . ' &middot; Sent from the Admin CP &middot; Please do not reply to this e-mail</div>'
			. '</td></tr></table></td></tr></table></body></html>';
	}

	/** Links and pictures of the text with the full site address (mail programs have no "current site"). */
	function acp_mm_abs_urls($html) {
		global $site_config;
		$base = rtrim((string)($site_config["SITEURL"] ?? ''), '/');
		return preg_replace_callback('~\b(src|href)\s*=\s*(["\'])(.*?)\2~i', function ($m) use ($base) {
			$u = trim($m[3]);
			if ($u === '' || preg_match('~^([a-z][a-z0-9+.\-]*:|//|#)~i', $u)) return $m[0];
			return $m[1] . '=' . $m[2] . $base . '/' . ltrim($u, './') . $m[2];
		}, $html);
	}

	/** Mail setup check: what Gmail / Outlook look at. */
	function acp_mm_checks() {
		global $site_config;
		$M = $GLOBALS['TTMail'];
		$from = (string)($site_config['SITEEMAIL'] ?? '');
		$fd = strtolower(substr(strrchr($from, '@') ?: '', 1));
		$sd = preg_replace('/^www\./', '', strtolower((string)parse_url((string)($site_config['SITEURL'] ?? ''), PHP_URL_HOST)));
		$c = array();
		$txt = function ($name) {
			$out = array();
			foreach ((array)@dns_get_record($name, DNS_TXT) as $r) $out[] = isset($r['entries']) ? implode('', $r['entries']) : (string)($r['txt'] ?? '');
			return $out;
		};
		$free = in_array($fd, array('gmail.com', 'googlemail.com', 'yahoo.com', 'hotmail.com', 'outlook.com', 'live.com', 'icloud.com', 'gmx.com', 'gmx.net', 'aol.com'), true);
		$c[] = array(filter_var($from, FILTER_VALIDATE_EMAIL) && !$free ? 'ok' : 'bad', 'Sender address (SITEEMAIL)', tt_h($from),
			$free ? 'A ' . tt_h($fd) . ' address can not be sent from your server - Gmail refuses it (DMARC). Use an address of your own domain, e.g. noreply@' . tt_h($sd) . '.' : (filter_var($from, FILTER_VALIDATE_EMAIL) ? '' : 'Set a valid SITEEMAIL in config.php.'));
		$c[] = array('ok', 'Sending method', tt_h($M->describe()), TT_MAIL_PHPMAILER ? '' : 'The folder backend/PHPMailer is missing - mails are built without it (works, but SMTP is not possible).');
		if ($fd !== '' && !$free) {
			$spf = array_values(array_filter($txt($fd), function ($t) { return stripos($t, 'v=spf1') === 0; }));
			$c[] = array($spf ? 'ok' : 'bad', 'SPF record of ' . tt_h($fd), $spf ? tt_h($spf[0]) : 'none',
				$spf ? '' : 'Gmail refuses mails without SPF or DKIM. Add a TXT record for ' . tt_h($fd) . ' (see the help below).');
			$dkim = '';
			$sels = array_unique(array_filter(array((string)($site_config['mail_dkim_selector'] ?? ''), 'default', 'mail', 'dkim', 'x', 'selector1', 'google', 'k1')));
			foreach ($sels as $s) foreach ($txt($s . '._domainkey.' . $fd) as $t) if (stripos($t, 'p=') !== false) { $dkim = $s; break 2; }
			$c[] = array($dkim !== '' ? 'ok' : 'warn', 'DKIM key', $dkim !== '' ? 'found (selector ' . tt_h($dkim) . ')' : 'not found',
				$dkim !== '' ? '' : 'No DKIM key with a usual selector. Turn on DKIM for the domain in CWP (Email &rarr; DKIM Manager) and copy the TXT record to Cloudflare.');
			$dm = array_values(array_filter($txt('_dmarc.' . $fd), function ($t) { return stripos($t, 'v=DMARC1') === 0; }));
			$c[] = array($dm ? 'ok' : 'warn', 'DMARC record', $dm ? tt_h($dm[0]) : 'none',
				$dm ? '' : 'Gmail wants DMARC for mails to many members. TXT record _dmarc.' . tt_h($fd) . ' = v=DMARC1; p=none; rua=mailto:' . tt_h($from));
			$mx = (array)@dns_get_record($fd, DNS_MX);
			$c[] = array($mx ? 'ok' : 'warn', 'MX record', $mx ? tt_h($mx[0]['target'] ?? '') : 'none',
				$mx ? '' : 'Without MX nobody can answer your mails and some servers trust the domain less.');
		}
		$ip = (string)($_SERVER['SERVER_ADDR'] ?? '');
		if ($M->type === 'php' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
			$ptr = @gethostbyaddr($ip);
			$fwd = $ptr && $ptr !== $ip ? @gethostbyname($ptr) : '';
			$okPtr = $ptr && $ptr !== $ip && $fwd === $ip;
			$c[] = array($okPtr ? (preg_match('/(vps|ip-|static|dynamic|\d+-\d+-\d+)/i', $ptr) ? 'warn' : 'ok') : 'bad', 'Reverse DNS of the server ' . tt_h($ip), $ptr && $ptr !== $ip ? tt_h($ptr) : 'none',
				$okPtr ? (preg_match('/(vps|ip-|static|dynamic|\d+-\d+-\d+)/i', $ptr) ? 'Works, but a name like mail.' . tt_h($fd ?: $sd) . ' is better (OVH panel &rarr; IP &rarr; Reverse DNS).' : '') : 'Gmail refuses servers without a working reverse DNS. Set it in the OVH panel (IP &rarr; Reverse DNS).');
		}
		return $c;
	}

	function acp_mm_json($a) {
		while (ob_get_level() > 0) @ob_end_clean();
		header('Content-Type: application/json; charset=utf-8');
		header('Cache-Control: no-store');
		echo json_encode($a, JSON_UNESCAPED_UNICODE);
		exit;
	}

	function acp_mm_job_file($dir, $id) {
		return preg_match('/^[a-f0-9]{24}$/', (string)$id) ? $dir . '/massmail_' . $id . '.json' : '';
	}

	// ---------- test mail to my own address ----------
	if ($do == "test")
	{
		acp_need_post();
		$subject = trim(str_replace(array("\r", "\n"), ' ', (string)($_POST["subject"] ?? ''))) ?: tt_t("ACP_MM_TEST_SUBJECT", "Test e-mail");
		$raw = trim((string)($_POST["body"] ?? '')) !== '' ? (string)$_POST["body"] : tt_t("ACP_MM_TEST_BODY", "This is a test e-mail from the Admin CP.");
		$name = (string)$CURUSER["username"];
		$subject = '[TEST] ' . str_replace('{username}', $name, $subject);
		$label = trim(str_replace(array("\r", "\n"), ' ', (string)($_POST["label"] ?? '')));
		$html = acp_mm_template($subject, str_replace('{username}', tt_h($name), acp_mm_body($raw)), $label);
		$ok = sendmail($CURUSER["email"], $subject, $html, "Content-type: text/html; charset=utf-8");
		acp_mm_json(array('ok' => $ok, 'to' => $CURUSER["email"], 'error' => $ok ? '' : $GLOBALS['TTMail']->error));
	}

	// ---------- start: list of receivers into a job file ----------
	if ($do == "start")
	{
		acp_need_post();
		$subject = trim(str_replace(array("\r", "\n"), ' ', (string)($_POST["subject"] ?? '')));
		$raw = (string)($_POST["body"] ?? '');
		if ($subject === '' || trim($raw) === '')
			acp_mm_json(array('ok' => false, 'error' => tt_t("ACP_MM_NO_SUBJECT_BODY", "No subject or body specified.")));
		$ids = acp_int_list($_POST["groups"] ?? array());
		if (!$ids)
			acp_mm_json(array('ok' => false, 'error' => tt_t("ACP_NO_GROUPS_SELECTED", "No groups selected.")));
		if (!is_dir($mmDir) || !is_writable($mmDir))
			acp_mm_json(array('ok' => false, 'error' => 'The folder cache/ is not writable.'));
		$list = implode(",", $ids);
		$classes = array();
		$r = SQL_Query_exec("SELECT DISTINCT level FROM groups WHERE group_id IN ($list)");
		while ($row = admin_fetch_assoc($r)) $classes[] = $row["level"];
		$users = array();
		$r = SQL_Query_exec("SELECT id FROM users WHERE enabled = 'yes' AND status = 'confirmed' AND class IN ($list) AND email <> '' ORDER BY id");
		while ($row = admin_fetch_assoc($r)) $users[] = (int)$row["id"];
		if (!$users)
			acp_mm_json(array('ok' => false, 'error' => tt_t("ACP_MM_NOBODY", "The selected groups have no active members.")));
		// old jobs (older than one day) are removed
		foreach (glob($mmDir . '/massmail_*.json') ?: array() as $f) if (filemtime($f) < time() - 86400) @unlink($f);
		$id = bin2hex(random_bytes(12));
		$job = array('by' => (int)$CURUSER["id"], 'subject' => $subject, 'label' => mb_substr(trim(str_replace(array("\r", "\n"), ' ', (string)($_POST["label"] ?? ''))), 0, 40), 'body' => acp_mm_body($raw), 'users' => $users, 'pos' => 0,
			'sent' => 0, 'failed' => 0, 'errors' => array(), 'classes' => $classes, 'started' => time(), 'done' => false);
		file_put_contents(acp_mm_job_file($mmDir, $id), json_encode($job, JSON_UNESCAPED_UNICODE), LOCK_EX);
		acp_mm_json(array('ok' => true, 'job' => $id, 'total' => count($users)));
	}

	// ---------- one part of the sending ----------
	if ($do == "batch" || $do == "cancel")
	{
		acp_need_post();
		$file = acp_mm_job_file($mmDir, $_POST["job"] ?? '');
		$fh = $file !== '' && is_file($file) ? fopen($file, 'c+') : false;
		if (!$fh) acp_mm_json(array('ok' => false, 'error' => tt_t("ACP_MM_NO_JOB", "This sending does not exist any more.")));
		flock($fh, LOCK_EX);   // two tabs can never send the same part twice
		$job = json_decode(stream_get_contents($fh), true);
		if (!is_array($job) || (int)$job['by'] !== (int)$CURUSER["id"]) { flock($fh, LOCK_UN); fclose($fh); acp_mm_json(array('ok' => false, 'error' => 'Not your sending.')); }
		$total = count($job['users']);
		if ($do == "cancel" && !$job['done']) {
			$job['done'] = true;
			$job['cancelled'] = true;
		} elseif (!$job['done']) {
			@set_time_limit(120);
			$size = max(1, min(100, (int)tt_cfg('MASSMAIL_BATCH', 20)));
			$part = array_slice($job['users'], $job['pos'], $size);
			$names = array();
			if ($part) {
				$r = SQL_Query_exec("SELECT id, username, email FROM users WHERE id IN (" . implode(',', array_map('intval', $part)) . ") AND enabled = 'yes'");
				while ($row = admin_fetch_assoc($r)) $names[(int)$row['id']] = $row;
			}
			$GLOBALS['TTMail']->begin_batch();
			foreach ($part as $uid) {
				$job['pos']++;
				$u = $names[$uid] ?? null;
				if (!$u || !validemail($u['email'])) {
					$job['failed']++;
					if ($u && count($job['errors']) < 50) $job['errors'][] = array($u['username'], 'Invalid e-mail address: ' . $u['email']);
					continue;
				}
				$subj = str_replace('{username}', $u['username'], $job['subject']);
				$html = acp_mm_template($subj, str_replace('{username}', tt_h($u['username']), $job['body']), (string)($job['label'] ?? ''));
				if (sendmail($u['email'], $subj, $html, "Content-type: text/html; charset=utf-8")) {
					$job['sent']++;
				} else {
					$job['failed']++;
					if (count($job['errors']) < 50) $job['errors'][] = array($u['username'], $GLOBALS['TTMail']->error);
				}
			}
			$GLOBALS['TTMail']->end_batch();
			if ($job['pos'] >= $total) $job['done'] = true;
		}
		if ($job['done'] && empty($job['logged'])) {
			$job['logged'] = true;
			write_log("<a href='account-details.php?id=" . (int)$CURUSER["id"] . "'><b>" . tt_h($CURUSER["username"]) . "</b></a> has sent a <b>Mass E-Mail</b> to classes: "
				. tt_h(implode(' | ', $job['classes'])) . " (" . (int)$job['sent'] . " sent, " . (int)$job['failed'] . " failed" . (!empty($job['cancelled']) ? ", stopped" : "") . ")");
		}
		ftruncate($fh, 0);
		rewind($fh);
		fwrite($fh, json_encode($job, JSON_UNESCAPED_UNICODE));
		fflush($fh);
		flock($fh, LOCK_UN);
		fclose($fh);
		if ($job['done']) @unlink($file);
		acp_mm_json(array('ok' => true, 'done' => $job['done'], 'pos' => $job['pos'], 'total' => $total, 'sent' => $job['sent'], 'failed' => $job['failed'],
			'errors' => array_map(function ($e) { return array(tt_h($e[0]), tt_h($e[1])); }, $job['errors']), 'cancelled' => !empty($job['cancelled'])));
	}

	// ---------- page ----------
	$class_count = array();
	$total_members = 0;
	$cres = SQL_Query_exec("SELECT class, COUNT(*) AS n FROM users WHERE enabled = 'yes' AND status = 'confirmed' AND email <> '' GROUP BY class");
	while ($crow = admin_fetch_assoc($cres)) {
		$class_count[(int)$crow["class"]] = (int)$crow["n"];
		$total_members += (int)$crow["n"];
	}
	$res = SQL_Query_exec("SELECT `group_id`, `level` FROM `groups` ORDER BY `group_id` ASC");
	$checks = acp_mm_checks();
	$bad = 0;
	foreach ($checks as $ch) if ($ch[0] === 'bad') $bad++;

	admin_stdhead(T_("MASS_MAIL"));
	begin_frame(T_("MASS_MAIL"));
	?>
	<style>
	.acp-mm-checks{padding:6px 16px 14px}
	.acp-mm-row{display:grid;grid-template-columns:22px 230px 1fr;gap:10px;padding:9px 0;border-bottom:1px dashed var(--border,#3a3a3a);font-size:13px;align-items:start}
	.acp-mm-row:last-child{border-bottom:0}
	.acp-mm-row .v{word-break:break-all;opacity:.9}
	.acp-mm-row .h{grid-column:3;font-size:12px;opacity:.8;margin-top:2px}
	.acp-mm-ok{color:#2ea44f}.acp-mm-warn{color:#e0a800}.acp-mm-bad{color:var(--danger,#d73a49)}
	.acp-mm-help{padding:0 16px 14px;font-size:12.5px;line-height:1.6;opacity:.9}
	.acp-mm-help code{font-size:12px;padding:1px 5px;border-radius:5px;background:var(--surface-2,#2c2c2c);word-break:break-all}
	.acp-mm-help summary{cursor:pointer;font-weight:700;margin:6px 0}
	.acp-mm-progress{display:none}
	.acp-mm-bar{height:12px;margin:16px;border-radius:999px;background:var(--surface-2,#2c2c2c);overflow:hidden;border:1px solid var(--border,#3a3a3a)}
	.acp-mm-bar span{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--link,#4c9be8),#2ea44f);transition:width .3s}
	.acp-mm-stats{display:flex;gap:18px;flex-wrap:wrap;padding:0 16px 12px;font-size:13px}
	.acp-mm-stats b{font-variant-numeric:tabular-nums}
	.acp-mm-errors{margin:0 16px 14px;max-height:200px;overflow:auto;font-size:12px;border:1px solid var(--border,#3a3a3a);border-radius:8px;padding:8px 10px;display:none}
	.acp-mm-msg{margin:0 16px 14px;font-size:13px}
	.acp-mm-hint{padding:4px 16px 14px;font-size:12px;opacity:.75}
	@media (max-width:700px){.acp-mm-row{grid-template-columns:22px 1fr}.acp-mm-row .v,.acp-mm-row .h{grid-column:2}}
	</style>

	<div class="acp-wrap">
		<div class="acp-toolbar">
			<div class="acp-intro"><i class="fa-solid fa-envelope" aria-hidden="true"></i> <?php echo tt_t("ACP_MM_INTRO", "Send an e-mail to all active members of the selected groups."); ?> <?php echo tt_t("ACP_MM_TOTAL", "Active members in total"); ?>: <b><?php echo number_format($total_members); ?></b></div>
		</div>

		<div class="acp-card">
			<div class="acp-card-head">
				<span class="acp-card-title"><i class="fa-solid fa-stethoscope" aria-hidden="true"></i> <?php echo tt_t("ACP_MM_CHECK", "Mail setup check"); ?></span>
				<span class="acp-pill <?php echo $bad ? 'acp-pill-off' : 'acp-pill-on'; ?>"><?php echo $bad ? $bad . ' ' . tt_t("ACP_MM_PROBLEMS", "problem(s)") : 'OK'; ?></span>
			</div>
			<div class="acp-mm-checks">
			<?php foreach ($checks as $ch): $ic = $ch[0] === 'ok' ? 'fa-circle-check' : ($ch[0] === 'warn' ? 'fa-triangle-exclamation' : 'fa-circle-xmark'); ?>
				<div class="acp-mm-row"><i class="fa-solid <?php echo $ic; ?> acp-mm-<?php echo $ch[0]; ?>" aria-hidden="true"></i><b><?php echo $ch[1]; ?></b><span class="v"><?php echo $ch[2]; ?></span><?php if ($ch[3] !== '') echo '<span class="h">' . $ch[3] . '</span>'; ?></div>
			<?php endforeach; ?>
			</div>
			<div class="acp-mm-help">
				<details><summary><?php echo tt_t("ACP_MM_HELP", "How to make Gmail accept the mails"); ?></summary>
				1. SITEEMAIL in config.php must be an address of your own domain (not gmail.com).<br>
				2. SPF - Cloudflare &rarr; DNS &rarr; TXT, name <code>@</code>, value <code>v=spf1 a mx ip4:IP-OF-THE-SERVER ~all</code><br>
				3. DKIM - CWP &rarr; Email &rarr; DKIM Manager &rarr; add the domain, copy the TXT record (<code>default._domainkey</code>) to Cloudflare.<br>
				4. DMARC - TXT, name <code>_dmarc</code>, value <code>v=DMARC1; p=none; rua=mailto:YOUR-ADDRESS</code><br>
				5. Reverse DNS of the server IP (OVH panel &rarr; IP &rarr; Reverse DNS), e.g. <code>mail.your-domain</code>, with an A record of the same name (DNS only, grey cloud).<br>
				6. Send a test to yourself and to <a href="https://www.mail-tester.com" target="_blank" rel="noopener">mail-tester.com</a> - it shows the score and what is missing.
				</details>
			</div>
		</div>

		<form id="massmail" name="massmail" method="post" action="admincp.php?action=massmail" onsubmit="return false;">
			<input type="hidden" name="do" value="start" />

			<div class="acp-card">
				<div class="acp-card-head">
					<span class="acp-card-title"><span class="acp-step">1</span> <?php echo tt_t("ACP_MM_RECEIVERS", "Receivers"); ?></span>
					<label class="acp-check-all"><input type="checkbox" id="mm_all" onclick="acpMassmailAll(this)" /> <?php echo tt_t("ACP_MM_ALL_MEMBERS", "All members"); ?></label>
				</div>
				<div class="acp-chips">
				<?php while ($row = admin_fetch_assoc($res)):
					$gid = (int)$row["group_id"];
					$n = isset($class_count[$gid]) ? $class_count[$gid] : 0; ?>
					<label class="acp-chip">
						<input type="checkbox" name="groups[]" value="<?php echo $gid; ?>" onchange="acpMassmailCount()" data-n="<?php echo $n; ?>" />
						<span class="acp-chip-body">
							<span class="acp-chip-name"><?php echo tt_h($row["level"]); ?></span>
							<span class="acp-chip-count"><?php echo number_format($n); ?></span>
						</span>
					</label>
				<?php endwhile; ?>
				</div>
				<div class="acp-selected"><?php echo tt_t("ACP_MM_SELECTED", "Selected receivers"); ?>: <b id="mm_count">0</b></div>
			</div>

			<div class="acp-card">
				<div class="acp-card-head">
					<span class="acp-card-title"><span class="acp-step">2</span> <?php echo tt_t("ACP_MESSAGE", "Message"); ?></span>
				</div>
				<div class="acp-field">
					<label for="mm_subject"><?php echo T_("SUBJECT"); ?> <span class="acp-req">*</span></label>
					<input type="text" id="mm_subject" name="subject" class="acp-input" maxlength="200" placeholder="<?php echo tt_h(tt_t("ACP_MM_SUBJECT_PH", "E-mail subject")); ?>" />
				</div>
				<div class="acp-field">
					<label for="mm_label"><?php echo tt_t("ACP_MM_LABEL", "Label (top left of the e-mail, empty = none)"); ?></label>
					<input type="text" id="mm_label" name="label" class="acp-input" maxlength="40" value="Announcement" list="mm_labels" />
					<datalist id="mm_labels"><option value="Announcement"><option value="News"><option value="Event"><option value="Update"><option value="Maintenance"></datalist>
				</div>
				<div class="acp-field">
					<label><?php echo tt_t("ACP_MM_CONTENT", "Content"); ?> <span class="acp-req">*</span></label>
					<div class="acp-editor"><?php echo textbbcode("massmail", "body"); ?></div>
				</div>
				<div class="acp-mm-hint"><?php echo tt_t("ACP_MM_PLACEHOLDER", "{username} in the subject or text is replaced with the name of each member."); ?></div>
			</div>

			<div class="acp-card acp-mm-progress" id="mm_progress">
				<div class="acp-card-head">
					<span class="acp-card-title"><span class="acp-step">3</span> <?php echo tt_t("ACP_MM_SENDING", "Sending"); ?></span>
					<button type="button" class="acp-btn" id="mm_stop" onclick="acpMmStop()"><i class="fa-solid fa-stop" aria-hidden="true"></i> <?php echo tt_t("ACP_MM_STOP", "Stop"); ?></button>
				</div>
				<div class="acp-mm-bar"><span id="mm_bar"></span></div>
				<div class="acp-mm-stats">
					<span><?php echo tt_t("ACP_MM_DONE", "Done"); ?>: <b id="mm_pos">0</b> / <b id="mm_total">0</b></span>
					<span class="acp-mm-ok"><i class="fa-solid fa-check" aria-hidden="true"></i> <?php echo tt_t("ACP_MM_SENT_N", "Sent"); ?>: <b id="mm_sent">0</b></span>
					<span class="acp-mm-bad"><i class="fa-solid fa-xmark" aria-hidden="true"></i> <?php echo tt_t("ACP_MM_FAILED_N", "Failed"); ?>: <b id="mm_failed">0</b></span>
				</div>
				<div class="acp-mm-msg" id="mm_msg"><?php echo tt_t("ACP_MM_KEEP_OPEN", "Keep this page open until the sending is finished."); ?></div>
				<div class="acp-mm-errors" id="mm_errors"></div>
			</div>

			<div class="acp-actions">
				<button type="reset" class="acp-btn" onclick="setTimeout(acpMassmailCount, 0)"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> <?php echo T_("RESET"); ?></button>
				<button type="button" class="acp-btn" id="mm_test" onclick="acpMmTest()"><i class="fa-solid fa-vial" aria-hidden="true"></i> <?php echo tt_t("ACP_MM_TEST", "Send a test to me"); ?> <span class="acp-muted">(<?php echo tt_h($CURUSER["email"]); ?>)</span></button>
				<button type="button" class="acp-btn acp-btn-primary" id="mm_send" onclick="acpMmStart()"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <?php echo tt_t("ACP_SEND", "Send"); ?></button>
			</div>
		</form>
	</div>

	<script>
	var acpMmText = <?php echo json_encode(array(
		'nogroup'  => tt_t("ACP_MM_JS_NO_GROUP", "Select at least one group."),
		'nosubj'   => tt_t("ACP_MM_JS_NO_SUBJECT", "Enter a subject."),
		'nobody'   => tt_t("ACP_MM_JS_NO_BODY", "Enter the text of the e-mail."),
		'confirm'  => tt_t("ACP_MM_JS_CONFIRM", "Send the e-mail to %s addresses?"),
		'testok'   => tt_t("ACP_MM_JS_TEST_OK", "The test e-mail was given to the mail server for %s. Check the inbox and the spam folder."),
		'testbad'  => tt_t("ACP_MM_JS_TEST_BAD", "The test e-mail was not sent:"),
		'finished' => tt_t("ACP_MM_JS_FINISHED", "Finished."),
		'stopped'  => tt_t("ACP_MM_JS_STOPPED", "Stopped."),
		'neterr'   => tt_t("ACP_MM_JS_NET", "Connection problem - trying again in 10 seconds..."),
	), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
	var acpMmPause = <?php echo max(0, (float)tt_cfg('MASSMAIL_PAUSE', 2)) * 1000; ?>, acpMmJob = '', acpMmStopReq = false, acpMmTries = 0;
	function acpMassmailBoxes() { return document.querySelectorAll('#massmail input[name="groups[]"]'); }
	function acpMassmailCount() {
		var total = 0, all = true, boxes = acpMassmailBoxes();
		for (var i = 0; i < boxes.length; i++) {
			if (boxes[i].checked) total += parseInt(boxes[i].getAttribute('data-n') || '0', 10);
			else all = false;
		}
		document.getElementById('mm_count').textContent = total.toLocaleString();
		document.getElementById('mm_all').checked = all && boxes.length > 0;
	}
	function acpMassmailAll(src) {
		var boxes = acpMassmailBoxes();
		for (var i = 0; i < boxes.length; i++) boxes[i].checked = src.checked;
		acpMassmailCount();
	}
	function acpMmBody() {   // the editor may keep its text outside the textarea (SCEditor)
		try { if (window.sceditor) { var ta = document.querySelector('#massmail textarea[name="body"]'), ed = ta && sceditor.instance(ta); if (ed) ed.updateOriginal(); } } catch (e) {}
		var t = document.querySelector('#massmail [name="body"]');
		return t ? t.value : '';
	}
	function acpMmPost(doName, extra) {
		acpMmBody();
		var fd = new FormData(document.getElementById('massmail'));
		fd.set('do', doName);
		if (extra) for (var k in extra) fd.set(k, extra[k]);
		return fetch(window.location.href.split('#')[0], { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.text(); })
			.then(function (t) { try { return JSON.parse(t); } catch (e) { var d = new DOMParser().parseFromString(t, 'text/html'); d.querySelectorAll('script,style,nav,header,noscript').forEach(function (n) { n.remove(); }); throw new Error(((d.body && d.body.textContent) || 'Error').replace(/\s+/g, ' ').trim().slice(0, 300)); } });
	}
	function acpMmTest() {
		var b = document.getElementById('mm_test'); b.disabled = true;
		acpMmPost('test').then(function (d) {
			alert(d.ok ? acpMmText.testok.replace('%s', d.to) : acpMmText.testbad + '\n' + (d.error || ''));
		}).catch(function (e) { alert(e.message); }).then(function () { b.disabled = false; });
	}
	function acpMmStart() {
		var f = document.getElementById('massmail'), any = false, boxes = acpMassmailBoxes();
		for (var i = 0; i < boxes.length; i++) if (boxes[i].checked) { any = true; break; }
		if (!any) { alert(acpMmText.nogroup); return; }
		if (!f.subject.value.replace(/\s/g, '')) { alert(acpMmText.nosubj); f.subject.focus(); return; }
		if (!acpMmBody().replace(/\s/g, '')) { alert(acpMmText.nobody); return; }
		if (!confirm(acpMmText.confirm.replace('%s', document.getElementById('mm_count').textContent))) return;
		document.getElementById('mm_send').disabled = true;
		document.getElementById('mm_test').disabled = true;
		acpMmPost('start').then(function (d) {
			if (!d.ok) throw new Error(d.error || 'Error');
			acpMmJob = d.job; acpMmStopReq = false;
			document.getElementById('mm_total').textContent = d.total;
			var p = document.getElementById('mm_progress'); p.style.display = 'block'; p.scrollIntoView({ behavior: 'smooth' });
			acpMmNext();
		}).catch(function (e) { alert(e.message); document.getElementById('mm_send').disabled = false; document.getElementById('mm_test').disabled = false; });
	}
	function acpMmShow(d) {
		document.getElementById('mm_pos').textContent = d.pos;
		document.getElementById('mm_sent').textContent = d.sent;
		document.getElementById('mm_failed').textContent = d.failed;
		document.getElementById('mm_bar').style.width = (d.total ? Math.floor(d.pos * 100 / d.total) : 100) + '%';
		var box = document.getElementById('mm_errors');
		if (d.errors && d.errors.length) { box.style.display = 'block'; box.innerHTML = d.errors.map(function (e) { return '<div><b>' + e[0] + '</b>: ' + e[1] + '</div>'; }).join(''); }
	}
	function acpMmNext() {
		acpMmPost(acpMmStopReq ? 'cancel' : 'batch', { job: acpMmJob }).then(function (d) {
			if (!d.ok) throw new Error(d.error || 'Error');
			acpMmTries = 0;
			acpMmShow(d);
			if (d.done) {
				document.getElementById('mm_msg').textContent = d.cancelled ? acpMmText.stopped : acpMmText.finished;
				document.getElementById('mm_stop').disabled = true;
				document.getElementById('mm_send').disabled = false;
				document.getElementById('mm_test').disabled = false;
				return;
			}
			setTimeout(acpMmNext, acpMmPause);
		}).catch(function (e) {
			if (++acpMmTries <= 3 && !/exist|Not your/.test(e.message)) { document.getElementById('mm_msg').textContent = acpMmText.neterr; setTimeout(acpMmNext, 10000); }
			else { document.getElementById('mm_msg').textContent = e.message; document.getElementById('mm_send').disabled = false; document.getElementById('mm_test').disabled = false; }
		});
	}
	function acpMmStop() { acpMmStopReq = true; document.getElementById('mm_stop').disabled = true; }
	</script>

	<?php
	end_frame();
	stdfoot();
	die;
}
#======================================================================#
# End Mass Mail
#======================================================================#


#======================================================================#
# Seedbonus Manager
#======================================================================#
if ($action == "seedbonus") admin_ensure_seedbonus();

if ($action == "seedbonus" && $do != "change")
{
	if ($do == "del")
	{
		acp_need_post();
		$ids = acp_int_list($_POST["ids"] ?? array());
		if (!$ids) show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED"), 1);
		SQL_Query_exec("DELETE FROM `seedbonus` WHERE `id` IN (" . implode(",", $ids) . ")");
		tt_redirect("admincp.php?action=seedbonus", tt_t("ENTRIES_DELETED", "Entries deleted."), "success");
	}
	$count = admin_row_count("seedbonus");
	list($pagertop, $pagerbottom, $limit) = pager(25, $count, 'admincp.php?action=seedbonus&amp;');
	$res = SQL_Query_exec("SELECT * FROM `seedbonus` ORDER BY `id` $limit");

	admin_stdhead(T_("SEED_BONUS_MANAGER"));
	begin_frame(T_("SEED_BONUS_MANAGER"));

	$sbIcons = array('invite' => array('fa-envelope-open-text', '#c792ea'), 'traffic' => array('fa-cloud-arrow-up', '#7fd08f'), 'other' => array('fa-gift', '#f0b86a'));
	echo "<div class='acp-wrap'>";
	echo "<div class='acp-toolbar'><div class='acp-intro'><i class='fa-solid fa-seedling' aria-hidden='true'></i> " . tt_t("ACP_SB_INTRO", "This page displays all trade options for which users can trade their points") . "</div>"
		. "<a class='acp-btn acp-btn-primary' href='admincp.php?action=seedbonus&amp;do=change&amp;id=0'><i class='fa-solid fa-plus' aria-hidden='true'></i> " . tt_t("ACP_SB_ADD", "Add new option") . "</a></div>";

	echo "<form id='seedbonus' method='post' action='admincp.php?action=seedbonus'><input type='hidden' name='do' value='del' />";
	echo "<div class='acp-card'><div class='acp-card-head'><span class='acp-card-title'><i class='fa-solid fa-store' aria-hidden='true'></i> " . tt_t("ACP_SB_OPTIONS", "Trade options") . "</span><span class='acp-pill acp-pill-on'>" . number_format($count) . "</span></div>";
	echo "<div class='acp-table-wrap'><table class='acp-table'><thead><tr>"
		. "<th style='width:1%'><input type='checkbox' name='checkall' onclick=\"var c=this.checked;document.querySelectorAll('#seedbonus input[name=\\'ids[]\\']').forEach(function(b){b.checked=c;});\" aria-label='" . tt_h(tt_t("ACP_CHECK_ALL", "Check all")) . "' /></th>"
		. "<th>" . tt_t("ACP_TITLE", "Title") . "</th>"
		. "<th>" . T_("DESCRIPTION") . "</th>"
		. "<th class='acp-c'>" . T_("TYPE") . "</th>"
		. "<th class='acp-c'>" . tt_t("ACP_COST", "Cost") . "</th>"
		. "<th class='acp-c'>" . tt_t("ACP_VALUE", "Value") . "</th>"
		. "<th style='width:60px;text-align:right'>" . T_("EDIT") . "</th>"
		. "</tr></thead><tbody>";
	if (!$count)
		echo "<tr><td colspan='7' class='acp-empty'>" . tt_t("ACP_SB_NONE", "No trade options yet.") . "</td></tr>";
	while ($row = admin_fetch_object($res)) {
		$ic = $sbIcons[$row->type] ?? $sbIcons['other'];
		$val = $row->type === 'traffic' && (float)$row->value >= 1048576 ? mksize((float)$row->value) : number_format((float)$row->value);
		echo "<tr>"
			. "<td><input type='checkbox' name='ids[]' value='" . (int)$row->id . "' /></td>"
			. "<td class='acp-strong'>" . tt_h($row->title) . "</td>"
			. "<td class='acp-muted' style='max-width:420px'>" . tt_h($row->descr) . "</td>"
			. "<td class='acp-c'><span class='acp-tag'><i class='fa-solid " . $ic[0] . "' style='color:" . $ic[1] . "' aria-hidden='true'></i> " . tt_h($row->type) . "</span></td>"
			. "<td class='acp-c'><span class='acp-num'>" . tt_h(rtrim(rtrim((string)$row->cost, '0'), '.')) . "</span></td>"
			. "<td class='acp-c'><span class='acp-num'>" . tt_h($val) . "</span></td>"
			. "<td class='acp-actions-cell'><a class='acp-icon-btn' href='admincp.php?action=seedbonus&amp;do=change&amp;id=" . (int)$row->id . "' title='" . tt_h(T_("EDIT")) . "'><i class='fa-solid fa-pen' aria-hidden='true'></i></a></td>"
			. "</tr>";
	}
	echo "</tbody></table></div>";
	if ($count)
		echo "<div class='acp-foot'><span class='acp-muted' style='font-size:12.5px'>" . tt_t("ACP_SB_HINT", "Check the options to delete.") . "</span>"
			. "<button type='submit' class='acp-btn acp-btn-danger'" . acp_confirm(tt_t("ACP_SB_CONFIRM_DEL", "Delete the checked options?")) . "><i class='fa-solid fa-trash' aria-hidden='true'></i> " . tt_t("ACP_DELETE_CHECKED", "Delete checked") . "</button></div>";
	echo "</div></form>";
	if ($count > 25) echo $pagerbottom;
	echo "</div>";

	end_frame();
	stdfoot();
	die;
}

if ($action == "seedbonus" && $do == "change")
{
	$row = null;
	$sid = (int)($_REQUEST['id'] ?? 0);
	if ($sid > 0)
		$row = admin_fetch_object(SQL_Query_exec("SELECT * FROM `seedbonus` WHERE `id` = $sid")) ?: null;

	if ($_SERVER['REQUEST_METHOD'] == 'POST')
	{
		$title = trim((string)($_POST['title'] ?? ''));
		$descr = trim((string)($_POST['descr'] ?? ''));
		$type  = (string)($_POST['type'] ?? '');
		$cost  = $_POST['cost'] ?? '';
		$value = $_POST['value'] ?? '';
		if ($title === '' || $descr === '' || !in_array($type, array('invite', 'traffic', 'other'), true) || !is_numeric($cost) || !is_numeric($value))
			tt_redirect("back", tt_t("MISSING_INFORMATION", "Some required information is missing."), "warning");

		// every field is quoted on its own (extract(array_map('sqlesc', $_POST)) could overwrite ANY variable)
		$cost  = number_format((float)$cost, 1, '.', '');
		$value = sprintf('%.0f', (float)$value);
		if ($row == null)
			SQL_Query_exec("INSERT INTO `seedbonus` (`title`, `descr`, `cost`, `value`, `type`) VALUES (" . tt_sqlq($title) . ", " . tt_sqlq($descr) . ", '$cost', '$value', '$type')");
		else
			SQL_Query_exec("UPDATE `seedbonus` SET `title` = " . tt_sqlq($title) . ", `descr` = " . tt_sqlq($descr) . ", `cost` = '$cost', `value` = '$value', `type` = '$type' WHERE `id` = " . (int)$row->id);
		tt_redirect("admincp.php?action=seedbonus", tt_t("SEEDBONUS_UPDATED", "Seed bonus has been updated."), "success");
	}

	admin_stdhead(T_("SEED_BONUS_MANAGER"));
	begin_frame(tt_t("ACP_SB_ADD_EDIT", "Add / edit option"));
	$curType = $row ? (string)$row->type : 'other';
	$curVal  = $row ? sprintf('%.0f', (float)$row->value) : '';
	?>
	<div class="acp-wrap" style="max-width:820px">
	<form method="post" action="admincp.php?action=seedbonus&amp;do=change">
		<?php if ($row != null): ?><input type="hidden" name="id" value="<?php echo (int)$row->id; ?>" /><?php endif; ?>
		<div class="acp-card">
			<div class="acp-card-head"><span class="acp-card-title"><i class="fa-solid <?php echo $row ? 'fa-pen' : 'fa-plus'; ?>" aria-hidden="true"></i> <?php echo $row ? tt_h($row->title) : tt_t("ACP_SB_ADD", "Add new option"); ?></span></div>
			<div class="acp-form-grid">
				<div class="acp-field" style="grid-column:1/-1">
					<label for="sb_title"><?php echo tt_t("ACP_TITLE", "Title"); ?> <span class="acp-req">*</span></label>
					<input type="text" id="sb_title" name="title" class="acp-input" maxlength="255" value="<?php echo tt_h($row ? $row->title : ''); ?>" required />
				</div>
				<div class="acp-field">
					<label for="sb_type"><?php echo T_("TYPE"); ?></label>
					<select id="sb_type" name="type" class="acp-input">
						<?php foreach (array('invite' => tt_t("ACP_SB_T_INVITE", "invite - number of invites"), 'traffic' => tt_t("ACP_SB_T_TRAFFIC", "traffic - upload credit"), 'other' => tt_t("ACP_SB_T_OTHER", "other")) as $type => $label): ?>
							<option value="<?php echo $type; ?>"<?php echo $curType === $type ? ' selected="selected"' : ''; ?>><?php echo tt_h($label); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="acp-field">
					<label><?php echo tt_t("ACP_COST", "Cost"); ?> <span class="acp-req">*</span></label>
					<?php echo acp_num_input('cost', $row ? rtrim(rtrim((string)$row->cost, '0'), '.') : '', 0, '', 'any', "data-inc='10' required"); ?>
					<span class="acp-hint"><?php echo tt_t("ACP_SB_COST_HINT", "Points the member pays (- / + changes by 10)."); ?></span>
				</div>
				<div class="acp-field" style="grid-column:1/-1">
					<label><?php echo tt_t("ACP_VALUE", "Value"); ?> <span class="acp-req">*</span></label>
					<?php echo acp_num_input('value', $curVal, 0, '', 'any', "id='sb_value' class='acp-numinp acp-numinp-wide' data-inc='1' required"); ?>
					<span class="acp-hint" id="sb_value_hint"></span>
				</div>
				<div class="acp-field" style="grid-column:1/-1">
					<label for="sb_descr"><?php echo T_("DESCRIPTION"); ?> <span class="acp-req">*</span></label>
					<textarea id="sb_descr" name="descr" class="acp-input" rows="4" required><?php echo tt_h($row ? $row->descr : ''); ?></textarea>
				</div>
			</div>
		</div>
		<div class="acp-actions">
			<a class="acp-btn" href="admincp.php?action=seedbonus"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <?php echo T_("GO_BACK"); ?></a>
			<button type="reset" class="acp-btn"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> <?php echo T_("RESET"); ?></button>
			<button type="submit" class="acp-btn acp-btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?php echo tt_t("ACP_SAVE", "Save"); ?></button>
		</div>
	</form>
	</div>
	<script>
	// traffic is saved in bytes: - / + changes by 1 GB and the size is shown under the field
	(function () {
		var type = document.getElementById('sb_type'), val = document.getElementById('sb_value'), hint = document.getElementById('sb_value_hint');
		var txt = <?php echo json_encode(array('traffic' => tt_t("ACP_SB_V_TRAFFIC", "Bytes of upload credit (- / + = 1 GB):"), 'invite' => tt_t("ACP_SB_V_INVITE", "Number of invites the member gets."), 'other' => tt_t("ACP_SB_V_OTHER", "Value used by the shop for this option.")), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
		function size(b) { var u = ['B', 'KB', 'MB', 'GB', 'TB'], i = 0; b = parseFloat(b) || 0; while (b >= 1024 && i < u.length - 1) { b /= 1024; i++; } return b.toFixed(i ? 2 : 0) + ' ' + u[i]; }
		function show() {
			val.setAttribute('data-inc', type.value === 'traffic' ? '1073741824' : '1');
			hint.textContent = txt[type.value] + (type.value === 'traffic' ? ' ' + size(val.value) : '');
		}
		type.addEventListener('change', show);
		val.addEventListener('input', show);
		show();
	})();
	</script>

	<?php
	end_frame();
	stdfoot();
	die;
}
#======================================================================#
# End Seedbonus Manager
#======================================================================#


#======================================================================#
#  Free Leech Manager
#======================================================================#
if ($action == "free")
{
	if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array((int)($_POST["type"] ?? 0), array(1, 2), true))
	{
		$type = ((int)$_POST["type"] == 2) ? 0 : 1;
		$size = sprintf('%.0f', max(0, (float)($_POST["size"] ?? 0)));
		$operands = array(1 => "=", 2 => "<", 3 => "<=", 4 => ">", 5 => ">=");
		$operand = $operands[(int)($_POST["operand"] ?? 0)] ?? null;
		$where = ($operand !== null) ? "AND `size` $operand $size" : "";

		SQL_Query_exec("UPDATE `torrents` SET `freeleech` = '$type' WHERE `external` = 'no' AND `banned` = 'no' $where");
		write_log("<b>" . tt_h($CURUSER["username"]) . "</b> has settled all local torrents as " . ($type ? "freeleech" : "not freeleech") . ($where ? " ($where)" : ""));
		tt_redirect("admincp.php?action=free", tt_t("FREELEECH_UPDATED", "Freeleech has been updated."), "success");
	}

	admin_stdhead(T_("FREELEECH_MANAGER"));
	begin_frame(T_("FREELEECH_MANAGER"));
	?>

	<form method="post" action="admincp.php?action=free">
	<table border="0" cellpadding="7" cellspacing="0" width="70%" align="center">
		<tr><td colspan="3" height="10"></td></tr>
		<tr>
			<th class="table_head" width="30%"><?php echo T_("FREE_LEECH"); ?></th>
			<th class="table_head" width="40%"><?php echo tt_t("ACP_OPERAND", "Operand"); ?></th>
			<th class="table_head" width="30%"><?php echo T_("SIZE"); ?></th>
		</tr>
		<tr align="center">
			<td class="table_col1">
				<select name="type">
					<option value="0"><?php echo tt_t("ACP_CHOOSE_OPTION", "Choose option"); ?></option>
					<option value="1"><?php echo T_("YES"); ?></option>
					<option value="2"><?php echo T_("NO"); ?></option>
				</select>
			</td>
			<td class="table_col2">
				<select name="operand">
					<option value="0">N/A</option>
					<option value="1"><?php echo tt_t("ACP_OP_EQ", "Equal to"); ?></option>
					<option value="2"><?php echo tt_t("ACP_OP_LT", "Less than"); ?></option>
					<option value="3"><?php echo tt_t("ACP_OP_LE", "Less than or equal to"); ?></option>
					<option value="4"><?php echo tt_t("ACP_OP_GT", "More than"); ?></option>
					<option value="5"><?php echo tt_t("ACP_OP_GE", "More than or equal to"); ?></option>
				</select>
			</td>
			<td class="table_col1">
				<select name="size">
					<option value="0">N/A</option>
				<?php for ($i = 1; $i < 26; $i++): ?>
					<option value="<?php echo sprintf('%.0f', strtobytes("$i GB")); ?>"><?php echo $i; ?> GB</option>
				<?php endfor; ?>
				</select>
			</td>
		</tr>
		<tr><td colspan="3" height="10"></td></tr>
		<tr>
			<td colspan="3" align="center">
				<input type="submit" class="btnSubmit" value="<?php echo tt_h(T_("SUBMIT")); ?>"<?php echo acp_confirm(tt_t("ACP_CONFIRM_FREELEECH", "Change freeleech for ALL matching local torrents?")); ?> />
			</td>
		</tr>
	</table>
	</form>

	<?php
	end_frame();
	stdfoot();
	die;
}
#======================================================================#
#  End Free Leech Manager
#======================================================================#


#======================================================================#
#  Punished members
#======================================================================#
if ($action == "punished")
{
	admin_stdhead(T_("PUNISHED_USERS"));

	// brackets: before "a || b || c || d AND status" ignored the status for a, b, c
	$pun = "(commentbanned='yes' OR hideshoutbox='yes' OR forumbanned='yes' OR pmbanned='yes')";
	$punished        = admin_row_count("users", "WHERE $pun");
	$comments_banned = admin_row_count("users", "WHERE commentbanned='yes'");
	$pm_banned       = admin_row_count("users", "WHERE pmbanned='yes'");
	$shoutbox_banned = admin_row_count("users", "WHERE hideshoutbox='yes'");
	$forum_banned    = admin_row_count("users", "WHERE forumbanned='yes'");

	begin_frame(T_("PUNISHED_USERS") . ": " . number_format($punished), true);

	print(acp_note(tt_t("ACP_PUNISHED_INTRO", "List of members that are banned from comments, messages, shoutbox or forum, ordered by name")));
	print(acp_note(tt_t("ACP_BANNED_COMMENTS", "Banned from comments") . ": <b>" . number_format($comments_banned) . "</b> &nbsp;|&nbsp; "
		. tt_t("ACP_BANNED_MESSAGES", "Banned from messages") . ": <b>" . number_format($pm_banned) . "</b> &nbsp;|&nbsp; "
		. tt_t("ACP_BANNED_SHOUTBOX", "Banned from shoutbox") . ": <b>" . number_format($shoutbox_banned) . "</b> &nbsp;|&nbsp; "
		. tt_t("ACP_BANNED_FORUM", "Banned from forum") . ": <b>" . number_format($forum_banned) . "</b>"));

	$count = admin_row_count("users", "WHERE $pun AND status='confirmed'");
	if ($count == 0)
		print(acp_note("<b class='acp-info'>" . tt_t("ACP_NO_PUNISHED", "There are no punished members!") . "</b>"));
	else
	{
		$perpage = 50;
		list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "admincp.php?action=punished&amp;");

		$res = SQL_Query_exec("SELECT * FROM users WHERE $pun AND status='confirmed' ORDER BY users.username $limit");

		if ($count > $perpage) { print($pagertop); }

		$yn = function ($v) { return acp_yn_text($v == 'yes', false); };

		print("<table class='table_table' border='1' cellspacing='0' cellpadding='4' align='center'>\n");
		print("<tr>
			<td class='table_head'><b>".T_("USERNAME")."</b></td>
			<td class='table_head'><b>".T_("CLASS")."</b></td>
			<td class='table_head' align='center'><b>".T_("REGISTERED")."</b></td>
			<td class='table_head' align='center'><b>".tt_t("ACP_LAST_ACCESS", "Last access")."</b></td>
			<td class='table_head' align='center'><b>".T_("DOWNLOADED")."</b></td>
			<td class='table_head' align='center'><b>".T_("UPLOADED")."</b></td>
			<td class='table_head' align='center'><b>".T_("RATIO")."</b></td>
			<td class='table_head' align='center'><b>".T_("COMMENTS")."</b></td>
			<td class='table_head' align='center'><b>".tt_t("ACP_MESSAGES", "Messages")."</b></td>
			<td class='table_head' align='center'><b>".tt_t("ACP_SHOUTBOX", "Shoutbox")."</b></td>
			<td class='table_head' align='center'><b>".T_("FORUM")."</b></td>
		</tr>\n");

		while ($arr = admin_fetch_assoc($res)) {
			print("<tr>
				<td class='table_col1' align='left'>".acp_user_link($arr["id"], $arr["username"])."</td>
				<td class='table_col2' align='left'>".tt_h(get_user_class_name($arr["class"]))."</td>
				<td class='table_col1' align='center'>".acp_date($arr['added'], "d-M-Y")."</td>
				<td class='table_col2' align='center'>".acp_date($arr['last_access'], "d-M-Y")."</td>
				<td class='table_col1' align='center'><span class='acp-bad'>".mksize($arr["downloaded"])."</span></td>
				<td class='table_col2' align='center'><span class='acp-good'>".mksize($arr["uploaded"])."</span></td>
				<td class='table_col1' align='center'>".acp_ratio($arr["uploaded"], $arr["downloaded"], 3)."</td>
				<td class='table_col2' align='center'>".$yn($arr["commentbanned"])."</td>
				<td class='table_col2' align='center'>".$yn($arr["pmbanned"])."</td>
				<td class='table_col2' align='center'>".$yn($arr["hideshoutbox"])."</td>
				<td class='table_col1' align='center'>".$yn($arr["forumbanned"])."</td>
			</tr>\n");
		}
		print("</table>\n");

		if ($count > $perpage) { print($pagerbottom); } else { print("<br />"); }
	}

	end_frame();
	stdfoot();
	die;
}
#======================================================================#
#  End Punished members
#======================================================================#


#======================================================================#
#  Start List of Hits and Run
#======================================================================#
if ($action == "hnr")
{
	admin_stdhead(T_("LIST_OF_HNR"));
	begin_frame(T_("LIST_OF_HNR"));

	$count = admin_row_count("snatched", "WHERE hnr = 'yes' AND done = 'no'");

	$perpage = 50;
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "admincp.php?action=hnr&amp;");

	print(acp_note(sprintf(tt_t("ACP_HNR_COUNT", "We have %s Hit and Run recordings"), "<b class='acp-bad'>" . number_format($count) . "</b>")));

	$result = SQL_Query_exec("SELECT s.*, u.username, t.name AS torrent_name FROM snatched s LEFT JOIN users u ON u.id = s.uid LEFT JOIN torrents t ON t.id = s.tid WHERE s.hnr = 'yes' AND s.done = 'no' ORDER BY s.uid DESC $limit");

	if (admin_num_rows($result) != 0)
	{
		if ($count > $perpage) { print($pagertop); }

		print '<table width="99%" class="table_table" border="0" cellspacing="0" cellpadding="4" align="center">';
		print '<tr>';
		print '<td class="table_head"><b>'.T_("USER[0]").'</b></td>';
		print '<td class="table_head"><b>'.T_("TORRENTS").'</b></td>';
		print '<td class="table_head"><b>'.T_("UPLOADED").'</b></td>';
		print '<td class="table_head"><b>'.T_("DOWNLOADED").'</b></td>';
		print '<td class="table_head"><b>'.tt_t("ACP_SEED_TIME", "Seed time").'</b></td>';
		print '<td class="table_head" align="center"><b>'.tt_t("ACP_STARTED", "Started").'</b></td>';
		print '<td class="table_head" align="center"><b>'.tt_t("ACP_LAST_ACTION", "Last action").'</b></td>';
		print '</tr>';

		while ($row = admin_fetch_assoc($result))
		{
			print '<tr>';
			print '<td class="table_col1">'.acp_user_link($row['uid'], $row['username']).'</td>';
			print '<td class="table_col2"><a href="torrents-details.php?id='.(int)$row['tid'].'">'.tt_h(CutName((string)$row["torrent_name"], 45)).'</a></td>';
			print '<td class="table_col1"><span class="acp-good">'.mksize($row['uload']).'</span></td>';
			print '<td class="table_col2"><span class="acp-bad">'.mksize($row['dload']).'</span></td>';
			print '<td class="table_col1"><span class="acp-info">'.mkprettytime((int)$row['ltime']).'</span></td>';
			print '<td align="center" class="table_col2">'.($row['stime'] ? date('d.M.Y H:i', utc_to_tz_time(get_date_time((int)$row['stime']))) : '---').'</td>';
			print '<td align="center" class="table_col1">'.($row['utime'] ? date('d.M.Y H:i', utc_to_tz_time(get_date_time((int)$row['utime']))) : '---').'</td>';
			print '</tr>';
		}
		print '</table>';
		if ($count > $perpage) { print($pagerbottom); } else { print("<br />"); }
	}
	else
	{
		print(acp_note('<b>' . tt_t("ACP_NO_HNR", "No Hit and Run recordings!") . '</b>'));
	}
	end_frame();
	stdfoot();
	die;
}
#======================================================================#
# End List of Hits and Run
#======================================================================#


#======================================================================
# Invites
#======================================================================#
if ($action == "invites") {
	if ($_SERVER['REQUEST_METHOD'] == "POST") {
		$class = (string)($_POST['class'] ?? '');
		if ($class === '' || !ctype_digit($class))
			show_error_msg(T_("ERROR"), tt_t("ACP_SELECT_CLASS", "Please select a class."), 1);
		$class = (int)$class;
		// 0 = all classes
		$cw = ($class == 0) ? "" : "AND class = $class";
		$now = tt_sqlq(get_date_time());
		$classtxt = ($class == 0) ? tt_t("ACP_ALL_CLASSES_LC", "all the classes") : tt_t("ACP_YOUR_CLASS_LC", "your class");

		if (!empty($_POST['removeallinvites'])) {
			if (!empty($_POST['sendpmremoveallinvites'])) {
				$subject = tt_sqlq(sprintf(tt_t("ACP_INV_PM_REMOVED_ALL_SUBJ", "Invites removed from %s."), $classtxt));
				$msg     = tt_sqlq(sprintf(tt_t("ACP_INV_PM_REMOVED_ALL", "We have [b]removed[/b] the invites from %s."), $classtxt));
				SQL_Query_exec("INSERT INTO messages (sender, receiver, msg, added, subject) SELECT 0, id, $msg, $now, $subject FROM users WHERE enabled = 'yes' AND status = 'confirmed' $cw");
			}
			SQL_Query_exec("UPDATE users SET invites = 0 WHERE enabled = 'yes' AND status = 'confirmed' $cw");
		} elseif (($toadd = (int)($_POST['inviteadd'] ?? 0)) > 0) {
			$toadd = min($toadd, 1000);
			SQL_Query_exec("UPDATE users SET invites = invites + $toadd WHERE enabled = 'yes' AND status = 'confirmed' $cw");
			if (!empty($_POST['sendpm'])) {
				$subject = tt_sqlq(tt_t("ACP_INV_PM_ADDED_SUBJ", "Invite(s) added."));
				$msg     = tt_sqlq(sprintf(tt_t("ACP_INV_PM_ADDED", "We have [b]added[/b] [u][b]%s[/b][/u] invite(s) to your class."), number_format($toadd)));
				SQL_Query_exec("INSERT INTO messages (sender, receiver, msg, added, subject) SELECT 0, id, $msg, $now, $subject FROM users WHERE enabled = 'yes' AND status = 'confirmed' $cw");
			}
		} elseif (($toremove = (int)($_POST['inviteremove'] ?? 0)) > 0) {
			SQL_Query_exec("UPDATE users SET invites = GREATEST(CAST(invites AS SIGNED) - $toremove, 0) WHERE enabled = 'yes' AND status = 'confirmed' $cw");
			if (!empty($_POST['sendpm'])) {
				$subject = tt_sqlq(tt_t("ACP_INV_PM_REMOVED_SUBJ", "Invite(s) removed."));
				$msg     = tt_sqlq(sprintf(tt_t("ACP_INV_PM_REMOVED", "We have [b]removed[/b] [b][u]%s[/u][/b] invite(s) from your class."), number_format($toremove)));
				SQL_Query_exec("INSERT INTO messages (sender, receiver, msg, added, subject) SELECT 0, id, $msg, $now, $subject FROM users WHERE enabled = 'yes' AND status = 'confirmed' $cw");
			}
		} else {
			show_error_msg(T_("ERROR"), tt_t("ACP_SELECT_SOMETHING", "Please select something.") . " [<a href='admincp.php?action=invites'>" . T_("GO_BACK") . "</a>]", 1);
		}
		write_log(tt_h($CURUSER["username"]) . " has changed Invites for class " . ($class == 0 ? "all" : $class));
		tt_redirect("admincp.php?action=invites", tt_t("UPDATE_COMPLETED", "Update completed."), "success");
	}

	// the old page printed the header twice and had the class names hard coded
	admin_stdhead(T_("INVITES_MANAGER"));
	begin_frame(T_("INVITES_MANAGER"));
	?>
	<div align="center">
		<p><b><?php echo tt_t("ACP_INV_TITLE", "Update the invites of the members"); ?></b></p>
		<form method="post" action="admincp.php?action=invites">
			<table width="60%" border="0" cellpadding="5" cellspacing="5">
				<tr><td colspan="2" align="center"><b><?php echo tt_t("ACP_SELECT_CLASS_TITLE", "Select class"); ?>:</b></td></tr>
				<tr>
					<td colspan="2">
						<div class="acp-chips">
							<label class="acp-chip"><input type="radio" name="class" value="0" /><span class="acp-chip-body"><span class="acp-chip-name acp-info"><?php echo tt_t("ACP_ALL_CLASSES", "All classes"); ?></span></span></label>
							<?php foreach (classlist() as $g): ?>
							<label class="acp-chip"><input type="radio" name="class" value="<?php echo (int)$g["group_id"]; ?>" /><span class="acp-chip-body"><span class="acp-chip-name"><?php echo tt_h($g["level"]); ?></span></span></label>
							<?php endforeach; ?>
						</div>
					</td>
				</tr>
				<tr>
					<td>
						<table border="0" align="center" cellpadding="5" cellspacing="2">
							<tr>
								<td><b><?php echo tt_t("ACP_INV_ADD", "Number of invites to ADD"); ?></b>:</td>
								<td align="right"><?php echo acp_num_input('inviteadd', '', 0, 1000); ?></td>
							</tr>
							<tr>
								<td><b><?php echo tt_t("ACP_INV_REMOVE", "Number of invites to REMOVE"); ?></b>:</td>
								<td align="right"><?php echo acp_num_input('inviteremove', '', 0, 1000); ?></td>
							</tr>
						</table>
					</td>
				</tr>
				<tr>
					<td>
						<table border="0" align="center" cellpadding="5" cellspacing="2">
							<tr>
								<td><input type="submit" value="<?php echo tt_h(T_("UPDATE")); ?>" class="button" /></td>
								<td><label><b><?php echo tt_t("ACP_SEND_PMS", "Send PMs"); ?></b>: <input type="checkbox" name="sendpm" /></label></td>
							</tr>
							<tr>
								<td><input type="submit" value="<?php echo tt_h(tt_t("ACP_INV_REMOVE_ALL", "Remove all invites")); ?>" class="btnInput" name="removeallinvites"<?php echo acp_confirm(tt_t("ACP_CONFIRM_REMOVE_INVITES", "Remove ALL invites of the selected class?")); ?> /></td>
								<td><label><b><?php echo tt_t("ACP_SEND_PMS", "Send PMs"); ?></b>: <input type="checkbox" name="sendpmremoveallinvites" /></label></td>
							</tr>
						</table>
					</td>
				</tr>
			</table>
		</form>
	</div>
	<?php
	end_frame();
	stdfoot();
	die;
}
#======================================================================
# END Invites
#======================================================================#


#======================================================================#
#  Start List of Searched Words
#======================================================================#
if ($action == "searched") {
	$sw_can_delete = (get_user_class() >= (int)tt_cfg('SEARCHED_DELETE_CLASS', 10));

	if ($do == "del") {
		acp_need_post();
		if (!$sw_can_delete)
			acp_deny();
		if (!empty($_POST["delall"])) {
			SQL_Query_exec("DELETE FROM `searched_words`");
		} else {
			$ids = acp_int_list($_POST["del"] ?? array());
			if (!$ids)
				show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED"), 1);
			SQL_Query_exec("DELETE FROM `searched_words` WHERE `id` IN (" . implode(",", $ids) . ")");
		}
		tt_redirect("admincp.php?action=searched", tt_t("ENTRIES_DELETED", "Entries deleted."), "success");
	}

	admin_stdhead(T_("SEARCHED_WORDS"));
	begin_frame(T_("SEARCHED_WORDS"));

	$count = admin_row_count("searched_words");

	$perpage = 50;
	list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "admincp.php?action=searched&amp;");

	$resultw = SQL_Query_exec("SELECT s.*, u.username FROM searched_words s LEFT JOIN users u ON u.id = s.searched_by ORDER BY s.searched_at DESC $limit");

	if (admin_num_rows($resultw) != 0) {
		if ($count > $perpage)
			print($pagertop);

		echo '<form id="searched" method="post" action="admincp.php?action=searched&amp;do=del">';
		echo '<table class="table_table" border="0" cellspacing="0" cellpadding="4" align="center">';
		echo '<tr>';
		if ($sw_can_delete)
			echo '<td class="table_head"><input type="checkbox" name="checkall" onclick="checkAll(this.form.id);" /></td>';
		echo '<td class="table_head"><b>' . T_("SEARCHED_BY") . '</b></td>';
		echo '<td class="table_head"><b>' . T_("SEARCHED_AT") . '</b></td>';
		echo '<td class="table_head"><b>' . T_("TEXT") . '</b></td>';
		echo '</tr>';

		while ($row = admin_fetch_assoc($resultw)) {
			echo '<tr>';
			if ($sw_can_delete)
				echo '<td class="table_col2"><input type="checkbox" name="del[]" value="' . (int)$row["id"] . '" /></td>';
			echo '<td class="table_col1">' . acp_user_link($row['searched_by'], (string)$row['username']) . '</td>';
			echo '<td class="table_col2">' . acp_date($row['searched_at']) . '</td>';
			// the search words are typed by users -> escaped (stored XSS in the admin panel before)
			echo '<td class="table_col1">' . tt_h($row['text'] ?? '') . '</td>';
			echo '</tr>';
		}

		if ($sw_can_delete) {
			echo '<tr><td class="table_head" colspan="4" align="right">';
			echo "<input type='submit' value='" . tt_h(tt_t("ACP_DELETE_CHECKED", "Delete checked")) . "' /> ";
			echo "<input type='submit' value='" . tt_h(tt_t("ACP_DELETE_ALL_RESULTS", "Delete all results")) . "' name='delall'" . acp_confirm(tt_t("ACP_CONFIRM_DELETE_ALL", "Delete everything?")) . " />";
			echo '</td></tr>';
		}

		echo '</table>';
		echo '</form>';

		if ($count > $perpage) print($pagerbottom); else print("<br />");
	} else {
		print(acp_note("<b>" . T_("NOTHING_FOUND") . "</b>"));
	}

	end_frame();
	stdfoot();
	die;
}
#======================================================================#
# End List of Searched Words
#======================================================================#


#======================================================================#
# Global Theme Changer
#======================================================================#
if ($action == "globaltheme") {

	if ($do == "save_settings") {
		acp_need_post();
		$stylesheet = (int)($_POST["stylesheet"] ?? 0);
		if (!is_valid_id($stylesheet) || admin_row_count("stylesheets", "WHERE id = $stylesheet") != 1)
			show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);
		SQL_Query_exec("UPDATE users SET stylesheet = $stylesheet");
		write_log("Global theme changed to ID $stylesheet by " . tt_h($CURUSER["username"]));
		tt_redirect("admincp.php?action=globaltheme", tt_t("ACP_THEME_CHANGED", "Theme changed."), "success");
	}

	admin_stdhead(T_("HEADERGLOBAL_THEME"));

	begin_frame(T_("SET_ALL_USER_THEMES"));
	?>
	<br />
	<center><?php echo T_("THEME_TEXT"); ?></center>
	<br />

	<form method="post" action="admincp.php">
	<input type="hidden" name="action" value="globaltheme" />
	<input type="hidden" name="do" value="save_settings" />
	<table class="f-border" cellspacing="0" cellpadding="5" width="100%" align="center">
	<?php
	$stylesheets = "";
	$ss_r = SQL_Query_exec("SELECT id, name FROM stylesheets ORDER BY name");
	while ($ss_a = admin_fetch_assoc($ss_r))
		$stylesheets .= "<option value='" . (int)$ss_a["id"] . "'" . ((int)$ss_a["id"] == (int)$CURUSER["stylesheet"] ? " selected='selected'" : "") . ">" . tt_h($ss_a["name"]) . "</option>\n";
	print("<tr><td align='center'>" . T_("CHANGE_ALL_USER_THEME") . ": <select name='stylesheet'>\n$stylesheets\n</select></td></tr>");
	?>
	<tr><td colspan="2" align="center"><input type="submit" value="<?php echo tt_h(T_("YESTHEMECHANGE")); ?>"<?php echo acp_confirm(tt_t("ACP_CONFIRM_GLOBAL_THEME", "Change the theme of ALL members?")); ?> /></td></tr>
	</table></form>

	<?php
	end_frame();
	stdfoot();
	die;
}
#=============================================================#
# END Global Theme Changer
#=============================================================#

// unknown action
show_error_msg(T_("ERROR"), tt_t("ACP_UNKNOWN_ACTION", "Unknown action."), 1);
?>
