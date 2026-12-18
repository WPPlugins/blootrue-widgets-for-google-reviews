<?php
/**
 * Plugin Name:       BlooTrue Widgets for Google Reviews
 * Plugin URI:        https://www.blootrue.com/widgets/google?utm_source=wordpress-plugin-google&utm_medium=plugin&utm_campaign=plugin_uri
 * Description:       Show your Google reviews on your site in an animated widget: slider, grid, list or badge. Pick your widget from a list, no code to copy. Block, Elementor, Beaver Builder, shortcode and sidebar widget. Free plan.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            BlooTrue
 * Author URI:        https://www.blootrue.com/?utm_source=wordpress-plugin-google&utm_medium=plugin&utm_campaign=author_uri
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       blootrue-widgets-for-google-reviews
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BLOOTRUE_GR_VERSION', '1.1.0' );
define( 'BLOOTRUE_GR_FILE', __FILE__ );
define( 'BLOOTRUE_GR_DIR', plugin_dir_path( __FILE__ ) );
define( 'BLOOTRUE_GR_URL', plugin_dir_url( __FILE__ ) );

/*
 * The public embed contract. These are the addresses every BlooTrue embed
 * code already uses (the same ones the BlooTrue Reviews Widget plugin pins),
 * so this plugin prints exactly what a customer would paste by hand. The
 * blootrue_api_origin filter (shared with that plugin) points a staging
 * install at another API.
 */
if ( ! defined( 'BLOOTRUE_GR_API_ORIGIN' ) ) {
	define( 'BLOOTRUE_GR_API_ORIGIN', 'https://api.blootrue.com' );
}
if ( ! defined( 'BLOOTRUE_GR_SITE_ORIGIN' ) ) {
	define( 'BLOOTRUE_GR_SITE_ORIGIN', 'https://www.blootrue.com' );
}
if ( ! defined( 'BLOOTRUE_GR_APP_ORIGIN' ) ) {
	define( 'BLOOTRUE_GR_APP_ORIGIN', 'https://app.blootrue.com' );
}

require_once BLOOTRUE_GR_DIR . 'includes/class-blootrue-gr-registry.php';
require_once BLOOTRUE_GR_DIR . 'includes/class-blootrue-gr-render.php';
require_once BLOOTRUE_GR_DIR . 'includes/class-blootrue-gr-connect.php';
require_once BLOOTRUE_GR_DIR . 'includes/class-blootrue-gr-admin.php';
require_once BLOOTRUE_GR_DIR . 'includes/class-blootrue-gr-shortcode.php';
require_once BLOOTRUE_GR_DIR . 'includes/class-blootrue-gr-block.php';
require_once BLOOTRUE_GR_DIR . 'includes/class-blootrue-gr-legacy-widget.php';
require_once BLOOTRUE_GR_DIR . 'includes/class-blootrue-gr-elementor.php';
require_once BLOOTRUE_GR_DIR . 'includes/class-blootrue-gr-beaver.php';
require_once BLOOTRUE_GR_DIR . 'includes/class-blootrue-gr-review-notice.php';

/**
 * Boot the plugin.
 */
function blootrue_gr_init() {
	Blootrue_GR_Render::init();
	Blootrue_GR_Connect::init();
	Blootrue_GR_Admin::init();
	Blootrue_GR_Shortcode::init();
	Blootrue_GR_Block::init();
	Blootrue_GR_Elementor::init();
	Blootrue_GR_Beaver::init();
	Blootrue_GR_Review_Notice::init();
}
add_action( 'plugins_loaded', 'blootrue_gr_init' );

/**
 * BT-1023: a connected site tells its BlooTrue account when the plugin is
 * switched on or off (deleting it is reported by uninstall.php). Quiet while
 * the BlooTrue Reviews Widget plugin is active: see Blootrue_GR_Connect::report().
 */
function blootrue_gr_activated() {
	Blootrue_GR_Connect::report( 'activated' );
}
register_activation_hook( __FILE__, 'blootrue_gr_activated' );

/**
 * BT-1023: see blootrue_gr_activated().
 */
function blootrue_gr_deactivated() {
	Blootrue_GR_Connect::report( 'deactivated' );
}
register_deactivation_hook( __FILE__, 'blootrue_gr_deactivated' );

/**
 * The classic (Appearance > Widgets) widget.
 */
function blootrue_gr_register_legacy_widget() {
	register_widget( 'Blootrue_GR_Legacy_Widget' );
}
add_action( 'widgets_init', 'blootrue_gr_register_legacy_widget' );

/**
 * "Settings" link on the Plugins screen.
 *
 * @param string[] $links Existing action links.
 * @return string[]
 */
function blootrue_gr_action_links( $links ) {
	$settings = sprintf(
		'<a href="%s">%s</a>',
		esc_url( Blootrue_GR_Admin::page_url() ),
		esc_html__( 'Settings', 'blootrue-widgets-for-google-reviews' )
	);
	array_unshift( $links, $settings );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'blootrue_gr_action_links' );
