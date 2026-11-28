<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - Freeleech     #
#================================#
#
#  modules/admin/setfreeleech.php - freeleech manager (25.11.2026)
#   Tab "Torrents": search torrents, set / remove freeleech for the selected
#     ones - for ever or for X days (the end is handled by the maintenance)
#   Tab "Events": site-wide freeleech for a period (e.g. a weekend). At the
#     start every local torrent without freeleech gets it, at the end ONLY
#     those torrents lose it again - freeleech that was set by hand stays.
#   Access: class FREELEECH_CLASS (config.php, default 7)
#
#  27.11.2026: double upload "x2" - the same list can set / remove x2 for
#   the selected torrents (for ever or for X days); filter "only x2";
#   column x2 in the list. Needs sql/tracker_slots_x2_install.sql.
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

tt_ex_need_class(tt_cfg('FREELEECH_CLASS', 7));
if ($_SERVER['REQUEST_METHOD'] === 'POST')
	tt_csrf_require();

$tab = (($_GET['tab'] ?? '') === 'events') ? 'events' : 'torrents';
$do  = (string)($_POST['do'] ?? '');

if ($do === 'set' || $do === 'unset') {
	$ids = tt_ex_ids($_POST['ids'] ?? array());
	if (!$ids)
		show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED"), 1);
	$list = implode(",", $ids);
	if ($do === 'set') {
		$days = max(0, (int)($_POST['days'] ?? 0));
		$until = $days ? tt_sqlq(gmdate('Y-m-d H:i:s', time() + $days * 86400)) : "NULL";
		SQL_Query_exec("UPDATE torrents SET freeleech = 1, freeleech_until = $until, freeleech_event = 0 WHERE id IN ($list)");
	} else {
		SQL_Query_exec("UPDATE torrents SET freeleech = 0, freeleech_until = NULL, freeleech_event = 0 WHERE id IN ($list)");
	}
	write_log(tt_h($CURUSER['username']) . " has " . ($do === 'set' ? "set" : "removed") . " freeleech for torrent(s): $list");
	tt_redirect("setfreeleech.php?" . http_build_query(array('q' => $_POST['q'] ?? '', 'f' => $_POST['f'] ?? '')), tt_t("FREELEECH_UPDATED", "Freeleech has been updated."), "success");
}

if (($do === 'x2set' || $do === 'x2unset') && tt_ex_col('torrents', 'doubleup')) {
	$ids = tt_ex_ids($_POST['ids'] ?? array());
	if (!$ids)
		show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED"), 1);
	$list = implode(",", $ids);
	if ($do === 'x2set') {
		$days = max(0, (int)($_POST['days'] ?? 0));
		$until = $days ? tt_sqlq(gmdate('Y-m-d H:i:s', time() + $days * 86400)) : "NULL";
		SQL_Query_exec("UPDATE torrents SET doubleup = 'yes', doubleup_until = $until WHERE id IN ($list) AND external <> 'yes'");
	} else {
		SQL_Query_exec("UPDATE torrents SET doubleup = 'no', doubleup_until = NULL WHERE id IN ($list)");
	}
	write_log(tt_h($CURUSER['username']) . " has " . ($do === 'x2set' ? "set" : "removed") . " double upload (x2) for torrent(s): $list");
	tt_redirect("setfreeleech.php?" . http_build_query(array('q' => $_POST['q'] ?? '', 'f' => $_POST['f'] ?? '')), tt_t("X2_UPDATED", "Double upload has been updated."), "success");
}

if ($do === 'event_add') {
	$starts = tt_ex_local_to_utc($_POST['starts'] ?? '') ?: get_date_time();
	$ends   = tt_ex_local_to_utc($_POST['ends'] ?? '');
	$reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 255);
	if (!$ends || $ends <= $starts || $ends <= get_date_time())
		show_error_msg(T_("ERROR"), tt_t("FL_BAD_DATES", "The end must be in the future and after the start."), 1);
	SQL_Query_exec("INSERT INTO freeleech_events (starts, ends, reason, status, created_by, created) VALUES (" . tt_sqlq($starts) . ", " . tt_sqlq($ends) . ", " . tt_sqlq($reason) . ", 'pending', " . (int)$CURUSER['id'] . ", " . tt_sqlq(get_date_time()) . ")");
	tt_maint_freeleech();   // starts at once if the start is now
	write_log(tt_h($CURUSER['username']) . " has settled all local torrents as freeleech from $starts to $ends (UTC)");
	tt_redirect("setfreeleech.php?tab=events", tt_t("FL_EVENT_SAVED", "The freeleech event was saved."), "success");
}

if ($do === 'event_stop') {
	$id = (int)($_POST['id'] ?? 0);
	$e = tt_ex_row("SELECT * FROM freeleech_events WHERE id = $id");
	if ($e && in_array($e['status'], array('pending', 'active'), true)) {
		if ($e['status'] === 'active') {
			// end it now - the maintenance takes the event freeleech back
			SQL_Query_exec("UPDATE freeleech_events SET ends = " . tt_sqlq(get_date_time()) . " WHERE id = $id");
			tt_maint_freeleech();
		} else {
			SQL_Query_exec("UPDATE freeleech_events SET status = 'cancelled' WHERE id = $id");
		}
		write_log("Freeleech event #$id was stopped by " . tt_h($CURUSER['username']));
	}
	tt_redirect("setfreeleech.php?tab=events", tt_t("FL_EVENT_STOPPED", "The event was stopped."), "success");
}

// ===================================================================== page
tt_ex_head(tt_t("FL_TITLE", "Freeleech manager"));
begin_frame("<i class='fa-solid fa-bolt'></i> " . tt_t("FL_TITLE", "Freeleech manager"));
echo "<div class='ex-wrap'>";

$hasX2 = tt_ex_col('torrents', 'doubleup');
$free  = (int)tt_ex_val("SELECT COUNT(*) FROM torrents WHERE freeleech = 1");
$total = (int)tt_ex_val("SELECT COUNT(*) FROM torrents");
$active = tt_ex_row("SELECT * FROM freeleech_events WHERE status = 'active' ORDER BY ends DESC LIMIT 1");
echo "<div class='ex-stats'>
	<div class='ex-stat'>" . tt_t("FL_FREE_TORRENTS", "Freeleech torrents") . "<b class='ex-good'>" . number_format($free) . " / " . number_format($total) . "</b></div>
	<div class='ex-stat'>" . tt_t("FL_TIMED", "With an end date") . "<b>" . number_format((int)tt_ex_val("SELECT COUNT(*) FROM torrents WHERE freeleech = 1 AND freeleech_until IS NOT NULL")) . "</b></div>
	" . ($hasX2 ? "<div class='ex-stat'>" . tt_t("X2_TORRENTS", "Double upload (x2)") . "<b class='ex-warn'>" . number_format((int)tt_ex_val("SELECT COUNT(*) FROM torrents WHERE doubleup = 'yes'")) . "</b></div>" : "") . "
	<div class='ex-stat'>" . tt_t("FL_EVENT_NOW", "Event running") . "<b class='" . ($active ? "ex-warn" : "") . "'>" . ($active ? tt_t("EX_YES_UNTIL", "until") . " " . tt_ex_site_date($active['ends']) : T_("NO")) . "</b></div>
</div>";
echo tt_ex_tabs("setfreeleech.php?x=1", array('torrents' => "<i class='fa-solid fa-magnet'></i> " . T_("TORRENTS"), 'events' => "<i class='fa-solid fa-calendar-days'></i> " . tt_t("FL_EVENTS", "Events")), $tab);

if ($tab === 'torrents') {
	$q = trim((string)($_GET['q'] ?? ''));
	$f = (string)($_GET['f'] ?? '');
	$where = array("1=1");
	if ($q !== '') $where[] = (ctype_digit($q) ? "(id = " . (int)$q . " OR name LIKE " . tt_sqlq("%$q%") . ")" : "name LIKE " . tt_sqlq("%$q%"));
	if ($f === 'yes') $where[] = "freeleech = 1";
	if ($f === 'no') $where[] = "freeleech = 0";
	if ($f === 'x2' && $hasX2) $where[] = "doubleup = 'yes'";
	$w = implode(" AND ", $where);
	$count = (int)tt_ex_val("SELECT COUNT(*) FROM torrents WHERE $w");
	list($pt, $pb, $limit) = pager(50, $count, "setfreeleech.php?q=" . urlencode($q) . "&amp;f=" . urlencode($f) . "&amp;");
	$res = SQL_Query_exec("SELECT id, name, size, added, seeders, leechers, external, freeleech, freeleech_until, freeleech_event" . ($hasX2 ? ", doubleup, doubleup_until" : "") . " FROM torrents WHERE $w ORDER BY added DESC $limit");

	echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-magnet'></i> " . T_("TORRENTS") . "</span>
		<form method='get' action='setfreeleech.php' style='display:flex;gap:6px;flex-wrap:wrap'><input type='text' name='q' class='ex-input' style='width:220px' value='" . tt_h($q) . "' placeholder='" . tt_h(tt_t("FL_SEARCH", "Name or ID")) . "' />
		<select name='f' class='ex-input' style='width:auto'><option value=''>" . T_("ANY") . "</option><option value='yes'" . ($f === 'yes' ? " selected='selected'" : "") . ">" . tt_t("FL_ONLY_FREE", "only freeleech") . "</option><option value='no'" . ($f === 'no' ? " selected='selected'" : "") . ">" . tt_t("FL_ONLY_NOT_FREE", "without freeleech") . "</option>" . ($hasX2 ? "<option value='x2'" . ($f === 'x2' ? " selected='selected'" : "") . ">" . tt_t("X2_ONLY", "only x2") . "</option>" : "") . "</select>
		<button class='ex-btn'><i class='fa-solid fa-magnifying-glass'></i></button></form></div>";
	if ($count > 50) echo $pt;
	if (!mysqli_num_rows($res)) {
		echo "<div class='ex-empty'>" . T_("NOTHING_FOUND") . "</div>";
	} else {
		echo "<form method='post' action='setfreeleech.php'><input type='hidden' name='q' value='" . tt_h($q) . "' /><input type='hidden' name='f' value='" . tt_h($f) . "' />
			<div class='ex-table-wrap'><table class='ex-table'><thead><tr><th><input type='checkbox' onclick=\"document.querySelectorAll('input[name=\\'ids[]\\']').forEach(function(c){c.checked=this.checked}.bind(this))\" /></th><th>" . T_("NAME") . "</th><th class='ex-r'>" . T_("SIZE") . "</th><th>" . T_("ADDED") . "</th><th class='ex-c'>S / L</th><th>Freeleech</th>" . ($hasX2 ? "<th>x2</th>" : "") . "</tr></thead><tbody>";
		while ($t = mysqli_fetch_assoc($res)) {
			if ((int)$t['freeleech'])
				$fl = "<span class='ex-pill ex-good'><i class='fa-solid fa-gift'></i> " . ((int)$t['freeleech_event'] ? tt_t("FL_FROM_EVENT", "event") : ($t['freeleech_until'] ? tt_t("EX_YES_UNTIL", "until") . " " . tt_ex_site_date($t['freeleech_until']) : tt_t("FL_FOREVER", "for ever"))) . "</span>";
			else
				$fl = "<span style='opacity:.6'>---</span>";
			echo "<tr><td><input type='checkbox' name='ids[]' value='" . (int)$t['id'] . "' /></td><td><a href='torrents-details.php?id=" . (int)$t['id'] . "'>" . tt_h(CutName($t['name'], 80)) . "</a>" . ($t['external'] == 'yes' ? " <i class='fa-solid fa-globe' title='" . tt_h(tt_t("EXTERNAL", "External")) . "'></i>" : "") . "</td>
				<td class='ex-r'>" . mksize($t['size']) . "</td><td>" . tt_ex_date($t['added'], 'd.m.Y') . "</td><td class='ex-c'><span class='ex-good'>" . (int)$t['seeders'] . "</span> / <span class='ex-bad'>" . (int)$t['leechers'] . "</span></td><td>$fl</td>"
				. ($hasX2 ? "<td>" . ($t['doubleup'] === 'yes' ? "<span class='ex-pill ex-warn'><i class='fa-solid fa-angles-up'></i> " . ($t['doubleup_until'] ? tt_t("EX_YES_UNTIL", "until") . " " . tt_ex_site_date($t['doubleup_until']) : tt_t("FL_FOREVER", "for ever")) . "</span>" : "<span style='opacity:.6'>---</span>") . "</td>" : "") . "</tr>";
		}
		echo "</tbody></table></div>
			<div class='ex-card-body ex-actions' style='justify-content:flex-start;align-items:center'>
				<button class='ex-btn ex-btn-primary' name='do' value='set'><i class='fa-solid fa-gift'></i> " . tt_t("FL_SET", "Set freeleech") . "</button>
				<label>" . tt_t("FL_FOR_DAYS", "for days (0 = for ever)") . " <input type='number' name='days' min='0' value='0' class='ex-input' style='width:80px' /></label>
				<button class='ex-btn ex-btn-danger' name='do' value='unset'><i class='fa-solid fa-xmark'></i> " . tt_t("FL_UNSET", "Remove freeleech") . "</button>"
				. ($hasX2 ? "<span style='flex-basis:100%;height:0'></span>
				<button class='ex-btn' name='do' value='x2set' style='background:linear-gradient(135deg,#ffd95a,#e0a800);border-color:#e0a800;color:#1a1200'><i class='fa-solid fa-angles-up'></i> " . tt_t("X2_SET", "Set double upload (x2)") . "</button>
				<button class='ex-btn ex-btn-danger' name='do' value='x2unset'><i class='fa-solid fa-xmark'></i> " . tt_t("X2_UNSET", "Remove x2") . "</button>
				<span style='opacity:.7'>" . tt_t("X2_DAYS_NOTE", "uses the same number of days") . "</span>" : "") . "
			</div></form>";
	}
	if ($count > 50) echo $pb;
	echo "</div>";
}

if ($tab === 'events') {
	$tz = tt_h(tt_ex_tz()->getName());
	echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-calendar-plus'></i> " . tt_t("FL_NEW_EVENT", "New freeleech event") . "</span></div><div class='ex-card-body'>
		<p class='ex-intro'>" . tt_t("FL_EVENT_INTRO", "During the event every local torrent is freeleech. When it ends, only the torrents that got freeleech from the event lose it - freeleech that was set by hand stays.") . "</p>
		<form method='post' action='setfreeleech.php?tab=events'><input type='hidden' name='do' value='event_add' />
		<div class='ex-form'>
			<div class='ex-field'><label>" . tt_t("FL_STARTS", "Start (empty = now)") . " ($tz)</label><input type='datetime-local' name='starts' class='ex-input' /></div>
			<div class='ex-field'><label>" . tt_t("FL_ENDS", "End") . " ($tz)</label><input type='datetime-local' name='ends' class='ex-input' required='required' /></div>
			<div class='ex-field is-wide'><label>" . tt_t("FL_REASON", "Reason (e.g. birthday of the site)") . "</label><input type='text' name='reason' class='ex-input' maxlength='255' /></div>
		</div>
		<div class='ex-actions'><button class='ex-btn ex-btn-primary'><i class='fa-solid fa-floppy-disk'></i> " . tt_t("EX_SAVE", "Save") . "</button></div>
		</form></div></div>";

	$labels = array('pending' => array('ex-info', tt_t("FL_ST_PENDING", "waiting")), 'active' => array('ex-good', tt_t("FL_ST_ACTIVE", "running")), 'done' => array('', tt_t("FL_ST_DONE", "finished")), 'cancelled' => array('ex-bad', tt_t("FL_ST_CANCELLED", "cancelled")));
	$res = SQL_Query_exec("SELECT e.*, u.username FROM freeleech_events e LEFT JOIN users u ON u.id = e.created_by ORDER BY e.id DESC LIMIT 50");
	echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-calendar-days'></i> " . tt_t("FL_EVENTS", "Events") . "</span></div>";
	if (!mysqli_num_rows($res)) {
		echo "<div class='ex-empty'>" . tt_t("FL_NO_EVENTS", "No events yet.") . "</div>";
	} else {
		echo "<div class='ex-table-wrap'><table class='ex-table'><thead><tr><th>#</th><th>" . tt_t("FL_STARTS_SHORT", "Start") . "</th><th>" . tt_t("FL_ENDS", "End") . "</th><th>" . tt_t("FL_REASON_SHORT", "Reason") . "</th><th>" . tt_t("EX_STATUS", "Status") . "</th><th>" . tt_t("UB_BY", "By") . "</th><th></th></tr></thead><tbody>";
		while ($e = mysqli_fetch_assoc($res)) {
			$l = $labels[$e['status']] ?? array('', tt_h($e['status']));
			$stop = in_array($e['status'], array('pending', 'active'), true) ? "<form method='post' action='setfreeleech.php?tab=events' style='display:inline'><input type='hidden' name='do' value='event_stop' /><input type='hidden' name='id' value='" . (int)$e['id'] . "' /><button class='ex-btn ex-btn-sm ex-btn-danger'" . tt_ex_confirm(tt_t("FL_CONFIRM_STOP", "Stop this event now?")) . "><i class='fa-solid fa-stop'></i> " . tt_t("FL_STOP", "Stop") . "</button></form>" : "";
			echo "<tr><td>" . (int)$e['id'] . "</td><td>" . tt_ex_site_date($e['starts']) . "</td><td>" . tt_ex_site_date($e['ends']) . "</td><td>" . tt_h($e['reason']) . "</td><td><span class='ex-pill " . $l[0] . "'>" . $l[1] . "</span></td><td>" . tt_ex_user($e['created_by'], $e['username']) . "</td><td class='ex-r'>$stop</td></tr>";
		}
		echo "</tbody></table></div>";
	}
	echo "</div>";
}

echo "</div>";
end_frame();
stdfoot();
?>
