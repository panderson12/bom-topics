/* Topic Browser: "Find a topic", and moving between the Topics page's views
   without reloading the page. Every link also works as a plain link. */
(function () {
	'use strict';

	var root = document.querySelector('.bomt');
	if (!root) { return; }

	var esc = function (s) {
		return String(s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	};
	var norm = function (s) {
		return String(s).toLowerCase().replace(/[\u2018\u2019]/g, "'").replace(/\s+/g, ' ').trim();
	};
	var INDEX = [];
	try { INDEX = JSON.parse(root.getAttribute('data-index') || '[]'); } catch (e) { INDEX = []; }

	/* ---------- Find a topic ---------- */
	function find(input, list) {
		var q = norm(input.value);
		if (q.length < 2) { list.hidden = true; list.innerHTML = ''; return; }
		var hits = [];
		INDEX.forEach(function (x) {
			var via = '';
			if (norm(x.n).indexOf(q) === -1) {
				via = (x.c || []).filter(function (c) { return norm(c).indexOf(q) !== -1; })[0] || '';
				if (!via) { return; }
			}
			hits.push({ x: x, via: via, r: norm(x.n).indexOf(q) === 0 ? 0 : (via ? 2 : 1) });
		});
		hits.sort(function (a, b) { return a.r - b.r; });
		list.hidden = false;
		list.innerHTML = hits.length ? hits.slice(0, 12).map(function (h) {
			var where = [h.via ? 'includes ' + h.via : '', h.x.p].filter(Boolean).join(' · ') || 'Category';
			return '<li><a href="' + esc(h.x.u) + '"><b>' + esc(h.x.n) + '</b><small>' + esc(where) + '</small></a></li>';
		}).join('') : '<li class="bomt-none">No topic matches \u201c' + esc(input.value.trim()) + '\u201d.</li>';
	}

	var timer = null;
	root.addEventListener('input', function (e) {
		if (!e.target.matches('.bomt-find input')) { return; }
		var input = e.target, list = root.querySelector('.bomt-found');
		clearTimeout(timer);
		timer = setTimeout(function () { find(input, list); }, 100);
	});
	root.addEventListener('keydown', function (e) {
		if (!e.target.matches('.bomt-find input')) { return; }
		var list = root.querySelector('.bomt-found');
		if (e.key === 'Enter') {
			clearTimeout(timer);
			find(e.target, list);
			var first = list.querySelector('a');
			if (first) { e.preventDefault(); first.click(); }
		} else if (e.key === 'Escape') {
			list.hidden = true;
		} else if (e.key === 'ArrowDown') {
			var a = list.querySelector('a');
			if (a) { e.preventDefault(); a.focus(); }
		}
	});
	document.addEventListener('click', function (e) {
		if (!e.target.closest('.bomt-find')) {
			var list = root.querySelector('.bomt-found');
			if (list) { list.hidden = true; }
		}
	});

	/* ---------- Views without reloading ---------- */
	var canSwap = !!(window.fetch && window.DOMParser && window.history && history.pushState);
	var busy = null;

	function sameView(a, b) {
		return a.split('#')[0] === b.split('#')[0];
	}

	function settle(hash, focusHeading) {
		var target = hash ? document.getElementById(hash.slice(1)) : null;
		if (target) {
			target.scrollIntoView({ block: 'start' });
			if (!target.hasAttribute('tabindex')) { target.setAttribute('tabindex', '-1'); }
			target.focus({ preventScroll: true });
			return;
		}
		var top = root.getBoundingClientRect().top;
		if (top < 0 || top > window.innerHeight * 0.6) { root.scrollIntoView({ block: 'start' }); }
		if (focusHeading) {
			var h = root.querySelector('.bomt-view .bomt-h') || root.querySelector('.bomt-view');
			if (h) { h.focus({ preventScroll: true }); }
		}
	}

	function load(url, push) {
		if (busy) { busy.abort(); }
		var ctrl = window.AbortController ? new AbortController() : null;
		busy = ctrl;
		root.classList.add('bomt-loading');
		fetch(url, { credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined })
			.then(function (r) {
				if (!r.ok) { throw new Error('status ' + r.status); }
				return r.text();
			})
			.then(function (html) {
				var doc = new DOMParser().parseFromString(html, 'text/html');
				var fresh = doc.querySelector('.bomt');
				if (!fresh) { throw new Error('no browser in page'); }
				root.querySelector('.bomt-path').outerHTML = fresh.querySelector('.bomt-path').outerHTML;
				root.querySelector('.bomt-view').innerHTML = fresh.querySelector('.bomt-view').innerHTML;
				if (doc.title) { document.title = doc.title; }
				var canon = doc.querySelector('link[rel="canonical"]'), mine = document.querySelector('link[rel="canonical"]');
				if (canon && mine) { mine.setAttribute('href', canon.getAttribute('href')); }
				if (push) { history.pushState({ bomt: 1 }, '', url); }
				var input = root.querySelector('.bomt-find input');
				input.value = '';
				root.querySelector('.bomt-found').hidden = true;
				root.classList.remove('bomt-loading');
				busy = null;
				var hash = url.indexOf('#') !== -1 ? url.slice(url.indexOf('#')) : '';
				settle(hash, true);
			})
			.catch(function (err) {
				if (err && err.name === 'AbortError') { return; }
				window.location.href = url;
			});
	}

	function showAll(a) {
		var id = a.getAttribute('data-sec');
		a.textContent = 'Loading\u2026';
		fetch(a.href, { credentials: 'same-origin' })
			.then(function (r) { return r.ok ? r.text() : Promise.reject(); })
			.then(function (html) {
				var doc = new DOMParser().parseFromString(html, 'text/html');
				var sec = doc.getElementById(id), mine = document.getElementById(id);
				if (!sec || !mine) { throw new Error('missing'); }
				mine.querySelector('ol').innerHTML = sec.querySelector('ol').innerHTML;
				a.remove();
			})
			.catch(function () { window.location.href = a.href; });
	}

	root.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
		var a = e.target.closest('a');
		if (!a || !root.contains(a) || a.target) { return; }
		if (a.classList.contains('bomt-more')) {
			if (canSwap) { e.preventDefault(); showAll(a); }
			return;
		}
		if (!canSwap || a.origin !== location.origin) { return; }
		var inBrowser = a.closest('.bomt-bar, .bomt-boxes, .bomt-cols, .bomt-flat, .bomt-next');
		if (!inBrowser) { return; }
		e.preventDefault();
		if (sameView(a.href, location.href)) {
			if (a.hash) { history.pushState({ bomt: 1 }, '', a.href); settle(a.hash, false); }
			root.querySelector('.bomt-found').hidden = true;
			root.querySelector('.bomt-find input').value = '';
			return;
		}
		load(a.href, true);
	});

	if (canSwap) {
		history.replaceState({ bomt: 1 }, '', location.href);
		window.addEventListener('popstate', function (e) {
			if (!e.state || !e.state.bomt) { return; }
			load(location.href, false);
		});
	}
})();
