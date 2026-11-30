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
#  Changes (27.11.2026):
#   - Hit & Run: a member with HNR_MAX or more Hit & Runs can not take the
#     .torrent of a local torrent (external torrents and own uploads stay
#     allowed); the page explains how to fix it, with a link to the snatch
#     list and to the seed bonus shop
#   - passkey login (RSS): only a 32 character passkey is accepted
#   - error texts were in Bulgarian -> translated (tt_t, English fallback)
#   - the file name in Content-Disposition is cleaned (no quotes / line breaks)
#   - FIX: the browser showed the torrent as text - flush() sent the default
#     text/html headers before the download headers; now all output buffers
#     are dropped first and the headers are sent once (tt_dl_send_headers)
#   - "Thanks before download" (backend/tt-thanks.php): without thanks the
#     member is sent back to the torrent page; passkey (RSS) downloads are free
#

require_once("backend/functions.php");
require_once("backend/tt-thanks.php");
dbconn();

// notice/warning 
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);

$tt_via_passkey = false;
if (isset($_GET["passkey"]) && is_string($_GET["passkey"]) && preg_match('/^[0-9a-f]{32}$/i', $_GET["passkey"])) {
    $tt_via_passkey = true;
    $CURUSER = mysqli_fetch_assoc(SQL_Query_exec(
        "SELECT * FROM users 
         INNER JOIN groups 
         ON users.class = groups.group_id 
         WHERE passkey = " . sqlesc($_GET["passkey"]) . " 
         AND enabled = 'yes' 
         AND status = 'confirmed'"
    ));
}

// check permissions
if (!empty($site_config["MEMBERSONLY"])) {
    loggedinonly();
    if (($CURUSER['can_download'] ?? 'no') === "no") {
        show_error_msg(T_("ERROR"), T_("NO_PERMISSION_TO_DOWNLOAD"), 1);
        exit;
    }
}

$id = (int)($_GET["id"] ?? 0);
if (!$id) {
    show_error_msg(T_("ID_NOT_FOUND"), T_("ID_NOT_FOUND_MSG_DL"), 1);
    exit;
}

$res = SQL_Query_exec("SELECT filename, banned, external, announce, owner FROM torrents WHERE id = " . intval($id));
$row = $res ? mysqli_fetch_assoc($res) : null;

if (!$row) {
    show_error_msg(T_("FILE_NOT_FOUND"), T_("ID_NOT_FOUND"), 1);
    exit;
}
if ($row["banned"] === "yes") {
    show_error_msg(T_("ERROR"), T_("BANNED_TORRENT"), 1);
    exit;
}

// thanks before download (the uploader and staff are exempt)
if (!tt_download_allowed($id, (int)$row["owner"], $tt_via_passkey)) {
    header("Location: torrents-details.php?id=" . (int)$id . "&needthanks=1");
    exit;
}

// Hit & Run: too many -> no new local downloads (see backend/extras.php, section 6)
if (!empty($CURUSER['id']) && $row["external"] !== 'yes' && (int)$row["owner"] !== (int)$CURUSER['id']
	&& function_exists('tt_hnr_blocked') && tt_hnr_blocked($CURUSER['id'])) {
	$hc = tt_hnr_cfg();
	$msg = sprintf(tt_t("HNRX_DL_BLOCKED", "You can not download new torrents because you have %s Hit & Runs (limit: %s)."), tt_hnr_count($CURUSER['id']), $hc['max'])
		. "<br /><br />" . sprintf(tt_t("HNRX_DL_HOWTO", "Seed them back: every torrent needs %s hours of seeding or an upload as big as the torrent. The Hit & Run is then removed automatically."), $hc['hours'])
		. "<br /><br /><a class='tt-btn tt-btn-primary' href='snatched.php?status=hnr'><i class='fa-solid fa-person-running'></i> " . tt_t("HNRX_MY_HNR", "My Hit & Runs") . "</a> ";
	if (tt_page_exists('seedbonus'))
		$msg .= "<a class='tt-btn' href='seedbonus.php'><i class='fa-solid fa-coins'></i> " . tt_t("HNRX_BUY_OFF", "Remove with seed bonus") . "</a>";
	show_error_msg(T_("ERROR"), $msg, 1);
	exit;
}

$torrent_dir = $site_config["torrent_dir"] ?? '';
$fn = "$torrent_dir/$id.torrent";

if (!is_file($fn)) {
    show_error_msg(T_("FILE_NOT_FOUND"), T_("FILE_NOT_FILE"), 1);
    exit;
}
if (!is_readable($fn)) {
    show_error_msg(T_("FILE_NOT_FOUND"), T_("FILE_UNREADABLE"), 1);
    exit;
}

$name = $row['filename'];
$friendlyname = str_replace(".torrent", "", $name);
$propername = str_replace(" ", "_", $friendlyname);
$name = ($site_config["SITENAME"] ?? 'SiteName') . "-$propername.torrent";
$name = str_replace(array('"', "\r", "\n", "\\", "/"), '_', $name);   // safe for the Content-Disposition header

SQL_Query_exec("UPDATE torrents SET hits = hits + 1 WHERE id = $id");

require_once("backend/BEncode.php");
require_once("backend/BDecode.php");

if (!empty($site_config["MEMBERSONLY"])) {
    if (strlen($CURUSER['passkey'] ?? '') !== 32) {
        $rand = array_sum(explode(" ", microtime()));
        $CURUSER['passkey'] = md5($CURUSER['username'] . $rand . $CURUSER['secret'] . ($rand * mt_rand()));
        SQL_Query_exec("UPDATE users SET passkey='" . $CURUSER['passkey'] . "' WHERE id=" . intval($CURUSER['id']));
    }
}

/**
 * Drops every output buffer (gzip, CSRF filter, page buffer) and sends the
 * download headers. Before, flush() was called first: it sent the default
 * "text/html" headers at once, so the browser showed the torrent as text.
 */
function tt_dl_send_headers($name, $length) {
    // called through torrents-download.php: that wrapper catches the output
    // and sends its own headers - leave its buffer alone
    if (defined('TT_DL_WRAPPER'))
        return;
    while (ob_get_level() > 0) {
        if (!@ob_end_clean())
            break;
    }
    @ini_set('zlib.output_compression', '0');
    if (headers_sent($file, $line)) {
        error_log("download.php: headers already sent in $file:$line");
        return;
    }
    header_remove('Content-Encoding');
    header_remove('Vary');
    header('Content-Type: application/x-bittorrent');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . (int)$length);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');
}

// --- send the torrent (local torrents get the personal announce URL) ---
if ($row["external"] !== 'yes' && !empty($site_config["MEMBERSONLY"])) {
    $raw = file_get_contents($fn);

    if ($raw === false || strlen($raw) < 16) {
        show_error_msg(T_("ERROR"), tt_t("DL_TORRENT_EMPTY", "The torrent file is empty or can not be read."), 1);
        exit;
    }

    // fail-safe: HTML instead of a torrent (an include printed something)
    if ($raw[0] === '<') {
        show_error_msg(T_("ERROR"), tt_t("DL_TORRENT_HTML", "HTML was returned instead of a .torrent file. Check the include files and turn off display_errors."), 1);
        exit;
    }

    $dict = BDecode($raw);
    if (!is_array($dict)) {
        show_error_msg(T_("ERROR"), tt_t("DL_TORRENT_DECODE", "The .torrent file could not be decoded."), 1);
        exit;
    }

    $dict['announce'] = sprintf($site_config["PASSKEYURL"], $CURUSER["passkey"]);
    unset($dict['announce-list']);

    $data = BEncode($dict);
    if ($data === false || strlen($data) < 16) {
        show_error_msg(T_("ERROR"), tt_t("DL_TORRENT_ENCODE", "The .torrent file could not be created."), 1);
        exit;
    }

    tt_dl_send_headers($name, strlen($data));
    echo $data;
} else {
    tt_dl_send_headers($name, filesize($fn));
    readfile($fn);
}

mysqli_close($GLOBALS["DBconnector"]);
exit;
?>
