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
#   - new look: profile header with avatar, statistic tiles and cards (ui.css)
#   - images/default_avatar.png -> avatar with a Font Awesome user icon
#   - SECURITY: the staff form showed the password HASH in the password field
#     (value="$user[password]") - the field is now empty; type a new password
#     and tick "Change password" to change it (the form will not send an empty
#     password when the box is ticked)
#   - stdhead() was called twice (two page headers) - fixed
#   - team name went through sqlesc() and was shown with quotes -> htmlspecialchars()
#   - ratio shown with 2 decimals; average daily up/down no longer divides by zero
#   - staff form fields escaped (title, e-mail, IP); "Forum Posts" through tt_t()
#   - PHP 8.5: $country undefined when the country is not set - fixed
#
#  Changes (27.11.2026, seed bonus / Hit & Run / download slots):
#   - statistics: seed bonus points, Hit & Runs and download slots
#     (shown to the member himself and to staff)
#   - staff form: download slots of the member - by the rules (class +
#     earned slots), no limit, or a fixed number (SLOTS_EDIT_CLASS, default 5)
#     saved by admin-modtasks.php
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

$seeding  = '';
$leeching = '';

$id = (int) ($_GET["id"] ?? 0);

if (!is_valid_id($id))
	show_error_msg(T_("NO_SHOW_DETAILS"), "Bad ID.", 1);

$r = SQL_Query_exec("SELECT * FROM users WHERE id=$id");
$user = mysqli_fetch_array($r) or show_error_msg(T_("NO_SHOW_DETAILS"), T_("NO_USER_WITH_ID") . " $id.", 1);

if ($CURUSER["view_users"] == "no" && $CURUSER["id"] != $id)
	show_error_msg(T_("ERROR"), T_("NO_USER_VIEW"), 1);

if (($user["enabled"] == "no" || ($user["status"] == "pending")) && $CURUSER["edit_users"] == "no")
	show_error_msg(T_("ERROR"), T_("NO_ACCESS_ACCOUNT_DISABLED"), 1);

//==| Collect the values first

$country = '';
$res = SQL_Query_exec("SELECT name FROM countries WHERE id=" . (int) $user["country"] . " LIMIT 1");
if ($arr = mysqli_fetch_assoc($res))
	$country = htmlspecialchars($arr["name"]);
if ($country === '')
	$country = "<span class='tt-muted'>Unknown</span>";

if ($user["downloaded"] > 0)
	$ratio = number_format($user["uploaded"] / $user["downloaded"], 2);
elseif ($user["uploaded"] > 0)
	$ratio = "Inf.";
else
	$ratio = "---";

$numtorrents   = get_row_count("torrents", "WHERE owner = $id");
$numcomments   = get_row_count("comments", "WHERE user = $id");
$numforumposts = get_row_count("forum_posts", "WHERE userid = $id");

// days since the account was created (at least 1, so there is no division by zero)
$days = max(1, DateDiff($user["added"], time()) / 86400);

/** Table of the torrents a user is seeding / leeching. */
function peerstable($res) {
	$ret = "<div class='tt-table-wrap'><table class='tt-table'><thead><tr>"
		. "<th>" . T_("NAME") . "</th><th class='is-num'>" . T_("SIZE") . "</th><th class='is-num'>" . T_("UPLOADED") . "</th>"
		. "<th class='is-num'>" . T_("DOWNLOADED") . "</th><th class='is-num'>" . T_("RATIO") . "</th></tr></thead><tbody>\n";

	while ($arr = mysqli_fetch_assoc($res)) {
		$res2 = SQL_Query_exec("SELECT name, size FROM torrents WHERE id=" . (int) $arr["torrent"]);
		$arr2 = mysqli_fetch_assoc($res2) ?: array("name" => "?", "size" => 0);
		$ratio = $arr["downloaded"] > 0 ? number_format($arr["uploaded"] / $arr["downloaded"], 2) : "---";
		$ret .= "<tr><td><a href='torrents-details.php?id=$arr[torrent]&amp;hit=1'><b>" . htmlspecialchars($arr2["name"]) . "</b></a></td>"
			. "<td class='is-num'>" . mksize($arr2["size"]) . "</td><td class='is-num tt-success'>" . mksize($arr["uploaded"]) . "</td>"
			. "<td class='is-num tt-danger'>" . mksize($arr["downloaded"]) . "</td><td class='is-num'>$ratio</td></tr>\n";
	}
	return $ret . "</tbody></table></div>\n";
}

/** One "label : value" row of a .tt-kv list. */
function ad_row($icon, $label, $value) {
	return "<div><dt><i class='$icon'></i>$label</dt><dd>$value</dd></div>";
}

//==| Layout
stdhead(sprintf(T_("USER_DETAILS_FOR"), $user["username"]));

begin_frame(sprintf(T_("USER_DETAILS_FOR"), htmlspecialchars($user["username"])));

$canSee = ($user["privacy"] != "strong" || $CURUSER["control_panel"] == "yes" || $CURUSER["id"] == $user["id"]);

if ($canSee) {

	//==| Header: avatar, name, class, actions
	echo "<div class='tt-profile'>";
	echo tt_avatar($user["avatar"] ?? '', $user["username"], 'xl');
	echo "<div class='tt-profile-main'>";
	echo "<div class='tt-profile-name'>" . class_user($user["username"]) . "</div>";
	if (!empty($user["title"]))
		echo "<div class='tt-muted'><i>" . format_comment($user["title"]) . "</i></div>";
	echo "<div class='tt-profile-meta'>";
	echo "<span class='tt-badge'><i class='fa-solid fa-shield-halved'></i>" . get_user_class_name($user["class"]) . "</span>";
	echo "<span class='tt-badge'><i class='fa-regular fa-calendar-plus'></i>" . htmlspecialchars(utc_to_tz($user["added"])) . "</span>";
	if ($user["warned"] == "yes")
		echo "<span class='tt-badge tt-badge-warning'><i class='fa-solid fa-triangle-exclamation'></i>" . T_("WARNED") . "</span>";
	if ($user["enabled"] == "no")
		echo "<span class='tt-badge tt-badge-danger'><i class='fa-solid fa-ban'></i>" . T_("DISABLED") . "</span>";
	echo "</div></div>";
	echo "<div class='tt-profile-actions'>";
	echo "<a href='mailbox.php?compose&amp;id=" . (int) $user["id"] . "' class='tt-btn tt-btn-primary'><i class='fa-solid fa-envelope'></i>" . T_("SEND_PM") . "</a>";
	echo "<a href='report.php?user=" . (int) $user["id"] . "' class='tt-btn tt-btn-danger'><i class='fa-solid fa-flag'></i>" . T_("REPORT_MEMBER") . "</a>";
	echo "</div>";
	echo "</div>";

	//==| Statistic tiles
	echo "<div class='tt-stats'>";
	echo "<div class='tt-stat is-up'><i class='fa-solid fa-arrow-up'></i><div><span class='tt-stat-value'>" . mksize($user["uploaded"]) . "</span><span class='tt-stat-label'>" . T_("UPLOADED") . "</span></div></div>";
	echo "<div class='tt-stat is-down'><i class='fa-solid fa-arrow-down'></i><div><span class='tt-stat-value'>" . mksize($user["downloaded"]) . "</span><span class='tt-stat-label'>" . T_("DOWNLOADED") . "</span></div></div>";
	echo "<div class='tt-stat'><i class='fa-solid fa-scale-balanced'></i><div><span class='tt-stat-value' style='color:" . get_ratio_color($ratio) . "'>$ratio</span><span class='tt-stat-label'>" . T_("RATIO") . "</span></div></div>";
	echo "<div class='tt-stat is-info'><i class='fa-solid fa-magnet'></i><div><span class='tt-stat-value'>" . number_format($numtorrents) . "</span><span class='tt-stat-label'>" . T_("TORRENTS_POSTED") . "</span></div></div>";
	echo "</div>";

	echo "<div class='tt-grid'>";

	//==| Profile
	echo "<div class='tt-card'><div class='tt-card-head'><i class='fa-solid fa-id-card'></i>" . T_("PROFILE") . "</div><dl class='tt-kv'>";
	echo ad_row("fa-solid fa-user", T_("USERNAME"), htmlspecialchars($user["username"]));
	echo ad_row("fa-solid fa-shield-halved", T_("USERCLASS"), get_user_class_name($user["class"]));
	echo ad_row("fa-regular fa-calendar-plus", T_("JOINED"), htmlspecialchars(utc_to_tz($user["added"])));
	echo ad_row("fa-regular fa-clock", T_("LAST_VISIT"), htmlspecialchars(utc_to_tz($user["last_access"])));
	echo ad_row("fa-solid fa-location-dot", T_("LAST_SEEN"), htmlspecialchars((string) $user["page"]));
	echo "</dl></div>";

	//==| Additional info
	echo "<div class='tt-card'><div class='tt-card-head'><i class='fa-solid fa-circle-info'></i>" . T_("ADDITIONAL_INFO") . "</div><dl class='tt-kv'>";
	echo ad_row("fa-solid fa-cake-candles", T_("AGE"), htmlspecialchars((string) $user["age"]));
	echo ad_row("fa-solid fa-plug", T_("CLIENT"), htmlspecialchars((string) $user["client"]));
	echo ad_row("fa-solid fa-earth-europe", T_("COUNTRY"), $country);
	echo ad_row("fa-solid fa-hand-holding-dollar", T_("DONATED"), $site_config['currency_symbol'] . number_format((float) $user["donated"], 2));
	echo ad_row("fa-solid fa-triangle-exclamation", T_("WARNINGS"), htmlspecialchars((string) $user["warned"]));
	if ($CURUSER["edit_users"] == "yes")
		echo ad_row("fa-solid fa-user-lock", T_("ACCOUNT_PRIVACY_LVL"), "<b>" . T_($user["privacy"]) . "</b>");
	echo "</dl></div>";

	//==| Statistics
	echo "<div class='tt-card'><div class='tt-card-head'><i class='fa-solid fa-chart-simple'></i>" . T_("STATISTICS") . "</div><dl class='tt-kv'>";
	echo ad_row("fa-solid fa-arrow-down", T_("AVG_DAILY_DL"), mksize($user["downloaded"] / $days));
	echo ad_row("fa-solid fa-arrow-up", T_("AVG_DAILY_UL"), mksize($user["uploaded"] / $days));
	echo ad_row("fa-solid fa-magnet", T_("TORRENTS_POSTED"), number_format($numtorrents));
	echo ad_row("fa-regular fa-comment", T_("COMMENTS_POSTED"), number_format($numcomments));
	echo ad_row("fa-solid fa-comments", tt_t("FORUM_POSTS", "Forum Posts"), number_format($numforumposts));
	if ((int)$CURUSER["id"] === (int)$user["id"] || $CURUSER["edit_users"] == "yes") {
		if (isset($user["seedbonus"])) {
			$bv = (float)$user["seedbonus"];
			$bs = number_format($bv, (floor($bv) == $bv) ? 0 : 1, '.', ' ');
			if ((int)$CURUSER["id"] === (int)$user["id"] && tt_page_exists("seedbonus"))
				$bs = "<a href='seedbonus.php'>$bs</a>";
			echo ad_row("fa-solid fa-coins", T_("SEEDBONUS"), $bs);
		}
		if (function_exists('tt_hnr_count')) {
			$hn = tt_hnr_count($user["id"]);
			$hs = $hn > 0 ? "<b class='tt-danger'>$hn</b>" : "0";
			if ($hn > 0 && tt_page_exists("snatched"))
				$hs = "<a href='snatched.php?" . ((int)$CURUSER["id"] === (int)$user["id"] ? "" : "id=" . (int)$user["id"] . "&amp;") . "status=hnr'>$hs</a>";
			echo ad_row("fa-solid fa-person-running", "Hit &amp; Run", $hs);
		}
		if (function_exists('tt_slots_info') && tt_slots_ready()) {
			$sl = tt_slots_info($user);
			$sv = (int)$sl['used'] . " / " . ($sl['max'] > 0 ? (int)$sl['max'] : "<i class='fa-solid fa-infinity' title='" . htmlspecialchars(tt_t("SLOTS_UNLIMITED", "no limit"), ENT_QUOTES) . "'></i>");
			if ($sl['source'] === 'staff')
				$sv .= " <span class='tt-muted'>(" . tt_t("SLOTS_BY_STAFF", "set by staff") . ")</span>";
			echo ad_row("fa-solid fa-layer-group", tt_t("SLOTS", "Download slots"), $sv);
		}
	}
	echo "</dl></div>";

	//==| Invites (staff only)
	if ($CURUSER["edit_users"] == "yes") {
		echo "<div class='tt-card'><div class='tt-card-head'><i class='fa-solid fa-user-shield'></i>" . T_("STAFF_ONLY_INFO") . "</div><dl class='tt-kv'>";
		if ($user["invited_by"]) {
			$res = SQL_Query_exec("SELECT username FROM users WHERE id=" . (int) $user["invited_by"]);
			if ($row = mysqli_fetch_array($res))
				echo ad_row("fa-solid fa-user-plus", T_("INVITED_BY"), "<a href='account-details.php?id=" . (int) $user["invited_by"] . "'>" . htmlspecialchars($row["username"]) . "</a>");
		}
		echo ad_row("fa-solid fa-envelope-open-text", T_("INVITES"), number_format((int) $user["invites"]));
		$rows = array();
		foreach (array_reverse(explode(" ", (string) $user["invitees"])) as $invitee) {
			if (!is_valid_id($invitee))
				continue;
			$res = SQL_Query_exec("SELECT id, username FROM users WHERE id=" . (int) $invitee . " AND status='confirmed'");
			if ($row = mysqli_fetch_array($res))
				$rows[] = "<a href='account-details.php?id=$row[id]'>" . htmlspecialchars($row["username"]) . "</a>";
		}
		if ($rows)
			echo ad_row("fa-solid fa-users", T_("INVITEES"), implode(", ", $rows));
		echo "</dl></div>";
	}

	//==| Team
	$res = SQL_Query_exec("SELECT name, image FROM teams WHERE id=" . (int) $user["team"] . " LIMIT 1");
	if ($arr = mysqli_fetch_assoc($res)) {
		echo "<div class='tt-card'><div class='tt-card-head'><i class='fa-solid fa-people-group'></i>" . tt_t("TEAM_MEMBER_OF", "Team Member Of") . "</div><div class='tt-card-body tt-center'>";
		if (!empty($arr["image"]))
			echo "<img src='" . htmlspecialchars($arr["image"]) . "' alt='' style='max-width:100%' /><br />";
		echo "<b>" . htmlspecialchars($arr["name"]) . "</b><br /><br />";
		echo "<a class='tt-btn tt-btn-sm' href='teams-view.php'><i class='fa-solid fa-people-group'></i> " . T_("TEAMS") . "</a>";
		echo "</div></div>";
	}

	echo "</div>";

} else {
	echo "<div class='tt-notice'><i class='fa-solid fa-user-lock'></i><div class='tt-notice-body'>" . sprintf(T_("REPORT_MEMBER_MSG"), $user["id"]) . "</div></div>";
}

end_frame();

if ($canSee) {
	begin_frame(T_("LOCAL_ACTIVITY"));

	$res = SQL_Query_exec("SELECT torrent, uploaded, downloaded FROM peers WHERE userid = $id AND seeder = 'yes'");
	if (mysqli_num_rows($res) > 0)
		$seeding = peerstable($res);

	$res = SQL_Query_exec("SELECT torrent, uploaded, downloaded FROM peers WHERE userid = $id AND seeder = 'no'");
	if (mysqli_num_rows($res) > 0)
		$leeching = peerstable($res);

	if ($seeding !== '')
		echo "<div class='tt-card'><div class='tt-card-head'><i class='fa-solid fa-arrow-up tt-success'></i>" . T_("CURRENTLY_SEEDING") . "</div><div class='tt-card-body'>$seeding</div></div>";
	if ($leeching !== '')
		echo "<div class='tt-card'><div class='tt-card-head'><i class='fa-solid fa-arrow-down tt-danger'></i>" . T_("CURRENTLY_LEECHING") . "</div><div class='tt-card-body'>$leeching</div></div>";
	if ($seeding === '' && $leeching === '')
		echo tt_empty_state(T_("NO_ACTIVE_TRANSFERS"), "fa-solid fa-plug-circle-xmark");

	end_frame();


	begin_frame(T_("UPLOADED_TORRENTS"));
	$perpage = 25;
	$where = ($CURUSER['control_panel'] != "yes") ? "AND torrents.anon='no'" : "";
	$res = SQL_Query_exec("SELECT COUNT(*) FROM torrents WHERE owner=$id $where");
	$row = mysqli_fetch_array($res);
	$count = (int) $row[0];

	if ($count) {
		list($pagertop, $pagerbottom, $limit) = pager($perpage, $count, "account-details.php?id=$id&amp;");
		$query = "SELECT torrents.id, torrents.category, torrents.leechers, torrents.nfo, torrents.seeders, torrents.name, torrents.times_completed, torrents.size, torrents.added, torrents.comments, torrents.numfiles, torrents.filename, torrents.owner, torrents.external, torrents.freeleech, categories.name AS cat_name, categories.parent_cat AS cat_parent, categories.image AS cat_pic, users.username, users.privacy, torrents.anon, IF(torrents.numratings < 2, NULL, ROUND(torrents.ratingsum / torrents.numratings, 1)) AS rating, torrents.announce FROM torrents LEFT JOIN categories ON category = categories.id LEFT JOIN users ON torrents.owner = users.id WHERE owner = $id $where ORDER BY id DESC $limit";
		$res = SQL_Query_exec($query);
		print($pagertop);
		torrenttable($res);
		print($pagerbottom);
	} else {
		echo tt_empty_state(T_("UPLOADED_TORRENTS_ERROR"), "fa-solid fa-magnet");
	}

	end_frame();
}


if ($CURUSER["edit_users"] == "yes") {
	begin_frame(T_("STAFF_ONLY_INFO"));

	$h = static function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
	$enabled     = $user["enabled"] == 'yes';
	$warned      = $user["warned"] == 'yes';
	$forumbanned = $user["forumbanned"] == 'yes';
	$yesno = static function ($name, $on, $yes = "Yes", $no = "No") {
		return "<label class='tt-choice'><input name='$name' value='yes' type='radio'" . ($on ? " checked='checked'" : "") . " /> $yes</label>"
			. "<label class='tt-choice'><input name='$name' value='no' type='radio'" . (!$on ? " checked='checked'" : "") . " /> $no</label>";
	};
	?>
	<form method="post" action="admin-modtasks.php" class="tt-form"
		onsubmit="if (this.chgpasswd.checked &amp;&amp; this.password.value === '') { alert('<?php echo addslashes(tt_t("NEW_PASSWORD_EMPTY", "Type the new password first.")); ?>'); this.password.focus(); return false; }">
	<input type="hidden" name="action" value="edituser" />
	<input type="hidden" name="userid" value="<?php echo $id; ?>" />
	<div class="tt-card">
		<div class="tt-card-head"><i class="fa-solid fa-user-pen"></i><?php echo T_("STAFF_ONLY_INFO"); ?></div>
		<div class="tt-field"><label><?php echo T_("TITLE"); ?></label><div class="tt-field-control"><input type="text" name="title" value="<?php echo $h($user["title"]); ?>" /></div></div>
		<div class="tt-field"><label><?php echo T_("EMAIL"); ?></label><div class="tt-field-control"><input type="text" name="email" value="<?php echo $h($user["email"]); ?>" /></div></div>
		<div class="tt-field"><label><?php echo T_("SIGNATURE"); ?></label><div class="tt-field-control"><textarea rows="6" name="signature"><?php echo $h($user["signature"]); ?></textarea></div></div>
		<div class="tt-field"><label><?php echo T_("UPLOADED"); ?></label><div class="tt-field-control"><input type="text" name="uploaded" value="<?php echo mksize($user["uploaded"], 9); ?>" /></div></div>
		<div class="tt-field"><label><?php echo T_("DOWNLOADED"); ?></label><div class="tt-field-control"><input type="text" name="downloaded" value="<?php echo mksize($user["downloaded"], 9); ?>" /></div></div>
		<div class="tt-field"><label><?php echo T_("AVATAR_URL"); ?></label><div class="tt-field-control"><input type="text" name="avatar" value="<?php echo $h($user["avatar"]); ?>" /></div></div>
		<div class="tt-field"><label><?php echo T_("IP_ADDRESS"); ?></label><div class="tt-field-control"><input type="text" name="ip" value="<?php echo $h($user["ip"]); ?>" /></div></div>
		<div class="tt-field"><label><?php echo T_("INVITES"); ?></label><div class="tt-field-control"><input type="text" class="is-short" name="invites" value="<?php echo (int) $user["invites"]; ?>" /></div></div>
		<?php if ($CURUSER["class"] > $user["class"]) { ?>
		<div class="tt-field"><label><?php echo T_("CLASS"); ?></label><div class="tt-field-control"><select name="class">
			<?php for ($i = 1; $i < $CURUSER["class"]; ++$i)
				echo "<option value='$i'" . ($user["class"] == $i ? " selected='selected'" : "") . ">" . get_user_class_name($i) . "</option>\n"; ?>
		</select></div></div>
		<?php } ?>
		<?php // the slot field is saved by admin-modtasks.php (SLOTS_STAFF_FORM = false hides it)
		if (function_exists('tt_slots_ready') && tt_slots_ready() && tt_cfg('SLOTS_STAFF_FORM', true) && (int)$CURUSER["class"] >= (int)tt_cfg('SLOTS_EDIT_CLASS', 5)) {
			$so = $user["slots_override"] ?? null;
			$smode = ($so === null || $so === '') ? 'auto' : ((int)$so === 0 ? 'unlimited' : 'fixed');
			$sauto = tt_slots_class_base($user["class"]);
			$sauto = $sauto > 0 ? $sauto + min((int)$user["slots_extra"], (int)tt_cfg('SLOTS_MAX_EXTRA', 8)) : 0;
			?>
		<div class="tt-field"><span class="tt-field-label"><?php echo tt_t("SLOTS", "Download slots"); ?></span><div class="tt-field-control">
			<label class="tt-choice"><input type="radio" name="slots_mode" value="auto"<?php echo $smode === 'auto' ? ' checked="checked"' : ''; ?> /> <?php echo tt_t("SLOTS_MODE_AUTO", "By the rules"); ?>
				(<?php echo $sauto > 0 ? $sauto : tt_t("SLOTS_UNLIMITED", "no limit"); ?>)</label>
			<label class="tt-choice"><input type="radio" name="slots_mode" value="unlimited"<?php echo $smode === 'unlimited' ? ' checked="checked"' : ''; ?> /> <?php echo tt_t("SLOTS_UNLIMITED", "no limit"); ?></label>
			<label class="tt-choice"><input type="radio" name="slots_mode" value="fixed"<?php echo $smode === 'fixed' ? ' checked="checked"' : ''; ?> /> <?php echo tt_t("SLOTS_MODE_FIXED", "Fixed"); ?>:</label>
			<input type="number" class="is-short" name="slots_fixed" min="1" max="999" value="<?php echo $smode === 'fixed' ? (int)$so : max(1, $sauto); ?>" />
		</div></div>
		<?php } ?>
		<div class="tt-field"><label><?php echo T_("DONATED_US"); ?></label><div class="tt-field-control"><input type="text" class="is-short" name="donated" value="<?php echo $h($user["donated"]); ?>" /></div></div>
		<div class="tt-field"><label><?php echo T_("PASSWORD"); ?></label><div class="tt-field-control">
			<input type="password" name="password" value="" autocomplete="new-password" placeholder="<?php echo $h(tt_t("NEW_PASSWORD_PLACEHOLDER", "New password")); ?>" />
			<label class="tt-choice"><input type="checkbox" name="chgpasswd" value="yes" /> <?php echo T_("CHANGE_PASS"); ?></label>
		</div></div>
		<div class="tt-field"><label><?php echo T_("MOD_COMMENT"); ?></label><div class="tt-field-control"><textarea rows="6" name="modcomment"><?php echo $h($user["modcomment"] ?? ''); ?></textarea></div></div>
		<div class="tt-field"><span class="tt-field-label"><?php echo T_("ACCOUNT_STATUS"); ?></span><div class="tt-field-control"><?php echo $yesno("enabled", $enabled, "Enabled", "Disabled"); ?></div></div>
		<div class="tt-field"><span class="tt-field-label"><?php echo T_("WARNED"); ?></span><div class="tt-field-control"><?php echo $yesno("warned", $warned); ?></div></div>
		<div class="tt-field"><span class="tt-field-label"><?php echo T_("FORUM_BANNED"); ?></span><div class="tt-field-control"><?php echo $yesno("forumbanned", $forumbanned); ?></div></div>
		<div class="tt-field"><span class="tt-field-label"><?php echo T_("PASSKEY"); ?></span><div class="tt-field-control">
			<span class="tt-mono"><?php echo $h($user["passkey"]); ?></span><br />
			<label class="tt-choice"><input name="resetpasskey" value="yes" type="checkbox" /> <?php echo T_("RESET_PASSKEY"); ?> (<?php echo T_("RESET_PASSKEY_MSG"); ?>)</label>
		</div></div>
		<div class="tt-form-actions"><button type="submit" class="tt-btn tt-btn-primary"><i class="fa-solid fa-floppy-disk"></i> <?php echo T_("SUBMIT"); ?></button></div>
	</div>
	</form>
	<?php
	end_frame();
}

if ($CURUSER["edit_users"] == "yes") {
	begin_frame(T_("BANS_WARNINGS"));

	echo '<a name="warnings"></a>';

	$res = SQL_Query_exec("SELECT * FROM warnings WHERE userid=$id ORDER BY id DESC");

	if (mysqli_num_rows($res) > 0) {
		?>
		<div class="tt-table-wrap">
		<table class="tt-table">
		<thead><tr>
			<th><?php echo tt_t("ADDED", "Added"); ?></th>
			<th><?php echo T_("EXPIRE"); ?></th>
			<th><?php echo T_("REASON"); ?></th>
			<th><?php echo T_("WARNED_BY"); ?></th>
			<th><?php echo T_("TYPE"); ?></th>
		</tr></thead><tbody>
		<?php
		while ($arr = mysqli_fetch_assoc($res)) {
			$wid = 0;
			if ($arr["warnedby"] == 0) {
				$wusername = T_("SYSTEM");
			} else {
				$res2 = SQL_Query_exec("SELECT id, username FROM users WHERE id = " . (int) $arr['warnedby']);
				$arr2 = mysqli_fetch_assoc($res2);
				$wid = (int) ($arr2["id"] ?? 0);
				$wusername = htmlspecialchars($arr2["username"] ?? '?');
			}
			$added  = utc_to_tz($arr['added']);
			$expiry = utc_to_tz($arr['expiry']);
			$addeddate  = substr($added, 0, strpos($added, " ") ?: strlen($added));
			$expirydate = substr($expiry, 0, strpos($expiry, " ") ?: strlen($expiry));
			$who = $wid ? "<a href='account-details.php?id=$wid'>$wusername</a>" : $wusername;
			echo "<tr><td class='tt-nowrap'>$addeddate</td><td class='tt-nowrap'>$expirydate</td><td>" . format_comment($arr['reason']) . "</td><td>$who</td><td>" . htmlspecialchars((string) $arr['type']) . "</td></tr>\n";
		}
		echo "</tbody></table></div>\n";
	} else {
		echo tt_empty_state(T_("NO_WARNINGS"), "fa-solid fa-circle-check");
	}
	?>
	<form method="post" action="admin-modtasks.php" class="tt-form">
	<input type="hidden" name="action" value="addwarning" />
	<input type="hidden" name="userid" value="<?php echo $id; ?>" />
	<div class="tt-card tt-mt">
		<div class="tt-card-head"><i class="fa-solid fa-triangle-exclamation"></i><?php echo T_("ADD_WARNING"); ?></div>
		<div class="tt-field"><label><?php echo T_("REASON"); ?></label><div class="tt-field-control"><textarea rows="4" name="reason"></textarea></div></div>
		<div class="tt-field"><label><?php echo T_("EXPIRE"); ?></label><div class="tt-field-control"><input type="text" class="is-short" name="expiry" /> <span class="tt-muted">(days)</span></div></div>
		<div class="tt-field"><label><?php echo T_("TYPE"); ?></label><div class="tt-field-control"><input type="text" name="type" /></div></div>
		<div class="tt-form-actions"><button type="submit" class="tt-btn tt-btn-primary"><i class="fa-solid fa-plus"></i> <?php echo T_("ADD_WARNING"); ?></button></div>
	</div>
	</form>
	<?php
	if ($CURUSER["delete_users"] == "yes") {
		?>
		<form method="post" action="admin-modtasks.php" class="tt-form" onsubmit="return confirm('<?php echo addslashes(T_("DELETE_ACCOUNT")); ?>?');">
		<input type="hidden" name="action" value="deleteaccount" />
		<input type="hidden" name="userid" value="<?php echo $id; ?>" />
		<input type="hidden" name="username" value="<?php echo htmlspecialchars($user["username"], ENT_QUOTES); ?>" />
		<div class="tt-card">
			<div class="tt-card-head"><i class="fa-solid fa-user-xmark tt-danger"></i><?php echo T_("DELETE_ACCOUNT"); ?></div>
			<div class="tt-field"><label><?php echo T_("REASON"); ?></label><div class="tt-field-control"><input type="text" name="delreason" /></div></div>
			<div class="tt-form-actions"><button type="submit" class="tt-btn tt-btn-danger"><i class="fa-solid fa-trash"></i> <?php echo T_("DELETE_ACCOUNT"); ?></button></div>
		</div>
		</form>
		<?php
	}

	end_frame();
}

stdfoot();
?>
