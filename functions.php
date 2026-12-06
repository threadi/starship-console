<?php
/**
 * Starship Console – bootstrap of the theme.
 *
 * The code of the theme lies in app/Theme/, see Init.php.
 *
 * @package starship-console
 */

// prevent direct access.
defined( 'ABSPATH' ) || exit;

// do nothing if PHP version is not 8.2 or newer.
if ( PHP_VERSION_ID < 80200 ) { // @phpstan-ignore if.alwaysFalse,smaller.alwaysFalse
	return;
}

/*
 * Composer packages: the classes of the theme and threadi/easy-settings-for-wordpress.
 * Without "composer install" the theme keeps working with the default values of its settings.
 */
if ( file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	require_once __DIR__ . '/vendor/autoload.php';
} else {
	spl_autoload_register(
		static function ( string $class_name ): void {
			$prefix = 'StarshipConsole\\Theme\\';
			if ( ! str_starts_with( $class_name, $prefix ) ) {
				return;
			}
			$file = __DIR__ . '/app/Theme/' . substr( $class_name, strlen( $prefix ) ) . '.php';
			if ( file_exists( $file ) ) {
				require_once $file;
			}
		}
	);
}

\StarshipConsole\Theme\Init::get_instance()->init();
