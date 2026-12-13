/**
 * Memzu admin — Pages: which page of the site does each job.
 */
( function ( w ) {
	'use strict';

	var MZ = w.MZ;
	var A = w.MEMZU_ADMIN || {};
	var h = MZ.h;
	var __ = MZ.__;
	var sprintf = MZ.sprintf;

	var ROWS = {
		login: { icon: 'key', color: '#0284c7', name: __( 'Login page', 'memzu-membership' ), help: __( 'Where members sign in. Every login link on the site points here.', 'memzu-membership' ) },
		register: { icon: 'user', color: '#7c3aed', name: __( 'Sign-up page', 'memzu-membership' ), help: __( 'Where visitors create an account. Every “Sign up” link points here.', 'memzu-membership' ) },
		account: { icon: 'idcard', color: '#059669', name: __( 'Account page', 'memzu-membership' ), help: __( 'Members edit their profile, plans and payments here.', 'memzu-membership' ) },
		plans: { icon: 'crown', color: '#ca8a04', name: __( 'Pricing page', 'memzu-membership' ), help: __( 'Lists your membership plans.', 'memzu-membership' ) },
		checkout: { icon: 'card', color: '#4f46e5', name: __( 'Checkout page', 'memzu-membership' ), help: __( 'Where members pay for a plan.', 'memzu-membership' ) },
	};

	MZ.pages.pages = function ( root ) {
		// Add-ons add their own member pages: MZ.addFilter( 'pages.rows', fn( rows ) ) and 'pages.groups'.
		ROWS = MZ.applyFilters( 'pages.rows', ROWS );
		var data = null;
		var forms = [];
		var fixBtn = MZ.btn( __( 'Create missing pages', 'memzu-membership' ), { icon: 'wand', onClick: createMissing } );
		fixBtn.hidden = true;
		root.appendChild( MZ.pageHead( __( 'Pages', 'memzu-membership' ), __( 'Pick which page of your site does each job. Memzu puts the right form or shortcode on it for you.', 'memzu-membership' ), [ fixBtn ] ) );
		var host = h( 'div', { class: 'mza-sp' } );
		root.appendChild( host );

		function load() {
			if ( ! data ) {
				host.appendChild( MZ.skeleton( 4, 72 ) );
			}
			return Promise.all( [ MZ.api( 'GET', '/placement' ), MZ.api( 'GET', '/forms' ) ] ).then( function ( r ) {
				data = r[ 0 ];
				forms = r[ 1 ].items;
				draw();
			} ).catch( MZ.fail );
		}

		function createMissing() {
			MZ.loading( fixBtn, true );
			MZ.api( 'POST', '/pages', { placement: 1 } ).then( function () {
				MZ.loading( fixBtn, false );
				MZ.toast( __( 'Missing pages created', 'memzu-membership' ) );
				load();
			} ).catch( function ( e ) {
				MZ.loading( fixBtn, false );
				MZ.fail( e );
			} );
		}

		function pageById( id ) {
			return data.pages.filter( function ( p ) {
				return String( p.value ) === String( id );
			} )[ 0 ];
		}

		function holds( page, key, formId ) {
			if ( ! page ) {
				return false;
			}
			if ( key === 'login' || key === 'register' ) {
				return formId ? page[ key ].indexOf( parseInt( formId, 10 ) ) > -1 : page[ key ].length > 0;
			}
			return !! page[ key ];
		}

		function draw() {
			MZ.clear( host );
			var missing = 0;
			Object.keys( ROWS ).forEach( function ( key ) {
				if ( data.current[ key ] && ! data.current[ key ].page ) {
					missing++;
				}
			} );
			fixBtn.hidden = ! missing;
			var groups = MZ.applyFilters( 'pages.groups', [
				[ __( 'Login & sign-up', 'memzu-membership' ), [ 'login', 'register' ] ],
				[ __( 'Member area', 'memzu-membership' ), [ 'account', 'plans', 'checkout' ] ],
			] );
			var all = [];
			groups.forEach( function ( g ) {
				host.appendChild( h( 'h3', { class: 'mza-sp__group', text: g[ 0 ] } ) );
				g[ 1 ].forEach( function ( key ) {
					var r = row( key );
					all.push( r );
					host.appendChild( r );
				} );
			} );
			host.appendChild( h( 'p', { class: 'mza-help mza-sp__foot', text: __( 'Tip: you can also put any form on any page with its shortcode. Find it on the Forms screen.', 'memzu-membership' ) } ) );
			MZ.enter( all, { stagger: 0.04, y: 12 } );
		}

		function row( key ) {
			var meta = ROWS[ key ];
			var isForm = key === 'login' || key === 'register';
			var cur = data.current[ key ];
			var typeForms = isForm ? forms.filter( function ( f ) {
				return f.type === key;
			} ) : [];
			var st = { page: cur.page || '', form: cur.form || ( typeForms[ 0 ] ? typeForms[ 0 ].id : 0 ), title: '' };
			if ( isForm && ! typeForms.some( function ( f ) {
				return f.id === st.form;
			} ) && typeForms[ 0 ] ) {
				st.form = typeForms[ 0 ].id;
			}
			var saved = JSON.stringify( [ st.page, st.form ] );

			var pill = h( 'span', { class: 'mza-sp__pill' } );
			var view = h( 'a', { class: 'mza-iconbtn', target: '_blank', attrs: { rel: 'noopener', title: __( 'View page', 'memzu-membership' ), 'aria-label': __( 'View page', 'memzu-membership' ) }, html: MZ.icon( 'external' ) } );
			var hint = h( 'div', { class: 'mza-sp__hint' } );
			var titleInput = MZ.input( '', function ( v ) {
				st.title = v;
			}, { placeholder: sprintf( /* translators: %s: example page title */ __( 'Page title, e.g. %s', 'memzu-membership' ), meta.name.replace( / page$/i, '' ) ) } );
			var titleWrap = h( 'div', { class: 'mza-sp__newtitle' }, [ titleInput ] );
			var save = MZ.btn( __( 'Save', 'memzu-membership' ), { kind: 'accent', size: 'sm', icon: 'check', onClick: doSave } );

			function paint() {
				var page = pageById( st.page );
				var savedPage = pageById( cur.page );
				var dirty = JSON.stringify( [ st.page, st.form ] ) !== saved;
				titleWrap.hidden = st.page !== 'new';
				view.hidden = ! savedPage || dirty;
				if ( savedPage ) {
					view.href = savedPage.url;
				}

				// Status of what is saved now.
				var status;
				if ( ! cur.page ) {
					status = [ 'is-off', __( 'Not set', 'memzu-membership' ) ];
				} else if ( ! holds( savedPage, key, isForm ? cur.form : 0 ) ) {
					status = [ 'is-warn', isForm ? __( 'Form missing', 'memzu-membership' ) : __( 'Shortcode missing', 'memzu-membership' ) ];
				} else if ( savedPage && savedPage.status !== 'publish' ) {
					status = [ 'is-warn', __( 'Not published', 'memzu-membership' ) ];
				} else {
					status = [ 'is-ok', __( 'Live', 'memzu-membership' ) ];
				}
				pill.className = 'mza-sp__pill ' + status[ 0 ];
				pill.textContent = status[ 1 ];

				// What Save will do.
				var broken = cur.page && ! holds( savedPage, key, isForm ? cur.form : 0 );
				save.hidden = ! dirty && ! broken;
				save.lastChild.textContent = dirty ? __( 'Save', 'memzu-membership' ) : __( 'Fix it', 'memzu-membership' );
				MZ.clear( hint );
				var text = '';
				if ( st.page === 'new' ) {
					text = __( 'A new page will be created for this.', 'memzu-membership' );
				} else if ( ! st.page ) {
					text = '';
				} else if ( dirty || broken ) {
					if ( holds( page, key, isForm ? st.form : 0 ) ) {
						text = __( 'This page is ready. Saving makes it the one Memzu links to.', 'memzu-membership' );
					} else if ( isForm && holds( page, key, 0 ) ) {
						text = __( 'This page shows another form. Saving swaps it for the one you picked.', 'memzu-membership' );
					} else {
						text = isForm ? __( 'Saving adds the form at the end of this page.', 'memzu-membership' ) : __( 'Saving adds the shortcode at the end of this page.', 'memzu-membership' );
					}
				}
				if ( text ) {
					hint.appendChild( MZ.ico( 'info', 'ai-sm' ) );
					hint.appendChild( document.createTextNode( text ) );
				}
				hint.hidden = ! text;
			}

			function doSave() {
				if ( ! st.page ) {
					MZ.toast( __( 'Choose a page first', 'memzu-membership' ), 'error' );
					return;
				}
				MZ.loading( save, true );
				var body = { type: key, page: st.page, title: st.title };
				if ( isForm ) {
					body.form = st.form;
				}
				MZ.api( 'POST', '/placement', body ).then( function ( res ) {
					MZ.loading( save, false );
					if ( A.pages ) {
						A.pages[ key ] = res.current[ key ].url;
					}
					/* translators: %s: page name */
					MZ.toast( sprintf( __( '%s saved', 'memzu-membership' ), meta.name ) );
					load();
				} ).catch( function ( e ) {
					MZ.loading( save, false );
					MZ.fail( e );
				} );
			}

			var pageSel = MZ.select( st.page, [ { value: '', label: __( '— Choose a page —', 'memzu-membership' ) } ].concat( data.pages.map( function ( p ) {
				return { value: p.value, label: p.label + ( p.status !== 'publish' ? ' (' + p.status + ')' : '' ) };
			} ) ).concat( [ { value: 'new', label: __( '+ Create a new page', 'memzu-membership' ) } ] ), function ( v ) {
				st.page = v === 'new' || v === '' ? v : parseInt( v, 10 );
				paint();
				if ( st.page === 'new' ) {
					titleInput.focus();
				}
			} );
			var controls = [ h( 'label', { class: 'mza-sp__ctl' }, [ h( 'span', { text: __( 'Page', 'memzu-membership' ) } ), pageSel ] ) ];
			if ( isForm ) {
				controls.push( h( 'label', { class: 'mza-sp__ctl' }, [ h( 'span', { text: __( 'Form', 'memzu-membership' ) } ), typeForms.length ? MZ.select( st.form, typeForms.map( function ( f ) {
					return { value: f.id, label: f.title };
				} ), function ( v ) {
					st.form = parseInt( v, 10 );
					paint();
				} ) : h( 'a', { class: 'mza-help', href: '#/forms/new', text: __( 'Create a form first', 'memzu-membership' ) } ) ] ) );
			}

			var el = h( 'section', { class: 'mza-card mza-sprow', style: { '--pc': meta.color } }, [
				h( 'div', { class: 'mza-sprow__main' }, [
					h( 'span', { class: 'mza-sprow__icon', html: MZ.icon( meta.icon ) } ),
					h( 'div', { class: 'mza-sprow__name' }, [ h( 'strong', {}, [ meta.name, pill ] ), h( 'span', { text: meta.help } ) ] ),
					h( 'div', { class: 'mza-sprow__ctls' + ( isForm ? ' is-form' : '' ) }, controls ),
					h( 'div', { class: 'mza-sprow__act' }, [ view, save ] ),
				] ),
				titleWrap,
				hint,
			] );
			paint();
			return el;
		}

		load();
	};
} )( window );
