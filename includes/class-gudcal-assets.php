<?php
/**
 * Script and style registration.
 *
 * @package GudCal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the hosted embed script and admin assets.
 */
class GudCal_Assets {

	const EMBED_HANDLE = 'gudcal-embed';
	const DEFAULT_SRC  = 'https://www.gudcal.com/embed.js';

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'init', array( $this, 'register_embed' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin' ) );
	}

	/**
	 * Register (do not enqueue) the GudCal embed script.
	 *
	 * Strategy is async to match the GudCal embedding docs (script tag uses async).
	 *
	 * @return void
	 */
	public function register_embed() {
		wp_register_script(
			self::EMBED_HANDLE,
			self::embed_src(),
			array(),
			GUDCAL_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'async',
			)
		);
	}

	/**
	 * Hosted embed script URL. Always www; the apex host 307s.
	 *
	 * @return string
	 */
	public static function embed_src() {
		$src = apply_filters( 'gudcal_embed_script_url', self::DEFAULT_SRC );

		return esc_url_raw( (string) $src );
	}

	/**
	 * Enqueue the embed script on a page that actually uses a block or shortcode.
	 *
	 * @return void
	 */
	public static function enqueue_embed() {
		wp_enqueue_script( self::EMBED_HANDLE );
	}

	/**
	 * Settings page scripts.
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public function enqueue_admin( $hook ) {
		if ( 'settings_page_gudcal' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'gudcal-admin',
			GUDCAL_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			GUDCAL_VERSION
		);

		wp_enqueue_script(
			'gudcal-admin',
			GUDCAL_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			GUDCAL_VERSION,
			true
		);

		wp_localize_script(
			'gudcal-admin',
			'gudcalSettings',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'gudcal_test_connection' ),
				'testing'   => __( 'Checking…', 'gudcal' ),
				/* translators: %s: GudCal username */
				'connected' => __( 'Connected as %s.', 'gudcal' ),
				'failed'    => __( 'Could not reach GudCal. Check the API key and try again.', 'gudcal' ),
			)
		);
	}
}
