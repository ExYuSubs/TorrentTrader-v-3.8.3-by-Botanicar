<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - Upload bonus  #
#================================#
#
#  modules/admin/upload-bonus.php - give / take upload (25.11.2026)
#   - targets: single members (user names), whole classes, or all members
#   - add or remove an amount in GB (decimals allowed), optional PM
#   - every action is saved in upload_bonus_log (history below the form)
#   - access: class UPLOAD_BONUS_CLASS (config.php, default 8)
#   - you never change your own upload; upload can only be REMOVED from
#     members of a lower class; MAX_GB per action from config
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

tt_ex_need_class(tt_cfg('UPLOAD_BONUS_CLASS', 8));

if (($_POST['do'] ?? '') === 'give') {
	tt_ex_need_post();

	$mode   = (string)($_POST['mode'] ?? '');
	$op     = (($_POST['op'] ?? 'add') === 'remove') ? 'remove' : 'add';
	$gb     = round((float)str_replace(',', '.', (string)($_POST['gb'] ?? '0')), 3);
	$reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 255);
	$maxgb  = (float)tt_cfg('UPLOAD_BONUS_MAX_GB', 1000);

	if ($gb <= 0 || $gb > $maxgb)
		show_error_msg(T_("ERROR"), sprintf(tt_t("UB_BAD_AMOUNT", "The amount must be between 0 and %s GB."), $maxgb), 1);
	if ($reason === '')
		show_error_msg(T_("ERROR"), tt_t("UB_NO_REASON", "Please type a reason."), 1);

	$where = array("enabled = 'yes'", "status = 'confirmed'", "id != " . (int)$CURUSER['id']);
	if ($op === 'remove')
		$where[] = "class < " . (int)get_user_class();

	if ($mode === 'users') {
		$names = array_values(array_filter(array_map('trim', preg_split('/[,;\r\n]+/', (string)($_POST['users'] ?? '')))));
		if (!$names)
			show_error_msg(T_("ERROR"), tt_t("UB_NO_USERS", "Type at least one user name."), 1);
		$where[] = "username IN (" . implode(",", array_map('tt_sqlq', array_slice($names, 0, 500))) . ")";
		$target = implode(", ", $names);
	} elseif ($mode === 'classes') {
		$cls = tt_ex_ids($_POST['classes'] ?? array());
		if (!$cls)
			show_error_msg(T_("ERROR"), tt_t("ACP_NO_GROUPS_SELECTED", "No groups selected."), 1);
		$where[] = "class IN (" . implode(",", $cls) . ")";
		$target = "class " . implode(",", $cls);
	} elseif ($mode === 'all') {
		$target = "all";
	} else {
		show_error_msg(T_("ERROR"), tt_t("ACP_SELECT_SOMETHING", "Please select something."), 1);
	}

	$bytes = sprintf('%.0f', $gb * 1073741824);
	$w = implode(" AND ", $where);

	// ids first: the PMs go exactly to the members that were changed
	$ids = array();
	$res = SQL_Query_exec("SELECT id FROM users WHERE $w");
	while ($r = mysqli_fetch_row($res)) $ids[] = (int)$r[0];
	if (!$ids)
		show_error_msg(T_("ERROR"), tt_t("UB_NOBODY", "No member matches (you cannot change yourself, and upload can only be removed from lower classes)."), 1);

	foreach (array_chunk($ids, 1000) as $chunk) {
		$list = implode(",", $chunk);
		if ($op === 'add')
			SQL_Query_exec("UPDATE users SET uploaded = uploaded + $bytes WHERE id IN ($list)");
		else  // never below 0 (the column is unsigned)
			SQL_Query_exec("UPDATE users SET uploaded = IF(uploaded > $bytes, uploaded - $bytes, 0) WHERE id IN ($list)");

		if (!empty($_POST['sendpm'])) {
			$subject = ($op === 'add') ? tt_t("UB_PM_ADD_SUBJ", "You got an upload bonus") : tt_t("UB_PM_REMOVE_SUBJ", "Upload was removed from your account");
			$msg = sprintf(($op === 'add') ? tt_t("UB_PM_ADD", "You got [b]%s GB[/b] upload.\nReason: %s") : tt_t("UB_PM_REMOVE", "[b]%s GB[/b] upload was removed from your account.\nReason: %s"), rtrim(rtrim(number_format($gb, 3, '.', ''), '0'), '.'), $reason);
			SQL_Query_exec("INSERT INTO messages (sender, receiver, added, subject, msg) SELECT 0, id, " . tt_sqlq(get_date_time()) . ", " . tt_sqlq($subject) . ", " . tt_sqlq($msg) . " FROM users WHERE id IN ($list)");
		}
	}

	$signed = ($op === 'add') ? $bytes : '-' . $bytes;
	SQL_Query_exec("INSERT INTO upload_bonus_log (target, amount, affected, reason, added_by, added) VALUES (" . tt_sqlq(mb_substr($target, 0, 255)) . ", $signed, " . count($ids) . ", " . tt_sqlq($reason) . ", " . (int)$CURUSER['id'] . ", " . tt_sqlq(get_date_time()) . ")");
	write_log(tt_h($CURUSER['username']) . " has changed upload for user(s) " . tt_h(mb_substr($target, 0, 200)) . ": " . ($op === 'add' ? '+' : '-') . "$gb GB (" . count($ids) . ")");

	tt_redirect("upload-bonus.php", sprintf(tt_t("UB_DONE", "Done: %s members changed."), count($ids)), "success");
}

// ===================================================================== page
tt_ex_head(tt_t("UB_TITLE", "Upload bonus"));
begin_frame("<i class='fa-solid fa-cloud-arrow-up'></i> " . tt_t("UB_TITLE", "Upload bonus"));
echo "<div class='ex-wrap'>";

echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-gift'></i> " . tt_t("UB_GIVE", "Give or remove upload") . "</span></div><div class='ex-card-body'>
	<form method='post' action='upload-bonus.php' id='ubform'><input type='hidden' name='do' value='give' />
	<div class='ex-form'>
		<div class='ex-field'><label>" . tt_t("UB_ACTION", "Action") . "</label><select name='op' class='ex-input'><option value='add'>" . tt_t("UB_ADD", "Add upload") . "</option><option value='remove'>" . tt_t("UB_REMOVE", "Remove upload") . "</option></select></div>
		<div class='ex-field'><label>" . tt_t("UB_AMOUNT", "Amount (GB)") . "</label><input type='text' name='gb' class='ex-input' required='required' placeholder='10' /></div>
		<div class='ex-field'><label>" . tt_t("UB_TARGET", "To whom") . "</label><select name='mode' class='ex-input' id='ubmode'>
			<option value='users'>" . tt_t("UB_MODE_USERS", "Single members") . "</option>
			<option value='classes'>" . tt_t("UB_MODE_CLASSES", "Whole classes") . "</option>
			<option value='all'>" . tt_t("UB_MODE_ALL", "All members") . "</option></select></div>
		<div class='ex-field is-wide' id='ub-users'><label>" . tt_t("UB_USERS", "User names (separated by comma or new line)") . "</label><textarea name='users' class='ex-input' style='min-height:70px'></textarea></div>
		<div class='ex-field is-wide' id='ub-classes' style='display:none'><label>" . tt_t("UB_CLASSES", "Classes") . "</label><div style='display:flex;flex-wrap:wrap;gap:10px'>";
foreach (classlist() as $g)
	echo "<label class='ex-pill'><input type='checkbox' name='classes[]' value='" . (int)$g['group_id'] . "' /> " . tt_h($g['level']) . "</label>";
echo "</div></div>
		<div class='ex-field is-wide'><label>" . tt_t("UB_REASON", "Reason (shown in the PM and in the history)") . "</label><input type='text' name='reason' class='ex-input' maxlength='255' required='required' /></div>
		<div class='ex-field is-wide'><label><input type='checkbox' name='sendpm' value='1' checked='checked' /> " . tt_t("UB_SEND_PM", "Send a private message to the members") . "</label></div>
	</div>
	<div class='ex-actions'><button class='ex-btn ex-btn-primary'" . tt_ex_confirm(tt_t("UB_CONFIRM", "Change the upload now?")) . "><i class='fa-solid fa-check'></i> " . tt_t("UB_EXECUTE", "Execute") . "</button></div>
	</form></div></div>";
?>
<script>
(function () {
	var m = document.getElementById('ubmode');
	function upd() { document.getElementById('ub-users').style.display = m.value === 'users' ? '' : 'none'; document.getElementById('ub-classes').style.display = m.value === 'classes' ? '' : 'none'; }
	m.addEventListener('change', upd); upd();
})();
</script>
<?php
$count = (int)tt_ex_val("SELECT COUNT(*) FROM upload_bonus_log");
list($pt, $pb, $limit) = pager(30, $count, "upload-bonus.php?");
$res = SQL_Query_exec("SELECT l.*, u.username FROM upload_bonus_log l LEFT JOIN users u ON u.id = l.added_by ORDER BY l.id DESC $limit");
echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-clock-rotate-left'></i> " . tt_t("UB_HISTORY", "History") . "</span></div>";
if (!mysqli_num_rows($res)) {
	echo "<div class='ex-empty'>" . tt_t("UB_NO_HISTORY", "Nothing yet.") . "</div>";
} else {
	if ($count > 30) echo $pt;
	echo "<div class='ex-table-wrap'><table class='ex-table'><thead><tr><th>" . tt_t("EX_DATE", "Date") . "</th><th>" . tt_t("UB_TARGET", "To whom") . "</th><th class='ex-r'>" . tt_t("UB_AMOUNT_SHORT", "Amount") . "</th><th class='ex-c'>" . tt_t("UB_MEMBERS", "Members") . "</th><th>" . tt_t("UB_REASON_SHORT", "Reason") . "</th><th>" . tt_t("UB_BY", "By") . "</th></tr></thead><tbody>";
	while ($l = mysqli_fetch_assoc($res)) {
		$amt = (float)$l['amount'];
		echo "<tr><td>" . tt_ex_date($l['added']) . "</td><td>" . tt_h($l['target']) . "</td><td class='ex-r'><b class='" . ($amt >= 0 ? "ex-good" : "ex-bad") . "'>" . ($amt >= 0 ? "+" : "-") . mksize(abs($amt)) . "</b></td><td class='ex-c'>" . (int)$l['affected'] . "</td><td>" . tt_h($l['reason']) . "</td><td>" . tt_ex_user($l['added_by'], $l['username']) . "</td></tr>";
	}
	echo "</tbody></table></div>";
	if ($count > 30) echo $pb;
}
echo "</div></div>";
end_frame();
stdfoot();
?>
