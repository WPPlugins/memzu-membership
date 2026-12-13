/**
 * Memzu admin — app shell: header, animated navigation, hash router and the ⌘K command palette.
 */
( function ( w ) {
	'use strict';

	var MZ = w.MZ;
	var A = MZ.A;
	var h = MZ.h;
	var __ = MZ.__;
	var root = document.getElementById( 'memzu-app' );
	if ( ! root || A.screen !== 'app' ) {
		return;
	}

	// Five areas in the top bar; the screens inside an area show as tabs under it.
	var GROUPS = [
		{ id: 'home', label: __( 'Dashboard', 'memzu-membership' ), icon: 'home', items: [
			{ route: '', label: __( 'Dashboard', 'memzu-membership' ), icon: 'home' },
		] },
		{ id: 'people', label: __( 'Members', 'memzu-membership' ), icon: 'users', items: [
			{ route: 'members', label: __( 'All members', 'memzu-membership' ), icon: 'users' },
			{ route: 'inbox', label: __( 'Action Center', 'memzu-membership' ), icon: 'inbox' },
		] },
		{ id: 'money', label: __( 'Memberships', 'memzu-membership' ), icon: 'crown', items: [
			{ route: 'plans', label: __( 'Plans', 'memzu-membership' ), icon: 'crown' },
			{ route: 'payments', label: __( 'Payments', 'memzu-membership' ), icon: 'card' },
		] },
		{ id: 'site', label: __( 'Forms & Pages', 'memzu-membership' ), icon: 'form', items: [
			{ route: 'forms', label: __( 'Forms', 'memzu-membership' ), icon: 'form' },
			{ route: 'pages', label: __( 'Pages', 'memzu-membership' ), icon: 'page' },
			{ route: 'access', label: __( 'Content access', 'memzu-membership' ), icon: 'lock' },
		] },
		{ id: 'settings', label: __( 'Settings', 'memzu-membership' ), icon: 'cog', items: [
			{ route: 'settings', label: __( 'Settings', 'memzu-membership' ), icon: 'cog' },
			{ route: 'emails', label: __( 'Emails', 'memzu-membership' ), icon: 'mail' },
		] },
	];
	// Add-ons add their own screens to an area: MZ.addFilter( 'nav', fn( groups ) ).
	GROUPS = MZ.applyFilters( 'nav', GROUPS );
	var NAV = [];
	GROUPS.forEach( function ( g ) {
		g.items.forEach( function ( it ) {
			it.group = g;
			NAV.push( it );
		} );
	} );
	function groupOf( key ) {
		if ( key === 'activity' ) {
			return GROUPS[ 0 ];
		}
		var item = NAV.filter( function ( n ) {
			return n.route === key;
		} )[ 0 ];
		return item ? item.group : GROUPS[ 0 ];
	}

	/* ------------------------------------------------------------------
	 * Shell
	 * ------------------------------------------------------------------ */
	MZ.clear( root );
	var navPill = h( 'span', { class: 'mza-nav__pill', attrs: { 'aria-hidden': 'true' } } );
	var nav = h( 'nav', { class: 'mza-nav', attrs: { 'aria-label': __( 'Memzu', 'memzu-membership' ) } }, [ navPill ] );
	var countBadge = h( 'span', { class: 'mza-count', hidden: true } );
	var subCount = h( 'span', { class: 'mza-count', hidden: true } );
	GROUPS.forEach( function ( g ) {
		var a = h( 'a', { href: '#/' + g.items[ 0 ].route, attrs: { 'data-group': g.id } }, [ MZ.ico( g.icon, 'ai-sm' ), h( 'span', { text: g.label } ) ] );
		if ( g.id === 'people' ) {
			a.appendChild( countBadge );
		}
		nav.appendChild( a );
	} );
	var subPill = h( 'span', { class: 'mza-subnav__pill', attrs: { 'aria-hidden': 'true' } } );
	var subInner = h( 'div', { class: 'mza-subnav__inner' } );
	var subnav = h( 'nav', { class: 'mza-subnav', hidden: true, attrs: { 'aria-label': __( 'Section', 'memzu-membership' ) } }, subInner );
	var shownGroup = null;
	function drawSubnav( g, key ) {
		if ( g.items.length < 2 ) {
			subnav.hidden = true;
			shownGroup = g;
			return;
		}
		subnav.hidden = false;
		if ( shownGroup !== g ) {
			shownGroup = g;
			subPill._placed = false;
			MZ.clear( subInner );
			subInner.appendChild( subPill );
			g.items.forEach( function ( it ) {
				var a = h( 'a', { href: '#/' + it.route, attrs: { 'data-route': it.route } }, [ MZ.ico( it.icon, 'ai-sm' ), h( 'span', { text: it.label } ) ] );
				if ( it.route === 'inbox' ) {
					a.appendChild( subCount );
				}
				subInner.appendChild( a );
			} );
			MZ.enter( MZ.$$( 'a', subInner ), { stagger: 0.04, y: -4 } );
		}
		var active = null;
		MZ.$$( 'a', subInner ).forEach( function ( a ) {
			var on = a.dataset.route === key;
			a.classList.toggle( 'is-active', on );
			if ( on ) {
				a.setAttribute( 'aria-current', 'page' );
				active = a;
			} else {
				a.removeAttribute( 'aria-current' );
			}
		} );
		subPill.hidden = ! active;
		if ( active ) {
			requestAnimationFrame( function () {
				MZ.pill( subPill, active );
			} );
		}
	}
	var paletteBtn = h( 'button', { type: 'button', class: 'mza-kbd-btn', attrs: { 'aria-label': __( 'Search and commands', 'memzu-membership' ) } }, [
		MZ.ico( 'search', 'ai-sm' ),
		h( 'span', { text: __( 'Search…', 'memzu-membership' ) } ),
		h( 'span', { class: 'mza-kbd', text: /Mac|iPhone|iPad/.test( navigator.platform ) ? '⌘K' : 'Ctrl K' } ),
	] );
	var head = h( 'header', { class: 'mza-head' }, [
		h( 'a', { class: 'mza-brand', href: '#/' }, [ h( 'span', { class: 'mza-logo', html: MZ.icon( 'logo' ) } ), h( 'span', { text: 'Memzu' } ) ] ),
		nav,
		h( 'div', { class: 'mza-head__right' }, [
			paletteBtn,
			h( 'a', { class: 'mza-iconbtn', href: A.siteUrl, target: '_blank', title: __( 'View site', 'memzu-membership' ), attrs: { rel: 'noopener', 'aria-label': __( 'View site', 'memzu-membership' ) }, html: MZ.icon( 'external' ) } ),
			MZ.avatar( A.user.avatar ),
		] ),
	] );
	var page = h( 'main', { class: 'mza-page', attrs: { tabindex: '-1' } } );
	root.appendChild( head );
	root.appendChild( subnav );
	root.appendChild( page );

	/* ------------------------------------------------------------------
	 * Router
	 * ------------------------------------------------------------------ */
	var cleanup = null;
	var current = null;

	function parse() {
		var hash = ( w.location.hash || '' ).replace( /^#\/?/, '' );
		var parts = hash.split( '/' ).filter( Boolean );
		return { key: parts[ 0 ] || '', params: parts.slice( 1 ), raw: hash };
	}
	function navigate( route, replace ) {
		var target = '#/' + route.replace( /^#?\/?/, '' );
		if ( replace && w.history.replaceState ) {
			w.history.replaceState( null, '', target );
			render();
		} else {
			w.location.hash = target;
		}
	}
	function markNav( key ) {
		var active = null;
		var group = groupOf( key );
		drawSubnav( group, key === 'activity' ? '' : key );
		MZ.$$( 'a[data-group]', nav ).forEach( function ( a ) {
			var on = a.dataset.group === group.id;
			a.classList.toggle( 'is-active', on );
			if ( on ) {
				a.setAttribute( 'aria-current', 'page' );
				active = a;
			} else {
				a.removeAttribute( 'aria-current' );
			}
		} );
		if ( active ) {
			navPill.hidden = false;
			MZ.pill( navPill, active );
			if ( active.scrollIntoView && nav.scrollWidth > nav.clientWidth ) {
				active.scrollIntoView( { block: 'nearest', inline: 'center', behavior: 'smooth' } );
			}
		} else {
			navPill.hidden = true;
		}
		// Keep the WordPress submenu in sync.
		MZ.$$( '#toplevel_page_memzu .wp-submenu li' ).forEach( function ( li ) {
			var link = li.querySelector( 'a' );
			if ( ! link ) {
				return;
			}
			var m = ( link.getAttribute( 'href' ) || '' ).match( /#\/(.*)$/ );
			li.classList.toggle( 'current', !! m && groupOf( m[ 1 ] ) === group );
		} );
	}
	function render() {
		var r = parse();
		var fn = MZ.pages[ r.key ] || MZ.pages[ '' ];
		var sameKey = current && current.key === r.key && fn.keepAlive;
		markNav( r.key );
		if ( sameKey && fn.onParams ) {
			fn.onParams( r.params );
			current = r;
			return;
		}
		if ( typeof cleanup === 'function' ) {
			cleanup();
		}
		cleanup = null;
		current = r;
		MZ.clear( page );
		var label = NAV.filter( function ( n ) {
			return n.route === r.key;
		} )[ 0 ];
		document.title = ( label ? label.label + ' ‹ ' : '' ) + 'Memzu ‹ ' + A.siteName;
		MZ.anim( page, { opacity: [ 0, 1 ], y: [ 8, 0 ] }, { duration: 0.35, ease: MZ.EASE } );
		cleanup = fn( page, r.params, ctx );
		w.scrollTo( { top: 0 } );
	}
	var ctx = {
		navigate: navigate,
		refreshCount: refreshCount,
		openPalette: openPalette,
	};
	MZ.navigate = navigate;
	MZ.refreshCount = refreshCount;

	w.addEventListener( 'hashchange', render );
	w.addEventListener( 'resize', function () {
		var active = nav.querySelector( 'a.is-active' );
		if ( active ) {
			MZ.pill( navPill, active, true );
		}
		var sub = subInner.querySelector( 'a.is-active' );
		if ( sub && ! subnav.hidden ) {
			MZ.pill( subPill, sub, true );
		}
	} );

	function refreshCount() {
		MZ.api( 'GET', '/queue' ).then( function ( items ) {
			var n = items.length;
			countBadge.hidden = ! n;
			subCount.hidden = ! n;
			subCount.textContent = String( n );
			if ( countBadge.textContent !== String( n ) && n ) {
				countBadge.textContent = String( n );
				MZ.anim( countBadge, { scale: [ 0.4, 1.2, 1 ] }, { duration: 0.45 } );
			}
			var wp = document.querySelector( '#toplevel_page_memzu .awaiting-mod .pending-count' );
			if ( wp ) {
				wp.textContent = String( n );
				wp.parentNode.style.display = n ? '' : 'none';
			}
		} ).catch( function () {} );
	}

	/* ------------------------------------------------------------------
	 * Command palette
	 * ------------------------------------------------------------------ */
	var paletteOpen = null;
	function commands() {
		var list = NAV.map( function ( n ) {
			return { group: __( 'Go to', 'memzu-membership' ), title: n.label, icon: n.icon, run: function () {
				navigate( n.route );
			} };
		} );
		list.push(
			{ group: __( 'Create', 'memzu-membership' ), title: __( 'Add a member', 'memzu-membership' ), icon: 'plus', run: function () {
				navigate( 'members/new' );
			} },
			{ group: __( 'Create', 'memzu-membership' ), title: __( 'New plan', 'memzu-membership' ), icon: 'crown', run: function () {
				navigate( 'plans/new' );
			} },
			{ group: __( 'Create', 'memzu-membership' ), title: __( 'New form', 'memzu-membership' ), icon: 'form', run: function () {
				navigate( 'forms/new' );
			} },
			{ group: __( 'Create', 'memzu-membership' ), title: __( 'New access rule', 'memzu-membership' ), icon: 'lock', run: function () {
				navigate( 'access/new' );
			} },
			{ group: __( 'Go to', 'memzu-membership' ), title: __( 'Activity log', 'memzu-membership' ), icon: 'activity', run: function () {
				navigate( 'activity' );
			} },
			{ group: __( 'Settings', 'memzu-membership' ), title: __( 'Payment gateways', 'memzu-membership' ), icon: 'card', run: function () {
				navigate( 'settings/payments' );
			} },
			{ group: __( 'Settings', 'memzu-membership' ), title: __( 'Registration & spam protection', 'memzu-membership' ), icon: 'shield', run: function () {
				navigate( 'settings/registration' );
			} },
			{ group: __( 'Settings', 'memzu-membership' ), title: __( 'Login & security', 'memzu-membership' ), icon: 'key', run: function () {
				navigate( 'settings/login' );
			} },
			{ group: __( 'Settings', 'memzu-membership' ), title: __( 'Pages', 'memzu-membership' ), icon: 'page', run: function () {
				navigate( 'pages' );
			} },
			{ group: __( 'Links', 'memzu-membership' ), title: __( 'Open the pricing page', 'memzu-membership' ), icon: 'external', run: function () {
				w.open( A.pages.plans || A.siteUrl, '_blank', 'noopener' );
			} }
		);
		return MZ.applyFilters( 'palette', list, navigate );
	}
	function openPalette() {
		if ( paletteOpen ) {
			return;
		}
		var layer = {};
		var bg = h( 'div', { class: 'mza-overlay', on: { click: function () {
			close();
		} } } );
		var inputEl = h( 'input', { type: 'text', placeholder: __( 'Search members, plans, invoices or type a command…', 'memzu-membership' ), attrs: { 'aria-label': __( 'Search', 'memzu-membership' ), autocomplete: 'off', spellcheck: 'false' } } );
		var list = h( 'div', { class: 'mza-palette__list', attrs: { role: 'listbox' } } );
		var box = h( 'div', { class: 'mza-palette mz-admin', attrs: { role: 'dialog', 'aria-modal': 'true' } }, [
			h( 'div', { class: 'mza-palette__input' }, [ MZ.ico( 'search' ), inputEl, h( 'span', { class: 'mza-kbd', text: 'esc' } ) ] ),
			list,
			h( 'div', { class: 'mza-palette__foot' }, [ h( 'span', { text: '↑↓ ' + __( 'to move', 'memzu-membership' ) } ), h( 'span', { text: '↵ ' + __( 'to open', 'memzu-membership' ) } ) ] ),
		] );
		box.style.minHeight = '0';
		document.body.appendChild( bg );
		document.body.appendChild( box );
		MZ.anim( bg, { opacity: [ 0, 1 ] }, { duration: 0.18 } );
		MZ.anim( box, { opacity: [ 0, 1 ], scale: [ 0.96, 1 ], y: [ -10, 0 ] }, { type: 'spring', stiffness: 520, damping: 34 } );
		inputEl.focus();
		paletteOpen = layer;

		var items = [];
		var active = 0;
		var seq = 0;
		function draw( results ) {
			MZ.clear( list );
			items = [];
			var group = '';
			results.forEach( function ( r ) {
				if ( r.group !== group ) {
					group = r.group;
					list.appendChild( h( 'div', { class: 'mza-palette__group', text: group } ) );
				}
				var b = h( 'button', { type: 'button', class: 'mza-palette__item', attrs: { role: 'option' } }, [
					r.avatar ? MZ.avatar( r.avatar, 'sm' ) : h( 'span', { class: 'mza-palette__ico', html: MZ.icon( r.icon || 'chevron' ), style: r.color ? { background: r.color, color: '#fff' } : null } ),
					h( 'span', { text: r.title } ),
					r.sub ? h( 'small', { text: r.sub } ) : null,
				] );
				b.addEventListener( 'click', function () {
					close();
					r.run();
				} );
				b.addEventListener( 'mousemove', function () {
					setActive( items.indexOf( b ) );
				} );
				list.appendChild( b );
				items.push( b );
			} );
			if ( ! results.length ) {
				list.appendChild( h( 'div', { class: 'mza-empty', style: { padding: '30px' } }, h( 'p', { text: __( 'Nothing found.', 'memzu-membership' ) } ) ) );
			}
			setActive( 0 );
			MZ.anim( items.slice( 0, 8 ), { opacity: [ 0, 1 ], x: [ -6, 0 ] }, { duration: 0.2, delay: MZ.stagger( 0.015 ) } );
		}
		function setActive( i ) {
			active = Math.max( 0, Math.min( items.length - 1, i ) );
			items.forEach( function ( b, k ) {
				b.classList.toggle( 'is-active', k === active );
				b.setAttribute( 'aria-selected', k === active ? 'true' : 'false' );
			} );
			if ( items[ active ] ) {
				items[ active ].scrollIntoView( { block: 'nearest' } );
			}
		}
		function filter() {
			var q = inputEl.value.trim().toLowerCase();
			var base = commands().filter( function ( c ) {
				return ! q || c.title.toLowerCase().indexOf( q ) > -1 || c.group.toLowerCase().indexOf( q ) > -1;
			} );
			draw( base );
			if ( q.length >= 2 ) {
				var mine = ++seq;
				MZ.api( 'GET', '/search' + MZ.qs( { q: q } ) ).then( function ( res ) {
					if ( mine !== seq ) {
						return;
					}
					var mapped = res.map( function ( r ) {
						var groups = { member: __( 'Members', 'memzu-membership' ), plan: __( 'Plans', 'memzu-membership' ), payment: __( 'Payments', 'memzu-membership' ) };
						return {
							group: groups[ r.type ],
							title: r.title,
							sub: r.sub,
							avatar: r.avatar,
							color: r.color,
							icon: r.type === 'plan' ? 'crown' : 'receipt',
							run: function () {
								if ( r.type === 'member' ) {
									navigate( 'members/' + r.id );
								} else if ( r.type === 'plan' ) {
									navigate( 'plans/' + r.id );
								} else {
									navigate( 'payments/' + r.id );
								}
							},
						};
					} );
					draw( mapped.concat( base ) );
				} ).catch( function () {} );
			}
		}
		var debounced = ( function () {
			var t;
			return function () {
				clearTimeout( t );
				t = setTimeout( filter, 160 );
			};
		} )();
		inputEl.addEventListener( 'input', debounced );
		inputEl.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowDown' ) {
				e.preventDefault();
				setActive( active + 1 );
			} else if ( e.key === 'ArrowUp' ) {
				e.preventDefault();
				setActive( active - 1 );
			} else if ( e.key === 'Enter' ) {
				e.preventDefault();
				if ( items[ active ] ) {
					items[ active ].click();
				}
			} else if ( e.key === 'Escape' ) {
				e.preventDefault();
				close();
			}
		} );
		function close() {
			paletteOpen = null;
			MZ.anim( box, { opacity: 0, scale: 0.97 }, { duration: 0.14 } ).then( function () {
				box.remove();
			} );
			MZ.anim( bg, { opacity: 0 }, { duration: 0.16 } ).then( function () {
				bg.remove();
			} );
			if ( ! MZ.ANIM ) {
				box.remove();
				bg.remove();
			}
		}
		layer.close = close;
		filter();
	}
	paletteBtn.addEventListener( 'click', openPalette );
	document.addEventListener( 'keydown', function ( e ) {
		if ( ( e.metaKey || e.ctrlKey ) && e.key.toLowerCase() === 'k' ) {
			e.preventDefault();
			openPalette();
		}
	} );

	/* ------------------------------------------------------------------
	 * Boot
	 * ------------------------------------------------------------------ */
	MZ.anim( head, { opacity: [ 0, 1 ], y: [ -8, 0 ] }, { duration: 0.4, ease: MZ.EASE } );
	render();
	refreshCount();
	// Fonts can shift widths; re-measure the pill once they settle.
	if ( document.fonts && document.fonts.ready ) {
		document.fonts.ready.then( function () {
			var a = nav.querySelector( 'a.is-active' );
			if ( a ) {
				MZ.pill( navPill, a, true );
			}
		} );
	}
} )( window );
