<?php

#================================#
#       TorrentTrader 3.8.3      #
#  Text repair (broken letters)  #
#================================#
#
#  modules/admin/text-repair.php - repairs text that was saved with the wrong
#  encoding (28.11.2026): "pustolovÅ¡Äina" -> "pustolovščina", "Iâ€™ve" -> "I've".
#
#  Tabs: torrent descriptions, torrent names, torrent comments, news.
#  The page first shows every hit (left: now, right: after the repair), only
#  the ticked rows are changed. Every old text is kept in the table
#  text_repair_log (created by this page) and can be put back with "Undo".
#  The repair itself is tt_unmojibake() in backend/extras.php; normal letters
#  (š, č, ž, đ, ć) are never changed.
#
#  Security: class TEXT_REPAIR_CLASS (config.php, default 7 = Administrator),
#  POST + CSRF token for every change, every change goes to the site log.
#  Forum posts are repaired in Forum manager -> Repair text.
#

require_once("backend/functions.php");
dbconn();
loggedinonly();
tt_ex_need_class((int)($site_config['TEXT_REPAIR_CLASS'] ?? 7));

if (!function_exists('tt_unmojibake'))
	show_error_msg(T_("ERROR"), "backend/extras.php is too old (tt_unmojibake is missing).", 1);

SQL_Query_exec("CREATE TABLE IF NOT EXISTS text_repair_log (
	id int unsigned NOT NULL AUTO_INCREMENT,
	tbl varchar(32) NOT NULL,
	col varchar(32) NOT NULL,
	rowid int unsigned NOT NULL,
	oldtext longtext NOT NULL,
	userid int unsigned NOT NULL DEFAULT 0,
	added datetime NOT NULL,
	PRIMARY KEY (id),
	KEY tbl_row (tbl, rowid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

function tr_h($s) { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// what can be repaired: tab => table, id column, text column, title column, link
$targets = array(
	'descr'    => array('torrents', 'id', 'descr', 'name', 'torrents-details.php?id=%d', 'fa-align-left', tt_t("TR_TAB_DESCR", "Torrent descriptions")),
	'names'    => array('torrents', 'id', 'name', 'name', 'torrents-details.php?id=%d', 'fa-heading', tt_t("TR_TAB_NAMES", "Torrent names")),
	'comments' => array('comments', 'id', 'text', 'torrent', 'torrents-details.php?id=%d&tab=comments', 'fa-comments', tt_t("TR_TAB_COMMENTS", "Comments")),
	'news'     => array('news', 'id', 'body', 'title', 'index.php', 'fa-newspaper', tt_t("TR_TAB_NEWS", "News")),
);
foreach ($targets as $k => $t)
	if (!tt_ex_table($t[0]) || !tt_ex_col($t[0], $t[2]))
		unset($targets[$k]);
$tab = (string)($_GET['tab'] ?? $_POST['tab'] ?? 'descr');
if (!isset($targets[$tab]))
	$tab = (string)array_key_first($targets);
list($tbl, $idc, $col, $titleCol, $link) = $targets[$tab];

/* ---------------------------------------------------------------- save */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	tt_csrf_require();
	$do = (string)($_POST['do'] ?? '');
	$n = 0;
	if ($do === 'repair') {
		foreach (array_slice(array_filter(array_map('intval', (array)($_POST['ids'] ?? array()))), 0, 200) as $rid) {
			$r = tt_ex_row("SELECT `$col` AS t FROM `$tbl` WHERE `$idc` = $rid");
			if (!$r) continue;
			$fixed = tt_unmojibake($r['t']);
			if ($fixed === (string)$r['t']) continue;
			SQL_Query_exec("INSERT INTO text_repair_log (tbl, col, rowid, oldtext, userid, added) VALUES (" . sqlesc($tbl) . ", " . sqlesc($col) . ", $rid, " . sqlesc($r['t']) . ", " . (int)$CURUSER['id'] . ", '" . get_date_time() . "')");
			SQL_Query_exec("UPDATE `$tbl` SET `$col` = " . sqlesc($fixed) . " WHERE `$idc` = $rid");
			$n++;
		}
		write_log(tr_h($CURUSER['username']) . " repaired broken letters in $n rows of $tbl.$col");
		tt_redirect("text-repair.php?tab=$tab", sprintf(tt_t("TR_REPAIRED", "Repaired: %s."), $n), $n ? "success" : "info", 2);
	}
	if ($do === 'undo') {
		$lid = (int)($_POST['log'] ?? 0);
		$l = tt_ex_row("SELECT * FROM text_repair_log WHERE id = $lid");
		if ($l && isset(array_flip(array_column($targets, 0))[$l['tbl']])) {
			$t = null;
			foreach ($targets as $x) if ($x[0] === $l['tbl'] && $x[2] === $l['col']) $t = $x;
			if ($t) {
				SQL_Query_exec("UPDATE `{$t[0]}` SET `{$t[2]}` = " . sqlesc($l['oldtext']) . " WHERE `{$t[1]}` = " . (int)$l['rowid']);
				SQL_Query_exec("DELETE FROM text_repair_log WHERE id = $lid");
				write_log(tr_h($CURUSER['username']) . " undid the text repair of {$t[0]}.{$t[2]} #" . (int)$l['rowid']);
				$n = 1;
			}
		}
		tt_redirect("text-repair.php?tab=$tab&log=1", $n ? tt_t("TR_UNDONE", "The old text is back.") : T_("ERROR"), $n ? "success" : "error", 2);
	}
	header("Location: text-repair.php?tab=$tab");
	exit;
}

/* ---------------------------------------------------------------- scan */
// binary compare: with the normal collation 'Ã' would also match every plain 'a'
$like = array();
foreach (array('Ã', 'Â', 'â€', 'Å', 'Ä') as $p)
	$like[] = "`$col` COLLATE utf8mb4_bin LIKE " . sqlesc('%' . $p . '%');
$found = array();
$res = SQL_Query_exec("SELECT `$idc` AS rid, `$col` AS t, `$titleCol` AS title FROM `$tbl` WHERE " . implode(" OR ", $like) . " ORDER BY `$idc` DESC LIMIT 400");
while ($res && ($r = mysqli_fetch_assoc($res))) {
	$fx = tt_unmojibake($r['t']);
	if ($fx !== (string)$r['t'] && count($found) < 80)
		$found[] = $r + array('fixed' => $fx);
}

stdhead(tt_t("TR_TITLE", "Text repair"));
begin_frame("<i class='fa-solid fa-wand-magic-sparkles'></i> " . tr_h(tt_t("TR_TITLE", "Text repair")));
?>
<style>
.tr{--a:var(--surface,#121f38);--b:var(--surface-2,#16274a);--l:var(--border,#22365c);--l2:var(--border-strong,#2a4170);--m:var(--text-muted,#93a4c3);color:var(--text,#e6edf7);text-align:left}
.tr *{box-sizing:border-box}
.tr-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px}
.tr-tabs a{display:inline-flex;align-items:center;gap:8px;height:36px;padding:0 14px;border-radius:10px;border:1px solid var(--l2);background:var(--b);color:var(--text,#e6edf7)!important;font-weight:700;text-decoration:none!important}
.tr-tabs a.is-on{background:linear-gradient(135deg,#2f6fd6,#4c9be8);border-color:transparent;color:#fff!important}
.tr-note{display:flex;gap:10px;padding:12px 16px;border:1px solid var(--l2);border-left:4px solid var(--link,#7fb2f0);border-radius:12px;background:var(--a);margin:0 0 14px;color:var(--m)}
.tr-box{background:var(--a);border:1px solid var(--l);border-radius:14px;overflow:hidden;margin:0 0 16px}
.tr-bh{display:flex;align-items:center;gap:10px;padding:11px 16px;background:var(--b);border-bottom:1px solid var(--l);font-weight:800}
.tr-bh .r{margin-left:auto;display:flex;gap:10px;align-items:center;font-weight:500}
.tr-row{display:grid;grid-template-columns:28px minmax(0,1fr);gap:12px;padding:12px 16px;border-bottom:1px dotted var(--l2)}
.tr-row:last-child{border-bottom:0}
.tr-row small{color:var(--m)}
.tr-diff{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:6px}
.tr-diff div{padding:8px 10px;border-radius:8px;font-size:12.5px;white-space:pre-wrap;overflow-wrap:anywhere;max-height:160px;overflow:auto;border:1px solid var(--l2)}
.tr-diff .o{background:color-mix(in srgb,var(--danger,#e5534b) 8%,transparent)}.tr-diff .n{background:color-mix(in srgb,var(--success,#2fb37a) 8%,transparent)}
.tr-btn{display:inline-flex;align-items:center;gap:7px;height:32px;padding:0 13px;border-radius:9px;border:1px solid var(--l2);background:var(--b);color:var(--text,#e6edf7)!important;font:inherit;font-weight:700;font-size:12.5px;cursor:pointer;text-decoration:none!important}
.tr-btn.is-pri{background:linear-gradient(135deg,#2f6fd6,#4c9be8);border:0;color:#fff!important}
.tr-empty{padding:24px;text-align:center;color:var(--m)}
@media (max-width:760px){.tr-diff{grid-template-columns:1fr}}
</style>
<?php
echo "<div class='tr'><nav class='tr-tabs'>";
foreach ($targets as $k => $t)
	echo "<a href='text-repair.php?tab=$k' class='" . ($k === $tab && empty($_GET['log']) ? "is-on" : "") . "'><i class='fa-solid {$t[5]}'></i> " . tr_h($t[6]) . "</a>";
echo "<a href='text-repair.php?tab=$tab&amp;log=1' class='" . (!empty($_GET['log']) ? "is-on" : "") . "'><i class='fa-solid fa-clock-rotate-left'></i> " . tt_t("TR_LOG", "Undo") . "</a></nav>";

if (!empty($_GET['log'])) {
	$rows = array();
	$res = SQL_Query_exec("SELECT l.*, u.username FROM text_repair_log l LEFT JOIN users u ON u.id = l.userid ORDER BY l.id DESC LIMIT 100");
	while ($res && ($r = mysqli_fetch_assoc($res))) $rows[] = $r;
	echo "<div class='tr-box'><div class='tr-bh'><i class='fa-solid fa-clock-rotate-left'></i> " . tt_t("TR_LOG_TITLE", "Repaired texts (old version kept)") . "<span class='r'>" . count($rows) . "</span></div>";
	foreach ($rows as $r)
		echo "<div class='tr-row' style='grid-template-columns:minmax(0,1fr) auto'><div><b>" . tr_h($r['tbl'] . "." . $r['col']) . " #" . (int)$r['rowid'] . "</b> <small>" . tr_h($r['added']) . " &middot; " . tr_h($r['username'] ?? '?') . "</small>"
			. "<div class='tr-diff' style='grid-template-columns:1fr'><div class='o'>" . tr_h(mb_substr($r['oldtext'], 0, 400)) . "</div></div></div>"
			. "<form method='post' action='text-repair.php'>" . tt_csrf_field() . "<input type='hidden' name='do' value='undo'><input type='hidden' name='tab' value='" . tr_h($tab) . "'><input type='hidden' name='log' value='" . (int)$r['id'] . "'>"
			. "<button class='tr-btn' type='submit'><i class='fa-solid fa-rotate-left'></i> " . tt_t("TR_LOG", "Undo") . "</button></form></div>";
	if (!$rows)
		echo "<div class='tr-empty'>" . tt_t("TR_LOG_NONE", "Nothing repaired yet.") . "</div>";
	echo "</div></div>";
} else {
	echo "<div class='tr-note'><i class='fa-solid fa-circle-info'></i><div>" . tt_t("TR_INFO", "Old texts that were saved with the wrong encoding show signs like pustolovÅ¡Äina or Iâ€™ve. Check the preview (left: now, right: after the repair), tick what you want and press Repair. Every old text is kept and can be put back under Undo.") . "</div></div>";
	echo "<form method='post' action='text-repair.php'>" . tt_csrf_field() . "<input type='hidden' name='do' value='repair'><input type='hidden' name='tab' value='" . tr_h($tab) . "'>";
	echo "<div class='tr-box'><div class='tr-bh'><i class='fa-solid {$targets[$tab][5]}'></i> " . sprintf(tt_t("TR_FOUND", "Found: %s"), count($found))
		. ($found ? "<span class='r'><label style='display:flex;gap:6px;align-items:center'><input type='checkbox' checked onclick=\"this.closest('form').querySelectorAll('input.tr-c').forEach(function(c){c.checked=this.checked}.bind(this))\"> " . tt_t("TR_ALL", "all") . "</label>"
			. "<button class='tr-btn is-pri' type='submit'><i class='fa-solid fa-wand-magic-sparkles'></i> " . tt_t("TR_REPAIR", "Repair") . "</button></span>" : "") . "</div>";
	foreach ($found as $f) {
		$url = sprintf($link, (int)($tab === 'comments' ? $f['title'] : $f['rid']));
		$title = $tab === 'comments' ? "#" . (int)$f['rid'] . " &middot; torrent " . (int)$f['title'] : tr_h(tt_unmojibake($f['title']));
		echo "<div class='tr-row'><input class='tr-c' type='checkbox' name='ids[]' value='" . (int)$f['rid'] . "' checked><div><a href='" . tr_h($url) . "' target='_blank'>$title</a>"
			. "<div class='tr-diff'><div class='o'>" . tr_h(mb_substr($f['t'], 0, 700)) . "</div><div class='n'>" . tr_h(mb_substr($f['fixed'], 0, 700)) . "</div></div></div></div>";
	}
	if (!$found)
		echo "<div class='tr-empty'><i class='fa-solid fa-circle-check'></i> " . tt_t("TR_NONE", "No broken letters found.") . "</div>";
	echo "</div></form>";
	if (count($found) >= 80)
		echo "<p class='tr-empty'>" . tt_t("TR_MORE", "Only the first 80 are shown - repair them and open this tab again for the next ones.") . "</p>";
	echo "</div>";
}
end_frame();
stdfoot();
