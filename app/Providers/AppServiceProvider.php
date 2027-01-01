<?php

namespace WPSP\App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Http\Request;
use WPSP\App\Policies\ExamplePolicy;
use WPSP\App\Widen\Support\Facades\Blade;
use WPSP\App\Widen\Support\Facades\Gate;
use WPSP\App\Widen\Support\Facades\RateLimiter;
use WPSP\Funcs;

class AppServiceProvider extends ServiceProvider {

	/**
	 * Register any application services.
	 */
	public function register() {
		//
	}

	/**
	 * Bootstrap any application services.
	 */
	public function boot() {
		// Đăng ký rate limiter với name 30rpm.
		RateLimiter::for('30rpm', function (Request $request) {
			return Limit::perMinute(30);
		});

		// Cho ExamplePolicy gắn với class name WP_User.
		Gate::policy(\WP_User::class, ExamplePolicy::class);

//		Gate::define('administrator', fn($user) => user_can(wp_get_current_user(), 'administrator'));

		// Package từ chối khách (vd: /oauth/authorize): chuyển tới trang đăng nhập của plugin, vì WordPress dùng "/login".
		// Đặt khi route đã khớp, không đặt ngay ở đây: giá trị này là static, mọi plugin WPSP trên website dùng chung.
		if (function_exists('home_url')) {
			$this->app['events']->listen(RouteMatched::class, function() {
				(new Middleware())->redirectGuestsTo(fn() => Funcs::route('RewriteFrontPages', 'auth.login', true));
			});
		}

		// Định nghĩa directive @currency($amount) để thử nghiệm Facade: Blade.
		Blade::directive('currency', function ($expression) {
			return "<?php echo number_format($expression) . ' VNĐ'; ?>";
		});

//		View::addNamespace('errors', resource_path('views/errors'));
		$this->loadViewsFrom(Funcs::getResourcesPath('/views/errors'), 'errors');
	}

}