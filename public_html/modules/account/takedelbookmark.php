<?php
#================================#
#       TorrentTrader 3.00       #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#

require_once("backend/functions.php");
dbconn(false);
loggedinonly();

$uid        = (int) $CURUSER["id"];
$bookmarkid = (int) ($_GET["bookmarkid"] ?? 0);
$torrentid  = (int) ($_GET["torrent"] ?? 0);

if ($bookmarkid > 0)
	SQL_Query_exec("DELETE FROM bookmarks WHERE id = $bookmarkid AND userid = $uid");
elseif ($torrentid > 0)
	SQL_Query_exec("DELETE FROM bookmarks WHERE torrentid = $torrentid AND userid = $uid");

// back to the previous page of this site
$back = "bookmark.php";
$ref  = (string) ($_SERVER["HTTP_REFERER"] ?? "");
if ($ref !== "") {
	$host = parse_url($ref, PHP_URL_HOST);
	if ($host !== null && $host !== false && strcasecmp($host, (string) ($_SERVER["HTTP_HOST"] ?? "")) === 0)
		$back = $ref;
}

header("Location: " . $back);
exit;
?>
