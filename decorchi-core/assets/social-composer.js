/* Decorchi social composer: live preview and copy. */
( function () {
	'use strict';

	if ( typeof window.dcSocial === 'undefined' ) {
		return;
	}

	var cfg = window.dcSocial;
	var root = document.getElementById( 'dc-soc' );

	if ( ! root ) {
		return;
	}

	function text( id ) {
		var node = document.getElementById( id );

		return node ? node.value : '';
	}

	function checked( id ) {
		var node = document.getElementById( id );

		return node && node.checked ? 1 : 0;
	}

	function refresh() {
		var button = document.getElementById( 'dc-soc-refresh' );
		var original = button ? button.textContent : '';

		if ( button ) {
			button.disabled = true;
			button.textContent = cfg.i18n.loading;
		}

		var data = new FormData();
		data.append( 'action', 'dc_social_preview' );
		data.append( 'nonce', cfg.nonce );
		data.append( 'product', cfg.product );
		data.append( 'title', text( 'dc-soc-title' ) );
		data.append( 'intro', text( 'dc-soc-intro' ) );
		data.append( 'cta', text( 'dc-soc-cta' ) );
		data.append( 'hashtags', text( 'dc-soc-tags' ) );
		data.append( 'hide_price', checked( 'dc-soc-hideprice' ) );

		fetch( cfg.ajax, {
			method: 'POST',
			credentials: 'same-origin',
			body: data
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( payload ) {
				if ( payload && payload.success && payload.data.captions ) {
					Object.keys( payload.data.captions ).forEach( function ( net ) {
						var area = root.querySelector( '.dc-soc__text[data-net="' + net + '"]' );

						if ( area ) {
							area.value = payload.data.captions[ net ];
						}
					} );
				}
			} )
			.catch( function () {} )
			.then( function () {
				if ( button ) {
					button.disabled = false;
					button.textContent = original;
				}
			} );
	}

	function flash( button ) {
		var original = button.textContent;

		button.textContent = cfg.i18n.copied;
		button.classList.add( 'is-copied' );

		window.setTimeout( function () {
			button.textContent = original;
			button.classList.remove( 'is-copied' );
		}, 1500 );
	}

	function copy( net, button ) {
		var area = root.querySelector( '.dc-soc__text[data-net="' + net + '"]' );

		if ( ! area ) {
			return;
		}

		var value = area.value;

		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( value ).then(
				function () {
					flash( button );
				},
				function () {
					area.focus();
					area.select();
					flash( button );
				}
			);

			return;
		}

		area.focus();
		area.select();

		try {
			document.execCommand( 'copy' );
		} catch ( e ) {}

		flash( button );
	}

	var refreshButton = document.getElementById( 'dc-soc-refresh' );

	if ( refreshButton ) {
		refreshButton.addEventListener( 'click', refresh );
	}

	root.querySelectorAll( '.dc-soc__copy' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			copy( button.getAttribute( 'data-net' ), button );
		} );
	} );
} )();