/* Runs the installer one step at a time and shows progress. */
(function () {
	'use strict';
	var cfg = window.dcsCfg || {};
	var form = document.getElementById('dcs-form');
	if (!form) { return; }
	var bar = document.getElementById('dcs-bar'), fill = bar.firstElementChild, msg = document.getElementById('dcs-msg'), log = document.getElementById('dcs-log'), btn = document.getElementById('dcs-go');
	function line(t, bad) { var li = document.createElement('li'); li.textContent = t; if (bad) { li.style.color = '#B3261E'; } log.insertBefore(li, log.firstChild); }
	function run(step) {
		var fd = new FormData(form);
		fd.append('action', 'dcs_step'); fd.append('nonce', cfg.nonce); fd.append('step', step);
		fetch(cfg.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (!res || !res.success) { throw new Error((res && res.data && res.data.msg) || 'خطا'); }
				line(res.data.msg);
				fill.style.width = Math.round(res.data.next / cfg.total * 100) + '%';
				msg.textContent = res.data.msg;
				if (res.data.done) { msg.textContent = 'تمام شد. صفحه اول سایت را ببینید و قیمت‌ها را ویرایش کنید.'; btn.disabled = false; return; }
				run(res.data.next);
			})
			.catch(function (e) {
				line('مرحله ' + step + ': ' + e.message + ' (دوباره دکمه را بزنید؛ موارد ساخته‌شده تکرار نمی‌شوند)', true);
				msg.textContent = 'متوقف شد. دوباره امتحان کنید.'; btn.disabled = false;
			});
	}
	form.addEventListener('submit', function (e) { e.preventDefault(); btn.disabled = true; bar.style.display = 'block'; fill.style.width = '0'; run(0); });
})();
