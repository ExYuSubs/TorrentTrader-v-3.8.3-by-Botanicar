<?php
#================================#
#       TorrentTrader 3.00       #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#
#
#  Changes (18.11.2026, Font Awesome round 2):
#   - toolbar: text buttons (B, I, U, QUOTE, URL...) -> Font Awesome icon buttons
#   - the 28 smilies are no longer a column of images next to the text box;
#     they open from one button above the text box (still images until the
#     emoji round), "More smilies" and "More tags" are in the same pop-up
#   - one small function wraps the selected text in tags (was 10 copies of the same code)
#   - YouTube button inserted the Bosnian text "Ubaci YouTube link" -> [youtube][/youtube]
#   - <big'> (broken tag) removed, no inline font styles
#   - look comes from themes/default/ui.css (.tt-bb), +/- logic from js/ui.js
#
#  Emoji round (18.11.2026):
#   - the smiley button opens the emoji picker with tabs (backend/smilies.php);
#     a click inserts the code (e.g. :) ) at the cursor, the post shows the emoji
#   - the 28 picture smilies (images/smilies/*.png) are no longer used
#
#  Usage stays the same:  textbbcode($form, $name, $content)
#     $form    = form name
#     $name    = textarea name
#     $content = textarea content (only for edit pages etc.)
#

function textbbcode($form, $name, $content = "") {
	global $site_config;

	require_once(__DIR__ . "/smilies.php");

	// [tag, icon, title]
	$buttons = array(
		array('b', 'fa-bold', 'Bold'),
		array('i', 'fa-italic', 'Italic'),
		array('u', 'fa-underline', 'Underline'),
		array('s', 'fa-strikethrough', 'Strike'),
		'|',
		array('*', 'fa-list-ul', 'List'),
		array('quote', 'fa-quote-left', 'Quote'),
		array('code', 'fa-code', 'Code'),
		'|',
		array('url', 'fa-link', 'URL'),
		array('img', 'fa-image', 'Image'),
		array('youtube', 'fa-brands fa-youtube', 'YouTube'),
	);

	$jsForm = htmlspecialchars(addslashes($form), ENT_QUOTES);
	$jsName = htmlspecialchars(addslashes($name), ENT_QUOTES);
?>
<script type="text/javascript">
/* Wraps the selected text in [tag]...[/tag]; [*] is only inserted. */
function BBTag(tag, s, text, form) {
	var el = document.forms[form] ? document.forms[form].elements[text] : null;
	if (!el) return;
	var name = tag.replace(/[\[\]]/g, '');
	var open = '[' + name + ']', close = (name === '*') ? '' : '[/' + name + ']';
	var start = el.selectionStart, end = el.selectionEnd, body = el.value;
	if (typeof start === 'number' && start !== end) {
		el.value = body.substring(0, start) + open + body.substring(start, end) + close + body.substring(end);
		el.selectionStart = start; el.selectionEnd = end + open.length + close.length;
	} else {
		var pos = (typeof start === 'number') ? start : body.length;
		el.value = body.substring(0, pos) + open + close + body.substring(pos);
		el.selectionStart = el.selectionEnd = pos + open.length;
	}
	el.focus();
}
</script>
<div class="tt-bb">
	<div class="tt-bb-bar">
		<?php foreach ($buttons as $b): ?>
			<?php if ($b === '|'): ?>
				<span class="tt-bb-sep"></span>
			<?php else:
				$icon = strpos($b[1], 'fa-brands') === 0 ? $b[1] : 'fa-solid ' . $b[1]; ?>
				<button type="button" class="tt-icon-btn" title="<?php echo $b[2]; ?>" aria-label="<?php echo $b[2]; ?>"
					onclick="BBTag('[<?php echo $b[0]; ?>]','','<?php echo $jsName; ?>','<?php echo $jsForm; ?>')"><i class="<?php echo $icon; ?>"></i></button>
			<?php endif; ?>
		<?php endforeach; ?>
		<span class="tt-spacer"></span>
		<button type="button" class="tt-icon-btn" data-tt-smilies title="<?php echo htmlspecialchars(smilies_t('SMILEY_PICK', 'Choose an emoji')); ?>" aria-expanded="false" onclick="ttBbSmilies(this)"><i class="fa-regular fa-face-smile"></i></button>
		<button type="button" class="tt-icon-btn" title="<?php echo T_("MORE_TAGS"); ?>" onclick="PopMoreTags();"><i class="fa-solid fa-circle-question"></i></button>
	</div>

	<div class="emp-host tt-bb-smilies" hidden><?php echo smilies_picker_html('tt-bb-emo'); ?></div>

	<textarea name="<?php echo htmlspecialchars($name); ?>" rows="10" cols="100"><?php echo $content; ?></textarea>
</div>
<?php
}
?>
