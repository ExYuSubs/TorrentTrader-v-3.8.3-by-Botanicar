<?php
#================================#
#       TorrentTrader 3.00       #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#

if (!function_exists('tt_snow_footer')) {
    /**
     * Returns the <script> block with the snow effect, or "" when it is switched off.
     * Safe to call from several places: the script is printed only once per page.
     */
    function tt_snow_footer()
    {
        global $site_config;
        static $done = false;

        $mode = strtolower((string)($site_config['SNOW_MODE'] ?? 'auto'));
        if (!in_array($mode, array('auto', 'on', 'off'), true))
            $mode = 'auto';
        if ($done || $mode === 'off')
            return "";

        if ($mode !== 'on') {
            $from = (int)($site_config['SNOW_FROM'] ?? 1215);
            $to   = (int)($site_config['SNOW_TO'] ?? 115);
            $md   = (int)date("md");
            $in_season = ($from <= $to)
                ? ($md >= $from && $md <= $to)
                : ($md >= $from || $md <= $to);   // season crosses New Year
            if (!$in_season)
                return "";
        }

        $file = __DIR__ . "/snow/snow.js";
        if (!is_file($file))
            return "";
        $js = (string)@file_get_contents($file);
        if ($js === "")
            return "";

        $done = true;
        return "\n<script>\n" . $js . "\n</script>\n";
    }
}
