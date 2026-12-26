<?php
/**
* Minimal type stubs so PHPStan can analyse the extension standalone without a full phpBB checkout.
*/

namespace {
	define('IN_PHPBB', true);
	define('BBCODES_TABLE', 'phpbb_bbcodes');
	define('SMILIES_TABLE', 'phpbb_smilies');
	define('BBCODE_LIMIT', 1511);
	define('NUM_CORE_BBCODES', 12);
	define('PHPBB_ROOT_PATH', './');

	function append_sid($url, $params = false, $is_amp = true, $session_id = false, $is_route = false) { return ''; }
	function add_form_key($form_name, $template_variable_suffix = '') {}
	function check_form_key($form_name, $timespan = false) { return true; }
	function confirm_box($check, $title = '', $hidden = '', $html_body = 'confirm_body.html', $u_action = '', $u_action_no = '') { return false; }
	function generate_link_hash($link_event) { return ''; }
	function check_link_hash($token, $link_event) { return true; }
	function adm_back_link($u_action) { return ''; }
	function utf8_clean_string($text) { return $text; }

	class acp_bbcodes
	{
		public function build_regexp(&$bbcode_match, &$bbcode_tpl, &$bbcode_helpline = '') { return []; }
	}
}

namespace phpbb\auth {
	class auth
	{
		public function acl_get($opt, $f = 0) { return false; }
		public function acl_getf_global($opt) { return false; }
	}
}

namespace phpbb\cache\driver {
	interface driver_interface
	{
		public function get($var_name);
		public function destroy($var_name, $table = '');
	}
}

namespace phpbb\config {
	class config implements \ArrayAccess
	{
		#[\ReturnTypeWillChange] public function offsetExists($offset) { return false; }
		#[\ReturnTypeWillChange] public function offsetGet($offset) { return null; }
		#[\ReturnTypeWillChange] public function offsetSet($offset, $value) {}
		#[\ReturnTypeWillChange] public function offsetUnset($offset) {}
		public function set($key, $new_value, $use_cache = true) {}
	}
}

namespace phpbb\controller {
	class helper
	{
		public function route($route, array $params = [], $is_amp = true, $session_id = false, $reference_type = 1) { return ''; }
	}
}

namespace phpbb\routing {
	class helper
	{
		public function route($route, array $params = [], $is_amp = true, $session_id = false, $reference_type = 1) { return ''; }
	}
}

namespace phpbb\db\driver {
	interface driver_interface
	{
		public function sql_query($query = '', $cache_ttl = 0);
		public function sql_fetchrow($query_id = false);
		public function sql_fetchfield($fieldname, $rownum = false, $query_id = false);
		public function sql_freeresult($query_id = false);
		public function sql_escape($msg);
		public function sql_build_array($query, $assoc_ary = false);
		public function sql_in_set($field, $array, $negate = false, $allow_empty_set = false);
		public function sql_multi_insert($table, $sql_ary);
	}
}

namespace phpbb\db\migration {
	abstract class migration
	{
		/** @var \phpbb\config\config */ protected $config;
		/** @var \phpbb\db\driver\driver_interface */ protected $db;
		/** @var \phpbb\db\tools\tools_interface */ protected $db_tools;
		/** @var string */ protected $table_prefix;
		/** @var string */ protected $phpbb_root_path;
		/** @var string */ protected $php_ext;
		public static function depends_on() { return []; }
		public function effectively_installed() { return false; }
		public function update_schema() { return []; }
		public function revert_schema() { return []; }
		public function update_data() { return []; }
		public function revert_data() { return []; }
	}
	abstract class container_aware_migration extends migration
	{
		/** @var \Symfony\Component\DependencyInjection\ContainerInterface */ protected $container;
	}
}

namespace phpbb\db\tools {
	interface tools_interface
	{
		public function sql_column_exists($table_name, $column_name);
	}
}

namespace phpbb\event {
	class data implements \ArrayAccess
	{
		#[\ReturnTypeWillChange] public function offsetExists($offset) { return false; }
		#[\ReturnTypeWillChange] public function offsetGet($offset) { return null; }
		#[\ReturnTypeWillChange] public function offsetSet($offset, $value) {}
		#[\ReturnTypeWillChange] public function offsetUnset($offset) {}
	}
}

namespace phpbb\language {
	class language
	{
		public function add_lang($lang_set, $ext_name = null) {}
		public function is_set($key) { return false; }
		public function lang(...$args) { return ''; }
	}
}

namespace phpbb\log {
	interface log_interface
	{
		public function add($mode, $user_id, $log_ip, $log_operation, $log_time = false, $additional_data = []);
	}
}

namespace phpbb\request {
	interface request_interface
	{
		public function variable($var_name, $default, $multibyte = false, $super_global = 0);
		public function raw_variable($var_name, $default, $super_global = 0);
		public function is_set_post($name);
		public function is_ajax();
	}
}

namespace phpbb\template {
	interface template
	{
		public function assign_vars(array $vararray);
		public function assign_block_vars($blockname, array $vararray);
	}
}

namespace phpbb\textformatter {
	interface parser_interface
	{
		public function parse($text);
	}
	interface renderer_interface
	{
		public function render($text);
	}
	interface utils_interface
	{
		public function unparse($xml);
	}
}

namespace phpbb\textformatter\s9e {
	class factory
	{
		public function regenerate() { return []; }
		public function invalidate() {}
	}
}

namespace phpbb {
	class user
	{
		/** @var array */ public $data = [];
		/** @var string */ public $ip = '';
		/** @var array */ public $style = [];
	}
}

namespace s9e\TextFormatter {
	class Renderer
	{
		public function render($xml) { return ''; }
	}
	class Unparser
	{
		public static function unparse($xml) { return ''; }
	}
}

namespace Symfony\Component\DependencyInjection {
	interface ContainerInterface
	{
		public function get($id);
		public function has($id);
	}
}

namespace Symfony\Component\EventDispatcher {
	interface EventSubscriberInterface
	{
		public static function getSubscribedEvents();
	}
}

namespace Symfony\Component\HttpFoundation {
	class Response
	{
		public function __construct($content = '', int $status = 200, array $headers = []) {}
	}
	class JsonResponse extends Response
	{
		public function __construct($data = null, int $status = 200, array $headers = [], bool $json = false) {}
	}
}
