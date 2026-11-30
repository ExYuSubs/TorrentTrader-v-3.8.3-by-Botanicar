<?php defined('ROOT_DIR') || define('ROOT_DIR', dirname(__DIR__, 2));
#================================#
#  torrents-download.php         #
#  Wrapper around download.php:  #
#   1) needs "Say thanks"        #
#   2) fixes the HTTP headers    #
#      (the browser DOWNLOADS    #
#      the file, it does not     #
#      show its content)         #
#  PHP 8.1 - 8.5                 #
#================================#
#
#  Changes (27.11.2026):
#   - thanks check through backend/tt-thanks.php (tracker version, table thanks);
#     download.php checks the same, so a direct link can not skip it
#   - comments in English
#   - TT_DL_WRAPPER tells download.php that this wrapper sends the headers
#

require_once("backend/functions.php");
require_once("backend/tt-thanks.php");
dbconn();
loggedinonly();

$id = (int) ($_GET['id'] ?? 0);
if (!is_valid_id($id))
    show_error_msg(T_("ERROR"), T_("INVALID_ID"), 1);

$res = SQL_Query_exec("SELECT owner, filename, banned FROM torrents WHERE id = $id");
$trow = mysqli_fetch_assoc($res);
if (!$trow)
    show_error_msg(T_("ERROR"), T_("TORRENT_NOT_FOUND"), 1);

if ($trow['banned'] === 'yes' && (($CURUSER['edit_torrents'] ?? 'no') !== 'yes'))
    show_error_msg(T_("ERROR"), T_("TORRENT_NOT_FOUND"), 1);

// thanks first (the uploader and staff are exempt)
if (!tt_download_allowed($id, (int) $trow['owner'])) {
    header("Location: torrents-details.php?id=$id&needthanks=1");
    exit;
}

// file name for the browser (no unsafe characters), must end with .torrent
$dlName = preg_replace('/[^A-Za-z0-9._ \-\[\]\(\)]/', '_', basename((string) $trow['filename']));
if ($dlName === '' || !preg_match('/\.torrent$/i', $dlName))
    $dlName = ($dlName !== '' ? $dlName : "torrent_$id") . '.torrent';

/**
 * Returns the position (offset after the last byte) of the bencode value that
 * starts at $i, or false if the data is not valid bencode. Used to take
 * EXACTLY the .torrent out of the download.php output, whatever comes before / after it.
 */
function tt_bencode_end(string $s, int $i = 0): int|false
{
    $len   = strlen($s);
    $depth = 0;
    while ($i < $len) {
        $c = $s[$i];
        if ($c === 'd' || $c === 'l') {
            $depth++;
            $i++;
        } elseif ($c === 'e') {
            $depth--;
            $i++;
            if ($depth === 0)
                return $i;
            if ($depth < 0)
                return false;
        } elseif ($c === 'i') {
            $e = strpos($s, 'e', $i);
            if ($e === false)
                return false;
            $i = $e + 1;
            if ($depth === 0)
                return $i;
        } elseif ($c >= '0' && $c <= '9') {
            $colon = strpos($s, ':', $i);
            if ($colon === false)
                return false;
            $n = substr($s, $i, $colon - $i);
            if (!ctype_digit($n))
                return false;
            $i = $colon + 1 + (int) $n;
            if ($i > $len)
                return false;
            if ($depth === 0)
                return $i;
        } else {
            return false;
        }
    }
    return false;
}

// drop everything buffered so far + turn off compression (it breaks Content-Length)
while (ob_get_level() > 0) {
    if (!@ob_end_clean())
        break;
}
@ini_set('zlib.output_compression', '0');
@ini_set('display_errors', '0');

// set the right headers in advance (download.php can only overwrite them, not remove them)
header('Content-Type: application/x-bittorrent');
header('Content-Disposition: attachment; filename="' . $dlName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

// catch ALL output of download.php (also what it tries to drop with ob_clean / ob_end_clean)
$captured = '';
$done     = false;

ob_start(function (string $buf) use (&$captured): string {
    $captured .= $buf;
    return '';            // nothing goes to the client until we decide
});

// final step: also runs when download.php ends with exit/die
$finish = function () use (&$captured, &$done, $dlName, $id): void {
    if ($done)
        return;
    $done = true;

    // close all buffers (inner ones are merged into ours, our callback takes everything)
    while (ob_get_level() > 0) {
        if (!@ob_end_flush())
            break;
    }

    // 1) redirect from download.php (thanks, login) - leave it as it is
    foreach (headers_list() as $h) {
        if (stripos($h, 'Location:') === 0) {
            header_remove('Content-Disposition');
            header_remove('Content-Type');
            return;
        }
    }

    // 2) find the start of the bencode dictionary and take exactly the .torrent
    $data = null;
    if (preg_match('/d\d{1,3}:(announce|announce-list|comment|created by|creation date|encoding|info|publisher|url-list|httpseeds|nodes)/', $captured, $m, PREG_OFFSET_CAPTURE)) {
        $pos = (int) $m[0][1];
        $end = tt_bencode_end($captured, $pos);
        $cand = $end !== false ? substr($captured, $pos, $end - $pos) : rtrim(substr($captured, $pos), "\r\n\t ");
        if (strpos($cand, '4:info') !== false)
            $data = $cand;
    }

    // 3) not a torrent (error / message, e.g. the Hit & Run page) -> normal headers, pass it on as it is
    if ($data === null) {
        if (!headers_sent()) {
            header_remove('Content-Disposition');
            header_remove('Content-Length');
            header('Content-Type: text/html; charset=utf-8');
        }
        echo $captured;
        return;
    }

    // 4) send the torrent
    if (headers_sent($hf, $hl)) {
        error_log("torrents-download.php: headers already sent in $hf:$hl (torrent id $id)");
        echo $data;
        return;
    }
    foreach (array('Content-Type', 'Content-Disposition', 'Content-Encoding', 'Content-Length', 'Content-Transfer-Encoding', 'Content-Range', 'Transfer-Encoding') as $h)
        header_remove($h);

    http_response_code(200);
    header('Content-Type: application/x-bittorrent');
    header('Content-Disposition: attachment; filename="' . $dlName . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Content-Length: ' . strlen($data));
    echo $data;
};
register_shutdown_function($finish);
define('TT_DL_WRAPPER', 1);   // download.php: do not drop our buffer, we send the headers

// download.php reads $_GET['id'] (and maybe the passkey) - stays the same
require ROOT_DIR . '/modules/torrents/download.php';

$finish();
exit;
