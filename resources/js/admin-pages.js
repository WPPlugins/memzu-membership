/**
 * Memzu admin — Dashboard, Members, Action Center, Plans, Activity, Welcome.
 */
( function ( w ) {
	'use strict';

	var MZ = w.MZ;
	var A = MZ.A;
	var h = MZ.h;
	var __ = MZ.__;
	var sprintf = MZ.sprintf;

	function pageHead( title, sub, actions ) {
		return h( 'div', { class: 'mza-pagehead' }, [
			h( 'div', {}, [ h( 'h1', { text: title } ), sub ? h( 'p', { text: sub } ) : null ] ),
			actions ? h( 'div', { class: 'mza-pagehead__actions' }, actions ) : null,
		] );
	}
	MZ.pageHead = pageHead;

	function card( title, sub, body, headRight ) {
		return h( 'section', { class: 'mza-card' }, [
			title ? h( 'div', { class: 'mza-card__head' }, [ h( 'div', {}, [ h( 'h3', { text: title } ), sub ? h( 'p', { text: sub } ) : null ] ), headRight || null ] ) : null,
			h( 'div', { class: 'mza-card__body' }, body ),
		] );
	}
	MZ.card = card;

	var ACT = {
		user_registered: [ 'user', '#4f46e5', '#eef2ff' ],
		user_verified: [ 'check', '#059669', '#ecfdf5' ],
		user_status: [ 'shield', '#d97706', '#fffbeb' ],
		user_created: [ 'plus', '#4f46e5', '#eef2ff' ],
		user_profile_updated: [ 'pen', '#64748b', '#f1f5f9' ],
		membership_activated: [ 'crown', '#7c3aed', '#f5f3ff' ],
		membership_renewed: [ 'repeat', '#7c3aed', '#f5f3ff' ],
		membership_cancelled: [ 'x', '#e11d48', '#fff1f2' ],
		membership_ended: [ 'clock', '#e11d48', '#fff1f2' ],
		membership_extended: [ 'calendar', '#0284c7', '#f0f9ff' ],
		payment_completed: [ 'dollar', '#059669', '#ecfdf5' ],
		payment_failed: [ 'alert', '#e11d48', '#fff1f2' ],
		payment_refunded: [ 'refresh', '#7c3aed', '#f5f3ff' ],
		payment_awaiting: [ 'bank', '#d97706', '#fffbeb' ],
		security_lockout: [ 'lock', '#e11d48', '#fff1f2' ],
	};
	function timeline( items, showUser ) {
		var wrap = h( 'div', { class: 'mza-timeline' } );
		items.forEach( function ( it ) {
			var key = Object.keys( ACT ).filter( function ( k ) {
				return it.type.indexOf( k ) === 0;
			} )[ 0 ];
			var meta = ACT[ key ] || [ it.type.indexOf( 'security' ) === 0 ? 'key' : 'sparkle', '#64748b', '#f1f5f9' ];
			wrap.appendChild(
				h( 'div', { class: 'mza-timeline__item' }, [
					h( 'span', { class: 'mza-timeline__dot', html: MZ.icon( meta[ 0 ] ), style: { '--tc': meta[ 1 ], '--tc-soft': meta[ 2 ] } } ),
					h( 'div', { class: 'mza-timeline__text' }, [
						showUser && it.user ? h( 'a', { href: '#/members/' + it.user.id }, h( 'strong', { text: it.user.name } ) ) : null,
						showUser && it.user ? ' · ' : null,
						it.message,
						h( 'span', { class: 'mza-timeline__time', text: MZ.ago( it.date ) } ),
					] ),
				] )
			);
		} );
		if ( ! items.length ) {
			wrap.appendChild( h( 'p', { class: 'mza-help', text: __( 'Nothing has happened yet.', 'memzu-membership' ) } ) );
		}
		return wrap;
	}
	MZ.timeline = timeline;

	/* ==================================================================
	 * Dashboard
	 * ================================================================== */
	MZ.pages[ '' ] = function ( root ) {
		root.appendChild( MZ.skeleton( 6, 26 ) );
		var alive = true;
		MZ.api( 'GET', '/dashboard' ).then( function ( d ) {
			if ( ! alive ) {
				return;
			}
			MZ.clear( root );
			var k = d.kpis;
			var hour = new Date().getHours();
			var greet = hour < 12 ? __( 'Good morning', 'memzu-membership' ) : hour < 18 ? __( 'Good afternoon', 'memzu-membership' ) : __( 'Good evening', 'memzu-membership' );

			// Banner.
			var orbs = [
				h( 'span', { class: 'mza-hello__orb', style: { width: '260px', height: '260px', right: '-40px', top: '-120px', background: '#4f46e5' } } ),
				h( 'span', { class: 'mza-hello__orb', style: { width: '200px', height: '200px', right: '220px', bottom: '-140px', background: '#db2777', opacity: '0.45' } } ),
			];
			var setupDone = d.setup.filter( function ( s ) {
				return s.done;
			} ).length;
			var hello = h( 'div', { class: 'mza-hello' }, orbs.concat( [
				h( 'div', { class: 'mza-row mza-row--between', style: { alignItems: 'flex-start' } }, [
					h( 'div', {}, [
						h( 'h2', { text: greet + ', ' + A.user.name } ),
						/* translators: %d: number of requests */
						h( 'p', { text: d.queue.total ? sprintf( MZ._n( '%d request is waiting for you in the Action Center.', '%d requests are waiting for you in the Action Center.', d.queue.total, 'memzu-membership' ), d.queue.total ) : __( 'Everything is running smoothly. Here is how your community is doing.', 'memzu-membership' ) } ),
					] ),
					d.queue.total ? MZ.btn( __( 'Open Action Center', 'memzu-membership' ), { kind: 'accent', icon: 'inbox', onClick: function () {
						MZ.navigate( 'inbox' );
					} } ) : null,
				] ),
				h( 'div', { class: 'mza-hello__stats' }, MZ.applyFilters( 'dashboard.stats', [
					[ k.lifetime, __( 'Lifetime revenue', 'memzu-membership' ) ],
					[ k.revenue_fmt, __( 'Revenue, last 30 days', 'memzu-membership' ) ],
					[ String( k.active ), __( 'Active members', 'memzu-membership' ) ],
				], k ).map( function ( st ) {
					return h( 'div', {}, [ h( 'strong', { text: st[ 0 ] } ), h( 'span', { text: st[ 1 ] } ) ] );
				} ) ),
			] ) );
			root.appendChild( hello );
			// Add-ons add cards right under the greeting.
			MZ.applyFilters( 'dashboard.top', [], d ).forEach( function ( node ) {
				root.appendChild( node );
			} );
			MZ.anim( orbs, { scale: [ 0.6, 1 ], opacity: [ 0, 0.7 ] }, { duration: 1.6, ease: MZ.EASE } );
			orbs.forEach( function ( o, i ) {
				MZ.anim( o, { x: [ 0, i ? 40 : -30, 0 ], y: [ 0, i ? -20 : 25, 0 ] }, { duration: 12 + i * 3, repeat: Infinity, ease: 'easeInOut' } );
			} );

			// KPIs.
			var series = d.series;
			var revVals = series.map( function ( s ) {
				return s.revenue;
			} );
			var sigVals = series.map( function ( s ) {
				return s.signups;
			} );
			function delta( v ) {
				return h( 'span', { class: 'mza-delta' + ( v < 0 ? ' mza-delta--down' : v === 0 ? ' mza-delta--flat' : '' ), text: ( v > 0 ? '↑ ' : v < 0 ? '↓ ' : '' ) + Math.abs( v ) + '%' } );
			}
			function kpi( label, iconName, value, fmt, foot, spark, colorHex, soft ) {
				var val = h( 'div', { class: 'mza-kpi__value', text: '0' } );
				var c = h( 'div', { class: 'mza-card mza-kpi', style: { '--kc': colorHex, '--kc-soft': soft } }, [
					h( 'div', { class: 'mza-kpi__top' }, [ h( 'span', { class: 'mza-kpi__label' }, [ h( 'span', { class: 'mza-kpi__icon', html: MZ.icon( iconName ) } ), label ] ) ] ),
					val,
					h( 'div', { class: 'mza-kpi__foot' }, foot ),
					spark ? MZ.sparkline( spark, colorHex ) : null,
				] );
				MZ.countUp( val, value, fmt );
				return c;
			}
			var kpis = h( 'div', { class: 'mza-grid mza-grid--kpi', style: { marginTop: '16px' } }, [
				kpi( __( 'Total members', 'memzu-membership' ), 'users', k.members, null, [ __( 'All registered users', 'memzu-membership' ) ], null, '#4f46e5', '#eef2ff' ),
				kpi( __( 'Paying & active', 'memzu-membership' ), 'crown', k.active, null, [ __( 'Members with access', 'memzu-membership' ) ], null, '#7c3aed', '#f5f3ff' ),
				kpi( __( 'Revenue · 30 days', 'memzu-membership' ), 'dollar', k.revenue, MZ.money, [ delta( k.rev_delta ), __( 'vs previous 30 days', 'memzu-membership' ) ], revVals, '#059669', '#ecfdf5' ),
				kpi( __( 'New signups · 30 days', 'memzu-membership' ), 'trend', k.new, null, [ delta( k.new_delta ), __( 'vs previous 30 days', 'memzu-membership' ) ], sigVals, '#0284c7', '#f0f9ff' ),
			] );
			root.appendChild( kpis );

			// Chart + side.
			var chartHost = h( 'div', { class: 'mza-chart' } );
			var labels = series.map( function ( s ) {
				return new Date( s.day + 'T00:00:00' ).toLocaleDateString( undefined, { month: 'short', day: 'numeric' } );
			} );
			var chartCard = card(
				__( 'Growth', 'memzu-membership' ),
				__( 'Revenue and new members over the last 30 days', 'memzu-membership' ),
				chartHost,
				h( 'div', { class: 'mza-legend' }, [ h( 'span', {}, [ h( 'i', { style: { background: '#4f46e5' } } ), __( 'Revenue', 'memzu-membership' ) ] ), h( 'span', {}, [ h( 'i', { style: { background: '#0ea5e9' } } ), __( 'Signups', 'memzu-membership' ) ] ) ] )
			);

			var queueList = h( 'div', { class: 'mza-list' } );
			d.queue.items.forEach( function ( q ) {
				var kind = MZ.applyFilters( 'queue.chips', { approval: [ 'amber', __( 'Approval', 'memzu-membership' ) ], unverified: [ 'blue', __( 'Unconfirmed', 'memzu-membership' ) ], deletion: [ 'red', __( 'Deletion', 'memzu-membership' ) ] } )[ q.kind ] || [ 'gray', q.kind ];
				queueList.appendChild(
					h( 'a', { class: 'mza-list__item', href: '#/inbox' }, [
						MZ.avatar( q.avatar ),
						h( 'span', { class: 'mza-list__main' }, [ h( 'span', { class: 'mza-list__title', text: q.title } ), h( 'span', { class: 'mza-list__sub', text: q.sub } ) ] ),
						h( 'span', { class: 'mza-chip mza-chip--' + kind[ 0 ], text: kind[ 1 ] } ),
					] )
				);
			} );
			if ( ! d.queue.items.length ) {
				queueList.appendChild( h( 'div', { class: 'mza-row', style: { padding: '8px 0', color: 'var(--a-muted)' } }, [ h( 'span', { class: 'mza-setup__tick', style: { background: '#059669', border: 0, color: '#fff' }, html: MZ.icon( 'check' ) } ), __( 'All caught up. Nothing needs your attention.', 'memzu-membership' ) ] ) );
			}

			var setupCard = null;
			if ( setupDone < d.setup.length ) {
				var setupList = h( 'div', { class: 'mza-setup' } );
				d.setup.forEach( function ( s ) {
					setupList.appendChild( h( 'a', { class: 'mza-setup__item' + ( s.done ? ' is-done' : '' ), href: '#/' + s.route }, [ h( 'span', { class: 'mza-setup__tick', html: s.done ? MZ.icon( 'check' ) : '' } ), s.label ] ) );
				} );
				setupCard = card( __( 'Get set up', 'memzu-membership' ), sprintf( /* translators: 1: steps done, 2: number of steps */ __( '%1$d of %2$d done', 'memzu-membership' ), setupDone, d.setup.length ), setupList, MZ.ring( Math.round( ( setupDone / d.setup.length ) * 100 ) ) );
			}

			var side = h( 'div', { class: 'mza-grid' }, [ setupCard, card( __( 'Action Center', 'memzu-membership' ), sprintf( /* translators: %d: number of open items */ MZ._n( '%d open item', '%d open items', d.queue.total, 'memzu-membership' ), d.queue.total ), queueList, MZ.btn( __( 'View all', 'memzu-membership' ), { kind: 'ghost', size: 'sm', onClick: function () {
				MZ.navigate( 'inbox' );
			} } ) ) ] );
			root.appendChild( h( 'div', { class: 'mza-grid mza-grid--dash', style: { marginTop: '16px' } }, [ chartCard, side ] ) );
			requestAnimationFrame( function () {
				MZ.areaChart(
					chartHost,
					[
						{ key: 'revenue', label: __( 'Revenue', 'memzu-membership' ), color: '#4f46e5', values: revVals, fmt: MZ.money },
						{ key: 'signups', label: __( 'Signups', 'memzu-membership' ), color: '#0ea5e9', values: sigVals },
					],
					labels
				);
			} );

			// Bottom row.
			var bars = h( 'div', { class: 'mza-bars' } );
			var maxM = Math.max.apply( null, d.plans.map( function ( p ) {
				return p.members;
			} ).concat( [ 1 ] ) );
			d.plans.forEach( function ( p ) {
				var fill = h( 'div', { class: 'mza-bar__fill', style: { '--pc': p.color || '#4f46e5', width: ( p.members / maxM ) * 100 + '%' } } );
				/* translators: %d: number of members */
				bars.appendChild( h( 'div', {}, [ h( 'div', { class: 'mza-bar__top' }, [ h( 'strong', { text: p.name } ), h( 'span', { text: sprintf( MZ._n( '%d member', '%d members', p.members, 'memzu-membership' ), p.members ) } ) ] ), h( 'div', { class: 'mza-bar__track' }, fill ) ] ) );
				MZ.anim( fill, { scaleX: [ 0, 1 ] }, { duration: 1, ease: MZ.EASE, delay: 0.3 } );
			} );
			if ( ! d.plans.length ) {
				bars.appendChild( h( 'p', { class: 'mza-help', text: __( 'No plans yet.', 'memzu-membership' ) } ) );
			}
			var cards = MZ.applyFilters( 'dashboard.cards', [
				card( __( 'Members by plan', 'memzu-membership' ), __( 'People with access right now', 'memzu-membership' ), bars ),
				card( __( 'Latest activity', 'memzu-membership' ), null, timeline( d.activity.slice( 0, 5 ), true ), MZ.btn( __( 'All activity', 'memzu-membership' ), { kind: 'ghost', size: 'sm', onClick: function () {
					MZ.navigate( 'activity' );
				} } ) ),
			], d, card );
			root.appendChild( h( 'div', { class: 'mza-grid mza-grid--' + Math.min( 3, cards.length ), style: { marginTop: '16px' } }, cards ) );
			MZ.enter( MZ.$$( '.mza-card', root ), { stagger: 0.04 } );
		} ).catch( MZ.fail );
		return function () {
			alive = false;
		};
	};

	/* ==================================================================
	 * Activity
	 * ================================================================== */
	MZ.pages.activity = function ( root ) {
		var state = { page: 1, type: '' };
		var listHost = h( 'div' );
		var more = MZ.btn( __( 'Load more', 'memzu-membership' ), { onClick: function () {
			state.page++;
			load( true );
		} } );
		var filters = MZ.segmented( '', [
			{ value: '', label: __( 'Everything', 'memzu-membership' ) },
			{ value: 'user', label: __( 'Members', 'memzu-membership' ) },
			{ value: 'membership', label: __( 'Memberships', 'memzu-membership' ) },
			{ value: 'payment', label: __( 'Payments', 'memzu-membership' ) },
			{ value: 'security', label: __( 'Security', 'memzu-membership' ) },
		], function ( v ) {
			state.type = v;
			state.page = 1;
			load( false );
		} );
		root.appendChild( pageHead( __( 'Activity', 'memzu-membership' ), __( 'A live log of everything that happens with your members.', 'memzu-membership' ), [ filters ] ) );
		root.appendChild( card( null, null, [ listHost, h( 'div', { class: 'mza-row', style: { justifyContent: 'center', marginTop: '10px' } }, more ) ] ) );
		var all = [];
		function load( add ) {
			MZ.api( 'GET', '/activity' + MZ.qs( { page: state.page, type: state.type, per_page: 40 } ) ).then( function ( res ) {
				all = add ? all.concat( res.items ) : res.items;
				MZ.clear( listHost );
				listHost.appendChild( timeline( all, true ) );
				more.hidden = all.length >= res.total;
				MZ.enter( MZ.$$( '.mza-timeline__item', listHost ).slice( add ? -res.items.length : 0 ), { stagger: 0.02 } );
			} ).catch( MZ.fail );
		}
		load( false );
	};

	/* ==================================================================
	 * Members
	 * ================================================================== */
	var memberPage = null;
	MZ.pages.members = function ( root, params ) {
		var state = { page: 1, status: '', search: '', plan: '', sort: 'new', selected: [] };
		var tabs = h( 'div', { class: 'mza-tabs', attrs: { role: 'tablist' } } );
		var search = h( 'input', { type: 'search', placeholder: __( 'Search name, email or username', 'memzu-membership' ) } );
		var planSel = MZ.select( '', [ { value: '', label: __( 'All plans', 'memzu-membership' ) } ].concat( A.plans.map( function ( p ) {
			return { value: p.id, label: p.name };
		} ) ), function ( v ) {
			state.plan = v;
			state.page = 1;
			load();
		} );
		planSel.style.width = 'auto';
		var sortSel = MZ.select( 'new', [ { value: 'new', label: __( 'Newest first', 'memzu-membership' ) }, { value: 'oldest', label: __( 'Oldest first', 'memzu-membership' ) }, { value: 'name', label: __( 'Name A–Z', 'memzu-membership' ) } ], function ( v ) {
			state.sort = v;
			load();
		} );
		sortSel.style.width = 'auto';
		var tableHost = h( 'div', { class: 'mza-table-wrap' } );
		var pager = h( 'div', { class: 'mza-pager' } );
		var bulk = null;

		root.appendChild(
			pageHead( __( 'Members', 'memzu-membership' ), __( 'Everyone who signed up, their status, plans and history.', 'memzu-membership' ), MZ.applyFilters( 'members.actions', [
				MZ.btn( __( 'Export CSV', 'memzu-membership' ), { icon: 'download', onClick: exportCsv } ),
				MZ.btn( __( 'Add member', 'memzu-membership' ), { kind: 'primary', icon: 'plus', onClick: addMember } ),
			], function () {
				load();
			} ) )
		);
		root.appendChild(
			h( 'section', { class: 'mza-card' }, [
				h( 'div', { class: 'mza-toolbar' }, [ tabs ] ),
				h( 'div', { class: 'mza-toolbar' }, [ h( 'label', { class: 'mza-search' }, [ MZ.ico( 'search' ), search ] ), h( 'div', { class: 'mza-row', style: { marginLeft: 'auto' } }, [ planSel, sortSel ] ) ] ),
				tableHost,
				pager,
			] )
		);

		var t;
		search.addEventListener( 'input', function () {
			clearTimeout( t );
			t = setTimeout( function () {
				state.search = search.value.trim();
				state.page = 1;
				load();
			}, 300 );
		} );

		var TABS = [
			[ '', __( 'All', 'memzu-membership' ), 'all' ],
			[ 'approved', __( 'Approved', 'memzu-membership' ), 'approved' ],
			[ 'pending', __( 'Awaiting approval', 'memzu-membership' ), 'pending' ],
			[ 'unverified', __( 'Unconfirmed', 'memzu-membership' ), 'unverified' ],
			[ 'suspended', __( 'Suspended', 'memzu-membership' ), 'suspended' ],
			[ 'rejected', __( 'Rejected', 'memzu-membership' ), 'rejected' ],
		];
		function drawTabs( counts ) {
			MZ.clear( tabs );
			TABS.forEach( function ( tb ) {
				var b = h( 'button', { type: 'button', class: state.status === tb[ 0 ] ? 'is-active' : '', attrs: { role: 'tab' } }, [ tb[ 1 ], h( 'em', { text: String( counts[ tb[ 2 ] ] || 0 ) } ) ] );
				b.addEventListener( 'click', function () {
					state.status = tb[ 0 ];
					state.page = 1;
					load();
				} );
				tabs.appendChild( b );
			} );
		}

		function load() {
			if ( ! tableHost.firstChild ) {
				tableHost.appendChild( MZ.skeleton( 8, 22 ) );
			} else {
				tableHost.style.opacity = '0.55';
			}
			MZ.api( 'GET', '/members' + MZ.qs( { page: state.page, status: state.status, search: state.search, plan: state.plan, sort: state.sort, per_page: 20 } ) ).then( function ( res ) {
				tableHost.style.opacity = '';
				drawTabs( res.counts );
				state.selected = [];
				drawBulk();
				MZ.clear( tableHost );
				if ( ! res.items.length ) {
					tableHost.appendChild( MZ.empty( 'users', __( 'No members found', 'memzu-membership' ), state.search ? __( 'Try another search or filter.', 'memzu-membership' ) : __( 'New signups will show up here.', 'memzu-membership' ) ) );
				} else {
					tableHost.appendChild( table( res.items ) );
				}
				MZ.clear( pager );
				/* translators: %d: number of members */
				pager.appendChild( h( 'span', { text: sprintf( MZ._n( '%d member', '%d members', res.total, 'memzu-membership' ), res.total ) } ) );
				var nav = h( 'div', { class: 'mza-row' } );
				var prev = MZ.btn( '', { icon: 'arrowLeft', size: 'sm', onClick: function () {
					state.page--;
					load();
				} } );
				var next = MZ.btn( '', { icon: 'arrowRight', size: 'sm', onClick: function () {
					state.page++;
					load();
				} } );
				prev.disabled = state.page <= 1;
				next.disabled = state.page >= res.pages;
				nav.appendChild( prev );
				nav.appendChild( h( 'span', { text: sprintf( __( 'Page %1$d of %2$d', 'memzu-membership' ), state.page, Math.max( 1, res.pages ) ) } ) );
				nav.appendChild( next );
				pager.appendChild( nav );
			} ).catch( MZ.fail );
		}

		function table( items ) {
			var all = h( 'input', { type: 'checkbox', attrs: { 'aria-label': __( 'Select all', 'memzu-membership' ) } } );
			var tbody = h( 'tbody' );
			var rows = [];
			items.forEach( function ( m ) {
				var cb = h( 'input', { type: 'checkbox', attrs: { 'aria-label': m.name } } );
				var tr = h( 'tr', { class: 'is-click' }, [
					h( 'td', { style: { width: '1%' } }, h( 'label', { class: 'mza-check', on: { click: function ( e ) {
						e.stopPropagation();
					} } }, [ cb, h( 'span' ) ] ) ),
					h( 'td', {}, h( 'div', { class: 'mza-who' }, [ MZ.avatar( m.avatar ), h( 'div', {}, [ h( 'strong', { text: m.name } ), h( 'span', { text: m.email } ) ] ) ] ) ),
					h( 'td', {}, MZ.chip( m.status ) ),
					h( 'td', {}, m.plans.length ? h( 'div', { class: 'mza-row', style: { gap: '4px' } }, m.plans.map( MZ.planTag ) ) : h( 'span', { class: 'mza-help', text: '—' } ) ),
					h( 'td', { title: MZ.date( m.registered, true ), text: MZ.ago( m.registered ) } ),
					h( 'td', { text: m.last_login ? MZ.ago( m.last_login ) : __( 'Never', 'memzu-membership' ) } ),
					h( 'td', {}, h( 'div', { class: 'mza-row', style: { gap: '8px', flexWrap: 'nowrap' } }, [ h( 'div', { class: 'mza-bar__track', style: { width: '60px', height: '6px' } }, h( 'div', { class: 'mza-bar__fill', style: { width: m.completion + '%', background: m.completion > 70 ? '#059669' : '#4f46e5' } } ) ), h( 'span', { class: 'mza-help', text: m.completion + '%' } ) ] ) ),
				] );
				cb.addEventListener( 'change', function () {
					tr.classList.toggle( 'is-selected', cb.checked );
					state.selected = rows.filter( function ( r ) {
						return r.cb.checked;
					} ).map( function ( r ) {
						return r.id;
					} );
					all.checked = state.selected.length === rows.length;
					all.indeterminate = state.selected.length > 0 && state.selected.length < rows.length;
					drawBulk();
				} );
				tr.addEventListener( 'click', function () {
					MZ.navigate( 'members/' + m.id );
				} );
				tbody.appendChild( tr );
				rows.push( { id: m.id, cb: cb, tr: tr } );
			} );
			all.addEventListener( 'change', function () {
				rows.forEach( function ( r ) {
					r.cb.checked = all.checked;
					r.tr.classList.toggle( 'is-selected', all.checked );
				} );
				state.selected = all.checked ? rows.map( function ( r ) {
					return r.id;
				} ) : [];
				drawBulk();
			} );
			var tbl = h( 'table', { class: 'mza-table' }, [
				h( 'thead', {}, h( 'tr', {}, [
					h( 'th', {}, h( 'label', { class: 'mza-check' }, [ all, h( 'span' ) ] ) ),
					h( 'th', { text: __( 'Member', 'memzu-membership' ) } ),
					h( 'th', { text: __( 'Status', 'memzu-membership' ) } ),
					h( 'th', { text: __( 'Plan', 'memzu-membership' ) } ),
					h( 'th', { text: __( 'Joined', 'memzu-membership' ) } ),
					h( 'th', { text: __( 'Last login', 'memzu-membership' ) } ),
					h( 'th', { text: __( 'Profile', 'memzu-membership' ) } ),
				] ) ),
				tbody,
			] );
			MZ.enter( Array.prototype.slice.call( tbody.children ), { stagger: 0.018, y: 6 } );
			return tbl;
		}

		function drawBulk() {
			if ( ! state.selected.length ) {
				if ( bulk ) {
					var b = bulk;
					bulk = null;
					MZ.anim( b, { opacity: 0, y: 20 }, { duration: 0.2 } ).then( function () {
						b.remove();
					} );
					if ( ! MZ.ANIM ) {
						b.remove();
					}
				}
				return;
			}
			/* translators: %d: number of selected members */
			var label = sprintf( MZ._n( '%d selected', '%d selected', state.selected.length, 'memzu-membership' ), state.selected.length );
			if ( bulk ) {
				bulk.querySelector( 'strong' ).textContent = label;
				return;
			}
			function run( action, extra ) {
				return MZ.api( 'POST', '/members/bulk', Object.assign( { ids: state.selected, action: action }, extra || {} ) ).then( function ( r ) {
					/* translators: %d: number of members */
					MZ.toast( sprintf( MZ._n( '%d member updated', '%d members updated', r.done, 'memzu-membership' ), r.done ) );
					load();
					MZ.refreshCount();
				} ).catch( MZ.fail );
			}
			bulk = h( 'div', { class: 'mza-bulkbar mz-admin' }, [
				h( 'strong', { text: label } ),
				MZ.btn( __( 'Approve', 'memzu-membership' ), { size: 'sm', icon: 'check', onClick: function () {
					run( 'approve' );
				} } ),
				MZ.btn( __( 'Give plan', 'memzu-membership' ), { size: 'sm', icon: 'crown', onClick: function () {
					var plan = A.plans[ 0 ] ? A.plans[ 0 ].id : 0;
					MZ.modal( {
						title: __( 'Give a plan', 'memzu-membership' ),
						text: __( 'The selected members get this plan right away, without paying.', 'memzu-membership' ),
						body: MZ.field( __( 'Plan', 'memzu-membership' ), MZ.select( plan, A.plans.map( function ( p ) {
							return { value: p.id, label: p.name };
						} ), function ( v ) {
							plan = v;
						} ) ),
						actions: [ { label: __( 'Cancel', 'memzu-membership' ) }, { label: __( 'Give plan', 'memzu-membership' ), kind: 'primary', onClick: function () {
							run( 'plan', { plan: plan } );
						} } ],
					} );
				} } ),
				MZ.btn( __( 'Suspend', 'memzu-membership' ), { size: 'sm', onClick: function () {
					run( 'suspend' );
				} } ),
				MZ.btn( __( 'Delete', 'memzu-membership' ), { size: 'sm', kind: 'danger', icon: 'trash', onClick: function () {
					MZ.confirm( __( 'Delete these members?', 'memzu-membership' ), __( 'Their accounts and memberships are removed. Content they wrote moves to you. This cannot be undone.', 'memzu-membership' ), { danger: true, confirm: __( 'Delete', 'memzu-membership' ) } ).then( function ( ok ) {
						if ( ok ) {
							run( 'delete' );
						}
					} );
				} } ),
				MZ.iconBtn( 'x', __( 'Clear selection', 'memzu-membership' ), function () {
					load();
				} ),
			] );
			bulk.style.minHeight = '0';
			document.body.appendChild( bulk );
			MZ.anim( bulk, { opacity: [ 0, 1 ], y: [ 30, 0 ] }, MZ.SPRING );
		}

		function addMember() {
			var data = { first_name: '', last_name: '', email: '', role: 'subscriber', plan: '', notify: true };
			MZ.modal( {
				title: __( 'Add a member', 'memzu-membership' ),
				text: __( 'They get an email with a link to choose their password.', 'memzu-membership' ),
				body: [
					h( 'div', { class: 'mza-row' }, [ MZ.field( __( 'First name', 'memzu-membership' ), MZ.input( '', function ( v ) {
						data.first_name = v;
					} ) ), MZ.field( __( 'Last name', 'memzu-membership' ), MZ.input( '', function ( v ) {
						data.last_name = v;
					} ) ) ] ),
					MZ.field( __( 'Email', 'memzu-membership' ), MZ.input( '', function ( v ) {
						data.email = v;
					}, { type: 'email', placeholder: 'name@example.com' } ) ),
					h( 'div', { class: 'mza-row' }, [
						MZ.field( __( 'Role', 'memzu-membership' ), MZ.select( 'subscriber', A.roles.filter( function ( r ) {
							return r.safe || r.value === 'subscriber';
						} ), function ( v ) {
							data.role = v;
						} ) ),
						MZ.field( __( 'Plan', 'memzu-membership' ), MZ.select( '', [ { value: '', label: __( 'No plan', 'memzu-membership' ) } ].concat( A.plans.map( function ( p ) {
							return { value: p.id, label: p.name };
						} ) ), function ( v ) {
							data.plan = v;
						} ) ),
					] ),
					MZ.toggle( __( 'Send a welcome email', 'memzu-membership' ), true, function ( v ) {
						data.notify = v;
					} ),
				],
				actions: [
					{ label: __( 'Cancel', 'memzu-membership' ) },
					{ label: __( 'Add member', 'memzu-membership' ), kind: 'primary', keepOpen: true, onClick: function ( close, b ) {
						MZ.loading( b, true );
						return MZ.api( 'POST', '/members', data ).then( function ( m ) {
							close();
							MZ.toast( __( 'Member added', 'memzu-membership' ) );
							load();
							MZ.navigate( 'members/' + m.id );
						} ).catch( function ( e ) {
							MZ.loading( b, false );
							MZ.fail( e );
						} );
					} },
				],
			} );
		}

		function exportCsv( e ) {
			var b = e.currentTarget;
			MZ.loading( b, true );
			MZ.api( 'GET', '/members/export' ).then( function ( r ) {
				MZ.loading( b, false );
				MZ.download( 'members-' + new Date().toISOString().slice( 0, 10 ) + '.csv', MZ.csv( r.rows ) );
			} ).catch( function ( err ) {
				MZ.loading( b, false );
				MZ.fail( err );
			} );
		}

		load();

		function onParams( p ) {
			if ( p[ 0 ] === 'new' ) {
				addMember();
				MZ.navigate( 'members', true );
			} else if ( p[ 0 ] && /^\d+$/.test( p[ 0 ] ) ) {
				openMember( parseInt( p[ 0 ], 10 ), load );
			}
		}
		MZ.pages.members.onParams = onParams;
		onParams( params );
		memberPage = { reload: load };
		return function () {
			if ( bulk ) {
				bulk.remove();
			}
			memberPage = null;
		};
	};
	MZ.pages.members.keepAlive = true;

	/* ------------------------------------------------------------------
	 * Member drawer
	 * ------------------------------------------------------------------ */
	var openDrawer = null;
	function openMember( id, onChange ) {
		if ( openDrawer ) {
			openDrawer.close();
		}
		var d = MZ.drawer( {
			title: __( 'Member', 'memzu-membership' ),
			width: 620,
			body: MZ.skeleton( 8, 20 ),
			onClose: function () {
				openDrawer = null;
				if ( /#\/members\/\d+/.test( w.location.hash ) ) {
					MZ.navigate( 'members', true );
				}
			},
		} );
		openDrawer = d;
		var tab = 'overview';

		function reload( m ) {
			if ( m ) {
				render( m );
				if ( onChange ) {
					onChange();
				}
				MZ.refreshCount();
				return;
			}
			MZ.api( 'GET', '/members/' + id ).then( render ).catch( function ( e ) {
				MZ.fail( e );
				d.close();
			} );
		}
		function update( body, msg ) {
			return MZ.api( 'POST', '/members/' + id, body ).then( function ( m ) {
				if ( msg ) {
					MZ.toast( msg );
				}
				reload( m );
				return m;
			} ).catch( MZ.fail );
		}

		function render( m ) {
			d.setTitle( m.name );
			var body = MZ.clear( d.body );
			var statusSel = MZ.select( m.status, [
				{ value: 'approved', label: __( 'Approved', 'memzu-membership' ) },
				{ value: 'pending', label: __( 'Awaiting approval', 'memzu-membership' ) },
				{ value: 'unverified', label: __( 'Email not confirmed', 'memzu-membership' ) },
				{ value: 'suspended', label: __( 'Suspended', 'memzu-membership' ) },
				{ value: 'rejected', label: __( 'Rejected', 'memzu-membership' ) },
			], function ( v ) {
				update( { status: v }, __( 'Status updated', 'memzu-membership' ) );
			} );
			statusSel.style.width = 'auto';
			statusSel.disabled = m.is_admin;

			body.appendChild(
				h( 'div', { class: 'mza-profile-head' }, [
					MZ.avatar( m.avatar, 'lg' ),
					h( 'div', { style: { flex: '1', minWidth: '0' } }, [
						h( 'h2', { text: m.name } ),
						h( 'p', { text: m.email + ' · @' + m.login } ),
						h( 'div', { class: 'mza-row', style: { marginTop: '8px', gap: '6px' } }, [ MZ.chip( m.status ) ].concat( m.plans.map( MZ.planTag ) ) ),
					] ),
				] )
			);
			if ( m.deletion ) {
				body.appendChild(
					h( 'div', { class: 'mza-card', style: { padding: '12px 14px', marginBottom: '14px', background: '#fff1f2', borderColor: '#fecdd3' } }, h( 'div', { class: 'mza-row mza-row--between' }, [
						h( 'span', { style: { color: '#9f1239', fontWeight: '600' }, text: __( 'This member asked for their account to be deleted.', 'memzu-membership' ) } ),
						MZ.btn( __( 'Dismiss', 'memzu-membership' ), { size: 'sm', onClick: function () {
							update( { clear_deletion: 1 } );
						} } ),
					] ) )
				);
			}
			var actions = h( 'div', { class: 'mza-row', style: { marginBottom: '18px', gap: '6px' } }, [
				statusSel,
				m.status === 'unverified' ? MZ.btn( __( 'Resend confirmation', 'memzu-membership' ), { size: 'sm', icon: 'mail', onClick: function () {
					update( { resend: 1 }, __( 'Confirmation email sent', 'memzu-membership' ) );
				} } ) : null,
				MZ.btn( __( 'Send password reset', 'memzu-membership' ), { size: 'sm', icon: 'key', onClick: function () {
					update( { reset_password: 1 }, __( 'Reset link sent', 'memzu-membership' ) );
				} } ),
				MZ.btn( __( 'Log out everywhere', 'memzu-membership' ), { size: 'sm', icon: 'logout', onClick: function () {
					update( { logout: 1 }, __( 'Sessions ended', 'memzu-membership' ) );
				} } ),
				MZ.applyFilters( 'member.actions', [], m, update ),
				m.edit_url ? h( 'a', { class: 'mza-btn mza-btn--sm mza-btn--ghost', href: m.edit_url }, [ MZ.ico( 'pen', 'ai-sm' ), __( 'Edit in WordPress', 'memzu-membership' ) ] ) : null,
			] );
			body.appendChild( actions );

			var panel = h( 'div' );
			var tabsEl = MZ.segmented( tab, [
				{ value: 'overview', label: __( 'Overview', 'memzu-membership' ) },
				/* translators: %d: number of plans */
				{ value: 'memberships', label: sprintf( __( 'Plans (%d)', 'memzu-membership' ), m.memberships.length ) },
				/* translators: %d: number of payments */
				{ value: 'payments', label: sprintf( __( 'Payments (%d)', 'memzu-membership' ), m.payments.length ) },
				{ value: 'activity', label: __( 'Activity', 'memzu-membership' ) },
				/* translators: %d: number of notes */
				{ value: 'notes', label: sprintf( __( 'Notes (%d)', 'memzu-membership' ), m.notes.length ) },
			], function ( v ) {
				tab = v;
				drawTab();
			}, true );
			body.appendChild( tabsEl );
			body.appendChild( panel );

			function drawTab() {
				MZ.clear( panel );
				panel.style.marginTop = '18px';
				if ( tab === 'overview' ) {
					var facts = [
						[ __( 'Joined', 'memzu-membership' ), MZ.date( m.registered, true ) ],
						[ __( 'Last login', 'memzu-membership' ), m.last_login ? MZ.date( m.last_login, true ) : __( 'Never', 'memzu-membership' ) ],
						[ __( 'Logins', 'memzu-membership' ), String( m.logins ) ],
						[ __( 'Email confirmed', 'memzu-membership' ), m.verified ? __( 'Yes', 'memzu-membership' ) : '—' ],
						[ __( 'Signed up with', 'memzu-membership' ), m.form || '—' ],
						[ __( 'Roles', 'memzu-membership' ), m.roles.join( ', ' ) || '—' ],
						[ __( 'Profile complete', 'memzu-membership' ), m.completion + '%' ],
						[ __( 'Website', 'memzu-membership' ), m.url || '—' ],
					];
					panel.appendChild( h( 'dl', { class: 'mza-facts' }, facts.map( function ( f ) {
						return h( 'div', {}, [ h( 'dt', { text: f[ 0 ] } ), h( 'dd', { text: f[ 1 ] } ) ] );
					} ) ) );
					if ( m.bio ) {
						panel.appendChild( h( 'div', { class: 'mza-section-title', text: __( 'Bio', 'memzu-membership' ) } ) );
						panel.appendChild( h( 'p', { text: m.bio, style: { whiteSpace: 'pre-wrap' } } ) );
					}
					panel.appendChild( h( 'div', { class: 'mza-section-title', text: __( 'Profile fields', 'memzu-membership' ) } ) );
					if ( m.fields.length ) {
						panel.appendChild( h( 'dl', { class: 'mza-facts' }, m.fields.map( function ( f ) {
							return h( 'div', {}, [ h( 'dt', { text: f.label } ), h( 'dd', {}, f.link ? h( 'a', { href: f.link, target: '_blank', text: __( 'Open', 'memzu-membership' ) } ) : f.value ) ] );
						} ) ) );
					} else {
						panel.appendChild( h( 'p', { class: 'mza-help', text: __( 'No extra profile information.', 'memzu-membership' ) } ) );
					}
				} else if ( tab === 'memberships' ) {
					memberships( panel, m );
				} else if ( tab === 'payments' ) {
					if ( ! m.payments.length ) {
						panel.appendChild( MZ.empty( 'receipt', __( 'No payments yet', 'memzu-membership' ) ) );
					}
					m.payments.forEach( function ( p ) {
						panel.appendChild( h( 'div', { class: 'mza-mrow' }, [
							h( 'div', { class: 'mza-mrow__main' }, [ h( 'strong', { text: p.amount_label + ' · ' + ( p.plan ? p.plan.name : '' ) } ), h( 'span', { text: p.invoice + ' · ' + p.gateway_label + ' · ' + MZ.date( p.created_at ) } ) ] ),
							MZ.chip( p.status ),
							h( 'a', { class: 'mza-iconbtn', href: p.invoice_url, target: '_blank', title: __( 'Invoice', 'memzu-membership' ), html: MZ.icon( 'receipt' ) } ),
						] ) );
					} );
				} else if ( tab === 'activity' ) {
					panel.appendChild( timeline( m.activity, false ) );
				} else if ( tab === 'notes' ) {
					var note = '';
					var ta = MZ.textarea( '', function ( v ) {
						note = v;
					}, { rows: 3, placeholder: __( 'Write a private note about this member…', 'memzu-membership' ) } );
					panel.appendChild( ta );
					panel.appendChild( h( 'div', { class: 'mza-row', style: { justifyContent: 'flex-end', margin: '8px 0 16px' } }, MZ.btn( __( 'Add note', 'memzu-membership' ), { kind: 'primary', size: 'sm', onClick: function () {
						if ( note.trim() ) {
							tab = 'notes';
							update( { note: note }, __( 'Note added', 'memzu-membership' ) );
						}
					} } ) ) );
					m.notes.slice().reverse().forEach( function ( n ) {
						panel.appendChild( h( 'div', { class: 'mza-note' }, [ n.text, h( 'small', {}, [ h( 'span', { text: n.author + ' · ' + MZ.ago( n.date ) } ), h( 'button', { type: 'button', text: __( 'Delete', 'memzu-membership' ), on: { click: function () {
							update( { delete_note: n.id } );
						} } } ) ] ) ] ) );
					} );
				}
				MZ.enter( Array.prototype.slice.call( panel.children ), { stagger: 0.03, y: 8 } );
			}
			drawTab();
		}

		function memberships( panel, m ) {
			m.memberships.forEach( function ( ms ) {
				var menu = h( 'div', { class: 'mza-row', style: { gap: '4px' } } );
				if ( ms.has_access && ms.status !== 'cancelled' ) {
					menu.appendChild( MZ.btn( __( 'Extend', 'memzu-membership' ), { size: 'sm', onClick: function () {
						var days = 30;
						MZ.modal( {
							title: __( 'Extend membership', 'memzu-membership' ),
							body: MZ.field( __( 'Add days', 'memzu-membership' ), MZ.input( 30, function ( v ) {
								days = v;
							}, { type: 'number', min: 1 } ) ),
							actions: [ { label: __( 'Cancel', 'memzu-membership' ) }, { label: __( 'Extend', 'memzu-membership' ), kind: 'primary', onClick: function () {
								act( ms.id, { action: 'extend', days: days } );
							} } ],
						} );
					} } ) );
					menu.appendChild( MZ.btn( __( 'Cancel', 'memzu-membership' ), { size: 'sm', kind: 'danger', onClick: function () {
						MZ.confirm( __( 'Cancel this membership?', 'memzu-membership' ), ms.expires_at ? __( 'The member keeps access until the end of the paid period. Subscriptions stop renewing.', 'memzu-membership' ) : __( 'Access ends now.', 'memzu-membership' ), { danger: true, confirm: __( 'Cancel membership', 'memzu-membership' ) } ).then( function ( ok ) {
							if ( ok ) {
								act( ms.id, { action: 'cancel' } );
							}
						} );
					} } ) );
				} else if ( [ 'expired', 'pending', 'cancelled' ].indexOf( ms.status ) > -1 ) {
					menu.appendChild( MZ.btn( __( 'Activate', 'memzu-membership' ), { size: 'sm', onClick: function () {
						act( ms.id, { action: 'activate' } );
					} } ) );
					menu.appendChild( MZ.iconBtn( 'trash', __( 'Remove record', 'memzu-membership' ), function () {
						MZ.confirm( __( 'Remove this membership record?', 'memzu-membership' ), '', { danger: true, confirm: __( 'Remove', 'memzu-membership' ) } ).then( function ( ok ) {
							if ( ok ) {
								act( ms.id, { action: 'delete' } );
							}
						} );
					} ) );
				}
				panel.appendChild( h( 'div', { class: 'mza-mrow', style: { borderLeft: '3px solid ' + ( ms.plan_color || '#4f46e5' ) } }, [
					h( 'div', { class: 'mza-mrow__main' }, [
						h( 'strong', { text: ms.plan_name } ),
						h( 'span', { text: ( ms.started_at ? __( 'Started', 'memzu-membership' ) + ' ' + MZ.date( ms.started_at ) : __( 'Not started', 'memzu-membership' ) ) + ' · ' + ( ms.expires_at ? ( ms.auto_renew ? __( 'Renews', 'memzu-membership' ) : __( 'Ends', 'memzu-membership' ) ) + ' ' + MZ.date( ms.expires_at ) : __( 'No end date', 'memzu-membership' ) ) + ( ms.gateway ? ' · ' + ms.gateway : '' ) } ),
					] ),
					MZ.chip( ms.status ),
					menu,
				] ) );
			} );
			if ( ! m.memberships.length ) {
				panel.appendChild( h( 'p', { class: 'mza-help', style: { marginBottom: '12px' }, text: __( 'No memberships yet.', 'memzu-membership' ) } ) );
			}
			var grant = { plan: A.plans[ 0 ] ? A.plans[ 0 ].id : '', expires: '' };
			panel.appendChild( h( 'div', { class: 'mza-section-title', text: __( 'Give a plan', 'memzu-membership' ) } ) );
			panel.appendChild( h( 'div', { class: 'mza-row', style: { alignItems: 'flex-end' } }, [
				MZ.field( __( 'Plan', 'memzu-membership' ), MZ.select( grant.plan, A.plans.map( function ( p ) {
					return { value: p.id, label: p.name + ' · ' + p.price };
				} ), function ( v ) {
					grant.plan = v;
				} ) ),
				MZ.field( __( 'Ends (optional)', 'memzu-membership' ), MZ.input( '', function ( v ) {
					grant.expires = v;
				}, { type: 'date' } ) ),
				MZ.btn( __( 'Give plan', 'memzu-membership' ), { kind: 'primary', icon: 'crown', onClick: function ( e ) {
					var b = e.currentTarget;
					MZ.loading( b, true );
					MZ.api( 'POST', '/members/' + m.id + '/memberships', grant ).then( function ( res ) {
						MZ.toast( __( 'Plan given', 'memzu-membership' ) );
						tab = 'memberships';
						reload( res );
					} ).catch( function ( err ) {
						MZ.loading( b, false );
						MZ.fail( err );
					} );
				} } ),
			] ) );
			panel.appendChild( h( 'p', { class: 'mza-help', style: { marginTop: '8px' }, text: __( 'Leave the date empty to use the plan’s normal length.', 'memzu-membership' ) } ) );
		}
		function act( msId, body ) {
			MZ.api( 'POST', '/memberships/' + msId, body ).then( function () {
				MZ.toast( __( 'Membership updated', 'memzu-membership' ) );
				tab = 'memberships';
				reload();
				if ( onChange ) {
					onChange();
				}
			} ).catch( MZ.fail );
		}

		var foot = h( 'div', { class: 'mza-drawer__foot' }, [
			m_delete(),
		] );
		function m_delete() {
			return MZ.btn( __( 'Delete member', 'memzu-membership' ), { kind: 'danger', icon: 'trash', onClick: function () {
				MZ.confirm( __( 'Delete this member?', 'memzu-membership' ), __( 'Their account, memberships and activity are removed. Payments stay for your records.', 'memzu-membership' ), { danger: true, confirm: __( 'Delete member', 'memzu-membership' ) } ).then( function ( ok ) {
					if ( ! ok ) {
						return;
					}
					MZ.api( 'DELETE', '/members/' + id ).then( function () {
						MZ.toast( __( 'Member deleted', 'memzu-membership' ) );
						d.close();
						if ( onChange ) {
							onChange();
						}
					} ).catch( MZ.fail );
				} );
			} } );
		}
		d.el.appendChild( foot );
		reload();
	}
	MZ.openMember = openMember;

	/* ==================================================================
	 * Action Center
	 * ================================================================== */
	MZ.pages.inbox = function ( root ) {
		var filter = 'all';
		var items = [];
		var focus = 0;
		var filtersEl = h( 'div', { class: 'mza-inbox__filters' } );
		var listEl = h( 'div', { class: 'mza-stackcards' } );
		root.appendChild( pageHead( __( 'Action Center', 'memzu-membership' ), __( 'Approvals, unconfirmed emails and deletion requests in one queue.', 'memzu-membership' ), [ h( 'span', { class: 'mza-help', text: __( 'Shortcuts: J / K to move · A approve · R reject', 'memzu-membership' ) } ) ] ) );
		root.appendChild( h( 'div', { class: 'mza-inbox' }, [ h( 'section', { class: 'mza-card' }, filtersEl ), listEl ] ) );

		// Add-ons add their own kinds: { label, icon, chip, actions( item, doit, acts, card ), noDetails }.
		var KINDS = MZ.applyFilters( 'inbox.kinds', {
			approval: { label: __( 'Approvals', 'memzu-membership' ), icon: 'shield', chip: [ 'amber', __( 'Needs approval', 'memzu-membership' ) ] },
			unverified: { label: __( 'Unconfirmed emails', 'memzu-membership' ), icon: 'mail', chip: [ 'blue', __( 'Email not confirmed', 'memzu-membership' ) ] },
			deletion: { label: __( 'Deletion requests', 'memzu-membership' ), icon: 'trash', chip: [ 'red', __( 'Wants account deleted', 'memzu-membership' ) ] },
		} );

		function drawFilters() {
			MZ.clear( filtersEl );
			var counts = { all: items.length };
			items.forEach( function ( i ) {
				counts[ i.kind ] = ( counts[ i.kind ] || 0 ) + 1;
			} );
			[ [ 'all', __( 'Everything', 'memzu-membership' ), 'inbox' ] ].concat( Object.keys( KINDS ).map( function ( k ) {
				return [ k, KINDS[ k ].label, KINDS[ k ].icon ];
			} ) ).forEach( function ( f ) {
				var b = h( 'button', { type: 'button', class: 'mza-inbox__filter' + ( filter === f[ 0 ] ? ' is-active' : '' ) }, [ MZ.ico( f[ 2 ], 'ai-sm' ), f[ 1 ], h( 'em', { text: String( counts[ f[ 0 ] ] || 0 ) } ) ] );
				b.addEventListener( 'click', function () {
					filter = f[ 0 ];
					drawFilters();
					drawList();
				} );
				filtersEl.appendChild( b );
			} );
		}
		function visible() {
			return items.filter( function ( i ) {
				return filter === 'all' || i.kind === filter;
			} );
		}
		function drawList() {
			MZ.clear( listEl );
			var list = visible();
			if ( ! list.length ) {
				var art = h( 'div', { class: 'mza-allclear__art' }, h( 'span', { html: MZ.icon( 'check' ) } ) );
				listEl.appendChild( h( 'div', { class: 'mza-card mza-allclear' }, [ art, h( 'h3', { text: __( 'All clear!', 'memzu-membership' ) } ), h( 'p', { class: 'mza-help', text: __( 'Nothing is waiting for you. New requests will appear here.', 'memzu-membership' ) } ) ] ) );
				MZ.anim( art, { scale: [ 0.4, 1.1, 1 ], rotate: [ -20, 0 ] }, { duration: 0.7, ease: MZ.EASE } );
				return;
			}
			list.forEach( function ( it, idx ) {
				listEl.appendChild( requestCard( it, idx ) );
			} );
			MZ.enter( Array.prototype.slice.call( listEl.children ), { stagger: 0.04 } );
			focus = Math.min( focus, list.length - 1 );
			markFocus();
		}
		function markFocus() {
			MZ.$$( '.mza-req', listEl ).forEach( function ( c, i ) {
				c.style.boxShadow = i === focus ? '0 0 0 2px var(--a-accent), 0 12px 30px -16px rgba(79,70,229,.5)' : '';
			} );
		}
		function remove( cardEl, it, dir ) {
			var hgt = cardEl.offsetHeight;
			MZ.anim( cardEl, { x: dir * 140, rotate: dir * 5, opacity: 0 }, { duration: 0.35, ease: [ 0.4, 0, 1, 1 ] } ).then( function () {
				cardEl.style.overflow = 'hidden';
				return MZ.anim( cardEl, { height: [ hgt + 'px', '0px' ], marginTop: [ '0px', '-12px' ], paddingTop: 0, paddingBottom: 0 }, { duration: 0.25 } );
			} ).then( function () {
				items = items.filter( function ( x ) {
					return x !== it;
				} );
				drawFilters();
				drawList();
				MZ.refreshCount();
			} );
			if ( ! MZ.ANIM ) {
				items = items.filter( function ( x ) {
					return x !== it;
				} );
				drawFilters();
				drawList();
				MZ.refreshCount();
			}
		}
		function requestCard( it ) {
			var k = KINDS[ it.kind ];
			var c = h( 'article', { class: 'mza-card mza-req', attrs: { tabindex: '0' } } );
			var acts = h( 'div', { class: 'mza-req__actions' } );
			function doit( kind, label, body, path, dir, method ) {
				return MZ.btn( label, { kind: kind, size: 'sm', onClick: function ( e ) {
					var b = e.currentTarget;
					MZ.loading( b, true );
					MZ.api( method || 'POST', path, body ).then( function () {
						remove( c, it, dir );
					} ).catch( function ( err ) {
						MZ.loading( b, false );
						MZ.fail( err );
					} );
				} } );
			}
			if ( it.kind === 'approval' ) {
				c._approve = doit( 'accent', __( 'Approve', 'memzu-membership' ), { status: 'approved' }, '/members/' + it.id, 1 );
				c._reject = doit( 'danger', __( 'Reject', 'memzu-membership' ), { status: 'rejected' }, '/members/' + it.id, -1 );
				acts.appendChild( c._approve );
				acts.appendChild( c._reject );
			} else if ( it.kind === 'unverified' ) {
				acts.appendChild( MZ.btn( __( 'Resend email', 'memzu-membership' ), { size: 'sm', icon: 'mail', onClick: function () {
					MZ.api( 'POST', '/members/' + it.id, { resend: 1 } ).then( function () {
						MZ.toast( __( 'Confirmation email sent', 'memzu-membership' ) );
					} ).catch( MZ.fail );
				} } ) );
				c._approve = doit( '', __( 'Approve anyway', 'memzu-membership' ), { status: 'approved' }, '/members/' + it.id, 1 );
				c._reject = doit( 'danger', __( 'Reject', 'memzu-membership' ), { status: 'rejected' }, '/members/' + it.id, -1 );
				acts.appendChild( c._approve );
				acts.appendChild( c._reject );
			} else if ( KINDS[ it.kind ] && KINDS[ it.kind ].actions ) {
				KINDS[ it.kind ].actions( it, doit, acts, c );
			} else if ( it.kind === 'deletion' ) {
				acts.appendChild( MZ.btn( __( 'Delete account', 'memzu-membership' ), { kind: 'danger-solid', size: 'sm', icon: 'trash', onClick: function () {
					MZ.confirm( __( 'Delete this account?', 'memzu-membership' ), __( 'This cannot be undone.', 'memzu-membership' ), { danger: true, confirm: __( 'Delete', 'memzu-membership' ) } ).then( function ( ok ) {
						if ( ok ) {
							MZ.api( 'DELETE', '/members/' + it.id ).then( function () {
								remove( c, it, -1 );
							} ).catch( MZ.fail );
						}
					} );
				} } ) );
				c._approve = doit( '', __( 'Dismiss', 'memzu-membership' ), { clear_deletion: 1 }, '/members/' + it.id, 1 );
				acts.appendChild( c._approve );
			}
			var noDetails = !! ( KINDS[ it.kind ] && KINDS[ it.kind ].noDetails );
			acts.appendChild( h( 'a', { class: 'mza-btn mza-btn--ghost mza-btn--sm', href: '#/members/' + ( noDetails ? '' : it.id ), text: __( 'Details', 'memzu-membership' ), hidden: noDetails } ) );
			acts.appendChild( h( 'span', { class: 'mza-req__hint', text: MZ.ago( it.date ) } ) );
			append( c, [
				MZ.avatar( it.avatar, 'lg' ),
				h( 'div', { class: 'mza-req__main' }, [
					h( 'div', { class: 'mza-req__title' }, [ h( 'strong', { text: it.title } ), h( 'span', { class: 'mza-chip mza-chip--' + k.chip[ 0 ], text: k.chip[ 1 ] } ) ] ),
					h( 'div', { class: 'mza-req__sub', text: it.sub } ),
					it.fields && it.fields.length ? h( 'div', { class: 'mza-req__fields' }, it.fields.map( function ( f ) {
						return h( 'span', {}, [ f.label + ': ', h( 'b', { text: f.value } ) ] );
					} ) ) : null,
					acts,
				] ),
			] );
			return c;
		}
		function append( el, kids ) {
			return MZ.append( el, kids );
		}
		function onKey( e ) {
			if ( /INPUT|TEXTAREA|SELECT/.test( ( e.target.tagName || '' ) ) || e.metaKey || e.ctrlKey ) {
				return;
			}
			var cards = MZ.$$( '.mza-req', listEl );
			if ( ! cards.length ) {
				return;
			}
			if ( e.key === 'j' ) {
				focus = Math.min( cards.length - 1, focus + 1 );
				markFocus();
				cards[ focus ].scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
			} else if ( e.key === 'k' ) {
				focus = Math.max( 0, focus - 1 );
				markFocus();
				cards[ focus ].scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
			} else if ( e.key === 'a' && cards[ focus ]._approve ) {
				cards[ focus ]._approve.click();
			} else if ( e.key === 'r' && cards[ focus ]._reject ) {
				cards[ focus ]._reject.click();
			}
		}
		document.addEventListener( 'keydown', onKey );
		listEl.appendChild( MZ.skeleton( 4, 60 ) );
		MZ.api( 'GET', '/queue' ).then( function ( res ) {
			items = res;
			drawFilters();
			drawList();
		} ).catch( MZ.fail );
		return function () {
			document.removeEventListener( 'keydown', onKey );
		};
	};

	/* ==================================================================
	 * Plans
	 * ================================================================== */
	MZ.pages.plans = function ( root, params ) {
		var plans = [];
		var grid = h( 'div', { class: 'mza-plans' } );
		root.appendChild( pageHead( __( 'Plans', 'memzu-membership' ), __( 'Free and paid memberships. Drag cards to change their order on the pricing page.', 'memzu-membership' ), [
			h( 'a', { class: 'mza-btn', href: A.pages.plans || A.siteUrl, target: '_blank', attrs: { rel: 'noopener' } }, [ MZ.ico( 'external', 'ai-sm' ), __( 'Pricing page', 'memzu-membership' ) ] ),
			MZ.btn( __( 'New plan', 'memzu-membership' ), { kind: 'primary', icon: 'plus', onClick: function () {
				editPlan( null );
			} } ),
		] ) );
		root.appendChild( grid );

		function load() {
			return MZ.api( 'GET', '/plans' ).then( function ( res ) {
				plans = res;
				A.plans = res.filter( function ( p ) {
					return p.status === 'active';
				} ).map( function ( p ) {
					return { id: p.id, name: p.name, color: p.color, price: p.price_label, type: p.type, badge: p.badge };
				} );
				draw();
				return res;
			} ).catch( MZ.fail );
		}
		function draw() {
			MZ.clear( grid );
			plans.forEach( function ( p ) {
				grid.appendChild( planCard( p ) );
			} );
			var add = h( 'button', { type: 'button', class: 'mza-card mza-plancard mza-plancard--new' }, h( 'span', {}, [ MZ.ico( 'plus' ), __( 'Create a plan', 'memzu-membership' ) ] ) );
			add.addEventListener( 'click', function () {
				editPlan( null );
			} );
			grid.appendChild( add );
			MZ.enter( Array.prototype.slice.call( grid.children ), { stagger: 0.05, y: 16 } );
		}
		function planTypes() {
			return MZ.applyFilters( 'plan.types', [ { value: 'free', label: __( 'Free', 'memzu-membership' ) }, { value: 'one_time', label: __( 'One-time', 'memzu-membership' ) } ] );
		}
		function planCard( p ) {
			var typeLabel = ( planTypes().filter( function ( t ) {
				return t.value === p.type;
			} )[ 0 ] || { label: __( 'Not on sale', 'memzu-membership' ) } ).label;
			var c = h( 'article', { class: 'mza-card mza-plancard', style: { '--pc': p.color || '#4f46e5' }, attrs: { draggable: 'true', 'data-id': String( p.id ) } }, [
				h( 'div', { class: 'mza-plancard__band' }, [
					h( 'div', { class: 'mza-row', style: { gap: '6px' } }, [
						h( 'span', { class: 'mza-chip mza-chip--plain', text: typeLabel } ),
						p.featured ? h( 'span', { class: 'mza-chip mza-chip--plain', text: '★ ' + __( 'Featured', 'memzu-membership' ) } ) : null,
						p.visibility === 'hidden' ? h( 'span', { class: 'mza-chip mza-chip--plain', text: __( 'Hidden', 'memzu-membership' ) } ) : null,
						p.status === 'archived' ? h( 'span', { class: 'mza-chip mza-chip--plain', text: __( 'Archived', 'memzu-membership' ) } ) : null,
					] ),
					h( 'span', { class: 'mza-plancard__price', text: p.price_label } ),
				] ),
				h( 'div', { class: 'mza-plancard__body' }, [
					h( 'h3', { text: p.name } ),
					h( 'p', { text: p.description || __( 'No description yet.', 'memzu-membership' ) } ),
					h( 'div', { class: 'mza-plancard__meta' }, MZ.applyFilters( 'plan.chips', [], p ).concat( [
						/* translators: %s: user role name */
						p.role ? h( 'span', { class: 'mza-chip', text: sprintf( __( 'Role: %s', 'memzu-membership' ), p.role ) } ) : null,
						/* translators: %d: number of features */
						h( 'span', { class: 'mza-chip mza-chip--plain', text: sprintf( MZ._n( '%d feature', '%d features', p.features.length, 'memzu-membership' ), p.features.length ) } ),
					] ) ),
				] ),
				h( 'div', { class: 'mza-plancard__foot' }, [
					h( 'span', { class: 'mza-members' }, [ MZ.ico( 'users', 'ai-sm' ), h( 'b', { text: String( p.members ) } ), __( 'active', 'memzu-membership' ) ] ),
					MZ.iconBtn( 'link', __( 'Copy checkout link', 'memzu-membership' ), function () {
						MZ.copy( p.url );
					} ),
					MZ.btn( __( 'Edit', 'memzu-membership' ), { size: 'sm', icon: 'pen', onClick: function () {
						editPlan( p );
					} } ),
				] ),
			] );
			// Gentle 3D tilt.
			if ( MZ.ANIM ) {
				c.addEventListener( 'pointermove', function ( e ) {
					var r = c.getBoundingClientRect();
					var px = ( e.clientX - r.left ) / r.width - 0.5;
					var py = ( e.clientY - r.top ) / r.height - 0.5;
					MZ.M.animate( c, { rotateY: px * 6, rotateX: -py * 6, y: -3 }, { type: 'spring', stiffness: 300, damping: 24 } );
				} );
				c.addEventListener( 'pointerleave', function () {
					MZ.M.animate( c, { rotateY: 0, rotateX: 0, y: 0 }, { type: 'spring', stiffness: 260, damping: 20 } );
				} );
			}
			// Drag to reorder.
			c.addEventListener( 'dragstart', function ( e ) {
				c.style.opacity = '0.4';
				e.dataTransfer.effectAllowed = 'move';
				grid._drag = c;
			} );
			c.addEventListener( 'dragend', function () {
				c.style.opacity = '';
				grid._drag = null;
				var ids = MZ.$$( '.mza-plancard[data-id]', grid ).map( function ( x ) {
					return parseInt( x.dataset.id, 10 );
				} );
				MZ.api( 'POST', '/plans/reorder', { ids: ids } ).then( function () {
					MZ.toast( __( 'Order saved', 'memzu-membership' ) );
				} ).catch( MZ.fail );
			} );
			c.addEventListener( 'dragover', function ( e ) {
				e.preventDefault();
				var drag = grid._drag;
				if ( ! drag || drag === c ) {
					return;
				}
				var r = c.getBoundingClientRect();
				var after = e.clientX > r.left + r.width / 2;
				var first = MZ.$$( '.mza-plancard[data-id]', grid ).map( function ( x ) {
					return x.getBoundingClientRect();
				} );
				grid.insertBefore( drag, after ? c.nextSibling : c );
				// FLIP the siblings into place.
				MZ.$$( '.mza-plancard[data-id]', grid ).forEach( function ( x, i ) {
					var last = x.getBoundingClientRect();
					var prev = first[ i ];
					if ( prev && x !== drag && ( prev.left !== last.left || prev.top !== last.top ) ) {
						MZ.anim( x, { x: [ prev.left - last.left, 0 ], y: [ prev.top - last.top, 0 ] }, { type: 'spring', stiffness: 400, damping: 32 } );
					}
				} );
			} );
			return c;
		}

		function editPlan( plan ) {
			var p = plan ? JSON.parse( JSON.stringify( plan ) ) : MZ.applyFilters( 'plan.defaults', { name: '', description: '', type: 'one_time', price: 10, duration: 0, duration_unit: 'month', role: '', features: [], color: '#4f46e5', featured: false, visibility: 'public', status: 'active', redirect_url: '' } );
			var preview = h( 'div' );
			var form = h( 'div', { class: 'mza-stack' } );
			var cond = h( 'div', { class: 'mza-stack' } );

			function drawPreview() {
				MZ.clear( preview );
				var free = MZ.applyFilters( 'plan.previewFree', p.type === 'free' || ! Number( p.price ), p );
				var unit = { day: __( 'day', 'memzu-membership' ), week: __( 'week', 'memzu-membership' ), month: __( 'month', 'memzu-membership' ), year: __( 'year', 'memzu-membership' ) };
				var per = p.type === 'one_time' && p.duration ? sprintf( /* translators: 1: number, 2: period such as days or months */ __( 'for %1$d %2$s', 'memzu-membership' ), p.duration, unit[ p.duration_unit ] + ( p.duration > 1 ? 's' : '' ) ) : free ? __( 'forever', 'memzu-membership' ) : __( 'one-time, lifetime access', 'memzu-membership' );
				per = MZ.applyFilters( 'plan.previewPer', per, p, unit );
				var extra = MZ.applyFilters( 'plan.previewExtra', '', p );
				var cta = MZ.applyFilters( 'plan.previewCta', free ? __( 'Join for free', 'memzu-membership' ) : __( 'Get started', 'memzu-membership' ), p, free );
				var cardEl = h( 'div', { class: 'mz-ui mz-pricing' }, h( 'article', { class: 'mz-plan' + ( p.featured ? ' is-featured' : '' ), style: { '--mz-plan': p.color || '#4f46e5' } }, [
					p.featured ? h( 'span', { class: 'mz-plan__ribbon', text: __( 'Most popular', 'memzu-membership' ) } ) : null,
					h( 'h3', { class: 'mz-plan__name', text: p.name || __( 'Plan name', 'memzu-membership' ) } ),
					h( 'p', { class: 'mz-plan__desc', text: p.description || __( 'A short description of what members get.', 'memzu-membership' ) } ),
					h( 'div', { class: 'mz-plan__price' }, [ h( 'strong', { text: free ? __( 'Free', 'memzu-membership' ) : MZ.money( p.price ) } ), h( 'span', { text: per } ) ] ),
					extra ? h( 'p', { class: 'mz-plan__extra', text: extra } ) : null,
					h( 'ul', { class: 'mz-plan__features' }, ( p.features.length ? p.features : [ __( 'Add features on the left', 'memzu-membership' ) ] ).map( function ( f ) {
						return h( 'li', { html: '<svg class="mz-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>' }, h( 'span', { text: f } ) );
					} ) ),
					h( 'a', { class: 'mz-btn mz-btn--primary mz-btn--block', text: cta } ),
				] ) );
				preview.appendChild( cardEl );
			}

			function drawCond() {
				MZ.clear( cond );
				if ( p.type === 'free' ) {
					cond.appendChild( h( 'p', { class: 'mza-help', text: __( 'Free plans are great for a community tier or a lead magnet. Members join instantly.', 'memzu-membership' ) } ) );
				} else {
					cond.appendChild( h( 'div', { class: 'mza-row' }, [
						MZ.field( __( 'Price', 'memzu-membership' ), h( 'div', { class: 'mza-affix' }, [ h( 'span', { text: A.symbol } ), MZ.input( p.price, function ( v ) {
							p.price = v;
							drawPreview();
						}, { type: 'number', min: 0, step: '0.01' } ) ] ) ),
					] ) );
					// Plan types added by extensions bring their own fields (return an array of nodes).
					var typeFields = MZ.applyFilters( 'plan.typeFields', null, p, drawPreview );
					if ( typeFields ) {
						typeFields.forEach( function ( node ) {
							cond.appendChild( node );
						} );
					} else {
						var lifetime = ! p.duration;
						var dur = h( 'div', { class: 'mza-row', style: { flexWrap: 'nowrap', gap: '6px' }, hidden: lifetime }, [ MZ.input( p.duration || 1, function ( v ) {
							p.duration = Math.max( 1, v || 1 );
							drawPreview();
						}, { type: 'number', min: 1 } ), MZ.select( p.duration_unit, [ { value: 'day', label: __( 'Day(s)', 'memzu-membership' ) }, { value: 'week', label: __( 'Week(s)', 'memzu-membership' ) }, { value: 'month', label: __( 'Month(s)', 'memzu-membership' ) }, { value: 'year', label: __( 'Year(s)', 'memzu-membership' ) } ], function ( v ) {
							p.duration_unit = v;
							drawPreview();
						} ) ] );
						cond.appendChild( MZ.toggle( __( 'Lifetime access', 'memzu-membership' ), lifetime, function ( v ) {
							p.duration = v ? 0 : 12;
							p.duration_unit = v ? p.duration_unit : 'month';
							drawCond();
							drawPreview();
						}, __( 'Turn off to give access for a fixed time.', 'memzu-membership' ) ) );
						cond.appendChild( dur );
					}
				}
			}

			var featList = h( 'div', { class: 'mza-feature-list' } );
			function drawFeatures() {
				MZ.clear( featList );
				p.features.forEach( function ( f, i ) {
					var inp = MZ.input( f, function ( v ) {
						p.features[ i ] = v;
						drawPreview();
					} );
					featList.appendChild( h( 'div', { class: 'mza-row' }, [ inp, MZ.iconBtn( 'trash', __( 'Remove', 'memzu-membership' ), function () {
						p.features.splice( i, 1 );
						drawFeatures();
						drawPreview();
					} ) ] ) );
				} );
			}
			drawFeatures();

			form.appendChild( MZ.field( __( 'Name', 'memzu-membership' ), MZ.input( p.name, function ( v ) {
				p.name = v;
				drawPreview();
			}, { placeholder: __( 'e.g. Pro', 'memzu-membership' ) } ) ) );
			form.appendChild( MZ.field( __( 'Description', 'memzu-membership' ), MZ.textarea( p.description, function ( v ) {
				p.description = v;
				drawPreview();
			}, { rows: 2 } ) ) );
			form.appendChild( MZ.field( __( 'Type', 'memzu-membership' ), MZ.segmented( p.type, planTypes(), function ( v ) {
				p.type = v;
				if ( v === 'free' ) {
					p.price = 0;
				} else if ( ! Number( p.price ) ) {
					p.price = 10;
				}
				drawCond();
				drawPreview();
				MZ.anim( cond, { opacity: [ 0, 1 ], y: [ -6, 0 ] }, { duration: 0.25 } );
			}, true ) ) );
			form.appendChild( cond );
			form.appendChild( MZ.field( __( 'Features', 'memzu-membership' ), h( 'div', {}, [ featList, MZ.btn( __( 'Add feature', 'memzu-membership' ), { size: 'sm', icon: 'plus', onClick: function () {
				p.features.push( '' );
				drawFeatures();
				var last = featList.lastChild && featList.lastChild.querySelector( 'input' );
				if ( last ) {
					last.focus();
				}
			} } ) ] ) ) );
			form.appendChild( MZ.field( __( 'Color', 'memzu-membership' ), MZ.color( p.color || '#4f46e5', function ( v ) {
				p.color = v;
				drawPreview();
			} ) ) );
			form.appendChild( h( 'div', {}, [
				MZ.toggle( __( 'Highlight as most popular', 'memzu-membership' ), p.featured, function ( v ) {
					p.featured = v;
					drawPreview();
				} ),
				MZ.toggle( __( 'Show on the pricing page', 'memzu-membership' ), p.visibility !== 'hidden', function ( v ) {
					p.visibility = v ? 'public' : 'hidden';
				}, __( 'Hidden plans still work with a direct checkout link.', 'memzu-membership' ) ),
				MZ.toggle( __( 'Accept new members', 'memzu-membership' ), p.status !== 'archived', function ( v ) {
					p.status = v ? 'active' : 'archived';
				}, __( 'Archived plans keep existing members.', 'memzu-membership' ) ),
			] ) );
			form.appendChild( MZ.field( __( 'Give members this role', 'memzu-membership' ), MZ.select( p.role, [ { value: '', label: __( 'Keep their current role', 'memzu-membership' ) } ].concat( A.roles.filter( function ( r ) {
				return r.safe;
			} ) ), function ( v ) {
				p.role = v;
			} ), __( 'Added while the membership is active and removed when it ends.', 'memzu-membership' ) ) );
			form.appendChild( MZ.field( __( 'After purchase, send members to', 'memzu-membership' ), MZ.input( p.redirect_url, function ( v ) {
				p.redirect_url = v;
			}, { type: 'url', placeholder: __( 'Account page (default)', 'memzu-membership' ) } ) ) );
			drawCond();
			drawPreview();

			var saveBtn = MZ.btn( plan ? __( 'Save plan', 'memzu-membership' ) : __( 'Create plan', 'memzu-membership' ), { kind: 'primary' } );
			var foot = [
				plan ? MZ.btn( __( 'Delete', 'memzu-membership' ), { kind: 'danger', icon: 'trash', onClick: function () {
					MZ.confirm( __( 'Delete this plan?', 'memzu-membership' ), plan.members ? __( 'It has members, so it will be archived instead: current members keep access, nobody new can join.', 'memzu-membership' ) : __( 'This cannot be undone.', 'memzu-membership' ), { danger: true, confirm: __( 'Delete', 'memzu-membership' ) } ).then( function ( ok ) {
						if ( ! ok ) {
							return;
						}
						MZ.api( 'DELETE', '/plans/' + plan.id ).then( function ( r ) {
							MZ.toast( r.result === 'archived' ? __( 'Plan archived', 'memzu-membership' ) : __( 'Plan deleted', 'memzu-membership' ) );
							dr.close();
							load();
						} ).catch( MZ.fail );
					} );
				} } ) : null,
				h( 'span', { style: { flex: '1' } } ),
				MZ.btn( __( 'Cancel', 'memzu-membership' ), { onClick: function () {
					dr.close();
				} } ),
				saveBtn,
			];
			var dr = MZ.drawer( {
				title: plan ? __( 'Edit plan', 'memzu-membership' ) : __( 'New plan', 'memzu-membership' ),
				width: 940,
				body: h( 'div', { class: 'mza-grid mza-grid--2', style: { alignItems: 'start' } }, [ form, h( 'div', { class: 'mza-preview-wrap' }, [ h( 'p', { class: 'mza-help', style: { marginBottom: '10px' }, text: __( 'Live preview', 'memzu-membership' ) } ), preview ] ) ] ),
				foot: foot,
				onClose: function () {
					if ( /#\/plans\/./.test( w.location.hash ) ) {
						MZ.navigate( 'plans', true );
					}
				},
			} );
			saveBtn.addEventListener( 'click', function () {
				if ( ! p.name.trim() ) {
					MZ.toast( __( 'Give the plan a name.', 'memzu-membership' ), 'error' );
					return;
				}
				MZ.loading( saveBtn, true );
				p.features = p.features.filter( function ( f ) {
					return String( f ).trim();
				} );
				MZ.api( 'POST', '/plans' + ( plan ? '/' + plan.id : '' ), p ).then( function () {
					MZ.toast( plan ? __( 'Plan saved', 'memzu-membership' ) : __( 'Plan created', 'memzu-membership' ) );
					dr.close();
					load();
				} ).catch( function ( e ) {
					MZ.loading( saveBtn, false );
					MZ.fail( e );
				} );
			} );
		}

		function onParams( prm ) {
			if ( prm[ 0 ] === 'new' ) {
				editPlan( null );
			} else if ( prm[ 0 ] ) {
				var found = plans.filter( function ( x ) {
					return String( x.id ) === prm[ 0 ];
				} )[ 0 ];
				if ( found ) {
					editPlan( found );
				}
			}
		}
		MZ.pages.plans.onParams = onParams;
		grid.appendChild( MZ.skeleton( 3, 120 ) );
		load().then( function () {
			onParams( params );
		} );
	};
	MZ.pages.plans.keepAlive = true;

	/* ==================================================================
	 * Welcome (after activation)
	 * ================================================================== */
	MZ.pages.welcome = function ( root ) {
		var orbs = [
			h( 'span', { class: 'mza-hello__orb', style: { width: '380px', height: '380px', left: '-120px', top: '-200px', background: '#4f46e5' } } ),
			h( 'span', { class: 'mza-hello__orb', style: { width: '300px', height: '300px', right: '-80px', bottom: '-180px', background: '#db2777', opacity: '0.5' } } ),
		];
		var steps = [
			[ 'form', __( 'Design your forms', 'memzu-membership' ), __( 'Drag fields into place and pick a style.', 'memzu-membership' ), 'forms' ],
			[ 'crown', __( 'Create plans', 'memzu-membership' ), __( 'Free or paid.', 'memzu-membership' ), 'plans' ],
			[ 'card', __( 'Connect payments', 'memzu-membership' ), __( 'Connect your PayPal account.', 'memzu-membership' ), 'settings/payments' ],
			[ 'lock', __( 'Protect content', 'memzu-membership' ), __( 'Lock posts, categories or whole sections.', 'memzu-membership' ), 'access' ],
		];
		var logo = h( 'span', { class: 'mza-logo', style: { width: '56px', height: '56px', borderRadius: '18px', margin: '0 auto 18px' }, html: MZ.icon( 'logo' ) } );
		var box = h( 'div', { class: 'mza-welcome' }, orbs.concat( [
			logo,
			h( 'h1', { text: __( 'Welcome to Memzu', 'memzu-membership' ) } ),
			h( 'p', { text: __( 'Your login, registration, account, pricing and checkout pages are ready. Here is what to do next.', 'memzu-membership' ) } ),
			h( 'div', { class: 'mza-welcome__grid' }, steps.map( function ( s ) {
				return h( 'a', { class: 'mza-welcome__card', href: '#/' + s[ 3 ] }, [ MZ.ico( s[ 0 ] ), h( 'strong', { text: s[ 1 ] } ), h( 'span', { text: s[ 2 ] } ) ] );
			} ) ),
			h( 'div', { style: { marginTop: '26px' } }, MZ.btn( __( 'Go to the dashboard', 'memzu-membership' ), { kind: 'accent', size: 'lg', onClick: function () {
				MZ.navigate( '' );
			} } ) ),
		] ) );
		root.appendChild( box );
		MZ.anim( logo, { scale: [ 0.3, 1.1, 1 ], rotate: [ -30, 0 ] }, { duration: 0.8, ease: MZ.EASE } );
		MZ.enter( MZ.$$( '.mza-welcome__card', box ), { stagger: 0.07, delay: 0.3, y: 20 } );
		orbs.forEach( function ( o, i ) {
			MZ.anim( o, { x: [ 0, i ? -40 : 50, 0 ], y: [ 0, i ? 30 : -20, 0 ] }, { duration: 10 + i * 4, repeat: Infinity, ease: 'easeInOut' } );
		} );
	};

	MZ.memberPage = function () {
		return memberPage;
	};
} )( window );
