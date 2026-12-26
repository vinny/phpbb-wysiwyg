<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

namespace vinny\wysiwyg\tests\text_formatter;

class StubParser implements \phpbb\textformatter\parser_interface
{
	public $xmlToReturn = '';
	public $lastTextParsed = '';
	public function parse($text) { $this->lastTextParsed = $text; return $this->xmlToReturn; }
	public function disable_bbcode($name) {}
	public function disable_bbcodes() {}
	public function disable_censor() {}
	public function disable_magic_url() {}
	public function disable_smilies() {}
	public function enable_bbcode($name) {}
	public function enable_bbcodes() {}
	public function enable_censor() {}
	public function enable_magic_url() {}
	public function enable_smilies() {}
	public function get_errors() { return []; }
	public function set_var($name, $value) {}
	public function set_vars(array $vars) {}
}

class StubRenderer implements \phpbb\textformatter\renderer_interface
{
	public $htmlToReturn = '';
	public $lastXmlRendered = '';
	public function render($text) { $this->lastXmlRendered = $text; return $this->htmlToReturn; }
	public function set_smilies_path($path) {}
	public function get_viewcensors() { return true; }
	public function get_viewflash() { return true; }
	public function get_viewimg() { return true; }
	public function get_viewsmilies() { return true; }
	public function set_viewcensors($value) {}
	public function set_viewflash($value) {}
	public function set_viewimg($value) {}
	public function set_viewsmilies($value) {}
}

class DummyDB
{
	public function sql_query($sql, $cache_ttl = 0) { return true; }
	public function sql_fetchrow($result) { return false; }
	public function sql_freeresult($result) {}
}

class DummyLanguage
{
	protected $map = [
		'WROTE' => 'wrote',
		'CODE' => 'Code',
		'SELECT_ALL_CODE' => 'Select all',
		'WYSIWYG_SPOILER' => 'Spoiler',
	];

	public function is_set($key)
	{
		return isset($this->map[$key]);
	}

	public function lang($key)
	{
		return isset($this->map[$key]) ? $this->map[$key] : $key;
	}
}

class converter_test extends \phpbb_test_case
{
	protected $converter;
	protected $db;
	protected $config;
	protected $parser;
	protected $renderer;
	protected $language;

	public function setUp(): void
	{
		parent::setUp();

		$this->db = new DummyDB();
		$this->config = [
			'smilies_path' => 'images/smilies',
			'script_path' => '/forum'
		];
		$this->parser = new StubParser();
		$this->renderer = new StubRenderer();
		$this->language = new DummyLanguage();

		$this->converter = new \vinny\wysiwyg\text_formatter\converter(
			$this->db,
			$this->config,
			'./',
			$this->parser,
			$this->language
		);
	}

	public function test_toHtml_empty()
	{
		$this->assertEquals('', $this->converter->toHtml(''));
		$this->assertEquals('', $this->converter->toHtml(null));
	}

	public function test_toBBCode_empty()
	{
		$this->assertEquals('', $this->converter->toBBCode(''));
		$this->assertEquals('', $this->converter->toBBCode(null));
	}

	public function test_toHtml_delegation()
	{
		$bbcode = '[b]Hello[/b]';
		$xml = '<r><B>Hello</B></r>';

		$this->parser->xmlToReturn = $xml;

		$result = $this->converter->toHtml($bbcode);
		$this->assertEquals($bbcode, $this->parser->lastTextParsed);
		$this->assertEquals('<p><strong>Hello</strong></p>', $result);
	}

	public function test_toBBCode_conversions()
	{
		// Test simple tags
		$this->assertEquals('[b]Hello[/b]', $this->converter->toBBCode('<strong>Hello</strong>'));
		$this->assertEquals('[i]Hello[/i]', $this->converter->toBBCode('<em>Hello</em>'));
		$this->assertEquals('[u]Hello[/u]', $this->converter->toBBCode('<u>Hello</u>'));
		$this->assertEquals('[s]Hello[/s]', $this->converter->toBBCode('<s>Hello</s>'));

		// Test blocks
		$this->assertEquals('[quote]Hello[/quote]', $this->converter->toBBCode('<blockquote>Hello</blockquote>'));
		$this->assertEquals('[quote="Vinny" post_id=123 time=1700000000 user_id=2]Hello[/quote]', $this->converter->toBBCode('<blockquote data-author="Vinny" data-post-id="123" data-time="1700000000" data-user-id="2"><cite>Vinny wrote:</cite><div class="quote-content">Hello</div></blockquote>'));
		$this->assertEquals('[code]echo 1;[/code]', $this->converter->toBBCode('<pre><code>echo 1;</code></pre>'));

		// Test links
		$this->assertEquals('[url=https://example.com]Link[/url]', $this->converter->toBBCode('<a href="https://example.com">Link</a>'));

		// Test lists
		$this->assertEquals("[list][*]Item 1\n[*]Item 2\n[/list]", $this->converter->toBBCode('<ul data-bbcode="list"><li>Item 1</li><li>Item 2</li></ul>'));
		$this->assertEquals("[list=1][*]Item 1\n[*]Item 2\n[/list]", $this->converter->toBBCode('<ol data-bbcode="list" data-bbcode-val="1"><li>Item 1</li><li>Item 2</li></ol>'));

		// Test Spoilers
		$this->assertEquals('[spoiler]Spoiler content[/spoiler]', $this->converter->toBBCode('<details data-bbcode="spoiler"><summary>Spoiler</summary>Spoiler content</details>'));

		// Test Attachments
		$this->assertEquals('[attachment=0]file.txt[/attachment]', $this->converter->toBBCode('<div class="wysiwyg-attachment" data-bbcode="attachment" data-bbcode-val="0" data-filename="file.txt">file.txt</div>'));

		// Test Tables
		$this->assertEquals('[table][tr][td]Cell[/td][/tr][/table]', $this->converter->toBBCode('<table data-bbcode="table"><tr data-bbcode="tr"><td data-bbcode="td">Cell</td></tr></table>'));

		// Test Horizontal Rules
		$this->assertEquals('[hr]', $this->converter->toBBCode('<hr data-bbcode="hr" />'));

		// Test Highlight (<mark>)
		$this->assertEquals('[highlight]marked[/highlight]', $this->converter->toBBCode('<mark>marked</mark>'));

		// Test Table Header (<th>)
		$this->assertEquals('[table][tr][td]Head[/td][/tr][/table]', $this->converter->toBBCode('<table data-bbcode="table"><tr data-bbcode="tr"><th>Head</th></tr></table>'));

		// Test Quote escaping and numeric casts
		$this->assertEquals('[quote="A\\"B\\\\" post_id=42 time=1700000000 user_id=7]Hi[/quote]', $this->converter->toBBCode('<blockquote data-author="A&quot;B\\" data-post-id="42abc" data-time="1700000000" data-user-id="7"><cite>A</cite>Hi</blockquote>'));

		// Test unsafe URL stripping
		$this->assertEquals('click', $this->converter->toBBCode('<a href="javascript:alert(1)">click</a>'));
		$this->assertEquals('bad', $this->converter->toBBCode('<a href="https://example.com/a]b">bad</a>'));

		// Test rgb() color normalization and ignore background-color
		$this->assertEquals('[color=#ff0000]Red[/color]', $this->converter->toBBCode('<span style="color: rgb(255, 0, 0)">Red</span>'));
		$this->assertEquals('[color=#ff0000]Red[/color]', $this->converter->toBBCode('<span data-bbcode="color" data-bbcode-val="rgb(255, 0, 0)">Red</span>'));
		$this->assertEquals('Plain', $this->converter->toBBCode('<span style="background-color: rgb(255, 255, 0)">Plain</span>'));

		// Test TipTap list items wrapped in <p> do not emit double newlines
		$this->assertEquals("[list][*]Item 1\n[*]Item 2\n[/list]", $this->converter->toBBCode('<ul data-bbcode="list"><li><p>Item 1</p></li><li><p>Item 2</p></li></ul>'));

		// Test HTML formatting newlines between block tags are ignored
		$this->assertEquals("A\n\nB", $this->converter->toBBCode("<p>A</p>\n<p><br></p>\n<p>B</p>"));
		$this->assertEquals("A\n\nB", $this->converter->toBBCode("<p>A</p>\r\n<p><br></p>\r\n<p>B</p>"));
	}

	public function test_toBBCode_custom_bbcodes()
	{
		// Simple custom BBCode
		$this->assertEquals('[noguests]Hello[/noguests]', $this->converter->toBBCode('<span data-bbcode="noguests">Hello</span>'));

		// Custom BBCode with data-bbcode-val
		$this->assertEquals('[noguests=123]Hello[/noguests]', $this->converter->toBBCode('<span data-bbcode="noguests" data-bbcode-val="123">Hello</span>'));

		// Custom BBCode with primary attribute in JSON
		$this->assertEquals('[testtag=val1 foo="bar"]Hello[/testtag]', $this->converter->toBBCode('<span data-bbcode="testtag" data-bbcode-attrs="{&quot;testtag&quot;:&quot;val1&quot;,&quot;foo&quot;:&quot;bar&quot;}">Hello</span>'));

		// Custom BBCode with inner data-bbcode-content container
		$this->assertEquals('[c]code text[/c]', $this->converter->toBBCode('<code style="font-family: Monaco;" data-bbcode="c" data-custom-bbcode="true"><span data-bbcode-content="true">code text</span></code>'));
	}

	public function test_xmlToHtml_conversions()
	{
		// Test Spoilers
		$this->parser->xmlToReturn = '<r><SPOILER>Spoiler content</SPOILER></r>';
		$this->assertEquals('<details data-bbcode="spoiler"><summary>Spoiler</summary>Spoiler content</details>', $this->converter->toHtml('[spoiler]Spoiler content[/spoiler]'));

		// Test Attachments
		$this->parser->xmlToReturn = '<r><ATTACHMENT id="0">file.txt</ATTACHMENT></r>';
		$this->assertEquals('<div class="wysiwyg-attachment" data-bbcode="attachment" data-bbcode-val="0" data-filename="file.txt">file.txt</div>', $this->converter->toHtml('[attachment=0]file.txt[/attachment]'));

		// Test Tables
		$this->parser->xmlToReturn = '<r><TABLE><TR><TD>Cell</TD></TR></TABLE></r>';
		$this->assertEquals('<table data-bbcode="table"><tr data-bbcode="tr"><td data-bbcode="td">Cell</td></tr></table>', $this->converter->toHtml('[table][tr][td]Cell[/td][/tr][/table]'));

		// Test Horizontal Rules
		$this->parser->xmlToReturn = '<r><HR /></r>';
		$this->assertEquals('<hr data-bbcode="hr">', $this->converter->toHtml('[hr]'));

		// Test Align wraps inline content in <p> for TipTap TextAlign compatibility
		$this->parser->xmlToReturn = '<r><ALIGN align="center">Centered</ALIGN></r>';
		$this->assertEquals('<p style="text-align: center;" data-bbcode="align" data-bbcode-val="center">Centered</p>', $this->converter->toHtml('[align=center]Centered[/align]'));

		// Test Highlight renders as <mark>
		$this->parser->xmlToReturn = '<r><HIGHLIGHT>Marked</HIGHLIGHT></r>';
		$this->assertEquals('<p><mark data-bbcode="highlight">Marked</mark></p>', $this->converter->toHtml('[highlight]Marked[/highlight]'));

		// Test Code box does not emit inline onclick handler
		$this->parser->xmlToReturn = '<r><CODE>echo 1;</CODE></r>';
		$code_html = $this->converter->toHtml('[code]echo 1;[/code]');
		$this->assertFalse(strpos($code_html, 'onclick=') !== false);

		// Test COLOR omits data-bbcode="color" so TipTap Color mark owns updates cleanly
		$this->parser->xmlToReturn = '<r><COLOR color="rgb(255, 0, 0)">Red</COLOR></r>';
		$this->assertEquals('<p><span style="color: #ff0000">Red</span></p>', $this->converter->toHtml('[color=red]Red[/color]'));

		// Test s9e formatting newlines around LIST and before <br/> do not create extra blank paragraphs
		$this->parser->xmlToReturn = "<r><LIST>\n<LI>One</LI>\n<br/>\n<LI>Two</LI>\n</LIST>\nText\n<br/>\nNext</r>";
		$this->assertEquals('<ul data-bbcode="list"><li>One</li><li>Two</li></ul><p>Text</p><p>Next</p>', $this->converter->toHtml('list'));

		// Test blank lines emit empty <p></p> without <br> (avoids ProseMirror HardBreak doubling)
		$this->parser->xmlToReturn = "<r>First<br/>\n<br/>\nSecond</r>";
		$this->assertEquals('<p>First</p><p></p><p>Second</p>', $this->converter->toHtml('blank'));

		// Test Custom BBCode wrapped in opaque envelope
		$this->parser->xmlToReturn = '<r><C><s>[c]</s>inline code<e>[/c]</e></C></r>';
		$html = $this->converter->toHtml('[c]inline code[/c]');
		$this->assertStringContainsString('data-opaque-bbcode="true"', $html);
		$this->assertStringContainsString('data-opaque-payload=', $html);
		$this->assertStringContainsString('[c]', $html);
		// And roundtrip back to BBCode must reproduce exact source
		$this->assertEquals('[c]inline code[/c]', $this->converter->toBBCode($html));

		// Test Quotes with metadata
		$this->parser->xmlToReturn = '<r><QUOTE author="Vinny" post_id="123" time="1700000000" user_id="2"><s>[quote]</s>Quoted text<e>[/quote]</e></QUOTE></r>';
		$this->assertEquals('<blockquote data-post-id="123" data-time="1700000000" data-user-id="2" data-author="Vinny"><div><cite>Vinny wrote:</cite>Quoted text</div></blockquote>', $this->converter->toHtml('[quote="Vinny" post_id=123 time=1700000000 user_id=2]Quoted text[/quote]'));
	}

	public function test_opaque_bbcode_roundtrips()
	{
		// 1. Complex custom BBCode with attributes
		$this->parser->xmlToReturn = '<r><PAIR left="um" right="dois"><s>[pair left=um right=dois]</s>meu texto<e>[/pair]</e></PAIR></r>';
		$html = $this->converter->toHtml('[pair left=um right=dois]meu texto[/pair]');
		$this->assertStringContainsString('data-opaque-bbcode="true"', $html);
		$this->assertEquals('[pair left=um right=dois]meu texto[/pair]', $this->converter->toBBCode($html));

		// 2. Surrounding text modified while envelope stays intact (The Core Invariant)
		$modified_html = '<p>Texto inicial ' . substr($html, 3, -4) . ' texto final</p>';
		$roundtrip_bbcode = $this->converter->toBBCode($modified_html);
		$this->assertEquals('Texto inicial [pair left=um right=dois]meu texto[/pair] texto final', $roundtrip_bbcode);

		// 3. Nested custom BBCode preserved entirely inside outer envelope
		$this->parser->xmlToReturn = '<r><OUTER><s>[outer]</s><INNER><s>[inner]</s>nested content<e>[/inner]</e></INNER><e>[/outer]</e></OUTER></r>';
		$nested_html = $this->converter->toHtml('[outer][inner]nested content[/inner][/outer]');
		$this->assertEquals('[outer][inner]nested content[/inner][/outer]', $this->converter->toBBCode($nested_html));

		// 4. Custom BBCode containing special characters, quotes, and whitespace
		$this->parser->xmlToReturn = '<r><NOTE title="Special &quot;Quote&quot; &amp; &lt;brackets&gt;"><s>[note title="Special &quot;Quote&quot; &amp; &lt;brackets&gt;"]</s>   indented content   <e>[/note]</e></NOTE></r>';
		$note_html = $this->converter->toHtml('[note title="Special &quot;Quote&quot; &amp; &lt;brackets&gt;"]   indented content   [/note]');
		$this->assertEquals('[note title="Special "Quote" & <brackets>"]   indented content   [/note]', $this->converter->toBBCode($note_html));

		// 5. Corrupted envelope payload throws exception rather than silent data loss
		$caught = false;
		try
		{
			$this->converter->toBBCode('<span data-opaque-bbcode="true" data-opaque-payload="invalid-base64-content">[corrupted]</span>');
		}
		catch (\InvalidArgumentException $e)
		{
			$caught = true;
		}
		$this->assertTrue($caught, 'Corrupted envelope payload must throw InvalidArgumentException');
	}

	public function test_additional_converter_branches()
	{
		// Additional xmlToHtml tags
		$this->parser->xmlToReturn = '<r><I>em</I><U>u</U><S>s</S><SIZE size="150">big</SIZE><URL url="https://example.com">link</URL><IMG src="https://example.com/a.png"/></r>';
		$html = $this->converter->toHtml('x');
		$this->assertStringContainsString('<em>em</em>', $html);
		$this->assertStringContainsString('<u>u</u>', $html);
		$this->assertStringContainsString('<s>s</s>', $html);
		$this->assertStringContainsString('font-size: 150%', $html);
		$this->assertStringContainsString('<a href="https://example.com">link</a>', $html);
		$this->assertStringContainsString('<img src="https://example.com/a.png">', $html);

		// COLOR variants (3-digit hex, rgba, keyword)
		$this->parser->xmlToReturn = '<r><COLOR color="#f0a">a</COLOR><COLOR color="rgba(255, 128, 0, 0.5)">b</COLOR><COLOR color="navy">c</COLOR></r>';
		$color_html = $this->converter->toHtml('colors');
		$this->assertStringContainsString('#ff00aa', $color_html);
		$this->assertStringContainsString('#ff8000', $color_html);
		$this->assertStringContainsString('color: navy', $color_html);

		// Ordered list mapping, EMOJI, E (unknown smiley fallback), headings, sup/sub
		$this->parser->xmlToReturn = '<r><LIST type="upper-roman"><LI>One</LI></LIST><EMOJI>😀</EMOJI><E>:unknown:</E><H1>Title</H1><H2>Sub</H2><H3>H3</H3><H4>H4</H4><SUP>2</SUP><SUB>n</SUB></r>';
		$misc_html = $this->converter->toHtml('misc');
		$this->assertStringContainsString('<ol type="I" data-bbcode="list" data-bbcode-val="I">', $misc_html);
		$this->assertTrue(strpos($misc_html, '😀') !== false || strpos($misc_html, '&#x1F600;') !== false);
		$this->assertStringContainsString(':unknown:', $misc_html);
		$this->assertStringContainsString('<h1 data-bbcode="h1">Title</h1>', $misc_html);
		$this->assertStringContainsString('<h2 data-bbcode="h2">Sub</h2>', $misc_html);
		$this->assertStringContainsString('<h3 data-bbcode="h3">H3</h3>', $misc_html);
		$this->assertStringContainsString('<h4 data-bbcode="h4">H4</h4>', $misc_html);
		$this->assertStringContainsString('<sup data-bbcode="sup">2</sup>', $misc_html);
		$this->assertStringContainsString('<sub data-bbcode="sub">n</sub>', $misc_html);

		// ALIGN propagating to block child
		$this->parser->xmlToReturn = '<r><ALIGN align="right"><H2>Right</H2></ALIGN></r>';
		$this->assertStringContainsString('text-align: right;', $this->converter->toHtml('align-block'));

		// Additional toBBCode branches
		$this->assertEquals('[url]https://example.com[/url]', $this->converter->toBBCode('<a href="https://example.com">https://example.com</a>'));
		$this->assertEquals('[img]https://example.com/pic.png[/img]', $this->converter->toBBCode('<img src="https://example.com/pic.png">'));
		$this->assertEquals('😀', $this->converter->toBBCode('<img class="emoji" src="https://cdn.example/twemoji/1f600.svg" alt="😀">'));
		$this->assertEquals(':)', $this->converter->toBBCode('<img class="smiley" src="/smilies/smile.gif" data-smiley=":)" alt=":)">'));
		$this->assertEquals('[size=150]Big[/size]', $this->converter->toBBCode('<span style="font-size: 150%">Big</span>'));
		$this->assertEquals('[size=150]Px[/size]', $this->converter->toBBCode('<span style="font-size: 18px">Px</span>'));
		$this->assertEquals('[align=center]Mid[/align]', $this->converter->toBBCode('<p style="text-align: center">Mid</p>'));
		$this->assertEquals('[align=center][h1]H[/h1][/align]', $this->converter->toBBCode('<h1 style="text-align: center">H</h1>'));
		$this->assertEquals('[sup]2[/sup][sub]n[/sub]', $this->converter->toBBCode('<sup>2</sup><sub>n</sub>'));
		$this->assertEquals('[quote]Plain[/quote]', $this->converter->toBBCode('<blockquote>Plain</blockquote>'));
		$this->assertEquals('[code]raw[/code]', $this->converter->toBBCode('<pre>raw</pre>'));
		$this->assertEquals('[code]box[/code]', $this->converter->toBBCode('<div class="codebox"><p>Code</p><pre><code>box</code></pre></div>'));
		$this->assertEquals('[align=justify]divtext[/align]', $this->converter->toBBCode('<div style="text-align: justify">divtext</div>'));
		$this->assertEquals("[list=I][*]One\n[/list]", $this->converter->toBBCode('<ol type="I"><li>One</li></ol>'));

		// Trusted XML flag with invalid XML returns empty string
		$this->assertEquals('', $this->converter->toHtml('<r><unclosed>', true));
	}

	public function test_isS9eXml_validation_and_libxml_state_restoration()
	{
		// User text merely starting with <r> or <t> without matching closing tag must go through parser
		$this->parser->xmlToReturn = '<t>escaped text</t>';
		$this->parser->lastTextParsed = '';
		$this->converter->toHtml('<r> user wrote this without closing');
		$this->assertEquals('<r> user wrote this without closing', $this->parser->lastTextParsed);

		$this->parser->lastTextParsed = '';
		$this->converter->toHtml('<t> user wrote this without closing');
		$this->assertEquals('<t> user wrote this without closing', $this->parser->lastTextParsed);

		// DTD/ENTITY payloads must never be accepted as trusted XML
		$this->parser->lastTextParsed = '';
		$xxe = '<r><!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]>&xxe;</r>';
		$this->converter->toHtml($xxe);
		$this->assertEquals($xxe, $this->parser->lastTextParsed);

		// Well-formed user-controlled s9e-like XML MUST go through parser by default
		$user_xml_payloads = [
			'<r><URL url="javascript:alert(1)">click</URL></r>',
			'<r><IMG src="https://evil.test/x.png">x</IMG></r>',
			'<r><ALIGN align="center">text</ALIGN></r>',
		];
		foreach ($user_xml_payloads as $payload)
		{
			$this->parser->lastTextParsed = '';
			$this->converter->toHtml($payload);
			$this->assertEquals($payload, $this->parser->lastTextParsed);
		}

		// Valid s9e XML is rejected when explicitly marked untrusted
		$this->parser->lastTextParsed = '';
		$this->converter->toHtml('<r><B>Bold</B></r>', false);
		$this->assertEquals('<r><B>Bold</B></r>', $this->parser->lastTextParsed);

		// libxml_use_internal_errors state must be restored in toBBCode and xmlToHtml
		$original = libxml_use_internal_errors(false);
		try
		{
			$this->converter->toBBCode('<p>Valid</p>');
			$this->assertFalse(libxml_use_internal_errors());

			$this->converter->toBBCode('<p><div>Broken');
			$this->assertFalse(libxml_use_internal_errors());

			$this->assertEquals('', $this->converter->toHtml('<r><unclosed></r>', true));
			$this->assertFalse(libxml_use_internal_errors());
		}
		finally
		{
			libxml_use_internal_errors($original);
		}
	}
}
