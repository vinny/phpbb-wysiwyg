<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

namespace vinny\wysiwyg\tests\functional;

/**
* @group functional
*/
class wysiwyg_test extends \phpbb_functional_test_case
{
	protected static function setup_extensions()
	{
		return ['vinny/wysiwyg'];
	}

	protected function setUp(): void
	{
		parent::setUp();

		// Avoid phpBB core acp_main.php division-by-zero warning on fast PostgreSQL runners
		$db = $this->get_db();
		$sql = 'UPDATE ' . CONFIG_TABLE . "
			SET config_value = '" . (time() - 86400) . "'
			WHERE config_name = 'board_startdate'";
		$db->sql_query($sql);
		$this->purge_cache();
	}

	public function test_posting_page_loads_wysiwyg_bootstrap()
	{
		$this->login();
		$crawler = self::request('GET', 'posting.php?mode=post&f=2');
		$this->assertSame(1, $crawler->filter('#wysiwyg-editor-container')->count());
	}

	public function test_quick_reply_loads_wysiwyg_bootstrap()
	{
		$this->login();
		$crawler = self::request('GET', 'viewtopic.php?t=1');
		if ($crawler->filter('#qr_postform')->count() === 0)
		{
			$this->markTestSkipped('Quick Reply is disabled in the default test fixture forum.');
		}
		$this->assertSame(1, $crawler->filter('#wysiwyg-editor-container')->count());
	}

	public function test_ucp_posting_preferences_shows_wysiwyg_option()
	{
		$this->login();
		$crawler = self::request('GET', 'ucp.php?i=prefs&mode=post');
		$this->assertSame(2, $crawler->filter('input[name="user_wysiwyg_enabled"]')->count());
	}

	public function test_ucp_signature_and_pm_compose_load_editor()
	{
		$this->login();

		$sig = self::request('GET', 'ucp.php?i=ucp_profile&mode=signature');
		$this->assertSame(1, $sig->filter('#wysiwyg-editor-container')->count());

		$pm = self::request('GET', 'ucp.php?i=pm&mode=compose');
		$this->assertSame(1, $pm->filter('#wysiwyg-editor-container')->count());
	}

	public function test_acp_settings_page_loads_and_saves()
	{
		$this->login();
		$this->admin_login();

		$crawler = self::request('GET', 'adm/index.php?i=-vinny-wysiwyg-acp-main_module&mode=settings&sid=' . $this->sid);
		$this->assertSame(1, $crawler->filter('form#acp_wysiwyg')->count());

		$this->add_lang_ext('vinny/wysiwyg', 'acp_wysiwyg');

		$form = $crawler->selectButton($this->lang('SUBMIT'))->form([
			'wysiwyg_enabled' => 1,
			'wysiwyg_default_enabled' => 1,
			'wysiwyg_allow_toggle' => 1,
		]);
		$crawler = self::submit($form);
		$this->assertStringContainsString($this->lang('ACP_WYSIWYG_SETTINGS_SAVED'), $crawler->text());
	}

	public function test_posting_bbcode_roundtrip_renders_on_topic_view()
	{
		$this->login();
		$post = $this->create_topic(
			2,
			'WYSIWYG Round-trip Test',
			'[b]Bold text[/b] and [i]italic[/i] with [color=#ff0000]red[/color] and [url=https://example.com]link[/url]'
		);

		$crawler = self::request('GET', 'viewtopic.php?t=' . $post['topic_id']);
		$content = $crawler->filter('.content')->text();
		$this->assertStringContainsString('Bold text', $content);
		$this->assertStringContainsString('italic', $content);
		$this->assertStringContainsString('red', $content);
		$this->assertSame(1, $crawler->filter('.content a[href="https://example.com"]')->count());
	}
}
