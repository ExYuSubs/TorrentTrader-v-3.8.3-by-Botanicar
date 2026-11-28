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
#  Changes (18.11.2026, Font Awesome round 2):
#   - images/imdb/no-poster.png and images/nocover.jpg did not exist -> a small
#     built-in SVG placeholder (TTIMDB::PLACEHOLDER), no image file needed
#   - PHP 8.5: curl_close() is deprecated (it does nothing since PHP 8.0) -> removed
#   - renderStars10(): <small> -> <span class="rating-max"> (look in ui.css)
#   - comments in English
#
#  Changes (18.11.2026, installer round):
#   - the OMDb, TMDb and YouTube API keys were written in this file. They now come
#     from backend/config.php ($site_config['OMDB_API_KEY'], ['TMDB_API_KEY'],
#     ['YOUTUBE_API_KEY']), so the file can be copied to another site without keys.
#     An empty key simply means: no data from that service.
#   - key() also reads backend/config.php directly when $site_config is not
#     visible as a global (live site: config loaded inside the router).
#

class TTIMDB
{
    /** Grey "no picture" placeholder (film icon), used when IMDb has no poster / photo. */
    const PLACEHOLDER = 'data:image/svg+xml;charset=utf-8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 200 300%22%3E%3Crect width=%22200%22 height=%22300%22 fill=%22%23777%22 fill-opacity=%22.18%22/%3E%3Cg fill=%22none%22 stroke=%22%23888%22 stroke-width=%228%22%3E%3Crect x=%2250%22 y=%22110%22 width=%22100%22 height=%2280%22 rx=%228%22/%3E%3Cpath d=%22M50 135h100M50 165h100M75 110v80M125 110v80%22/%3E%3C/g%3E%3C/svg%3E';

    private ?DOMXPath $xpath = null;

    /** OMDb request URLs (filled in the constructor from config.php) */
	private $_nodes = [];

    /**
     * Reads one API key from config.php ('' when it is not set).
     * First tries the global $site_config. On the live site config.php can be
     * loaded inside a function (router) or $site_config can be rebuilt later,
     * so the key is then not visible here. In that case the line is read
     * straight from backend/config.php (read only, the file is not included again).
     */
    private static function key(string $name): string {
        $v = $GLOBALS['site_config'][$name] ?? null;
        if (is_string($v) && trim($v) !== '')
            return trim($v);

        static $cfg = null;
        if ($cfg === null) {
            $path = __DIR__ . '/config.php';
            $cfg  = is_readable($path) ? (string) file_get_contents($path) : '';
        }
        $re = '/\$site_config\s*\[\s*[\'"]' . preg_quote($name, '/') . '[\'"]\s*\]\s*=\s*[\'"]([^\'"]*)[\'"]/';
        if ($cfg !== '' && preg_match($re, $cfg, $m))
            return trim($m[1]);
        return '';
    }

    public function __construct() {
        $omdb = self::key('OMDB_API_KEY');
        if ($omdb !== '')
            $this->_nodes[] = 'https://www.omdbapi.com/?apikey=' . rawurlencode($omdb) . '&i=%s';
    }

    private function initXPath(string $urlOrId): bool {
    $imdbId = preg_match('#(tt\d+)#', $urlOrId, $m) ? $m[1] : $urlOrId;
    $imdbUrl = "https://www.imdb.com/title/$imdbId/";

    $ch = curl_init($imdbUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_USERAGENT => "Mozilla/5.0"
    ]);

    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');

    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $html = curl_exec($ch);
    unset($ch);

    if (!$html) return false;

    libxml_use_internal_errors(true);
    $doc = new DOMDocument();
    $doc->loadHTML($html);
    libxml_clear_errors();
    $this->xpath = new DOMXPath($doc);
    return true;
}


    public function get($uri = null)
    {
        if (preg_match('#tt(\d+)#', $uri, $m)) {
            return $this->_try($m[0]);
        }
        return false;
    }

    private function _try($id)
    {
        for ($i = 0; $i < count($this->_nodes); $i++) {
            if ($data = $this->_request($id, $i)) {
                return $data;
            }
        }
        return false;
    }

    private function _request($id, $i)
    {
        $ch = curl_init();
        if ($ch) {
            curl_setopt($ch, CURLOPT_URL, sprintf($this->_nodes[$i], $id));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_USERAGENT, 'TT API Client v1.0');
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $data = curl_exec($ch);
            unset($ch);
            return !empty($data) ? $this->_parse($data) : false;
        }
        return false;
    }

//    private function _parse($data)
//    {
//        $info = json_decode($data);
//        return ($info && !isset($info->Error)) ? $info : false;
//    }


private function _parse($data)
{
    $info = json_decode($data);

    if (!$info || isset($info->Error)) {
        return false;
    }

    // Runtime
    if (!empty($info->Runtime) && $info->Runtime != "N/A") {
        $info->Runtime = $info->Runtime;
    } else {
        $info->Runtime = null;
    }

    // Director
    if (!empty($info->Director) && $info->Director != "N/A") {
        $info->Director = $info->Director;
    } else {
        $info->Director = null;
    }

    // Writer
    if (!empty($info->Writer) && $info->Writer != "N/A") {
        $info->Writer = $info->Writer;
    } else {
        $info->Writer = null;
    }

    return $info;
}
function tt_runtime($imdb)
{
    $data = tt_get_imdb_cache($imdb);

    if ($data && !empty($data->Runtime) && $data->Runtime !== "N/A") {
        return $data->Runtime;
    }

    return "N/A";
}
function tt_genre($imdb)
{
    $data = tt_get_imdb_cache($imdb);

    if ($data && !empty($data->Genre)) {
        return $data->Genre;
    }

    return "N/A";
}




    //===| Helpers for torrent-details.php compatibility
    public function getImage($poster, $id) {
        return (!empty($poster) && $poster !== "N/A")
            ? $poster
            : self::PLACEHOLDER;
    }

    public function getRating($rating) {
        return (!empty($rating) && $rating !== "N/A")
            ? $rating . "/10"
            : null;
    }

public function renderStars10($rating) {
    if (empty($rating) || $rating === "N/A") {
        return '<span class="no-rating">Not rated</span>';
    }

    $value = max(0, min(10, (float)$rating));
    $html = '<div class="stars" title="' . htmlspecialchars($rating) . '/10">';

    for ($i = 1; $i <= 10; $i++) {
        // how much of this star is filled (0-100%)
        $fill = max(0, min(1, $value - ($i - 1))) * 100;
        $html .= '<i class="fa fa-star star" style="--fill:' . round($fill) . '%"></i>';
    }

    $html .= ' <span class="rating-text">' . htmlspecialchars($rating) . '<span class="rating-max">/10</span></span></div>';
    return $html;
}


    public function getRated($rated) {
        return (!empty($rated) && $rated !== "N/A")
            ? $rated
            : "Unrated";
    }

    public function getReleased($released) {
        return (!empty($released) && $released !== "N/A")
            ? $released
            : "Unknown";
    }

    public function getUpdated($timestamp) {
        return !empty($timestamp)
            ? date("d-m-Y H:i", $timestamp)
            : "n/A";
    }

public function renderUnrated() {
    $html = '<div class="stars unrated">';
    for ($i = 1; $i <= 10; $i++) {
        $html .= '<i class="fa fa-star star" style="--fill:0%"></i>';
    }
    $html .= '</div>';
    return $html;
}

// ===| Cast images from IMDb
public function getCastImages(string $urlOrId, int $iLimit = 6): array {

    $imdbId = preg_match('#(tt\d+)#', $urlOrId, $m) ? $m[1] : $urlOrId;

    if ($this->xpath === null && !$this->initXPath($imdbId)) {

        return [];
    }

    $images = [];
    $nodes = $this->xpath->query('//section[@data-testid="title-cast"]//img[@alt]');
    if (!$nodes || $nodes->length === 0) return [];

    $count = 0;
    foreach ($nodes as $img) {
        $src = $img->getAttribute('src') ?: $img->getAttribute('data-src');
        $alt = $img->getAttribute('alt') ?: "Unknown";
        $images[$alt] = $src ?: self::PLACEHOLDER;
        if (++$count >= $iLimit) break;
    }
    return $images;
}

// ===| Trailer from TMDb + YouTube fallback
public function getTrailerUrl(string $urlOrId): ?string {

    $imdbId = preg_match('#(tt\d+)#', $urlOrId, $m) ? $m[1] : $urlOrId;

    $tmdbApiKey    = self::key('TMDB_API_KEY');
    $youtubeApiKey = self::key('YOUTUBE_API_KEY');
    if ($tmdbApiKey === '' && $youtubeApiKey === '')
        return null;

    // TMDb find
    $findUrl = "https://api.themoviedb.org/3/find/$imdbId?api_key={$tmdbApiKey}&external_source=imdb_id";
    $data    = $this->fetchJson($findUrl);

    $tmdbId = null;
    $type   = null;
    $title  = $imdbId;

    if (!empty($data['movie_results'][0]['id'])) {
        $tmdbId = $data['movie_results'][0]['id'];
        $type   = 'movie';
        $title  = $data['movie_results'][0]['title'] ?? $title;
    } elseif (!empty($data['tv_results'][0]['id'])) {
        $tmdbId = $data['tv_results'][0]['id'];
        $type   = 'tv';
        $title  = $data['tv_results'][0]['name'] ?? $title;
    }

    // TMDb videos
    if ($tmdbId && $type) {
        $videos = $this->fetchJson("https://api.themoviedb.org/3/$type/$tmdbId/videos?api_key={$tmdbApiKey}");
        if (!empty($videos['results'])) {
            foreach ($videos['results'] as $video) {
                if ($video['site'] === 'YouTube' && !empty($video['key'])) {
                    $vType = strtolower($video['type']);
                    if (in_array($vType, ['trailer','teaser'])) {
                        $videoId = $video['key'];

                        $videoInfoUrl = "https://www.googleapis.com/youtube/v3/videos?" . http_build_query([
                            "key"  => $youtubeApiKey,
                            "id"   => $videoId,
                            "part" => "status"
                        ]);
                        $info = $this->fetchJson($videoInfoUrl);

                        if (!empty($info['items'][0]['status']['privacyStatus']) &&
                            $info['items'][0]['status']['privacyStatus'] === 'public') {
                            return "https://www.youtube.com/watch?v=" . $videoId;
                        }
                    }
                }
            }
        }
    }

  // YouTube fallback imdbId
    $youtubeSearch = "https://www.googleapis.com/youtube/v3/search?" . http_build_query([
        "key"       => $youtubeApiKey,
        "q"         => $title . " trailer",
        "part"      => "snippet",
        "type"      => "video",
        "maxResults"=> 5, // small number keeps the API quota low
    ]);
    $yt = $this->fetchJson($youtubeSearch);

    if (!empty($yt['items'])) {
        foreach ($yt['items'] as $item) {
            if (!empty($item['id']['videoId'])) {
                $videoId = $item['id']['videoId'];

                $videoInfoUrl = "https://www.googleapis.com/youtube/v3/videos?" . http_build_query([
                    "key"  => $youtubeApiKey,
                    "id"   => $videoId,
                    "part" => "status"
                ]);
                $info = $this->fetchJson($videoInfoUrl);

                if (!empty($info['items'][0]['status']['privacyStatus']) &&
                    $info['items'][0]['status']['privacyStatus'] === 'public') {
                    return "https://www.youtube.com/watch?v=" . $videoId;
                }
            }
        }
    }

    return null;
}

// ===| Helper fetch
private function fetchJson(string $url): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 6,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    $res = curl_exec($ch);

    if ($res === false) {
        error_log("fetchJson: curl error for $url -> " . curl_error($ch));
        unset($ch);
        return [];
    }

    unset($ch);

    $decoded = json_decode($res, true);
    if (!is_array($decoded)) {
        error_log("fetchJson: invalid JSON for $url -> " . substr($res, 0, 200));
        return [];
    }

    return $decoded;
  }
}
?>