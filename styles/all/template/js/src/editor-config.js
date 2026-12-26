// Parse data-* configuration from the #wysiwyg-editor-container bootstrap element
export function parseEditorConfig(container) {
	if (!container) {
		return null;
	}

	let translations;
	try {
		translations = JSON.parse(container.getAttribute('data-lang') || '{}');
	} catch {
		translations = {};
	}

	let customBbcodes;
	try {
		customBbcodes = JSON.parse(container.getAttribute('data-custom-bbcodes') || '[]');
	} catch {
		customBbcodes = [];
	}

	return {
		translations,
		customBbcodes,
		htmlToBbcodeUrl: container.getAttribute('data-html-to-bbcode-url') || '',
		bbcodeToHtmlUrl: container.getAttribute('data-bbcode-to-html-url') || '',
		allowToggle: container.getAttribute('data-toggle-enabled') === '1',
		minChars: Number.parseInt(container.getAttribute('data-min-chars') || '1', 10),
		maxChars: Number.parseInt(container.getAttribute('data-max-chars') || '0', 10),
	};
}
