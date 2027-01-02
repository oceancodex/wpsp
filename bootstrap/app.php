<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use WPSP\WPSP;
use WPSPCORE\App\WordPress\WordPressClasses;

if (defined('WPSP_ORIGINAL_WP') && WPSP_ORIGINAL_WP) {
	$wpsp = WPSP::start(false);
	$app  = $wpsp->getApplication();
	return $app;
}
else {
	// Không có WordPress (PHPUnit, Pest, Larastan): package quét mọi lớp trong app/ vẫn nạp được lớp kế thừa từ WordPress.
	WordPressClasses::register();

	$app = Application::configure(basePath: dirname(__DIR__))
		->withRouting(
			web     : __DIR__ . '/../routes/original/web.php',
			api     : __DIR__ . '/../routes/original/api.php',
			commands: __DIR__ . '/../routes/original/console.php',
			channels: __DIR__ . '/../routes/original/channels.php',
			health  : '/up',
//			apiPrefix: 'api/admin',
		)
		->withMiddleware(function(Middleware $middleware): void {
			//
		})
		->withExceptions(function(Exceptions $exceptions): void {
			$exceptions->shouldRenderJsonWhen(
				fn(\Illuminate\Http\Request $request) => $request->is('api/*') || $request->expectsJson(),
			);
		})->create();

	// Cùng nơi lưu với khi chạy trong WordPress.
	$app->useStoragePath(WPSP::instance()->storagePath());

	// Laravel đổi múi giờ của PHP theo config('app.timezone'): trả lại UTC, giống khi chạy trong WordPress.
	$app->afterBootstrapping(LoadConfiguration::class, fn() => date_default_timezone_set('UTC'));

	return $app;
}