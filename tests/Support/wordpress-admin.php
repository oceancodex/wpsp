<?php

/**
 * Các hàm và lớp WordPress tối thiểu mà trang quản trị gọi tới, để test không cần cài WordPress.
 * Chỉ nạp trong test chạy ở tiến trình riêng (#[RunTestsInSeparateProcesses]), vì các test khác không được thấy những hàm này.
 *
 * "caps": quyền của người đang đăng nhập. "multisite": website có nhiều site con hay không.
 */
$GLOBALS['fake_wp'] = ['caps' => [], 'multisite' => false];

/** wp_die() của WordPress dừng request, ở đây ném exception. */
class FakeWpDie extends RuntimeException {}

/** Chuyển trang luôn đi kèm exit, ở đây ném exception, message là địa chỉ. */
class FakeWpRedirect extends RuntimeException {}

class WP_List_Table {

	public $_args = ['plural' => 'items'];

	public function current_action() {
		return $_REQUEST['action'] ?? false;
	}

	public function get_items_per_page($option, $default = 20) {
		return $default;
	}

	public function row_actions($actions) {
		return implode(' | ', $actions);
	}

}

function wp_die($message = '', $title = '', $args = []) {
	throw new FakeWpDie(strip_tags($message), $args['response'] ?? 500);
}

function is_multisite() {
	return $GLOBALS['fake_wp']['multisite'];
}

function current_user_can($capability) {
	return in_array($capability, $GLOBALS['fake_wp']['caps'], true);
}

function wp_verify_nonce($nonce, $action) {
	return $nonce === "nonce-$action";
}

function sanitize_text_field($text) {
	return trim(strip_tags((string)$text));
}

function wp_unslash($value) {
	return $value;
}

function absint($value) {
	return abs((int)$value);
}

function add_action() {}

function add_filter($hook = '', $callback = null) {
	$GLOBALS['fake_wp']['filters'][$hook] = $callback;
}

function is_admin() {
	return true;
}

function wp_doing_ajax() {
	return false;
}

function wp_doing_cron() {
	return false;
}

function is_user_logged_in() {
	return true;
}

function admin_url($path = '') {
	return 'http://localhost/wp-admin/' . $path;
}

function add_query_arg($args, $url) {
	return $url . (str_contains($url, '?') ? '&' : '?') . urldecode(http_build_query($args));
}

function wp_nonce_url($url, $action) {
	return esc_html(add_query_arg(['_wpnonce' => "nonce-$action"], $url));
}

function wp_safe_redirect($url) {
	throw new FakeWpRedirect($url);
}

function wp_redirect($url) {
	throw new FakeWpRedirect($url);
}

function do_action() {}

function status_header() {}

function nocache_headers() {}

function esc_html($text) {
	return htmlspecialchars((string)$text, ENT_QUOTES);
}

class WP_Post {

	public $ID;
	public $post_type   = 'post';
	public $post_parent = 0;

	public function __construct($post) {
		foreach (get_object_vars($post) as $key => $value) {
			$this->$key = $value;
		}
	}

}

function get_query_var($name, $default = '') {
	return $GLOBALS['fake_wp']['query_vars'][$name] ?? $default;
}

function get_plugin_data() {
	return ['Name' => $GLOBALS['fake_wp']['plugin_name'] ?? ''];
}

function plugin_basename($file) {
	return basename(dirname($file)) . '/' . basename($file);
}

function wp_nonce_field($action) {
	echo '<input type="hidden" name="_wpnonce" value="' . wp_create_nonce($action) . '"/>';
}

function wp_create_nonce($action) {
	return "nonce-$action";
}

function wp_specialchars_decode($text, $quoteStyle = ENT_NOQUOTES) {
	return htmlspecialchars_decode($text, $quoteStyle);
}

/** wp_send_json() của WordPress dừng request, ở đây ném exception, code là mã HTTP. */
class FakeJsonResponse extends RuntimeException {}

function wp_send_json($response, $status_code = null) {
	throw new FakeJsonResponse($response['message'] ?? '', $status_code ?? 200);
}

function wp_localize_script($handle, $name, $data) {
	$GLOBALS['fake_wp']['localized'][$name] = $data;
}
