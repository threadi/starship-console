import { test, expect, contrastOf, waitForTransition } from './fixtures';

/**
 * Minimum contrast between text and background (WCAG minimum for large text and controls).
 */
const MIN_CONTRAST = 3;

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
 * Check the contrast of all elements of a locator: normal, on hover and with keyboard focus.
 *
 * @param page     The page.
 * @param elements The elements.
 */
// @ts-ignore
async function checkContrast(page, elements): Promise<string[]> {
    const problems: string[] = [];
    const count = await elements.count();
    expect(count).toBeGreaterThan(0);
    for (let i = 0; i < count; i++) {
        const element = elements.nth(i);
        if (!(await element.isVisible())) {
            continue;
        }
        for (const state of ['normal', 'hover', 'focus']) {
            await page.mouse.move(1, 700);
            await page.evaluate(() => (document.activeElement as HTMLElement | null)?.blur());
            if ('hover' === state) {
                await element.hover();
            } else if ('focus' === state) {
                await element.focus();
            }
            await waitForTransition(page);
            const result = await contrastOf(element);
            if (result.ratio < MIN_CONTRAST) {
                problems.push(`${state} "${result.text}": ${result.color} on ${result.background} (${result.ratio})`);
            }
        }
    }
    return problems;
}

// @ts-ignore
test('Navigation is readable on hover and focus, on both levels', async ({ page, wp }) => {
    await page.goto(`${wp.url}/`);
    const entries = page.locator('nav.starship-nav .starship-nav-row .wp-block-navigation-item__content');

    // first level.
    expect(await checkContrast(page, entries)).toEqual([]);

    // second level.
    await page.locator('nav.starship-nav .starship-nav-row').getByRole('button', { name: 'Engineering' }).click();
    expect(await checkContrast(page, entries)).toEqual([]);
});

// @ts-ignore
test('Buttons, labels and the sound toggle are readable', async ({ page, wp }) => {
    await page.goto(`${wp.url}/`);

    expect(await checkContrast(page, page.locator('.starship-sound-toggle button'))).toEqual([]);
    expect(await checkContrast(page, page.locator('.is-style-starship-block .wp-block-button__link'))).toEqual([]);

    // labels are no controls: only their normal state.
    const labels = page.locator('.is-style-starship-label');
    const problems: string[] = [];
    for (let i = 0; i < (await labels.count()); i++) {
        const result = await contrastOf(labels.nth(i));
        if (result.ratio < MIN_CONTRAST) {
            problems.push(`"${result.text}": ${result.color} on ${result.background} (${result.ratio})`);
        }
    }
    expect(problems).toEqual([]);
});
