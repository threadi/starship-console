<?php
/**
 * Tests for class StarshipConsole\Theme\Site_Status.
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests\Unit\Theme;

use StarshipConsole\Theme\Site_Status as Site_Status_Object;
use StarshipConsole\Tests\starshipConsoleTests;
use WP_Block_Bindings_Registry;

/**
 * Object to test functions in class StarshipConsole\Theme\Site_Status.
 */
class Site_Status extends starshipConsoleTests {

	/**
	 * Clean up after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		delete_transient( Site_Status_Object::SITE_HEALTH_TRANSIENT );
		wp_dequeue_script( Site_Status_Object::EDITOR_SCRIPT );
		wp_deregister_script( Site_Status_Object::EDITOR_SCRIPT );
		parent::tear_down();
	}

	/**
	 * Test if the source is registered with its label.
	 *
	 * @return void
	 */
	public function test_source_registered(): void {
		$source = WP_Block_Bindings_Registry::get_instance()->get_registered( Site_Status_Object::SOURCE );
		$this->assertNotNull( $source );
		$this->assertSame( 'Site status', $source->label );
	}

	/**
	 * Test if the source is registered again (it is registered on "init" before the tests start).
	 *
	 * @return void
	 */
	public function test_register(): void {
		unregister_block_bindings_source( Site_Status_Object::SOURCE );
		$this->assertFalse( WP_Block_Bindings_Registry::get_instance()->is_registered( Site_Status_Object::SOURCE ) );

		Site_Status_Object::get_instance()->register();
		$this->assertTrue( WP_Block_Bindings_Registry::get_instance()->is_registered( Site_Status_Object::SOURCE ) );
	}

	/**
	 * Test the list of fields.
	 *
	 * @return void
	 */
	public function test_fields(): void {
		$fields = Site_Status_Object::get_instance()->get_fields();
		$this->assertSame(
			array( 'wp_version', 'php_version', 'updates', 'site_health', 'online_since', 'post_count', 'page_count', 'comment_count', 'latest_post', 'latest_post_stardate', 'current_stardate', 'ship_name', 'ship_registry', 'ship_identity' ),
			array_keys( $fields )
		);

		// only versions and updates are restricted.
		$restricted = array_keys( array_filter( $fields, static fn( array $field ): bool => $field['restricted'] ) );
		$this->assertSame( array( 'wp_version', 'php_version', 'updates' ), $restricted );
		foreach ( $fields as $field ) {
			$this->assertNotSame( '', $field['label'] );
		}

		// every field has a value.
		$this->assertSame( array_keys( $fields ), array_keys( Site_Status_Object::get_instance()->get_values() ) );
	}

	/**
	 * Test that visitors and users without the capability do not see the restricted values.
	 *
	 * @return void
	 */
	public function test_restricted_values_for_visitors(): void {
		$status = Site_Status_Object::get_instance();
		foreach ( array( 0, $this->log_in( 'editor' ) ) as $user_id ) {
			wp_set_current_user( $user_id );
			$this->assertSame( 'Access denied', $status->get_value( 'wp_version' ) );
			$this->assertSame( 'Access denied', $status->get_value( 'php_version' ) );
			$this->assertSame( 'Access denied', $status->get_value( 'updates' ) );

			// the public values stay visible.
			$this->assertNotSame( 'Access denied', $status->get_value( 'post_count' ) );
		}
	}

	/**
	 * Test the restricted values for administrators.
	 *
	 * @return void
	 */
	public function test_restricted_values_for_administrators(): void {
		$this->log_in();
		$status = Site_Status_Object::get_instance();

		$this->assertSame( get_bloginfo( 'version' ), $status->get_value( 'wp_version' ) );
		$this->assertSame( PHP_VERSION, $status->get_value( 'php_version' ) );

		// the number of updates comes from the data WordPress saved during its last check.
		set_site_transient(
			'update_plugins',
			(object) array(
				'last_checked' => time(),
				'response'     => array(
					'a/a.php' => (object) array( 'new_version' => '2.0' ),
					'b/b.php' => (object) array( 'new_version' => '3.0' ),
				),
			)
		);
		wp_set_current_user( $this->log_in() );
		$expected = is_multisite() ? '0' : '2';
		$this->assertSame( $expected, $status->get_value( 'updates' ) );
		delete_site_transient( 'update_plugins' );
	}

	/**
	 * Test the counts of the content.
	 *
	 * @return void
	 */
	public function test_counts(): void {
		$status = Site_Status_Object::get_instance();
		$posts  = (int) $status->get_value( 'post_count' );
		$pages  = (int) $status->get_value( 'page_count' );

		$post_id = self::factory()->post->create();
		self::factory()->post->create( array( 'post_status' => 'draft' ) );
		self::factory()->post->create( array( 'post_type' => 'page' ) );
		self::factory()->comment->create( array( 'comment_post_ID' => $post_id ) );
		self::factory()->comment->create(
			array(
				'comment_post_ID'  => $post_id,
				'comment_approved' => '0',
			)
		);

		$this->assertSame( (string) ( $posts + 1 ), $status->get_value( 'post_count' ) );
		$this->assertSame( (string) ( $pages + 1 ), $status->get_value( 'page_count' ) );
		$this->assertSame( (string) wp_count_comments()->approved, $status->get_value( 'comment_count' ) );
		$this->assertGreaterThanOrEqual( 1, (int) $status->get_value( 'comment_count' ) );
	}

	/**
	 * Test the status of Site Health.
	 *
	 * @param string|null $result   The saved result of the checks.
	 * @param string      $expected The expected value.
	 *
	 * @dataProvider provide_site_health
	 *
	 * @return void
	 */
	public function test_site_health( ?string $result, string $expected ): void {
		if ( null !== $result ) {
			set_transient( Site_Status_Object::SITE_HEALTH_TRANSIENT, $result );
		}
		$this->assertSame( $expected, Site_Status_Object::get_instance()->get_value( 'site_health' ) );
	}

	/**
	 * Return results of Site Health with the expected status.
	 *
	 * @return array<string,array{0: string|null, 1: string}>
	 */
	public static function provide_site_health(): array {
		return array(
			'not checked'           => array( null, 'Not checked yet' ),
			'invalid'               => array( 'no json', 'Not checked yet' ),
			'all good'              => array( '{"good":20,"recommended":0,"critical":0}', 'Good' ),
			'few recommendations'   => array( '{"good":17,"recommended":3,"critical":0}', 'Good' ),
			'many recommendations'  => array( '{"good":10,"recommended":10,"critical":0}', 'Should be improved' ),
			'one critical'          => array( '{"good":20,"recommended":0,"critical":1}', 'Should be improved' ),
			'no tests'              => array( '{"good":0,"recommended":0,"critical":0}', 'Good' ),
		);
	}

	/**
	 * Test the date since when the website exists.
	 *
	 * @return void
	 */
	public function test_online_since(): void {
		update_option( 'date_format', 'Y-m-d' );
		update_option( 'timezone_string', 'UTC' );

		if ( is_multisite() ) {
			$expected = gmdate( 'Y-m-d', (int) strtotime( get_site()->registered . ' UTC' ) );
		} else {
			global $wpdb;
			$wpdb->update( $wpdb->users, array( 'user_registered' => '2001-02-03 04:05:06' ), array( 'ID' => 1 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			clean_user_cache( 1 );
			$expected = '2001-02-03';
		}

		$this->assertSame( $expected, Site_Status_Object::get_instance()->get_value( 'online_since' ) );
	}

	/**
	 * Test the date and the stardate of the latest post.
	 *
	 * @return void
	 */
	public function test_latest_post(): void {
		update_option( 'date_format', 'Y-m-d' );
		update_option( 'timezone_string', 'UTC' );
		self::factory()->post->create( array( 'post_date' => '2026-12-06 12:00:00' ) );

		$status = Site_Status_Object::get_instance();
		$this->assertSame( '2026-12-06', $status->get_value( 'latest_post' ) );

		// 1000 units per year, day 340 of 365, noon.
		$this->assertSame( '80930.1', $status->get_value( 'latest_post_stardate' ) );
	}

	/**
	 * Test the values without posts.
	 *
	 * @return void
	 */
	public function test_latest_post_without_posts(): void {
		foreach ( get_posts( array( 'numberposts' => -1, 'fields' => 'ids' ) ) as $post_id ) { // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
			wp_delete_post( (int) $post_id, true );
		}

		$status = Site_Status_Object::get_instance();
		$this->assertSame( 'Unknown', $status->get_value( 'latest_post' ) );
		$this->assertSame( 'Unknown', $status->get_value( 'latest_post_stardate' ) );
	}

	/**
	 * Test the stardate formula.
	 *
	 * @param string $date     Date in UTC.
	 * @param string $expected The expected stardate.
	 *
	 * @dataProvider provide_stardates
	 *
	 * @return void
	 */
	public function test_format_stardate( string $date, string $expected ): void {
		update_option( 'timezone_string', 'UTC' );
		$this->assertSame( $expected, Site_Status_Object::get_instance()->format_stardate( (int) strtotime( $date . ' UTC' ) ) );
	}

	/**
	 * Return dates with their stardates.
	 *
	 * @return array<string,array{0: string, 1: string}>
	 */
	public static function provide_stardates(): array {
		return array(
			'first season of TNG' => array( '1987-01-01 00:00:00', '41000.0' ),
			'end of a year'       => array( '1987-12-31 23:59:00', '41999.9' ),
			'leap year'           => array( '2024-12-31 12:00:00', '78998.6' ),
		);
	}

	/**
	 * Test the stardate with the decimal point of the language and the time zone of the website.
	 *
	 * @return void
	 */
	public function test_format_stardate_locale_and_timezone(): void {
		global $wp_locale;
		$decimal_point                              = $wp_locale->number_format['decimal_point'];
		$wp_locale->number_format['decimal_point']  = ',';
		$wp_locale->number_format['thousands_sep']  = '.';
		update_option( 'timezone_string', 'Europe/Berlin' );

		// 1986-12-31 23:30 UTC is already 1987 in Berlin.
		$this->assertSame( '41000,0', Site_Status_Object::get_instance()->format_stardate( (int) strtotime( '1986-12-31 23:30:00 UTC' ) ) );
		$this->assertSame( 'Unknown', Site_Status_Object::get_instance()->format_stardate( null ) );

		$wp_locale->number_format['decimal_point'] = $decimal_point;
		$wp_locale->number_format['thousands_sep'] = ',';
	}

	/**
	 * Test unknown keys and invalid arguments.
	 *
	 * @return void
	 */
	public function test_unknown_key(): void {
		$status = Site_Status_Object::get_instance();
		$this->assertNull( $status->get_value( 'unknown' ) );
		$this->assertNull( $status->get_binding_value( array( 'key' => 'unknown' ) ) );
		$this->assertNull( $status->get_binding_value( array( 'key' => array( 'post_count' ) ) ) );
		$this->assertNull( $status->get_binding_value( array() ) );
	}

	/**
	 * Test a bound paragraph on the website: WordPress replaces its content with the value.
	 *
	 * @return void
	 */
	public function test_bound_paragraph(): void {
		$block = '<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"starship-console/site-status","args":{"key":"%s"}}}}} --><p>—</p><!-- /wp:paragraph -->';

		$render = static fn( string $key ): string => trim( wp_strip_all_tags( do_blocks( sprintf( $block, $key ) ) ) );

		$this->assertSame( 'Access denied', $render( 'wp_version' ) );
		$this->assertSame( (string) wp_count_posts()->publish, $render( 'post_count' ) );

		// unknown keys keep the content.
		$this->assertSame( '—', $render( 'unknown' ) );

		$this->log_in();
		$this->assertSame( get_bloginfo( 'version' ), $render( 'wp_version' ) );
	}

	/**
	 * Test the pattern: every bound value uses a known key of this source.
	 *
	 * @return void
	 */
	public function test_pattern_uses_known_keys(): void {
		$pattern = \WP_Block_Patterns_Registry::get_instance()->get_registered( 'starship-console/status-panel-live' );
		$this->assertIsArray( $pattern );

		$this->assertSame( 9, preg_match_all( '#"source":"starship-console/site-status","args":\{"key":"([a-z_]+)"\}#', $pattern['content'], $matches ) );
		$fields = Site_Status_Object::get_instance()->get_fields();
		foreach ( $matches[1] as $key ) {
			$this->assertArrayHasKey( $key, $fields );
		}

		// the visitor sees no versions.
		$html = do_blocks( $pattern['content'] );
		$this->assertStringNotContainsString( PHP_VERSION, $html );
		$this->assertStringContainsString( 'Access denied', $html );
	}

	/**
	 * Test the script for the editor with its data.
	 *
	 * @return void
	 */
	public function test_enqueue_editor_script(): void {
		$this->log_in();
		Site_Status_Object::get_instance()->enqueue_editor_script();

		$this->assertTrue( wp_script_is( Site_Status_Object::EDITOR_SCRIPT ) );
		$script = wp_scripts()->registered[ Site_Status_Object::EDITOR_SCRIPT ];
		$this->assertSame( array( 'wp-blocks' ), $script->deps );
		$this->assertStringEndsWith( 'assets/js/site-status.js', $script->src );
		$this->assertFileExists( get_template_directory() . '/assets/js/site-status.js' );

		$inline = implode( '', (array) wp_scripts()->get_data( Site_Status_Object::EDITOR_SCRIPT, 'before' ) );
		$this->assertSame( 1, preg_match( '#^window\.starshipConsoleSiteStatus = (.*);$#s', $inline, $matches ) );
		$data = json_decode( $matches[1], true );
		$this->assertIsArray( $data );
		$this->assertSame( Site_Status_Object::SOURCE, $data['source'] );
		$this->assertSame( array( 'key' => 'wp_version', 'label' => 'WordPress version' ), $data['fields'][0] );
		$this->assertSame( get_bloginfo( 'version' ), $data['values']['wp_version'] );
	}

	/**
	 * Test the current stardate and the values of the ship.
	 *
	 * @return void
	 */
	public function test_stardate_and_ship_values(): void {
		$status = Site_Status_Object::get_instance();
		$this->assertSame( $status->format_stardate( time() ), $status->get_value( 'current_stardate' ) );

		update_option( 'starship_console_ship_name', 'USS Testing' );
		update_option( 'starship_console_ship_registry', 'NCC-12345' );
		$this->assertSame( 'USS Testing', $status->get_value( 'ship_name' ) );
		$this->assertSame( 'NCC-12345', $status->get_value( 'ship_registry' ) );
		$this->assertSame( 'USS Testing · NCC-12345', $status->get_value( 'ship_identity' ) );
	}

	/**
	 * Test the level of Site Health.
	 *
	 * @return void
	 */
	public function test_site_health_level(): void {
		$status = Site_Status_Object::get_instance();
		$this->assertSame( '', $status->get_site_health_level() );

		set_transient( Site_Status_Object::SITE_HEALTH_TRANSIENT, '{"good":20,"recommended":0,"critical":0}' );
		$this->assertSame( 'good', $status->get_site_health_level() );
		set_transient( Site_Status_Object::SITE_HEALTH_TRANSIENT, '{"good":10,"recommended":10,"critical":0}' );
		$this->assertSame( 'recommended', $status->get_site_health_level() );
		set_transient( Site_Status_Object::SITE_HEALTH_TRANSIENT, '{"good":20,"recommended":0,"critical":1}' );
		$this->assertSame( 'critical', $status->get_site_health_level() );
	}
}
