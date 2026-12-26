<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

namespace vinny\wysiwyg\tests\event;

class DummyRequest
{
	public $vars = [];
	public function variable($name, $default, $multiline = false)
	{
		return isset($this->vars[$name]) ? $this->vars[$name] : $default;
	}
}

class DummyUser
{
	public $loaded_langs = [];
	public $data = [
		'is_registered' => true,
		'user_wysiwyg_enabled' => 1
	];
	public function add_lang_ext($ext, $lang)
	{
		$this->loaded_langs[] = [$ext, $lang];
	}
	public function lang($key)
	{
		return $key;
	}
}

class DummyConverter
{
	public $bbcodeToReturn = '';
	public $htmlToReturn = '';
	public function toBBCode($html) { return $this->bbcodeToReturn; }
	public function toHtml($bbcode) { return $this->htmlToReturn; }
}

class DummyTemplate
{
	public $vars = [];
	public function assign_vars(array $vars)
	{
		$this->vars = array_merge($this->vars, $vars);
	}
}

class DummyAuth
{
	public $acl = [];
	public function acl_get($permission)
	{
		return isset($this->acl[$permission]) ? $this->acl[$permission] : false;
	}
}

class DummyLanguage
{
	public $loaded_langs = [];
	public function add_lang($lang_set, $ext = '')
	{
		$this->loaded_langs[] = [$ext, $lang_set];
	}
	public function lang($key)
	{
		return $key;
	}
}

class DummyHelper
{
	public function route($route, $params = [])
	{
		return 'http://example.com/' . $route;
	}
}

class main_listener_test extends \phpbb_test_case
{
	protected $listener;
	protected $request;
	protected $converter;
	protected $config;
	protected $user;
	protected $template;
	protected $helper;
	protected $language;
	protected $original_user;

	public function setUp(): void
	{
		parent::setUp();

		global $user;
		$this->original_user = $user;
		$user = new \stdClass();
		$user->data = ['user_form_salt' => 'test_salt'];

		$this->request = new DummyRequest();
		$this->converter = new DummyConverter();
		$this->config = [
			'wysiwyg_enabled' => 1,
			'wysiwyg_default_enabled' => 1,
			'wysiwyg_allow_toggle' => 1
		];
		$this->user = new DummyUser();
		$this->template = new DummyTemplate();

		$this->helper = new DummyHelper();
		$this->language = new DummyLanguage();

		$this->listener = new \vinny\wysiwyg\event\main_listener(
			$this->request,
			$this->converter,
			$this->config,
			$this->user,
			$this->template,
			$this->helper,
			$this->language
		);
	}

	public function tearDown(): void
	{
		global $user;
		$user = $this->original_user;

		parent::tearDown();
	}

	public function test_getSubscribedEvents()
	{
		$events = \vinny\wysiwyg\event\main_listener::getSubscribedEvents();
		$this->assertFalse(array_key_exists('core.user_setup', $events));
		$this->assertFalse(array_key_exists('core.text_formatter_s9e_parse_before', $events));
		$this->assertArrayHasKey('core.posting_modify_template_vars', $events);
		$this->assertArrayHasKey('core.viewtopic_modify_page_title', $events);
		$this->assertArrayHasKey('core.ucp_pm_compose_template', $events);
		$this->assertArrayHasKey('core.ucp_profile_modify_signature', $events);
		$this->assertArrayHasKey('core.adm_page_header', $events);
		$this->assertArrayHasKey('core.ucp_prefs_post_data', $events);
		$this->assertArrayHasKey('core.ucp_prefs_post_update_data', $events);
		$this->assertArrayHasKey('core.user_add_modify_data', $events);
	}

	public function test_on_viewtopic_modify_page_title()
	{
		$event = new \phpbb\event\data([]);
		$this->listener->on_viewtopic_modify_page_title($event);

		$this->assertArrayHasKey('S_WYSIWYG_ENABLED', $this->template->vars);
		$this->assertTrue($this->template->vars['S_WYSIWYG_ENABLED']);
		$this->assertArrayNotHasKey('WYSIWYG_LANG_JSON', $this->template->vars);
		$this->assertCount(1, $this->language->loaded_langs);
		$this->assertEquals(['vinny/wysiwyg', 'editor'], $this->language->loaded_langs[0]);
	}

	public function test_on_viewtopic_skips_when_quick_reply_disabled()
	{
		$this->config['allow_quick_reply'] = 0;
		$listener = new \vinny\wysiwyg\event\main_listener(
			$this->request,
			$this->converter,
			$this->config,
			$this->user,
			$this->template,
			$this->helper,
			$this->language
		);
		$listener->on_viewtopic_modify_page_title(new \phpbb\event\data([]));
		$this->assertFalse(array_key_exists('S_WYSIWYG_ENABLED', $this->template->vars));
	}

	public function test_on_ucp_pm_compose_template_decodes_entities()
	{
		$captured = null;
		$converter = new class($captured) {
			private $ref;
			public function __construct(&$ref) { $this->ref = &$ref; }
			public function toHtml($text) { $this->ref = $text; return '<p>' . $text . '</p>'; }
		};
		$listener = new \vinny\wysiwyg\event\main_listener(
			$this->request,
			$converter,
			$this->config,
			$this->user,
			$this->template,
			$this->helper,
			$this->language
		);
		$listener->on_ucp_pm_compose_template(new \phpbb\event\data([
			'template_ary' => ['MESSAGE' => '[quote=&quot;Vinny&quot;]A &amp; B[/quote]'],
		]));
		$this->assertEquals('[quote="Vinny"]A & B[/quote]', $captured);
	}

	public function test_on_posting_modify_template_vars()
	{
		$message_parser = new \stdClass();
		$message_parser->message = '[b]Hello[/b]';

		$event = new \phpbb\event\data([
			'message_parser' => $message_parser,
		]);

		$this->converter->htmlToReturn = '<strong>Hello</strong>';

		$this->listener->on_posting_modify_template_vars($event);

		$this->assertArrayHasKey('S_WYSIWYG_ENABLED', $this->template->vars);
		$this->assertTrue($this->template->vars['S_WYSIWYG_ENABLED']);
		$this->assertEquals('<strong>Hello</strong>', $this->template->vars['WYSIWYG_CONTENT']);
	}

	public function test_on_user_add_modify_data()
	{
		$event = new \phpbb\event\data([
			'user_row' => [
				'username' => 'newuser',
			],
		]);

		$this->listener->on_user_add_modify_data($event);

		$this->assertArrayHasKey('user_wysiwyg_enabled', $event['user_row']);
		$this->assertEquals(1, $event['user_row']['user_wysiwyg_enabled']);
	}
}
