<?php
/**
 * Tests for the files of this theme.
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests\Unit\Theme;

use StarshipConsole\Tests\starshipConsoleTests;

/**
 * Object to test the files of this theme: headers, JSON files, templates, assets.
 */
class Files extends starshipConsoleTests {

	/**
	 * Test the headers of style.css.
	 *
	 * @return void
	 */
	public function test_style_headers(): void {
		$theme = wp_get_theme( 'starship-console' );

		$this->assertSame( 'Starship Console', $theme->get( 'Name' ) );
		$this->assertSame( '@@VersionNumber@@', $theme->get( 'Version' ) );
		$this->assertSame( 'starship-console', $theme->get( 'TextDomain' ) );
		// not set: the release contains no language files, and /languages is the default of WordPress.
		$this->assertEmpty( $theme->get( 'DomainPath' ) );
		$this->assertSame( 'https://github.com/threadi/starship-console', $theme->get( 'ThemeURI' ) );
		$this->assertSame( '6.6', $theme->get( 'RequiresWP' ) );
		$this->assertSame( '8.2', $theme->get( 'RequiresPHP' ) );
		$this->assertSame( '', (string) $theme->get( 'UpdateURI' ) );
		$this->assertFalse( $theme->errors() );

		$headers = get_file_data( TESTS_THEME_DIR . '/style.css', array( 'license' => 'License' ) );
		$this->assertSame( 'GPL-3.0-or-later', $headers['license'] );
	}

	/**
	 * Test if readme.txt matches style.css.
	 *
	 * @return void
	 */
	public function test_readme_headers(): void {
		$readme = get_file_data(
			TESTS_THEME_DIR . '/readme.txt',
			array(
				'requires'     => 'Requires at least',
				'requires_php' => 'Requires PHP',
				'stable'       => 'Stable tag',
				'license'      => 'License',
			)
		);
		$theme  = wp_get_theme( 'starship-console' );

		$this->assertSame( $theme->get( 'RequiresWP' ), $readme['requires'] );
		$this->assertSame( $theme->get( 'RequiresPHP' ), $readme['requires_php'] );
		$this->assertSame( '@@VersionNumber@@', $readme['stable'] );
		$this->assertSame( 'GPL-3.0-or-later', $readme['license'] );
	}

	/**
	 * Return the JSON files of the theme.
	 *
	 * @return array<string,array{0: string}>
	 */
	public static function provide_json_files(): array {
		$files = array( 'theme.json' => array( 'theme.json' ) );
		foreach ( array_merge( (array) glob( TESTS_THEME_DIR . '/styles/*.json' ), (array) glob( TESTS_THEME_DIR . '/styles/blocks/*.json' ) ) as $file ) {
			$relative           = substr( (string) $file, strlen( TESTS_THEME_DIR ) + 1 );
			$files[ $relative ] = array( $relative );
		}
		return $files;
	}

	/**
	 * Test if each JSON file is valid and uses version 3 of theme.json.
	 *
	 * @dataProvider provide_json_files
	 *
	 * @param string $file The file, relative to the theme.
	 *
	 * @return void
	 */
	public function test_json_file( string $file ): void {
		$data = json_decode( (string) file_get_contents( TESTS_THEME_DIR . '/' . $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$this->assertIsArray( $data, 'Invalid JSON: ' . $file );
		$this->assertSame( 3, $data['version'] ?? null, 'Not version 3: ' . $file );
	}

	/**
	 * Test if WordPress reads the settings of the theme from theme.json.
	 *
	 * @return void
	 */
	public function test_theme_json_settings(): void {
		$settings = wp_get_global_settings();

		$this->assertIsArray( $settings['custom']['starship'] ?? null );
		$slugs = array_column( $settings['color']['palette']['theme'] ?? array(), 'slug' );
		$this->assertNotEmpty( $slugs );

		$fonts = array_column( $settings['typography']['fontFamilies']['theme'] ?? array(), 'name' );
		$this->assertContains( 'Antonio', $fonts );

		// the style variations.
		$variations = array_column( \WP_Theme_JSON_Resolver::get_style_variations(), 'title' );
		$this->assertContains( 'Blue', $variations );
		$this->assertContains( 'Red Alert', $variations );
	}

	/**
	 * Return the templates and template parts of the theme.
	 *
	 * @return array<string,array{0: string}>
	 */
	public static function provide_templates(): array {
		$files = array();
		foreach ( array_merge( (array) glob( TESTS_THEME_DIR . '/templates/*.html' ), (array) glob( TESTS_THEME_DIR . '/parts/*.html' ) ) as $file ) {
			$relative           = substr( (string) $file, strlen( TESTS_THEME_DIR ) + 1 );
			$files[ $relative ] = array( $relative );
		}
		return $files;
	}

	/**
	 * Test if each template and template part contains blocks, and only known blocks.
	 *
	 * @dataProvider provide_templates
	 *
	 * @param string $file The file, relative to the theme.
	 *
	 * @return void
	 */
	public function test_template( string $file ): void {
		$blocks = parse_blocks( (string) file_get_contents( TESTS_THEME_DIR . '/' . $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$names  = array();
		$walk   = static function ( array $blocks ) use ( &$walk, &$names ): void {
			foreach ( $blocks as $block ) {
				if ( ! empty( $block['blockName'] ) ) {
					$names[] = $block['blockName'];
				}
				$walk( $block['innerBlocks'] ?? array() );
			}
		};
		$walk( $blocks );

		$this->assertNotEmpty( $names, 'No blocks in ' . $file );
		$registry = \WP_Block_Type_Registry::get_instance();
		foreach ( array_unique( $names ) as $name ) {
			$this->assertTrue( $registry->is_registered( $name ), 'Unknown block ' . $name . ' in ' . $file );
		}
	}

	/**
	 * Test if the templates of the theme are available in WordPress.
	 *
	 * @return void
	 */
	public function test_templates_registered(): void {
		$slugs = array_column( get_block_templates( array(), 'wp_template' ), 'slug' );
		foreach ( array( 'index', 'single', 'page', 'archive', 'search', '404' ) as $slug ) {
			$this->assertContains( $slug, $slugs );
		}

		$parts = array_column( get_block_templates( array(), 'wp_template_part' ), 'slug' );
		foreach ( array( 'header', 'sidebar', 'frame-top', 'frame-bottom' ) as $slug ) {
			$this->assertContains( $slug, $parts );
		}
	}

	/**
	 * Test that no brand names are used outside of "About & licenses".
	 *
	 * @return void
	 */
	public function test_no_brand_names(): void {
		$files = array( 'style.css', 'readme.txt', 'theme.json' );
		foreach ( array( 'app/Theme/*.php', 'patterns/*.php', 'parts/*.html', 'templates/*.html', 'styles/*.json', 'styles/blocks/*.json', 'assets/css/*.css', 'assets/js/*.js' ) as $pattern ) {
			foreach ( (array) glob( TESTS_THEME_DIR . '/' . $pattern ) as $file ) {
				$files[] = substr( (string) $file, strlen( TESTS_THEME_DIR ) + 1 );
			}
		}
		foreach ( $files as $file ) {
			// the class for content of version 1.0.0 has to know its CSS classes.
			if ( 'app/Theme/Legacy_Markup.php' === $file ) {
				continue;
			}
			$content = (string) file_get_contents( TESTS_THEME_DIR . '/' . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( 'app/Theme/Settings.php' === $file ) {
				$content = (string) preg_replace( '/Tab: About & licenses\..*?Must be called last\./s', '', $content );
			}
			$this->assertDoesNotMatchRegularExpression( '/star ?trek|lcars|paramount|\bCBS\b|starfleet|okuda|\bTNG\b|\bNCC\b|holodeck|jefferies/i', $content, $file );
		}
	}

	/**
	 * Test the assets of the theme.
	 *
	 * @return void
	 */
	public function test_assets(): void {
		$this->assertFileExists( TESTS_THEME_DIR . '/assets/css/console.css' );
		$this->assertStringContainsString( 'AudioContext', (string) file_get_contents( TESTS_THEME_DIR . '/assets/js/console.js' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$this->assertFileExists( TESTS_THEME_DIR . '/assets/fonts/Antonio-Variable.woff2' );
		$this->assertStringContainsString( 'SIL OPEN FONT LICENSE', strtoupper( (string) file_get_contents( TESTS_THEME_DIR . '/assets/fonts/OFL.txt' ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$this->assertFileExists( TESTS_THEME_DIR . '/screenshot.png' );
		$this->assertFileExists( TESTS_THEME_DIR . '/LICENSE' );
	}
}
