<?php

namespace WPSP\Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use WPSP\Database\Seeders\DatabaseSeeder;
use WPSP\WPSP;
use WPSPCORE\App\Database\FactoryResolver;

abstract class TestCase extends BaseTestCase {

	/** Facade, Funcs và model của plugin dùng chung app với test. */
	public function createApplication() {
		$app = parent::createApplication();

		WPSP::instance()->useApplication($app);

		// $this->seed() và "protected $seed = true" tìm tên này khi không có Database\Seeders\DatabaseSeeder của Laravel gốc.
		$app->bind('DatabaseSeeder', DatabaseSeeder::class);

		return $app;
	}

	protected function setUp(): void {
		parent::setUp();

		// App dùng cho test không nạp provider của wpsp-core.
		FactoryResolver::register();
	}

}