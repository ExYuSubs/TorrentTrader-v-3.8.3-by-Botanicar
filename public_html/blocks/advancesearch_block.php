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
#  Changes (27.11.2026, side block look - ui.css section 20):
#   - search field with a magnifier, rounded select fields with icons,
#     big search button, link to the full search page
#   - the chosen values (category, dead, external) stay selected
#   - PHP 8.5: no warning when "cat" is not in the address
#

if (!$site_config["MEMBERSONLY"] || $CURUSER) {
	begin_block(T_("SEARCH"));

	$sb_cat  = (int)($_GET["cat"] ?? 0);
	$sb_dead = (int)($_GET["incldead"] ?? 0);
	$sb_ext  = (int)($_GET["inclexternal"] ?? 0);

	$catdropdown = "";
	foreach (genrelist() as $cat)
		$catdropdown .= "<option value='" . (int)$cat["id"] . "'" . ((int)$cat["id"] === $sb_cat ? " selected='selected'" : "") . ">" . htmlspecialchars($cat["parent_cat"]) . ": " . htmlspecialchars($cat["name"]) . "</option>\n";

	$sel = static function ($value, $current) {
		return $value === $current ? " selected='selected'" : "";
	};
	?>
	<form method="get" action="torrents-search.php" class="sb">
		<span class="sb-field"><i class="fa-solid fa-magnifying-glass"></i><input type="text" name="search" value="<?php echo htmlspecialchars($_GET["search"] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="<?php echo htmlspecialchars(tt_t("SB_SEARCH_PH", "Search torrents..."), ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?php echo T_("SEARCH"); ?>" /></span>
		<span class="sb-field is-select"><i class="fa-solid fa-layer-group"></i><select name="cat" aria-label="<?php echo T_("ALL_TYPES"); ?>">
			<option value="0">(<?php echo T_("ALL_TYPES"); ?>)</option>
			<?php echo $catdropdown; ?>
		</select></span>
		<span class="sb-field is-select"><i class="fa-solid fa-heart-pulse"></i><select name="incldead">
			<option value="0"<?php echo $sel(0, $sb_dead); ?>><?php echo T_("ACTIVE"); ?></option>
			<option value="1"<?php echo $sel(1, $sb_dead); ?>><?php echo T_("INCLUDE_DEAD"); ?></option>
			<option value="2"<?php echo $sel(2, $sb_dead); ?>><?php echo T_("ONLY_DEAD"); ?></option>
		</select></span>
		<?php if (!empty($site_config["ALLOWEXTERNAL"])) { ?>
		<span class="sb-field is-select"><i class="fa-solid fa-globe"></i><select name="inclexternal">
			<option value="0"<?php echo $sel(0, $sb_ext); ?>><?php echo T_("LOCAL"); ?> / <?php echo T_("EXTERNAL"); ?></option>
			<option value="1"<?php echo $sel(1, $sb_ext); ?>><?php echo T_("LOCAL_ONLY"); ?></option>
			<option value="2"<?php echo $sel(2, $sb_ext); ?>><?php echo T_("EXTERNAL_ONLY"); ?></option>
		</select></span>
		<?php } ?>
		<button type="submit" class="sb-btn is-primary"><i class="fa-solid fa-magnifying-glass"></i> <?php echo T_("SEARCH"); ?></button>
		<a href="torrents-search.php" style="text-align:center;color:var(--text-muted)"><i class="fa-solid fa-sliders"></i> <?php echo tt_t("SB_ADV_SEARCH", "Advanced search"); ?></a>
	</form>
	<?php
	end_block();
}
?>
