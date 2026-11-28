<?php
#================================#
#       TorrentTrader 3.00       #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#


require_once("backend/functions.php");
dbconn();
loggedinonly();

	$gottorrent = (int) $_GET["torrent"];

	if (!isset($gottorrent))
		show_error_msg(T_("ERROR"), T_("NO_TORRENT_SELECTED"), 1);

	if ((get_row_count("bookmarks", "WHERE userid=$CURUSER[id] AND torrentid = $gottorrent")) > 0)
		show_error_msg(T_("ERROR"), T_("ALREADY_BOOKMARKED"), 1);

	if ((get_row_count("torrents", "WHERE id = $gottorrent")) > 0)
	{
		SQL_Query_exec("INSERT INTO bookmarks (userid, torrentid) VALUES ($CURUSER[id], $gottorrent)") or die(mysqli_error($GLOBALS["DBconnector"]));
		header("Refresh: 0;url=" . $_SERVER['HTTP_REFERER']);
	}
	else
		show_error_msg("Error", "ID not found", 1);
?>
