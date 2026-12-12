<?php
#================================#
#       TorrentTrader 3.00       #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#


if ($site_config['NEWSON']) { // news turned on?
	begin_block(T_("LATEST_NEWS"));

	$ccount = (function_exists('tt_ex_col') && tt_ex_col('comments', 'news')) ? "(SELECT COUNT(*) FROM comments c WHERE c.news = n.id)" : "0";
	$res = SQL_Query_exec("SELECT n.id, n.title, n.added, $ccount AS comments FROM news n ORDER BY n.added DESC LIMIT 10");
	$items = array();
	while ($res && ($a = mysqli_fetch_assoc($res)))
		$items[] = $a;

	echo "<div class='sb'>";
	if (!$items) {
		echo "<div class='sb-note'><i class='fa-regular fa-newspaper'></i>" . T_("NO_NEWS") . "</div>";
	} else {
		$html = "";
		foreach ($items as $a) {
			$ts = utc_to_tz_time($a["added"]);
			$html .= "<a class='sb-news' href='comments.php?type=news&amp;id=" . (int)$a['id'] . "'>"
				. "<span class='sb-date'><b>" . gmdate("d", $ts) . "</b>" . gmdate("M", $ts) . "</span>"
				. "<span class='sb-li-main'><span class='sb-li-title'>" . htmlspecialchars((string)$a['title']) . "</span>"
				. "<span class='sb-li-sub'><i class='fa-regular fa-comment'></i>" . (int)$a['comments'] . " &middot; " . gmdate("Y", $ts) . "</span></span></a>";
		}
		$scroll = count($items) > 3;
		echo "<div class='sb-ticker" . ($scroll ? " is-scroll" : "") . "'" . ($scroll ? " style='--n:" . count($items) . "'" : "") . "><div class='sb-ticker-in'>"
			. $html . ($scroll ? "<div aria-hidden='true'>$html</div>" : "")   // second copy for an endless loop
			. "</div></div>";
	}
	echo "</div>";

	end_block();
} // end NEWSON check
?>
