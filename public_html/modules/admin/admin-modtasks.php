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
#  Security / multi-language round (25.11.2026):
#   - CSRF: every action needs the csrf_token of the logged in staff member
#     (the forms on account-details.php get it automatically, see
#     tt_csrf_ob_filter() in backend/functions.php)
#   - rank check: staff can edit / warn / delete ONLY users of a LOWER class.
#     Before, a Moderator could change the e-mail and password of the Owner
#     (account takeover) and promote anybody to any class, even above himself.
#   - a new class must exist and must be lower than your own class
#   - avatar check: only http(s) addresses on public servers (SSRF: file://,
#     phar://, localhost and the internal network were possible before)
#   - new password: minimum length from config.php (ADMIN_PASSWORD_MIN_LENGTH)
#   - all phrases through T_() / tt_t() (English fallback, keys in languages/)
#
#  Changes (27.11.2026, download slots):
#   - edituser saves the download slots of the member from the staff form on
#     account-details.php: by the rules (NULL), no limit (0) or a fixed number;
#     only staff from class SLOTS_EDIT_CLASS (default 5), only when the slot
#     columns exist (sql/tracker_slots_x2_install.sql); the change is logged
#     and the member gets a PM
#

require_once("backend/functions.php");
dbconn();
loggedinonly();


if ($CURUSER["edit_users"] != "yes")
	show_error_msg(T_("ACCESS_DENIED"), T_("YOU_DONT_HAVE_EDIT_USER_PERM"), 1);

// Only POST, only with a valid token
if ($_SERVER['REQUEST_METHOD'] !== 'POST')
	show_error_msg(T_("ERROR"), T_("TASK_NOT_FOUND"), 1);
tt_csrf_require();

$action = is_string($_POST["action"] ?? null) ? $_POST["action"] : '';

if (!$action)
	show_error_msg(T_("ERROR"), T_("TASK_NOT_FOUND"), 1);

// Safe quoting helper (always a quoted string, see tt_sqlq() in functions.php)
$q = 'tt_sqlq';

/**
 * Loads the target user and stops if the current staff member may not touch him:
 * nobody can edit a user of the same or a higher class (except himself,
 * when $allowSelf is true).
 */
function modtasks_target($userid, $allowSelf = false) {
	global $CURUSER;
	$res = SQL_Query_exec("SELECT id, username, class, avatar, password FROM users WHERE id = " . (int)$userid);
	$cur = $res ? mysqli_fetch_assoc($res) : null;
	if (!$cur)
		show_error_msg(T_("EDITING_FAILED"), T_("INVALID_USERID"), 1);

	$isSelf = ((int)$cur["id"] === (int)$CURUSER["id"]);
	if ($isSelf && !$allowSelf)
		show_error_msg(T_("EDITING_FAILED"), tt_t("MODT_NOT_ON_YOURSELF", "You cannot do this to your own account."), 1);
	if (!$isSelf && (int)$cur["class"] >= (int)get_user_class())
		show_error_msg(T_("EDITING_FAILED"), tt_t("MODT_HIGHER_CLASS", "You cannot change a member of the same or a higher class than yours."), 1);
	return $cur;
}

// PHP 8.1+ makes mysqli throw exceptions on SQL errors, and PHP 8 throws
// TypeError/DivisionByZeroError etc. Without this catch you get a blank page.
// The real reason is shown to the admin and written to the PHP error log.
try {

if ($action == 'edituser') {
	$userid = (int)($_POST["userid"] ?? 0);

	if (!is_valid_id($userid))
		show_error_msg(T_("EDITING_FAILED"), T_("INVALID_USERID"), 1);

	// staff may edit their own profile here, but never a higher/equal class member
	$cur = modtasks_target($userid, true);
	$uc  = (int)$cur["class"];
	$isSelf = ($userid === (int)$CURUSER["id"]);

	$title       = $q($_POST["title"] ?? '');
	$signature   = $q($_POST["signature"] ?? '');
	$ip          = trim((string)($_POST["ip"] ?? ''));
	$modcomment  = $q($_POST["modcomment"] ?? '');
	$warned      = $q(($_POST["warned"] ?? '') === 'yes' ? 'yes' : 'no');
	$forumbanned = $q(($_POST["forumbanned"] ?? '') === 'yes' ? 'yes' : 'no');
	$enabled     = $q(($_POST["enabled"] ?? '') === 'no' ? 'no' : 'yes');
	$invites     = max(0, (int)($_POST["invites"] ?? 0));
	$class       = (int)($_POST["class"] ?? 0);   // not sent when editing same/higher class
	$donated     = number_format(max(0, (float)str_replace(',', '.', (string)($_POST["donated"] ?? '0'))), 2, '.', '');
	$email       = trim((string)($_POST["email"] ?? ''));
	$avatar      = trim(strip_tags((string)($_POST["avatar"] ?? '')));

	// you cannot disable yourself (you would lock yourself out)
	if ($isSelf)
		$enabled = $q('yes');

	// IP: empty or a real IPv4/IPv6 address
	if ($ip !== '' && !filter_var($ip, FILTER_VALIDATE_IP))
		show_error_msg(T_("EDITING_FAILED"), tt_t("MODT_BAD_IP", "The IP address is not valid."), 1);
	$ip = $q($ip);

	$downloaded = strtobytes((string)($_POST["downloaded"] ?? ''));
	$uploaded   = strtobytes((string)($_POST["uploaded"] ?? ''));
	if (!is_numeric($downloaded) || !is_numeric($uploaded) || $downloaded < 0 || $uploaded < 0)
		show_error_msg(T_("EDITING_FAILED"), tt_t("MODT_BAD_TRAFFIC", "Invalid uploaded/downloaded value."), 1);
	$downloaded = sprintf('%.0f', $downloaded);   // plain integer, never 1.0E+10
	$uploaded   = sprintf('%.0f', $uploaded);

	if (!validemail($email))
		show_error_msg(T_("EDITING_FAILED"), T_("EMAIL_ADDRESS_NOT_VALID"), 1);

	// Validate avatar only when it was changed (avoids a slow remote fetch on every save).
	if ($avatar !== '' && $avatar !== (string)($cur["avatar"] ?? '')) {
		$allowed_types = $site_config["allowed_image_types"] ?? [];

		# We force http:// when no scheme was typed
		if (!preg_match("#^[a-z][a-z0-9+.\-]*://#i", $avatar)) $avatar = "http://" . $avatar;

		# Clean Avatar Path.
		$avatar = cleanstr($avatar);

		# Only http(s) on public servers - never file://, phar://, localhost or the LAN (SSRF)
		if (!tt_is_safe_remote_url($avatar))
			show_error_msg(T_("ERROR"), tt_t("MODT_AVATAR_INVALID", "The avatar url was determined to be of an invalid nature."), 1);

		# Validate Image (short timeout, no redirects to other places)
		$ctx = stream_context_create(array('http' => array('timeout' => (int)tt_cfg('AVATAR_FETCH_TIMEOUT', 5), 'follow_location' => 0)));
		$data = @file_get_contents($avatar, false, $ctx, 0, (int)tt_cfg('AVATAR_MAX_BYTES', 2097152));
		$im = ($data !== false && $data !== '') ? @getimagesizefromstring($data) : false;

		if (!$im || empty($im[2]) || !is_array($allowed_types) || !array_key_exists($im['mime'] ?? '', $allowed_types))
			show_error_msg(T_("ERROR"), tt_t("MODT_AVATAR_INVALID", "The avatar url was determined to be of an invalid nature."), 1);
	}
	$avatar = $q($avatar);

	//change user class
	// skip if class is same as current
	if ($uc != $class && $class > 0) {
		if ($isSelf) {
			show_error_msg(T_("EDITING_FAILED"), T_("YOU_CANT_DEMOTE_YOURSELF"), 1);
		} elseif ($class >= get_user_class()) {
			// new class must be LOWER than your own class
			show_error_msg(T_("EDITING_FAILED"), tt_t("MODT_CLASS_TOO_HIGH", "You can only give a class that is lower than your own."), 1);
		} else {
			$exists = mysqli_fetch_row(SQL_Query_exec("SELECT COUNT(*) FROM groups WHERE group_id = $class"));
			if (!$exists || !(int)$exists[0])
				show_error_msg(T_("EDITING_FAILED"), tt_t("MODT_CLASS_INVALID", "This user class does not exist."), 1);

			SQL_Query_exec("UPDATE users SET class=$class WHERE id=$userid");
			// Notify user
			$msgtxt = ($class > $uc)
				? sprintf(tt_t("MODT_PM_PROMOTED", "You have been promoted to '%s' by %s."), get_user_class_name($class), $CURUSER["username"])
				: sprintf(tt_t("MODT_PM_DEMOTED", "You have been demoted to '%s' by %s."), get_user_class_name($class), $CURUSER["username"]);
			$msg = $q($msgtxt);
			$subject = $q(tt_t("MODT_PM_CLASS_SUBJECT", "Promotion/Demotion Notification"));
			$added = $q(get_date_time());
			SQL_Query_exec("INSERT INTO messages (sender, receiver, subject, msg, added) VALUES(0, $userid, $subject, $msg, $added)");
			write_log($CURUSER['username'] . " has changed class for user: $userid to " . get_user_class_name($class));
		}
	}

	//continue updates
	SQL_Query_exec("UPDATE users SET email=" . $q($email) . ", title=$title, downloaded=$downloaded, uploaded=$uploaded, signature=$signature, avatar=$avatar, ip=$ip, donated=$donated, forumbanned=$forumbanned, warned=$warned, modcomment=$modcomment, enabled=$enabled, invites=$invites WHERE id=$userid");

	write_log($CURUSER['username'] . " has edited user: $userid details");

	// download slots (backend/extras.php, section 7)
	if (isset($_POST['slots_mode']) && function_exists('tt_slots_ready') && tt_slots_ready()
		&& (int)$CURUSER["class"] >= (int)tt_cfg('SLOTS_EDIT_CLASS', 5)) {
		$mode = (string)$_POST['slots_mode'];
		$new  = null;   // NULL = by the rules
		if ($mode === 'unlimited')
			$new = 0;
		elseif ($mode === 'fixed')
			$new = max(1, min(999, (int)($_POST['slots_fixed'] ?? 1)));
		$old = mysqli_fetch_row(SQL_Query_exec("SELECT slots_override FROM users WHERE id = $userid"));
		$old = ($old && $old[0] !== null) ? (int)$old[0] : null;
		if ($old !== $new) {
			SQL_Query_exec("UPDATE users SET slots_override = " . ($new === null ? "NULL" : $new) . " WHERE id = $userid");
			$txt = $new === null ? tt_t("SLOTS_LOG_AUTO", "by the rules") : ($new === 0 ? tt_t("SLOTS_UNLIMITED", "no limit") : (string)$new);
			write_log($CURUSER['username'] . " has set download slots for user: $userid to " . $txt);
			if (!$isSelf)
				SQL_Query_exec("INSERT INTO messages (sender, receiver, subject, msg, added) VALUES(0, $userid, " . $q(tt_t("SLOTS_PM_STAFF_SUBJECT", "Your download slots were changed")) . ", "
					. $q(sprintf(tt_t("SLOTS_PM_STAFF_BODY", "Your download slots were changed by %s. Now: %s."), $CURUSER["username"], $txt)) . ", " . $q(get_date_time()) . ")");
		}
	}

	if (($_POST['resetpasskey'] ?? '') === 'yes') {
		SQL_Query_exec("UPDATE users SET passkey='' WHERE id=$userid");
		write_log($CURUSER['username'] . " has reseted passkey for user: $userid");
	}

	if (($_POST['chgpasswd'] ?? '') === 'yes') {
		$password = (string)($_POST["password"] ?? '');
		$minlen = (int)tt_cfg('ADMIN_PASSWORD_MIN_LENGTH', 6);
		if ($password !== '') {
			if (strlen($password) < $minlen)
				show_error_msg(T_("EDITING_FAILED"), sprintf(tt_t("MODT_PASSWORD_SHORT", "The new password must have at least %s characters."), $minlen), 1);
			$newpass = $q(passhash($password));
			SQL_Query_exec("UPDATE users SET password=$newpass WHERE id=$userid");
			write_log($CURUSER['username'] . " has changed password for user: $userid");
		}
	}

	header("Location: account-details.php?id=$userid&updated=1");
	die;
}

if ($action == 'addwarning') {
	$userid = (int)($_POST["userid"] ?? 0);
	$reason = trim((string)($_POST["reason"] ?? ''));
	$expiry = (int)($_POST["expiry"] ?? 0);
	$type   = trim((string)($_POST["type"] ?? ''));

	if (!is_valid_id($userid))
		show_error_msg(T_("EDITING_FAILED"), T_("INVALID_USERID"), 1);

	if ($reason === '' || $expiry < 1 || $type === '') {
		show_error_msg(T_("ERROR"), T_("MISSING_FORM_DATA") . ".", 1);
	}

	modtasks_target($userid, false);

	$expiry = min($expiry, (int)tt_cfg('WARNING_MAX_DAYS', 3650));   // no overflow with huge numbers
	$timenow = get_date_time();

	$expiretime = get_date_time(gmtime() + (86400 * $expiry));

	SQL_Query_exec("INSERT INTO warnings (userid, reason, added, expiry, warnedby, type) VALUES ($userid, " . $q($reason) . ", " . $q($timenow) . ", " . $q($expiretime) . ", " . (int)$CURUSER['id'] . ", " . $q($type) . ")");

	SQL_Query_exec("UPDATE users SET warned='yes' WHERE id=$userid");

	$msg = $q(sprintf(tt_t("MODT_PM_WARNED", "You have been warned by %s - Reason: %s - Expiry: %s"), $CURUSER["username"], $reason, $expiretime));
	$added = $q(get_date_time());
	SQL_Query_exec("INSERT INTO messages (sender, receiver, msg, added) VALUES(0, $userid, $msg, $added)");

	write_log($CURUSER['username'] . " has added a warning for user: <a href='account-details.php?id=$userid'>$userid</a>");
	header("Location: account-details.php?id=$userid&updated=1");
	die;
}


if ($action == "deleteaccount") {

	if ($CURUSER["delete_users"] != "yes") //only allow admins to delete users
		show_error_msg(T_("ERROR"), T_("TASK_ADMIN"), 1);

	$userid    = (int)($_POST["userid"] ?? 0);
	$delreason = trim((string)($_POST["delreason"] ?? ''));

	if (!is_valid_id($userid))
		show_error_msg(T_("FAILED"), T_("INVALID_USERID"), 1);

	if ($CURUSER["id"] == $userid)
		show_error_msg(T_("ERROR"), tt_t("MODT_CANT_DELETE_SELF", "You cannot delete yourself."), 1);

	if ($delreason === '') {
		show_error_msg(T_("ERROR"), T_("MISSING_FORM_DATA"), 1);
	}

	// the name for the log comes from the database, not from the form
	$target = modtasks_target($userid, false);

	deleteaccount($userid);

	write_log($CURUSER['username'] . " has deleted account: " . htmlspecialchars($target["username"]) . " (ID: $userid) - " . htmlspecialchars($delreason));

	show_error_msg(T_("COMPLETED"), T_("USER_DELETE"), 1);
	die;
}

show_error_msg(T_("ERROR"), T_("TASK_NOT_FOUND"), 1);

} catch (\Throwable $e) {
	error_log("admin-modtasks.php [$action]: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
	show_error_msg(T_("ERROR"), htmlspecialchars($e->getMessage()) . " (" . htmlspecialchars(basename($e->getFile())) . ":" . (int)$e->getLine() . ")", 1);
}

?>
