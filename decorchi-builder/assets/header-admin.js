/* Decorchi header editor: drag elements into areas, serialize to JSON. */
( function () {
	'use strict';

	var cfg = window.DCB_HEADER || { elements: {}, rows: [], areas: [], i18n: {} };
	var field = document.getElementById( 'dcb-layout-json' );

	if ( ! field ) {
		return;
	}

	var layout = {};

	try {
		layout = JSON.parse( field.value ) || {};
	} catch ( e ) {
		layout = {};
	}

	layout.settings = layout.settings || { sticky: true, transparent: false, rows: {} };
	layout.settings.rows = layout.settings.rows || {};
	layout.rows = layout.rows || {};

	var dragged = null;

	function buildPalette() {
		var palette = document.getElementById( 'dcb-palette' );

		if ( ! palette ) {
			return;
		}

		Object.keys( cfg.elements ).forEach( function ( id ) {
			var chip = document.createElement( 'div' );
			chip.className = 'dcb-chip';
			chip.draggable = true;
			chip.textContent = cfg.elements[ id ].label;
			chip.dataset.new = id;

			chip.addEventListener( 'dragstart', function ( e ) {
				dragged = { type: 'new', id: id };
				e.dataTransfer.effectAllowed = 'copy';
			} );

			palette.appendChild( chip );
		} );
	}

	function makeItem( id, row, area ) {
		var item = document.createElement( 'span' );
		item.className = 'dcb-item';
		item.draggable = true;
		item.dataset.id = id;

		var label = document.createElement( 'span' );
		label.textContent = ( cfg.elements[ id ] && cfg.elements[ id ].label ) || id;
		item.appendChild( label );

		var del = document.createElement( 'button' );
		del.type = 'button';
		del.textContent = '×';
		del.title = cfg.i18n.remove || 'Remove';
		del.addEventListener( 'click', function () {
			item.remove();
			serialize();
		} );
		item.appendChild( del );

		item.addEventListener( 'dragstart', function ( e ) {
			dragged = { type: 'move', node: item };
			e.dataTransfer.effectAllowed = 'move';
		} );

		return item;
	}

	function fillAreas() {
		cfg.rows.forEach( function ( row ) {
			cfg.areas.forEach( function ( area ) {
				var box = document.querySelector( '.dcb-area[data-row="' + row + '"][data-area="' + area + '"]' );

				if ( ! box ) {
					return;
				}

				var list = ( layout.rows[ row ] && layout.rows[ row ][ area ] ) || [];

				list.forEach( function ( inst ) {
					if ( inst && inst.id && cfg.elements[ inst.id ] ) {
						box.appendChild( makeItem( inst.id, row, area ) );
					}
				} );
			} );
		} );
	}

	function bindAreas() {
		document.querySelectorAll( '.dcb-area' ).forEach( function ( box ) {
			box.addEventListener( 'dragover', function ( e ) {
				e.preventDefault();
				box.classList.add( 'is-over' );
			} );

			box.addEventListener( 'dragleave', function () {
				box.classList.remove( 'is-over' );
			} );

			box.addEventListener( 'drop', function ( e ) {
				e.preventDefault();
				box.classList.remove( 'is-over' );

				if ( ! dragged ) {
					return;
				}

				if ( 'new' === dragged.type ) {
					box.appendChild( makeItem( dragged.id, box.dataset.row, box.dataset.area ) );
				} else if ( 'move' === dragged.type && dragged.node ) {
					box.appendChild( dragged.node );
				}

				dragged = null;
				serialize();
			} );
		} );
	}

	function bindOptions() {
		var sticky = document.getElementById( 'dcb-sticky' );
		var trans = document.getElementById( 'dcb-transparent' );

		[ sticky, trans ].forEach( function ( el ) {
			if ( el ) {
				el.addEventListener( 'change', serialize );
			}
		} );

		document.querySelectorAll( '.dcb-row-enable' ).forEach( function ( el ) {
			el.addEventListener( 'change', serialize );
		} );
	}

	function serialize() {
		var out = { settings: { sticky: false, transparent: false, rows: {} }, rows: {} };

		var sticky = document.getElementById( 'dcb-sticky' );
		var trans = document.getElementById( 'dcb-transparent' );
		out.settings.sticky = !! ( sticky && sticky.checked );
		out.settings.transparent = !! ( trans && trans.checked );

		cfg.rows.forEach( function ( row ) {
			var rowEl = document.querySelector( '.dcb-row[data-row="' + row + '"] .dcb-row-enable' );
			out.settings.rows[ row ] = { enabled: !! ( rowEl && rowEl.checked ) };
			out.rows[ row ] = {};

			cfg.areas.forEach( function ( area ) {
				var box = document.querySelector( '.dcb-area[data-row="' + row + '"][data-area="' + area + '"]' );
				var items = [];

				if ( box ) {
					box.querySelectorAll( '.dcb-item' ).forEach( function ( it ) {
						items.push( { id: it.dataset.id } );
					} );
				}

				out.rows[ row ][ area ] = items;
			} );
		} );

		field.value = JSON.stringify( out );
	}

	function run() {
		buildPalette();
		fillAreas();
		bindAreas();
		bindOptions();
		serialize();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
} )();