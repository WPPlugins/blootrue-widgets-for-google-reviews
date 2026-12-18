<?php
/**
 * The Beaver Builder module. Required only from Blootrue_GR_Beaver::register(),
 * i.e. only when Beaver Builder is loaded.
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Blootrue_GR_Beaver_Module
 */
class Blootrue_GR_Beaver_Module extends FLBuilderModule {

	/**
	 * Module definition.
	 */
	public function __construct() {
		parent::__construct(
			array(
				// Fixed slug: saved layouts refer to the module by it, whatever this file is called.
				'slug'            => 'blootrue-google-reviews',
				'name'            => __( 'Google Reviews', 'blootrue-widgets-for-google-reviews' ),
				'description'     => __( 'Your Google reviews in a BlooTrue widget.', 'blootrue-widgets-for-google-reviews' ),
				'category'        => __( 'BlooTrue', 'blootrue-widgets-for-google-reviews' ),
				'dir'             => BLOOTRUE_GR_DIR . 'includes/beaver-builder/google-reviews/',
				'url'             => BLOOTRUE_GR_URL . 'includes/beaver-builder/google-reviews/',
				'icon'            => 'star-filled.svg',
				'editor_export'   => true,
				'partial_refresh' => true,
			)
		);

		/*
		 * The reviews loader (platform.js) on pages that have this module, and in
		 * the builder, where modules re-render over AJAX: it watches the page, so
		 * the widget appears as soon as it is picked. Same handle, address and
		 * async flag as Blootrue_GR_Render::enqueue().
		 */
		$this->add_js( Blootrue_GR_Render::HANDLE_PLATFORM, Blootrue_GR_Render::api_origin() . '/api/widgets/platform.js', array(), null, true );
	}

	/**
	 * The "Widget" choices: the saved Google reviews widgets.
	 *
	 * @return array
	 */
	public static function widget_options() {
		$options = array( '' => __( 'Choose a widget', 'blootrue-widgets-for-google-reviews' ) );
		foreach ( Blootrue_GR_Registry::all() as $row ) {
			$options[ $row['id'] ] = '' !== $row['label'] ? $row['label'] : $row['id'];
		}
		return $options;
	}
}

FLBuilder::register_module(
	'Blootrue_GR_Beaver_Module',
	array(
		'general' => array(
			'title'    => __( 'Widget', 'blootrue-widgets-for-google-reviews' ),
			'sections' => array(
				'general' => array(
					'title'  => '',
					'fields' => array(
						'widget'    => array(
							'type'    => 'select',
							'label'   => __( 'Widget', 'blootrue-widgets-for-google-reviews' ),
							'default' => '',
							'options' => Blootrue_GR_Beaver_Module::widget_options(),
						),
						'widget_id' => array(
							'type'        => 'text',
							'label'       => __( 'Or a widget ID', 'blootrue-widgets-for-google-reviews' ),
							'placeholder' => 'AbCdEfGhIjKl',
							'help'        => __( 'Connect BlooTrue and add your Google reviews widget in Settings, BlooTrue Google Reviews.', 'blootrue-widgets-for-google-reviews' ),
						),
					),
				),
			),
		),
	)
);
