/* Decorchi theme: mobile drawer, search bar, sticky header state, scroll reveal, quantity steppers, filter toggle. No dependencies. */
(function () {
	'use strict';
	var d = document, root = d.documentElement;
	root.classList.add('js');

	function $(s, c) { return (c || d).querySelector(s); }
	function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }

	/* Drawer */
	var drawer = $('#dc-drawer'), burger = $('.dc-burger');
	function setDrawer(open) {
		if (!drawer) { return; }
		drawer.hidden = !open;
		d.body.classList.toggle('dc-drawer-open', open);
		if (burger) { burger.setAttribute('aria-expanded', open ? 'true' : 'false'); }
		if (open) { var f = $('a,button', drawer.querySelector('.dc-drawer__panel')); if (f) { f.focus(); } }
		else if (burger) { burger.focus(); }
	}
	if (burger) { burger.addEventListener('click', function () { setDrawer(drawer.hidden); }); }
	$$('[data-dc-close]').forEach(function (el) { el.addEventListener('click', function () { setDrawer(false); }); });

	/* Search bar */
	var st = $('.dc-search-toggle'), sb = $('#dc-search');
	if (st && sb) {
		st.addEventListener('click', function () {
			var open = sb.hidden;
			sb.hidden = !open;
			st.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) { var i = $('input[type=search]', sb); if (i) { i.focus(); } }
		});
	}

	d.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') { return; }
		if (drawer && !drawer.hidden) { setDrawer(false); }
		if (sb && !sb.hidden) { sb.hidden = true; if (st) { st.setAttribute('aria-expanded', 'false'); st.focus(); } }
	});

	/* Header shadow on scroll */
	var header = $('#masthead');
	if (header) {
		var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}

	/* Scroll reveal */
	var items = $$('.dc-reveal');
	if (items.length) {
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (entries) {
				entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); } });
			}, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
			items.forEach(function (el) { io.observe(el); });
		} else {
			items.forEach(function (el) { el.classList.add('is-in'); });
		}
	}

	/* Quantity steppers (WooCommerce) */
	var i18n = window.decorchi || {};
	function enhanceQty(scope) {
		$$('.quantity', scope).forEach(function (q) {
			var input = $('input.qty', q);
			if (!input || q.getAttribute('data-dc-qty') || input.type === 'hidden') { return; }
			q.setAttribute('data-dc-qty', '1');
			function mk(sign, label) {
				var b = d.createElement('button');
				b.type = 'button'; b.className = 'dc-qty-btn'; b.textContent = sign; b.setAttribute('aria-label', label);
				b.addEventListener('click', function () {
					var step = parseFloat(input.step) || 1, min = parseFloat(input.min) || 0, max = parseFloat(input.max) || Infinity;
					var v = (parseFloat(input.value) || 0) + (sign === '+' ? step : -step);
					input.value = Math.min(max, Math.max(min, v));
					input.dispatchEvent(new Event('change', { bubbles: true }));
				});
				return b;
			}
			q.insertBefore(mk('-', i18n.less || '-'), q.firstChild);
			q.appendChild(mk('+', i18n.more || '+'));
		});
	}
	enhanceQty(d);
	if (window.jQuery) { window.jQuery(d.body).on('updated_cart_totals updated_checkout wc_fragments_refreshed', function () { enhanceQty(d); }); }

	/* Mobile filter toggle */
	var ft = $('.dc-filter-toggle'), fl = $('#dc-filters');
	if (ft && fl) {
		ft.addEventListener('click', function () {
			var open = !fl.classList.contains('is-open');
			fl.classList.toggle('is-open', open);
			ft.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	}

	/* Home carousels */
	$$('.dch-carousel').forEach(function (c) {
		var sec = c.closest('section'), track = $('.dch-track', c);
		if (!track || !sec) { return; }
		var rtl = d.documentElement.dir === 'rtl';
		function go(dir) {
			var li = $('li', track), w = li ? li.getBoundingClientRect().width + 18 : 300;
			var atEnd = Math.abs(track.scrollLeft) >= track.scrollWidth - track.clientWidth - 4;
			if (dir > 0 && atEnd) { track.scrollTo({ left: 0, behavior: 'smooth' }); } else { track.scrollBy({ left: (rtl ? -1 : 1) * dir * w, behavior: 'smooth' }); }
		}
		var p = $('.dch-prev', sec), n = $('.dch-next', sec);
		if (p) { p.addEventListener('click', function () { go(-1); }); }
		if (n) { n.addEventListener('click', function () { go(1); }); }
	});
})();
