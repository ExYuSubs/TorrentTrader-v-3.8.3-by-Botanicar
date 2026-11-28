<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - extras        #
#================================#
#
#  backend/extras.php - shared code of the new systems (25.11.2026):
#     1. small helpers (settings, columns, PM, admin layout)
#     2. donations (PayPal / Patreon / manual) and donor VIP
#     3. announcements (safe HTML + popup for members)
#     4. maintenance: VIP end, personal freeleech end, timed freeleech,
#        freeleech events, inactive users (runs from autoclean())
#
#  Loaded automatically by backend/functions.php. All settings are read
#  from backend/config.php ($site_config) - see config.php_ADD_THESE_LINES.txt.
#  All phrases go through tt_t() (English fallback, keys in languages/).
#

if (defined('TT_EXTRAS_LOADED'))
	return;
define('TT_EXTRAS_LOADED', 1);

/* =====================================================================
   1. HELPERS
   ===================================================================== */

/** True if a column exists (cached per request). */
function tt_ex_col($table, $column) {
	static $cache = array();
	$k = $table . '.' . $column;
	if (isset($cache[$k]))
		return $cache[$k];
	try {
		$r = @mysqli_query($GLOBALS["DBconnector"], "SHOW COLUMNS FROM `" . str_replace('`', '', $table) . "` LIKE " . tt_sqlq($column));
	} catch (\Throwable $e) {
		$r = false;
	}
	return $cache[$k] = ($r && mysqli_num_rows($r) > 0);
}

/** True if a table exists (cached per request). */
function tt_ex_table($table) {
	static $cache = array();
	if (isset($cache[$table]))
		return $cache[$table];
	try {
		$r = @mysqli_query($GLOBALS["DBconnector"], "SHOW TABLES LIKE " . tt_sqlq($table));
	} catch (\Throwable $e) {
		$r = false;
	}
	return $cache[$table] = ($r && mysqli_num_rows($r) > 0);
}

/** One row as array (or null). */
function tt_ex_row($sql) {
	$r = SQL_Query_exec($sql);
	return ($r instanceof mysqli_result) ? (mysqli_fetch_assoc($r) ?: null) : null;
}

/** First column of the first row (or $default). */
function tt_ex_val($sql, $default = 0) {
	$r = SQL_Query_exec($sql);
	if (!($r instanceof mysqli_result)) return $default;
	$row = mysqli_fetch_row($r);
	return ($row && $row[0] !== null) ? $row[0] : $default;
}

/** Positive whole numbers from a list (checkboxes). */
function tt_ex_ids($arr) {
	$out = array();
	foreach ((array)$arr as $v)
		if (is_valid_id((string)$v)) $out[(int)$v] = (int)$v;
	return array_values($out);
}

/** System private message to one member. */
function tt_ex_pm($userid, $subject, $msg) {
	$userid = (int)$userid;
	if ($userid <= 0) return;
	SQL_Query_exec("INSERT INTO messages (sender, receiver, added, subject, msg) VALUES (0, $userid, " . tt_sqlq(get_date_time()) . ", " . tt_sqlq($subject) . ", " . tt_sqlq($msg) . ")");
}

/** Money with 2 decimals + currency from config. */
function tt_ex_money($amount, $currency = null) {
	$currency = $currency ?: (string)tt_cfg('DONATE_CURRENCY', 'EUR');
	return number_format((float)$amount, 2, ',', '.') . ' ' . tt_h($currency);
}

/** Stops with "no rights" unless the user has at least $min class. */
function tt_ex_need_class($min) {
	global $CURUSER;
	if (empty($CURUSER) || get_user_class() < (int)$min)
		show_error_msg(T_("ERROR"), T_("SORRY_NO_RIGHTS_TO_ACCESS"), 1);
}

/** Stops unless this is a POST with a valid CSRF token. */
function tt_ex_need_post() {
	if ($_SERVER['REQUEST_METHOD'] !== 'POST')
		show_error_msg(T_("ERROR"), T_("SORRY_NO_RIGHTS_TO_ACCESS"), 1);
	tt_csrf_require();
}

/** onclick confirm with a safely escaped text. */
function tt_ex_confirm($msg) {
	return " onclick=\"return confirm(" . tt_h(json_encode((string)$msg)) . ");\"";
}

/** Link to a member (class colour) or "deleted". */
function tt_ex_user($id, $username) {
	if ((string)$username === '')
		return "<i>" . tt_h(tt_t("EX_DELETED_USER", "deleted")) . "</i>";
	return "<a href='account-details.php?id=" . (int)$id . "'><b>" . class_user($username) . "</b></a>";
}

/** Date in the user's time zone, "---" for empty. */
function tt_ex_date($dt, $fmt = "d.m.Y H:i") {
	if (!$dt || $dt == "0000-00-00 00:00:00") return "---";
	return date($fmt, utc_to_tz_time($dt));
}

/** Small tab bar: $tabs = array(key => label), links to $base&tab=key */
function tt_ex_tabs($base, $tabs, $active) {
	$o = "<div class='ex-tabs'>";
	foreach ($tabs as $k => $label)
		$o .= "<a href='" . $base . "&amp;tab=" . urlencode($k) . "'" . ($k === $active ? " class='is-active'" : "") . ">" . $label . "</a>";
	return $o . "</div>";
}

/** Styles of the new pages (follow the theme colours and dark/light switch through CSS variables). */
function tt_ex_assets() {
	static $done = false;
	if ($done) return;
	$done = true;
	echo <<<'CSS'
<style>
.ex-wrap{max-width:1150px;margin:12px auto;padding:0 4px}
.ex-card{background:var(--surface,#232323);border:1px solid var(--border,#3a3a3a);border-radius:var(--radius,8px);margin-bottom:16px;overflow:hidden}
.ex-card-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 16px;border-bottom:1px solid var(--border,#3a3a3a);background:var(--surface-2,#2c2c2c);flex-wrap:wrap}
.ex-card-title{font-weight:700;letter-spacing:.4px;text-transform:uppercase;display:flex;align-items:center;gap:8px}
.ex-card-title i{color:var(--accent,#4c9be8)}
.ex-card-body{padding:14px 16px}
.ex-intro{opacity:.85;line-height:1.6;margin:0 0 12px}
.ex-tabs{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 14px}
.ex-tabs a{padding:7px 14px;border:1px solid var(--border,#3a3a3a);border-radius:999px;text-decoration:none !important}
.ex-tabs a.is-active,.ex-tabs a:hover{border-color:var(--accent,#4c9be8);background:var(--surface-2,#2c2c2c)}
.ex-table-wrap{overflow-x:auto}
.ex-table{width:100%;border-collapse:collapse}
.ex-table th{text-align:left;padding:9px 12px;text-transform:uppercase;letter-spacing:.4px;opacity:.7;border-bottom:1px solid var(--border,#3a3a3a);white-space:nowrap}
.ex-table td{padding:9px 12px;border-bottom:1px solid var(--border,#3a3a3a);vertical-align:middle}
.ex-table tbody tr:hover td{background:var(--surface-2,#2c2c2c)}
.ex-c{text-align:center}
.ex-r{text-align:right}
.ex-empty{padding:22px;text-align:center;opacity:.6}
.ex-form{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
.ex-field label{display:block;font-weight:700;text-transform:uppercase;letter-spacing:.4px;margin-bottom:5px;opacity:.8}
.ex-field.is-wide{grid-column:1/-1}
.ex-input{width:100%;box-sizing:border-box;padding:8px 11px;border-radius:8px;border:1px solid var(--border,#3a3a3a);background:var(--surface-2,#2c2c2c);color:inherit;font:inherit}
.ex-input:focus{outline:none;border-color:var(--accent,#4c9be8)}
textarea.ex-input{min-height:110px;resize:vertical}
.ex-actions{display:flex;gap:10px;flex-wrap:wrap;justify-content:flex-end;margin-top:12px}
.ex-btn{display:inline-flex;align-items:center;gap:7px;padding:8px 15px;border-radius:8px;border:1px solid var(--border,#3a3a3a);background:var(--surface-2,#2c2c2c);color:inherit;font:inherit;cursor:pointer;text-decoration:none !important}
.ex-btn:hover{filter:brightness(1.12)}
.ex-btn-primary{background:var(--accent,#4c9be8);border-color:var(--accent,#4c9be8);color:#fff !important}
.ex-btn-danger{background:var(--danger,#d73a49);border-color:var(--danger,#d73a49);color:#fff !important}
.ex-btn-sm{padding:4px 9px}
.ex-pill{display:inline-block;padding:2px 9px;border-radius:999px;border:1px solid var(--border,#3a3a3a);white-space:nowrap}
.ex-good{color:#2ea44f}.ex-bad{color:var(--danger,#d73a49)}.ex-info{color:var(--accent,#4c9be8)}.ex-warn{color:#e0a800}
.ex-stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px;margin-bottom:14px}
.ex-stat{padding:12px 14px;border:1px solid var(--border,#3a3a3a);border-radius:8px;background:var(--surface,#232323)}
.ex-stat b{display:block;font-size:1.4em}
.ex-progress{height:12px;border-radius:999px;background:var(--surface-2,#2c2c2c);border:1px solid var(--border,#3a3a3a);overflow:hidden}
.ex-progress span{display:block;height:100%;background:linear-gradient(90deg,#2ea44f,#4c9be8)}
.ex-tiers{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px}
.ex-tier{border:1px solid var(--border,#3a3a3a);border-radius:10px;padding:16px;background:var(--surface,#232323);display:flex;flex-direction:column;gap:8px}
.ex-tier-icon{font-size:2.4em}
.ex-tier ul{margin:0;padding-left:18px;line-height:1.7}
.ex-gallery{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:12px}
.ex-thumb{border:1px solid var(--border,#3a3a3a);border-radius:8px;overflow:hidden;background:var(--surface,#232323);display:flex;flex-direction:column}
.ex-thumb .img{height:150px;display:flex;align-items:center;justify-content:center;background:var(--surface-2,#2c2c2c)}
.ex-thumb img{max-width:100%;max-height:150px}
.ex-thumb .meta{padding:8px;display:flex;flex-direction:column;gap:6px;word-break:break-all}
.ex-copy{display:flex;gap:4px}
.ex-copy input{flex:1;min-width:0}
</style>
CSS;
}

/** stdhead() + styles */
function tt_ex_head($title) {
	stdhead($title);
	tt_ex_assets();
}

/** Time zone for date fields in admin forms (config SITE_TIMEZONE, default Europe/Berlin). */
function tt_ex_tz() {
	$tz = (string)tt_cfg('SITE_TIMEZONE', 'Europe/Berlin');
	try { return new DateTimeZone($tz); } catch (\Throwable $e) { return new DateTimeZone('UTC'); }
}

/** "2026-11-25T14:00" (site time zone, from a datetime-local field) -> "2026-11-25 13:00:00" UTC, or null. */
function tt_ex_local_to_utc($s) {
	$s = trim((string)$s);
	if ($s === '' || !preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?$/', $s))
		return null;
	try {
		$d = new DateTime(str_replace('T', ' ', $s), tt_ex_tz());
		$d->setTimezone(new DateTimeZone('UTC'));
		return $d->format('Y-m-d H:i:s');
	} catch (\Throwable $e) {
		return null;
	}
}

/** UTC datetime from the database -> value for a datetime-local field (site time zone). */
function tt_ex_utc_to_input($dt) {
	if (!$dt || $dt == '0000-00-00 00:00:00')
		return '';
	try {
		$d = new DateTime($dt, new DateTimeZone('UTC'));
		$d->setTimezone(tt_ex_tz());
		return $d->format('Y-m-d\TH:i');
	} catch (\Throwable $e) {
		return '';
	}
}

/** UTC datetime -> text in the site time zone. */
function tt_ex_site_date($dt, $fmt = 'd.m.Y H:i') {
	$v = tt_ex_utc_to_input($dt);
	return $v === '' ? '---' : date($fmt, strtotime(str_replace('T', ' ', $v)));
}

/** Builds a site URL (SITEURL from config + path). */
function tt_ex_url($path) {
	return rtrim((string)tt_cfg('SITEURL', ''), '/') . '/' . ltrim($path, '/');
}

/* =====================================================================
   2. DONATIONS
   ===================================================================== */

/** Signature for the PayPal "custom" field (user id + HMAC, so nobody can credit another account). */
function tt_donation_custom($userid) {
	$userid = (int)$userid;
	$key = (string)tt_cfg('CSRF_SECRET', '') . '|donate';
	return $userid . '-' . substr(hash_hmac('sha256', 'donate|' . $userid, $key), 0, 16);
}

/** Returns the user id from a signed "custom" value, or 0. */
function tt_donation_custom_user($custom) {
	if (!preg_match('/^(\d+)-[a-f0-9]{16}$/', (string)$custom, $m))
		return 0;
	return hash_equals(tt_donation_custom((int)$m[1]), (string)$custom) ? (int)$m[1] : 0;
}

/** The best active tier for an amount (highest tier whose minimum is <= amount), or null. */
function tt_donation_tier_for($amount) {
	return tt_ex_row("SELECT * FROM donation_tiers WHERE active = 1 AND amount <= " . (float)$amount . " ORDER BY amount DESC LIMIT 1");
}

/** Finds a member by e-mail (Patreon e-mail first, then account e-mail). 0 if not found. */
function tt_donation_find_user($email) {
	$email = trim((string)$email);
	if ($email === '' || !validemail($email))
		return 0;
	$q = tt_sqlq($email);
	$id = (int)tt_ex_val("SELECT id FROM users WHERE patreon_email = $q AND status = 'confirmed' LIMIT 1");
	if (!$id)
		$id = (int)tt_ex_val("SELECT id FROM users WHERE email = $q AND status = 'confirmed' LIMIT 1");
	return $id;
}

/**
 * Saves a payment once (provider + txn_id are unique) and gives the rewards
 * when the member is known. Returns the donation id, 0 when it was a duplicate.
 */
function tt_donation_record($provider, $txn_id, $amount, $currency, $email, $name, $raw, $userid = 0, $note = '', $added_by = 0) {
	$provider = in_array($provider, array('paypal', 'patreon', 'manual'), true) ? $provider : 'manual';
	$txn_id = substr((string)$txn_id, 0, 128);
	if ($txn_id === '' || (float)$amount <= 0)
		return 0;
	if (!$userid)
		$userid = tt_donation_find_user($email);

	try {
		SQL_Query_exec("INSERT INTO donations (user_id, provider, txn_id, amount, currency, payer_email, payer_name, status, note, raw, created, added_by) VALUES ("
			. (int)$userid . ", '$provider', " . tt_sqlq($txn_id) . ", " . number_format((float)$amount, 2, '.', '') . ", " . tt_sqlq(strtoupper(substr((string)$currency, 0, 3))) . ", "
			. tt_sqlq(substr((string)$email, 0, 255)) . ", " . tt_sqlq(substr((string)$name, 0, 255)) . ", 'completed', " . tt_sqlq(substr((string)$note, 0, 255)) . ", "
			. tt_sqlq((string)$raw) . ", " . tt_sqlq(get_date_time()) . ", " . (int)$added_by . ")");
	} catch (\Throwable $e) {
		return 0;   // duplicate notification
	}
	$id = (int)mysqli_insert_id($GLOBALS["DBconnector"]);
	if ($id && $userid)
		tt_donation_apply($id);
	return $id;
}

/**
 * Gives the rewards of one donation (only once): donor total, upload,
 * bonus points, personal freeleech, VIP days / VIP class, permanent VIP.
 */
function tt_donation_apply($donation_id) {
	$d = tt_ex_row("SELECT * FROM donations WHERE id = " . (int)$donation_id . " AND applied = 0 AND status = 'completed' AND user_id > 0");
	if (!$d) return false;
	$uid = (int)$d["user_id"];
	$u = tt_ex_row("SELECT * FROM users WHERE id = $uid");
	if (!$u) return false;

	// lock the donation first, so two requests can never give the rewards twice
	SQL_Query_exec("UPDATE donations SET applied = 1, applied_at = " . tt_sqlq(get_date_time()) . " WHERE id = " . (int)$d["id"] . " AND applied = 0");
	if (mysqli_affected_rows($GLOBALS["DBconnector"]) < 1)
		return false;

	$amount = (float)$d["amount"];
	$tier = $d["tier_id"] ? tt_ex_row("SELECT * FROM donation_tiers WHERE id = " . (int)$d["tier_id"]) : tt_donation_tier_for($amount);
	if ($tier && !$d["tier_id"])
		SQL_Query_exec("UPDATE donations SET tier_id = " . (int)$tier["id"] . " WHERE id = " . (int)$d["id"]);

	$set = array("donor_total = donor_total + " . number_format($amount, 2, '.', ''));
	if (tt_ex_col('users', 'donated'))
		$set[] = "donated = donated + " . number_format($amount, 2, '.', '');   // keeps the donor star of class_user()

	$lines = array();
	$vipclass = (int)tt_cfg('DONATE_VIP_CLASS', 4);
	if ($tier) {
		if ((int)$tier["upload_gb"] > 0) {
			$set[] = "uploaded = uploaded + " . sprintf('%.0f', (int)$tier["upload_gb"] * 1073741824);
			$lines[] = sprintf(tt_t("DON_PM_UPLOAD", "Upload: +%s GB"), (int)$tier["upload_gb"]);
		}
		$bcol = preg_replace('/[^a-z0-9_]/i', '', (string)tt_cfg('DONATE_BONUS_COLUMN', 'seedbonus'));
		if ((int)$tier["bonus_points"] > 0 && $bcol !== '' && tt_ex_col('users', $bcol)) {
			$set[] = "`$bcol` = `$bcol` + " . (int)$tier["bonus_points"];
			$lines[] = sprintf(tt_t("DON_PM_BONUS", "Bonus points: +%s"), number_format((int)$tier["bonus_points"]));
		}
		if ((int)$tier["freeleech_days"] > 0) {
			$set[] = "freeleech_until = DATE_ADD(GREATEST(COALESCE(freeleech_until, UTC_TIMESTAMP()), UTC_TIMESTAMP()), INTERVAL " . (int)$tier["freeleech_days"] . " DAY)";
			$lines[] = sprintf(tt_t("DON_PM_FREELEECH", "Personal freeleech: %s days"), (int)$tier["freeleech_days"]);
		}
		if ((int)$tier["vip_days"] > 0) {
			$set[] = "vip_until = DATE_ADD(GREATEST(COALESCE(vip_until, UTC_TIMESTAMP()), UTC_TIMESTAMP()), INTERVAL " . (int)$tier["vip_days"] . " DAY)";
			$set[] = "vip_reminded = 0";
			// staff and higher classes keep their class; lower classes become VIP
			if ((int)$u["class"] < $vipclass) {
				$set[] = "vip_old_class = " . ((int)$u["vip_old_class"] > 0 ? (int)$u["vip_old_class"] : (int)$u["class"]);
				$set[] = "class = $vipclass";
			}
			$lines[] = sprintf(tt_t("DON_PM_VIP", "VIP: %s days"), (int)$tier["vip_days"]);
		}
	}

	// permanent VIP after DONATE_LIFETIME_AMOUNT in total (0 = off)
	$lifetime = (float)tt_cfg('DONATE_LIFETIME_AMOUNT', 0);
	if ($lifetime > 0 && !(int)$u["donor_lifetime"] && ((float)$u["donor_total"] + $amount) >= $lifetime) {
		$set[] = "donor_lifetime = 1";
		$lclass = (int)tt_cfg('DONATE_LIFETIME_CLASS', $vipclass);
		if ((int)$u["class"] < $lclass) {
			$set[] = "class = $lclass";
			$set[] = "vip_old_class = 0";
		}
		$lines[] = tt_t("DON_PM_LIFETIME", "Thank you! You now have permanent VIP status.");
	}

	SQL_Query_exec("UPDATE users SET " . implode(", ", $set) . " WHERE id = $uid");

	$msg = sprintf(tt_t("DON_PM_THANKS", "Thank you for your donation of %s!"), tt_ex_money($amount, $d["currency"]));
	if ($tier)
		$msg .= "\n\n" . sprintf(tt_t("DON_PM_TIER", "Your tier: %s"), $tier["name"]) . "\n" . implode("\n", $lines);
	tt_ex_pm($uid, tt_t("DON_PM_SUBJECT", "Thank you for your donation"), $msg);
	write_log("Donation #" . (int)$d["id"] . " (" . tt_h($d["provider"]) . ", " . number_format($amount, 2) . " " . tt_h($d["currency"]) . ") applied for user ID $uid");
	return true;
}

/** Sum of completed donations of the current month (UTC). */
function tt_donation_month_total() {
	return (float)tt_ex_val("SELECT SUM(amount) FROM donations WHERE status = 'completed' AND created >= " . tt_sqlq(gmdate('Y-m-01 00:00:00')), 0);
}

/** PayPal is usable: switched on in config.php and a valid receiver e-mail. */
function tt_donation_paypal_ready() {
	return (bool)tt_cfg('PAYPAL_ENABLED', false) && validemail((string)tt_cfg('PAYPAL_EMAIL', ''));
}

/** Patreon is usable: switched on in config.php and an https:// page address. */
function tt_donation_patreon_ready() {
	return (bool)tt_cfg('PATREON_ENABLED', false) && preg_match('~^https://(www\.)?patreon\.com/~i', (string)tt_cfg('PATREON_URL', ''));
}

/**
 * PayPal donation form for a member (the member id is signed in "custom",
 * so the payment is credited to him automatically by donate-ipn.php).
 *  $mode 'fixed' = fixed amount, 'input' = amount field here,
 *        'open'  = the amount is entered on the PayPal page.
 * The form posts to PayPal in a new tab; the CSRF filter adds tokens only
 * to forms of this site, so nothing private is sent.
 */
function tt_donation_paypal_form($userid, $amount = 0, $label = '', $mode = 'fixed', $btnClass = 'ex-btn ex-btn-primary', $btnText = null, $btnStyle = 'width:100%;justify-content:center') {
	global $site_config;
	$url = tt_cfg('PAYPAL_SANDBOX', false) ? "https://www.sandbox.paypal.com/cgi-bin/webscr" : "https://www.paypal.com/cgi-bin/webscr";
	$item = sprintf(tt_t("DON_ITEM_NAME", "Donation to %s"), $site_config['SITENAME'] ?? '') . ($label !== '' ? " - $label" : "");
	// target _blank: PayPal opens in a new tab, the tracker stays open
	$o = "<form method='post' action='" . tt_h($url) . "' target='_blank' rel='noopener' class='don-pp-form'>"
		. "<input type='hidden' name='cmd' value='_donations' />"
		. "<input type='hidden' name='business' value='" . tt_h(tt_cfg('PAYPAL_EMAIL', '')) . "' />"
		. "<input type='hidden' name='item_name' value='" . tt_h($item) . "' />"
		. "<input type='hidden' name='currency_code' value='" . tt_h((string)tt_cfg('DONATE_CURRENCY', 'EUR')) . "' />"
		. "<input type='hidden' name='custom' value='" . tt_h(tt_donation_custom($userid)) . "' />"
		. "<input type='hidden' name='no_shipping' value='1' />"
		. "<input type='hidden' name='charset' value='utf-8' />"
		. "<input type='hidden' name='notify_url' value='" . tt_h(tt_ex_url('donate-ipn.php')) . "' />"
		. "<input type='hidden' name='return' value='" . tt_h(tt_ex_url('donate.php?thanks=1')) . "' />"
		. "<input type='hidden' name='cancel_return' value='" . tt_h(tt_ex_url('donate.php')) . "' />";
	if ($mode === 'fixed')
		$o .= "<input type='hidden' name='amount' value='" . number_format((float)$amount, 2, '.', '') . "' />";
	elseif ($mode === 'input')
		$o .= "<input type='number' name='amount' min='1' step='0.01' class='ex-input' placeholder='" . tt_h(tt_t("DON_AMOUNT", "Amount")) . " (" . tt_h((string)tt_cfg('DONATE_CURRENCY', 'EUR')) . ")' required='required' style='margin-bottom:8px' />";
	return $o . "<button type='submit' class='" . tt_h($btnClass) . "' style='" . tt_h($btnStyle) . "'><i class='fa-brands fa-paypal'></i> "
		. ($btnText ?? tt_t("DON_PAY_PAYPAL", "Donate with PayPal")) . "</button></form>";
}

/** Personal freeleech of a member (for announce.php): true while freeleech_until is in the future. */
function tt_user_personal_freeleech($user) {
	$until = is_array($user) ? ($user['freeleech_until'] ?? null) : tt_ex_val("SELECT freeleech_until FROM users WHERE id = " . (int)$user, null);
	return $until && $until !== '0000-00-00 00:00:00' && strtotime($until . ' UTC') > time();
}

/* =====================================================================
   3. ANNOUNCEMENTS
   ===================================================================== */

/** Cleans announcement HTML: keeps formatting and images, removes scripts, events, javascript: links. */
function tt_ann_clean($html) {
	$html = strip_tags((string)$html, '<b><i><u><s><strong><em><br><p><div><span><center><a><img><ul><ol><li><h3><h4><hr><blockquote><font>');
	$html = preg_replace('~\s(on[a-z]+|style|formaction|srcdoc)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $html);
	$html = preg_replace_callback('~\s(href|src)\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', function ($m) {
		$url = ($m[3] ?? '') !== '' ? $m[3] : (($m[4] ?? '') !== '' ? $m[4] : ($m[5] ?? ''));
		$url = html_entity_decode($url, ENT_QUOTES, 'UTF-8');
		$check = strtolower(preg_replace('~[\s\x00-\x1F]+~', '', $url));
		if (preg_match('~^(javascript|data|vbscript):~', $check))
			return '';
		return ' ' . strtolower($m[1]) . "='" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . "'";
	}, $html);
	return $html;
}

/**
 * Popup with the newest unread announcement for the logged in member.
 * Put  <?php if (function_exists('tt_announcements_render')) echo tt_announcements_render(); ?>
 * in the footer of the theme (themes/<theme>/footer.php).
 */
function tt_announcements_render() {
	global $CURUSER;
	if (empty($CURUSER['id']) || !tt_ex_table('announcements'))
		return '';
	$uid = (int)$CURUSER['id'];
	$cls = (int)$CURUSER['class'];
	$now = tt_sqlq(get_date_time());
	$a = tt_ex_row("SELECT a.* FROM announcements a LEFT JOIN announcement_reads r ON r.ann_id = a.id AND r.user_id = $uid
		WHERE a.active = 1 AND r.ann_id IS NULL AND a.min_class <= $cls AND (a.max_class = 0 OR a.max_class >= $cls)
		AND (a.starts IS NULL OR a.starts <= $now) AND (a.ends IS NULL OR a.ends >= $now)
		ORDER BY a.id DESC LIMIT 1");
	if (!$a)
		return '';
	$icons = array('info' => 'fa-circle-info', 'success' => 'fa-circle-check', 'warning' => 'fa-triangle-exclamation', 'danger' => 'fa-circle-exclamation');
	$style = isset($icons[$a['style']]) ? $a['style'] : 'info';
	$id = (int)$a['id'];
	return "
<style>
.tt-ann-back{position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9998;display:flex;align-items:center;justify-content:center;padding:16px}
.tt-ann{max-width:620px;width:100%;max-height:85vh;overflow:auto;background:var(--surface,#232323);color:inherit;border:1px solid var(--border,#3a3a3a);border-top:4px solid var(--tt-ann-c);border-radius:10px;box-shadow:0 10px 40px rgba(0,0,0,.5)}
.tt-ann.is-info{--tt-ann-c:var(--accent,#4c9be8)}.tt-ann.is-success{--tt-ann-c:#2ea44f}.tt-ann.is-warning{--tt-ann-c:#e0a800}.tt-ann.is-danger{--tt-ann-c:var(--danger,#d73a49)}
.tt-ann-head{display:flex;align-items:center;gap:10px;padding:14px 18px;border-bottom:1px solid var(--border,#3a3a3a);font-weight:700}
.tt-ann-head i{color:var(--tt-ann-c);font-size:1.4em}
.tt-ann-body{padding:16px 18px;line-height:1.6}
.tt-ann-body img{max-width:100%;height:auto}
.tt-ann-foot{padding:12px 18px;border-top:1px solid var(--border,#3a3a3a);text-align:right}
.tt-ann-foot button{padding:8px 18px;border-radius:8px;border:0;background:var(--tt-ann-c);color:#fff;cursor:pointer;font:inherit}
</style>
<div class='tt-ann-back' id='tt-ann-back' role='dialog' aria-modal='true' aria-labelledby='tt-ann-title'>
	<div class='tt-ann is-$style'>
		<div class='tt-ann-head' id='tt-ann-title'><i class='fa-solid " . $icons[$style] . "'></i>" . tt_h($a['title']) . "</div>
		<div class='tt-ann-body'>" . tt_ann_clean($a['body']) . "</div>
		<form class='tt-ann-foot' method='post' action='announcement-read.php' id='tt-ann-form'>
			<input type='hidden' name='id' value='$id' />
			<input type='hidden' name='returnto' value='" . tt_h($_SERVER['REQUEST_URI'] ?? 'index.php') . "' />
			<button type='submit'>" . tt_h(tt_t("ANN_OK", "OK, I have read it")) . "</button>
		</form>
	</div>
</div>
<script>
(function () {
	var f = document.getElementById('tt-ann-form');
	if (!f || !window.fetch || !window.FormData) return;
	f.addEventListener('submit', function (e) {
		e.preventDefault();
		var d = new FormData(f); d.append('ajax', '1');
		fetch(f.action, {method: 'POST', body: d, credentials: 'same-origin'}).finally(function () {
			var b = document.getElementById('tt-ann-back'); if (b) b.remove();
		});
	});
})();
</script>";
}

/* =====================================================================
   4. MAINTENANCE  (called from autoclean() in backend/functions.php,
      and from "Force clean" in the admin panel)
   ===================================================================== */

/** Runs all automatic jobs of the new systems. Every part is safe if its table/columns are missing. */
function tt_extras_maintenance() {
	try { tt_maint_vip(); } catch (\Throwable $e) { error_log("tt_maint_vip: " . $e->getMessage()); }
	try { tt_maint_freeleech(); } catch (\Throwable $e) { error_log("tt_maint_freeleech: " . $e->getMessage()); }
	try { tt_maint_inactive(); } catch (\Throwable $e) { error_log("tt_maint_inactive: " . $e->getMessage()); }
	try { tt_maint_hnr(); } catch (\Throwable $e) { error_log("tt_maint_hnr: " . $e->getMessage()); }
	try { tt_maint_slots(); } catch (\Throwable $e) { error_log("tt_maint_slots: " . $e->getMessage()); }
	try { tt_maint_doubleup(); } catch (\Throwable $e) { error_log("tt_maint_doubleup: " . $e->getMessage()); }
}

/** VIP reminders, VIP end (old class back), personal freeleech end. */
function tt_maint_vip() {
	if (!tt_ex_col('users', 'vip_until'))
		return;
	$vipclass = (int)tt_cfg('DONATE_VIP_CLASS', 4);
	$now = tt_sqlq(get_date_time());

	// reminder X days before the end (once)
	$days = (int)tt_cfg('DONATE_VIP_REMIND_DAYS', 3);
	if ($days > 0) {
		$res = SQL_Query_exec("SELECT id, vip_until FROM users WHERE vip_until IS NOT NULL AND donor_lifetime = 0 AND vip_reminded = 0 AND vip_until > $now AND vip_until <= DATE_ADD($now, INTERVAL $days DAY) LIMIT 200");
		while ($u = mysqli_fetch_assoc($res)) {
			tt_ex_pm($u["id"], tt_t("DON_PM_VIP_SOON_SUBJ", "Your VIP status ends soon"),
				sprintf(tt_t("DON_PM_VIP_SOON", "Your VIP status ends on %s (UTC). Thank you for your support - with a new donation the time is extended."), $u["vip_until"]));
			SQL_Query_exec("UPDATE users SET vip_reminded = 1 WHERE id = " . (int)$u["id"]);
		}
	}

	// VIP ended -> old class back (only if the member still has the VIP class)
	$res = SQL_Query_exec("SELECT id, class, vip_old_class FROM users WHERE vip_until IS NOT NULL AND donor_lifetime = 0 AND vip_until <= $now LIMIT 500");
	while ($u = mysqli_fetch_assoc($res)) {
		$set = array("vip_until = NULL", "vip_old_class = 0", "vip_reminded = 0");
		if ((int)$u["class"] == $vipclass && (int)$u["vip_old_class"] > 0)
			$set[] = "class = " . (int)$u["vip_old_class"];
		SQL_Query_exec("UPDATE users SET " . implode(", ", $set) . " WHERE id = " . (int)$u["id"]);
		tt_ex_pm($u["id"], tt_t("DON_PM_VIP_END_SUBJ", "Your VIP status has ended"), tt_t("DON_PM_VIP_END", "Your VIP status from donations has ended. Thank you for your support!"));
		write_log("Donor VIP of user ID " . (int)$u["id"] . " has ended");
	}

	// personal freeleech ended
	if (tt_ex_col('users', 'freeleech_until'))
		SQL_Query_exec("UPDATE users SET freeleech_until = NULL WHERE freeleech_until IS NOT NULL AND freeleech_until <= $now");
}

/** Timed freeleech of single torrents and site-wide freeleech events. */
function tt_maint_freeleech() {
	if (!tt_ex_col('torrents', 'freeleech_until'))
		return;
	$now = tt_sqlq(get_date_time());

	$hasEvents = tt_ex_table('freeleech_events');
	$running = $hasEvents ? (int)tt_ex_val("SELECT COUNT(*) FROM freeleech_events WHERE status = 'active' AND ends > $now") : 0;

	// timed freeleech of single torrents ended (during an event it becomes event freeleech)
	if ($running)
		SQL_Query_exec("UPDATE torrents SET freeleech_until = NULL, freeleech_event = 1 WHERE freeleech_until IS NOT NULL AND freeleech_until <= $now AND freeleech_event = 0");
	else
		SQL_Query_exec("UPDATE torrents SET freeleech = 0, freeleech_until = NULL WHERE freeleech_until IS NOT NULL AND freeleech_until <= $now AND freeleech_event = 0");

	if (!$hasEvents)
		return;

	// torrents uploaded during a running event get freeleech too
	if ($running)
		SQL_Query_exec("UPDATE torrents SET freeleech = 1, freeleech_event = 1 WHERE freeleech = 0 AND external = 'no'");

	// event ended -> only torrents that got freeleech FROM the event lose it
	$res = SQL_Query_exec("SELECT id FROM freeleech_events WHERE status = 'active' AND ends <= $now");
	while ($e = mysqli_fetch_assoc($res)) {
		SQL_Query_exec("UPDATE freeleech_events SET status = 'done' WHERE id = " . (int)$e["id"]);
		$still = (int)tt_ex_val("SELECT COUNT(*) FROM freeleech_events WHERE status = 'active'");
		if (!$still)
			SQL_Query_exec("UPDATE torrents SET freeleech = 0, freeleech_event = 0 WHERE freeleech_event = 1");
		write_log("Freeleech event #" . (int)$e["id"] . " has ended");
	}

	// event started -> every local torrent without freeleech gets it (marked as event freeleech)
	$res = SQL_Query_exec("SELECT id FROM freeleech_events WHERE status = 'pending' AND starts <= $now AND ends > $now");
	while ($e = mysqli_fetch_assoc($res)) {
		SQL_Query_exec("UPDATE freeleech_events SET status = 'active' WHERE id = " . (int)$e["id"]);
		SQL_Query_exec("UPDATE torrents SET freeleech = 1, freeleech_event = 1 WHERE freeleech = 0 AND external = 'no'");
		write_log("Freeleech event #" . (int)$e["id"] . " has started");
	}
	// pending events whose end already passed are closed
	SQL_Query_exec("UPDATE freeleech_events SET status = 'done' WHERE status = 'pending' AND ends <= $now");
}

/** Sends the "we miss you" e-mail to one member and logs it. */
function tt_inactive_mail($u) {
	global $site_config;
	if (!validemail($u["email"] ?? ''))
		return false;
	$days = (int)floor((time() - sql_timestamp_to_unix_timestamp($u["last_access"])) / 86400);
	$sitename = (string)($site_config["SITENAME"] ?? '');
	$siteurl  = rtrim((string)($site_config["SITEURL"] ?? ''), '/');
	$subject = sprintf(tt_t("INACT_MAIL_SUBJECT", "We miss you at %s"), $sitename);
	$body = nl2br(tt_h(sprintf(tt_t("INACT_MAIL_BODY", "Hello %1\$s,\n\nyou have not visited %2\$s for %3\$s days. Your account is still waiting for you.\nPlease log in at %4\$s so that your account stays active.\n\nGreetings,\nthe %2\$s team"), $u["username"], $sitename, $days, $siteurl)));
	$from = preg_replace('/[^A-Za-z0-9@._+\-]/', '', (string)($site_config["SITEEMAIL"] ?? ''));
	sendmail($u["email"], $subject, $body, "Content-type: text/html; charset=utf-8", "-f" . $from);
	SQL_Query_exec("INSERT INTO inactive_notices (user_id, sent_at, type) VALUES (" . (int)$u["id"] . ", " . tt_sqlq(get_date_time()) . ", 'mail')");
	return true;
}

/** Automatic reminders / disabling of inactive members (only when switched on in config.php). */
function tt_maint_inactive() {
	if (!tt_ex_table('inactive_notices'))
		return;
	$days     = max(1, (int)tt_cfg('INACTIVE_DAYS', 90));
	$maxclass = (int)tt_cfg('INACTIVE_MAX_CLASS', 3);
	$repeat   = max(1, (int)tt_cfg('INACTIVE_REMIND_REPEAT_DAYS', 30));
	$now = tt_sqlq(get_date_time());

	if (tt_cfg('INACTIVE_AUTO_MAIL', false)) {
		$res = SQL_Query_exec("SELECT u.id, u.username, u.email, u.last_access FROM users u
			WHERE u.enabled = 'yes' AND u.status = 'confirmed' AND u.class <= $maxclass AND u.last_access < DATE_SUB($now, INTERVAL $days DAY)
			AND NOT EXISTS (SELECT 1 FROM inactive_notices n WHERE n.user_id = u.id AND n.sent_at > DATE_SUB($now, INTERVAL $repeat DAY))
			LIMIT " . max(1, (int)tt_cfg('INACTIVE_MAILS_PER_RUN', 30)));
		while ($u = mysqli_fetch_assoc($res))
			tt_inactive_mail($u);
	}

	$dis = (int)tt_cfg('INACTIVE_AUTO_DISABLE_DAYS', 0);
	if ($dis > 0) {
		// a reminder was sent more than $dis days ago and the member has not logged in since then
		$res = SQL_Query_exec("SELECT DISTINCT u.id FROM users u INNER JOIN inactive_notices n ON n.user_id = u.id AND n.type = 'mail'
			WHERE u.enabled = 'yes' AND u.status = 'confirmed' AND u.class <= $maxclass AND n.sent_at < DATE_SUB($now, INTERVAL $dis DAY) AND u.last_access < n.sent_at LIMIT 200");
		while ($u = mysqli_fetch_assoc($res)) {
			SQL_Query_exec("UPDATE users SET enabled = 'no' WHERE id = " . (int)$u["id"]);
			SQL_Query_exec("INSERT INTO inactive_notices (user_id, sent_at, type) VALUES (" . (int)$u["id"] . ", $now, 'disable')");
			write_log("Inactive account ID " . (int)$u["id"] . " has been disabled by System");
		}
	}
}

/* =====================================================================
   5. SNATCH LISTS  (used by snatchlist.php and snatched.php)
   The columns of the table snatched differ between installations, so
   they are detected (tt_snatch_cols()): member, torrent, uploaded,
   downloaded, seed time, start / last action, hnr, completed, id.
   A missing column is shown as empty instead of breaking the page.
   ===================================================================== */

/** Real column names of the snatched table (first match of every list), '' if missing. */
function tt_snatch_cols() {
	static $c = null;
	if ($c !== null)
		return $c;
	$want = array(
		'id'        => array('id', 'sid'),
		'uid'       => array('uid', 'userid', 'user_id', 'user'),
		'tid'       => array('tid', 'torrentid', 'torrent_id', 'torrent'),
		'uload'     => array('uload', 'uploaded'),
		'dload'     => array('dload', 'downloaded'),
		'ltime'     => array('ltime', 'seedtime', 'seed_time'),
		'stime'     => array('stime', 'start_time', 'startdat'),
		'utime'     => array('utime', 'last_action', 'last_time', 'completedat'),
		'hnr'       => array('hnr'),
		'completed' => array('completed', 'finished'),
	);
	$c = array();
	foreach ($want as $key => $names) {
		$c[$key] = '';
		foreach ($names as $n)
			if (tt_ex_col('snatched', $n)) { $c[$key] = $n; break; }
	}
	return $c;
}

/** "s.`column`" or a fallback SQL value when the column is missing. */
function tt_snatch_c($key, $fallback = "0") {
	$c = tt_snatch_cols();
	return $c[$key] !== '' ? "s.`" . $c[$key] . "`" : $fallback;
}

/** Condition "this member" / "this torrent" (1=0 when the column is missing). */
function tt_snatch_user_sql($uid) {
	return tt_snatch_cols()['uid'] !== '' ? tt_snatch_c('uid') . " = " . (int)$uid : "1=0";
}
function tt_snatch_torrent_sql($tid) {
	return tt_snatch_cols()['tid'] !== '' ? tt_snatch_c('tid') . " = " . (int)$tid : "1=0";
}

/** SQL condition for a status filter: seeding, leeching, completed, hnr. */
function tt_snatch_status_sql($status) {
	$c = tt_snatch_cols();
	if ($c['uid'] === '' || $c['tid'] === '')
		return "1=1";
	$u = tt_snatch_c('uid'); $t = tt_snatch_c('tid');
	$seed  = "EXISTS (SELECT 1 FROM peers p WHERE p.userid = $u AND p.torrent = $t AND p.seeder = 'yes')";
	$leech = "EXISTS (SELECT 1 FROM peers p WHERE p.userid = $u AND p.torrent = $t AND p.seeder = 'no')";
	switch ($status) {
		case 'seeding':   return $seed;
		case 'leeching':  return $leech;
		case 'completed': return $c['completed'] !== '' ? tt_snatch_c('completed') . " = 1" : ($c['dload'] !== '' ? tt_snatch_c('dload') . " > 0 AND NOT $leech" : "NOT $leech");
		case 'hnr':       return $c['hnr'] !== '' ? tt_snatch_c('hnr') . " = 'yes'" : "1=0";
	}
	return "1=1";
}

/** Key of one snatch row for checkboxes: the id, or "uid-tid" when there is no id column. */
function tt_snatch_key($row) {
	return ($row['_id'] !== null && $row['_id'] !== '') ? (string)(int)$row['_id'] : (int)$row['_uid'] . '-' . (int)$row['_tid'];
}

/** SQL condition for a list of keys from tt_snatch_key(). */
function tt_snatch_keys_sql($keys) {
	$c = tt_snatch_cols();
	$ids = array(); $pairs = array();
	foreach ((array)$keys as $k) {
		$k = (string)$k;
		if ($c['id'] !== '' && ctype_digit($k))
			$ids[] = (int)$k;
		elseif (preg_match('/^(\d+)-(\d+)$/', $k, $m) && $c['uid'] !== '' && $c['tid'] !== '')
			$pairs[] = "(`" . $c['uid'] . "` = " . (int)$m[1] . " AND `" . $c['tid'] . "` = " . (int)$m[2] . ")";
	}
	$parts = array();
	if ($ids)   $parts[] = "`" . $c['id'] . "` IN (" . implode(",", array_unique($ids)) . ")";
	if ($pairs) $parts[] = implode(" OR ", array_slice($pairs, 0, 500));
	return $parts ? "(" . implode(" OR ", $parts) . ")" : "";
}

/** Unix time or datetime from the table -> date in the user's time zone. */
function tt_snatch_time($v) {
	if ($v === null || $v === '' || $v === '0' || $v === 0 || $v === '0000-00-00 00:00:00')
		return "---";
	$dt = ctype_digit((string)$v) ? gmdate('Y-m-d H:i:s', (int)$v) : (string)$v;
	return date('d.m.Y H:i', utc_to_tz_time($dt));
}

/**
 * Table of snatches. $showUser: column with the member, $checkbox:
 * checkboxes for staff actions (value = tt_snatch_key()).
 */
function tt_snatch_table($where, $limit, $showUser, $checkbox = false) {
	global $CURUSER;
	$c = tt_snatch_cols();
	if ($c['uid'] === '' || $c['tid'] === '')
		return "<div class='ex-empty'>" . tt_t("SN_TABLE_UNKNOWN", "The table snatched has no member / torrent column.") . "</div>";

	$need = max(1, (int)tt_cfg('SNATCH_SEED_HOURS', tt_cfg('HNR_SEED_HOURS', 48))) * 3600;
	$u = tt_snatch_c('uid'); $t = tt_snatch_c('tid');
	$order = array();
	foreach (array('utime', 'stime', 'id') as $k)
		if ($c[$k] !== '') $order[] = tt_snatch_c($k) . " DESC";
	$order[] = "$t DESC";

	$sql = "SELECT " . tt_snatch_c('id', "NULL") . " AS _id, $u AS _uid, $t AS _tid,
		" . tt_snatch_c('uload') . " AS _up, " . tt_snatch_c('dload') . " AS _down, " . tt_snatch_c('ltime') . " AS _seed,
		" . tt_snatch_c('utime', "NULL") . " AS _last, " . tt_snatch_c('hnr', "'no'") . " AS _hnr, " . tt_snatch_c('completed') . " AS _done,
		" . (tt_ex_col('snatched', 'done') ? "s.done" : "'no'") . " AS _ok, " . (tt_ex_col('snatched', 'ctime') ? "s.ctime" : "0") . " AS _ctime,
		us.username, t.name AS tname, t.size, t.external AS _ext,
		EXISTS (SELECT 1 FROM peers p WHERE p.userid = $u AND p.torrent = $t AND p.seeder = 'yes') AS is_seed,
		EXISTS (SELECT 1 FROM peers p WHERE p.userid = $u AND p.torrent = $t AND p.seeder = 'no') AS is_leech
		FROM snatched s LEFT JOIN users us ON us.id = $u LEFT JOIN torrents t ON t.id = $t
		WHERE $where ORDER BY " . implode(", ", $order) . " $limit";

	try {
		$res = SQL_Query_exec($sql);
	} catch (\Throwable $e) {
		$res = null;
	}
	if (!($res instanceof mysqli_result)) {
		// the page stays usable; staff sees the database message
		$err = mysqli_error($GLOBALS["DBconnector"]);
		return "<div class='tt-notice is-danger'><i class='fa-solid fa-triangle-exclamation'></i><div class='tt-notice-body'>" . tt_t("SN_QUERY_FAILED", "The snatch list could not be loaded.")
			. ((get_user_class() >= 8 && $err !== '') ? "<br /><span style='opacity:.8'>" . tt_h($err) . "</span>" : "") . "</div></div>";
	}
	if (!mysqli_num_rows($res))
		return "<div class='ex-empty'>" . tt_t("SN_NONE", "Nothing found.") . "</div>";

	$o = "<div class='ex-table-wrap'><table class='ex-table'><thead><tr>" . ($checkbox ? "<th><input type='checkbox' onclick=\"document.querySelectorAll('input[name=\\'ids[]\\']').forEach(function(c){c.checked=this.checked}.bind(this))\" /></th>" : "")
		. ($showUser ? "<th>" . tt_t("EX_MEMBER", "Member") . "</th>" : "") . "<th>" . tt_t("SN_TORRENT", "Torrent") . "</th><th class='ex-r'>" . T_("UPLOADED") . "</th><th class='ex-r'>" . T_("DOWNLOADED") . "</th><th class='ex-c'>" . T_("RATIO") . "</th>
		<th style='min-width:150px'>" . tt_t("SN_SEED_TIME", "Seed time") . "</th><th>" . tt_t("EX_STATUS", "Status") . "</th><th>" . tt_t("SN_LAST_ACTION", "Last action") . "</th></tr></thead><tbody>";
	while ($s = mysqli_fetch_assoc($res)) {
		$ltime = (int)$s['_seed'];
		$pct = min(100, (int)round($ltime / $need * 100));
		// Hit & Run rule: the upload on this torrent counts too (HNR_RATIO x size)
		if ((float)$s['size'] > 0)
			$pct = max($pct, min(100, (int)round((float)$s['_up'] / ((float)$s['size'] * max(0.1, (float)tt_cfg('HNR_RATIO', 1.0))) * 100)));
		$up = (float)$s['_up']; $down = (float)$s['_down'];
		$ratio = ($down > 0) ? number_format($up / $down, 2) : ($up > 0 ? "Inf." : "---");
		$badges = array();
		if ($s['is_seed'])  $badges[] = "<span class='ex-pill ex-good'><i class='fa-solid fa-arrow-up'></i> " . tt_t("SN_SEEDING", "seeding") . "</span>";
		if ($s['is_leech']) $badges[] = "<span class='ex-pill ex-info'><i class='fa-solid fa-arrow-down'></i> " . tt_t("SN_LEECHING", "leeching") . "</span>";
		if ($c['completed'] !== '' && (int)$s['_done']) $badges[] = "<span class='ex-pill'><i class='fa-solid fa-check'></i> " . tt_t("SN_COMPLETED", "completed") . "</span>";
		if ($s['_ok'] === 'yes' && (int)$s['_done'] && $s['_hnr'] !== 'yes' && ($s['_ext'] ?? 'no') !== 'yes')
			$badges[] = "<span class='ex-pill ex-good'><i class='fa-solid fa-shield-halved'></i> " . tt_t("HNRX_OK", "seed goal met") . "</span>";
		elseif ($s['_ok'] === 'no' && (int)$s['_done'] && (int)$s['_ctime'] > 0 && $s['_hnr'] !== 'yes')
			$badges[] = "<span class='ex-pill ex-warn' title='" . tt_h(tt_t("HNRX_DEADLINE", "deadline")) . "'><i class='fa-solid fa-hourglass-half'></i> " . gmdate("d.m.Y", (int)$s['_ctime'] + max(1, (int)tt_cfg('HNR_DAYS', 14)) * 86400) . "</span>";
		if ($s['_hnr'] == 'yes') $badges[] = "<span class='ex-pill ex-bad'><i class='fa-solid fa-person-running'></i> H&amp;R</span>";
		if (!$badges) $badges[] = "<span class='ex-pill' style='opacity:.7'>" . tt_t("SN_INACTIVE", "inactive") . "</span>";
		$o .= "<tr>" . ($checkbox ? "<td><input type='checkbox' name='ids[]' value='" . tt_h(tt_snatch_key($s)) . "' /></td>" : "")
			. ($showUser ? "<td>" . tt_ex_user($s['_uid'], $s['username']) . "</td>" : "")
			. "<td><a href='torrents-details.php?id=" . (int)$s['_tid'] . "'>" . tt_h(CutName((string)($s['tname'] ?? ('#' . (int)$s['_tid'])), 60)) . "</a>" . ($s['size'] ? "<br /><span style='opacity:.7'>" . mksize($s['size']) . "</span>" : "") . "</td>
			<td class='ex-r ex-good'>" . ($c['uload'] !== '' ? mksize($up) : "---") . "</td><td class='ex-r ex-bad'>" . ($c['dload'] !== '' ? mksize($down) : "---") . "</td><td class='ex-c'>$ratio</td>
			<td>" . ($c['ltime'] !== '' ? "<div class='ex-progress' title='$pct%'><span style='width:$pct%'></span></div><span style='opacity:.8'>" . mkprettytime($ltime) . " / " . mkprettytime($need) . "</span>" : "---") . "</td>
			<td>" . implode(" ", $badges) . "</td><td>" . tt_snatch_time($s['_last']) . "</td></tr>";
	}
	return $o . "</tbody></table></div>";
}


/* =====================================================================
   6. HIT & RUN  (27.11.2026)
   Runs with the site cleanup (tt_extras_maintenance). announce.php keeps
   the snatched rows up to date (seed time, finish time, last seeding);
   this part only decides:
     - obligation fulfilled: HNR_SEED_HOURS of seeding OR uploaded
       HNR_RATIO x torrent size on that torrent -> done (a Hit & Run is
       removed, the member gets a PM)
     - no obligation: external torrents, the uploader, staff
       (class >= HNR_EXEMPT_CLASS), downloads that never finished
     - not seeding for HNR_WARN_HOURS -> one warning PM per torrent
     - the obligation can no longer be met before the deadline
       (finish + HNR_DAYS) -> Hit & Run (PM); seeding later still removes it
   Settings (config.php, defaults in brackets): HNR_ENABLED (true),
   HNR_SEED_HOURS (48), HNR_DAYS (14), HNR_RATIO (1.0), HNR_WARN_HOURS (12),
   HNR_EXEMPT_CLASS (5), HNR_MAX (3, used by announce.php / download.php)
   ===================================================================== */

/** Hit & Run settings with their defaults. */
function tt_hnr_cfg() {
	return array(
		'enabled' => (bool)tt_cfg('HNR_ENABLED', true),
		'hours'   => max(1, (int)tt_cfg('HNR_SEED_HOURS', 48)),
		'days'    => max(1, (int)tt_cfg('HNR_DAYS', 14)),
		'ratio'   => max(0.1, (float)tt_cfg('HNR_RATIO', 1.0)),
		'warn'    => max(1, (int)tt_cfg('HNR_WARN_HOURS', 12)),
		'exempt'  => (int)tt_cfg('HNR_EXEMPT_CLASS', 5),
		'max'     => (int)tt_cfg('HNR_MAX', 3),
	);
}

/** Seed time as "10 h 05 min". */
function tt_hnr_time($sec) {
	$sec = max(0, (int)$sec);
	return floor($sec / 3600) . " h " . sprintf("%02d", floor($sec % 3600 / 60)) . " min";
}

/** Number of active Hit & Runs of a member. */
function tt_hnr_count($uid) {
	if (!tt_ex_col('snatched', 'hnr_at'))
		return 0;
	return (int)tt_ex_val("SELECT COUNT(*) FROM snatched WHERE uid = " . (int)$uid . " AND hnr = 'yes'");
}

/** True if the member may not start new downloads because of Hit & Runs. */
function tt_hnr_blocked($uid) {
	$c = tt_hnr_cfg();
	return $c['enabled'] && $c['max'] > 0 && tt_hnr_count($uid) >= $c['max'];
}

/** Sends one PM per member with a list of torrents ($rows: uid => array of "name" lines). */
function tt_hnr_pm_lists($rows, $subject, $body) {
	foreach ($rows as $uid => $lines) {
		$list = "";
		foreach (array_slice($lines, 0, 50) as $l)
			$list .= "\n[*]" . $l;
		tt_ex_pm($uid, $subject, sprintf($body, $list));
	}
}

/** The Hit & Run check (see the description of this section). */
function tt_maint_hnr() {
	$c = tt_hnr_cfg();
	if (!$c['enabled'] || !tt_ex_col('snatched', 'hnr_at'))
		return;
	$now   = time();
	$need  = $c['hours'] * 3600;
	$span  = $c['days'] * 86400;
	$ratio = $c['ratio'];

	// no obligation: external torrents, own uploads, staff
	SQL_Query_exec("UPDATE snatched s JOIN torrents t ON t.id = s.tid SET s.done = 'yes', s.hnr = 'no'
		WHERE s.done = 'no' AND (t.external = 'yes' OR t.owner = s.uid)");
	if ($c['exempt'] > 0)
		SQL_Query_exec("UPDATE snatched s JOIN users u ON u.id = s.uid SET s.done = 'yes', s.hnr = 'no'
			WHERE s.done = 'no' AND u.class >= " . (int)$c['exempt']);

	// obligation fulfilled -> done; a Hit & Run is removed
	$removed = array();
	$res = SQL_Query_exec("SELECT s.sid, s.uid, s.hnr, t.name FROM snatched s JOIN torrents t ON t.id = s.tid
		WHERE s.done = 'no' AND s.completed = '1' AND (s.ltime >= $need OR s.uload >= t.size * $ratio) LIMIT 5000");
	$ids = array();
	while ($res && ($r = mysqli_fetch_assoc($res))) {
		$ids[] = (int)$r['sid'];
		if ($r['hnr'] === 'yes')
			$removed[(int)$r['uid']][] = $r['name'];
	}
	if ($ids)
		SQL_Query_exec("UPDATE snatched SET done = 'yes', hnr = 'no' WHERE sid IN (" . implode(",", $ids) . ")");
	tt_hnr_pm_lists($removed, tt_t("HNRX_PM_REMOVED_SUBJECT", "Hit & Run removed"),
		tt_t("HNRX_PM_REMOVED_BODY", "Thank you! You have seeded enough, so the Hit & Run was removed for:\n[list]%s\n[/list]"));

	// open obligations: warning and Hit & Run
	$warned = array(); $marked = array(); $warn_ids = array(); $hnr_ids = array();
	$res = SQL_Query_exec("SELECT s.sid, s.uid, s.ltime, s.ctime, s.seed_last, s.warned_at, t.name,
			EXISTS (SELECT 1 FROM peers p WHERE p.userid = s.uid AND p.torrent = s.tid AND p.seeder = 'yes') AS seeding
		FROM snatched s JOIN torrents t ON t.id = s.tid
		WHERE s.completed = '1' AND s.done = 'no' AND s.hnr = 'no' AND s.ctime > 0 LIMIT 5000");
	while ($res && ($r = mysqli_fetch_assoc($res))) {
		$deadline = (int)$r['ctime'] + $span;
		$missing  = max(0, $need - (int)$r['ltime']);
		$name     = $r['name'] . " - " . tt_t("HNRX_SEEDED", "seeded") . " " . tt_hnr_time((int)$r['ltime']) . " / " . (int)$c['hours'] . " h";
		if ($now + $missing > $deadline) {
			// even seeding without a break would not be enough before the deadline
			$hnr_ids[] = (int)$r['sid'];
			$marked[(int)$r['uid']][] = $name;
			continue;
		}
		$last = max((int)$r['seed_last'], (int)$r['ctime']);
		if (!(int)$r['seeding'] && !(int)$r['warned_at'] && $now - $last >= $c['warn'] * 3600) {
			$warn_ids[] = (int)$r['sid'];
			$warned[(int)$r['uid']][] = $name . " - " . tt_t("HNRX_DEADLINE", "deadline") . " " . gmdate("d.m.Y H:i", $deadline) . " UTC";
		}
	}
	if ($warn_ids)
		SQL_Query_exec("UPDATE snatched SET warned_at = $now WHERE sid IN (" . implode(",", $warn_ids) . ")");
	if ($hnr_ids)
		SQL_Query_exec("UPDATE snatched SET hnr = 'yes', hnr_at = $now WHERE sid IN (" . implode(",", $hnr_ids) . ")");

	tt_hnr_pm_lists($warned, tt_t("HNRX_PM_WARN_SUBJECT", "Please seed your downloads"),
		sprintf(tt_t("HNRX_PM_WARN_BODY", "You have not seeded these torrents for %s hours:\n[list]%%s\n[/list]\nEvery finished download has to be seeded for %s hours within %s days, or until you have uploaded as much as the torrent size. Otherwise it becomes a Hit & Run, and with %s Hit & Runs new downloads are blocked."),
			$c['warn'], $c['hours'], $c['days'], $c['max']));
	tt_hnr_pm_lists($marked, tt_t("HNRX_PM_MARK_SUBJECT", "You got a Hit & Run"),
		sprintf(tt_t("HNRX_PM_MARK_BODY", "These torrents can no longer reach %s hours of seeding before their deadline, so they are now Hit & Runs:\n[list]%%s\n[/list]\nSeeding still counts: the Hit & Run is removed as soon as you reach %s hours or upload as much as the torrent size. You can also remove one with seed bonus points. With %s Hit & Runs new downloads are blocked."),
			$c['hours'], $c['hours'], $c['max']));
	foreach ($marked as $uid => $l)
		write_log(sprintf(tt_t("HNRX_LOG_MARK", "Hit & Run: user ID %s got %s Hit & Run(s)"), (int)$uid, count($l)));
}


/* =====================================================================
   7. DOWNLOAD SLOTS  (27.11.2026)
   A slot = one torrent a member downloads (leeches) at the same time.
   Seeding never needs a slot. announce.php refuses a new download when
   all slots are taken (it has its own copy of tt_slots_max(), because it
   does not load this file - keep both the same).
     - start value per class: SLOTS_CLASS, e.g. array(1 => 4, 2 => 6);
       a class that is not listed (or has 0) has no limit
     - members earn extra slots: every SLOTS_STEP_DAYS days with no
       Hit & Run, no warning and at least SLOTS_STEP_MIN_DONE finished
       downloads seeded to the end (obligation met) -> +SLOTS_STEP,
       up to SLOTS_MAX_EXTRA extra slots
     - with an active Hit & Run the earned extra slots do not count
       (SLOTS_HNR_BASE), they come back when the Hit & Run is gone
     - staff (moderators, admins) can set a member's slots by hand:
       users.slots_override  NULL = rules above, 0 = no limit, N = N slots
   Settings (config.php, defaults in brackets):
     SLOTS_ENABLED (true), SLOTS_CLASS (array(1 => 4)), SLOTS_STEP_DAYS (14),
     SLOTS_STEP (2), SLOTS_STEP_MIN_DONE (2), SLOTS_MAX_EXTRA (8),
     SLOTS_HNR_BASE (true), SLOTS_EDIT_CLASS (5)
   Columns: sql/tracker_slots_install.sql
   ===================================================================== */

/** True when the slot columns exist and slots are turned on. */
function tt_slots_ready() {
	return (bool)tt_cfg('SLOTS_ENABLED', true) && tt_ex_col('users', 'slots_extra');
}

/** Start value of a class (0 = no limit). */
function tt_slots_class_base($class) {
	$map = tt_cfg('SLOTS_CLASS', array(1 => 4));
	return is_array($map) ? max(0, (int)($map[(int)$class] ?? 0)) : 0;
}

/**
 * Allowed slots of a member (0 = no limit).
 * $u: users row with class, slots_extra, slots_override (and id for the Hit & Run check).
 */
function tt_slots_max($u) {
	if (!tt_slots_ready())
		return 0;
	if (isset($u['slots_override']) && $u['slots_override'] !== null && $u['slots_override'] !== '')
		return max(0, (int)$u['slots_override']);
	$base = tt_slots_class_base($u['class'] ?? 0);
	if ($base === 0)
		return 0;
	$extra = min((int)($u['slots_extra'] ?? 0), max(0, (int)tt_cfg('SLOTS_MAX_EXTRA', 8)));
	if ($extra > 0 && tt_cfg('SLOTS_HNR_BASE', true) && function_exists('tt_hnr_count') && tt_hnr_count((int)($u['id'] ?? 0)) > 0)
		$extra = 0;
	return $base + $extra;
}

/** Torrents the member downloads right now (fresh leeching peers). */
function tt_slots_used($uid) {
	$fresh = get_date_time(gmtime() - 2100);   // announce interval + 5 minutes
	return (int)tt_ex_val("SELECT COUNT(DISTINCT torrent) FROM peers WHERE userid = " . (int)$uid . " AND seeder = 'no' AND last_action >= " . tt_sqlq($fresh));
}

/** Slots of a member: array('used', 'max' (0 = no limit), 'source' = 'class' | 'staff' | 'off'). */
function tt_slots_info($u) {
	if (!tt_slots_ready())
		return array('used' => 0, 'max' => 0, 'source' => 'off');
	if (!isset($u['slots_extra']) && !empty($u['id']))
		$u = tt_ex_row("SELECT id, class, slots_extra, slots_override FROM users WHERE id = " . (int)$u['id']) ?: $u;
	$staff = isset($u['slots_override']) && $u['slots_override'] !== null && $u['slots_override'] !== '';
	return array('used' => tt_slots_used((int)$u['id']), 'max' => tt_slots_max($u), 'source' => $staff ? 'staff' : 'class');
}

/** Extra slots for members that seed well (runs with the site cleanup). */
function tt_maint_slots() {
	if (!tt_slots_ready() || !tt_ex_col('snatched', 'ctime'))
		return;
	$map = tt_cfg('SLOTS_CLASS', array(1 => 4));
	$classes = array();
	foreach ((array)$map as $c => $n)
		if ((int)$n > 0) $classes[] = (int)$c;
	if (!$classes)
		return;
	$step_days = max(1, (int)tt_cfg('SLOTS_STEP_DAYS', 14));
	$step      = max(1, (int)tt_cfg('SLOTS_STEP', 2));
	$min_done  = max(0, (int)tt_cfg('SLOTS_STEP_MIN_DONE', 2));
	$max_extra = max(0, (int)tt_cfg('SLOTS_MAX_EXTRA', 8));
	$now = time();
	$due = $now - $step_days * 86400;

	// members whose next step is due: last step (or the sign-up) is older than SLOTS_STEP_DAYS
	$res = SQL_Query_exec("SELECT id, class, slots_extra, slots_step_at, UNIX_TIMESTAMP(added) AS joined FROM users
		WHERE enabled = 'yes' AND status = 'confirmed' AND slots_override IS NULL AND warned <> 'yes'
		AND class IN (" . implode(",", $classes) . ") AND slots_extra < $max_extra
		AND IF(slots_step_at > 0, slots_step_at, COALESCE(UNIX_TIMESTAMP(added), 0)) <= $due LIMIT 500");
	while ($res && ($u = mysqli_fetch_assoc($res))) {
		$uid   = (int)$u['id'];
		$since = (int)$u['slots_step_at'] > 0 ? (int)$u['slots_step_at'] : (int)$u['joined'];
		if (function_exists('tt_hnr_count') && tt_hnr_count($uid) > 0)
			continue;   // first the Hit & Run has to go
		$done = (int)tt_ex_val("SELECT COUNT(*) FROM snatched WHERE uid = $uid AND completed = '1' AND done = 'yes' AND ctime >= $since");
		if ($done < $min_done)
			continue;   // not enough seeded downloads yet - checked again at the next cleanup
		$new = min($max_extra, (int)$u['slots_extra'] + $step);
		SQL_Query_exec("UPDATE users SET slots_extra = $new, slots_step_at = $now WHERE id = $uid AND slots_override IS NULL");
		$total = tt_slots_class_base($u['class']) + $new;
		tt_ex_pm($uid, tt_t("SLOTS_PM_SUBJECT", "You have more download slots"),
			sprintf(tt_t("SLOTS_PM_BODY", "Thank you for seeding! You now have %s download slots (torrents you can download at the same time)."), $total)
			. ($new < $max_extra ? "\n" . sprintf(tt_t("SLOTS_PM_NEXT", "Keep seeding without Hit & Runs and you get %s more in %s days."), min($step, $max_extra - $new), $step_days) : ""));
	}
}


/* =====================================================================
   8. DOUBLE UPLOAD "x2"  (27.11.2026)
   A torrent marked x2 counts the upload DOUBLEUP_FACTOR times (default 2):
   1 GB torrent, 500 MB shared -> 1 GB counted. announce.php does the
   counting; staff set / remove x2 in setfreeleech.php, on the upload page
   and on the edit page (forever or for X days). Who may set it:
   edit_torrents right, or class DOUBLEUP_SET_CLASS and higher.
   Columns: torrents.doubleup, torrents.doubleup_until.
   ===================================================================== */

/** Ids of all torrents with an active x2 (one query per page). */
function tt_doubleup_ids() {
	static $ids = null;
	if ($ids === null) {
		$ids = array();
		if (tt_ex_col('torrents', 'doubleup')) {
			$res = SQL_Query_exec("SELECT id FROM torrents WHERE doubleup = 'yes' AND (doubleup_until IS NULL OR doubleup_until > UTC_TIMESTAMP())");
			while ($res && ($r = mysqli_fetch_row($res)))
				$ids[(int)$r[0]] = true;
		}
	}
	return $ids;
}

/** True when torrent $id has x2 right now. */
function tt_doubleup_active($id) {
	return isset(tt_doubleup_ids()[(int)$id]);
}

/** Upload factor as text, e.g. "x2". */
function tt_doubleup_label() {
	$f = max(1, (float)tt_cfg('DOUBLEUP_FACTOR', 2));
	return "x" . rtrim(rtrim(number_format($f, 1, '.', ''), '0'), '.');
}

/** The "x2" badge for torrent lists and pages ('' when the torrent has no x2). */
function tt_doubleup_badge($id) {
	if (!tt_doubleup_active($id))
		return '';
	$title = sprintf(tt_t("X2_TITLE", "Double upload: your upload on this torrent counts %s"), tt_doubleup_label());
	return " <span class='tt-mark-x2' title='" . tt_h($title) . "'><i class='fa-solid fa-angles-up'></i> " . tt_h(tt_doubleup_label()) . "</span>";
}

/**
 * May the current member set / remove x2 on torrents?
 * Staff with the edit_torrents right, or class DOUBLEUP_SET_CLASS and higher
 * (config.php, default 0 = only edit_torrents).
 */
function tt_doubleup_can_set() {
	global $CURUSER;
	if (empty($CURUSER['id']) || !tt_ex_col('torrents', 'doubleup'))
		return false;
	$cls = (int)tt_cfg('DOUBLEUP_SET_CLASS', 0);
	return ($CURUSER['edit_torrents'] ?? 'no') === 'yes' || ($cls > 0 && (int)$CURUSER['class'] >= $cls);
}

/**
 * Form part for upload / edit: checkbox "double upload" + days (0 = for ever).
 * $row: the torrent (edit) or null (upload). Prints nothing without the right.
 */
function tt_doubleup_form_html($row = null) {
	if (!tt_doubleup_can_set())
		return '';
	$on = $row && ($row['doubleup'] ?? 'no') === 'yes';
	$days = 0;
	if ($on && !empty($row['doubleup_until']) && $row['doubleup_until'] !== '0000-00-00 00:00:00')
		$days = max(1, (int)ceil((strtotime($row['doubleup_until'] . ' UTC') - time()) / 86400));
	$label = tt_doubleup_label();
	return "<label style='display:inline-flex;align-items:center;gap:6px;cursor:pointer'><input type='checkbox' name='doubleup' value='1'" . ($on ? " checked='checked'" : "") . " />"
		. "<span class='tt-mark-x2' style='margin-left:0'><i class='fa-solid fa-angles-up'></i> " . tt_h($label) . "</span> "
		. tt_h(sprintf(tt_t("X2_FORM_TEXT", "Double upload - members' upload on this torrent counts %s"), $label)) . "</label>"
		. "<div style='margin-top:6px'>" . tt_h(tt_t("X2_FORM_DAYS", "For days (0 = for ever)")) . ": "
		. "<input type='number' name='doubleup_days' min='0' max='3650' value='" . (int)$days . "' style='width:80px' />"
		. ($on && $days ? " <span style='opacity:.7'>(" . tt_h(sprintf(tt_t("X2_FORM_UNTIL", "now until %s UTC"), gmdate("d.m.Y H:i", strtotime($row['doubleup_until'] . ' UTC')))) . ")</span>" : "")
		. "</div><div style='opacity:.7;font-size:.9em;margin-top:4px'>" . tt_h(tt_t("X2_FORM_NOTE", "Only for torrents of this tracker (not external).")) . "</div>";
}

/**
 * Saves the x2 part of the upload / edit form for torrent $id.
 * $row: the torrent before the edit (null on upload); an unchanged days field keeps the old end.
 */
function tt_doubleup_save_from_post($id, $external = 'no', $row = null) {
	global $CURUSER;
	if (!tt_doubleup_can_set())
		return;
	$id = (int)$id;
	$want = !empty($_POST['doubleup']) && $external !== 'yes';
	$was  = $row && ($row['doubleup'] ?? 'no') === 'yes';
	if (!$want) {
		if ($was) {
			SQL_Query_exec("UPDATE torrents SET doubleup = 'no', doubleup_until = NULL WHERE id = $id");
			write_log(tt_h($CURUSER['username']) . " has removed double upload (x2) for torrent ID $id");
		}
		return;
	}
	$days = max(0, min(3650, (int)($_POST['doubleup_days'] ?? 0)));
	$until = $days ? tt_sqlq(gmdate('Y-m-d H:i:s', time() + $days * 86400)) : "NULL";
	if ($was) {
		// edit: keep the old end when the days field shows the same number as before
		$old = 0;
		if (!empty($row['doubleup_until']) && $row['doubleup_until'] !== '0000-00-00 00:00:00')
			$old = max(1, (int)ceil((strtotime($row['doubleup_until'] . ' UTC') - time()) / 86400));
		if ($old === $days)
			return;
	}
	SQL_Query_exec("UPDATE torrents SET doubleup = 'yes', doubleup_until = $until WHERE id = $id");
	write_log(tt_h($CURUSER['username']) . " has set double upload (x2) for torrent ID $id" . ($days ? " for $days day(s)" : ""));
}

/** Ends x2 whose time is over. */
function tt_maint_doubleup() {
	if (tt_ex_col('torrents', 'doubleup'))
		SQL_Query_exec("UPDATE torrents SET doubleup = 'no', doubleup_until = NULL WHERE doubleup = 'yes' AND doubleup_until IS NOT NULL AND doubleup_until <= UTC_TIMESTAMP()");
}


/* =====================================================================
   9. HEADER CAPSULES  (27.11.2026)
   Two capsules in the page header (themes/default/header.php):
     - download slots: used (red) / allowed (green), infinity = no limit;
       the capsule turns red and pulses when all slots are in use
     - seeding (green arrow up) | downloading (red arrow down): torrents
       of the member right now, both link to the snatch list
   Styles: themes/default/ui.css section 22.
   ===================================================================== */

/** Seeding / downloading torrents of a member right now (fresh peers). */
function tt_user_peer_counts($uid) {
	$fresh = tt_sqlq(get_date_time(gmtime() - 2100));   // announce interval + 5 minutes
	$r = tt_ex_row("SELECT COUNT(DISTINCT CASE WHEN seeder = 'yes' THEN torrent END) AS seeding,
		COUNT(DISTINCT CASE WHEN seeder = 'no' THEN torrent END) AS leeching
		FROM peers WHERE userid = " . (int)$uid . " AND last_action >= $fresh");
	return array('seeding' => (int)($r['seeding'] ?? 0), 'leeching' => (int)($r['leeching'] ?? 0));
}

/** HTML of the two header capsules for the logged in member ('' for guests). */
function tt_header_capsules() {
	global $CURUSER;
	if (empty($CURUSER['id']))
		return '';
	$pc = tt_user_peer_counts($CURUSER['id']);
	$snatch = tt_page_exists('snatched');
	$out = "<div class='hc-wrap'>";

	// slots: used (red) / allowed (green)
	if (function_exists('tt_slots_ready') && tt_slots_ready()) {
		$sl = tt_slots_info($CURUSER);
		$used = (int)$sl['used']; $max = (int)$sl['max'];
		$full = ($max > 0 && $used >= $max);
		$title = $max > 0
			? sprintf(tt_t("HC_SLOTS_TITLE", "Download slots: %s in use, %s allowed"), $used, $max)
			: tt_t("HC_SLOTS_UNLIMITED", "Download slots: no limit");
		$tag = $snatch ? "a href='snatched.php?status=leeching'" : "span";
		$out .= "<$tag class='hc" . ($full ? " is-full" : "") . "' title='" . tt_h($title) . "'>"
			. "<span class='hc-ic'><i class='fa-solid fa-layer-group'></i></span><small>" . tt_t("HC_SLOTS", "Slots") . "</small>"
			. "<b class='hc-used'>$used</b><span class='hc-sep'>/</span>"
			. ($max > 0 ? "<b class='hc-max'>$max</b>" : "<b class='hc-max'><i class='fa-solid fa-infinity'></i></b>")
			. "</" . ($snatch ? "a" : "span") . ">";
	}

	// seeding | downloading
	$s = $snatch ? "a href='snatched.php?status=seeding'" : "span";
	$l = $snatch ? "a href='snatched.php?status=leeching'" : "span";
	$e = $snatch ? "a" : "span";
	$out .= "<span class='hc-split'>"
		. "<$s class='is-seed' title='" . tt_h(tt_t("HC_SEEDING", "Seeding now")) . "'><i class='fa-solid fa-arrow-up'></i>" . $pc['seeding'] . "</$e>"
		. "<$l class='is-leech' title='" . tt_h(tt_t("HC_LEECHING", "Downloading now")) . "'><i class='fa-solid fa-arrow-down'></i>" . $pc['leeching'] . "</$e>"
		. "</span></div>";
	return $out;
}

/* =====================================================================
   10. SITE SETTINGS FROM THE ADMIN PANEL  (27.11.2026)
   Some settings of config.php can be changed in Admin CP -> Site settings
   (modules/admin/site-settings.php). config.php stays the base: only the
   values changed in the panel are kept in the table site_settings and
   override config.php. ONLY the keys of tt_settings_schema() can be stored
   (white list, every value checked); API keys, payment secrets, database
   and paths are never part of it and stay in config.php only.
   tt_settings_apply() runs in dbconn() right after the database connection;
   announce.php has its own small loader for the keys it uses.
   ===================================================================== */

/** Tabs of the settings page. */
function tt_settings_tabs() {
	return array(
		'slots' => array('icon' => 'fa-layer-group', 'color' => 'var(--info)', 'label' => tt_t('SET_TAB_SLOTS', 'Slots')),
		'hnr' => array('icon' => 'fa-person-running', 'color' => 'var(--danger)', 'label' => tt_t('SET_TAB_HNR', 'Hit & Run')),
		'bonus' => array('icon' => 'fa-coins', 'color' => 'var(--warning)', 'label' => tt_t('SET_TAB_BONUS', 'Bonus and shop')),
		'colors' => array('icon' => 'fa-palette', 'color' => '#b98cff', 'label' => tt_t('SET_TAB_COLORS', 'Classes and colours')),
		'x2' => array('icon' => 'fa-angles-up', 'color' => 'var(--success)', 'label' => tt_t('SET_TAB_X2', 'x2, freeleech, thanks')),
		'blocks' => array('icon' => 'fa-table-columns', 'color' => 'var(--link)', 'label' => tt_t('SET_TAB_BLOCKS', 'Blocks')),
	);
}

/**
 * White list of the settings that can be changed in the panel.
 * type: bool | int | float | color | choice (one of 'options') | classmap (class number => int)
 * label: English text; the translation key is SET_<KEY> (languages/*_extras.php)
 */
function tt_settings_schema() {
	return array(
		'SLOTS_ENABLED' => array('tab' => 'slots', 'type' => 'bool', 'default' => true, 'min' => null, 'max' => null, 'label' => 'Download slots turned on'),
		'SLOTS_CLASS' => array('tab' => 'slots', 'type' => 'classmap', 'default' => array(1 => 4), 'min' => 0, 'max' => 999, 'label' => 'Start slots per class (0 = no limit)'),
		'SLOTS_STEP_DAYS' => array('tab' => 'slots', 'type' => 'int', 'default' => 14, 'min' => 1, 'max' => 365, 'label' => 'Every how many days a member can earn slots'),
		'SLOTS_STEP' => array('tab' => 'slots', 'type' => 'int', 'default' => 2, 'min' => 1, 'max' => 50, 'label' => 'Slots per step'),
		'SLOTS_STEP_MIN_DONE' => array('tab' => 'slots', 'type' => 'int', 'default' => 2, 'min' => 0, 'max' => 100, 'label' => 'Seeded downloads needed for a step'),
		'SLOTS_MAX_EXTRA' => array('tab' => 'slots', 'type' => 'int', 'default' => 8, 'min' => 0, 'max' => 500, 'label' => 'Most extra slots a member can earn'),
		'SLOTS_HNR_BASE' => array('tab' => 'slots', 'type' => 'bool', 'default' => true, 'min' => null, 'max' => null, 'label' => 'With a Hit & Run only the start slots count'),
		'SLOTS_EDIT_CLASS' => array('tab' => 'slots', 'type' => 'int', 'default' => 5, 'min' => 1, 'max' => 9, 'label' => 'Lowest class that can set slots of a member'),
		'HNR_ENABLED' => array('tab' => 'hnr', 'type' => 'bool', 'default' => true, 'min' => null, 'max' => null, 'label' => 'Hit & Run system turned on'),
		'HNR_SEED_HOURS' => array('tab' => 'hnr', 'type' => 'int', 'default' => 48, 'min' => 1, 'max' => 2000, 'label' => 'Hours of seeding per finished download'),
		'HNR_DAYS' => array('tab' => 'hnr', 'type' => 'int', 'default' => 14, 'min' => 1, 'max' => 365, 'label' => '... within this many days'),
		'HNR_RATIO' => array('tab' => 'hnr', 'type' => 'float', 'default' => 1.0, 'min' => 0.1, 'max' => 10, 'label' => 'Or this ratio on the torrent'),
		'HNR_WARN_HOURS' => array('tab' => 'hnr', 'type' => 'int', 'default' => 12, 'min' => 1, 'max' => 720, 'label' => 'Warning PM after hours without seeding'),
		'HNR_MAX' => array('tab' => 'hnr', 'type' => 'int', 'default' => 3, 'min' => 0, 'max' => 100, 'label' => 'Hit & Runs that block new downloads (0 = never)'),
		'HNR_EXEMPT_CLASS' => array('tab' => 'hnr', 'type' => 'int', 'default' => 5, 'min' => 0, 'max' => 9, 'label' => 'This class and higher have no Hit & Runs (0 = nobody)'),
		'BONUS_PER_HOUR' => array('tab' => 'bonus', 'type' => 'float', 'default' => 1, 'min' => 0, 'max' => 100, 'label' => 'Points per seeded hour and torrent'),
		'BONUS_MAX_TORRENTS' => array('tab' => 'bonus', 'type' => 'int', 'default' => 20, 'min' => 0, 'max' => 1000, 'label' => 'Torrents that earn at the same time (0 = all)'),
		'BONUS_RARE_SEEDERS' => array('tab' => 'bonus', 'type' => 'int', 'default' => 2, 'min' => 0, 'max' => 100, 'label' => 'Rare torrent = this many seeders or fewer'),
		'BONUS_RARE_FACTOR' => array('tab' => 'bonus', 'type' => 'float', 'default' => 2, 'min' => 1, 'max' => 10, 'label' => 'Multiplier for rare torrents'),
		'BONUS_PRICE_UP1' => array('tab' => 'bonus', 'type' => 'int', 'default' => 100, 'min' => 0, 'max' => 1000000, 'label' => 'Price: 1 GB upload'),
		'BONUS_PRICE_UP10' => array('tab' => 'bonus', 'type' => 'int', 'default' => 900, 'min' => 0, 'max' => 1000000, 'label' => 'Price: 10 GB upload'),
		'BONUS_PRICE_INVITE' => array('tab' => 'bonus', 'type' => 'int', 'default' => 500, 'min' => 0, 'max' => 1000000, 'label' => 'Price: invite'),
		'BONUS_PRICE_FL24' => array('tab' => 'bonus', 'type' => 'int', 'default' => 400, 'min' => 0, 'max' => 1000000, 'label' => 'Price: freeleech 24 h'),
		'BONUS_PRICE_HNR' => array('tab' => 'bonus', 'type' => 'int', 'default' => 300, 'min' => 0, 'max' => 1000000, 'label' => 'Price: remove a Hit & Run'),
		'BONUS_PRICE_VIP7' => array('tab' => 'bonus', 'type' => 'int', 'default' => 1000, 'min' => 0, 'max' => 1000000, 'label' => 'Price: VIP 7 days'),
		'BONUS_PRICE_TITLE' => array('tab' => 'bonus', 'type' => 'int', 'default' => 2000, 'min' => 0, 'max' => 1000000, 'label' => 'Price: custom title'),
		'BONUS_GIFT_MIN' => array('tab' => 'bonus', 'type' => 'int', 'default' => 10, 'min' => 1, 'max' => 100000, 'label' => 'Smallest gift'),
		'BONUS_INVITE_MAX' => array('tab' => 'bonus', 'type' => 'int', 'default' => 2, 'min' => 0, 'max' => 100, 'label' => 'Invites a member can buy ...'),
		'BONUS_INVITE_PERIOD' => array('tab' => 'bonus', 'type' => 'int', 'default' => 30, 'min' => 1, 'max' => 365, 'label' => '... within this many days'),
		'BONUS_INVITE_MIN_CLASS' => array('tab' => 'bonus', 'type' => 'int', 'default' => 1, 'min' => 1, 'max' => 9, 'label' => 'Lowest class that can buy invites'),
		'BONUS_INVITE_MIN_DAYS' => array('tab' => 'bonus', 'type' => 'int', 'default' => 30, 'min' => 0, 'max' => 3650, 'label' => 'Account age in days to buy invites'),
		'BONUS_INVITE_MIN_RATIO' => array('tab' => 'bonus', 'type' => 'float', 'default' => 1.0, 'min' => 0, 'max' => 100, 'label' => 'Ratio needed to buy invites'),
		'BONUS_INVITE_BAD_DAYS' => array('tab' => 'bonus', 'type' => 'int', 'default' => 180, 'min' => 0, 'max' => 3650, 'label' => 'Check invited members of the last N days'),
		'user_color' => array('tab' => 'colors', 'type' => 'color', 'default' => '', 'min' => null, 'max' => null, 'label' => 'User'),
		'power_user_color' => array('tab' => 'colors', 'type' => 'color', 'default' => '', 'min' => null, 'max' => null, 'label' => 'Power User'),
		'vip_color' => array('tab' => 'colors', 'type' => 'color', 'default' => '', 'min' => null, 'max' => null, 'label' => 'VIP'),
		'uploader_color' => array('tab' => 'colors', 'type' => 'color', 'default' => '', 'min' => null, 'max' => null, 'label' => 'Uploader'),
		'moderator_color' => array('tab' => 'colors', 'type' => 'color', 'default' => '', 'min' => null, 'max' => null, 'label' => 'Moderator'),
		'super_moderator_color' => array('tab' => 'colors', 'type' => 'color', 'default' => '', 'min' => null, 'max' => null, 'label' => 'Super Moderator'),
		'administrator_color' => array('tab' => 'colors', 'type' => 'color', 'default' => '', 'min' => null, 'max' => null, 'label' => 'Administrator'),
		'siteowner_color' => array('tab' => 'colors', 'type' => 'color', 'default' => '', 'min' => null, 'max' => null, 'label' => 'Site owner'),
		'system_color' => array('tab' => 'colors', 'type' => 'color', 'default' => '', 'min' => null, 'max' => null, 'label' => 'System messages'),
		'DOUBLEUP_FACTOR' => array('tab' => 'x2', 'type' => 'float', 'default' => 2, 'min' => 1, 'max' => 10, 'label' => 'Upload factor of x2 torrents'),
		'DOUBLEUP_SET_CLASS' => array('tab' => 'x2', 'type' => 'int', 'default' => 0, 'min' => 0, 'max' => 9, 'label' => 'Class that can also set x2 (0 = only edit_torrents)'),
		'FREELEECH_CLASS' => array('tab' => 'x2', 'type' => 'int', 'default' => 7, 'min' => 1, 'max' => 9, 'label' => 'Lowest class for the freeleech manager'),
		'THANKS_REQUIRED' => array('tab' => 'x2', 'type' => 'bool', 'default' => true, 'min' => null, 'max' => null, 'label' => 'Thanks needed before download'),
		'THANKS_RSS_FREE' => array('tab' => 'x2', 'type' => 'bool', 'default' => true, 'min' => null, 'max' => null, 'label' => 'RSS / passkey downloads need no thanks'),
		'ONLINE_NOW_MINUTES' => array('tab' => 'blocks', 'type' => 'int', 'default' => 15, 'min' => 1, 'max' => 1440, 'label' => '"Online users" block: active in the last minutes'),
		'SNOW_MODE' => array('tab' => 'blocks', 'type' => 'choice', 'options' => array('auto', 'on', 'off'), 'default' => 'auto', 'min' => null, 'max' => null, 'label' => 'Snow effect: auto (only in the season), on, off'),
		'SNOW_FROM' => array('tab' => 'blocks', 'type' => 'int', 'default' => 1215, 'min' => 101, 'max' => 1231, 'label' => 'Snow season starts (MMDD, e.g. 1215 = 15 December)'),
		'SNOW_TO' => array('tab' => 'blocks', 'type' => 'int', 'default' => 115, 'min' => 101, 'max' => 1231, 'label' => 'Snow season ends (MMDD, e.g. 115 = 15 January)'),
		'SEEDWANTED_EXTERNAL' => array('tab' => 'blocks', 'type' => 'bool', 'default' => false, 'min' => null, 'max' => null, 'label' => '"Seeders wanted" block: also external torrents'),
		'BLOCKS_SHOW' => array('tab' => 'blocks', 'type' => 'choice', 'options' => array('index', 'list', 'all'), 'default' => 'index', 'min' => null, 'max' => null, 'label' => 'Side blocks are shown on: only the home page, the pages in the list, all pages'),
		'BLOCKS_PAGES' => array('tab' => 'blocks', 'type' => 'pages', 'default' => 'index', 'min' => null, 'max' => null, 'label' => 'Pages with side blocks (when "pages in the list" is chosen), e.g. index, forums, browse'),
		'LEFTNAV' => array('tab' => 'blocks', 'type' => 'bool', 'default' => true, 'min' => null, 'max' => null, 'label' => 'Left column with blocks turned on'),
		'RIGHTNAV' => array('tab' => 'blocks', 'type' => 'bool', 'default' => true, 'min' => null, 'max' => null, 'label' => 'Right column with blocks turned on'),
	);
}

/** Checks / converts one value for a schema entry. Returns array(ok, value). */
function tt_settings_clean($f, $v) {
	switch ($f['type']) {
		case 'bool':
			return array(true, (bool)$v);
		case 'int':
			if (!is_numeric($v)) return array(false, null);
			$v = (int)$v;
			return array($v >= $f['min'] && $v <= $f['max'], $v);
		case 'float':
			$v = str_replace(',', '.', (string)$v);
			if (!is_numeric($v)) return array(false, null);
			$v = round((float)$v, 2);
			return array($v >= $f['min'] && $v <= $f['max'], $v);
		case 'color':
			$v = strtolower(trim((string)$v));
			if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $v, $m))
				$v = "#" . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];   // #f00 -> #ff0000
			return array((bool)preg_match('/^#[0-9a-f]{6}$/', $v), $v);
		case 'choice':
			$v = strtolower(trim((string)$v));
			return array(in_array($v, $f['options'] ?? array(), true), $v);
		case 'pages':
			// list of page names ("index, forums, browse"): letters, digits, - and _ only
			$list = preg_split('/[\s,;]+/', strtolower(trim((string)$v)), -1, PREG_SPLIT_NO_EMPTY);
			$out = array();
			foreach ($list as $pg) {
				$pg = preg_replace('/\.php$/', '', $pg);
				if (!preg_match('/^[a-z0-9_-]{1,40}$/', $pg)) return array(false, null);
				$out[$pg] = true;
			}
			return array(count($out) > 0 && count($out) <= 60, implode(', ', array_keys($out)));
		case 'classmap':
			if (!is_array($v)) return array(false, null);
			$out = array();
			foreach ($v as $cls => $n) {
				if (!is_numeric($cls) || (int)$cls < 1 || (int)$cls > 20 || !is_numeric($n)) return array(false, null);
				$n = (int)$n;
				if ($n < $f['min'] || $n > $f['max']) return array(false, null);
				$out[(int)$cls] = $n;
			}
			ksort($out);
			return array(true, $out);
	}
	return array(false, null);
}

/**
 * Repairs text that was saved as UTF-8 twice ("Å¡" -> "š", "â€™" -> "’", "Ä‡" -> "ć").
 * Returns the repaired text, or the same text when there is nothing to repair.
 * Works piece by piece: only runs of characters that really form UTF-8 bytes are
 * changed, normal letters (š, č, ž, đ, ć) stay as they are; twice broken text is
 * repaired in two rounds. Used when a description is shown and by text-repair.php.
 */
function tt_unmojibake($s) {
	static $map = null;
	$s = (string)$s;
	if ($s === '' || !preg_match('/[\x{00C2}-\x{00C5}\x{00E2}][\x{0080}-\x{00BF}\x{0152}\x{0153}\x{0160}\x{0161}\x{0178}\x{017D}\x{017E}\x{0192}\x{02C6}\x{02DC}\x{2013}-\x{2026}\x{2030}\x{2039}\x{203A}\x{20AC}\x{2122}]/u', $s))
		return $s;
	if ($map === null) {
		$map = array();
		for ($i = 0x80; $i <= 0xFF; $i++)
			$map[mb_chr($i, 'UTF-8')] = $i;
		foreach (array(0x80 => 0x20AC, 0x82 => 0x201A, 0x83 => 0x0192, 0x84 => 0x201E, 0x85 => 0x2026, 0x86 => 0x2020, 0x87 => 0x2021,
			0x88 => 0x02C6, 0x89 => 0x2030, 0x8A => 0x0160, 0x8B => 0x2039, 0x8C => 0x0152, 0x8E => 0x017D, 0x91 => 0x2018, 0x92 => 0x2019,
			0x93 => 0x201C, 0x94 => 0x201D, 0x95 => 0x2022, 0x96 => 0x2013, 0x97 => 0x2014, 0x98 => 0x02DC, 0x99 => 0x2122, 0x9A => 0x0161,
			0x9B => 0x203A, 0x9C => 0x0153, 0x9E => 0x017E, 0x9F => 0x0178) as $byte => $cp)
			$map[mb_chr($cp, 'UTF-8')] = $byte;
	}
	$orig = $s;
	$cls = '[\x{0080}-\x{00FF}\x{0152}\x{0153}\x{0160}\x{0161}\x{0178}\x{017D}\x{017E}\x{0192}\x{02C6}\x{02DC}\x{2013}\x{2014}\x{2018}-\x{201E}\x{2020}-\x{2022}\x{2026}\x{2030}\x{2039}\x{203A}\x{20AC}\x{2122}]';
	for ($round = 0; $round < 2; $round++) {
		$before = $s;
		$s = preg_replace_callback('/' . $cls . '{2,}/u', function ($m) use ($map) {
			$chars = mb_str_split($m[0], 1, 'UTF-8');
			$bytes = array();
			foreach ($chars as $c) $bytes[] = $map[$c] ?? -1;
			$out = '';
			$n = count($bytes);
			for ($i = 0; $i < $n; ) {
				$b = $bytes[$i];
				$len = ($b >= 0xC2 && $b <= 0xDF) ? 2 : (($b >= 0xE0 && $b <= 0xEF) ? 3 : (($b >= 0xF0 && $b <= 0xF4) ? 4 : 0));
				$ok = $len > 0 && $i + $len <= $n;
				for ($k = 1; $ok && $k < $len; $k++)
					$ok = ($bytes[$i + $k] >= 0x80 && $bytes[$i + $k] <= 0xBF);
				if ($ok) {
					$seq = '';
					for ($k = 0; $k < $len; $k++) $seq .= chr($bytes[$i + $k]);
					if (mb_check_encoding($seq, 'UTF-8')) { $out .= $seq; $i += $len; continue; }
				}
				$out .= $chars[$i];
				$i++;
			}
			return $out;
		}, $s);
		if ($s === null) return $orig;
		if ($s === $before) break;
	}
	$s = preg_replace('/\x{00C2}(?=[ \t\r\n]|$)/um', '', $s);   // "Â" left over from a broken no-break space
	// bytes that Windows-1252 does not have were lost when the text was broken:
	// "Ä" + letter was "č" (C4 8D), "Å" + space + letter was "Š" (C5 A0, the A0 became a space)
	if ($s !== null && $s !== $orig) {
		$s = preg_replace('/(?<=\p{L})\x{00C4}(?=\p{Ll})/u', 'č', $s);
		$s = preg_replace('/\x{00C5} (?=\p{L})/u', 'Š', $s);
	}
	return $s === null ? $orig : $s;
}

/**
 * Permalink of a torrent with its name (28.11.2026):
 *   tt_torrent_url(2, "Thor.Love.and.Thunder.2022.720p-DrSi")
 *   -> "torrents-details.php?id=2&name=thor-love-and-thunder-2022-720p-drsi"
 * Only the id is used to find the torrent, the name is for people and search engines.
 */
function tt_torrent_slug($name) {
	$n = function_exists('tt_unmojibake') ? tt_unmojibake((string)$name) : (string)$name;
	$n = strtr($n, array('š' => 's', 'Š' => 's', 'đ' => 'dj', 'Đ' => 'dj', 'č' => 'c', 'Č' => 'c', 'ć' => 'c', 'Ć' => 'c', 'ž' => 'z', 'Ž' => 'z'));
	if (function_exists('iconv'))
		$n = (string)@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $n);
	$n = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $n));
	$n = trim(substr($n, 0, 90), '-');
	return $n !== '' ? $n : 'torrent';
}
function tt_torrent_url($id, $name, $amp = '&amp;') {
	return "torrents-details.php?id=" . (int)$id . $amp . "name=" . tt_torrent_slug($name);
}

/** Name of the page being shown: "index", "forums", "browse" ... (from the address, works with core/routes.php). */
function tt_current_page() {
	if (defined('TT_PAGE'))
		return (string)TT_PAGE;
	$path = parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
	if (!is_string($path) || $path === '')
		$path = (string)($_SERVER['SCRIPT_NAME'] ?? '');
	if ($path === '' || substr($path, -1) === '/')
		return 'index';
	$page = preg_replace('/\.php$/i', '', strtolower(basename($path)));
	$page = preg_replace('/[^a-z0-9_-]/', '', $page);
	return $page !== '' ? $page : 'index';
}

/**
 * Side blocks only where they are wanted (28.11.2026). Called by stdhead()
 * before the theme header: on every other page LEFTNAV and RIGHTNAV are
 * turned off for this request, so the theme leaves out both columns and the
 * page gets the full width. New pages get no blocks without any change.
 *   BLOCKS_SHOW  = index (default, only the home page) | list | all
 *   BLOCKS_PAGES = "index, forums" (used with "list")
 * Both can be set in Admin CP -> Site settings -> Blocks or in config.php.
 */
function tt_blocks_scope() {
	global $site_config;
	$mode = (string)($site_config['BLOCKS_SHOW'] ?? 'index');
	if ($mode === 'all')
		return;
	$pages = array('index');
	if ($mode === 'list')
		$pages = preg_split('/[\s,;]+/', strtolower((string)($site_config['BLOCKS_PAGES'] ?? 'index')), -1, PREG_SPLIT_NO_EMPTY);
	if (!in_array(tt_current_page(), $pages, true)) {
		// keep the real values for the Site settings page (it shows config / panel values)
		foreach (array('LEFTNAV', 'RIGHTNAV') as $k)
			if (!isset($GLOBALS['TT_CONFIG_ORIG']) || !array_key_exists($k, $GLOBALS['TT_CONFIG_ORIG']))
				$GLOBALS['TT_CONFIG_ORIG'][$k] = $site_config[$k] ?? null;
		$GLOBALS['TT_NAV_REAL'] = array('LEFTNAV' => $site_config['LEFTNAV'] ?? true, 'RIGHTNAV' => $site_config['RIGHTNAV'] ?? true);
		$site_config['LEFTNAV'] = false;
		$site_config['RIGHTNAV'] = false;
	}
}

/** True when the table site_settings exists. */
function tt_settings_ready() {
	static $ok = null;
	if ($ok === null) {
		try {
			$r = SQL_Query_exec("SHOW TABLES LIKE 'site_settings'");
			$ok = ($r && mysqli_num_rows($r) > 0);
		} catch (\Throwable $e) {
			$ok = false;
		}
	}
	return $ok;
}

/** Values stored in the panel (key => value), checked against the white list. */
function tt_settings_stored() {
	$out = array();
	if (!tt_settings_ready())
		return $out;
	$schema = tt_settings_schema();
	try {
		$res = SQL_Query_exec("SELECT skey, svalue FROM site_settings");
		while ($res && ($r = mysqli_fetch_assoc($res))) {
			if (!isset($schema[$r['skey']]))
				continue;   // not on the white list: ignored
			list($ok, $v) = tt_settings_clean($schema[$r['skey']], json_decode((string)$r['svalue'], true));
			if ($ok)
				$out[$r['skey']] = $v;
		}
	} catch (\Throwable $e) {
		error_log("tt_settings_stored: " . $e->getMessage());
	}
	return $out;
}

/** Puts the panel values over config.php (the config values are kept in $GLOBALS['TT_CONFIG_ORIG']). */
function tt_settings_apply() {
	global $site_config;
	static $done = false;
	if ($done)
		return;
	$done = true;
	$GLOBALS['TT_CONFIG_ORIG'] = array();
	foreach (tt_settings_stored() as $k => $v) {
		$GLOBALS['TT_CONFIG_ORIG'][$k] = $site_config[$k] ?? null;
		if (is_array($v) && isset($site_config[$k]) && is_array($site_config[$k]))
			$v = $v + $site_config[$k];   // class map: panel classes first, the rest from config.php
		$site_config[$k] = $v;
	}
}

/** Value from config.php only (before the panel values). */
function tt_settings_config_value($k) {
	global $site_config;
	if (isset($GLOBALS['TT_CONFIG_ORIG']) && array_key_exists($k, $GLOBALS['TT_CONFIG_ORIG']))
		return $GLOBALS['TT_CONFIG_ORIG'][$k];
	return $site_config[$k] ?? null;
}

/** Saves (or with $v === null removes) one panel value. */
function tt_settings_save($k, $v, $uid) {
	if ($v === null)
		SQL_Query_exec("DELETE FROM site_settings WHERE skey = " . tt_sqlq($k));
	else
		SQL_Query_exec("REPLACE INTO site_settings (skey, svalue, updated_by, updated) VALUES (" . tt_sqlq($k) . ", "
			. tt_sqlq(json_encode($v)) . ", " . (int)$uid . ", " . tt_sqlq(get_date_time()) . ")");
}

