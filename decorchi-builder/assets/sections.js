/* Decorchi dynamic homepage: tiny interaction layer. */
( function () {
	'use strict';

	function reveal() {
		var items = document.querySelectorAll( '.dcb-section, .dcb-shell, .dch-bt' );

		if ( ! items.length ) {
			return;
		}

		items.forEach( function ( item ) {
			item.classList.add( 'dcb-reveal' );
		} );

		if ( ! ( 'IntersectionObserver' in window ) ) {
			items.forEach( function ( item ) {
				item.classList.add( 'is-in' );
			} );
			return;
		}

		var io = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					entry.target.classList.add( 'is-in' );
					io.unobserve( entry.target );
				}
			} );
		}, {
			threshold: 0.12,
			rootMargin: '0px 0px -40px 0px'
		} );

		items.forEach( function ( item ) {
			io.observe( item );
		} );
	}

	function parallaxLabels() {
		var stages = document.querySelectorAll( '.dch-stage' );

		if ( ! stages.length || window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			return;
		}

		stages.forEach( function ( stage ) {
			stage.addEventListener( 'pointermove', function ( e ) {
				var rect = stage.getBoundingClientRect();
				var x = ( e.clientX - rect.left ) / rect.width - 0.5;
				var y = ( e.clientY - rect.top ) / rect.height - 0.5;

				stage.style.setProperty( '--mx', x.toFixed( 3 ) );
				stage.style.setProperty( '--my', y.toFixed( 3 ) );
			} );
		} );
	}

	function run() {
		reveal();
		parallaxLabels();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
} )();