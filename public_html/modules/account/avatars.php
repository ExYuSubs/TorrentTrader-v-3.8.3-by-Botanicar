<?php
#================================#
#       TorrentTrader 3.8.3      #
#  http://www.torrenttrader.uk   #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by Botanicar    #
#================================#
#
#  Changes (18.11.2026, Font Awesome round 2):
#   - security() does not exist on this site -> Fatal error, the page did not open. Removed.
#   - the rights check now runs before stdhead() (no half-printed page)
#   - own dark colours (they ignored the light theme) -> theme colours via ui.css
#   - images/default_avatar.gif (did not exist) -> avatar with a Font Awesome user icon
#   - texts through T_() / tt_t() with English as the base, comments in English
#

require_once("backend/functions.php");
dbconn(false);
mysqli_set_charset($GLOBALS["DBconnector"], "utf8mb4");
loggedinonly();

if (!$CURUSER || ($CURUSER["control_panel"] ?? '') !== "yes") {
    show_error_msg(T_("ERROR"), T_("SORRY_NO_RIGHTS_TO_ACCESS"), 1);
}

/** Safe avatar URL: http(s) or a relative path; anything else (e.g. javascript:) is dropped. */
function avg_url($avatar, string $siteUrl): string
{
    $a = trim((string) $avatar);
    if ($a === '') {
        return '';
    }
    if (preg_match('~^https?://~i', $a)) {
        return $a;
    }
    if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $a)) {
        return '';
    }
    return $siteUrl . '/' . ltrim($a, '/');
}

$siteUrl = rtrim((string) ($site_config['SITEURL'] ?? ''), '/');

//==| Search and sort
$q = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';
$q = function_exists('mb_substr') ? mb_substr($q, 0, 40, 'UTF-8') : substr($q, 0, 40);
$sort = (isset($_GET['sort']) && $_GET['sort'] === 'name') ? 'name' : 'new';

$where = "enabled='yes' AND avatar != ''";
if ($q !== '') {
    $where .= " AND username LIKE " . sqlesc('%' . addcslashes($q, '%_\\') . '%');
}
$orderSql = $sort === 'name' ? 'username ASC' : 'id DESC';

$resCount = SQL_Query_exec("SELECT COUNT(*) FROM users WHERE $where");
$rowCount = $resCount ? mysqli_fetch_row($resCount) : null;
$count    = $rowCount ? (int) $rowCount[0] : 0;

$base = '?' . ($q !== '' ? 'q=' . rawurlencode($q) . '&amp;' : '') . ($sort !== 'new' ? 'sort=' . $sort . '&amp;' : '');
list($pagertop, $pagerbottom, $limit) = pager(50, $count, $base);

$res = SQL_Query_exec("SELECT id, username, avatar FROM users WHERE $where ORDER BY $orderSql $limit");

stdhead(tt_t("AVATARS_GALLERY", "Avatars Gallery"));
begin_frame(tt_t("AVATARS_GALLERY", "Avatars Gallery"));
?>
<p class="tt-muted tt-mb"><?= tt_t("AVATARS_GALLERY_INFO", "Avatars of the members. Click a picture to open the owner's profile.") ?></p>

<form method="get" action="avatars.php" class="tt-toolbar">
    <input type="search" name="q" value="<?= tt_h($q) ?>" placeholder="<?= tt_h(tt_t("AVATARS_SEARCH_USER", "Search user...")) ?>" maxlength="40" aria-label="<?= tt_h(tt_t("AVATARS_SEARCH_USER", "Search user...")) ?>" autocomplete="off">
    <select name="sort" aria-label="<?= tt_h(tt_t("SORT", "Sort")) ?>">
        <option value="new"<?= $sort === 'new' ? ' selected' : '' ?>><?= tt_t("AVATARS_SORT_NEW", "Newest") ?></option>
        <option value="name"<?= $sort === 'name' ? ' selected' : '' ?>><?= tt_t("AVATARS_SORT_NAME", "By name (A-Z)") ?></option>
    </select>
    <button type="submit" class="tt-btn tt-btn-primary"><i class="fa-solid fa-magnifying-glass"></i> <?= T_("SEARCH") ?></button>
    <span class="tt-spacer"></span>
    <span class="tt-badge tt-badge-info"><i class="fa-solid fa-circle-user"></i><?= number_format($count) ?> <?= tt_t("AVATARS_COUNT", "avatars") ?></span>
</form>

<?php if ($pagertop): ?><div class="tt-mb"><?= $pagertop ?></div><?php endif; ?>

<?php if ($count === 0): ?>
    <?= tt_empty_state(tt_t("AVATARS_NONE", "No avatars") . ($q !== '' ? ' ' . tt_t("AVATARS_FOR_SEARCH", "for this search") : '') . ".", "fa-solid fa-circle-user") ?>
<?php else: ?>
<div class="tt-gallery">
    <?php while ($res && ($arr = mysqli_fetch_assoc($res))): ?>
    <a class="tt-gallery-item" href="account-details.php?id=<?= (int) $arr['id'] ?>" title="<?= tt_h($arr['username']) ?>">
        <?= tt_avatar(avg_url($arr['avatar'], $siteUrl), $arr['username'], 'lg') ?>
        <span><?= tt_h($arr['username']) ?></span>
    </a>
    <?php endwhile; ?>
</div>
<?php endif; ?>

<?php if ($pagerbottom): ?><div class="tt-mt"><?= $pagerbottom ?></div><?php endif; ?>
<?php
end_frame();
stdfoot();
?>
