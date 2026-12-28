<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

namespace vinny\wysiwyg\text_formatter;

class converter
{
	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var string */
	protected $phpbb_root_path;

	/** @var \phpbb\textformatter\parser_interface */
	protected $parser;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var string */
	protected $bbcodes_table;

	/** @var string */
	protected $smilies_table;

	/** @var array|null */
	protected $smilies_cache = null;

	/** @var \phpbb\textformatter\utils_interface|null */
	protected $utils;

	/** @var opaque_bbcode_codec */
	protected $opaque_codec;

	/** @var custom_bbcode_catalog */
	protected $catalog;

	/** @var \phpbb\textformatter\renderer_interface|null */
	protected $renderer;

	/**
	* Constructor
	*
	* @param \phpbb\db\driver\driver_interface $db
	* @param \phpbb\config\config $config
	* @param string $phpbb_root_path
	* @param \phpbb\textformatter\parser_interface $parser
	* @param \phpbb\language\language $language
	* @param string $bbcodes_table
	* @param string $smilies_table
	* @param \phpbb\textformatter\utils_interface|null $utils
	* @param opaque_bbcode_codec|null $opaque_codec
	* @param custom_bbcode_catalog|null $catalog
	* @param \phpbb\textformatter\renderer_interface|null $renderer
	*/
	public function __construct($db, $config, $phpbb_root_path, $parser, $language, $bbcodes_table = '', $smilies_table = '', $utils = null, $opaque_codec = null, $catalog = null, $renderer = null)
	{
		$this->db = $db;
		$this->config = $config;
		$this->phpbb_root_path = $phpbb_root_path;
		$this->parser = $parser;
		$this->language = $language;
		$this->bbcodes_table = $bbcodes_table ?: (defined('BBCODES_TABLE') ? BBCODES_TABLE : '');
		$this->smilies_table = $smilies_table ?: (defined('SMILIES_TABLE') ? SMILIES_TABLE : '');
		$this->utils = $utils;
		$this->opaque_codec = $opaque_codec ?: new opaque_bbcode_codec();
		$this->catalog = $catalog ?: new custom_bbcode_catalog($this->db, $this->bbcodes_table);
		$this->renderer = $renderer;
	}

	/**
	* Get opaque BBCode codec
	*
	* @return opaque_bbcode_codec
	*/
	public function getOpaqueCodec()
	{
		if ($this->opaque_codec === null)
		{
			$this->opaque_codec = new opaque_bbcode_codec();
		}
		return $this->opaque_codec;
	}

	/**
	* Get custom BBCode catalog
	*
	* @return custom_bbcode_catalog
	*/
	public function getCatalog()
	{
		if ($this->catalog === null)
		{
			$this->catalog = new custom_bbcode_catalog($this->db, $this->bbcodes_table);
		}
		return $this->catalog;
	}

	/**
	* Get parser service (lazy loaded)
	*
	* @return \phpbb\textformatter\parser_interface
	*/
	protected function getParser()
	{
		return $this->parser;
	}

	/**
	* Convert BBCode to TipTap HTML
	*
	* @param string $bbcode
	* @param bool $is_trusted_xml Must be explicitly true only for server-side s9e XML
	* @return string
	*/
	public function toHtml($bbcode, $is_trusted_xml = false)
	{
		if (empty($bbcode))
		{
			return '';
		}

		// Only bypass the parser when the caller explicitly passes trusted server-side s9e XML
		if ($is_trusted_xml === true)
		{
			return $this->isS9eXml($bbcode) ? $this->xmlToHtml($bbcode) : '';
		}

		// Parse BBCode to XML using phpBB parser
		$xml = $this->getParser()->parse($bbcode);

		// Convert XML to TipTap HTML
		return $this->xmlToHtml($xml);
	}

	/**
	* Check if a string is already s9e XML (matching <r>...</r> or <t>...</t> root element without DTD/entities)
	*
	* @param string $text
	* @return bool
	*/
	protected function isS9eXml($text)
	{
		if (!is_string($text))
		{
			return false;
		}

		$trimmed = trim($text);
		if ($trimmed === '' || stripos($trimmed, '<!DOCTYPE') !== false || stripos($trimmed, '<!ENTITY') !== false)
		{
			return false;
		}

		if (strncmp($trimmed, '<r>', 3) === 0)
		{
			return substr($trimmed, -4) === '</r>';
		}

		if (strncmp($trimmed, '<t>', 3) === 0)
		{
			return substr($trimmed, -4) === '</t>';
		}

		return false;
	}

	/**
	* Convert TipTap HTML back to BBCode
	*
	* @param string $html
	* @return string
	*/
	public function toBBCode($html)
	{
		if (empty($html))
		{
			return '';
		}

		$dom = new \DOMDocument();
		// Prevent loading external entities and parse safely while restoring libxml error state
		$prev_errors = libxml_use_internal_errors(true);
		try
		{
			// Wrap in a div to ensure a single root element and parse UTF-8 correctly
			$html = '<div>' . $html . '</div>';
			$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
		}
		finally
		{
			libxml_clear_errors();
			libxml_use_internal_errors($prev_errors);
		}

		$bbcode = $this->htmlNodeToBBCode($dom->documentElement);

		// Clean up duplicate trailing newlines introduced by paragraph wrappers without altering protected envelope contents
		$bbcode = preg_replace('/(?:\r\n|\r|\n)+$/', '', $bbcode);

		return $bbcode;
	}

	/**
	* Convert s9e XML to clean HTML
	*
	* @param string $xml
	* @return string
	*/
	protected function xmlToHtml($xml)
	{
		$dom = new \DOMDocument();
		$prev_errors = libxml_use_internal_errors(true);
		try
		{
			if (!$dom->loadXML($xml, LIBXML_NONET))
			{
				return '';
			}
		}
		finally
		{
			libxml_clear_errors();
			libxml_use_internal_errors($prev_errors);
		}

		$html_dom = new \DOMDocument();
		$root = $html_dom->createElement('div');
		$html_dom->appendChild($root);

		$this->convertNodes($dom->documentElement, $html_dom, $root);

		// Structure inline elements and line breaks into proper TipTap paragraphs
		$tiptap_dom = new \DOMDocument();
		$tiptap_root = $tiptap_dom->createElement('div');
		$tiptap_dom->appendChild($tiptap_root);

		$is_block = function(\DOMNode $node) {
			if ($node->nodeType !== XML_ELEMENT_NODE)
			{
				return false;
			}
			$tag = strtolower($node->nodeName);
			return in_array($tag, ['p', 'h1', 'h2', 'h3', 'h4', 'blockquote', 'div', 'table', 'ul', 'ol', 'pre', 'details', 'hr']);
		};

		$current_p = null;
		$flush_p = function() use (&$current_p, $tiptap_root) {
			if ($current_p !== null)
			{
				if ($current_p->hasChildNodes())
				{
					$tiptap_root->appendChild($current_p);
				}
				$current_p = null;
			}
		};

		$nodes = [];
		foreach ($root->childNodes as $child)
		{
			$nodes[] = $child;
		}

		foreach ($nodes as $child)
		{
			if ($child->nodeType === XML_ELEMENT_NODE && (strtolower($child->nodeName) === 'br'))
			{
				if ($current_p !== null)
				{
					// If inside a paragraph, the first <br> closes it to start the next line
					$flush_p();
				}
				else
				{
					// Emit an empty <p></p> (without <br>) so ProseMirror doesn't parse a HardBreak and double the blank line height
					$empty_p = $tiptap_dom->createElement('p');
					$tiptap_root->appendChild($empty_p);
				}
				continue;
			}

			if ($is_block($child))
			{
				$flush_p();
				$tiptap_root->appendChild($tiptap_dom->importNode($child, true));
			}
			else
			{
				if ($current_p === null)
				{
					$current_p = $tiptap_dom->createElement('p');
				}
				$current_p->appendChild($tiptap_dom->importNode($child, true));
			}
		}
		$flush_p();

		// Output HTML content inside the wrapper div
		$html = '';
		foreach ($tiptap_root->childNodes as $child)
		{
			$chunk = $tiptap_dom->saveHTML($child);
			// Strip libxml2 pretty-print newlines between block tags outside <pre>/codebox (e.g. PHP 7.2 Linux)
			$is_code_block = ($child->nodeType === XML_ELEMENT_NODE && (
				strtolower($child->nodeName) === 'pre' ||
				(strtolower($child->nodeName) === 'div' && $child->getAttribute('class') === 'codebox')
			));
			if (!$is_code_block)
			{
				$chunk = preg_replace('#>\n+<(/?(?:p|ul|ol|li|div|blockquote|table|tr|td|th|h[1-4]|details|hr|cite)\b)#i', '><$1', $chunk);
			}
			$html .= rtrim($chunk, "\r\n");
		}

		// Normalize any libxml whitespace formatting between block tags (e.g. PHP 7.2 libxml)
		$html = preg_replace('#<div>\s*<cite>#i', '<div><cite>', $html);

		return $html;
	}

	/**
	* Recursively convert s9e XML nodes to HTML elements
	*
	* @param \DOMNode $node
	* @param \DOMDocument $html_dom
	* @param \DOMNode $parent
	* @return void
	*/
	protected function convertNodes(\DOMNode $node, \DOMDocument $html_dom, \DOMNode $parent)
	{
		$last_was_br = false;
		$last_was_block = false;
		$block_tags = ['LIST', 'QUOTE', 'CODE', 'TABLE', 'HR', 'ALIGN', 'H1', 'H2', 'H3', 'H4', 'SPOILER', 'ATTACHMENT'];
		$is_list_container = ($node->nodeType === XML_ELEMENT_NODE && $node->nodeName === 'LIST');

		foreach ($node->childNodes as $child)
		{
			if ($child->nodeType === XML_TEXT_NODE)
			{
				// Ignore structural whitespace/newlines directly inside <LIST> between <LI> items
				if ($is_list_container && trim($child->nodeValue) === '')
				{
					continue;
				}

				$text = str_replace(["\r\n", "\r"], "\n", $child->nodeValue);

				// In s9e XML, a newline immediately after <br/> or a block tag is a formatting artifact
				if (($last_was_br || $last_was_block) && strncmp($text, "\n", 1) === 0)
				{
					$text = substr($text, 1);
				}

				// Strip a single trailing newline immediately before <br/> so it is not doubled
				$next = $child->nextSibling;
				if ($next !== null && $next->nodeType === XML_ELEMENT_NODE && ($next->nodeName === 'br' || $next->nodeName === 'BR'))
				{
					if (substr($text, -1) === "\n")
					{
						$text = substr($text, 0, -1);
					}
				}

				$last_was_br = false;
				$last_was_block = false;

				if ($text === '')
				{
					continue;
				}

				$lines = explode("\n", $text);
				foreach ($lines as $index => $line)
				{
					if ($index > 0)
					{
						$parent->appendChild($html_dom->createElement('br'));
					}
					if ($line !== '')
					{
						$parent->appendChild($html_dom->createTextNode($line));
					}
				}
				continue;
			}

			if ($child->nodeType === XML_ELEMENT_NODE)
			{
				$tag_name = $child->nodeName;

				// Skip s9e delimiters
				if ($tag_name === 's' || $tag_name === 'e')
				{
					continue;
				}

				if ($tag_name === 'br' || $tag_name === 'BR')
				{
					// Ignore stray <br/> directly inside <LIST> between <LI> items
					if ($is_list_container)
					{
						continue;
					}
					$el = $html_dom->createElement('br');
					$parent->appendChild($el);
					$last_was_br = true;
					$last_was_block = false;
					continue;
				}

				$last_was_br = false;
				$last_was_block = in_array($tag_name, $block_tags, true);

				switch ($tag_name)
				{
					case 'B':
						$el = $html_dom->createElement('strong');
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'I':
						$el = $html_dom->createElement('em');
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'U':
						$el = $html_dom->createElement('u');
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'S':
						$el = $html_dom->createElement('s');
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'COLOR':
						$color = $this->normalizeColorValue($child->getAttribute('color'));
						$el = $html_dom->createElement('span');
						$el->setAttribute('style', 'color: ' . $color);
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'SIZE':
						$size = $child->getAttribute('size');
						$el = $html_dom->createElement('span');
						$el->setAttribute('style', 'font-size: ' . $size . '%');
						$el->setAttribute('data-bbcode', 'size');
						$el->setAttribute('data-bbcode-val', $size);
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'URL':
						$url = $child->getAttribute('url');
						$el = $html_dom->createElement('a');
						$el->setAttribute('href', $url);
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'IMG':
						$src = $child->getAttribute('src');
						if (!$src)
						{
							$src = $child->textContent;
						}
						$el = $html_dom->createElement('img');
						$el->setAttribute('src', $src);
						$parent->appendChild($el);
						break;

					case 'LIST':
						$type = $child->getAttribute('type');
						if ($type)
						{
							$map = [
								'decimal'     => '1',
								'lower-alpha' => 'a',
								'upper-alpha' => 'A',
								'lower-roman' => 'i',
								'upper-roman' => 'I',
							];
							$html_type = isset($map[$type]) ? $map[$type] : $type;
							$el = $html_dom->createElement('ol');
							$el->setAttribute('type', $html_type);
							$el->setAttribute('data-bbcode', 'list');
							$el->setAttribute('data-bbcode-val', $html_type);
						}
						else
						{
							$el = $html_dom->createElement('ul');
							$el->setAttribute('data-bbcode', 'list');
						}
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'LI':
					case 'i': // s9e lists use <i> inside <LIST>
						$el = $html_dom->createElement('li');
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'QUOTE':
						$author = $child->getAttribute('author');
						$el = $html_dom->createElement('blockquote');
						if ($child->hasAttribute('post_id'))
						{
							$el->setAttribute('data-post-id', $child->getAttribute('post_id'));
						}
						if ($child->hasAttribute('time'))
						{
							$el->setAttribute('data-time', $child->getAttribute('time'));
						}
						if ($child->hasAttribute('user_id'))
						{
							$el->setAttribute('data-user-id', $child->getAttribute('user_id'));
						}
						$div = $html_dom->createElement('div');
						if ($author)
						{
							$el->setAttribute('data-author', $author);
							$wrote = $this->language->lang('WROTE');
							$cite = $html_dom->createElement('cite', $author . ' ' . $wrote . ':');
							$div->appendChild($cite);
						}
						else
						{
							$el->setAttribute('class', 'uncited');
						}
						$el->appendChild($div);
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $div);
						break;

					case 'CODE':
						$codebox = $html_dom->createElement('div');
						$codebox->setAttribute('class', 'codebox');

						$code_label = $this->language->is_set('WYSIWYG_CODE_LABEL') ? $this->language->lang('WYSIWYG_CODE_LABEL') : ($this->language->is_set('CODE') ? $this->language->lang('CODE') : 'Code');
						$select_all_label = $this->language->is_set('WYSIWYG_SELECT_ALL_CODE') ? $this->language->lang('WYSIWYG_SELECT_ALL_CODE') : ($this->language->is_set('SELECT_ALL_CODE') ? $this->language->lang('SELECT_ALL_CODE') : 'Select all');

						$p = $html_dom->createElement('p');
						$p->appendChild($html_dom->createTextNode($code_label . ': '));
						$a = $html_dom->createElement('a', $select_all_label);
						$a->setAttribute('href', '#');
						$p->appendChild($a);
						$codebox->appendChild($p);

						$pre = $html_dom->createElement('pre');
						$code_el = $html_dom->createElement('code');
						$pre->appendChild($code_el);
						$codebox->appendChild($pre);

						$parent->appendChild($codebox);
						$this->convertNodes($child, $html_dom, $code_el);
						break;

					case 'E': // Emoticon
						$smiley_code = $child->textContent;
						$smiley_url = $this->getSmileyUrl($smiley_code);
						if ($smiley_url)
						{
							$el = $html_dom->createElement('img');
							$el->setAttribute('class', 'smiley');
							$el->setAttribute('src', $smiley_url);
							$el->setAttribute('alt', $smiley_code);
							$el->setAttribute('data-smiley', $smiley_code);
							$parent->appendChild($el);
						}
						else
						{
							$parent->appendChild($html_dom->createTextNode($smiley_code));
						}
						break;

					case 'EMOJI': // Unicode emoji parsed by s9e Emoji plugin
						$parent->appendChild($html_dom->createTextNode($child->textContent));
						break;

					case 'SPOILER':
						$el = $html_dom->createElement('details');
						$el->setAttribute('data-bbcode', 'spoiler');
						$summary = $html_dom->createElement('summary', $this->language->lang('WYSIWYG_SPOILER'));
						$el->appendChild($summary);
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'ATTACHMENT':
						$index = $child->hasAttribute('index') ? $child->getAttribute('index') : $child->getAttribute('id');
						$filename = $child->getAttribute('filename');
						if ($filename === '')
						{
							foreach ($child->childNodes as $sub)
							{
								if ($sub->nodeType === XML_TEXT_NODE)
								{
									$filename .= $sub->nodeValue;
								}
							}
							$filename = trim($filename);
						}
						$el = $html_dom->createElement('div');
						$el->setAttribute('class', 'wysiwyg-attachment');
						$el->setAttribute('data-bbcode', 'attachment');
						$el->setAttribute('data-bbcode-val', (string) $index);
						$el->setAttribute('data-filename', $filename);
						$el->appendChild($html_dom->createTextNode($filename));
						$parent->appendChild($el);
						break;

					case 'TABLE':
						$el = $html_dom->createElement('table');
						$el->setAttribute('data-bbcode', 'table');
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'TR':
						$el = $html_dom->createElement('tr');
						$el->setAttribute('data-bbcode', 'tr');
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'TD':
						$el = $html_dom->createElement('td');
						$el->setAttribute('data-bbcode', 'td');
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'HR':
						$el = $html_dom->createElement('hr');
						$el->setAttribute('data-bbcode', 'hr');
						$parent->appendChild($el);
						break;

					case 'ALIGN':
						$align = $child->getAttribute('align');
						if (!$align && $child->hasAttribute('val'))
						{
							$align = $child->getAttribute('val');
						}
						if (!$align)
						{
							$align = 'center';
						}

						// Create a temporary document fragment or parent
						$temp_el = $html_dom->createElement('div');
						$this->convertNodes($child, $html_dom, $temp_el);

						// If it only has block children, apply style to each. Otherwise wrap everything in a p.
						$has_inline = false;
						foreach ($temp_el->childNodes as $temp_child)
						{
							if ($temp_child->nodeType === XML_TEXT_NODE && trim($temp_child->nodeValue) !== '')
							{
								$has_inline = true;
								break;
							}
							if ($temp_child->nodeType === XML_ELEMENT_NODE)
							{
								$tag = strtolower($temp_child->nodeName);
								if (in_array($tag, ['span', 'a', 'strong', 'b', 'em', 'i', 'u', 's']))
								{
									$has_inline = true;
									break;
								}
							}
						}

						if ($has_inline || $temp_el->childNodes->length === 0)
						{
							$el = $html_dom->createElement('p');
							$el->setAttribute('style', 'text-align: ' . $align . ';');
							$el->setAttribute('data-bbcode', 'align');
							$el->setAttribute('data-bbcode-val', $align);
							while ($temp_el->childNodes->length > 0)
							{
								$el->appendChild($temp_el->firstChild);
							}
							$parent->appendChild($el);
						}
						else
						{
							// Apply text-align style to each child block
							while ($temp_el->childNodes->length > 0)
							{
								$block = $temp_el->firstChild;
								if ($block instanceof \DOMElement)
								{
									$style = rtrim($block->getAttribute('style'), '; ');
									$block->setAttribute('style', ($style !== '' ? $style . '; ' : '') . 'text-align: ' . $align . ';');
								}
								$parent->appendChild($block);
							}
						}
						break;

					case 'H1':
					case 'H2':
					case 'H3':
					case 'H4':
						$tag = strtolower($tag_name);
						$el = $html_dom->createElement($tag);
						$el->setAttribute('data-bbcode', $tag);
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'HIGHLIGHT':
						$el = $html_dom->createElement('mark');
						$el->setAttribute('data-bbcode', 'highlight');
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					case 'SUP':
					case 'SUB':
						$tag = strtolower($tag_name);
						$el = $html_dom->createElement($tag);
						$el->setAttribute('data-bbcode', $tag);
						$parent->appendChild($el);
						$this->convertNodes($child, $html_dom, $el);
						break;

					default:
						$clean_tag = strtolower($tag_name);
						$def = $this->getCatalog()->getDefinition($clean_tag);

						// Tier 1: Safe in-place editable wrapper custom BBCode
						if ($def !== null && !empty($def['schema']['can_inline_edit']) && !empty($def['schema']['inline_edit_meta']))
						{
							$inline_meta = $def['schema']['inline_edit_meta'];
							$is_block = !empty($def['is_block']) && $parent->nodeName === 'div';
							$el = $html_dom->createElement($is_block ? 'div' : 'span');
							$el->setAttribute('data-bbcode', $clean_tag);
							$el->setAttribute('data-custom-bbcode', 'true');

							// Collect XML attributes and map tokens for style/class interpolation
							$xml_attrs = [];
							$token_replacements = [];
							if ($child->hasAttributes())
							{
								foreach ($child->attributes as $attr)
								{
									$xml_attrs[$attr->name] = $attr->value;
								}
							}

							if (!empty($def['schema']['default_attr']['parts'][0]['token']))
							{
								$tok = $def['schema']['default_attr']['parts'][0]['token'];
								$attr_key = $clean_tag;
								if (isset($xml_attrs[$attr_key]))
								{
									$token_replacements['{' . $tok['token_id'] . '}'] = $xml_attrs[$attr_key];
								}
							}
							foreach ($def['schema']['attributes'] as $attr_def)
							{
								if (!empty($attr_def['parts'][0]['token']) && isset($xml_attrs[$attr_def['name']]))
								{
									$tok = $attr_def['parts'][0]['token'];
									$token_replacements['{' . $tok['token_id'] . '}'] = $xml_attrs[$attr_def['name']];
								}
							}

							if (!empty($xml_attrs))
							{
								if (count($xml_attrs) === 1 && isset($xml_attrs[$clean_tag]))
								{
									$el->setAttribute('data-bbcode-val', $xml_attrs[$clean_tag]);
								}
								else
								{
									$el->setAttribute('data-bbcode-attrs', json_encode($xml_attrs, JSON_UNESCAPED_UNICODE));
								}
							}

							$resolved_style = !empty($inline_meta['style']) ? strtr($inline_meta['style'], $token_replacements) : '';
							if ($resolved_style !== '' && !preg_match('/expression\s*\(|javascript\s*:/i', $resolved_style))
							{
								$el->setAttribute('style', $resolved_style);
							}

							$resolved_class = !empty($inline_meta['class']) ? strtr($inline_meta['class'], $token_replacements) : '';
							if ($resolved_class !== '')
							{
								$el->setAttribute('class', $resolved_class);
							}

							$parent->appendChild($el);
							$this->convertNodes($child, $html_dom, $el);
							break;
						}

						// Tier 2: Lossless opaque envelope with live server-rendered HTML preview
						$source = $this->unparseXmlNode($child);

						$is_block = false;
						if ($this->getCatalog()->isBlock($clean_tag))
						{
							if ($parent->nodeName === 'div')
							{
								$is_block = true;
							}
						}

						$fingerprint = $this->getCatalog()->getFingerprint($clean_tag);
						$rendered_html = $this->renderXmlNodePreview($child);
						$payload = $this->getOpaqueCodec()->createEnvelope($source, $clean_tag, $is_block, $fingerprint, $rendered_html);
						$opaque_el = $this->getOpaqueCodec()->renderEnvelopeElement($html_dom, $payload);
						$parent->appendChild($opaque_el);
						break;
				}
			}
		}
	}

	/**
	* Render a single s9e XML node into safe preview HTML using phpBB's renderer
	*
	* @param \DOMNode $node
	* @return string
	*/
	protected function renderXmlNodePreview(\DOMNode $node)
	{
		if ($this->renderer === null || !method_exists($this->renderer, 'render'))
		{
			return '';
		}

		try
		{
			$doc = new \DOMDocument('1.0', 'UTF-8');
			$imported = $doc->importNode($node, true);
			$doc->appendChild($imported);
			$node_xml = $doc->saveXML($imported);

			$html = $this->renderer->render('<r>' . $node_xml . '</r>');
			return is_string($html) ? $this->getOpaqueCodec()->sanitizeRenderedHtml($html) : '';
		}
		catch (\Exception $e)
		{
			return '';
		}
	}

	/**
	* Recover exact BBCode source from an s9e XML node
	*
	* @param \DOMNode $node
	* @return string
	*/
	protected function unparseXmlNode(\DOMNode $node)
	{
		$doc = new \DOMDocument('1.0', 'UTF-8');
		$imported = $doc->importNode($node, true);
		$doc->appendChild($imported);
		$node_xml = $doc->saveXML($imported);

		if ($this->utils !== null && method_exists($this->utils, 'unparse'))
		{
			try
			{
				return $this->utils->unparse('<r>' . $node_xml . '</r>');
			}
			catch (\Exception $e)
			{
				// Fallback to internal unparser
			}
		}

		if (class_exists('\\s9e\\TextFormatter\\Unparser'))
		{
			try
			{
				return \s9e\TextFormatter\Unparser::unparse('<r>' . $node_xml . '</r>');
			}
			catch (\Exception $e)
			{
				// Fallback to internal unparser
			}
		}

		return $this->fallbackUnparseNode($node);
	}

	/**
	* Fallback unparser using s9e <s> and <e> tags
	*
	* @param \DOMNode $node
	* @return string
	*/
	protected function fallbackUnparseNode(\DOMNode $node)
	{
		$s_node = null;
		$e_node = null;
		$inner = '';

		foreach ($node->childNodes as $child)
		{
			if ($child->nodeType === XML_ELEMENT_NODE)
			{
				$name = strtolower($child->nodeName);
				if ($name === 's')
				{
					$s_node = $child;
					continue;
				}
				if ($name === 'e')
				{
					$e_node = $child;
					continue;
				}
				$inner .= $this->fallbackUnparseNode($child);
			}
			else if ($child->nodeType === XML_TEXT_NODE)
			{
				$inner .= $child->nodeValue;
			}
		}

		if ($s_node !== null)
		{
			$start = $s_node->textContent;
			$end = $e_node !== null ? $e_node->textContent : '';
			return $start . $inner . $end;
		}

		$tag = strtolower($node->nodeName);
		$attrs_str = '';
		if ($node->hasAttributes())
		{
			foreach ($node->attributes as $attr)
			{
				if (strtolower($attr->name) === $tag)
				{
					$attrs_str = '=' . $attr->value . $attrs_str;
				}
				else
				{
					$attrs_str .= ' ' . $attr->name . '="' . $attr->value . '"';
				}
			}
		}

		return '[' . $tag . $attrs_str . ']' . $inner . '[/' . $tag . ']';
	}

	/**
	* Normalize CSS color values (convert rgb/rgba to hex for phpBB [color=...] compatibility)
	*
	* @param string $color
	* @return string
	*/
	protected function normalizeColorValue($color)
	{
		$color = trim(html_entity_decode((string) $color, ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\"'");

		if (preg_match('/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*[\d.]+)?\s*\)$/i', $color, $m))
		{
			$r = max(0, min(255, (int) $m[1]));
			$g = max(0, min(255, (int) $m[2]));
			$b = max(0, min(255, (int) $m[3]));
			return sprintf('#%02x%02x%02x', $r, $g, $b);
		}

		if (preg_match('/^#([0-9a-f]{3})$/i', $color, $m))
		{
			return strtolower('#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2]);
		}

		if (preg_match('/^#[0-9a-f]{6}$/i', $color))
		{
			return strtolower($color);
		}

		return $color;
	}

	/**
	* Quote and escape a BBCode attribute value safely
	*
	* @param string $value
	* @return string
	*/
	protected function quoteBBCodeAttr($value)
	{
		$str = (string) $value;
		if (preg_match('/[\s\]="\\\\]/', $str))
		{
			$escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $str);
			return '"' . $escaped . '"';
		}
		return $str;
	}

	/**
	* Convert HTML nodes back to BBCode string
	*
	* @param \DOMNode $node
	* @return string
	*/
	protected function htmlNodeToBBCode(\DOMNode $node)
	{
		$bbcode = '';
		$block_tags = ['p', 'ul', 'ol', 'li', 'blockquote', 'pre', 'table', 'tbody', 'thead', 'tfoot', 'tr', 'td', 'th', 'hr', 'details', 'h1', 'h2', 'h3', 'h4', 'div'];
		$parent_tag = ($node->nodeType === XML_ELEMENT_NODE) ? strtolower($node->nodeName) : '';
		$is_list_or_table_container = in_array($parent_tag, ['ul', 'ol', 'table', 'tbody', 'thead', 'tfoot', 'tr'], true);

		foreach ($node->childNodes as $child)
		{
			if ($child->nodeType === XML_TEXT_NODE)
			{
				$val = $child->nodeValue;
				// Skip insignificant HTML indentation/newlines between block elements
				if (trim($val) === '' && strpos($val, "\n") !== false || ($is_list_or_table_container && trim($val) === ''))
				{
					continue;
				}
				if (trim($val) === '' && strpos($val, "\r") !== false)
				{
					continue;
				}
				if (trim($val) === '')
				{
					$prev_is_block = ($child->previousSibling !== null && $child->previousSibling->nodeType === XML_ELEMENT_NODE && in_array(strtolower($child->previousSibling->nodeName), $block_tags, true));
					$next_is_block = ($child->nextSibling !== null && $child->nextSibling->nodeType === XML_ELEMENT_NODE && in_array(strtolower($child->nextSibling->nodeName), $block_tags, true));
					if ($prev_is_block && $next_is_block)
					{
						continue;
					}
				}
				$bbcode .= $val;
				continue;
			}

			if ($child->nodeType === XML_ELEMENT_NODE)
			{
				$tag_name = strtolower($child->nodeName);

				// Skip summary element inside details/spoiler
				if ($tag_name === 'summary')
				{
					continue;
				}

				// Check for opaque envelope FIRST (lossless protected custom BBCode)
				if ($child->hasAttribute('data-opaque-payload') || $child->getAttribute('data-opaque-bbcode') === 'true')
				{
					$source = $this->getOpaqueCodec()->extractSourceFromNode($child);
					if ($source !== null)
					{
						$bbcode .= $source;
						continue;
					}
				}

				// Custom BBCode via data-bbcode
				if ($child->hasAttribute('data-bbcode'))
				{
					$tag = strtolower($child->getAttribute('data-bbcode'));
					$val = $child->getAttribute('data-bbcode-val');
					$attrs_json = $child->getAttribute('data-bbcode-attrs');

					$attr_str = '';
					if ($attrs_json)
					{
						$attrs = json_decode($attrs_json, true);
						if (is_array($attrs))
						{
							foreach ($attrs as $name => $value)
							{
								$name_lower = strtolower($name);
								if ($tag === 'color')
								{
									$attr_str = '=' . $this->normalizeColorValue($value);
								}
								else if ($tag === 'size' || $tag === 'align')
								{
									$attr_str = '=' . $value;
								}
								else if ($name_lower === $tag)
								{
									$formatted = $this->quoteBBCodeAttr($value);
									$attr_str = '=' . $formatted . $attr_str;
								}
								else
								{
									$escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $value);
									$attr_str .= ' ' . $name . '="' . $escaped . '"';
								}
							}
						}
					}
					else if ($val !== '')
					{
						if ($tag === 'color')
						{
							$attr_str = '=' . $this->normalizeColorValue($val);
						}
						else
						{
							$formatted = $this->quoteBBCodeAttr($val);
							$attr_str = '=' . $formatted;
						}
					}

					if ($tag === 'hr')
					{
						$bbcode .= '[hr]';
					}
					else if ($tag === 'attachment')
					{
						$filename = $child->getAttribute('data-filename');
						if ($filename === '')
						{
							$filename = trim($this->htmlNodeToBBCode($child));
						}
						$bbcode .= '[attachment' . $attr_str . ']' . $filename . '[/attachment]' . "\n";
					}
					else
					{
						// Check if template had an inner content container marked with data-bbcode-content
						$content_container = null;
						if ($child->hasChildNodes())
						{
							foreach ($child->getElementsByTagName('*') as $descendant)
							{
								if ($descendant->getAttribute('data-bbcode-content') === 'true')
								{
									$content_container = $descendant;
									break;
								}
							}
						}

						$inner_source = $content_container ?: $child;
						$inner_content = $this->htmlNodeToBBCode($inner_source);
						$rendered_tag = '[' . $tag . $attr_str . ']' . $inner_content . '[/' . $tag . ']';
						if ($tag !== 'align' && in_array($tag, ['h1', 'h2', 'h3', 'h4', 'p', 'div'], true))
						{
							$style = $child->getAttribute('style');
							if ($style && preg_match('/text-align:\s*([^;]+)/', $style, $matches))
							{
								$rendered_tag = '[align=' . trim($matches[1]) . ']' . $rendered_tag . '[/align]';
							}
						}
						$bbcode .= $rendered_tag;
					}
					continue;
				}

				switch ($tag_name)
				{
					case 'strong':
					case 'b':
						$bbcode .= '[b]' . $this->htmlNodeToBBCode($child) . '[/b]';
						break;

					case 'em':
					case 'i':
						$bbcode .= '[i]' . $this->htmlNodeToBBCode($child) . '[/i]';
						break;

					case 'u':
						$bbcode .= '[u]' . $this->htmlNodeToBBCode($child) . '[/u]';
						break;

					case 's':
					case 'del':
						$bbcode .= '[s]' . $this->htmlNodeToBBCode($child) . '[/s]';
						break;

					case 'blockquote':
						$author = $child->getAttribute('data-author');
						$author_attr = $author !== '' ? '="' . str_replace(['\\', '"'], ['\\\\', '\\"'], $author) . '"' : '';

						$extra_attrs = '';
						if ($child->hasAttribute('data-post-id'))
						{
							$extra_attrs .= ' post_id=' . (int) $child->getAttribute('data-post-id');
						}
						if ($child->hasAttribute('data-time'))
						{
							$extra_attrs .= ' time=' . (int) $child->getAttribute('data-time');
						}
						if ($child->hasAttribute('data-user-id'))
						{
							$extra_attrs .= ' user_id=' . (int) $child->getAttribute('data-user-id');
						}

						$clone = $child->cloneNode(true);
						$cites = $clone->getElementsByTagName('cite');
						while ($cites->length > 0)
						{
							$cite = $cites->item(0);
							$cite->parentNode->removeChild($cite);
						}

						$inner_bbcode = $this->htmlNodeToBBCode($clone);
						$inner_bbcode = trim($inner_bbcode);

						$bbcode .= '[quote' . $author_attr . $extra_attrs . ']' . $inner_bbcode . '[/quote]';
						break;

					case 'pre':
						$code_child = null;
						foreach ($child->childNodes as $sub_child)
						{
							if ($sub_child->nodeType === XML_ELEMENT_NODE && strtolower($sub_child->nodeName) === 'code')
							{
								$code_child = $sub_child;
								break;
							}
						}
						if ($code_child)
						{
							$bbcode .= '[code]' . $code_child->textContent . '[/code]';
						}
						else
						{
							$bbcode .= '[code]' . $child->textContent . '[/code]';
						}
						break;

					case 'code':
						// Preserve inline [c] BBCode when standalone <code> is pasted/converted
						if ($this->getCatalog()->getDefinition('c') !== null)
						{
							$bbcode .= '[c]' . $child->textContent . '[/c]';
						}
						else
						{
							$bbcode .= '[code]' . $child->textContent . '[/code]';
						}
						break;

					case 'ul':
						$bbcode .= '[list]' . $this->htmlNodeToBBCode($child) . '[/list]';
						break;

					case 'ol':
						$type = $child->getAttribute('type');
						if ($type)
						{
							$map = [
								'1'           => '1',
								'decimal'     => '1',
								'a'           => 'a',
								'lower-alpha' => 'a',
								'A'           => 'A',
								'upper-alpha' => 'A',
								'i'           => 'i',
								'lower-roman' => 'i',
								'I'           => 'I',
								'upper-roman' => 'I',
							];
							$marker = isset($map[$type]) ? $map[$type] : $type;
							$bbcode .= '[list=' . $marker . ']' . $this->htmlNodeToBBCode($child) . '[/list]';
						}
						else
						{
							$bbcode .= '[list=1]' . $this->htmlNodeToBBCode($child) . '[/list]';
						}
						break;

					case 'li':
						// TipTap wraps list item text in <p>, which already appends a trailing newline
						$inner = rtrim($this->htmlNodeToBBCode($child), "\r\n");
						$bbcode .= '[*]' . $inner . "\n";
						break;

					case 'a':
						$href = trim($child->getAttribute('href'));
						$content = $this->htmlNodeToBBCode($child);
						if ($href === '' || preg_match('/^(?:javascript|vbscript|data):/i', $href) || strpos($href, ']') !== false)
						{
							$bbcode .= $content;
						}
						else if ($href === $content)
						{
							$bbcode .= '[url]' . $href . '[/url]';
						}
						else
						{
							$bbcode .= '[url=' . $href . ']' . $content . '[/url]';
						}
						break;

					case 'img':
						if ($child->getAttribute('data-smiley'))
						{
							$bbcode .= $child->getAttribute('data-smiley');
						}
						else if (
							(preg_match('/\b(?:emoji|twemoji)\b/i', $child->getAttribute('class')) ||
							 preg_match('/(?:twemoji|\/emoji\/)/i', $child->getAttribute('src'))) &&
							$child->getAttribute('alt') !== ''
						)
						{
							$bbcode .= $child->getAttribute('alt');
						}
						else
						{
							$img_bbcode = '[img]' . $child->getAttribute('src') . '[/img]';
							$style = $child->getAttribute('style');
							if ($style && preg_match('/text-align:\s*([^;]+)/', $style, $matches))
							{
								$img_bbcode = '[align=' . trim($matches[1]) . ']' . $img_bbcode . '[/align]';
							}
							$bbcode .= $img_bbcode;
						}
						break;

					case 'p':
						$style = $child->getAttribute('style');
						$inner = $this->htmlNodeToBBCode($child);
						$inner = rtrim($inner, "\r\n");
						if ($style && preg_match('/text-align:\s*([^;]+)/', $style, $matches))
						{
							$align = trim($matches[1]);
							$bbcode .= '[align=' . $align . ']' . $inner . '[/align]' . "\n";
						}
						else
						{
							$bbcode .= $inner . "\n";
						}
						break;

					case 'br':
						$bbcode .= "\n";
						break;

					case 'span':
						$style = $child->getAttribute('style');
						$inner = $this->htmlNodeToBBCode($child);

						if (preg_match('/(?:^|;)\s*color:\s*([^;]+)/i', $style, $matches))
						{
							$color = $this->normalizeColorValue($matches[1]);
							if ($color !== '')
							{
								$inner = '[color=' . $color . ']' . $inner . '[/color]';
							}
						}

						if (preg_match('/font-size:\s*(\d+)%/', $style, $matches))
						{
							$size = $matches[1];
							$inner = '[size=' . $size . ']' . $inner . '[/size]';
						}
						else if (preg_match('/font-size:\s*(\d+)px/', $style, $matches))
						{
							$px = $matches[1];
							$percentage = round(($px / 12) * 100);
							$inner = '[size=' . $percentage . ']' . $inner . '[/size]';
						}

						if ($style && preg_match('/text-align:\s*([^;]+)/', $style, $matches))
						{
							$align = trim($matches[1]);
							$inner = '[align=' . $align . ']' . $inner . '[/align]';
						}

						$bbcode .= $inner;
						break;

					case 'div':
						$style = $child->getAttribute('style');
						if ($child->getAttribute('class') === 'codebox')
						{
							$code_el = $child->getElementsByTagName('code')->item(0);
							if ($code_el)
							{
								$inner = '[code]' . $code_el->textContent . '[/code]';
							}
							else
							{
								$inner = '[code]' . $this->htmlNodeToBBCode($child) . '[/code]';
							}
						}
						else
						{
							$inner = $this->htmlNodeToBBCode($child);
						}

						if ($style && preg_match('/text-align:\s*([^;]+)/', $style, $matches))
						{
							$align = trim($matches[1]);
							$bbcode .= '[align=' . $align . ']' . $inner . '[/align]';
						}
						else
						{
							$bbcode .= $inner;
						}
						break;

					case 'h1':
					case 'h2':
					case 'h3':
					case 'h4':
						$tag = strtolower($tag_name);
						$style = $child->getAttribute('style');
						$inner = $this->htmlNodeToBBCode($child);
						if ($style && preg_match('/text-align:\s*([^;]+)/', $style, $matches))
						{
							$align = trim($matches[1]);
							$bbcode .= '[align=' . $align . '][' . $tag . ']' . $inner . '[/' . $tag . '][/align]';
						}
						else
						{
							$bbcode .= '[' . $tag . ']' . $inner . '[/' . $tag . ']';
						}
						break;

					case 'mark':
						$bbcode .= '[highlight]' . $this->htmlNodeToBBCode($child) . '[/highlight]';
						break;

					case 'sup':
					case 'sub':
						$tag = strtolower($tag_name);
						$bbcode .= '[' . $tag . ']' . $this->htmlNodeToBBCode($child) . '[/' . $tag . ']';
						break;

					case 'table':
						$bbcode .= '[table]' . $this->htmlNodeToBBCode($child) . '[/table]';
						break;

					case 'tr':
						$bbcode .= '[tr]' . $this->htmlNodeToBBCode($child) . '[/tr]';
						break;

					case 'th':
					case 'td':
						$bbcode .= '[td]' . $this->htmlNodeToBBCode($child) . '[/td]';
						break;

					case 'hr':
						$bbcode .= '[hr]';
						break;

					default:
						$bbcode .= $this->htmlNodeToBBCode($child);
						break;
				}
			}
		}

		return $bbcode;
	}

	/**
	* Resolve smiley code to url path
	*
	* @param string $code
	* @return string
	*/
	protected function getSmileyUrl($code)
	{
		if ($this->smilies_cache === null)
		{
			$this->smilies_cache = [];
			$table = $this->smilies_table ?: (defined('SMILIES_TABLE') ? SMILIES_TABLE : '');

			if ($table)
			{
				try
				{
					$sql = 'SELECT code, smiley_url FROM ' . $table;
					$result = $this->db->sql_query($sql, 3600);
					while ($row = $this->db->sql_fetchrow($result))
					{
						$this->smilies_cache[$row['code']] = $row['smiley_url'];
					}
					$this->db->sql_freeresult($result);
				}
				catch (\Exception $e)
				{
					// Silence error and use defaults if db is not connected
				}
			}
		}

		if (isset($this->smilies_cache[$code]))
		{
			$smilies_path = isset($this->config['smilies_path']) ? $this->config['smilies_path'] : 'images/smilies';
			$script_path = isset($this->config['script_path']) ? rtrim($this->config['script_path'], '/') : '';
			return $script_path . '/' . $smilies_path . '/' . $this->smilies_cache[$code];
		}

		return '';
	}

	/**
	* Get active custom BBCodes configured in phpBB for display on posting
	*
	* @return array
	*/
	public function getCustomBBCodes()
	{
		$excluded = [
			'b', 'i', 'u', 's', 'quote', 'code', 'list', 'img', 'url', 'flash', 'size', 'color', 'email',
			'align', 'h1', 'h2', 'h3', 'h4', 'highlight', 'sub', 'sup', 'hr', 'table', 'tr', 'td', 'attachment', 'spoiler'
		];

		$posting_bbcodes = [];
		$catalog_list = $this->getCatalog()->getPostingBbcodesList();

		foreach ($catalog_list as $data)
		{
			$clean_tag = $data['tag'];
			if (!in_array($clean_tag, $excluded))
			{
				$schema = isset($data['schema']) ? $data['schema'] : [];
				$has_val = (!empty($schema['default_attr']) || !empty($schema['attributes']));

				$posting_bbcodes[] = [
					'id'          => $data['id'],
					'name'        => $clean_tag,
					'tag'         => $clean_tag,
					'raw_tag'     => isset($data['raw_tag']) ? $data['raw_tag'] : $clean_tag,
					'helpline'    => !empty($data['helpline']) ? $data['helpline'] : '[' . $clean_tag . ']',
					'has_val'     => $has_val,
					'tpl'         => $data['tpl'],
					'match'       => $data['match'],
					'is_block'    => !empty($data['is_block']),
					'fingerprint' => isset($data['fingerprint']) ? $data['fingerprint'] : '',
					'schema'      => $schema,
				];
			}
		}
		return $posting_bbcodes;
	}
}
