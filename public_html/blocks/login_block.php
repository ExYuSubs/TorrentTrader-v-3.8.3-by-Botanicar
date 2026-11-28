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
#   - new look of the login form and the user box (classes from themes/default/ui.css)
#   - images/default_avatar.png -> avatar with a Font Awesome user icon
#   - <center>, inline colours and the layout table removed
#   - connectable status shown as a coloured badge
#

if (!function_exists('begin_block')) {
    function begin_block(string $title = ''): void {
        echo "<div class='card mb-3'>";
        if ($title !== '') {
            echo "<div class='card-header text-center'><strong>" . htmlspecialchars($title) . "</strong></div>";
        }
        echo "<div class='card-body text-center'>";
    }
}

if (!function_exists('end_block')) {
    function end_block(): void {
        echo "</div></div>";
    }
}

// =====================================================
// LOGIN BLOCK (visitors)
// =====================================================
if (empty($CURUSER)) {

    begin_block(T_("LOGIN"));
    ?>
    <form method="post" action="account-login.php" class="tt-side-form">
        <label><span><i class="fa-solid fa-user"></i> <?= T_("USERNAME"); ?></span>
            <input type="text" name="username" autocomplete="username" required>
        </label>
        <label><span><i class="fa-solid fa-key"></i> <?= T_("PASSWORD"); ?></span>
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button type="submit" class="tt-btn tt-btn-primary tt-btn-block"><i class="fa-solid fa-right-to-bracket"></i> <?= T_("LOGIN"); ?></button>
        <div class="tt-side-links">
            <a href="account-signup.php"><i class="fa-solid fa-user-plus"></i> <?= T_("SIGNUP"); ?></a>
            <a href="account-recover.php"><i class="fa-solid fa-unlock-keyhole"></i> <?= T_("RECOVER_ACCOUNT"); ?></a>
        </div>
    </form>
    <?php
    end_block();

} else {

    // =================================================
    // USER BLOCK (logged in)
    // =================================================
    $username = htmlspecialchars($CURUSER["username"] ?? "User");

    begin_block($username);

    $uploaded   = (float) ($CURUSER["uploaded"] ?? 0);
    $downloaded = (float) ($CURUSER["downloaded"] ?? 0);

    if ($uploaded > 0 && $downloaded == 0) {
        $userratio = "Inf.";
    } elseif ($downloaded > 0) {
        $userratio = number_format($uploaded / $downloaded, 2);
    } else {
        $userratio = "---";
    }

    // Connectable status of the user's peers
    $uid = (int) $CURUSER["id"];
    $connectable   = (int) get_row_count("peers", "WHERE connectable='yes' AND userid=$uid");
    $unconnectable = (int) get_row_count("peers", "WHERE connectable='no' AND userid=$uid");

    if ($unconnectable) {
        $conn = "<span class='tt-badge tt-badge-danger'><i class='fa-solid fa-plug-circle-xmark'></i>" . T_('CONNECTABLENO') . "</span>";
    } elseif ($connectable) {
        $conn = "<span class='tt-badge tt-badge-success'><i class='fa-solid fa-plug-circle-check'></i>" . T_('CONNECTABLEYES') . "</span>";
    } else {
        $conn = "<span class='tt-badge tt-badge-warning'><i class='fa-solid fa-plug'></i>" . T_('CONNECTABLENA') . "</span>";
    }
    ?>
    <div class="tt-side">
        <div class="tt-side-user">
            <?= tt_avatar($CURUSER["avatar"] ?? '', $CURUSER["username"] ?? '', 'lg'); ?>
            <span class="tt-badge"><i class="fa-solid fa-shield-halved"></i><?= T_($CURUSER["level"] ?? ''); ?></span>
        </div>

        <dl class="tt-side-stats">
            <div><dt><i class="fa-solid fa-arrow-up tt-success"></i><?= T_("UPLOADED"); ?></dt><dd class="tt-success"><?= mksize($uploaded); ?></dd></div>
            <div><dt><i class="fa-solid fa-arrow-down tt-danger"></i><?= T_("DOWNLOADED"); ?></dt><dd class="tt-danger"><?= mksize($downloaded); ?></dd></div>
            <div><dt><i class="fa-solid fa-scale-balanced"></i><?= T_("RATIO"); ?></dt><dd><?= $userratio; ?></dd></div>
            <div><dt><i class="fa-solid fa-user-lock"></i><?= T_("ACCOUNT_PRIVACY_LVL"); ?></dt><dd><?= T_($CURUSER["privacy"] ?? ''); ?></dd></div>
            <div><dt><i class="fa-solid fa-network-wired"></i><?= T_('CONNECTABLE'); ?></dt><dd><?= $conn; ?></dd></div>
        </dl>

        <ul class="tt-side-menu">
            <li><a href="account.php"><i class="fa-regular fa-address-card"></i><?= T_("ACCOUNT"); ?></a></li>
            <?php if (($CURUSER["control_panel"] ?? '') === "yes") : ?>
            <li><a href="admincp.php"><i class="fa-solid fa-user-shield"></i><?= T_("STAFFCP"); ?></a></li>
            <?php endif; ?>
        </ul>
    </div>
    <?php
    end_block();
}
?>
