<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - Donations     #
#================================#
#
#  modules/admin/donations-admin.php - donations in the admin panel (25.11.2026)
#   Tabs: payments, unmatched payments, manual entry, tiers, donors, setup.
#   Access: class DONATE_ADMIN_CLASS (config.php, default 8).
#   Rewards (VIP, upload, bonus points, personal freeleech) are given by
#   tt_donation_apply() in backend/extras.php - exactly once per payment.
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

tt_ex_need_class(tt_cfg('DONATE_ADMIN_CLASS', 8));
if ($_SERVER['REQUEST_METHOD'] === 'POST')
	tt_csrf_require();

$self = "donations-admin.php?x=1";
$tab  = (string)($_GET['tab'] ?? 'payments');
$tabs = array(
	'payments'  => "<i class='fa-solid fa-receipt'></i> " . tt_t("DON_TAB_PAYMENTS", "Payments"),
	'unmatched' => "<i class='fa-solid fa-circle-question'></i> " . tt_t("DON_TAB_UNMATCHED", "Unmatched") . " (" . (int)tt_ex_val("SELECT COUNT(*) FROM donations WHERE user_id = 0 AND status = 'completed'") . ")",
	'manual'    => "<i class='fa-solid fa-hand-holding-dollar'></i> " . tt_t("DON_TAB_MANUAL", "Manual entry"),
	'tiers'     => "<i class='fa-solid fa-layer-group'></i> " . tt_t("DON_TAB_TIERS", "Tiers"),
	'donors'    => "<i class='fa-solid fa-heart'></i> " . tt_t("DON_TAB_DONORS", "Donors"),
	'setup'     => "<i class='fa-solid fa-gear'></i> " . tt_t("DON_TAB_SETUP", "Setup"),
);
if (!isset($tabs[$tab]))
	$tab = 'payments';

/** Finds a member by user name, stops with an error if missing. */
function don_user_by_name($name) {
	$u = tt_ex_row("SELECT id, username FROM users WHERE username = " . tt_sqlq(trim((string)$name)) . " LIMIT 1");
	if (!$u)
		show_error_msg(T_("ERROR"), tt_t("EX_USER_NOT_FOUND", "No member with this user name was found."), 1);
	return $u;
}

// ===================================================================== actions (POST)
$do = (string)($_POST['do'] ?? '');

if ($do === 'assign') {
	$id = (int)($_POST['id'] ?? 0);
	$u = don_user_by_name($_POST['username'] ?? '');
	SQL_Query_exec("UPDATE donations SET user_id = " . (int)$u['id'] . " WHERE id = $id AND user_id = 0");
	if (!empty($_POST['patreon'])) {
		// remember the payer e-mail as Patreon e-mail, so the next payments match automatically
		$d = tt_ex_row("SELECT payer_email FROM donations WHERE id = $id");
		if ($d && validemail($d['payer_email']))
			SQL_Query_exec("UPDATE users SET patreon_email = " . tt_sqlq($d['payer_email']) . " WHERE id = " . (int)$u['id']);
	}
	tt_donation_apply($id);
	write_log("Donation #$id was assigned to " . tt_h($u['username']) . " by " . tt_h($CURUSER['username']));
	tt_redirect("$self&tab=unmatched", tt_t("DON_ASSIGNED", "The payment was assigned and the rewards were given."), "success");
}

if ($do === 'apply') {
	$id = (int)($_POST['id'] ?? 0);
	$ok = tt_donation_apply($id);
	tt_redirect("$self&tab=payments", $ok ? tt_t("DON_APPLIED", "The rewards were given.") : tt_t("DON_NOT_APPLIED", "Nothing to do (already given, refunded or no member)."), $ok ? "success" : "warning");
}

if ($do === 'refund') {
	$id = (int)($_POST['id'] ?? 0);
	SQL_Query_exec("UPDATE donations SET status = 'refunded' WHERE id = $id");
	write_log("Donation #$id was marked as refunded by " . tt_h($CURUSER['username']));
	tt_redirect("$self&tab=payments", tt_t("DON_REFUNDED", "The payment is marked as refunded. Rewards that were already given are NOT taken back automatically."), "warning", 5);
}

if ($do === 'delete') {
	$id = (int)($_POST['id'] ?? 0);
	SQL_Query_exec("DELETE FROM donations WHERE id = $id");
	write_log("Donation #$id was deleted by " . tt_h($CURUSER['username']));
	tt_redirect("$self&tab=payments", tt_t("ENTRIES_DELETED", "Entries deleted."), "success");
}

if ($do === 'manual') {
	$u = don_user_by_name($_POST['username'] ?? '');
	$amount = round((float)str_replace(',', '.', (string)($_POST['amount'] ?? '0')), 2);
	if ($amount <= 0)
		show_error_msg(T_("ERROR"), tt_t("DON_BAD_AMOUNT", "The amount must be bigger than 0."), 1);
	$note = trim((string)($_POST['note'] ?? ''));
	$reward = !empty($_POST['reward']);
	$txn = 'manual-' . gmdate('YmdHis') . '-' . bin2hex(random_bytes(4));
	$id = tt_donation_record('manual', $txn, $amount, (string)tt_cfg('DONATE_CURRENCY', 'EUR'), '', '', '', $reward ? (int)$u['id'] : 0, $note, (int)$CURUSER['id']);
	if ($id && !$reward) {
		// only counted (donor total / star), no rewards
		SQL_Query_exec("UPDATE donations SET user_id = " . (int)$u['id'] . ", applied = 1, applied_at = " . tt_sqlq(get_date_time()) . " WHERE id = $id");
		SQL_Query_exec("UPDATE users SET donor_total = donor_total + $amount" . (tt_ex_col('users', 'donated') ? ", donated = donated + $amount" : "") . " WHERE id = " . (int)$u['id']);
	}
	write_log(tt_h($CURUSER['username']) . " has manual donation for user " . tt_h($u['username']) . " ($amount)");
	tt_redirect("$self&tab=payments", tt_t("DON_MANUAL_SAVED", "The donation was saved."), "success");
}

if ($do === 'tier_save') {
	$id = (int)($_POST['id'] ?? 0);
	$name = trim((string)($_POST['name'] ?? ''));
	$icon = trim((string)($_POST['icon'] ?? 'fa-star'));
	$color = trim((string)($_POST['color'] ?? '#f1c40f'));
	if ($name === '')
		show_error_msg(T_("ERROR"), tt_t("EX_NAME_EMPTY", "The name cannot be empty."), 1);
	if (!preg_match('/^fa-[a-z0-9-]{1,45}$/', $icon)) $icon = 'fa-star';
	if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) $color = '#f1c40f';
	$set = "name = " . tt_sqlq($name) . ", amount = " . round(max(0, (float)str_replace(',', '.', (string)($_POST['amount'] ?? '0'))), 2)
		. ", vip_days = " . max(0, (int)($_POST['vip_days'] ?? 0)) . ", upload_gb = " . max(0, (int)($_POST['upload_gb'] ?? 0))
		. ", bonus_points = " . max(0, (int)($_POST['bonus_points'] ?? 0)) . ", freeleech_days = " . max(0, (int)($_POST['freeleech_days'] ?? 0))
		. ", icon = " . tt_sqlq($icon) . ", color = " . tt_sqlq($color) . ", active = " . (!empty($_POST['active']) ? 1 : 0) . ", sort = " . (int)($_POST['sort'] ?? 0);
	if ($id)
		SQL_Query_exec("UPDATE donation_tiers SET $set WHERE id = $id");
	else
		SQL_Query_exec("INSERT INTO donation_tiers SET $set");
	tt_redirect("$self&tab=tiers", tt_t("DON_TIER_SAVED", "The tier was saved."), "success");
}

if ($do === 'tier_delete') {
	SQL_Query_exec("DELETE FROM donation_tiers WHERE id = " . (int)($_POST['id'] ?? 0));
	tt_redirect("$self&tab=tiers", tt_t("ENTRIES_DELETED", "Entries deleted."), "success");
}

if ($do === 'vip_end') {
	$uid = (int)($_POST['uid'] ?? 0);
	// sets the end to "now" - the maintenance gives the old class back and sends the PM
	SQL_Query_exec("UPDATE users SET vip_until = " . tt_sqlq(get_date_time()) . ", donor_lifetime = 0 WHERE id = $uid AND vip_until IS NOT NULL");
	tt_maint_vip();
	write_log("Donor VIP of user ID $uid was ended by " . tt_h($CURUSER['username']));
	tt_redirect("$self&tab=donors", tt_t("DON_VIP_ENDED", "The VIP status was ended."), "success");
}

// ===================================================================== page
tt_ex_head(tt_t("DON_ADMIN_TITLE", "Donations"));
begin_frame(tt_t("DON_ADMIN_TITLE", "Donations"));

$cur = (string)tt_cfg('DONATE_CURRENCY', 'EUR');
$month = tt_donation_month_total();
$goal = (float)tt_cfg('DONATE_GOAL_AMOUNT', 0);
$all = (float)tt_ex_val("SELECT SUM(amount) FROM donations WHERE status = 'completed'", 0);
$donors = (int)tt_ex_val("SELECT COUNT(*) FROM users WHERE donor_total > 0");
$vips = (int)tt_ex_val("SELECT COUNT(*) FROM users WHERE vip_until IS NOT NULL OR donor_lifetime = 1");

echo "<div class='ex-wrap'>";
echo "<div class='ex-stats'>
	<div class='ex-stat'>" . tt_t("DON_THIS_MONTH", "This month") . "<b class='ex-good'>" . tt_ex_money($month) . "</b>" . ($goal > 0 ? tt_t("DON_GOAL", "Goal") . ": " . tt_ex_money($goal) : "") . "</div>
	<div class='ex-stat'>" . tt_t("DON_TOTAL", "Total") . "<b>" . tt_ex_money($all) . "</b></div>
	<div class='ex-stat'>" . tt_t("DON_DONORS_COUNT", "Donors") . "<b class='ex-info'>" . number_format($donors) . "</b></div>
	<div class='ex-stat'>" . tt_t("DON_VIPS_COUNT", "Donor VIPs now") . "<b class='ex-warn'>" . number_format($vips) . "</b></div>
</div>";
echo tt_ex_tabs("donations-admin.php?x=1", $tabs, $tab);

$providers = array('paypal' => "<i class='fa-brands fa-paypal'></i> PayPal", 'patreon' => "<i class='fa-brands fa-patreon'></i> Patreon", 'manual' => "<i class='fa-solid fa-pen'></i> " . tt_t("DON_MANUAL", "Manual"));

/** Table of payments. */
function don_payments_table($where, $limit, $unmatched = false) {
	global $providers;
	$res = SQL_Query_exec("SELECT d.*, u.username, t.name AS tier_name FROM donations d LEFT JOIN users u ON u.id = d.user_id LEFT JOIN donation_tiers t ON t.id = d.tier_id WHERE $where ORDER BY d.id DESC $limit");
	if (!mysqli_num_rows($res))
		return "<div class='ex-empty'>" . tt_t("DON_NO_PAYMENTS", "No payments.") . "</div>";
	$o = "<div class='ex-table-wrap'><table class='ex-table'><thead><tr><th>#</th><th>" . tt_t("EX_DATE", "Date") . "</th><th>" . tt_t("DON_PROVIDER", "Provider") . "</th><th>" . tt_t("EX_MEMBER", "Member") . "</th><th>" . tt_t("DON_PAYER", "Payer") . "</th><th class='ex-r'>" . tt_t("DON_AMOUNT", "Amount") . "</th><th>" . tt_t("DON_TIER", "Tier") . "</th><th>" . tt_t("EX_STATUS", "Status") . "</th><th></th></tr></thead><tbody>";
	while ($d = mysqli_fetch_assoc($res)) {
		$id = (int)$d['id'];
		$status = ($d['status'] == 'refunded') ? "<span class='ex-pill ex-bad'>" . tt_t("DON_ST_REFUNDED", "refunded") . "</span>"
			: ((int)$d['applied'] ? "<span class='ex-pill ex-good'>" . tt_t("DON_ST_APPLIED", "rewards given") . "</span>" : "<span class='ex-pill ex-warn'>" . tt_t("DON_ST_OPEN", "open") . "</span>");
		$actions = "";
		if ($unmatched) {
			$actions = "<form method='post' action='donations-admin.php?tab=unmatched' style='display:flex;gap:4px;align-items:center'><input type='hidden' name='do' value='assign' /><input type='hidden' name='id' value='$id' />
				<input type='text' name='username' class='ex-input' placeholder='" . tt_h(T_("USERNAME")) . "' style='width:130px' required />
				" . ($d['provider'] == 'patreon' ? "<label title='" . tt_h(tt_t("DON_REMEMBER_PATREON", "Remember this e-mail as Patreon e-mail of the member")) . "'><input type='checkbox' name='patreon' value='1' checked='checked' /> <i class='fa-brands fa-patreon'></i></label>" : "") . "
				<button class='ex-btn ex-btn-sm ex-btn-primary'><i class='fa-solid fa-link'></i></button></form>";
		} else {
			if (!(int)$d['applied'] && $d['status'] == 'completed' && (int)$d['user_id'])
				$actions .= "<form method='post' action='donations-admin.php' style='display:inline'><input type='hidden' name='do' value='apply' /><input type='hidden' name='id' value='$id' /><button class='ex-btn ex-btn-sm ex-btn-primary' title='" . tt_h(tt_t("DON_GIVE_REWARDS", "Give rewards")) . "'><i class='fa-solid fa-gift'></i></button></form> ";
			if ($d['status'] == 'completed')
				$actions .= "<form method='post' action='donations-admin.php' style='display:inline'><input type='hidden' name='do' value='refund' /><input type='hidden' name='id' value='$id' /><button class='ex-btn ex-btn-sm' title='" . tt_h(tt_t("DON_MARK_REFUNDED", "Mark as refunded")) . "'" . tt_ex_confirm(tt_t("DON_CONFIRM_REFUND", "Mark this payment as refunded?")) . "><i class='fa-solid fa-rotate-left'></i></button></form> ";
			$actions .= "<form method='post' action='donations-admin.php' style='display:inline'><input type='hidden' name='do' value='delete' /><input type='hidden' name='id' value='$id' /><button class='ex-btn ex-btn-sm ex-btn-danger' title='" . tt_h(T_("DELETE")) . "'" . tt_ex_confirm(tt_t("DON_CONFIRM_DELETE", "Delete this payment from the list? Given rewards stay.")) . "><i class='fa-solid fa-trash'></i></button></form>";
		}
		$o .= "<tr><td>$id</td><td>" . tt_ex_date($d['created']) . "</td><td>" . ($providers[$d['provider']] ?? tt_h($d['provider'])) . "</td>
			<td>" . ((int)$d['user_id'] ? tt_ex_user($d['user_id'], $d['username']) : "<span class='ex-warn'>---</span>") . "</td>
			<td>" . tt_h($d['payer_name']) . ($d['payer_email'] !== '' ? "<br /><span style='opacity:.7'>" . tt_h($d['payer_email']) . "</span>" : "") . ($d['note'] !== '' ? "<br /><i>" . tt_h($d['note']) . "</i>" : "") . "</td>
			<td class='ex-r'><b>" . tt_ex_money($d['amount'], $d['currency']) . "</b></td><td>" . tt_h($d['tier_name'] ?? '') . "</td><td>$status</td><td class='ex-r' style='white-space:nowrap'>$actions</td></tr>";
	}
	return $o . "</tbody></table></div>";
}

if ($tab === 'payments') {
	$prov = (string)($_GET['provider'] ?? '');
	$where = "1=1";
	if (isset($providers[$prov])) $where .= " AND d.provider = '$prov'";
	$q = trim((string)($_GET['q'] ?? ''));
	if ($q !== '') $where .= " AND (u.username LIKE " . tt_sqlq("%$q%") . " OR d.payer_email LIKE " . tt_sqlq("%$q%") . " OR d.txn_id LIKE " . tt_sqlq("%$q%") . ")";
	$count = (int)tt_ex_val("SELECT COUNT(*) FROM donations d LEFT JOIN users u ON u.id = d.user_id WHERE $where");
	list($pt, $pb, $limit) = pager(50, $count, "donations-admin.php?tab=payments&amp;provider=" . urlencode($prov) . "&amp;q=" . urlencode($q) . "&amp;");
	echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-receipt'></i> " . tt_t("DON_TAB_PAYMENTS", "Payments") . "</span>
		<form method='get' action='donations-admin.php' style='display:flex;gap:6px'><input type='hidden' name='tab' value='payments' />
		<select name='provider' class='ex-input' style='width:auto'><option value=''>" . T_("ANY") . "</option>";
	foreach (array('paypal' => 'PayPal', 'patreon' => 'Patreon', 'manual' => tt_t("DON_MANUAL", "Manual")) as $k => $v)
		echo "<option value='$k'" . ($prov === $k ? " selected='selected'" : "") . ">" . tt_h($v) . "</option>";
	echo "</select><input type='text' name='q' class='ex-input' value='" . tt_h($q) . "' placeholder='" . tt_h(T_("SEARCH")) . "' /><button class='ex-btn'><i class='fa-solid fa-magnifying-glass'></i></button></form></div>";
	if ($count > 50) echo $pt;
	echo don_payments_table($where, $limit);
	if ($count > 50) echo $pb;
	echo "</div>";
}

if ($tab === 'unmatched') {
	echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-circle-question'></i> " . tt_t("DON_TAB_UNMATCHED", "Unmatched") . "</span></div>
		<div class='ex-card-body'><p class='ex-intro'>" . tt_t("DON_UNMATCHED_INTRO", "Payments whose payer e-mail does not belong to any member. Type the user name of the member and the rewards are given at once.") . "</p></div>";
	echo don_payments_table("d.user_id = 0 AND d.status = 'completed'", "LIMIT 200", true);
	echo "</div>";
}

if ($tab === 'manual') {
	echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-hand-holding-dollar'></i> " . tt_t("DON_TAB_MANUAL", "Manual entry") . "</span></div><div class='ex-card-body'>
		<p class='ex-intro'>" . tt_t("DON_MANUAL_INTRO", "For donations that did not come through PayPal or Patreon (bank transfer, cash ...).") . "</p>
		<form method='post' action='donations-admin.php?tab=manual'><input type='hidden' name='do' value='manual' />
		<div class='ex-form'>
			<div class='ex-field'><label>" . T_("USERNAME") . "</label><input type='text' name='username' class='ex-input' required /></div>
			<div class='ex-field'><label>" . tt_t("DON_AMOUNT", "Amount") . " (" . tt_h($cur) . ")</label><input type='text' name='amount' class='ex-input' required /></div>
			<div class='ex-field is-wide'><label>" . tt_t("EX_NOTE", "Note") . "</label><input type='text' name='note' class='ex-input' maxlength='255' /></div>
			<div class='ex-field is-wide'><label><input type='checkbox' name='reward' value='1' checked='checked' /> " . tt_t("DON_MANUAL_REWARD", "Give the rewards of the matching tier (VIP, upload, bonus, freeleech)") . "</label></div>
		</div>
		<div class='ex-actions'><button class='ex-btn ex-btn-primary'><i class='fa-solid fa-floppy-disk'></i> " . tt_t("EX_SAVE", "Save") . "</button></div>
		</form></div></div>";
}

if ($tab === 'tiers') {
	$edit = null;
	if (isset($_GET['edit']))
		$edit = tt_ex_row("SELECT * FROM donation_tiers WHERE id = " . (int)$_GET['edit']);
	$res = SQL_Query_exec("SELECT * FROM donation_tiers ORDER BY sort, amount");
	echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-layer-group'></i> " . tt_t("DON_TAB_TIERS", "Tiers") . "</span></div>
		<div class='ex-card-body'><p class='ex-intro'>" . tt_t("DON_TIERS_INTRO", "A payment gets the highest active tier whose amount is not bigger than the payment. VIP days are added to the remaining VIP time.") . "</p></div>
		<div class='ex-table-wrap'><table class='ex-table'><thead><tr><th></th><th>" . T_("NAME") . "</th><th class='ex-r'>" . tt_t("DON_FROM_AMOUNT", "From") . "</th><th class='ex-c'>VIP</th><th class='ex-c'>Upload</th><th class='ex-c'>" . tt_t("DON_BONUS", "Bonus") . "</th><th class='ex-c'>Freeleech</th><th class='ex-c'>" . tt_t("EX_ACTIVE", "Active") . "</th><th></th></tr></thead><tbody>";
	while ($t = mysqli_fetch_assoc($res)) {
		$id = (int)$t['id'];
		echo "<tr><td><i class='fa-solid " . tt_h($t['icon']) . "' style='color:" . tt_h($t['color']) . ";font-size:1.4em'></i></td><td><b>" . tt_h($t['name']) . "</b></td><td class='ex-r'>" . tt_ex_money($t['amount']) . "</td>
			<td class='ex-c'>" . (int)$t['vip_days'] . " " . tt_t("TIME_DAYS", "days") . "</td><td class='ex-c'>" . (int)$t['upload_gb'] . " GB</td><td class='ex-c'>" . number_format((int)$t['bonus_points']) . "</td><td class='ex-c'>" . (int)$t['freeleech_days'] . " " . tt_t("TIME_DAYS", "days") . "</td>
			<td class='ex-c'>" . ((int)$t['active'] ? "<i class='fa-solid fa-circle-check ex-good'></i>" : "<i class='fa-solid fa-circle-xmark ex-bad'></i>") . "</td>
			<td class='ex-r' style='white-space:nowrap'><a class='ex-btn ex-btn-sm' href='donations-admin.php?tab=tiers&amp;edit=$id'><i class='fa-solid fa-pen'></i></a>
			<form method='post' action='donations-admin.php?tab=tiers' style='display:inline'><input type='hidden' name='do' value='tier_delete' /><input type='hidden' name='id' value='$id' /><button class='ex-btn ex-btn-sm ex-btn-danger'" . tt_ex_confirm(tt_t("DON_CONFIRM_TIER_DELETE", "Delete this tier?")) . "><i class='fa-solid fa-trash'></i></button></form></td></tr>";
	}
	echo "</tbody></table></div></div>";

	$t = $edit ?: array('id' => 0, 'name' => '', 'amount' => '', 'vip_days' => 30, 'upload_gb' => 0, 'bonus_points' => 0, 'freeleech_days' => 0, 'icon' => 'fa-star', 'color' => '#f1c40f', 'active' => 1, 'sort' => 0);
	echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-" . ($edit ? "pen" : "plus") . "'></i> " . ($edit ? tt_t("DON_TIER_EDIT", "Edit tier") : tt_t("DON_TIER_ADD", "Add tier")) . "</span></div><div class='ex-card-body'>
		<form method='post' action='donations-admin.php?tab=tiers'><input type='hidden' name='do' value='tier_save' /><input type='hidden' name='id' value='" . (int)$t['id'] . "' />
		<div class='ex-form'>
			<div class='ex-field'><label>" . T_("NAME") . "</label><input type='text' name='name' class='ex-input' value='" . tt_h($t['name']) . "' required /></div>
			<div class='ex-field'><label>" . tt_t("DON_FROM_AMOUNT", "From") . " (" . tt_h($cur) . ")</label><input type='text' name='amount' class='ex-input' value='" . tt_h($t['amount']) . "' required /></div>
			<div class='ex-field'><label>" . tt_t("DON_VIP_DAYS", "VIP days") . "</label><input type='number' min='0' name='vip_days' class='ex-input' value='" . (int)$t['vip_days'] . "' /></div>
			<div class='ex-field'><label>" . tt_t("DON_UPLOAD_GB", "Upload (GB)") . "</label><input type='number' min='0' name='upload_gb' class='ex-input' value='" . (int)$t['upload_gb'] . "' /></div>
			<div class='ex-field'><label>" . tt_t("DON_BONUS_POINTS", "Bonus points") . "</label><input type='number' min='0' name='bonus_points' class='ex-input' value='" . (int)$t['bonus_points'] . "' /></div>
			<div class='ex-field'><label>" . tt_t("DON_FREELEECH_DAYS", "Personal freeleech (days)") . "</label><input type='number' min='0' name='freeleech_days' class='ex-input' value='" . (int)$t['freeleech_days'] . "' /></div>
			<div class='ex-field'><label>" . tt_t("EX_ICON", "Icon (e.g. fa-crown)") . "</label><input type='text' name='icon' class='ex-input' value='" . tt_h($t['icon']) . "' /></div>
			<div class='ex-field'><label>" . tt_t("EX_COLOR", "Colour") . "</label><input type='color' name='color' class='ex-input' value='" . tt_h($t['color']) . "' /></div>
			<div class='ex-field'><label>" . T_("_SORT_") . "</label><input type='number' name='sort' class='ex-input' value='" . (int)$t['sort'] . "' /></div>
			<div class='ex-field'><label><input type='checkbox' name='active' value='1'" . ((int)$t['active'] ? " checked='checked'" : "") . " /> " . tt_t("EX_ACTIVE", "Active") . "</label></div>
		</div>
		<div class='ex-actions'>" . ($edit ? "<a class='ex-btn' href='donations-admin.php?tab=tiers'>" . T_("GO_BACK") . "</a>" : "") . "<button class='ex-btn ex-btn-primary'><i class='fa-solid fa-floppy-disk'></i> " . tt_t("EX_SAVE", "Save") . "</button></div>
		</form></div></div>";
}

if ($tab === 'donors') {
	$count = (int)tt_ex_val("SELECT COUNT(*) FROM users WHERE donor_total > 0 OR vip_until IS NOT NULL OR donor_lifetime = 1");
	list($pt, $pb, $limit) = pager(50, $count, "donations-admin.php?tab=donors&amp;");
	$res = SQL_Query_exec("SELECT id, username, class, donor_total, vip_until, donor_lifetime, donor_public, freeleech_until, patreon_email FROM users WHERE donor_total > 0 OR vip_until IS NOT NULL OR donor_lifetime = 1 ORDER BY donor_total DESC $limit");
	echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-heart'></i> " . tt_t("DON_TAB_DONORS", "Donors") . "</span></div>";
	if ($count > 50) echo $pt;
	echo "<div class='ex-table-wrap'><table class='ex-table'><thead><tr><th>" . tt_t("EX_MEMBER", "Member") . "</th><th>" . T_("CLASS") . "</th><th class='ex-r'>" . tt_t("DON_TOTAL", "Total") . "</th><th>" . tt_t("DON_VIP_UNTIL", "VIP until") . "</th><th>" . tt_t("DON_PERSONAL_FL", "Personal freeleech") . "</th><th>Patreon</th><th class='ex-c'>" . tt_t("DON_PUBLIC", "Public") . "</th><th></th></tr></thead><tbody>";
	while ($u = mysqli_fetch_assoc($res)) {
		$vip = (int)$u['donor_lifetime'] ? "<span class='ex-pill ex-warn'><i class='fa-solid fa-infinity'></i> " . tt_t("DON_LIFETIME", "permanent") . "</span>" : ($u['vip_until'] ? tt_ex_date($u['vip_until']) : "---");
		$end = ((int)$u['donor_lifetime'] || $u['vip_until']) ? "<form method='post' action='donations-admin.php?tab=donors' style='display:inline'><input type='hidden' name='do' value='vip_end' /><input type='hidden' name='uid' value='" . (int)$u['id'] . "' /><button class='ex-btn ex-btn-sm ex-btn-danger'" . tt_ex_confirm(tt_t("DON_CONFIRM_VIP_END", "End the donor VIP of this member now?")) . ">" . tt_t("DON_END_VIP", "End VIP") . "</button></form>" : "";
		echo "<tr><td>" . tt_ex_user($u['id'], $u['username']) . "</td><td>" . tt_h(get_user_class_name($u['class'])) . "</td><td class='ex-r'><b>" . tt_ex_money($u['donor_total']) . "</b></td><td>$vip</td><td>" . ($u['freeleech_until'] ? tt_ex_date($u['freeleech_until']) : "---") . "</td><td>" . tt_h($u['patreon_email']) . "</td><td class='ex-c'>" . ((int)$u['donor_public'] ? "<i class='fa-solid fa-eye ex-good'></i>" : "<i class='fa-solid fa-eye-slash'></i>") . "</td><td class='ex-r'>$end</td></tr>";
	}
	echo "</tbody></table></div>";
	if ($count > 50) echo $pb;
	echo "</div>";
}

if ($tab === 'setup') {
	$yes = "<span class='ex-pill ex-good'>" . tt_t("EX_ON", "on") . "</span>";
	$no  = "<span class='ex-pill ex-bad'>" . tt_t("EX_OFF", "off") . "</span>";
	$sec = (string)tt_cfg('PATREON_WEBHOOK_SECRET', '') !== '';
	echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-gear'></i> " . tt_t("DON_TAB_SETUP", "Setup") . "</span></div><div class='ex-card-body'>
		<p class='ex-intro'>" . tt_t("DON_SETUP_INTRO", "All settings and keys are in backend/config.php. Here you see what is switched on and which addresses must be entered at PayPal / Patreon.") . "</p>
		<table class='ex-table'><tbody>
		<tr><td><i class='fa-brands fa-paypal'></i> PayPal</td><td>" . (tt_cfg('PAYPAL_ENABLED', false) ? $yes : $no) . " " . (tt_cfg('PAYPAL_SANDBOX', false) ? "<span class='ex-pill ex-warn'>sandbox</span>" : "") . "</td></tr>
		<tr><td>" . tt_t("DON_PAYPAL_EMAIL", "PayPal account e-mail") . "</td><td>" . tt_h(tt_cfg('PAYPAL_EMAIL', '---')) . "</td></tr>
		<tr><td>" . tt_t("DON_IPN_URL", "IPN address (PayPal: Account settings - Notifications - Instant payment notifications)") . "</td><td><input type='text' class='ex-input' readonly='readonly' value='" . tt_h(tt_ex_url('donate-ipn.php')) . "' onclick='this.select()' /></td></tr>
		<tr><td><i class='fa-brands fa-patreon'></i> Patreon</td><td>" . (tt_cfg('PATREON_ENABLED', false) ? $yes : $no) . " " . ($sec ? "" : "<span class='ex-pill ex-bad'>" . tt_t("DON_NO_SECRET", "webhook secret missing") . "</span>") . "</td></tr>
		<tr><td>" . tt_t("DON_PATREON_PAGE", "Patreon page") . "</td><td>" . tt_h(tt_cfg('PATREON_URL', '---')) . "</td></tr>
		<tr><td>" . tt_t("DON_WEBHOOK_URL", "Webhook address (Patreon: Creator portal - Webhooks; events members:create, members:update, members:delete)") . "</td><td><input type='text' class='ex-input' readonly='readonly' value='" . tt_h(tt_ex_url('patreon-webhook.php')) . "' onclick='this.select()' /></td></tr>
		<tr><td>" . tt_t("DON_CURRENCY", "Currency") . "</td><td>" . tt_h($cur) . "</td></tr>
		<tr><td>" . tt_t("DON_VIP_CLASS", "VIP class") . "</td><td>" . tt_h(get_user_class_name((int)tt_cfg('DONATE_VIP_CLASS', 4))) . " (" . (int)tt_cfg('DONATE_VIP_CLASS', 4) . ")</td></tr>
		<tr><td>" . tt_t("DON_LIFETIME_LIMIT", "Permanent VIP from a total of") . "</td><td>" . ((float)tt_cfg('DONATE_LIFETIME_AMOUNT', 0) > 0 ? tt_ex_money(tt_cfg('DONATE_LIFETIME_AMOUNT', 0)) : $no) . "</td></tr>
		<tr><td>" . tt_t("DON_GOAL", "Goal") . "</td><td>" . ($goal > 0 ? tt_ex_money($goal) : $no) . "</td></tr>
		</tbody></table></div></div>";
}

echo "</div>";
end_frame();
stdfoot();
?>
