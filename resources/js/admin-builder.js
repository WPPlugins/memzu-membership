/**
 * Memzu — full-screen form builder.
 * Left: field palette. Centre: the real form (same markup as the site). Right: inspector.
 */
( function ( w ) {
	'use strict';

	var MZ = w.MZ;
	var A = MZ.A;
	var h = MZ.h;
	var __ = MZ.__;
	var sprintf = MZ.sprintf;
	var root = document.getElementById( 'memzu-app' );
	if ( ! root || A.screen !== 'builder' ) {
		return;
	}
	var TYPES = A.fieldTypes || {};
	var GROUPS = [
		[ 'account', __( 'Account', 'memzu-membership' ) ],
		[ 'login', __( 'Login', 'memzu-membership' ) ],
		[ 'profile', __( 'Profile', 'memzu-membership' ) ],
		[ 'choice', __( 'Choices', 'memzu-membership' ) ],
		[ 'advanced', __( 'Advanced', 'memzu-membership' ) ],
		[ 'layout', __( 'Layout', 'memzu-membership' ) ],
	];
	// How each field type behaves in the inspector. Add-ons that add field types extend these lists.
	var BT = MZ.applyFilters( 'builder.types', {
		inputless: [],
		noPlaceholder: [ 'plan', 'avatar' ],
		alwaysRequired: [ 'user_email', 'login_id', 'login_password' ],
		requiredByDefault: [],
		noHelp: [],
		noRequired: [],
		noWidth: [ 'plan' ],
		noProfile: [ 'user_pass', 'user_pass_confirm', 'plan', 'user_email', 'user_login' ],
		icon: [ 'user_login', 'login_id', 'first_name', 'last_name', 'display_name', 'user_email', 'user_pass', 'login_password', 'user_pass_confirm', 'user_url' ],
		maxlength: [ 'text', 'textarea', 'description', 'display_name' ],
		defaultValue: [ 'text', 'phone' ],
		maxSize: [ 'avatar' ],
	} );
	var INPUTLESS = BT.inputless;

	/* ------------------------------------------------------------------
	 * State
	 * ------------------------------------------------------------------ */
	var formId = A.formId;
	var model = null; // { id, title, schema, stats }
	var selected = null; // field id | 'form'
	var tab = 'field';
	var device = 'desktop';
	var history = [];
	var future = [];
	var saved = '';
	var makeDefault = false;

	function uid() {
		return 'f' + Math.random().toString( 36 ).slice( 2, 10 );
	}
	function fields() {
		return model.schema.fields;
	}
	function find( id ) {
		return fields().filter( function ( f ) {
			return f.id === id;
		} )[ 0 ];
	}
	function indexOf( id ) {
		for ( var i = 0; i < fields().length; i++ ) {
			if ( fields()[ i ].id === id ) {
				return i;
			}
		}
		return -1;
	}
	function snapshot() {
		return JSON.stringify( { title: model.title, schema: model.schema } );
	}
	var commitTimer = null;
	/** Records an undo step. Text edits are grouped. */
	function commit( grouped ) {
		if ( grouped ) {
			clearTimeout( commitTimer );
			commitTimer = setTimeout( function () {
				pushHistory();
			}, 500 );
		} else {
			clearTimeout( commitTimer );
			pushHistory();
		}
		markDirty();
	}
	var lastSnap = '';
	function pushHistory() {
		var snap = snapshot();
		if ( snap === lastSnap ) {
			return;
		}
		if ( lastSnap ) {
			history.push( lastSnap );
			if ( history.length > 80 ) {
				history.shift();
			}
		}
		lastSnap = snap;
		future = [];
		paintUndo();
	}
	function restore( snap ) {
		var d = JSON.parse( snap );
		model.title = d.title;
		model.schema = d.schema;
		lastSnap = snap;
		titleInput.value = model.title;
		if ( selected && selected !== 'form' && ! find( selected ) ) {
			selected = null;
		}
		renderCanvas();
		renderInspector();
		renderPalette();
		paintUndo();
		markDirty();
	}
	function undo() {
		clearTimeout( commitTimer );
		pushHistory();
		if ( ! history.length ) {
			return;
		}
		future.push( lastSnap );
		restore( history.pop() );
	}
	function redo() {
		if ( ! future.length ) {
			return;
		}
		history.push( lastSnap );
		restore( future.pop() );
	}

	/* ------------------------------------------------------------------
	 * Layout
	 * ------------------------------------------------------------------ */
	MZ.clear( root );
	var titleInput = h( 'input', { type: 'text', attrs: { 'aria-label': __( 'Form name', 'memzu-membership' ) } } );
	var typeChip = h( 'span', { class: 'mza-chip mza-chip--violet' } );
	var undoBtn = MZ.iconBtn( 'undo', __( 'Undo (⌘Z)', 'memzu-membership' ), undo );
	var redoBtn = MZ.iconBtn( 'redo', __( 'Redo (⇧⌘Z)', 'memzu-membership' ), redo );
	var savedLabel = h( 'span', { class: 'mzb-saved' } );
	var saveBtn = MZ.btn( __( 'Save', 'memzu-membership' ), { kind: 'accent', icon: 'check', onClick: save } );
	var deviceSeg = MZ.segmented( 'desktop', [
		{ value: 'desktop', icon: 'desktop', title: __( 'Desktop', 'memzu-membership' ) },
		{ value: 'tablet', icon: 'tablet', title: __( 'Tablet', 'memzu-membership' ) },
		{ value: 'mobile', icon: 'mobile', title: __( 'Phone', 'memzu-membership' ) },
	], function ( v ) {
		device = v;
		deviceEl.className = 'mzb-device mzb-device--' + v;
		MZ.anim( deviceEl, { opacity: [ 0.5, 1 ], scale: [ 0.985, 1 ] }, { duration: 0.35, ease: MZ.EASE } );
	} );
	var backLink = h( 'a', { class: 'mza-iconbtn', href: A.appUrl + '#/forms', title: __( 'Back to forms', 'memzu-membership' ), html: MZ.icon( 'arrowLeft' ) } );
	backLink.addEventListener( 'click', function ( e ) {
		e.preventDefault();
		leave( backLink.href );
	} );
	var draftChip = h( 'span', { class: 'mza-chip mza-chip--amber', hidden: true, text: __( 'Draft', 'memzu-membership' ) } );
	var top = h( 'header', { class: 'mzb-top' }, [
		h( 'div', { class: 'mzb-top__title' }, [
			backLink,
			h( 'span', { class: 'mza-logo', html: MZ.icon( 'logo' ) } ),
			titleInput,
			typeChip,
			draftChip,
		] ),
		h( 'div', { class: 'mzb-top__center' }, deviceSeg ),
		h( 'div', { class: 'mzb-top__right' }, [ MZ.btn( __( 'Templates', 'memzu-membership' ), { icon: 'sparkle', onClick: openTemplates } ), undoBtn, redoBtn, savedLabel, saveBtn ] ),
	] );
	var paletteHost = h( 'div', { class: 'mzb-palette' } );
	var paletteSearch = h( 'input', { type: 'search', placeholder: __( 'Find a field…', 'memzu-membership' ) } );
	var left = h( 'aside', { class: 'mzb-left' }, [ h( 'div', { class: 'mzb-panel-tabs' }, h( 'label', { class: 'mza-search', style: { maxWidth: 'none' } }, [ MZ.ico( 'search' ), paletteSearch ] ) ), paletteHost ] );
	var canvas = h( 'div', { class: 'mzb-canvas' } );
	var deviceEl = h( 'div', { class: 'mzb-device mzb-device--desktop' }, canvas );
	var stage = h( 'div', { class: 'mzb-stage' }, h( 'div', { class: 'mzb-stage__inner' }, deviceEl ) );
	var inspTabsHost = h( 'div', { class: 'mzb-panel-tabs' } );
	var inspector = h( 'div' );
	var right = h( 'aside', { class: 'mzb-right' }, [ inspTabsHost, inspector ] );
	var app = h( 'div', { class: 'mzb' }, [ top, h( 'div', { class: 'mzb-body' }, [ left, stage, right ] ) ] );
	root.appendChild( app );

	titleInput.addEventListener( 'input', function () {
		model.title = titleInput.value;
		commit( true );
	} );
	paletteSearch.addEventListener( 'input', renderPalette );

	/* ------------------------------------------------------------------
	 * Palette
	 * ------------------------------------------------------------------ */
	function allowed( type ) {
		var meta = TYPES[ type ];
		if ( ! meta ) {
			return false;
		}
		if ( model.schema.type === 'login' ) {
			return meta.forms === 'login' || meta.forms === 'both';
		}
		return meta.forms === 'register' || meta.forms === 'both';
	}
	function used( type ) {
		return TYPES[ type ] && TYPES[ type ].single && fields().some( function ( f ) {
			return f.type === type;
		} );
	}
	function renderPalette() {
		MZ.clear( paletteHost );
		var q = paletteSearch.value.trim().toLowerCase();
		GROUPS.forEach( function ( g ) {
			var types = Object.keys( TYPES ).filter( function ( t ) {
				return TYPES[ t ].group === g[ 0 ] && allowed( t ) && ( ! q || TYPES[ t ].label.toLowerCase().indexOf( q ) > -1 );
			} );
			if ( ! types.length ) {
				return;
			}
			var tiles = h( 'div', { class: 'mzb-tiles' } );
			types.forEach( function ( t ) {
				var isUsed = used( t );
				var tile = h( 'button', { type: 'button', class: 'mzb-tile' + ( isUsed ? ' is-used' : '' ), title: isUsed ? __( 'Already in the form', 'memzu-membership' ) : sprintf( /* translators: %s: field type name */ __( 'Click or drag to add “%s”', 'memzu-membership' ), TYPES[ t ].label ) }, [ MZ.ico( TYPES[ t ].icon ), h( 'span', { text: TYPES[ t ].label } ) ] );
				if ( ! isUsed ) {
					tile.addEventListener( 'pointerdown', function ( e ) {
						startDrag( e, { kind: 'new', type: t, label: TYPES[ t ].label, icon: TYPES[ t ].icon }, tile );
					} );
				}
				tiles.appendChild( tile );
			} );
			paletteHost.appendChild( h( 'div', { class: 'mzb-group' }, [ h( 'h4', { text: g[ 1 ] } ), tiles ] ) );
		} );
		MZ.applyFilters( 'builder.palette', [], model.schema.type ).forEach( function ( node ) {
			paletteHost.appendChild( node );
		} );
		paletteHost.appendChild( h( 'p', { class: 'mza-help', style: { padding: '4px 6px 20px' }, text: model.schema.type === 'login' ? __( 'Login forms always use username or email and password.', 'memzu-membership' ) : __( 'Tip: drag fields in the form to change their order.', 'memzu-membership' ) } ) );
	}

	function newField( type ) {
		var meta = TYPES[ type ];
		var f = { id: uid(), type: type, label: meta.label, placeholder: '', help: '', required: BT.alwaysRequired.indexOf( type ) > -1 || BT.requiredByDefault.indexOf( type ) > -1, width: 'full', default: '', maxlength: 0, accept: 'images', max_size: 2048, profile: true, editable: true, icon: true, plans: [] };
		return MZ.applyFilters( 'builder.newField', f, type, meta );
	}
	function addField( type, at ) {
		var f = newField( type );
		var list = fields();
		if ( at === undefined ) {
			var si = selected && selected !== 'form' ? indexOf( selected ) : -1;
			at = si > -1 ? si + 1 : list.length;
		}
		list.splice( at, 0, f );
		selected = f.id;
		tab = 'field';
		commit();
		renderCanvas( f.id );
		renderInspector();
		renderPalette();
		var el = canvas.querySelector( '[data-field="' + f.id + '"]' );
		if ( el ) {
			el.scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
		}
	}

	/* ------------------------------------------------------------------
	 * Canvas
	 * ------------------------------------------------------------------ */
	function fieldEls() {
		return MZ.$$( '[data-field]', canvas ).filter( function ( el ) {
			return el.closest( '.mzb-canvas' ) === canvas;
		} );
	}
	function rects() {
		var map = {};
		fieldEls().forEach( function ( el ) {
			map[ el.dataset.field ] = el.getBoundingClientRect();
		} );
		return map;
	}
	function renderCanvas( fresh ) {
		var before = rects();
		MZ.clear( canvas );
		var node = MZ.renderForm( model.schema, {
			builder: true,
			onField: function ( el, f ) {
				el.classList.toggle( 'is-selected', selected === f.id );
				el.appendChild( h( 'span', { class: 'mzb-badge', text: ( TYPES[ f.type ] || {} ).label || f.type } ) );
				MZ.applyFilters( 'builder.fieldFlags', [], f ).forEach( function ( flag ) {
					el.appendChild( flag );
				} );
				el.appendChild( h( 'span', { class: 'mzb-handle' }, [
					h( 'button', { type: 'button', class: 'mzb-grip', title: __( 'Drag to move', 'memzu-membership' ), html: MZ.icon( 'grip' ), on: { pointerdown: function ( e ) {
						e.stopPropagation();
						startDrag( e, { kind: 'move', id: f.id, label: f.label || ( TYPES[ f.type ] || {} ).label, icon: ( TYPES[ f.type ] || {} ).icon } );
					} } } ),
					h( 'button', { type: 'button', title: __( 'Move up', 'memzu-membership' ), html: MZ.icon( 'arrowUp' ), on: { click: function ( e ) {
						e.stopPropagation();
						move( f.id, -1 );
					} } } ),
					h( 'button', { type: 'button', title: __( 'Move down', 'memzu-membership' ), html: MZ.icon( 'arrowDown' ), on: { click: function ( e ) {
						e.stopPropagation();
						move( f.id, 1 );
					} } } ),
					TYPES[ f.type ] && ! TYPES[ f.type ].single ? h( 'button', { type: 'button', title: __( 'Duplicate (⌘D)', 'memzu-membership' ), html: MZ.icon( 'copy' ), on: { click: function ( e ) {
						e.stopPropagation();
						duplicate( f.id );
					} } } ) : null,
					canRemove( f ) ? h( 'button', { type: 'button', title: __( 'Delete', 'memzu-membership' ), html: MZ.icon( 'trash' ), on: { click: function ( e ) {
						e.stopPropagation();
						remove( f.id );
					} } } ) : null,
				] ) );
				el.addEventListener( 'click', function ( e ) {
					e.stopPropagation();
					select( f.id );
				} );
			},
		} );
		canvas.appendChild( node );
		MZ.$$( '.mzb-headzone', canvas ).forEach( function ( z ) {
			z.classList.toggle( 'is-selected', selected === 'form' && z.dataset.zone === 'head' );
			z.addEventListener( 'click', function ( e ) {
				e.stopPropagation();
				if ( z.dataset.zone === 'panel' || z.dataset.zone === 'page' ) {
					selected = null;
					tab = 'style';
					renderCanvas();
					renderInspector();
					var t = inspector.querySelector( z.dataset.zone === 'page' ? '[data-key="page_mode"]' : '[data-key="side_title"]' );
					if ( t ) {
						t.scrollIntoView( { block: 'center', behavior: 'smooth' } );
						t.focus();
					}
					return;
				}
				selected = 'form';
				tab = 'form';
				renderCanvas();
				renderInspector();
				var target = z.dataset.zone === 'submit' ? inspector.querySelector( '[data-key="submit_label"]' ) : inspector.querySelector( '[data-key="title"]' );
				if ( target ) {
					target.focus();
					target.select();
				}
			} );
		} );
		// FLIP: slide fields from their previous spots.
		if ( MZ.ANIM ) {
			fieldEls().forEach( function ( el ) {
				var id = el.dataset.field;
				var old = before[ id ];
				if ( id === fresh ) {
					MZ.M.animate( el, { opacity: [ 0, 1 ], scale: [ 0.92, 1 ], y: [ -10, 0 ] }, { type: 'spring', stiffness: 380, damping: 24 } );
					return;
				}
				if ( ! old ) {
					return;
				}
				var now = el.getBoundingClientRect();
				var dx = old.left - now.left;
				var dy = old.top - now.top;
				if ( Math.abs( dx ) > 1 || Math.abs( dy ) > 1 ) {
					MZ.M.animate( el, { x: [ dx, 0 ], y: [ dy, 0 ] }, { type: 'spring', stiffness: 420, damping: 34 } );
				}
			} );
		}
	}
	canvas.addEventListener( 'click', function () {
		select( null );
	} );
	stage.addEventListener( 'click', function ( e ) {
		if ( e.target === stage || e.target.classList.contains( 'mzb-stage__inner' ) ) {
			select( null );
		}
	} );

	function canRemove( f ) {
		if ( model.schema.type === 'login' ) {
			return [ 'login_id', 'login_password' ].indexOf( f.type ) === -1;
		}
		return f.type !== 'user_email';
	}
	function select( id ) {
		selected = id;
		tab = id ? 'field' : tab === 'field' ? 'form' : tab;
		MZ.$$( '.is-selected', canvas ).forEach( function ( el ) {
			el.classList.remove( 'is-selected' );
		} );
		if ( id ) {
			var el = canvas.querySelector( '[data-field="' + id + '"]' );
			if ( el ) {
				el.classList.add( 'is-selected' );
				MZ.anim( el.querySelector( '.mzb-handle' ), { opacity: [ 0, 1 ], y: [ 4, 0 ] }, { duration: 0.2 } );
			}
		}
		renderInspector();
	}
	function move( id, dir ) {
		var list = fields();
		var i = indexOf( id );
		var j = i + dir;
		if ( i < 0 || j < 0 || j >= list.length ) {
			return;
		}
		var tmp = list[ i ];
		list[ i ] = list[ j ];
		list[ j ] = tmp;
		commit();
		renderCanvas();
	}
	function duplicate( id ) {
		var f = find( id );
		if ( ! f || ( TYPES[ f.type ] && TYPES[ f.type ].single ) ) {
			return;
		}
		var copy = JSON.parse( JSON.stringify( f ) );
		copy.id = uid();
		copy.name = '';
		copy.label = f.label + ' ' + __( '(copy)', 'memzu-membership' );
		fields().splice( indexOf( id ) + 1, 0, copy );
		selected = copy.id;
		commit();
		renderCanvas( copy.id );
		renderInspector();
	}
	function remove( id ) {
		var f = find( id );
		if ( ! f || ! canRemove( f ) ) {
			return;
		}
		var el = canvas.querySelector( '[data-field="' + id + '"]' );
		function done() {
			model.schema.fields = fields().filter( function ( x ) {
				return x.id !== id;
			} );
			// Add-ons clean up their own references to the removed field.
			MZ.applyFilters( 'builder.fieldRemoved', null, id, fields() );
			if ( selected === id ) {
				selected = null;
				tab = 'form';
			}
			commit();
			renderCanvas();
			renderInspector();
			renderPalette();
		}
		if ( el && MZ.ANIM ) {
			MZ.M.animate( el, { opacity: 0, scale: 0.9, x: -16 }, { duration: 0.18 } ).then( done );
		} else {
			done();
		}
	}

	/* ------------------------------------------------------------------
	 * Drag & drop (pointer based, works for new tiles and existing fields)
	 * ------------------------------------------------------------------ */
	var drag = null;
	function startDrag( e, payload, tile ) {
		if ( e.button !== 0 ) {
			return;
		}
		var startX = e.clientX;
		var startY = e.clientY;
		var moved = false;
		var ghost = null;
		var line = null;
		var dropAt = null;

		function onMove( ev ) {
			if ( ! moved && Math.hypot( ev.clientX - startX, ev.clientY - startY ) < 5 ) {
				return;
			}
			if ( ! moved ) {
				moved = true;
				document.body.style.cursor = 'grabbing';
				document.body.style.userSelect = 'none';
				ghost = h( 'div', { class: 'mzb-ghost mz-admin' }, [ MZ.ico( payload.icon || 'sparkle' ), h( 'span', { text: payload.label } ) ] );
				ghost.style.minHeight = '0';
				document.body.appendChild( ghost );
				MZ.anim( ghost, { scale: [ 0.8, 1.04 ], rotate: [ 0, -2 ] }, { type: 'spring', stiffness: 500, damping: 20 } );
				line = h( 'div', { class: 'mzb-drop-line', hidden: true } );
				canvas.appendChild( line );
				if ( payload.kind === 'move' ) {
					var src = canvas.querySelector( '[data-field="' + payload.id + '"]' );
					if ( src ) {
						src.classList.add( 'is-dragging' );
					}
				}
				drag = payload;
			}
			ghost.style.left = ev.clientX + 12 + 'px';
			ghost.style.top = ev.clientY + 12 + 'px';
			dropAt = locate( ev.clientX, ev.clientY, line, payload );
		}
		function onUp() {
			document.removeEventListener( 'pointermove', onMove );
			document.removeEventListener( 'pointerup', onUp );
			document.body.style.cursor = '';
			document.body.style.userSelect = '';
			if ( ghost ) {
				ghost.remove();
			}
			if ( line ) {
				line.remove();
			}
			drag = null;
			MZ.$$( '.is-dragging', canvas ).forEach( function ( el ) {
				el.classList.remove( 'is-dragging' );
			} );
			if ( ! moved ) {
				if ( payload.kind === 'new' ) {
					addField( payload.type );
					if ( tile ) {
						MZ.anim( tile, { scale: [ 0.94, 1 ] }, MZ.SPRING );
					}
				}
				return;
			}
			if ( dropAt === null ) {
				return;
			}
			if ( payload.kind === 'new' ) {
				addField( payload.type, dropAt );
			} else {
				var from = indexOf( payload.id );
				var list = fields();
				var item = list.splice( from, 1 )[ 0 ];
				list.splice( dropAt > from ? dropAt - 1 : dropAt, 0, item );
				selected = payload.id;
				commit();
				renderCanvas();
			}
		}
		document.addEventListener( 'pointermove', onMove );
		document.addEventListener( 'pointerup', onUp );
	}
	/** Finds the insert index under the pointer and positions the drop line. */
	function locate( x, y, line, payload ) {
		var cr = canvas.getBoundingClientRect();
		if ( x < cr.left - 60 || x > cr.right + 60 || y < cr.top - 60 || y > cr.bottom + 60 ) {
			line.hidden = true;
			return null;
		}
		var els = fieldEls().filter( function ( el ) {
			return ! ( payload.kind === 'move' && el.dataset.field === payload.id );
		} );
		var order = fields().map( function ( f ) {
			return f.id;
		} );
		var target = null;
		var after = false;
		var best = Infinity;
		els.forEach( function ( el ) {
			var r = el.getBoundingClientRect();
			var cy = r.top + r.height / 2;
			var cx = r.left + r.width / 2;
			var d = Math.abs( y - cy ) + ( y > r.top && y < r.bottom ? Math.abs( x - cx ) * 0.15 : 0 );
			if ( d < best ) {
				best = d;
				target = el;
				after = y > cy || ( y > r.top && y < r.bottom && r.width < cr.width * 0.7 && x > cx );
			}
		} );
		if ( ! target ) {
			line.hidden = false;
			var grid = canvas.querySelector( '.mz-grid' );
			var gr = grid ? grid.getBoundingClientRect() : cr;
			line.style.left = gr.left - cr.left + 'px';
			line.style.width = gr.width + 'px';
			line.style.top = gr.top - cr.top + 'px';
			return fields().length;
		}
		var tr = target.getBoundingClientRect();
		line.hidden = false;
		line.style.left = tr.left - cr.left + 'px';
		line.style.width = tr.width + 'px';
		line.style.top = ( after ? tr.bottom + 6 : tr.top - 8 ) - cr.top + 'px';
		var idx = order.indexOf( target.dataset.field );
		return after ? idx + 1 : idx;
	}

	/* ------------------------------------------------------------------
	 * Inspector
	 * ------------------------------------------------------------------ */
	function renderInspTabs() {
		MZ.clear( inspTabsHost );
		var opts = [];
		if ( selected && selected !== 'form' ) {
			opts.push( { value: 'field', label: __( 'Field', 'memzu-membership' ) } );
		}
		opts.push( { value: 'form', label: __( 'Form', 'memzu-membership' ) }, { value: 'style', label: __( 'Style', 'memzu-membership' ) } );
		if ( ! opts.some( function ( o ) {
			return o.value === tab;
		} ) ) {
			tab = 'form';
		}
		inspTabsHost.appendChild( MZ.segmented( tab, opts, function ( v ) {
			tab = v;
			renderInspector();
		}, true ) );
	}
	function acc( title, open, kids ) {
		var body = h( 'div', { class: 'mzb-acc__body', hidden: ! open }, kids );
		var wrap = h( 'div', { class: 'mzb-acc' + ( open ? ' is-open' : '' ) } );
		var b = h( 'button', { type: 'button', attrs: { 'aria-expanded': open ? 'true' : 'false' } }, [ h( 'span', { text: title } ), MZ.ico( 'chevron' ) ] );
		b.addEventListener( 'click', function () {
			var nowOpen = body.hidden;
			body.hidden = ! nowOpen;
			wrap.classList.toggle( 'is-open', nowOpen );
			b.setAttribute( 'aria-expanded', nowOpen ? 'true' : 'false' );
			if ( nowOpen ) {
				MZ.anim( body, { opacity: [ 0, 1 ], y: [ -6, 0 ] }, { duration: 0.25 } );
			}
		} );
		wrap.appendChild( b );
		wrap.appendChild( body );
		return wrap;
	}
	function bindText( obj, key, label, opts ) {
		opts = opts || {};
		var el = opts.area ? MZ.textarea( obj[ key ], change, { rows: opts.rows || 3 } ) : MZ.input( obj[ key ], change, { type: opts.type, placeholder: opts.placeholder, min: opts.min } );
		el.dataset.key = key;
		function change( v ) {
			obj[ key ] = v;
			commit( true );
			renderCanvasSoon();
		}
		return MZ.field( label, el, opts.help );
	}
	var canvasTimer;
	function renderCanvasSoon() {
		clearTimeout( canvasTimer );
		canvasTimer = setTimeout( function () {
			renderCanvas();
		}, 120 );
	}
	function bindToggle( obj, key, label, help ) {
		return MZ.toggle( label, !! obj[ key ], function ( v ) {
			obj[ key ] = v;
			commit();
			renderCanvas();
		}, help );
	}

	// What add-ons get to build inspector panels with.
	var kit = {
		acc: function () {
			return acc.apply( null, arguments );
		},
		bindText: function () {
			return bindText.apply( null, arguments );
		},
		bindToggle: function () {
			return bindToggle.apply( null, arguments );
		},
		commit: function () {
			return commit.apply( null, arguments );
		},
		fields: function () {
			return fields();
		},
		model: function () {
			return model;
		},
		renderCanvas: function () {
			return renderCanvas.apply( null, arguments );
		},
		renderInspector: function () {
			return renderInspector();
		},
		renderCanvasSoon: function () {
			return renderCanvasSoon();
		},
		inputless: INPUTLESS,
	};

	function renderInspector() {
		renderInspTabs();
		MZ.clear( inspector );
		if ( tab === 'field' && selected && selected !== 'form' ) {
			var f = find( selected );
			if ( f ) {
				fieldInspector( f );
			}
		} else if ( tab === 'style' ) {
			styleInspector();
		} else {
			formInspector();
		}
		MZ.enter( Array.prototype.slice.call( inspector.children ), { stagger: 0.025, y: 6 } );
	}

	function fieldInspector( f ) {
		var meta = TYPES[ f.type ] || { label: f.type, icon: 'sparkle' };
		inspector.appendChild( h( 'div', { class: 'mzb-insp' }, h( 'div', { class: 'mzb-insp__head', style: { marginBottom: '0' } }, [ h( 'span', { class: 'mzb-insp__icon', html: MZ.icon( meta.icon ) } ), h( 'div', {}, [ h( 'h3', { text: meta.label } ), h( 'p', { text: meta.core ? __( 'Saved to the member’s account', 'memzu-membership' ) : INPUTLESS.indexOf( f.type ) > -1 ? __( 'Layout element', 'memzu-membership' ) : __( 'Custom profile field', 'memzu-membership' ) } ) ] ) ] ) ) );

		// A field type from an add-on may draw its whole inspector itself.
		if ( MZ.applyFilters( 'builder.ownInspector', false, f, kit, inspector ) ) {
			return;
		}
		var basics = [ bindText( f, 'label', MZ.applyFilters( 'builder.labelText', __( 'Label', 'memzu-membership' ), f ) ) ];
		basics = MZ.applyFilters( 'builder.basics', basics, f, kit );
		if ( BT.noPlaceholder.indexOf( f.type ) === -1 ) {
			basics.push( bindText( f, 'placeholder', __( 'Placeholder', 'memzu-membership' ) ) );
		}
		if ( INPUTLESS.indexOf( f.type ) === -1 && BT.noHelp.indexOf( f.type ) === -1 ) {
			basics.push( bindText( f, 'help', __( 'Help text', 'memzu-membership' ) ) );
		}
		if ( INPUTLESS.indexOf( f.type ) === -1 && BT.noRequired.indexOf( f.type ) === -1 ) {
			var forced = BT.alwaysRequired.indexOf( f.type ) > -1;
			var reqToggle = MZ.toggle( __( 'Required', 'memzu-membership' ), forced || f.required, function ( v ) {
				f.required = v;
				commit();
				renderCanvas();
			}, forced ? __( 'This field is always required.', 'memzu-membership' ) : null );
			if ( forced ) {
				reqToggle.querySelector( 'input' ).disabled = true;
			}
			basics.push( reqToggle );
		}
		if ( INPUTLESS.indexOf( f.type ) === -1 && BT.noWidth.indexOf( f.type ) === -1 ) {
			basics.push( MZ.field( __( 'Width', 'memzu-membership' ), MZ.segmented( f.width || 'full', [ { value: 'full', label: __( 'Full', 'memzu-membership' ) }, { value: 'half', label: '1/2' }, { value: 'third', label: '1/3' } ], function ( v ) {
				f.width = v;
				commit();
				renderCanvas();
			}, true ) ) );
		}
		if ( BT.icon.indexOf( f.type ) > -1 ) {
			basics.push( bindToggle( f, 'icon', __( 'Show icon', 'memzu-membership' ) ) );
		}
		inspector.appendChild( acc( __( 'Basics', 'memzu-membership' ), true, basics ) );

		// Panels from other plugins.
		MZ.applyFilters( 'builder.panelsAfterBasics', [], f, kit ).forEach( function ( panel ) {
			inspector.appendChild( panel );
		} );

		// Settings.
		var extra = MZ.applyFilters( 'builder.settings', [], f, kit );
		if ( BT.maxlength.indexOf( f.type ) > -1 ) {
			extra.push( bindText( f, 'maxlength', __( 'Max characters', 'memzu-membership' ), { type: 'number', min: 0, help: __( '0 = no limit', 'memzu-membership' ) } ) );
		}
		if ( BT.defaultValue.indexOf( f.type ) > -1 ) {
			extra.push( bindText( f, 'default', __( 'Default value', 'memzu-membership' ) ) );
		}
		if ( BT.maxSize.indexOf( f.type ) > -1 ) {
			extra.push( bindText( f, 'max_size', __( 'Max size (KB)', 'memzu-membership' ), { type: 'number', min: 50 } ) );
		}
		if ( f.type === 'plan' ) {
			extra.push( MZ.field( __( 'Offer these plans', 'memzu-membership' ), MZ.multi( f.plans || [], A.plans.map( function ( p ) {
				return { value: p.id, label: p.name, color: p.color };
			} ), function ( v ) {
				f.plans = v.map( Number );
				commit();
				renderCanvas();
			} ), __( 'None selected = all public plans. Paid plans send the new member to checkout.', 'memzu-membership' ) ) );
		}
		if ( ! TYPES[ f.type ] || ( ! TYPES[ f.type ].core && INPUTLESS.indexOf( f.type ) === -1 ) ) {
			extra.push( bindText( f, 'name', __( 'Field key', 'memzu-membership' ), { placeholder: __( 'Made from the label', 'memzu-membership' ), help: __( 'Stored as user meta memzu_{key}. Change only before members sign up.', 'memzu-membership' ) } ) );
		}
		if ( extra.length ) {
			inspector.appendChild( acc( __( 'Settings', 'memzu-membership' ), true, extra ) );
		}

		// Profile behaviour.
		if ( model.schema.type === 'register' && INPUTLESS.indexOf( f.type ) === -1 && BT.noProfile.indexOf( f.type ) === -1 ) {
			inspector.appendChild( acc( __( 'Profile', 'memzu-membership' ), false, MZ.applyFilters( 'builder.profileToggles', [
				bindToggle( f, 'editable', __( 'Members can edit it later', 'memzu-membership' ), __( 'From their account page.', 'memzu-membership' ) ),
			], f, kit ) ) );
		}

		// Extra panels from other plugins.
		MZ.applyFilters( 'builder.fieldPanels', [], f, kit ).forEach( function ( panel ) {
			inspector.appendChild( panel );
		} );

		inspector.appendChild( h( 'div', { class: 'mzb-insp' }, h( 'div', { class: 'mza-row' }, [
			TYPES[ f.type ] && ! TYPES[ f.type ].single ? MZ.btn( __( 'Duplicate', 'memzu-membership' ), { size: 'sm', icon: 'copy', onClick: function () {
				duplicate( f.id );
			} } ) : null,
			canRemove( f ) ? MZ.btn( __( 'Delete field', 'memzu-membership' ), { size: 'sm', kind: 'danger', icon: 'trash', onClick: function () {
				remove( f.id );
			} } ) : null,
		] ) ) );
	}

	function formInspector() {
		var st = model.schema.settings;
		var isReg = model.schema.type === 'register';
		var head = [
			bindText( st, 'title', __( 'Title', 'memzu-membership' ) ),
			bindText( st, 'subtitle', __( 'Subtitle', 'memzu-membership' ) ),
			bindText( st, 'submit_label', __( 'Button text', 'memzu-membership' ), { placeholder: isReg ? __( 'Create account', 'memzu-membership' ) : __( 'Log in', 'memzu-membership' ) } ),
		];
		inspector.appendChild( acc( __( 'Text', 'memzu-membership' ), true, head ) );

		var after = [];
		if ( isReg ) {
			after.push( bindText( st, 'success_message', __( 'Success message', 'memzu-membership' ), { area: true, rows: 2, placeholder: __( 'Your account is ready. Welcome aboard!', 'memzu-membership' ) } ) );
			after.push( MZ.field( __( 'Approval', 'memzu-membership' ), MZ.select( st.approval, [
				{ value: '', label: __( 'Use the site setting', 'memzu-membership' ) },
				{ value: 'auto', label: __( 'Approve right away', 'memzu-membership' ) },
				{ value: 'email', label: __( 'Confirm email first', 'memzu-membership' ) },
				{ value: 'admin', label: __( 'Admin approves', 'memzu-membership' ) },
				{ value: 'email_admin', label: __( 'Email, then admin', 'memzu-membership' ) },
			], function ( v ) {
				st.approval = v;
				commit();
			} ) ) );
			after.push( MZ.field( __( 'Role for new members', 'memzu-membership' ), MZ.select( st.role, [ { value: '', label: __( 'Use the site setting', 'memzu-membership' ) } ].concat( A.roles.filter( function ( r ) {
				return r.safe;
			} ) ), function ( v ) {
				st.role = v;
				commit();
			} ) ) );
			after.push( MZ.field( __( 'Log in after signup', 'memzu-membership' ), MZ.segmented( st.auto_login || 'inherit', [ { value: 'inherit', label: __( 'Default', 'memzu-membership' ) }, { value: 'yes', label: __( 'Yes', 'memzu-membership' ) }, { value: 'no', label: __( 'No', 'memzu-membership' ) } ], function ( v ) {
				st.auto_login = v;
				commit();
			}, true ) ) );
		}
		after.push( bindText( st, 'redirect', isReg ? __( 'Then go to', 'memzu-membership' ) : __( 'After login, go to', 'memzu-membership' ), { type: 'url', placeholder: __( 'Account page', 'memzu-membership' ) } ) );
		inspector.appendChild( acc( isReg ? __( 'After signing up', 'memzu-membership' ) : __( 'After logging in', 'memzu-membership' ), true, after ) );

		var links = MZ.applyFilters( 'builder.formToggles', [], st, kit );
		if ( isReg ) {
			links.push( bindToggle( st, 'show_login_link', __( 'Show “Already a member? Log in”', 'memzu-membership' ) ) );
			links.push( bindToggle( st, 'show_password_rules', __( 'Show password checklist', 'memzu-membership' ) ) );
		} else {
			links.push( bindToggle( st, 'show_register_link', __( 'Show “Create an account” link', 'memzu-membership' ) ) );
			links.push( bindToggle( st, 'show_lost_link', __( 'Show “Forgot password?”', 'memzu-membership' ) ) );
			links.push( bindToggle( st, 'show_remember', __( 'Show “Keep me logged in”', 'memzu-membership' ) ) );
		}
		inspector.appendChild( acc( __( 'Links & extras', 'memzu-membership' ), true, links ) );

		inspector.appendChild( acc( __( 'Use this form', 'memzu-membership' ), true, [
			h( 'div', { class: 'mza-copyline' }, [ h( 'input', { class: 'mza-input', value: '[memzu_' + model.schema.type + ' id="' + model.id + '"]', attrs: { readonly: true } } ), MZ.iconBtn( 'copy', __( 'Copy', 'memzu-membership' ), function () {
				MZ.copy( '[memzu_' + model.schema.type + ' id="' + model.id + '"]' );
			} ) ] ),
			h( 'p', { class: 'mza-help', style: { margin: '6px 0 12px' }, text: __( 'Paste into any page, or use the Memzu block.', 'memzu-membership' ) } ),
			MZ.toggle( isReg ? __( 'Use on the registration page', 'memzu-membership' ) : __( 'Use on the login page', 'memzu-membership' ), makeDefault, function ( v ) {
				makeDefault = v;
				markDirty( true );
			}, __( 'Becomes the default form for the plugin pages and blocks.', 'memzu-membership' ) ),
		] ) );

		inspector.appendChild( acc( __( 'Put it on a page', 'memzu-membership' ), false, placeControls() ) );

		// Panels from other plugins.
		MZ.applyFilters( 'builder.formPanels', [], model, kit ).forEach( function ( panel ) {
			inspector.appendChild( panel );
		} );
	}

	var THEMES = [
		[ 'clean', __( 'Clean', 'memzu-membership' ), [ '#fff', '#e2e8f0', '#4f46e5' ] ],
		[ 'soft', __( 'Soft', 'memzu-membership' ), [ '#f5f3ff', '#ede9fe', '#7c3aed' ] ],
		[ 'glass', __( 'Glass', 'memzu-membership' ), [ 'linear-gradient(135deg,#c7d2fe,#fbcfe8)', 'rgba(255,255,255,.7)', '#4f46e5' ] ],
		[ 'bold', __( 'Bold', 'memzu-membership' ), [ '#fff', '#0f172a', '#0f172a' ] ],
		[ 'line', __( 'Minimal', 'memzu-membership' ), [ '#fff', '#cbd5e1', '#0f172a' ] ],
		[ 'midnight', __( 'Midnight', 'memzu-membership' ), [ '#0b1120', '#1e293b', '#818cf8' ] ],
	];
	function styleInspector() {
		var sty = model.schema.style;
		var themes = h( 'div', { class: 'mzb-themes' } );
		THEMES.forEach( function ( t ) {
			var b = h( 'button', { type: 'button', class: 'mzb-theme' + ( sty.theme === t[ 0 ] ? ' is-active' : '' ) }, [
				h( 'span', { class: 'mzb-theme__art', style: { background: t[ 2 ][ 0 ] } }, [ h( 'i', { style: { background: t[ 2 ][ 1 ] } } ), h( 'i', { style: { background: t[ 2 ][ 1 ] } } ), h( 'i', { style: { background: t[ 2 ][ 2 ] } } ) ] ),
				h( 'span', { text: t[ 1 ] } ),
			] );
			b.addEventListener( 'click', function () {
				sty.theme = t[ 0 ];
				commit();
				MZ.$$( '.mzb-theme', themes ).forEach( function ( x ) {
					x.classList.toggle( 'is-active', x === b );
				} );
				renderCanvas();
				MZ.anim( canvas, { opacity: [ 0.4, 1 ], scale: [ 0.98, 1 ] }, { duration: 0.4, ease: MZ.EASE } );
			} );
			themes.appendChild( b );
		} );
		pageInspector( sty );
		inspector.appendChild( acc( __( 'Theme', 'memzu-membership' ), true, [ themes ] ) );
		layoutInspector( sty );

		var colorWrap = MZ.color( sty.accent || A.brand, function ( v ) {
			sty.accent = v;
			commit( true );
			renderCanvasSoon();
		} );
		inspector.appendChild( acc( __( 'Colors & shape', 'memzu-membership' ), true, [
			MZ.field( __( 'Accent color', 'memzu-membership' ), colorWrap ),
			sty.accent ? MZ.btn( __( 'Use brand color', 'memzu-membership' ), { size: 'sm', kind: 'ghost', onClick: function () {
				sty.accent = '';
				commit();
				renderCanvas();
				renderInspector();
			} } ) : null,
			MZ.field( __( 'Corner radius', 'memzu-membership' ), MZ.range( sty.radius, 0, 28, 1, 'px', function ( v ) {
				sty.radius = v;
				commit( true );
				renderCanvasSoon();
			} ) ),
			MZ.field( __( 'Field spacing', 'memzu-membership' ), MZ.range( sty.gap, 6, 32, 1, 'px', function ( v ) {
				sty.gap = v;
				commit( true );
				renderCanvasSoon();
			} ) ),
			MZ.field( __( 'Form width', 'memzu-membership' ), MZ.range( sty.width, 320, 820, 10, 'px', function ( v ) {
				sty.width = v;
				commit( true );
				renderCanvasSoon();
			} ) ),
		] ) );
		inspector.appendChild( acc( __( 'Layout', 'memzu-membership' ), true, [
			MZ.field( __( 'Labels', 'memzu-membership' ), MZ.segmented( sty.labels, [ { value: 'top', label: __( 'Above', 'memzu-membership' ) }, { value: 'floating', label: __( 'Floating', 'memzu-membership' ) }, { value: 'hidden', label: __( 'Hidden', 'memzu-membership' ) } ], function ( v ) {
				sty.labels = v;
				commit();
				renderCanvas();
			}, true ) ),
			MZ.field( __( 'Field size', 'memzu-membership' ), MZ.segmented( sty.size, [ { value: 'sm', label: 'S' }, { value: 'md', label: 'M' }, { value: 'lg', label: 'L' } ], function ( v ) {
				sty.size = v;
				commit();
				renderCanvas();
			}, true ) ),
			MZ.field( __( 'Button', 'memzu-membership' ), MZ.segmented( sty.button_width, [ { value: 'full', label: __( 'Full width', 'memzu-membership' ) }, { value: 'auto', label: __( 'Auto', 'memzu-membership' ) } ], function ( v ) {
				sty.button_width = v;
				commit();
				renderCanvas();
			}, true ) ),
			MZ.field( __( 'Alignment', 'memzu-membership' ), MZ.segmented( sty.align, [ { value: 'center', label: __( 'Center', 'memzu-membership' ) }, { value: 'left', label: __( 'Left', 'memzu-membership' ) } ], function ( v ) {
				sty.align = v;
				commit();
				renderCanvas();
			}, true ) ),
		].concat( MZ.applyFilters( 'builder.layoutFields', [], sty, model, kit ) ).concat( [
			bindToggle( sty, 'card', __( 'Show as a card', 'memzu-membership' ), __( 'Off blends the form into your page.', 'memzu-membership' ) ),
			bindToggle( sty, 'animate', __( 'Motion effects', 'memzu-membership' ), __( 'Entrance, shake on errors and the success burst.', 'memzu-membership' ) ),
		] ) ) );
	}

	/* ------------------------------------------------------------------
	 * Layout, brand panel and background
	 * ------------------------------------------------------------------ */
	var LAYOUTS = [
		[ 'card', __( 'Card', 'memzu-membership' ), [ 'form' ] ],
		[ 'split', __( 'Split', 'memzu-membership' ), [ 'panel', 'form' ] ],
		[ 'split_right', __( 'Split right', 'memzu-membership' ), [ 'form', 'panel' ] ],
		[ 'banner', __( 'Banner', 'memzu-membership' ), [ 'panel', 'form' ], true ],
	];
	var BACKGROUNDS = [
		[ 'none', __( 'None', 'memzu-membership' ), '#fff' ],
		[ 'soft', __( 'Soft', 'memzu-membership' ), 'linear-gradient(#eef2ff,#f8fafc)' ],
		[ 'aurora', __( 'Aurora', 'memzu-membership' ), 'radial-gradient(circle at 20% 20%,#a5b4fc,transparent 60%),radial-gradient(circle at 80% 80%,#f9a8d4,transparent 60%),#f8fafc' ],
		[ 'mesh', __( 'Mesh', 'memzu-membership' ), 'radial-gradient(at 15% 20%,#c7d2fe,transparent 55%),radial-gradient(at 85% 15%,#bae6fd,transparent 55%),radial-gradient(at 75% 85%,#fbcfe8,transparent 55%),#fff' ],
		[ 'grid', __( 'Grid', 'memzu-membership' ), 'linear-gradient(rgba(15,23,42,.08) 1px,transparent 1px) 0 0/8px 8px,linear-gradient(90deg,rgba(15,23,42,.08) 1px,transparent 1px) 0 0/8px 8px,#fff' ],
		[ 'dark', __( 'Night', 'memzu-membership' ), 'radial-gradient(circle at 30% 30%,#4338ca,transparent 60%),#070b16' ],
		[ 'sunset', __( 'Sunset', 'memzu-membership' ), 'radial-gradient(circle at 20% 20%,#fdba74,transparent 60%),radial-gradient(circle at 80% 80%,#fda4af,transparent 60%),#fff7ed' ],
		[ 'color', __( 'Color', 'memzu-membership' ), 'conic-gradient(#f43f5e,#f59e0b,#22c55e,#0ea5e9,#8b5cf6,#f43f5e)' ],
		[ 'gradient', __( 'Gradient', 'memzu-membership' ), 'linear-gradient(135deg,#6366f1,#ec4899)' ],
		[ 'image', __( 'Photo', 'memzu-membership' ), 'linear-gradient(rgba(2,6,23,.35),rgba(2,6,23,.35)),linear-gradient(160deg,#0ea5e9,#065f46)' ],
	];
	function pageInspector( sty ) {
		var mode = sty.page_mode || 'theme';
		var best = ( ! sty.layout || sty.layout === 'card' ) ? 'full' : 'fill';
		var modes = h( 'div', { class: 'mzb-pagemodes' } );
		[
			[ 'theme', __( 'Inside my theme', 'memzu-membership' ), __( 'Only the form. It sits in your page content, so the page keeps your theme’s look.', 'memzu-membership' ) ],
			[ 'fill', __( 'Full page · Edge to edge', 'memzu-membership' ), __( 'The design itself stretches across the whole page, just like the preview. No background needed.', 'memzu-membership' ) ],
			[ 'full', __( 'Full page · On a background', 'memzu-membership' ), __( 'The form floats in the middle of a background you choose. Great for small forms.', 'memzu-membership' ) ],
		].forEach( function ( m ) {
			var art = h( 'span', { class: 'mzb-pagemode__art mzb-pagemode__art--' + m[ 0 ] }, [ h( 'i' ), h( 'b' ), h( 'i' ) ] );
			var text = h( 'span', { class: 'mzb-pagemode__text' }, [
				h( 'strong', {}, [ m[ 1 ], m[ 0 ] === best ? h( 'em', { class: 'mzb-pagemode__best', text: __( 'Best fit', 'memzu-membership' ) } ) : null ] ),
				h( 'small', { text: m[ 2 ] } ),
			] );
			var b = h( 'button', { type: 'button', class: 'mzb-pagemode' + ( mode === m[ 0 ] ? ' is-active' : '' ), attrs: { 'aria-pressed': mode === m[ 0 ] ? 'true' : 'false' } }, [ art, text ] );
			if ( m[ 0 ] === 'theme' ) {
				b.dataset.key = 'page_mode';
			}
			b.addEventListener( 'click', function () {
				if ( mode === m[ 0 ] ) {
					return;
				}
				sty.page_mode = m[ 0 ];
				if ( m[ 0 ] === 'full' && ( ! sty.background || sty.background === 'none' ) ) {
					sty.background = 'mesh';
				}
				commit();
				renderCanvas();
				renderInspector();
				MZ.anim( canvas, { opacity: [ 0.3, 1 ], scale: [ 0.97, 1 ] }, { duration: 0.45, ease: MZ.EASE } );
			} );
			modes.appendChild( b );
		} );
		var kids = [ modes ];
		if ( mode === 'fill' && best === 'full' ) {
			kids.push( h( 'p', { class: 'mzb-note', text: __( 'Tip: with the Card layout the page is plain. Pick a Split or Banner layout below for a richer full page.', 'memzu-membership' ) } ) );
		}
		if ( mode === 'full' ) {
			kids.push( MZ.field( __( 'Form position', 'memzu-membership' ), MZ.segmented( sty.page_align || 'center', [ { value: 'left', label: __( 'Left', 'memzu-membership' ) }, { value: 'center', label: __( 'Center', 'memzu-membership' ) }, { value: 'right', label: __( 'Right', 'memzu-membership' ) } ], function ( v ) {
				sty.page_align = v;
				commit();
				renderCanvas();
			}, true ) ) );
		}
		if ( mode !== 'theme' ) {
			kids.push( h( 'p', { class: 'mzb-note', text: __( 'Your theme’s header and footer always stay.', 'memzu-membership' ) } ) );
		}
		inspector.appendChild( acc( __( 'Page', 'memzu-membership' ), true, kids ) );
	}
	function backgroundExtras( sty ) {
		var bg = sty.background || 'none';
		var out = [];
		if ( bg === 'color' || bg === 'gradient' || ( bg === 'none' && sty.page_mode === 'full' ) ) {
			out.push( MZ.field( bg === 'gradient' ? __( 'From', 'memzu-membership' ) : __( 'Page color', 'memzu-membership' ), MZ.color( sty.page_color || ( bg === 'gradient' ? '#6366f1' : '#f4f5f8' ), function ( v ) {
				sty.page_color = v;
				commit( true );
				renderCanvasSoon();
			} ) ) );
		}
		if ( bg === 'gradient' ) {
			out.push( MZ.field( __( 'To', 'memzu-membership' ), MZ.color( sty.page_color2 || '#ec4899', function ( v ) {
				sty.page_color2 = v;
				commit( true );
				renderCanvasSoon();
			} ) ) );
		}
		if ( bg === 'image' ) {
			out.push( imageField( sty, 'page_image', __( 'Photo', 'memzu-membership' ) ) );
			out.push( bindText( sty, 'page_overlay', __( 'Darken the photo (%)', 'memzu-membership' ), { type: 'number', min: 0, help: __( '0 = no shade, 85 = very dark. Keeps text readable.', 'memzu-membership' ) } ) );
		}
		return out;
	}
	function layoutInspector( sty ) {
		var layouts = h( 'div', { class: 'mzb-layouts' } );
		LAYOUTS.forEach( function ( l ) {
			var art = h( 'span', { class: 'mzb-layout__art' + ( l[ 3 ] ? ' mzb-layout__art--col' : '' ) }, l[ 2 ].map( function ( part ) {
				return h( 'i', { class: part === 'panel' ? 'is-panel' : '' } );
			} ) );
			var b = h( 'button', { type: 'button', class: 'mzb-layout' + ( ( sty.layout || 'card' ) === l[ 0 ] ? ' is-active' : '' ) }, [ art, h( 'span', { text: l[ 1 ] } ) ] );
			b.addEventListener( 'click', function () {
				var needsText = l[ 0 ] !== 'card' && ! sty.side_title;
				sty.layout = l[ 0 ];
				if ( needsText ) {
					sty.side_title = model.schema.type === 'login' ? __( 'Welcome back to the community.', 'memzu-membership' ) : __( 'Join thousands of happy members.', 'memzu-membership' );
					sty.side_text = __( 'Everything you need, in one place.', 'memzu-membership' );
					if ( l[ 0 ] !== 'banner' && ! sty.side_points ) {
						sty.side_points = [ __( 'Members-only content', 'memzu-membership' ), __( 'Cancel any time', 'memzu-membership' ), __( 'Private and secure', 'memzu-membership' ) ].join( '\n' );
					}
				}
				if ( l[ 0 ] !== 'card' && sty.width > 520 ) {
					sty.width = 460;
				}
				commit();
				renderCanvas();
				renderInspector();
				MZ.anim( canvas, { opacity: [ 0.3, 1 ], scale: [ 0.97, 1 ] }, { duration: 0.45, ease: MZ.EASE } );
			} );
			layouts.appendChild( b );
		} );
		var bgs = h( 'div', { class: 'mzb-bgs' } );
		BACKGROUNDS.forEach( function ( bgDef ) {
			var b = h( 'button', { type: 'button', class: 'mzb-bg' + ( ( sty.background || 'none' ) === bgDef[ 0 ] ? ' is-active' : '' ) }, [ h( 'span', { style: { background: bgDef[ 2 ] } } ), bgDef[ 1 ] ] );
			b.addEventListener( 'click', function () {
				sty.background = bgDef[ 0 ];
				if ( bgDef[ 0 ] === 'gradient' && ! sty.page_color ) {
					sty.page_color = '#6366f1';
					sty.page_color2 = sty.page_color2 || '#ec4899';
				}
				commit();
				renderCanvas();
				renderInspector();
			} );
			bgs.appendChild( b );
		} );
		var fill = sty.page_mode === 'fill';
		inspector.appendChild( acc( fill ? __( 'Layout', 'memzu-membership' ) : __( 'Layout & background', 'memzu-membership' ), true, [
			MZ.field( __( 'Layout', 'memzu-membership' ), layouts ),
			fill
				? h( 'p', { class: 'mzb-note', text: __( 'No background needed: the design fills the page edge to edge. Want a background? Choose “On a background” under Page.', 'memzu-membership' ) } )
				: MZ.field( sty.page_mode === 'full' ? __( 'Page background', 'memzu-membership' ) : __( 'Background', 'memzu-membership' ), bgs, sty.page_mode === 'full' ? __( 'Covers the whole page.', 'memzu-membership' ) : __( 'A decorative backdrop behind the form.', 'memzu-membership' ) ),
		].concat( fill ? [] : backgroundExtras( sty ) ) ) );

		if ( ! sty.layout || sty.layout === 'card' ) {
			return;
		}
		var split = sty.layout !== 'banner';
		var panel = [
			MZ.field( __( 'Panel color', 'memzu-membership' ), MZ.color( sty.panel_color || sty.accent || A.brand, function ( v ) {
				sty.panel_color = v;
				commit( true );
				renderCanvasSoon();
			} ) ),
			MZ.field( __( 'Panel style', 'memzu-membership' ), MZ.segmented( sty.panel_style || 'gradient', [ { value: 'gradient', label: __( 'Gradient', 'memzu-membership' ) }, { value: 'solid', label: __( 'Solid', 'memzu-membership' ) }, { value: 'pattern', label: __( 'Pattern', 'memzu-membership' ) }, { value: 'light', label: __( 'Light', 'memzu-membership' ) } ], function ( v ) {
				sty.panel_style = v;
				commit();
				renderCanvas();
			}, true ) ),
			MZ.field( __( 'Icon', 'memzu-membership' ), panelIconPicker( sty ) ),
			bindToggle( sty, 'side_brand', __( 'Show your site name', 'memzu-membership' ) ),
			bindText( sty, 'side_badge', __( 'Small label', 'memzu-membership' ), { placeholder: __( 'e.g. Members area', 'memzu-membership' ) } ),
			bindText( sty, 'side_title', __( 'Headline', 'memzu-membership' ) ),
			bindText( sty, 'side_text', __( 'Text', 'memzu-membership' ), { area: true, rows: 2 } ),
		];
		if ( split ) {
			panel.push( bindText( sty, 'side_points', __( 'Benefits (one per line)', 'memzu-membership' ), { area: true, rows: 3 } ) );
			panel.push( imageField( sty, 'side_image', __( 'Image', 'memzu-membership' ) ) );
			panel.push( bindText( sty, 'side_quote', __( 'Testimonial', 'memzu-membership' ), { area: true, rows: 2 } ) );
			panel.push( bindText( sty, 'side_author', __( 'Testimonial author', 'memzu-membership' ) ) );
			panel.push( bindText( sty, 'side_stats', __( 'Numbers (one per line)', 'memzu-membership' ), { area: true, rows: 3, help: __( 'Number | label, e.g. 12k+ | Members', 'memzu-membership' ) } ) );
			panel.push( bindText( sty, 'side_note', __( 'Social proof line', 'memzu-membership' ), { placeholder: __( 'Join 12,000+ members', 'memzu-membership' ) } ) );
		}
		inspector.appendChild( acc( split ? __( 'Brand panel', 'memzu-membership' ) : __( 'Banner', 'memzu-membership' ), true, panel ) );
	}
	function panelIconPicker( sty ) {
		var wrap = h( 'div', { class: 'mzb-icons' } );
		[ '', 'sparkle', 'rocket', 'graduation', 'dumbbell', 'pulse', 'building', 'bag', 'heart', 'newspaper', 'mic', 'ticket', 'chart', 'briefcase', 'users', 'shield', 'crown', 'globe' ].forEach( function ( name ) {
			var b = h( 'button', { type: 'button', class: 'mzb-iconpick' + ( ( sty.side_icon || '' ) === name ? ' is-active' : '' ), title: name || __( 'None', 'memzu-membership' ), attrs: { 'aria-label': name || __( 'None', 'memzu-membership' ) } } );
			if ( name ) {
				b.appendChild( MZ.renderForm.icon( name ) );
			} else {
				b.appendChild( MZ.ico( 'x', 'ai-sm' ) );
			}
			b.addEventListener( 'click', function () {
				sty.side_icon = name;
				MZ.$$( '.mzb-iconpick', wrap ).forEach( function ( x ) {
					x.classList.toggle( 'is-active', x === b );
				} );
				commit();
				renderCanvas();
			} );
			wrap.appendChild( b );
		} );
		return wrap;
	}
	function imageField( obj, key, label ) {
		var inp = MZ.input( obj[ key ], function ( v ) {
			obj[ key ] = v;
			commit( true );
			renderCanvasSoon();
		}, { type: 'url', placeholder: 'https://' } );
		var pick = MZ.iconBtn( 'camera', __( 'Choose image', 'memzu-membership' ), function () {
			if ( ! w.wp || ! w.wp.media ) {
				return;
			}
			var fr = w.wp.media( { library: { type: 'image' }, multiple: false } );
			fr.on( 'select', function () {
				inp.value = fr.state().get( 'selection' ).first().toJSON().url;
				inp.dispatchEvent( new Event( 'input' ) );
			} );
			fr.open();
		} );
		return MZ.field( label, h( 'div', { class: 'mzb-opt' }, [ inp, pick ] ) );
	}

	/* ------------------------------------------------------------------
	 * Templates & page placement
	 * ------------------------------------------------------------------ */
	function openTemplates() {
		MZ.templateGallery( {
			mode: 'apply',
			type: model.schema.type,
			onPick: function ( tp, how ) {
				var copy = JSON.parse( JSON.stringify( tp.schema ) );
				if ( how === 'design' ) {
					model.schema.style = copy.style;
				} else {
					model.schema = copy;
					selected = null;
				}
				commit();
				renderPalette();
				renderCanvas();
				tab = 'style';
				renderInspector();
				MZ.anim( canvas, { opacity: [ 0, 1 ], y: [ 24, 0 ], scale: [ 0.97, 1 ] }, { type: 'spring', stiffness: 260, damping: 26 } );
				MZ.toast( how === 'design' ? __( 'Design applied. Save to publish it.', 'memzu-membership' ) : __( 'Template applied. Save to publish it.', 'memzu-membership' ) );
			},
		} );
	}
	var placementData = null;
	function placeControls() {
		var host = h( 'div', { class: 'mza-stack', style: { gap: '10px' } }, MZ.skeleton( 2, 16 ) );
		var load = placementData ? Promise.resolve( placementData ) : MZ.api( 'GET', '/placement' );
		load.then( function ( d ) {
			placementData = d;
			MZ.clear( host );
			var isLogin = model.schema.type === 'login';
			var st = { page: d.pages[ 0 ] ? d.pages[ 0 ].value : 'new', title: model.title, assign: false };
			var titleField = MZ.field( __( 'New page title', 'memzu-membership' ), MZ.input( st.title, function ( v ) {
				st.title = v;
			} ) );
			titleField.hidden = st.page !== 'new';
			var result = h( 'p', { class: 'mza-help' } );
			var btn = MZ.btn( __( 'Add to page', 'memzu-membership' ), { kind: 'primary', icon: 'plus' } );
			btn.addEventListener( 'click', function () {
				MZ.loading( btn, true );
				var go = function () {
					return MZ.api( 'POST', '/forms/' + model.id + '/place', st ).then( function ( r ) {
						MZ.loading( btn, false );
						placementData = null;
						model.status = 'publish';
						markDirty();
						MZ.clear( result );
						result.appendChild( document.createTextNode( __( 'Done! ', 'memzu-membership' ) ) );
						result.appendChild( h( 'a', { href: r.url, target: '_blank', text: __( 'View the page', 'memzu-membership' ) } ) );
						MZ.toast( __( 'The form is on the page', 'memzu-membership' ) );
					} );
				};
				( snapshot() !== saved ? saveNow().then( go ) : go() ).catch( function ( e ) {
					MZ.loading( btn, false );
					if ( e && e.status ) {
						MZ.fail( e );
					}
				} );
			} );
			MZ.append( host, [
				MZ.field( __( 'Page', 'memzu-membership' ), MZ.select( st.page, d.pages.map( function ( p ) {
					return { value: p.value, label: p.label };
				} ).concat( [ { value: 'new', label: __( '+ Create a new page…', 'memzu-membership' ) } ] ), function ( v ) {
					st.page = v === 'new' ? 'new' : parseInt( v, 10 );
					titleField.hidden = st.page !== 'new';
				} ), __( 'The form is added to the end of the page, or swapped with the Memzu form already there.', 'memzu-membership' ) ),
				titleField,
				MZ.toggle( isLogin ? __( 'Make it the site’s login page', 'memzu-membership' ) : __( 'Make it the site’s registration page', 'memzu-membership' ), false, function ( v ) {
					st.assign = v;
				}, isLogin ? __( 'All login links will point to this page.', 'memzu-membership' ) : __( 'All “Create account” links will point to this page.', 'memzu-membership' ) ),
				btn,
				result,
			] );
		} ).catch( MZ.fail );
		return host;
	}

	/* ------------------------------------------------------------------
	 * Save
	 * ------------------------------------------------------------------ */
	function markDirty( force ) {
		var dirty = force || snapshot() !== saved || makeDefault;
		var status = model ? model.status : 'publish';
		draftChip.hidden = status === 'publish';
		if ( status === 'fresh' ) {
			savedLabel.textContent = __( 'Not saved yet', 'memzu-membership' );
		} else if ( dirty ) {
			savedLabel.textContent = __( 'Unsaved changes', 'memzu-membership' );
		} else {
			savedLabel.textContent = status === 'draft' ? __( 'Draft — save to publish', 'memzu-membership' ) : __( 'All changes saved', 'memzu-membership' );
		}
		// A form that is not published can always be saved (saving publishes it).
		saveBtn.disabled = ! dirty && status === 'publish';
	}

	/**
	 * Leaves the builder. Never-saved forms and unsaved changes ask first:
	 * save (as a draft when it is not published yet) or discard.
	 */
	var leaving = false;
	function leave( url, keepFresh ) {
		var fresh = model && model.status === 'fresh';
		var dirty = model && snapshot() !== saved;
		var go = function () {
			leaving = true;
			w.location.href = url;
		};
		if ( ! model || ( ! fresh && ! dirty ) ) {
			go();
			return;
		}
		var published = model.status === 'publish';
		MZ.modal( {
			title: fresh ? __( 'Save this form?', 'memzu-membership' ) : __( 'Save your changes?', 'memzu-membership' ),
			text: fresh ? __( 'You have not saved this form yet. Keep it as a draft to finish later, or discard it.', 'memzu-membership' ) : __( 'You have changes that are not saved yet.', 'memzu-membership' ),
			width: 460,
			actions: [
				{ label: __( 'Cancel', 'memzu-membership' ) },
				{ label: fresh ? __( 'Discard', 'memzu-membership' ) : __( 'Don’t save', 'memzu-membership' ), kind: fresh ? 'danger' : '', keepOpen: true, onClick: function ( close, b ) {
					if ( ! fresh || keepFresh ) {
						go();
						return false;
					}
					MZ.loading( b, true );
					MZ.api( 'DELETE', '/forms/' + model.id ).then( go ).catch( go );
					return false;
				} },
				{ label: published ? __( 'Save', 'memzu-membership' ) : __( 'Save as draft', 'memzu-membership' ), kind: 'primary', keepOpen: true, onClick: function ( close, b ) {
					MZ.loading( b, true );
					saveNow( published ? 'publish' : 'draft' ).then( go ).catch( function () {
						MZ.loading( b, false );
					} );
					return false;
				} },
			],
		} );
	}
	function paintUndo() {
		undoBtn.disabled = ! history.length;
		redoBtn.disabled = ! future.length;
		undoBtn.style.opacity = history.length ? '' : '0.4';
		redoBtn.style.opacity = future.length ? '' : '0.4';
	}
	function save() {
		saveNow().catch( function () {} );
	}
	function saveNow( status ) {
		MZ.loading( saveBtn, true );
		return MZ.api( 'POST', '/forms/' + model.id, { title: model.title, schema: model.schema, make_default: makeDefault, status: status || 'publish' } ).then( function ( res ) {
			MZ.loading( saveBtn, false );
			model.schema = res.schema;
			model.stats = res.stats;
			model.status = res.status;
			saved = snapshot();
			lastSnap = saved;
			makeDefault = false;
			markDirty();
			MZ.toast( res.status === 'draft' ? __( 'Saved as a draft', 'memzu-membership' ) : __( 'Form saved', 'memzu-membership' ) );
			// Field ids/keys may have been normalised by the server.
			if ( selected && selected !== 'form' && ! find( selected ) ) {
				selected = null;
			}
			renderCanvas();
			renderInspector();
		} ).catch( function ( e ) {
			MZ.loading( saveBtn, false );
			MZ.fail( e );
			throw e;
		} );
	}
	w.addEventListener( 'beforeunload', function ( e ) {
		if ( model && ! leaving && ( snapshot() !== saved || model.status === 'fresh' ) ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		var typing = /INPUT|TEXTAREA|SELECT/.test( e.target.tagName ) || e.target.isContentEditable;
		var mod = e.metaKey || e.ctrlKey;
		if ( mod && e.key.toLowerCase() === 's' ) {
			e.preventDefault();
			if ( ! saveBtn.disabled ) {
				save();
			}
		} else if ( mod && e.key.toLowerCase() === 'z' && ! typing ) {
			e.preventDefault();
			if ( e.shiftKey ) {
				redo();
			} else {
				undo();
			}
		} else if ( mod && e.key.toLowerCase() === 'd' && ! typing && selected && selected !== 'form' ) {
			e.preventDefault();
			duplicate( selected );
		} else if ( ( e.key === 'Delete' || e.key === 'Backspace' ) && ! typing && selected && selected !== 'form' ) {
			e.preventDefault();
			remove( selected );
		} else if ( e.key === 'Escape' && ! typing && selected ) {
			select( null );
		}
	} );

	/* ------------------------------------------------------------------
	 * Boot
	 * ------------------------------------------------------------------ */
	if ( ! formId ) {
		w.location.href = A.appUrl + '#/forms';
		return;
	}
	MZ.api( 'GET', '/forms/' + formId ).then( function ( res ) {
		model = res;
		titleInput.value = model.title;
		typeChip.textContent = model.schema.type === 'login' ? __( 'Login', 'memzu-membership' ) : __( 'Sign up', 'memzu-membership' );
		if ( model.pair && model.pair.type !== model.schema.type ) {
			// Forms made from the same template: hop between them.
			var pairId = model.pair.id;
			var pairSeg = MZ.segmented( model.schema.type, [ { value: 'register', label: __( 'Sign up', 'memzu-membership' ) }, { value: 'login', label: __( 'Login', 'memzu-membership' ) } ], function ( v ) {
				if ( v === model.schema.type ) {
					return;
				}
				leave( A.builderUrl + '&form=' + pairId, true );
			} );
			pairSeg.classList.add( 'mzb-pairseg' );
			pairSeg.title = __( 'Switch between the matching login and sign-up forms', 'memzu-membership' );
			typeChip.replaceWith( pairSeg );
		}
		saved = snapshot();
		lastSnap = saved;
		document.title = model.title + ' ‹ Memzu';
		renderPalette();
		renderCanvas();
		tab = 'form';
		renderInspector();
		markDirty();
		paintUndo();
		MZ.anim( top, { opacity: [ 0, 1 ], y: [ -10, 0 ] }, { duration: 0.4, ease: MZ.EASE } );
		MZ.anim( left, { opacity: [ 0, 1 ], x: [ -16, 0 ] }, { duration: 0.5, ease: MZ.EASE } );
		MZ.anim( right, { opacity: [ 0, 1 ], x: [ 16, 0 ] }, { duration: 0.5, ease: MZ.EASE } );
		MZ.anim( canvas, { opacity: [ 0, 1 ], y: [ 20, 0 ], scale: [ 0.98, 1 ] }, { duration: 0.6, ease: MZ.EASE, delay: 0.1 } );
		MZ.enter( MZ.$$( '.mzb-tile', paletteHost ), { stagger: 0.012, y: 6 } );
	} ).catch( function ( e ) {
		MZ.fail( e );
	} );
} )( window );
