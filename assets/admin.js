/* AC Fatura: shows the last message in place, and selection helpers on the invoice list. No data leaves the page from here. */
( function () {
	'use strict';
	// The message of the last action sits next to the form it belongs to; bring it into view.
	var flash = document.getElementById( 'acfatura-flash' );
	if ( flash && flash.scrollIntoView ) {
		flash.scrollIntoView( { block: 'center' } );
	}
	var boxes = function () {
		return Array.prototype.slice.call( document.querySelectorAll( '.acfatura input[name="order_ids[]"]' ) );
	};
	var all = document.getElementById( 'acfatura-all' );
	if ( all ) {
		all.addEventListener( 'change', function () {
			boxes().forEach( function ( box ) {
				box.checked = all.checked;
			} );
		} );
	}
	var ready = document.getElementById( 'acfatura-select-ready' );
	if ( ready ) {
		ready.addEventListener( 'click', function () {
			boxes().forEach( function ( box ) {
				box.checked = 'ready' === box.getAttribute( 'data-status' );
			} );
		} );
	}
	// On a phone the whole block of an order opens its invoice page; links, buttons and the checkbox keep their own action.
	Array.prototype.slice.call( document.querySelectorAll( '.acfatura tr[data-acfatura-href]' ) ).forEach( function ( row ) {
		row.addEventListener( 'click', function ( event ) {
			if ( ! window.matchMedia( '(max-width: 782px)' ).matches || event.target.closest( 'a, button, input, label' ) ) {
				return;
			}
			window.location.href = row.getAttribute( 'data-acfatura-href' );
		} );
	} );
} )();
