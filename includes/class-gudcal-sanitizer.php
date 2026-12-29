<?php
/**
 * Input sanitising helpers.
 *
 * @package GudCal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitises usernames, slugs, colours, and embed attributes.
 */
class GudCal_Sanitizer {

	/**
	 * Allowed embed modes.
	 *
	 * @var string[]
	 */
	const MODES = array( 'inline', 'popup', 'floating' );

	/**
	 * Allowed themes.
	 *
	 * @var string[]
	 */
	const THEMES = array( 'auto', 'light', 'dark' );

	/**
	 * Allowed floating-button corners.
	 *
	 * @var string[]
	 */
	const POSITIONS = array( 'bottom-right', 'bottom-left', 'top-right', 'top-left' );

	/**
	 * Sanitize a GudCal username.
	 *
	 * Accepts a bare username or a pasted booking URL.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function username( $value ) {
		$value = self::as_string( $value );
		$value = preg_replace( '#^https?://(www\.)?gudcal\.com/#i', '', $value );
		$value = trim( $value, "/ \t\n\r\0\x0B" );
		if ( false !== strpos( $value, '/' ) ) {
			$parts = explode( '/', $value );
			$value = $parts[0];
		}
		$value = strtolower( $value );
		$value = preg_replace( '/[^a-z0-9_-]/', '', $value );

		return substr( $value, 0, 64 );
	}

	/**
	 * Sanitize an event-type slug.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function event_slug( $value ) {
		$value = strtolower( self::as_string( $value ) );
		$value = preg_replace( '/[^a-z0-9_-]/', '', $value );

		return substr( $value, 0, 80 );
	}

	/**
	 * Sanitize an API key. Prefixes fc_ and gck_ are typical; any key is accepted.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function api_key( $value ) {
		$value = self::as_string( $value );
		$value = preg_replace( '/[^A-Za-z0-9._-]/', '', $value );

		return substr( $value, 0, 255 );
	}

	/**
	 * Sanitize embed mode.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function mode( $value ) {
		$value = strtolower( self::as_string( $value ) );

		return in_array( $value, self::MODES, true ) ? $value : 'inline';
	}

	/**
	 * Sanitize theme.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function theme( $value ) {
		$value = strtolower( self::as_string( $value ) );

		return in_array( $value, self::THEMES, true ) ? $value : 'auto';
	}

	/**
	 * Sanitize a hex colour, returning #rrggbb or empty.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function hex_color( $value ) {
		$value = ltrim( self::as_string( $value ), '#' );
		if ( preg_match( '/^[A-Fa-f0-9]{6}$/', $value ) ) {
			return '#' . strtolower( $value );
		}
		if ( preg_match( '/^[A-Fa-f0-9]{3}$/', $value ) ) {
			return '#' . strtolower( $value[0] . $value[0] . $value[1] . $value[1] . $value[2] . $value[2] );
		}

		return '';
	}

	/**
	 * Hex colour without a leading hash, for GudCal query strings.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function hex_color_digits( $value ) {
		$color = self::hex_color( $value );

		return '' === $color ? '' : ltrim( $color, '#' );
	}

	/**
	 * Sanitize floating-button position.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function position( $value ) {
		$value = strtolower( self::as_string( $value ) );

		return in_array( $value, self::POSITIONS, true ) ? $value : 'bottom-right';
	}

	/**
	 * Sanitize a CSS height such as 700px, 80vh, 100%, or auto.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function height( $value ) {
		$value = self::as_string( $value );
		if ( '' === $value || 'auto' === strtolower( $value ) ) {
			return 'auto';
		}
		if ( preg_match( '/^(\d{1,4})(px|%|vh|rem|em)?$/', $value, $matches ) ) {
			$unit = isset( $matches[2] ) && '' !== $matches[2] ? $matches[2] : 'px';

			return $matches[1] . $unit;
		}

		return '700px';
	}

	/**
	 * Sanitize a CSS width.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function width( $value ) {
		$value = self::as_string( $value );
		if ( '' === $value ) {
			return '100%';
		}
		if ( preg_match( '/^(\d{1,4})(px|%|vw|rem|em)?$/', $value, $matches ) ) {
			$unit = isset( $matches[2] ) && '' !== $matches[2] ? $matches[2] : '%';

			return $matches[1] . $unit;
		}

		return '100%';
	}

	/**
	 * Sanitize a short button label.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function button_text( $value ) {
		$value = self::as_string( $value );
		$value = wp_strip_all_tags( $value );
		$value = preg_replace( '/[\r\n\t]+/', ' ', $value );
		$value = trim( $value );

		return substr( $value, 0, 80 );
	}

	/**
	 * Truthy flag from a shortcode attribute.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	public static function boolean( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		$value = strtolower( self::as_string( $value ) );

		return in_array( $value, array( '1', 'true', 'yes', 'on' ), true );
	}

	/**
	 * Booking list filter.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function booking_filter( $value ) {
		$value   = strtolower( self::as_string( $value ) );
		$allowed = array( 'upcoming', 'past', 'all', 'cancelled', 'pending' );

		return in_array( $value, $allowed, true ) ? $value : 'upcoming';
	}

	/**
	 * Trim and stringify.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function as_string( $value ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return '';
		}

		return trim( (string) $value );
	}
}
