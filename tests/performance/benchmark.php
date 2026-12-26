<?php
/**
*
* Performance benchmark script for converter::toHtml() and converter::toBBCode().
* Usage: php tests/performance/benchmark.php
*
* @package extension vinny/wysiwyg
* @copyright (c) 2026 Vinny
* @license http://opensource.org/licenses/gpl-license.php GNU Public License
*
*/

if (PHP_SAPI !== 'cli')
{
	exit("This script must be run from the command line.\n");
}

spl_autoload_register(function ($class) {
	$prefix = 'vinny\\wysiwyg\\';
	if (strncmp($class, $prefix, strlen($prefix)) !== 0)
	{
		return;
	}
	$relative = str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
	$file = dirname(__DIR__, 2) . '/' . $relative;
	if (is_file($file))
	{
		require $file;
	}
});

class BenchDB
{
	public function sql_query($sql, $cache_ttl = 0) { return true; }
	public function sql_fetchrow($result) { return false; }
	public function sql_freeresult($result) {}
}

class BenchParser
{
	public function parse($text)
	{
		$xml = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
		$xml = preg_replace('/\[b\](.*?)\[\/b\]/is', '<B>$1</B>', $xml);
		$xml = preg_replace('/\[i\](.*?)\[\/i\]/is', '<I>$1</I>', $xml);
		$xml = preg_replace('/\[color=([#a-z0-9]+)\](.*?)\[\/color\]/is', '<COLOR color="$1">$2</COLOR>', $xml);
		return '<r>' . $xml . '</r>';
	}
}

class BenchRenderer
{
	public function render($xml) { return $xml; }
}

class BenchLanguage
{
	public function is_set($key) { return false; }
	public function lang($key) { return $key; }
}

$converter = new \vinny\wysiwyg\text_formatter\converter(
	new BenchDB(),
	[],
	'./',
	new BenchParser(),
	new BenchLanguage(),
	'',
	'',
	null,
	new \vinny\wysiwyg\text_formatter\opaque_bbcode_codec(),
	null,
	new BenchRenderer()
);

$sizes = [
	'1 KB' => 1024,
	'20 KB' => 20 * 1024,
	'100 KB' => 100 * 1024,
	'300 KB' => 300 * 1024,
	'512 KB' => 512 * 1024,
];

$bbcode_chunk = '[b]Lorem ipsum[/b] dolor sit amet, [i]consectetur[/i] [color=#ff0000]adipiscing[/color] elit. ';

echo sprintf("%-10s | %14s | %14s | %14s\n", 'Payload', 'BBCode->HTML', 'HTML->BBCode', 'Peak Mem (KB)');
echo str_repeat('-', 62) . "\n";

foreach ($sizes as $label => $target_bytes)
{
	$repeat = max(1, (int) ceil($target_bytes / strlen($bbcode_chunk)));
	$bbcode_input = substr(str_repeat($bbcode_chunk, $repeat), 0, $target_bytes);

	gc_collect_cycles();
	$mem_before = memory_get_usage(false);

	// Measure the full default untrusted path (parser + XML -> HTML)
	$t0 = microtime(true);
	$html = $converter->toHtml($bbcode_input, false);
	$to_html_ms = (microtime(true) - $t0) * 1000;

	// Measure DOM + HTML -> BBCode reconstruction
	$t1 = microtime(true);
	$bbcode_out = $converter->toBBCode($html);
	$to_bbcode_ms = (microtime(true) - $t1) * 1000;

	$mem_delta_kb = max(0, memory_get_peak_usage(false) - $mem_before) / 1024;

	echo sprintf("%-10s | %11.2f ms | %11.2f ms | %14.1f\n", $label, $to_html_ms, $to_bbcode_ms, $mem_delta_kb);

	unset($bbcode_input, $html, $bbcode_out);
}
