<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - Seed bonus    #
#================================#
#
#  modules/account/seedbonus.php - seed bonus shop (27.11.2026)
#   - points come from announce.php (1 point per seeded hour and torrent,
#     double for rare torrents, at most BONUS_MAX_TORRENTS at a time)
#   - shop: upload, invite, personal freeleech 24 h, remove a Hit & Run,
#     VIP 7 days, custom title, gift points to another member
#   - every purchase runs under a database lock and takes the points with
#     one conditional UPDATE, so points can never be spent twice
#     (double click, two tabs)
#   - invites: limited per period, only for members that meet the
#     conditions, and not when members invited earlier were banned / warned
#     or are blocked because of Hit & Runs
#   - history in the table bonus_log (sql/tracker_hnr_bonus_install.sql)
#   - staff from class BONUS_VIEW_OTHERS_CLASS (default 6) can look at the
#     page of another member with ?id=<user id> (read only)
#
#  Settings (config.php, defaults in brackets):
#   BONUS_PRICE_UP1 (100), BONUS_PRICE_UP10 (900), BONUS_PRICE_INVITE (500),
#   BONUS_PRICE_FL24 (400), BONUS_PRICE_HNR (300), BONUS_PRICE_VIP7 (1000),
#   BONUS_PRICE_TITLE (2000)     price 0 = item not offered
#   BONUS_GIFT_MIN (10)          smallest gift
#   BONUS_INVITE_MAX (2)         invites a member can buy ...
#   BONUS_INVITE_PERIOD (30)     ... within this many days
#   BONUS_INVITE_MIN_CLASS (1)   lowest class that can buy invites
#   BONUS_INVITE_MIN_DAYS (30)   account at least this many days old
#   BONUS_INVITE_MIN_RATIO (1.0) ratio at least (checked after 1 GB downloaded)
#   BONUS_INVITE_BAD_DAYS (180)  invited members of the last N days are checked:
#                                disabled, warned or Hit & Run blocked -> no invite
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

/* ------------------------------------------------------------------ helpers */

/** Price of a shop item (0 = not offered). */
function sb_price($key) {
	$def = array('UP1' => 100, 'UP10' => 900, 'INVITE' => 500, 'FL24' => 400, 'HNR' => 300, 'VIP7' => 1000, 'TITLE' => 2000);
	return max(0, (int)tt_cfg('BONUS_PRICE_' . $key, $def[$key] ?? 0));
}

/** Number format for points: 2 345.6 */
function sb_pts($v) {
	$v = (float)$v;
	return number_format($v, (floor($v) == $v) ? 0 : 1, '.', ' ');
}

/** Writes one line into bonus_log. */
function sb_log($uid, $points, $item, $note = '') {
	if (!tt_ex_table('bonus_log'))
		return;
	SQL_Query_exec("INSERT INTO bonus_log (userid, added, points, item, note) VALUES (" . (int)$uid . ", '" . get_date_time() . "', "
		. number_format((float)$points, 1, '.', '') . ", " . sqlesc(substr($item, 0, 40)) . ", " . sqlesc(mb_substr((string)$note, 0, 255)) . ")");
}

/** Takes $price points if the member has them. True = paid. */
function sb_pay($uid, $price) {
	SQL_Query_exec("UPDATE users SET seedbonus = seedbonus - " . (int)$price . " WHERE id = " . (int)$uid . " AND seedbonus >= " . (int)$price);
	return mysqli_affected_rows($GLOBALS["DBconnector"]) === 1;
}

/** Gives the points back (an action failed after payment). */
function sb_refund($uid, $price) {
	SQL_Query_exec("UPDATE users SET seedbonus = seedbonus + " . (int)$price . " WHERE id = " . (int)$uid);
}

/**
 * Can the member buy an invite now? Returns '' when yes, otherwise the reason.
 * $u: row of the users table.
 */
function sb_invite_block($u) {
	$uid = (int)$u['id'];
	if ((int)$u['class'] < (int)tt_cfg('BONUS_INVITE_MIN_CLASS', 1))
		return tt_t("SB_INV_CLASS", "Your class can not buy invites yet.");
	$days = (int)tt_cfg('BONUS_INVITE_MIN_DAYS', 30);
	if ($days > 0 && !empty($u['added']) && strtotime($u['added'] . ' UTC') > time() - $days * 86400)
		return sprintf(tt_t("SB_INV_AGE", "Your account has to be at least %s days old."), $days);
	$minratio = (float)tt_cfg('BONUS_INVITE_MIN_RATIO', 1.0);
	if ($minratio > 0 && (float)$u['downloaded'] >= 1073741824 && (float)$u['uploaded'] / (float)$u['downloaded'] < $minratio)
		return sprintf(tt_t("SB_INV_RATIO", "You need a ratio of at least %s."), number_format($minratio, 2));
	if (($u['downloadbanned'] ?? 'no') === 'yes' || ($u['warned'] ?? 'no') === 'yes')
		return tt_t("SB_INV_WARNED", "Not possible while you are warned or banned from downloading.");
	if (function_exists('tt_hnr_count') && tt_hnr_count($uid) > 0)
		return tt_t("SB_INV_HNR", "Not possible while you have a Hit & Run.");

	// responsibility for invited members
	$bad_days = (int)tt_cfg('BONUS_INVITE_BAD_DAYS', 180);
	if ($bad_days > 0 && tt_ex_col('users', 'invited_by')) {
		$hnr_max = function_exists('tt_hnr_cfg') ? (int)tt_hnr_cfg()['max'] : 0;
		$hnr_sql = ($hnr_max > 0 && tt_ex_col('snatched', 'hnr_at'))
			? " OR (SELECT COUNT(*) FROM snatched s WHERE s.uid = u.id AND s.hnr = 'yes') >= $hnr_max" : "";
		$bad = (int)tt_ex_val("SELECT COUNT(*) FROM users u WHERE u.invited_by = $uid
			AND u.added >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL $bad_days DAY)
			AND (u.enabled = 'no' OR u.warned = 'yes'$hnr_sql)");
		if ($bad > 0)
			return sprintf(tt_t("SB_INV_BAD", "Not possible: %s member(s) you invited in the last %s days are banned, warned or blocked because of Hit & Runs."), $bad, $bad_days);
	}

	// limit per period
	$max = (int)tt_cfg('BONUS_INVITE_MAX', 2);
	$period = max(1, (int)tt_cfg('BONUS_INVITE_PERIOD', 30));
	if ($max > 0 && tt_ex_table('bonus_log')) {
		$bought = (int)tt_ex_val("SELECT COUNT(*) FROM bonus_log WHERE userid = $uid AND item = 'invite' AND added >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL $period DAY)");
		if ($bought >= $max) {
			$next = tt_ex_val("SELECT DATE_ADD(MIN(added), INTERVAL $period DAY) FROM (SELECT added FROM bonus_log WHERE userid = $uid AND item = 'invite'
				AND added >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL $period DAY) ORDER BY added DESC LIMIT $max) x", '');
			return sprintf(tt_t("SB_INV_LIMIT", "You can buy %s invites every %s days. Next one: %s"), $max, $period, $next ? gmdate("d.m.Y H:i", strtotime($next . ' UTC')) . " UTC" : "-");
		}
	}
	return '';
}

/** Points per hour the member earns right now (the same rules as announce.php). */
function sb_rate($uid) {
	$per = (float)tt_cfg('BONUS_PER_HOUR', 1);
	if ($per <= 0)
		return array(0, 0);
	$rare = (int)tt_cfg('BONUS_RARE_SEEDERS', 2);
	$rf = (float)tt_cfg('BONUS_RARE_FACTOR', 2);
	$max = (int)tt_cfg('BONUS_MAX_TORRENTS', 20);
	$r = tt_ex_row("SELECT COUNT(*) AS n, SUM(CASE WHEN t.seeders <= $rare THEN 1 ELSE 0 END) AS rare
		FROM peers p JOIN torrents t ON t.id = p.torrent WHERE p.userid = " . (int)$uid . " AND p.seeder = 'yes' AND t.external <> 'yes'");
	$n = (int)($r['n'] ?? 0);
	$sum = ($n - (int)($r['rare'] ?? 0)) + (int)($r['rare'] ?? 0) * ($rare > 0 ? $rf : 1);
	if ($max > 0 && $n > $max)
		$sum *= $max / $n;
	return array(round($sum * $per, 1), $n);
}

/* ------------------------------------------------------------------ whose page */

$uid = (int)$CURUSER['id'];
$own = true;
if (isset($_GET['id']) && (int)$_GET['id'] !== $uid) {
	tt_ex_need_class(tt_cfg('BONUS_VIEW_OTHERS_CLASS', 6));
	$uid = (int)$_GET['id'];
	$own = false;
}
$me = tt_ex_row("SELECT * FROM users WHERE id = $uid");
if (!$me)
	show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);

/* ------------------------------------------------------------------ actions */

if ($own && $_SERVER['REQUEST_METHOD'] === 'POST') {
	tt_csrf_require();
	$buy = (string)($_POST['buy'] ?? '');
	$msg = ''; $ok = false;

	// one purchase at a time per member
	$lock = "tracker_bonus_" . $uid;
	tt_ex_val("SELECT GET_LOCK(" . sqlesc($lock) . ", 5)");
	try {
		$me = tt_ex_row("SELECT * FROM users WHERE id = $uid");
		switch ($buy) {

		case 'up1':
		case 'up10':
			$gb = ($buy === 'up1') ? 1 : 10;
			$price = sb_price($buy === 'up1' ? 'UP1' : 'UP10');
			if (!$price) break;
			if (!sb_pay($uid, $price)) { $msg = tt_t("SB_NO_POINTS", "You do not have enough points."); break; }
			SQL_Query_exec("UPDATE users SET uploaded = uploaded + " . sprintf('%.0f', $gb * 1073741824) . " WHERE id = $uid");
			sb_log($uid, -$price, $buy, "$gb GB");
			$ok = true; $msg = sprintf(tt_t("SB_OK_UPLOAD", "%s GB was added to your upload."), $gb);
			break;

		case 'invite':
			$price = sb_price('INVITE');
			if (!$price) break;
			if (($why = sb_invite_block($me)) !== '') { $msg = $why; break; }
			if (!sb_pay($uid, $price)) { $msg = tt_t("SB_NO_POINTS", "You do not have enough points."); break; }
			SQL_Query_exec("UPDATE users SET invites = invites + 1 WHERE id = $uid");
			sb_log($uid, -$price, 'invite');
			$ok = true; $msg = tt_t("SB_OK_INVITE", "You have one more invite.");
			break;

		case 'fl24':
			$price = sb_price('FL24');
			if (!$price || !tt_ex_col('users', 'freeleech_until')) break;
			if (!sb_pay($uid, $price)) { $msg = tt_t("SB_NO_POINTS", "You do not have enough points."); break; }
			SQL_Query_exec("UPDATE users SET freeleech_until = DATE_ADD(GREATEST(COALESCE(freeleech_until, UTC_TIMESTAMP()), UTC_TIMESTAMP()), INTERVAL 24 HOUR) WHERE id = $uid");
			$until = tt_ex_val("SELECT freeleech_until FROM users WHERE id = $uid", '');
			sb_log($uid, -$price, 'fl24', "until $until UTC");
			$ok = true; $msg = sprintf(tt_t("SB_OK_FL", "Personal freeleech is active until %s UTC."), gmdate("d.m.Y H:i", strtotime($until . ' UTC')));
			break;

		case 'hnr':
			$price = sb_price('HNR');
			$sid = (int)($_POST['sid'] ?? 0);
			if (!$price || !tt_ex_col('snatched', 'hnr_at')) break;
			$s = tt_ex_row("SELECT s.sid, t.name FROM snatched s LEFT JOIN torrents t ON t.id = s.tid WHERE s.sid = $sid AND s.uid = $uid AND s.hnr = 'yes'");
			if (!$s) { $msg = tt_t("SB_HNR_PICK", "Choose one of your Hit & Runs."); break; }
			if (!sb_pay($uid, $price)) { $msg = tt_t("SB_NO_POINTS", "You do not have enough points."); break; }
			SQL_Query_exec("UPDATE snatched SET hnr = 'no', done = 'yes' WHERE sid = $sid AND uid = $uid AND hnr = 'yes'");
			if (mysqli_affected_rows($GLOBALS["DBconnector"]) !== 1) { sb_refund($uid, $price); break; }
			sb_log($uid, -$price, 'hnr', (string)$s['name']);
			$ok = true; $msg = sprintf(tt_t("SB_OK_HNR", "The Hit & Run for \"%s\" was removed."), $s['name']);
			break;

		case 'vip7':
			$price = sb_price('VIP7');
			if (!$price || !tt_ex_col('users', 'vip_until')) break;
			if (!sb_pay($uid, $price)) { $msg = tt_t("SB_NO_POINTS", "You do not have enough points."); break; }
			$vipclass = (int)tt_cfg('DONATE_VIP_CLASS', 4);
			$set = array("vip_until = DATE_ADD(GREATEST(COALESCE(vip_until, UTC_TIMESTAMP()), UTC_TIMESTAMP()), INTERVAL 7 DAY)");
			if (tt_ex_col('users', 'vip_reminded'))
				$set[] = "vip_reminded = 0";
			// staff and higher classes keep their class; lower classes become VIP (tt_maint_vip() gives it back)
			if ((int)$me['class'] < $vipclass) {
				$set[] = "vip_old_class = " . ((int)$me['vip_old_class'] > 0 ? (int)$me['vip_old_class'] : (int)$me['class']);
				$set[] = "class = $vipclass";
			}
			SQL_Query_exec("UPDATE users SET " . implode(", ", $set) . " WHERE id = $uid");
			$until = tt_ex_val("SELECT vip_until FROM users WHERE id = $uid", '');
			sb_log($uid, -$price, 'vip7', "until $until UTC");
			$ok = true; $msg = sprintf(tt_t("SB_OK_VIP", "You are VIP until %s UTC."), gmdate("d.m.Y H:i", strtotime($until . ' UTC')));
			break;

		case 'title':
			$price = sb_price('TITLE');
			$title = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($_POST['title'] ?? ''))));
			$title = trim(str_replace(array('[', ']', '<', '>', '"', "'"), '', $title));
			if (!$price) break;
			if ($title === '' || mb_strlen($title) > 30) { $msg = tt_t("SB_TITLE_BAD", "The title must have 1 to 30 characters."); break; }
			if (!sb_pay($uid, $price)) { $msg = tt_t("SB_NO_POINTS", "You do not have enough points."); break; }
			SQL_Query_exec("UPDATE users SET title = " . sqlesc($title) . " WHERE id = $uid");
			sb_log($uid, -$price, 'title', $title);
			$ok = true; $msg = sprintf(tt_t("SB_OK_TITLE", "Your new title: %s"), $title);
			break;

		case 'gift':
			$min = max(1, (int)tt_cfg('BONUS_GIFT_MIN', 10));
			$pts = (int)($_POST['points'] ?? 0);
			$to = tt_ex_row("SELECT id, username FROM users WHERE username = " . sqlesc(trim((string)($_POST['to'] ?? ''))) . " AND enabled = 'yes' AND status = 'confirmed'");
			if (!$to) { $msg = tt_t("SB_GIFT_NOUSER", "This member does not exist."); break; }
			if ((int)$to['id'] === $uid) { $msg = tt_t("SB_GIFT_SELF", "You can not send points to yourself."); break; }
			if ($pts < $min) { $msg = sprintf(tt_t("SB_GIFT_MIN", "The smallest gift is %s points."), $min); break; }
			if (!sb_pay($uid, $pts)) { $msg = tt_t("SB_NO_POINTS", "You do not have enough points."); break; }
			SQL_Query_exec("UPDATE users SET seedbonus = seedbonus + $pts WHERE id = " . (int)$to['id']);
			sb_log($uid, -$pts, 'gift_out', (string)$to['username']);
			sb_log((int)$to['id'], $pts, 'gift_in', (string)$me['username']);
			tt_ex_pm((int)$to['id'], tt_t("SB_GIFT_PM_SUBJECT", "You got seed bonus points"),
				sprintf(tt_t("SB_GIFT_PM_BODY", "%s sent you %s seed bonus points. [url=seedbonus.php]Open the shop[/url]"), $me['username'], $pts));
			$ok = true; $msg = sprintf(tt_t("SB_OK_GIFT", "%s points were sent to %s."), $pts, $to['username']);
			break;
		}
	} finally {
		tt_ex_val("SELECT RELEASE_LOCK(" . sqlesc($lock) . ")");
	}
	if ($msg === '')
		$msg = tt_t("SB_NOT_AVAILABLE", "This item is not available.");
	header("Location: seedbonus.php?" . ($ok ? "ok" : "err") . "=" . rawurlencode($msg));
	exit;
}

/* ------------------------------------------------------------------ page */

$balance = (float)$me['seedbonus'];
list($rate, $seeding) = sb_rate($uid);
$hnrs = function_exists('tt_hnr_count') ? tt_hnr_count($uid) : 0;

$title = $own ? tt_t("SB_TITLE", "Seed bonus") : sprintf(tt_t("SB_TITLE_OF", "Seed bonus of %s"), $me['username']);
tt_ex_head($title);
?>
<style>
.sb-hero{display:flex;gap:22px;align-items:center;flex-wrap:wrap;padding:22px;border-radius:14px;margin-bottom:12px;
	background:linear-gradient(135deg,rgba(224,168,0,.14),rgba(76,155,232,.08));border:1px solid rgba(224,168,0,.3)}
.sb-coin{position:relative;flex:none;width:78px;height:78px;border-radius:50%;display:grid;place-items:center;font-size:34px;color:#1a1200;
	background:radial-gradient(circle at 35% 30%,#ffe27a,#e0a800 70%);box-shadow:0 0 0 6px rgba(224,168,0,.15)}
.sb-coin::after{content:"";position:absolute;inset:-6px;border-radius:50%;border:2px solid rgba(224,168,0,.6);animation:sbPulse 2.2s ease-out infinite}
.sb-bal small,.sb-st small{color:var(--text-muted);text-transform:uppercase;letter-spacing:.07em;font-size:11px;font-weight:700}
.sb-bal b{display:block;font-size:38px;line-height:1.1}
.sb-hs{margin-left:auto;display:flex;gap:10px;flex-wrap:wrap}
.sb-st{background:rgba(11,21,38,.55);border:1px solid var(--border);border-radius:12px;padding:10px 16px;min-width:130px}
.sb-st b{display:block;font-size:18px;margin-top:2px}
.sb-rules{margin:0 0 20px;color:var(--text-muted);font-size:13px}.sb-rules i{color:var(--warning);margin-right:6px}
.sb-h4{margin:0 0 12px;font-size:13px;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted)}
.sb-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(225px,1fr));gap:14px}
.sb-it{background:var(--surface-2);border:1px solid var(--border);border-radius:14px;padding:16px;display:flex;flex-direction:column;gap:10px;position:relative;margin:0}
.sb-ic{position:relative;width:52px;height:52px;border-radius:50%;display:grid;place-items:center;font-size:21px;margin:4px auto 2px}
.sb-ic::after{content:"";position:absolute;inset:-5px;border-radius:50%;border:2px solid currentColor;opacity:0;animation:sbPulse 2.2s ease-out infinite}
.sb-it:nth-child(2n) .sb-ic::after{animation-delay:.6s}.sb-it:nth-child(3n) .sb-ic::after{animation-delay:1.2s}
.sb-it:hover .sb-ic{transform:scale(1.06)}.sb-ic{transition:transform .2s}
@keyframes sbPulse{0%{transform:scale(.85);opacity:.7}100%{transform:scale(1.35);opacity:0}}
@media (prefers-reduced-motion:reduce){.sb-ic::after{animation:none}}
.sb-it b.sb-name,.sb-it>p{text-align:center}
.sb-c-up{background:rgba(47,179,122,.15);color:var(--success)}.sb-c-inv{background:rgba(76,155,232,.15);color:var(--info,#4c9be8)}
.sb-c-fl{background:rgba(224,168,0,.15);color:var(--warning)}.sb-c-hnr{background:rgba(229,83,75,.15);color:var(--danger)}
.sb-c-vip{background:rgba(180,120,255,.15);color:#b98cff}.sb-c-tit{background:rgba(127,178,240,.15);color:var(--link)}
.sb-c-gift{background:rgba(47,179,122,.15);color:var(--success)}
.sb-it b.sb-name{font-size:15px}.sb-it p{margin:0;color:var(--text-muted);font-size:12.5px;line-height:1.45;flex:1}
.sb-it p.sb-why{color:var(--warning)}
.sb-pr{display:flex;align-items:center;justify-content:space-between;gap:8px;padding-top:10px;border-top:1px dotted var(--border-strong);margin-top:auto}
.sb-price{font-weight:800;color:var(--warning);white-space:nowrap}.sb-price i{margin-right:5px}
.sb-buy{border:0;border-radius:999px;padding:7px 16px;font:inherit;font-weight:700;font-size:13px;cursor:pointer;color:#fff;background:linear-gradient(135deg,#2f6fd6,#4c9be8)}
.sb-buy:hover{filter:brightness(1.1)}
.sb-buy[disabled]{background:transparent;border:1px dashed var(--border-strong);color:var(--text-muted);cursor:not-allowed;filter:none}
.sb-tag{position:absolute;top:12px;right:12px;font-size:11px;padding:2px 8px;border-radius:999px;background:rgba(47,179,122,.15);color:var(--success);font-weight:700}
.sb-inp{width:100%;box-sizing:border-box;background:var(--bg);border:1px solid var(--border-strong);border-radius:8px;color:var(--text);padding:7px 10px;font:inherit;font-size:13px}
.sb-row{display:flex;gap:8px;align-items:center}.sb-row .sb-inp{flex:1;min-width:0}
.sb-two{display:grid;grid-template-columns:1fr 1.3fr;gap:16px;margin-top:22px}
@media (max-width:800px){.sb-two{grid-template-columns:1fr}}
.sb-box{background:var(--surface-2);border:1px solid var(--border);border-radius:14px;padding:16px}
.sb-tbl{width:100%;border-collapse:collapse;font-size:13px}.sb-tbl td{padding:8px 6px;border-bottom:1px dotted var(--border-strong)}
.sb-tbl td.r{text-align:right;font-weight:700;white-space:nowrap}.sb-tbl td.d{color:var(--text-muted);white-space:nowrap}
.sb-p{color:var(--success)}.sb-m{color:var(--danger)}
.sb-msg{display:flex;gap:10px;align-items:center;padding:12px 16px;border-radius:12px;margin-bottom:14px;font-weight:600}
.sb-msg.is-ok{background:rgba(47,179,122,.12);border:1px solid rgba(47,179,122,.4)}
.sb-msg.is-err{background:rgba(229,83,75,.12);border:1px solid rgba(229,83,75,.4)}
</style>
<?php
begin_frame("<i class='fa-solid fa-coins'></i> " . tt_h($title));
echo "<div class='ex-wrap'>";
if ($own && function_exists('tt_account_menu'))
	tt_account_menu('seedbonus');

if (isset($_GET['ok']) && is_string($_GET['ok']))
	echo "<div class='sb-msg is-ok'><i class='fa-solid fa-circle-check sb-p'></i>" . tt_h($_GET['ok']) . "</div>";
elseif (isset($_GET['err']) && is_string($_GET['err']))
	echo "<div class='sb-msg is-err'><i class='fa-solid fa-triangle-exclamation sb-m'></i>" . tt_h($_GET['err']) . "</div>";

// header: balance and counters
echo "<div class='sb-hero'><div class='sb-coin'><i class='fa-solid fa-coins'></i></div>
	<div class='sb-bal'><small>" . tt_t("SB_YOUR_POINTS", "Your points") . "</small><b>" . sb_pts($balance) . "</b></div>
	<div class='sb-hs'>
		<div class='sb-st'><small>" . tt_t("SB_EARNING", "Earning now") . "</small><b class='sb-p'>+" . sb_pts($rate) . " / h</b></div>
		<div class='sb-st'><small>" . tt_t("SB_SEEDING", "Seeding") . "</small><b>" . sprintf(tt_t("SB_N_TORRENTS", "%s torrents"), (int)$seeding) . "</b></div>
		<div class='sb-st'><small>Hit &amp; Runs</small><b class='" . ($hnrs ? "sb-m" : "sb-p") . "'>" . (int)$hnrs . "</b></div>
	</div></div>";
echo "<div class='sb-rules'><i class='fa-solid fa-circle-info'></i>"
	. sprintf(tt_t("SB_RULES", "%s point per seeded hour and torrent &middot; %sx for torrents with %s or fewer seeders &middot; up to %s torrents at the same time"),
		sb_pts(tt_cfg('BONUS_PER_HOUR', 1)), sb_pts(tt_cfg('BONUS_RARE_FACTOR', 2)), (int)tt_cfg('BONUS_RARE_SEEDERS', 2), (int)tt_cfg('BONUS_MAX_TORRENTS', 20))
	. "</div>";

/** Prints one shop card. $extra: HTML between text and price, $why: reason why it can not be bought. */
function sb_card($key, $buy, $icon, $cls, $name, $text, $price, $balance, $own, $extra = '', $why = '', $tag = '') {
	if ($price <= 0)
		return;
	$can = $own && $why === '' && $balance >= $price;
	$btn = $can ? tt_t("SB_BUY", "Buy")
		: ($why !== '' ? tt_t("SB_LOCKED", "Locked") : sprintf(tt_t("SB_NEED", "Need %s"), sb_pts($price)));
	echo "<form class='sb-it' method='post' action='seedbonus.php'>
		<input type='hidden' name='buy' value='" . tt_h($buy) . "' />"
		. ($tag !== '' ? "<span class='sb-tag'>" . tt_h($tag) . "</span>" : "")
		. "<span class='sb-ic $cls'><i class='fa-solid $icon'></i></span>
		<b class='sb-name'>" . tt_h($name) . "</b>"
		. ($text !== '' ? "<p>" . tt_h($text) . "</p>" : "")
		. $extra
		. ($why !== '' ? "<p class='sb-why'><i class='fa-solid fa-lock'></i> " . tt_h($why) . "</p>" : "")
		. "<div class='sb-pr'><span class='sb-price'><i class='fa-solid fa-coins'></i>" . sb_pts($price) . "</span>
		<button type='submit' class='sb-buy'" . ($can ? "" : " disabled") . ">" . tt_h($btn) . "</button></div></form>";
}

echo "<h4 class='sb-h4'>" . tt_t("SB_SHOP", "Shop") . "</h4><div class='sb-grid'>";

sb_card('UP1', 'up1', 'fa-cloud-arrow-up', 'sb-c-up', tt_t("SB_UP1", "1 GB upload"),
	tt_t("SB_UP1_TXT", "Adds 1 GB to your uploaded amount and improves your ratio."), sb_price('UP1'), $balance, $own);

$p1 = sb_price('UP1'); $p10 = sb_price('UP10');
$save = ($p1 > 0 && $p10 > 0 && $p10 < $p1 * 10) ? "-" . round((1 - $p10 / ($p1 * 10)) * 100) . "%" : '';
sb_card('UP10', 'up10', 'fa-cloud-arrow-up', 'sb-c-up', tt_t("SB_UP10", "10 GB upload"),
	tt_t("SB_UP10_TXT", "Adds 10 GB to your uploaded amount."), $p10, $balance, $own, '', '', $save);

$invWhy = sb_invite_block($me);
$invMax = (int)tt_cfg('BONUS_INVITE_MAX', 2);
$invTxt = $invMax > 0 ? sprintf(tt_t("SB_INV_TXT_LIMIT", "One extra invite to bring a friend. At most %s every %s days - you answer for the members you invite."), $invMax, (int)tt_cfg('BONUS_INVITE_PERIOD', 30))
	: tt_t("SB_INV_TXT", "One extra invite to bring a friend. You answer for the members you invite.");
sb_card('INVITE', 'invite', 'fa-envelope-open-text', 'sb-c-inv', tt_t("SB_INVITE", "Invite"), $invTxt, sb_price('INVITE'), $balance, $own, '', $invWhy);

$flUntil = (string)($me['freeleech_until'] ?? '');
$flTxt = tt_t("SB_FL_TXT", "Personal freeleech for 24 hours: your downloads do not count.");
if ($flUntil !== '' && $flUntil !== '0000-00-00 00:00:00' && strtotime($flUntil . ' UTC') > time())
	$flTxt .= " " . sprintf(tt_t("SB_FL_ACTIVE", "Active until %s UTC - 24 h are added."), gmdate("d.m.Y H:i", strtotime($flUntil . ' UTC')));
if (tt_ex_col('users', 'freeleech_until'))
	sb_card('FL24', 'fl24', 'fa-bolt', 'sb-c-fl', tt_t("SB_FL", "Freeleech 24 h"), $flTxt, sb_price('FL24'), $balance, $own);

if (tt_ex_col('snatched', 'hnr_at')) {
	$opts = '';
	$res = SQL_Query_exec("SELECT s.sid, t.name FROM snatched s LEFT JOIN torrents t ON t.id = s.tid WHERE s.uid = $uid AND s.hnr = 'yes' ORDER BY s.hnr_at LIMIT 100");
	while ($res && ($r = mysqli_fetch_assoc($res)))
		$opts .= "<option value='" . (int)$r['sid'] . "'>" . tt_h(CutName((string)($r['name'] ?? '#' . (int)$r['sid']), 45)) . "</option>";
	$extra = $opts !== '' ? "<select name='sid' class='sb-inp'>$opts</select>" : "<p>" . tt_t("SB_HNR_NONE", "You have no Hit & Runs - great!") . "</p>";
	sb_card('HNR', 'hnr', 'fa-person-running', 'sb-c-hnr', tt_t("SB_HNR", "Remove a Hit & Run"), '', sb_price('HNR'), $balance, $own, $extra,
		$opts === '' ? tt_t("SB_HNR_NOTHING", "Nothing to remove.") : '');
}

if (tt_ex_col('users', 'vip_until')) {
	$vipTxt = tt_t("SB_VIP_TXT", "VIP status for 7 days (added to the VIP time you already have).");
	$vu = (string)($me['vip_until'] ?? '');
	if ($vu !== '' && $vu !== '0000-00-00 00:00:00' && strtotime($vu . ' UTC') > time())
		$vipTxt .= " " . sprintf(tt_t("SB_VIP_ACTIVE", "Now until %s UTC."), gmdate("d.m.Y", strtotime($vu . ' UTC')));
	sb_card('VIP7', 'vip7', 'fa-crown', 'sb-c-vip', tt_t("SB_VIP", "VIP 7 days"), $vipTxt, sb_price('VIP7'), $balance, $own);
}

sb_card('TITLE', 'title', 'fa-signature', 'sb-c-tit', tt_t("SB_TITLE_ITEM", "Custom title"), '', sb_price('TITLE'), $balance, $own,
	"<input type='text' name='title' class='sb-inp' maxlength='30' required placeholder='" . tt_h(tt_t("SB_TITLE_PH", "Your title (max 30)")) . "' value='" . tt_h((string)($me['title'] ?? '')) . "' />");

// gift points
$gmin = max(1, (int)tt_cfg('BONUS_GIFT_MIN', 10));
$canGift = $own && $balance >= $gmin;
echo "<form class='sb-it' method='post' action='seedbonus.php'><input type='hidden' name='buy' value='gift' />
	<span class='sb-ic sb-c-gift'><i class='fa-solid fa-gift'></i></span>
	<b class='sb-name'>" . tt_t("SB_GIFT", "Gift points") . "</b>
	<input type='text' name='to' class='sb-inp' required maxlength='40' placeholder='" . tt_h(tt_t("SB_GIFT_USER", "Username")) . "' />
	<div class='sb-row'><input type='number' name='points' class='sb-inp' required min='$gmin' max='" . (int)floor($balance) . "' step='1' placeholder='" . tt_h(sprintf(tt_t("SB_GIFT_PTS", "Points (min. %s)"), $gmin)) . "' />
	<button type='submit' class='sb-buy'" . ($canGift ? "" : " disabled") . ">" . tt_t("SB_SEND", "Send") . "</button></div></form>";

echo "</div>";

// tips + history
echo "<div class='sb-two'><div class='sb-box'><h4 class='sb-h4'>" . tt_t("SB_HOW", "How to earn more") . "</h4><table class='sb-tbl'>
	<tr><td><i class='fa-solid fa-seedling sb-p'></i> " . tt_t("SB_HOW1", "Keep seeding after the download has finished") . "</td></tr>
	<tr><td><i class='fa-solid fa-gem' style='color:var(--warning)'></i> " . sprintf(tt_t("SB_HOW2", "Seed rare torrents (%s or fewer seeders) - %sx points"), (int)tt_cfg('BONUS_RARE_SEEDERS', 2), sb_pts(tt_cfg('BONUS_RARE_FACTOR', 2))) . "</td></tr>
	<tr><td><i class='fa-solid fa-circle-check sb-p'></i> " . sprintf(tt_t("SB_HOW3", "Seed %s torrents at the same time for the maximum"), (int)tt_cfg('BONUS_MAX_TORRENTS', 20)) . "</td></tr>
	</table></div><div class='sb-box'><h4 class='sb-h4'>" . tt_t("SB_HISTORY", "History") . "</h4>";

$labels = array(
	'up1' => tt_t("SB_UP1", "1 GB upload"), 'up10' => tt_t("SB_UP10", "10 GB upload"), 'invite' => tt_t("SB_INVITE", "Invite"),
	'fl24' => tt_t("SB_FL", "Freeleech 24 h"), 'hnr' => tt_t("SB_HNR", "Remove a Hit & Run"), 'vip7' => tt_t("SB_VIP", "VIP 7 days"),
	'title' => tt_t("SB_TITLE_ITEM", "Custom title"), 'gift_out' => tt_t("SB_GIFT_TO", "Gift to"), 'gift_in' => tt_t("SB_GIFT_FROM", "Gift from"),
);
$hist = tt_ex_table('bonus_log') ? SQL_Query_exec("SELECT * FROM bonus_log WHERE userid = $uid ORDER BY id DESC LIMIT 20") : null;
if ($hist && mysqli_num_rows($hist)) {
	echo "<table class='sb-tbl'>";
	while ($h = mysqli_fetch_assoc($hist)) {
		$p = (float)$h['points'];
		$label = $labels[$h['item']] ?? tt_h($h['item']);
		$note = (string)$h['note'];
		if (in_array($h['item'], array('gift_out', 'gift_in'), true) && $note !== '')
			$label .= " <b>" . tt_h($note) . "</b>";
		elseif (in_array($h['item'], array('hnr', 'title'), true) && $note !== '')
			$label .= " <span style='opacity:.7'>&middot; " . tt_h(CutName($note, 40)) . "</span>";
		echo "<tr><td class='d'>" . tt_h(tt_ex_date($h['added'], "d.m. H:i")) . "</td><td>$label</td><td class='r " . ($p < 0 ? "sb-m" : "sb-p") . "'>" . ($p > 0 ? "+" : "") . sb_pts($p) . "</td></tr>";
	}
	echo "</table>";
} else {
	echo "<div class='ex-empty'>" . tt_t("SB_HISTORY_NONE", "Nothing yet.") . "</div>";
}
echo "</div></div></div>";
end_frame();
stdfoot();
