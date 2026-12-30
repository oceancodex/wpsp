<?php

namespace WPSP\App\Widen\Exceptions;

use WPSP\App\Widen\Integrations\LaravelIgnition\LaravelIgnition;
use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\Funcs;

/**
 * @property \WPSP\Funcs $funcs
 */
class Handler extends \WPSPCORE\App\Exceptions\Handler {

	use InstancesTrait;

	public $dontReport = [
		//
	];

	public $dontFlash = [
		'current_password',
		'password',
		'password_confirmation',
	];

	/*
	 *
	 */

	public function render(\Throwable $e) {
		parent::render($e);

		// AuthenticationException.
		if ($e instanceof \WPSP\App\Exceptions\AuthenticationException) {
			$this->handleAuthenticationException($e);
			exit;
		}

		// AuthorizationException.
		if (
			$e instanceof \WPSP\App\Exceptions\AuthorizationException
			|| $e instanceof \Illuminate\Auth\Access\AuthorizationException
		) {
			$this->handleAuthorizationException($e);
			exit;
		}

		// HttpException.
		if ($e instanceof \WPSP\App\Exceptions\HttpException) {
			$this->handleHttpException($e);
			exit;
		}

		// TokenMismatchException.
		if ($e instanceof \Illuminate\Session\TokenMismatchException) {
			setcookie(
				Funcs::config('session.cookie'),
				'',
				time() - 3600,
				Funcs::config('session.path'),
				Funcs::config('session.domain'),
				Funcs::config('session.secure'),
				Funcs::config('session.http_only')
			);
			$this->handleHttpException($e);
			exit;
		}

		// ValidationException -> InvalidDataException.
		if ($e instanceof \Illuminate\Validation\ValidationException) {
			$this->redirectBackWithErrors($e);

			(new \WPSP\App\Exceptions\InvalidDataException($e->getMessage(), 422, $e))->render();
			exit;
		}

		// ModelNotFoundException -> ModelNotFoundException.
		if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
//			$this->handleModelNotFoundException($e);
			(new \WPSP\App\Exceptions\ModelNotFoundException($e->getModel(), $e->getMessage()))->render();
			exit;
		}

		// QueryException.
		if ($e instanceof \WPSP\App\Exceptions\QueryException) {
			$this->handleQueryException($e);
			exit;
		}

		// Nếu có Ignition (chỉ in ra HTML, nên bỏ qua khi request cần JSON).
		if (Funcs::config('app.debug_handler') == 'ignition' && class_exists('\Spatie\Ignition\Ignition') && !$this->shouldReturnJson()) {
			$ignition = $this->funcs->_getApplication()->make(LaravelIgnition::class);
			$ignition->handle($e);
		}

		// Các exception khác.
		$this->fallbackException($e);
	}

	/**
	 * Form gửi từ trình duyệt: quay lại trang trước kèm lỗi và dữ liệu đã nhập, giống Laravel.
	 * Ajax, REST API, client cần JSON và request GET: không chuyển hướng, vẫn trả về lỗi 422.
	 */
	protected function redirectBackWithErrors(\Illuminate\Validation\ValidationException $e): void {
		$request = $this->currentRequest();

		if (
			headers_sent() || $request->isMethodSafe() || !$request->hasSession()
			|| $this->shouldReturnJson() || wp_doing_ajax()
		) {
			return;
		}

		$app = $this->funcs->_getApplication();
		$bag = $request->input('_error_bag');

		// Trang trước lấy từ header Referer: chỉ quay lại trang của chính website này.
		$url = wp_validate_redirect($e->redirectTo ?? $app->make('url')->previous(), home_url('/'));

		$app->make('redirect')->to($url)
			->withInput(\Illuminate\Support\Arr::except($request->input(), $this->dontFlash))
			->withErrors($e->errors(), is_string($bag) ? $bag : $e->errorBag)
			->prepare($request)
			->send(false);
		exit;
	}

	public function report(\Throwable $e) {
		parent::report($e);

		if (Funcs::config('app.debug') || Funcs::config('app.debug') == 'true') {
			error_log(sprintf(
				'[%s] %s in %s:%s',
				get_class($e),
				$e->getMessage(),
				$e->getFile(),
				$e->getLine()
			));
		}
	}

}