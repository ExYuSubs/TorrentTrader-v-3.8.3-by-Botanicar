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
#   - PHP 8: $CURUSER[username] without quotes was a Fatal error -> $CURUSER["username"]
#   - new look: coloured bars with Font Awesome icons (ui.css), no <font> tags,
#     no "bold 14px Times New Roman" and no fixed colours in the code
#   - images/close.jpg and images/load.gif did not exist -> not needed any more
#   - the site announcement opened through js/announcement.js, js/preview.js and
#     clear_ann.php, which do not exist on this site. It now opens in place
#     (no JavaScript) and "Delete this announcement" is handled by this block
#     (the button posts to index.php, so no other page form is triggered)
#   - links to pages that do not exist (snatched, required, staffbox, donatebox)
#     are shown only when the page exists; the staff / donation bars are shown
#     only when their page exists (there is nothing to open otherwise)
#   - counters that need a missing table no longer break the page
#

if ($CURUSER)
{
	$uid  = (int) $CURUSER["id"];
	$name = htmlspecialchars($CURUSER["username"]);
	$staff = (($CURUSER["control_panel"] ?? "no") == "yes");

	// COUNT(*) helper: returns 0 when the table does not exist on this site
	$annCount = static function ($sql) {
		try {
			$res = SQL_Query_exec($sql);
			$row = $res ? mysqli_fetch_row($res) : null;
			return $row ? (int) $row[0] : 0;
		} catch (Throwable $e) {
			return 0;
		}
	};

	//==| "Delete this announcement" (form below posts back to the same page)
	if (($_POST["tt_ann_read"] ?? '') === "1") {
		SQL_Query_exec("UPDATE users SET announce_read = 'yes' WHERE id = $uid");
		$CURUSER["announce_read"] = "yes";
	}

	$hnr          = $annCount("SELECT COUNT(`hnr`) FROM `snatched` WHERE `uid` = $uid AND `hnr` = 'yes'");
	$num_reports  = $staff ? $annCount("SELECT COUNT(*) FROM reports WHERE dealtwith = '0'") : 0;
	$num_staffmsg = ($staff && tt_page_exists("staffbox")) ? $annCount("SELECT COUNT(*) FROM staffmessages WHERE answered = '0'") : 0;
	$num_donate   = ($staff && tt_page_exists("donatebox")) ? $annCount("SELECT COUNT(*) FROM donatemessages WHERE answered = '0'") : 0;
	$unreadmail   = $annCount("SELECT COUNT(*) FROM messages WHERE receiver = $uid AND unread = 'yes' AND location IN ('in','both')");

	$ann = null;
	if (($CURUSER["announce_read"] ?? "yes") == "no" && function_exists("announcement"))
		$ann = announcement();

	if ($ann || $hnr > 0 || $num_reports > 0 || $num_staffmsg > 0 || $num_donate > 0 || $unreadmail > 0)
	{
		// optional link: only when the page exists on this site
		$annLink = static function ($page, $text) {
			return tt_page_exists($page) ? "<a href='$page'>$text</a>" : $text;
		};

		// one bar: $href = null makes a bar without a link
		$annBar = static function ($href, $icon, $text, $type = '') {
			$cls  = "tt-ann-item" . ($type !== '' ? " is-$type" : "");
			$go   = "<span class='tt-ann-go'><i class='fa-solid fa-chevron-right'></i></span>";
			$body = "<i class='$icon'></i><span class='tt-ann-text'>$text</span>";
			return $href ? "<a class='$cls' href='$href'>$body$go</a>" : "<div class='$cls'>$body</div>";
		};

		begin_frame(T_("ANNOUNCEMENTS_BAR"));
		echo "<div class='tt-ann'>";

		//==| Hit and Run warning
		if ($hnr > 0) {
			echo $annBar(null, "fa-solid fa-person-running",
				"<b>$name</b>, " . T_("_YOU_HAVE") . " <span class='tt-badge tt-badge-danger tt-badge-count'>$hnr</span> "
				. ($hnr > 1 ? T_("RECORDINGS") : T_("RECORDING")) . " " . T_("FOR_HNR") . "! "
				. T_("VIEW_RECORDINGS_IN") . " " . $annLink("snatched.php", T_("YOUR_SNATCH_LIST")) . ".<br />"
				. T_("MUST_SEEDING_OR") . " " . $annLink("required.php", T_("TRADE_TO_DELETE")) . " "
				. ($hnr > 1 ? T_("THESE_RECORDINGS") : T_("THIS_RECORDING")) . ".");
		}

		//==| Reports waiting (staff)
		if ($num_reports > 0) {
			echo $annBar("admincp.php?action=reports&amp;do=view", "fa-solid fa-flag",
				"<b>$name</b>, $num_reports " . ($num_reports > 1 ? T_("REPORTS_ARE") : T_("REPORT_IS")) . " "
				. T_("WAITING_TO_BE_SOLVED") . ". " . T_("CLICK_TO_VIEW_REPORTS") . "!");
		}

		//==| Messages for the staff
		if ($num_staffmsg > 0) {
			echo $annBar("staffbox.php", "fa-solid fa-headset",
				"<b>$name</b>, $num_staffmsg " . ($num_staffmsg > 1 ? T_("MESSAGES_FOR_STAFF_ARE") : T_("MESSAGE_FOR_STAFF_IS")) . " "
				. T_("WAITING_ANSWER") . ". " . T_("CLICK_THIS_BAR_TO") . " " . ($num_staffmsg > 1 ? T_("READ_THEM") : T_("READ_IT")) . "!", "warning");
		}

		//==| Donation messages
		if ($num_donate > 0) {
			echo $annBar("donatebox.php", "fa-solid fa-hand-holding-heart",
				"<b>$name</b>, $num_donate " . ($num_donate > 1 ? T_("MSGS_FOR_DONATION_ARE") : T_("MSG_FOR_DONATION_IS")) . " "
				. T_("WAITING_TO_BE_SOLVED") . ". " . T_("CLICK_THIS_BAR_TO") . " " . ($num_donate > 1 ? T_("READ_THEM") : T_("READ_IT")) . "!", "warning");
		}

		//==| Unread private messages
		if ($unreadmail > 0) {
			echo $annBar("mailbox.php?inbox", "fa-solid fa-envelope",
				"<b>$name</b>, $unreadmail " . ($unreadmail > 1 ? T_("PRIVATE_MESSAGES_ARE") : T_("PRIVATE_MESSAGE_IS")) . " "
				. T_("WAITING_FOR_YOU") . ". " . T_("CLICK_THIS_BAR_TO") . " " . ($unreadmail > 1 ? T_("READ_THEM") : T_("READ_IT")) . "!", "info");
		}

		//==| Site announcement (opens in place)
		if ($ann) {
			$added = date("d-M-Y H:i", utc_to_tz_time($ann["added"]));
			?>
			<details class="tt-ann-item is-warning">
				<summary>
					<i class="fa-solid fa-bullhorn"></i>
					<span class="tt-ann-text"><b><?php echo $name; ?></b>, <?php echo T_("NEW_ANN_CLICK_TO_READ"); ?>!</span>
					<span class="tt-ann-go"><i class="fa-solid fa-chevron-down"></i></span>
				</summary>
				<div class="tt-ann-body">
					<div class="tt-ann-meta">
						<i class="fa-regular fa-calendar"></i> <?php echo T_("TITLE"); ?>: <b><?php echo htmlspecialchars($ann["subject"] ?? ''); ?></b>
						&middot; <?php echo T_("_CREATED_ON"); ?>: <?php echo $added; ?>
					</div>
					<div><?php echo format_comment($ann["message"] ?? ''); ?></div>
					<form method="post" action="index.php" class="tt-row tt-row-end tt-mt">
						<input type="hidden" name="tt_ann_read" value="1" />
						<button type="submit" class="tt-btn tt-btn-sm tt-btn-danger"><i class="fa-solid fa-xmark"></i> <?php echo T_("DELETE_THIS_ANN"); ?></button>
					</form>
				</div>
			</details>
			<?php
		}

		echo "</div>";
		end_frame();
	}
}
?>
