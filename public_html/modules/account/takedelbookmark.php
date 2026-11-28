<?php
#================================#
#       TorrentTrader 3.8.3      #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#
#
#  takedelbookmark.php - removes a bookmark of the logged in user.
#
#  Rewritten 18.11.2026 (Font Awesome round 2):
#   - the bookmark list sent the torrent id and the torrent list sent the
#     torrent id too, both as "bookmarkid". Now both cases are clear:
#        takedelbookmark.php?bookmarkid=12   -> bookmark row 12 (bookmark.php)
#        takedelbookmark.php?torrent=345     -> bookmark of torrent 345 (torrent list)
#   - a user can only remove his own bookmarks (userid in every query)
#   - goes back to the page you came from (only pages of this site), otherwise
#     to bookmark.php
#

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
