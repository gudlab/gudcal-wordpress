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

	const USERNAME_OPTION       = 'gudcal_username';
	const API_KEY_OPTION        = 'gudcal_api_key';
	const TRANSIENT_KEYS_OPTION = 'gudcal_transient_keys';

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

	/**
	 * Record a transient name so uninstall can delete it via delete_transient().
	 *
	 * @param string $key Transient name (without the _transient_ prefix).
	 * @return void
	 */
	public static function remember_transient_key( $key ) {
		$key = (string) $key;
		if ( '' === $key ) {
			return;
		}

		$keys = self::get_transient_keys();
		if ( in_array( $key, $keys, true ) ) {
			return;
		}
		$keys[] = $key;
		self::set_transient_keys( $keys );
	}

	/**
	 * Transient names created by this plugin.
	 *
	 * @return string[]
	 */
	public static function get_transient_keys() {
		$keys = get_option( self::TRANSIENT_KEYS_OPTION, array() );
		if ( ! is_array( $keys ) ) {
			return array();
		}

		$out = array();
		foreach ( $keys as $key ) {
			if ( is_string( $key ) && '' !== $key ) {
				$out[] = $key;
			}
		}

		return array_values( array_unique( $out ) );
	}

	/**
	 * Persist the list of transient names (autoload off).
	 *
	 * @param string[] $keys Transient names.
	 * @return void
	 */
	public static function set_transient_keys( array $keys ) {
		$keys = array_values( array_unique( array_filter( $keys, 'is_string' ) ) );

		if ( false === get_option( self::TRANSIENT_KEYS_OPTION, false ) ) {
			add_option( self::TRANSIENT_KEYS_OPTION, $keys, '', 'no' );
			return;
		}

		update_option( self::TRANSIENT_KEYS_OPTION, $keys, false );
	}

	/**
	 * Delete every tracked transient (object cache included) and drop the list.
	 *
	 * @return void
	 */
	public static function delete_tracked_transients() {
		foreach ( self::get_transient_keys() as $key ) {
			delete_transient( $key );
			delete_site_transient( $key );
		}
		delete_option( self::TRANSIENT_KEYS_OPTION );
	}

	/**
	 * Remove all plugin options and tracked transients (uninstall).
	 *
	 * @return void
	 */
	public static function delete_all() {
		self::delete_tracked_transients();
		delete_option( self::USERNAME_OPTION );
		delete_option( self::API_KEY_OPTION );
	}
}
