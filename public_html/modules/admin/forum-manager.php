<?php

#================================#
#       TorrentTrader 3.8.3      #
#  Forum v2 - forum manager      #
#================================#
#
#  modules/admin/forum-manager.php - forum administration (28.11.2026, part 3)
#
#  Tabs:
#   - Forums:   categories and forums - add, edit, sort, delete; icon (Font
#               Awesome, live preview), colour, description, parent forum
#               (one level of sub-forums), read / write class, guests
#   - Prefixes: thread prefixes (English + Bosnian name, colour, order)
#   - Deleted:  soft deleted topics and posts - restore or remove for good
#   - Repair:   old posts with broken letters ("Iâ€™ve", "RijeÅ¡eno") - shows
#               the result first, repairs only what is ticked, the old text
#               is kept in the edit history (forum_post_history)
#
#  Security: class FORUM_ADMIN_CLASS (config.php, default 8 = Owner, as the old page),
#  every change is a POST with the CSRF token, every value is checked
#  (icons only fa-..., colours only #rrggbb, classes from the groups table),
#  every change goes to the site log.
#  Needs sql/forum_v2_install.sql (part 1).
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

tt_ex_need_class((int)($site_config['FORUM_ADMIN_CLASS'] ?? 8));

// forum phrases (same file as forums.php)
$fm_lang = 'languages/' . basename((string)($GLOBALS['LANGUAGE'] ?? 'english.php'), '.php') . '_forum.php';
if (!is_file($fm_lang))
	$fm_lang = 'languages/english_forum.php';
if (is_file($fm_lang)) {
	$fm_phrases = include $fm_lang;
	if (is_array($fm_phrases))
		$GLOBALS['LANG'] = (isset($GLOBALS['LANG']) && is_array($GLOBALS['LANG']) ? $GLOBALS['LANG'] : array()) + $fm_phrases;
}

if (!tt_ex_table('forum_prefixes') || !tt_ex_col('forum_forums', 'icon'))
	show_error_msg(T_("ERROR"), tt_t("FRM_NEED_SQL", "Run sql/forum_v2_install.sql first."), 1);

function fm_h($s) { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function fm_t($k, $en) { return tt_t($k, $en); }
function fm_rows($sql) { $o = array(); $r = SQL_Query_exec($sql); while ($r && ($a = mysqli_fetch_assoc($r))) $o[] = $a; return $o; }
function fm_row($sql) { $r = SQL_Query_exec($sql); return ($r && ($a = mysqli_fetch_assoc($r))) ? $a : null; }
function fm_val($sql, $d = 0) { $r = SQL_Query_exec($sql); return ($r && ($a = mysqli_fetch_row($r))) ? $a[0] : $d; }
function fm_go($tab, $extra = '') { header("Location: forum-manager.php?tab=$tab" . $extra); exit; }
function fm_log($what) { global $CURUSER; write_log("[forum admin] " . fm_h($CURUSER['username'] ?? '?') . " " . $what); }
function fm_flash($msg) { $_SESSION['fm_flash'] = $msg; }

if (session_status() !== PHP_SESSION_ACTIVE)
	@session_start();

$classes = array();
foreach (fm_rows("SELECT group_id, level FROM `groups` ORDER BY group_id") as $r)
	$classes[(int)$r['group_id']] = (string)$r['level'];
$maxClass = $classes ? max(array_keys($classes)) : 9;

$tabs = array(
	'forums'   => array('fa-folder-tree', fm_t("FM_TAB_FORUMS", "Forums")),
	'prefixes' => array('fa-tags', fm_t("FM_TAB_PREFIXES", "Prefixes")),
	'deleted'  => array('fa-trash-can', fm_t("FM_TAB_DELETED", "Deleted")),
	'repair'   => array('fa-wand-magic-sparkles', fm_t("FM_TAB_REPAIR", "Repair text")),
);
$tab = (string)($_GET['tab'] ?? $_POST['tab'] ?? 'forums');
if (!isset($tabs[$tab]))
	$tab = 'forums';

/** Repairs text that was saved as UTF-8 twice ("Å¡" -> "š", "â€™" -> "’"). Returns null when nothing to repair.
 *  Works piece by piece: only runs of characters that really form UTF-8 bytes are changed,
 *  everything else (normal š, č, words) stays as it is. Twice broken text is repaired in two rounds. */
function fm_unmojibake($s) {
	static $map = null;
	if ($map === null) {
		$map = array();
		for ($i = 0x80; $i <= 0xFF; $i++)
			$map[mb_chr($i, 'UTF-8')] = $i;   // Latin-1 range (also the 5 bytes Windows-1252 does not use)
		foreach (array(0x80 => 0x20AC, 0x82 => 0x201A, 0x83 => 0x0192, 0x84 => 0x201E, 0x85 => 0x2026, 0x86 => 0x2020, 0x87 => 0x2021,
			0x88 => 0x02C6, 0x89 => 0x2030, 0x8A => 0x0160, 0x8B => 0x2039, 0x8C => 0x0152, 0x8E => 0x017D, 0x91 => 0x2018, 0x92 => 0x2019,
			0x93 => 0x201C, 0x94 => 0x201D, 0x95 => 0x2022, 0x96 => 0x2013, 0x97 => 0x2014, 0x98 => 0x02DC, 0x99 => 0x2122, 0x9A => 0x0161,
			0x9B => 0x203A, 0x9C => 0x0153, 0x9E => 0x017E, 0x9F => 0x0178) as $byte => $cp)
			$map[mb_chr($cp, 'UTF-8')] = $byte;   // Windows-1252 letters
	}
	$orig = $s = (string)$s;
	$cls = '[\x{0080}-\x{00FF}\x{0152}\x{0153}\x{0160}\x{0161}\x{0178}\x{017D}\x{017E}\x{0192}\x{02C6}\x{02DC}\x{2013}\x{2014}\x{2018}-\x{201E}\x{2020}-\x{2022}\x{2026}\x{2030}\x{2039}\x{203A}\x{20AC}\x{2122}]';
	for ($round = 0; $round < 2; $round++) {
		$before = $s;
		$s = preg_replace_callback('/' . $cls . '{2,}/u', function ($m) use ($map) {
			$chars = mb_str_split($m[0], 1, 'UTF-8');
			$bytes = array();
			foreach ($chars as $c) $bytes[] = $map[$c] ?? -1;
			$out = '';
			$n = count($bytes);
			for ($i = 0; $i < $n; ) {
				$b = $bytes[$i];
				$len = ($b >= 0xC2 && $b <= 0xDF) ? 2 : (($b >= 0xE0 && $b <= 0xEF) ? 3 : (($b >= 0xF0 && $b <= 0xF4) ? 4 : 0));
				$ok = $len > 0 && $i + $len <= $n;
				for ($k = 1; $ok && $k < $len; $k++)
					$ok = ($bytes[$i + $k] >= 0x80 && $bytes[$i + $k] <= 0xBF);
				if ($ok) {
					$seq = '';
					for ($k = 0; $k < $len; $k++) $seq .= chr($bytes[$i + $k]);
					if (mb_check_encoding($seq, 'UTF-8')) { $out .= $seq; $i += $len; continue; }
				}
				$out .= $chars[$i];
				$i++;
			}
			return $out;
		}, $s);
		if ($s === null || $s === $before)
			break;
	}
	if ($s !== null)
		$s = preg_replace('/\x{00C2}(?=[ \t])/u', '', $s);   // "Â " left over from a broken no-break space
	return ($s !== null && $s !== $orig) ? $s : null;
}

/* =====================================================================
   POST: SAVE
   ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	tt_csrf_require();
	$do = (string)($_POST['do'] ?? '');

	// ---------- categories ----------
	if ($do === 'cat_save') {
		$id = (int)($_POST['id'] ?? 0);
		$name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 60);
		$sort = max(0, min(999, (int)($_POST['sort'] ?? 0)));
		if ($name === '') { fm_flash(fm_t("FM_NAME_NEEDED", "A name is needed.")); fm_go('forums'); }
		if ($id) {
			SQL_Query_exec("UPDATE forumcats SET name = " . sqlesc($name) . ", sort = $sort WHERE id = $id");
			fm_log("edited forum category #$id (" . fm_h($name) . ")");
		} else {
			SQL_Query_exec("INSERT INTO forumcats (name, sort) VALUES (" . sqlesc($name) . ", $sort)");
			fm_log("added forum category " . fm_h($name));
		}
		fm_flash(fm_t("FM_SAVED", "Saved."));
		fm_go('forums');
	}
	if ($do === 'cat_delete') {
		$id = (int)($_POST['id'] ?? 0);
		if (fm_val("SELECT COUNT(*) FROM forum_forums WHERE category = $id")) {
			fm_flash(fm_t("FM_CAT_NOT_EMPTY", "Move or delete the forums of this category first."));
		} else {
			SQL_Query_exec("DELETE FROM forumcats WHERE id = $id");
			fm_log("deleted forum category #$id");
			fm_flash(fm_t("FM_DELETED_OK", "Deleted."));
		}
		fm_go('forums');
	}

	// ---------- forums ----------
	if ($do === 'forum_save') {
		$id = (int)($_POST['id'] ?? 0);
		$name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 60);
		$desc = mb_substr(trim((string)($_POST['description'] ?? '')), 0, 200);
		$cat = (int)($_POST['category'] ?? 0);
		$parent = (int)($_POST['parent_id'] ?? 0);
		$icon = strtolower(trim((string)($_POST['icon'] ?? '')));
		$color = strtolower(trim((string)($_POST['color'] ?? '')));
		if (!empty($_POST['nocolor'])) $color = '';
		$read = (int)($_POST['minclassread'] ?? 1);
		$write = (int)($_POST['minclasswrite'] ?? 1);
		$guest = ($_POST['guest_read'] ?? 'no') === 'yes' ? 'yes' : 'no';
		$sort = max(0, min(255, (int)($_POST['sort'] ?? 0)));
		$err = '';
		if ($name === '') $err = fm_t("FM_NAME_NEEDED", "A name is needed.");
		if ($icon !== '' && !preg_match('/^fa-[a-z0-9-]{1,36}$/', $icon)) $err = fm_t("FM_BAD_ICON", "The icon must be a Font Awesome name like fa-film.");
		if ($color !== '' && !preg_match('/^#[0-9a-f]{6}$/', $color)) $err = fm_t("FM_BAD_COLOR", "The colour must look like #3fa9f5.");
		if (!isset($classes[$read]) || !isset($classes[$write])) $err = fm_t("FM_BAD_CLASS", "Unknown class.");
		if (!fm_val("SELECT COUNT(*) FROM forumcats WHERE id = $cat")) $err = fm_t("FM_BAD_CAT", "Choose a category.");
		if ($parent) {
			$pf = fm_row("SELECT id, parent_id FROM forum_forums WHERE id = $parent");
			if (!$pf || $parent === $id || (int)$pf['parent_id'] !== 0)
				$err = fm_t("FM_BAD_PARENT", "The parent must be a main forum (only one level of sub-forums).");
			elseif ($id && fm_val("SELECT COUNT(*) FROM forum_forums WHERE parent_id = $id"))
				$err = fm_t("FM_HAS_SUBS", "This forum has sub-forums, so it can not become a sub-forum itself.");
		}
		if ($write < $read) $write = $read;   // who can write must be able to read
		if ($err !== '') { fm_flash($err); fm_go('forums', $id ? "&edit=$id" : "&new=1"); }
		$set = "name = " . sqlesc($name) . ", description = " . sqlesc($desc) . ", category = $cat, parent_id = $parent, icon = " . sqlesc($icon)
			. ", color = " . sqlesc($color) . ", minclassread = $read, minclasswrite = $write, guest_read = '$guest', sort = $sort";
		if ($id) {
			SQL_Query_exec("UPDATE forum_forums SET $set WHERE id = $id");
			fm_log("edited forum #$id (" . fm_h($name) . ")");
		} else {
			SQL_Query_exec("INSERT INTO forum_forums SET $set");
			fm_log("added forum " . fm_h($name));
		}
		fm_flash(fm_t("FM_SAVED", "Saved."));
		fm_go('forums');
	}
	if ($do === 'forum_delete') {
		$id = (int)($_POST['id'] ?? 0);
		$to = (int)($_POST['moveto'] ?? 0);
		if (fm_val("SELECT COUNT(*) FROM forum_forums WHERE parent_id = $id")) {
			fm_flash(fm_t("FM_HAS_SUBS_DEL", "Delete or move the sub-forums first."));
			fm_go('forums');
		}
		$n = (int)fm_val("SELECT COUNT(*) FROM forum_topics WHERE forumid = $id");
		if ($n) {
			if (!$to || $to === $id || !fm_val("SELECT COUNT(*) FROM forum_forums WHERE id = $to")) {
				fm_flash(fm_t("FM_MOVE_FIRST", "This forum has topics: choose a forum to move them to."));
				fm_go('forums', "&edit=$id");
			}
			SQL_Query_exec("UPDATE forum_topics SET forumid = $to WHERE forumid = $id");
		}
		SQL_Query_exec("DELETE FROM forum_forums WHERE id = $id");
		fm_log("deleted forum #$id" . ($n ? " ($n topics moved to forum #$to)" : ""));
		fm_flash(fm_t("FM_DELETED_OK", "Deleted."));
		fm_go('forums');
	}
	if ($do === 'forum_sort') {   // quick save of all sort numbers
		foreach ((array)($_POST['sort'] ?? array()) as $fid => $s)
			SQL_Query_exec("UPDATE forum_forums SET sort = " . max(0, min(255, (int)$s)) . " WHERE id = " . (int)$fid);
		foreach ((array)($_POST['csort'] ?? array()) as $cid => $s)
			SQL_Query_exec("UPDATE forumcats SET sort = " . max(0, min(999, (int)$s)) . " WHERE id = " . (int)$cid);
		fm_log("changed the order of the forums");
		fm_flash(fm_t("FM_SAVED", "Saved."));
		fm_go('forums');
	}

	// ---------- prefixes ----------
	if ($do === 'prefix_save') {
		$id = (int)($_POST['id'] ?? 0);
		$en = mb_substr(trim((string)($_POST['name_en'] ?? '')), 0, 30);
		$bs = mb_substr(trim((string)($_POST['name_bs'] ?? '')), 0, 30);
		$color = strtolower(trim((string)($_POST['color'] ?? '#4c9be8')));
		$sort = max(0, min(999, (int)($_POST['sort'] ?? 0)));
		if ($en === '' || !preg_match('/^#[0-9a-f]{6}$/', $color)) {
			fm_flash(fm_t("FM_PREFIX_BAD", "An English name and a colour (#rrggbb) are needed."));
			fm_go('prefixes');
		}
		$set = "name_en = " . sqlesc($en) . ", name_bs = " . sqlesc($bs) . ", color = " . sqlesc($color) . ", sort = $sort";
		if ($id) SQL_Query_exec("UPDATE forum_prefixes SET $set WHERE id = $id");
		else SQL_Query_exec("INSERT INTO forum_prefixes SET $set");
		fm_log(($id ? "edited" : "added") . " thread prefix " . fm_h($en));
		fm_flash(fm_t("FM_SAVED", "Saved."));
		fm_go('prefixes');
	}
	if ($do === 'prefix_delete') {
		$id = (int)($_POST['id'] ?? 0);
		SQL_Query_exec("UPDATE forum_topics SET prefix_id = 0 WHERE prefix_id = $id");
		SQL_Query_exec("DELETE FROM forum_prefixes WHERE id = $id");
		fm_log("deleted thread prefix #$id");
		fm_flash(fm_t("FM_DELETED_OK", "Deleted."));
		fm_go('prefixes');
	}

	// ---------- deleted content ----------
	if ($do === 'trash') {
		$op = (string)($_POST['op'] ?? '');
		$tids = array_slice(array_filter(array_map('intval', (array)($_POST['tids'] ?? array()))), 0, 300);
		$pids = array_slice(array_filter(array_map('intval', (array)($_POST['pids'] ?? array()))), 0, 300);
		$touched = array();
		if ($op === 'restore') {
			if ($tids) SQL_Query_exec("UPDATE forum_topics SET deleted = 'no' WHERE deleted = 'yes' AND id IN (" . implode(",", $tids) . ")");
			if ($pids) {
				foreach (fm_rows("SELECT DISTINCT topicid FROM forum_posts WHERE id IN (" . implode(",", $pids) . ")") as $r) $touched[] = (int)$r['topicid'];
				SQL_Query_exec("UPDATE forum_posts SET deleted = 'no', deleted_by = 0, deleted_at = NULL WHERE id IN (" . implode(",", $pids) . ")");
			}
			fm_log("restored " . count($tids) . " topics and " . count($pids) . " posts");
		} elseif ($op === 'purge') {
			$hasRx = tt_ex_table('forum_reactions');
			foreach ($tids as $tid) {
				if (fm_val("SELECT deleted FROM forum_topics WHERE id = $tid", '') !== 'yes') continue;
				SQL_Query_exec("DELETE h FROM forum_post_history h JOIN forum_posts p ON p.id = h.postid WHERE p.topicid = $tid");
				if ($hasRx) SQL_Query_exec("DELETE r FROM forum_reactions r JOIN forum_posts p ON p.id = r.postid WHERE p.topicid = $tid");
				SQL_Query_exec("DELETE FROM forum_posts WHERE topicid = $tid");
				SQL_Query_exec("DELETE FROM forum_readposts WHERE topicid = $tid");
				if (tt_ex_table('forum_watch')) SQL_Query_exec("DELETE FROM forum_watch WHERE topicid = $tid");
				SQL_Query_exec("DELETE FROM forum_topics WHERE id = $tid");
			}
			if ($pids) {
				$in = implode(",", $pids);
				foreach (fm_rows("SELECT DISTINCT topicid FROM forum_posts WHERE id IN ($in) AND deleted = 'yes'") as $r) $touched[] = (int)$r['topicid'];
				SQL_Query_exec("DELETE FROM forum_post_history WHERE postid IN (SELECT id FROM forum_posts WHERE id IN ($in) AND deleted = 'yes')");
				if ($hasRx) SQL_Query_exec("DELETE FROM forum_reactions WHERE postid IN (SELECT id FROM forum_posts WHERE id IN ($in) AND deleted = 'yes')");
				SQL_Query_exec("DELETE FROM forum_posts WHERE id IN ($in) AND deleted = 'yes'");
			}
			fm_log("removed for good " . count($tids) . " topics and " . count($pids) . " posts");
		}
		foreach (array_unique($touched) as $tid) {
			$last = (int)fm_val("SELECT MAX(id) FROM forum_posts WHERE topicid = $tid AND deleted = 'no'");
			SQL_Query_exec("UPDATE forum_topics SET lastpost = $last WHERE id = $tid");
		}
		fm_flash(fm_t("FM_DONE", "Done."));
		fm_go('deleted');
	}

	// ---------- repair broken letters ----------
	if ($do === 'repair') {
		$n = 0;
		foreach (array_slice(array_filter(array_map('intval', (array)($_POST['pids'] ?? array()))), 0, 200) as $pid) {
			$p = fm_row("SELECT id, body, editedby, editedat, added FROM forum_posts WHERE id = $pid");
			$fixed = $p ? fm_unmojibake($p['body']) : null;
			if ($fixed === null) continue;
			SQL_Query_exec("INSERT INTO forum_post_history (postid, userid, edited, body) VALUES ($pid, " . (int)$p['editedby'] . ", " . sqlesc($p['editedat'] ?: $p['added']) . ", " . sqlesc($p['body']) . ")");
			SQL_Query_exec("UPDATE forum_posts SET body = " . sqlesc($fixed) . " WHERE id = $pid");
			$n++;
		}
		foreach (array_slice(array_filter(array_map('intval', (array)($_POST['tids'] ?? array()))), 0, 200) as $tid) {
			$s = fm_val("SELECT subject FROM forum_topics WHERE id = $tid", null);
			$fixed = $s !== null ? fm_unmojibake($s) : null;
			if ($fixed === null) continue;
			SQL_Query_exec("UPDATE forum_topics SET subject = " . sqlesc(mb_substr($fixed, 0, 120)) . " WHERE id = $tid");
			$n++;
		}
		fm_log("repaired broken letters in $n forum posts / titles");
		fm_flash(sprintf(fm_t("FM_REPAIRED", "Repaired: %s."), $n));
		fm_go('repair');
	}
	fm_go($tab);
}

/* =====================================================================
   PAGE
   ===================================================================== */
stdhead(fm_t("FM_TITLE", "Forum manager"));
begin_frame("<i class='fa-solid fa-comments'></i> " . fm_h(fm_t("FM_TITLE", "Forum manager")));
?>
<style>
.fm{color:var(--text,#e6edf7);text-align:left}
.fm *{box-sizing:border-box}
.fm-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 16px}
.fm-tabs a{display:inline-flex;align-items:center;gap:8px;height:36px;padding:0 14px;border-radius:10px;border:1px solid var(--border-strong,#2a4170);background:var(--surface-2,#16274a);color:var(--text,#e6edf7)!important;font-weight:700;text-decoration:none!important}
.fm-tabs a.is-on{background:linear-gradient(135deg,#2f6fd6,#4c9be8);border-color:transparent;color:#fff!important}
.fm-tabs a.fm-back{margin-left:auto;font-weight:600}
.fm-box{background:var(--surface,#121f38);border:1px solid var(--border,#22365c);border-radius:14px;overflow:hidden;margin:0 0 16px}
.fm-bh{display:flex;align-items:center;gap:10px;padding:11px 16px;background:var(--surface-2,#16274a);border-bottom:1px solid var(--border,#22365c);font-weight:800}
.fm-bh .r{margin-left:auto;display:flex;gap:8px;align-items:center;font-weight:500}
.fm-row{display:grid;grid-template-columns:62px 44px minmax(0,1fr) 150px 70px auto;gap:12px;align-items:center;padding:10px 16px;border-bottom:1px dotted var(--border-strong,#2a4170)}
.fm-row:last-child{border-bottom:0}
.fm-row.is-sub{padding-left:46px}
.fm-row small{display:block;color:var(--text-muted,#93a4c3)}
.fm-ico{width:40px;height:40px;border-radius:11px;display:grid;place-items:center;font-size:17px;color:var(--c);background:color-mix(in srgb,var(--c) 15%,transparent)}
.fm-tag{display:inline-block;padding:1px 8px;border-radius:999px;font-size:11px;font-weight:700;border:1px solid var(--border-strong,#2a4170);color:var(--text-muted,#93a4c3);margin:2px 4px 0 0}
.fm input[type=text],.fm input[type=number],.fm select,.fm textarea{height:34px;padding:0 10px;border-radius:8px;border:1px solid var(--border-strong,#2a4170);background:var(--bg,#0b1526);color:var(--text,#e6edf7);font:inherit;width:100%}
.fm input.fm-sort{width:58px;text-align:center}
.fm-btn{display:inline-flex;align-items:center;gap:7px;height:32px;padding:0 13px;border-radius:9px;border:1px solid var(--border-strong,#2a4170);background:var(--surface-2,#16274a);color:var(--text,#e6edf7)!important;font:inherit;font-weight:700;font-size:12.5px;cursor:pointer;text-decoration:none!important;white-space:nowrap}
.fm-btn:hover{border-color:var(--link,#7fb2f0)}
.fm-btn.is-pri{background:linear-gradient(135deg,#2f6fd6,#4c9be8);border:0;color:#fff!important}
.fm-btn.is-bad{color:var(--danger,#e5534b)!important;border-color:color-mix(in srgb,var(--danger,#e5534b) 55%,transparent)}
.fm-acts{display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap}
.fm-acts form{margin:0}
.fm-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px 18px;padding:16px}
.fm-form label{display:flex;flex-direction:column;gap:6px;font-size:12.5px;font-weight:700;color:var(--text-muted,#93a4c3)}
.fm-form label.wide{grid-column:1/-1}
.fm-form .fm-inline{display:flex;gap:8px;align-items:center}
.fm-form input[type=color]{width:46px;height:34px;padding:2px;border-radius:8px;border:1px solid var(--border-strong,#2a4170);background:var(--bg,#0b1526)}
.fm-foot{display:flex;gap:10px;justify-content:flex-end;padding:0 16px 16px}
.fm-icons{display:flex;flex-wrap:wrap;gap:5px;margin-top:4px}
.fm-icons button{width:34px;height:34px;border-radius:8px;border:1px solid var(--border-strong,#2a4170);background:var(--surface-2,#16274a);color:var(--text,#e6edf7);cursor:pointer}
.fm-icons button:hover{border-color:var(--link,#7fb2f0);color:var(--link,#7fb2f0)}
.fm-prev{display:flex;align-items:center;gap:12px;padding:10px 12px;border:1px dashed var(--border-strong,#2a4170);border-radius:12px}
.fm-flash{padding:11px 16px;border-radius:12px;border:1px solid var(--border-strong,#2a4170);border-left:4px solid var(--link,#7fb2f0);background:var(--surface,#121f38);margin:0 0 14px}
.fm-pfx{display:inline-block;padding:1px 9px;border-radius:6px;font-size:11.5px;font-weight:800;color:#0b1526;background:var(--c)}
.fm-tr{display:grid;grid-template-columns:28px minmax(0,1fr) 170px 150px;gap:12px;align-items:center;padding:10px 16px;border-bottom:1px dotted var(--border-strong,#2a4170)}
.fm-tr:last-child{border-bottom:0}.fm-tr small{display:block;color:var(--text-muted,#93a4c3)}
.fm-diff{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:6px}
.fm-diff div{padding:8px 10px;border-radius:8px;font-size:12.5px;white-space:pre-wrap;overflow-wrap:anywhere;max-height:140px;overflow:auto;border:1px solid var(--border-strong,#2a4170)}
.fm-diff .old{background:color-mix(in srgb,var(--danger,#e5534b) 8%,transparent)}.fm-diff .new{background:color-mix(in srgb,var(--success,#2fb37a) 8%,transparent)}
.fm-empty{padding:22px;text-align:center;color:var(--text-muted,#93a4c3)}
@media (max-width:760px){.fm-row{grid-template-columns:44px minmax(0,1fr)}.fm-row>.fm-sortc,.fm-row>.fm-cls{display:none}.fm-row .fm-acts{grid-column:1/-1}.fm-tr{grid-template-columns:28px 1fr}.fm-diff{grid-template-columns:1fr}}
</style>
<?php
echo "<div class='fm'><nav class='fm-tabs'>";
foreach ($tabs as $k => $tb)
	echo "<a href='forum-manager.php?tab=$k' class='" . ($k === $tab ? "is-on" : "") . "'><i class='fa-solid {$tb[0]}'></i> " . fm_h($tb[1]) . "</a>";
echo "<a class='fm-back' href='forums.php'><i class='fa-solid fa-arrow-up-right-from-square'></i> " . fm_t("FORUMS", "Forum") . "</a></nav>";
if (!empty($_SESSION['fm_flash'])) {
	echo "<div class='fm-flash'>" . fm_h($_SESSION['fm_flash']) . "</div>";
	unset($_SESSION['fm_flash']);
}

/** A POST button. */
function fm_btn($do, array $fields, $label, $icon, $cls = '', $confirm = '') {
	global $tab;
	$h = "<form method='post' action='forum-manager.php'>" . tt_csrf_field() . "<input type='hidden' name='do' value='" . fm_h($do) . "'><input type='hidden' name='tab' value='$tab'>";
	foreach ($fields as $k => $v) $h .= "<input type='hidden' name='" . fm_h($k) . "' value='" . fm_h($v) . "'>";
	return $h . "<button type='submit' class='fm-btn $cls'" . ($confirm !== '' ? " onclick=\"return confirm(" . fm_h(json_encode($confirm)) . ")\"" : "") . "><i class='fa-solid $icon'></i> " . fm_h($label) . "</button></form>";
}
function fm_class_select($name, $val, $classes) {
	$h = "<select name='$name'>";
	foreach ($classes as $id => $n) $h .= "<option value='$id'" . ($id == $val ? " selected" : "") . ">" . fm_h($n) . "</option>";
	return $h . "</select>";
}

/* ---------------------------------------------------------------- forums */
if ($tab === 'forums') {
	$cats = fm_rows("SELECT * FROM forumcats ORDER BY sort, id");
	$forums = fm_rows("SELECT f.*, (SELECT COUNT(*) FROM forum_topics t WHERE t.forumid = f.id) AS topics FROM forum_forums f ORDER BY f.sort, f.id");
	$editId = (int)($_GET['edit'] ?? 0);
	$edit = $editId ? fm_row("SELECT * FROM forum_forums WHERE id = $editId") : null;

	// edit / new forum form
	if ($edit || !empty($_GET['new'])) {
		$e = $edit ?: array('id' => 0, 'name' => '', 'description' => '', 'category' => (int)($cats[0]['id'] ?? 0), 'parent_id' => 0, 'icon' => 'fa-comments', 'color' => '', 'minclassread' => 1, 'minclasswrite' => 1, 'guest_read' => 'no', 'sort' => 0);
		$col = $e['color'] !== '' ? $e['color'] : '#4c9be8';
		echo "<div class='fm-box'><div class='fm-bh'><i class='fa-solid fa-pen-to-square'></i> " . ($edit ? fm_t("FM_EDIT_FORUM", "Edit forum") . " &middot; " . fm_h($e['name']) : fm_t("FM_NEW_FORUM", "New forum")) . "</div>"
			. "<form method='post' action='forum-manager.php'>" . tt_csrf_field() . "<input type='hidden' name='do' value='forum_save'><input type='hidden' name='tab' value='forums'><input type='hidden' name='id' value='" . (int)$e['id'] . "'>"
			. "<div class='fm-form'>"
			. "<label>" . fm_t("FM_NAME", "Name") . "<input type='text' name='name' maxlength='60' required value='" . fm_h($e['name']) . "'></label>"
			. "<label>" . fm_t("FM_CATEGORY", "Category") . "<select name='category'>";
		foreach ($cats as $c) echo "<option value='{$c['id']}'" . ($c['id'] == $e['category'] ? " selected" : "") . ">" . fm_h($c['name']) . "</option>";
		echo "</select></label><label>" . fm_t("FM_PARENT", "Parent forum (sub-forum of)") . "<select name='parent_id'><option value='0'>" . fm_t("FM_NO_PARENT", "- main forum -") . "</option>";
		foreach ($forums as $f)
			if ((int)$f['parent_id'] === 0 && (int)$f['id'] !== (int)$e['id'])
				echo "<option value='{$f['id']}'" . ($f['id'] == $e['parent_id'] ? " selected" : "") . ">" . fm_h($f['name']) . "</option>";
		echo "</select></label>"
			. "<label class='wide'>" . fm_t("FM_DESC", "Description") . "<input type='text' name='description' maxlength='200' value='" . fm_h($e['description']) . "'></label>"
			. "<label>" . fm_t("FM_READ", "Who can read") . fm_class_select('minclassread', $e['minclassread'], $classes) . "</label>"
			. "<label>" . fm_t("FM_WRITE", "Who can write") . fm_class_select('minclasswrite', $e['minclasswrite'], $classes) . "</label>"
			. "<label>" . fm_t("FM_GUESTS", "Guests can read") . "<select name='guest_read'><option value='yes'" . ($e['guest_read'] === 'yes' ? " selected" : "") . ">" . fm_t("YES", "Yes") . "</option><option value='no'" . ($e['guest_read'] !== 'yes' ? " selected" : "") . ">" . fm_t("NO", "No") . "</option></select></label>"
			. "<label>" . fm_t("FM_SORT", "Order") . "<input type='number' name='sort' min='0' max='255' value='" . (int)$e['sort'] . "'></label>"
			. "<label>" . fm_t("FM_ICON", "Icon (Font Awesome)") . "<input type='text' name='icon' id='fmIcon' maxlength='40' pattern='fa-[a-z0-9-]{1,36}' value='" . fm_h($e['icon']) . "' placeholder='fa-film'></label>"
			. "<label>" . fm_t("FM_COLOR", "Colour") . "<span class='fm-inline'><input type='color' name='color' id='fmColor' value='" . fm_h($col) . "'><label class='fm-inline' style='flex-direction:row;font-weight:500'><input type='checkbox' name='nocolor' value='1' id='fmNoColor'" . ($e['color'] === '' ? " checked" : "") . "> " . fm_t("FM_COLOR_CAT", "colour of the category") . "</label></span></label>"
			. "<div class='wide' style='grid-column:1/-1'><div class='fm-prev' id='fmPrev' style='--c:" . fm_h($col) . "'><span class='fm-ico'><i class='fa-solid " . fm_h($e['icon'] ?: 'fa-comments') . "'></i></span><div><b id='fmPrevName'>" . fm_h($e['name'] ?: fm_t("FM_NAME", "Name")) . "</b><small id='fmPrevDesc' style='display:block;color:var(--text-muted,#93a4c3)'>" . fm_h($e['description']) . "</small></div></div><div class='fm-icons'>";
		foreach (array('fa-comments', 'fa-bullhorn', 'fa-circle-info', 'fa-film', 'fa-tv', 'fa-music', 'fa-gamepad', 'fa-book', 'fa-closed-captioning', 'fa-hand', 'fa-circle-question', 'fa-screwdriver-wrench', 'fa-laptop-code', 'fa-images', 'fa-futbol', 'fa-shield-halved', 'fa-crown', 'fa-heart', 'fa-gift', 'fa-mug-hot', 'fa-newspaper', 'fa-magnet', 'fa-cloud-arrow-up', 'fa-bug') as $ic)
			echo "<button type='button' data-icon='$ic' title='$ic'><i class='fa-solid $ic'></i></button>";
		echo "</div></div></div><div class='fm-foot'><a class='fm-btn' href='forum-manager.php?tab=forums'>" . fm_t("FM_CANCEL", "Cancel") . "</a><button type='submit' class='fm-btn is-pri'><i class='fa-solid fa-floppy-disk'></i> " . fm_t("FRM_SAVE", "Save") . "</button></div></form>";
		if ($edit) {
			echo "<div class='fm-foot' style='justify-content:flex-start;border-top:1px dotted var(--border-strong,#2a4170);padding-top:14px'><form method='post' action='forum-manager.php' class='fm-inline' style='display:flex;gap:8px;align-items:center'>" . tt_csrf_field()
				. "<input type='hidden' name='do' value='forum_delete'><input type='hidden' name='tab' value='forums'><input type='hidden' name='id' value='{$e['id']}'>";
			if ((int)fm_val("SELECT COUNT(*) FROM forum_topics WHERE forumid = " . (int)$e['id'])) {
				echo "<span class='fm-tag'>" . fm_t("FM_MOVE_TOPICS_TO", "move its topics to") . "</span><select name='moveto' style='width:220px'><option value='0'>-</option>";
				foreach ($forums as $f) if ((int)$f['id'] !== (int)$e['id']) echo "<option value='{$f['id']}'>" . fm_h($f['name']) . "</option>";
				echo "</select>";
			}
			echo "<button type='submit' class='fm-btn is-bad' onclick=\"return confirm(" . fm_h(json_encode(fm_t("FM_DEL_FORUM_Q", "Delete this forum?"))) . ")\"><i class='fa-solid fa-trash'></i> " . fm_t("FM_DEL_FORUM", "Delete forum") . "</button></form></div>";
		}
		echo "</div>";
		?>
<script>
(function () {
	var i = document.getElementById('fmIcon'), c = document.getElementById('fmColor'), nc = document.getElementById('fmNoColor'), pv = document.getElementById('fmPrev');
	var n = document.querySelector('input[name=name]'), d = document.querySelector('input[name=description]');
	function up() {
		var ic = /^fa-[a-z0-9-]{1,36}$/.test(i.value) ? i.value : 'fa-comments';
		pv.querySelector('.fm-ico i').className = 'fa-solid ' + ic;
		pv.style.setProperty('--c', nc.checked ? '#4c9be8' : c.value);
		document.getElementById('fmPrevName').textContent = n.value || '-';
		document.getElementById('fmPrevDesc').textContent = d.value;
	}
	[i, n, d].forEach(function (e) { e.addEventListener('input', up); });
	c.addEventListener('input', function () { nc.checked = false; up(); });
	nc.addEventListener('change', up);
	document.querySelectorAll('.fm-icons button').forEach(function (b) { b.addEventListener('click', function () { i.value = b.getAttribute('data-icon'); up(); }); });
})();
</script>
		<?php
	}

	// list
	echo "<form method='post' action='forum-manager.php'>" . tt_csrf_field() . "<input type='hidden' name='do' value='forum_sort'><input type='hidden' name='tab' value='forums'>";
	echo "<div style='display:flex;gap:8px;justify-content:flex-end;margin:0 0 12px'><a class='fm-btn is-pri' href='forum-manager.php?tab=forums&amp;new=1'><i class='fa-solid fa-plus'></i> " . fm_t("FM_NEW_FORUM", "New forum") . "</a><button type='submit' class='fm-btn'><i class='fa-solid fa-arrow-down-1-9'></i> " . fm_t("FM_SAVE_ORDER", "Save order") . "</button></div>";
	$catIds = array_map('intval', array_column($cats, 'id'));
	$all = $cats;
	if (array_filter($forums, function ($f) use ($catIds) { return !in_array((int)$f['category'], $catIds, true); }))
		$all[] = array('id' => -1, 'name' => fm_t("FM_NO_CAT", "Without a category"), 'sort' => 999);
	foreach ($all as $c) {
		$cid = (int)$c['id'];
		$list = array_filter($forums, function ($f) use ($cid, $catIds) { return (int)$f['parent_id'] === 0 && ($cid === -1 ? !in_array((int)$f['category'], $catIds, true) : (int)$f['category'] === $cid); });
		echo "<div class='fm-box'><div class='fm-bh'>" . ($cid > 0 ? "<input class='fm-sort' type='number' name='csort[$cid]' value='" . (int)$c['sort'] . "' min='0' max='999' title='" . fm_h(fm_t("FM_SORT", "Order")) . "'>" : "") . "<i class='fa-solid fa-layer-group'></i> " . fm_h($c['name']) . "<span class='r'>" . count($list) . "</span></div>";
		foreach ($list as $f) {
			$rows = array_merge(array($f), array_values(array_filter($forums, function ($x) use ($f) { return (int)$x['parent_id'] === (int)$f['id']; })));
			foreach ($rows as $ri => $x) {
				$cc = $x['color'] !== '' ? $x['color'] : '#4c9be8';
				echo "<div class='fm-row" . ($ri ? " is-sub" : "") . "'><span class='fm-sortc'><input class='fm-sort' type='number' name='sort[{$x['id']}]' value='" . (int)$x['sort'] . "' min='0' max='255'></span>"
					. "<span class='fm-ico' style='--c:$cc'><i class='fa-solid " . fm_h($x['icon'] ?: 'fa-comments') . "'></i></span>"
					. "<div><b>" . ($ri ? "<i class='fa-solid fa-turn-up fa-rotate-90' style='opacity:.5;margin-right:6px'></i>" : "") . fm_h($x['name']) . "</b><small>" . fm_h($x['description']) . "</small></div>"
					. "<div class='fm-cls'><span class='fm-tag'><i class='fa-solid fa-eye'></i> " . fm_h($classes[(int)$x['minclassread']] ?? $x['minclassread']) . "</span><span class='fm-tag'><i class='fa-solid fa-pen'></i> " . fm_h($classes[(int)$x['minclasswrite']] ?? $x['minclasswrite']) . "</span>" . ($x['guest_read'] === 'yes' ? "<span class='fm-tag'><i class='fa-solid fa-user-secret'></i> " . fm_t("FM_GUESTS_SHORT", "guests") . "</span>" : "") . "</div>"
					. "<div class='fm-sortc'><small>" . sprintf(fm_t("FRM_N_TOPICS", "%s topics"), number_format((int)$x['topics'])) . "</small></div>"
					. "<div class='fm-acts'><a class='fm-btn' href='forum-manager.php?tab=forums&amp;edit={$x['id']}'><i class='fa-solid fa-pen'></i> " . fm_t("FRM_EDIT", "Edit") . "</a></div></div>";
			}
		}
		if (!$list)
			echo "<div class='fm-empty'>" . fm_t("FM_CAT_EMPTY", "No forums in this category.") . "</div>";
		echo "</div>";
	}
	echo "</form>";

	// categories
	echo "<div class='fm-box'><div class='fm-bh'><i class='fa-solid fa-layer-group'></i> " . fm_t("FM_CATS", "Categories") . "</div>";
	foreach ($cats as $c) {
		echo "<div class='fm-row' style='grid-template-columns:minmax(0,1fr) auto'><form method='post' action='forum-manager.php' style='display:flex;gap:8px;margin:0'>" . tt_csrf_field()
			. "<input type='hidden' name='do' value='cat_save'><input type='hidden' name='tab' value='forums'><input type='hidden' name='id' value='{$c['id']}'>"
			. "<input type='text' name='name' maxlength='60' value='" . fm_h($c['name']) . "'><input class='fm-sort' type='number' name='sort' value='" . (int)$c['sort'] . "' min='0' max='999'>"
			. "<button type='submit' class='fm-btn'><i class='fa-solid fa-floppy-disk'></i></button></form>"
			. "<div class='fm-acts'>" . fm_btn('cat_delete', array('id' => $c['id']), fm_t("FRM_DELETE", "Delete"), 'fa-trash', 'is-bad', fm_t("FM_DEL_CAT_Q", "Delete this category?")) . "</div></div>";
	}
	echo "<div class='fm-row' style='grid-template-columns:minmax(0,1fr)'><form method='post' action='forum-manager.php' style='display:flex;gap:8px;margin:0'>" . tt_csrf_field()
		. "<input type='hidden' name='do' value='cat_save'><input type='hidden' name='tab' value='forums'><input type='text' name='name' maxlength='60' placeholder='" . fm_h(fm_t("FM_NEW_CAT", "New category")) . "' required>"
		. "<input class='fm-sort' type='number' name='sort' value='0' min='0' max='999'><button type='submit' class='fm-btn is-pri'><i class='fa-solid fa-plus'></i> " . fm_t("FM_ADD", "Add") . "</button></form></div></div>";
}

/* -------------------------------------------------------------- prefixes */
if ($tab === 'prefixes') {
	$used = array();
	foreach (fm_rows("SELECT prefix_id, COUNT(*) AS n FROM forum_topics WHERE prefix_id > 0 GROUP BY prefix_id") as $r) $used[(int)$r['prefix_id']] = (int)$r['n'];
	echo "<div class='fm-box'><div class='fm-bh'><i class='fa-solid fa-tags'></i> " . fm_t("FM_TAB_PREFIXES", "Prefixes") . "</div>";
	$rows = fm_rows("SELECT * FROM forum_prefixes ORDER BY sort, id");
	$rows[] = array('id' => 0, 'name_en' => '', 'name_bs' => '', 'color' => '#4c9be8', 'sort' => count($rows) + 1);
	foreach ($rows as $p) {
		echo "<div class='fm-row' style='grid-template-columns:110px minmax(0,1fr) auto'><span>" . ($p['id'] ? "<span class='fm-pfx' style='--c:" . fm_h($p['color']) . "'>" . fm_h($p['name_en']) . "</span>" : "<b>" . fm_t("FM_NEW_PREFIX", "New prefix") . "</b>") . "</span>"
			. "<form method='post' action='forum-manager.php' style='display:grid;grid-template-columns:1fr 1fr 50px 70px auto;gap:8px;margin:0;align-items:center'>" . tt_csrf_field()
			. "<input type='hidden' name='do' value='prefix_save'><input type='hidden' name='tab' value='prefixes'><input type='hidden' name='id' value='{$p['id']}'>"
			. "<input type='text' name='name_en' maxlength='30' placeholder='English' value='" . fm_h($p['name_en']) . "'" . ($p['id'] ? "" : " required") . ">"
			. "<input type='text' name='name_bs' maxlength='30' placeholder='Bosanski' value='" . fm_h($p['name_bs']) . "'>"
			. "<input type='color' name='color' value='" . fm_h($p['color']) . "' style='width:46px;height:34px;border-radius:8px;border:1px solid var(--border-strong,#2a4170);background:var(--bg,#0b1526);padding:2px'>"
			. "<input class='fm-sort' type='number' name='sort' value='" . (int)$p['sort'] . "' min='0' max='999'>"
			. "<button type='submit' class='fm-btn" . ($p['id'] ? "" : " is-pri") . "'><i class='fa-solid " . ($p['id'] ? "fa-floppy-disk" : "fa-plus") . "'></i></button></form>"
			. "<div class='fm-acts'>" . ($p['id'] ? "<span class='fm-tag'>" . sprintf(fm_t("FRM_N_TOPICS", "%s topics"), $used[(int)$p['id']] ?? 0) . "</span>" . fm_btn('prefix_delete', array('id' => $p['id']), fm_t("FRM_DELETE", "Delete"), 'fa-trash', 'is-bad', fm_t("FM_DEL_PREFIX_Q", "Delete this prefix? Topics keep their title, only the prefix is removed.")) : "") . "</div></div>";
	}
	echo "</div>";
}

/* --------------------------------------------------------------- deleted */
if ($tab === 'deleted') {
	$topics = fm_rows("SELECT t.id, t.subject, t.forumid, f.name AS fname, u.username, (SELECT COUNT(*) FROM forum_posts p WHERE p.topicid = t.id) AS posts
		FROM forum_topics t LEFT JOIN forum_forums f ON f.id = t.forumid LEFT JOIN users u ON u.id = t.userid WHERE t.deleted = 'yes' ORDER BY t.id DESC LIMIT 200");
	$posts = fm_rows("SELECT p.id, p.body, p.deleted_at, t.id AS tid, t.subject, u.username, d.username AS byname FROM forum_posts p JOIN forum_topics t ON t.id = p.topicid
		LEFT JOIN users u ON u.id = p.userid LEFT JOIN users d ON d.id = p.deleted_by WHERE p.deleted = 'yes' AND t.deleted = 'no' ORDER BY p.id DESC LIMIT 200");
	$bar = function ($what) {
		return "<span class='r'><label style='display:flex;gap:6px;align-items:center'><input type='checkbox' onclick=\"this.closest('.fm-box').querySelectorAll('input[name=\\'$what\\']').forEach(function(c){c.checked=this.checked}.bind(this))\"> " . fm_t("FM_ALL", "all") . "</label>"
			. "<button class='fm-btn' name='op' value='restore'><i class='fa-solid fa-rotate-left'></i> " . fm_t("FRM_RESTORE", "Restore") . "</button>"
			. "<button class='fm-btn is-bad' name='op' value='purge' onclick=\"return confirm(" . fm_h(json_encode(fm_t("FM_PURGE_Q", "Remove the ticked items for good? This can not be undone."))) . ")\"><i class='fa-solid fa-fire'></i> " . fm_t("FRM_PURGE", "Remove for good") . "</button></span>";
	};
	echo "<form method='post' action='forum-manager.php'>" . tt_csrf_field() . "<input type='hidden' name='do' value='trash'><input type='hidden' name='tab' value='deleted'>";
	echo "<div class='fm-box'><div class='fm-bh'><i class='fa-solid fa-folder-minus'></i> " . fm_t("FM_DEL_TOPICS", "Deleted topics") . " (" . count($topics) . ")" . ($topics ? $bar('tids[]') : "") . "</div>";
	foreach ($topics as $t)
		echo "<label class='fm-tr'><input type='checkbox' name='tids[]' value='{$t['id']}'><div><a href='forums.php?action=viewtopic&amp;topicid={$t['id']}'>" . fm_h($t['subject']) . "</a><small>" . fm_h($t['fname']) . "</small></div><span>" . fm_h($t['username'] ?? '?') . "</span><small>" . sprintf(fm_t("FM_N_POSTS", "%s posts"), (int)$t['posts']) . "</small></label>";
	if (!$topics) echo "<div class='fm-empty'>" . fm_t("FM_NOTHING", "Nothing here.") . "</div>";
	echo "</div><div class='fm-box'><div class='fm-bh'><i class='fa-solid fa-comment-slash'></i> " . fm_t("FM_DEL_POSTS", "Deleted posts") . " (" . count($posts) . ")" . ($posts ? $bar('pids[]') : "") . "</div>";
	foreach ($posts as $p)
		echo "<label class='fm-tr'><input type='checkbox' name='pids[]' value='{$p['id']}'><div><a href='forums.php?action=findpost&amp;postid={$p['id']}'>" . fm_h($p['subject']) . "</a><small>" . fm_h(mb_substr(trim(preg_replace('~\[[^\]]{1,40}\]~', ' ', (string)$p['body'])), 0, 140)) . "</small></div><span>" . fm_h($p['username'] ?? '?') . "</span><small>" . sprintf(fm_t("FM_DELETED_BY", "deleted by %s"), fm_h($p['byname'] ?? '?')) . "<br>" . fm_h($p['deleted_at']) . "</small></label>";
	if (!$posts) echo "<div class='fm-empty'>" . fm_t("FM_NOTHING", "Nothing here.") . "</div>";
	echo "</div></form>";
}

/* ---------------------------------------------------------------- repair */
if ($tab === 'repair') {
	// binary compare: with the normal collation 'Ã' would also match every plain 'a'
	$like = "(body COLLATE utf8mb4_bin LIKE '%Ã%' OR body COLLATE utf8mb4_bin LIKE '%Â%' OR body COLLATE utf8mb4_bin LIKE '%â€%' OR body COLLATE utf8mb4_bin LIKE '%Å%' OR body COLLATE utf8mb4_bin LIKE '%Ä%')";
	$cand = fm_rows("SELECT p.id, p.body, t.id AS tid, t.subject FROM forum_posts p JOIN forum_topics t ON t.id = p.topicid WHERE " . str_replace("body ", "p.body ", $like) . " ORDER BY p.id LIMIT 400");
	$found = array();
	foreach ($cand as $c)
		if (($fx = fm_unmojibake($c['body'])) !== null && count($found) < 100)
			$found[] = $c + array('fixed' => $fx);
	$tcand = fm_rows("SELECT id, subject FROM forum_topics WHERE " . str_replace('body', 'subject', $like) . " LIMIT 200");
	$tfound = array();
	foreach ($tcand as $c)
		if (($fx = fm_unmojibake($c['subject'])) !== null)
			$tfound[] = $c + array('fixed' => $fx);
	echo "<div class='fm-flash'><i class='fa-solid fa-circle-info'></i> " . fm_t("FM_REPAIR_INFO", "Old posts that were saved with the wrong encoding show signs like Iâ€™ve or RijeÅ¡eno. Check the preview (left: now, right: after the repair), tick what you want and press Repair. The old text of every post is kept in its edit history.") . "</div>";
	echo "<form method='post' action='forum-manager.php'>" . tt_csrf_field() . "<input type='hidden' name='do' value='repair'><input type='hidden' name='tab' value='repair'>";
	echo "<div class='fm-box'><div class='fm-bh'><i class='fa-solid fa-wand-magic-sparkles'></i> " . sprintf(fm_t("FM_REPAIR_FOUND", "Found: %s posts, %s titles"), count($found), count($tfound))
		. (($found || $tfound) ? "<span class='r'><label style='display:flex;gap:6px;align-items:center'><input type='checkbox' checked onclick=\"this.closest('form').querySelectorAll('input.fm-rp').forEach(function(c){c.checked=this.checked}.bind(this))\"> " . fm_t("FM_ALL", "all") . "</label><button class='fm-btn is-pri'><i class='fa-solid fa-wand-magic-sparkles'></i> " . fm_t("FM_REPAIR", "Repair") . "</button></span>" : "") . "</div>";
	foreach ($tfound as $t)
		echo "<div class='fm-tr' style='grid-template-columns:28px minmax(0,1fr)'><input class='fm-rp' type='checkbox' name='tids[]' value='{$t['id']}' checked><div><small>" . fm_t("FM_TITLE_OF", "Topic title") . " #{$t['id']}</small><div class='fm-diff'><div class='old'>" . fm_h($t['subject']) . "</div><div class='new'>" . fm_h($t['fixed']) . "</div></div></div></div>";
	foreach ($found as $p)
		echo "<div class='fm-tr' style='grid-template-columns:28px minmax(0,1fr)'><input class='fm-rp' type='checkbox' name='pids[]' value='{$p['id']}' checked><div><a href='forums.php?action=findpost&amp;postid={$p['id']}'>" . fm_h($p['subject']) . "</a> <small style='display:inline'>#{$p['id']}</small><div class='fm-diff'><div class='old'>" . fm_h(mb_substr($p['body'], 0, 600)) . "</div><div class='new'>" . fm_h(mb_substr($p['fixed'], 0, 600)) . "</div></div></div></div>";
	if (!$found && !$tfound)
		echo "<div class='fm-empty'><i class='fa-solid fa-circle-check'></i> " . fm_t("FM_REPAIR_NONE", "No broken letters found.") . "</div>";
	echo "</div></form>";
	if (count($found) >= 100)
		echo "<p class='fm-empty'>" . fm_t("FM_REPAIR_MORE", "Only the first 100 are shown - repair them and open this tab again for the next ones.") . "</p>";
}

echo "</div>";
end_frame();
stdfoot();
