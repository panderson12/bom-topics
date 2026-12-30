/* Topic Browser: opens a heading to its posts, and finds posts by title. */
(function () {
	'use strict';
	var root = document.querySelector('.bomt');
	if (!root) { return; }
	var HEAD = root.getAttribute('data-heading');
	var SEARCH = root.getAttribute('data-search');
	var results = root.querySelector('.bomt-results');
	var input = root.querySelector('.bomt-search input');
	var loaded = {};

	function el(tag, cls, text) {
		var e = document.createElement(tag);
		if (cls) { e.className = cls; }
		if (text != null) { e.textContent = text; }
		return e;
	}
	function url(base, key, val) {
		return base + (base.indexOf('?') < 0 ? '?' : '&') + key + '=' + encodeURIComponent(val);
	}
	function getJSON(u) {
		return fetch(u, { credentials: 'same-origin' }).then(function (r) {
			if (!r.ok) { throw new Error(r.status); }
			return r.json();
		});
	}
	function postItem(p) {
		var li = el('li');
		li.appendChild(el('span', 'bomt-date', p.d || ''));
		var body = el('span', 'bomt-post');
		var a = el('a', null, p.t || '');
		a.href = p.u;
		body.appendChild(a);
		if (p.s) { body.appendChild(el('small', null, p.s)); }
		li.appendChild(body);
		return li;
	}
	function renderSections(list, data) {
		list.textContent = '';
		var oppShown = false;
		(data.sections || []).forEach(function (s) {
			if (s.kind === 'opp' && !oppShown) {
				list.appendChild(el('h4', 'bomt-opp', 'Opposites'));
				oppShown = true;
			}
			if (s.name) { list.appendChild(el(s.kind === 'opp' ? 'h5' : 'h4', null, s.name + ' (' + s.posts.length + ')')); }
			if (s.desc) { list.appendChild(el('p', 'bomt-desc', s.desc)); }
			var ol = el('ol');
			s.posts.forEach(function (p) { ol.appendChild(postItem(p)); });
			list.appendChild(ol);
		});
	}
	function open(row, show) {
		var btn = row.querySelector('.bomt-head');
		var list = row.querySelector('.bomt-list');
		var isOpen = show != null ? show : btn.getAttribute('aria-expanded') !== 'true';
		btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
		list.hidden = !isOpen;
		row.classList.toggle('is-open', isOpen);
		var k = row.getAttribute('data-k');
		if (isOpen && !loaded[k]) {
			loaded[k] = true;
			list.textContent = '';
			list.appendChild(el('p', 'bomt-wait', 'Loading posts…'));
			getJSON(url(HEAD, 'k', k)).then(function (d) {
				renderSections(list, d);
			}).catch(function () {
				loaded[k] = false;
				list.textContent = '';
				list.appendChild(el('p', 'bomt-wait', 'The posts could not load. Close and open this topic to try again.'));
			});
		}
	}
	root.addEventListener('click', function (e) {
		var btn = e.target.closest('.bomt-head');
		if (btn && root.contains(btn)) { open(btn.parentNode); return; }
		var go = e.target.closest('.bomt-go');
		if (go) {
			var row = document.getElementById('bomt-h-' + go.getAttribute('data-k'));
			if (row) { open(row, true); row.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
		}
	});

	var timer, last = '';
	function search() {
		var q = input.value.trim();
		if (q === last) { return; }
		last = q;
		if (q.length < 2) { results.hidden = true; results.textContent = ''; return; }
		getJSON(url(SEARCH, 'q', q)).then(function (rows) {
			if (input.value.trim() !== q) { return; }
			results.textContent = '';
			results.hidden = false;
			results.appendChild(el('p', 'bomt-count', rows.length ? (rows.length >= 60 ? 'The first 60 posts' : rows.length + (rows.length === 1 ? ' post' : ' posts')) + ' with "' + q + '" in the title' : 'No post in these topics has "' + q + '" in its title.'));
			var ol = el('ol');
			rows.forEach(function (p) {
				var li = postItem(p);
				var w = el('span', 'bomt-where', 'In ');
				(p.w || []).forEach(function (x, i) {
					if (i) { w.appendChild(document.createTextNode(', ')); }
					var b = el('button', 'bomt-go', x.n);
					b.type = 'button';
					b.setAttribute('data-k', x.k);
					w.appendChild(b);
				});
				if ((p.w || []).length) { li.querySelector('.bomt-post').appendChild(w); }
				ol.appendChild(li);
			});
			results.appendChild(ol);
		}).catch(function () {
			results.hidden = false;
			results.textContent = '';
			results.appendChild(el('p', 'bomt-count', 'Search is not available right now.'));
		});
	}
	input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(search, 250); });
})();
