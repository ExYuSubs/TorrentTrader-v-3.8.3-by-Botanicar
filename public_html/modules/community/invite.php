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
#  Changes (18.11.2026):
#   - e-mail address is escaped in every SQL query (was used raw -> SQL injection)
#   - no "undefined" warnings ($_GET["take"], $message) on PHP 8.5
#   - after a successful retry of the INSERT the page no longer shows a database error
#   - texts through T_() (language file), Font Awesome icons, no <font> tags
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

if (!$site_config["INVITEONLY"] && !$site_config["ENABLEINVITES"]) {
	show_error_msg(T_("INVITES_DISABLED"), T_("INVITES_DISABLED_MSG"), 1);
}

$users = get_row_count("users", "WHERE enabled = 'yes'");

if ($users >= $site_config["maxusers_invites"]) {
	show_error_msg(T_("ERROR"), sprintf(tt_t("INVITE_LIMIT_REACHED", "Sorry, the current user account limit (%s) has been reached. Inactive accounts are pruned all the time, please check back again later."), number_format($site_config["maxusers_invites"])), 1);
}

if ((int) $CURUSER["invites"] == 0) {
	show_error_msg(T_("YOU_HAVE_NO_INVITES"), T_("YOU_HAVE_NO_INVITES_MSG"), 1);
}

if (!empty($_GET["take"])) {
	$email = trim((string) ($_POST["email"] ?? ""));
	if (!validemail($email))
		show_error_msg(T_("ERROR"), T_("INVALID_EMAIL_ADDRESS"), 1);

	$message = "";

	//==| Is the e-mail address or its domain banned?
	$maildomain = substr($email, strpos($email, "@") + 1);
	$a = @mysqli_fetch_row(@SQL_Query_exec("SELECT COUNT(*) FROM email_bans WHERE mail_domain=" . sqlesc($email)));
	if ($a && $a[0] != 0)
		$message = sprintf(T_("EMAIL_ADDRESS_BANNED"), htmlspecialchars($email));

	$a = @mysqli_fetch_row(@SQL_Query_exec("SELECT COUNT(*) FROM email_bans WHERE mail_domain=" . sqlesc($maildomain)));
	if ($a && $a[0] != 0)
		$message = sprintf(T_("EMAIL_ADDRESS_BANNED"), htmlspecialchars($email));

	//==| Is the e-mail address already in use?
	if (get_row_count("users", "WHERE email=" . sqlesc($email)))
		$message = sprintf(T_("EMAIL_ADDRESS_INUSE"), htmlspecialchars($email));

	if ($message)
		show_error_msg(T_("ERROR"), $message, 1);

	$secret = mksecret();
	$username = "invite_" . mksecret(20);
	$ret = SQL_Query_exec("INSERT INTO users (username, secret, email, status, invited_by, added, stylesheet, language) VALUES (" .
		implode(",", array_map("sqlesc", array($username, $secret, $email, 'pending', $CURUSER["id"]))) . ",'" . get_date_time() . "', " . (int) $site_config["default_theme"] . ", " . (int) $site_config["default_language"] . ")");

	if (!$ret) {
		//==| If the generated username is somehow taken, keep trying
		while (mysqli_errno($GLOBALS["DBconnector"]) == 1062) {
			$username = "invite_" . mksecret(20);
			$ret = SQL_Query_exec("INSERT INTO users (username, secret, email, status, invited_by, added, stylesheet, uploaded, downloaded, language, invites) VALUES (" .
				implode(",", array_map("sqlesc", array($username, $secret, $email, 'pending', $CURUSER["id"]))) . ",'" . get_date_time() . "', " . (int) $site_config["default_theme"] . ", " . (float) ($site_config["new_member_upload_ratio"] ?? 0) . ", 0, " . (int) $site_config["default_language"] . ", " . (int) ($site_config["new_member_invites"] ?? 0) . ")");
			if ($ret)
				break;
		}
		if (!$ret)
			show_error_msg(T_("ERROR"), T_("DATABASE_ERROR"), 1);
	}

	$id = (int) mysqli_insert_id($GLOBALS["DBconnector"]);
	$invitees = trim($id . " " . ($CURUSER["invitees"] ?? ""));
	SQL_Query_exec("UPDATE users SET invites = invites - 1, invitees=" . sqlesc($invitees) . " WHERE id = " . (int) $CURUSER["id"]);

	$psecret = md5($secret);

	$mess = strip_tags((string) ($_POST["mess"] ?? ""));

	$body = <<<EOD
You have been invited to $site_config[SITENAME] by $CURUSER[username]. They have specified this address ($email) as your email.
If you do not know this person, please ignore this email. Please do not reply.

Message:
-------------------------------------------------------------------------------
$mess
-------------------------------------------------------------------------------

This is a private site and you must agree to the rules before you can enter:

$site_config[SITEURL]/rules.php
$site_config[SITEURL]/faq.php


To confirm your invitation, you have to follow this link:

$site_config[SITEURL]/account-signup.php?invite=$id&secret=$psecret

After you do this, you will be able to use your new account. If you fail to
do this, your account will be deleted within a few days. We urge you to read
the RULES and FAQ before you start using $site_config[SITENAME].
EOD;
	sendmail($email, "$site_config[SITENAME] user registration confirmation", $body, "", "-f$site_config[SITEEMAIL]");

	header("Refresh: 0; url=account-confirm-ok.php?type=invite&email=" . urlencode($email));
	die;
}

stdhead(T_("INVITE"));
begin_frame("<i class='fa-solid fa-envelope-open-text'></i> " . T_("INVITE"));
?>
<form method="post" action="invite.php?take=1">
<table border="0" cellspacing="0" cellpadding="6" align="center">
	<tr>
		<td colspan="2" align="center" style="padding-bottom:10px">
			<i class="fa-solid fa-ticket"></i> <?php echo sprintf(tt_t("INVITES_LEFT", "Invites left: %s"), "<b>" . (int) $CURUSER["invites"] . "</b>"); ?>
		</td>
	</tr>
	<tr valign="top">
		<td align="right"><b><i class="fa-solid fa-at"></i> <?php echo T_("EMAIL_ADDRESS"); ?>:</b></td>
		<td align="left">
			<input type="email" size="40" name="email" required="required" />
			<div style="opacity:.75; margin-top:4px; max-width:340px"><?php echo T_("EMAIL_ADDRESS_VALID_MSG"); ?></div>
		</td>
	</tr>
	<tr valign="top">
		<td align="right"><b><i class="fa-solid fa-comment"></i> <?php echo T_("MESSAGE"); ?>:</b></td>
		<td align="left"><textarea name="mess" rows="8" cols="70"></textarea></td>
	</tr>
	<tr>
		<td colspan="2" align="center"><button type="submit" class="btn btn-success"><i class="fa-solid fa-paper-plane"></i> <?php echo T_("SEND_AN_INVITE"); ?></button></td>
	</tr>
</table>
</form>
<?php
end_frame();
stdfoot();
?>
