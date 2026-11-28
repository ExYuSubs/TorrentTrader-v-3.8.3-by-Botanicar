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
#   - err_msg() does not exist and constant CLOSE is undefined -> both were Fatal errors on PHP 8
#   - "form" and "text" parameters go into JavaScript, so only letters, digits, _ and - are allowed (XSS)
#   - smiley code is escaped correctly for JavaScript and HTML
#   - theme / language IDs are cast to (int); $THEME has a default
#   - smilies are shown in a grid (the images stay until smilies become emoji)
#
#  Emoji round (18.11.2026):
#   - smilies are emoji, in tabs by group (same picker as in the editors);
#     a click inserts the code (e.g. :) ) into the text box of the opener window
#

require_once("backend/smilies.php");
require_once("backend/functions.php");
require_once("backend/config.php");
dbconn();

//===| Theme of the current user (or the default theme)
$THEME = $THEME ?? "default";
$themeId = !empty($CURUSER) ? (int) $CURUSER["stylesheet"] : (int) $site_config['default_theme'];
$ss_a = @mysqli_fetch_array(@SQL_Query_exec("SELECT uri FROM stylesheets WHERE id=" . $themeId));
if ($ss_a)
	$THEME = $ss_a["uri"];

$close = tt_t("CLOSE", "Close");

//===| Parameters: only the form name and the field name (letters, digits, _ and -)
$parentform = (string) ($_GET["form"] ?? "");
$parentarea = (string) ($_GET["text"] ?? "");
$valid = preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $parentform) && preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $parentarea);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8" />
<title><?php echo htmlspecialchars(tt_t("MORE_SMILIES", "Smilies")); ?></title>
<link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($site_config['SITEURL'] . '/themes/' . $THEME . '/theme.css', ENT_QUOTES); ?>" />
<link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($site_config['SITEURL'] . '/themes/' . $THEME . '/theme-themable.css', ENT_QUOTES); ?>" />
<script>
(function () {
	try {
		var t = (window.opener && window.opener.document.documentElement.getAttribute('data-theme')) || localStorage.getItem('tt-theme');
		if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-theme', t);
	} catch (e) {}
})();
</script>
<?php echo smilies_css(); ?>
<style>
body.shoutbox_body { margin: 0; padding: 12px; }
.ms-wrap .emp { width: auto; max-width: none; box-shadow: none; }
.ms-wrap .emp-grid { grid-template-columns: repeat(auto-fill, minmax(40px, 1fr)); height: auto; max-height: none; }
.ms-close { text-align: center; margin: 12px 0 4px; }
</style>
<?php if ($valid) { ?>
<script>
/* Inserts the smiley code at the cursor position in the textarea of the window that opened this popup */
function SmileIT(smile) {
	if (!window.opener || window.opener.closed) return;
	var form = window.opener.document.forms[<?php echo json_encode($parentform); ?>];
	var textarea = form ? form.elements[<?php echo json_encode($parentarea); ?>] : null;
	if (!textarea) return;
	if (typeof textarea.selectionStart != "undefined") {
		var begin = textarea.value.substr(0, textarea.selectionStart);
		var end = textarea.value.substr(textarea.selectionEnd);
		var scrollPos = textarea.scrollTop;
		textarea.value = begin + smile + end;
		textarea.focus();
		textarea.setSelectionRange(begin.length + smile.length, begin.length + smile.length);
		textarea.scrollTop = scrollPos;
	} else {
		textarea.value += smile;
		textarea.focus();
	}
}
</script>
<?php } ?>
</head>
<body class="shoutbox_body">
<?php
if (!$valid) {
	echo "<div style='margin:20px;text-align:center'><i class='fa-solid fa-triangle-exclamation'></i> <b>" . T_("ERROR") . "</b><br />Missing parameter!</div>";
} else {
	// picker with tabs; every button has data-code, the click handler below inserts it
	echo "<div class='ms-wrap'>" . smilies_picker_html('ms-emo') . "</div>";
	echo "<script>document.addEventListener('click', function (e) {"
		. " var b = e.target.closest && e.target.closest('.ms-emo'); if (!b) return;"
		. " e.preventDefault(); SmileIT(' ' + b.getAttribute('data-code') + ' '); });</script>";
}
?>
<div class="ms-close"><a href="javascript:window.close()"><?php echo htmlspecialchars($close); ?></a></div>
</body>
</html>
