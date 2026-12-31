<?php

namespace WPSP\Tests\Feature;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WPSP\App\Http\Requests\UsersUpdateRequest;
use WPSP\App\Models\UsersModel;
use WPSP\App\Policies\UsersModelPolicy;
use WPSP\App\Widen\Routes\RouteMap;
use WPSP\App\Widen\Routes\AdminPages\AdminPages as AdminPagesRoute;
use WPSP\Routes\AdminPages;
use WPSP\Tests\TestCase;

/** Form sửa một người dùng, chạy đúng như trong wp-admin: route → middleware → policy → action. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class UserEditFormTest extends TestCase {

	use RefreshDatabase;

	private UsersModel $user;

	protected function setUp(): void {
		require_once __DIR__ . '/../Support/wordpress-admin.php';

		parent::setUp();

		$GLOBALS['fake_wp']['caps'] = ['read', 'administrator', 'manage_options', 'edit_users'];

		// Sửa người dùng thì có email báo cho quản trị viên.
		Queue::fake();

		(new AdminPages())->admin_pages();

		// id của người đăng nhập khác id của người được sửa.
		$this->actingAs($this->createUser('admin'));
		$this->user = $this->createUser('someone');
	}

	private function createUser(string $name): UsersModel {
		return UsersModel::withoutEvents(fn() => UsersModel::query()->forceCreate([
			'name'              => $name,
			'email'             => "$name@example.test",
			'password'          => 'x',
			'email_verified_at' => now(),
		]));
	}

	/** Policy mẫu từ chối mọi lần sửa. Policy này cho sửa đúng một người. */
	private function allowEditing(UsersModel $user): void {
		$policy = new class extends UsersModelPolicy {

			public static int $id;

			public function update($user, ?UsersModel $model = null) {
				return $model?->id === self::$id;
			}

		};
		$policy::$id = $user->id;

		Gate::policy(UsersModel::class, $policy::class);
	}

	/** Mở (GET) hoặc lưu (POST) form của người dùng có id này. */
	private function visit(string $method, int $id, array $data = []): void {
		$request = Request::create("/wp-admin/admin.php?page=wpsp&tab=users&doaction=edit&id=$id", $method, $data);
		$request->setUserResolver(fn() => auth()->user());
		$request->setLaravelSession($this->app['session.store']);
		$this->app->instance('request', $request);
		$_REQUEST = $request->all();

		$route  = RouteMap::instance()->getMap()['AdminPages'][$method === 'GET' ? 'wpsp.users.edit' : 'wpsp.users.update']['route_data'];
		$router = new AdminPagesRoute();
		(fn() => $this->request = $request)->call($router);
		$router->execute($route);
	}

	/** Lưu form, trả về địa chỉ được chuyển tới. */
	private function save(array $data): string {
		$url = null;

		// Action gọi exit sau khi chuyển trang, nên dừng lại ngay ở bước chuyển trang.
		$this->mock(ResponseFactory::class)->shouldReceive('redirectTo')->once()->andReturnUsing(function($to) use (&$url) {
			$url = $to;
			throw new \LogicException('redirected');
		});

		try {
			$this->visit('POST', $this->user->id, $data + ['_wpnonce' => 'nonce-wpsp_update_user']);
		}
		catch (\LogicException $e) {
			$this->assertSame('redirected', $e->getMessage());
		}

		return $url;
	}

	private function assertRefused(string $method): void {
		try {
			$this->visit($method, $this->user->id, ['name' => 'changed', 'email' => 'changed@example.test', '_wpnonce' => 'nonce-wpsp_update_user']);
			$this->fail("$method was not refused.");
		}
		catch (\FakeWpDie $e) {
			$this->assertSame(403, $e->getCode());
		}

		$this->assertSame('someone', $this->user->fresh()->name);
	}

	/*
	 *
	 */

	public function test_the_form_opens_with_the_user_in_the_url() {
		$this->allowEditing($this->user);

		$this->visit('GET', $this->user->id);

		$view = $this->app['view']->make('admin-pages.wpsp.users');
		$this->app['events']->dispatch('composing: ' . $view->name(), [$view]);

		$this->assertTrue($this->user->is($view->getData()['selected_user'] ?? null));
	}

	public function test_saving_updates_the_user_and_returns_to_the_form() {
		$this->allowEditing($this->user);

		$url = $this->save(['name' => 'new name', 'email' => 'someone@example.test']);

		$this->assertSame('new name', $this->user->fresh()->name);
		$this->assertTrue($this->user->fresh()->hasVerifiedEmail(), 'The email did not change.');

		parse_str(parse_url($url, PHP_URL_QUERY), $query);
		$this->assertEquals(
			['page' => 'wpsp', 'tab' => 'users', 'doaction' => 'edit', 'id' => $this->user->id, 'updated' => 1],
			$query
		);
	}

	public function test_a_new_email_requires_a_new_verification() {
		$this->allowEditing($this->user);

		$this->save(['name' => 'someone', 'email' => 'new@example.test']);

		$this->assertSame('new@example.test', $this->user->fresh()->email);
		$this->assertFalse($this->user->fresh()->hasVerifiedEmail());
	}

	public function test_the_policy_decides_for_the_user_in_the_url() {
		$this->allowEditing(auth()->user());

		$this->assertRefused('GET');
		$this->assertRefused('POST');
	}

	public function test_the_sample_policy_refuses_everyone() {
		$this->assertRefused('GET');
		$this->assertRefused('POST');
	}

	public function test_saving_requires_a_valid_nonce() {
		$this->allowEditing($this->user);
		$this->expectException(\FakeWpDie::class);
		$this->expectExceptionCode(403);

		$this->visit('POST', $this->user->id, ['name' => 'changed', 'email' => 'changed@example.test', '_wpnonce' => 'wrong']);
	}

	public function test_an_unknown_user_is_not_found() {
		$this->allowEditing($this->user);
		$this->expectException(\FakeWpDie::class);
		$this->expectExceptionCode(404);

		$this->visit('GET', 999);
	}

	public function test_the_edited_user_may_keep_the_name_and_email_but_not_take_those_of_another() {
		$passes = function(string $name) {
			$request = new UsersUpdateRequest();
			$request->setUserResolver(fn() => auth()->user());
			$request->input_user_id = $this->user->id;

			return validator(['name' => $name, 'email' => "$name@example.test"], $request->rules())->passes();
		};

		$this->assertTrue($passes('someone'));
		$this->assertFalse($passes('admin'));
	}

}
