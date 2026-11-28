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
#  blocks/maincats_block.php - main categories (26.11.2026)
#   - every main category: round icon in its colour + name in one line
#   - a main category with sub categories opens a tree menu (dotted lines)
#     with "All <category>" and the sub categories; one sub category named
#     "All" -> simple link
#   - icon / colour: fa_icon / fa_color of the category in the database
#     (Admin CP - Categories); if not set, an icon chosen by the name
#   - the tree of the category that is open on torrents.php stays open
#   - takes exactly the width of its column, colours from the theme
#

if (!$site_config["MEMBERSONLY"] || $CURUSER) {
	begin_block(T_("BROWSE_TORRENTS"));

	// default icons by the name of the main category (used when the database has none)
	$bmc_defaults = array(
		'movie' => array('fa-film', '#ff8000'),  'film' => array('fa-film', '#ff8000'),
		'tv' => array('fa-tv', '#f5c518'),        'serij' => array('fa-tv', '#f5c518'),
		'game' => array('fa-gamepad', '#9b59b6'), 'igr' => array('fa-gamepad', '#9b59b6'),
		'music' => array('fa-music', '#e91e63'),  'muzik' => array('fa-music', '#e91e63'),
		'app' => array('fa-laptop-code', '#3fa7d6'), 'program' => array('fa-laptop-code', '#3fa7d6'),
		'anime' => array('fa-dragon', '#e2445c'), 'cartoon' => array('fa-dragon', '#e2445c'), 'crtan' => array('fa-dragon', '#e2445c'),
		'docu' => array('fa-earth-europe', '#4caf50'), 'dokument' => array('fa-earth-europe', '#4caf50'),
		'book' => array('fa-book', '#8d6e63'),    'knjig' => array('fa-book', '#8d6e63'),
		'sport' => array('fa-futbol', '#26a69a'), 'xxx' => array('fa-ban', '#c0392b'),
		'other' => array('fa-box-open', '#95a5a6'), 'ostal' => array('fa-box-open', '#95a5a6'),
	);

	$bmc_groups = array();
	$res = SQL_Query_exec("SELECT * FROM categories ORDER BY parent_cat, name");
	while ($row = mysqli_fetch_assoc($res))
		$bmc_groups[(string)$row['parent_cat']][] = $row;

	// which tree is open: the category / main category shown on torrents.php
	$bmc_open = (string)($_GET['parent_cat'] ?? '');
	if ($bmc_open === '' && !empty($_GET['cat']))
		foreach ($bmc_groups as $p => $subs)
			foreach ($subs as $s)
				if ((int)$s['id'] === (int)$_GET['cat']) $bmc_open = $p;
	?>
<style>
.bmc{display:flex;flex-direction:column;gap:6px;width:0;min-width:100%;max-width:100%}
.bmc *{box-sizing:border-box}
.bmc-row,.bmc details>summary{display:flex;align-items:center;gap:10px;padding:6px 8px;border-radius:999px;color:var(--text) !important;text-decoration:none !important;cursor:pointer;list-style:none;transition:background-color .15s}
.bmc details>summary::-webkit-details-marker{display:none}
.bmc-row:hover,.bmc details>summary:hover,.bmc details[open]>summary{background:var(--surface-2)}
.bmc-ico{flex:0 0 auto;width:34px;height:34px;border-radius:50%;display:grid;place-items:center;border:2px solid var(--c,var(--link));background:color-mix(in srgb,var(--c,var(--link)) 15%,transparent);color:var(--c,var(--link))}
.bmc-ico i{font-size:14px}
.bmc-name{flex:1 1 auto;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-weight:600}
.bmc-arrow{flex:0 0 auto;color:var(--text-muted);font-size:11px;transition:transform .2s}
.bmc details[open]>summary .bmc-arrow{transform:rotate(90deg)}
.bmc-sub{list-style:none;margin:4px 0 6px 24px;padding:0 0 0 14px}
.bmc-sub li{position:relative}
/* tree lines: vertical line per item, the last item ends in the middle (no line below it) */
.bmc-sub li::before{content:"";position:absolute;left:-14px;top:0;bottom:0;border-left:1px dotted var(--border-strong,var(--border))}
.bmc-sub li:last-child::before{bottom:50%}
.bmc-sub li::after{content:"";position:absolute;left:-14px;top:50%;width:10px;border-top:1px dotted var(--border-strong,var(--border))}
.bmc-sub a{display:block;padding:4px 8px;border-radius:6px;color:var(--text-muted) !important;text-decoration:none !important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.bmc-sub a:hover,.bmc-sub a.is-active{color:var(--link) !important;background:var(--surface-2)}
.bmc-sub a.is-all{color:var(--link) !important}
</style>
<div class="bmc">
<?php
	echo "<a class='bmc-row' href='torrents.php'><span class='bmc-ico'><i class='fa-solid fa-layer-group'></i></span><span class='bmc-name'>" . T_("SHOW_ALL") . "</span></a>\n";

	foreach ($bmc_groups as $parent => $subs) {
		// icon + colour: from the database (any row of this main category), else by name
		$icon = ''; $color = '';
		foreach ($subs as $s) {
			$fi = trim((string)($s['fa_icon'] ?? ''));
			$fc = trim((string)($s['fa_color'] ?? ''));
			if ($icon === '' && preg_match('/^fa-[a-z0-9-]+$/', $fi) && $fi !== 'fa-folder') $icon = $fi;
			if ($color === '' && preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $fc)) $color = $fc;
		}
		if ($icon === '' || $color === '') {
			$def = array('fa-folder', function_exists('generate_color_from_string') ? generate_color_from_string($parent) : '#7f8c8d');
			foreach ($bmc_defaults as $key => $d)
				if (stripos($parent, $key) !== false) { $def = $d; break; }
			if ($icon === '')  $icon = $def[0];
			if ($color === '') $color = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string)$def[1]) ? $def[1] : '#7f8c8d';
		}
		$ico  = "<span class='bmc-ico' style='--c:$color'><i class='fa-solid $icon'></i></span>";
		$name = htmlspecialchars($parent);
		$purl = "torrents.php?parent_cat=" . urlencode($parent);

		if (count($subs) == 1 && strtolower(trim((string)$subs[0]['name'])) === 'all') {
			echo "<a class='bmc-row' href='$purl'>$ico<span class='bmc-name'>$name</span></a>\n";
			continue;
		}
		echo "<details" . ($parent === $bmc_open ? " open" : "") . "><summary>$ico<span class='bmc-name'>$name</span><i class='fa-solid fa-chevron-right bmc-arrow'></i></summary><ul class='bmc-sub'>"
			. "<li><a class='is-all' href='$purl'>" . htmlspecialchars(sprintf(tt_t("BMC_ALL_IN", "All %s"), $parent)) . "</a></li>";
		foreach ($subs as $s)
			echo "<li><a href='torrents.php?cat=" . (int)$s['id'] . "'" . ((int)($_GET['cat'] ?? 0) === (int)$s['id'] ? " class='is-active'" : "") . ">" . htmlspecialchars((string)$s['name']) . "</a></li>";
		echo "</ul></details>\n";
	}
	echo "</div>\n";

	end_block();
}
?>
