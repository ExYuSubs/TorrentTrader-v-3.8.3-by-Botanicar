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
#   - the 10 GIF arrows (images/blocks/*enable.gif / *disable.gif) -> Font Awesome
#     icon buttons (be_arrow); a button that cannot be used is shown faded and
#     tells why when clicked (same messages as before)
#   - success / error messages: <center><font size=3> -> coloured notice boxes
#   - table headings: <font size=2> removed, <font color> -> <span>
#
#  Security / multi-language round (25.11.2026):
#   - access: managing blocks needs class BLOCKS_MANAGE_MIN_CLASS (default 8),
#     uploading a block (= a PHP file!) needs BLOCKS_UPLOAD_MIN_CLASS
#     (default 11) - before, EVERY staff member with control_panel could
#     upload PHP code to the server
#   - "delete permanently": only real *_block.php files from blocks/ that are
#     not in the database (before: path traversal, any file could be deleted,
#     e.g. ../backend/config.php)
#   - preview: only existing blocks/<name>_block.php (no path tricks), name escaped
#   - SQL injection in the "enabled" update fixed (value went into SQL as typed)
#   - CSRF: every change (POST form or arrow link) needs the csrf_token
#   - PHP 8: undefined variables ($indb, $infolder, $success, $uplsort) fixed
#   - block cache is cleared after every change
#   - all phrases through T_() / tt_t() (English fallback, keys in languages/)
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

if (!$CURUSER || $CURUSER["control_panel"] != "yes" || get_user_class() < (int)tt_cfg('BLOCKS_MANAGE_MIN_CLASS', 8)) {
	show_error_msg(T_("ERROR"), T_("_ACCESS_DEN_"), 1);
}

$can_upload_blocks = (get_user_class() >= (int)tt_cfg('BLOCKS_UPLOAD_MIN_CLASS', 11));

// Every POST must carry the token; arrow links (GET) are checked below
if ($_SERVER['REQUEST_METHOD'] === 'POST')
	tt_csrf_require();

/** Folder with the block files (config blocks_dir, else ./blocks). */
function be_dir() {
	$d = rtrim((string)tt_cfg('blocks_dir', 'blocks'), '/\\');
	return $d !== '' ? $d : 'blocks';
}

/** True for a valid block file name: letters, digits, _ and - , ending in _block.php */
function be_valid_file($file) {
	return is_string($file) && preg_match('/^[A-Za-z0-9_-]+_block\.php$/', $file) === 1;
}

/** True for a valid block name (file name without _block.php). */
function be_valid_name($name) {
	return is_string($name) && preg_match('/^[A-Za-z0-9_-]+$/', $name) === 1;
}

/** Positions that exist. */
function be_position($p) {
	return in_array($p, array('left', 'middle', 'right'), true) ? $p : '';
}

/** Renumbers the enabled blocks of one position 1, 2, 3 ... */
function be_resort($position) {
	$position = be_position($position);
	if ($position === '')
		return;
	$res = SQL_Query_exec("SELECT id FROM blocks WHERE position='$position' AND enabled=1 ORDER BY sort ASC, id ASC");
	$i = 1;
	while ($row = mysqli_fetch_assoc($res)) {
		SQL_Query_exec("UPDATE blocks SET sort = $i WHERE id=" . (int)$row["id"]);
		$i++;
	}
}

/** Clears the cached block lists (left/middle/right). */
function be_clear_cache() {
	global $TTCache;
	if (isset($TTCache) && is_object($TTCache)) {
		$TTCache->Delete("blocks_left");
		$TTCache->Delete("blocks_middle");
		$TTCache->Delete("blocks_right");
	}
}

/** Next free sort number for a position. */
function be_next_sort($position) {
	$position = be_position($position);
	if ($position === '')
		return 0;
	$row = mysqli_fetch_row(SQL_Query_exec("SELECT COUNT(*) FROM blocks WHERE position='$position' AND enabled=1"));
	return ((int)($row[0] ?? 0)) + 1;
}

/** Coloured notice box (success / danger). */
function be_notice($text, $ok = true) {
	return "<div class='tt-notice " . ($ok ? "is-success" : "is-danger") . "'><i class='fa-solid " . ($ok ? "fa-circle-check" : "fa-circle-exclamation") . "'></i> <b>" . $text . "</b></div>";
}

/**
 * One move button (left / centre / right / up / down).
 *   $can     : the block can be moved this way -> link
 *   $atMsg   : message when the block is already there
 *   $enabled : block enabled (a disabled block must be enabled first)
 */
function be_arrow($can, $href, $icon, $atMsg, $enabled) {
	if ($can)
		return "<a class='tt-icon-btn' href=\"" . $href . tt_csrf_qs() . "\"><i class='fa-solid $icon'></i></a>";
	$msg = $enabled ? $atMsg : T_("_MUST_ENB_FIRST");
	return "<span class='tt-icon-btn is-off' title=\"" . htmlspecialchars($msg) . "\" onclick=\"alert(" . htmlspecialchars(json_encode($msg), ENT_QUOTES) . ");\"><i class='fa-solid $icon'></i></span>";
}

$blocks_dir = be_dir();

// ==================================================================== preview
if (isset($_GET["preview"]) && $_GET["preview"]) {
	$site_config["LEFTNAV"] = $site_config["RIGHTNAV"] = $site_config["MIDDLENAV"] = false;

	$name = (string)($_GET["name"] ?? '');
	if (!be_valid_name($name) || !is_file($blocks_dir . "/" . $name . "_block.php"))
		show_error_msg(T_("ERROR"), tt_t("BLE_BLOCK_NOT_FOUND", "This block does not exist."), 1);

	stdhead(T_("_BLC_MAN_"));
	echo "<a name=\"" . tt_h($name) . "\"></a>";
	begin_frame(T_("_BLC_PREVIEW_"));

		echo "<br /><center><b>".T_("_BLC_USE_SITE_SET_")."</b></center><hr />";
		echo "<table border=\"0\" width=\"180\" align=\"center\"><tr><td>";
		include($blocks_dir . "/" . $name . "_block.php");
		echo "</td></tr></table><hr />";
		echo "<center><a href=\"javascript: self.close();\">".T_("_CLS_WIN_")."</a></center>";

	end_frame();
	stdfoot();
	die();
}

stdhead(T_("_BLC_MAN_"));
begin_frame(T_("_BLC_MAN_"));

// list of block names that are already in the database
$indb = array();
$exist = SQL_Query_exec("SELECT name FROM blocks");
while ($fileexist = mysqli_fetch_assoc($exist))
	$indb[] = $fileexist["name"] . "_block.php";

$success = "";
$delmessage = "";

// ==================================================================== add new (file is in the folder, not in DB)
if (isset($_POST["addnew"]) && is_array($_POST["addnew"]) && count($_POST["addnew"])) {
	foreach ($_POST["addnew"] as $i) {
		$i = (int)$i;
		$file = (string)($_POST["addblock_" . $i] ?? '');
		if (!be_valid_file($file) || !is_file($blocks_dir . "/" . $file) || in_array($file, $indb, true)) {
			$success .= be_notice(T_("_FAIL_ADD_") . " (" . tt_h($file) . ")", false);
			continue;
		}
		$name        = str_replace("_block.php", "", $file);
		$wantedname  = trim((string)($_POST["wantedname_" . $i] ?? ''));
		if ($wantedname === '')
			$wantedname = $name;
		$description = mb_substr((string)($_POST["wanteddescription_" . $i] ?? ''), 0, 255);

		try {
			SQL_Query_exec("INSERT INTO blocks (named, name, description, position, enabled, sort) VALUES (" . tt_sqlq($wantedname) . ", " . tt_sqlq($name) . ", " . tt_sqlq($description) . ", 'left', 0, 0)");
			$ok = (mysqli_affected_rows($GLOBALS["DBconnector"]) > 0);
		} catch (\Throwable $e) {
			$ok = false;
		}
		if ($ok) {
			$indb[] = $file;
			$success .= be_notice(T_("_SUCCESS_ADD_"));
		} else {
			$success .= be_notice(tt_t("BLE_ALREADY_IN_DB", "Sorry, this block is in database already!") . " (" . tt_h($file) . ")", false);
		}
	}
	be_clear_cache();
} // end addnew

// ==================================================================== permanent delete (file only)
if (isset($_POST["deletepermanent"]) && is_array($_POST["deletepermanent"]) && count($_POST["deletepermanent"])) {
	foreach ($_POST["deletepermanent"] as $file) {
		$file = (string)$file;
		// only *_block.php files directly inside blocks/ that are NOT used in the database
		if (!be_valid_file($file) || in_array($file, $indb, true)) {
			$delmessage .= be_notice(T_("_FAIL_DEL_") . " (" . tt_h($file) . ")", false);
			continue;
		}
		$filePath = $blocks_dir . "/" . $file;
		if (is_file($filePath))
			@unlink($filePath);

		if (is_file($filePath))
			$delmessage .= be_notice(T_("_FAIL_DEL_") . " (" . tt_h($file) . ")", false);
		else {
			$delmessage .= be_notice(T_("_SUCCESS_DEL_") . " (" . tt_h($file) . ")");
			write_log($CURUSER["username"] . " has deleted block file " . $file);
		}
	}
} // end deletepermanent

echo $success . $delmessage;

// ==================================================================== upload block
$uplfailmessage = "";
$uplsuccessmessage = "";
if (isset($_POST["upload"]) && $_POST["upload"] == "true") {
	if (!$can_upload_blocks) {
		$uplfailmessage .= be_notice(tt_t("BLE_UPLOAD_NO_RIGHTS", "You do not have the rights to upload block files."), false);
	} else {
		$blockfile = $_FILES['blockupl'] ?? null;
		$fname = is_array($blockfile) ? basename((string)($blockfile["name"] ?? '')) : '';

		if (!$blockfile || $fname === "") {
			$uplfailmessage .= "<br />".T_("_SEND_NOTHING_");
		} else {
			if ((int)$blockfile["size"] === 0)
				$uplfailmessage .= "<br />".T_("_SEND_EMPTY_");
			if (!preg_match('/\.php$/i', $fname))
				$uplfailmessage .= "<br />".T_("_SEND_INVALID_");
			if (!be_valid_file($fname))
				$uplfailmessage .= "<br />".T_("_SEND_NO_BLOCK_");
			if (!is_uploaded_file((string)$blockfile['tmp_name']))
				$uplfailmessage .= "<br />".T_("_FAIL_UPL_");
		}

		if (!$uplfailmessage) {
			$blockfilename = $blocks_dir . "/" . $fname;
			$uploadonly = !empty($_POST["uploadonly"]);

			if (file_exists($blockfilename)) {
				$uplfailmessage .= be_notice("\"" . tt_h($fname) . "\" " . T_("_BLC_EXIST_"), false);
			} elseif (!@move_uploaded_file($blockfile["tmp_name"], $blockfilename)) {
				$uplfailmessage .= be_notice(T_("_CANNOT_MOVE_") . " \"" . tt_h($fname) . "\" " . T_("_TO_DEST_DIR_"), false) . T_("_CONFIG_DEST_DIR_") . ": <b>\"" . tt_h($blocks_dir) . "\"</b><br />" . T_("_PLS_CHECK_") . " <b>config.php</b> " . T_("_SURE_FULL_PATH_") . ".";
			} else {
				write_log($CURUSER["username"] . " has uploaded block file " . $fname);
				if ($uploadonly) {
					$uplsuccessmessage .= be_notice("\"" . tt_h($fname) . "\" " . T_("_SUCCESS_UPL_"));
				} else {
					$name        = str_replace("_block.php", "", $fname);
					$named       = trim((string)($_POST["wantedname"] ?? ''));
					if ($named === '')
						$named = $name;
					$description = mb_substr((string)($_POST["description"] ?? ''), 0, 255);
					$position    = be_position((string)($_POST["position"] ?? 'left'));
					if ($position === '')
						$position = 'left';
					$enabled = !empty($_POST["enabledyes"]) ? 1 : 0;
					$sort    = $enabled ? be_next_sort($position) : 0;   // was the undefined $uplsort

					SQL_Query_exec("INSERT INTO blocks (named, name, description, position, sort, enabled) VALUES (" . tt_sqlq($named) . ", " . tt_sqlq($name) . ", " . tt_sqlq($description) . ", " . tt_sqlq($position) . ", $sort, $enabled)");

					if (mysqli_affected_rows($GLOBALS["DBconnector"]) != 0) {
						$indb[] = $fname;
						$uplsuccessmessage .= be_notice(T_("_SUCCESS_UPL_ADD_"));
					} else {
						$uplfailmessage .= be_notice(T_("_FAIL_UPL_ADD_"), false);
					}
					be_clear_cache();
				}
			}
		}
	}
} // end upload block

// ==================================================================== edit (update / move / delete from DB)
if (isset($_REQUEST["edit"]) && $_REQUEST["edit"] == "true") {
	// arrow links are GET requests that change data -> token needed too
	if ($_SERVER['REQUEST_METHOD'] !== 'POST')
		tt_csrf_require();

	be_clear_cache();

	// == delete from database (the file stays in blocks/)
	if (isset($_POST["delete"]) && is_array($_POST["delete"]) && count($_POST["delete"]) > 0) {
		foreach ($_POST["delete"] as $delthis)
			SQL_Query_exec("DELETE FROM blocks WHERE id=" . (int)$delthis);
	}

	$getpos = be_position((string)($_GET["position"] ?? ''));

	// == move to left / middle / right
	foreach (array('left', 'middle', 'right') as $target) {
		if (isset($_GET[$target]) && is_valid_id($_GET[$target])) {
			$bid = (int)$_GET[$target];
			$next = be_next_sort($target);
			SQL_Query_exec("UPDATE blocks SET position = '$target', sort = $next WHERE enabled=1 AND id = $bid");
		}
	}

	// == move up
	if (isset($_GET["up"]) && is_valid_id($_GET["up"]) && $getpos !== '') {
		$bid  = (int)$_GET["up"];
		$sort = (int)($_GET["sort"] ?? 0);
		if ($sort > 1) {
			SQL_Query_exec("UPDATE blocks SET sort = $sort WHERE sort = " . ($sort - 1) . " AND id != $bid AND position = '$getpos' AND enabled=1");
			SQL_Query_exec("UPDATE blocks SET sort = " . ($sort - 1) . " WHERE id = $bid");
		}
	}

	// == move down
	if (isset($_GET["down"]) && is_valid_id($_GET["down"]) && $getpos !== '') {
		$bid  = (int)$_GET["down"];
		$sort = (int)($_GET["sort"] ?? 0);
		SQL_Query_exec("UPDATE blocks SET sort = " . ($sort + 1) . " WHERE id = $bid");
		SQL_Query_exec("UPDATE blocks SET sort = $sort WHERE sort = " . ($sort + 1) . " AND id != $bid AND position = '$getpos' AND enabled=1");
	}

	// == update names / descriptions / enabled (only for the big form = POST)
	if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_GET["up"]) && !isset($_GET["down"]) && !isset($_GET["right"]) && !isset($_GET["left"]) && !isset($_GET["middle"])) {
		$res = SQL_Query_exec("SELECT * FROM blocks ORDER BY id");
		while ($upd = mysqli_fetch_assoc($res)) {
			$id = (int)$upd["id"];
			// the value goes into SQL only as 0 or 1 (was raw input = SQL injection)
			$en_post = $_POST["enable_" . $id] ?? null;
			$enabled = ($en_post === null) ? (int)$upd["enabled"] : (((string)$en_post === "1") ? 1 : 0);

			$update = array();
			$update[] = "enabled = " . $enabled;
			$update[] = "named = " . tt_sqlq(trim((string)($_POST["named_" . $id] ?? $upd["named"])));
			$update[] = "description = " . tt_sqlq(mb_substr((string)($_POST["description_" . $id] ?? $upd["description"]), 0, 255));

			if ((int)$upd["enabled"] == 0 && $enabled == 1)
				$update[] = "sort = " . be_next_sort($upd["position"]);
			elseif ((int)$upd["enabled"] == 1 && $enabled == 0)
				$update[] = "sort = 0";

			SQL_Query_exec("UPDATE blocks SET " . implode(", ", $update) . " WHERE id=$id");
		}
	}
	be_resort('left');
	be_resort('middle');
	be_resort('right');
	be_clear_cache();
} // == end edit

$nextleft   = be_next_sort('left');
$nextmiddle = be_next_sort('middle');
$nextright  = be_next_sort('right');

echo "<center><a href=\"index.php\">".T_("HOME")."</a>&nbsp;&#8226;&nbsp;<a href=\"admincp.php\">".T_("ADMIN_CP")."</a>&nbsp;&#8226;&nbsp;<a href=\"admincp.php?action=blocks&amp;do=view\">".T_("_BLC_MAN_")."</a></center>";

// ---- <table> for blocks in database -----------------------------------------
print("<hr />");
$res = SQL_Query_exec("SELECT * FROM blocks ORDER BY enabled DESC, position, sort");

print("<table align=\"center\"><tr><td>".
	"<form name=\"blocks\" method=\"post\" action=\"blocks-edit.php\">".
	"<input type=\"hidden\" name=\"edit\" value=\"true\" />".
	"<table align=\"center\" class=\"table_table\" cellspacing=\"0\" width=\"650\">".
		"<tr>".
			"<td class=\"table_head\" align=\"center\"><b>".T_("_BLC_MAN_")."</b></td>".
		"</tr>".
	"</table><br />".
	"<table cellspacing=\"0\" class=\"table_table\" align=\"center\" width=\"650\">".
		"<tr>".
			"<th rowspan=\"2\" class=\"table_head\">".T_("_NAMED_")."<br />(".T_("_FL_NM_IF_NO_SET_").")</th>".
			"<th rowspan=\"2\" class=\"table_head\">".T_("_FILE_NAME_")."</th>".
			"<th rowspan=\"2\" class=\"table_head\">".T_("DESCRIPTION")."<br />(".T_("_MAX_")." 255 ".T_("_CHARS_").")</th>".
			"<th rowspan=\"2\" colspan=\"3\" class=\"table_head\">".T_("_POSITION_")."</th>".
			"<th rowspan=\"2\" colspan=\"2\" class=\"table_head\">".T_("_SORT_ORDER_")."</th>".
			"<th colspan=\"2\" class=\"table_head\">".T_("ENABLED")."</th>".
			"<th rowspan=\"2\" class=\"table_head\">".T_("_DEL_")."</th>".
		"</tr>".
		"<tr>".
			"<th class=\"table_head\">".T_("YES")."</th>".
			"<th class=\"table_head\">".T_("NO")."</th>".
		"</tr>");

$setclass = false;
while ($blocks2 = mysqli_fetch_assoc($res)) {
	$bid = (int)$blocks2["id"];
	if (!$setclass) { $class = "table_col2"; $setclass = true; }
	else            { $class = "table_col1"; $setclass = false; }
	switch ($blocks2["position"]) {
		case "left":   $pos = T_("_LEFT_");   break;
		case "middle": $pos = T_("_MIDDLE_"); break;
		case "right":  $pos = T_("_RIGHT_");  break;
		default:       $pos = tt_h($blocks2["position"]);
	}
	$bpos  = be_position($blocks2["position"]);
	$bsort = (int)$blocks2["sort"];
	$ben   = (int)$blocks2["enabled"];
	$islast = ($bpos == "left" && $bsort == $nextleft - 1) || ($bpos == "middle" && $bsort == $nextmiddle - 1) || ($bpos == "right" && $bsort == $nextright - 1);

	print("<tr>".
			"<td rowspan=\"2\" class=\"$class\"><input type=\"text\" name=\"named_$bid\" value=\"" . tt_h($blocks2["named"] ? $blocks2["named"] : $blocks2["name"]) . "\" /></td>".
			"<td rowspan=\"2\" class=\"$class\">" . tt_h($blocks2["name"]) . "</td>".
			"<td rowspan=\"2\" class=\"$class\"><textarea name=\"description_$bid\" rows=\"2\" cols=\"20\">" . tt_h($blocks2["description"]) . "</textarea></td>".
			"<td colspan=\"3\" class=\"$class\" align=\"center\">".$pos."</td>".
			"<td colspan=\"2\" class=\"$class\" align=\"center\">".$bsort."</td>".
			"<td rowspan=\"2\" class=\"$class\" align=\"center\"><input type=\"radio\" name=\"enable_$bid\"".($ben ? " checked=\"checked\"" : "")." value=\"1\" /></td>".
			"<td rowspan=\"2\" class=\"$class\" align=\"center\"><input type=\"radio\" name=\"enable_$bid\"".(!$ben ? " checked=\"checked\"" : "")." value=\"0\" /></td>".
			"<td rowspan=\"2\" class=\"$class\" align=\"center\"><input type=\"checkbox\" name=\"delete[]\" value=\"$bid\"/></td>".
		"</tr>".
		"<tr>".
			"<td class=\"$class\" height=\"1%\">".be_arrow(($bpos != "left") && $ben == 1, "blocks-edit.php?edit=true&amp;position=left&amp;left=$bid", "fa-arrow-left", T_("_AT_LEFT_"), $ben)."</td>".
			"<td class=\"$class\" height=\"1%\">".be_arrow(($bpos != "middle") && $ben == 1, "blocks-edit.php?edit=true&amp;position=middle&amp;middle=$bid", "fa-table-columns", T_("_AT_CENTER_"), $ben)."</td>".
			"<td class=\"$class\" height=\"1%\">".be_arrow(($bpos != "right") && $ben == 1, "blocks-edit.php?edit=true&amp;position=right&amp;right=$bid", "fa-arrow-right", T_("_AT_RIGHT_"), $ben)."</td>".
			"<td class=\"$class\" height=\"1%\">".be_arrow($bsort != 1 && $ben != 0, "blocks-edit.php?edit=true&amp;position=$bpos&amp;sort=$bsort&amp;up=$bid", "fa-arrow-up", T_("_AT_TOP_"), $ben)."</td>".
			"<td class=\"$class\" height=\"1%\">".be_arrow(!$islast && $ben != 0, "blocks-edit.php?edit=true&amp;position=$bpos&amp;sort=$bsort&amp;down=$bid", "fa-arrow-down", T_("_AT_BOTTOM_"), $ben)."</td>".
		"</tr>");
}
print("<tr>".
		"<td colspan=\"11\" align=\"center\" class=\"table_head\"><input type=\"submit\" value=\"".T_("_BTN_UPDT_")."\" /></td>".
	"</tr>".
	"</table>".
	"</form></td></tr></table>");
// ---- </table> for blocks in database -----------------------------------------

// ---- <table> for blocks exist but not in database ----------------------------
$infolder = array();
if (is_dir($blocks_dir) && ($folder = opendir($blocks_dir))) {
	while (false !== ($file = readdir($folder))) {
		if (be_valid_file($file) && !in_array($file, $indb, true))
			$infolder[] = $file;
	}
	closedir($folder);
	sort($infolder);
}

if ($infolder) {
	print("<a name=\"anb\"></a>");
	print("<hr />");

	print("<table align=\"center\"><tr><td>");
	print("<form name=\"addnewblock\" method=\"post\" action=\"blocks-edit.php#anb\">".
		"<table class=\"table_table\" cellspacing=\"1\" align=\"center\" width=\"650\">".
			"<tr>".
				"<th class=\"table_head\" align=\"center\"><b>".T_("_BLC_AVAIL_")."</b><br />(".T_("_IN_FOLDER_").")</th>".
			"</tr>".
		"</table><br />".
		"<table width=\"650\" cellspacing=\"1\" class=\"table_table\" align=\"center\">".
			"<tr>".
				"<th class=\"table_head\">".T_("_NAMED_")."<br />(".T_("_FL_NM_IF_NO_SET_").")</th>".
				"<th class=\"table_head\">".T_("FILE")."</th>".
				"<th class=\"table_head\">".T_("DESCRIPTION")."<br />(".T_("_MAX_")." 255 ".T_("_CHARS_").")</th>".
				"<th class=\"table_head\">".T_("_ADD_")."</th>".
				"<th class=\"table_head\">".T_("_DEL_")."</th>".
			"</tr>");

	foreach ($infolder as $i => $file) {
		if (!$setclass) { $class = "table_col2"; $setclass = true; }
		else            { $class = "table_col1"; $setclass = false; }
		$fh = tt_h($file);
		print("<tr>".
			"<td class=\"$class\"><input type=\"hidden\" name=\"addblock_$i\" value=\"$fh\" /><input type=\"text\" name=\"wantedname_$i\" value=\"" . tt_h(str_replace("_block.php", "", $file)) . "\"/></td>".
			"<td class=\"$class\">$fh</td>".
			"<td class=\"$class\" align=\"center\"><textarea name=\"wanteddescription_$i\" rows='2' cols='20'></textarea></td>".
			"<td class=\"$class\" align=\"center\"><div id=\"addn_$i\"><input type='checkbox' name='addnew[]' value=\"$i\" onclick=\"var d=document.getElementById('dltp_$i'); d.style.display = (d.style.display=='none') ? 'block' : 'none';\" /></div></td>".
			"<td class=\"$class\" align=\"center\"><div id=\"dltp_$i\"><input type='checkbox' name='deletepermanent[]' value=\"$fh\" onclick=\"var d=document.getElementById('addn_$i'); d.style.display = (d.style.display=='none') ? 'block' : 'none';\" /></div></td>".
		"</tr>");
	}

	print("<tr>".
				"<td colspan=\"5\" class=\"table_head\" align=\"center\"><input type=\"submit\" name=\"submit\" class=\"btn\" value=\"".T_("_BTN_DOIT_")."\" />&nbsp;<input type=\"reset\" class=\"btn\" value=\"".T_("RESET")."\" /></td>".
			"</tr>".
			"</table>".
		"</form></td></tr></table>");
	print("<center>(".T_("_DLT_WIL_PER_")." <span class='tt-danger'>".T_("_NO_ADD_WAR_")."</span>)</center><br />");
}
// ---- </table> for blocks exist but not in database ----------------------------

// ---- <table> for upload block -------------------------------------------------
print("<a name=\"upload\"></a>");
print("<hr />");

if (isset($_POST["upload"]) && $_POST["upload"] == "true")
	echo $uplfailmessage ? $uplfailmessage : $uplsuccessmessage;

if (!$can_upload_blocks) {
	echo "<div class='tt-notice is-danger'><i class='fa-solid fa-lock'></i> <b>" . tt_t("BLE_UPLOAD_NO_RIGHTS", "You do not have the rights to upload block files.") . "</b></div>";
} else {
print("<table align=\"center\" width=\"350\"><tr><td>");
print("<form enctype=\"multipart/form-data\" action=\"blocks-edit.php#upload\" method=\"post\" >".
			"<input type=\"hidden\" name=\"upload\" value=\"true\" />".
		"<table class=\"table_table\" cellspacing=\"1\" align=\"center\" width=\"100%\">".
			"<tr>".
					"<td class=\"table_head\" align=\"center\"><b>".T_("_BLC_UPL_")."</b><br /></td>".
			"</tr>".
		"</table><br />".
		"<table class=\"table_table\" cellspacing=\"1\" align=\"center\" width=\"100%\">".
			"<tr>".
				"<td class=\"table_col1\" valign=\"middle\">".T_("_NAMED_")."</td>".
				"<td class=\"table_col2\" valign=\"top\"><input type=\"text\" size=\"33\" name=\"wantedname\" id=\"wantedname\" /><br />(".T_("_FL_NM_IF_NO_SET_").")</td>".
			"</tr>".
			"<tr>".
				"<td class=\"table_col1\" valign=\"middle\">".T_("DESCRIPTION")."</td>".
				"<td class=\"table_col2\" valign=\"top\"><textarea name=\"description\" id=\"description\" rows=\"2\" cols=\"25\"></textarea><br />(".T_("_MAX_")." 255 ".T_("_CHARS_").")</td>".
			"</tr>".
			"<tr>".
				"<td class=\"table_col1\" valign=\"middle\">".T_("FILE")."</td>".
				"<td class=\"table_col2\" valign=\"top\"><input type=\"file\" name=\"blockupl\" accept=\".php\" /></td>".
			"</tr>".
		"</table><br />".
"<div id=\"pos\">".
"<table class=\"table_table\" cellspacing=\"0\" align=\"center\" width=\"100%\">".
  "<tr>".
    "<th class=\"table_head\" colspan=\"3\">".T_("_POSITION_")."</th>".
    "<th class=\"table_head\">".T_("_SORT_")."</th>".
    "<th class=\"table_head\">".T_("ENABLED")."</th>".
    "<th class=\"table_head\">".T_("_JUST_UPL_")."</th>".
  "</tr>".
  "<tr>".
    "<td align=\"center\" class=\"table_col2\"><input type=\"radio\" name=\"position\" checked=\"checked\" value=\"left\" onclick=\"beSort('$nextleft');\" /></td>".
    "<td align=\"center\" class=\"table_col2\"><input type=\"radio\" name=\"position\" value=\"middle\" onclick=\"beSort('$nextmiddle');\" /></td>".
    "<td align=\"center\" class=\"table_col2\"><input type=\"radio\" name=\"position\" value=\"right\" onclick=\"beSort('$nextright');\" /></td>".
    "<td rowspan=\"2\" align=\"center\" class=\"table_col2\"><input type=\"text\" name=\"uplsort\" id=\"uplsort\" size=\"1\" readonly=\"readonly\" value=\"0\" style=\"text-align: center;\" onclick=\"alert(" . tt_h(json_encode(T_("_CLICK_POS_"))) . ");\" /></td>".
    "<td rowspan=\"2\" align=\"center\" class=\"table_col2\"><input type=\"checkbox\" name=\"enabledyes\" id=\"enabledyes\" onclick=\"beEnabled(this);\" /></td>".
    "<td rowspan=\"2\" align=\"center\" class=\"table_col2\"><input type=\"checkbox\" name=\"uploadonly\" id=\"uploadonly\" onclick=\"beUploadOnly(this);\" /></td>".
  "</tr>".
  "<tr>".
    "<td align=\"center\" class=\"table_col1\">[".T_("L")."]</td>".
    "<td align=\"center\" class=\"table_col1\">[".T_("_M_")."]</td>".
    "<td align=\"center\" class=\"table_col1\">[".T_("_R_")."]</td>".
  "</tr>".
  "<tr>".
    "<td colspan=\"6\" align=\"center\" class=\"table_head\"><input type=\"submit\" class=\"btn\" value=\"".T_("UPLOAD")."\" /><div id=\"uploadonlynotice\" style=\"display: none;\">(".T_("_UPL_ONLY_").")</div><div id=\"enabledyesnotice\" style=\"display: none;\">(".T_("_UPL_ADD_").")</div></td>".
    "</tr>".
"</table>".
"</div>".
	"</form>");
print("</td></tr></table>");
?>
<script>
// Upload form helpers (the old inline code used global element names that PHP 8 / modern browsers do not always expose)
function beSort(n) {
	var en = document.getElementById('enabledyes');
	document.getElementById('uplsort').value = (en && en.checked) ? n : '0';
}
function beEnabled(cb) {
	var uo = document.getElementById('uploadonly');
	if (uo) uo.disabled = cb.checked;
	document.getElementById('enabledyesnotice').style.display = cb.checked ? 'block' : 'none';
	var pos = document.querySelector("input[name='position']:checked");
	if (!cb.checked) document.getElementById('uplsort').value = '0';
	else if (pos) pos.click();
}
function beUploadOnly(cb) {
	['wantedname', 'enabledyes', 'description'].forEach(function (id) { var e = document.getElementById(id); if (e) e.disabled = cb.checked; });
	document.querySelectorAll("input[name='position']").forEach(function (e) { e.disabled = cb.checked; });
	document.getElementById('uploadonlynotice').style.display = cb.checked ? 'block' : 'none';
}
</script>
<?php
}
// ---- </table> for upload block -------------------------------------------------

end_frame();
stdfoot();

?>
