<?php
/**
 * This file contains the object which loads the CSS and the script of this theme.
 *
 * @package starship-console
 */

namespace StarshipConsole\Theme;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Object to load the CSS and the script (navigation, sounds, random numbers) on the front end.
 */
class Assets {

	/**
	 * The handle of the style.
	 */
	public const STYLE_HANDLE = 'starship-console';

	/**
	 * The ID of the script module.
	 */
	public const SCRIPT_MODULE = 'starship-console-frontend';

	/**
	 * Instance of actual object.
	 *
	 * @var ?Assets
	 */
	private static ?Assets $instance = null;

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
	 * @return Assets
	 */
	public static function get_instance(): Assets {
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
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'script_module_data_' . self::SCRIPT_MODULE, array( $this, 'add_script_module_data' ) );
		add_filter( 'render_block', array( $this, 'hide_disabled_elements' ), 10, 2 );

		// WordPress before 6.7 does not print the data of script modules.
		if ( $this->needs_script_module_data_fallback() ) {
			add_action( 'wp_footer', array( $this, 'print_script_module_data' ) );
		}
	}

	/**
	 * Return whether WordPress does not print the data of script modules itself (before 6.7).
	 *
	 * @return bool
	 */
	public function needs_script_module_data_fallback(): bool {
		return ! method_exists( wp_script_modules(), 'print_script_module_data' ); // @phpstan-ignore function.alreadyNarrowedType (the method exists since WordPress 6.7)
	}

	/**
	 * Print the data of the script module like WordPress 6.7 and later does.
	 *
	 * Only used before WordPress 6.7, with the same ID, so the script finds the data in both cases.
	 *
	 * @return void
	 */
	public function print_script_module_data(): void {
		/** This filter is documented in wp-includes/class-wp-script-modules.php (WordPress 6.7 and later). */
		$data = apply_filters( 'script_module_data_' . self::SCRIPT_MODULE, array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		if ( ! is_array( $data ) || array() === $data ) {
			return;
		}

		$json = wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS );
		if ( ! is_string( $json ) ) {
			return;
		}

		wp_print_inline_script_tag(
			$json,
			array(
				'type' => 'application/json',
				'id'   => 'wp-script-module-data-' . self::SCRIPT_MODULE,
			)
		);
	}

	/**
	 * Load CSS and script on the front end.
	 *
	 * @return void
	 */
	public function enqueue(): void {
		wp_enqueue_style(
			self::STYLE_HANDLE,
			Helper::get_url( 'assets/css/console.css' ),
			array(),
			Helper::get_version()
		);

		wp_enqueue_script_module(
			self::SCRIPT_MODULE,
			Helper::get_url( 'assets/js/console.js' ),
			array(),
			Helper::get_version()
		);
	}

	/**
	 * Pass the settings and the translated texts to the script module.
	 *
	 * The script reads them from the JSON block "wp-script-module-data-starship-console-frontend".
	 *
	 * @param array<string,mixed> $data Existing data.
	 *
	 * @return array<string,mixed>
	 */
	public function add_script_module_data( array $data ): array {
		global $wp_locale;
		$data                 = array_merge( $data, Settings::get_instance()->get_frontend_config() );
		$data['decimalPoint'] = $wp_locale instanceof \WP_Locale ? $wp_locale->number_format['decimal_point'] : '.';
		$data['i18n']         = array(
			'back'               => __( 'Back', 'starship-console' ),
			'menu'               => __( 'Menu', 'starship-console' ),
			'soundOn'            => __( 'Sound: on', 'starship-console' ),
			'soundOff'           => __( 'Sound: off', 'starship-console' ),
			/* translators: %s: a stardate, e.g. 23634.4 */
			'stardate'           => __( 'Mission date %s', 'starship-console' ),
			'redAlert'           => __( 'Red alert', 'starship-console' ),
			'cancelAlert'        => __( 'Cancel alert', 'starship-console' ),
			'redAlertActive'     => __( 'Red alert! All hands to battle stations.', 'starship-console' ),
			'alertCancelled'     => __( 'Alert cancelled.', 'starship-console' ),
			'searchPlaceholder'  => __( 'Search the database …', 'starship-console' ),
			'computerSearch'     => __( 'Computer, search for …', 'starship-console' ),
			'working'            => __( 'Working …', 'starship-console' ),
			'readAloud'          => __( 'Computer, read the log', 'starship-console' ),
			'stopReading'        => __( 'Computer, stop', 'starship-console' ),
			/* translators: %d: seconds until the self-destruct */
			'selfDestruct'       => __( 'Self-destruct in %d seconds', 'starship-console' ),
			'selfDestructCancel' => __( 'Self-destruct sequence aborted.', 'starship-console' ),
			'engage'             => __( 'Light speed – go!', 'starship-console' ),
			'statusMessages'     => array(
				__( 'Navigation array calibrated', 'starship-console' ),
				__( 'Gravity control nominal', 'starship-console' ),
				__( 'Long-range sensors: no anomalies', 'starship-console' ),
				__( 'Long-range relay online', 'starship-console' ),
				__( 'Structural integrity at 100 %', 'starship-console' ),
				__( 'Galley queue empty', 'starship-console' ),
				__( 'Power lines stable', 'starship-console' ),
				__( 'Ship’s archive synchronized', 'starship-console' ),
				__( 'Simulation program saved', 'starship-console' ),
				__( 'Hangar doors sealed', 'starship-console' ),
			),
		);
		return $data;
	}

	/**
	 * Return the CSS classes of elements which can be switched off, with their switch.
	 *
	 * @return array<string,callable(): bool>
	 */
	public function get_switchable_elements(): array {
		$settings = Settings::get_instance();
		return array(
			'starship-sound-toggle'     => static fn(): bool => $settings->get_frontend_config()['soundEnabled'],
			'starship-ship'             => static fn(): bool => $settings->is_enabled( 'ship_show' ),
			'starship-stardate-clock'   => static fn(): bool => $settings->is_enabled( 'stardate_clock' ),
			'starship-red-alert-toggle' => static fn(): bool => $settings->is_enabled( 'red_alert' ),
			'starship-read-aloud'       => static fn(): bool => $settings->is_enabled( 'read_aloud' ),
			'starship-status-messages'  => static fn(): bool => $settings->is_enabled( 'status_messages' ),
			'starship-self-destruct'    => static fn(): bool => $settings->is_enabled( 'easter_eggs' ),
		);
	}

	/**
	 * Remove blocks with a CSS class of an element that is switched off in the settings,
	 * e.g. the sound toggle if sounds are switched off.
	 *
	 * @param string              $block_content HTML of the block.
	 * @param array<string,mixed> $block         Block data.
	 *
	 * @return string
	 */
	public function hide_disabled_elements( string $block_content, array $block ): string {
		$class_name = is_array( $block['attrs'] ?? null ) ? ( $block['attrs']['className'] ?? '' ) : '';
		if ( ! is_string( $class_name ) || ! str_contains( $class_name, 'starship-' ) ) {
			return $block_content;
		}

		$classes = preg_split( '/\s+/', $class_name );
		foreach ( $this->get_switchable_elements() as $class => $is_enabled ) {
			if ( is_array( $classes ) && in_array( $class, $classes, true ) && ! $is_enabled() ) {
				return '';
			}
		}

		return $block_content;
	}
}
