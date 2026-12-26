<?php
/**
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

namespace vinny\wysiwyg\text_formatter;

class opaque_bbcode_codec
{
	const SCHEMA_VERSION = 1;
	const KIND = 'opaque_bbcode';
	const MAX_SOURCE_LENGTH = 262144; // 256 KB limit per BBCode chunk

	/**
	* Create an opaque envelope array
	*
	* @param string $source
	* @param string $displayName
	* @param bool $isBlock
	* @param string $fingerprint
	* @param string $renderedHtml Optional sanitized HTML preview for visual rendering in editor
	* @return array
	*/
	public function createEnvelope($source, $displayName, $isBlock = false, $fingerprint = '', $renderedHtml = '')
	{
		$envelope = [
			'version' => self::SCHEMA_VERSION,
			'kind' => self::KIND,
			'source' => (string) $source,
			'displayName' => (string) $displayName,
			'isBlock' => (bool) $isBlock,
			'definitionFingerprint' => (string) $fingerprint,
		];

		if ($renderedHtml !== '')
		{
			$envelope['renderedHtml'] = $this->sanitizeRenderedHtml((string) $renderedHtml);
		}

		return $envelope;
	}

	/**
	* Sanitize server-rendered BBCode HTML for safe live preview inside the WYSIWYG editor
	* Uses DOMDocument to strip dangerous tags, event handlers, srcdoc, and unsafe URIs.
	*
	* @param string $html
	* @return string
	*/
	public function sanitizeRenderedHtml($html)
	{
		if (!is_string($html) || trim($html) === '')
		{
			return '';
		}

		$dom = new \DOMDocument('1.0', 'UTF-8');
		$prev_errors = libxml_use_internal_errors(true);
		try
		{
			$wrapped = '<div>' . $html . '</div>';
			$loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>' . $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
		}
		finally
		{
			libxml_clear_errors();
			libxml_use_internal_errors($prev_errors);
		}

		if (!$loaded || !$dom->documentElement)
		{
			return '';
		}

		$blocked_tags = ['script', 'style', 'iframe', 'object', 'embed', 'applet', 'base', 'meta', 'link', 'form', 'svg', 'math'];
		$url_attrs = ['href', 'src', 'action', 'formaction', 'xlink:href', 'poster'];

		$xpath = new \DOMXPath($dom);
		foreach ($blocked_tags as $tag)
		{
			$nodes = $xpath->query('//' . $tag);
			if ($nodes === false)
			{
				continue;
			}
			// Remove in reverse order so live node list shifts never skip elements
			for ($i = $nodes->length - 1; $i >= 0; $i--)
			{
				$node = $nodes->item($i);
				if ($node && $node->parentNode)
				{
					$node->parentNode->removeChild($node);
				}
			}
		}

		$elements = $xpath->query('//*');
		if ($elements !== false)
		{
			foreach ($elements as $el)
			{
				if (!$el instanceof \DOMElement || !$el->hasAttributes())
				{
					continue;
				}
				$to_remove = [];
				$to_neutralize = [];
				foreach ($el->attributes as $attr)
				{
					$name = strtolower($attr->nodeName);
					$val = trim(html_entity_decode($attr->nodeValue, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

					if (strpos($name, 'on') === 0 || $name === 'srcdoc')
					{
						$to_remove[] = $attr->nodeName;
					}
					else if ($name === 'srcset' && $val !== '')
					{
						$safe_entries = [];
						foreach (explode(',', $val) as $entry)
						{
							$entry = trim($entry);
							if ($entry === '')
							{
								continue;
							}
							$url_part = preg_split('/\s+/', $entry)[0];
							$is_rel = ($url_part[0] === '/' || $url_part[0] === '#' || $url_part[0] === '?' || strncmp($url_part, './', 2) === 0 || strncmp($url_part, '../', 3) === 0);
							$is_safe = (bool) preg_match('/^(?:https?|mailto):/i', preg_replace('/[\s\x00-\x1f]+/', '', $url_part));
							$has_sch = (bool) preg_match('/^[a-z][a-z0-9+.\-]*:/i', preg_replace('/[\s\x00-\x1f]+/', '', $url_part));
							if ($is_rel || ($has_sch && $is_safe))
							{
								$safe_entries[] = $entry;
							}
						}
						if (empty($safe_entries))
						{
							$to_remove[] = $attr->nodeName;
						}
						else
						{
							$el->setAttribute($attr->nodeName, implode(', ', $safe_entries));
						}
					}
					else if (in_array($name, $url_attrs, true) && $val !== '')
					{
						$is_relative = ($val[0] === '/' || $val[0] === '#' || $val[0] === '?' || strncmp($val, './', 2) === 0 || strncmp($val, '../', 3) === 0);
						$is_safe_scheme = (bool) preg_match('/^(?:https?|mailto):/i', $val);
						$has_scheme = (bool) preg_match('/^[a-z][a-z0-9+.\-]*:/i', preg_replace('/[\s\x00-\x1f]+/', '', $val));

						if (!$is_relative && $has_scheme && !$is_safe_scheme)
						{
							$to_neutralize[] = $attr->nodeName;
						}
					}
					else if ($name === 'style' && preg_match('/expression\s*\(|javascript\s*:|vbscript\s*:|url\s*\(\s*["\']?\s*(?:javascript|vbscript|data)\s*:/i', $val))
					{
						$to_remove[] = $attr->nodeName;
					}
				}

				foreach ($to_remove as $attr_name)
				{
					$el->removeAttribute($attr_name);
				}
				foreach ($to_neutralize as $attr_name)
				{
					$el->setAttribute($attr_name, '#');
				}
			}
		}

		$out = '';
		foreach ($dom->documentElement->childNodes as $child)
		{
			$out .= $dom->saveHTML($child);
		}

		return trim($out);
	}

	/**
	* Encode envelope payload array to a safe Base64 JSON string
	*
	* @param array $payload
	* @return string
	* @throws \InvalidArgumentException
	*/
	public function encodePayload(array $payload)
	{
		if (!isset($payload['version']) || $payload['version'] !== self::SCHEMA_VERSION)
		{
			throw new \InvalidArgumentException('Invalid envelope schema version.');
		}

		if (!isset($payload['kind']) || $payload['kind'] !== self::KIND)
		{
			throw new \InvalidArgumentException('Invalid envelope kind.');
		}

		if (!isset($payload['source']) || !is_string($payload['source']))
		{
			throw new \InvalidArgumentException('Envelope source must be a string.');
		}

		if (strlen($payload['source']) > self::MAX_SOURCE_LENGTH)
		{
			throw new \InvalidArgumentException('Envelope source exceeds maximum allowed size.');
		}

		if (!isset($payload['displayName']) || !is_string($payload['displayName']))
		{
			throw new \InvalidArgumentException('Envelope displayName must be a string.');
		}

		// Ensure valid UTF-8
		if (function_exists('mb_check_encoding') && !mb_check_encoding($payload['source'], 'UTF-8'))
		{
			throw new \InvalidArgumentException('Envelope source is not valid UTF-8.');
		}

		$json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		if ($json === false)
		{
			throw new \InvalidArgumentException('Failed to JSON encode envelope payload.');
		}

		return base64_encode($json);
	}

	/**
	* Decode and strictly validate a Base64 JSON envelope payload
	*
	* @param string $raw
	* @return array|null Null if invalid or corrupt
	*/
	public function decodePayload($raw)
	{
		if (!is_string($raw) || $raw === '')
		{
			return null;
		}

		// Base64 decode strictly
		$json = base64_decode($raw, true);
		if ($json === false)
		{
			return null;
		}

		$data = json_decode($json, true);
		if (!is_array($data))
		{
			return null;
		}

		if (!isset($data['version']) || $data['version'] !== self::SCHEMA_VERSION)
		{
			return null;
		}

		if (!isset($data['kind']) || $data['kind'] !== self::KIND)
		{
			return null;
		}

		if (!isset($data['source']) || !is_string($data['source']))
		{
			return null;
		}

		if (strlen($data['source']) > self::MAX_SOURCE_LENGTH)
		{
			return null;
		}

		if (!isset($data['displayName']) || !is_string($data['displayName']))
		{
			return null;
		}

		if (function_exists('mb_check_encoding') && !mb_check_encoding($data['source'], 'UTF-8'))
		{
			return null;
		}

		$result = [
			'version' => $data['version'],
			'kind' => $data['kind'],
			'source' => $data['source'],
			'displayName' => $data['displayName'],
			'isBlock' => !empty($data['isBlock']),
			'definitionFingerprint' => isset($data['definitionFingerprint']) && is_string($data['definitionFingerprint']) ? $data['definitionFingerprint'] : '',
		];

		if (isset($data['renderedHtml']) && is_string($data['renderedHtml']))
		{
			$result['renderedHtml'] = $data['renderedHtml'];
		}

		return $result;
	}

	/**
	* Create a DOM element representing the opaque envelope for HTML/TipTap
	*
	* @param \DOMDocument $dom
	* @param array $payload
	* @return \DOMElement
	*/
	public function renderEnvelopeElement(\DOMDocument $dom, array $payload)
	{
		$isBlock = !empty($payload['isBlock']);
		$tag = $isBlock ? 'div' : 'span';
		$encoded = $this->encodePayload($payload);

		$element = $dom->createElement($tag);
		$element->setAttribute('data-opaque-bbcode', 'true');
		$element->setAttribute('data-opaque-payload', $encoded);

		$class = 'wysiwyg-opaque-bbcode';
		if ($isBlock)
		{
			$class .= ' wysiwyg-opaque-bbcode--block';
		}
		$element->setAttribute('class', $class);
		$element->setAttribute('contenteditable', 'false');

		// Safe textual presentation for fallback viewing / non-Tiptap preview
		$display_name = $payload['displayName'] !== '' ? $payload['displayName'] : 'bbcode';
		$element->textContent = '[' . $display_name . ']';

		return $element;
	}

	/**
	* Extract original BBCode source from a DOMNode if it contains an opaque envelope
	*
	* @param \DOMNode $node
	* @return string|null Null if not an opaque envelope or invalid
	* @throws \InvalidArgumentException If payload is present but corrupted/invalid
	*/
	public function extractSourceFromNode(\DOMNode $node)
	{
		if ($node->nodeType !== XML_ELEMENT_NODE)
		{
			return null;
		}

		/** @var \DOMElement $node */
		if (!$node->hasAttribute('data-opaque-payload') && $node->getAttribute('data-opaque-bbcode') !== 'true')
		{
			return null;
		}

		$payload_str = $node->getAttribute('data-opaque-payload');
		$payload = $this->decodePayload($payload_str);

		if ($payload === null)
		{
			throw new \InvalidArgumentException('Corrupted or invalid opaque BBCode envelope payload.');
		}

		return $payload['source'];
	}
}
