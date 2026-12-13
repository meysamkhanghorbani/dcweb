/* Decorchi Options: conditional fields, carton stepper, logo upload and live server-side price preview. */
(function () {
	'use strict';
	var cfg = window.dcoptCfg || {};
	var i18n = cfg.i18n || {};
	function $(s, c) { return (c || document).querySelector(s); }
	function $$(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }

	function init(root) {
		var data;
		try { data = JSON.parse(root.getAttribute('data-dcopt')); } catch (e) { return; }
		var form = root.closest('form.cart') || $('form.cart');
		if (!form) { return; }
		var nativeQty = $('input.qty', form);
		var variationInput = $('input[name="variation_id"]', form);
		var summary = $('.dcopt-summary', root);
		var timer = null, seq = 0;
		var q = data.qty;
		var cartonMode = q.enabled && q.mode === 'carton';
		var stepper = $('.dcopt-stepper', root);
		var cartonsInput = $('.dcopt-cartons', root);
		var unitRadios = $$('input[name="dcopt_unit"]', root);

		function useCartons() {
			if (!q.enabled || q.pack < 1) { return false; }
			if (q.mode === 'carton') { return true; }
			if (q.mode === 'both') { var c = unitRadios.filter(function (r) { return r.checked; })[0]; return c && c.value === 'carton'; }
			return false;
		}
		function minCartons() { return Math.max(1, Math.ceil(q.min / q.pack)); }
		function syncQtyUi() {
			var carton = useCartons();
			var box = nativeQty ? nativeQty.closest('.quantity') : null;
			if (box) { box.style.display = carton ? 'none' : ''; }
			if (stepper) { stepper.hidden = !carton; }
			if (carton && cartonsInput) {
				var step = Math.max(1, Math.round(q.step / q.pack));
				cartonsInput.min = minCartons();
				cartonsInput.step = q.mode === 'carton' ? step : 1;
				var cur = Math.round((parseInt(nativeQty.value, 10) || q.min) / q.pack);
				cartonsInput.value = Math.max(minCartons(), cur);
				nativeQty.value = parseInt(cartonsInput.value, 10) * q.pack;
			}
		}
		function units() { return Math.max(1, parseInt(nativeQty ? nativeQty.value : 1, 10) || 1); }

		function values() {
			var out = {};
			$$('.dcopt-field[data-field]', root).forEach(function (fs) {
				if (fs.hidden) { return; }
				var key = fs.getAttribute('data-field');
				var ins = $$('input,select,textarea', fs).filter(function (i) { return i.name && i.name.indexOf('dcopt[') === 0; });
				var v = [];
				ins.forEach(function (i) {
					if ((i.type === 'checkbox' || i.type === 'radio')) { if (i.checked) { v.push(i.value); } }
					else if (i.value !== '') { v.push(i.value); }
				});
				out[key] = v;
			});
			return out;
		}
		function applyConditions() {
			var vals = values();
			$$('.dcopt-field[data-field]', root).forEach(function (fs) {
				var f = data.fields[fs.getAttribute('data-field')];
				if (!f || !f.cond) { return; }
				var cv = (vals[f.cond.key] || []).map(String);
				var ok = f.cond.op === 'filled' ? cv.length > 0 : (f.cond.op === 'neq' ? cv.indexOf(String(f.cond.value)) === -1 : cv.indexOf(String(f.cond.value)) !== -1);
				fs.hidden = !ok;
				$$('input,select,textarea', fs).forEach(function (i) { i.disabled = !ok; });
			});
		}

		function line(label, html) {
			var d = document.createElement('div'); d.className = 'dcopt-line';
			var a = document.createElement('span'); a.textContent = label;
			var b = document.createElement('span'); b.innerHTML = html;
			d.appendChild(a); d.appendChild(b); return d;
		}
		function render(res) {
			summary.hidden = false;
			var box = $('.dcopt-lines', summary); box.innerHTML = '';
			box.appendChild(line(units() + ' ×', res.unit_price));
			res.adjust.forEach(function (a) { box.appendChild(line(a.label, a.html)); });
			res.fees.forEach(function (f) { box.appendChild(line(f.label, f.html)); });
			$('.dcopt-total-val', summary).innerHTML = res.total;
			var nx = $('.dcopt-next', summary);
			if (res.next) {
				nx.hidden = false;
				$('.dcopt-bar i', summary).style.width = res.next.progress + '%';
				var unitName = res.next.basis === 'cartons' ? i18n.carton : i18n.unit;
				$('.dcopt-next-text', summary).textContent = res.next.remaining + ' ' + unitName + ' ' + (i18n.more || '');
			} else { nx.hidden = true; }
			$('.dcopt-errors', summary).textContent = (res.errors || []).join(' · ');
			$$('.dcopt-ladder tr[data-tier]', root).forEach(function (tr) {
				tr.classList.toggle('is-active', parseInt(tr.getAttribute('data-tier'), 10) === res.tier_index);
			});
		}
		function update() {
			clearTimeout(timer);
			timer = setTimeout(function () {
				var mine = ++seq;
				fetch(cfg.rest + '/price', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.restNonce },
					credentials: 'same-origin',
					body: JSON.stringify({ product_id: data.product, variation_id: variationInput ? parseInt(variationInput.value, 10) || 0 : 0, qty: units(), dcopt: values() })
				}).then(function (r) { return r.json(); }).then(function (res) {
					if (mine !== seq) { return; }
					if (res && res.total) { render(res); } else { throw new Error('x'); }
				}).catch(function () {
					summary.hidden = false;
					$('.dcopt-errors', summary).textContent = i18n.error || '';
				});
			}, 250);
		}
		function changed() { applyConditions(); update(); }

		root.addEventListener('change', function (e) {
			if (e.target === cartonsInput) {
				var c = Math.max(minCartons(), parseInt(cartonsInput.value, 10) || 1);
				cartonsInput.value = c; nativeQty.value = c * q.pack;
			}
			if (e.target.name === 'dcopt_unit') { syncQtyUi(); }
			if (e.target.classList.contains('dcopt-file')) { upload(e.target); return; }
			changed();
		});
		root.addEventListener('input', function (e) {
			var t = e.target, named = t.name && t.name.indexOf('dcopt[') === 0;
			if (t.type === 'range') { var o = t.parentNode.querySelector('output'); if (o) { o.textContent = t.value + (t.getAttribute('data-unit') ? ' ' + t.getAttribute('data-unit') : ''); } }
			if (named && (t.type === 'text' || t.tagName === 'TEXTAREA' || t.type === 'range' || t.type === 'number')) { changed(); }
		});
		root.addEventListener('click', function (e) {
			var b = e.target.closest('[data-step]'); if (!b || !cartonsInput) { return; }
			var step = Math.max(1, Math.round(q.step / q.pack)); if (q.mode !== 'carton') { step = 1; }
			var c = Math.max(minCartons(), (parseInt(cartonsInput.value, 10) || 1) + step * parseInt(b.getAttribute('data-step'), 10));
			cartonsInput.value = c; nativeQty.value = c * q.pack;
			nativeQty.dispatchEvent(new Event('change', { bubbles: true }));
		});
		if (nativeQty) { nativeQty.addEventListener('change', function () { update(); }); nativeQty.addEventListener('input', function () { update(); }); }

		function upload(input) {
			var f = input.files && input.files[0]; if (!f) { return; }
			var wrap = input.closest('.dcopt-drop'), name = $('.dcopt-file-name', wrap), token = $('.dcopt-token', wrap);
			name.textContent = i18n.uploading || '...';
			var fd = new FormData(); fd.append('file', f);
			fetch(cfg.rest + '/upload', { method: 'POST', headers: { 'X-DCOPT-Nonce': cfg.uploadNonce }, body: fd, credentials: 'same-origin' })
				.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
				.then(function (res) {
					if (res.ok && res.j.token) { token.value = res.j.token; name.textContent = res.j.name; }
					else { token.value = ''; name.textContent = (res.j && res.j.message) || ''; }
					changed();
				}).catch(function () { token.value = ''; name.textContent = i18n.error || ''; });
		}

		if (window.jQuery) {
			window.jQuery(form).on('found_variation reset_data', function () { update(); });
		}
		syncQtyUi(); applyConditions(); update();
	}
	function boot() { $$('.dcopt[data-dcopt]').forEach(init); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
