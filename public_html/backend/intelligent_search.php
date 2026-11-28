<?php
#================================#
#       TorrentTrader 3.8.3      #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#


function build_intelligent_search($search){
    global $DBconnector;
    $search = trim($search);
    if(strlen($search) < 3){
    return false;
    }

    $search = strtolower($search);
    $words = preg_split('/\s+/', $search);
    $boolean = "";
    foreach($words as $w){
        if(strlen($w) < 2) continue;
        $w = mysqli_real_escape_string($DBconnector,$w);
        $boolean .= "+" . $w . "* ";
    }

    if($boolean == ""){
       return false;
    }
    return "MATCH(torrents.name) AGAINST('$boolean' IN BOOLEAN MODE)";
}
