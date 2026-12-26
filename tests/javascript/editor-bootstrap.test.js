import { describe, it, expect, beforeEach } from 'vitest';

function parseEditorConfig() {
	const container = document.getElementById('wysiwyg-editor-container');
	if (!container) {
		return null;
	}
	let translations = {};
	try {
		translations = JSON.parse(container.getAttribute('data-lang') || '{}');
	} catch {
		translations = {};
	}
	let customBbcodes = [];
	try {
		customBbcodes = JSON.parse(container.getAttribute('data-custom-bbcodes') || '[]');
	} catch {
		customBbcodes = [];
	}
	return {
		translations,
		customBbcodes,
		allowToggle: container.getAttribute('data-toggle-enabled') === '1',
		minChars: Number.parseInt(container.getAttribute('data-min-chars') || '1', 10),
		maxChars: Number.parseInt(container.getAttribute('data-max-chars') || '0', 10),
		htmlToBbcodeUrl: container.getAttribute('data-html-to-bbcode-url') || '',
		bbcodeToHtmlUrl: container.getAttribute('data-bbcode-to-html-url') || '',
	};
}

describe('editor bootstrap DOM parsing', () => {
	beforeEach(() => {
		document.body.innerHTML = '';
	});

	it('returns null when bootstrap container is absent (graceful fallback)', () => {
		expect(parseEditorConfig()).toBeNull();
	});

	it('parses valid data-* attributes including lang and custom BBCodes', () => {
		document.body.innerHTML = `
			<div id="wysiwyg-editor-container"
				data-toggle-enabled="1"
				data-min-chars="5"
				data-max-chars="60000"
				data-lang='{"WYSIWYG_BOLD":"Bold"}'
				data-custom-bbcodes='[{"tag":"note","tier":1}]'
				data-html-to-bbcode-url="/app.php/wysiwyg/html-to-bbcode"
				data-bbcode-to-html-url="/app.php/wysiwyg/bbcode-to-html">
			</div>
		`;
		const cfg = parseEditorConfig();
		expect(cfg.translations).toEqual({ WYSIWYG_BOLD: 'Bold' });
		expect(cfg.customBbcodes).toEqual([{ tag: 'note', tier: 1 }]);
		expect(cfg.allowToggle).toBe(true);
		expect(cfg.minChars).toBe(5);
		expect(cfg.maxChars).toBe(60000);
	});

	it('handles malformed JSON attributes without throwing', () => {
		document.body.innerHTML = `
			<div id="wysiwyg-editor-container"
				data-toggle-enabled="0"
				data-lang="{broken"
				data-custom-bbcodes="[broken">
			</div>
		`;
		const cfg = parseEditorConfig();
		expect(cfg.translations).toEqual({});
		expect(cfg.customBbcodes).toEqual([]);
		expect(cfg.allowToggle).toBe(false);
	});
});
