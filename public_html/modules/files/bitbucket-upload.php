<?php
#================================#
#       TorrentTrader 3.8.3      #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#
#
#  Ispravke (18.11.2026):
#   - uklonjen poziv security() (funkcija ne postoji na ovom sajtu -> Fatal error)
#   - uklonjen ini_set('display_errors') (greske su se prikazivale posjetiocima)
#   - postavke iz config.php imaju rezervne vrijednosti (nema 0 B / dijeljenja nulom)
#   - sve poruke idu preko T_() (jezicki fajl), ID korisnika je (int)
#   - otvaranje stranice bez slanja forme vodi nazad na bitbucket.php
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

//==| Postavke (config.php), sa rezervnim vrijednostima ako nisu upisane
$bbDir         = rtrim((string) ($site_config["BITBUCKET_DIR"] ?? "bitbucket"), "/");
$maxfilesize   = (int) ($site_config["MAX_UPLOAD_FILESIZE"] ?? 0) ?: 2097152;                       // 2 MB
$maxbucketsize = ((int) $CURUSER["class"] >= 5)
    ? ((int) ($site_config["MAX_BITBUCKET_SIZE_UPLOADER"] ?? 0) ?: 52428800)                         // 50 MB
    : ((int) ($site_config["MAX_BITBUCKET_SIZE_USER"] ?? 0) ?: 10485760);                            // 10 MB

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: bitbucket.php");
    exit;
}

if (!is_dir($bbDir) || !is_writable($bbDir))
    show_error_msg(T_("ERROR"), T_("BB_ERR_NO_DIR"), 1);

$file = $_FILES["file"] ?? null;
if (!is_array($file) || ($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file["tmp_name"]))
    show_error_msg(T_("ERROR"), T_("BB_ERR_UPLOAD"), 1);

if ((int) $file["size"] < 1)
    show_error_msg(T_("ERROR"), T_("BB_ERR_EMPTY"), 1);

if ((int) $file["size"] > $maxfilesize)
    show_error_msg(T_("ERROR"), T_("BB_ERR_TOO_BIG") . " (" . mksize($maxfilesize) . ")", 1);

//==| Ima li mjesta u bitbucketu
$uid = (int) $CURUSER["id"];
$bucketsize = (int) mysqli_result(SQL_Query_exec("SELECT COALESCE(SUM(size),0) FROM bitbucket WHERE user=" . $uid), 0);
if ($bucketsize + (int) $file["size"] > $maxbucketsize)
    show_error_msg(T_("ERROR"), T_("BB_ERR_FULL"), 1);

//==| Ekstenzija + stvarna slika + MIME
$ext = strtolower(pathinfo((string) $file["name"], PATHINFO_EXTENSION));
if (!in_array($ext, array("jpg", "jpeg", "png", "gif", "webp"), true))
    show_error_msg(T_("ERROR"), T_("BB_ERR_FORMAT"), 1);

$imginfo = @getimagesize($file["tmp_name"]);
if ($imginfo === false || !in_array($imginfo["mime"] ?? "", array("image/jpeg", "image/png", "image/gif", "image/webp"), true))
    show_error_msg(T_("ERROR"), T_("BB_ERR_NOT_IMAGE"), 1);

//==| Sigurno ime fajla: korisnik-hash.ext
$hash      = substr(md5_file($file["tmp_name"]), 0, 10);
$safe_user = preg_replace('/[^a-zA-Z0-9]/', '', (string) $CURUSER["username"]);
$filename  = ($safe_user !== '' ? $safe_user : "u" . $uid) . "-" . $hash . "." . $ext;
$tgtfile   = $bbDir . "/" . $filename;

if (file_exists($tgtfile))
    show_error_msg(T_("ERROR"), T_("BB_ERR_EXISTS"), 1);

if (!move_uploaded_file($file["tmp_name"], $tgtfile))
    show_error_msg(T_("ERROR"), T_("BB_ERR_SAVE"), 1);
@chmod($tgtfile, 0644);

SQL_Query_exec("INSERT INTO bitbucket (`user`,`filename`,`size`,`originalname`) VALUES ("
    . $uid . ", " . sqlesc($filename) . ", " . (int) $file["size"] . ", " . sqlesc(mb_substr((string) $file["name"], 0, 250)) . ")");

header("Location: bitbucket.php");
exit;
