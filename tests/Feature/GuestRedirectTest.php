<?php

namespace WPSP\Tests\Feature;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WPSP\Funcs;
use WPSP\Routes\RewriteFrontPages;
use WPSP\Tests\TestCase;

/** Khách bị package từ chối phải tới trang đăng nhập của plugin, không phải "/login" (WordPress chuyển sang wp-login.php). */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class GuestRedirectTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/../Support/wordpress-account.php';

		parent::setUp();

		(new RewriteFrontPages())->rewrite_front_pages();

		// Hai cách package từ chối khách: middleware "auth" và tự ném exception (Passport).
		Route::get('/package/middleware', fn() => 'ok')->middleware('auth');
		Route::get('/package/exception', fn() => throw new AuthenticationException());
	}

	public function test_guests_go_to_the_login_page_of_the_plugin() {
		$login = Funcs::route('RewriteFrontPages', 'auth.login', true);

		$this->assertStringEndsWith('auth/login', rtrim($login, '/'));
		$this->assertNotSame(route('login'), $login);

		$this->get('/package/middleware')->assertRedirect($login);
		$this->get('/package/exception')->assertRedirect($login);
	}

	/** Giá trị này là static: plugin WPSP khác nạp sau cũng đặt nó. */
	public function test_another_plugin_does_not_change_the_login_page() {
		Authenticate::redirectUsing(fn() => 'http://localhost/other-plugin');
		AuthenticationException::redirectUsing(fn() => 'http://localhost/other-plugin');

		$login = Funcs::route('RewriteFrontPages', 'auth.login', true);

		$this->get('/package/middleware')->assertRedirect($login);
		$this->get('/package/exception')->assertRedirect($login);
	}

	public function test_json_requests_are_not_redirected() {
		$this->getJson('/package/middleware')->assertUnauthorized();
	}

}
