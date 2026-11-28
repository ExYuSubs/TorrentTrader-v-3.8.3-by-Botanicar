<?php
#================================#
#       TorrentTrader 3.00       #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#
#
#  Changes (18.11.2026, Font Awesome round 2):
#   - display_errors was switched on (errors were shown to visitors) - removed
#   - delete link sent the TORRENT id as bookmarkid -> now sends the bookmark id
#     (takedelbookmark.php is part of this round and accepts both)
#   - flaticon icons (the font is not loaded) and sticky.gif / free.gif / rosub.gif
#     (did not exist) -> Font Awesome
#   - category: same Font Awesome icon as in the torrent list (get_category_icon)
#   - new look: table, empty state and account menu (ui.css, tt_account_menu)
#   - unused queries removed (poster lookup per row), <font> tags removed
#   - PHP 8.5: $x, sticky, rosub, genre and page were undefined - fixed
#

require_once("backend/functions.php");
dbconn(false);
loggedinonly();

stdhead(T_("YOUR_BOOKMARKS"));
begin_frame(T_("YOUR_BOOKMARKS"));

tt_account_menu("bookmarks");

$uid     = (int) $CURUSER["id"];
$perpage = 25;

$res = SQL_Query_exec("SELECT COUNT(*) FROM bookmarks WHERE userid = $uid");
$row = mysqli_fetch_array($res);
$count = (int) $row[0];
list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "bookmark.php?");

$query = SQL_Query_exec("SELECT bookmarks.id AS bookmarkid,
	torrents.size,
	torrents.freeleech,
	torrents.external,
	torrents.id,
	torrents.category,
	torrents.name,
	torrents.added,
	torrents.seeders,
	torrents.leechers,
	torrents.times_completed,
	categories.name AS cat_name,
	categories.parent_cat AS cat_parent
	FROM bookmarks
	LEFT JOIN torrents ON bookmarks.torrentid = torrents.id
	LEFT JOIN categories ON torrents.category = categories.id
	WHERE bookmarks.userid = $uid
	ORDER BY bookmarks.id DESC $limit");

echo "<div class='tt-row tt-mb'><i class='fa-solid fa-bookmark tt-gold'></i> " . T_("YOU_HAVE_BOOKMARKED")
	. " <span class='tt-badge tt-badge-info tt-badge-count'>$count</span> " . ($count != 1 ? T_("TORRENT[1]") : T_("TORRENT")) . "</div>";

if (mysqli_num_rows($query) == 0) {
	echo tt_empty_state(tt_t("BOOKMARKS_EMPTY", "Your bookmarks list is empty!"), "fa-regular fa-bookmark");
} else {
	if ($count > $perpage)
		print($pagertop);
	?>
	<div class="tt-table-wrap">
	<table class="tt-table">
		<thead><tr>
			<th class="is-center"><i class="fa-solid fa-folder"></i><?php echo T_("TYPE"); ?></th>
			<th><i class="fa-solid fa-magnet"></i><?php echo T_("TORRENT_NAME"); ?></th>
			<th class="is-num"><i class="fa-solid fa-database"></i><?php echo T_("SIZE"); ?></th>
			<th><i class="fa-regular fa-calendar"></i><?php echo T_("ADDED"); ?></th>
			<th class="is-center"><i class="fa-solid fa-arrow-up"></i><?php echo T_("SEEDERS"); ?></th>
			<th class="is-center"><i class="fa-solid fa-arrow-down"></i><?php echo T_("LEECHERS"); ?></th>
			<th class="is-center"><i class="fa-solid fa-check"></i><?php echo T_("COMPLETED"); ?></th>
			<?php if ($site_config["ALLOWEXTERNAL"]) { ?>
			<th class="is-center"><?php echo T_("T_L_OR_E"); ?></th>
			<?php } ?>
			<th class="is-fit"><?php echo T_("DELETE"); ?></th>
		</tr></thead>
		<tbody>
	<?php
	while ($row = mysqli_fetch_assoc($query)) {
		$bid = (int) $row["bookmarkid"];

		// the torrent was deleted, only the bookmark is left
		if (empty($row["id"])) {
			echo "<tr><td colspan='" . ($site_config["ALLOWEXTERNAL"] ? 8 : 7) . "' class='tt-muted'><i class='fa-solid fa-ghost'></i> " . tt_t("BOOKMARK_TORRENT_DELETED", "This torrent no longer exists.") . "</td>";
			echo "<td class='is-fit'><a class='tt-icon-btn is-danger' href='takedelbookmark.php?bookmarkid=$bid' title='" . T_("DELETE") . "'><i class='fa-solid fa-trash'></i></a></td></tr>\n";
			continue;
		}

		$name = htmlspecialchars(CutName($row["name"], 75));
		if ($row["freeleech"] == 1)
			$name .= " <i class='fa-solid fa-gift tt-mark-free' title='" . T_("FREE_LEECH") . "'></i>";

		// category icon (same as in the torrent list)
		$cat = "---";
		if (!empty($row["cat_name"])) {
			$cat_icon = get_category_icon($row["category"]);
			$cat_fa   = get_category_fa($row["category"]);
			$icon_class = ($cat_fa['icon'] != '') ? $cat_fa['icon'] : $cat_icon["icon"];
			$icon_color = preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', (string) $cat_fa['color']) ? $cat_fa['color'] : 'silver';
			$cat = "<a href='torrents.php?cat=" . (int) $row["category"] . "' title='" . htmlspecialchars($row["cat_parent"] . ": " . $row["cat_name"]) . "'>"
				. "<i class='fas " . htmlspecialchars($icon_class) . "' style='color:$icon_color'></i> " . htmlspecialchars($row["cat_name"]) . "</a>";
		}

		echo "<tr>";
		echo "<td class='is-center tt-nowrap'>$cat</td>";
		echo "<td><a href='torrents-details.php?id=" . (int) $row["id"] . "&amp;hit=1'>$name</a></td>";
		echo "<td class='is-num'>" . mksize($row["size"]) . "</td>";
		echo "<td class='tt-nowrap'>" . date("d. m. Y [H:i]", utc_to_tz_time($row['added'])) . "</td>";
		echo "<td class='is-center tt-success'>" . number_format($row["seeders"]) . "</td>";
		echo "<td class='is-center tt-danger'>" . number_format($row["leechers"]) . "</td>";
		echo "<td class='is-center'>" . number_format($row["times_completed"]) . "</td>";
		if ($site_config["ALLOWEXTERNAL"]) {
			echo ($row["external"] == 'yes')
				? "<td class='is-center'><i class='fa-solid fa-house-signal tt-danger' title='External'></i></td>"
				: "<td class='is-center'><i class='fa-solid fa-house-chimney-window tt-success' title='Local'></i></td>";
		}
		echo "<td class='is-fit'><a class='tt-icon-btn is-danger' href='takedelbookmark.php?bookmarkid=$bid' title='" . T_("DELETE") . "'><i class='fa-solid fa-trash'></i></a></td>";
		echo "</tr>\n";
	}
	echo "</tbody></table></div>";
	if ($count > $perpage)
		print($pagerbottom);
}

end_frame();
stdfoot();
?>
