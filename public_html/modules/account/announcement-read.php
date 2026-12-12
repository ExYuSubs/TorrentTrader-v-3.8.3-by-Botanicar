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

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !tt_csrf_valid()) {
	http_response_code(403);
	exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id > 0)
	SQL_Query_exec("INSERT IGNORE INTO announcement_reads (ann_id, user_id, read_at) VALUES ($id, " . (int)$CURUSER['id'] . ", " . tt_sqlq(get_date_time()) . ")");

if (!empty($_POST['ajax'])) {
	while (ob_get_level()) ob_end_clean();
	header("Content-Type: application/json; charset=utf-8");
	echo json_encode(array('ok' => true));
	exit;
}

header("Location: " . tt_safe_redirect_url((string)($_POST['returnto'] ?? 'index.php')));
exit;
