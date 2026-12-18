<?php
/**
 * Appearance > Widgets (classic widget areas, sidebars, footers).
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Blootrue_GR_Legacy_Widget
 */
class Blootrue_GR_Legacy_Widget extends WP_Widget {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'blootrue_google_reviews',
			__( 'Google Reviews (BlooTrue)', 'blootrue-widgets-for-google-reviews' ),
			array(
				'description'                 => __( 'Your Google reviews in a BlooTrue widget.', 'blootrue-widgets-for-google-reviews' ),
				'customize_selective_refresh' => true,
				'show_instance_in_rest'       => true,
			)
		);
	}

	/**
	 * Front end.
	 *
	 * @param array $args     Sidebar args.
	 * @param array $instance Saved settings.
	 */
	public function widget( $args, $instance ) {
		$id = isset( $instance['widget_id'] ) ? Blootrue_GR_Registry::sanitize_id( $instance['widget_id'] ) : '';
		if ( '' === $id ) {
			return;
		}

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		if ( ! empty( $instance['title'] ) ) {
			echo $args['before_title'] . esc_html( apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base ) ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup around an escaped title.
		}
		echo Blootrue_GR_Render::widget( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
	}

	/**
	 * Admin form.
	 *
	 * @param array $instance Saved settings.
	 * @return void
	 */
	public function form( $instance ) {
		$title     = isset( $instance['title'] ) ? $instance['title'] : '';
		$widget_id = isset( $instance['widget_id'] ) ? $instance['widget_id'] : '';
		$saved     = Blootrue_GR_Registry::all();
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title (optional)', 'blootrue-widgets-for-google-reviews' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<?php if ( $saved ) : ?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'saved' ) ); ?>"><?php esc_html_e( 'Your Google reviews widgets', 'blootrue-widgets-for-google-reviews' ); ?></label>
			<select class="widefat btgr-legacy-saved" id="<?php echo esc_attr( $this->get_field_id( 'saved' ) ); ?>" data-id-field="<?php echo esc_attr( $this->get_field_id( 'widget_id' ) ); ?>">
				<option value=""><?php esc_html_e( '— Choose a widget —', 'blootrue-widgets-for-google-reviews' ); ?></option>
				<?php foreach ( $saved as $row ) : ?>
					<option value="<?php echo esc_attr( $row['id'] ); ?>" <?php selected( $row['id'], $widget_id ); ?>><?php echo esc_html( $row['label'] ? $row['label'] : $row['id'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php endif; ?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'widget_id' ) ); ?>"><?php esc_html_e( 'Widget id', 'blootrue-widgets-for-google-reviews' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'widget_id' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'widget_id' ) ); ?>" type="text" value="<?php echo esc_attr( $widget_id ); ?>" placeholder="0iSLdN37yMfk">
		</p>
		<p class="description">
			<a href="<?php echo esc_url( Blootrue_GR_Admin::page_url() ); ?>"><?php esc_html_e( 'Manage your Google reviews widgets', 'blootrue-widgets-for-google-reviews' ); ?></a>
		</p>
		<?php
		// The "your widgets" select fills the id field below it: assets/admin.js (delegated, survives AJAX-loaded forms).
	}

	/**
	 * Save.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array(
			'title'     => isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '',
			'widget_id' => isset( $new_instance['widget_id'] ) ? Blootrue_GR_Registry::sanitize_id( $new_instance['widget_id'] ) : '',
		);
	}
}
