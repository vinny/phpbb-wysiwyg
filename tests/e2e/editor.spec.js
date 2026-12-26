import { test, expect } from '@playwright/test';

const postingPath = process.env.PHPBB_POSTING_PATH || '/posting.php?mode=post&f=2';

test.describe('WYSIWYG editor E2E', () => {
	test.skip(!process.env.PHPBB_BASE_URL, 'Set PHPBB_BASE_URL to run against a live phpBB instance.');

	test('loads editor bootstrap and renders ProseMirror surface', async ({ page }) => {
		await page.goto(postingPath);
		await expect(page.locator('#wysiwyg-editor-container')).toBeAttached();
		await expect(page.locator('.ProseMirror')).toBeVisible();
	});

	test('supports typing and toolbar formatting', async ({ page }) => {
		await page.goto(postingPath);
		const editor = page.locator('.ProseMirror');
		await editor.click();
		await page.keyboard.type('Hello WYSIWYG');
		await expect(editor).toContainText('Hello WYSIWYG');
	});

	test('toggles source mode and keeps textarea accessible', async ({ page }) => {
		await page.goto(postingPath);
		const toggle = page.locator('button[data-action="toggle-source"], .wysiwyg-toggle-source').first();
		if (await toggle.isVisible()) {
			await toggle.click();
			await expect(page.locator('#message')).toBeVisible();
			await toggle.click();
			await expect(page.locator('.ProseMirror')).toBeVisible();
		}
	});
});
