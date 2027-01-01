<?php

/**
 * Các hàm gọi HTTP tối thiểu của WordPress, để test không cần cài WordPress và không gửi gì ra ngoài.
 * Chỉ nạp trong test chạy ở tiến trình riêng (#[RunTestsInSeparateProcesses]), vì các test khác không được thấy những hàm này.
 *
 * "response": kết quả trả về. "requests": các request đã gửi.
 */
$GLOBALS['fake_wp'] = ['response' => null, 'requests' => []];

const DAY_IN_SECONDS = 86400;

class WP_Error {

	public function __construct(private string $message) {}

	public function get_error_message() {
		return $this->message;
	}

}

function wp_safe_remote_post($url, $args) {
	$GLOBALS['fake_wp']['requests'][] = [$url, $args];

	return $GLOBALS['fake_wp']['response'];
}

function is_wp_error($value) {
	return $value instanceof WP_Error;
}

function wp_remote_retrieve_body($response) {
	return $response['body'];
}

function wp_remote_retrieve_response_code($response) {
	return $response['code'];
}

function wp_json_encode($value) {
	return json_encode($value);
}

function wp_parse_url($url, $component = -1) {
	return parse_url($url, $component);
}

function site_url() {
	return 'https://shop.test/wp';
}
