<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

namespace vinny\wysiwyg\acp;

class main_module
{
	/** @var string */
	public $u_action;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $page_title;

	/**
	* Main ACP module
	*
	* @param int $id
	* @param string $mode
	* @return void
	*/
	public function main($id, $mode)
	{
		global $phpbb_container;

		$this->tpl_name = 'acp_wysiwyg_body';
		$this->page_title = 'ACP_WYSIWYG_TITLE';

		/** @var \vinny\wysiwyg\controller\acp_controller $acp_controller */
		$acp_controller = $phpbb_container->get('vinny.wysiwyg.acp.controller');
		$acp_controller->set_u_action($this->u_action)->handle();
	}
}
