/* Decorchi Options admin: tiers and fields builders. State lives in two hidden JSON textareas, sanitized again on the server. */
(function () {
	'use strict';
	var T = (window.dcoptAdmin || {});
	var L = T.i18n || {};
	var CHOICE = ['select', 'radio', 'swatch', 'buttons', 'image', 'multi'];

	function h(tag, attrs, kids) {
		var el = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			if (k === 'text') { el.textContent = attrs[k]; }
			else if (k === 'class') { el.className = attrs[k]; }
			else if (k.indexOf('on') === 0) { el.addEventListener(k.slice(2), attrs[k]); }
			else if (attrs[k] !== false && attrs[k] !== null && attrs[k] !== undefined) { el.setAttribute(k, attrs[k]); }
		});
		(kids || []).forEach(function (c) { if (c) { el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); } });
		return el;
	}
	function uid(p) { return p + Math.random().toString(36).slice(2, 8); }
	function sel(options, value, onchange) {
		var s = h('select', { onchange: function () { onchange(s.value); } });
		Object.keys(options).forEach(function (k) {
			var o = h('option', { value: k, text: options[k] }); if (k === value) { o.selected = true; } s.appendChild(o);
		});
		return s;
	}
	function input(value, onchange, attrs) {
		var i = h('input', Object.assign({ type: 'text', value: value === undefined ? '' : value }, attrs || {}));
		i.addEventListener('input', function () { onchange(i.value); });
		return i;
	}
	function lab(text, control, cls) { return h('label', { class: 'dcopt-lab ' + (cls || '') }, [h('span', { text: text }), control]); }
	function parse(id) { try { var v = JSON.parse(document.getElementById(id).value || '[]'); return Array.isArray(v) ? v : []; } catch (e) { return []; } }
	function store(id, v) { document.getElementById(id).value = JSON.stringify(v); }

	/* ---- tiers ---- */
	var tiers = parse('dcopt-tiers-json');
	var tiersBox = document.getElementById('dcopt-tiers');
	function saveTiers() { store('dcopt-tiers-json', tiers); }
	function renderTiers() {
		if (!tiersBox) { return; }
		tiersBox.innerHTML = '';
		tiers.forEach(function (t, i) {
			tiersBox.appendChild(h('div', { class: 'dcopt-row' }, [
				lab(L.min, input(t.min, function (v) { t.min = v; saveTiers(); }, { size: 6 })),
				lab(L.tierType, sel(T.tierTypes, t.type || 'percent_off', function (v) { t.type = v; saveTiers(); })),
				lab(L.value, input(t.value, function (v) { t.value = v; saveTiers(); }, { size: 8 })),
				h('button', { type: 'button', class: 'button-link-delete', text: L.remove, onclick: function () { tiers.splice(i, 1); saveTiers(); renderTiers(); } })
			]));
		});
		tiersBox.appendChild(h('button', { type: 'button', class: 'button', text: L.addTier, onclick: function () { tiers.push({ min: 10, type: 'percent_off', value: 5 }); saveTiers(); renderTiers(); } }));
	}

	/* ---- fields ---- */
	var fields = parse('dcopt-fields-json');
	var fieldsBox = document.getElementById('dcopt-fields');
	function saveFields() { store('dcopt-fields-json', fields); }

	function priceRow(obj, withFee) {
		var kids = [
			lab(L.priceType, sel(T.priceTypes, obj.price_type || 'none', function (v) { obj.price_type = v; saveFields(); })),
			lab(L.price, input(obj.price, function (v) { obj.price = v; saveFields(); }, { size: 8 }))
		];
		if (withFee) {
			kids.push(lab(L.feeLabel, input(obj.fee_label, function (v) { obj.fee_label = v; saveFields(); })));
			var cb = h('input', { type: 'checkbox' }); cb.checked = obj.taxable !== false;
			cb.addEventListener('change', function () { obj.taxable = cb.checked; saveFields(); });
			kids.push(h('label', { class: 'dcopt-lab' }, [cb, ' ' + L.taxable]));
		}
		return h('div', { class: 'dcopt-row' }, kids);
	}
	function choicesBox(f) {
		f.choices = f.choices || [];
		var box = h('div', { class: 'dcopt-choices-admin' }, [h('strong', { text: L.choices })]);
		f.choices.forEach(function (c, i) {
			if (!c.id) { c.id = uid('c'); }
			var row = h('div', { class: 'dcopt-row dcopt-choice-row' }, [
				lab(L.label, input(c.label, function (v) { c.label = v; saveFields(); })),
				lab(L.labelEn, input(c.label_en, function (v) { c.label_en = v; saveFields(); })),
				lab(L.priceType, sel(T.priceTypes, c.price_type || 'none', function (v) { c.price_type = v; saveFields(); })),
				lab(L.price, input(c.price, function (v) { c.price = v; saveFields(); }, { size: 8 }))
			]);
			if (f.type === 'swatch') { row.appendChild(lab(L.color, input(c.color || '#cccccc', function (v) { c.color = v; saveFields(); }, { type: 'color' }))); }
			if (f.type === 'image') {
				row.appendChild(lab(L.image, input(c.image || '', function (v) { c.image = v; saveFields(); }, { size: 6 })));
				row.appendChild(h('button', { type: 'button', class: 'button', text: L.pick, onclick: function () {
					if (!window.wp || !window.wp.media) { return; }
					var fr = window.wp.media({ multiple: false });
					fr.on('select', function () { c.image = fr.state().get('selection').first().id; saveFields(); renderFields(); });
					fr.open();
				} }));
			}
			var d = h('input', { type: f.type === 'multi' ? 'checkbox' : 'radio', name: 'def_' + f.id }); d.checked = !!c.default;
			d.addEventListener('change', function () {
				if (f.type !== 'multi') { f.choices.forEach(function (x) { x.default = false; }); }
				c.default = d.checked; saveFields();
			});
			row.appendChild(h('label', { class: 'dcopt-lab' }, [d, ' ' + L.default]));
			row.appendChild(h('button', { type: 'button', class: 'button-link-delete', text: L.remove, onclick: function () { f.choices.splice(i, 1); saveFields(); renderFields(); } }));
			box.appendChild(row);
		});
		box.appendChild(h('button', { type: 'button', class: 'button', text: L.addChoice, onclick: function () { f.choices.push({ id: uid('c'), label: '', label_en: '', price_type: 'none', price: 0 }); saveFields(); renderFields(); } }));
		return box;
	}
	function conditionRow(f, idx) {
		var prev = fields.slice(0, idx);
		var opts = {}; opts[''] = L.always;
		prev.forEach(function (p) { opts[p.id] = (p.label || p.label_en || p.id); });
		var c = f.condition || { field: '', op: 'eq', value: '' };
		var row = h('div', { class: 'dcopt-row' });
		row.appendChild(lab(L.condition, sel(opts, c.field || '', function (v) {
			f.condition = v ? { field: v, op: (f.condition && f.condition.op) || 'eq', value: '' } : null; saveFields(); renderFields();
		})));
		if (f.condition && f.condition.field) {
			row.appendChild(sel({ eq: L.is, neq: L.isNot, filled: L.filled }, c.op || 'eq', function (v) { f.condition.op = v; saveFields(); renderFields(); }));
			if (c.op !== 'filled') {
				var ref = prev.filter(function (p) { return p.id === f.condition.field; })[0];
				if (ref && CHOICE.indexOf(ref.type) !== -1) {
					var o = {}; (ref.choices || []).forEach(function (ch) { o[ch.id] = ch.label || ch.label_en || ch.id; });
					if (!f.condition.value && Object.keys(o).length) { f.condition.value = Object.keys(o)[0]; saveFields(); }
					row.appendChild(sel(o, f.condition.value, function (v) { f.condition.value = v; saveFields(); }));
				} else {
					row.appendChild(input(f.condition.value, function (v) { f.condition.value = v; saveFields(); }));
				}
			}
		}
		return row;
	}
	function numericRow(f) {
		return h('div', { class: 'dcopt-row' }, [
			lab(L.minV, input(f.min, function (v) { f.min = v; saveFields(); }, { size: 6 })),
			lab(L.maxV, input(f.max, function (v) { f.max = v; saveFields(); }, { size: 6 })),
			lab(L.stepV, input(f.step, function (v) { f.step = v; saveFields(); }, { size: 6 })),
			lab(L.unitV, input(f.unit, function (v) { f.unit = v; saveFields(); }, { size: 8 })),
			lab(L.defV, input(f.default_value, function (v) { f.default_value = v; saveFields(); }, { size: 6 }))
		]);
	}
	function renderFields() {
		if (!fieldsBox) { return; }
		fieldsBox.innerHTML = '';
		fields.forEach(function (f, i) {
			if (!f.id) { f.id = uid('f'); }
			f.type = f.type || 'select';
			var card = h('div', { class: 'dcopt-card' });
			card.appendChild(h('div', { class: 'dcopt-card-head' }, [
				h('strong', { text: (i + 1) + '. ' + (f.label || f.label_en || (T.fieldTypes[f.type] || f.type)) }),
				h('span', {}, [
					h('button', { type: 'button', class: 'button-link', text: L.up, onclick: function () { if (i) { fields.splice(i - 1, 0, fields.splice(i, 1)[0]); saveFields(); renderFields(); } } }),
					' ',
					h('button', { type: 'button', class: 'button-link', text: L.down, onclick: function () { if (i < fields.length - 1) { fields.splice(i + 1, 0, fields.splice(i, 1)[0]); saveFields(); renderFields(); } } }),
					' ',
					h('button', { type: 'button', class: 'button-link-delete', text: L.remove, onclick: function () { fields.splice(i, 1); saveFields(); renderFields(); } })
				])
			]));
			var req = h('input', { type: 'checkbox' }); req.checked = !!f.required;
			req.addEventListener('change', function () { f.required = req.checked; saveFields(); });
			card.appendChild(h('div', { class: 'dcopt-row' }, [
				lab(L.type, sel(T.fieldTypes, f.type, function (v) { f.type = v; saveFields(); renderFields(); })),
				lab(L.label, input(f.label, function (v) { f.label = v; saveFields(); })),
				lab(L.labelEn, input(f.label_en, function (v) { f.label_en = v; saveFields(); })),
				h('label', { class: 'dcopt-lab' }, [req, ' ' + L.required])
			]));
			card.appendChild(h('div', { class: 'dcopt-row' }, [lab(L.help, input(f.help, function (v) { f.help = v; saveFields(); }), 'wide')]));
			if (CHOICE.indexOf(f.type) !== -1) { card.appendChild(choicesBox(f)); }
			else if (f.type !== 'textarea') { if (f.type === 'range' || f.type === 'number') { card.appendChild(numericRow(f)); } card.appendChild(priceRow(f, true)); }
			if (CHOICE.indexOf(f.type) !== -1) {
				card.appendChild(h('div', { class: 'dcopt-row' }, [lab(L.feeLabel, input(f.fee_label, function (v) { f.fee_label = v; saveFields(); }))]));
			}
			card.appendChild(conditionRow(f, i));
			fieldsBox.appendChild(card);
		});
		fieldsBox.appendChild(h('button', { type: 'button', class: 'button button-primary', text: L.addField, onclick: function () { fields.push({ id: uid('f'), type: 'select', label: '', label_en: '', choices: [], price_type: 'none', price: 0 }); saveFields(); renderFields(); } }));
	}
	renderTiers(); renderFields();
})();
