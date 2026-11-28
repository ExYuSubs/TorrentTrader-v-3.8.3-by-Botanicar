<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - Announcements #
#================================#
#
#  modules/admin/announcements.php - announcements for members (25.11.2026)
#   - every member sees an announcement once as a popup (until he clicks OK)
#   - safe HTML is allowed (images, links, <center>, lists ...); scripts,
#     event handlers and javascript: links are removed (tt_ann_clean())
#   - for a class range, from / until a date (site time zone, SITE_TIMEZONE)
#   - "show again" resets who has read it
#   - access: class ANNOUNCE_CLASS (config.php, default 8)
#  The popup is printed by tt_announcements_render() in the theme footer.
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

tt_ex_need_class(tt_cfg('ANNOUNCE_CLASS', 8));
if ($_SERVER['REQUEST_METHOD'] === 'POST')
	tt_csrf_require();

$STYLES = array('info' => tt_t("ANN_STYLE_INFO", "Information"), 'success' => tt_t("ANN_STYLE_SUCCESS", "Good news"), 'warning' => tt_t("ANN_STYLE_WARNING", "Warning"), 'danger' => tt_t("ANN_STYLE_DANGER", "Important"));
$do = (string)($_POST['do'] ?? '');

if ($do === 'save') {
	$id    = (int)($_POST['id'] ?? 0);
	$title = mb_substr(trim((string)($_POST['title'] ?? '')), 0, 255);
	$body  = tt_ann_clean((string)($_POST['body'] ?? ''));
	$style = isset($STYLES[$_POST['style'] ?? '']) ? $_POST['style'] : 'info';
	$min   = max(0, (int)($_POST['min_class'] ?? 0));
	$max   = max(0, (int)($_POST['max_class'] ?? 0));
	$starts = tt_ex_local_to_utc($_POST['starts'] ?? '');
	$ends   = tt_ex_local_to_utc($_POST['ends'] ?? '');
	if ($title === '' || trim(strip_tags($body, '<img>')) === '')
		show_error_msg(T_("ERROR"), tt_t("ANN_EMPTY", "Title and text cannot be empty."), 1);
	if ($starts && $ends && $ends <= $starts)
		show_error_msg(T_("ERROR"), tt_t("ANN_BAD_DATES", "The end must be after the start."), 1);

	$set = "title = " . tt_sqlq($title) . ", body = " . tt_sqlq($body) . ", style = '$style', min_class = $min, max_class = $max, starts = " . ($starts ? tt_sqlq($starts) : "NULL") . ", ends = " . ($ends ? tt_sqlq($ends) : "NULL") . ", active = " . (!empty($_POST['active']) ? 1 : 0);
	if ($id) {
		SQL_Query_exec("UPDATE announcements SET $set WHERE id = $id");
		if (!empty($_POST['reset']))
			SQL_Query_exec("DELETE FROM announcement_reads WHERE ann_id = $id");
	} else {
		SQL_Query_exec("INSERT INTO announcements SET $set, created_by = " . (int)$CURUSER['id'] . ", created = " . tt_sqlq(get_date_time()));
	}
	write_log("Announcement '" . tt_h($title) . "' was saved by " . tt_h($CURUSER['username']));
	tt_redirect("announcements.php", tt_t("ANN_SAVED", "The announcement was saved."), "success");
}

if ($do === 'delete') {
	$id = (int)($_POST['id'] ?? 0);
	SQL_Query_exec("DELETE FROM announcements WHERE id = $id");
	SQL_Query_exec("DELETE FROM announcement_reads WHERE ann_id = $id");
	tt_redirect("announcements.php", tt_t("ENTRIES_DELETED", "Entries deleted."), "success");
}

if ($do === 'toggle') {
	SQL_Query_exec("UPDATE announcements SET active = 1 - active WHERE id = " . (int)($_POST['id'] ?? 0));
	tt_redirect("announcements.php", tt_t("UPDATE_COMPLETED", "Update completed."), "success", 1);
}

if ($do === 'reset') {
	SQL_Query_exec("DELETE FROM announcement_reads WHERE ann_id = " . (int)($_POST['id'] ?? 0));
	tt_redirect("announcements.php", tt_t("ANN_RESET_DONE", "Everybody will see the announcement again."), "success");
}

// ===================================================================== page
tt_ex_head(tt_t("ANN_TITLE", "Announcements"));
begin_frame("<i class='fa-solid fa-bullhorn'></i> " . tt_t("ANN_TITLE", "Announcements"));
echo "<div class='ex-wrap'>";

$groups = classlist();
$class_select = function ($name, $cur, $anyLabel) use ($groups) {
	$o = "<select name='$name' class='ex-input'><option value='0'>" . tt_h($anyLabel) . "</option>";
	foreach ($groups as $g)
		$o .= "<option value='" . (int)$g['group_id'] . "'" . ((int)$cur == (int)$g['group_id'] ? " selected='selected'" : "") . ">" . tt_h($g['level']) . "</option>";
	return $o . "</select>";
};

$edit = isset($_GET['edit']) ? tt_ex_row("SELECT * FROM announcements WHERE id = " . (int)$_GET['edit']) : null;
$a = $edit ?: array('id' => 0, 'title' => '', 'body' => '', 'style' => 'info', 'min_class' => 0, 'max_class' => 0, 'starts' => null, 'ends' => null, 'active' => 1);

echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-" . ($edit ? "pen" : "plus") . "'></i> " . ($edit ? tt_t("ANN_EDIT", "Edit announcement") : tt_t("ANN_NEW", "New announcement")) . "</span></div><div class='ex-card-body'>
	<p class='ex-intro'>" . tt_t("ANN_INTRO", "Each member sees the announcement once as a window, until he clicks OK. HTML is allowed (images, links, &lt;center&gt;, lists); scripts are removed.") . "</p>
	<form method='post' action='announcements.php'><input type='hidden' name='do' value='save' /><input type='hidden' name='id' value='" . (int)$a['id'] . "' />
	<div class='ex-form'>
		<div class='ex-field is-wide'><label>" . tt_t("EX_TITLE", "Title") . "</label><input type='text' name='title' class='ex-input' maxlength='255' value='" . tt_h($a['title']) . "' required='required' /></div>
		<div class='ex-field is-wide'><label>" . tt_t("ANN_BODY", "Text (HTML allowed)") . "</label><textarea name='body' class='ex-input' style='min-height:170px'>" . tt_h($a['body']) . "</textarea></div>
		<div class='ex-field'><label>" . tt_t("ANN_STYLE", "Style") . "</label><select name='style' class='ex-input'>";
foreach ($STYLES as $k => $v)
	echo "<option value='$k'" . ($a['style'] === $k ? " selected='selected'" : "") . ">" . tt_h($v) . "</option>";
echo "</select></div>
		<div class='ex-field'><label>" . tt_t("ANN_MIN_CLASS", "From class") . "</label>" . $class_select('min_class', $a['min_class'], tt_t("ANN_ALL", "all")) . "</div>
		<div class='ex-field'><label>" . tt_t("ANN_MAX_CLASS", "Up to class") . "</label>" . $class_select('max_class', $a['max_class'], tt_t("ANN_NO_LIMIT", "no limit")) . "</div>
		<div class='ex-field'><label>" . tt_t("ANN_STARTS", "Show from") . " (" . tt_h(tt_ex_tz()->getName()) . ")</label><input type='datetime-local' name='starts' class='ex-input' value='" . tt_h(tt_ex_utc_to_input($a['starts'])) . "' /></div>
		<div class='ex-field'><label>" . tt_t("ANN_ENDS", "Show until") . " (" . tt_h(tt_ex_tz()->getName()) . ")</label><input type='datetime-local' name='ends' class='ex-input' value='" . tt_h(tt_ex_utc_to_input($a['ends'])) . "' /></div>
		<div class='ex-field'><label><input type='checkbox' name='active' value='1'" . ((int)$a['active'] ? " checked='checked'" : "") . " /> " . tt_t("EX_ACTIVE", "Active") . "</label></div>"
		. ($edit ? "<div class='ex-field'><label><input type='checkbox' name='reset' value='1' /> " . tt_t("ANN_SHOW_AGAIN", "Show again to everybody") . "</label></div>" : "") . "
	</div>
	<div class='ex-actions'>" . ($edit ? "<a class='ex-btn' href='announcements.php'>" . T_("GO_BACK") . "</a>" : "") . "<button class='ex-btn ex-btn-primary'><i class='fa-solid fa-floppy-disk'></i> " . tt_t("EX_SAVE", "Save") . "</button></div>
	</form>";
if ($edit && $a['body'] !== '')
	echo "<h4>" . tt_t("ANN_PREVIEW", "Preview") . "</h4><div class='ex-card'><div class='ex-card-body'>" . tt_ann_clean($a['body']) . "</div></div>";
echo "</div></div>";

$members = (int)tt_ex_val("SELECT COUNT(*) FROM users WHERE enabled = 'yes' AND status = 'confirmed'");
$res = SQL_Query_exec("SELECT a.*, u.username, (SELECT COUNT(*) FROM announcement_reads r WHERE r.ann_id = a.id) AS readers FROM announcements a LEFT JOIN users u ON u.id = a.created_by ORDER BY a.id DESC LIMIT 100");
echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-list'></i> " . tt_t("ANN_LIST", "All announcements") . "</span></div>";
if (!mysqli_num_rows($res)) {
	echo "<div class='ex-empty'>" . tt_t("ANN_NONE", "No announcements yet.") . "</div>";
} else {
	echo "<div class='ex-table-wrap'><table class='ex-table'><thead><tr><th>" . tt_t("EX_TITLE", "Title") . "</th><th>" . tt_t("ANN_FOR", "For") . "</th><th>" . tt_t("ANN_PERIOD", "Period") . "</th><th class='ex-c'>" . tt_t("ANN_READ_BY", "Read by") . "</th><th class='ex-c'>" . tt_t("EX_ACTIVE", "Active") . "</th><th>" . tt_t("UB_BY", "By") . "</th><th></th></tr></thead><tbody>";
	while ($r = mysqli_fetch_assoc($res)) {
		$id = (int)$r['id'];
		$for = ((int)$r['min_class'] ? tt_h(get_user_class_name($r['min_class'])) : tt_t("ANN_ALL", "all")) . " &rarr; " . ((int)$r['max_class'] ? tt_h(get_user_class_name($r['max_class'])) : tt_t("ANN_NO_LIMIT", "no limit"));
		$btn = function ($do, $icon, $title, $cls = '', $confirm = '') use ($id) {
			return "<form method='post' action='announcements.php' style='display:inline'><input type='hidden' name='do' value='$do' /><input type='hidden' name='id' value='$id' /><button class='ex-btn ex-btn-sm $cls' title='" . tt_h($title) . "'" . ($confirm !== '' ? tt_ex_confirm($confirm) : "") . "><i class='fa-solid $icon'></i></button></form> ";
		};
		echo "<tr><td><span class='ex-pill'>" . tt_h($STYLES[$r['style']] ?? $r['style']) . "</span> <b>" . tt_h($r['title']) . "</b></td><td>$for</td><td>" . tt_ex_site_date($r['starts']) . " &rarr; " . tt_ex_site_date($r['ends']) . "</td>
			<td class='ex-c'>" . number_format((int)$r['readers']) . " / " . number_format($members) . "</td>
			<td class='ex-c'>" . ((int)$r['active'] ? "<i class='fa-solid fa-circle-check ex-good'></i>" : "<i class='fa-solid fa-circle-xmark ex-bad'></i>") . "</td>
			<td>" . tt_ex_user($r['created_by'], $r['username']) . "</td>
			<td class='ex-r' style='white-space:nowrap'><a class='ex-btn ex-btn-sm' href='announcements.php?edit=$id' title='" . tt_h(T_("EDIT")) . "'><i class='fa-solid fa-pen'></i></a> "
			. $btn('toggle', (int)$r['active'] ? 'fa-pause' : 'fa-play', (int)$r['active'] ? tt_t("ANN_DEACTIVATE", "Switch off") : tt_t("ANN_ACTIVATE", "Switch on"))
			. $btn('reset', 'fa-rotate', tt_t("ANN_SHOW_AGAIN", "Show again to everybody"), '', tt_t("ANN_CONFIRM_RESET", "Show this announcement again to everybody?"))
			. $btn('delete', 'fa-trash', T_("DELETE"), 'ex-btn-danger', tt_t("ANN_CONFIRM_DELETE", "Delete this announcement?")) . "</td></tr>";
	}
	echo "</tbody></table></div>";
}
echo "</div></div>";
end_frame();
stdfoot();
?>
