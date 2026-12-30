<?php

namespace WPSP\App\WordPress\AdminPages\wpsp;

use Illuminate\Http\Request;
use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\Funcs;
use WPSPCORE\App\WordPress\AdminPages\BaseAdminPage;

class wpsp_tab_tools extends BaseAdminPage {

	use InstancesTrait;

	/**
	 * WordPress admin page properties.
	 */
	public $menu_title             = 'Tab: Tools';
//	public $page_title             = 'Tab: Tools';
	public $capability             = 'manage_options';
//	public $menu_slug              = 'wpsp&tab=tools';
	public $icon_url               = 'dashicons-admin-generic';
//	public $position               = 2;
//	public $parent_slug            = 'wpsp';
//	public $priority               = 10;

	/**
	 * Parent properties.
	 */
	public $forceInit              = true;
	public $forceInitPriority      = 10;
	public $forceInitIsSubmenuPage = true;
	public $forceInitParentSlug    = 'wpsp';
	public $forceInitPageTitle     = 'Tab: Tools';
	public $forceInitMenuTitle     = 'Tab: Tools';
	public $forceInitCapability    = 'manage_options';
	public $forceInitSlug          = 'wpsp&tab=tools';
	public $forceInitCallback      = null;
	public $forceInitIconUrl       = null;
	public $forceInitPosition      = null;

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

	public $callback_function	   = false;

	/**
	 * Custom properties.
	 */
	private $currentTab            = null;
	private $currentPage           = null;
//	private $table                 = null;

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
			'admin.php?page=wpsp&tab=tools',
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
			'/admin\.php\?page=wpsp&tab=tools/iu',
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
//		$this->page_title  = ($this->currentTab ? Funcs::trans('messages.' . $this->currentTab) : Funcs::trans('messages.tools')) . ' - ' . Funcs::config('app.name');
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
		Funcs::viewInject('admin-pages.wpsp.tools', [
			'screen_columns' => $this->getScreenColumns(),
		]);

		// Add admin page meta boxes.
		$this->adminPageMetaBoxes();
	}

//	public function afterInit() {}

	/*
	 *
	 */

	public function adminPageMetaBoxes() {
		add_action('current_screen', function($screen) {
			add_meta_box(
				'wpsp_tools_metabox_1',
				__('Tools', 'wpsp'),
				$this->prepareAdminPageMethod('index'),
				$screen,
				'normal',
				'high'
			);

			add_meta_box(
				'wpsp_tools_metabox_2',
				__('Test', 'wpsp'),
				$this->prepareAdminPageMethod('edit'),
				$screen,
				'side',
				'high'
			);
		});
	}

	/*
	 *
	 */

	public function index(Request $request) {
		echo '<p class="mt-0">Đây là meta box được tạo bởi phương thức "add_meta_box". Khi meta box được tạo bởi phương thức này, screen options sẽ được hiển thị tự động.</p>';
		echo '<pre style="background:white;z-index:9999;position:relative;margin-bottom:0;">'; echo esc_html(print_r($request->getRequestUri(), true)); echo '</pre>';
	}

	public function create(Request $request) {}

	public function store(Request $request) {}

	public function show(Request $request, $id) {}

	public function edit(Request $request, $id) {
		echo '<p class="mt-0">Đây là meta box được tạo bởi phương thức "add_meta_box". Khi meta box được tạo bởi phương thức này, screen options sẽ được hiển thị tự động.</p>';
		echo '<pre style="background:white;z-index:9999;position:relative;margin-bottom:0;">'; print_r($request->getBasePath()); echo '</pre>';
	}

	public function update(Request $request) {}

	public function destroy(Request $request) {}

	public function forceDestroy(Request $request) {}

	/*
	 *
	 */

//	public function styles() {}

//	public function scripts() {}

//	public function localizeScripts() {}

}