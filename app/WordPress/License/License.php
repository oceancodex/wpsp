<?php

namespace WPSP\App\WordPress\License;

use WPSP\App\Models\SettingsModel;
use WPSP\App\Widen\Support\Facades\Cache;
use WPSP\Funcs;

/**
 * Kiểm tra license key với máy chủ của bạn.
 *
 * Địa chỉ máy chủ khai báo ở config('app.license_check_url'). Để trống = không gửi gì ra ngoài.
 */
class License {

	public static function getLicense(): ?string {
		try {
			$settings = SettingsModel::query()->where('key', 'settings')->first();
			$settings = json_decode($settings['value'] ?? '', true);
		}
		catch (\Throwable $e) {}
		return ($settings['license_key'] ?? '') ?: null;
	}

	/** @return array Funcs::response(): 'data' là phần "data" trong JSON do máy chủ trả về. */
	public static function checkLicense($reCheck = false) {
		$license = static::getLicense();
		$url     = (string)Funcs::config('app.license_check_url');

		if (!$license) {
			return Funcs::response(false, null, 'License key is empty', 400);
		}

		if ($url === '') {
			return Funcs::response(false, null, 'License server is not configured', 400);
		}

		if ($reCheck) {
			Cache::delete('license_information');
		}

		try {
			// Lỗi mạng ném exception nên không bị lưu vào cache.
			$data = Cache::remember('license_information', DAY_IN_SECONDS, fn() => static::request($url, $license));
		}
		catch (\RuntimeException $e) {
			return Funcs::response(false, null, $e->getMessage(), 502);
		}

		return Funcs::response(true, $data, 'License key is checked', 200);
	}

	private static function request(string $url, string $license): array {
		$response = wp_safe_remote_post($url, [
			'timeout' => 15,
			'headers' => [
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			],
			'body'    => wp_json_encode([
				'license_key' => $license,
				'domain'      => wp_parse_url(site_url(), PHP_URL_HOST),
			]),
		]);

		if (is_wp_error($response)) {
			throw new \RuntimeException($response->get_error_message());
		}

		$body = json_decode(wp_remote_retrieve_body($response), true);

		if (wp_remote_retrieve_response_code($response) !== 200 || !is_array($body['data'] ?? null)) {
			throw new \RuntimeException('Invalid response from license server');
		}

		return $body['data'];
	}

}
