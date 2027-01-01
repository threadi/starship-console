import { test, expect, settingsTab, openSettingsTab } from './fixtures';

// @ts-ignore
test.beforeEach(async ({ wp }) => {
    await wp.resetSettings();
});

// @ts-ignore
test('Settings page under Appearance with all tabs', async ({ page, wp }) => {
    const errors: string[] = [];
    page.on('pageerror', (error: Error) => errors.push(error.message));

    await page.goto(wp.adminUrl('themes.php?page=starship-console'));

    await expect(page.locator('#wpbody-content h1')).toHaveText('Starship Console – Settings');
    for (const tab of ['Sound', 'Navigation', 'Display', 'About & licenses']) {
        await expect(settingsTab(page, tab)).toBeVisible();
    }
    await expect(page.getByText('Enable sounds')).toBeVisible();

    // the menu entry under Appearance.
    await expect(page.locator('#menu-appearance a[href$="?page=starship-console"]')).toHaveCount(1);
    expect(errors).toEqual([]);
});

// @ts-ignore
test('Tab "About & licenses" explains LCARS, the font and the licenses', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('themes.php?page=starship-console'));
    await openSettingsTab(page, 'About & licenses');

    await expect(page.getByText('What is LCARS?')).toBeVisible();
    await expect(page.getByText('Font: Antonio')).toBeVisible();
    await expect(page.getByRole('link', { name: 'SIL Open Font License' })).toHaveAttribute('href', 'https://openfontlicense.org/');
    await expect(page.getByRole('link', { name: 'Easy Settings for WordPress' })).toHaveAttribute('href', 'https://github.com/threadi/easy-settings-for-wordpress');
    await expect(page.getByRole('link', { name: 'Easy Dialog for WordPress' })).toHaveAttribute('href', 'https://github.com/threadi/easy-dialog-for-wordpress');
    await expect(page.getByRole('link', { name: 'GNU General Public License v3' })).toBeVisible();
});

// @ts-ignore
test('A changed setting is saved and used on the website', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('themes.php?page=starship-console'));
    await openSettingsTab(page, 'Display');

    const checkbox = page.getByRole('checkbox', { name: 'Random numbers' });
    await expect(checkbox).toBeChecked();
    await checkbox.uncheck();
    await page.getByRole('button', { name: /^Save/ }).click();
    await expect.poll(() => wp.php("echo (int) get_option( 'starship_console_random_numbers', 1 );")).toBe('0');

    // all settings are in one option.
    expect(await wp.php("global $wpdb; echo implode( ',', $wpdb->get_col( \"SELECT option_name FROM $wpdb->options WHERE option_name LIKE 'starship_console_%' OR option_name LIKE 'esfw_%'\" ) );")).toBe('starship_console_settings');

    // the website gets the new value.
    await page.goto(`${wp.url}/`);
    const data = JSON.parse((await page.locator('#wp-script-module-data-starship-console-frontend').textContent()) || '{}');
    expect(data.randomNumbers).toBe(false);
});
