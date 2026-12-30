/* Topic Browser: opens a heading to its posts, and finds topics by name. */
(function () {
	'use strict';
	var root = document.querySelector('.bomt');
	if (!root) { return; }
	var HEAD = root.getAttribute('data-heading');
	var INDEX = [];
	try { INDEX = JSON.parse(root.getAttribute('data-index') || '[]'); } catch (e) { INDEX = []; }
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
			var target = document.getElementById(go.getAttribute('data-t'));
			if (!target) { return; }
			if (go.getAttribute('data-o') === '1') { open(target, true); }
			target.scrollIntoView({ behavior: 'smooth', block: 'start' });
		}
	});

	function norm(t) { return String(t || '').toLowerCase().replace(/[\u2018\u2019]/g, "'").trim(); }
	function find() {
		var q = norm(input.value);
		results.textContent = '';
		if (q.length < 2) { results.hidden = true; return; }
		var hits = [];
		INDEX.forEach(function (x) {
			var via = '';
			if (norm(x.n).indexOf(q) < 0) {
				for (var i = 0; i < (x.c || []).length; i++) {
					if (norm(x.c[i]).indexOf(q) >= 0) { via = x.c[i]; break; }
				}
				if (!via) { return; }
			}
			hits.push({ x: x, via: via, rank: norm(x.n).indexOf(q) === 0 ? 0 : via ? 2 : 1 });
		});
		hits.sort(function (a, b) { return a.rank - b.rank; });
		results.hidden = false;
		if (!hits.length) {
			results.appendChild(el('p', 'bomt-count', 'No topic matches "' + input.value.trim() + '".'));
			return;
		}
		var ul = el('ul', 'bomt-found');
		hits.slice(0, 25).forEach(function (h) {
			var li = el('li');
			var b = el('button', 'bomt-go', h.x.n);
			b.type = 'button';
			b.setAttribute('data-t', h.x.t);
			b.setAttribute('data-o', h.x.o ? '1' : '0');
			li.appendChild(b);
			var note = [];
			if (h.via) { note.push('includes ' + h.via); }
			if (h.x.p) { note.push(h.x.p); }
			if (note.length) { li.appendChild(el('small', null, note.join(' · '))); }
			ul.appendChild(li);
		});
		results.appendChild(ul);
	}
	var timer;
	input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(find, 120); });
})();
