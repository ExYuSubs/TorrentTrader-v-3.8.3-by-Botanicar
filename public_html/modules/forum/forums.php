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
#  modules/forum/forums.php - forum, version 2 (28.11.2026), part 1 of 3
#
#  New look (XenForo-like): category blocks with forum icons, sub-forums,
#  thread prefixes, user cards beside every post, side column with forum
#  statistics, members online and the latest posts. Everything (CSS, editor
#  JavaScript) is in this file; colours come from the site theme
#  (dark and light mode).
#
#  Security (compared with the old file):
#   - EVERY action that changes data is a POST with the site CSRF token
#     (tt_csrf_require); before, lock / sticky / catch-up were plain links
#   - read access is checked everywhere a post can be reached: topic view,
#     "go to post", quote, search, unread list, latest posts, preview of a
#     quote - a member never sees posts of a forum his class can not read
#   - write access: class (minclasswrite), not forum-banned, topic not
#     locked (staff can still answer)
#   - flood protection: FORUM_POST_INTERVAL seconds between two posts
#   - BBCode through format_comment() (escapes everything first) plus the
#     forum tags; every link / picture address that is not http(s), a site
#     path or an anchor is removed (no javascript: or data:)
#   - deleting is "soft": a deleted post or topic is hidden, staff can see
#     and restore it; only staff with delete_forum can remove a topic for
#     good; every moderator action is written to the site log
#   - every edit keeps the old text (forum_post_history), staff and the
#     author can look at the history
#   - all ids are cast to int, all text goes through sqlesc() / tt_h()
#
#  Needs: sql/forum_v2_install.sql (new columns and tables). Settings in
#  config.php (defaults in brackets): FORUM_TOPICS_PER_PAGE (20),
#  FORUM_POSTS_PER_PAGE (15), FORUM_POST_INTERVAL (15), FORUM_MAX_SUBJECT
#  (100), FORUM_MAX_BODY (65000), FORUM_EDIT_MINUTES (0 = authors can always
#  edit), FORUM_UNREAD_DAYS (30), FORUM_ONLINE_MINUTES (15)
#
#  Part 2 (sql/forum_v2_part2.sql): reactions, watched topics, alerts (bell),
#  @mentions, multi-quote, best answer.
#  Part 3: inline moderation - tick topics (move, merge, lock, stick, delete,
#  restore) or posts (split into a new topic, move to another topic, delete,
#  restore); forum administration in modules/admin/forum-manager.php.
#

require_once("backend/functions.php");
if (is_file("backend/smilies.php"))
	require_once("backend/smilies.php");
dbconn();

// forum phrases: languages/<language>_forum.php (falls back to English)
$fx_lang = 'languages/' . basename((string)($GLOBALS['LANGUAGE'] ?? 'english.php'), '.php') . '_forum.php';
if (!is_file($fx_lang))
	$fx_lang = 'languages/english_forum.php';
if (is_file($fx_lang)) {
	$fx_phrases = include $fx_lang;
	if (is_array($fx_phrases))
		$GLOBALS['LANG'] = (isset($GLOBALS['LANG']) && is_array($GLOBALS['LANG']) ? $GLOBALS['LANG'] : array()) + $fx_phrases;
}

if (empty($site_config["FORUMS_GUESTREAD"]))
	loggedinonly();

/* =====================================================================
   1. SETTINGS AND SMALL HELPERS
   ===================================================================== */

$CURUSER = (isset($CURUSER) && is_array($CURUSER)) ? $CURUSER : array();
$fx_uid  = (int)($CURUSER["id"] ?? 0);
$fx_cls  = $fx_uid ? (int)get_user_class() : 0;
$fx_mod_edit = (($CURUSER["edit_forum"] ?? "no") === "yes");
$fx_mod_del  = (($CURUSER["delete_forum"] ?? "no") === "yes");
$fx_mod  = ($fx_mod_edit || $fx_mod_del);

$FX = array(
	'tpp'      => max(5, (int)tt_cfg('FORUM_TOPICS_PER_PAGE', 20)),
	'ppp'      => max(5, (int)tt_cfg('FORUM_POSTS_PER_PAGE', 15)),
	'interval' => max(0, (int)tt_cfg('FORUM_POST_INTERVAL', 15)),
	'subject'  => min(120, max(10, (int)tt_cfg('FORUM_MAX_SUBJECT', 100))),
	'body'     => max(100, (int)tt_cfg('FORUM_MAX_BODY', 65000)),
	'editmin'  => max(0, (int)tt_cfg('FORUM_EDIT_MINUTES', 0)),
	'unread'   => max(1, (int)tt_cfg('FORUM_UNREAD_DAYS', 30)),
	'online'   => max(1, (int)tt_cfg('FORUM_ONLINE_MINUTES', 15)),
);

$fx_p2 = false;   // set after the install check

function fx_h($s) { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function fx_t($k, $en) { return tt_t($k, $en); }

function fx_forum_url($id, $page = 1, $extra = '') { return "forums.php?action=viewforum&amp;forumid=" . (int)$id . ((int)$page > 1 ? "&amp;page=" . (int)$page : "") . $extra; }
function fx_topic_url($id, $page = 1, $anchor = '') { return "forums.php?action=viewtopic&amp;topicid=" . (int)$id . ($page === 'last' ? "&amp;page=last" : ((int)$page > 1 ? "&amp;page=" . (int)$page : "")) . ($anchor !== '' ? "#" . $anchor : ""); }
function fx_post_url($id) { return "forums.php?action=findpost&amp;postid=" . (int)$id; }
function fx_user_url($id) { return "account-details.php?id=" . (int)$id; }

function fx_redirect($url) {
	header("Location: " . str_replace('&amp;', '&', $url));
	exit;
}

function fx_row($sql) { $r = SQL_Query_exec($sql); return ($r && ($a = mysqli_fetch_assoc($r))) ? $a : null; }
function fx_val($sql, $def = 0) { $r = SQL_Query_exec($sql); return ($r && ($a = mysqli_fetch_row($r))) ? $a[0] : $def; }
function fx_rows($sql) { $o = array(); $r = SQL_Query_exec($sql); while ($r && ($a = mysqli_fetch_assoc($r))) $o[] = $a; return $o; }

/** Error page in the forum look. */
function fx_error($text, $title = '') {
	stdhead($title !== '' ? $title : fx_t("ERROR", "Error"));
	begin_frame(fx_h($title !== '' ? $title : fx_t("ERROR", "Error")));
	fx_assets();
	echo "<div class='fx'><div class='fx-note is-err'><i class='fa-solid fa-triangle-exclamation'></i><div>$text</div></div>"
		. "<p><a class='fx-btn' href='forums.php'><i class='fa-solid fa-arrow-left'></i> " . fx_t("FRM_BACK_FORUM", "Back to the forum") . "</a></p></div>";
	end_frame();
	stdfoot();
	exit;
}

/** A date as "2 hours ago" (last 7 days) or "28.11.2026 10:12" in the member's time zone. */
function fx_date($dt, $short = false) {
	$dt = (string)$dt;
	if ($dt === '' || strncmp($dt, '0000-00-00', 10) === 0)
		return '---';
	$ts = sql_timestamp_to_unix_timestamp($dt);
	$local = strtotime(utc_to_tz($dt));
	$full = date("d.m.Y H:i", $local);
	if (gmtime() - $ts < 7 * 86400 && gmtime() >= $ts)
		return "<time title='" . fx_h($full) . "'>" . fx_h(sprintf(fx_t("FRM_AGO", "%s ago"), get_elapsed_time($ts))) . "</time>";
	return "<time>" . fx_h($short ? date("d.m.Y", $local) : $full) . "</time>";
}

/** Colour of a user class (config.php / Site settings), 'var(--link)' when unknown. */
function fx_class_color($cls) {
	global $site_config;
	$keys = array(1 => 'user_color', 2 => 'power_user_color', 3 => 'vip_color', 4 => 'uploader_color', 5 => 'moderator_color',
		6 => 'super_moderator_color', 7 => 'administrator_color', 8 => 'siteowner_color', 9 => 'system_color');
	$c = (string)($site_config[$keys[(int)$cls] ?? ''] ?? '');
	return preg_match('/^(#[0-9a-fA-F]{3,6}|[a-zA-Z]{3,20})$/', $c) ? $c : 'var(--link)';
}

/** Member name as a link in the class colour (or "Deleted account"). */
function fx_user($u, $id = 0) {
	if (!$u || empty($u['username']))
		return "<span class='fx-muted'>" . fx_t("FRM_DELETED_USER", "Deleted account") . "</span>";
	return "<a class='fx-uname' href='" . fx_user_url($u['id']) . "' style='color:" . fx_class_color($u['class'] ?? 0) . "'>" . fx_h($u['username']) . "</a>";
}

/** Several members in one query (id => row). */
function fx_users(array $ids) {
	$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
	$out = array();
	if (!$ids)
		return $out;
	foreach (fx_rows("SELECT id, username, class, avatar, title, added, last_access, uploaded, downloaded, signature, donated, warned, privacy FROM users WHERE id IN (" . implode(",", $ids) . ")") as $r)
		$out[(int)$r['id']] = $r;
	return $out;
}

/** Number of (not deleted) forum posts of several members (id => count). */
function fx_post_counts(array $ids) {
	$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
	$out = array();
	if (!$ids)
		return $out;
	foreach (fx_rows("SELECT userid, COUNT(*) AS n FROM forum_posts WHERE userid IN (" . implode(",", $ids) . ") AND deleted = 'no' GROUP BY userid") as $r)
		$out[(int)$r['userid']] = (int)$r['n'];
	return $out;
}

/** Prefixes (id => row). */
function fx_prefixes() {
	static $p = null;
	if ($p === null) {
		$p = array();
		foreach (fx_rows("SELECT * FROM forum_prefixes ORDER BY sort, id") as $r)
			$p[(int)$r['id']] = $r;
	}
	return $p;
}

/** The prefix pill of a topic ('' when none). */
function fx_prefix($id) {
	$p = fx_prefixes();
	if (!$id || !isset($p[$id]))
		return '';
	$lang = strtolower((string)($GLOBALS['CURUSER']['language'] ?? ''));
	$name = ($p[$id]['name_bs'] !== '' && fx_is_bosnian()) ? $p[$id]['name_bs'] : $p[$id]['name_en'];
	$c = preg_match('/^#[0-9a-f]{6}$/i', $p[$id]['color']) ? $p[$id]['color'] : '#4c9be8';
	return "<span class='fx-prefix' style='--c:$c'>" . fx_h($name) . "</span>";
}

/** True when the member reads the site in Bosnian (for prefix names). */
function fx_is_bosnian() {
	static $bs = null;
	if ($bs === null)
		$bs = (fx_t("FRM_LANG_CODE", "en") === "bs");
	return $bs;
}

/** Avatar (site helper). */
function fx_avatar($u, $size = 'sm') {
	return tt_avatar($u['avatar'] ?? '', $u['username'] ?? '', $size);
}

/* =====================================================================
   2. PERMISSIONS
   ===================================================================== */

/** All forums (id => row) with category name, cached. */
function fx_forums() {
	static $f = null;
	if ($f === null) {
		$f = array();
		foreach (fx_rows("SELECT f.*, c.name AS catname, c.sort AS catsort FROM forum_forums f LEFT JOIN forumcats c ON c.id = f.category ORDER BY c.sort, c.id, f.sort, f.id") as $r)
			$f[(int)$r['id']] = $r;
	}
	return $f;
}

function fx_forum($id) { $f = fx_forums(); return $f[(int)$id] ?? null; }

/** May the current member read this forum? */
function fx_can_read($f) {
	global $fx_uid, $fx_cls, $site_config;
	if (!$f)
		return false;
	if (!$fx_uid)
		return !empty($site_config["FORUMS_GUESTREAD"]) && ($f['guest_read'] ?? 'no') === 'yes';
	return $fx_cls >= (int)$f['minclassread'];
}

/** May the current member start topics / answer in this forum? */
function fx_can_write($f) {
	global $fx_uid, $fx_cls, $CURUSER;
	return $f && $fx_uid && $fx_cls >= (int)$f['minclasswrite'] && ($CURUSER['forumbanned'] ?? 'no') !== 'yes' && fx_can_read($f);
}

/** Ids of all forums the member can read (for search, unread, latest posts). */
function fx_readable_ids() {
	static $ids = null;
	if ($ids === null) {
		$ids = array();
		foreach (fx_forums() as $id => $f)
			if (fx_can_read($f)) $ids[] = (int)$id;
	}
	return $ids;
}

/** May the member edit this post? Staff always; the author within FORUM_EDIT_MINUTES (0 = always), not in a locked topic. */
function fx_can_edit_post($p, $t) {
	global $fx_uid, $fx_mod_edit, $FX;
	if ($fx_mod_edit)
		return true;
	if (!$fx_uid || (int)$p['userid'] !== $fx_uid || $p['deleted'] === 'yes' || $t['locked'] === 'yes')
		return false;
	return $FX['editmin'] === 0 || (gmtime() - sql_timestamp_to_unix_timestamp($p['added'])) <= $FX['editmin'] * 60;
}

/** Loads a topic with its forum and stops when the member may not read it. */
function fx_topic_or_stop($tid) {
	global $fx_mod;
	$t = fx_row("SELECT * FROM forum_topics WHERE id = " . (int)$tid);
	if (!$t || ($t['deleted'] === 'yes' && !$fx_mod))
		fx_error(fx_t("FRM_TOPIC_NOT_FOUND", "This topic does not exist."));
	$f = fx_forum($t['forumid']);
	if (!fx_can_read($f))
		fx_error(fx_t("FRM_NO_ACCESS", "You do not have access to this forum."));
	return array($t, $f);
}

/* =====================================================================
   3. BBCODE, READ MARKS, TOPIC COUNTERS
   ===================================================================== */

/** Post text to HTML: format_comment() (escapes everything) + forum tags + safe links only. */
function fx_format($text) {
	// quotes become control-character markers first, so format_comment() does not draw its old table
	$text = preg_replace('~\[quote=([^\]\x00-\x1F]{1,40})\]~i', "\x02q\x03$1\x02", (string)$text);
	$text = preg_replace('~\[quote\]~i', "\x02q\x02", $text);
	$text = preg_replace('~\[/quote\]~i', "\x02/q\x02", $text);
	$h = format_comment($text);
	$open = preg_match_all('~\x02q[\x02\x03]~', $h);
	$close = substr_count($h, "\x02/q\x02");
	if ($open === $close && $open > 0) {
		$h = preg_replace('~\x02q\x03([^\x02]*)\x02~', "<blockquote class='fx-quote'><div class='fx-quote-by'><i class='fa-solid fa-quote-left'></i> $1 " . fx_h(fx_t("FRM_WROTE", "wrote:")) . "</div>", $h);
		$h = str_replace(array("\x02q\x02", "\x02/q\x02"), array("<blockquote class='fx-quote'>", "</blockquote>"), $h);
	}
	$h = preg_replace('~\x02/?q(\x03[^\x02]*)?\x02~', '', $h);   // unbalanced markers are dropped
	$url = '(https?://[^\s"\'<>\[\]]+)';
	$rules = array(
		'~\[code\](.*?)\[/code\]~is' => "<pre class='fx-code'>$1</pre>",
		'~\[img=(\d{1,4})x(\d{1,4})\]\s*' . $url . '\s*\[/img\]~i' => "<img src='$3' width='$1' height='$2' alt='' loading='lazy'>",
		'~\[img\]\s*' . $url . '\s*\[/img\]~i' => "<img src='$1' alt='' loading='lazy'>",
		'~\[center\](.*?)\[/center\]~is' => "<div style='text-align:center'>$1</div>",
		'~\[right\](.*?)\[/right\]~is' => "<div style='text-align:right'>$1</div>",
		'~\[hr\]~i' => "<hr>",
		'~\[url=' . $url . '\](.*?)\[/url\]~is' => "<a href='$1' target='_blank' rel='noopener nofollow ugc'>$2</a>",
		'~\[url\]' . $url . '\[/url\]~i' => "<a href='$1' target='_blank' rel='noopener nofollow ugc'>$1</a>",
		'~\[color=(#[0-9a-f]{3,6}|[a-z]{3,20})\](.*?)\[/color\]~is' => "<span style='color:$1'>$2</span>",
	);
	for ($i = 0; $i < 4; $i++) {
		$before = $h;
		foreach ($rules as $re => $to)
			$h = preg_replace($re, $to, $h);
		if ($h === $before)
			break;
	}
	$h = preg_replace_callback("~<pre class='fx-code'>(.*?)</pre>~is", function ($m) {
		return "<pre class='fx-code'>" . preg_replace('~<br\s*/?>\s*~i', "\n", trim($m[1])) . "</pre>";
	}, $h);
	$h = fx_link_mentions($h);
	// safety net: only http(s), site paths and anchors in href / src
	$h = preg_replace_callback('~\b(href|src)\s*=\s*(["\'])(.*?)\2~is', function ($m) {
		$v = html_entity_decode($m[3], ENT_QUOTES, 'UTF-8');
		if (preg_match('~^(https?://|/(?!/)|#|[a-z0-9_\-]+\.php)~i', trim($v)))
			return $m[0];
		return $m[1] . "=" . $m[2] . "#" . $m[2];
	}, $h);
	return $h;
}

/** Marks a topic as read up to $postid (only moves forward). */
function fx_mark_read($tid, $postid) {
	global $fx_uid;
	if (!$fx_uid || !$postid)
		return;
	SQL_Query_exec("INSERT INTO forum_readposts (userid, topicid, lastpostread) VALUES ($fx_uid, " . (int)$tid . ", " . (int)$postid . ")
		ON DUPLICATE KEY UPDATE lastpostread = GREATEST(lastpostread, VALUES(lastpostread))");
}

/** SQL condition "topic t is unread" for the current member (needs the joins of fx_unread_join()). */
function fx_unread_sql() {
	global $FX;
	return "((r.lastpostread IS NULL AND lp.added > DATE_SUB(UTC_TIMESTAMP(), INTERVAL {$FX['unread']} DAY)) OR r.lastpostread < t.lastpost)";
}
function fx_unread_join() {
	global $fx_uid;
	return " LEFT JOIN forum_readposts r ON r.topicid = t.id AND r.userid = $fx_uid LEFT JOIN forum_posts lp ON lp.id = t.lastpost ";
}

/** Recalculates the last (not deleted) post of a topic. */
function fx_topic_sync($tid) {
	$last = (int)fx_val("SELECT MAX(id) FROM forum_posts WHERE topicid = " . (int)$tid . " AND deleted = 'no'");
	SQL_Query_exec("UPDATE forum_topics SET lastpost = $last WHERE id = " . (int)$tid);
}

/** Writes a moderator action to the site log. */
function fx_log($what) {
	global $CURUSER;
	write_log("[forum] " . fx_h($CURUSER['username'] ?? '?') . " " . $what);
}

/* =====================================================================
   3b. PART 2: REACTIONS, WATCHED TOPICS, ALERTS, @MENTIONS
   (only active after sql/forum_v2_part2.sql, see $fx_p2)
   ===================================================================== */

/** Reaction types: id => array(emoji, language key, English name). */
function fx_reaction_types() {
	return array(
		1 => array("\u{1F44D}", "FRM_RX_LIKE", "Like"),
		2 => array("\u{2764}\u{FE0F}", "FRM_RX_LOVE", "Love"),
		3 => array("\u{1F602}", "FRM_RX_HAHA", "Haha"),
		4 => array("\u{1F62E}", "FRM_RX_WOW", "Wow"),
		5 => array("\u{1F622}", "FRM_RX_SAD", "Sad"),
		6 => array("\u{1F64F}", "FRM_RX_THANKS", "Thanks"),
	);
}

/** Reactions of several posts: postid => array('counts' => type => n, 'names' => [..], 'total' => n, 'mine' => type) */
function fx_reactions(array $postIds) {
	global $fx_uid;
	$postIds = array_values(array_unique(array_filter(array_map('intval', $postIds))));
	$out = array();
	if (!$postIds)
		return $out;
	foreach (fx_rows("SELECT r.postid, r.userid, r.type, u.username FROM forum_reactions r LEFT JOIN users u ON u.id = r.userid
		WHERE r.postid IN (" . implode(",", $postIds) . ") ORDER BY r.id DESC") as $r) {
		$p = (int)$r['postid'];
		if (!isset($out[$p]))
			$out[$p] = array('counts' => array(), 'names' => array(), 'total' => 0, 'mine' => 0);
		$out[$p]['counts'][(int)$r['type']] = ($out[$p]['counts'][(int)$r['type']] ?? 0) + 1;
		$out[$p]['total']++;
		if ((int)$r['userid'] === $fx_uid)
			$out[$p]['mine'] = (int)$r['type'];
		elseif (count($out[$p]['names']) < 3 && $r['username'] !== null)
			$out[$p]['names'][] = $r['username'];
	}
	return $out;
}

/** The reaction row of one post (summary + button with the picker). */
function fx_reaction_bar($postid, $rx, $canReact) {
	$types = fx_reaction_types();
	$rx = $rx ?: array('counts' => array(), 'names' => array(), 'total' => 0, 'mine' => 0);
	$h = "<div class='fx-rx' id='rx" . (int)$postid . "'>";
	if ($rx['total'] > 0) {
		arsort($rx['counts']);
		$h .= "<span class='fx-rx-sum'><span class='fx-rx-em'>";
		foreach (array_slice(array_keys($rx['counts']), 0, 3) as $t)
			$h .= "<span title='" . fx_h(fx_t($types[$t][1], $types[$t][2]) . ": " . $rx['counts'][$t]) . "'>" . $types[$t][0] . "</span>";
		$h .= "</span>";
		$names = array_map('fx_h', $rx['names']);
		if ($rx['mine'])
			array_unshift($names, fx_t("FRM_RX_YOU", "You"));
		$rest = $rx['total'] - count($names);
		if ($rest > 0)
			$h .= sprintf(fx_t("FRM_RX_AND_OTHERS", "%s and %s others"), implode(", ", $names), $rest);
		else
			$h .= implode(", ", $names);
		$h .= "</span>";
	}
	if ($canReact) {
		$mine = (int)$rx['mine'];
		$h .= "<span class='fx-rx-pick'><button type='button' class='fx-link fx-rx-btn" . ($mine ? " is-on" : "") . "'>"
			. ($mine ? $types[$mine][0] . " " . fx_h(fx_t($types[$mine][1], $types[$mine][2])) : "<i class='fa-regular fa-thumbs-up'></i>" . fx_h(fx_t("FRM_RX_REACT", "React")))
			. "</button><span class='fx-rx-menu'>";
		foreach ($types as $id => $t)
			$h .= "<form method='post' action='forums.php?action=react' class='fx-inline'>" . tt_csrf_field()
				. "<input type='hidden' name='postid' value='" . (int)$postid . "'><input type='hidden' name='type' value='$id'>"
				. "<button type='submit' data-fxrx='1' class='" . ($mine === $id ? "is-on" : "") . "' title='" . fx_h(fx_t($t[1], $t[2])) . "'>{$t[0]}</button></form>";
		$h .= "</span></span>";
	}
	return $h . "</div>";
}

/** Writes an alert, unless the member can not read the forum or the same unseen alert exists. */
function fx_alert($to, $type, $postid, $topicid, $forum, $extra = 0) {
	global $fx_uid;
	$to = (int)$to;
	if ($to <= 0 || $to === $fx_uid)
		return false;
	$u = fx_row("SELECT id, class, enabled FROM users WHERE id = $to");
	if (!$u || $u['enabled'] !== 'yes' || (int)$u['class'] < (int)$forum['minclassread'])
		return false;
	$type = sqlesc($type);
	// one unseen "reply" alert per topic is enough (the newest post is shown)
	$dup = fx_val("SELECT id FROM forum_alerts WHERE userid = $to AND type = $type AND topicid = " . (int)$topicid . " AND seen = 'no'"
		. ($type === "'reply'" ? "" : " AND postid = " . (int)$postid . " AND from_id = $fx_uid") . " LIMIT 1", 0);
	if ($dup) {
		SQL_Query_exec("UPDATE forum_alerts SET postid = " . (int)$postid . ", from_id = $fx_uid, extra = " . (int)$extra . ", added = '" . get_date_time() . "' WHERE id = " . (int)$dup);
		return true;
	}
	SQL_Query_exec("INSERT INTO forum_alerts (userid, from_id, type, postid, topicid, extra, added, seen)
		VALUES ($to, $fx_uid, $type, " . (int)$postid . ", " . (int)$topicid . ", " . (int)$extra . ", '" . get_date_time() . "', 'no')");
	if (mt_rand(1, 50) === 1)   // housekeeping: seen alerts older than 90 days
		SQL_Query_exec("DELETE FROM forum_alerts WHERE seen = 'yes' AND added < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 90 DAY)");
	return true;
}

/** Number of unseen alerts of the current member. */
function fx_alert_count() {
	global $fx_uid, $fx_p2;
	static $n = null;
	if ($n === null)
		$n = ($fx_p2 && $fx_uid) ? (int)fx_val("SELECT COUNT(*) FROM forum_alerts WHERE userid = $fx_uid AND seen = 'no'") : 0;
	return $n;
}

/** Usernames written as @name in a text (at most 10), name => id of existing members. */
function fx_mentions($text) {
	$text = preg_replace('~\[(quote|code)[^\]]*\].*?\[/\1\]~is', '', (string)$text);   // not inside quotes / code
	if (!preg_match_all('~(?<![\w@/])@([\p{L}\p{N}_.\-]{2,40})~u', $text, $m))
		return array();
	$names = array_slice(array_values(array_unique(array_map(function ($n) { return rtrim($n, '.-'); }, $m[1]))), 0, 10);
	$out = array();
	if ($names)
		foreach (fx_rows("SELECT id, username FROM users WHERE enabled = 'yes' AND username IN (" . implode(",", array_map('sqlesc', $names)) . ")") as $r)
			$out[$r['username']] = (int)$r['id'];
	return $out;
}

/** Members quoted with [quote=name] (not nested deeper than the text), name => id. */
function fx_quoted($text) {
	if (!preg_match_all('~\[quote=([^\]\x00-\x1F]{1,40})\]~i', (string)$text, $m))
		return array();
	$names = array_slice(array_values(array_unique($m[1])), 0, 10);
	$out = array();
	foreach (fx_rows("SELECT id, username FROM users WHERE username IN (" . implode(",", array_map('sqlesc', $names)) . ")") as $r)
		$out[$r['username']] = (int)$r['id'];
	return $out;
}

/** After a new post: alerts for quotes, mentions and watchers; the author watches the topic. */
function fx_after_post($postid, $topicid, $forum, $body, $newTopic) {
	global $fx_uid, $fx_p2;
	if (!$fx_p2)
		return;
	$done = array($fx_uid => true);
	foreach (fx_quoted($body) as $id)
		if (empty($done[$id]) && fx_alert($id, 'quote', $postid, $topicid, $forum)) $done[$id] = true;
	foreach (fx_mentions($body) as $id)
		if (empty($done[$id]) && fx_alert($id, 'mention', $postid, $topicid, $forum)) $done[$id] = true;
	if (!$newTopic)
		foreach (fx_rows("SELECT userid FROM forum_watch WHERE topicid = " . (int)$topicid . " LIMIT 500") as $w)
			if (empty($done[(int)$w['userid']])) { fx_alert($w['userid'], 'reply', $postid, $topicid, $forum); $done[(int)$w['userid']] = true; }
	SQL_Query_exec("INSERT IGNORE INTO forum_watch (userid, topicid, added) VALUES ($fx_uid, " . (int)$topicid . ", '" . get_date_time() . "')");
}

/** @name of existing members becomes a link (only in text, not inside tags or links). */
function fx_link_mentions($html) {
	global $fx_p2;
	if (!$fx_p2 || strpos($html, '@') === false)
		return $html;
	$parts = preg_split('~(<[^>]+>)~', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
	$names = array();
	foreach ($parts as $i => $p)
		if ($i % 2 === 0 && preg_match_all('~(?<![\w@/])@([\p{L}\p{N}_.\-]{2,40})~u', $p, $m))
			foreach ($m[1] as $n) $names[rtrim(html_entity_decode($n, ENT_QUOTES, 'UTF-8'), '.-')] = true;
	if (!$names)
		return $html;
	static $cache = array();
	$ask = array_diff(array_keys($names), array_keys($cache));
	if ($ask) {
		foreach ($ask as $n) $cache[$n] = null;
		foreach (fx_rows("SELECT id, username, class FROM users WHERE username IN (" . implode(",", array_map('sqlesc', array_slice($ask, 0, 30))) . ")") as $r)
			$cache[$r['username']] = $r;
	}
	$inA = 0;
	foreach ($parts as $i => &$p) {
		if ($i % 2 === 1) {
			if (preg_match('~^<a\b~i', $p)) $inA++;
			elseif (preg_match('~^</a>~i', $p)) $inA = max(0, $inA - 1);
			continue;
		}
		if ($inA)
			continue;
		$p = preg_replace_callback('~(?<![\w@/])@([\p{L}\p{N}_.\-]{2,40})~u', function ($m) use ($cache) {
			$n = rtrim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'), '.-');
			if (empty($cache[$n]))
				return $m[0];
			$tail = substr($m[1], strlen(htmlspecialchars($n, ENT_QUOTES, 'UTF-8')));
			return "<a class='fx-mention' href='" . fx_user_url($cache[$n]['id']) . "'>@" . fx_h($cache[$n]['username']) . "</a>" . $tail;
		}, $p);
	}
	unset($p);
	return implode('', $parts);
}

/* =====================================================================
   4. LOOK: CSS, JAVASCRIPT, PAGE PARTS
   ===================================================================== */

function fx_assets() {
	static $done = false;
	if ($done)
		return;
	$done = true;
	?>
<style>
.fx{--fx-c1:var(--surface,#121f38);--fx-c2:var(--surface-2,#16274a);--fx-ln:var(--border,#22365c);--fx-ln2:var(--border-strong,#2a4170);--fx-tx:var(--text,#e6edf7);--fx-mu:var(--text-muted,#93a4c3);--fx-ac:var(--link,#7fb2f0);color:var(--fx-tx);text-align:left}
.fx *{box-sizing:border-box}
.fx a{color:var(--fx-ac);text-decoration:none}.fx a:hover{text-decoration:underline}
.fx-muted{color:var(--fx-mu)}
.fx-top{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin:0 0 14px}
.fx-crumb{display:flex;flex-wrap:wrap;align-items:center;gap:8px;color:var(--fx-mu);font-size:13px;min-width:0}
.fx-crumb i.sep{font-size:10px}.fx-crumb b{color:var(--fx-tx)}
.fx-bar{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-left:auto}
.fx-btn{display:inline-flex;align-items:center;gap:7px;height:34px;padding:0 14px;border-radius:10px;border:1px solid var(--fx-ln2);background:var(--fx-c2);color:var(--fx-tx)!important;font:inherit;font-weight:600;font-size:13px;cursor:pointer;text-decoration:none!important;white-space:nowrap}
.fx-btn:hover{border-color:var(--fx-ac)}
.fx-btn.is-pri{background:linear-gradient(135deg,#2f6fd6,#4c9be8);border:0;color:#fff!important}
.fx-btn.is-ok{background:var(--success,#2fb37a);border:0;color:#fff!important}
.fx-btn.is-bad{border-color:color-mix(in srgb,var(--danger,#e5534b) 60%,transparent);color:var(--danger,#e5534b)!important}
.fx-btn.is-sm{height:28px;padding:0 10px;font-size:12px}
.fx-search{display:flex;align-items:center;gap:8px;height:34px;padding:0 6px 0 12px;border-radius:10px;border:1px solid var(--fx-ln2);background:var(--bg,#0b1526);color:var(--fx-mu)}
.fx-search input{border:0!important;background:transparent!important;box-shadow:none!important;color:var(--fx-tx);font:inherit;width:190px;height:30px;padding:0!important;outline:none}
.fx-grid{display:grid;grid-template-columns:minmax(0,1fr) 290px;gap:18px;align-items:start}
.fx-blk{background:var(--fx-c1);border:1px solid var(--fx-ln);border-radius:14px;overflow:hidden;margin:0 0 16px}
.fx-bh{display:flex;align-items:center;gap:10px;padding:12px 16px;background:linear-gradient(90deg,color-mix(in srgb,var(--c,var(--fx-ac)) 22%,var(--fx-c2)),var(--fx-c2));border-bottom:1px solid var(--fx-ln);font-weight:800}
.fx-bh small{margin-left:auto;color:var(--fx-mu);font-weight:500}
.fx-node{display:grid;grid-template-columns:48px minmax(0,1fr) 80px 80px minmax(0,240px);gap:14px;align-items:center;padding:13px 16px;border-bottom:1px dotted var(--fx-ln2)}
.fx-node:last-child{border-bottom:0}
.fx-ni{position:relative;width:44px;height:44px;border-radius:12px;display:grid;place-items:center;font-size:18px;color:var(--c);background:color-mix(in srgb,var(--c) 15%,transparent)}
.fx-ni.is-new::after{content:"";position:absolute;top:-3px;right:-3px;width:11px;height:11px;border-radius:50%;background:var(--warning,#e0a800);border:2px solid var(--fx-c1)}
.fx-nt{min-width:0}.fx-nt>a{font-size:15px;font-weight:700;color:var(--fx-tx)}
.fx-nt small{display:block;color:var(--fx-mu);margin-top:2px}
.fx-subs{display:flex;flex-wrap:wrap;gap:10px;margin-top:6px;font-size:12px}.fx-subs a{color:var(--fx-mu)}.fx-subs i{margin-right:4px;font-size:10px}
.fx-st{text-align:center}.fx-st b{display:block;font-size:15px}.fx-st small{color:var(--fx-mu);font-size:11px;text-transform:uppercase}
.fx-last{display:flex;gap:10px;align-items:center;min-width:0}
.fx-last>div{min-width:0}.fx-last a.t{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-weight:600}
.fx-last small{color:var(--fx-mu)}
.fx-side .fx-sbx{background:var(--fx-c1);border:1px solid var(--fx-ln);border-radius:14px;padding:14px 16px;margin:0 0 16px}
.fx-side h4{margin:0 0 10px;font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:var(--fx-mu);display:flex;gap:8px;align-items:center}
.fx-kv{display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px dotted var(--fx-ln2);font-size:13px}.fx-kv:last-child{border:0}
.fx-chips{display:flex;flex-wrap:wrap;gap:6px}
.fx-chips a{padding:3px 10px;border-radius:999px;font-weight:600;font-size:12px;border:1px solid var(--fx-ln2);background:var(--fx-c2)}
.fx-prefix{display:inline-block;padding:1px 8px;border-radius:6px;font-size:11px;font-weight:800;margin-right:6px;color:#0b1526;background:var(--c);vertical-align:1px;white-space:nowrap}
.fx-filters{display:flex;flex-wrap:wrap;gap:8px;padding:10px 16px;border-bottom:1px solid var(--fx-ln);background:var(--fx-c2)}
.fx-filters a{display:inline-flex;align-items:center;height:28px;padding:0 8px;border-radius:8px;border:1px solid var(--fx-ln2);color:var(--fx-tx);font-size:12px;font-weight:700}.fx-filters a .fx-prefix{margin:0}
.fx-filters a.is-on{border-color:var(--fx-ac);background:color-mix(in srgb,var(--fx-ac) 12%,transparent)}
.fx-tr{display:grid;grid-template-columns:44px minmax(0,1fr) 110px minmax(0,200px);gap:14px;align-items:center;padding:12px 16px;border-bottom:1px dotted var(--fx-ln2)}
.fx-tr:last-child{border-bottom:0}
.fx-tr.is-sticky{background:color-mix(in srgb,var(--warning,#e0a800) 6%,transparent)}
.fx-tr.is-deleted{opacity:.55;background:color-mix(in srgb,var(--danger,#e5534b) 6%,transparent)}
.fx-tr .t{min-width:0}.fx-tr .t>a{font-size:14.5px;font-weight:500;color:var(--fx-mu)}
.fx-tr.is-new .t>a{font-weight:700;color:var(--fx-tx)}
.fx-tr .t small{display:block;color:var(--fx-mu);margin-top:3px}
.fx-ic{margin-right:6px}.fx-ic.pin{color:var(--warning,#e0a800)}.fx-ic.lock{color:var(--danger,#e5534b)}
.fx-mini{display:inline-flex;gap:3px;margin-left:8px;vertical-align:1px}.fx-mini a,.fx-mini span{padding:0 6px;border:1px solid var(--fx-ln2);border-radius:5px;font-size:11px;color:var(--fx-mu)}
.fx-post{display:grid;grid-template-columns:190px minmax(0,1fr);border-bottom:1px solid var(--fx-ln)}
.fx-post:last-child{border-bottom:0}
.fx-post.is-deleted .fx-pb{opacity:.6;background:repeating-linear-gradient(135deg,transparent 0 12px,color-mix(in srgb,var(--danger,#e5534b) 5%,transparent) 12px 24px)}
.fx-uc{padding:18px 14px;text-align:center;background:color-mix(in srgb,var(--fx-c2) 60%,var(--fx-c1));border-right:1px solid var(--fx-ln)}
.fx-uc .tt-avatar{--tt-av:96px;box-shadow:0 0 0 3px var(--fx-c1),0 0 0 5px var(--c)}
.fx-uc .fx-uname{display:block;font-weight:800;margin-top:12px}
.fx-cls{display:inline-block;margin-top:6px;padding:2px 10px;border-radius:999px;font-size:11px;font-weight:800;text-transform:uppercase;color:var(--c);border:1px solid color-mix(in srgb,var(--c) 45%,transparent)}
.fx-uc .ttl{color:var(--fx-mu);font-size:12px;margin-top:6px;overflow-wrap:anywhere}
.fx-uc dl{margin:14px 0 0;font-size:12px;text-align:left}.fx-uc dl div{display:flex;justify-content:space-between;gap:6px;padding:4px 0;border-top:1px dotted var(--fx-ln2)}.fx-uc dt{color:var(--fx-mu)}.fx-uc dd{margin:0;font-weight:600}
.fx-dot{display:inline-block;width:9px;height:9px;border-radius:50%;background:var(--fx-mu);margin-right:5px;vertical-align:1px}.fx-dot.on{background:var(--success,#2fb37a)}
.fx-pb{padding:16px 20px;display:flex;flex-direction:column;min-width:0}
.fx-ph{display:flex;justify-content:space-between;gap:8px;color:var(--fx-mu);font-size:12px;padding-bottom:10px;border-bottom:1px dotted var(--fx-ln2);margin-bottom:12px}
.fx-ph a{color:var(--fx-mu)}
.fx-body{line-height:1.65;flex:1;overflow-wrap:anywhere}
.fx-body img{max-width:100%;height:auto}
.fx-body ul{list-style:disc;margin:8px 0 8px 22px}.fx-body ol{list-style:decimal;margin:8px 0 8px 22px}
.fx-quote{border-left:3px solid var(--fx-ac);background:var(--fx-c2);border-radius:0 10px 10px 0;padding:10px 14px;margin:0 0 12px;font-size:13px}
.fx-quote-by{color:var(--fx-ac);font-weight:700;font-size:12px;margin-bottom:4px}
.fx-code{margin:8px 0;padding:10px 12px;background:var(--bg,#0b1526);border:1px solid var(--fx-ln2);border-radius:8px;white-space:pre-wrap;overflow-x:auto;font-size:12.5px}
.fx-edited{color:var(--fx-mu);font-size:12px;font-style:italic;margin-top:12px}
.fx-sig{border-top:1px dotted var(--fx-ln2);margin-top:14px;padding-top:10px;color:var(--fx-mu);font-size:12px;overflow-wrap:anywhere}
.fx-sig img{max-height:120px;max-width:100%}
.fx-pf{display:flex;flex-wrap:wrap;align-items:center;gap:14px;margin-top:14px;font-size:12.5px}
.fx-pf a,.fx-pf button.fx-link{color:var(--fx-mu)}.fx-pf i{margin-right:5px}
.fx-pf .r{margin-left:auto;display:flex;flex-wrap:wrap;gap:14px;align-items:center}
.fx-link{background:none;border:0;padding:0;font:inherit;cursor:pointer}
.fx-inline{display:inline;margin:0}
.fx-modbar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:10px 16px;background:var(--fx-c2);border-bottom:1px solid var(--fx-ln)}
.fx-modbar form{display:inline-flex;gap:6px;align-items:center;margin:0}
.fx-modbar select,.fx select,.fx input[type=text],.fx input[type=search]{height:32px;background:var(--bg,#0b1526);color:var(--fx-tx);border:1px solid var(--fx-ln2);border-radius:8px;padding:0 10px;font:inherit}
.fx-note{display:flex;gap:10px;align-items:flex-start;padding:12px 16px;border:1px solid var(--fx-ln2);border-left:4px solid var(--fx-ac);border-radius:12px;background:var(--fx-c1);margin:0 0 14px}
.fx-note.is-err{border-left-color:var(--danger,#e5534b)}.fx-note.is-err>i{color:var(--danger,#e5534b)}
.fx-pager{display:flex;flex-wrap:wrap;align-items:center;gap:4px;margin:12px 0}
.fx-pager .info{color:var(--fx-mu);margin-right:6px;font-size:13px}
.fx-pg{display:inline-grid;place-items:center;min-width:30px;height:30px;padding:0 8px;border:1px solid var(--fx-ln2);border-radius:8px;background:var(--fx-c1);color:var(--fx-tx)!important;text-decoration:none!important}
.fx-pg.is-cur{background:linear-gradient(135deg,#2f6fd6,#4c9be8);border:0;color:#fff!important}
.fx-pg.is-off{opacity:.45}
.fx-empty{padding:26px;text-align:center;color:var(--fx-mu)}
/* editor */
.fx-ed{padding:16px;background:var(--fx-c1)}
.fx-ed .fx-subject{display:flex;gap:8px;margin-bottom:10px}.fx-ed .fx-subject input{flex:1;height:38px}
.fx-tb{display:flex;flex-wrap:wrap;gap:3px;align-items:center;padding:6px;border:1px solid var(--fx-ln2);border-bottom:0;border-radius:10px 10px 0 0;background:var(--fx-c2)}
.fx-tb a{min-width:32px;height:30px;display:inline-flex;align-items:center;justify-content:center;gap:6px;white-space:nowrap;border-radius:7px;color:var(--fx-mu)}
.fx-tb a:hover{background:var(--fx-c1);color:var(--fx-ac);text-decoration:none}
.fx-tb select{height:28px;padding:0 6px;font-size:12px}
.fx-tb .sp{width:1px;height:22px;background:var(--fx-ln2);margin:0 4px}
.fx-tb .grow{flex:1}
.fx-ta{display:block;width:100%;min-height:170px;resize:vertical;padding:12px;border:1px solid var(--fx-ln2);border-radius:0 0 10px 10px;background:var(--bg,#0b1526);color:var(--fx-tx);font:inherit;line-height:1.55}
.fx-ta:focus{outline:none;border-color:var(--fx-ac)}
.fx-edf{display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-top:10px;font-size:12.5px;color:var(--fx-mu)}
.fx-edf .r{margin-left:auto;display:flex;gap:8px}
.fx-prev{display:none;margin-top:12px;border:1px dashed var(--fx-ln2);border-radius:10px;background:var(--fx-c2)}
.fx-prev.is-open{display:block}
.fx-prev-h{display:flex;justify-content:space-between;align-items:center;padding:8px 12px;border-bottom:1px dashed var(--fx-ln2);color:var(--fx-mu);font-size:12px}
.fx-prev-b{padding:12px;overflow-wrap:anywhere}
.fx-closed .fx-ed-in{display:none}
/* reply box after the "Reply" button: short blue glow so it is easy to see */
@keyframes fxFlash{0%{box-shadow:0 0 0 0 rgba(76,155,232,.0)}25%{box-shadow:0 0 0 4px rgba(76,155,232,.55)}100%{box-shadow:0 0 0 0 rgba(76,155,232,0)}}
.fx-ed.fx-flash{animation:fxFlash 1.6s ease-out 2;border-radius:10px}
.fx-fake{display:block;width:100%;padding:14px 16px;border:0;background:var(--fx-c1);color:var(--fx-mu);text-align:left;cursor:text;font:inherit}
.fx:not(.x) .fx-ed:not(.fx-closed) .fx-fake{display:none}
.fx-hist{border:1px solid var(--fx-ln2);border-radius:12px;margin:0 0 12px;overflow:hidden}
.fx-hist h5{margin:0;padding:8px 14px;background:var(--fx-c2);font-size:12px;color:var(--fx-mu)}
.fx-hist pre{margin:0;padding:12px 14px;white-space:pre-wrap;overflow-wrap:anywhere;font:inherit;font-size:13px}
/* part 2 */
.fx-btn.is-on{border-color:var(--fx-ac);color:var(--fx-ac)!important}
.fx-bell{position:relative;padding:0 11px}.fx-bell.has-new{color:var(--warning,#e0a800)!important;border-color:color-mix(in srgb,var(--warning,#e0a800) 55%,transparent)}
.fx-badge{position:absolute;top:-7px;right:-7px;min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:var(--danger,#e5534b);color:#fff;font-size:10.5px;font-weight:800;display:grid;place-items:center}
.fx-ic.ok{color:var(--success,#2fb37a)}
.fx-rx{display:flex;flex-wrap:wrap;align-items:center;gap:12px;min-width:0}
.fx-rx-sum{display:inline-flex;align-items:center;gap:8px;color:var(--fx-mu);font-size:12.5px}
.fx-rx-em{display:inline-flex}.fx-rx-em span{display:grid;place-items:center;width:22px;height:22px;margin-right:-5px;border-radius:50%;background:var(--fx-c2);border:2px solid var(--fx-c1);font-size:12px}
.fx-rx-pick{position:relative;display:inline-block}
.fx-rx-btn.is-on{color:var(--fx-ac)!important;font-weight:700}
.fx-rx-menu{position:absolute;left:-6px;bottom:calc(100% + 6px);display:none;gap:2px;padding:5px;border-radius:999px;background:var(--fx-c2);border:1px solid var(--fx-ln2);box-shadow:0 8px 24px rgba(0,0,0,.35);z-index:20;white-space:nowrap}
.fx-rx-pick:hover .fx-rx-menu,.fx-rx-pick:focus-within .fx-rx-menu,.fx-rx-pick.is-open .fx-rx-menu{display:flex}
.fx-rx-pick::after{content:"";position:absolute;left:0;right:0;bottom:100%;height:8px}
.fx-rx-menu button{width:34px;height:34px;border:0;border-radius:50%;background:transparent;font-size:19px;cursor:pointer;transition:transform .12s}
.fx-rx-menu button:hover{transform:scale(1.3) translateY(-3px)}.fx-rx-menu button.is-on{background:color-mix(in srgb,var(--fx-ac) 20%,transparent)}
.fx-post.is-best{box-shadow:inset 3px 0 0 var(--success,#2fb37a)}
.fx-best-tag{color:var(--success,#2fb37a);margin-right:8px}
.fx-solution{display:flex;gap:12px;margin:0;padding:14px 18px;border-bottom:1px solid var(--fx-ln);background:color-mix(in srgb,var(--success,#2fb37a) 9%,var(--fx-c1))}
.fx-solution>i{color:var(--success,#2fb37a);font-size:20px;margin-top:2px}.fx-solution p{margin:6px 0;color:var(--fx-mu);font-size:13px}
.fx-mention{font-weight:700;padding:0 4px;border-radius:5px;background:color-mix(in srgb,var(--fx-ac) 14%,transparent)}
.fx-pf a[data-fx=mq].is-on{color:var(--fx-ac);font-weight:700}
.fx-tb a.fx-mq-ins{width:auto;padding:0 10px;color:var(--fx-ac);border:1px dashed var(--fx-ac)}
.fx-alert{display:grid;grid-template-columns:44px 28px minmax(0,1fr);gap:12px;align-items:center;padding:12px 16px;border-bottom:1px dotted var(--fx-ln2)}
.fx-alert:last-child{border-bottom:0}.fx-alert small{display:block;color:var(--fx-mu);margin-top:3px}
.fx-alert.is-new{background:color-mix(in srgb,var(--fx-ac) 8%,transparent)}
.fx-al-ic{width:28px;height:28px;border-radius:50%;display:grid;place-items:center;background:var(--fx-c2);color:var(--fx-ac);font-size:12px}
/* part 3: inline moderation */
.fx-tr.has-chk{position:relative;padding-left:40px}
.fx-chk{position:absolute;left:14px;top:50%;transform:translateY(-50%);width:16px;height:16px;accent-color:var(--fx-ac);cursor:pointer}
.fx-pchk{width:15px;height:15px;margin:0 6px 0 0;vertical-align:-2px;accent-color:var(--fx-ac);cursor:pointer}
.fx-tr:has(.fx-chk:checked),.fx-post:has(.fx-pchk:checked) .fx-pb{background:color-mix(in srgb,var(--fx-ac) 9%,transparent)}
.fx-mass{position:sticky;bottom:10px;z-index:15;display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0;padding:10px 16px;border-top:1px solid var(--fx-ln);background:var(--fx-c2)}
.fx-mass.is-active{box-shadow:0 -6px 24px rgba(0,0,0,.35);border-top-color:var(--fx-ac)}
.fx-mass-all{display:flex;gap:6px;align-items:center;font-size:12.5px;color:var(--fx-mu)}
.fx-mass-n{font-size:12.5px;color:var(--fx-mu);margin-right:auto}.fx-mass-n b{color:var(--fx-tx)}
.fx-mass input[type=text]{width:220px}
@media (max-width:980px){.fx-grid{grid-template-columns:1fr}}
@media (max-width:760px){
 .fx-node{grid-template-columns:44px minmax(0,1fr)}.fx-node .fx-st{display:none}.fx-node .fx-last{grid-column:2}
 .fx-tr{grid-template-columns:40px minmax(0,1fr)}.fx-tr .fx-st{display:none}.fx-tr .fx-last{grid-column:2}
 .fx-post{grid-template-columns:1fr}.fx-uc{display:flex;gap:12px;align-items:center;text-align:left;border-right:0;border-bottom:1px solid var(--fx-ln)}
 .fx-uc .tt-avatar{--tt-av:52px}.fx-uc dl{display:none}.fx-uc .fx-uname{margin-top:0}
}
</style>
<script>
(function () {
	var TOKEN = <?php echo json_encode(tt_csrf_token()); ?>;
	function ta(e) { return e.querySelector('textarea.fx-ta'); }
	function wrap(t, a, b) {
		var s = t.selectionStart, e = t.selectionEnd, v = t.value, sel = v.substring(s, e);
		t.value = v.substring(0, s) + a + sel + b + v.substring(e);
		t.focus();
		var p = sel ? s + a.length + sel.length + b.length : s + a.length;
		t.setSelectionRange(p, p);
		t.dispatchEvent(new Event('input', {bubbles: true}));
	}
	function count(ed) { var t = ta(ed), n = ed.querySelector('.fx-count'); if (t && n) n.textContent = t.value.length; }
	// drafts: kept in this browser per editor (key = data-draft), removed after sending
	function draftKey(ed) { return ed.getAttribute('data-draft') ? 'fxdraft:' + ed.getAttribute('data-draft') : ''; }
	document.querySelectorAll('.fx-ed[data-draft]').forEach(function (ed) {
		var k = draftKey(ed), t = ta(ed);
		try { if (t && !t.value && localStorage.getItem(k)) { t.value = localStorage.getItem(k); ed.classList.remove('fx-closed'); var n = ed.querySelector('.fx-draftnote'); if (n) n.hidden = false; } } catch (e) {}
		count(ed);
	});
	var saveTimer = null;
	document.addEventListener('input', function (ev) {
		if (!ev.target.matches('textarea.fx-ta')) return;
		var ed = ev.target.closest('.fx-ed');
		count(ed);
		clearTimeout(saveTimer);
		saveTimer = setTimeout(function () { var k = draftKey(ed); if (!k) return; try { if (ev.target.value.trim()) localStorage.setItem(k, ev.target.value); else localStorage.removeItem(k); } catch (e) {} }, 600);
	});
	window.fxQuote = function (txt) {
		var ed = document.querySelector('.fx-ed');
		if (!ed) return false;
		ed.classList.remove('fx-closed');
		wrap(ta(ed), txt + "\n", '');
		ed.scrollIntoView({behavior: 'smooth', block: 'center'});
		return true;
	};
	document.addEventListener('click', function (ev) {
		var el = ev.target.closest('[data-fx]');
		if (!el) return;
		var act = el.getAttribute('data-fx'), ed = el.closest('.fx-ed');
		if (act === 'quote') { if (window.fxQuote(el.getAttribute('data-q'))) ev.preventDefault(); return; }
		if (act === 'confirm') { if (!confirm(el.getAttribute('data-msg'))) ev.preventDefault(); return; }
		if (act === 'open' && !ed) {
			// "Reply" button at the top of the topic: open the reply box at the end of the page
			var box = document.querySelector('#reply .fx-ed') || document.querySelector('.fx-ed');
			if (!box) return;   // no reply box on this page: the link opens the reply page
			ev.preventDefault();
			box.classList.remove('fx-closed');
			box.scrollIntoView({behavior: 'smooth', block: 'center'});
			box.classList.remove('fx-flash');
			void box.offsetWidth;   // restart the glow on every click
			box.classList.add('fx-flash');
			var bt = ta(box);
			if (bt) setTimeout(function () { try { bt.focus({preventScroll: true}); } catch (e) { bt.focus(); } }, 350);
			return;
		}
		if (!ed) return;
		ev.preventDefault();
		var t = ta(ed);
		if (act === 'open') { ed.classList.remove('fx-closed'); var s = ed.querySelector('input[name=subject]'); (s || t).focus(); return; }
		if (act === 'tag') { var g = el.getAttribute('data-tag'); wrap(t, '[' + g + ']', '[/' + g.split('=')[0] + ']'); }
		if (act === 'url') { var u = prompt(<?php echo json_encode(fx_t("FRM_JS_URL", "Link address (https://...)")); ?>, 'https://'); if (u) wrap(t, '[url=' + u + ']', '[/url]'); }
		if (act === 'img') { var i = prompt(<?php echo json_encode(fx_t("FRM_JS_IMG", "Picture address (https://...)")); ?>, 'https://'); if (i) wrap(t, '[img]' + i + '[/img]', ''); }
		if (act === 'smile') { var pk = ed.querySelector('.fx-emo'); if (pk) { pk.hidden = !pk.hidden; if (!pk.hidden && window.empPlace) window.empPlace(pk, el); } }
		if (act === 'sm') { wrap(t, ' ' + el.getAttribute('data-code') + ' ', ''); }
		if (act === 'preview') {
			var box = ed.querySelector('.fx-prev'), body = box.querySelector('.fx-prev-b');
			box.classList.add('is-open');
			body.textContent = '...';
			var fd = new FormData();
			fd.append('body', t.value);
			fd.append('csrf_token', TOKEN);
			fetch('forums.php?action=preview', {method: 'POST', body: fd, credentials: 'same-origin'})
				.then(function (r) { return r.text(); }).then(function (h) { body.innerHTML = h; })
				.catch(function () { body.textContent = '-'; });
		}
		if (act === 'closeprev') { ed.querySelector('.fx-prev').classList.remove('is-open'); }
	});
	// reactions without reloading the page
	document.addEventListener('submit', function (ev) {
		var f = ev.target, b = ev.submitter || f.querySelector('button[data-fxrx]');
		if (!f.matches('form[action*="action=react"]')) return;
		ev.preventDefault();
		var box = f.closest('.fx-rx');
		fetch(f.action, {method: 'POST', body: new FormData(f), credentials: 'same-origin', headers: {'X-Requested-With': 'fetch'}})
			.then(function (r) { if (!r.ok) throw 0; return r.text(); })
			.then(function (h) { if (box) box.outerHTML = h; })
			.catch(function () { f.submit(); });
	}, true);
	document.addEventListener('click', function (ev) {
		var b = ev.target.closest('.fx-rx-btn');
		document.querySelectorAll('.fx-rx-pick.is-open').forEach(function (p) { if (!b || p !== b.parentNode) p.classList.remove('is-open'); });
		if (b) b.parentNode.classList.toggle('is-open');
	});
	// multi-quote: chosen posts are kept per topic in this browser
	function mqKey() { var e = document.querySelector('.fx-ed[data-draft]'); return e ? 'fxmq:' + e.getAttribute('data-draft') : ''; }
	function mqGet() { try { return JSON.parse(localStorage.getItem(mqKey()) || '{}') || {}; } catch (e) { return {}; } }
	function mqSet(o) { try { if (Object.keys(o).length) localStorage.setItem(mqKey(), JSON.stringify(o)); else localStorage.removeItem(mqKey()); } catch (e) {} mqShow(); }
	function mqShow() {
		var o = mqGet(), n = Object.keys(o).length;
		document.querySelectorAll('a[data-fx=mq]').forEach(function (a) { a.classList.toggle('is-on', !!o[a.getAttribute('data-id')]); });
		document.querySelectorAll('.fx-mq-ins').forEach(function (a) { a.hidden = !n; a.querySelector('b').textContent = n; });
	}
	if (mqKey()) mqShow();
	document.addEventListener('click', function (ev) {
		var a = ev.target.closest('a[data-fx=mq], a[data-fx=mqins]');
		if (!a || !mqKey()) return;
		ev.preventDefault();
		var o = mqGet();
		if (a.getAttribute('data-fx') === 'mq') {
			var id = a.getAttribute('data-id');
			if (o[id]) delete o[id]; else o[id] = a.getAttribute('data-q');
			mqSet(o);
			return;
		}
		var ids = Object.keys(o).sort(function (x, y) { return x - y; }), txt = ids.map(function (i) { return o[i]; }).join("\n");
		if (txt && window.fxQuote(txt)) mqSet({});
	}, true);
	// inline moderation: counter, "all", fields that belong to the chosen action, confirm
	function massUpd(form) {
		if (!form) return;
		var n = document.querySelectorAll('input[form="' + form.id + '"]:checked').length;
		form.querySelector('.fx-mass-n b').textContent = n;
		form.classList.toggle('is-active', n > 0);
		var op = form.querySelector('[data-fxop]').value;
		form.querySelectorAll('[data-fxfor]').forEach(function (e) { e.hidden = e.getAttribute('data-fxfor') !== op; });
	}
	document.addEventListener('change', function (ev) {
		var el = ev.target;
		if (el.matches('input[data-fxall]')) {
			document.querySelectorAll('input[form="' + el.getAttribute('data-fxall') + '"]').forEach(function (c) { c.checked = el.checked; });
			massUpd(document.getElementById(el.getAttribute('data-fxall')));
		} else if (el.matches('input[form^="fxMass"]')) {
			massUpd(document.getElementById(el.getAttribute('form')));
		} else if (el.matches('[data-fxop]')) {
			massUpd(el.form);
		}
	});
	document.addEventListener('submit', function (ev) {
		var f = ev.target;
		if (!f.classList.contains('fx-mass')) return;
		var n = document.querySelectorAll('input[form="' + f.id + '"]:checked').length, op = f.querySelector('[data-fxop]').value;
		if (!n || !op) { ev.preventDefault(); return; }
		if (!confirm(f.querySelector('button[data-msg]').getAttribute('data-msg') + ' (' + n + ')')) ev.preventDefault();
	});
	document.addEventListener('change', function (ev) {
		var el = ev.target;
		if (!el.matches('select[data-fxsel]')) return;
		var ed = el.closest('.fx-ed');
		if (el.value) wrap(ta(ed), '[' + el.getAttribute('data-fxsel') + '=' + el.value + ']', '[/' + el.getAttribute('data-fxsel') + ']');
		el.selectedIndex = 0;
	});
	document.addEventListener('keydown', function (ev) {
		if (ev.target.matches('textarea.fx-ta') && ev.key === 'Enter' && (ev.ctrlKey || ev.metaKey)) {
			ev.preventDefault();
			var f = ev.target.form; if (f) { if (f.requestSubmit) f.requestSubmit(); else f.submit(); }
		}
	});
	document.addEventListener('submit', function (ev) {
		var f = ev.target;
		if (!f.classList.contains('fx-form')) return;
		var t = f.querySelector('textarea.fx-ta');
		if (t && !t.value.trim()) { ev.preventDefault(); t.focus(); return; }
		var ed = f.closest('.fx-ed'), k = ed ? draftKey(ed) : '';
		if (k) { try { localStorage.removeItem(k); } catch (e) {} }
		var b = f.querySelector('button[type=submit]'); if (b) b.disabled = true;
	});
})();
</script>
	<?php
}

/** Start of a forum page: header, frame, breadcrumb and buttons. $crumbs = array(array(label, url|'')) */
function fx_page_start($title, array $crumbs = array(), $buttons = '') {
	global $fx_uid;
	stdhead($title);
	begin_frame("<i class='fa-solid fa-comments'></i> " . fx_h(fx_t("FORUMS", "Forum")));
	fx_assets();
	echo "<div class='fx'><div class='fx-top'><nav class='fx-crumb'><a href='forums.php'><i class='fa-solid fa-house'></i> " . fx_t("FORUMS", "Forum") . "</a>";
	$n = count($crumbs);
	foreach ($crumbs as $i => $c) {
		echo "<i class='fa-solid fa-chevron-right sep'></i>";
		echo ($c[1] !== '' && $i < $n - 1) ? "<a href='{$c[1]}'>{$c[0]}</a>" : "<b>{$c[0]}</b>";
	}
	echo "</nav><div class='fx-bar'>";
	echo "<form class='fx-search' method='get' action='forums.php'><i class='fa-solid fa-magnifying-glass'></i><input type='hidden' name='action' value='search'><input type='search' name='keywords' placeholder='" . fx_h(fx_t("FRM_SEARCH_PH", "Search the forum...")) . "' minlength='3' maxlength='60'></form>";
	if ($fx_uid && $GLOBALS['fx_p2']) {
		$na = fx_alert_count();
		echo "<a class='fx-btn fx-bell" . ($na ? " has-new" : "") . "' href='forums.php?action=alerts' title='" . fx_h(fx_t("FRM_ALERTS", "Alerts")) . "'><i class='fa-" . ($na ? "solid" : "regular") . " fa-bell'></i>" . ($na ? "<span class='fx-badge'>" . ($na > 99 ? "99+" : $na) . "</span>" : "") . "</a>";
	}
	if ($fx_uid)
		echo "<a class='fx-btn' href='forums.php?action=viewunread'><i class='fa-regular fa-envelope-open'></i> " . fx_t("FRM_NEW_POSTS", "New posts") . "</a>";
	echo $buttons . "</div></div>";
}

function fx_page_end() {
	echo "</div>";
	end_frame();
	stdfoot();
	exit;
}

/** Pager:  < 1 ... 5 6 [7] 8 9 ... 48 >  ($url = function(page) => url) */
function fx_pager($pages, $page, $url) {
	if ($pages <= 1)
		return '';
	$h = "<nav class='fx-pager'><span class='info'>" . sprintf(fx_t("FRM_PAGE_OF", "Page %s of %s"), $page, $pages) . "</span>";
	$h .= $page > 1 ? "<a class='fx-pg' href='" . $url($page - 1) . "'>&lsaquo;</a>" : "<span class='fx-pg is-off'>&lsaquo;</span>";
	$show = array(1, $pages);
	for ($i = $page - 2; $i <= $page + 2; $i++)
		if ($i >= 1 && $i <= $pages) $show[] = $i;
	$show = array_unique($show);
	sort($show);
	$prev = 0;
	foreach ($show as $i) {
		if ($prev && $i - $prev > 1) $h .= "<span class='fx-pg is-off'>&hellip;</span>";
		$h .= $i == $page ? "<span class='fx-pg is-cur'>$i</span>" : "<a class='fx-pg' href='" . $url($i) . "'>$i</a>";
		$prev = $i;
	}
	$h .= $page < $pages ? "<a class='fx-pg' href='" . $url($page + 1) . "'>&rsaquo;</a>" : "<span class='fx-pg is-off'>&rsaquo;</span>";
	return $h . "</nav>";
}

/** Small pager beside a topic title:  1 2 3 ... 9 */
function fx_minipager($tid, $pages) {
	if ($pages <= 1)
		return '';
	$list = $pages <= 4 ? range(1, $pages) : array(1, 2, 0, $pages - 1, $pages);
	$h = "<span class='fx-mini'>";
	foreach ($list as $i)
		$h .= $i === 0 ? "<span>&hellip;</span>" : "<a href='" . fx_topic_url($tid, $i) . "'>$i</a>";
	return $h . "</span>";
}

/** A small POST form with a single button (moderator actions). */
function fx_post_button($action, array $fields, $label, $icon, $class = '', $confirm = '') {
	$h = "<form class='fx-inline' method='post' action='forums.php?action=$action'>" . tt_csrf_field();
	foreach ($fields as $k => $v)
		$h .= "<input type='hidden' name='" . fx_h($k) . "' value='" . fx_h($v) . "'>";
	$h .= "<button type='submit' class='" . ($class !== '' ? $class : "fx-btn is-sm") . "'" . ($confirm !== '' ? " data-fx='confirm' data-msg='" . fx_h($confirm) . "'" : "") . "><i class='fa-solid $icon'></i> " . $label . "</button></form>";
	return $h;
}

/** The editor. $draft = key for the browser draft ('' = none). */
function fx_editor($action, array $hidden, $submit, $body = '', $withSubject = false, $subject = '', $prefix = 0, $collapsed = false, $draft = '') {
	global $FX;
	$smh = function_exists('smilies_picker_html') ? smilies_picker_html('fx-sm', "data-fx='sm'") : '';
	$h = "<div class='fx-ed" . ($collapsed ? " fx-closed" : "") . "'" . ($draft !== '' ? " data-draft='" . fx_h($draft) . "'" : "") . ">";
	if ($collapsed)
		$h .= "<button type='button' class='fx-fake' data-fx='open'><i class='fa-regular fa-pen-to-square'></i> " . fx_t("FRM_WRITE_REPLY", "Write a reply...") . "</button>";
	$h .= "<div class='fx-ed-in'><form class='fx-form' method='post' action='forums.php?action=$action'>" . tt_csrf_field();
	foreach ($hidden as $k => $v)
		$h .= "<input type='hidden' name='" . fx_h($k) . "' value='" . fx_h($v) . "'>";
	if ($withSubject) {
		$h .= "<div class='fx-subject'><select name='prefix' aria-label='" . fx_h(fx_t("FRM_PREFIX", "Prefix")) . "'><option value='0'>" . fx_t("FRM_NO_PREFIX", "(no prefix)") . "</option>";
		foreach (fx_prefixes() as $pid => $p)
			$h .= "<option value='$pid'" . ($pid == $prefix ? " selected" : "") . ">" . fx_h(fx_is_bosnian() && $p['name_bs'] !== '' ? $p['name_bs'] : $p['name_en']) . "</option>";
		$h .= "</select><input type='text' name='subject' maxlength='{$FX['subject']}' required placeholder='" . fx_h(fx_t("FRM_SUBJECT", "Topic title")) . "' value='" . fx_h($subject) . "'></div>";
	}
	$h .= "<div class='fx-tb'>"
		. "<a href='#' data-fx='tag' data-tag='b' title='Bold'><i class='fa-solid fa-bold'></i></a>"
		. "<a href='#' data-fx='tag' data-tag='i' title='Italic'><i class='fa-solid fa-italic'></i></a>"
		. "<a href='#' data-fx='tag' data-tag='u' title='Underline'><i class='fa-solid fa-underline'></i></a>"
		. "<a href='#' data-fx='tag' data-tag='s' title='Strike'><i class='fa-solid fa-strikethrough'></i></a><span class='sp'></span>"
		. "<select data-fxsel='color' title='" . fx_h(fx_t("FRM_COLOR", "Colour")) . "'><option value=''>" . fx_t("FRM_COLOR", "Colour") . "</option><option value='red'>red</option><option value='orange'>orange</option><option value='gold'>gold</option><option value='green'>green</option><option value='teal'>teal</option><option value='blue'>blue</option><option value='purple'>purple</option><option value='gray'>gray</option></select>"
		. "<select data-fxsel='size' title='Size'><option value=''>Size</option><option value='1'>1</option><option value='2'>2</option><option value='3'>3</option><option value='4'>4</option><option value='5'>5</option></select><span class='sp'></span>"
		. "<a href='#' data-fx='tag' data-tag='center' title='Center'><i class='fa-solid fa-align-center'></i></a>"
		. "<a href='#' data-fx='url' title='Link'><i class='fa-solid fa-link'></i></a>"
		. "<a href='#' data-fx='img' title='Image'><i class='fa-regular fa-image'></i></a>"
		. "<a href='#' data-fx='tag' data-tag='quote' title='Quote'><i class='fa-solid fa-quote-right'></i></a>"
		. "<a href='#' data-fx='tag' data-tag='code' title='Code'><i class='fa-solid fa-code'></i></a>"
		. "<a href='#' data-fx='tag' data-tag='spoiler' title='Spoiler'><i class='fa-solid fa-eye-slash'></i></a>"
		. ($smh !== '' ? "<a href='#' data-fx='smile' title='Emoji'><i class='fa-regular fa-face-smile'></i></a>" : "")
		. "<a href='#' data-fx='mqins' class='fx-mq-ins' hidden title='" . fx_h(fx_t("FRM_MQ_INSERT", "Insert quotes")) . "'><i class='fa-solid fa-quote-left'></i> <b>0</b></a>"
		. "<span class='grow'></span><a href='#' data-fx='preview' title='" . fx_h(fx_t("FRM_PREVIEW", "Preview")) . "' style='padding:0 10px'><i class='fa-solid fa-eye'></i> " . fx_t("FRM_PREVIEW", "Preview") . "</a></div>";
	if ($smh !== '')
		$h .= "<div class='emp-host fx-emo' hidden>$smh</div>";
	$h .= "<textarea class='fx-ta' name='body' maxlength='{$FX['body']}' placeholder='" . fx_h(fx_t("FRM_BODY_PH", "Your message... (Ctrl+Enter sends)")) . "'>" . fx_h($body) . "</textarea>";
	$h .= "<div class='fx-edf'><span><i class='fa-regular fa-keyboard'></i> <span class='fx-count'>" . mb_strlen($body) . "</span> / {$FX['body']}</span>"
		. "<span class='fx-draftnote' hidden><i class='fa-regular fa-floppy-disk'></i> " . fx_t("FRM_DRAFT_RESTORED", "Draft restored") . "</span>"
		. "<span class='r'><button type='submit' class='fx-btn is-pri'><i class='fa-solid fa-paper-plane'></i> " . fx_h($submit) . "</button></span></div>";
	$h .= "<div class='fx-prev'><div class='fx-prev-h'><span>" . fx_t("FRM_PREVIEW", "Preview") . "</span><a href='#' data-fx='closeprev'><i class='fa-solid fa-xmark'></i></a></div><div class='fx-prev-b'></div></div>";
	return $h . "</form></div></div>";
}

/* =====================================================================
   5. INSTALL CHECK
   ===================================================================== */

if (!tt_ex_table('forum_prefixes') || !tt_ex_col('forum_posts', 'deleted') || !tt_ex_col('forum_topics', 'prefix_id')) {
	fx_error(fx_t("FRM_NEED_SQL", "The forum is being upgraded. Staff: run sql/forum_v2_install.sql in phpMyAdmin first."));
}

// part 2 (reactions, watched topics, alerts) only after sql/forum_v2_part2.sql
$fx_p2 = tt_ex_table('forum_reactions') && tt_ex_table('forum_watch') && tt_ex_table('forum_alerts');

$action = preg_replace('/[^a-z]/', '', strtolower((string)($_REQUEST['action'] ?? '')));

/* =====================================================================
   6. ACTIONS THAT CHANGE DATA (POST + CSRF only)
   ===================================================================== */

$fx_post_actions = array('post', 'saveedit', 'deletepost', 'restorepost', 'locktopic', 'unlocktopic', 'stickytopic', 'unstickytopic',
	'movetopic', 'deletetopic', 'restoretopic', 'purgetopic', 'catchup', 'preview', 'react', 'watch', 'unwatch', 'bestanswer', 'alertsread', 'masstopics', 'massposts');

if (in_array($action, $fx_post_actions, true)) {
	if ($_SERVER['REQUEST_METHOD'] !== 'POST')
		fx_error(fx_t("FRM_POST_ONLY", "This action needs a form."));
	if (!$fx_uid)
		loggedinonly();
	tt_csrf_require();

	// ---------- preview (editor) ----------
	if ($action === 'preview') {
		$b = trim((string)($_POST['body'] ?? ''));
		header('Content-Type: text/html; charset=utf-8');
		echo $b === '' ? "<span class='fx-muted'>-</span>" : fx_format(mb_substr($b, 0, $FX['body']));
		exit;
	}

	// ---------- part 2: reaction (toggle), watch, best answer, alerts read ----------
	if (in_array($action, array('react', 'watch', 'unwatch', 'bestanswer', 'alertsread'), true)) {
		if (!$fx_p2)
			fx_error(fx_t("FRM_NEED_SQL2", "Staff: run sql/forum_v2_part2.sql first."));
		$ajax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');

		if ($action === 'alertsread') {
			SQL_Query_exec("UPDATE forum_alerts SET seen = 'yes' WHERE userid = $fx_uid AND seen = 'no'");
			fx_redirect("forums.php?action=alerts");
		}

		if ($action === 'react') {
			$postid = (int)($_POST['postid'] ?? 0);
			$type = (int)($_POST['type'] ?? 0);
			$p = fx_row("SELECT * FROM forum_posts WHERE id = $postid");
			if (!$p || $p['deleted'] === 'yes')
				fx_error(fx_t("FRM_POST_NOT_FOUND", "This post does not exist."));
			list($t, $f) = fx_topic_or_stop($p['topicid']);
			if ((int)$p['userid'] === $fx_uid || !isset(fx_reaction_types()[$type]) || $t['deleted'] === 'yes')
				fx_error(fx_t("FRM_RX_NOT", "You can not react to this post."));
			$old = (int)fx_val("SELECT type FROM forum_reactions WHERE postid = $postid AND userid = $fx_uid", 0);
			if ($old === $type) {
				SQL_Query_exec("DELETE FROM forum_reactions WHERE postid = $postid AND userid = $fx_uid");
			} else {
				SQL_Query_exec("INSERT INTO forum_reactions (postid, userid, type, added) VALUES ($postid, $fx_uid, $type, '" . get_date_time() . "')
					ON DUPLICATE KEY UPDATE type = VALUES(type), added = VALUES(added)");
				if (!$old)
					fx_alert($p['userid'], 'reaction', $postid, $t['id'], $f, $type);
			}
			if ($ajax) {
				header('Content-Type: text/html; charset=utf-8');
				$rx = fx_reactions(array($postid));
				echo fx_reaction_bar($postid, $rx[$postid] ?? null, true);
				exit;
			}
			fx_redirect(fx_post_url($postid));
		}

		if ($action === 'watch' || $action === 'unwatch') {
			$topicid = (int)($_POST['topicid'] ?? 0);
			list($t, $f) = fx_topic_or_stop($topicid);
			if ($action === 'watch')
				SQL_Query_exec("INSERT IGNORE INTO forum_watch (userid, topicid, added) VALUES ($fx_uid, $topicid, '" . get_date_time() . "')");
			else
				SQL_Query_exec("DELETE FROM forum_watch WHERE userid = $fx_uid AND topicid = $topicid");
			fx_redirect(($_POST['back'] ?? '') === 'watched' ? "forums.php?action=watched" : fx_topic_url($topicid));
		}

		if ($action === 'bestanswer') {
			$postid = (int)($_POST['postid'] ?? 0);
			$p = fx_row("SELECT * FROM forum_posts WHERE id = $postid");
			if (!$p || $p['deleted'] === 'yes')
				fx_error(fx_t("FRM_POST_NOT_FOUND", "This post does not exist."));
			list($t, $f) = fx_topic_or_stop($p['topicid']);
			$first = (int)fx_val("SELECT MIN(id) FROM forum_posts WHERE topicid = " . (int)$t['id']);
			if (!($fx_mod || (int)$t['userid'] === $fx_uid) || $postid === $first || $t['deleted'] === 'yes')
				fx_error(fx_t("FRM_BEST_NOT", "Only the author of the topic or staff can choose the best answer."));
			if ((int)$t['best_post_id'] === $postid) {
				SQL_Query_exec("UPDATE forum_topics SET best_post_id = 0 WHERE id = " . (int)$t['id']);
			} else {
				SQL_Query_exec("UPDATE forum_topics SET best_post_id = $postid WHERE id = " . (int)$t['id']);
				fx_alert($p['userid'], 'best', $postid, $t['id'], $f);
				if ($fx_mod && (int)$t['userid'] !== $fx_uid)
					fx_log("chose post #$postid as the best answer of topic #" . (int)$t['id']);
			}
			fx_redirect(fx_post_url($postid));
		}
	}

	// ---------- mark everything read ----------
	if ($action === 'catchup') {
		SQL_Query_exec("INSERT INTO forum_readposts (userid, topicid, lastpostread) SELECT $fx_uid, id, lastpost FROM forum_topics WHERE lastpost > 0
			ON DUPLICATE KEY UPDATE lastpostread = GREATEST(lastpostread, VALUES(lastpostread))");
		fx_redirect("forums.php");
	}

	// ---------- new topic / reply ----------
	if ($action === 'post') {
		$forumid = (int)($_POST['forumid'] ?? 0);
		$topicid = (int)($_POST['topicid'] ?? 0);
		$body = trim(str_replace("\r\n", "\n", (string)($_POST['body'] ?? '')));
		if ($body === '')
			fx_error(fx_t("FRM_EMPTY_BODY", "The message is empty."));
		if (mb_strlen($body) > $FX['body'])
			fx_error(sprintf(fx_t("FRM_BODY_LONG", "The message is too long (at most %s characters)."), $FX['body']));
		if ($FX['interval'] > 0 && !$fx_mod) {
			$last = fx_val("SELECT MAX(added) FROM forum_posts WHERE userid = $fx_uid", '');
			if ($last && gmtime() - sql_timestamp_to_unix_timestamp($last) < $FX['interval'])
				fx_error(sprintf(fx_t("FRM_FLOOD", "Please wait %s seconds between two posts."), $FX['interval']));
		}
		$now = get_date_time();

		if ($topicid > 0) {
			list($t, $f) = fx_topic_or_stop($topicid);
			if (!fx_can_write($f) || $t['deleted'] === 'yes')
				fx_error(fx_t("FRM_NO_WRITE", "You can not post in this forum."));
			if ($t['locked'] === 'yes' && !$fx_mod)
				fx_error(fx_t("FRM_LOCKED", "This topic is locked."));
		} else {
			$f = fx_forum($forumid);
			if (!fx_can_write($f))
				fx_error(fx_t("FRM_NO_WRITE", "You can not post in this forum."));
			$subject = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', (string)($_POST['subject'] ?? '')));
			$subject = mb_substr($subject, 0, $FX['subject']);
			if (mb_strlen($subject) < 3)
				fx_error(fx_t("FRM_SUBJECT_SHORT", "The topic title needs at least 3 characters."));
			$prefix = (int)($_POST['prefix'] ?? 0);
			if (!isset(fx_prefixes()[$prefix]))
				$prefix = 0;
			SQL_Query_exec("INSERT INTO forum_topics (userid, subject, locked, forumid, lastpost, moved, sticky, views, prefix_id, deleted)
				VALUES ($fx_uid, " . sqlesc($subject) . ", 'no', " . (int)$forumid . ", 0, 'no', 'no', 0, $prefix, 'no')");
			$topicid = (int)mysqli_insert_id($GLOBALS["DBconnector"]);
			if (!$topicid)
				fx_error(fx_t("FRM_SAVE_FAILED", "The topic could not be saved."));
		}

		SQL_Query_exec("INSERT INTO forum_posts (topicid, userid, added, body, deleted) VALUES ($topicid, $fx_uid, '$now', " . sqlesc($body) . ", 'no')");
		$postid = (int)mysqli_insert_id($GLOBALS["DBconnector"]);
		SQL_Query_exec("UPDATE forum_topics SET lastpost = $postid WHERE id = $topicid");
		fx_mark_read($topicid, $postid);
		fx_after_post($postid, $topicid, $f, $body, !isset($t));
		fx_redirect(fx_post_url($postid));
	}

	// ---------- save an edited post (and title / prefix on the first post) ----------
	if ($action === 'saveedit') {
		$postid = (int)($_POST['postid'] ?? 0);
		$p = fx_row("SELECT * FROM forum_posts WHERE id = $postid");
		if (!$p)
			fx_error(fx_t("FRM_POST_NOT_FOUND", "This post does not exist."));
		list($t, $f) = fx_topic_or_stop($p['topicid']);
		if (!fx_can_edit_post($p, $t))
			fx_error(fx_t("FRM_NO_EDIT", "You can not edit this post."));
		$body = trim(str_replace("\r\n", "\n", (string)($_POST['body'] ?? '')));
		if ($body === '' || mb_strlen($body) > $FX['body'])
			fx_error(fx_t("FRM_EMPTY_BODY", "The message is empty."));
		if ($body !== (string)$p['body']) {
			SQL_Query_exec("INSERT INTO forum_post_history (postid, userid, edited, body) VALUES ($postid, " . (int)$p['editedby'] . ", " . sqlesc($p['editedat'] ?: $p['added']) . ", " . sqlesc($p['body']) . ")");
			SQL_Query_exec("UPDATE forum_posts SET body = " . sqlesc($body) . ", editedby = $fx_uid, editedat = '" . get_date_time() . "' WHERE id = $postid");
			if ((int)$p['userid'] !== $fx_uid)
				fx_log("edited post #$postid in topic #" . (int)$t['id']);
			if ($fx_p2)   // only members mentioned for the first time get an alert
				foreach (array_diff_key(fx_mentions($body), fx_mentions($p['body'])) as $mid)
					fx_alert($mid, 'mention', $postid, $t['id'], $f);
		}
		$first = (int)fx_val("SELECT MIN(id) FROM forum_posts WHERE topicid = " . (int)$t['id']);
		if ($first === $postid && isset($_POST['subject'])) {
			$subject = mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]/u', '', (string)$_POST['subject'])), 0, $FX['subject']);
			$prefix = (int)($_POST['prefix'] ?? 0);
			if (!isset(fx_prefixes()[$prefix])) $prefix = 0;
			if (mb_strlen($subject) >= 3)
				SQL_Query_exec("UPDATE forum_topics SET subject = " . sqlesc($subject) . ", prefix_id = $prefix WHERE id = " . (int)$t['id']);
		}
		fx_redirect(fx_post_url($postid));
	}

	// ---------- from here: staff only ----------
	if (!$fx_mod)
		fx_error(fx_t("FRM_STAFF_ONLY", "Only staff can do this."));

	if ($action === 'deletepost' || $action === 'restorepost') {
		$postid = (int)($_POST['postid'] ?? 0);
		$p = fx_row("SELECT * FROM forum_posts WHERE id = $postid");
		if (!$p)
			fx_error(fx_t("FRM_POST_NOT_FOUND", "This post does not exist."));
		list($t, $f) = fx_topic_or_stop($p['topicid']);
		if ($action === 'deletepost') {
			if (!$fx_mod_del)
				fx_error(fx_t("FRM_STAFF_ONLY", "Only staff can do this."));
			SQL_Query_exec("UPDATE forum_posts SET deleted = 'yes', deleted_by = $fx_uid, deleted_at = '" . get_date_time() . "' WHERE id = $postid");
			fx_log("deleted post #$postid in topic #" . (int)$t['id']);
		} else {
			SQL_Query_exec("UPDATE forum_posts SET deleted = 'no', deleted_by = 0, deleted_at = NULL WHERE id = $postid");
			fx_log("restored post #$postid in topic #" . (int)$t['id']);
		}
		fx_topic_sync($t['id']);
		fx_redirect(fx_post_url($postid));
	}


	// ---------- part 3: inline (mass) moderation of topics ----------
	if ($action === 'masstopics') {
		$op = (string)($_POST['op'] ?? '');
		$ids = array_slice(array_values(array_unique(array_filter(array_map('intval', (array)($_POST['tids'] ?? array()))))), 0, 200);
		$from = (int)($_POST['fromforum'] ?? 0);
		$back = $from ? fx_forum_url($from) : "forums.php";
		$topics = array();
		foreach ($ids ? fx_rows("SELECT * FROM forum_topics WHERE id IN (" . implode(",", $ids) . ")") : array() as $t)
			if (fx_can_read(fx_forum($t['forumid']))) $topics[(int)$t['id']] = $t;
		if (!$topics)
			fx_error(fx_t("FRM_MASS_NONE", "Tick at least one topic."));
		$in = implode(",", array_keys($topics));
		switch ($op) {
			case 'lock':    SQL_Query_exec("UPDATE forum_topics SET locked = 'yes' WHERE id IN ($in)"); break;
			case 'unlock':  SQL_Query_exec("UPDATE forum_topics SET locked = 'no' WHERE id IN ($in)"); break;
			case 'stick':   SQL_Query_exec("UPDATE forum_topics SET sticky = 'yes' WHERE id IN ($in)"); break;
			case 'unstick': SQL_Query_exec("UPDATE forum_topics SET sticky = 'no' WHERE id IN ($in)"); break;
			case 'restore': SQL_Query_exec("UPDATE forum_topics SET deleted = 'no' WHERE id IN ($in)"); break;
			case 'delete':
				if (!$fx_mod_del) fx_error(fx_t("FRM_STAFF_ONLY", "Only staff can do this."));
				SQL_Query_exec("UPDATE forum_topics SET deleted = 'yes' WHERE id IN ($in)");
				break;
			case 'move':
				$to = fx_forum((int)($_POST['forumid'] ?? 0));
				if (!$to || !fx_can_read($to)) fx_error(fx_t("FRM_NO_ACCESS", "You do not have access to this forum."));
				SQL_Query_exec("UPDATE forum_topics SET forumid = " . (int)$to['id'] . ", moved = 'yes' WHERE id IN ($in)");
				$in .= " to forum #" . (int)$to['id'];
				break;
			case 'merge':
				// all posts go into the oldest ticked topic, the other topics disappear
				if (count($topics) < 2) fx_error(fx_t("FRM_MERGE_TWO", "Tick at least two topics to merge."));
				$target = min(array_keys($topics));
				$others = implode(",", array_diff(array_keys($topics), array($target)));
				SQL_Query_exec("UPDATE forum_posts SET topicid = $target WHERE topicid IN ($others)");
				if ($fx_p2) {
					SQL_Query_exec("INSERT IGNORE INTO forum_watch (userid, topicid, added) SELECT userid, $target, added FROM forum_watch WHERE topicid IN ($others)");
					SQL_Query_exec("DELETE FROM forum_watch WHERE topicid IN ($others)");
					SQL_Query_exec("UPDATE forum_alerts SET topicid = $target WHERE topicid IN ($others)");
				}
				SQL_Query_exec("DELETE FROM forum_readposts WHERE topicid IN ($others)");
				SQL_Query_exec("UPDATE forum_topics SET views = views + (SELECT s FROM (SELECT COALESCE(SUM(views),0) AS s FROM forum_topics WHERE id IN ($others)) x) WHERE id = $target");
				SQL_Query_exec("DELETE FROM forum_topics WHERE id IN ($others)");
				fx_topic_sync($target);
				$in = "$others into #$target";
				$back = fx_topic_url($target);
				break;
			default:
				fx_redirect($back);
		}
		fx_log("mass action '$op' on topics #$in");
		fx_redirect($back);
	}

	// ---------- part 3: inline moderation of posts (delete, restore, split, move) ----------
	if ($action === 'massposts') {
		$op = (string)($_POST['op'] ?? '');
		$topicid = (int)($_POST['topicid'] ?? 0);
		list($t, $f) = fx_topic_or_stop($topicid);
		$ids = array_slice(array_values(array_unique(array_filter(array_map('intval', (array)($_POST['pids'] ?? array()))))), 0, 300);
		$ids = $ids ? array_map('intval', array_column(fx_rows("SELECT id FROM forum_posts WHERE topicid = $topicid AND id IN (" . implode(",", $ids) . ") ORDER BY id"), 'id')) : array();
		if (!$ids)
			fx_error(fx_t("FRM_MASS_NONE_P", "Tick at least one post."));
		$first = (int)fx_val("SELECT MIN(id) FROM forum_posts WHERE topicid = $topicid");
		$in = implode(",", $ids);
		$back = fx_topic_url($topicid);
		switch ($op) {
			case 'delete':
				if (!$fx_mod_del) fx_error(fx_t("FRM_STAFF_ONLY", "Only staff can do this."));
				$del = array_diff($ids, array($first));   // the first post goes only with the whole topic
				if ($del) SQL_Query_exec("UPDATE forum_posts SET deleted = 'yes', deleted_by = $fx_uid, deleted_at = '" . get_date_time() . "' WHERE id IN (" . implode(",", $del) . ")");
				$in = implode(",", $del);
				break;
			case 'restore':
				SQL_Query_exec("UPDATE forum_posts SET deleted = 'no', deleted_by = 0, deleted_at = NULL WHERE id IN ($in)");
				break;
			case 'split':
			case 'moveto':
				if ($op === 'split') {
					$subject = mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]/u', '', (string)($_POST['subject'] ?? ''))), 0, $FX['subject']);
					$to = fx_forum((int)($_POST['forumid'] ?? 0));
					if (mb_strlen($subject) < 3) fx_error(fx_t("FRM_SUBJECT_SHORT", "The topic title needs at least 3 characters."));
					if (!$to || !fx_can_read($to)) fx_error(fx_t("FRM_NO_ACCESS", "You do not have access to this forum."));
					$author = (int)fx_val("SELECT userid FROM forum_posts WHERE id = " . $ids[0]);
					SQL_Query_exec("INSERT INTO forum_topics (userid, subject, locked, forumid, lastpost, moved, sticky, views, prefix_id, deleted)
						VALUES ($author, " . sqlesc($subject) . ", 'no', " . (int)$to['id'] . ", 0, 'no', 'no', 0, 0, 'no')");
					$target = (int)mysqli_insert_id($GLOBALS["DBconnector"]);
				} else {
					$target = (int)($_POST['target'] ?? 0);
					if (preg_match('~topicid=(\d+)~', (string)($_POST['target'] ?? ''), $m)) $target = (int)$m[1];   // a pasted topic address works too
					$tt = $target ? fx_row("SELECT * FROM forum_topics WHERE id = $target AND deleted = 'no'") : null;
					if (!$tt || $target === $topicid || !fx_can_read(fx_forum($tt['forumid'])))
						fx_error(fx_t("FRM_BAD_TARGET", "The target topic does not exist."));
				}
				SQL_Query_exec("UPDATE forum_posts SET topicid = $target WHERE id IN ($in)");
				if ((int)$t['best_post_id'] && in_array((int)$t['best_post_id'], $ids, true))
					SQL_Query_exec("UPDATE forum_topics SET best_post_id = 0 WHERE id = $topicid");
				if ($fx_p2)
					SQL_Query_exec("UPDATE forum_alerts SET topicid = $target WHERE postid IN ($in)");
				fx_topic_sync($target);
				if (!fx_val("SELECT COUNT(*) FROM forum_posts WHERE topicid = $topicid")) {   // nothing left in the old topic
					SQL_Query_exec("DELETE FROM forum_topics WHERE id = $topicid");
					SQL_Query_exec("DELETE FROM forum_readposts WHERE topicid = $topicid");
				}
				$in .= " to topic #$target";
				$back = fx_topic_url($target);
				break;
			default:
				fx_redirect($back);
		}
		fx_topic_sync($topicid);
		fx_log("mass action '$op' on posts #$in (topic #$topicid)");
		fx_redirect($back);
	}

	$topicid = (int)($_POST['topicid'] ?? 0);
	list($t, $f) = fx_topic_or_stop($topicid);
	$back = fx_topic_url($topicid);
	switch ($action) {
		case 'locktopic':     SQL_Query_exec("UPDATE forum_topics SET locked = 'yes' WHERE id = $topicid"); fx_log("locked topic #$topicid"); break;
		case 'unlocktopic':   SQL_Query_exec("UPDATE forum_topics SET locked = 'no' WHERE id = $topicid"); fx_log("unlocked topic #$topicid"); break;
		case 'stickytopic':   SQL_Query_exec("UPDATE forum_topics SET sticky = 'yes' WHERE id = $topicid"); fx_log("made topic #$topicid sticky"); break;
		case 'unstickytopic': SQL_Query_exec("UPDATE forum_topics SET sticky = 'no' WHERE id = $topicid"); fx_log("removed sticky from topic #$topicid"); break;
		case 'movetopic':
			$to = fx_forum((int)($_POST['forumid'] ?? 0));
			if (!$to || !fx_can_read($to))
				fx_error(fx_t("FRM_NO_ACCESS", "You do not have access to this forum."));
			SQL_Query_exec("UPDATE forum_topics SET forumid = " . (int)$to['id'] . ", moved = 'yes' WHERE id = $topicid");
			fx_log("moved topic #$topicid to forum #" . (int)$to['id']);
			break;
		case 'deletetopic':
			if (!$fx_mod_del) fx_error(fx_t("FRM_STAFF_ONLY", "Only staff can do this."));
			SQL_Query_exec("UPDATE forum_topics SET deleted = 'yes' WHERE id = $topicid");
			fx_log("deleted topic #$topicid (" . fx_h($t['subject']) . ")");
			$back = fx_forum_url($t['forumid']);
			break;
		case 'restoretopic':
			SQL_Query_exec("UPDATE forum_topics SET deleted = 'no' WHERE id = $topicid");
			fx_log("restored topic #$topicid");
			break;
		case 'purgetopic':
			if (!$fx_mod_del || $t['deleted'] !== 'yes') fx_error(fx_t("FRM_PURGE_FIRST", "Only a deleted topic can be removed for good."));
			SQL_Query_exec("DELETE h FROM forum_post_history h JOIN forum_posts p ON p.id = h.postid WHERE p.topicid = $topicid");
			SQL_Query_exec("DELETE FROM forum_posts WHERE topicid = $topicid");
			SQL_Query_exec("DELETE FROM forum_readposts WHERE topicid = $topicid");
			SQL_Query_exec("DELETE FROM forum_topics WHERE id = $topicid");
			fx_log("removed topic #$topicid (" . fx_h($t['subject']) . ") for good");
			$back = fx_forum_url($t['forumid']);
			break;
	}
	fx_redirect($back);
}

/* =====================================================================
   7. PAGES
   ===================================================================== */

// ---------- go to a post ----------
if ($action === 'findpost') {
	$postid = (int)($_GET['postid'] ?? 0);
	$p = fx_row("SELECT id, topicid, deleted FROM forum_posts WHERE id = $postid");
	if (!$p || ($p['deleted'] === 'yes' && !$fx_mod))
		fx_error(fx_t("FRM_POST_NOT_FOUND", "This post does not exist."));
	list($t, $f) = fx_topic_or_stop($p['topicid']);
	$vis = $fx_mod ? "" : " AND deleted = 'no'";
	$before = (int)fx_val("SELECT COUNT(*) FROM forum_posts WHERE topicid = " . (int)$t['id'] . " AND id < $postid$vis");
	fx_redirect(fx_topic_url($t['id'], intdiv($before, $FX['ppp']) + 1, "post$postid"));
}

// ---------- topic ----------
if ($action === 'viewtopic') {
	$topicid = (int)($_GET['topicid'] ?? 0);
	list($t, $f) = fx_topic_or_stop($topicid);
	$vis = $fx_mod ? "" : " AND deleted = 'no'";
	$total = (int)fx_val("SELECT COUNT(*) FROM forum_posts WHERE topicid = $topicid$vis");
	$pages = max(1, (int)ceil($total / $FX['ppp']));
	$page = ($_GET['page'] ?? '') === 'last' ? $pages : max(1, min($pages, (int)($_GET['page'] ?? 1)));
	$posts = fx_rows("SELECT * FROM forum_posts WHERE topicid = $topicid$vis ORDER BY id LIMIT " . (($page - 1) * $FX['ppp']) . ", {$FX['ppp']}");
	$firstId = (int)fx_val("SELECT MIN(id) FROM forum_posts WHERE topicid = $topicid");
	SQL_Query_exec("UPDATE forum_topics SET views = views + 1 WHERE id = $topicid");
	$ids = array();
	foreach ($posts as $p) { $ids[] = $p['userid']; $ids[] = $p['editedby']; }
	$users = fx_users($ids);
	$counts = fx_post_counts(array_column($posts, 'userid'));
	if ($posts)
		fx_mark_read($topicid, (int)end($posts)['id']);
	$rxAll = $fx_p2 ? fx_reactions(array_column($posts, 'id')) : array();
	$watching = ($fx_p2 && $fx_uid) ? (int)fx_val("SELECT COUNT(*) FROM forum_watch WHERE userid = $fx_uid AND topicid = $topicid") : 0;
	$best = (int)$t['best_post_id'];
	$bestPost = $best ? fx_row("SELECT p.id, p.body, p.userid, u.username, u.class FROM forum_posts p LEFT JOIN users u ON u.id = p.userid WHERE p.id = $best AND p.topicid = $topicid AND p.deleted = 'no'") : null;
	$canBest = $fx_p2 && $fx_uid && ($fx_mod || (int)$t['userid'] === $fx_uid) && $t['deleted'] !== 'yes';

	$crumbs = array();
	if (!empty($f['parent_id']) && ($pf = fx_forum($f['parent_id'])))
		$crumbs[] = array(fx_h($pf['name']), fx_forum_url($pf['id']));
	$crumbs[] = array(fx_h($f['name']), fx_forum_url($f['id']));
	$crumbs[] = array(fx_prefix($t['prefix_id']) . fx_h($t['subject']), '');
	$btn = '';
	if ($fx_p2 && $fx_uid)
		$btn .= $watching
			? fx_post_button('unwatch', array('topicid' => $topicid), fx_t("FRM_UNWATCH", "Unwatch"), 'fa-eye-slash', 'fx-btn is-on')
			: fx_post_button('watch', array('topicid' => $topicid), fx_t("FRM_WATCH", "Watch"), 'fa-eye', 'fx-btn');
	if (fx_can_write($f) && ($t['locked'] !== 'yes' || $fx_mod))
		// the page has <base href="/">, so href='#reply' went to the start page (/#reply);
		// the script opens the reply box below, the address is only the fallback without JavaScript
		$btn .= "<a class='fx-btn is-pri' href='forums.php?action=reply&amp;topicid=$topicid' data-fx='open'><i class='fa-solid fa-reply'></i> " . fx_t("FRM_REPLY", "Reply") . "</a>";
	fx_page_start($t['subject'], $crumbs, $btn);

	if ($t['deleted'] === 'yes')
		echo "<div class='fx-note is-err'><i class='fa-solid fa-trash'></i><div>" . fx_t("FRM_TOPIC_IS_DELETED", "This topic is deleted - only staff can see it.") . "</div></div>";
	if ($t['locked'] === 'yes')
		echo "<div class='fx-note'><i class='fa-solid fa-lock'></i><div>" . fx_t("FRM_TOPIC_LOCKED_NOTE", "This topic is locked: no new replies.") . "</div></div>";

	$pager = fx_pager($pages, $page, function ($i) use ($topicid) { return fx_topic_url($topicid, $i); });
	echo $pager;
	echo "<div class='fx-blk'>";

	// moderator bar
	if ($fx_mod) {
		echo "<div class='fx-modbar'><b class='fx-muted' style='font-size:12px;text-transform:uppercase'><i class='fa-solid fa-screwdriver-wrench'></i> " . fx_t("FRM_MODERATION", "Moderation") . "</b>";
		echo $t['locked'] === 'yes' ? fx_post_button('unlocktopic', array('topicid' => $topicid), fx_t("FRM_UNLOCK", "Unlock"), 'fa-lock-open') : fx_post_button('locktopic', array('topicid' => $topicid), fx_t("FRM_LOCK", "Lock"), 'fa-lock');
		echo $t['sticky'] === 'yes' ? fx_post_button('unstickytopic', array('topicid' => $topicid), fx_t("FRM_UNSTICK", "Unstick"), 'fa-thumbtack-slash') : fx_post_button('stickytopic', array('topicid' => $topicid), fx_t("FRM_STICK", "Stick"), 'fa-thumbtack');
		echo "<form method='post' action='forums.php?action=movetopic'>" . tt_csrf_field() . "<input type='hidden' name='topicid' value='$topicid'><select name='forumid'>";
		foreach (fx_forums() as $fid => $ff)
			if (fx_can_read($ff)) echo "<option value='$fid'" . ($fid == $t['forumid'] ? " selected" : "") . ">" . fx_h(($ff['catname'] ? $ff['catname'] . " / " : "") . $ff['name']) . "</option>";
		echo "</select><button type='submit' class='fx-btn is-sm'><i class='fa-solid fa-arrows-up-down-left-right'></i> " . fx_t("FRM_MOVE", "Move") . "</button></form>";
		if ($t['deleted'] === 'yes') {
			echo fx_post_button('restoretopic', array('topicid' => $topicid), fx_t("FRM_RESTORE", "Restore"), 'fa-rotate-left', 'fx-btn is-sm');
			if ($fx_mod_del)
				echo fx_post_button('purgetopic', array('topicid' => $topicid), fx_t("FRM_PURGE", "Remove for good"), 'fa-fire', 'fx-btn is-sm is-bad', fx_t("FRM_PURGE_Q", "Remove this topic and all its posts for good? This can not be undone."));
		} elseif ($fx_mod_del) {
			echo fx_post_button('deletetopic', array('topicid' => $topicid), fx_t("FRM_DELETE", "Delete"), 'fa-trash', 'fx-btn is-sm is-bad', fx_t("FRM_DELETE_TOPIC_Q", "Delete this topic? Staff can restore it."));
		}
		echo "</div>";
	}

	$n = ($page - 1) * $FX['ppp'];
	$onlineAfter = gmtime() - $FX['online'] * 60;
	foreach ($posts as $p) {
		$n++;
		$u = $users[(int)$p['userid']] ?? null;
		$c = fx_class_color($u['class'] ?? 0);
		$del = $p['deleted'] === 'yes';
		$isBest = ($best && (int)$p['id'] === $best);
		echo "<article class='fx-post" . ($del ? " is-deleted" : "") . ($isBest ? " is-best" : "") . "' id='post{$p['id']}' style='--c:$c'>";
		// user card
		echo "<div class='fx-uc'>" . fx_avatar($u, 'xl') . "<div>" . fx_user($u);
		if ($u) {
			$online = !empty($u['last_access']) && sql_timestamp_to_unix_timestamp($u['last_access']) >= $onlineAfter;
			echo "<span class='fx-cls'><span class='fx-dot" . ($online ? " on" : "") . "'></span>" . fx_h(get_user_class_name($u['class'])) . "</span>";
			if (trim((string)$u['title']) !== '')
				echo "<div class='ttl'>" . fx_h($u['title']) . "</div>";
			$ratio = (float)$u['downloaded'] > 0 ? number_format((float)$u['uploaded'] / (float)$u['downloaded'], 2) : ((float)$u['uploaded'] > 0 ? "&infin;" : "---");
			echo "<dl><div><dt>" . fx_t("FRM_JOINED", "Joined") . "</dt><dd>" . (!empty($u['added']) ? fx_h(date("m.Y", strtotime(utc_to_tz($u['added'])))) : "-") . "</dd></div>"
				. "<div><dt>" . fx_t("FRM_POSTS", "Posts") . "</dt><dd>" . number_format($counts[(int)$u['id']] ?? 0) . "</dd></div>"
				. "<div><dt>" . fx_t("RATIO", "Ratio") . "</dt><dd>$ratio</dd></div></dl>";
		}
		echo "</div></div>";
		// message
		echo "<div class='fx-pb'><div class='fx-ph'><span>" . ($fx_mod ? "<input type='checkbox' class='fx-pchk' name='pids[]' value='{$p['id']}' form='fxMassP' aria-label='#$n'> " : "") . fx_date($p['added']) . ($del ? " &middot; <b style='color:var(--danger)'><i class='fa-solid fa-trash'></i> " . fx_t("FRM_DELETED", "deleted") . "</b>" : "") . "</span><span>" . ($isBest ? "<b class='fx-best-tag'><i class='fa-solid fa-circle-check'></i> " . fx_t("FRM_BEST", "Best answer") . "</b> " : "") . "<a href='" . fx_post_url($p['id']) . "'>#$n</a></span></div>";
		echo "<div class='fx-body'>" . fx_format($p['body']) . "</div>";
		if ((int)$p['editedby'] > 0 && !empty($p['editedat'])) {
			$eu = $users[(int)$p['editedby']] ?? null;
			echo "<div class='fx-edited'><i class='fa-solid fa-pen'></i> " . sprintf(fx_t("FRM_LAST_EDIT", "Last edited by %s, %s"), fx_h($eu['username'] ?? '?'), fx_date($p['editedat']));
			if ($fx_mod || (int)$p['userid'] === $fx_uid)
				echo " &middot; <a href='forums.php?action=history&amp;postid={$p['id']}'>" . fx_t("FRM_HISTORY", "history") . "</a>";
			echo "</div>";
		}
		if ($u && trim((string)$u['signature']) !== '' && ($CURUSER['signatures'] ?? 'yes') !== 'no')
			echo "<div class='fx-sig'>" . fx_format($u['signature']) . "</div>";
		// footer
		echo "<div class='fx-pf'>";
		if ($fx_p2 && !$del)
			echo fx_reaction_bar($p['id'], $rxAll[(int)$p['id']] ?? null, $fx_uid && (int)$p['userid'] !== $fx_uid && $t['deleted'] !== 'yes');
		echo "<span class='r'>";
		if (fx_can_write($f) && ($t['locked'] !== 'yes' || $fx_mod) && !$del) {
			$q = "[quote=" . ($u['username'] ?? '?') . "]" . mb_substr((string)$p['body'], 0, 3000) . "[/quote]";
			echo "<a href='forums.php?action=reply&amp;topicid=$topicid&amp;quote={$p['id']}' data-fx='quote' data-q='" . fx_h($q) . "'><i class='fa-solid fa-reply'></i>" . fx_t("FRM_QUOTE", "Quote") . "</a>";
			echo "<a href='#' data-fx='mq' data-id='{$p['id']}' data-q='" . fx_h($q) . "' title='" . fx_h(fx_t("FRM_MQ_TITLE", "Add to multi-quote")) . "'><i class='fa-solid fa-plus'></i>" . fx_t("FRM_MQ", "Multi-quote") . "</a>";
		}
		if ($canBest && !$del && (int)$p['id'] !== $firstId)
			echo fx_post_button('bestanswer', array('postid' => $p['id']), $isBest ? fx_t("FRM_BEST_UNMARK", "Not the best answer") : fx_t("FRM_BEST_MARK", "Best answer"), $isBest ? 'fa-circle-xmark' : 'fa-circle-check', 'fx-link');
		if (fx_can_edit_post($p, $t))
			echo "<a href='forums.php?action=editpost&amp;postid={$p['id']}'><i class='fa-solid fa-pen'></i>" . fx_t("FRM_EDIT", "Edit") . "</a>";
		if ($fx_uid && !$del && tt_page_exists('report'))
			echo "<a href='report.php?forumid=$topicid&amp;forumpost={$p['id']}'><i class='fa-regular fa-flag'></i>" . fx_t("FRM_REPORT", "Report") . "</a>";
		if ($fx_mod_del && !$del && (int)$p['id'] !== $firstId)
			echo fx_post_button('deletepost', array('postid' => $p['id']), fx_t("FRM_DELETE", "Delete"), 'fa-trash', 'fx-link', fx_t("FRM_DELETE_POST_Q", "Delete this post? Staff can restore it."));
		if ($fx_mod && $del)
			echo fx_post_button('restorepost', array('postid' => $p['id']), fx_t("FRM_RESTORE", "Restore"), 'fa-rotate-left', 'fx-link');
		echo "</span></div></div></article>";
		// solution box under the first post (XenForo style)
		if ((int)$p['id'] === $firstId && $bestPost) {
			$plain = trim(preg_replace(array('~\[quote[^\]]*\].*\[/quote\]~is', '~\[[^\]]{1,60}\]~'), ' ', (string)$bestPost['body']));
			$snip = mb_substr($plain, 0, 220);
			echo "<div class='fx-solution'><i class='fa-solid fa-circle-check'></i><div><b>" . fx_t("FRM_SOLUTION", "Best answer") . "</b> &middot; " . fx_user(array('id' => $bestPost['userid'], 'username' => $bestPost['username'], 'class' => $bestPost['class']))
				. "<p>" . fx_h($snip) . (mb_strlen($plain) > 220 ? "&hellip;" : "") . "</p><a href='" . fx_post_url($best) . "'>" . fx_t("FRM_SOLUTION_GO", "Go to the answer") . " <i class='fa-solid fa-arrow-down'></i></a></div></div>";
		}
	}
	if (!$posts)
		echo "<div class='fx-empty'>" . fx_t("FRM_NO_POSTS", "No posts.") . "</div>";

	// inline moderation of posts
	if ($fx_mod && $posts) {
		echo "<form id='fxMassP' class='fx-mass' method='post' action='forums.php?action=massposts'>" . tt_csrf_field() . "<input type='hidden' name='topicid' value='$topicid'>"
			. "<label class='fx-mass-all'><input type='checkbox' data-fxall='fxMassP'> " . fx_t("FRM_MASS_ALL", "All") . "</label><span class='fx-mass-n'>" . sprintf(fx_t("FRM_MASS_SELECTED", "%s selected"), "<b>0</b>") . "</span>"
			. "<select name='op' data-fxop><option value=''>" . fx_t("FRM_MASS_CHOOSE", "- action -") . "</option>"
			. "<option value='split'>" . fx_t("FRM_SPLIT", "Split into a new topic") . "</option><option value='moveto'>" . fx_t("FRM_MOVETO", "Move to another topic") . "</option>"
			. ($fx_mod_del ? "<option value='delete'>" . fx_t("FRM_DELETE", "Delete") . "</option>" : "") . "<option value='restore'>" . fx_t("FRM_RESTORE", "Restore") . "</option></select>"
			. "<input type='text' name='subject' maxlength='{$FX['subject']}' data-fxfor='split' hidden placeholder='" . fx_h(fx_t("FRM_SUBJECT", "Topic title")) . "'>"
			. "<select name='forumid' data-fxfor='split' hidden>";
		foreach (fx_forums() as $fid => $ff)
			if (fx_can_read($ff)) echo "<option value='$fid'" . ($fid == $t['forumid'] ? " selected" : "") . ">" . fx_h(($ff['catname'] ? $ff['catname'] . " / " : "") . $ff['name']) . "</option>";
		echo "</select><input type='text' name='target' data-fxfor='moveto' hidden placeholder='" . fx_h(fx_t("FRM_TARGET_PH", "Topic id or address")) . "'>"
			. "<button type='submit' class='fx-btn is-pri is-sm' data-msg='" . fx_h(fx_t("FRM_MASS_Q", "Do this with the ticked items?")) . "'><i class='fa-solid fa-bolt'></i> " . fx_t("FRM_MASS_GO", "Go") . "</button></form>";
	}

	// reply box
	if (fx_can_write($f) && $t['deleted'] !== 'yes' && ($t['locked'] !== 'yes' || $fx_mod))
		echo "<div id='reply'>" . fx_editor('post', array('topicid' => $topicid), fx_t("FRM_REPLY", "Reply"), '', false, '', 0, true, "t$topicid") . "</div>";
	elseif (!$fx_uid)
		echo "<div class='fx-empty'><a href='account-login.php'>" . fx_t("FRM_LOGIN_TO_REPLY", "Log in to reply.") . "</a></div>";
	echo "</div>" . $pager;
	fx_page_end();
}

// ---------- reply page (quote without JavaScript) ----------
if ($action === 'reply') {
	loggedinonly();
	$topicid = (int)($_GET['topicid'] ?? 0);
	list($t, $f) = fx_topic_or_stop($topicid);
	if (!fx_can_write($f) || ($t['locked'] === 'yes' && !$fx_mod) || $t['deleted'] === 'yes')
		fx_error(fx_t("FRM_NO_WRITE", "You can not post in this forum."));
	$prefill = '';
	$qid = (int)($_GET['quote'] ?? 0);
	if ($qid) {
		$q = fx_row("SELECT p.body, u.username FROM forum_posts p LEFT JOIN users u ON u.id = p.userid WHERE p.id = $qid AND p.topicid = $topicid AND p.deleted = 'no'");
		if ($q)
			$prefill = "[quote=" . ($q['username'] ?? '?') . "]" . $q['body'] . "[/quote]\n";
	}
	fx_page_start(fx_t("FRM_REPLY", "Reply"), array(array(fx_h($f['name']), fx_forum_url($f['id'])), array(fx_h($t['subject']), fx_topic_url($topicid)), array(fx_t("FRM_REPLY", "Reply"), '')));
	echo "<div class='fx-blk'>" . fx_editor('post', array('topicid' => $topicid), fx_t("FRM_REPLY", "Reply"), $prefill) . "</div>";
	fx_page_end();
}

// ---------- new topic ----------
if ($action === 'newtopic') {
	loggedinonly();
	$f = fx_forum((int)($_GET['forumid'] ?? 0));
	if (!fx_can_write($f))
		fx_error(fx_t("FRM_NO_WRITE", "You can not post in this forum."));
	fx_page_start(fx_t("FRM_NEW_TOPIC", "New topic"), array(array(fx_h($f['name']), fx_forum_url($f['id'])), array(fx_t("FRM_NEW_TOPIC", "New topic"), '')));
	echo "<div class='fx-blk'><div class='fx-bh' style='--c:var(--success)'><i class='fa-solid fa-pen-to-square'></i> " . fx_t("FRM_NEW_TOPIC", "New topic") . " &middot; " . fx_h($f['name']) . "</div>"
		. fx_editor('post', array('forumid' => $f['id']), fx_t("FRM_CREATE_TOPIC", "Create topic"), '', true, '', 0, false, "f" . (int)$f['id']) . "</div>";
	fx_page_end();
}

// ---------- edit a post ----------
if ($action === 'editpost') {
	loggedinonly();
	$postid = (int)($_GET['postid'] ?? 0);
	$p = fx_row("SELECT * FROM forum_posts WHERE id = $postid");
	if (!$p)
		fx_error(fx_t("FRM_POST_NOT_FOUND", "This post does not exist."));
	list($t, $f) = fx_topic_or_stop($p['topicid']);
	if (!fx_can_edit_post($p, $t))
		fx_error(fx_t("FRM_NO_EDIT", "You can not edit this post."));
	$first = (int)fx_val("SELECT MIN(id) FROM forum_posts WHERE topicid = " . (int)$t['id']) === $postid;
	fx_page_start(fx_t("FRM_EDIT_POST", "Edit post"), array(array(fx_h($f['name']), fx_forum_url($f['id'])), array(fx_h($t['subject']), fx_topic_url($t['id'])), array(fx_t("FRM_EDIT_POST", "Edit post"), '')));
	echo "<div class='fx-blk'>" . fx_editor('saveedit', array('postid' => $postid), fx_t("FRM_SAVE", "Save"), (string)$p['body'], $first, (string)$t['subject'], (int)$t['prefix_id']) . "</div>";
	fx_page_end();
}

// ---------- edit history of a post ----------
if ($action === 'history') {
	loggedinonly();
	$postid = (int)($_GET['postid'] ?? 0);
	$p = fx_row("SELECT * FROM forum_posts WHERE id = $postid");
	if (!$p)
		fx_error(fx_t("FRM_POST_NOT_FOUND", "This post does not exist."));
	list($t, $f) = fx_topic_or_stop($p['topicid']);
	if (!$fx_mod && (int)$p['userid'] !== $fx_uid)
		fx_error(fx_t("FRM_STAFF_ONLY", "Only staff can do this."));
	$rows = fx_rows("SELECT h.*, u.username FROM forum_post_history h LEFT JOIN users u ON u.id = h.userid WHERE h.postid = $postid ORDER BY h.id DESC LIMIT 50");
	fx_page_start(fx_t("FRM_HISTORY_TITLE", "Edit history"), array(array(fx_h($f['name']), fx_forum_url($f['id'])), array(fx_h($t['subject']), fx_topic_url($t['id'])), array(fx_t("FRM_HISTORY_TITLE", "Edit history"), '')));
	echo "<div class='fx-hist'><h5>" . fx_t("FRM_HISTORY_NOW", "Now") . "</h5><pre>" . fx_h($p['body']) . "</pre></div>";
	foreach ($rows as $r)
		echo "<div class='fx-hist'><h5>" . fx_t("FRM_HISTORY_BEFORE", "Before the edit") . " &middot; " . fx_date($r['edited']) . ((int)$r['userid'] ? " &middot; " . fx_h($r['username'] ?? '?') : "") . "</h5><pre>" . fx_h($r['body']) . "</pre></div>";
	if (!$rows)
		echo "<div class='fx-empty'>" . fx_t("FRM_HISTORY_NONE", "No older versions.") . "</div>";
	fx_page_end();
}

// ---------- alerts ----------
if ($action === 'alerts') {
	loggedinonly();
	if (!$fx_p2)
		fx_error(fx_t("FRM_NEED_SQL2", "Staff: run sql/forum_v2_part2.sql first."));
	$rows = fx_rows("SELECT a.*, t.subject, t.forumid, t.deleted AS tdel, p.deleted AS pdel FROM forum_alerts a
		LEFT JOIN forum_topics t ON t.id = a.topicid LEFT JOIN forum_posts p ON p.id = a.postid
		WHERE a.userid = $fx_uid ORDER BY a.id DESC LIMIT 60");
	$users = fx_users(array_column($rows, 'from_id'));
	$types = fx_reaction_types();
	// seen once they are shown (the rows above still know which ones were new)
	SQL_Query_exec("UPDATE forum_alerts SET seen = 'yes' WHERE userid = $fx_uid AND seen = 'no'");
	$btn = fx_post_button('alertsread', array(), fx_t("FRM_ALERTS_READ", "Mark all seen"), 'fa-check-double', 'fx-btn')
		. "<a class='fx-btn' href='forums.php?action=watched'><i class='fa-solid fa-eye'></i> " . fx_t("FRM_WATCHED", "Watched topics") . "</a>";
	fx_page_start(fx_t("FRM_ALERTS", "Alerts"), array(array(fx_t("FRM_ALERTS", "Alerts"), '')), $btn);
	echo "<div class='fx-blk'><div class='fx-bh'><i class='fa-solid fa-bell'></i> " . fx_t("FRM_ALERTS", "Alerts") . "</div>";
	$shown = 0;
	foreach ($rows as $a) {
		$f = fx_forum($a['forumid']);
		if (!$a['subject'] || !fx_can_read($f) || ($a['tdel'] === 'yes' && !$fx_mod) || ($a['pdel'] === 'yes' && !$fx_mod))
			continue;   // the post is gone or the member lost access
		$shown++;
		$u = $users[(int)$a['from_id']] ?? null;
		$topic = "<a href='" . fx_post_url($a['postid']) . "'>" . fx_h($a['subject']) . "</a>";
		switch ($a['type']) {
			case 'reply':    $txt = sprintf(fx_t("FRM_AL_REPLY", "%s replied to the topic %s"), fx_user($u), $topic); $ic = 'fa-reply'; break;
			case 'quote':    $txt = sprintf(fx_t("FRM_AL_QUOTE", "%s quoted your post in %s"), fx_user($u), $topic); $ic = 'fa-quote-right'; break;
			case 'mention':  $txt = sprintf(fx_t("FRM_AL_MENTION", "%s mentioned you in %s"), fx_user($u), $topic); $ic = 'fa-at'; break;
			case 'reaction': $txt = sprintf(fx_t("FRM_AL_REACTION", "%s reacted %s to your post in %s"), fx_user($u), $types[(int)$a['extra']][0] ?? '', $topic); $ic = 'fa-face-smile'; break;
			case 'best':     $txt = sprintf(fx_t("FRM_AL_BEST", "%s chose your post as the best answer in %s"), fx_user($u), $topic); $ic = 'fa-circle-check'; break;
			default:         $txt = $topic; $ic = 'fa-bell';
		}
		echo "<div class='fx-alert" . ($a['seen'] === 'no' ? " is-new" : "") . "'>" . fx_avatar($u, 'sm') . "<span class='fx-al-ic'><i class='fa-solid $ic'></i></span><div>$txt<small>" . fx_date($a['added']) . "</small></div></div>";
	}
	if (!$shown)
		echo "<div class='fx-empty'><i class='fa-regular fa-bell-slash'></i> " . fx_t("FRM_ALERTS_NONE", "No alerts yet.") . "</div>";
	echo "</div>";
	// old seen alerts of this member are removed
	SQL_Query_exec("DELETE FROM forum_alerts WHERE userid = $fx_uid AND seen = 'yes' AND added < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 60 DAY)");
	fx_page_end();
}

// ---------- watched topics ----------
if ($action === 'watched') {
	loggedinonly();
	if (!$fx_p2)
		fx_error(fx_t("FRM_NEED_SQL2", "Staff: run sql/forum_v2_part2.sql first."));
	$ids = fx_readable_ids();
	$topics = $ids ? fx_rows("SELECT t.*, " . fx_unread_sql() . " AS unread, lp.userid AS lp_user, lp.added AS lp_added FROM forum_watch w
		JOIN forum_topics t ON t.id = w.topicid" . fx_unread_join() . "
		WHERE w.userid = $fx_uid AND t.deleted = 'no' AND t.forumid IN (" . implode(",", $ids) . ") ORDER BY t.lastpost DESC LIMIT 200") : array();
	$users = fx_users(array_column($topics, 'lp_user'));
	fx_page_start(fx_t("FRM_WATCHED", "Watched topics"), array(array(fx_t("FRM_WATCHED", "Watched topics"), '')));
	echo "<div class='fx-blk'><div class='fx-bh'><i class='fa-solid fa-eye'></i> " . fx_t("FRM_WATCHED", "Watched topics") . "<small>" . count($topics) . "</small></div>";
	foreach ($topics as $tp) {
		$f = fx_forum($tp['forumid']);
		$lu = $users[(int)$tp['lp_user']] ?? null;
		echo "<div class='fx-tr" . ((int)$tp['unread'] ? " is-new" : "") . "'>" . fx_avatar($lu, 'sm') . "<div class='t'>" . fx_prefix($tp['prefix_id'])
			. "<a href='" . fx_topic_url($tp['id'], (int)$tp['unread'] ? 'last' : 1) . "'>" . fx_h($tp['subject']) . "</a><small>" . fx_h($f['name'] ?? '') . "</small></div>"
			. "<div class='fx-st'>" . fx_post_button('unwatch', array('topicid' => $tp['id'], 'back' => 'watched'), fx_t("FRM_UNWATCH", "Unwatch"), 'fa-eye-slash', 'fx-btn is-sm') . "</div>"
			. "<div class='fx-last'><div>" . fx_user($lu) . "<br><small>" . fx_date($tp['lp_added']) . "</small></div></div></div>";
	}
	if (!$topics)
		echo "<div class='fx-empty'>" . fx_t("FRM_WATCHED_NONE", "You do not watch any topic. Topics you start or answer are watched automatically.") . "</div>";
	echo "</div>";
	fx_page_end();
}

// ---------- one forum ----------
if ($action === 'viewforum') {
	$forumid = (int)($_GET['forumid'] ?? 0);
	$f = fx_forum($forumid);
	if (!fx_can_read($f))
		fx_error(fx_t("FRM_NO_ACCESS", "You do not have access to this forum."));
	$prefix = (int)($_GET['prefix'] ?? 0);
	$where = "t.forumid = $forumid" . ($fx_mod ? "" : " AND t.deleted = 'no'") . ($prefix ? " AND t.prefix_id = $prefix" : "");
	$total = (int)fx_val("SELECT COUNT(*) FROM forum_topics t WHERE $where");
	$pages = max(1, (int)ceil($total / $FX['tpp']));
	$page = max(1, min($pages, (int)($_GET['page'] ?? 1)));
	$topics = fx_rows("SELECT t.*" . ($fx_uid ? ", " . fx_unread_sql() . " AS unread" : ", 0 AS unread") . ", lp.userid AS lp_user, lp.added AS lp_added
		FROM forum_topics t" . ($fx_uid ? fx_unread_join() : " LEFT JOIN forum_posts lp ON lp.id = t.lastpost ") . "
		WHERE $where ORDER BY t.sticky = 'yes' DESC, t.lastpost DESC LIMIT " . (($page - 1) * $FX['tpp']) . ", {$FX['tpp']}");
	$tids = array_map('intval', array_column($topics, 'id'));
	$counts = array();
	if ($tids)
		foreach (fx_rows("SELECT topicid, COUNT(*) AS n, MIN(added) AS started FROM forum_posts WHERE topicid IN (" . implode(",", $tids) . ") AND deleted = 'no' GROUP BY topicid") as $r)
			$counts[(int)$r['topicid']] = $r;
	$users = fx_users(array_merge(array_column($topics, 'userid'), array_column($topics, 'lp_user')));

	$crumbs = array();
	if (!empty($f['parent_id']) && ($pf = fx_forum($f['parent_id'])))
		$crumbs[] = array(fx_h($pf['name']), fx_forum_url($pf['id']));
	$crumbs[] = array(fx_h($f['name']), '');
	$btn = fx_can_write($f) ? "<a class='fx-btn is-pri' href='forums.php?action=newtopic&amp;forumid=$forumid'><i class='fa-solid fa-pen-to-square'></i> " . fx_t("FRM_NEW_TOPIC", "New topic") . "</a>" : "";
	fx_page_start($f['name'], $crumbs, $btn);

	// sub-forums
	$subs = array_filter(fx_forums(), function ($x) use ($forumid) { return (int)$x['parent_id'] === $forumid && fx_can_read($x); });
	if ($subs) {
		echo "<div class='fx-blk'><div class='fx-bh'><i class='fa-solid fa-folder-tree'></i> " . fx_t("FRM_SUBFORUMS", "Sub-forums") . "</div>";
		foreach ($subs as $s)
			echo "<div class='fx-node' style='--c:" . fx_h($s['color'] ?: 'var(--link)') . "'><span class='fx-ni'><i class='fa-solid " . fx_h($s['icon'] ?: 'fa-comments') . "'></i></span><div class='fx-nt'><a href='" . fx_forum_url($s['id']) . "'>" . fx_h($s['name']) . "</a><small>" . fx_h($s['description']) . "</small></div></div>";
		echo "</div>";
	}

	echo "<div class='fx-blk' style='--c:" . fx_h($f['color'] ?: 'var(--link)') . "'><div class='fx-bh'><i class='fa-solid " . fx_h($f['icon'] ?: 'fa-comments') . "'></i> " . fx_h($f['name']) . "<small>" . sprintf(fx_t("FRM_N_TOPICS", "%s topics"), number_format($total)) . "</small></div>";
	if (fx_prefixes()) {
		echo "<div class='fx-filters'><a href='" . fx_forum_url($forumid) . "' class='" . (!$prefix ? "is-on" : "") . "'>" . fx_t("FRM_ALL", "All") . "</a>";
		foreach (fx_prefixes() as $pid => $pp)
			echo "<a href='" . fx_forum_url($forumid, 1, "&amp;prefix=$pid") . "' class='" . ($prefix === $pid ? "is-on" : "") . "'>" . fx_prefix($pid) . "</a>";
		echo "</div>";
	}
	foreach ($topics as $tp) {
		$tid = (int)$tp['id'];
		$su = $users[(int)$tp['userid']] ?? null;
		$lu = $users[(int)$tp['lp_user']] ?? null;
		$n = (int)($counts[$tid]['n'] ?? 0);
		$cls = "fx-tr" . ($tp['sticky'] === 'yes' ? " is-sticky" : "") . ((int)$tp['unread'] ? " is-new" : "") . ($tp['deleted'] === 'yes' ? " is-deleted" : "");
		echo "<div class='$cls" . ($fx_mod ? " has-chk" : "") . "'>" . ($fx_mod ? "<input type='checkbox' class='fx-chk' name='tids[]' value='$tid' form='fxMassT' aria-label='#$tid'>" : "") . fx_avatar($su, 'sm') . "<div class='t'>"
			. ($tp['sticky'] === 'yes' ? "<i class='fa-solid fa-thumbtack fx-ic pin'></i>" : "")
			. ($tp['locked'] === 'yes' ? "<i class='fa-solid fa-lock fx-ic lock'></i>" : "")
			. ((int)($tp['best_post_id'] ?? 0) ? "<i class='fa-solid fa-circle-check fx-ic ok' title='" . fx_h(fx_t("FRM_HAS_BEST", "Has a best answer")) . "'></i>" : "")
			. fx_prefix($tp['prefix_id']) . "<a href='" . fx_topic_url($tid, (int)$tp['unread'] ? 'last' : 1) . "'>" . fx_h($tp['subject']) . "</a>"
			. fx_minipager($tid, (int)ceil($n / $FX['ppp']))
			. "<small>" . fx_user($su) . " &middot; " . fx_date($counts[$tid]['started'] ?? '', true) . ($tp['deleted'] === 'yes' ? " &middot; <b style='color:var(--danger)'>" . fx_t("FRM_DELETED", "deleted") . "</b>" : "") . "</small></div>"
			. "<div class='fx-st'><b>" . number_format(max(0, $n - 1)) . "</b><small>" . fx_t("FRM_REPLIES", "replies") . " &middot; " . number_format((int)$tp['views']) . "</small></div>"
			. "<div class='fx-last'>" . fx_avatar($lu, 'xs') . "<div>" . fx_user($lu) . "<br><small><a href='" . fx_post_url($tp['lastpost']) . "'>" . fx_date($tp['lp_added']) . "</a></small></div></div></div>";
	}
	if (!$topics)
		echo "<div class='fx-empty'>" . fx_t("FRM_NO_TOPICS", "No topics yet.") . "</div>";
	if ($fx_mod && $topics) {   // inline moderation bar (the checkboxes belong to this form through form='fxMassT')
		echo "<form id='fxMassT' class='fx-mass' method='post' action='forums.php?action=masstopics'>" . tt_csrf_field() . "<input type='hidden' name='fromforum' value='$forumid'>"
			. "<label class='fx-mass-all'><input type='checkbox' data-fxall='fxMassT'> " . fx_t("FRM_MASS_ALL", "All") . "</label><span class='fx-mass-n'>" . sprintf(fx_t("FRM_MASS_SELECTED", "%s selected"), "<b>0</b>") . "</span>"
			. "<select name='op' data-fxop><option value=''>" . fx_t("FRM_MASS_CHOOSE", "- action -") . "</option>"
			. "<option value='move'>" . fx_t("FRM_MOVE", "Move") . "</option><option value='merge'>" . fx_t("FRM_MERGE", "Merge into the oldest") . "</option>"
			. "<option value='lock'>" . fx_t("FRM_LOCK", "Lock") . "</option><option value='unlock'>" . fx_t("FRM_UNLOCK", "Unlock") . "</option>"
			. "<option value='stick'>" . fx_t("FRM_STICK", "Stick") . "</option><option value='unstick'>" . fx_t("FRM_UNSTICK", "Unstick") . "</option>"
			. ($fx_mod_del ? "<option value='delete'>" . fx_t("FRM_DELETE", "Delete") . "</option>" : "") . "<option value='restore'>" . fx_t("FRM_RESTORE", "Restore") . "</option></select>"
			. "<select name='forumid' data-fxfor='move' hidden>";
		foreach (fx_forums() as $fid => $ff)
			if (fx_can_read($ff) && $fid !== $forumid) echo "<option value='$fid'>" . fx_h(($ff['catname'] ? $ff['catname'] . " / " : "") . $ff['name']) . "</option>";
		echo "</select><button type='submit' class='fx-btn is-pri is-sm' data-msg='" . fx_h(fx_t("FRM_MASS_Q", "Do this with the ticked items?")) . "'><i class='fa-solid fa-bolt'></i> " . fx_t("FRM_MASS_GO", "Go") . "</button></form>";
	}
	echo "</div>" . fx_pager($pages, $page, function ($i) use ($forumid, $prefix) { return fx_forum_url($forumid, $i, $prefix ? "&amp;prefix=$prefix" : ""); });
	fx_page_end();
}

// ---------- unread topics ----------
if ($action === 'viewunread') {
	loggedinonly();
	$ids = fx_readable_ids();
	$topics = $ids ? fx_rows("SELECT t.*, lp.userid AS lp_user, lp.added AS lp_added FROM forum_topics t" . fx_unread_join() . "
		WHERE t.forumid IN (" . implode(",", $ids) . ") AND t.deleted = 'no' AND " . fx_unread_sql() . " ORDER BY t.lastpost DESC LIMIT 100") : array();
	$users = fx_users(array_column($topics, 'lp_user'));
	$btn = fx_post_button('catchup', array(), fx_t("FRM_MARK_READ", "Mark all read"), 'fa-check-double', 'fx-btn');
	fx_page_start(fx_t("FRM_NEW_POSTS", "New posts"), array(array(fx_t("FRM_NEW_POSTS", "New posts"), '')), $btn);
	echo "<div class='fx-blk'><div class='fx-bh'><i class='fa-regular fa-envelope-open'></i> " . fx_t("FRM_NEW_POSTS", "New posts") . "<small>" . count($topics) . "</small></div>";
	foreach ($topics as $tp) {
		$f = fx_forum($tp['forumid']);
		$lu = $users[(int)$tp['lp_user']] ?? null;
		echo "<div class='fx-tr is-new'>" . fx_avatar($lu, 'sm') . "<div class='t'>" . fx_prefix($tp['prefix_id']) . "<a href='" . fx_topic_url($tp['id'], 'last') . "'>" . fx_h($tp['subject']) . "</a><small>" . fx_h($f['name'] ?? '') . "</small></div><div class='fx-st'></div><div class='fx-last'><div>" . fx_user($lu) . "<br><small>" . fx_date($tp['lp_added']) . "</small></div></div></div>";
	}
	if (!$topics)
		echo "<div class='fx-empty'><i class='fa-solid fa-circle-check'></i> " . fx_t("FRM_ALL_READ", "You have read everything.") . "</div>";
	echo "</div>";
	fx_page_end();
}

// ---------- search ----------
if ($action === 'search') {
	$kw = trim(mb_substr((string)($_GET['keywords'] ?? ''), 0, 60));
	fx_page_start(fx_t("FRM_SEARCH", "Search"), array(array(fx_t("FRM_SEARCH", "Search"), '')));
	echo "<div class='fx-blk'><div class='fx-bh'><i class='fa-solid fa-magnifying-glass'></i> " . fx_t("FRM_SEARCH", "Search") . "</div><div style='padding:14px 16px'>"
		. "<form method='get' action='forums.php' style='display:flex;gap:8px'><input type='hidden' name='action' value='search'><input type='search' name='keywords' value='" . fx_h($kw) . "' minlength='3' maxlength='60' style='flex:1' placeholder='" . fx_h(fx_t("FRM_SEARCH_PH", "Search the forum...")) . "'><button class='fx-btn is-pri' type='submit'><i class='fa-solid fa-magnifying-glass'></i> " . fx_t("FRM_SEARCH", "Search") . "</button></form></div>";
	if (mb_strlen($kw) >= 3) {
		$ids = fx_readable_ids();
		$like = sqlesc('%' . addcslashes($kw, '%_\\') . '%');
		$rows = $ids ? fx_rows("SELECT p.id, p.body, p.added, p.userid, t.id AS tid, t.subject, t.prefix_id, t.forumid FROM forum_posts p JOIN forum_topics t ON t.id = p.topicid
			WHERE t.forumid IN (" . implode(",", $ids) . ") AND p.deleted = 'no' AND t.deleted = 'no' AND (p.body LIKE $like OR t.subject LIKE $like)
			ORDER BY p.id DESC LIMIT 50") : array();
		$users = fx_users(array_column($rows, 'userid'));
		foreach ($rows as $r) {
			$snip = mb_substr(trim(preg_replace('~\[[^\]]{1,40}\]~', ' ', (string)$r['body'])), 0, 180);
			echo "<div class='fx-tr'>" . fx_avatar($users[(int)$r['userid']] ?? null, 'sm') . "<div class='t'>" . fx_prefix($r['prefix_id']) . "<a href='" . fx_post_url($r['id']) . "'>" . fx_h($r['subject']) . "</a><small>" . fx_h($snip) . "</small></div><div class='fx-st'></div><div class='fx-last'><div>" . fx_user($users[(int)$r['userid']] ?? null) . "<br><small>" . fx_date($r['added']) . "</small></div></div></div>";
		}
		if (!$rows)
			echo "<div class='fx-empty'>" . fx_t("FRM_NOTHING_FOUND", "Nothing found.") . "</div>";
	} elseif ($kw !== '') {
		echo "<div class='fx-empty'>" . fx_t("FRM_SEARCH_MIN", "Please type at least 3 characters.") . "</div>";
	}
	echo "</div>";
	fx_page_end();
}

/* ---------- forum home ---------- */
$forums = fx_forums();
$readable = fx_readable_ids();
$stats = array();
if ($readable) {
	$in = implode(",", $readable);
	foreach (fx_rows("SELECT forumid, COUNT(*) AS topics, MAX(lastpost) AS lastpost FROM forum_topics WHERE forumid IN ($in) AND deleted = 'no' GROUP BY forumid") as $r)
		$stats[(int)$r['forumid']] = $r;
	foreach (fx_rows("SELECT t.forumid, COUNT(*) AS posts FROM forum_posts p JOIN forum_topics t ON t.id = p.topicid WHERE t.forumid IN ($in) AND t.deleted = 'no' AND p.deleted = 'no' GROUP BY t.forumid") as $r)
		$stats[(int)$r['forumid']]['posts'] = (int)$r['posts'];
}
$lastIds = array_filter(array_map(function ($s) { return (int)($s['lastpost'] ?? 0); }, $stats));
$last = array();
if ($lastIds)
	foreach (fx_rows("SELECT p.id, p.userid, p.added, t.id AS tid, t.subject FROM forum_posts p JOIN forum_topics t ON t.id = p.topicid WHERE p.id IN (" . implode(",", $lastIds) . ")") as $r)
		$last[(int)$r['id']] = $r;
$unreadForums = array();
if ($fx_uid && $readable)
	foreach (fx_rows("SELECT DISTINCT t.forumid FROM forum_topics t" . fx_unread_join() . " WHERE t.forumid IN (" . implode(",", $readable) . ") AND t.deleted = 'no' AND " . fx_unread_sql()) as $r)
		$unreadForums[(int)$r['forumid']] = true;
$latest = $readable ? fx_rows("SELECT p.id, p.userid, p.added, t.subject, t.prefix_id FROM forum_posts p JOIN forum_topics t ON t.id = p.topicid
	WHERE t.forumid IN (" . implode(",", $readable) . ") AND t.deleted = 'no' AND p.deleted = 'no' ORDER BY p.id DESC LIMIT 6") : array();
$online = fx_rows("SELECT id, username, class FROM users WHERE enabled = 'yes' AND last_access >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL {$FX['online']} MINUTE) AND privacy <> 'strong' ORDER BY last_access DESC LIMIT 40");
$users = fx_users(array_merge(array_column($last, 'userid'), array_column($latest, 'userid')));

$btn = $fx_uid ? fx_post_button('catchup', array(), fx_t("FRM_MARK_READ", "Mark all read"), 'fa-check-double', 'fx-btn') : '';
if ($fx_uid && $fx_cls >= (int)tt_cfg('FORUM_ADMIN_CLASS', 8) && tt_page_exists('forum-manager'))
	$btn .= "<a class='fx-btn' href='forum-manager.php' title='" . fx_h(fx_t("FM_TITLE", "Forum manager")) . "'><i class='fa-solid fa-sliders'></i></a>";
fx_page_start(fx_t("FORUMS", "Forum"), array(), $btn);
echo "<div class='fx-grid'><div>";

// categories -> forums (sub-forums are listed under their parent)
$byCat = array();
foreach ($forums as $id => $f)
	if (fx_can_read($f) && (int)$f['parent_id'] === 0)
		$byCat[(int)$f['category']][] = $f;
$subsOf = array();
foreach ($forums as $id => $f)
	if ((int)$f['parent_id'] > 0 && fx_can_read($f))
		$subsOf[(int)$f['parent_id']][] = $f;
$cats = fx_rows("SELECT * FROM forumcats ORDER BY sort, id");
$cats[] = array('id' => 0, 'name' => fx_t("FRM_OTHER", "Other"));
$colors = array('var(--info,#4c9be8)', '#b98cff', 'var(--success,#2fb37a)', 'var(--warning,#e0a800)', 'var(--danger,#e5534b)', '#3fd0c9');
foreach ($cats as $ci => $cat) {
	$list = $byCat[(int)$cat['id']] ?? array();
	if (!$list)
		continue;
	$cc = $colors[$ci % count($colors)];
	echo "<section class='fx-blk' style='--c:$cc'><div class='fx-bh'><i class='fa-solid fa-layer-group'></i> " . fx_h($cat['name']) . "<small>" . sprintf(fx_t("FRM_N_FORUMS", "%s forums"), count($list)) . "</small></div>";
	foreach ($list as $f) {
		$fid = (int)$f['id'];
		$s = $stats[$fid] ?? array();
		$lp = $last[(int)($s['lastpost'] ?? 0)] ?? null;
		$fc = ($f['color'] && preg_match('/^#[0-9a-f]{6}$/i', $f['color'])) ? $f['color'] : $cc;
		echo "<div class='fx-node' style='--c:$fc'><span class='fx-ni" . (isset($unreadForums[$fid]) ? " is-new" : "") . "'><i class='fa-solid " . fx_h($f['icon'] ?: 'fa-comments') . "'></i></span>"
			. "<div class='fx-nt'><a href='" . fx_forum_url($fid) . "'>" . fx_h($f['name']) . "</a><small>" . fx_h($f['description']) . "</small>";
		if (!empty($subsOf[$fid])) {
			echo "<div class='fx-subs'>";
			foreach ($subsOf[$fid] as $sf)
				echo "<a href='" . fx_forum_url($sf['id']) . "'><i class='fa-solid fa-turn-up fa-rotate-90'></i>" . fx_h($sf['name']) . "</a>";
			echo "</div>";
		}
		echo "</div><div class='fx-st'><b>" . number_format((int)($s['topics'] ?? 0)) . "</b><small>" . fx_t("FRM_TOPICS", "topics") . "</small></div>"
			. "<div class='fx-st'><b>" . number_format((int)($s['posts'] ?? 0)) . "</b><small>" . fx_t("FRM_POSTS_LC", "posts") . "</small></div>";
		if ($lp) {
			$lu = $users[(int)$lp['userid']] ?? null;
			echo "<div class='fx-last'>" . fx_avatar($lu, 'xs') . "<div><a class='t' href='" . fx_post_url($lp['id']) . "'>" . fx_h($lp['subject']) . "</a><small>" . fx_h($lu['username'] ?? '?') . " &middot; " . fx_date($lp['added']) . "</small></div></div>";
		} else {
			echo "<div class='fx-last fx-muted'>" . fx_t("FRM_NO_POSTS", "No posts.") . "</div>";
		}
		echo "</div>";
	}
	echo "</section>";
}
if (!$byCat)
	echo "<div class='fx-blk'><div class='fx-empty'>" . fx_t("FRM_NO_FORUMS", "There are no forums yet.") . "</div></div>";
echo "</div><aside class='fx-side'>";

// side column
$totTopics = $readable ? (int)fx_val("SELECT COUNT(*) FROM forum_topics WHERE deleted = 'no' AND forumid IN (" . implode(",", $readable) . ")") : 0;
$totPosts = array_sum(array_map(function ($s) { return (int)($s['posts'] ?? 0); }, $stats));
$members = (int)fx_val("SELECT COUNT(*) FROM users WHERE enabled = 'yes' AND status = 'confirmed'");
$newest = fx_row("SELECT id, username, class FROM users WHERE enabled = 'yes' AND status = 'confirmed' ORDER BY id DESC LIMIT 1");
echo "<div class='fx-sbx'><h4><i class='fa-solid fa-chart-simple'></i>" . fx_t("FRM_STATS", "Forum statistics") . "</h4>"
	. "<div class='fx-kv'><span>" . fx_t("FRM_TOPICS_UC", "Topics") . "</span><b>" . number_format($totTopics) . "</b></div>"
	. "<div class='fx-kv'><span>" . fx_t("FRM_POSTS", "Posts") . "</span><b>" . number_format($totPosts) . "</b></div>"
	. "<div class='fx-kv'><span>" . fx_t("FRM_MEMBERS", "Members") . "</span><b>" . number_format($members) . "</b></div>"
	. ($newest ? "<div class='fx-kv'><span>" . fx_t("FRM_NEWEST", "Newest member") . "</span><b>" . fx_user($newest) . "</b></div>" : "") . "</div>";
echo "<div class='fx-sbx'><h4><i class='fa-solid fa-signal'></i>" . sprintf(fx_t("FRM_ONLINE_N", "Online now &middot; %s"), count($online)) . "</h4><div class='fx-chips'>";
foreach ($online as $o)
	echo "<a href='" . fx_user_url($o['id']) . "' style='color:" . fx_class_color($o['class']) . "'>" . fx_h($o['username']) . "</a>";
if (!$online)
	echo "<span class='fx-muted'>-</span>";
echo "</div></div>";
echo "<div class='fx-sbx'><h4><i class='fa-solid fa-fire'></i>" . fx_t("FRM_LATEST", "Latest posts") . "</h4>";
foreach ($latest as $r) {
	$lu = $users[(int)$r['userid']] ?? null;
	echo "<div class='fx-last' style='padding:6px 0'>" . fx_avatar($lu, 'xs') . "<div><a class='t' href='" . fx_post_url($r['id']) . "'>" . fx_h($r['subject']) . "</a><small>" . fx_h($lu['username'] ?? '?') . " &middot; " . fx_date($r['added']) . "</small></div></div>";
}
if (!$latest)
	echo "<span class='fx-muted'>-</span>";
echo "</div></aside></div>";
fx_page_end();
