import { describe, it, expect } from 'vitest';
import { isAllowedUrl, sanitizeUrl, sanitizePreviewHtml, quoteBBCodeAttr } from '../../styles/all/template/js/src/security-helpers.js';

describe('isAllowedUrl', () => {
	it('allows relative paths and http/https/mailto schemes', () => {
		expect(isAllowedUrl('https://example.com')).toBe(true);
		expect(isAllowedUrl('http://example.com/path?a=1')).toBe(true);
		expect(isAllowedUrl('mailto:user@example.com')).toBe(true);
		expect(isAllowedUrl('/viewtopic.php?t=1')).toBe(true);
		expect(isAllowedUrl('#section')).toBe(true);
		expect(isAllowedUrl('./file.png')).toBe(true);
		expect(isAllowedUrl('../file.png')).toBe(true);
	});

	it('rejects disallowed schemes including ftp, blob, data, vbscript, javascript', () => {
		expect(isAllowedUrl('javascript:alert(1)')).toBe(false);
		expect(isAllowedUrl('java\tscript:alert(1)')).toBe(false);
		expect(isAllowedUrl('vbscript:msgbox(1)')).toBe(false);
		expect(isAllowedUrl('data:text/html,<script>alert(1)</script>')).toBe(false);
		expect(isAllowedUrl('blob:https://example.com/uuid')).toBe(false);
		expect(isAllowedUrl('ftp://example.com/file.zip')).toBe(false);
	});
});

describe('sanitizeUrl', () => {
	it('returns empty string for falsy or dangerous schemes', () => {
		expect(sanitizeUrl('')).toBe('');
		expect(sanitizeUrl(null)).toBe('');
		expect(sanitizeUrl('javascript:alert(1)')).toBe('');
		expect(sanitizeUrl('  JaVaScRiPt:alert(1)')).toBe('');
		expect(sanitizeUrl('vbscript:msgbox(1)')).toBe('');
		expect(sanitizeUrl('data:text/html,<script>alert(1)</script>')).toBe('');
		expect(sanitizeUrl('blob:https://example.com/id')).toBe('');
		expect(sanitizeUrl('ftp://example.com/file')).toBe('');
	});

	it('allows safe absolute and relative URLs including unicode paths', () => {
		expect(sanitizeUrl('https://example.com')).toBe('https://example.com');
		expect(sanitizeUrl('http://example.com/path')).toBe('http://example.com/path');
		expect(sanitizeUrl('https://example.com/olá%20mundo')).toBe('https://example.com/olá%20mundo');
		expect(sanitizeUrl('mailto:user@example.com')).toBe('mailto:user@example.com');
		expect(sanitizeUrl('/viewtopic.php?t=1')).toBe('/viewtopic.php?t=1');
		expect(sanitizeUrl('#section')).toBe('#section');
	});

	it('prefixes bare hostnames with https://', () => {
		expect(sanitizeUrl('example.com/page')).toBe('https://example.com/page');
	});
});

describe('sanitizePreviewHtml', () => {
	it('returns empty string for invalid inputs', () => {
		expect(sanitizePreviewHtml('')).toBe('');
		expect(sanitizePreviewHtml(null)).toBe('');
		expect(sanitizePreviewHtml(123)).toBe('');
	});

	it('strips blocked tags completely', () => {
		const dirty = '<p>Safe</p><script>alert(1)</script><style>body{}</style><iframe src="https://evil.test"></iframe><svg onload="alert(1)"></svg><form></form>';
		const clean = sanitizePreviewHtml(dirty);
		expect(clean).toContain('<p>Safe</p>');
		expect(clean).not.toContain('<script');
		expect(clean).not.toContain('<style');
		expect(clean).not.toContain('<iframe');
		expect(clean).not.toContain('<svg');
		expect(clean).not.toContain('<form');
	});

	it('removes inline event handlers and srcdoc attributes', () => {
		const dirty = '<img src="https://example.com/a.png" onerror="alert(1)" onclick="alert(2)" srcdoc="<p>x</p>">';
		const clean = sanitizePreviewHtml(dirty);
		expect(clean).not.toContain('onerror');
		expect(clean).not.toContain('onclick');
		expect(clean).not.toContain('srcdoc');
		expect(clean).toContain('src="https://example.com/a.png"');
	});

	it('neutralizes dangerous URL schemes including control-character obfuscation, blob, ftp, poster, and srcset', () => {
		const dirty = '<a href="java\tscript:alert(1)">Bad</a><a href="data:text/html,hi">Data</a><a href="blob:https://x.test/1">Blob</a><a href="ftp://x.test/a">FTP</a><video poster="javascript:alert(1)"></video><img src="https://example.com/a.png" srcset="javascript:alert(1) 1x, https://example.com/b.png 2x"><a href="/safe">Safe</a>';
		const clean = sanitizePreviewHtml(dirty);
		expect(clean).toContain('href="#"');
		expect(clean).not.toContain('script:alert');
		expect(clean).not.toContain('data:text/html');
		expect(clean).not.toContain('blob:');
		expect(clean).not.toContain('ftp://');
		expect(clean).toContain('poster="#"');
		expect(clean).toContain('srcset="https://example.com/b.png 2x"');
		expect(clean).toContain('href="/safe"');
	});

	it('removes dangerous CSS style attributes', () => {
		const dirty = '<span style="background: url(javascript:alert(1))">X</span><span style="color: red">Y</span>';
		const clean = sanitizePreviewHtml(dirty);
		expect(clean).not.toContain('javascript:');
		expect(clean).toContain('style="color: red"');
	});
});

describe('quoteBBCodeAttr', () => {
	it('leaves simple tokens unquoted when forceQuote is false', () => {
		expect(quoteBBCodeAttr('center')).toBe('center');
		expect(quoteBBCodeAttr('123')).toBe('123');
	});

	it('quotes and escapes values with special characters or forceQuote', () => {
		expect(quoteBBCodeAttr('Hello World')).toBe('"Hello World"');
		expect(quoteBBCodeAttr('He said "hi"')).toBe('"He said \\"hi\\""');
		expect(quoteBBCodeAttr('a\\b')).toBe('"a\\\\b"');
		expect(quoteBBCodeAttr('simple', true)).toBe('"simple"');
	});
});
