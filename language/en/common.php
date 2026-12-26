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
	'UCP_WYSIWYG_ENABLED'			=> 'Enable WYSIWYG editor',
	'UCP_WYSIWYG_ENABLED_EXPLAIN'	=> 'Use the visual editor instead of the standard BBCode editor when composing posts.',
	'WYSIWYG_DISABLED'				=> 'WYSIWYG editor is disabled or you do not have permission to use it.',
	'WYSIWYG_PAYLOAD_TOO_LARGE'		=> 'The submitted content exceeds the maximum allowed size.',

	'WYSIWYG_HELP_ALIGN'			=> 'Align text: [align=left|center|right|justify]text[/align]',
	'WYSIWYG_HELP_S'				=> 'Strikethrough text: [s]text[/s]',
	'WYSIWYG_HELP_H1'				=> 'Heading 1: [h1]text[/h1]',
	'WYSIWYG_HELP_H2'				=> 'Heading 2: [h2]text[/h2]',
	'WYSIWYG_HELP_H3'				=> 'Heading 3: [h3]text[/h3]',
	'WYSIWYG_HELP_H4'				=> 'Heading 4: [h4]text[/h4]',
	'WYSIWYG_HELP_HIGHLIGHT'		=> 'Highlight text: [highlight]text[/highlight]',
	'WYSIWYG_HELP_SUB'				=> 'Subscript text: [sub]text[/sub]',
	'WYSIWYG_HELP_SUP'				=> 'Superscript text: [sup]text[/sup]',
	'WYSIWYG_HELP_HR'				=> 'Horizontal rule: [hr][/hr]',
	'WYSIWYG_HELP_TABLE'			=> 'Table: [table][tr][td]text[/td][/tr][/table]',
	'WYSIWYG_HELP_TR'				=> 'Table row: [tr]text[/tr]',
	'WYSIWYG_HELP_TD'				=> 'Table cell: [td]text[/td]',
]);
