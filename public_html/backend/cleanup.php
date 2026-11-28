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
#  backend/cleanup.php - periodic site cleanup and maintenance.
#
#  Loaded and started by autoclean() in backend/functions.php when the
#  cleanup interval has passed. Reorganised on 18.11.2026: comments are in
#  English and the steps are marked; the code itself is unchanged.
#
#  Contents:
#    1. autoinvites()  - gives automatic invites to users who meet the conditions
#    2. do_cleanup()   - the cleanup itself, steps in this order:
#         2.1  remove inactive peers, update seeders / leechers / comments
#         2.2  hide long-dead torrents
#         2.3  delete accounts that stayed 'pending' too long
#         2.4  delete old site log entries
#         2.5  low ratio warnings: add / remove / ban (if enabled in config.php)
#         2.6  remove expired warnings of all other types
#         2.7  automatic invites (calls autoinvites() with different limits)
#         2.8  repair, analyze and optimize all database tables
#


/* =====================================================================
   1. AUTOMATIC INVITES
   ===================================================================== */

/**
 * Gives automatic invites to users who meet the conditions.
 *
 * A user qualifies when the account is enabled and confirmed, the downloaded
 * amount is between $minlimit and $maxlimit (GB), the ratio is at least
 * $minratio, the user is not warned, and the last invite was given more than
 * $interval days ago. Each qualifying user gets $invites invites, but never
 * more than $maxinvites[class] in total. Every change is written to the site log.
 *
 * @param int   $interval   days since the last automatic invite
 * @param float $minlimit   minimum downloaded, in GB
 * @param float $maxlimit   maximum downloaded, in GB (exclusive)
 * @param float $minratio   minimum ratio
 * @param int   $invites    invites to give
 * @param array $maxinvites maximum invites per class: [class => max]
 */
function autoinvites($interval, $minlimit, $maxlimit, $minratio, $invites, $maxinvites) {
	$time = gmtime() - ($interval*86400);
	$minlimit = $minlimit*1024*1024*1024;
	$maxlimit = $maxlimit*1024*1024*1024;
	$res = SQL_Query_exec("SELECT id, username, class, invites FROM users WHERE enabled = 'yes' AND status = 'confirmed' AND downloaded >= $minlimit AND downloaded < $maxlimit AND uploaded / downloaded >= $minratio AND warned = 'no' AND UNIX_TIMESTAMP(invitedate) <= $time");
	if (mysqli_num_rows($res) > 0) {
		while ($arr = mysqli_fetch_assoc($res)) {
			$maxninvites = $maxinvites[$arr['class']];
			if ($arr['invites'] >= $maxninvites)
				continue;
			if (($maxninvites-$arr['invites']) < $invites)
				$invites = $maxninvites - $arr['invites'];

			SQL_Query_exec("UPDATE users SET invites = invites+$invites, invitedate = NOW() WHERE id=$arr[id]");
			write_log("Gave $invites invites to '$arr[username]' - Class: ".get_user_class_name($arr['class'])."");
		}
	}
}


/* =====================================================================
   2. CLEANUP AND MAINTENANCE
   ===================================================================== */

/**
 * Main cleanup / maintenance routine, started periodically by autoclean().
 * The steps run in the order listed at the top of this file (2.1 - 2.8).
 */
function do_cleanup() {
	global $site_config;

	/* --- 2.1 Peers and torrent counters ---------------------------------
	   Delete peers that did not announce within the announce interval, then
	   recount seeders, leechers and comments for every torrent. For external
	   torrents only the comment count is updated (their peers come from the
	   external tracker). */
	$deadtime = get_date_time(gmtime() - $site_config['announce_interval']);
	SQL_Query_exec("DELETE FROM peers WHERE last_action < '$deadtime'");

	$torrents = array();
	$res = SQL_Query_exec("SELECT torrent, seeder, COUNT(*) AS c FROM peers GROUP BY torrent, seeder");
	while ($row = mysqli_fetch_assoc($res)) {
		if ($row["seeder"] == "yes")
			$key = "seeders";
		else
			$key = "leechers";
		$torrents[$row["torrent"]][$key] = $row["c"];
	}

	$res = SQL_Query_exec("SELECT torrent, COUNT(torrent) as c FROM comments WHERE torrent > 0 GROUP BY torrent");
	while ($row = mysqli_fetch_assoc($res)) {
		$torrents[$row["torrent"]]["comments"] = $row["c"];
	}

	$fields = explode(":", "comments:leechers:seeders");
	$res = SQL_Query_exec("SELECT id, external, seeders, leechers, comments FROM torrents WHERE banned = 'no'");
	while ($row = mysqli_fetch_assoc($res)) {
		$id = $row["id"];

		$torr = $torrents[$id] ?? [];

		foreach ($fields as $field) {
			if (!isset($torr[$field])) {
				$torr[$field] = 0;
			}
		}

		$update = array();
		foreach ($fields as $field) {
			if ($row["external"] == "no" || $field == "comments") {
				if ($torr[$field] != $row[$field]) {
					$update[] = "$field = " . $torr[$field];
				}
			}
		}

		if (count($update)) {
			SQL_Query_exec("UPDATE torrents SET " . implode(",", $update) . " WHERE id = $id");
		}
	}

	/* --- 2.2 Dead torrents ----------------------------------------------
	   Local torrents without seeders and leechers for longer than
	   max_dead_torrent_time (config.php) are hidden (visible = 'no'). */
	$deadtime = gmtime() - $site_config["max_dead_torrent_time"];
	SQL_Query_exec("UPDATE torrents SET visible='no' WHERE visible='yes' AND last_action < FROM_UNIXTIME($deadtime) AND seeders = '0' AND leechers = '0' AND external !='yes'");

	/* --- 2.3 Pending accounts -------------------------------------------
	   Accounts still 'pending' after signup_timeout (config.php) are deleted. */
	$deadtime = gmtime() - $site_config["signup_timeout"];
	SQL_Query_exec("DELETE FROM users WHERE status = 'pending' AND added < FROM_UNIXTIME($deadtime)");

	/* --- 2.4 Site log ---------------------------------------------------
	   Log entries older than LOGCLEAN seconds (config.php) are deleted. */
	$ts = gmtime() - $site_config["LOGCLEAN"];
	SQL_Query_exec("DELETE FROM log WHERE added < FROM_UNIXTIME($ts)");

	/* --- 2.5 Low ratio warnings (ratiowarn_* in config.php) -------------
	   a) class 1 users with a ratio below ratiowarn_minratio (and at least
	      ratiowarn_mingigs downloaded) get a 'Poor Ratio' warning and a PM
	   b) users who fixed their ratio get the warning removed and a PM
	   c) users whose warning expired without fixing the ratio are disabled */
	if ($site_config["ratiowarn_enable"]){
		$minratio = $site_config["ratiowarn_minratio"];
		$downloaded = $site_config["ratiowarn_mingigs"]*1024*1024*1024;
		$length = $site_config["ratiowarn_daystowarn"];

		// a) add warnings
		$res = SQL_Query_exec("SELECT id,username FROM users WHERE class = 1 AND warned = 'no' AND enabled='yes' AND uploaded / downloaded < $minratio AND downloaded >= $downloaded");

		if (mysqli_num_rows($res) > 0){
			$timenow = get_date_time();
			$reason = "You have been warned because of having low ratio. You need to get a ".$minratio." before next ".$length." days or your account may be banned.";

			$expiretime = gmdate("Y-m-d H:i:s", gmtime() + (86400 * $length));

			while ($arr = mysqli_fetch_assoc($res)){
				SQL_Query_exec("INSERT INTO warnings (userid, reason, added, expiry, warnedby, type) VALUES ('".$arr["id"]."','".$reason."','".$timenow."','".$expiretime."','0','Poor Ratio')");
				SQL_Query_exec("UPDATE users SET warned='yes' WHERE id='".$arr["id"]."'");
				SQL_Query_exec("INSERT INTO messages (sender, receiver, added, msg, poster) VALUES ('0', '".$arr["id"]."', '".$timenow."', '".$reason."', '0')");
				write_log("Auto Leech warning has been <b>added</b> for: <a href='account-details.php?id=".$arr["id"]."'>".$arr["username"]."</a>");
			}
		}

		// b) remove warnings from users who fixed their ratio
		$res1 = SQL_Query_exec("SELECT users.id, users.username FROM users INNER JOIN warnings ON users.id=warnings.userid WHERE type='Poor Ratio' AND active = 'yes' AND warned = 'yes'  AND enabled='yes' AND uploaded / downloaded >= $minratio AND downloaded >= $downloaded");
		if (mysqli_num_rows($res1) > 0){
			$timenow = get_date_time();
			$reason = "Your warning of low ratio has been removed. We highly recommend you to keep a your ratio up to not be warned again.\n";

			while ($arr1 = mysqli_fetch_assoc($res1)){
				write_log("Auto Leech warning has been removed for: <a href='account-details.php?id=".$arr1["id"]."'>".$arr1["username"]."</a>");

				SQL_Query_exec("UPDATE users SET warned = 'no' WHERE id = '".$arr1["id"]."'");
				SQL_Query_exec("UPDATE warnings SET expiry = '$timenow', active = 'no' WHERE userid = $arr1[id]");
				SQL_Query_exec("INSERT INTO messages (sender, receiver, added, msg, poster) VALUES ('0', '".$arr1["id"]."', '".$timenow."', '".$reason."', '0')");
			}
		}

		// c) disable users whose warning expired and the ratio is still low
		$res = SQL_Query_exec("SELECT users.id, users.username, UNIX_TIMESTAMP(warnings.expiry) AS expiry
                       FROM users
                       INNER JOIN warnings ON users.id=warnings.userid
                       WHERE type='Poor Ratio' AND active='yes' AND class=1
                       AND enabled='yes' AND warned='yes'
                       AND uploaded / downloaded < $minratio
                       AND downloaded >= $downloaded");

		if ($res && mysqli_num_rows($res) > 0) {
			$timenow = get_date_time();
			$expires = (86400 * $length);
			while ($arr = mysqli_fetch_assoc($res)) {
				if (gmtime() - $arr["expiry"] >= 0) {
					SQL_Query_exec("UPDATE users SET enabled='no', warned='no' WHERE id='".$arr["id"]."'");
					write_log("User <a href='account-details.php?id=".$arr["id"]."'>".$arr["username"]."</a> has been banned (Auto Leech warning).");
				}
			}
		}

	}

	/* --- 2.6 Expired warnings (all types except 'Poor Ratio') ------------
	   Warnings whose expiry date has passed are deactivated and the user is
	   no longer marked as warned. */
	$res = SQL_Query_exec("SELECT users.id, users.username, warnings.expiry
                       FROM users
                       INNER JOIN warnings ON users.id=warnings.userid
                       WHERE type != 'Poor Ratio'
                       AND warned = 'yes'
                       AND enabled='yes'
                       AND warnings.active = 'yes'
                       AND warnings.expiry < '".get_date_time()."'");

	if ($res && mysqli_num_rows($res) > 0) {
		while ($arr1 = mysqli_fetch_assoc($res)) {
			SQL_Query_exec("UPDATE users SET warned = 'no' WHERE id = ".$arr1["id"]);
			SQL_Query_exec("UPDATE warnings SET active = 'no' WHERE userid = ".$arr1["id"]." AND expiry < '".get_date_time()."'");
			write_log("Removed warning for ".$arr1["username"].". Expiry: ".$arr1["expiry"]);
		}
	}

	/* --- 2.7 Automatic invites -------------------------------------------
	   Maximum invites per class, then autoinvites() for each download range:
	   autoinvites(days, min GB, max GB, min ratio, invites to give, max per class) */
	$maxinvites[1] = 5;
	$maxinvites[2] = 10;
	$maxinvites[3] = 20;
	$maxinvites[4] = 25;
	$maxinvites[5] = 100;
	$maxinvites[6] = 100;
	$maxinvites[7] = 400;

	autoinvites(21, 1, 4, 0.50, 1, $maxinvites);
	autoinvites(14, 1, 4, 0.90, 2, $maxinvites);
	autoinvites(14, 4, 7, 0.95, 2, $maxinvites);

	$maxinvites[1] = 7;
	autoinvites(14, 7, 10, 1.00, 3, $maxinvites);

	$maxinvites[1] = 10;
	autoinvites(14, 10, 100000, 1.05, 4, $maxinvites);

	/* --- 2.8 Database tables ---------------------------------------------
	   Repair, analyze and optimize every table in the database. */
	$res = SQL_Query_exec("SHOW TABLES");

	while ( $table = mysqli_fetch_row($res) )
	{
		SQL_Query_exec("REPAIR TABLE `$table[0]`;");
		SQL_Query_exec("ANALYZE TABLE `$table[0]`;");
		SQL_Query_exec("OPTIMIZE TABLE `$table[0]`;");
	}
}

?>
