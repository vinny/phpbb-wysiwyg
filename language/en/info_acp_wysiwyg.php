<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	'ACP_WYSIWYG_TITLE'		=> 'WYSIWYG editor',
	'ACP_WYSIWYG_SETTINGS'	=> 'Settings',
	'LOG_WYSIWYG_SETTINGS'	=> '<strong>Altered WYSIWYG editor settings</strong>',
]);
