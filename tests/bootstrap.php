<?php
/**
 * PHPUnit bootstrap file.
 *
 * @package starship-console
 */

define( 'TESTS_THEME_DIR', dirname( __DIR__ ) );

// Define WP_CORE_DIR if not already defined.
if ( ! defined( 'WP_CORE_DIR' ) ) {
	$_wp_core_dir = getenv( 'WP_CORE_DIR' );
	if ( ! $_wp_core_dir ) {
		$_wp_core_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress';
	}
	define( 'WP_CORE_DIR', $_wp_core_dir );
}

$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $_tests_dir ) {
	$_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

// Forward custom PHPUnit Polyfills configuration to PHPUnit bootstrap file.
$_phpunit_polyfills_path = getenv( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' );
if ( false !== $_phpunit_polyfills_path ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $_phpunit_polyfills_path );
}

if ( ! file_exists( "{$_tests_dir}/includes/functions.php" ) ) {
	echo "Could not find {$_tests_dir}/includes/functions.php, have you run bin/install-wp-tests.sh ?" . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

// Give access to tests_add_filter() function.
require_once "{$_tests_dir}/includes/functions.php";

/**
 * Activate the theme being tested.
 *
 * The theme is linked into the theme directory of the test installation and activated there, like
 * WordPress does it: the paths, URLs and translations of the theme then work as on a website.
 */
function _manually_load_theme() {
	$theme_link = WP_CONTENT_DIR . '/themes/starship-console';
	if ( ! file_exists( $theme_link ) ) {
		symlink( dirname( __DIR__ ), $theme_link );
	}
	add_filter( 'pre_option_template', static fn(): string => 'starship-console' );
	add_filter( 'pre_option_stylesheet', static fn(): string => 'starship-console' );
}

tests_add_filter( 'muplugins_loaded', '_manually_load_theme' );

// Start up the WP testing environment.
require "{$_tests_dir}/includes/bootstrap.php";
