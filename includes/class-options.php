<?php
/**
 * Settings storage, defaults and the values the banner is built from.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GSWD_Privacy_Options {

	const OPTION = 'gswd_privacy';

	/** @var array|null */
	private static $cache = null;

	public static function defaults() {
		return array(
			'enabled'          => 1,
			// Tags.
			'google_ids'       => '',
			'ads_id'           => '',
			'meta_pixel'       => '',
			'extra_analytics'  => 0,
			'extra_marketing'  => 0,
			// Text.
			'title'            => '',
			'message'          => '',
			'analytics_desc'   => '',
			'marketing_desc'   => '',
			'note'             => '',
			// Policy pages.
			'privacy_page'     => 0,
			'cookie_page'      => 0,
			// Look.
			'position'         => 'left',
			'show_fab'         => 1,
			'shape'            => 'rounded',
			'color_accent'     => '#1b365c',
			'color_accent_ink' => '#ffffff',
			'color_bg'         => '#ffffff',
			'color_ink'        => '#1f2933',
			// Advanced.
			'cookie_name'      => 'gswd_consent',
			'duration_days'    => 365,
			'gpc'              => 1,
			'consent_mode'     => 1,
		);
	}

	public static function get() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$cache;
	}

	public static function flush() {
		self::$cache = null;
	}

	/**
	 * The text a field shows when it is left empty. Worked out in memory,
	 * nothing is saved.
	 */
	public static function default_text( $key ) {
		if ( ! in_array( $key, array( 'title', 'message', 'analytics_desc', 'marketing_desc' ), true ) ) {
			return '';
		}
		$real          = self::get();
		$tmp           = $real;
		$tmp[ $key ]   = '';
		self::$cache   = $tmp;
		$text          = call_user_func( array( __CLASS__, $key ) );
		self::$cache   = $real;
		return $text;
	}

	/**
	 * Splits a list of IDs typed with commas, spaces or new lines.
	 */
	public static function split_ids( $value ) {
		$parts = preg_split( '/[\s,]+/', strtoupper( (string) $value ) );
		return array_values( array_unique( array_filter( $parts ) ) );
	}

	public static function google_ids() {
		$o = self::get();
		return array_values(
			array_filter(
				self::split_ids( $o['google_ids'] ),
				function ( $id ) {
					return (bool) preg_match( '/^(G|GT)-[A-Z0-9]{4,}$/', $id );
				}
			)
		);
	}

	/**
	 * Which optional categories this site uses.
	 */
	public static function categories() {
		$o = self::get();
		return array(
			'analytics' => ( count( self::google_ids() ) > 0 ) || ! empty( $o['extra_analytics'] ),
			'marketing' => '' !== $o['ads_id'] || '' !== $o['meta_pixel'] || ! empty( $o['extra_marketing'] ),
		);
	}

	public static function has_any_category() {
		$c = self::categories();
		return $c['analytics'] || $c['marketing'];
	}

	public static function cookie_name() {
		$o    = self::get();
		$name = preg_replace( '/[^A-Za-z0-9_]/', '', (string) $o['cookie_name'] );
		return '' !== $name ? $name : 'gswd_consent';
	}

	public static function privacy_url() {
		$o = self::get();
		if ( ! empty( $o['privacy_page'] ) && 'publish' === get_post_status( (int) $o['privacy_page'] ) ) {
			return get_permalink( (int) $o['privacy_page'] );
		}
		$fallback = get_privacy_policy_url();
		return $fallback ? $fallback : '';
	}

	public static function cookie_url() {
		$o = self::get();
		if ( ! empty( $o['cookie_page'] ) && 'publish' === get_post_status( (int) $o['cookie_page'] ) ) {
			return get_permalink( (int) $o['cookie_page'] );
		}
		return '';
	}

	/*
	 * Text. An empty setting means "use the default", and the defaults follow
	 * which tools are switched on so the banner never names a tool the site
	 * does not run.
	 */

	public static function title() {
		$o = self::get();
		return '' !== trim( $o['title'] ) ? $o['title'] : __( 'Your privacy choices', 'gswd-privacy' );
	}

	public static function message() {
		$o = self::get();
		if ( '' !== trim( $o['message'] ) ) {
			return $o['message'];
		}
		$c = self::categories();
		if ( $c['analytics'] && $c['marketing'] ) {
			$middle = __( 'With your permission, we would also like to use analytics cookies to see how visitors use the site, and advertising cookies to measure how well our ads work.', 'gswd-privacy' );
		} elseif ( $c['analytics'] ) {
			$middle = __( 'With your permission, we would also like to use analytics cookies to see how visitors use the site.', 'gswd-privacy' );
		} else {
			$middle = __( 'With your permission, we would also like to use advertising cookies to measure how well our ads work.', 'gswd-privacy' );
		}
		/* translators: %s: the sentence about optional cookies. */
		return sprintf( __( 'We use cookies to keep this website working. %s You can accept them all, reject them all, or choose for yourself.', 'gswd-privacy' ), $middle );
	}

	public static function analytics_desc() {
		$o = self::get();
		if ( '' !== trim( $o['analytics_desc'] ) ) {
			return $o['analytics_desc'];
		}
		return __( 'Analytics cookies help us understand how visitors use the website, such as how many people visit, which pages they view and how they found us.', 'gswd-privacy' );
	}

	public static function marketing_desc() {
		$o = self::get();
		if ( '' !== trim( $o['marketing_desc'] ) ) {
			return $o['marketing_desc'];
		}
		return __( 'Advertising cookies measure how well our ads work and help show them to people likely to be interested, based on the pages they visited here.', 'gswd-privacy' );
	}

	/**
	 * The cookies each category sets, listed under "Show cookies" in the
	 * dialog. Built from the tools switched on, so the list stays accurate.
	 *
	 * @return array category => list of array( provider, cookies, kept for ).
	 */
	public static function cookie_details() {
		$o    = self::get();
		$days = max( 1, min( 730, (int) $o['duration_days'] ) );
		$out  = array(
			'necessary' => array(
				array(
					get_bloginfo( 'name' ),
					self::cookie_name(),
					/* translators: %d: number of days. */
					sprintf( _n( '%d day. Remembers the choices you make here.', '%d days. Remembers the choices you make here.', $days, 'gswd-privacy' ), $days ),
				),
			),
			'analytics' => array(),
			'marketing' => array(),
		);
		if ( count( self::google_ids() ) > 0 ) {
			$out['analytics'][] = array( 'Google Analytics', '_ga, _ga_*', __( 'Up to 2 years. Counts visits and tells new visitors from returning ones.', 'gswd-privacy' ) );
		}
		if ( '' !== $o['ads_id'] ) {
			$out['marketing'][] = array( 'Google Ads', '_gcl_au', __( '90 days. Measures which ads lead to calls and form submissions.', 'gswd-privacy' ) );
		}
		if ( '' !== $o['meta_pixel'] ) {
			$out['marketing'][] = array( 'Meta (Facebook and Instagram)', '_fbp, _fbc', __( '90 days. Measures Facebook and Instagram ads and helps show them to the right people.', 'gswd-privacy' ) );
		}
		return $out;
	}
}
