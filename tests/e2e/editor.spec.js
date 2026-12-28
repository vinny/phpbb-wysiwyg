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

	test('inserts smiley and unicode emoji and survives preview', async () => {
		await page.goto(postingPath);
		await page.locator('#subject').fill('Smiley Emoji Preview Test');

		const editor = page.locator('.ProseMirror');
		await editor.click();
		await page.keyboard.type('Hi 😀 ');

		const smileyLink = page.locator('#smiley-box a').first();
		if (await smileyLink.isVisible()) {
			await smileyLink.click();
		}

		await page.waitForTimeout(1100);
		await page.locator('input[name="preview"]').click();
		await page.waitForLoadState('load');

		await expect(page.locator('#preview')).toBeVisible();
		await expect(page.locator('#preview')).toContainText('Hi');
		// phpBB's s9e Emoji plugin renders Unicode emoji as <img class="emoji" alt="😀">
		const previewHtml = await page.locator('#preview').innerHTML();
		expect(previewHtml).toContain('😀');
		await expect(page.locator('.ProseMirror')).toContainText('Hi');
		const editorHtml = await page.locator('.ProseMirror').innerHTML();
		expect(editorHtml).toContain('😀');
	});

	test('uploads an attachment and places it inline in the editor', async () => {
		test.setTimeout(60_000);
		await page.goto(postingPath);
		const fileInput = page.locator('#file-list-container input[type="file"], input[name="fileupload"]').first();
		if (await fileInput.count() === 0) {
			test.skip(true, 'Attachments are not available on this board.');
		}

		await fileInput.waitFor({ state: 'attached', timeout: 15_000 });
		await fileInput.setInputFiles({
			name: 'e2e-note.txt',
			mimeType: 'text/plain',
			buffer: Buffer.from('Attachment content from Playwright'),
		});

		const inlineBtn = page.locator('.file-inline-bbcode, input[name^="add_the_file"]').first();
		await expect(inlineBtn).toBeVisible({ timeout: 15_000 });
		await inlineBtn.click();

		await expect(page.locator('.ProseMirror')).toContainText('e2e-note.txt', { timeout: 15_000 });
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

	test('loads Quick Reply editor on topic view when enabled', async () => {
		const target = createdTopicUrl || '/viewtopic.php?t=1';
		await page.goto(target);
		const qrForm = page.locator('#qr_postform');
		if (await qrForm.count() === 0) {
			test.skip(true, 'Quick Reply is disabled on this forum.');
		}
		await expect(qrForm.locator('.ProseMirror')).toBeVisible();
	});

	test('loads existing post content when editing', async () => {
		test.skip(!createdTopicUrl, 'Requires topic created in previous test.');
		await page.goto(createdTopicUrl);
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

	test('loads WYSIWYG editor in ACP contact settings', async () => {
		if (!username || !password) {
			test.skip(true, 'ACP login requires credentials.');
		}
		await page.goto('/');
		const acpLink = page.locator('a[href*="adm/index.php"]').first();
		if (await acpLink.count() === 0) {
			test.skip(true, 'User does not have ACP access.');
		}
		await acpLink.click();
		await page.waitForLoadState('load');

		// Re-authenticate into ACP if prompted
		const acpPassword = page.locator('#login input[type="password"]').first();
		if (await acpPassword.isVisible()) {
			await acpPassword.fill(password);
			await page.waitForTimeout(1100);
			await page.locator('#login input[name="login"]').click();
			await page.waitForLoadState('load');
		}

		const currentUrl = new URL(page.url());
		const sid = currentUrl.searchParams.get('sid') || '';
		await page.goto(`/adm/index.php?i=acp_contact&mode=contact${sid ? `&sid=${encodeURIComponent(sid)}` : ''}`);
		await expect(page.locator('.ProseMirror')).toBeVisible({ timeout: 10_000 });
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
