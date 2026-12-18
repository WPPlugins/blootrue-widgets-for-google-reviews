<?php
/**
 * Front-end output: the exact markup a customer would paste by hand.
 *
 *   <div class="blootrue-widget-{id}">
 *     <div data-bt-fallback>…the rating and latest reviews as plain HTML…</div>
 *     <noscript>…credit link, ONLY if the owner turned it on…</noscript>
 *   </div>
 *   + https://api.blootrue.com/api/widgets/platform.js (once per page; it finds
 *     every blootrue-widget-* on the page and keeps watching the DOM, so any
 *     number of widgets share the one script)
 *
 * The script is registered under the handle the BlooTrue Reviews Widget plugin
 * uses (blootrue-platform), with the same address, so a site running both
 * plugins loads it once.
 *
 * AI VISIBILITY. The data-bt-fallback block is the business's Google rating and
 * latest reviews as plain HTML, fetched SERVER-SIDE from
 * /api/widgets/embed/{id}/content.html?schema=0 and cached for an hour. It is
 * in the page's raw HTML, so crawlers that never run JavaScript (GPTBot,
 * ClaudeBot, PerplexityBot) read the reviews. platform.js removes the node the
 * moment the live widget mounts, so a visitor never sees both. Text only
 * (?schema=0): wp_kses strips anything else, and platform.js adds the
 * structured data for paid sites itself.
 *
 * CREDIT LINK. wordpress.org guideline 10: a "Powered by" link printed by
 * plugin code must be opt-in and off by default. So the <noscript> link is
 * printed only when the owner ticks the box on the settings page. The badge a
 * FREE widget shows is drawn by the BlooTrue service inside the widget itself,
 * which the same guideline allows, and this setting does not touch it.
 *
 * @package BlooTrueGoogleReviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Blootrue_GR_Render
 */
class Blootrue_GR_Render {

	/** Same handle and address as the BlooTrue Reviews Widget plugin: loaded once when both are active. */
	const HANDLE_PLATFORM = 'blootrue-platform';

	/** Option name: '1' = print the optional credit link. Absent or '0' = off (the default). */
	const OPTION_CREDIT = 'blootrue_gr_show_credit';

	const CRAWLABLE_TTL      = HOUR_IN_SECONDS;
	const CRAWLABLE_MISS_TTL = 15 * MINUTE_IN_SECONDS;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'script_loader_tag', array( __CLASS__, 'async_tag' ), 10, 2 );
	}

	/**
	 * Has the site owner turned the credit link on? Off unless they did.
	 *
	 * @return bool
	 */
	public static function show_credit() {
		return '1' === (string) get_option( self::OPTION_CREDIT, '0' );
	}

	/**
	 * API origin, filterable for staging installs.
	 *
	 * @return string
	 */
	public static function api_origin() {
		$origin = apply_filters( 'blootrue_api_origin', BLOOTRUE_GR_API_ORIGIN );
		return untrailingslashit( esc_url_raw( $origin ) );
	}

	/**
	 * Marketing site origin (credit link target).
	 *
	 * @return string
	 */
	public static function site_origin() {
		$origin = apply_filters( 'blootrue_site_origin', BLOOTRUE_GR_SITE_ORIGIN );
		return untrailingslashit( esc_url_raw( $origin ) );
	}

	/**
	 * Render one Google reviews widget.
	 *
	 * @param string $id   Embed id.
	 * @param array  $args Optional: 'class' (extra wrapper class).
	 * @return string HTML, empty string when the id is unusable.
	 */
	public static function widget( $id, array $args = array() ) {
		$id = Blootrue_GR_Registry::sanitize_id( $id );
		if ( '' === $id ) {
			return '';
		}

		// BT-820: the review notice counts 2 days from the first live widget.
		Blootrue_GR_Review_Notice::note_widget_seen();

		/*
		 * The credit link is OPT-IN and off by default (wordpress.org guideline
		 * 10). Off = this plugin prints no link to blootrue.com at all.
		 */
		$credit = '';
		if ( self::show_credit() ) {
			$saved  = Blootrue_GR_Registry::find( $id );
			$pasted = $saved && ! empty( $saved['noscript'] ) ? (string) $saved['noscript'] : '';
			$credit = '<noscript>' . self::credit_link( $pasted ) . '</noscript>';
		}

		self::enqueue();

		$classes = array( 'blootrue-embed', 'blootrue-embed--reviews', 'blootrue-embed--google' );
		if ( ! empty( $args['class'] ) ) {
			$classes[] = sanitize_html_class( $args['class'] );
		}

		/*
		 * The mount div carries exactly the class the loader looks for; the
		 * wrapper carries the styling hooks so themes can space it without
		 * touching the contract.
		 */
		return sprintf(
			'<div class="%1$s"><div class="%2$s">%3$s%4$s</div></div>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( Blootrue_GR_Registry::MOUNT_PREFIX . $id ),
			self::crawlable_fallback( $id ),
			$credit
		);
	}

	/**
	 * The crawlable copy of a widget: the business's rating and latest reviews
	 * as plain HTML, from the API's content.html, cached.
	 *
	 * Never holds the page up for long (3 second timeout), never fatals (a miss
	 * or an error caches an empty string for 15 minutes, so a slow API is asked
	 * once, not on every page view), and never trusts the response: it goes
	 * through wp_kses with the small allow-list content.html actually uses.
	 *
	 * @param string $id Sanitised embed id.
	 * @return string '' or '<div data-bt-fallback>…</div>'.
	 */
	public static function crawlable_fallback( $id ) {
		$key    = 'blootrue_gr_crawl_' . md5( self::api_origin() . '|' . $id );
		$cached = get_transient( $key );
		if ( false !== $cached ) {
			return (string) $cached;
		}

		$url  = self::api_origin() . '/api/widgets/embed/' . rawurlencode( $id ) . '/content.html?schema=0';
		$resp = wp_remote_get(
			$url,
			array(
				'timeout'     => 3,
				'redirection' => 1,
				'user-agent'  => 'BlooTrue-WP-Google/' . BLOOTRUE_GR_VERSION . ' (' . self::site_origin() . ')',
			)
		);

		$html = '';
		if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
			$body = (string) wp_remote_retrieve_body( $resp );
			// A real fragment opens with the section; anything else (an error
			// page, a comment-only 404) is discarded. The class names stay the API's.
			if ( '' !== $body && 0 === strpos( ltrim( $body ), '<section' ) ) {
				$allowed = array(
					'section' => array(
						'class'      => true,
						'aria-label' => true,
					),
					'h2'      => array(),
					'p'       => array(),
					'ol'      => array( 'class' => true ),
					'li'      => array(),
					'article' => array(),
					'strong'  => array(),
					'time'    => array( 'datetime' => true ),
				);
				$clean   = wp_kses( $body, $allowed );
				if ( '' !== trim( $clean ) ) {
					$html = '<div data-bt-fallback>' . $clean . '</div>';
				}
			}
		}

		set_transient( $key, $html, '' === $html ? self::CRAWLABLE_MISS_TTL : self::CRAWLABLE_TTL );
		return $html;
	}

	/**
	 * The credit link. Printed ONLY when the site owner turned it on.
	 *
	 * Only the DESTINATION may come from the embed code the customer pasted.
	 * Everything else is fixed here: rel="nofollow noopener" and the brand-only
	 * text, whatever was pasted.
	 *
	 * @param string $pasted Inner HTML of the pasted <noscript>, or ''.
	 * @return string
	 */
	protected static function credit_link( $pasted ) {
		$href  = self::site_origin() . '/widgets/google?utm_source=widget&utm_medium=embed&utm_campaign=powered_by';
		$clean = Blootrue_GR_Registry::sanitize_noscript( $pasted );
		if ( '' !== $clean && preg_match( '/href=["\'](https:\/\/(?:www\.)?blootrue\.com\/[^"\']*)["\']/i', $clean, $m ) ) {
			$href = wp_specialchars_decode( $m[1], ENT_QUOTES );
		}
		return sprintf(
			'<a href="%s" rel="nofollow noopener" target="_blank">%s</a>',
			esc_url( $href ),
			esc_html__( 'Powered by BlooTrue', 'blootrue-widgets-for-google-reviews' )
		);
	}

	/**
	 * Queue the reviews loader. Safe to call many times.
	 */
	public static function enqueue() {
		self::register_platform_script();
		wp_enqueue_script( self::HANDLE_PLATFORM );
	}

	/**
	 * Register (not enqueue) the reviews loader, for builders that load an
	 * element's scripts themselves (Elementor's get_script_depends). When the
	 * BlooTrue Reviews Widget plugin registered it first, its registration is
	 * kept: same address.
	 */
	public static function register_platform_script() {
		if ( ! wp_script_is( self::HANDLE_PLATFORM, 'registered' ) ) {
			// Version null = no ?ver= query on the third-party URL.
			wp_register_script( self::HANDLE_PLATFORM, self::api_origin() . '/api/widgets/platform.js', array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		}
	}

	/**
	 * Add `async` to the loader tag (the official snippet is async).
	 *
	 * @param string $tag    The <script> tag.
	 * @param string $handle Script handle.
	 * @return string
	 */
	public static function async_tag( $tag, $handle ) {
		if ( self::HANDLE_PLATFORM !== $handle || false !== strpos( $tag, ' async' ) ) {
			return $tag;
		}
		return str_replace( '<script ', '<script async ', $tag );
	}

	/**
	 * Public render URL of a widget (the editor preview and the Preview link).
	 *
	 * @param string $id Embed id.
	 * @return string
	 */
	public static function reviews_render_url( $id ) {
		return self::api_origin() . '/api/widgets/embed/' . rawurlencode( Blootrue_GR_Registry::sanitize_id( $id ) ) . '/render';
	}
}
