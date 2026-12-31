<?php

namespace WPSP\App\WordPress\AdminPages\wpsp;

use Illuminate\Http\Request;
use WPSP\App\Http\Middleware\SharedDataCapability;
use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\App\Http\Requests\SettingsUpdateRequest;
use WPSP\App\Models\SettingsModel;
use WPSP\Funcs;
use WPSPCORE\App\WordPress\AdminPages\BaseAdminPage;

class wpsp_tab_settings extends BaseAdminPage {

	use InstancesTrait;

	/**
	 * WordPress admin page properties.
	 */
	public $menu_title             = 'Tab: Settings';
//	public $page_title             = 'Tab: Settings';
	public $capability             = 'manage_options';
//	public $menu_slug              = 'wpsp&tab=settings';
	public $icon_url               = 'dashicons-admin-generic';
//	public $position               = 2;
	public $parent_slug            = 'wpsp';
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
	public $isSubmenuPage          = true;
//	public $firstSubmenuTitle      = null;
//	public $firstSubmenuClasses    = null;
//	public $removeFirstSubmenu     = true;

	public $showScreenOptions      = true;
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

	/*
	 *
	 */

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
			'admin.php?page=wpsp&tab=settings',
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
			'/admin\.php\?page=wpsp&tab=settings/iu',
		];

		/**
		 * Định nghĩa các metaboxes sẽ được hiển thị trong admin page.
		 */
//		$this->adminPageMetaBoxes = $this->adminPageMetaBoxes();

		/**
		 * Định nghĩa screen option key duy nhất dựa theo params trong URL.\
		 * Ví dụ: page=wpsp&tab=list => wpsp_page_wpsp_tab_list\
		 * Như vậy thì screen options sẽ độc lập giữa các page.
		 */
		$this->screenId = $this->funcs->_slugParams(['page', 'tab']);

		/**
		 * Ghi đè "pagenow" để gửi Ajax sắp xếp lại các metaboxes trong admin page\
		 * và screen layout columns.
		 */
		$this->pagenow = $this->funcs->_slugParams(['page', 'tab']);

		/**
		 * Lấy các parameters từ URL để tái sử dụng trong Class này.
		 */
		$this->currentTab  = $this->request->get('tab');
		$this->currentPage = $this->request->get('page');
//		$this->page_title  = ($this->currentTab ? Funcs::trans('messages.' . $this->currentTab) : Funcs::trans('messages.settings')) . ' - ' . Funcs::config('app.name');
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

//	public function afterLoadAdminPage($adminPage) {}

	public function matchedCurrentAccess() {
		$this->adminPageMetaBoxes = $this->adminPageMetaBoxes();

//		$this->adminPageMetaBoxes = $this->adminPageMetaBoxes();

		Funcs::viewInject('admin-pages.wpsp.settings', [
			'admin_page_meta_boxes' => $this->getSortedAdminPageMetaBoxes(),
			'screen_columns' => $this->getScreenColumns(),
		]);
	}

//	public function afterInit() {}

	/*
	 *
	 */

	public function adminPageMetaBoxes() {
		$settings = SettingsModel::query()->where('key', 'settings')->pluck('value')->first();
		$settings = json_decode($settings ?? '', true);

		return [
			'side' => [
				'submitdiv' => [
					'title' => 'Submit',
					'view'  => Funcs::viewDetect('admin-pages.wpsp.settings.submit'),
				],
			],
			'normal' => [
				'inputsdiv' => [
					'title' => 'Settings',
					'view'  => Funcs::viewDetect('admin-pages.wpsp.settings.inputs'),
					'data'  => [
						'settings' => $settings,
						'test'     => SettingsModel::query()->where('key', 'test')->value('value'),
					],
				],
				'testhiddendiv' => [
					'title' => 'Test hidden',
					'view'  => Funcs::viewDetect('admin-pages.wpsp.settings.test-hidden'),
				],
			],
			'advanced' => [],
			'closed' => [
				'submitdiv' => true,
			],
			'hidden' => [
				'testhiddendiv' => true,
			],
		];
	}

	/*
	 *
	 */

	public function index(Request $request) {}

	public function create(Request $request) {}

	public function store(Request $request) {}

	public function show(Request $request, $id) {}

	public function edit(Request $request, $id) {}

	public function update(SettingsUpdateRequest $request) {
		$this->verifyAdminAction('wpsp_save_settings', SharedDataCapability::name());
//		dd($this->request->route());

//		try {
			// Validate trực tiếp 1.
//			$this->request->validate([
//				'test' => ['required', 'string', 'min:100'],
//			], [
//				'test.required' => 'Test is required.',
//			]);

			// Validate trực tiếp 2.
//			$this->request->validation->validate(
//				$this->request->all(),
//				[
//					'test' => ['required', 'string', 'min:100']
//				],
//				[
//					'test.required' => 'Test là bắt buộc.'
//				]
//			);
//
//			$request->validate([
//				'test' => 'required|string|min:100',
//			], [
//				'test' => 'Test là bắt buộc.',
//			]);

			// Validate sử dụng FormRequest.
//			$app     = Application::instance();
//			$request = SettingsUpdateRequest::createFrom(app('request'));
//			$request->setContainer($app);
//			$request->setRedirector($app->make('redirect'));
//			$request->validateResolved();
//			$request->validated();

			$settings = $request->input('settings');
			$test     = $request->input('test');

//		    $existSettings = Cache::getItemValue('settings');
			$existSettings = SettingsModel::query()->where('key', 'settings')->first();
			$existSettings = json_decode($existSettings['value'] ?? '', true);
			$existSettings = array_merge($existSettings ?? [], $settings ?? []);

			// Save settings into cache.
//	        Cache::set('settings', function() use ($existSettings) {
//	            return $existSettings;
//	        });

			// Delete license information cache.
//		    Cache::delete('license_information');

			// Save settings into database.
			$settings = SettingsModel::query()->updateOrCreate([
				'key' => 'settings',
			], [
				'value' => json_encode($existSettings),
			]);

			if ($test) {
				$test = SettingsModel::query()->updateOrCreate([
					'key' => 'test',
				], [
					'value' => $test,
				]);
			}

			redirect()->back()->with(['updated' => true])->withInput()->send();
			exit;

//			wp_redirect(Funcs::route('AdminPages', 'wpsp.settings.index', ['updated' => true], true));
//		}
//		catch (\Throwable $e) {
//			Funcs::notice($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . ' => File: ' . __FILE__, 'error');
//		}
	}

	public function destroy(Request $request) {}

	public function forceDestroy(Request $request) {}

	/*
	 *
	 */

	public function styles() {
		wp_enqueue_style('jquery-ui-css', Funcs::asset('widen/plugins/jquery-ui/css/jquery-ui.min.css'));
	}

	public function scripts() {
		wp_enqueue_media();
		wp_enqueue_script(Funcs::config('app.short_name') . '-backend-admin', Funcs::asset('/ts/web/admin.min.js'), [
			'jquery', 'jquery-ui-datepicker',
		], Funcs::getVersion(), ['in_footer' => true]);
		wp_enqueue_script(Funcs::config('app.short_name') . '-datepicker-vi', Funcs::asset('widen/plugins/datepicker/datepicker-vi.js'), null, Funcs::getVersion(), ['in_footer' => true]);
	}

//	public function localizeScripts() {}

}