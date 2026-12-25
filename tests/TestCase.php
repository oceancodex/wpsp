<?php

namespace WPSP\Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use WPSPCORE\App\Database\FactoryResolver;

abstract class TestCase extends BaseTestCase {

	protected function setUp(): void {
		parent::setUp();

		// App dùng cho test không nạp provider của wpsp-core.
		FactoryResolver::register();
	}

}