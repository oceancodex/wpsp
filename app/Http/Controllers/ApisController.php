<?php

namespace WPSP\App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use WPSP\App\Events\UsersRegisteredEvent;
use WPSP\App\Widen\Support\Facades\Auth;
use WPSP\App\Widen\Support\Facades\Event;
use WPSP\App\Widen\Support\Facades\Password;
use WPSP\App\Widen\Support\Facades\RateLimiter;
use WPSP\App\Widen\Support\Facades\Validator;
use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\App\Http\Requests\UsersCreateRequest;
use WPSP\App\Http\Requests\UsersUpdateRequest;
use WPSP\App\Models\UsersModel;
use WPSP\Funcs;
use WPSPCORE\App\Http\Controllers\BaseController;

class ApisController extends BaseController {

	use InstancesTrait;

	/*
	 *
	 */

	public function wpsp(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {
		// Lấy nonce từ request Rest API.
		$action = 'wp_rest';
		$nonce  = $wpRestRequest->get_param('_wpnonce');

//		if (!$nonce || !wp_verify_nonce($nonce, $action)) {
//			return new \WP_REST_Response([
//				'success' => false,
//				'message' => 'Invalid nonce.',
//			], 403);
//		}

		// Rate limit for 10 requests per 60 seconds based on the user display name or request IP address.
		try {
			$key                = 'api_' . $this->funcs->_getAppShortName() . '_' . (wp_get_current_user()->display_name ?? $this->request->getClientIp());
			$maxAttempts        = 10;
			$rateLimit          = RateLimiter::attempt($key, $maxAttempts, function() {});
			$rateLimitRemaining = RateLimiter::remaining($key, $maxAttempts);
			$rateLimitAccepted  = $rateLimit;
		}
		catch (\Throwable $e) {
			$rateLimitAccepted  = true;
			$rateLimitRemaining = null;
		}

		if (false === $rateLimitAccepted) {
			// Test HttpException.
//			header('Content-Type: text/html; charset=utf-8');
//			throw new \WPSP\App\Exceptions\HttpException(
//				429,
//				'Bạn đã gửi quá nhiều request. Vui lòng thử lại sau.',
//				['Retry-After' => 60]
//			);

			return new \WP_REST_Response(Funcs::response(
				false,
				[
					'rate_limit_remaining' => $rateLimitRemaining,
				],
				'Rate limit exceeded. Please try again later.'
			), 429);
		}

		return Funcs::response(true, [
			'rate_limit_remaining' => $rateLimitRemaining,
			'current_user_name'    => wp_get_current_user()->display_name,
		], 'This is a new API end point!');
	}

	/*
	 *
	 */

	public function getApiToken(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {
		$login    = sanitize_text_field($wpRestRequest->get_param('login'));
		$password = $wpRestRequest->get_param('password');
		$refresh  = $wpRestRequest->get_param('refresh');

		// Khách có thể gửi "password[]=x".
		if (!$login || !$password || !is_string($password)) {
			wp_send_json(['success' => false, 'message' => 'Missing credentials'], 422);
		}

		// validate() thay vì attempt(): chỉ kiểm tra thông tin đăng nhập, không tạo session đăng nhập cho request API.
		$guard = Funcs::auth()->guard();
		$field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'name';
		if (!$guard->validate([$field => $login, 'password' => $password])) {
			wp_send_json(['success' => false, 'message' => 'Invalid credentials'], 422);
		}

		/** @var UsersModel $user */
		$user = $guard->getLastAttempted();

		/**
		 * DB chỉ lưu hash (sha256) của token → không thể trả lại token cũ.
		 * - Chưa có token hoặc refresh=1 → tạo token mới, lưu hash, trả token.
		 * - Đã có token mà không refresh → báo lỗi thay vì trả về một token chưa được lưu (không dùng được).
		 */
		if ($user->api_token && !$refresh) {
			wp_send_json([
				'success' => false,
				'message' => 'API token already exists. Send "refresh=1" to issue a new token (the old one will be revoked).',
			], 409);
		}

		$token           = Str::random(64);
		$user->api_token = hash('sha256', $token);
		$user->save();

		wp_send_json([
			'success' => true,
			'data'    => [
				'api_token' => $token,
				'user'      => $user->toArray(),
			],
			'message' => 'API token retrieved',
		]);

	}

	public function testApiToken(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {
		wp_send_json([
			'success' => true,
			'data'    => [
//				'user' => Funcs::auth('api')->user()->toArray(),
				'parameters' => $wpRestRequest->get_params(),
			],
			'message' => 'API token retrieved',
		]);
	}

	/*
	 *
	 */

	public function wpRestNonce(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {
		$nonce = wp_create_nonce('wp_rest');
		wp_send_json([
			'success' => true,
			'data'    => [
				'nonce' => $nonce,
			],
			'message' => 'Nonce retrieved',
		]);
	}

	public function register(\WP_REST_Request $wpRestRequest, UsersCreateRequest $request, $path, $fullPath, $requestPath) {
		$data = $request->only(['name','email']);
		$data['password'] = Hash::make($request->password);

		// Create user
		try {
			$user = UsersModel::create($data);
		}
		catch (UniqueConstraintViolationException) {
			// Form được gửi nhiều lần cùng lúc: các request đều qua bước validate trước khi request đầu tiên lưu xong.
			$validator = Validator::make([], []);
			$validator->errors()->add('email', $request->messages()['email.unique']);
			$request->failedValidation($validator);
		}

		// Fire Registered event — useful if bạn dùng email verification / listeners
		Event::dispatch(new UsersRegisteredEvent($user));

		// Login user (optional)
		Auth::login($user);

		if (Funcs::wantsJson()) {
			wp_send_json([
				'success' => true,
				'data'    => [
					'user' => Funcs::auth()->user()->toArray(),
				],
				'message' => 'Login successful',
			]);
		}
		else {
			// Redirect to intended or home
			wp_redirect(Funcs::route('RewriteFrontPages', 'wpsp.index', ['endpoint' => 'abc'], true));
		}
		exit;
	}

	public function login(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {
//		try {
			// Lấy nonce từ request Rest API.
			$action = 'wp_rest';
			$nonce  = $wpRestRequest->get_param('_wpnonce');

			if (!$nonce || !wp_verify_nonce($nonce, $action)) {
				return new \WP_REST_Response([
					'success' => false,
					'message' => 'Invalid nonce.',
				], 403);
			}

			// Get parameters.
			$login 	  = sanitize_text_field($wpRestRequest->get_param('login'));
			$password = $wpRestRequest->get_param('password');
			$remember = $wpRestRequest->get_param('remember');

			// Đăng nhập sai: quay lại trang có form. Đăng nhập đúng: "redirect_to", hoặc trang có form nếu đó không phải trang đăng nhập.
			$formUrl  = $this->formUrl('auth.login');
			$redirect = $wpRestRequest->get_param('redirect_to');
			$redirect = (is_string($redirect) ? $redirect : '') ?: ($this->isLoginPage($formUrl) ? home_url('/') : $formUrl);
			$redirect = wp_validate_redirect(esc_url_raw($redirect), home_url('/')); // Chỉ chuyển tới địa chỉ thuộc website này.

			// Check missing parameters. Khách có thể gửi "password[]=x".
			if (!$login || !$password || !is_string($password)) {
				if (Funcs::wantsJson()) {
					wp_send_json(['success' => false, 'message' => 'Missing credentials'], 422);
				}
				else {
					$this->redirectWithMessage($formUrl, 'login-missing');
				}
				exit;
			}

			// Login attempt via "email" or "name" and fire an action if login failed.
			$field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'name';

			$attempt = Funcs::auth()->attempt([$field => $login, 'password' => $password], $remember);	// Attempt theo Facade WPSP
//			$attempt = \Illuminate\Support\Facades\Auth::attempt([$field => $login, 'password' => $password], $remember);	// Attempt theo Facade Laravel

			if (!$attempt) {
				if (Funcs::wantsJson()) {
					wp_send_json(['success' => false, 'message' => 'Invalid credentials'], 422);
				}
				else {
					$this->redirectWithMessage($formUrl, 'login-failed');
				}
				exit;
			}

			// Nếu attempt theo Laravel cần bỏ comment dòng này để lưu session thủ công.
//			Auth::saveSessionsAndCookies();

			// if (!empty($_POST['remember'])) { ... }

			// Redirect after login success.
			if (Funcs::wantsJson()) {
				wp_send_json([
					'success' => true,
					'data'    => [
						'user' => Funcs::auth()->user()->toArray(),
					],
					'message' => 'Login successful',
				]);
			}
			else {
				wp_safe_redirect($redirect);
			}
			exit;
//		}
//		catch (\Throwable $e) {
//			if (Funcs::wantsJson()) {
//				wp_send_json(['success' => false, 'message' => $e->getMessage()], 500);
//			}
//			else {
//				wp_safe_redirect(wp_get_referer() ?: $this->request->getRequestUri());
//			}
//			exit;
//		}
	}

	public function loginOriginal(Request $request) {
		$credentials = $request->validate([
			'login'    => ['required'],
			'password' => ['required'],
		]);

		$remember = $request->boolean('remember');

		if (!\Illuminate\Support\Facades\Auth::attempt(['name' => $request->login, 'password' => $request->password], $remember)) {

			return back()
				->withErrors([
					'login' => Funcs::trans('Incorrect login details.', null, true)
				])
				->withInput();
		}

		// Chống session fixation.
		$request->session()->regenerate();

		return redirect()->intended('/');
	}

	public function logout(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {
		Funcs::auth()->logout();

		if (Funcs::wantsJson()) {
			wp_send_json([
				'success' => true,
				'data'    => null,
				'message' => 'Logout successful',
			]);
		}
		wp_safe_redirect(wp_get_referer() ?: $this->request->getRequestUri());
		exit;
	}

	public function testKeepLogin(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {
		$user = Funcs::auth('web')->user() ?? null;
		if ($user) {
			$user = $user->toArray();
			wp_send_json([
				'success' => true,
				'data'    => [
					'user' => $user,
				],
				'message' => 'User retrieved',
			]);
		}
		else {
			wp_send_json([
				'success' => false,
				'data'    => null,
				'message' => 'User not found',
			]);
		}
	}

	/*
	 *
	 */

	public function forgotPassword(\WP_REST_Request $wpRestRequest, Request $request, $path, $fullPath, $requestPath) {
		header('Content-Type: text/html; charset=utf-8');

		$request->validate(['email' => 'required|email']);

		// Send reset password link to the given user's email.
		Password::sendResetLink(
			$request->only('email')
		);

		// Luôn trả cùng một kết quả (email không có tài khoản, hoặc vừa gửi link xong), để không lộ email nào đã đăng ký.
		if (Funcs::wantsJson()) {
			wp_send_json([
				'success' => true,
				'data'    => null,
				'message' => 'reset-link-sent',
			]);
		}
		else {
			$this->redirectWithMessage($this->formUrl('auth.forgot_password'), 'reset-link-sent');
		}

		exit;
	}

	public function resetPassword(Request $request) {
		header('Content-Type: text/html; charset=utf-8');

		$request->validate([
			'token'    => 'required|string',
			'email'    => 'required|email',
			'password' => 'required|string|min:8|confirmed',
		]);

		$status = Password::reset(
			$request->only('email', 'password', 'password_confirmation', 'token'),
			function(UsersModel $user, string $password) {
				$user->forceFill([
					'password' => Hash::make($password),
				])->setRememberToken(Str::random(60));

				$user->save();

				event(new PasswordReset($user));
			}
		);

		if (Funcs::wantsJson()) {
			if ($status === Password::PasswordReset) {
				wp_send_json([
					'success' => true,
					'data'    => null,
					'message' => 'changed-password',
				]);
			}
			else {
				wp_send_json([
					'success' => false,
					'data'    => null,
					'message' => 'reset-password-failed',
				], 422);
			}
		}
		else {
			if ($status === Password::PasswordReset) {
				$this->redirectWithMessage(Funcs::route('RewriteFrontPages', 'auth.login', true), 'changed-password');
			}
			else {
				// Link sai hoặc hết hạn: đưa tới trang gửi lại link.
				$this->redirectWithMessage(Funcs::route('RewriteFrontPages', 'auth.forgot_password', true), 'reset-password-failed');
			}
		}

		exit;
	}

	/** Địa chỉ trang có form vừa gửi, không rõ thì dùng trang của plugin, vd: "auth.login". */
	private function formUrl(string $defaultRoute): string {
		return remove_query_arg('auth', wp_get_referer() ?: Funcs::route('RewriteFrontPages', $defaultRoute, true));
	}

	private function isLoginPage(string $url): bool {
		$path = fn($url) => untrailingslashit((string)wp_parse_url($url, PHP_URL_PATH)); // Tính cả thư mục cài WordPress, vd: "/blog/auth/login".

		return $path($url) === $path(Funcs::route('RewriteFrontPages', 'auth.login', true));
	}

	/** Chuyển trang kèm ?auth={mã}, nội dung thông báo nằm trong views/auth/message.blade.php. */
	private function redirectWithMessage(string $url, string $code): never {
		wp_safe_redirect(add_query_arg('auth', $code, $url));
		exit;
	}

	/*
	 *
	 */

	public function usersUpdate(\WP_REST_Request $wpRestRequest, UsersUpdateRequest $request, $path, $fullPath, $requestPath, $id) {
		// Lấy ID từ request: "/wp-json/wpsp/v1/users/(?P<id>\d+)/update"
//		$id = $wpRestRequest->get_param('id');

		// Lấy user hiện tại.
		$user = Auth::instance()->guard('web')->user() ?? null;

		/**
		 * Validate dữ liệu bằng cách:
		 * 1. Khởi tạo form request.
		 * 2. Truyền thêm thuộc tính.
		 * 3. Validate dữ liệu.
		 */

		// Khởi tạo form request để validate dữ liệu.
//		$app = Funcs::app();
//		$req = UsersUpdateRequest::createFrom($app['request']);
//		$req->setContainer($app);
//		$req->setRedirector($app->make('redirect'));

		// Đặt "input_user_id" để đảm bảo 2 việc:
		// 1. User hiện tại giữ nguyên "email" thì vẫn validate thành công.
		// 2. User hiện tại không thể đổi "email" thành email của một người khác.
//		$req->input_user_id = $id;

		// Truyền thêm "authUser" vào form request.
//		$req->authUser = $user;

		// Validate dữ liệu.
//		$req->validateResolved();
//		$req->validated();

		// Nếu có user, thực hiện update.
		if ($user && ($user->ID == $id || $user->id == $id)) {
			// Chỉ cập nhật các field đã được UsersUpdateRequest validate (name, email).
			// Không đưa thẳng get_params() vào update(): sẽ cho phép ghi password (không hash), api_token...
			try {
				$validated = $request->validated();
			}
			catch (\Throwable $e) {
				// FormRequest chưa được validate (không resolve qua container) → validate ngay.
				$request->setContainer(Funcs::app())->validateResolved();
				$validated = $request->validated();
			}
			$data = array_intersect_key($validated, array_flip(['name', 'email']));
			$user->fill($data);

			// Email mới chưa được xác minh.
			if ($user->isDirty('email')) {
				$user->email_verified_at = null;
			}

			try {
				$user->save();
			}
			catch (UniqueConstraintViolationException) {
				// Nhiều người đổi sang cùng một email cùng lúc: các request đều qua bước validate trước khi request đầu tiên lưu xong.
				$validator = Validator::make([], []);
				$validator->errors()->add('email', $request->messages()['email.unique']);
				$request->failedValidation($validator);
			}

			$user = Funcs::auth()->user() ?? null;

			wp_send_json([
				'success' => true,
				'data'    => [
					'user' => $user,
				],
				'message' => 'User updated',
			]);
		}
		else {
			wp_send_json([
				'success' => false,
				'data'    => null,
				'message' => 'User not found',
			], 404);
		}
	}

	/*
	 *
	 */

	public function sanctumGenerateAccessToken(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {
		/** @var UsersModel $user */
		$user = Funcs::auth()->user();

//		if ($user) {
			try {
				// Create token with specific abilities
				$tokenName = 'api-token';
				$token     = $user->createToken($tokenName, [
					'read:posts',
					'create:posts',
					'edit:posts',
				], Carbon::now()->addYear());

				if ($token) {
					return [
						'success' => true,
						'data'    => [
							'name'         => $tokenName,
							'token_type'   => 'Bearer',
							'access_token' => $token->plainTextToken,
							'expires_at'   => $token->accessToken->expires_at,
						],
						'message' => 'Generate access token successful',
					];
				}
				else {
					return new \WP_REST_Response([
						'success' => false,
						'data'    => null,
						'message' => 'Token name "' . $tokenName . '" already exists',
					], 409);
				}
			}
			catch (\Throwable $e) {
				return new \WP_REST_Response([
					'success' => false,
					'data'    => null,
					'message' => $e->getMessage(),
				], 500);
			}
//		}

//		return ['success' => false, 'message' => 'Invalid credentials'];
	}

	/**
	 * Tìm access token Sanctum từ header "Authorization: Bearer {id}|{token}" (hoặc chỉ {token}).
	 *
	 * - PersonalAccessToken::findToken() kiểm tra cả id lẫn hash của token (so sánh an toàn).
	 * - Token đã hết hạn (expires_at trong quá khứ) bị coi là không hợp lệ: không được dùng
	 *   token hết hạn để refresh ra token mới.
	 *
	 * @return \Laravel\Sanctum\PersonalAccessToken|null
	 */
	protected function findValidSanctumToken() {
		$bearer = $this->funcs->_getBearerToken();

		if (!is_string($bearer) || $bearer === '') {
			return null;
		}

		$accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($bearer);

		if (!$accessToken) {
			return null;
		}

		if ($accessToken->expires_at && Carbon::parse($accessToken->expires_at)->isPast()) {
			return null;
		}

		$expiration = $this->funcs->_config('sanctum.expiration');
		if ($expiration && $accessToken->created_at && Carbon::parse($accessToken->created_at)->addMinutes((int)$expiration)->isPast()) {
			return null;
		}

		return $accessToken;
	}

	public function sanctumRefreshAccessToken(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {
		/** @var \Laravel\Sanctum\PersonalAccessToken|null $accessToken */
		$accessToken = $this->findValidSanctumToken();

		if (!$accessToken) {
			wp_send_json([
				'success' => false,
				'data'    => null,
				'message' => 'Invalid or expired access token',
			], 401);
			exit;
		}

		// Sinh token mới.
		$plainAccessToken = sprintf(
			'%s%s%s',
			$this->funcs->_config('sanctum.token_prefix', ''),
			$accessEntropy = Str::random(64),
			hash('crc32b', $accessEntropy)
		);

		$accessToken->forceFill([
			'token'        => hash('sha256', $plainAccessToken),
			'expires_at'   => Carbon::now()->addMonths(2),
			'last_used_at' => Carbon::now(),
		])->save();

		wp_send_json([
			'success' => true,
			'data'    => [
				'access_token' => $accessToken->getKey() . '|' . $plainAccessToken,
				'expires_at'   => $accessToken->expires_at,
			],
			'message' => 'Refresh access token successful',
		]);
		exit;
	}

	public function sanctumRevokeAccessToken(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {
		// Thu hồi được cả token đã hết hạn → chỉ cần token tồn tại (findToken kiểm tra id + hash).
		$bearer      = $this->funcs->_getBearerToken();
		$accessToken = (is_string($bearer) && $bearer !== '') ? \Laravel\Sanctum\PersonalAccessToken::findToken($bearer) : null;

		if (!$accessToken) {
			wp_send_json([
				'success' => false,
				'data'    => null,
				'message' => 'Invalid access token',
			], 401);
			exit;
		}

		$accessToken->delete();

		wp_send_json([
			'success' => true,
			'data'    => null,
			'message' => 'Revoke access token successful',
		]);
		exit;
	}

	public function testSanctumReadPosts(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {
		$posts = get_posts([
			'post_type'      => 'post',
			'posts_per_page' => 10,
		]);

		return [
			'posts' => array_map(function($post) {
				return [
					'id'      => $post->ID,
					'title'   => $post->post_title,
					'content' => $post->post_content,
					'date'    => $post->post_date,
				];
			}, $posts),
		];
	}

	/*
	 *
	 */

	public function validationParamsDirectTest(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {

		// Validate trực tiếp dữ liệu của WP_REST_Request.
		Validator::make($wpRestRequest->get_params(), [
			'name'  => 'required|string|max:255|unique:users,name',
			'email' => 'required|email',
		])->validate();

		// Hoặc sử dụng validation của $request (tham số thứ 2 của validate() là messages, không phải dữ liệu).
//		$this->request->validate([
//			'name'  => 'required|string|max:255|unique:users,name',
//			'email' => 'required|email',
//		]);

		wp_send_json([
			'success' => true,
			'data'    => $wpRestRequest->get_params(),
			'message' => 'Validation successful',
		]);
	}

	public function validationParamsFormRequestTest(\WP_REST_Request $wpRestRequest, $path, $fullPath, $requestPath) {
		// Validate dữ liệu qua FormRequest.
		$app     = Funcs::app();
		$request = UsersUpdateRequest::createFrom($this->request);
		$request->setContainer($app);
		$request->setRedirector($app->make('redirect'));
		$request->validateResolved();
		$request->validated();

		wp_send_json([
			'success' => true,
			'data'    => $request->all(),
			'message' => 'Validation successful',
		]);
	}

}