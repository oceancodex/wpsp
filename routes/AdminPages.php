<?php

namespace WPSP\Routes;

use WPSP\App\Http\Middleware\PreventRequestForgery;
use WPSP\App\Http\Middleware\PreventRequestForgeryWithoutOrigin;
use WPSP\App\Http\Middleware\VerifiedUserMiddleware;
use WPSP\App\Models\UsersModel;
use WPSP\App\Widen\Routes\AdminPages\AdminPages as Route;
use WPSP\App\Http\Middleware\AdministratorCapability;
use WPSP\App\Http\Middleware\AuthenticationMiddleware;
use WPSP\App\Http\Middleware\EditorCapability;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_child_example;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_child_post_type_wpsp_content;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_child_taxonomy_wpsp_category;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_custom;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_tab_activity_log;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_tab_dashboard;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_tab_database;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_tab_license;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_list_users;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_tab_permissions;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_tab_roles;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_tab_settings;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_tab_table;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_tab_tools;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_tab_users;
use WPSP\App\WordPress\AdminPages\wpsp\wpsp_test_facades;
use WPSPCORE\App\Routes\AdminPages\AdminPagesRouteTrait;

class AdminPages {

	use AdminPagesRouteTrait;

	/*
	 *
	 */

	public function admin_pages() {
		// Custom admin menu page with closure function
//		Route::middleware([
//			'relation' => 'OR',
//			EditorCapability::class,
//			AdministratorCapability::class
//		])->get('wpsp2', function(
//			$page_title = 'WPSP2',
//			$menu_title = 'WPSP2',
//			$capability = 'administrator',
//			$menu_slug = 'wpsp2',
//			$icon_url = null,
//			$position = null
//		) {
//			echo '<h1>Custom admin menu page "wpsp2" with closure function!</h1>';
//		});

		// Admin menu pages with class instances.
		Route::name('wpsp.')->middleware([
			'relation' => 'OR',
			[AdministratorCapability::class, 'handle'],
			[EditorCapability::class, 'handle'],
		])->group(function() {
			Route::get('wpsp', [wpsp::class, 'index'])->name('index');
			Route::get('wpsp&tab=dashboard', [wpsp_tab_dashboard::class, 'index'])->name('dashboard');
			Route::name('license.')->middleware([
				'relation' => 'AND',
				[AdministratorCapability::class, 'handle'],
//				[TestMiddleware::class, 'handle'],
				[AuthenticationMiddleware::class, 'handle'],
			])->group(function() {
				Route::get('wpsp&tab=license', [wpsp_tab_license::class, 'index'])->name('index');
				Route::middleware(PreventRequestForgeryWithoutOrigin::class)->post('wpsp&tab=license', [wpsp_tab_license::class, 'update'])->name('update');
			});
			Route::get('wpsp&tab=database', [wpsp_tab_database::class, 'index'])->name('database');
			Route::name('settings.')->middleware([
				'relation' => 'OR',
				'can:administrator',
//				[AuthenticationMiddleware::class],
//				VerifiedUserMiddleware::class
			])->group(function() {
				Route::get('wpsp&tab=settings', [wpsp_tab_settings::class, 'index'])->name('index');
				Route::post('wpsp&tab=settings', [wpsp_tab_settings::class, 'update'])->name('update');
			});
			Route::get('wpsp&tab=tools', [wpsp_tab_tools::class, 'index'])->name('tools');
			Route::name('table.')->group(function() {
				Route::get('wpsp&tab=table', [wpsp_tab_table::class, 'index'])->name('index');
				Route::post('wpsp&tab=table', [wpsp_tab_table::class, 'update'])->name('update');
			});
			Route::name('roles.')->group(function() {
				Route::get('wpsp&tab=roles', [wpsp_tab_roles::class, 'index'])->name('index');
				Route::post('wpsp&tab=roles', [wpsp_tab_roles::class, 'update'])->name('update');
				Route::get('wpsp&tab=roles&doaction=refresh', [wpsp_tab_roles::class, 'refresh'])->name('refresh');
			});
			Route::name('permissions.')->group(function() {
				Route::get('wpsp&tab=permissions', [wpsp_tab_permissions::class, 'index'])->name('index');
//				Route::post('wpsp&tab=permissions', [wpsp_tab_permissions::class, 'update'])->name('update');
			});
			Route::name('users.')->group(function() {
				Route::get('wpsp&tab=users', [wpsp_tab_users::class, 'index'])->name('list');
//				Route::get('wpsp&tab=users(?P<n>&?)(?P<queries>.*)', [wpsp_tab_users::class, 'index'])->name('list'); // [1] Khớp với URL có params và callback "index".
				Route::get('wpsp&tab=users(?P<n>&?)(?P<queries>.*)', [wpsp_tab_users::class, 'bulkUpdate'])->name('bulk_update');
				Route::get('wpsp&tab=users&doaction=create', [wpsp_tab_users::class, 'create'])->name('create');
				Route::post('wpsp&tab=users&doaction=create', [wpsp_tab_users::class, 'store'])->name('create');
//				Route::get('wpsp&tab=users&doaction=show&id=(?P<id>\w+)?&abc=(?P<abc>\w+)?', [wpsp_tab_users::class, 'show'])->name('show');
//				Route::get('wpsp&show=(?P<user>\d+)(?P<n>&?)(?P<queries>.*)', [wpsp_tab_users::class, 'show'])->name('show');
				Route::get('wpsp&tab=users&doaction=show&user={user?}(?P<n>&?)(?P<queries>.*)', [wpsp_tab_users::class, 'show'])->can('view', 'user')->name('show');
//				Route::get('wpsp&tab=users&doaction=show&user_id=(?P<user_id>\d+)(?P<n>&?)(?P<queries>.*)', [wpsp_tab_users::class, 'show'])->name('show');
				Route::get('wpsp&tab=users&doaction=edit&id=(?P<user>\d+)', [wpsp_tab_users::class, 'edit'])->can('update', 'user')->middleware(AdministratorCapability::class)->name('edit');
				Route::post('wpsp&tab=users&doaction=edit&id=(?P<id>\d+)', [wpsp_tab_users::class, 'update'])->middleware(AdministratorCapability::class)->name('update');
				Route::get('wpsp&tab=users&doaction=delete&id=(?P<id>\d+)', [wpsp_tab_users::class, 'delete'])->middleware(AdministratorCapability::class)->name('delete');
			});
			Route::get('wpsp&tab=activity_log', [wpsp_tab_activity_log::class, 'index'])->name('activity_log');
//			Route::get('wpsp&tab=activity_log', [wpsp_tab_activity_log::class, 'index'])->can('administrator')->name('activity_log');
//			Route::get('wpsp&tab=activity_log', [wpsp_tab_activity_log::class, 'index'])->can('view', \WP_User::class)->name('activity_log');
//			Route::get('wpsp&tab=activity_log', [wpsp_tab_activity_log::class, 'index'])->middleware('can:administrator')->name('activity_log');
//			Route::get('wpsp&tab=activity_log', [wpsp_tab_activity_log::class, 'index'])->middleware('can:view,'.\WP_User::class)->name('activity_log');
			Route::get('wpsp_tab_list_users', [wpsp_list_users::class, 'index'])->name('wpsp_tab_list_users');
			Route::get('wpsp_child_example', [wpsp_child_example::class, 'index'])->name('child_example');
//			Route::get('wpsp_test_facades', [wpsp_test_facades::class], ['force_init' => true])->name('test_facades');
			Route::get('wpsp_test_facades_force&tab=list', [wpsp_test_facades::class, 'create'], [
				'force_init'                 => true,
				'force_init_is_submenu_page' => true,
				'force_init_parent_slug'     => '',
				'force_init_capability'      => 'administrator',
				'force_init_slug'            => 'wpsp_test_facades_force',
			])->name('test_facades');
			Route::get('edit.php?post_type=wpsp_content', [wpsp_child_post_type_wpsp_content::class, null])->name('list_wpsp_content');
			Route::get('edit-tags.php?taxonomy=wpsp_category', [wpsp_child_taxonomy_wpsp_category::class, null])->name('list_wpsp_category');
		});

		/**
		 * Mặc định, khi route có callback là "index" thì sẽ khởi tạo một admin page.\
		 * Tuy nhiên, trong một số trường hợp bạn không muốn gọi tới index, ví dụ:\
		 * - Route GET: wp-admin/admin.php?page=view_user&id=1
		 * - Callback: [view_user::class, 'show']
		 *
		 * Khi truy cập URL của route, sẽ ra lỗi "Sorry, you are not allowed to access this page".\
		 * Lý do là admin page "view_user" chưa được đăng ký.\
		 * Lúc này cần khai báo Route::get('view_user', [class, 'index']) trước để đăng ký admin page.\
		 * Tuy nhiên nếu như thế lại thừa ra một dòng đăng ký route, và bạn không muốn như vậy.\
		 * Lúc này, sử dụng "force_init" và có thể kèm với "force_init_slug" để khởi tạo admin page mà không cần phải khai báo route GET trước.\
		 * Ngoài ra khai báo "callback_function" để chỉ định callback function khi khởi tạo admin page.
		 */
		Route::post('custom&edit=(?P<user>\d+)(?P<n>&?)(?P<queries>.*)', [wpsp_custom::class, 'create'], ['force_init' => true, 'force_init_slug' => 'custom', 'callback_function' => 'index'])->name('custom');

		// Custom sub admin menu page with closure function
//		Route::name('wpsp3.')->middleware(null)->group(function() {
//			Route::name('wpsp3-child.')->middleware([])->group(function() {
//				Route::get('wpsp3-child', [wpsp_child_example::class, 'index'])->name('main');
//				Route::get('wpsp3-last-child', function(
//					$is_submenu_page = true,
//					$parent_slug = 'wpsp2',
//					$page_title = 'WPSP3 Last child',
//					$menu_title = 'WPSP3 Last child',
//					$capability = 'administrator',
//					$menu_slug = 'wpsp3-last-child',
//					$icon_url = null,
//					$position = null
//				) {
//					echo '<h1>Custom admin sub menu page "wpsp3-last-child" with closure function!</h1>';
//				})->name('wpsp3-last-child');
//			});
//		});

		// Custom sub admin menu page with closure function
//		Route::middleware(AdministratorCapability::class)->get('wpsp2-child', function(
//			$is_submenu_page = true,
//			$parent_slug = 'wpsp2',
//			$page_title = 'WPSP2 Child',
//			$menu_title = 'WPSP2 Child',
//			$capability = 'administrator',
//			$menu_slug = 'wpsp2-child',
//			$icon_url = null,
//			$position = null
//		) {
//			echo '<h1>Custom admin sub menu page "wpsp2-child" with closure function!</h1>';
//		})->name('wpsp2-child');
	}

	/*
	 *
	 */

	public function actions() {}

	public function filters() {}

}