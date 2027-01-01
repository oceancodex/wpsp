<?php

namespace WPSP\App\WordPress\AdminPages\wpsp;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use WPSP\App\Http\Middleware\SharedDataCapability;
use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\App\Http\Requests\UsersCreateRequest;
use WPSP\App\Http\Requests\UsersUpdateRequest;
use WPSP\App\Models\UsersModel;
use WPSP\Funcs;
use WPSPCORE\App\WordPress\AdminPages\BaseAdminPage;

class wpsp_tab_users extends BaseAdminPage {

	use InstancesTrait;
	use AuthorizesRequests {
		resourceAbilityMap as baseResourceAbilityMap;
		resourceMethodsWithoutModels as baseResourceMethodsWithoutModels;
	}

	/**
	 * WordPress admin page properties.
	 */
	public $menu_title             = 'Tab: Users';
//	public $page_title             = 'Tab: Users';
	public $capability             = 'manage_options';
	public $menu_slug              = 'wpsp&tab=users'; // [1] Khớp với URL có params và callback "index", ép admin menu page có slug như này để tránh URL chứa Regex ở Route.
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

	public function __instanceConstruct() {
		$this->authorizeResource(UsersModel::class, 'user');
// 		$this->middleware('can:update,user')->only('edit', 'update');

		/**
		 * Thêm policy forceDelete và restore (Cách 2)
		 * Action → ability của Policy.
		 */
//		$this->middleware('can:forceDelete,' . User::class . ',user')->only('forceDestroy');
//		$this->middleware('can:restore,' . User::class . ',user')->only('restore');
	}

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
			'admin.php?page=wpsp&tab=users',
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
			'/admin\.php\?page=wpsp&tab=users/iu',
		];

		/**
		 * Định nghĩa các metaboxes sẽ được hiển thị trong admin page.
		 */
		$this->adminPageMetaBoxes = [];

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
//		$this->page_title  = ($this->currentTab ? Funcs::trans('messages.' . $this->currentTab) : Funcs::trans('messages.users')) . ' - ' . Funcs::config('app.name');
	}

	/**
	 * Thêm policy forceDelete và restore (Cách 1)
	 * Action → ability của Policy.
	 */
//	protected function resourceAbilityMap(): array {
//		return array_merge($this->baseResourceAbilityMap(), [
//			'forceDestroy' => 'forceDelete',
//			'restore'      => 'restore',
//			'bulkUpdate'   => 'update',
//		]);
//	}

	/**
	 * Thêm policy forceDelete và restore (Cách 1)
	 * Action không gắn với 1 user cụ thể → chỉ truyền tên class.
	 */
//	protected function resourceMethodsWithoutModels(): array {
//		return array_merge($this->baseResourceMethodsWithoutModels(), ['bulkUpdate']);
//	}

	/*
	 *
	 */

//	public function init($path = null) {
//		// You must call to parent method "init" if you want to custom it.
//		parent::init();
//
//      // Your code here...
//	}

//	public function beforeInit() {
//		try {
//			if (!Auth::guard('web')->check() && $this->currentTab == 'users') {
//			// Test AuthenticationException.
//			throw new AuthenticationException('Vui lòng đăng nhập để xem users', ['web'], admin_url('admin.php?page=wpsp'));
//
//			// Test QueryException.
//			global $wpdb;
//			$data = ['title' => 'Test'];
//			$result = $wpdb->update($wpdb->posts, $data, ['ID' => 1]);
//			throw new \WPSP\App\Exceptions\QueryException($wpdb->last_query, $data, 'Failed to update post');
//			}
//		}
//		catch (\Throwable $e) {
//			Funcs::notice($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine(), 'error', true);
//		}
//	}

//	public function afterAddAdminPage($adminPage) {}

//	public function beforeLoadAdminPage($adminPage) {}

//	public function beforeInLoadAdminPage($adminPage) {}

//	public function afterInLoadAdminPage($adminPage) {}

//	public function afterLoadAdminPage($adminPage) {}

	public function matchedCurrentAccess() {
		/**
		 * Xác định xem URL hiện tại có phải là trang danh sách hay không.\
		 * Bằng cách kiểm tra params trong URL.
		 */
		$isListPage = !Funcs::hasQueryParams($this->request->getQueryString(), [
			['action' => 'show'],
			['action' => 'create'],
		]);

		if ($isListPage) {
			add_action('current_screen', function($screen) {
				$this->table = new \WPSP\App\WordPress\ListTables\Users();
				Funcs::viewInject('admin-pages.wpsp.users', function($view) {
					$view->with('table', $this->table);
				});
			});
		}

		// Test gọi method "index" với DependencyInjection và Model binding.
//		$this->callAdminPageMethod('index');
	}

//	public function afterInit() {}

	/*
	 *
	 */

	public function index(Request $request) {
//		dd($this->request->route('user_id'));
	}

	public function create(Request $request) {}

	public function store(Request $request) {
		$action = $this->request->get('doaction');
		if ($action == 'create') {
			$this->verifyAdminAction('wpsp_create_user', 'create_users');

			// Cùng rule với form đăng ký. Riêng mật khẩu do quản trị viên đặt: không cần nhập lại, không giới hạn độ dài tối thiểu.
			$formRequest = new UsersCreateRequest();
			$validator   = validator(
				$request->all(),
				['password' => ['required', 'string']] + $formRequest->rules(),
				$formRequest->messages(),
				$formRequest->attributes()
			);

			if ($validator->fails()) {
				$this->backToCreateForm($request, $validator);
			}

			$data = $validator->validated();

			try {
				UsersModel::query()->create([
					'name'     => $data['name'],
					'email'    => $data['email'],
					'password' => Hash::make($data['password']),
				]);
			}
			catch (UniqueConstraintViolationException) {
				// Form được gửi nhiều lần cùng lúc: các request đều qua bước validate trước khi request đầu tiên lưu xong.
				$validator->errors()->add('email', $formRequest->messages()['email.unique']);
				$this->backToCreateForm($request, $validator);
			}

			wp_redirect(Funcs::route('AdminPages', 'wpsp.users.list', ['saved' => 'true'], true));
		}
	}

	/** Quay lại form kèm lỗi, tên và email đã nhập. */
	private function backToCreateForm(Request $request, $validator): never {
		$input = array_filter($request->only(['name', 'email']), 'is_string'); // "name[]=x" không in ra form được.

		redirect()->back()->withErrors($validator)->withInput($input)->setContent(null)->send();
		exit;
	}

	public function show(Request $request, UsersModel|int|null $user) {
		try {
		    if (!$request->user()->can('view', $user)) { // Sử dụng Gate/Policies
//			if (!$request->user()?->hasRole('super_admin')) {
				Funcs::notice(Funcs::trans('You do not have permission to view this user!', null, true), 'error');
//			    wp_die('You do not have permission to view this user!');
			}
		}
		catch (\Throwable $e) {
			Funcs::notice($e->getMessage() . ' in: ' . __FILE__ . ':' . __LINE__, 'error');
		}


		$action = $this->request->get('doaction');
		if ($action == 'show') {
//			try {
				// Select user and test ModelNotFoundException.
//			    $selectedUser = UsersModel::query()->findOrFail($user_id);
				Funcs::viewInject('admin-pages.wpsp.users', [
					'selected_user' => $user,
				]);
//			}
//			catch (\Throwable $e) {
//			}
		}
	}

	public function edit(Request $request, UsersModel $user) {
		try {
			if (!$request->user()->can('update', $user)) { // Sử dụng Gate/Policies
//			if (!$request->user()?->hasRole('super_admin')) {
				Funcs::notice(Funcs::trans('You do not have permission to edit this user!', null, true), 'error');
//				wp_die('You do not have permission to edit this user!');
			}
		}
		catch (\Throwable $e) {
			Funcs::notice($e->getMessage() . ' in: ' . __FILE__, 'error');
		}

		$action = $this->request->get('doaction');
		if ($action == 'edit') {
			// $user đã được tìm theo id trong URL, id không tồn tại thì ra trang 404 (ModelNotFoundException) trước khi vào đây.
			wpsp_view_inject('admin-pages.wpsp.users', function($view) use ($user) {
				$view->with('selected_user', $user);
			});
		}
	}

	/**
	 * Tham số phải tên là "user" như trong authorizeResource() ở trên, nếu không UsersModelPolicy::update() không nhận được user cần sửa.
	 */
	public function update(Request $request, UsersModel $user) {
		$this->verifyAdminAction('wpsp_update_user', 'edit_users');

//		try {
//			if (!$request->user()?->hasRole('super_admin')) {
//				wp_die('You do not have permission to update this user!');
//			}
//		}
//		catch (\Throwable $e) {
//			Funcs::notice($e->getMessage() . ' in: ' . __FILE__, 'error');
//		}

//		try {
			$name  = $this->request->get('name');
			$email = $this->request->get('email');

//			if (!$name || !$email) throw new \Exception('Username, Email and Password is required. Please try again.');

			/**
			 * Validate dữ liệu bằng cách:
			 * 1. Khởi tạo form request.
			 * 2. Truyền thêm thuộc tính.
			 * 3. Validate dữ liệu.
			 *
			 * => Nếu không hợp lệ sẽ redirect()->back()->withErrors($validator)->withInput()
			 */
			$formRequest = UsersUpdateRequest::createFrom($request);
			$formRequest->input_user_id = $user->id;
			$formRequest->setContainer(Funcs::app());
			$formRequest->validateResolved();

			$user->fill([
				'name'  => $name,
				'email' => $email,
			]);

			// Email mới chưa được xác minh.
			if ($user->isDirty('email')) {
				$user->email_verified_at = null;
			}

			$updated = $user->save();


			/**
			 * Sử dụng response() hay redirect() thì cần phải có ->send() và exit;
			 */
			if ($updated) {
//				Funcs::notice(Funcs::trans('Updated successfully', null, true), 'success');
//				Event::dispatch(new UsersUpdatedEvent($cacheUser));
				response()->redirectTo(Funcs::route('AdminPages', 'wpsp.users.edit', [
					'user'    => $user->id,
					'updated' => true,
				], true))->withInput()->send();
//				redirect()->back()->withInput()->with(['success' => true])->send();
			}
			else {
//				Funcs::notice(Funcs::trans('Update failed', null, true), 'error');
				response()->redirectTo(Funcs::route('AdminPages', 'wpsp.users.edit', [
					'user'  => $user->id,
					'error' => 'Update failed',
				], true))->withInput()->send();
//				redirect()->back()->withInput()->with(['success' => '123'])->send();
			}

			exit;
//		}
//		catch (\Throwable $e) {
////			Funcs::notice($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . ' => File: ' . __FILE__, 'error');
//			Funcs::notice($e->getMessage(), 'error');
//		}
	}

	/**
	 * Link Delete trong danh sách là GET, nên nonce phải gắn với đúng user: không ai lừa được quản trị viên bấm link xóa.
	 */
	public function destroy(Request $request, UsersModel $user) {
		$this->verifyAdminAction('wpsp_delete_user_' . $user->id, 'delete_users');

		$user->delete();

		$this->redirectWith(Funcs::route('AdminPages', 'wpsp.users.list', true), ['deleted' => 'true']);
	}

	public function forceDestroy(Request $request, $userId) {}

	public function bulkUpdate(Request $request) {
		$items = $this->request->query('items');
		$bulkEdit = $this->request->query('bulk_edit');

		if ($items && $bulkEdit) {
			// Route này chạy ở "init" cho mọi URL tab=users → phải tự kiểm tra quyền + nonce của form bulk edit.
			$this->verifyAdminAction('wpsp_bulk_edit_users', SharedDataCapability::name(), '_wpsp_bulk_nonce');

			// Chỉ cho phép cập nhật các cột có trong form bulk edit (không cho ghi password, api_token...).
			$allowedColumns = ['name', 'email'];
			$bulkEdit = is_array($bulkEdit) ? array_intersect_key($bulkEdit, array_flip($allowedColumns)) : [];
			$bulkEdit = array_filter($bulkEdit, function ($value) {
				return is_scalar($value) && $value !== '';
			});
			$items = array_values(array_filter(array_map('intval', (array)$items)));

			if (empty($bulkEdit) || empty($items)) {
				return;
			}

			try {
				$updated = UsersModel::query()->getConnection()->transaction(function() use ($items, $bulkEdit) {
					// Email mới chưa được xác minh.
					if (isset($bulkEdit['email'])) {
						UsersModel::query()
							->whereIn('id', $items)
							->where('email', '!=', $bulkEdit['email'])
							->update(['email_verified_at' => null]);
					}

					return UsersModel::query()
						->whereIn('id', $items)
						->update($bulkEdit);
				});
				$message = 'Updated successfully';
			} catch (\Exception $e) {
				$updated = false;
				$message = $e->getMessage();
			}

			if (!$updated) {
				Funcs::notice(Funcs::trans($message, null, true), 'error');
			}
			else {
				Funcs::notice(Funcs::trans($message, null, true), 'success');
			}
		}
	}

	/*
	 *
	 */

//	public function styles() {}

//	public function scripts() {}

//	public function localizeScripts() {}

}