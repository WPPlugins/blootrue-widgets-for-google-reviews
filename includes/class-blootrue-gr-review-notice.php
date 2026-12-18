<?php
/**
 * The review notice (BT-820, ported from the BlooTrue Reviews Widget plugin
 * 1.3.2): one dismissible note asking for a WordPress.org review of this
 * plugin, 2 days after one of its widgets first went live on this site. Not
 * shown while the main plugin is active (it asks for its own).
 *
 * Shown only when all of these hold:
 *   - the site is connected to a BlooTrue account;
 *   - a BlooTrue widget has been seen on a live page (block, shortcode,
 *     Elementor element, Beaver module or sidebar widget all render through
 *     Blootrue_GR_Render::widget(), which records the first time it runs on a
 *     public front-end view in the site option blootrue_first_widget_at);
 *   - 2 days have passed since then (14 until Mike's 11 Nov 2026 call: ask
 *     inside the premium week, before the day-5 email);
 *   - the user can manage_options;
 *   - the screen is the Dashboard, Plugins or our settings page.
 *
 * WordPress.org guidelines: dismissible (the X and every button close it), no
 * reward, no star picker, the same notice for everyone who qualifies. The X
 * and "Maybe later" snooze it 2 days, once (30 until 11 Nov 2026); any close of the second showing
 * is final, so it never shows a third time. State is one site option, so one
 * admin closing it closes it for the site. Closing works by nonce-checked
 * AJAX and, without JavaScript, by nonce links through admin-post.php.
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Blootrue_GR_Review_Notice
 */
class Blootrue_GR_Review_Notice {

	const OPTION     = 'blootrue_gr_review_notice';
	const FIRST_SEEN = 'blootrue_gr_first_widget_at';
	const NONCE      = 'blootrue_gr_review_notice';
	const ACTION     = 'blootrue_gr_review_notice';
	const DELAY      = 2 * DAY_IN_SECONDS;
	const SNOOZE     = 2 * DAY_IN_SECONDS;
	const REVIEW_URL = 'https://wordpress.org/support/plugin/blootrue-widgets-for-google-reviews/reviews/#new-post';
	const SCREENS    = array( 'dashboard', 'plugins', 'settings_page_blootrue-google-reviews' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'render' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_' . self::ACTION, array( __CLASS__, 'handle_ajax' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_link' ) );
	}

	/**
	 * Now, filterable so the checks can move the clock.
	 *
	 * @return int
	 */
	public static function now() {
		return (int) apply_filters( 'blootrue_gr_review_notice_now', time() );
	}

	/**
	 * The stored state, with every key present.
	 *
	 * @return array{shown_at:int,snoozed_until:int,done:bool}
	 */
	public static function state() {
		$s = get_option( self::OPTION, array() );
		$s = is_array( $s ) ? $s : array();
		return array(
			'shown_at'      => isset( $s['shown_at'] ) ? (int) $s['shown_at'] : 0,
			'snoozed_until' => isset( $s['snoozed_until'] ) ? (int) $s['snoozed_until'] : 0,
			'done'          => ! empty( $s['done'] ),
		);
	}

	/**
	 * Save the state. Not autoloaded on the front end's behalf: only admin
	 * screens read it.
	 *
	 * @param array $s State.
	 */
	protected static function save( array $s ) {
		update_option( self::OPTION, $s, false );
	}

	/**
	 * Called by Blootrue_GR_Render::widget(): remember the first time a widget is
	 * drawn on a live page. Editor previews, post previews, the Customizer,
	 * REST and admin requests, and pages that are not published do not count.
	 */
	public static function note_widget_seen() {
		if ( get_option( self::FIRST_SEEN ) ) {
			return;
		}
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		if ( is_preview() || is_customize_preview() || is_feed() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only: is this the Elementor or Beaver Builder editor preview?
		if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['fl_builder'] ) ) {
			return;
		}
		if ( is_singular() && 'publish' !== get_post_status( get_queried_object_id() ) ) {
			return;
		}
		add_option( self::FIRST_SEEN, self::now(), '', true );
	}

	/**
	 * Should the notice show on this request? Everything but the screen.
	 *
	 * @return bool
	 */
	public static function due() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		if ( ! Blootrue_GR_Connect::connection() ) {
			return false;
		}
		// One notice per site: with the BlooTrue Reviews Widget plugin active,
		// that plugin asks (for its own listing) and this one stays quiet.
		if ( Blootrue_GR_Connect::main_plugin_active() ) {
			return false;
		}
		$first = (int) get_option( self::FIRST_SEEN, 0 );
		if ( $first <= 0 || self::now() - $first < self::DELAY ) {
			return false;
		}
		$s = self::state();
		if ( $s['done'] ) {
			return false;
		}
		return $s['snoozed_until'] <= self::now();
	}

	/**
	 * Is this one of the three screens it may show on?
	 *
	 * @return bool
	 */
	protected static function on_our_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && in_array( $screen->id, self::SCREENS, true );
	}

	/**
	 * A nonce link through admin-post.php for one choice.
	 *
	 * @param string $choice later | never | review.
	 * @return string
	 */
	public static function choice_url( $choice ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'choice' => $choice,
				),
				admin_url( 'admin-post.php' )
			),
			self::NONCE
		);
	}

	/**
	 * The script that closes it without a page load. Only where it shows.
	 */
	public static function assets() {
		if ( ! self::on_our_screen() || ! self::due() ) {
			return;
		}
		wp_enqueue_script( 'blootrue-gr-review-notice', BLOOTRUE_GR_URL . 'assets/review-notice.js', array(), BLOOTRUE_GR_VERSION, true );
		wp_localize_script(
			'blootrue-gr-review-notice',
			'blootrueGRReviewNotice',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => self::ACTION,
				'nonce'   => wp_create_nonce( self::NONCE ),
			)
		);
	}

	/**
	 * The notice.
	 */
	public static function render() {
		if ( ! self::on_our_screen() || ! self::due() ) {
			return;
		}
		$s = self::state();
		if ( 0 === $s['shown_at'] ) {
			$s['shown_at'] = self::now();
			self::save( $s );
		}
		?>
		<div class="notice notice-info is-dismissible blootrue-gr-review-notice">
			<p><?php esc_html_e( 'Enjoying BlooTrue? A short review on WordPress.org helps other site owners find us.', 'blootrue-widgets-for-google-reviews' ); ?></p>
			<p>
				<a class="button button-primary" data-choice="review" href="<?php echo esc_url( self::choice_url( 'review' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'blootrue-widgets-for-google-reviews' ); ?></a>
				<a class="button" data-choice="later" href="<?php echo esc_url( self::choice_url( 'later' ) ); ?>"><?php esc_html_e( 'Maybe later', 'blootrue-widgets-for-google-reviews' ); ?></a>
				<a class="button-link" style="margin-left:6px" data-choice="never" href="<?php echo esc_url( self::choice_url( 'never' ) ); ?>"><?php esc_html_e( "Don't ask again", 'blootrue-widgets-for-google-reviews' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Apply a choice. "later" (also the X) snoozes the first showing for 2
	 * days; on the second showing it is final like the others.
	 *
	 * @param string $choice later | never | review.
	 * @return bool False for an unknown choice.
	 */
	public static function apply( $choice ) {
		if ( ! in_array( $choice, array( 'later', 'never', 'review' ), true ) ) {
			return false;
		}
		$s = self::state();
		if ( 'later' === $choice && 0 === $s['snoozed_until'] ) {
			$s['snoozed_until'] = self::now() + self::SNOOZE;
		} else {
			$s['done'] = true;
		}
		self::save( $s );
		return true;
	}

	/**
	 * The choice from a request, sanitised.
	 *
	 * @return string
	 */
	protected static function requested_choice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- both callers verify the nonce first.
		return isset( $_REQUEST['choice'] ) ? sanitize_key( wp_unslash( $_REQUEST['choice'] ) ) : '';
	}

	/**
	 * AJAX close (the X and every button, with JavaScript).
	 */
	public static function handle_ajax() {
		check_ajax_referer( self::NONCE, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		if ( ! self::apply( self::requested_choice() ) ) {
			wp_send_json_error( null, 400 );
		}
		wp_send_json_success();
	}

	/**
	 * Close without JavaScript. "Leave a review" goes on to WordPress.org;
	 * the others go back to the screen they came from.
	 */
	public static function handle_link() {
		check_admin_referer( self::NONCE );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'blootrue-widgets-for-google-reviews' ), '', array( 'response' => 403 ) );
		}
		$choice = self::requested_choice();
		self::apply( $choice );
		if ( 'review' === $choice ) {
			add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allow_wporg' ) );
			wp_safe_redirect( self::REVIEW_URL );
			exit;
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	/**
	 * Lets wp_safe_redirect() go to the review form.
	 *
	 * @param string[] $hosts Allowed hosts.
	 * @return string[]
	 */
	public static function allow_wporg( $hosts ) {
		$hosts[] = 'wordpress.org';
		return $hosts;
	}
}
