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
	'WYSIWYG_UNDO'					=> 'Undo',
	'WYSIWYG_REDO'					=> 'Redo',
	'WYSIWYG_HEADING'				=> 'Heading',
	'WYSIWYG_HEADING_P'				=> 'Paragraph',
	'WYSIWYG_HEADING_1'				=> 'Heading 1',
	'WYSIWYG_HEADING_2'				=> 'Heading 2',
	'WYSIWYG_HEADING_3'				=> 'Heading 3',
	'WYSIWYG_HEADING_4'				=> 'Heading 4',
	'WYSIWYG_LISTS'					=> 'Lists',
	'WYSIWYG_LIST_NONE'				=> 'No list',
	'WYSIWYG_LIST_BULLET'			=> 'Bullet list',
	'WYSIWYG_LIST_ORDERED'			=> 'Ordered list',
	'WYSIWYG_SIZE'					=> 'Size',
	'WYSIWYG_SIZE_NORMAL'			=> 'Normal size',
	'WYSIWYG_SIZE_TINY'				=> 'Tiny',
	'WYSIWYG_SIZE_SMALL'			=> 'Small',
	'WYSIWYG_SIZE_LARGE'			=> 'Large',
	'WYSIWYG_SIZE_HUGE'				=> 'Huge',
	'WYSIWYG_QUOTE'					=> 'Quote',
	'WYSIWYG_CODE_BLOCK'			=> 'Code',
	'WYSIWYG_BOLD'					=> 'Bold',
	'WYSIWYG_ITALIC'				=> 'Italic',
	'WYSIWYG_S'						=> 'Strikethrough',
	'WYSIWYG_UNDERLINE'				=> 'Underline',
	'WYSIWYG_FONT_COLOR'			=> 'Font color',
	'WYSIWYG_DEFAULT_COLOR'			=> 'Default color',
	'WYSIWYG_LINK'					=> 'Insert link',
	'WYSIWYG_IMAGE'					=> 'Insert image',
	'WYSIWYG_HIGHLIGHT'				=> 'Highlight',
	'WYSIWYG_SUPERSCRIPT'			=> 'Superscript',
	'WYSIWYG_SUBSCRIPT'				=> 'Subscript',
	'WYSIWYG_ALIGN_LEFT'			=> 'Align left',
	'WYSIWYG_ALIGN_CENTER'			=> 'Align center',
	'WYSIWYG_ALIGN_RIGHT'			=> 'Align right',
	'WYSIWYG_ALIGN_JUSTIFY'			=> 'Align justify',
	'WYSIWYG_TOGGLE_SOURCE'			=> 'Toggle source code',
	'WYSIWYG_CHARACTERS'			=> 'Characters: %d',
	'WYSIWYG_WROTE'					=> 'wrote',
	'WYSIWYG_CODE_LABEL'			=> 'Code',
	'WYSIWYG_SELECT_ALL_CODE'		=> 'Select all',
	'WYSIWYG_HR'					=> 'Horizontal rule',
	'WYSIWYG_TABLE'					=> 'Table',
	'WYSIWYG_TABLE_INSERT'			=> 'Insert table (3x3)',
	'WYSIWYG_TABLE_ADD_ROW_BEFORE'	=> 'Add row above',
	'WYSIWYG_TABLE_ADD_ROW_AFTER'	=> 'Add row below',
	'WYSIWYG_TABLE_DELETE_ROW'		=> 'Delete row',
	'WYSIWYG_TABLE_ADD_COL_BEFORE'	=> 'Add column before',
	'WYSIWYG_TABLE_ADD_COL_AFTER'	=> 'Add column after',
	'WYSIWYG_TABLE_DELETE_COL'		=> 'Delete column',
	'WYSIWYG_TABLE_MERGE_CELLS'		=> 'Merge cells',
	'WYSIWYG_TABLE_SPLIT_CELL'		=> 'Split cell',
	'WYSIWYG_TABLE_DELETE_TABLE'	=> 'Delete table',
	'WYSIWYG_TOOLBAR'				=> 'Editor toolbar',
	'WYSIWYG_CONTENT_AREA'			=> 'Message body',
	'WYSIWYG_PROMPT_IMAGE'			=> 'Enter image URL:',
	'WYSIWYG_CUSTOM_BBCODES'		=> 'Custom BBCodes',
	'WYSIWYG_ATTACHMENT'			=> 'Attachment',
	'WYSIWYG_SPOILER'				=> 'Spoiler',
	'WYSIWYG_TOO_FEW_CHARS'			=> 'Your message contains too few characters.',
	'WYSIWYG_TOO_FEW_CHARS_LIMIT'	=> 'Your message contains %1$d characters. The minimum number of characters you need to enter is %2$d.',
	'WYSIWYG_TOO_MANY_CHARS'		=> 'Your message contains too many characters.',
	'WYSIWYG_TOO_MANY_CHARS_LIMIT'	=> 'Your message contains %1$d characters. The maximum number of allowed characters is %2$d.',
	'WYSIWYG_MODAL_INSERT'			=> 'Insert',
	'WYSIWYG_MODAL_UPDATE'			=> 'Update',
	'WYSIWYG_MODAL_CANCEL'			=> 'Cancel',
	'WYSIWYG_MODAL_FIELDS_TAB'		=> 'Fields',
	'WYSIWYG_MODAL_RAW_TAB'			=> 'BBCode source',
	'WYSIWYG_MODAL_OPTIONAL'		=> 'optional',
	'WYSIWYG_MODAL_CONTENT'			=> 'Content',
	'WYSIWYG_MODAL_REQUIRED_ERROR'	=> 'Please fill in all required fields.',
	'WYSIWYG_OPAQUE_DBLCLICK_HINT'	=> 'Double-click to edit, press Backspace or Delete to remove',
	'WYSIWYG_EXPORT_ERROR'			=> 'Failed to export editor content to BBCode. Please try again.',
]);
