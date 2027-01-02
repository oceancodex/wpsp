<?php

namespace WPSP\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Spatie\Permission\Models\Permission;
use WPSP\App\Http\Controllers\AjaxsController;
use WPSP\App\Http\Middleware\SharedDataCapability;
use WPSP\App\Models\UsersModel;
use WPSP\App\Widen\Routes\RouteMap;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_tab_permissions;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_tab_users;
use WPSP\App\WordPress\ListTables;
use WPSP\Routes\AdminPages;
use WPSP\Tests\TestCase;

/** Bảng của plugin dùng chung cho cả mạng: biên tập viên và quản trị viên của một site con không được xem, sửa, xoá. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class AdminPermissionTest extends TestCase {

	use RefreshDatabase;

	private const EDITOR        = ['read', 'editor', 'edit_others_posts'];
	private const ADMINISTRATOR = ['read', 'administrator', 'edit_others_posts', 'manage_options'];
	private const NETWORK_ADMIN = [...self::ADMINISTRATOR, 'manage_network_options'];

	protected function setUp(): void {
		require_once __DIR__ . '/../Support/wordpress-admin.php';

		parent::setUp();
	}

	/** [quyền của người dùng, multisite, được phép hay không] */
	public static function people(): array {
		return [
			'editor'                        => [self::EDITOR, false, false],
			'administrator'                 => [self::ADMINISTRATOR, false, true],
			'administrator of one sub site' => [self::ADMINISTRATOR, true, false],
			'network administrator'         => [self::NETWORK_ADMIN, true, true],
		];
	}

	private function actAs(array $caps, bool $multisite): void {
		$GLOBALS['fake_wp'] = ['caps' => $caps, 'multisite' => $multisite];
	}

	private function request(array $query): Request {
		$_REQUEST = $query;

		return Request::create('/wp-admin/admin.php', 'GET', $query);
	}

	/** Tạo trang, bảng mà không chạy phần đăng ký với WordPress. */
	private function make(string $class, Request $request): object {
		$object = (new \ReflectionClass($class))->newInstanceWithoutConstructor();
		(fn() => $this->request = $request)->call($object);

		return $object;
	}

	private function createUser(string $name): UsersModel {
		return UsersModel::withoutEvents(fn() => UsersModel::query()->forceCreate([
			'name'              => $name,
			'email'             => "$name@example.test",
			'password'          => 'x',
			'email_verified_at' => now(),
		]));
	}

	/*
	 *
	 */

	#[DataProvider('people')]
	public function test_the_middleware_checks_who_may_use_shared_data(array $caps, bool $multisite, bool $allowed) {
		$this->actAs($caps, $multisite);

		$this->assertSame($allowed, (new SharedDataCapability())->handle($this->request([]), fn() => true));
	}

	public function test_every_route_with_shared_data_uses_the_middleware() {
		(new AdminPages())->admin_pages();

		$tabs    = ['license', 'database', 'settings', 'tools', 'table', 'roles', 'permissions', 'users', 'activity_log'];
		$checked = [];

		foreach (RouteMap::instance()->getMap()['AdminPages'] as $name => $route) {
			$tab = explode('.', $name)[1] ?? '';

			if (in_array($tab, $tabs, true)) {
				$this->assertStringContainsString(
					json_encode(SharedDataCapability::class),
					json_encode($route['route_data']->middlewares),
					$name
				);
				$checked[$tab] = true;
			}
		}

		$this->assertEqualsCanonicalizing($tabs, array_keys($checked));
	}

	#[DataProvider('people')]
	public function test_bulk_delete_checks_the_permission(array $caps, bool $multisite, bool $allowed) {
		$this->actAs($caps, $multisite);
		$user    = $this->createUser('victim');
		$request = $this->request(['action' => 'delete', 'items' => [$user->id], '_wpnonce' => 'nonce-bulk-items']);

		try {
			$this->make(ListTables\Users::class, $request)->process_bulk_action();
			$this->assertTrue($allowed);
		}
		catch (\FakeWpDie $e) {
			$this->assertFalse($allowed, $e->getMessage());
			$this->assertSame(403, $e->getCode());
		}

		$this->assertSame($allowed, $user->fresh() === null);
	}

	/** Action này xoá được mọi bảng của plugin, và không đi qua middleware của trang quản trị. */
	#[DataProvider('people')]
	public function test_the_database_ajax_action_checks_the_permission(array $caps, bool $multisite, bool $allowed) {
		$this->actAs($caps, $multisite);

		try {
			$this->make(AjaxsController::class, $this->request(['type' => 'check_database_version_newest', 'nonce' => 'nonce-wpsp']))->handleDatabase();
			$this->fail('There is no response.');
		}
		catch (\FakeJsonResponse $e) {
			$this->assertSame($allowed ? 200 : 403, $e->getCode(), $e->getMessage());
		}
	}

	#[DataProvider('people')]
	public function test_the_database_nonce_is_only_printed_for_people_who_may_use_it(array $caps, bool $multisite, bool $allowed) {
		require_once __DIR__ . '/../Support/wordpress-urls.php';
		$this->actAs($caps, $multisite);

		$this->make(wpsp::class, $this->request([]))->localizeScripts();

		$this->assertSame($allowed ? 'nonce-wpsp' : '', $GLOBALS['fake_wp']['localized']['wpsp_localize']['nonce']);
	}

	/** Telescope, Log Viewer... cũng lưu dữ liệu của cả mạng. */
	#[DataProvider('people')]
	public function test_package_dashboards_check_the_permission(array $caps, bool $multisite, bool $allowed) {
		$this->actAs($caps, $multisite);

		$routes     = (require config_path('app.php'))['package_routes'];
		$dashboards = ['telescope*', 'horizon*', 'pulse*', 'log-viewer*', 'graphiql*', 'nova*', 'docs', 'docs.*', 'docs/*', 'clockwork*', '_ignition/*', '_boost/*'];

		foreach ($dashboards as $pattern) {
			$this->assertSame($allowed, current_user_can($routes[$pattern]), $pattern);
		}
	}

	/** Cả các bảng còn lại. */
	#[DataProvider('listTables')]
	public function test_no_list_table_lets_an_editor_run_a_bulk_action(string $class) {
		$this->actAs(self::EDITOR, false);
		$this->expectException(\FakeWpDie::class);

		$this->make($class, $this->request(['action' => 'delete', 'items' => [1], '_wpnonce' => 'nonce-bulk-items']))->process_bulk_action();
	}

	public static function listTables(): array {
		return [
			'users'        => [ListTables\Users::class],
			'roles'        => [ListTables\Roles::class],
			'permissions'  => [ListTables\Permissions::class],
			'settings'     => [ListTables\Settings::class],
			'activity log' => [ListTables\ActivityLogListTable::class],
		];
	}

	#[DataProvider('people')]
	public function test_bulk_edit_checks_the_permission(array $caps, bool $multisite, bool $allowed) {
		$this->actAs($caps, $multisite);
		$user = $this->createUser('before');

		$request = $this->request([
			'items'            => [$user->id],
			'bulk_edit'        => ['name' => 'after'],
			'_wpsp_bulk_nonce' => 'nonce-wpsp_bulk_edit_users',
		]);

		try {
			$this->make(wpsp_tab_users::class, $request)->bulkUpdate($request);
			$this->assertTrue($allowed);
		}
		catch (\FakeWpDie) {
			$this->assertFalse($allowed);
		}

		$this->assertSame($allowed ? 'after' : 'before', $user->fresh()->name);
		$this->assertTrue($user->fresh()->hasVerifiedEmail());
	}

	/** Form "Add new" ở tab Permissions. */
	#[DataProvider('people')]
	public function test_creating_a_permission_checks_the_permission(array $caps, bool $multisite, bool $allowed) {
		$this->actAs($caps, $multisite);
		(new AdminPages())->admin_pages();
		$this->assertSame('post', strtolower(RouteMap::instance()->getMap()['AdminPages']['wpsp.permissions.update']['route_data']->method));

		$create = function(array $nonce) {
			$request = $this->request(['name' => 'edit articles', 'guard_name' => 'web'] + $nonce);

			try {
				$this->make(wpsp_tab_permissions::class, $request)->update($request);
				return true;
			}
			catch (\FakeWpDie $e) {
				$this->assertSame(403, $e->getCode());
				return false;
			}
		};

		$this->assertFalse($create([]), 'The nonce is missing.');
		$this->assertSame($allowed, $create(['_wpnonce' => 'nonce-wpsp_create_permission']));
		$this->assertSame($allowed ? 1 : 0, Permission::query()->where('name', 'edit articles')->count());
	}

	public function test_bulk_edit_of_the_email_requires_a_new_verification() {
		$this->actAs(self::ADMINISTRATOR, false);
		$user = $this->createUser('someone');
		$edit = function(string $email) use ($user) {
			$request = $this->request([
				'items'            => [$user->id],
				'bulk_edit'        => ['email' => $email],
				'_wpsp_bulk_nonce' => 'nonce-wpsp_bulk_edit_users',
			]);
			$this->make(wpsp_tab_users::class, $request)->bulkUpdate($request);
		};

		$edit('someone@example.test');
		$this->assertTrue($user->fresh()->hasVerifiedEmail(), 'The email did not change.');

		$edit('new@example.test');
		$this->assertSame('new@example.test', $user->fresh()->email);
		$this->assertFalse($user->fresh()->hasVerifiedEmail());
	}

}
