<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

namespace vinny\wysiwyg\tests\security;

require_once __DIR__ . '/../text_formatter/converter_test.php';

use vinny\wysiwyg\text_formatter\opaque_bbcode_codec;
use vinny\wysiwyg\text_formatter\converter;
use vinny\wysiwyg\tests\text_formatter\DummyDB;
use vinny\wysiwyg\tests\text_formatter\StubParser;
use vinny\wysiwyg\tests\text_formatter\StubRenderer;
use vinny\wysiwyg\tests\text_formatter\DummyLanguage;

class security_test extends \phpbb_test_case
{
	protected $codec;
	protected $converter;
	protected $parser;

	protected function setUp(): void
	{
		parent::setUp();

		$this->codec = new opaque_bbcode_codec();
		$this->parser = new StubParser();
		$this->converter = new converter(
			new DummyDB(),
			[],
			'./',
			$this->parser,
			new DummyLanguage(),
			'',
			'',
			null,
			$this->codec,
			null,
			new StubRenderer()
		);
	}

	public function xss_payload_provider()
	{
		return [
			'script_tag' => ['<p>Ok</p><script>alert(1)</script>', ['<script', 'alert(1)']],
			'img_onerror' => ['<img src="https://example.com/x.png" onerror="alert(1)">', ['onerror']],
			'svg_onload' => ['<svg onload="alert(1)"><circle /></svg>', ['<svg', 'onload']],
			'iframe_js' => ['<iframe src="javascript:alert(1)"></iframe>', ['<iframe', 'javascript:']],
			'srcdoc' => ['<div srcdoc="<script>alert(1)</script>">Safe</div>', ['srcdoc', '<script']],
			'style_tag' => ['<style>body{display:none}</style><p>Safe</p>', ['<style']],
			'form_tag' => ['<form action="https://evil.test"><input></form><p>Safe</p>', ['<form']],
			'object_embed' => ['<object data="x"></object><embed src="y"><p>Safe</p>', ['<object', '<embed']],
			'math_tag' => ['<math><mi>x</mi></math><p>Safe</p>', ['<math']],
			'js_href' => ['<a href="javascript:alert(1)">Click</a>', ['javascript:alert']],
			'vbscript_href' => ['<a href="vbscript:msgbox(1)">Click</a>', ['vbscript:msgbox']],
			'data_href' => ['<a href="data:text/html,<script>alert(1)</script>">Click</a>', ['data:text/html']],
			'blob_href' => ['<a href="blob:https://example.com/1234">Blob</a>', ['blob:']],
			'ftp_href' => ['<a href="ftp://example.com/file">FTP</a>', ['ftp://']],
			'poster_js' => ['<video poster="javascript:alert(1)"></video>', ['javascript:alert']],
			'srcset_js' => ['<img src="https://example.com/ok.png" srcset="javascript:alert(1) 1x, https://example.com/ok2.png 2x">', ['javascript:alert']],
			'css_expression' => ['<span style="width: expression(alert(1))">X</span>', ['expression(']],
			'css_url_js' => ['<span style="background: url(javascript:alert(1))">X</span>', ['javascript:']],
		];
	}

	/**
	* @dataProvider xss_payload_provider
	*/
	public function test_sanitizeRenderedHtml_blocks_xss($payload, array $forbidden)
	{
		$clean = $this->codec->sanitizeRenderedHtml($payload);
		foreach ($forbidden as $needle)
		{
			$this->assertStringNotContainsString($needle, $clean);
		}
	}

	public function test_sanitizeRenderedHtml_neutralizes_obfuscated_schemes()
	{
		$dirty = '<a href="java&#x09;script:alert(1)">Bad</a><a href="&#106;avascript:alert(2)">Bad2</a><a href="/safe">Good</a>';
		$clean = $this->codec->sanitizeRenderedHtml($dirty);
		$this->assertStringNotContainsString('alert(1)', $clean);
		$this->assertStringNotContainsString('alert(2)', $clean);
		$this->assertStringContainsString('href="/safe"', $clean);
	}

	public function test_sanitizeRenderedHtml_restores_libxml_state()
	{
		$original = libxml_use_internal_errors(false);
		try
		{
			$this->codec->sanitizeRenderedHtml('<p><b>unclosed');
			$this->assertFalse(libxml_use_internal_errors());
		}
		finally
		{
			libxml_use_internal_errors($original);
		}
	}

	public function test_decodePayload_rejects_tampered_and_invalid_envelopes()
	{
		$this->assertNull($this->codec->decodePayload(''));
		$this->assertNull($this->codec->decodePayload('!!!not-base64!!!'));
		$this->assertNull($this->codec->decodePayload(base64_encode('not-json')));
		$this->assertNull($this->codec->decodePayload(base64_encode(json_encode(['version' => 999, 'kind' => opaque_bbcode_codec::KIND, 'source' => 'x', 'displayName' => 'x']))));
		$this->assertNull($this->codec->decodePayload(base64_encode(json_encode(['version' => 1, 'kind' => 'wrong_kind', 'source' => 'x', 'displayName' => 'x']))));
	}

	public function test_encodePayload_rejects_oversized_source()
	{
		$this->expectException(\InvalidArgumentException::class);
		$this->codec->encodePayload([
			'version' => opaque_bbcode_codec::SCHEMA_VERSION,
			'kind' => opaque_bbcode_codec::KIND,
			'source' => str_repeat('a', opaque_bbcode_codec::MAX_SOURCE_LENGTH + 1),
			'displayName' => 'test',
		]);
	}

	public function test_xml_xxe_payloads_rejected_by_converter()
	{
		$xxe = '<r><!DOCTYPE root [<!ENTITY secret SYSTEM "file:///etc/passwd">]>&secret;</r>';
		$this->parser->lastTextParsed = '';
		$this->parser->xmlToReturn = '<t>safe</t>';
		$this->converter->toHtml($xxe);
		$this->assertEquals($xxe, $this->parser->lastTextParsed);
	}
}
