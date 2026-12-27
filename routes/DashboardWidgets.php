<?php
namespace WPSP\Routes;

use WPSP\App\Widen\Routes\DashboardWidgets\DashboardWidgets as Route;
use WPSP\App\WordPress\DashboardWidgets\dashboard_widget_demo;
use WPSP\App\WordPress\DashboardWidgets\dashboard_widget_demo_view;
use WPSPCORE\App\Routes\DashboardWidgets\DashboardWidgetsRouteTrait;

class DashboardWidgets {

	use DashboardWidgetsRouteTrait;

	/*
	 *
	 */

	public function dashboard_widgets() {
//		Route::name('wpsp_dashboard_widget.')->prefix('wpsp-dashboard-widget')->group(function() {
			Route::widget('dashboard_widget_demo', [dashboard_widget_demo::class, 'index'], ['priority' => 30]);
			Route::widget('dashboard_widget_demo_view', [dashboard_widget_demo_view::class, 'index']);
//		});
	}

	/*
	 *
	 */

	public function actions() {
		// Bỏ chú thích để chỉ giữ lại widget của plugin này trên Dashboard.
		// Đoạn này xoá mọi widget đăng ký trước priority 20, kể cả của WordPress, của plugin khác và widget của bạn:
		// widget muốn giữ thì đăng ký với ['priority' => 30].
//		add_action('wp_dashboard_setup', function() {
//			// Remove Welcome panel.
//			remove_action('welcome_panel', 'wp_welcome_panel');
//
//			// Remove all Dashboard widgets.
//			global $wp_meta_boxes;
//			unset($wp_meta_boxes['dashboard']);
//		}, 20);
	}

	public function filters() {}

}