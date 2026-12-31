<?php

namespace WPSP\Tests\Feature;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Validator;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Rules\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use WPSP\Tests\TestCase;

/** Thông báo lỗi trong lang/{en,vi}/validation.php. */
class ValidationMessagesTest extends TestCase {

	public static function locales(): array {
		return ['en' => ['en'], 'vi' => ['vi']];
	}

	/** 'password' phải là mảng, nếu không người dùng thấy nguyên khoá "validation.password.mixed". */
	#[DataProvider('locales')]
	public function test_password_rules_have_readable_messages(string $locale) {
		app()->setLocale($locale);

		$errors = Validator::make(
			['password' => '        ', 'pin' => 'abcdefgh'],
			[
				'password' => [Password::min(8)->letters()->mixedCase()->numbers()],
				'pin'      => [Password::min(8)->mixedCase()->numbers()->symbols()],
			]
		)->errors();

		$this->assertContains(__('validation.password.letters', ['attribute' => 'password']), $errors->get('password'));

		foreach (['mixed', 'numbers', 'symbols'] as $rule) {
			$this->assertContains(__('validation.password.' . $rule, ['attribute' => 'pin']), $errors->get('pin'));
		}

		$this->assertStringNotContainsString('validation.', implode(' ', $errors->all()));
	}

	/** Khoá thiếu sẽ hiện nguyên tên khoá, hoặc hiện tiếng Anh trên website tiếng Việt. */
	#[DataProvider('locales')]
	public function test_every_laravel_message_is_translated(string $locale) {
		$laravel = require dirname((new \ReflectionClass(Translator::class))->getFileName()) . '/lang/en/validation.php';
		$missing = [];

		foreach (array_keys(Arr::dot(Arr::except($laravel, ['custom', 'attributes']))) as $key) {
			if (!is_string(Lang::get('validation.' . $key, [], $locale, false)) || !Lang::hasForLocale('validation.' . $key, $locale)) {
				$missing[] = $key;
			}
		}

		$this->assertSame([], $missing);
	}

}
