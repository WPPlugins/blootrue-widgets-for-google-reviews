/* global wp, BlooTrueGR */
/**
 * Google Reviews block — editor side.
 *
 * Plain script (no build step) so the plugin ships exactly what runs. The
 * front-end markup comes from PHP (render_callback); this file only stores the
 * widget id and shows a placeholder or a live preview in the editor.
 */
( function () {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var ToggleControl = wp.components.ToggleControl;
	var Placeholder = wp.components.Placeholder;
	var Button = wp.components.Button;
	var ExternalLink = wp.components.ExternalLink;
	var __ = wp.i18n.__;

	var data = window.BlooTrueGR || { widgets: [], settingsUrl: '', createUrl: '', apiOrigin: 'https://api.blootrue.com', iconUrl: '' };

	function savedOptions() {
		var options = [ { label: __( '— Choose a Google reviews widget —', 'blootrue-widgets-for-google-reviews' ), value: '' } ];
		data.widgets.forEach( function ( w ) {
			options.push( { label: w.label ? w.label : w.id, value: w.id } );
		} );
		return options;
	}

	function findSaved( id ) {
		for ( var i = 0; i < data.widgets.length; i++ ) {
			if ( data.widgets[ i ].id === id ) {
				return data.widgets[ i ];
			}
		}
		return null;
	}

	function cleanId( value ) {
		return String( value || '' ).replace( /[^A-Za-z0-9_-]/g, '' ).slice( 0, 64 );
	}

	function Icon() {
		if ( data.iconUrl ) {
			return el( 'img', { src: data.iconUrl, alt: '', className: 'btgr-block__icon', width: 28, height: 28 } );
		}
		return el( 'span', { className: 'dashicons dashicons-star-filled' } );
	}

	function Edit( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var blockProps = useBlockProps( { className: 'btgr-block' } );
		var previewState = useState( false );
		var showPreview = previewState[ 0 ];
		var setShowPreview = previewState[ 1 ];

		var saved = attributes.widgetId ? findSaved( attributes.widgetId ) : null;

		function pickSaved( id ) {
			setAttributes( { widgetId: findSaved( id ) ? id : '' } );
		}

		var controls = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Google reviews widget', 'blootrue-widgets-for-google-reviews' ), initialOpen: true },
				data.widgets.length
					? el( SelectControl, {
						label: __( 'Your widgets', 'blootrue-widgets-for-google-reviews' ),
						value: saved ? saved.id : '',
						options: savedOptions(),
						onChange: pickSaved,
					} )
					: null,
				el( TextControl, {
					label: __( 'Widget id', 'blootrue-widgets-for-google-reviews' ),
					help: __( 'The id from your BlooTrue embed code (the part after blootrue-widget-).', 'blootrue-widgets-for-google-reviews' ),
					value: attributes.widgetId,
					onChange: function ( value ) {
						setAttributes( { widgetId: cleanId( value ) } );
					},
				} ),
				attributes.widgetId
					? el( ToggleControl, {
						label: __( 'Preview the live widget here', 'blootrue-widgets-for-google-reviews' ),
						help: __( 'Loads the same widget your visitors see. Turn it off if the editor feels slow.', 'blootrue-widgets-for-google-reviews' ),
						checked: showPreview,
						onChange: setShowPreview,
					} )
					: null,
				el(
					'p',
					{ className: 'btgr-block__links' },
					el( ExternalLink, { href: data.settingsUrl }, __( 'Manage your widgets', 'blootrue-widgets-for-google-reviews' ) ),
					' · ',
					el( ExternalLink, { href: data.createUrl }, __( 'Create a Google reviews widget', 'blootrue-widgets-for-google-reviews' ) )
				)
			)
		);

		if ( ! attributes.widgetId ) {
			return el(
				'div',
				blockProps,
				controls,
				el(
					Placeholder,
					{
						icon: el( Icon ),
						label: __( 'Google Reviews', 'blootrue-widgets-for-google-reviews' ),
						instructions: data.widgets.length
							? __( 'Choose your Google reviews widget, or paste a widget id.', 'blootrue-widgets-for-google-reviews' )
							: __( 'Connect BlooTrue under Settings → BlooTrue Google Reviews and add your Google reviews widget, or paste a widget id here.', 'blootrue-widgets-for-google-reviews' ),
					},
					data.widgets.length
						? el( SelectControl, {
							value: '',
							options: savedOptions(),
							onChange: pickSaved,
						} )
						: null,
					el( TextControl, {
						placeholder: __( 'Widget id, e.g. 0iSLdN37yMfk', 'blootrue-widgets-for-google-reviews' ),
						value: '',
						onChange: function ( value ) {
							var id = cleanId( value );
							if ( id.length >= 6 ) {
								setAttributes( { widgetId: id } );
							}
						},
					} ),
					el(
						'div',
						{ className: 'btgr-block__placeholder-links' },
						el( Button, { variant: 'link', href: data.settingsUrl, target: '_blank' }, __( 'Settings → BlooTrue Google Reviews', 'blootrue-widgets-for-google-reviews' ) ),
						el( Button, { variant: 'link', href: data.createUrl, target: '_blank' }, __( 'Create a Google reviews widget', 'blootrue-widgets-for-google-reviews' ) )
					)
				)
			);
		}

		var title = saved && saved.label ? saved.label : __( 'Google reviews', 'blootrue-widgets-for-google-reviews' );

		return el(
			'div',
			blockProps,
			controls,
			el(
				'div',
				{ className: 'btgr-block__card' },
				el(
					'div',
					{ className: 'btgr-block__head' },
					el( Icon ),
					el(
						'div',
						null,
						el( 'strong', null, title ),
						el( 'span', { className: 'btgr-block__meta' }, __( 'Google reviews', 'blootrue-widgets-for-google-reviews' ) + ' · ' + attributes.widgetId )
					)
				),
				showPreview
					? el( 'iframe', {
						className: 'btgr-block__preview',
						title: __( 'Google reviews widget preview', 'blootrue-widgets-for-google-reviews' ),
						src: data.apiOrigin + '/api/widgets/embed/' + encodeURIComponent( attributes.widgetId ) + '/render',
						loading: 'lazy',
						referrerPolicy: 'no-referrer-when-downgrade',
					} )
					: el(
						'p',
						{ className: 'btgr-block__note' },
						__( 'Your Google reviews show here on the live page. Turn on the preview in the sidebar to see them now.', 'blootrue-widgets-for-google-reviews' )
					)
			)
		);
	}

	registerBlockType( 'blootrue/google-reviews', {
		edit: Edit,
		save: function () {
			return null; // Dynamic block: PHP renders the front end.
		},
	} );
} )();
