<?php
/**
 * [gudcal] shortcode.
 *
 * @package GudCal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the gudcal shortcode.
 */
class GudCal_Shortcode {

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public function hooks() {
		add_shortcode( 'gudcal', array( $this, 'render' ) );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'username'     => '',
				'event'        => '',
				'mode'         => 'inline',
				'theme'        => 'auto',
				'brand_color'  => '',
				'hide_details' => '',
				'button_text'  => '',
				'button_color' => '',
				'position'     => 'bottom-right',
				'height'       => '700px',
				'width'        => '100%',
				'name'         => '',
				'email'        => '',
				'notes'        => '',
			),
			(array) $atts,
			'gudcal'
		);

		return GudCal_Embed::render( $atts );
	}
}
