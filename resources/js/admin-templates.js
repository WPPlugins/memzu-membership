/**
 * Memzu admin — "new form" chooser and the template gallery.
 * Every template is a set: a matching login form and sign-up form.
 */
( function ( w ) {
	'use strict';

	var MZ = w.MZ;
	var A = w.MEMZU_ADMIN || {};
	var h = MZ.h;
	var __ = MZ.__;
	var sprintf = MZ.sprintf;
	var cache = null;

	function load() {
		if ( cache ) {
			return Promise.resolve( cache );
		}
		return MZ.api( 'GET', '/templates' ).then( function ( list ) {
			cache = list;
			return list;
		} );
	}
	MZ.loadTemplates = load;

	var TAGS = {
		fullpage: __( 'Full page', 'memzu-membership' ),
		universal: __( 'Any website', 'memzu-membership' ),
		split: __( 'Split', 'memzu-membership' ),
		dark: __( 'Dark', 'memzu-membership' ),
		glass: __( 'Glass', 'memzu-membership' ),
		minimal: __( 'Minimal', 'memzu-membership' ),
		bold: __( 'Bold', 'memzu-membership' ),
		banner: __( 'Banner', 'memzu-membership' ),
		business: __( 'Business', 'memzu-membership' ),
		light: __( 'Light', 'memzu-membership' ),
		soft: __( 'Soft', 'memzu-membership' ),
		warm: __( 'Warm', 'memzu-membership' ),
		card: __( 'Card', 'memzu-membership' ),
	};
	// Industries, in the order the gallery shows them.
	var INDUSTRIES = [
		[ 'universal', __( 'Any website', 'memzu-membership' ) ],
		[ 'business', __( 'Business & SaaS', 'memzu-membership' ) ],
		[ 'education', __( 'Education', 'memzu-membership' ) ],
		[ 'health', __( 'Health & fitness', 'memzu-membership' ) ],
		[ 'property', __( 'Real estate', 'memzu-membership' ) ],
		[ 'shopping', __( 'Shopping', 'memzu-membership' ) ],
		[ 'community', __( 'Nonprofit & community', 'memzu-membership' ) ],
		[ 'media', __( 'News & media', 'memzu-membership' ) ],
		[ 'creators', __( 'Creators', 'memzu-membership' ) ],
		[ 'events', __( 'Events', 'memzu-membership' ) ],
		[ 'careers', __( 'Jobs & careers', 'memzu-membership' ) ],
	];
	var INDUSTRY_LABEL = {};
	INDUSTRIES.forEach( function ( i ) {
		INDUSTRY_LABEL[ i[ 0 ] ] = i[ 1 ];
	} );
	var TYPE_LABEL = {
		login: __( 'Login', 'memzu-membership' ),
		register: __( 'Sign up', 'memzu-membership' ),
	};

	function builderUrl( id ) {
		return A.builderUrl + '&form=' + id;
	}

	/** Natural pixel width a form renders at. */
	function naturalWidth( style ) {
		if ( style.page_mode === 'full' || style.page_mode === 'fill' ) {
			return 1200;
		}
		var wdt = Math.max( 280, style.width || 460 );
		if ( style.layout === 'split' || style.layout === 'split_right' ) {
			wdt = wdt * 2 + 40;
		}
		if ( style.background && style.background !== 'none' ) {
			wdt += 96;
		}
		return Math.max( 420, wdt );
	}

	/**
	 * Live, scaled preview of a schema inside a box.
	 */
	function preview( schema, boxWidth, autoHeight ) {
		var nat = naturalWidth( schema.style || {} );
		var scale = Math.min( 1, boxWidth / ( nat + 40 ) );
		var holder = h( 'div', { class: 'mza-tplprev__holder', style: { width: nat + 'px', transform: 'translateX(-50%) scale(' + scale + ')' } }, MZ.renderForm( schema, {} ) );
		var wrap = h( 'div', { class: 'mza-tplprev' + ( autoHeight ? ' is-auto' : '' ) }, holder );
		if ( autoHeight ) {
			requestAnimationFrame( function () {
				wrap.style.height = Math.ceil( holder.offsetHeight * scale ) + 48 + 'px';
			} );
		}
		return wrap;
	}
	MZ.templatePreview = preview;

	// Fields people fill in (layout elements such as headings are not counted).
	function countFields( schema ) {
		return schema.fields.filter( function ( f ) {
			var t = A.fieldTypes && A.fieldTypes[ f.type ];
			return ! ( t && t.group === 'layout' );
		} ).length;
	}

	/* ==================================================================
	 * "New form": blank or template?
	 * ================================================================== */

	/**
	 * opts: { onCreated( form ), onDone() }
	 */
	function newForm( opts ) {
		opts = opts || {};
		var body = h( 'div', { class: 'mza-newform' } );
		var layer = MZ.modal( {
			title: __( 'Create a form', 'memzu-membership' ),
			text: __( 'How would you like to start?', 'memzu-membership' ),
			body: body,
			width: 620,
			actions: [ { label: __( 'Cancel', 'memzu-membership' ) } ],
		} );

		function bigChoice( icon, title, text, badge, onClick ) {
			var b = h( 'button', { type: 'button', class: 'mza-newform__choice' }, [
				h( 'span', { class: 'mza-newform__icon', html: MZ.icon( icon ) } ),
				h( 'span', { class: 'mza-newform__text' }, [ h( 'strong', {}, [ title, badge ? h( 'em', { text: badge } ) : null ] ), h( 'span', { text: text } ) ] ),
				MZ.ico( 'chevron', 'ai-sm' ),
			] );
			b.addEventListener( 'click', function () {
				onClick( b );
			} );
			return b;
		}

		function step1() {
			MZ.clear( body );
			var items = [
				bigChoice( 'sparkle', __( 'Use a template', 'memzu-membership' ), __( 'Pick a ready-made design. You get a matching login form and sign-up form in one click.', 'memzu-membership' ), __( 'Recommended', 'memzu-membership' ), function () {
					layer.close();
					gallery( { mode: 'create', onCreated: opts.onCreated, onDone: opts.onDone } );
				} ),
				bigChoice( 'plus', __( 'Start blank', 'memzu-membership' ), __( 'Begin with the basic fields and build the form yourself.', 'memzu-membership' ), '', step2 ),
			];
			items.forEach( function ( el ) {
				body.appendChild( el );
			} );
			MZ.enter( items, { stagger: 0.06, y: 10 } );
		}

		function step2() {
			MZ.clear( body );
			var back = h( 'button', { type: 'button', class: 'mza-newform__back' }, [ MZ.ico( 'arrowLeft', 'ai-sm' ), __( 'Back', 'memzu-membership' ) ] );
			back.addEventListener( 'click', step1 );
			body.appendChild( back );
			body.appendChild( h( 'p', { class: 'mza-newform__ask', text: __( 'What should this form do?', 'memzu-membership' ) } ) );
			var items = MZ.applyFilters( 'newform.kinds', [
				[ 'register', 'user', __( 'Sign-up form', 'memzu-membership' ), __( 'New visitors create an account.', 'memzu-membership' ) ],
				[ 'login', 'key', __( 'Login form', 'memzu-membership' ), __( 'Members sign in to their account.', 'memzu-membership' ) ],
			] ).map( function ( s ) {
				return bigChoice( s[ 1 ], s[ 2 ], s[ 3 ], '', function ( b ) {
					MZ.loading( b, true );
					MZ.api( 'POST', '/forms', { starter: s[ 0 ] } ).then( function ( f ) {
						layer.close();
						opts.onCreated( f );
					} ).catch( function ( e ) {
						MZ.loading( b, false );
						MZ.fail( e );
					} );
				} );
			} );
			items.forEach( function ( el ) {
				body.appendChild( el );
			} );
			MZ.enter( items, { stagger: 0.05, y: 10 } );
		}

		step1();
		return layer;
	}
	MZ.newFormDialog = newForm;

	/* ==================================================================
	 * Gallery
	 * ================================================================== */

	/**
	 * opts: { mode: 'create' | 'apply', type: 'login' | 'register' (apply only), onPick( tpl, how ), onCreated( form ), onDone() }
	 */
	function gallery( opts ) {
		opts = opts || {};
		var apply = opts.mode === 'apply';
		var state = { tag: '', q: '', detail: null, show: apply ? opts.type : 'register' };
		var bg = h( 'div', { class: 'mza-overlay', on: { click: close } } );
		var gridEl = h( 'div', { class: 'mza-tplgrid' } );
		var body = h( 'div', { class: 'mza-tplbody' } );
		var search = h( 'input', { type: 'search', placeholder: __( 'Search templates…', 'memzu-membership' ) } );
		var tagsEl = h( 'div', { class: 'mza-tpltags' } );
		var showSeg = apply ? null : MZ.segmented( state.show, [ { value: 'register', label: __( 'Show sign-up', 'memzu-membership' ) }, { value: 'login', label: __( 'Show login', 'memzu-membership' ) } ], function ( v ) {
			state.show = v;
			draw();
		} );
		var titleEl = h( 'h2', { text: apply ? __( 'Change the design', 'memzu-membership' ) : __( 'Choose a template', 'memzu-membership' ) } );
		var subEl = h( 'p', { text: apply ? __( 'Restyle this form in one click, or start over with a complete template.', 'memzu-membership' ) : __( 'Every template comes with a matching login form and sign-up form.', 'memzu-membership' ) } );
		var bar = h( 'div', { class: 'mza-tplbox__bar' }, [ h( 'label', { class: 'mza-search' }, [ MZ.ico( 'search' ), search ] ), tagsEl, showSeg ? h( 'div', { class: 'mza-tplbox__show' }, showSeg ) : null ] );
		var box = h( 'div', { class: 'mza-tplbox mz-admin', attrs: { role: 'dialog', 'aria-modal': 'true', 'aria-label': __( 'Templates', 'memzu-membership' ) } }, [
			h( 'header', { class: 'mza-tplbox__head' }, [ h( 'div', {}, [ titleEl, subEl ] ), MZ.iconBtn( 'x', __( 'Close', 'memzu-membership' ), close ) ] ),
			bar,
			body,
		] );
		box.style.minHeight = '0';
		document.body.appendChild( bg );
		document.body.appendChild( box );
		MZ.anim( bg, { opacity: [ 0, 1 ] }, { duration: 0.2 } );
		MZ.anim( box, { opacity: [ 0, 1 ], y: [ 30, 0 ], scale: [ 0.97, 1 ] }, { type: 'spring', stiffness: 380, damping: 32 } );

		var created = null;
		function onKey( e ) {
			if ( e.key === 'Escape' ) {
				e.preventDefault();
				if ( state.detail && ! created ) {
					state.detail = null;
					draw();
				} else {
					close();
				}
			}
		}
		document.addEventListener( 'keydown', onKey );
		// Forms made from a template are not saved until someone decides to keep them.
		var settled = false;
		function close() {
			if ( created && ! settled ) {
				askKeep();
				return;
			}
			document.removeEventListener( 'keydown', onKey );
			MZ.anim( box, { opacity: 0, y: 20 }, { duration: 0.2 } ).then( function () {
				box.remove();
			} );
			MZ.anim( bg, { opacity: 0 }, { duration: 0.2 } ).then( function () {
				bg.remove();
			} );
			if ( ! MZ.ANIM ) {
				box.remove();
				bg.remove();
			}
			if ( created && opts.onDone ) {
				opts.onDone();
			}
		}

		function askKeep() {
			var ids = Object.keys( created ).map( function ( k ) {
				return created[ k ].id;
			} );
			MZ.modal( {
				title: __( 'Keep these forms?', 'memzu-membership' ),
				text: __( 'They are not saved yet. Keep them as drafts to finish later, or discard them.', 'memzu-membership' ),
				width: 460,
				actions: [
					{ label: __( 'Cancel', 'memzu-membership' ) },
					{ label: __( 'Discard', 'memzu-membership' ), kind: 'danger', keepOpen: true, onClick: function ( c, b ) {
						MZ.loading( b, true );
						Promise.all( ids.map( function ( id ) {
							return MZ.api( 'DELETE', '/forms/' + id ).catch( function () {} );
						} ) ).then( function () {
							c();
							settled = true;
							created = null;
							close();
						} );
						return false;
					} },
					{ label: __( 'Keep as drafts', 'memzu-membership' ), kind: 'primary', keepOpen: true, onClick: function ( c, b ) {
						MZ.loading( b, true );
						Promise.all( ids.map( function ( id ) {
							return MZ.api( 'POST', '/forms/' + id + '/status', { status: 'draft' } );
						} ) ).then( function () {
							c();
							settled = true;
							MZ.toast( __( 'Saved as drafts', 'memzu-membership' ) );
							close();
						} ).catch( function ( e ) {
							MZ.loading( b, false );
							MZ.fail( e );
						} );
						return false;
					} },
				],
			} );
		}

		var t;
		search.addEventListener( 'input', function () {
			clearTimeout( t );
			t = setTimeout( function () {
				state.q = search.value.trim().toLowerCase();
				draw();
			}, 150 );
		} );

		var list = [];
		body.appendChild( MZ.skeleton( 4, 120 ) );
		load().then( function ( res ) {
			list = res;
			drawTags();
			draw();
		} ).catch( function ( e ) {
			MZ.fail( e );
			close();
		} );

		function drawTags() {
			MZ.clear( tagsEl );
			var used = {};
			list.forEach( function ( tp ) {
				used[ tp.industry || 'universal' ] = true;
			} );
			[ '' ].concat( INDUSTRIES.map( function ( i ) {
				return i[ 0 ];
			} ).filter( function ( id ) {
				return used[ id ];
			} ) ).forEach( function ( tg ) {
				var b = h( 'button', { type: 'button', class: state.tag === tg ? 'is-on' : '', text: tg ? INDUSTRY_LABEL[ tg ] : __( 'All', 'memzu-membership' ) } );
				b.addEventListener( 'click', function () {
					state.tag = tg;
					drawTags();
					draw();
				} );
				tagsEl.appendChild( b );
			} );
		}

		function filtered() {
			return list.filter( function ( tp ) {
				var hay = tp.name + ' ' + tp.description + ' ' + ( INDUSTRY_LABEL[ tp.industry ] || '' ) + ' ' + tp.tags.join( ' ' );
				return ( ! state.tag || tp.industry === state.tag ) && ( ! state.q || hay.toLowerCase().indexOf( state.q ) > -1 );
			} );
		}

		function draw() {
			MZ.clear( body );
			bar.hidden = !! state.detail;
			if ( state.detail ) {
				return drawDetail( state.detail );
			}
			MZ.clear( gridEl );
			var items = filtered();
			items.forEach( function ( tp ) {
				gridEl.appendChild( card( tp ) );
			} );
			// Add-ons add cards after the templates (only on the unfiltered list).
			if ( ! state.tag && ! state.q ) {
				MZ.applyFilters( 'templates.after', [], close ).forEach( function ( node ) {
					gridEl.appendChild( node );
				} );
			}
			if ( ! items.length ) {
				gridEl.appendChild( MZ.empty( 'search', __( 'No templates match', 'memzu-membership' ), __( 'Try another style.', 'memzu-membership' ) ) );
			}
			body.appendChild( gridEl );
			MZ.enter( Array.prototype.slice.call( gridEl.children ), { stagger: 0.035, y: 18 } );
		}

		function card( tp ) {
			var schema = tp.forms[ state.show ];
			var prevBox = h( 'div', { class: 'mza-tplcard__preview', style: { '--fc': schema.style.accent || '#4f46e5' } } );
			var useBtn = MZ.btn( apply ? __( 'Choose', 'memzu-membership' ) : __( 'Use template', 'memzu-membership' ), { kind: 'accent', size: 'sm' } );
			var c = h( 'article', { class: 'mza-tplcard', attrs: { tabindex: '0' } }, [
				prevBox,
				h( 'div', { class: 'mza-tplcard__body' }, [
					h( 'div', { class: 'mza-row mza-row--between', style: { flexWrap: 'nowrap' } }, [
						h( 'h3', { text: tp.name } ),
						apply ? null : h( 'span', { class: 'mza-tplcard__pair', title: __( 'Includes a login and a sign-up form', 'memzu-membership' ) }, [ MZ.ico( 'layers', 'ai-sm' ), __( 'Login + Sign up', 'memzu-membership' ) ] ),
					] ),
					h( 'p', { text: tp.description } ),
				] ),
				h( 'span', { class: 'mza-tplcard__industry', text: INDUSTRY_LABEL[ tp.industry ] || '' } ),
				h( 'div', { class: 'mza-tplcard__hover' }, [ MZ.btn( __( 'Preview', 'memzu-membership' ), { size: 'sm', icon: 'eye', onClick: function ( e ) {
					e.stopPropagation();
					openDetail( tp, c );
				} } ), useBtn ] ),
			] );
			useBtn.addEventListener( 'click', function ( e ) {
				e.stopPropagation();
				if ( apply ) {
					openDetail( tp, c );
				} else {
					use( tp, '', useBtn );
				}
			} );
			c.addEventListener( 'click', function () {
				openDetail( tp, c );
			} );
			c.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Enter' && e.target === c ) {
					openDetail( tp, c );
				}
			} );
			// Render after layout so the box width is known.
			requestAnimationFrame( function () {
				prevBox.appendChild( preview( schema, prevBox.clientWidth || 320 ) );
			} );
			return c;
		}

		function openDetail( tp, fromCard ) {
			var from = fromCard ? fromCard.getBoundingClientRect() : null;
			state.detail = tp;
			draw();
			var stage = body.querySelector( '.mza-tpldetail__stage' );
			if ( from && stage && MZ.ANIM ) {
				var to = stage.getBoundingClientRect();
				MZ.M.animate( stage, { x: [ from.left - to.left, 0 ], y: [ from.top - to.top, 0 ], scale: [ from.width / to.width, 1 ], opacity: [ 0.4, 1 ] }, { type: 'spring', stiffness: 260, damping: 30 } );
			}
		}

		function drawDetail( tp ) {
			var device = 'desktop';
			var show = state.show;
			var stage = h( 'div', { class: 'mza-tpldetail__stage' } );
			function paint() {
				MZ.clear( stage );
				var schema = tp.forms[ show ];
				var frame = h( 'div', { class: 'mza-tpldetail__frame mza-tpldetail__frame--' + device } );
				stage.appendChild( frame );
				if ( device === 'mobile' ) {
					var node = MZ.renderForm( schema, {} );
					node.classList.add( 'mzb-device--mobile' );
					frame.appendChild( h( 'div', { class: 'mzb-device mzb-device--mobile' }, node ) );
				} else {
					frame.appendChild( preview( schema, stage.clientWidth - 40, true ) );
				}
				MZ.anim( frame, { opacity: [ 0, 1 ] }, { duration: 0.3 } );
			}

			var actions = h( 'div', { class: 'mza-stack', style: { gap: '8px' } } );
			if ( apply ) {
				var designBtn = MZ.btn( __( 'Apply design only', 'memzu-membership' ), { kind: 'accent', size: 'lg', icon: 'palette' } );
				designBtn.addEventListener( 'click', function () {
					pickApply( tp, 'design' );
				} );
				var allBtn = MZ.btn( __( 'Replace the whole form', 'memzu-membership' ), { size: 'lg', icon: 'refresh' } );
				allBtn.addEventListener( 'click', function () {
					pickApply( tp, 'all' );
				} );
				actions.appendChild( designBtn );
				actions.appendChild( h( 'p', { class: 'mza-help', text: __( 'Keeps your fields and texts. Changes colors, theme, layout and the brand panel.', 'memzu-membership' ) } ) );
				actions.appendChild( allBtn );
				actions.appendChild( h( 'p', { class: 'mza-help', text: __( 'Uses the template’s fields and texts too.', 'memzu-membership' ) } ) );
			} else {
				var go = MZ.btn( __( 'Use this template', 'memzu-membership' ), { kind: 'accent', size: 'lg', icon: 'check' } );
				go.addEventListener( 'click', function () {
					use( tp, '', go );
				} );
				actions.appendChild( go );
				actions.appendChild( h( 'p', { class: 'mza-help', text: __( 'Creates both forms. You can edit everything afterwards.', 'memzu-membership' ) } ) );
				var onlyRow = h( 'div', { class: 'mza-tpldetail__only' }, [ h( 'span', { text: __( 'Need just one?', 'memzu-membership' ) } ) ] );
				[ 'login', 'register' ].forEach( function ( type ) {
					var l = h( 'button', { type: 'button', class: 'mza-linkbtn', text: type === 'login' ? __( 'Only the login form', 'memzu-membership' ) : __( 'Only the sign-up form', 'memzu-membership' ) } );
					l.addEventListener( 'click', function () {
						use( tp, type, l );
					} );
					onlyRow.appendChild( l );
				} );
				actions.appendChild( onlyRow );
			}

			var includes = h( 'div', { class: 'mza-tpldetail__includes' } );
			( apply ? [ opts.type ] : [ 'register', 'login' ] ).forEach( function ( type ) {
				var sc = tp.forms[ type ];
				includes.appendChild( h( 'div', { class: 'mza-tpldetail__inc' }, [
					h( 'span', { class: 'mza-tpldetail__incicon', html: MZ.icon( type === 'login' ? 'key' : 'user' ) } ),
					h( 'div', {}, [
						h( 'strong', { text: type === 'login' ? __( 'Login form', 'memzu-membership' ) : __( 'Sign-up form', 'memzu-membership' ) } ),
						h( 'span', { text: MZ.applyFilters( 'templates.formInfo', sprintf( /* translators: %d: number of fields */ MZ._n( '%d field', '%d fields', countFields( sc ), 'memzu-membership' ), countFields( sc ) ), sc ) } ),
					] ),
				] ) );
			} );

			var topRight = h( 'div', { class: 'mza-row', style: { gap: '8px' } }, [
				apply ? null : MZ.segmented( show, [ { value: 'register', label: TYPE_LABEL.register }, { value: 'login', label: TYPE_LABEL.login } ], function ( v ) {
					show = v;
					paint();
				} ),
				MZ.segmented( 'desktop', [ { value: 'desktop', icon: 'desktop', title: __( 'Desktop', 'memzu-membership' ) }, { value: 'mobile', icon: 'mobile', title: __( 'Phone', 'memzu-membership' ) } ], function ( v ) {
					device = v;
					paint();
				} ),
			] );

			body.appendChild( h( 'div', { class: 'mza-tpldetail' }, [
				h( 'div', { class: 'mza-tpldetail__main' }, [
					h( 'div', { class: 'mza-row mza-row--between', style: { marginBottom: '12px' } }, [
						MZ.btn( __( 'All templates', 'memzu-membership' ), { kind: 'ghost', icon: 'arrowLeft', onClick: function () {
							state.detail = null;
							draw();
						} } ),
						topRight,
					] ),
					stage,
				] ),
				h( 'aside', { class: 'mza-tpldetail__side' }, [
					h( 'h2', { text: tp.name } ),
					h( 'p', { text: tp.description } ),
					h( 'div', { class: 'mza-tplcard__tags' }, tp.tags.map( function ( tg ) {
						return h( 'span', { text: MZ.applyFilters( 'templates.tags', TAGS )[ tg ] || tg } );
					} ) ),
					h( 'h4', { class: 'mza-tpldetail__label', text: apply ? __( 'For this form', 'memzu-membership' ) : __( 'What you get', 'memzu-membership' ) } ),
					includes,
					actions,
				] ),
			] ) );
			requestAnimationFrame( paint );
		}

		function pickApply( tp, how ) {
			var picked = JSON.parse( JSON.stringify( tp ) );
			picked.schema = tp.forms[ opts.type ];
			opts.onPick( picked, how );
			close();
		}

		function use( tp, only, b ) {
			MZ.loading( b, true );
			MZ.api( 'POST', '/templates/' + tp.id + '/use', only ? { only: only } : {} ).then( function ( res ) {
				MZ.loading( b, false );
				if ( only ) {
					close();
					opts.onCreated( res[ only ] );
					return;
				}
				created = res;
				drawDone( tp, res );
			} ).catch( function ( e ) {
				MZ.loading( b, false );
				MZ.fail( e );
			} );
		}

		/* After a set is created: edit either form, or put both live in one click. */
		function drawDone( tp, res ) {
			state.detail = tp;
			bar.hidden = true;
			titleEl.textContent = __( 'Your forms are ready', 'memzu-membership' );
			/* translators: %s: template name */
			subEl.textContent = sprintf( __( '“%s” created a login form and a sign-up form with the same design.', 'memzu-membership' ), tp.name );
			MZ.clear( body );

			var pair = h( 'div', { class: 'mza-done__pair' } );
			[ 'register', 'login' ].forEach( function ( type ) {
				var f = res[ type ];
				var prevBox = h( 'div', { class: 'mza-done__preview' } );
				pair.appendChild( h( 'article', { class: 'mza-done__form' }, [
					prevBox,
					h( 'div', { class: 'mza-done__meta' }, [
						h( 'div', {}, [ h( 'span', { class: 'mza-chip ' + ( type === 'login' ? 'mza-chip--blue' : 'mza-chip--violet' ), text: TYPE_LABEL[ type ] } ), h( 'strong', { text: f.title } ) ] ),
						h( 'a', { class: 'mza-btn mza-btn--sm', href: builderUrl( f.id ), on: { click: function () {
							settled = true;
						} } }, [ MZ.ico( 'pen', 'ai-sm' ), __( 'Edit', 'memzu-membership' ) ] ),
					] ),
				] ) );
				requestAnimationFrame( function () {
					prevBox.appendChild( preview( f.schema, prevBox.clientWidth || 360 ) );
				} );
			} );

			var live = h( 'section', { class: 'mza-done__live' } );
			live.appendChild( h( 'span', { class: 'mza-done__liveicon', html: MZ.icon( 'globe' ) } ) );
			live.appendChild( h( 'div', { class: 'mza-done__livetext' }, [
				h( 'strong', { text: __( 'Use them on your site now?', 'memzu-membership' ) } ),
				h( 'span', { text: __( 'They replace the forms on your login page and sign-up page. Your old forms are kept.', 'memzu-membership' ) } ),
			] ) );
			/* How the forms show on their pages: the whole page, as previewed, or just the form inside the theme. */
			var look = 'page';
			var lookHint = h( 'small', { class: 'mza-done__lookhint' } );
			var setHint = function () {
				lookHint.textContent = look === 'page'
					? __( 'The design fills the page between your theme’s header and footer, just like the preview.', 'memzu-membership' )
					: __( 'Only the form is added to the page content. The rest of the page keeps your theme’s look.', 'memzu-membership' );
			};
			setHint();
			var lookRow = h( 'div', { class: 'mza-done__look' }, [
				h( 'span', { class: 'mza-done__looklabel', text: __( 'Show as', 'memzu-membership' ) } ),
				MZ.segmented( look, [ { value: 'page', label: __( 'Full page', 'memzu-membership' ) }, { value: 'theme', label: __( 'Form only', 'memzu-membership' ) } ], function ( v ) {
					look = v;
					setHint();
				} ),
				lookHint,
			] );
			live.querySelector( '.mza-done__livetext' ).appendChild( lookRow );
			var later = MZ.btn( __( 'Not now', 'memzu-membership' ), { kind: 'ghost', onClick: close } );
			var go = MZ.btn( __( 'Yes, put them live', 'memzu-membership' ), { kind: 'accent', icon: 'check' } );
			go.addEventListener( 'click', function () {
				MZ.loading( go, true );
				MZ.api( 'GET', '/placement' ).then( function ( pl ) {
					var cur = pl.current;
					return MZ.api( 'POST', '/placement', { type: 'login', page: cur.login.page || 'new', form: res.login.id, look: look } ).then( function () {
						return MZ.api( 'POST', '/placement', { type: 'register', page: cur.register.page || 'new', form: res.register.id, look: look } );
					} );
				} ).then( function ( pl ) {
					var cur = pl.current;
					if ( A.pages ) {
						A.pages.login = cur.login.url;
						A.pages.register = cur.register.url;
					}
					MZ.clear( live );
					live.classList.add( 'is-done' );
					settled = true;
					live.appendChild( h( 'span', { class: 'mza-done__liveicon', html: MZ.icon( 'check' ) } ) );
					live.appendChild( h( 'div', { class: 'mza-done__livetext' }, [
						h( 'strong', { text: __( 'Live on your site', 'memzu-membership' ) } ),
						h( 'span', { text: __( 'Visitors now see the new design.', 'memzu-membership' ) } ),
					] ) );
					live.appendChild( h( 'div', { class: 'mza-row', style: { gap: '8px' } }, [
						h( 'a', { class: 'mza-btn', href: cur.login.url, target: '_blank', attrs: { rel: 'noopener' } }, [ MZ.ico( 'external', 'ai-sm' ), __( 'Login page', 'memzu-membership' ) ] ),
						h( 'a', { class: 'mza-btn', href: cur.register.url, target: '_blank', attrs: { rel: 'noopener' } }, [ MZ.ico( 'external', 'ai-sm' ), __( 'Sign-up page', 'memzu-membership' ) ] ),
						MZ.btn( __( 'Done', 'memzu-membership' ), { kind: 'primary', onClick: close } ),
					] ) );
					MZ.anim( live, { scale: [ 0.98, 1 ] }, { type: 'spring', stiffness: 400, damping: 20 } );
					MZ.toast( __( 'Your new forms are live', 'memzu-membership' ) );
				} ).catch( function ( e ) {
					MZ.loading( go, false );
					MZ.fail( e );
				} );
			} );
			live.appendChild( h( 'div', { class: 'mza-row', style: { gap: '8px' } }, [ later, go ] ) );

			body.appendChild( h( 'div', { class: 'mza-done' }, [ pair, live ] ) );
			MZ.enter( Array.prototype.slice.call( pair.children ).concat( [ live ] ), { stagger: 0.08, y: 16 } );
		}

		return { close: close };
	}
	MZ.templateGallery = gallery;
} )( window );
