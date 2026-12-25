<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

namespace vinny\wysiwyg\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class main_listener implements EventSubscriberInterface
{
	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \vinny\wysiwyg\text_formatter\converter */
	protected $converter;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\user */
	protected $user;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language|null */
	protected $language;

	/** @var \phpbb\auth\auth|null */
	protected $auth;

	/** @var bool */
	protected $lang_loaded = false;

	/**
	* Constructor
	*
	* @param \phpbb\request\request_interface $request
	* @param \vinny\wysiwyg\text_formatter\converter $converter
	* @param \phpbb\config\config $config
	* @param \phpbb\user $user
	* @param \phpbb\template\template $template
	* @param \phpbb\controller\helper $helper
	* @param \phpbb\language\language|null $language
	* @param \phpbb\auth\auth|null $auth
	*/
	public function __construct($request, $converter, $config, $user, $template, $helper, $language = null, $auth = null)
	{
		$this->request = $request;
		$this->converter = $converter;
		$this->config = $config;
		$this->user = $user;
		$this->template = $template;
		$this->helper = $helper;
		$this->language = $language;
		$this->auth = $auth;
	}

	/**
	* Load extension common language file once on demand
	*
	* @return void
	*/
	protected function load_common_lang()
	{
		if ($this->lang_loaded)
		{
			return;
		}
		$this->lang_loaded = true;

		if ($this->language !== null)
		{
			$this->language->add_lang('common', 'vinny/wysiwyg');
		}
		else if (method_exists($this->user, 'add_lang_ext'))
		{
			$this->user->add_lang_ext('vinny/wysiwyg', 'common');
		}
	}

	/**
	* Resolve a language key via phpbb language service when available
	*
	* @param string $key
	* @return string
	*/
	protected function lang($key)
	{
		if ($this->language !== null)
		{
			return $this->language->lang($key);
		}
		return $this->user->lang($key);
	}

	/**
	* {@inheritdoc}
	*/
	public static function getSubscribedEvents()
	{
		return [
			'core.posting_modify_template_vars'		=> 'on_posting_modify_template_vars',
			'core.viewtopic_modify_page_title'		=> 'on_viewtopic_modify_page_title',
			'core.ucp_pm_compose_template'			=> 'on_ucp_pm_compose_template',
			'core.ucp_profile_modify_signature'		=> 'on_ucp_profile_modify_signature',
			'core.adm_page_header'					=> 'on_adm_page_header',
			'core.ucp_prefs_post_data'				=> 'on_ucp_prefs_post_data',
			'core.ucp_prefs_post_update_data'		=> 'on_ucp_prefs_post_update_data',
			'core.user_add_modify_data'				=> 'on_user_add_modify_data',
		];
	}

	/**
	* Pass content converted to HTML and settings to the posting template
	*
	* @param \phpbb\event\data $event
	* @return void
	*/
	public function on_posting_modify_template_vars($event)
	{
		if (empty($this->config['wysiwyg_enabled']))
		{
			return;
		}

		if ($this->is_user_wysiwyg_enabled())
		{
			$message_parser = $event['message_parser'];
			$message = isset($message_parser->message) ? $message_parser->message : '';

			$html_content = $this->converter->toHtml($message);

			$this->template->assign_vars($this->get_wysiwyg_template_vars($html_content));
		}
	}

	/**
	* Pass WYSIWYG template variables on topic view for Quick Reply
	*
	* @param \phpbb\event\data $event
	* @return void
	*/
	public function on_viewtopic_modify_page_title($event)
	{
		if (empty($this->config['wysiwyg_enabled']))
		{
			return;
		}

		// Skip loading editor assets/data when Quick Reply is disabled globally
		if (isset($this->config['allow_quick_reply']) && empty($this->config['allow_quick_reply']))
		{
			return;
		}

		// Skip when user cannot reply in the current forum (when forum/auth context is available)
		if ($this->auth !== null && isset($event['topic_data']['forum_id']))
		{
			$forum_id = (int) $event['topic_data']['forum_id'];
			if (!$this->auth->acl_get('f_reply', $forum_id))
			{
				return;
			}
		}

		if ($this->is_user_wysiwyg_enabled())
		{
			$this->template->assign_vars($this->get_wysiwyg_template_vars());
		}
	}

	/**
	* Pass content converted to HTML and settings to the PM compose template
	*
	* @param \phpbb\event\data $event
	* @return void
	*/
	public function on_ucp_pm_compose_template($event)
	{
		if (empty($this->config['wysiwyg_enabled']))
		{
			return;
		}

		if ($this->is_user_wysiwyg_enabled())
		{
			$template_ary = $event['template_ary'];
			$message = isset($template_ary['MESSAGE']) ? $template_ary['MESSAGE'] : '';
			// phpBB escapes PM MESSAGE for textarea display; decode once before s9e parsing
			$message = htmlspecialchars_decode($message, ENT_COMPAT);

			$html_content = $this->converter->toHtml($message);

			$this->template->assign_vars($this->get_wysiwyg_template_vars($html_content));
		}
	}

	/**
	* Pass content converted to HTML and settings to the UCP Signature template
	*
	* @param \phpbb\event\data $event
	* @return void
	*/
	public function on_ucp_profile_modify_signature($event)
	{
		if (empty($this->config['wysiwyg_enabled']))
		{
			return;
		}

		if ($this->is_user_wysiwyg_enabled())
		{
			$signature = $event['signature'];
			$html_content = $this->converter->toHtml($signature);

			$this->template->assign_vars($this->get_wysiwyg_template_vars($html_content, 'signature'));
		}
	}

	/**
	* Check if WYSIWYG editor is enabled for the current user
	*
	* @return bool
	*/
	protected function is_user_wysiwyg_enabled()
	{
		if (!$this->user->data['is_registered'])
		{
			return (bool) $this->config['wysiwyg_default_enabled'];
		}

		if (isset($this->user->data['user_wysiwyg_enabled']))
		{
			return (bool) $this->user->data['user_wysiwyg_enabled'];
		}

		return (bool) $this->config['wysiwyg_default_enabled'];
	}

	/**
	* Get WYSIWYG editor translation strings as JSON
	*
	* @return string
	*/
	protected function get_wysiwyg_lang_json()
	{
		$lang_keys = [
			'WYSIWYG_UNDO', 'WYSIWYG_REDO', 'WYSIWYG_HEADING', 'WYSIWYG_HEADING_P',
			'WYSIWYG_HEADING_1', 'WYSIWYG_HEADING_2', 'WYSIWYG_HEADING_3', 'WYSIWYG_HEADING_4',
			'WYSIWYG_LISTS', 'WYSIWYG_LIST_NONE', 'WYSIWYG_LIST_BULLET', 'WYSIWYG_LIST_ORDERED',
			'WYSIWYG_SIZE', 'WYSIWYG_SIZE_NORMAL', 'WYSIWYG_SIZE_TINY', 'WYSIWYG_SIZE_SMALL',
			'WYSIWYG_SIZE_LARGE', 'WYSIWYG_SIZE_HUGE', 'WYSIWYG_QUOTE', 'WYSIWYG_CODE_BLOCK',
			'WYSIWYG_BOLD', 'WYSIWYG_ITALIC', 'WYSIWYG_S',
			'WYSIWYG_UNDERLINE', 'WYSIWYG_FONT_COLOR', 'WYSIWYG_DEFAULT_COLOR', 'WYSIWYG_LINK', 'WYSIWYG_IMAGE', 'WYSIWYG_HIGHLIGHT',
			'WYSIWYG_SUPERSCRIPT', 'WYSIWYG_SUBSCRIPT', 'WYSIWYG_ALIGN_LEFT', 'WYSIWYG_ALIGN_CENTER',
			'WYSIWYG_ALIGN_RIGHT', 'WYSIWYG_ALIGN_JUSTIFY', 'WYSIWYG_ADD', 'WYSIWYG_TOGGLE_SOURCE',
			'WYSIWYG_URL_PROMPT', 'WYSIWYG_IMAGE_PROMPT', 'WYSIWYG_CHARACTERS',
			'WYSIWYG_WROTE', 'WYSIWYG_CODE_LABEL', 'WYSIWYG_SELECT_ALL_CODE',
			'WYSIWYG_HR', 'WYSIWYG_TABLE',
			'WYSIWYG_TABLE_INSERT', 'WYSIWYG_TABLE_ADD_ROW_BEFORE', 'WYSIWYG_TABLE_ADD_ROW_AFTER',
			'WYSIWYG_TABLE_DELETE_ROW', 'WYSIWYG_TABLE_ADD_COL_BEFORE', 'WYSIWYG_TABLE_ADD_COL_AFTER',
			'WYSIWYG_TABLE_DELETE_COL', 'WYSIWYG_TABLE_MERGE_CELLS', 'WYSIWYG_TABLE_SPLIT_CELL',
			'WYSIWYG_TABLE_DELETE_TABLE',
			'WYSIWYG_TOOLBAR', 'WYSIWYG_CONTENT_AREA', 'WYSIWYG_PROMPT_URL', 'WYSIWYG_PROMPT_IMAGE',
			'WYSIWYG_CLOSE_MENU', 'WYSIWYG_CUSTOM_BBCODES', 'WYSIWYG_PROMPT_CUSTOM_BBCODE',
			'WYSIWYG_ATTACHMENT', 'WYSIWYG_SPOILER', 'WYSIWYG_TOO_FEW_CHARS', 'WYSIWYG_TOO_FEW_CHARS_LIMIT',
			'WYSIWYG_TOO_MANY_CHARS', 'WYSIWYG_TOO_MANY_CHARS_LIMIT',
			'WYSIWYG_OPAQUE_COPY', 'WYSIWYG_OPAQUE_EDIT', 'WYSIWYG_OPAQUE_REMOVE', 'WYSIWYG_COPIED', 'WYSIWYG_EDIT_BBCODE_TITLE',
			'WYSIWYG_MODAL_INSERT', 'WYSIWYG_MODAL_UPDATE', 'WYSIWYG_MODAL_CANCEL', 'WYSIWYG_MODAL_FIELDS_TAB',
			'WYSIWYG_MODAL_RAW_TAB', 'WYSIWYG_MODAL_OPTIONAL', 'WYSIWYG_MODAL_CONTENT', 'WYSIWYG_MODAL_REQUIRED_ERROR',
			'WYSIWYG_OPAQUE_DBLCLICK_HINT', 'WYSIWYG_EXPORT_ERROR'
		];

		$this->load_common_lang();

		$translations = [];
		foreach ($lang_keys as $key)
		{
			$translations[$key] = $this->lang($key);
		}

		return json_encode($translations);
	}

	/**
	* Get WYSIWYG editor template variables
	*
	* @param string $html_content
	* @param string $mode
	* @return array
	*/
	protected function get_wysiwyg_template_vars($html_content = '', $mode = 'post')
	{
		$custom_bbcodes = method_exists($this->converter, 'getCustomBBCodes') ? $this->converter->getCustomBBCodes() : [];

		if ($mode === 'signature')
		{
			$min_chars = 0;
			$max_chars = isset($this->config['max_sig_chars']) ? (int) $this->config['max_sig_chars'] : 0;
		}
		else
		{
			$min_chars = isset($this->config['min_post_chars']) ? (int) $this->config['min_post_chars'] : 0;
			$max_chars = isset($this->config['max_post_chars']) ? (int) $this->config['max_post_chars'] : 0;
		}

		$route_params = function_exists('generate_link_hash') ? ['hash' => generate_link_hash('vinny_wysiwyg')] : [];

		$vars = [
			'S_WYSIWYG_ENABLED'             => true,
			'S_WYSIWYG_TOGGLE'              => (bool) $this->config['wysiwyg_allow_toggle'],
			'WYSIWYG_MIN_POST_CHARS'        => $min_chars,
			'WYSIWYG_MAX_POST_CHARS'        => $max_chars,
			'WYSIWYG_LANG_JSON'             => $this->get_wysiwyg_lang_json(),
			'WYSIWYG_CUSTOM_BBCODES_JSON'   => json_encode($custom_bbcodes),
			'WYSIWYG_HTML_TO_BBCODE_URL'    => $this->helper->route('vinny_wysiwyg_html_to_bbcode', $route_params),
			'WYSIWYG_BBCODE_TO_HTML_URL'    => $this->helper->route('vinny_wysiwyg_bbcode_to_html', $route_params),
		];

		if ($html_content !== '')
		{
			$vars['WYSIWYG_CONTENT'] = $html_content;
		}

		return $vars;
	}

	/**
	* Pass S_WYSIWYG_ENABLED to the ACP template header if globally enabled
	*
	* @param \phpbb\event\data $event
	* @return void
	*/
	public function on_adm_page_header($event)
	{
		if (empty($this->config['wysiwyg_enabled']))
		{
			return;
		}

		// Only assign editor vars on ACP modules that actually render posting buttons
		$module_id = $this->request->variable('i', '');
		if ($module_id !== '')
		{
			$allowed_modules = ['acp_forums', 'acp_groups', 'acp_users', 'acp_ranks', 'acp_bbcodes', 'acp_board', 'forums', 'groups', 'users'];
			$short_id = strtolower(ltrim(strrchr($module_id, '\\') ?: $module_id, '\\'));
			if (!in_array($short_id, $allowed_modules, true))
			{
				return;
			}
		}

		$this->template->assign_vars($this->get_wysiwyg_template_vars());
	}

	/**
	* Load user preference for WYSIWYG editor in UCP settings
	*
	* @param \phpbb\event\data $event
	* @return void
	*/
	public function on_ucp_prefs_post_data($event)
	{
		if (empty($this->config['wysiwyg_enabled']))
		{
			return;
		}

		$this->load_common_lang();

		$user_wysiwyg_enabled = isset($this->user->data['user_wysiwyg_enabled']) ? $this->user->data['user_wysiwyg_enabled'] : $this->config['wysiwyg_default_enabled'];

		$this->template->assign_vars([
			'S_WYSIWYG_ENABLED'			=> true,
			'S_USER_WYSIWYG_ENABLED'	=> (bool) $user_wysiwyg_enabled,
		]);
	}

	/**
	* Save user preference for WYSIWYG editor in UCP settings
	*
	* @param \phpbb\event\data $event
	* @return void
	*/
	public function on_ucp_prefs_post_update_data($event)
	{
		if (empty($this->config['wysiwyg_enabled']))
		{
			return;
		}

		$user_wysiwyg_enabled = $this->request->variable('user_wysiwyg_enabled', (int) $this->config['wysiwyg_default_enabled']);

		$sql_ary = $event['sql_ary'];
		$sql_ary['user_wysiwyg_enabled'] = $user_wysiwyg_enabled;
		$event['sql_ary'] = $sql_ary;
	}

	/**
	* Set default WYSIWYG preference when adding a new user
	*
	* @param \phpbb\event\data $event
	* @return void
	*/
	public function on_user_add_modify_data($event)
	{
		$user_row = $event['user_row'];
		if (!isset($user_row['user_wysiwyg_enabled']))
		{
			$user_row['user_wysiwyg_enabled'] = (int) $this->config['wysiwyg_default_enabled'];
			$event['user_row'] = $user_row;
		}
	}
}
