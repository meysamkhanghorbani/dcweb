/* Live preview for the kit editor: asks the server for the CSS variables of the unsaved tokens. */
jQuery(function ($) {
	var form = $('#dcc-kit-form'), box = $('#dcc-kit-preview'), t = 0;
	if (!form.length || !box.length || typeof dccKit === 'undefined') { return; }
	function refresh() {
		var data = { action: 'dccore_kit_vars', nonce: dccKit.nonce, kit: dccKit.kit };
		form.find('[name^="tokens["]').each(function () { data[this.name] = this.value; });
		$.post(dccKit.ajax, data, function (r) {
			if (r && r.success && r.data) { box.attr('style', r.data.vars); }
		});
	}
	form.on('input change', '.dcc-tokens input, .dcc-tokens select', function () { clearTimeout(t); t = setTimeout(refresh, 250); });
	form.on('change', 'input[name=kit]', function () {
		$('.dcc-kitcard').removeClass('is-on'); $(this).closest('.dcc-kitcard').addClass('is-on');
	});
});
