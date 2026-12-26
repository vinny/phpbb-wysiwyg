<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

namespace vinny\wysiwyg\tests\text_formatter;

class DummyPreviewCache
{
	public $data = [];

	public function get($key)
	{
		return isset($this->data[$key]) ? $this->data[$key] : false;
	}
}

class DummyPreviewRendererInstance
{
	public $lastXml = '';
	public $result = '<p>rendered</p>';

	public function render($xml)
	{
		$this->lastXml = $xml;
		return $this->result;
	}
}

class DummyPreviewFactory
{
	public $calls = 0;
	public $rendererToReturn = null;

	public function regenerate()
	{
		$this->calls++;
		if ($this->rendererToReturn === null)
		{
			return [];
		}

		return ['renderer' => $this->rendererToReturn];
	}
}

class preview_renderer_test extends \phpbb_test_case
{
	protected $tempDir;

	protected function setUp(): void
	{
		parent::setUp();
		$this->tempDir = sys_get_temp_dir() . '/wysiwyg_preview_test_' . uniqid() . '/';
		mkdir($this->tempDir, 0777, true);
	}

	protected function tearDown(): void
	{
		if (is_dir($this->tempDir))
		{
			foreach (glob($this->tempDir . '*') as $file)
			{
				unlink($file);
			}
			rmdir($this->tempDir);
		}
		parent::tearDown();
	}

	public function test_render_loads_cached_class_and_reuses_instance()
	{
		$className = 'WysiwygTestRenderer_' . uniqid();
		$cacheFile = $this->tempDir . $className . '.php';
		file_put_contents($cacheFile, "<?php class {$className} { public function render(\$xml) { return '<span>' . \$xml . '</span>'; } }\n");

		$cache = new DummyPreviewCache();
		$cache->data['renderer_key'] = ['class' => $className];
		$factory = new DummyPreviewFactory();

		$preview = new \vinny\wysiwyg\text_formatter\preview_renderer($cache, $this->tempDir, 'renderer_key', $factory);

		$this->assertEquals('<span><r>hi</r></span>', $preview->render('<r>hi</r>'));
		$this->assertEquals('<span><r>again</r></span>', $preview->render('<r>again</r>'));
		$this->assertEquals(0, $factory->calls);
	}

	public function test_render_falls_back_to_factory_when_cache_misses()
	{
		$cache = new DummyPreviewCache();
		$factory = new DummyPreviewFactory();
		$instance = new DummyPreviewRendererInstance();
		$instance->result = '<b>from-factory</b>';
		$factory->rendererToReturn = $instance;

		$preview = new \vinny\wysiwyg\text_formatter\preview_renderer($cache, $this->tempDir, 'missing_key', $factory);

		$this->assertEquals('<b>from-factory</b>', $preview->render('<r>x</r>'));
		$this->assertEquals('<r>x</r>', $instance->lastXml);
		$this->assertEquals('<b>from-factory</b>', $preview->render('<r>y</r>'));
		$this->assertEquals(1, $factory->calls);
	}

	public function test_render_falls_back_to_factory_when_cached_file_missing()
	{
		$cache = new DummyPreviewCache();
		$cache->data['renderer_key'] = ['class' => 'NonExistentRendererClass_' . uniqid()];
		$factory = new DummyPreviewFactory();
		$instance = new DummyPreviewRendererInstance();
		$factory->rendererToReturn = $instance;

		$preview = new \vinny\wysiwyg\text_formatter\preview_renderer($cache, $this->tempDir, 'renderer_key', $factory);

		$this->assertEquals('<p>rendered</p>', $preview->render('<r>z</r>'));
		$this->assertEquals(1, $factory->calls);
	}

	public function test_render_returns_empty_string_when_unavailable()
	{
		$preview = new \vinny\wysiwyg\text_formatter\preview_renderer(null, $this->tempDir, 'key', null);
		$this->assertEquals('', $preview->render('<r>x</r>'));

		$factory = new DummyPreviewFactory();
		$preview2 = new \vinny\wysiwyg\text_formatter\preview_renderer(new DummyPreviewCache(), $this->tempDir, 'key', $factory);
		$this->assertEquals('', $preview2->render('<r>x</r>'));
	}
}
