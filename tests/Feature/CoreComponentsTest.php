<?php

namespace WPSP\Tests\Feature;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WPSP\App\Widen\Integrations\Integration;
use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\Funcs;
use WPSP\Tests\TestCase;
use WPSPCORE\App\Database\OptionModel;
use WPSPCORE\App\WordPress\Schedules\BaseSchedule;
use WPSPCORE\App\WordPress\WPRoles\BaseWPRole;

/** Vai trò, lịch chạy, tích hợp, OptionModel và các hàm phụ của core. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class CoreComponentsTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/../Support/wordpress-components.php';

		parent::setUp();
	}

	/** Nhận cả danh sách tên và cách khai báo của WordPress: tên => có cấp hay không. */
	public function test_role_capabilities_accept_both_formats() {
		add_role('tester', 'Test')->add_cap('upload_files');

		(new RoleWithCapabilities())->init('tester');

		$this->assertSame([
			'upload_files' => false,
			'edit_pages'   => true,
			'read'         => true,
			'edit_posts'   => false,
			'_role_bookmark_' . Funcs::instance()->_getAppShortName() => true,
		], get_role('tester')->capabilities);
	}

	/** Mỗi site con có lịch riêng: hủy kích hoạt toàn mạng phải xóa ở mọi site, hủy ở một site thì giữ các site khác. */
	public function test_network_deactivation_clears_the_schedule_of_every_site() {
		$schedules = fn() => array_keys(array_filter($GLOBALS['fake_wp']['cron']));
		$schedule  = fn() => array_map(function($site) {
			switch_to_blog($site);
			wp_schedule_event(time(), 'daily', 'wpsp_test_schedule');
			restore_current_blog();
		}, [1, 2, 3]);

		(new ScheduleForTest())->init();
		$this->assertSame([1], $schedules());
		[$deactivate] = $GLOBALS['fake_wp']['deactivation'];

		$schedule();
		$deactivate(false);
		$this->assertSame([2, 3], $schedules());

		$schedule();
		$deactivate(true);
		$this->assertSame([], $schedules());
		$this->assertSame(1, get_current_blog_id());
		$this->assertSame([], $GLOBALS['fake_wp']['stack']);
	}

	/** Lỗi kiểu \Error cũng chỉ bỏ gói đó, các gói sau vẫn chạy. */
	public function test_a_broken_integration_does_not_stop_the_site() {
		config(['app.debug' => false]);

		Integration::instance()->registerSpecificIntegrationPackages([BrokenIntegration::class, WorkingIntegration::class]);

		$this->assertSame(1, WorkingIntegration::$ran);
	}

	/** Kết quả phải giống SQL: cột không có giá trị không lớn hay nhỏ hơn gì cả, true / false là 1 / 0. */
	public function test_option_query_compares_like_a_database() {
		$names = fn(...$where) => OptionModelForTest::where(...$where)->pluck('name');

		$this->assertSame(['a', 'b'], $names('price', '<', 10));
		$this->assertSame(['a', 'b'], $names('price', '<=', 5));
		$this->assertSame(['a', 'b', 'e'], $names('price', '>=', 0));
		$this->assertSame([], $names('price', '>', null));
		$this->assertSame(['b', 'c'], $names('active', false));
		$this->assertSame(['b', 'c'], $names('active', 0));
		$this->assertSame(['a', 'd'], $names('active', true));
		$this->assertSame(['a', 'd', 'e'], $names('active', '!=', false));
		$this->assertSame(['b', 'c'], OptionModelForTest::query()->whereIn('active', [false])->pluck('name'));
	}

	/** Giá trị có ký tự đặc biệt phải tới nơi còn nguyên. */
	public function test_build_url_encodes_values() {
		$args = ['a' => 'a&b', 'b' => 'c#d', 'c' => 'e+f', 'd' => 'x=1?y', 'e' => 'tiếng Việt', 'f' => ['g' => '50%', 'h' => 'i&j']];
		$url  = Funcs::instance()->_buildUrl('https://example.com/wp-admin/admin.php?page=x', $args);

		$this->assertNull(parse_url($url, PHP_URL_FRAGMENT));
		parse_str(parse_url($url, PHP_URL_QUERY), $query);
		$this->assertSame(['page' => 'x'] + $args, $query);
	}

	public function test_prefix_is_removed_only_from_the_start_of_keys() {
		$funcs = Funcs::instance();

		$this->assertSame(['a' => 1, 'top_b' => 2, 'C' => 3], $funcs->_removePrefixArrayKeys(['p_a' => 1, 'top_b' => 2, 'P_C' => 3], 'p_'));
		$this->assertSame(['a' => 1, 'xy/b' => 2], $funcs->_removePrefixArrayKeys(['x./a' => 1, 'xy/b' => 2], 'x./'));
	}

	public function test_array_items_can_be_found_by_zero() {
		$items = [['id' => 1, 'n' => 5], ['id' => 2, 'n' => 0], ['id' => 3]];

		$this->assertSame($items[1], Funcs::instance()->_getArrItemByKeyValue($items, 'n', 0));
		$this->assertSame($items[0], Funcs::instance()->_getArrItemByKeyValue($items, 'n'));
	}

	/** Ngày đã qua và chuỗi sai trả về hiện tại, không phát warning. */
	public function test_past_and_invalid_dates_do_not_raise_warnings() {
		// Ghi lại chứ không ném exception: hàm cần kiểm tra tự bắt mọi exception.
		$warnings = [];
		set_error_handler(static function($level, $message) use (&$warnings) {
			$warnings[] = $message;
			return true;
		});

		try {
			foreach (['2020-01-01', 'khong phai ngay', '-1 day'] as $value) {
				$this->assertEqualsWithDelta(time(), Funcs::instance()->_normalizeDateTime($value)->getTimestamp(), 5, $value);
			}

			$this->assertEqualsWithDelta(time() + 1209600, Funcs::instance()->_normalizeDateTime('2 weeks')->getTimestamp(), 5);
		}
		finally {
			restore_error_handler();
		}

		$this->assertSame([], $warnings);
	}

}

class RoleWithCapabilities extends BaseWPRole {

	use InstancesTrait;

	public $capabilities = ['edit_pages', 'read' => true, 'edit_posts' => false, 'upload_files' => 0];

}

class ScheduleForTest extends BaseSchedule {

	use InstancesTrait;

	public $hook              = 'wpsp_test_schedule';
	public $interval          = 'daily';
	public $callback_function = 'handle';

	public function handle() {}

}

class OptionModelForTest extends OptionModel {

	protected static string $option = 'wpsp_test_option_model';

	public static function rows(): array {
		return [
			['name' => 'a', 'price' => 5, 'active' => 1],
			['name' => 'b', 'price' => 0, 'active' => 0],
			['name' => 'c', 'active' => false],
			['name' => 'd', 'price' => null, 'active' => true],
			['name' => 'e', 'price' => 20],
		];
	}

}

class BrokenIntegration {

	public function getActivate() {
		return true;
	}

	public function init() {
		throw new \TypeError('Lỗi cố ý của bài test.');
	}

}

class WorkingIntegration {

	public static int $ran = 0;

	public function getActivate() {
		return true;
	}

	public function init() {
		self::$ran++;
	}

}
