/* Decorchi Sketch Studio: product switch, live engraving, tone, tilt. */
( function () {
	'use strict';

	function initOne( root ) {
		var config = {};

		try {
			config = JSON.parse( root.getAttribute( 'data-dcb-sketch' ) ) || {};
		} catch ( e ) {
			config = {};
		}

		var objs = root.querySelectorAll( '.dcb-sketch__obj' );
		var chips = root.querySelectorAll( '.dcb-sketch__chip' );
		var textInput = root.querySelector( '.dcb-sketch__text' );
		var tones = root.querySelectorAll( '.dcb-sketch__tone' );
		var rotBtns = root.querySelectorAll( '.dcb-sketch__rot' );
		var cta = root.querySelector( '.dcb-sketch__cta' );

		var state = {
			index: 0,
			text: '',
			color: '',
			strength: 0.4,
			rotation: 0
		};

		function activeObj() {
			return root.querySelector( '.dcb-sketch__obj[data-index="' + state.index + '"]' );
		}

		function applyText() {
			objs.forEach( function ( obj ) {
				var cap = obj.querySelector( '.dcb-sketch__engrave' );
				if ( cap ) {
					cap.textContent = state.text;
				}
			} );
		}

		function applyTone() {
			objs.forEach( function ( obj ) {
				obj.style.setProperty( '--tone', state.color || 'transparent' );
				obj.style.setProperty( '--tone-strength', state.color ? state.strength : 0 );
			} );
		}

		function applyRotation() {
			var obj = activeObj();
			if ( obj ) {
				obj.style.transform = 'rotateY(' + state.rotation + 'deg)';
			}
		}

		function selectIndex( i ) {
			state.index = i;
			state.rotation = 0;

			objs.forEach( function ( obj ) {
				var on = parseInt( obj.getAttribute( 'data-index' ), 10 ) === i;
				obj.classList.toggle( 'is-active', on );
				obj.style.transform = 'rotateY(0deg)';
			} );

			chips.forEach( function ( chip ) {
				var on = parseInt( chip.getAttribute( 'data-index' ), 10 ) === i;
				chip.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			} );

			updateCta();
		}

		function updateCta() {
			if ( ! cta || ! config.items || ! config.items[ state.index ] ) {
				return;
			}

			var base = config.cta_url || cta.getAttribute( 'href' );
			var sep = base.indexOf( '?' ) === -1 ? '?' : '&';
			var params = [];

			params.push( 'dc_product=' + encodeURIComponent( config.items[ state.index ].id || '' ) );

			if ( state.text ) {
				params.push( 'dc_engrave=' + encodeURIComponent( state.text ) );
			}

			if ( state.color ) {
				params.push( 'dc_tone=' + encodeURIComponent( state.color ) );
			}

			cta.setAttribute( 'href', base + sep + params.join( '&' ) );
		}

		chips.forEach( function ( chip ) {
			chip.addEventListener( 'click', function () {
				selectIndex( parseInt( chip.getAttribute( 'data-index' ), 10 ) );
			} );
		} );

		if ( textInput ) {
			textInput.addEventListener( 'input', function () {
				state.text = textInput.value.slice( 0, config.max || 18 );
				applyText();
				updateCta();
			} );
		}

		tones.forEach( function ( tone ) {
			tone.addEventListener( 'click', function () {
				state.color = tone.getAttribute( 'data-color' ) || '';

				tones.forEach( function ( t ) {
					t.setAttribute( 'aria-pressed', t === tone ? 'true' : 'false' );
				} );

				applyTone();
				updateCta();
			} );
		} );

		rotBtns.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var dir = parseInt( btn.getAttribute( 'data-rot' ), 10 ) || 1;
				state.rotation = Math.max( -24, Math.min( 24, state.rotation + dir * 12 ) );
				applyRotation();
			} );
		} );

		// Pointer tilt on the active object (desktop, motion allowed).
		if ( ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			var scene = root.querySelector( '.dcb-sketch__scene' );

			if ( scene ) {
				scene.addEventListener( 'pointermove', function ( e ) {
					var obj = activeObj();
					if ( ! obj ) {
						return;
					}

					var rect = scene.getBoundingClientRect();
					var x = ( e.clientX - rect.left ) / rect.width - 0.5;
					obj.style.transform = 'rotateY(' + ( state.rotation + x * 14 ) + 'deg)';
				} );

				scene.addEventListener( 'pointerleave', function () {
					applyRotation();
				} );
			}
		}

		// Init defaults.
		if ( tones.length ) {
			state.color = tones[ 0 ].getAttribute( 'data-color' ) || '';
			applyTone();
		}

		updateCta();
	}

	function run() {
		document.querySelectorAll( '[data-dcb-sketch]' ).forEach( initOne );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
} )();