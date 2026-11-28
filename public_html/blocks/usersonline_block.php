<?php

#================================#
#       TorrentTrader 3.8.3      #
#  http://torrenttrader.uk       #
#--------------------------------#
#   Created by M-Jay             #
#   Modified by MicroMonkey,     #
#   Coco, Botanicar, Spiritblue  #
#================================#
#
#  Changes (18.11.2026, same font size everywhere):
#   - <font color> -> <span style="color:..."> (colours of the user classes from config.php)
#   - the legend showed "Power User" twice: the uploader button had the wrong
#     text and a "ban" icon -> "Uploader" with an upload icon
#   - bootstrap classes text-red / text-gold (not loaded) -> theme classes
#   - one list of classes instead of 9 copies of the same code; usernames escaped
#
#  Changes (27.11.2026, side block look - ui.css sections 20 + 21):
#   - number of members online today as a big counter
#   - legend as small chips (icon + name in the class colour), only classes
#     that really have somebody online today are listed, with their count
#   - names as chips in the class colour; donor star / warned sign kept
#

begin_frame(T_("ONLINE_USERS_TODAY"));

$expires = 60; // cache time in seconds

if (($rows = $TTCache->Get("usersonlinetoday_block", $expires)) === false) {
	$res = SQL_Query_exec("SELECT id, username, class, donated, warned FROM users WHERE enabled = 'yes' AND status = 'confirmed' AND username != 'System' AND UNIX_TIMESTAMP('" . get_date_time() . "') - UNIX_TIMESTAMP(users.last_access) <= 86400 ORDER BY username");
	$rows = array();
	while ($res && ($row = mysqli_fetch_assoc($res)))
		$rows[] = $row;
	$TTCache->Set("usersonlinetoday_block", $rows, $expires);
}

// class number => [colour key in config.php, icon, label]
$classes = array(
	8 => array('siteowner_color',       'fa-gavel',          T_("CLASS_USER_FONDATOR")),
	7 => array('administrator_color',   'fa-user-graduate',  T_("CLASS_USER_ADMINISTRATOR")),
	6 => array('super_moderator_color', 'fa-user-astronaut', T_("CLASS_USER_SUPER_MODERATOR")),
	5 => array('moderator_color',       'fa-user-gear',      T_("CLASS_USER_MODERATOR")),
	4 => array('uploader_color',        'fa-upload',         tt_t("CLASS_USER_UPLOADER", "Uploader")),
	3 => array('vip_color',             'fa-user-shield',    T_("CLASS_USER_VIP")),
	2 => array('power_user_color',      'fa-user-tie',       T_("CLASS_USER_POWER")),
	1 => array('user_color',            'fa-user',           T_("CLASS_USER")),
	9 => array('system_color',          'fa-database',       T_("CLASS_SYSTEM")),
);

// safe colour value from config.php (#abc, #aabbcc or a colour name)
$ucColor = static function ($key) use ($site_config) {
	$c = (string) ($site_config[$key] ?? '');
	return preg_match('/^(#[0-9a-fA-F]{3,6}|[a-zA-Z]+)$/', $c) ? $c : 'var(--text)';
};

$perClass = array();
foreach ($rows as $row)
	$perClass[(int)$row['class']] = ($perClass[(int)$row['class']] ?? 0) + 1;

echo "<div class='sb' id='uOnline'>";

//==| Counter
echo "<div class='sb-count-big'><span class='sb-ring is-sm is-pulse' style='--c:var(--success)'><i class='fa-solid fa-signal'></i></span>"
	. "<b>" . number_format(count($rows)) . "</b><span>" . tt_t("SB_ONLINE_24H", "members in the last 24 hours") . "</span></div>";

//==| Legend (only classes that are online today)
echo "<div class='sb-chips is-legend'>";
foreach ($classes as $num => $c) {
	if (empty($perClass[$num]))
		continue;
	$col = $ucColor($c[0]);
	echo "<span class='sb-chip' style='--c:$col'><i class='fa-solid {$c[1]}'></i>" . $c[2] . " <em>" . (int)$perClass[$num] . "</em></span>";
}
echo "</div>";

//==| Members online today
if (!$rows) {
	echo "<div class='sb-note'><i class='fa-solid fa-moon'></i>" . T_("NO_USERS_ONLINE") . "</div>";
} else {
	echo "<div class='sb-names'>";
	foreach ($rows as $row) {
		$col = isset($classes[$row['class']]) ? $ucColor($classes[$row['class']][0]) : 'var(--text)';
		$warned  = ($row['warned'] == 'yes') ? "<i class='fa-solid fa-ban tt-danger'></i>" : "";
		$donated = ($row['donated'] > 0) ? "<i class='fa-solid fa-star tt-gold'></i>" : "";
		echo "<a href='account-details.php?id=" . (int) $row['id'] . "' style='--c:$col'>" . htmlspecialchars($row["username"]) . "$donated$warned</a>";
	}
	echo "</div>";
}
echo "</div>\n";

end_frame();
?>
