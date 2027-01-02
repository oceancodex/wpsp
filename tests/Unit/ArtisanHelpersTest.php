<?php

namespace WPSP\Tests\Unit;

use PHPUnit\Framework\TestCase;

/** "php artisan" nhớ trong 60 phút rằng đã kết nối được database, để không phải kiểm tra lại ở mỗi lệnh. */
class ArtisanHelpersTest extends TestCase {

	private array $dirs = [];

	protected function tearDown(): void {
		foreach ($this->dirs as $dir) {
			array_map('unlink', glob("$dir/*"));
			rmdir($dir);
		}
	}

	/** Một website khác trên cùng máy: bản sao của ArtisanHelpers.php, với database không kết nối được. */
	private function website(): string {
		$this->dirs[] = $dir = sys_get_temp_dir() . '/artisan-' . bin2hex(random_bytes(6));
		mkdir($dir);
		copy(dirname(__DIR__, 2) . '/ArtisanHelpers.php', "$dir/ArtisanHelpers.php");
		file_put_contents("$dir/run.php", <<<'PHP'
			<?php
			require __DIR__ . '/ArtisanHelpers.php';
			$file = sys_get_temp_dir() . '/wpsp_db_connect_' . md5(__DIR__) . '.cache';
			if (isset($argv[1])) {
				file_put_contents($file, json_encode(['time' => time() - (int)$argv[1], 'result' => true]));
			}
			echo json_encode(ensureDBConnect(['DB_HOST' => '127.0.0.1', 'DB_PORT' => '1', 'DB_NAME' => 'x', 'DB_USER' => 'x', 'DB_PASSWORD' => '', 'table_prefix' => 'x_']));
			if (($argv[2] ?? '') !== 'keep') {
				@unlink($file);
			}
			PHP);

		return $dir;
	}

	private function connects(string $dir, string ...$arguments): bool {
		exec(implode(' ', array_map('escapeshellarg', [PHP_BINARY, "$dir/run.php", ...$arguments])) . ' 2>&1', $output);

		return json_decode(implode("\n", $output), false, 512, JSON_THROW_ON_ERROR);
	}

	public function test_the_result_is_kept_for_60_minutes(): void {
		$site = $this->website();

		$this->assertTrue($this->connects($site, '3500'));
		$this->assertFalse($this->connects($site, '3700'));
	}

	public function test_websites_do_not_share_the_result(): void {
		[$site, $other] = [$this->website(), $this->website()];

		$this->assertTrue($this->connects($site, '0', 'keep'));
		$this->assertFalse($this->connects($other));
		$this->assertTrue($this->connects($site), 'The website itself still uses its own result.');
	}

}
