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
		$this->assertSame( 'Starship Console', $category['label'] );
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
		$this->assertSame( 'Starship Console', $category['label'] );
	}

	/**
	 * Test the starter content: only in a preview, with existing patterns and the pages used in the options.
	 *
	 * @return void
	 */
	public function test_starter_content(): void {
		// test 1: nothing without a preview.
		remove_theme_support( 'starter-content' );
		Patterns_Object::get_instance()->add_starter_content();
		$this->assertFalse( current_theme_supports( 'starter-content' ) );

		// test 2: a front page and a page for the posts in the preview.
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
		$previous = $GLOBALS['wp_customize'] ?? null;
		$manager  = new \WP_Customize_Manager();
		$manager->start_previewing_theme();
		$GLOBALS['wp_customize'] = $manager;
		Patterns_Object::get_instance()->add_starter_content();
		$manager->stop_previewing_theme();
		$GLOBALS['wp_customize'] = $previous;

		$content = get_theme_starter_content();
		$this->assertSame( array( 'bridge', 'log' ), array_keys( $content['posts'] ) );
		$this->assertSame( '{{bridge}}', $content['options']['page_on_front'] );
		$this->assertSame( '{{log}}', $content['options']['page_for_posts'] );

		$this->assertSame( 3, preg_match_all( '/"slug":"([^"]+)"/', $content['posts']['bridge']['post_content'], $slugs ) );
		foreach ( $slugs[1] as $slug ) {
			$this->assertTrue( WP_Block_Patterns_Registry::get_instance()->is_registered( $slug ), $slug );
		}

		remove_theme_support( 'starter-content' );
	}
}
