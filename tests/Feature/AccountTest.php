<?php

namespace WPSP\Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WPSP\App\Events\UsersRegisteredEvent;
use WPSP\App\Events\UsersUpdatedEvent;
use WPSP\App\Http\Controllers\ApisController;
use WPSP\App\Http\Requests\UsersCreateRequest;
use WPSP\App\Http\Requests\UsersUpdateRequest;
use WPSP\App\Models\UsersModel;
use WPSP\App\Notifications\UsersPasswordResetLinkNotification;
use WPSP\App\Notifications\UsersVerifyEmailNotification;
use WPSP\App\Widen\Routes\RouteMap;
use WPSP\App\WordPress\RewriteFrontPages\auth as AuthPage;
use WPSP\Routes\RewriteFrontPages;
use WPSP\Tests\TestCase;

/** Xác minh email, đổi thông tin, đặt lại mật khẩu và API token, với route và controller thật của plugin. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class AccountTest extends TestCase {

	use RefreshDatabase;

	protected function setUp(): void {
		require_once __DIR__ . '/../Support/wordpress-account.php';

		$_SERVER['HTTP_ACCEPT'] = 'application/json'; // Controller trả JSON thay vì chuyển trang.

		parent::setUp();

		// Listener của event này gửi email cho quản trị viên.
		Event::fake([UsersUpdatedEvent::class]);

		(new RewriteFrontPages())->rewrite_front_pages();

		// WordPress nhận đường dẫn này trong thực tế. Ở đây Laravel nhận, với đúng các middleware đã khai báo trong routes/RewriteFrontPages.php.
		$middlewares = RouteMap::instance()->getRoute('RewriteFrontPages', 'verification.verify')['route_data']->middlewares;
		$middlewares = array_filter(array_merge(...$middlewares), fn($key) => $key !== 'relation', ARRAY_FILTER_USE_KEY);

		// Bỏ route của các package (vd: Fortify cũng khai báo đường dẫn này).
		Route::setRoutes(new RouteCollection());
		Route::get('/email/verify/{id}/{hash}', function(EmailVerificationRequest $request) {
			$request->fulfill();

			return 'verified';
		})->middleware($this->middlewareNames($middlewares));
	}

	/** Route của WPSP lưu middleware dạng [class, method], Laravel dùng tên. */
	private function middlewareNames(array $middlewares): array {
		return array_values(array_map(fn($middleware) => is_array($middleware) ? $middleware[0] : $middleware, $middlewares));
	}

	private function createUser(array $attributes = []): UsersModel {
		return UsersModel::withoutEvents(fn() => UsersModel::query()->forceCreate($attributes + [
			'name'     => 'tester',
			'email'    => 'tester@example.test',
			'password' => Hash::make('secret-for-test'),
		]));
	}

	private function verifyUrl(UsersModel $user): string {
		return (new UsersVerifyEmailNotification())->toMail($user)->actionUrl;
	}

	/** Gọi action của ApisController, trả về [mã HTTP, JSON]. */
	private function callApi(string $action, ...$arguments): array {
		try {
			ApisController::instance()->$action(...$arguments);
		}
		catch (\FakeJsonResponse $response) {
			return [$response->status, $response->json];
		}

		$this->fail("$action() did not send a JSON response.");
	}

	private function updateUser(UsersModel $user, array $data): array {
		$request = UsersUpdateRequest::create("/users/$user->id/update", 'POST', $data + ['id' => $user->id]);
		$request->setContainer($this->app)->setUserResolver(fn() => Auth::user());
		$request->validateResolved();

		return $this->callApi('usersUpdate', new \WP_REST_Request($data), $request, '', '', '', $user->id);
	}

	/** Kiểm tra dữ liệu rồi gọi register(), trả về [mã HTTP, JSON]. */
	private function registerUser(array $data): array {
		$request = UsersCreateRequest::create('/auth/register', 'POST', $data + [
			'name'                  => 'tester',
			'email'                 => 'tester@example.test',
			'password'              => 'secret-for-test',
			'password_confirmation' => 'secret-for-test',
		]);
		$request->setContainer($this->app);

		try {
			$request->validateResolved();
		}
		catch (\FakeJsonResponse $response) {
			return [$response->status, $response->json];
		}

		return $this->callApi('register', new \WP_REST_Request(), $request, '', '', '');
	}

	/*
	 * Đăng ký, đăng nhập.
	 */

	public function test_a_visitor_can_register() {
		Event::fake();

		[$status, $json] = $this->registerUser(['name' => 'Nguyễn Văn A 日本 😀']);

		$this->assertSame([200, 'Nguyễn Văn A 日本 😀'], [$status, $json['data']['user']['name']]);
		$this->assertAuthenticated();
	}

	/** Hai lần gửi form cùng lúc: cả hai qua bước validate, lần sau vướng unique key của database. */
	public function test_registering_twice_at_the_same_time_reports_the_email_as_taken() {
		Event::fake([UsersRegisteredEvent::class]);
		UsersModel::creating(fn() => UsersModel::query()->toBase()->insert(['name' => 'first', 'email' => 'tester@example.test', 'password' => 'x']));

		[$status, $json] = $this->registerUser([]);

		$this->assertSame(422, $status);
		$this->assertSame(['email' => ['Email đã được sử dụng.']], $json['errors']);
		$this->assertSame(['first'], UsersModel::query()->pluck('name')->all());
		$this->assertGuest();
	}

	/** Đăng nhập bằng tên cần mỗi tên chỉ thuộc về một người. */
	public function test_a_visitor_cannot_register_a_name_that_is_taken() {
		Event::fake();
		$this->createUser();

		[$status, $json] = $this->registerUser(['email' => 'other@example.test']);

		$this->assertSame([422, ['name' => ['Tên đã được sử dụng.']]], [$status, $json['errors']]);
		$this->assertSame(1, UsersModel::query()->count());
		$this->assertGuest();
	}

	public function test_a_name_with_invalid_utf8_is_rejected() {
		Event::fake();

		[$status, $json] = $this->registerUser(['name' => "a\xff\xfe"]);
		$this->assertSame([422, ['name' => ['Name chứa ký tự không hợp lệ.']]], [$status, $json['errors']]);

		$user = $this->createUser();
		$this->actingAs($user);

		try {
			$this->updateUser($user, ['name' => "a\xff\xfe", 'email' => 'tester@example.test']);
			$this->fail('The name was not rejected.');
		}
		catch (\FakeJsonResponse $response) {
			$this->assertSame([422, ['name' => ['Tên chứa ký tự không hợp lệ.']]], [$response->status, $response->json['errors']]);
		}

		$this->assertSame(['tester'], UsersModel::query()->pluck('name')->all());
	}

	/** Ai cũng gửi được "password[]=x", không cần tài khoản. */
	public function test_a_password_that_is_not_a_string_is_rejected() {
		$user  = $this->createUser();
		$token = Password::createToken($user);

		foreach ([['secret-for-test'], ['a' => ['b' => 'c']]] as $password) {
			$request = new \WP_REST_Request(['_wpnonce' => 'nonce:wp_rest', 'login' => 'tester', 'password' => $password]);

			$this->assertSame(422, $this->callApi('login', $request, '', '', '')[0]);
			$this->assertSame(422, $this->callApi('getApiToken', $request, '', '', '')[0]);
		}

		$reset = function(array $data) use ($token) {
			try {
				$this->callApi('resetPassword', Request::create('/', 'POST', $data + [
					'token'                 => $token,
					'email'                 => 'tester@example.test',
					'password'              => 'new-password-1',
					'password_confirmation' => 'new-password-1',
				]));
			}
			catch (ValidationException $e) {
				return array_keys($e->errors());
			}
		};

		$list = array_fill(0, 8, 'x'); // Đủ 8 phần tử để qua rule "min:8".
		$this->assertSame(['token'], $reset(['token' => ['x']]));
		$this->assertSame(['password'], $reset(['password' => $list, 'password_confirmation' => $list]));

		$this->assertGuest();
		$this->assertTrue(Hash::check('secret-for-test', $user->fresh()->password));
	}

	/** Ai cũng gửi được "redirect_to[]=x", không cần tài khoản. */
	public function test_login_ignores_a_redirect_that_is_not_a_string() {
		$this->createUser();

		$login = fn(mixed $redirect, string $password) => $this->callApi('login', new \WP_REST_Request([
			'_wpnonce'    => 'nonce:wp_rest',
			'login'       => 'tester',
			'password'    => $password,
			'redirect_to' => $redirect,
		]), '', '', '')[0];

		foreach ([['x'], ['a' => ['b' => 'c']], '', null, 'http://localhost/page'] as $redirect) {
			$this->assertSame(422, $login($redirect, 'wrong'));
		}

		$this->assertSame(200, $login(['x'], 'secret-for-test'));
		$this->assertAuthenticated();
	}

	/*
	 * Xác minh email.
	 */

	public function test_the_link_in_the_email_verifies_the_user() {
		$user = $this->createUser();

		$this->actingAs($user)->get($this->verifyUrl($user))->assertOk()->assertSee('verified');
		$this->assertTrue($user->fresh()->hasVerifiedEmail());
	}

	public function test_a_link_without_a_valid_signature_is_rejected() {
		$user = $this->createUser();
		$url  = $this->verifyUrl($user);

		$links = [
			// Ai biết id và email cũng tự tạo được đường dẫn này.
			'no signature'    => strtok($url, '?'),
			'wrong signature' => preg_replace('/signature=\w+/', 'signature=' . str_repeat('0', 64), $url),
			'longer expiry'   => preg_replace('/expires=\d+/', 'expires=' . now()->addYear()->getTimestamp(), $url),
		];

		foreach ($links as $name => $link) {
			$this->assertNotSame($url, $link);
			$this->assertSame(403, $this->actingAs($user)->get($link)->status(), $name);
		}

		$this->assertFalse($user->fresh()->hasVerifiedEmail());
	}

	public function test_an_old_link_expires() {
		$user = $this->createUser();
		$url  = $this->verifyUrl($user);

		$this->travel(61)->minutes();

		$this->actingAs($user)->get($url)->assertForbidden();
		$this->assertFalse($user->fresh()->hasVerifiedEmail());
	}

	public function test_the_link_of_another_user_is_rejected() {
		$user  = $this->createUser();
		$other = $this->createUser(['name' => 'other', 'email' => 'other@example.test']);

		$this->actingAs($other)->get($this->verifyUrl($user))->assertForbidden();
		$this->assertFalse($user->fresh()->hasVerifiedEmail());
		$this->assertFalse($other->fresh()->hasVerifiedEmail());
	}

	/** User của plugin không phải user WordPress: chuyển tới trang quản trị thì họ chỉ thấy form đăng nhập của WordPress. */
	public function test_the_visitor_sees_that_the_email_is_verified() {
		$user    = $this->createUser();
		$request = EmailVerificationRequest::create($this->verifyUrl($user));
		$request->setUserResolver(fn() => $user);

		// verify() dừng bằng exit: dừng sớm hơn, ngay trước khi view được in ra.
		View::composer('auth.verify-email', fn($view) => throw new \FakeJsonResponse($view->getData(), 200));

		try {
			(new \ReflectionClass(AuthPage::class))->newInstanceWithoutConstructor()->verify($request);
			$this->fail('The page was not shown.');
		}
		catch (\FakeJsonResponse $response) {
			$this->assertTrue($response->json['verified']);
		}

		$this->assertTrue($user->fresh()->hasVerifiedEmail());
	}

	/*
	 * Đổi thông tin.
	 */

	public function test_a_new_email_must_be_verified_again() {
		$user = $this->createUser(['email_verified_at' => now()]);
		$url  = $this->verifyUrl($user);
		$this->actingAs($user);

		[$status, $json] = $this->updateUser($user, ['name' => 'tester', 'email' => 'new@example.test']);

		$this->assertSame([200, true], [$status, $json['success']]);
		$this->assertSame('new@example.test', $user->fresh()->email);
		$this->assertFalse($user->fresh()->hasVerifiedEmail());

		// Link đã gửi tới email cũ không xác minh được email mới.
		$this->actingAs($user->fresh())->get($url)->assertForbidden();
	}

	public function test_a_new_name_keeps_the_email_verified() {
		$user = $this->createUser(['email_verified_at' => now()]);
		$this->actingAs($user);

		$this->updateUser($user, ['name' => 'renamed', 'email' => 'tester@example.test']);

		$this->assertSame('renamed', $user->fresh()->name);
		$this->assertTrue($user->fresh()->hasVerifiedEmail());
	}

	public function test_an_update_only_changes_the_name_and_the_email() {
		$user   = $this->createUser();
		$before = $user->fresh();
		$this->actingAs($user);

		$this->updateUser($user, [
			'name'              => 'renamed',
			'email'             => 'tester@example.test',
			'password'          => 'changed',
			'api_token'         => 'changed',
			'email_verified_at' => '2026-01-01 00:00:00',
		]);

		$this->assertSame('renamed', $user->fresh()->name);
		$this->assertSame($before->password, $user->fresh()->password);
		$this->assertNull($user->fresh()->api_token);
		$this->assertFalse($user->fresh()->hasVerifiedEmail());
	}

	/** Hai người đổi sang cùng một email cùng lúc: cả hai qua bước validate, người sau vướng unique key của database. */
	public function test_taking_the_same_email_at_the_same_time_reports_it_as_taken() {
		$user = $this->createUser(['email_verified_at' => now()]);
		$this->actingAs($user);
		UsersModel::updating(fn() => UsersModel::query()->toBase()->insert(['name' => 'first', 'email' => 'new@example.test', 'password' => 'x']));

		[$status, $json] = $this->updateUser($user, ['name' => 'tester', 'email' => 'new@example.test']);

		$this->assertSame([422, ['email' => ['Email đã được sử dụng.']]], [$status, $json['errors']]);
		$this->assertSame('tester@example.test', $user->fresh()->email);
		$this->assertTrue($user->fresh()->hasVerifiedEmail());
	}

	public function test_a_user_cannot_update_another_user() {
		$user  = $this->createUser();
		$other = $this->createUser(['name' => 'other', 'email' => 'other@example.test']);
		$this->actingAs($other);

		try {
			$this->updateUser($user, ['name' => 'hacked', 'email' => 'hacked@example.test']);
			$this->fail('The update was not rejected.');
		}
		catch (AuthorizationException) {
			$this->assertSame('tester', $user->fresh()->name);
		}
	}

	public function test_updating_without_an_account_is_not_found() {
		[$status, $json] = $this->callApi('usersUpdate', new \WP_REST_Request(), UsersUpdateRequest::create('/'), '', '', '', 999);

		$this->assertSame([404, false], [$status, $json['success']]);
	}

	/*
	 * Đặt lại mật khẩu.
	 */

	public function test_forgot_password_does_not_reveal_which_emails_are_registered() {
		Notification::fake();
		$user = $this->createUser();

		$forgot = fn(string $email) => $this->callApi('forgotPassword', new \WP_REST_Request(), Request::create('/', 'POST', ['email' => $email]), '', '', '');

		$this->assertSame($forgot('nobody@example.test'), $forgot('tester@example.test'));
		Notification::assertSentToTimes($user, UsersPasswordResetLinkNotification::class, 1);
		Notification::assertCount(1);
	}

	public function test_a_reset_token_changes_the_password_only_once() {
		$user  = $this->createUser();
		$token = Password::createToken($user);

		$reset = fn(string $token, string $password) => $this->callApi('resetPassword', Request::create('/', 'POST', [
			'token'                 => $token,
			'email'                 => 'tester@example.test',
			'password'              => $password,
			'password_confirmation' => $password,
		]));

		$failed = [422, ['success' => false, 'data' => null, 'message' => 'reset-password-failed']];

		$this->assertSame($failed, $reset('wrong-token', 'new-password-1'));
		$this->assertSame(200, $reset($token, 'new-password-1')[0]);
		$this->assertSame($failed, $reset($token, 'new-password-2'));

		$this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
	}

	/** Link trong email có "?email=...", người khác có thể sửa thành "?email[]=...". */
	public function test_the_reset_page_only_accepts_an_email_that_is_a_string() {
		// resetPassword() dừng bằng exit: dừng sớm hơn, ngay trước khi view được in ra.
		View::composer('*', fn($view) => throw new \FakeJsonResponse($view->getData(), 200));

		$email = function(string $query) {
			$request = Request::create('/auth/reset-password/abc?' . $query);
			$request->setRouteResolver(fn() => (new \Illuminate\Routing\Route('GET', '/auth/reset-password/{token}', fn() => null))->bind($request));

			try {
				(new \ReflectionClass(AuthPage::class))->newInstanceWithoutConstructor()->resetPassword($request);
			}
			catch (\FakeJsonResponse $response) {
				$this->assertSame('abc', $response->json['token']);

				return $response->json['email'];
			}
		};

		$this->assertSame('tester@example.test', $email('email=tester@example.test'));
		$this->assertSame('', $email('email[]=x'));
		$this->assertSame('', $email('email[a][b]=x'));
		$this->assertSame('', $email(''));
	}

	/*
	 * API token.
	 */

	public function test_an_api_token_is_stored_as_a_hash_and_replaced_only_on_request() {
		$user  = $this->createUser();
		$token = fn(array $data) => $this->callApi('getApiToken', new \WP_REST_Request($data + ['login' => 'tester', 'password' => 'secret-for-test']), '', '', '');

		$this->assertSame(422, $token(['password' => 'wrong'])[0]);

		[$status, $json] = $token([]);
		$this->assertSame(200, $status);
		$this->assertSame(hash('sha256', $json['data']['api_token']), $user->fresh()->api_token);
		$this->assertArrayNotHasKey('api_token', $json['data']['user']);

		$this->assertSame(409, $token([])[0]);
		$this->assertNotSame($json['data']['api_token'], $token(['refresh' => 1])[1]['data']['api_token']);

		// Nhận cả email, giống login().
		$this->assertSame(200, $token(['login' => 'tester@example.test', 'refresh' => 1])[0]);
	}

	public function test_a_sanctum_token_that_is_not_created_is_an_error() {
		$generate = fn() => ApisController::instance()->sanctumGenerateAccessToken(new \WP_REST_Request(), '', '', '');

		$this->actingAs(new class extends UsersModel {

			public function createToken(string $name, array $abilities = ['*'], ?\DateTimeInterface $expiresAt = null) {
				return null;
			}

		});
		$this->assertSame([409, false], [$generate()->status, $generate()->data['success']]);

		// UsersModel mẫu chưa bật HasApiTokens nên viết lại createToken() ở đây.
		$this->actingAs(new class extends UsersModel {

			public function createToken(string $name, array $abilities = ['*'], ?\DateTimeInterface $expiresAt = null) {
				throw new \RuntimeException('Not saved.');
			}

		});
		$this->assertSame([500, 'Not saved.'], [$generate()->status, $generate()->data['message']]);
	}

}
