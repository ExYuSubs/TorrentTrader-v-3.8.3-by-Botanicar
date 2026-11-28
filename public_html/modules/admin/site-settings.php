<?php

#================================#
#       TorrentTrader 3.8.3      #
#  __TT_SITENAME__ tracker - Site settings #
#================================#
#
#  modules/admin/site-settings.php - settings from the admin panel (27.11.2026)
#   - change some settings of config.php here: download slots, Hit & Run,
#     seed bonus and shop prices, invites, class colours, x2 / freeleech /
#     thanks, side blocks
#   - config.php stays the base; a value changed here is stored in the table
#     site_settings and overrides config.php (label "panel"); the reset button
#     takes the config.php value back
#   - ONLY the keys of tt_settings_schema() (backend/extras.php, section 10)
#     can be stored, every value is checked (numbers within limits, colours
#     only #rrggbb); API keys, payment secrets, database and paths are never
#     shown or stored here
#   - access: class SITE_SETTINGS_CLASS (config.php only, default 7),
#     CSRF token, every change goes to the site log
#   - needs sql/tracker_site_settings_install.sql
#   - 27.11.2026 (later): number fields with own - / + buttons (the browser
#     arrows were glued to the digits), source badges line up on every row,
#     class table tidied (label, badge and hint)
#   - 28.11.2026: Blocks tab - where the side blocks are shown (BLOCKS_SHOW,
#     BLOCKS_PAGES with the new field type "pages"), left / right column on / off
#

require_once("backend/functions.php");
dbconn();
loggedinonly();

tt_ex_need_class((int)($site_config['SITE_SETTINGS_CLASS'] ?? 7));   // read directly: this key can not be changed in the panel

if (!function_exists('tt_settings_schema'))
	show_error_msg(T_("ERROR"), "backend/extras.php is too old (section 10 missing).", 1);
if (!tt_settings_ready())
	show_error_msg(T_("ERROR"), tt_t("SET_NO_TABLE", "The table site_settings is missing - run sql/tracker_site_settings_install.sql first."), 1);

$schema = tt_settings_schema();
$tabs   = tt_settings_tabs();
$tab    = (string)($_GET['tab'] ?? $_POST['tab'] ?? 'slots');
if (!isset($tabs[$tab]))
	$tab = 'slots';

// classes of this site (for the slot table and the colour preview)
$classes = array();
$res = SQL_Query_exec("SELECT group_id, level FROM `groups` ORDER BY group_id");
while ($res && ($r = mysqli_fetch_assoc($res)))
	$classes[(int)$r['group_id']] = (string)$r['level'];

/** Label of a field in the language of the member. */
function ss_label($k, $f) {
	return tt_t("SET_" . strtoupper($k), $f['label']);
}

/** A value as short text for the site log. */
function ss_txt($v) {
	if (is_bool($v)) return $v ? 'on' : 'off';
	if (is_array($v)) { $p = array(); foreach ($v as $a => $b) $p[] = "$a:$b"; return implode(" ", $p); }
	if ($v === null || $v === '') return '-';
	return (string)$v;
}

/** Normalised config.php value of a key (for comparing). */
function ss_cfg($k, $f) {
	$v = tt_settings_config_value($k);
	if ($v === null || $v === '')
		$v = $f['default'];
	if ($f['type'] === 'classmap') {
		$v = is_array($v) ? $v : array();
		$o = array();
		foreach ($v as $a => $b) $o[(int)$a] = (int)$b;
		ksort($o);
		return $o;
	}
	if ($f['type'] === 'bool') return (bool)$v;
	if ($f['type'] === 'int') return (int)$v;
	if ($f['type'] === 'float') return round((float)$v, 2);
	return strtolower(trim((string)$v));   // color, choice
}

$stored = tt_settings_stored();

/* ------------------------------------------------------------------ actions */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	tt_csrf_require();
	$do = (string)($_POST['do'] ?? '');
	$errors = array();
	$changed = 0;
	$me = $CURUSER['username'];

	if ($do === 'reset_key') {
		$k = (string)($_POST['key'] ?? '');
		if (isset($schema[$k]) && array_key_exists($k, $stored)) {
			tt_settings_save($k, null, $CURUSER['id']);
			write_log(tt_h($me) . " has reset the site setting $k to the config.php value");
			$changed++;
		}
	} elseif ($do === 'reset_tab') {
		foreach ($schema as $k => $f) {
			if ($f['tab'] === $tab && array_key_exists($k, $stored)) {
				tt_settings_save($k, null, $CURUSER['id']);
				$changed++;
			}
		}
		if ($changed)
			write_log(tt_h($me) . " has reset the site settings of tab '$tab' to config.php");
	} elseif ($do === 'save') {
		foreach ($schema as $k => $f) {
			if ($f['tab'] !== $tab)
				continue;
			// value from the form
			if ($f['type'] === 'bool') {
				$raw = !empty($_POST['v'][$k]);
			} elseif ($f['type'] === 'classmap') {
				$raw = array();
				foreach ((array)($_POST['v'][$k] ?? array()) as $c => $n)
					if (trim((string)$n) !== '') $raw[(int)$c] = $n;
			} else {
				$raw = trim((string)($_POST['v'][$k] ?? ''));
				$cfgRaw = tt_settings_config_value($k);
				if ($raw !== '' && !array_key_exists($k, $stored) && is_scalar($cfgRaw) && $raw === trim((string)$cfgRaw))
					continue;   // unchanged config.php value (may be in an old format, e.g. #f00 or "red")
				if ($raw === '') {
					// empty field = use config.php again
					if (array_key_exists($k, $stored)) { tt_settings_save($k, null, $CURUSER['id']); $changed++; }
					continue;
				}
			}
			list($ok, $val) = tt_settings_clean($f, $raw);
			if (!$ok) {
				$errors[] = ss_label($k, $f) . ($f['min'] !== null ? " (" . $f['min'] . " - " . $f['max'] . ")" : ($f['type'] === 'color' ? " (#rrggbb)" : ""));
				continue;
			}
			$cfg = ss_cfg($k, $f);
			$old = array_key_exists($k, $stored) ? $stored[$k] : $cfg;
			if ($val == $cfg && (!is_array($val) || $val === $cfg)) {
				// same as config.php: no panel value needed
				if (array_key_exists($k, $stored)) {
					tt_settings_save($k, null, $CURUSER['id']);
					write_log(tt_h($me) . " has changed the site setting $k: " . tt_h(ss_txt($old)) . " -> " . tt_h(ss_txt($val)) . " (config.php value)");
					$changed++;
				}
				continue;
			}
			if (array_key_exists($k, $stored) && $stored[$k] === $val)
				continue;
			tt_settings_save($k, $val, $CURUSER['id']);
			write_log(tt_h($me) . " has changed the site setting $k: " . tt_h(ss_txt($old)) . " -> " . tt_h(ss_txt($val)));
			$changed++;
		}
	}

	if ($errors) {
		$msg = tt_t("SET_ERRORS", "These values were not saved (outside the allowed range):") . " " . implode(", ", $errors);
		tt_redirect("site-settings.php?tab=$tab", $msg, "error");
	}
	tt_redirect("site-settings.php?tab=$tab", $changed ? tt_t("SET_SAVED", "The settings have been saved.") : tt_t("SET_NOTHING", "Nothing was changed."), $changed ? "success" : "info");
}

/* ------------------------------------------------------------------ page */

tt_ex_head(tt_t("SET_TITLE", "Site settings"));
?>
<style>
.ss-intro{display:flex;gap:10px;align-items:flex-start;padding:12px 14px;border:1px dotted var(--border-strong);border-radius:12px;color:var(--text-muted);margin-bottom:16px;line-height:1.6}
.ss-intro i{color:var(--warning);margin-top:4px}
.ss-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:16px}
.ss-tabs a{display:inline-flex;align-items:center;gap:7px;padding:8px 14px;border-radius:999px;border:1px solid var(--border);color:var(--text)!important;text-decoration:none!important;font-weight:600}
.ss-tabs a i{color:var(--c)}
.ss-tabs a.is-active,.ss-tabs a:hover{background:var(--surface-2);border-color:var(--link)}
.ss-card{background:var(--surface-2);border:1px solid var(--border);border-radius:14px;padding:6px 16px;margin-bottom:14px}
.ss-row{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:12px;align-items:center;padding:10px 0;border-bottom:1px dotted var(--border-strong)}
.ss-row:last-child{border-bottom:0}
.ss-card label b{display:block;font-weight:600}
.ss-card label small{display:block;margin-top:2px;color:var(--text-muted);font-size:12px;font-family:monospace}
.ss-map{padding:12px 0;border-bottom:1px dotted var(--border-strong)}
.ss-map-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}
.ss-map .ss-table td:last-child,.ss-map .ss-table th:last-child{text-align:right;width:150px}
.ss-hint{color:var(--text-muted);font-size:12px;margin-top:6px}
.ss-ctl{display:flex;gap:8px;align-items:center;justify-content:flex-end;flex-wrap:wrap}
.ss-inp{width:110px;height:34px;box-sizing:border-box;background:var(--bg);border:1px solid var(--border-strong);border-radius:8px;color:var(--text);padding:0 10px;font:inherit;text-align:right}
.ss-inp:focus{outline:none;border-color:var(--link)}
.ss-inp.is-hex{width:104px;text-align:left;font-family:monospace}
/* number fields: no browser arrows glued to the digits - own - / + buttons (added by the script below) */
.ss-inp[type=number]{-moz-appearance:textfield;appearance:textfield}
.ss-inp[type=number]::-webkit-inner-spin-button,.ss-inp[type=number]::-webkit-outer-spin-button{-webkit-appearance:none;margin:0}
.ss-num{display:inline-flex;align-items:stretch;height:34px;border:1px solid var(--border-strong);border-radius:8px;background:var(--bg);overflow:hidden}
.ss-num:focus-within{border-color:var(--link)}
.ss-num .ss-inp{width:72px;height:auto;border:0;border-radius:0;background:transparent;text-align:center;padding:0 6px;font-variant-numeric:tabular-nums}
.ss-num .ss-inp::placeholder{color:var(--text-muted);opacity:.6}
.ss-step{width:30px;border:0;background:var(--surface-2);color:var(--text-muted);font-size:12px;cursor:pointer;padding:0}
.ss-step:hover{color:var(--link);background:color-mix(in srgb,var(--link) 12%,var(--surface-2))}
.ss-step:first-child{border-right:1px solid var(--border-strong)}
.ss-step:last-child{border-left:1px solid var(--border-strong)}
.ss-src{display:inline-block;min-width:62px;box-sizing:border-box;text-align:center;font-size:10.5px;font-weight:700;padding:3px 8px;border-radius:999px;text-transform:uppercase;letter-spacing:.04em;white-space:nowrap}
.ss-srcbox{display:inline-flex;align-items:center;justify-content:flex-start;gap:6px;width:100px}   /* same width on every row: badges line up */
.ss-src.is-cfg{color:var(--text-muted);border:1px solid var(--border-strong)}
.ss-src.is-panel{color:var(--warning);background:color-mix(in srgb,var(--warning) 12%,transparent);border:1px solid color-mix(in srgb,var(--warning) 40%,transparent)}
.ss-reset{width:28px;height:28px;padding:0;border-radius:50%;display:inline-grid;place-items:center;border:1px solid var(--border-strong);background:transparent;color:var(--text-muted);cursor:pointer;font-size:11px}
.ss-reset:hover{color:var(--warning);border-color:var(--warning)}
.ss-switch{position:relative;display:inline-block;width:42px;height:24px}
.ss-switch input{opacity:0;width:0;height:0}
.ss-switch span{position:absolute;inset:0;border-radius:999px;background:var(--border-strong);transition:background .2s;cursor:pointer}
.ss-switch span::after{content:"";position:absolute;left:3px;top:3px;width:18px;height:18px;border-radius:50%;background:#fff;transition:transform .2s}
.ss-switch input:checked + span{background:var(--success)}
.ss-switch input:checked + span::after{transform:translateX(18px)}
.ss-table{width:100%;border-collapse:collapse}
.ss-table th,.ss-table td{padding:8px 6px;border-bottom:1px dotted var(--border-strong);text-align:left}
.ss-table th{color:var(--text-muted);font-size:12px;text-transform:uppercase;letter-spacing:.05em}
.ss-pill{display:inline-flex;align-items:center;gap:6px;padding:3px 11px;border-radius:999px;font-weight:700;color:var(--c);border:1px solid color-mix(in srgb,var(--c) 45%,transparent);background:color-mix(in srgb,var(--c) 12%,transparent)}
.ss-color{width:34px;height:30px;padding:0;border:2px solid var(--border-strong);border-radius:8px;background:none;cursor:pointer}
.ss-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:6px;flex-wrap:wrap}
.ss-lock{display:flex;gap:10px;align-items:center;margin-top:16px;padding:10px 14px;border-radius:12px;background:color-mix(in srgb,var(--danger) 8%,transparent);border:1px solid color-mix(in srgb,var(--danger) 30%,transparent);color:var(--text-muted);font-size:13px}
.ss-lock i{color:var(--danger)}
@media (max-width:700px){.ss-row{grid-template-columns:1fr}.ss-ctl{justify-content:flex-start}}
</style>
<?php
begin_frame("<i class='fa-solid fa-sliders'></i> " . tt_t("SET_TITLE", "Site settings"));
echo "<div class='ex-wrap'>";

echo "<div class='ss-intro'><i class='fa-solid fa-circle-info'></i><div>" . tt_t("SET_INTRO", "The values of <b>config.php</b> are the base. What you change here has priority (label <span class='ss-src is-panel'>panel</span>). The <i class='fa-solid fa-rotate-left'></i> button takes the config.php value back; an empty field does the same.") . "</div></div>";

echo "<div class='ss-tabs'>";
foreach ($tabs as $tk => $t)
	echo "<a href='site-settings.php?tab=$tk' class='" . ($tk === $tab ? "is-active" : "") . "' style='--c:{$t['color']}'><i class='fa-solid {$t['icon']}'></i>" . tt_h($t['label']) . "</a>";
echo "</div>";

/** Source label + reset button (separate small form, posted with form= attribute). */
$srcHtml = static function ($k) use ($stored) {
	if (!array_key_exists($k, $stored))
		return "<span class='ss-srcbox'><span class='ss-src is-cfg'>config</span></span>";
	return "<span class='ss-srcbox'><span class='ss-src is-panel'>panel</span><button type='submit' form='ss-reset-" . tt_h($k) . "' class='ss-reset' title='" . tt_h(tt_t("SET_RESET_ONE", "Back to the config.php value")) . "'><i class='fa-solid fa-rotate-left'></i></button></span>";
};

echo "<form method='post' action='site-settings.php?tab=$tab' id='ss-form'><input type='hidden' name='do' value='save' /><input type='hidden' name='tab' value='" . tt_h($tab) . "' />";
echo "<div class='ss-card'>";
foreach ($schema as $k => $f) {
	if ($f['tab'] !== $tab)
		continue;
	$cur = array_key_exists($k, $stored) ? $stored[$k] : ss_cfg($k, $f);
	$name = "v[" . tt_h($k) . "]";
	$label = "<label><b>" . tt_h(ss_label($k, $f)) . "</b><small>" . tt_h($k) . "</small></label>";

	if ($f['type'] === 'classmap') {
		echo "<div class='ss-map'><div class='ss-map-head'>$label" . $srcHtml($k) . "</div><table class='ss-table' style='margin-top:8px'><tr><th>" . tt_t("SET_CLASS", "Class") . "</th><th>" . tt_t("SET_VALUE", "Value") . "</th></tr>";
		foreach ($classes as $cid => $cname) {
			$v = $cur[$cid] ?? '';
			echo "<tr><td>" . (int)$cid . " &middot; " . tt_h($cname) . "</td><td><input type='number' class='ss-inp' name='{$name}[$cid]' min='{$f['min']}' max='{$f['max']}' value='" . tt_h((string)$v) . "' placeholder='-' /></td></tr>";
		}
		echo "</table><div class='ss-hint'>" . tt_t("SET_MAP_HINT", "Empty or 0 = no limit for that class.") . "</div></div>";
		continue;
	}

	echo "<div class='ss-row'>$label<div class='ss-ctl'>";
	if ($f['type'] === 'bool') {
		echo "<label class='ss-switch'><input type='checkbox' name='$name' value='1'" . ($cur ? " checked='checked'" : "") . " /><span></span></label>";
	} elseif ($f['type'] === 'choice') {
		echo "<select name='$name' class='ss-inp' style='width:auto;text-align:left'>";
		foreach ($f['options'] as $o)
			echo "<option value='" . tt_h($o) . "'" . ((string)$cur === $o ? " selected='selected'" : "") . ">" . tt_h(tt_t("SET_OPT_" . strtoupper($o), $o)) . "</option>";
		echo "</select>";
	} elseif ($f['type'] === 'pages') {
		echo "<input type='text' class='ss-inp ss-pages' name='$name' value='" . tt_h((string)$cur) . "' maxlength='600' placeholder='index, forums' style='flex:1 1 160px;min-width:0;max-width:320px;width:auto;text-align:left' />";
	} elseif ($f['type'] === 'color') {
		$hex = preg_match('/^#[0-9a-f]{6}$/i', (string)$cur) ? strtolower($cur) : '';
		$cls = array('user_color' => 1, 'power_user_color' => 2, 'vip_color' => 3, 'uploader_color' => 4, 'moderator_color' => 5, 'super_moderator_color' => 6, 'administrator_color' => 7, 'siteowner_color' => 8);
		$sample = isset($cls[$k], $classes[$cls[$k]]) ? $classes[$cls[$k]] : tt_t("ACP_SYSTEM", "System");
		echo "<span class='ss-pill' data-ss-preview='" . tt_h($k) . "' style='--c:" . tt_h((string)$cur ?: 'var(--text)') . "'><i class='fa-solid fa-user'></i>" . tt_h($sample) . "</span>"
			. "<input type='color' class='ss-color' value='" . ($hex ?: '#ffffff') . "' data-ss-for='" . tt_h($k) . "' />"
			. "<input type='text' class='ss-inp is-hex' name='$name' id='ss-" . tt_h($k) . "' value='" . tt_h((string)$cur) . "' maxlength='7' placeholder='#rrggbb' />";
	} else {
		$step = $f['type'] === 'float' ? "0.01" : "1";
		$inc = $f['type'] === 'float' ? "0.1" : ($f['max'] >= 10000 ? "50" : "1");   // what one click on - / + changes
		echo "<input type='number' class='ss-inp' name='$name' min='{$f['min']}' max='{$f['max']}' step='$step' data-inc='$inc' value='" . tt_h((string)$cur) . "' />";
	}
	echo $srcHtml($k) . "</div></div>";
}
echo "</div>";
echo "<div class='ss-actions'>
	<button type='submit' form='ss-reset-tab' class='ex-btn'" . tt_ex_confirm(tt_t("SET_RESET_TAB_Q", "Take all values of this tab back from config.php?")) . "><i class='fa-solid fa-rotate-left'></i> " . tt_t("SET_RESET_TAB", "Reset this tab to config.php") . "</button>
	<button type='submit' class='ex-btn ex-btn-primary'><i class='fa-solid fa-floppy-disk'></i> " . tt_t("SET_SAVE", "Save") . "</button>
</div></form>";

// small forms for the reset buttons (outside the main form)
echo "<form method='post' action='site-settings.php?tab=$tab' id='ss-reset-tab'><input type='hidden' name='do' value='reset_tab' /><input type='hidden' name='tab' value='" . tt_h($tab) . "' /></form>";
foreach ($stored as $k => $v)
	if (isset($schema[$k]) && $schema[$k]['tab'] === $tab)
		echo "<form method='post' action='site-settings.php?tab=$tab' id='ss-reset-" . tt_h($k) . "'><input type='hidden' name='do' value='reset_key' /><input type='hidden' name='key' value='" . tt_h($k) . "' /><input type='hidden' name='tab' value='" . tt_h($tab) . "' /></form>";

echo "<div class='ss-lock'><i class='fa-solid fa-lock'></i>" . tt_t("SET_LOCKED", "API keys (YouTube, IMDb, TMDB, OMDb), PayPal / Patreon secrets, the database and the paths are changed only in config.php and are not shown here.") . "</div>";
echo "</div>";
?>
<script>
// number fields: wrap each one in  -  [value]  +  (keeps min / max / step of the field)
document.querySelectorAll('#ss-form input.ss-inp[type=number]').forEach(function (inp) {
	var box = document.createElement('span');
	box.className = 'ss-num';
	inp.parentNode.insertBefore(box, inp);
	function btn(txt, dir) {
		var b = document.createElement('button');
		b.type = 'button';
		b.className = 'ss-step';
		b.setAttribute('aria-label', dir < 0 ? '-' : '+');
		b.innerHTML = txt;
		b.addEventListener('click', function () {
			var inc = parseFloat(inp.getAttribute('data-inc') || inp.step || '1') || 1;
			var v = inp.value === '' ? (inp.min !== '' ? parseFloat(inp.min) : 0) : parseFloat(inp.value) + dir * inc;
			if (inp.min !== '') v = Math.max(parseFloat(inp.min), v);
			if (inp.max !== '') v = Math.min(parseFloat(inp.max), v);
			inp.value = Math.round(v * 100) / 100;
			inp.dispatchEvent(new Event('input', {bubbles: true}));
		});
		return b;
	}
	box.appendChild(btn("<i class='fa-solid fa-minus'></i>", -1));
	box.appendChild(inp);
	box.appendChild(btn("<i class='fa-solid fa-plus'></i>", 1));
});
// colour picker <-> hex field <-> preview
document.querySelectorAll('[data-ss-for]').forEach(function (picker) {
	var key = picker.getAttribute('data-ss-for');
	var text = document.getElementById('ss-' + key);
	var prev = document.querySelector('[data-ss-preview="' + key + '"]');
	function show(v) { if (prev && /^#[0-9a-f]{6}$/i.test(v)) prev.style.setProperty('--c', v); }
	picker.addEventListener('input', function () { text.value = picker.value; show(picker.value); });
	text.addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(text.value)) { picker.value = text.value.toLowerCase(); show(text.value); } });
});
</script>
<?php
end_frame();
stdfoot();
