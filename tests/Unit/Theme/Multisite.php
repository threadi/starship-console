<?php
/**
 * Tests for this theme in a multisite.
 *
 * Run with: composer test-multisite
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests\Unit\Theme;

use StarshipConsole\Theme\Settings;
use StarshipConsole\Tests\starshipConsoleTests;

/**
 * Object to test this theme in a multisite.
 *
 * @group multisite
 */
class Multisite extends starshipConsoleTests {

	/**
	 * The ID of the second website of the network.
	 *
	 * @var int
	 */
	private int $site_id = 0;

	/**
	 * Create a second website, only in a multisite.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Only in a multisite (composer test-multisite).' );
		}

		$this->site_id = (int) self::factory()->blog->create();
	}

	/**
	 * Go back to the main website after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		while ( ms_is_switched() ) {
			restore_current_blog();
		}
		parent::tear_down();
	}

	/**
	 * Test if each website has its own settings.
	 *
	 * @return void
	 */
	public function test_settings_per_website(): void {
		switch_to_blog( $this->site_id );
		update_option( 'starship_console_sound_volume', 90 );
		update_option( 'starship_console_nav_mode', 'dropdown' );
		$second = Settings::get_instance()->get_frontend_config();
		restore_current_blog();

		$main = Settings::get_instance()->get_frontend_config();

		$this->assertSame( 90, $second['volume'] );
		$this->assertSame( 'dropdown', $second['navMode'] );
		$this->assertSame( 40, $main['volume'] );
		$this->assertSame( 'rearrange', $main['navMode'] );
	}
}
