<?php

/**
 * Hàm trả về địa chỉ của WordPress. Nạp trong từng test, sau setUp(): config của plugin chạy khác đi khi có những hàm này.
 */
function home_url($path = '') {
	return 'http://localhost' . $path;
}

function plugin_dir_url($file) {
	return 'http://localhost/wp-content/plugins/' . basename(dirname($file)) . '/';
}
