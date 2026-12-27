<?php
/**
 * Name: 			Laravel Debugbar
 * Description:		Integrate Laravel Debugbar.
 * Version:			1.0.0
 * Author:			OceanCodex
 * Requires WP:		6.4
 * Requires WPSP:	13.0
 * Requires PHP:	8.3
 */

namespace WPSP\App\Widen\Integrations\LaravelDebugbar;

use WPSP\App\Widen\Integrations\LaravelDebugbar\Collectors\WPSPRouteCollector;
use WPSP\App\Widen\Routes\RouteManager;
use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\Funcs;
use WPSPCORE\App\Integrations\BaseIntegration;

class LaravelDebugbar extends BaseIntegration {

	use InstancesTrait;

	public $activate = true;

	/*
	 *
	 */

	public function init() {
		if (
			!Funcs::app()->runningInConsole()
			&& Funcs::config('app.debug') === true
			&& Funcs::config('app.debug_monitor') === true
			&& class_exists('\Fruitcake\LaravelDebugbar\LaravelDebugbar')
		) {
			$this->ensureTelescopeRoute();

			/** @var \Fruitcake\LaravelDebugbar\LaravelDebugbar $debugbar */
			add_action('shutdown', function() {
				if (
					!wp_doing_ajax()
					&& !wp_doing_cron()
					&& !wp_is_serving_rest_request()
					&& !defined('REST_REQUEST')
					// Form của Debugbar có ô tên "method", làm hỏng JavaScript xem trước của Customizer.
					&& !is_customize_preview()
					&& $this->canViewDebugbar()
					&& $this->isHtmlResponse()
				) {
					// Lúc shutdown, Laravel có thể đang trỏ sang plugin WPSP nạp sau cùng → chạy trong đúng ngữ cảnh plugin này.
					try {
						Funcs::withContext(function() {
							$app = Funcs::app();
							$debugbar = $app->make('debugbar');
							if ($debugbar) {
								$wpspRouteCollector = $app->make(WPSPRouteCollector::class, ['routeManagerInstance' => RouteManager::instance()]);

								$debugbar->addCollector($wpspRouteCollector);

								$debugbarJsHeader = $debugbar->getJavascriptRenderer()->renderHead();
								$debugbarJsFooter = $debugbar->getJavascriptRenderer()->render();

								echo $debugbarJsHeader;
								echo $debugbarJsFooter;
							}
						});
					}
					catch (\Throwable $e) {
						// Debugbar chỉ là công cụ gỡ lỗi: hỏng thì ghi log, không được làm hỏng trang.
						error_log('[WPSP Debugbar] ' . $e->getMessage());
					}
				}
			}, PHP_INT_MAX);
		}
	}

	/**
	 * Khi plugin WPSP khác có cài Telescope, Debugbar của plugin này cũng nhìn thấy Telescope và gọi route('debugbar.telescope').
	 * Route đó chỉ được package khai báo khi chính plugin này có Telescope → không có thì Debugbar biến mất và mỗi trang ghi một lỗi.
	 * Khai báo sẵn một route trống để Debugbar chạy bình thường.
	 */
	public function ensureTelescopeRoute(): void {
		$router = Funcs::app('router');

		if (!$router->has('debugbar.telescope')) {
			$router->get('_debugbar/telescope/{id}', ['as' => 'debugbar.telescope', 'uses' => fn() => abort(404)]);
		}
	}

	/**
	 * Feed, sitemap, robots.txt, tệp tải về... không phải HTML → chèn Debugbar vào sẽ làm hỏng nội dung.
	 */
	public function isHtmlResponse(): bool {
		foreach (headers_list() as $header) {
			if (preg_match('#^content-type:(?!\s*text/html)#i', $header)) return false;
			if (preg_match('#^content-disposition:\s*attachment#i', $header)) return false;
		}

		return true;
	}

	/**
	 * Debugbar lộ query, session, request, đường dẫn file... → mặc định chỉ quản trị viên được xem,
	 * kể cả khi app.debug đang bật. Đổi qua filter "wpsp_can_view_debugbar".
	 */
	public function canViewDebugbar(): bool {
		// Plugin khác hỏng lúc nạp: WordPress chưa nạp pluggable.php nên chưa có wp_get_current_user().
		if (!function_exists('current_user_can') || !function_exists('wp_get_current_user')) {
			return false;
		}

		return (bool)apply_filters('wpsp_can_view_debugbar', current_user_can('manage_options'));
	}

}