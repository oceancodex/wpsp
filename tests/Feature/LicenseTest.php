<?php

namespace WPSP\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WPSP\App\Models\SettingsModel;
use WPSP\App\WordPress\License\License;
use WPSP\Tests\TestCase;

/** License key chỉ được gửi tới máy chủ khai báo trong config, và lỗi không được lưu vào cache. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class LicenseTest extends TestCase {

	use RefreshDatabase;

	private const SERVER = 'https://license.test/check';

	protected function setUp(): void {
		require_once __DIR__ . '/../Support/wordpress-http.php';

		parent::setUp();
	}

	private function saveKey(): void {
		SettingsModel::withoutEvents(fn() => SettingsModel::query()->forceCreate([
			'key'   => 'settings',
			'value' => json_encode(['license_key' => 'KEY-FOR-TEST']),
		]));
	}

	private function respond(int $code, string $body): void {
		$GLOBALS['fake_wp']['response'] = compact('code', 'body');
	}

	public function test_nothing_is_sent_by_default() {
		$this->saveKey();

		$this->assertFalse(License::checkLicense(true)['success']);
		$this->assertSame([], $GLOBALS['fake_wp']['requests']);
	}

	public function test_nothing_is_sent_without_a_key() {
		config(['app.license_check_url' => self::SERVER]);

		$this->assertFalse(License::checkLicense(true)['success']);
		$this->assertSame([], $GLOBALS['fake_wp']['requests']);
	}

	public function test_the_key_is_sent_as_json_and_the_answer_is_cached() {
		config(['app.license_check_url' => self::SERVER]);
		$this->saveKey();
		$this->respond(200, '{"data":{"valid":true}}');

		$this->assertSame(['valid' => true], License::checkLicense()['data']);
		$this->assertSame(['valid' => true], License::checkLicense()['data']);

		$this->assertCount(1, $GLOBALS['fake_wp']['requests']);
		[$url, $args] = $GLOBALS['fake_wp']['requests'][0];
		$this->assertSame(self::SERVER, $url);
		$this->assertSame('application/json', $args['headers']['Content-Type']);
		$this->assertSame(['license_key' => 'KEY-FOR-TEST', 'domain' => 'shop.test'], json_decode($args['body'], true));

		License::checkLicense(true);
		$this->assertCount(2, $GLOBALS['fake_wp']['requests']);
	}

	public static function failures(): array {
		return [
			'no connection' => [null],
			'server error'  => [['code' => 500, 'body' => '{"data":{"valid":true}}']],
			'not JSON'      => [['code' => 200, 'body' => '<html></html>']],
		];
	}

	#[DataProvider('failures')]
	public function test_an_error_is_not_cached(?array $response) {
		config(['app.license_check_url' => self::SERVER]);
		$this->saveKey();
		$GLOBALS['fake_wp']['response'] = $response ?? new \WP_Error('No connection');

		$this->assertFalse(License::checkLicense()['success']);

		$this->respond(200, '{"data":{"valid":true}}');
		$this->assertTrue(License::checkLicense()['success']);
	}

	public function test_the_key_is_checked_once_a_day() {
		$routes = file_get_contents(base_path('routes/Schedules.php'));

		$this->assertMatchesRegularExpression("/'wpsp_check_license'.*'interval' => 'daily'/", $routes);
	}

}
