<?php
#================================#
#       TorrentTrader 3.8.3      #
#  http://torrenttrader.uk       #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#
#
#  Changes (18.11.2026):
#   - editor CSS/JS path scripts/ -> js/ (scripts/ was merged into js/; the old path gave 404)
#   - messages through T_() (language file), comments in English
#   - <font> in the site log replaced with <span>; no font definitions in the CSS
#
#  Emoji round (18.11.2026): the editor gets the emoji groups (data-smilies)
#  and the picker style / script (smilies_css()) from backend/smilies.php
#  Fonts (18.11.2026): loads the theme's theme.css too, so font and size are the
#  same as on the rest of the site (before only the colour variables were loaded)
#

require_once("backend/functions.php");
require_once("backend/smilies.php");
dbconn();

$action = $_GET['action'] ?? '';
$msgid  = $_GET['msgid'] ?? 0;

if (empty($CURUSER) || !in_array($action, ['edit', 'delete'], true) || !is_valid_id($msgid)) {
    die;
}
$msgid = (int) $msgid;

$res = SQL_Query_exec("SELECT * FROM shoutbox WHERE msgid=" . $msgid);
if (!$res || mysqli_num_rows($res) != 1) {
    show_error_msg(T_("ERROR"), sprintf(tt_t("SHOUT_NOT_FOUND", "No message with ID %d."), $msgid), 1);
}
$arr = mysqli_fetch_assoc($res);

// only the author of the message or an admin
if ($CURUSER["id"] != $arr["userid"] && get_user_class() < 6) {
    show_error_msg(T_("ERROR"), T_("ACCESS_DENIED"), 1);
}

$save = (int) ($_GET['save'] ?? 0);

if ($action === 'edit' && $save) {
    $message = trim($_POST['message'] ?? '');
    if ($message === '') {
        show_error_msg(T_("ERROR"), tt_t("SHOUT_EMPTY", "The message cannot be empty."), 1);
    }
    SQL_Query_exec("UPDATE shoutbox SET message=" . sqlesc($message) . " WHERE msgid=" . $msgid);
    header("Location: shoutbox.php");
    exit;
}

if ($action === 'delete' && $save) {
    SQL_Query_exec("DELETE FROM shoutbox WHERE msgid=" . $msgid);
    write_log("<b>Shout <span style='color:orange'>" . htmlspecialchars($arr['message']) . "</span> deleted by: " . htmlspecialchars($CURUSER['username']) . "</b>");
    header("Location: shoutbox.php");
    exit;
}

// ---- THEME (same as in shoutbox.php) ----
$THEME = $site_config['default_theme'] ?? '';
$ss_result = SQL_Query_exec("SELECT uri FROM stylesheets WHERE id=" . (int) $CURUSER["stylesheet"]);
$ss_a = $ss_result ? mysqli_fetch_assoc($ss_result) : null;
if ($ss_a) {
    $THEME = $ss_a["uri"];
}
$seH = static function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title><?php echo $seH($site_config['SITENAME'] . " - " . T_("SHOUTBOX")); ?></title>
<link rel="stylesheet" type="text/css" href="<?php echo $site_config['SITEURL']; ?>/themes/<?php echo $seH($THEME); ?>/theme-themable.css?v=3" />
<link rel="stylesheet" type="text/css" href="<?php echo $site_config['SITEURL']; ?>/themes/<?php echo $seH($THEME); ?>/theme.css?v=3" />
<link rel="stylesheet" type="text/css" href="<?php echo $site_config['SITEURL']; ?>/js/shout_editor.css" />
<?php echo smilies_css(); ?>
<style type="text/css">
html, body.shoutbox_body { background-color: var(--bg-soft) !important; color: var(--text); margin: 0; }
body.shoutbox_body { padding: 6px; }
.shoutedit_title { margin: 2px 0 8px; color: var(--se-accent); }
.shoutedit_preview { padding: 8px 10px; margin-bottom: 8px; background: var(--se-bg); color: var(--se-fg); border: 1px solid var(--se-border); border-radius: 3px; }
</style>
</head>
<body class="shoutbox_body">
<?php if ($action === 'edit') { ?>

<div class="shoutedit_title"><b><?php echo $seH(tt_t("SHOUT_EDIT", "Edit message")); ?></b></div>
<form name="shoutboxform" id="shoutboxform" method="post" action="shoutedit.php?action=edit&amp;save=1&amp;msgid=<?php echo $msgid; ?>">
    <div id="shout-composer" data-open="1" data-max="250" data-extended="0"
         data-send="<?php echo $seH(tt_t("SAVE_CHANGES", "Save changes")); ?>" data-cancel="<?php echo $seH(tt_t("CANCEL", "Cancel")); ?>" data-cancel-href="shoutbox.php"
         data-pick-title="<?php echo $seH(smilies_t('SMILEY_PICK', 'Choose an emoji')); ?>" data-smilies="<?php echo $seH(smilies_picker_json()); ?>"
         data-initial="<?php echo $seH($arr['message']); ?>"></div>
</form>
<script type="text/javascript" src="<?php echo $site_config['SITEURL']; ?>/js/shout_editor.js?v=2"></script>

<?php } else { ?>

<div class="shoutedit_title"><b><?php echo $seH(tt_t("SHOUT_DELETE_SURE", "Are you sure you want to delete this shoutbox message?")); ?></b></div>
<div class="shoutedit_preview"><?php echo nl2br(format_comment($arr['message'])); ?></div>
<form method="post" action="shoutedit.php?action=delete&amp;save=1&amp;msgid=<?php echo $msgid; ?>">
    <button type="submit" class="se-send"><?php echo $seH(tt_t("SHOUT_DELETE", "Delete message")); ?></button>
    <a class="se-clear" href="shoutbox.php"><?php echo $seH(tt_t("CANCEL", "Cancel")); ?></a>
</form>
<script type="text/javascript" src="<?php echo $site_config['SITEURL']; ?>/js/shout_editor.js?v=2"></script>

<?php } ?>
</body>
</html>
