import { describe, it, expect, beforeEach } from 'vitest';
import { parseEditorConfig } from '../../styles/all/template/js/src/editor-config.js';

describe('editor bootstrap DOM parsing', () => {
	beforeEach(() => {
		document.body.innerHTML = '';
	});

	it('returns null when bootstrap container is absent (graceful fallback)', () => {
		expect(parseEditorConfig(document.getElementById('wysiwyg-editor-container'))).toBeNull();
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
		const cfg = parseEditorConfig(document.getElementById('wysiwyg-editor-container'));
		expect(cfg.translations).toEqual({ WYSIWYG_BOLD: 'Bold' });
		expect(cfg.customBbcodes).toEqual([{ tag: 'note', tier: 1 }]);
		expect(cfg.allowToggle).toBe(true);
		expect(cfg.minChars).toBe(5);
		expect(cfg.maxChars).toBe(60000);
		expect(cfg.htmlToBbcodeUrl).toBe('/app.php/wysiwyg/html-to-bbcode');
		expect(cfg.bbcodeToHtmlUrl).toBe('/app.php/wysiwyg/bbcode-to-html');
	});

	it('handles malformed JSON attributes without throwing', () => {
		document.body.innerHTML = `
			<div id="wysiwyg-editor-container"
				data-toggle-enabled="0"
				data-lang="{broken"
				data-custom-bbcodes="[broken">
			</div>
		`;
		const cfg = parseEditorConfig(document.getElementById('wysiwyg-editor-container'));
		expect(cfg.translations).toEqual({});
		expect(cfg.customBbcodes).toEqual([]);
		expect(cfg.allowToggle).toBe(false);
	});
});
