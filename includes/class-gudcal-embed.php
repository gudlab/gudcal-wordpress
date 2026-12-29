<?php
/**
 * Front-end embed markup.
 *
 * @package GudCal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders inline, popup, and floating GudCal embeds.
 */
class GudCal_Embed {

	const HOST = 'https://www.gudcal.com';

	/**
	 * Normalise attributes from a block or shortcode.
	 *
	 * @param array $atts Raw attributes.
	 * @return array
	 */
	public static function normalize( $atts ) {
		$atts = is_array( $atts ) ? $atts : array();

		$username = isset( $atts['username'] ) ? GudCal_Sanitizer::username( $atts['username'] ) : '';
		if ( '' === $username ) {
			$username = GudCal_Options::get_username();
		}

		$event = '';
		if ( isset( $atts['eventSlug'] ) ) {
			$event = $atts['eventSlug'];
		} elseif ( isset( $atts['event_slug'] ) ) {
			$event = $atts['event_slug'];
		} elseif ( isset( $atts['event'] ) ) {
			$event = $atts['event'];
		}

		$hide = false;
		if ( isset( $atts['hideDetails'] ) ) {
			$hide = $atts['hideDetails'];
		} elseif ( isset( $atts['hide_details'] ) ) {
			$hide = $atts['hide_details'];
		}

		$button_text = isset( $atts['buttonText'] ) ? $atts['buttonText'] : ( isset( $atts['button_text'] ) ? $atts['button_text'] : '' );
		if ( '' === (string) $button_text ) {
			$button_text = __( 'Book a meeting', 'gudcal' );
		}

		$button_color = isset( $atts['buttonColor'] ) ? $atts['buttonColor'] : ( isset( $atts['button_color'] ) ? $atts['button_color'] : '' );
		$brand_color  = isset( $atts['brandColor'] ) ? $atts['brandColor'] : ( isset( $atts['brand_color'] ) ? $atts['brand_color'] : '' );

		return array(
			'username'     => $username,
			'event_slug'   => GudCal_Sanitizer::event_slug( $event ),
			'mode'         => GudCal_Sanitizer::mode( isset( $atts['mode'] ) ? $atts['mode'] : 'inline' ),
			'theme'        => GudCal_Sanitizer::theme( isset( $atts['theme'] ) ? $atts['theme'] : 'auto' ),
			'brand_color'  => GudCal_Sanitizer::hex_color( $brand_color ),
			'hide_details' => GudCal_Sanitizer::boolean( $hide ),
			'button_text'  => GudCal_Sanitizer::button_text( $button_text ),
			'button_color' => GudCal_Sanitizer::hex_color( $button_color ),
			'position'     => GudCal_Sanitizer::position( isset( $atts['position'] ) ? $atts['position'] : 'bottom-right' ),
			'height'       => GudCal_Sanitizer::height( isset( $atts['height'] ) ? $atts['height'] : '700px' ),
			'width'        => GudCal_Sanitizer::width( isset( $atts['width'] ) ? $atts['width'] : '100%' ),
			'name'         => isset( $atts['name'] ) ? sanitize_text_field( (string) $atts['name'] ) : '',
			'email'        => isset( $atts['email'] ) ? sanitize_email( (string) $atts['email'] ) : '',
			'notes'        => isset( $atts['notes'] ) ? sanitize_textarea_field( (string) $atts['notes'] ) : '',
		);
	}

	/**
	 * Render embed HTML and enqueue the hosted script.
	 *
	 * @param array $atts Raw attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = self::normalize( $atts );

		if ( '' === $atts['username'] ) {
			if ( current_user_can( 'edit_posts' ) ) {
				return '<p class="gudcal-missing-username">' . esc_html__( 'Set a GudCal username in Settings → GudCal, or on this block or shortcode.', 'gudcal' ) . '</p>';
			}

			return '';
		}

		GudCal_Assets::enqueue_embed();

		switch ( $atts['mode'] ) {
			case 'popup':
				return self::render_popup( $atts );
			case 'floating':
				return self::render_floating( $atts );
			default:
				return self::render_inline( $atts );
		}
	}

	/**
	 * Iframe URL used as a noscript fallback.
	 *
	 * @param array $atts Normalised attributes.
	 * @return string
	 */
	public static function iframe_url( array $atts ) {
		$path = rawurlencode( $atts['username'] );
		if ( '' !== $atts['event_slug'] ) {
			$path .= '/' . rawurlencode( $atts['event_slug'] );
		}

		$args = array(
			'embed' => 'true',
		);
		if ( 'auto' !== $atts['theme'] ) {
			$args['theme'] = $atts['theme'];
		}
		$digits = GudCal_Sanitizer::hex_color_digits( $atts['brand_color'] );
		if ( '' !== $digits ) {
			$args['brandColor'] = $digits;
		}
		if ( $atts['hide_details'] ) {
			$args['hideDetails'] = '1';
		}
		if ( '' !== $atts['name'] ) {
			$args['name'] = $atts['name'];
		}
		if ( '' !== $atts['email'] ) {
			$args['email'] = $atts['email'];
		}
		if ( '' !== $atts['notes'] ) {
			$args['notes'] = $atts['notes'];
		}

		return add_query_arg( $args, self::HOST . '/' . $path );
	}

	/**
	 * Whether guest prefill is set.
	 *
	 * @param array $atts Normalised attributes.
	 * @return bool
	 */
	private static function has_prefill( array $atts ) {
		return '' !== $atts['name'] || '' !== $atts['email'] || '' !== $atts['notes'];
	}

	/**
	 * Whether embed.js data attributes are enough, or the JS API is required.
	 *
	 * Data attributes cover username, event, and theme. Prefill, brand colour,
	 * and hideDetails need GudCal.inline() / GudCal.popup().
	 *
	 * @param array $atts Normalised attributes.
	 * @return bool
	 */
	private static function uses_js_api( array $atts ) {
		if ( self::has_prefill( $atts ) ) {
			return true;
		}
		if ( '' !== $atts['brand_color'] ) {
			return true;
		}
		if ( $atts['hide_details'] ) {
			return true;
		}

		return false;
	}

	/**
	 * Inline calendar.
	 *
	 * @param array $atts Normalised attributes.
	 * @return string
	 */
	private static function render_inline( array $atts ) {
		$id     = self::unique_id( 'gudcal-inline-' );
		$height = 'auto' === $atts['height'] ? '700px' : $atts['height'];
		$style  = 'width:' . $atts['width'] . ';min-height:300px;height:' . $height . ';';

		$html  = '<div class="gudcal-embed gudcal-embed--inline" id="' . esc_attr( $id ) . '"';
		$html .= ' style="' . esc_attr( $style ) . '"';
		if ( ! self::uses_js_api( $atts ) ) {
			$html .= self::data_attributes( $atts, 'inline' );
		}
		$html .= '>';
		$html .= '<noscript>' . self::iframe_markup( $atts, $height ) . '</noscript>';
		$html .= '</div>';

		if ( self::uses_js_api( $atts ) ) {
			self::add_boot_script(
				'inline',
				array_merge(
					self::js_options( $atts ),
					array(
						'target' => '#' . $id,
						'width'  => $atts['width'],
						'height' => $atts['height'],
					)
				)
			);
		}

		return $html;
	}

	/**
	 * Popup trigger button.
	 *
	 * @param array $atts Normalised attributes.
	 * @return string
	 */
	private static function render_popup( array $atts ) {
		$id    = self::unique_id( 'gudcal-popup-' );
		$style = '';
		if ( '' !== $atts['button_color'] ) {
			$style = 'background-color:' . $atts['button_color'] . ';color:#fff;border:0;padding:0.6em 1.1em;cursor:pointer;';
		}

		$html = '<button type="button" class="gudcal-embed gudcal-embed--popup wp-element-button" id="' . esc_attr( $id ) . '"';
		if ( '' !== $style ) {
			$html .= ' style="' . esc_attr( $style ) . '"';
		}
		if ( ! self::uses_js_api( $atts ) ) {
			$html .= self::data_attributes( $atts, 'popup' );
		}
		$html .= '>';
		$html .= esc_html( $atts['button_text'] );
		$html .= '</button>';

		if ( self::uses_js_api( $atts ) ) {
			self::add_boot_script(
				'popup',
				array_merge(
					self::js_options( $atts ),
					array(
						'trigger'    => '#' . $id,
						'buttonText' => $atts['button_text'],
					)
				)
			);
		}

		return $html;
	}

	/**
	 * Floating button via GudCal.floatingButton().
	 *
	 * @param array $atts Normalised attributes.
	 * @return string
	 */
	private static function render_floating( array $atts ) {
		$options = array_merge(
			self::js_options( $atts ),
			array(
				'buttonText'  => $atts['button_text'],
				'buttonColor' => '' !== $atts['button_color'] ? $atts['button_color'] : '#0069FF',
				'position'    => $atts['position'],
			)
		);
		self::add_boot_script( 'floatingButton', $options );

		$link = self::HOST . '/' . rawurlencode( $atts['username'] );
		if ( '' !== $atts['event_slug'] ) {
			$link .= '/' . rawurlencode( $atts['event_slug'] );
		}

		return '<noscript><p class="gudcal-embed gudcal-embed--floating-fallback"><a href="' . esc_url( $link ) . '">' . esc_html( $atts['button_text'] ) . '</a></p></noscript>';
	}

	/**
	 * Data attributes consumed by embed.js auto-init.
	 *
	 * @param array  $atts Normalised attributes.
	 * @param string $kind inline or popup.
	 * @return string
	 */
	private static function data_attributes( array $atts, $kind ) {
		$attr  = '';
		$name  = 'popup' === $kind ? 'data-gudcal-popup' : 'data-gudcal';
		$attr .= ' ' . $name . '="' . esc_attr( $atts['username'] ) . '"';
		if ( '' !== $atts['event_slug'] ) {
			$attr .= ' data-event="' . esc_attr( $atts['event_slug'] ) . '"';
		}
		$attr .= ' data-theme="' . esc_attr( $atts['theme'] ) . '"';
		if ( '' !== $atts['brand_color'] ) {
			$attr .= ' data-brand-color="' . esc_attr( $atts['brand_color'] ) . '"';
		}
		if ( $atts['hide_details'] ) {
			$attr .= ' data-hide-details="true"';
		}

		return $attr;
	}

	/**
	 * Options object for GudCal.inline / popup / floatingButton.
	 *
	 * @param array $atts Normalised attributes.
	 * @return array
	 */
	private static function js_options( array $atts ) {
		$options = array(
			'username' => $atts['username'],
			'theme'    => $atts['theme'],
		);
		if ( '' !== $atts['event_slug'] ) {
			$options['eventSlug'] = $atts['event_slug'];
		}
		if ( '' !== $atts['brand_color'] ) {
			$options['brandColor'] = $atts['brand_color'];
		}
		if ( $atts['hide_details'] ) {
			$options['hideDetails'] = true;
		}
		$prefill = array();
		if ( '' !== $atts['name'] ) {
			$prefill['name'] = $atts['name'];
		}
		if ( '' !== $atts['email'] ) {
			$prefill['email'] = $atts['email'];
		}
		if ( '' !== $atts['notes'] ) {
			$prefill['notes'] = $atts['notes'];
		}
		if ( ! empty( $prefill ) ) {
			$options['prefill'] = $prefill;
		}

		return $options;
	}

	/**
	 * Attach a boot snippet after embed.js.
	 *
	 * @param string $method JS method name.
	 * @param array  $options Method argument.
	 * @return void
	 */
	private static function add_boot_script( $method, array $options ) {
		$json = wp_json_encode( $options );
		if ( false === $json ) {
			return;
		}
		$method = preg_replace( '/[^A-Za-z]/', '', $method );
		$js     = 'window.GudCal&&window.GudCal.' . $method . '&&window.GudCal.' . $method . '(' . $json . ');';
		wp_add_inline_script( GudCal_Assets::EMBED_HANDLE, $js, 'after' );
	}

	/**
	 * Noscript iframe.
	 *
	 * @param array  $atts   Normalised attributes.
	 * @param string $height CSS height.
	 * @return string
	 */
	private static function iframe_markup( array $atts, $height ) {
		return sprintf(
			'<iframe src="%1$s" title="%2$s" loading="lazy" style="border:0;width:100%%;height:%3$s;" allow="payment; clipboard-write; fullscreen"></iframe>',
			esc_url( self::iframe_url( $atts ) ),
			esc_attr__( 'GudCal Booking', 'gudcal' ),
			esc_attr( $height )
		);
	}

	/**
	 * Unique element id.
	 *
	 * @param string $prefix Prefix.
	 * @return string
	 */
	private static function unique_id( $prefix ) {
		if ( function_exists( 'wp_unique_id' ) ) {
			return wp_unique_id( $prefix );
		}

		static $i = 0;
		++$i;

		return $prefix . $i;
	}
}
