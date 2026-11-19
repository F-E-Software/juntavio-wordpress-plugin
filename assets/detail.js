/**
 * Juntavio Events detail page helpers (no dependencies).
 *
 * - [data-jv-map]: replaces the click-to-load placeholder with the map
 *   embed stored in its <template> when "Show map" is pressed.
 * - [data-jv-copy]: copies the event link to the clipboard.
 * - [data-jv-share]: opens the device's share sheet (Web Share API).
 *
 * Buttons that need an API the browser lacks stay hidden.
 */
( function () {
	'use strict';

	function loadMap( container ) {
		const template = container.querySelector( 'template' );
		if ( ! template ) {
			return;
		}
		const embed = document.importNode( template.content, true );
		container.replaceChildren( embed );
		container.removeAttribute( 'data-jv-map' );
		container.classList.add( 'is-loaded' );
		window.dispatchEvent(
			new window.CustomEvent( 'juntavio-events:map-loaded', {
				detail: { container },
			} )
		);
	}

	function init() {
		document.querySelectorAll( '[data-jv-map]' ).forEach( ( container ) => {
			const button = container.querySelector( '[data-jv-map-load]' );
			if ( button ) {
				button.addEventListener( 'click', () => loadMap( container ) );
			}
		} );

		if ( window.navigator.clipboard ) {
			document
				.querySelectorAll( '[data-jv-copy]' )
				.forEach( ( button ) => {
					button.hidden = false;
					button.addEventListener( 'click', () => {
						window.navigator.clipboard
							.writeText( button.getAttribute( 'data-jv-copy' ) )
							.then( () => {
								const label = button.textContent;
								button.textContent =
									button.getAttribute( 'data-done' ) || label;
								window.setTimeout( () => {
									button.textContent = label;
								}, 2000 );
							} );
					} );
				} );
		}

		if ( window.navigator.share ) {
			document
				.querySelectorAll( '[data-jv-share]' )
				.forEach( ( button ) => {
					button.hidden = false;
					button.addEventListener( 'click', () => {
						window.navigator
							.share( {
								title: button.getAttribute( 'data-title' ),
								url: button.getAttribute( 'data-url' ),
							} )
							.catch( () => {} );
					} );
				} );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
