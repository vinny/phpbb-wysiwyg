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
	let createdTopicUrl = '';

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

	test('toggles source mode repeatedly and preserves typed content', async () => {
		await page.goto(postingPath);
		const editor = page.locator('.ProseMirror');
		const toggle = page.locator('.wysiwyg-btn.btn-toggleSource');

		await editor.click();
		await page.keyboard.type('Roundtrip Toggle Text');

		await expect(toggle).toBeVisible();
		await toggle.click();
		await expect(page.locator('#message')).toBeVisible();
		await expect(page.locator('#message')).toHaveValue(/Roundtrip Toggle Text/);

		await toggle.click();
		await expect(editor).toBeVisible();
		await expect(editor).toContainText('Roundtrip Toggle Text');
	});

	test('creates and submits a real topic via WYSIWYG editor', async () => {
		await page.goto(postingPath);
		await page.locator('#subject').fill('Playwright E2E Topic');

		const editor = page.locator('.ProseMirror');
		await editor.click();
		await page.keyboard.type('Submitted from Playwright E2E');

		await page.waitForTimeout(1100);
		await page.locator('input[name="post"]').click();
		await page.waitForLoadState('load');

		const viewLink = page.locator('a[href*="viewtopic.php"]').first();
		if (await viewLink.isVisible()) {
			createdTopicUrl = await viewLink.getAttribute('href') || '';
			await viewLink.click();
			await page.waitForLoadState('load');
		}
		await expect(page.locator('.content').first()).toContainText('Submitted from Playwright E2E', { timeout: 15_000 });
	});

	test('loads existing post content when editing', async () => {
		test.skip(!createdTopicUrl, 'Requires topic created in previous test.');
		const editLink = page.locator('a[href*="posting.php"][href*="mode=edit"]').first();
		await expect(editLink).toBeVisible();
		await editLink.click();
		await page.waitForLoadState('load');

		await expect(page.locator('.ProseMirror')).toBeVisible();
		await expect(page.locator('.ProseMirror')).toContainText('Submitted from Playwright E2E');
	});

	test('loads WYSIWYG editor in UCP signature and PM compose', async () => {
		await page.goto('/ucp.php?i=ucp_profile&mode=signature');
		await expect(page.locator('.ProseMirror')).toBeVisible();

		await page.goto('/ucp.php?i=pm&mode=compose');
		await expect(page.locator('.ProseMirror')).toBeVisible();
	});

	test('preserves editor content when AJAX conversion fails', async () => {
		await page.route('**/wysiwyg/html-to-bbcode*', route => route.fulfill({
			status: 500,
			contentType: 'application/json',
			body: JSON.stringify({ error: 'Simulated server error' }),
		}));

		try {
			await page.goto(postingPath);
			const editor = page.locator('.ProseMirror');
			await editor.click();
			await page.keyboard.type('Do not lose this text');

			const toggle = page.locator('.wysiwyg-btn.btn-toggleSource');
			await toggle.click();
			await page.waitForTimeout(500);

			// Content must still be intact in either the visual editor or the textarea
			const bodyText = await page.locator('#message, .ProseMirror').evaluateAll(els =>
				els.map(el => (el.tagName === 'TEXTAREA' ? el.value : el.textContent)).join('\n')
			);
			expect(bodyText).toContain('Do not lose this text');
		} finally {
			await page.unroute('**/wysiwyg/html-to-bbcode*');
		}
	});
});
