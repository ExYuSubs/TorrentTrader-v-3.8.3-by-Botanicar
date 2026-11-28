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
#   - every torrent as a row: pulsing seed icon, name on one line,
#     pills for leechers and size
#   - only local torrents (external torrents can not be seeded through
#     this tracker); SEEDWANTED_EXTERNAL = true in config.php shows them too
#   - note that seeding a torrent with few seeders gives more bonus points
#   - names escaped (XSS), ids cast to int
#

if (!$site_config["MEMBERSONLY"] || $CURUSER) {
	begin_block(T_("SEEDERS_WANTED"));

	$external = !empty($site_config["SEEDWANTED_EXTERNAL"]) ? "1" : "external = 'no'";

	$expires = 600; // cache time in seconds
	if (($rows = $TTCache->Get("seedwanted_block2", $expires)) === false) {
		$res = SQL_Query_exec("SELECT id, name, seeders, leechers, size FROM torrents WHERE seeders = 0 AND leechers > 0 AND banned = 'no' AND $external ORDER BY leechers DESC LIMIT 5");
		$rows = array();
		while ($res && ($row = mysqli_fetch_assoc($res)))
			$rows[] = $row;
		$TTCache->Set("seedwanted_block2", $rows, $expires);
	}

	echo "<div class='sb'>";
	if (!$rows) {
		echo "<div class='sb-note is-good'><i class='fa-solid fa-circle-check'></i>" . tt_t("SB_SEEDWANTED_NONE", "Every torrent has a seeder - great!") . "</div>";
	} else {
		echo "<div class='sb-list'>";
		foreach ($rows as $row) {
			$name = (string)$row["name"];
			echo "<a class='sb-li' href='torrents-details.php?id=" . (int)$row["id"] . "' title='" . htmlspecialchars($name, ENT_QUOTES) . "'>"
				. "<span class='sb-ring is-sm is-pulse' style='--c:var(--danger)'><i class='fa-solid fa-seedling'></i></span>"
				. "<span class='sb-li-main'><span class='sb-li-title is-one'>" . htmlspecialchars($name) . "</span>"
				. "<span class='sb-pills'><span class='sb-pill' style='--c:var(--danger)'><i class='fa-solid fa-arrow-down'></i>" . number_format((int)$row["leechers"]) . "</span>"
				. "<span class='sb-pill' style='--c:var(--text-muted)'><i class='fa-solid fa-hard-drive'></i>" . mksize((float)$row["size"]) . "</span></span>"
				. "</span></a>";
		}
		echo "</div>";
		if ((float)tt_cfg('BONUS_PER_HOUR', 1) > 0 && (int)tt_cfg('BONUS_RARE_SEEDERS', 2) > 0)
			echo "<div class='sb-note'><i class='fa-solid fa-gem'></i>" . sprintf(tt_t("SB_SEEDWANTED_BONUS", "Seed one of these: %sx seed bonus points while it has few seeders."), (float)tt_cfg('BONUS_RARE_FACTOR', 2)) . "</div>";
	}
	echo "</div>";
	end_block();
}
?>
