<?php
#================================#
#  TTTMDB - TMDB scraper (TT)    #
#  Smjestiti u: backend/         #
#  Kompatibilno sa PHP 8.1 - 8.5 #
#================================#
#
# Potrebne postavke u config.php (vidi tmdb-config-snippet.txt):
#   $site_config['TMDB_API_KEY']    - v3 API key           (ili)
#   $site_config['TMDB_READ_TOKEN'] - v4 Read Access Token (preferirano)
#   $site_config['TMDB_LANGUAGE']   - npr. 'en-US'
#   $site_config['TMDB_REGION']     - npr. 'US' (za PG-13 / R oznake)
#   $site_config['TMDB_CACHE_TTL']  - sekunde (default 604800 = 7 dana)

final class TTTMDB
{
    public const API_BASE  = 'https://api.themoviedb.org/3';
    public const IMG_BASE  = 'https://image.tmdb.org/t/p/';
    private const CACHE_VER = 'v1';

    private string $apiKey;
    private string $token;
    private string $language;
    private string $region;
    private int $ttl;
    private ?object $cache;

    /** Zadnja greska (za staff dijagnostiku, NE prikazivati obicnim korisnicima). */
    public string $lastError = '';

    public function __construct(array $config, ?object $cache = null)
    {
        $this->apiKey = trim((string)($config['TMDB_API_KEY'] ?? ''));
        $this->token  = trim((string)($config['TMDB_READ_TOKEN'] ?? ''));

        $lang = (string)($config['TMDB_LANGUAGE'] ?? 'en-US');
        $this->language = preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $lang) ? $lang : 'en-US';

        $region = strtoupper((string)($config['TMDB_REGION'] ?? 'US'));
        $this->region = preg_match('/^[A-Z]{2}$/', $region) ? $region : 'US';

        $ttl = (int)($config['TMDB_CACHE_TTL'] ?? 604800);
        $this->ttl = $ttl > 300 ? $ttl : 604800;

        $this->cache = $cache;
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '' || $this->token !== '';
    }

    public static function cacheKey(int $torrentId): string
    {
        return 'tmdb_' . self::CACHE_VER . '_' . $torrentId;
    }

    /* ============================================================
     *  HELPERI ZA VALIDACIJU (koriste ih upload / edit / details)
     * ============================================================ */

    /** Prepoznaje IMDb (tt1234567) ili TMDB (themoviedb.org/movie/123) referencu. */
    public static function parseRef(string $ref): ?array
    {
        $ref = trim($ref);
        if ($ref === '' || strlen($ref) > 300) {
            return null;
        }
        if (preg_match('~themoviedb\.org/(movie|tv)/(\d{1,9})~i', $ref, $m)
            || preg_match('~^tmdb:(movie|tv):(\d{1,9})$~i', $ref, $m)) {
            return ['source' => 'tmdb', 'media' => strtolower($m[1]), 'id' => (int)$m[2]];
        }
        if (preg_match('~(?<![A-Za-z0-9])(tt\d{6,10})(?!\d)~i', $ref, $m)) {
            return ['source' => 'imdb', 'id' => strtolower($m[1])];
        }
        return null;
    }

    /** Vraca "ocisceni" link za spremanje u bazu, ili null ako nije validan. */
    public static function canonicalRef(string $ref): ?string
    {
        $p = self::parseRef($ref);
        if ($p === null) {
            return null;
        }
        return $p['source'] === 'imdb'
            ? 'https://www.imdb.com/title/' . $p['id'] . '/'
            : 'https://www.themoviedb.org/' . $p['media'] . '/' . $p['id'];
    }

    /** Dozvoljava samo http(s) URL bez opasnih znakova (blokira javascript:, data: ...). */
    public static function safeUrl(?string $url, int $max = 500): string
    {
        $url = trim((string)$url);
        if ($url === '' || strlen($url) > $max) {
            return '';
        }
        if (preg_match('/[\x00-\x20"\'<>\\\\`]/', $url)) {
            return '';
        }
        if (!preg_match('~^https?://~i', $url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return '';
        }
        return $url;
    }

    /** Skracuje naziv releasea u [naslov, godina, medij]. */
    public static function guessTitle(string $name): array
    {
        $n = preg_replace('/\.torrent$/i', '', $name);
        $n = trim(preg_replace('/\s+/', ' ', str_replace(['.', '_'], ' ', (string)$n)));

        $len   = strlen($n);
        $media = 'movie';
        $year  = '';

        // Pozicija prvog "kvalitet" tokena (1080p, WEB-DL, BluRay...)
        $q = $len;
        if (preg_match('/\b(480p|576p|720p|1080p|2160p|4k|uhd|web[- ]?dl|webrip|bluray|blu-ray|brrip|bdrip|hdrip|hdtv|dvdrip|dvd|remux|hdcam|cam|ts)\b/i', $n, $m, PREG_OFFSET_CAPTURE)) {
            $q = $m[0][1];
        }

        $cut = $q;
        if (preg_match('/\bS\d{1,2}(E\d{1,3})?\b/i', $n, $m, PREG_OFFSET_CAPTURE) && $m[0][1] < $q) {
            $media = 'tv';
            $cut   = $m[0][1];
        } elseif (preg_match_all('/(?<!\d)((?:19|20)\d{2})(?!\d)/', $n, $mm, PREG_OFFSET_CAPTURE)) {
            foreach ($mm[1] as $hit) {
                if ($hit[1] > 0 && $hit[1] < $q) {
                    $year = $hit[0];
                    $cut  = $hit[1];
                }
            }
        }

        $title = trim(substr($n, 0, $cut), " -([\t");
        return [$title, $year, $media];
    }

    /* ============================================================
     *  GLAVNA METODA
     * ============================================================ */

    /**
     * Vraca normalizovane podatke o filmu/seriji ili null.
     *
     * @param int    $torrentId   ID torrenta (kljuc za cache)
     * @param string $ref         sadrzaj polja torrents.imdb (IMDb/TMDB link) - moze biti prazan
     * @param string $releaseName naziv torrenta (koristi se samo kad je $ref prazan)
     */
    public function lookup(int $torrentId, string $ref, string $releaseName, bool $refresh = false): ?array
    {
        $key = self::cacheKey($torrentId);
        $sig = md5($ref . '|' . ($ref === '' ? $releaseName : ''));

        if (!$refresh && $this->cache !== null) {
            $c = $this->cache->Get($key, $this->ttl);
            if (is_array($c) && ($c['sig'] ?? '') === $sig) {
                if (empty($c['miss'])) {
                    return is_array($c['data'] ?? null) ? $c['data'] : null;
                }
                // "miss" se pamti kratko da ne udaramo API na svaki pageview
                if ((time() - (int)($c['stored'] ?? 0)) < (int)($c['retry'] ?? 3600)) {
                    return null;
                }
            }
        }

        $data  = null;
        $retry = 3600;

        $p = self::parseRef($ref);
        if ($p === null) {
            [$title, $year, $media] = self::guessTitle($releaseName);
            if ($title !== '') {
                $data = $this->fromSearch($title, $year, $media);
            }
        } elseif ($p['source'] === 'imdb') {
            $found = $this->findByImdb($p['id']);
            if ($found !== null) {
                $data = $this->fetchDetails($found[0], $found[1]);
            }
        } else {
            $data = $this->fetchDetails($p['media'], $p['id']);
        }

        if ($data === null && $this->lastError !== '') {
            $retry = 300; // mrezna / auth greska: probaj opet za 5 min
        }

        if ($this->cache !== null) {
            $this->cache->Set($key, $data !== null
                ? ['sig' => $sig, 'data' => $data]
                : ['sig' => $sig, 'miss' => true, 'stored' => time(), 'retry' => $retry], $this->ttl);
        }

        return $data;
    }

    /* ============================================================
     *  TMDB pozivi
     * ============================================================ */

    private function request(string $path, array $params = []): ?array
    {
        $this->lastError = '';

        if (!$this->isConfigured()) {
            $this->lastError = 'TMDB API key / token is not set in config.php.';
            return null;
        }
        if (!function_exists('curl_init')) {
            $this->lastError = 'PHP cURL extension is not available.';
            return null;
        }

        $headers = ['Accept: application/json'];
        if ($this->token !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        } else {
            $params['api_key'] = $this->apiKey;
        }

        $url = self::API_BASE . $path . ($params ? '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986) : '');

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_USERAGENT      => 'TorrentTrader-TTTMDB/1.0',
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err  = curl_error($ch);
        unset($ch); // curl_close() je deprecated u PHP 8.5

        if ($body === false || $body === '') {
            $this->lastError = 'No response from TMDB' . ($err !== '' ? ' (' . $err . ')' : '') . '.';
            return null;
        }
        if ($code === 401) {
            $this->lastError = 'TMDB rejected the API key/token (HTTP 401).';
            return null;
        }
        if ($code === 429) {
            $this->lastError = 'TMDB rate limit reached (HTTP 429).';
            return null;
        }
        if ($code !== 200) {
            $this->lastError = 'TMDB returned HTTP ' . $code . '.';
            return null;
        }

        $json = json_decode($body, true);
        if (!is_array($json)) {
            $this->lastError = 'Invalid JSON from TMDB.';
            return null;
        }
        return $json;
    }

    private function findByImdb(string $imdbId): ?array
    {
        $r = $this->request('/find/' . rawurlencode($imdbId), [
            'external_source' => 'imdb_id',
            'language'        => $this->language,
        ]);
        if ($r === null) {
            return null;
        }
        if (!empty($r['movie_results'][0]['id'])) {
            return ['movie', (int)$r['movie_results'][0]['id']];
        }
        if (!empty($r['tv_results'][0]['id'])) {
            return ['tv', (int)$r['tv_results'][0]['id']];
        }
        return null;
    }

    private function fromSearch(string $title, string $year, string $media): ?array
    {
        foreach ([$media, $media === 'movie' ? 'tv' : 'movie'] as $type) {
            $params = ['query' => $title, 'language' => $this->language, 'include_adult' => 'false'];
            if ($year !== '' && $type === 'movie') {
                $params['year'] = $year;
            }
            $r = $this->request('/search/' . $type, $params);
            if ($r === null) {
                return null;
            }
            if (!empty($r['results'][0]['id'])) {
                return $this->fetchDetails($type, (int)$r['results'][0]['id']);
            }
        }
        return null;
    }

    private function fetchDetails(string $media, int $id): ?array
    {
        if (($media !== 'movie' && $media !== 'tv') || $id <= 0) {
            return null;
        }
        $append = $media === 'movie'
            ? 'credits,videos,release_dates,external_ids'
            : 'credits,videos,content_ratings,external_ids';

        $raw = $this->request('/' . $media . '/' . $id, [
            'language'               => $this->language,
            'append_to_response'     => $append,
            'include_video_language' => substr($this->language, 0, 2) . ',en,null',
        ]);

        return $raw === null ? null : $this->normalize($raw, $media);
    }

    /* ============================================================
     *  Normalizacija
     * ============================================================ */

    public static function img(?string $path, string $size): string
    {
        $path = (string)$path;
        if (!preg_match('~^/[A-Za-z0-9_\-]+\.(jpg|jpeg|png|webp)$~i', $path)) {
            return '';
        }
        return self::IMG_BASE . $size . $path;
    }

    private function normalize(array $raw, string $media): array
    {
        $isTv  = $media === 'tv';
        $title = (string)($raw[$isTv ? 'name' : 'title'] ?? '');
        $date  = (string)($raw[$isTv ? 'first_air_date' : 'release_date'] ?? '');
        $year  = preg_match('/^(\d{4})/', $date, $m) ? $m[1] : '';

        $runtime = $isTv ? (int)($raw['episode_run_time'][0] ?? 0) : (int)($raw['runtime'] ?? 0);

        $genres = [];
        foreach ((array)($raw['genres'] ?? []) as $g) {
            if (!empty($g['name'])) {
                $genres[] = (string)$g['name'];
            }
        }

        // Certifikat (PG-13, R, TV-MA ...)
        $cert = '';
        if (!$isTv) {
            foreach ((array)($raw['release_dates']['results'] ?? []) as $rr) {
                if (($rr['iso_3166_1'] ?? '') === $this->region) {
                    foreach ((array)($rr['release_dates'] ?? []) as $rd) {
                        if (!empty($rd['certification'])) {
                            $cert = (string)$rd['certification'];
                            break 2;
                        }
                    }
                }
            }
        } else {
            foreach ((array)($raw['content_ratings']['results'] ?? []) as $rr) {
                if (($rr['iso_3166_1'] ?? '') === $this->region && !empty($rr['rating'])) {
                    $cert = (string)$rr['rating'];
                    break;
                }
            }
        }

        // Director / Writer
        $directors = [];
        $writers   = [];
        foreach ((array)($raw['credits']['crew'] ?? []) as $c) {
            $job  = (string)($c['job'] ?? '');
            $name = (string)($c['name'] ?? '');
            if ($name === '') {
                continue;
            }
            if ($job === 'Director' && !in_array($name, $directors, true)) {
                $directors[] = $name;
            } elseif (in_array($job, ['Writer', 'Screenplay', 'Story', 'Characters', 'Novel'], true)
                && !in_array($name, $writers, true)) {
                $writers[] = $name;
            }
        }
        if ($isTv) {
            $directors = [];
            foreach ((array)($raw['created_by'] ?? []) as $c) {
                if (!empty($c['name'])) {
                    $directors[] = (string)$c['name'];
                }
            }
        }

        // Cast (prvih 8, prednost imaju oni sa slikom)
        $withPhoto = [];
        $noPhoto   = [];
        foreach ((array)($raw['credits']['cast'] ?? []) as $c) {
            if (empty($c['name'])) {
                continue;
            }
            $item = [
                'name'      => (string)$c['name'],
                'character' => (string)($c['character'] ?? ''),
                'photo'     => self::img($c['profile_path'] ?? '', 'w185'),
            ];
            if ($item['photo'] !== '') {
                $withPhoto[] = $item;
            } else {
                $noPhoto[] = $item;
            }
        }
        $cast = array_slice(array_merge($withPhoto, $noPhoto), 0, 8);

        // Trailer (YouTube): Trailer > Teaser, official ima prednost
        $trailer = null;
        $best    = -1;
        foreach ((array)($raw['videos']['results'] ?? []) as $v) {
            if (($v['site'] ?? '') !== 'YouTube' || !preg_match('/^[A-Za-z0-9_\-]{6,15}$/', (string)($v['key'] ?? ''))) {
                continue;
            }
            $score = 0;
            $type  = (string)($v['type'] ?? '');
            if ($type === 'Trailer') {
                $score += 10;
            } elseif ($type === 'Teaser') {
                $score += 4;
            } else {
                continue;
            }
            if (!empty($v['official'])) {
                $score += 5;
            }
            if ($score > $best) {
                $best    = $score;
                $trailer = ['key' => (string)$v['key'], 'name' => (string)($v['name'] ?? 'Trailer')];
            }
        }

        $imdbId = (string)($raw['external_ids']['imdb_id'] ?? ($raw['imdb_id'] ?? ''));
        if (!preg_match('/^tt\d{6,10}$/', $imdbId)) {
            $imdbId = '';
        }

        return [
            'tmdb_id'    => (int)($raw['id'] ?? 0),
            'media'      => $media,
            'title'      => $title,
            'year'       => $year,
            'released'   => $date,
            'runtime'    => $runtime,
            'rating'     => round((float)($raw['vote_average'] ?? 0), 1),
            'votes'      => (int)($raw['vote_count'] ?? 0),
            'certificate'=> $cert,
            'genres'     => array_slice($genres, 0, 5),
            'overview'   => (string)($raw['overview'] ?? ''),
            'poster'     => self::img($raw['poster_path'] ?? '', 'w500'),
            'directors'  => array_slice($directors, 0, 3),
            'writers'    => array_slice($writers, 0, 4),
            'cast'       => $cast,
            'trailer'    => $trailer,
            'imdb_id'    => $imdbId,
            'tmdb_url'   => 'https://www.themoviedb.org/' . $media . '/' . (int)($raw['id'] ?? 0),
            'imdb_url'   => $imdbId !== '' ? 'https://www.imdb.com/title/' . $imdbId . '/' : '',
            'fetched_at' => time(),
        ];
    }
}

/* ================================================================
 *  OPSTI SIGURNOSNI HELPERI
 * ================================================================ */

if (!function_exists('tt_h')) {
    /** Skraceni htmlspecialchars koji je siguran za null (PHP 8.1+ deprecation). */
    function tt_h($s): string
    {
        return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('tt_safe_return')) {
    /** Sprecava open-redirect: dozvoljava samo relativne putanje na ovom sajtu. */
    function tt_safe_return(string $url, string $default): string
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 300) {
            return $default;
        }
        if (!preg_match('~^/?[A-Za-z0-9_][A-Za-z0-9_\-./]*(\?[A-Za-z0-9_\-=&%.\[\]]*)?$~', $url)) {
            return $default;
        }
        return $url;
    }
}

if (!function_exists('tt_is_safe_scrape_url')) {
    /**
     * SSRF zastita za scrape externih trackera: samo http/https/udp na javne IP adrese
     * (blokira localhost, 192.168.x.x, 10.x.x.x, 169.254.x.x ...).
     */
    function tt_is_safe_scrape_url(string $url): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) {
            return false;
        }
        if (!in_array(strtolower($parts['scheme']), ['http', 'https', 'udp'], true)) {
            return false;
        }
        $host = trim($parts['host'], '[]');
        $ips  = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (!$ips) {
            return false;
        }
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }
        return true;
    }
}
