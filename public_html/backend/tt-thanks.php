<?php
#================================#
#       TorrentTrader 3.00       #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#

if (defined('TT_THANKS_LOADED'))
	return;
define('TT_THANKS_LOADED', 1);

/** True when the thanks table exists (checked once per request). */
function tt_thanks_ready() {
	static $ok = null;
	if ($ok === null) {
		$r = SQL_Query_exec("SHOW TABLES LIKE 'thanks'");
		$ok = ($r && mysqli_num_rows($r) > 0);
	}
	return $ok;
}

/** Has member $uid said thanks for torrent $tid? */
function tt_thanks_has($tid, $uid) {
	if (!tt_thanks_ready() || (int)$uid <= 0)
		return false;
	$r = SQL_Query_exec("SELECT 1 FROM thanks WHERE torrent = " . (int)$tid . " AND userid = " . (int)$uid . " LIMIT 1");
	return ($r && mysqli_num_rows($r) > 0);
}

/** Saves the thanks (only once per member and torrent). Returns true if it is saved now or was saved before. */
function tt_thanks_add($tid, $uid) {
	if (!tt_thanks_ready() || (int)$uid <= 0 || (int)$tid <= 0)
		return false;
	SQL_Query_exec("INSERT IGNORE INTO thanks (torrent, userid, added) VALUES (" . (int)$tid . ", " . (int)$uid . ", '" . get_date_time() . "')");
	return true;
}

/** Number of thanks for a torrent. */
function tt_thanks_count($tid) {
	if (!tt_thanks_ready())
		return 0;
	$r = SQL_Query_exec("SELECT COUNT(*) FROM thanks WHERE torrent = " . (int)$tid);
	return $r ? (int)mysqli_fetch_row($r)[0] : 0;
}

/** Last $limit members who said thanks: array of [id, username], newest first. */
function tt_thanks_list($tid, $limit = 30) {
	$out = array();
	if (!tt_thanks_ready())
		return $out;
	$r = SQL_Query_exec("SELECT u.id, u.username FROM thanks t JOIN users u ON u.id = t.userid WHERE t.torrent = " . (int)$tid . " ORDER BY t.id DESC LIMIT " . max(1, (int)$limit));
	while ($r && ($a = mysqli_fetch_assoc($r)))
		$out[] = $a;
	return $out;
}

/** True when this member does not need to say thanks (uploader, staff). */
function tt_thanks_exempt($owner) {
	global $CURUSER;
	if (empty($CURUSER['id']))
		return false;
	return (int)$CURUSER['id'] === (int)$owner || ($CURUSER['edit_torrents'] ?? 'no') === 'yes';
}

/**
 * May the current member download torrent $tid?
 * $via_passkey: the member was found by the passkey (RSS / client), not by the login cookie.
 */
function tt_download_allowed($tid, $owner, $via_passkey = false) {
	global $CURUSER, $site_config;
	if (isset($site_config['THANKS_REQUIRED']) && !$site_config['THANKS_REQUIRED'])
		return true;
	if ($via_passkey && ($site_config['THANKS_RSS_FREE'] ?? true))
		return true;
	if (!tt_thanks_ready() || empty($CURUSER['id']))
		return true;   // no table yet / guests are handled by MEMBERSONLY
	return tt_thanks_exempt($owner) || tt_thanks_has($tid, $CURUSER['id']);
}
