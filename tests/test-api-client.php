<?php
/**
 * Tests for GudCal_API_Client.
 *
 * @package GudCal
 */

/**
 * API client tests with mocked wp_remote_get.
 */
class Test_GudCal_API_Client extends GudCal_Test_Case {

	public function test_missing_key_returns_error() {
		$client = new GudCal_API_Client( '' );
		$result = $client->get_me();
		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'gudcal_no_key', $result->get_error_code() );
	}

	public function test_get_me_uses_www_and_bearer() {
		$this->queue_response(
			array(
				'username' => 'tim',
				'name'     => 'Tim',
				'email'    => 'tim@example.com',
			)
		);
		$client = new GudCal_API_Client( 'gck_testkey' );
		$result = $client->get_me( true );

		$this->assertIsArray( $result );
		$this->assertSame( 'tim', $result['username'] );
		$this->assertNotNull( $this->last_remote_get );
		$this->assertSame( 'https://www.gudcal.com/api/v1/me', $this->last_remote_get['url'] );
		$this->assertSame( 0, $this->last_remote_get['args']['redirection'] );
		$this->assertSame( 'Bearer gck_testkey', $this->last_remote_get['args']['headers']['Authorization'] );
	}

	public function test_get_me_never_puts_key_in_url() {
		$this->queue_response( array( 'username' => 'tim' ) );
		$client = new GudCal_API_Client( 'gck_secretvalue' );
		$client->get_me( true );
		$this->assertStringNotContainsString( 'gck_secretvalue', $this->last_remote_get['url'] );
	}

	public function test_event_types_normalise_list() {
		$this->queue_response(
			array(
				array(
					'slug'     => 'intro-call',
					'title'    => 'Intro',
					'duration' => 30,
					'isActive' => true,
				),
				array(
					'slug'      => 'old',
					'title'     => 'Old',
					'duration'  => 15,
					'is_active' => false,
				),
			)
		);
		$client = new GudCal_API_Client( 'gck_x' );
		$types  = $client->get_event_types( true );
		$this->assertCount( 2, $types );
		$this->assertSame( 'intro-call', $types[0]['slug'] );
		$this->assertFalse( $types[1]['isActive'] );
	}

	public function test_bookings_object_and_bare_array() {
		$this->queue_response(
			array(
				'bookings' => array(
					array(
						'uid'        => 'abc',
						'eventType'  => 'Intro',
						'guestName'  => 'Sam',
						'guestEmail' => 'sam@example.com',
						'startTime'  => '2026-01-15T14:00:00.000Z',
						'status'     => 'CONFIRMED',
					),
				),
				'total'  => 3,
				'limit'  => 5,
				'offset' => 0,
			)
		);
		$client = new GudCal_API_Client( 'gck_x' );
		$first  = $client->get_bookings( 'upcoming', 5, true );
		$this->assertSame( 3, $first['total'] );
		$this->assertSame( 'Sam', $first['bookings'][0]['guestName'] );
		$this->assertSame( 'sam@example.com', $first['bookings'][0]['guestEmail'] );

		$this->queue_response(
			array(
				array(
					'uid'         => 'def',
					'event_type'  => 'Chat',
					'guest_name'  => 'Alex',
					'start_time'  => '2026-02-01T10:00:00.000Z',
				),
			)
		);
		$second = $client->get_bookings( 'past', 5, true );
		$this->assertSame( 1, $second['total'] );
		$this->assertSame( 'Alex', $second['bookings'][0]['guestName'] );
		$this->assertSame( 'Chat', $second['bookings'][0]['eventType'] );
	}

	public function test_unauthorized_returns_error_and_skips_cache() {
		$this->queue_response( array( 'error' => 'Unauthorized' ), 401 );
		$client = new GudCal_API_Client( 'gck_bad' );
		$result = $client->get_me( true );
		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'gudcal_api_http', $result->get_error_code() );
		$this->assertEmpty( $this->transients );
	}

	public function test_caches_successful_me() {
		$this->queue_response( array( 'username' => 'tim' ) );
		$client = new GudCal_API_Client( 'gck_x' );
		$first  = $client->get_me();
		$this->assertSame( 'tim', $first['username'] );
		$this->assertNotEmpty( $this->transients );
		$this->remote_queue = array();
		$second             = $client->get_me();
		$this->assertSame( 'tim', $second['username'] );
	}

	public function test_mask_api_key() {
		$this->assertSame( 'gck_••••••••wxyz', GudCal_Options::mask_api_key( 'gck_12345678wxyz' ) );
		$this->assertSame( '', GudCal_Options::mask_api_key( '' ) );
	}

	public function test_successful_get_tracks_transient_key() {
		$this->queue_response( array( 'username' => 'tim' ) );
		$client = new GudCal_API_Client( 'gck_x' );
		$client->get_me();
		$keys = GudCal_Options::get_transient_keys();
		$this->assertNotEmpty( $keys );
		$this->assertStringContainsString( md5( 'gck_x' ), $keys[0] );
		$this->assertArrayHasKey( $keys[0], $this->transients );
	}

	public function test_flush_cache_deletes_tracked_transient() {
		$this->queue_response( array( 'username' => 'tim' ) );
		$client = new GudCal_API_Client( 'gck_x' );
		$client->get_me();
		$this->assertNotEmpty( $this->transients );
		GudCal_API_Client::flush_cache( 'gck_x' );
		$this->assertEmpty( $this->transients );
		$this->assertSame( array(), GudCal_Options::get_transient_keys() );
	}

	public function test_uninstall_file_has_no_direct_sql() {
		$src = file_get_contents( dirname( __DIR__ ) . '/uninstall.php' );
		$this->assertIsString( $src );
		$this->assertStringNotContainsString( '$wpdb', $src );
		$this->assertStringContainsString( 'GudCal_Options::delete_all', $src );
	}

	public function test_delete_all_clears_options_and_transients() {
		$this->queue_response( array( 'username' => 'tim' ) );
		GudCal_Options::set_username( 'jane' );
		GudCal_Options::set_api_key( 'gck_x' );
		$client = new GudCal_API_Client( 'gck_x' );
		$client->get_me();
		$this->assertNotEmpty( $this->transients );
		GudCal_Options::delete_all();
		$this->assertEmpty( $this->transients );
		$this->assertSame( '', GudCal_Options::get_username() );
		$this->assertSame( '', GudCal_Options::get_api_key() );
		$this->assertSame( array(), GudCal_Options::get_transient_keys() );
	}
}
