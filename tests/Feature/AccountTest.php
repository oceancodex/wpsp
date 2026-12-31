<?php

namespace WPSP\Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WPSP\App\Events\UsersUpdatedEvent;
use WPSP\App\Http\Controllers\ApisController;
use WPSP\App\Http\Requests\UsersUpdateRequest;
use WPSP\App\Models\UsersModel;
use WPSP\App\Notifications\UsersPasswordResetLinkNotification;
use WPSP\App\Notifications\UsersVerifyEmailNotification;
use WPSP\App\Widen\Routes\RouteMap;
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
		]))[1]['success'];

		$this->assertFalse($reset('wrong-token', 'new-password-1'));
		$this->assertTrue($reset($token, 'new-password-1'));
		$this->assertFalse($reset($token, 'new-password-2'));

		$this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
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
	}

}
