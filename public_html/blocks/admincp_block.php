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
#   - the long drop-down list is replaced by groups (Users, Torrents,
#     Content, Security, Site, Extras) that open as a tree, every tool
#     with its own icon
#   - "Open Admin CP" button and a filter field: typing shows only the
#     tools with that text (and opens their groups)
#   - "Extras" lists the new pages (donations, announcements, ...) only if
#     the page exists on this site
#   - all labels are translated (tt_t)
#   - 27.11.2026: Extras group - "Site settings" (site-settings.php)
#   - 28.11.2026: Extras group - "Text repair" (text-repair.php)
#   - 28.11.2026: Forum Management opens forum-manager.php (forum v2) when it is installed
#

if (($CURUSER["control_panel"] ?? "no") == "yes") {
	begin_block(tt_t("ACB_TITLE", "AdminCP"));

	// group => array(icon, colour, tools: array(link, icon, label))
	$acb_groups = array(
		tt_t("ACB_G_USERS", "Users") => array('fa-users', '#7fb2f0', array(
			array("admincp.php?action=usersearch", "fa-magnifying-glass", tt_t("ACB_USERSEARCH", "Advanced User Search")),
			array("admincp.php?action=groups&amp;do=view", "fa-user-group", tt_t("ACB_GROUPS", "Usergroups View")),
			array("admincp.php?action=warned", "fa-triangle-exclamation", tt_t("ACB_WARNED", "Warned Users")),
			array("admincp.php?action=cheats", "fa-user-secret", tt_t("ACB_CHEATS", "Detect Possible Cheats")),
			array("admincp.php?action=avatars", "fa-image", tt_t("ACB_AVATARS", "Avatar Log")),
			array("admincp.php?action=whoswhere", "fa-location-dot", tt_t("ACB_WHOSWHERE", "Who's Where")),
			array("admincp.php?action=masspm", "fa-envelopes-bulk", tt_t("ACB_MASSPM", "Mass PM")),
			array("admincp.php?action=messagespy", "fa-eye", tt_t("ACB_MESSAGESPY", "Message Spy")),
		)),
		tt_t("ACB_G_TORRENTS", "Torrents") => array('fa-magnet', '#e2445c', array(
			array("admincp.php?action=torrentmanage", "fa-list", tt_t("ACB_TORRENTS", "Torrents")),
			array("admincp.php?action=categories&amp;do=view", "fa-folder-tree", tt_t("ACB_CATEGORIES", "Torrent Categories")),
			array("admincp.php?action=torrentlangs&amp;do=view", "fa-language", tt_t("ACB_TORRENTLANGS", "Torrent Languages")),
			array("admincp.php?action=freetorrents", "fa-gift", tt_t("ACB_FREETORRENTS", "Freeleech Torrents")),
			array("admincp.php?action=bannedtorrents", "fa-ban", tt_t("ACB_BANNEDTORRENTS", "Banned Torrents")),
			array("admincp.php?action=peers", "fa-users-viewfinder", tt_t("ACB_PEERS", "Peers List")),
		)),
		tt_t("ACB_G_CONTENT", "Content") => array('fa-newspaper', '#7fd08f', array(
			array("admincp.php?action=news&amp;do=view", "fa-newspaper", tt_t("ACB_NEWS", "News")),
			array("admincp.php?action=polls&amp;do=view", "fa-square-poll-vertical", tt_t("ACB_POLLS", "Polls")),
			array("admincp.php?action=rules&amp;do=view", "fa-scale-balanced", tt_t("ACB_RULES", "Rules")),
			array("faq-manage.php", "fa-circle-question", tt_t("ACB_FAQ", "FAQ")),
			array((function_exists('tt_page_exists') && tt_page_exists('forum-manager')) ? "forum-manager.php" : "admincp.php?action=forum", "fa-comments", tt_t("ACB_FORUM", "Forum Management")),
			array("admincp.php?action=lastcomm", "fa-comment", tt_t("ACB_LASTCOMM", "Latest Comments")),
			array("admincp.php?action=reports&amp;do=view", "fa-flag", tt_t("ACB_REPORTS", "Reports System")),
			array("teams-create.php", "fa-people-group", tt_t("ACB_TEAMS", "Teams")),
		)),
		tt_t("ACB_G_SECURITY", "Security") => array('fa-shield-halved', '#f0b86a', array(
			array("admincp.php?action=ipbans", "fa-network-wired", tt_t("ACB_IPBANS", "Banned IP's")),
			array("admincp.php?action=emailbans", "fa-at", tt_t("ACB_EMAILBANS", "E-mail Bans")),
			array("admincp.php?action=censor", "fa-filter", tt_t("ACB_CENSOR", "Word Censor")),
			array("admincp.php?action=sitelog", "fa-clipboard-list", tt_t("ACB_SITELOG", "Site Log")),
		)),
		tt_t("ACB_G_SITE", "Site") => array('fa-gear', '#9b59b6', array(
			array("admincp.php?action=blocks&amp;do=view", "fa-table-cells-large", tt_t("ACB_BLOCKS", "Blocks")),
			array("admincp.php?action=style", "fa-palette", tt_t("ACB_STYLE", "Theme Management")),
			array("admincp.php?action=backups", "fa-database", tt_t("ACB_BACKUPS", "Backups")),
		)),
	);

	// new pages of this site - only the ones that exist
	$acb_extras = array(
		array("donations-admin.php", "fa-hand-holding-heart", tt_t("ACB_DONATIONS", "Donations")),
		array("announcements.php", "fa-bullhorn", tt_t("ACB_ANNOUNCEMENTS", "Announcements")),
		array("upload-bonus.php", "fa-cloud-arrow-up", tt_t("ACB_UPLOADBONUS", "Upload Bonus")),
		array("site-settings.php", "fa-sliders", tt_t("ACB_SETTINGS", "Site settings")),
		array("text-repair.php", "fa-wand-magic-sparkles", tt_t("ACP_TEXT_REPAIR", "Text repair")),
		array("setfreeleech.php", "fa-bolt", tt_t("ACB_FREELEECH", "Freeleech")),
		array("inactiveusers.php", "fa-user-clock", tt_t("ACB_INACTIVE", "Inactive Users")),
		array("snatchlist.php", "fa-list-check", tt_t("ACB_SNATCHLIST", "Snatch List")),
		array("imghost-owner.php", "fa-images", tt_t("ACB_IMGHOST", "Image Host")),
	);
	$acb_extras = array_values(array_filter($acb_extras, static function ($t) {
		return !function_exists('tt_page_exists') || tt_page_exists($t[0]);
	}));
	if ($acb_extras)
		$acb_groups[tt_t("ACB_G_EXTRAS", "Extras")] = array('fa-puzzle-piece', '#26a69a', $acb_extras);

	$acb_id = "acb" . mt_rand(1000, 9999);
	echo "<div class='sb' id='$acb_id'>";
	echo "<a class='sb-btn is-primary' href='admincp.php'><i class='fa-solid fa-gauge-high'></i> " . tt_t("ACB_OPEN", "Open Admin CP") . "</a>";
	echo "<span class='sb-field'><i class='fa-solid fa-magnifying-glass'></i><input type='search' placeholder='" . tt_h(tt_t("ACB_FIND", "Find a tool...")) . "' aria-label='" . tt_h(tt_t("ACB_FIND", "Find a tool...")) . "' /></span>";

	foreach ($acb_groups as $gname => $g) {
		list($gicon, $gcolor, $tools) = $g;
		echo "<details class='sb-group' style='--c:$gcolor'><summary><span class='sb-ring' style='--c:$gcolor;width:30px;height:30px'><i class='fa-solid $gicon' style='font-size:12px'></i></span>"
			. "<span class='sb-label'>" . tt_h($gname) . "</span><span class='sb-count'>" . count($tools) . "</span><i class='fa-solid fa-chevron-right sb-go'></i></summary><ul class='sb-tree'>";
		foreach ($tools as $t)
			echo "<li><a href='" . $t[0] . "'><i class='fa-solid " . $t[1] . "'></i>" . tt_h($t[2]) . "</a></li>";
		echo "</ul></details>";
	}
	echo "<div class='sb-note sb-hidden'><i class='fa-solid fa-circle-info'></i>" . tt_t("ACB_NOTHING", "No tool found.") . "</div>";
	echo "</div>";
	?>
<script>
(function () {
	// filter: show only the tools that contain the typed text
	var box = document.getElementById(<?php echo json_encode($acb_id); ?>);
	if (!box) return;
	var input = box.querySelector("input[type=search]"), note = box.querySelector(".sb-note");
	input.addEventListener("input", function () {
		var q = this.value.trim().toLowerCase(), any = false;
		box.querySelectorAll("details.sb-group").forEach(function (d) {
			var hits = 0;
			d.querySelectorAll("li").forEach(function (li) {
				var ok = q === "" || li.textContent.toLowerCase().indexOf(q) !== -1;
				li.classList.toggle("sb-hidden", !ok);
				if (ok) hits++;
			});
			d.classList.toggle("sb-hidden", hits === 0);
			d.open = q !== "" && hits > 0;
			if (hits) any = true;
		});
		note.classList.toggle("sb-hidden", any);
	});
})();
</script>
	<?php
	end_block();
}

?>
