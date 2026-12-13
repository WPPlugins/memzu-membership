/**
 * Memzu admin — Payments, Forms, Content access, Emails, Settings.
 */
( function ( w ) {
	'use strict';

	var MZ = w.MZ;
	var A = MZ.A;
	var h = MZ.h;
	var __ = MZ.__;
	var sprintf = MZ.sprintf;
	var pageHead = MZ.pageHead;
	var card = MZ.card;

	function planOptions() {
		return A.plans.map( function ( p ) {
			return { value: p.id, label: p.name, color: p.color };
		} );
	}

	/* ==================================================================
	 * Payments
	 * ================================================================== */
	MZ.pages.payments = function ( root, params ) {
		var state = { page: 1, status: '', gateway: '', search: '' };
		var summary = h( 'div', { class: 'mza-grid mza-grid--kpi', style: { marginBottom: '16px' } } );
		var tableHost = h( 'div', { class: 'mza-table-wrap' } );
		var pager = h( 'div', { class: 'mza-pager' } );
		var search = h( 'input', { type: 'search', placeholder: __( 'Invoice, transaction or member', 'memzu-membership' ) } );
		var statusSeg = MZ.segmented( '', [
			{ value: '', label: __( 'All', 'memzu-membership' ) },
			{ value: 'completed', label: __( 'Paid', 'memzu-membership' ) },
			{ value: 'pending', label: __( 'Pending', 'memzu-membership' ) },
			{ value: 'refunded', label: __( 'Refunded', 'memzu-membership' ) },
			{ value: 'failed', label: __( 'Failed', 'memzu-membership' ) },
		], function ( v ) {
			state.status = v;
			state.page = 1;
			load();
		} );
		var gw = MZ.select( '', [ { value: '', label: __( 'All methods', 'memzu-membership' ) } ].concat( MZ.applyFilters( 'payments.methods', [ { value: 'paypal', label: 'PayPal' } ] ), [ { value: 'manual', label: __( 'Manual', 'memzu-membership' ) }, { value: 'free', label: __( 'Free', 'memzu-membership' ) } ] ), function ( v ) {
			state.gateway = v;
			state.page = 1;
			load();
		} );
		gw.style.width = 'auto';
		root.appendChild( pageHead( __( 'Payments', 'memzu-membership' ), __( 'Every charge, renewal and refund.', 'memzu-membership' ) ) );
		root.appendChild( summary );
		root.appendChild( h( 'section', { class: 'mza-card' }, [ h( 'div', { class: 'mza-toolbar' }, [ statusSeg, h( 'label', { class: 'mza-search' }, [ MZ.ico( 'search' ), search ] ), h( 'div', { style: { marginLeft: 'auto' } }, gw ) ] ), tableHost, pager ] ) );
		var t;
		search.addEventListener( 'input', function () {
			clearTimeout( t );
			t = setTimeout( function () {
				state.search = search.value.trim();
				state.page = 1;
				load();
			}, 300 );
		} );

		var drawnSummary = false;
		function drawSummary( sums ) {
			if ( drawnSummary ) {
				return;
			}
			drawnSummary = true;
			var defs = [
				[ 'completed', __( 'Collected', 'memzu-membership' ), 'dollar', '#059669', '#ecfdf5' ],
				[ 'pending', __( 'Pending', 'memzu-membership' ), 'clock', '#d97706', '#fffbeb' ],
				[ 'refunded', __( 'Refunded', 'memzu-membership' ), 'refresh', '#7c3aed', '#f5f3ff' ],
				[ 'failed', __( 'Failed', 'memzu-membership' ), 'alert', '#e11d48', '#fff1f2' ],
			];
			defs.forEach( function ( d ) {
				var s = sums[ d[ 0 ] ] || { count: 0, sum: 0 };
				var val = h( 'div', { class: 'mza-kpi__value', text: '0' } );
				summary.appendChild( h( 'div', { class: 'mza-card mza-kpi', style: { '--kc': d[ 3 ], '--kc-soft': d[ 4 ] } }, [
					h( 'div', { class: 'mza-kpi__top' }, h( 'span', { class: 'mza-kpi__label' }, [ h( 'span', { class: 'mza-kpi__icon', html: MZ.icon( d[ 2 ] ) } ), d[ 1 ] ] ) ),
					val,
					/* translators: %d: number of payments */
					h( 'div', { class: 'mza-kpi__foot', text: sprintf( MZ._n( '%d payment', '%d payments', s.count, 'memzu-membership' ), s.count ) } ),
				] ) );
				MZ.countUp( val, s.sum, MZ.money );
			} );
			MZ.enter( Array.prototype.slice.call( summary.children ), { stagger: 0.05 } );
		}

		function load() {
			if ( ! tableHost.firstChild ) {
				tableHost.appendChild( MZ.skeleton( 8, 22 ) );
			}
			tableHost.style.opacity = '0.6';
			MZ.api( 'GET', '/payments' + MZ.qs( { page: state.page, status: state.status, gateway: state.gateway, search: state.search, per_page: 20 } ) ).then( function ( res ) {
				tableHost.style.opacity = '';
				drawSummary( res.sums );
				MZ.clear( tableHost );
				if ( ! res.items.length ) {
					tableHost.appendChild( MZ.empty( 'card', __( 'No payments yet', 'memzu-membership' ), __( 'Once members pay for a plan, the payments show up here.', 'memzu-membership' ) ) );
				} else {
					var tbody = h( 'tbody' );
					res.items.forEach( function ( p ) {
						var tr = h( 'tr', { class: 'is-click' }, [
							h( 'td', {}, h( 'strong', { text: p.invoice, style: { color: 'var(--a-ink)' } } ) ),
							h( 'td', {}, p.user ? h( 'div', { class: 'mza-who' }, [ MZ.avatar( p.user.avatar, 'sm' ), h( 'div', {}, [ h( 'strong', { text: p.user.name } ), h( 'span', { text: p.user.email } ) ] ) ] ) : '—' ),
							h( 'td', {}, p.plan ? MZ.planTag( p.plan ) : '—' ),
							h( 'td', { class: 'is-num' }, h( 'strong', { text: p.amount_label, style: { color: 'var(--a-ink)' } } ) ),
							h( 'td', { text: p.gateway_label + ( p.kind === 'renewal' ? ' · ' + __( 'renewal', 'memzu-membership' ) : '' ) } ),
							h( 'td', {}, MZ.chip( p.status ) ),
							h( 'td', { text: MZ.date( p.created_at ) } ),
						] );
						tr.addEventListener( 'click', function () {
							openPayment( p );
						} );
						tbody.appendChild( tr );
					} );
					tableHost.appendChild( h( 'table', { class: 'mza-table' }, [
						h( 'thead', {}, h( 'tr', {}, [ __( 'Invoice', 'memzu-membership' ), __( 'Member', 'memzu-membership' ), __( 'Plan', 'memzu-membership' ), __( 'Amount', 'memzu-membership' ), __( 'Method', 'memzu-membership' ), __( 'Status', 'memzu-membership' ), __( 'Date', 'memzu-membership' ) ].map( function ( l, i ) {
							return h( 'th', { text: l, class: i === 3 ? 'is-num' : '' } );
						} ) ) ),
						tbody,
					] ) );
					MZ.enter( Array.prototype.slice.call( tbody.children ), { stagger: 0.015, y: 6 } );
				}
				MZ.clear( pager );
				var pages = Math.max( 1, Math.ceil( res.total / 20 ) );
				/* translators: %d: number of payments */
				pager.appendChild( h( 'span', { text: sprintf( MZ._n( '%d payment', '%d payments', res.total, 'memzu-membership' ), res.total ) } ) );
				var prev = MZ.btn( '', { icon: 'arrowLeft', size: 'sm', onClick: function () {
					state.page--;
					load();
				} } );
				var next = MZ.btn( '', { icon: 'arrowRight', size: 'sm', onClick: function () {
					state.page++;
					load();
				} } );
				prev.disabled = state.page <= 1;
				next.disabled = state.page >= pages;
				/* translators: 1: current page, 2: number of pages */
				pager.appendChild( h( 'div', { class: 'mza-row' }, [ prev, h( 'span', { text: sprintf( __( 'Page %1$d of %2$d', 'memzu-membership' ), state.page, pages ) } ), next ] ) );
			} ).catch( MZ.fail );
		}

		function openPayment( p ) {
			var note = p.note;
			function act( body, msg ) {
				return MZ.api( 'POST', '/payments/' + p.id, body ).then( function ( np ) {
					MZ.toast( msg );
					dr.close();
					load();
					MZ.refreshCount();
					return np;
				} ).catch( MZ.fail );
			}
			var facts = [
				[ __( 'Amount', 'memzu-membership' ), p.amount_label ],
				[ __( 'Status', 'memzu-membership' ), MZ.chip( p.status ) ],
				[ __( 'Subtotal', 'memzu-membership' ), MZ.money( p.subtotal ) ],
			].concat( ( p.rows || [] ).map( function ( r ) {
				return [ r[ 0 ], r[ 1 ] ];
			} ) ).concat( [
				[ __( 'Method', 'memzu-membership' ), p.gateway_label ],
				[ __( 'Created', 'memzu-membership' ), MZ.date( p.created_at, true ) ],
				[ __( 'Paid', 'memzu-membership' ), p.paid_at ? MZ.date( p.paid_at, true ) : '—' ],
				[ __( 'Transaction', 'memzu-membership' ), p.txn || '—' ],
				[ __( 'Type', 'memzu-membership' ), p.kind === 'renewal' ? __( 'Renewal', 'memzu-membership' ) : __( 'First payment', 'memzu-membership' ) ],
			] );
			var actions = [];
			if ( p.status === 'pending' ) {
				actions.push( MZ.btn( __( 'Mark as paid', 'memzu-membership' ), { kind: 'accent', icon: 'check', onClick: function () {
					act( { action: 'paid' }, __( 'Payment marked as paid. The membership is active.', 'memzu-membership' ) );
				} } ) );
				actions.push( MZ.btn( __( 'Cancel', 'memzu-membership' ), { kind: 'danger', onClick: function () {
					act( { action: 'cancel' }, __( 'Payment cancelled', 'memzu-membership' ) );
				} } ) );
			}
			if ( p.status === 'completed' && p.amount > 0 ) {
				actions.push( MZ.btn( __( 'Refund', 'memzu-membership' ), { kind: 'danger', icon: 'refresh', onClick: function () {
					MZ.confirm( __( 'Refund this payment?', 'memzu-membership' ), ( A.offlineGateways || [ 'manual', 'free' ] ).indexOf( p.gateway ) === -1 ? __( 'The money is sent back through the payment provider and the membership ends.', 'memzu-membership' ) : __( 'Send the money back yourself; this marks it refunded and ends the membership.', 'memzu-membership' ), { danger: true, confirm: __( 'Refund', 'memzu-membership' ) } ).then( function ( ok ) {
						if ( ok ) {
							act( { action: 'refund' }, __( 'Payment refunded', 'memzu-membership' ) );
						}
					} );
				} } ) );
			}
			var dr = MZ.drawer( {
				title: p.invoice,
				width: 520,
				body: [
					p.user ? h( 'a', { class: 'mza-profile-head', href: '#/members/' + p.user.id }, [ MZ.avatar( p.user.avatar, 'lg' ), h( 'div', {}, [ h( 'h2', { text: p.user.name } ), h( 'p', { text: p.user.email } ) ] ) ] ) : null,
					h( 'dl', { class: 'mza-facts' }, facts.map( function ( f ) {
						return h( 'div', {}, [ h( 'dt', { text: f[ 0 ] } ), h( 'dd', {}, f[ 1 ] ) ] );
					} ) ),
					MZ.field( __( 'Private note', 'memzu-membership' ), MZ.textarea( note, function ( v ) {
						note = v;
					}, { rows: 3 } ) ),
					MZ.btn( __( 'Save note', 'memzu-membership' ), { size: 'sm', onClick: function () {
						MZ.api( 'POST', '/payments/' + p.id, { action: 'note', note: note } ).then( function () {
							MZ.toast( __( 'Note saved', 'memzu-membership' ) );
						} ).catch( MZ.fail );
					} } ),
				],
				foot: [ h( 'a', { class: 'mza-btn', href: p.invoice_url, target: '_blank', attrs: { rel: 'noopener' } }, [ MZ.ico( 'receipt', 'ai-sm' ), __( 'Invoice', 'memzu-membership' ) ] ), h( 'span', { style: { flex: '1' } } ) ].concat( actions ),
				onClose: function () {
					if ( /#\/payments\/./.test( w.location.hash ) ) {
						MZ.navigate( 'payments', true );
					}
				},
			} );
		}
		MZ.pages.payments.onParams = function ( prm ) {
			if ( prm[ 0 ] ) {
				MZ.api( 'GET', '/payments' + MZ.qs( { search: '', per_page: 100 } ) ).then( function ( res ) {
					var p = res.items.filter( function ( x ) {
						return String( x.id ) === prm[ 0 ];
					} )[ 0 ];
					if ( p ) {
						openPayment( p );
					}
				} );
			}
		};
		load();
		MZ.pages.payments.onParams( params );
	};
	MZ.pages.payments.keepAlive = true;

	/* ==================================================================
	 * Forms
	 * ================================================================== */
	MZ.pages.forms = function ( root, params ) {
		var grid = h( 'div', { class: 'mza-forms' } );
		root.appendChild( pageHead( __( 'Forms', 'memzu-membership' ), __( 'Your login and sign-up forms. Click a form to edit it.', 'memzu-membership' ), [ MZ.btn( __( 'New form', 'memzu-membership' ), { kind: 'primary', icon: 'plus', onClick: create } ) ] ) );
		root.appendChild( grid );

		function builder( id ) {
			w.location.href = A.builderUrl + '&form=' + id;
		}
		function load() {
			MZ.clear( grid );
			grid.appendChild( MZ.skeleton( 3, 120 ) );
			MZ.api( 'GET', '/forms' ).then( function ( res ) {
				MZ.clear( grid );
				var defaults = res.defaults || {};
				if ( ! res.items.length ) {
					grid.appendChild( h( 'section', { class: 'mza-card', style: { gridColumn: '1 / -1' } }, MZ.empty( 'form', __( 'No forms yet', 'memzu-membership' ), __( 'Start with a template — you get a login and a sign-up form that match.', 'memzu-membership' ), MZ.btn( __( 'Create a form', 'memzu-membership' ), { kind: 'primary', onClick: create } ) ) ) );
					return;
				}
				res.items.forEach( function ( f ) {
					grid.appendChild( formCard( f, parseInt( defaults[ f.type ], 10 ) === f.id ) );
				} );
				MZ.enter( Array.prototype.slice.call( grid.children ), { stagger: 0.05, y: 16 } );
				// Real previews.
				res.items.forEach( function ( f ) {
					MZ.api( 'GET', '/forms/' + f.id ).then( function ( full ) {
						var host = grid.querySelector( '[data-preview="' + f.id + '"]' );
						if ( host ) {
							var node = MZ.templatePreview( full.schema, host.clientWidth || 320 );
							host.appendChild( node );
							MZ.anim( node, { opacity: [ 0, 1 ], y: [ 10, 0 ] }, { duration: 0.4 } );
						}
					} );
				} );
			} ).catch( MZ.fail );
		}
		function formCard( f, isDefault ) {
			var st = f.stats;
			var prev = h( 'div', { class: 'mza-formcard__preview', style: { '--fc': f.accent || A.brand }, attrs: { 'data-preview': String( f.id ) }, on: { click: function () {
				builder( f.id );
			} } } );
			var where = f.pages && f.pages.length ? h( 'div', { class: 'mza-formcard__where is-live' }, [ h( 'span', { class: 'mza-dot' } ), __( 'Live on', 'memzu-membership' ) + ' ' ].concat( f.pages.slice( 0, 2 ).map( function ( p, i ) {
				return h( 'a', { href: p.url, target: '_blank', attrs: { rel: 'noopener' }, text: ( i ? ', ' : '' ) + p.title } );
			} ) ).concat( f.pages.length > 2 ? [ ' +' + ( f.pages.length - 2 ) ] : [] ) ) : h( 'div', { class: 'mza-formcard__where' }, [ h( 'span', { class: 'mza-dot' } ), __( 'Not on any page yet', 'memzu-membership' ) ] );
			return h( 'article', { class: 'mza-card mza-formcard' }, [
				prev,
				h( 'div', { class: 'mza-formcard__body' }, [
					h( 'div', { class: 'mza-formcard__title' }, [
						h( 'span', { class: 'mza-chip ' + ( f.type === 'login' ? 'mza-chip--blue' : 'mza-chip--violet' ), text: f.type === 'login' ? __( 'Login', 'memzu-membership' ) : __( 'Sign up', 'memzu-membership' ) } ),
						h( 'h3', { text: f.title } ),
						f.status === 'draft' ? h( 'span', { class: 'mza-chip mza-chip--amber', text: __( 'Draft', 'memzu-membership' ) } ) : null,
					] ),
					where,
					st ? h( 'div', { class: 'mza-formcard__stats' }, [
						h( 'div', {}, [ h( 'b', { text: String( st.views ) } ), h( 'span', { text: __( 'Views', 'memzu-membership' ) } ) ] ),
						h( 'div', {}, [ h( 'b', { text: String( st.submits ) } ), h( 'span', { text: f.type === 'login' ? __( 'Logins', 'memzu-membership' ) : __( 'Sign-ups', 'memzu-membership' ) } ) ] ),
						h( 'div', {}, [ h( 'b', { text: st.rate + '%' } ), h( 'span', { text: __( 'Conversion', 'memzu-membership' ) } ) ] ),
					] ) : null,
				] ),
				h( 'div', { class: 'mza-formcard__foot' }, [
					MZ.btn( __( 'Edit', 'memzu-membership' ), { size: 'sm', kind: 'primary', icon: 'pen', onClick: function () {
						builder( f.id );
					} } ),
					/* translators: %s: form type, login or sign-up */
					f.pair ? MZ.iconBtn( 'layers', sprintf( __( 'Edit the matching %s form', 'memzu-membership' ), f.pair.type === 'login' ? __( 'login', 'memzu-membership' ) : __( 'sign-up', 'memzu-membership' ) ), function () {
						builder( f.pair.id );
					} ) : null,
					h( 'span', { class: 'mza-grow' } ),
					MZ.iconBtn( 'link', __( 'Copy shortcode', 'memzu-membership' ) + ' ' + f.shortcode, function () {
						MZ.copy( f.shortcode );
					} ),
					MZ.iconBtn( 'copy', __( 'Duplicate', 'memzu-membership' ), function () {
						MZ.api( 'POST', '/forms/' + f.id + '/duplicate' ).then( function () {
							MZ.toast( __( 'Form duplicated', 'memzu-membership' ) );
							load();
						} ).catch( MZ.fail );
					} ),
					isDefault ? null : MZ.iconBtn( 'trash', __( 'Delete', 'memzu-membership' ), function () {
						MZ.confirm( __( 'Delete this form?', 'memzu-membership' ), f.pages && f.pages.length ? sprintf( /* translators: %s: page title */ __( 'It is on “%s”. That page will show nothing.', 'memzu-membership' ), f.pages[ 0 ].title ) : __( 'It is not used on any page.', 'memzu-membership' ), { danger: true, confirm: __( 'Delete', 'memzu-membership' ) } ).then( function ( ok ) {
							if ( ok ) {
								MZ.api( 'DELETE', '/forms/' + f.id ).then( load ).catch( MZ.fail );
							}
						} );
					} ),
				] ),
			] );
		}
		function create() {
			MZ.newFormDialog( {
				onCreated: function ( f ) {
					builder( f.id );
				},
				onDone: load,
			} );
			if ( /#\/forms\/./.test( w.location.hash ) ) {
				MZ.navigate( 'forms', true );
			}
		}

		MZ.pages.forms.onParams = function ( prm ) {
			if ( prm[ 0 ] === 'new' ) {
				create();
			}
		};
		load();
		MZ.pages.forms.onParams( params );
	};
	MZ.pages.forms.keepAlive = true;

	/* ==================================================================
	 * Content access
	 * ================================================================== */
	MZ.pages.access = function ( root, params ) {
		var data = null;
		var rules = [];
		var list = h( 'div' );
		var protectedHost = h( 'div' );
		var saveBtn = MZ.btn( __( 'Save rules', 'memzu-membership' ), { kind: 'primary', icon: 'check', onClick: save } );
		root.appendChild( pageHead( __( 'Content access', 'memzu-membership' ), __( 'Decide who can see what. Rules apply to whole sections; single posts can be set in their editor.', 'memzu-membership' ), [ MZ.btn( __( 'Add rule', 'memzu-membership' ), { icon: 'plus', onClick: function () {
			addRule();
		} } ), saveBtn ] ) );
		root.appendChild( list );
		root.appendChild( h( 'div', { style: { marginTop: '24px' } }, [
			h( 'div', { class: 'mza-grid mza-grid--2' }, [
				card( __( 'Protected one by one', 'memzu-membership' ), __( 'Posts and pages with their own setting in the “Who can see this?” box.', 'memzu-membership' ), protectedHost ),
				card( __( 'Protect part of a page', 'memzu-membership' ), __( 'Wrap any content in this shortcode.', 'memzu-membership' ), [
					h( 'pre', { class: 'mza-code', style: { display: 'block', maxWidth: 'none', height: 'auto', padding: '12px', whiteSpace: 'pre-wrap', cursor: 'text' }, text: '[memzu_restrict plans="pro"]\n' + __( 'Only Pro members see this.', 'memzu-membership' ) + '\n[/memzu_restrict]' } ),
					h( 'p', { class: 'mza-help', style: { marginTop: '10px' }, text: __( 'Options: plans="slug,slug", roles="editor", show_to="guests" (only logged-out visitors), teaser="yes".', 'memzu-membership' ) } ),
				] ),
			] ),
		] ) );

		function draw() {
			MZ.clear( list );
			if ( ! rules.length ) {
				list.appendChild( h( 'section', { class: 'mza-card' }, MZ.empty( 'lock', __( 'No rules yet', 'memzu-membership' ), __( 'For example: lock every post in the “Premium” category for Pro members.', 'memzu-membership' ), MZ.btn( __( 'Add your first rule', 'memzu-membership' ), { kind: 'primary', onClick: function () {
					addRule();
				} } ) ) ) );
				return;
			}
			rules.forEach( function ( r, i ) {
				list.appendChild( ruleCard( r, i ) );
			} );
		}
		function ruleCard( r, i ) {
			var c = h( 'section', { class: 'mza-card mza-rule' + ( r.enabled ? '' : ' is-off' ) } );
			function redraw() {
				var n = ruleCard( r, i );
				c.replaceWith( n );
			}
			var sentence = h( 'div', { class: 'mza-rule__sentence' } );
			sentence.appendChild( h( 'span', { text: __( 'Lock', 'memzu-membership' ) } ) );
			sentence.appendChild( MZ.select( r.target.type, [ { value: 'post_type', label: __( 'every', 'memzu-membership' ) }, { value: 'taxonomy', label: __( 'everything filed under', 'memzu-membership' ) }, { value: 'url', label: __( 'every page whose address contains', 'memzu-membership' ) }, { value: 'all', label: __( 'the whole site', 'memzu-membership' ) } ], function ( v ) {
				r.target.type = v;
				redraw();
			} ) );
			if ( r.target.type === 'post_type' ) {
				sentence.appendChild( MZ.select( r.target.post_type, data.post_types, function ( v ) {
					r.target.post_type = v;
				} ) );
			} else if ( r.target.type === 'taxonomy' ) {
				var tax = data.taxonomies.filter( function ( t ) {
					return t.value === r.target.taxonomy;
				} )[ 0 ] || data.taxonomies[ 0 ];
				if ( tax ) {
					r.target.taxonomy = tax.value;
				}
				sentence.appendChild( MZ.select( r.target.taxonomy, data.taxonomies, function ( v ) {
					r.target.taxonomy = v;
					r.target.terms = [];
					redraw();
				} ) );
			} else if ( r.target.type === 'url' ) {
				var u = MZ.input( r.target.url, function ( v ) {
					r.target.url = v;
				}, { placeholder: '/members-area/' } );
				u.style.width = '200px';
				sentence.appendChild( u );
			}
			sentence.appendChild( h( 'span', { text: __( 'for', 'memzu-membership' ) } ) );
			sentence.appendChild( MZ.select( r.access.mode, [ { value: 'logged_in', label: __( 'logged-in members', 'memzu-membership' ) }, { value: 'plans', label: __( 'members of plans', 'memzu-membership' ) }, { value: 'roles', label: __( 'these roles', 'memzu-membership' ) }, { value: 'guests', label: __( 'logged-out visitors only', 'memzu-membership' ) } ], function ( v ) {
				r.access.mode = v;
				redraw();
			} ) );

			var extra = h( 'div', { class: 'mza-rule__extra' } );
			if ( r.target.type === 'taxonomy' ) {
				var taxo = data.taxonomies.filter( function ( t ) {
					return t.value === r.target.taxonomy;
				} )[ 0 ];
				extra.appendChild( MZ.field( __( 'Terms', 'memzu-membership' ), taxo && taxo.terms.length ? MZ.multi( r.target.terms, taxo.terms, function ( v ) {
					r.target.terms = v;
				} ) : h( 'span', { class: 'mza-help', text: __( 'No terms yet.', 'memzu-membership' ) } ), __( 'None selected means any term.', 'memzu-membership' ) ) );
			}
			if ( r.access.mode === 'plans' ) {
				extra.appendChild( MZ.field( __( 'Plans', 'memzu-membership' ), MZ.multi( r.access.plans, planOptions(), function ( v ) {
					r.access.plans = v;
				} ), __( 'None selected means any active plan.', 'memzu-membership' ) ) );
			}
			if ( r.access.mode === 'roles' ) {
				extra.appendChild( MZ.field( __( 'Roles', 'memzu-membership' ), MZ.multi( r.access.roles, A.roles, function ( v ) {
					r.access.roles = v;
				} ) ) );
			}
			MZ.applyFilters( 'rule.fields', [], r ).forEach( function ( node ) {
				extra.appendChild( node );
			} );
			extra.appendChild( MZ.field( __( 'Visitors without access', 'memzu-membership' ), MZ.select( r.access.action, [ { value: 'message', label: __( 'See a teaser and join box', 'memzu-membership' ) }, { value: 'redirect', label: __( 'Are redirected', 'memzu-membership' ) } ], function ( v ) {
				r.access.action = v;
				redraw();
			} ) ) );
			if ( r.access.action === 'redirect' ) {
				extra.appendChild( MZ.field( __( 'Redirect to', 'memzu-membership' ), MZ.input( r.access.redirect, function ( v ) {
					r.access.redirect = v;
				}, { type: 'url', placeholder: __( 'Login or pricing page', 'memzu-membership' ) } ) ) );
			} else {
				extra.appendChild( MZ.field( __( 'Custom message', 'memzu-membership' ), MZ.input( r.access.message, function ( v ) {
					r.access.message = v;
				}, { placeholder: __( 'Optional', 'memzu-membership' ) } ) ) );
			}
			MZ.$$( '.mza-field', extra ).forEach( function ( f ) {
				f.style.flex = '1 1 220px';
				f.style.marginBottom = '0';
			} );

			MZ.append( c, [
				h( 'div', { class: 'mza-row mza-row--between', style: { marginBottom: '6px' } }, [
					h( 'input', { class: 'mza-input', value: r.name, placeholder: __( 'Rule name', 'memzu-membership' ), style: { maxWidth: '280px', border: '0', boxShadow: 'none', padding: '0', fontWeight: '650', fontSize: '15px' }, on: { input: function ( e ) {
						r.name = e.target.value;
					} } } ),
					h( 'div', { class: 'mza-row' }, [
						h( 'label', { class: 'mza-switch', title: __( 'On / off', 'memzu-membership' ) }, [ h( 'input', { type: 'checkbox', checked: r.enabled, on: { change: function ( e ) {
							r.enabled = e.target.checked;
							c.classList.toggle( 'is-off', ! r.enabled );
						} } } ), h( 'i' ) ] ),
						MZ.iconBtn( 'trash', __( 'Delete rule', 'memzu-membership' ), function () {
							rules.splice( i, 1 );
							MZ.anim( c, { opacity: 0, x: -20 }, { duration: 0.2 } ).then( draw );
							if ( ! MZ.ANIM ) {
								draw();
							}
						} ),
					] ),
				] ),
				sentence,
				extra,
			] );
			return c;
		}
		function addRule() {
			rules.push( { id: Math.random().toString( 36 ).slice( 2, 10 ), name: __( 'New rule', 'memzu-membership' ), enabled: true, target: { type: 'post_type', post_type: 'post', taxonomy: 'category', terms: [], url: '' }, access: { mode: 'plans', plans: [], roles: [], action: 'message', redirect: '', message: '' } } );
			draw();
			var last = list.lastChild;
			if ( last ) {
				MZ.anim( last, { opacity: [ 0, 1 ], y: [ 16, 0 ], scale: [ 0.98, 1 ] }, MZ.SPRING );
				last.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			}
		}
		function save() {
			MZ.loading( saveBtn, true );
			MZ.api( 'POST', '/rules', { rules: rules } ).then( function ( res ) {
				MZ.loading( saveBtn, false );
				rules = res.rules;
				MZ.toast( __( 'Rules saved', 'memzu-membership' ) );
				draw();
			} ).catch( function ( e ) {
				MZ.loading( saveBtn, false );
				MZ.fail( e );
			} );
		}
		function drawProtected() {
			MZ.clear( protectedHost );
			if ( ! data.protected.length ) {
				protectedHost.appendChild( h( 'p', { class: 'mza-help', text: __( 'Nothing yet. Open a post and use the “Who can see this?” box in the sidebar.', 'memzu-membership' ) } ) );
				return;
			}
			var l = h( 'div', { class: 'mza-list' } );
			data.protected.forEach( function ( p ) {
				var modes = { logged_in: __( 'Logged-in', 'memzu-membership' ), plans: __( 'Plans', 'memzu-membership' ), roles: __( 'Roles', 'memzu-membership' ), guests: __( 'Guests only', 'memzu-membership' ) };
				l.appendChild( h( 'div', { class: 'mza-list__item' }, [
					h( 'span', { class: 'mza-kpi__icon', html: MZ.icon( 'lock' ) } ),
					h( 'span', { class: 'mza-list__main' }, [ h( 'span', { class: 'mza-list__title', text: p.title } ), h( 'span', { class: 'mza-list__sub', text: MZ.applyFilters( 'protected.sub', p.type + ' · ' + modes[ p.mode ], p ) } ) ] ),
					h( 'a', { class: 'mza-iconbtn', href: p.view, target: '_blank', title: __( 'View', 'memzu-membership' ), html: MZ.icon( 'eye' ) } ),
					h( 'a', { class: 'mza-iconbtn', href: p.edit, title: __( 'Edit', 'memzu-membership' ), html: MZ.icon( 'pen' ) } ),
				] ) );
			} );
			protectedHost.appendChild( l );
		}
		list.appendChild( MZ.skeleton( 3, 60 ) );
		MZ.api( 'GET', '/rules' ).then( function ( res ) {
			data = res;
			rules = res.rules;
			draw();
			drawProtected();
			MZ.enter( Array.prototype.slice.call( list.children ), { stagger: 0.05 } );
			if ( params[ 0 ] === 'new' ) {
				addRule();
				MZ.navigate( 'access', true );
			}
		} ).catch( MZ.fail );
	};
	MZ.pages.access.keepAlive = true;
	MZ.pages.access.onParams = function () {};

	/* ==================================================================
	 * Emails
	 * ================================================================== */
	MZ.pages.emails = function ( root ) {
		var templates = [];
		var vars = {};
		var current = null;
		var dirty = {};
		var settings = null;
		var listEl = h( 'div', { class: 'mza-emails__list' } );
		var editor = h( 'div' );
		var frame = h( 'iframe', { class: 'mza-mailframe', title: __( 'Email preview', 'memzu-membership' ), attrs: { sandbox: '' } } );
		var subjectBar = h( 'strong' );
		var saveBtn = MZ.btn( __( 'Save emails', 'memzu-membership' ), { kind: 'primary', icon: 'check', onClick: save } );
		root.appendChild( pageHead( __( 'Emails', 'memzu-membership' ), __( 'Every message Memzu sends, in your words and your brand color.', 'memzu-membership' ), [ MZ.btn( __( 'Sender & branding', 'memzu-membership' ), { icon: 'palette', onClick: branding } ), saveBtn ] ) );
		root.appendChild( h( 'div', { class: 'mza-emails' }, [
			h( 'section', { class: 'mza-card' }, listEl ),
			h( 'section', { class: 'mza-card' }, h( 'div', { class: 'mza-card__body' }, editor ) ),
			h( 'section', { class: 'mza-card mza-emails__preview' }, [ h( 'div', { class: 'mza-mailbar' }, [ MZ.ico( 'mail', 'ai-sm' ), subjectBar ] ), frame ] ),
		] ) );

		var GROUPS = { account: __( 'Account', 'memzu-membership' ), membership: __( 'Membership', 'memzu-membership' ), billing: __( 'Billing', 'memzu-membership' ), admin: __( 'To you (admin)', 'memzu-membership' ) };
		function drawList() {
			MZ.clear( listEl );
			Object.keys( GROUPS ).forEach( function ( g ) {
				listEl.appendChild( h( 'div', { class: 'mza-emails__group', text: GROUPS[ g ] } ) );
				templates.filter( function ( t ) {
					return t.group === g;
				} ).forEach( function ( t ) {
					var b = h( 'button', { type: 'button', class: 'mza-emails__item' + ( current === t ? ' is-active' : '' ) }, [ h( 'span', { text: t.label } ), h( 'i', { class: t.enabled ? '' : 'is-off', title: t.enabled ? __( 'On', 'memzu-membership' ) : __( 'Off', 'memzu-membership' ) } ) ] );
					b.addEventListener( 'click', function () {
						current = t;
						drawList();
						drawEditor();
					} );
					listEl.appendChild( b );
				} );
			} );
		}
		var previewTimer;
		function preview() {
			clearTimeout( previewTimer );
			previewTimer = setTimeout( function () {
				MZ.api( 'POST', '/emails/preview', { subject: current.subject, body: current.body } ).then( function ( res ) {
					frame.srcdoc = res.html;
					var m = res.html.match( /<title>([^<]*)<\/title>/ );
					subjectBar.textContent = m ? m[ 1 ].replace( /&amp;/g, '&' ).replace( /&#039;/g, "'" ) : current.subject;
				} );
			}, 250 );
		}
		function drawEditor() {
			MZ.clear( editor );
			var t = current;
			var body = MZ.textarea( t.body, function ( v ) {
				t.body = v;
				dirty[ t.key ] = true;
				preview();
			}, { rows: 14 } );
			var subject = MZ.input( t.subject, function ( v ) {
				t.subject = v;
				dirty[ t.key ] = true;
				preview();
			} );
			var lastFocus = body;
			subject.addEventListener( 'focus', function () {
				lastFocus = subject;
			} );
			body.addEventListener( 'focus', function () {
				lastFocus = body;
			} );
			var chips = h( 'div', { class: 'mza-vars' } );
			Object.keys( vars ).forEach( function ( k ) {
				var token = k.indexOf( 'button:' ) === 0 ? '{button:Open|{account_url}}' : '{' + k + '}';
				chips.appendChild( h( 'button', { type: 'button', text: k.indexOf( 'button:' ) === 0 ? '{button}' : '{' + k + '}', title: vars[ k ], on: { click: function () {
					var el = lastFocus;
					var s = el.selectionStart || el.value.length;
					el.value = el.value.slice( 0, s ) + token + el.value.slice( el.selectionEnd || s );
					el.dispatchEvent( new Event( 'input' ) );
					el.focus();
					el.selectionStart = el.selectionEnd = s + token.length;
				} } } ) );
			} );
			MZ.append( editor, [
				h( 'div', { class: 'mza-row mza-row--between', style: { marginBottom: '14px' } }, [
					h( 'div', {}, [ h( 'h3', { text: t.label, style: { fontSize: '16px' } } ), h( 'p', { class: 'mza-help', text: t.desc + ' ' + ( t.to === 'admin' ? __( 'Sent to the site admin.', 'memzu-membership' ) : __( 'Sent to the member.', 'memzu-membership' ) ) } ) ] ),
					h( 'label', { class: 'mza-switch', title: __( 'Send this email', 'memzu-membership' ) }, [ h( 'input', { type: 'checkbox', checked: t.enabled, on: { change: function ( e ) {
						t.enabled = e.target.checked;
						dirty[ t.key ] = true;
						drawList();
					} } } ), h( 'i' ) ] ),
				] ),
				MZ.field( __( 'Subject', 'memzu-membership' ), subject ),
				MZ.field( __( 'Message', 'memzu-membership' ), body, __( 'Plain text with line breaks. Basic HTML like <strong> works too.', 'memzu-membership' ) ),
				MZ.field( __( 'Insert a variable', 'memzu-membership' ), chips ),
				h( 'div', { class: 'mza-row', style: { marginTop: '16px' } }, [
					MZ.btn( __( 'Reset to default', 'memzu-membership' ), { size: 'sm', icon: 'undo', onClick: function () {
						t.subject = t.default_subject;
						t.body = t.default_body;
						dirty[ t.key ] = true;
						drawEditor();
					} } ),
					MZ.btn( __( 'Send me a test', 'memzu-membership' ), { size: 'sm', icon: 'mail', onClick: function ( e ) {
						var b = e.currentTarget;
						MZ.loading( b, true );
						MZ.api( 'POST', '/emails/test', { subject: t.subject, body: t.body } ).then( function ( r ) {
							MZ.loading( b, false );
							/* translators: %s: email address */
							MZ.toast( r.sent ? sprintf( __( 'Test sent to %s', 'memzu-membership' ), r.to ) : __( 'WordPress could not send the email. Check your mail setup.', 'memzu-membership' ), r.sent ? '' : 'error' );
						} ).catch( function ( err ) {
							MZ.loading( b, false );
							MZ.fail( err );
						} );
					} } ),
				] ),
			] );
			MZ.enter( Array.prototype.slice.call( editor.children ), { stagger: 0.03, y: 6 } );
			preview();
		}
		function save() {
			var tpl = {};
			templates.forEach( function ( t ) {
				var changed = t.subject !== t.default_subject || t.body !== t.default_body || ! t.enabled;
				if ( changed ) {
					tpl[ t.key ] = { enabled: t.enabled, subject: t.subject !== t.default_subject ? t.subject : '', body: t.body !== t.default_body ? t.body : '' };
				}
			} );
			var s = JSON.parse( JSON.stringify( settings ) );
			s.emails.templates = tpl;
			MZ.loading( saveBtn, true );
			MZ.api( 'POST', '/settings', { settings: s } ).then( function ( res ) {
				settings = res.settings;
				dirty = {};
				MZ.loading( saveBtn, false );
				MZ.toast( __( 'Emails saved', 'memzu-membership' ) );
			} ).catch( function ( e ) {
				MZ.loading( saveBtn, false );
				MZ.fail( e );
			} );
		}
		function branding() {
			var e = JSON.parse( JSON.stringify( settings.emails ) );
			MZ.modal( {
				title: __( 'Sender & branding', 'memzu-membership' ),
				width: 560,
				body: [
					h( 'div', { class: 'mza-row' }, [
						MZ.field( __( 'From name', 'memzu-membership' ), MZ.input( e.from_name, function ( v ) {
							e.from_name = v;
						}, { placeholder: A.siteName } ) ),
						MZ.field( __( 'From email', 'memzu-membership' ), MZ.input( e.from_email, function ( v ) {
							e.from_email = v;
						}, { type: 'email', placeholder: 'hello@example.com' } ) ),
					] ),
					MZ.field( __( 'Logo', 'memzu-membership' ), mediaPicker( e.logo, function ( v ) {
						e.logo = v;
					} ), __( 'Shown at the top of every email and invoice.', 'memzu-membership' ) ),
					MZ.field( __( 'Footer', 'memzu-membership' ), MZ.textarea( e.footer, function ( v ) {
						e.footer = v;
					}, { rows: 3, placeholder: __( 'Company name, address, unsubscribe note…', 'memzu-membership' ) } ) ),
				],
				actions: [ { label: __( 'Cancel', 'memzu-membership' ) }, { label: __( 'Save', 'memzu-membership' ), kind: 'primary', onClick: function () {
					var s = JSON.parse( JSON.stringify( settings ) );
					s.emails.from_name = e.from_name;
					s.emails.from_email = e.from_email;
					s.emails.logo = e.logo;
					s.emails.footer = e.footer;
					MZ.api( 'POST', '/settings', { settings: s } ).then( function ( res ) {
						settings = res.settings;
						MZ.toast( __( 'Branding saved', 'memzu-membership' ) );
						preview();
					} ).catch( MZ.fail );
				} } ],
			} );
		}
		Promise.all( [ MZ.api( 'GET', '/emails' ), MZ.api( 'GET', '/settings' ) ] ).then( function ( r ) {
			templates = r[ 0 ].templates;
			vars = r[ 0 ].variables;
			settings = r[ 1 ].settings;
			current = templates[ 0 ];
			drawList();
			drawEditor();
		} ).catch( MZ.fail );
	};

	function mediaPicker( value, onChange ) {
		var img = h( 'img', { src: value || '', alt: '', style: { maxHeight: '40px', maxWidth: '160px', display: value ? 'block' : 'none', borderRadius: '6px' } } );
		var inp = MZ.input( value, function ( v ) {
			img.src = v;
			img.style.display = v ? 'block' : 'none';
			onChange( v );
		}, { type: 'url', placeholder: 'https://' } );
		var pick = MZ.btn( __( 'Choose', 'memzu-membership' ), { icon: 'upload', onClick: function () {
			if ( ! w.wp || ! w.wp.media ) {
				return;
			}
			var frameEl = w.wp.media( { title: __( 'Choose an image', 'memzu-membership' ), library: { type: 'image' }, multiple: false } );
			frameEl.on( 'select', function () {
				var at = frameEl.state().get( 'selection' ).first().toJSON();
				inp.value = at.url;
				inp.dispatchEvent( new Event( 'input' ) );
			} );
			frameEl.open();
		} } );
		return h( 'div', { class: 'mza-stack', style: { gap: '8px' } }, [ img, h( 'div', { class: 'mza-row', style: { flexWrap: 'nowrap' } }, [ inp, pick ] ) ] );
	}
	MZ.mediaPicker = mediaPicker;

	/* ==================================================================
	 * Settings
	 * ================================================================== */
	MZ.pages.settings = function ( root, params ) {
		var data = null;
		var s = null;
		var saved = '';
		var section = params[ 0 ] || 'general';
		var nav = h( 'nav', { class: 'mza-settings__nav' } );
		var body = h( 'div' );
		var savebar = null;
		root.appendChild( pageHead( __( 'Settings', 'memzu-membership' ), __( 'How registration, login, payments and member areas behave.', 'memzu-membership' ) ) );
		root.appendChild( h( 'div', { class: 'mza-settings' }, [ nav, body ] ) );

		var SECTIONS = [
			[ 'general', __( 'General', 'memzu-membership' ), 'cog' ],
			[ 'registration', __( 'Registration', 'memzu-membership' ), 'user' ],
			[ 'login', __( 'Login & security', 'memzu-membership' ), 'key' ],
			[ 'account', __( 'Account & profiles', 'memzu-membership' ), 'idcard' ],
			[ 'memberships', __( 'Memberships', 'memzu-membership' ), 'crown' ],
			[ 'payments', __( 'Payments', 'memzu-membership' ), 'card' ],
			[ 'restrict', __( 'Locked content', 'memzu-membership' ), 'lock' ],
			[ 'advanced', __( 'Advanced', 'memzu-membership' ), 'layers' ],
		];
		// Add-ons add their own sections: MZ.addFilter( 'settings.sections', fn( list ) ).
		SECTIONS = MZ.applyFilters( 'settings.sections', SECTIONS );

		function markDirty() {
			var now = JSON.stringify( s );
			if ( now === saved ) {
				if ( savebar ) {
					var sb = savebar;
					savebar = null;
					MZ.anim( sb, { opacity: 0, y: 20 }, { duration: 0.2 } ).then( function () {
						sb.remove();
					} );
					if ( ! MZ.ANIM ) {
						sb.remove();
					}
				}
				return;
			}
			if ( savebar ) {
				return;
			}
			var saveBtn = MZ.btn( __( 'Save changes', 'memzu-membership' ), { kind: 'accent', onClick: function () {
				MZ.loading( saveBtn, true );
				MZ.api( 'POST', '/settings', { settings: s } ).then( function ( res ) {
					data = res;
					s = res.settings;
					saved = JSON.stringify( s );
					MZ.loading( saveBtn, false );
					MZ.toast( __( 'Settings saved', 'memzu-membership' ) );
					A.brand = s.general.brand_color;
					markDirty();
				} ).catch( function ( e ) {
					MZ.loading( saveBtn, false );
					MZ.fail( e );
				} );
			} } );
			savebar = h( 'div', { class: 'mza-savebar mz-admin' }, [ h( 'span', { text: __( 'You have unsaved changes', 'memzu-membership' ) } ), MZ.btn( __( 'Discard', 'memzu-membership' ), { kind: 'ghost', onClick: function () {
				s = JSON.parse( saved );
				markDirty();
				draw();
			} } ), saveBtn ] );
			savebar.style.minHeight = '0';
			document.body.appendChild( savebar );
			MZ.anim( savebar, { opacity: [ 0, 1 ], y: [ 30, 0 ] }, MZ.SPRING );
		}
		function set( path, v ) {
			var parts = path.split( '.' );
			var node = s;
			for ( var i = 0; i < parts.length - 1; i++ ) {
				node = node[ parts[ i ] ];
			}
			node[ parts[ parts.length - 1 ] ] = v;
			markDirty();
		}
		function get( path ) {
			return path.split( '.' ).reduce( function ( n, k ) {
				return n === undefined || n === null ? undefined : n[ k ];
			}, s );
		}
		function tog( path, label, help ) {
			return MZ.toggle( label, !! get( path ), function ( v ) {
				set( path, v );
			}, help );
		}
		function txt( path, label, help, opts ) {
			return MZ.field( label, MZ.input( get( path ), function ( v ) {
				set( path, v );
			}, opts ), help );
		}
		function num( path, label, help, opts ) {
			return MZ.field( label, MZ.input( get( path ), function ( v ) {
				set( path, v === '' ? 0 : v );
			}, Object.assign( { type: 'number', min: 0 }, opts || {} ) ), help );
		}
		function area( path, label, help, rows ) {
			return MZ.field( label, MZ.textarea( get( path ), function ( v ) {
				set( path, v );
			}, { rows: rows || 3 } ), help );
		}
		function sel( path, label, options, help, after ) {
			return MZ.field( label, MZ.select( get( path ), options, function ( v ) {
				set( path, v );
				if ( after ) {
					after( v );
				}
			} ), help );
		}
		function secret( path, label, help ) {
			var inp = MZ.input( get( path ), function ( v ) {
				set( path, v );
			}, { type: 'password', placeholder: '••••••••' } );
			inp.autocomplete = 'off';
			var eye = MZ.iconBtn( 'eye', __( 'Show', 'memzu-membership' ), function () {
				inp.type = inp.type === 'password' ? 'text' : 'password';
			} );
			return MZ.field( label, h( 'div', { class: 'mza-row', style: { flexWrap: 'nowrap' } }, [ inp, eye ] ), help );
		}
		function group( title, sub, kids ) {
			return h( 'section', { class: 'mza-card mza-set-section' }, [ h( 'div', { class: 'mza-card__head' }, h( 'div', {}, [ h( 'h3', { text: title } ), sub ? h( 'p', { text: sub } ) : null ] ) ), h( 'div', { class: 'mza-card__body' }, kids ) ] );
		}
		var safeRoles = function () {
			return data.roles.filter( function ( r ) {
				return r.safe;
			} );
		};

			/* Saves pending changes, then asks the payment provider whether the keys work. */
			function checkConn( key ) {
				var out = h( 'span', { class: 'mza-conncheck__msg', attrs: { role: 'status' } } );
				var btn = MZ.btn( __( 'Check connection', 'memzu-membership' ), { icon: 'refresh' } );
				btn.addEventListener( 'click', function () {
					MZ.loading( btn, true );
					out.className = 'mza-conncheck__msg';
					out.textContent = '';
					var first = JSON.stringify( s ) !== saved ? MZ.api( 'POST', '/settings', { settings: s } ).then( function ( res ) {
						data = res;
						s = res.settings;
						saved = JSON.stringify( s );
						markDirty();
					} ) : Promise.resolve();
					first.then( function () {
						return MZ.api( 'POST', '/gateways/' + key + '/check' );
					} ).then( function () {
						MZ.loading( btn, false );
						out.className = 'mza-conncheck__msg is-ok';
						out.textContent = __( 'Connected. Your keys work.', 'memzu-membership' );
					} ).catch( function ( e ) {
						MZ.loading( btn, false );
						out.className = 'mza-conncheck__msg is-bad';
						out.textContent = ( e && e.message ) || __( 'Could not connect.', 'memzu-membership' );
					} );
				} );
				return h( 'div', { class: 'mza-conncheck' }, [ btn, out ] );
			}
			function gateway( key, name, letter, bg, sub, kids ) {
				return h( 'section', { class: 'mza-card mza-set-section' }, [
					h( 'div', { class: 'mza-card__head', style: { paddingBottom: '14px' } }, [
						h( 'div', { class: 'mza-gateway' }, [ h( 'span', { class: 'mza-gateway__logo', style: { background: bg }, text: letter } ), h( 'div', {}, [ h( 'h3', { text: name } ), h( 'p', { text: sub } ) ] ) ] ),
						h( 'label', { class: 'mza-switch' }, [ h( 'input', { type: 'checkbox', checked: !! get( 'payments.' + key + '.enabled' ), on: { change: function ( e ) {
							set( 'payments.' + key + '.enabled', e.target.checked );
							draw();
						} } } ), h( 'i' ) ] ),
					] ),
					get( 'payments.' + key + '.enabled' ) ? h( 'div', { class: 'mza-card__body', style: { borderTop: '1px solid var(--a-line-2)' } }, kids ) : null,
				] );
			}
		var RENDER = {
			general: function () {
				return [
					group( __( 'Pages', 'memzu-membership' ), null, [ h( 'a', { class: 'mza-hintbar', href: '#/pages', style: { margin: 0 } }, [
						h( 'span', { class: 'mza-hintbar__icon', html: MZ.icon( 'page' ) } ),
						h( 'span', {}, [ h( 'strong', { text: __( 'Login, sign-up, account and other member pages', 'memzu-membership' ) } ), ' ', __( 'are chosen on the Pages screen.', 'memzu-membership' ) ] ),
						MZ.ico( 'arrowRight', 'ai-sm' ),
					] ) ] ),
					group( __( 'Look & feel', 'memzu-membership' ), null, [
						MZ.field( __( 'Brand color', 'memzu-membership' ), MZ.color( get( 'general.brand_color' ), function ( v ) {
							set( 'general.brand_color', v );
						} ), __( 'Used by forms, buttons, emails and invoices unless a form sets its own.', 'memzu-membership' ) ),
						tog( 'general.motion', __( 'Motion effects on the site', 'memzu-membership' ), __( 'Smooth entrances, tilting member card and success bursts. Visitors who prefer reduced motion never see them.', 'memzu-membership' ) ),
					] ),
				];
			},
			registration: function () {
				return [
					group( __( 'Signups', 'memzu-membership' ), null, [
						tog( 'registration.open', __( 'Anyone can register', 'memzu-membership' ), __( 'Turn off to close signups. Admins can still add members.', 'memzu-membership' ) ),
						sel( 'registration.approval', __( 'New accounts', 'memzu-membership' ), [
							{ value: 'auto', label: __( 'Are approved right away', 'memzu-membership' ) },
							{ value: 'email', label: __( 'Must confirm their email', 'memzu-membership' ) },
							{ value: 'admin', label: __( 'Wait for admin approval', 'memzu-membership' ) },
							{ value: 'email_admin', label: __( 'Confirm email, then admin approval', 'memzu-membership' ) },
						], __( 'Forms can override this.', 'memzu-membership' ) ),
						sel( 'registration.default_role', __( 'Default role', 'memzu-membership' ), safeRoles() ),
						tog( 'registration.auto_login', __( 'Log members in after they register', 'memzu-membership' ) ),
						txt( 'registration.redirect', __( 'After registering, go to', 'memzu-membership' ), __( 'Empty = account page.', 'memzu-membership' ), { type: 'url' } ),
						sel( 'registration.username_from', __( 'Usernames for forms without a username field', 'memzu-membership' ), [ { value: 'email', label: __( 'From the email (anna@… → anna)', 'memzu-membership' ) }, { value: 'name', label: __( 'From the name (anna.lee)', 'memzu-membership' ) } ] ),
						area( 'registration.pending_message', __( 'Message while waiting for approval', 'memzu-membership' ), null, 2 ),
					] ),
					group( __( 'Passwords', 'memzu-membership' ), null, [
						sel( 'registration.min_strength', __( 'Minimum strength', 'memzu-membership' ), [ { value: 0, label: __( 'Any (8+ characters)', 'memzu-membership' ) }, { value: 1, label: __( 'Weak', 'memzu-membership' ) }, { value: 2, label: __( 'Okay (recommended)', 'memzu-membership' ) }, { value: 3, label: __( 'Strong', 'memzu-membership' ) }, { value: 4, label: __( 'Excellent', 'memzu-membership' ) } ], null, function () {
							set( 'registration.min_strength', parseInt( get( 'registration.min_strength' ), 10 ) );
						} ),
					] ),
					group( __( 'Spam protection', 'memzu-membership' ), __( 'Applies to registration.', 'memzu-membership' ), [
						tog( 'registration.time_trap', __( 'Too-fast submission check', 'memzu-membership' ), __( 'Blocks forms filled in under 3 seconds.', 'memzu-membership' ) ),
					] ),
					group( __( 'Notifications', 'memzu-membership' ), null, [
						tog( 'registration.notify_admin', __( 'Email me about new members', 'memzu-membership' ) ),
						txt( 'registration.admin_email', __( 'Send admin emails to', 'memzu-membership' ), __( 'Empty = the site admin email.', 'memzu-membership' ), { type: 'email' } ),
					] ),
				];
			},
			login: function () {
				return [
					group( __( 'Logging in', 'memzu-membership' ), null, [
						sel( 'login.login_with', __( 'Members log in with', 'memzu-membership' ), [ { value: 'both', label: __( 'Username or email', 'memzu-membership' ) }, { value: 'email', label: __( 'Email only', 'memzu-membership' ) }, { value: 'username', label: __( 'Username only', 'memzu-membership' ) } ] ),
						tog( 'login.remember_default', __( '“Keep me logged in” is ticked by default', 'memzu-membership' ) ),
						txt( 'login.redirect', __( 'After login, go to', 'memzu-membership' ), __( 'Empty = account page for members, dashboard for staff.', 'memzu-membership' ), { type: 'url' } ),
						txt( 'login.logout_redirect', __( 'After logout, go to', 'memzu-membership' ), null, { type: 'url' } ),
					] ),
					group( __( 'Brute-force protection', 'memzu-membership' ), null, [
						tog( 'login.limit_attempts', __( 'Limit failed login attempts', 'memzu-membership' ), __( 'Works on every login form, including wp-login.php.', 'memzu-membership' ) ),
						h( 'div', { class: 'mza-row' }, [ num( 'login.max_attempts', __( 'Attempts allowed', 'memzu-membership' ), null, { min: 2 } ), num( 'login.lockout_minutes', __( 'Lockout (minutes)', 'memzu-membership' ), null, { min: 1 } ) ] ),
					] ),
					group( __( 'WordPress screens', 'memzu-membership' ), null, [
						tog( 'login.replace_wp_login', __( 'Use my login page instead of wp-login.php', 'memzu-membership' ), __( 'Visitors opening wp-login.php are sent to your login page. Logout and password links keep working.', 'memzu-membership' ) ),
						tog( 'login.hide_admin_bar', __( 'Hide the admin bar for members', 'memzu-membership' ), __( 'Staff who can write posts still see it.', 'memzu-membership' ) ),
						tog( 'login.block_admin', __( 'Keep members out of wp-admin', 'memzu-membership' ), __( 'They land on their account page instead.', 'memzu-membership' ) ),
						MZ.field( __( 'Roles kept out', 'memzu-membership' ), MZ.multi( get( 'login.block_admin_roles' ), safeRoles(), function ( v ) {
							set( 'login.block_admin_roles', v );
						} ) ),
					] ),
				];
			},
			account: function () {
				return [
					group( __( 'Account page', 'memzu-membership' ), null, [
						tog( 'account.show_pass_card', __( 'Show the digital membership card', 'memzu-membership' ), __( 'A tilting card with plan, member number and dates.', 'memzu-membership' ) ),
						tog( 'account.avatar_upload', __( 'Members can upload a profile photo', 'memzu-membership' ) ),
						num( 'account.max_avatar_kb', __( 'Max photo size (KB)', 'memzu-membership' ) ),
						tog( 'account.allow_delete', __( 'Members can delete their account', 'memzu-membership' ) ),
						sel( 'account.delete_mode', __( 'Deleting works by', 'memzu-membership' ), [ { value: 'request', label: __( 'Request (you confirm in the Action Center)', 'memzu-membership' ) }, { value: 'instant', label: __( 'Instantly, after entering their password', 'memzu-membership' ) } ] ),
					] ),
				];
			},
			memberships: function () {
				return [
					group( __( 'Memberships', 'memzu-membership' ), null, [
						tog( 'memberships.allow_multiple', __( 'Members can hold several plans at once', 'memzu-membership' ), __( 'Off: buying a new plan replaces the old one (upgrade / downgrade).', 'memzu-membership' ) ),
						num( 'memberships.reminder_days', __( 'Send the “ending soon” reminder (days before)', 'memzu-membership' ), __( '0 turns reminders off. Subscriptions that renew automatically are skipped.', 'memzu-membership' ) ),
						num( 'memberships.grace_days', __( 'Grace period (days)', 'memzu-membership' ), __( 'Keep access a little longer after a membership ends.', 'memzu-membership' ) ),
						sel( 'memberships.expired_role', __( 'Role when no plan is left', 'memzu-membership' ), [ { value: '', label: __( 'Default role', 'memzu-membership' ) } ].concat( safeRoles() ) ),
					] ),
				];
			},
			payments: function () {
				var cur = Object.keys( data.currencies ).map( function ( c ) {
					return { value: c, label: c + ' — ' + data.currencies[ c ].name };
				} );
				var curCode = get( 'payments.currency' );
				var paypalCurrency = ( data.paypal_currencies || [] ).indexOf( curCode ) !== -1;
				return [
					group( __( 'Currency & invoices', 'memzu-membership' ), null, [
						h( 'div', { class: 'mza-row' }, [ sel( 'payments.currency', __( 'Currency', 'memzu-membership' ), cur ), sel( 'payments.currency_position', __( 'Symbol position', 'memzu-membership' ), [ { value: 'before', label: '$10' }, { value: 'after', label: '10$' } ] ) ] ),
						txt( 'payments.invoice_prefix', __( 'Invoice prefix', 'memzu-membership' ) ),
						txt( 'payments.company_name', __( 'Company name on invoices', 'memzu-membership' ) ),
						area( 'payments.company_details', __( 'Company details', 'memzu-membership' ), __( 'Address, VAT number… shown on invoices.', 'memzu-membership' ) ),
						area( 'payments.terms_text', __( 'Checkout terms checkbox', 'memzu-membership' ), __( 'If filled, members must tick this before paying. Links are allowed.', 'memzu-membership' ), 2 ),
					] ),
					gateway( 'paypal', 'PayPal', 'P', '#003087', __( 'PayPal balance and cards. Members renew with one click from a reminder email.', 'memzu-membership' ), [
						MZ.field( __( 'Mode', 'memzu-membership' ), MZ.segmented( get( 'payments.paypal.mode' ), [ { value: 'sandbox', label: __( 'Sandbox', 'memzu-membership' ) }, { value: 'live', label: __( 'Live', 'memzu-membership' ) } ], function ( v ) {
							set( 'payments.paypal.mode', v );
						} ) ),
						/* translators: %s: currency code */
						paypalCurrency ? null : h( 'p', { class: 'mza-conncheck__warn', text: sprintf( __( 'PayPal does not accept %s, so PayPal is hidden at checkout. Choose a currency PayPal supports (for example USD or EUR) to use it.', 'memzu-membership' ), curCode ) } ),
						h( 'div', { class: 'mza-row' }, [ txt( 'payments.paypal.client_id', __( 'Client ID', 'memzu-membership' ) ), secret( 'payments.paypal.secret', __( 'Secret', 'memzu-membership' ) ) ] ),
						checkConn( 'paypal' ),
					] ),
				];
			},
			restrict: function () {
				return [
					group( __( 'Locked content', 'memzu-membership' ), __( 'What visitors without access see.', 'memzu-membership' ), [
						tog( 'restrict.teaser', __( 'Show a teaser of the content', 'memzu-membership' ), __( 'The first words fade out above the join box.', 'memzu-membership' ) ),
						num( 'restrict.teaser_words', __( 'Teaser length (words)', 'memzu-membership' ) ),
						area( 'restrict.message', __( 'Default message', 'memzu-membership' ), __( 'Empty = a friendly message that depends on why access is denied.', 'memzu-membership' ) ),
						tog( 'restrict.hide_comments', __( 'Hide comments on locked content', 'memzu-membership' ) ),
						tog( 'restrict.hide_in_feeds', __( 'Hide locked content in RSS feeds', 'memzu-membership' ) ),
					] ),
				];
			},
			advanced: function () {
				return [
					group( __( 'Data', 'memzu-membership' ), null, [
						tog( 'advanced.delete_data', __( 'Delete all Memzu data when the plugin is deleted', 'memzu-membership' ), __( 'Plans, memberships, payments, forms, settings and member fields. Leave off unless you are sure.', 'memzu-membership' ) ),
					] ),
					group( __( 'Shortcodes', 'memzu-membership' ), __( 'Every Memzu screen is also available as a block.', 'memzu-membership' ), h( 'div', { class: 'mza-stack', style: { gap: '6px' } }, [ '[memzu_register id=""]', '[memzu_login id=""]', '[memzu_account]', '[memzu_members per_page="12" fields=""]', '[memzu_profile]', '[memzu_plans ids="" heading=""]', '[memzu_checkout]', '[memzu_restrict plans=""]…[/memzu_restrict]', '[memzu_user field="first_name"]', '[memzu_logout text="Log out"]' ].map( function ( c ) {
						return h( 'span', { class: 'mza-code', text: c, style: { maxWidth: 'none' }, on: { click: function () {
							MZ.copy( c );
						} } } );
					} ) ) ),
				];
			},
		};

		// What add-ons get to build their own settings: MZ.addFilter( 'settings.render', fn( render, kit ) )
		// adds sections; MZ.addFilter( 'settings.section', fn( groups, key, kit ) ) adds groups to a section.
		var kit = {
			get: get,
			set: set,
			tog: tog,
			txt: txt,
			num: num,
			area: area,
			sel: sel,
			secret: secret,
			group: group,
			gateway: gateway,
			checkConn: checkConn,
			draw: function () {
				draw();
			},
			data: function () {
				return data;
			},
			planOptions: planOptions,
			safeRoles: safeRoles,
		};
		RENDER = MZ.applyFilters( 'settings.render', RENDER, kit );

		function draw() {
			MZ.clear( nav );
			SECTIONS.forEach( function ( sec ) {
				var b = h( 'button', { type: 'button', class: section === sec[ 0 ] ? 'is-active' : '' }, [ MZ.ico( sec[ 2 ], 'ai-sm' ), sec[ 1 ] ] );
				b.addEventListener( 'click', function () {
					section = sec[ 0 ];
					if ( w.history.replaceState ) {
						w.history.replaceState( null, '', '#/settings/' + section );
					}
					draw();
				} );
				nav.appendChild( b );
			} );
			MZ.clear( body );
			MZ.append( body, MZ.applyFilters( 'settings.section', RENDER[ section ] ? RENDER[ section ]() : [], section, kit ) );
			MZ.enter( Array.prototype.slice.call( body.children ), { stagger: 0.05, y: 10 } );
		}
		body.appendChild( MZ.skeleton( 6, 24 ) );
		MZ.api( 'GET', '/settings' ).then( function ( res ) {
			data = res;
			s = res.settings;
			saved = JSON.stringify( s );
			draw();
		} ).catch( MZ.fail );
		MZ.pages.settings.onParams = function ( prm ) {
			if ( prm[ 0 ] && prm[ 0 ] !== section && RENDER[ prm[ 0 ] ] ) {
				section = prm[ 0 ];
				if ( s ) {
					draw();
				}
			}
		};
		return function () {
			if ( savebar ) {
				savebar.remove();
			}
		};
	};
	MZ.pages.settings.keepAlive = true;
} )( window );
