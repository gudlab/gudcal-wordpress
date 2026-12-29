<?php
/**
 * PHPUnit bootstrap. Loads plugin classes with WordPress function stubs.
 *
 * @package GudCal
 */

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/' );
}
if ( ! defined( 'GUDCAL_VERSION' ) ) {
	define( 'GUDCAL_VERSION', '1.0.0' );
}
if ( ! defined( 'GUDCAL_PLUGIN_FILE' ) ) {
	define( 'GUDCAL_PLUGIN_FILE', dirname( __DIR__ ) . '/gudcal.php' );
}
if ( ! defined( 'GUDCAL_PLUGIN_DIR' ) ) {
	define( 'GUDCAL_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
}
if ( ! defined( 'GUDCAL_PLUGIN_URL' ) ) {
	define( 'GUDCAL_PLUGIN_URL', 'https://example.com/wp-content/plugins/gudcal/' );
}
if ( ! defined( 'GUDCAL_PLUGIN_BASENAME' ) ) {
	define( 'GUDCAL_PLUGIN_BASENAME', 'gudcal/gudcal.php' );
}

if ( ! class_exists( 'WP_Error' ) ) {
	/**
	 * Minimal WP_Error stand-in for unit tests.
	 */
	class WP_Error {
		/**
		 * @var string
		 */
		public $code;

		/**
		 * @var string
		 */
		public $message;

		/**
		 * @var mixed
		 */
		public $data;

		/**
		 * @param string $code    Code.
		 * @param string $message Message.
		 * @param mixed  $data    Data.
		 */
		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = $code;
			$this->message = $message;
			$this->data    = $data;
		}

		/**
		 * @return string
		 */
		public function get_error_code() {
			return $this->code;
		}

		/**
		 * @return string
		 */
		public function get_error_message() {
			return $this->message;
		}

		/**
		 * @return mixed
		 */
		public function get_error_data() {
			return $this->data;
		}
	}
}

require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-sanitizer.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-options.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-api-client.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-assets.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-embed.php';
require_once GUDCAL_PLUGIN_DIR . 'includes/class-gudcal-shortcode.php';
require_once __DIR__ . '/class-gudcal-test-case.php';
