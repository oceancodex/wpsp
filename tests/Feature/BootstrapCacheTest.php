<?php

namespace WPSP\Tests\Feature;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use WPSP\WPSP;

/** Thiếu bootstrap/cache hoặc không ghi được vào đó: website không được sập. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class BootstrapCacheTest extends TestCase {

	private string $path;

	protected function setUp(): void {
		// Laravel cho đổi nơi lưu bằng APP_*_CACHE, tính từ thư mục plugin: không đụng tới bootstrap/cache thật.
		$this->path = 'bootstrap/cache/test-' . bin2hex(random_bytes(6));

		foreach (['PACKAGES', 'SERVICES'] as $name) {
			$_ENV["APP_{$name}_CACHE"] = $_SERVER["APP_{$name}_CACHE"] = $this->path . '/cache/' . strtolower($name) . '.php';
		}
	}

	protected function tearDown(): void {
		$path = $this->fullPath();
		if (is_dir($path)) {
			array_map('unlink', glob("$path/cache/*"));
			@rmdir("$path/cache");
			rmdir($path);
		}
		elseif (is_file($path)) {
			unlink($path);
		}
	}

	private function fullPath(): string {
		return dirname(__DIR__, 2) . '/' . $this->path;
	}

	public function test_a_missing_folder_is_created(): void {
		$wpsp = WPSP::instance();
		$wpsp->buildApplication(dirname(__DIR__, 2));
		$wpsp->setPaths();
		$wpsp->bootstrap();

		$this->assertFileExists($this->fullPath() . '/cache/packages.php');
		$this->assertFileExists($this->fullPath() . '/cache/services.php');
	}

	public function test_only_the_plugin_stops_when_the_folder_cannot_be_written(): void {
		require_once __DIR__ . '/../Support/wordpress-boot.php';

		// Một tệp nằm ở chỗ của thư mục cha: không thể tạo thư mục, trên mọi hệ điều hành và kể cả khi chạy bằng root.
		file_put_contents($this->fullPath(), '');
		ini_set('error_log', $log = tempnam(sys_get_temp_dir(), 'log'));

		try {
			require dirname(__DIR__, 2) . '/bootstrap/plugin.php';

			$this->assertStringContainsString('must be present and writable', file_get_contents($log));
		}
		finally {
			ini_restore('error_log');
			unlink($log);
		}

		// Không đăng ký gì ngoài thông báo.
		$this->assertSame(['all_admin_notices'], array_keys(array_filter($GLOBALS['fake_wp']['actions'])));

		$notice = function(): string {
			ob_start();
			$GLOBALS['fake_wp']['actions']['all_admin_notices'][0]();

			return ob_get_clean();
		};
		$this->assertSame('', $notice());

		$GLOBALS['fake_wp']['caps'] = ['activate_plugins'];
		$this->assertStringContainsString('is not running', $notice());
	}

}
