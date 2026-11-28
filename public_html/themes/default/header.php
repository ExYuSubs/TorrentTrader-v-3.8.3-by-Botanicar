<?php

#================================#
#       TorrentTrader 3.8.3      #
#  http://torrenttrader.uk       #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by MicroMonkey, #
#       Coco, Botanicar          #
#       Theme: default           #
#================================#
#
#  Changes (27.11.2026):
#   - two capsules left of the user menu (logged in members only):
#     download slots (used red / allowed green) and seeding | downloading,
#     from tt_header_capsules() in backend/extras.php (ui.css section 22)
#   - new header: the PNG logo smaller (56 px high) on the left, info bar on
#     the right (capsules, member chip with avatar and class, round buttons,
#     unread PM badge, theme switch, logout)
#   - navigation as one rounded bar that stays at the top while scrolling
#     (position: sticky), current page highlighted, "Upload Torrent" as a
#     button on the right; on small screens only the icons are shown
#   - info bar moved 85 px away from the right edge (room for the page scroller)
#   - snow effect in winter (backend/snow.php, tt_snow_footer())
#   - ui.css?v=6 (new version, so Cloudflare loads the new file)
#

function_exists('T_') or die;

?>
	<!doctype html>
	<html lang="en">
	<head>
	<meta charset="utf-8">
	<meta name="description" content="Movies and series with HQ  ExYu Subtitles">
	<meta name="keywords" content="Ex Yu Movies, Ex Yu Series, Ex Yu TV shows, Ex Yu Music">
	<meta name="author" content="ExYu Subtitles in HQ">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo $title; ?></title>
	<base href="/" />
	<meta http-equiv="Content-Type" content="text/html; charset=<?php echo $site_config["CHARSET"]; ?>" />
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<meta name="generator" content="TorrentTrader <?php echo $site_config['ttversion']; ?>" />
	<meta name="description" content="TorrentTrader is a feature packed and highly customisable PHP/MySQL Based BitTorrent tracker." />
<!-- Prevents a "flash" of the wrong theme while the page loads -->
<script>
(function () {
	try {
		var saved = localStorage.getItem('tt-theme');
		if (saved === 'dark' || saved === 'light') {
			document.documentElement.setAttribute('data-theme', saved);
		}
	} catch (e) {}
})();
</script>
<!-- CSS -->
<!-- Theme css: variables (colours) first, then the layout -->
	<link rel="shortcut icon" href="<?php echo $site_config["SITEURL"]; ?>/themes/default/images/favicon.ico" />
	<link rel="stylesheet" type="text/css" href="<?php echo $site_config["SITEURL"]; ?>/themes/default/theme-themable.css?v=3" />
	<link rel="stylesheet" type="text/css" href="<?php echo $site_config["SITEURL"]; ?>/themes/default/theme.css?v=3" />
	<!-- Shared interface parts (account menu, cards, avatars, icons...) - Font Awesome round 2 -->
	<link rel="stylesheet" type="text/css" href="<?php echo $site_config["SITEURL"]; ?>/themes/default/ui.css?v=6" />
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@7.2.3/css/flag-icons.min.css">

<!-- JS -->
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.7.1/jquery.js" type="text/javascript"></script>
	<script type="text/javascript" src="<?php echo $site_config["SITEURL"]; ?>/backend/java_klappe.js"></script>
	<script src="https://kit.fontawesome.com/0868fc9509.js" crossorigin="anonymous"></script>
	<!-- +/- icons and BBCode smilies pop-up (must come after java_klappe.js) -->
	<script type="text/javascript" src="<?php echo $site_config["SITEURL"]; ?>/js/ui.js?v=1"></script>
	
<!-- Pretty photo files -->
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/prettyPhoto/3.1.6/css/prettyPhoto.min.css">
	<script src="https://cdnjs.cloudflare.com/ajax/libs/prettyPhoto/3.1.6/js/jquery.prettyPhoto.min.js"></script>

<!-- SCEditor -->
	<link id="sceditor-theme" rel="stylesheet" href="<?php echo $site_config["SITEURL"]; ?>/assets/sceditor/minified/themes/default.min.css">
	<script src="<?php echo $site_config["SITEURL"]; ?>/assets/sceditor/minified/sceditor.min.js"></script>
	<script src="<?php echo $site_config["SITEURL"]; ?>/assets/sceditor/minified/formats/bbcode.js"></script>
	<?php
	// Emoji list for SCEditor (assets/sceditor-init.js reads window.ttSmilies); same list as all other editors
	require_once("backend/smilies.php");
	$ttSm = json_decode(smilies_picker_json(), true);
	?>
	<script>window.ttSmilies = <?php echo json_encode(is_array($ttSm) ? $ttSm : array(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;</script>
	<script src="<?php echo $site_config["SITEURL"]; ?>/assets/sceditor-init.js?v=2"></script>

<!-- Search modal files -->
	<link rel="stylesheet" href="<?php echo $site_config["SITEURL"]; ?>/themes/default/modal.css?v=2">
	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

</head>
<body>
<?php
// snow + snow plough truck in winter (backend/snow.php; mode and season in config.php or Admin CP -> Site settings -> Blocks)
if (is_file(__DIR__ . "/../../backend/snow.php")) {
	require_once __DIR__ . "/../../backend/snow.php";
	echo tt_snow_footer();
}
?>
    <div class='wrapper'>
      <!-- START HEADER: logo on the left, info bar on the right (ui.css section 22) -->
      <div class='tt-head'>
        <a class='tt-head-logo' href='index.php' title='Home' target='_self'><img src='<?php echo $site_config["SITEURL"]; ?>/images/tt-logo.png' alt='logo' width='242' height='56' /></a>
        <div class='tt-head-bar'>
    <?php
        if (!$CURUSER) {
            echo '<a href="account-login.php" class="hb-btn" title="' . T_("LOGIN") . '"><i class="fa-solid fa-right-to-bracket"></i></a>';
            echo '<a href="account-signup.php" class="hb-btn" title="' . T_("SIGNUP") . '"><i class="fa-solid fa-user-plus"></i></a>';
        } else {
            // slots + seeding / downloading capsules (backend/extras.php, section 9)
            if (function_exists('tt_header_capsules'))
                echo tt_header_capsules() . '<span class="hb-vr"></span>';

            // member chip: avatar, name, class
            $hbClass = function_exists('get_user_class_name') ? get_user_class_name($CURUSER["class"]) : ($CURUSER["level"] ?? '');
            echo '<a href="account.php" class="hb-chip" title="' . htmlspecialchars(T_("LOGGED_IN_AS") . ' ' . $CURUSER["username"], ENT_QUOTES) . '">'
                . '<span class="hb-av">' . tt_avatar($CURUSER["avatar"] ?? '', $CURUSER["username"], 'xs') . '</span>'
                . '<span class="hb-name">' . htmlspecialchars($CURUSER["username"]) . '</span>'
                . ($hbClass !== '' ? '<em>' . htmlspecialchars(strip_tags((string)$hbClass)) . '</em>' : '')
                . '</a>';

            if ($CURUSER["control_panel"] == "yes")
                echo '<a href="admincp.php" class="hb-btn is-staff" title="' . T_("STAFFCP") . '"><i class="fa-solid fa-user-shield"></i></a>';

            //=====| new private messages
            $res = SQL_Query_exec("SELECT COUNT(*) FROM messages WHERE receiver=" . (int) $CURUSER["id"] . " AND unread='yes' AND location IN ('in','both')");
            $arr = mysqli_fetch_row($res);
            $unreadmail = (int) $arr[0];
            if ($unreadmail)
                echo '<a href="mailbox.php?inbox" class="hb-btn is-alert" title="' . htmlspecialchars(P_("NEWPM", $unreadmail), ENT_QUOTES) . '"><i class="fa-solid fa-envelope"></i><span class="hb-badge">' . ($unreadmail > 99 ? '99+' : $unreadmail) . '</span></a>';
            else
                echo '<a href="mailbox.php" class="hb-btn" title="' . T_("YOUR_MESSAGES") . '"><i class="fa-regular fa-envelope"></i></a>';

            //=====| forum alerts (forums.php part 2: replies, quotes, @mentions, reactions)
            if (function_exists('tt_ex_table') && tt_ex_table('forum_alerts')) {
                $res = SQL_Query_exec("SELECT COUNT(*) FROM forum_alerts WHERE userid=" . (int) $CURUSER["id"] . " AND seen='no'");
                $fxAlerts = $res ? (int) mysqli_fetch_row($res)[0] : 0;
                $fxTitle = htmlspecialchars(tt_t("FORUMS", "Forum") . ($fxAlerts ? ": " . $fxAlerts : ""), ENT_QUOTES);
                echo $fxAlerts
                    ? '<a href="forums.php?action=alerts" class="hb-btn is-alert" title="' . $fxTitle . '"><i class="fa-solid fa-bell"></i><span class="hb-badge">' . ($fxAlerts > 99 ? '99+' : $fxAlerts) . '</span></a>'
                    : '<a href="forums.php?action=alerts" class="hb-btn" title="' . $fxTitle . '"><i class="fa-regular fa-bell"></i></a>';
            }
        }
    ?>
          <button type="button" class="hb-btn theme-toggle" data-theme-toggle aria-pressed="false" aria-label="<?php echo tt_t("SWITCH_THEME", "Switch theme"); ?>" title="<?php echo tt_t("SWITCH_THEME", "Switch theme"); ?>">
            <i class="fa-solid fa-sun theme-icon-light" aria-hidden="true"></i>
            <i class="fa-solid fa-moon theme-icon-dark" aria-hidden="true"></i>
          </button>
    <?php if ($CURUSER) { ?>
          <a href="account-logout.php" class="hb-btn is-out" title="<?php echo T_("LOGOUT"); ?>"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
    <?php } ?>
        </div>
      </div>
      <!-- END TOP BAR -->
      <!-- START NAVIGATION (stays at the top while scrolling) -->
<?php
if (!$site_config["MEMBERSONLY"] || $CURUSER) {
	// current page, for the highlighted menu item (works with and without ".php" in the address)
	$navCur = strtolower(preg_replace('/\.php$/i', '', basename((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH))));
	if ($navCur === '' || $navCur === '/')
		$navCur = 'index';
	$navItems = array(
		// page, icon, label, colour
		array('index',          'fa-house',          T_("HOME"),                              'var(--link)'),
		array('forums',         'fa-comments',       T_("FORUMS"),                            '#b98cff'),
		array('memberlist',     'fa-users',          T_("MEMBERSLIST"),                       'var(--info)'),
		array('torrents',       'fa-list',           T_("BROWSE_TORRENTS"),                   'var(--warning)'),
		array('torrents-today', 'fa-calendar-day',   T_("TODAYS_TORRENTS"),                   'var(--danger)'),
		array('torrents-search','fa-magnifying-glass', tt_t("SEARCH_CLASSIC", "Classic search"), '#3fd0c9'),
	);
	echo "<nav class='tt-nav' id='tt-nav'><div class='tt-nav-in'>";
	foreach ($navItems as $it) {
		$on = ($navCur === $it[0]) ? " is-active" : "";
		echo "<a href='{$it[0]}.php' class='nav-" . $it[0] . $on . "' style='--c:{$it[3]}'><i class='fa-solid {$it[1]}'></i><span>{$it[2]}</span></a>";
	}
	echo "<span class='tt-nav-gap'></span>";
	echo "<a href='#' data-toggle='modal' data-target='#searchModal' class='nav-newsearch' style='--c:var(--success)'><i class='fa-solid fa-wand-magic-sparkles'></i><span>" . tt_t("SEARCH_NEW", "New search") . "</span></a>";
	echo "<a href='torrents-upload.php' class='nav-upload is-cta" . ($navCur === 'torrents-upload' ? " is-active" : "") . "' style='--c:#fff'><i class='fa-solid fa-upload'></i><span>" . T_("UPLOAD_TORRENT") . "</span></a>";
	echo "</div></nav>";
	?>
<script>
// fixed menu while scrolling: once the menu leaves the screen it is fixed at the
// top with the same width; a spacer keeps the page from jumping
(function () {
	var nav = document.getElementById('tt-nav');
	if (!nav || !('IntersectionObserver' in window)) return;
	var probe = document.createElement('div');
	probe.style.height = '1px';
	nav.parentNode.insertBefore(probe, nav);
	var spacer = document.createElement('div');
	nav.parentNode.insertBefore(spacer, nav.nextSibling);
	function place() {
		if (!nav.classList.contains('is-stuck')) return;
		var r = probe.getBoundingClientRect();
		nav.style.left = r.left + 'px';
		nav.style.width = r.width + 'px';
	}
	new IntersectionObserver(function (e) {
		var stuck = !e[0].isIntersecting && e[0].boundingClientRect.top < 0;
		if (stuck && !nav.classList.contains('is-stuck')) {
			spacer.style.height = nav.offsetHeight + 'px';
			nav.classList.add('is-stuck');
			place();
		} else if (!stuck && nav.classList.contains('is-stuck')) {
			nav.classList.remove('is-stuck');
			nav.style.left = nav.style.width = '';
			spacer.style.height = '0';
		}
	}).observe(probe);
	window.addEventListener('resize', place);
})();
</script>
<?php
}
?>
      <!-- END NAVIGATION -->
  <!-- Start Content -->
  <div id='main'>
    <table cellspacing="0" cellpadding="7" width="100%" border="0">
     <tr>
          <?php if ($site_config["LEFTNAV"]){?>
          <!-- START LEFT COLUM -->
          <td valign="top" width="250">
		  <?php leftblocks();?>
          </td>
          <!-- END LEFT COLUM -->
          <?php } //LEFTNAV ON/OFF END?>
          <!-- START MAIN COLUM -->
          <td valign="top">
