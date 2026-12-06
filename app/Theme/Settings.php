<?php
/**
 * This file contains the object which handles the settings of this theme.
 *
 * @package starship-console
 */

namespace StarshipConsole\Theme;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use easySettingsForWordPress\Fields\Button;
use easySettingsForWordPress\Fields\Cards;
use easySettingsForWordPress\Fields\Checkbox;
use easySettingsForWordPress\Fields\Number;
use easySettingsForWordPress\Fields\Text;
use easySettingsForWordPress\Fields\TextInfo;
use easySettingsForWordPress\Page;
use easySettingsForWordPress\Section;
use easySettingsForWordPress\Settings as Settings_Object;

/**
 * Object for the settings of this theme.
 *
 * Uses the Composer package threadi/easy-settings-for-wordpress and shows the settings under
 * Appearance → Starship Console in the DataView. Values are read with get_option() as usual.
 * Without the package (no "composer install"), the theme uses the default values.
 */
class Settings {

	/**
	 * The slug of the settings page.
	 */
	public const PAGE = 'starship-console';

	/**
	 * The switches for the extras with their default values (option name without the prefix "starship_console_").
	 */
	public const EXTRAS = array(
		'ship_show'         => 1,
		'stardate_clock'    => 1,
		'stardate_posts'    => 0,
		'red_alert'         => 1,
		'alert_404'         => 1,
		'alert_site_health' => 0,
		'view_transitions'  => 1,
		'computer_search'   => 1,
		'read_aloud'        => 1,
		'ambient_hum'       => 0,
		'status_messages'   => 1,
		'easter_eggs'       => 1,
	);

	/**
	 * Instance of actual object.
	 *
	 * @var ?Settings
	 */
	private static ?Settings $instance = null;

	/**
	 * The settings object of the package.
	 *
	 * @var ?Settings_Object
	 */
	private ?Settings_Object $settings_obj = null;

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
	 * @return Settings
	 */
	public static function get_instance(): Settings {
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
		// without the package, tell administrators about the missing dependencies.
		if ( ! $this->is_package_available() ) {
			add_action( 'admin_notices', array( $this, 'show_missing_package_notice' ) );
			return;
		}

		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'starship_console_enqueue_styles_and_scripts', array( $this, 'enqueue_on_settings_page' ), 10, 2 );
	}

	/**
	 * Return whether the package for the settings is available.
	 *
	 * @return bool
	 */
	public function is_package_available(): bool {
		return class_exists( Settings_Object::class );
	}

	/**
	 * Tell administrators about the missing Composer dependencies.
	 *
	 * @return void
	 */
	public function show_missing_package_notice(): void {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'Starship Console: The theme settings are not available because the Composer dependencies are missing. Please run “composer install” in the theme directory.', 'starship-console' )
		);
	}

	/**
	 * Return the settings object of the package (one instance per request).
	 *
	 * @return Settings_Object
	 */
	public function get_settings_object(): Settings_Object {
		if ( null === $this->settings_obj ) {
			$this->settings_obj = new Settings_Object( Helper::get_path( 'functions.php' ) );

			// The package determines path and URL for plugins; in a theme we set them ourselves.
			$this->settings_obj->set_path( Helper::get_path( 'vendor/threadi/easy-settings-for-wordpress/' ) );
			$this->settings_obj->set_url( Helper::get_url( 'vendor/threadi/easy-settings-for-wordpress/' ) );
		}

		return $this->settings_obj;
	}

	/**
	 * Register page, tabs, sections and settings.
	 *
	 * @return void
	 */
	public function register(): void {
		$settings_obj = $this->get_settings_object();
		$settings_obj->set_slug( 'starship_console' );
		$settings_obj->set_plugin_slug( 'starship-console' );
		$settings_obj->set_menu_title( __( 'Starship Console', 'starship-console' ) );
		$settings_obj->set_title( __( 'Starship Console – Settings', 'starship-console' ) );
		$settings_obj->set_menu_slug( 'starship-console' );
		$settings_obj->set_menu_parent_slug( 'themes.php' );
		$settings_obj->set_capability( 'edit_theme_options' );
		$settings_obj->set_view( 'dataview' );
		$settings_obj->set_update_version( Helper::get_version() );
		$settings_obj->set_translations( $this->get_translations() );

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
		 * Tab: Ship.
		 */
		$ship_tab = $page->add_tab( 'starship_console_ship', 34 );
		$ship_tab->set_title( __( 'Ship', 'starship-console' ) );

		$ship_section = $ship_tab->add_section( 'starship_console_ship_section', 10 );
		$ship_section->set_title( __( 'Ship identity', 'starship-console' ) );

		$setting = $settings_obj->add_setting( 'starship_console_ship_name' );
		$setting->set_section( $ship_section );
		$setting->set_type( 'string' );
		$setting->set_default( '' );
		$field = new Text( $settings_obj );
		$field->set_title( __( 'Ship name', 'starship-console' ) );
		/* translators: %s: the default name */
		$field->set_description( sprintf( __( 'Every website is its own ship. Empty: %s (from the site title).', 'starship-console' ), Extras::get_instance()->get_default_ship_name() ) );
		$field->set_placeholder( Extras::get_instance()->get_default_ship_name() );
		$setting->set_field( $field );

		$setting = $settings_obj->add_setting( 'starship_console_ship_registry' );
		$setting->set_section( $ship_section );
		$setting->set_type( 'string' );
		$setting->set_default( '' );
		$field = new Text( $settings_obj );
		$field->set_title( __( 'Registry number', 'starship-console' ) );
		/* translators: %s: the default registry number */
		$field->set_description( sprintf( __( 'Empty: %s (generated from the address of the website).', 'starship-console' ), Extras::get_instance()->get_default_ship_registry() ) );
		$field->set_placeholder( Extras::get_instance()->get_default_ship_registry() );
		$setting->set_field( $field );

		$this->add_switch( $ship_section, 'ship_show', __( 'Show in the frame', 'starship-console' ), __( 'Name and registry number appear in the header (CSS class “lcars-ship”). The pattern “LCARS status panel (live)” and the panel “Attributes” of a block offer them as well.', 'starship-console' ) );

		/*
		 * Tab: Extras.
		 */
		$extras_tab = $page->add_tab( 'starship_console_extras', 36 );
		$extras_tab->set_title( __( 'Extras', 'starship-console' ) );

		$section = $extras_tab->add_section( 'starship_console_extras_stardate', 10 );
		$section->set_title( __( 'Stardate', 'starship-console' ) );
		$this->add_switch( $section, 'stardate_clock', __( 'Stardate clock', 'starship-console' ), __( 'A running stardate in the frame above the content (CSS class “lcars-stardate-clock”).', 'starship-console' ) );
		$this->add_switch( $section, 'stardate_posts', __( 'All post dates as stardate', 'starship-console' ), __( 'Without this option, only dates with the block style “Stardate” are shown as stardate.', 'starship-console' ) );

		$section = $extras_tab->add_section( 'starship_console_extras_alerts', 20 );
		$section->set_title( __( 'Alerts', 'starship-console' ) );
		$this->add_switch( $section, 'red_alert', __( 'Red alert button', 'starship-console' ), __( 'The button in the header (and the pattern “LCARS red alert button”) switches the console to red alert for a few seconds, with a klaxon if sounds are on.', 'starship-console' ) );
		$this->add_switch( $section, 'alert_404', __( 'Yellow alert on the 404 page', 'starship-console' ), __( 'Unknown coordinates: the page “not found” is shown in yellow.', 'starship-console' ) );
		$this->add_switch( $section, 'alert_site_health', __( 'Alert level from Site Health', 'starship-console' ), __( 'Only for administrators: yellow alert if Site Health should be improved, red alert if it found critical issues. Visitors never see it.', 'starship-console' ) );

		$section = $extras_tab->add_section( 'starship_console_extras_atmosphere', 30 );
		$section->set_title( __( 'Atmosphere', 'starship-console' ) );
		$this->add_switch( $section, 'view_transitions', __( 'Page transitions', 'starship-console' ), __( 'The content is wiped out and in when changing pages (in browsers with View Transitions, not with reduced motion).', 'starship-console' ) );
		$this->add_switch( $section, 'computer_search', __( '“Computer, …” search', 'starship-console' ), __( 'Search fields address the computer, the search button confirms with a tone and shows “Working …”.', 'starship-console' ) );
		$this->add_switch( $section, 'read_aloud', __( 'Read aloud', 'starship-console' ), __( 'A button above posts lets the computer read the post with the speech output of the browser (CSS class “lcars-read-aloud”). Voices installed on the device are preferred; some browsers also offer online voices of their vendor.', 'starship-console' ) );
		$this->add_switch( $section, 'ambient_hum', __( 'Bridge hum', 'starship-console' ), __( 'A quiet hum generated by the browser, as long as sounds are on. Starts with the first click or key press.', 'starship-console' ) );

		$section = $extras_tab->add_section( 'starship_console_extras_eggs', 40 );
		$section->set_title( __( 'Easter eggs', 'starship-console' ) );
		$this->add_switch( $section, 'status_messages', __( 'Status messages', 'starship-console' ), __( 'Changing ship messages in the frame above the content (CSS class “lcars-status-messages”).', 'starship-console' ) );
		$this->add_switch( $section, 'easter_eggs', __( 'Easter eggs', 'starship-console' ), __( 'A warp jump after the Konami code (↑ ↑ ↓ ↓ ← → ← → B A) and a self-destruct countdown on the 404 page.', 'starship-console' ) );

		/*
		 * Tab: Demo content.
		 */
		$demo_tab = $page->add_tab( 'starship_console_demo', 40 );
		$demo_tab->set_title( __( 'Demo content', 'starship-console' ) );
		$demo_tab->set_hide_save( true );

		$demo_section = $demo_tab->add_section( 'starship_console_demo_section', 10 );
		$demo_section->set_title( __( 'Sample content', 'starship-console' ) );

		$installed = Demo::get_instance()->is_installed();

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
					'action'  => 'location.href = ' . wp_json_encode( Demo::get_instance()->get_action_url( $action ) ) . ';',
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

	/**
	 * Load the scripts of the settings page under Appearance as well.
	 *
	 * The package only checks for the hook "settings_page_…" (pages under Settings).
	 * Under Appearance the hook is called "appearance_page_…".
	 *
	 * @param bool   $result Whether the scripts are loaded.
	 * @param string $hook   Current admin hook.
	 *
	 * @return bool
	 */
	public function enqueue_on_settings_page( bool $result, string $hook ): bool {
		return $result || 'appearance_page_' . self::PAGE === $hook;
	}

	/**
	 * Add a switch (checkbox) of the extras.
	 *
	 * @param Section $section     The section.
	 * @param string  $name        The name of the option without the prefix "starship_console_" (key of EXTRAS).
	 * @param string  $title       The title.
	 * @param string  $description The description.
	 *
	 * @return void
	 */
	private function add_switch( Section $section, string $name, string $title, string $description ): void {
		$settings_obj = $this->get_settings_object();
		$setting      = $settings_obj->add_setting( 'starship_console_' . $name );
		$setting->set_section( $section );
		$setting->set_type( 'integer' );
		$setting->set_default( self::EXTRAS[ $name ] );
		$field = new Checkbox( $settings_obj );
		$field->set_title( $title );
		$field->set_description( $description );
		$setting->set_field( $field );
	}

	/**
	 * Return whether a switch of the extras is on.
	 *
	 * Works without the package as well: get_option() then returns the default value.
	 *
	 * @param string $name The name of the option without the prefix "starship_console_" (key of EXTRAS).
	 *
	 * @return bool
	 */
	public function is_enabled( string $name ): bool {
		return (bool) get_option( 'starship_console_' . $name, self::EXTRAS[ $name ] ?? 0 );
	}

	/**
	 * Return the texts of the settings package, translatable via the theme text domain.
	 *
	 * @return array<string,string>
	 */
	public function get_translations(): array {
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
	 * Works without the package as well: get_option() then returns the default values.
	 *
	 * @return array{soundEnabled: bool, soundDefault: string, volume: int, delay: int, navMode: string, animation: bool, randomNumbers: bool, stardateClock: bool, redAlert: bool, computerSearch: bool, readAloud: bool, ambientHum: bool, statusMessages: bool, easterEggs: bool, timezone: array{name: string, offset: int}}
	 */
	public function get_frontend_config(): array {
		return array(
			'soundEnabled'   => (bool) get_option( 'starship_console_sound_enabled', 1 ),
			'soundDefault'   => 'off' === get_option( 'starship_console_sound_default', 'on' ) ? 'off' : 'on',
			'volume'         => max( 1, min( 100, (int) get_option( 'starship_console_sound_volume', 40 ) ) ),
			'delay'          => max( 0, min( 400, (int) get_option( 'starship_console_sound_delay', 110 ) ) ),
			'navMode'        => 'dropdown' === get_option( 'starship_console_nav_mode', 'rearrange' ) ? 'dropdown' : 'rearrange',
			'animation'      => (bool) get_option( 'starship_console_nav_animation', 1 ),
			'randomNumbers'  => (bool) get_option( 'starship_console_random_numbers', 1 ),
			'stardateClock'  => $this->is_enabled( 'stardate_clock' ),
			'redAlert'       => $this->is_enabled( 'red_alert' ),
			'computerSearch' => $this->is_enabled( 'computer_search' ),
			'readAloud'      => $this->is_enabled( 'read_aloud' ),
			'ambientHum'     => $this->is_enabled( 'ambient_hum' ),
			'statusMessages' => $this->is_enabled( 'status_messages' ),
			'easterEggs'     => $this->is_enabled( 'easter_eggs' ),
			'timezone'       => Extras::get_instance()->get_timezone(),
		);
	}
}
