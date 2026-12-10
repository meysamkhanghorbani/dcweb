/* Decorchi affiliate panel: copy referral link and code. */
( function () {
	'use strict';

	function flash( button ) {
		var original = button.textContent;

		button.textContent = '✓';
		button.classList.add( 'is-copied' );

		window.setTimeout( function () {
			button.textContent = original;
			button.classList.remove( 'is-copied' );
		}, 1500 );
	}

	function fallback( text, button ) {
		var field = document.createElement( 'textarea' );

		field.value = text;
		field.setAttribute( 'readonly', '' );
		field.style.position = 'absolute';
		field.style.left = '-9999px';
		document.body.appendChild( field );
		field.select();

		try {
			document.execCommand( 'copy' );
		} catch ( e ) {}

		document.body.removeChild( field );
		flash( button );
	}

	function copy( text, button ) {
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( text ).then(
				function () {
					flash( button );
				},
				function () {
					fallback( text, button );
				}
			);

			return;
		}

		fallback( text, button );
	}

	function run() {
		var buttons = document.querySelectorAll( '[data-dc-copy]' );

		Array.prototype.forEach.call( buttons, function ( button ) {
			button.addEventListener( 'click', function () {
				copy( button.getAttribute( 'data-dc-copy' ) || '', button );
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
} )();