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
#  backend/smilies.php - smilies as emoji (the only source for the whole site).
#  Rewritten 18.11.2026 (same system as on exyusubs.com).
#
#  The codes in the database do NOT change: old posts with :) or :beer: are
#  turned into emoji when they are shown (format_comment -> smilies_render).
#
#  Groups = tabs in the picker (Faces, Hands, People and activities, Food, Objects).
#  Value of a smiley:
#    'emoji'                       plain emoji
#    'fa:classes'                  Font Awesome icon (e.g. 'fa:fa-brands fa-linux')
#    'hdr:classes|LANG_KEY|Text'   header in a torrent description (icon + text)
#    'img:file.gif'                picture from images/smilies/ (not used now)
#
#  New smiley = one line in the right group. All editors and the display get it automatically.
#  Codes that mean the same thing (e.g. :8) and :cool:) show the emoji once in the picker.
#

/** Smiley groups [id => [icon, key, label, items => [code => value]]] */
function smilies_groups(): array
{
	static $g = null;
	if ($g !== null)
		return $g;

	$g = array(
		'faces' => array('icon' => '😀', 'key' => 'SMILEY_TAB_FACES', 'label' => 'Faces', 'items' => array(
			':)'         => '🙂',
			':]'         => '😊',
			':D'         => '😀',
			':happy:'    => '😄',
			':yahoo:'    => '😆',
			':lol:'      => '😂',
			':rofl:'     => '🤣',
			':w00t:'     => '🤩',
			':ilv:'      => '😍',
			':whistle:'  => '😗',
			':P'         => '😛',
			':ras:'      => '😜',
			':tease:'    => '😝',
			':crazy:'    => '🤪',
			':8)'        => '😎',
			':cool:'     => '😎',
			':geek:'     => '🤓',
			':S'         => '😏',
			':sarcastic:'=> '😏',
			':hmm:'      => '🤔',
			':scratch:'  => '🧐',
			':secret:'   => '🤫',
			':|'         => '😐',
			':resent:'   => '😒',
			':-/'        => '😕',
			':('         => '🙁',
			':sorry:'    => '😔',
			':please:'   => '🥺',
			':cry:'      => '😢',
			':weep:'     => '😭',
			':oops:'     => '😳',
			':heat:'     => '🥵',
			':stoned:'   => '🥴',
			':sponge:'   => '🥴',
			':wacko:'    => '😵‍💫',
			':suicid:'   => '😵',
			':angry:'    => '😠',
			':rant:'     => '🤬',
			':evil:'     => '😈',
			':party:'    => '🥳',
		)),
		'hands' => array('icon' => '👋', 'key' => 'SMILEY_TAB_HANDS', 'label' => 'Hands and gestures', 'items' => array(
			':wave:'     => '👋',
			':ok:'       => '👌',
			':good:'     => '👍',
			':t-up:'     => '👍',
			':t-down:'   => '👎',
			':bad:'      => '👎',
			':victory:'  => '✌️',
			':clapp:'    => '👏',
			':friends:'  => '🤝',
			':punish:'   => '🤛',
			':pardon:'   => '🤷',
		)),
		'people' => array('icon' => '🎮', 'key' => 'SMILEY_TAB_PEOPLE', 'label' => 'People and activities', 'items' => array(
			':senile:'   => '👴',
			':super:'    => '🦸',
			':pimp:'     => '🕴️',
			':dance:'    => '💃',
			':santa:'    => '🎅',
			':vip:'      => '👑',
			':gamer:'    => '🎮',
			':fishing:'  => '🎣',
			':hunter:'   => '🏹',
			':shoot:'    => '🔫',
			':rroule:'   => '🎲',
			':dash:'     => '💨',
			':moon:'     => '🍑',
			':sheep1:'   => '🐑',
			':xmas:'     => '🎄',
			':newyear:'  => '🎆',
		)),
		'food' => array('icon' => '🍕', 'key' => 'SMILEY_TAB_FOOD', 'label' => 'Food and drink', 'items' => array(
			':bdance:'   => '🍌',
			':popcorm:'  => '🍿',
			':pepsi:'    => '🥤',
			':drinks:'   => '🍻',
			':hbd:'      => '🎂',
		)),
		'objects' => array('icon' => '💡', 'key' => 'SMILEY_TAB_OBJECTS', 'label' => 'Objects and symbols', 'items' => array(
			':love:'     => '❤️',
			':idea:'     => '💡',
			':read:'     => '📖',
			':mail:'     => '✉️',
			':google:'   => '🔍',
			':bomb:'     => '💣',
			':shit:'     => '💩',
			':yard:'     => '🚧',
			':helpme:'   => '🆘',
			':quest:'    => '❓',
			':!:'        => '❗',
			':warn:'     => '⚠️',
			':fbd:'      => '⛔',
			':dis:'      => '🚫',
			':+y:'       => '✅',
			':-n:'       => '❌',
			':otp:'      => '💬',
			':spam:'     => '🗑️',
		)),
	);
	return $g;
}

/** All codes the site knows [code => value] */
function smilies_map(): array
{
	static $map = null;
	if ($map === null) {
		$map = array();
		foreach (smilies_groups() as $grp)
			$map += $grp['items'];
	}
	return $map;
}

/** Translation with an English fallback (when the key is not in the language file yet) */
function smilies_t(string $key, string $fallback): string
{
	if ($key !== '' && function_exists('T_')) {
		$tr = T_($key);
		if ($tr !== '' && $tr !== $key)
			return $tr;
	}
	return $fallback;
}

/** Site address from config.php (for picture smilies; a relative path does not work on /ID/name pages) */
function smilies_base_url(): string
{
	$u = (string) ($GLOBALS['site_config']['SITEURL'] ?? '');
	return $u !== '' ? rtrim($u, '/') . '/' : '';
}

/** HTML for one smiley (in posts and on the editor buttons) */
function smiley_html(string $code, ?string $val = null): string
{
	if ($val === null) {
		$map = smilies_map();
		if (!isset($map[$code]))
			return htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
		$val = $map[$code];
	}
	$t = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');

	if (strncmp($val, 'fa:', 3) === 0)
		return "<i class='" . htmlspecialchars(substr($val, 3), ENT_QUOTES) . " emo-fa' title='$t' aria-label='$t'></i>";

	if (strncmp($val, 'hdr:', 4) === 0) {
		$p = explode('|', substr($val, 4), 3);
		$label = smilies_t((string) ($p[1] ?? ''), (string) ($p[2] ?? ''));
		return "<span class='emo-hdr' title='$t' style='display:inline-flex;align-items:center;gap:.4em;padding:2px 10px;border-radius:6px;background:rgba(127,127,127,.15)'><i class='" . htmlspecialchars($p[0], ENT_QUOTES) . "'></i> " . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . "</span>";
	}

	if (strncmp($val, 'img:', 4) === 0)
		return "<img class='emo-img' src='" . smilies_base_url() . "images/smilies/" . htmlspecialchars(rawurlencode(substr($val, 4)), ENT_QUOTES) . "' alt='$t' title='$t' style='height:1.6em;width:auto;vertical-align:middle' loading='lazy' />";

	return "<span class='emo' title='$t' role='img' aria-label='$t'>" . htmlspecialchars($val, ENT_QUOTES, 'UTF-8') . "</span>";
}

/** Replaces all codes in a text (one pass, the longer code wins: :rofl: before :) ) */
function smilies_render(string $s): string
{
	static $tr = null;
	if ($tr === null) {
		$tr = array();
		foreach (smilies_map() as $code => $val) {
			$tr[$code] = smiley_html($code, $val);
			$enc = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
			if ($enc !== $code)
				$tr[$enc] = $tr[$code];
		}
	}
	return strtr($s, $tr);
}

/**
 * Groups for the picker: [['id','icon','label','items' => [[code, html], ...]], ...]
 * The same emoji is shown only once (first code). Description headers only with $withHeaders.
 */
function smilies_picker_groups(bool $withHeaders = false, bool $withPersonal = true): array
{
	$out = array();
	$seen = array();
	foreach (smilies_groups() as $id => $grp) {
		if ($id === 'headers' && !$withHeaders)
			continue;
		if ($id === 'personal' && !$withPersonal)
			continue;
		$items = array();
		foreach ($grp['items'] as $code => $val) {
			if (isset($seen[$val]))
				continue;
			$seen[$val] = true;
			$items[] = array($code, smiley_html($code, $val));
		}
		if ($items)
			$out[] = array('id' => $id, 'icon' => $grp['icon'], 'label' => smilies_t($grp['key'], $grp['label']), 'items' => $items);
	}
	return $out;
}

/** Flat list [[code, html], ...] (for small rows of smilies); $limit = 0 -> all */
function smilies_picker_list(int $limit = 0, bool $withPersonal = true): array
{
	$list = array();
	foreach (smilies_picker_groups(false, $withPersonal) as $grp)
		foreach ($grp['items'] as $it)
			$list[] = $it;
	return $limit > 0 ? array_slice($list, 0, $limit) : $list;
}

/**
 * Picker with tabs (like Facebook / Discord): title, row of group icons, emoji grid.
 * $btnClass / $btnAttr = class and attributes of the buttons the page already handles
 * (e.g. 'tt-bb-emo'). Every button has data-code.
 */
function smilies_picker_html(string $btnClass, string $btnAttr = '', bool $withHeaders = false): string
{
	$groups = smilies_picker_groups($withHeaders);
	$h = static function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
	$o = smilies_css() . "<div class='emp'><div class='emp-head'><strong>" . $h(smilies_t('SMILEY_PICK', 'Choose an emoji')) . "</strong></div><div class='emp-tabs' role='tablist'>";
	foreach ($groups as $i => $grp)
		$o .= "<button type='button' class='emp-tab" . ($i === 0 ? " on" : "") . "' data-emp-tab='" . $h($grp['id']) . "' title='" . $h($grp['label']) . "' role='tab'>" . $h($grp['icon']) . "</button>";
	$o .= "</div>";
	foreach ($groups as $i => $grp) {
		$o .= "<div class='emp-grid' data-emp-panel='" . $h($grp['id']) . "'" . ($i === 0 ? "" : " hidden") . ">";
		foreach ($grp['items'] as [$code, $html])
			$o .= "<button type='button' class='" . $h($btnClass) . "' $btnAttr data-code='" . $h($code) . "' title='" . $h($code) . "'>$html</button>";
		$o .= "</div>";
	}
	return $o . "</div>";
}

/** Groups for the JavaScript editor (shout_editor.js): [{t: icon, l: name, i: [[code, html], ...]}] */
function smilies_picker_json(): string
{
	$out = array();
	foreach (smilies_picker_groups() as $grp)
		$out[] = array('t' => $grp['icon'], 'l' => $grp['label'], 'i' => $grp['items']);
	return json_encode($out, JSON_UNESCAPED_UNICODE);
}

/** Style and script for the picker (printed once per page) */
function smilies_css(): string
{
	static $done = false;
	if ($done)
		return '';
	$done = true;
	$sel = array();
	foreach (array('.emp-grid button', '.ms-grid a') as $b)
		$sel[] = "$b .emo,$b .emo-fa";
	$css = implode(',', $sel) . "{display:inline-block;transform:scale(1.4);line-height:1;pointer-events:none}"
		. ".emp-grid button img{pointer-events:none;max-height:26px}"
		. ".se-emo{display:inline-block;user-select:all}"
		// container the page shows / hides: no frame of its own, floats above the content (the script sets position:fixed)
		. ".emp-host:not([hidden]){display:block!important}"
		. ".emp-float{padding:0!important;border:0!important;background:transparent!important;box-shadow:none!important;width:auto!important;max-height:none!important;overflow:visible!important;grid-template-columns:none!important}"
		. ".emp{width:332px;max-width:calc(100vw - 16px);border:1px solid rgba(127,127,127,.22);border-radius:14px;background:var(--bg-soft,var(--bg,#23262d));color:inherit;box-shadow:0 14px 40px rgba(0,0,0,.45);overflow:hidden;text-align:left}"
		. ".emp-head{padding:14px 16px 12px;border-bottom:1px solid rgba(127,127,127,.2)}"
		. ".emp-tabs{display:flex;gap:6px;padding:10px 12px;border-bottom:1px solid rgba(127,127,127,.2)}"
		. ".emp-tab{display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;padding:0;border:0;border-radius:10px;background:transparent;color:inherit;cursor:pointer;line-height:1}"
		. ".emp-tab:hover{background:rgba(127,127,127,.14)}.emp-tab.on{background:rgba(127,127,127,.24)}"
		. ".emp-grid{display:grid;grid-template-columns:repeat(8,1fr);gap:6px;padding:12px 14px;height:174px;overflow-y:auto;scrollbar-width:none;-ms-overflow-style:none;align-content:start}"
		. ".emp-grid::-webkit-scrollbar{display:none}"
		. ".emp-grid[hidden]{display:none}"
		. ".emp-grid button{display:flex;align-items:center;justify-content:center;height:34px;width:auto;margin:0;padding:0;border:0;border-radius:8px;background:transparent;color:inherit;cursor:pointer}"
		. ".emp-grid button:hover{background:rgba(127,127,127,.18)}";

	$js = <<<'JS'
(function () {
  if (window.__emp) return; window.__emp = 1;
  var last = null;
  function vis(h) { return !h.hidden && getComputedStyle(h).display !== 'none'; }
  /* place the picker below the button (or above if there is no room), always inside the screen */
  function place(h, a) {
    a = a || h._empA || last; if (!a) return;
    h._empA = a;
    var r = a.getBoundingClientRect();
    h.style.position = 'fixed'; h.style.zIndex = '9999'; h.style.margin = '0'; h.style.right = 'auto'; h.style.bottom = 'auto';
    var w = h.offsetWidth, ht = h.offsetHeight, vw = window.innerWidth, vh = window.innerHeight;
    var left = Math.min(Math.max(8, r.left + r.width / 2 - w / 2), vw - w - 8);
    var top = r.bottom + 8;
    if (top + ht > vh - 8 && r.top - ht - 8 > 8) top = r.top - ht - 8;
    h.style.left = left + 'px'; h.style.top = top + 'px';
  }
  var extra = [];   /* picker from shout_editor.js (opens / closes itself) */
  window.empPlace = function (h, a) { h._empV = 1; if (extra.indexOf(h) < 0) extra.push(h); place(h, a); };
  function check(h) {
    var v = vis(h);
    if (v && !h._empV) { h._empV = 1; h._empA = last; place(h); }
    else if (!v) h._empV = 0;
  }
  function watch(h) {
    if (h._empW) return; h._empW = 1;
    new MutationObserver(function () { check(h); }).observe(h, { attributes: true, attributeFilter: ['hidden', 'style'] });
  }
  function scan() { document.querySelectorAll('.emp-host,.emp-float').forEach(watch); }
  function hide(h) {
    if (h.classList.contains('emp-host')) h.hidden = true; else h.style.display = 'none';
    h._empV = 0;
    if (h._empA) h._empA.classList.remove('on');
  }
  scan();
  document.addEventListener('DOMContentLoaded', scan);
  document.addEventListener('mousedown', function (e) {
    var b = e.target.closest && e.target.closest('button,a');
    if (b && !b.closest('.emp')) last = b;
    /* a click outside the open picker (and outside its button) closes it */
    document.querySelectorAll('.emp-host,.emp-float').forEach(function (h) {
      if (h._empV && vis(h) && !h.contains(e.target) && !(h._empA && h._empA.contains(e.target)) && !h.closest('.se-bar')) hide(h);
    });
  }, true);
  function replace() {
    document.querySelectorAll('.emp-host,.emp-float').forEach(function (h) { if (h._empV && vis(h)) place(h); });
    extra = extra.filter(function (h) { return document.body.contains(h); });
    extra.forEach(function (h) { place(h); });
  }
  window.addEventListener('scroll', replace, true);
  window.addEventListener('resize', replace);
  /* tabs */
  document.addEventListener('click', function (e) {
    var t = e.target.closest && e.target.closest('[data-emp-tab]'); if (!t) return;
    e.preventDefault(); e.stopPropagation();
    var r = t.closest('.emp'), id = t.getAttribute('data-emp-tab');
    r.querySelectorAll('[data-emp-tab]').forEach(function (b) { b.classList.toggle('on', b === t); });
    r.querySelectorAll('[data-emp-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-emp-panel') !== id; });
  }, true);
})();
JS;
	return "<style>$css</style><script>$js</script>";
}

// Old code uses the global $smilies [code => html] (checks like empty($smilies)).
// Set through $GLOBALS, so it also works when this file is loaded inside a function.
$GLOBALS['smilies'] = array();
foreach (smilies_picker_list() as $smp)
	$GLOBALS['smilies'][$smp[0]] = $smp[1];
unset($smp);
$smilies = $GLOBALS['smilies'];
