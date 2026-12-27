<?php
/**
 * WordPress gọi file này khi quản trị viên bấm "Xoá" plugin ở trang Plugin.
 *
 * Mặc định GIỮ dữ liệu. Chỉ xoá khi quản trị viên đã chọn "Xoá toàn bộ dữ liệu khi tôi xoá plugin" trong hộp thoại
 * ngừng kích hoạt. Danh sách cần xoá đã được App\WordPress\Deactivation\Deactivation lập sẵn và lưu trong option
 * "wpsp_deactivation"; thêm option, bảng, user meta của bạn ở class đó.
 *
 * File này cố ý không nạp vendor/autoload.php: lúc này plugin đã tắt, còn plugin khác có thể đang dùng
 * một phiên bản Laravel khác.
 *
 * Multisite: mỗi site theo lựa chọn mới nhất của mình (của riêng site, hoặc của cả mạng khi tắt ở trang quản trị mạng).
 * Dữ liệu dùng chung cho cả mạng (bảng, user meta, tệp...) chỉ bị xoá khi site chính chọn xoá và không site nào chọn giữ.
 *
 * Không tự xoá: bài viết thuộc post type của plugin (nội dung người dùng viết) và vai trò (role) do plugin tạo
 * (tài khoản khác có thể đang dùng). Muốn xoá thì thêm vào cuối hàm dọn dẹp bên dưới.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

(static function() {
	global $wpdb;

	$recordName = 'wpsp_deactivation';

	$forEachSite = static function(callable $callback) {
		if (!is_multisite()) {
			$callback();
			return;
		}

		foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $siteId) {
			switch_to_blog($siteId);
			$callback();
			restore_current_blog();
		}
	};

	// Lựa chọn mới nhất của site đang xét. Hai lựa chọn cùng lúc thì ưu tiên giữ dữ liệu.
	$networkRecord = is_multisite() ? get_site_option($recordName) : null;
	$latestRecord  = static function() use ($networkRecord, $recordName): ?array {
		// Quản trị viên mạng xoá plugin khi site này còn đang dùng.
		if (in_array(WP_UNINSTALL_PLUGIN, (array)get_option('active_plugins'), true)) {
			return ['delete_data' => false];
		}

		$records = array_filter([$networkRecord, get_option($recordName)], 'is_array');
		$order   = static fn($record) => [$record['updated_at'] ?? $record['at'] ?? 0, empty($record['delete_data'])];
		usort($records, static fn($a, $b) => $order($b) <=> $order($a));
		return $records[0] ?? null;
	};

	// Dữ liệu dùng chung: chỉ cần một site còn muốn giữ là giữ. Site chưa từng dùng plugin thì không tính.
	$deleteShared = true;
	$forEachSite(static function() use (&$deleteShared, $latestRecord) {
		$record = $latestRecord();

		if (($record !== null || is_main_site()) && empty($record['delete_data'])) {
			$deleteShared = false;
		}
	});

	$forEachSite(static function() use ($wpdb, $recordName, $latestRecord, $deleteShared) {
		$record = $latestRecord();
		delete_option($recordName);

		if (empty($record['delete_data'])) {
			return;
		}

		$data = (array)($record['data'] ?? []);

		// Option.
		foreach ((array)($data['options'] ?? []) as $option) {
			delete_option($option);
		}

		// Cache dạng transient. Khi có object cache (Redis...), transient nằm ở đó và tự hết hạn.
		foreach ((array)($data['transients'] ?? []) as $prefix) {
			foreach (['_transient_', '_transient_timeout_'] as $type) {
				$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like($type . $prefix) . '%'));
			}
		}
		wp_cache_delete('alloptions', 'options');

		// Các phần dưới dùng chung cho cả mạng multisite: chỉ xoá một lần, ở site chính.
		if (!$deleteShared || !is_main_site()) {
			return;
		}

		// Option dùng chung cho cả mạng.
		foreach ((array)($data['network_options'] ?? []) as $option) {
			delete_site_option($option);
		}

		// User meta.
		foreach ((array)($data['user_meta'] ?? []) as $metaKey) {
			delete_metadata('user', 0, $metaKey, '', true);
		}

		// Bảng. Không bao giờ đụng tới bảng của WordPress.
		$coreTables = $wpdb->tables('all');
		$wpdb->query('SET FOREIGN_KEY_CHECKS = 0'); // Bảng có khoá ngoại xoá được theo thứ tự bất kỳ.
		foreach ((array)($data['tables'] ?? []) as $table) {
			if (preg_match('/^\w+$/', $table) && str_starts_with($table, $wpdb->base_prefix) && !in_array($table, $coreTables, true)) {
				$wpdb->query("DROP TABLE IF EXISTS `$table`");
			}
		}
		$wpdb->query('SET FOREIGN_KEY_CHECKS = 1');

		// Thư mục cache: wp-content/cache/{tên}.
		global $wp_filesystem;
		foreach ((array)($data['cache_dirs'] ?? []) as $directory) {
			$path = WP_CONTENT_DIR . '/cache/' . $directory;
			if (preg_match('/^[\w-]+$/', $directory) && is_dir($path) && $wp_filesystem) {
				$wp_filesystem->delete($path, true);
			}
		}

		// Tệp tải lên, log, session: wp-content/uploads/{tên}. Chỉ xoá thư mục do plugin tạo (có app/ và framework/).
		$uploads = defined('UPLOADS') && !is_multisite() ? rtrim(ABSPATH . UPLOADS, '/\\') : WP_CONTENT_DIR . '/uploads';
		foreach ((array)($data['storage_dirs'] ?? []) as $directory) {
			$path = $uploads . '/' . $directory;
			if (preg_match('/^[\w-]+$/', $directory) && is_dir($path . '/app') && is_dir($path . '/framework') && $wp_filesystem) {
				$wp_filesystem->delete($path, true);
			}
		}
	});

	if (is_multisite()) {
		delete_site_option($recordName);
	}
})();
