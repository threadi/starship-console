// @ts-ignore
import { test as base, expect, Page, Locator } from '@playwright/test';
// @ts-ignore
import { runCLI } from '@wp-playground/cli';
// @ts-ignore
import { execSync } from 'node:child_process';
// @ts-ignore
import { cpSync, existsSync, mkdtempSync, readdirSync, readFileSync, rmSync, statSync } from 'node:fs';
// @ts-ignore
import os from 'node:os';
// @ts-ignore
import path from 'node:path';

// @ts-ignore
const repositoryRoot = path.resolve(__dirname, '../..');

/**
 * The directory of the theme to test: this repository, or e.g. the collected release (dist/starship-console).
 */
// @ts-ignore
const themeRoot = process.env.STARSHIP_PLAYGROUND_THEME_DIR ? path.resolve(process.env.STARSHIP_PLAYGROUND_THEME_DIR) : repositoryRoot;

/**
 * The PHP code with the functions for the demo content (without "<?php").
 */
// @ts-ignore
const demoContent = readFileSync(path.join(repositoryRoot, '.github/blueprints/demo-content.php'), 'utf8').replace(/^<\?php/, '');

/**
 * The slug of this theme (= the directory name in the Playground).
 */
export const themeSlug = 'starship-console';

/**
 * The path of this theme in the Playground.
 */
export const themeVfsPath = `/wordpress/wp-content/themes/${themeSlug}`;

/**
 * The name of the website in the Playground.
 */
export const siteName = 'Starship Console Tests';

/**
 * Return the version of the tested theme ("@@VersionNumber@@" in the repository, the real version in a release).
 */
export function themeVersion(): string {
    const header = readFileSync(path.join(themeRoot, 'style.css'), 'utf8');
    return (header.match(/^Version:\s*(.+)$/m) || [])[1]?.trim() || '';
}

/**
 * Return the PHP files of the theme, which the autoloader must know (relative to the repository, e.g. "app/Theme/Init.php").
 */
function classFiles(): string[] {
    const files: string[] = [];
    const walk = (dir: string) => {
        for (const entry of readdirSync(path.join(repositoryRoot, dir), { withFileTypes: true })) {
            const relative = `${dir}/${entry.name}`;
            if (entry.isDirectory()) {
                walk(relative);
            } else if (entry.name.endsWith('.php') && entry.name !== 'index.php') {
                files.push(relative);
            }
        }
    };
    walk('app');
    return files;
}

function ensureComposerDeps(): void {
    // a release contains its autoloader.
    if (themeRoot !== repositoryRoot) {
        return;
    }

    // install the packages if they are missing or composer.lock has changed.
    const autoloadPath = path.join(repositoryRoot, 'vendor', 'autoload.php');
    const lockPath = path.join(repositoryRoot, 'composer.lock');
    if (!existsSync(autoloadPath) || (existsSync(lockPath) && statSync(lockPath).mtimeMs > statSync(autoloadPath).mtimeMs)) {
        console.log('Running composer install …');
        execSync('composer install --optimize-autoloader', { cwd: repositoryRoot, stdio: 'inherit' });
        return;
    }

    // the autoloader knows only the classes, which existed when it was generated ("classmap-authoritative" in
    // composer.json): generate it again, if a class is missing, otherwise the theme stops with "Class … not found".
    const classmapPath = path.join(repositoryRoot, 'vendor', 'composer', 'autoload_classmap.php');
    const classmap = existsSync(classmapPath) ? readFileSync(classmapPath, 'utf8') : '';
    const missing = classFiles().filter((file) => !classmap.includes(`'/${file}'`));
    if (missing.length > 0) {
        console.log(`Generating the autoloader again (unknown: ${missing.join(', ')}) …`);
        execSync('composer dump-autoload', { cwd: repositoryRoot, stdio: 'inherit' });
    }
}

/**
 * Return the given string as PHP string literal.
 *
 * @param value The string.
 */
export function phpString(value: string): string {
    return "'" + value.replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
}

type CliServer = Awaited<ReturnType<typeof runCLI>>;

/**
 * Helper to prepare the WordPress in the Playground for single tests.
 *
 * Each call runs PHP directly in the Playground, so no UI interaction is necessary for the preparation.
 */
export class WordPress {
    constructor(private readonly cli: CliServer) {}

    /**
     * Return the URL of the WordPress.
     */
    get url(): string {
        return this.cli.serverUrl;
    }

    /**
     * Return the URL for the given path in wp-admin.
     *
     * @param adminPath The path, e.g. "profile.php".
     */
    adminUrl(adminPath: string): string {
        return `${this.cli.serverUrl}/wp-admin/${adminPath}`;
    }

    /**
     * Run PHP code with loaded WordPress and return its output.
     *
     * @param code The PHP code (without "<?php").
     */
    async php(code: string): Promise<string> {
        // @ts-ignore
        const response = await this.cli.playground.run({
            code: `<?php require_once '/wordpress/wp-load.php'; require_once ABSPATH . 'wp-admin/includes/plugin.php'; ${code}`,
        });
        if (response.errors) {
            throw new Error(`PHP error: ${response.errors}`);
        }
        return response.text;
    }

    /**
     * Set options of the theme (or other options); null deletes an option.
     *
     * @param options The options with their values.
     */
    async setOptions(options: Record<string, string | number | null>): Promise<void> {
        const code = Object.entries(options)
            .map(([name, value]) => (value === null ? `delete_option( ${phpString(name)} );` : `update_option( ${phpString(name)}, ${typeof value === 'number' ? value : phpString(value)} );`))
            .join(' ');
        await this.php(code);
    }

    /**
     * Reset all settings of the theme to their default values.
     */
    async resetSettings(): Promise<void> {
        await this.php("foreach ( \\StarshipConsole\\Theme\\Settings::DEFAULTS + \\StarshipConsole\\Theme\\Settings::EXTRAS as $name => $value ) { update_option( 'starship_console_' . $name, $value ); }");
    }

    /**
     * Install the demo content (if it is not installed).
     */
    async installDemo(): Promise<void> {
        await this.php(`${demoContent} starship_console_demo_install();`);
    }

    /**
     * Remove the demo content (if it is installed).
     */
    async removeDemo(): Promise<void> {
        await this.php(`${demoContent} starship_console_demo_remove();`);
    }

    /**
     * Write a file in the Playground.
     *
     * @param file    The absolute path in the Playground.
     * @param content The content.
     */
    async writeFile(file: string, content: string): Promise<void> {
        // @ts-ignore
        await this.cli.playground.mkdir(path.posix.dirname(file));
        // @ts-ignore
        await this.cli.playground.writeFile(file, content);
    }

    /**
     * Delete a file in the Playground.
     *
     * @param file The absolute path in the Playground.
     */
    async deleteFile(file: string): Promise<void> {
        await this.php(`wp_delete_file( ${phpString(file)} );`);
    }
}

export const test = base.extend<{}, { unitTestData: boolean; cli: CliServer; wp: WordPress }>({
    // import the Theme Unit Test Data (tests/data)? With "test.use({ unitTestData: true })" a spec gets its own
    // WordPress with this content, so it does not influence the other specs.
    unitTestData: [false, { option: true, scope: 'worker' }],

    // worker-scoped: runs once per test worker, not per test.
    cli: [
        // @ts-ignore
        async ({ unitTestData }, use) => {
            ensureComposerDeps();

            // a local WordPress (without internet access) is copied, so each run starts with a new database.
            // @ts-ignore
            const localWordPress = process.env.STARSHIP_PLAYGROUND_WP_DIR;
            let tempDir = '';
            const mountBeforeInstall = [];
            if (localWordPress) {
                tempDir = mkdtempSync(path.join(os.tmpdir(), 'starship-wp-'));
                cpSync(localWordPress, tempDir, { recursive: true, filter: (src: string) => !src.includes('/wp-content/database') && !src.endsWith('/wp-config.php') && !src.endsWith(`/themes/${themeSlug}`) && !src.includes('/plugins/starship-console-admin') });
                mountBeforeInstall.push({ hostPath: tempDir, vfsPath: '/wordpress' });
            }

            const cli = await runCLI({
                command: 'server',
                workers: 2,
                ...(localWordPress ? { 'mount-before-install': mountBeforeInstall, wordpressInstallMode: 'install-from-existing-files' } : {}),
                mount: [
                    {
                        // use the absolute path, so the tests could be started from any directory.
                        hostPath: themeRoot,
                        vfsPath: themeVfsPath,
                    },
                ],
                blueprint: {
                    // @ts-ignore
                    preferredVersions: { php: '8.3', wp: process.env.STARSHIP_PLAYGROUND_WP || 'latest' },
                    login: true,
                    steps: [
                        { step: 'activateTheme', themeFolderName: themeSlug },
                        { step: 'setSiteOptions', options: { blogname: siteName } },
                        // without the images, so the tests do not depend on another website.
                        ...(unitTestData
                            ? [{ step: 'importWxr', fetchAttachments: false, file: { resource: 'literal', name: 'unit-test-data.xml', contents: readFileSync(path.join(repositoryRoot, 'tests/data/themeunittestdata.wordpress.xml'), 'utf8') } }]
                            : []),
                    ],
                },
            });

            await use(cli);

            await cli?.server?.close();
            if (tempDir) {
                rmSync(tempDir, { recursive: true, force: true });
            }
        },
        // the import of the Theme Unit Test Data needs more time than a test.
        { scope: 'worker', timeout: 240_000 },
    ],

    // helper to prepare the WordPress for single tests.
    wp: [
        // @ts-ignore
        async ({ cli }, use) => {
            await use(new WordPress(cli));
        },
        { scope: 'worker' },
    ],
});

/**
 * Return the contrast ratio (WCAG) between the text of an element and its background.
 *
 * The background is the first opaque background of the element or its parents.
 *
 * @param locator The element with the text.
 */
export async function contrastOf(locator: Locator): Promise<{ ratio: number; text: string; color: string; background: string }> {
    return locator.evaluate((el: Element) => {
        const rgb = (value: string) => {
            const parts = (value.match(/[\d.]+/g) || []).map(Number);
            return { r: parts[0], g: parts[1], b: parts[2], a: parts.length > 3 ? parts[3] : 1 };
        };
        const luminance = (c: { r: number; g: number; b: number }) => {
            const channel = (v: number) => {
                v /= 255;
                return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
            };
            return 0.2126 * channel(c.r) + 0.7152 * channel(c.g) + 0.0722 * channel(c.b);
        };
        // the element which holds the text: the deepest element with own text.
        let textElement: Element = el;
        for (const child of Array.from(el.querySelectorAll('*'))) {
            if (Array.from(child.childNodes).some((node) => node.nodeType === 3 && (node.textContent || '').trim())) {
                textElement = child;
            }
        }
        const color = getComputedStyle(textElement).color;
        let background = 'rgb(255, 255, 255)';
        for (let node: Element | null = textElement; node; node = node.parentElement) {
            const value = getComputedStyle(node).backgroundColor;
            if (rgb(value).a > 0.5) {
                background = value;
                break;
            }
        }
        const l1 = luminance(rgb(color));
        const l2 = luminance(rgb(background));
        return {
            ratio: Math.round(((Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05)) * 10) / 10,
            text: (el.textContent || '').trim().replace(/\s+/g, ' '),
            color,
            background,
        };
    });
}

/**
 * Wait until the colors of the admin menu have changed: WordPress fades them in 0.1 seconds.
 *
 * @param page The page.
 */
export async function waitForTransition(page: Page): Promise<void> {
    await page.waitForTimeout(250);
}

export { expect };

/**
 * Return a tab of the settings page.
 *
 * WordPress 7.0 and later shows the settings with DataViews (tabs as buttons), older versions with the
 * classic settings page (tabs as links, every tab is its own page).
 *
 * @param page The page.
 * @param name The title of the tab.
 */
export function settingsTab(page: Page, name: string): Locator {
    return page.locator('[role="tab"], a.nav-tab').filter({ hasText: new RegExp(`^${name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}$`) });
}

/**
 * Open a tab of the settings page (see settingsTab()).
 *
 * @param page The page.
 * @param name The title of the tab.
 */
export async function openSettingsTab(page: Page, name: string): Promise<void> {
    const tab = settingsTab(page, name);
    if ('a' === (await tab.evaluate((element) => element.tagName.toLowerCase()))) {
        await Promise.all([page.waitForURL(/[?&]tab=/), tab.click()]);
        return;
    }
    await tab.click();
}

/**
 * Script for page.addInitScript(): records the frequencies of all tones in window.__tones instead of only playing them.
 */
export const RECORD_TONES = `
window.__tones = [];
const AudioContextClass = window.AudioContext || window.webkitAudioContext;
if (AudioContextClass) {
    const createOscillator = AudioContextClass.prototype.createOscillator;
    AudioContextClass.prototype.createOscillator = function () {
        const oscillator = createOscillator.call(this);
        const setValueAtTime = oscillator.frequency.setValueAtTime.bind(oscillator.frequency);
        oscillator.frequency.setValueAtTime = (value, time) => {
            window.__tones.push(Math.round(value));
            return setValueAtTime(value, time);
        };
        return oscillator;
    };
}
`;

/**
 * Return the tones played since the last call (see RECORD_TONES).
 *
 * @param page The page.
 */
export async function playedTones(page: Page): Promise<number[]> {
    // @ts-ignore
    return page.evaluate(() => window.__tones.splice(0));
}
