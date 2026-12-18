<?php
/**
 * Settings → BlooTrue Google Reviews.
 *
 * One job: get Google reviews widgets into a saved list the site places by
 * name (block, shortcode, sidebar, page builders). Two ways in:
 *   - Connect BlooTrue (class-blootrue-gr-connect.php): sign in once and pick
 *     the account's Google reviews widgets. No code to copy.
 *   - Paste the embed code from the BlooTrue dashboard, kept as the fallback.
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Blootrue_GR_Admin
 */
class Blootrue_GR_Admin {

	const PAGE       = 'blootrue-google-reviews';
	const CAP        = 'manage_options';
	const NONCE_ADD  = 'blootrue_gr_add_widget';
	const NONCE_DROP = 'blootrue_gr_remove_widget';
	const NONCE_SAVE = 'blootrue_gr_save_settings';

	/** The all-platforms plugin, for widgets this one does not place. */
	const MAIN_PLUGIN_PAGE = 'https://wordpress.org/plugins/blootrue-reviews-widget/';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_blootrue_gr_add_widget', array( __CLASS__, 'handle_add' ) );
		add_action( 'admin_post_blootrue_gr_remove_widget', array( __CLASS__, 'handle_remove' ) );
		add_action( 'admin_post_blootrue_gr_save_settings', array( __CLASS__, 'handle_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Menu entry.
	 */
	public static function menu() {
		add_options_page(
			__( 'BlooTrue Widgets for Google Reviews', 'blootrue-widgets-for-google-reviews' ),
			__( 'BlooTrue Google Reviews', 'blootrue-widgets-for-google-reviews' ),
			self::CAP,
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * Admin assets on our page and on the classic widget screens.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function assets( $hook ) {
		$ours = array( 'settings_page_' . self::PAGE, 'widgets.php', 'customize.php' );
		if ( ! in_array( $hook, $ours, true ) ) {
			return;
		}
		wp_enqueue_script( 'blootrue-gr-admin', BLOOTRUE_GR_URL . 'assets/admin.js', array(), BLOOTRUE_GR_VERSION, true );
		if ( 'settings_page_' . self::PAGE === $hook ) {
			wp_enqueue_style( 'blootrue-gr-admin', BLOOTRUE_GR_URL . 'assets/admin.css', array(), BLOOTRUE_GR_VERSION );
		}
	}

	/**
	 * Where to send the user back to, with a notice code.
	 *
	 * @param string $notice Notice key.
	 * @param string $extra  Optional extra query value (error text).
	 * @return string
	 */
	public static function back_url( $notice, $extra = '' ) {
		$url = add_query_arg(
			array(
				'page'               => self::PAGE,
				'blootrue_gr_notice' => $notice,
			),
			admin_url( 'options-general.php' )
		);
		if ( '' !== $extra ) {
			$url = add_query_arg( 'blootrue_gr_msg', rawurlencode( $extra ), $url );
		}
		return $url;
	}

	/**
	 * This settings page, absolute.
	 *
	 * @return string
	 */
	public static function page_url() {
		return add_query_arg( 'page', self::PAGE, admin_url( 'options-general.php' ) );
	}

	/**
	 * The shortcode for a saved widget.
	 *
	 * @param string $id Embed id.
	 * @return string
	 */
	public static function shortcode_for( $id ) {
		return '[' . Blootrue_GR_Shortcode::TAG . ' id="' . Blootrue_GR_Registry::sanitize_id( $id ) . '"]';
	}

	/**
	 * The connect card: connect, or pick from the account's Google reviews widgets.
	 *
	 * @param array<int,array<string,mixed>> $saved Saved widgets.
	 */
	protected static function connect_card( $saved ) {
		$conn     = Blootrue_GR_Connect::connection();
		$saved_id = wp_list_pluck( $saved, 'id' );
		$account  = null;
		if ( $conn ) {
			// Ask first: a revoked token turns this card back into "Connect".
			$account = Blootrue_GR_Connect::account_widgets();
			if ( is_wp_error( $account ) && 'blootrue_gr_revoked' === $account->get_error_code() ) {
				$conn = null;
			}
		}
		$main_active = Blootrue_GR_Connect::main_plugin_active();
		?>
		<div class="btgr-card btgr-card--connect">
			<?php if ( ! $conn ) : ?>
				<h2><?php esc_html_e( 'Show your Google reviews in three steps', 'blootrue-widgets-for-google-reviews' ); ?></h2>
				<?php if ( Blootrue_GR_Connect::was_revoked() ) : ?>
					<p class="btgr-warn"><?php esc_html_e( 'This site was disconnected from BlooTrue. Widgets already on your pages keep working. Connect again to add more.', 'blootrue-widgets-for-google-reviews' ); ?></p>
				<?php endif; ?>
				<ol class="btgr-intro">
					<li><strong><?php esc_html_e( 'Connect BlooTrue.', 'blootrue-widgets-for-google-reviews' ); ?></strong> <?php esc_html_e( 'Sign in, or create a free account in the same step.', 'blootrue-widgets-for-google-reviews' ); ?></li>
					<li><strong><?php esc_html_e( 'Pick your Google reviews widget.', 'blootrue-widgets-for-google-reviews' ); ?></strong> <?php esc_html_e( 'No widget yet? Find your business on Google, choose a style and publish. It takes about a minute.', 'blootrue-widgets-for-google-reviews' ); ?></li>
					<li><strong><?php esc_html_e( 'Place it.', 'blootrue-widgets-for-google-reviews' ); ?></strong> <?php esc_html_e( 'Add the Google Reviews block, element or shortcode to any page.', 'blootrue-widgets-for-google-reviews' ); ?></li>
				</ol>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="blootrue_gr_connect_start">
					<?php wp_nonce_field( Blootrue_GR_Connect::NONCE_START ); ?>
					<?php submit_button( __( 'Connect BlooTrue', 'blootrue-widgets-for-google-reviews' ), 'primary large', 'submit', false ); ?>
				</form>
				<?php if ( $main_active ) : ?>
					<p class="description btgr-shared"><?php esc_html_e( 'One connection serves both BlooTrue plugins on this site.', 'blootrue-widgets-for-google-reviews' ); ?></p>
				<?php endif; ?>
			<?php else : ?>
				<?php
				$google = array();
				$others = 0;
				if ( is_array( $account ) ) {
					foreach ( $account as $w ) {
						if ( Blootrue_GR_Connect::is_google( $w ) ) {
							$google[] = $w;
						} else {
							++$others;
						}
					}
				}
				?>
				<div class="btgr-connect__head">
					<h2><?php esc_html_e( 'Your Google reviews widgets', 'blootrue-widgets-for-google-reviews' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="blootrue_gr_disconnect">
						<?php wp_nonce_field( Blootrue_GR_Connect::NONCE_DROP ); ?>
						<button type="submit" class="button-link"><?php esc_html_e( 'Disconnect', 'blootrue-widgets-for-google-reviews' ); ?></button>
					</form>
				</div>
				<p class="description">
					<?php
					printf(
						/* translators: 1: BlooTrue account name, 2: plan name */
						esc_html__( 'Connected to %1$s (%2$s plan).', 'blootrue-widgets-for-google-reviews' ),
						'<strong>' . esc_html( (string) $conn['name'] ) . '</strong>',
						esc_html( (string) $conn['plan'] )
					);
					if ( $main_active ) {
						echo ' ' . esc_html__( 'The BlooTrue Reviews Widget plugin on this site uses the same connection.', 'blootrue-widgets-for-google-reviews' );
					}
					?>
				</p>
				<?php if ( is_wp_error( $account ) ) : ?>
					<p class="btgr-warn"><?php echo esc_html( $account->get_error_message() ); ?></p>
				<?php elseif ( ! $google ) : ?>
					<p class="btgr-empty"><?php esc_html_e( 'No Google reviews widget in your account yet. Create one: find your business on Google, choose a style and publish. Then come back here and add it.', 'blootrue-widgets-for-google-reviews' ); ?></p>
				<?php else : ?>
					<ul class="btgr-pick">
						<?php foreach ( $google as $w ) : ?>
							<li class="btgr-pick__row">
								<span class="btgr-pick__thumb" aria-hidden="true">&#9733;</span>
								<span class="btgr-pick__text">
									<strong><?php echo esc_html( '' !== $w['name'] ? $w['name'] : $w['id'] ); ?></strong>
									<span class="btgr-pick__meta"><?php echo esc_html( implode( ' · ', array_filter( array( __( 'Google reviews', 'blootrue-widgets-for-google-reviews' ), ucfirst( str_replace( '-', ' ', $w['style'] ) ) ) ) ) ); ?></span>
								</span>
								<a class="btgr-pick__preview" href="<?php echo esc_url( Blootrue_GR_Render::reviews_render_url( $w['id'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview', 'blootrue-widgets-for-google-reviews' ); ?></a>
								<?php if ( in_array( $w['id'], $saved_id, true ) ) : ?>
									<span class="btgr-pick__added"><?php esc_html_e( 'Added', 'blootrue-widgets-for-google-reviews' ); ?></span>
								<?php else : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="blootrue_gr_pick_widget">
										<input type="hidden" name="blootrue_gr_id" value="<?php echo esc_attr( $w['id'] ); ?>">
										<?php wp_nonce_field( Blootrue_GR_Connect::NONCE_PICK ); ?>
										<button type="submit" class="button button-primary"><?php esc_html_e( 'Add to this site', 'blootrue-widgets-for-google-reviews' ); ?></button>
									</form>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<p class="btgr-create">
					<a class="button <?php echo esc_attr( $google ? '' : 'button-primary' ); ?>" href="<?php echo esc_url( Blootrue_GR_Connect::create_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Create a Google reviews widget', 'blootrue-widgets-for-google-reviews' ); ?></a>
					<span class="description"><?php esc_html_e( 'Opens BlooTrue. Once it is published, reload this page and it is in the list.', 'blootrue-widgets-for-google-reviews' ); ?></span>
				</p>
				<?php if ( $others > 0 ) : ?>
					<p class="description btgr-others">
						<?php
						printf(
							/* translators: %d: number of widgets */
							esc_html( _n( 'Your account also has %d widget that is not a Google reviews widget.', 'Your account also has %d widgets that are not Google reviews widgets.', $others, 'blootrue-widgets-for-google-reviews' ) ),
							(int) $others
						);
						echo ' ';
						if ( $main_active ) {
							esc_html_e( 'Place those from Settings, BlooTrue Widgets.', 'blootrue-widgets-for-google-reviews' );
						} else {
							printf(
								/* translators: 1: opening link tag, 2: closing link tag */
								esc_html__( 'The free %1$sBlooTrue Reviews Widget%2$s plugin places those.', 'blootrue-widgets-for-google-reviews' ),
								'<a href="' . esc_url( self::MAIN_PLUGIN_PAGE ) . '" target="_blank" rel="noopener">',
								'</a>'
							);
						}
						?>
					</p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * POST: add a widget from a pasted embed code or id.
	 */
	public static function handle_add() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'blootrue-widgets-for-google-reviews' ) );
		}
		check_admin_referer( self::NONCE_ADD );

		$code  = isset( $_POST['blootrue_gr_embed_code'] ) ? wp_unslash( $_POST['blootrue_gr_embed_code'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- parsed and sanitized by the registry.
		$label = isset( $_POST['blootrue_gr_label'] ) ? sanitize_text_field( wp_unslash( $_POST['blootrue_gr_label'] ) ) : '';

		$parsed = Blootrue_GR_Registry::parse_embed_code( $code );
		if ( is_wp_error( $parsed ) ) {
			wp_safe_redirect( self::back_url( 'error', $parsed->get_error_message() ) );
			exit;
		}
		if ( '' === $label ) {
			/* translators: %s: widget id */
			$label = sprintf( __( 'Google reviews %s', 'blootrue-widgets-for-google-reviews' ), $parsed['id'] );
		}
		Blootrue_GR_Registry::add(
			array(
				'id'       => $parsed['id'],
				'label'    => $label,
				'noscript' => $parsed['noscript'],
			)
		);
		wp_safe_redirect( self::back_url( 'added' ) );
		exit;
	}

	/**
	 * POST: forget a widget (the widget itself stays in BlooTrue).
	 */
	public static function handle_remove() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'blootrue-widgets-for-google-reviews' ) );
		}
		check_admin_referer( self::NONCE_DROP );
		$id = isset( $_POST['blootrue_gr_id'] ) ? Blootrue_GR_Registry::sanitize_id( wp_unslash( $_POST['blootrue_gr_id'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_id() keeps [A-Za-z0-9_-] only.
		if ( '' !== $id ) {
			Blootrue_GR_Registry::remove( $id );
		}
		wp_safe_redirect( self::back_url( 'removed' ) );
		exit;
	}

	/**
	 * POST: save the plugin settings. Today that is one checkbox, the optional
	 * credit link, which wordpress.org guideline 10 requires to be opt-in.
	 */
	public static function handle_settings() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'blootrue-widgets-for-google-reviews' ) );
		}
		check_admin_referer( self::NONCE_SAVE );

		// A checkbox: present and "1" = on. Absent (unticked) or anything else = off.
		$on = isset( $_POST['blootrue_gr_show_credit'] ) && '1' === sanitize_key( wp_unslash( $_POST['blootrue_gr_show_credit'] ) );
		update_option( Blootrue_GR_Render::OPTION_CREDIT, $on ? '1' : '0', true );

		wp_safe_redirect( self::back_url( 'saved' ) );
		exit;
	}

	/**
	 * The page.
	 */
	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$widgets = Blootrue_GR_Registry::all();
		$notice  = isset( $_GET['blootrue_gr_notice'] ) ? sanitize_key( wp_unslash( $_GET['blootrue_gr_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice key.
		// Sanitize FIRST, then decode, then sanitize the decoded result: %3Cscript%3E
		// survives a single sanitize_text_field() because it is not markup until it
		// is decoded.
		$msg_raw = isset( $_GET['blootrue_gr_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['blootrue_gr_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice text.
		$msg     = sanitize_text_field( rawurldecode( $msg_raw ) );
		$app     = BLOOTRUE_GR_APP_ORIGIN . '/widgets?utm_source=wordpress-plugin-google&utm_medium=plugin&utm_campaign=settings';
		?>
		<div class="wrap btgr-admin">
			<h1 class="btgr-admin__title">
				<img src="<?php echo esc_url( BLOOTRUE_GR_URL . 'assets/icon.svg' ); ?>" alt="" width="28" height="28">
				<?php esc_html_e( 'BlooTrue Widgets for Google Reviews', 'blootrue-widgets-for-google-reviews' ); ?>
			</h1>

			<?php if ( 'added' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Widget saved. Add it to any page with the Google Reviews block, the shortcode below, or Appearance → Widgets.', 'blootrue-widgets-for-google-reviews' ); ?></p></div>
			<?php elseif ( 'removed' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Widget removed from this list. It still exists in your BlooTrue account.', 'blootrue-widgets-for-google-reviews' ); ?></p></div>
			<?php elseif ( 'connected' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Connected to BlooTrue. Add your Google reviews widget below.', 'blootrue-widgets-for-google-reviews' ); ?></p></div>
			<?php elseif ( 'disconnected' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Disconnected. Widgets already on your pages keep working.', 'blootrue-widgets-for-google-reviews' ); ?></p></div>
			<?php elseif ( 'connect_cancelled' === $notice ) : ?>
				<div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'Connecting was cancelled. Nothing changed.', 'blootrue-widgets-for-google-reviews' ); ?></p></div>
			<?php elseif ( 'saved' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'blootrue-widgets-for-google-reviews' ); ?></p></div>
			<?php elseif ( 'error' === $notice ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html( $msg ? $msg : __( 'Could not save that widget.', 'blootrue-widgets-for-google-reviews' ) ); ?></p></div>
			<?php endif; ?>

			<div class="btgr-admin__grid">
				<div class="btgr-admin__main">
					<?php self::connect_card( $widgets ); ?>

					<details class="btgr-card btgr-paste"<?php echo ( 'error' === $notice && ! Blootrue_GR_Connect::connection() ) ? ' open' : ''; ?>>
						<summary><strong><?php esc_html_e( 'Or paste an embed code', 'blootrue-widgets-for-google-reviews' ); ?></strong></summary>
						<p class="description">
							<?php
							printf(
								/* translators: 1: opening link tag to the BlooTrue app, 2: closing link tag */
								esc_html__( 'In %1$sBlooTrue%2$s open your Google reviews widget, click Embed and copy the code. Paste it here once; after that you place it by name.', 'blootrue-widgets-for-google-reviews' ),
								'<a href="' . esc_url( $app ) . '" target="_blank" rel="noopener">',
								'</a>'
							);
							?>
						</p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="blootrue_gr_add_widget">
							<?php wp_nonce_field( self::NONCE_ADD ); ?>
							<p>
								<label for="blootrue_gr_embed_code"><strong><?php esc_html_e( 'Embed code (or just the widget id)', 'blootrue-widgets-for-google-reviews' ); ?></strong></label>
								<textarea id="blootrue_gr_embed_code" name="blootrue_gr_embed_code" class="large-text code" rows="4" required placeholder="&lt;div class=&quot;blootrue-widget-0iSLdN37yMfk&quot;&gt; ... &lt;script src=&quot;https://api.blootrue.com/api/widgets/platform.js&quot; async&gt;&lt;/script&gt;"></textarea>
							</p>
							<p>
								<label for="blootrue_gr_label"><strong><?php esc_html_e( 'Name (optional)', 'blootrue-widgets-for-google-reviews' ); ?></strong></label><br>
								<input type="text" id="blootrue_gr_label" name="blootrue_gr_label" class="regular-text" placeholder="<?php esc_attr_e( 'Google reviews, homepage', 'blootrue-widgets-for-google-reviews' ); ?>">
							</p>
							<?php submit_button( __( 'Save widget', 'blootrue-widgets-for-google-reviews' ), 'secondary', 'submit', false ); ?>
						</form>
					</details>

					<div class="btgr-card">
						<h2><?php esc_html_e( 'Google reviews widgets on this site', 'blootrue-widgets-for-google-reviews' ); ?></h2>
						<?php if ( ! $widgets ) : ?>
							<p><?php esc_html_e( 'None yet. Add one above, then place it with the Google Reviews block, the shortcode or Appearance → Widgets.', 'blootrue-widgets-for-google-reviews' ); ?></p>
						<?php else : ?>
							<table class="widefat striped btgr-table">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Name', 'blootrue-widgets-for-google-reviews' ); ?></th>
										<th><?php esc_html_e( 'Shortcode', 'blootrue-widgets-for-google-reviews' ); ?></th>
										<th></th>
									</tr>
								</thead>
								<tbody>
								<?php foreach ( $widgets as $row ) : ?>
									<?php $shortcode = self::shortcode_for( $row['id'] ); ?>
									<tr>
										<td>
											<strong><?php echo esc_html( $row['label'] ? $row['label'] : $row['id'] ); ?></strong>
											<br><code class="btgr-id"><?php echo esc_html( $row['id'] ); ?></code>
										</td>
										<td>
											<code><?php echo esc_html( $shortcode ); ?></code>
											<button type="button" class="button button-small btgr-copy" data-copy="<?php echo esc_attr( $shortcode ); ?>" data-copied="<?php esc_attr_e( 'Copied', 'blootrue-widgets-for-google-reviews' ); ?>"><?php esc_html_e( 'Copy', 'blootrue-widgets-for-google-reviews' ); ?></button>
										</td>
										<td class="btgr-table__actions">
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
												<input type="hidden" name="action" value="blootrue_gr_remove_widget">
												<input type="hidden" name="blootrue_gr_id" value="<?php echo esc_attr( $row['id'] ); ?>">
												<?php wp_nonce_field( self::NONCE_DROP ); ?>
												<button type="submit" class="button-link-delete"><?php esc_html_e( 'Remove', 'blootrue-widgets-for-google-reviews' ); ?></button>
											</form>
										</td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					</div>

					<div class="btgr-card">
						<h2><?php esc_html_e( 'Credit link (optional)', 'blootrue-widgets-for-google-reviews' ); ?></h2>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="blootrue_gr_save_settings">
							<?php wp_nonce_field( self::NONCE_SAVE ); ?>
							<p>
								<label for="blootrue_gr_show_credit">
									<input type="checkbox" id="blootrue_gr_show_credit" name="blootrue_gr_show_credit" value="1" <?php checked( Blootrue_GR_Render::show_credit() ); ?>>
									<?php esc_html_e( 'Show a “Powered by BlooTrue” link on pages that have a widget', 'blootrue-widgets-for-google-reviews' ); ?>
								</label>
							</p>
							<p class="description"><?php esc_html_e( 'Off by default. When it is on, the plugin adds one link to blootrue.com to the HTML of each widget. The link sits inside a noscript tag, so visitors only see it if JavaScript is turned off in their browser, and it is marked nofollow.', 'blootrue-widgets-for-google-reviews' ); ?></p>
							<p class="description"><?php esc_html_e( 'This setting does not change the widget itself. A free BlooTrue widget shows a small BlooTrue badge inside the widget. That badge comes from your BlooTrue plan, and a paid plan removes it.', 'blootrue-widgets-for-google-reviews' ); ?></p>
							<?php submit_button( __( 'Save settings', 'blootrue-widgets-for-google-reviews' ), 'secondary', 'submit', false ); ?>
						</form>
					</div>
				</div>

				<div class="btgr-admin__side">
					<div class="btgr-card">
						<h2><?php esc_html_e( 'Where to put it', 'blootrue-widgets-for-google-reviews' ); ?></h2>
						<ol class="btgr-steps">
							<li><strong><?php esc_html_e( 'Block editor:', 'blootrue-widgets-for-google-reviews' ); ?></strong> <?php esc_html_e( 'add the “Google Reviews” block and pick your widget.', 'blootrue-widgets-for-google-reviews' ); ?></li>
							<li><strong><?php esc_html_e( 'Elementor and Beaver Builder:', 'blootrue-widgets-for-google-reviews' ); ?></strong> <?php esc_html_e( 'drag in the “Google Reviews” element.', 'blootrue-widgets-for-google-reviews' ); ?></li>
							<li><strong><?php esc_html_e( 'Shortcode:', 'blootrue-widgets-for-google-reviews' ); ?></strong> <?php esc_html_e( 'paste it into any page, post, Divi / WPBakery / Bricks text element, or a theme template.', 'blootrue-widgets-for-google-reviews' ); ?></li>
							<li><strong><?php esc_html_e( 'Sidebar or footer:', 'blootrue-widgets-for-google-reviews' ); ?></strong> <?php esc_html_e( 'Appearance → Widgets → “Google Reviews (BlooTrue)”.', 'blootrue-widgets-for-google-reviews' ); ?></li>
						</ol>
					</div>
					<div class="btgr-card">
						<h2><?php esc_html_e( 'Good to know', 'blootrue-widgets-for-google-reviews' ); ?></h2>
						<ul class="btgr-steps">
							<li><?php esc_html_e( 'The reviews come from your Google Business Profile, the listing your customers review on Google Maps. Each one links back to Google.', 'blootrue-widgets-for-google-reviews' ); ?></li>
							<li><?php esc_html_e( 'Unlimited views on every plan, including Free.', 'blootrue-widgets-for-google-reviews' ); ?></li>
							<li><?php esc_html_e( 'Free widgets show the latest 10 reviews from the day they are created. New reviews sync every day on Starter.', 'blootrue-widgets-for-google-reviews' ); ?></li>
							<li><?php esc_html_e( 'Design changes made in BlooTrue show up on your site automatically. No re-paste.', 'blootrue-widgets-for-google-reviews' ); ?></li>
						</ul>
						<?php if ( Blootrue_GR_Connect::connection() ) : ?>
							<p><a class="button" href="<?php echo esc_url( Blootrue_GR_Connect::create_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Create a free Google reviews widget', 'blootrue-widgets-for-google-reviews' ); ?></a></p>
						<?php else : ?>
							<p><a class="button" href="<?php echo esc_url( Blootrue_GR_Connect::start_url( 'create' ) ); ?>"><?php esc_html_e( 'Create a free Google reviews widget', 'blootrue-widgets-for-google-reviews' ); ?></a></p>
						<?php endif; ?>
					</div>
					<div class="btgr-card btgr-card--muted">
						<p><?php esc_html_e( 'Need help? Email info@blootrue.com. We answer fast.', 'blootrue-widgets-for-google-reviews' ); ?></p>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
