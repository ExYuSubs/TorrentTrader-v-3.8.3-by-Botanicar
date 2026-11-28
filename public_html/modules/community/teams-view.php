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
#  Changes (18.11.2026):
#   - team without members no longer throws PHP 8.5 notices (explode on NULL)
#   - each team is a card: image (or an icon if there is none), owner, date, info, members
#   - texts through T_() (language file), Font Awesome icons
#

require_once("backend/functions.php");
dbconn();

if ($site_config["MEMBERSONLY"]) {
	loggedinonly();
}

# Possibly add caching / pagination later
$res = SQL_Query_exec("SELECT teams.id, teams.name, teams.image, teams.info, teams.owner, teams.added, users.username, (SELECT GROUP_CONCAT(id, ' ', username) FROM users WHERE FIND_IN_SET(users.team, teams.id) AND users.enabled = 'yes' AND users.status = 'confirmed') AS members FROM teams LEFT JOIN users ON teams.owner = users.id WHERE users.enabled = 'yes' AND users.status = 'confirmed'");

if (!$res || mysqli_num_rows($res) == 0)
	show_error_msg(T_("ERROR"), tt_t("TEAMS_NONE", "No teams available. To create a team please contact the") . " <a href='staff.php'>" . tt_t("STAFF", "staff") . "</a>.", 1);

$tvH = static function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };

stdhead(tt_t("TEAMS_VIEW", "Teams"));
begin_frame("<i class='fa-solid fa-people-group'></i> " . tt_t("TEAMS_VIEW", "Teams"));
?>
<style>
.tv-note{text-align:center;margin:6px 0 16px;opacity:.85}
.tv-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:14px}
.tv-card{border:1px solid rgba(127,127,127,.25);border-radius:10px;overflow:hidden;background:rgba(127,127,127,.06)}
.tv-head{display:flex;gap:12px;align-items:center;padding:12px 14px;background:rgba(127,127,127,.12)}
.tv-img{width:64px;height:64px;border-radius:8px;object-fit:cover;flex:none;background:rgba(127,127,127,.15)}
.tv-ph{width:64px;height:64px;border-radius:8px;flex:none;display:flex;align-items:center;justify-content:center;background:rgba(127,127,127,.15)}
.tv-ph i{transform:scale(1.8);opacity:.6}
.tv-meta{opacity:.8;margin-top:3px}
.tv-body{padding:12px 14px}
.tv-members{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.tv-members a{padding:2px 9px;border-radius:999px;border:1px solid rgba(127,127,127,.3);text-decoration:none}
</style>
<div class="tv-note"><i class="fa-solid fa-circle-info"></i> <?php echo tt_t("TEAMS_CONTACT", "Please contact a member of staff if you would like a new team to be created."); ?> <a href="staff.php"><?php echo tt_t("STAFF", "Staff"); ?></a></div>
<div class="tv-grid">
<?php
while ($row = mysqli_fetch_assoc($res)) {
	$img   = trim((string) $row["image"]);
	$name  = $tvH($row["name"]);
	$owner = $row["username"]
		? "<a href='account-details.php?id=" . (int) $row["owner"] . "'>" . $tvH($row["username"]) . "</a>"
		: tt_t("UNKNOWN_USER", "Unknown user");

	echo "<div class='tv-card'><div class='tv-head'>";
	echo ($img !== '' && preg_match('~^(https?://|/)~i', $img))
		? "<img class='tv-img' src='" . $tvH($img) . "' alt='$name' title='$name' loading='lazy' />"
		: "<span class='tv-ph'><i class='fa-solid fa-people-group'></i></span>";
	echo "<div><b>$name</b>"
		. "<div class='tv-meta'><i class='fa-solid fa-crown'></i> " . tt_t("OWNER", "Owner") . ": $owner"
		. " &nbsp; <i class='fa-regular fa-calendar'></i> " . utc_to_tz($row["added"]) . "</div></div>";
	echo "</div><div class='tv-body'>";
	if (trim((string) $row["info"]) !== '')
		echo "<div>" . format_comment($row["info"]) . "</div>";

	//==| Members: "id username,id username,..."
	$links = array();
	foreach (explode(',', (string) $row['members']) as $member) {
		$member = explode(" ", trim($member), 2);
		if (count($member) == 2 && is_valid_id($member[0]))
			$links[] = "<a href='account-details.php?id=" . (int) $member[0] . "'>" . $tvH($member[1]) . "</a>";
	}
	echo "<div style='margin-top:10px'><i class='fa-solid fa-users'></i> " . tt_t("MEMBERS", "Members") . " (" . count($links) . ")</div>";
	echo $links ? "<div class='tv-members'>" . implode("", $links) . "</div>" : "<div style='opacity:.7;margin-top:6px'>-</div>";
	echo "</div></div>";
}
?>
</div>
<?php
end_frame();
stdfoot();
?>
