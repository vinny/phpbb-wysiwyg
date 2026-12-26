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
	await Promise.all([
		page.waitForURL(url => !url.pathname.endsWith('ucp.php') || !url.search.includes('mode=login'), { timeout: 15_000 }),
		page.locator('#login input[name="login"]').click(),
	]);
	await expect(page.locator('#username_logged_in, a[href*="mode=logout"]').first()).toBeVisible({ timeout: 15_000 });
}

test.describe('WYSIWYG editor E2E', () => {
	test.skip(!process.env.PHPBB_BASE_URL, 'Set PHPBB_BASE_URL to run against a live phpBB instance.');

	test.beforeEach(async ({ page }) => {
		await loginIfConfigured(page);
	});

	test('loads editor bootstrap and renders ProseMirror surface', async ({ page }) => {
		await page.goto(postingPath);
		await expect(page.locator('#wysiwyg-editor-container')).toBeAttached();
		await expect(page.locator('.ProseMirror')).toBeVisible();
	});

	test('supports typing inside editor surface', async ({ page }) => {
		await page.goto(postingPath);
		const editor = page.locator('.ProseMirror');
		await editor.click();
		await page.keyboard.type('Hello WYSIWYG');
		await expect(editor).toContainText('Hello WYSIWYG');
	});

	test('toggles source mode and keeps textarea accessible', async ({ page }) => {
		await page.goto(postingPath);
		const toggle = page.locator('.wysiwyg-btn.btn-toggleSource');
		await expect(toggle).toBeVisible();
		await toggle.click();
		await expect(page.locator('#message')).toBeVisible();
		await toggle.click();
		await expect(page.locator('.ProseMirror')).toBeVisible();
	});
});
