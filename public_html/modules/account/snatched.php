<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - My snatches   #
#================================#
#
#  modules/account/snatched.php - snatch list of a member (25.11.2026)
#   - every member sees his own list (no IP addresses are shown)
#   - staff from class SNATCH_VIEW_OTHERS_CLASS (config.php, default 6)
#     can open the list of another member with ?id=<user id>
#   - seed time with a progress bar (goal SNATCH_SEED_HOURS)
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

$uid = (int)$CURUSER['id'];
if (isset($_GET['id']) && (int)$_GET['id'] !== $uid) {
	tt_ex_need_class(tt_cfg('SNATCH_VIEW_OTHERS_CLASS', 6));
	$uid = (int)$_GET['id'];
}
$u = tt_ex_row("SELECT id, username FROM users WHERE id = $uid");
if (!$u)
	show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);

$status = (string)($_GET['status'] ?? '');
if (!in_array($status, array('', 'seeding', 'leeching', 'completed', 'hnr'), true)) $status = '';
$w = tt_snatch_user_sql($uid) . " AND " . tt_snatch_status_sql($status);

$own = ($uid === (int)$CURUSER['id']);
$title = $own ? tt_t("SN_MY_TITLE", "My snatch list") : sprintf(tt_t("SN_USER_TITLE", "Snatch list of %s"), $u['username']);
tt_ex_head($title);
begin_frame("<i class='fa-solid fa-angles-down'></i> " . tt_h($title));
echo "<div class='ex-wrap'>";
if ($own && function_exists('tt_account_menu'))
	tt_account_menu('snatched');

$need = (int)tt_cfg('SNATCH_SEED_HOURS', 72);
echo "<div class='ex-stats'>
	<div class='ex-stat'>" . tt_t("SN_TOTAL", "All entries") . "<b>" . number_format((int)tt_ex_val("SELECT COUNT(*) FROM snatched s WHERE " . tt_snatch_user_sql($uid))) . "</b></div>
	<div class='ex-stat'>" . tt_t("SN_SEEDING_NOW", "Seeding now") . "<b class='ex-good'>" . number_format((int)tt_ex_val("SELECT COUNT(*) FROM peers WHERE userid = $uid AND seeder = 'yes'")) . "</b></div>
	<div class='ex-stat'>H&amp;R<b class='ex-bad'>" . number_format((int)tt_ex_val("SELECT COUNT(*) FROM snatched s WHERE " . tt_snatch_user_sql($uid) . " AND " . tt_snatch_status_sql('hnr'))) . "</b></div>
	<div class='ex-stat'>" . tt_t("SN_SEED_GOAL", "Seed goal per torrent") . "<b>" . sprintf(tt_t("SN_HOURS", "%s hours"), $need) . "</b></div>
</div>";

$base = "snatched.php?" . ($own ? "" : "id=$uid&amp;");
$tabs = array('' => tt_t("SN_ALL", "all"), 'seeding' => tt_t("SN_SEEDING", "seeding"), 'leeching' => tt_t("SN_LEECHING", "leeching"), 'completed' => tt_t("SN_COMPLETED", "completed"), 'hnr' => 'H&amp;R');
echo "<div class='ex-tabs'>";
foreach ($tabs as $k => $v)
	echo "<a href='{$base}status=$k'" . ($status === $k ? " class='is-active'" : "") . ">$v</a>";
echo "</div>";

$count = (int)tt_ex_val("SELECT COUNT(*) FROM snatched s WHERE $w");
list($pt, $pb, $limit) = pager(50, $count, $base . "status=" . urlencode($status) . "&amp;");
echo "<div class='ex-card'>";
if ($count > 50) echo $pt;
echo tt_snatch_table($w, $limit, false, false);
if ($count > 50) echo $pb;
echo "</div></div>";
end_frame();
stdfoot();
?>
