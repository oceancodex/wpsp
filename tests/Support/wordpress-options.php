<?php

/**
 * Các hàm option và transient tối thiểu của WordPress, để test không cần cài WordPress.
 * Chỉ nạp trong test chạy ở tiến trình riêng (#[RunTestsInSeparateProcesses]), vì các test khác không được thấy những hàm này.
 *
 * "db": bảng options. "seen": những dòng request này đã đọc, giá trị null là dòng không tồn tại (WordPress gọi là "notoptions").
 * Ghi thẳng vào "db" là giả lập một request khác.
 */
$GLOBALS['fake_wp'] = ['db' => [], 'seen' => []];

function get_option($name, $default = false) {
	$wp = &$GLOBALS['fake_wp'];

	if (!array_key_exists($name, $wp['seen'])) {
		$wp['seen'][$name] = $wp['db'][$name] ?? null;
	}

	return $wp['seen'][$name] ?? $default;
}

function update_option($name, $value) {
	if (get_option($name) === $value) {
		return false;
	}
	$GLOBALS['fake_wp']['db'][$name] = $GLOBALS['fake_wp']['seen'][$name] = $value;

	return true;
}

function delete_option($name) {
	$exists = isset($GLOBALS['fake_wp']['db'][$name]);
	unset($GLOBALS['fake_wp']['db'][$name]);
	$GLOBALS['fake_wp']['seen'][$name] = null;

	return $exists;
}

function get_transient($name) {
	$timeout = get_option("_transient_timeout_$name");
	if ($timeout !== false && $timeout < time()) {
		delete_transient($name);
		return false;
	}

	return get_option("_transient_$name");
}

function set_transient($name, $value, $expiration = 0) {
	update_option("_transient_timeout_$name", time() + $expiration);

	return update_option("_transient_$name", $value);
}

function delete_transient($name) {
	delete_option("_transient_timeout_$name");

	return delete_option("_transient_$name");
}

function wp_cache_get($key, $group = '') {
	return $key === 'notoptions' ? array_fill_keys(array_keys($GLOBALS['fake_wp']['seen'], null, true), true) : false;
}

function wp_cache_set($key, $value, $group = '') {
	foreach (array_keys($GLOBALS['fake_wp']['seen'], null, true) as $name) {
		if (!isset($value[$name])) {
			unset($GLOBALS['fake_wp']['seen'][$name]);
		}
	}

	return true;
}

/** Như WordPress: không đụng tới danh sách các dòng không tồn tại. */
function wp_cache_delete($key, $group = '') {
	if (isset($GLOBALS['fake_wp']['seen'][$key])) {
		unset($GLOBALS['fake_wp']['seen'][$key]);
	}

	return true;
}

/** Chỉ hiểu các câu lệnh của khoá (TransientLock). */
$GLOBALS['wpdb'] = new class {

	public string $options       = 'wp_options';
	public string $last_error    = '';
	public int    $rows_affected = 0;
	public int    $deadlocks     = 0; // Số câu DELETE sắp tới bị hủy.

	public function prepare($query, ...$args) {
		return json_encode([$query, $args]);
	}

	public function suppress_errors($suppress = true) {
		return false;
	}

	public function esc_like($text) {
		return $text;
	}

	public function get_var($query) {
		return $GLOBALS['fake_wp']['db'][json_decode($query, true)[1][0]] ?? null;
	}

	public function query($query) {
		[$sql, $args]       = json_decode($query, true);
		$db                  = &$GLOBALS['fake_wp']['db'];
		$this->rows_affected = 0;
		$this->last_error    = '';

		if (str_starts_with($sql, 'DELETE') && $this->deadlocks > 0) {
			$this->deadlocks--;
			$this->last_error = 'Deadlock found when trying to get lock; try restarting transaction';
			return false;
		}

		if (str_starts_with($sql, 'INSERT IGNORE') && !isset($db[$args[0]])) {
			$db[$args[0]]        = $args[1];
			$this->rows_affected = 1;
		}
		elseif (str_starts_with($sql, 'DELETE') && !str_contains($sql, 'option_name LIKE') && isset($db[$args[0]])) {
			unset($db[$args[0]]);
			$this->rows_affected = 1;
		}

		return $this->rows_affected;
	}

};
