<?php
#================================#
#       TorrentTrader 3.00       #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#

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
