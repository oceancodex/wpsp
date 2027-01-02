<?php

use WPSP\App\Widen\Integrations\Integration;
use WPSP\App\Widen\Routes\RouteManager;
use WPSP\App\Widen\Routes\RouteMap;
use WPSP\App\Widen\Support\Facades\Migration;
use WPSP\App\WordPress\Deactivation\Deactivation;
use WPSP\WPSP;
use WPSP\Routes\Actions;
use WPSP\Routes\AdminBarMenus;
use WPSP\Routes\AdminPages;
use WPSP\Routes\Ajaxs;
use WPSP\Routes\Apis;
use WPSP\Routes\Blocks;
use WPSP\Routes\CommentColumns;
use WPSP\Routes\Customizers;
use WPSP\Routes\DashboardWidgets;
use WPSP\Routes\Filters;
use WPSP\Routes\FrontPages;
use WPSP\Routes\MediaColumns;
use WPSP\Routes\MetaBoxes;
use WPSP\Routes\NavLocations;
use WPSP\Routes\PluginColumns;
use WPSP\Routes\PostTypeColumns;
use WPSP\Routes\PostTypes;
use WPSP\Routes\RewriteFrontPages;
use WPSP\Routes\Schedules;
use WPSP\Routes\Shortcodes;
use WPSP\Routes\Taxonomies;
use WPSP\Routes\TaxonomyColumns;
use WPSP\Routes\ThemeTemplates;
use WPSP\Routes\UserColumns;
use WPSP\Routes\UserMetaBoxes;
use WPSP\Routes\Widgets;
use WPSP\Routes\WPRoles;
use WPSPCORE\App\Exceptions\BootstrapCacheException;

require_once __DIR__ . '/../vendor/autoload.php';

define('WPSP_PLUGIN_START', microtime(true));

/**
 * ---
 * Start application.
 */
//add_action('init', function() {
	try {
		$wpsp = WPSP::start();
	}
	catch (BootstrapCacheException $e) {
		// Chỉ plugin này ngừng chạy: website và trang quản trị vẫn phải mở được để sửa quyền thư mục hoặc tắt plugin.
		error_log($e->getMessage());

		add_action('all_admin_notices', function() use ($e) {
			if (current_user_can('activate_plugins')) {
				printf(
					'<div class="notice notice-error"><p><strong>%s</strong> is not running. %s</p></div>',
					esc_html(basename(dirname(__DIR__))),
					esc_html($e->getMessage())
				);
			}
		});

		return;
	}
//}, 10);

/**
 * Tích hợp.
 */
Integration::instance()->register();

/**
 * Tự tạo và cập nhật bảng khi kích hoạt plugin hoặc khi plugin lên phiên bản mới (config "database.auto_migrate").
 * Phải gọi ngay tại đây, không đặt trong hook "init" (xem Migration::autoMigrate()).
 */
Migration::instance()->autoMigrate();

/**
 * Hộp thoại khi ngừng kích hoạt: hỏi lý do, giữ hay xoá dữ liệu.
 * Phải gọi ngay tại đây, không đặt trong hook "init" (xem BaseDeactivation::init()).
 */
Deactivation::instance()->init();

/**
 * ---
 * Đăng ký và xử lý routes.
 */
//add_action('init', function() {
	foreach ([
		AdminPages::class,
		Apis::class,
		Ajaxs::class,
		FrontPages::class,
		RewriteFrontPages::class,

		AdminBarMenus::class,
		Blocks::class,
		CommentColumns::class,
		Customizers::class,
		DashboardWidgets::class,
		MediaColumns::class,
		NavLocations::class,
		PluginColumns::class,
		PostTypeColumns::class,
		PostTypes::class,
		MetaBoxes::class,
		Shortcodes::class,
		Taxonomies::class,
		TaxonomyColumns::class,
		ThemeTemplates::class,
		UserColumns::class,
		UserMetaBoxes::class,
		Widgets::class,
		WPRoles::class,
		Schedules::class,

		Actions::class,
		Filters::class,
	] as $route) {
		(new $route())->register();
	}
//}, 10);

//dd(RouteMap::instance()->getMap());

/**
 * ---
 * Chạy tất cả các route đã đăng ký.
 */
add_action('init', function() {
	RouteManager::instance()->executeAllRoutes(['Widgets']);
});

/**
 * Chạy các route với types của chúng được chỉ định.
 */
add_action('widgets_init', function() {
	RouteManager::instance()->executeRouteByTypes(['Widgets']);
});