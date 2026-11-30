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
#  tags.php - list of BBCode tags with a test box (opens in a popup window
#  from the BBCode editor: "More tags").
#
#  Changes (18.11.2026, Font Awesome round 2):
#   - own <style> with fixed dark colours and font definitions removed; the page
#     now loads the site theme (theme-themable.css, theme.css, ui.css) and follows
#     the light / dark switch (same localStorage key "tt-theme" as the site)
#   - example picture images/banner.jpg (did not exist) -> the site logo
#   - all texts through tt_t() with English as the base
#   - Font Awesome icons in the headings and on the button
#

require_once("backend/functions.php");
dbconn(false);

/** Prints one tag: name, description, syntax, example, result and remarks. */
function insert_tag($name, $description, $syntax, $example, $remarks)
{
	$result = format_comment($example);
	echo "<div class='tt-card'>";
	echo "<div class='tt-card-head'><i class='fa-solid fa-code'></i>$name</div>";
	echo "<dl class='tt-kv'>";
	echo "<div><dt>" . T_("DESCRIPTION") . "</dt><dd>$description</dd></div>";
	echo "<div><dt>" . T_("SYNTAX") . "</dt><dd><span class='tt-code'>$syntax</span></dd></div>";
	echo "<div><dt>" . T_("EXAMPLE") . "</dt><dd><span class='tt-code'>" . htmlspecialchars($example) . "</span></dd></div>";
	echo "<div><dt>" . T_("RESULT") . "</dt><dd>$result</dd></div>";
	if ($remarks != "")
		echo "<div><dt>" . T_("REMARKS") . "</dt><dd>$remarks</dd></div>";
	echo "</dl></div>";
}

$test = (string) ($_POST['test'] ?? '');
$url  = $site_config["SITEURL"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?php echo tt_t("BBCODE_TAGS", "BBCode Tags"); ?></title>
<script>
(function () {
	try {
		var saved = localStorage.getItem('tt-theme');
		if (saved === 'dark' || saved === 'light') document.documentElement.setAttribute('data-theme', saved);
	} catch (e) {}
})();
</script>
<link rel="stylesheet" type="text/css" href="<?php echo $url; ?>/themes/default/theme-themable.css?v=3" />
<link rel="stylesheet" type="text/css" href="<?php echo $url; ?>/themes/default/theme.css?v=3" />
<link rel="stylesheet" type="text/css" href="<?php echo $url; ?>/themes/default/ui.css?v=1" />
<script src="https://kit.fontawesome.com/0868fc9509.js" crossorigin="anonymous"></script>
<script type="text/javascript" src="<?php echo $url; ?>/backend/java_klappe.js"></script>
<script type="text/javascript" src="<?php echo $url; ?>/js/ui.js?v=1"></script>
</head>
<body class="tt-popup">
<div class="tt-popup-wrap">

<div class="tt-notice"><i class="fa-solid fa-circle-info"></i><div class="tt-notice-body"><?php echo T_("TAGS_MSG"); ?></div></div>

<form method="post" action="tags.php" class="tt-card">
	<div class="tt-card-head"><i class="fa-solid fa-flask"></i><?php echo tt_t("BBCODE_TEST", "Test this code"); ?></div>
	<div class="tt-card-body">
		<textarea name="test" rows="4" style="width:100%"><?php echo htmlspecialchars($test); ?></textarea>
	</div>
	<div class="tt-card-foot">
		<button type="submit" class="tt-btn tt-btn-primary"><i class="fa-solid fa-play"></i> <?php echo tt_t("BBCODE_TEST_BUTTON", "Test this code!"); ?></button>
	</div>
</form>
<?php

if ($test != "") {
	echo "<div class='tt-card'><div class='tt-card-head'><i class='fa-solid fa-eye'></i>" . tt_t("BBCODE_TEST_PREVIEW", "Test preview") . "</div>";
	echo "<div class='tt-card-body'>" . format_comment($test) . "</div></div>";
}

$text = tt_t("BBCODE_WORD_TEXT", "Text");

insert_tag(tt_t("BBCODE_BOLD", "Bold"), tt_t("BBCODE_BOLD_DESC", "Makes the enclosed text bold."),
	"[b]<i>$text</i>[/b]", "[b]" . tt_t("BBCODE_BOLD_EX", "This is bold text.") . "[/b]", "");

insert_tag(tt_t("BBCODE_ITALIC", "Italic"), tt_t("BBCODE_ITALIC_DESC", "Makes the enclosed text italic."),
	"[i]<i>$text</i>[/i]", "[i]" . tt_t("BBCODE_ITALIC_EX", "This is italic text.") . "[/i]", "");

insert_tag(tt_t("BBCODE_UNDERLINE", "Underline"), tt_t("BBCODE_UNDERLINE_DESC", "Makes the enclosed text underlined."),
	"[u]<i>$text</i>[/u]", "[u]" . tt_t("BBCODE_UNDERLINE_EX", "This is underlined text.") . "[/u]", "");

insert_tag(tt_t("BBCODE_COLOR1", "Color (alt. 1)"), tt_t("BBCODE_COLOR_DESC", "Changes the color of the enclosed text."),
	"[color=<i>Color</i>]<i>$text</i>[/color]", "[color=blue]" . tt_t("BBCODE_COLOR_EX", "This is blue text.") . "[/color]",
	tt_t("BBCODE_COLOR1_REM", "What colors are valid depends on the browser. If you use the basic colors (red, green, blue, yellow, pink etc) you should be safe."));

insert_tag(tt_t("BBCODE_COLOR2", "Color (alt. 2)"), tt_t("BBCODE_COLOR_DESC", "Changes the color of the enclosed text."),
	"[color=#<i>RGB</i>]<i>$text</i>[/color]", "[color=#0000ff]" . tt_t("BBCODE_COLOR_EX", "This is blue text.") . "[/color]",
	tt_t("BBCODE_COLOR2_REM", "<i>RGB</i> must be a six digit hexadecimal number."));

insert_tag(tt_t("BBCODE_SIZE", "Size"), tt_t("BBCODE_SIZE_DESC", "Sets the size of the enclosed text."),
	"[size=<i>n</i>]<i>$text</i>[/size]", "[size=4]" . tt_t("BBCODE_SIZE_EX", "This is size 4.") . "[/size]",
	tt_t("BBCODE_SIZE_REM", "<i>n</i> must be an integer in the range 1 (smallest) to 7 (biggest). The default size is 2."));

insert_tag(tt_t("BBCODE_FONT", "Font"), tt_t("BBCODE_FONT_DESC", "Sets the type-face (font) for the enclosed text."),
	"[font=<i>Font</i>]<i>$text</i>[/font]", "[font=Impact]Hello world![/font]",
	tt_t("BBCODE_FONT_REM", "You specify alternative fonts by separating them with a comma."));

insert_tag(tt_t("BBCODE_URL1", "Hyperlink (alt. 1)"), tt_t("BBCODE_URL_DESC", "Inserts a hyperlink."),
	"[url]<i>URL</i>[/url]", "[url]" . $url . "[/url]",
	tt_t("BBCODE_URL1_REM", "This tag is superfluous; all URLs are automatically hyperlinked."));

insert_tag(tt_t("BBCODE_URL2", "Hyperlink (alt. 2)"), tt_t("BBCODE_URL_DESC", "Inserts a hyperlink."),
	"[url=<i>URL</i>]<i>Link text</i>[/url]", "[url=" . $url . "]" . $site_config["SITENAME"] . "[/url]",
	tt_t("BBCODE_URL2_REM", "You do not have to use this tag unless you want to set the link text; all URLs are automatically hyperlinked."));

insert_tag(tt_t("BBCODE_IMG1", "Image (alt. 1)"), tt_t("BBCODE_IMG_DESC", "Inserts a picture."),
	"[img=<i>URL</i>]", "[img=" . $url . "/images/tt-logo.png]",
	tt_t("BBCODE_IMG_REM", "The URL must end with <b>.gif</b>, <b>.jpg</b> or <b>.png</b>."));

insert_tag(tt_t("BBCODE_IMG2", "Image (alt. 2)"), tt_t("BBCODE_IMG_DESC", "Inserts a picture."),
	"[img]<i>URL</i>[/img]", "[img]" . $url . "/images/tt-logo.png[/img]",
	tt_t("BBCODE_IMG_REM", "The URL must end with <b>.gif</b>, <b>.jpg</b> or <b>.png</b>."));

insert_tag(tt_t("BBCODE_QUOTE1", "Quote (alt. 1)"), tt_t("BBCODE_QUOTE_DESC", "Inserts a quote."),
	"[quote]<i>Quoted text</i>[/quote]", "[quote]The quick brown fox jumps over the lazy dog.[/quote]", "");

insert_tag(tt_t("BBCODE_QUOTE2", "Quote (alt. 2)"), tt_t("BBCODE_QUOTE_DESC", "Inserts a quote."),
	"[quote=<i>" . T_("AUTHOR") . "</i>]<i>Quoted text</i>[/quote]", "[quote=John Doe]The quick brown fox jumps over the lazy dog.[/quote]", "");

insert_tag(tt_t("BBCODE_LIST", "List"), tt_t("BBCODE_LIST_DESC", "Inserts a list item."),
	"[*]<i>$text</i>", "[*] This is item 1\n[*] This is item 2", "");

insert_tag(tt_t("BBCODE_SPOILER1", "Spoiler (alt. 1)"), tt_t("BBCODE_SPOILER_DESC", "Inserts a spoiler."),
	"[spoiler]<i>$text</i>[/spoiler]", "[spoiler]The quick brown fox jumps over the lazy dog.[/spoiler]", "");

insert_tag(tt_t("BBCODE_SPOILER2", "Spoiler (alt. 2)"), tt_t("BBCODE_SPOILER_DESC", "Inserts a spoiler."),
	"[spoiler=<i>Heading</i>]<i>$text</i>[/spoiler]", "[spoiler=Heading]The quick brown fox jumps over the lazy dog.[/spoiler]", "");

?>

</div><!-- /.tt-popup-wrap -->
</body>
</html>
