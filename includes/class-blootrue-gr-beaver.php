<?php
/**
 * Beaver Builder: a native "Google Reviews" module in the Beaver Builder panel
 * (the free Beaver Builder Lite and the paid versions).
 *
 * Nothing loads unless Beaver Builder is active: the module class extends
 * Beaver Builder's own FLBuilderModule, so its file is required only when that
 * class is known to exist.
 *
 * Output is Blootrue_GR_Render::widget(), the same embed markup the block, the
 * shortcode, the classic widget and the Elementor element print.
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Blootrue_GR_Beaver
 */
class Blootrue_GR_Beaver {

	/**
	 * Hook into Beaver Builder. A no-op on sites without it.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the module.
	 */
	public static function register() {
		if ( ! class_exists( 'FLBuilder' ) || ! class_exists( 'FLBuilderModule' ) || ! method_exists( 'FLBuilder', 'register_module' ) ) {
			return;
		}
		require_once BLOOTRUE_GR_DIR . 'includes/beaver-builder/google-reviews/class-blootrue-gr-beaver-module.php';
	}

	/**
	 * Is Beaver Builder's editor rendering this?
	 *
	 * @return bool
	 */
	public static function in_editor() {
		return class_exists( 'FLBuilderModel' ) && method_exists( 'FLBuilderModel', 'is_builder_active' ) && FLBuilderModel::is_builder_active();
	}
}
