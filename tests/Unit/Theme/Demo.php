<?php
/**
 * Tests for class StarshipConsole\Theme\Demo.
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests\Unit\Theme;

use StarshipConsole\Theme\Demo as Demo_Object;
use StarshipConsole\Tests\starshipConsoleTests;
use WPDieException;

/**
 * Object to test functions in class StarshipConsole\Theme\Demo.
 */
class Demo extends starshipConsoleTests {

	/**
	 * The URL of the last redirect.
	 *
	 * @var string
	 */
	private string $redirect = '';

	/**
	 * Prepare each test: redirects are recorded instead of sent, and the request does not end.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		$this->redirect = '';
		add_filter(
			'wp_redirect',
			function ( string $location ): false {
				$this->redirect = $location;
				return false;
			}
		);
		add_filter( 'starship_console_demo_end_request', '__return_false' );
	}

	/**
	 * Remove the demo content after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		Demo_Object::get_instance()->remove();
		parent::tear_down();
	}

	/**
	 * Return the IDs of all content of the demo.
	 *
	 * @param string $post_type The post type.
	 *
	 * @return array<int,int>
	 */
	private function get_demo_posts( string $post_type ): array {
		return get_posts(
			array(
				'post_type'   => $post_type,
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_key'    => Demo_Object::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
	}

	/**
	 * Test the installation: pages, posts, category, menu and the changed options.
	 *
	 * @return void
	 */
	public function test_install(): void {
		$this->assertFalse( Demo_Object::get_instance()->is_installed() );

		$this->assertTrue( Demo_Object::get_instance()->install() );
		$this->assertTrue( Demo_Object::get_instance()->is_installed() );

		// pages: 4 main pages and 3 sub-pages of "Engineering".
		$pages = $this->get_demo_posts( 'page' );
		$this->assertCount( 7, $pages );
		$engineering = get_page_by_path( 'engineering' );
		$this->assertInstanceOf( \WP_Post::class, $engineering );
		$this->assertCount( 3, get_children( array( 'post_parent' => $engineering->ID ) ) );

		// posts in the category "Log".
		$posts = $this->get_demo_posts( 'post' );
		$this->assertCount( 4, $posts );
		$category = get_term_by( 'slug', 'starship-console-log', 'category' );
		$this->assertInstanceOf( \WP_Term::class, $category );
		foreach ( $posts as $post_id ) {
			$this->assertTrue( has_category( $category->term_id, $post_id ) );
		}

		// menu with a submenu.
		$menus = $this->get_demo_posts( 'wp_navigation' );
		$this->assertCount( 1, $menus );
		$this->assertStringContainsString( 'wp:navigation-submenu', (string) get_post_field( 'post_content', $menus[0] ) );

		// front page and posts page.
		$this->assertSame( 'page', get_option( 'show_on_front' ) );
		$this->assertSame( 'Bridge', get_the_title( (int) get_option( 'page_on_front' ) ) );
		$this->assertSame( 'Log', get_the_title( (int) get_option( 'page_for_posts' ) ) );

		// the content uses the patterns of the theme.
		$bridge = get_post( (int) get_option( 'page_on_front' ) );
		$this->assertInstanceOf( \WP_Post::class, $bridge );
		$this->assertStringContainsString( '<!-- wp:pattern {"slug":"starship-console/status-panel-live"} /-->', $bridge->post_content );

		// a second installation is not possible.
		$this->assertFalse( Demo_Object::get_instance()->install() );
		$this->assertCount( 7, $this->get_demo_posts( 'page' ) );
	}

	/**
	 * Test if the removal restores the previous state, including options which did not exist before.
	 *
	 * @return void
	 */
	public function test_remove_restores_previous_state(): void {
		// state before: own content and a front page with posts, "page_for_posts" did not exist.
		$own_page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		update_option( 'show_on_front', 'posts' );
		update_option( 'page_on_front', $own_page );
		delete_option( 'page_for_posts' );

		Demo_Object::get_instance()->install();

		// the demo content is edited and own content is added after the installation.
		$demo_post = $this->get_demo_posts( 'post' )[0];
		wp_update_post(
			array(
				'ID'         => $demo_post,
				'post_title' => 'Edited',
			)
		);
		$own_post = self::factory()->post->create();

		$this->assertTrue( Demo_Object::get_instance()->remove() );

		// the demo content is gone, also the edited post.
		$this->assertFalse( Demo_Object::get_instance()->is_installed() );
		$this->assertEmpty( $this->get_demo_posts( 'page' ) );
		$this->assertEmpty( $this->get_demo_posts( 'post' ) );
		$this->assertEmpty( $this->get_demo_posts( 'wp_navigation' ) );
		$this->assertNull( get_post( $demo_post ) );
		$this->assertFalse( get_term_by( 'slug', 'starship-console-log', 'category' ) );

		// own content stays.
		$this->assertInstanceOf( \WP_Post::class, get_post( $own_page ) );
		$this->assertInstanceOf( \WP_Post::class, get_post( $own_post ) );

		// the options have their previous values; the missing one is missing again.
		$this->assertSame( 'posts', get_option( 'show_on_front' ) );
		$this->assertSame( $own_page, (int) get_option( 'page_on_front' ) );
		$this->assertFalse( get_option( 'page_for_posts' ) );
		$this->assertFalse( get_option( Demo_Object::OPTION ) );
	}

	/**
	 * Test if an existing category "Log" is used and kept on removal.
	 *
	 * @return void
	 */
	public function test_existing_category_is_kept(): void {
		$category_id = self::factory()->category->create( array( 'slug' => 'starship-console-log' ) );

		Demo_Object::get_instance()->install();
		foreach ( $this->get_demo_posts( 'post' ) as $post_id ) {
			$this->assertTrue( has_category( $category_id, $post_id ) );
		}

		Demo_Object::get_instance()->remove();
		$this->assertInstanceOf( \WP_Term::class, get_term( $category_id, 'category' ) );
	}

	/**
	 * Test if content, which is not marked as demo content, is never deleted (e.g. a manipulated log).
	 *
	 * @return void
	 */
	public function test_remove_deletes_only_demo_content(): void {
		$own_page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		Demo_Object::get_instance()->install();

		$log            = get_option( Demo_Object::OPTION );
		$log['posts'][] = $own_page;
		update_option( Demo_Object::OPTION, $log, false );

		Demo_Object::get_instance()->remove();
		$this->assertInstanceOf( \WP_Post::class, get_post( $own_page ) );
	}

	/**
	 * Test if nothing happens without an installation.
	 *
	 * @return void
	 */
	public function test_remove_without_installation(): void {
		$this->assertFalse( Demo_Object::get_instance()->remove() );
	}

	/**
	 * Test the URL of the actions: unescaped, as JavaScript opens it.
	 *
	 * @return void
	 */
	public function test_get_action_url(): void {
		$this->log_in();
		$url = Demo_Object::get_instance()->get_action_url( 'install' );

		$this->assertStringStartsWith( admin_url( 'admin-post.php?' ), $url );
		$this->assertStringContainsString( 'action=starship_console_demo_install&_wpnonce=', $url );
		$this->assertStringNotContainsString( '&amp;', $url );
	}

	/**
	 * Test the installation and removal via the actions of the settings page.
	 *
	 * @return void
	 */
	public function test_handle_install_and_remove(): void {
		$this->log_in();

		// install.
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'starship_console_demo_install' );
		Demo_Object::get_instance()->handle_install();
		$this->assertTrue( Demo_Object::get_instance()->is_installed() );
		$this->assertStringContainsString( 'page=starship-console', $this->redirect );
		$this->assertStringContainsString( 'starship_console_demo=installed', $this->redirect );

		// remove.
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'starship_console_demo_remove' );
		Demo_Object::get_instance()->handle_remove();
		$this->assertFalse( Demo_Object::get_instance()->is_installed() );
		$this->assertStringContainsString( 'starship_console_demo=removed', $this->redirect );
	}

	/**
	 * Test if the installation fails without a valid nonce.
	 *
	 * @return void
	 */
	public function test_handle_install_without_nonce(): void {
		$this->log_in();
		$_REQUEST['_wpnonce'] = 'invalid';

		$this->expectException( WPDieException::class );
		Demo_Object::get_instance()->handle_install();
	}

	/**
	 * Test if users without permission cannot install the demo content.
	 *
	 * @return void
	 */
	public function test_handle_install_without_permission(): void {
		$this->log_in( 'editor' );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'starship_console_demo_install' );

		try {
			Demo_Object::get_instance()->handle_install();
			$this->fail( 'The installation must stop.' );
		} catch ( WPDieException $e ) {
			$this->assertStringContainsString( 'not allowed', $e->getMessage() );
		}
		$this->assertFalse( Demo_Object::get_instance()->is_installed() );
	}

	/**
	 * Test the notices after the actions.
	 *
	 * @return void
	 */
	public function test_show_notice(): void {
		$this->log_in();
		$notice = static function (): string {
			ob_start();
			Demo_Object::get_instance()->show_notice();
			return (string) ob_get_clean();
		};

		// test 1: without action no notice.
		$this->assertSame( '', $notice() );

		// test 2: the states.
		$_GET['starship_console_demo'] = 'installed';
		$this->assertStringContainsString( 'notice-success', $notice() );
		$_GET['starship_console_demo'] = 'removed';
		$this->assertStringContainsString( 'previous state restored', $notice() );
		$_GET['starship_console_demo'] = 'failed';
		$this->assertStringContainsString( 'notice-error', $notice() );

		// test 3: unknown state.
		$_GET['starship_console_demo'] = 'unknown';
		$this->assertSame( '', $notice() );

		// test 4: users without permission.
		$_GET['starship_console_demo'] = 'installed';
		$this->log_in( 'editor' );
		$this->assertSame( '', $notice() );
	}

	/**
	 * Test the settings page shows the action for the current state.
	 *
	 * @return void
	 */
	public function test_get_settings_url(): void {
		$url = Demo_Object::get_instance()->get_settings_url( array( 'starship_console_demo' => 'installed' ) );
		$this->assertSame( admin_url( 'themes.php?page=starship-console&tab=starship_console_demo&starship_console_demo=installed' ), $url );
	}
}
