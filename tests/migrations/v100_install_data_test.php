<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

namespace vinny\wysiwyg\tests\migrations;

class v100_install_data_test extends \phpbb_test_case
{
	protected function create_migration(array $config = [])
	{
		if (!class_exists('\phpbb\db\migration\container_aware_migration'))
		{
			$this->markTestSkipped('container_aware_migration is not available in this test runner.');
		}

		$db = $this->createMock('\phpbb\db\driver\driver_interface');
		$db_tools = $this->createMock('\phpbb\db\tools\tools_interface');
		$migration = new \vinny\wysiwyg\migrations\v100_install_data(
			new \phpbb\config\config($config),
			$db,
			$db_tools,
			'./',
			'php',
			'phpbb_'
		);

		return $migration;
	}

	public function test_depends_on()
	{
		if (!class_exists('\phpbb\db\migration\container_aware_migration'))
		{
			$this->markTestSkipped('container_aware_migration is not available in this test runner.');
		}

		$this->assertEquals(
			['\vinny\wysiwyg\migrations\v100_install_schema'],
			\vinny\wysiwyg\migrations\v100_install_data::depends_on()
		);
	}

	public function test_effectively_installed()
	{
		$installed = $this->create_migration(['wysiwyg_enabled' => 1]);
		$this->assertTrue($installed->effectively_installed());

		$missing = $this->create_migration([]);
		$this->assertFalse($missing->effectively_installed());
	}

	public function test_update_data_structure()
	{
		$migration = $this->create_migration();
		$data = $migration->update_data();

		$this->assertNotEmpty($data);
		$this->assertEquals(['config.add', ['wysiwyg_enabled', 1]], $data[0]);
		$this->assertEquals(['config.add', ['wysiwyg_default_enabled', 1]], $data[1]);
		$this->assertEquals(['config.add', ['wysiwyg_allow_toggle', 1]], $data[2]);
	}

	public function test_revert_data_removes_child_module_before_parent()
	{
		$migration = $this->create_migration();
		$data = $migration->revert_data();

		$child_index = null;
		$parent_index = null;
		foreach ($data as $idx => $step)
		{
			if ($step[0] === 'module.remove' && $step[1][1] === 'ACP_WYSIWYG_TITLE')
			{
				$child_index = $idx;
			}
			else if ($step[0] === 'module.remove' && $step[1][1] === 'ACP_CAT_DOT_MODS')
			{
				$parent_index = $idx;
			}
		}

		$this->assertNotNull($child_index);
		$this->assertNotNull($parent_index);
		$this->assertTrue($child_index < $parent_index);
	}

	public function test_revert_bbcodes_skips_when_no_ids_tracked()
	{
		if (!class_exists('\phpbb\db\migration\container_aware_migration'))
		{
			$this->markTestSkipped('container_aware_migration is not available in this test runner.');
		}

		$db = $this->createMock('\phpbb\db\driver\driver_interface');
		$db->expects($this->never())->method('sql_query');
		$db_tools = $this->createMock('\phpbb\db\tools\tools_interface');

		$migration = new \vinny\wysiwyg\migrations\v100_install_data(
			new \phpbb\config\config(['wysiwyg_installed_bbcodes' => '']),
			$db,
			$db_tools,
			'./',
			'php',
			'phpbb_'
		);

		$migration->revert_bbcodes();
	}

	public function test_revert_bbcodes_deletes_only_tracked_ids()
	{
		if (!class_exists('\phpbb\db\migration\container_aware_migration'))
		{
			$this->markTestSkipped('container_aware_migration is not available in this test runner.');
		}

		$db = $this->createMock('\phpbb\db\driver\driver_interface');
		$db->expects($this->once())
			->method('sql_in_set')
			->with('bbcode_id', [15, 16])
			->willReturn('bbcode_id IN (15, 16)');
		$db->expects($this->once())
			->method('sql_query')
			->with('DELETE FROM phpbb_bbcodes WHERE bbcode_id IN (15, 16)');
		$db_tools = $this->createMock('\phpbb\db\tools\tools_interface');

		$container = $this->createMock('\Symfony\Component\DependencyInjection\ContainerInterface');
		$container->method('has')->willReturn(false);

		$migration = new \vinny\wysiwyg\migrations\v100_install_data(
			new \phpbb\config\config(['wysiwyg_installed_bbcodes' => '15,16']),
			$db,
			$db_tools,
			'./',
			'php',
			'phpbb_'
		);
		$migration->setContainer($container);

		$migration->revert_bbcodes();
	}
}
