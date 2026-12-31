<?php

namespace WPSP\Routes;

use WPSP\App\Http\Middleware\AdministratorCapability;
use WPSP\App\Http\Middleware\EditorCapability;
use WPSP\App\Http\Middleware\PreventRequestForgery;
use WPSP\App\Http\Middleware\TestMiddleware;
use WPSP\App\Widen\Routes\RewriteFrontPages\RewriteFrontPages as Route;
use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\App\Http\Middleware\AuthenticationMiddleware;
use WPSP\App\Http\Middleware\EnsureEmailIsVerified;
use WPSP\App\WordPress\RewriteFrontPages\auth;
use WPSP\App\WordPress\RewriteFrontPages\rewrite_demo;
use WPSP\App\WordPress\RewriteFrontPages\wpsp;
use WPSP\App\WordPress\RewriteFrontPages\wpsp_rewrite;
use WPSP\App\WordPress\RewriteFrontPages\wpsp_with_template;
use WPSPCORE\App\Routes\RewriteFrontPages\RewriteFrontPagesRouteTrait;

class RewriteFrontPages {

	use InstancesTrait, RewriteFrontPagesRouteTrait;

	/*
	 *
	 */

	public function rewrite_front_pages() {
		Route::name('auth.')->prefix('auth')->group(function() {
			Route::get('login', [auth::class, 'login'])->name('login');
			Route::get('register', [auth::class, 'register'])->name('register');
			Route::get('forgot-password', [auth::class, 'forgotPassword'])->name('forgot_password');
			Route::get('reset-password/{token}', [auth::class, 'resetPassword'])->name('reset_password');
		});
		Route::name('verification.')->group(function() {
			Route::get('/email/resend', [auth::class, 'resend'])->name('resend');
			Route::get('/email/notice', [auth::class, 'notice'])->name('notice');
			Route::get('/email/verify/{id}/{hash}', [auth::class, 'verify'])->middleware([AuthenticationMiddleware::class, 'signed'])->name('verify');
		});
		Route::name('wpsp.')->group(function() {
			Route::get('wpsp\/(?P<endpoint>[^\/]+)$', [wpsp::class, 'index'])/*->middleware(AuthenticationMiddleware::class, EnsureEmailIsVerified::class)*/->name('index');
			// Route trong tệp này không tự kiểm tra CSRF. Route nhận dữ liệu cần gắn PreventRequestForgery và có @csrf trong form, xem README.MD.
			Route::post('wpsp\/(?P<endpoint>[^\/]+)$', [wpsp::class, 'update'])/*->middleware(PreventRequestForgery::class)*/;
			Route::get('wpsp-rewrite\/(.*?)\/?$', [wpsp_rewrite::class, 'index']);
			Route::get('wpsp-rewrite-params(?P<queries>.*)$', [wpsp_rewrite::class, 'index'], ['force_regex' => true]);
//			Route::get('wpsp-rewrite/{slug}', [wpsp_rewrite::class, 'index']);
			Route::get('wpsp-with-template\/?$', [wpsp_with_template::class, 'index']);
		});
		Route::name('rewrite-demo.')->prefix('wpsp-rewrite-demo')->group(function() {
//			Route::get('\/([\S\s]*)\/([\S\s]*)', [rewrite_demo::class, 'index'])->name('index');
//			Route::get('\/([\S\s]*)\/(?P<endpoint>[^\/]+)', [rewrite_demo::class, 'index'])->name('index');

			Route::middleware([
				['relation' => 'OR', 'throttle:30rpm', /*EditorCapability::class*/],
//				['relation' => 'AND', AdministratorCapability::class, /*TestMiddleware::class*/]
			])->get('\/test\/(?P<slug>[^\/\?]+)(?:\?(?P<queries>.*))?', [rewrite_demo::class, 'index'], ['route_arg_1' => 'route_arg_1_value'])->name('index');

//			Route::middleware([
//				'relation' => 'OR', 'throttle:30rpm', EditorCapability::class
//			])->get('test\/(?P<slug>[^\/\?]+)(?:\?(?P<queries>.*))?', [rewrite_demo::class, 'index'], ['route_arg_1' => 'route_arg_1_value'])->name('index');

//			Route::middleware([
//				'relation' => 'OR', 'throttle:30rpm', [EditorCapability::class, 'handle']
//			])->get('test\/(?P<slug>[^\/\?]+)(?:\?(?P<queries>.*))?', [rewrite_demo::class, 'index'], ['route_arg_1' => 'route_arg_1_value'])->name('index');

//			Route::middleware(
//				'throttle:30rpm', EditorCapability::class
//			)->get('test\/(?P<slug>[^\/\?]+)(?:\?(?P<queries>.*))?', [rewrite_demo::class, 'index'], ['route_arg_1' => 'route_arg_1_value'])->name('index');
//
//			Route::middleware(EditorCapability::class)->get('test\/(?P<slug>[^\/\?]+)(?:\?(?P<queries>.*))?', [rewrite_demo::class, 'index'], ['route_arg_1' => 'route_arg_1_value'])->name('index');

//			Route::get('child\/(.*?)\/?', [rewrite_demo::class, 'index'])->name('index');
//			Route::get('\/child\/(.*?)\/?', [rewrite_demo::class, 'index'])->name('index');
//			Route::get('child/{slug}', [rewrite_demo::class, 'index'])->name('index');
//			Route::get('child/{slug?}', [rewrite_demo::class, 'index'])->name('index');
//			Route::get('\/(?P<slug1>[^\/]+)\/(?P<slug2>[^\/]+)\/?', [rewrite_demo::class, 'index'])->name('index');
//			Route::get('/{slug1?}/{slug2?}', [rewrite_demo::class, 'index'])->name('index');
//			Route::get('/child/{slug1?}/{slug2?}', [rewrite_demo::class, 'index'])->name('index');
		});
	}

	/*
	 *
	 */

	public function actions() {}

	public function filters() {}

}