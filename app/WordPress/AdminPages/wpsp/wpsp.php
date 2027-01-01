<?php

namespace WPSP\App\WordPress\AdminPages\wpsp;

use Illuminate\Http\Request;
use WPSP\App\Http\Middleware\SharedDataCapability;
use WPSP\App\Jobs\TestJob;
use WPSP\App\Models\SettingsModel;
use WPSP\App\Models\UsersModel;
use WPSP\App\Models\WPUsersModel;
use WPSP\App\Notifications\UsersVerifyEmailNotification;
use WPSP\App\Pipes\Users\FilterByName;
use WPSP\App\Services\TestService;
use WPSP\App\Widen\Support\Facades\Artisan;
use WPSP\App\Widen\Support\Facades\Auth;
use WPSP\App\Widen\Support\Facades\Blade;
use WPSP\App\Widen\Support\Facades\Bus;
use WPSP\App\Widen\Support\Facades\Config;
use WPSP\App\Widen\Support\Facades\File;
use WPSP\App\Widen\Support\Facades\Hash;
use WPSP\App\Widen\Support\Facades\Image;
use WPSP\App\Widen\Support\Facades\MaintenanceMode;
use WPSP\App\Widen\Support\Facades\Migration;
use WPSP\App\Widen\Support\Facades\Notification;
use WPSP\App\Widen\Support\Facades\Pipeline;
use WPSP\App\Widen\Support\Facades\Queue;
use WPSP\App\Widen\Support\Facades\Redirect;
use WPSP\App\Widen\Support\Facades\Redis;
use WPSP\App\Widen\Support\Facades\Storage;
use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\Funcs;
use WPSPCORE\App\WordPress\AdminPages\BaseAdminPage;

class wpsp extends BaseAdminPage {

	use InstancesTrait;

	/**
	 * WordPress admin page properties.
	 */
	public $menu_title             = 'WPSP';
	public $page_title             = 'WPSP'; // Thẻ <title> trong HTML.
	public $capability             = 'read';
//	public $menu_slug              = 'wpsp';
	public $icon_url               = 'dashicons-analytics';
	public $position               = 2;
//	public $parent_slug            = 'options-general.php';
//	public $priority               = 10;

	/**
	 * Parent properties.
	 */
	public $forceInit              = false;
//	public $forceInitPriority      = 10;
//	public $forceInitIsSubmenuPage = false;
//	public $forceInitParentSlug    = '';
//	public $forceInitPageTitle     = '';
//	public $forceInitMenuTitle     = '';
//	public $forceInitCapability    = null;
//	public $forceInitSlug          = null;
//	public $forceInitCallback      = null;
//	public $forceInitIconUrl       = null;
//	public $forceInitPosition      = null;

//	public $classes                = null;
//	public $isSubmenuPage          = false;
	public $firstSubmenuTitle      = 'WPSP';
	public $firstSubmenuClasses    = 'wpsp';
//	public $removeFirstSubmenu     = true;

//	public $showScreenOptions      = true;
//	public $screenBase			   = null;
//	public $screenId			   = null;
//	public $pagenow				   = null;
//	public $itemsPerPageKey		   = null;

//	public $urlsMatchCurrentAccess = [];
//	public $urlsMatchHighlightMenu = [];

//	public $adminPageMetaBoxes     = [];

//	public $callback_function	   = false;

	/**
	 * Custom properties.
	 */
	private $currentTab            = null;
	private $currentPage           = null;
	private $table                 = null;
	private $checkDatabase         = null;

	/*
	 *
	 */

	/**
	 * Trong "__wpspConstruct", tất cả params với type là Class hợp lệ\
	 * đều được sử dụng để tạo properties tự động.
	 */
	public function __wpspConstruct(
		TestService $testService
	) {}

//	public function __instanceConstruct(TestService $testService) {
//		$this->page_title = $testService->test();
//	}

	/**
	 * Tùy biến những thuộc tính chuyên sâu\
	 * hoặc khởi tạo các thuộc tính để tái sử dụng trong toàn bộ class.
	 */
	public function customProperties() {
		/**
		 * Xác định xem menu này sẽ được highlight khi truy cập bất cứ URL nào hay không.\
		 * Nếu URL hiện tại khớp với một trong các item của mảng thì menu này sẽ được highlight.
		 */
		$this->urlsMatchHighlightMenu = [
//			'admin.php?page=wpsp&tab=dashboard',
			'/admin.php\?page=wpsp_test_facades_force/iu',
			'edit-tags.php?taxonomy=wpsp_category',
			'term.php?taxonomy=wpsp_category'
		];

		/**
		 * Xác định xem menu này có đang thực sự được truy cập hay không.\
		 * Nếu URL hiện tại khớp với một trong các item của mảng thì menu này xem như\
		 * đang được truy cập thực sự:
		 * - Khi đó các cài đặt liên quan đến screen options sẽ được thực thi.
		 * - Khi đó phương thức "matchedCurrentAccess" tại đây sẽ được thực thi.
		 *
		 * Cần phải làm điều này để thực thi những công việc mà chỉ menu này cần.\
		 * Chấp nhận String hoặc Regex.
		 */
		$this->urlsMatchCurrentAccess = [
//			'/admin\.php\?page=wpsp/iu',
//			'/admin\.php\?page=wpsp&tab=dashboard/iu',
			'edit-tags.php?taxonomy=wpsp_category',
			'term.php?taxonomy=wpsp_category'
		];

		/**
		 * Định nghĩa các metaboxes sẽ được hiển thị trong admin page.
		 */
//		$this->adminPageMetaBoxes = [];

		/**
		 * Định nghĩa screen option key duy nhất dựa theo params trong URL.\
		 * Ví dụ: page=wpsp&tab=list => wpsp_page_wpsp_tab_list\
		 * Như vậy thì screen options sẽ độc lập giữa các page.
		 */
//		$this->screenId = $this->funcs->_slugParams(['page', 'tab']);

		/**
		 * Ghi đè "pagenow" để gửi Ajax sắp xếp lại các metaboxes trong admin page\
		 * và screen layout columns.
		 */
//		$this->pagenow = $this->funcs->_slugParams(['page', 'tab']);

		/**
		 * Lấy các parameters từ URL để tái sử dụng trong Class này.
		 */
		$this->currentTab  = $this->request->get('tab');
		$this->currentPage = $this->request->get('page');
//		$this->page_title  = ($this->currentTab ? Funcs::trans('messages.' . $this->currentTab) : Funcs::trans('messages.dashboard')) . ' - ' . Funcs::config('app.name');
//		$this->page_title  = $this->testService->subTestService->exampleService->example();
	}

	/*
	 *
	 */

//	public function init($path = null) {
//		// You must call to parent method "init" if you want to custom it.
//		parent::init();
//
//      // Your code here...
//	}

//	public function beforeInit() {}

//	public function afterAddAdminPage($adminPage) {}

//	public function beforeLoadAdminPage($adminPage) {}

//	public function beforeInLoadAdminPage($adminPage) {}

//	public function afterInLoadAdminPage($adminPage) {}

	public function afterLoadAdminPage($adminPage) {
		// Tự động hiển thị notice khi thực hiện các actions.
//		$actionNoticeFunc = Funcs::instance()->_getAppShortName() . '_action_notice';
//		call_user_func($actionNoticeFunc);

		// Tự động hiển thị notice khi thực hiện các actions.
		Funcs::actionNotice();
	}

//	public function matchedCurrentAccess() {}

	public function afterInit() {
		/**
		 * Custom highlight current menu.
		 */
//		if (@preg_match('/' . $this->menu_slug . '$|' . $this->menu_slug . '&updated=true$/', $this->request->getRequestUri())) {
//			add_filter('submenu_file', function($submenu_file) {
//				return $this->menu_slug;
//			});
//		}

		/**
		 * Chuyển hướng đến tab "Database" nếu database version không hợp lệ.
		 */
		try {
			if ($this->currentPage == $this->menu_slug) {
				// Check database version and maybe redirect.
				$this->checkDatabase = Migration::instance()->checkDatabaseVersion();
				if (empty($this->checkDatabase['result']) && $this->currentTab !== 'database') {
					$url = Funcs::instance()->_buildUrl($this->parent_slug, [
						'page' => $this->menu_slug,
						'tab'  => 'database',
					]);
					// Phải exit: chạy tiếp thì tab khác (vd: Settings) truy vấn bảng chưa có và báo lỗi 500.
					if (wp_redirect($url)) {
						exit;
					}
				}
			}
		}
		catch (\Throwable $e) {
			Funcs::notice($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine(), 'error');
		}
	}

	/*
	 *
	 */

	public function index(Request $request) {
		$request->session()->put('test_session_array', 'test_session_array'); // Test session trong tab Settings.

		// Test facade: Auth
//		dump(Auth::user());

		// Test facade: Queue
//		Queue::push(new TestJob());

		// Test facade: Hash
//		echo Hash::make('test');

		// Test facade: Image
//		$processImage = Image::fromUrl('https://domain.com/image.png')->resize(800, 600)->toWebp();
//		Storage::disk('public')->put('test.webp', $processImage);

		// Test facade: Config
//		echo Config::get('app.name');

		// Test facade: Artisan
//		Artisan::call('cache:clear');
//		$output = Artisan::output();
//		echo $output;

		// Test facade: Blade
//		$stringTemplate = 'Hello, {{ $name }}! Hôm nay là: @currency(500000)';
//		$html = Blade::render($stringTemplate, [
//			'name' => 'Nguyễn Văn A',
//			'now'  => now(),
//		]);
//		echo $html;

		// Test facade: Bus
//		Bus::dispatch(new TestJob());

		// Test facade: File
//		dump(File::allDirectories('./'));

		// Test facade: MaintenanceMode
//		dump(MaintenanceMode::driver());

		// Test facade: Notification
//		Notification::send(UsersModel::find(1), new UsersVerifyEmailNotification());

		// Test facade: Pipeline
//		$users = Pipeline::send(UsersModel::query())->through([FilterByName::class])->then(function ($query) { return $query->get(); });
//		dump($users);

		// Test facade: Redirect
//		Redirect::to('/test')->send();

//		Redis::set('user:1:name', 'Nguyen Van A');
//		Redis::del('user:1:name');
//		$name = Redis::get('user:1:name');
//		dump($name);

		// Chỉ lấy tham số trên URL: middleware của tab so theo URL, nên "tab" gửi trong form POST không được mở tab.
		$requestParams = $request->query();
		$menuSlug      = $this->menu_slug;

		try {
//			activity()->useLog(Funcs::getAppShortName() . '-v4')
//			          ?->event('Event: ' . $this->menu_slug)
//			          ?->performedOn(SettingsModel::find(1))
//			          ?->causedBy(get_current_user_id())
//			          ?->withProperties(['prop_1' => 'prop_value_1'])
//			          ?->log('Desc: ' . $this->menu_slug);

			$settings     = SettingsModel::query()->where('key', 'settings')->pluck('value')->first();
			$settings     = json_decode($settings ?? '', true);
//			$test         = SettingsModel::query()->where('key', 'test')->pluck('value')->first();
			$wpUser       = WPUsersModel::find(1)->toArray();
//			$table        = $this->table;
//			$checkLicense = License::checkLicense();

			echo Funcs::view('admin-pages.wpsp.main', compact(
				'requestParams',
				'menuSlug',
//			    'checkLicense',
				'settings',
//				'test',
//				'table',
				'wpUser'
			))->with([
				'checkDatabase' => $this->checkDatabase,
			]);
		}
		catch (\Throwable $e) {
			Funcs::notice($e->getMessage() . ' <code>(' . __CLASS__ . ')</code>', 'error');

			$user          = wp_get_current_user();
			$checkDatabase = $this->checkDatabase;
			$funcs         = Funcs::instance();

			include(Funcs::instance()->_getResourcesPath('/views/admin-pages/wpsp/main.php'));
		}
	}

	public function create(Request $request) {}

	public function store(Request $request) {}

	public function show(Request $request) {}

	public function edit(Request $request) {}

	public function update(Request $request) {}

	public function destroy(Request $request) {}

	public function forceDestroy(Request $request) {}

	/*
	 *
	 */

	public function styles() {
		wp_enqueue_style(
			Funcs::config('app.short_name') . '-admin-css',
			Funcs::instance()->_getPublicUrl() . '/css/admin.min.css',
			null,
			Funcs::instance()->_getVersion()
		);
		wp_enqueue_style(
			Funcs::config('app.short_name') . '-toastr',
			Funcs::instance()->_getPublicUrl('/widen/plugins/toastr/css/toastr.min.css'),
			null,
			Funcs::instance()->_getVersion()
		);
		wp_enqueue_style(
			Funcs::config('app.short_name') . '-bootstrap-grid',
			Funcs::instance()->_getPublicUrl() . '/widen/plugins/bootstrap/css/bootstrap-grid.min.css',
			null,
			Funcs::instance()->_getVersion()
		);
		wp_enqueue_style(
			Funcs::config('app.short_name') . '-bootstrap-table',
			Funcs::instance()->_getPublicUrl('widen/plugins/bootstrap/css/bootstrap-table.min.css'),
			null,
			Funcs::instance()->_getVersion()
		);
		wp_enqueue_style(
			Funcs::config('app.short_name') . '-bootstrap-formcontrol',
			Funcs::instance()->_getPublicUrl('widen/plugins/bootstrap/css/bootstrap-formcontrol.min.css'),
			null,
			Funcs::instance()->_getVersion()
		);
		wp_enqueue_style(
			Funcs::config('app.short_name') . '-bootstrap-utilities',
			Funcs::instance()->_getPublicUrl() . '/widen/plugins/bootstrap/css/bootstrap-utilities.min.css',
			null,
			Funcs::instance()->_getVersion()
		);
	}

	public function scripts() {
		wp_enqueue_script(
			Funcs::config('app.short_name') . '-toastr',
			Funcs::instance()->_getPublicUrl('widen/plugins/toastr/js/toastr.min.js'),
			null,
			Funcs::instance()->_getVersion()
		);
		wp_enqueue_script(
			Funcs::config('app.short_name') . '-database',
			Funcs::instance()->_getPublicUrl() . '/ts/web/admin-pages/wpsp/Database.min.js',
			null,
			Funcs::instance()->_getVersion()
		);
	}

	public function localizeScripts() {
		wp_localize_script(
			Funcs::config('app.short_name') . '-database',
			Funcs::config('app.short_name') . '_localize',
			[
				'ajax_url'   => admin_url('admin-ajax.php'),
				// Nonce của action "wpsp_handle_database": chỉ in ra cho người được phép dùng.
				'nonce'      => current_user_can(SharedDataCapability::name()) ? wp_create_nonce(Funcs::config('app.short_name')) : '',
				'public_url' => Funcs::instance()->_getPublicUrl(),
			]
		);
	}

}