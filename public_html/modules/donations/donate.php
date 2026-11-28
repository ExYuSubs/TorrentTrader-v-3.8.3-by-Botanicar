<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - Donate        #
#================================#
#
#  modules/donations/donate.php - donation page for members (25.11.2026)
#   - monthly goal, tiers with their rewards, own donor status
#   - PayPal button (the user id is signed in "custom", so a payment can
#     only be credited to the member who started it)
#   - Patreon link + the member can enter his Patreon e-mail, so monthly
#     Patreon payments are matched automatically
#   - public donor list (only members who allowed it)
#   - 26.11.2026: "quick donation" card on top with two big buttons
#     (PayPal: the amount is entered on PayPal / Patreon: opens the page),
#     notice for staff when PayPal / Patreon is not set up yet, notice for
#     members when no payment method is available; anchors #paypal and
#     #patreon for the donate block
#   - 26.11.2026: new look - icons centred in a coloured ring (tier colour),
#     price under the name, reward rows separated by dotted lines, stat
#     tiles with icons, settings rows and donor list in the same style.
#     All colours come from the theme variables (dark / light), only the
#     tier colours and the PayPal / Patreon brand colours are fixed.
#   Settings: backend/config.php (PAYPAL_*, PATREON_*, DONATE_*).
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	tt_csrf_require();
	if (($_POST['do'] ?? '') === 'prefs') {
		$pe = trim((string)($_POST['patreon_email'] ?? ''));
		if ($pe !== '' && !validemail($pe))
			show_error_msg(T_("ERROR"), T_("EMAIL_ADDRESS_NOT_VALID"), 1);
		SQL_Query_exec("UPDATE users SET patreon_email = " . tt_sqlq($pe) . ", donor_public = " . (!empty($_POST['donor_public']) ? 1 : 0) . " WHERE id = " . (int)$CURUSER['id']);
		tt_redirect("donate.php", tt_t("DON_PREFS_SAVED", "Your settings were saved."), "success");
	}
}

$me   = tt_ex_row("SELECT donor_total, vip_until, donor_lifetime, donor_public, patreon_email, freeleech_until FROM users WHERE id = " . (int)$CURUSER['id']) ?: array();
$cur  = (string)tt_cfg('DONATE_CURRENCY', 'EUR');
$goal = (float)tt_cfg('DONATE_GOAL_AMOUNT', 0);
$month = tt_donation_month_total();
$paypal  = tt_donation_paypal_ready();
$patreon = tt_donation_patreon_ready();
$staff   = get_user_class() >= (int)tt_cfg('DONATE_ADMIN_CLASS', 8);

tt_ex_head(tt_t("DON_PAGE_TITLE", "Support the site"));
begin_frame("<i class='fa-solid fa-heart'></i> " . tt_t("DON_PAGE_TITLE", "Support the site"));

/** Coloured ring with a centred icon ($color = any CSS colour, '' = inherit the tier colour). */
function don_ring($icon, $color = '', $extra = '') {
	return "<div class='dn-ring" . ($extra !== '' ? " $extra" : "") . "'" . ($color !== '' ? " style='--c:" . tt_h($color) . "'" : "") . "><i class='" . tt_h($icon) . "'></i></div>";
}

/** A colour from the database is used inside a style attribute - allow only #hex and colour names. */
function don_color($c, $fallback) {
	$c = trim((string)$c);
	return preg_match('/^(#[0-9a-f]{3,8}|[a-z]{3,20})$/i', $c) ? $c : $fallback;
}
?>
<style>
.dn{display:flex;flex-direction:column;gap:16px}
.dn *{box-sizing:border-box}
.dn-card{border:1px solid var(--border);border-radius:var(--radius,10px);background:var(--surface);overflow:hidden}
.dn-card-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 16px;background:var(--surface-2);border-bottom:1px solid var(--border);font-weight:700}
.dn-card-head i{color:var(--link);margin-right:8px}
.dn-card-body{padding:18px}
.dn-hero{display:flex;align-items:center;gap:18px;padding:20px}
.dn-hero p{margin:0;line-height:1.65;opacity:.9}
.dn-ring{position:relative;flex:0 0 auto;width:84px;height:84px;border-radius:50%;display:grid;place-items:center;border:2px solid var(--c,var(--link));background:color-mix(in srgb,var(--c,var(--link)) 14%,transparent);color:var(--c,var(--link))}
.dn-ring i{font-size:36px}
.dn-ring.is-pulse::after{content:"";position:absolute;inset:-2px;border-radius:50%;border:2px solid var(--c,var(--link));animation:dn-pulse 2.4s ease-out infinite}
.dn-ring.is-sm{width:46px;height:46px}
.dn-ring.is-sm i{font-size:19px}
@keyframes dn-pulse{0%{transform:scale(1);opacity:.7}100%{transform:scale(1.35);opacity:0}}
.dn-grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr))}
.dn-way,.dn-tier{display:flex;flex-direction:column;align-items:center;text-align:center;gap:12px;padding:22px 18px 18px;border:1px solid var(--border);border-radius:var(--radius,10px);background:var(--bg-soft,var(--surface));scroll-margin-top:80px}
.dn-tier{border-top:4px solid var(--c,var(--link))}
.dn-name{font-weight:700;font-size:1.15em}
.dn-price{font-size:1.5em;font-weight:700;color:var(--c,var(--text));line-height:1.1}
.dn-price small{display:block;font-size:.5em;font-weight:400;color:var(--text-muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:3px}
.dn-text{margin:0;opacity:.85;line-height:1.55}
.dn-list{list-style:none;margin:0;padding:0;width:100%;text-align:left;border-top:1px dotted var(--border-strong,var(--border))}
.dn-list li{display:flex;align-items:center;gap:10px;padding:9px 4px;border-bottom:1px dotted var(--border-strong,var(--border))}
.dn-list li i{color:var(--c,var(--success));width:16px;text-align:center;flex:0 0 auto}
.dn-foot{margin-top:auto;width:100%;display:flex;flex-direction:column;gap:8px}
.dn-foot form{margin:0}
.dn-btn{display:flex;align-items:center;justify-content:center;gap:9px;width:100%;padding:11px 16px;border:0;border-radius:999px;font-weight:700;color:#fff !important;text-decoration:none !important;cursor:pointer;transition:transform .15s,filter .15s}
.dn-btn:hover{transform:translateY(-2px);filter:brightness(1.08)}
.dn-btn.is-paypal{background:#0070ba}
.dn-btn.is-patreon{background:#f96854}
.dn-btn.is-main{width:auto;background:var(--link);color:var(--bg) !important}
.dn-input{width:100%;margin:0 0 8px;text-align:center}
.dn-goal-top{display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:10px;margin-bottom:10px}
.dn-goal-top b{font-size:1.3em}
.dn-bar{height:14px;border-radius:999px;background:var(--surface-2);overflow:hidden;border:1px solid var(--border)}
.dn-bar span{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#e2445c,#f9a03f,#4caf50)}
.dn-stats{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr))}
.dn-stat{display:flex;align-items:center;gap:14px;padding:14px 16px;border:1px solid var(--border);border-radius:var(--radius,10px);background:var(--surface)}
.dn-stat span{display:block;color:var(--text-muted)}
.dn-stat b{display:block;font-size:1.1em}
.dn-rows{border-top:1px dotted var(--border-strong,var(--border))}
.dn-rows > div{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:11px 2px;border-bottom:1px dotted var(--border-strong,var(--border))}
.dn-rows label{display:inline-flex;align-items:center;gap:8px}
.dn-rows .ex-input{flex:1 1 240px;max-width:360px;margin:0}
.dn-actions{display:flex;justify-content:flex-end;margin-top:14px}
.dn-donors{display:flex;flex-wrap:wrap;gap:8px}
.dn-donor{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border:1px dotted var(--border-strong,var(--border));border-radius:999px;background:var(--surface-2)}
.dn-donor .fa-crown{color:#f1c40f}
.dn code{overflow-wrap:anywhere}
@media (max-width:600px){.dn-hero{flex-direction:column;text-align:center}}
@media (prefers-reduced-motion:reduce){.dn-ring.is-pulse::after{animation:none}}
</style>
<?php
echo "<div class='dn'>";

if (isset($_GET['thanks']))
	echo "<div class='tt-notice is-success'><i class='fa-solid fa-circle-check'></i><div class='tt-notice-body'><b>" . tt_t("DON_THANKS_PAGE", "Thank you! As soon as the payment is confirmed you get a private message and your rewards.") . "</b></div></div>";

// ---- intro
echo "<div class='dn-card'><div class='dn-hero'>" . don_ring('fa-solid fa-heart', '#e2445c', 'is-pulse')
	. "<p>" . tt_t("DON_PAGE_INTRO", "The site is free and has no ads. Server, domain and backups cost money every month. Every donation helps to keep the site online - and as a thank you, you get rewards.") . "</p></div></div>";

// ---- staff: what is missing in config.php
if ($staff && (!$paypal || !$patreon)) {
	$miss = array();
	if (!$paypal)  $miss[] = "PayPal: <code>\$site_config['PAYPAL_ENABLED'] = true;</code> + <code>\$site_config['PAYPAL_EMAIL']</code>";
	if (!$patreon) $miss[] = "Patreon: <code>\$site_config['PATREON_ENABLED'] = true;</code> + <code>\$site_config['PATREON_URL'] = 'https://www.patreon.com/...';</code>";
	echo "<div class='tt-notice is-warning'><i class='fa-solid fa-screwdriver-wrench'></i><div class='tt-notice-body'><b>" . tt_t("DON_STAFF_NOT_SET", "Staff only: these buttons are hidden because they are not set up in backend/config.php:") . "</b><br />"
		. implode("<br />", $miss) . "<br /><a href='donations-admin.php?tab=setup'>" . tt_t("DON_STAFF_SETUP_LINK", "Open the donation setup") . " &raquo;</a></div></div>";
}

// ---- quick donation
if ($paypal || $patreon) {
	echo "<div class='dn-card'><div class='dn-card-head'><span><i class='fa-solid fa-bolt'></i>" . tt_t("DON_QUICK", "Quick donation") . "</span></div><div class='dn-card-body'><div class='dn-grid'>";
	if ($paypal)
		echo "<div class='dn-way' id='paypal'>" . don_ring('fa-brands fa-paypal', '#0070ba') . "<div class='dn-name'>PayPal</div>
			<p class='dn-text'>" . tt_t("DON_QUICK_PAYPAL_TXT", "One-time donation of any amount - you enter the amount on the PayPal page. Card payment works too, a PayPal account is not required.") . "</p>
			<div class='dn-foot'>" . tt_donation_paypal_form($CURUSER['id'], 0, '', 'open', 'dn-btn is-paypal', tt_t("DON_GO_PAYPAL", "Go to PayPal"), '') . "</div></div>";
	if ($patreon)
		echo "<div class='dn-way' id='patreon'>" . don_ring('fa-brands fa-patreon', '#f96854') . "<div class='dn-name'>Patreon</div>
			<p class='dn-text'>" . tt_t("DON_QUICK_PATREON_TXT", "Monthly support. Enter your Patreon e-mail under \"Your settings\" below, so every payment is credited to your account.") . "</p>
			<div class='dn-foot'><a class='dn-btn is-patreon' href='" . tt_h(tt_cfg('PATREON_URL', '')) . "' target='_blank' rel='noopener'><i class='fa-brands fa-patreon'></i> " . tt_t("DON_GO_PATREON", "Go to Patreon") . "</a></div></div>";
	echo "</div></div></div>";
} else {
	echo "<div class='tt-notice'><i class='fa-solid fa-circle-info'></i><div class='tt-notice-body'>" . tt_t("DON_NONE_AVAILABLE", "Donations are not possible at the moment. Please try again later.") . "</div></div>";
}

// ---- monthly goal
if ($goal > 0) {
	$pct = min(100, (int)round($month / $goal * 100));
	echo "<div class='dn-card'><div class='dn-card-head'><span><i class='fa-solid fa-bullseye'></i>" . tt_t("DON_MONTH_GOAL", "Goal of this month") . "</span><span>$pct%</span></div>
		<div class='dn-card-body'><div class='dn-goal-top'><span><b>" . tt_ex_money($month) . "</b> / " . tt_ex_money($goal) . "</span></div><div class='dn-bar'><span style='width:$pct%'></span></div></div></div>";
}

// ---- own status
$vip = (int)($me['donor_lifetime'] ?? 0) ? "<i class='fa-solid fa-infinity'></i> " . tt_t("DON_LIFETIME", "permanent")
	: (!empty($me['vip_until']) ? tt_ex_date($me['vip_until']) : "---");
$fl = (!empty($me['freeleech_until']) && tt_user_personal_freeleech($me)) ? tt_ex_date($me['freeleech_until']) : "---";
echo "<div class='dn-stats'>
	<div class='dn-stat'>" . don_ring('fa-solid fa-coins', '#4caf50', 'is-sm') . "<div><span>" . tt_t("DON_YOUR_TOTAL", "Your donations") . "</span><b>" . tt_ex_money($me['donor_total'] ?? 0) . "</b></div></div>
	<div class='dn-stat'>" . don_ring('fa-solid fa-crown', '#f1c40f', 'is-sm') . "<div><span>" . tt_t("DON_VIP_UNTIL", "VIP until") . "</span><b>$vip</b></div></div>
	<div class='dn-stat'>" . don_ring('fa-solid fa-bolt', '#3fa7d6', 'is-sm') . "<div><span>" . tt_t("DON_PERSONAL_FL", "Personal freeleech") . "</span><b>$fl</b></div></div>
</div>";

// ---- tiers
$res = SQL_Query_exec("SELECT * FROM donation_tiers WHERE active = 1 ORDER BY sort, amount");
echo "<div class='dn-card'><div class='dn-card-head'><span><i class='fa-solid fa-gift'></i>" . tt_t("DON_REWARDS", "Rewards") . "</span></div><div class='dn-card-body'><div class='dn-grid'>";
$has = false;
while ($t = mysqli_fetch_assoc($res)) {
	$has = true;
	$li = array();
	if ((int)$t['vip_days'])       $li[] = sprintf(tt_t("DON_LI_VIP", "VIP status for %s days"), (int)$t['vip_days']);
	if ((int)$t['upload_gb'])      $li[] = sprintf(tt_t("DON_LI_UPLOAD", "%s GB upload"), (int)$t['upload_gb']);
	if ((int)$t['bonus_points'])   $li[] = sprintf(tt_t("DON_LI_BONUS", "%s bonus points"), number_format((int)$t['bonus_points']));
	if ((int)$t['freeleech_days']) $li[] = sprintf(tt_t("DON_LI_FREELEECH", "Personal freeleech for %s days"), (int)$t['freeleech_days']);
	if (!$li) $li[] = tt_t("DON_LI_THANKS", "Our big thank you");
	$icon = preg_match('/^fa-[a-z0-9-]+$/', (string)$t['icon']) ? $t['icon'] : 'fa-star';
	echo "<div class='dn-tier' style='--c:" . tt_h(don_color($t['color'], 'var(--link)')) . "'>" . don_ring('fa-solid ' . $icon)
		. "<div class='dn-name'>" . tt_h($t['name']) . "</div>
		<div class='dn-price'><small>" . tt_t("DON_FROM_LABEL", "from") . "</small>" . tt_ex_money($t['amount']) . "</div>
		<ul class='dn-list'><li><i class='fa-solid fa-circle-check'></i>" . implode("</li><li><i class='fa-solid fa-circle-check'></i>", array_map('tt_h', $li)) . "</li></ul>
		<div class='dn-foot'>"
		. ($paypal ? tt_donation_paypal_form($CURUSER['id'], $t['amount'], $t['name'], 'fixed', 'dn-btn is-paypal', null, '') : "")
		. ($patreon ? "<a class='dn-btn is-patreon' href='" . tt_h(tt_cfg('PATREON_URL', '')) . "' target='_blank' rel='noopener'><i class='fa-brands fa-patreon'></i> " . tt_t("DON_PAY_PATREON", "Monthly on Patreon") . "</a>" : "")
		. "</div></div>";
}
if ($paypal) {
	echo "<div class='dn-tier' style='--c:var(--info,#3fa7d6)'>" . don_ring('fa-solid fa-hand-holding-heart') . "<div class='dn-name'>" . tt_t("DON_OWN_AMOUNT", "Your own amount") . "</div>
		<p class='dn-text'>" . tt_t("DON_OWN_AMOUNT_TXT", "The highest tier that fits your amount is given automatically.") . "</p>
		<div class='dn-foot'>" . str_replace("class='ex-input'", "class='ex-input dn-input'", str_replace(" style='margin-bottom:8px'", "", tt_donation_paypal_form($CURUSER['id'], 0, '', 'input', 'dn-btn is-paypal', null, ''))) . "</div></div>";
}
echo "</div>";
if (!$has && !$paypal)
	echo "<div class='ex-empty'>" . tt_t("DON_NO_TIERS", "There are no rewards yet.") . "</div>";
echo "</div></div>";

// ---- own settings
echo "<div class='dn-card'><div class='dn-card-head'><span><i class='fa-solid fa-user-gear'></i>" . tt_t("DON_YOUR_SETTINGS", "Your settings") . "</span></div><div class='dn-card-body'>
	<form method='post' action='donate.php'><input type='hidden' name='do' value='prefs' /><div class='dn-rows'>"
	. ($patreon ? "<div><label for='dn-pe'><i class='fa-brands fa-patreon'></i> " . tt_t("DON_PATREON_EMAIL", "Your Patreon e-mail") . "</label><input type='email' id='dn-pe' name='patreon_email' class='ex-input' value='" . tt_h($me['patreon_email'] ?? '') . "' /></div>"
		: "<input type='hidden' name='patreon_email' value='" . tt_h($me['patreon_email'] ?? '') . "' />") . "
		<div><label><input type='checkbox' name='donor_public' value='1'" . ((int)($me['donor_public'] ?? 0) ? " checked='checked'" : "") . " /> " . tt_t("DON_SHOW_ME", "Show my name in the public list of donors") . "</label></div>
	</div>
	<div class='dn-actions'><button type='submit' class='dn-btn is-main'><i class='fa-solid fa-floppy-disk'></i> " . tt_t("EX_SAVE", "Save") . "</button></div>
	</form></div></div>";

// ---- public donor list
$n = (int)tt_cfg('DONATE_PUBLIC_LIST', 20);
if ($n > 0) {
	$res = SQL_Query_exec("SELECT id, username, donor_lifetime FROM users WHERE donor_public = 1 AND donor_total > 0 AND enabled = 'yes' ORDER BY donor_total DESC LIMIT $n");
	if ($res instanceof mysqli_result && ($cnt = mysqli_num_rows($res))) {
		echo "<div class='dn-card'><div class='dn-card-head'><span><i class='fa-solid fa-heart'></i>" . tt_t("DON_THANK_YOU_LIST", "Thank you to our donors") . "</span><span>$cnt</span></div><div class='dn-card-body'><div class='dn-donors'>";
		while ($u = mysqli_fetch_assoc($res))
			echo "<span class='dn-donor'>" . ((int)$u['donor_lifetime'] ? "<i class='fa-solid fa-crown'></i> " : "") . tt_ex_user($u['id'], $u['username']) . "</span>";
		echo "</div></div></div>";
	}
}

echo "</div>";
end_frame();
stdfoot();
?>
