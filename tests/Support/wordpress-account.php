<?php

/**
 * Các hàm WordPress tối thiểu mà luồng tài khoản gọi tới, để test không cần cài WordPress.
 * Chỉ nạp trong test chạy ở tiến trình riêng (#[RunTestsInSeparateProcesses]), vì các test khác không được thấy những hàm này.
 */

/** wp_send_json() của WordPress dừng request, ở đây ném exception để test đọc được kết quả. */
class FakeJsonResponse extends RuntimeException {

	public function __construct(public array $json, public int $status) {
		parent::__construct($json['message'] ?? '');
	}

}

class WP_REST_Request {

	public function __construct(private array $params = []) {}

	public function get_param($key) {
		return $this->params[$key] ?? null;
	}

	public function get_params() {
		return $this->params;
	}

}

class WP_REST_Response {

	public function __construct(public $data = null, public int $status = 200) {}

}

function wp_send_json($response, $status_code = null) {
	throw new FakeJsonResponse(json_decode(json_encode($response), true), $status_code ?? 200);
}

function home_url($path = '') {
	return 'http://localhost' . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function add_query_arg($args, $url) {
	return $url . (str_contains($url, '?') ? '&' : '?') . urldecode(http_build_query($args));
}

function current_user_can($capability) {
	return false;
}

function sanitize_text_field($text) {
	return trim(strip_tags((string)$text));
}

/** Nonce đúng trong test là "nonce:{action}". */
function wp_verify_nonce($nonce, $action) {
	return $nonce === 'nonce:' . $action ? 1 : false;
}

function wp_get_referer() {
	return false;
}

function remove_query_arg($key, $url) {
	return preg_replace('/([?&])' . preg_quote($key, '/') . '=[^&]*&?/', '$1', $url);
}

function wp_parse_url($url, $component = -1) {
	return parse_url($url, $component);
}

function untrailingslashit($value) {
	return rtrim($value, '/\\');
}

/** esc_url_raw() thật cũng báo TypeError khi nhận mảng. */
function esc_url_raw(string $url) {
	return $url;
}

function wp_validate_redirect($location, $fallback = '') {
	return $location;
}
