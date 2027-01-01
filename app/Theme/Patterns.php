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
		add_action( 'after_setup_theme', array( $this, 'add_starter_content' ) );
	}

	/**
	 * Add the starter content: a front page with the patterns of the theme and a page for the posts.
	 *
	 * The theme directory of WordPress.org shows it in the preview of the theme. On websites, WordPress only
	 * suggests it in the Customizer of a new website: nothing is saved without publishing it there.
	 *
	 * @return void
	 */
	public function add_starter_content(): void {
		// bail if this is not a preview: no other request needs it.
		if ( ! is_customize_preview() ) {
			return;
		}

		add_theme_support(
			'starter-content',
			array(
				'posts'   => array(
					'bridge' => array(
						'post_type'    => 'page',
						'post_title'   => __( 'Bridge', 'starship-console' ),
						'post_content' => $this->get_starter_page(),
					),
					'log'    => array(
						'post_type'  => 'page',
						'post_title' => __( 'Log', 'starship-console' ),
					),
				),
				'options' => array(
					'show_on_front'  => 'page',
					'page_on_front'  => '{{bridge}}',
					'page_for_posts' => '{{log}}',
				),
			)
		);
	}

	/**
	 * Return the blocks of the front page in the starter content.
	 *
	 * @return string
	 */
	private function get_starter_page(): string {
		return '<!-- wp:paragraph --><p>' . esc_html__( 'Welcome aboard. This front page shows how panels, buttons and labels work together.', 'starship-console' ) . '</p><!-- /wp:paragraph -->'
			. '<!-- wp:pattern {"slug":"starship-console/status-panel"} /-->'
			. '<!-- wp:heading {"className":"is-style-starship-label"} --><h2 class="wp-block-heading is-style-starship-label">' . esc_html__( 'Departments', 'starship-console' ) . '</h2><!-- /wp:heading -->'
			. '<!-- wp:pattern {"slug":"starship-console/button-grid"} /-->'
			. '<!-- wp:pattern {"slug":"starship-console/info-panel"} /-->';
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
				'label'       => __( 'Starship Console', 'starship-console' ),
				'description' => __( 'Panels and buttons in the style of the console.', 'starship-console' ),
			)
		);
	}
}
