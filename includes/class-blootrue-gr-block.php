<?php
/**
 * The "Google Reviews" block (blootrue/google-reviews).
 *
 * Dynamic block: the editor stores only the widget id, the PHP render callback
 * prints the same markup the shortcode does, so the block, the shortcode, the
 * sidebar widget and the page-builder elements can never drift apart.
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Blootrue_GR_Block
 */
class Blootrue_GR_Block {

	const EDITOR_SCRIPT = 'blootrue-gr-reviews-editor';
	const EDITOR_STYLE  = 'blootrue-gr-reviews-editor-style';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'block_categories_all', array( __CLASS__, 'category' ), 10, 1 );
	}

	/**
	 * Register the editor assets and the block.
	 */
	public static function register() {
		wp_register_script(
			self::EDITOR_SCRIPT,
			BLOOTRUE_GR_URL . 'blocks/google-reviews/index.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ),
			BLOOTRUE_GR_VERSION,
			true
		);
		wp_register_style(
			self::EDITOR_STYLE,
			BLOOTRUE_GR_URL . 'blocks/google-reviews/editor.css',
			array(),
			BLOOTRUE_GR_VERSION
		);
		wp_localize_script( self::EDITOR_SCRIPT, 'BlooTrueGR', self::editor_data() );

		register_block_type(
			BLOOTRUE_GR_DIR . 'blocks/google-reviews',
			array(
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * What the editor needs to know: the saved widgets and a few URLs.
	 *
	 * @return array<string,mixed>
	 */
	public static function editor_data() {
		$widgets = array();
		foreach ( Blootrue_GR_Registry::all() as $row ) {
			$widgets[] = array(
				'id'    => $row['id'],
				'label' => $row['label'],
			);
		}
		return array(
			'widgets'     => $widgets,
			'settingsUrl' => Blootrue_GR_Admin::page_url(),
			// Not connected: the link connects (and signs up), then comes back.
			'createUrl'   => Blootrue_GR_Connect::create_or_connect_url( 'block' ),
			'apiOrigin'   => Blootrue_GR_Render::api_origin(),
			'iconUrl'     => BLOOTRUE_GR_URL . 'assets/icon.svg',
		);
	}

	/**
	 * Server-side render.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$id = isset( $attributes['widgetId'] ) ? Blootrue_GR_Registry::sanitize_id( $attributes['widgetId'] ) : '';
		if ( '' === $id ) {
			return '';
		}
		$align = isset( $attributes['align'] ) ? sanitize_html_class( 'align' . $attributes['align'] ) : '';
		return Blootrue_GR_Render::widget( $id, array( 'class' => $align ) );
	}

	/**
	 * A "BlooTrue" category so the block is easy to find. The BlooTrue Reviews
	 * Widget plugin adds the same one; whichever runs first wins, once.
	 *
	 * @param array $categories Existing categories.
	 * @return array
	 */
	public static function category( $categories ) {
		foreach ( $categories as $category ) {
			if ( isset( $category['slug'] ) && 'blootrue' === $category['slug'] ) {
				return $categories;
			}
		}
		array_unshift(
			$categories,
			array(
				'slug'  => 'blootrue',
				'title' => __( 'BlooTrue', 'blootrue-widgets-for-google-reviews' ),
			)
		);
		return $categories;
	}
}
