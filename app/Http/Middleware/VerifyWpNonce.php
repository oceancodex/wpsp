<?php

namespace WPSP\App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use WPSP\Funcs;

/**
 * Chống giả mạo request (CSRF) cho API gọi từ form của website: cần nonce "wp_rest" trong field _wpnonce hoặc header X-WP-Nonce,
 * và request phải xuất phát từ chính website này (header Origin, nếu trình duyệt có gửi).
 */
class VerifyWpNonce {

	public function handle(Request $request, Closure $next, $args = []) {
		$nonce = $request->input('_wpnonce') ?? $request->header('X-WP-Nonce');

		if (!is_string($nonce) || !wp_verify_nonce($nonce, 'wp_rest')) {
			return $this->deny($request, Funcs::trans('Your session has expired. Reload the page and try again.', null, true));
		}

		$origin = $request->header('Origin');

		if (is_string($origin) && $origin !== '' && !$this->isOwnOrigin($origin)) {
			return $this->deny($request, Funcs::trans('The request did not come from this website.', null, true));
		}

		return $next($request);
	}

	/**
	 * Origin có phải chính website này không.
	 *
	 * is_allowed_http_origin() của WordPress bỏ mất cổng, nên website có cổng trong địa chỉ (Docker, wp-env, localhost:8080...)
	 * sẽ bị từ chối ngay cả khi gửi form từ chính nó. Vì vậy so thêm host và cổng của website.
	 */
	protected function isOwnOrigin(string $origin): bool {
		if (is_allowed_http_origin($origin)) {
			return true;
		}

		$host = fn(string $url) => strtolower((parse_url($url, PHP_URL_HOST) ?: '') . ':' . parse_url($url, PHP_URL_PORT));

		return in_array($host($origin), [$host(home_url()), $host(site_url())], true);
	}

	private function deny(Request $request, string $message) {
		return Funcs::wantsJson()
			? response()->json(['success' => false, 'message' => $message], 403)
			: new Response(esc_html($message), 403);
	}

}