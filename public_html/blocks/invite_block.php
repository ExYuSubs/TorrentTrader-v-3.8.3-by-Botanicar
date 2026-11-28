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
#   - pulsing envelope in a ring, the number of invites big in the middle,
#     "Send an invite" button (only when there are invites left)
#

if ((!empty($site_config["INVITEONLY"]) || !empty($site_config["ENABLEINVITES"])) && !empty($CURUSER) && isset($CURUSER["invites"])) {
	$invites = (int)$CURUSER["invites"];
	begin_block(T_("INVITES"));

	echo "<div class='sb'><div class='sb-center'>"
		. "<span class='sb-ring is-lg" . ($invites > 0 ? " is-pulse" : "") . "' style='--c:" . ($invites > 0 ? "var(--warning)" : "var(--text-muted)") . "'><i class='fa-solid " . ($invites > 0 ? "fa-envelope-open-text" : "fa-envelope") . "'></i></span>"
		. "<div class='sb-big' style='--c:" . ($invites > 0 ? "var(--warning)" : "var(--text-muted)") . "'>" . number_format($invites) . "</div>"
		. "<div style='color:var(--text-muted)'>" . (function_exists('P_') ? sprintf(P_("YOU_HAVE_INVITES", $invites), $invites) : T_("INVITES")) . "</div>"
		. "</div>";
	if ($invites > 0)
		echo "<a class='sb-btn is-primary' href='invite.php'><i class='fa-solid fa-paper-plane'></i> " . T_("SEND_AN_INVITE") . "</a>";
	echo "</div>";

	end_block();
}
?>
