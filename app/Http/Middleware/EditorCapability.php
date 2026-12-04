<?php

namespace WPSP\App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EditorCapability {

	public function handle(Request $request, Closure $next, $args = []) {
		// Editor trở lên (Editor, Administrator). Không dùng 'read': mọi user đăng nhập (kể cả Subscriber) đều có.
		return current_user_can('edit_others_posts');
	}

}
