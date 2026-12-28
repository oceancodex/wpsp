<?php

namespace WPSP;

use Faker\Factory as Faker;
use Illuminate\Http\Request;
use NumberFormatter;
use WPSP\App\Widen\Routes\RouteMap;
use WPSP\App\Widen\Support\Facades\RateLimiter;
use WPSP\App\Widen\Support\Facades\Session;

class Funcs extends \WPSPCORE\Funcs {

	const PREFIX_ENV = 'WPSP_';

	/** @var \WPSPCORE\Funcs|Funcs|null  */
	public static $instance = null;

	/*
	 *
	 */

	public static function init() {
		return static::instance();
	}

	/**
	 * Instance.
	 *
	 * @return \WPSPCORE\Funcs|Funcs|null
	 */
	public static function instance() {
		if (!static::$instance) {
			static::$instance = new static(
				__DIR__,
				__NAMESPACE__,
				static::PREFIX_ENV
			);
		}
		return static::$instance;
	}

	/**
	 * Static functions.
	 */

	public static function getDBTablePrefix() {
		return static::instance()->_getDBTablePrefix();
	}

	public static function getDBCustomMigrationTablePrefix() {
		return static::instance()->_getDBCustomMigrationTablePrefix();
	}

	public static function getDBTableName($name) {
		return static::instance()->_getDBTableName($name);
	}

	public static function getDBCustomMigrationTableName($name) {
		return static::instance()->_getDBCustomMigrationTableName($name);
	}

	public static function getBearerToken($request = null) {
		return static::instance()->_getBearerToken($request);
	}

	/*
	 *
	 */

	public static function app($abstract = null, $parameters = []) {
		return static::instance()->_app($abstract, $parameters);
	}

	public static function env($var, $addPrefix = false, $default = null) {
		return static::instance()->_env($var, $addPrefix, $default);
	}

	public static function old($key = null, $default = null) {
		return static::instance()->_old($key, $default);
	}

	public static function auth($guard = null) {
		return static::instance()->_auth($guard);
	}

	public static function view($viewName, $data = [], $mergeData = []) {
		return static::instance()->_view($viewName, $data, $mergeData);
	}

	public static function viewInject($views, $data = []) {
		return static::instance()->_viewInject($views, $data);
	}

	public static function viewDetect($viewName) {
		return static::instance()->_viewDetect($viewName);
	}

	public static function debug($message = '', $print = false, $varDump = false) {
		static::instance()->_debug($message, $print, $varDump);
	}

	public static function debugBar() {
		return static::instance()->_debugBar();
	}

	public static function asset($path, $secure = null) {
		return static::instance()->_asset($path, $secure);
	}

	public static function route($routeClass, $routeName, $args = [], $buildURL = false, $sanitize = true) {
		return static::instance()->_route($routeClass, $routeName, $args, $buildURL, $sanitize, RouteMap::instance()->getMap());
	}

	public static function trans($string, $replaces = [], $wordpress = false) {
		return static::instance()->_trans($string, $replaces, $wordpress);
	}

	public static function config($key = null, $default = null) {
		return static::instance()->_config($key, $default);
	}

	public static function locale() {
		return static::instance()->_locale();
	}

	public static function notice($message = '', $type = 'info', $echo = false, $wrap = false, $class = null, $dismiss = true) {
		static::instance()->_notice($message, $type, $echo, $wrap, $class, $dismiss);
	}

	public static function response($success = false, $data = [], $message = '') {
		return static::instance()->_response($success, $data, $message);
	}

	public static function faker() {
		try {
			return Faker::create(Funcs::config('app.faker_locale', 'en_US'));
		}
		catch (\Throwable $e) {
			return null;
		}
	}

	public static function queue() {
		return static::instance()->_app('queue');
	}

	public static function event(...$args) {
		return static::instance()->_event($args);
	}

	public static function session($key = null) {
		$session = Session::wpspInstance()->getFacade();

		if ($key) {
			return $session?->get($key);
		}

		return $session;
	}

	public static function validate($data, $rules, $messages = [], $customAttributes = []) {
		return static::validation()->validate($data, $rules, $messages, $customAttributes);
	}

	public static function validation() {
		return static::instance()->_app('validation');
	}

	/**
	 * @return \Illuminate\Cache\RateLimiter|null
	 */
	public static function rateLimiter() {
		return RateLimiter::wpspInstance()->getFacade();
	}

	/**
	 * Tự động hiển thị admin notice khi thực hiện các actions.
	 */
	public static function actionNotice(?Request $request = null) {
		/**
		 * Giá trị lấy từ URL (?error=..., ?message=..., ?notice_type=...) hoặc session là dữ liệu
		 * không tin cậy. Notice được in ra bằng {!! $notice !!}, nên phải escape trước khi đưa vào,
		 * và notice_type chỉ nhận các giá trị hợp lệ (chống XSS phản chiếu).
		 */
		$query = function($key) use ($request) {
			$value = $request?->query($key);
			if ($value === null && isset($_GET[$key])) {
				$value = wp_unslash($_GET[$key]);
			}
			return is_scalar($value) ? (string)$value : null;
		};

		$type = function($default) use ($query) {
			$type = $query('notice_type');
			return in_array($type, ['success', 'info', 'warning', 'error'], true) ? $type : $default;
		};

		$flags = [
			'saved'     => 'messages.notice_saved',
			'updated'   => 'messages.notice_updated',
			'trashed'   => 'messages.notice_trashed',
			'untrashed' => 'messages.notice_untrashed',
			'deleted'   => 'messages.notice_deleted',
			'locked'    => 'messages.notice_locked',
		];

		foreach ($flags as $flag => $transKey) {
			if ($query($flag) !== null || static::session($flag)) {
				Funcs::notice(esc_html(Funcs::trans($transKey)), $type('success'));
				return;
			}
		}

		$error = $query('error') ?? static::session('error');
		if (is_scalar($error) && (string)$error !== '') {
			Funcs::notice(esc_html(Funcs::trans('messages.notice_error', ['error' => (string)$error])), $type('error'));
			return;
		}

		$message = $query('message') ?? static::session('message');
		if (is_scalar($message) && (string)$message !== '') {
			Funcs::notice(esc_html(Funcs::trans('messages.notice_message', ['message' => (string)$message])), $type('info'));
		}
	}

	/*
	 * Boolean methods
	 */

	public static function isDev() {
		return static::instance()->_isDev();
	}

	public static function isLocal() {
		return static::instance()->_isLocal();
	}

	public static function isProduction() {
		return static::instance()->_isProduction();
	}

	public static function isDebug() {
		return static::instance()->_isDebug();
	}

	public static function isDebugBarValid() {
		return static::instance()->_isDebugBarValid();
	}

	public static function isWPDebug() {
		return static::instance()->_isWPDebug();
	}

	public static function isWPDebugLog() {
		return static::instance()->_isWPDebugLog();
	}

	public static function isWPDebugDisplay() {
		return static::instance()->_isWPDebugDisplay();
	}

	public static function hasQueryParams($queryString = null, $targetParams = null, $relation = 'or') {
		return static::instance()->_hasQueryParams($queryString, $targetParams, $relation);
	}

	public static function isOnlyHasQueryParams($queryString = null, $allowedParams = null) {
		return static::instance()->_isOnlyHasQueryParams($queryString, $allowedParams);
	}

	public static function isWPInternalRequest(?Request $request = null) {
		return static::instance()->_isWPInternalRequest($request);
	}

	/*
	 *
	 */

	public static function buildUrl($baseUrl, $args) {
		return static::instance()->_buildUrl($baseUrl, $args);
	}

	public static function nonceName($name = null) {
		return static::instance()->_nonceName($name);
	}

	public static function wantsJson() {
		return static::instance()->_wantsJson();
	}

	public static function expectsJson() {
		return static::instance()->_expectsJson();
	}

	public static function folderExists($path = null) {
		return static::instance()->_folderExists($path);
	}

	public static function vendorFolderExists($package = null) {
		return static::instance()->_vendorFolderExists($package);
	}

	public static function numberFormat($value, $precision = 0, $endWithZeros = true, $locale = 'vi', $currencyCode = 'vnd', $style = NumberFormatter::DECIMAL, $groupingUsed = true) {
		return static::instance()->_numberFormat($value, $precision, $endWithZeros, $locale, $currencyCode, $style, $groupingUsed);
	}

	public static function unNumberFormat($value, $locale = 'vi') {
		return static::instance()->_unNumberFormat($value, $locale);
	}

}