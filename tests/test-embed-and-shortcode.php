<?php
/**
 * Tests for embed markup, shortcode sanitising, and escaping.
 *
 * @package GudCal
 */

/**
 * Embed and shortcode tests.
 */
class Test_GudCal_Embed_And_Shortcode extends GudCal_Test_Case {

	public function test_iframe_url_uses_www_and_embed_true() {
		$url = GudCal_Embed::iframe_url(
			GudCal_Embed::normalize(
				array(
					'username'    => 'jane',
					'event'       => 'intro-call',
					'theme'       => 'light',
					'brand_color' => '#0069FF',
					'hide_details'=> '1',
					'name'        => 'Sam Lee',
					'email'       => 'sam@example.com',
				)
			)
		);

		$this->assertStringStartsWith( 'https://www.gudcal.com/jane/intro-call?', $url );
		$this->assertStringContainsString( 'embed=true', $url );
		$this->assertStringContainsString( 'theme=light', $url );
		$this->assertStringContainsString( 'brandColor=0069ff', $url );
		$this->assertStringContainsString( 'hideDetails=1', $url );
		$this->assertStringContainsString( 'name=Sam+Lee', $url );
		$this->assertStringContainsString( 'email=sam%40example.com', $url );
	}

	public function test_inline_uses_data_attributes_and_enqueues_script() {
		$html = GudCal_Embed::render(
			array(
				'username' => 'jane',
				'event'    => 'intro-call',
				'mode'     => 'inline',
				'theme'    => 'auto',
			)
		);

		$this->assertStringContainsString( 'data-gudcal="jane"', $html );
		$this->assertStringContainsString( 'data-event="intro-call"', $html );
		$this->assertStringContainsString( 'data-theme="auto"', $html );
		$this->assertStringContainsString( '<noscript>', $html );
		$this->assertStringContainsString( 'gudcal.com/jane/intro-call', $html );
		$this->assertContains( GudCal_Assets::EMBED_HANDLE, $this->enqueued );
	}

	public function test_popup_uses_data_gudcal_popup() {
		$html = GudCal_Embed::render(
			array(
				'username'    => 'jane',
				'event'       => 'intro-call',
				'mode'        => 'popup',
				'button_text' => 'Book a meeting',
			)
		);
		$this->assertStringContainsString( 'data-gudcal-popup="jane"', $html );
		$this->assertStringContainsString( 'Book a meeting', $html );
		$this->assertStringContainsString( '<button', $html );
	}

	public function test_floating_uses_js_api() {
		$html = GudCal_Embed::render(
			array(
				'username'     => 'jane',
				'event'        => 'intro-call',
				'mode'         => 'floating',
				'button_text'  => 'Book a meeting',
				'button_color' => '#0069FF',
				'position'     => 'bottom-left',
			)
		);
		$this->assertNotEmpty( $this->inline_scripts );
		$js = implode( "\n", $this->inline_scripts );
		$this->assertStringContainsString( 'floatingButton', $js );
		$this->assertStringContainsString( 'bottom-left', $js );
		$this->assertStringContainsString( '<noscript>', $html );
	}

	public function test_shortcode_escapes_hostile_attributes() {
		$shortcode = new GudCal_Shortcode();
		$html      = $shortcode->render(
			array(
				'username'    => '"><script>alert(1)</script>',
				'event'       => 'x"onerror="alert(1)',
				'button_text' => '<img src=x onerror=alert(1)>',
				'mode'        => 'popup',
			)
		);

		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringNotContainsString( 'onerror=', $html );
		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringNotContainsString( 'alert(1)', $html );
	}

	public function test_shortcode_unknown_mode_falls_back_to_inline() {
		$shortcode = new GudCal_Shortcode();
		$html      = $shortcode->render(
			array(
				'username' => 'jane',
				'mode'     => 'javascript:alert(1)',
			)
		);
		$this->assertStringContainsString( 'data-gudcal="jane"', $html );
		$this->assertStringNotContainsString( 'javascript:', $html );
	}

	public function test_missing_username_is_empty_for_visitors() {
		$html = GudCal_Embed::render( array() );
		$this->assertSame( '', $html );
	}

	public function test_hide_details_uses_js_api() {
		$html = GudCal_Embed::render(
			array(
				'username'     => 'jane',
				'hide_details' => 'yes',
			)
		);
		$this->assertStringNotContainsString( 'data-gudcal=', $html );
		$js = implode( "\n", $this->inline_scripts );
		$this->assertStringContainsString( 'hideDetails', $js );
		$this->assertStringContainsString( '"username":"jane"', $js );
	}
}
