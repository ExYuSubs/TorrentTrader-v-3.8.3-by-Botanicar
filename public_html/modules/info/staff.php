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
#  Changes (18.11.2026, Font Awesome round 2):
#   - online / offline: images/button_online.png / button_offline.png -> coloured dot
#   - send PM: images/button_pm.gif (did not exist) -> Font Awesome envelope button
#   - new look: one card per staff member in a grid (ui.css) instead of a
#     14-column table; <font color> -> badge, <hr> -> title line
#   - "HIDDEN FROM PUBLIC" through T_() with a key without a space (HIDDEN_FROM_PUBLIC)
#   - usernames escaped, user ids cast to (int)
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

$dt = get_date_time(gmtime() - 180);   // online = active in the last 3 minutes

//==| Staff members grouped by class
$members = array();
$res = SQL_Query_exec("SELECT `users`.`id`, `users`.`username`, `users`.`class`, `users`.`last_access`, `users`.`avatar` FROM `users` INNER JOIN `groups` ON `users`.`class` = `groups`.`group_id` WHERE `users`.`enabled` = 'yes' AND `users`.`status` = 'confirmed' AND `groups`.`staff_page` = 'yes' ORDER BY `username`");
while ($row = mysqli_fetch_assoc($res))
	$members[$row["class"]][] = $row;

$where = ($CURUSER["edit_users"] == "no") ? "AND `staff_public` = 'yes'" : "";
$res = SQL_Query_exec("SELECT `group_id`, `level`, `staff_public` FROM `groups` WHERE `staff_page` = 'yes' $where ORDER BY `staff_sort`");

if (mysqli_num_rows($res) == 0)
	show_error_msg(T_("ERROR"), T_("NO_STAFF_HERE"), 1);

stdhead(T_("STAFF"));
begin_frame(T_("STAFF"));

while ($group = mysqli_fetch_assoc($res)) {
	if (empty($members[$group["group_id"]]))
		continue;

	echo "<section class='tt-staff-group'>";
	echo "<h3 class='tt-staff-title'><i class='fa-solid fa-user-shield'></i>" . T_($group["level"])
		. " <span class='tt-badge tt-badge-count'>" . count($members[$group["group_id"]]) . "</span>";
	if ($group["staff_public"] == "no")
		echo " <span class='tt-badge tt-badge-danger'><i class='fa-solid fa-eye-slash'></i>" . tt_t("HIDDEN_FROM_PUBLIC", "Hidden from public") . "</span>";
	echo "</h3>";

	echo "<div class='tt-staff-list'>";
	foreach ($members[$group["group_id"]] as $m) {
		$uid    = (int) $m["id"];
		$online = $m["last_access"] > $dt;
		$state  = $online ? tt_t("ONLINE", "Online") : tt_t("OFFLINE", "Offline");
		echo "<div class='tt-staff-card'>";
		echo tt_avatar($m["avatar"] ?? '', $m["username"], 'xs');
		echo "<span class='tt-dot " . ($online ? "is-on" : "is-off") . "' title='$state'></span>";
		echo "<a class='tt-staff-name' href='account-details.php?id=$uid'>" . htmlspecialchars($m["username"]) . "</a>";
		echo "<a class='tt-icon-btn' href='mailbox.php?compose&amp;id=$uid' title='" . T_("SEND_PM") . "'><i class='fa-solid fa-envelope'></i></a>";
		echo "</div>";
	}
	echo "</div>";
	echo "</section>";
}

end_frame();
stdfoot();
?>
