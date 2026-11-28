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
#  blocks/latestuploads_block.php - latest torrents (26.11.2026)
#   - round poster on the left (poster from the IMDb / TMDB cache,
#     cache/imdb/<id>.cache); without a poster: round category-style icon
#   - name next to the poster in one line, shortened with "..." (full name in the tooltip)
#   - pills below in one row: seeders, leechers, size
#   - the block takes exactly the width of its column (width:0 +
#     min-width:100%), long names never widen the side column
#   - colours from the theme variables (dark / light)
#   - 27.11.2026: gold "x2" pill for double upload torrents (cached list,
#     the x2 state itself is read fresh)
#

if (!$site_config["MEMBERSONLY"] || $CURUSER) {
	begin_block(T_("LATEST_TORRENTS"));

	$expire = 900; // time in seconds

	if (($latestuploadsrecords = $TTCache->Get("latestuploadsblock3", $expire)) === false) {
		$latestuploadsquery = SQL_Query_exec("SELECT id, name, size, seeders, leechers FROM torrents WHERE banned = 'no' AND visible = 'yes' ORDER BY id DESC LIMIT 5");

		$latestuploadsrecords = array();
		while ($latestuploadsrecord = mysqli_fetch_assoc($latestuploadsquery))
			$latestuploadsrecords[] = $latestuploadsrecord;
		$TTCache->Set("latestuploadsblock3", $latestuploadsrecords, $expire);
	}

	if ($latestuploadsrecords) {
		?>
<style>
.lub{display:flex;flex-direction:column;width:0;min-width:100%;max-width:100%}
.lub *{box-sizing:border-box}
.lub-item{display:flex;align-items:center;gap:11px;padding:10px 2px;border-bottom:1px dotted var(--border-strong,var(--border));text-decoration:none !important;color:inherit}
.lub-item:first-child{padding-top:2px}
.lub-item:last-child{border-bottom:0;padding-bottom:2px}
.lub-poster{flex:0 0 auto;width:52px;height:52px;border-radius:50%;overflow:hidden;display:grid;place-items:center;border:2px solid var(--link);background:var(--surface-2);color:var(--link);transition:transform .15s ease}
.lub-poster img{width:100%;height:100%;object-fit:cover;object-position:top center;display:block}
.lub-poster i{font-size:20px}
.lub-item:hover .lub-poster{transform:scale(1.06)}
.lub-body{flex:1 1 auto;min-width:0;display:flex;flex-direction:column;gap:6px}
.lub-name{display:block;color:var(--link);font-weight:600;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.lub-item:hover .lub-name{text-decoration:underline}
.lub-pills{display:flex;flex-wrap:wrap;gap:4px}
.lub-pill{display:inline-flex;align-items:center;gap:4px;padding:1px 7px;border-radius:999px;border:1px solid var(--border);background:var(--surface-2);color:var(--text-muted);font-size:.92em;line-height:1.6;white-space:nowrap}
.lub-pill.is-seed{color:var(--success,#4caf50);border-color:color-mix(in srgb,var(--success,#4caf50) 45%,transparent)}
.lub-pill.is-x2{color:#1a1200;border-color:#e0a800;background:linear-gradient(135deg,#ffd95a,#e0a800);font-weight:800}
.lub-pill.is-leech{color:var(--danger,#e2445c);border-color:color-mix(in srgb,var(--danger,#e2445c) 45%,transparent)}
</style>
<div class="lub">
<?php
		foreach ($latestuploadsrecords as $row) {
			$id = (int)$row["id"];

			// poster from the IMDb / TMDB cache (only http(s) URLs are used)
			$poster = "";
			$imdb = function_exists('tt_get_imdb_cache') ? tt_get_imdb_cache($id) : false;
			if ($imdb && !empty($imdb->Poster) && $imdb->Poster !== 'N/A' && preg_match('~^https?://~i', (string)$imdb->Poster))
				$poster = (string)$imdb->Poster;

			$title = htmlspecialchars((string)$row["name"], ENT_QUOTES);
			echo "<a class='lub-item' href='torrents-details.php?id=$id' title='$title'>"
				. "<span class='lub-poster'>" . ($poster !== ""
					? "<img src='" . htmlspecialchars($poster, ENT_QUOTES) . "' alt='' loading='lazy' referrerpolicy='no-referrer' onerror=\"this.replaceWith(Object.assign(document.createElement('i'),{className:'fa-solid fa-film'}))\" />"
					: "<i class='fa-solid fa-film'></i>") . "</span>"
				. "<span class='lub-body'><span class='lub-name'>" . htmlspecialchars(str_replace(array('.', '_'), ' ', (string)$row["name"])) . "</span>"
				. "<span class='lub-pills'>"
				. "<span class='lub-pill is-seed' title='" . T_("SEEDERS") . "'><i class='fa-solid fa-arrow-up'></i>" . (int)$row["seeders"] . "</span>"
				. "<span class='lub-pill is-leech' title='" . T_("LEECHERS") . "'><i class='fa-solid fa-arrow-down'></i>" . (int)$row["leechers"] . "</span>"
				. "<span class='lub-pill' title='" . T_("SIZE") . "'><i class='fa-solid fa-hard-drive'></i>" . mksize($row["size"]) . "</span>"
				. ((function_exists('tt_doubleup_active') && tt_doubleup_active($id)) ? "<span class='lub-pill is-x2' title='" . htmlspecialchars(tt_t("X2_SHORT", "Double upload"), ENT_QUOTES) . "'><i class='fa-solid fa-angles-up'></i>" . htmlspecialchars(tt_doubleup_label()) . "</span>" : "")
				. "</span></span></a>\n";
		}
		echo "</div>\n";
	} else {
		print("<center>".T_("NOTHING_FOUND")."</center>\n");
	}
	end_block();
}
?>
