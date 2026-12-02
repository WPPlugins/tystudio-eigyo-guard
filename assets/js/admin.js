/**
 * Eigyo Guard settings screen: shows one tab at a time, and copies the support details.
 * Without this script every tab is shown, one below the other.
 */
( function () {
	'use strict';

	var wrap = document.querySelector( '.eguard-screen' );
	if ( ! wrap ) {
		return;
	}
	var panels = wrap.querySelectorAll( '[data-eguard-panel]' );
	var tabs = wrap.querySelectorAll( '[data-eguard-tab]' );
	if ( ! panels.length ) {
		return;
	}
	wrap.classList.add( 'eigyo-guard-js' );

	function panelOf( id ) {
		if ( ! id ) {
			return null;
		}
		var target = document.getElementById( id );
		if ( ! target || ! wrap.contains( target ) ) {
			return null;
		}
		return target.hasAttribute( 'data-eguard-panel' ) ? target : target.closest( '[data-eguard-panel]' );
	}

	function show( panel ) {
		var name = panel.getAttribute( 'data-eguard-panel' );
		Array.prototype.forEach.call( panels, function ( p ) {
			p.classList.toggle( 'is-active', p === panel );
		} );
		Array.prototype.forEach.call( tabs, function ( t ) {
			var on = t.getAttribute( 'data-eguard-tab' ) === name;
			t.classList.toggle( 'nav-tab-active', on );
			if ( on ) {
				t.setAttribute( 'aria-current', 'page' );
			} else {
				t.removeAttribute( 'aria-current' );
			}
		} );
	}

	// Opens the tab that holds the element named in the address (#eguard-try, #eigyo-guard-pro ...).
	function fromHash( scroll ) {
		var id = window.location.hash.replace( /^#/, '' );
		var panel = panelOf( id );
		if ( ! panel ) {
			return;
		}
		show( panel );
		var target = document.getElementById( id );
		if ( scroll && target && target !== panel ) {
			target.scrollIntoView();
		}
	}

	wrap.addEventListener( 'click', function ( event ) {
		var link = event.target.closest( 'a[href^="#"]' );
		if ( ! link ) {
			return;
		}
		var id = link.getAttribute( 'href' ).slice( 1 );
		var panel = panelOf( id );
		if ( ! panel ) {
			return;
		}
		event.preventDefault();
		show( panel );
		if ( window.history && window.history.replaceState ) {
			window.history.replaceState( null, '', '#' + id );
		}
		var target = document.getElementById( id );
		if ( target && target !== panel ) {
			target.scrollIntoView();
		} else {
			wrap.scrollIntoView();
		}
	} );

	// After saving a form, come back to the tab it is on.
	wrap.addEventListener( 'submit', function ( event ) {
		var form = event.target;
		var panel = form.closest( '[data-eguard-panel]' );
		var back = form.querySelector( 'input[name="_wp_http_referer"]' );
		if ( panel && back && back.value.indexOf( '#' ) === -1 ) {
			back.value = back.value + '#' + panel.id;
		}
	} );

	window.addEventListener( 'hashchange', function () {
		fromHash( true );
	} );
	fromHash( true );

	// Copy the support details.
	Array.prototype.forEach.call( wrap.querySelectorAll( '[data-eguard-copy]' ), function ( button ) {
		button.addEventListener( 'click', function () {
			var field = document.getElementById( button.getAttribute( 'data-eguard-copy' ) );
			var note = button.parentNode.querySelector( '.eigyo-guard-copied' );
			var texts = window.eigyoGuardAdmin || {};
			if ( ! field ) {
				return;
			}
			function done( ok ) {
				if ( note ) {
					note.textContent = ok ? texts.copied || '' : texts.copyFailed || '';
				}
			}
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( field.value ).then( function () {
					done( true );
				}, function () {
					field.select();
					done( false );
				} );
			} else {
				field.select();
				try {
					done( document.execCommand( 'copy' ) );
				} catch ( e ) {
					done( false );
				}
			}
		} );
	} );
}() );
