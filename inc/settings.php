<?php
/**
 * Starship Console – theme settings.
 *
 * Uses the Composer package threadi/easy-settings-for-wordpress and shows the
 * settings under Appearance → Starship Console in the DataView.
 * Values are read with get_option() as usual.
 *
 * @package Starship_Console
 */

use easySettingsForWordPress\Fields\Button;
use easySettingsForWordPress\Fields\Cards;
use easySettingsForWordPress\Fields\Checkbox;
use easySettingsForWordPress\Fields\Number;
use easySettingsForWordPress\Fields\TextInfo;
use easySettingsForWordPress\Page;
use easySettingsForWordPress\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the settings object of the theme (one instance per request).
 *
 * @return Settings
 */
function starship_console_get_settings_object(): Settings {
	static $settings_obj = null;

	if ( null === $settings_obj ) {
		$settings_obj = new Settings( get_theme_file_path( 'functions.php' ) );

		// The package determines path and URL for plugins; in a theme we set them ourselves.
		$settings_obj->set_path( get_theme_file_path( 'vendor/threadi/easy-settings-for-wordpress/' ) );
		$settings_obj->set_url( get_theme_file_uri( 'vendor/threadi/easy-settings-for-wordpress/' ) );
	}

	return $settings_obj;
}

/**
 * Register page, tabs, sections and settings.
 *
 * @return void
 */
function starship_console_init_settings(): void {
	$settings_obj = starship_console_get_settings_object();
	$settings_obj->set_slug( 'starship_console' );
	$settings_obj->set_plugin_slug( 'starship-console' );
	$settings_obj->set_menu_title( __( 'Starship Console', 'starship-console' ) );
	$settings_obj->set_title( __( 'Starship Console – Settings', 'starship-console' ) );
	$settings_obj->set_menu_slug( 'starship-console' );
	$settings_obj->set_menu_parent_slug( 'themes.php' );
	$settings_obj->set_capability( 'edit_theme_options' );
	$settings_obj->set_view( 'dataview' );
	$settings_obj->set_update_version( (string) wp_get_theme( get_template() )->get( 'Version' ) );
	$settings_obj->set_translations( starship_console_get_settings_translations() );

	$page = $settings_obj->get_page( $settings_obj->get_menu_slug() );
	if ( ! $page instanceof Page ) {
		$page = $settings_obj->add_page( $settings_obj->get_menu_slug() );
	}

	/*
	 * Tab: Sound.
	 */
	$sound_tab = $page->add_tab( 'starship_console_sound', 10 );
	$sound_tab->set_title( __( 'Sound', 'starship-console' ) );
	$page->set_default_tab( $sound_tab );

	$sound_section = $sound_tab->add_section( 'starship_console_sound_section', 10 );
	$sound_section->set_title( __( 'Signal tones', 'starship-console' ) );

	$sound_enabled = $settings_obj->add_setting( 'starship_console_sound_enabled' );
	$sound_enabled->set_section( $sound_section );
	$sound_enabled->set_type( 'integer' );
	$sound_enabled->set_default( 1 );
	$field = new Checkbox( $settings_obj );
	$field->set_title( __( 'Enable sounds', 'starship-console' ) );
	$field->set_description( __( 'Clicks on controls play short signal tones. If this option is off, there are no sounds and no sound toggle.', 'starship-console' ) );
	$sound_enabled->set_field( $field );

	$setting = $settings_obj->add_setting( 'starship_console_sound_default' );
	$setting->set_section( $sound_section );
	$setting->set_type( 'string' );
	$setting->set_default( 'on' );
	$field = new Cards( $settings_obj );
	$field->set_title( __( 'Default for visitors', 'starship-console' ) );
	$field->set_description( __( 'Applies as long as a visitor has not used the sound toggle. Their own choice always takes precedence.', 'starship-console' ) );
	$field->set_options(
		array(
			'on'  => array(
				'label'       => __( 'Sound on', 'starship-console' ),
				'description' => __( 'Sounds are switched on for the first visit.', 'starship-console' ),
			),
			'off' => array(
				'label'       => __( 'Sound off', 'starship-console' ),
				'description' => __( 'Visitors switch the sounds on themselves if they like.', 'starship-console' ),
			),
		)
	);
	$field->add_depend( $sound_enabled, 1 );
	$setting->set_field( $field );

	$setting = $settings_obj->add_setting( 'starship_console_sound_volume' );
	$setting->set_section( $sound_section );
	$setting->set_type( 'integer' );
	$setting->set_default( 40 );
	$field = new Number( $settings_obj );
	$field->set_title( __( 'Volume', 'starship-console' ) );
	$field->set_description( __( 'From 1 (very quiet) to 100 (loud). Default: 40.', 'starship-console' ) );
	$field->set_min( 1 );
	$field->set_max( 100 );
	$field->set_step( 1 );
	$field->add_depend( $sound_enabled, 1 );
	$setting->set_field( $field );

	$setting = $settings_obj->add_setting( 'starship_console_sound_delay' );
	$setting->set_section( $sound_section );
	$setting->set_type( 'integer' );
	$setting->set_default( 110 );
	$field = new Number( $settings_obj );
	$field->set_title( __( 'Delay before page change (ms)', 'starship-console' ) );
	$field->set_description( __( 'How long a link waits so that its sound is not cut off. 0 disables the delay. Default: 110.', 'starship-console' ) );
	$field->set_min( 0 );
	$field->set_max( 400 );
	$field->set_step( 10 );
	$field->add_depend( $sound_enabled, 1 );
	$setting->set_field( $field );

	/*
	 * Tab: Navigation.
	 */
	$nav_tab = $page->add_tab( 'starship_console_navigation', 20 );
	$nav_tab->set_title( __( 'Navigation', 'starship-console' ) );

	$nav_section = $nav_tab->add_section( 'starship_console_navigation_section', 10 );
	$nav_section->set_title( __( 'Submenus', 'starship-console' ) );

	$setting = $settings_obj->add_setting( 'starship_console_nav_mode' );
	$setting->set_section( $nav_section );
	$setting->set_type( 'string' );
	$setting->set_default( 'rearrange' );
	$field = new Cards( $settings_obj );
	$field->set_title( __( 'Submenu behavior', 'starship-console' ) );
	$field->set_options(
		array(
			'rearrange' => array(
				'label'       => __( 'Rearrange (LCARS)', 'starship-console' ),
				'description' => __( 'Clicking a menu item with sub-items replaces the row of buttons with “Back”, the parent item and the sub-items.', 'starship-console' ),
			),
			'dropdown'  => array(
				'label'       => __( 'Dropdown', 'starship-console' ),
				'description' => __( 'Sub-items open as pills below the menu item, as usual in WordPress.', 'starship-console' ),
			),
		)
	);
	$setting->set_field( $field );

	$setting = $settings_obj->add_setting( 'starship_console_nav_animation' );
	$setting->set_section( $nav_section );
	$setting->set_type( 'integer' );
	$setting->set_default( 1 );
	$field = new Checkbox( $settings_obj );
	$field->set_title( __( 'Fade-in animation', 'starship-console' ) );
	$field->set_description( __( 'The pills blink in one after another when the row is rearranged. Visitors who prefer reduced motion in their system settings never see the animation.', 'starship-console' ) );
	$setting->set_field( $field );

	/*
	 * Tab: Display.
	 */
	$display_tab = $page->add_tab( 'starship_console_display', 30 );
	$display_tab->set_title( __( 'Display', 'starship-console' ) );

	$display_section = $display_tab->add_section( 'starship_console_display_section', 10 );
	$display_section->set_title( __( 'Console details', 'starship-console' ) );

	$setting = $settings_obj->add_setting( 'starship_console_random_numbers' );
	$setting->set_section( $display_section );
	$setting->set_type( 'integer' );
	$setting->set_default( 1 );
	$field = new Checkbox( $settings_obj );
	$field->set_title( __( 'Random numbers', 'starship-console' ) );
	$field->set_description( __( 'Codes in the panels and the number block (CSS class “lcars-random”) get new digits on every page view.', 'starship-console' ) );
	$setting->set_field( $field );

	/*
	 * Tab: Demo content.
	 */
	$demo_tab = $page->add_tab( 'starship_console_demo', 40 );
	$demo_tab->set_title( __( 'Demo content', 'starship-console' ) );
	$demo_tab->set_hide_save( true );

	$demo_section = $demo_tab->add_section( 'starship_console_demo_section', 10 );
	$demo_section->set_title( __( 'Sample content', 'starship-console' ) );

	$installed = starship_console_demo_is_installed();

	$setting = $settings_obj->add_setting( 'starship_console_demo_info' );
	$setting->set_section( $demo_section );
	$setting->prevent_export( true );
	$field = new TextInfo( $settings_obj );
	$field->set_title( __( 'What happens', 'starship-console' ) );
	$field->set_description(
		$installed
			? __( 'The demo content is installed. Removing it deletes all demo pages, demo posts, the demo category and the demo menu, even if you have edited them since. The front page and the posts page are reset to their state before the installation. Your own content stays untouched.', 'starship-console' )
			: __( 'Creates sample pages (Bridge, Engineering with three sub-pages, Sickbay, Log), four posts in the category “Log” and a menu with a submenu. “Bridge” becomes the front page, “Log” the posts page. The theme remembers everything it creates or changes, so the previous state can be restored with one click.', 'starship-console' )
	);
	$setting->set_field( $field );

	$action = $installed ? 'remove' : 'install';
	$dialog = array(
		'title'   => $installed ? __( 'Remove demo content?', 'starship-console' ) : __( 'Install demo content?', 'starship-console' ),
		'texts'   => array(
			'<p>' . ( $installed
				? esc_html__( 'All demo content will be deleted permanently, including edited items. The front page and the posts page will be restored.', 'starship-console' )
				: esc_html__( 'Pages, posts, a category and a menu will be created. The front page and the posts page will be changed; the current state will be saved.', 'starship-console' ) ) . '</p>',
		),
		'buttons' => array(
			array(
				'action'  => 'location.href = ' . wp_json_encode( starship_console_demo_action_url( $action ) ) . ';',
				'variant' => 'primary',
				'text'    => $installed ? __( 'Yes, remove', 'starship-console' ) : __( 'Yes, install', 'starship-console' ),
			),
			array(
				'action'  => 'closeDialog();',
				'variant' => 'secondary',
				'text'    => __( 'Cancel', 'starship-console' ),
			),
		),
	);

	$setting = $settings_obj->add_setting( 'starship_console_demo_button' );
	$setting->set_section( $demo_section );
	$setting->prevent_export( true );
	$field = new Button( $settings_obj );
	$field->set_title( __( 'Action', 'starship-console' ) );
	$field->set_button_title( $installed ? __( 'Remove and restore previous state', 'starship-console' ) : __( 'Install demo content', 'starship-console' ) );
	$field->set_button_url( '#' );
	$field->add_class( 'easy-dialog-for-wordpress' );
	$field->add_data( 'dialog', (string) wp_json_encode( $dialog ) );
	$setting->set_field( $field );

	/*
	 * Tab: About & licenses.
	 */
	$about_tab = $page->add_tab( 'starship_console_about', 50 );
	$about_tab->set_title( __( 'About & licenses', 'starship-console' ) );
	$about_tab->set_hide_save( true );

	$about_section = $about_tab->add_section( 'starship_console_about_lcars', 10 );
	$about_section->set_title( __( 'What is LCARS?', 'starship-console' ) );

	$setting = $settings_obj->add_setting( 'starship_console_about_lcars_text' );
	$setting->set_section( $about_section );
	$setting->prevent_export( true );
	$field = new TextInfo( $settings_obj );
	$field->set_title( __( 'Origin and design', 'starship-console' ) );
	$field->set_description(
		'<p>' . esc_html__( 'LCARS stands for “Library Computer Access/Retrieval System”. It is the name of the user interface of the on-board computers in Star Trek. It first appeared in “Star Trek: The Next Generation” (from 1987) and later also in “Deep Space Nine”, “Voyager” and “Picard”.', 'starship-console' ) . '</p>'
		. '<p>' . esc_html__( 'It was designed by Michael Okuda, scenic artist and technical consultant of the series. Gene Roddenberry asked for consoles that look uncluttered and show technology far beyond that of the original series. The screens of the series are also called “Okudagrams” after him.', 'starship-console' ) . '</p>'
		. '<p>' . esc_html__( 'Typical elements are flat color areas on a black background, bars that merge into rounded “elbows”, pill-shaped buttons, short labels in capital letters and decorative number codes.', 'starship-console' ) . '</p>'
	);
	$setting->set_field( $field );

	$legal_section = $about_tab->add_section( 'starship_console_about_legal', 20 );
	$legal_section->set_title( __( 'Note on trademarks and rights', 'starship-console' ) );

	$setting = $settings_obj->add_setting( 'starship_console_about_legal_text' );
	$setting->set_section( $legal_section );
	$setting->prevent_export( true );
	$field = new TextInfo( $settings_obj );
	$field->set_title( __( 'Fan design', 'starship-console' ) );
	$field->set_description(
		'<p>' . esc_html__( 'Starship Console is an unofficial fan design and is not affiliated with Paramount, CBS Studios or the rights holders of Star Trek. “Star Trek” is a registered trademark of CBS Studios. The theme contains no original graphics, logos, fonts or sound recordings from the series. All shapes are recreated with blocks and CSS; the sounds are generated by the browser itself.', 'starship-console' ) . '</p>'
	);
	$setting->set_field( $field );

	$font_section = $about_tab->add_section( 'starship_console_about_font', 30 );
	$font_section->set_title( __( 'Font: Antonio', 'starship-console' ) );

	$setting = $settings_obj->add_setting( 'starship_console_about_font_text' );
	$setting->set_section( $font_section );
	$setting->prevent_export( true );
	$field = new TextInfo( $settings_obj );
	$field->set_title( __( 'Origin and license', 'starship-console' ) );
	$field->set_description(
		'<p>' . esc_html__( 'The theme uses the font Antonio for all texts. It is a narrow, tall sans-serif typeface that comes close to the look of LCARS labels. Antonio was created by Vernon Adams (2013) as a refinement of his typeface Anton with additional weights. The theme uses the variable version with weights from 100 to 700.', 'starship-console' ) . '</p>'
		. '<p>' . esc_html__( 'License: SIL Open Font License 1.1. Copyright 2013 The Antonio Project Authors. The font is included in the theme under assets/fonts/ (with the license text OFL.txt) and is loaded from there, not from external servers. This also makes sense with regard to data protection (GDPR).', 'starship-console' ) . '</p>'
		. '<p><a href="https://github.com/googlefonts/antonioFont" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Source of the font', 'starship-console' ) . '</a> · <a href="https://openfontlicense.org/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'SIL Open Font License', 'starship-console' ) . '</a></p>'
	);
	$setting->set_field( $field );

	$theme_section = $about_tab->add_section( 'starship_console_about_theme', 40 );
	$theme_section->set_title( __( 'Theme and packages used', 'starship-console' ) );

	$setting = $settings_obj->add_setting( 'starship_console_about_theme_text' );
	$setting->set_section( $theme_section );
	$setting->prevent_export( true );
	$field = new TextInfo( $settings_obj );
	$field->set_title( __( 'License', 'starship-console' ) );
	$field->set_description(
		'<p>' . esc_html__( 'Starship Console is licensed under the GNU General Public License, version 3 or later. The settings use the Composer packages “Easy Settings for WordPress” and “Easy Dialog for WordPress” by Thomas Zwirner, also licensed under the GPL.', 'starship-console' ) . '</p>'
		. '<p><a href="https://www.gnu.org/licenses/gpl-3.0.html" target="_blank" rel="noopener noreferrer">' . esc_html__( 'GNU General Public License v3', 'starship-console' ) . '</a></p>'
	);
	$setting->set_field( $field );

	// Must be called last.
	$settings_obj->init();
}
add_action( 'init', 'starship_console_init_settings' );

/**
 * Load the scripts of the settings page under Appearance as well.
 *
 * The package only checks for the hook “settings_page_…” (pages under Settings).
 * Under Appearance the hook is called “appearance_page_…”.
 *
 * @param bool   $result Whether the scripts are loaded.
 * @param string $hook   Current admin hook.
 * @return bool
 */
function starship_console_enqueue_settings_assets( bool $result, string $hook ): bool {
	return $result || 'appearance_page_starship-console' === $hook;
}
add_filter( 'starship_console_enqueue_styles_and_scripts', 'starship_console_enqueue_settings_assets', 10, 2 );

/**
 * Return the texts of the settings package, translatable via the theme text domain.
 *
 * @return array<string,string>
 */
function starship_console_get_settings_translations(): array {
	return array(
		'title_settings_import_file_missing' => __( 'A required file is missing', 'starship-console' ),
		'text_settings_import_file_missing'  => __( 'Please choose a JSON file with settings to import.', 'starship-console' ),
		'lbl_ok'                             => __( 'OK', 'starship-console' ),
		'lbl_cancel'                         => __( 'Cancel', 'starship-console' ),
		'import_title'                       => __( 'Import', 'starship-console' ),
		'dialog_import_error_title'          => __( 'Error during import', 'starship-console' ),
		'dialog_import_error_text'           => __( 'The file could not be imported!', 'starship-console' ),
		'dialog_import_error_no_file'        => __( 'No file was uploaded.', 'starship-console' ),
		'dialog_import_error_no_size'        => __( 'The uploaded file is empty.', 'starship-console' ),
		'dialog_import_error_no_json'        => __( 'The uploaded file is not a valid JSON file.', 'starship-console' ),
		'dialog_import_error_no_json_ext'    => __( 'The uploaded file does not have the file extension <i>.json</i>.', 'starship-console' ),
		'dialog_import_error_not_saved'      => __( 'The uploaded file could not be saved. Contact your hoster about this problem.', 'starship-console' ),
		'dialog_import_error_not_our_json'   => __( 'The uploaded file is not a valid JSON file with settings for this theme.', 'starship-console' ),
		'dialog_import_success_title'        => __( 'Settings have been imported', 'starship-console' ),
		'dialog_import_success_text'         => __( 'The import ran successfully.', 'starship-console' ),
		'dialog_import_success_text_2'       => __( 'The new settings are now active. Click the button below to reload the page and see the settings.', 'starship-console' ),
		'dialog_export_text'                 => __( 'Click the button below to export the current settings.', 'starship-console' ),
		'dialog_export_text_2'               => __( 'You can import this JSON file in other projects that use this theme.', 'starship-console' ),
		'table_options'                      => __( 'Options', 'starship-console' ),
		'table_entry'                        => __( 'Entry', 'starship-console' ),
		'table_no_entries'                   => __( 'No entries found.', 'starship-console' ),
		'plugin_settings_title'              => __( 'Settings', 'starship-console' ),
		'file_add_file'                      => __( 'Add file', 'starship-console' ),
		'file_choose_file'                   => __( 'Choose file', 'starship-console' ),
		'file_choose_image'                  => __( 'Upload or choose image', 'starship-console' ),
		'drag_n_drop'                        => __( 'Hold to drag & drop', 'starship-console' ),
		'settings_saved'                     => __( 'Settings saved.', 'starship-console' ),
		'settings_saved_redirect'            => __( 'Settings saved. You will be redirected.', 'starship-console' ),
		'settings_saved_reload'              => __( 'Settings saved. The page will reload.', 'starship-console' ),
		'settings_save_error'                => __( 'Settings could not be saved.', 'starship-console' ),
		'settings_save_error_details'        => __( 'Details:', 'starship-console' ),
		'save_title'                         => __( 'Save', 'starship-console' ),
		'dataview_config_failure'            => __( 'DataView configuration error:', 'starship-console' ),
		'dataview_config_error'              => __( 'DataView configuration error: JSON encoding failed.', 'starship-console' ),
		'password_stored_hint'               => __( 'A value is stored. Leave the field empty to keep it.', 'starship-console' ),
		'password_delete_option'             => __( 'Delete stored value', 'starship-console' ),
		'password_delete_on_save'            => __( 'The stored value will be deleted when saving.', 'starship-console' ),
		'password_show'                      => __( 'Show value', 'starship-console' ),
		'password_hide'                      => __( 'Hide value', 'starship-console' ),
		'color_choose'                       => __( 'Choose color', 'starship-console' ),
		'range_minimum'                      => __( 'Minimum', 'starship-console' ),
		'range_maximum'                      => __( 'Maximum', 'starship-console' ),
		'file_remove'                        => __( 'Remove file', 'starship-console' ),
		'move_up'                            => __( 'Move up', 'starship-console' ),
		'move_down'                          => __( 'Move down', 'starship-console' ),
		'search_placeholder'                 => __( 'Search settings', 'starship-console' ),
		'search_label'                       => __( 'Search settings', 'starship-console' ),
		'search_no_results'                  => __( 'No setting found.', 'starship-console' ),
		'search_no_results_tab'              => __( 'No matches in this tab.', 'starship-console' ),
		/* translators: %1$d will be replaced by a number. */
		'search_other_results'               => __( 'Matches in other tabs (%1$d)', 'starship-console' ),
		/* translators: %1$d will be replaced by a number. */
		'search_results'                     => __( 'Search results (%1$d)', 'starship-console' ),
		/* translators: %1$s will be replaced by the title of a setting. */
		'search_depends'                     => __( 'Only visible if "%1$s" is set accordingly.', 'starship-console' ),
		/* translators: %1$s will be replaced by the title of a setting. */
		'search_depends_enabled'             => __( 'Only visible if "%1$s" is enabled.', 'starship-console' ),
		/* translators: %1$s will be replaced by the title of a setting. */
		'search_go_to'                       => __( 'Go to "%1$s"', 'starship-console' ),
		'search_open_tab'                    => __( 'Open tab', 'starship-console' ),
		/* translators: %1$s will be replaced by the title of a setting. */
		'search_command_label'               => __( 'Settings: %1$s', 'starship-console' ),
	);
}

/**
 * Return the settings the front-end script needs.
 *
 * @return array<string,mixed>
 */
function starship_console_get_frontend_config(): array {
	return array(
		'soundEnabled'  => (bool) get_option( 'starship_console_sound_enabled', 1 ),
		'soundDefault'  => 'off' === get_option( 'starship_console_sound_default', 'on' ) ? 'off' : 'on',
		'volume'        => max( 1, min( 100, absint( get_option( 'starship_console_sound_volume', 40 ) ) ) ),
		'delay'         => min( 400, absint( get_option( 'starship_console_sound_delay', 110 ) ) ),
		'navMode'       => 'dropdown' === get_option( 'starship_console_nav_mode', 'rearrange' ) ? 'dropdown' : 'rearrange',
		'animation'     => (bool) get_option( 'starship_console_nav_animation', 1 ),
		'randomNumbers' => (bool) get_option( 'starship_console_random_numbers', 1 ),
	);
}
