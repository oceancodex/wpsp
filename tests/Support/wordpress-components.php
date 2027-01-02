<?php

/**
 * Các hàm WordPress tối thiểu về vai trò, lịch chạy và URL, để test không cần cài WordPress.
 * Chỉ nạp trong test chạy ở tiến trình riêng (#[RunTestsInSeparateProcesses]), vì các test khác không được thấy những hàm này.
 *
 * "roles": các vai trò. "cron": lịch của từng site, [id site => [hook => interval]]. "deactivation": các callback hủy kích hoạt.
 */
require_once __DIR__ . '/wordpress-multisite.php';

$GLOBALS['fake_wp'] += ['roles' => [], 'cron' => [], 'deactivation' => []];

class FakeWpRole {

	public array $capabilities = [];

	public function has_cap($capability) {
		return !empty($this->capabilities[$capability]);
	}

	public function add_cap($capability, $grant = true) {
		$this->capabilities[$capability] = $grant;
	}

}

function get_role($role) {
	return $GLOBALS['fake_wp']['roles'][$role] ?? null;
}

function add_role($role, $name) {
	return $GLOBALS['fake_wp']['roles'][$role] = new FakeWpRole();
}

function wp_get_schedule($hook) {
	return $GLOBALS['fake_wp']['cron'][get_current_blog_id()][$hook] ?? false;
}

function wp_next_scheduled($hook) {
	return wp_get_schedule($hook) ? time() : false;
}

function wp_schedule_event($time, $interval, $hook) {
	$GLOBALS['fake_wp']['cron'][get_current_blog_id()][$hook] = $interval;
}

function wp_unschedule_hook($hook) {
	unset($GLOBALS['fake_wp']['cron'][get_current_blog_id()][$hook]);
}

function register_deactivation_hook($file, $callback) {
	$GLOBALS['fake_wp']['deactivation'][] = $callback;
}

function get_current_network_id() {
	return 1;
}

function wp_timezone() {
	return new DateTimeZone('Asia/Ho_Chi_Minh');
}

/** Như WordPress: không mã hóa giá trị. */
function add_query_arg($args, $url) {
	return $args ? $url . (str_contains($url, '?') ? '&' : '?') . urldecode(http_build_query($args)) : $url;
}
