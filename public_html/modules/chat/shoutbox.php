<?php
#================================#
#       TorrentTrader 3.8.3      #
#  http://torrenttrader.uk       #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#   Refurbished for PHP 8.3 /    #
#   MariaDB 10.11 + Public-only  #
#================================#
#
#  Changes (18.11.2026):
#   - images (reply, edit, delete, refresh, history) -> Font Awesome icons
#   - Font Awesome is loaded in this page (it runs in an iframe with its own <head>)
#   - editor CSS path scripts/ -> js/ (scripts/ was merged into js/; the old path gave 404)
#   - motmadd() is called only if it exists (otherwise Fatal error when MOTM is enabled)
#   - messages through T_(), comments in English, no font definitions in the CSS
#
#  Emoji round (18.11.2026):
#   - smilies are emoji: the editor gets the groups from backend/smilies.php
#     (data-smilies) and the picker style / script (smilies_css())
#
#  Fonts (18.11.2026):
#   - the shoutbox runs in an iframe and loaded only the colour variables of the
#     theme, so the browser used its default font and size. It now loads the
#     theme's theme.css too, so font, size and links are the same as on the site
#   - two <script> blocks were printed BEFORE <!doctype html>, so the browser drew
#     the page in "quirks mode", where tables ignore the page font size (the
#     shoutbox lines were bigger than the rest). They are now inside <head>
#

require_once("backend/functions.php");
require_once("backend/smilies.php");
dbconn();

if (!empty($site_config['SHOUTBOX'])) {


    // ---- EDIT MESSAGE helper ----
    function linkit($al_url, $al_msg) // create autolink
    {
        echo "\n<meta http-equiv=\"refresh\" content=\"3; url=$al_url\">\n";
        echo "<center>\n";
        echo "<b>$al_msg</b>\n";
        echo "\n<b>Redirection ...</b>\n";
        echo "\n[ <a href='$al_url'>link</a> ]\n";
        echo "</td>\n</tr>\n</table>\n</td>\n</tr>\n</table>\n</body>\n</html>\n";
        echo "</center>\n";
        exit;
    }

    // ---- DELETE MESSAGE ----
    if (isset($_GET['del'])) {
        if (is_numeric($_GET['del'])) {
            $delId = (int) $_GET['del'];
            $query = "SELECT * FROM shoutbox WHERE msgid=" . $delId;
            $result = SQL_Query_exec($query);
        } else {
            echo "invalid msg id STOP TRYING TO INJECT SQL";
            exit;
        }

        $row = $result ? mysqli_fetch_row($result) : null;

        if ($row && !empty($CURUSER) && (($CURUSER["edit_users"] ?? "no") == "yes" || $CURUSER['username'] == $row[1])) {
            $query = "DELETE FROM shoutbox WHERE msgid=" . $delId;
            SQL_Query_exec($query);
        }
    }

    // ---- INSERT MESSAGE ----
    $shoutbox_error = null;
    if (!empty($_POST['message']) && !empty($CURUSER)) {
        $messageEsc = sqlesc(trim($_POST['message']));
        $query = "SELECT COUNT(*) FROM shoutbox WHERE message=" . $messageEsc . " AND user=" . sqlesc($CURUSER['username']) . " AND UNIX_TIMESTAMP('" . get_date_time() . "')-UNIX_TIMESTAMP(date) < 30";
        $result = SQL_Query_exec($query);

        if (!$result) {
            error_log('Shoutbox duplicate-check query failed: ' . $query);
            $shoutbox_error = tt_t('SHOUT_SEND_ERROR', 'The message could not be sent, please try again.');
        } else {
            $row = mysqli_fetch_row($result);

            if ($row[0] == '0') {
                $query = "INSERT INTO shoutbox (msgid, user, message, date, userid, room) VALUES (NULL, " . sqlesc($CURUSER['username']) . ", " . $messageEsc . ", '" . get_date_time() . "', '" . (int) $CURUSER['id'] . "', 0)";
                $insertResult = SQL_Query_exec($query);

                if (!$insertResult) {
                    error_log('Shoutbox insert query failed: ' . $query);
                    $shoutbox_error = tt_t('SHOUT_SEND_ERROR', 'The message could not be sent, please try again.');
                } elseif (!empty($site_config['MOTM']) && function_exists('motmadd')) {
                    // member of the month
                    $motm_value = 20;
                    motmadd($CURUSER["id"], $motm_value, $CURUSER['class'], $site_config['maxmotm']);
                }
            }
        }
    }

    // ---- THEME / LANGUAGE ----
    $THEME = $site_config['default_theme'] ?? '';
    if (!empty($CURUSER)) {
        $ss_result = SQL_Query_exec("select uri from stylesheets where id=" . (int) $CURUSER["stylesheet"]);
        $ss_a = $ss_result ? mysqli_fetch_assoc($ss_result) : null;
        if ($ss_a) {
            $THEME = $ss_a["uri"];
        }
    } else { // not logged in, use the default theme/language
        $ss_result = SQL_Query_exec("select uri from stylesheets where id=" . sqlesc($site_config['default_theme']));
        $ss_a = $ss_result ? mysqli_fetch_assoc($ss_result) : null;
        if ($ss_a) {
            $THEME = $ss_a["uri"];
        }
    }

    // ---- SHOUTBOX WIDGET (index / small box) ----
    if (!isset($_GET['history'])) {
        ?>
        <!doctype html>
	<html lang="en">
	<head>
	<meta charset="UTF-8" />
        <title><?php echo $site_config['SITENAME'] . T_("SHOUTBOX"); ?></title>

        <?php
        /* If you do change the refresh interval, you should also change index.php printf(T_("SHOUTBOX_REFRESH"), 5) the 5 is in minutes */
        ?>
        <script type="text/javascript">
        /* auto-refresh every 5 minutes, but not while the user is typing a message */
        setInterval(function () { if (!window.__shoutBusy) location.href = 'shoutbox.php?t=' + Date.now(); }, 300000);
        </script>
        <link rel="stylesheet" type="text/css" href="<?php echo $site_config['SITEURL']; ?>/themes/<?php echo $THEME; ?>/theme-themable.css?v=3" />
        <!-- theme.css: same font, size and links as the rest of the site -->
        <link rel="stylesheet" type="text/css" href="<?php echo $site_config['SITEURL']; ?>/themes/<?php echo $THEME; ?>/theme.css?v=3" />
        <link rel="stylesheet" type="text/css" href="<?php echo $site_config['SITEURL']; ?>/js/shout_editor.css" />
        <?php echo smilies_css(); ?>
        <?php
        //==| Font Awesome: local copy from the theme folder if it exists, otherwise the CDN
        $sbFa = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css';
        foreach (array('/css/all.min.css', '/*/css/all.min.css', '/*/*/css/all.min.css') as $sbPat) {
            $sbHits = @glob('themes/' . $THEME . $sbPat);
            if (!empty($sbHits)) { $sbFa = $site_config['SITEURL'] . '/' . str_replace('%2F', '/', rawurlencode($sbHits[0])); break; }
        }
        ?>
        <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($sbFa, ENT_QUOTES); ?>" />

<style type="text/css">

html,
body.shoutbox_body {
	background-color: var(--bg-soft) !important;
	color: var(--text);
}

/* Shoutbox tabela */

.a {  text-decoration: none; }

.shoutbox_table {
	border-collapse: separate;
	border-spacing: 0 5px;
	width: 100%;
}

/* Every row has its own background and border */
.shoutbox_table tr.shoutbox_alt > td {
	background: var(--shout-row-alt-bg) !important;
	border: 1px solid var(--shout-row-border) !important;
}

.shoutbox_table tr.shoutbox_noalt > td {
	background: var(--shout-row-noalt-bg) !important;
	border: 1px solid var(--shout-row-border) !important;
}

.shoutbox_date {
	display: inline-block;
	background: var(--shout-date-bg);
	padding: 2px 5px;
	margin-right: 3px;
	border: 1px solid var(--shout-date-border);
	border-radius: 3px;
}

.shoutbox_user {
	display: inline-block;
	background: var(--shout-user-bg);
	padding: 2px 5px;
	margin-right: 3px;
	border: 1px solid var(--shout-user-border);
	border-radius: 3px;
}

.shoutbox_actions {
	display: inline-block;
	background: var(--shout-actions-bg);
	padding: 2px 5px;
	margin-right: 3px;
	border: 1px solid var(--shout-actions-border);
	border-radius: 3px;
}

.shoutbox_message {
	display: inline-block;
	background: var(--shout-message-bg);
	padding: 2px 6px;
	margin-left: 2px;
	border: 1px solid var(--shout-message-border);
	border-radius: 3px;
}

.btnChat {
    height: 40px !important;       /* taller input */
    line-height: 40px !important;  /* centre text / placeholder vertically */
    padding: 0 10px !important;    /* some space on the sides */
    box-sizing: border-box;        /* padding does not add to the width/height */
}

/* action icons (edit / delete / reply) */
.shoutbox_actions a { text-decoration: none; margin: 0 2px; opacity: .8; }
.shoutbox_actions a:hover { opacity: 1; }
.shoutbox_actions .fa-trash-can { color: #ef4444; }
#shout-extra a { text-decoration: none; margin-right: 8px; }

html,
body.shoutbox_body {
	height: 100%;
	margin: 0;
}

body.shoutbox_body {
	display: flex;
	flex-direction: column;
	overflow: hidden;            /* only the message list scrolls, not the whole page */
}

/* message list: takes all free space and has its own scrollbar */
.shoutbox_contain {
	flex: 1 1 auto;
	min-height: 0;               /* important: without this a flex child cannot shrink */
	overflow-y: auto;
	overflow-x: hidden;
	scrollbar-width: thin;
}

/* the input stays fixed at the bottom */
.shoutbox_footer {
	flex: 0 0 auto;
	padding-top: 4px;
}

</style>


<script type="text/javascript">
(function () {

	function syncShoutboxTheme() {
		try {
			var parentTheme = window.parent.document.documentElement.getAttribute('data-theme');

			if (parentTheme === 'light' || parentTheme === 'dark') {
				document.documentElement.setAttribute('data-theme', parentTheme);
			}
		} catch (e) {
			/* iframe fallback - nothing to do */
		}
	}

	/* Initial theme */ 
	syncShoutboxTheme();

	/* Follow the main page when the toggle changes */
	try {
		var parentHtml = window.parent.document.documentElement;

		var observer = new MutationObserver(function () {
			syncShoutboxTheme();
		});

		observer.observe(parentHtml, {
			attributes: true,
			attributeFilter: ['data-theme']
		});
	} catch (e) {
		/* iframe fallback - nothing to do */
	}

})();
</script>

<script type="text/javascript" src="<?php echo $site_config['SITEURL']; ?>/backend/java_klappe.js"></script>
<script type="text/javascript">
  function blink() {
    var blinks = document.getElementsByTagName('blink');
    for (var i = blinks.length - 1; i >= 0; i--) {
      var s = blinks[i];
      s.style.visibility = (s.style.visibility === 'visible') ? 'hidden' : 'visible';
    }
    window.setTimeout(blink, 1000);
  }
  if (document.addEventListener) document.addEventListener("DOMContentLoaded", blink, false);
  else if (window.addEventListener) window.addEventListener("load", blink, false);
  else if (window.attachEvent) window.attachEvent("onload", blink);
  else window.onload = blink;
</script>


<script type="text/javascript" src="js/ncode_imageresizer.js"></script>
<script type="text/javascript">
<!--
NcodeImageResizer.MODE = 'newwindow';
NcodeImageResizer.MAXWIDTH = 350;
NcodeImageResizer.MAXHEIGHT = 0;

NcodeImageResizer.Msg1 = 'Click for full image.';
NcodeImageResizer.Msg2 = 'This image has been resized. Click this bar to view the full image.';
NcodeImageResizer.Msg3 = 'This image has been resized. Click this bar to view the full image.';
NcodeImageResizer.Msg4 = 'Click for small image.';
//-->
</script>
        </head>
        <body class="shoutbox_body">
        <?php
        echo '<div class="shoutbox_contain"><table class="shoutbox_table" border="0" style="width: 100%; table-layout: fixed;">';
        // rooms removed - public only, no room selector needed
    } else {
        // ---- SHOUTBOX HISTORY PAGE ----
        if (!empty($site_config["MEMBERSONLY"])) {
            loggedinonly();
        }

        stdhead();
        begin_frame(T_("SHOUTBOX_HISTORY"));

        echo '<div class="shoutbox_history">';

        $query = 'SELECT COUNT(*) FROM shoutbox';
        $result = SQL_Query_exec($query);
        $row = $result ? mysqli_fetch_row($result) : [0];
        $pages = (int) round($row[0] / 100) + 1;
        $i = 1;
        echo '<div align="center">';

        while ($pages > 0) {
            echo "<a href='" . $site_config['SITEURL'] . "/shoutbox.php?history=1&amp;page=" . $i . "'>[" . $i . "]</a>&nbsp;";
            $i++;
            $pages--;
        }

        echo '</div><br /><table border="0" style="width: 99%; table-layout:fixed">';
    }

    // ---- LIST MESSAGES ----
    if (isset($_GET['history'])) {
        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        if ($page > 1) {
            $lowerlimit = $page * 100 - 100;
            $upperlimit = 100;
        } else {
            $lowerlimit = 0;
            $upperlimit = 100;
        }
        $query = 'SELECT s.* FROM shoutbox s INNER JOIN users u ON u.id = s.userid ORDER BY s.msgid DESC LIMIT ' . $lowerlimit . ',' . $upperlimit;
    } else {
        $query = 'SELECT s.* FROM shoutbox s INNER JOIN users u ON u.id = s.userid ORDER BY s.msgid DESC LIMIT 50';
    }

    $result = SQL_Query_exec($query);
    $alt = false;
    $canEdit = !empty($CURUSER) && (($CURUSER["edit_users"] ?? "no") == "yes");

    if (!$result) {
        error_log('Shoutbox list query failed: ' . $query);
    }

while ($result && ($row = mysqli_fetch_assoc($result))) {

    if ($alt) {
        echo '<tr class="shoutbox_noalt">';
        $alt = false;
    } else {
        echo '<tr class="shoutbox_alt">';
        $alt = true;
    }

    /* ---------------------------------------------------------
       DATE
       --------------------------------------------------------- */
    $date = "<span class='shoutbox_date'>"
        . date(' d M. H:i', utc_to_tz_time($row['date']))
        . "</span>";

    /* ---------------------------------------------------------
       USER
       --------------------------------------------------------- */
    if ($row['user'] == "System") {

        $name = "<span class='shoutbox_user'>System</span>";

    } else {

        $name = "<a class='shoutbox_user' href='"
            . $site_config['SITEURL']
            . "/account-details.php?id="
            . (int) $row['userid']
            . "' target='_parent'><b>"
            . class_user($row['user'])
            . "</b></a>";
    }

    /* ---------------------------------------------------------
       EDIT / DELETE / REPLY
       --------------------------------------------------------- */
    $replyUser = addslashes($row['user']);

    // \u2022 = bullet (•) as a JS escape, so that "&bull;" is not written into the message literally
    $reply = "<a href=\"javascript:Reply_code('\\u2022 "
        . $replyUser
        . ",','shoutboxform','message')\">"
        . "<i class='fa-solid fa-reply' title='" . T_("REPLY") . "'></i></a>";

    $edit = $canEdit
        ? "<a href='"
        . $site_config['SITEURL']
        . "/shoutedit.php?action=edit&amp;msgid="
        . (int) $row['msgid']
        . "'>"
        . "<i class='fa-solid fa-pen' title='" . T_("EDIT") . "'></i></a>"
        : "";

    $delete = $canEdit
        ? "<a href='"
        . $site_config['SITEURL']
        . "/shoutbox.php?del="
        . (int) $row['msgid']
        . "'>"
        . "<i class='fa-solid fa-trash-can' title='" . T_("DELETE") . "'></i></a>"
        : "";

    $actions = "<span class='shoutbox_actions'>"
        . $edit
        . $delete
        . $reply
        . "</span>";

    /* ---------------------------------------------------------
       MESSAGE
       --------------------------------------------------------- */
    // old messages in the database contain a literal "&bull;&nbsp;" - show them as a real bullet and space
    $msgHtml = nl2br(format_comment($row['message']));
    $msgHtml = str_replace(['&amp;bull;', '&amp;nbsp;'], ['&bull;', '&nbsp;'], $msgHtml);

    $message = "<span class='shoutbox_message'>"
        . $msgHtml
        . "</span>";

    /* ---------------------------------------------------------
       OUTPUT
       --------------------------------------------------------- */
    echo '<td>'
        . $date
        . ' '
        . $name
        . ' '
        . $actions
        . ' '
        . $message
        . '</td></tr>';
}
    ?>

    </table>
    </div>

    <?php
    // if the user is logged in, show the shoutbox form, otherwise don't.
    if (!isset($_GET['history'])) {
        echo "<div class='shoutbox_footer'>";

        if (isset($_COOKIE["pass"])) {
            if ($shoutbox_error) {
                echo "<div class='shoutbox_error'>" . htmlspecialchars($shoutbox_error) . "</div>";
            }
            // true = extra buttons (strike, left/right, list); enable only if format_comment() supports [s] [left] [right] [list]
            $shoutExtended = false;
            echo "<form name='shoutboxform' id='shoutboxform' action='shoutbox.php' method='post'>";
            echo "<div id='shout-composer' data-max='350' data-extended='" . ($shoutExtended ? '1' : '0') . "'"
                . " data-placeholder='" . htmlspecialchars('Post a Shout...', ENT_QUOTES) . "'"
                . " data-send='" . htmlspecialchars(T_("SHOUT"), ENT_QUOTES) . "'"
                . " data-pick-title='" . htmlspecialchars(smilies_t('SMILEY_PICK', 'Choose an emoji'), ENT_QUOTES) . "'"
                . " data-smilies='" . htmlspecialchars(smilies_picker_json(), ENT_QUOTES) . "'></div>";
            echo "<noscript><input type='text' name='message' maxlength='250' size='60' /> <input type='submit' value='" . htmlspecialchars(T_("SHOUT"), ENT_QUOTES) . "'></noscript>";
            echo "</form>";
            echo "<div id='shout-extra' style='display:none'>";
            echo "<a href='shoutbox.php?t=" . time() . "' title='" . T_("REFRESH") . "'><i class='fa-solid fa-rotate'></i></a>";
            echo "<a href='" . $site_config['SITEURL'] . "/shoutbox.php?history=1' target='_blank' title='" . T_("HISTORY") . "'><i class='fa-solid fa-clock-rotate-left'></i></a>";
            echo "</div>";
            echo "<script type='text/javascript' src='" . $site_config['SITEURL'] . "/js/shout_editor.js?v=2'></script>";
        } else {
            echo "<br /><div class='shoutbox_error'>" . T_("SHOUTBOX_MUST_LOGIN") . "</div>";
        }

        echo "</div>"; // end of .shoutbox_footer
    }

    if (!isset($_GET['history'])) {
        echo "</body></html>";
    } else {
        end_frame();
        stdfoot();
    }
} else { // SHOUTBOX disabled
    echo T_("SHOUTBOX_DISABLED");
}
?>