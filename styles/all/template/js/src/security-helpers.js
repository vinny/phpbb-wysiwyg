// Safe URL sanitization protecting against XSS (javascript:, data:, vbscript:)
export function sanitizeUrl(url) {
	if (!url) return '';
	const trimmed = url.trim();
	if (/^(javascript|vbscript|data):/i.test(trimmed)) {
		return '';
	}
	if (!/^(https?:\/\/|mailto:|ftp:\/\/|\/|#)/i.test(trimmed)) {
		return `https://${trimmed}`;
	}
	return trimmed;
}

// Defense-in-depth client-side HTML sanitizer for live rendered custom BBCode previews
export function sanitizePreviewHtml(html) {
	if (!html || typeof html !== 'string') return '';
	try {
		const parsed = new window.DOMParser().parseFromString(html, 'text/html');
		const blocked = parsed.body.querySelectorAll('script, style, iframe, object, embed, applet, base, meta, link, form, svg, math');
		blocked.forEach(el => el.remove());

		parsed.body.querySelectorAll('*').forEach(el => {
			Array.from(el.attributes).forEach(attr => {
				const name = attr.name.toLowerCase();
				const val = attr.value.trim();
				if (name.startsWith('on') || name === 'srcdoc') {
					el.removeAttribute(attr.name);
				} else if (['href', 'src', 'action', 'formaction', 'xlink:href', 'poster'].includes(name)) {
					if (!val) return;
					const isRelative = val.startsWith('/') || val.startsWith('#') || val.startsWith('?') || val.startsWith('./') || val.startsWith('../');
					const isSafeScheme = /^(?:https?|mailto):/i.test(val);
					const normalized = Array.from(val).filter(ch => ch.charCodeAt(0) > 32).join('');
					const hasScheme = /^[a-z][a-z0-9+.-]*:/i.test(normalized);
					if (!isRelative && hasScheme && !isSafeScheme) {
						el.setAttribute(attr.name, '#');
					}
				} else if (name === 'style') {
					const styleCompact = val.toLowerCase().replace(/\s+/g, '');
					if (
						styleCompact.includes('expression(') ||
						styleCompact.includes('javascript:') ||
						styleCompact.includes('vbscript:') ||
						styleCompact.includes('url(javascript:') ||
						styleCompact.includes('url("javascript:') ||
						styleCompact.includes("url('javascript:") ||
						styleCompact.includes('url(vbscript:') ||
						styleCompact.includes('url("vbscript:') ||
						styleCompact.includes("url('vbscript:") ||
						styleCompact.includes('url(data:') ||
						styleCompact.includes('url("data:') ||
						styleCompact.includes("url('data:")
					) {
						el.removeAttribute(attr.name);
					}
				}
			});
		});
		return parsed.body.innerHTML;
	} catch {
		return '';
	}
}

// Quote BBCode attribute value when required by s9e\TextFormatter
export function quoteBBCodeAttr(value, forceQuote = false) {
	const str = String(value);
	if (forceQuote || /[\s\]="'\\]/.test(str)) {
		return `"${str.replace(/\\/g, '\\\\').replace(/"/g, '\\"')}"`;
	}
	return str;
}
