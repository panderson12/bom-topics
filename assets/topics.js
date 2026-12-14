/* Topic Browser: the Topics page. Reads its data from the plugin's REST route. */
(function () {
	'use strict';
	var root = document.querySelector('.bomt');
	if (!root) { return; }
	var view = root.querySelector('.bomt-view');
	var q = root.querySelector('.bomt-search input');
	var PER = parseInt(root.getAttribute('data-per-card'), 10) || 6;
	var TITLE = root.getAttribute('data-title') || '';
	var BOOKS = ['1 Nephi', '2 Nephi', 'Jacob', 'Enos', 'Jarom', 'Omni', 'Words of Mormon', 'Mosiah', 'Alma', 'Helaman', '3 Nephi', '4 Nephi', 'Mormon', 'Ether', 'Moroni'];
	var D = null, G = {}, inG = {}, sortKey = {};

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function label(g) { return g.kind === 'doctrines' && g.number ? 'Lesson ' + g.number + '. ' + g.name : g.name; }
	function unitLabel(u) { return String(u).replace(/^(\d+)\s+/, '$1: '); }

	/* Book of Mormon order of a post's first Book of Mormon reference; other posts after, by year. */
	function keyOf(id) {
		if (sortKey[id]) { return sortKey[id]; }
		var p = D.posts[id], k = [99, 0, 0];
		var refs = String(p.R || p.r || '').split(';');
		outer: for (var i = 0; i < refs.length; i++) {
			var r = refs[i].replace(/^[\s(]+|[\s)]+$/g, '');
			for (var b = 0; b < BOOKS.length; b++) {
				if (r.indexOf(BOOKS[b] + ' ') === 0) {
					var m = r.slice(BOOKS[b].length + 1).match(/^(\d+)(?::\s*(\d+))?/);
					if (m) { k = [b, +m[1], +(m[2] || 0)]; break outer; }
				}
			}
		}
		k.push(p.y || '');
		sortKey[id] = k;
		return k;
	}
	function byScripture(a, b) {
		var x = keyOf(a), y = keyOf(b);
		for (var i = 0; i < 4; i++) { if (x[i] < y[i]) { return -1; } if (x[i] > y[i]) { return 1; } }
		return 0;
	}

	function row(id, here) {
		var p = D.posts[id];
		if (!p) { return ''; }
		var others = (inG[id] || []).filter(function (s) { return s !== here; });
		return '<li><details><summary title="' + esc(p.s) + '"><span class="bomt-tt">' + esc(p.t) + '</span><span class="bomt-rf">' + esc(p.r) + '</span></summary>' +
			'<div class="bomt-body">' + (p.s ? esc(p.s) + ' ' : '') + '<span class="bomt-yr">' + esc(p.y) + '</span><br><a class="bomt-go" href="' + esc(p.u) + '">Read the post ›</a>' +
			(others.length ? '<div class="bomt-also">Also in: ' + others.map(function (s) { return '<a href="#topic-' + esc(s) + '">' + esc(label(G[s])) + '</a>'; }).join(', ') + '</div>' : '') +
			'</div></details></li>';
	}
	function card(head, ids, here) {
		ids = ids.slice().sort(byScripture);
		var more = ids.length - PER;
		return '<div class="bomt-card">' + head + '<p class="bomt-n">' + ids.length + (ids.length === 1 ? ' post' : ' posts') + '</p>' +
			'<ul class="bomt-rows">' + ids.slice(0, PER).map(function (i) { return row(i, here); }).join('') + '</ul>' +
			(more > 0 ? '<ul class="bomt-rows" hidden>' + ids.slice(PER).map(function (i) { return row(i, here); }).join('') + '</ul><button type="button" class="bomt-more">Show ' + more + ' more</button>' : '') +
			'</div>';
	}
	function tile(g) {
		return '<a class="bomt-tile" href="#topic-' + esc(g.slug) + '">' + (g.kind === 'doctrines' && g.number ? '<span class="bomt-num">Lesson ' + g.number + '</span>' : '') +
			'<span class="bomt-name">' + esc(g.name) + '</span><span class="bomt-count">' + g.ids.length + ' posts</span></a>';
	}

	function home() {
		var doc = D.groups.filter(function (g) { return g.kind === 'doctrines'; });
		var pr = D.groups.filter(function (g) { return g.kind === 'practical'; });
		var units = [];
		doc.forEach(function (g) { if (units.indexOf(g.unit) < 0) { units.push(g.unit); } });
		var h = '<p class="bomt-kicker">Doctrines</p>' + (TITLE ? '<h2 class="bomt-h">' + esc(TITLE) + '</h2>' : '');
		units.forEach(function (u) {
			h += '<div class="bomt-unit">' + (u ? '<h3>Unit ' + esc(unitLabel(u)) + '</h3>' : '') + '<div class="bomt-tiles">' +
				doc.filter(function (g) { return g.unit === u; }).map(tile).join('') + '</div></div>';
		});
		if (pr.length) { h += '<div class="bomt-line"><span>Practical</span></div><div class="bomt-tiles">' + pr.map(tile).join('') + '</div>'; }
		view.innerHTML = h;
	}
	function group(slug) {
		var g = G[slug];
		if (!g) { return home(); }
		var placed = {};
		var cards = g.ins.map(function (c) {
			c.m.forEach(function (i) { placed[i] = true; });
			var p = D.posts[c.q] || {};
			return card('<h4>' + esc(p.s || p.t) + '</h4>', c.m, slug);
		});
		var rest = g.ids.filter(function (i) { return !placed[i]; });
		if (rest.length) { cards.push(card('<h4>' + (g.ins.length ? 'More posts' : 'Posts') + '</h4>', rest, slug)); }
		view.innerHTML = '<nav class="bomt-trail"><a href="#">Topics</a>' + (g.kind === 'doctrines' && g.unit ? ' › <span>Unit ' + esc(unitLabel(g.unit)) + '</span>' : g.kind === 'practical' ? ' › <span>Practical</span>' : '') + '</nav>' +
			(g.kind === 'doctrines' && g.number ? '<p class="bomt-kicker">Lesson ' + g.number + '</p>' : '') +
			'<h2 class="bomt-h">' + esc(g.name) + '</h2><p class="bomt-sub">' + g.ids.length + ' posts' + (g.ins.length ? '. Main insights, each with the posts behind it, in scripture order.' : '') + '</p>' +
			'<div class="bomt-grid">' + cards.join('') + '</div>';
	}
	function search(s) {
		var words = s.toLowerCase().split(/\s+/).filter(Boolean);
		var hits = Object.keys(D.posts).filter(function (i) {
			var p = D.posts[i], hay = (p.t + ' ' + p.s + ' ' + p.R).toLowerCase();
			return words.every(function (w) { return hay.indexOf(w) >= 0; });
		});
		var gh = D.groups.filter(function (g) { var l = label(g).toLowerCase(); return words.every(function (w) { return l.indexOf(w) >= 0; }); });
		view.innerHTML = '<nav class="bomt-trail"><a href="#">Topics</a></nav><p class="bomt-sub">' + hits.length + (hits.length === 1 ? ' post' : ' posts') + '</p>' +
			(gh.length ? '<p class="bomt-groups">' + gh.map(function (g) { return '<a href="#topic-' + esc(g.slug) + '">' + esc(label(g)) + '</a>'; }).join(' · ') + '</p>' : '') +
			'<ul class="bomt-rows bomt-cols">' + hits.slice(0, 80).map(function (i) { return row(i, null); }).join('') + '</ul>';
	}
	function route(scroll) {
		var h = decodeURIComponent(location.hash.slice(1));
		if (h.indexOf('topic-') === 0) { group(h.slice(6)); }
		else if (q.value.trim().length > 1) { search(q.value.trim()); }
		else { home(); }
		if (scroll) { root.scrollIntoView({ block: 'start' }); }
	}
	view.addEventListener('click', function (e) {
		var b = e.target.closest('.bomt-more');
		if (b) { b.previousElementSibling.hidden = false; b.parentNode.removeChild(b); }
	});
	q.addEventListener('input', function () {
		if (q.value.trim().length > 1) {
			if (location.hash) { history.replaceState(null, '', location.pathname + location.search); }
			search(q.value.trim());
		} else { route(false); }
	});
	window.addEventListener('hashchange', function () { q.value = ''; route(true); });
	fetch(root.getAttribute('data-api'), { credentials: 'same-origin' })
		.then(function (r) { return r.json(); })
		.then(function (d) {
			D = d;
			D.groups.forEach(function (g) {
				G[g.slug] = g;
				g.ids.forEach(function (i) { (inG[i] = inG[i] || []).push(g.slug); });
			});
			route(false);
		})
		.catch(function () { view.innerHTML = '<p class="bomt-empty">The topics could not be loaded.</p>'; });
})();
