/* Decorchi kit runtime: slider value, modal, toast, carousel, slides, tabs. No dependencies. */
(function () {
	'use strict';
	var DK = window.DK = window.DK || {};
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var rtl = function () { return document.documentElement.dir === 'rtl' || document.body.classList.contains('rtl'); };

	/* icon helper for JS-built markup (needs the sprite printed by the theme) */
	DK.icon = function (name, cls) {
		return '<svg class="dk-ico ' + (cls || '') + '" aria-hidden="true"><use href="#dk-i-' + name + '"></use></svg>';
	};

	/* range slider: fill + bubble */
	function bindRange(box) {
		var inp = $('input[type=range]', box), out = $('output', box);
		if (!inp) { return; }
		var sync = function () {
			var min = +inp.min || 0, max = +inp.max || 100, p = ((+inp.value - min) / (max - min)) * 100;
			box.style.setProperty('--p', p + '%');
			if (out) { out.textContent = inp.value + (box.getAttribute('data-suffix') || ''); }
		};
		inp.addEventListener('input', sync); sync();
	}

	/* modal */
	DK.modal = {
		open: function (el) {
			if (typeof el === 'string') { el = $(el); }
			if (!el) { return; }
			el.hidden = false;
			el._prev = document.activeElement;
			var f = $('button, [href], input', el); if (f) { f.focus(); }
		},
		close: function (el) {
			if (typeof el === 'string') { el = $(el); }
			if (!el) { return; }
			el.hidden = true;
			if (el._prev && el._prev.focus) { el._prev.focus(); }
		}
	};
	document.addEventListener('click', function (e) {
		var o = e.target.closest('[data-dk-open]'), c = e.target.closest('[data-dk-close]');
		if (o) { e.preventDefault(); DK.modal.open(o.getAttribute('data-dk-open')); }
		if (c) { e.preventDefault(); DK.modal.close(c.closest('.dk-modal-backdrop')); }
		if (e.target.classList && e.target.classList.contains('dk-modal-backdrop')) { DK.modal.close(e.target); }
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') { $$('.dk-modal-backdrop:not([hidden])').forEach(function (m) { DK.modal.close(m); }); }
	});

	/* toast */
	DK.toast = function (text, type, ms) {
		var wrap = $('.dk-toasts');
		if (!wrap) { wrap = document.createElement('div'); wrap.className = 'dk-toasts'; wrap.setAttribute('role', 'status'); wrap.setAttribute('aria-live', 'polite'); document.body.appendChild(wrap); }
		var t = document.createElement('div'), ic = { success: 'check', info: 'info', error: 'alert' }[type || 'success'] || 'info';
		t.className = 'dk-toast dk-toast--' + (type || 'success');
		t.innerHTML = '<span></span>' + DK.icon(ic);
		t.firstChild.textContent = text;
		wrap.appendChild(t);
		setTimeout(function () { t.style.opacity = 0; setTimeout(function () { t.remove(); }, 300); }, ms || 3500);
	};
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-dk-copy]');
		if (!b) { return; }
		var v = b.getAttribute('data-dk-copy');
		if (navigator.clipboard) { navigator.clipboard.writeText(v).then(function () { DK.toast(b.getAttribute('data-dk-done') || 'Copied', 'success'); }); }
	});

	/* carousel (products, cards) */
	function bindCarousel(box) {
		var tr = $('.dk-carousel__track', box); if (!tr) { return; }
		var step = function (dir) {
			var it = $('.dk-carousel__item', tr), w = it ? it.getBoundingClientRect().width + 16 : 240;
			tr.scrollBy({ left: dir * w * (rtl() ? -1 : 1), behavior: 'smooth' });
		};
		$$('[data-dk-prev]', box).forEach(function (b) { b.addEventListener('click', function () { step(-1); }); });
		$$('[data-dk-next]', box).forEach(function (b) { b.addEventListener('click', function () { step(1); }); });
	}

	/* hero slides with dots and optional autoplay */
	function bindSlides(box) {
		var tr = $('.dk-slides__track', box), slides = $$('.dk-slide', box), dots = $('.dk-slides__dots', box);
		if (!tr || slides.length < 2) { return; }
		var idx = 0, timer = 0, auto = +box.getAttribute('data-autoplay') || 0;
		if (dots) {
			dots.innerHTML = slides.map(function (s, i) { return '<button type="button" aria-label="' + (i + 1) + '"></button>'; }).join('');
		}
		var mark = function () { if (dots) { $$('button', dots).forEach(function (d, i) { d.classList.toggle('is-on', i === idx); }); } };
		var go = function (i) { idx = (i + slides.length) % slides.length; tr.scrollTo({ left: slides[idx].offsetLeft - tr.offsetLeft, behavior: 'smooth' }); mark(); };
		if (dots) { $$('button', dots).forEach(function (d, i) { d.addEventListener('click', function () { go(i); restart(); }); }); }
		tr.addEventListener('scroll', function () {
			var w = tr.clientWidth || 1, i = Math.round(Math.abs(tr.scrollLeft) / w);
			if (i !== idx && i < slides.length) { idx = i; mark(); }
		}, { passive: true });
		var restart = function () { if (timer) { clearInterval(timer); } if (auto > 0 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) { timer = setInterval(function () { go(idx + 1); }, auto * 1000); } };
		box.addEventListener('mouseenter', function () { clearInterval(timer); });
		box.addEventListener('mouseleave', restart);
		mark(); restart();
	}

	/* tabs: [data-dk-tabs] with buttons[data-tab] and panels[data-panel] */
	function bindTabs(box) {
		var btns = $$('[data-tab]', box), panels = $$('[data-panel]', box);
		btns.forEach(function (b) {
			b.addEventListener('click', function (e) {
				e.preventDefault();
				var k = b.getAttribute('data-tab');
				btns.forEach(function (x) { x.classList.toggle('is-active', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
				panels.forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== k; });
			});
		});
	}

	function init() {
		$$('.dk-slider').forEach(bindRange);
		$$('.dk-carousel').forEach(bindCarousel);
		$$('.dk-slides').forEach(bindSlides);
		$$('[data-dk-tabs]').forEach(bindTabs);
	}
	DK.init = init;
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
