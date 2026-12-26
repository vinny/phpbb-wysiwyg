import { test, expect } from '@playwright/test';

const postingPath = process.env.PHPBB_POSTING_PATH || '/posting.php?mode=post&f=2';
const username = process.env.PHPBB_USERNAME || '';
const password = process.env.PHPBB_PASSWORD || '';

async function loginIfConfigured(page) {
	if (!username || !password) {
		return;
	}
	await page.goto('/ucp.php?mode=login');
	await page.locator('#login input[name="username"]').fill(username);
	await page.locator('#login input[name="password"]').fill(password);
	// Give phpBB's form_token check at least 1s so rapid submissions are never rejected
	await page.waitForTimeout(1100);
	await page.locator('#login input[name="login"]').click();
	await page.waitForLoadState('load');

	// If phpBB appended ?sid=... on the login confirmation page, carry it into /
	const currentUrl = new URL(page.url());
	const sid = currentUrl.searchParams.get('sid');
	await page.goto(sid ? `/?sid=${encodeURIComponent(sid)}` : '/');
	await expect(page.locator('#username_logged_in, a[href*="mode=logout"]').first()).toBeVisible({ timeout: 15_000 });
}

test.describe.serial('WYSIWYG editor E2E', () => {
	test.skip(!process.env.PHPBB_BASE_URL, 'Set PHPBB_BASE_URL to run against a live phpBB instance.');

	/** @type {import('@playwright/test').BrowserContext} */
	let context;
	/** @type {import('@playwright/test').Page} */
	let page;

	test.beforeAll(async ({ browser }) => {
		context = await browser.newContext();
		page = await context.newPage();
		await loginIfConfigured(page);
	});

	test.afterAll(async () => {
		await context?.close();
	});

	test('loads editor bootstrap and renders ProseMirror surface', async () => {
		await page.goto(postingPath);
		await expect(page.locator('#wysiwyg-editor-container')).toBeAttached();
		await expect(page.locator('.ProseMirror')).toBeVisible();
	});

	test('supports typing inside editor surface', async () => {
		await page.goto(postingPath);
		const editor = page.locator('.ProseMirror');
		await editor.click();
		await page.keyboard.type('Hello WYSIWYG');
		await expect(editor).toContainText('Hello WYSIWYG');
	});

	test('toggles source mode and keeps textarea accessible', async () => {
		await page.goto(postingPath);
		const toggle = page.locator('.wysiwyg-btn.btn-toggleSource');
		await expect(toggle).toBeVisible();
		await toggle.click();
		await expect(page.locator('#message')).toBeVisible();
		await toggle.click();
		await expect(page.locator('.ProseMirror')).toBeVisible();
	});
});
