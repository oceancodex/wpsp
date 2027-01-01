<?php

namespace WPSP\Tests\Feature;

use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WPSP\App\Http\Requests\UsersUpdateRequest;
use WPSP\App\Models\UsersModel;
use WPSP\App\Policies\UsersModelPolicy;
use WPSP\App\Widen\Routes\RouteMap;
use WPSP\App\Widen\Routes\AdminPages\AdminPages as AdminPagesRoute;
use WPSP\App\WordPress\ListTables\Users;
use WPSP\Routes\AdminPages;
use WPSP\Tests\TestCase;

/** Tạo, sửa và xóa một người dùng trong danh sách, chạy đúng như trong wp-admin: route → middleware → policy → action. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class UserAdminActionsTest extends TestCase {

	use RefreshDatabase;

	private UsersModel $user;

	protected function setUp(): void {
		require_once __DIR__ . '/../Support/wordpress-admin.php';

		parent::setUp();

		$GLOBALS['fake_wp']['caps'] = ['read', 'administrator', 'manage_options', 'edit_users', 'delete_users'];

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

	/** Policy mẫu từ chối mọi lần sửa, xóa. Policy này cho sửa, xóa đúng một người. */
	private function allow(UsersModel $user): void {
		$policy = new class extends UsersModelPolicy {

			public static int $id;

			public function update($user, ?UsersModel $model = null) {
				return $model?->id === self::$id;
			}

			public function delete($user, ?UsersModel $model = null) {
				return $model?->id === self::$id;
			}

		};
		$policy::$id = $user->id;

		Gate::policy(UsersModel::class, $policy::class);
	}

	/** Mở (GET) hoặc lưu (POST) form của người dùng có id này. */
	private function visit(string $method, int $id, array $data = []): void {
		$this->runRoute($method === 'GET' ? 'edit' : 'update', Request::create("/wp-admin/admin.php?page=wpsp&tab=users&doaction=edit&id=$id", $method, $data));
	}

	private function runRoute(string $name, Request $request): void {
		$request->setUserResolver(fn() => auth()->user());
		$request->setLaravelSession($this->app['session.store']);
		$this->app->instance('request', $request);
		$_REQUEST = $request->all();

		$route  = RouteMap::instance()->getMap()['AdminPages']["wpsp.users.$name"]['route_data'];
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
		$this->allow($this->user);

		$this->visit('GET', $this->user->id);

		$view = $this->app['view']->make('admin-pages.wpsp.users');
		$this->app['events']->dispatch('composing: ' . $view->name(), [$view]);

		$this->assertTrue($this->user->is($view->getData()['selected_user'] ?? null));
	}

	public function test_saving_updates_the_user_and_returns_to_the_form() {
		$this->allow($this->user);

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
		$this->allow($this->user);

		$this->save(['name' => 'someone', 'email' => 'new@example.test']);

		$this->assertSame('new@example.test', $this->user->fresh()->email);
		$this->assertFalse($this->user->fresh()->hasVerifiedEmail());
	}

	public function test_the_policy_decides_for_the_user_in_the_url() {
		$this->allow(auth()->user());

		$this->assertRefused('GET');
		$this->assertRefused('POST');
	}

	public function test_the_sample_policy_refuses_everyone() {
		$this->assertRefused('GET');
		$this->assertRefused('POST');
	}

	public function test_saving_requires_a_valid_nonce() {
		$this->allow($this->user);
		$this->expectException(\FakeWpDie::class);
		$this->expectExceptionCode(403);

		$this->visit('POST', $this->user->id, ['name' => 'changed', 'email' => 'changed@example.test', '_wpnonce' => 'wrong']);
	}

	public function test_an_unknown_user_is_not_found() {
		$this->allow($this->user);
		$this->expectException(\FakeWpDie::class);
		$this->expectExceptionCode(404);

		$this->visit('GET', 999);
	}

	/*
	 * Tạo.
	 */

	/** Gửi form "Add new user". Trả về lỗi của từng trường, [] nếu đã tạo xong và chuyển về danh sách. */
	private function create(array $data): array {
		$GLOBALS['fake_wp']['caps'][] = 'create_users';

		// Policy mẫu từ chối mọi lần tạo.
		Gate::policy(UsersModel::class, (new class extends UsersModelPolicy {

			public function create($user) {
				return true;
			}

		})::class);

		// Action gọi exit sau khi quay lại form, nên dừng ngay ở send().
		$redirector = new class($this->app['url']) extends Redirector {

			protected function createRedirect($path, $status, $headers) {
				$response = new class($path, $status, $headers) extends RedirectResponse {

					public function send(bool $flush = true): static {
						throw new \LogicException('back to the form');
					}

				};

				return $response->setSession($this->session)->setRequest($this->generator->getRequest());
			}

		};
		$redirector->setSession($this->app['session.store']);
		$this->app->instance('redirect', $redirector);

		try {
			$this->runRoute('create', Request::create('/wp-admin/admin.php?page=wpsp&tab=users&doaction=create', 'POST', $data + [
				'name'     => 'new user',
				'email'    => 'new@example.test',
				'password' => '123456',
				'_wpnonce' => 'nonce-wpsp_create_user',
			]));
			$this->fail('No redirect.');
		}
		catch (\FakeWpRedirect $e) {
			$this->assertSame('http://localhost/wp-admin/admin.php?page=wpsp&tab=users&saved=true', $e->getMessage());

			return [];
		}
		catch (\LogicException $e) {
			$this->assertSame('back to the form', $e->getMessage());
			$this->assertNull(old('password'));

			return $this->app['session.store']->get('errors')->messages();
		}
	}

	public function test_the_create_form_adds_a_user() {
		$this->assertSame([], $this->create([]));

		$user = UsersModel::query()->where('email', 'new@example.test')->sole();
		$this->assertSame('new user', $user->name);
		$this->assertTrue(Hash::check('123456', $user->password));
	}

	public static function invalidUsers(): array {
		return [
			'name taken'          => [['name' => 'someone'], ['name' => ['Tên đã được sử dụng.']]],
			'email taken'         => [['email' => 'someone@example.test'], ['email' => ['Email đã được sử dụng.']]],
			'not an email'        => [['email' => 'x'], ['email' => ['Email không hợp lệ.']]],
			'no email'            => [['email' => ''], ['email' => ['Email là bắt buộc.']]],
			'name is a list'      => [['name' => ['x']], ['name']],
			'email is too long'   => [['email' => 'a@' . str_repeat(str_repeat('b', 60) . '.', 5) . 'test'], ['email']],
			'no password'         => [['password' => ''], ['password']],
			'password is a list'  => [['password' => ['x']], ['password']],
		];
	}

	/** Chỉ ghi tên trường: không kiểm tra nội dung thông báo của Laravel. */
	#[DataProvider('invalidUsers')]
	public function test_the_create_form_reports_invalid_data(array $data, array $errors) {
		$actual = $this->create($data);

		$this->assertSame($errors, array_is_list($errors) ? array_keys($actual) : $actual);
		$this->assertSame(is_array($data['name'] ?? null) ? null : $data['name'] ?? 'new user', old('name'));
		$this->assertSame(2, UsersModel::query()->count());
	}

	public function test_the_create_form_shows_the_errors_and_keeps_the_input() {
		$this->create(['name' => 'Tên <mới>', 'email' => 'someone@example.test', 'password' => 'secret-for-test']);

		$html = view('admin-pages.wpsp.users', [
			'menuSlug'        => 'wpsp',
			'current_request' => Request::create('/wp-admin/admin.php?page=wpsp&tab=users&doaction=create'),
			'errors'          => $this->app['session.store']->get('errors'),
		])->renderSections()['content'];

		$this->assertStringContainsString('<div class="mt-1 text-danger">Email đã được sử dụng.</div>', $html);
		$this->assertSame(1, substr_count($html, 'text-danger'));
		$this->assertStringContainsString('value="Tên &lt;mới&gt;"', $html);
		$this->assertStringContainsString('value="someone@example.test"', $html);
		$this->assertStringNotContainsString('secret-for-test', $html);
	}

	/** Gửi form hai lần cùng lúc: cả hai qua bước validate, lần sau vướng unique key của database. */
	public function test_creating_the_same_user_twice_at_the_same_time_reports_the_email_as_taken() {
		UsersModel::creating(fn() => UsersModel::query()->toBase()->insert(['name' => 'first', 'email' => 'new@example.test', 'password' => 'x']));

		$this->assertSame(['email' => ['Email đã được sử dụng.']], $this->create([]));
	}

	/*
	 * Xóa.
	 */

	/** Bấm link Delete của người dùng trong danh sách. $pattern, $replacement sửa địa chỉ của link trước khi bấm. */
	private function clickDelete(string $pattern = '/^/', string $replacement = ''): void {
		$table = (new \ReflectionClass(Users::class))->newInstanceWithoutConstructor();
		preg_match('/href="([^"]+)">Delete</', $table->column_name(['id' => $this->user->id, 'name' => 'someone']), $link);

		$this->runRoute('delete', Request::create(preg_replace($pattern, $replacement, html_entity_decode($link[1]))));
	}

	public function test_the_delete_link_deletes_only_that_user_and_returns_to_the_list() {
		$this->allow($this->user);

		try {
			$this->clickDelete();
			$this->fail('No redirect.');
		}
		catch (\FakeWpRedirect $e) {
			$this->assertSame('http://localhost/wp-admin/admin.php?page=wpsp&tab=users&deleted=true', $e->getMessage());
		}

		$this->assertNull($this->user->fresh());
		$this->assertSame(1, UsersModel::query()->count());
	}

	public static function refusedDeletes(): array {
		return [
			'sample policy'         => [false, 'delete_users'],
			'no permission'         => [true, 'edit_users'],
			'no nonce'              => [true, 'delete_users', '/&_wpnonce=.*/', ''],
			'nonce of another user' => [true, 'delete_users', '/(_wpnonce=.*_)\d+/', '${1}999'],
		];
	}

	#[DataProvider('refusedDeletes')]
	public function test_deleting_is_refused(bool $allowed, string $capability, string ...$change) {
		$GLOBALS['fake_wp']['caps'] = ['read', 'administrator', 'manage_options', $capability];
		if ($allowed) $this->allow($this->user);

		try {
			$this->clickDelete(...$change);
			$this->fail('Not refused.');
		}
		catch (\FakeWpDie $e) {
			$this->assertSame(403, $e->getCode());
		}

		$this->assertNotNull($this->user->fresh());
	}

	/*
	 *
	 */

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
