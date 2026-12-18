/**
 * Admin helpers: Copy buttons on the settings page, and the "your widgets"
 * picker inside the classic widget form (delegated, so it also works for forms
 * WordPress loads later over AJAX or in the Customizer).
 */
( function () {
	'use strict';

	document.addEventListener( 'change', function ( e ) {
		var sel = e.target;
		if ( ! sel || ! sel.classList || ! sel.classList.contains( 'btgr-legacy-saved' ) ) {
			return;
		}
		var idField = document.getElementById( sel.getAttribute( 'data-id-field' ) );
		if ( idField ) {
			idField.value = sel.value;
			idField.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	} );

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target && e.target.closest ? e.target.closest( '.btgr-copy' ) : null;
		if ( ! btn ) {
			return;
		}
		e.preventDefault();
		var text = btn.getAttribute( 'data-copy' ) || '';
		var done = function () {
			var old = btn.textContent;
			btn.textContent = btn.getAttribute( 'data-copied' ) || 'Copied';
			setTimeout( function () {
				btn.textContent = old;
			}, 1400 );
		};
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( text ).then( done, function () {} );
		} else {
			var ta = document.createElement( 'textarea' );
			ta.value = text;
			document.body.appendChild( ta );
			ta.select();
			try {
				document.execCommand( 'copy' );
				done();
			} catch ( err ) {}
			document.body.removeChild( ta );
		}
	} );
} )();
