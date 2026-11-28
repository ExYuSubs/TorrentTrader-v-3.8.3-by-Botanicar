<?php
#================================#
#       TorrentTrader 3.8.3      #
#  http://torrenttrader.uk       #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by MicroMonkey, #
#       Coco, Botanicar          #
#  Rewritten for PHP 8.x (2026)  #
#================================#
#
#  Changes (18.11.2026, Font Awesome round 2):
#   - own dark colours (they ignored the light theme) -> theme colours via ui.css
#   - images/default_avatar.gif (did not exist) -> avatar with a Font Awesome user icon
#   - upload icon (inline SVG) -> Font Awesome; <font color=red> -> notice box
#   - all texts through tt_t() with English as the base (they were in Bosnian
#     directly in the code); comments in English
#   - account menu (tt_account_menu) on top of the page
#   - the picture processing itself is unchanged
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

/* ------------------------------------------------------------------ *
 *  Settings
 * ------------------------------------------------------------------ */
$avx_max_w     = 150;        // largest avatar width (px)
$avx_max_h     = 150;        // largest avatar height (px)
$avx_jpeg_q    = 88;         // JPEG quality (0-100)
$avx_webp_q    = 85;         // WebP quality (0-100)
$avx_max_pixel = 40000000;   // most pixels of the original (protection against "image bombs", ~40 MP)

$avx_allowed = array(
    IMAGETYPE_JPEG => 'jpg',
    IMAGETYPE_PNG  => 'png',
    IMAGETYPE_GIF  => 'gif',
    IMAGETYPE_WEBP => 'webp',
);

/* ------------------------------------------------------------------ *
 *  Helper functions
 * ------------------------------------------------------------------ */

function avx_h($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function avx_upload_error(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => tt_t('AVATAR_ERR_TOO_BIG_SERVER', 'The picture is larger than the server allows.'),
        UPLOAD_ERR_PARTIAL                        => tt_t('AVATAR_ERR_PARTIAL', 'The picture was only partly uploaded. Please try again.'),
        UPLOAD_ERR_NO_FILE                        => tt_t('AVATAR_ERR_NO_FILE', 'You did not choose a picture.'),
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION
                                                  => tt_t('AVATAR_ERR_SERVER', 'The server cannot accept the file right now. Please tell an administrator.'),
        default                                   => tt_t('AVATAR_ERR_UPLOAD', 'Error while uploading the picture.'),
    };
}

/** True if a GIF has more than one frame (animation). */
function avx_is_animated_gif(string $file): bool
{
    $data = @file_get_contents($file);
    if ($data === false) {
        return false;
    }
    return preg_match_all('#\x00\x21\xF9\x04.{4}\x00[\x2C\x21]#s', $data) > 1;
}

/** Simple protection: a file that is saved without processing must not contain PHP code. */
function avx_contains_php(string $file): bool
{
    $data = @file_get_contents($file);
    return $data === false || stripos($data, '<?php') !== false || strpos($data, '<?=') !== false;
}

/** Loads a picture into GD (null if the format is not supported or the file is damaged). */
function avx_gd_open(string $file, int $type): ?GdImage
{
    $img = match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
        IMAGETYPE_PNG  => @imagecreatefrompng($file),
        IMAGETYPE_GIF  => @imagecreatefromgif($file),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file) : false,
        default        => false,
    };
    return $img instanceof GdImage ? $img : null;
}

/** Animated GIF through Imagick (if installed): resizes all frames. */
function avx_imagick_gif(string $src, string $dst, int $maxW, int $maxH, bool $crop): bool
{
    if (!class_exists('Imagick')) {
        return false;
    }
    try {
        $im = new Imagick($src);
        $im = $im->coalesceImages();
        $w = $im->getImageWidth();
        $h = $im->getImageHeight();
        if ($crop) {
            $tw = $th = max(1, min($w, $h, $maxW, $maxH));
        } else {
            $scale = min(1, $maxW / $w, $maxH / $h);
            $tw = max(1, (int) floor($w * $scale));
            $th = max(1, (int) floor($h * $scale));
        }
        foreach ($im as $frame) {
            if ($crop) {
                $frame->cropThumbnailImage($tw, $th);
            } else {
                $frame->thumbnailImage($tw, $th);
            }
            $frame->setImagePage($tw, $th, 0, 0);
        }
        $im = $im->deconstructImages();
        $im->setImageFormat('gif');
        $ok = $im->writeImages($dst, true);
        $im->clear();
        return (bool) $ok && is_file($dst);
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Processes the uploaded picture and saves it to $dst.
 * Returns array('ok' => bool, 'error' => string, 'note' => string).
 */
function avx_process(string $tmp, int $type, string $dst, int $maxW, int $maxH, bool $crop, int $jpegQ, int $webpQ): array
{
    $info = @getimagesize($tmp);
    if (!$info) {
        return array('ok' => false, 'error' => tt_t('AVATAR_ERR_NOT_IMAGE', 'The file is not a valid picture.'), 'note' => '');
    }
    $w = (int) $info[0];
    $h = (int) $info[1];
    $note = '';

    // --- animated GIF ---
    if ($type === IMAGETYPE_GIF && avx_is_animated_gif($tmp)) {
        if ($w <= $maxW && $h <= $maxH) {
            if (avx_contains_php($tmp)) {
                return array('ok' => false, 'error' => tt_t('AVATAR_ERR_NOT_ALLOWED', 'This file is not allowed.'), 'note' => '');
            }
            if (!move_uploaded_file($tmp, $dst)) {
                return array('ok' => false, 'error' => tt_t('AVATAR_ERR_SAVE_FILE', 'The file cannot be saved. Check the folder permissions.'), 'note' => '');
            }
            @chmod($dst, 0644);
            return array('ok' => true, 'error' => '', 'note' => '');
        }
        if (avx_imagick_gif($tmp, $dst, $maxW, $maxH, $crop)) {
            @chmod($dst, 0644);
            return array('ok' => true, 'error' => '', 'note' => '');
        }
        $note = tt_t('AVATAR_NOTE_FIRST_FRAME', 'The animation was not kept because the GIF is larger than allowed and the server cannot resize animations. The first frame was saved.');
    }

    // --- GD processing ---
    $src = avx_gd_open($tmp, $type);
    if ($src === null) {
        return array('ok' => false, 'error' => tt_t('AVATAR_ERR_PROCESS', 'The picture cannot be processed. The format may not be supported by the server (or it is an animated WebP).'), 'note' => '');
    }

    // fix the rotation from EXIF (photos from phones)
    if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data') && function_exists('imagerotate')) {
        $ex = @exif_read_data($tmp);
        $o  = is_array($ex) ? (int) ($ex['Orientation'] ?? 1) : 1;
        $angle = match ($o) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
        if ($angle !== 0) {
            $rot = imagerotate($src, $angle, 0);
            if ($rot instanceof GdImage) {
                $src = $rot;
            }
        }
    }

    $sw = imagesx($src);
    $sh = imagesy($src);

    if ($crop) {
        $side = min($sw, $sh);
        $sx = intdiv($sw - $side, 2);
        $sy = intdiv($sh - $side, 2);
        $cw = $ch = $side;
        $tw = $th = max(1, min($side, $maxW, $maxH));
    } else {
        $sx = $sy = 0;
        $cw = $sw;
        $ch = $sh;
        $scale = min(1, $maxW / $sw, $maxH / $sh);
        $tw = max(1, (int) floor($sw * $scale));
        $th = max(1, (int) floor($sh * $scale));
    }

    $canvas = imagecreatetruecolor($tw, $th);
    if ($type === IMAGETYPE_JPEG) {
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
    } else {
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
    }
    imagecopyresampled($canvas, $src, 0, 0, $sx, $sy, $tw, $th, $cw, $ch);

    $ok = match ($type) {
        IMAGETYPE_JPEG => imagejpeg($canvas, $dst, $jpegQ),
        IMAGETYPE_PNG  => imagepng($canvas, $dst, 6),
        IMAGETYPE_GIF  => imagegif($canvas, $dst),
        IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($canvas, $dst, $webpQ) : false,
        default        => false,
    };
    // GD objects are freed automatically (imagedestroy() is deprecated in PHP 8.5)

    if (!$ok || !is_file($dst)) {
        return array('ok' => false, 'error' => tt_t('AVATAR_ERR_SAVE_DIR', 'The picture cannot be saved. Check the permissions of the avatar folder.'), 'note' => '');
    }
    @chmod($dst, 0644);
    return array('ok' => true, 'error' => '', 'note' => $note);
}

/** Deletes the user's old avatar (only if it is our own file in the avatar folder). */
function avx_delete_old(string $oldUrl, string $urlBase, string $dir, int $uid, string $keep = ''): void
{
    if ($oldUrl === '' || strpos($oldUrl, $urlBase . '/') !== 0) {
        return;
    }
    $path = (string) parse_url($oldUrl, PHP_URL_PATH);
    $name = basename($path);
    if ($name === $keep || !preg_match('/^' . $uid . '(?:_[a-f0-9]{8,32})?\.(?:jpg|png|gif|webp)$/i', $name)) {
        return;
    }
    $file = $dir . '/' . $name;
    if (is_file($file)) {
        @unlink($file);
    }
}

/* ------------------------------------------------------------------ *
 *  Preparation
 * ------------------------------------------------------------------ */
$siteUrl = rtrim((string) ($site_config['SITEURL'] ?? ''), '/');
$action  = (string) ($_GET['action'] ?? $_POST['action'] ?? 'upload');
$uid     = (int) $CURUSER['id'];
$accountUrl = 'account.php?action=edit_settings&do=edit';

/* ------------------------------------------------------------------ *
 *  Upload switched off by the administrator
 * ------------------------------------------------------------------ */
if (empty($site_config['AVATARUPLOAD'])) {
    write_log("<b>HACKING ATTEMPT !!! </b>- User <b>" . $CURUSER["username"] . "</b> tried to upload avatar!");
    stdhead("ERROR !");
    begin_frame(T_("UP_AVATAR"));
    echo "<div class='tt-notice is-danger'><i class='fa-solid fa-ban'></i><div class='tt-notice-body'>" . tt_t('AVATAR_UPLOAD_OFF', 'Avatar upload has been switched off by the administrator.') . "</div></div>";
    end_frame();
    stdfoot();
    exit;
}

$maxBytes  = (int) ($site_config['avatar_max_filesize'] ?? 0);
$avatarRel = trim((string) ($site_config['avatar_dir'] ?? ''), '/');
$avatarDir = rtrim(str_replace('\\', '/', getcwd()), '/') . '/' . $avatarRel;
$avatarUrl = $siteUrl . '/' . $avatarRel;

$curAvatar = trim((string) ($CURUSER['avatar'] ?? ''));
$result = null;   // array('type' => 'ok'|'err', 'msg' => string, 'note' => string)

/* ------------------------------------------------------------------ *
 *  Action: upload a picture
 * ------------------------------------------------------------------ */
if ($action === 'post' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = $_FILES['avatar'] ?? null;

    if ($avatarRel === '') {
        $result = array('type' => 'err', 'msg' => tt_t('AVATAR_ERR_NO_DIR_SET', 'The avatar folder is not set. Please tell an administrator.'), 'note' => '');
    } elseif (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $result = array('type' => 'err', 'msg' => avx_upload_error((int) ($f['error'] ?? UPLOAD_ERR_NO_FILE)), 'note' => '');
    } elseif ($maxBytes > 0 && (int) $f['size'] > $maxBytes) {
        $result = array('type' => 'err', 'msg' => sprintf(tt_t('AVATAR_ERR_TOO_BIG', 'The picture is too large. The largest allowed size is %s.'), mksize($maxBytes)), 'note' => '');
    } elseif (!is_uploaded_file((string) $f['tmp_name'])) {
        $result = array('type' => 'err', 'msg' => tt_t('AVATAR_ERR_INVALID_UPLOAD', 'Invalid file upload.'), 'note' => '');
    } else {
        $tmp  = (string) $f['tmp_name'];
        $info = @getimagesize($tmp);
        $type = $info ? (int) $info[2] : 0;

        if (!isset($avx_allowed[$type])) {
            $result = array('type' => 'err', 'msg' => tt_t('AVATAR_ERR_FORMAT', 'Allowed formats are JPG, PNG, GIF and WebP.'), 'note' => '');
        } elseif ($type === IMAGETYPE_WEBP && !function_exists('imagecreatefromwebp')) {
            $result = array('type' => 'err', 'msg' => tt_t('AVATAR_ERR_NO_WEBP', 'The server does not support WebP. Please send JPG, PNG or GIF.'), 'note' => '');
        } elseif ((int) $info[0] * (int) $info[1] > $avx_max_pixel) {
            $result = array('type' => 'err', 'msg' => tt_t('AVATAR_ERR_PIXELS', 'The picture has too many pixels. Please send a smaller picture.'), 'note' => '');
        } elseif (!is_dir($avatarDir) && !@mkdir($avatarDir, 0755, true)) {
            $result = array('type' => 'err', 'msg' => tt_t('AVATAR_ERR_DIR_MISSING', 'The avatar folder does not exist and cannot be created. Please tell an administrator.'), 'note' => '');
        } elseif (!is_writable($avatarDir)) {
            $result = array('type' => 'err', 'msg' => tt_t('AVATAR_ERR_DIR_WRITE', 'The avatar folder is not writable. Please tell an administrator.'), 'note' => '');
        } else {
            $crop = !empty($_POST['crop']);
            $name = $uid . '_' . bin2hex(random_bytes(4)) . '.' . $avx_allowed[$type];
            $dst  = $avatarDir . '/' . $name;

            try {
                $r = avx_process($tmp, $type, $dst, $avx_max_w, $avx_max_h, $crop, $avx_jpeg_q, $avx_webp_q);
            } catch (Throwable $ex) {
                error_log('upavatar: ' . $ex->getMessage());
                $r = array('ok' => false, 'error' => tt_t('AVATAR_ERR_FAILED', 'Processing the picture failed. Please try another picture.'), 'note' => '');
            }

            if ($r['ok']) {
                $newUrl = $avatarUrl . '/' . $name;
                SQL_Query_exec("UPDATE users SET avatar = " . sqlesc($newUrl) . " WHERE id = " . $uid);
                avx_delete_old($curAvatar, $avatarUrl, $avatarDir, $uid, $name);
                $curAvatar = $newUrl;
                $result = array('type' => 'ok', 'msg' => tt_t('AVATAR_CHANGED', 'Your avatar has been changed.'), 'note' => $r['note']);
            } else {
                @unlink($dst);
                $result = array('type' => 'err', 'msg' => $r['error'], 'note' => '');
            }
        }
    }
}

/* ------------------------------------------------------------------ *
 *  Action: remove the avatar
 * ------------------------------------------------------------------ */
if ($action === 'remove' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    SQL_Query_exec("UPDATE users SET avatar = '' WHERE id = " . $uid);
    avx_delete_old($curAvatar, $avatarUrl, $avatarDir, $uid);
    $curAvatar = '';
    $result = array('type' => 'ok', 'msg' => tt_t('AVATAR_REMOVED', 'Your avatar has been removed.'), 'note' => '');
}


/* ------------------------------------------------------------------ *
 *  Page
 * ------------------------------------------------------------------ */
$shownAvatar = '';
if ($curAvatar !== '') {
    if (preg_match('~^https?://~i', $curAvatar)) {
        $shownAvatar = $curAvatar;
    } elseif (!preg_match('~^[a-z][a-z0-9+.-]*:~i', $curAvatar)) {
        $shownAvatar = $siteUrl . '/' . ltrim($curAvatar, '/');
    }
}

// texts used by the script below (checks before the upload)
$avxJs = array(
    'format'  => tt_t('AVATAR_ERR_FORMAT', 'Allowed formats are JPG, PNG, GIF and WebP.'),
    'toobig'  => tt_t('AVATAR_JS_TOO_BIG', 'The picture is too large (%1). Largest: %2.'),
    'unread'  => tt_t('AVATAR_JS_UNREADABLE', 'This file cannot be read as a picture.'),
    'sending' => tt_t('AVATAR_JS_SENDING', 'Uploading...'),
);

stdhead(T_("UP_AVATAR"));
begin_frame(T_("UP_AVATAR"));
tt_account_menu("avatar");
?>
<div class="tt-narrow" id="avx" data-max="<?= (int) $maxBytes ?>" data-texts="<?= avx_h(json_encode($avxJs)) ?>">

    <?php if ($result): ?>
    <div class="tt-notice <?= $result['type'] === 'ok' ? 'is-success' : 'is-danger' ?>" role="status">
        <i class="fa-solid <?= $result['type'] === 'ok' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
        <div class="tt-notice-body">
            <?= avx_h($result['msg']) ?>
            <?php if ($result['note'] !== ''): ?><br /><span class="tt-warning"><?= avx_h($result['note']) ?></span><?php endif; ?>
            <?php if ($result['type'] === 'ok'): ?><br /><a href="<?= avx_h($accountUrl) ?>"><?= avx_h(T_("ACCOUNT")) ?></a><?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="tt-card">
        <div class="tt-card-head"><i class="fa-solid fa-circle-user"></i><?= tt_t('AVATAR_CURRENT', 'Current avatar') ?></div>
        <div class="tt-card-body tt-row" style="gap:16px">
            <?= tt_avatar($shownAvatar, $CURUSER['username'], 'lg') ?>
            <div class="tt-spacer">
                <p class="tt-muted"><?= $curAvatar !== '' ? tt_t('AVATAR_HOW_OTHERS_SEE', 'This is how others see you on the site.') : tt_t('AVATAR_NONE_YET', 'You have no avatar yet. Choose a picture below.') ?></p>
                <?php if ($curAvatar !== ''): ?>
                <form method="post" action="upavatar.php?action=remove" class="tt-mt" onsubmit="return confirm('<?= avx_h(addslashes(tt_t('AVATAR_REMOVE_CONFIRM', 'Remove your avatar?'))) ?>');">
                    <button type="submit" class="tt-btn tt-btn-danger tt-btn-sm"><i class="fa-solid fa-trash"></i> <?= tt_t('AVATAR_REMOVE', 'Remove avatar') ?></button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="tt-card">
        <div class="tt-card-head"><i class="fa-solid fa-upload"></i><?= avx_h(T_("UP_AVATAR")) ?></div>
        <div class="tt-card-body">
            <form method="post" action="upavatar.php?action=post" enctype="multipart/form-data" id="avx-form">
                <label class="tt-drop" id="avx-drop">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <b><?= tt_t('AVATAR_CHOOSE', 'Choose a picture') ?></b>
                    <span><?= tt_t('AVATAR_DRAG_HINT', 'Drag a picture here or click to choose one.') ?></span>
                    <span>JPG, PNG, GIF, WebP<?= $maxBytes > 0 ? ' &middot; ' . tt_t('AVATAR_MAX', 'max.') . ' ' . avx_h(mksize($maxBytes)) : '' ?></span>
                    <input type="file" name="avatar" id="avx-file" accept="image/jpeg,image/png,image/gif,image/webp" aria-label="<?= avx_h(tt_t('AVATAR_CHOOSE', 'Choose a picture')) ?>">
                </label>

                <div class="tt-notice is-danger tt-mt" id="avx-err" hidden role="alert"><i class="fa-solid fa-circle-exclamation"></i><div class="tt-notice-body" id="avx-err-text"></div></div>

                <div class="tt-preview" id="avx-preview" hidden>
                    <span class="tt-avatar is-lg"><img id="avx-prev" src="" alt="<?= avx_h(tt_t('AVATAR_PREVIEW', 'Preview')) ?>"></span>
                    <div class="tt-preview-meta" id="avx-meta"></div>
                </div>

                <div class="tt-setting">
                    <div>
                        <b><?= tt_t('AVATAR_CROP', 'Crop to a square') ?></b>
                        <span class="tt-help"><?= tt_t('AVATAR_CROP_HINT', 'Uses the middle of the picture, so all avatars look the same.') ?></span>
                    </div>
                    <label class="tt-switch">
                        <input type="checkbox" name="crop" value="1" id="avx-crop" checked aria-label="<?= avx_h(tt_t('AVATAR_CROP', 'Crop to a square')) ?>">
                        <span></span>
                    </label>
                </div>

                <div class="tt-row tt-mt">
                    <button type="submit" class="tt-btn tt-btn-primary" id="avx-submit"><i class="fa-solid fa-upload"></i> <span><?= avx_h(T_("UP_AVATAR")) ?></span></button>
                    <a class="tt-btn" href="<?= avx_h($accountUrl) ?>"><i class="fa-solid fa-gear"></i> <?= avx_h(T_("ACCOUNT")) ?></a>
                </div>
            </form>
        </div>
    </div>

    <div class="tt-card">
        <div class="tt-card-head"><i class="fa-solid fa-circle-info"></i><?= tt_t('AVATAR_RULES', 'Rules') ?></div>
        <div class="tt-card-body">
            <ul class="tt-list">
                <li><?= tt_t('AVATAR_RULE_FORMATS', 'Allowed formats: JPG, PNG, GIF (also animated) and WebP.') ?></li>
                <?php if ($maxBytes > 0): ?><li><?= sprintf(tt_t('AVATAR_RULE_SIZE', 'Largest file size: %s.'), avx_h(mksize($maxBytes))) ?></li><?php endif; ?>
                <li><?= sprintf(tt_t('AVATAR_RULE_RESIZE', 'The picture is resized automatically to at most %s px.'), (int) $avx_max_w . '&times;' . (int) $avx_max_h) ?></li>
                <li><?= tt_t('AVATAR_RULE_ROTATE', 'Photos from phones are turned the right way automatically.') ?></li>
            </ul>
        </div>
    </div>
</div>

<script>
(function () {
    var root = document.getElementById('avx');
    if (!root) return;

    var T = {};
    try { T = JSON.parse(root.getAttribute('data-texts')) || {}; } catch (e) {}

    var form = document.getElementById('avx-form');
    var input = document.getElementById('avx-file');
    var drop = document.getElementById('avx-drop');
    var err = document.getElementById('avx-err');
    var errText = document.getElementById('avx-err-text');
    var box = document.getElementById('avx-preview');
    var prev = document.getElementById('avx-prev');
    var meta = document.getElementById('avx-meta');
    var crop = document.getElementById('avx-crop');
    var btn = document.getElementById('avx-submit');
    var max = parseInt(root.getAttribute('data-max'), 10) || 0;
    var types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    var exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    var lastUrl = null;

    btn.disabled = true;

    function fmt(b) {
        if (b >= 1048576) return (b / 1048576).toFixed(2) + ' MB';
        if (b >= 1024) return (b / 1024).toFixed(1) + ' KB';
        return b + ' B';
    }
    function fail(msg) {
        errText.textContent = msg; err.hidden = !msg;
        if (msg) { box.hidden = true; btn.disabled = true; input.value = ''; }
    }
    function fit() { prev.style.objectFit = crop.checked ? 'cover' : 'contain'; }

    function pick(file) {
        err.hidden = true; btn.disabled = true; box.hidden = true;
        if (!file) return;
        var ext = (file.name.split('.').pop() || '').toLowerCase();
        if (types.indexOf(file.type) === -1 && exts.indexOf(ext) === -1) {
            return fail(T.format);
        }
        if (max && file.size > max) {
            return fail(String(T.toobig).replace('%1', fmt(file.size)).replace('%2', fmt(max)));
        }
        if (lastUrl) URL.revokeObjectURL(lastUrl);
        lastUrl = URL.createObjectURL(file);
        var probe = new Image();
        probe.onload = function () {
            prev.src = lastUrl;
            meta.textContent = file.name + ' · ' + probe.naturalWidth + '×' + probe.naturalHeight + ' px · ' + fmt(file.size);
            fit(); box.hidden = false; btn.disabled = false;
        };
        probe.onerror = function () { fail(T.unread); };
        probe.src = lastUrl;
    }

    input.addEventListener('change', function () { pick(input.files && input.files[0]); });
    crop.addEventListener('change', fit);

    ['dragenter', 'dragover'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-drag'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('is-drag'); });
    });
    drop.addEventListener('drop', function (e) {
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            pick(input.files[0]);
        }
    });

    form.addEventListener('submit', function () {
        btn.disabled = true;
        var label = btn.querySelector('span');
        if (label) label.textContent = T.sending;
    });
})();
</script>
<?php
end_frame();
stdfoot();
?>
