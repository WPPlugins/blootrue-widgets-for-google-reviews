<?php
/**
 * Connect a BlooTrue account: pick Google reviews widgets here instead of
 * pasting embed code.
 *
 * 1. "Connect BlooTrue" sends the admin to app.blootrue.com/connect/wordpress
 *    with this site's address, a return address on this site and a one-time
 *    state value.
 * 2. The owner signs in (or signs up for free) and approves. BlooTrue sends
 *    the browser back to admin-post.php with a single-use code.
 * 3. This site trades the code, server to server, for a read-only token. The
 *    token can list the account's widgets and name the account. Nothing else.
 *
 * 🟥 ONE CONNECTION PER SITE, SHARED. BlooTrue keeps one live connection per
 * account and site: connecting again replaces the earlier one. So this plugin
 * and the BlooTrue Reviews Widget plugin store the connection in the SAME
 * option (blootrue_connection, same shape: token, name, plan, connected).
 * Connecting in either connects both, and neither can knock the other out.
 * Disconnecting in either disconnects both, which is what the owner sees in
 * BlooTrue under Settings, Integrations too: one site, one connection.
 *
 * Revoking only stops the LIST. Widgets already on pages keep rendering: the
 * embed never uses the token, and the saved list stays in this site's database.
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Blootrue_GR_Connect
 */
class Blootrue_GR_Connect {

	/** Shared with the BlooTrue Reviews Widget plugin (see the class comment). */
	const OPTION = 'blootrue_connection';
	/** Shared too: set when BlooTrue answered 401 to the stored token. */
	const OPTION_REVOKED = 'blootrue_connection_revoked';

	const WIDGETS_CACHE = 'blootrue_gr_account_widgets';
	/** The BlooTrue Reviews Widget plugin's one-minute copy of the same list: cleared with ours on every change of connection. */
	const MAIN_WIDGETS_CACHE = 'blootrue_account_widgets';
	/** The Trustpilot plugin's cache of the same list (BT-1188), cleared with ours. */
	const TRUSTPILOT_WIDGETS_CACHE = 'blootrue_tp_account_widgets';
	/** The Tripadvisor plugin's cache of the same list (BT-1179), cleared with ours. */
	const TRIPADVISOR_WIDGETS_CACHE = 'blootrue_ta_account_widgets';
	const STATE_META    = 'blootrue_gr_connect_state';
	const NONCE_START   = 'blootrue_gr_connect_start';
	const NONCE_RETURN  = 'blootrue_gr_connect_return';
	const NONCE_DROP    = 'blootrue_gr_disconnect';
	const NONCE_PICK    = 'blootrue_gr_pick_widget';

	/** The review source BlooTrue reports for a Google reviews widget. */
	const SOURCE = 'google';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_blootrue_gr_connect_start', array( __CLASS__, 'handle_start' ) );
		add_action( 'admin_post_blootrue_gr_connect_return', array( __CLASS__, 'handle_return' ) );
		add_action( 'admin_post_blootrue_gr_disconnect', array( __CLASS__, 'handle_disconnect' ) );
		add_action( 'admin_post_blootrue_gr_pick_widget', array( __CLASS__, 'handle_pick' ) );
	}

	/**
	 * The stored connection, or null.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function connection() {
		$c = get_option( self::OPTION, null );
		return ( is_array( $c ) && ! empty( $c['token'] ) ) ? $c : null;
	}

	/**
	 * Is the BlooTrue Reviews Widget plugin active on this site?
	 *
	 * @return bool
	 */
	public static function main_plugin_active() {
		return defined( 'BLOOTRUE_WP_VERSION' );
	}

	/**
	 * Does another active BlooTrue plugin speak for the site's connection
	 * (the BlooTrue Reviews Widget plugin, or BlooTrue Widgets for Trustpilot
	 * or for Tripadvisor Reviews)? Used by report() only; the review notice
	 * gives way to the main plugin alone.
	 *
	 * @return bool
	 */
	public static function other_plugin_active() {
		return self::main_plugin_active() || defined( 'BLOOTRUE_TP_VERSION' ) || defined( 'BLOOTRUE_TA_VERSION' );
	}

	/**
	 * Site address sent to BlooTrue. site_url() is where wp-admin lives, so the
	 * return address below is always on the same origin (BlooTrue checks that).
	 *
	 * @return string
	 */
	protected static function site() {
		return site_url();
	}

	/**
	 * UTM for every link to BlooTrue, so sign-ups from this plugin are counted.
	 *
	 * @param string $campaign Where the link is.
	 * @return array<string,string>
	 */
	public static function utm( $campaign ) {
		return array(
			'utm_source'   => 'wordpress-plugin-google',
			'utm_medium'   => 'plugin',
			'utm_campaign' => $campaign,
		);
	}

	/**
	 * Where a link may start connecting from, and the utm_campaign it gets.
	 * The main plugin's 1.3.2 change (Mike 2026-11-18): a "Create" link on a
	 * site that is not connected went to BlooTrue with no way back, so people
	 * made a widget, pasted the code and never connected the plugin. Those
	 * links now start connecting (which signs people up too) and come back.
	 */
	const START_FROM = array( 'create', 'block' );

	/**
	 * A link that starts connecting, the same as the Connect button.
	 * Admin-only and nonce-checked by handle_start().
	 *
	 * @param string $from One of START_FROM: which link it is.
	 * @return string
	 */
	public static function start_url( $from ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'blootrue_gr_connect_start',
					'from'   => in_array( $from, self::START_FROM, true ) ? $from : 'create',
				),
				admin_url( 'admin-post.php' )
			),
			self::NONCE_START
		);
	}

	/**
	 * "Create a Google reviews widget": connected, BlooTrue's editor with the
	 * way back; not connected, connect first (start_url).
	 *
	 * @param string $from Where the link is, for start_url().
	 * @return string
	 */
	public static function create_or_connect_url( $from ) {
		return self::connection() ? self::create_url() : self::start_url( $from );
	}

	/**
	 * BT-1023: tell the connected BlooTrue account that the plugin was
	 * activated or deactivated on this site (uninstall.php sends
	 * "uninstalled"). The connection is shared with the other BlooTrue
	 * plugins, so while one of them is active it speaks for the site and this
	 * one stays quiet: switching this one off must not mark the site as gone. A short timeout; a failure changes nothing on the site.
	 *
	 * @param string $event activated or deactivated.
	 * @return bool Whether a request was sent.
	 */
	public static function report( $event ) {
		$conn = self::connection();
		if ( ! $conn || self::other_plugin_active() || ! in_array( $event, array( 'activated', 'deactivated' ), true ) ) {
			return false;
		}
		wp_remote_post(
			apply_filters( 'blootrue_api_origin', BLOOTRUE_GR_API_ORIGIN ) . '/api/site-connections/me/events',
			array(
				'timeout' => 3,
				'headers' => array(
					'Accept'        => 'application/json',
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $conn['token'],
					'User-Agent'    => 'BlooTrue-WordPress-Google/' . BLOOTRUE_GR_VERSION,
				),
				'body'    => wp_json_encode(
					array(
						'event'   => $event,
						'version' => self::report_version(),
					)
				),
			)
		);
		return true;
	}

	/**
	 * The version the API records: ours, marked as this plugin, so the admin
	 * can tell it from the main plugin's (the API takes [0-9][0-9A-Za-z.-]).
	 *
	 * @return string
	 */
	public static function report_version() {
		return BLOOTRUE_GR_VERSION . '-google';
	}

	/**
	 * "Create your Google reviews widget": BlooTrue's Google widget editor, with
	 * the way back to this page.
	 *
	 * @return string
	 */
	public static function create_url() {
		return add_query_arg(
			array_merge(
				self::utm( 'create_widget' ),
				array(
					'source'    => self::SOURCE,
					'bt_return' => rawurlencode( Blootrue_GR_Admin::page_url() ),
				)
			),
			BLOOTRUE_GR_APP_ORIGIN . '/widgets/create'
		);
	}

	/**
	 * One call to the site-connections API.
	 *
	 * @param string     $method HTTP method.
	 * @param string     $path   Path under /api/site-connections.
	 * @param array|null $body   JSON body.
	 * @param string     $token  Bearer token, if any.
	 * @return array{code:int,body:array}|WP_Error
	 */
	protected static function api( $method, $path, $body = null, $token = '' ) {
		$headers = array(
			'Accept'     => 'application/json',
			'User-Agent' => 'BlooTrue-WordPress-Google/' . BLOOTRUE_GR_VERSION,
		);
		if ( '' !== $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}
		$args = array(
			'method'  => $method,
			'timeout' => 10,
			'headers' => $headers,
		);
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}
		$res = wp_remote_request( Blootrue_GR_Render::api_origin() . '/api/site-connections' . $path, $args );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		return array(
			'code' => (int) wp_remote_retrieve_response_code( $res ),
			'body' => is_array( $data ) ? $data : array(),
		);
	}

	/**
	 * Every widget in the connected account, cached for a minute. A 401 means
	 * the owner revoked this site in BlooTrue: forget the token and say so.
	 *
	 * @return array<int,array<string,string>>|WP_Error
	 */
	public static function account_widgets() {
		$conn = self::connection();
		if ( ! $conn ) {
			return new WP_Error( 'blootrue_gr_not_connected', __( 'Not connected.', 'blootrue-widgets-for-google-reviews' ) );
		}
		$cached = get_transient( self::WIDGETS_CACHE );
		if ( is_array( $cached ) && isset( $cached['token'], $cached['widgets'] ) && hash_equals( md5( (string) $conn['token'] ), (string) $cached['token'] ) ) {
			return $cached['widgets'];
		}
		$res = self::api( 'GET', '/widgets', null, (string) $conn['token'] );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'blootrue_gr_unreachable', __( 'BlooTrue could not be reached. Try again in a minute.', 'blootrue-widgets-for-google-reviews' ) );
		}
		if ( 401 === $res['code'] ) {
			self::forget( true );
			return new WP_Error( 'blootrue_gr_revoked', __( 'This site was disconnected from BlooTrue.', 'blootrue-widgets-for-google-reviews' ) );
		}
		if ( 200 !== $res['code'] || ! isset( $res['body']['widgets'] ) || ! is_array( $res['body']['widgets'] ) ) {
			return new WP_Error( 'blootrue_gr_unreachable', __( 'BlooTrue could not be reached. Try again in a minute.', 'blootrue-widgets-for-google-reviews' ) );
		}
		$out = array();
		foreach ( $res['body']['widgets'] as $w ) {
			if ( ! is_array( $w ) ) {
				continue;
			}
			$id = isset( $w['id'] ) ? Blootrue_GR_Registry::sanitize_id( (string) $w['id'] ) : '';
			if ( '' === $id ) {
				continue;
			}
			$out[] = array(
				'id'     => $id,
				'type'   => isset( $w['type'] ) ? sanitize_key( (string) $w['type'] ) : '',
				'name'   => isset( $w['name'] ) ? sanitize_text_field( (string) $w['name'] ) : '',
				'source' => isset( $w['source'] ) ? sanitize_key( (string) $w['source'] ) : '',
				'style'  => isset( $w['style'] ) ? sanitize_key( (string) $w['style'] ) : '',
			);
		}
		// Keyed to the token, so a reconnect to another account never shows the old list.
		set_transient(
			self::WIDGETS_CACHE,
			array(
				'token'   => md5( (string) $conn['token'] ),
				'widgets' => $out,
			),
			MINUTE_IN_SECONDS
		);
		return $out;
	}

	/**
	 * Is this one of the account's Google reviews widgets?
	 *
	 * @param array<string,string> $w A row from account_widgets().
	 * @return bool
	 */
	public static function is_google( $w ) {
		return isset( $w['type'], $w['source'] ) && 'reviews' === $w['type'] && self::SOURCE === $w['source'];
	}

	/**
	 * Drop the token. The saved widget list is kept, so pages keep rendering.
	 *
	 * @param bool $revoked True when BlooTrue said the token was revoked.
	 */
	protected static function forget( $revoked = false ) {
		delete_option( self::OPTION );
		self::clear_caches();
		if ( $revoked ) {
			update_option( self::OPTION_REVOKED, '1', false );
		}
	}

	/**
	 * Forget both plugins' copies of the account's widget list.
	 */
	protected static function clear_caches() {
		delete_transient( self::WIDGETS_CACHE );
		delete_transient( self::MAIN_WIDGETS_CACHE );
		delete_transient( self::TRUSTPILOT_WIDGETS_CACHE );
		delete_transient( self::TRIPADVISOR_WIDGETS_CACHE );
	}

	/**
	 * Was the last connection revoked from BlooTrue's side?
	 *
	 * @return bool
	 */
	public static function was_revoked() {
		return '1' === get_option( self::OPTION_REVOKED, '0' );
	}

	/**
	 * Only admins, only with a valid nonce.
	 *
	 * @param string $nonce Nonce action.
	 */
	protected static function guard( $nonce ) {
		if ( ! current_user_can( Blootrue_GR_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'blootrue-widgets-for-google-reviews' ) );
		}
		check_admin_referer( $nonce );
	}

	/**
	 * Start connecting (the button posts; the create links are GET links with
	 * the same nonce). Off to BlooTrue with a one-time state.
	 */
	public static function handle_start() {
		self::guard( self::NONCE_START );
		$from     = isset( $_REQUEST['from'] ) ? sanitize_key( wp_unslash( $_REQUEST['from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked by guard() above.
		$campaign = in_array( $from, self::START_FROM, true ) ? 'connect_' . $from : 'connect';
		$state    = wp_generate_password( 32, false, false );
		update_user_meta(
			get_current_user_id(),
			self::STATE_META,
			array(
				'v'   => $state,
				'exp' => time() + 30 * MINUTE_IN_SECONDS,
			)
		);
		$return = wp_nonce_url( admin_url( 'admin-post.php?action=blootrue_gr_connect_return' ), self::NONCE_RETURN );
		$url    = add_query_arg(
			array_merge(
				self::utm( $campaign ),
				array(
					'site'   => rawurlencode( self::site() ),
					'return' => rawurlencode( html_entity_decode( $return, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) ),
					'state'  => $state,
				)
			),
			BLOOTRUE_GR_APP_ORIGIN . '/connect/wordpress'
		);
		add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allow_app_host' ) );
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Let wp_safe_redirect() leave for app.blootrue.com, and only there.
	 *
	 * @param array<int,string> $hosts Allowed hosts.
	 * @return array<int,string>
	 */
	public static function allow_app_host( $hosts ) {
		$host = wp_parse_url( BLOOTRUE_GR_APP_ORIGIN, PHP_URL_HOST );
		if ( $host ) {
			$hosts[] = $host;
		}
		return $hosts;
	}

	/**
	 * GET: back from BlooTrue with ?code&state (or ?error=access_denied).
	 */
	public static function handle_return() {
		self::guard( self::NONCE_RETURN );
		$uid   = get_current_user_id();
		$saved = get_user_meta( $uid, self::STATE_META, true );
		delete_user_meta( $uid, self::STATE_META );
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked in guard().
		if ( ! is_array( $saved ) || empty( $saved['v'] ) || (int) $saved['exp'] < time() || ! hash_equals( (string) $saved['v'], $state ) ) {
			wp_safe_redirect( Blootrue_GR_Admin::back_url( 'error', __( 'That connect attempt expired. Click Connect BlooTrue again.', 'blootrue-widgets-for-google-reviews' ) ) );
			exit;
		}
		if ( isset( $_GET['error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked in guard().
			wp_safe_redirect( Blootrue_GR_Admin::back_url( 'connect_cancelled' ) );
			exit;
		}
		$code = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked in guard().
		$res  = self::api(
			'POST',
			'/token',
			array(
				'code' => $code,
				'site' => self::site(),
			)
		);
		if ( is_wp_error( $res ) || 200 !== $res['code'] || empty( $res['body']['token'] ) ) {
			$msg = ( ! is_wp_error( $res ) && ! empty( $res['body']['message'] ) ) ? sanitize_text_field( (string) $res['body']['message'] ) : __( 'BlooTrue could not finish connecting. Try again.', 'blootrue-widgets-for-google-reviews' );
			wp_safe_redirect( Blootrue_GR_Admin::back_url( 'error', $msg ) );
			exit;
		}
		$account = isset( $res['body']['account'] ) && is_array( $res['body']['account'] ) ? $res['body']['account'] : array();
		update_option(
			self::OPTION,
			array(
				'token'     => sanitize_text_field( (string) $res['body']['token'] ),
				'name'      => isset( $account['name'] ) ? sanitize_text_field( (string) $account['name'] ) : '',
				'plan'      => isset( $account['plan'] ) ? sanitize_text_field( (string) $account['plan'] ) : '',
				'connected' => time(),
			),
			false
		);
		delete_option( self::OPTION_REVOKED );
		self::clear_caches();
		wp_safe_redirect( Blootrue_GR_Admin::back_url( 'connected' ) );
		exit;
	}

	/**
	 * POST: disconnect. Tells BlooTrue (best effort), then forgets the token.
	 */
	public static function handle_disconnect() {
		self::guard( self::NONCE_DROP );
		$conn = self::connection();
		if ( $conn ) {
			self::api( 'DELETE', '/me', null, (string) $conn['token'] );
		}
		self::forget();
		delete_option( self::OPTION_REVOKED );
		wp_safe_redirect( Blootrue_GR_Admin::back_url( 'disconnected' ) );
		exit;
	}

	/**
	 * POST: add one of the account's Google reviews widgets to this site's list.
	 * Only ids that are in the account's list right now can be added.
	 */
	public static function handle_pick() {
		self::guard( self::NONCE_PICK );
		$id      = isset( $_POST['blootrue_gr_id'] ) ? Blootrue_GR_Registry::sanitize_id( wp_unslash( $_POST['blootrue_gr_id'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- nonce checked in guard(); sanitize_id() keeps [A-Za-z0-9_-] only.
		$widgets = self::account_widgets();
		if ( is_wp_error( $widgets ) ) {
			wp_safe_redirect( Blootrue_GR_Admin::back_url( 'error', $widgets->get_error_message() ) );
			exit;
		}
		foreach ( $widgets as $w ) {
			if ( $w['id'] === $id && self::is_google( $w ) ) {
				Blootrue_GR_Registry::add(
					array(
						'id'       => $w['id'],
						'label'    => '' !== $w['name'] ? $w['name'] : __( 'Google reviews', 'blootrue-widgets-for-google-reviews' ),
						'noscript' => '',
					)
				);
				wp_safe_redirect( Blootrue_GR_Admin::back_url( 'added' ) );
				exit;
			}
		}
		wp_safe_redirect( Blootrue_GR_Admin::back_url( 'error', __( 'That Google reviews widget is not in your BlooTrue account any more.', 'blootrue-widgets-for-google-reviews' ) ) );
		exit;
	}
}
