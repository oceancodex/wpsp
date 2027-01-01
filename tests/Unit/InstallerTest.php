<?php

namespace WPSP\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Chạy bin/install trên một bản sao, với "composer" và "php artisan" giả: không tải gì, không sửa gì trong plugin. */
class InstallerTest extends TestCase {

	private string $dir;

	protected function setUp(): void {
		// Thư mục tạm không nằm trong wp-content/plugins: bộ cài không đọc wp-config.php của website.
		$this->dir = sys_get_temp_dir() . '/installer-' . bin2hex(random_bytes(6));
		$this->copy(dirname(__DIR__, 2), $this->dir . '/a/b/plugins/new-plugin');
		mkdir($this->dir . '/bin');
	}

	protected function tearDown(): void {
		$this->remove($this->dir);
	}

	/** [lệnh bị lỗi, lệnh không được chạy tới] */
	public static function commands(): array {
		return [
			'mọi lệnh đều đạt'  => [null, null],
			'composer update'   => ['composer update', 'artisan'],
			'migrate'           => ['artisan migrate', 'route:remap'],
			'route:remap'       => ['artisan route:remap', null],
		];
	}

	#[DataProvider('commands')]
	public function test_installer_only_reports_success_when_every_command_succeeds(?string $failing, ?string $notReached): void {
		$log = $this->dir . '/log.txt';
		foreach (['composer', 'php'] as $program) {
			$this->fakeProgram($program, $log, $failing);
		}

		$process = proc_open([PHP_BINARY, 'bin/install'], [['pipe', 'r'], ['file', $this->dir . '/out.txt', 'w'], ['file', $this->dir . '/err.txt', 'w']], $pipes, $this->dir . '/a/b/plugins/new-plugin', [
			'PATH' => $this->dir . '/bin' . PATH_SEPARATOR . getenv('PATH'),
		] + getenv());
		fwrite($pipes[0], implode("\n", ['New Plugin', 'newp', 'NewPlugin', 'NEWP_', 'new-plugin', '']));
		fclose($pipes[0]);
		$status = proc_close($process);
		$output = file_get_contents($this->dir . '/out.txt');
		$errors = file_get_contents($this->dir . '/err.txt');

		if (str_contains($errors, 'already been installed')) {
			$this->markTestSkipped('Plugin đã được cài, không còn là bản mẫu.');
		}

		$this->assertSame($failing ? 1 : 0, $status, $output . $errors);
		$this->assertSame(!$failing, str_contains($output, 'Done!'));
		$this->assertSame((bool)$failing, str_contains($errors, 'run in the plugin folder'));

		if ($failing) {
			$this->assertStringContainsString($failing, $errors);
		}
		if ($notReached) {
			$this->assertStringNotContainsString($notReached, file_get_contents($log));
		}
	}

	/** Chương trình giả: ghi lại lệnh được gọi, và trả mã lỗi 2 khi gặp $failing. */
	private function fakeProgram(string $name, string $log, ?string $failing): void {
		$script = $this->dir . "/$name.php";
		file_put_contents($script, '<?php $command = implode(" ", array_slice($argv, 1)); file_put_contents(' . var_export($log, true) . ', $command . "\n", FILE_APPEND); exit('
			. ($failing === null ? '0' : 'str_starts_with($command, ' . var_export($failing, true) . ') ? 2 : 0') . ');');

		file_put_contents($this->dir . "/bin/$name.bat", '@"' . PHP_BINARY . "\" \"$script\" " . ($name === 'php' ? '' : "$name ") . '%*');
		file_put_contents($this->dir . "/bin/$name", "#!/bin/sh\nexec '" . PHP_BINARY . "' '$script' " . ($name === 'php' ? '' : "$name ") . '"$@"' . "\n");
		chmod($this->dir . "/bin/$name", 0755);
	}

	private function copy(string $from, string $to): void {
		if (is_dir($from)) {
			mkdir($to, 0755, true);
			foreach (array_diff(scandir($from), ['.', '..', 'vendor', 'node_modules', 'storage', '.git', '.idea', '.env']) as $name) {
				$this->copy("$from/$name", "$to/$name");
			}
			return;
		}
		copy($from, $to);
	}

	private function remove(string $path): void {
		if (is_dir($path)) {
			foreach (array_diff(scandir($path), ['.', '..']) as $name) {
				$this->remove("$path/$name");
			}
			rmdir($path);
			return;
		}
		unlink($path);
	}

}
