<?php

namespace WPSP\App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use WPSP\Funcs;

/**
 * Giống EnsureEmailIsVerified nhưng báo lỗi 403 kèm liên kết gửi lại email, thay vì chuyển trang.
 */
class VerifiedUserMiddleware {

	/**
	 * Handle an incoming request.
	 *
	 * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
	 */
	public function handle(Request $request, Closure $next, $args = []): Response {
		if ($request->user()?->hasVerifiedEmail()) {
			return $next($request);
		}

		// Không cần so URL với route: response này chỉ được gửi khi route đang được truy cập, còn lại route chỉ bị chặn.
		$url = Funcs::route('RewriteFrontPages', 'verification.resend', true);

		return new Response(
			Funcs::trans('Your account is not verified.', null, true) . ' <a href="' . esc_url($url) . '">' . Funcs::trans('Verify it now', null, true) . '</a>.',
			403
		);
	}

}
