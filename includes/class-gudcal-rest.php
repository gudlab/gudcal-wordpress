<?php
/**
 * Plugin REST routes. These proxy GudCal from PHP; the browser never sees the key.
 *
 * @package GudCal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST API for the block editor and settings page.
 */
class GudCal_REST {

	const NAMESPACE = 'gudcal/v1';

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/event-types',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'event_types' ),
				'permission_callback' => array( $this, 'can_edit_posts' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/connection',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'test_connection' ),
				'permission_callback' => array( $this, 'can_manage_options' ),
			)
		);
	}

	/**
	 * Whether the current user can edit posts (block inspector).
	 *
	 * @return bool
	 */
	public function can_edit_posts() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Whether the current user can manage options (connection tests).
	 *
	 * @return bool
	 */
	public function can_manage_options() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Event types for the editor select.
	 *
	 * @return WP_REST_Response
	 */
	public function event_types() {
		if ( ! GudCal_Options::has_api_key() ) {
			return rest_ensure_response(
				array(
					'configured' => false,
					'eventTypes' => array(),
				)
			);
		}

		$client = new GudCal_API_Client();
		$types  = $client->get_event_types();
		if ( is_wp_error( $types ) ) {
			return new WP_Error(
				$types->get_error_code(),
				$types->get_error_message(),
				array( 'status' => 502 )
			);
		}

		return rest_ensure_response(
			array(
				'configured' => true,
				'eventTypes' => $types,
			)
		);
	}

	/**
	 * Connection check used by the settings page (REST alternative to admin-ajax).
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function test_connection() {
		$client = new GudCal_API_Client();
		$me     = $client->get_me( true );
		if ( is_wp_error( $me ) ) {
			return new WP_Error(
				$me->get_error_code(),
				$me->get_error_message(),
				array( 'status' => 400 )
			);
		}

		return rest_ensure_response(
			array(
				'username' => $me['username'],
				'name'     => $me['name'],
			)
		);
	}
}
