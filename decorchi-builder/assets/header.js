/* Decorchi header: mobile drawer and live cart count. */
( function () {
	'use strict';

	function setupDrawer() {
		var burger = document.querySelector( '[data-dcb-drawer]' );
		var drawer = document.getElementById( 'dcb-drawer' );

		if ( ! burger || ! drawer ) {
			return;
		}

		function open() {
			drawer.hidden = false;
			requestAnimationFrame( function () {
				drawer.classList.add( 'is-open' );
			} );
			burger.setAttribute( 'aria-expanded', 'true' );
			document.documentElement.style.overflow = 'hidden';
		}

		function close() {
			drawer.classList.remove( 'is-open' );
			burger.setAttribute( 'aria-expanded', 'false' );
			document.documentElement.style.overflow = '';
			window.setTimeout( function () {
				drawer.hidden = true;
			}, 280 );
		}

		burger.addEventListener( 'click', function () {
			if ( drawer.hidden ) {
				open();
			} else {
				close();
			}
		} );

		drawer.addEventListener( 'click', function ( e ) {
			if ( e.target === drawer ) {
				close();
			}
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! drawer.hidden ) {
				close();
			}
		} );
	}

	function liveCart() {
		document.body.addEventListener( 'added_to_cart', function () {
			if ( ! window.jQuery ) {
				return;
			}
		} );

		if ( window.jQuery ) {
			window.jQuery( document.body ).on( 'added_to_cart updated_cart_totals', function () {
				var frag = document.querySelector( '.dcb-cart__count' );
				var src = document.querySelector( '.cart-contents-count' );

				if ( frag && src ) {
					frag.textContent = src.textContent;
				}
			} );
		}
	}

	function run() {
		setupDrawer();
		liveCart();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
} )();