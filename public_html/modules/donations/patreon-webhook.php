<?php
#================================#
#       TorrentTrader 3.00       #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#

require_once("backend/functions.php");
dbconn();

while (ob_get_level()) ob_end_clean();
header("Content-Type: text/plain; charset=utf-8");

$secret = (string)tt_cfg('PATREON_WEBHOOK_SECRET', '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !tt_cfg('PATREON_ENABLED', false) || $secret === '') {
	http_response_code(403);
	exit;
}

$raw = (string)file_get_contents('php://input');
$sig = strtolower(trim((string)($_SERVER['HTTP_X_PATREON_SIGNATURE'] ?? '')));
if ($raw === '' || strlen($raw) > 1048576 || !hash_equals(hash_hmac('md5', $raw, $secret), $sig)) {
	http_response_code(403);
	error_log("patreon-webhook.php: bad signature");
	exit;
}

$event = (string)($_SERVER['HTTP_X_PATREON_EVENT'] ?? '');
$json = json_decode($raw, true);
$data = is_array($json) ? ($json['data'] ?? null) : null;
if (!is_array($data) || ($data['type'] ?? '') !== 'member') {
	http_response_code(200);
	exit;
}

$member_id = preg_replace('/[^A-Za-z0-9\-]/', '', (string)($data['id'] ?? ''));
$a = (array)($data['attributes'] ?? array());
$email  = trim((string)($a['email'] ?? ''));
$name   = trim((string)($a['full_name'] ?? ''));
$status = (string)($a['patron_status'] ?? '');
$charge = (string)($a['last_charge_status'] ?? '');
$date   = (string)($a['last_charge_date'] ?? '');
$cents  = (int)($a['currently_entitled_amount_cents'] ?? 0);

if (in_array($event, array('members:delete', 'members:pledge:delete'), true) || $status === 'former_patron') {
	write_log("Patreon: member " . tt_h($name !== '' ? $name : $member_id) . " is no longer a patron");
	http_response_code(200);
	exit;
}

// a successful charge -> one donation per charge date
if ($status === 'active_patron' && strcasecmp($charge, 'Paid') === 0 && $date !== '' && $cents > 0 && $member_id !== '') {
	$day = substr(preg_replace('/[^0-9\-T:]/', '', $date), 0, 10);
	$txn = 'patreon-' . $member_id . '-' . $day;
	$cur = strtoupper((string)tt_cfg('PATREON_CURRENCY', tt_cfg('DONATE_CURRENCY', 'EUR')));
	$id = tt_donation_record('patreon', $txn, $cents / 100, $cur, $email, $name, $raw);
	if ($id)
		write_log("Patreon payment " . tt_h($txn) . " (" . number_format($cents / 100, 2) . " $cur) received");
}

http_response_code(200);
exit;
