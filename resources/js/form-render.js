/**
 * Memzu admin — renders a form schema with the same markup and classes as the PHP renderer,
 * so the builder canvas and the form previews look exactly like the live form.
 */
( function ( w ) {
	'use strict';

	var MZ = w.MZ;
	var h = MZ.h;
	var __ = MZ.__;
	var A = MZ.A;

	var FRONT_ICONS = {
		user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		lock: '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		eye: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		check: '<path d="M20 6 9 17l-5-5"/>',
		globe: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
		calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
		sparkle: '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/>',
		upload: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
		tag: '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
		arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>',
		back: '<path d="M19 12H5M11 18l-6-6 6-6"/>',
		crown: '<path d="m3 8 4 4 5-7 5 7 4-4-2 11H5z"/>',
		home: '<path d="m3 11 9-7 9 7"/><path d="M5 10v10h14V10"/>',
		shield: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
		rocket: '<path d="M4.5 16.5c-1.5 1.3-2 5-2 5s3.7-.5 5-2c.7-.8.7-2.1-.1-2.9a2.1 2.1 0 0 0-2.9-.1z"/><path d="M12 15l-3-3a22 22 0 0 1 2-3.9A12.9 12.9 0 0 1 22 2c0 2.7-.8 7.5-6 11a22.4 22.4 0 0 1-4 2z"/><path d="M9 12H4s.6-3 2-4c1.6-1.1 5 0 5 0M12 15v5s3-.6 4-2c1.1-1.6 0-5 0-5"/>',
		graduation: '<path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5M22 10v6"/>',
		dumbbell: '<path d="M6.5 6.5v11M17.5 6.5v11M3.5 9v6M20.5 9v6M6.5 12h11"/>',
		pulse: '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/><path d="M3.5 12h4l1.5-3 3 6 1.5-3h7"/>',
		building: '<path d="m3 11 9-7 9 7"/><path d="M5 10v10h14V10M10 20v-6h4v6"/>',
		bag: '<path d="M5 8h14l-1 13H6z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
		heart: '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/>',
		newspaper: '<path d="M4 5h13v14a2 2 0 0 0 2 2H6a2 2 0 0 1-2-2z"/><path d="M17 9h3v10a2 2 0 0 1-2 2M8 9h5M8 13h5M8 17h3"/>',
		mic: '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
		ticket: '<path d="M3 9a3 3 0 0 0 0 6v3a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-3a3 3 0 0 1 0-6V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1z"/><path d="M14 5v14"/>',
		chart: '<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 6-6"/>',
		briefcase: '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/>',
		users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"/>',
		star: '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
	};
	function fi( name ) {
		var s = document.createElement( 'span' );
		s.style.display = 'contents';
		s.innerHTML = '<svg class="mz-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ( FRONT_ICONS[ name ] || '' ) + '</svg>';
		return s.firstChild;
	}
	function req( f ) {
		return f.required ? [ ' ', h( 'span', { class: 'mz-req', text: '*' } ) ] : null;
	}
	function label( f ) {
		return h( 'label', { class: 'mz-label' }, [ f.label || '' ].concat( req( f ) || [] ) );
	}
	function control( inner, iconName, f ) {
		var hasIcon = iconName && f.icon !== false;
		return h( 'div', { class: 'mz-control' + ( hasIcon ? ' has-icon' : '' ) }, [ hasIcon ? h( 'span', { class: 'mz-control__icon' }, fi( iconName ) ) : null ].concat( inner ) );
	}
	function inputEl( type, f, extra ) {
		return h( 'input', { type: type, placeholder: f.placeholder || ' ', attrs: Object.assign( { tabindex: '-1' }, extra || {} ) } );
	}

	var PLAN_FALLBACK = [
		{ id: 1, name: __( 'Free', 'memzu-membership' ), price: __( 'Free', 'memzu-membership' ), color: '#0ea5e9', badge: '' },
		{ id: 2, name: __( 'Premium', 'memzu-membership' ), price: '$49 for 1 year', color: '#4f46e5', badge: '' },
	];

	/**
	 * One field.
	 */
	function field( f, ctx ) {
		ctx = ctx || {};
		var t = f.type;
		var cls = 'mz-field mz-field--' + t + ' mz-w-' + ( f.width || 'full' );
		var attrs = MZ.applyFilters( 'preview.fieldAttrs', { 'data-field': f.id }, f );
		var help = f.help ? h( 'p', { class: 'mz-help', text: f.help } ) : null;
		var kids;

		// Add-ons draw their own field types: MZ.addFilter( 'preview.field', fn( el, f, ctx, kit ) ).
		var custom = MZ.applyFilters( 'preview.field', null, f, ctx, { attrs: attrs, help: help, label: label, control: control, inputEl: inputEl, req: req, fi: fi, cls: cls } );
		if ( custom !== null ) {
			return custom || null;
		}

		switch ( t ) {
			case 'user_login':
			case 'login_id':
			case 'first_name':
			case 'last_name':
			case 'display_name':
				kids = [ label( f ), control( [ inputEl( 'text', f ) ], 'user', f ) ];
				break;
			case 'text':
				kids = [ label( f ), control( [ inputEl( 'text', f ) ], '', f ) ];
				break;
			case 'user_email':
				kids = [ label( f ), control( [ inputEl( 'email', f ) ], 'mail', f ) ];
				break;
			case 'user_pass':
			case 'login_password':
			case 'user_pass_confirm':
				kids = [ label( f ), control( [ inputEl( 'password', f ), h( 'button', { type: 'button', class: 'mz-reveal', attrs: { tabindex: '-1' } }, fi( 'eye' ) ) ], 'lock', f ) ];
				if ( t === 'user_pass' ) {
					kids.push( h( 'div', { class: 'mz-strength' }, [ h( 'div', { class: 'mz-strength__bars' }, [ h( 'i' ), h( 'i' ), h( 'i' ), h( 'i' ) ] ), h( 'span', { class: 'mz-strength__label' } ) ] ) );
					if ( ctx.rules ) {
						kids.push(
							h( 'ul', { class: 'mz-rules' }, [
								h( 'li', {}, [ fi( 'check' ), __( 'At least 8 characters', 'memzu-membership' ) ] ),
								h( 'li', {}, [ fi( 'check' ), __( 'Upper and lower case letters', 'memzu-membership' ) ] ),
								h( 'li', {}, [ fi( 'check' ), __( 'A number or symbol', 'memzu-membership' ) ] ),
							] )
						);
					}
				}
				break;
			case 'user_url':
				kids = [ label( f ), control( [ inputEl( 'url', f ) ], 'globe', f ) ];
				break;
			case 'phone':
				kids = [ label( f ), control( [ inputEl( 'tel', f ) ], '', f ) ];
				break;
			case 'description':
			case 'textarea':
				kids = [ label( f ), control( [ h( 'textarea', { rows: 4, placeholder: f.placeholder || ' ', attrs: { tabindex: '-1' } } ) ], '', f ) ];
				break;
			case 'plan':
				var plans = ( A.plans && A.plans.length ? A.plans : PLAN_FALLBACK ).filter( function ( p ) {
					return ! f.plans || ! f.plans.length || f.plans.indexOf( p.id ) > -1;
				} );
				var pick = h( 'div', { class: 'mz-plans-pick' } );
				plans.forEach( function ( p, i ) {
					pick.appendChild(
						h( 'label', { class: 'mz-plan-opt', style: { '--mz-plan': p.color || 'var(--mz-accent)' } }, [
							h( 'input', { type: 'radio', checked: i === 0, attrs: { tabindex: '-1' } } ),
							h( 'span', { class: 'mz-plan-opt__radio' } ),
							h( 'span', { class: 'mz-plan-opt__body' }, [ h( 'strong', { text: p.name } ), h( 'small', { text: p.price } ) ] ),
							p.badge ? h( 'em', { class: 'mz-plan-opt__badge', text: p.badge } ) : null,
						] )
					);
				} );
				kids = [ h( 'span', { class: 'mz-label', text: f.label } ), pick ];
				break;
			case 'avatar':
				kids = [
					label( f ),
					h( 'div', { class: 'mz-drop mz-drop--avatar' }, [
						h( 'span', { class: 'mz-drop__preview' }, fi( 'upload' ) ),
						h( 'span', { class: 'mz-drop__text' }, [ h( 'strong', { text: __( 'Choose a file', 'memzu-membership' ) } ), ' ' + __( 'or drag it here', 'memzu-membership' ), h( 'small', { text: MZ.sprintf( /* translators: %s: maximum file size in kilobytes */ __( 'Up to %s KB', 'memzu-membership' ), f.max_size || 2048 ) } ) ] ),
					] ),
				];
				break;
			default:
				kids = [ label( f ) ];
		}
		if ( help ) {
			kids.push( help );
		}
		return h( 'div', { class: cls, attrs: attrs }, kids );
	}

	function wrapAttrs( style ) {
		var s = style || {};
		var classes = [ 'mz-ui', 'mz-form-wrap', 'mz-theme-' + ( s.theme || 'clean' ), 'mz-labels-' + ( s.labels || 'top' ), 'mz-size-' + ( s.size || 'md' ), 'mz-btn-' + ( s.button_width || 'full' ), 'mz-align-' + ( s.align || 'center' ), s.card !== false ? 'mz-has-card' : 'mz-no-card', 'mz-layout-' + ( s.layout || 'card' ), 'mz-bg-' + ( ( s.page_mode !== 'fill' && s.background ) || 'none' ) ];
		var css = { '--mz-radius': ( s.radius !== undefined ? s.radius : 12 ) + 'px', '--mz-gap': ( s.gap !== undefined ? s.gap : 16 ) + 'px', '--mz-width': Math.max( 280, s.width || 460 ) + 'px' };
		if ( s.accent ) {
			css[ '--mz-accent' ] = s.accent;
		}
		if ( s.panel_color ) {
			css[ '--mz-panel' ] = s.panel_color;
		}
		bgVars( s, css );
		if ( isDarkBg( s ) ) {
			classes.push( 'mz-bg-tone-dark' );
		}
		return { class: classes.join( ' ' ), style: css };
	}

	/** Mirrors Memzu_Frontend::background_vars() / is_dark_background(). */
	function bgVars( s, css ) {
		if ( s.page_color ) {
			css[ '--mz-page' ] = s.page_color;
		}
		if ( s.page_color2 ) {
			css[ '--mz-page2' ] = s.page_color2;
		}
		if ( s.page_image ) {
			css[ '--mz-page-img' ] = 'url("' + String( s.page_image ).replace( /["\\()]/g, '' ) + '")';
		}
		css[ '--mz-page-ov' ] = ( s.page_overlay !== undefined ? s.page_overlay : 35 ) / 100;
		return css;
	}
	function isDarkBg( s ) {
		var bg = ( s.page_mode !== 'fill' && s.background ) || 'none';
		if ( bg === 'dark' || bg === 'image' ) {
			return true;
		}
		if ( bg !== 'color' && bg !== 'gradient' ) {
			return false;
		}
		var colors = [ s.page_color || '#f4f5f8' ];
		if ( bg === 'gradient' ) {
			colors.push( s.page_color2 || '#e0e7ff' );
		}
		var sum = 0;
		colors.forEach( function ( hex ) {
			hex = hex.replace( '#', '' );
			if ( hex.length === 3 ) {
				hex = hex[ 0 ] + hex[ 0 ] + hex[ 1 ] + hex[ 1 ] + hex[ 2 ] + hex[ 2 ];
			}
			sum += ( 0.2126 * parseInt( hex.substr( 0, 2 ), 16 ) + 0.7152 * parseInt( hex.substr( 2, 2 ), 16 ) + 0.0722 * parseInt( hex.substr( 4, 2 ), 16 ) ) / 255;
		} );
		return sum / colors.length < 0.55;
	}
	MZ.isDarkBg = isDarkBg;

	/** Full page frame — mirrors Memzu_Frontend::full_page_open() / close(). */
	function fullPage( s, inner ) {
		var css = { '--mz-radius': ( s.radius !== undefined ? s.radius : 12 ) + 'px' };
		if ( s.accent ) {
			css[ '--mz-accent' ] = s.accent;
		}
		bgVars( s, css );
		var fill = s.page_mode === 'fill';
		var classes = [ 'mz-ui', 'mz-fullpage', fill ? 'mz-fp-fill' : 'mz-fp-' + ( s.page_align || 'center' ), 'mz-bg-' + ( ( ! fill && s.background ) || 'none' ), 'mz-theme-' + ( s.theme || 'clean' ) ];
		if ( isDarkBg( s ) ) {
			classes.push( 'mz-bg-tone-dark' );
		}
		var stub = function ( label ) {
			return h( 'div', { class: 'mz-fp-stub mzb-headzone', attrs: { 'data-zone': 'page' } }, [ h( 'span', { class: 'mzb-badge', text: __( 'Page', 'memzu-membership' ) } ), h( 'i' ), h( 'span', { text: label } ), h( 'i' ) ] );
		};
		return h( 'div', { class: 'mz-fp-frame' }, [
			stub( __( 'Your theme’s header', 'memzu-membership' ) ),
			h( 'section', { class: classes.join( ' ' ), style: css }, [
				h( 'span', { class: 'mz-backdrop' }, [ h( 'i' ), h( 'i' ), h( 'i' ) ] ),
				h( 'div', { class: 'mz-fp-main' }, inner ),
			] ),
			stub( __( 'Your theme’s footer', 'memzu-membership' ) ),
		] );
	}

	/** Brand panel (split layouts) and banner — mirrors Memzu_Frontend::side_panel() / banner(). */
	function panelTop( s ) {
		if ( ! s.side_icon && ! s.side_brand ) {
			return null;
		}
		return h( 'div', { class: 'mz-side__top' }, [
			s.side_icon ? h( 'span', { class: 'mz-side__mark' }, fi( s.side_icon ) ) : null,
			s.side_brand ? h( 'span', { class: 'mz-side__brand', text: A.siteName || '' } ) : null,
		] );
	}
	function initials( name ) {
		return String( name || '' ).split( ',' )[ 0 ].trim().split( /\s+/ ).slice( 0, 2 ).map( function ( w ) {
			return w.charAt( 0 );
		} ).join( '' ).toUpperCase();
	}
	function sidePanel( s ) {
		var inner = h( 'div', { class: 'mz-side__inner' } );
		if ( s.side_badge ) {
			inner.appendChild( h( 'span', { class: 'mz-side__badge', text: s.side_badge } ) );
		}
		if ( s.side_title ) {
			inner.appendChild( h( 'h3', { class: 'mz-side__title', text: s.side_title } ) );
		}
		if ( s.side_text ) {
			inner.appendChild( h( 'p', { class: 'mz-side__text', text: s.side_text } ) );
		}
		var points = String( s.side_points || '' ).split( '\n' ).map( function ( p ) {
			return p.trim();
		} ).filter( Boolean );
		if ( points.length ) {
			inner.appendChild( h( 'ul', { class: 'mz-side__points' }, points.map( function ( p ) {
				return h( 'li', {}, [ fi( 'check' ), h( 'span', { text: p } ) ] );
			} ) ) );
		}
		if ( s.side_image ) {
			inner.appendChild( h( 'img', { class: 'mz-side__image', src: s.side_image, alt: '' } ) );
		}
		var foot = [];
		var stats = String( s.side_stats || '' ).split( '\n' ).map( function ( l ) {
			return l.trim();
		} ).filter( Boolean ).slice( 0, 3 );
		if ( stats.length ) {
			foot.push( h( 'dl', { class: 'mz-side__stats' }, stats.map( function ( l ) {
				var parts = l.split( '|' );
				return h( 'div', {}, [ h( 'dt', { text: parts[ 0 ].trim() } ), h( 'dd', { text: ( parts[ 1 ] || '' ).trim() } ) ] );
			} ) ) );
		}
		if ( s.side_quote ) {
			foot.push( h( 'figure', { class: 'mz-side__quote' }, [
				h( 'span', { class: 'mz-side__stars' }, [ fi( 'star' ), fi( 'star' ), fi( 'star' ), fi( 'star' ), fi( 'star' ) ] ),
				h( 'blockquote', { text: s.side_quote } ),
				s.side_author ? h( 'figcaption', {}, [ h( 'span', { class: 'mz-side__initials', text: initials( s.side_author ) } ), s.side_author ] ) : null,
			] ) );
		}
		if ( s.side_note ) {
			foot.push( h( 'div', { class: 'mz-side__note' }, [ h( 'span', { class: 'mz-side__faces' }, [ h( 'i' ), h( 'i' ), h( 'i' ), h( 'i' ) ] ), h( 'span', { text: s.side_note } ) ] ) );
		}
		return h( 'aside', { class: 'mz-side mz-panel-' + ( s.panel_style || 'gradient' ) + ' mzb-headzone', attrs: { 'data-zone': 'panel' } }, [
			h( 'span', { class: 'mzb-badge', text: __( 'Brand panel', 'memzu-membership' ) } ),
			panelTop( s ),
			inner,
			foot.length ? h( 'div', { class: 'mz-side__foot' }, foot ) : null,
		] );
	}
	function banner( s ) {
		return h( 'div', { class: 'mz-banner mz-panel-' + ( s.panel_style || 'gradient' ) + ' mzb-headzone', attrs: { 'data-zone': 'panel' } }, [
			h( 'span', { class: 'mzb-badge', text: __( 'Banner', 'memzu-membership' ) } ),
			panelTop( s ),
			s.side_badge ? h( 'span', { class: 'mz-side__badge', text: s.side_badge } ) : null,
			s.side_title ? h( 'h3', { class: 'mz-side__title', text: s.side_title } ) : null,
			s.side_text ? h( 'p', { class: 'mz-side__text', text: s.side_text } ) : null,
		] );
	}

	/**
	 * Whole form. opts: { selectable (bool), builder (bool: drawn in the form builder), onField(el, f) }
	 */
	function form( schema, opts ) {
		opts = opts || {};
		var st = schema.settings || {};
		var type = schema.type;
		var at = wrapAttrs( schema.style );
		var sty = schema.style || {};
		var wrap = h( 'div', { class: at.class, style: at.style } );
		var formEl = h( 'div', { class: 'mz-form', attrs: { 'data-type': type } } );
		if ( sty.background && sty.background !== 'none' ) {
			wrap.appendChild( h( 'span', { class: 'mz-backdrop' }, [ h( 'i' ), h( 'i' ), h( 'i' ) ] ) );
		}
		var main = h( 'div', { class: 'mz-main' } );
		var shell = h( 'div', { class: 'mz-shell' } );
		if ( sty.layout === 'split' || sty.layout === 'split_right' ) {
			shell.appendChild( sidePanel( sty ) );
		}
		if ( sty.layout === 'banner' ) {
			main.appendChild( banner( sty ) );
		}
		main.appendChild( formEl );
		shell.appendChild( main );
		wrap.appendChild( shell );
		formEl.appendChild( h( 'span', { class: 'mz-form__glow' } ) );

		var title = st.title || ( type === 'login' ? __( 'Welcome back', 'memzu-membership' ) : __( 'Create your account', 'memzu-membership' ) );
		var head = h( 'header', { class: 'mz-form__head mzb-headzone', attrs: { 'data-zone': 'head' } }, [
			h( 'span', { class: 'mzb-badge', text: __( 'Heading', 'memzu-membership' ) } ),
			h( 'h2', { class: 'mz-form__title', text: title } ),
			st.subtitle ? h( 'p', { class: 'mz-form__sub', text: st.subtitle } ) : null,
		] );
		formEl.appendChild( head );

		// Parts an add-on draws around the fields (mirrors the memzu_form_extras filter):
		// top (element), bottom (elements), tail (a field drawn under the button), skip (fields drawn elsewhere).
		var extras = MZ.applyFilters( 'preview.extras', { top: null, bottom: [], tail: null, skip: [] }, type, st, schema.fields || [] );
		if ( extras.top ) {
			formEl.appendChild( extras.top );
		}

		// Sections of fields (mirrors the memzu_form_sections filter). One section unless an add-on splits the form.
		// A section: { fields, hidden (bool), tag (element drawn above it), tagField (field the tag stands for) }.
		var sections = MZ.applyFilters( 'preview.sections', [ { fields: schema.fields || [] } ], schema, opts );
		var before = MZ.applyFilters( 'preview.beforeSections', null, sections, schema );
		if ( before ) {
			formEl.appendChild( before );
		}

		var stepsEl = h( 'div', { class: 'mz-steps' } );
		sections.forEach( function ( s, i ) {
			var sec = h( 'section', { class: 'mz-step' + ( i === 0 ? ' is-active' : '' ), attrs: { 'data-step': String( i ) } } );
			if ( s.tag ) {
				sec.appendChild( s.tag );
				if ( opts.onField && s.tagField ) {
					opts.onField( s.tag, s.tagField );
				}
			}
			if ( s.hidden ) {
				sec.hidden = true;
			}
			var grid = h( 'div', { class: 'mz-grid' } );
			s.fields.forEach( function ( f ) {
				if ( extras.skip.indexOf( f ) > -1 ) {
					return;
				}
				var el = field( f, { rules: st.show_password_rules !== false } );
				if ( el ) {
					grid.appendChild( el );
					if ( opts.onField ) {
						opts.onField( el, f );
					}
				}
			} );
			sec.appendChild( grid );
			stepsEl.appendChild( sec );
		} );
		formEl.appendChild( stepsEl );

		if ( type === 'login' && ( st.show_remember !== false || st.show_lost_link !== false ) ) {
			formEl.appendChild(
				h( 'div', { class: 'mz-form__row' }, [
					st.show_remember !== false ? h( 'label', { class: 'mz-check mz-check--sm' }, [ h( 'input', { type: 'checkbox', checked: true, attrs: { tabindex: '-1' } } ), h( 'span', { class: 'mz-check__box' }, fi( 'check' ) ), h( 'span', { class: 'mz-check__text', text: __( 'Keep me logged in', 'memzu-membership' ) } ) ] ) : h( 'span' ),
					st.show_lost_link !== false ? h( 'a', { class: 'mz-link', text: __( 'Forgot password?', 'memzu-membership' ) } ) : null,
				] )
			);
		}

		var submitLabel = st.submit_label || ( type === 'login' ? __( 'Log in', 'memzu-membership' ) : __( 'Create account', 'memzu-membership' ) );
		var actions = h( 'div', { class: 'mz-form__actions mzb-headzone', attrs: { 'data-zone': 'submit' } }, [ h( 'span', { class: 'mzb-badge', text: __( 'Button', 'memzu-membership' ) } ) ] );
		var buttons = MZ.applyFilters( 'preview.buttons', [ h( 'button', { type: 'button', class: 'mz-btn mz-btn--primary mz-submit', attrs: { tabindex: '-1' } }, h( 'span', { class: 'mz-btn__label', text: submitLabel } ) ) ], sections, schema );
		buttons.forEach( function ( b ) {
			actions.appendChild( b );
		} );
		formEl.appendChild( actions );
		if ( extras.tail ) {
			var tailEl = field( extras.tail, {} );
			formEl.appendChild( h( 'div', { class: extras.tailClass || 'mz-form__tail' }, tailEl ) );
			if ( opts.onField ) {
				opts.onField( tailEl, extras.tail );
			}
		}
		extras.bottom.forEach( function ( el ) {
			formEl.appendChild( el );
		} );

		var links = [];
		if ( type === 'login' && st.show_register_link !== false ) {
			links = [ __( 'New here?', 'memzu-membership' ) + ' ', h( 'a', { class: 'mz-link', text: __( 'Create an account', 'memzu-membership' ) } ) ];
		} else if ( type === 'register' && st.show_login_link !== false ) {
			links = [ __( 'Already a member?', 'memzu-membership' ) + ' ', h( 'a', { class: 'mz-link', text: __( 'Log in', 'memzu-membership' ) } ) ];
		}
		if ( links.length ) {
			formEl.appendChild( h( 'p', { class: 'mz-form__foot' }, links ) );
		}
		if ( ( sty.page_mode === 'full' || sty.page_mode === 'fill' ) && ! opts.noPage ) {
			return fullPage( sty, wrap );
		}
		return wrap;
	}

	MZ.renderField = field;
	MZ.renderForm = form;
	MZ.renderForm.icon = fi;
} )( window );
