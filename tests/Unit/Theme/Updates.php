<?php
/**
 * Tests for class StarshipConsole\Theme\Updates.
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests\Unit\Theme;

use StarshipConsole\Theme\Updates as Updates_Object;
use StarshipConsole\Tests\starshipConsoleTests;

/**
 * Object to test functions in class StarshipConsole\Theme\Updates.
 */
class Updates extends starshipConsoleTests {
	/**
	 * The URL of the GitHub API for the latest release.
	 *
	 * @var string
	 */
	private string $github_api_url = 'https://api.github.com/repos/threadi/starship-console/releases/latest';

	/**
	 * Prepare each test.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		Updates_Object::get_instance()->delete_cache();
	}

	/**
	 * Return the release data like the GitHub API returns them.
	 *
	 * @param string                          $tag_name The tag name.
	 * @param array<int,array<string,string>> $assets   The assets of the release.
	 *
	 * @return string
	 */
	private function get_release_json( string $tag_name, array $assets ): string {
		return (string) wp_json_encode(
			array(
				'tag_name' => $tag_name,
				'assets'   => $assets,
			)
		);
	}

	/**
	 * Return a ZIP asset like the GitHub API returns it (the GitHub Action "Build release zip" uploads it).
	 *
	 * @param string $version The version.
	 *
	 * @return array<string,string>
	 */
	private function get_zip_asset( string $version ): array {
		return array(
			'content_type'         => 'application/zip',
			'browser_download_url' => 'https://github.com/threadi/starship-console/releases/download/' . $version . '/starship-console.zip',
		);
	}

	/**
	 * Return the result of the update check for this theme.
	 *
	 * @param array<string,mixed> $theme_data The theme headers.
	 *
	 * @return array<string,mixed>|false
	 */
	private function check( array $theme_data = array( 'Version' => '1.0.0' ) ): array|false {
		return Updates_Object::get_instance()->check( false, $theme_data, 'starship-console' );
	}

	/**
	 * Test if the returned object is always the same.
	 *
	 * @return void
	 */
	public function test_get_instance(): void {
		$instance = Updates_Object::get_instance();
		$this->assertInstanceOf( Updates_Object::class, $instance );
		$this->assertSame( $instance, Updates_Object::get_instance() );
	}

	/**
	 * Test if the header "Update URI" in style.css matches the used hook, so WordPress asks this theme for updates.
	 *
	 * @return void
	 */
	public function test_update_uri(): void {
		$update_uri = wp_get_theme( 'starship-console' )->get( 'UpdateURI' );
		$this->assertSame( 'https://github.com/threadi/starship-console', $update_uri );
		$this->assertSame( Updates_Object::get_instance()->get_repository_url(), $update_uri );
		$this->assertSame( 'github.com', wp_parse_url( $update_uri, PHP_URL_HOST ) );
		$this->assertIsInt( has_filter( 'update_themes_github.com', array( Updates_Object::get_instance(), 'check' ) ) );
	}

	/**
	 * Test if the requirements in the update data match the headers of style.css and readme.txt.
	 *
	 * @return void
	 */
	public function test_requirements_match_headers(): void {
		$theme  = get_file_data(
			TESTS_THEME_DIR . '/style.css',
			array(
				'requires'     => 'Requires at least',
				'requires_php' => 'Requires PHP',
				'tested'       => 'Tested up to',
			)
		);
		$readme = get_file_data( TESTS_THEME_DIR . '/readme.txt', array( 'tested' => 'Tested up to' ) );

		$this->assertSame( $theme['requires'], Updates_Object::REQUIRES );
		$this->assertSame( $theme['requires_php'], Updates_Object::REQUIRES_PHP );
		$this->assertSame( $theme['tested'], Updates_Object::TESTED );
		$this->assertSame( $readme['tested'], Updates_Object::TESTED );
	}

	/**
	 * Test the update data for a release on GitHub.
	 *
	 * @return void
	 */
	public function test_check(): void {
		$this->add_http_response(
			$this->github_api_url,
			200,
			array( 'Content-Type' => 'application/json' ),
			$this->get_release_json(
				'99.0.0',
				array(
					array(
						'content_type'         => 'application/json',
						'browser_download_url' => 'https://github.com/threadi/starship-console/releases/download/99.0.0/starship-console.spdx.json',
					),
					$this->get_zip_asset( '99.0.0' ),
				)
			)
		);

		$update = $this->check();

		$this->assertIsArray( $update );
		$this->assertSame( '99.0.0', $update['version'] );
		$this->assertSame( 'https://github.com/threadi/starship-console', $update['url'] );
		$this->assertSame( 'starship-console', $update['theme'] );
		$this->assertSame( 'https://github.com/threadi/starship-console/releases/download/99.0.0/starship-console.zip', $update['package'] );
		$this->assertSame( '8.2', $update['requires_php'] );
		$this->assertSame( '6.6', $update['requires'] );

		// the GitHub API is only requested once, as the result is cached.
		$this->assertSame( $update, $this->check() );
		$requests = $this->get_http_requests();
		$this->assertCount( 1, $requests );
		$this->assertIsArray( $requests[0]['args'] );
		$this->assertSame( 'application/vnd.github+json', $requests[0]['args']['headers']['Accept'] );
	}

	/**
	 * Test if a "v" in front of the version number in the tag is removed.
	 *
	 * @return void
	 */
	public function test_check_with_v_in_tag(): void {
		$this->add_http_response( $this->github_api_url, 200, array(), $this->get_release_json( 'v2.1.0', array( $this->get_zip_asset( 'v2.1.0' ) ) ) );

		$update = $this->check();

		$this->assertIsArray( $update );
		$this->assertSame( '2.1.0', $update['version'] );
	}

	/**
	 * Test if the data of other themes are not changed.
	 *
	 * @return void
	 */
	public function test_check_for_other_theme(): void {
		$other = array( 'version' => '1.0.0' );
		$this->assertSame( $other, Updates_Object::get_instance()->check( $other, array(), 'other-theme' ) );
		$this->assertFalse( Updates_Object::get_instance()->check( false, array(), 'other-theme' ) );
		$this->assertEmpty( $this->get_http_requests() );
	}

	/**
	 * Test if there is no update check if the theme runs from the repository (without a version number):
	 * an update would replace the working copy.
	 *
	 * @return void
	 */
	public function test_check_in_repository(): void {
		$this->assertFalse( $this->check( array( 'Version' => '@@VersionNumber@@' ) ) );
		$this->assertEmpty( $this->get_http_requests() );
	}

	/**
	 * Test if nothing is returned if GitHub does not answer with HTTP status 200, and if this is cached.
	 *
	 * @return void
	 */
	public function test_check_with_error_from_github(): void {
		$this->add_http_response( $this->github_api_url, 403 );

		$this->assertFalse( $this->check() );
		$this->assertFalse( $this->check() );
		$this->assertCount( 1, $this->get_http_requests() );
	}

	/**
	 * Test if nothing is returned if the release does not contain a ZIP file.
	 *
	 * @return void
	 */
	public function test_check_without_zip_asset(): void {
		// test 1: without assets.
		$this->add_http_response( $this->github_api_url, 200, array(), $this->get_release_json( '99.0.0', array() ) );
		$this->assertFalse( $this->check() );

		// test 2: without ZIP asset.
		Updates_Object::get_instance()->delete_cache();
		$this->add_http_response(
			$this->github_api_url,
			200,
			array(),
			$this->get_release_json(
				'99.0.0',
				array(
					array(
						'content_type'         => 'text/plain',
						'browser_download_url' => 'https://example.com/readme.txt',
					),
				)
			)
		);
		$this->assertFalse( $this->check() );
	}

	/**
	 * Test if nothing is returned if GitHub answers with invalid JSON.
	 *
	 * @return void
	 */
	public function test_check_with_invalid_json(): void {
		$this->add_http_response( $this->github_api_url, 200, array(), 'no json' );
		$this->assertFalse( $this->check() );
	}

	/**
	 * Test if WordPress uses the update data for this theme.
	 *
	 * @return void
	 */
	public function test_update_in_wordpress(): void {
		$this->add_http_response( $this->github_api_url, 200, array(), $this->get_release_json( '2.0.0', array( $this->get_zip_asset( '2.0.0' ) ) ) );

		// run the hook like wp_update_themes() does it, with the headers of a release.
		$theme      = wp_get_theme( 'starship-console' );
		$theme_data = array(
			'Name'       => $theme->get( 'Name' ),
			'Version'    => '1.0.0',
			'UpdateURI'  => $theme->get( 'UpdateURI' ),
			'Template'   => $theme->get_template(),
			'Stylesheet' => $theme->get_stylesheet(),
		);
		$update     = apply_filters( 'update_themes_github.com', false, $theme_data, 'starship-console', array() );

		$this->assertIsArray( $update );
		$this->assertSame( '2.0.0', $update['version'] );
	}
}
