import { test, expect } from './fixtures';

// this spec gets its own WordPress with the Theme Unit Test Data, see tests/data/README.md.
test.use({ unitTestData: true });

/**
 * The widths of the browser window to check: desktop and smartphone.
 */
const WIDTHS = [1280, 375];

/**
 * Open the given pages and return all problems: wrong status, PHP messages, JavaScript errors, missing
 * frame and content which is wider than the window.
 *
 * @param page The page.
 * @param urls The URLs.
 */
// @ts-ignore
async function findProblems(page, urls: string[]): Promise<string[]> {
    const problems: string[] = [];
    let current = '';
    page.on('pageerror', (error: Error) => problems.push(`${current}: ${error.message}`));

    // no requests to other websites (images and embeds of the test data).
    const host = new URL(urls[0]).host;
    await page.route((url: URL) => url.host !== host, (route: any) => route.abort());

    for (const url of urls) {
        current = url;
        await page.setViewportSize({ width: WIDTHS[0], height: 1000 });
        const response = await page.goto(url, { waitUntil: 'domcontentloaded' });
        if (200 !== response?.status()) {
            problems.push(`${url}: status ${response?.status()}`);
            continue;
        }
        if (/<b>(Fatal error|Parse error|Warning|Notice|Deprecated)<\/b>:/.test(await response.text())) {
            problems.push(`${url}: PHP message`);
        }
        if (1 !== (await page.locator('main').count()) || !(await page.locator('.starship-frame--main').isVisible())) {
            problems.push(`${url}: frame or main content missing`);
        }
        for (const width of WIDTHS) {
            await page.setViewportSize({ width, height: 1000 });
            const wide: string = await page.evaluate(() => {
                const root = document.documentElement;
                if (root.scrollWidth <= root.clientWidth) {
                    return '';
                }
                const elements = Array.from(document.querySelectorAll('body *')).filter((el) => el.getBoundingClientRect().right > root.clientWidth + 1);
                return `${root.scrollWidth}px: ` + elements.slice(0, 4).map((el) => `${el.tagName.toLowerCase()}.${el.getAttribute('class') || ''}`).join(' | ');
            });
            if (wide) {
                problems.push(`${url}: wider than the window (${width}px), ${wide}`);
            }
        }
    }
    return problems;
}

/**
 * Return the URLs of all published entries of a post type.
 *
 * @param wp       The WordPress.
 * @param postType The post type.
 */
// @ts-ignore
async function urlsOf(wp, postType: string): Promise<string[]> {
    return JSON.parse(await wp.php(`echo wp_json_encode( array_map( 'get_permalink', get_posts( array( 'post_type' => '${postType}', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) ) ) );`));
}

// @ts-ignore
test('Posts of the Theme Unit Test Data are shown without problems', async ({ page, wp }) => {
    test.setTimeout(480_000);
    const urls = await urlsOf(wp, 'post');
    expect(urls.length).toBeGreaterThan(50);
    expect(await findProblems(page, urls)).toEqual([]);
});

// @ts-ignore
test('Pages of the Theme Unit Test Data are shown without problems', async ({ page, wp }) => {
    test.setTimeout(240_000);
    const urls = await urlsOf(wp, 'page');
    expect(urls.length).toBeGreaterThan(15);
    expect(await findProblems(page, urls)).toEqual([]);
});

// @ts-ignore
test('Lists of the Theme Unit Test Data are shown without problems', async ({ page, wp }) => {
    test.setTimeout(120_000);
    const category = await wp.php("$terms = get_terms( array( 'taxonomy' => 'category', 'orderby' => 'count', 'order' => 'DESC', 'number' => 1 ) ); echo get_term_link( $terms[0] );");
    expect(await findProblems(page, [`${wp.url}/`, `${wp.url}/?paged=2`, category, `${wp.url}/?s=test`, `${wp.url}/?s=nothing-to-find-here`])).toEqual([]);
});
