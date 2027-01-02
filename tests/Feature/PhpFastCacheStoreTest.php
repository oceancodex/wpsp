<?php

namespace WPSP\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Phpfastcache\Core\Item\ExtendedCacheItemInterface;
use Phpfastcache\Core\Pool\ExtendedCacheItemPoolInterface;
use WPSPCORE\App\Cache\Stores\PhpFastCacheStore;

/** Cache "phpfastcache" khi nhiều request chạy cùng lúc. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class PhpFastCacheStoreTest extends TestCase {

	private array     $items      = [];
	private ?\Closure $duringRead = null;

	protected function setUp(): void {
		require_once __DIR__ . '/../Support/wordpress-options.php';
		require_once __DIR__ . '/../Support/phpfastcache.php';
	}

	/** Pool giả trên một mảng. $this->duringRead chạy giữa lúc đọc và lúc ghi, như một request khác chen vào. */
	private function store(): PhpFastCacheStore {
		$pool = $this->createStub(ExtendedCacheItemPoolInterface::class);
		$pool->method('hasItem')->willReturnCallback(function($key) {
			$exists = isset($this->items[$key]);
			$this->interrupt();
			return $exists;
		});
		$pool->method('getItem')->willReturnCallback(function($key) {
			$item = $this->item($key, $this->items[$key] ?? null);
			$this->interrupt();
			return $item;
		});
		$pool->method('save')->willReturnCallback(function($item) {
			$this->items[$item->getKey()] = $item->get();
			return true;
		});

		return new PhpFastCacheStore($pool, 'wpsp_test', PhpFastCacheStore::FLUSH_CLEAR);
	}

	private function item(string $key, mixed $value): ExtendedCacheItemInterface {
		$item = $this->createStub(ExtendedCacheItemInterface::class);
		$item->method('getKey')->willReturn($key);
		$item->method('isHit')->willReturn($value !== null);
		$item->method('get')->willReturnCallback(function() use (&$value) {
			return $value;
		});
		$item->method('set')->willReturnCallback(function($new) use (&$value, $item) {
			$value = $new;
			return $item;
		});
		$item->method('expiresAfter')->willReturn($item);

		return $item;
	}

	private function interrupt(): void {
		if ($callback = $this->duringRead) {
			$this->duringRead = null;
			$callback();
		}
	}

	public function test_only_one_request_gets_the_lock(): void {
		$first = $this->store()->lock('import', 60);

		$this->assertTrue($first->get());
		$this->assertFalse($this->store()->lock('import', 60)->get());
		$this->assertTrue($this->store()->restoreLock('import', $first->owner())->release());
		$this->assertTrue(($second = $this->store()->lock('import', 60))->get());
		$second->release();
	}

	/** Giữa lúc đọc và lúc ghi, request khác không được chen vào. */
	#[DataProvider('writes')]
	public function test_reading_and_writing_back_happen_under_a_lock(string $method, array $arguments, mixed $expected): void {
		$other            = null;
		$this->duringRead = function() use (&$other) {
			$other = $this->store()->lock('incr:k', 10)->get();
		};

		$this->assertSame($expected, $this->store()->$method(...$arguments));
		$this->assertFalse($other);

		// Xong việc thì trả khóa.
		$lock = $this->store()->lock('incr:k', 10);
		$this->assertTrue($lock->get());
		$lock->release();
	}

	public static function writes(): array {
		return ['add' => ['add', ['k', 'a', 60], true], 'increment' => ['increment', ['k', 2], 2], 'decrement' => ['decrement', ['k', 2], -2]];
	}

	public function test_add_and_increment_keep_their_results(): void {
		$store = $this->store();

		$this->assertTrue($store->add('a', 1, 60));
		$this->assertFalse($store->add('a', 9, 60));
		$this->assertSame(3, $store->increment('a', 2));
		$this->assertSame(2, $store->decrement('a'));
		$this->assertSame(2, $store->get('a'));
	}
}
