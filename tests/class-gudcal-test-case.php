<?php
/**
 * Shared PHPUnit case with Brain Monkey WordPress stubs.
 *
 * @package GudCal
 */

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

/**
 * Base test case.
 */
abstract class GudCal_Test_Case extends TestCase {

	/**
	 * Captured inline scripts.
	 *
	 * @var string[]
	 */
	protected $inline_scripts = array();

	/**
	 * Enqueued script handles.
	 *
	 * @var string[]
	 */
	protected $enqueued = array();

	/**
	 * Transient store.
	 *
	 * @var array
	 */
	protected $transients = array();

	/**
	 * Option store.
	 *
	 * @var array
	 */
	protected $options = array();

	/**
	 * Last wp_remote_get call.
	 *
	 * @var array|null
	 */
	protected $last_remote_get = null;

	/**
	 * Queued remote responses.
	 *
	 * @var array
	 */
	protected $remote_queue = array();

	/**
	 * Set up Brain Monkey and default stubs.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->inline_scripts  = array();
		$this->enqueued        = array();
		$this->transients      = array();
		$this->options         = array();
		$this->last_remote_get = null;
		$this->remote_queue    = array();

		Functions\when( '__' )->returnArg();
		Functions\when( 'esc_html__' )->returnArg();
		Functions\when( 'esc_attr__' )->returnArg();
		Functions\when( 'esc_html' )->alias( 'htmlspecialchars' );
		Functions\when( 'esc_attr' )->alias( 'htmlspecialchars' );
		Functions\when( 'esc_url' )->alias(
			static function ( $url ) {
				return htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' );
			}
		);
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'sanitize_text_field' )->alias(
			static function ( $value ) {
				return trim( wp_strip_all_tags_stub( (string) $value ) );
			}
		);
		Functions\when( 'sanitize_textarea_field' )->alias(
			static function ( $value ) {
				return trim( wp_strip_all_tags_stub( (string) $value ) );
			}
		);
		Functions\when( 'sanitize_email' )->alias(
			static function ( $value ) {
				$value = strtolower( trim( (string) $value ) );
				return filter_var( $value, FILTER_VALIDATE_EMAIL ) ? $value : '';
			}
		);
		Functions\when( 'absint' )->alias(
			static function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'untrailingslashit' )->alias(
			static function ( $value ) {
				return rtrim( (string) $value, '/\\' );
			}
		);
		Functions\when( 'apply_filters' )->alias(
			static function ( $tag, $value ) {
				return $value;
			}
		);
		Functions\when( 'is_wp_error' )->alias(
			static function ( $thing ) {
				return $thing instanceof WP_Error;
			}
		);
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( 'wp_unique_id' )->alias(
			static function ( $prefix = '' ) {
				static $n = 0;
				++$n;
				return $prefix . $n;
			}
		);
		Functions\when( 'add_query_arg' )->alias(
			static function ( $args, $url ) {
				$sep = false !== strpos( $url, '?' ) ? '&' : '?';
				return $url . $sep . http_build_query( $args );
			}
		);
		Functions\when( 'shortcode_atts' )->alias(
			static function ( $pairs, $atts ) {
				$atts = (array) $atts;
				$out  = array();
				foreach ( $pairs as $key => $default ) {
					$out[ $key ] = array_key_exists( $key, $atts ) ? $atts[ $key ] : $default;
				}
				return $out;
			}
		);
		Functions\when( 'wp_enqueue_script' )->alias(
			function ( $handle ) {
				$this->enqueued[] = $handle;
			}
		);
		Functions\when( 'wp_add_inline_script' )->alias(
			function ( $handle, $data ) {
				$this->inline_scripts[] = $data;
			}
		);

		$test = $this;
		Functions\when( 'get_option' )->alias(
			static function ( $name, $default = false ) use ( $test ) {
				return array_key_exists( $name, $test->options ) ? $test->options[ $name ] : $default;
			}
		);
		Functions\when( 'update_option' )->alias(
			static function ( $name, $value ) use ( $test ) {
				$test->options[ $name ] = $value;
				return true;
			}
		);
		Functions\when( 'delete_option' )->alias(
			static function ( $name ) use ( $test ) {
				unset( $test->options[ $name ] );
				return true;
			}
		);
		Functions\when( 'add_option' )->alias(
			static function ( $name, $value ) use ( $test ) {
				$test->options[ $name ] = $value;
				return true;
			}
		);
		Functions\when( 'get_transient' )->alias(
			static function ( $name ) use ( $test ) {
				return array_key_exists( $name, $test->transients ) ? $test->transients[ $name ] : false;
			}
		);
		Functions\when( 'set_transient' )->alias(
			static function ( $name, $value ) use ( $test ) {
				$test->transients[ $name ] = $value;
				return true;
			}
		);
		Functions\when( 'delete_transient' )->alias(
			static function ( $name ) use ( $test ) {
				unset( $test->transients[ $name ] );
				return true;
			}
		);
		Functions\when( 'delete_site_transient' )->alias(
			static function ( $name ) use ( $test ) {
				unset( $test->transients[ $name ] );
				return true;
			}
		);
		Functions\when( 'wp_remote_get' )->alias(
			function ( $url, $args = array() ) {
				$this->last_remote_get = array(
					'url'  => $url,
					'args' => $args,
				);
				if ( empty( $this->remote_queue ) ) {
					return new WP_Error( 'http_request_failed', 'No stubbed response' );
				}
				return array_shift( $this->remote_queue );
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->alias(
			static function ( $response ) {
				if ( ! is_array( $response ) ) {
					return 0;
				}
				return isset( $response['response']['code'] ) ? (int) $response['response']['code'] : 0;
			}
		);
		Functions\when( 'wp_remote_retrieve_body' )->alias(
			static function ( $response ) {
				if ( ! is_array( $response ) ) {
					return '';
				}
				return isset( $response['body'] ) ? (string) $response['body'] : '';
			}
		);
	}

	/**
	 * Tear down Brain Monkey.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Queue a JSON HTTP response for wp_remote_get.
	 *
	 * @param mixed $body Body (array is JSON-encoded).
	 * @param int   $code Status code.
	 * @return void
	 */
	protected function queue_response( $body, $code = 200 ) {
		$this->remote_queue[] = array(
			'response' => array( 'code' => $code ),
			'body'     => is_string( $body ) ? $body : wp_json_encode( $body ),
		);
	}
}

if ( ! function_exists( 'wp_strip_all_tags_stub' ) ) {
	/**
	 * Strip tags for tests.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	function wp_strip_all_tags_stub( $value ) {
		return trim( wp_strip_all_tags( $value ) );
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	/**
	 * @param string $string String.
	 * @return string
	 */
	function wp_strip_all_tags( $string ) {
		$string = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $string );
		return trim( strip_tags( $string ) );
	}
}
