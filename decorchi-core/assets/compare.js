/* Decorchi partner profit calculator. */
( function () {
	'use strict';

	if ( typeof window.dcCompare === 'undefined' ) {
		return;
	}

	var cfg = window.dcCompare;
	var KEY = 'dc_compare_basket';

	var input = document.getElementById( 'dc-cmp-input' );
	var results = document.getElementById( 'dc-cmp-results' );
	var body = document.getElementById( 'dc-cmp-rows' );
	var empty = document.getElementById( 'dc-cmp-empty' );
	var totals = document.getElementById( 'dc-cmp-totals' );
	var actions = document.getElementById( 'dc-cmp-actions' );
	var basketField = document.getElementById( 'dc-cmp-basket' );

	if ( ! input || ! body ) {
		return;
	}

	var basket = load();
	var timer = null;
	var controller = null;

	/* ---------- storage ---------- */

	function load() {
		try {
			var raw = window.localStorage.getItem( KEY );
			var parsed = raw ? JSON.parse( raw ) : [];

			return Array.isArray( parsed ) ? parsed : [];
		} catch ( e ) {
			return [];
		}
	}

	function save() {
		try {
			window.localStorage.setItem( KEY, JSON.stringify( basket ) );
		} catch ( e ) {}
	}

	/* ---------- helpers ---------- */

	function money( value ) {
		var fixed = Number( value || 0 ).toFixed( cfg.decimals );
		var parts = fixed.split( '.' );

		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, cfg.thousands );

		return cfg.currency + ' ' + parts.join( parts.length > 1 ? cfg.decimal : '' );
	}

	function percent( value ) {
		return Number( value || 0 ).toFixed( 1 ) + '%';
	}

	function el( tag, cls, text ) {
		var node = document.createElement( tag );

		if ( cls ) {
			node.className = cls;
		}

		if ( undefined !== text ) {
			node.textContent = text;
		}

		return node;
	}

	/* ---------- search ---------- */

	function showMessage( text ) {
		results.innerHTML = '';
		results.appendChild( el( 'div', 'dc-cmp__msg', text ) );
		results.hidden = false;
	}

	function search( term ) {
		if ( controller ) {
			controller.abort();
		}

		controller = new AbortController();

		var data = new FormData();
		data.append( 'action', 'dc_compare_search' );
		data.append( 'nonce', cfg.nonce );
		data.append( 'term', term );

		showMessage( cfg.i18n.searching );

		fetch( cfg.ajax, {
			method: 'POST',
			credentials: 'same-origin',
			body: data,
			signal: controller.signal
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( payload ) {
				if ( ! payload || ! payload.success ) {
					showMessage( cfg.i18n.noResult );

					return;
				}

				renderHits( payload.data.items || [] );
			} )
			.catch( function () {} );
	}

	function renderHits( items ) {
		results.innerHTML = '';

		if ( ! items.length ) {
			showMessage( cfg.i18n.noResult );

			return;
		}

		items.forEach( function ( item ) {
			var button = el( 'button', 'dc-cmp__hit' );
			button.type = 'button';

			if ( item.image ) {
				var img = document.createElement( 'img' );
				img.src = item.image;
				img.alt = '';
				img.loading = 'lazy';
				button.appendChild( img );
			} else {
				button.appendChild( el( 'span', 'dc-cmp__ph' ) );
			}

			var wrap = el( 'span', 'dc-cmp__hit-body' );
			wrap.appendChild( el( 'b', '', item.name ) );

			var meta = money( item.partner );

			if ( item.sku ) {
				meta += ' · ' + item.sku;
			}

			if ( ! item.stock ) {
				meta += ' · ' + cfg.i18n.outStock;
			}

			wrap.appendChild( el( 'span', '', meta ) );
			button.appendChild( wrap );
			button.appendChild( el( 'span', 'dc-cmp__hit-add', '+' ) );

			button.addEventListener( 'click', function () {
				add( item );
				results.hidden = true;
				input.value = '';
				input.focus();
			} );

			results.appendChild( button );
		} );

		results.hidden = false;
	}

	/* ---------- basket ---------- */

	function add( item ) {
		var found = false;

		basket.forEach( function ( row ) {
			if ( row.id === item.id ) {
				row.qty += 1;
				found = true;
			}
		} );

		if ( ! found ) {
			basket.push( {
				id: item.id,
				name: item.name,
				retail: Number( item.retail ),
				partner: Number( item.partner ),
				qty: 1
			} );
		}

		save();
		render();
	}

	function remove( id ) {
		basket = basket.filter( function ( row ) {
			return row.id !== id;
		} );

		save();
		render();
	}

	function setQty( id, qty ) {
		basket.forEach( function ( row ) {
			if ( row.id === id ) {
				row.qty = Math.max( 1, Math.min( 999, qty || 1 ) );
			}
		} );

		save();
		render();
	}

	function cell( label, content, cls ) {
		var td = el( 'td', cls || '' );
		td.setAttribute( 'data-label', label );

		if ( 'string' === typeof content ) {
			td.textContent = content;
		} else {
			td.appendChild( content );
		}

		return td;
	}

	function render() {
		body.innerHTML = '';

		var hasRows = basket.length > 0;

		empty.hidden = hasRows;
		totals.hidden = ! hasRows;
		actions.hidden = ! hasRows;

		var sumCost = 0;
		var sumRetail = 0;

		basket.forEach( function ( row ) {
			var lineCost = row.partner * row.qty;
			var lineRetail = row.retail * row.qty;
			var lineProfit = lineRetail - lineCost;
			var margin = row.retail > 0 ? ( ( row.retail - row.partner ) / row.retail ) * 100 : 0;

			sumCost += lineCost;
			sumRetail += lineRetail;

			var tr = document.createElement( 'tr' );

			tr.appendChild( cell( '', row.name, 'dc-cmp__name' ) );
			tr.appendChild( cell( 'Your price', money( row.partner ) ) );
			tr.appendChild( cell( 'Retail price', money( row.retail ), 'dc-cmp__retail' ) );
			tr.appendChild( cell( 'Margin', percent( margin ), 'dc-cmp__margin' ) );

			var qty = document.createElement( 'input' );
			qty.type = 'number';
			qty.min = '1';
			qty.max = '999';
			qty.value = row.qty;
			qty.className = 'dc-cmp__qty';
			qty.addEventListener( 'change', function () {
				setQty( row.id, parseInt( qty.value, 10 ) );
			} );

			tr.appendChild( cell( 'Qty', qty ) );
			tr.appendChild( cell( 'You pay', money( lineCost ) ) );
			tr.appendChild( cell( 'You earn', money( lineProfit ), 'dc-cmp__earn' ) );

			var del = el( 'button', 'dc-cmp__del', '×' );
			del.type = 'button';
			del.title = cfg.i18n.remove;
			del.addEventListener( 'click', function () {
				remove( row.id );
			} );

			var last = document.createElement( 'td' );
			last.appendChild( del );
			tr.appendChild( last );

			body.appendChild( tr );
		} );

		var profit = sumRetail - sumCost;
		var avg = sumRetail > 0 ? ( profit / sumRetail ) * 100 : 0;

		setTotal( 'cost', money( sumCost ) );
		setTotal( 'retail', money( sumRetail ) );
		setTotal( 'profit', money( profit ) );
		setTotal( 'margin', percent( avg ) );

		if ( basketField ) {
			basketField.value = JSON.stringify(
				basket.map( function ( row ) {
					return { id: row.id, qty: row.qty };
				} )
			);
		}
	}

	function setTotal( key, value ) {
		var node = document.querySelector( '[data-dc-total="' + key + '"]' );

		if ( node ) {
			node.textContent = value;
		}
	}

	/* ---------- CSV ---------- */

	function csv() {
		var lines = [ 'product,your price,retail price,qty,you pay,you earn' ];

		basket.forEach( function ( row ) {
			var cost = row.partner * row.qty;
			var retail = row.retail * row.qty;

			lines.push(
				[
					'"' + String( row.name ).replace( /"/g, '""' ) + '"',
					row.partner,
					row.retail,
					row.qty,
					cost,
					retail - cost
				].join( ',' )
			);
		} );

		var blob = new Blob( [ '\uFEFF' + lines.join( '\n' ) ], {
			type: 'text/csv;charset=utf-8;'
		} );

		var link = document.createElement( 'a' );
		link.href = URL.createObjectURL( blob );
		link.download = 'decorchi-calculator.csv';
		document.body.appendChild( link );
		link.click();
		document.body.removeChild( link );
		URL.revokeObjectURL( link.href );
	}

	/* ---------- events ---------- */

	input.addEventListener( 'input', function () {
		var term = input.value.trim();

		window.clearTimeout( timer );

		if ( term.length < 2 ) {
			results.hidden = true;

			return;
		}

		timer = window.setTimeout( function () {
			search( term );
		}, 320 );
	} );

	document.addEventListener( 'click', function ( event ) {
		if ( ! results.contains( event.target ) && event.target !== input ) {
			results.hidden = true;
		}
	} );

	input.addEventListener( 'keydown', function ( event ) {
		if ( 'Escape' === event.key ) {
			results.hidden = true;
		}
	} );

	var csvButton = document.getElementById( 'dc-cmp-csv' );

	if ( csvButton ) {
		csvButton.addEventListener( 'click', csv );
	}

	var clearButton = document.getElementById( 'dc-cmp-clear' );

	if ( clearButton ) {
		clearButton.addEventListener( 'click', function () {
			if ( window.confirm( cfg.i18n.confirm ) ) {
				basket = [];
				save();
				render();
			}
		} );
	}

	render();
} )();