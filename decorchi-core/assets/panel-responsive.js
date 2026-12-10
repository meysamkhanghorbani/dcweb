/* Decorchi Core: panel responsive helpers. No dependencies. */
( function () {
	'use strict';

	function labelTables() {
		var tables = document.querySelectorAll( '.dcp-table' );

		tables.forEach( function ( table ) {
			var heads = table.querySelectorAll( 'thead th' );

			if ( ! heads.length ) {
				return;
			}

			var labels = Array.prototype.map.call( heads, function ( th ) {
				return ( th.textContent || '' ).trim();
			} );

			table.querySelectorAll( 'tbody tr' ).forEach( function ( row ) {
				Array.prototype.forEach.call( row.cells, function ( cell, i ) {
					if ( ! cell.hasAttribute( 'data-label' ) && labels[ i ] ) {
						cell.setAttribute( 'data-label', labels[ i ] );
					}
				} );
			} );
		} );
	}

	function focusActiveNav() {
		var active = document.querySelector(
			'.woocommerce-MyAccount-navigation li.is-active, .woocommerce-MyAccount-navigation li.is-active a'
		);

		if ( ! active || window.innerWidth > 782 ) {
			return;
		}

		var list = document.querySelector( '.woocommerce-MyAccount-navigation ul' );

		if ( ! list ) {
			return;
		}

		var item = active.closest ? active.closest( 'li' ) : active;

		if ( item ) {
			list.scrollLeft = item.offsetLeft - 16;
		}
	}

	function run() {
		labelTables();
		focusActiveNav();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
} )();