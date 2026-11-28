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
#  Changes (27.11.2026, side block look - ui.css section 20):
#   - two tiles (torrents, members), sections Torrents / Members / Online
#     with rows (icon in a ring, label, value), seeders green, leechers red
#   - staff (edit_users = yes) sees everything, members only the torrent
#     part - the same as before
#   - "total online" is counted from numbers, not from formatted text
#     (1,234 + 5 gave a wrong result); empty sums show 0 B
#   - the queries run only when the block is really shown
#

if (isset($CURUSER["edit_users"])) {
	$is_staff = ($CURUSER["edit_users"] == "yes");

	$date_time = get_date_time(gmtime() - (3600 * 24)); // last 24 hours
	$ntor      = (int)get_row_count("torrents");
	$todaytor  = (int)get_row_count("torrents", "WHERE torrents.added >= '$date_time'");

	/** One row: icon in a small ring, label, value. */
	$sb_row = static function ($icon, $label, $value, $c = 'var(--link)', $vc = '') {
		return "<div class='sb-row'><span class='sb-ring is-xs' style='--c:$c'><i class='fa-solid $icon'></i></span><span class='sb-lbl'>$label</span><b" . ($vc !== '' ? " style='--c:$vc'" : "") . ">$value</b></div>";
	};

	begin_block(T_("STATS"));
	echo "<div class='sb'>";

	if ($is_staff) {
		$registered = (int)get_row_count("users");
		$ncomments  = (int)get_row_count("comments");
		$nmessages  = (int)get_row_count("messages");
		$totaltoday = (int)get_row_count("users", "WHERE users.last_access >= '$date_time'");
		$regtoday   = (int)get_row_count("users", "WHERE users.added >= '$date_time'");
		$guests     = (int)getguests();
		$seeders    = (int)get_row_count("peers", "WHERE seeder = 'yes'");
		$leechers   = (int)get_row_count("peers", "WHERE seeder = 'no'");
		$members    = (int)get_row_count("users", "WHERE UNIX_TIMESTAMP('" . get_date_time() . "') - UNIX_TIMESTAMP(users.last_access) < 900");
		$totalonline = $members + $guests;
		$sums = mysqli_fetch_assoc(SQL_Query_exec("SELECT SUM(downloaded) AS dl, SUM(uploaded) AS ul FROM users")) ?: array();
		$totaldownloaded = (float)($sums["dl"] ?? 0);
		$totaluploaded   = (float)($sums["ul"] ?? 0);

		echo "<div class='sb-tiles is-2'>"
			. "<div class='sb-tile' style='--c:var(--link)'><i class='fa-solid fa-magnet'></i><b>" . number_format($ntor) . "</b><span>" . T_("TORRENTS") . "</span></div>"
			. "<div class='sb-tile' style='--c:var(--success)'><i class='fa-solid fa-users'></i><b>" . number_format($registered) . "</b><span>" . T_("MEMBERS") . "</span></div>"
			. "</div>";

		echo "<div class='sb-head' style='--c:#e2445c'><i class='fa-solid fa-magnet'></i>" . T_("TORRENTS") . "</div><div class='sb-rows'>"
			. $sb_row('fa-calendar-plus', T_("NEW_TODAY"), number_format($todaytor))
			. $sb_row('fa-arrow-up', T_("SEEDERS"), number_format($seeders), 'var(--success)', 'var(--success)')
			. $sb_row('fa-arrow-down', T_("LEECHERS"), number_format($leechers), 'var(--danger)', 'var(--danger)')
			. $sb_row('fa-circle-nodes', T_("PEERS"), number_format($seeders + $leechers))
			. $sb_row('fa-download', T_("DOWNLOADED"), mksize($totaldownloaded), 'var(--danger)')
			. $sb_row('fa-upload', T_("UPLOADED"), mksize($totaluploaded), 'var(--success)')
			. "</div>";

		echo "<div class='sb-head' style='--c:var(--success)'><i class='fa-solid fa-users'></i>" . T_("MEMBERS") . "</div><div class='sb-rows'>"
			. $sb_row('fa-user-plus', T_("NEW_TODAY"), number_format($regtoday))
			. $sb_row('fa-eye', T_("VISITORS_TODAY"), number_format($totaltoday))
			. "</div>";

		echo "<div class='sb-head' style='--c:var(--info)'><i class='fa-solid fa-signal'></i>" . T_("ONLINE") . "</div><div class='sb-rows'>"
			. $sb_row('fa-circle', T_("TOTAL_ONLINE"), number_format($totalonline), 'var(--success)', 'var(--success)')
			. $sb_row('fa-user', T_("MEMBERS"), number_format($members))
			. $sb_row('fa-user-secret', T_("GUESTS_ONLINE"), number_format($guests))
			. $sb_row('fa-comment', T_("COMMENTS_POSTED"), number_format($ncomments))
			. $sb_row('fa-envelope', T_("MESSAGES_SENT"), number_format($nmessages))
			. "</div>";
	} else {
		echo "<div class='sb-tiles is-2'>"
			. "<div class='sb-tile' style='--c:var(--link)'><i class='fa-solid fa-magnet'></i><b>" . number_format($ntor) . "</b><span>" . T_("TRACKING") . "</span></div>"
			. "<div class='sb-tile' style='--c:var(--success)'><i class='fa-solid fa-calendar-plus'></i><b>" . number_format($todaytor) . "</b><span>" . T_("NEW_TODAY") . "</span></div>"
			. "</div>";
	}

	echo "</div>";
	end_block();
}
?>
