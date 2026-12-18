<?php
/**
 * Saved widgets: the Google reviews widgets this site knows about.
 *
 * A widget is identified by the public embed id BlooTrue mints when it is
 * published (12 characters, letters, digits, _ and -). It gets here two ways:
 * picked from the connected BlooTrue account (class-blootrue-gr-connect.php),
 * or pasted once as the embed code from the BlooTrue dashboard. After that the
 * site places it by name: block, shortcode, sidebar widget or page builder.
 *
 * The link inside a pasted <noscript> is kept only so the OPTIONAL credit link
 * can point where BlooTrue pointed it. That link is off by default and is
 * printed only when the owner turns it on (wordpress.org guideline 10).
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Blootrue_GR_Registry
 */
class Blootrue_GR_Registry {

	const OPTION = 'blootrue_gr_widgets';

	/** The mount class every BlooTrue reviews widget uses. This IS the embed contract. */
	const MOUNT_PREFIX = 'blootrue-widget-';

	/**
	 * Keep only the characters an embed id can contain.
	 *
	 * @param string $id Raw id.
	 * @return string
	 */
	public static function sanitize_id( $id ) {
		$id = is_string( $id ) ? trim( $id ) : '';
		return substr( preg_replace( '/[^A-Za-z0-9_-]/', '', $id ), 0, 64 );
	}

	/**
	 * All saved widgets, newest first.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function all() {
		$list = get_option( self::OPTION, array() );
		if ( ! is_array( $list ) ) {
			return array();
		}
		$out = array();
		foreach ( $list as $row ) {
			if ( ! is_array( $row ) || empty( $row['id'] ) ) {
				continue;
			}
			$id = self::sanitize_id( (string) $row['id'] );
			if ( '' === $id ) {
				continue;
			}
			$out[] = array(
				'id'       => $id,
				'label'    => isset( $row['label'] ) ? (string) $row['label'] : '',
				'noscript' => isset( $row['noscript'] ) ? (string) $row['noscript'] : '',
				'added'    => isset( $row['added'] ) ? (int) $row['added'] : 0,
			);
		}
		return $out;
	}

	/**
	 * One saved widget by id.
	 *
	 * @param string $id Embed id.
	 * @return array<string,mixed>|null
	 */
	public static function find( $id ) {
		$id = self::sanitize_id( $id );
		if ( '' === $id ) {
			return null;
		}
		foreach ( self::all() as $row ) {
			if ( $row['id'] === $id ) {
				return $row;
			}
		}
		return null;
	}

	/**
	 * Add (or replace) a widget.
	 *
	 * @param array<string,string> $row id, label, noscript.
	 * @return bool
	 */
	public static function add( array $row ) {
		$id = self::sanitize_id( isset( $row['id'] ) ? (string) $row['id'] : '' );
		if ( '' === $id ) {
			return false;
		}
		$list = array_filter(
			self::all(),
			function ( $existing ) use ( $id ) {
				return $existing['id'] !== $id;
			}
		);
		array_unshift(
			$list,
			array(
				'id'       => $id,
				'label'    => isset( $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : '',
				'noscript' => isset( $row['noscript'] ) ? self::sanitize_noscript( (string) $row['noscript'] ) : '',
				'added'    => time(),
			)
		);
		return (bool) update_option( self::OPTION, array_values( $list ), false );
	}

	/**
	 * Remove a widget from this site's list (the widget itself lives in BlooTrue).
	 *
	 * @param string $id Embed id.
	 * @return bool
	 */
	public static function remove( $id ) {
		$id   = self::sanitize_id( $id );
		$list = array_filter(
			self::all(),
			function ( $existing ) use ( $id ) {
				return $existing['id'] !== $id;
			}
		);
		return (bool) update_option( self::OPTION, array_values( $list ), false );
	}

	/**
	 * Only an <a> pointing at blootrue.com survives, with the three attributes
	 * BlooTrue's own snippet uses. Anything else becomes an empty string and the
	 * renderer falls back to its own destination (only ever printed when the
	 * owner has turned the credit link on).
	 *
	 * @param string $html Inner HTML of the <noscript> from the pasted embed code.
	 * @return string
	 */
	public static function sanitize_noscript( $html ) {
		$html = is_string( $html ) ? trim( $html ) : '';
		if ( '' === $html ) {
			return '';
		}
		$clean = wp_kses(
			$html,
			array(
				'a' => array(
					'href'   => true,
					'rel'    => true,
					'target' => true,
				),
			)
		);
		if ( ! preg_match( '/href=["\']https:\/\/(www\.)?blootrue\.com\//i', $clean ) ) {
			return '';
		}
		return $clean;
	}

	/**
	 * Parse what the customer pasted: a full embed code from the BlooTrue
	 * dashboard, or a bare embed id. Only reviews widgets: a Work Showcase or a
	 * quote form is refused with a pointer to the plugin that places those.
	 *
	 * @param string $input Pasted text.
	 * @return array<string,string>|WP_Error {id, noscript}
	 */
	public static function parse_embed_code( $input ) {
		$input = is_string( $input ) ? trim( $input ) : '';
		if ( '' === $input ) {
			return new WP_Error( 'blootrue_gr_empty', __( 'Paste the embed code of your Google reviews widget first.', 'blootrue-widgets-for-google-reviews' ) );
		}

		// Bare id: nothing but id characters.
		if ( preg_match( '/^[A-Za-z0-9_-]{6,64}$/', $input ) ) {
			return array(
				'id'       => $input,
				'noscript' => '',
			);
		}

		if ( preg_match( '/blootrue-(showcase|photo-quote|video-reviews)-[A-Za-z0-9_-]{6,64}/', $input ) && ! preg_match( '/blootrue-widget-[A-Za-z0-9_-]{6,64}/', $input ) ) {
			return new WP_Error(
				'blootrue_gr_not_reviews',
				__( 'That is the code of a Work Showcase, a quote form or video reviews. This plugin shows Google reviews widgets; the free BlooTrue Reviews Widget plugin places the other widget types.', 'blootrue-widgets-for-google-reviews' )
			);
		}

		// Full embed code: the mount div's class carries the id.
		if ( ! preg_match( '/blootrue-widget-([A-Za-z0-9_-]{6,64})/', $input, $m ) ) {
			return new WP_Error(
				'blootrue_gr_unrecognised',
				__( 'That does not look like a BlooTrue embed code. In BlooTrue open your Google reviews widget, click Embed, and paste the whole code here.', 'blootrue-widgets-for-google-reviews' )
			);
		}

		$noscript = '';
		if ( preg_match( '/<noscript>(.*?)<\/noscript>/is', $input, $n ) ) {
			$noscript = self::sanitize_noscript( $n[1] );
		}

		return array(
			'id'       => $m[1],
			'noscript' => $noscript,
		);
	}
}
