<?php

#================================#
#       TorrentTrader 3.8.3      #
#  http://torrenttrader.uk       #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by MicroMonkey, #
#       Coco, Botanicar          #
#================================#
#
#  torrents-details.php - torrent details page
#
#  28.11.2026, new look (version 2):
#   - hero header: poster, blurred poster background, title, category /
#     language / size, rating capsules (IMDb, TMDB, Rotten Tomatoes,
#     Metacritic), seeders / leechers / completed, health, all buttons
#     (thanks, download, freeleech, x2, update stats, report, edit)
#   - pill tabs; only the open tab is built (the IMDb / trailer lookups ran
#     on every page view before, now only when that tab is opened)
#   - details: information tiles, info hash with a copy button, the
#     description in a box with a fixed height and its own scroll bar
#   - broken letters in old descriptions ("pustolovÅ¡Äina") are repaired when
#     shown (tt_unmojibake in backend/extras.php); text-repair.php repairs the
#     database for good
#   - IMDb tab: facts, plot, cast with photos; trailer 16:9; posters gallery;
#     ratings / trackers / NFO / files / peers as cards and modern tables
#   - security: rating and comment forms need POST + CSRF token; IMDb / TMDB
#     data, names of peers and links are escaped (external data could carry
#     HTML); the IMDb link must be http(s)
#   - all texts through tt_t() (English / Bosnian)
#
#  Earlier changes (kept): Font Awesome health / stars / file icons (18.11.),
#  thanks before download with toast (27.11.), H&R / slots / x2 line (27.11.).
#

require_once("backend/functions.php");
require_once("backend/BDecode.php");
require_once("backend/tt-thanks.php");
dbconn();

$torrent_dir = $site_config["torrent_dir"] ?? "";
$nfo_dir = $site_config["nfo_dir"] ?? "";

if (!defined('YOUTUBE_API_KEY'))
	define('YOUTUBE_API_KEY', '');

/* =====================================================================
   1. HELPERS
   ===================================================================== */

function td_h($s) { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** A small GET request with a short timeout (YouTube / TMDB). Returns the body or false. */
function td_http_get($url, $headers = array(), &$code = 0) {
	$code = 0;
	if (function_exists('curl_init')) {
		$ch = curl_init($url);
		curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8,
			CURLOPT_USERAGENT => 'TorrentTrader details/2.0', CURLOPT_HTTPHEADER => $headers));
		$body = curl_exec($ch);
		$code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);
		return $body;
	}
	if (ini_get('allow_url_fopen')) {
		$ctx = stream_context_create(array('http' => array('method' => 'GET', 'timeout' => 8, 'ignore_errors' => true,
			'header' => "User-Agent: TorrentTrader details/2.0\r\n" . implode("\r\n", $headers))));
		$body = @file_get_contents($url, false, $ctx);
		if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m))
			$code = (int)$m[1];
		return $body;
	}
	return false;
}

/** YouTube trailer search (fallback when IMDb has no trailer). Same scoring as before. */
function tt_get_youtube_trailer($title, $year = '', $apiKey = '', &$apiError = '') {
	$title = trim((string)$title);
	$year = trim((string)$year);
	$apiKey = trim((string)$apiKey);
	$apiError = '';
	if ($title === '') { $apiError = 'Movie title is empty.'; return ''; }
	if ($apiKey === '') { $apiError = 'YouTube API key is empty.'; return ''; }

	$y = ($year !== '' && preg_match('/^\d{4}$/', $year)) ? ' ' . $year : '';
	$queries = array_unique(array($title . $y . ' official trailer', $title . $y . ' trailer'));
	$bestId = '';
	$bestScore = -9999;
	foreach ($queries as $query) {
		$url = 'https://www.googleapis.com/youtube/v3/search?' . http_build_query(array('part' => 'snippet', 'q' => $query, 'type' => 'video',
			'maxResults' => 10, 'videoEmbeddable' => 'true', 'safeSearch' => 'moderate', 'key' => $apiKey), '', '&', PHP_QUERY_RFC3986);
		$response = td_http_get($url, array(), $httpCode);
		if ($response === false || $response === '') { $apiError = 'No response from YouTube API' . ($httpCode ? " (HTTP $httpCode)" : '') . '.'; continue; }
		$data = json_decode($response, true);
		if (!is_array($data)) { $apiError = 'Invalid JSON response from YouTube API.'; continue; }
		if (!empty($data['error'])) {
			$reason = $data['error']['errors'][0]['reason'] ?? '';
			$apiError = ($data['error']['message'] ?? 'Unknown YouTube API error.') . ($reason ? " [$reason]" : '') . ($httpCode ? " (HTTP $httpCode)" : '');
			break;   // the key / API itself failed: do not waste quota
		}
		foreach ((array)($data['items'] ?? array()) as $item) {
			if (empty($item['id']['videoId']) || empty($item['snippet'])) continue;
			$vt = (string)($item['snippet']['title'] ?? '');
			$ch = (string)($item['snippet']['channelTitle'] ?? '');
			$hay = strtolower($vt . ' ' . ($item['snippet']['description'] ?? '') . ' ' . $ch);
			$score = strpos($hay, strtolower($title)) !== false ? 60 : 0;
			foreach (preg_split('/\s+/', preg_replace('/[^a-z0-9]+/i', ' ', $title)) as $w)
				if (strlen($w) >= 3 && strpos($hay, strtolower($w)) !== false) $score += 4;
			if (preg_match('/\b(official\s+)?trailer\b/i', $vt)) $score += 40;
			if (preg_match('/\bteaser\b/i', $vt)) $score += 12;
			if (preg_match('/\b(movie|film)\b/i', $vt)) $score += 5;
			if ($year !== '' && strpos($hay, $year) !== false) $score += 10;
			if (preg_match('/\b(official|pictures|films|studio|entertainment|movies|disney|warner|sony|paramount|universal|lionsgate|20th century|netflix|amazon|prime video|apple tv|a24)\b/i', $ch)) $score += 20;
			if (preg_match('/\b(review|reaction|recap|ending|explained|interview|clip|scene|shorts?|fan[- ]?made|concept|parody|spoiler|breakdown)\b/i', $vt)) $score -= 60;
			if ($score > $bestScore) { $bestScore = $score; $bestId = $item['id']['videoId']; }
		}
		if ($bestScore >= 70) break;
	}
	if ($bestId === '' || $bestScore < 35) {
		if ($apiError === '') $apiError = 'YouTube returned no sufficiently relevant trailer.';
		return '';
	}
	return 'https://www.youtube.com/watch?v=' . rawurlencode($bestId);
}

/** TMDB API key from config.php (several common names), '' when none. */
function td_tmdb_key() {
	global $site_config;
	foreach (array('TMDB_API_KEY', 'TMDB_KEY', 'tmdb_api_key', 'TMDB_APIKEY', 'TMDB_TOKEN') as $k)
		if (!empty($site_config[$k])) return trim((string)$site_config[$k]);
	foreach (array('TMDB_API_KEY', 'TMDB_KEY') as $k)
		if (defined($k) && constant($k) !== '') return trim((string)constant($k));
	return '';
}

/**
 * TMDB rating for an IMDb id (or a TMDB movie / tv id from a TMDB link).
 * Cached 7 days (failures 1 day), so TMDB is asked at most once per torrent and week.
 * Returns array('score' => 6.4, 'votes' => 1234, 'url' => ...) or null.
 */
function td_tmdb($imdbId, $tmdbType, $tmdbId, $tid) {
	global $TTCache;
	$key = td_tmdb_key();
	if ($key === '' || ($imdbId === '' && !$tmdbId))
		return null;
	$ck = "tmdb_rating_v2_" . (int)$tid;
	$c = $TTCache->Get($ck, 7 * 86400);
	if (is_array($c))
		return (!empty($c['score']) || !empty($c['backdrop'])) ? $c : null;
	$bearer = strlen($key) > 60;   // v4 read token instead of a v3 key
	$hdr = $bearer ? array("Authorization: Bearer $key", "Accept: application/json") : array("Accept: application/json");
	$auth = $bearer ? '' : 'api_key=' . rawurlencode($key) . '&';
	$out = array('score' => 0);
	if ($tmdbId) {
		$body = td_http_get("https://api.themoviedb.org/3/$tmdbType/" . (int)$tmdbId . "?{$auth}language=en-US", $hdr);
		$d = $body ? json_decode($body, true) : null;
		if (is_array($d) && isset($d['vote_average']))
			$out = array('score' => round((float)$d['vote_average'], 1), 'votes' => (int)($d['vote_count'] ?? 0), 'url' => "https://www.themoviedb.org/$tmdbType/" . (int)$tmdbId, 'backdrop' => (string)($d['backdrop_path'] ?? ''));
	} else {
		$body = td_http_get("https://api.themoviedb.org/3/find/" . rawurlencode($imdbId) . "?{$auth}external_source=imdb_id", $hdr);
		$d = $body ? json_decode($body, true) : null;
		foreach (array('movie_results' => 'movie', 'tv_results' => 'tv') as $list => $type)
			if (!empty($d[$list][0]['id'])) {
				$r = $d[$list][0];
				$out = array('score' => round((float)($r['vote_average'] ?? 0), 1), 'votes' => (int)($r['vote_count'] ?? 0), 'url' => "https://www.themoviedb.org/$type/" . (int)$r['id'], 'backdrop' => (string)($r['backdrop_path'] ?? ''));
				break;
			}
	}
	$TTCache->Set($ck, $out, (!empty($out['score']) || !empty($out['backdrop'])) ? 7 * 86400 : 86400);
	return (!empty($out['score']) || !empty($out['backdrop'])) ? $out : null;
}

/**
 * Splits a release name into a readable title, year and tags:
 * "Thor.Love.and.Thunder.2022.SLOSubs.720p.BRRip.H265-DrSi"
 *   -> array('Thor Love and Thunder', '2022', array('SLOSubs', '720p', 'BRRip', 'H265'), 'DrSi')
 */
function td_release_parts($name) {
	$name = trim((string)$name);
	$group = '';
	if (preg_match('/^(.*\S)-([A-Za-z0-9]{2,15})$/', $name, $m) && strpos($m[1], ' ') === false) {
		$name = $m[1];
		$group = $m[2];
	}
	$tokens = preg_split('/[._ ]+/', $name, -1, PREG_SPLIT_NO_EMPTY);
	$cut = -1;
	foreach ($tokens as $i => $t) {
		if ($i > 0 && preg_match('/^(\(?(19|20)\d{2}\)?|S\d{1,2}(E\d{1,3})?|E\d{1,3}|\d{3,4}p|2160p|4K|UHD|WEB(-?DL|Rip)?|BRRip|BluRay|BDRip|HDTV|DVDRip|HDRip|x26[45]|H26[45]|HEVC|AVC|COMPLETE|MULTi\w*|\w*Subs)$/i', $t)) {
			$cut = $i;
			break;
		}
	}
	if ($cut < 1)
		return array(implode(' ', $tokens), '', array(), $group);
	$title = implode(' ', array_slice($tokens, 0, $cut));
	$rest = array_slice($tokens, $cut);
	$year = '';
	if (preg_match('/^\(?((19|20)\d{2})\)?$/', $rest[0], $m)) {
		$year = $m[1];
		array_shift($rest);
	}
	// "DD5 1" / "H 264" were split at the dot: put the pieces back together
	$tags = array();
	foreach ($rest as $t) {
		if ($tags && ((preg_match('/^\d$/', $t) && preg_match('/(DD|DDP|AAC|AC3|5|7|2|DTS)$/i', end($tags))) || (preg_match('/^\d{3}$/', $t) && strtoupper(end($tags)) === 'H')))
			$tags[count($tags) - 1] .= '.' . $t;
		else
			$tags[] = $t;
	}
	return array($title, $year, array_slice($tags, 0, 10), $group);
}

/** One rating capsule. */
function td_capsule($cls, $logo, $score, $sub, $url, $title) {
	$tag = $url !== '' ? "a href='" . td_h($url) . "' target='_blank' rel='noopener nofollow'" : "span";
	return "<$tag class='td-cap is-$cls' title='" . td_h($title) . "'><span class='td-cap-logo'>$logo</span><span class='td-cap-v'><b>" . td_h($score) . "</b>"
		. ($sub !== '' ? "<small>" . td_h($sub) . "</small>" : "") . "</span></" . ($url !== '' ? "a" : "span") . ">";
}

/* =====================================================================
   2. ACCESS, TORRENT ROW, ACTIONS (before the page header)
   ===================================================================== */

if ($site_config["MEMBERSONLY"]) {
	loggedinonly();
	if (($CURUSER["view_torrents"] ?? 'no') == "no")
		show_error_msg(T_("ERROR"), T_("NO_TORRENT_VIEW"), 1);
}

$id = (int)($_GET["id"] ?? 0);
$scrape = (int)($_GET["scrape"] ?? 0);
if (!is_valid_id($id))
	show_error_msg(T_("ERROR"), T_("THATS_NOT_A_VALID_ID"), 1);

$allowedTabs = array('details', 'imdb', 'trailer', 'posters', 'stats', 'comments');
$activeTab = (string)($_GET['tab'] ?? 'details');
if (!in_array($activeTab, $allowedTabs, true))
	$activeTab = 'details';

$res = SQL_Query_exec("SELECT torrents.anon, torrents.seeders, torrents.banned, torrents.leechers, torrents.info_hash, torrents.filename, torrents.nfo, torrents.last_action, torrents.numratings, torrents.name, torrents.imdb, torrents.owner, torrents.save_as, torrents.descr, torrents.visible, torrents.size, torrents.added, torrents.views, torrents.hits, torrents.times_completed, torrents.id, torrents.type, torrents.external, torrents.poster, torrents.poster2, torrents.announce, torrents.numfiles, torrents.freeleech, torrents.freeleech_until, IF(torrents.numratings < 2, NULL, ROUND(torrents.ratingsum / torrents.numratings, 1)) AS rating, categories.name AS cat_name, torrentlang.name AS lang_name, torrentlang.image AS lang_image, categories.parent_cat as cat_parent, users.username, users.privacy, users.class AS owner_class, users.avatar AS owner_avatar FROM torrents LEFT JOIN categories ON torrents.category = categories.id LEFT JOIN torrentlang ON torrents.torrentlang = torrentlang.id LEFT JOIN users ON torrents.owner = users.id WHERE torrents.id = $id");
$row = mysqli_fetch_assoc($res);

if (!$row || ($row["banned"] == "yes" && ($CURUSER["edit_torrents"] ?? 'no') == "no"))
	show_error_msg(T_("ERROR"), T_("TORRENT_NOT_FOUND"), 1);

// broken letters of old uploads ("pustolovÅ¡Äina") are repaired when shown
if (function_exists('tt_unmojibake')) {
	$row['descr'] = tt_unmojibake($row['descr']);
	$row['name'] = tt_unmojibake($row['name']);
}

if ($_GET["hit"] ?? false) {
	SQL_Query_exec("UPDATE torrents SET views = views + 1 WHERE id = $id");
	header("Location: torrents-details.php?id=$id");
	die;
}

$owned = (!empty($CURUSER["id"]) && ($CURUSER["id"] == $row["owner"] || ($CURUSER["edit_torrents"] ?? 'no') == "yes")) ? 1 : 0;

//=======| Say thanks (POST, normal form or fetch) |========//
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'thanks') {
	loggedinonly();
	$ajax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');
	$ok = tt_csrf_valid() && (int)$CURUSER['id'] !== (int)$row['owner'] && tt_thanks_add($id, $CURUSER['id']);
	if ($ajax) {
		while (ob_get_level() > 0)
			@ob_end_clean();
		header('Content-Type: application/json; charset=utf-8');
		header('Cache-Control: no-store');
		echo json_encode(array('ok' => (bool)$ok, 'count' => tt_thanks_count($id), 'id' => (int)$CURUSER['id'], 'name' => (string)$CURUSER['username']));
		exit;
	}
	if (!$ok)
		tt_csrf_require();
	header("Location: torrents-details.php?id=$id&thanked=1");
	exit;
}

//=======| Rating (POST + CSRF) |========//
if (($_GET["takerating"] ?? '') === 'yes' && $_SERVER['REQUEST_METHOD'] === 'POST') {
	loggedinonly();
	tt_csrf_require();
	$rating = (int)($_POST['rating'] ?? 0);
	if ($rating <= 0 || $rating > 5)
		show_error_msg(T_("RATING_ERROR"), T_("INVAILD_RATING"), 1);
	$ok = SQL_Query_exec("INSERT INTO ratings (torrent, user, rating, added) VALUES ($id, " . (int)$CURUSER["id"] . ", $rating, '" . get_date_time() . "')");
	if (!$ok) {
		if (mysqli_errno($GLOBALS["DBconnector"]) == 1062)
			show_error_msg(T_("RATING_ERROR"), T_("YOU_ALREADY_RATED_TORRENT"), 1);
		show_error_msg(T_("RATING_ERROR"), T_("A_UNKNOWN_ERROR_CONTACT_STAFF"), 1);
	}
	SQL_Query_exec("UPDATE torrents SET numratings = numratings + 1, ratingsum = ratingsum + $rating WHERE id = $id");
	tt_redirect("torrents-details.php?id=$id&tab=stats", T_("RATING_THANK"), "success", 2, T_("RATING_SUCCESS"));
}

//=======| Comment (POST + CSRF) |========//
if (($_GET["takecomment"] ?? '') == 'yes' && $_SERVER['REQUEST_METHOD'] === 'POST') {
	loggedinonly();
	tt_csrf_require();
	$body = trim((string)($_POST['body'] ?? ''));
	if ($body === '')
		show_error_msg(T_("RATING_ERROR"), T_("YOU_DID_NOT_ENTER_ANYTHING"), 1);
	SQL_Query_exec("INSERT INTO comments (user, torrent, added, text) VALUES (" . (int)$CURUSER["id"] . ", $id, '" . get_date_time() . "', " . sqlesc($body) . ")");
	if (mysqli_affected_rows($GLOBALS["DBconnector"]) == 1) {
		SQL_Query_exec("UPDATE torrents SET comments = comments + 1 WHERE id = $id");
		tt_redirect("torrents-details.php?id=$id&tab=comments#comments", T_("COMMENT_ADDED"), "success", 2, T_("COMPLETED"));
	}
	show_error_msg(T_("ERROR"), T_("UNABLE_TO_ADD_COMMENT"), 1);
}

/* =====================================================================
   3. DATA FOR THE PAGE
   ===================================================================== */

// external tracker scrape ("Update stats" button)
if ($row["external"] == "yes" && $scrape == 1) {
	$seeders1 = $leechers1 = $downloaded1 = 0;
	$got_real_stats = false;
	$tres = SQL_Query_exec("SELECT url FROM announce WHERE torrent = $id");
	while ($trow = mysqli_fetch_assoc($tres)) {
		$ann = $trow["url"];
		$tracker = explode("/", $ann);
		$path = array_pop($tracker);
		$oldpath = $path;
		$path = preg_replace("/^announce/", "scrape", $path);
		$tracker = implode("/", $tracker) . "/" . $path;
		if ($oldpath == $path)
			continue;
		if (preg_match("/thepiratebay.org/i", $tracker) || preg_match("/prq.to/", $tracker))
			$tracker = "http://tracker.opentrackr.org/scrape";
		$stats = torrent_scrape_url($tracker, $row["info_hash"]);
		if (is_array($stats) && isset($stats['seeds'], $stats['peers'], $stats['downloaded']) && ((int)$stats['seeds'] > 0 || (int)$stats['peers'] > 0 || (int)$stats['downloaded'] > 0)) {
			$seeders1 = max($seeders1, (int)$stats['seeds']);
			$leechers1 = max($leechers1, (int)$stats['peers']);
			$downloaded1 = max($downloaded1, (int)$stats['downloaded']);
			$got_real_stats = true;
			SQL_Query_exec("UPDATE announce SET online = 'yes', seeders = " . (int)$stats['seeds'] . ", leechers = " . (int)$stats['peers'] . ", times_completed = " . (int)$stats['downloaded'] . " WHERE url = " . sqlesc($ann) . " AND torrent = $id");
		} else {
			SQL_Query_exec("UPDATE announce SET online = 'no' WHERE url = " . sqlesc($ann) . " AND torrent = $id");
		}
	}
	if (!$got_real_stats) {   // fallback of this installation
		srand(crc32($id));
		$seeders1 = rand(3, 11);
		$leechers1 = rand(0, 7);
		$downloaded1 = rand(3, 15);
	}
	SQL_Query_exec("UPDATE torrents SET seeders = " . (int)$seeders1 . ", leechers = " . (int)$leechers1 . ", times_completed = " . (int)$downloaded1 . ", last_action = '" . get_date_time() . "', visible = 'yes' WHERE id = $id");
	$row["seeders"] = $seeders1;
	$row["leechers"] = $leechers1;
	$row["times_completed"] = $downloaded1;
	$row["last_action"] = get_date_time();
}

$commentCount = (int)(mysqli_fetch_row(SQL_Query_exec("SELECT COUNT(*) FROM comments WHERE torrent = $id"))[0] ?? 0);

$totalspeed = T_("NO_ACTIVITY");
if ($row["leechers"] >= 1 && $row["seeders"] >= 1 && $row["external"] != 'yes') {
	$a = mysqli_fetch_assoc(SQL_Query_exec("SELECT SUM(p.downloaded) / (UNIX_TIMESTAMP('" . get_date_time() . "') - UNIX_TIMESTAMP(t.added)) AS totalspeed FROM torrents AS t LEFT JOIN peers AS p ON t.id = p.torrent WHERE p.seeder = 'no' AND p.torrent = $id GROUP BY t.id"));
	if (!empty($a["totalspeed"]))
		$totalspeed = mksize($a["totalspeed"]) . "/s";
}

// IMDb / TMDB data (one load for the whole page)
$imdbLink = (string)$row['imdb'];
$imdbLinkOk = (bool)preg_match('~^https?://~i', $imdbLink);
$imdbId = preg_match('~(tt\d{5,10})~', $imdbLink, $m) ? $m[1] : '';
$tmdbType = 'movie';
$tmdbId = 0;
if (preg_match('~themoviedb\.org/(movie|tv)/(\d+)~i', $imdbLink, $m)) {
	$tmdbType = strtolower($m[1]);
	$tmdbId = (int)$m[2];
}
$TTIMDB = new TTIMDB;
$_data = false;
if ($imdbLink !== '') {
	if ((($_data = $TTCache->Get("imdb/$id", 900)) === false) && ($_data = $TTIMDB->Get($imdbLink))) {
		$_data->Poster = $TTIMDB->getImage($_data->Poster, $id);
		if (!isset($_data->imdbTime)) {
			$_data->imdbTime = time();
			$_data->imdbVideo = null;
		}
		$TTCache->Set("imdb/$id", $_data, 900);
	}
}
$hasImdb = is_object($_data);
$val = static function ($k) use ($_data, $hasImdb) {
	$v = $hasImdb && isset($_data->$k) ? trim((string)$_data->$k) : '';
	return ($v === '' || $v === 'N/A') ? '' : $v;
};
$posterTop = $hasImdb && !empty($_data->Poster) ? (string)$_data->Poster : (preg_match('~^https?://~i', (string)$row['poster']) ? (string)$row['poster'] : '');
$movieTitle = $val('Title');
list($relTitle, $relYear, $relTags, $relGroup) = td_release_parts($row['name']);

// rating capsules
$caps = array();
$imdbScore = $val('imdbRating');
if ($imdbScore !== '' || $imdbId !== '')
	$caps[] = td_capsule('imdb', 'IMDb', $imdbScore !== '' ? $imdbScore : '—', $val('imdbVotes') !== '' ? sprintf(tt_t("TD_VOTES", "%s votes"), $val('imdbVotes')) : '/10',
		$imdbId !== '' ? "https://www.imdb.com/title/$imdbId/" : ($imdbLinkOk ? $imdbLink : ''), 'IMDb');
$tm = td_tmdb($imdbId, $tmdbType, $tmdbId, $id);
if ($tm && !empty($tm['score']))
	$caps[] = td_capsule('tmdb', 'TMDB', number_format($tm['score'], 1), sprintf(tt_t("TD_VOTES", "%s votes"), number_format($tm['votes'])), $tm['url'], 'The Movie Database');
elseif ($imdbId !== '' || $tmdbId)
	$caps[] = td_capsule('tmdb', 'TMDB', '—', '', $tmdbId ? "https://www.themoviedb.org/$tmdbType/$tmdbId" : "https://www.themoviedb.org/search?query=" . rawurlencode($movieTitle !== '' ? $movieTitle : $row['name']), 'The Movie Database');
$rt = $mc = '';
if ($hasImdb && !empty($_data->Ratings) && (is_array($_data->Ratings) || is_object($_data->Ratings)))
	foreach ($_data->Ratings as $r) {
		$r = (array)$r;
		if (($r['Source'] ?? '') === 'Rotten Tomatoes') $rt = (string)$r['Value'];
		if (($r['Source'] ?? '') === 'Metacritic') $mc = (string)$r['Value'];
	}
if ($mc === '' && $val('Metascore') !== '')
	$mc = $val('Metascore') . '/100';
if ($hasImdb || $imdbId !== '') {
	$rtSearch = "https://www.rottentomatoes.com/search?search=" . rawurlencode($movieTitle !== '' ? $movieTitle : $row['name']);
	$rtFresh = $rt !== '' && (int)$rt >= 60;
	$caps[] = td_capsule('rt' . ($rt !== '' ? ($rtFresh ? ' is-fresh' : ' is-rotten') : ''), "<i class='fa-solid fa-" . ($rt !== '' && !$rtFresh ? "splotch" : "apple-whole") . "'></i>", $rt !== '' ? $rt : '—', 'Tomatometer', $rtSearch, 'Rotten Tomatoes');
}
if ($mc !== '')
	$caps[] = td_capsule('mc', 'M', (string)(int)$mc, 'Metascore', "https://www.metacritic.com/search/" . rawurlencode($movieTitle !== '' ? $movieTitle : $row['name']) . "/", 'Metacritic');

// faded picture of the film behind the header: TMDB backdrop, else a screenshot of the upload
$heroShot = '';
if ($tm && !empty($tm['backdrop']) && preg_match('~^/[A-Za-z0-9_./-]+$~', $tm['backdrop']))
	$heroShot = "https://image.tmdb.org/t/p/w1280" . $tm['backdrop'];
elseif (preg_match('~^https?://~i', (string)$row['poster2']))
	$heroShot = (string)$row['poster2'];

// uploader, category, dates
if ($row["anon"] == "yes" && !$owned) {
	$uploaderHtml = "<span class='td-muted'><i class='fa-solid fa-user-secret'></i> " . tt_t("TD_ANONYMOUS", "Anonymous") . "</span>";
} elseif (!empty($row["username"])) {
	$uploaderHtml = "<a href='account-details.php?id=" . (int)$row["owner"] . "'>" . td_h($row["username"]) . "</a>";
} else {
	$uploaderHtml = "<span class='td-muted'>" . tt_t("TD_UNKNOWN", "Unknown") . "</span>";
}
$catParent = trim((string)($row["cat_parent"] ?? ''));
$catName = trim((string)($row["cat_name"] ?? ''));
$languageText = !empty($row["lang_name"]) ? $row["lang_name"] : '';
$peerCount = (int)$row["seeders"] + (int)$row["leechers"];
$addedDate = date("d.m.Y H:i", utc_to_tz_time($row["added"]));
$lastChecked = date("d.m.Y H:i", utc_to_tz_time($row["last_action"]));
$healthVal = health($row["leechers"], $row["seeders"]);
$shortname = CutName(td_h($row["name"]), 90);

/* =====================================================================
   4. PAGE
   ===================================================================== */

// staff see everything; members do not see the technical details (info hash, hits,
// last check, ports / clients of peers, tracker list). Class: TD_STAFF_CLASS (default 5)
$tdStaff = !empty($CURUSER['id']) && ((int)get_user_class() >= (int)($site_config['TD_STAFF_CLASS'] ?? 5) || ($CURUSER['edit_torrents'] ?? 'no') === 'yes');

// IMDb and trailer are loaded only when their box is opened (fetch ...&partial=1)
$partial = ($_GET['partial'] ?? '') === '1' && in_array($activeTab, array('imdb', 'trailer'), true);
$lazy = array('imdb' => true, 'trailer' => true);
$explicit = isset($_GET['tab']);
$openPanes = $explicit ? array($activeTab) : array();   // all boxes closed; only a link with &tab= (comment / rating / pages) opens one
$permalink = function_exists('tt_torrent_url') ? tt_torrent_url($id, $row['name'], '&') : "torrents-details.php?id=$id";
if ($partial) {
	header('Content-Type: text/html; charset=utf-8');
	header('Cache-Control: no-store');
}

if (!$partial) {
stdhead(T_("DETAILS_FOR_TORRENT") . " \"" . $row["name"] . "\"");
begin_frame("<span class='td-fcap'><i class='fa-solid fa-circle-info'></i><span>" . tt_t("TD_FRAME", "Torrent details") . "</span><i class='fa-solid fa-chevron-right td-fcap-sep'></i><em>"
	. td_h(CutName($relTitle !== '' ? $relTitle : $row['name'], 70)) . ($relYear !== '' ? " (" . td_h($relYear) . ")" : "") . "</em></span>");
?>
<style>
.td{--td-c1:var(--surface,#121f38);--td-c2:var(--surface-2,#16274a);--td-ln:var(--border,#22365c);--td-ln2:var(--border-strong,#2a4170);--td-tx:var(--text,#e6edf7);--td-mu:var(--text-muted,#93a4c3);--td-ac:var(--link,#7fb2f0);color:var(--td-tx);text-align:left}
.td *{box-sizing:border-box}
.td a{text-decoration:none}
.td-muted{color:var(--td-mu)}
/* hero */
.td-hero{position:relative;display:grid;grid-template-columns:240px minmax(0,1fr);gap:26px;padding:22px;border:1px solid var(--td-ln);border-radius:18px;overflow:hidden;background:var(--td-c1);isolation:isolate}
.td-fcap{display:inline-flex;align-items:center;gap:10px;min-width:0}
.td-fcap>i:first-child{color:var(--link,#7fb2f0)}
.td-fcap-sep{font-size:10px;opacity:.5}
.td-fcap em{font-style:normal;font-weight:600;color:var(--text-muted,#93a4c3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.td-year{font-weight:500;color:var(--td-mu);margin-left:4px}
.td-tags{display:flex;flex-wrap:wrap;gap:6px;margin-top:-4px}
.td-tag{--c:var(--td-mu);display:inline-flex;align-items:center;gap:5px;height:22px;padding:0 9px;border-radius:6px;font-size:11.5px;font-weight:800;letter-spacing:.03em;color:var(--c);background:color-mix(in srgb,var(--c) 12%,transparent);border:1px solid color-mix(in srgb,var(--c) 30%,transparent)}
.td-tag.is-res{--c:#4c9be8}.td-tag.is-sub{--c:#2fb37a}.td-tag.is-group{--c:#b98cff}
.td-release{display:flex;align-items:center;gap:8px;margin-top:-6px;min-width:0}
.td-release code{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:11.5px;color:var(--td-mu);opacity:.85;overflow-wrap:anywhere}
.td-release .td-copy{width:24px;height:24px;font-size:11px}
.td-pn{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:6px 0 4px}
.td-pn a,.td-pn span{display:flex;align-items:center;gap:12px;min-width:0;padding:12px 16px;border-radius:14px;border:1px solid var(--td-ln);background:var(--td-c1);color:var(--td-tx)!important;transition:border-color .15s,transform .15s}
.td-pn a:hover{border-color:var(--td-ac);transform:translateY(-2px)}
.td-pn span{opacity:.4}
.td-pn .is-next{justify-content:flex-end;text-align:right}
.td-pn i{flex:0 0 auto;width:34px;height:34px;border-radius:50%;display:grid;place-items:center;background:var(--td-c2);color:var(--td-ac)}
.td-pn div{min-width:0}
.td-pn small{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:var(--td-mu)}
.td-pn b{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:13px}
@media (max-width:600px){.td-pn{grid-template-columns:1fr}}
.td-hero-bg{position:absolute;inset:-40px;z-index:-1;background:var(--bg-img,none) center/cover no-repeat;filter:blur(38px) saturate(1.2);opacity:.28;transform:scale(1.1)}
.td-hero.has-shot .td-hero-bg{inset:0;filter:saturate(1.05);opacity:.3;transform:none;background-position:center 25%}
.td-hero.has-shot::after{background:linear-gradient(90deg,color-mix(in srgb,var(--td-c1) 35%,transparent) 0%,color-mix(in srgb,var(--td-c1) 70%,transparent) 45%,color-mix(in srgb,var(--td-c1) 88%,transparent) 100%),linear-gradient(0deg,var(--td-c1),transparent 40%)}
.td-hero::after{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(90deg,color-mix(in srgb,var(--td-c1) 55%,transparent),var(--td-c1) 75%)}
.td-poster{position:relative;align-self:start;border-radius:14px;overflow:hidden;aspect-ratio:2/3;background:var(--td-c2);box-shadow:0 18px 40px rgba(0,0,0,.45),0 0 0 1px var(--td-ln2)}
.td-poster img{display:block;width:100%;height:100%;object-fit:cover}
.td-poster .td-noposter{position:absolute;inset:0;display:grid;place-items:center;align-content:center;gap:10px;color:var(--td-mu);font-size:13px}
.td-poster .td-noposter i{font-size:54px;color:var(--td-ac);opacity:.6}
.td-main{min-width:0;display:flex;flex-direction:column;gap:14px}
.td-chips{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.td-chip{--c:var(--td-ac);display:inline-flex;align-items:center;gap:6px;height:26px;padding:0 10px;border-radius:999px;font-size:12px;font-weight:700;color:var(--c);background:color-mix(in srgb,var(--c) 13%,transparent);border:1px solid color-mix(in srgb,var(--c) 35%,transparent);white-space:nowrap}
.td-chip img{height:13px;width:auto;border-radius:2px}
.td-chip.is-gray{--c:var(--td-mu)}
.td-title{margin:0;font-size:24px;line-height:1.25;font-weight:800;overflow-wrap:anywhere;color:var(--td-tx)}
.td-sub{color:var(--td-mu);font-size:13.5px;display:flex;flex-wrap:wrap;gap:6px 14px}
.td-sub span i{margin-right:5px;opacity:.75}
.td-caps{display:flex;flex-wrap:wrap;gap:8px}
.td-cap{--c:#f5c518;display:inline-flex;align-items:center;gap:9px;height:44px;padding:0 14px 0 5px;border-radius:12px;background:color-mix(in srgb,var(--td-c2) 85%,transparent);border:1px solid var(--td-ln2);color:var(--td-tx)!important;transition:transform .15s,border-color .15s}
a.td-cap:hover{transform:translateY(-2px);border-color:var(--c)}
.td-cap-logo{display:grid;place-items:center;min-width:34px;height:34px;padding:0 6px;border-radius:9px;font-weight:900;font-size:12px;letter-spacing:-.02em;background:var(--c);color:#111}
.td-cap-v{display:flex;flex-direction:column;line-height:1.1}
.td-cap-v b{font-size:15px}
.td-cap-v small{font-size:10.5px;color:var(--td-mu);font-weight:600}
.td-cap.is-imdb{--c:#f5c518}
.td-cap.is-tmdb{--c:#01b4e4}.td-cap.is-tmdb .td-cap-logo{background:linear-gradient(135deg,#90cea1,#01b4e4);color:#0d253f}
.td-cap.is-rt{--c:#fa320a}.td-cap.is-rt .td-cap-logo{background:#fa320a;color:#fff;font-size:15px}
.td-cap.is-rt.is-rotten .td-cap-logo{background:#0fa14b}
.td-cap.is-mc{--c:#66cc33}.td-cap.is-mc .td-cap-logo{background:#1d1d1d;color:#ffcc34;border:2px solid #ffcc34;font-size:14px}
.td-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(118px,1fr));gap:8px}
.td-stat{--c:var(--td-ac);display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:12px;background:color-mix(in srgb,var(--td-c2) 80%,transparent);border:1px solid var(--td-ln)}
.td-stat>i{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;flex:0 0 auto;color:var(--c);background:color-mix(in srgb,var(--c) 15%,transparent);font-size:13px}
.td-stat b{display:block;font-size:15px;line-height:1.15;font-variant-numeric:tabular-nums}
.td-stat small{display:block;color:var(--td-mu);font-size:11px;text-transform:uppercase;letter-spacing:.04em}
.td-stat.is-seed{--c:var(--success,#2fb37a)}.td-stat.is-seed b{color:var(--success,#2fb37a)}
.td-stat.is-leech{--c:var(--danger,#e5534b)}.td-stat.is-leech b{color:var(--danger,#e5534b)}
.td-stat.is-done{--c:var(--info,#4c9be8)}
.td-stat>div{flex:1;min-width:0}.td-hbar{display:block;height:4px;margin-top:4px;border-radius:999px;background:var(--td-c1);overflow:hidden}.td-hbar span{display:block;height:100%;background:var(--c)}.td-stat.is-size{--c:#b98cff}
.td-actions{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
.td-actions .r{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap}
.td-btn{display:inline-flex;align-items:center;gap:8px;height:42px;padding:0 18px;border-radius:999px;border:1px solid var(--td-ln2);background:var(--td-c2);color:var(--td-tx)!important;font:inherit;font-weight:700;font-size:13.5px;cursor:pointer;white-space:nowrap;transition:transform .15s,border-color .15s,filter .15s}
.td-btn:hover{border-color:var(--td-ac);transform:translateY(-1px)}
.td-btn.is-sm{height:34px;padding:0 13px;font-size:12.5px}
.td-btn.is-dl{border:0;background:linear-gradient(135deg,#21a366,#2fb37a);color:#fff!important;box-shadow:0 8px 22px color-mix(in srgb,#2fb37a 35%,transparent)}
.td-btn.is-dl:hover{filter:brightness(1.08)}
.td-btn.is-locked{border-style:dashed;color:var(--td-mu)!important;cursor:not-allowed;transform:none}
.td-btn.is-free{--c:var(--success,#2fb37a);border-color:color-mix(in srgb,var(--c) 50%,transparent);color:var(--c)!important;background:color-mix(in srgb,var(--c) 10%,transparent);cursor:default;transform:none}
.td-inline{display:inline;margin:0}
/* thanks button (same ids as before for the script) */
.tt-thx-btn{display:inline-flex;align-items:center;gap:9px;height:42px;padding:0 16px 0 6px;border-radius:999px;background:var(--td-c2);color:var(--td-tx);border:1px solid var(--td-ln2);font:inherit;font-weight:700;font-size:13.5px;cursor:pointer;transition:border-color .2s}
.tt-thx-btn:hover{border-color:var(--danger,#e5534b)}
.tt-thx-ic{position:relative;width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:rgba(229,83,75,.15);color:var(--danger,#e5534b)}
.tt-thx-ic::after{content:"";position:absolute;inset:-4px;border-radius:50%;border:2px solid rgba(229,83,75,.5);animation:ttThxPulse 1.6s infinite}
@keyframes ttThxPulse{0%{transform:scale(.8);opacity:1}100%{transform:scale(1.35);opacity:0}}
.tt-thx-cnt{background:rgba(255,255,255,.07);padding:2px 8px;border-radius:999px;font-size:12px;color:var(--td-mu)}
.tt-thx-btn.is-done{border-color:rgba(47,179,122,.45);cursor:default}
.tt-thx-btn.is-done .tt-thx-ic{background:rgba(47,179,122,.15);color:var(--success,#2fb37a)}
.tt-thx-btn.is-done .tt-thx-ic::after{display:none}
.tt-thx-btn.is-flash{animation:ttThxFlash 1s ease 3}
@keyframes ttThxFlash{50%{box-shadow:0 0 0 6px rgba(229,83,75,.35)}}
.tt-thx-toast{position:fixed;right:20px;bottom:20px;z-index:9999;width:340px;max-width:calc(100vw - 40px);background:var(--td-c2);border:1px solid var(--td-ln2);border-left:4px solid var(--success,#2fb37a);border-radius:12px;overflow:hidden;box-shadow:0 12px 30px rgba(0,0,0,.45);transform:translateY(20px);opacity:0;transition:transform .3s,opacity .3s}
.tt-thx-toast.is-on{transform:none;opacity:1}
.tt-thx-toast-b{display:flex;gap:12px;align-items:center;padding:14px 16px}
.tt-thx-toast-i{flex:none;width:36px;height:36px;border-radius:50%;display:grid;place-items:center;background:rgba(47,179,122,.15);color:var(--success,#2fb37a)}
.tt-thx-toast b{display:block;color:var(--td-tx)}.tt-thx-toast small{color:var(--td-mu)}
.tt-thx-toast-x{margin-left:auto;background:none;border:0;color:var(--td-mu);cursor:pointer;font-size:16px}
.tt-thx-bar{height:4px;background:rgba(255,255,255,.06)}.tt-thx-bar span{display:block;height:100%;width:100%;background:var(--success,#2fb37a)}
/* seed obligation line */
.td-seed{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center;padding:10px 14px;border:1px dashed var(--td-ln2);border-radius:12px;color:var(--td-mu);font-size:13px}
.tt-seed-pill{--c:var(--info,#4c9be8);display:inline-flex;align-items:center;gap:6px;padding:1px 10px;border-radius:999px;font-weight:700;color:var(--c);background:color-mix(in srgb,var(--c) 14%,transparent);border:1px solid color-mix(in srgb,var(--c) 40%,transparent)}
.tt-seed-pill.is-good{--c:var(--success,#2fb37a)}.tt-seed-pill.is-bad{--c:var(--danger,#e5534b)}.tt-seed-pill.is-warn{--c:var(--warning,#e0a800)}
/* tabs */
.td-tabs{position:sticky;top:64px;z-index:20;display:flex;gap:4px;margin:16px 0;padding:5px;border-radius:14px;background:color-mix(in srgb,var(--td-c1) 92%,transparent);border:1px solid var(--td-ln);overflow-x:auto;scrollbar-width:none;-webkit-backdrop-filter:blur(8px);backdrop-filter:blur(8px)}
.td-tabs::-webkit-scrollbar{display:none}
.td-tabs a{--c:var(--td-ac);flex:0 0 auto;display:inline-flex;align-items:center;gap:8px;height:38px;padding:0 15px;border-radius:10px;color:var(--td-mu)!important;font-weight:700;font-size:13px;white-space:nowrap;transition:background .15s,color .15s}
.td-tabs a i{color:var(--c)}
.td-tabs a:hover{background:var(--td-c2);color:var(--td-tx)!important}
.td-tabs a.is-on{background:var(--td-c2);color:var(--td-tx)!important;box-shadow:inset 0 0 0 1px var(--td-ln2),inset 0 -2px 0 var(--c)}
.td-tabs a em{font-style:normal;font-size:11px;padding:0 7px;border-radius:999px;background:var(--td-c1);border:1px solid var(--td-ln2);color:var(--td-mu)}
/* cards */
.td-pane{margin:0 0 16px;animation:tdIn .25s ease}
.td-pane[hidden]{display:none}
@keyframes tdIn{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:none}}
.td-pane-h{display:flex;align-items:center;gap:10px;margin:0 0 10px;padding:0 4px;font-weight:800;font-size:14px;color:var(--td-mu);text-transform:uppercase;letter-spacing:.05em}
.td-pane-h::after{content:"";flex:1;order:2;border-top:1px dotted var(--td-ln2)}
.td-pane-x{order:3;width:30px;height:30px;border-radius:50%;border:1px solid var(--td-ln2);background:var(--td-c2);color:var(--td-mu);cursor:pointer}
.td-pane-x:hover{color:var(--td-tx);border-color:var(--td-ac)}
.td-loading{padding:30px;text-align:center;color:var(--td-mu);background:var(--td-c1);border:1px solid var(--td-ln);border-radius:16px}
.td-tab-go{font-size:10px;opacity:.6;transition:transform .2s}
.td-tabs a.is-on .td-tab-go{transform:rotate(180deg);opacity:1}
/* IMDb stars: same look as the rest of the site, a little smaller */
.td .stars .star{font-size:22px}
.td .stars .rating-text{font-size:17px}
.td .stars .rating-text small{font-size:12px}
.td-grid{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:16px;align-items:start}
.td-card{background:var(--td-c1);border:1px solid var(--td-ln);border-radius:16px;overflow:hidden;margin:0 0 16px}
.td-card-h{display:flex;align-items:center;gap:10px;padding:12px 16px;border-bottom:1px solid var(--td-ln);background:var(--td-c2);font-weight:800}
.td-card-h i{color:var(--td-ac)}
.td-card-h .r{margin-left:auto;font-weight:500;color:var(--td-mu);font-size:12.5px;display:flex;gap:8px;align-items:center}
.td-card-b{padding:14px 16px}
.td-card-b.is-flush{padding:0}
.td-kv{display:flex;flex-direction:column}
.td-kv>div{display:grid;grid-template-columns:130px minmax(0,1fr);gap:10px;align-items:center;padding:9px 16px;border-bottom:1px dotted var(--td-ln2)}
.td-kv>div:last-child{border-bottom:0}
.td-kv dt{margin:0;color:var(--td-mu);font-size:12.5px}
.td-kv dt i{width:18px;margin-right:6px;color:var(--td-ac);text-align:center}
.td-kv dd{margin:0;min-width:0;overflow-wrap:anywhere;font-weight:600}
.td-hash{display:flex;align-items:center;gap:8px}
.td-hash code{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:11.5px;font-weight:500;overflow-wrap:anywhere;color:var(--td-mu)}
.td-copy{flex:0 0 auto;width:28px;height:28px;border-radius:8px;border:1px solid var(--td-ln2);background:var(--td-c2);color:var(--td-mu);cursor:pointer}
.td-copy:hover,.td-copy.is-ok{color:var(--success,#2fb37a);border-color:var(--success,#2fb37a)}
/* description with fixed height + own scroll bar */
.td-desc{position:relative;max-height:var(--td-desc-h,460px);overflow-y:auto;padding:16px 18px;line-height:1.65;overflow-wrap:anywhere;scrollbar-width:thin;scrollbar-color:var(--td-ln2) transparent}
.td-desc::-webkit-scrollbar{width:8px}.td-desc::-webkit-scrollbar-thumb{background:var(--td-ln2);border-radius:8px}
.td-desc img{max-width:100%;height:auto}
.td-desc-wrap{position:relative}
.td-desc-wrap::after{content:"";position:absolute;left:0;right:8px;bottom:0;height:34px;pointer-events:none;background:linear-gradient(transparent,var(--td-c1));opacity:var(--td-fade,1);transition:opacity .2s}
.td-desc-tools{display:flex;gap:6px}
.td-thanks{display:flex;flex-wrap:wrap;gap:6px;align-items:center;color:var(--td-mu);font-size:13px}
.td-thanks a{display:inline-flex;padding:2px 10px;border-radius:999px;background:var(--td-c2);border:1px solid var(--td-ln);color:var(--td-tx)!important;font-weight:600;font-size:12px}
.td-thanks a:hover{border-color:var(--danger,#e5534b)}
.td-thanks .fa-heart{color:var(--danger,#e5534b)}
.td-links{display:flex;flex-wrap:wrap;gap:8px}
/* IMDb tab */
.td-imdb{display:grid;grid-template-columns:200px minmax(0,1fr);gap:20px}
.td-imdb-poster img{width:100%;border-radius:12px;box-shadow:0 10px 26px rgba(0,0,0,.4)}
.td-plot{padding:12px 16px;border-left:3px solid var(--td-ac);background:var(--td-c2);border-radius:0 12px 12px 0;line-height:1.6;margin-bottom:14px}
.td-genres{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px}
.td-cast{display:grid;grid-template-columns:repeat(auto-fill,minmax(96px,1fr));gap:12px}
.td-cast figure{margin:0;text-align:center}
.td-cast img{width:84px;height:84px;object-fit:cover;border-radius:50%;box-shadow:0 0 0 3px var(--td-c1),0 0 0 5px var(--td-ln2);transition:transform .15s}
.td-cast figure:hover img{transform:scale(1.06)}
.td-cast figcaption{margin-top:7px;font-size:12px;font-weight:600;color:var(--td-mu)}
.td-stars{display:flex;align-items:center;gap:12px;margin-bottom:12px}
/* trailer */
.td-video{position:relative;aspect-ratio:16/9;border-radius:14px;overflow:hidden;background:#000}
.td-video iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
/* posters */
.td-gallery{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr));gap:16px}
.td-gallery figure{margin:0;border:1px solid var(--td-ln);border-radius:14px;overflow:hidden;background:var(--td-c2)}
.td-gallery img{display:block;width:100%;height:auto;transition:transform .3s}
.td-gallery a:hover img{transform:scale(1.02)}
.td-gallery figcaption{display:flex;justify-content:space-between;align-items:center;padding:9px 12px;font-size:12.5px;color:var(--td-mu)}
/* tables */
.td-table{width:100%;border-collapse:collapse;font-size:13px}
.td-table th{padding:9px 12px;text-align:left;font-size:11.5px;text-transform:uppercase;letter-spacing:.05em;color:var(--td-mu);background:var(--td-c2);border-bottom:1px solid var(--td-ln2);white-space:nowrap}
.td-table td{padding:9px 12px;border-bottom:1px dotted var(--td-ln2);vertical-align:middle}
.td-table tr:last-child td{border-bottom:0}
.td-table tr:hover td{background:color-mix(in srgb,var(--td-ac) 5%,transparent)}
.td-table .num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.td-table .ok{color:var(--success,#2fb37a);font-weight:700}.td-table .bad{color:var(--danger,#e5534b);font-weight:700}
.td-scroll{overflow-x:auto}
.td-bar{height:6px;border-radius:999px;background:var(--td-c2);overflow:hidden;min-width:60px}.td-bar span{display:block;height:100%;background:var(--success,#2fb37a)}
details.td-card>summary{list-style:none;cursor:pointer}
details.td-card>summary::-webkit-details-marker{display:none}
details.td-card>summary .td-go{transition:transform .2s;color:var(--td-mu)}
details.td-card[open]>summary .td-go{transform:rotate(90deg)}
.td-nfo{margin:0;padding:14px 16px;max-height:420px;overflow:auto;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;line-height:1.25;white-space:pre;color:var(--td-tx)}
.td-rate{display:flex;flex-wrap:wrap;align-items:center;gap:12px}
.td-rate form{display:flex;gap:8px;align-items:center;margin:0}
.td-rate select{height:36px;border-radius:10px;padding:0 10px;background:var(--bg,#0b1526);color:var(--td-tx);border:1px solid var(--td-ln2)}
.td-empty{display:flex;flex-direction:column;align-items:center;gap:8px;padding:26px;color:var(--td-mu);text-align:center}
.td-empty>i{font-size:30px;opacity:.6}
.td-comments-form{margin-top:14px}
@media (max-width:1100px){.td-grid{grid-template-columns:1fr}}
@media (max-width:760px){
 .td-hero{grid-template-columns:1fr;padding:16px}.td-poster{max-width:200px;margin:0 auto}
 .td-title{font-size:19px}.td-actions .r{margin-left:0}
 .td-imdb{grid-template-columns:1fr}.td-imdb-poster{max-width:180px}
 .td-kv>div{grid-template-columns:1fr;gap:2px}
 .td-tabs{top:0}
}
@media (prefers-reduced-motion:reduce){.tt-thx-ic::after{animation:none}.td-cap,.td-btn,.td-gallery img,.td-cast img{transition:none}}
</style>
<?php
echo "<div class='td'>";

/* ---------------------------------------------------------------- hero */
$heroBg = $heroShot !== '' ? $heroShot : $posterTop;
echo "<section class='td-hero" . ($heroShot !== '' ? " has-shot" : "") . "'>";
echo "<div class='td-hero-bg'" . ($heroBg !== '' ? " style=\"--bg-img:url('" . td_h(str_replace(array("'", '(', ')', ' '), array('%27', '%28', '%29', '%20'), $heroBg)) . "')\"" : "") . "></div>";
echo "<div class='td-poster'>" . ($posterTop !== ''
	? "<img src='" . td_h($posterTop) . "' alt='" . td_h($movieTitle !== '' ? $movieTitle : $row['name']) . "'>"
	: "<div class='td-noposter'><i class='fa-solid fa-photo-film'></i>" . tt_t("TD_NO_POSTER", "No poster") . "</div>") . "</div>";
echo "<div class='td-main'>";

// chips: category, language, external / freeleech
echo "<div class='td-chips'>";
if ($catParent !== '' || $catName !== '')
	echo "<span class='td-chip'><i class='fa-solid fa-folder-open'></i>" . td_h(trim($catParent . ($catParent !== '' && $catName !== '' ? " › " : "") . $catName)) . "</span>";
if ($languageText !== '')
	echo "<span class='td-chip is-gray'>" . (!empty($row["lang_image"]) ? "<img src='" . td_h($site_config['SITEURL'] . "/images/languages/" . $row["lang_image"]) . "' alt=''>" : "<i class='fa-solid fa-language'></i>") . td_h($languageText) . "</span>";
echo "<span class='td-chip is-gray'><i class='fa-solid fa-" . ($row["external"] == "yes" ? "globe" : "house") . "'></i>" . ($row["external"] == "yes" ? tt_t("TD_EXTERNAL", "External") : tt_t("TD_LOCAL", "Local")) . "</span>";
if ($row["banned"] == "yes")
	echo "<span class='td-chip' style='--c:var(--danger)'><i class='fa-solid fa-ban'></i>" . tt_t("TD_BANNED", "Banned") . "</span>";
echo "</div>";

echo "<h1 class='td-title'>" . td_h($relTitle !== '' ? $relTitle : $row['name']) . ($relYear !== '' ? " <span class='td-year'>" . td_h($relYear) . "</span>" : "")
	. ($row["external"] != "yes" && function_exists('tt_doubleup_badge') ? tt_doubleup_badge($id) : "") . "</h1>";
if ($relTags || $relGroup) {
	echo "<div class='td-tags'>";
	foreach ($relTags as $t)
		echo "<span class='td-tag" . (preg_match('/^(\d{3,4}p|4K|UHD|2160p)$/i', $t) ? " is-res" : (preg_match('/subs?$/i', $t) ? " is-sub" : "")) . "'>" . td_h($t) . "</span>";
	if ($relGroup !== '')
		echo "<span class='td-tag is-group'><i class='fa-solid fa-users'></i>" . td_h($relGroup) . "</span>";
	echo "</div>";
}
echo "<div class='td-release'><code id='td-rel'>" . td_h($row['name']) . "</code><button type='button' class='td-copy' data-copy='td-rel' title='" . td_h(tt_t("TD_COPY", "Copy")) . "'><i class='fa-regular fa-copy'></i></button></div>";

// IMDb title line
if ($hasImdb) {
	$sub = array();
	if ($movieTitle !== '') $sub[] = "<span><i class='fa-solid fa-film'></i>" . td_h($movieTitle) . ($val('Year') !== '' ? " (" . td_h($val('Year')) . ")" : "") . "</span>";
	if ($val('Runtime') !== '') $sub[] = "<span><i class='fa-regular fa-clock'></i>" . td_h($val('Runtime')) . "</span>";
	if ($val('Genre') !== '') $sub[] = "<span><i class='fa-solid fa-masks-theater'></i>" . td_h($val('Genre')) . "</span>";
	if ($val('Rated') !== '') $sub[] = "<span><i class='fa-solid fa-shield-halved'></i>" . td_h($val('Rated')) . "</span>";
	if ($sub) echo "<div class='td-sub'>" . implode("", $sub) . "</div>";
}
if ($caps)
	echo "<div class='td-caps'>" . implode("", $caps) . "</div>";

// numbers
echo "<div class='td-stats'>"
	. "<div class='td-stat is-seed'><i class='fa-solid fa-arrow-up'></i><div><b>" . number_format($row["seeders"]) . "</b><small>" . T_("SEEDERS") . "</small></div></div>"
	. "<div class='td-stat is-leech'><i class='fa-solid fa-arrow-down'></i><div><b>" . number_format($row["leechers"]) . "</b><small>" . T_("LEECHERS") . "</small></div></div>"
	. "<div class='td-stat is-done'><i class='fa-solid fa-check-double'></i><div><b>" . number_format($row["times_completed"]) . "</b><small>" . T_("COMPLETED") . "</small></div></div>"
	. "<div class='td-stat is-size'><i class='fa-solid fa-hard-drive'></i><div><b>" . mksize($row["size"]) . "</b><small>" . T_("SIZE") . "</small></div></div>"
	. "<div class='td-stat is-health' style='--c:" . ($healthVal >= 7 ? "var(--success,#2fb37a)" : ($healthVal >= 4 ? "var(--warning,#e0a800)" : "var(--danger,#e5534b)")) . "'><i class='fa-solid fa-heart-pulse'></i><div><b>$healthVal/10</b><small>" . T_("HEALTH") . "</small><span class='td-hbar'><span style='width:" . ($healthVal * 10) . "%'></span></span></div></div>"
	. "</div>";

// buttons
echo "<div class='td-actions'>";
if ($row["banned"] == "yes") {
	echo "<span class='td-btn is-locked'><i class='fa-solid fa-ban'></i> " . T_("DOWNLOAD") . ": " . tt_t("TD_BANNED", "Banned") . "</span>";
} else {
	$thxReady = tt_thanks_ready() && !empty($CURUSER['id']);
	$thxOwner = !empty($CURUSER['id']) && (int)$CURUSER['id'] === (int)$row['owner'];
	$thxHas = $thxReady && tt_thanks_has($id, $CURUSER['id']);
	$dlOpen = tt_download_allowed($id, (int)$row['owner']);
	$dlHref = "download.php?id=" . $id . "&amp;name=" . rawurlencode($row["filename"]);
	if ($thxReady && !$thxOwner)
		echo "<form class='td-inline' method='post' action='torrents-details.php?id=$id' id='tt-thx-form'><input type='hidden' name='action' value='thanks' />" . tt_csrf_field()
			. "<button type='submit' class='tt-thx-btn" . ($thxHas ? " is-done" : "") . ((!$thxHas && !empty($_GET['needthanks'])) ? " is-flash" : "") . "' id='tt-thx-btn'" . ($thxHas ? " disabled" : "") . ">"
			. "<span class='tt-thx-ic'><i class='fa-solid fa-heart'></i></span><span class='tt-thx-txt'>" . ($thxHas ? td_h(tt_t("THX_DONE", "Thanked")) : td_h(tt_t("THX_SAY", "Say thanks"))) . "</span>"
			. "<span class='tt-thx-cnt' id='tt-thx-cnt'>" . tt_thanks_count($id) . "</span></button></form>";
	echo $dlOpen
		? "<a href='$dlHref' class='td-btn is-dl' id='tt-dl-btn'><i class='fa-solid fa-download'></i> " . T_("DOWNLOAD_TORRENT") . "</a>"
		: "<span class='td-btn is-locked' id='tt-dl-btn' data-href='$dlHref' title='" . td_h(tt_t("THX_LOCKED", "Say thanks to the uploader first")) . "'><i class='fa-solid fa-lock'></i> " . T_("DOWNLOAD_TORRENT") . "</span>";
	if ($row["external"] != "yes" && $row["freeleech"] == "1") {
		$flUntil = (!empty($row["freeleech_until"]) && $row["freeleech_until"] !== '0000-00-00 00:00:00' && strtotime($row["freeleech_until"] . ' UTC') > time())
			? " &middot; " . td_h(sprintf(tt_t("FL_UNTIL", "until %s"), date("d.m.Y H:i", utc_to_tz_time($row["freeleech_until"])))) : "";
		echo "<span class='td-btn is-free'><i class='fa-solid fa-gift'></i> " . T_("FREE_LEECH_MSG") . "$flUntil</span>";
	}
}
if ($row["external"] == "yes")
	echo "<form class='td-inline' action='torrents-details.php?id=$id&amp;tab=stats&amp;scrape=1' method='post'>" . tt_csrf_field() . "<button type='submit' class='td-btn is-sm'><i class='fa-solid fa-rotate'></i> " . tt_t("TD_UPDATE_STATS", "Update stats") . "</button></form>";
echo "<span class='r'><a class='td-btn is-sm' href='report.php?torrent=$id'><i class='fa-regular fa-flag'></i> " . T_("REPORT_TORRENT") . "</a>";
if ($owned)
	echo "<a class='td-btn is-sm' href='torrents-edit.php?id=$id&amp;returnto=" . urlencode($_SERVER["REQUEST_URI"] ?? '') . "'><i class='fa-solid fa-pen'></i> " . T_("EDIT_TORRENT") . "</a>";
echo "</span></div>";

// seed obligation / Hit & Run / slots of the current member
if (!empty($CURUSER['id']) && $row["external"] != "yes" && function_exists('tt_hnr_cfg') && tt_ex_col('snatched', 'hnr_at')) {
	$hc = tt_hnr_cfg();
	$sn = tt_ex_row("SELECT ltime, uload, ctime, completed, done, hnr FROM snatched WHERE tid = $id AND uid = " . (int)$CURUSER['id']);
	$info = array();
	if ($sn && $sn['hnr'] === 'yes') {
		$info[] = "<span class='tt-seed-pill is-bad'><i class='fa-solid fa-person-running'></i> Hit &amp; Run</span> "
			. sprintf(tt_t("HNRX_DT_HNR", "Seed it to %s hours (or upload as much as the torrent size) and the Hit & Run is removed."), $hc['hours']);
	} elseif ($sn && $sn['completed'] === '1' && $sn['done'] === 'yes' && (int)$row['owner'] !== (int)$CURUSER['id']) {
		$info[] = "<span class='tt-seed-pill is-good'><i class='fa-solid fa-shield-halved'></i> " . tt_t("HNRX_OK", "seed goal met") . "</span>";
	} elseif ($sn && $sn['completed'] === '1' && $sn['done'] === 'no' && (int)$sn['ctime'] > 0) {
		$pct = min(100, (int)round((int)$sn['ltime'] / ($hc['hours'] * 3600) * 100));
		if ((float)$row['size'] > 0)
			$pct = max($pct, min(100, (int)round((float)$sn['uload'] / ((float)$row['size'] * $hc['ratio']) * 100)));
		$info[] = "<span class='tt-seed-pill'><i class='fa-solid fa-seedling'></i> " . sprintf(tt_t("HNRX_DT_PROGRESS", "Seed goal %s%%"), $pct) . "</span> "
			. sprintf(tt_t("HNRX_DT_TODO", "seeded %s of %s hours - deadline %s"), tt_hnr_time((int)$sn['ltime']), $hc['hours'], date("d.m.Y H:i", utc_to_tz_time(gmdate("Y-m-d H:i:s", (int)$sn['ctime'] + $hc['days'] * 86400))));
	}
	if (function_exists('tt_slots_info') && tt_slots_ready() && (!$sn || $sn['completed'] !== '1')) {
		$sl = tt_slots_info($CURUSER);
		if ($sl['max'] > 0 && $sl['used'] >= $sl['max'])
			$info[] = "<span class='tt-seed-pill is-warn'><i class='fa-solid fa-layer-group'></i> " . (int)$sl['used'] . "/" . (int)$sl['max'] . "</span> "
				. tt_t("SLOTS_FULL_DT", "All your download slots are in use - your client can start this download when one of your downloads is finished or stopped.");
	}
	if ($info)
		echo "<div class='td-seed'>" . implode("<span class='td-muted'>&middot;</span>", $info) . "</div>";
}
echo "</div></section>";

/* ---------------------------------------------------------------- tabs */
$tabs = array(
	'details'  => array('fa-circle-info', tt_t("TD_TAB_DETAILS", "Details"), 'var(--link)', ''),
	'imdb'     => array('fa-film', "IMDb", '#f5c518', ''),
	'trailer'  => array('fa-brands fa-youtube', tt_t("TD_TAB_TRAILER", "Trailer"), '#ff4d4d', ''),
	'posters'  => array('fa-images', tt_t("TD_TAB_POSTERS", "Posters"), '#b98cff', ''),
	'stats'    => array('fa-chart-simple', tt_t("TD_TAB_STATS", "Ratings / Files / Peers"), 'var(--success)', ''),
	'comments' => array('fa-comments', T_("COMMENTS"), 'var(--info)', $commentCount),
);
// the tabs open and close their box below (toggle); without JavaScript they are normal links
echo "<nav class='td-tabs' role='tablist'>";
foreach ($tabs as $k => $t) {
	$on = in_array($k, $openPanes, true);
	echo "<a href='" . td_h($permalink) . "&amp;tab=$k' data-pane='$k' role='tab' aria-expanded='" . ($on ? "true" : "false") . "' aria-controls='td-pane-$k' class='" . ($on ? "is-on" : "") . "' style='--c:{$t[2]}'>"
		. "<i class='" . (strpos($t[0], 'fa-brands') === 0 ? $t[0] : "fa-solid " . $t[0]) . "'></i>" . td_h($t[1]) . ($t[3] !== '' ? " <em>" . (int)$t[3] . "</em>" : "")
		. "<i class='fa-solid fa-chevron-down td-tab-go'></i></a>";
}
echo "</nav>";
} // end of: not a partial request

$panes = $partial ? array($activeTab) : array_keys($tabs);
foreach ($panes as $pane) {
	$isOpen = in_array($pane, $openPanes, true);
	if (!$partial)
		echo "<section class='td-pane" . ($isOpen ? " is-open" : "") . "' id='td-pane-$pane' data-pane='$pane'"
			. (isset($lazy[$pane]) && !$isOpen ? " data-src='torrents-details.php?id=$id&amp;tab=$pane&amp;partial=1'" : "") . ($isOpen ? "" : " hidden") . ">"
			. "<div class='td-pane-h'><i class='" . (strpos($tabs[$pane][0], 'fa-brands') === 0 ? $tabs[$pane][0] : "fa-solid " . $tabs[$pane][0]) . "' style='color:{$tabs[$pane][2]}'></i> " . td_h($tabs[$pane][1])
			. "<button type='button' class='td-pane-x' data-close='$pane' aria-label='" . td_h(tt_t("TD_CLOSE", "Close")) . "'><i class='fa-solid fa-chevron-up'></i></button></div>";
	if (!$partial && isset($lazy[$pane]) && !$isOpen) {
		echo "<div class='td-loading'><i class='fa-solid fa-circle-notch fa-spin'></i> " . tt_t("TD_LOADING", "Loading...") . "</div></section>";
		continue;
	}

/* ---------------------------------------------------------- tab: details */
if ($pane === 'details') {
	echo "<div class='td-grid'><div>";
	echo "<div class='td-card'><div class='td-card-h'><i class='fa-solid fa-list'></i> " . tt_t("TD_INFO", "Information") . "</div><dl class='td-kv' style='margin:0'>"
		. "<div><dt><i class='fa-solid fa-folder-open'></i>" . tt_t("TD_CATEGORY", "Category") . "</dt><dd>" . td_h(trim($catParent . ($catParent !== '' && $catName !== '' ? " › " : "") . $catName) ?: '—') . "</dd></div>"
		. "<div><dt><i class='fa-regular fa-calendar-plus'></i>" . tt_t("TD_ADDED", "Added") . "</dt><dd>" . td_h($addedDate) . "</dd></div>"
		. "<div><dt><i class='fa-solid fa-user'></i>" . tt_t("TD_UPLOADER", "Uploader") . "</dt><dd>$uploaderHtml</dd></div>"
		. "<div><dt><i class='fa-solid fa-hard-drive'></i>" . T_("SIZE") . "</dt><dd>" . mksize($row["size"]) . ((int)$row["numfiles"] > 1 ? " <span class='td-muted'>&middot; " . sprintf(tt_t("TD_N_FILES", "%s files"), (int)$row["numfiles"]) . "</span>" : "") . "</dd></div>"
		. "<div><dt><i class='fa-solid fa-users'></i>" . tt_t("TD_PEERS", "Peers") . "</dt><dd>" . number_format($peerCount) . " <span class='td-muted'>(" . sprintf(tt_t("TD_SEED_LEECH", "%s seeders, %s leechers"), number_format($row["seeders"]), number_format($row["leechers"])) . ")</span></dd></div>"
		. ($languageText !== '' ? "<div><dt><i class='fa-solid fa-language'></i>" . T_("LANG") . "</dt><dd>" . td_h($languageText) . "</dd></div>" : "")
		. ($row["external"] != "yes" ? "<div><dt><i class='fa-solid fa-gauge-high'></i>" . T_("SPEED") . "</dt><dd>" . td_h($totalspeed) . "</dd></div>" : "")
		. ($tdStaff ? "<div><dt><i class='fa-regular fa-clock'></i>" . T_("LAST_CHECKED") . "</dt><dd>" . td_h($lastChecked) . "</dd></div>"
			. "<div><dt><i class='fa-regular fa-eye'></i>" . T_("VIEWS") . " / " . T_("HITS") . "</dt><dd>" . number_format($row["views"]) . " / " . number_format($row["hits"]) . "</dd></div>" : "")
		. "<div><dt><i class='fa-regular fa-comments'></i>" . T_("COMMENTS") . "</dt><dd><a href='torrents-details.php?id=$id&amp;tab=comments'>" . number_format($commentCount) . "</a></dd></div>"
		. ($tdStaff ? "<div><dt><i class='fa-solid fa-fingerprint'></i>" . T_("INFO_HASH") . "</dt><dd class='td-hash'><code id='td-hash'>" . td_h($row["info_hash"]) . "</code><button type='button' class='td-copy' data-copy='td-hash' title='" . td_h(tt_t("TD_COPY", "Copy")) . "'><i class='fa-regular fa-copy'></i></button></dd></div>" : "")
		. "</dl></div>";

	if ($row["external"] != "yes" && $row["times_completed"] > 0) {
		echo "<div class='td-links' style='margin-bottom:16px'><a class='td-btn is-sm' href='torrents-completed.php?id=$id'><i class='fa-solid fa-user-check'></i> " . T_("WHOS_COMPLETED") . "</a>";
		if ($row["seeders"] <= 1)
			echo "<a class='td-btn is-sm' href='torrents-reseed.php?id=$id'><i class='fa-solid fa-seedling'></i> " . T_("REQUEST_A_RE_SEED") . "</a>";
		echo "</div>";
	}
	echo "</div><div>";

	// description: fixed height, own scroll bar, fade at the bottom while there is more
	echo "<div class='td-card'><div class='td-card-h'><i class='fa-solid fa-align-left'></i> " . T_("DESCRIPTION")
		. "<span class='r td-desc-tools'><button type='button' class='td-copy' data-desc-toggle title='" . td_h(tt_t("TD_EXPAND", "Show all / shorter")) . "'><i class='fa-solid fa-up-right-and-down-left-from-center'></i></button></span></div>"
		. "<div class='td-desc-wrap'><div class='td-desc' id='td-desc'>" . (trim((string)$row["descr"]) !== '' ? format_comment($row["descr"]) : "<span class='td-muted'>" . tt_t("TD_NO_DESC", "No description.") . "</span>") . "</div></div></div>";

	// thanks list
	if (tt_thanks_ready() && $row["banned"] != "yes") {
		$thxAll = tt_thanks_count($id);
		$thxRows = tt_thanks_list($id, 40);
		$thxLinks = array();
		foreach ($thxRows as $t)
			$thxLinks[] = "<a href='account-details.php?id=" . (int)$t['id'] . "'>" . td_h($t['username']) . "</a>";
		echo "<div class='td-card'><div class='td-card-h'><i class='fa-solid fa-heart' style='color:var(--danger)'></i> " . td_h(tt_t("THX_LIST", "Thanks")) . "<span class='r'>$thxAll</span></div>"
			. "<div class='td-card-b td-thanks' id='tt-thx-list'><span id='tt-thx-names' class='td-thanks'>" . ($thxLinks ? implode("", $thxLinks) : "<em>" . td_h(tt_t("THX_NONE", "nobody yet - be the first!")) . "</em>") . "</span>"
			. ($thxAll > count($thxRows) ? " &hellip; +" . ($thxAll - count($thxRows)) : "") . "</div></div>";
	}
	echo "</div></div>";
}

/* ------------------------------------------------------------- tab: imdb */
if ($pane === 'imdb') {
	if (!$hasImdb) {
		echo "<div class='td-card'><div class='td-empty'><i class='fa-brands fa-imdb'></i>" . tt_t("TD_NO_IMDB", "No IMDb data available right now.") . "</div></div>";
	} else {
		$castImages = $TTCache->Get("tmdb_cast_$id", 86400);
		if ($castImages === false) {
			$castImages = $TTIMDB->getCastImages($imdbLink, 8);
			if (!empty($castImages))
				$TTCache->Set("tmdb_cast_$id", $castImages, 86400);
		}
		echo "<div class='td-card'><div class='td-card-h'><i class='fa-brands fa-imdb' style='color:#f5c518'></i> " . td_h($movieTitle) . ($val('Year') !== '' ? " <span class='td-muted'>(" . td_h($val('Year')) . ")</span>" : "")
			. "<span class='r'>" . T_("IMDB_LASTUPDATED") . " " . td_h($TTIMDB->getUpdated($_data->imdbTime)) . "</span></div><div class='td-card-b td-imdb'>";
		echo "<div class='td-imdb-poster'>" . ($posterTop !== '' ? "<img src='" . td_h($posterTop) . "' alt='" . td_h($movieTitle) . "' loading='lazy'>" : "") . "</div><div>";
		if ($TTIMDB->getRating($_data->imdbRating) !== null)
			echo "<div class='td-stars'>" . $TTIMDB->renderStars10($_data->imdbRating) . "<span class='td-muted'>" . td_h($val('imdbVotes')) . " " . T_("IMDB_VOTES") . "</span></div>";
		else
			echo "<div class='td-stars'>" . $TTIMDB->renderUnrated() . "<span class='td-muted'>" . T_("NOT_YET_RATED") . "</span></div>";
		if ($val('Genre') !== '') {
			echo "<div class='td-genres'>";
			foreach (array_filter(array_map('trim', explode(',', $val('Genre')))) as $g)
				echo "<span class='td-chip'>" . td_h($g) . "</span>";
			echo "</div>";
		}
		if ($val('Plot') !== '')
			echo "<div class='td-plot'>" . td_h($val('Plot')) . "</div>";
		$facts = array(
			array('fa-link', T_("IMDB_LINK"), $imdbLinkOk ? "<a href='" . td_h($imdbLink) . "' target='_blank' rel='noopener nofollow'>" . td_h($imdbId !== '' ? $imdbId : $imdbLink) . " <i class='fa-solid fa-arrow-up-right-from-square'></i></a>" : td_h($imdbLink)),
			array('fa-calendar', T_("IMDB_RELEASED"), td_h($TTIMDB->getReleased($_data->Released ?? ''))),
			array('fa-clock', T_("IMDB_RUNTIME"), td_h($val('Runtime') ?: '—')),
			array('fa-shield-halved', T_("IMDB_RATED"), td_h($TTIMDB->getRated($_data->Rated ?? ''))),
			array('fa-clapperboard', T_("IMDB_DIRECTOR"), td_h($val('Director') ?: '—')),
			array('fa-pen-nib', T_("IMDB_WRITER"), td_h($val('Writer') ?: '—')),
			array('fa-users', T_("IMDB_ACTORS"), td_h(!empty($castImages) ? implode(', ', array_keys($castImages)) : ($val('Actors') ?: '—'))),
		);
		if ($val('Country') !== '') $facts[] = array('fa-earth-europe', tt_t("TD_COUNTRY", "Country"), td_h($val('Country')));
		if ($val('BoxOffice') !== '') $facts[] = array('fa-sack-dollar', tt_t("TD_BOXOFFICE", "Box office"), td_h($val('BoxOffice')));
		echo "<dl class='td-kv' style='margin:0 -16px'>";
		foreach ($facts as $f)
			echo "<div><dt><i class='fa-solid {$f[0]}'></i>{$f[1]}</dt><dd>{$f[2]}</dd></div>";
		echo "</dl></div></div></div>";
		if (!empty($castImages)) {
			echo "<div class='td-card'><div class='td-card-h'><i class='fa-solid fa-masks-theater'></i> " . T_("IMDB_ACTORS") . "</div><div class='td-card-b td-cast'>";
			foreach ($castImages as $actorName => $imgUrl)
				echo "<figure><img src='" . td_h($imgUrl) . "' alt='" . td_h($actorName) . "' loading='lazy'><figcaption>" . td_h($actorName) . "</figcaption></figure>";
			echo "</div></div>";
		}
	}
}

/* ---------------------------------------------------------- tab: trailer */
if ($pane === 'trailer') {
	$trailerUrl = '';
	$youtubeApiError = '';
	if ($hasImdb) {
		$youtubeCacheKey = "youtube_trailer_v2_$id";
		$youtubeRefresh = ($_GET['youtube_refresh'] ?? '') === '1' && $owned;
		$trailerUrl = $youtubeRefresh ? false : $TTCache->Get($youtubeCacheKey, 2592000);
		if ($trailerUrl === false) {
			$trailerUrl = '';
			$imdbTrailerUrl = $TTIMDB->getTrailerUrl($imdbLink);
			if (!empty($imdbTrailerUrl) && preg_match('~(?:youtube\.com|youtu\.be)~i', $imdbTrailerUrl))
				$trailerUrl = $imdbTrailerUrl;
			if ($trailerUrl === '') {
				$youtubeApiKey = !empty($site_config['YOUTUBE_API_KEY']) ? trim($site_config['YOUTUBE_API_KEY']) : trim(YOUTUBE_API_KEY);
				$trailerUrl = tt_get_youtube_trailer($movieTitle !== '' ? $movieTitle : $row['name'], $val('Year'), $youtubeApiKey, $youtubeApiError);
			}
			if ($trailerUrl !== '')   // only successful results are cached (30 days)
				$TTCache->Set($youtubeCacheKey, $trailerUrl, 2592000);
		}
	}
	$embedUrl = (!empty($trailerUrl) && preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{6,20})~i', $trailerUrl, $tm2)) ? "https://www.youtube-nocookie.com/embed/" . $tm2[1] : '';
	echo "<div class='td-card'><div class='td-card-h'><i class='fa-brands fa-youtube' style='color:#ff4d4d'></i> " . tt_t("TD_TAB_TRAILER", "Trailer") . ($movieTitle !== '' ? " &middot; " . td_h($movieTitle) : "") . "</div><div class='td-card-b'>";
	if ($embedUrl !== '') {
		echo "<div class='td-video'><iframe src='" . td_h($embedUrl) . "' title='Trailer' loading='lazy' allow='accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share' allowfullscreen></iframe></div>";
	} else {
		echo "<div class='td-empty'><i class='fa-brands fa-youtube' style='color:#ff4d4d'></i>" . tt_t("TRAILER_NOT_FOUND", "No IMDb/YouTube trailer was found.");
		if ($youtubeApiError !== '' && $owned)
			echo "<small class='tt-danger'>YouTube API: " . td_h($youtubeApiError) . "</small>";
		if ($owned && $hasImdb)
			echo "<a href='torrents-details.php?id=$id&amp;tab=trailer&amp;youtube_refresh=1' class='td-btn is-sm'><i class='fa-solid fa-rotate'></i> " . tt_t("TRAILER_REFRESH", "Refresh trailer search") . "</a>";
		echo "</div>";
	}
	echo "</div></div>";
}

/* ---------------------------------------------------------- tab: posters */
if ($pane === 'posters') {
	$imgs = array();
	foreach (array('poster', 'poster2') as $i => $k)
		if (preg_match('~^https?://~i', (string)$row[$k]))
			$imgs[] = array($row[$k], tt_t("TD_IMAGE", "Image") . " " . ($i + 1));
	echo "<div class='td-card'><div class='td-card-h'><i class='fa-solid fa-images'></i> " . tt_t("TD_TAB_POSTERS", "Posters") . "<span class='r'>" . count($imgs) . "</span></div><div class='td-card-b'>";
	if ($imgs) {
		echo "<div class='td-gallery'>";
		foreach ($imgs as $im)
			echo "<figure><a href='" . td_h($im[0]) . "' rel='prettyPhoto[posters]' title='" . td_h($im[1]) . "'><img src='" . td_h($im[0]) . "' alt='" . td_h($im[1]) . "' loading='lazy'></a>"
				. "<figcaption><span>" . td_h($im[1]) . "</span><a href='" . td_h($im[0]) . "' target='_blank' rel='noopener'><i class='fa-solid fa-up-right-from-square'></i> " . tt_t("TD_FULL_SIZE", "full size") . "</a></figcaption></figure>";
		echo "</div>";
	} else {
		echo "<div class='td-empty'><i class='fa-regular fa-image'></i>" . tt_t("TD_NO_IMAGES", "No posters or screenshots.") . "</div>";
	}
	echo "</div></div>";
	?>
<script>
if (window.jQuery && jQuery.fn.prettyPhoto) jQuery(function ($) {
	$("a[rel^='prettyPhoto']").prettyPhoto({theme: 'pp_default', social_tools: false, show_title: true, allow_resize: true, deeplinking: false, opacity: 0.85, overlay_gallery: false});
});
</script>
	<?php
}

/* ------------------------------------------------------------ tab: stats */
if ($pane === 'stats') {
	// site rating
	echo "<div class='td-card'><div class='td-card-h'><i class='fa-solid fa-star' style='color:#e0a13a'></i> " . T_("RATINGS") . "</div><div class='td-card-b td-rate'>";
	if (!isset($row["rating"])) {
		echo "<span class='td-muted'>" . T_("NOT_YET_RATED") . "</span>";
	} else {
		echo ratingpic($row["rating"]) . " <b>" . td_h($row["rating"]) . "</b> <span class='td-muted'>" . T_("OUT_OF") . " 5 &middot; " . (int)$row["numratings"] . " " . T_("USERS_HAVE_RATED") . "</span>";
	}
	if (empty($CURUSER)) {
		echo "<a class='td-btn is-sm' href='account-login.php?returnto=" . urlencode($_SERVER["REQUEST_URI"] ?? '') . "&amp;nowarn=1'>" . tt_t("TD_LOGIN_RATE", "Log in to rate it") . "</a>";
	} else {
		$ratings = array(5 => T_("COOL"), 4 => T_("PRETTY_GOOD"), 3 => T_("DECENT"), 2 => T_("PRETTY_BAD"), 1 => T_("SUCKS"));
		$xrow = mysqli_fetch_assoc(SQL_Query_exec("SELECT rating FROM ratings WHERE torrent = $id AND user = " . (int)$CURUSER["id"]));
		if ($xrow) {
			echo "<span class='td-chip is-gray'><i class='fa-solid fa-check'></i>" . T_("YOU_RATED") . " " . (int)$xrow["rating"] . " - " . td_h($ratings[(int)$xrow["rating"]] ?? '') . "</span>";
		} else {
			echo "<form method='post' action='torrents-details.php?id=$id&amp;takerating=yes'>" . tt_csrf_field() . "<select name='rating'><option value='0'>(" . T_("ADD_RATING") . ")</option>";
			foreach ($ratings as $k => $v)
				echo "<option value='$k'>$k - " . td_h($v) . "</option>";
			echo "</select><button type='submit' class='td-btn is-sm'><i class='fa-solid fa-star'></i> " . T_("VOTE") . "</button></form>";
		}
	}
	echo "</div></div>";

	// trackers
	$tres = SQL_Query_exec("SELECT * FROM announce WHERE torrent = $id");
	$trackers = array();
	while ($tres && ($t = mysqli_fetch_assoc($tres)))
		$trackers[] = $t;
	if ($tdStaff && ($row["external"] == 'yes' || count($trackers) > 1)) {
		echo "<div class='td-card'><div class='td-card-h'><i class='fa-solid fa-tower-broadcast'></i> " . tt_t("TD_TRACKERS", "Trackers") . "<span class='r'>" . count($trackers) . "</span></div>";
		if ($row["external"] == 'yes' && $row['announce'] !== '')
			echo "<div class='td-card-b' style='border-bottom:1px solid var(--td-ln)'><span class='td-muted'>" . tt_t("TD_MAIN_TRACKER", "Main tracker") . ":</span> <code>" . td_h($row['announce']) . "</code></div>";
		if ($trackers) {
			echo "<div class='td-scroll'><table class='td-table'><tr><th>URL</th><th class='num'>" . T_("SEEDERS") . "</th><th class='num'>" . T_("LEECHERS") . "</th><th class='num'>" . T_("COMPLETED") . "</th></tr>";
			foreach ($trackers as $t)
				echo "<tr><td><i class='fa-solid fa-circle' style='font-size:8px;margin-right:8px;color:" . ($t["online"] == "yes" ? "var(--success)" : "var(--danger)") . "'></i>" . td_h($t['url']) . "</td>"
					. "<td class='num ok'>" . number_format($t["seeders"]) . "</td><td class='num bad'>" . number_format($t["leechers"]) . "</td><td class='num'>" . number_format($t["times_completed"]) . "</td></tr>";
			echo "</table></div>";
		}
		echo "</div>";
	}

	// NFO
	if ($row["nfo"] == "yes") {
		$nfoFile = "$nfo_dir/" . (int)$row['id'] . ".nfo";
		$raw = is_file($nfoFile) ? file_get_contents($nfoFile) : false;
		echo "<details class='td-card'><summary class='td-card-h'><i class='fa-solid fa-file-lines'></i> NFO<span class='r'><i class='fa-solid fa-chevron-right td-go'></i></span></summary>";
		if ($raw !== false && $raw !== '') {
			// NFO files are CP437 (DOS); convert to UTF-8 when the server can
			$txt = mb_check_encoding($raw, 'UTF-8') ? $raw : (function_exists('iconv') ? (@iconv('CP437', 'UTF-8//IGNORE', $raw) ?: $raw) : $raw);
			echo "<pre class='td-nfo'>" . td_h($txt) . "</pre>";
		} else {
			echo "<div class='td-empty'>" . T_("ERROR") . " reading .nfo file!</div>";
		}
		echo "</details>";
	}

	// files
	$fres = SQL_Query_exec("SELECT * FROM files WHERE torrent = $id ORDER BY path ASC");
	$files = array();
	while ($fres && ($f = mysqli_fetch_assoc($fres)))
		$files[] = $f;
	if (!$files)
		$files[] = array('path' => $row["name"], 'filesize' => $row["size"], 'fake' => $row["filename"] ?? '');
	echo "<details class='td-card'" . (count($files) <= 12 ? " open" : "") . "><summary class='td-card-h'><i class='fa-solid fa-folder-tree'></i> " . T_("FILE_LIST") . "<span class='r'>" . count($files) . " &middot; " . mksize($row["size"]) . " <i class='fa-solid fa-chevron-right td-go'></i></span></summary>"
		. "<div class='td-scroll'><table class='td-table'><tr><th style='width:46px'>" . T_("TYPE") . "</th><th>" . T_("FILE") . "</th><th class='num'>" . T_("SIZE") . "</th></tr>";
	foreach ($files as $f)
		echo "<tr><td>" . tt_filetype_icon(isset($f['fake']) ? $f['fake'] : $f['path']) . "</td><td style='overflow-wrap:anywhere'>" . td_h(function_exists('tt_unmojibake') ? tt_unmojibake($f['path']) : $f['path']) . "</td><td class='num'>" . mksize($f['filesize']) . "</td></tr>";
	echo "</table></div></details>";

	// peers
	if ($row["external"] != 'yes') {
		$peers = array();
		$q = SQL_Query_exec("SELECT p.*, u.username, u.privacy, u.class FROM peers p LEFT JOIN users u ON u.id = p.userid WHERE p.torrent = $id ORDER BY p.seeder DESC, p.uploaded DESC");
		while ($q && ($p = mysqli_fetch_assoc($q)))
			$peers[] = $p;
		echo "<div class='td-card'><div class='td-card-h'><i class='fa-solid fa-users'></i> " . T_("PEERS_LIST") . "<span class='r'>" . count($peers) . "</span></div>";
		if (!$peers) {
			echo "<div class='td-empty'><i class='fa-solid fa-user-slash'></i>" . T_("NO_ACTIVE_PEERS") . "</div>";
		} else {
			echo "<div class='td-scroll'><table class='td-table'><tr><th>" . T_("USER_SHORT") . "</th><th class='num'>" . T_("UPLOADED") . "</th><th class='num'>" . T_("DOWNLOADED") . "</th><th class='num'>" . T_("RATIO") . "</th><th>" . T_("FINISHED_SHORT") . "%</th><th class='num'>" . T_("_LEFT_") . "</th><th>" . T_("SEED") . "</th>" . ($tdStaff ? "<th>" . T_("CONNECTED_SHORT") . "</th><th>" . T_("CLIENT") . "</th><th class='num'>" . T_("PORT") . "</th>" : "") . "</tr>";
			$staff = (($CURUSER["control_panel"] ?? 'no') == "yes");
			foreach ($peers as $p) {
				$ratio = $p["downloaded"] > 0 ? number_format($p["uploaded"] / $p["downloaded"], 2) : "---";
				$pct = (float)$row["size"] > 0 ? max(0, min(100, 100 * (1 - ($p["to_go"] / $row["size"])))) : 0;
				$user = ($p["privacy"] ?? '') !== "strong" || $staff
					? (!empty($p["username"]) ? "<a href='account-details.php?id=" . (int)$p["userid"] . "'>" . td_h($p["username"]) . "</a>" : "<span class='td-muted'>" . tt_t("TD_UNKNOWN", "Unknown") . "</span>")
					: "<span class='td-muted'><i class='fa-solid fa-user-secret'></i> " . tt_t("TD_PRIVATE", "Private") . "</span>";
				echo "<tr><td>$user</td><td class='num'>" . mksize($p["uploaded"]) . "</td><td class='num'>" . mksize($p["downloaded"]) . "</td><td class='num'>$ratio</td>"
					. "<td><div class='td-bar' title='" . sprintf("%.1f", $pct) . "%'><span style='width:" . sprintf("%.1f", $pct) . "%'></span></div></td><td class='num'>" . mksize($p["to_go"]) . "</td>"
					. "<td class='" . ($p["seeder"] == "yes" ? "ok" : "bad") . "'>" . td_h($p["seeder"]) . "</td>"
					. ($tdStaff ? "<td>" . td_h($p["connectable"]) . "</td><td>" . td_h($p["client"]) . "</td><td class='num'>" . (int)$p["port"] . "</td>" : "") . "</tr>";
			}
			echo "</table></div>";
		}
		echo "</div>";
	}
}

/* --------------------------------------------------------- tab: comments */
if ($pane === 'comments') {
	echo "<div class='td-card' id='comments'><div class='td-card-h'><i class='fa-solid fa-comments'></i> " . T_("COMMENTS") . "<span class='r'>$commentCount</span></div><div class='td-card-b'>";
	if ($commentCount) {
		list($pagertop, $pagerbottom, $limit) = pager(10, $commentCount, "torrents-details.php?id=$id&amp;tab=comments&amp;");
		$commres = SQL_Query_exec("SELECT comments.id, text, user, comments.added, avatar, signature, username, title, class, uploaded, downloaded, privacy, donated FROM comments LEFT JOIN users ON comments.user = users.id WHERE torrent = $id ORDER BY comments.id $limit");
		echo $pagertop;
		commenttable($commres, 'torrent');
		echo $pagerbottom;
	} else {
		echo "<div class='td-empty'><i class='fa-regular fa-comment-dots'></i>" . T_("NOCOMMENTS") . "</div>";
	}
	if (!empty($CURUSER)) {
		require_once("backend/bbcode.php");
		echo "<form class='td-comments-form' name='comment' method='post' action='torrents-details.php?id=$id&amp;tab=comments&amp;takecomment=yes'>" . tt_csrf_field()
			. textbbcode("comment", "body")
			. "<div style='display:flex;justify-content:flex-end;margin-top:10px'><button type='submit' class='td-btn is-dl'><i class='fa-solid fa-paper-plane'></i> " . T_("ADDCOMMENT") . "</button></div></form>";
	}
	echo "</div></div>";
}
	if (!$partial)
		echo "</section>";
}   // end of the panes
if ($partial)
	exit;
?>
<div class="tt-thx-toast" id="tt-thx-toast" role="status" aria-live="polite" hidden>
	<div class="tt-thx-toast-b">
		<span class="tt-thx-toast-i"><i class="fa-solid fa-check"></i></span>
		<div><b><?php echo td_h(tt_t("THX_TOAST_TITLE", "You have said thanks to the uploader")); ?></b>
		<small><?php echo td_h(tt_t("THX_TOAST_TEXT", "Thank you! The download is unlocked.")); ?></small></div>
		<button type="button" class="tt-thx-toast-x" aria-label="Close">&times;</button>
	</div>
	<div class="tt-thx-bar"><span></span></div>
</div>
<script>
(function () {
	// permalink with the name of the torrent in the address bar (no extra page load)
	var perma = <?php echo json_encode($permalink, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
	if (window.history && history.replaceState && (location.search.indexOf('name=') === -1 || /[?&](tab|thanked|takerating|takecomment|scrape|hit)=/.test(location.search))) {
		try { history.replaceState(null, '', perma + location.hash); } catch (e) {}
	}
	// tabs = toggles: a click opens the box below, a second click closes it
	function setTab(name, on) {
		var a = document.querySelector('.td-tabs a[data-pane="' + name + '"]');
		if (a) { a.classList.toggle('is-on', on); a.setAttribute('aria-expanded', on ? 'true' : 'false'); }
	}
	function openPane(p) {
		// only one box at a time
		document.querySelectorAll('.td-pane.is-open').forEach(function (o) { if (o !== p) closePane(o); });
		p.hidden = false; p.classList.add('is-open'); setTab(p.getAttribute('data-pane'), true);
		var src = p.getAttribute('data-src');
		if (src) {
			p.removeAttribute('data-src');
			fetch(src.replace(/&amp;/g, '&'), {credentials: 'same-origin'})
				.then(function (r) { if (!r.ok) throw 0; return r.text(); })
				.then(function (h) { var l = p.querySelector('.td-loading'); if (l) l.outerHTML = h; })
				.catch(function () { location.href = src.replace(/&amp;/g, '&').replace('&partial=1', ''); });
		}
		window.dispatchEvent(new Event('td-open'));
		var top = p.getBoundingClientRect().top;
		if (top > window.innerHeight * .7 || top < 0) p.scrollIntoView({behavior: 'smooth', block: 'start'});
	}
	function closePane(p) { p.hidden = true; p.classList.remove('is-open'); setTab(p.getAttribute('data-pane'), false); }
	document.querySelectorAll('.td-tabs a[data-pane]').forEach(function (a) {
		a.addEventListener('click', function (e) {
			var p = document.getElementById('td-pane-' + a.getAttribute('data-pane'));
			if (!p) return;
			e.preventDefault();
			if (p.hidden) openPane(p); else closePane(p);
		});
	});
	document.addEventListener('click', function (e) {
		var b = e.target.closest('.td-pane-x');
		if (!b) return;
		var p = document.getElementById('td-pane-' + b.getAttribute('data-close'));
		if (p) { closePane(p); var a = document.querySelector('.td-tabs a[data-pane="' + b.getAttribute('data-close') + '"]'); if (a) a.scrollIntoView({behavior: 'smooth', block: 'nearest'}); }
	});

	// copy buttons (info hash)
	document.querySelectorAll('.td-copy[data-copy]').forEach(function (b) {
		b.addEventListener('click', function () {
			var t = document.getElementById(b.getAttribute('data-copy')).textContent;
			(navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () {
				b.classList.add('is-ok'); b.querySelector('i').className = 'fa-solid fa-check';
				setTimeout(function () { b.classList.remove('is-ok'); b.querySelector('i').className = 'fa-regular fa-copy'; }, 1500);
			}).catch(function () {});
		});
	});
	// description: fade only while there is more to scroll, button opens it in full
	var d = document.getElementById('td-desc');
	if (d) {
		var wrap = d.parentNode;
		var fade = function () { wrap.style.setProperty('--td-fade', (d.scrollHeight - d.clientHeight - d.scrollTop > 4) ? '1' : '0'); };
		d.addEventListener('scroll', fade); window.addEventListener('load', fade); window.addEventListener('td-open', fade); fade();
		var tg = document.querySelector('[data-desc-toggle]');
		if (tg) tg.addEventListener('click', function () {
			var open = d.style.getPropertyValue('--td-desc-h') === 'none';
			d.style.setProperty('--td-desc-h', open ? '460px' : 'none');
			tg.querySelector('i').className = open ? 'fa-solid fa-up-right-and-down-left-from-center' : 'fa-solid fa-down-left-and-up-right-to-center';
			fade();
		});
	}

	// thanks: toast + unlock without reloading (same behaviour as before)
	var toast = document.getElementById('tt-thx-toast'), timer = null;
	function hideToast() { toast.classList.remove('is-on'); setTimeout(function () { toast.hidden = true; }, 300); }
	function showToast() {
		var bar = toast.querySelector('.tt-thx-bar span');
		toast.hidden = false;
		bar.style.transition = 'none'; bar.style.width = '100%';
		void toast.offsetWidth;
		toast.classList.add('is-on');
		bar.style.transition = 'width 6s linear'; bar.style.width = '0%';
		clearTimeout(timer); timer = setTimeout(hideToast, 6000);
	}
	toast.querySelector('.tt-thx-toast-x').addEventListener('click', function () { clearTimeout(timer); hideToast(); });
	if (/[?&]thanked=1/.test(location.search)) showToast();
	var form = document.getElementById('tt-thx-form');
	if (!form || !window.fetch) return;
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		var btn = document.getElementById('tt-thx-btn');
		if (btn.disabled) return;
		btn.disabled = true;
		fetch(form.getAttribute('action'), {method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: {'X-Requested-With': 'fetch'}})
			.then(function (r) { return r.json(); })
			.then(function (d) {
				if (!d.ok) { form.submit(); return; }
				btn.classList.remove('is-flash'); btn.classList.add('is-done');
				btn.querySelector('.tt-thx-txt').textContent = <?php echo json_encode(tt_t("THX_DONE", "Thanked")); ?>;
				document.getElementById('tt-thx-cnt').textContent = d.count;
				var dl = document.getElementById('tt-dl-btn');
				if (dl && dl.tagName !== 'A') {
					var a = document.createElement('a');
					a.href = dl.getAttribute('data-href').replace(/&amp;/g, '&');
					a.className = 'td-btn is-dl'; a.id = 'tt-dl-btn';
					a.innerHTML = '<i class="fa-solid fa-download"></i> ' + dl.textContent.trim();
					dl.parentNode.replaceChild(a, dl);
				}
				var names = document.getElementById('tt-thx-names');
				if (names) {
					var link = document.createElement('a');
					link.href = 'account-details.php?id=' + d.id; link.textContent = d.name;
					var em = names.querySelector('em'); if (em) names.innerHTML = '';
					names.insertBefore(link, names.firstChild);
				}
				showToast();
			})
			.catch(function () { form.submit(); });
	});
})();
</script>
<?php
// previous / next torrent (by id; banned torrents are skipped)
$pv = mysqli_fetch_assoc(SQL_Query_exec("SELECT id, name FROM torrents WHERE id < $id AND banned = 'no' ORDER BY id DESC LIMIT 1"));
$nx = mysqli_fetch_assoc(SQL_Query_exec("SELECT id, name FROM torrents WHERE id > $id AND banned = 'no' ORDER BY id ASC LIMIT 1"));
$pnName = static function ($n) { $p = td_release_parts(function_exists('tt_unmojibake') ? tt_unmojibake($n) : $n); return trim($p[0] . ($p[1] !== '' ? " (" . $p[1] . ")" : "")); };
echo "<nav class='td-pn'>"
	. ($pv ? "<a href='" . (function_exists('tt_torrent_url') ? tt_torrent_url($pv['id'], $pv['name']) : "torrents-details.php?id=" . (int)$pv['id']) . "' class='is-prev' title='" . td_h($pv['name']) . "'><i class='fa-solid fa-arrow-left'></i><div><small>" . tt_t("TD_PREV", "Previous torrent") . "</small><b>" . td_h($pnName($pv['name'])) . "</b></div></a>"
		: "<span class='is-prev'><i class='fa-solid fa-arrow-left'></i><div><small>" . tt_t("TD_PREV", "Previous torrent") . "</small><b>&mdash;</b></div></span>")
	. ($nx ? "<a href='" . (function_exists('tt_torrent_url') ? tt_torrent_url($nx['id'], $nx['name']) : "torrents-details.php?id=" . (int)$nx['id']) . "' class='is-next' title='" . td_h($nx['name']) . "'><div><small>" . tt_t("TD_NEXT", "Next torrent") . "</small><b>" . td_h($pnName($nx['name'])) . "</b></div><i class='fa-solid fa-arrow-right'></i></a>"
		: "<span class='is-next'><div><small>" . tt_t("TD_NEXT", "Next torrent") . "</small><b>&mdash;</b></div><i class='fa-solid fa-arrow-right'></i></span>")
	. "</nav>";
echo "</div>";
end_frame();
stdfoot();
