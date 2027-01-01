<?php

namespace WPSP\Tests\Feature;

use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WPSP\App\Widen\Routes\AdminPages\AdminPages;
use WPSP\Tests\TestCase;

/** jQuery ($.post, .load) và axios gửi kèm header riêng khi gọi trang quản trị: route vẫn phải chạy như request thường. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class AdminRoutesTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/../Support/wordpress-admin.php';

		parent::setUp();
	}

	/** [header của request, method] */
	public static function requests(): array {
		$headers = [
			'browser' => [],
			'jQuery'  => ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'],
			'axios'   => ['HTTP_ACCEPT' => 'application/json, text/plain, */*'],
		];
		$cases   = [];

		foreach ($headers as $name => $server) {
			foreach (['GET', 'POST'] as $method) {
				$cases["$name $method"] = [$server, $method];
			}
		}

		return $cases;
	}

	#[DataProvider('requests')]
	public function test_admin_routes_run_for_every_kind_of_request(array $server, string $method) {
		$_SERVER = $server + $_SERVER;
		$request = Request::create('/wp-admin/admin.php?page=wpsp-test', $method, [], [], [], $server);
		$pages   = AdminPages::instance();
		(fn() => $this->request = $request)->call($pages);

		$pages->execute($pages->{strtolower($method)}('wpsp-test', [AdminRoutesTestPage::class, 'save']));

		$this->assertSame(1, AdminRoutesTestPage::$calls);
	}

}

class AdminRoutesTestPage {

	public static int $calls = 0;

	public function save(): void {
		self::$calls++;
	}

}
