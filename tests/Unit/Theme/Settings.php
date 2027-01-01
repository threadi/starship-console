<?php
/**
 * Tests for class StarshipConsole\Theme\Settings.
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests\Unit\Theme;

use StarshipConsole\Theme\Settings as Settings_Object;
use StarshipConsole\Tests\starshipConsoleTests;

/**
 * Object to test functions in class StarshipConsole\Theme\Settings.
 */
class Settings extends starshipConsoleTests {

	/**
	 * Test if the package for the settings is available (installed with Composer).
	 *
	 * @return void
	 */
	public function test_package_available(): void {
		$this->assertTrue( Settings_Object::get_instance()->is_package_available() );
	}

	/**
	 * Return the options of the theme with their default values.
	 *
	 * @return array<string,array{0: string, 1: int|string}>
	 */
	public static function provide_options(): array {
		return array(
			'sound enabled'  => array( 'starship_console_sound_enabled', 1 ),
			'sound default'  => array( 'starship_console_sound_default', 'on' ),
			'volume'         => array( 'starship_console_sound_volume', 40 ),
			'delay'          => array( 'starship_console_sound_delay', 110 ),
			'nav mode'       => array( 'starship_console_nav_mode', 'rearrange' ),
			'animation'      => array( 'starship_console_nav_animation', 1 ),
			'random numbers' => array( 'starship_console_random_numbers', 1 ),
			'ship name'      => array( 'starship_console_ship_name', '' ),
			'ship registry'  => array( 'starship_console_ship_registry', '' ),
		) + array_combine(
			array_keys( Settings_Object::EXTRAS ),
			array_map(
				static fn( string $name, int $value ): array => array( 'starship_console_' . $name, $value ),
				array_keys( Settings_Object::EXTRAS ),
				Settings_Object::EXTRAS
			)
		);
	}

	/**
	 * Test if each option is registered in the settings with its default value.
	 *
	 * @dataProvider provide_options
	 *
	 * @param string     $option  The name of the option.
	 * @param int|string $default The default value.
	 *
	 * @return void
	 */
	public function test_option_is_registered( string $option, int|string $default ): void {
		$setting = Settings_Object::get_instance()->get_settings_object()->get_setting( $option );
		$this->assertInstanceOf( \easySettingsForWordPress\Setting::class, $setting );
		$this->assertSame( $default, $setting->get_default() );
	}

	/**
	 * Test if the settings page lies under Appearance.
	 *
	 * @return void
	 */
	public function test_settings_page_under_appearance(): void {
		$this->log_in();
		set_current_screen( 'dashboard' );
		global $submenu;

		do_action( 'admin_menu' );

		$slugs = array_column( $submenu['themes.php'] ?? array(), 2 );
		$this->assertContains( Settings_Object::PAGE, $slugs );
		set_current_screen( 'front' );
	}

	/**
	 * Test if the scripts of the package are loaded on the settings page under Appearance.
	 *
	 * @return void
	 */
	public function test_enqueue_on_settings_page(): void {
		$this->assertTrue( apply_filters( 'starship_console_enqueue_styles_and_scripts', false, 'appearance_page_starship-console' ) );
		$this->assertFalse( apply_filters( 'starship_console_enqueue_styles_and_scripts', false, 'appearance_page_other' ) );
		$this->assertTrue( apply_filters( 'starship_console_enqueue_styles_and_scripts', true, 'index.php' ) );
	}

	/**
	 * Test if all texts of the package are translatable texts of the theme.
	 *
	 * @return void
	 */
	public function test_translations(): void {
		$translations = Settings_Object::get_instance()->get_translations();
		$this->assertGreaterThan( 40, count( $translations ) );
		foreach ( $translations as $key => $text ) {
			$this->assertNotEmpty( $text, 'Empty text: ' . $key );
		}
	}

	/**
	 * Test the settings for the front end with the default values.
	 *
	 * @return void
	 */
	public function test_get_frontend_config_defaults(): void {
		update_option( 'timezone_string', 'Europe/Berlin' );
		$this->assertSame(
			array(
				'soundEnabled'   => true,
				'soundDefault'   => 'on',
				'volume'         => 40,
				'delay'          => 110,
				'navMode'        => 'rearrange',
				'animation'      => true,
				'randomNumbers'  => true,
				'stardateClock'  => true,
				'redAlert'       => true,
				'computerSearch' => true,
				'readAloud'      => true,
				'ambientHum'     => false,
				'statusMessages' => true,
				'easterEggs'     => true,
				'timezone'       => array(
					'name'   => 'Europe/Berlin',
					'offset' => (int) round( (float) get_option( 'gmt_offset' ) * 60 ),
				),
			),
			Settings_Object::get_instance()->get_frontend_config()
		);
	}

	/**
	 * Test if invalid values are corrected.
	 *
	 * @return void
	 */
	public function test_get_frontend_config_limits(): void {
		// test 1: too high.
		update_option( 'starship_console_sound_volume', 500 );
		update_option( 'starship_console_sound_delay', 1000 );
		update_option( 'starship_console_sound_default', 'unknown' );
		update_option( 'starship_console_nav_mode', 'unknown' );
		$config = Settings_Object::get_instance()->get_frontend_config();
		$this->assertSame( 100, $config['volume'] );
		$this->assertSame( 400, $config['delay'] );
		$this->assertSame( 'on', $config['soundDefault'] );
		$this->assertSame( 'rearrange', $config['navMode'] );

		// test 2: too low, also negative values.
		update_option( 'starship_console_sound_volume', -5 );
		update_option( 'starship_console_sound_delay', -50 );
		$config = Settings_Object::get_instance()->get_frontend_config();
		$this->assertSame( 1, $config['volume'] );
		$this->assertSame( 0, $config['delay'] );
	}

	/**
	 * Test the notice about the missing package.
	 *
	 * @return void
	 */
	public function test_missing_package_notice(): void {
		// test 1: administrators see it.
		$this->log_in();
		ob_start();
		Settings_Object::get_instance()->show_missing_package_notice();
		$this->assertStringContainsString( 'composer install', (string) ob_get_clean() );

		// test 2: other users do not.
		$this->log_in( 'editor' );
		ob_start();
		Settings_Object::get_instance()->show_missing_package_notice();
		$this->assertSame( '', ob_get_clean() );
	}

	/**
	 * Test the registration on a new settings object: page, tabs and settings.
	 *
	 * The registration runs on "init" before the tests start, so it is repeated here.
	 *
	 * @return void
	 */
	public function test_register(): void {
		$settings = Settings_Object::get_instance();
		$property = new \ReflectionProperty( $settings, 'settings_obj' );
		$original = $property->getValue( $settings );
		$property->setValue( $settings, null );

		try {
			$settings->register();
			$settings_obj = $settings->get_settings_object();
			$this->assertNotSame( $original, $settings_obj );

			// the page with its tabs in their order.
			$page = $settings_obj->get_page( Settings_Object::PAGE );
			$this->assertNotFalse( $page );
			$tabs = array_map( static fn( $tab ) => $tab->get_name(), $page->get_tabs() );
			$this->assertSame(
				array( 'starship_console_sound', 'starship_console_navigation', 'starship_console_display', 'starship_console_ship', 'starship_console_extras', 'starship_console_about' ),
				array_values( $tabs )
			);

			// the settings with their default values.
			$setting = $settings_obj->get_setting( 'starship_console_sound_volume' );
			$this->assertInstanceOf( \easySettingsForWordPress\Setting::class, $setting );
			$this->assertSame( 40, $setting->get_default() );
		} finally {
			$property->setValue( $settings, $original );
		}
	}

	/**
	 * Test the switches of the extras.
	 *
	 * @return void
	 */
	public function test_is_enabled(): void {
		$settings = Settings_Object::get_instance();
		foreach ( Settings_Object::EXTRAS as $name => $default ) {
			$this->assertSame( (bool) $default, $settings->is_enabled( $name ), $name );
		}

		update_option( 'starship_console_ambient_hum', 1 );
		update_option( 'starship_console_easter_eggs', 0 );
		$this->assertTrue( $settings->is_enabled( 'ambient_hum' ) );
		$this->assertFalse( $settings->is_enabled( 'easter_eggs' ) );
		$this->assertTrue( $settings->get_frontend_config()['ambientHum'] );
		$this->assertFalse( $settings->get_frontend_config()['easterEggs'] );

		// unknown switches are off.
		$this->assertFalse( $settings->is_enabled( 'unknown' ) );
	}

	/**
	 * Test that all settings are saved in one option.
	 *
	 * @return void
	 */
	public function test_single_option(): void {
		update_option( 'starship_console_sound_volume', 70 );
		update_option( 'starship_console_ship_name', 'Example' );

		$this->assertSame( 70, get_option( Settings_Object::OPTION )['starship_console_sound_volume'] );
		$this->assertSame( 70, Settings_Object::get_instance()->get( 'sound_volume' ) );
		$this->assertSame( 'Example', Settings_Object::get_instance()->get( 'ship_name' ) );

		global $wpdb;
		$this->assertSame( array( Settings_Object::OPTION ), $wpdb->get_col( "SELECT option_name FROM $wpdb->options WHERE option_name LIKE 'starship\\_console\\_%' OR option_name LIKE 'esfw\\_%'" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Test that the single options of version 1.0.0 are taken over.
	 *
	 * @return void
	 */
	public function test_merge_single_options(): void {
		global $wpdb;
		foreach ( array( 'starship_console_sound_volume' => '25', 'starship_console_nav_mode' => 'dropdown', 'starship_console_red_alert' => '0', 'starship_console_other' => 'x' ) as $name => $value ) {
			$wpdb->insert( $wpdb->options, array( 'option_name' => $name, 'option_value' => $value, 'autoload' => 'on' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		wp_cache_flush();

		// on a website this runs before the package registers its filters.
		remove_all_filters( 'pre_update_option_' . Settings_Object::OPTION );
		Settings_Object::get_instance()->merge_single_options();

		$config = Settings_Object::get_instance()->get_frontend_config();
		$this->assertSame( 25, $config['volume'] );
		$this->assertSame( 'dropdown', $config['navMode'] );
		$this->assertFalse( $config['redAlert'] );
		$this->assertTrue( $config['soundEnabled'] );

		// only the settings of the theme are removed.
		$this->assertSame( array( 'starship_console_other', Settings_Object::OPTION ), $wpdb->get_col( "SELECT option_name FROM $wpdb->options WHERE option_name LIKE 'starship\\_console\\_%' ORDER BY option_name" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
