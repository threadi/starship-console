<?php
/**
 * This file contains helper functions for this theme.
 *
 * @package starship-console
 */

namespace StarshipConsole\Theme;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Object with helper functions.
 */
class Helper {
	/**
	 * The slug of this theme (its directory and text domain).
	 */
	public const SLUG = 'starship-console';

	/**
	 * Return the version of this theme (from style.css, set during the build of a release).
	 *
	 * @return string
	 */
	public static function get_version(): string {
		return (string) wp_get_theme( get_template() )->get( 'Version' );
	}

	/**
	 * Return the URL of a file of this theme.
	 *
	 * @param string $file The file, relative to the theme directory.
	 *
	 * @return string
	 */
	public static function get_url( string $file ): string {
		return get_theme_file_uri( $file );
	}

	/**
	 * Return the path of a file of this theme.
	 *
	 * @param string $file The file, relative to the theme directory.
	 *
	 * @return string
	 */
	public static function get_path( string $file ): string {
		return get_theme_file_path( $file );
	}
}
