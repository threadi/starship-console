<?php
/**
 * Tests for class StarshipConsole\Theme\Init.
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests\Unit\Theme;

use StarshipConsole\Tests\starshipConsoleTests;

/**
 * Object to test functions in class StarshipConsole\Theme\Init.
 */
class Init extends starshipConsoleTests {

	/**
	 * Remove the translations loaded by a test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		unload_textdomain( 'starship-console' );
		parent::tear_down();
	}

	/**
	 * Test if the theme is active in the tests (see tests/bootstrap.php).
	 *
	 * @return void
	 */
	public function test_theme_is_active(): void {
		$this->assertSame( 'starship-console', get_template() );
		$this->assertSame( 'starship-console', get_stylesheet() );
		$this->assertSame( 'Starship Console', wp_get_theme()->get( 'Name' ) );
		$this->assertTrue( wp_is_block_theme() );
	}

	/**
	 * Test if init() registers the hooks of all features.
	 *
	 * The theme is already initialized when the tests start; a second call must not register anything twice.
	 *
	 * @return void
	 */
	public function test_init_registers_all_features(): void {
		\StarshipConsole\Theme\Init::get_instance()->init();

		$this->assertSame( 10, has_action( 'after_setup_theme', array( \StarshipConsole\Theme\Init::get_instance(), 'setup' ) ) );
		$this->assertSame( 10, has_action( 'wp_enqueue_scripts', array( \StarshipConsole\Theme\Assets::get_instance(), 'enqueue' ) ) );
		$this->assertSame( 10, has_filter( 'script_module_data_starship-console-lcars', array( \StarshipConsole\Theme\Assets::get_instance(), 'add_script_module_data' ) ) );
		$this->assertSame( 10, has_filter( 'render_block', array( \StarshipConsole\Theme\Assets::get_instance(), 'hide_disabled_elements' ) ) );
		$this->assertSame( 10, has_action( 'init', array( \StarshipConsole\Theme\Extras::get_instance(), 'register_block_styles' ) ) );
		$this->assertSame( 10, has_filter( 'render_block_core/post-date', array( \StarshipConsole\Theme\Extras::get_instance(), 'show_post_date_as_stardate' ) ) );
		$this->assertSame( 10, has_filter( 'render_block_core/paragraph', array( \StarshipConsole\Theme\Extras::get_instance(), 'fill_stardate_clock' ) ) );
		$this->assertSame( 10, has_filter( 'body_class', array( \StarshipConsole\Theme\Extras::get_instance(), 'add_alert_class' ) ) );
		$this->assertSame( 10, has_action( 'wp_enqueue_scripts', array( \StarshipConsole\Theme\Extras::get_instance(), 'enqueue_view_transitions' ) ) );
		$this->assertSame( 10, has_action( 'enqueue_block_assets', array( \StarshipConsole\Theme\Extras::get_instance(), 'enqueue_stardate_editor_script' ) ) );
		$this->assertSame( 10, has_action( 'init', array( \StarshipConsole\Theme\Settings::get_instance(), 'register' ) ) );
		$this->assertSame( 10, has_action( 'admin_post_starship_console_demo_install', array( \StarshipConsole\Theme\Demo::get_instance(), 'handle_install' ) ) );
		$this->assertSame( 10, has_action( 'admin_post_starship_console_demo_remove', array( \StarshipConsole\Theme\Demo::get_instance(), 'handle_remove' ) ) );
		$this->assertSame( 10, has_action( 'admin_notices', array( \StarshipConsole\Theme\Demo::get_instance(), 'show_notice' ) ) );
		$this->assertSame( 10, has_action( 'init', array( \StarshipConsole\Theme\Patterns::get_instance(), 'register_category' ) ) );
		$this->assertSame( 10, has_filter( 'update_themes_github.com', array( \StarshipConsole\Theme\Updates::get_instance(), 'check' ) ) );
		$this->assertSame( 10, has_action( 'init', array( \StarshipConsole\Theme\Site_Status::get_instance(), 'register' ) ) );
		$this->assertSame( 10, has_action( 'enqueue_block_editor_assets', array( \StarshipConsole\Theme\Site_Status::get_instance(), 'enqueue_editor_script' ) ) );

		// each callback is registered only once.
		global $wp_filter;
		$callbacks = $wp_filter['wp_enqueue_scripts']->callbacks[10] ?? array();
		$assets    = array_filter(
			$callbacks,
			static fn( array $callback ): bool => is_array( $callback['function'] ) && $callback['function'][0] instanceof \StarshipConsole\Theme\Assets
		);
		$this->assertCount( 1, $assets );
	}

	/**
	 * Return the classes of the theme, which are singletons.
	 *
	 * @return array<string,array{0: class-string}>
	 */
	public static function provide_singletons(): array {
		return array(
			'Init'     => array( \StarshipConsole\Theme\Init::class ),
			'Assets'   => array( \StarshipConsole\Theme\Assets::class ),
			'Settings' => array( \StarshipConsole\Theme\Settings::class ),
			'Demo'     => array( \StarshipConsole\Theme\Demo::class ),
			'Patterns' => array( \StarshipConsole\Theme\Patterns::class ),
			'Updates'  => array( \StarshipConsole\Theme\Updates::class ),
			'Status'   => array( \StarshipConsole\Theme\Site_Status::class ),
			'Extras'   => array( \StarshipConsole\Theme\Extras::class ),
		);
	}

	/**
	 * Test if a singleton creates its object on the first call and returns it afterwards.
	 *
	 * The object of the running theme is restored at the end, as its hooks refer to it.
	 *
	 * @dataProvider provide_singletons
	 *
	 * @param class-string $class_name The class.
	 *
	 * @return void
	 */
	public function test_singleton( string $class_name ): void {
		$property = new \ReflectionProperty( $class_name, 'instance' );
		$original = $property->getValue();

		// no object can be created from outside.
		$this->assertTrue( ( new \ReflectionMethod( $class_name, '__construct' ) )->isPrivate() );
		$this->assertTrue( ( new \ReflectionMethod( $class_name, '__clone' ) )->isPrivate() );

		// the first call creates the object, the next calls return it.
		$property->setValue( null, null );
		$created = $class_name::get_instance();
		$this->assertInstanceOf( $class_name, $created );
		$this->assertSame( $created, $class_name::get_instance() );

		// restore the object of the running theme.
		$property->setValue( null, $original );
		if ( null !== $original ) {
			$this->assertSame( $original, $class_name::get_instance() );
		}
	}

	/**
	 * Test if the setup adds the CSS of the theme to the editor.
	 *
	 * @return void
	 */
	public function test_setup_adds_editor_style(): void {
		global $editor_styles;
		$editor_styles = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		\StarshipConsole\Theme\Init::get_instance()->setup();

		$this->assertContains( 'assets/css/lcars.css', $editor_styles );
	}

	/**
	 * Test if the translations of the theme are loaded.
	 *
	 * @return void
	 */
	public function test_translations(): void {
		// test 1: English by default.
		\StarshipConsole\Theme\Init::get_instance()->setup();
		$this->assertSame( 'Back', __( 'Back', 'starship-console' ) );
		unload_textdomain( 'starship-console' );

		// test 2: German with the German locale (set via filter, as the test system has no German language pack).
		// WordPress loads the translation just in time with the first translated text.
		add_filter( 'locale', static fn(): string => 'de_DE' );
		\StarshipConsole\Theme\Init::get_instance()->setup();
		$this->assertSame( 'Zurück', __( 'Back', 'starship-console' ) );
		$this->assertSame( 'Ton: an', __( 'Sound: on', 'starship-console' ) );
	}
}
