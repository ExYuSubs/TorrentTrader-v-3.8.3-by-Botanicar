<?php

#================================#
#       TorrentTrader 3.8.3      #
#  http://torrenttrader.uk       #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by MicroMonkey, #
#       Coco, Botanicar          #
#   Redesign + PHP 8.5 ready     #
#================================#

require_once("backend/functions.php");
dbconn(true);
loggedinonly();

if (($CURUSER["control_panel"] ?? 'no') !== "yes") {
    show_error_msg("Info . . . ",
        "<div class='forumInfo' style='text-align:center;padding:30px 10px'>"
        . "<i class='fa-solid fa-user-lock' style='font-size:256px;line-height:1;color:#e74c3c'></i><br><br>"
        . "<b>" . T_("SORRY_NO_RIGHTS_TO_ACCESS") . "</b></div>", 1);
}

/* ============================================================
 *  POMOCNE FUNKCIJE
 * ============================================================ */
if (!function_exists('us_h')) {
    function us_h($s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('us_ts')) {
    function us_ts($dt): int
    {
        $dt = (string) $dt;
        if ($dt === '' || str_starts_with($dt, '0000-00-00')) {
            return 0;
        }
        $ts = strtotime($dt . ' UTC');
        return $ts === false ? 0 : $ts;
    }
}

/* ============================================================
 *  PODACI
 * ============================================================ */
$allowedOrders = ['category', 'lastul', 'torrents', 'peers'];
$catorder = isset($_GET['order']) && in_array($_GET['order'], $allowedOrders, true) ? $_GET['order'] : 'category';

$n_tor   = (int) get_row_count("torrents");
$n_peers = (int) get_row_count("peers");
$upclass = 4; //===| Minimalna klasa koja moze uploadovati torrente

// Uploaderi - jedan upit
$result = SQL_Query_exec(
    "SELECT u.id, u.username, u.added, u.uploaded, u.downloaded, u.class,
            COUNT(t.id) AS numtorrents, MAX(t.added) AS lastadded
     FROM users AS u
     LEFT JOIN torrents AS t ON t.owner = u.id
     WHERE u.class >= " . (int) $upclass . "
     GROUP BY u.id, u.username, u.added, u.uploaded, u.downloaded, u.class
     ORDER BY u.class DESC, u.username ASC"
);

$groups      = [];   // class => [rows]
$numUploader = 0;
$activeUp    = 0;    // uploaderi sa barem jednim torrentom

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $groups[(int) $row['class']][] = $row;
        $numUploader++;
        if ((int) $row['numtorrents'] > 0) {
            $activeUp++;
        }
    }
}

// Kategorije
switch ($catorder) {
    case 'lastul':   $orderby = "last DESC, c.id";  break;
    case 'torrents': $orderby = "n_t DESC, c.id";   break;
    case 'peers':    $orderby = "n_p DESC, c.name"; break;
    default:         $orderby = "c.id";
}

$cats = [];
if ($n_tor > 0) {
    $res = SQL_Query_exec(
        "SELECT c.id, c.name, c.parent_cat, MAX(t.added) AS last,
                COUNT(DISTINCT t.id) AS n_t, COUNT(p.id) AS n_p
         FROM categories AS c
         LEFT JOIN torrents AS t ON t.category = c.id
         LEFT JOIN peers AS p ON t.id = p.torrent
         GROUP BY c.id, c.name, c.parent_cat
         ORDER BY $orderby"
    );
    if ($res) {
        while ($cat = mysqli_fetch_assoc($res)) {
            $cats[] = $cat;
        }
    }
}

/* ============================================================
 *  PRIKAZ
 * ============================================================ */
stdhead("Upload Activity");
begin_frame("Upload Activity");
?>
<style>
.us-wrap{
    --us-bg:#0b1220; --us-card:#0f1a2e; --us-head:#13213b; --us-row:#0f1a2e; --us-row2:#0d1729;
    --us-hover:#16274a; --us-text:#e5e9f2; --us-muted:#8a97b0; --us-border:rgba(255,255,255,.07);
    --us-accent:#3b82f6; --us-green:#22c55e; --us-red:#ef4444; --us-amber:#f59e0b;
    --us-shadow:0 8px 24px rgba(0,0,0,.55);
    font-family:inherit; color:var(--us-text); margin:10px 0 20px;
}
html[data-theme="light"] .us-wrap, body[data-theme="light"] .us-wrap{
    --us-bg:#f4f7fb; --us-card:#ffffff; --us-head:#eef3fa; --us-row:#ffffff; --us-row2:#f7f9fc;
    --us-hover:#e8f0fd; --us-text:#1f2937; --us-muted:#64748b; --us-border:#e2e8f0;
    --us-accent:#2563eb; --us-green:#16a34a; --us-red:#dc2626; --us-amber:#d97706;
    --us-shadow:0 6px 18px rgba(15,23,42,.08);
}
.us-wrap *{box-sizing:border-box}

/* Statistika na vrhu */
.us-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:22px}
.us-stat{background:var(--us-card);border:1px solid var(--us-border);border-radius:10px;padding:14px 16px;
    display:flex;align-items:center;gap:14px;box-shadow:var(--us-shadow)}
.us-stat i{font-size:22px;width:46px;height:46px;border-radius:10px;display:flex;align-items:center;justify-content:center;
    background:color-mix(in srgb,var(--c) 15%,transparent);color:var(--c)}
.us-stat b{display:block;font-size:20px;line-height:1.1}
.us-stat span{font-size:12px;color:var(--us-muted);text-transform:uppercase;letter-spacing:.04em}

/* Naslovi sekcija */
.us-title{display:flex;align-items:center;gap:10px;margin:26px 0 12px;font-size:16px;font-weight:600}
.us-title i{color:var(--us-accent)}
.us-class{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:18px 0 8px}
.us-badge{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;font-size:13px;font-weight:600;
    background:color-mix(in srgb,var(--us-accent) 16%,transparent);color:var(--us-accent);
    border:1px solid color-mix(in srgb,var(--us-accent) 35%,transparent)}
.us-count{font-size:12px;color:var(--us-muted)}

/* Tabele */
.us-box{background:var(--us-card);border:1px solid var(--us-border);border-radius:10px;box-shadow:var(--us-shadow);overflow-x:auto}
.us-table{width:100%;border-collapse:collapse;font-size:13px;min-width:760px}
.us-table th{background:var(--us-head);color:var(--us-muted);font-weight:600;text-transform:uppercase;font-size:11px;
    letter-spacing:.05em;padding:11px 12px;text-align:left;border-bottom:1px solid var(--us-border);white-space:nowrap}
.us-table th.c, .us-table td.c{text-align:center}
.us-table td{padding:10px 12px;border-bottom:1px solid var(--us-border);vertical-align:middle}
.us-table tbody tr:nth-child(even) td{background:var(--us-row2)}
.us-table tbody tr:hover td{background:var(--us-hover)}
.us-table tbody tr:last-child td{border-bottom:none}
.us-table tfoot td{background:var(--us-head);font-weight:600;padding:11px 12px;border-top:1px solid var(--us-border)}
.us-table a{color:var(--us-text);text-decoration:none}
.us-table a:hover{color:var(--us-accent)}

.us-num{display:inline-flex;align-items:center;justify-content:center;min-width:26px;height:26px;border-radius:7px;
    background:var(--us-head);color:var(--us-muted);font-size:12px;font-weight:600}
.us-user{display:inline-flex;align-items:center;gap:8px;font-weight:600}
.us-user i{color:var(--us-muted)}
.us-up{color:var(--us-green);font-weight:600;white-space:nowrap}
.us-down{color:var(--us-red);font-weight:600;white-space:nowrap}
.us-up i, .us-down i{font-size:11px;margin-right:4px}
.us-tor{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:999px;font-weight:600;
    background:color-mix(in srgb,var(--us-accent) 14%,transparent);color:var(--us-accent);white-space:nowrap}
.us-tor.zero{background:color-mix(in srgb,var(--us-muted) 14%,transparent);color:var(--us-muted)}
.us-time{white-space:nowrap}
.us-time small{display:block;color:var(--us-muted);font-size:11px}
.us-none{display:inline-flex;align-items:center;gap:6px;color:var(--us-red);font-weight:600}
.us-pm{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;
    border:1px solid var(--us-border);color:var(--us-accent)!important;transition:.15s}
.us-pm:hover{background:var(--us-accent);color:#fff!important;border-color:var(--us-accent)}

/* Sortiranje kategorija */
.us-table th a.sort{color:var(--us-muted);display:inline-flex;align-items:center;gap:6px}
.us-table th a.sort:hover, .us-table th a.sort.on{color:var(--us-accent)}
.us-parent{color:var(--us-red);font-weight:600;margin-right:4px}
.us-bar{display:flex;align-items:center;gap:8px;min-width:120px}
.us-bar div{flex:1;height:6px;border-radius:999px;background:var(--us-head);overflow:hidden}
.us-bar div span{display:block;height:100%;border-radius:999px;background:var(--c,var(--us-accent))}
.us-bar em{font-style:normal;font-size:12px;color:var(--us-muted);min-width:42px;text-align:right}

.us-empty{text-align:center;padding:40px 10px;color:var(--us-muted)}
.us-empty i{font-size:48px;display:block;margin-bottom:10px;opacity:.6}
</style>

<div class="us-wrap">

    <div class="us-stats">
        <div class="us-stat" style="--c:#3b82f6"><i class="fa-solid fa-users"></i><div><b><?= number_format($numUploader) ?></b><span>Uploaderi</span></div></div>
        <div class="us-stat" style="--c:#22c55e"><i class="fa-solid fa-user-check"></i><div><b><?= number_format($activeUp) ?></b><span>Aktivni uploaderi</span></div></div>
        <div class="us-stat" style="--c:#f59e0b"><i class="fa-solid fa-file-arrow-up"></i><div><b><?= number_format($n_tor) ?></b><span>Torrenti</span></div></div>
        <div class="us-stat" style="--c:#06b6d4"><i class="fa-solid fa-network-wired"></i><div><b><?= number_format($n_peers) ?></b><span>Peerovi</span></div></div>
    </div>

    <div class="us-title"><i class="fa-solid fa-cloud-arrow-up"></i> Članovi sa pravom uploada</div>

<?php if (empty($groups)) { ?>
    <div class="us-box"><div class="us-empty"><i class="fa-solid fa-user-slash"></i>Nema članova sa pravom uploada.</div></div>
<?php } else {
    foreach ($groups as $class => $rows) { ?>
    <div class="us-class">
        <span class="us-badge"><i class="fa-solid fa-shield-halved"></i> <?= us_h(get_user_class_name($class)) ?></span>
        <span class="us-count"><?= count($rows) ?> članova</span>
    </div>
    <div class="us-box">
        <table class="us-table">
            <thead>
                <tr>
                    <th class="c">#</th>
                    <th>Username</th>
                    <th>Uploaded</th>
                    <th>Downloaded</th>
                    <th>Ratio</th>
                    <th>Torrenti</th>
                    <th>Zadnji upload</th>
                    <th class="c">Kontakt</th>
                </tr>
            </thead>
            <tbody>
<?php
        $counter = 0;
        foreach ($rows as $row) {
            $counter++;
            $id            = (int) $row['id'];
            $uploadedraw   = (float) $row['uploaded'];
            $downloadedraw = (float) $row['downloaded'];
            $numtorrents   = (int) $row['numtorrents'];

            if ($downloadedraw > 0) {
                $r     = number_format($uploadedraw / $downloadedraw, 2);
                $color = get_ratio_color($r);
                $ratio = $color ? "<span style='color:" . us_h($color) . "'>$r</span>" : $r;
            } elseif ($uploadedraw > 0) {
                $ratio = "<i class='fa-solid fa-infinity' title='Inf.'></i>";
            } else {
                $ratio = "<span style='color:var(--us-muted)'>---</span>";
            }

            $lastTs = us_ts($row['lastadded'] ?? '');
            if ($numtorrents > 0 && $lastTs > 0) {
                $lastCell = "<div class='us-time'>" . get_elapsed_time(sql_timestamp_to_unix_timestamp($row['lastadded'])) . " ago"
                          . "<small>" . gmdate("d.m.Y", $lastTs) . "</small></div>";
            } else {
                $lastCell = "<span class='us-none'><i class='fa-solid fa-circle-xmark'></i> Ništa</span>";
            }
?>
                <tr>
                    <td class="c"><span class="us-num"><?= $counter ?></span></td>
                    <td><a class="us-user" href="/account-details.php?id=<?= $id ?>"><i class="fa-solid fa-circle-user"></i><?= us_h($row['username']) ?></a></td>
                    <td><span class="us-up"><i class="fa-solid fa-arrow-up"></i><?= mksize($uploadedraw) ?></span></td>
                    <td><span class="us-down"><i class="fa-solid fa-arrow-down"></i><?= mksize($downloadedraw) ?></span></td>
                    <td><b><?= $ratio ?></b></td>
                    <td><span class="us-tor<?= $numtorrents === 0 ? ' zero' : '' ?>"><i class="fa-solid fa-file-arrow-up"></i><?= number_format($numtorrents) ?></span></td>
                    <td><?= $lastCell ?></td>
                    <td class="c"><a class="us-pm" href="mailbox.php?compose&amp;id=<?= $id ?>" title="Pošalji poruku"><i class="fa-solid fa-envelope"></i></a></td>
                </tr>
<?php   } ?>
            </tbody>
        </table>
    </div>
<?php }
} ?>

    <div class="us-title"><i class="fa-solid fa-chart-column"></i> Statistika po kategorijama</div>

<?php if ($n_tor === 0) { ?>
    <div class="us-box"><div class="us-empty"><i class="fa-solid fa-box-open"></i>Još nema torrenata!</div></div>
<?php } else {
    $sortLink = function (string $key, string $label, string $icon) use ($catorder): string {
        $on = $catorder === $key ? ' on' : '';
        $arrow = $catorder === $key ? " <i class='fa-solid fa-sort-down'></i>" : " <i class='fa-solid fa-sort' style='opacity:.4'></i>";
        return "<a class='sort$on' href='upload-stats.php?order=$key'><i class='fa-solid $icon'></i>$label$arrow</a>";
    };
?>
    <div class="us-box">
        <table class="us-table">
            <thead>
                <tr>
                    <th><?= $sortLink('category', 'Kategorija', 'fa-folder') ?></th>
                    <th><?= $sortLink('lastul', 'Zadnji upload', 'fa-clock') ?></th>
                    <th class="c"><?= $sortLink('torrents', 'Torrenti', 'fa-file') ?></th>
                    <th>Udio torrenata</th>
                    <th class="c"><?= $sortLink('peers', 'Peerovi', 'fa-users') ?></th>
                    <th>Udio peerova</th>
                </tr>
            </thead>
            <tbody>
<?php
    foreach ($cats as $cat) {
        $n_t   = (int) $cat['n_t'];
        $n_p   = (int) $cat['n_p'];
        $pct_t = $n_tor > 0 ? 100 * $n_t / $n_tor : 0;
        $pct_p = $n_peers > 0 ? 100 * $n_p / $n_peers : 0;

        if (us_ts($cat['last'] ?? '') > 0) {
            $ts = utc_to_tz_time($cat['last']);
            $lastcell = "<div class='us-time'><b>" . date("d.m.Y", $ts) . "</b> " . date("H:i", $ts)
                      . "<small>" . get_elapsed_time(sql_timestamp_to_unix_timestamp($cat['last'])) . " ago</small></div>";
        } else {
            $lastcell = "<span class='us-none'><i class='fa-solid fa-circle-xmark'></i> Ništa</span>";
        }

        $parent = trim((string) $cat['parent_cat']);
?>
                <tr>
                    <td><?= $parent !== '' ? "<span class='us-parent'>" . us_h($parent) . "</span>" : '' ?><b><?= us_h($cat['name']) ?></b></td>
                    <td><?= $lastcell ?></td>
                    <td class="c"><b><?= number_format($n_t) ?></b></td>
                    <td><div class="us-bar"><div><span style="width:<?= round($pct_t, 1) ?>%"></span></div><em><?= number_format($pct_t, 1) ?>%</em></div></td>
                    <td class="c"><b><?= number_format($n_p) ?></b></td>
                    <td><?php if ($n_peers > 0) { ?><div class="us-bar" style="--c:var(--us-green)"><div><span style="width:<?= round($pct_p, 1) ?>%"></span></div><em><?= number_format($pct_p, 1) ?>%</em></div><?php } else { ?><span style="color:var(--us-muted)">---</span><?php } ?></td>
                </tr>
<?php } ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" style="text-align:right"><i class="fa-solid fa-calculator"></i> Ukupno:</td>
                    <td class="c"><?= number_format($n_tor) ?></td>
                    <td>100.0%</td>
                    <td class="c"><?= number_format($n_peers) ?></td>
                    <td><?= $n_peers > 0 ? "100.0%" : "---" ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php } ?>

</div>
<?php
end_frame();
stdfoot();
?>