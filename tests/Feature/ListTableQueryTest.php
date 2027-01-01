<?php

namespace WPSP\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WPSP\App\Models\UsersModel;
use WPSP\App\Services\TestService;
use WPSP\App\WordPress\ListTables;
use WPSP\Funcs;
use WPSP\Tests\TestCase;

/** "paged", "orderby", "order" trên URL là do người dùng nhập: giá trị lạ không được làm hỏng bảng. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class ListTableQueryTest extends TestCase {

	use RefreshDatabase;

	protected function setUp(): void {
		require_once __DIR__ . '/../Support/wordpress-admin.php';

		parent::setUp();
	}

	/** Tạo bảng mà không chạy phần đăng ký với WordPress. */
	private function table(string $class, array $query): object {
		$table = (new \ReflectionClass($class))->newInstanceWithoutConstructor();
		(function() use ($query) {
			$this->request = Request::create('/wp-admin/admin.php', 'GET', $query);
			$this->funcs   = Funcs::instance();
		})->call($table);
		$table->customProperties($this->app->make(TestService::class));

		return $table;
	}

	/** Các giá trị sẽ dùng để truy vấn. */
	private function sorting(object $table): array {
		return (fn() => [$this->paged, $this->orderby, $this->order])->call($table);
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

	#[DataProvider('listTables')]
	public function test_unknown_values_fall_back_to_the_default(string $class) {
		$default = $this->sorting($this->table($class, []));

		$this->assertSame([1, 'id', 'desc'], $default);

		foreach ([['abc', 'nope', 'sideways'], ['-3', 'id;--', ''], ['0', ['id'], ['asc']], [['2'], '', '1']] as [$paged, $orderby, $order]) {
			$this->assertSame($default, $this->sorting($this->table($class, compact('paged', 'orderby', 'order'))));
		}
	}

	/** Mọi tiêu đề cột bấm được vẫn sắp xếp được. */
	#[DataProvider('listTables')]
	public function test_every_sortable_column_still_works(string $class) {
		foreach ($this->table($class, [])->get_sortable_columns() as [$column]) {
			$this->assertSame([2, $column, 'asc'], $this->sorting($this->table($class, ['paged' => '2', 'orderby' => $column, 'order' => 'asc'])));
		}
	}

	public function test_the_users_table_shows_plugin_users_with_unknown_values() {
		foreach (['first', 'second'] as $name) {
			UsersModel::withoutEvents(fn() => UsersModel::query()->forceCreate(['name' => $name, 'email' => "$name@example.test", 'password' => 'x']));
		}

		$rows = $this->table(ListTables\Users::class, ['paged' => 'abc', 'orderby' => 'nope'])->get_data();

		$this->assertSame(['second', 'first'], array_column($rows, 'name'));
	}

}
