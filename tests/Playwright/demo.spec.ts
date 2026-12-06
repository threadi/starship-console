import { test, expect, openSettingsTab } from './fixtures';

// @ts-ignore
test.beforeAll(async ({ wp }) => {
    await wp.removeDemo();
});

// @ts-ignore
test.afterAll(async ({ wp }) => {
    await wp.removeDemo();
});

// @ts-ignore
test('Demo content can be installed and removed, the previous state comes back', async ({ page, wp }) => {
    // the state before: the latest posts on the front page, and an own page.
    await wp.setOptions({ show_on_front: 'posts', page_for_posts: null });
    await wp.php("wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Own page' ) );");

    // install via the settings page.
    await page.goto(wp.adminUrl('themes.php?page=starship-console'));
    await openSettingsTab(page, 'Demo content');
    await page.getByRole('link', { name: 'Install demo content' }).click();
    await Promise.all([page.waitForURL(/starship_console_demo=installed/), page.getByRole('button', { name: 'Yes, install' }).click()]);
    await expect(page.locator('.notice-success')).toContainText('The demo content has been installed.');

    // the website shows the demo content.
    await page.goto(`${wp.url}/`);
    await expect(page.locator('h1')).toHaveText('Bridge');
    await page.goto(`${wp.url}/log/`);
    await expect(page.locator('main, .wp-site-blocks').first()).toContainText('Log, stardate 47634.4');

    // remove via the settings page.
    await page.goto(wp.adminUrl('themes.php?page=starship-console'));
    await openSettingsTab(page, 'Demo content');
    await page.getByRole('link', { name: 'Remove and restore previous state' }).click();
    await Promise.all([page.waitForURL(/starship_console_demo=removed/), page.getByRole('button', { name: 'Yes, remove' }).click()]);
    await expect(page.locator('.notice-success')).toContainText('previous state restored');

    // the previous state: front page with posts, own page still there, demo pages gone.
    expect(await wp.php("echo get_option( 'show_on_front' );")).toBe('posts');
    expect(await wp.php("echo get_option( 'page_for_posts', 'missing' );")).toBe('missing');
    expect(await wp.php("echo get_page_by_path( 'own-page' ) ? 'yes' : 'no';")).toBe('yes');
    const response = await page.goto(`${wp.url}/engineering/`);
    expect(response?.status()).toBe(404);
});
