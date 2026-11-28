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
#  Changes (27.11.2026, side block look - ui.css sections 20 + 21):
#   - every new member as a row: avatar, name in the class colour,
#     "joined ... ago" and the country flag is left out (fewer queries)
#   - user names escaped (XSS), ids cast to int
#   - link to the member list when that page exists
#

if (!$site_config["MEMBERSONLY"] || $CURUSER) {

	begin_block(T_("NEWEST_MEMBERS"));

	$expire = 600; // cache time in seconds
	if (($rows = $TTCache->Get("newestmember_block2", $expire)) === false) {
		$res = SQL_Query_exec("SELECT id, username, avatar, added FROM users WHERE enabled = 'yes' AND status = 'confirmed' AND privacy != 'strong' ORDER BY id DESC LIMIT 5");
		$rows = array();
		while ($res && ($row = mysqli_fetch_assoc($res)))
			$rows[] = $row;
		$TTCache->Set("newestmember_block2", $rows, $expire);
	}

	echo "<div class='sb'>";
	if (!$rows) {
		echo "<div class='sb-note'><i class='fa-solid fa-circle-info'></i>" . T_("NOTHING_FOUND") . "</div>";
	} else {
		echo "<div class='sb-list'>";
		foreach ($rows as $row) {
			$ago = !empty($row["added"]) ? get_elapsed_time(sql_timestamp_to_unix_timestamp($row["added"])) : "";
			echo "<a class='sb-li' href='account-details.php?id=" . (int)$row["id"] . "'>"
				. tt_avatar($row["avatar"] ?? '', $row["username"], 'xs')
				. "<span class='sb-li-main'><span class='sb-li-title'>" . class_user($row["username"]) . "</span>"
				. ($ago !== "" ? "<span class='sb-li-sub'><i class='fa-regular fa-clock'></i>" . sprintf(tt_t("SB_JOINED_AGO", "joined %s ago"), $ago) . "</span>" : "")
				. "</span><i class='fa-solid fa-chevron-right sb-go'></i></a>";
		}
		echo "</div>";
		if (tt_page_exists("memberlist"))
			echo "<a class='sb-btn is-primary' href='memberlist.php' style='--c:var(--link)'><span class='sb-ico'><i class='fa-solid fa-users'></i></span><span class='sb-label'>" . tt_t("SB_ALL_MEMBERS", "All members") . "</span><i class='fa-solid fa-chevron-right sb-go'></i></a>";
	}
	echo "</div>";

	end_block();
}
?>
