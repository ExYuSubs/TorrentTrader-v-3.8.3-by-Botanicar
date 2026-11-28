<?php
#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - Donate block  #
#================================#
#
#  blocks/donate_block.php (26.11.2026)
#   - pulsing heart, short text, monthly goal bar (DONATE_GOAL_AMOUNT)
#   - own VIP status for donors
#   - members: "PayPal" button posts straight to PayPal (amount is entered
#     there, the payment is credited automatically), "Patreon" opens the
#     Patreon page; guests get a link to donate.php (login first)
#   - "All options" -> donate.php (tiers, rewards, donor list)
#   Add it in Admin CP - Blocks (name: donate). Settings in backend/config.php.
#
#   Width: the side columns of the theme are table cells with automatic
#   layout - a cell grows to the widest line of its content. ".dnb" has
#   width:0 + min-width:100%, so the block never asks for more space and
#   always takes exactly the width of its column; the text wraps.
#

if (!function_exists('tt_donation_paypal_ready'))
	return; // backend/extras.php is missing - show nothing instead of an error

global $CURUSER;
$dnb_paypal  = tt_donation_paypal_ready();
$dnb_patreon = tt_donation_patreon_ready();
$dnb_goal    = (float)tt_cfg('DONATE_GOAL_AMOUNT', 0);

begin_block(tt_t("DONB_TITLE", "Support us"));
?>
<style>
.dnb{display:flex;flex-direction:column;align-items:center;gap:10px;text-align:center;padding:6px 0;width:0;min-width:100%;max-width:100%;box-sizing:border-box}
.dnb *,.dnb *::before,.dnb *::after{box-sizing:border-box;max-width:100%}
.dnb-heart{position:relative;width:64px;height:64px;flex:0 0 auto;display:flex;align-items:center;justify-content:center;margin:6px 0}
.dnb-heart::before{content:"";position:absolute;inset:0;border-radius:50%;border:2px solid #e2445c;animation:dnb-ring 2.2s ease-out infinite}
.dnb-heart i{font-size:34px;color:#e2445c;animation:dnb-beat 1.1s ease-in-out infinite}
.dnb p{margin:0;width:100%;line-height:1.5;opacity:.85;white-space:normal;overflow-wrap:anywhere}
.dnb-goal{width:100%}
.dnb-goal-top{display:flex;justify-content:space-between;gap:6px;margin-bottom:4px;opacity:.85}
.dnb-bar{height:8px;border-radius:999px;background:var(--surface-2,#2c2c2c);overflow:hidden}
.dnb-bar span{display:block;height:100%;background:linear-gradient(90deg,#e2445c,#f9a03f);border-radius:999px}
.dnb-btns{display:flex;flex-direction:column;gap:7px;width:100%}
.dnb-btns form{margin:0;width:100%}
.dnb-btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:9px 12px;border:0;border-radius:999px;color:#fff !important;text-decoration:none !important;cursor:pointer;font-weight:bold;white-space:normal;text-align:center;transition:transform .15s ease,filter .15s ease}
.dnb-btn:hover{transform:translateY(-1px);filter:brightness(1.08)}
.dnb-btn.is-paypal{background:#0070ba}
.dnb-btn.is-patreon{background:#f96854}
.dnb-btn.is-all{background:transparent;border:1px solid var(--border,#3a3a3a);color:inherit !important;font-weight:normal}
.dnb-vip{padding:4px 10px;border-radius:999px;border:1px solid #f9a03f;color:#f9a03f;white-space:normal}
@keyframes dnb-beat{0%,100%{transform:scale(1)}15%{transform:scale(1.18)}30%{transform:scale(1)}45%{transform:scale(1.12)}}
@keyframes dnb-ring{0%{transform:scale(.7);opacity:.8}100%{transform:scale(1.4);opacity:0}}
@media (prefers-reduced-motion:reduce){.dnb-heart::before,.dnb-heart i{animation:none}}
</style>
<div class="dnb">
	<div class="dnb-heart" aria-hidden="true"><i class="fa-solid fa-heart"></i></div>
	<p><?php echo tt_h(tt_t("DONB_TEXT", "The site has no ads. Help us pay the server - donors get VIP and other rewards.")); ?></p>
<?php
if ($dnb_goal > 0) {
	$dnb_month = tt_donation_month_total();
	$dnb_pct = min(100, (int)round($dnb_month / $dnb_goal * 100));
	echo "<div class='dnb-goal'><div class='dnb-goal-top'><span>" . tt_h(tt_t("DON_MONTH_GOAL", "Goal of this month")) . "</span><b>$dnb_pct%</b></div>"
		. "<div class='dnb-bar' title='" . tt_h(strip_tags(tt_ex_money($dnb_month) . " / " . tt_ex_money($dnb_goal))) . "'><span style='width:$dnb_pct%'></span></div></div>";
}

if (!empty($CURUSER)) {
	$dnb_me = tt_ex_row("SELECT vip_until, donor_lifetime FROM users WHERE id = " . (int)$CURUSER['id']) ?: array();
	if (!empty($dnb_me['donor_lifetime']))
		echo "<span class='dnb-vip'><i class='fa-solid fa-crown'></i> " . tt_h(tt_t("DONB_VIP_LIFETIME", "Permanent VIP - thank you!")) . "</span>";
	elseif (!empty($dnb_me['vip_until']) && strtotime($dnb_me['vip_until'] . ' UTC') > time())
		echo "<span class='dnb-vip'><i class='fa-solid fa-crown'></i> " . tt_h(sprintf(tt_t("DONB_VIP_UNTIL", "VIP until %s"), strip_tags(tt_ex_date($dnb_me['vip_until'])))) . "</span>";
}

echo "<div class='dnb-btns'>";
if (!empty($CURUSER)) {
	if ($dnb_paypal)
		echo tt_donation_paypal_form($CURUSER['id'], 0, '', 'open', 'dnb-btn is-paypal', "PayPal", '');
	if ($dnb_patreon)
		echo "<a class='dnb-btn is-patreon' href='" . tt_h(tt_cfg('PATREON_URL', '')) . "' target='_blank' rel='noopener'><i class='fa-brands fa-patreon'></i> Patreon</a>";
} elseif ($dnb_paypal || $dnb_patreon) {
	echo "<a class='dnb-btn is-paypal' href='donate.php'><i class='fa-solid fa-right-to-bracket'></i> " . tt_h(tt_t("DONB_LOGIN", "Log in to donate")) . "</a>";
}
echo "<a class='dnb-btn is-all' href='donate.php'><i class='fa-solid fa-gift'></i> " . tt_h(tt_t("DONB_ALL", "All options & rewards")) . "</a>";
echo "</div>";
?>
</div>
<?php
end_block();
