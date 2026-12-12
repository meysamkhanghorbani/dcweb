/* Order / quote request form: posts JSON to the REST endpoint and shows the result inline. */
(function () {
	'use strict';
	document.querySelectorAll('.dcr-form').forEach(function (form) {
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var msg = form.querySelector('.dcr-msg'), btn = form.querySelector('button[type=submit]');
			var data = {};
			new FormData(form).forEach(function (v, k) { data[k] = v; });
			btn.disabled = true; msg.textContent = '…'; msg.className = 'dcr-msg';
			fetch(form.getAttribute('data-endpoint'), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data), credentials: 'same-origin' })
				.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
				.then(function (res) {
					msg.textContent = (res.j && res.j.message) || '';
					msg.className = 'dcr-msg ' + (res.ok ? 'is-ok' : 'is-err');
					if (res.ok) { form.reset(); }
				})
				.catch(function () { msg.textContent = 'Network error'; msg.className = 'dcr-msg is-err'; })
				.then(function () { btn.disabled = false; });
		});
	});
})();
