import { test, expect } from './fixtures';

/**
 * Return the texts of the elements with the class "starship-random", as the server sends them and as the visitor sees them.
 *
 * @param page The page.
 * @param url  The URL.
 */
// @ts-ignore
async function randomTexts(page, url: string): Promise<{ server: string[]; browser: string[] }> {
    const html = await (await page.request.get(url)).text();
    await page.goto(url);
    const browser = (await page.locator('.starship-random').allTextContents()).map((text: string) => text.trim());
    const server = await page.evaluate((source: string) => {
        const doc = new DOMParser().parseFromString(source, 'text/html');
        return Array.from(doc.querySelectorAll('.starship-random')).map((el) => (el.textContent || '').trim());
    }, html);
    return { server, browser };
}

// @ts-ignore
test.beforeAll(async ({ wp }) => {
    await wp.resetSettings();
});

// @ts-ignore
test('Numbers get new digits on every page view, the format stays', async ({ page, wp }) => {
    const { server, browser } = await randomTexts(page, `${wp.url}/`);
    expect(browser.length).toBeGreaterThan(3);
    expect(browser.length).toBe(server.length);

    let changed = 0;
    browser.forEach((text, index) => {
        const original = server[index];
        // same length, digits stay digits, everything else stays as it is.
        expect(text.length).toBe(original.length);
        expect(text.replace(/\d/g, '0')).toBe(original.replace(/\d/g, '0'));
        // a leading panel number such as "03-" is kept.
        const prefix = original.match(/^\d{1,2}-/);
        if (prefix) {
            expect(text.startsWith(prefix[0])).toBe(true);
        }
        if (text !== original) {
            changed++;
        }
    });
    expect(changed).toBeGreaterThan(0);
});

// @ts-ignore
test('Without the setting the numbers stay as they are', async ({ page, wp }) => {
    await wp.setOptions({ starship_console_random_numbers: 0 });
    try {
        const { server, browser } = await randomTexts(page, `${wp.url}/`);
        expect(browser).toEqual(server);
    } finally {
        await wp.setOptions({ starship_console_random_numbers: null });
    }
});
