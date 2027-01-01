import { test, expect, siteName } from './fixtures';

// @ts-ignore
test.beforeAll(async ({ wp }) => {
    await wp.resetSettings();
    await wp.installDemo();
});

// @ts-ignore
test.afterAll(async ({ wp }) => {
    await wp.removeDemo();
});

/**
 * Collect JavaScript errors of a page.
 *
 * @param page The page.
 */
// @ts-ignore
function collectErrors(page): string[] {
    const errors: string[] = [];
    page.on('pageerror', (error: Error) => errors.push(error.message));
    return errors;
}

// @ts-ignore
test('Front page shows the console frame', async ({ page, wp }) => {
    const errors = collectErrors(page);
    await page.goto(`${wp.url}/`);

    // the frame: header with elbow, main frame with sidebar.
    await expect(page.locator('.starship-frame--header')).toBeVisible();
    await expect(page.locator('.starship-frame--main')).toBeVisible();
    await expect(page.locator('.starship-side').first()).toBeVisible();
    await expect(page.locator('.wp-block-site-title')).toHaveText(siteName);
    await expect(page.locator('.wp-block-site-title')).toHaveCSS('font-family', /Antonio/);
    await expect(page.locator('body')).toHaveCSS('background-color', 'rgb(0, 0, 0)');

    // the front page of the demo content.
    await expect(page.locator('h1')).toHaveText('Bridge');

    // CSS and script of the theme.
    await expect(page.locator('link#starship-console-css')).toHaveAttribute('href', /\/starship-console\/assets\/css\/console\.css/);
    await expect(page.locator('script#starship-console-frontend-js-module')).toHaveAttribute('src', /\/starship-console\/assets\/js\/console\.js/);

    // no PHP error and no JavaScript error.
    await expect(page.locator('body')).not.toContainText(/Fatal error|Warning:|Notice:|Deprecated:/);
    expect(errors).toEqual([]);
});

// @ts-ignore
test('Settings are passed to the script', async ({ page, wp }) => {
    await page.goto(`${wp.url}/`);

    const data = JSON.parse((await page.locator('#wp-script-module-data-starship-console-frontend').textContent()) || '{}');
    expect(data).toMatchObject({
        soundEnabled: true,
        soundDefault: 'on',
        volume: 40,
        delay: 110,
        navMode: 'rearrange',
        animation: true,
        randomNumbers: true,
    });
    expect(data.i18n.back).toBe('Back');
});

for (const [name, path, text] of [
    ['single post', '/arrival-in-orbit/', 'Arrival in orbit'],
    ['page', '/medical-bay/', 'Medical bay'],
    ['category archive', '/category/starship-console-log/', 'Status report deck 3'],
    ['search', '/?s=shafts', 'Maintenance schedule service shafts'],
]) {
    // @ts-ignore
    test(`Template: ${name}`, async ({ page, wp }) => {
        const errors = collectErrors(page);
        await page.goto(`${wp.url}${path}`);

        await expect(page.locator('.starship-frame--main')).toBeVisible();
        await expect(page.locator('main, .wp-site-blocks').first()).toContainText(text);
        await expect(page.locator('body')).not.toContainText(/Fatal error|Warning:|Notice:|Deprecated:/);
        expect(errors).toEqual([]);
    });
}

// @ts-ignore
test('Template: 404', async ({ page, wp }) => {
    const response = await page.goto(`${wp.url}/this-page-does-not-exist/`);

    expect(response?.status()).toBe(404);
    await expect(page.locator('.starship-frame--main')).toBeVisible();
    await expect(page.locator('.is-style-starship-label').first()).toBeVisible();
});

// @ts-ignore
test('The status message in the frame is not cut off at its lower edge', async ({ page, wp }) => {
    await page.goto(`${wp.url}/`);
    const message = page.locator('.starship-status-messages').first();
    await expect(message).toBeVisible();
    await expect(message).toHaveCSS('overflow-y', 'visible');
    await expect(message).toHaveCSS('text-overflow', 'ellipsis');
});
