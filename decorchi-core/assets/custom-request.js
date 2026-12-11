(function () {
	'use strict';

	function ready(callback) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', callback);
			return;
		}

		callback();
	}

	function initialiseStudio(studio) {
		var form = studio.querySelector('[data-dc-custom-form]');
		var preview = studio.querySelector('[data-dc-preview]');
		var previewImage = studio.querySelector('[data-dc-preview-image]');
		var previewText = studio.querySelector('[data-dc-preview-text]');
		var engraving = studio.querySelector('[data-dc-engrave]');
		var count = studio.querySelector('[data-dc-count]');
		var rotation = studio.querySelector('[data-dc-rotation]');
		var rotationValue = studio.querySelector('[data-dc-rotation-value]');
		var variationLabelInput = studio.querySelector('[data-dc-variation-label]');
		var toneInputs = studio.querySelectorAll('[data-dc-tone]');

		if (!form || !preview || !engraving) {
			return;
		}

		var originalImage = previewImage ? previewImage.getAttribute('src') : '';
		var originalAlt = previewImage ? previewImage.getAttribute('alt') : '';

		function applyText() {
			var text = engraving.value.trim();

			if (previewText) {
				previewText.textContent = text;
				previewText.hidden = text === '';
			}

			if (count) {
				count.textContent = String(engraving.value.length);
			}
		}

		function applyTone(value) {
			preview.style.setProperty('--dc-preview-tone', value || '#5B3824');
		}

		function applyRotation() {
			if (!rotation) {
				return;
			}

			var value = parseInt(rotation.value, 10) || 0;

			preview.style.setProperty('--dc-preview-rotation', value + 'deg');

			if (rotationValue) {
				rotationValue.textContent = value + '°';
			}
		}

		function selectedTone() {
			var selected = studio.querySelector('[data-dc-tone]:checked');

			return selected ? selected.value : '#5B3824';
		}

		function getVariationLabel(variation) {
			var selected = [];
			var selects = document.querySelectorAll('.variations_form select[name^="attribute_"]');

			Array.prototype.forEach.call(selects, function (select) {
				if (select.value && select.options && select.selectedIndex >= 0) {
					var option = select.options[select.selectedIndex];

					if (option && option.text) {
						selected.push(option.text.trim());
					}
				}
			});

			if (selected.length) {
				return selected.join('، ');
			}

			if (
				variation &&
				typeof variation.variation_description === 'string' &&
				variation.variation_description.trim() !== ''
			) {
				return variation.variation_description.replace(/<[^>]*>/g, '').trim();
			}

			return '';
		}

		function resetVariation() {
			if (variationLabelInput) {
				variationLabelInput.value = '';
			}

			if (previewImage && originalImage) {
				previewImage.src = originalImage;
				previewImage.alt = originalAlt;
			}
		}

		engraving.addEventListener('input', function () {
			engraving.setCustomValidity('');
			applyText();
		});

		if (rotation) {
			rotation.addEventListener('input', applyRotation);
		}

		Array.prototype.forEach.call(toneInputs, function (input) {
			input.addEventListener('change', function () {
				if (input.checked) {
					applyTone(input.value);
				}
			});
		});

		if (window.jQuery && document.querySelector('.variations_form')) {
			window.jQuery('.variations_form')
				.on('found_variation', function (event, variation) {
					if (variationLabelInput) {
						variationLabelInput.value = getVariationLabel(variation);
					}

					if (
						previewImage &&
						variation &&
						variation.image &&
						variation.image.src
					) {
						previewImage.src = variation.image.src;

						if (variation.image.alt) {
							previewImage.alt = variation.image.alt;
						}
					}
				})
				.on('reset_data hide_variation', resetVariation);
		}

		form.addEventListener('submit', function (event) {
			var value = engraving.value.trim();

			engraving.value = value;

			if (value === '') {
				event.preventDefault();

				engraving.setCustomValidity('متن موردنظر برای حکاکی را وارد کنید.');
				engraving.focus();
				engraving.reportValidity();

				return;
			}

			engraving.setCustomValidity('');
		});

		applyText();
		applyTone(selectedTone());
		applyRotation();
	}

	ready(function () {
		var studios = document.querySelectorAll('[data-dc-custom-request]');

		Array.prototype.forEach.call(studios, initialiseStudio);
	});
}());