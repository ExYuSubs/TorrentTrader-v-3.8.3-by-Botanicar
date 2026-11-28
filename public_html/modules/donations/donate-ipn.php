<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - PayPal IPN    #
#================================#
#
#  modules/donations/donate-ipn.php - PayPal Instant Payment Notification (25.11.2026)
#  PayPal calls this address after every payment (see Admin CP -> Donations -> Setup).
#
#  Checks before anything is saved:
#   1. the message is sent back to PayPal and must come back as "VERIFIED"
#      (nobody can fake a payment by calling this URL)
#   2. the receiver must be our PayPal e-mail (PAYPAL_EMAIL)
#   3. currency must be DONATE_CURRENCY
#   4. txn_id is unique - a repeated notification is ignored
#   5. the member comes from the signed "custom" field (or the payer e-mail)
#  Refunds / reversals mark the original payment as refunded (rewards are
#  not taken back automatically - the staff sees it in the list).
#

require_once("backend/functions.php");
dbconn();

// PayPal expects HTTP 200 and an empty body
while (ob_get_level()) ob_end_clean();
header("Content-Type: text/plain; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !tt_cfg('PAYPAL_ENABLED', false))
	exit;

$raw = (string)file_get_contents('php://input');
if ($raw === '' || strlen($raw) > 65535)
	exit;

// ---- 1. verify with PayPal
$verify_url = tt_cfg('PAYPAL_SANDBOX', false) ? 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr' : 'https://ipnpb.paypal.com/cgi-bin/webscr';
$answer = '';
if (function_exists('curl_init')) {
	$ch = curl_init($verify_url);
	curl_setopt_array($ch, array(
		CURLOPT_POST => true,
		CURLOPT_POSTFIELDS => 'cmd=_notify-validate&' . $raw,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_SSL_VERIFYPEER => true,
		CURLOPT_SSL_VERIFYHOST => 2,
		CURLOPT_CONNECTTIMEOUT => 15,
		CURLOPT_TIMEOUT => 30,
		CURLOPT_HTTPHEADER => array('Connection: Close', 'User-Agent: TorrentTrader-IPN'),
	));
	$answer = (string)curl_exec($ch);
	curl_close($ch);
} else {
	$ctx = stream_context_create(array('http' => array('method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: TorrentTrader-IPN\r\n", 'content' => 'cmd=_notify-validate&' . $raw, 'timeout' => 30)));
	$answer = (string)@file_get_contents($verify_url, false, $ctx);
}
if (trim($answer) !== 'VERIFIED') {
	error_log("donate-ipn.php: not verified (" . substr(trim($answer), 0, 50) . ")");
	exit;
}

// the raw body is parsed by hand (PHP would change "." in names, and the charset may differ)
$p = array();
foreach (explode('&', $raw) as $pair) {
	$kv = explode('=', $pair, 2);
	if (count($kv) == 2)
		$p[urldecode($kv[0])] = urldecode($kv[1]);
}
if (!empty($p['charset']) && strtolower($p['charset']) !== 'utf-8' && function_exists('mb_convert_encoding'))
	foreach ($p as $k => $v) $p[$k] = @mb_convert_encoding($v, 'UTF-8', $p['charset']);

// ---- 2. our account?
$me = strtolower((string)tt_cfg('PAYPAL_EMAIL', ''));
$receiver = strtolower(trim((string)($p['receiver_email'] ?? ($p['business'] ?? ''))));
if ($me === '' || ($receiver !== $me && strtolower(trim((string)($p['business'] ?? ''))) !== $me)) {
	error_log("donate-ipn.php: wrong receiver $receiver");
	exit;
}

$status = (string)($p['payment_status'] ?? '');
$txn    = (string)($p['txn_id'] ?? '');

// ---- refunds / reversals
if (in_array($status, array('Refunded', 'Reversed', 'Canceled_Reversal'), true)) {
	$parent = (string)($p['parent_txn_id'] ?? '');
	if ($parent !== '' && $status !== 'Canceled_Reversal') {
		SQL_Query_exec("UPDATE donations SET status = 'refunded' WHERE provider = 'paypal' AND txn_id = " . tt_sqlq($parent));
		write_log("PayPal payment " . tt_h($parent) . " was " . strtolower($status) . " - check the rewards of the member");
	}
	exit;
}

if ($status !== 'Completed' || $txn === '')
	exit;

// ---- 3. currency
$currency = strtoupper((string)($p['mc_currency'] ?? ''));
$amount = (float)($p['mc_gross'] ?? 0);
if ($currency !== strtoupper((string)tt_cfg('DONATE_CURRENCY', 'EUR')) || $amount <= 0) {
	error_log("donate-ipn.php: wrong currency/amount $currency $amount ($txn)");
	write_log("PayPal payment " . tt_h($txn) . " ignored: currency " . tt_h($currency) . " / amount $amount");
	exit;
}

// ---- 4 + 5. save (unique txn) and give the rewards
$userid = tt_donation_custom_user($p['custom'] ?? '');
$name = trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? ''));
$id = tt_donation_record('paypal', $txn, $amount, $currency, (string)($p['payer_email'] ?? ''), $name, $raw, $userid);
if ($id)
	write_log("PayPal donation " . tt_h($txn) . " ($amount $currency) received" . ($userid ? " for user ID $userid" : " - not matched to a member"));
exit;
