/**
 * Updates from GitHub, as WordPress shows them.
 *
 * Runs only with a release (STARSHIP_PLAYGROUND_THEME_DIR=dist/starship-console), as the theme does not
 * check for updates while it runs from the repository. The requests to WordPress.org and GitHub are answered by a
 * must-use plugin in the Playground, so the test does not depend on these services.
 */
import { test, expect, themeVersion } from './fixtures';

const FAKE_SERVICES = '/wordpress/wp-content/mu-plugins/starship-console-test-fake-services.php';

const FAKE_SERVICES_CODE = `<?php
add_filter( 'pre_http_request', function ( $response, $args, $url ) {
	$ok = static fn( string $body ) => array( 'headers' => array(), 'body' => $body, 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
	// no updates from WordPress.org (WordPress asks other sources only after this request).
	if ( str_contains( $url, 'api.wordpress.org/themes/update-check/' ) ) {
		return $ok( wp_json_encode( array( 'themes' => array(), 'translations' => array(), 'no_update' => array() ) ) );
	}
	// the latest release on GitHub.
	if ( 'https://api.github.com/repos/threadi/starship-console/releases/latest' === $url ) {
		return $ok( wp_json_encode( array(
			'tag_name' => '99.0.0',
			'assets'   => array(
				array( 'content_type' => 'application/json', 'browser_download_url' => 'https://github.com/threadi/starship-console/releases/download/99.0.0/starship-console.spdx.json' ),
				array( 'content_type' => 'application/zip', 'browser_download_url' => 'https://github.com/threadi/starship-console/releases/download/99.0.0/starship-console.zip' ),
			),
		) ) );
	}
	return $response;
}, 10, 3 );
`;

// @ts-ignore
test.describe('Updates from GitHub', () => {
    // @ts-ignore
    test.skip(themeVersion().startsWith('@@'), 'Only with a release: from the repository the theme does not check for updates.');

    // @ts-ignore
    test.beforeEach(async ({ wp }) => {
        await wp.writeFile(FAKE_SERVICES, FAKE_SERVICES_CODE);
        await wp.php("delete_site_transient( 'update_themes' ); delete_site_transient( 'starship_console_latest_release' );");
    });

    // @ts-ignore
    test.afterEach(async ({ wp }) => {
        await wp.deleteFile(FAKE_SERVICES);
        await wp.php("delete_site_transient( 'update_themes' ); delete_site_transient( 'starship_console_latest_release' );");
    });

    // @ts-ignore
    test('WordPress shows the new release', async ({ page, wp }) => {
        // the update check of WordPress.
        await page.goto(wp.adminUrl('update-core.php?force-check=1'));
        const row = page.locator('#update-themes-table tr', { hasText: 'Starship Console' });
        await expect(row).toContainText(`You have version ${themeVersion()} installed. Update to 99.0.0.`);

        // the notice on the page of the themes, with the option for auto-updates.
        await page.goto(wp.adminUrl('themes.php'));
        await expect(page.locator('.theme[data-slug="starship-console"] .update-message')).toContainText('New version available.');
        await expect(page.locator('.theme[data-slug="starship-console"] .update-message').getByText('Update now')).toBeVisible();

        // the details of the theme, with the option for auto-updates.
        await page.goto(wp.adminUrl('themes.php?theme=starship-console'));
        await expect(page.locator('.theme-overlay').getByText('View version 99.0.0 details')).toBeVisible();
        await expect(page.locator('.theme-overlay .theme-autoupdate')).toContainText(/auto-updates/i);
    });
});
