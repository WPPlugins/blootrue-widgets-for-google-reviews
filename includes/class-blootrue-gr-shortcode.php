<?php
/**
 * The shortcode.
 *
 *   [blootrue_google_reviews id="AbCdEf123456"]
 *   [blootrue_google_reviews id="AbCdEf123456" class="my-spacing"]
 *
 * Works in the classic editor, page builders, theme templates
 * (`echo do_shortcode( '[blootrue_google_reviews id="…"]' );`) and widget areas.
 * Its own name, so it never clashes with the BlooTrue Reviews Widget plugin's
 * [blootrue] shortcodes on a site that runs both.
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Blootrue_GR_Shortcode
 */
class Blootrue_GR_Shortcode {

	const TAG = 'blootrue_google_reviews';

	/**
	 * Register.
	 */
	public static function init() {
		add_shortcode( self::TAG, array( __CLASS__, 'render' ) );
	}

	/**
	 * [blootrue_google_reviews id class]
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => '',
				'class' => '',
			),
			$atts,
			self::TAG
		);
		$id   = Blootrue_GR_Registry::sanitize_id( $atts['id'] );
		if ( '' === $id ) {
			if ( current_user_can( 'edit_posts' ) ) {
				return '<p class="blootrue-embed blootrue-embed--missing"><em>'
					. esc_html__( 'Google Reviews: add the widget id, for example [blootrue_google_reviews id="AbCdEf123456"]. Find it under Settings, BlooTrue Google Reviews.', 'blootrue-widgets-for-google-reviews' )
					. '</em></p>';
			}
			return '';
		}
		return Blootrue_GR_Render::widget( $id, array( 'class' => $atts['class'] ) );
	}
}
