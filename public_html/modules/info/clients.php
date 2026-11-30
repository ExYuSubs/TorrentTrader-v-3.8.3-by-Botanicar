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

$res12 = SQL_Query_exec("SELECT client, peer_id FROM peers GROUP BY client");
	
stdhead("All Clients");
begin_frame("All Clients");
	
    print("<br /><table class=tabla_table align=center border=0 cellspacing=0 cellpadding=5>\n");
		print("<tr><th class=table_head>Client</th><th class=table_head>Peer ID</th></tr>\n");
	
    while($arr12 = mysqli_fetch_assoc($res12))
    {
        //---| peer_id je VARBINARY(20) (sirovi bajtovi): prikazuje se samo oznaka klijenta (prvih 8 znakova, npr. -UT360W-)
        $arr12["client"]  = htmlspecialchars((string) $arr12["client"], ENT_QUOTES, "UTF-8");
        $arr12["peer_id"] = htmlspecialchars(preg_replace('/[^\x20-\x7E]/', '.', substr((string) $arr12["peer_id"], 0, 8)), ENT_QUOTES, "UTF-8");
        print("<tr><td class=table_col1>&nbsp; $arr12[client] &nbsp;</td><td class=table_col2>&nbsp; $arr12[peer_id] &nbsp;</td></tr>\n");
    }
	
    print("</table><br />\n");
	
end_frame();
stdfoot();
?>