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
#  Changes (18.11.2026, Font Awesome round 2):
#   - result bars: images/poll/bar_left.gif, bar.gif, bar_right.gif -> CSS bars (ui.css)
#   - options shown as clickable rows, texts through T_()
#   - your own vote is marked (before, the poll row was read instead of your answer,
#     so the "*" mark never appeared, and after sorting it pointed to the wrong option)
#   - PHP 8.5: no "Undefined array key" warnings; choice is checked and cast to (int)
#   - "Vote" is only handled when this form was sent (act=takepoll)
#

begin_block(T_("POLL"));

//==| Save a vote
if ($_SERVER["REQUEST_METHOD"] == "POST" && $CURUSER && ($_POST["act"] ?? '') == "takepoll") {
	$choice = $_POST["choice"] ?? '';
	if ($choice !== '' && ctype_digit((string) $choice) && (int) $choice < 256) {
		$choice = (int) $choice;
		$res = SQL_Query_exec("SELECT id FROM polls ORDER BY added DESC LIMIT 1");
		$arr = mysqli_fetch_assoc($res) or show_error_msg(T_("ERROR"), tt_t("POLL_NONE", "No Poll"), 1);

		$pollid = (int) $arr["id"];
		$userid = (int) $CURUSER["id"];

		$res = SQL_Query_exec("SELECT id FROM pollanswers WHERE pollid=$pollid AND userid=$userid");
		if (mysqli_fetch_assoc($res)) {
			show_error_msg(T_("ERROR"), tt_t("POLL_ALREADY_VOTED", "You have already voted!"), 0);
		} else {
			SQL_Query_exec("INSERT INTO pollanswers VALUES(0, $pollid, $userid, $choice)");
			if (mysqli_affected_rows($GLOBALS["DBconnector"]) != 1)
				show_error_msg(T_("ERROR"), tt_t("POLL_VOTE_FAILED", "An error occured. Your vote has not been counted."), 0);
		}
	} else {
		show_error_msg(T_("ERROR"), tt_t("POLL_SELECT_OPTION", "Please select an option."), 0);
	}
}

//==| Show the current poll
if ($CURUSER) {
	$res = SQL_Query_exec("SELECT * FROM polls ORDER BY added DESC LIMIT 1");
	$poll = mysqli_fetch_assoc($res);

	if ($poll) {
		$pollid = (int) $poll["id"];
		$userid = (int) $CURUSER["id"];

		// options 0 - 19 (empty options are skipped)
		$options = array();
		for ($i = 0; $i < 20; $i++) {
			if (isset($poll["option$i"]) && $poll["option$i"] !== '')
				$options[$i] = $poll["option$i"];
		}

		// the user's own answer (if any)
		$res = SQL_Query_exec("SELECT selection FROM pollanswers WHERE pollid=$pollid AND userid=$userid LIMIT 1");
		$myAnswer = mysqli_fetch_assoc($res);

		echo "<div class='tt-poll-question'>" . format_comment($poll["question"]) . "</div>";

		if ($myAnswer) {
			//==| Results (255 = blank vote, not counted)
			$uservote = (int) $myAnswer["selection"];
			$votes = array_fill_keys(array_keys($options), 0);
			$res = SQL_Query_exec("SELECT selection FROM pollanswers WHERE pollid=$pollid AND selection < 20");
			$tvotes = mysqli_num_rows($res);
			while ($a = mysqli_fetch_row($res)) {
				if (isset($votes[$a[0]]))
					$votes[$a[0]]++;
			}

			$rows = array();
			foreach ($options as $i => $text)
				$rows[] = array("index" => $i, "votes" => $votes[$i], "text" => $text);
			if (($poll["sort"] ?? '') == "yes")
				usort($rows, function ($a, $b) { return $b["votes"] <=> $a["votes"]; });

			foreach ($rows as $r) {
				$p = $tvotes ? round($r["votes"] / $tvotes * 100) : 0;
				$mine = ($r["index"] === $uservote);
				echo "<div class='tt-poll-option" . ($mine ? " is-mine" : "") . "'>";
				echo "<div class='tt-poll-label'><span>" . format_comment($r["text"])
					. ($mine ? " <i class='fa-solid fa-circle-check tt-success' title='" . tt_t("POLL_YOUR_VOTE", "Your vote") . "'></i>" : "")
					. "</span><span class='tt-poll-pct'>$p%</span></div>";
				echo "<div class='tt-poll-bar'><span style='--tt-p:$p%'></span></div>";
				echo "</div>";
			}
			echo "<div class='tt-poll-total'><i class='fa-solid fa-square-poll-vertical'></i> " . T_("VOTES") . ": " . number_format($tvotes) . "</div>";

		} else {
			//==| Voting form
			echo "<form method='post' action='" . encodehtml($_SERVER["REQUEST_URI"]) . "'>";
			echo "<input type='hidden' name='act' value='takepoll' />";
			echo "<div class='tt-poll-choices'>";
			foreach ($options as $i => $text)
				echo "<label><input type='radio' name='choice' value='$i' required /><span>" . format_comment($text) . "</span></label>";
			echo "<label><input type='radio' name='choice' value='255' /><span class='tt-muted'>" . T_("BLANK_VOTE") . "</span></label>";
			echo "</div>";
			echo "<button type='submit' class='tt-btn tt-btn-primary tt-btn-block'><i class='fa-solid fa-check-to-slot'></i> " . T_("VOTE") . "</button>";
			echo "</form>";
		}
	} else {
		echo tt_empty_state(tt_t("POLL_NO_ACTIVE", "No Active Polls"), "fa-solid fa-square-poll-vertical");
	}
} else {
	echo tt_empty_state(T_("POLL_MUST_LOGIN"), "fa-solid fa-lock");
}

end_block();
?>
