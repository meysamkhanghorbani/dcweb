/* Decorchi Builder: carousel arrows/autoplay and countdown timers. */
(function () {
	'use strict';
	var rtl = document.documentElement.dir === 'rtl';

	document.querySelectorAll('.dcb-carousel').forEach(function (root) {
		var track = root.querySelector('.dcb-track');
		if (!track) { return; }
		function step() { var li = track.querySelector('li'); return li ? li.getBoundingClientRect().width + 18 : 300; }
		function go(dir) {
			var d = (rtl ? -1 : 1) * dir * step();
			var max = track.scrollWidth - track.clientWidth;
			var atEnd = Math.abs(track.scrollLeft) >= max - 4;
			if (dir > 0 && atEnd) { track.scrollTo({ left: 0, behavior: 'smooth' }); } else { track.scrollBy({ left: d, behavior: 'smooth' }); }
		}
		var prev = root.querySelector('.dcb-prev'), next = root.querySelector('.dcb-next');
		if (prev) { prev.addEventListener('click', function () { go(-1); }); }
		if (next) { next.addEventListener('click', function () { go(1); }); }
		if (root.getAttribute('data-autoplay') === '1' && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			var t = setInterval(function () { go(1); }, 4500);
			root.addEventListener('mouseenter', function () { clearInterval(t); });
			root.addEventListener('mouseleave', function () { t = setInterval(function () { go(1); }, 4500); });
		}
	});

	document.querySelectorAll('.dcb-countdown').forEach(function (el) {
		var end = parseInt(el.getAttribute('data-end'), 10) || 0;
		var ev = parseInt(el.getAttribute('data-ev'), 10) || 0;
		if (ev) {
			var key = 'dcb_ev_' + el.getAttribute('data-id');
			var start = 0;
			try { start = parseInt(localStorage.getItem(key), 10) || 0; } catch (e) {}
			if (!start || Date.now() / 1000 > start + ev * 3600) {
				start = Math.floor(Date.now() / 1000);
				try { localStorage.setItem(key, String(start)); } catch (e) {}
			}
			end = start + ev * 3600;
		}
		var u = {};
		['d', 'h', 'm', 's'].forEach(function (k) { u[k] = el.querySelector('[data-u="' + k + '"]'); });
		function pad(n) { return (n < 10 ? '0' : '') + n; }
		function tick() {
			var left = Math.max(0, end - Math.floor(Date.now() / 1000));
			if (!end) { return; }
			if (u.d) { u.d.textContent = pad(Math.floor(left / 86400)); }
			if (u.h) { u.h.textContent = pad(Math.floor(left % 86400 / 3600)); }
			if (u.m) { u.m.textContent = pad(Math.floor(left % 3600 / 60)); }
			if (u.s) { u.s.textContent = pad(left % 60); }
			if (left === 0) { el.classList.add('is-ended'); el.querySelector('.dcb-cd-text').setAttribute('data-expired', el.getAttribute('data-expired') || ''); clearInterval(timer); }
		}
		var timer = setInterval(tick, 1000); tick();
	});
})();
