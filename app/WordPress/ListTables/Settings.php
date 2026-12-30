<?php

namespace WPSP\App\WordPress\ListTables;

use WPSP\App\Services\TestService;
use WPSP\App\Widen\Support\Facades\Cache;
use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\App\Models\SettingsModel;
use WPSP\Funcs;
use WPSPCORE\App\WordPress\ListTables\BaseListTable;

class Settings extends BaseListTable {

	use InstancesTrait;

	/*
	 *
	 */

	/**
	 * Khai báo "allowScreenIds" để có thể kích hoạt tính năng "hidden columns" và "items per page" trên những screen (màn hình) cụ thể.
	 *
	 * Ví dụ:
	 * - Admin page có screen id: "wpsp_page_wpsp_tab_roles"
	 * - List table này chỉ khai báo: "wpsp_page_wpsp_tab_list_users"
	 *
	 * Như vậy không khớp, "hidden columns" và "items per page" sẽ không được kích hoạt.\
	 * Mặc định "allowScreenIds" được đăng ký với tham số "page" trong URL.
	 */
	public $allowScreenIds = null;

	/**
	 * Tùy chỉnh "itemsPerPageKey" để lưu giá trị cho tính năng item per pages.
	 */
	public $itemsPerPageKey = null;

	/**
	 * Đặt là true để tự động enqueue JS cho bulk edit.\
	 * Đặt là false để custom enqueue JS cho bulk edit.\
	 * Mặc định "true" sẽ enqueue bulk-edit.js vào Custom List Table.
	 */
	public $bulkEditAssets = true;

	/**
	 * Request parameters.\
	 * Lấy các tham số trong URL thông qua helper Request.
	 */
	private $page         = null;	// Slug admin page hiện tại.
	private $tab          = null;	// Tab hiện tại.

	private $type         = null;	// Lọc theo loại (All | Publish | Trashed).
	private $search       = null;	// Chuỗi từ khóa tìm kiếm.
	private $filters      = null;	// Tất cả các bộ lọc với (name="filters[...]").

	private $paged        = null;	// Số trang hiện tại.
	private $total_items  = 0;		// Tổng số item (sử dụng để phân trang).
	private $load_failed  = false;	// Không đọc được dữ liệu từ database.
	private $orderby      = 'id';	// Sắp xếp theo cột nào.
	private $order        = 'desc';	// Kiểu sắp xếp (asc | desc)

	private $currentURL   = null;	// URL base hiện tại không bao gồm sort/paged
	private $itemsPerPage = 10;		// số dòng hiển thị trên 1 trang

	private TestService $testService;

	/*
	 *
	 */

	/**
	 * Khởi tạo các biến cần thiết để tái sử dụng.
	 */
	public function customProperties(TestService $testService) {
		$this->testService = $testService;

		/**
		 * ---
		 * Tùy chỉnh "allowScreenIds" phức tạp.\
		 * Hỗ trợ khai báo dưới dạng "string" hoặc "array".\
		 * Nếu "string" hoặc "array item" bắt đầu bằng đấu gạch chéo "/", xem như đó là Regex.
		 */
		$this->allowScreenIds = [
			$this->funcs->_getAppShortName() . '_page_wpsp_tab_settings',
			$this->funcs->_getAppShortName() . '_page_wpsp_tab_table',
		];

		/**
		 * ---
		 * Tùy chỉnh "itemsPerPageKey" phức tạp.
		 */
//		$this->itemsPerPageKey = $this->funcs->_slugParams(['page', 'tab']) . '_items_per_page';

		/**
		 * ---
		 * Lấy các tham số từ URL.
		 */
		$this->page    = $this->request->query('page');             // Slug admin page
		$this->tab     = $this->request->query('tab');              // Tab hiện tại
		$this->paged   = $this->request->query('paged') ?: 1;       // Số trang hiện tại
		$this->type    = $this->request->query('type');             // Lọc theo loại (có thể là "All", "Published", "Trashed")
		$this->search  = is_string($search = $this->request->query('s')) ? trim($search) : null; // Từ khóa tìm kiếm

		// Lấy sort từ URL (nếu không có thì dùng mặc định).
		$this->orderby = $this->request->query('orderby') ?: $this->orderby;
		$this->order   = $this->request->query('order') ?: $this->order;

		// Tất cả các filters.
		$this->filters = $this->request->query('filters');          // Filters

		/**
		 * ---
		 * Build URL base giữ nguyên tất cả query đang dùng, chỉ loại những cái không cần.\
		 * URL này dùng để tạo link trong: phân trang, filters, view…
		 */
		$this->currentURL = Funcs::instance()->_buildUrl($this->request->getBaseUrl(), ['page' => $this->page, 'tab' => $this->tab]);
		$this->currentURL .= $this->search ? '&' . http_build_query(['s' => $this->search]) : '';

		/**
		 * ---
		 * Xử lý Filters.\
		 * Tự động nối các filter dạng multiple và dạng single vào "currentURL".
		 */
		if ($this->filters) {
			foreach ($this->filters as $filter => $value) {
				// Filter select thuộc dạng "multiple".
				if ($filter === 'select_multiple_name_1' || $filter === 'select_multiple_name_2') {
					foreach ($value as $k => $v) {
						$this->currentURL .= '&' . http_build_query(['filter' => [$filter => [$k => $v]]]);
					}
				}
				// Filter select không phải dạng "multiple" hoặc inputs.
				else {
					$this->currentURL .= '&' . http_build_query(['filter' => [$filter => $value]]);
				}
			}
		}

		/**
		 * Lấy items per page từ User meta.
		 */
		$this->itemsPerPage = $this->get_items_per_page($this->itemsPerPageKey);
	}

	/**
	 * Thực hiện các hành động cần thiết sau khi class được khởi tạo.
	 *
	 * @return void
	 */
	public function afterInstanceConstruct() {
		/**
		 * Xử lý bulk actions.
		 */
		$this->process_bulk_action();
	}

	/*
	 *
	 */

	/**
	 * ---
	 * View links.
	 * ---
	 * Tạo các link filter phía trên bảng (All, Published…)
	 */
	public function get_views() {
		return [
			'all'       => '<a href="' . esc_url($this->currentURL) . '" class="' . (($this->type == 'all' || !$this->type) ? 'current' : '') . '">All <span class="count">(' . $this->total_items . ')</span></a>',
//			'published' => '<a href="' . esc_url($this->currentURL . '&type=published') . '" class="' . ($this->type == 'published' ? 'current' : '') . '">Published <span class="count">(' . $this->total_items . ')</span></a>',
		];
	}

	/**
	 * ---
	 * Bulk actions.
	 * ---
	 * Khai báo danh sách bulk actions.
	 */
	public function get_bulk_actions() {
		return [
			'bulk_edit' => 'Bulk Edit',
			'delete'    => 'Delete',
		];
	}

	/**
	 * Xử lý bulk action khi user bấm Apply.
	 */
	public function process_bulk_action() {
		// Nếu không có action, không thực thi.
		if (!$this->current_action()) {
			return;
		}

		// Kiểm tra nonce bảo mật
		if (!empty($_REQUEST['_wpnonce']) && $nonce = $_REQUEST['_wpnonce']) {

			if (!wp_verify_nonce($nonce, 'bulk-' . $this->_args['plural'])) {
				wp_die('Sorry, you are not allowed to access this page.');
			}

			// Bulk delete
			if ('delete' === $this->current_action()) {
				$items = $this->request->query('items');
				if (!empty($items)) {
					SettingsModel::query()->whereIn('id', $items)->delete();
				}

				// Notice hiển thị trên admin
				Funcs::notice(Funcs::trans('Deleted successfully'), 'success');
			}
		}

		// Chuyển hướng, loại bỏ các params thừa.
		$this->redirectBulkActions(['items'], ['saved' => true]);
	}

	/**
	 * Bulk edit form.
	 */
	public function bulk_edit_form() {
		echo Funcs::view('admin-pages.wpsp.users.bulk-edit')->with(['testService' => $this->testService]);
	}


	/**
	 * ---
	 * Extra table nav.
	 * ---
	 * Hiển thị filter phía trên bảng (dropdown + button)\
	 * Sử dụng để mở rộng tính năng filter khác.
	 */
	public function extra_tablenav($which) {
		if ($which == 'top') {
			echo Funcs::view('admin-pages.wpsp.settings.tablenav');
		}
	}


	/**
	 * ---
	 * Columns.
	 * ---
	 * Khai báo các cột hiển thị trong bảng.
	 */
	public function get_columns() {
		return [
			'cb'    => '<input type="checkbox" />',
			'id'    => 'ID',
			'label' => 'Value',
			'key'   => 'Key',
		];
	}

	/**
	 * Khai báo cột chính, để hiển thị trên mobile.
	 */
	protected function get_primary_column_name() {
		return 'label';
	}

	/**
	 * Cho phép sort các cột.\
	 * false -> không sort theo default.
	 */
	public function get_sortable_columns() {
		return [
			'id'    => ['id', false],
			'label' => ['value', false], // Cột "label" lấy từ cột "value" trong database.
			'key'   => ['key', false],
		];
	}

	/**
	 * Danh sách các cột bị ẩn mặc định.\
	 * Trả về mảng rỗng để cho phép WP hiển thị tất cả checkbox ở Screen Options.
	 */
	public function get_hidden_columns() {
		return [];
	}

	/**
	 * Hiển thị dữ liệu cho mỗi cell (trừ cột tùy biến)
	 */
	public function column_default($item, $column_name) {
		switch ($column_name) {
			case 'id':
			case 'label':
			case 'key':
			default:
				return esc_html($item[$column_name] ?? $item['model']->{$column_name} ?? '');
		}
	}

	/**
	 * Cột checkbox của WP_List_Table. Dùng cho bulk action.
	 */
	public function column_cb($item) {
		return sprintf(
			'<input type="checkbox" name="items[]" value="%s" />',
			esc_attr($item['_id'] ?? $item['id'])
		);
	}

	/**
	 * Ví dụ mẫu về column có row actions (view/edit/delete)
	 */
	public function column_name($item) {
		$actions = [
			'custom' => '<a href="/admin.php?page=custom&edit=' . $item['id'] . '">Custom</a>',
			'show'   => '<a href="' . Funcs::route('AdminPages', 'wpsp.settings.show', ['setting' => $item['id']], true) . '">Show</a>',
			'edit'   => '<a href="' . Funcs::route('AdminPages', 'wpsp.settings.edit', ['id' => $item['id']], true) . '">Edit</a>',
			'delete' => '<a href="' . Funcs::route('AdminPages', 'wpsp.settings.delete', ['id' => $item['id']], true) . '">Delete</a>',
		];

		return sprintf('%1$s %2$s', esc_html($item['name']), $this->row_actions($actions));
	}


	/**
	 * ---
	 * Data.
	 * ---
	 * Truy vấn database và trả về danh sách dữ liệu cho bảng.
	 */
	public function get_data() {
		try {
			// Đang tìm kiếm: hiện danh sách phẳng, vì dòng khớp có thể nằm dưới một dòng cha không khớp.
			if ($this->search) {
				$keyword = '%' . addcslashes($this->search, '\\%_') . '%';
				$model   = SettingsModel::query()->where(function($query) use ($keyword) {
					$query->where('key', 'like', $keyword)->orWhere('value', 'like', $keyword);
				});

				$this->total_items = $model->count();

				return $model->orderBy($this->orderby, $this->order)
					->skip(($this->paged - 1) * $this->itemsPerPage)
					->take($this->itemsPerPage)
					->get()
					->map(fn($setting) => ['id' => $setting->id, 'label' => $setting->value, 'model' => $setting])
					->all();
			}

//			$model = SettingsModel::query();
			$data  = SettingsModel::hierarchyPaginate(
				$this->itemsPerPage,
				$this->paged,
				'parent_setting_id',
				'value',
				$this->orderby,
				$this->order
			);
			$items = $data['items'];

			/**
			 * Cache tổng số lượng bản ghi trong 300s\
			 * Dùng để tối ưu phân trang (pagination)
			 */
//			$this->total_items = Cache::remember('settings.total', 300, function() use ($model) {
//				return $model->count();
//			});
			$this->total_items = $data['total'] ?? 0;

//			$take = $this->itemsPerPage;          // số item mỗi trang
//			$skip = ($this->paged - 1) * $take;   // offset trong SQL

			/**
			 * Tạo key riêng cho mỗi trang và mỗi trạng thái order.
			 */
//			$pageKey = "settings.page.{$this->paged}.{$this->itemsPerPage}.{$this->orderby}.{$this->order}";

			/**
			 * Cache dữ liệu cho mỗi trang.\
			 * Dùng để tối ưu phân trang (pagination)
			 */
//			$data = Cache::remember($pageKey, 180, function() use ($skip, $take, $model) {
//				/**
//				 * Query thực tế: ORDER + LIMIT + OFFSET
//				 */
//				return $model->orderBy($this->orderby, $this->order)
//					->skip($skip)
//					->take($take)
//					->get()
//					->toArray();
//			});

			return $items;
		}
		catch (\Throwable $e) {
			/**
			 * Nếu lỗi database, ghi log và để bảng trống kèm thông báo (xem no_items) để tránh crash admin page.
			 */
			report($e);

			$this->load_failed = true;
			$this->total_items = 0;

			return [];
		}
	}

	/**
	 * Nội dung hiển thị khi bảng không có dòng nào.
	 */
	public function no_items() {
		if ($this->load_failed) {
			echo esc_html(Funcs::trans('The data could not be loaded. See the log of the plugin for details.', null, true));
			return;
		}

		parent::no_items();
	}


	/**
	 * ---
	 * Prepare items.
	 * ---
	 * Hàm bắt buộc của WP_List_Table.\
	 * Load data, set pagination, register column headers.
	 */
	public function prepare_items() {
		// Lấy data.
		$data = $this->get_data();

		// Đăng ký header, sortable, hidden columns
		$screen   = get_current_screen() ?? $this->screen; // Ngoài wp-admin không có màn hình hiện tại.
		$columns  = $this->get_columns();
		$hidden   = get_hidden_columns($screen);
		$sortable = $this->get_sortable_columns();

		$this->_column_headers = [$columns, $hidden, $sortable];

		// Gửi thông tin phân trang cho WP_List_Table
		$this->set_pagination_args([
			'total_items' => $this->total_items,
			'per_page'    => $this->itemsPerPage,
		]);

		// Đổ dữ liệu vào bảng
		$this->items = $data;
	}

}
