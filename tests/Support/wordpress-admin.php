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

class WP_List_Table {

	public $_args = ['plural' => 'items'];

	public function current_action() {
		return $_REQUEST['action'] ?? false;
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
