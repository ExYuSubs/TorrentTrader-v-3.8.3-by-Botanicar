<?php
#================================#
#       TorrentTrader 3.8.3      #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#
#
#  blocks/latest_forumpost_block.php - latest forum topics (28.11.2026, forum v2 look)
#
#  - the same look as the new forum: forum icon in its colour, thread prefix,
#    avatar of the last poster, "2 hours ago", replies / views, best answer
#    and locked / sticky marks, a dot on topics with new posts
#  - permissions as in forums.php: the visitor sees only topics of forums his
#    class can read (guests: only forums with "guests can read"); deleted
#    topics and posts are never shown
#  - one query for the topics, one for the forums, one for the users
#    (the old block ran 5 queries per topic)
#  - number of topics: FORUM_BLOCK_TOPICS in config.php (default 5)
#  - works with the old forum tables too (before sql/forum_v2_install.sql)
#

// forum phrases (languages/<language>_forum.php from forum v2), if not loaded yet
if (!isset($GLOBALS['LANG']['FRM_NEW_POSTS'])) {
	$lfpLang = 'languages/' . basename((string)($GLOBALS['LANGUAGE'] ?? 'english.php'), '.php') . '_forum.php';
	if (!is_file($lfpLang))
		$lfpLang = 'languages/english_forum.php';
	if (is_file($lfpLang) && is_array($lfpPhrases = include $lfpLang))
		$GLOBALS['LANG'] = (isset($GLOBALS['LANG']) && is_array($GLOBALS['LANG']) ? $GLOBALS['LANG'] : array()) + $lfpPhrases;
}

begin_frame(T_("LATEST_FORUMS_POSTS"));

if (!$site_config["MEMBERSONLY"] || $CURUSER) {
	$h = static function ($s) { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
	$uid = (int)($CURUSER["id"] ?? 0);
	$cls = $uid ? (int)get_user_class() : 0;
	$limit = max(1, min(15, (int)($site_config["FORUM_BLOCK_TOPICS"] ?? 5)));
	$v2 = function_exists('tt_ex_col') && tt_ex_col('forum_topics', 'deleted') && tt_ex_col('forum_forums', 'icon');

	// forums the visitor may read
	$forums = array();
	$res = SQL_Query_exec("SELECT * FROM forum_forums");
	while ($res && ($f = mysqli_fetch_assoc($res))) {
		$ok = $uid ? $cls >= (int)$f["minclassread"] : (!empty($site_config["FORUMS_GUESTREAD"]) && ($f["guest_read"] ?? "no") === "yes");
		if ($ok)
			$forums[(int)$f["id"]] = $f;
	}

	$topics = array();
	if ($forums) {
		$in = implode(",", array_keys($forums));
		$notDel = $v2 ? " AND t.deleted = 'no'" : "";
		$postNotDel = $v2 ? " AND p.deleted = 'no'" : "";
		$res = SQL_Query_exec("SELECT t.*, lp.userid AS lp_user, lp.added AS lp_added,
				(SELECT COUNT(*) FROM forum_posts p WHERE p.topicid = t.id$postNotDel) AS posts"
			. ($uid ? ", r.lastpostread" : ", NULL AS lastpostread") . "
			FROM forum_topics t JOIN forum_posts lp ON lp.id = t.lastpost"
			. ($uid ? " LEFT JOIN forum_readposts r ON r.topicid = t.id AND r.userid = $uid" : "") . "
			WHERE t.forumid IN ($in)$notDel ORDER BY t.lastpost DESC LIMIT $limit");
		while ($res && ($r = mysqli_fetch_assoc($res)))
			$topics[] = $r;
	}

	// users (last posters) and prefixes in one query each
	$users = array();
	$ids = array_values(array_unique(array_filter(array_map('intval', array_column($topics, 'lp_user')))));
	if ($ids) {
		$res = SQL_Query_exec("SELECT id, username, class, avatar FROM users WHERE id IN (" . implode(",", $ids) . ")");
		while ($res && ($u = mysqli_fetch_assoc($res)))
			$users[(int)$u["id"]] = $u;
	}
	$prefixes = array();
	if ($v2 && tt_ex_table('forum_prefixes')) {
		$res = SQL_Query_exec("SELECT * FROM forum_prefixes");
		while ($res && ($p = mysqli_fetch_assoc($res)))
			$prefixes[(int)$p["id"]] = $p;
	}
	$bs = (tt_t("FRM_LANG_CODE", "en") === "bs") || (stripos((string)($GLOBALS['LANGUAGE'] ?? ''), 'bosn') !== false);

	$classColor = static function ($c) use ($site_config) {
		$keys = array(1 => 'user_color', 2 => 'power_user_color', 3 => 'vip_color', 4 => 'uploader_color', 5 => 'moderator_color',
			6 => 'super_moderator_color', 7 => 'administrator_color', 8 => 'siteowner_color', 9 => 'system_color');
		$v = (string)($site_config[$keys[(int)$c] ?? ''] ?? '');
		return preg_match('/^(#[0-9a-fA-F]{3,6}|[a-zA-Z]{3,20})$/', $v) ? $v : 'var(--link)';
	};
	$ago = static function ($dt) use ($h) {
		if (!$dt || strncmp($dt, '0000', 4) === 0)
			return '';
		$ts = sql_timestamp_to_unix_timestamp($dt);
		$full = date("d.m.Y H:i", strtotime(utc_to_tz($dt)));
		if (gmtime() >= $ts && gmtime() - $ts < 7 * 86400)
			return "<time title='" . $h($full) . "'>" . $h(sprintf(tt_t("FRM_AGO", "%s ago"), get_elapsed_time($ts))) . "</time>";
		return "<time>" . $h($full) . "</time>";
	};
	$palette = array('#4c9be8', '#b98cff', '#2fb37a', '#e0a800', '#e5534b', '#3fd0c9');
	?>
<style>
.lfp{--l-c1:var(--surface,#121f38);--l-c2:var(--surface-2,#16274a);--l-ln:var(--border,#22365c);--l-ln2:var(--border-strong,#2a4170);--l-tx:var(--text,#e6edf7);--l-mu:var(--text-muted,#93a4c3);--l-ac:var(--link,#7fb2f0);text-align:left;color:var(--l-tx)}
.lfp *{box-sizing:border-box}
.lfp a{text-decoration:none}.lfp a:hover{text-decoration:underline}
.lfp-row{display:grid;grid-template-columns:42px minmax(0,1fr) 92px minmax(0,190px);gap:14px;align-items:center;padding:11px 14px;border-bottom:1px dotted var(--l-ln2);transition:background .15s}
.lfp-row:hover{background:color-mix(in srgb,var(--l-ac) 6%,transparent)}
.lfp-ic{position:relative;width:40px;height:40px;border-radius:11px;display:grid;place-items:center;font-size:16px;color:var(--c);background:color-mix(in srgb,var(--c) 15%,transparent)}
.lfp-row.is-new .lfp-ic::after{content:"";position:absolute;top:-3px;right:-3px;width:10px;height:10px;border-radius:50%;background:var(--warning,#e0a800);border:2px solid var(--l-c1)}
.lfp-t{min-width:0}
.lfp-t>a{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-weight:500;font-size:14px;color:var(--l-mu)}
.lfp-row.is-new .lfp-t>a{font-weight:700;color:var(--l-tx)}
.lfp-t small{display:block;margin-top:2px;color:var(--l-mu);font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.lfp-t small a{color:var(--l-mu)}
.lfp-pf{display:inline-block;padding:0 7px;border-radius:5px;font-size:10.5px;font-weight:800;margin-right:6px;color:#0b1526;background:var(--c);vertical-align:1px}
.lfp-mk{margin-right:5px;font-size:12px}.lfp-mk.pin{color:var(--warning,#e0a800)}.lfp-mk.lock{color:var(--danger,#e5534b)}.lfp-mk.ok{color:var(--success,#2fb37a)}
.lfp-st{display:flex;flex-direction:column;align-items:flex-start;gap:3px;font-size:12.5px;color:var(--l-mu);padding-left:14px}
.lfp-st b{color:var(--l-tx)}
.lfp-st span i{display:inline-block;width:20px;opacity:.8}
.lfp-last{display:flex;gap:9px;align-items:center;min-width:0}
.lfp-last>div{min-width:0;line-height:1.3}
.lfp-last .tt-avatar{flex:0 0 auto}
.lfp-last b{display:block;font-size:12.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.lfp-last small{color:var(--l-mu);font-size:10.5px;letter-spacing:.01em}
.lfp-foot{display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end;padding:10px 14px}
.lfp-btn{display:inline-flex;align-items:center;gap:7px;height:30px;padding:0 12px;border-radius:9px;border:1px solid var(--l-ln2);background:var(--l-c2);color:var(--l-tx)!important;font-size:12.5px;font-weight:700;text-decoration:none!important}
.lfp-btn:hover{border-color:var(--l-ac)}
.lfp-btn.is-pri{background:linear-gradient(135deg,#2f6fd6,#4c9be8);border:0;color:#fff!important}
.lfp-empty{padding:22px;text-align:center;color:var(--l-mu)}
@media (max-width:760px){.lfp-row{grid-template-columns:40px minmax(0,1fr)}.lfp-st{display:none}.lfp-last{grid-column:2}}
</style>
	<?php
	echo "<div class='lfp'>";
	foreach ($topics as $i => $t) {
		$tid = (int)$t["id"];
		$f = $forums[(int)$t["forumid"]];
		$fc = ($v2 && preg_match('/^#[0-9a-f]{6}$/i', (string)$f["color"])) ? $f["color"] : $palette[(int)$f["category"] % count($palette)];
		$icon = ($v2 && preg_match('/^fa-[a-z0-9-]{1,36}$/', (string)$f["icon"])) ? $f["icon"] : 'fa-comments';
		$u = $users[(int)$t["lp_user"]] ?? null;
		$unread = $uid && ($t["lastpostread"] === null ? (gmtime() - sql_timestamp_to_unix_timestamp($t["lp_added"]) < 30 * 86400) : (int)$t["lastpostread"] < (int)$t["lastpost"]);
		$replies = max(0, (int)$t["posts"] - 1);
		$url = "forums.php?action=" . ($unread ? "findpost&amp;postid=" . (int)$t["lastpost"] : "viewtopic&amp;topicid=$tid&amp;page=last");
		$pf = '';
		if ($v2 && !empty($t["prefix_id"]) && isset($prefixes[(int)$t["prefix_id"]])) {
			$p = $prefixes[(int)$t["prefix_id"]];
			$pc = preg_match('/^#[0-9a-f]{6}$/i', $p["color"]) ? $p["color"] : '#4c9be8';
			$pf = "<span class='lfp-pf' style='--c:$pc'>" . $h($bs && $p["name_bs"] !== '' ? $p["name_bs"] : $p["name_en"]) . "</span>";
		}
		echo "<div class='lfp-row" . ($unread ? " is-new" : "") . "'>"
			. "<span class='lfp-ic' style='--c:" . $h($fc) . "' title='" . $h($f["name"]) . "'><i class='fa-solid " . $h($icon) . "'></i></span>"
			. "<div class='lfp-t'><a href='$url' title='" . $h($t["subject"]) . "'>"
			. ($t["sticky"] === 'yes' ? "<i class='fa-solid fa-thumbtack lfp-mk pin'></i>" : "")
			. ($t["locked"] === 'yes' ? "<i class='fa-solid fa-lock lfp-mk lock'></i>" : "")
			. (!empty($t["best_post_id"]) ? "<i class='fa-solid fa-circle-check lfp-mk ok'></i>" : "")
			. $pf . $h($t["subject"]) . "</a>"
			. "<small><a href='forums.php?action=viewforum&amp;forumid=" . (int)$f["id"] . "'>" . $h($f["name"]) . "</a></small></div>"
			. "<div class='lfp-st'><span title='" . $h(tt_t("FORUM_REPLIES", "Replies")) . "'><i class='fa-regular fa-message'></i><b>" . number_format($replies) . "</b></span>"
			. "<span title='" . $h(tt_t("FORUM_VIEWS", "Views")) . "'><i class='fa-regular fa-eye'></i>" . number_format((int)$t["views"]) . "</span></div>"
			. "<div class='lfp-last'>" . tt_avatar($u["avatar"] ?? '', $u["username"] ?? '', 'sm')
			. "<div>" . ($u ? "<b><a href='account-details.php?id=" . (int)$u["id"] . "' style='color:" . $h($classColor($u["class"])) . "'>" . $h($u["username"]) . "</a></b>" : "<b>?</b>")
			. "<small>" . $ago($t["lp_added"]) . "</small></div></div>"
			. "</div>";
	}
	if (!$topics)
		echo "<div class='lfp-empty'><i class='fa-regular fa-comments'></i> " . tt_t("FRM_NO_TOPICS", "No topics yet.") . "</div>";
	echo "<div class='lfp-foot'>"
		. ($uid ? "<a class='lfp-btn' href='forums.php?action=viewunread'><i class='fa-regular fa-envelope-open'></i> " . tt_t("FRM_NEW_POSTS", "New posts") . "</a>" : "")
		. "<a class='lfp-btn is-pri' href='forums.php'><i class='fa-solid fa-comments'></i> " . tt_t("FORUMS", "Forum") . "</a></div>";
	echo "</div>";
}

end_frame();
