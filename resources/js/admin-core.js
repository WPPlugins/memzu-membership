/**
 * Memzu admin — UI kit shared by the app and the builder.
 */
( function ( w ) {
	'use strict';

	var A = w.MEMZU_ADMIN || {};
	var M = w.Motion || null;
	var I18N = w.wp && w.wp.i18n ? w.wp.i18n : { __: function ( s ) { return s; }, sprintf: function ( s ) { return s; }, _n: function ( a, b, n ) { return n === 1 ? a : b; } };
	var __ = I18N.__;
	var reduce = w.matchMedia && w.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var ANIM = !! ( M && A.motion !== false && ! reduce );
	var EASE = [ 0.22, 1, 0.36, 1 ];
	var SPRING = { type: 'spring', stiffness: 420, damping: 34 };

	/* ------------------------------------------------------------------
	 * Icons (static markup only)
	 * ------------------------------------------------------------------ */
	var ICONS = {
		logo: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="m16 11 2 2 4-4"/>',
		home: '<path d="m3 11 9-7 9 7"/><path d="M5 10v10h14V10"/>',
		users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"/>',
		user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		inbox: '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5h13L22 12v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-6z"/>',
		crown: '<path d="m3 8 4 4 5-7 5 7 4-4-2 11H5z"/>',
		card: '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
		tag: '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
		page: '<path d="M14 3H6.5A2.5 2.5 0 0 0 4 5.5v13A2.5 2.5 0 0 0 6.5 21h11a2.5 2.5 0 0 0 2.5-2.5V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
		form: '<rect x="4" y="3" width="16" height="18" rx="2.5"/><path d="M8 8h8M8 12h8M8 16h5"/>',
		lock: '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		cog: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
		search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		plus: '<path d="M12 5v14M5 12h14"/>',
		x: '<path d="M18 6 6 18M6 6l12 12"/>',
		check: '<path d="M20 6 9 17l-5-5"/>',
		chevron: '<path d="m9 18 6-6-6-6"/>',
		chevronDown: '<path d="m6 9 6 6 6-6"/>',
		arrowLeft: '<path d="M19 12H5M12 19l-7-7 7-7"/>',
		arrowRight: '<path d="M5 12h14M12 5l7 7-7 7"/>',
		arrowUp: '<path d="M12 19V5M5 12l7-7 7 7"/>',
		arrowDown: '<path d="M12 5v14M19 12l-7 7-7-7"/>',
		external: '<path d="M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
		more: '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
		trash: '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
		copy: '<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h8"/>',
		pen: '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
		download: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
		upload: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
		eye: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		eyeoff: '<path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/>',
		bolt: '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>',
		sparkle: '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 16v5M16.5 18.5h5"/>',
		trend: '<path d="m22 7-8.5 8.5-5-5L2 17"/><path d="M16 7h6v6"/>',
		dollar: '<path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
		repeat: '<path d="m17 2 4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14M7 22l-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/>',
		clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
		shield: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
		key: '<circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 9.8-9.8M16 7l3 3M18.5 4.5l2 2"/>',
		bank: '<path d="M3 10h18L12 4zM5 10v8M9 10v8M15 10v8M19 10v8M3 21h18"/>',
		globe: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
		palette: '<path d="M12 3a9 9 0 1 0 0 18c1.1 0 2-.9 2-2 0-.5-.2-1-.5-1.3-.3-.4-.5-.8-.5-1.2 0-1.1.9-2 2-2h2.3A4.7 4.7 0 0 0 21 9.8C21 6 17 3 12 3z"/><circle cx="7.5" cy="11" r="1.2"/><circle cx="10" cy="7" r="1.2"/><circle cx="14.5" cy="7" r="1.2"/>',
		layers: '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 17 10 5 10-5M2 12l10 5 10-5"/>',
		desktop: '<rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
		tablet: '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M11 18h2"/>',
		mobile: '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
		undo: '<path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>',
		redo: '<path d="m15 14 5-5-5-5"/><path d="M20 9H9a5 5 0 0 0 0 10h3"/>',
		grip: '<circle cx="9" cy="6" r="1.2"/><circle cx="15" cy="6" r="1.2"/><circle cx="9" cy="12" r="1.2"/><circle cx="15" cy="12" r="1.2"/><circle cx="9" cy="18" r="1.2"/><circle cx="15" cy="18" r="1.2"/>',
		filter: '<path d="M3 5h18l-7 8v6l-4 2v-8z"/>',
		refresh: '<path d="M3 12a9 9 0 0 1 15.5-6.3L21 8M21 3v5h-5M21 12a9 9 0 0 1-15.5 6.3L3 16M3 21v-5h5"/>',
		at: '<circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/>',
		lockcheck: '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/><path d="m9.5 16 1.8 1.8 3.2-3.3"/>',
		idcard: '<rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2.5"/><path d="M14 10h5M14 14h4"/>',
		text: '<path d="M4 6h16M4 12h10M4 18h13"/>',
		camera: '<path d="M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/><circle cx="12" cy="13.5" r="3.5"/>',
		type: '<path d="M4 7V5h16v2M9 19h6M12 5v14"/>',
		hash: '<path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/>',
		phone: '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
		link: '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
		chevrons: '<path d="m7 15 5 5 5-5M7 9l5-5 5 5"/>',
		radio: '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.5" fill="currentColor"/>',
		checks: '<path d="m3 7 2 2 4-4M3 17l2 2 4-4M13 6h8M13 12h8M13 18h8"/>',
		checkbox: '<rect x="3" y="3" width="18" height="18" rx="4"/><path d="m8 12 3 3 5-6"/>',
		grid: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
		star: '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
		ticket: '<path d="M3 9a3 3 0 0 0 0 6v3a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-3a3 3 0 0 1 0-6V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1z"/><path d="M14 5v14" stroke-dasharray="2 2"/>',
		puzzle: '<path d="M19.4 14.4c-.6 0-1 .4-1 1v3.1a1 1 0 0 1-1 1h-3a1.5 1.5 0 1 0-3 0h-3a1 1 0 0 1-1-1v-3a1.5 1.5 0 1 1 0-3v-3a1 1 0 0 1 1-1h3a1.5 1.5 0 1 1 3 0h3a1 1 0 0 1 1 1v3.1c0 .5.4 1 1 1a1.5 1.5 0 0 1 0 2.8z"/>',
		heading: '<path d="M6 4v16M18 4v16M6 12h12"/>',
		align: '<path d="M4 6h16M4 10h12M4 14h16M4 18h9"/>',
		minus: '<path d="M4 12h16"/>',
		steps: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><path d="M10 6.5h4a3 3 0 0 1 3 3V14"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
		branch: '<circle cx="6" cy="6" r="2.5"/><circle cx="6" cy="18" r="2.5"/><circle cx="18" cy="8" r="2.5"/><path d="M6 8.5v7M18 10.5a6 6 0 0 1-6 6H8.5"/>',
		activity: '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
		wand: '<path d="m15 4 5 5L9 20H4v-5z"/><path d="M20 2v4M18 4h4"/>',
		play: '<path d="m7 4 13 8-13 8z"/>',
		cursor: '<path d="m4 4 7 17 2.5-7.5L21 11z"/>',
		alert: '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>',
		info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
		logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
		receipt: '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
		note: '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
		command: '<path d="M18 3a3 3 0 0 0-3 3v12a3 3 0 1 0 3-3H6a3 3 0 1 0 3 3V6a3 3 0 1 0-3 3h12a3 3 0 0 0 0-6z"/>',
	};

	function icon( name, cls ) {
		return '<svg class="ai' + ( cls ? ' ' + cls : '' ) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ( ICONS[ name ] || ICONS.sparkle ) + '</svg>';
	}

	/* ------------------------------------------------------------------
	 * DOM
	 * ------------------------------------------------------------------ */
	/**
	 * Builds an element. props: class, text, html (static markup only), attrs, style, on, value, checked …
	 */
	function h( tag, props, children ) {
		var el = document.createElement( tag );
		props = props || {};
		Object.keys( props ).forEach( function ( k ) {
			var v = props[ k ];
			if ( v === undefined || v === null || v === false ) {
				return;
			}
			if ( k === 'class' ) {
				el.className = v;
			} else if ( k === 'text' ) {
				el.textContent = v;
			} else if ( k === 'html' ) {
				el.innerHTML = v;
			} else if ( k === 'style' && typeof v === 'object' ) {
				Object.keys( v ).forEach( function ( s ) {
					if ( s.indexOf( '--' ) === 0 ) {
						el.style.setProperty( s, v[ s ] );
					} else {
						el.style[ s ] = v[ s ];
					}
				} );
			} else if ( k === 'on' ) {
				Object.keys( v ).forEach( function ( ev ) {
					el.addEventListener( ev, v[ ev ] );
				} );
			} else if ( k === 'attrs' ) {
				Object.keys( v ).forEach( function ( a ) {
					if ( v[ a ] !== false && v[ a ] !== null && v[ a ] !== undefined ) {
						el.setAttribute( a, v[ a ] === true ? '' : v[ a ] );
					}
				} );
			} else if ( k === 'value' || k === 'checked' || k === 'disabled' || k === 'hidden' || k === 'type' || k === 'placeholder' || k === 'name' || k === 'id' || k === 'href' || k === 'src' || k === 'title' || k === 'min' || k === 'max' || k === 'step' || k === 'rows' || k === 'target' || k === 'alt' || k === 'htmlFor' ) {
				el[ k ] = v;
			} else {
				el.setAttribute( k, v );
			}
		} );
		append( el, children );
		return el;
	}
	function append( el, children ) {
		if ( children === undefined || children === null || children === false ) {
			return el;
		}
		( Array.isArray( children ) ? children : [ children ] ).forEach( function ( c ) {
			if ( c === null || c === undefined || c === false ) {
				return;
			}
			if ( Array.isArray( c ) ) {
				append( el, c );
			} else {
				el.appendChild( typeof c === 'string' || typeof c === 'number' ? document.createTextNode( String( c ) ) : c );
			}
		} );
		return el;
	}
	function ico( name, cls ) {
		var span = document.createElement( 'span' );
		span.style.display = 'contents';
		span.innerHTML = icon( name, cls );
		return span.firstChild;
	}
	function $( sel, ctx ) {
		return ( ctx || document ).querySelector( sel );
	}
	function $$( sel, ctx ) {
		return Array.prototype.slice.call( ( ctx || document ).querySelectorAll( sel ) );
	}
	function clear( el ) {
		while ( el.firstChild ) {
			el.removeChild( el.firstChild );
		}
		return el;
	}

	/* ------------------------------------------------------------------
	 * Motion helpers
	 * ------------------------------------------------------------------ */
	function anim( el, kf, opts ) {
		if ( ! ANIM || ! el || ( Array.isArray( el ) && ! el.length ) ) {
			return Promise.resolve();
		}
		try {
			return M.animate( el, kf, opts || { duration: 0.35, ease: EASE } );
		} catch ( e ) {
			return Promise.resolve();
		}
	}
	function stagger( s, opts ) {
		return ANIM && M.stagger ? M.stagger( s, opts ) : 0;
	}
	function enter( nodes, opts ) {
		opts = opts || {};
		return anim( nodes, { opacity: [ 0, 1 ], y: [ opts.y || 12, 0 ] }, { duration: opts.duration || 0.45, delay: stagger( opts.stagger || 0.035, { startDelay: opts.delay || 0 } ), ease: EASE } );
	}
	function countUp( el, to, fmt ) {
		fmt = fmt || function ( v ) {
			return Math.round( v ).toLocaleString();
		};
		if ( ! ANIM ) {
			el.textContent = fmt( to );
			return;
		}
		M.animate( 0, to, {
			duration: 1.1,
			ease: EASE,
			onUpdate: function ( v ) {
				el.textContent = fmt( v );
			},
		} );
	}
	/** Moves a pill element behind the active child of a container. */
	function pill( pillEl, target, instant ) {
		if ( ! pillEl || ! target ) {
			return;
		}
		var x = target.offsetLeft;
		var y = target.offsetTop;
		var wd = target.offsetWidth;
		var ht = target.offsetHeight;
		if ( instant || ! ANIM || ! pillEl._placed ) {
			pillEl.style.transform = 'translate(' + x + 'px,' + y + 'px)';
			pillEl.style.width = wd + 'px';
			pillEl.style.height = ht + 'px';
			pillEl._placed = true;
			return;
		}
		M.animate( pillEl, { x: x, y: y, width: wd + 'px', height: ht + 'px' }, { type: 'spring', stiffness: 520, damping: 40 } );
	}

	/* ------------------------------------------------------------------
	 * API
	 * ------------------------------------------------------------------ */
	function api( method, path, body ) {
		var opts = {
			method: method,
			headers: { 'X-WP-Nonce': A.nonce, Accept: 'application/json' },
			credentials: 'same-origin',
		};
		if ( body !== undefined ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( body );
		}
		var url = A.rest + path;
		return fetch( url, opts ).then( function ( res ) {
			return res.json().catch( function () {
				return {};
			} ).then( function ( json ) {
				if ( ! res.ok ) {
					var err = new Error( ( json && json.message ) || __( 'Something went wrong. Please try again.', 'memzu-membership' ) );
					err.status = res.status;
					throw err;
				}
				return json;
			} );
		} );
	}
	function qs( obj ) {
		var parts = [];
		Object.keys( obj || {} ).forEach( function ( k ) {
			if ( obj[ k ] !== '' && obj[ k ] !== undefined && obj[ k ] !== null && obj[ k ] !== 0 ) {
				parts.push( encodeURIComponent( k ) + '=' + encodeURIComponent( obj[ k ] ) );
			}
		} );
		return parts.length ? ( A.rest.indexOf( '?' ) > -1 ? '&' : '?' ) + parts.join( '&' ) : '';
	}

	/* ------------------------------------------------------------------
	 * Toasts
	 * ------------------------------------------------------------------ */
	var toastHost = null;
	function toast( msg, type ) {
		if ( ! toastHost ) {
			toastHost = h( 'div', { class: 'mza-toasts mz-admin', attrs: { 'aria-live': 'polite' } } );
			toastHost.style.minHeight = '0';
			toastHost.style.background = 'transparent';
			document.body.appendChild( toastHost );
		}
		var t = h( 'div', { class: 'mza-toast' + ( type === 'error' ? ' mza-toast--error' : '' ), attrs: { role: 'status' } }, [
			h( 'i', { html: icon( type === 'error' ? 'x' : 'check' ) } ),
			h( 'span', { text: msg } ),
		] );
		toastHost.appendChild( t );
		anim( t, { opacity: [ 0, 1 ], y: [ 20, 0 ], scale: [ 0.92, 1 ] }, SPRING );
		setTimeout( function () {
			anim( t, { opacity: 0, x: 30 }, { duration: 0.25 } ).then( function () {
				t.remove();
			} );
			if ( ! ANIM ) {
				t.remove();
			}
		}, type === 'error' ? 5200 : 3000 );
	}
	function fail( err ) {
		toast( ( err && err.message ) || __( 'Something went wrong. Please try again.', 'memzu-membership' ), 'error' );
	}

	/* ------------------------------------------------------------------
	 * Overlays
	 * ------------------------------------------------------------------ */
	var openLayers = [];
	function trapEsc( e ) {
		if ( e.key === 'Escape' && openLayers.length ) {
			var top = openLayers[ openLayers.length - 1 ];
			if ( top && top.close ) {
				e.preventDefault();
				top.close();
			}
		}
	}
	document.addEventListener( 'keydown', trapEsc );

	function overlay( onClick ) {
		var o = h( 'div', { class: 'mza-overlay', on: { click: onClick } } );
		document.body.appendChild( o );
		anim( o, { opacity: [ 0, 1 ] }, { duration: 0.2 } );
		return o;
	}
	function themed( el ) {
		// Overlays live on <body>; carry the app tokens with them.
		el.classList.add( 'mz-admin' );
		el.style.minHeight = '0';
		return el;
	}

	/**
	 * Modal. opts: title, text, body (Node), actions [{label, kind, onClick(close, btn)}], width.
	 */
	function modal( opts ) {
		var layer = {};
		var bg = overlay( function () {
			layer.close();
		} );
		var foot = h( 'div', { class: 'mza-modal__foot' } );
		var box = themed(
			h( 'div', { class: 'mza-modal', attrs: { role: 'dialog', 'aria-modal': 'true', 'aria-label': opts.title || '' } }, [
				h( 'div', { class: 'mza-modal__head' }, [
					h( 'div', {}, [ h( 'h3', { text: opts.title || '' } ), opts.text ? h( 'p', { text: opts.text } ) : null ] ),
					h( 'button', { class: 'mza-iconbtn', type: 'button', attrs: { 'aria-label': __( 'Close', 'memzu-membership' ) }, html: icon( 'x' ), on: { click: function () {
						layer.close();
					} } } ),
				] ),
				opts.body ? h( 'div', { class: 'mza-modal__body' }, opts.body ) : null,
				foot,
			] )
		);
		box.style.background = '#fff';
		if ( opts.width ) {
			box.style.width = 'min(' + opts.width + 'px, calc(100vw - 32px))';
		}
		( opts.actions || [ { label: __( 'Close', 'memzu-membership' ) } ] ).forEach( function ( a ) {
			var b = h( 'button', { class: 'mza-btn' + ( a.kind ? ' mza-btn--' + a.kind : '' ), type: 'button', text: a.label } );
			b.addEventListener( 'click', function () {
				if ( a.onClick ) {
					var r = a.onClick( layer.close, b );
					if ( r === false ) {
						return;
					}
					if ( r && r.then ) {
						return;
					}
				}
				if ( ! a.keepOpen ) {
					layer.close();
				}
			} );
			foot.appendChild( b );
		} );
		document.body.appendChild( box );
		anim( box, { opacity: [ 0, 1 ], scale: [ 0.95, 1 ], y: [ 12, 0 ] }, { type: 'spring', stiffness: 460, damping: 32 } );
		var first = box.querySelector( 'input,select,textarea' );
		setTimeout( function () {
			( first || foot.lastChild ).focus();
		}, 40 );
		layer.close = function () {
			openLayers = openLayers.filter( function ( l ) {
				return l !== layer;
			} );
			anim( box, { opacity: 0, scale: 0.97, y: 6 }, { duration: 0.16 } ).then( function () {
				box.remove();
			} );
			anim( bg, { opacity: 0 }, { duration: 0.18 } ).then( function () {
				bg.remove();
			} );
			if ( ! ANIM ) {
				box.remove();
				bg.remove();
			}
			if ( opts.onClose ) {
				opts.onClose();
			}
		};
		layer.el = box;
		openLayers.push( layer );
		return layer;
	}

	function confirmBox( title, text, opts ) {
		opts = opts || {};
		return new Promise( function ( resolve ) {
			var answered = false;
			modal( {
				title: title,
				text: text,
				width: 440,
				onClose: function () {
					if ( ! answered ) {
						resolve( false );
					}
				},
				actions: [
					{ label: __( 'Cancel', 'memzu-membership' ) },
					{
						label: opts.confirm || __( 'Confirm', 'memzu-membership' ),
						kind: opts.danger ? 'danger-solid' : 'primary',
						onClick: function () {
							answered = true;
							resolve( true );
						},
					},
				],
			} );
		} );
	}

	/**
	 * Right-side drawer. opts: title, body, foot (Node[]), width, onClose.
	 */
	function drawer( opts ) {
		var layer = {};
		var bg = overlay( function () {
			layer.close();
		} );
		var bodyEl = h( 'div', { class: 'mza-drawer__body' }, opts.body );
		var titleEl = h( 'h3', { text: opts.title || '' } );
		var footEl = opts.foot ? h( 'div', { class: 'mza-drawer__foot' }, opts.foot ) : null;
		var box = themed(
			h( 'aside', { class: 'mza-drawer', attrs: { role: 'dialog', 'aria-modal': 'true' }, style: { '--dw': ( opts.width || 560 ) + 'px' } }, [
				h( 'div', { class: 'mza-drawer__head' }, [
					h( 'div', { class: 'mza-row' }, [ opts.headLeft || null, titleEl ] ),
					h( 'div', { class: 'mza-row' }, [
						opts.headRight || null,
						h( 'button', { class: 'mza-iconbtn', type: 'button', attrs: { 'aria-label': __( 'Close', 'memzu-membership' ) }, html: icon( 'x' ), on: { click: function () {
							layer.close();
						} } } ),
					] ),
				] ),
				bodyEl,
				footEl,
			] )
		);
		box.style.background = '#fff';
		document.body.appendChild( box );
		anim( box, { x: [ 60, 0 ], opacity: [ 0, 1 ] }, { type: 'spring', stiffness: 380, damping: 36 } );
		layer.close = function () {
			openLayers = openLayers.filter( function ( l ) {
				return l !== layer;
			} );
			anim( box, { x: 50, opacity: 0 }, { duration: 0.2 } ).then( function () {
				box.remove();
			} );
			anim( bg, { opacity: 0 }, { duration: 0.2 } ).then( function () {
				bg.remove();
			} );
			if ( ! ANIM ) {
				box.remove();
				bg.remove();
			}
			if ( opts.onClose ) {
				opts.onClose();
			}
		};
		layer.body = bodyEl;
		layer.el = box;
		layer.setTitle = function ( t ) {
			titleEl.textContent = t;
		};
		layer.setFoot = function ( nodes ) {
			if ( footEl ) {
				clear( footEl );
				append( footEl, nodes );
			}
		};
		openLayers.push( layer );
		return layer;
	}

	/* ------------------------------------------------------------------
	 * Form controls
	 * ------------------------------------------------------------------ */
	function field( label, control, help ) {
		var id = 'mza-' + Math.random().toString( 36 ).slice( 2, 8 );
		if ( control && control.tagName && /INPUT|SELECT|TEXTAREA/.test( control.tagName ) && ! control.id ) {
			control.id = id;
		}
		return h( 'div', { class: 'mza-field' }, [
			label ? h( 'label', { text: label, htmlFor: control && control.id ? control.id : undefined } ) : null,
			control,
			help ? h( 'span', { class: 'mza-help', text: help } ) : null,
		] );
	}
	function input( value, onInput, opts ) {
		opts = opts || {};
		var el = h( 'input', { class: 'mza-input', type: opts.type || 'text', value: value === undefined || value === null ? '' : value, placeholder: opts.placeholder || '', min: opts.min, max: opts.max, step: opts.step } );
		el.addEventListener( 'input', function () {
			onInput( opts.type === 'number' ? ( el.value === '' ? '' : parseFloat( el.value ) ) : el.value );
		} );
		return el;
	}
	function textarea( value, onInput, opts ) {
		opts = opts || {};
		var el = h( 'textarea', { class: 'mza-textarea' + ( opts.code ? ' mza-textarea--code' : '' ), rows: opts.rows || 4, placeholder: opts.placeholder || '' } );
		el.value = value || '';
		el.addEventListener( 'input', function () {
			onInput( el.value );
		} );
		return el;
	}
	function select( value, options, onChange ) {
		var el = h( 'select', { class: 'mza-select' } );
		options.forEach( function ( o ) {
			var opt = h( 'option', { value: String( o.value ), text: o.label } );
			if ( String( o.value ) === String( value ) ) {
				opt.selected = true;
			}
			el.appendChild( opt );
		} );
		el.addEventListener( 'change', function () {
			onChange( el.value );
		} );
		return el;
	}
	function toggle( label, value, onChange, help ) {
		var inputEl = h( 'input', { type: 'checkbox', checked: !! value } );
		inputEl.addEventListener( 'change', function () {
			onChange( inputEl.checked );
		} );
		return h( 'label', { class: 'mza-toggle' }, [
			h( 'span', { class: 'mza-toggle__text' }, [ h( 'strong', { text: label } ), help ? h( 'span', { text: help } ) : null ] ),
			h( 'span', { class: 'mza-switch' }, [ inputEl, h( 'i' ) ] ),
		] );
	}
	function segmented( value, options, onChange, block ) {
		var wrap = h( 'div', { class: 'mza-seg' + ( block ? ' mza-seg--block' : '' ), attrs: { role: 'radiogroup' } } );
		var p = h( 'span', { class: 'mza-seg__pill', attrs: { 'aria-hidden': 'true' } } );
		wrap.appendChild( p );
		var buttons = options.map( function ( o ) {
			var b = h( 'button', { type: 'button', attrs: { role: 'radio', 'aria-checked': String( o.value ) === String( value ) ? 'true' : 'false', title: o.title || '' }, class: String( o.value ) === String( value ) ? 'is-active' : '' } );
			if ( o.icon ) {
				b.appendChild( ico( o.icon, 'ai-sm' ) );
			}
			if ( o.label ) {
				b.appendChild( document.createTextNode( o.label ) );
			}
			b.addEventListener( 'click', function () {
				buttons.forEach( function ( x ) {
					x.classList.toggle( 'is-active', x === b );
					x.setAttribute( 'aria-checked', x === b ? 'true' : 'false' );
				} );
				pill( p, b );
				onChange( o.value );
			} );
			wrap.appendChild( b );
			return b;
		} );
		requestAnimationFrame( function () {
			pill( p, wrap.querySelector( '.is-active' ) || buttons[ 0 ], true );
		} );
		// Re-measure once fonts or layout settle.
		setTimeout( function () {
			pill( p, wrap.querySelector( '.is-active' ) || buttons[ 0 ], true );
		}, 250 );
		return wrap;
	}
	function multi( values, options, onChange ) {
		values = ( values || [] ).map( String );
		var wrap = h( 'div', { class: 'mza-multi' } );
		options.forEach( function ( o ) {
			var on = values.indexOf( String( o.value ) ) > -1;
			var b = h( 'button', { type: 'button', class: on ? 'is-on' : '', text: o.label, attrs: { 'aria-pressed': on ? 'true' : 'false' }, style: o.color ? { '--pc': o.color } : null } );
			b.addEventListener( 'click', function () {
				var idx = values.indexOf( String( o.value ) );
				if ( idx > -1 ) {
					values.splice( idx, 1 );
				} else {
					values.push( String( o.value ) );
				}
				b.classList.toggle( 'is-on', idx === -1 );
				b.setAttribute( 'aria-pressed', idx === -1 ? 'true' : 'false' );
				anim( b, { scale: [ 0.92, 1 ] }, SPRING );
				onChange( values.slice() );
			} );
			wrap.appendChild( b );
		} );
		return wrap;
	}
	var SWATCHES = [ '#4f46e5', '#7c3aed', '#db2777', '#e11d48', '#ea580c', '#d97706', '#16a34a', '#059669', '#0891b2', '#0284c7', '#0f172a' ];
	function color( value, onChange ) {
		var picker = h( 'input', { type: 'color', value: value || '#4f46e5' } );
		var wrap = h( 'div', { class: 'mza-color' } );
		var sw = h( 'div', { class: 'mza-swatches' } );
		function mark() {
			$$( '.mza-swatch', sw ).forEach( function ( s ) {
				s.classList.toggle( 'is-active', s.dataset.c.toLowerCase() === picker.value.toLowerCase() );
			} );
		}
		SWATCHES.forEach( function ( c ) {
			var b = h( 'button', { type: 'button', class: 'mza-swatch', style: { background: c }, attrs: { 'data-c': c, 'aria-label': c } } );
			b.addEventListener( 'click', function () {
				picker.value = c;
				mark();
				onChange( c );
			} );
			sw.appendChild( b );
		} );
		picker.addEventListener( 'input', function () {
			mark();
			onChange( picker.value );
		} );
		wrap.appendChild( picker );
		wrap.appendChild( sw );
		mark();
		return wrap;
	}
	function range( value, min, max, step, unit, onInput ) {
		var out = h( 'output', { text: value + ( unit || '' ) } );
		var r = h( 'input', { type: 'range', min: min, max: max, step: step || 1, value: value } );
		r.addEventListener( 'input', function () {
			out.textContent = r.value + ( unit || '' );
			onInput( parseFloat( r.value ) );
		} );
		return h( 'div', { class: 'mza-range' }, [ r, out ] );
	}
	function btn( label, opts ) {
		opts = opts || {};
		var b = h( 'button', { type: 'button', class: 'mza-btn' + ( opts.kind ? ' mza-btn--' + opts.kind : '' ) + ( opts.size ? ' mza-btn--' + opts.size : '' ), title: opts.title || '' } );
		if ( opts.icon ) {
			b.appendChild( ico( opts.icon, 'ai-sm' ) );
		}
		if ( label ) {
			b.appendChild( document.createTextNode( label ) );
		}
		if ( opts.onClick ) {
			b.addEventListener( 'click', opts.onClick );
		}
		return b;
	}
	function iconBtn( name, label, onClick ) {
		return h( 'button', { type: 'button', class: 'mza-iconbtn', html: icon( name ), title: label, attrs: { 'aria-label': label }, on: { click: onClick } } );
	}
	function loading( b, on ) {
		if ( b ) {
			b.classList.toggle( 'is-loading', on );
			b.disabled = on;
		}
	}

	/* ------------------------------------------------------------------
	 * Data display
	 * ------------------------------------------------------------------ */
	var STATUS = {
		approved: [ 'green', __( 'Approved', 'memzu-membership' ) ],
		pending: [ 'amber', __( 'Pending', 'memzu-membership' ) ],
		unverified: [ 'blue', __( 'Unconfirmed', 'memzu-membership' ) ],
		rejected: [ 'red', __( 'Rejected', 'memzu-membership' ) ],
		suspended: [ 'red', __( 'Suspended', 'memzu-membership' ) ],
		active: [ 'green', __( 'Active', 'memzu-membership' ) ],
		cancelled: [ 'amber', __( 'Cancelled', 'memzu-membership' ) ],
		expired: [ 'red', __( 'Expired', 'memzu-membership' ) ],
		completed: [ 'green', __( 'Paid', 'memzu-membership' ) ],
		failed: [ 'red', __( 'Failed', 'memzu-membership' ) ],
		refunded: [ 'violet', __( 'Refunded', 'memzu-membership' ) ],
	};
	function chip( status, label ) {
		var s = STATUS[ status ] || [ '', status ];
		return h( 'span', { class: 'mza-chip' + ( s[ 0 ] ? ' mza-chip--' + s[ 0 ] : '' ), text: label || s[ 1 ] } );
	}
	function planTag( plan ) {
		return h( 'span', { class: 'mza-plan-tag', style: { '--pc': plan.color || '#4f46e5' }, text: plan.name } );
	}
	function avatar( src, size ) {
		return h( 'img', { class: 'mza-avatar' + ( size ? ' mza-avatar--' + size : '' ), src: src || '', alt: '', attrs: { loading: 'lazy' } } );
	}
	function empty( iconName, title, text, action ) {
		return h( 'div', { class: 'mza-empty' }, [
			h( 'div', { class: 'mza-empty__art', html: icon( iconName ) } ),
			h( 'h3', { text: title } ),
			text ? h( 'p', { text: text } ) : null,
			action || null,
		] );
	}
	function skeleton( rows, height ) {
		var wrap = h( 'div', { class: 'mza-stack', style: { padding: '16px' } } );
		for ( var i = 0; i < ( rows || 4 ); i++ ) {
			wrap.appendChild( h( 'div', { class: 'mza-skel', style: { height: ( height || 18 ) + 'px', width: 60 + ( ( i * 37 ) % 40 ) + '%' } } ) );
		}
		return wrap;
	}
	function money( v ) {
		var n = Number( v ) || 0;
		var dec = [ 'JPY', 'KRW', 'VND' ].indexOf( A.currency ) > -1 ? 0 : 2;
		return ( A.symbol || '$' ) + n.toLocaleString( undefined, { minimumFractionDigits: n % 1 ? dec : 0, maximumFractionDigits: dec } );
	}
	function ago( iso ) {
		if ( ! iso ) {
			return '—';
		}
		var d = new Date( iso );
		var s = ( Date.now() - d.getTime() ) / 1000;
		var rtf = w.Intl && Intl.RelativeTimeFormat ? new Intl.RelativeTimeFormat( undefined, { numeric: 'auto' } ) : null;
		var units = [ [ 60, 'second' ], [ 60, 'minute' ], [ 24, 'hour' ], [ 7, 'day' ], [ 4.35, 'week' ], [ 12, 'month' ], [ Infinity, 'year' ] ];
		var val = s;
		for ( var i = 0; i < units.length; i++ ) {
			if ( Math.abs( val ) < units[ i ][ 0 ] ) {
				return rtf ? rtf.format( -Math.round( val ), units[ i ][ 1 ] ) : d.toLocaleDateString();
			}
			val /= units[ i ][ 0 ];
		}
		return d.toLocaleDateString();
	}
	function date( iso, withTime ) {
		if ( ! iso ) {
			return '—';
		}
		var d = new Date( iso );
		return withTime ? d.toLocaleString( undefined, { dateStyle: 'medium', timeStyle: 'short' } ) : d.toLocaleDateString( undefined, { dateStyle: 'medium' } );
	}
	function copy( text ) {
		if ( navigator.clipboard ) {
			navigator.clipboard.writeText( text ).then( function () {
				toast( __( 'Copied to clipboard', 'memzu-membership' ) );
			} );
		}
	}
	function download( filename, content, type ) {
		var blob = new Blob( [ content ], { type: type || 'text/csv;charset=utf-8' } );
		var a = h( 'a', { href: URL.createObjectURL( blob ) } );
		a.download = filename;
		document.body.appendChild( a );
		a.click();
		setTimeout( function () {
			URL.revokeObjectURL( a.href );
			a.remove();
		}, 100 );
	}
	function csv( rows ) {
		return rows.map( function ( r ) {
			return r.map( function ( c ) {
				var s = String( c === null || c === undefined ? '' : c );
				// Neutralise spreadsheet formulas.
				if ( /^[=+\-@]/.test( s ) ) {
					s = "'" + s;
				}
				return /[",\n]/.test( s ) ? '"' + s.replace( /"/g, '""' ) + '"' : s;
			} ).join( ',' );
		} ).join( '\n' );
	}
	function parseCsv( text ) {
		var rows = [];
		var row = [];
		var cur = '';
		var q = false;
		for ( var i = 0; i < text.length; i++ ) {
			var c = text[ i ];
			if ( q ) {
				if ( c === '"' && text[ i + 1 ] === '"' ) {
					cur += '"';
					i++;
				} else if ( c === '"' ) {
					q = false;
				} else {
					cur += c;
				}
			} else if ( c === '"' ) {
				q = true;
			} else if ( c === ',' ) {
				row.push( cur );
				cur = '';
			} else if ( c === '\n' || c === '\r' ) {
				if ( c === '\r' && text[ i + 1 ] === '\n' ) {
					i++;
				}
				row.push( cur );
				rows.push( row );
				row = [];
				cur = '';
			} else {
				cur += c;
			}
		}
		if ( cur || row.length ) {
			row.push( cur );
			rows.push( row );
		}
		return rows.filter( function ( r ) {
			return r.join( '' ).trim() !== '';
		} );
	}

	/* ------------------------------------------------------------------
	 * Charts (SVG)
	 * ------------------------------------------------------------------ */
	function svgEl( tag, attrs ) {
		var el = document.createElementNS( 'http://www.w3.org/2000/svg', tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			el.setAttribute( k, attrs[ k ] );
		} );
		return el;
	}
	function smooth( pts ) {
		if ( pts.length < 2 ) {
			return pts.length ? 'M' + pts[ 0 ][ 0 ] + ',' + pts[ 0 ][ 1 ] : '';
		}
		var d = 'M' + pts[ 0 ][ 0 ] + ',' + pts[ 0 ][ 1 ];
		for ( var i = 0; i < pts.length - 1; i++ ) {
			var p0 = pts[ i - 1 ] || pts[ i ];
			var p1 = pts[ i ];
			var p2 = pts[ i + 1 ];
			var p3 = pts[ i + 2 ] || p2;
			var c1x = p1[ 0 ] + ( p2[ 0 ] - p0[ 0 ] ) / 6;
			var lo = Math.min( p1[ 1 ], p2[ 1 ] );
			var hi = Math.max( p1[ 1 ], p2[ 1 ] );
			var c1y = Math.max( lo, Math.min( hi, p1[ 1 ] + ( p2[ 1 ] - p0[ 1 ] ) / 6 ) );
			var c2x = p2[ 0 ] - ( p3[ 0 ] - p1[ 0 ] ) / 6;
			var c2y = Math.max( lo, Math.min( hi, p2[ 1 ] - ( p3[ 1 ] - p1[ 1 ] ) / 6 ) );
			d += ' C' + c1x.toFixed( 1 ) + ',' + c1y.toFixed( 1 ) + ' ' + c2x.toFixed( 1 ) + ',' + c2y.toFixed( 1 ) + ' ' + p2[ 0 ].toFixed( 1 ) + ',' + p2[ 1 ].toFixed( 1 );
		}
		return d;
	}
	/**
	 * Area chart with two series (left axis + right axis), hover crosshair and tooltip.
	 * series: [{ key, label, color, values[], fmt }], labels: []
	 */
	function areaChart( host, series, labels ) {
		clear( host );
		var W = host.clientWidth || 700;
		var H = host.clientHeight || 260;
		var pad = { l: 8, r: 8, t: 14, b: 26 };
		var svg = svgEl( 'svg', { viewBox: '0 0 ' + W + ' ' + H, preserveAspectRatio: 'none' } );
		var defs = svgEl( 'defs' );
		svg.appendChild( defs );
		var n = labels.length;
		var x = function ( i ) {
			return pad.l + ( i / Math.max( 1, n - 1 ) ) * ( W - pad.l - pad.r );
		};
		var grid = svgEl( 'g', { class: 'mza-chart__grid' } );
		for ( var g = 0; g < 4; g++ ) {
			var gy = pad.t + ( g / 3 ) * ( H - pad.t - pad.b );
			grid.appendChild( svgEl( 'line', { x1: pad.l, x2: W - pad.r, y1: gy, y2: gy } ) );
		}
		svg.appendChild( grid );
		var axis = svgEl( 'g', { class: 'mza-chart__axis' } );
		[ 0, Math.floor( ( n - 1 ) / 2 ), n - 1 ].forEach( function ( i, k ) {
			var t = svgEl( 'text', { x: x( i ), y: H - 6, 'text-anchor': k === 0 ? 'start' : k === 2 ? 'end' : 'middle' } );
			t.textContent = labels[ i ] || '';
			axis.appendChild( t );
		} );
		svg.appendChild( axis );

		var paths = [];
		series.forEach( function ( s, si ) {
			var max = Math.max.apply( null, s.values.concat( [ 1 ] ) ) * 1.15;
			var pts = s.values.map( function ( v, i ) {
				return [ x( i ), pad.t + ( 1 - v / max ) * ( H - pad.t - pad.b ) ];
			} );
			s._pts = pts;
			var gid = 'mzg' + si + Math.random().toString( 36 ).slice( 2, 6 );
			var grad = svgEl( 'linearGradient', { id: gid, x1: 0, x2: 0, y1: 0, y2: 1 } );
			grad.appendChild( svgEl( 'stop', { offset: '0%', 'stop-color': s.color, 'stop-opacity': si === 0 ? 0.22 : 0.1 } ) );
			grad.appendChild( svgEl( 'stop', { offset: '100%', 'stop-color': s.color, 'stop-opacity': 0 } ) );
			defs.appendChild( grad );
			var line = smooth( pts );
			var area = svgEl( 'path', { d: line + ' L' + x( n - 1 ) + ',' + ( H - pad.b ) + ' L' + x( 0 ) + ',' + ( H - pad.b ) + ' Z', fill: 'url(#' + gid + ')' } );
			var stroke = svgEl( 'path', { d: line, fill: 'none', stroke: s.color, 'stroke-width': si === 0 ? 2.4 : 1.8, 'stroke-linecap': 'round', 'stroke-dasharray': si === 0 ? '' : '5 5', 'vector-effect': 'non-scaling-stroke' } );
			svg.appendChild( area );
			svg.appendChild( stroke );
			paths.push( { area: area, stroke: stroke } );
		} );

		var cross = svgEl( 'line', { y1: pad.t, y2: H - pad.b, stroke: '#cbd5e1', 'stroke-dasharray': '3 3', opacity: 0 } );
		svg.appendChild( cross );
		var dots = series.map( function ( s ) {
			var c = svgEl( 'circle', { r: 4.5, fill: '#fff', stroke: s.color, 'stroke-width': 2.5, opacity: 0 } );
			svg.appendChild( c );
			return c;
		} );
		host.appendChild( svg );
		var tip = h( 'div', { class: 'mza-chart__tip', hidden: true } );
		host.appendChild( tip );

		// Draw-in.
		if ( ANIM ) {
			paths.forEach( function ( p, i ) {
				var len = p.stroke.getTotalLength ? p.stroke.getTotalLength() : 1000;
				if ( ! series[ i ].values.some( Boolean ) ) {
					return;
				}
				if ( i === 0 ) {
					p.stroke.style.strokeDasharray = len;
					M.animate( p.stroke, { strokeDashoffset: [ len, 0 ] }, { duration: 1.4, ease: EASE, delay: 0.1 } ).then( function () {
						p.stroke.style.strokeDasharray = '';
					} );
				}
				M.animate( p.area, { opacity: [ 0, 1 ] }, { duration: 1, delay: 0.4 } );
			} );
		}

		svg.addEventListener( 'pointermove', function ( e ) {
			var r = svg.getBoundingClientRect();
			var px = ( ( e.clientX - r.left ) / r.width ) * W;
			var i = Math.max( 0, Math.min( n - 1, Math.round( ( ( px - pad.l ) / ( W - pad.l - pad.r ) ) * ( n - 1 ) ) ) );
			cross.setAttribute( 'x1', x( i ) );
			cross.setAttribute( 'x2', x( i ) );
			cross.setAttribute( 'opacity', 1 );
			dots.forEach( function ( d, si ) {
				d.setAttribute( 'cx', series[ si ]._pts[ i ][ 0 ] );
				d.setAttribute( 'cy', series[ si ]._pts[ i ][ 1 ] );
				d.setAttribute( 'opacity', 1 );
			} );
			clear( tip );
			tip.appendChild( h( 'strong', { text: labels[ i ] } ) );
			series.forEach( function ( s ) {
				tip.appendChild( h( 'span', {}, [ h( 'i', { style: { background: s.color } } ), s.label + ': ' + ( s.fmt ? s.fmt( s.values[ i ] ) : s.values[ i ] ) ] ) );
			} );
			tip.hidden = false;
			tip.style.left = ( x( i ) / W ) * r.width + 'px';
			tip.style.top = ( Math.min.apply( null, series.map( function ( s ) {
				return s._pts[ i ][ 1 ];
			} ) ) / H ) * r.height - 12 + 'px';
		} );
		svg.addEventListener( 'pointerleave', function () {
			tip.hidden = true;
			cross.setAttribute( 'opacity', 0 );
			dots.forEach( function ( d ) {
				d.setAttribute( 'opacity', 0 );
			} );
		} );
	}
	function sparkline( values, colorHex ) {
		var W = 120;
		var H = 46;
		var max = Math.max.apply( null, values.concat( [ 1 ] ) );
		var pts = values.map( function ( v, i ) {
			return [ ( i / Math.max( 1, values.length - 1 ) ) * W, H - 4 - ( v / max ) * ( H - 10 ) ];
		} );
		var svg = svgEl( 'svg', { viewBox: '0 0 ' + W + ' ' + H, preserveAspectRatio: 'none', class: 'mza-kpi__spark' } );
		var id = 'sp' + Math.random().toString( 36 ).slice( 2, 7 );
		var defs = svgEl( 'defs' );
		var g = svgEl( 'linearGradient', { id: id, x1: 0, x2: 0, y1: 0, y2: 1 } );
		g.appendChild( svgEl( 'stop', { offset: '0%', 'stop-color': colorHex, 'stop-opacity': 0.25 } ) );
		g.appendChild( svgEl( 'stop', { offset: '100%', 'stop-color': colorHex, 'stop-opacity': 0 } ) );
		defs.appendChild( g );
		svg.appendChild( defs );
		var line = smooth( pts );
		svg.appendChild( svgEl( 'path', { d: line + ' L' + W + ',' + H + ' L0,' + H + ' Z', fill: 'url(#' + id + ')' } ) );
		var stroke = svgEl( 'path', { d: line, fill: 'none', stroke: colorHex, 'stroke-width': 1.8, 'vector-effect': 'non-scaling-stroke' } );
		svg.appendChild( stroke );
		if ( ANIM ) {
			setTimeout( function () {
				var len = stroke.getTotalLength();
				stroke.style.strokeDasharray = len;
				M.animate( stroke, { strokeDashoffset: [ len, 0 ] }, { duration: 1.2, ease: EASE } );
			}, 50 );
		}
		return svg;
	}
	function ring( pct, size ) {
		var r = 21;
		var c = 2 * Math.PI * r;
		var bar = svgEl( 'circle', { class: 'mza-ring__bar', cx: 26, cy: 26, r: r, 'stroke-dasharray': c, 'stroke-dashoffset': c } );
		var svg = svgEl( 'svg', { viewBox: '0 0 52 52' } );
		svg.appendChild( svgEl( 'circle', { class: 'mza-ring__track', cx: 26, cy: 26, r: r } ) );
		svg.appendChild( bar );
		var label = h( 'b', { text: '0%' } );
		var wrap = h( 'div', { class: 'mza-ring', style: size ? { width: size + 'px', height: size + 'px' } : null }, [ svg, label ] );
		setTimeout( function () {
			if ( ANIM ) {
				M.animate( bar, { strokeDashoffset: [ c, c * ( 1 - pct / 100 ) ] }, { duration: 1.2, ease: EASE } );
			} else {
				bar.setAttribute( 'stroke-dashoffset', c * ( 1 - pct / 100 ) );
			}
			countUp( label, pct, function ( v ) {
				return Math.round( v ) + '%';
			} );
		}, 80 );
		return wrap;
	}

	/*
	 * Filters for add-ons: MZ.addFilter( name, fn ) and MZ.applyFilters( name, value, ...args ).
	 * Add-on scripts load before the screens are drawn.
	 */
	var filters = {};
	function addFilter( name, fn ) {
		( filters[ name ] = filters[ name ] || [] ).push( fn );
	}
	function applyFilters( name, value ) {
		var args = Array.prototype.slice.call( arguments, 2 );
		( filters[ name ] || [] ).forEach( function ( fn ) {
			value = fn.apply( null, [ value ].concat( args ) );
		} );
		return value;
	}

	w.MZ = {
		addFilter: addFilter,
		applyFilters: applyFilters,
		A: A,
		M: M,
		ANIM: ANIM,
		EASE: EASE,
		SPRING: SPRING,
		__: __,
		sprintf: I18N.sprintf,
		_n: I18N._n,
		icon: icon,
		ico: ico,
		h: h,
		append: append,
		$: $,
		$$: $$,
		clear: clear,
		anim: anim,
		stagger: stagger,
		enter: enter,
		countUp: countUp,
		pill: pill,
		api: api,
		qs: qs,
		toast: toast,
		fail: fail,
		modal: modal,
		confirm: confirmBox,
		drawer: drawer,
		field: field,
		input: input,
		textarea: textarea,
		select: select,
		toggle: toggle,
		segmented: segmented,
		multi: multi,
		color: color,
		range: range,
		btn: btn,
		iconBtn: iconBtn,
		loading: loading,
		chip: chip,
		// Status colours and labels; add-ons add their own statuses here.
		STATUS: STATUS,
		planTag: planTag,
		avatar: avatar,
		empty: empty,
		skeleton: skeleton,
		money: money,
		ago: ago,
		date: date,
		copy: copy,
		download: download,
		csv: csv,
		parseCsv: parseCsv,
		areaChart: areaChart,
		sparkline: sparkline,
		ring: ring,
		pages: {},
	};
} )( window );
