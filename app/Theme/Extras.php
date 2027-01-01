<?php
/**
 * File for the extras: ship identity, stardates, alert levels and page transitions.
 *
 * @package starship-console
 */

namespace StarshipConsole\Theme;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use WP_HTML_Tag_Processor;

/**
 * Object for the extras which need PHP. The behavior in the browser is in assets/js/console.js.
 *
 * Every extra can be switched off under Appearance → Starship Console → Ship and Extras.
 */
class Extras {
	/**
	 * Name of the block style for dates shown as stardate.
	 */
	public const STARDATE_STYLE = 'starship-stardate';

	/**
	 * Handle of the stylesheet for the page transitions.
	 */
	public const VIEW_TRANSITIONS_HANDLE = 'starship-console-view-transitions';

	/**
	 * Handle of the script that shows dates as stardate in the editor.
	 */
	public const STARDATE_EDITOR_HANDLE = 'starship-console-stardate-editor';

	/**
	 * Instance of this object.
	 *
	 * @var ?Extras
	 */
	private static ?Extras $instance = null;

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
	 * Return the instance of this Singleton object.
	 *
	 * @return Extras
	 */
	public static function get_instance(): Extras {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Initialize the extras.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'register_block_styles' ) );
		add_filter( 'render_block_core/post-date', array( $this, 'show_post_date_as_stardate' ), 10, 2 );
		add_filter( 'render_block_core/paragraph', array( $this, 'fill_stardate_clock' ), 10, 2 );
		add_filter( 'body_class', array( $this, 'add_alert_class' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_view_transitions' ) );
		add_action( 'enqueue_block_assets', array( $this, 'enqueue_stardate_editor_script' ) );
	}

	/**
	 * Register the block style "Mission date" for the date block.
	 *
	 * @return void
	 */
	public function register_block_styles(): void {
		register_block_style(
			'core/post-date',
			array(
				'name'  => self::STARDATE_STYLE,
				'label' => __( 'Mission date', 'starship-console' ),
			)
		);
	}

	/**
	 * Return the name of the ship: the setting or the default name.
	 *
	 * @return string
	 */
	public function get_ship_name(): string {
		$name = trim( (string) Settings::get_instance()->get( 'ship_name' ) );
		return '' !== $name ? $name : $this->get_default_ship_name();
	}

	/**
	 * Return the default name of the ship: the site title with the prefix "Starship" (if it has no prefix yet).
	 *
	 * @return string
	 */
	public function get_default_ship_name(): string {
		$title = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
		if ( '' === $title ) {
			$title = 'Starship Console';
		}
		if ( 1 === preg_match( '/^Starship\s/i', $title ) ) {
			return $title;
		}
		return 'Starship ' . $title;
	}

	/**
	 * Return the registry number of the ship: the setting or the default number.
	 *
	 * @return string
	 */
	public function get_ship_registry(): string {
		$registry = trim( (string) Settings::get_instance()->get( 'ship_registry' ) );
		return '' !== $registry ? $registry : $this->get_default_ship_registry();
	}

	/**
	 * Return the default registry number: five digits, always the same for the address of the website.
	 *
	 * @return string
	 */
	public function get_default_ship_registry(): string {
		return 'SC-' . ( crc32( (string) home_url() ) % 90000 + 10000 );
	}

	/**
	 * Return name and registry number of the ship.
	 *
	 * @return string
	 */
	public function get_ship_identity(): string {
		return $this->get_ship_name() . ' · ' . $this->get_ship_registry();
	}

	/**
	 * Return the time zone of the website for the stardate clock in the browser.
	 *
	 * @return array{name: string, offset: int} Name of the time zone (empty for manual offsets) and offset in minutes.
	 */
	public function get_timezone(): array {
		$name = (string) get_option( 'timezone_string', '' );
		return array(
			'name'   => str_contains( $name, '/' ) ? $name : '',
			'offset' => (int) round( (float) get_option( 'gmt_offset', 0 ) * 60 ),
		);
	}

	/**
	 * Show a date block as stardate: with the block style "Mission date" or for all dates (setting).
	 *
	 * The date stays in the attribute "datetime" and is shown as tooltip.
	 *
	 * @param string              $block_content The HTML of the block.
	 * @param array<string,mixed> $block         The block.
	 *
	 * @return string
	 */
	public function show_post_date_as_stardate( string $block_content, array $block ): string {
		$class_name = $block['attrs']['className'] ?? '';
		$has_style  = is_string( $class_name ) && str_contains( $class_name, 'is-style-' . self::STARDATE_STYLE );
		if ( ! $has_style && ! Settings::get_instance()->is_enabled( 'stardate_posts' ) ) {
			return $block_content;
		}

		// the time of the date from the attribute "datetime".
		$tags = new WP_HTML_Tag_Processor( $block_content );
		if ( ! $tags->next_tag( array( 'tag_name' => 'time' ) ) ) {
			return $block_content;
		}
		$datetime  = $tags->get_attribute( 'datetime' );
		$timestamp = is_string( $datetime ) ? strtotime( $datetime ) : false;
		if ( false === $timestamp ) {
			return $block_content;
		}

		// the visible date as tooltip.
		$date = '';
		if ( 1 === preg_match( '#<time\b[^>]*>(?:\s*<a\b[^>]*>)?([^<]*)#', $block_content, $matches ) ) {
			$date = trim( $matches[1] );
		}
		$tags->set_attribute( 'title', html_entity_decode( $date, ENT_QUOTES ) );
		$tags->add_class( 'starship-stardate' );

		/* translators: %s: a stardate, e.g. 23634.4 */
		$stardate = sprintf( __( 'Mission date %s', 'starship-console' ), Site_Status::get_instance()->format_stardate( $timestamp ) );

		return (string) preg_replace_callback(
			'#(<time\b[^>]*>(?:\s*<a\b[^>]*>)?)[^<]*#',
			static fn( array $parts ): string => $parts[1] . esc_html( $stardate ),
			$tags->get_updated_html(),
			1
		);
	}

	/**
	 * Fill the stardate clock (paragraph with the CSS class "starship-stardate-clock") with the current stardate.
	 *
	 * The browser keeps the clock running (assets/js/console.js).
	 *
	 * @param string              $block_content The HTML of the block.
	 * @param array<string,mixed> $block         The block.
	 *
	 * @return string
	 */
	public function fill_stardate_clock( string $block_content, array $block ): string {
		$class_name = $block['attrs']['className'] ?? '';
		if ( ! is_string( $class_name ) || ! str_contains( $class_name, 'starship-stardate-clock' ) ) {
			return $block_content;
		}

		/* translators: %s: a stardate, e.g. 23634.4 */
		$text = sprintf( __( 'Mission date %s', 'starship-console' ), Site_Status::get_instance()->format_stardate( time() ) );
		return (string) preg_replace( '#(<p\b[^>]*>).*?(</p>)#s', '$1' . esc_html( $text ) . '$2', $block_content, 1 );
	}

	/**
	 * Return the alert level of the current page.
	 *
	 * Site Health (only for administrators) can raise a yellow or red alert, the 404 page a yellow alert.
	 *
	 * @return string "red", "yellow" or "" (no alert).
	 */
	public function get_alert_level(): string {
		$settings = Settings::get_instance();
		$level    = '';

		if ( $settings->is_enabled( 'alert_404' ) && is_404() ) {
			$level = 'yellow';
		}

		if ( $settings->is_enabled( 'alert_site_health' ) && current_user_can( Site_Status::CAPABILITY ) ) {
			$health = Site_Status::get_instance()->get_site_health_level();
			if ( 'critical' === $health ) {
				return 'red';
			}
			if ( 'recommended' === $health ) {
				$level = 'yellow';
			}
		}

		return $level;
	}

	/**
	 * Add the CSS class of the alert level to the body.
	 *
	 * @param array<int,string> $classes The classes of the body.
	 *
	 * @return array<int,string>
	 */
	public function add_alert_class( array $classes ): array {
		$level = $this->get_alert_level();
		if ( '' !== $level ) {
			$classes[] = 'starship-alert-' . $level;
		}
		return $classes;
	}

	/**
	 * Load the styles for the page transitions, if they are switched on.
	 *
	 * @return void
	 */
	public function enqueue_view_transitions(): void {
		if ( ! Settings::get_instance()->is_enabled( 'view_transitions' ) ) {
			return;
		}

		wp_enqueue_style(
			self::VIEW_TRANSITIONS_HANDLE,
			Helper::get_url( 'assets/css/view-transitions.css' ),
			array(),
			Helper::get_version()
		);
	}

	/**
	 * Load the script that shows dates as stardate in the editor (inside the frame of the content).
	 *
	 * "enqueue_block_assets" runs on the website as well, where PHP shows the stardate, so only in the backend.
	 *
	 * @return void
	 */
	public function enqueue_stardate_editor_script(): void {
		if ( ! is_admin() ) {
			return;
		}

		global $wp_locale;
		wp_enqueue_script(
			self::STARDATE_EDITOR_HANDLE,
			Helper::get_url( 'assets/js/stardate-editor.js' ),
			array(),
			Helper::get_version(),
			true
		);
		wp_add_inline_script(
			self::STARDATE_EDITOR_HANDLE,
			'window.starshipConsoleStardate = ' . wp_json_encode(
				array(
					'all'          => Settings::get_instance()->is_enabled( 'stardate_posts' ),
					/* translators: %s: a stardate, e.g. 23634.4 */
					'label'        => __( 'Mission date %s', 'starship-console' ),
					'decimalPoint' => $wp_locale instanceof \WP_Locale ? $wp_locale->number_format['decimal_point'] : '.',
				)
			) . ';',
			'before'
		);
	}
}
