<?php

/**
 * Các hàm WordPress tối thiểu để chạy bootstrap/plugin.php tới lúc khởi động Laravel, không cần cài WordPress.
 * Chỉ nạp trong test chạy ở tiến trình riêng (#[RunTestsInSeparateProcesses]), vì các test khác không được thấy những hàm này.
 *
 * "caps": quyền của người đang đăng nhập. "actions": các hook đang được đăng ký.
 */
$GLOBALS['fake_wp'] = ['caps' => [], 'actions' => []];

function add_action($hook, $callback, $priority = 10, $args = 1) {
	$GLOBALS['fake_wp']['actions'][$hook][] = $callback;
}

function remove_action($hook, $callback, $priority = 10) {
	$GLOBALS['fake_wp']['actions'][$hook] = array_values(array_filter(
		$GLOBALS['fake_wp']['actions'][$hook] ?? [],
		fn($added) => $added != $callback
	));
}

function did_action($hook) {
	return 0;
}

function get_locale() {
	return 'en_US';
}

function current_user_can($capability) {
	return in_array($capability, $GLOBALS['fake_wp']['caps'], true);
}

function esc_html($text) {
	return htmlspecialchars($text, ENT_QUOTES);
}
