<?php
/**
 * Gutenberg block gudcal/booking.
 *
 * @package GudCal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the booking block and localises editor data.
 */
class GudCal_Block {

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'localize_editor' ), 20 );
	}

	/**
	 * Register the block from its built block.json.
	 *
	 * @return void
	 */
	public function register() {
		$block_dir = GUDCAL_PLUGIN_DIR . 'build/booking';
		if ( ! file_exists( $block_dir . '/block.json' ) ) {
			return;
		}

		register_block_type(
			$block_dir,
			array(
				'render_callback' => array( $this, 'render' ),
			)
		);

		if ( wp_script_is( 'gudcal-booking-editor-script', 'registered' ) ) {
			wp_set_script_translations( 'gudcal-booking-editor-script', 'gudcal', GUDCAL_PLUGIN_DIR . 'languages' );
		}
	}

	/**
	 * Dynamic block output.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render( $attributes ) {
		return GudCal_Embed::render( is_array( $attributes ) ? $attributes : array() );
	}

	/**
	 * Pass editor settings to the block script. The API key is never included.
	 *
	 * @return void
	 */
	public function localize_editor() {
		if ( ! wp_script_is( 'gudcal-booking-editor-script', 'registered' ) && ! wp_script_is( 'gudcal-booking-editor-script', 'enqueued' ) ) {
			return;
		}

		$payload = wp_json_encode(
			array(
				'hasApiKey'       => GudCal_Options::has_api_key(),
				'defaultUsername' => GudCal_Options::get_username(),
				'eventTypesPath'  => '/gudcal/v1/event-types',
			)
		);
		if ( false === $payload ) {
			return;
		}

		wp_add_inline_script( 'gudcal-booking-editor-script', 'window.gudcalEditor = ' . $payload . ';', 'before' );
	}
}
