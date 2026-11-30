<?php
#================================#
#       TorrentTrader 3.8.3      #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#
#
#  Fixes (18.11.2026):
#   - Division by zero (line 182): MAX_BITBUCKET_SIZE_* was not in config.php -> fallback values
#   - ini_set('display_errors') removed (errors were shown to visitors)
#   - $_GET["delete"] / $_GET["sure"] without warnings, all IDs (int), file name basename()
#   - menu links are shown only if the page exists (snatched, debts, seedbonus, friends do not exist)
#   - flaticon icons, picture from freepik.com and images/delsub.png (did not exist) -> Font Awesome
#   - no font-size / font definitions in the code (the look comes from the theme)
#
#  Changes (18.11.2026, Font Awesome round 2):
#   - account menu: after the move into modules/ the old is_file("account.php")
#     check found no page any more, so the menu was empty -> tt_account_menu()
#     (it reads core/routes.php); "Change password" / "Your torrents" links fixed
#

require_once("backend/functions.php");
dbconn();
mysqli_set_charset($GLOBALS["DBconnector"], "utf8mb4");
loggedinonly();

$bbDir = rtrim((string) ($site_config["BITBUCKET_DIR"] ?? "bitbucket"), "/");
$bbH   = static function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };

if (isset($_GET["id"]) && (int) $_GET["id"] !== (int) $CURUSER["id"]) {
	$userid = (int) $_GET["id"];

	$res = SQL_Query_exec("SELECT username, class FROM users WHERE id=$userid");
	if (!$res || mysqli_num_rows($res) == 0)
		show_error_msg(T_("ERROR"), "<div style='margin:10px 0' align='center'>" . T_("NO_USER_WITH_ID") . " $userid. &nbsp; [<a href='bitbucket-gallery.php'><b>" . T_("BACK_TO_BITBUCKET_GALLERY") . "</b></a>]</div>", 1);

	$arr = mysqli_fetch_assoc($res);

	if ((int) $CURUSER["class"] <= (int) $arr["class"] || ($CURUSER["edit_users"] ?? "no") != "yes")
		show_error_msg(T_("ERROR"), "<div style='margin-top:10px' align='center'>" . T_("NO_RIGHTS_TO_VIEW_OR_CHANGE") . "!</div>
			<div style='margin:10px 0' align='center'>[<a href='bitbucket-gallery.php'><b>" . T_("BACK_TO_BITBUCKET_GALLERY") . "</b></a>]</div>", 1);

	$username  = $arr["username"];
	$userclass = (int) $arr["class"];
	$foreign   = true;
} else {
	$userid    = (int) $CURUSER["id"];
	$username  = $CURUSER["username"];
	$userclass = (int) $CURUSER["class"];
	$foreign   = false;
}
$idq = $foreign ? "id=$userid&amp;" : "";

//==| Maksimalna velicina bitbucketa (config.php), sa rezervnim vrijednostima -> nikad 0
$maxbucketsize = ($userclass >= 5)
	? ((int) ($site_config["MAX_BITBUCKET_SIZE_UPLOADER"] ?? 0) ?: 52428800)     // 50 MB
	: ((int) ($site_config["MAX_BITBUCKET_SIZE_USER"] ?? 0) ?: 10485760);        // 10 MB
$maxfilesize = (int) ($site_config["MAX_UPLOAD_FILESIZE"] ?? 0) ?: 2097152;     // 2 MB

//==| Brisanje
$delete = (int) ($_GET["delete"] ?? 0);
if ($delete > 0) {
	$numfiles = (int) mysqli_result(SQL_Query_exec("SELECT COUNT(*) FROM bitbucket WHERE `id`=$delete AND `user`=$userid"), 0);

	if ($numfiles == 1) {
		$bucketfile = mysqli_fetch_array(SQL_Query_exec("SELECT * FROM bitbucket WHERE `id`=$delete"));

		if (empty($_GET["sure"])) {
			show_error_msg(T_("DELETE_IMAGE"), "<div style='margin-top:10px' align='center'>" . T_("SURE_TO_DELETE") . " '" . $bbH($bucketfile["originalname"]) . "' " . T_("FROM_BITBUCKET") . "?</div>
				<div style='margin:10px 0' align='center'><a href='bitbucket.php?{$idq}delete=$delete&amp;sure=1'><b>" . T_("YES") . "</b></a>&nbsp; | &nbsp;<a href='bitbucket.php" . ($foreign ? "?id=$userid" : "") . "'><b>" . T_("NO") . "</b></a></div>", 1);
		}

		@unlink($bbDir . "/" . basename((string) $bucketfile["filename"]));
		SQL_Query_exec("DELETE FROM bitbucket WHERE `id`=$delete");

		//==| Modcomment kad staff brise tudju sliku
		if ($foreign) {
			$mc = mysqli_fetch_assoc(SQL_Query_exec("SELECT modcomment FROM users WHERE id=$userid"));
			$mc = date("d-M-Y") . " - File '" . $bucketfile["originalname"] . "' was deleted by " . $CURUSER["username"] . " from BitBucket.\n" . ($mc["modcomment"] ?? "");
			SQL_Query_exec("UPDATE users SET modcomment=" . sqlesc($mc) . " WHERE id=$userid");
		}

		show_error_msg(T_("SUCCESS"), "<div style='margin-top:10px' align='center'>" . T_("IMAGE_DELETED") . "</div>
			<div style='margin:10px 0' align='center'>[<a href='bitbucket.php" . ($foreign ? "?id=$userid" : "") . "'><b>" . T_("BACK_TO_BITBUCKET") . "</b></a>]</div>", 1);
	}

	show_error_msg(T_("ERROR"), "<div style='margin-top:10px' align='center'>" . T_("NOT_YOURS_OR_DELETED") . "</div>
		<div style='margin:10px 0' align='center'>[<a href='bitbucket.php" . ($foreign ? "?id=$userid" : "") . "'>" . T_("BACK_TO_BITBUCKET") . "</a>]</div>", 1);
}

stdhead(T_("BITBUCKET_FOR") . " " . $username);
begin_frame(T_("BITBUCKET_FOR") . " " . class_user($username));

//==| Account menu (tt_account_menu() in backend/functions.php; pages that do not exist are skipped)
tt_account_menu("bitbucket");

if (!$foreign) {
	?>
	<form method="post" action="bitbucket-upload.php" enctype="multipart/form-data">
	<br />
	<table class="table table-bordered" cellpadding="3" cellspacing="3" border="0" align="center">
		<tr class="b-title"><td colspan="2" class="table_head" align="center">
			<div style="margin-top:5px">&nbsp; <?php echo T_("MAX_IMAGE_SIZE"); ?>: <b><?php echo mksize($maxfilesize); ?></b> &nbsp;</div>
			<div style="margin-top:3px; margin-bottom:5px">&nbsp; <?php echo T_("SUPPORTED_FORMATS"); ?>: <b>JPG</b>, <b>PNG</b>, <b>GIF</b>, <b>WEBP</b>. &nbsp;</div>
		</td></tr>
		<tr><td class="table_col1" align="center"><div style="margin:5px 0"><b><?php echo T_("IMAGE"); ?></b>: <input type="file" name="file" accept=".jpg,.jpeg,.png,.gif,.webp" size="50"></div></td></tr>
		<tr><td colspan="2" align="center"><div style="margin:5px 0 20px"><input type="submit" value="<?php echo $bbH(T_("UPLOAD")); ?>"></div></td></tr>
	</table>
	<br />
	</form>
	<?php
} else {
	echo "<table align='center'><tr><td align='center'>" . T_("GO_TO") . " [<a href='account-details.php?id=$userid'><b>" . T_("PROFILE") . "</b></a>] " . T_("OR_BACK_TO") . " [<a href='bitbucket-gallery.php'><b>" . T_("BITBUCKET_GALLERY") . "</b></a>]</td></tr></table><br />";
}

echo "<div style='margin-bottom:10px;padding:20px' align='center' class='forumInfo'><i class='fa-solid fa-computer-mouse'></i> " . T_("TO_GET_LINK_RIGHT_CLICK") . "</div>";

$numfiles    = (int) mysqli_result(SQL_Query_exec("SELECT COUNT(*) FROM bitbucket WHERE user=$userid"), 0);
$bucketfiles = SQL_Query_exec("SELECT * FROM bitbucket WHERE user=$userid ORDER BY id DESC");
$size        = (int) mysqli_result(SQL_Query_exec("SELECT COALESCE(SUM(size),0) FROM bitbucket WHERE user=$userid"), 0);

if ($numfiles == 0) {
	echo "<div style='margin:10px 0 20px; padding:25px; text-align:center' class='forumInfo'><i class='fa-regular fa-images fa-3x' style='opacity:.6'></i><br /><br />" . T_("NO_IMAGE_UPLOADED") . "</div>";
} else {
	echo "<table class='table table-bordered' cellpadding='3' cellspacing='3' border='0' align='center'>";
	$imglink = $imgline = $descline = "";
	$cnt = 0;
	$flush = static function () use (&$imglink, &$imgline, &$descline) {
		echo "<tr class='b-title'>$imglink</tr>\n<tr>$imgline</tr>\n<tr class='b-title'>$descline</tr>\n";
		$imglink = $imgline = $descline = "";
	};
	while ($fileinfo = mysqli_fetch_array($bucketfiles)) {
		if ($cnt > 0 && $cnt % 5 == 0)
			$flush();
		$url  = $bbH($bbDir . "/" . basename((string) $fileinfo["filename"]));
		$name = $bbH($fileinfo["originalname"]);
		$imglink  .= "<td class='table_head' align='center'><a href='$url' target='_blank'><b>$name</b></a></td>\n";
		$imgline  .= "<td class='table_col2' align='center' valign='middle'><img src='$url' width='150' alt='$name' title='$name' loading='lazy'></td>\n";
		$descline .= "<td class='table_col1' align='center'>" . T_("OCCUPY") . ": <b>" . mksize($fileinfo["size"]) . "</b>&nbsp; | &nbsp;"
			. "<a href='bitbucket.php?{$idq}delete=" . (int) $fileinfo["id"] . "' title='" . $bbH(T_("DELETE_IMAGE")) . "'><i class='fa-solid fa-trash-can' style='color:#ef4444'></i></a></td>\n";
		$cnt++;
	}
	$flush();
	echo "</table>";
}
end_frame();

//==| Zauzetost prostora
begin_frame(T_("BITBUCKET_SPACE"));
$percent = (int) min(100, round($size / max(1, $maxbucketsize) * 100));
?>
<div style="margin:10px 0" align="center">
	<table class="table_table" width="90%" align="center" border="0"><tr><td>
		<progress max="100" value="<?php echo $percent; ?>" class="html5" style="width:100%"><?php echo $percent; ?> %</progress>
	</td></tr></table>
	<div style="margin-top:5px" align="center">
		<?php echo T_("IS_OCCUPIED") . " <b>" . mksize($size) . "</b> " . T_("OF") . " <b>" . mksize($maxbucketsize) . "</b> " . T_("ALLOCATED_SPACE") . " &nbsp;|&nbsp; <b>$percent %</b>"; ?>
	</div>
</div>
<?php
end_frame();
stdfoot();
?>
