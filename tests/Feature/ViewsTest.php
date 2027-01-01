<?php

namespace WPSP\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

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
		$count = fn(string $file) => substr_count(file_get_contents(self::VIEWS . $file), 'id="poststuff"');

		$this->assertSame(1, $count('admin-pages/wpsp/dashboard.blade.php'));
		$this->assertSame(0, $count('components/admin-pages/common/popup.blade.php'));
		$this->assertSame(0, $count('admin-pages/wpsp/settings/inputs.php'));
	}

}
