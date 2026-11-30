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
#  Security / accounting rework (27.11.2026, same fixes as on exyusubs):
#   1. IP address: the "ip" parameter of the client is IGNORED (anyone could
#      write any address there). The real address comes from the connection;
#      behind Cloudflare from CF-Connecting-IP, but only when the request
#      really comes from a Cloudflare / local / TRUSTED_PROXIES address.
#   2. A client is found by torrent + peer_id (+ user), never by IP, so a new
#      IP from the provider (router restart, IPv4 <-> IPv6, IPv6 privacy
#      address) updates the same peer row instead of creating a second one.
#   3. Two locations: DOWNLOADING from a second network at the same time is
#      refused (account sharing). Seeding from several machines is allowed.
#      Addresses from the same /24 (IPv4) or /64 (IPv6) network count as the
#      same place, and IPv4 is never compared with IPv6 (dual stack clients).
#   4. Counting: a smaller counter with the same peer_id is no longer a
#      "restart" that adds everything again (libtorrent subtracts bad pieces,
#      IPv4/IPv6 announces can arrive out of order). Download counted in one
#      announce can never be bigger than the torrent size x DL_CAP_FACTOR.
#   5. "completed" is counted once per user and torrent (force recheck and
#      re-adding a torrent sent it again and raised times_completed).
#   6. Freeleech: torrent freeleech, timed torrent freeleech (freeleech_until)
#      and personal freeleech of donors (users.freeleech_until).
#   7. The passkey trick "passkey?info_hash=..." could overwrite ANY global
#      variable ($GLOBALS[$name]); now only the known announce keys are read.
#   8. Flood protection: an announce sooner than ANNOUNCE_MIN_INTERVAL seconds
#      after the last one gets the peer list but writes nothing.
#   9. Connectable check: 2 s timeout instead of 5, IPv6 in brackets, the
#      result of the same IP:port is reused, no check for "stopped".
#  10. Compact peer lists (compact=1, IPv4 "peers" + IPv6 "peers6").
#  11. Port, numbers and event are validated; banned / disabled users and
#      users without download rights get a clear message.
#
#  Snatch list, Hit & Run and seed bonus (27.11.2026):
#  12. Every member + torrent has one row in "snatched": upload, download,
#      seed time (ltime), start, finish (ctime) and last seeding (seed_last).
#      Seed time is the real time between two announces while seeding
#      (at most one announce interval + 5 minutes, so a client that was
#      off does not get the pause counted).
#  13. Seed bonus: BONUS_PER_HOUR points per seeded hour and torrent; torrents
#      with BONUS_RARE_SEEDERS seeders or fewer give BONUS_RARE_FACTOR times
#      more; with more than BONUS_MAX_TORRENTS torrents seeding at the same
#      time the hour is shared (no points for hundreds of idle torrents).
#      External torrents give nothing.
#  14. A member with HNR_MAX or more Hit & Runs can not START a new download
#      (seeding is always allowed). The Hit & Run check itself runs in
#      backend/extras.php (tt_maint_hnr), started by the site cleanup.
#
#  Optional settings in backend/config.php (defaults in brackets):
#   $site_config['ANNOUNCE_MIN_INTERVAL'] (30)   seconds between two counted announces
#   $site_config['DL_CAP_FACTOR']         (1.10) max download per announce = size x factor, 0 = off
#   $site_config['MULTIIP_BLOCK']         (true) refuse downloading from a second network
#   $site_config['MULTIIP_V4_PREFIX']     (24)   same IPv4 network = same place
#   $site_config['MULTIIP_V6_PREFIX']     (64)   same IPv6 network = same place
#   $site_config['TRUSTED_PROXIES']       ([])   extra proxy ranges, e.g. array('203.0.113.0/24')
#   $site_config['HNR_ENABLED']           (true) Hit & Run download block on / off
#   $site_config['HNR_MAX']               (3)    Hit & Runs that block new downloads
#   $site_config['BONUS_PER_HOUR']        (1)    points per seeded hour and torrent
#   $site_config['BONUS_MAX_TORRENTS']    (20)   torrents that count at full rate at the same time
#   $site_config['BONUS_RARE_SEEDERS']    (2)    "rare" torrent = this many seeders or fewer
#   $site_config['BONUS_RARE_FACTOR']     (2)    multiplier for rare torrents
#   $site_config['SLOTS_ENABLED']         (true) download slots on / off
#   $site_config['SLOTS_CLASS']           (array(1 => 4)) start slots per class, not listed = no limit
#   $site_config['SLOTS_MAX_EXTRA']       (8)    most extra slots a member can earn
#   $site_config['SLOTS_HNR_BASE']        (true) with a Hit & Run only the start slots count
#
#  Double upload (27.11.2026): a torrent marked "x2" (torrents.doubleup,
#  optional end torrents.doubleup_until) counts the upload DOUBLEUP_FACTOR
#  times (default 2) - for the member's upload and for the snatch record of
#  that torrent. Needs sql/tracker_slots_x2_install.sql.
#
#  Site settings (27.11.2026): values changed in Admin CP -> Site settings
#  (table site_settings) override config.php for the keys used here.
#
#  Download slots (27.11.2026): a member can download (leech) only as many
#  torrents at the same time as he has slots; seeding needs no slot. The
#  slot count is calculated like tt_slots_max() in backend/extras.php
#  (section 7) - keep both the same. Needs sql/tracker_slots_install.sql.
#
#  Needs the tables from sql/tracker_hnr_bonus_install.sql (peers.peer_id as
#  VARBINARY(20), peers.userid as a number, new snatched columns).
#

// Please Note: Languages should not be implemented here...
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ini_set('display_errors', 0);

require_once "backend/mysql.php";
require_once "backend/config.php";
require_once "backend/mysql.class.php";
require_once "backend/cache.php";

// Ensure no prior output pollutes bencoded response
while (ob_get_level() > 0) {
	@ob_end_clean();
}

/* ---------------------------------------------------------------------
   Helpers
   --------------------------------------------------------------------- */
function sqlesc($x) {
	if (is_int($x)) return $x;
	return "'" . mysqli_real_escape_string($GLOBALS["DBconnector"], (string)$x) . "'";
}
function benc_str($s) { return strlen($s) . ":$s"; }
function benc_resp_raw($x) {
	while (ob_get_level() > 0) {
		@ob_end_clean();
	}
	header("Content-Type: text/plain");
	header("Pragma: no-cache");
	header("Cache-Control: no-store");
	if (extension_loaded('zlib') && !ini_get('zlib.output_compression')
		&& isset($_SERVER["HTTP_ACCEPT_ENCODING"]) && strpos($_SERVER["HTTP_ACCEPT_ENCODING"], "gzip") !== false) {
		header("Content-Encoding: gzip");
		echo gzencode($x, 9, FORCE_GZIP);
	} else {
		echo $x;
	}
	exit();
}
function err($msg) {
	benc_resp_raw("d" . benc_str("failure reason") . benc_str((string)$msg) . "e");
}
function gmtime() { return strtotime(gmdate("Y-m-d H:i:s")); }
function get_date_time($timestamp = 0) {
	return $timestamp ? gmdate("Y-m-d H:i:s", $timestamp) : gmdate("Y-m-d H:i:s");
}
function portblacklisted($port) {
	return ($port >= 411 && $port <= 413) || $port == 1214 ||
		($port >= 6346 && $port <= 6347) || $port == 4662 || $port == 6699;
}

/** True if $ip is inside $cidr ("1.2.3.0/24", "2400:cb00::/32" or a single address). */
function ann_ip_in_cidr($ip, $cidr) {
	$parts = explode('/', trim((string)$cidr), 2);
	$i = @inet_pton(trim((string)$ip));
	$n = @inet_pton($parts[0]);
	if ($i === false || $n === false || strlen($i) !== strlen($n))
		return false;
	$bits = isset($parts[1]) ? (int)$parts[1] : strlen($i) * 8;
	$bytes = intdiv($bits, 8);
	if ($bytes && substr($i, 0, $bytes) !== substr($n, 0, $bytes))
		return false;
	$rest = $bits % 8;
	if ($rest) {
		$mask = 0xFF << (8 - $rest) & 0xFF;
		if ((ord($i[$bytes]) & $mask) !== (ord($n[$bytes]) & $mask))
			return false;
	}
	return true;
}

/** Real address of the client: only trusted proxies may tell us another address. */
function ann_client_ip() {
	global $site_config;
	$remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
	$local = array('127.0.0.0/8', '::1', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', 'fc00::/7');
	if (!empty($site_config['TRUSTED_PROXIES']) && is_array($site_config['TRUSTED_PROXIES']))
		$local = array_merge($local, $site_config['TRUSTED_PROXIES']);
	$cloudflare = array(
		'173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
		'108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
		'162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
		'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
		'2a06:98c0::/29', '2c0f:f248::/32',
	);
	$in = static function ($ip, $list) {
		foreach ($list as $c)
			if (ann_ip_in_cidr($ip, $c)) return true;
		return false;
	};

	// Forwarded headers are believed only when the request comes from our own proxy;
	// then the X-Forwarded-For chain is read from the right, skipping our proxies.
	$peer = $remote;
	if ($in($remote, $local)) {
		$chain = array();
		foreach (explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')) as $hop) {
			$hop = trim($hop);
			if (filter_var($hop, FILTER_VALIDATE_IP)) $chain[] = $hop;
		}
		for ($i = count($chain) - 1; $i >= 0; $i--) {
			$peer = $chain[$i];
			if (!$in($peer, $local)) break;
		}
	}

	// the request comes from Cloudflare -> the client is in CF-Connecting-IP
	if (($site_config['USE_CLOUDFLARE'] ?? true) && $in($peer, $cloudflare)) {
		$cf = trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
		if (filter_var($cf, FILTER_VALIDATE_IP)) return $cf;
	}
	return filter_var($peer, FILTER_VALIDATE_IP) ? $peer : '';
}

/** Network of an address for the "same place" test: "4:1.2.3.0/24" or "6:2a00:..::/64". */
function ann_net($ip) {
	global $site_config;
	$bin = @inet_pton((string)$ip);
	if ($bin === false) return '';
	$v6 = strlen($bin) === 16;
	if ($v6 && substr($bin, 0, 12) === "\0\0\0\0\0\0\0\0\0\0\xff\xff") {   // ::ffff:1.2.3.4
		$bin = substr($bin, 12);
		$v6 = false;
	}
	$bits = $v6 ? (int)($site_config['MULTIIP_V6_PREFIX'] ?? 64) : (int)($site_config['MULTIIP_V4_PREFIX'] ?? 24);
	$bits = max(8, min($v6 ? 128 : 32, $bits));
	$out = '';
	for ($i = 0; $i < strlen($bin); $i++) {
		$keep = max(0, min(8, $bits - $i * 8));
		$out .= chr(ord($bin[$i]) & (0xFF << (8 - $keep) & 0xFF));
	}
	return ($v6 ? '6:' : '4:') . inet_ntop($out) . '/' . $bits;
}

/**
 * Bytes to count since the last announce of the same client.
 *  - counter grew            -> the difference
 *  - small drop              -> nothing (bad pieces removed / requests out of order), keep the higher value
 *  - drop to half or less    -> real restart of the counter, count the new value
 * $store gets the value to save as the base for the next announce.
 */
function ann_delta($now, $before, &$store = null) {
	$now = max(0, (int)$now);
	$before = max(0, (int)$before);
	if ($now >= $before) {
		$store = $now;
		return $now - $before;
	}
	if ($now <= intdiv($before, 2)) {
		$store = $now;
		return $now;
	}
	$store = $before;
	return 0;
}

/** Can the tracker connect to ip:port? Reuses a known result of the same address. */
function ann_connectable($ip, $port) {
	if ($ip === '' || $port <= 0) return "no";
	$res = SQL_Query_exec("SELECT connectable FROM peers WHERE ip = " . sqlesc($ip) . " AND port = " . (int)$port . " AND connectable = 'yes' LIMIT 1");
	if ($res && mysqli_num_rows($res)) return "yes";
	$host = (strpos($ip, ':') !== false) ? "[$ip]" : $ip;
	$sock = @fsockopen($host, $port, $errno, $errstr, 2);
	if ($sock) {
		fclose($sock);
		return "yes";
	}
	return "no";
}

/* ---------------------------------------------------------------------
   Database
   --------------------------------------------------------------------- */
$GLOBALS["DBconnector"] = @mysqli_connect($mysql_host, $mysql_user, $mysql_pass);
if (!$GLOBALS["DBconnector"]) err('Tracker is temporarily unavailable (database).');
if (!@mysqli_select_db($GLOBALS["DBconnector"], $mysql_db)) err('Tracker is temporarily unavailable (database).');

// settings changed in Admin CP -> Site settings (table site_settings) override
// config.php - only the keys used here, with the same checks as
// tt_settings_schema() in backend/extras.php (section 10)
$ann_set_keys = array(
	'HNR_ENABLED' => 'bool', 'HNR_MAX' => array(0, 100),
	'BONUS_PER_HOUR' => array(0, 100), 'BONUS_MAX_TORRENTS' => array(0, 1000),
	'BONUS_RARE_SEEDERS' => array(0, 100), 'BONUS_RARE_FACTOR' => array(1, 10),
	'SLOTS_ENABLED' => 'bool', 'SLOTS_CLASS' => 'classmap', 'SLOTS_MAX_EXTRA' => array(0, 500), 'SLOTS_HNR_BASE' => 'bool',
	'DOUBLEUP_FACTOR' => array(1, 10),
);
try { $res = @mysqli_query($GLOBALS["DBconnector"], "SELECT skey, svalue FROM site_settings"); } catch (\Throwable $e) { $res = false; }   // table missing = config.php only
while ($res && ($row = mysqli_fetch_assoc($res))) {
	$k = $row['skey'];
	if (!isset($ann_set_keys[$k]))
		continue;
	$v = json_decode((string)$row['svalue'], true);
	$t = $ann_set_keys[$k];
	if ($t === 'bool') {
		$site_config[$k] = (bool)$v;
	} elseif ($t === 'classmap') {
		if (is_array($v)) {
			$map = array();
			foreach ($v as $c => $n)
				if (is_numeric($c) && is_numeric($n) && $n >= 0 && $n <= 999) $map[(int)$c] = (int)$n;
			$site_config[$k] = $map + (is_array($site_config[$k] ?? null) ? $site_config[$k] : array());
		}
	} elseif (is_numeric($v) && $v >= $t[0] && $v <= $t[1]) {
		$site_config[$k] = $v + 0;
	}
}

$MEMBERSONLY      = !empty($site_config["MEMBERSONLY"]);
$MEMBERSONLY_WAIT = !empty($site_config["MEMBERSONLY_WAIT"]);
$now_dt           = get_date_time();

// BLOCK ACCESS WITH WEB BROWSERS
$agent = substr((string)($_SERVER["HTTP_USER_AGENT"] ?? ''), 0, 120);
if (preg_match("/^Mozilla|^Opera|^Chrome|^Google|^Edge|^Links|^Lynx/i", $agent)) die("No");

/* ---------------------------------------------------------------------
   Request
   --------------------------------------------------------------------- */
$q = $_GET;

// Some clients glue the next key onto the passkey ("passkey?info_hash=...").
// Only the known announce keys may be taken from it - never any other variable.
$passkey = (string)($q["passkey"] ?? '');
if (strpos($passkey, "?") !== false) {
	list($passkey, $tail) = explode("?", $passkey, 2);
	parse_str($tail, $extra);
	foreach (array("info_hash", "peer_id", "port", "uploaded", "downloaded", "left", "event", "compact", "no_peer_id", "numwant", "key") as $k)
		if (!isset($q[$k]) && isset($extra[$k]) && is_string($extra[$k]))
			$q[$k] = $extra[$k];
}

foreach (array("info_hash", "peer_id", "port", "uploaded", "downloaded", "left") as $k)
	if (!isset($q[$k]) || !is_string($q[$k]) || $q[$k] === '')
		err("Missing key: $k");

$info_hash  = (string)$q["info_hash"];
$peer_id    = (string)$q["peer_id"];
$port       = (int)$q["port"];
$uploaded   = max(0, (int)$q["uploaded"]);
$downloaded = max(0, (int)$q["downloaded"]);
$left       = max(0, (int)$q["left"]);
$event      = strtolower((string)($q["event"] ?? ''));
$compact    = (int)($q["compact"] ?? 0) === 1;
$no_peer_id = (int)($q["no_peer_id"] ?? 0) === 1;

if (!in_array($event, array('', 'started', 'stopped', 'completed', 'paused'), true))
	err("Invalid event");
if ($event === 'paused') $event = '';

if (strlen($peer_id) != 20) err("Invalid peer_id");
$peer_hex = bin2hex($peer_id);

if (strlen($info_hash) == 20)
	$info_hash = bin2hex($info_hash);
elseif (strlen($info_hash) != 40 || !ctype_xdigit($info_hash))
	err("Invalid info hash value.");
$info_hash = strtolower($info_hash);

if ($port < 1 || $port > 65535) err("Invalid port");
if (portblacklisted($port)) err("Port $port is blacklisted");

if ($MEMBERSONLY && !preg_match('/^[0-9a-f]{32}$/i', $passkey))
	err("Invalid passkey");

// real address of the client (the "ip" parameter is never used)
$ip = ann_client_ip();
if ($ip === '') err("Unable to determine your IP address");

// numwant
$rsize = 50;
foreach (array("num want", "numwant", "num_want") as $k) {
	if (isset($q[$k])) { $rsize = max(1, (int)$q[$k]); break; }
}

// Agent Ban
$agentarray = array_map("trim", explode(",", (string)($site_config["BANNED_AGENTS"] ?? "")));
$useragent = substr($peer_id, 0, 8);
foreach ($agentarray as $bannedclient) {
	if ($bannedclient !== '' && strpos($useragent, $bannedclient) !== false)
		err("Client is banned");
}

/**
 * Allowed download slots of a member, 0 = no limit.
 * Same rules as tt_slots_max() in backend/extras.php (section 7).
 */
function ann_slots_max($user, $cfg, $userid) {
	if (isset($user['slots_override']) && $user['slots_override'] !== null && $user['slots_override'] !== '')
		return max(0, (int)$user['slots_override']);
	$map = $cfg['SLOTS_CLASS'] ?? array(1 => 4);
	$base = is_array($map) ? max(0, (int)($map[(int)($user['class'] ?? 0)] ?? 0)) : 0;
	if ($base === 0)
		return 0;
	$extra = min((int)($user['slots_extra'] ?? 0), max(0, (int)($cfg['SLOTS_MAX_EXTRA'] ?? 8)));
	if ($extra > 0 && ($cfg['SLOTS_HNR_BASE'] ?? true)) {
		$res = SQL_Query_exec("SELECT 1 FROM `snatched` WHERE `uid` = " . (int)$userid . " AND `hnr` = 'yes' LIMIT 1");
		if ($res && mysqli_num_rows($res) > 0)
			$extra = 0;
	}
	return $base + $extra;
}

/* ---------------------------------------------------------------------
   User
   --------------------------------------------------------------------- */
$userid = 0;
$user = array();
if ($MEMBERSONLY) {
	$res = SQL_Query_exec("SELECT u.*, g.`can_download` AS g_can_download
		FROM `users` u INNER JOIN `groups` g ON u.`class` = g.`group_id`
		WHERE u.`passkey` = " . sqlesc($passkey) . " LIMIT 1");
	$user = $res ? mysqli_fetch_assoc($res) : null;
	if (!$user) err("Cannot locate a user with that passkey!");
	if (($user["enabled"] ?? 'yes') !== 'yes') err("Your account is disabled.");
	if (($user["status"] ?? 'confirmed') !== 'confirmed') err("Your account is not confirmed.");
	$canDownload = strtolower((string)($user["g_can_download"] ?? "yes"));
	if ($left > 0 && ($canDownload === "no" || $canDownload === "0")) err("You do not have permission to download.");
	$userid = (int)$user["id"];
}

/* ---------------------------------------------------------------------
   Torrent
   --------------------------------------------------------------------- */
$res = SQL_Query_exec("SELECT *, `seeders` + `leechers` AS numpeers, UNIX_TIMESTAMP(`added`) AS ts
	FROM `torrents` WHERE `info_hash` = " . sqlesc($info_hash) . " LIMIT 1");
$torrent = $res ? mysqli_fetch_assoc($res) : null;
if (!$torrent) err("Torrent not found on this tracker - hash=$info_hash");
if (($torrent["banned"] ?? '') === 'yes') err("Torrent has been banned - hash=$info_hash");
$torrentid = (int)$torrent["id"];
$tsize = (float)($torrent["size"] ?? 0);

$seeder = ($left == 0) ? "yes" : "no";

/* ---------------------------------------------------------------------
   This client (found by torrent + peer_id + user, never by IP)
   --------------------------------------------------------------------- */
$selfwhere = "`torrent` = $torrentid AND `peer_id` = X'$peer_hex'" . ($MEMBERSONLY ? " AND `userid` = $userid" : "");
$res = SQL_Query_exec("SELECT *, UNIX_TIMESTAMP(`last_action`) AS la FROM `peers` WHERE $selfwhere LIMIT 1");
$self = ($res && mysqli_num_rows($res)) ? mysqli_fetch_assoc($res) : null;

/* ---------------------------------------------------------------------
   Peer list for the answer
   --------------------------------------------------------------------- */
$peerlimit = min(50, max(1, (int)$rsize));
$numpeers = (int)($torrent["numpeers"] ?? 0);
$limit = ($numpeers > $peerlimit) ? "ORDER BY RAND() LIMIT " . ($peerlimit + 1) : "";
$res = SQL_Query_exec("SELECT `ip`, `port`, `peer_id`, `seeder` FROM `peers`
	WHERE `torrent` = $torrentid AND NOT (`peer_id` = X'$peer_hex'" . ($MEMBERSONLY ? " AND `userid` = $userid" : "") . ") $limit");

$peers4 = ""; $peers6 = ""; $plist = ""; $count = 0;
while ($res && ($row = mysqli_fetch_assoc($res))) {
	if ($count >= $peerlimit) break;
	if ($seeder === "yes" && ($row["seeder"] ?? 'no') === "yes") continue;   // seeders do not need other seeders
	$pip = (string)$row["ip"];
	$pport = (int)$row["port"];
	$bin = @inet_pton($pip);
	if ($bin === false || $pport < 1) continue;
	$count++;
	if ($compact) {
		if (strlen($bin) === 4) $peers4 .= $bin . pack("n", $pport);
		else $peers6 .= $bin . pack("n", $pport);
	} else {
		$plist .= "d" . benc_str("ip") . benc_str($pip);
		if (!$no_peer_id) $plist .= benc_str("peer id") . benc_str((string)$row["peer_id"]);
		$plist .= benc_str("port") . "i" . $pport . "ee";
	}
}

$interval = (int)($site_config['announce_interval'] ?? 1800);
$resp  = "d";
$resp .= benc_str("complete")     . "i" . (int)($torrent['seeders'] ?? 0) . "e";
$resp .= benc_str("downloaded")   . "i" . (int)($torrent['times_completed'] ?? 0) . "e";
$resp .= benc_str("incomplete")   . "i" . (int)($torrent['leechers'] ?? 0) . "e";
$resp .= benc_str("interval")     . "i" . $interval . "e";
$resp .= benc_str("min interval") . "i" . min(300, $interval) . "e";
if ($compact) {
	$resp .= benc_str("peers") . benc_str($peers4);
	if ($peers6 !== "") $resp .= benc_str("peers6") . benc_str($peers6);
} else {
	$resp .= benc_str("peers") . "l" . $plist . "e";
}
$resp .= "e";

/* ---------------------------------------------------------------------
   Flood protection: too soon after the last announce -> answer only
   --------------------------------------------------------------------- */
$min_iv = (int)($site_config['ANNOUNCE_MIN_INTERVAL'] ?? 30);
if ($self && $event === '' && $min_iv > 0 && (gmtime() - (int)$self["la"]) < $min_iv)
	benc_resp_raw($resp);

/* ---------------------------------------------------------------------
   New client on this torrent: wait time + second location
   --------------------------------------------------------------------- */
$connectable = $self ? (string)($self["connectable"] ?? "no") : "no";
if (!$self && $event !== 'stopped') {

	// wait time for low ratio classes (unchanged rules)
	if ($MEMBERSONLY_WAIT && $MEMBERSONLY && $left > 0) {
		$waitClasses = array_filter(array_map('trim', explode(",", (string)($site_config["WAIT_CLASS"] ?? ""))));
		if (in_array((string)($user["class"] ?? ''), $waitClasses, true)) {
			$gigs = ((float)($user["uploaded"] ?? 0)) / (1024 * 1024 * 1024);
			$elapsed = floor((gmtime() - (int)($torrent["ts"] ?? 0)) / 3600);
			$downloadedBytes = (float)($user["downloaded"] ?? 0);
			$uploadedBytes   = (float)($user["uploaded"] ?? 0);
			$ratio = ($downloadedBytes > 0) ? ($uploadedBytes / $downloadedBytes) : 1;

			if ($ratio == 0 && $gigs == 0) $wait = (int)($site_config["WAITA"] ?? 0);
			elseif ($ratio < (float)($site_config["RATIOA"] ?? 0) || $gigs < (float)($site_config["GIGSA"] ?? 0)) $wait = (int)($site_config["WAITA"] ?? 0);
			elseif ($ratio < (float)($site_config["RATIOB"] ?? 0) || $gigs < (float)($site_config["GIGSB"] ?? 0)) $wait = (int)($site_config["WAITB"] ?? 0);
			elseif ($ratio < (float)($site_config["RATIOC"] ?? 0) || $gigs < (float)($site_config["GIGSC"] ?? 0)) $wait = (int)($site_config["WAITC"] ?? 0);
			elseif ($ratio < (float)($site_config["RATIOD"] ?? 0) || $gigs < (float)($site_config["GIGSD"] ?? 0)) $wait = (int)($site_config["WAITD"] ?? 0);
			else $wait = 0;

			if ($elapsed < $wait)
				err("Wait Time (" . ($wait - $elapsed) . " hours) - Visit " . (string)($site_config["SITEURL"] ?? "") . " for more info");
		}
	}

	// too many Hit & Runs: no new downloads until they are seeded (seeding stays allowed)
	if ($MEMBERSONLY && $left > 0 && ($site_config['HNR_ENABLED'] ?? true) && ($torrent["external"] ?? 'no') !== 'yes') {
		$hnr_max = (int)($site_config['HNR_MAX'] ?? 3);
		$res = SQL_Query_exec("SELECT COUNT(*) FROM `snatched` WHERE `uid` = $userid AND `hnr` = 'yes'");
		$hnr_count = ($res && ($row = mysqli_fetch_row($res))) ? (int)$row[0] : 0;
		if ($hnr_max > 0 && $hnr_count >= $hnr_max)
			err("You have $hnr_count Hit & Runs. Seed them back to start new downloads - see your snatch list on the site.");
	}

	// download slots: no new download when all slots are taken (seeding needs no slot)
	if ($MEMBERSONLY && $left > 0 && ($site_config['SLOTS_ENABLED'] ?? true) && array_key_exists('slots_extra', $user)) {
		$slots = ann_slots_max($user, $site_config, $userid);
		if ($slots > 0) {
			$fresh = get_date_time(gmtime() - ($interval + 300));
			$res = SQL_Query_exec("SELECT COUNT(DISTINCT `torrent`) FROM `peers` WHERE `userid` = $userid AND `seeder` = 'no' AND `torrent` <> " . (int)$torrentid . " AND `last_action` >= '$fresh'");
			$used = ($res && ($row = mysqli_fetch_row($res))) ? (int)$row[0] : 0;
			if ($used >= $slots)
				err("All your download slots are in use ($used/$slots). Finish or stop a download first - seeding needs no slot.");
		}
	}

	// downloading from a second network at the same time = account sharing
	if ($MEMBERSONLY && $left > 0 && ($site_config['MULTIIP_BLOCK'] ?? true)) {
		$mynet = ann_net($ip);
		$fresh = get_date_time(gmtime() - ($interval + 300));
		$res = SQL_Query_exec("SELECT DISTINCT `ip` FROM `peers` WHERE `userid` = $userid AND `seeder` = 'no' AND `last_action` >= '$fresh'");
		while ($res && ($row = mysqli_fetch_assoc($res))) {
			$other = ann_net($row["ip"]);
			if ($other === '' || $mynet === '' || $other[0] !== $mynet[0])
				continue;   // IPv4 is never compared with IPv6 (dual stack client)
			if ($other !== $mynet)
				err("You are already downloading from another location. Downloading from two places at the same time is not allowed.");
		}
	}

	$connectable = ann_connectable($ip, $port);
} elseif ($self && $event !== 'stopped' && ((string)$self["ip"] !== $ip || (int)$self["port"] !== $port || $connectable !== "yes")) {
	// new address / port of the same client, or still not connectable -> check again
	$connectable = ann_connectable($ip, $port);
}

/* ---------------------------------------------------------------------
   Upload / download of this announce
   --------------------------------------------------------------------- */
$store_ul = $uploaded;
$store_dl = $downloaded;
$upthis = $downthis = 0;
if ($self) {
	$upthis   = ann_delta($uploaded, $self["uploaded"], $store_ul);
	$downthis = ann_delta($downloaded, $self["downloaded"], $store_dl);
}

// safety limit: one announce can never count more than size x factor of download
$dl_cap_factor = (float)($site_config["DL_CAP_FACTOR"] ?? 1.10);
if ($dl_cap_factor > 0 && $tsize > 0 && $downthis > $tsize * $dl_cap_factor)
	$downthis = (int)floor($tsize * $dl_cap_factor);

// freeleech: torrent, timed torrent freeleech, personal freeleech of the user
$is_free = ((string)($torrent["freeleech"] ?? '0') === '1');
if (!$is_free && !empty($torrent["freeleech_until"]) && $torrent["freeleech_until"] !== '0000-00-00 00:00:00')
	$is_free = strtotime($torrent["freeleech_until"] . ' UTC') > time();
if (!$is_free && !empty($user["freeleech_until"]) && $user["freeleech_until"] !== '0000-00-00 00:00:00')
	$is_free = strtotime($user["freeleech_until"] . ' UTC') > time();

// double upload ("x2" torrents): the upload counts DOUBLEUP_FACTOR times
$up_factor = 1;
if (($torrent["doubleup"] ?? 'no') === 'yes'
	&& (empty($torrent["doubleup_until"]) || $torrent["doubleup_until"] === '0000-00-00 00:00:00' || strtotime($torrent["doubleup_until"] . ' UTC') > time()))
	$up_factor = max(1, (float)($site_config['DOUBLEUP_FACTOR'] ?? 2));
$upcount = (int)round($upthis * $up_factor);

if (($upthis > 0 || $downthis > 0) && $userid > 0) {
	$set = "`uploaded` = `uploaded` + $upcount" . ($is_free ? "" : ", `downloaded` = `downloaded` + $downthis");
	SQL_Query_exec("UPDATE `users` SET $set WHERE `id` = $userid") or err("Tracker error: Unable to update stats");
}

/* ---------------------------------------------------------------------
   Snatch record (snatched), seed time and seed bonus
   --------------------------------------------------------------------- */
if ($MEMBERSONLY && $userid > 0) {
	$now = gmtime();
	$res = SQL_Query_exec("SELECT * FROM `snatched` WHERE `tid` = $torrentid AND `uid` = $userid LIMIT 1");
	$snat = ($res && mysqli_num_rows($res)) ? mysqli_fetch_assoc($res) : null;

	// seed time: real time between two announces while seeding, capped
	$elapsed = 0;
	if ($self && ($self["seeder"] ?? 'no') === 'yes' && ($seeder === 'yes' || $event === 'stopped'))
		$elapsed = max(0, min($now - (int)$self["la"], $interval + 300));

	if (!$snat) {
		if ($event !== 'stopped') {
			// started as a seeder (uploader, or the files were already there) or an external
			// torrent: there is nothing to give back, so no seed obligation
			$done = ($left == 0 || (int)($torrent["owner"] ?? 0) === $userid || ($torrent["external"] ?? 'no') === 'yes') ? 'yes' : 'no';
			SQL_Query_exec("INSERT IGNORE INTO `snatched` (`tid`, `uid`, `stime`, `utime`, `ltime`, `uload`, `dload`, `completed`, `hnr`, `done`, `ctime`, `seed_last`)
				VALUES ($torrentid, $userid, $now, $now, 0, $upcount, $downthis, '0', 'no', '$done', 0, " . ($seeder === 'yes' ? $now : 0) . ")");
		}
	} else {
		$set = array("`utime` = $now", "`uload` = `uload` + $upcount", "`dload` = `dload` + $downthis");
		if ($elapsed > 0)
			$set[] = "`ltime` = `ltime` + $elapsed";
		if ($seeder === 'yes' && $event !== 'stopped')
			$set[] = "`seed_last` = $now";
		// finished downloading: "completed" event, leecher -> seeder, or back with all files after a restart
		$finished = ($left == 0 && (string)$snat["completed"] !== '1' && $snat["done"] !== 'yes'
			&& ($event === 'completed' || ($self && ($self["seeder"] ?? 'no') === 'no') || (float)$snat["dload"] + $downthis > 0));
		if ($finished) {
			$set[] = "`completed` = '1'";
			if ((int)($snat["ctime"] ?? 0) === 0)
				$set[] = "`ctime` = $now";
		}
		SQL_Query_exec("UPDATE `snatched` SET " . implode(", ", $set) . " WHERE `sid` = " . (int)$snat["sid"]);
	}

	// seed bonus for the seeded time (not for external torrents)
	$per_hour = (float)($site_config['BONUS_PER_HOUR'] ?? 1);
	if ($elapsed > 0 && $per_hour > 0 && ($torrent["external"] ?? 'no') !== 'yes') {
		$factor = ((int)($torrent["seeders"] ?? 0) <= (int)($site_config['BONUS_RARE_SEEDERS'] ?? 2)) ? (float)($site_config['BONUS_RARE_FACTOR'] ?? 2) : 1.0;
		$max_t = (int)($site_config['BONUS_MAX_TORRENTS'] ?? 20);
		if ($max_t > 0) {
			$res = SQL_Query_exec("SELECT COUNT(*) FROM `peers` WHERE `userid` = $userid AND `seeder` = 'yes'");
			$seeding_now = ($res && ($row = mysqli_fetch_row($res))) ? max(1, (int)$row[0]) : 1;
			if ($seeding_now > $max_t)
				$factor *= $max_t / $seeding_now;
		}
		$points = round($elapsed / 3600 * $per_hour * $factor, 1);
		if ($points > 0)
			SQL_Query_exec("UPDATE `users` SET `seedbonus` = `seedbonus` + $points WHERE `id` = $userid");
	}
}

/* ---------------------------------------------------------------------
   Events
   --------------------------------------------------------------------- */
$updateset = array();

if ($event === "stopped") {
	if ($self) {
		SQL_Query_exec("DELETE FROM `peers` WHERE $selfwhere");
		if (mysqli_affected_rows($GLOBALS["DBconnector"])) {
			$updateset[] = (($self["seeder"] ?? "no") === "yes")
				? "seeders = (CASE WHEN (seeders < 1) THEN 0 ELSE (seeders - 1) END)"
				: "leechers = (CASE WHEN (leechers < 1) THEN 0 ELSE (leechers - 1) END)";
		}
	}
} else {
	// "completed": only a real finish, and only once per user and torrent
	if ($event === "completed" && $left == 0) {
		$first = true;
		if ($userid > 0) {
			$res = SQL_Query_exec("SELECT 1 FROM `completed` WHERE `userid` = $userid AND `torrentid` = $torrentid LIMIT 1");
			$first = !($res && mysqli_num_rows($res));
			if ($first)
				SQL_Query_exec("INSERT INTO `completed` (`userid`, `torrentid`, `date`) VALUES ($userid, $torrentid, '$now_dt')");
		} elseif ($self && ($self["seeder"] ?? "no") === "yes") {
			$first = false;
		}
		if ($first)
			$updateset[] = "times_completed = times_completed + 1";
	}

	if ($self) {
		SQL_Query_exec("UPDATE `peers` SET `ip` = " . sqlesc($ip) . ", `passkey` = " . sqlesc($passkey) . ", `port` = $port,
			`uploaded` = $store_ul, `downloaded` = $store_dl, `to_go` = $left, `connectable` = '$connectable',
			`last_action` = '$now_dt', `client` = " . sqlesc($agent) . ", `seeder` = '$seeder' WHERE $selfwhere");

		if ((string)($self["seeder"] ?? "no") !== $seeder) {
			$updateset[] = ($seeder === "yes") ? "seeders = seeders + 1" : "seeders = (CASE WHEN (seeders < 1) THEN 0 ELSE (seeders - 1) END)";
			$updateset[] = ($seeder === "yes") ? "leechers = (CASE WHEN (leechers < 1) THEN 0 ELSE (leechers - 1) END)" : "leechers = leechers + 1";
		}
	} else {
		$ret = SQL_Query_exec("INSERT INTO `peers` (`connectable`, `torrent`, `peer_id`, `ip`, `passkey`, `port`, `uploaded`, `downloaded`, `to_go`, `started`, `last_action`, `seeder`, `userid`, `client`)
			VALUES ('$connectable', $torrentid, X'$peer_hex', " . sqlesc($ip) . ", " . sqlesc($passkey) . ",
				$port, $uploaded, $downloaded, $left, '$now_dt', '$now_dt', '$seeder', $userid, " . sqlesc($agent) . ")");
		if ($ret && mysqli_affected_rows($GLOBALS["DBconnector"]) > 0)
			$updateset[] = ($seeder === "yes") ? "seeders = seeders + 1" : "leechers = leechers + 1";
	}

	// SEEDED, MAKE VISIBLE
	if ($seeder === "yes") {
		if (($torrent["banned"] ?? "no") != "yes")
			$updateset[] = "visible = 'yes'";
		$updateset[] = "last_action = '$now_dt'";
	}
}

if ($updateset)
	SQL_Query_exec("UPDATE `torrents` SET " . implode(", ", $updateset) . " WHERE `id` = $torrentid")
		or err("Tracker error: Unable to update torrent");

benc_resp_raw($resp);
