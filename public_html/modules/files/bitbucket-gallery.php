<?php
#================================#
#       TorrentTrader 3.8.3      #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#


require_once("backend/functions.php");
dbconn();
loggedinonly();

	if (get_user_class() < 6)
		show_error_msg(T_("ERROR"), T_("SORRY_NO_RIGHTS_TO_ACCESS"), 1);

	stdhead(T_("BITBUCKET_GALLERY"));
	begin_frame(T_("BITBUCKET_GALLERY"));

	//==| Tabela bitbucket ne postoji u bazi -> poruka umjesto Fatal error-a
	$bbTable = SQL_Query_exec("SHOW TABLES LIKE 'bitbucket'");
	if (!$bbTable || mysqli_num_rows($bbTable) == 0) {
		echo "<div style='margin-top:10px; margin-bottom:10px' align='center'><b>" . T_("NO_MEMBERS_TO_BITBUCKET") . "...</b></div>";
		end_frame();
		stdfoot();
		die();
	}

	$cntRes = SQL_Query_exec("SELECT COUNT(DISTINCT(user)) AS cnt FROM bitbucket");
	$count = $cntRes ? mysqli_fetch_assoc($cntRes) : array("cnt" => 0);
	list($pagertop, $pagerbottom, $limit) = pager(20, $count["cnt"], "bitbucket-gallery.php?");
	$userres = SQL_Query_exec("SELECT DISTINCT(bitbucket.user) AS id,users.username AS username FROM bitbucket JOIN users ON bitbucket.user=users.id ORDER BY users.username ASC $limit");

	if (!$userres || mysqli_num_rows($userres) == 0) {
		echo "<div style='margin-top:10px; margin-bottom:10px' align='center'><b>".T_("NO_MEMBERS_TO_BITBUCKET")."...</b></div>";
	} else {
		if (mysqli_num_rows($userres) >= 20) { echo $pagertop; }

		while ($user = mysqli_fetch_assoc($userres))
		{
			$res = SQL_Query_exec("SELECT * FROM bitbucket WHERE user=" . (int) $user["id"] . " ORDER BY id DESC");
			
			echo "<table class=\"table table-bordered\" cellpadding=\"3\" cellspacing=\"3\" border=\"0\" align=\"center\">";
			echo "<tr><td colspan=\"5\"></td></tr>";
			echo "<tr class='b-title'><td class=\"table_head\" align=\"center\" colspan=\"5\"><a href=\"bitbucket.php?id=" . $user["id"] . "\"><b>".T_("BITBUCKET_FOR")."</b></a> <a href=\"account-details.php?id=" . $user["id"] . "\"><b>" . class_user($user["username"]) . "</b></a></td></tr>";
			$I = 0;
			
			while ($pics = mysqli_fetch_assoc($res))
			{
				if ($I > 0 && $I % 5 == 0)
					echo "</tr><tr>";

				$pics["originalname"] = htmlspecialchars($pics["originalname"]);
				echo "<td class='table_col1' align='center' valign='middle'><a href=\"" . $site_config["BITBUCKET_DIR"] . "/" . $pics["filename"] . "\" target=\"_blank\"><img src=\"" . $site_config["BITBUCKET_DIR"] . "/" . $pics["filename"] . "\" width='100' class='poster' border='0' alt=\"" . $pics["originalname"] . "\" title=\"" . $pics["originalname"] . "\"></a></td>\n";
				$I++;
			}
			echo "<tr><td colspan=\"5\"></td></tr></table>";
		}
		if (mysqli_num_rows($userres) >= 20) { echo $pagerbottom; }
	}

end_frame();
stdfoot();
?>
