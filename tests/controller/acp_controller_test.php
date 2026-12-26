<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

namespace vinny\wysiwyg\tests\controller;

class acp_controller_test extends \phpbb_test_case
{
	protected function create_controller()
	{
		if (
			!interface_exists('\phpbb\cache\driver\driver_interface') ||
			!class_exists('\phpbb\config\config') ||
			!class_exists('\phpbb\language\language') ||
			!interface_exists('\phpbb\log\log_interface') ||
			!interface_exists('\phpbb\request\request_interface') ||
			!interface_exists('\phpbb\template\template') ||
			!class_exists('\phpbb\user')
		)
		{
			$this->markTestSkipped('Full phpBB classes are required to test acp_controller.');
		}

		$cache = $this->createMock('\phpbb\cache\driver\driver_interface');
		$config = $this->getMockBuilder('\phpbb\config\config')->disableOriginalConstructor()->getMock();
		$language = $this->getMockBuilder('\phpbb\language\language')->disableOriginalConstructor()->getMock();
		$log = $this->createMock('\phpbb\log\log_interface');
		$request = $this->createMock('\phpbb\request\request_interface');
		$template = $this->createMock('\phpbb\template\template');
		$user = $this->getMockBuilder('\phpbb\user')->disableOriginalConstructor()->getMock();
		$user->data = ['user_id' => 2];
		$user->ip = '127.0.0.1';

		$controller = new \vinny\wysiwyg\controller\acp_controller(
			$cache,
			$config,
			$language,
			$log,
			$request,
			$template,
			$user
		);

		return [$controller, $cache, $config, $language, $log, $request, $template];
	}

	public function test_set_u_action_is_fluent()
	{
		list($controller) = $this->create_controller();
		$this->assertSame($controller, $controller->set_u_action('adm/index.php?i=1'));
	}

	public function test_handle_assigns_template_vars()
	{
		if (!function_exists('add_form_key'))
		{
			$this->markTestSkipped('phpBB add_form_key() helper is not loaded.');
		}

		global $config, $phpbb_dispatcher, $template, $user;
		$orig_config = $config;
		$orig_dispatcher = $phpbb_dispatcher;
		$orig_template = $template;
		$orig_user = $user;

		try
		{
			list($controller, $cache, $mock_config, $language, $log, $request, $mock_template) = $this->create_controller();

			$config = new \phpbb\config\config(['form_token_lifetime' => -1]);
			$phpbb_dispatcher = new class {
				public function trigger_event($name, $vars = [])
				{
					return $vars;
				}
			};
			$template = $mock_template;
			$user = new \stdClass();
			$user->data = ['user_form_salt' => 'test_salt', 'user_id' => 2];

			$language->expects($this->once())
				->method('add_lang')
				->with('acp_wysiwyg', 'vinny/wysiwyg');

			$request->method('is_set_post')->with('submit')->willReturn(false);

			$mock_template->expects($this->exactly(2))
				->method('assign_vars')
				->with($this->isType('array'));

			$controller->set_u_action('adm/index.php?i=test')->handle();
		}
		finally
		{
			$config = $orig_config;
			$phpbb_dispatcher = $orig_dispatcher;
			$template = $orig_template;
			$user = $orig_user;
		}
	}
}
