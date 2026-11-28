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
#  blocks/navigate_block.php - navigation (26.11.2026)
#   - every link is a button: icon in a rounded square, name, arrow
#   - the page you are on is highlighted
#   - dotted lines between the groups (torrents / members / info)
#   - the same permissions as before (view_torrents, edit_torrents, view_users)
#   - takes exactly the width of its column, colours from the theme
#

if (!$site_config["MEMBERSONLY"] || $CURUSER) {
	begin_block(T_("NAVIGATION"));

	$can_torrents = isset($CURUSER["view_torrents"]) && ($CURUSER["view_torrents"] == "yes" || !$site_config["MEMBERSONLY"]);
	$can_edit     = isset($CURUSER["edit_torrents"]) && $CURUSER["edit_torrents"] == "yes";
	$can_users    = isset($CURUSER["view_users"]) && $CURUSER["view_users"] == "yes";

	// groups of links: array(file, icon, label); empty groups are skipped
	$bnv_groups = array(
		array(array('index.php', 'fa-house', T_("HOME"))),
		array(),
		array(),
		array(array('rules.php', 'fa-scale-balanced', T_("SITE_RULES")), array('faq.php', 'fa-circle-question', T_("FAQ"))),
	);
	if ($can_torrents) {
		$bnv_groups[0][] = array('torrents.php', 'fa-compass', T_("BROWSE_TORRENTS"));
		$bnv_groups[0][] = array('torrents-today.php', 'fa-calendar-day', T_("TODAYS_TORRENTS"));
		$bnv_groups[0][] = array('torrents-search.php', 'fa-magnifying-glass', T_("SEARCH"));
		$bnv_groups[0][] = array('torrents-needseed.php', 'fa-seedling', T_("TORRENT_NEED_SEED"));
	}
	if ($can_edit)
		$bnv_groups[1][] = array('torrents-import.php', 'fa-file-import', T_("MASS_TORRENT_IMPORT"));
	if ($can_users) {
		$bnv_groups[2][] = array('teams-view.php', 'fa-people-group', T_("TEAMS"));
		$bnv_groups[2][] = array('memberlist.php', 'fa-users', T_("MEMBERS"));
		$bnv_groups[3][] = array('staff.php', 'fa-user-shield', T_("STAFF"));
	}
	// the import link belongs to the torrent group
	$bnv_groups[0] = array_merge($bnv_groups[0], $bnv_groups[1]);
	unset($bnv_groups[1]);

	// current page (works with and without ".php" in the address)
	$bnv_now = strtolower(basename((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH)));
	$bnv_now = preg_replace('/\.php$/', '', $bnv_now);
	if ($bnv_now === '') $bnv_now = 'index';
	?>
<style>
.bnv{display:flex;flex-direction:column;gap:6px;width:0;min-width:100%;max-width:100%}
.bnv *{box-sizing:border-box}
.bnv-btn{display:flex;align-items:center;gap:10px;padding:7px 10px 7px 7px;border:1px solid var(--border);border-radius:10px;background:var(--surface-2);color:var(--text) !important;text-decoration:none !important;transition:transform .15s,border-color .15s,background-color .15s}
.bnv-btn:hover{transform:translateX(3px);border-color:var(--link);background:color-mix(in srgb,var(--link) 10%,var(--surface-2))}
.bnv-btn.is-active{border-color:var(--link);background:color-mix(in srgb,var(--link) 18%,var(--surface-2))}
.bnv-ico{flex:0 0 auto;width:30px;height:30px;border-radius:8px;display:grid;place-items:center;background:color-mix(in srgb,var(--link) 16%,transparent);color:var(--link)}
.bnv-ico i{font-size:14px}
.bnv-label{flex:1 1 auto;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-weight:600}
.bnv-go{flex:0 0 auto;color:var(--text-muted);font-size:11px}
.bnv-sep{height:0;border-top:1px dotted var(--border-strong,var(--border));margin:4px 2px}
@media (prefers-reduced-motion:reduce){.bnv-btn{transition:none}.bnv-btn:hover{transform:none}}
</style>
<div class="bnv">
<?php
	$first = true;
	foreach ($bnv_groups as $group) {
		if (!$group) continue;
		if (!$first) echo "<div class='bnv-sep'></div>\n";
		$first = false;
		foreach ($group as $l) {
			$active = (preg_replace('/\.php$/', '', $l[0]) === $bnv_now);
			echo "<a class='bnv-btn" . ($active ? " is-active" : "") . "' href='" . $l[0] . "'" . ($active ? " aria-current='page'" : "") . "><span class='bnv-ico'><i class='fa-solid " . $l[1] . "'></i></span><span class='bnv-label'>" . $l[2] . "</span><i class='fa-solid fa-chevron-right bnv-go'></i></a>\n";
		}
	}
	echo "</div>\n";

	end_block();
}
?>
