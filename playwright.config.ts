// @ts-ignore
import { defineConfig } from '@playwright/test';

/**
 * Browser tests in WordPress Playground, see tests/Playwright/fixtures.ts.
 *
 * Environment variables:
 * - STARSHIP_PLAYGROUND_WP: WordPress version for the Playground (default: latest), e.g. "6.6".
 * - STARSHIP_PLAYGROUND_WP_DIR: directory of a local WordPress (without internet access), used instead of a download.
 * - STARSHIP_PLAYGROUND_THEME_DIR: directory of the theme to test (default: this repository), e.g. dist/starship-console.
 * - STARSHIP_CHROME_PATH: Chrome or Chromium to use instead of the browser of Playwright.
 */
export default defineConfig({
    testDir: './tests/Playwright',
    fullyParallel: false,
    // @ts-ignore
    forbidOnly: !!process.env.CI,
    // @ts-ignore
    retries: process.env.CI ? 1 : 0,
    workers: 1,
    // @ts-ignore
    reporter: process.env.CI
        ? [['github'], ['list'], ['html', { open: 'never' }]]
        : [['list'], ['html', { open: 'never' }]],
    timeout: 60_000,
    expect: {
        timeout: 15_000,
    },
    use: {
        viewport: { width: 1280, height: 1000 },
        screenshot: 'only-on-failure',
        trace: 'on-first-retry',
        launchOptions: {
            // @ts-ignore
            executablePath: process.env.STARSHIP_CHROME_PATH || undefined,
        },
    },
});
