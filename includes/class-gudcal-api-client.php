<?php
/**
 * Server-side GudCal REST client (read-only GET).
 *
 * @package GudCal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calls https://www.gudcal.com/api/v1 from PHP. Never expose the key to the browser.
 */
class GudCal_API_Client {

	const DEFAULT_BASE = 'https://www.gudcal.com/api/v1';
	const TIMEOUT      = 15;
	const CACHE_TTL    = 300;

	/**
	 * API key.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Constructor.
	 *
	 * @param string|null $api_key Key, or null to read from options.
	 */
	public function __construct( $api_key = null ) {
		$this->api_key = null === $api_key ? GudCal_Options::get_api_key() : (string) $api_key;
	}

	/**
	 * API origin. Always www; an apex redirect would drop Authorization.
	 *
	 * @return string
	 */
	public static function base_url() {
		$base = apply_filters( 'gudcal_api_base_url', self::DEFAULT_BASE );
		$base = untrailingslashit( (string) $base );

		return $base;
	}

	/**
	 * Whether a key is available.
	 *
	 * @return bool
	 */
	public function has_key() {
		return '' !== $this->api_key;
	}

	/**
	 * GET /me
	 *
	 * @param bool $force Bypass cache.
	 * @return array|WP_Error
	 */
	public function get_me( $force = false ) {
		$data = $this->get( '/me', array(), $force );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$username = '';
		if ( isset( $data['username'] ) ) {
			$username = (string) $data['username'];
		} elseif ( isset( $data['user']['username'] ) ) {
			$username = (string) $data['user']['username'];
		} elseif ( isset( $data['data']['username'] ) ) {
			$username = (string) $data['data']['username'];
		}

		return array(
			'username' => GudCal_Sanitizer::username( $username ),
			'name'     => isset( $data['name'] ) ? sanitize_text_field( (string) $data['name'] ) : '',
			'email'    => isset( $data['email'] ) ? sanitize_email( (string) $data['email'] ) : '',
			'timezone' => isset( $data['timezone'] ) ? sanitize_text_field( (string) $data['timezone'] ) : '',
		);
	}

	/**
	 * GET /event-types
	 *
	 * @param bool $force Bypass cache.
	 * @return array|WP_Error List of event types, or error.
	 */
	public function get_event_types( $force = false ) {
		$data = $this->get( '/event-types', array(), $force );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$list = array();
		if ( isset( $data['eventTypes'] ) && is_array( $data['eventTypes'] ) ) {
			$list = $data['eventTypes'];
		} elseif ( isset( $data['event_types'] ) && is_array( $data['event_types'] ) ) {
			$list = $data['event_types'];
		} elseif ( self::is_list( $data ) ) {
			$list = $data;
		}

		$out = array();
		foreach ( $list as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$slug  = isset( $item['slug'] ) ? GudCal_Sanitizer::event_slug( $item['slug'] ) : '';
			$title = '';
			if ( isset( $item['title'] ) ) {
				$title = sanitize_text_field( (string) $item['title'] );
			} elseif ( isset( $item['name'] ) ) {
				$title = sanitize_text_field( (string) $item['name'] );
			}
			$active = true;
			if ( isset( $item['isActive'] ) ) {
				$active = (bool) $item['isActive'];
			} elseif ( isset( $item['is_active'] ) ) {
				$active = (bool) $item['is_active'];
			}
			$out[] = array(
				'slug'     => $slug,
				'title'    => $title,
				'duration' => isset( $item['duration'] ) ? absint( $item['duration'] ) : 0,
				'isActive' => $active,
			);
		}

		return $out;
	}

	/**
	 * GET /bookings
	 *
	 * @param string $filter upcoming|past|all|cancelled|pending.
	 * @param int    $limit  Page size.
	 * @param bool   $force  Bypass cache.
	 * @return array|WP_Error { bookings, total, limit, offset }
	 */
	public function get_bookings( $filter = 'upcoming', $limit = 10, $force = false ) {
		$filter = GudCal_Sanitizer::booking_filter( $filter );
		$limit  = max( 1, min( 100, absint( $limit ) ) );

		$data = $this->get(
			'/bookings',
			array(
				'filter' => $filter,
				'limit'  => $limit,
			),
			$force,
			'bookings_' . $filter . '_' . $limit
		);
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$bookings       = array();
		$total          = 0;
		$offset         = 0;
		$returned_limit = $limit;

		if ( isset( $data['bookings'] ) && is_array( $data['bookings'] ) ) {
			$bookings       = $data['bookings'];
			$total          = isset( $data['total'] ) ? absint( $data['total'] ) : count( $bookings );
			$returned_limit = isset( $data['limit'] ) ? absint( $data['limit'] ) : $limit;
			$offset         = isset( $data['offset'] ) ? absint( $data['offset'] ) : 0;
		} elseif ( self::is_list( $data ) ) {
			$bookings = $data;
			$total    = count( $bookings );
		}

		$normalized = array();
		foreach ( $bookings as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$normalized[] = self::normalize_booking( $item );
		}

		return array(
			'bookings' => $normalized,
			'total'    => $total,
			'limit'    => $returned_limit,
			'offset'   => $offset,
		);
	}

	/**
	 * Drop cached API responses for a key.
	 *
	 * @param string $api_key API key whose cache to clear.
	 * @return void
	 */
	public static function flush_cache( $api_key ) {
		if ( '' === (string) $api_key ) {
			return;
		}
		$hash = md5( (string) $api_key );
		delete_transient( 'gudcal_me_' . $hash );
		delete_transient( 'gudcal_event_types_' . $hash );

		$filters = array( 'upcoming', 'past', 'all', 'cancelled', 'pending' );
		$limits  = array( 5, 10, 20, 50 );
		foreach ( $filters as $filter ) {
			foreach ( $limits as $limit ) {
				delete_transient( 'gudcal_bookings_' . $filter . '_' . $limit . '_' . $hash );
			}
		}
	}

	/**
	 * Perform a GET request with a short-lived transient cache.
	 *
	 * @param string $path        Path beginning with /.
	 * @param array  $query       Query args.
	 * @param bool   $force       Bypass cache.
	 * @param string $cache_slug  Cache key suffix; default is the path.
	 * @return array|WP_Error Decoded JSON object/list.
	 */
	private function get( $path, $query = array(), $force = false, $cache_slug = '' ) {
		if ( '' === $this->api_key ) {
			return new WP_Error( 'gudcal_no_key', __( 'No GudCal API key is stored.', 'gudcal' ) );
		}

		$slug      = '' !== $cache_slug ? $cache_slug : ltrim( $path, '/' );
		$slug      = preg_replace( '/[^a-z0-9_]/', '_', strtolower( $slug ) );
		$cache_key = 'gudcal_' . $slug . '_' . md5( $this->api_key );

		if ( ! $force ) {
			$cached = get_transient( $cache_key );
			if ( false !== $cached && is_array( $cached ) ) {
				return $cached;
			}
		}

		$url = self::base_url() . $path;
		if ( ! empty( $query ) ) {
			$url = add_query_arg( $query, $url );
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => self::TIMEOUT,
				'redirection' => 0,
				'headers'     => array(
					'Authorization' => 'Bearer ' . $this->api_key,
					'Accept'        => 'application/json',
					'User-Agent'    => 'GudCal-WordPress/' . GUDCAL_VERSION,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'gudcal_api_http',
				sprintf(
					/* translators: %s: transport error */
					__( 'Could not reach GudCal: %s', 'gudcal' ),
					$response->get_error_message()
				)
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( $code < 200 || $code >= 300 ) {
			$message = __( 'GudCal API request failed.', 'gudcal' );
			if ( is_array( $data ) && isset( $data['error'] ) ) {
				$message = sanitize_text_field( (string) $data['error'] );
			} elseif ( 401 === $code ) {
				$message = __( 'GudCal rejected the API key.', 'gudcal' );
			}

			return new WP_Error( 'gudcal_api_http', $message, array( 'status' => $code ) );
		}

		if ( ! is_array( $data ) ) {
			return new WP_Error( 'gudcal_api_json', __( 'GudCal returned a response that was not JSON.', 'gudcal' ) );
		}

		set_transient( $cache_key, $data, self::CACHE_TTL );

		return $data;
	}

	/**
	 * Whether an array is a JSON list (0-indexed).
	 *
	 * @param mixed $data Decoded JSON.
	 * @return bool
	 */
	private static function is_list( $data ) {
		if ( ! is_array( $data ) ) {
			return false;
		}

		return array_values( $data ) === $data;
	}

	/**
	 * Normalise one booking record.
	 *
	 * @param array $item Raw booking.
	 * @return array
	 */
	private static function normalize_booking( array $item ) {
		$start = '';
		if ( isset( $item['startTime'] ) ) {
			$start = (string) $item['startTime'];
		} elseif ( isset( $item['start_time'] ) ) {
			$start = (string) $item['start_time'];
		}

		$end = '';
		if ( isset( $item['endTime'] ) ) {
			$end = (string) $item['endTime'];
		} elseif ( isset( $item['end_time'] ) ) {
			$end = (string) $item['end_time'];
		}

		$guest = '';
		if ( isset( $item['guestName'] ) ) {
			$guest = (string) $item['guestName'];
		} elseif ( isset( $item['guest_name'] ) ) {
			$guest = (string) $item['guest_name'];
		}

		$email = '';
		if ( isset( $item['guestEmail'] ) ) {
			$email = (string) $item['guestEmail'];
		} elseif ( isset( $item['guest_email'] ) ) {
			$email = (string) $item['guest_email'];
		}

		$event = '';
		if ( isset( $item['eventType'] ) ) {
			$event = (string) $item['eventType'];
		} elseif ( isset( $item['event_type'] ) ) {
			$event = (string) $item['event_type'];
		} elseif ( isset( $item['title'] ) ) {
			$event = (string) $item['title'];
		}

		return array(
			'uid'        => isset( $item['uid'] ) ? sanitize_text_field( (string) $item['uid'] ) : '',
			'eventType'  => sanitize_text_field( $event ),
			'eventSlug'  => isset( $item['eventSlug'] ) ? GudCal_Sanitizer::event_slug( $item['eventSlug'] ) : ( isset( $item['event_slug'] ) ? GudCal_Sanitizer::event_slug( $item['event_slug'] ) : '' ),
			'guestName'  => sanitize_text_field( $guest ),
			'guestEmail' => sanitize_email( $email ),
			'startTime'  => sanitize_text_field( $start ),
			'endTime'    => sanitize_text_field( $end ),
			'status'     => isset( $item['status'] ) ? sanitize_text_field( (string) $item['status'] ) : '',
		);
	}
}
