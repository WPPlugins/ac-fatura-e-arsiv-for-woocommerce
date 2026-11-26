/*
 * KankAI panel on the AC Fatura screens (same look and rules as in the Shopify app). The chat goes to the AC Fatura
 * service through WordPress (admin-ajax). The SMS code is never put in the chat: a message that looks like a code is
 * not sent, and the code is typed into the sign card's own field, which posts only to the signing step.
 */
( function () {
	'use strict';
	var cfg = window.acfaturaKankai;
	if ( ! cfg || ! document.body ) {
		return;
	}
	var KEY = 'acf-kankai-chat';
	var MAX = 500;
	var CODE_IN_CHAT = 'SMS kodunu buraya yazmayın; ben görmemeliyim. Kodu imza kartındaki "SMS kodu" alanına kendiniz girin.';
	var NOTE = 'KankAI faturayı kendisi imzalamaz: imza kartını hazırlar, SMS\'i siz istersiniz, kodu karttaki alana siz girersiniz. Müşteri bilgisi görmez, sohbet kaydedilmez. Günde 30 mesaj.';
	var EXAMPLES = [ 'Faturaları imzalat', 'Bu ay kaç fatura kestim?', 'Faturası kesilmeyen siparişler hangileri?' ];
	var LABELS = { '/app': 'Faturalar', '/app/settings': 'Ayarlar', '/app/plans': 'Paketler', '/app/help': 'Yardım' };

	// Same rule as the service's looksLikeCode (app/lib/ai/kankai-rules.ts).
	function codeLike( s, min ) {
		return s.length >= ( min || 6 ) && /^[A-Za-z0-9]{1,8}$/.test( s ) && /\d/.test( s );
	}
	function looksLikeCode( text ) {
		var bare = text.trim().replace( /^(?:sms)?\s*(?:kod(?:u|um)?)?\s*[:=]?\s*/i, '' ).replace( /[\s-]/g, '' );
		if ( codeLike( bare ) ) {
			return true;
		}
		var re = /kod(?:u|um)?\s*[:=]?\s*([A-Za-z0-9]{4,8})\b/gi;
		var m;
		while ( ( m = re.exec( text ) ) ) {
			if ( codeLike( m[ 1 ], 4 ) ) {
				return true;
			}
		}
		return false;
	}

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			if ( 'text' === k ) {
				node.textContent = attrs[ k ];
			} else if ( 'on' === k.slice( 0, 2 ) ) {
				node.addEventListener( k.slice( 2 ), attrs[ k ] );
			} else if ( false !== attrs[ k ] && null != attrs[ k ] ) {
				node.setAttribute( k, true === attrs[ k ] ? '' : attrs[ k ] );
			}
		} );
		( children || [] ).forEach( function ( c ) {
			if ( c ) {
				node.appendChild( 'string' === typeof c ? document.createTextNode( c ) : c );
			}
		} );
		return node;
	}

	function pageUrl( path ) {
		var m = /^\/app\/orders\/(\d+)$/.exec( path || '' );
		if ( m ) {
			return cfg.pages.order.replace( '__ID__', m[ 1 ] );
		}
		return cfg.pages[ path ] || null;
	}

	function call( body ) {
		var data = new FormData();
		data.append( 'action', 'acfatura_kankai' );
		data.append( 'nonce', cfg.nonce );
		data.append( 'payload', JSON.stringify( body ) );
		return fetch( cfg.ajax, { method: 'POST', body: data, credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.catch( function () {
				return { ok: false, message: 'AC Fatura servisine ulaşılamadı. Biraz sonra yeniden deneyin.', text: 'AC Fatura servisine ulaşılamadı. Biraz sonra yeniden deneyin.' };
			} );
	}

	var lines = [];
	try {
		lines = JSON.parse( sessionStorage.getItem( KEY ) || '[]' );
	} catch ( e ) {
		lines = [];
	}
	function save() {
		try {
			// Cards are not kept: a reloaded card would be stale; a waiting signature comes back from the service.
			sessionStorage.setItem( KEY, JSON.stringify( lines.slice( -20 ).map( function ( l ) {
				return { role: l.role, text: l.text, link: l.link || null, failed: !! l.failed };
			} ) ) );
		} catch ( e ) {}
	}

	var root = el( 'div', { class: 'kk-root' } );
	document.body.appendChild( root );
	var left = null;
	var busy = false;
	var panel = null;
	var parts = {};

	// Where the robot was dropped: 0..1 of the free width and height, so it fits every screen. Kept in this browser.
	// It stays under WordPress's admin bar (46px on phones) and inside the window.
	var SPOT = 'acf-kankai-yer';
	var spot = null;
	try {
		spot = JSON.parse( localStorage.getItem( SPOT ) || 'null' );
	} catch ( e ) {}
	if ( ! spot || ! isFinite( spot.x ) || ! isFinite( spot.y ) ) {
		spot = null;
	}
	function within( n, low, high ) {
		return Math.min( high, Math.max( low, n ) );
	}
	function area( bot ) {
		return {
			w: Math.max( 0, document.documentElement.clientWidth - bot.offsetWidth - 16 ),
			h: Math.max( 0, window.innerHeight - bot.offsetHeight - 54 - 16 ),
		};
	}
	function put( left, top ) {
		root.style.left = left + 'px';
		root.style.top = top + 'px';
		root.style.right = 'auto';
		root.style.bottom = 'auto';
	}
	function place() {
		var bot = root.querySelector( '.kk-bot' );
		root.classList.toggle( 'kk-left', !! spot && spot.x < 0.5 );
		if ( ! bot || ! spot ) {
			root.removeAttribute( 'style' );
			return;
		}
		var a = area( bot );
		put( 8 + within( spot.x, 0, 1 ) * a.w, 54 + within( spot.y, 0, 1 ) * a.h );
	}
	window.addEventListener( 'resize', place );
	// Press, drag, drop: a press that moves more than 8px moves the robot; a shorter one is a click and opens the chat.
	function draggable( bot ) {
		var press = null;
		// When the last drag ended. A browser may send no click after a drag, so a later click or key is never swallowed.
		var droppedAt = 0;
		bot.addEventListener( 'pointerdown', function ( e ) {
			if ( 0 !== e.button || ! e.isPrimary ) {
				return;
			}
			droppedAt = 0;
			var r = bot.getBoundingClientRect();
			press = { id: e.pointerId, px: e.clientX, py: e.clientY, left: r.left, top: r.top, moved: false };
			bot.setPointerCapture( e.pointerId );
		} );
		function move( e ) {
			if ( ! press || press.id !== e.pointerId ) {
				return;
			}
			var dx = e.clientX - press.px;
			var dy = e.clientY - press.py;
			if ( ! press.moved && Math.sqrt( dx * dx + dy * dy ) < 8 ) {
				return;
			}
			press.moved = true;
			bot.classList.add( 'kk-drag' );
			var a = area( bot );
			put( within( press.left + dx, 8, 8 + a.w ), within( press.top + dy, 54, 54 + a.h ) );
		}
		bot.addEventListener( 'pointermove', move );
		function end() {
			var moved = press && press.moved;
			press = null;
			bot.classList.remove( 'kk-drag' );
			if ( ! moved ) {
				return;
			}
			droppedAt = Date.now();
			var a = area( bot );
			var r = bot.getBoundingClientRect();
			spot = { x: a.w ? within( ( r.left - 8 ) / a.w, 0, 1 ) : 1, y: a.h ? within( ( r.top - 54 ) / a.h, 0, 1 ) : 1 };
			try {
				localStorage.setItem( SPOT, JSON.stringify( spot ) );
			} catch ( e ) {}
			place();
		}
		// The release is a move too: a quick flick may end without one.
		bot.addEventListener( 'pointerup', function ( e ) {
			move( e );
			end();
		} );
		bot.addEventListener( 'pointercancel', end );
		// A long press on a phone would open the browser's image menu and end the drag.
		bot.addEventListener( 'contextmenu', function ( e ) {
			e.preventDefault();
		} );
		bot.addEventListener( 'click', function () {
			if ( Date.now() - droppedAt > 400 ) {
				open();
			}
		} );
	}

	function robot() {
		root.innerHTML = '';
		root.appendChild(
			el( 'button', { type: 'button', class: 'kk-bot', 'aria-label': 'KankAI\'yi aç: fatura yardımcınız', title: 'KankAI: fatura yardımcınız. Basılı tutup sürükleyerek taşıyabilirsiniz.' }, [
				el( 'img', { class: 'kk-media kk-anim', src: cfg.img.idle, alt: '', draggable: 'false' } ),
				el( 'img', { class: 'kk-media kk-still', src: cfg.img.idleStill, alt: '', draggable: 'false' } ),
			] )
		);
		panel = null;
		draggable( root.querySelector( '.kk-bot' ) );
		place();
	}

	function close() {
		document.removeEventListener( 'keydown', onKey );
		robot();
		// The keyboard stays where the panel was opened.
		var bot = root.querySelector( '.kk-bot' );
		if ( bot ) {
			bot.focus();
		}
	}
	function onKey( e ) {
		if ( 'Escape' === e.key ) {
			close();
		}
	}

	function open() {
		root.innerHTML = '';
		root.removeAttribute( 'style' );
		parts.head = el( 'img', { src: cfg.img.idleStill, width: '44', height: '44', alt: '' } );
		parts.top = el( 'div' );
		parts.lines = el( 'div', { class: 'kk-lines' } );
		// Only a new answer is read out, not the whole chat each time it is drawn.
		parts.live = el( 'p', { class: 'screen-reader-text', 'aria-live': 'polite' } );
		parts.box = el( 'textarea', { rows: '2', maxlength: String( MAX ), placeholder: 'Faturalarınız hakkında yazın', 'aria-label': 'KankAI\'ye mesaj' } );
		parts.send = el( 'button', { type: 'submit', text: 'Gönder' } );
		parts.note = el( 'p', { class: 'kk-note' } );
		parts.box.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key && ! e.shiftKey ) {
				e.preventDefault();
				ask( parts.box.value );
			}
		} );
		parts.box.addEventListener( 'input', paint );
		panel = el( 'section', { class: 'kk-panel', role: 'dialog', 'aria-label': 'KankAI' }, [
			el( 'div', { class: 'kk-panel-head' }, [
				parts.head,
				el( 'div', {}, [ el( 'b', { text: 'KankAI' } ), el( 'small', { text: 'Fatura yardımcınız' } ) ] ),
				el( 'button', { type: 'button', class: 'kk-x', 'aria-label': 'Kapat', text: '×', onclick: close } ),
			] ),
			parts.top,
			parts.lines,
			parts.live,
			el( 'form', { class: 'kk-form', onsubmit: function ( e ) {
				e.preventDefault();
				ask( parts.box.value );
			} }, [ parts.box, parts.send ] ),
			parts.note,
		] );
		root.appendChild( panel );
		document.addEventListener( 'keydown', onKey );
		paint();
		parts.box.focus();
		call( { op: 'state' } ).then( function ( r ) {
			if ( ! panel ) {
				return;
			}
			if ( ! r.ok || ! r.on ) {
				parts.top.innerHTML = '';
				parts.top.appendChild( el( 'p', { class: 'kk-line kk-assistant kk-failed', text: r.message || 'KankAI şu anda kapalı.' } ) );
				return;
			}
			left = r.left;
			parts.top.innerHTML = '';
			if ( r.pending && ! lines.some( function ( l ) {
				return l.cards && l.cards.length;
			} ) ) {
				parts.top.appendChild( card( r.pending ) );
			}
			paint();
		} );
	}

	function paint() {
		if ( ! panel ) {
			return;
		}
		var list = parts.lines;
		list.innerHTML = '';
		if ( ! lines.length ) {
			list.appendChild( el( 'p', { class: 'kk-hello', text: 'Merhaba! Faturalarınızla ilgili sorun ya da imzalatmak istediklerinizi söyleyin.' } ) );
			list.appendChild( el( 'div', { class: 'kk-examples' }, EXAMPLES.map( function ( q ) {
				return el( 'button', { type: 'button', text: q, disabled: busy || 0 === left, onclick: function () {
					ask( q );
				} } );
			} ) ) );
		}
		lines.forEach( function ( l ) {
			var url = l.link ? pageUrl( l.link ) : null;
			var box = el( 'div', { class: 'kk-line kk-' + l.role + ( l.failed ? ' kk-failed' : '' ) }, [ el( 'p', { text: l.text } ) ] );
			if ( url ) {
				box.appendChild( el( 'a', { href: url, text: ( LABELS[ l.link ] || 'Siparişi aç' ) + ' →' } ) );
			}
			( l.cardNodes || [] ).forEach( function ( n ) {
				box.appendChild( n );
			} );
			list.appendChild( box );
		} );
		if ( busy ) {
			list.appendChild( el( 'div', { class: 'kk-line kk-assistant kk-typing', text: 'KankAI düşünüyor…' } ) );
		}
		parts.head.src = busy ? cfg.img.busy : cfg.img.idleStill;
		parts.box.disabled = 0 === left;
		parts.box.placeholder = 0 === left ? 'Bugünkü mesaj hakkınız doldu' : 'Faturalarınız hakkında yazın';
		parts.send.disabled = busy || ! parts.box.value.trim() || 0 === left;
		parts.note.innerHTML = '';
		parts.note.appendChild( document.createTextNode( NOTE + ( null != left ? ' Bugün kalan: ' + left + '.' : '' ) + ' ' ) );
		if ( lines.length && ! busy ) {
			parts.note.appendChild( el( 'button', { type: 'button', class: 'kk-clear', text: 'Sohbeti sil', onclick: function () {
				lines = [];
				save();
				paint();
			} } ) );
		}
		var last = list.lastElementChild;
		if ( last && last.scrollIntoView ) {
			last.scrollIntoView( { block: 'nearest' } );
		}
	}

	function ask( q ) {
		var question = ( q || '' ).trim().slice( 0, MAX );
		if ( ! question || busy || 0 === left ) {
			return;
		}
		parts.box.value = '';
		if ( looksLikeCode( question ) ) {
			// Not sent and not shown back: the code stays out of the chat.
			lines.push( { role: 'assistant', text: CODE_IN_CHAT, failed: true } );
			save();
			paint();
			return;
		}
		var history = lines.filter( function ( l ) {
			return ! l.failed;
		} ).map( function ( l ) {
			return { role: l.role, text: l.text };
		} );
		history.push( { role: 'user', text: question } );
		lines.push( { role: 'user', text: question } );
		busy = true;
		save();
		paint();
		call( { op: 'chat', messages: history } ).then( function ( r ) {
			busy = false;
			if ( 'number' === typeof r.left ) {
				left = r.left;
			}
			var line = { role: 'assistant', text: r.text || r.message || 'Şu an cevap veremedim.', link: r.link || null, failed: ! r.ok };
			if ( r.cards && r.cards.length ) {
				line.cards = r.cards;
				line.cardNodes = r.cards.slice( 0, 1 ).map( card );
			}
			lines.push( line );
			save();
			paint();
			if ( panel ) {
				parts.live.textContent = line.text;
			}
		} );
	}

	var SHOWN = 5;

	/* The sign card: the orders, then "SMS iste", then the code field. The code goes only to op "sign". */
	function card( c ) {
		var node = el( 'section', { class: 'kk-card', 'aria-label': 'İmza kartı' } );
		var state = { card: c, msg: null, bad: false, skipped: [], done: null, doing: null, all: false };
		var code = el( 'input', { id: 'kk-code-' + c.id, autocomplete: 'one-time-code', inputmode: 'text', maxlength: '8', spellcheck: 'false' } );
		code.addEventListener( 'input', function () {
			code.value = code.value.replace( /\s/g, '' ).slice( 0, 8 );
			sign.disabled = !! state.doing || ! code.value;
		} );
		var sign = el( 'button', { type: 'submit', class: 'kk-apply', text: 'İmzala', disabled: true } );

		function act( op, extra ) {
			state.doing = op;
			draw();
			var body = { op: op };
			Object.keys( extra || {} ).forEach( function ( k ) {
				body[ k ] = extra[ k ];
			} );
			call( body ).then( function ( r ) {
				state.doing = null;
				state.msg = r.message || '';
				state.bad = ! r.ok;
				state.skipped = r.skipped || [];
				if ( r.ok && r.card ) {
					state.card = r.card;
				}
				if ( r.ok && r.done ) {
					state.done = r.message;
					code.value = '';
					// The invoice list behind the panel shows the new status.
					setTimeout( function () {
						window.location.reload();
					}, 2500 );
				}
				draw();
			} );
		}

		function draw() {
			var cc = state.card;
			var expired = 'ready' === cc.stage && cc.expiresAt && new Date( cc.expiresAt ).getTime() < Date.now();
			var busyNow = !! state.doing;
			node.innerHTML = '';
			node.appendChild( el( 'span', { class: 'kk-card-kind', text: 'code' === cc.stage ? 'SMS kodu bekleniyor' : 'İmza kartı' } ) );
			node.appendChild( el( 'b', { text: cc.orders.length + ' fatura' + ( cc.sum ? ' · ' + cc.sum : '' ) } ) );
			var shown = state.all ? cc.orders : cc.orders.slice( 0, SHOWN );
			node.appendChild( el( 'ul', { class: 'kk-orders' }, shown.map( function ( o ) {
				var url = pageUrl( o.link );
				return el( 'li', {}, [ url ? el( 'a', { href: url, text: o.name } ) : o.name, el( 'span', { text: o.total } ) ] );
			} ) ) );
			if ( cc.orders.length > SHOWN && ! state.all ) {
				node.appendChild( el( 'button', { type: 'button', class: 'kk-clear', text: ( cc.orders.length - SHOWN ) + ' sipariş daha göster', onclick: function () {
					state.all = true;
					draw();
				} } ) );
			}
			if ( cc.left > 0 && 'ready' === cc.stage ) {
				node.appendChild( el( 'p', { class: 'kk-card-note', text: cc.left + ' hazır sipariş daha var; bir seferde en fazla bu kadar imzalanır.' } ) );
			}
			if ( state.done ) {
				node.appendChild( el( 'p', { class: 'kk-card-result', role: 'status', text: state.done } ) );
				return;
			}
			if ( state.msg ) {
				node.appendChild( el( 'p', { class: 'kk-card-result' + ( state.bad ? ' kk-card-bad' : '' ), role: state.bad ? 'alert' : 'status', text: state.msg } ) );
			}
			if ( state.skipped.length ) {
				node.appendChild( el( 'ul', { class: 'kk-skipped' }, state.skipped.map( function ( s ) {
					return el( 'li', { text: s.orderName + ': ' + s.reason } );
				} ) ) );
			}
			if ( 'ready' === cc.stage ) {
				node.appendChild( el( 'div', { class: 'kk-card-actions' }, [
					el( 'button', { type: 'button', class: 'kk-apply', disabled: busyNow || expired, text: 'sms' === state.doing ? 'İsteniyor…' : 'SMS iste', onclick: function () {
						act( 'sms', { card: cc.id, ids: cc.orders.map( function ( o ) {
							return o.id;
						} ) } );
					} } ),
					el( 'button', { type: 'button', disabled: busyNow, text: 'Vazgeç', onclick: function () {
						node.remove();
					} } ),
				] ) );
				node.appendChild( el( 'small', { class: 'kk-card-foot', text: expired ? 'Kartın süresi doldu. KankAI\'den yeniden isteyin.' : 'SMS iste\'ye basınca GİB\'de taslaklar oluşur ve telefonunuza kod gelir. Kart 15 dakika geçerlidir.' } ) );
				return;
			}
			sign.textContent = 'sign' === state.doing ? 'İmzalanıyor…' : 'İmzala';
			sign.disabled = busyNow || ! code.value;
			node.appendChild( el( 'form', { class: 'kk-code', onsubmit: function ( e ) {
				e.preventDefault();
				if ( code.value ) {
					act( 'sign', { code: code.value } );
				}
			} }, [
				el( 'label', { for: 'kk-code-' + cc.id, text: 'SMS kodu' + ( cc.phoneMasked ? ' (GİB, ' + cc.phoneMasked + ' numarasına gönderdi)' : '' ) } ),
				code,
				el( 'small', { class: 'kk-card-foot', text: 'Kodu girince faturalar imzalanır ve geri alınamaz. Kodu yalnızca bu alana girin; KankAI kodu görmez.' } ),
				el( 'div', { class: 'kk-card-actions' }, [
					sign,
					el( 'button', { type: 'button', disabled: busyNow, text: 'resend' === state.doing ? 'Gönderiliyor…' : 'Kodu yeniden gönder', onclick: function () {
						act( 'resend' );
					} } ),
				] ),
				el( 'button', { type: 'button', class: 'kk-clear', disabled: busyNow, text: 'İmzalamaktan vazgeç', onclick: function () {
					// eslint-disable-next-line no-alert
					if ( window.confirm( 'İmzalamaktan vazgeçilsin mi? GİB\'deki taslaklar silinir.' ) ) {
						act( 'abort' );
					}
				} } ),
			] ) );
		}
		draw();
		return node;
	}

	robot();
}() );
