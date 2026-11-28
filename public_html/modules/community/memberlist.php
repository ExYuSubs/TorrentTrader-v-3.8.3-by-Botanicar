<?php
#================================#
#       TorrentTrader 3.8.3      #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#

require_once 'backend/functions.php';
dbconn();
loggedinonly();

if (($CURUSER['edit_users'] ?? 'no') === 'no') {
    show_error_msg("Info . . . ",
        "<div class='forumInfo' style='text-align:center;padding:30px 10px'>"
        . "<i class='fa-solid fa-user-lock' style='font-size:256px;line-height:1;color:#e74c3c'></i><br><br>"
        . "<b>Ova funkcija je samo za ve&#263;i rang nego &#353;to je va&#353;.</b></div>", 1);
    exit;
}

/* ============================================================
 *  POMOCNE FUNKCIJE
 * ============================================================ */
if (!function_exists('ml_h')) {
    function ml_h($s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('ml_url')) {
    function ml_url(array $params, int $page = 1): string
    {
        if ($page > 1) {
            $params['page'] = $page;
        }
        $qs = http_build_query($params);
        return 'memberlist.php' . ($qs !== '' ? '?' . $qs : '');
    }
}

if (!function_exists('ml_ts')) {
    function ml_ts($dt): int
    {
        $dt = (string) $dt;
        if ($dt === '' || str_starts_with($dt, '0000-00-00')) {
            return 0;
        }
        $ts = strtotime($dt . ' UTC');
        return $ts === false ? 0 : $ts;
    }
}

if (!function_exists('ml_ago')) {
    function ml_ago($dt): string
    {
        $ts = ml_ts($dt);
        if ($ts === 0) {
            return 'Nikad';
        }
        $d = time() - $ts;
        if ($d < 60)        return 'upravo sada';
        if ($d < 3600)      return 'prije ' . floor($d / 60) . ' min';
        if ($d < 86400)     return 'prije ' . floor($d / 3600) . ' h';
        if ($d < 86400 * 30) {
            $n = (int) floor($d / 86400);
            return 'prije ' . $n . ($n === 1 ? ' dan' : ' dana');
        }
        return date('d.m.Y', $ts);
    }
}

if (!function_exists('ml_flag')) {
    function ml_flag(array $row): string
    {
        $name = trim((string) ($row['cname'] ?? ''));
        if ($name === '') {
            return "<span class='ml-flag-unknown'><i class='fa-solid fa-globe'></i></span><span>Nepoznato</span>";
        }
        $title = ml_h($name);
        $code  = strtolower(trim((string) ($row['domain'] ?? '')));

        // Ne-ISO kodovi iz tabele countries (isto kao u V1 koji radi)
        if ($code === 'gb') {
            $code = 'gb-eng';          // id 100 "England"
        } else {
            $map  = ['uk' => 'gb', 'yu' => 'rs', 'su' => 'ru', 'an' => 'cw'];
            $code = $map[$code] ?? $code;
        }

        if (preg_match('/^[a-z]{2}(-[a-z]{3})?$/', $code)) {
            $flag = "<span class='fi fi-{$code} ml-fi' title='{$title}' role='img' aria-label='{$title}'></span>";
        } else {
            $flag = "<span class='ml-flag-unknown'><i class='fa-solid fa-globe'></i></span>";
        }
        return $flag . "<span>{$title}</span>";
    }
}

if (!function_exists('ml_avatar')) {
    function ml_avatar(array $row): string
    {
        $av = trim((string) ($row['avatar'] ?? ''));
        $username = (string) ($row['username'] ?? '?');
        $hue = crc32($username) % 360;
        $initials = ml_h(mb_strtoupper(mb_substr($username, 0, 2)));
        $fallback = "<span class='ml-initials' style='--ah:{$hue}'>{$initials}</span>";

        if ($av !== '' && preg_match('~^(https?://|/|[\w\-./]+$)~i', $av) && stripos($av, 'javascript:') === false) {
            return "<img src='" . ml_h($av) . "' alt='" . ml_h($username) . "' loading='lazy' "
                . "onerror=\"this.style.display='none';this.nextElementSibling.style.display='flex';\">"
                . str_replace("class='ml-initials'", "class='ml-initials' style='display:none;--ah:{$hue}'", $fallback);
        }
        return $fallback;
    }
}

if (!function_exists('ml_ratio')) {
    function ml_ratio($up, $down): array
    {
        $up = (float) $up;
        $down = (float) $down;
        if ($down > 0) {
            $r = $up / $down;
            $cls = $r < 0.5 ? 'bad' : ($r < 1 ? 'mid' : 'good');
            if ($r >= 1000000) return [number_format($r / 1000000, 1) . 'M', $cls];
            if ($r >= 1000)    return [number_format($r / 1000, 1) . 'k', $cls];
            return [number_format($r, 2), $cls];
        }
        return $up > 0 ? ['&infin;', 'good'] : ['&mdash;', 'none'];
    }
}

/* ============================================================
 *  ULAZNI PARAMETRI (PHP 8.5 safe)
 * ============================================================ */
$search = mb_substr(trim((string) ($_GET['search'] ?? '')), 0, 40);
$class  = (int) ($_GET['class'] ?? 0);
$letter = strtolower(trim((string) ($_GET['letter'] ?? '')));
if (!preg_match('/^[a-z]$/', $letter)) {
    $letter = '';
}
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perpage = 48; // djeljivo sa 2, 3, 4 i 6 kolona -> grid uvijek pun

$where  = ["u.status = 'confirmed'"];
$params = [];

if ($search !== '') {
    $where[] = 'u.username LIKE ' . sqlesc('%' . addcslashes($search, '%_\\') . '%');
    $params['search'] = $search;
} elseif ($letter !== '') {
    $where[] = 'u.username LIKE ' . sqlesc($letter . '%');
    $params['letter'] = $letter;
}
if ($class > 0) {
    $where[] = 'u.class = ' . $class;
    $params['class'] = $class;
}
$whereSql = implode(' AND ', $where);

/* ============================================================
 *  BROJANJE + STRANICE
 * ============================================================ */
$res   = SQL_Query_exec("SELECT COUNT(*) FROM users u WHERE {$whereSql}");
$row   = $res ? mysqli_fetch_row($res) : null;
$total = (int) ($row[0] ?? 0);
$pages = max(1, (int) ceil($total / $perpage));
if ($page > $pages) {
    $page = $pages;
}
$offset = ($page - 1) * $perpage;

/* ============================================================
 *  GRUPE (za select)
 * ============================================================ */
$groups = [];
$gres = SQL_Query_exec("SELECT group_id, level FROM `groups` ORDER BY group_id");
if ($gres) {
    while ($g = mysqli_fetch_assoc($gres)) {
        $groups[] = $g;
    }
}

/* ============================================================
 *  CLANOVI (jedan upit, bez N+1 upita za zemlje)
 *  Aliasi moraju odgovarati onome sto citaju ml_flag(),
 *  ml_avatar() i kartica: cname, domain, avatar,
 *  uploaded, downloaded, donated, warned.
 * ============================================================ */
$members = [];
$mres = SQL_Query_exec(
    "SELECT u.id, u.username, u.added, u.last_access, u.class,
            u.avatar, u.uploaded, u.downloaded, u.donated, u.warned,
            g.level,
            c.name AS cname, c.domain
       FROM users u
  LEFT JOIN `groups` g  ON g.group_id = u.class
  LEFT JOIN countries c ON c.id = u.country
      WHERE {$whereSql}
   ORDER BY u.username
      LIMIT {$offset}, {$perpage}"
);
if ($mres) {
    while ($m = mysqli_fetch_assoc($mres)) {
        $members[] = $m;
    }
}

/* ============================================================
 *  PAGINACIJA (fancy: prva / prethodna / prozor / zadnja + skok)
 * ============================================================ */
$pagination = '';
if ($pages > 1) {
    $win   = 2;
    $start = max(1, $page - $win);
    $end   = min($pages, $page + $win);

    $pagination .= "<nav class='ml-pager'>";
    $pagination .= $page > 1
        ? "<a class='ml-pg ml-pg-nav' href='" . ml_h(ml_url($params, $page - 1)) . "'><i class='fa-solid fa-chevron-left'></i><span>Previous</span></a>"
        : "<span class='ml-pg ml-pg-nav is-disabled'><i class='fa-solid fa-chevron-left'></i><span>Previous</span></span>";

    $pagination .= "<div class='ml-pg-nums'>";
    if ($start > 1) {
        $pagination .= "<a class='ml-pg' href='" . ml_h(ml_url($params, 1)) . "'>1</a>";
        if ($start > 2) {
            $pagination .= "<span class='ml-pg-dots'>&hellip;</span>";
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        $pagination .= $i === $page
            ? "<span class='ml-pg is-active'>{$i}</span>"
            : "<a class='ml-pg' href='" . ml_h(ml_url($params, $i)) . "'>{$i}</a>";
    }
    if ($end < $pages) {
        if ($end < $pages - 1) {
            $pagination .= "<span class='ml-pg-dots'>&hellip;</span>";
        }
        $pagination .= "<a class='ml-pg' href='" . ml_h(ml_url($params, $pages)) . "'>{$pages}</a>";
    }
    $pagination .= "</div>";

    $pagination .= $page < $pages
        ? "<a class='ml-pg ml-pg-nav' href='" . ml_h(ml_url($params, $page + 1)) . "'><span>Next</span><i class='fa-solid fa-chevron-right'></i></a>"
        : "<span class='ml-pg ml-pg-nav is-disabled'><span>Next</span><i class='fa-solid fa-chevron-right'></i></span>";
    $pagination .= "</nav>";

    // skok na stranicu
    $pagination .= "<form class='ml-jump' method='get' action='memberlist.php'>";
    foreach ($params as $k => $v) {
        $pagination .= "<input type='hidden' name='" . ml_h($k) . "' value='" . ml_h($v) . "'>";
    }
    $pagination .= "<span>Stranica</span><input type='number' name='page' min='1' max='{$pages}' value='{$page}'>"
        . "<span>od <span class='ml-num'>{$pages}</span></span><button type='submit'><i class='fa-solid fa-arrow-right'></i></button></form>";
}

/* ============================================================
 *  ISPIS
 * ============================================================ */
stdhead(T_("USERS"));
begin_frame(T_("USERS"));
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flag-icons@7.2.3/css/flag-icons.min.css">
<style>
/* ============ DARK (podrazumijevano) ============ */
.ml-wrap{
    --ml-card:#15171c; --ml-card2:#1b1e24; --ml-text:#e8eaee; --ml-muted:#9aa2ae;
    --ml-border:rgba(255,255,255,.07); --ml-soft:rgba(255,255,255,.035);
    --ml-a1:#7c5cff; --ml-a2:#d63ea8; --ml-shadow:0 8px 22px rgba(0,0,0,.55);
    --ml-banner-l:24%; --ml-banner-s:45%;
    color:var(--ml-text); font-size:14px; padding:6px 2px 20px;
}
/* ============ LIGHT (samo ako je tema svijetla) ============ */
html[data-theme="light"] .ml-wrap, body[data-theme="light"] .ml-wrap{
    --ml-card:#ffffff; --ml-card2:#f6f7fb; --ml-text:#1f2937; --ml-muted:#6b7280;
    --ml-border:rgba(15,23,42,.09); --ml-soft:rgba(15,23,42,.04);
    --ml-shadow:0 8px 22px rgba(17,24,39,.08);
    --ml-banner-l:55%; --ml-banner-s:75%;
}
.ml-wrap *{box-sizing:border-box}
.ml-wrap b,.ml-wrap strong{background:none!important;color:inherit}

/* ---------- toolbar ---------- */
.ml-toolbar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;background:var(--ml-card);
    border:1px solid var(--ml-border);border-radius:10px;padding:12px;box-shadow:var(--ml-shadow);margin-bottom:16px}
.ml-field{position:relative;flex:1 1 260px}
.ml-field i,.ml-select i{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--ml-muted);pointer-events:none;z-index:1}
.ml-wrap .ml-field input,.ml-wrap .ml-select select{width:100%;height:42px;border-radius:8px;border:1px solid var(--ml-border);
    background:var(--ml-card2);color:var(--ml-text);padding:0 14px 0 40px;font-size:14px;outline:none;transition:.2s;box-shadow:none}
.ml-wrap .ml-field input::placeholder{color:var(--ml-muted);opacity:1}
.ml-select{position:relative;flex:0 1 220px}
.ml-select select{appearance:none;cursor:pointer}
.ml-select option{background:var(--ml-card);color:var(--ml-text)}
.ml-wrap .ml-field input:focus,.ml-wrap .ml-select select:focus{border-color:var(--ml-a1);box-shadow:0 0 0 3px rgba(124,92,255,.22)}
.ml-btn{height:42px;border:0;border-radius:8px;padding:0 22px;font-weight:700;cursor:pointer;color:#fff;
    background:linear-gradient(135deg,var(--ml-a1),var(--ml-a2));transition:.2s}
.ml-btn:hover{transform:translateY(-2px);filter:brightness(1.1)}
.ml-reset{height:42px;display:inline-flex;align-items:center;gap:6px;padding:0 14px;border-radius:8px;
    color:var(--ml-muted)!important;text-decoration:none!important;border:1px dashed var(--ml-border)}
.ml-reset:hover{color:var(--ml-text)!important}

/* ---------- A-Z ---------- */
.ml-az{display:flex;flex-wrap:wrap;justify-content:center;gap:6px;margin:0 0 14px}
.ml-az a,.ml-az span{min-width:36px;height:36px;padding:0 10px;display:inline-flex;align-items:center;justify-content:center;
    border-radius:8px;font-weight:700;text-decoration:none!important;color:var(--ml-text)!important;
    background:var(--ml-card);border:1px solid var(--ml-border);transition:.18s}
.ml-az a:hover{transform:translateY(-3px);border-color:var(--ml-a1);color:#fff!important;background:var(--ml-card2)}
.ml-az .is-active{color:#fff!important;border-color:transparent;background:linear-gradient(135deg,var(--ml-a1),var(--ml-a2))}

.ml-summary{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;
    color:var(--ml-muted);margin:0 4px 14px}
.ml-summary .ml-num{color:var(--ml-text);font-weight:800}

/* ---------- grid ---------- */
.ml-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:16px}
.ml-card{position:relative;background:var(--ml-card);border:1px solid var(--ml-border);border-radius:10px;
    overflow:hidden;box-shadow:var(--ml-shadow);text-align:center;display:flex;flex-direction:column;min-width:0;
    transition:transform .25s ease, box-shadow .25s ease, border-color .25s ease;
    animation:mlIn .45s ease both;animation-delay:calc(var(--i) * 25ms)}
@keyframes mlIn{from{opacity:0;transform:translateY(14px) scale(.98)}to{opacity:1;transform:none}}
.ml-card:hover{transform:translateY(-6px);border-color:hsla(var(--gh),70%,55%,.45);box-shadow:0 14px 30px rgba(0,0,0,.5)}
.ml-banner{height:72px;background:
    radial-gradient(circle at 20% 20%,rgba(255,255,255,.12),transparent 45%),
    linear-gradient(135deg,hsl(var(--gh),var(--ml-banner-s),var(--ml-banner-l)),hsl(calc(var(--gh) + 50),var(--ml-banner-s),calc(var(--ml-banner-l) - 6%)))}
.ml-badge-top{position:absolute;top:10px;right:10px;display:flex;gap:5px}
.ml-badge-top span{width:26px;height:26px;border-radius:50%;display:flex;align-items:center;justify-content:center;
    background:rgba(0,0,0,.4);color:#fff;font-size:12px}

.ml-ava{position:relative;width:100px;height:100px;margin:-50px auto 8px;border-radius:50%;padding:3px;
    background:conic-gradient(from 0deg,hsl(var(--gh),70%,55%),var(--ml-a2),hsl(calc(var(--gh) + 120),70%,55%),hsl(var(--gh),70%,55%))}
.ml-card:hover .ml-ava{animation:mlSpin 2.5s linear infinite}
.ml-card:hover .ml-ava > *{animation:mlSpin 2.5s linear infinite reverse}
@keyframes mlSpin{to{transform:rotate(360deg)}}
.ml-ava img,.ml-initials{width:100%;height:100%;border-radius:50%;object-fit:cover;border:4px solid var(--ml-card);display:block;
    background:var(--ml-card2);color:transparent;font-size:0}
.ml-wrap .ml-initials{display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:800;color:#fff;
    background:linear-gradient(135deg,hsl(var(--ah),45%,38%),hsl(calc(var(--ah) + 40),45%,28%))}
.ml-dot{position:absolute;right:7px;bottom:7px;width:17px;height:17px;border-radius:50%;border:3px solid var(--ml-card);background:#5b6170;z-index:2}
.ml-dot.on{background:#22c55e;animation:mlPulse 2s infinite}
@keyframes mlPulse{0%{box-shadow:0 0 0 0 rgba(34,197,94,.6)}70%{box-shadow:0 0 0 10px rgba(34,197,94,0)}100%{box-shadow:0 0 0 0 rgba(34,197,94,0)}}

.ml-name{font-size:16px;font-weight:800;padding:0 12px;word-break:break-word}
.ml-name a{text-decoration:none!important}
.ml-group{display:inline-block;margin:6px auto 8px;padding:3px 12px;border-radius:999px;font-size:11px;font-weight:700;
    letter-spacing:.06em;text-transform:uppercase;color:hsl(var(--gh),85%,74%);background:hsla(var(--gh),70%,50%,.16);
    border:1px solid hsla(var(--gh),70%,60%,.25)}
html[data-theme="light"] .ml-group,body[data-theme="light"] .ml-group{color:hsl(var(--gh),70%,40%)}
.ml-country{display:flex;justify-content:center;align-items:center;gap:7px;color:var(--ml-muted);font-size:13px;margin-bottom:12px}
.ml-fi{width:22px!important;height:16px;border-radius:3px;background-size:cover;box-shadow:0 0 0 1px var(--ml-border)}
.ml-flag-unknown{color:var(--ml-muted)}

.ml-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));margin:0 12px;border-radius:8px;background:var(--ml-card2);border:1px solid var(--ml-border)}
.ml-stats div{padding:8px 2px;min-width:0}
.ml-stats div + div{border-left:1px solid var(--ml-border)}
.ml-stats small{display:block;font-size:10px;text-transform:uppercase;letter-spacing:.04em;color:var(--ml-muted);white-space:nowrap}
.ml-stats b{display:block;font-size:12px;color:var(--ml-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ml-stats .fa-arrow-up{color:#22c55e}.ml-stats .fa-arrow-down{color:#ef4444}.ml-stats .fa-scale-balanced{color:#a78bfa}
.ml-wrap .ml-r-good{color:#4ade80}.ml-wrap .ml-r-mid{color:#fbbf24}.ml-wrap .ml-r-bad{color:#f87171}.ml-wrap .ml-r-none{color:var(--ml-muted)}

.ml-meta{display:flex;justify-content:space-between;gap:8px;padding:10px 14px 0;font-size:12px;color:var(--ml-muted)}
.ml-meta span{display:flex;align-items:center;gap:5px;white-space:nowrap}
.ml-actions{display:flex;gap:8px;padding:12px;margin-top:auto}
.ml-actions a{flex:1;height:34px;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;gap:6px;
    font-weight:700;font-size:13px;text-decoration:none!important;transition:.18s}
.ml-act-p{color:#fff!important;background:linear-gradient(135deg,hsl(var(--gh),50%,38%),hsl(calc(var(--gh) + 50),50%,32%))}
.ml-act-m{color:var(--ml-text)!important;background:var(--ml-card2);border:1px solid var(--ml-border)}
.ml-actions a:hover{transform:translateY(-2px);filter:brightness(1.15)}

.ml-empty{text-align:center;padding:60px 20px;color:var(--ml-muted);background:var(--ml-card);border:1px dashed var(--ml-border);border-radius:10px}
.ml-empty i{font-size:64px;margin-bottom:14px;opacity:.6}

/* ---------- pagination ---------- */
.ml-pager{display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:8px;margin:28px 0 10px}
.ml-pg-nums{display:flex;gap:6px;flex-wrap:wrap;justify-content:center;padding:5px;border-radius:10px;
    background:var(--ml-card);border:1px solid var(--ml-border);box-shadow:var(--ml-shadow)}
.ml-pg{min-width:38px;height:38px;padding:0 12px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;gap:8px;
    font-weight:700;color:var(--ml-text)!important;text-decoration:none!important;transition:.18s}
a.ml-pg:hover{background:var(--ml-card2);color:#fff!important}
.ml-pg.is-active{color:#fff!important;background:linear-gradient(135deg,var(--ml-a1),var(--ml-a2));transform:scale(1.06)}
.ml-pg-nav{background:var(--ml-card);border:1px solid var(--ml-border);box-shadow:var(--ml-shadow);height:48px;padding:0 18px;border-radius:10px}
.ml-pg-nav.is-disabled{opacity:.35;cursor:not-allowed}
.ml-pg-dots{display:inline-flex;align-items:center;padding:0 4px;color:var(--ml-muted)}
.ml-jump{display:flex;justify-content:center;align-items:center;gap:8px;color:var(--ml-muted);font-size:13px}
.ml-jump .ml-num{color:var(--ml-text);font-weight:800}
.ml-wrap .ml-jump input{width:70px;height:34px;border-radius:8px;border:1px solid var(--ml-border);background:var(--ml-card2);color:var(--ml-text);text-align:center}
.ml-jump button{width:34px;height:34px;border:0;border-radius:8px;color:#fff;cursor:pointer;background:linear-gradient(135deg,var(--ml-a1),var(--ml-a2))}

@media (max-width:600px){
    .ml-pg-nav span{display:none}
    .ml-select,.ml-btn{flex:1 1 100%}
    .ml-grid{grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px}
}
</style>

<div class="ml-wrap">

    <form class="ml-toolbar" method="get" action="memberlist.php">
        <div class="ml-field">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" name="search" value="<?= ml_h($search) ?>" placeholder="Enter the name of the registered person." maxlength="40">
        </div>
        <div class="ml-select">
            <i class="fa-solid fa-users"></i>
            <select name="class">
                <option value="0">(any group)</option>
                <?php foreach ($groups as $g): ?>
                    <option value="<?= (int) $g['group_id'] ?>"<?= $class === (int) $g['group_id'] ? ' selected' : '' ?>><?= ml_h($g['level']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="ml-btn"><i class="fa-solid fa-magnifying-glass"></i> <?= T_("SEARCH") ?></button>
        <?php if ($params): ?>
            <a href="memberlist.php" class="ml-reset"><i class="fa-solid fa-xmark"></i> You placed</a>
        <?php endif; ?>
    </form>

    <div class="ml-az">
        <?php if ($letter === '' && $search === ''): ?>
            <span class="is-active"><?= T_('ALL') ?></span>
        <?php else: ?>
            <a href="<?= ml_h(ml_url($class > 0 ? ['class' => $class] : [])) ?>"><?= T_('ALL') ?></a>
        <?php endif; ?>
        <?php foreach (range('a', 'z') as $l):
            $lp = ['letter' => $l];
            if ($class > 0) { $lp['class'] = $class; }
            if ($l === $letter): ?>
                <span class="is-active"><?= strtoupper($l) ?></span>
            <?php else: ?>
                <a href="<?= ml_h(ml_url($lp)) ?>"><?= strtoupper($l) ?></a>
            <?php endif;
        endforeach; ?>
    </div>

    <div class="ml-summary">
        <span><i class="fa-solid fa-user-group"></i> Members found: <span class="ml-num"><?= number_format($total, 0, ',', '.') ?></span></span>
        <?php if ($pages > 1): ?><span>Page <span class="ml-num"><?= $page ?></span> od <span class="ml-num"><?= $pages ?></span></span><?php endif; ?>
    </div>

    <?php if (!$members): ?>
        <div class="ml-empty">
            <i class="fa-solid fa-user-slash"></i>
            <div><b>There are no members matching the specified criteria.</b></div>
        </div>
    <?php else: ?>
        <div class="ml-grid">
            <?php foreach ($members as $idx => $m):
                $id      = (int) $m['id'];
                $gh      = ((int) $m['class'] * 47 + 220) % 360;
                $online  = ml_ts($m['last_access']) > time() - 900;
                [$ratio, $rcls] = ml_ratio($m['uploaded'] ?? 0, $m['downloaded'] ?? 0);
                $addedFull = ml_ts($m['added']) ? utc_to_tz($m['added']) : '-';
                $lastFull  = ml_ts($m['last_access']) ? utc_to_tz($m['last_access']) : T_("NEVER");
            ?>
            <div class="ml-card" style="--gh:<?= $gh ?>;--i:<?= $idx ?>">
                <div class="ml-banner"></div>
                <div class="ml-badge-top">
                    <?php if ((float) ($m['donated'] ?? 0) > 0): ?><span title="Donator"><i class="fa-solid fa-star" style="color:#facc15"></i></span><?php endif; ?>
                    <?php if (($m['warned'] ?? 'no') === 'yes'): ?><span title="Upozoren"><i class="fa-solid fa-triangle-exclamation" style="color:#fb923c"></i></span><?php endif; ?>
                </div>

                <div class="ml-ava">
                    <?= ml_avatar($m) ?>
                    <i class="ml-dot<?= $online ? ' on' : '' ?>" title="<?= $online ? 'Online' : 'Offline' ?>"></i>
                </div>

                <div class="ml-name"><a href="account-details.php?id=<?= $id ?>"><?= class_user($m['username']) ?></a></div>
                <div><span class="ml-group"><?= ml_h(T_($m['level'])) ?></span></div>
                <div class="ml-country"><?= ml_flag($m) ?></div>

                <div class="ml-stats">
                    <div><small><i class="fa-solid fa-arrow-up"></i> Up</small><b><?= mksize((float) ($m['uploaded'] ?? 0)) ?></b></div>
                    <div><small><i class="fa-solid fa-arrow-down"></i> Down</small><b><?= mksize((float) ($m['downloaded'] ?? 0)) ?></b></div>
                    <div><small><i class="fa-solid fa-scale-balanced"></i> Ratio</small><b class="ml-r-<?= $rcls ?>" title="<?= $ratio ?>"><?= $ratio ?></b></div>
                </div>

                <div class="ml-meta">
                    <span title="<?= T_("REGISTERED") ?>: <?= ml_h($addedFull) ?>"><i class="fa-regular fa-calendar"></i> <?= ml_ts($m['added']) ? date('d.m.Y', ml_ts($m['added'])) : '-' ?></span>
                    <span title="<?= T_("LAST_ACCESS") ?>: <?= ml_h($lastFull) ?>"><i class="fa-regular fa-clock"></i> <?= ml_ago($m['last_access']) ?></span>
                </div>

                <div class="ml-actions">
                    <a class="ml-act-p" href="account-details.php?id=<?= $id ?>"><i class="fa-solid fa-id-card"></i> Profil</a>
                    <a class="ml-act-m" href="mailbox.php?compose&amp;id=<?= $id ?>"><i class="fa-solid fa-envelope"></i> Poruka</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?= $pagination ?>
</div>
<?php
end_frame();
stdfoot();
?>