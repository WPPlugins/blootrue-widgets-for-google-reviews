<?php
/**
 * Uninstall: forget this plugin's saved widgets and settings. The widgets
 * themselves live in the customer's BlooTrue account and are untouched.
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'blootrue_gr_widgets' );
delete_option( 'blootrue_gr_show_credit' );
delete_transient( 'blootrue_gr_account_widgets' );
delete_metadata( 'user', 0, 'blootrue_gr_connect_state', '', true );

// The BlooTrue connection is shared with the BlooTrue Reviews Widget plugin
// and BlooTrue Widgets for Trustpilot and for Tripadvisor Reviews (see
// class-blootrue-gr-connect.php). While any of them is installed it keeps using
// the connection, so it stays.
// BT-1023: only then does this site tell its BlooTrue account the plugin was
// deleted (BlooTrue revokes the token, which is thrown away here). With the
// other plugin installed nothing is sent: its token must keep working.
if ( ! file_exists( WP_PLUGIN_DIR . '/blootrue-reviews-widget/blootrue-reviews-widget.php' ) && ! file_exists( WP_PLUGIN_DIR . '/blootrue-widgets-for-trustpilot-reviews/blootrue-widgets-for-trustpilot-reviews.php' ) && ! file_exists( WP_PLUGIN_DIR . '/blootrue-widgets-for-tripadvisor-reviews/blootrue-widgets-for-tripadvisor-reviews.php' ) ) {
	$blootrue_gr_connection = get_option( 'blootrue_connection', null );
	if ( is_array( $blootrue_gr_connection ) && ! empty( $blootrue_gr_connection['token'] ) ) {
		wp_remote_post(
			apply_filters( 'blootrue_api_origin', defined( 'BLOOTRUE_GR_API_ORIGIN' ) ? BLOOTRUE_GR_API_ORIGIN : 'https://api.blootrue.com' ) . '/api/site-connections/me/events',
			array(
				'timeout' => 3,
				'headers' => array(
					'Accept'        => 'application/json',
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $blootrue_gr_connection['token'],
					'User-Agent'    => 'BlooTrue-WordPress-Google',
				),
				'body'    => wp_json_encode( array( 'event' => 'uninstalled' ) ),
			)
		);
	}
	delete_option( 'blootrue_connection' );
	delete_option( 'blootrue_connection_revoked' );
}

// BT-820: the review notice and the first-live-widget date it counts from.
delete_option( 'blootrue_gr_review_notice' );
delete_option( 'blootrue_gr_first_widget_at' );
