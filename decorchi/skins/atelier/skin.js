jQuery(function ($) {
	var colors = {'مشکی':'#1b1b1b','سفید':'#fff','کرم':'#eadfc8','قرمز':'#a52a2a','زرشکی':'#6e1f24','سبز':'#3d6b47','آبی':'#2c5c9a','طلایی':'#c9a24b','نقره‌ای':'#c3c6c9','قهوه‌ای':'#6b4a33','گردویی':'#5a3a28','طبیعی':'#c9a77c','طوسی':'#8c8f93'};
	$('.variations_form select').each(function () {
		var $s = $(this), box = $('<div class="at-sw" role="group">').insertAfter($s.addClass('at-hidden').attr('tabindex', -1));
		function draw() {
			box.empty();
			$s.find('option').filter(function () { return this.value; }).each(function () {
				var o = this, name = $(o).text().trim();
				var b = $('<button type="button">').text(name).attr('aria-pressed', $s.val() === o.value)
					.on('click', function () { $s.val(o.value).trigger('change'); });
				if (colors[name]) { b.prepend($('<i>').css('background', colors[name])); }
				box.append(b);
			});
		}
		draw();
		$s.closest('form').on('woocommerce_update_variation_values reset_data change', function () { setTimeout(draw, 0); });
	});
});
