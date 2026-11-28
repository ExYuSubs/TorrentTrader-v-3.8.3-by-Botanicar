<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - Owner images  #
#================================#
#
#  modules/admin/imghost-owner.php - private image host of the owner (25.11.2026)
#  For logos, banners, images in news / announcements / rules ...
#   - access: class IMGHOST_OWNER_CLASS (config.php, default 11)
#   - only real images (checked with getimagesize): jpg, png, gif, webp
#   - random file names, files in IMGHOST_DIR/YYYY/MM (default uploads/owner-images)
#   - the folder gets an .htaccess that forbids running scripts and listing
#   - copy buttons for the direct link, BBCode and HTML
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

tt_ex_need_class(tt_cfg('IMGHOST_OWNER_CLASS', 11));
if ($_SERVER['REQUEST_METHOD'] === 'POST')
	tt_csrf_require();

$IMG_TYPES = array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp');
$dir = trim(str_replace('\\', '/', (string)tt_cfg('IMGHOST_DIR', 'uploads/owner-images')), '/');
if ($dir === '' || strpos($dir, '..') !== false)
	$dir = 'uploads/owner-images';
$maxbytes = (int)round((float)tt_cfg('IMGHOST_MAX_MB', 5) * 1048576);

/** Creates the image folder with a protecting .htaccess and an empty index.html. */
function img_prepare_dir($dir) {
	if (!is_dir($dir))
		@mkdir($dir, 0755, true);
	if (is_dir($dir) && !is_file("$dir/.htaccess"))
		@file_put_contents("$dir/.htaccess", "# Owner image host - only images, no scripts, no listing\nOptions -Indexes -ExecCGI\n<FilesMatch \"\\.(php[0-9]?|phtml|phar|pl|py|cgi|sh|asp|aspx|jsp|htaccess)$\">\n\t<IfModule mod_authz_core.c>\n\t\tRequire all denied\n\t</IfModule>\n\t<IfModule !mod_authz_core.c>\n\t\tOrder allow,deny\n\t\tDeny from all\n\t</IfModule>\n</FilesMatch>\n<IfModule mod_headers.c>\n\tHeader set X-Content-Type-Options \"nosniff\"\n</IfModule>\n");
	if (is_dir($dir) && !is_file("$dir/index.html"))
		@file_put_contents("$dir/index.html", '');
	return is_dir($dir) && is_writable($dir);
}

/** Public address of an image. */
function img_url($dir, $file) {
	return tt_ex_url($dir . '/' . $file);
}

// ===================================================================== upload
if (($_POST['do'] ?? '') === 'upload') {
	if (!img_prepare_dir($dir))
		show_error_msg(T_("ERROR"), sprintf(tt_t("IMG_DIR_NOT_WRITABLE", "The folder %s does not exist or is not writable (chmod 755)."), tt_h($dir)), 1);

	$title = mb_substr(trim((string)($_POST['title'] ?? '')), 0, 255);
	$files = $_FILES['images'] ?? null;
	$ok = 0; $errors = array();
	if (is_array($files) && is_array($files['name'])) {
		$sub = gmdate('Y/m');
		$target = "$dir/$sub";
		img_prepare_dir($target);
		$max = min(count($files['name']), (int)tt_cfg('IMGHOST_MAX_FILES', 20));
		for ($i = 0; $i < $max; $i++) {
			$orig = basename((string)$files['name'][$i]);
			if ((int)$files['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
			if ((int)$files['error'][$i] !== UPLOAD_ERR_OK || !is_uploaded_file($files['tmp_name'][$i])) { $errors[] = tt_h($orig) . ": " . tt_t("IMG_ERR_UPLOAD", "upload failed"); continue; }
			if ((int)$files['size'][$i] > $maxbytes) { $errors[] = tt_h($orig) . ": " . tt_t("IMG_ERR_SIZE", "file is too big"); continue; }
			$info = @getimagesize($files['tmp_name'][$i]);
			$mime = $info['mime'] ?? '';
			if (!$info || !isset($IMG_TYPES[$mime]) || (int)$info[0] < 1 || (int)$info[1] < 1) { $errors[] = tt_h($orig) . ": " . tt_t("IMG_ERR_TYPE", "not an allowed image (jpg, png, gif, webp)"); continue; }
			// the extension always comes from the real image type, the name is random
			$name = bin2hex(random_bytes(10)) . '.' . $IMG_TYPES[$mime];
			if (!@move_uploaded_file($files['tmp_name'][$i], "$target/$name")) { $errors[] = tt_h($orig) . ": " . tt_t("IMG_ERR_MOVE", "could not be saved"); continue; }
			@chmod("$target/$name", 0644);
			SQL_Query_exec("INSERT INTO owner_images (user_id, filename, original_name, title, mime, size, width, height, added) VALUES ("
				. (int)$CURUSER['id'] . ", " . tt_sqlq("$sub/$name") . ", " . tt_sqlq(mb_substr($orig, 0, 255)) . ", " . tt_sqlq($title) . ", " . tt_sqlq($mime) . ", "
				. (int)$files['size'][$i] . ", " . (int)$info[0] . ", " . (int)$info[1] . ", " . tt_sqlq(get_date_time()) . ")");
			$ok++;
		}
	}
	$msg = sprintf(tt_t("IMG_UPLOADED", "Uploaded images: %s"), "<b>$ok</b>") . ($errors ? "<br />" . implode("<br />", $errors) : "");
	tt_redirect("imghost-owner.php", $msg, $errors ? ($ok ? "warning" : "error") : "success", $errors ? 6 : 3);
}

// ===================================================================== delete
if (($_POST['do'] ?? '') === 'delete') {
	$ids = tt_ex_ids($_POST['ids'] ?? array());
	$n = 0;
	$base = realpath($dir);
	foreach ($ids as $id) {
		$img = tt_ex_row("SELECT id, filename FROM owner_images WHERE id = $id");
		if (!$img) continue;
		$path = realpath($dir . '/' . $img['filename']);
		// the file must really be inside the image folder
		if ($path && $base && strpos($path, $base . DIRECTORY_SEPARATOR) === 0 && is_file($path))
			@unlink($path);
		SQL_Query_exec("DELETE FROM owner_images WHERE id = $id");
		$n++;
	}
	tt_redirect("imghost-owner.php", sprintf(tt_t("IMG_DELETED", "Deleted images: %s"), $n), "success");
}

// ===================================================================== page
tt_ex_head(tt_t("IMG_TITLE", "Owner image host"));
begin_frame("<i class='fa-solid fa-images'></i> " . tt_t("IMG_TITLE", "Owner image host"));

$q = trim((string)($_GET['q'] ?? ''));
$where = ($q !== '') ? "WHERE title LIKE " . tt_sqlq("%$q%") . " OR original_name LIKE " . tt_sqlq("%$q%") : "";
$count = (int)tt_ex_val("SELECT COUNT(*) FROM owner_images $where");
$space = (int)tt_ex_val("SELECT SUM(size) FROM owner_images", 0);
list($pt, $pb, $limit) = pager(40, $count, "imghost-owner.php?q=" . urlencode($q) . "&amp;");

echo "<div class='ex-wrap'>";
if (!img_prepare_dir($dir))
	echo "<div class='tt-notice is-danger'><i class='fa-solid fa-triangle-exclamation'></i><div class='tt-notice-body'>" . sprintf(tt_t("IMG_DIR_NOT_WRITABLE", "The folder %s does not exist or is not writable (chmod 755)."), "<b>" . tt_h($dir) . "</b>") . "</div></div>";

echo "<div class='ex-stats'>
	<div class='ex-stat'>" . tt_t("IMG_COUNT", "Images") . "<b class='ex-info'>" . number_format($count) . "</b></div>
	<div class='ex-stat'>" . tt_t("IMG_SPACE", "Used space") . "<b>" . mksize($space) . "</b></div>
	<div class='ex-stat'>" . tt_t("IMG_MAX", "Max. per file") . "<b>" . mksize($maxbytes) . "</b></div>
</div>";

echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-cloud-arrow-up'></i> " . tt_t("IMG_UPLOAD", "Upload images") . "</span></div><div class='ex-card-body'>
	<form method='post' action='imghost-owner.php' enctype='multipart/form-data'><input type='hidden' name='do' value='upload' />
	<div class='ex-form'>
		<div class='ex-field is-wide'><label>" . tt_t("IMG_FILES", "Images (jpg, png, gif, webp - more at once allowed)") . "</label><input type='file' name='images[]' class='ex-input' accept='image/jpeg,image/png,image/gif,image/webp' multiple='multiple' required='required' /></div>
		<div class='ex-field is-wide'><label>" . tt_t("IMG_TITLE_FIELD", "Title / note (optional)") . "</label><input type='text' name='title' class='ex-input' maxlength='255' /></div>
	</div>
	<div class='ex-actions'><button class='ex-btn ex-btn-primary'><i class='fa-solid fa-upload'></i> " . T_("UPLOAD") . "</button></div>
	</form></div></div>";

echo "<div class='ex-card'><div class='ex-card-head'><span class='ex-card-title'><i class='fa-solid fa-images'></i> " . tt_t("IMG_GALLERY", "Gallery") . "</span>
	<form method='get' action='imghost-owner.php' style='display:flex;gap:6px'><input type='text' name='q' class='ex-input' value='" . tt_h($q) . "' placeholder='" . tt_h(T_("SEARCH")) . "' /><button class='ex-btn'><i class='fa-solid fa-magnifying-glass'></i></button></form></div><div class='ex-card-body'>";

$res = SQL_Query_exec("SELECT i.*, u.username FROM owner_images i LEFT JOIN users u ON u.id = i.user_id $where ORDER BY i.id DESC $limit");
if (!mysqli_num_rows($res)) {
	echo "<div class='ex-empty'>" . tt_t("IMG_NONE", "No images yet.") . "</div>";
} else {
	if ($count > 40) echo $pt;
	echo "<form method='post' action='imghost-owner.php' id='imgform'><input type='hidden' name='do' value='delete' /><div class='ex-gallery'>";
	while ($i = mysqli_fetch_assoc($res)) {
		$url = img_url($dir, $i['filename']);
		$u = tt_h($url);
		$label = tt_h($i['title'] !== '' ? $i['title'] : $i['original_name']);
		echo "<div class='ex-thumb'>
			<a class='img' href='$u' target='_blank' rel='noopener'><img src='$u' alt='$label' loading='lazy' /></a>
			<div class='meta'>
				<label><input type='checkbox' name='ids[]' value='" . (int)$i['id'] . "' /> <b>$label</b></label>
				<span style='opacity:.7'>" . (int)$i['width'] . "x" . (int)$i['height'] . " &middot; " . mksize($i['size']) . " &middot; " . tt_ex_date($i['added'], 'd.m.Y') . "</span>
				<div class='ex-copy'><input class='ex-input' readonly='readonly' value='$u' /><button type='button' class='ex-btn ex-btn-sm' data-copy='$u' title='" . tt_h(tt_t("IMG_COPY_LINK", "Copy link")) . "'><i class='fa-solid fa-link'></i></button></div>
				<div class='ex-copy'><input class='ex-input' readonly='readonly' value='[img]$u" . "[/img]' /><button type='button' class='ex-btn ex-btn-sm' data-copy='[img]$u" . "[/img]' title='BBCode'><i class='fa-solid fa-code'></i></button></div>
				<div class='ex-copy'><input class='ex-input' readonly='readonly' value='" . tt_h("<img src=\"$url\" alt=\"\" />") . "' /><button type='button' class='ex-btn ex-btn-sm' data-copy='" . tt_h("<img src=\"$url\" alt=\"\" />") . "' title='HTML'><i class='fa-brands fa-html5'></i></button></div>
			</div>
		</div>";
	}
	echo "</div><div class='ex-actions'><button class='ex-btn ex-btn-danger'" . tt_ex_confirm(tt_t("IMG_CONFIRM_DELETE", "Delete the selected images? Pages that use them will show a broken image.")) . "><i class='fa-solid fa-trash'></i> " . tt_t("EX_DELETE_SELECTED", "Delete selected") . "</button></div></form>";
	if ($count > 40) echo $pb;
}
echo "</div></div></div>";
?>
<script>
document.addEventListener('click', function (e) {
	var b = e.target.closest('[data-copy]');
	if (!b) return;
	var t = b.getAttribute('data-copy');
	var done = function () { var i = b.innerHTML; b.innerHTML = '<i class="fa-solid fa-check"></i>'; setTimeout(function () { b.innerHTML = i; }, 1200); };
	if (navigator.clipboard) navigator.clipboard.writeText(t).then(done);
	else { var x = b.previousElementSibling; x.select(); document.execCommand('copy'); done(); }
});
</script>
<?php
end_frame();
stdfoot();
?>
