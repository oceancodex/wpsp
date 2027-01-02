<?php

namespace WPSP\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPSPCORE\App\Support\Facades\Cache;
use WPSPCORE\App\Support\Facades\Gate;

class FacadeTest extends TestCase {

	/** IDE dễ gợi ý nhầm facade của core: phải báo lỗi rõ ràng, trước đây gọi vòng lặp tới khi hết bộ nhớ. */
	public function test_facades_of_the_core_say_which_class_to_use(): void {
		foreach ([Cache::class, Gate::class] as $facade) {
			try {
				$facade::has('x');
				$this->fail("$facade should not work.");
			}
			catch (\RuntimeException $e) {
				$this->assertStringContainsString('facade of your plugin', $e->getMessage());
				$this->assertStringContainsString($facade, $e->getMessage());
			}
		}
	}

}
