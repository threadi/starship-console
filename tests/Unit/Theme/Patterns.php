<?php
/**
 * Tests for class StarshipConsole\Theme\Patterns and the patterns of this theme.
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests\Unit\Theme;

use StarshipConsole\Theme\Patterns as Patterns_Object;
use StarshipConsole\Tests\starshipConsoleTests;
use WP_Block_Pattern_Categories_Registry;
use WP_Block_Patterns_Registry;

/**
 * Object to test the patterns of this theme.
 */
class Patterns extends starshipConsoleTests {

	/**
	 * Test if the pattern category is registered.
	 *
	 * @return void
	 */
	public function test_category(): void {
		$category = WP_Block_Pattern_Categories_Registry::get_instance()->get_registered( Patterns_Object::CATEGORY );
		$this->assertIsArray( $category );
		$this->assertSame( 'LCARS', $category['label'] );
	}

	/**
	 * Return the pattern files of the theme.
	 *
	 * @return array<string,array{0: string}>
	 */
	public static function provide_pattern_files(): array {
		$files = array();
		foreach ( (array) glob( TESTS_THEME_DIR . '/patterns/*.php' ) as $file ) {
			$files[ basename( (string) $file ) ] = array( (string) $file );
		}
		return $files;
	}

	/**
	 * Test if every pattern file has the required headers and is registered by WordPress.
	 *
	 * @dataProvider provide_pattern_files
	 *
	 * @param string $file The pattern file.
	 *
	 * @return void
	 */
	public function test_pattern_is_registered( string $file ): void {
		$headers = get_file_data(
			$file,
			array(
				'title' => 'Title',
				'slug'  => 'Slug',
			)
		);
		$this->assertNotEmpty( $headers['title'], 'Missing title in ' . basename( $file ) );
		$this->assertStringStartsWith( 'starship-console/', $headers['slug'] );

		$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $headers['slug'] );
		$this->assertIsArray( $pattern, 'Not registered: ' . $headers['slug'] );

		// the content renders without errors and contains blocks.
		$this->assertNotEmpty( parse_blocks( $pattern['content'] ) );
	}

	/**
	 * Test if the category is registered again, with its label (it is registered on "init" before the tests start).
	 *
	 * @return void
	 */
	public function test_register_category(): void {
		unregister_block_pattern_category( Patterns_Object::CATEGORY );
		$this->assertFalse( WP_Block_Pattern_Categories_Registry::get_instance()->is_registered( Patterns_Object::CATEGORY ) );

		Patterns_Object::get_instance()->register_category();

		$category = WP_Block_Pattern_Categories_Registry::get_instance()->get_registered( Patterns_Object::CATEGORY );
		$this->assertIsArray( $category );
		$this->assertSame( 'LCARS', $category['label'] );
	}
}
