<?php

namespace WPSP\Tests\Feature;

use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use WPSP\Tests\TestCase;
use WPSPCORE\App\Cache\Stores\DatabaseStore;
use WPSPCORE\App\Cache\WordPressDrivers;

/** Cache "database" tự chạy lại khi nhiều request tranh nhau một khóa. */
class DatabaseStoreTest extends TestCase {

	private Repository $cache;
	private int        $deadlocks = 0;

	protected function setUp(): void {
		parent::setUp();

		Schema::create('test_cache', function($table) {
			$table->string('key')->primary();
			$table->mediumText('value');
			$table->integer('expiration');
		});

		config(['cache.stores.test_database' => ['driver' => 'database', 'table' => 'test_cache']]);
		WordPressDrivers::register($this->app['cache']);
		$this->cache = $this->app['cache']->store('test_database');
		$this->cache->put('count', 1, 60);

		DB::connection()->beforeExecuting(function() {
			if ($this->deadlocks > 0) {
				$this->deadlocks--;
				throw new \PDOException('SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock; try restarting transaction');
			}
		});
	}

	protected function tearDown(): void {
		$this->deadlocks = 0;
		Schema::dropIfExists('test_cache');

		parent::tearDown();
	}

	public static function calls(): array {
		return [
			'get'       => ['get', ['count'], 1],
			'put'       => ['put', ['k', 'a', 60], true],
			'add'       => ['add', ['k', 'a', 60], true],
			'increment' => ['increment', ['count', 2], 3],
			'decrement' => ['decrement', ['count', 2], -1],
			'forget'    => ['forget', ['count'], true],
		];
	}

	#[DataProvider('calls')]
	public function test_a_deadlock_is_retried(string $method, array $arguments, mixed $expected): void {
		$this->assertInstanceOf(DatabaseStore::class, $this->cache->getStore());

		$this->deadlocks = 2;
		$this->assertSame($expected, $this->cache->$method(...$arguments));
		$this->assertSame(0, $this->deadlocks);
	}

	public function test_it_gives_up_when_the_deadlock_stays(): void {
		$this->deadlocks = 1000;

		$this->expectExceptionMessage('Deadlock');
		$this->cache->getStore()->add('k', 'a', 60);
	}

	/** Deadlock hủy cả transaction của nơi gọi, chạy lại một câu lệnh thì phần trước đó bị mất. */
	public function test_it_does_not_retry_inside_a_transaction(): void {
		DB::beginTransaction();
		$this->deadlocks = 1;

		try {
			$this->cache->getStore()->add('k', 'a', 60);
			$this->fail('Lỗi phải được trả về cho transaction.');
		}
		catch (\PDOException $e) {
			$this->assertStringContainsString('Deadlock', $e->getMessage());
		}
		finally {
			DB::rollBack();
		}
	}

}
