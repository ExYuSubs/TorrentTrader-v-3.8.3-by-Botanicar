/*
 * js/ui.js - small helpers for the Font Awesome interface (__TT_DOMAIN__)
 *
 * Loaded in themes/default/header.php AFTER backend/java_klappe.js, so the
 * functions below replace the old versions of klappe_torrent() / klappe_news().
 *
 * Why: the old functions swapped images/plus.gif <-> images/minus.gif.
 * The +/- marks are now Font Awesome icons (<i class="fa-square-plus">),
 * so the icon class is switched instead. Old <img> marks still work too.
 */
(function () {
	'use strict';

	/* Switch a +/- mark between "open" and "closed". */
	function klappIcon(el, open) {
		if (!el) return;
		if (el.tagName === 'IMG') {
			el.src = open ? 'images/minus.gif' : 'images/plus.gif';
			return;
		}
		el.classList.toggle('fa-square-plus', !open);
		el.classList.toggle('fa-square-minus', open);
	}

	/* Show / hide element "k<id>" and update mark "pic<id>". */
	function toggleBox(id) {
		var box = document.getElementById('k' + id);
		if (!box) return;
		var open = box.style.display === 'none' || box.style.display === '';
		if (box.style.display === '' && box.offsetParent !== null) open = false;
		box.style.display = open ? 'block' : 'none';
		klappIcon(document.getElementById('pic' + id), open);
	}

	window.klappIcon = klappIcon;
	window.klappe_torrent = toggleBox;
	window.klappe_news = toggleBox;

	/* Emoji picker in the BBCode editor (backend/bbcode.php): open / close.
	   Position and "click outside closes it" are done by smilies_css() (backend/smilies.php). */
	window.ttBbSmilies = function (btn) {
		var bb = btn && btn.closest ? btn.closest('.tt-bb') : null;
		var box = bb ? bb.querySelector('.tt-bb-smilies') : null;
		if (!box) return;
		box.hidden = !box.hidden;
		btn.setAttribute('aria-expanded', box.hidden ? 'false' : 'true');
		if (!box.hidden && window.empPlace) window.empPlace(box, btn);
	};

	/* A click on an emoji inserts its code (e.g. :) ) at the cursor of the editor's text box. */
	document.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('.tt-bb-emo') : null;
		if (!b) return;
		e.preventDefault();
		var bb = b.closest('.tt-bb'), ta = bb ? bb.querySelector('textarea') : null;
		if (!ta) return;
		var code = ' ' + b.getAttribute('data-code') + ' ';
		var start = typeof ta.selectionStart === 'number' ? ta.selectionStart : ta.value.length;
		var end = typeof ta.selectionEnd === 'number' ? ta.selectionEnd : start;
		ta.value = ta.value.substring(0, start) + code + ta.value.substring(end);
		ta.selectionStart = ta.selectionEnd = start + code.length;
		ta.focus();
	});
})();
