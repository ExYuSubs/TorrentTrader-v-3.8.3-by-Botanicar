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
#   - "Online now": members active in the last ONLINE_NOW_MINUTES minutes
#     (config.php, default 15); before it showed the last 24 hours, the
#     same as the "online today" block
#   - record of members online at the same time (with the date), kept in
#     the cache folder (online_record.json)
#   - avatars + names, user names escaped (XSS), cached for 60 seconds
#

if ($CURUSER) {
	begin_block(T_("ONLINE_USERS"));

	$minutes = max(1, (int)($site_config['ONLINE_NOW_MINUTES'] ?? 15));
	$expires = 60;
	if (($rows = $TTCache->Get("usersonline_now_block", $expires)) === false) {
		$res = SQL_Query_exec("SELECT id, username, avatar FROM users WHERE enabled = 'yes' AND status = 'confirmed' AND username != 'System' AND last_access >= DATE_SUB('" . get_date_time() . "', INTERVAL $minutes MINUTE) ORDER BY last_access DESC LIMIT 60");
		$rows = array();
		while ($res && ($row = mysqli_fetch_assoc($res)))
			$rows[] = $row;
		$TTCache->Set("usersonline_now_block", $rows, $expires);
	}
	$now = count($rows);

	// record (most members online at the same time)
	$recFile = rtrim((string)($site_config['cache_dir'] ?? (getcwd() . '/cache')), '/') . '/online_record.json';
	$rec = @json_decode((string)@file_get_contents($recFile), true);
	if (!is_array($rec) || !isset($rec['n']))
		$rec = array('n' => 0, 't' => 0);
	if ($now > (int)$rec['n']) {
		$rec = array('n' => $now, 't' => time());
		$tmp = $recFile . '.' . getmypid();
		if (@file_put_contents($tmp, json_encode($rec)) !== false)
			@rename($tmp, $recFile);
	}

	echo "<div class='sb'>";
	echo "<div class='sb-count-big'><span class='sb-live'></span><b>" . number_format($now) . "</b><span>" . sprintf(tt_t("SB_ONLINE_NOW", "online now (last %s min)"), $minutes) . "</span></div>";

	if (!$rows) {
		echo "<div class='sb-note'><i class='fa-solid fa-moon'></i>" . T_("NO_USERS_ONLINE") . "</div>";
	} else {
		echo "<div class='sb-people'>";
		foreach ($rows as $row)
			echo "<a href='account-details.php?id=" . (int)$row['id'] . "' title='" . htmlspecialchars($row['username'], ENT_QUOTES) . "'>" . tt_avatar($row['avatar'] ?? '', $row['username'], 'xs') . "<span>" . htmlspecialchars($row['username']) . "</span></a>";
		echo "</div>";
	}
	if ((int)$rec['n'] > 0)
		echo "<div class='sb-note'><i class='fa-solid fa-trophy' style='color:#f1c40f'></i>" . sprintf(tt_t("SB_ONLINE_RECORD", "Record: %s members on %s"), number_format((int)$rec['n']), gmdate("d.m.Y", utc_to_tz_time(gmdate("Y-m-d H:i:s", (int)$rec["t"])))) . "</div>";
	echo "</div>";

	end_block();
}
?>
