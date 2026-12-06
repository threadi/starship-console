import { test, expect } from './fixtures';

// @ts-ignore
test.beforeAll(async ({ wp }) => {
    await wp.resetSettings();
    await wp.installDemo();
});

// @ts-ignore
test.afterAll(async ({ wp }) => {
    await wp.resetSettings();
    await wp.removeDemo();
});

/**
 * Return the labels of the pills in the rearranged row.
 *
 * @param page The page.
 */
// @ts-ignore
async function rowLabels(page): Promise<string[]> {
    return (await page.locator('nav.lcars-nav .lcars-nav-row > li').allTextContents()).map((label: string) => label.trim());
}

// @ts-ignore
test('Sub-items replace the row of buttons instead of a dropdown', async ({ page, wp }) => {
    await page.goto(`${wp.url}/`);

    // the regular list of the Navigation block is hidden, the row is shown.
    const row = page.locator('nav.lcars-nav .lcars-nav-row');
    await expect(row).toBeVisible();
    await expect(page.locator('nav.lcars-nav > ul.wp-block-navigation__container:not(.lcars-nav-row)')).toBeHidden();
    expect(await rowLabels(page)).toEqual(['Bridge', 'Engineering', 'Sickbay', 'Log']);

    // "Engineering" has sub-items: a button instead of a link.
    const engineering = row.getByRole('button', { name: 'Engineering' });
    await expect(engineering).toHaveAttribute('aria-expanded', 'false');
    await engineering.click();

    // the row shows "Back", the parent item as link and the sub-items.
    await expect(row).toHaveClass(/is-sublevel/);
    expect(await rowLabels(page)).toEqual(['Back', 'Engineering', 'Warp core', 'Transporter', 'Jefferies tubes']);
    await expect(row.getByRole('link', { name: 'Engineering' })).toHaveAttribute('href', /\/engineering\/$/);
    await expect(row.getByRole('button', { name: 'Back' })).toBeFocused();

    // "Back" shows the first level again.
    await row.getByRole('button', { name: 'Back' }).click();
    expect(await rowLabels(page)).toEqual(['Bridge', 'Engineering', 'Sickbay', 'Log']);

    // Escape goes back one level as well.
    await row.getByRole('button', { name: 'Engineering' }).click();
    await page.keyboard.press('Escape');
    expect(await rowLabels(page)).toEqual(['Bridge', 'Engineering', 'Sickbay', 'Log']);
});

// @ts-ignore
test('On a sub-page the row starts at its level', async ({ page, wp }) => {
    await page.goto(`${wp.url}/engineering/warp-core/`);

    expect(await rowLabels(page)).toEqual(['Back', 'Engineering', 'Warp core', 'Transporter', 'Jefferies tubes']);
    await expect(page.locator('nav.lcars-nav .lcars-nav-row a[aria-current="page"]')).toHaveText('Warp core');
});

// @ts-ignore
test('Links of the row open their page', async ({ page, wp }) => {
    await page.goto(`${wp.url}/`);

    await Promise.all([page.waitForURL(/\/sickbay\/$/), page.locator('nav.lcars-nav .lcars-nav-row').getByRole('link', { name: 'Sickbay' }).click()]);
    await expect(page.locator('h1')).toHaveText('Sickbay');
});

// @ts-ignore
test('The pills fade in, unless the animation is switched off', async ({ page, wp }) => {
    // test 1: with animation.
    await page.goto(`${wp.url}/`);
    const row = page.locator('nav.lcars-nav .lcars-nav-row');
    await row.getByRole('button', { name: 'Engineering' }).click();
    await expect(row).toHaveClass(/is-animating/);

    // test 2: without animation.
    await wp.setOptions({ starship_console_nav_animation: 0 });
    await page.goto(`${wp.url}/`);
    await row.getByRole('button', { name: 'Engineering' }).click();
    await expect(row).toHaveClass(/is-sublevel/);
    await expect(row).not.toHaveClass(/is-animating/);
    await wp.setOptions({ starship_console_nav_animation: null });
});

// @ts-ignore
test('Setting "Dropdown" keeps the submenus of WordPress', async ({ page, wp }) => {
    await wp.setOptions({ starship_console_nav_mode: 'dropdown' });
    try {
        await page.goto(`${wp.url}/`);

        await expect(page.locator('nav.lcars-nav .lcars-nav-row')).toHaveCount(0);
        await expect(page.locator('nav.lcars-nav > ul.wp-block-navigation__container')).toBeVisible();
        await expect(page.locator('nav.lcars-nav .wp-block-navigation-submenu__toggle')).toHaveCount(1);
    } finally {
        await wp.setOptions({ starship_console_nav_mode: null });
    }
});
