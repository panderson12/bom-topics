/* Topic Browser: brings the theme's title area in line with the Topics page.
   Loaded in the page's head; it waits for the browser to reach the Topics
   page's own markup and fits the title area then, before the page is shown,
   so nothing jumps; it runs again when the window changes size. Only the page
   that holds [topic_browser] loads it, so other pages keep the theme's spacing.
   Same spacing as the passage viewer: title area 26 px above, 20 px below
   (16 and 14 on a phone), and 24 px of gray above the card (12 on a phone). */
(function () {
	var done = false;
	function start() {
		var root = document.querySelector('.bomt[data-page-title]');
		if (done || !root) { return false; }
		done = true;
		run(root);
		return true;
	}
	if (!start()) {
		var watch = new MutationObserver(function () { if (start()) { watch.disconnect(); } });
		watch.observe(document.documentElement, { childList: true, subtree: true });
		document.addEventListener('DOMContentLoaded', function () { watch.disconnect(); start(); });
	}

	function run(root) {
	var title = (root.getAttribute('data-page-title') || '').replace(/\s+/g, ' ').trim();
	var h1 = null;
	Array.prototype.forEach.call(document.querySelectorAll('h1'), function (h) {
		if (!h1 && !root.contains(h) && h.textContent.replace(/\s+/g, ' ').trim() === title) { h1 = h; }
	});
	if (!h1) { return; }
	var th = h1.parentElement, box = th.parentElement;
	var css = function (el, p, pseudo) { return getComputedStyle(el, pseudo || null)[p]; };
	var px = function (el, p) { return parseFloat(css(el, p)) || 0; };
	var set = function (el, p, v) { el.style.setProperty(p, v, 'important'); };
	th.classList.add('bomt-th');
	root.classList.add('bomt-topped');

	/* The little notch under the title area, if the theme draws one, so it can stay under the title. */
	var notch = null, sheet = document.createElement('style');
	document.head.appendChild(sheet);
	[th, box, th.nextElementSibling].forEach(function (el, i) {
		if (notch || !el) { return; }
		['::after', '::before'].forEach(function (ps) {
			if (notch) { return; }
			var c = css(el, 'content', ps);
			if (c && c !== 'none' && c !== 'normal' && css(el, 'position', ps) === 'absolute' && parseFloat(css(el, 'width', ps) || '0') <= 60) {
				el.classList.add('bomt-notch-' + i);
				notch = { el: el, sel: '.bomt-notch-' + i + ps };
			}
		});
	});

	var card = box;
	while (card && card !== document.body && /rgba\(0, 0, 0, 0\)|transparent/.test(css(card, 'backgroundColor'))) { card = card.parentElement; }
	/* Space the theme keeps above the title area and above the card: found once, set on every fit. */
	var tops = [];
	if (box && box !== card && px(box, 'paddingTop') > 16) { tops.push([box, 'padding-top', 0]); }
	for (var el = card; el && el !== document.body; el = el.parentElement) {
		if (px(el, 'marginTop') > 30) { tops.push([el, 'margin-top', 1]); }
		if (el !== card && px(el, 'paddingTop') > 30) { tops.push([el, 'padding-top', 1]); }
	}

	function fit() {
		var phone = window.innerWidth <= 600;
		/* Start from the theme's own sides, then line the title up with the topics below it. */
		th.style.removeProperty('padding-left');
		th.style.removeProperty('padding-right');
		sheet.textContent = '';
		var before = h1.getBoundingClientRect().left;
		var notchLeft = notch ? parseFloat(css(notch.el, 'left', notch.sel.slice(notch.sel.indexOf('::')))) : NaN;
		var shift = before - root.getBoundingClientRect().left;
		if (shift > 2) {
			set(th, 'padding-left', Math.max(0, px(th, 'paddingLeft') - shift) + 'px');
			set(th, 'padding-right', Math.max(0, px(th, 'paddingRight') - shift) + 'px');
			if (notch && !isNaN(notchLeft)) {
				sheet.textContent = notch.sel + '{left:' + Math.max(0, notchLeft - shift) + 'px !important}';
			}
		}
		set(th, 'padding-top', (phone ? 16 : 26) + 'px');
		set(th, 'padding-bottom', (phone ? 14 : 20) + 'px');
		set(h1, 'margin-top', '0');
		set(h1, 'margin-bottom', '0');
		var gap = phone ? 12 : 24;
		tops.forEach(function (t) { set(t[0], t[1], (t[2] ? gap : 0) + 'px'); });
	}
	fit();
	var t = null;
	window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(fit, 60); });
	window.addEventListener('load', fit);
	}
})();
