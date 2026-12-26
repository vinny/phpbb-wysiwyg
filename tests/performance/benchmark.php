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
	public function parse($text) { return '<t>' . htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</t>'; }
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
	new BenchParser(),
	new BenchRenderer(),
	new \vinny\wysiwyg\text_formatter\opaque_bbcode_codec(),
	new BenchLanguage()
);

$sizes = [
	'1 KB' => 1024,
	'20 KB' => 20 * 1024,
	'100 KB' => 100 * 1024,
	'300 KB' => 300 * 1024,
	'512 KB' => 512 * 1024,
];

$chunk = '<B>Lorem ipsum</B> dolor sit amet, <I>consectetur</I> adipiscing elit. ';

echo sprintf("%-10s | %12s | %14s | %14s\n", 'Payload', 'toHtml (ms)', 'toBBCode (ms)', 'Peak Mem (KB)');
echo str_repeat('-', 60) . "\n";

foreach ($sizes as $label => $target_bytes)
{
	$repeat = max(1, (int) ceil($target_bytes / strlen($chunk)));
	$xml = '<r>' . substr(str_repeat($chunk, $repeat), 0, $target_bytes) . '</r>';

	gc_collect_cycles();
	$mem_before = memory_get_usage(false);

	$t0 = microtime(true);
	$html = $converter->toHtml($xml, true);
	$to_html_ms = (microtime(true) - $t0) * 1000;

	$t1 = microtime(true);
	$bbcode = $converter->toBBCode($html);
	$to_bbcode_ms = (microtime(true) - $t1) * 1000;

	$mem_delta_kb = max(0, memory_get_peak_usage(false) - $mem_before) / 1024;

	echo sprintf("%-10s | %12.2f | %14.2f | %14.1f\n", $label, $to_html_ms, $to_bbcode_ms, $mem_delta_kb);

	unset($xml, $html, $bbcode);
}
