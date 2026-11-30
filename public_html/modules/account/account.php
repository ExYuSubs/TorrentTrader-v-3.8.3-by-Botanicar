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
#   - new look: profile header with avatar, statistic tiles, cards and forms
#     (classes from themes/default/ui.css), account menu from tt_account_menu()
#   - flaticon icons (the font is not loaded) and images/default_avatar.png -> Font Awesome
#   - <font> tags and inline font sizes removed
#   - settings: the avatar field was shown twice (the second copy overwrote the first)
#   - settings: "Accept PMs" always showed "From all" - now shows the saved value
#   - change password: "too short" was overwritten by the next check - fixed
#   - your torrents: no SQL error when you have no torrents (page 0 / negative LIMIT)
#   - (30.11.2026) settings: language choice under the theme; theme and language are
#     saved only when they exist
#   - PHP 8.5: no warnings for missing form fields (teams, acceptpms...) and for an
#     avatar URL that is not an image
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

stdhead(T_("USERCP"));

$action = $_REQUEST["action"] ?? null;
$do     = $_REQUEST["do"] ?? null;

// short form for one "label : value" row of a .tt-kv list
function acc_row($icon, $label, $value) {
	return "<div><dt><i class='$icon'></i>$label</dt><dd>$value</dd></div>";
}

/////////////// PROFILE ////////////////////

if (!$action) {
	begin_frame(T_("USER") . ": " . htmlspecialchars($CURUSER["username"]) . " (" . T_("ACCOUNT_PROFILE") . ")");
	tt_account_menu("profile");

	$uploaded   = (float) $CURUSER["uploaded"];
	$downloaded = (float) $CURUSER["downloaded"];
	if ($downloaded > 0)
		$ratio = number_format($uploaded / $downloaded, 2);
	elseif ($uploaded > 0)
		$ratio = "Inf.";
	else
		$ratio = "---";

	//==| Header: avatar, name, class, actions
	echo "<div class='tt-profile'>";
	echo tt_avatar($CURUSER["avatar"] ?? '', $CURUSER["username"], 'xl');
	echo "<div class='tt-profile-main'>";
	echo "<div class='tt-profile-name'>" . class_user($CURUSER["username"]) . "</div>";
	if (!empty($CURUSER["title"]))
		echo "<div class='tt-muted'>" . format_comment($CURUSER["title"]) . "</div>";
	echo "<div class='tt-profile-meta'>";
	echo "<span class='tt-badge'><i class='fa-solid fa-shield-halved'></i>" . T_($CURUSER["level"]) . "</span>";
	echo "<span class='tt-badge'><i class='fa-solid fa-user-lock'></i>" . T_($CURUSER["privacy"]) . "</span>";
	echo "<span class='tt-badge'><i class='fa-regular fa-calendar'></i>" . utc_to_tz($CURUSER["added"]) . "</span>";
	echo "</div></div>";
	echo "<div class='tt-profile-actions'>";
	echo "<a class='tt-btn tt-btn-primary' href='account.php?action=edit_settings&amp;do=edit'><i class='fa-solid fa-gear'></i>" . T_("YOUR_SETTINGS") . "</a>";
	if (!empty($site_config['AVATARUPLOAD']) && tt_page_exists("upavatar"))
		echo "<a class='tt-btn' href='upavatar.php'><i class='fa-solid fa-circle-user'></i>" . T_("UP_AVATAR") . "</a>";
	echo "</div>";
	echo "</div>";

	//==| Statistic tiles
	echo "<div class='tt-stats'>";
	echo "<div class='tt-stat is-up'><i class='fa-solid fa-arrow-up'></i><div><span class='tt-stat-value'>" . mksize($uploaded) . "</span><span class='tt-stat-label'>" . T_("UPLOADED") . "</span></div></div>";
	echo "<div class='tt-stat is-down'><i class='fa-solid fa-arrow-down'></i><div><span class='tt-stat-value'>" . mksize($downloaded) . "</span><span class='tt-stat-label'>" . T_("DOWNLOADED") . "</span></div></div>";
	echo "<div class='tt-stat'><i class='fa-solid fa-scale-balanced'></i><div><span class='tt-stat-value' style='color:" . get_ratio_color($ratio) . "'>$ratio</span><span class='tt-stat-label'>" . T_("RATIO") . "</span></div></div>";
	echo "<div class='tt-stat is-info'><i class='fa-solid fa-envelope-open-text'></i><div><span class='tt-stat-value'>" . number_format((int) $CURUSER["invites"]) . "</span><span class='tt-stat-label'>" . T_("INVITES") . "</span></div></div>";
	echo "</div>";

	//==| Invited by / invited members
	$invitedBy = '';
	if ($CURUSER["invited_by"]) {
		$res = SQL_Query_exec("SELECT username FROM users WHERE id=" . (int) $CURUSER["invited_by"]);
		if ($row = mysqli_fetch_assoc($res))
			$invitedBy = "<a href='account-details.php?id=" . (int) $CURUSER["invited_by"] . "'>" . htmlspecialchars($row["username"]) . "</a>";
	}
	$rows = array();
	foreach (array_reverse(explode(" ", (string) $CURUSER["invitees"])) as $invitee) {
		if (!is_valid_id($invitee))
			continue;
		$res = SQL_Query_exec("SELECT id, username FROM users WHERE id=" . (int) $invitee . " AND status='confirmed'");
		if ($row = mysqli_fetch_assoc($res))
			$rows[] = "<a href='account-details.php?id=$row[id]'>" . htmlspecialchars($row["username"]) . "</a>";
	}

	//==| Cards
	echo "<div class='tt-grid tt-grid-2'>";

	echo "<div class='tt-card'><div class='tt-card-head'><i class='fa-solid fa-id-card'></i>" . T_("ACCOUNT_PROFILE") . "</div><dl class='tt-kv'>";
	echo acc_row("fa-solid fa-user", T_("USERNAME"), htmlspecialchars($CURUSER["username"]));
	echo acc_row("fa-solid fa-shield-halved", T_("CLASS"), T_($CURUSER["level"]));
	echo acc_row("fa-solid fa-at", T_("EMAIL"), htmlspecialchars($CURUSER["email"]));
	echo acc_row("fa-regular fa-calendar-plus", T_("JOINED"), utc_to_tz($CURUSER["added"]));
	echo acc_row("fa-solid fa-cake-candles", T_("AGE"), htmlspecialchars((string) $CURUSER["age"]));
	echo acc_row("fa-solid fa-venus-mars", T_("GENDER"), T_($CURUSER["gender"]));
	echo acc_row("fa-solid fa-plug", T_("PREFERRED_CLIENT"), htmlspecialchars((string) $CURUSER["client"]));
	echo "</dl></div>";

	echo "<div class='tt-card'><div class='tt-card-head'><i class='fa-solid fa-circle-info'></i>" . T_("OTHER") . "</div><dl class='tt-kv'>";
	echo acc_row("fa-solid fa-hand-holding-dollar", T_("DONATED"), $site_config['currency_symbol'] . number_format((float) $CURUSER["donated"], 2));
	echo acc_row("fa-solid fa-user-lock", T_("ACCOUNT_PRIVACY_LVL"), T_($CURUSER["privacy"]));
	echo acc_row("fa-solid fa-key", T_("PASSKEY"), "<span class='tt-mono'>" . htmlspecialchars((string) $CURUSER["passkey"]) . "</span>");
	echo acc_row("fa-solid fa-network-wired", T_("IP"), htmlspecialchars((string) $CURUSER["ip"]));
	if ($invitedBy !== '')
		echo acc_row("fa-solid fa-user-plus", T_("INVITED_BY"), $invitedBy);
	if ($rows)
		echo acc_row("fa-solid fa-users", T_("INVITED"), implode(", ", $rows));
	echo "</dl></div>";

	echo "</div>";

	$usersignature = stripslashes((string) $CURUSER["signature"]);
	if (trim($usersignature) !== '') {
		echo "<div class='tt-card'><div class='tt-card-head'><i class='fa-solid fa-signature'></i>" . T_("SIGNATURE") . "</div>";
		echo "<div class='tt-card-body'>" . format_comment($usersignature) . "</div></div>";
	}

	end_frame();
}

/////////////// MY TORRENTS ////////////////////

if ($action == "mytorrents") {
	begin_frame(T_("YOUR_TORRENTS"));
	tt_account_menu("torrents");

	$uid     = (int) $CURUSER["id"];
	$perpage = 200;

	$res = SQL_Query_exec("SELECT COUNT(*) FROM torrents WHERE torrents.owner = $uid");
	$arr = mysqli_fetch_row($res);
	$total = (int) $arr[0];
	$pages = max(1, (int) ceil($total / $perpage));

	$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
	$page = max(1, min($page, $pages));
	$offset = ($page - 1) * $perpage;

	// page links
	$pagemenu = '';
	if ($pages > 1) {
		$pagemenu = "<div class='tt-row tt-mb'>";
		if ($page > 1)
			$pagemenu .= "<a class='tt-btn tt-btn-sm' href='account.php?action=mytorrents&amp;page=" . ($page - 1) . "'><i class='fa-solid fa-chevron-left'></i></a>";
		for ($i = 1; $i <= $pages; ++$i)
			$pagemenu .= ($i == $page) ? "<span class='tt-btn tt-btn-sm tt-btn-primary'>$i</span>" : "<a class='tt-btn tt-btn-sm' href='account.php?action=mytorrents&amp;page=$i'>$i</a>";
		if ($page < $pages)
			$pagemenu .= "<a class='tt-btn tt-btn-sm' href='account.php?action=mytorrents&amp;page=" . ($page + 1) . "'><i class='fa-solid fa-chevron-right'></i></a>";
		$pagemenu .= "</div>";
	}

	$query = SQL_Query_exec("SELECT torrents.id, torrents.category, torrents.name, torrents.added, torrents.hits, torrents.banned, torrents.comments, torrents.seeders, torrents.leechers, torrents.times_completed, categories.name AS cat_name, categories.parent_cat AS cat_parent FROM torrents LEFT JOIN categories ON category = categories.id WHERE torrents.owner = $uid ORDER BY added DESC LIMIT $offset, $perpage");

	if (mysqli_num_rows($query) == 0) {
		echo tt_empty_state(T_("NO_UPLOADS"), "fa-solid fa-magnet");
	} else {
		echo $pagemenu;
		?>
		<div class="tt-table-wrap">
		<table class="tt-table">
		<thead><tr>
			<th><i class="fa-solid fa-folder"></i><?php echo T_("TYPE"); ?></th>
			<th><i class="fa-solid fa-magnet"></i><?php echo T_("NAME"); ?></th>
			<th class="is-center"><i class="fa-regular fa-comment"></i><?php echo T_("COMMENTS"); ?></th>
			<th class="is-center"><i class="fa-solid fa-eye"></i><?php echo T_("HITS"); ?></th>
			<th class="is-center"><i class="fa-solid fa-arrow-up"></i><?php echo T_("SEEDS"); ?></th>
			<th class="is-center"><i class="fa-solid fa-arrow-down"></i><?php echo T_("LEECHERS"); ?></th>
			<th class="is-center"><i class="fa-solid fa-check"></i><?php echo T_("COMPLETED"); ?></th>
			<th><i class="fa-regular fa-clock"></i><?php echo T_("ADDED"); ?></th>
			<th class="is-fit"><?php echo T_("EDIT"); ?></th>
		</tr></thead>
		<tbody>
		<?php
		while ($row = mysqli_fetch_assoc($query)) {
			$smallname = CutName(htmlspecialchars($row["name"]), 75);
			$cat = $row["cat_name"] ? htmlspecialchars($row["cat_parent"] . ": " . $row["cat_name"]) : "---";
			echo "<tr>"
				. "<td class='tt-muted'>$cat</td>"
				. "<td><a href='torrents-details.php?id=$row[id]'>$smallname</a>" . ($row["banned"] == "yes" ? " <span class='tt-badge tt-badge-danger'>BANNED</span>" : "") . "</td>"
				. "<td class='is-center'><a href='comments.php?type=torrent&amp;id=$row[id]'>" . number_format($row["comments"]) . "</a></td>"
				. "<td class='is-center'>" . number_format($row["hits"]) . "</td>"
				. "<td class='is-center tt-success'>" . number_format($row["seeders"]) . "</td>"
				. "<td class='is-center tt-danger'>" . number_format($row["leechers"]) . "</td>"
				. "<td class='is-center'>" . number_format($row["times_completed"]) . "</td>"
				. "<td class='tt-nowrap'>" . get_elapsed_time(sql_timestamp_to_unix_timestamp($row["added"])) . "</td>"
				. "<td class='is-fit'><a class='tt-icon-btn' href='torrents-edit.php?id=$row[id]' title='" . T_("EDIT") . "'><i class='fa-solid fa-pen'></i></a></td>"
				. "</tr>\n";
		}
		echo "</tbody></table></div>";
		echo $pagemenu;
	}

	end_frame();
}

/////////////////////// EDIT SETTINGS ////////////////

if ($action == "edit_settings") {

	if ($do == "edit") {
		begin_frame(T_("EDIT_ACCOUNT_SETTINGS"));
		tt_account_menu("settings");

		// themes
		$ss_sa = array();
		$ss_r = SQL_Query_exec("SELECT id, name FROM stylesheets");
		while ($ss_a = mysqli_fetch_assoc($ss_r))
			$ss_sa[$ss_a["name"]] = $ss_a["id"];
		ksort($ss_sa);
		$stylesheets = "";
		foreach ($ss_sa as $ss_name => $ss_id)
			$stylesheets .= "<option value='$ss_id'" . ($ss_id == $CURUSER["stylesheet"] ? " selected='selected'" : "") . ">" . htmlspecialchars($ss_name) . "</option>\n";

		// languages (Admin CP -> Site languages)
		$languages = "";
		$lg_r = SQL_Query_exec("SELECT id, name FROM languages ORDER BY name");
		while ($lg_a = mysqli_fetch_assoc($lg_r))
			$languages .= "<option value='" . (int) $lg_a["id"] . "'" . ((int) $lg_a["id"] === (int) $CURUSER["language"] ? " selected='selected'" : "") . ">" . htmlspecialchars($lg_a["name"]) . "</option>\n";

		// countries
		$countries = "<option value='0'>----</option>\n";
		$ct_r = SQL_Query_exec("SELECT id, name FROM countries ORDER BY name");
		while ($ct_a = mysqli_fetch_assoc($ct_r))
			$countries .= "<option value='$ct_a[id]'" . ($CURUSER["country"] == $ct_a['id'] ? " selected='selected'" : "") . ">" . htmlspecialchars($ct_a["name"]) . "</option>\n";

		// teams
		$teams = "<option value='0'>--- " . T_("NONE_SELECTED") . " ----</option>\n";
		$sashok = SQL_Query_exec("SELECT id, name FROM teams ORDER BY name");
		while ($sasha = mysqli_fetch_assoc($sashok))
			$teams .= "<option value='$sasha[id]'" . ($CURUSER["team"] == $sasha['id'] ? " selected='selected'" : "") . ">" . htmlspecialchars($sasha["name"]) . "</option>\n";

		// gender
		$gender = "<option value='Male'" . ($CURUSER["gender"] == "Male" ? " selected='selected'" : "") . ">" . T_("MALE") . "</option>\n"
			. "<option value='Female'" . ($CURUSER["gender"] == "Female" ? " selected='selected'" : "") . ">" . T_("FEMALE") . "</option>\n";

		// time zones
		ksort($tzs);
		$tz = "";
		foreach ($tzs as $key => $val)
			$tz .= "<option value=\"$key\"" . ($CURUSER["tzoffset"] == $key ? " selected='selected'" : "") . ">$val[0]</option>\n";

		// radio button helper
		$radio = static function ($name, $value, $label, $checked) {
			return "<label class='tt-choice'><input type='radio' name='$name' value='$value'" . ($checked ? " checked='checked'" : "") . " /> $label</label>";
		};

		$acceptpms = ($CURUSER["acceptpms"] ?? "yes") == "yes";
		$privacy   = $CURUSER["privacy"] ?? "normal";
		?>
		<form enctype="multipart/form-data" method="post" action="account.php" class="tt-form">
		<input type="hidden" name="action" value="edit_settings" />
		<input type="hidden" name="do" value="save_settings" />

		<div class="tt-card">
			<div class="tt-card-head"><i class="fa-solid fa-user-shield"></i><?php echo T_("ACCOUNT_PRIVACY_LVL"); ?></div>
			<div class="tt-field">
				<span class="tt-field-label"><i class="fa-solid fa-envelope"></i><?php echo T_("ACCEPT_PMS"); ?></span>
				<div class="tt-field-control">
					<?php echo $radio("acceptpms", "yes", "<b>" . T_("FROM_ALL") . "</b>", $acceptpms) . $radio("acceptpms", "no", "<b>" . T_("FROM_STAFF_ONLY") . "</b>", !$acceptpms); ?>
					<span class="tt-help"><?php echo T_("ACCEPTPM_WHICH_USERS"); ?></span>
				</div>
			</div>
			<div class="tt-field">
				<span class="tt-field-label"><i class="fa-solid fa-user-lock"></i><?php echo T_("ACCOUNT_PRIVACY_LVL"); ?></span>
				<div class="tt-field-control">
					<?php echo $radio("privacy", "normal", "<b>" . T_("NORMAL") . "</b>", $privacy == "normal") . $radio("privacy", "low", "<b>" . T_("LOW") . "</b>", $privacy == "low") . $radio("privacy", "strong", "<b>" . T_("STRONG") . "</b>", $privacy == "strong"); ?>
					<span class="tt-help"><?php echo T_("ACCOUNT_PRIVACY_LVL_MSG"); ?></span>
				</div>
			</div>
			<div class="tt-field">
				<span class="tt-field-label"><i class="fa-solid fa-bell"></i><?php echo T_("EMAIL_NOTIFICATION"); ?></span>
				<div class="tt-field-control">
					<label class="tt-choice"><input type="checkbox" name="pmnotif" value="yes"<?php echo strpos((string) $CURUSER['notifs'], "[pm]") !== false ? " checked='checked'" : ""; ?> /> <b><?php echo T_("PM_NOTIFY_ME"); ?></b></label>
					<span class="tt-help"><?php echo T_("EMAIL_WHEN_PM"); ?></span>
				</div>
			</div>
			<?php if ($site_config["SHOUTBOX"]) { ?>
			<div class="tt-field">
				<span class="tt-field-label"><i class="fa-solid fa-comments"></i><?php echo T_("HIDE_SHOUT"); ?></span>
				<div class="tt-field-control">
					<label class="tt-choice"><input type="checkbox" name="hideshoutbox" value="yes"<?php echo ($CURUSER['hideshoutbox'] ?? '') == 'yes' ? " checked='checked'" : ""; ?> /> <?php echo T_("HIDE_SHOUT_TEXT"); ?></label>
				</div>
			</div>
			<?php } ?>
		</div>

		<div class="tt-card">
			<div class="tt-card-head"><i class="fa-solid fa-id-card"></i><?php echo T_("ACCOUNT_PROFILE"); ?></div>
			<div class="tt-field">
				<label for="acc-avatar"><i class="fa-solid fa-circle-user"></i><?php echo T_("AVATAR"); ?></label>
				<div class="tt-field-control">
					<div class="tt-row">
						<?php echo tt_avatar($CURUSER["avatar"] ?? '', '', 'sm'); ?>
						<input type="text" id="acc-avatar" name="avatar" value="<?php echo htmlspecialchars((string) $CURUSER["avatar"]); ?>" style="flex:1 1 260px" />
					</div>
					<span class="tt-help"><?php echo T_("AVATAR_LINK"); ?>
					<?php if (!empty($site_config['AVATARUPLOAD']) && tt_page_exists("upavatar")) { ?>
						&middot; <a href="upavatar.php"><i class="fa-solid fa-upload"></i> <?php echo T_("UP_AVATAR"); ?></a>
					<?php } ?>
					</span>
				</div>
			</div>
			<div class="tt-field">
				<label for="acc-title"><i class="fa-solid fa-tag"></i><?php echo T_("CUSTOM_TITLE"); ?></label>
				<div class="tt-field-control">
					<input type="text" id="acc-title" name="title" value="<?php echo htmlspecialchars(strip_tags((string) $CURUSER["title"])); ?>" />
					<span class="tt-help"><?php echo T_("HTML_NOT_ALLOWED"); ?></span>
				</div>
			</div>
			<div class="tt-field">
				<label for="acc-sig"><i class="fa-solid fa-signature"></i><?php echo T_("SIGNATURE"); ?></label>
				<div class="tt-field-control">
					<textarea id="acc-sig" name="signature" rows="6"><?php echo htmlspecialchars((string) $CURUSER["signature"]); ?></textarea>
					<span class="tt-help"><?php echo sprintf(T_("MAX_CHARS"), 150) . ", " . T_("HTML_NOT_ALLOWED"); ?></span>
				</div>
			</div>
			<div class="tt-field">
				<label for="acc-age"><i class="fa-solid fa-cake-candles"></i><?php echo T_("AGE"); ?></label>
				<div class="tt-field-control"><input type="text" id="acc-age" class="is-short" maxlength="2" name="age" value="<?php echo htmlspecialchars((string) $CURUSER["age"]); ?>" /></div>
			</div>
			<div class="tt-field">
				<label for="acc-gender"><i class="fa-solid fa-venus-mars"></i><?php echo T_("GENDER"); ?></label>
				<div class="tt-field-control"><select id="acc-gender" name="gender"><?php echo $gender; ?></select></div>
			</div>
			<div class="tt-field">
				<label for="acc-country"><i class="fa-solid fa-earth-europe"></i><?php echo T_("COUNTRY"); ?></label>
				<div class="tt-field-control"><select id="acc-country" name="country"><?php echo $countries; ?></select></div>
			</div>
			<?php if ($CURUSER["class"] > 1) { ?>
			<div class="tt-field">
				<label for="acc-team"><i class="fa-solid fa-people-group"></i><?php echo T_("TEAM"); ?></label>
				<div class="tt-field-control"><select id="acc-team" name="teams"><?php echo $teams; ?></select></div>
			</div>
			<?php } ?>
			<div class="tt-field">
				<label for="acc-client"><i class="fa-solid fa-plug"></i><?php echo T_("PREFERRED_CLIENT"); ?></label>
				<div class="tt-field-control"><input type="text" id="acc-client" maxlength="20" name="client" value="<?php echo htmlspecialchars((string) $CURUSER["client"]); ?>" /></div>
			</div>
		</div>

		<div class="tt-card">
			<div class="tt-card-head"><i class="fa-solid fa-sliders"></i><?php echo T_("YOUR_SETTINGS"); ?></div>
			<div class="tt-field">
				<label for="acc-email"><i class="fa-solid fa-at"></i><?php echo T_("EMAIL"); ?></label>
				<div class="tt-field-control">
					<input type="text" id="acc-email" name="email" value="<?php echo htmlspecialchars((string) $CURUSER["email"]); ?>" />
					<span class="tt-help"><?php echo T_("REPLY_TO_CONFIRM_EMAIL"); ?></span>
				</div>
			</div>
			<div class="tt-field">
				<label for="acc-theme"><i class="fa-solid fa-palette"></i><?php echo T_("THEME"); ?></label>
				<div class="tt-field-control"><select id="acc-theme" name="stylesheet"><?php echo $stylesheets; ?></select></div>
			</div>
			<div class="tt-field">
				<label for="acc-lang"><i class="fa-solid fa-language"></i><?php echo T_("LANGUAGE"); ?></label>
				<div class="tt-field-control"><select id="acc-lang" name="language"><?php echo $languages; ?></select></div>
			</div>
			<div class="tt-field">
				<label for="acc-tz"><i class="fa-solid fa-clock"></i><?php echo T_("TIMEZONE"); ?></label>
				<div class="tt-field-control"><select id="acc-tz" name="tzoffset"><?php echo $tz; ?></select></div>
			</div>
			<div class="tt-field">
				<span class="tt-field-label"><i class="fa-solid fa-key"></i><?php echo T_("RESET_PASSKEY"); ?></span>
				<div class="tt-field-control">
					<label class="tt-choice"><input type="checkbox" name="resetpasskey" value="1" /> <?php echo T_("RESET_PASSKEY_MSG"); ?>.</label>
				</div>
			</div>
			<div class="tt-form-actions">
				<button type="submit" class="tt-btn tt-btn-primary"><i class="fa-solid fa-floppy-disk"></i> <?php echo T_("SUBMIT"); ?></button>
				<button type="reset" class="tt-btn"><i class="fa-solid fa-rotate-left"></i> <?php echo T_("REVERT"); ?></button>
			</div>
		</div>
		</form>
		<?php
		end_frame();
	}


	if ($do == "save_settings") {
		$message = '';
		begin_frame(T_("EDIT_ACCOUNT_SETTINGS"));
		tt_account_menu("settings");

		$updateset = array();
		$changedemail = 0;

		$email = trim((string) ($_POST["email"] ?? ''));
		if ($email != $CURUSER["email"]) {
			if (!validemail($email))
				$message = T_("NOT_VALID_EMAIL");
			$changedemail = 1;
		}

		$acceptpms = (($_POST["acceptpms"] ?? 'no') == "yes") ? 'yes' : 'no';
		$pmnotif   = $_POST['pmnotif'] ?? 'no';
		$privacy   = in_array($_POST["privacy"] ?? '', array("normal", "low", "strong"), true) ? $_POST["privacy"] : ($CURUSER["privacy"] ?? "normal");
		$notifs    = ($pmnotif == 'yes' ? "[pm]" : "");

		$r = SQL_Query_exec("SELECT id FROM categories");
		while ($a = mysqli_fetch_assoc($r)) {
			if (($_POST['cat' . $a['id']] ?? '') === 'yes')
				$notifs .= "[cat" . $a['id'] . "]";
		}

		if (!empty($_POST['resetpasskey']))
			$updateset[] = "passkey=''";

		$avatar = strip_tags((string) ($_POST["avatar"] ?? ''));
		if ($avatar != null) {
			# Allowed image types
			$allowed_types = &$site_config["allowed_image_types"];

			# We force http://
			if (!preg_match("#^\w+://#i", $avatar))
				$avatar = "http://" . $avatar;

			# Clean avatar path
			$avatar = cleanstr($avatar);

			# Validate image
			$im = @getimagesize($avatar);
			if (!is_array($im) || empty($im[2]) || !@array_key_exists($im['mime'], (array) $allowed_types))
				$message = tt_t("AVATAR_URL_INVALID", "The avatar url was determined to be of a invalid nature.");

			# Save new avatar
			$updateset[] = "avatar = " . sqlesc($avatar);
		} elseif (isset($_POST["avatar"])) {
			# empty field = no avatar
			$updateset[] = "avatar = ''";
		}

		$title      = strip_tags((string) ($_POST["title"] ?? ''));
		$signature  = (string) ($_POST["signature"] ?? '');
		$stylesheet = $_POST["stylesheet"] ?? null;
		$language   = $_POST['language'] ?? null;
		$client     = strip_tags((string) ($_POST["client"] ?? ''));
		$age        = $_POST["age"] ?? null;
		$gender     = in_array($_POST["gender"] ?? '', array("Male", "Female"), true) ? $_POST["gender"] : ($CURUSER["gender"] ?? '');
		$country    = $_POST["country"] ?? null;
		$teams      = $_POST["teams"] ?? null;
		$timezone   = (int) ($_POST['tzoffset'] ?? 0);

		// theme and language only when they exist (an unknown id would give an empty page)
		if (is_valid_id($stylesheet) && mysqli_num_rows(SQL_Query_exec("SELECT id FROM stylesheets WHERE id = " . (int) $stylesheet)))
			$updateset[] = "stylesheet = " . (int) $stylesheet;
		if (is_valid_id($language) && mysqli_num_rows(SQL_Query_exec("SELECT id FROM languages WHERE id = " . (int) $language)))
			$updateset[] = "language = " . (int) $language;
		if (is_valid_id($teams) || $teams === "0")
			$updateset[] = "team = " . (int) $teams;
		if (is_valid_id($country))
			$updateset[] = "country = " . (int) $country;
		if (is_valid_id($age))
			$updateset[] = "age = " . (int) $age;

		$hideshoutbox = (($_POST['hideshoutbox'] ?? '') === 'yes') ? 'yes' : 'no';

		$updateset[] = "hideshoutbox = " . sqlesc($hideshoutbox);
		$updateset[] = "acceptpms = " . sqlesc($acceptpms);
		$updateset[] = "commentpm = " . sqlesc($pmnotif == "yes" ? "yes" : "no");
		$updateset[] = "notifs = " . sqlesc($notifs);
		$updateset[] = "privacy = " . sqlesc($privacy);
		$updateset[] = "gender = " . sqlesc($gender);
		$updateset[] = "client = " . sqlesc($client);
		$updateset[] = "signature = " . sqlesc($signature);
		$updateset[] = "title = " . sqlesc($title);
		$updateset[] = "tzoffset = $timezone";

		if (!$message) {

			if ($changedemail) {
				$sec = mksecret();
				$hash = md5($sec . $email . $sec);
				$obemail = rawurlencode($email);
				$updateset[] = "editsecret = " . sqlesc($sec);
$body = <<<EOD
You have requested that your user profile (username {$CURUSER["username"]})
on {$site_config["SITEURL"]} should be updated with this email address ($email) as
user contact.

If you did not do this, please ignore this email. The person who entered your
email address had the IP address {$_SERVER["REMOTE_ADDR"]}. Please do not reply.

To complete the update of your user profile, please follow this link:

{$site_config["SITEURL"]}/account-ce.php?id={$CURUSER["id"]}&secret=$hash&email=$obemail

Your new email address will appear in your profile after you do this. Otherwise
your profile will remain unchanged.
EOD;

				sendmail($email, "$site_config[SITENAME] profile update confirmation", $body, "From: $site_config[SITEEMAIL]", "-f$site_config[SITEEMAIL]");
			}

			SQL_Query_exec("UPDATE users SET " . implode(",", $updateset) . " WHERE id = " . (int) $CURUSER["id"]);
			echo "<div class='tt-notice is-success'><i class='fa-solid fa-circle-check'></i><div class='tt-notice-body'><b>" . tt_t("SETTINGS_UPDATED", "Updated OK") . "</b>";
			if ($changedemail)
				echo "<br />" . T_("EMAIL_CHANGE_SEND");
			echo "</div></div>";
		} else {
			echo "<div class='tt-notice is-danger'><i class='fa-solid fa-circle-exclamation'></i><div class='tt-notice-body'><b>" . T_("ERROR") . ":</b> " . $message . "</div></div>";
		}
		echo "<div class='tt-row'><a class='tt-btn' href='account.php?action=edit_settings&amp;do=edit'><i class='fa-solid fa-arrow-left'></i> " . T_("YOUR_SETTINGS") . "</a></div>";

		end_frame();
	}
}

/////////////////////// CHANGE PASSWORD ////////////////

if ($action == "changepw") {

	if ($do == "newpassword") {

		$chpassword = (string) ($_POST['chpassword'] ?? '');
		$passagain  = (string) ($_POST['passagain'] ?? '');
		$message = '';

		if ($chpassword === '' || $passagain === '')
			$message = tt_t("PASS_EMPTY", "You must enter something!");
		elseif (strlen($chpassword) < 6)
			$message = T_("PASS_TOO_SHORT");
		elseif ($chpassword != $passagain)
			$message = T_("PASSWORDS_NOT_MATCH");

		begin_frame(T_("CHANGE_YOUR_PASS"));
		tt_account_menu("password");

		if (!$message) {
			$secret = mksecret();
			SQL_Query_exec("UPDATE users SET password = " . sqlesc(passhash($chpassword)) . ", secret = " . sqlesc($secret) . " WHERE id = " . (int) $CURUSER["id"]);
			echo "<div class='tt-notice is-success'><i class='fa-solid fa-circle-check'></i><div class='tt-notice-body'><b>" . T_("PASSWORD_CHANGED_OK") . "</b></div></div>";
			logoutcookie();
		} else {
			echo "<div class='tt-notice is-danger'><i class='fa-solid fa-circle-exclamation'></i><div class='tt-notice-body'><b>" . $message . "</b></div></div>";
			echo "<div class='tt-row'><a class='tt-btn' href='account.php?action=changepw'><i class='fa-solid fa-arrow-left'></i> " . T_("CHANGE_PASS") . "</a></div>";
		}

		end_frame();
		stdfoot();
		die();
	}

	begin_frame(T_("CHANGE_YOUR_PASS"));
	tt_account_menu("password");
	?>
	<form method="post" action="account.php?action=changepw" class="tt-form tt-narrow">
	<input type="hidden" name="do" value="newpassword" />
	<div class="tt-card">
		<div class="tt-card-head"><i class="fa-solid fa-key"></i><?php echo T_("CHANGE_YOUR_PASS"); ?></div>
		<div class="tt-field">
			<label for="pw1"><i class="fa-solid fa-lock"></i><?php echo T_("NEW_PASSWORD"); ?></label>
			<div class="tt-field-control"><input type="password" id="pw1" name="chpassword" minlength="6" autocomplete="new-password" required /></div>
		</div>
		<div class="tt-field">
			<label for="pw2"><i class="fa-solid fa-lock"></i><?php echo T_("REPEAT"); ?></label>
			<div class="tt-field-control"><input type="password" id="pw2" name="passagain" minlength="6" autocomplete="new-password" required /></div>
		</div>
		<div class="tt-form-actions">
			<button type="submit" class="tt-btn tt-btn-primary"><i class="fa-solid fa-floppy-disk"></i> <?php echo T_("SUBMIT"); ?></button>
			<button type="reset" class="tt-btn"><i class="fa-solid fa-rotate-left"></i> <?php echo T_("REVERT"); ?></button>
		</div>
	</div>
	</form>
	<?php
	end_frame();
}

stdfoot();
?>
