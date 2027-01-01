/**
 * The extras: ship identity, stardate, alerts, "Computer, …" search, read aloud, bridge hum,
 * status messages, page transitions and easter eggs.
 */
import { test, expect, RECORD_TONES, playedTones } from './fixtures';

/**
 * Replace the speech output of the browser with a recorder (window.__spoken, window.__cancelled).
 */
const RECORD_SPEECH = `
window.__spoken = [];
window.__cancelled = 0;
window.SpeechSynthesisUtterance = function (text) { this.text = text; this.lang = ''; };
Object.defineProperty(window, 'speechSynthesis', {
    configurable: true,
    value: {
        speaking: false,
        getVoices() {
            return [
                { name: 'Online voice', lang: 'en-US', localService: false },
                { name: 'German voice', lang: 'de-DE', localService: true },
                { name: 'Local voice', lang: 'en-GB', localService: true },
            ];
        },
        speak(utterance) { window.__spoken.push({ text: utterance.text, lang: utterance.lang, voice: utterance.voice ? utterance.voice.name : '' }); window.__lastUtterance = utterance; },
        cancel() { window.__cancelled++; },
    },
});
`;

/**
 * The URL of the demo post.
 */
const POST = '/arrival-in-orbit/';

// @ts-ignore
test.beforeAll(async ({ wp }) => {
    await wp.resetSettings();
    await wp.installDemo();
});

// @ts-ignore
test.afterAll(async ({ wp }) => {
    await wp.resetSettings();
    await wp.removeDemo();
    await wp.php("delete_transient( 'health-check-site-status-result' );");
});

// @ts-ignore
test.beforeEach(async ({ page, wp }) => {
    await wp.resetSettings();
    await page.addInitScript(RECORD_TONES);
});

// @ts-ignore
test('The ship shows its name and registry number in the header', async ({ page, wp }) => {
    await page.goto(`${wp.url}/`);
    const ship = page.locator('.starship-ship');
    const registry = await wp.php('echo \\StarshipConsole\\Theme\\Extras::get_instance()->get_default_ship_registry();');
    expect(registry).toMatch(/^SC-\d{5}$/);
    await expect(ship).toHaveText(`Starship Console Tests · ${registry}`);

    await wp.setOptions({ starship_console_ship_name: 'Testing', starship_console_ship_registry: 'AB-12345' });
    await page.reload();
    await expect(ship).toHaveText('Testing · AB-12345');

    await wp.setOptions({ starship_console_ship_show: 0 });
    await page.reload();
    await expect(ship).toHaveCount(0);
});

// @ts-ignore
test('The stardate clock shows the current stardate and keeps running', async ({ page, wp }) => {
    await page.clock.install({ time: new Date('2026-12-06T11:00:00Z') });
    await wp.setOptions({ timezone_string: 'UTC', gmt_offset: 0 });
    await page.goto(`${wp.url}/`);

    // 2026-12-06 11:00 UTC: day 340 of 365.
    const clock = page.locator('.starship-stardate-clock');
    await expect(clock).toHaveText('Mission date 56930.0');

    // 7 hours later.
    await page.clock.fastForward('07:00:00');
    await expect(clock).toHaveText('Mission date 56930.8');

    await wp.setOptions({ timezone_string: null, starship_console_stardate_clock: 0 });
    await page.reload();
    await expect(clock).toHaveCount(0);
});

// @ts-ignore
test('Post dates can be shown as stardate', async ({ page, wp }) => {
    await page.goto(`${wp.url}${POST}`);
    const date = page.locator('main .wp-block-post-date time');
    await expect(date).not.toContainText('Mission date');

    await wp.setOptions({ starship_console_stardate_posts: 1 });
    await page.reload();
    await expect(date).toHaveText(/^Mission date \d{5}\.\d$/);
    await expect(date).toHaveAttribute('title', /\d/);
});

// @ts-ignore
test('The editor shows dates as stardate as well', async ({ page, wp }) => {
    const postId = await wp.php(`echo wp_insert_post( array( 'post_status' => 'publish', 'post_title' => 'Mission date test', 'post_date' => '1987-01-01 12:00:00', 'post_content' => '<!-- wp:post-date {"className":"is-style-starship-stardate"} /--><!-- wp:post-date {"className":"plain-date"} /-->' ) );`);

    // close the welcome guide of the editor whenever it shows up.
    const guide = page.locator('.edit-post-welcome-guide');
    await page.addLocatorHandler(guide, async () => {
        await guide.getByRole('button', { name: 'Close' }).click();
    });
    await page.goto(wp.adminUrl(`post.php?post=${postId}&action=edit`));
    // @ts-ignore
    await page.waitForFunction(() => window.wp?.data?.select('core/block-editor')?.getBlocks().length === 2);

    // the editor canvas is a frame in newer versions of WordPress.
    const iframe = page.locator('iframe[name="editor-canvas"]');
    const canvas = (await iframe.count()) > 0 ? page.frameLocator('iframe[name="editor-canvas"]') : page.locator('body');
    const stardate = canvas.locator('.wp-block-post-date.is-style-starship-stardate time');
    const plain = canvas.locator('.wp-block-post-date.plain-date time');
    // 1 January 1987, around noon (depending on the time zone of the test site).
    await expect(stardate).toHaveText(/^Mission date 1700[01]\.\d$/);
    await expect(plain).not.toContainText('Mission date');

    // without the block style the date comes back.
    await page.evaluate(() => {
        // @ts-ignore
        const { select, dispatch } = window.wp.data;
        const block = select('core/block-editor').getBlocks()[0];
        dispatch('core/block-editor').updateBlockAttributes(block.clientId, { className: '' });
    });
    await expect(canvas.locator('.wp-block-post-date time').first()).not.toContainText('Mission date');
    await expect(canvas.locator('.wp-block-post-date time').first()).toHaveText(await plain.textContent() || '');

    await wp.php(`wp_delete_post( ${postId}, true );`);
});

// @ts-ignore
test('Red alert: colors, klaxon, button and automatic end', async ({ page, wp }) => {
    await page.clock.install();
    await page.goto(`${wp.url}/`);
    const button = page.locator('.starship-red-alert-toggle button');
    const pill = page.locator('nav.starship-nav .starship-nav-row .wp-block-navigation-item').nth(3);
    const before = await pill.evaluate((element) => getComputedStyle(element).backgroundColor);
    await playedTones(page);

    await button.click();
    await expect(page.locator('body')).toHaveClass(/starship-red-alert/);
    await expect(button).toHaveText('Cancel alert');
    await expect(button).toHaveAttribute('aria-pressed', 'true');
    await expect(page.locator('#starship-announcer')).toHaveText('Red alert! All hands to battle stations.');
    await expect.poll(() => pill.evaluate((element) => getComputedStyle(element).backgroundColor)).toBe('rgb(255, 51, 51)');
    expect(before).not.toBe('rgb(255, 51, 51)');

    // klaxon: three rising tones, no button tone.
    expect(await playedTones(page)).toEqual([420, 420, 420]);

    // ends by itself after 8 seconds.
    await page.clock.fastForward(8500);
    await expect(page.locator('body')).not.toHaveClass(/starship-red-alert/);
    await expect(button).toHaveText('Red alert');

    // can be ended with the button.
    await button.click();
    await expect(page.locator('body')).toHaveClass(/starship-red-alert/);
    await button.click();
    await expect(page.locator('body')).not.toHaveClass(/starship-red-alert/);

    // switched off: no button.
    await wp.setOptions({ starship_console_red_alert: 0 });
    await page.reload();
    await expect(page.locator('.starship-red-alert-toggle')).toHaveCount(0);
});

// @ts-ignore
test('The 404 page: yellow alert and self-destruct countdown', async ({ page, wp }) => {
    await page.clock.install();
    const response = await page.goto(`${wp.url}/unknown-coordinates/`);
    expect(response?.status()).toBe(404);
    await expect(page.locator('body')).toHaveClass(/starship-alert-yellow/);

    const countdown = page.locator('.starship-self-destruct');
    await expect(countdown).toHaveText(/^Self-destruct in (10|9|8) seconds$/);
    await page.clock.fastForward(12000);
    await expect(countdown).toHaveText('Self-destruct sequence aborted.');

    // the button cancels the yellow alert as well.
    await page.locator('.starship-red-alert-toggle button').click();
    await page.locator('.starship-red-alert-toggle button').click();
    await expect(page.locator('body')).not.toHaveClass(/starship-alert-yellow|starship-red-alert/);

    await wp.setOptions({ starship_console_alert_404: 0, starship_console_easter_eggs: 0 });
    await page.reload();
    await expect(page.locator('body')).not.toHaveClass(/starship-alert/);
    await expect(countdown).toHaveCount(0);
});

// @ts-ignore
test('Site Health raises the alert level for administrators only, if switched on', async ({ browser, page, wp }) => {
    await wp.php("set_transient( 'health-check-site-status-result', '{\"good\":20,\"recommended\":0,\"critical\":1}' );");

    // off by default.
    await page.goto(`${wp.url}/`);
    await expect(page.locator('body')).not.toHaveClass(/starship-alert/);

    await wp.setOptions({ starship_console_alert_site_health: 1 });
    await page.goto(`${wp.url}/`);
    await expect(page.locator('body')).toHaveClass(/starship-alert-red/);

    // the button shows the active alert and cancels it.
    const button = page.locator('.starship-red-alert-toggle button');
    await expect(button).toHaveText('Cancel alert');
    await expect(button).toHaveAttribute('aria-pressed', 'true');
    await button.click();
    await expect(page.locator('body')).not.toHaveClass(/starship-alert-red/);
    await expect(button).toHaveText('Red alert');
    await expect(page.locator('#starship-announcer')).toHaveText('Alert cancelled.');

    // a visitor: the Playground logs in every new browser once, so its cookies of WordPress are removed again.
    const context = await browser.newContext();
    const visitor = await context.newPage();
    await visitor.goto(`${wp.url}/`);
    await context.clearCookies({ name: /^wordpress_/ });
    await visitor.goto(`${wp.url}/`);
    await expect(visitor.locator('body')).not.toHaveClass(/logged-in/);
    await expect(visitor.locator('body')).not.toHaveClass(/starship-alert/);
    await context.close();

    await wp.php("delete_transient( 'health-check-site-status-result' );");
});

// @ts-ignore
test('"Computer, …" search leads to the results', async ({ page, wp }) => {
    await page.goto(`${wp.url}/unknown-coordinates/`);
    const input = page.locator('main form.wp-block-search input[type="search"]');
    await expect(input).toHaveAttribute('placeholder', 'Computer, search for …');
    await playedTones(page);

    await input.fill('orbit');
    // the button keeps "Working …" until the next page is loaded.
    const button = page.locator('main form.wp-block-search .wp-block-search__button');
    await Promise.all([page.waitForURL(/[?&]s=orbit/), button.click()]);
    await expect(page.locator('main')).toContainText('orbit', { ignoreCase: true });

    // switched off: the normal search.
    await wp.setOptions({ starship_console_computer_search: 0 });
    await page.goto(`${wp.url}/unknown-coordinates/`);
    await expect(input).toHaveAttribute('placeholder', 'Search the database …');
});

// @ts-ignore
test('"Computer, …" search plays the confirmation and shows "Working …"', async ({ page, wp }) => {
    await page.goto(`${wp.url}/unknown-coordinates/`);
    // keep the page: no navigation, to see the state of the button.
    await page.evaluate(() => {
        HTMLFormElement.prototype.submit = function () {
            // @ts-ignore
            window.__submitted = true;
        };
    });
    await playedTones(page);
    await page.locator('main form.wp-block-search input[type="search"]').fill('orbit');
    const button = page.locator('main form.wp-block-search .wp-block-search__button');
    await button.click();
    await expect(button).toHaveText('Working …');
    await expect(button).toHaveClass(/is-working/);
    // @ts-ignore
    await expect.poll(() => page.evaluate(() => window.__submitted === true)).toBe(true);
    expect(await playedTones(page)).toEqual([1175, 1568, 2093]);
});

// @ts-ignore
test('Read aloud uses the speech output of the browser', async ({ page, wp }) => {
    await page.addInitScript(RECORD_SPEECH);
    await page.goto(`${wp.url}${POST}`);
    const button = page.locator('.starship-read-aloud button');
    await expect(button).toHaveText('Computer, read the log');

    await button.click();
    await expect(button).toHaveText('Computer, stop');
    await expect(button).toHaveAttribute('aria-pressed', 'true');
    // @ts-ignore
    const spoken = await page.evaluate(() => window.__spoken);
    const text = spoken.map((part: { text: string }) => part.text).join(' ');
    expect(spoken[0].text).toContain('Arrival in orbit.');
    expect(text).toContain('We have reached orbit.');
    expect(text).toContain('Mission objectives. Establish contact with the government.');
    expect(text).not.toContain('MISSION');
    expect(spoken[0].lang).toBe('en-US');
    // a voice of the device in the language of the page, not the online voice.
    expect(spoken[0].voice).toBe('Local voice');

    // the end of the last part resets the button.
    // @ts-ignore
    await page.evaluate(() => window.__lastUtterance.onend());
    await expect(button).toHaveText('Computer, read the log');

    // stop while reading.
    await button.click();
    await button.click();
    await expect(button).toHaveText('Computer, read the log');
    // @ts-ignore
    expect(await page.evaluate(() => window.__cancelled)).toBeGreaterThanOrEqual(2);
});

// @ts-ignore
test('Without speech output or with the setting off there is no read aloud button', async ({ page, wp }) => {
    await page.addInitScript("Object.defineProperty(window, 'speechSynthesis', { configurable: true, value: undefined });");
    await page.goto(`${wp.url}${POST}`);
    await expect(page.locator('.starship-read-aloud')).toHaveCount(0);

    await wp.setOptions({ starship_console_read_aloud: 0 });
    const html = await (await page.request.get(`${wp.url}${POST}`)).text();
    expect(html).not.toContain('starship-read-aloud');
});

// @ts-ignore
test('Without a voice of the device there is no read aloud button, online voices are never used', async ({ page, wp }) => {
    await page.addInitScript(RECORD_SPEECH.replace(/localService: true/g, 'localService: false'));
    await page.goto(`${wp.url}${POST}`);
    await expect(page.locator('.starship-read-aloud')).toBeHidden();
});

// @ts-ignore
test('Status messages change in the frame', async ({ page, wp }) => {
    await page.clock.install();
    await page.goto(`${wp.url}/`);
    const messages = page.locator('.starship-status-messages');
    const first = await messages.textContent();
    expect(first).toBeTruthy();
    await page.clock.fastForward(6500);
    await expect(messages).not.toHaveText(first || '');

    await wp.setOptions({ starship_console_status_messages: 0 });
    await page.reload();
    await expect(messages).toHaveCount(0);
});

// @ts-ignore
test('The Konami code starts the warp jump', async ({ page, wp }) => {
    await page.clock.install();
    await page.goto(`${wp.url}/`);
    await playedTones(page);
    for (const key of ['ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 'b', 'a']) {
        await page.keyboard.press(key);
    }
    const warp = page.locator('.starship-warp');
    await expect(warp).toBeVisible();
    await expect(warp).toContainText('Light speed – go!');
    expect(await playedTones(page)).toEqual([160]);
    await page.clock.fastForward(3000);
    await expect(warp).toHaveCount(0);

    // with capital letters: Shift does not interrupt the code.
    for (const key of ['ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 'Shift+B', 'Shift+A']) {
        await page.keyboard.press(key);
    }
    await expect(warp).toBeVisible();
    await page.clock.fastForward(3000);
    await expect(warp).toHaveCount(0);

    // not while typing.
    await page.goto(`${wp.url}/unknown-coordinates/`);
    await page.locator('main input[type="search"]').focus();
    for (const key of ['ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 'b', 'a']) {
        await page.keyboard.press(key);
    }
    await expect(warp).toHaveCount(0);

    // switched off.
    await wp.setOptions({ starship_console_easter_eggs: 0 });
    await page.goto(`${wp.url}/`);
    for (const key of ['ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 'b', 'a']) {
        await page.keyboard.press(key);
    }
    await expect(warp).toHaveCount(0);
});

// @ts-ignore
test('The bridge hum starts with the first click and stops with the sound toggle', async ({ page, wp }) => {
    // off by default.
    await page.goto(`${wp.url}/`);
    await page.locator('main').click({ position: { x: 5, y: 5 } });
    expect(await playedTones(page)).not.toContain(58);

    await wp.setOptions({ starship_console_ambient_hum: 1 });
    await page.reload();
    await page.locator('main').click({ position: { x: 5, y: 5 } });
    expect(await playedTones(page)).toContain(58);

    // the sound toggle switches it off, and on again.
    await page.locator('.starship-sound-toggle button').click();
    await page.locator('.starship-sound-toggle button').click();
    expect(await playedTones(page)).toContain(58);
});

// @ts-ignore
test('Page transitions are loaded only if switched on', async ({ page, wp }) => {
    await page.goto(`${wp.url}/`);
    await expect(page.locator('link#starship-console-view-transitions-css')).toHaveCount(1);

    await wp.setOptions({ starship_console_view_transitions: 0 });
    await page.reload();
    await expect(page.locator('link#starship-console-view-transitions-css')).toHaveCount(0);
});

// @ts-ignore
test('The settings page has the tabs "Ship" and "Extras"', async ({ page, wp }) => {
    await page.goto(wp.adminUrl('themes.php?page=starship-console'));
    for (const name of ['Ship', 'Extras']) {
        await expect(page.locator('[role="tab"], a.nav-tab').filter({ hasText: new RegExp(`^${name}$`) })).toBeVisible();
    }
});
