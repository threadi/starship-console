<?php
/**
 * File for the status values of the website as block bindings source.
 *
 * @package starship-console
 */

namespace StarshipConsole\Theme;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use WP_Block;

/**
 * Object for the block bindings source "starship-console/site-status".
 *
 * Paragraphs, headings and buttons can show live values of this website (e.g. the number of posts) by
 * binding their content to this source, as the pattern "LCARS status panel (live)" does. Values which
 * would help attackers (versions, available updates) are only shown to users who can manage the options.
 */
class Site_Status {
	/**
	 * Name of the block bindings source.
	 */
	public const SOURCE = 'starship-console/site-status';

	/**
	 * Handle of the script for the editor.
	 */
	public const EDITOR_SCRIPT = 'starship-console-site-status';

	/**
	 * Capability which is needed to see the restricted values.
	 */
	public const CAPABILITY = 'manage_options';

	/**
	 * Name of the transient with the result of the Site Health checks (set by WordPress).
	 */
	public const SITE_HEALTH_TRANSIENT = 'health-check-site-status-result';

	/**
	 * Instance of this object.
	 *
	 * @var ?Site_Status
	 */
	private static ?Site_Status $instance = null;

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
	 * @return Site_Status
	 */
	public static function get_instance(): Site_Status {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Initialize the source.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_script' ) );
	}

	/**
	 * Register the block bindings source.
	 *
	 * @return void
	 */
	public function register(): void {
		register_block_bindings_source(
			self::SOURCE,
			array(
				'label'              => __( 'Site status', 'starship-console' ),
				'get_value_callback' => array( $this, 'get_binding_value' ),
			)
		);
	}

	/**
	 * Return the fields of this source: key => label and whether the value is restricted.
	 *
	 * @return array<string,array{label: string, restricted: bool}>
	 */
	public function get_fields(): array {
		return array(
			'wp_version'           => array(
				'label'      => __( 'WordPress version', 'starship-console' ),
				'restricted' => true,
			),
			'php_version'          => array(
				'label'      => __( 'PHP version', 'starship-console' ),
				'restricted' => true,
			),
			'updates'              => array(
				'label'      => __( 'Available updates', 'starship-console' ),
				'restricted' => true,
			),
			'site_health'          => array(
				'label'      => __( 'Site Health status', 'starship-console' ),
				'restricted' => false,
			),
			'online_since'         => array(
				'label'      => __( 'Online since', 'starship-console' ),
				'restricted' => false,
			),
			'post_count'           => array(
				'label'      => __( 'Number of posts', 'starship-console' ),
				'restricted' => false,
			),
			'page_count'           => array(
				'label'      => __( 'Number of pages', 'starship-console' ),
				'restricted' => false,
			),
			'comment_count'        => array(
				'label'      => __( 'Number of comments', 'starship-console' ),
				'restricted' => false,
			),
			'latest_post'          => array(
				'label'      => __( 'Date of the latest post', 'starship-console' ),
				'restricted' => false,
			),
			'latest_post_stardate' => array(
				'label'      => __( 'Stardate of the latest post', 'starship-console' ),
				'restricted' => false,
			),
			'current_stardate'     => array(
				'label'      => __( 'Current stardate', 'starship-console' ),
				'restricted' => false,
			),
			'ship_name'            => array(
				'label'      => __( 'Ship name', 'starship-console' ),
				'restricted' => false,
			),
			'ship_registry'        => array(
				'label'      => __( 'Registry number', 'starship-console' ),
				'restricted' => false,
			),
			'ship_identity'        => array(
				'label'      => __( 'Ship name and registry number', 'starship-console' ),
				'restricted' => false,
			),
		);
	}

	/**
	 * Return the value for a block bound to this source.
	 *
	 * @param array<string,mixed> $source_args    The arguments of the binding, with the key of the value in "key".
	 * @param WP_Block|null       $block_instance The block (not used).
	 * @param string              $attribute_name The bound attribute (not used).
	 *
	 * @return string|null Null for unknown keys, so WordPress keeps the content of the block.
	 */
	public function get_binding_value( array $source_args, ?WP_Block $block_instance = null, string $attribute_name = '' ): ?string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$key = $source_args['key'] ?? '';
		if ( ! is_string( $key ) ) {
			return null;
		}

		return $this->get_value( $key );
	}

	/**
	 * Return a value for the current user.
	 *
	 * @param string $key The key of the value.
	 *
	 * @return string|null Null for unknown keys.
	 */
	public function get_value( string $key ): ?string {
		$fields = $this->get_fields();
		if ( ! isset( $fields[ $key ] ) ) {
			return null;
		}

		if ( $fields[ $key ]['restricted'] && ! current_user_can( self::CAPABILITY ) ) {
			return __( 'Access denied', 'starship-console' );
		}

		return match ( $key ) {
			'wp_version'           => (string) get_bloginfo( 'version' ),
			'php_version'          => PHP_VERSION,
			'updates'              => number_format_i18n( $this->get_update_count() ),
			'site_health'          => $this->get_site_health(),
			'online_since'         => $this->format_date( $this->get_online_since() ),
			'post_count'           => number_format_i18n( (int) wp_count_posts()->publish ),
			'page_count'           => number_format_i18n( (int) wp_count_posts( 'page' )->publish ),
			'comment_count'        => number_format_i18n( (int) wp_count_comments()->approved ),
			'latest_post'          => $this->format_date( $this->get_latest_post_timestamp() ),
			'latest_post_stardate' => $this->format_stardate( $this->get_latest_post_timestamp() ),
			'current_stardate'     => $this->format_stardate( time() ),
			'ship_name'            => Extras::get_instance()->get_ship_name(),
			'ship_registry'        => Extras::get_instance()->get_ship_registry(),
			default                => Extras::get_instance()->get_ship_identity(),
		};
	}

	/**
	 * Return all values for the current user (for the editor).
	 *
	 * @return array<string,string>
	 */
	public function get_values(): array {
		$values = array();
		foreach ( array_keys( $this->get_fields() ) as $key ) {
			$values[ $key ] = (string) $this->get_value( $key );
		}
		return $values;
	}

	/**
	 * Return the number of available updates (core, plugins, themes and translations).
	 *
	 * @return int
	 */
	private function get_update_count(): int {
		$data = wp_get_update_data();
		return (int) ( $data['counts']['total'] ?? 0 );
	}

	/**
	 * Return the status of the Site Health checks, as WordPress shows it in "Tools → Site Health".
	 *
	 * @return string
	 */
	private function get_site_health(): string {
		return match ( $this->get_site_health_level() ) {
			'good'        => __( 'Good', 'starship-console' ),
			'recommended' => __( 'Should be improved', 'starship-console' ),
			'critical'    => __( 'Should be improved', 'starship-console' ),
			default       => __( 'Not checked yet', 'starship-console' ),
		};
	}

	/**
	 * Return the level of the Site Health checks.
	 *
	 * WordPress saves the result of the checks when the page "Site Health" is opened and once a week.
	 * The calculation is the same as in wp-admin/js/site-health.js.
	 *
	 * @return string "good", "recommended" (should be improved), "critical" (with critical issues) or "" (not checked yet).
	 */
	public function get_site_health_level(): string {
		$result = json_decode( (string) get_transient( self::SITE_HEALTH_TRANSIENT ), true );
		if ( ! is_array( $result ) || ! isset( $result['good'], $result['recommended'], $result['critical'] ) ) {
			return '';
		}

		$good        = (int) $result['good'];
		$recommended = (int) $result['recommended'];
		$critical    = (int) $result['critical'];
		$total       = $good + $recommended + $critical * 1.5;
		$failed      = $recommended * 0.5 + $critical * 1.5;
		$score       = $total > 0 ? 100 - (int) ceil( $failed / $total * 100 ) : 100;

		if ( $critical > 0 ) {
			return 'critical';
		}
		return $score >= 80 ? 'good' : 'recommended';
	}

	/**
	 * Return the time since when the website exists: in a multisite the registration of the site,
	 * otherwise the registration of the first user.
	 *
	 * @return int|null Timestamp (UTC) or null if unknown.
	 */
	private function get_online_since(): ?int {
		if ( is_multisite() ) {
			$site = get_site();
			return $site ? $this->to_timestamp( $site->registered ) : null;
		}

		$users = get_users(
			array(
				'orderby' => 'registered',
				'order'   => 'ASC',
				'number'  => 1,
				'fields'  => array( 'user_registered' ),
			)
		);
		$first = $users[0] ?? null;
		return is_object( $first ) && isset( $first->user_registered ) ? $this->to_timestamp( (string) $first->user_registered ) : null;
	}

	/**
	 * Return the publication time of the latest published post.
	 *
	 * @return int|null Timestamp (UTC) or null without posts.
	 */
	private function get_latest_post_timestamp(): ?int {
		$date = get_lastpostdate( 'gmt' );
		return $date ? $this->to_timestamp( $date ) : null;
	}

	/**
	 * Convert a date from the database (UTC) into a timestamp.
	 *
	 * @param string $date Date in the format "Y-m-d H:i:s" (UTC).
	 *
	 * @return int|null
	 */
	private function to_timestamp( string $date ): ?int {
		if ( '' === $date || str_starts_with( $date, '0000-00-00' ) ) {
			return null;
		}
		$timestamp = strtotime( $date . ' UTC' );
		return false === $timestamp ? null : $timestamp;
	}

	/**
	 * Format a timestamp with the date format of the website.
	 *
	 * @param int|null $timestamp Timestamp (UTC).
	 *
	 * @return string
	 */
	private function format_date( ?int $timestamp ): string {
		if ( null === $timestamp ) {
			return __( 'Unknown', 'starship-console' );
		}
		return (string) wp_date( (string) get_option( 'date_format' ), $timestamp );
	}

	/**
	 * Format a timestamp as stardate.
	 *
	 * Fan formula based on the broadcast of "Star Trek: The Next Generation": every year has 1000 units and
	 * 1987 (the first season) starts at stardate 41000. The time zone of the website is used.
	 *
	 * @param int|null $timestamp Timestamp (UTC).
	 *
	 * @return string
	 */
	public function format_stardate( ?int $timestamp ): string {
		if ( null === $timestamp ) {
			return __( 'Unknown', 'starship-console' );
		}

		$date     = ( new \DateTimeImmutable( '@' . $timestamp ) )->setTimezone( wp_timezone() );
		$year     = (int) $date->format( 'Y' );
		$days     = 365 + (int) $date->format( 'L' );
		$progress = ( (int) $date->format( 'z' ) + ( (int) $date->format( 'G' ) * 60 + (int) $date->format( 'i' ) ) / 1440 ) / $days;
		$stardate = ( $year - 1946 ) * 1000 + floor( $progress * 10000 ) / 10;

		// with the decimal point of the language, but without thousands separator (like "47634.4").
		global $wp_locale;
		$decimal_point = $wp_locale instanceof \WP_Locale ? $wp_locale->number_format['decimal_point'] : '.';
		return number_format( $stardate, 1, $decimal_point, '' );
	}

	/**
	 * Load the script that shows the values in the editor and offers them in the panel "Attributes".
	 *
	 * Requires WordPress 6.7 (values) and 6.9 (panel "Attributes"). Before that, the editor shows the content
	 * saved in the block and the website shows the values anyway.
	 *
	 * @return void
	 */
	public function enqueue_editor_script(): void {
		wp_enqueue_script(
			self::EDITOR_SCRIPT,
			Helper::get_url( 'assets/js/site-status.js' ),
			array( 'wp-blocks' ),
			Helper::get_version(),
			true
		);

		$fields = array();
		foreach ( $this->get_fields() as $key => $field ) {
			$fields[] = array(
				'key'   => $key,
				'label' => $field['label'],
			);
		}

		wp_add_inline_script(
			self::EDITOR_SCRIPT,
			'window.starshipConsoleSiteStatus = ' . wp_json_encode(
				array(
					'source' => self::SOURCE,
					'fields' => $fields,
					'values' => $this->get_values(),
				)
			) . ';',
			'before'
		);
	}
}
