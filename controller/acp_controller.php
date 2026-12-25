<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

namespace vinny\wysiwyg\controller;

use phpbb\cache\driver\driver_interface as cache;
use phpbb\config\config;
use phpbb\language\language;
use phpbb\log\log_interface;
use phpbb\request\request_interface;
use phpbb\template\template;
use phpbb\user;

class acp_controller
{
	/** @var cache */
	protected $cache;

	/** @var config */
	protected $config;

	/** @var language */
	protected $language;

	/** @var log_interface */
	protected $log;

	/** @var request_interface */
	protected $request;

	/** @var template */
	protected $template;

	/** @var user */
	protected $user;

	/** @var string */
	protected $u_action = '';

	/**
	* Constructor
	*
	* @param cache $cache
	* @param config $config
	* @param language $language
	* @param log_interface $log
	* @param request_interface $request
	* @param template $template
	* @param user $user
	*/
	public function __construct(cache $cache, config $config, language $language, log_interface $log, request_interface $request, template $template, user $user)
	{
		$this->cache = $cache;
		$this->config = $config;
		$this->language = $language;
		$this->log = $log;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	* Set custom form action URL
	*
	* @param string $u_action
	* @return $this
	*/
	public function set_u_action($u_action)
	{
		$this->u_action = $u_action;
		return $this;
	}

	/**
	* Display and process ACP settings
	*
	* @return void
	*/
	public function handle()
	{
		$this->language->add_lang('acp_wysiwyg', 'vinny/wysiwyg');

		add_form_key('vinny_wysiwyg_settings');

		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key('vinny_wysiwyg_settings'))
			{
				trigger_error('FORM_INVALID');
			}

			$this->config->set('wysiwyg_enabled', $this->request->variable('wysiwyg_enabled', 0));
			$this->config->set('wysiwyg_default_enabled', $this->request->variable('wysiwyg_default_enabled', 0));
			$this->config->set('wysiwyg_allow_toggle', $this->request->variable('wysiwyg_allow_toggle', 0));

			if (defined('BBCODES_TABLE'))
			{
				$this->cache->destroy('sql', BBCODES_TABLE);
			}
			if (defined('SMILIES_TABLE'))
			{
				$this->cache->destroy('sql', SMILIES_TABLE);
			}

			$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_WYSIWYG_SETTINGS');

			trigger_error($this->language->lang('ACP_WYSIWYG_SETTINGS_SAVED') . adm_back_link($this->u_action));
		}

		$this->template->assign_vars([
			'WYSIWYG_ENABLED'			=> $this->config['wysiwyg_enabled'],
			'WYSIWYG_DEFAULT_ENABLED'	=> $this->config['wysiwyg_default_enabled'],
			'WYSIWYG_ALLOW_TOGGLE'		=> $this->config['wysiwyg_allow_toggle'],
			'U_ACTION'					=> $this->u_action,
		]);
	}
}
