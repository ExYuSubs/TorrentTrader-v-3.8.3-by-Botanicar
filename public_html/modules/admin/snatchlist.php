<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - Snatch list   #
#================================#
#
#  modules/admin/snatchlist.php - all snatches for the staff (25.11.2026)
#   - filter by member, torrent (name or ID) and status
#     (seeding, leeching, completed, H&R)
#   - seed time with a progress bar (goal SNATCH_SEED_HOURS)
#   - remove the H&R mark of selected entries: class SNATCH_HNR_CLEAR_CLASS
#   - access: class SNATCHLIST_CLASS (config.php, default 7)
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

tt_ex_need_class(tt_cfg('SNATCHLIST_CLASS', 7));
$can_clear = (get_user_class() >= (int)tt_cfg('SNATCH_HNR_CLEAR_CLASS', 8)) && tt_snatch_cols()['hnr'] !== '';

$user   = trim((string)($_REQUEST['user'] ?? ''));
$tor    = trim((string)($_REQUEST['torrent'] ?? ''));
$status = (string)($_REQUEST['status'] ?? '');
if (!in_array($status, array('', 'seeding', 'leeching', 'completed', 'hnr'), true)) $status = '';
$qs = "user=" . urlencode($user) . "&torrent=" . urlencode($tor) . "&status=" . urlencode($status);

if (($_POST['do'] ?? '') === 'clear_hnr') {
	tt_ex_need_post();
	if (!$can_clear)
		show_error_msg(T_("ERROR"), T_("SORRY_NO_RIGHTS_TO_ACCESS"), 1);
	$keys = tt_snatch_keys_sql($_POST['ids'] ?? array());
	if ($keys === '' || tt_snatch_cols()['hnr'] === '')
		show_error_msg(T_("ERROR"), T_("NOTHING_SELECTED"), 1);
	SQL_Query_exec("UPDATE snatched SET `" . tt_snatch_cols()['hnr'] . "` = 'no' WHERE $keys");
	$n = mysqli_affected_rows($GLOBALS["DBconnector"]);
	write_log(tt_h($CURUSER['username']) . " has deleted a recording of H&R ($n)");
	tt_redirect("snatchlist.php?$qs", sprintf(tt_t("SN_HNR_CLEARED", "H&R removed from %s entries."), $n), "success");
}

$where = array("1=1");
if ($user !== '') {
	$uid = (int)tt_ex_val("SELECT id FROM users WHERE username = " . tt_sqlq($user) . " LIMIT 1");
	$where[] = tt_snatch_user_sql($uid);
}
if ($tor !== '')
	$where[] = ctype_digit($tor) ? tt_snatch_torrent_sql((int)$tor) : (tt_snatch_cols()['tid'] !== '' ? tt_snatch_c('tid') . " IN (SELECT id FROM torrents WHERE name LIKE " . tt_sqlq("%$tor%") . ")" : "1=0");
$where[] = tt_snatch_status_sql($status);
$w = implode(" AND ", $where);

tt_ex_head(tt_t("SN_ADMIN_TITLE", "Snatch list"));
begin_frame("<i class='fa-solid fa-clipboard-list'></i> " . tt_t("SN_ADMIN_TITLE", "Snatch list"));
echo "<div class='ex-wrap'>";

echo "<div class='ex-stats'>
	<div class='ex-stat'>" . tt_t("SN_TOTAL", "All entries") . "<b>" . number_format((int)tt_ex_val("SELECT COUNT(*) FROM snatched")) . "</b></div>
	<div class='ex-stat'>" . tt_t("SN_SEEDING_NOW", "Seeding now") . "<b class='ex-good'>" . number_format((int)tt_ex_val("SELECT COUNT(*) FROM peers WHERE seeder = 'yes'")) . "</b></div>
	<div class='ex-stat'>H&amp;R<b class='ex-bad'>" . number_format((int)tt_ex_val("SELECT COUNT(*) FROM snatched s WHERE " . tt_snatch_status_sql('hnr'))) . "</b></div>
</div>";

$opts = array('' => T_("ANY"), 'seeding' => tt_t("SN_SEEDING", "seeding"), 'leeching' => tt_t("SN_LEECHING", "leeching"), 'completed' => tt_t("SN_COMPLETED", "completed"), 'hnr' => 'H&R');
echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-filter'></i> " . tt_t("INACT_FILTER", "Filter") . "</span>
	<form method='get' action='snatchlist.php' style='display:flex;gap:6px;flex-wrap:wrap'>
		<input type='text' name='user' class='ex-input' style='width:160px' value='" . tt_h($user) . "' placeholder='" . tt_h(T_("USERNAME")) . "' />
		<input type='text' name='torrent' class='ex-input' style='width:200px' value='" . tt_h($tor) . "' placeholder='" . tt_h(tt_t("FL_SEARCH", "Name or ID")) . "' />
		<select name='status' class='ex-input' style='width:auto'>";
foreach ($opts as $k => $v)
	echo "<option value='$k'" . ($status === $k ? " selected='selected'" : "") . ">" . tt_h($v) . "</option>";
echo "</select><button class='ex-btn'><i class='fa-solid fa-magnifying-glass'></i></button></form></div>";

$count = (int)tt_ex_val("SELECT COUNT(*) FROM snatched s WHERE $w");
list($pt, $pb, $limit) = pager(50, $count, "snatchlist.php?" . htmlspecialchars($qs) . "&amp;");
if ($count > 50) echo $pt;
if ($can_clear) echo "<form method='post' action='snatchlist.php'><input type='hidden' name='do' value='clear_hnr' /><input type='hidden' name='user' value='" . tt_h($user) . "' /><input type='hidden' name='torrent' value='" . tt_h($tor) . "' /><input type='hidden' name='status' value='" . tt_h($status) . "' />";
echo tt_snatch_table($w, $limit, true, $can_clear);
if ($can_clear && $count) echo "<div class='ex-card-body ex-actions' style='justify-content:flex-start'><button class='ex-btn ex-btn-primary'" . tt_ex_confirm(tt_t("SN_CONFIRM_CLEAR", "Remove the H&R mark from the selected entries?")) . "><i class='fa-solid fa-eraser'></i> " . tt_t("SN_CLEAR_HNR", "Remove H&R") . "</button></div>";
if ($can_clear) echo "</form>";
if ($count > 50) echo $pb;
echo "</div></div>";
end_frame();
stdfoot();
?>
