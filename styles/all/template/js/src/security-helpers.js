const ALLOWED_URL_SCHEMES = /^(?:https?|mailto):/i;
const URL_ATTRS = ['href', 'src', 'action', 'formaction', 'xlink:href', 'poster'];

// Check whether a URL uses an allowed relative path or scheme (allowlist: http, https, mailto)
export function isAllowedUrl(url) {
	if (!url || typeof url !== 'string') return false;
	const trimmed = url.trim();
	if (!trimmed) return false;
	const isRelative = trimmed.startsWith('/') || trimmed.startsWith('#') || trimmed.startsWith('?') || trimmed.startsWith('./') || trimmed.startsWith('../');
	if (isRelative) return true;
	const normalized = Array.from(trimmed).filter(ch => ch.charCodeAt(0) > 32).join('');
	if (/^[a-z][a-z0-9+.-]*:/i.test(normalized)) {
		return ALLOWED_URL_SCHEMES.test(normalized);
	}
	return false;
}

// Safe URL sanitization using an allowlist (relative, http, https, mailto)
export function sanitizeUrl(url) {
	if (!url || typeof url !== 'string') return '';
	const trimmed = url.trim();
	if (!trimmed) return '';
	if (isAllowedUrl(trimmed)) {
		return trimmed;
	}
	const normalized = Array.from(trimmed).filter(ch => ch.charCodeAt(0) > 32).join('');
	if (/^[a-z][a-z0-9+.-]*:/i.test(normalized)) {
		return '';
	}
	return `https://${trimmed}`;
}

// Filter unsafe URL candidates from a srcset attribute value
function sanitizeSrcset(srcset) {
	if (!srcset || typeof srcset !== 'string') return '';
	return srcset
		.split(',')
		.map(entry => entry.trim())
		.filter(Boolean)
		.filter(entry => {
			const urlPart = entry.split(/\s+/)[0];
			return isAllowedUrl(urlPart);
		})
		.join(', ');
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
				} else if (name === 'srcset') {
					const cleanSrcset = sanitizeSrcset(val);
					if (cleanSrcset) {
						el.setAttribute(attr.name, cleanSrcset);
					} else {
						el.removeAttribute(attr.name);
					}
				} else if (URL_ATTRS.includes(name)) {
					if (!val) return;
					const normalized = Array.from(val).filter(ch => ch.charCodeAt(0) > 32).join('');
					const hasScheme = /^[a-z][a-z0-9+.-]*:/i.test(normalized);
					if (hasScheme && !isAllowedUrl(val)) {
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
