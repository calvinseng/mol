/* Memories Of Life storefront — vanilla JS, no dependencies. */
(function () {
	'use strict';

	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var endpoint = function (name) { return (window.MOL && MOL.ajax ? MOL.ajax : '/?wc-ajax=%%endpoint%%').replace('%%endpoint%%', name); };

	function post(name, data) {
		var body = new URLSearchParams();
		Object.keys(data || {}).forEach(function (k) { body.append(k, data[k] == null ? '' : data[k]); });
		return fetch(endpoint(name), { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body })
			.then(function (r) { return r.json(); });
	}

	/* ── Toast ─────────────────────────────────────────────────────────── */
	var toastTimer;
	function toast(msg, bad) {
		var t = $('.mol-toast');
		if (!t || !msg) return;
		t.textContent = msg;
		t.classList.toggle('is-bad', !!bad);
		t.hidden = false;
		requestAnimationFrame(function () { t.classList.add('is-on'); });
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () { t.classList.remove('is-on'); setTimeout(function () { t.hidden = true; }, 300); }, 2800);
	}

	/* ── Header on scroll ──────────────────────────────────────────────── */
	var header = $('header.mol-header');
	var ticking = false;
	function onScroll() {
		if (header) header.classList.toggle('is-scrolled', window.scrollY > 40);
		ticking = false;
	}
	window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
	onScroll();

	/* ── Panels (drawer, search, menu) ─────────────────────────────────── */
	var scrim = $('[data-mol-scrim]');
	var openPanel = null;
	var lastFocus = null;
	function open(id) {
		var p = document.getElementById(id);
		if (!p) return;
		if (openPanel && openPanel !== p) close(true);
		lastFocus = document.activeElement;
		p.hidden = false;
		if (scrim) scrim.hidden = false;
		document.body.classList.add('mol-locked');
		requestAnimationFrame(function () {
			p.classList.add('is-on');
			if (scrim) scrim.classList.add('is-on');
			var f = id === 'mol-search' ? $('input[type="search"]', p) : $('button, a', p);
			if (f) setTimeout(function () { f.focus(); }, id === 'mol-search' ? 250 : 0);
		});
		openPanel = p;
	}
	function close(keepScrim) {
		var p = openPanel;
		if (!p) return;
		p.classList.remove('is-on');
		openPanel = null;
		if (!keepScrim && scrim) scrim.classList.remove('is-on');
		setTimeout(function () {
			if (!p.classList.contains('is-on')) p.hidden = true;
			if (!openPanel) { if (scrim) scrim.hidden = true; document.body.classList.remove('mol-locked'); }
		}, 450);
		if (lastFocus && lastFocus.focus) lastFocus.focus();
	}
	document.addEventListener('click', function (e) {
		var o = e.target.closest('[data-mol-open]');
		if (o) { e.preventDefault(); open(o.getAttribute('data-mol-open')); return; }
		if (e.target.closest('[data-mol-close]') || e.target.closest('[data-mol-scrim]')) { e.preventDefault(); close(); }
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && openPanel) close(); });

	/* ── Cart ──────────────────────────────────────────────────────────── */
	function render(d) {
		if (!d) return;
		$$('[data-mol-count]').forEach(function (c) { c.textContent = d.count; c.setAttribute('data-count', d.count); });
		var drawer = $('#mol-drawer');
		if (!drawer) return;
		var body = $('.mol-drawer__body', drawer);
		var foot = $('.mol-drawer__foot', drawer);
		if (body && d.body) body.outerHTML = d.body;
		if (foot && d.foot) foot.outerHTML = d.foot;
		// Let WooCommerce's own cart page know.
		if (window.jQuery) window.jQuery(document.body).trigger('wc_fragment_refresh');
	}

	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-mol-add]');
		if (!b) return;
		e.preventDefault();
		b.classList.add('is-busy');
		var label = $('span', b);
		post('mol_add', { product_id: b.getAttribute('data-mol-add'), quantity: 1 }).then(function (r) {
			b.classList.remove('is-busy');
			if (!r.success) { toast(r.data && r.data.message || 'Something went wrong', true); return; }
			render(r.data);
			b.classList.add('is-done');
			if (label) { var t = label.textContent; label.textContent = 'Added'; setTimeout(function () { label.textContent = t; b.classList.remove('is-done'); }, 2200); }
			open('mol-drawer');
		}).catch(function () { b.classList.remove('is-busy'); toast('Could not reach the store. Please try again.', true); });
	});

	// Single product: send the form through ajax so the drawer opens in place.
	var form = $('.mol-pdp form.cart:not(.variations_form)');
	if (form) {
		form.addEventListener('submit', function (e) {
			var btn = $('.single_add_to_cart_button', form);
			var pid = (btn && btn.value) || ($('[name="add-to-cart"]', form) || {}).value;
			if (!pid) return;
			e.preventDefault();
			btn.classList.add('is-busy');
			var qty = $('input.qty', form);
			var note = $('[name="mol_note"]', form);
			post('mol_add', { product_id: pid, quantity: qty ? qty.value : 1, mol_note: note ? note.value : '' }).then(function (r) {
				btn.classList.remove('is-busy');
				if (!r.success) { toast(r.data && r.data.message || 'Something went wrong', true); return; }
				if (note) note.value = '';
				render(r.data);
				open('mol-drawer');
			}).catch(function () { btn.classList.remove('is-busy'); form.submit(); });
		});
	}

	function lineUpdate(line, qty) {
		var drawer = $('#mol-drawer');
		if (drawer) drawer.classList.add('is-busy');
		post('mol_qty', { key: line.getAttribute('data-key'), quantity: qty }).then(function (r) {
			if (drawer) drawer.classList.remove('is-busy');
			if (r.success) render(r.data);
		});
	}
	document.addEventListener('click', function (e) {
		var q = e.target.closest('[data-mol-qty]');
		var rm = e.target.closest('[data-mol-remove]');
		var line = (q || rm) && (q || rm).closest('.mol-line');
		if (!line) return;
		var cur = parseInt($('.mol-qty span', line).textContent, 10) || 1;
		lineUpdate(line, rm ? 0 : Math.max(0, cur + parseInt(q.getAttribute('data-mol-qty'), 10)));
	});

	/* ── Rails ─────────────────────────────────────────────────────────── */
	$$('[data-mol-rail]').forEach(function (rail) {
		var track = $('.mol-rail__track', rail);
		var prev = $('.is-prev', rail), next = $('.is-next', rail), bar = $('.mol-rail__bar span', rail);
		function update() {
			var max = track.scrollWidth - track.clientWidth;
			var pct = max > 0 ? track.scrollLeft / max : 0;
			var w = track.scrollWidth ? track.clientWidth / track.scrollWidth : 1;
			if (bar) { bar.style.width = (w * 100) + '%'; bar.style.transform = 'translateX(' + (pct * (1 / w - 1) * 100) + '%)'; }
			if (prev) prev.disabled = track.scrollLeft < 4;
			if (next) next.disabled = track.scrollLeft > max - 4;
		}
		function step(dir) {
			var item = $('.mol-rail__item', track);
			var gap = parseFloat(getComputedStyle(track).columnGap) || 0;
			track.scrollBy({ left: dir * ((item ? item.offsetWidth : 300) + gap), behavior: 'smooth' });
		}
		if (prev) prev.addEventListener('click', function () { step(-1); });
		if (next) next.addEventListener('click', function () { step(1); });
		track.addEventListener('scroll', function () { requestAnimationFrame(update); }, { passive: true });
		window.addEventListener('resize', update);
		update();
	});

	/* ── Book a visit: compose a WhatsApp message (nothing is stored on the site) ── */
	/* ── Showroom clips: play while on screen, tap to pause ───────────── */
	var calm = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
	$$('video[data-mol-clip]').forEach(function (v) {
		var frame = v.parentNode, held = calm;
		var mark = function () { frame.classList.toggle('is-paused', v.paused); };
		v.addEventListener('play', mark);
		v.addEventListener('pause', mark);
		mark();
		frame.addEventListener('click', function () {
			if (v.paused) { held = false; v.play().catch(function () {}); } else { held = true; v.pause(); }
		});
		if (!('IntersectionObserver' in window)) return;
		new IntersectionObserver(function (es) {
			es.forEach(function (e) {
				if (e.isIntersecting && !held) v.play().catch(function () {});
				else if (!e.isIntersecting && !v.paused) v.pause();
			});
		}, { threshold: 0.35 }).observe(v);
	});

	/* ── Carousel (reviews) ────────────────────────────────────────────── */
	$$('[data-mol-carousel]').forEach(function (box) {
		var track = $('.mol-carousel__track', box), prev = $('.is-prev', box), next = $('.is-next', box), dots = $('.mol-carousel__dots', box);
		var step = function () { var li = track.children[0]; return li ? li.getBoundingClientRect().width + (parseFloat(getComputedStyle(track).columnGap) || 18) : track.clientWidth; };
		var perView = function () { return Math.max(1, Math.round((track.clientWidth + 18) / step())); };
		var pages = function () { return Math.max(1, Math.ceil(track.children.length / perView())); };
		var max = function () { return track.scrollWidth - track.clientWidth; };
		function go(i) { track.scrollLeft = Math.min(i * perView() * step(), max()); }
		function sync() {
			var n = pages(), m = max();
			box.classList.toggle('is-scrollable', m > 4);
			var cur = track.scrollLeft >= m - 4 ? n - 1 : Math.round(track.scrollLeft / (perView() * step()));
			prev.disabled = track.scrollLeft <= 4;
			next.disabled = track.scrollLeft >= m - 4;
			if (dots.children.length !== n) {
				while (dots.firstChild) dots.removeChild(dots.firstChild);
				for (var i = 0; i < n; i++) {
					var b = document.createElement('button');
					b.type = 'button';
					b.tabIndex = -1;
					b.addEventListener('click', go.bind(null, i));
					dots.appendChild(b);
				}
			}
			$$('button', dots).forEach(function (b, i) { b.classList.toggle('is-on', i === cur); });
		}
		prev.addEventListener('click', function () { track.scrollLeft -= perView() * step(); });
		next.addEventListener('click', function () { track.scrollLeft += perView() * step(); });
		track.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowRight') { e.preventDefault(); next.click(); }
			if (e.key === 'ArrowLeft') { e.preventDefault(); prev.click(); }
		});
		var raf;
		track.addEventListener('scroll', function () { cancelAnimationFrame(raf); raf = requestAnimationFrame(sync); }, { passive: true });
		window.addEventListener('resize', sync);
		sync();
	});

	$$('form[data-mol-book]').forEach(function (form) {
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var f = form.elements;
			var topics = $$('input[name=topics]:checked', form).map(function (c) { return c.value; });
			var date = f.date.value ? new Date(f.date.value + 'T00:00').toLocaleDateString('en-SG', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) : '';
			var lines = [
				'Hello Memories Of Life, I would like to book a visit to The Memorial Hub.',
				'',
				'Name: ' + f.name.value.trim(),
				'Phone: ' + f.phone.value.trim(),
				'Preferred: ' + date + ', ' + f.time.value,
				'People: ' + f.people.value
			];
			if (topics.length) lines.push('Interested in: ' + topics.join(', '));
			if (f.note.value.trim()) lines.push('Note: ' + f.note.value.trim());
			window.open('https://wa.me/' + form.getAttribute('data-wa') + '?text=' + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');
		});
	});

	/* ── Reveal on scroll ──────────────────────────────────────────────── */
	if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		var targets = $$('.mol-head, .mol-tiles > li, .mol-needs__grid > li, .mol-cards > li, .mol-shapes__grid > li, .mol-faith__grid > li, .mol-service, .mol-steps > li, .mol-story__grid > *, .mol-quote blockquote, .mol-prose__grid > *, .mol-cta__grid > *, .mol-grid--4 > li');
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: .08 });
		targets.forEach(function (t, i) {
			if (t.getBoundingClientRect().top < window.innerHeight) return;
			t.classList.add('mol-reveal');
			var sib = t.parentElement ? Array.prototype.indexOf.call(t.parentElement.children, t) : 0;
			t.style.transitionDelay = Math.min(sib, 5) * 90 + 'ms';
			io.observe(t);
		});
	}
})();
