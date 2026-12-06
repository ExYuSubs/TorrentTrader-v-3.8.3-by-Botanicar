<?php
#================================#
#       TorrentTrader 3.8.3      #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#
#
#  Changes (18.11.2026):
#   - flaticon icons, images/plus.gif and <font> tags -> Font Awesome / <span> (no font sizes in code)
#   - overview page: clear boxes with icons and counters, texts through T_()
#   - message IDs from forms are cast to (int) in UPDATE / DELETE queries
#   - templates: "To" field showed the literal text '".T_("WHO_CARES")."' - fixed
#   - read() toggles the message and the +/- icon (works with Font Awesome)
#
#  Changes (18.11.2026, Font Awesome round 2):
#   - account menu from tt_account_menu() (same menu on all account pages)
#   - overview styles moved from this file to themes/default/ui.css (theme colours)
#
#  Changes (01.12.2026):
#   - own length limit for private messages: $site_config['PM_MAX_BODY'] in
#     config.php (characters; without it the old floodsize value is used,
#     like before). Same idea as FORUM_MAX_BODY for the forum.
#   - the limit counts the real characters of the message (before it counted the
#     escaped SQL text, so quotes and new lines counted double)
#   - compose: live counter "123 / 2000" under the editor, typing stops at the
#     limit, a too long message is not sent (staff with Admin CP access has no
#     limit, as before)
#
#  Changes (06.12.2026):
#   - flood protection fixed: members got "EXCEDED_LIMIT MESSAGES_IN MINUTES."
#     already on their first message. config.php has no floodlimit / floodtime,
#     so the limit was 0 and every member who had sent one message recently
#     was stopped. Now: PM_FLOOD_LIMIT messages in PM_FLOOD_TIME minutes from
#     config.php (old floodlimit / floodtime still work), defaults 10 in 5
#   - only really sent messages count (drafts and templates do not), saving a
#     draft or a template is never stopped by the flood protection
#   - readable error text with the numbers (tt_t, English fallback)
#
require_once("backend/functions.php");
require_once("includes/mailbox-functions.php");
dbconn(false);
loggedinonly();

	//==| Account menu (tt_account_menu() in backend/functions.php)
	function navmenu()
	{
		tt_account_menu("mailbox");
	}

	//==| Length limit of a private message (config.php: PM_MAX_BODY, characters)
	$pmMax = max(100, (int) tt_cfg('PM_MAX_BODY', (int) ($site_config['floodsize'] ?? 5000)));
	$pmNoLimit = (($CURUSER["control_panel"] ?? 'no') === "yes");   // staff: no limit (as before)

	//==| Flood protection: at most PM_FLOOD_LIMIT messages in PM_FLOOD_TIME minutes (config.php)
	//    (old names floodlimit / floodtime are used when the new ones are not set; 0 or missing = default)
	$pmFloodLimit = (int) tt_cfg('PM_FLOOD_LIMIT', (int) ($site_config['floodlimit'] ?? 0));
	if ($pmFloodLimit <= 0)
		$pmFloodLimit = 10;
	$pmFloodTime = (int) tt_cfg('PM_FLOOD_TIME', (int) ($site_config['floodtime'] ?? 0));
	if ($pmFloodTime <= 0)
		$pmFloodTime = 5;

	$readme = add_get('read') . '=';
	$unread = false;

	if (isset($_REQUEST['compose'])); // This blocks everything until done...

	if (isset($_GET['inbox'])) {
		$pagename = T_("INBOX");
		$tablefmt = "&nbsp;,Sender,Subject,Date";
		$where = "`receiver` = $CURUSER[id] AND `location` IN ('in','both')";
		$type = "Mail";
	} elseif (isset($_GET['outbox'])) {
		$pagename = T_("OUTBOX");
		$tablefmt = "&nbsp;,Sent_to,Subject,Date";
		$where = "`sender` = $CURUSER[id] AND `location` IN ('out','both')";
		$type = "Mail";
	} elseif (isset($_GET['draft'])) {
		$pagename = T_("DRAFT");
		$tablefmt = "&nbsp;,Sent_to,Subject,Date";
		$where = "`sender` = $CURUSER[id] AND `location` = 'draft'";
		$type = "Mail";
	} elseif (isset($_GET['templates'])) {
		$pagename = T_("TEMPLATES");
		$tablefmt = "&nbsp;,Subject,Date";
		$where = "`sender` = $CURUSER[id] AND `location` = 'template'";
		$type = "Mail";
	} else {
		$pagename = T_("OVERVIEW_MESSAGES");
		$type = "Overview";
	}

	//****** Send a message, or save after editing ******
	if (isset($_POST['send']) || isset($_POST['draft']) || isset($_POST['template'])) {
		if (!isset($_POST['template']) && !isset($_POST['change']) && (!isset($_POST['userid']) || !is_valid_id(($_POST['userid'] ?? null))))
			$error = "Unknown recipient";
		else {
			$sendto = (int) (@($_POST['template'] ?? null) ? $CURUSER['id'] : @($_REQUEST['userid'] ?? null));
			if (isset($_POST['usetemplate']) && is_valid_id(($_POST['usetemplate'] ?? null))) {
				$res = SQL_Query_exec("SELECT * FROM messages WHERE `id` = $_POST[usetemplate] AND `location` = 'template' LIMIT 1");
				$arr = mysqli_fetch_array($res);
				$subject = $arr['subject'] . (@($_POST['oldsubject'] ?? null) ? " (was " . ($_POST['oldsubject'] ?? null) . ")" : "");
				$msgRaw = (string) $arr['msg'];
				$msg = sqlesc($arr['msg']);
			} else {
				$subject = @($_POST['subject'] ?? null);
				$msgRaw = (string) ($_POST['msg'] ?? '');
				$msg = sqlesc(@($_POST['msg'] ?? null));
			}
			//==| length limit (real characters, staff has no limit)
			if (!$pmNoLimit && mb_strlen(str_replace("\r\n", "\n", $msgRaw)) > $pmMax)
				show_error_msg(T_("ERROR"), T_("MESSAGE_IS_TOO_LONG") . " (" . number_format(mb_strlen(str_replace("\r\n", "\n", $msgRaw))) . " / " . number_format($pmMax) . ")", 1);
			if ($msg) {
				$subject = sqlesc($subject);
				if ((isset($_POST['draft']) || isset($_POST['template'])) && isset($_POST['msgid']))
					SQL_Query_exec("UPDATE messages SET `subject` = $subject, `msg` = $msg WHERE `id` = " . (int) $_POST['msgid'] . " AND `sender` = $CURUSER[id]") or die("arghh");
				else {
					$to = (@($_POST['draft'] ?? null) ? 'draft' : (@($_POST['template'] ?? null) ? 'template' : (@($_POST['save'] ?? null) ? 'both' : 'in')));
					$status = (@($_POST['send'] ?? null) ? 'yes' : 'no');
					
					//=== Antiflood (only when a message is really sent; staff has no limit) ===//
						// (length limit is checked above with PM_MAX_BODY)
						if ($status === 'yes' && !$pmNoLimit) {
							$res = SQL_Query_exec("SELECT COUNT(*) FROM `messages` WHERE sender = " . (int) $CURUSER['id'] . " AND `location` IN ('in','both','out') AND added > '" . get_date_time(gmtime() - ($pmFloodTime * 60)) . "'");
							$row = $res ? mysqli_fetch_row($res) : array(0);
							if ((int) $row[0] >= $pmFloodLimit)
								show_error_msg(T_("ERROR"), htmlspecialchars(sprintf(tt_t("PM_FLOOD", "You can send at most %d messages in %d minutes. Please wait a few minutes and try again."), $pmFloodLimit, $pmFloodTime)), 1);
						}
					//=== End Antiflood ===//
					
					//===| Start Blocked Users |===//
					$blocked = SQL_Query_exec("SELECT id FROM blocked WHERE userid=$sendto AND blockid=$CURUSER[id]");
					$show = $blocked ? mysqli_num_rows($blocked) : 0;
					if ($show != 0 && $CURUSER["control_panel"] != "yes")
						show_error_msg(T_("ERROR"), "<div style='margin-top:10px; margin-bottom:10px' align='center'><span style='color:#FF2000'><b>".T_("CANNOT_SEND_TO_THIS_MEMBER")."</b></span></div>", 1);
					//===| End Blocked Users |===//

					//===| Start Shout Condition |===//
					$days = $site_config['WAIT_TO_SHOUT'];
					$ages = get_date_time(gmtime() - $days);
					if($ages < $CURUSER["added"])
						show_error_msg(T_("ERROR"), "<div style='margin-top:10px; margin-bottom:10px' align='center'>".T_("POSTING_DISABLED")."</div>", 1);
					//===| End Shout Condition |===//

					//===| Start PMs Banned |===//
					if($CURUSER["pmbanned"] != 'no')
						show_error_msg(T_("ERROR"), "<div style='margin-top:10px; margin-bottom:10px' align='center'>".T_("MESSAGES_DISABLED")."</div>", 1);
					//===| End PMs Banned |===//
					
					SQL_Query_exec("INSERT INTO `messages` (`sender`, `receiver`, `added`, `subject`, `msg`, `unread`, `location`) VALUES ('$CURUSER[id]', '$sendto', '" . get_date_time() . "', $subject, $msg, '$status', '$to')") or die("Aargh!");
					
					//email notif
					$res = SQL_Query_exec("SELECT id, username, acceptpms, notifs, email FROM users WHERE id='$sendto'");
					$user = mysqli_fetch_assoc($res);
					
					if (strpos($user['notifs'], '[pm]') !== false) {
						$cusername = $CURUSER["username"];
						
						$body = "".T_("RECEIVED_PM_FROM")." " . $cusername . "\n\n".T_("USE_URL_BELOW").".\n\n    " . $site_config['SITEURL'] . "/mailbox.php\n\n" . $site_config['SITENAME'] . "";
						
						sendmail($user["email"], "".T_("RECEIVED_PM_FROM")." $cusername", $body, "".T_("FROM").": $site_config[SITEEMAIL]", "-f$site_config[SITEEMAIL]");
					}
					//end email notif
					
					if (isset($_POST['msgid']))
						SQL_Query_exec("DELETE FROM messages WHERE `location` = 'draft' AND `sender` = $CURUSER[id] AND `id` = " . (int) $_POST['msgid']) or die("arghh");
				}
				if (isset($_POST['send'])) {
					$sendtoname = isset($user['username']) ? htmlspecialchars($user['username']) : '';
					$info = "".T_("MESSAGE_SENT_OK")."" . (@($_POST['save'] ?? null) ? ", ".T_("A_COPY_HAS_SAVED")."" : "");
					$show_send_redirect = true;
				} else
					$info = "".T_("MESSAGE_SAVED_OK")."";
			} else
				$error = "".T_("UNABLE_SEND_MESSAGE")."";
		}
	}

	//****** Delete a message ******
	if (isset($_POST['remove']) && (isset($_POST['msgs']) || is_array(($_POST['remove'] ?? null)))) {
		$tmp = array();
		if (is_array(($_POST['remove'] ?? null)))
			$tmp[] = key(($_POST['remove'] ?? null));
		else
			foreach (($_POST['msgs'] ?? null) as $key => $value)
				if (is_valid_id($key))
					$tmp[] = $key;
		$msgs = implode(', ', $tmp);
		if ($msgs) {
			if (isset($_GET['inbox'])) {
				SQL_Query_exec("DELETE FROM messages WHERE `location` = 'in' AND `receiver` = $CURUSER[id] AND `id` IN ($msgs)");
				SQL_Query_exec("UPDATE messages SET `location` = 'out' WHERE `location` = 'both' AND `receiver` = $CURUSER[id] AND `id` IN ($msgs)");
			} else {
				if (isset($_GET['outbox']))
					SQL_Query_exec("UPDATE messages SET `location` = 'in' WHERE `location` = 'both' AND `sender` = $CURUSER[id] AND `id` IN ($msgs)");
				SQL_Query_exec("DELETE FROM messages WHERE `location` IN ('out', 'draft', 'template') AND `sender` = $CURUSER[id] AND `id` IN ($msgs)");
			}
			$info = count($tmp ?? []) . " " . P_("message", count($tmp ?? [])) . " deleted";
		} else
			$error = "".T_("NO_MESSAGES_TO_DELETE")."";
	}

	//****** Mark a message as read - only if you're the recipient ******
	if (isset($_POST['mark']) && (isset($_POST['msgs']) || is_array(($_POST['mark'] ?? null)))) {
		$tmp = array();
		if (is_array(($_POST['mark'] ?? null)))
			$tmp[] = key(($_POST['mark'] ?? null));
		else
			foreach (($_POST['msgs'] ?? null) as $key => $value)
				if (is_valid_id($key))
					$tmp[] = $key;
		$msgs = implode(', ', $tmp);
		if ($msgs) {
			SQL_Query_exec("UPDATE messages SET `unread` = 'no' WHERE `id` IN ($msgs) AND `receiver` = $CURUSER[id]");
			$info = count($tmp ?? []) . " " . P_("message", count($tmp ?? [])) . " marked as read";
		} else
			$error = "".T_("NO_MESSAGES_MARKED_AS_READ")."";
	}

	//****** After sending: message + automatic return to the mailbox ******
	if (!empty($show_send_redirect)) {
		$sent_msg = sprintf(tt_t("PM_SENT_TO", "Your message to %s has been sent."), "<b>" . ($sendtoname !== '' ? $sendtoname : '?') . "</b>");
		if (!empty($_POST['save']))
			$sent_msg .= "<br />" . tt_t("PM_COPY_SAVED", "A copy has been saved in your outbox.");
		tt_redirect("mailbox.php", $sent_msg, "success");
	}

stdhead($pagename, false);

	if (isset($_REQUEST['compose'])) 
{

if ($CURUSER['can_pp'] == 'no')
{
    show_error_msg(T_('ERROR'), "<div class='forumInfo'>". T_('NO_PM_WRITE') ."</div>", 1);
}
else
		begin_frame(T_("COMPOSE"));
		navmenu();

		$userid = @($_REQUEST['id'] ?? null);
		$subject = '';
		$msg = '';
		$to = '';
		$hidden = '';
		$output = '';
		$reply = false;
		$sreplay = T_("REPLY");	//--| Added by M-Jay

		if (is_array(($_REQUEST['compose'] ?? null)))	// In reply or followup to another msg
		{
			$msgid = key(($_REQUEST['compose'] ?? null));
			if (is_valid_id($msgid)) {
				$res = SQL_Query_exec("SELECT * FROM `messages` WHERE `id` = $msgid AND '$CURUSER[id]' IN (`sender`,`receiver`) LIMIT 1");
				if ($arr = mysqli_fetch_assoc($res)) {
					$subject = htmlspecialchars($arr['subject']);
					$msg .= htmlspecialchars($arr['msg']);
					//if (current(($_REQUEST['compose'] ?? null)) == 'Reply') {	//--| Canceled by M-Jay
					if (current(($_REQUEST['compose'] ?? null)) == $sreplay) {	//--| Added by M-Jay
						if ($arr['unread'] == 'yes' && $arr['receiver'] == $CURUSER['id'])
							SQL_Query_exec("UPDATE messages SET `unread` = 'no' WHERE `id` = $arr[id]");
						$reply = true;
						$userid = $arr['sender'];
						if (substr($arr['subject'], 0, 4) != 'Re: ')
							$subject = "Re: $subject";
					} else
						$userid = $arr['receiver'];
					$hidden .= "<input type='hidden' name='msgid' value='$msgid' />";
				}
			}
		}

		if (isset($_GET['templates']))
			$to = T_("WHO_CARES");
		elseif (is_valid_id($userid)) {
			$where = null;
			if ($CURUSER["view_users"] == "no" && $userid != $CURUSER["id"])
				$where = "AND acceptpms = 'yes'";
			
			# Allow users to PM themself's, Privacy is determined on acceptpms - (From All or Staff Only).   
			$res = SQL_Query_exec("SELECT username FROM users WHERE id = $userid AND status = 'confirmed' AND enabled = 'yes' $where");
			$row = mysqli_fetch_assoc($res);
			
			if (!$row) {
				print("".T_("NOT_PERMISSION_OR_NOT_EXIST")."");
				end_frame();
				stdfoot();
				die;
			}
			
			$to = class_user($row["username"]);
			$hidden .= "<input type='hidden' name='userid' value='$userid' />";
			if ($to == $CURUSER["username"])
				$to = "<span style='color:red'>".T_("TO_YOURSELF")."</span>";
			$to = "<b>$to</b>";
		} else {
			$where = null;
			if ($CURUSER["view_users"] == "no")
				$where = "AND acceptpms = 'yes'";
			
			# Don't display yourself, Privacy is determined on acceptpms - (From All or Staff Only). 
			$res = SQL_Query_exec("SELECT id, username FROM users WHERE id != $CURUSER[id] AND enabled = 'yes' AND status = 'confirmed' $where ORDER BY username");
			
			if (mysqli_num_rows($res)) {
				$to = "<select name='userid'>\n";
				while ($arr = mysqli_fetch_assoc($res))
					$to .= "<option value='$arr[id]'>$arr[username]</option>\n";
				$to .= "</select>\n";
			}
		}
		if (isset($_GET['id']) && !$to)
			print T_("INVALID_USER_ID");
		elseif (!isset($_GET['id']) && !$to)
			print T_("NO_FRIENDS");
		else {
			/******** compose frame ********/
			
			begin_form(rem_get('compose'), 'name="compose"');
			if ($subject)
				$hidden .= "<input type='hidden' name='oldsubject' value='$subject' />";
			if ($hidden)
				print($hidden);
			echo "<table border='0' align='center' cellpadding='5' cellspacing='5' class='table table-bordered'>";
			if (!isset($_GET['templates'])) {
				tr2("<span style='color:red'><i class='fa-solid fa-user'></i> " . T_("MESSAGE_TO") . ":</span>&nbsp;&nbsp;", $to, 1);
				$res = SQL_Query_exec("SELECT * FROM `messages` WHERE `sender` = $CURUSER[id] AND `location` = 'template' ORDER BY `subject`");
				if (mysqli_num_rows($res)) {
					$tmp = "<div style='margin-top:7px'><select name='usetemplate' onchange='toggleTemplate(this);' style='width:350px'>\n<option name='0'>---</option>\n";
					while ($arr = mysqli_fetch_assoc($res))
						$tmp .= "<option value='$arr[id]'>$arr[subject]</option>\n";
					$tmp .= "</select></div>\n";
					tr2("<i class='fa-solid fa-clipboard-list'></i> ".T_("TEMPLATE").":&nbsp;&nbsp;", $tmp, 1);
				}
			}
			tr2("<span style='color:red'><i class='fa-solid fa-heading'></i> " . T_("SUBJECT") . ":</span>&nbsp;&nbsp;", "<div style='margin-top:7px'><input name='subject' type='text' class='btnHuge' value='$subject' size='45' /></div>", 1);
			require_once("backend/bbcode.php");
			echo "</table>";
			print textbbcode("compose", "msg", "$msg");
			//==| live counter under the editor (works with the plain text box and with SCEditor)
			echo "<div class='pm-count' id='pmCount' style='text-align:right;font-size:12px;opacity:.8;margin:6px 4px 0'><i class='fa-regular fa-keyboard'></i> <span>0</span>" . ($pmNoLimit ? "" : " / " . number_format($pmMax)) . "</div>";
			?>
<script>
(function () {
	var max = <?php echo $pmNoLimit ? 0 : (int) $pmMax; ?>;
	var form = document.forms['compose']; if (!form) return;
	var ta = form.querySelector('textarea[name=msg]'), box = document.getElementById('pmCount');
	if (!ta || !box) return;
	var num = box.querySelector('span');
	if (max) ta.maxLength = max;
	function ed() { return (window.sceditor && sceditor.instance) ? sceditor.instance(ta) : null; }
	function len() { var e = ed(); var v = e ? e.val() : ta.value; return v.replace(/\r\n/g, '\n').length; }
	function upd() {
		var n = len(); num.textContent = n.toLocaleString();
		var over = max && n > max;
		box.style.color = over ? '#ff6b6b' : (max && n > max * 0.9 ? '#f0b35a' : '');
		box.style.fontWeight = over ? '700' : '';
		return !over;
	}
	ta.addEventListener('input', upd);
	setTimeout(function () { var e = ed(); if (e) e.bind('valuechanged keyup nodechanged', upd); upd(); }, 300);
	form.addEventListener('submit', function (e) {
		if (!upd()) { e.preventDefault(); box.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
	});
	upd();
})();
</script>
<?php
			echo "<table border='0' align='center' cellpadding='5' cellspacing='5' class='table table-bordered'>";
			
			if (!isset($_GET['templates']))
			$output .= "<input type='submit' name='send' class='btn btn-success' value='".T_("SEND")."' />&nbsp;<label>&nbsp;<input type='checkbox' name='save' checked='checked' /> ".T_("SAVE_COPY_IN_OUTBOX")."</label>&nbsp;&nbsp;&nbsp;&nbsp;<input type='submit' class='btn btn-primary' name='draft' value='".T_("SAVE_DRAFT")."' />&nbsp;";
			tr2($output . "<input type='submit' class='btn btn-info' name='template' value='".T_("SAVE_TEMPLATE")."' />");
			echo "</table>";
			end_form();
			end_frame();
			stdfoot();
			die;
		}
		end_frame();
	}

	begin_frame($pagename);
	navmenu();


	if ($type == "Overview")
	{
		$res = SQL_Query_exec("SELECT COUNT(*), COUNT(`unread` = 'yes') FROM messages WHERE `receiver` = $CURUSER[id] AND `location` IN ('in','both')");
		$res = SQL_Query_exec("SELECT COUNT(*) FROM messages WHERE receiver=" . $CURUSER["id"] . " AND `location` IN ('in','both')");
		$inbox = mysqli_result($res, 0);
		$res = SQL_Query_exec("SELECT COUNT(*) FROM messages WHERE `receiver` = " . $CURUSER["id"] . " AND `location` IN ('in','both') AND `unread` = 'yes'");
		$unread = mysqli_result($res, 0);
		$res = SQL_Query_exec("SELECT COUNT(*) FROM messages WHERE `sender` = " . $CURUSER["id"] . " AND `location` IN ('out','both')");
		$outbox = mysqli_result($res, 0);
		$res = SQL_Query_exec("SELECT COUNT(*) FROM messages WHERE `sender` = " . $CURUSER["id"] . " AND `location` = 'draft'");
		$draft = mysqli_result($res, 0);
		$res = SQL_Query_exec("SELECT COUNT(*) FROM messages WHERE `sender` = " . $CURUSER["id"] . " AND `location` = 'template'");
		$template = mysqli_result($res, 0);
		
		
		
		//==| Overview: one box per folder with icon, counter and link
		$mbBox = static function ($href, $icon, $label, $count, $extra = '') {
			return "<a class='mb-box' href='$href'><i class='$icon'></i><span class='mb-label'>$label</span>"
				. "<span class='mb-count'>" . (int) $count . "</span>$extra</a>";
		};
		// look of the boxes: section 15 in themes/default/ui.css
		echo "<div class='mb-compose'><a href='mailbox.php?compose' class='btn btn-success'><i class='fa-solid fa-pen-to-square'></i> " . tt_t("SEND_PM", "Send a message") . "</a></div>";
		echo "<div class='mb-grid'>"
			. $mbBox("mailbox.php?inbox", "fa-solid fa-inbox", T_("INBOX"), $inbox, $unread ? "<span class='mb-new' title='" . T_("UNREADX") . "'>" . (int) $unread . "</span>" : "")
			. $mbBox("mailbox.php?outbox", "fa-solid fa-paper-plane", T_("OUTBOX"), $outbox)
			. $mbBox("mailbox.php?draft", "fa-solid fa-file-pen", T_("DRAFT"), $draft)
			. $mbBox("mailbox.php?templates", "fa-solid fa-clipboard-list", T_("TEMPLATES"), $template)
			. "</div>";


	}
	elseif ($type == "Mail")
	{
		$order = order("added,sender,receiver,subject", "added", true);
		$res = SQL_Query_exec("SELECT COUNT(*) FROM messages WHERE $where");
		$count = mysqli_result($res, 0);
		list($pagertop, $pagerbottom, $limit) = pager2(20, $count);
		
		if ($count >= 20) { print($pagertop); }

		begin_form();

		$show_person = !isset($_GET['templates']);
		$colcount = $show_person ? 4 : 3;

		echo "<table border='0' align='center' class='table table-bordered2' width='100%' cellpadding='5' cellspacing='5'>";
		echo "<tr>";
		echo "<td class='css' width='40'><input type='checkbox' onclick='toggleChecked(this.checked);this.form.remove.disabled=true;' /></td>";
		if ($show_person)
			echo "<td class='css'>" . (isset($_GET['inbox']) ? T_("SENDER") : T_("SENT_TO")) . "</td>";
		echo "<td class='css'>".T_("SUBJECT")."</td>";
		echo "<td class='css-right'>".T_("DATE_ADDED")."</td>";
		echo "</tr>";

		$res = SQL_Query_exec("SELECT * FROM messages WHERE $where $order $limit");
		while ($arr = mysqli_fetch_assoc($res)) {
			$userid = 0;
			$reading = false;
			
			if ($arr["sender"] == $CURUSER['id'])
				$sender = "<span style='color:red'>".T_("YOURSELF")."</span>";
			elseif (is_valid_id($arr["sender"])) {
				$res2 = SQL_Query_exec("SELECT username FROM users WHERE `id` = $arr[sender]");
				$arr2 = mysqli_fetch_assoc($res2);
				$sender = "<a href='account-details.php?id=$arr[sender]'>" . (class_user($arr2["username"]) ? class_user($arr2["username"]) : "[".T_("DELETED")."]") . "</a>";
			} else
				$sender = "<span style='color:#DF11DF'><i class='fa-solid fa-robot'></i> System</span>";
			
			if ($arr["receiver"] == $CURUSER['id'])
				$sentto = "<span style='color:red'>".T_("TO_YOURSELF")."</span>";
			elseif (is_valid_id($arr["receiver"])) {
				$res2 = SQL_Query_exec("SELECT username FROM users WHERE `id` = $arr[receiver]");
				$arr2 = mysqli_fetch_assoc($res2);
				$sentto = "<a href='account-details.php?id=$arr[receiver]'>" . (class_user($arr2["username"]) ? class_user($arr2["username"]) : "[".T_("DELETED")."]") . "</a>";
			} else
				$sentto = "<span style='color:#DF11DF'><i class='fa-solid fa-robot'></i> System</span>";
			
			$subject = ($arr['subject'] ? htmlspecialchars($arr['subject']) : "".T_("NO_SUBJECT")."");
			$person = isset($_GET['inbox']) ? $sender : $sentto;
			
			if (@($_GET['read'] ?? null) == $arr['id']) {
				$reading = true;
				if (isset($_GET['inbox']) && $arr["unread"] == "yes")
					SQL_Query_exec("UPDATE messages SET `unread` = 'no' WHERE `id` = $arr[id] AND `receiver` = $CURUSER[id]");
			}
			$isNew = ($arr["unread"] == "yes");   // unread messages are shown in bold (<b>)
			if ($isNew)
				$unread = true;
			$b1 = $isNew ? "<b>" : "";
			$b2 = $isNew ? "</b>" : "";
			
			$date = ("" . date("j M. Y | H:i", utc_to_tz_time($arr['added'])) . "");
			
			echo "<tr>";
			echo "<td class='css'>&nbsp;<input type='checkbox' name='msgs[$arr[id]]' " . ($reading ? "checked='checked'" : "") . " onclick='this.form.remove.disabled=true;' /></td>";
			if ($show_person)
				echo "<td class='css'>$b1$person$b2</td>";
			echo "<td class='css'><a href='javascript:read($arr[id]);'><i class='fa-regular fa-square-plus read' id='img_$arr[id]'></i></a>&nbsp;<a href='javascript:read($arr[id]);'>" . ($isNew ? "<i class='fa-solid fa-envelope' style='color:#f59e0b'></i> " : "<i class='fa-regular fa-envelope-open'></i> ") . "$b1$subject$b2</a></td>";
			echo "<td class='css-right'>$b1$date$b2</td>";
			echo "</tr>";
			
			$display = "<div style='margin-top:10px; margin-bottom:10px'>" . format_comment($arr['msg']) . "<br /><br />";
			if (isset($_GET['inbox']) && is_valid_id($arr["sender"]))
				$display .= "<input type='submit' class='btn btn-success' name='compose[$arr[id]]' value='".T_("REPLY")."' />&nbsp;\n";
			elseif (isset($_GET['draft']) || isset($_GET['templates']))
				$display .= "<input type='submit' class='btn btn-warning' name='compose[$arr[id]]' value='".T_("EDIT")."' />&nbsp;";
			if (isset($_GET['inbox']) && $arr['unread'] == 'yes')
				$display .= "<input type='submit' class='btn btn-primary' name='mark[$arr[id]]' value='".T_("MARK_AS_READ")."' />&nbsp;\n";
			$display .= "<input type='submit' class='btn btn-danger' name='remove[$arr[id]]' value='".T_("DELETE")."' />\n";
			$display .= "</div>";
			echo "<tr id='msg_$arr[id]' style='display:none;'><td class='css' colspan='$colcount' style='padding:0 7px 0 7px'>$display</td></tr>";
		}
		
		echo "</table>";
		
		?>
<script>
/* Shows / hides a message and switches the +/- icon (Font Awesome) */
function read(id) {
	var row = document.getElementById('msg_' + id), ico = document.getElementById('img_' + id);
	if (!row) return;
	var open = row.style.display === 'none';
	row.style.display = open ? '' : 'none';
	if (ico) { ico.classList.toggle('fa-square-plus', !open); ico.classList.toggle('fa-square-minus', open); }
}
</script>
<?php
		$buttons = "<br><div style='margin-left:7px; margin-bottom:7px'><input type='button' class='btn btn-danger' value='".T_("DELETE_SELECTED")."' onclick='this.form.remove.disabled=!this.form.remove.disabled;' />";
		$buttons .= "<input type='submit' class='btn btn-success' name='remove' value='".T_("_CONFIRM")."' disabled='disabled' />";
		if (isset($_GET['inbox']) && $unread)
			$buttons .= "&nbsp; &nbsp;<input type='button' value='".T_("MARK_SELECTED_AS_READ")."' onclick='this.form.mark.disabled=!this.form.mark.disabled;' /><input type='submit' name='mark' value='".T_("_CONFIRM")."' disabled='disabled' /></div>";
		if (isset($_GET['templates']))
			$buttons .= "&nbsp;<input type='submit' name='compose' value='".T_("CREATE_NEW_TEMPLATE")."' />";
		print($buttons);
		
		end_form();
		
		if ($count >= 20) { print($pagerbottom); }
	}
	end_frame();
stdfoot();
?>