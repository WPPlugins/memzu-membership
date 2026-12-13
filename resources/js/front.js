/**
 * Memzu — front-end behaviour and motion.
 * Works without Motion (falls back to instant changes) and respects reduced motion.
 */
( function () {
	'use strict';

	var C = window.MEMZU || {};
	var T = C.i18n || {};
	var M = window.Motion || null;
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var ANIM = !! ( M && C.motion !== false && ! reduce );
	var EASE = [ 0.22, 1, 0.36, 1 ];
	var SPRING = { type: 'spring', stiffness: 420, damping: 32 };

	/* ------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */
	function $( sel, ctx ) {
		return ( ctx || document ).querySelector( sel );
	}
	function $$( sel, ctx ) {
		return Array.prototype.slice.call( ( ctx || document ).querySelectorAll( sel ) );
	}
	function A( el, kf, opts ) {
		if ( ! ANIM || ! el || ( Array.isArray( el ) && ! el.length ) ) {
			return Promise.resolve();
		}
		try {
			return M.animate( el, kf, opts || { duration: 0.35, ease: EASE } );
		} catch ( e ) {
			return Promise.resolve();
		}
	}
	function onView( el, fn ) {
		if ( ! el ) {
			return;
		}
		if ( ANIM && M.inView ) {
			M.inView( el, function () {
				fn();
			}, { amount: 0.15 } );
		} else {
			fn();
		}
	}
	function debounce( fn, ms ) {
		var t;
		return function () {
			var args = arguments;
			var self = this;
			clearTimeout( t );
			t = setTimeout( function () {
				fn.apply( self, args );
			}, ms );
		};
	}
	function sprintf( str ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( str ).replace( /%(\d+\$)?[sd]/g, function ( m, pos ) {
			var idx = pos ? parseInt( pos, 10 ) - 1 : i++;
			return args[ idx ] !== undefined ? args[ idx ] : '';
		} );
	}
	function store( key, val ) {
		try {
			if ( val === undefined ) {
				return window.sessionStorage.getItem( key );
			}
			window.sessionStorage.setItem( key, val );
		} catch ( e ) {}
		return null;
	}

	/**
	 * POST to admin-ajax. Retries once with fresh nonces when a cached page served stale ones.
	 */
	function post( data, retried ) {
		var body = data instanceof FormData ? data : toForm( data );
		return fetch( C.ajax, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( res ) {
				return res.json().catch( function () {
					return { success: false, data: { message: res.status === 403 ? '' : T.network } };
				} ).then( function ( json ) {
					json = json && typeof json === 'object' ? json : { success: false, data: {} };
					json.status = res.status;
					return json;
				} );
			} )
			.then( function ( json ) {
				if ( json.status === 403 && ! retried && ! json.success ) {
					var form = body.get( 'memzu_form' );
					return post( toForm( { action: 'memzu_nonce', form: form || 0 } ), true ).then( function ( fresh ) {
						if ( ! fresh.success ) {
							return json;
						}
						C.nonce = fresh.data.public;
						if ( body.has( 'memzu_nonce' ) && fresh.data.form ) {
							body.set( 'memzu_nonce', fresh.data.form );
							$$( 'input[name="memzu_nonce"]' ).forEach( function ( i ) {
								if ( i.form && i.form.querySelector( 'input[name="memzu_form"]' ) && i.form.querySelector( 'input[name="memzu_form"]' ).value === String( form ) ) {
									i.value = fresh.data.form;
								}
							} );
						}
						if ( body.has( 'nonce' ) && body.get( 'nonce' ) !== C.account && body.get( 'nonce' ) !== C.checkout ) {
							body.set( 'nonce', fresh.data.public );
						}
						return post( body, true );
					} );
				}
				return json;
			} )
			.catch( function () {
				return { success: false, data: { message: T.network } };
			} );
	}
	function toForm( obj ) {
		var fd = new FormData();
		Object.keys( obj ).forEach( function ( k ) {
			fd.append( k, obj[ k ] );
		} );
		return fd;
	}

	/* ------------------------------------------------------------------
	 * Toast
	 * ------------------------------------------------------------------ */
	var toastTimer;
	function toast( msg, isError, host ) {
		var el = $( '.mz-toast', host || document );
		if ( ! el ) {
			el = document.createElement( 'div' );
			el.className = 'mz-toast';
			el.setAttribute( 'role', 'status' );
			var wrap = document.createElement( 'div' );
			wrap.className = 'mz-ui';
			wrap.appendChild( el );
			document.body.appendChild( wrap );
		}
		el.textContent = msg;
		el.classList.toggle( 'is-error', !! isError );
		el.hidden = false;
		A( el, { opacity: [ 0, 1 ], y: [ 24, 0 ], scale: [ 0.94, 1 ] }, SPRING );
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () {
			A( el, { opacity: 0, y: 12 }, { duration: 0.25 } ).then( function () {
				el.hidden = true;
			} );
			if ( ! ANIM ) {
				el.hidden = true;
			}
		}, 3200 );
	}

	/* ------------------------------------------------------------------
	 * Button states
	 * ------------------------------------------------------------------ */
	function busy( btn, on ) {
		if ( ! btn ) {
			return;
		}
		btn.classList.toggle( 'is-loading', on );
		btn.disabled = on;
		btn.setAttribute( 'aria-busy', on ? 'true' : 'false' );
	}
	function done( btn ) {
		if ( ! btn ) {
			return;
		}
		btn.classList.remove( 'is-loading' );
		btn.classList.add( 'is-done' );
		A( btn, { scale: [ 0.96, 1.03, 1 ] }, { duration: 0.45, ease: EASE } );
		setTimeout( function () {
			btn.classList.remove( 'is-done' );
			btn.disabled = false;
		}, 1800 );
	}

	/* ------------------------------------------------------------------
	 * Field errors
	 * ------------------------------------------------------------------ */
	function fieldEl( form, key ) {
		return form.querySelector( '[data-field="' + key + '"]' );
	}
	function setError( field, msg ) {
		if ( ! field ) {
			return;
		}
		var box = field.querySelector( '.mz-error' );
		field.classList.toggle( 'has-error', !! msg );
		if ( msg ) {
			field.classList.remove( 'is-valid' );
		}
		if ( ! box ) {
			return;
		}
		if ( msg ) {
			var changed = box.hidden || box.textContent !== msg;
			box.textContent = msg;
			box.hidden = false;
			if ( changed ) {
				A( box, { opacity: [ 0, 1 ], y: [ -4, 0 ] }, { duration: 0.22 } );
			}
		} else {
			box.hidden = true;
			box.textContent = '';
		}
	}
	function shake( el ) {
		A( el, { x: [ 0, -8, 7, -5, 4, -2, 0 ] }, { duration: 0.45, ease: 'easeOut' } );
	}
	function showAlert( form, msg, ok, hint ) {
		var box = $( '.mz-alert', form );
		if ( ! box ) {
			if ( msg ) {
				toast( msg, ! ok );
			}
			return;
		}
		if ( ! msg ) {
			box.hidden = true;
			return;
		}
		box.textContent = msg;
		if ( hint ) {
			var s = document.createElement( 'small' );
			s.textContent = hint;
			box.appendChild( s );
		}
		box.classList.toggle( 'is-success', !! ok );
		box.hidden = false;
		A( box, { opacity: [ 0, 1 ], y: [ -6, 0 ], scale: [ 0.98, 1 ] }, SPRING );
	}
	function applyErrors( form, errors ) {
		var first = null;
		Object.keys( errors || {} ).forEach( function ( key ) {
			var f = fieldEl( form, key );
			if ( ! f ) {
				return;
			}
			setError( f, errors[ key ] );
			shake( f.querySelector( '.mz-control, .mz-check, .mz-choices, .mz-drop, .mz-plans-pick' ) || f );
			first = first || f;
		} );
		if ( first ) {
			// An add-on that hides parts of the form shows the part with the first error.
			if ( form._reveal ) {
				form._reveal( first );
			}
			var input = first.querySelector( 'input,select,textarea' );
			if ( input ) {
				setTimeout( function () {
					input.focus( { preventScroll: true } );
				}, 50 );
			}
			first.scrollIntoView( { block: 'center', behavior: ANIM ? 'smooth' : 'auto' } );
		}
	}

	/* ------------------------------------------------------------------
	 * Password strength
	 * ------------------------------------------------------------------ */
	function score( p ) {
		var s = 0;
		if ( p.length >= 8 ) {
			s++;
		}
		if ( p.length >= 12 ) {
			s++;
		}
		if ( /[a-z]/.test( p ) && /[A-Z]/.test( p ) ) {
			s++;
		}
		if ( /[0-9]/.test( p ) && /[^a-zA-Z0-9]/.test( p ) ) {
			s++;
		} else if ( /[0-9]|[^a-zA-Z0-9]/.test( p ) && s < 4 ) {
			s += 0.5;
		}
		return Math.min( 4, Math.floor( s ) );
	}
	var COLORS = [ '#e11d48', '#f97316', '#eab308', '#22c55e', '#059669' ];
	function bindStrength( input ) {
		var field = input.closest( '.mz-field' );
		var meter = field && field.querySelector( '.mz-strength' );
		var rules = field && field.querySelector( '.mz-rules' );
		if ( ! meter ) {
			return;
		}
		var bars = $$( 'i', meter );
		var label = $( '.mz-strength__label', meter );
		var last = -1;
		function update() {
			var v = input.value;
			var s = v ? score( v ) : -1;
			meter.style.setProperty( '--mz-bar', s >= 0 ? COLORS[ s ] : '' );
			var filled = s < 0 ? 0 : Math.max( 1, s );
			bars.forEach( function ( b, i ) {
				b.style.setProperty( '--fill', i < filled ? 1 : 0 );
			} );
			if ( s !== last ) {
				label.textContent = s >= 0 ? ( T.strength || [] )[ s ] || '' : '';
				if ( s >= 0 ) {
					A( label, { opacity: [ 0, 1 ], x: [ 6, 0 ] }, { duration: 0.25 } );
				}
				last = s;
			}
			if ( rules ) {
				var checks = {
					len: v.length >= 8,
					case: /[a-z]/.test( v ) && /[A-Z]/.test( v ),
					num: /[0-9]|[^a-zA-Z0-9]/.test( v ),
				};
				$$( 'li', rules ).forEach( function ( li ) {
					var met = !! checks[ li.dataset.rule ];
					if ( met && ! li.classList.contains( 'is-met' ) ) {
						A( li.querySelector( 'svg' ), { scale: [ 0.4, 1.25, 1 ] }, { duration: 0.4, ease: EASE } );
					}
					li.classList.toggle( 'is-met', met );
				} );
			}
		}
		input.addEventListener( 'input', update );
		update();
	}

	/* ------------------------------------------------------------------
	 * Controls: reveal, caps lock, files, availability, choices
	 * ------------------------------------------------------------------ */
	function bindReveal( btn ) {
		btn.addEventListener( 'click', function () {
			var input = btn.parentNode.querySelector( 'input' );
			var show = input.type === 'password';
			input.type = show ? 'text' : 'password';
			btn.setAttribute( 'aria-label', show ? T.hide : T.show );
			btn.innerHTML = show
				? '<svg class="mz-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>'
				: '<svg class="mz-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
			A( btn.firstChild, { rotate: [ -90, 0 ], scale: [ 0.5, 1 ] }, SPRING );
			input.focus();
		} );
	}
	function bindCaps( input ) {
		var tag = null;
		function check( e ) {
			var on = e.getModifierState && e.getModifierState( 'CapsLock' );
			if ( on && ! tag ) {
				tag = document.createElement( 'span' );
				tag.className = 'mz-caps';
				tag.textContent = T.capsLock;
				input.parentNode.appendChild( tag );
				A( tag, { opacity: [ 0, 1 ], y: [ 4, 0 ] }, { duration: 0.2 } );
			} else if ( ! on && tag ) {
				tag.remove();
				tag = null;
			}
		}
		input.addEventListener( 'keyup', check );
		input.addEventListener( 'blur', function () {
			if ( tag ) {
				tag.remove();
				tag = null;
			}
		} );
	}
	function bindDrop( drop ) {
		var input = $( 'input[type="file"]', drop );
		var preview = $( '.mz-drop__preview', drop );
		var text = $( '.mz-drop__text strong', drop );
		var max = parseInt( drop.dataset.max || '2048', 10 ) * 1024;
		[ 'dragenter', 'dragover' ].forEach( function ( ev ) {
			drop.addEventListener( ev, function () {
				drop.classList.add( 'is-over' );
			} );
		} );
		[ 'dragleave', 'drop' ].forEach( function ( ev ) {
			drop.addEventListener( ev, function () {
				drop.classList.remove( 'is-over' );
			} );
		} );
		input.addEventListener( 'change', function () {
			var file = input.files && input.files[ 0 ];
			var field = drop.closest( '.mz-field' );
			if ( ! file ) {
				return;
			}
			if ( file.size > max ) {
				setError( field, T.tooBig );
				shake( drop );
				input.value = '';
				return;
			}
			setError( field, '' );
			text.textContent = file.name;
			if ( /^image\//.test( file.type ) ) {
				var reader = new FileReader();
				reader.onload = function () {
					preview.style.backgroundImage = 'url(' + reader.result + ')';
					A( preview, { scale: [ 0.6, 1.08, 1 ], rotate: [ -8, 0 ] }, { duration: 0.5, ease: EASE } );
				};
				reader.readAsDataURL( file );
			}
		} );
	}
	function bindAvailability( input ) {
		var what = input.dataset.check;
		var field = input.closest( '.mz-field' );
		var badge = null;
		var sugg = null;
		var run = debounce( function () {
			var v = input.value.trim();
			if ( badge ) {
				badge.remove();
				badge = null;
			}
			if ( sugg ) {
				sugg.remove();
				sugg = null;
			}
			if ( v.length < 3 || ( what === 'email' && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( v ) ) ) {
				return;
			}
			post( { action: 'memzu_check', nonce: C.nonce, what: what, value: v } ).then( function ( res ) {
				if ( ! res.success || input.value.trim() !== v ) {
					return;
				}
				var ok = res.data.available && ! res.data.domain;
				badge = document.createElement( 'span' );
				badge.className = 'mz-avail ' + ( ok ? 'mz-avail--ok' : 'mz-avail--no' );
				badge.textContent = ok ? '✓ ' + T.available : ( res.data.domain ? '!' : T.taken );
				input.parentNode.appendChild( badge );
				A( badge, { opacity: [ 0, 1 ], scale: [ 0.6, 1 ] }, SPRING );
				field.classList.toggle( 'is-valid', ok );
				if ( ! ok ) {
					setError( field, res.data.domain || ( what === 'email' ? T.emailTaken : '' ) );
				} else {
					setError( field, '' );
				}
				if ( res.data.suggestions && res.data.suggestions.length ) {
					sugg = document.createElement( 'div' );
					sugg.className = 'mz-suggest';
					var lbl = document.createElement( 'span' );
					lbl.textContent = T.try;
					sugg.appendChild( lbl );
					res.data.suggestions.forEach( function ( s ) {
						var b = document.createElement( 'button' );
						b.type = 'button';
						b.textContent = s;
						b.addEventListener( 'click', function () {
							input.value = s;
							input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
						} );
						sugg.appendChild( b );
					} );
					field.appendChild( sugg );
					A( $$( 'button', sugg ), { opacity: [ 0, 1 ], y: [ 6, 0 ] }, { delay: M ? M.stagger( 0.05 ) : 0, duration: 0.3 } );
				}
			} );
		}, 450 );
		input.addEventListener( 'input', run );
	}

	/* ------------------------------------------------------------------
	 * Client validation
	 * ------------------------------------------------------------------ */
	function validateScope( scope ) {
		var ok = true;
		var firstBad = null;
		$$( '.mz-field', scope ).forEach( function ( field ) {
			if ( field.hidden || field.closest( '[hidden]' ) ) {
				return;
			}
			var inputs = $$( 'input:not([type="hidden"]),select,textarea', field ).filter( function ( i ) {
				return ! i.disabled;
			} );
			if ( ! inputs.length ) {
				return;
			}
			var msg = '';
			var first = inputs[ 0 ];
			var req = inputs.some( function ( i ) {
				return i.required;
			} );
			if ( first.type === 'radio' || first.type === 'checkbox' ) {
				if ( req && ! inputs.some( function ( i ) {
					return i.checked;
				} ) ) {
					msg = T.required;
				}
			} else if ( first.type === 'file' ) {
				if ( req && ! first.files.length ) {
					msg = T.required;
				}
			} else {
				var v = first.value.trim();
				if ( req && ! v ) {
					msg = T.required;
				} else if ( v && first.type === 'email' && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( v ) ) {
					msg = T.email;
				} else if ( first.dataset.confirm ) {
					var pass = scope.closest( 'form' ).querySelector( 'input[data-strength]' );
					if ( pass && pass.value !== first.value ) {
						msg = T.mismatch;
					}
				} else if ( first.dataset.strength && v && score( v ) < ( C.minScore || 0 ) ) {
					msg = ( T.strength || [] )[ score( v ) ] || T.required;
				}
			}
			if ( field.classList.contains( 'has-error' ) && ! msg && field.querySelector( '.mz-avail--no' ) ) {
				msg = field.querySelector( '.mz-error' ).textContent || T.taken;
			}
			setError( field, msg );
			if ( msg ) {
				ok = false;
				firstBad = firstBad || field;
				shake( field.querySelector( '.mz-control, .mz-check, .mz-choices, .mz-drop' ) || field );
			}
		} );
		if ( firstBad ) {
			var i = firstBad.querySelector( 'input,select,textarea' );
			if ( i ) {
				i.focus( { preventScroll: true } );
			}
		}
		return ok;
	}

	/* ------------------------------------------------------------------
	 * Particles
	 * ------------------------------------------------------------------ */
	function burst( host ) {
		if ( ! ANIM || ! host ) {
			return;
		}
		var colors = [ getComputedStyle( host ).getPropertyValue( '--mz-accent' ).trim() || '#4f46e5', '#ec4899', '#0ea5e9', '#f59e0b', '#22c55e' ];
		for ( var i = 0; i < 26; i++ ) {
			var p = document.createElement( 'span' );
			p.className = 'mz-particle';
			p.style.background = colors[ i % colors.length ];
			host.appendChild( p );
			var ang = ( Math.PI * 2 * i ) / 26 + Math.random() * 0.4;
			var dist = 60 + Math.random() * 70;
			( function ( el ) {
				M.animate(
					el,
					{
						x: [ 0, Math.cos( ang ) * dist ],
						y: [ 0, Math.sin( ang ) * dist + 30 ],
						rotate: [ 0, Math.random() * 360 ],
						opacity: [ 1, 1, 0 ],
						scale: [ 0.4, 1, 0.6 ],
					},
					{ duration: 0.9 + Math.random() * 0.4, ease: [ 0.16, 1, 0.3, 1 ] }
				).then( function () {
					el.remove();
				} );
			} )( p );
		}
	}

	/* ------------------------------------------------------------------
	 * Forms
	 * ------------------------------------------------------------------ */
	function initForm( form ) {
		if ( form._mz ) {
			return;
		}
		form._mz = true;
		var type = form.dataset.type;
		var wrap = form.closest( '.mz-form-wrap' ) || form.parentNode;
		var preview = form.dataset.preview === '1';
		var submit = $( '.mz-submit', form );

		$$( '.mz-reveal', form ).forEach( bindReveal );
		$$( 'input[type="password"]', form ).forEach( bindCaps );
		$$( 'input[data-strength]', form ).forEach( bindStrength );
		$$( '.mz-drop', form ).forEach( bindDrop );
		if ( type === 'register' ) {
			$$( 'input[data-check]', form ).forEach( bindAvailability );
		}

		// Clear errors while typing.
		form.addEventListener( 'input', function ( e ) {
			var f = e.target.closest( '.mz-field' );
			if ( f && f.classList.contains( 'has-error' ) && ! f.querySelector( '.mz-avail--no' ) ) {
				setError( f, '' );
			}
		} );

		// Cursor glow.
		form.addEventListener( 'pointermove', function ( e ) {
			var r = form.getBoundingClientRect();
			form.style.setProperty( '--mx', e.clientX - r.left + 'px' );
			form.style.setProperty( '--my', e.clientY - r.top + 'px' );
		} );

		// Entrance.
		if ( ! form.closest( '.mz-account' ) && wrap.classList.contains( 'mz-animate' ) ) {
			var fields = $$( '.mz-step.is-active .mz-field, .mz-form__head > *, .mz-form__actions, .mz-form__row', form );
			onView( form, function () {
				A( form, { opacity: [ 0, 1 ], y: [ 18, 0 ], scale: [ 0.985, 1 ] }, { duration: 0.6, ease: EASE } );
				A( fields, { opacity: [ 0, 1 ], y: [ 12, 0 ] }, { duration: 0.5, delay: M ? M.stagger( 0.04, { startDelay: 0.12 } ) : 0, ease: EASE } );
			} );
		}

		// Brand panel / banner: content rises in, points tick one by one, the panel follows the cursor slightly.
		var side = wrap.querySelector( '.mz-side, .mz-banner' );
		if ( side && wrap.classList.contains( 'mz-animate' ) ) {
			onView( side, function () {
				A( $$( '.mz-side__top, .mz-side__inner > *, .mz-side__foot > *, .mz-banner > *', side ), { opacity: [ 0, 1 ], y: [ 16, 0 ] }, { duration: 0.6, delay: M ? M.stagger( 0.08, { startDelay: 0.15 } ) : 0, ease: EASE } );
				A( $$( '.mz-side__points svg', side ), { scale: [ 0, 1.2, 1 ] }, { duration: 0.5, delay: M ? M.stagger( 0.12, { startDelay: 0.6 } ) : 0, ease: EASE } );
				A( $$( '.mz-side__faces i', side ), { x: [ -10, 0 ], opacity: [ 0, 1 ] }, { duration: 0.4, delay: M ? M.stagger( 0.06, { startDelay: 0.8 } ) : 0 } );
			} );
			if ( ANIM && side.classList.contains( 'mz-side' ) ) {
				side.addEventListener( 'pointermove', function ( e ) {
					var r = side.getBoundingClientRect();
					var px = ( e.clientX - r.left ) / r.width - 0.5;
					var py = ( e.clientY - r.top ) / r.height - 0.5;
					side.style.setProperty( '--px', px.toFixed( 3 ) );
					side.style.setProperty( '--py', py.toFixed( 3 ) );
				} );
			}
		}

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			if ( preview ) {
				return;
			}
			showAlert( form, '' );
			// An add-on that splits the form checks only the visible part.
			if ( ! validateScope( form._scope ? form._scope() : form ) ) {
				return;
			}
			var fd = new FormData( form );
			if ( type === 'lost' || type === 'reset' ) {
				fd.append( 'nonce', C.nonce );
			} else if ( type === 'profile' || type === 'password' ) {
				fd.append( 'nonce', C.account );
			}
			busy( submit, true );
			post( fd ).then( function ( res ) {
				var data = res.data || {};
				if ( ! res.success ) {
					busy( submit, false );
					showAlert( form, data.message || T.network, false, data.hint );
					applyErrors( form, data.errors );
					shake( submit );
					return;
				}
				if ( type === 'register' ) {
					return registered( form, wrap, data, submit );
				}
				if ( type === 'login' && data.next && handlers.loginStep ) {
					busy( submit, false );
					return handlers.loginStep( form, data.next, submit );
				}
				if ( type === 'profile' ) {
					done( submit );
					toast( data.message );
					if ( data.avatar ) {
						$$( '[data-me-avatar]' ).forEach( function ( img ) {
							img.src = data.avatar;
						} );
					}
					if ( data.name ) {
						$$( '[data-me-name]' ).forEach( function ( n ) {
							n.textContent = data.name;
						} );
					}
					if ( typeof data.completion === 'number' ) {
						updateRing( data.completion );
					}
					return;
				}
				if ( type === 'password' ) {
					done( submit );
					form.reset();
					$$( 'input[data-strength]', form ).forEach( function ( i ) {
						i.dispatchEvent( new Event( 'input' ) );
					} );
					toast( data.message );
					return;
				}
				done( submit );
				if ( data.message ) {
					showAlert( form, data.message, true );
				}
				if ( data.redirect ) {
					setTimeout( function () {
						window.location.href = data.redirect;
					}, type === 'login' ? 450 : 900 );
				} else if ( type === 'lost' ) {
					form.reset();
				}
			} );
		} );
	}

	function registered( form, wrap, data, submit ) {
		done( submit );
		var success = $( '.mz-success', wrap );
		if ( data.redirect && ! success ) {
			window.location.href = data.redirect;
			return;
		}
		if ( ! success ) {
			showAlert( form, data.message, true );
			return;
		}
		$( '.mz-success__title', success ).textContent = data.message;
		$( '.mz-success__text', success ).textContent = '';
		var actions = $( '.mz-success__actions', success );
		actions.innerHTML = '';
		setTimeout( function () {
			var h0 = form.offsetHeight;
			form.hidden = true;
			success.hidden = false;
			var h1 = success.offsetHeight;
			A( success, { height: [ h0 + 'px', h1 + 'px' ], opacity: [ 0.4, 1 ] }, { duration: 0.5, ease: EASE } ).then( function () {
				success.style.height = '';
			} );
			A( $$( '.mz-success__title, .mz-success__actions', success ), { opacity: [ 0, 1 ], y: [ 10, 0 ] }, { duration: 0.4, delay: M ? M.stagger( 0.08, { startDelay: 0.5 } ) : 0 } );
			var badge = $( '.mz-success__badge', success );
			if ( badge ) {
				badge.style.position = 'relative';
				setTimeout( function () {
					burst( badge );
				}, 550 );
			}
			if ( data.redirect ) {
				setTimeout( function () {
					window.location.href = data.redirect;
				}, 1700 );
			}
		}, 500 );
	}

	/* ------------------------------------------------------------------
	 * Account
	 * ------------------------------------------------------------------ */
	function updateRing( pct ) {
		var bar = $( '.mz-ring__bar' );
		if ( bar ) {
			var c = 2 * Math.PI * 22;
			bar.style.strokeDashoffset = String( c * ( 1 - pct / 100 ) );
		}
		$$( '[data-me-completion]' ).forEach( function ( el ) {
			countTo( el, pct );
		} );
	}
	function countTo( el, to ) {
		var from = parseFloat( el.textContent ) || 0;
		if ( ! ANIM ) {
			el.textContent = Math.round( to );
			return;
		}
		M.animate( from, to, {
			duration: 0.9,
			ease: EASE,
			onUpdate: function ( v ) {
				el.textContent = Math.round( v );
			},
		} );
	}
	function initAccount( root ) {
		var nav = $( '.mz-account__nav', root );
		var pill = $( '.mz-account__pill', root );
		var panels = $$( '.mz-panel', root );

		function placePill( link, instant ) {
			if ( ! pill || ! link ) {
				return;
			}
			var props = { x: link.offsetLeft, y: link.offsetTop, width: link.offsetWidth, height: link.offsetHeight };
			if ( instant || ! ANIM ) {
				pill.style.transform = 'translate(' + props.x + 'px,' + props.y + 'px)';
				pill.style.width = props.width + 'px';
				pill.style.height = props.height + 'px';
				return;
			}
			M.animate( pill, { x: props.x, y: props.y, width: props.width + 'px', height: props.height + 'px' }, { type: 'spring', stiffness: 500, damping: 38 } );
		}
		function show( tab, push ) {
			var link = $( 'a[data-tab="' + tab + '"]', nav );
			var panel = $( '.mz-panel[data-panel="' + tab + '"]', root );
			if ( ! link || ! panel ) {
				return;
			}
			$$( 'a[data-tab]', nav ).forEach( function ( a ) {
				a.classList.toggle( 'is-active', a === link );
				if ( a === link ) {
					a.setAttribute( 'aria-current', 'page' );
				} else {
					a.removeAttribute( 'aria-current' );
				}
			} );
			placePill( link );
			panels.forEach( function ( p ) {
				p.hidden = p !== panel;
			} );
			root.dataset.tab = tab;
			A( panel, { opacity: [ 0, 1 ], y: [ 12, 0 ] }, { duration: 0.45, ease: EASE } );
			A( $$( '.mz-panel__head > *, .mz-stat, .mz-mcard, .mz-setting, .mz-quick__item, .mz-form--plain, .mz-table-wrap', panel ), { opacity: [ 0, 1 ], y: [ 10, 0 ] }, { duration: 0.4, delay: M ? M.stagger( 0.04 ) : 0, ease: EASE } );
			if ( push && window.history && window.history.pushState ) {
				var url = new URL( window.location.href );
				url.searchParams.set( 'tab', tab );
				window.history.pushState( { mzTab: tab }, '', url.toString() );
			}
			if ( tab === 'overview' ) {
				enterOverview( panel );
			}
		}
		nav.addEventListener( 'click', function ( e ) {
			var a = e.target.closest( 'a[data-tab]' );
			if ( ! a ) {
				return;
			}
			e.preventDefault();
			show( a.dataset.tab, true );
		} );
		$$( '[data-go]', root ).forEach( function ( a ) {
			a.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				show( a.dataset.go, true );
			} );
		} );
		window.addEventListener( 'popstate', function ( e ) {
			if ( e.state && e.state.mzTab ) {
				show( e.state.mzTab, false );
			}
		} );
		window.addEventListener( 'resize', debounce( function () {
			placePill( $( 'a.is-active', nav ), true );
		}, 100 ) );
		requestAnimationFrame( function () {
			placePill( $( 'a.is-active', nav ), true );
		} );
		if ( root.dataset.tab === 'overview' ) {
			enterOverview( $( '.mz-panel[data-panel="overview"]', root ) );
		}

		// Cancel membership.
		$$( '[data-cancel]', root ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				if ( ! window.confirm( btn.dataset.confirm || T.confirm ) ) {
					return;
				}
				busy( btn, true );
				post( { action: 'memzu_cancel', nonce: C.account, membership: btn.dataset.cancel } ).then( function ( res ) {
					busy( btn, false );
					toast( ( res.data && res.data.message ) || T.network, ! res.success );
					if ( res.success ) {
						setTimeout( function () {
							window.location.reload();
						}, 1200 );
					}
				} );
			} );
		} );

		// Sessions.
		var sessions = $( '[data-sessions]', root );
		if ( sessions ) {
			sessions.addEventListener( 'click', function () {
				busy( sessions, true );
				post( { action: 'memzu_sessions', nonce: C.account } ).then( function ( res ) {
					busy( sessions, false );
					if ( res.success ) {
						done( sessions );
					}
					toast( ( res.data && res.data.message ) || T.network, ! res.success );
				} );
			} );
		}

		// Privacy.
		$$( '[data-privacy]', root ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var what = btn.dataset.privacy;
				var data = { action: 'memzu_privacy', nonce: C.account, what: what };
				if ( what === 'delete' ) {
					var passBox = $( '.mz-delete-pass', root );
					if ( btn.dataset.mode === 'instant' && passBox && passBox.hidden ) {
						passBox.hidden = false;
						A( passBox, { opacity: [ 0, 1 ], y: [ -6, 0 ] }, { duration: 0.3 } );
						passBox.querySelector( 'input' ).focus();
						return;
					}
					if ( ! window.confirm( btn.dataset.confirm || T.confirm ) ) {
						return;
					}
					if ( passBox ) {
						data.password = passBox.querySelector( 'input' ).value;
					}
				}
				busy( btn, true );
				post( data ).then( function ( res ) {
					busy( btn, false );
					var d = res.data || {};
					if ( ! res.success && d.errors && d.errors.password ) {
						setError( $( '.mz-delete-pass', root ), d.errors.password );
					}
					toast( d.message || T.network, ! res.success );
					if ( res.success && d.redirect ) {
						setTimeout( function () {
							window.location.href = d.redirect;
						}, 1200 );
					}
				} );
			} );
		} );
	}

	function enterOverview( panel ) {
		if ( ! panel || panel._entered ) {
			return;
		}
		panel._entered = true;
		var pass = $( '.mz-pass', panel );
		if ( pass ) {
			A( pass, { opacity: [ 0, 1 ], rotateX: [ 28, 0 ], rotateY: [ -18, 0 ], y: [ 30, 0 ] }, { type: 'spring', stiffness: 160, damping: 18, delay: 0.1 } );
			bindTilt( pass );
		}
		$$( '[data-count]', panel ).forEach( function ( el ) {
			var to = parseFloat( el.dataset.count );
			if ( ! isNaN( to ) ) {
				el.textContent = '0';
				countTo( el, to );
			}
		} );
		var wave = $( '.mz-wave', panel );
		A( wave, { rotate: [ 0, 18, -8, 16, -4, 10, 0 ] }, { duration: 1.4, delay: 0.4 } );
	}

	function bindTilt( card ) {
		if ( ! ANIM ) {
			return;
		}
		var raf = null;
		card.addEventListener( 'pointermove', function ( e ) {
			var r = card.getBoundingClientRect();
			var px = ( e.clientX - r.left ) / r.width;
			var py = ( e.clientY - r.top ) / r.height;
			card.style.setProperty( '--mx', px * 100 + '%' );
			card.style.setProperty( '--my', py * 100 + '%' );
			if ( raf ) {
				return;
			}
			raf = requestAnimationFrame( function () {
				raf = null;
				M.animate( card, { rotateY: ( px - 0.5 ) * 16, rotateX: ( 0.5 - py ) * 12, scale: 1.02 }, { type: 'spring', stiffness: 260, damping: 22 } );
			} );
		} );
		card.addEventListener( 'pointerleave', function () {
			M.animate( card, { rotateY: 0, rotateX: 0, scale: 1 }, { type: 'spring', stiffness: 200, damping: 18 } );
		} );
	}

	/* ------------------------------------------------------------------
	 * Checkout
	 * ------------------------------------------------------------------ */
	function initCheckout( root ) {
		var planId = root.dataset.plan;
		var renew = root.dataset.renew;

		// Auth switch.
		var tabs = $( '[data-tabs]', root );
		if ( tabs ) {
			var pill = $( '.mz-segment__pill', tabs );
			$$( '[data-tab]', tabs ).forEach( function ( b, i ) {
				b.addEventListener( 'click', function () {
					$$( '[data-tab]', tabs ).forEach( function ( x ) {
						x.classList.toggle( 'is-active', x === b );
						x.setAttribute( 'aria-selected', x === b ? 'true' : 'false' );
					} );
					$$( '[data-panel]', tabs ).forEach( function ( p ) {
						p.hidden = p.dataset.panel !== b.dataset.tab;
						if ( ! p.hidden ) {
							A( p, { opacity: [ 0, 1 ], y: [ 10, 0 ] }, { duration: 0.35, ease: EASE } );
						}
					} );
					if ( ANIM ) {
						M.animate( pill, { x: i === 0 ? 0 : pill.offsetWidth }, { type: 'spring', stiffness: 500, damping: 36 } );
					} else {
						pill.style.transform = 'translateX(' + ( i === 0 ? 0 : pill.offsetWidth ) + 'px)';
					}
				} );
			} );
		}

		A( $( '.mz-summary', root ), { opacity: [ 0, 1 ], y: [ 20, 0 ] }, { duration: 0.6, ease: EASE } );
		A( $( '.mz-pay', root ) || $( '.mz-auth-switch', root ), { opacity: [ 0, 1 ], y: [ 20, 0 ] }, { duration: 0.6, delay: 0.08, ease: EASE } );
		A( $( '.mz-summary__orb', root ), { scale: [ 0.6, 1 ], opacity: [ 0, 0.55 ] }, { duration: 1.4, ease: EASE } );

		var pay = $( '.mz-pay', root );
		if ( ! pay ) {
			return;
		}
		pay.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var btn = $( '.mz-submit', pay );
			var terms = pay.querySelector( 'input[name="terms"]' );
			showAlert( pay, '' );
			busy( btn, true );
			// Every field in the payment form is sent, so extensions can add their own.
			var fd = new FormData( pay );
			fd.append( 'action', 'memzu_pay' );
			fd.append( 'nonce', C.checkout );
			fd.append( 'plan', planId );
			fd.append( 'renew', renew || 0 );
			post( fd ).then( function ( res ) {
				var d = res.data || {};
				if ( ! res.success ) {
					busy( btn, false );
					showAlert( pay, d.message || T.network );
					shake( btn );
					if ( d.errors && d.errors.terms && terms ) {
						shake( terms.closest( '.mz-check' ) );
					}
					return;
				}
				done( btn );
				if ( d.redirect ) {
					setTimeout( function () {
						window.location.href = d.redirect;
					}, 500 );
				}
			} );
		} );
	}

	/* ------------------------------------------------------------------
	 * Pricing, locked content, misc
	 * ------------------------------------------------------------------ */
	function initPricing( root ) {
		var cards = $$( '.mz-plan', root );
		onView( root, function () {
			A( cards, { opacity: [ 0, 1 ], y: [ 34, 0 ] }, { duration: 0.7, delay: M ? M.stagger( 0.08 ) : 0, ease: EASE } );
			cards.forEach( function ( card ) {
				var strong = $( '.mz-plan__price strong', card );
				var num = parseFloat( strong && strong.dataset.count );
				if ( strong && num > 0 && ANIM ) {
					var text = strong.textContent;
					var m = text.match( /^(\D*)([\d.,\s]+)(\D*)$/ );
					if ( m ) {
						M.animate( 0, num, {
							duration: 1.1,
							ease: EASE,
							onUpdate: function ( v ) {
								strong.textContent = m[ 1 ] + ( num % 1 ? v.toFixed( 2 ) : Math.round( v ) ) + m[ 3 ];
							},
						} ).then( function () {
							strong.textContent = text;
						} );
					}
				}
			} );
		} );
		cards.forEach( function ( card ) {
			card.addEventListener( 'pointermove', function ( e ) {
				var r = card.getBoundingClientRect();
				card.style.setProperty( '--mx', e.clientX - r.left + 'px' );
				card.style.setProperty( '--my', e.clientY - r.top + 'px' );
			} );
		} );
	}
	function initLocked( root ) {
		onView( root, function () {
			var card = $( '.mz-locked__card', root );
			A( card, { opacity: [ 0, 1 ], y: [ 24, 0 ], scale: [ 0.97, 1 ] }, { duration: 0.6, ease: EASE } );
			A( $( '.mz-locked__lock', root ), { scale: [ 0.5, 1.12, 1 ], rotate: [ -12, 6, 0 ] }, { duration: 0.7, delay: 0.15, ease: EASE } );
			A( $( '.mz-lock-shackle', root ), { y: [ 0, -3, 0, -2, 0 ] }, { duration: 0.7, delay: 0.75 } );
			A( $$( '.mz-locked__plan', root ), { opacity: [ 0, 1 ], x: [ -12, 0 ] }, { duration: 0.4, delay: M ? M.stagger( 0.07, { startDelay: 0.35 } ) : 0 } );
		} );
	}
	function initDone( root ) {
		var badge = $( '.mz-burst', root );
		A( root, { opacity: [ 0, 1 ], y: [ 20, 0 ], scale: [ 0.98, 1 ] }, { duration: 0.6, ease: EASE } );
		if ( badge ) {
			setTimeout( function () {
				burst( badge );
			}, 650 );
		}
		$$( '[data-copy]', root ).forEach( function ( el ) {
			el.addEventListener( 'click', function () {
				if ( navigator.clipboard ) {
					navigator.clipboard.writeText( el.dataset.copy ).then( function () {
						toast( T.copied );
					} );
				}
			} );
		} );
	}
	/* ------------------------------------------------------------------
	 * Boot
	 * ------------------------------------------------------------------ */
	/* ------------------------------------------------------------------
	 * Extension points: add-ons register with MemzuFront.on( kind, fn ).
	 * Kinds: form (form), account (root), checkout (root, payForm), page (scope).
	 * A login form that needs one more step calls handlers.loginStep( form, data, submit ).
	 * ------------------------------------------------------------------ */
	var listeners = {};
	var seen = {};
	var handlers = {};
	function run( kind ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		( seen[ kind ] = seen[ kind ] || [] ).push( args );
		( listeners[ kind ] || [] ).forEach( function ( fn ) {
			fn.apply( null, args );
		} );
	}
	function on( kind, fn ) {
		( listeners[ kind ] = listeners[ kind ] || [] ).push( fn );
		// Things that booted before the add-on loaded get it too.
		( seen[ kind ] || [] ).forEach( function ( args ) {
			fn.apply( null, args );
		} );
	}
	function setupForm( form ) {
		if ( form._mz ) {
			return;
		}
		initForm( form );
		run( 'form', form );
	}
	function setupAccount( root ) {
		initAccount( root );
		run( 'account', root );
	}
	function setupCheckout( root ) {
		initCheckout( root );
		run( 'checkout', root, $( '.mz-pay', root ) );
	}

	function boot( scope ) {
		scope = scope || document;
		$$( '.mz-form', scope ).forEach( setupForm );
		$$( '.mz-account', scope ).forEach( setupAccount );
		$$( '.mz-checkout', scope ).forEach( setupCheckout );
		$$( '.mz-pricing', scope ).forEach( initPricing );
		$$( '.mz-locked', scope ).forEach( initLocked );
		$$( '.mz-done', scope ).forEach( initDone );
		$$( '.mz-signed-in', scope ).forEach( function ( el ) {
			A( el, { opacity: [ 0, 1 ], y: [ 16, 0 ] }, { duration: 0.5, ease: EASE } );
		} );
		run( 'page', scope );
	}

	window.MemzuFront = {
		boot: boot,
		initForm: setupForm,
		score: score,
		on: on,
		handlers: handlers,
		// Helpers for add-ons.
		util: {
			$: $,
			$$: $$,
			A: A,
			onView: onView,
			post: post,
			store: store,
			sprintf: sprintf,
			toast: toast,
			busy: busy,
			done: done,
			shake: shake,
			showAlert: showAlert,
			setError: setError,
			validateScope: validateScope,
			EASE: EASE,
			SPRING: SPRING,
		},
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			boot();
		} );
	} else {
		boot();
	}
} )();
