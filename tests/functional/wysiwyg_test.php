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
		// Avoid phpBB core acp_main.php division-by-zero warning on fast PostgreSQL runners
		// (must run BEFORE parent::setUp() calls install_ext / opens acp_main.php)
		$db = $this->get_db();
		$sql = 'UPDATE ' . CONFIG_TABLE . "
			SET config_value = '" . (time() - 86400) . "'
			WHERE config_name = 'board_startdate'";
		$db->sql_query($sql);
		$this->purge_cache();

		parent::setUp();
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

	public function test_edit_existing_post_and_real_bbcode_rendering()
	{
		$this->login();
		$bbcode = "[b]Bold[/b] [i]Italic[/i] [s]Strike[/s] [quote]Quoted[/quote]\n[list][*]One\n[*]Two\n[/list]";
		$post = $this->create_topic(2, 'WYSIWYG Edit Round-trip', $bbcode);

		$topic = self::request('GET', 'viewtopic.php?t=' . $post['topic_id']);
		$html = $topic->filter('.content')->html();
		$this->assertStringContainsString('Bold', $html);
		$this->assertStringContainsString('Italic', $html);
		$this->assertStringContainsString('Strike', $html);
		$this->assertStringContainsString('Quoted', $html);
		$this->assertStringContainsString('One', $html);

		$edit_url = $topic->filter('a[href*="mode=edit"]')->attr('href');
		$edit_page = self::request('GET', ltrim($edit_url, './'));
		$this->assertSame(1, $edit_page->filter('#wysiwyg-editor-container')->count());
		$initial_html = $edit_page->filter('#wysiwyg-initial-content')->text();
		$this->assertStringContainsString('Bold', $initial_html);
		$this->assertStringContainsString('Quoted', $initial_html);
	}

	public function test_installed_bbcodes_are_tracked_in_config_and_exist()
	{
		$db = $this->get_db();
		$sql = 'SELECT config_value FROM ' . CONFIG_TABLE . " WHERE config_name = 'wysiwyg_installed_bbcodes'";
		$result = $db->sql_query($sql);
		$raw = (string) $db->sql_fetchfield('config_value');
		$db->sql_freeresult($result);

		$ids = array_values(array_filter(array_map('intval', explode(',', $raw)), function ($id) {
			return $id > 0;
		}));

		$this->assertNotEmpty($ids);

		$sql = 'SELECT bbcode_id FROM ' . BBCODES_TABLE . ' WHERE ' . $db->sql_in_set('bbcode_id', $ids);
		$result = $db->sql_query($sql);
		$found = [];
		while ($row = $db->sql_fetchrow($result))
		{
			$found[] = (int) $row['bbcode_id'];
		}
		$db->sql_freeresult($result);

		sort($ids);
		sort($found);
		$this->assertSame($ids, $found);
	}
}
