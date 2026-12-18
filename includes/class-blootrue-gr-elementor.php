<?php
/**
 * Elementor: a native "Google Reviews" element in the Elementor panel, so an
 * Elementor site picks its widget from a list instead of pasting a shortcode.
 *
 * Nothing here loads unless Elementor is active: the element class extends
 * Elementor's own base class, so its file is required only inside Elementor's
 * registration hook, where that class is known to exist.
 *
 * Output is Blootrue_GR_Render::widget(), the same embed markup the block, the
 * shortcode and the classic widget print.
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Blootrue_GR_Elementor
 */
class Blootrue_GR_Elementor {

	/**
	 * Hook into Elementor. A no-op on sites without it.
	 */
	public static function init() {
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register' ) );
		// The editor renders elements over AJAX, where nothing is enqueued, so
		// the loader is declared as the element's script (get_script_depends)
		// and registered here for Elementor to load in the preview and on pages.
		add_action( 'elementor/frontend/after_register_scripts', array( 'Blootrue_GR_Render', 'register_platform_script' ) );
	}

	/**
	 * Register the element.
	 *
	 * @param object $widgets_manager Elementor's widgets manager.
	 */
	public static function register( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) || ! is_object( $widgets_manager ) || ! method_exists( $widgets_manager, 'register' ) ) {
			return;
		}
		require_once BLOOTRUE_GR_DIR . 'includes/class-blootrue-gr-elementor-widget.php';
		$widgets_manager->register( new Blootrue_GR_Elementor_Widget() );
	}
}
