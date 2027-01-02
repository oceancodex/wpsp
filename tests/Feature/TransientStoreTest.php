<?php

namespace WPSP\Tests\Feature;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use WPSPCORE\App\Cache\Locks\TransientLock;
use WPSPCORE\App\Cache\Stores\TransientStore;

/** Cache "transient" khi nhiều request chạy cùng lúc. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class TransientStoreTest extends TestCase {

	private TransientStore $store;

	protected function setUp(): void {
		require_once __DIR__ . '/../Support/wordpress-options.php';

		$this->store = new TransientStore('wpsp_test');
	}

	/** Một request khác ghi thẳng vào nơi lưu, request này chưa biết. */
	private function writtenByAnotherRequest(mixed $value, int $expiresAt): void {
		$GLOBALS['fake_wp']['db']['_transient_timeout_wpsp_test.k'] = $expiresAt;
		$GLOBALS['fake_wp']['db']['_transient_wpsp_test.k']         = ['v' => $value, 'e' => $expiresAt];
	}

	/** Đọc khóa hết hạn mà xóa thì mất luôn giá trị request khác vừa ghi. */
	public function test_reading_an_expired_key_keeps_the_new_value_of_another_request(): void {
		$this->writtenByAnotherRequest('old', time() - 10);
		get_option('_transient_wpsp_test.k');
		get_option('_transient_timeout_wpsp_test.k');

		$this->writtenByAnotherRequest('new', time() + 60);
		$this->assertNull($this->store->get('k'));
		$this->assertSame('new', $this->store->get('k'));
	}

	public function test_add_sees_the_value_of_another_request(): void {
		$this->assertNull($this->store->get('k'));
		$this->writtenByAnotherRequest('first', time() + 60);

		$this->assertFalse($this->store->add('k', 'second', 60));
		$this->assertSame('first', $this->store->get('k'));
	}

	public function test_add_replaces_an_expired_value_only_once(): void {
		$this->writtenByAnotherRequest('old', time() - 10);

		$this->assertTrue($this->store->add('k', 'a', 60));
		$this->assertFalse($this->store->add('k', 'b', 60));
		$this->assertSame('a', $this->store->get('k'));
	}

	/** Giá trị hết hạn đã bị WordPress dọn giữa chừng thì vẫn phải ghi được. */
	public function test_put_works_after_the_expired_row_was_cleaned(): void {
		$this->writtenByAnotherRequest('old', time() - 10);
		$this->assertNull($this->store->get('k'));
		$GLOBALS['fake_wp']['db'] = [];

		$this->assertTrue($this->store->put('k', 'new', 60));
		$this->assertSame('new', $GLOBALS['fake_wp']['db']['_transient_wpsp_test.k']['v']);
	}

	/** MySQL có thể hủy câu lệnh trả khóa (deadlock): bỏ qua thì các request khác phải chờ tới khi khóa hết hạn. */
	public function test_a_lock_is_released_after_a_deadlock(): void {
		$lock = new TransientLock('wp_options', 'wpsp_test.lock.', 'k', 10, null, [0, 1]);
		$this->assertTrue($lock->acquire());

		$GLOBALS['wpdb']->deadlocks = 2;
		$this->assertTrue($lock->release());
		$this->assertSame([], $GLOBALS['fake_wp']['db']);
	}

}
