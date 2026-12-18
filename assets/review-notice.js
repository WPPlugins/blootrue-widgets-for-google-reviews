/**
 * BT-820: close the review notice without a page load. The X (added by
 * WordPress to .is-dismissible notices) and "Maybe later" snooze it; "Don't
 * ask again" ends it; "Leave a review" ends it and still opens WordPress.org
 * in a new tab. Every link also works without JavaScript (admin-post.php).
 */
( function () {
	'use strict';

	var cfg = window.blootrueGRReviewNotice;
	if ( ! cfg ) {
		return;
	}

	function send( choice ) {
		var body = new FormData();
		body.append( 'action', cfg.action );
		body.append( 'nonce', cfg.nonce );
		body.append( 'choice', choice );
		if ( window.fetch ) {
			window.fetch( cfg.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } ).catch( function () {} );
		}
	}

	function close( notice ) {
		if ( notice && notice.parentNode ) {
			notice.parentNode.removeChild( notice );
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var notice = e.target && e.target.closest ? e.target.closest( '.blootrue-gr-review-notice' ) : null;
		if ( ! notice ) {
			return;
		}
		if ( e.target.closest( '.notice-dismiss' ) ) {
			send( 'later' );
			return;
		}
		var link = e.target.closest( 'a[data-choice]' );
		if ( ! link ) {
			return;
		}
		var choice = link.getAttribute( 'data-choice' );
		if ( 'review' === choice ) {
			// The link itself records it on its way to WordPress.org.
			close( notice );
			return;
		}
		e.preventDefault();
		send( choice );
		close( notice );
	} );
} )();
