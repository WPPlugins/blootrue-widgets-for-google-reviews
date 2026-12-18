<?php
/**
 * The Elementor element. Required only from Blootrue_GR_Elementor::register(),
 * i.e. only when Elementor is loaded.
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Blootrue_GR_Elementor_Widget
 */
class Blootrue_GR_Elementor_Widget extends \Elementor\Widget_Base {

	/**
	 * Element id. Its own, so it never clashes with the BlooTrue Reviews Widget
	 * plugin's element on a site that runs both.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'blootrue-google-reviews';
	}

	/**
	 * Panel title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Google Reviews', 'blootrue-widgets-for-google-reviews' );
	}

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-rating';
	}

	/**
	 * Panel category.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Panel search words.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'google reviews', 'google', 'reviews', 'rating', 'testimonials', 'blootrue' );
	}

	/**
	 * The reviews loader (platform.js), registered by Blootrue_GR_Elementor. It
	 * watches the page, so the widget appears in the editor as soon as it is picked.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		return array( Blootrue_GR_Render::HANDLE_PLATFORM );
	}

	/**
	 * Panel controls: a saved widget, or an id typed by hand.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_blootrue_gr',
			array(
				'label' => esc_html__( 'Google reviews widget', 'blootrue-widgets-for-google-reviews' ),
			)
		);

		$options = array( '' => esc_html__( 'Choose a widget', 'blootrue-widgets-for-google-reviews' ) );
		foreach ( Blootrue_GR_Registry::all() as $row ) {
			$options[ $row['id'] ] = '' !== $row['label'] ? $row['label'] : $row['id'];
		}

		$this->add_control(
			'widget',
			array(
				'label'   => esc_html__( 'Widget', 'blootrue-widgets-for-google-reviews' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $options,
				'default' => '',
			)
		);

		$this->add_control(
			'widget_id',
			array(
				'label'       => esc_html__( 'Or a widget ID', 'blootrue-widgets-for-google-reviews' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => 'AbCdEfGhIjKl',
				'condition'   => array( 'widget' => '' ),
				'ai'          => array( 'active' => false ),
			)
		);

		$this->add_control(
			'help',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					/* translators: %s: link to the plugin's settings page. */
					esc_html__( 'Connect BlooTrue and add your Google reviews widget in %s.', 'blootrue-widgets-for-google-reviews' ),
					'<a href="' . esc_url( Blootrue_GR_Admin::page_url() ) . '" target="_blank">' . esc_html__( 'Settings, BlooTrue Google Reviews', 'blootrue-widgets-for-google-reviews' ) . '</a>'
				),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Front end and preview: the embed markup.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$id       = ! empty( $settings['widget'] ) ? $settings['widget'] : ( isset( $settings['widget_id'] ) ? $settings['widget_id'] : '' );
		$id       = Blootrue_GR_Registry::sanitize_id( $id );
		if ( '' === $id ) {
			if ( self::in_editor() ) {
				echo '<div style="padding:16px;border:1px dashed #8a8a8a;border-radius:8px;text-align:center;color:#616161;font:14px/1.5 sans-serif">' . esc_html__( 'Choose your Google reviews widget in the panel.', 'blootrue-widgets-for-google-reviews' ) . '</div>';
			}
			return;
		}
		echo Blootrue_GR_Render::widget( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}

	/**
	 * Is Elementor's editor or its preview frame rendering this?
	 *
	 * @return bool
	 */
	private static function in_editor() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance ) ) {
			return false;
		}
		$plugin = \Elementor\Plugin::$instance;
		return ( isset( $plugin->editor ) && $plugin->editor->is_edit_mode() ) || ( isset( $plugin->preview ) && $plugin->preview->is_preview_mode() );
	}
}
