<?php
/**
 * Tests for class StarshipConsole\Theme\Assets.
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests\Unit\Theme;

use StarshipConsole\Theme\Assets as Assets_Object;
use StarshipConsole\Tests\starshipConsoleTests;

/**
 * Object to test functions in class StarshipConsole\Theme\Assets.
 */
class Assets extends starshipConsoleTests {

	/**
	 * Test if CSS and script are loaded on the front end.
	 *
	 * @return void
	 */
	public function test_enqueue(): void {
		do_action( 'wp_enqueue_scripts' );

		$this->assertTrue( wp_style_is( Assets_Object::STYLE_HANDLE, 'enqueued' ) );
		$this->assertStringEndsWith( '/assets/css/console.css', wp_styles()->registered[ Assets_Object::STYLE_HANDLE ]->src );

		$html = $this->get_enqueued_script_modules_html();
		$this->assertStringContainsString( 'id="' . Assets_Object::SCRIPT_MODULE . '-js-module"', $html );
		$this->assertStringContainsString( '/assets/js/console.js', $html );
	}

	/**
	 * Test the data for the script with the default settings.
	 *
	 * @return void
	 */
	public function test_script_module_data_defaults(): void {
		$data = apply_filters( 'script_module_data_' . Assets_Object::SCRIPT_MODULE, array() );

		$this->assertIsArray( $data );
		$this->assertTrue( $data['soundEnabled'] );
		$this->assertSame( 'on', $data['soundDefault'] );
		$this->assertSame( 40, $data['volume'] );
		$this->assertSame( 110, $data['delay'] );
		$this->assertSame( 'rearrange', $data['navMode'] );
		$this->assertTrue( $data['animation'] );
		$this->assertTrue( $data['randomNumbers'] );
		$this->assertSame( 'Back', $data['i18n']['back'] );
		$this->assertSame( 'Menu', $data['i18n']['menu'] );
		$this->assertSame( 'Sound: on', $data['i18n']['soundOn'] );
		$this->assertSame( 'Sound: off', $data['i18n']['soundOff'] );
		$this->assertSame( 'Mission date %s', $data['i18n']['stardate'] );
		$this->assertSame( 'Self-destruct in %d seconds', $data['i18n']['selfDestruct'] );
		$this->assertCount( 10, $data['i18n']['statusMessages'] );
		$this->assertSame( '.', $data['decimalPoint'] );

		// every text is a non-empty string.
		array_walk_recursive(
			$data['i18n'],
			function ( $text ): void {
				$this->assertIsString( $text );
				$this->assertNotSame( '', $text );
			}
		);
	}

	/**
	 * Test if the settings change the data for the script.
	 *
	 * @return void
	 */
	public function test_script_module_data_with_settings(): void {
		update_option( 'starship_console_sound_enabled', 0 );
		update_option( 'starship_console_sound_default', 'off' );
		update_option( 'starship_console_sound_volume', 75 );
		update_option( 'starship_console_sound_delay', 0 );
		update_option( 'starship_console_nav_mode', 'dropdown' );
		update_option( 'starship_console_nav_animation', 0 );
		update_option( 'starship_console_random_numbers', 0 );

		$data = Assets_Object::get_instance()->add_script_module_data( array( 'other' => 'kept' ) );

		$this->assertSame( 'kept', $data['other'] );
		$this->assertFalse( $data['soundEnabled'] );
		$this->assertSame( 'off', $data['soundDefault'] );
		$this->assertSame( 75, $data['volume'] );
		$this->assertSame( 0, $data['delay'] );
		$this->assertSame( 'dropdown', $data['navMode'] );
		$this->assertFalse( $data['animation'] );
		$this->assertFalse( $data['randomNumbers'] );
	}

	/**
	 * Return the markup of a button block.
	 *
	 * @param string $class_name The additional CSS class of the block.
	 *
	 * @return string
	 */
	private function render_button( string $class_name ): string {
		$markup = '<!-- wp:button {"className":"' . $class_name . '"} --><div class="wp-block-button ' . $class_name . '"><a class="wp-block-button__link wp-element-button">Sound: on</a></div><!-- /wp:button -->';
		return do_blocks( $markup );
	}

	/**
	 * Test if the sound toggle is shown only while the sounds are enabled.
	 *
	 * @return void
	 */
	public function test_hide_sound_toggle(): void {
		// test 1: sounds enabled (default).
		$this->assertStringContainsString( 'starship-sound-toggle', $this->render_button( 'starship-sound-toggle' ) );

		// test 2: sounds disabled: the toggle disappears, other buttons stay.
		update_option( 'starship_console_sound_enabled', 0 );
		$this->assertSame( '', trim( $this->render_button( 'starship-sound-toggle' ) ) );
		$this->assertStringContainsString( 'other-button', $this->render_button( 'other-button' ) );
	}

	/**
	 * Test if blocks without attributes pass unchanged.
	 *
	 * @return void
	 */
	public function test_hide_disabled_elements_without_attributes(): void {
		$assets = Assets_Object::get_instance();
		$this->assertSame( '<div>button</div>', $assets->hide_disabled_elements( '<div>button</div>', array( 'blockName' => 'core/button' ) ) );
		$this->assertSame( '<div>button</div>', $assets->hide_disabled_elements( '<div>button</div>', array( 'attrs' => array( 'className' => array( 'no string' ) ) ) ) );

		// only whole class names count.
		update_option( 'starship_console_read_aloud', 0 );
		$this->assertSame( '<p>x</p>', $assets->hide_disabled_elements( '<p>x</p>', array( 'attrs' => array( 'className' => 'starship-read-aloud-extra' ) ) ) );
		$this->assertSame( '', $assets->hide_disabled_elements( '<p>x</p>', array( 'attrs' => array( 'className' => 'one starship-read-aloud two' ) ) ) );
	}

	/**
	 * Test that every element which can be switched off disappears with its switch, on any block.
	 *
	 * @return void
	 */
	public function test_hide_disabled_elements(): void {
		$options = array(
			'starship-ship'             => 'starship_console_ship_show',
			'starship-stardate-clock'   => 'starship_console_stardate_clock',
			'starship-red-alert-toggle' => 'starship_console_red_alert',
			'starship-read-aloud'       => 'starship_console_read_aloud',
			'starship-status-messages'  => 'starship_console_status_messages',
			'starship-self-destruct'    => 'starship_console_easter_eggs',
			'starship-sound-toggle'     => 'starship_console_sound_enabled',
		);
		$this->assertSame( array_keys( $options ), array_values( array_intersect( array_keys( $options ), array_keys( Assets_Object::get_instance()->get_switchable_elements() ) ) ) );
		$this->assertCount( count( $options ), Assets_Object::get_instance()->get_switchable_elements() );

		foreach ( $options as $class_name => $option ) {
			$markup = '<!-- wp:paragraph {"className":"' . $class_name . '"} --><p class="' . $class_name . '">x</p><!-- /wp:paragraph -->';
			$this->assertStringContainsString( $class_name, do_blocks( $markup ), $class_name );
			update_option( $option, 0 );
			$this->assertSame( '', trim( do_blocks( $markup ) ), $class_name );
			delete_option( $option );
		}
	}

	/**
	 * Test the output of the data for the script module before WordPress 6.7.
	 *
	 * @return void
	 */
	public function test_print_script_module_data(): void {
		$assets = Assets_Object::get_instance();

		// only hooked if WordPress does not print the data itself.
		$this->assertSame( ! method_exists( wp_script_modules(), 'print_script_module_data' ), $assets->needs_script_module_data_fallback() );
		$this->assertSame( $assets->needs_script_module_data_fallback() ? 10 : false, has_action( 'wp_footer', array( $assets, 'print_script_module_data' ) ) );

		// the same JSON block as WordPress 6.7 prints.
		ob_start();
		$assets->print_script_module_data();
		$html = (string) ob_get_clean();
		$this->assertStringContainsString( 'type="application/json"', $html );
		$this->assertStringContainsString( 'id="wp-script-module-data-starship-console-frontend"', $html );
		$this->assertSame( 1, preg_match( '#<script[^>]*>(.*)</script>#s', $html, $matches ) );
		$data = json_decode( $matches[1], true );
		$this->assertIsArray( $data );
		$this->assertSame( 'Back', $data['i18n']['back'] );
		$this->assertArrayHasKey( 'soundEnabled', $data );
	}

	/**
	 * Test that nothing is printed without data.
	 *
	 * @return void
	 */
	public function test_print_script_module_data_without_data(): void {
		remove_all_filters( 'script_module_data_' . Assets_Object::SCRIPT_MODULE );

		ob_start();
		Assets_Object::get_instance()->print_script_module_data();
		$this->assertSame( '', ob_get_clean() );
	}
}
