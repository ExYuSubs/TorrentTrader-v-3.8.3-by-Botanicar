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
#   - new look: avatar, statistics list and menu (classes from themes/default/ui.css)
#   - default_avatar.png and images/lb-staffchat.png -> Font Awesome
#   - <font> tags and "font: 12px Verdana" removed (no font definitions in code)
#   - links to pages that do not exist on this site are shown only if the page exists
#   - PHP 8.5: missing columns (seedbonus, reputation, seedtime) no longer give warnings
#
#  Changes (27.11.2026, side block look - ui.css section 20):
#   - avatar in a coloured ring, name, class badge
#   - uploaded / downloaded as two tiles, the other values as rows with icons
#   - menu as buttons (icon, name, arrow); staff chat gets a red frame when
#     there is a message
#   - language and theme in rounded select fields with icons
#
#  Changes (27.11.2026, H&R / slots):
#   - seed bonus shown with one decimal at most
#   - new rows: download slots (used / allowed, backend/tt-slots.php) and
#     Hit & Runs (red with a link to the snatch list when there are any)
#

// Fallback for old block functions
if (!function_exists('begin_block')) {
	function begin_block($title = '') {
		begin_frame($title);
	}
}

if (!function_exists('end_block')) {
	function end_block() {
		end_frame();
	}
}

if ($CURUSER) {
	begin_block(htmlspecialchars($CURUSER["username"]));

	$uploaded   = (float) ($CURUSER["uploaded"] ?? 0);
	$downloaded = (float) ($CURUSER["downloaded"] ?? 0);

	if ($uploaded > 0 && $downloaded == 0)
		$ratio = "Inf.";
	elseif ($downloaded > 0)
		$ratio = number_format($uploaded / $downloaded, 2);
	else
		$ratio = "---";
	$ratio_color = get_ratio_color($ratio);

	//==| Language and theme lists
	$stylesheets = '';
	$ss_sa = array();
	$ss_r = SQL_Query_exec("SELECT id, name FROM stylesheets");
	while ($ss_a = mysqli_fetch_assoc($ss_r))
		$ss_sa[$ss_a["name"]] = $ss_a["id"];
	ksort($ss_sa);
	foreach ($ss_sa as $ss_name => $ss_id)
		$stylesheets .= "<option value='" . (int)$ss_id . "'" . ($ss_id == $CURUSER["stylesheet"] ? " selected='selected'" : "") . ">" . htmlspecialchars($ss_name) . "</option>\n";

	$languages = '';
	$lang_sa = array();
	$lang_r = SQL_Query_exec("SELECT id, name FROM languages");
	while ($lang_a = mysqli_fetch_assoc($lang_r))
		$lang_sa[$lang_a["name"]] = $lang_a["id"];
	ksort($lang_sa);
	foreach ($lang_sa as $lang_name => $lang_id)
		$languages .= "<option value='" . (int)$lang_id . "'" . ($lang_id == $CURUSER["language"] ? " selected='selected'" : "") . ">" . htmlspecialchars($lang_name) . "</option>\n";

	/** One row: icon in a small ring, label, value ($c = colour of the ring / value). */
	$sb_row = static function ($icon, $label, $value, $c = 'var(--link)', $vc = '') {
		return "<div class='sb-row'><span class='sb-ring is-xs' style='--c:$c'><i class='fa-solid $icon'></i></span><span class='sb-lbl'>$label</span><b" . ($vc !== '' ? " style='--c:$vc'" : "") . ">$value</b></div>";
	};

	echo "<div class='sb'>";

	//==| Avatar, name and class
	echo "<div class='sb-center'>";
	echo "<span class='sb-user-av'>" . tt_avatar($CURUSER["avatar"] ?? '', $CURUSER["username"], 'md') . "</span>";
	echo "<div class='sb-name'>" . class_user($CURUSER["username"]) . "</div>";
	echo "<span class='sb-badge'><i class='fa-solid " . (get_user_class() >= 7 ? "fa-crown" : "fa-shield-halved") . "'></i>" . T_($CURUSER["level"] ?? '') . "</span>";
	echo "</div>";

	//==| Statistics
	if (!empty($site_config["ratiofree_enable"])) {
		echo "<div class='sb-rows'>" . $sb_row('fa-clock', T_("TOTAL_SEED_TIME"), mkprettytime((int) ($CURUSER["seedtime"] ?? 0))) . "</div>";
	} else {
		echo "<div class='sb-tiles is-2'>"
			. "<div class='sb-tile' style='--c:var(--success)'><i class='fa-solid fa-arrow-up'></i><b>" . mksize($uploaded) . "</b><span>" . T_("UPLOADED") . "</span></div>"
			. "<div class='sb-tile' style='--c:var(--danger)'><i class='fa-solid fa-arrow-down'></i><b>" . mksize($downloaded) . "</b><span>" . T_("DOWNLOADED") . "</span></div>"
			. "</div>";
	}
	echo "<div class='sb-rows'>";
	if (empty($site_config["ratiofree_enable"]))
		echo $sb_row('fa-scale-balanced', T_("RATIO"), "<span style='color:" . htmlspecialchars((string)$ratio_color) . "'>$ratio</span>", 'var(--warning)');
	echo $sb_row('fa-user-lock', T_("ACCOUNT_PRIVACY_LVL"), T_($CURUSER["privacy"] ?? ''));
	if (isset($CURUSER["seedbonus"])) {
		$bv = (float) $CURUSER["seedbonus"];
		$bonus = number_format($bv, (floor($bv) == $bv) ? 0 : 1, '.', ' ');
		if (tt_page_exists("seedbonus"))
			$bonus = "<a href='seedbonus.php'>$bonus</a>";
		echo $sb_row('fa-coins', T_("SEEDBONUS"), $bonus, '#f1c40f');
	}
	// H&R and slots come from backend/extras.php (sections 6 and 7); load it if it is not loaded yet
	if ((!function_exists('tt_hnr_count') || !function_exists('tt_slots_info')) && is_file(__DIR__ . "/../backend/extras.php"))
		require_once __DIR__ . "/../backend/extras.php";

	// download slots (needs sql/tracker_slots_x2_install.sql; without it: "no limit")
	$sl_used = 0; $sl_max = 0;
	if (function_exists('tt_slots_info')) {
		$sl = tt_slots_info($CURUSER);
		$sl_used = (int)$sl['used']; $sl_max = (int)$sl['max'];
	}
	$slv = $sl_used . " / " . ($sl_max > 0 ? $sl_max : "<i class='fa-solid fa-infinity' title='" . htmlspecialchars(tt_t("SLOTS_UNLIMITED", "no limit"), ENT_QUOTES) . "'></i>");
	echo $sb_row('fa-layer-group', tt_t("SLOTS", "Download slots"), $slv, 'var(--info)', ($sl_max > 0 && $sl_used >= $sl_max) ? 'var(--danger)' : '');

	// Hit & Runs (counted directly when the helper is missing)
	if (function_exists('tt_hnr_count')) {
		$hn = (int)tt_hnr_count($CURUSER["id"]);
	} else {
		$hres = @SQL_Query_exec("SELECT COUNT(*) FROM snatched WHERE uid = " . (int)$CURUSER["id"] . " AND hnr = 'yes'");
		$hn = ($hres && ($hrow = mysqli_fetch_row($hres))) ? (int)$hrow[0] : 0;
	}
	$hv = ($hn > 0 && tt_page_exists("snatched")) ? "<a href='snatched.php?status=hnr' style='color:var(--danger)'>$hn</a>" : (string)$hn;
	echo $sb_row('fa-person-running', "Hit &amp; Run", $hv, $hn > 0 ? 'var(--danger)' : 'var(--success)');
	if (isset($CURUSER["reputation"]))
		echo $sb_row('fa-thumbs-up', T_("REPUTATION"), htmlspecialchars((string) $CURUSER["reputation"]), 'var(--success)');
	echo "</div>";

	//==| Menu (only pages that exist on this site): file, icon, label, show, colour
	$menu = array(
		array("account.php", "fa-address-card", T_("YOUR_PROFILE"), true, 'var(--link)'),
		array("account.php?action=mytorrents", "fa-magnet", T_("YOUR_TORRENTS"), ($CURUSER["can_upload"] ?? "yes") == "yes", '#e2445c'),
		array("bookmark.php", "fa-bookmark", T_("YOUR_BOOKMARKS"), true, '#f1c40f'),
		array("bitbucket.php", "fa-images", T_("YOUR_BITBUCKET"), true, 'var(--info)'),
		array("snatched.php", "fa-angles-down", T_("SNATCHED_TORRENT[1]"), true, 'var(--success)'),
		array("debts.php", "fa-angles-up", T_("SEEDING_TORRENT[1]"), true, 'var(--success)'),
		array("seedbonus.php", "fa-trophy", T_("YOUR_SEED_BONUS"), true, '#f1c40f'),
		array("friends.php", "fa-user-group", T_("YOUR_FRIENDS"), true, 'var(--info)'),
	);
	if (($CURUSER["control_panel"] ?? "no") == "yes") {
		// a message in the staff chat gives the button a red frame
		$staff_shout = false;
		if (tt_page_exists("staff-chat")) {
			$staff_messages = @mysqli_fetch_row(@SQL_Query_exec("SELECT text FROM ajshoutbox LIMIT 1"));
			$staff_shout = isset($staff_messages[0]);
		}
		$menu[] = array("staff-chat.php", "fa-comment-dots", T_("STAFF_CHAT"), true, 'var(--danger)', $staff_shout);
		$menu[] = array("watchedusers.php", "fa-eye", T_("YOUR_SHITLIST"), true, 'var(--warning)');
		$menu[] = array("admincp.php", "fa-user-shield", T_("STAFF_CP"), true, '#9b59b6');
	}

	$items = "";
	foreach ($menu as $item) {
		list($href, $icon, $label, $show, $color) = $item;
		if (!$show || !tt_page_exists($href))
			continue;
		$items .= "<a class='sb-btn" . (!empty($item[5]) ? " is-alert" : "") . "' href='$href' style='--c:$color'><span class='sb-ico'><i class='fa-solid $icon'></i></span><span class='sb-label'>$label</span><i class='fa-solid fa-chevron-right sb-go'></i></a>";
	}
	if ($items !== "")
		echo "<div class='sb-head'><i class='fa-solid fa-compass'></i>" . tt_t("SB_MENU", "Menu") . "</div><div class='sb-menu'>$items</div>";

	//==| Language and theme
	?>
	<div class="sb-head"><i class="fa-solid fa-sliders"></i><?php echo T_("THEME") . " / " . T_("LANGUAGE"); ?></div>
	<form method="post" action="take-theme.php" class="sb" style="gap:8px">
		<input type="hidden" name="Submit" value="ok" />
		<label><span class="sb-label-sm"><?php echo T_("LANGUAGE"); ?></span>
			<span class="sb-field is-select"><i class="fa-solid fa-language"></i><select name="language" onchange="this.form.submit();"><?php echo $languages; ?></select></span>
		</label>
		<label><span class="sb-label-sm"><?php echo T_("THEME"); ?></span>
			<span class="sb-field is-select"><i class="fa-solid fa-palette"></i><select name="stylesheet" onchange="this.form.submit();"><?php echo $stylesheets; ?></select></span>
		</label>
	</form>
	<?php

	echo "</div>";

	end_block();
}

?>
