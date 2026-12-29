<?php
/**
 * Plugin bootstrap.
 *
 * @package GudCal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads textdomain and feature classes.
 */
class GudCal_Plugin {

	/**
	 * Singleton.
	 *
	 * @var GudCal_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return GudCal_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_filter( 'plugin_action_links_' . GUDCAL_PLUGIN_BASENAME, array( $this, 'action_links' ) );

		( new GudCal_Assets() )->hooks();
		( new GudCal_Shortcode() )->hooks();
		( new GudCal_Block() )->hooks();
		( new GudCal_REST() )->hooks();
		( new GudCal_Settings() )->hooks();
		( new GudCal_Dashboard_Widget() )->hooks();
	}

	/**
	 * Load translations for non-directory installs. wordpress.org supplies them automatically.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'gudcal',
			false,
			dirname( GUDCAL_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Settings link on the plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=gudcal' );
		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'gudcal' ) . '</a>'
		);

		return $links;
	}
}
