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

	public function test_full_install_rollback_reinstall_preserves_preexisting_and_manual_bbcodes()
	{
		if (!class_exists('\phpbb\db\migration\container_aware_migration'))
		{
			$this->markTestSkipped('container_aware_migration is not available in this test runner.');
		}

		if (!class_exists('\acp_bbcodes'))
		{
			$this->markTestSkipped('acp_bbcodes is not available in this test runner.');
		}

		$fake_db = new class {
			public $rows = [];
			protected $last_result = null;

			public function sql_escape($msg)
			{
				return addslashes($msg);
			}

			public function sql_build_array($query, $assoc_ary = false)
			{
				return json_encode($assoc_ary);
			}

			public function sql_in_set($field, $array, $negate = false, $allow_empty_set = false)
			{
				return $field . ' IN (' . implode(',', array_map('intval', $array)) . ')';
			}

			public function sql_query($sql, $cache_ttl = 0)
			{
				if (preg_match("/LOWER\(bbcode_tag\) IN \('([^']+)'/", $sql, $m))
				{
					$tag = $m[1];
					$found = false;
					foreach ($this->rows as $id => $row)
					{
						if (strtolower(rtrim($row['bbcode_tag'], '=')) === $tag)
						{
							$found = $id;
							break;
						}
					}
					$this->last_result = $found ? ['bbcode_id' => $found] : false;
					return true;
				}
				if (strpos($sql, 'MAX(bbcode_id)') !== false)
				{
					$max = empty($this->rows) ? 0 : max(array_keys($this->rows));
					$this->last_result = ['max_id' => $max];
					return true;
				}
				if (preg_match('/^INSERT INTO \S+ (\{.*\})$/', $sql, $m))
				{
					$data = json_decode($m[1], true);
					$this->rows[(int) $data['bbcode_id']] = $data;
					return true;
				}
				if (preg_match('/^DELETE FROM \S+ WHERE bbcode_id IN \(([^)]+)\)$/', $sql, $m))
				{
					foreach (explode(',', $m[1]) as $id)
					{
						unset($this->rows[(int) trim($id)]);
					}
					return true;
				}
				return true;
			}

			public function sql_fetchfield($fieldname, $rownum = false, $query_id = false)
			{
				return is_array($this->last_result) && isset($this->last_result[$fieldname]) ? $this->last_result[$fieldname] : false;
			}

			public function sql_freeresult($query_id = false)
			{
				$this->last_result = null;
			}
		};

		// Pre-existing [s] and [align]
		$fake_db->rows[15] = ['bbcode_id' => 15, 'bbcode_tag' => 's', 'bbcode_match' => '[s]{TEXT}[/s]'];
		$fake_db->rows[16] = ['bbcode_id' => 16, 'bbcode_tag' => 'align=', 'bbcode_match' => '[align={IDENTIFIER}]{TEXT}[/align]'];

		$config = new \phpbb\config\config(['wysiwyg_installed_bbcodes' => '']);
		$db_tools = $this->createMock('\phpbb\db\tools\tools_interface');
		$container = $this->createMock('\Symfony\Component\DependencyInjection\ContainerInterface');
		$container->method('has')->willReturn(false);

		$migration = new \vinny\wysiwyg\migrations\v100_install_data($config, $fake_db, $db_tools, './', 'php', 'phpbb_');
		$migration->setContainer($container);

		// 1. Install: adds 11 new BBCodes, preserves pre-existing 15 and 16
		$migration->add_bbcodes();
		$this->assertCount(13, $fake_db->rows);
		$tracked = array_map('intval', explode(',', $config['wysiwyg_installed_bbcodes']));
		$this->assertCount(11, $tracked);
		$this->assertNotContains(15, $tracked);
		$this->assertNotContains(16, $tracked);

		// 2. Manual BBCode added after install
		$fake_db->rows[99] = ['bbcode_id' => 99, 'bbcode_tag' => 'custom', 'bbcode_match' => '[custom]{TEXT}[/custom]'];

		// 3. Rollback: removes only the 11 tracked IDs
		$migration->revert_bbcodes();
		$this->assertArrayHasKey(15, $fake_db->rows);
		$this->assertArrayHasKey(16, $fake_db->rows);
		$this->assertArrayHasKey(99, $fake_db->rows);
		$this->assertCount(3, $fake_db->rows);

		// 4. Reinstall: re-adds the 11 missing without duplicating 15, 16, or 99
		$migration->add_bbcodes();
		$this->assertCount(14, $fake_db->rows);
		$this->assertArrayHasKey(15, $fake_db->rows);
		$this->assertArrayHasKey(16, $fake_db->rows);
		$this->assertArrayHasKey(99, $fake_db->rows);
	}
}
