/**
 * The pattern "Console status panel (live)" with the block bindings source "starship-console/site-status".
 */
import { test, expect } from './fixtures';

/**
 * The URL of the page with the pattern.
 */
let pageUrl = '';

/**
 * The ID of the page with the pattern.
 */
let pageId = 0;

// @ts-ignore
test.beforeAll(async ({ wp }) => {
    pageId = Number(
        await wp.php(`
            $pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( 'starship-console/status-panel-live' );
            echo wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Status test', 'post_name' => 'status-test', 'post_content' => $pattern['content'] ) );
        `)
    );
    pageUrl = `${wp.url}/?page_id=${pageId}`;
});

// @ts-ignore
test.afterAll(async ({ wp }) => {
    await wp.php(`wp_delete_post( ${pageId}, true );`);
});

// @ts-ignore
test('Visitors see the content values, but no versions', async ({ browser, wp }) => {
    // a visitor: the Playground logs in every new browser once, so its cookies of WordPress are removed again.
    const context = await browser.newContext();
    const page = await context.newPage();
    await page.goto(pageUrl);
    await context.clearCookies({ name: /^wordpress_/ });
    await page.goto(pageUrl);
    await expect(page.locator('body')).not.toHaveClass(/logged-in/);

    const panel = page.locator('.is-style-starship-bracket', { hasText: 'Site status' });
    await expect(panel).toBeVisible();
    await expect(panel).toContainText('Main reactor');

    // versions and updates are hidden.
    const html = await panel.innerHTML();
    expect(html).not.toContain(await wp.php('echo PHP_VERSION;'));
    await expect(panel.getByText('Access denied')).toHaveCount(3);
    await expect(panel.getByText('Access denied').first()).toHaveCSS('text-transform', 'uppercase');

    // the public values.
    await expect(panel).toContainText(await wp.php("echo wp_count_posts( 'page' )->publish;"));
    expect(html).not.toContain('—');
    await context.close();
});

// @ts-ignore
test('Administrators see the versions', async ({ page, wp }) => {
    await page.goto(pageUrl);
    const panel = page.locator('.is-style-starship-bracket', { hasText: 'Site status' });
    await expect(panel).toContainText(await wp.php("echo get_bloginfo( 'version' );"));
    await expect(panel).toContainText(await wp.php('echo PHP_VERSION;'));
    await expect(panel.getByText('Access denied')).toHaveCount(0);
});

// @ts-ignore
test('The editor shows the values and offers the fields', async ({ page, wp }) => {
    const version = await wp.php("echo get_bloginfo( 'version' );");
    test.skip(Number.parseFloat(version) < 6.7, 'The editor shows the values of custom sources since WordPress 6.7.');

    const warnings: string[] = [];
    page.on('console', (message) => {
        if (['warning', 'error'].includes(message.type()) && message.text().includes('site-status')) {
            warnings.push(message.text());
        }
    });

    // close the welcome guide of the editor whenever it shows up.
    const guide = page.locator('.edit-post-welcome-guide');
    await page.addLocatorHandler(guide, async () => {
        await guide.getByRole('button', { name: 'Close' }).click();
    });

    await page.goto(wp.adminUrl(`post.php?post=${pageId}&action=edit`));
    const canvas = page.frameLocator('iframe[name="editor-canvas"]');
    await expect(canvas.getByText(version, { exact: true })).toBeVisible();
    await expect(canvas.getByText('Main reactor')).toBeVisible();

    // all blocks of the pattern are valid.
    const invalid = await page.evaluate(() => {
        // @ts-ignore
        const { select } = window.wp.data;
        const check = (blocks: Array<{ isValid: boolean; name: string; innerBlocks: Array<any> }>): string[] =>
            blocks.flatMap((block) => (block.isValid ? [] : [block.name]).concat(check(block.innerBlocks)));
        return check(select('core/block-editor').getBlocks());
    });
    expect(invalid).toEqual([]);

    // the fields for the panel "Attributes" (WordPress 6.9 and later).
    const fields = await page.evaluate(() => {
        // @ts-ignore
        const source = window.wp.blocks.getBlockBindingsSource('starship-console/site-status');
        return source.getFieldsList ? source.getFieldsList({}).map((field: { label: string }) => field.label) : [];
    });
    expect(fields).toContain('WordPress version');
    expect(fields).toHaveLength(14);
    expect(warnings).toEqual([]);
});
