/* TorrentTrader shoutbox editor: visual editor (contenteditable) that sends BBCode.
   Used by shoutbox.php and shoutedit.php. The server and format_comment() stay unchanged.

   Emoji round (18.11.2026): smilies are emoji. The list comes from PHP
   (smilies_picker_json() in backend/smilies.php) through data-smilies:
   groups [{t: icon, l: name, i: [[code, html], ...]}]. In the editor a smiley is
   <span class="se-emo" data-code=":)">..</span>, and it is sent as its code. */
(function (w, d) {
  'use strict';

  var DEFAULTS = {
    max: 250, maxImages: 2, extended: false, open: false,
    placeholder: 'Post a Shout...', send: 'Send', clear: 'Clear',
    cancel: 'Cancel', cancelHref: '', initial: '', smilies: null, pickTitle: 'Choose an emoji'
  };
  /* fallback when the page does not send data-smilies: one group of [code, emoji] */
  var SMILIES = [{ t: '\ud83d\ude00', l: 'Faces', i: [[':)', '\ud83d\ude42'], [':D', '\ud83d\ude00'], [':lol:', '\ud83d\ude02'],
    [':rofl:', '\ud83e\udd23'], [':w00t:', '\ud83e\udd29'], [':-/', '\ud83d\ude15'], [':|', '\ud83d\ude10'], [':(', '\ud83d\ude41'],
    [':cry:', '\ud83d\ude22'], [':P', '\ud83d\ude1b'], [':8)', '\ud83d\ude0e'], [':hmm:', '\ud83e\udd14'], [':wave:', '\ud83d\udc4b'],
    [':ok:', '\ud83d\udc4c'], [':good:', '\ud83d\udc4d']] }];
  var COLORS = ['#48d1cc','#1e90ff','#6a5acd','#4169e1','#ffa500','#ff4500','#dc143c','#ff0000','#cd5c5c','#b22222',
    '#008000','#32cd32','#2e8b57','#ff69b4','#ff6347','#ff7f50','#ba55d3','#ff00ff','#deb887','#f4a460','#a0522d',
    '#daa520','#008080','#c0c0c0'];
  var FONTS = ['Arial','Arial Black','Comic Sans MS','Courier New','Franklin Gothic Medium','Georgia','Helvetica',
    'Impact','Lucida Console','Lucida Sans Unicode','Microsoft Sans Serif','Palatino Linotype','Tahoma',
    'Times New Roman','Trebuchet MS','Verdana','Symbol'];

  function svg(p) {
    return '<svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" ' +
      'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + p + '</svg>';
  }
  var ICON = {
    undo: svg('<path d="M3 6h7a3.5 3.5 0 0 1 0 7H6M3 6l3-3M3 6l3 3"/>'),
    redo: svg('<path d="M13 6H6a3.5 3.5 0 0 0 0 7h4M13 6l-3-3M13 6l-3 3"/>'),
    left: svg('<path d="M2 3h12M2 6.5h8M2 10h12M2 13.5h8"/>'),
    center: svg('<path d="M2 3h12M4 6.5h8M2 10h12M4 13.5h8"/>'),
    right: svg('<path d="M2 3h12M6 6.5h8M2 10h12M6 13.5h8"/>'),
    list: svg('<path d="M6 4h8M6 8h8M6 12h8"/><circle cx="3" cy="4" r=".6"/><circle cx="3" cy="8" r=".6"/><circle cx="3" cy="12" r=".6"/>'),
    link: svg('<path d="M6.5 9.5a2.5 2.5 0 0 0 3.5 0l2.5-2.5a2.5 2.5 0 0 0-3.5-3.5L8 4.5M9.5 6.5a2.5 2.5 0 0 0-3.5 0L3.5 9A2.5 2.5 0 0 0 7 12.5l1-1"/>'),
    unlink: svg('<path d="M6.5 9.5a2.5 2.5 0 0 0 3.5 0l2.5-2.5a2.5 2.5 0 0 0-3.5-3.5L8 4.5M9.5 6.5a2.5 2.5 0 0 0-3.5 0L3.5 9A2.5 2.5 0 0 0 7 12.5l1-1M2 14L14 2"/>'),
    image: svg('<rect x="2" y="3" width="12" height="10" rx="1"/><circle cx="6" cy="7" r="1.2"/><path d="M3 12l3.5-3 2.5 2 2-1.5 2 2.5"/>'),
    eraser: svg('<path d="M9 13.5H14M3.2 10.3l5.6-6.6a1.2 1.2 0 0 1 1.7-.1l2.3 2a1.2 1.2 0 0 1 .1 1.7L9.5 12.5H6.3z"/>')
  };

  /* ---------- helpers ---------- */
  function esc(s) { return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
  function attr(s) { return esc(String(s)).replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
  /* html of one smiley: from PHP it is ready html, in the fallback list it is the bare emoji */
  function smHTML(sm) { return /^</.test(sm[1]) ? sm[1] : '<span class="emo">' + esc(sm[1]) + '</span>'; }
  /* the smiley as it sits in the editor (one block, sent as its code) */
  function smNode(sm) {
    return '<span class="se-emo" contenteditable="false" data-code="' + attr(sm[0]) + '" title="' + attr(sm[0]) + '">' + smHTML(sm) + '</span>';
  }
  /* all groups -> one flat list [[code, html], ...] */
  function flat(groups) {
    var out = [];
    (groups || []).forEach(function (g) { (g.i || []).forEach(function (sm) { out.push(sm); }); });
    return out;
  }
  function el(tag, cls, html) {
    var e = d.createElement(tag);
    if (cls) e.className = cls;
    if (html != null) e.innerHTML = html;
    return e;
  }
  function cleanUrl(u) {
    u = String(u || '').trim();
    if (!u) return '';
    if (!/^https?:\/\//i.test(u)) u = 'http://' + u.replace(/^\/+/, '');
    return u.replace(/[\s"'<>\[\]]/g, function (c) { return encodeURIComponent(c); });
  }
  function toHex(c) {
    var m = /^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/.exec(c);
    if (!m) return /^#[0-9a-f]{3,6}$/i.test(c) || /^[a-z]+$/i.test(c) ? c : '';
    return '#' + [1, 2, 3].map(function (i) { return ('0' + (+m[i]).toString(16)).slice(-2); }).join('');
  }
  function wrap(tag, val, s) {
    var m = /^(\s*)([\s\S]*?)(\s*)$/.exec(s);
    if (!m[2]) return s;
    return m[1] + '[' + tag + (val ? '=' + val : '') + ']' + m[2] + '[/' + tag + ']' + m[3];
  }

  /* ---------- HTML (editor) -> BBCode ---------- */
  function toBB(root, ext) {
    function walk(parent) {
      var out = '';
      for (var n = parent.firstChild; n; n = n.nextSibling) {
        if (n.nodeType === 3) { out += n.nodeValue.replace(/\u00a0/g, ' '); continue; }
        if (n.nodeType !== 1) continue;
        var t = n.nodeName.toLowerCase();
        if (t === 'br') { out += '\n'; continue; }
        if (n.getAttribute('data-code') && t !== 'img') { out += ' ' + n.getAttribute('data-code') + ' '; continue; }
        if (t === 'img') {
          var code = n.getAttribute('data-code'), src = n.getAttribute('src') || '';
          if (code) out += ' ' + code + ' ';
          else if (/^https?:\/\//i.test(src)) out += '[img]' + src + '[/img]';
          continue;
        }
        var s = n.style, inner = walk(n);
        if (!inner) continue;
        var td = s.textDecorationLine || s.textDecoration || '';
        var isFont = t === 'font';
        var bold = t === 'b' || t === 'strong' || /^(bold|[6-9]00)$/.test(s.fontWeight);
        var ital = t === 'i' || t === 'em' || s.fontStyle === 'italic';
        var und = t === 'u' || /underline/.test(td);
        var strike = t === 's' || t === 'strike' || t === 'del' || /line-through/.test(td);
        var color = toHex(s.color || (isFont && n.getAttribute('color')) || '');
        var face = String(s.fontFamily || (isFont && n.getAttribute('face')) || '').split(',')[0].replace(/["']/g, '').trim();
        var size = isFont ? n.getAttribute('size') : '';

        if (t === 'a') {
          var href = n.getAttribute('href') || '';
          if (/^https?:\/\//i.test(href)) inner = inner.trim() === href ? wrap('url', '', inner) : wrap('url', href, inner);
        }
        if (/^[1-7]$/.test(size)) inner = wrap('size', size, inner);
        if (/^[\w \-]+$/.test(face)) inner = wrap('font', face, inner);
        if (color) inner = wrap('color', color, inner);
        if (strike && ext) inner = wrap('s', '', inner);
        if (und) inner = wrap('u', '', inner);
        if (ital) inner = wrap('i', '', inner);
        if (bold) inner = wrap('b', '', inner);

        if (/^(div|p|h[1-6]|li|ul|ol|center|blockquote)$/.test(t)) {
          var al = t === 'center' ? 'center' : (s.textAlign || n.getAttribute('align') || '');
          inner = inner.replace(/\n$/, '');
          if (t === 'li' && ext) inner = '[*]' + inner;
          if (al === 'center') inner = wrap('center', '', inner);
          else if (ext && (al === 'left' || al === 'right')) inner = wrap(al, '', inner);
          if ((t === 'ul' || t === 'ol') && ext) inner = '[list' + (t === 'ol' ? '=1' : '') + ']\n' + inner + '\n[/list]';
          if (out && !/\n$/.test(out)) out += '\n';
          out += inner + '\n';
          continue;
        }
        out += inner;
      }
      return out;
    }
    return walk(root).replace(/\r/g, '').replace(/[ \t]+\n/g, '\n').replace(/\n{3,}/g, '\n\n')
      .replace(/ {2,}/g, ' ').replace(/\u2022/g, '&bull;').trim();
  }

  /* ---------- BBCode -> HTML (for shoutedit and for Reply) ---------- */
  function fromBB(bb, list, ext) {
    var h = esc(String(bb || '')).replace(/&amp;bull;/g, '\u2022').replace(/&amp;nbsp;/g, ' ');
    /* longer codes first, so :rofl: is not cut by :) */
    (list || flat(SMILIES)).slice().sort(function (a, b) { return b[0].length - a[0].length; }).forEach(function (sm) {
      var code = esc(sm[0]);
      var re = new RegExp('(^|\\s)' + code.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '(?=\\s|$)', 'g');
      h = h.replace(re, function (m, pre) { return pre + smNode(sm); });
    });
    var tags = [
      [/\[(b|i|u)\]([\s\S]*?)\[\/\1\]/gi, '<$1>$2</$1>'],
      [/\[center\]([\s\S]*?)\[\/center\]/gi, '<div style="text-align:center">$1</div>'],
      [/\[color=(#?\w+)\]([\s\S]*?)\[\/color\]/gi, '<font color="$1">$2</font>'],
      [/\[font=([\w \-]+)\]([\s\S]*?)\[\/font\]/gi, '<font face="$1">$2</font>'],
      [/\[size=([1-7])\]([\s\S]*?)\[\/size\]/gi, '<font size="$1">$2</font>'],
      [/\[url\](https?:\/\/[^\s\[<"']+)\[\/url\]/gi, '<a href="$1">$1</a>'],
      [/\[url=(https?:\/\/[^\s\]<"']+)\]([\s\S]*?)\[\/url\]/gi, '<a href="$1">$2</a>'],
      [/\[img\](https?:\/\/[^\s\[<"']+)\[\/img\]/gi, '<img src="$1">']
    ];
    if (ext) {
      tags.push([/\[s\]([\s\S]*?)\[\/s\]/gi, '<s>$1</s>'],
        [/\[(left|right)\]([\s\S]*?)\[\/\1\]/gi, '<div style="text-align:$1">$2</div>']);
    }
    for (var pass = 0; pass < 3; pass++) {
      tags.forEach(function (t) { h = h.replace(t[0], t[1]); });
    }
    return h.replace(/<\/div>\n/g, '</div>').replace(/\n/g, '<br>');
  }

  /* ---------- theme: follows the dark / light switch of the main page ---------- */
  function syncTheme() {
    function apply() {
      try {
        var t = w.parent.document.documentElement.getAttribute('data-theme');
        if (t === 'light' || t === 'dark') d.documentElement.setAttribute('data-theme', t);
      } catch (e) { /* not an iframe or another domain */ }
    }
    apply();
    try {
      new MutationObserver(apply).observe(w.parent.document.documentElement,
        { attributes: true, attributeFilter: ['data-theme'] });
    } catch (e) { /* nothing to do */ }
  }

  /* ---------- editor ---------- */
  function init(root, userOpts) {
    var o = {}, k, ds = root.dataset;
    for (k in DEFAULTS) o[k] = DEFAULTS[k];
    if (ds.max) o.max = +ds.max;
    if (ds.placeholder) o.placeholder = ds.placeholder;
    if (ds.send) o.send = ds.send;
    if (ds.clear) o.clear = ds.clear;
    if (ds.cancel) o.cancel = ds.cancel;
    if (ds.cancelHref) o.cancelHref = ds.cancelHref;
    if (ds.initial) o.initial = ds.initial;
    if (ds.pickTitle) o.pickTitle = ds.pickTitle;
    if (ds.smilies) {
      try { var smj = JSON.parse(ds.smilies); if (Array.isArray(smj) && smj.length) o.smilies = smj; } catch (e) { /* bad JSON: fallback list */ }
    }
    o.open = ds.open === '1';
    o.extended = ds.extended === '1';
    for (k in (userOpts || {})) o[k] = userOpts[k];

    var smGroups = o.smilies || SMILIES, smList = flat(smGroups);
    var form = root.closest('form');
    var extra = d.getElementById('shout-extra');
    var saved = null, popBtn = null, pop = null, sending = false, grown = 0;
    var fe = null;
    try { fe = w.frameElement; } catch (e) { fe = null; }

    var wrapEl = el('div', 'se-wrap');
    var closed = el('div', 'se-closed');
    var fake = el('button', 'se-fake'); fake.type = 'button'; fake.textContent = o.placeholder;
    closed.appendChild(fake);

    var panel = el('div', 'se-panel');
    var bar = el('div', 'se-bar');
    var ed = el('div', 'se-edit');
    ed.contentEditable = 'true';
    ed.setAttribute('role', 'textbox');
    ed.setAttribute('aria-multiline', 'true');
    ed.setAttribute('aria-label', 'Message');
    var foot = el('div', 'se-foot');
    var hidden = el('input'); hidden.type = 'hidden'; hidden.name = 'message';

    function save() {
      var s = w.getSelection();
      if (s && s.rangeCount && ed.contains(s.anchorNode)) saved = s.getRangeAt(0).cloneRange();
    }
    function restore() {
      ed.focus();
      if (saved) { var s = w.getSelection(); s.removeAllRanges(); s.addRange(saved); }
    }
    function exec(cmd, val) {
      restore();
      d.execCommand('styleWithCSS', false, false);
      d.execCommand(cmd, false, val == null ? null : val);
      save(); update();
    }
    function closePop() { if (pop && pop.parentNode) pop.parentNode.removeChild(pop); pop = popBtn = null; }
    function showPop(anchor, node) {
      if (popBtn === anchor) { closePop(); return; }
      closePop();
      node.className += ' se-pop';
      bar.appendChild(node);
      node.style.left = Math.max(0, Math.min(anchor.offsetLeft, bar.clientWidth - node.offsetWidth)) + 'px';
      node.style.top = (anchor.offsetTop + anchor.offsetHeight + 2) + 'px';
      pop = node; popBtn = anchor;
    }
    var states = {};
    function btn(id, title, html, fn) {
      var b = el('button', 'se-btn', html);
      b.type = 'button'; b.title = title; b.setAttribute('aria-label', title);
      b.addEventListener('mousedown', function (e) { e.preventDefault(); });
      b.addEventListener('click', function () { var same = popBtn === b; if (!same) closePop(); fn(b); });
      bar.appendChild(b);
      return b;
    }
    function sep() { bar.appendChild(el('span', 'se-sep')); }
    function select(label, values, fn) {
      var s = el('select', 'se-sel');
      s.appendChild(new Option(label, ''));
      values.forEach(function (v) { s.appendChild(new Option(v, v)); });
      s.addEventListener('change', function () { if (s.value) fn(s.value); s.selectedIndex = 0; });
      bar.appendChild(s);
    }
    function insertHTML(html) { restore(); d.execCommand('insertHTML', false, html); save(); update(); }

    btn('eraser', 'Clear formatting', ICON.eraser, function () { exec('removeFormat'); });
    sep();
    btn('undo', 'Undo', ICON.undo, function () { exec('undo'); });
    btn('redo', 'Redo', ICON.redo, function () { exec('redo'); });
    sep();
    states.bold = btn('bold', 'Bold', '<b>B</b>', function () { exec('bold'); });
    states.italic = btn('italic', 'Italic', '<i style="font-family:Georgia,serif">I</i>', function () { exec('italic'); });
    states.underline = btn('underline', 'Underline', '<u>U</u>', function () { exec('underline'); });
    if (o.extended) states.strikeThrough = btn('strike', 'Strikethrough', '<s>S</s>', function () { exec('strikeThrough'); });
    sep();
    if (o.extended) btn('left', 'Align left', ICON.left, function () { exec('justifyLeft'); });
    btn('center', 'Center', ICON.center, function () { exec('justifyCenter'); });
    if (o.extended) {
      btn('right', 'Align right', ICON.right, function () { exec('justifyRight'); });
      btn('list', 'List', ICON.list, function () { exec('insertUnorderedList'); });
    }
    sep();
    select('Font Family', FONTS, function (v) { exec('fontName', v); });
    select('Font Size', ['1', '2', '3', '4', '5', '6', '7'], function (v) { exec('fontSize', v); });
    sep();
    btn('link', 'Link', ICON.link, function () {
      restore();
      var u = cleanUrl(prompt('URL:', 'http://'));
      if (!u || u === 'http://') return;
      var sel = w.getSelection();
      if (sel.isCollapsed) insertHTML('<a href="' + u + '">' + esc(decodeURI(u)) + '</a>');
      else exec('createLink', u);
    });
    btn('unlink', 'Remove link', ICON.unlink, function () { exec('unlink'); });
    btn('image', 'Image', ICON.image, function () {
      restore();
      var u = cleanUrl(prompt('Image URL:', 'http://'));
      if (u && u !== 'http://') insertHTML('<img src="' + u + '" alt="">');
    });
    sep();
    btn('color', 'Text color', '<span style="font:700 14px Tahoma,sans-serif;border-bottom:3px solid #dc143c;line-height:14px">A</span>', function (b) {
      var g = el('div', 'se-grid');
      COLORS.forEach(function (c) {
        var s = el('button', 'se-sw'); s.type = 'button'; s.style.background = c; s.title = c;
        s.addEventListener('mousedown', function (e) { e.preventDefault(); });
        s.addEventListener('click', function () { closePop(); exec('foreColor', c); });
        g.appendChild(s);
      });
      showPop(b, g);
    });
    btn('smilies', 'Smilies', '<span class="emo">\ud83d\ude42</span>', function (b) {
      /* picker with tabs (one tab per group), same look as on the rest of the site */
      var box = el('div', 'emp se-emp');
      box.appendChild(el('div', 'emp-head', '<strong>' + esc(o.pickTitle) + '</strong>'));
      var tabs = el('div', 'emp-tabs'), panels = [];
      box.appendChild(tabs);
      smGroups.forEach(function (g, gi) {
        var tb = el('button', 'emp-tab' + (gi ? '' : ' on'), esc(String(g.t || '')));
        tb.type = 'button'; tb.title = g.l || '';
        tb.addEventListener('mousedown', function (e) { e.preventDefault(); });
        tb.addEventListener('click', function (e) {
          e.stopPropagation();
          tabs.querySelectorAll('.emp-tab').forEach(function (x) { x.classList.toggle('on', x === tb); });
          panels.forEach(function (p, pi) { p.hidden = pi !== gi; });
        });
        tabs.appendChild(tb);
        var grid = el('div', 'emp-grid');
        if (gi) grid.hidden = true;
        (g.i || []).forEach(function (sm) {
          var x = el('button', 'se-sm', smHTML(sm));
          x.type = 'button'; x.title = sm[0];
          x.addEventListener('mousedown', function (e) { e.preventDefault(); });
          x.addEventListener('click', function () { closePop(); insertHTML(' ' + smNode(sm) + ' '); });
          grid.appendChild(x);
        });
        panels.push(grid);
        box.appendChild(grid);
      });
      if (popBtn === b) { closePop(); return; }
      closePop();
      bar.appendChild(box);
      pop = box; popBtn = b;
      if (w.empPlace) w.empPlace(box, b);   /* floats above the page, the editor frame does not cut it */
    });

    var sendBtn = el('button', 'se-send'); sendBtn.type = 'button'; sendBtn.textContent = o.send;
    var second;
    if (o.cancelHref) { second = el('a', 'se-clear'); second.href = o.cancelHref; second.textContent = o.cancel; }
    else { second = el('button', 'se-clear'); second.type = 'button'; second.textContent = o.clear; }
    var count = el('span', 'se-count');
    var hint = el('span', 'se-hint', 'Enter = ' + esc(o.send) + ', Shift+Enter = new line');
    foot.appendChild(sendBtn); foot.appendChild(second); foot.appendChild(count); foot.appendChild(hint);

    panel.appendChild(bar); panel.appendChild(ed); panel.appendChild(foot);
    wrapEl.appendChild(closed); wrapEl.appendChild(panel); wrapEl.appendChild(hidden);
    root.appendChild(wrapEl);

    if (extra) {
      extra.className = 'se-extra'; extra.style.display = '';
      closed.appendChild(extra);
    }
    if (o.initial) ed.innerHTML = fromBB(o.initial, smList, o.extended);

    function update() {
      var len = toBB(ed, o.extended).length;
      count.textContent = len + '/' + o.max;
      count.className = 'se-count' + (len > o.max ? ' over' : '');
      try {
        for (var c in states) states[c].classList.toggle('on', d.queryCommandState(c));
      } catch (e) { /* nothing to do */ }
    }
    function isOpen() { return wrapEl.classList.contains('se-open'); }
    function open() {
      if (isOpen()) return;
      var before = fe ? fe.offsetHeight : 0, h0 = wrapEl.offsetHeight;
      wrapEl.classList.add('se-open');
      w.__shoutBusy = true;
      if (extra) { foot.appendChild(extra); }
      ed.focus();
      var r = d.createRange(); r.selectNodeContents(ed); r.collapse(false);
      var s = w.getSelection(); s.removeAllRanges(); s.addRange(r); save();
      update();
      var delta = wrapEl.offsetHeight - h0;
      if (fe && delta > 0) setTimeout(function () {
        if (fe.offsetHeight === before) { fe.style.height = (before + delta) + 'px'; grown = delta; }
      }, 150);
    }
    function close() {
      if (!isOpen() || o.open) return;
      closePop();
      wrapEl.classList.remove('se-open');
      w.__shoutBusy = false;
      if (extra) closed.appendChild(extra);
      if (fe && grown) { fe.style.height = (fe.offsetHeight - grown) + 'px'; grown = 0; }
    }
    function send() {
      if (sending) return;
      var bb = toBB(ed, o.extended);
      if (!bb) { ed.focus(); return; }
      if (bb.length > o.max) { alert('Message is too long (' + bb.length + '/' + o.max + ').'); return; }
      if ((bb.match(/\[img\]/g) || []).length > o.maxImages) { alert('Max ' + o.maxImages + ' images per message.'); return; }
      sending = true; hidden.value = bb; w.__shoutBusy = false;
      form.submit();
    }

    fake.addEventListener('click', open);
    sendBtn.addEventListener('click', send);
    if (!o.cancelHref) second.addEventListener('click', function () { ed.innerHTML = ''; update(); ed.focus(); });
    ed.addEventListener('input', update);
    ed.addEventListener('keyup', function () { save(); update(); });
    ed.addEventListener('mouseup', function () { save(); update(); });
    ed.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); send(); }
      else if (e.key === 'Escape') { if (pop) closePop(); else if (!toBB(ed, o.extended)) close(); }
    });
    ed.addEventListener('paste', function (e) {
      e.preventDefault();
      var t = (e.clipboardData || w.clipboardData).getData('text');
      d.execCommand('insertText', false, t);
    });
    d.addEventListener('mousedown', function (e) {
      if (pop && !pop.contains(e.target)) closePop();
      if (isOpen() && !wrapEl.contains(e.target) && !toBB(ed, o.extended)) close();
    });
    if (form) form.addEventListener('submit', function (e) { if (!hidden.value) e.preventDefault(); });
    if (o.open) open();

    return {
      open: open,
      insertText: function (text) {
        open(); restore();
        d.execCommand('insertText', false, String(text).replace(/&bull;/g, '\u2022').replace(/&nbsp;/g, ' ') + ' ');
        save(); update();
      }
    };
  }

  var api = { init: init, toBB: toBB, fromBB: fromBB, syncTheme: syncTheme, instance: null };
  w.ShoutEditor = api;
  w.Reply_code = function (text) { if (api.instance) api.instance.insertText(text); };

  function boot() {
    syncTheme();
    var r = d.getElementById('shout-composer');
    if (r) api.instance = init(r);
  }
  if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', boot); else boot();
})(window, document);
