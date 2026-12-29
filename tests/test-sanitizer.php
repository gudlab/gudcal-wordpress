<?php
/**
 * Tests for GudCal_Sanitizer.
 *
 * @package GudCal
 */

/**
 * Sanitizer tests (no WordPress required).
 */
class Test_GudCal_Sanitizer extends PHPUnit\Framework\TestCase {

	public function test_username_strips_url_and_path() {
		$this->assertSame( 'jane', GudCal_Sanitizer::username( 'https://www.gudcal.com/jane/intro-call' ) );
		$this->assertSame( 'jane', GudCal_Sanitizer::username( 'Jane!' ) );
		$this->assertSame( 'jane_doe', GudCal_Sanitizer::username( 'jane_doe' ) );
	}

	public function test_username_rejects_arrays() {
		$this->assertSame( '', GudCal_Sanitizer::username( array( 'x' ) ) );
	}

	public function test_event_slug() {
		$this->assertSame( 'intro-call', GudCal_Sanitizer::event_slug( 'Intro-Call!!' ) );
	}

	public function test_api_key_keeps_prefixes() {
		$this->assertSame( 'gck_abc123', GudCal_Sanitizer::api_key( 'gck_abc123' ) );
		$this->assertSame( 'fc_xyz', GudCal_Sanitizer::api_key( 'fc_xyz' ) );
		$this->assertSame( 'custom.key-1', GudCal_Sanitizer::api_key( 'custom.key-1' ) );
		$this->assertSame( 'abc', GudCal_Sanitizer::api_key( 'ab<>c' ) );
	}

	public function test_mode_and_theme_whitelist() {
		$this->assertSame( 'popup', GudCal_Sanitizer::mode( 'POPUP' ) );
		$this->assertSame( 'inline', GudCal_Sanitizer::mode( 'nope' ) );
		$this->assertSame( 'dark', GudCal_Sanitizer::theme( 'dark' ) );
		$this->assertSame( 'auto', GudCal_Sanitizer::theme( 'neon' ) );
	}

	public function test_hex_color() {
		$this->assertSame( '#0069ff', GudCal_Sanitizer::hex_color( '#0069FF' ) );
		$this->assertSame( '#aabbcc', GudCal_Sanitizer::hex_color( 'abc' ) );
		$this->assertSame( '', GudCal_Sanitizer::hex_color( 'red' ) );
		$this->assertSame( '0069ff', GudCal_Sanitizer::hex_color_digits( '#0069FF' ) );
	}

	public function test_height_and_boolean() {
		$this->assertSame( '700px', GudCal_Sanitizer::height( '700' ) );
		$this->assertSame( 'auto', GudCal_Sanitizer::height( 'auto' ) );
		$this->assertSame( '80vh', GudCal_Sanitizer::height( '80vh' ) );
		$this->assertTrue( GudCal_Sanitizer::boolean( 'true' ) );
		$this->assertTrue( GudCal_Sanitizer::boolean( '1' ) );
		$this->assertFalse( GudCal_Sanitizer::boolean( 'no' ) );
	}

	public function test_position() {
		$this->assertSame( 'top-left', GudCal_Sanitizer::position( 'top-left' ) );
		$this->assertSame( 'bottom-right', GudCal_Sanitizer::position( 'middle' ) );
	}

	public function test_button_text_strips_tags() {
		$this->assertSame( '', GudCal_Sanitizer::button_text( '<img src=x onerror=alert(1)>' ) );
		$this->assertSame( 'Book now', GudCal_Sanitizer::button_text( 'Book now' ) );
	}
}
