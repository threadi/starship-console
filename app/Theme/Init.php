<?php
/**
 * This file contains the initialization of this theme.
 *
 * @package starship-console
 */

namespace StarshipConsole\Theme;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Object to initialize this theme.
 *
 * Almost everything comes from theme.json, the templates and the block style files in styles/blocks/.
 * The PHP code only loads the translations, the additional CSS, the script for navigation, sounds and
 * random numbers, the theme settings, the demo content, the pattern category and the updates.
 */
class Init {

	/**
	 * Instance of actual object.
	 *
	 * @var ?Init
	 */
	private static ?Init $instance = null;

	/**
	 * Constructor, not used as this a Singleton object.
	 */
	private function __construct() {}

	/**
	 * Prevent cloning of this object.
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Return instance of this object as singleton.
	 *
	 * @return Init
	 */
	public static function get_instance(): Init {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Initialize this theme.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'after_setup_theme', array( $this, 'setup' ) );

		Assets::get_instance()->init();
		Settings::get_instance()->init();
		Demo::get_instance()->init();
		Patterns::get_instance()->init();
		Site_Status::get_instance()->init();
		Extras::get_instance()->init();
		Updates::get_instance()->init();
	}

	/**
	 * Load the translations and the additional CSS in the editor.
	 *
	 * @return void
	 */
	public function setup(): void {
		load_theme_textdomain( Helper::SLUG, get_template_directory() . '/languages' );
		add_editor_style( 'assets/css/lcars.css' );
	}
}
