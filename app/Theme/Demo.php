<?php
/**
 * This file contains the object which handles the demo content of this theme.
 *
 * @package starship-console
 */

namespace StarshipConsole\Theme;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use WP_Term;

/**
 * Object for the demo content.
 *
 * Creates sample pages, posts and a menu and records everything that was created or changed.
 * Removing deletes exactly this content and resets changed options to their previous value.
 */
class Demo {

	/**
	 * Name of the option that holds the log of the demo content.
	 */
	public const OPTION = 'starship_console_demo';

	/**
	 * Placeholder: the option did not exist before the installation.
	 */
	public const MISSING = '__starship_console_missing__';

	/**
	 * Name of the post meta, which marks content of the demo.
	 */
	public const META_KEY = '_starship_console_demo';

	/**
	 * Instance of actual object.
	 *
	 * @var ?Demo
	 */
	private static ?Demo $instance = null;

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
	 * @return Demo
	 */
	public static function get_instance(): Demo {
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
		add_action( 'admin_post_starship_console_demo_install', array( $this, 'handle_install' ) );
		add_action( 'admin_post_starship_console_demo_remove', array( $this, 'handle_remove' ) );
		add_action( 'admin_notices', array( $this, 'show_notice' ) );
	}

	/**
	 * Check whether the demo content is installed.
	 *
	 * @return bool
	 */
	public function is_installed(): bool {
		$log = get_option( self::OPTION );
		return is_array( $log ) && ! empty( $log['installed'] );
	}

	/**
	 * Return the URL for a demo action (with nonce).
	 *
	 * @param string $action "install" or "remove".
	 *
	 * @return string
	 */
	public function get_action_url( string $action ): string {
		// Not wp_nonce_url(): it returns HTML-escaped URLs (&amp;), but this URL
		// is opened via JavaScript.
		return add_query_arg(
			array(
				'action'   => 'starship_console_demo_' . $action,
				'_wpnonce' => wp_create_nonce( 'starship_console_demo_' . $action ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Return the URL of the settings page (tab "Demo content").
	 *
	 * @param array<string,string> $args Additional parameters.
	 *
	 * @return string
	 */
	public function get_settings_url( array $args = array() ): string {
		return add_query_arg(
			array_merge(
				array(
					'page' => 'starship-console',
					'tab'  => 'starship_console_demo',
				),
				$args
			),
			admin_url( 'themes.php' )
		);
	}

	/**
	 * Return the block markup for a paragraph.
	 *
	 * @param string $text Text (may contain simple inline markup).
	 *
	 * @return string
	 */
	private function paragraph( string $text ): string {
		return "<!-- wp:paragraph -->\n<p>" . $text . "</p>\n<!-- /wp:paragraph -->\n\n";
	}

	/**
	 * Return the block markup for a heading in the style "LCARS Label".
	 *
	 * @param string $text  Text.
	 * @param int    $level Level.
	 *
	 * @return string
	 */
	private function label( string $text, int $level = 2 ): string {
		return '<!-- wp:heading {"level":' . $level . ',"className":"is-style-lcars-label"} -->' . "\n"
			. '<h' . $level . ' class="wp-block-heading is-style-lcars-label">' . esc_html( $text ) . '</h' . $level . ">\n<!-- /wp:heading -->\n\n";
	}

	/**
	 * Return the block markup for a pattern of the theme.
	 *
	 * @param string $slug Slug without the theme prefix.
	 *
	 * @return string
	 */
	private function pattern( string $slug ): string {
		return '<!-- wp:pattern {"slug":"starship-console/' . $slug . '"} /-->' . "\n\n";
	}

	/**
	 * Describe the demo content.
	 *
	 * @return array{pages: array<string,array{title: string, parent: string, content: string}>, posts: array<int,array{title: string, content: string}>}
	 */
	public function get_content(): array {
		$pages = array(
			'bridge'      => array(
				'title'   => __( 'Bridge', 'starship-console' ),
				'parent'  => '',
				'content' => $this->paragraph( __( 'Welcome aboard. This front page is part of the Starship Console demo content and shows how panels, buttons and labels work together in the LCARS style.', 'starship-console' ) )
					. $this->pattern( 'status-panel-live' )
					. $this->label( __( 'Departments', 'starship-console' ) )
					. $this->pattern( 'button-grid' )
					. $this->pattern( 'info-panel' ),
			),
			'engineering' => array(
				'title'   => __( 'Engineering', 'starship-console' ),
				'parent'  => '',
				'content' => $this->paragraph( __( 'This page has sub-pages. In the navigation, the row of buttons rearranges itself when you click “Engineering”.', 'starship-console' ) )
					. $this->pattern( 'status-panel' ),
			),
			'warp-core'   => array(
				'title'   => __( 'Warp core', 'starship-console' ),
				'parent'  => 'engineering',
				'content' => $this->paragraph( __( 'Matter/antimatter reaction chamber. All values in the green range.', 'starship-console' ) ),
			),
			'transporter' => array(
				'title'   => __( 'Transporter', 'starship-console' ),
				'parent'  => 'engineering',
				'content' => $this->paragraph( __( 'Transporter room 3 is ready for use. Pattern buffer checked.', 'starship-console' ) ),
			),
			'jefferies'   => array(
				'title'   => __( 'Jefferies tubes', 'starship-console' ),
				'parent'  => 'engineering',
				'content' => $this->paragraph( __( 'Maintenance access to the ship’s systems.', 'starship-console' ) ),
			),
			'sickbay'     => array(
				'title'   => __( 'Sickbay', 'starship-console' ),
				'parent'  => '',
				'content' => $this->label( __( 'Status', 'starship-console' ) )
					. $this->paragraph( __( 'Biobeds available: 4 of 6. Next routine examination: deck 7.', 'starship-console' ) ),
			),
			'log'         => array(
				'title'   => __( 'Log', 'starship-console' ),
				'parent'  => '',
				'content' => '',
			),
		);

		$posts = array(
			array(
				'title'   => __( 'Log, stardate 47634.4', 'starship-console' ),
				'content' => $this->paragraph( __( 'We have reached orbit. The away mission is scheduled for 0900 hours.', 'starship-console' ) )
					. $this->label( __( 'Mission objectives', 'starship-console' ), 3 )
					. "<!-- wp:list -->\n<ul class=\"wp-block-list\"><!-- wp:list-item -->\n<li>" . esc_html__( 'Establish contact with the government', 'starship-console' ) . "</li>\n<!-- /wp:list-item -->\n<!-- wp:list-item -->\n<li>" . esc_html__( 'Deliver medical supplies', 'starship-console' ) . "</li>\n<!-- /wp:list-item --></ul>\n<!-- /wp:list -->\n\n"
					. "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>" . esc_html__( 'The impossible is only impossible until someone does it.', 'starship-console' ) . "</p>\n<!-- /wp:paragraph --></blockquote>\n<!-- /wp:quote -->\n\n",
			),
			array(
				'title'   => __( 'Status report deck 3', 'starship-console' ),
				'content' => $this->paragraph( __( 'All systems on deck 3 are operating within normal parameters. The level 3 diagnostic was completed without findings.', 'starship-console' ) ),
			),
			array(
				'title'   => __( 'Maintenance schedule Jefferies tubes', 'starship-console' ),
				'content' => $this->paragraph( __( 'Maintenance of tubes 12 to 19 starts after the shift change. Please observe the barriers.', 'starship-console' ) )
					. $this->pattern( 'info-panel' ),
			),
			array(
				'title'   => __( 'New star charts have arrived', 'starship-console' ),
				'content' => $this->paragraph( __( 'Astrometrics has received updated charts of the sector. They are now available in the library.', 'starship-console' ) ),
			),
		);

		return array(
			'pages' => $pages,
			'posts' => $posts,
		);
	}

	/**
	 * Remember the current value of an option and set a new one.
	 *
	 * @param array<string,mixed> $log   Log (will be extended).
	 * @param string              $name  Name of the option.
	 * @param mixed               $value New value.
	 *
	 * @return void
	 */
	private function set_option( array &$log, string $name, mixed $value ): void {
		if ( ! array_key_exists( $name, $log['options'] ) ) {
			$log['options'][ $name ] = get_option( $name, self::MISSING );
		}
		update_option( $name, $value );
	}

	/**
	 * Install the demo content.
	 *
	 * @return bool True on success.
	 */
	public function install(): bool {
		if ( $this->is_installed() ) {
			return false;
		}

		$log = array(
			'installed' => time(),
			'posts'     => array(),
			'terms'     => array(),
			'options'   => array(),
		);

		// Save the log right away so that a cancelled run can be cleaned up as well.
		update_option( self::OPTION, $log, false );

		$content  = $this->get_content();
		$page_ids = array();

		// Pages (parents come before their children in the list).
		$order = 0;
		foreach ( $content['pages'] as $key => $page ) {
			$post_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $page['title'],
					'post_content' => $page['content'],
					'post_parent'  => $page['parent'] ? ( $page_ids[ $page['parent'] ] ?? 0 ) : 0,
					'menu_order'   => $order++,
					'meta_input'   => array( self::META_KEY => 1 ),
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				continue;
			}
			$page_ids[ $key ] = $post_id;
			$log['posts'][]   = $post_id;
		}

		// Category for the posts (only created if it does not exist yet).
		$category_id = 0;
		$existing    = get_term_by( 'slug', 'starship-console-log', 'category' );
		if ( $existing instanceof WP_Term ) {
			$category_id = $existing->term_id;
		} else {
			$term = wp_insert_term( __( 'Log', 'starship-console' ), 'category', array( 'slug' => 'starship-console-log' ) );
			if ( ! is_wp_error( $term ) ) {
				$category_id    = (int) $term['term_id'];
				$log['terms'][] = $category_id;
			}
		}

		// Posts, with some distance between their dates.
		foreach ( $content['posts'] as $index => $post ) {
			$post_id = wp_insert_post(
				array(
					'post_type'     => 'post',
					'post_status'   => 'publish',
					'post_title'    => $post['title'],
					'post_content'  => $post['content'],
					'post_date'     => gmdate( 'Y-m-d H:i:s', time() - $index * DAY_IN_SECONDS ),
					'post_category' => $category_id ? array( $category_id ) : array(),
					'meta_input'    => array( self::META_KEY => 1 ),
				),
				true
			);
			if ( ! is_wp_error( $post_id ) ) {
				$log['posts'][] = $post_id;
			}
		}

		// Menu with a submenu. Without a fixed assignment, the Navigation block in
		// the header automatically uses the newest menu.
		$link          = static function ( string $key ) use ( $page_ids ): string {
			if ( empty( $page_ids[ $key ] ) ) {
				return '';
			}
			$attrs = array(
				'label' => get_the_title( $page_ids[ $key ] ),
				'type'  => 'page',
				'id'    => $page_ids[ $key ],
				'url'   => get_permalink( $page_ids[ $key ] ),
				'kind'  => 'post-type',
			);
			return '<!-- wp:navigation-link ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->';
		};
		$submenu_attrs = array(
			'label' => get_the_title( $page_ids['engineering'] ?? 0 ),
			'type'  => 'page',
			'id'    => $page_ids['engineering'] ?? 0,
			'url'   => get_permalink( $page_ids['engineering'] ?? 0 ),
			'kind'  => 'post-type',
		);
		$menu_content  = $link( 'bridge' )
			. '<!-- wp:navigation-submenu ' . wp_json_encode( $submenu_attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' -->'
			. $link( 'warp-core' ) . $link( 'transporter' ) . $link( 'jefferies' )
			. '<!-- /wp:navigation-submenu -->'
			. $link( 'sickbay' ) . $link( 'log' );

		$menu_id = wp_insert_post(
			array(
				'post_type'    => 'wp_navigation',
				'post_status'  => 'publish',
				'post_title'   => __( 'LCARS demo menu', 'starship-console' ),
				'post_content' => $menu_content,
				'meta_input'   => array( self::META_KEY => 1 ),
			),
			true
		);
		if ( ! is_wp_error( $menu_id ) ) {
			$log['posts'][] = $menu_id;
		}

		// Set the front page and the posts page; the previous values are remembered.
		if ( ! empty( $page_ids['bridge'] ) && ! empty( $page_ids['log'] ) ) {
			$this->set_option( $log, 'show_on_front', 'page' );
			$this->set_option( $log, 'page_on_front', $page_ids['bridge'] );
			$this->set_option( $log, 'page_for_posts', $page_ids['log'] );
		}

		update_option( self::OPTION, $log, false );

		return true;
	}

	/**
	 * Remove the demo content and restore changed options.
	 *
	 * @return bool True on success.
	 */
	public function remove(): bool {
		$log = get_option( self::OPTION );
		if ( ! is_array( $log ) ) {
			return false;
		}

		// Reset the options first so that no references to deleted pages remain.
		foreach ( (array) ( $log['options'] ?? array() ) as $name => $value ) {
			if ( self::MISSING === $value ) {
				delete_option( $name );
			} else {
				update_option( $name, $value );
			}
		}

		// Only delete content that really belongs to the demo.
		foreach ( (array) ( $log['posts'] ?? array() ) as $post_id ) {
			if ( get_post_meta( (int) $post_id, self::META_KEY, true ) ) {
				wp_delete_post( (int) $post_id, true );
			}
		}

		foreach ( (array) ( $log['terms'] ?? array() ) as $term_id ) {
			wp_delete_term( (int) $term_id, 'category' );
		}

		delete_option( self::OPTION );

		return true;
	}

	/**
	 * Handle "Install demo content".
	 *
	 * @return void
	 */
	public function handle_install(): void {
		check_admin_referer( 'starship_console_demo_install' );
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'starship-console' ) );
		}
		$result = $this->install();
		wp_safe_redirect( $this->get_settings_url( array( 'starship_console_demo' => $result ? 'installed' : 'failed' ) ) );
		$this->end_request();
	}

	/**
	 * Handle "Remove demo content".
	 *
	 * @return void
	 */
	public function handle_remove(): void {
		check_admin_referer( 'starship_console_demo_remove' );
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'starship-console' ) );
		}
		$result = $this->remove();
		wp_safe_redirect( $this->get_settings_url( array( 'starship_console_demo' => $result ? 'removed' : 'failed' ) ) );
		$this->end_request();
	}

	/**
	 * End the request after the redirect of a demo action.
	 *
	 * @return void
	 */
	private function end_request(): void {
		/**
		 * Filter whether the request ends after the redirect of a demo action (only for tests).
		 *
		 * @since 1.0.0 Available since 1.0.0.
		 *
		 * @param bool $end Whether the request ends.
		 */
		if ( apply_filters( 'starship_console_demo_end_request', true ) ) {
			exit;
		}
	}

	/**
	 * Show a notice after a demo action.
	 *
	 * @return void
	 */
	public function show_notice(): void {
		// only shows a message after the redirect of a demo action, which checked the nonce itself.
		$state = isset( $_GET['starship_console_demo'] ) ? sanitize_key( wp_unslash( $_GET['starship_console_demo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $state || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$messages = array(
			'installed' => array( 'success', __( 'The demo content has been installed. The front page is now “Bridge”, the posts appear under “Log”.', 'starship-console' ) ),
			'removed'   => array( 'success', __( 'The demo content has been removed and the previous state restored.', 'starship-console' ) ),
			'failed'    => array( 'error', __( 'The action could not be carried out.', 'starship-console' ) ),
		);
		if ( ! isset( $messages[ $state ] ) ) {
			return;
		}
		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $messages[ $state ][0] ),
			esc_html( $messages[ $state ][1] )
		);
	}
}
