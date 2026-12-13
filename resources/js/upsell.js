/**
 * Memzu Pro overview for the free plugin.
 *
 * The Go Pro page lists every Pro feature with what it does and an example.
 * Elsewhere there are only small, dismissible pointers to it (dashboard, some settings
 * sections, the template gallery and the builder palette).
 * Nothing here unlocks anything: the Pro features are not part of the free plugin.
 * Demo videos come from YouTube and load only after the admin clicks "Watch demo".
 */
( function ( w ) {
	'use strict';

	var MZ = w.MZ;
	var A = MZ && MZ.A;
	var up = A && A.upsell;
	if ( ! MZ || ! up || ! MZ.addFilter ) {
		return;
	}
	var h = MZ.h;
	var __ = MZ.__;
	var sprintf = MZ.sprintf;
	var goProUrl = ( A.appUrl || '' ) + '#/pro';
	var videos = up.videos || {};
	var reduceMotion = w.matchMedia && w.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	/* ------------------------------------------------------------------ */
	/* Every Pro feature                                                   */
	/* ------------------------------------------------------------------ */

	// Feature: [ id, icon, title, what it does, example ].
	var SECTIONS = [
		{ id: 'payments', icon: 'card', title: __( 'Payments & billing', 'memzu-membership' ), intro: __( 'Free includes free and one-time plans with PayPal. Pro adds recurring plans, more ways to pay and more ways to price them.', 'memzu-membership' ), features: [
			[ 'stripe', 'card', __( 'Stripe', 'memzu-membership' ), __( 'Cards, Apple Pay and Google Pay on Stripe’s secure checkout. Recurring plans renew automatically, and failed or cancelled payments update the membership on their own.', 'memzu-membership' ), __( 'A yoga studio charges $29 every month without chasing anyone.', 'memzu-membership' ) ],
			[ 'bank', 'bank', __( 'Bank transfer', 'memzu-membership' ), __( 'Members see your bank details and invoice number. You confirm the payment with one click in the Action Center and the membership starts.', 'memzu-membership' ), __( 'A local club takes yearly fees by transfer.', 'memzu-membership' ) ],
			[ 'recurring', 'repeat', __( 'Recurring plans', 'memzu-membership' ), __( 'Monthly or yearly plans that Stripe renews automatically. Members cancel from their account and keep access until the period ends.', 'memzu-membership' ), __( 'A fitness club charges $29 every month.', 'memzu-membership' ) ],
			[ 'trials', 'clock', __( 'Free trials', 'memzu-membership' ), __( 'Give a recurring plan a trial of any length. Each member can use it once.', 'memzu-membership' ), __( '7 days free, then $10 a month.', 'memzu-membership' ) ],
			[ 'fees', 'plus', __( 'Signup fees', 'memzu-membership' ), __( 'Add a one-time joining fee to the first payment of a plan.', 'memzu-membership' ), __( '$20 to join, then $15 a month.', 'memzu-membership' ) ],
			[ 'coupons', 'tag', __( 'Discount codes', 'memzu-membership' ), __( 'Percent or fixed codes for one plan or all of them, with a use limit and an end date. Members enter them at checkout.', 'memzu-membership' ), __( 'LAUNCH50 gives the first 100 members half off.', 'memzu-membership' ) ],
			[ 'tax', 'receipt', __( 'Tax', 'memzu-membership' ), __( 'A tax rate and label shown at checkout and on invoices.', 'memzu-membership' ), __( '“VAT 20%” added to every plan.', 'memzu-membership' ) ],
		] },
		{ id: 'login', icon: 'shield', title: __( 'Login & security', 'memzu-membership' ), intro: __( 'Faster sign-in for members, a second step for safety and fewer fake accounts.', 'memzu-membership' ), features: [
			[ 'social', 'globe', __( 'Google & Facebook login', 'memzu-membership' ), __( '“Continue with Google” and “Continue with Facebook” on your forms. New visitors get an account at once, and members connect or disconnect them on their account page.', 'memzu-membership' ), __( 'More sign-ups, because nobody has to invent a password.', 'memzu-membership' ) ],
			[ 'twofa', 'shield', __( 'Two-step login', 'memzu-membership' ), __( 'After the password, a 6-digit code from Google Authenticator, Microsoft Authenticator or Authy, or a code by email. Ten backup codes for a lost phone. Works on Memzu forms, wp-login.php and WooCommerce login, and after Google or Facebook login.', 'memzu-membership' ), __( 'A stolen password is no longer enough to get in.', 'memzu-membership' ) ],
			[ 'twofa_roles', 'key', __( 'Two-step login for chosen roles', 'memzu-membership' ), __( 'Make the second step required for roles you choose, such as administrators and editors. You can reset it for a member who lost access.', 'memzu-membership' ), __( 'Every administrator must use a code.', 'memzu-membership' ) ],
			[ 'captcha', 'puzzle', __( 'Captcha', 'memzu-membership' ), __( 'Google reCAPTCHA, hCaptcha or Cloudflare Turnstile on your forms, plus a math question on login forms.', 'memzu-membership' ), __( 'Bots stop creating accounts overnight.', 'memzu-membership' ) ],
			[ 'honeypot', 'eyeoff', __( 'Honeypot', 'memzu-membership' ), __( 'A hidden field that people never see but bots fill in, so their sign-ups are rejected quietly.', 'memzu-membership' ), __( 'Spam stops without bothering real visitors.', 'memzu-membership' ) ],
			[ 'domains', 'at', __( 'Email domain rules', 'memzu-membership' ), __( 'Allow sign-ups only from the email domains you list, or block the ones you don’t want.', 'memzu-membership' ), __( 'Only @yourcompany.com addresses can join.', 'memzu-membership' ) ],
			[ 'invites', 'ticket', __( 'Invite codes', 'memzu-membership' ), __( 'People can sign up only with a code you gave them.', 'memzu-membership' ), __( 'A private alumni group stays private.', 'memzu-membership' ) ],
			[ 'redirects', 'arrowRight', __( 'Redirect per role', 'memzu-membership' ), __( 'Send each role to its own page after login, on Memzu forms and on wp-login.php.', 'memzu-membership' ), __( 'Customers land on the shop, students on their courses.', 'memzu-membership' ) ],
		] },
		{ id: 'forms', icon: 'form', title: __( 'Forms', 'memzu-membership' ), intro: __( 'Free has 16 basic field types. Pro adds 21 more, plus steps and conditional logic.', 'memzu-membership' ), features: [
			[ 'fields', 'grid', __( '21 more field types', 'memzu-membership' ), __( 'Dropdown, checkbox, terms and consent, heading, text block, divider, extra email, number, link, date, country, single choice, multiple choice, picture choice, rating, file upload, hidden value, invite code, math challenge, the social login element and steps.', 'memzu-membership' ), __( 'A job board asks for a CV upload and years of experience.', 'memzu-membership' ) ],
			[ 'steps', 'steps', __( 'Multi-step forms', 'memzu-membership' ), __( 'Split a long form into steps with a progress bar, Back and Continue buttons.', 'memzu-membership' ), __( 'Step 1: your details. Step 2: your ticket.', 'memzu-membership' ) ],
			[ 'logic', 'branch', __( 'Conditional logic', 'memzu-membership' ), __( 'Show or hide any field based on other answers, with “all” or “any” rules.', 'memzu-membership' ), __( 'The Company field appears only for business attendees.', 'memzu-membership' ) ],
		] },
		{ id: 'templates', icon: 'palette', title: __( 'Templates', 'memzu-membership' ), intro: sprintf( /* translators: %d: number of Pro template sets */ __( 'Free has 2 template sets. Pro adds %d more for different industries. Each set has a matching login and sign-up form you can change in the builder.', 'memzu-membership' ), up.templates.length ), features: [] },
		{ id: 'community', icon: 'users', title: __( 'Community & content', 'memzu-membership' ), intro: __( 'Help members find each other and keep content coming.', 'memzu-membership' ), features: [
			[ 'directory', 'users', __( 'Member directory', 'memzu-membership' ), __( 'A searchable page of members with plan filters and sorting. You choose which roles and plans appear and whether visitors must log in to see it.', 'memzu-membership' ), __( 'An association lists its members by plan.', 'memzu-membership' ) ],
			[ 'profiles', 'idcard', __( 'Public profiles', 'memzu-membership' ), __( 'A profile page for every member with their photo, bio and the fields you mark as public. Members can hide their own profile.', 'memzu-membership' ), __( 'Coaches share a link to their profile.', 'memzu-membership' ) ],
			[ 'drip', 'calendar', __( 'Drip content', 'memzu-membership' ), __( 'Open a post, page or access rule a chosen number of days after a member joins. Until then they see a countdown.', 'memzu-membership' ), __( 'A new lesson opens every week.', 'memzu-membership' ) ],
		] },
		{ id: 'insights', icon: 'activity', title: __( 'Insights & tools', 'memzu-membership' ), intro: __( 'See what works and move members in quickly.', 'memzu-membership' ), features: [
			[ 'funnel', 'activity', __( 'Form funnel', 'memzu-membership' ), __( 'Views, starts and sign-ups for every form, with the conversion rate.', 'memzu-membership' ), __( 'Find out that a long form loses half its visitors.', 'memzu-membership' ) ],
			[ 'revenue', 'trend', __( 'Revenue numbers', 'memzu-membership' ), __( 'Monthly recurring revenue, active trials and cancellations on the dashboard.', 'memzu-membership' ), __( 'See at a glance if this month is better than the last.', 'memzu-membership' ) ],
			[ 'import', 'upload', __( 'CSV member import', 'memzu-membership' ), __( 'Import members from a CSV file with a plan and a role, and optionally email each one a link to set a password.', 'memzu-membership' ), __( 'Move 2,000 members from another plugin in one go.', 'memzu-membership' ) ],
			[ 'woo', 'card', __( 'WooCommerce billing fill', 'memzu-membership' ), __( 'With WooCommerce, the name, email, phone and country from the sign-up form fill the customer’s billing details.', 'memzu-membership' ), __( 'Members don’t type their details twice at the shop checkout.', 'memzu-membership' ) ],
		] },
	];

	// id => { feature, section }.
	var FEATURES = {};
	SECTIONS.forEach( function ( s ) {
		s.features.forEach( function ( f ) {
			FEATURES[ f[ 0 ] ] = { f: f, section: s };
		} );
	} );
	var COUNT = Object.keys( FEATURES ).length;

	// One short line in these settings sections.
	var SECTION_TIPS = {
		registration: [ 'captcha', 'fields', 'invites' ],
		login: [ 'twofa', 'social', 'redirects' ],
		account: [ 'profiles', 'twofa' ],
		memberships: [ 'recurring', 'trials', 'drip' ],
		payments: [ 'stripe', 'bank', 'coupons' ],
		advanced: [ 'import', 'funnel' ],
	};

	/* ------------------------------------------------------------------ */
	/* Building blocks                                                     */
	/* ------------------------------------------------------------------ */

	function tag() {
		return h( 'span', { class: 'mz-pro-tag', text: 'PRO' } );
	}
	function eyebrow( text ) {
		return h( 'span', { class: 'mz-pro-eyebrow' }, [ MZ.ico( 'sparkle', 'ai-sm' ), text ] );
	}
	function linkBtn( label, href, kind, icon ) {
		return h( 'a', { class: 'mza-btn' + ( kind ? ' mza-btn--' + kind : '' ), href: href }, [ icon ? MZ.ico( icon, 'ai-sm' ) : null, label ] );
	}
	// Trial and plan buttons. Only the Go Pro page shows them.
	function ctas( light ) {
		return h( 'div', { class: 'mz-pro-ctas' }, [
			/* translators: %d: number of trial days */
			linkBtn( sprintf( __( 'Start %d-day free trial', 'memzu-membership' ), up.trialDays ), up.trialUrl, 'accent', 'sparkle' ),
			linkBtn( __( 'See plans', 'memzu-membership' ), up.upgradeUrl, light ? 'ghost' : '' ),
		] );
	}

	// "Watch demo": the YouTube player is added only after this click.
	function watchBtn( key, title ) {
		if ( ! videos[ key ] ) {
			return null;
		}
		return h( 'button', { type: 'button', class: 'mz-watch-btn', on: { click: function () {
			watch( key, title );
		} } }, [ MZ.ico( 'play', 'ai-sm' ), __( 'Watch demo', 'memzu-membership' ) ] );
	}
	function watch( key, title ) {
		var frame = h( 'iframe', { attrs: {
			src: 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent( videos[ key ] ) + '?autoplay=1&rel=0',
			title: title,
			allow: 'autoplay; encrypted-media; picture-in-picture; fullscreen',
			allowfullscreen: '',
			referrerpolicy: 'strict-origin-when-cross-origin',
		} } );
		MZ.modal( {
			title: title,
			text: __( 'Memzu Pro demo, played from YouTube.', 'memzu-membership' ),
			width: 960,
			body: [ h( 'div', { class: 'mz-yt' }, frame ) ],
			actions: [ { label: __( 'Close', 'memzu-membership' ), kind: 'ghost' } ],
		} );
	}

	// Short explanation of one feature, with a link to its part of the Go Pro page.
	function showFeature( id ) {
		var item = FEATURES[ id ];
		var f = item.f;
		MZ.modal( {
			title: f[ 2 ],
			text: __( 'Available in Memzu Pro', 'memzu-membership' ),
			width: 500,
			body: [
				h( 'p', { class: 'mz-pro-lead', text: f[ 3 ] } ),
				h( 'p', { class: 'mz-pro-example' }, [ h( 'strong', { text: __( 'For example:', 'memzu-membership' ) } ), ' ' + f[ 4 ] ] ),
				watchBtn( item.section.id, item.section.title ),
			],
			actions: [
				{ label: __( 'Close', 'memzu-membership' ), kind: 'ghost' },
				/* translators: %s: name of a group of Pro features */
				{ label: sprintf( __( 'All %s features', 'memzu-membership' ), item.section.title ), kind: 'primary', onClick: function ( close ) {
					close();
					w.location.href = goProUrl + '/' + item.section.id;
				} },
			],
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Go Pro page                                                         */
	/* ------------------------------------------------------------------ */

	function featureCard( f ) {
		return h( 'article', { class: 'mz-feat' }, [
			h( 'span', { class: 'mz-feat__icon', html: MZ.icon( f[ 1 ] ) } ),
			h( 'div', { class: 'mz-feat__body' }, [
				h( 'h3', { text: f[ 2 ] } ),
				h( 'p', { text: f[ 3 ] } ),
				h( 'p', { class: 'mz-feat__example' }, [ h( 'strong', { text: __( 'For example:', 'memzu-membership' ) } ), ' ' + f[ 4 ] ] ),
			] ),
		] );
	}

	function templatesGrid() {
		return h( 'div', { class: 'mz-pro-shots' }, up.templates.map( function ( t ) {
			return h( 'figure', { class: 'mz-pro-shot' }, [
				/* translators: %s: template name */
				h( 'div', { class: 'mz-pro-shot__img' }, h( 'img', { src: t.image, alt: sprintf( __( '%s template', 'memzu-membership' ), t.name ), attrs: { loading: 'lazy' } } ) ),
				h( 'figcaption', {}, [
					h( 'span', {}, [ h( 'strong', { text: t.name } ), h( 'small', { text: t.industry } ) ] ),
					h( 'p', { text: t.description } ),
				] ),
			] );
		} ) );
	}

	MZ.pages.pro = function ( root, params ) {
		root.appendChild( h( 'section', { class: 'mz-pro-hero' }, [
			eyebrow( 'Memzu Pro' ),
			h( 'h1', { text: __( 'Everything in Memzu Pro', 'memzu-membership' ) } ),
			h( 'p', { text: __( 'Everything in the free plugin keeps working. Pro adds the features listed on this page.', 'memzu-membership' ) } ),
			h( 'div', { class: 'mz-pro-stats' }, [
				h( 'span', {}, [ h( 'strong', { text: String( COUNT ) } ), __( 'extra features', 'memzu-membership' ) ] ),
				h( 'span', {}, [ h( 'strong', { text: '21' } ), __( 'more field types', 'memzu-membership' ) ] ),
				h( 'span', {}, [ h( 'strong', { text: String( up.templates.length ) } ), __( 'more template sets', 'memzu-membership' ) ] ),
			] ),
			ctas( true ),
		] ) );

		// Jump menu.
		root.appendChild( h( 'nav', { class: 'mz-pro-jump', attrs: { 'aria-label': __( 'Pro features', 'memzu-membership' ) } }, SECTIONS.map( function ( s ) {
			return h( 'button', { type: 'button', class: 'mz-pro-jump__item', on: { click: function () {
				jump( s.id );
			} } }, [ MZ.ico( s.icon, 'ai-sm' ), s.title ] );
		} ) ) );

		SECTIONS.forEach( function ( s ) {
			root.appendChild( h( 'section', { class: 'mz-pro-sec', id: 'mz-pro-' + s.id }, [
				h( 'div', { class: 'mz-pro-sec__head' }, [
					h( 'span', { class: 'mz-pro-sec__icon', html: MZ.icon( s.icon ) } ),
					h( 'div', {}, [ h( 'h2', { text: s.title } ), h( 'p', { text: s.intro } ) ] ),
					watchBtn( s.id, s.title ),
				] ),
				s.id === 'templates' ? templatesGrid() : h( 'div', { class: 'mz-feats' }, s.features.map( featureCard ) ),
			] ) );
		} );

		var yes = function () {
			return h( 'span', { class: 'mz-yes', attrs: { 'aria-label': __( 'Included', 'memzu-membership' ) }, html: MZ.icon( 'check' ) } );
		};
		var no = function () {
			return h( 'span', { class: 'mz-no', attrs: { 'aria-label': __( 'Not included', 'memzu-membership' ) }, text: '–' } );
		};
		var rows = [
			[ __( 'Drag-and-drop form builder', 'memzu-membership' ), true ],
			[ __( 'Member account page, profile editing and password change', 'memzu-membership' ), true ],
			[ __( 'Unlimited plans and members, no fee from Memzu', 'memzu-membership' ), true ],
			[ __( 'PayPal checkout and invoices', 'memzu-membership' ), true ],
			[ __( 'Content restriction, teaser and menu visibility', 'memzu-membership' ), true ],
			[ __( 'Email confirmation, admin approval and emails you can edit', 'memzu-membership' ), true ],
			[ __( 'Field types', 'memzu-membership' ), '16', '37' ],
			[ __( 'Template sets', 'memzu-membership' ), '2', String( 2 + up.templates.length ) ],
			[ __( 'Recurring plans', 'memzu-membership' ), false ],
			[ __( 'Stripe and bank transfer', 'memzu-membership' ), false ],
			[ __( 'Free trials, signup fees, discount codes and tax', 'memzu-membership' ), false ],
			[ __( 'Google and Facebook login', 'memzu-membership' ), false ],
			[ __( 'Two-step login', 'memzu-membership' ), false ],
			[ __( 'Captcha, honeypot, email domain rules and invite codes', 'memzu-membership' ), false ],
			[ __( 'Redirect per role', 'memzu-membership' ), false ],
			[ __( 'Multi-step forms and conditional logic', 'memzu-membership' ), false ],
			[ __( 'Member directory and public profiles', 'memzu-membership' ), false ],
			[ __( 'Drip content', 'memzu-membership' ), false ],
			[ __( 'Form funnel and revenue numbers', 'memzu-membership' ), false ],
			[ __( 'CSV member import and WooCommerce billing fill', 'memzu-membership' ), false ],
		];
		root.appendChild( h( 'section', { class: 'mza-card mz-compare-card', id: 'mz-pro-compare' }, [
			h( 'div', { class: 'mza-card__head' }, h( 'h3', { text: __( 'Free and Pro side by side', 'memzu-membership' ) } ) ),
			h( 'div', { class: 'mza-card__body' }, h( 'table', { class: 'mz-compare' }, [
				h( 'thead', {}, h( 'tr', {}, [ h( 'th', { text: '' } ), h( 'th', { text: __( 'Free', 'memzu-membership' ) } ), h( 'th', { text: 'Pro' } ) ] ) ),
				h( 'tbody', {}, rows.map( function ( r ) {
					return h( 'tr', {}, [
						h( 'td', { text: r[ 0 ] } ),
						h( 'td', {}, typeof r[ 1 ] === 'string' ? r[ 1 ] : ( r[ 1 ] ? yes() : no() ) ),
						h( 'td', {}, r.length > 2 ? r[ 2 ] : yes() ),
					] );
				} ) ),
			] ) ),
		] ) );

		root.appendChild( h( 'section', { class: 'mz-pro-foot' }, [ h( 'h2', { text: __( 'Try every Pro feature on your own site', 'memzu-membership' ) } ), ctas() ] ) );
		MZ.enter( Array.prototype.slice.call( root.children, 0, 3 ), { stagger: 0.05, y: 14 } );

		function jump( id ) {
			var el = root.querySelector( '#mz-pro-' + id );
			if ( el ) {
				el.scrollIntoView( { behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' } );
			}
		}
		// #/pro/<section> opens the page at that part.
		if ( params && params[ 0 ] ) {
			setTimeout( function () {
				jump( params[ 0 ] );
			}, 300 );
		}
	};

	MZ.addFilter( 'nav', function ( groups ) {
		groups.forEach( function ( g ) {
			if ( g.id === 'settings' ) {
				g.items.push( { route: 'pro', label: __( 'Go Pro', 'memzu-membership' ), icon: 'sparkle' } );
			}
		} );
		return groups;
	} );

	/* ------------------------------------------------------------------ */
	/* Small pointers to the Go Pro page                                   */
	/* ------------------------------------------------------------------ */

	// Dashboard: one dismissible line.
	MZ.addFilter( 'dashboard.top', function ( nodes ) {
		if ( up.dismissed ) {
			return nodes;
		}
		var el = h( 'section', { class: 'mz-promo' }, [
			h( 'span', { class: 'mz-promo__icon', html: MZ.icon( 'sparkle' ) } ),
			h( 'p', { class: 'mz-promo__text' }, [
				h( 'strong', { text: 'Memzu Pro' } ),
				' ' + __( 'adds Stripe, trials, Google and Facebook login, two-step login, a member directory and more.', 'memzu-membership' ),
			] ),
			h( 'a', { class: 'mz-promo__link', href: goProUrl, text: __( 'See all Pro features', 'memzu-membership' ) } ),
			h( 'button', { type: 'button', class: 'mza-iconbtn mz-promo__close', attrs: { 'aria-label': __( 'Dismiss', 'memzu-membership' ) }, html: MZ.icon( 'x' ), on: { click: function () {
				up.dismissed = true;
				el.remove();
				MZ.api( 'POST', '/upsell/dismiss', { what: 'promo' } );
			} } } ),
		] );
		nodes.push( el );
		return nodes;
	} );

	// Settings: one line under the section with the related Pro features and a Hide link.
	MZ.addFilter( 'settings.section', function ( groups, key, kit ) {
		var ids = SECTION_TIPS[ key ];
		if ( ! ids || up.tipsHidden ) {
			return groups;
		}
		var items = ids.map( function ( id ) {
			return h( 'button', { type: 'button', class: 'mz-tipline__item', text: FEATURES[ id ].f[ 2 ], on: { click: function () {
				showFeature( id );
			} } } );
		} );
		var hide = h( 'button', { type: 'button', class: 'mz-tips-hide', text: __( 'Hide', 'memzu-membership' ), attrs: { 'aria-label': __( 'Hide Pro tips', 'memzu-membership' ) }, on: { click: function () {
			up.tipsHidden = true;
			MZ.api( 'POST', '/upsell/dismiss', { what: 'tips' } );
			kit.draw();
		} } } );
		groups.push( h( 'div', { class: 'mz-tipline' }, [ tag(), h( 'span', { class: 'mz-tipline__label', text: __( 'More in Pro:', 'memzu-membership' ) } ) ].concat( items, [ hide ] ) ) );
		return groups;
	} );

	// Template gallery: one card after the free templates.
	MZ.addFilter( 'templates.after', function ( nodes ) {
		nodes.push( h( 'a', { class: 'mza-tplcard mz-tpl-more', href: goProUrl + '/templates' }, [
			h( 'div', { class: 'mz-tpl-more__shots' }, up.templates.slice( 0, 3 ).map( function ( t ) {
				return h( 'img', { src: t.image, alt: '', attrs: { loading: 'lazy' } } );
			} ).concat( [ tag() ] ) ),
			h( 'div', { class: 'mz-tpl-more__text' }, [
				/* translators: %d: number of Pro template sets */
				h( 'strong', { text: sprintf( __( '%d more template sets in Pro', 'memzu-membership' ), up.templates.length ) } ),
				h( 'small', { text: __( 'Courses, fitness, clinics, real estate, shops, events and more.', 'memzu-membership' ) } ),
			] ),
		] ) );
		return nodes;
	} );

	// Builder: one line under the field palette of sign-up forms.
	MZ.addFilter( 'builder.palette', function ( nodes, type ) {
		if ( type !== 'register' || up.tipsHidden ) {
			return nodes;
		}
		nodes.push( h( 'button', { type: 'button', class: 'mz-palette-pro', on: { click: function () {
			showFeature( 'fields' );
		} } }, [ tag(), h( 'span', { text: __( '21 more field types, steps and conditional logic', 'memzu-membership' ) } ) ] ) );
		return nodes;
	} );
}( window ) );
