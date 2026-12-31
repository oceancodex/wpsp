<?php

namespace WPSP\App\Http\Middleware;

use Closure;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;
use WPSP\Funcs;

class SanctumMiddleware {

	/**
	 * Middleware kiểm tra Bearer Token theo chuẩn Sanctum.
	 *
	 * Yêu cầu token có đủ quyền, dùng một trong hai cách:
	 * - [SanctumMiddleware::class, 'abilities:create:posts,edit:posts']
	 * - SanctumMiddleware::class . ':create:posts,edit:posts'
	 */
	public function handle($request, Closure $next, $args = [], ...$parameters) {
		// Lấy Authorization header
		$authHeader = $request->header('Authorization');

		// Nếu không có Authorization hoặc không phải Bearer
		if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
			return $this->unauthorized(Funcs::trans('The Bearer token is missing from the header', null, true));
		}

		// Lấy phần token sau "Bearer "
		$plainTextToken = trim(substr($authHeader, 7));

		if (!$plainTextToken) {
			return $this->unauthorized(Funcs::trans('Invalid Bearer token', null, true));
		}

		/**
		 * TÌM TOKEN THEO CHUẨN SANCTUM
		 */
		$accessToken = PersonalAccessToken::findToken($plainTextToken);

		// Nếu token không tồn tại
		if (!$accessToken) {
			return $this->unauthorized(Funcs::trans('Invalid token', null, true));
		}

		// Kiểm tra hết hạn nếu token có expires_at
		if ($accessToken->expires_at && now()->greaterThan($accessToken->expires_at)) {
			return $this->unauthorized(Funcs::trans('The token has expired', null, true));
		}

		// Lấy user từ token
		$user = $accessToken->tokenable;

		if (!$user) {
			return $this->unauthorized(Funcs::trans('The user of this token was not found', null, true));
		}

		/**
		 * CHECK ABILITIES (nếu route có truyền)
		 */
		$abilities = array_merge((array)($args['abilities'] ?? []), $parameters);

		if ($abilities) {
			$abilityRelation = strtolower($args['ability_relation'] ?? 'and');

			// Default result theo relation
			$passed = ($abilityRelation == 'or') ? false : true;
			$abilityCheck = null;

			foreach ($abilities as $ability) {
				$abilityCheck = $ability;
				$can = $accessToken->can($ability);
				if ($abilityRelation === 'and') {
					// AND → chỉ cần 1 cái fail là fail
					if (!$can) {
						$passed = false;
						break;
					}
				} else { // OR
					// OR → chỉ cần 1 cái pass là pass
					if ($can) {
						$passed = true;
						break;
					}
				}
			}

			if (!$passed) {
				return $this->unauthorized(Funcs::trans('The token does not have the ability: :ability', ['ability' => $abilityCheck], true), Response::HTTP_FORBIDDEN);
			}
		}

		// Cho phép đi tiếp vào controller
		return $next($request);
	}

	/**
	 * Response trả về khi token không hợp lệ (401) hoặc thiếu quyền (403).
	 */
	private function unauthorized(string $message, int $status = Response::HTTP_UNAUTHORIZED) {
		return response()->json([
			'success' => false,
			'message' => $message,
		], $status);
	}

}
