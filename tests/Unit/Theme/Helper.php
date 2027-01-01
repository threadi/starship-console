<?php
/**
 * Tests for class StarshipConsole\Theme\Helper.
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests\Unit\Theme;

use StarshipConsole\Theme\Helper as Helper_Object;
use StarshipConsole\Tests\starshipConsoleTests;

/**
 * Object to test functions in class StarshipConsole\Theme\Helper.
 */
class Helper extends starshipConsoleTests {

	/**
	 * Test the version: in the repository the placeholder, which the build of a release replaces.
	 *
	 * @return void
	 */
	public function test_get_version(): void {
		$this->assertSame( '@@VersionNumber@@', Helper_Object::get_version() );
	}

	/**
	 * Test the URL of a file of the theme.
	 *
	 * @return void
	 */
	public function test_get_url(): void {
		$this->assertSame( get_template_directory_uri() . '/assets/css/console.css', Helper_Object::get_url( 'assets/css/console.css' ) );
	}

	/**
	 * Test the path of a file of the theme.
	 *
	 * @return void
	 */
	public function test_get_path(): void {
		$path = Helper_Object::get_path( 'theme.json' );
		$this->assertSame( get_template_directory() . '/theme.json', $path );
		$this->assertFileExists( $path );
	}
}
