<?php

namespace WPSP\App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Quyền vào các trang quản trị đọc, ghi bảng của plugin (cài đặt, người dùng, vai trò...).
 *
 * Trên multisite các bảng này dùng chung cho cả mạng (xem "base_prefix" trong config/database.php),
 * nên quản trị viên của một site con không được sửa: chỉ quản trị viên mạng.
 */
class SharedDataCapability {

	public static function name(): string {
		return is_multisite() ? 'manage_network_options' : 'manage_options';
	}

	public function handle(Request $request, Closure $next, $args = []) {
		return current_user_can(static::name());
	}

}
