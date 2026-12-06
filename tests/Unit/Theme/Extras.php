<?php
/**
 * Tests for class StarshipConsole\Theme\Extras.
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests\Unit\Theme;

use StarshipConsole\Theme\Extras as Extras_Object;
use StarshipConsole\Theme\Site_Status;
use StarshipConsole\Tests\starshipConsoleTests;
use WP_Block_Styles_Registry;

/**
 * Object to test functions in class StarshipConsole\Theme\Extras.
 */
class Extras extends starshipConsoleTests {

	/**
	 * Clean up after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		delete_transient( Site_Status::SITE_HEALTH_TRANSIENT );
		wp_dequeue_style( Extras_Object::VIEW_TRANSITIONS_HANDLE );
		wp_deregister_style( Extras_Object::VIEW_TRANSITIONS_HANDLE );
		wp_dequeue_script( Extras_Object::STARDATE_EDITOR_HANDLE );
		wp_deregister_script( Extras_Object::STARDATE_EDITOR_HANDLE );
		set_current_screen( 'front' );
		parent::tear_down();
	}

	/**
	 * Test the block style "Stardate" for the date block.
	 *
	 * @return void
	 */
	public function test_block_style(): void {
		$this->assertTrue( WP_Block_Styles_Registry::get_instance()->is_registered( 'core/post-date', Extras_Object::STARDATE_STYLE ) );

		// registered again (it is registered on "init" before the tests start).
		unregister_block_style( 'core/post-date', Extras_Object::STARDATE_STYLE );
		Extras_Object::get_instance()->register_block_styles();
		$style = WP_Block_Styles_Registry::get_instance()->get_registered( 'core/post-date', Extras_Object::STARDATE_STYLE );
		$this->assertIsArray( $style );
		$this->assertSame( 'Stardate', $style['label'] );
	}

	/**
	 * Test the name of the ship.
	 *
	 * @return void
	 */
	public function test_ship_name(): void {
		$extras = Extras_Object::get_instance();

		update_option( 'blogname', 'Enterprise of Hope' );
		$this->assertSame( 'USS Enterprise of Hope', $extras->get_default_ship_name() );
		$this->assertSame( 'USS Enterprise of Hope', $extras->get_ship_name() );

		// no second prefix.
		update_option( 'blogname', 'U.S.S. Testing' );
		$this->assertSame( 'U.S.S. Testing', $extras->get_ship_name() );
		update_option( 'blogname', 'uss Lower' );
		$this->assertSame( 'uss Lower', $extras->get_ship_name() );

		// without site title.
		update_option( 'blogname', '' );
		$this->assertSame( 'USS Starship Console', $extras->get_ship_name() );

		// the setting wins.
		update_option( 'starship_console_ship_name', '  ISS Example  ' );
		$this->assertSame( 'ISS Example', $extras->get_ship_name() );
	}

	/**
	 * Test the registry number of the ship.
	 *
	 * @return void
	 */
	public function test_ship_registry(): void {
		$extras   = Extras_Object::get_instance();
		$registry = $extras->get_default_ship_registry();
		$this->assertMatchesRegularExpression( '/^NCC-[1-9]\d{4}$/', $registry );

		// always the same for the same address, another one for another address.
		$this->assertSame( $registry, $extras->get_default_ship_registry() );
		add_filter( 'home_url', static fn(): string => 'https://another.example' );
		$this->assertNotSame( $registry, $extras->get_default_ship_registry() );
		remove_all_filters( 'home_url' );

		$this->assertSame( $registry, $extras->get_ship_registry() );
		update_option( 'starship_console_ship_registry', 'NX-01' );
		$this->assertSame( 'NX-01', $extras->get_ship_registry() );
		update_option( 'starship_console_ship_name', 'USS Example' );
		$this->assertSame( 'USS Example · NX-01', $extras->get_ship_identity() );
	}

	/**
	 * Test the time zone for the browser.
	 *
	 * @return void
	 */
	public function test_timezone(): void {
		// the offset comes from the time zone (60 or 120 minutes, depending on summer time).
		update_option( 'timezone_string', 'Europe/Berlin' );
		$timezone = Extras_Object::get_instance()->get_timezone();
		$this->assertSame( 'Europe/Berlin', $timezone['name'] );
		$this->assertContains( $timezone['offset'], array( 60, 120 ) );

		// manual offset.
		update_option( 'timezone_string', '' );
		update_option( 'gmt_offset', 5.5 );
		$this->assertSame( array( 'name' => '', 'offset' => 330 ), Extras_Object::get_instance()->get_timezone() );

		// "UTC" is no region: the offset is used.
		update_option( 'timezone_string', 'UTC' );
		update_option( 'gmt_offset', 0 );
		$this->assertSame( array( 'name' => '', 'offset' => 0 ), Extras_Object::get_instance()->get_timezone() );
	}

	/**
	 * Render a date block for a post.
	 *
	 * @param int    $post_id    The post.
	 * @param string $attributes The attributes of the block as JSON.
	 *
	 * @return string
	 */
	private function render_date( int $post_id, string $attributes = '{}' ): string {
		$block = new \WP_Block( parse_blocks( '<!-- wp:post-date ' . $attributes . ' /-->' )[0], array( 'postId' => $post_id ) );
		return $block->render();
	}

	/**
	 * Test dates as stardate.
	 *
	 * @return void
	 */
	public function test_post_date_as_stardate(): void {
		update_option( 'timezone_string', 'UTC' );
		update_option( 'date_format', 'Y-m-d' );
		$post_id = self::factory()->post->create( array( 'post_date' => '1987-01-01 00:00:00' ) );

		// without the block style: the normal date.
		$html = $this->render_date( $post_id );
		$this->assertStringContainsString( '1987-01-01', $html );
		$this->assertStringNotContainsString( 'Stardate', $html );

		// with the block style.
		$html = $this->render_date( $post_id, '{"className":"is-style-lcars-stardate"}' );
		$this->assertStringContainsString( '>Stardate 41000.0<', $html );
		$this->assertStringContainsString( 'title="1987-01-01"', $html );
		$this->assertStringContainsString( 'datetime="1987-01-01T00:00:00+00:00"', $html );
		$this->assertStringContainsString( 'lcars-stardate', $html );

		// with a link to the post.
		$html = $this->render_date( $post_id, '{"className":"is-style-lcars-stardate","isLink":true}' );
		$this->assertStringContainsString( '<a ', $html );
		$this->assertMatchesRegularExpression( '#<time [^>]*>(<a [^>]*>)?Stardate 41000\.0<#', $html );

		// all dates with the setting.
		update_option( 'starship_console_stardate_posts', 1 );
		$this->assertStringContainsString( '>Stardate 41000.0<', $this->render_date( $post_id ) );
	}

	/**
	 * Test dates without a time element or without a readable date.
	 *
	 * @return void
	 */
	public function test_post_date_as_stardate_invalid(): void {
		update_option( 'starship_console_stardate_posts', 1 );
		$extras = Extras_Object::get_instance();
		$block  = array( 'attrs' => array() );
		$this->assertSame( '<div>no time</div>', $extras->show_post_date_as_stardate( '<div>no time</div>', $block ) );
		$this->assertSame( '<div><time>x</time></div>', $extras->show_post_date_as_stardate( '<div><time>x</time></div>', $block ) );
		$this->assertSame( '<div><time datetime="never">x</time></div>', $extras->show_post_date_as_stardate( '<div><time datetime="never">x</time></div>', $block ) );
	}

	/**
	 * Test the stardate clock.
	 *
	 * @return void
	 */
	public function test_stardate_clock(): void {
		$html = do_blocks( '<!-- wp:paragraph {"className":"lcars-stardate-clock"} --><p class="lcars-stardate-clock">Stardate</p><!-- /wp:paragraph -->' );
		$this->assertMatchesRegularExpression( '#<p[^>]*>Stardate \d{5}\.\d</p>#', $html );

		// other paragraphs stay as they are.
		$this->assertMatchesRegularExpression( '#<p[^>]*>Stardate</p>#', do_blocks( '<!-- wp:paragraph --><p>Stardate</p><!-- /wp:paragraph -->' ) );
		$this->assertSame( 'x', Extras_Object::get_instance()->fill_stardate_clock( 'x', array( 'attrs' => array( 'className' => array( 'no string' ) ) ) ) );
	}

	/**
	 * Test the alert levels.
	 *
	 * @return void
	 */
	public function test_alert_level(): void {
		$extras = Extras_Object::get_instance();
		$this->assertSame( '', $extras->get_alert_level() );
		$this->assertSame( array( 'home' ), $extras->add_alert_class( array( 'home' ) ) );

		// 404 page: yellow alert, also for visitors.
		$this->go_to( home_url( '/?p=999999' ) );
		$this->assertTrue( is_404() );
		$this->assertSame( 'yellow', $extras->get_alert_level() );
		$this->assertContains( 'lcars-alert-yellow', get_body_class() );
		update_option( 'starship_console_alert_404', 0 );
		$this->assertSame( '', $extras->get_alert_level() );
		$this->go_to( home_url( '/' ) );

		// Site Health: off by default, then only for administrators.
		$this->log_in();
		set_transient( Site_Status::SITE_HEALTH_TRANSIENT, '{"good":20,"recommended":0,"critical":1}' );
		$this->assertSame( '', $extras->get_alert_level() );
		update_option( 'starship_console_alert_site_health', 1 );
		wp_set_current_user( 0 );
		set_transient( Site_Status::SITE_HEALTH_TRANSIENT, '{"good":20,"recommended":0,"critical":1}' );
		$this->assertSame( '', $extras->get_alert_level() );
		$this->log_in( 'editor' );
		$this->assertSame( '', $extras->get_alert_level() );
		$this->log_in();
		$this->assertSame( 'red', $extras->get_alert_level() );
		$this->assertSame( array( 'lcars-alert-red' ), $extras->add_alert_class( array() ) );

		set_transient( Site_Status::SITE_HEALTH_TRANSIENT, '{"good":10,"recommended":10,"critical":0}' );
		$this->assertSame( 'yellow', $extras->get_alert_level() );
		set_transient( Site_Status::SITE_HEALTH_TRANSIENT, '{"good":20,"recommended":0,"critical":0}' );
		$this->assertSame( '', $extras->get_alert_level() );

		// switched off.
		set_transient( Site_Status::SITE_HEALTH_TRANSIENT, '{"good":20,"recommended":0,"critical":1}' );
		update_option( 'starship_console_alert_site_health', 0 );
		$this->assertSame( '', $extras->get_alert_level() );
	}

	/**
	 * Test that a red alert from Site Health wins over the yellow alert of the 404 page.
	 *
	 * @return void
	 */
	public function test_alert_level_red_wins(): void {
		update_option( 'starship_console_alert_site_health', 1 );
		$this->log_in();
		set_transient( Site_Status::SITE_HEALTH_TRANSIENT, '{"good":20,"recommended":0,"critical":1}' );
		$this->go_to( home_url( '/?p=999999' ) );
		$this->assertSame( 'red', Extras_Object::get_instance()->get_alert_level() );
	}

	/**
	 * Test the styles for the page transitions.
	 *
	 * @return void
	 */
	public function test_view_transitions(): void {
		Extras_Object::get_instance()->enqueue_view_transitions();
		$this->assertTrue( wp_style_is( Extras_Object::VIEW_TRANSITIONS_HANDLE ) );
		$this->assertStringEndsWith( 'assets/css/view-transitions.css', wp_styles()->registered[ Extras_Object::VIEW_TRANSITIONS_HANDLE ]->src );
		$this->assertFileExists( get_template_directory() . '/assets/css/view-transitions.css' );

		wp_dequeue_style( Extras_Object::VIEW_TRANSITIONS_HANDLE );
		wp_deregister_style( Extras_Object::VIEW_TRANSITIONS_HANDLE );
		update_option( 'starship_console_view_transitions', 0 );
		Extras_Object::get_instance()->enqueue_view_transitions();
		$this->assertFalse( wp_style_is( Extras_Object::VIEW_TRANSITIONS_HANDLE ) );
	}

	/**
	 * Test the script for stardates in the editor: only in the backend, with its settings.
	 *
	 * @return void
	 */
	public function test_stardate_editor_script(): void {
		$extras = Extras_Object::get_instance();

		// not on the website.
		$extras->enqueue_stardate_editor_script();
		$this->assertFalse( wp_script_is( Extras_Object::STARDATE_EDITOR_HANDLE ) );

		set_current_screen( 'post' );
		update_option( 'starship_console_stardate_posts', 1 );
		$extras->enqueue_stardate_editor_script();
		$this->assertTrue( wp_script_is( Extras_Object::STARDATE_EDITOR_HANDLE ) );
		$this->assertStringEndsWith( 'assets/js/stardate-editor.js', wp_scripts()->registered[ Extras_Object::STARDATE_EDITOR_HANDLE ]->src );
		$this->assertFileExists( get_template_directory() . '/assets/js/stardate-editor.js' );

		$inline = implode( '', (array) wp_scripts()->get_data( Extras_Object::STARDATE_EDITOR_HANDLE, 'before' ) );
		$this->assertSame( 1, preg_match( '#^window\.starshipConsoleStardate = (.*);$#s', $inline, $matches ) );
		$this->assertSame(
			array(
				'all'          => true,
				'label'        => 'Stardate %s',
				'decimalPoint' => '.',
			),
			json_decode( $matches[1], true )
		);
	}
}
