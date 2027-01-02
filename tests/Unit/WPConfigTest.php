<?php

namespace WPSP\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WPSP\Funcs;

require_once dirname(__DIR__, 2) . '/ArtisanHelpers.php';

/** Artisan đọc thông tin kết nối từ wp-config.php: phải ra đúng giá trị mà PHP nhận được khi chạy tệp đó. */
class WPConfigTest extends TestCase {

	private string $file;

	protected function setUp(): void {
		$this->file = tempnam(sys_get_temp_dir(), 'wpc');
	}

	protected function tearDown(): void {
		unlink($this->file);
	}

	/** [các dòng thay thế, giá trị mong đợi] */
	public static function configs(): array {
		$default = ['DB_NAME' => "'n'", 'DB_USER' => "'u'", 'DB_PASSWORD' => "'p'", 'DB_HOST' => "'h'"];
		$lines   = fn(array $replace = []) => implode("\n", array_map(fn($k, $v) => "define( '$k', $v );", array_keys($default), array_replace($default, $replace)));
		$prefix  = "\n\$table_prefix = 'abc_';";

		$cases = [
			'if/else'           => ["if (true) { define('DB_NAME', 'local'); } else { define('DB_NAME', 'prod'); }\n" . self::without('DB_NAME', $lines()) . $prefix, ['DB_NAME' => 'local']],
			'chuỗi nối'         => [$lines(['DB_NAME' => "'n' . '_x'"]) . $prefix, ['DB_NAME' => 'n_x']],
			'escape trong "..."' => [$lines(['DB_PASSWORD' => '"a\$b\"c\d"']) . $prefix, ['DB_PASSWORD' => 'a$b"c\d']],
			'biến'              => ["\$x = 'q';\n" . $lines(['DB_NAME' => '"n$x"']) . $prefix, ['DB_NAME' => 'nq']],
			'comment'           => ["// define('DB_NAME', 'cu');\n" . $lines(['DB_NAME' => "'n' /* mới */"]) . $prefix, ['DB_NAME' => 'n']],
			'tiền tố động'      => [$lines() . "\n\$table_prefix = getenv('WPSP_TEST_MISSING') ?: 'dyn_';", ['table_prefix' => 'dyn_']],
			'bình thường'       => [$lines() . $prefix, ['DB_NAME' => 'n', 'DB_USER' => 'u', 'DB_PASSWORD' => 'p', 'DB_HOST' => 'h', 'table_prefix' => 'abc_']],
		];

		foreach (["a'b", "'a'", '"a"', 'a\\b', 'a\\', 'a\\\\b', 'a$b#c', ''] as $password) {
			$cases["mật khẩu $password"] = [$lines(['DB_PASSWORD' => "'" . addcslashes($password, "\\'") . "'"]) . $prefix, ['DB_PASSWORD' => $password]];
		}

		return $cases;
	}

	private static function without(string $key, string $lines): string {
		return preg_replace("~^define\( '$key'.*\n~m", '', $lines);
	}

	#[DataProvider('configs')]
	public function test_values_match_what_php_sees(string $code, array $expected): void {
		file_put_contents($this->file, "<?php\n$code\n");

		foreach ([getWPConfig($this->file), Funcs::instance()->_getWPConfig($this->file)] as $config) {
			$this->assertSame($expected, array_intersect_key($config, $expected));
		}
	}

}
