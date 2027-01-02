<?php

namespace WPSP\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WPSPCORE\App\Cache\Stores\TransientStore;

/** Nội dung tĩnh của các view mẫu. */
class ViewsTest extends TestCase {

	private const VIEWS = __DIR__ . '/../../resources/views/';

	public static function accountPages(): array {
		return [
			['login', 'Sign in'],
			['register', 'Register'],
			['forgot-password', 'Forgot password'],
			['reset-password', 'Reset password'],
			['verify-email', 'Email verification'],
		];
	}

	#[DataProvider('accountPages')]
	public function test_account_pages_have_their_own_title(string $view, string $title): void {
		$files = glob(self::VIEWS . "auth/$view{.blade,}.php", GLOB_BRACE);
		$this->assertNotEmpty($files);

		foreach ($files as $file) {
			$this->assertStringContainsString("<title>$title</title>", file_get_contents($file), $file);
		}
	}

	public function test_the_reset_page_is_not_called_register(): void {
		foreach (glob(self::VIEWS . 'auth/reset-password{.blade,}.php', GLOB_BRACE) as $file) {
			$this->assertStringNotContainsString('Register', file_get_contents($file), $file);
		}
	}

	/** Một id chỉ được có một lần trong trang. Trang Settings đã có "poststuff", popup nằm bên trong nó. */
	public function test_poststuff_is_not_repeated(): void {
		foreach ([
			'admin-pages/wpsp/dashboard'           => 1,
			'components/admin-pages/common/popup' => 0,
			'admin-pages/wpsp/settings/inputs'     => 0,
		] as $view => $times) {
			$files = glob(self::VIEWS . $view . '{.blade,}.php', GLOB_BRACE);
			$this->assertNotEmpty($files, $view);

			foreach ($files as $file) {
				$this->assertSame($times, substr_count(file_get_contents($file), 'id="poststuff"'), $file);
			}
		}
	}

	/** WordPress thêm "\" trước dấu nháy trong $_POST, in thẳng ra thì ô nhập hiện O\'Brien. */
	public function test_form_values_are_printed_without_slashes(): void {
		$files = glob(self::VIEWS . 'admin-pages/*/*.php');
		$this->assertNotEmpty($files);

		foreach ($files as $file) {
			$code = file_get_contents($file);
			$this->assertDoesNotMatchRegularExpression('~\{\{\s*\$_(POST|GET|REQUEST)~', $code, $file);

			if (!str_ends_with($file, '.blade.php')) {
				$this->assertStringNotContainsString('{{', $code, "$file is not a Blade view.");
			}
		}
	}

	/** update() của hai trang này từ chối form không có nonce. */
	public function test_role_and_permission_forms_have_a_nonce(): void {
		foreach (['roles' => 'create_role', 'permissions' => 'create_permission'] as $view => $action) {
			$files = glob(self::VIEWS . "admin-pages/*/$view{.blade,}.php", GLOB_BRACE);
			$this->assertNotEmpty($files);

			foreach ($files as $file) {
				$this->assertMatchesRegularExpression("~wp_nonce_field\('\w+_$action'\)~", file_get_contents($file), $file);
			}
		}
	}

	/** Bấm vào chữ "Remember me" cũng phải chọn được ô. */
	public function test_remember_me_has_a_label(): void {
		$files = glob(self::VIEWS . 'auth/login{,-original}{.blade,}.php', GLOB_BRACE);
		$this->assertNotEmpty($files);

		foreach ($files as $file) {
			$this->assertMatchesRegularExpression('~<label for="remember"[^>]*>Remember me</label>~', file_get_contents($file), $file);
		}
	}

	/** Người dùng sẽ chép mẫu này, kể cả file do make:block tạo ra. */
	public function test_block_attributes_are_escaped(): void {
		$core = dirname((new \ReflectionClass(TransientStore::class))->getFileName(), 3);

		foreach ([self::VIEWS . 'blocks/src/block-demo', $core . '/Console/Stubs/Blocks'] as $folder) {
			$files = glob("$folder/render{.blade,}.php", GLOB_BRACE);
			$this->assertNotEmpty($files, $folder);

			foreach ($files as $file) {
				$code   = file_get_contents($file);
				$escape = str_ends_with($file, '.blade.php') ? '{{ ' : 'esc_html(';
				$this->assertSame(2, substr_count($code, "\$attributes['"), $file);
				$this->assertSame(2, substr_count($code, $escape . "\$attributes['"), $file);
			}
		}
	}

}
