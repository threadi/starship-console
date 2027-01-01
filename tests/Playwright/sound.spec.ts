import { test, expect, RECORD_TONES, playedTones } from './fixtures';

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

// @ts-ignore
test.beforeEach(async ({ page }) => {
    await page.addInitScript(RECORD_TONES);
});

// @ts-ignore
test('Controls play their tones', async ({ page, wp }) => {
    await page.goto(`${wp.url}/`);
    const row = page.locator('nav.starship-nav .starship-nav-row');

    // open the sub-items, go back.
    await row.getByRole('button', { name: 'Engineering' }).click();
    await expect.poll(() => playedTones(page)).toEqual([880, 1175, 1568]);
    await row.getByRole('button', { name: 'Back' }).click();
    await expect.poll(() => playedTones(page)).toEqual([1568, 1175, 880]);

    // a link, which stays on the page.
    await page.evaluate(() => {
        const link = document.createElement('a');
        link.id = 'starship-test-anchor';
        link.href = '#main';
        link.textContent = 'Anchor';
        document.querySelector('main, .wp-site-blocks')!.prepend(link);
    });
    await page.locator('#starship-test-anchor').click();
    await expect.poll(() => playedTones(page)).toEqual([1568]);
});

// @ts-ignore
test('The sound toggle switches the sounds off and on for the visitor', async ({ page, wp }) => {
    await page.goto(`${wp.url}/`);
    const toggle = page.locator('.starship-sound-toggle button');
    const row = page.locator('nav.starship-nav .starship-nav-row');

    await expect(toggle).toHaveText('Sound: on');
    await expect(toggle).toHaveAttribute('aria-pressed', 'true');

    // switch off: no tones any more, also after a reload.
    await toggle.click();
    await expect(toggle).toHaveText('Sound: off');
    await expect(toggle).toHaveAttribute('aria-pressed', 'false');
    // @ts-ignore
    expect(await page.evaluate(() => localStorage.getItem('starshipConsoleSound'))).toBe('off');
    await playedTones(page);
    await row.getByRole('button', { name: 'Engineering' }).click();
    await page.waitForTimeout(300);
    expect(await playedTones(page)).toEqual([]);

    await page.reload();
    await expect(toggle).toHaveText('Sound: off');

    // switch on again: the toggle confirms with its tone.
    await toggle.click();
    await expect(toggle).toHaveText('Sound: on');
    await expect.poll(() => playedTones(page)).toEqual([660, 990]);
});

// @ts-ignore
test('Default "Sound off" for visitors', async ({ page, wp }) => {
    await wp.setOptions({ starship_console_sound_default: 'off' });
    try {
        await page.goto(`${wp.url}/`);
        await expect(page.locator('.starship-sound-toggle button')).toHaveText('Sound: off');
        await page.locator('nav.starship-nav .starship-nav-row').getByRole('button', { name: 'Engineering' }).click();
        await page.waitForTimeout(300);
        expect(await playedTones(page)).toEqual([]);
    } finally {
        await wp.setOptions({ starship_console_sound_default: null });
    }
});

// @ts-ignore
test('Without sounds there is no sound toggle', async ({ page, wp }) => {
    await wp.setOptions({ starship_console_sound_enabled: 0 });
    try {
        await page.goto(`${wp.url}/`);
        await expect(page.locator('.starship-sound-toggle')).toHaveCount(0);
        await page.locator('nav.starship-nav .starship-nav-row').getByRole('button', { name: 'Engineering' }).click();
        await page.waitForTimeout(300);
        expect(await playedTones(page)).toEqual([]);
    } finally {
        await wp.setOptions({ starship_console_sound_enabled: null });
    }
});
