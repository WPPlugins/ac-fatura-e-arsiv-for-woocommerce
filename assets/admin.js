/* AC Fatura: shows the last message in place, and selection helpers on the invoice list. No data leaves the page from here. */
( function () {
	'use strict';
	// The message of the last action sits next to the form it belongs to; bring it into view.
	var flash = document.getElementById( 'acfatura-flash' );
	if ( flash && flash.scrollIntoView ) {
		flash.scrollIntoView( { block: 'center' } );
	}
	// Actions that cannot be undone are asked about first, and a form is sent once.
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '[data-acfatura-confirm]' ) : null;
		// eslint-disable-next-line no-alert
		if ( button && ! window.confirm( button.getAttribute( 'data-acfatura-confirm' ) ) ) {
			event.preventDefault();
		}
	} );
	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;
		if ( event.defaultPrevented || ! form.querySelector || ! form.querySelector( 'input[name="action"][value="acfatura"]' ) ) {
			return;
		}
		if ( form.getAttribute( 'data-acfatura-sent' ) ) {
			event.preventDefault();
			return;
		}
		form.setAttribute( 'data-acfatura-sent', '1' );
		form.setAttribute( 'aria-busy', 'true' );
	} );
	// Back to the page with the browser's own button: the forms work again.
	window.addEventListener( 'pageshow', function () {
		Array.prototype.slice.call( document.querySelectorAll( 'form[data-acfatura-sent]' ) ).forEach( function ( form ) {
			form.removeAttribute( 'data-acfatura-sent' );
			form.removeAttribute( 'aria-busy' );
		} );
	} );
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

	// Invoice view on the order page: print the sheet shown in the frame.
	var sheet = document.getElementById( 'acfatura-sheet' );
	var print = document.getElementById( 'acfatura-sheet-print' );
	var content = function ( frame ) {
		try {
			return frame.contentDocument.body.offsetHeight || 0;
		} catch ( e ) {
			return 0;
		}
	};
	if ( sheet ) {
		var tall = function () {
			if ( ! sheet.parentNode.classList.contains( 'is-narrow' ) && content( sheet ) ) {
				sheet.style.height = ( sheet.contentDocument.documentElement.scrollHeight + 4 ) + 'px';
			}
		};
		sheet.addEventListener( 'load', tall );
		tall();
	}
	// On a narrow screen a frame keeps its own width (data-width) and is drawn smaller, so nothing is cut off at the
	// sides. "Yakınlaştır" (the invoice view) shows it at real size, scrolled sideways. Printing is not touched.
	Array.prototype.slice.call( document.querySelectorAll( '.acfatura-fit' ) ).forEach( function ( box ) {
		var frame = box.querySelector( 'iframe' );
		var width = Number( box.getAttribute( 'data-width' ) );
		var toggle = box.previousElementSibling && box.previousElementSibling.classList.contains( 'acfatura-fit-toggle' ) ? box.previousElementSibling : null;
		var zoomed = false;
		var last = '';
		var draw = function () {
			var room = box.clientWidth;
			var narrow = room > 0 && room < width;
			box.classList.toggle( 'is-narrow', narrow );
			box.classList.toggle( 'is-zoomed', narrow && zoomed );
			if ( toggle ) {
				toggle.hidden = ! narrow;
			}
			if ( ! narrow ) {
				if ( last ) {
					last = '';
					frame.removeAttribute( 'style' );
					box.style.height = '';
					if ( tall && frame === sheet ) {
						tall();
					}
				}
				return;
			}
			frame.style.width = width + 'px';
			var height = content( frame );
			if ( ! height ) {
				return;
			}
			var scale = zoomed ? 1 : box.clientWidth / width;
			var now = [ height, scale ].join( ' ' );
			if ( now === last ) {
				return;
			}
			last = now;
			frame.style.height = height + 'px';
			frame.style.transform = zoomed ? 'none' : 'scale(' + scale + ')';
			box.style.height = zoomed ? '' : Math.ceil( height * scale ) + 2 + 'px';
		};
		if ( toggle ) {
			toggle.querySelector( 'button' ).addEventListener( 'click', function ( event ) {
				zoomed = ! zoomed;
				event.currentTarget.textContent = event.currentTarget.getAttribute( zoomed ? 'data-fit' : 'data-zoom' );
				draw();
			} );
		}
		frame.addEventListener( 'load', draw );
		window.addEventListener( 'resize', draw );
		draw();
	} );
	if ( sheet && print ) {
		print.addEventListener( 'click', function () {
			try {
				sheet.contentWindow.focus();
				sheet.contentWindow.print();
			} catch ( e ) {}
		} );
	}

	// Invoice view template in Ayarlar: logo from the media library, palette, reset.
	var logo = document.getElementById( 'acfatura-logo' );
	var logoImg = document.getElementById( 'acfatura-logo-img' );
	var logoNone = document.getElementById( 'acfatura-logo-none' );
	var logoClear = document.getElementById( 'acfatura-logo-clear' );
	var logoHint = document.getElementById( 'acfatura-logo-hint' );
	var setLogo = function ( url ) {
		logo.value = url;
		logoImg.src = url;
		logoImg.hidden = ! url;
		logoNone.hidden = !! url;
		logoClear.hidden = ! url;
	};
	var pick = document.getElementById( 'acfatura-logo-pick' );
	if ( pick && logo ) {
		var frame = null;
		pick.addEventListener( 'click', function () {
			if ( ! window.wp || ! window.wp.media ) {
				return;
			}
			if ( ! frame ) {
				frame = window.wp.media( { title: pick.textContent, library: { type: [ 'image/png', 'image/jpeg', 'image/webp' ] }, multiple: false } );
				frame.on( 'select', function () {
					var file = frame.state().get( 'selection' ).first().toJSON();
					var url = String( file.url || '' );
					if ( 0 !== url.indexOf( 'https://' ) ) {
						logoHint.classList.add( 'acfatura-danger' );
						return;
					}
					logoHint.classList.remove( 'acfatura-danger' );
					setLogo( url );
				} );
			}
			frame.open();
		} );
		logoClear.addEventListener( 'click', function () {
			setLogo( '' );
		} );
	}
	var color = document.getElementById( 'acfatura-color' );
	var colorPick = document.getElementById( 'acfatura-color-pick' );
	var swatches = Array.prototype.slice.call( document.querySelectorAll( '.acfatura-swatch' ) );
	var setColor = function ( value ) {
		color.value = value;
		if ( /^#[0-9a-fA-F]{6}$/.test( value ) ) {
			colorPick.value = value;
		}
		swatches.forEach( function ( s ) {
			s.setAttribute( 'aria-pressed', s.getAttribute( 'data-color' ) === value.toLowerCase() ? 'true' : 'false' );
		} );
	};
	if ( color && colorPick ) {
		swatches.forEach( function ( s ) {
			s.addEventListener( 'click', function () {
				setColor( s.getAttribute( 'data-color' ) );
			} );
		} );
		colorPick.addEventListener( 'input', function () {
			setColor( colorPick.value );
		} );
		color.addEventListener( 'input', function () {
			setColor( color.value );
		} );
	}
	var reset = document.getElementById( 'acfatura-template-reset' );
	if ( reset ) {
		reset.addEventListener( 'click', function () {
			var form = reset.closest( 'form' );
			form.querySelector( '[name="pdf_theme"]' ).value = 'klasik';
			setColor( '#1f2937' );
			form.querySelector( '[name="pdf_footer"]' ).value = reset.getAttribute( 'data-footer' ) || '';
			form.querySelector( '[name="show_return"]' ).checked = true;
			form.querySelector( '[name="show_note"]' ).checked = true;
		} );
	}
} )();

// Help: search the questions (same as the Shopify app's Yardım page).
( function () {
	var box = document.getElementById( 'acfatura-faq-search' );
	if ( ! box ) {
		return;
	}
	var fold = function ( s ) {
		return s.toLocaleLowerCase( 'tr' ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /ı/g, 'i' );
	};
	var items = Array.prototype.slice.call( document.querySelectorAll( '.acfatura-faq-list .acfatura-faq' ) );
	var empty = document.querySelector( '.acfatura-faq-empty' );
	box.addEventListener( 'input', function () {
		var q = fold( box.value.trim() );
		var shown = 0;
		items.forEach( function ( d ) {
			var hit = ! q || fold( d.textContent ).indexOf( q ) !== -1;
			d.hidden = ! hit;
			if ( hit ) {
				shown++;
			}
		} );
		items.forEach( function ( d ) {
			d.open = !! q && ! d.hidden && shown <= 3;
		} );
		if ( empty ) {
			empty.hidden = shown > 0;
		}
	} );
}() );
