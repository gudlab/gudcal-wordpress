<?php
/**
 * Plugin option storage.
 *
 * @package GudCal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes GudCal options. The API key is stored with autoload off.
 */
class GudCal_Options {

	const USERNAME_OPTION = 'gudcal_username';
	const API_KEY_OPTION  = 'gudcal_api_key';

	/**
	 * Default GudCal username.
	 *
	 * @return string
	 */
	public static function get_username() {
		return GudCal_Sanitizer::username( get_option( self::USERNAME_OPTION, '' ) );
	}

	/**
	 * Persist the default username.
	 *
	 * @param string $username Username.
	 * @return bool
	 */
	public static function set_username( $username ) {
		return update_option( self::USERNAME_OPTION, GudCal_Sanitizer::username( $username ), true );
	}

	/**
	 * Stored API key, or empty string.
	 *
	 * @return string
	 */
	public static function get_api_key() {
		return (string) get_option( self::API_KEY_OPTION, '' );
	}

	/**
	 * Whether an API key is stored.
	 *
	 * @return bool
	 */
	public static function has_api_key() {
		return '' !== self::get_api_key();
	}

	/**
	 * Persist the API key with autoload disabled.
	 *
	 * @param string $api_key API key.
	 * @return bool
	 */
	public static function set_api_key( $api_key ) {
		$previous = self::get_api_key();
		$api_key  = GudCal_Sanitizer::api_key( $api_key );

		if ( false === get_option( self::API_KEY_OPTION, false ) ) {
			$result = add_option( self::API_KEY_OPTION, $api_key, '', 'no' );
		} else {
			$result = update_option( self::API_KEY_OPTION, $api_key, false );
		}

		if ( $previous !== $api_key ) {
			GudCal_API_Client::flush_cache( $previous );
			GudCal_API_Client::flush_cache( $api_key );
		}

		return $result;
	}

	/**
	 * Remove the stored API key.
	 *
	 * @return bool
	 */
	public static function delete_api_key() {
		$previous = self::get_api_key();
		GudCal_API_Client::flush_cache( $previous );

		return delete_option( self::API_KEY_OPTION );
	}

	/**
	 * Mask a key for display. Never print the full secret.
	 *
	 * @param string $api_key API key.
	 * @return string
	 */
	public static function mask_api_key( $api_key ) {
		$api_key = (string) $api_key;
		$length  = strlen( $api_key );
		if ( 0 === $length ) {
			return '';
		}
		if ( $length <= 8 ) {
			return str_repeat( '•', $length );
		}

		$prefix = '';
		if ( 0 === strpos( $api_key, 'gck_' ) || 0 === strpos( $api_key, 'fc_' ) ) {
			$prefix = substr( $api_key, 0, strpos( $api_key, '_' ) + 1 );
		}

		return $prefix . str_repeat( '•', 8 ) . substr( $api_key, -4 );
	}
}
