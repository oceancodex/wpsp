<?php

namespace WPSP\App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Redirect;
use WPSP\Funcs;

class EnsureEmailIsVerified {

	/**
	 * Chỉ cho user đã xác thực email đi tiếp. Chưa xác thực → chuyển tới trang thông báo (hoặc JSON 403).
	 */
	public function handle($request, Closure $next, $args = []) {
		$user = $request->user();

		if ($user && (!$user instanceof MustVerifyEmail || $user->hasVerifiedEmail())) {
			return $next($request);
		}

		/**
		 * Middleware có thể chạy cả khi URL hiện tại không phải route này (menu admin, shortcode...),
		 * nên chỉ chuyển hướng khi đúng route. Không khớp vẫn trả false (chặn), không bao giờ cho qua khi chưa xác thực.
		 */
		if (!$this->isCurrentRoute($request, (array)$args)) {
			return false;
		}

		if (Funcs::wantsJson()) {
			wp_send_json(Funcs::response(false, null, 'Your email address is not verified.'), 403);
		}

		Redirect::to(Funcs::route('RewriteFrontPages', 'verification.notice'))->send();
		exit;
	}

	protected function isCurrentRoute($request, array $args): bool {
		// REST API: so với route WordPress đang phục vụ, vì URL còn có "wp-json/{namespace}/{version}" hoặc "?rest_route=".
		if (isset($args['wpRestRequest'])) {
			return untrailingslashit($args['wpRestRequest']->get_route()) === untrailingslashit($GLOBALS['wp']->query_vars['rest_route'] ?? '');
		}

		$fullPath = $args['route']->fullPath ?? null;

		return $fullPath && Funcs::instance()->_matchRoutePath($fullPath, $request->getRequestUri(), is_admin());
	}

}
