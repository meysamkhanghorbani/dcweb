/* Show partner fields on the registration form only when "Partner" is chosen. */
(function () {
	'use strict';
	var box = document.querySelector('.dc-reg-partner');
	if (!box) { return; }
	function sync() {
		var r = document.querySelector('input[name="dc_account_type"]:checked');
		box.hidden = !(r && r.value === 'partner');
	}
	document.querySelectorAll('input[name="dc_account_type"]').forEach(function (i) { i.addEventListener('change', sync); });
	sync();
})();
