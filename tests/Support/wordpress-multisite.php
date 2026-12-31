<?php

/**
 * Các hàm multisite tối thiểu của WordPress, để test không cần cài WordPress.
 * Chỉ nạp trong test chạy ở tiến trình riêng (#[RunTestsInSeparateProcesses]), vì các test khác không được thấy những hàm này.
 */

$GLOBALS['fake_wp'] = ['blog' => 1, 'stack' => [], 'sites' => [1, 2, 3], 'actions' => []];

function is_multisite() {
	return true;
}

function get_current_blog_id() {
	return $GLOBALS['fake_wp']['blog'];
}

function get_main_network_id() {
	return 1;
}

function get_main_site_id($network = null) {
	return 1;
}

function get_site($id) {
	return in_array((int)$id, $GLOBALS['fake_wp']['sites'], true) ? (object)['blog_id' => $id] : null;
}

function get_sites($args = []) {
	return $GLOBALS['fake_wp']['sites'];
}

function home_url() {
	return [1 => 'https://main.test', 2 => 'https://two.test', 3 => 'https://main.test/three'][get_current_blog_id()];
}

function add_action($hook, $callback) {
	$GLOBALS['fake_wp']['actions'][$hook][] = $callback;
}

function switch_to_blog($id) {
	$GLOBALS['fake_wp']['stack'][] = get_current_blog_id();
	$GLOBALS['fake_wp']['blog']    = (int)$id;
	array_map(fn($callback) => $callback(), $GLOBALS['fake_wp']['actions']['switch_blog'] ?? []);
}

function restore_current_blog() {
	$GLOBALS['fake_wp']['blog'] = array_pop($GLOBALS['fake_wp']['stack']);
	array_map(fn($callback) => $callback(), $GLOBALS['fake_wp']['actions']['switch_blog'] ?? []);
}
