<?php
/**
 * Beaver Builder module output: the embed markup (Blootrue_GR_Render::widget()).
 *
 * @package BlooTrueGoogleReviews
 *
 * @var object $settings Module settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$blootrue_gr_id = ! empty( $settings->widget ) ? $settings->widget : ( isset( $settings->widget_id ) ? $settings->widget_id : '' );
$blootrue_gr_id = Blootrue_GR_Registry::sanitize_id( $blootrue_gr_id );

if ( '' === $blootrue_gr_id ) {
	if ( Blootrue_GR_Beaver::in_editor() ) {
		echo '<div style="padding:16px;border:1px dashed #8a8a8a;border-radius:8px;text-align:center;color:#616161;font:14px/1.5 sans-serif">' . esc_html__( 'Choose your Google reviews widget in the module settings.', 'blootrue-widgets-for-google-reviews' ) . '</div>';
	}
	return;
}

echo Blootrue_GR_Render::widget( $blootrue_gr_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
