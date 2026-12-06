<?php
/**
 * Tests for this theme in a multisite.
 *
 * Run with: composer test-multisite
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests\Unit\Theme;

use StarshipConsole\Theme\Demo;
use StarshipConsole\Theme\Settings;
use StarshipConsole\Theme\Updates;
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
	 * Go back to the main website and remove the demo content after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		while ( ms_is_switched() ) {
			restore_current_blog();
		}
		switch_to_blog( $this->site_id );
		Demo::get_instance()->remove();
		restore_current_blog();
		Demo::get_instance()->remove();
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

	/**
	 * Test if the demo content is installed and removed for one website only.
	 *
	 * @return void
	 */
	public function test_demo_per_website(): void {
		$main_front = get_option( 'show_on_front' );

		// install on the second website.
		switch_to_blog( $this->site_id );
		update_option( 'show_on_front', 'posts' );
		$this->assertTrue( Demo::get_instance()->install() );
		$this->assertTrue( Demo::get_instance()->is_installed() );
		$this->assertSame( 'page', get_option( 'show_on_front' ) );
		restore_current_blog();

		// the main website is not changed.
		$this->assertFalse( Demo::get_instance()->is_installed() );
		$this->assertSame( $main_front, get_option( 'show_on_front' ) );
		$this->assertNull( get_page_by_path( 'engineering' ) );

		// remove on the second website.
		switch_to_blog( $this->site_id );
		$this->assertTrue( Demo::get_instance()->remove() );
		$this->assertSame( 'posts', get_option( 'show_on_front' ) );
		$this->assertNull( get_page_by_path( 'engineering' ) );
	}

	/**
	 * Test if the release data from GitHub are cached for the whole network.
	 *
	 * @return void
	 */
	public function test_release_cache_for_network(): void {
		Updates::get_instance()->delete_cache();
		$this->add_http_response(
			'https://api.github.com/repos/threadi/starship-console/releases/latest',
			200,
			array(),
			(string) wp_json_encode(
				array(
					'tag_name' => '9.0.0',
					'assets'   => array(
						array(
							'content_type'         => 'application/zip',
							'browser_download_url' => 'https://github.com/threadi/starship-console/releases/download/9.0.0/starship-console.zip',
						),
					),
				)
			)
		);

		// request on the main website.
		$this->assertSame( '9.0.0', Updates::get_instance()->get_latest_release()['version'] ?? '' );

		// the second website uses the cache.
		switch_to_blog( $this->site_id );
		$this->assertSame( '9.0.0', Updates::get_instance()->get_latest_release()['version'] ?? '' );
		$this->assertCount( 1, $this->get_http_requests() );
	}
}
