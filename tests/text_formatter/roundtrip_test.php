<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

namespace vinny\wysiwyg\tests\text_formatter;

require_once __DIR__ . '/converter_test.php';

class roundtrip_test extends \phpbb_test_case
{
	protected $converter;

	protected function setUp(): void
	{
		parent::setUp();

		$db = new DummyDB();
		$config = [];
		$parser = new StubParser();
		$renderer = new StubRenderer();
		$language = new DummyLanguage();

		$this->converter = new \vinny\wysiwyg\text_formatter\converter(
			$db,
			$config,
			'./',
			$parser,
			$language,
			'',
			'',
			null,
			null,
			null,
			$renderer
		);
	}

	public function fixture_provider()
	{
		$dir = __DIR__ . '/../fixtures/bbcode/';
		$cases = [];

		foreach (glob($dir . '*.json') as $file)
		{
			$data = json_decode(file_get_contents($file), true);
			$group = basename($file, '.json');

			foreach ($data as $case)
			{
				$cases[$group . '::' . $case['name']] = [$case];
			}
		}

		return $cases;
	}

	/**
	* @dataProvider fixture_provider
	*/
	public function test_golden_master_roundtrip(array $case)
	{
		if (isset($case['input_html']))
		{
			$html = $case['input_html'];
		}
		else
		{
			$html = $this->converter->toHtml($case['xml'], true);
		}

		if (isset($case['expected_html_contains']))
		{
			foreach ($case['expected_html_contains'] as $needle)
			{
				$this->assertStringContainsString($needle, $html, 'HTML missing: ' . $needle);
			}
		}

		if (isset($case['expected_html_excludes']))
		{
			foreach ($case['expected_html_excludes'] as $forbidden)
			{
				$this->assertStringNotContainsString($forbidden, $html, 'HTML must not contain: ' . $forbidden);
			}
		}

		$bbcode = $this->converter->toBBCode($html);

		if (isset($case['expected_bbcode']))
		{
			$this->assertEquals($case['expected_bbcode'], $bbcode);
		}

		if (isset($case['expected_bbcode_contains']))
		{
			foreach ($case['expected_bbcode_contains'] as $needle)
			{
				$this->assertStringContainsString($needle, $bbcode, 'BBCode missing: ' . $needle);
			}
		}
	}
}
