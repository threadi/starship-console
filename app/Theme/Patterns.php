<?php
/**
 * This file contains the object which registers the pattern category of this theme.
 *
 * @package starship-console
 */

namespace StarshipConsole\Theme;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Object for the patterns of this theme.
 *
 * The patterns themselves are files in patterns/, which WordPress registers automatically.
 */
class Patterns {

	/**
	 * The slug of the pattern category.
	 */
	public const CATEGORY = 'starship-console';

	/**
	 * Instance of actual object.
	 *
	 * @var ?Patterns
	 */
	private static ?Patterns $instance = null;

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
	 * @return Patterns
	 */
	public static function get_instance(): Patterns {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Initialize this object.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'register_category' ) );
	}

	/**
	 * Register the pattern category of the theme.
	 *
	 * @return void
	 */
	public function register_category(): void {
		register_block_pattern_category(
			self::CATEGORY,
			array(
				'label'       => __( 'LCARS', 'starship-console' ),
				'description' => __( 'Panels and buttons in the LCARS style.', 'starship-console' ),
			)
		);
	}
}
