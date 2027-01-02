<?php

/**
 * Website có nhiều mạng (multi-network): mạng 1 gồm site 1, 2; mạng 2 gồm site 3, 4.
 * Chỉ nạp trong test chạy ở tiến trình riêng (#[RunTestsInSeparateProcesses]), vì các test khác không được thấy những hàm này.
 */
$GLOBALS['fake_wp'] = [
	'network' => 1,          // Mạng đang xem.
	'blog'    => 1,
	'stack'   => [],
	'sites'   => [1 => 1, 2 => 1, 3 => 2, 4 => 2],
	'options' => [],         // [site => [tên => giá trị]]
	'sitemeta' => [],        // [mạng => [tên => giá trị]]
	'queries' => [],
	'deleted_meta' => [],
];

defined('WP_CONTENT_DIR') || define('WP_CONTENT_DIR', sys_get_temp_dir());

function is_multisite() {
	return true;
}

function get_main_network_id() {
	return 1;
}

function get_current_network_id() {
	return $GLOBALS['fake_wp']['network'];
}

function get_networks($args = []) {
	return [1, 2];
}

function get_sites($args = []) {
	return array_keys($GLOBALS['fake_wp']['sites']);
}

function get_site() {
	return (object)['network_id' => $GLOBALS['fake_wp']['sites'][$GLOBALS['fake_wp']['blog']]];
}

/** Như WordPress: site chính của mạng đang xem, dù switch_to_blog() đã sang mạng khác. */
function is_main_site() {
	return $GLOBALS['fake_wp']['blog'] === array_search(get_current_network_id(), $GLOBALS['fake_wp']['sites'], true);
}

function switch_to_blog($id) {
	$GLOBALS['fake_wp']['stack'][] = $GLOBALS['fake_wp']['blog'];
	$GLOBALS['fake_wp']['blog']    = $id;
}

function restore_current_blog() {
	$GLOBALS['fake_wp']['blog'] = array_pop($GLOBALS['fake_wp']['stack']);
}

function get_option($name, $default = false) {
	return $GLOBALS['fake_wp']['options'][$GLOBALS['fake_wp']['blog']][$name] ?? $default;
}

function delete_option($name) {
	unset($GLOBALS['fake_wp']['options'][$GLOBALS['fake_wp']['blog']][$name]);
}

function get_network_option($network, $name, $default = false) {
	return $GLOBALS['fake_wp']['sitemeta'][$network][$name] ?? $default;
}

function update_network_option($network, $name, $value) {
	$GLOBALS['fake_wp']['sitemeta'][$network][$name] = $value;

	return true;
}

function delete_network_option($network, $name) {
	unset($GLOBALS['fake_wp']['sitemeta'][$network][$name]);
}

function get_site_option($name, $default = false) {
	return get_network_option(get_current_network_id(), $name, $default);
}

function delete_metadata($type, $id, $key) {
	$GLOBALS['fake_wp']['deleted_meta'][] = $key;
}

function wp_cache_delete($key, $group = '') {}

$GLOBALS['wpdb'] = new class {

	public string $options     = 'wp_options';
	public string $sitemeta    = 'wp_sitemeta';
	public string $base_prefix = 'wp_';
	public string $last_error  = '';

	public function prepare($query, ...$args) {
		return $query;
	}

	public function esc_like($text) {
		return $text;
	}

	public function tables($scope) {
		return ['wp_options'];
	}

	public function get_var($query) {
		return null;
	}

	public function query($query) {
		$GLOBALS['fake_wp']['queries'][] = $query;
	}

};
