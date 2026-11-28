<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - Inactive users#
#================================#
#
#  modules/admin/inactiveusers.php - inactive members (25.11.2026)
#   - list of members that did not visit the site for X days (filter by days and class)
#   - for the selected ones: send a reminder e-mail, disable, delete
#   - only members of a LOWER class than yours can be changed
#   - automatic reminders / disabling: INACTIVE_AUTO_MAIL and
#     INACTIVE_AUTO_DISABLE_DAYS in config.php (run by the maintenance)
#   - access: class INACTIVE_CLASS (config.php, default 8)
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

tt_ex_need_class(tt_cfg('INACTIVE_CLASS', 8));

$days     = max(1, (int)($_REQUEST['days'] ?? tt_cfg('INACTIVE_DAYS', 90)));
$maxclass = (int)($_REQUEST['maxclass'] ?? tt_cfg('INACTIVE_MAX_CLASS', 3));
$back = "inactiveusers.php?days=$days&maxclass=$maxclass";

$do = (string)($_POST['do'] ?? '');
if ($do !== '') {
	tt_ex_need_post();
	$ids = tt_ex_ids($_POST['ids'] ?? array());
	// only lower classes, never yourself
	if ($ids) {
		$ok = array();
		$res = SQL_Query_exec("SELECT id FROM users WHERE id IN (" . implode(",", $ids) . ") AND class < " . (int)get_user_class() . " AND id != " . (int)$CURUSER['id']);
		while ($r = mysqli_fetch_row($res)) $ok[] = (int)$r[0];
		$ids = $ok;
	}
	if (!$ids)
		show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED"), 1);
	$list = implode(",", $ids);
	$n = 0;

	if ($do === 'mail') {
		$res = SQL_Query_exec("SELECT id, username, email, last_access FROM users WHERE id IN ($list)");
		while ($u = mysqli_fetch_assoc($res))
			if (tt_inactive_mail($u)) $n++;
		write_log(tt_h($CURUSER['username']) . " has sent an inactivity reminder to $n member(s)");
		tt_redirect($back, sprintf(tt_t("INACT_MAILED", "Reminders sent: %s"), $n), "success");
	}
	if ($do === 'disable') {
		SQL_Query_exec("UPDATE users SET enabled = 'no' WHERE id IN ($list)");
		$n = mysqli_affected_rows($GLOBALS["DBconnector"]);
		foreach ($ids as $id)
			SQL_Query_exec("INSERT INTO inactive_notices (user_id, sent_at, type) VALUES ($id, " . tt_sqlq(get_date_time()) . ", 'disable')");
		write_log(tt_h($CURUSER['username']) . " has disabled user(s): $list (inactive)");
		tt_redirect($back, sprintf(tt_t("INACT_DISABLED", "Disabled accounts: %s"), $n), "success");
	}
	if ($do === 'delete') {
		if ($CURUSER['delete_users'] != 'yes')
			show_error_msg(T_("ERROR"), T_("SORRY_NO_RIGHTS_TO_ACCESS"), 1);
		$res = SQL_Query_exec("SELECT id, username FROM users WHERE id IN ($list)");
		while ($u = mysqli_fetch_assoc($res)) {
			deleteaccount($u['id']);
			SQL_Query_exec("DELETE FROM inactive_notices WHERE user_id = " . (int)$u['id']);
			write_log(tt_h($CURUSER['username']) . " has deleted account: " . tt_h($u['username']) . " (inactive)");
			$n++;
		}
		tt_redirect($back, sprintf(tt_t("INACT_DELETED", "Deleted accounts: %s"), $n), "success");
	}
}

// ===================================================================== page
tt_ex_head(tt_t("INACT_TITLE", "Inactive users"));
begin_frame("<i class='fa-solid fa-user-slash'></i> " . tt_t("INACT_TITLE", "Inactive users"));
echo "<div class='ex-wrap'>";

$now = tt_sqlq(get_date_time());
$w = "u.enabled = 'yes' AND u.status = 'confirmed' AND u.class <= $maxclass AND u.last_access < DATE_SUB($now, INTERVAL $days DAY)";
$count = (int)tt_ex_val("SELECT COUNT(*) FROM users u WHERE $w");

$on = "<span class='ex-pill ex-good'>" . tt_t("EX_ON", "on") . "</span>";
$off = "<span class='ex-pill'>" . tt_t("EX_OFF", "off") . "</span>";
$autodis = (int)tt_cfg('INACTIVE_AUTO_DISABLE_DAYS', 0);
echo "<div class='ex-stats'>
	<div class='ex-stat'>" . tt_t("INACT_FOUND", "Inactive members") . "<b class='ex-warn'>" . number_format($count) . "</b></div>
	<div class='ex-stat'>" . tt_t("INACT_AUTO_MAIL", "Automatic reminders") . "<b>" . (tt_cfg('INACTIVE_AUTO_MAIL', false) ? $on : $off) . "</b></div>
	<div class='ex-stat'>" . tt_t("INACT_AUTO_DISABLE", "Automatic disabling") . "<b>" . ($autodis ? $on . " " . sprintf(tt_t("INACT_DAYS_AFTER", "%s days after the reminder"), $autodis) : $off) . "</b></div>
</div>";

echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-filter'></i> " . tt_t("INACT_FILTER", "Filter") . "</span>
	<form method='get' action='inactiveusers.php' style='display:flex;gap:8px;align-items:center;flex-wrap:wrap'>
		<label>" . tt_t("INACT_NOT_SEEN", "Not seen for (days)") . " <input type='number' name='days' min='1' value='$days' class='ex-input' style='width:90px' /></label>
		<label>" . tt_t("INACT_UP_TO_CLASS", "up to class") . " <select name='maxclass' class='ex-input' style='width:auto'>";
foreach (classlist() as $g)
	echo "<option value='" . (int)$g['group_id'] . "'" . ((int)$g['group_id'] == $maxclass ? " selected='selected'" : "") . ">" . tt_h($g['level']) . "</option>";
echo "</select></label><button class='ex-btn'><i class='fa-solid fa-magnifying-glass'></i></button></form></div>";

list($pt, $pb, $limit) = pager(50, $count, "inactiveusers.php?days=$days&amp;maxclass=$maxclass&amp;");
$res = SQL_Query_exec("SELECT u.id, u.username, u.email, u.class, u.added, u.last_access, u.uploaded, u.downloaded,
	(SELECT MAX(n.sent_at) FROM inactive_notices n WHERE n.user_id = u.id AND n.type = 'mail') AS reminded
	FROM users u WHERE $w ORDER BY u.last_access ASC $limit");

if (!mysqli_num_rows($res)) {
	echo "<div class='ex-empty'>" . tt_t("INACT_NONE", "No inactive members with this filter.") . "</div>";
} else {
	if ($count > 50) echo $pt;
	echo "<form method='post' action='inactiveusers.php'><input type='hidden' name='days' value='$days' /><input type='hidden' name='maxclass' value='$maxclass' />
		<div class='ex-table-wrap'><table class='ex-table'><thead><tr><th><input type='checkbox' onclick=\"document.querySelectorAll('input[name=\\'ids[]\\']').forEach(function(c){c.checked=this.checked}.bind(this))\" /></th>
		<th>" . tt_t("EX_MEMBER", "Member") . "</th><th>" . T_("CLASS") . "</th><th>" . T_("EMAIL") . "</th><th>" . T_("REGISTERED") . "</th><th>" . tt_t("ACP_LAST_ACCESS", "Last access") . "</th><th class='ex-c'>" . tt_t("INACT_DAYS", "Days") . "</th><th class='ex-r'>" . T_("UPLOADED") . " / " . T_("DOWNLOADED") . "</th><th>" . tt_t("INACT_REMINDED", "Reminder") . "</th></tr></thead><tbody>";
	while ($u = mysqli_fetch_assoc($res)) {
		$d = (int)floor((time() - sql_timestamp_to_unix_timestamp($u['last_access'])) / 86400);
		$can = ((int)$u['class'] < get_user_class());
		echo "<tr><td>" . ($can ? "<input type='checkbox' name='ids[]' value='" . (int)$u['id'] . "' />" : "") . "</td><td>" . tt_ex_user($u['id'], $u['username']) . "</td><td>" . tt_h(get_user_class_name($u['class'])) . "</td><td>" . tt_h($u['email']) . "</td>
			<td>" . tt_ex_date($u['added'], 'd.m.Y') . "</td><td>" . tt_ex_date($u['last_access'], 'd.m.Y') . "</td><td class='ex-c'><b class='ex-warn'>$d</b></td>
			<td class='ex-r'><span class='ex-good'>" . mksize($u['uploaded']) . "</span> / <span class='ex-bad'>" . mksize($u['downloaded']) . "</span></td><td>" . ($u['reminded'] ? tt_ex_date($u['reminded'], 'd.m.Y') : "---") . "</td></tr>";
	}
	echo "</tbody></table></div>
		<div class='ex-card-body ex-actions' style='justify-content:flex-start'>
			<button class='ex-btn ex-btn-primary' name='do' value='mail'><i class='fa-solid fa-envelope'></i> " . tt_t("INACT_SEND_MAIL", "Send reminder e-mail") . "</button>
			<button class='ex-btn' name='do' value='disable'" . tt_ex_confirm(tt_t("INACT_CONFIRM_DISABLE", "Disable the selected accounts?")) . "><i class='fa-solid fa-ban'></i> " . tt_t("INACT_DISABLE", "Disable") . "</button>"
			. ($CURUSER['delete_users'] == 'yes' ? "<button class='ex-btn ex-btn-danger' name='do' value='delete'" . tt_ex_confirm(tt_t("ACP_CONFIRM_DELETE_USERS", "Delete the selected accounts? This cannot be undone.")) . "><i class='fa-solid fa-trash'></i> " . T_("DELETE") . "</button>" : "") . "
		</div></form>";
	if ($count > 50) echo $pb;
}
echo "</div></div>";
end_frame();
stdfoot();
?>
